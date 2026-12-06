<?php

namespace Database\Seeders;

use App\Enums\ConditionRecordType;
use App\Enums\DisputeReason;
use App\Enums\ListingCondition;
use App\Enums\ListingStatus;
use App\Enums\NotificationType;
use App\Enums\RentalRequestStatus;
use App\Enums\RentalStatus;
use App\Enums\ReviewType;
use App\Enums\SecurityDepositStatus;
use App\Models\CancellationRequest;
use App\Models\Category;
use App\Models\ConditionRecord;
use App\Models\DamageReport;
use App\Models\Dispute;
use App\Models\Listing;
use App\Models\ListingConversation;
use App\Models\ListingImage;
use App\Models\Payment;
use App\Models\PaymentSubmission;
use App\Models\Rental;
use App\Models\RentalRequest;
use App\Models\RentalWaitlistEntry;
use App\Models\Review;
use App\Models\User;
use App\Notifications\TalaNotification;
use App\Services\CancellationPolicy;
use App\Services\ListingPublication;
use App\Services\RentalAgreement;
use App\Services\RentalCart;
use App\Services\RentalPeriod;
use App\Services\RentalRequestSubmission;
use App\Support\ConversationNames;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class MarketplaceWorkflowSeeder
{
    private const LOCATIONS = [
        ['Greenfield District, Mandaluyong City', 14.57781, 121.05395],
        ['UP Town Center, Quezon City', 14.65020, 121.07451],
        ['Capitol Commons, Pasig City', 14.57364, 121.06146],
        ['Circuit Makati, Makati City', 14.57380, 121.01950],
        ['Bonifacio High Street, Taguig City', 14.55011, 121.05103],
        ['Alabang Town Center, Muntinlupa City', 14.42414, 121.03012],
        ['Eastwood City, Quezon City', 14.60973, 121.07929],
    ];

    private array $attachments = [];

    private string $attachmentFolder;

    private CarbonImmutable $now;

    public function seedFor(array $memberIds): array
    {
        if (count(array_unique($memberIds)) !== count($memberIds) || count($memberIds) < 2) {
            throw new InvalidArgumentException('Select at least two distinct existing member IDs.');
        }

        sort($memberIds, SORT_NUMERIC);
        $this->now = CarbonImmutable::now('Asia/Manila');
        $this->attachmentFolder = 'marketplace-samples/'.Str::uuid();
        $this->attachments = [];
        $catalog = require __DIR__.'/data/marketplace.php';

        try {
            return DB::transaction(function () use ($memberIds, $catalog) {
                // Serialize runs sharing these accounts without updating any account rows.
                $members = User::query()->whereKey($memberIds)->orderBy('id')->lockForUpdate()->get()->values();
                foreach ($memberIds as $index => $id) {
                    $member = $members[$index] ?? null;
                    if (! $member || $member->id !== $id || ! $member->hasVerifiedIdentity()) {
                        throw new InvalidArgumentException("Member ID {$id} must be an active member with verified email and identity.");
                    }
                }

                app(CategorySeeder::class)->run();
                $categories = Category::query()->whereIn('slug', array_column($catalog, 'category'))->get()->keyBy('slug');
                $created = 0;
                $index = 0;
                foreach ($catalog as $key => $product) {
                    $owner = $members[$index % $members->count()];
                    $renter = $members[($index + 1) % $members->count()];
                    $photo = ListingImage::MARKETPLACE_SAMPLE_DIRECTORY.'/'.$key.'.webp';

                    $exists = Listing::withTrashed()->where('owner_id', $owner->id)
                        ->where(fn ($query) => $query->where('name', $product['name'])
                            ->orWhereHas('images', fn ($images) => $images->where('path', $photo)))
                        ->exists();

                    if (! $exists) {
                        $listing = $this->listing($owner, $categories[$product['category']], $product, $photo, $index);
                        if ($listing->isPublished()) {
                            $waitlister = $members->count() > 2 ? $members[($index + 2) % $members->count()] : null;
                            $this->workflow($listing, $owner, $renter, $waitlister, $product, $photo);
                        }

                        $created++;
                    }
                    $index++;
                }

                return ['created' => $created, 'skipped' => count($catalog) - $created];
            });
        } catch (Throwable $exception) {
            foreach ($this->attachments as [$disk, $path]) {
                try {
                    Storage::disk($disk)->delete($path);
                } catch (Throwable $cleanupException) {
                    report($cleanupException);
                }
            }

            throw $exception;
        }
    }

    private function listing(User $owner, Category $subcategory, array $product, string $photo, int $index): Listing
    {
        if (! is_file(public_path('images/'.$photo))) {
            throw new RuntimeException("Missing bundled listing photo: {$photo}");
        }

        [$location, $latitude, $longitude] = self::LOCATIONS[$index % count(self::LOCATIONS)];
        $listing = new Listing([
            'owner_id' => $owner->id,
            'category_id' => $subcategory->parent_id,
            'subcategory_id' => $subcategory->id,
            'name' => $product['name'],
            'brand' => $product['brand'],
            'model' => $product['model'],
            'description' => $product['description'],
            'condition' => $index % 3 === 0 ? ListingCondition::Excellent : ListingCondition::Good,
            'purchase_year' => $product['year'],
            'estimated_original_price' => $product['value'],
            'price_per_day' => $product['daily'],
            'price_per_hour' => $product['hourly'],
            'price_per_week' => $product['daily'] * 6,
            'security_deposit' => $product['deposit'],
            'location' => $location,
            'latitude' => $latitude,
            'longitude' => $longitude,
            'pickup_available' => true,
            'delivery_available' => ($product['scenario'] ?? null) === 'paid',
            'rental_rules' => $product['rules'],
            'max_rental_duration_days' => 7,
            'max_rental_duration_hours' => 9,
            'available_from' => $this->now->subDays(45)->toDateString(),
            'available_until' => $this->now->addYear()->toDateString(),
            'available_time_from' => '09:00',
            'available_time_until' => '18:00',
            'status' => $product['status'] ?? ListingStatus::Published,
            'rejection_reason' => $product['rejection_reason'] ?? null,
        ]);
        $listing->created_at = $this->now->subDays(45)->utc();
        $listing->save();
        $listing->images()->create(['path' => $photo, 'sort_order' => 0]);
        ListingPublication::validate($listing->refresh());

        return $listing;
    }

    private function workflow(Listing $listing, User $owner, User $renter, ?User $waitlister, array $product, string $photo): void
    {
        $scenario = $product['scenario'];
        [$offset, $days] = match ($scenario) {
            'active' => [-1, 3],
            'overdue' => [-6, 3],
            'returned' => [-4, 3],
            'completed' => [-11, 3],
            'dispute' => [-8, 3],
            'paid' => [3, 2],
            default => [6, empty($product['hourlyBooking']) ? 2 : 1],
        };
        $start = $this->now->addDays($offset)->setTime(10, 0);
        $end = $start->addDays($days - 1)->setTime(empty($product['hourlyBooking']) ? 18 : 14, 0);
        $createdAt = $start->subDays(2)->min($this->now->subMinutes(in_array($scenario, ['payment', 'proof'], true) ? 40 : 240));
        $details = [
            'start_date' => $start->toDateString(),
            'end_date' => $end->toDateString(),
            'fulfillment_method' => $scenario === 'paid' ? 'delivery' : 'pickup',
            'rental_unit' => empty($product['hourlyBooking']) ? 'day' : 'hour',
            'start_time' => $start->format('H:i'),
            'end_time' => $end->format('H:i'),
        ];
        $conversation = ListingConversation::create([
            'listing_id' => $listing->id, 'owner_id' => $owner->id, 'renter_id' => $renter->id,
            'conversation_names' => ConversationNames::sample($owner->id, $renter->id),
        ]);
        $this->messages($conversation->messages(), $renter, $owner, $product['messages'], $createdAt->subHours(2), $scenario === 'inquiry');
        if ($scenario === 'inquiry') {
            $renter->notify(new TalaNotification(
                NotificationType::NewMessage->value, 'New listing reply', $product['messages'][1],
                route('listing-conversations.show', $conversation),
            ));

            return;
        }
        if ($scenario === 'cart') {
            RentalCart::save($renter, $listing->id, $details);

            return;
        }

        $request = $this->request($listing, $renter, $scenario, $details, $createdAt, $start, $end, $days);
        $rental = $request->isApproved() || $scenario === 'cancelled'
            ? $this->rental($request, $owner, $scenario, $photo, $start, $end)
            : null;
        if ($scenario === 'paid' && $waitlister
            && RentalWaitlistEntry::where('user_id', $waitlister->id)->count() < 50) {
            // New listing, so there is no existing waitlist entry to overwrite.
            RentalWaitlistEntry::create([
                'listing_id' => $listing->id, 'user_id' => $waitlister->id,
                'details' => RentalPeriod::details($request),
            ]);
        }

        $this->bookingMessages($request, $owner, $renter, $scenario, $rental);
    }

    private function request(
        Listing $listing,
        User $renter,
        string $scenario,
        array $details,
        CarbonImmutable $createdAt,
        CarbonImmutable $start,
        CarbonImmutable $end,
        int $days,
    ): RentalRequest {
        if ($start->isFuture()) {
            $attributes = RentalRequestSubmission::preview($renter, $listing->id, $details)['attributes'];
        } else {
            $terms = RentalRequestSubmission::termsFor($listing);
            $fee = round($days * (float) $terms['price_per_day'], 2);
            $commission = round($fee * (float) $terms['commission_rate'] / 100, 2);
            $attributes = [
                'listing_id' => $listing->id, 'renter_id' => $renter->id,
                'start_date' => $details['start_date'], 'end_date' => $details['end_date'],
                'rental_days' => $days, 'rental_unit' => 'day',
                'starts_at' => $start->utc(), 'ends_at' => $end->utc(),
                'fulfillment_method' => $details['fulfillment_method'],
                'rental_fee' => $fee, 'commission_rate' => $terms['commission_rate'],
                'commission_amount' => $commission, 'security_deposit' => $terms['security_deposit'],
                'total_amount' => round($fee + $commission + (float) $terms['security_deposit'], 2),
            ];
        }

        $status = match ($scenario) {
            'requested' => RentalRequestStatus::Requested,
            'rejected' => RentalRequestStatus::Rejected,
            'agreement' => RentalRequestStatus::AwaitingAgreement,
            'cancelled' => RentalRequestStatus::Cancelled,
            default => RentalRequestStatus::Approved,
        };
        $accepted = in_array($status, [RentalRequestStatus::Approved, RentalRequestStatus::Cancelled], true);
        $request = new RentalRequest(array_replace($attributes, [
            'status' => $status,
            'renter_terms_accepted_at' => $accepted ? $createdAt->addMinutes(10)->utc() : null,
            'owner_terms_accepted_at' => $accepted ? $createdAt->addMinutes(20)->utc() : null,
            'rejection_reason' => $scenario === 'rejected' ? 'I cannot meet for pickup or return on the requested dates.' : null,
            'conversation_names' => ConversationNames::sample($listing->owner_id, $renter->id),
        ]));
        $request->setRelation('listing', $listing);
        if ($accepted || $status === RentalRequestStatus::AwaitingAgreement) {
            $request->agreement_terms = RentalAgreement::termsFor($request);
        }
        $request->created_at = $createdAt->utc();
        $request->save();

        return $request;
    }

    private function rental(RentalRequest $request, User $owner, string $scenario, string $photo, CarbonImmutable $start, CarbonImmutable $end): Rental
    {
        $status = match ($scenario) {
            'payment', 'proof' => RentalStatus::PaymentPending,
            'paid' => RentalStatus::Paid,
            'active' => RentalStatus::Active,
            'overdue' => RentalStatus::Overdue,
            'returned' => RentalStatus::Returned,
            'completed', 'dispute' => RentalStatus::Completed,
            'cancelled' => RentalStatus::Cancelled,
        };
        $handedOver = in_array($status, [RentalStatus::Active, RentalStatus::Overdue, RentalStatus::Returned, RentalStatus::Completed], true);
        $returned = in_array($status, [RentalStatus::Returned, RentalStatus::Completed], true);
        $approvedAt = CarbonImmutable::instance($request->owner_terms_accepted_at);
        $cancelledAt = $this->now->subHours(2)->utc();
        $returnedAt = $end->subMinutes(45)->utc();
        $completedAt = $returnedAt->addMinutes(30);
        $paymentWindow = (int) $request->agreement_terms['payment_window_hours'];
        $paymentDue = $approvedAt->addHours($paymentWindow)->min($start->utc());
        $hasPaid = $status !== RentalStatus::PaymentPending;
        $paidAt = $hasPaid ? $approvedAt->addMinutes(15)->min($paymentDue) : null;
        $destination = $this->paymentDestination($owner);

        $rental = new Rental($request->only([
            'listing_id', 'renter_id', 'start_date', 'end_date', 'rental_days', 'rental_unit', 'rental_hours',
            'starts_at', 'ends_at', 'fulfillment_method', 'rental_fee', 'commission_rate', 'commission_amount',
            'security_deposit', 'total_amount',
        ]) + [
            'rental_request_id' => $request->id, 'owner_id' => $owner->id,
            'status' => $status, 'payment_due_at' => $paymentDue, 'paid_at' => $paidAt,
            'fulfillment_stage' => in_array($scenario, ['paid', 'cancelled'], true) ? 'packed' : 'reserved',
            'pickup_confirmed_by_owner_at' => $handedOver ? $start->utc() : null,
            'pickup_confirmed_by_renter_at' => $handedOver ? $start->addMinutes(5)->utc() : null,
            'return_confirmed_by_owner_at' => $returned ? $returnedAt : null,
            'return_confirmed_by_renter_at' => $returned ? $returnedAt->subMinutes(5) : null,
            'completed_at' => $status === RentalStatus::Completed ? $completedAt : null,
            'archived_at' => $status === RentalStatus::Completed ? $completedAt : null,
        ]);
        $rental->forceFill(['payment_destination' => $destination, 'created_at' => $approvedAt])->save();
        if ($hasPaid || $scenario === 'proof') {
            $this->payment($rental, $destination, $approvedAt, $paidAt);
        }

        if ($scenario === 'cancelled') {
            $this->cancel($request, $rental, $cancelledAt);

            return $rental;
        }
        if ($hasPaid) {
            $schedule = $rental->exchangeSchedules()->make([
                'proposed_by' => $owner->id,
                'fulfillment_method' => $rental->fulfillment_method,
                'scheduled_at' => $start->utc(),
                'address' => $request->listing->location,
                'notes' => 'Meet at the main entrance and check the included accessories together.',
                'owner_confirmed_at' => $paidAt->addMinutes(15),
                'renter_confirmed_at' => $paidAt->addMinutes(30),
                'confirmed_at' => $paidAt->addMinutes(30),
            ]);
            $schedule->created_at = $paidAt->addMinutes(15);
            $schedule->save();
        }
        if ($handedOver) {
            $this->condition($rental, $request->listing, ConditionRecordType::Before, $start->subMinutes(10)->utc(), $photo);
        }
        if ($status === RentalStatus::Overdue) {
            $rental->update(['days_overdue' => $rental->currentOverdueDays(), 'late_fee' => $rental->currentLateFee()]);
        }
        if ($status === RentalStatus::Completed) {
            $after = $this->condition($rental, $request->listing, ConditionRecordType::After, $returnedAt->addMinutes(15), $photo, $scenario === 'dispute');
            $this->finish($rental, $after, $completedAt, $scenario);
        }

        return $rental;
    }

    private function paymentDestination(User $owner): array
    {
        $path = $this->attachmentFolder.'/payment-instructions.png';
        $this->writeAttachment('local', $path, resource_path('seed/marketplace/payment-instructions.png'));

        return [
            'source' => 'owner_wallet',
            'method' => 'gcash',
            'payee_user_id' => $owner->id,
            'account_name' => 'Practice checkout',
            'instructions' => 'Sample transaction only. No payment account or QR code is attached. Do not transfer funds.',
            'qr_path' => $path,
        ];
    }

    private function payment(Rental $rental, array $destination, CarbonImmutable $approvedAt, ?CarbonImmutable $paidAt): void
    {
        $path = $this->attachmentFolder.'/sample-receipt.png';
        $this->writeAttachment('local', $path, resource_path('seed/marketplace/sample-receipt.png'));
        $reference = 'SAMPLE-'.strtoupper(Str::random(20));
        $submissionAt = $approvedAt->addMinutes(5)->min($paidAt ?? $this->now->utc());
        $submission = new PaymentSubmission([
            'rental_id' => $rental->id,
            'submitted_by' => $rental->renter_id,
            'method' => $destination['method'],
            'instructions' => $destination['instructions'],
            'external_reference' => $reference,
            'amount' => $rental->total_amount,
            'proof_path' => $path,
            'status' => $paidAt ? 'verified' : 'pending',
            'reviewed_by' => $paidAt ? $rental->owner_id : null,
            'reviewed_at' => $paidAt,
            'review_notes' => $paidAt ? 'The sample receipt matches this booking total.' : null,
        ]);
        $submission->forceFill([
            'payment_destination' => $destination, 'recipient_confirmed_at' => $paidAt,
            'created_at' => $submissionAt,
        ])->save();
        if (! $paidAt) {
            return;
        }

        $rental->payment()->create([
            'transaction_reference' => Payment::generateReference(), 'amount' => $rental->total_amount,
            'paid_at' => $paidAt, 'method' => $destination['method'], 'external_reference' => $reference,
            'payment_submission_id' => $submission->id, 'verified_by' => $rental->owner_id,
        ]);
        $rental->securityDeposit()->create(['amount' => $rental->security_deposit]);
    }

    private function condition(
        Rental $rental,
        Listing $listing,
        ConditionRecordType $type,
        CarbonImmutable $recordedAt,
        string $photo,
        bool $damage = false,
    ): ConditionRecord {
        $notes = match (true) {
            $damage => 'A scuff was noted near the dustbin latch after return. Attached photo identifies the item model.',
            $type === ConditionRecordType::Before => 'Power and accessories checked at handover. Attached photo identifies the item model.',
            default => 'Returned with the accessories and passed the same function check as at handover. Attached photo identifies the item model.',
        };
        $record = $rental->conditionRecords()->make([
            'recorded_by' => $rental->owner_id, 'type' => $type,
            'condition' => $damage ? ListingCondition::Fair : $listing->condition,
            'notes' => $notes, 'has_damage' => $damage,
        ]);
        $record->created_at = $recordedAt;
        $record->save();
        $path = 'condition-photos/'.basename($this->attachmentFolder).'-'.basename($photo);
        $this->writeAttachment('public', $path, public_path('images/'.$photo));
        $record->photos()->create(['path' => $path, 'sort_order' => 0]);

        return $record;
    }

    private function finish(Rental $rental, ConditionRecord $after, CarbonImmutable $completedAt, string $scenario): void
    {
        if ($scenario === 'dispute') {
            $rental->listing()->update(['reopen_required' => true]);
            $report = DamageReport::create([
                'rental_id' => $rental->id, 'condition_record_id' => $after->id,
                'damage_type' => 'Scuffed dustbin latch',
                'description' => 'A scuff appeared beside the dustbin latch. The bin still clicks into place.',
                'estimated_repair_cost' => 450, 'proposed_deduction' => 450,
                'status' => 'disputed',
                'renter_response_notes' => 'I noticed that mark when emptying the bin before the first run. Can we compare the handover notes?',
            ]);
            Dispute::create([
                'rental_id' => $rental->id, 'damage_report_id' => $report->id, 'raised_by' => $rental->renter_id,
                'reason' => DisputeReason::ItemDamaged, 'description' => $report->renter_response_notes,
            ]);
            $rental->securityDeposit()->update(['status' => SecurityDepositStatus::DamageClaim]);

            return;
        }

        $rental->securityDeposit()->update([
            'status' => SecurityDepositStatus::Released,
            'released_at' => $completedAt->addHour(), 'received_at' => $completedAt->addHours(2),
        ]);
        foreach ([
            [ReviewType::RenterToOwner, 5, 'Quick handover. The owner showed me how to recenter the gimbal and check the recording mode.'],
            [ReviewType::RenterToListing, 5, 'The footage from our venue walk-through was steady and the battery lasted the whole shoot.'],
            [ReviewType::OwnerToRenter, 5, 'Returned on time with the cover, cable, and card back in the case.'],
        ] as [$type, $rating, $comment]) {
            $review = new Review(['rental_id' => $rental->id, 'type' => $type, 'rating' => $rating, 'comment' => $comment]);
            $review->created_at = $completedAt->addHours(3);
            $review->save();
        }
    }

    private function cancel(RentalRequest $request, Rental $rental, CarbonImmutable $cancelledAt): void
    {
        $reason = 'The shelf installation was rescheduled and I no longer need the drill on these dates.';
        $fee = CancellationPolicy::evaluate($rental)['fee'];
        $cancellation = ['cancelled_at' => $cancelledAt, 'cancellation_reason' => $reason, 'cancellation_fee' => $fee];
        $request->update($cancellation);
        $rental->update($cancellation + ['cancellation_refund_amount' => round((float) $rental->total_amount - $fee, 2)]);
        $rental->securityDeposit()->update(['status' => SecurityDepositStatus::Refunded]);
        $review = new CancellationRequest([
            'rental_id' => $rental->id, 'requested_by' => $rental->renter_id, 'reason' => $reason, 'fee' => $fee,
            'status' => 'approved', 'reviewed_by' => $rental->owner_id,
            'review_notes' => 'Cancellation approved before handover. The rental dates have been released.',
            'reviewed_at' => $cancelledAt,
        ]);
        $review->created_at = $cancelledAt->subMinutes(15);
        $review->save();
    }

    public static function bookingConversation(string $scenario): array
    {
        return match ($scenario) {
            'requested' => ['I sent the request for the Tanay trip. Can I collect the tent in the morning?', 'I’ll check my schedule this evening and confirm here.'],
            'rejected' => ['I submitted the dates for the projector. Could I collect on the first morning?', 'Sorry, I’m away on those dates and can’t arrange the exchange. Please try another weekend.'],
            'agreement' => ['We’ll only need the microphone for the afternoon rehearsal.', 'I’ve sent the agreement for those hours. Please check the pickup and return times.'],
            'payment' => ['I accepted the terms. Is pickup still at the main entrance?', 'Yes. Check the booking page first so we can confirm the reservation details.'],
            'proof' => ['I uploaded the receipt on the booking page. Did it come through?', 'It’s visible on my side. I’ll review the reference before confirming the handover.'],
            'paid' => ['I’ll be at the main entrance for the drone delivery. Do I need to bring a cable?', 'I have the USB-C remote cable. Let’s pair your phone and check the three batteries together.'],
            'active' => ['The bike fold worked on the train, thanks. Can I bring the lock back in the front bag?', 'Yes, that’s fine. I’ll meet you where we did the handover.'],
            'overdue' => ['Sorry, our repair ran late. Can I bring the drill back this evening?', 'Please message before you leave. I’ll check the battery and bit holder with you when you arrive.'],
            'returned' => ['Dropped off the vacuum and put the crevice nozzle inside the tank.', 'Got it. I’ll check the tank and hose this afternoon, then update the inspection.'],
            'completed' => ['I got the deposit back. Thanks for the tip about recentering the gimbal.', 'Glad the walk-through turned out well. I saw your confirmation on the booking.'],
            'dispute' => ['I saw the latch scuff before the first clean. Could we compare the handover notes?', 'Yes, I added the inspection notes to the case so we can ask for a review.'],
            'cancelled' => ['Our installer moved the job. I sent a cancellation request for the drill.', 'I approved it before pickup. The booking page now shows the cancellation and refund record.'],
            default => [],
        };
    }

    private function bookingMessages(RentalRequest $request, User $owner, User $renter, string $scenario, ?Rental $rental): void
    {
        [$fromRenter, $fromOwner] = self::bookingConversation($scenario);
        $followUp = match ($scenario) {
            'requested' => 'Salamat. Morning is easier for me, but I can adjust if needed.',
            'paid' => 'Sounds good. I’ll bring a microSD card so we can test one clip at the entrance.',
            'active' => 'Okay, I’ll put it there and send you a message when I’m on my way.',
            default => null,
        };
        $bodies = $followUp ? [$fromRenter, $fromOwner, $followUp] : [$fromRenter, $fromOwner];
        $this->messages($request->messages(), $renter, $owner, $bodies, $this->now->subMinutes(12)->utc());
        ($followUp ? $owner : $renter)->notify(new TalaNotification(
            NotificationType::NewMessage->value, 'New booking message', $followUp ?? $fromOwner,
            route('rental-requests.chat', $request),
        ));
        if ($scenario === 'proof') {
            $owner->notify(new TalaNotification(
                NotificationType::PaymentSubmitted->value, 'Payment proof awaiting review',
                'Check the pressure washer booking for the submitted receipt.',
                route('owner.rentals.show', $rental),
            ));
        }
    }

    private function messages(HasMany $thread, User $renter, User $owner, array $bodies, CarbonImmutable $sentAt, bool $unread = true): void
    {
        foreach ($bodies as $index => $body) {
            [$sender, $receiver] = $index % 2 === 0 ? [$renter, $owner] : [$owner, $renter];
            $time = $sentAt->addMinutes($index * 5)->utc();
            $message = $thread->make([
                'sender_id' => $sender->id, 'receiver_id' => $receiver->id, 'body' => $body,
                'read_at' => $unread && $index === array_key_last($bodies) ? null : $time->addMinutes(2),
            ]);
            $message->created_at = $time;
            $message->save();
        }
    }

    private function writeAttachment(string $disk, string $path, string $source): void
    {
        if (in_array([$disk, $path], $this->attachments, true)) {
            return;
        }

        $contents = is_file($source) ? file_get_contents($source) : false;
        if ($contents === false) {
            throw new RuntimeException("Missing source for marketplace fixture attachment: {$source}");
        }
        $this->attachments[] = [$disk, $path];
        if (! Storage::disk($disk)->put($path, $contents)) {
            throw new RuntimeException("Unable to write marketplace fixture attachment: {$path}");
        }
    }
}
