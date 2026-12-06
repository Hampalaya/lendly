<?php

namespace Tests\Feature;

use App\Enums\DisputeResolution;
use App\Enums\ListingStatus;
use App\Enums\RentalStatus;
use App\Enums\SecurityDepositStatus;
use App\Livewire\Admin\Listings\Index as AdminListings;
use App\Models\Category;
use App\Models\CommissionSetting;
use App\Models\Dispute;
use App\Models\Listing;
use App\Models\ListingConversation;
use App\Models\Rental;
use App\Models\RentalRequest;
use App\Models\RentalWaitlistEntry;
use App\Models\User;
use App\Services\HostedMarketplaceCleanup;
use App\Services\RentalAgreement;
use App\Services\RentalLifecycle;
use App\Services\RentalPayments;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class MarketplaceWorkflowSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_builds_the_connected_marketplace_using_existing_members_and_can_be_rerun(): void
    {
        $this->freezeTime();
        Storage::fake('local');
        Storage::fake('public');
        CommissionSetting::current()->update(['payment_window_hours' => 1]);
        $members = User::factory()->identityVerified()->count(3)->create();
        $otherOwner = User::factory()->identityVerified()->create();
        $admin = User::factory()->admin()->create();
        $category = Category::create(['name' => 'Ceramics', 'slug' => 'ceramics']);
        $existing = Listing::create([
            'owner_id' => $otherOwner->id, 'category_id' => $category->id,
            'name' => 'Existing wheel', 'description' => 'Existing listing',
            'condition' => 'good', 'price_per_day' => 800, 'location' => 'Manila',
        ]);
        $originalListing = $existing->fresh()->getAttributes();
        $originalUsers = DB::table('users')->orderBy('id')->get()->toJson();
        $options = ['--member' => $members->modelKeys()];

        $this->artisan('marketplace:seed-samples', $options)
            ->expectsOutputToContain('Created 16 listings')->assertSuccessful();
        $this->artisan('marketplace:seed-samples', ['--member' => array_reverse($options['--member'])])
            ->expectsOutputToContain('Created 0 listings')->assertSuccessful();

        $this->assertSame($originalUsers, DB::table('users')->orderBy('id')->get()->toJson());
        $this->assertSame($originalListing, $existing->fresh()->getAttributes());
        $this->assertDatabaseCount('listings', 17);
        $this->assertDatabaseCount('rental_requests', 12);
        $this->assertDatabaseCount('rentals', 9);
        $this->assertDatabaseCount('payments', 7);
        $this->assertDatabaseCount('payment_submissions', 8);
        $this->assertDatabaseCount('security_deposits', 7);
        $this->assertDatabaseCount('cart_items', 1);
        $this->assertDatabaseCount('rental_waitlist_entries', 1);
        $this->assertDatabaseCount('owner_payment_settings', 0);
        $this->assertDatabaseCount('messages', 55);
        $this->assertDatabaseCount('reviews', 3);
        $this->assertDatabaseHas('cart_items', ['rental_unit' => 'hour', 'rental_hours' => 4]);
        $this->assertDatabaseHas('disputes', ['status' => 'open']);
        $this->assertDatabaseHas('cancellation_requests', ['status' => 'approved']);

        foreach (Listing::whereKeyNot($existing->id)->with(['subcategory', 'images'])->get() as $listing) {
            $this->assertSame($listing->category_id, $listing->subcategory->parent_id);
            $image = $listing->images->sole();
            $this->assertSame(IMAGETYPE_WEBP, getimagesize(public_path('images/'.$image->path))[2]);
            $this->assertStringEndsWith('/images/'.$image->path, $image->url());
        }

        foreach (RentalRequest::with(['listing', 'messages', 'rental.payment', 'rental.paymentSubmissions'])->get() as $request) {
            $this->assertNotSame($request->renter_id, $request->listing->owner_id);
            if ($request->canReviewAgreement() || $request->rental) {
                $this->assertSame($request->listing->name, $request->agreement_terms['item_name']);
            } else {
                $this->assertNull($request->agreement_terms);
            }
            $this->assertEquals((float) $request->total_amount,
                (float) $request->rental_fee + (float) $request->commission_amount + (float) $request->security_deposit);
            foreach ($request->messages as $message) {
                $this->assertNull($message->listing_conversation_id);
                $this->assertEqualsCanonicalizing([$request->renter_id, $request->listing->owner_id], [$message->sender_id, $message->receiver_id]);
            }
            if ($rental = $request->rental) {
                $this->assertSame($request->total_amount, $rental->total_amount);
                $this->assertSame($request->listing_id, $rental->listing_id);
                $this->assertSame($request->listing->owner_id, $rental->owner_id);
                $this->assertSame($request->renter_id, $rental->renter_id);
                if ($rental->payment) {
                    $this->assertSame($rental->paymentSubmissions->sole()->id, $rental->payment->payment_submission_id);
                }
            }
        }

        $waitlist = RentalWaitlistEntry::sole();
        $this->assertNotContains($waitlist->user_id, [$waitlist->listing->owner_id, $waitlist->listing->rentals()->sole()->renter_id]);
        $inquiry = ListingConversation::whereRelation('listing', 'name', 'Canon EOS 80D DSLR Camera')->sole();
        $requestThread = RentalRequest::whereRelation('listing', 'name', 'Quechua Arpenaz 2 XL Camping Tent')->sole();
        $inquiry->update(['conversation_names' => null]);
        $requestThread->update(['conversation_names' => null]);
        app(HostedMarketplaceCleanup::class)->run();
        $inquiry->refresh();
        $requestThread->refresh();
        $this->assertSame('Miguel Santos', $inquiry->conversation_names[$inquiry->owner_id]);
        $this->assertSame('Gabriel Santos', $requestThread->conversation_names[$requestThread->listing->owner_id]);
        $this->actingAs($inquiry->renter)->withSession(['active_interface' => 'renter'])
            ->get(route('listings.show', $inquiry->listing))->assertOk()->assertSee('Photo credits');
        $this->get(route('listing-conversations.show', $inquiry))->assertOk()
            ->assertSee('graduation portraits', false)->assertSee($inquiry->owner->name);
        $this->actingAs($requestThread->renter)->get(route('rental-requests.chat', $requestThread))
            ->assertOk()->assertSee($requestThread->listing->owner->name);

        $returned = Rental::where('status', RentalStatus::Returned)->sole();
        $photo = $returned->beforeConditionRecord->photos()->sole();
        Storage::disk('public')->assertExists($photo->path);
        $this->get('/storage/'.$photo->path)->assertOk()->assertHeader('Content-Type', 'image/webp');

        $booking = Rental::whereRelation('listing', 'name', 'Kärcher K5 Smart Control Pressure Washer')->sole();
        $submission = $booking->paymentSubmissions()->sole();
        $unpaid = Rental::whereRelation('listing', 'name', 'Sony Alpha a6000 with Zeiss 55 mm Lens')->sole();
        $this->assertTrue($unpaid->payment_due_at->isFuture());
        $this->actingAs($booking->owner)->withSession(['active_interface' => 'owner'])
            ->get(route('payment-proofs.show', $submission))->assertDownload();
        $this->get(route('owner.rentals.show', $booking))->assertOk()->assertSee('Confirm rental payment');
        RentalPayments::confirmOwnerReceipt($booking, $booking->owner, $submission->id, true);
        $this->assertSame(RentalStatus::Paid, $booking->fresh()->status);

        $agreement = RentalRequest::where('status', 'awaiting_agreement')->sole();
        $this->assertNull(RentalAgreement::accept($agreement, $agreement->renter));
        $this->assertSame(RentalStatus::PaymentPending, RentalAgreement::accept($agreement, $agreement->listing->owner)->status);

        $pendingListing = Listing::where('name', 'Nikon AF-S DX Nikkor 35 mm f/1.8G Lens')->sole();
        $this->assertSame(ListingStatus::PendingApproval, $pendingListing->status);
        Livewire::actingAs($admin)->test(AdminListings::class)->call('approve', $pendingListing->id)->assertHasNoErrors();
        $this->assertSame(ListingStatus::Published, $pendingListing->fresh()->status);

        $dispute = Dispute::sole();
        RentalLifecycle::resolveDispute($dispute, DisputeResolution::RejectedClaim, 'The existing reference photo does not show when the scuff occurred.', $admin);
        $this->assertSame(SecurityDepositStatus::ReturnEligible, $dispute->rental->securityDeposit->fresh()->status);
    }

    public function test_ineligible_members_leave_the_database_empty_of_samples(): void
    {
        $eligible = User::factory()->identityVerified()->create();
        $unverified = User::factory()->create();

        $this->artisan('marketplace:seed-samples', ['--member' => [$eligible->id, $unverified->id]])
            ->expectsOutputToContain('must be an active member with verified email and identity')
            ->assertExitCode(2);

        $this->assertDatabaseCount('users', 2);
        $this->assertDatabaseCount('listings', 0);
        $this->assertDatabaseCount('notifications', 0);
    }
}
