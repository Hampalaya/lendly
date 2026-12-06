<?php

namespace Tests\Feature;

use App\Enums\ListingStatus;
use App\Models\Category;
use App\Models\Listing;
use App\Models\ListingConversation;
use App\Models\ListingImage;
use App\Models\User;
use App\Services\HostedMarketplaceCleanup;
use App\Services\ListingPublication;
use Database\Seeders\BulkDemoSeeder;
use Database\Seeders\CategorySeeder;
use Database\Seeders\HostedMarketplaceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class HostedDemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_preview_and_unconfirmed_apply_never_write_records(): void
    {
        $this->app->instance('env', 'production');
        $this->artisan('demo:seed-hosted')->expectsOutputToContain('Preview only')->assertSuccessful();
        $this->artisan('demo:seed-hosted', ['--apply' => true])->assertFailed();
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('categories', 0);
    }

    public function test_confirmed_hosted_seed_is_repeatable_and_has_no_known_password_or_financial_records(): void
    {
        $this->app->instance('env', 'production');
        $this->artisan('demo:seed-hosted', ['--apply' => true, '--confirm-production' => true])
            ->expectsOutputToContain('Hosted demo records: 100 members, 250 listings')->assertSuccessful();
        $this->assertDatabaseCount('users', 100);
        $this->assertDatabaseCount('listings', 250);
        $this->assertDatabaseCount('listing_images', 250);
        $this->assertDatabaseCount('rental_requests', 0);
        $this->assertDatabaseCount('payments', 0);
        $this->assertDatabaseCount('notifications', 0);
        $owner = User::firstOrFail();
        $this->assertFalse($owner->isAdmin());
        $this->assertFalse(Hash::check('password', $owner->password));
        $this->assertSame(HostedMarketplaceSeeder::REFERENCE, $owner->identity_reference);
        $password = $owner->password;
        $listing = Listing::firstOrFail();
        ListingPublication::validate($listing);
        $this->assertSame('Power Tools', $listing->subcategory->name);
        $this->assertSame('Makita DHP453 Cordless Hammer Drill', $listing->name);
        foreach (ListingImage::all() as $photo) {
            $this->assertTrue($photo->isMarketplaceSample());
            $this->assertFileExists(public_path('images/'.$photo->path));
        }
        $listing->update(['price_per_day' => 777, 'status' => 'inactive']);
        $this->artisan('demo:seed-hosted', ['--apply' => true, '--confirm-production' => true])->assertSuccessful();
        $this->assertDatabaseCount('users', 100);
        $this->assertDatabaseCount('listings', 250);
        $this->assertDatabaseCount('listing_images', 250);
        $this->assertSame($password, $owner->fresh()->password);
        $this->assertEquals(777, $listing->fresh()->price_per_day);
        $this->assertSame('inactive', $listing->fresh()->status->value);
        $this->assertSame(0, DB::table('users')->where('role', 'admin')->count());
    }

    public function test_existing_email_collision_rolls_back_the_whole_hosted_seed(): void
    {
        $member = User::factory()->create(['email' => 'hosted.demo50@tala.test']);
        $before = $member->fresh()->getAttributes();
        $this->app->instance('env', 'production');
        $this->artisan('demo:seed-hosted', ['--apply' => true, '--confirm-production' => true])->assertFailed();
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('listings', 0);
        $this->assertDatabaseCount('categories', 0);
        $this->assertSame($before, $member->fresh()->getAttributes());
    }

    public function test_normal_bulk_seed_still_refuses_production_and_hosted_seed_refuses_implicit_invocation(): void
    {
        $this->app->instance('env', 'production');
        foreach ([BulkDemoSeeder::class, HostedMarketplaceSeeder::class] as $seeder) {
            try {
                app($seeder)->run();
                $this->fail('Implicit production seeding was allowed.');
            } catch (RuntimeException) {
                $this->assertDatabaseCount('users', 0);
            }
        }
    }

    public function test_requested_credentials_only_belong_to_new_accounts_and_are_not_reset_on_repeat(): void
    {
        $this->app->instance('env', 'production');
        $credentials = DB::transaction(fn () => app(HostedMarketplaceSeeder::class)->seedConfirmed(3));
        $this->assertCount(3, $credentials);
        foreach ($credentials as [$email, $password]) {
            $this->assertTrue(Hash::check($password, User::where('email', $email)->firstOrFail()->password));
        }
        $this->assertSame([], DB::transaction(fn () => app(HostedMarketplaceSeeder::class)->seedConfirmed(3)));
        foreach ($credentials as [$email, $password]) {
            $this->assertTrue(Hash::check($password, User::where('email', $email)->firstOrFail()->password));
        }
    }

    public function test_normal_upload_image_paths_keep_their_existing_url(): void
    {
        $image = new ListingImage(['path' => 'listings/example.jpg']);
        $this->assertSame(asset('storage/listings/example.jpg'), $image->url());
    }

    public function test_name_correction_preserves_credentials_verification_and_custom_names(): void
    {
        app(HostedMarketplaceSeeder::class)->seedConfirmed();
        $member = User::where('email', 'hosted.demo2@tala.test')->firstOrFail();
        DB::table('users')->where('id', $member->id)->update(['name' => 'Hosted Demo Member 2']);
        $before = $member->fresh()->getRawOriginal();
        $this->artisan('demo:name-hosted')->expectsOutputToContain('Would rename 1')->assertSuccessful();
        $this->assertSame('Hosted Demo Member 2', $member->fresh()->name);
        $this->artisan('demo:name-hosted', ['--apply' => true])->expectsOutputToContain('Renamed 1')->assertSuccessful();
        $this->assertSame('Sofia Santos', $member->fresh()->name);
        foreach (['password', 'email', 'identity_reference', 'identity_verified_at', 'identity_verification_environment'] as $field) {
            $this->assertSame($before[$field], $member->fresh()->getRawOriginal($field));
        }
        DB::table('users')->where('id', $member->id)->update(['name' => 'My chosen name']);
        $this->artisan('demo:name-hosted', ['--apply' => true])->expectsOutputToContain('Renamed 0')->assertSuccessful();
        $this->assertSame('My chosen name', $member->fresh()->name);
        $this->assertCount(100, collect(range(1, 100))->map(fn ($n) => HostedMarketplaceSeeder::memberName($n))->unique());
    }

    public function test_cleanup_replaces_hosted_placeholders_and_archives_only_verified_qa_fixtures(): void
    {
        $this->seed(CategorySeeder::class);
        $host = User::factory()->identityVerified()->create(['email' => 'hosted.demo3@tala.test', 'name' => 'Hosted Demo Member 3']);
        $host->forceFill(['identity_reference' => HostedMarketplaceSeeder::REFERENCE])->save();
        $regular = User::factory()->identityVerified()->create(['name' => 'Juan Dela Cruz']);
        $subcategory = Category::where('slug', 'ladders')->firstOrFail();
        $legacy = Listing::create([
            'owner_id' => $host->id, 'category_id' => $subcategory->parent_id,
            'subcategory_id' => $subcategory->id, 'name' => 'Demo Item 3 - Ladders',
            'description' => 'Demo listing 3 for testing search, browsing, listing details, and rental workflows.',
            'condition' => 'good', 'price_per_day' => 777, 'security_deposit' => 500, 'location' => 'Lipa City',
            'status' => ListingStatus::Published,
        ]);
        $legacyPhoto = $legacy->images()->create(['path' => HostedMarketplaceSeeder::IMAGE, 'sort_order' => 0]);
        $ownerPhoto = $legacy->images()->create(['path' => 'listings/owner-upload.jpg', 'sort_order' => 1]);

        $category = Category::create(['slug' => Category::QA_GARDEN_SLUG, 'name' => 'QA Garden Tools']);
        $qa = Listing::create([
            'owner_id' => $host->id, 'category_id' => $category->id,
            'name' => 'QAZAOR Mountain Bike', 'description' => 'QA item QAZAOR Mountain Bike.',
            'condition' => 'good', 'price_per_day' => 600, 'location' => 'Binangonan', 'status' => ListingStatus::Published,
        ]);
        $conversation = ListingConversation::create(['listing_id' => $qa->id, 'owner_id' => $host->id, 'renter_id' => $regular->id]);
        $message = $conversation->messages()->create([
            'sender_id' => $regular->id, 'receiver_id' => $host->id, 'body' => 'Is the bike available tomorrow?',
        ]);
        $other = Listing::create([
            'owner_id' => $regular->id, 'category_id' => $subcategory->parent_id,
            'name' => 'QA Series Step Ladder', 'description' => 'Our own aluminum ladder with wide steps.',
            'condition' => 'good', 'price_per_day' => 240, 'location' => 'Pasig', 'status' => ListingStatus::Published,
        ]);

        $migration = require database_path('migrations/2026_12_06_000002_clean_existing_hosted_marketplace_fixtures.php');
        $migration->up();
        app(HostedMarketplaceCleanup::class)->run();

        $this->assertSame('Aluminum Folding Step Ladder', $legacy->fresh()->name);
        $this->assertSame('777.00', $legacy->fresh()->price_per_day);
        $this->assertSame('marketplace-samples/aluminum-folding-ladder.webp', $legacyPhoto->fresh()->path);
        $this->assertSame('listings/owner-upload.jpg', $ownerPhoto->fresh()->path);
        $this->assertSame(ListingStatus::Inactive, $qa->fresh()->status);
        $this->assertSame(ListingStatus::Published, $other->fresh()->status);
        $this->assertArrayHasKey($host->id, $conversation->fresh()->conversation_names);
        $this->assertSame($qa->id, $conversation->fresh()->listing_id);
        $this->assertSame('Is the bike available tomorrow?', $message->fresh()->body);
        $this->assertFalse(Category::marketplaceRoots()->whereKey($category->id)->exists());
        $this->assertSame('Gabriel Santos', $host->fresh()->name);
        $this->assertSame('Juan Dela Cruz', $regular->fresh()->name);
        $this->assertTrue($host->fresh()->hasVerifiedIdentity());
    }
}
