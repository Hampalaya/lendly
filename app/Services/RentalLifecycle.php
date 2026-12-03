<?php

namespace App\Services;

use App\Enums\DamageReportStatus;
use App\Enums\DisputeReason;
use App\Enums\DisputeResolution;
use App\Enums\DisputeStatus;
use App\Enums\NotificationType;
use App\Enums\RentalRequestStatus;
use App\Enums\RentalStatus;
use App\Enums\SecurityDepositStatus;
use App\Models\DamageReport;
use App\Models\Dispute;
use App\Models\Listing;
use App\Models\Rental;
use App\Models\User;
use App\Notifications\TalaNotification;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class RentalLifecycle
{
    /**
     * Renter-initiated cancellation, prior to hand-over (see
     * Rental::isCancellableByRenter()). Also flips the underlying
     * RentalRequest away from Approved so Listing::hasApprovedOverlap()
     * frees the dates back up for other renters, and refunds the held
     * security deposit since the rental never happened.
     */
    public static function cancel(Rental $rental, ?string $reason = null): array
    {
        return self::cancelAuthorized($rental, $reason);
    }

    public static function cancelByAdmin(Rental $rental, User $admin, string $reason): array
    {
        return self::cancelAuthorized($rental, $reason, $admin);
    }

    private static function cancelAuthorized(Rental $rental, ?string $reason, ?User $admin = null): array
    {
        return DB::transaction(function () use ($rental, $reason, $admin) {
            Listing::withTrashed()->whereKey($rental->listing_id)->lockForUpdate()->firstOrFail();
            $rental = Rental::lockForUpdate()->findOrFail($rental->id);
            $admin ? Gate::forUser($admin)->authorize('adminCancel', $rental) : Gate::authorize('cancel', $rental);

            if ($rental->paymentSubmissions()->where('status', 'pending')->exists()) {
                throw ValidationException::withMessages(['cancellation_reason' => 'Payment proof is awaiting verification. Have the payment reviewed before cancelling so any money received is included in the refund.']);
            }

            $evaluation = CancellationPolicy::evaluate($rental);
            $reason = $reason !== null && trim($reason) !== '' ? trim($reason) : null;
            validator(['cancellation_reason' => $reason], ['cancellation_reason' => [$evaluation['requires_review'] && ! $admin ? 'required' : 'nullable', 'string', 'max:1000']])->validate();
            if (! $admin && $evaluation['requires_review']) {
                if ($rental->cancellationRequest?->status !== 'pending') {
                    $rental->cancellationRequest()->create(['requested_by' => $rental->renter_id, 'reason' => $reason, 'fee' => $evaluation['fee']]);
                    self::notify($rental->owner, NotificationType::RentalCancelled, 'Cancellation requested', "Review the cancellation request for booking #{$rental->id}. The reservation remains in place until approved.", self::urlFor($rental->owner, $rental));
                }

                return $evaluation;
            }

            return self::applyCancellation($rental, $reason, $evaluation);
        }, 3);
    }

    public static function advanceFulfillment(Rental $rental, User $owner, string $stage): void
    {
        DB::transaction(function () use ($rental, $owner, $stage) {
            $rental = Rental::lockForUpdate()->findOrFail($rental->id);
            $owner = User::find($owner->id);
            abort_unless($owner && $owner->id === $rental->owner_id && $owner->hasVerifiedEmail() && ! $owner->isSuspended()
                && $rental->isPaid() && ! $rental->pickup_confirmed_by_owner_at && ! $rental->pickup_confirmed_by_renter_at, 403);
            if ($rental->cancellationRequest?->status === 'pending') {
                throw ValidationException::withMessages(['fulfillment' => 'Review the pending cancellation request before continuing fulfillment.']);
            }
            $next = match ($rental->fulfillment_stage) {
                'reserved' => 'packed', 'packed' => 'waiting_for_courier', 'waiting_for_courier' => 'shipped', default => null,
            };
            abort_unless($stage === $next && ($stage === 'packed' || $rental->fulfillment_method->value === 'delivery'), 403);
            $rental->update(['fulfillment_stage' => $stage]);
            self::notify($rental->renter, NotificationType::PickupConfirmed, 'Fulfillment updated', 'Booking #'.$rental->id.': '.str_replace('_', ' ', $stage).'.', self::urlFor($rental->renter, $rental));
        }, 3);
    }

    public static function reviewCancellation(Rental $rental, User $reviewer, bool $approve, string $notes): void
    {
        DB::transaction(function () use ($rental, $reviewer, $approve, $notes) {
            Listing::withTrashed()->whereKey($rental->listing_id)->lockForUpdate()->firstOrFail();
            $rental = Rental::lockForUpdate()->findOrFail($rental->id);
            $reviewer = User::find($reviewer->id);
            abort_unless($reviewer && ($reviewer->isAdmin() || $reviewer->id === $rental->owner_id)
                && $reviewer->hasVerifiedEmail() && ! $reviewer->isSuspended(), 403);
            $request = $rental->cancellationRequest()->lockForUpdate()->first();
            abort_unless($request && $request->status === 'pending' && $rental->isCancellableByRenter(), 403);
            if ($approve && $rental->paymentSubmissions()->where('status', 'pending')->exists()) {
                throw ValidationException::withMessages(['review_notes' => 'Review pending payment proof before approving cancellation so the refund includes any funds received.']);
            }
            validator(['review_notes' => trim($notes)], ['review_notes' => ['required', 'string', 'max:1000']])->validate();
            $request->update(['status' => $approve ? 'approved' : 'rejected', 'reviewed_by' => $reviewer->id, 'review_notes' => trim($notes), 'reviewed_at' => now()]);
            if ($approve) {
                self::applyCancellation($rental, $request->reason, ['fee' => (float) $request->fee]);
            } else {
                self::notify($rental->renter, NotificationType::RentalCancelled, 'Cancellation declined', trim($notes), self::urlFor($rental->renter, $rental));
            }
        }, 3);
    }

    private static function applyCancellation(Rental $rental, ?string $reason, array $evaluation): array
    {
        $cancellation = ['status' => RentalStatus::Cancelled, 'cancelled_at' => now(), 'cancellation_reason' => $reason, 'cancellation_fee' => $evaluation['fee']];
        $rental->update($cancellation + ['cancellation_refund_amount' => $rental->paid_at ? max(0, round((float) $rental->total_amount - $evaluation['fee'], 2)) : 0]);
        $rental->rentalRequest?->update([...$cancellation, 'status' => RentalRequestStatus::Cancelled]);
        $rental->cancellationRequest()->where('status', 'pending')->update(['status' => 'approved', 'review_notes' => 'The booking was cancelled.', 'reviewed_at' => now()]);
        $rental->securityDeposit?->update(['status' => SecurityDepositStatus::Refunded]);
        foreach ([$rental->owner, $rental->renter] as $participant) {
            self::notify($participant, NotificationType::RentalCancelled, 'Rental cancelled',
                "Booking #{$rental->id} cancelled.".($evaluation['fee'] > 0 ? " A ₱{$evaluation['fee']} cancellation fee applies." : '')." Item availability: {$rental->listing->availabilityStatus()->label()}. Any refund must be transferred manually.",
                self::urlFor($participant, $rental));
        }

        return $evaluation;
    }

    public static function confirmPickup(Rental $rental, User $confirmingUser): void
    {
        DB::transaction(function () use ($rental, $confirmingUser) {
            $rental = Rental::lockForUpdate()->findOrFail($rental->id);
            Gate::forUser($confirmingUser)->authorize('confirmPickup', $rental);

            $field = $confirmingUser->id === $rental->owner_id
                ? 'pickup_confirmed_by_owner_at'
                : 'pickup_confirmed_by_renter_at';

            $rental->update([$field => now()]);
            $rental->listing()->update(['reopen_required' => true]);

            $otherParty = $confirmingUser->id === $rental->owner_id ? $rental->renter : $rental->owner;
            $method = $rental->fulfillment_method->label();
            self::notify($otherParty, NotificationType::PickupConfirmed, $method.' confirmed', "{$confirmingUser->name} confirmed ".strtolower($method)." hand-over for \"{$rental->listing->name}\".", self::urlFor($otherParty, $rental));

            if ($rental->fresh()->bothConfirmedPickup()) {
                $rental->update(['status' => RentalStatus::Active]);

                self::notify($rental->renter, NotificationType::PickupConfirmed, 'Rental is now active', "Your rental of \"{$rental->listing->name}\" has started.", self::urlFor($rental->renter, $rental));
                self::notify($rental->owner, NotificationType::PickupConfirmed, 'Rental is now active', "The rental of \"{$rental->listing->name}\" has started.", self::urlFor($rental->owner, $rental));
            }
        });
    }

    public static function confirmReturn(Rental $rental, User $confirmingUser): void
    {
        DB::transaction(function () use ($rental, $confirmingUser) {
            $rental = Rental::lockForUpdate()->findOrFail($rental->id);
            Gate::forUser($confirmingUser)->authorize('confirmReturn', $rental);
            $isOwner = $confirmingUser->id === $rental->owner_id;
            $field = $isOwner ? 'return_confirmed_by_owner_at' : 'return_confirmed_by_renter_at';
            $confirmation = [$field => now()];
            if ($isOwner) {
                $confirmation += [
                    'status' => RentalStatus::Returned,
                    'days_overdue' => $rental->currentOverdueDays(),
                    'late_fee' => $rental->currentLateFee(),
                ];
            }
            $rental->update($confirmation);

            if ($isOwner) {
                $rental->listing()->update(['reopen_required' => true]);
            }

            $otherParty = $isOwner ? $rental->renter : $rental->owner;
            self::notify($otherParty, NotificationType::ReturnConfirmed, 'Return confirmed', "{$confirmingUser->name} confirmed the return of \"{$rental->listing->name}\".", self::urlFor($otherParty, $rental));

            if ($isOwner && $rental->afterConditionRecord()->exists()) {
                self::completeInspection($rental);
            }
        }, 3);
    }

    public static function completeInspection(Rental $rental): void
    {
        self::completeInspectionAuthorized($rental);
    }

    public static function completeInspectionByAdmin(Rental $rental, User $admin): void
    {
        self::completeInspectionAuthorized($rental, $admin);
    }

    private static function completeInspectionAuthorized(Rental $rental, ?User $admin = null): void
    {
        DB::transaction(function () use ($rental, $admin) {
            $rental = Rental::lockForUpdate()->findOrFail($rental->id);
            if ($admin) {
                Gate::forUser($admin)->authorize('adminCompleteInspection', $rental);
            }
            if (! $rental->isReturned()) {
                throw new AuthorizationException('Only returned rentals can complete inspection.');
            }

            $completedAt = now();
            $rental->listing()->update(['reopen_required' => true]);
            $rental->update([
                'status' => RentalStatus::Completed,
                'completed_at' => $completedAt,
                'archived_at' => $completedAt,
            ]);

            $damageReport = $rental->damageReport()->first();
            $hasDamageClaim = $damageReport && in_array($damageReport->status, [DamageReportStatus::Pending, DamageReportStatus::Disputed], true);
            $deposit = $rental->securityDeposit()->lockForUpdate()->first();
            if ($deposit && ! in_array($deposit->status, [SecurityDepositStatus::Released, SecurityDepositStatus::Refunded, SecurityDepositStatus::Deducted], true)) {
                $deposit->update(['status' => $hasDamageClaim ? SecurityDepositStatus::DamageClaim : SecurityDepositStatus::ReturnEligible]);
            }

            if ($rental->owner_id !== $rental->renter_id) {
                foreach ([$rental->owner, $rental->renter] as $party) {
                    $reviewedRole = $party->id === $rental->owner_id ? 'renter' : 'owner';
                    self::notify($party, NotificationType::ReviewRequest, 'Rental completed — optional review', "The rental of \"{$rental->listing->name}\" is complete. You can rate and review the {$reviewedRole}. Your review will appear on their public profile.", self::urlFor($party, $rental).'#reviews');
                }
            }

            if (! $admin) {
                self::notify($rental->owner, NotificationType::ReturnConfirmed, 'Rental completed and archived', "The completed rental of \"{$rental->listing->name}\" has been saved in your rental history.", self::urlFor($rental->owner, $rental));

                if ($hasDamageClaim) {
                    self::notify($rental->renter, NotificationType::DamageClaimFiled, 'Damage claim filed', "The owner filed a damage claim for \"{$rental->listing->name}\". Please respond.", self::urlFor($rental->renter, $rental));
                }
            }
        }, 3);
    }

    public static function releaseDeposit(Rental $rental): void
    {
        self::releaseDepositAuthorized($rental);
    }

    public static function releaseDepositByAdmin(Rental $rental, User $admin): void
    {
        self::releaseDepositAuthorized($rental, $admin);
    }

    private static function releaseDepositAuthorized(Rental $rental, ?User $admin = null): void
    {
        DB::transaction(function () use ($rental, $admin) {
            $rental = Rental::lockForUpdate()->findOrFail($rental->id);
            $admin ? Gate::forUser($admin)->authorize('adminReleaseDeposit', $rental) : Gate::authorize('releaseDeposit', $rental);
            $rental->securityDeposit->update(['status' => SecurityDepositStatus::Released, 'released_at' => now()]);

            if (! $admin) {
                self::notify($rental->renter, NotificationType::DepositUpdate, 'Deposit released', "Your security deposit for \"{$rental->listing->name}\" has been fully released.", self::urlFor($rental->renter, $rental));
            }
        });
    }

    public static function confirmDepositReceipt(Rental $rental, User $renter): void
    {
        DB::transaction(function () use ($rental, $renter) {
            $rental = Rental::lockForUpdate()->findOrFail($rental->id);
            $deposit = $rental->securityDeposit()->lockForUpdate()->firstOrFail();
            $rental->setRelation('securityDeposit', $deposit);
            $renter = User::withTrashed()->findOrFail($renter->id);
            Gate::forUser($renter)->authorize('confirmDepositReceipt', $rental);
            $deposit->update(['received_at' => now()]);
            self::notify($rental->owner, NotificationType::DepositUpdate, 'Deposit receipt confirmed',
                'The renter confirmed receiving the refundable deposit balance for booking #'.$rental->id.'.', self::urlFor($rental->owner, $rental));
        });
    }

    public static function acceptDamageClaim(DamageReport $damageReport): void
    {
        $damageReport->update(['status' => DamageReportStatus::Accepted]);

        $rental = $damageReport->rental;
        $deposit = $rental->securityDeposit;

        $deposit?->update([
            'status' => SecurityDepositStatus::Deducted,
            'deducted_amount' => $damageReport->proposed_deduction,
        ]);

        self::notify($rental->owner, NotificationType::DepositUpdate, 'Damage claim accepted', "The renter accepted your damage claim for \"{$rental->listing->name}\".", self::urlFor($rental->owner, $rental));
    }

    public static function disputeDamageClaim(DamageReport $damageReport, ?string $notes): void
    {
        $damageReport->update([
            'status' => DamageReportStatus::Disputed,
            'renter_response_notes' => $notes,
        ]);

        Dispute::create([
            'rental_id' => $damageReport->rental_id,
            'damage_report_id' => $damageReport->id,
            'raised_by' => $damageReport->rental->renter_id,
            'reason' => DisputeReason::ItemDamaged,
            'description' => $notes ?? 'Renter disputed the damage claim.',
        ]);

        $rental = $damageReport->rental;
        self::notify($rental->owner, NotificationType::DisputeUpdate, 'Damage claim disputed', "The renter disputed your damage claim for \"{$rental->listing->name}\". An admin will review it.", self::urlFor($rental->owner, $rental));
    }

    /**
     * Admin resolution of a dispute. For a damage-claim dispute this also
     * settles the underlying claim and deposit; for a general (non-damage)
     * dispute it just records the decision, since there's no automatic
     * financial remedy for reasons like "item not as described".
     */
    public static function resolveDispute(Dispute $dispute, DisputeResolution $resolution, ?string $notes, User $admin, ?float $partialAmount = null, ?string $otherResolution = null): void
    {
        DB::transaction(function () use ($dispute, $resolution, $notes, $admin, $partialAmount, $otherResolution) {
            $admin = User::findOrFail($admin->id);
            abort_unless($admin->isAdmin() && ! $admin->isSuspended() && $admin->hasVerifiedEmail(), 403);
            Rental::whereKey($dispute->rental_id)->lockForUpdate()->firstOrFail();
            $dispute = Dispute::lockForUpdate()->findOrFail($dispute->id);
            abort_unless($dispute->isOpen(), 403);
            validator(['other_resolution' => trim($otherResolution ?? '')], [
                'other_resolution' => [$resolution === DisputeResolution::Other ? 'required' : 'nullable', 'string', 'max:1000'],
            ])->validate();
            $dispute->update([
                'status' => DisputeStatus::Resolved,
                'resolution' => $resolution,
                'resolution_notes' => $notes,
                'other_resolution' => $resolution === DisputeResolution::Other ? trim($otherResolution) : null,
                'resolved_by' => $admin->id,
                'resolved_at' => now(),
            ]);

            if ($dispute->damage_report_id) {
                $damageReport = $dispute->damageReport;
                $deposit = $dispute->rental->securityDeposit;

                switch ($resolution) {
                    case DisputeResolution::ApprovedClaim:
                        $damageReport->update(['status' => DamageReportStatus::Accepted]);
                        $deposit?->update([
                            'status' => SecurityDepositStatus::Deducted,
                            'deducted_amount' => $damageReport->proposed_deduction,
                        ]);
                        break;

                    case DisputeResolution::RejectedClaim:
                    case DisputeResolution::FullRefund:
                        $damageReport->update(['status' => DamageReportStatus::Rejected]);
                        $deposit?->update(['status' => SecurityDepositStatus::ReturnEligible, 'deducted_amount' => 0]);
                        break;

                    case DisputeResolution::PartialCompensation:
                        $damageReport->update(['status' => DamageReportStatus::Accepted]);
                        $deposit?->update([
                            'status' => SecurityDepositStatus::Deducted,
                            'deducted_amount' => min($partialAmount ?? 0, (float) $deposit->amount),
                        ]);
                        break;

                    case DisputeResolution::AccountWarning:
                    case DisputeResolution::Other:
                        break;
                }
            }

            $rental = $dispute->rental;
            $message = "Your dispute for \"{$rental->listing->name}\" was resolved: ".($resolution === DisputeResolution::Other ? trim($otherResolution) : $resolution->label()).'.';
            self::notify($rental->renter, NotificationType::DisputeUpdate, 'Dispute resolved', $message, self::urlFor($rental->renter, $rental));
            self::notify($rental->owner, NotificationType::DisputeUpdate, 'Dispute resolved', $message, self::urlFor($rental->owner, $rental));
        });
    }

    /**
     * Flags active rentals whose end date has passed as overdue (and keeps
     * recalculating days_overdue/late_fee for ones already flagged, since
     * both grow the longer the item isn't returned). Returns how many
     * rentals were newly flagged as overdue in this run.
     */
    public static function markOverdueRentals(?Builder $query = null): int
    {
        $newlyOverdue = 0;

        ($query ?? Rental::query())
            ->whereIn('status', [RentalStatus::Active, RentalStatus::Overdue])
            ->pastReturnTime()
            ->each(function (Rental $rental) use (&$newlyOverdue) {
                if (self::synchronizeRentalStatus($rental)) {
                    $newlyOverdue++;
                }
            });

        return $newlyOverdue;
    }

    /**
     * Recheck persisted status under a lock so scheduler and browser refreshes
     * cannot resurrect returned rentals or send duplicate overdue notices.
     */
    public static function synchronizeRentalStatus(Rental $rental): bool
    {
        return DB::transaction(function () use ($rental) {
            $rental = Rental::lockForUpdate()->findOrFail($rental->id);

            if (! in_array($rental->status, [RentalStatus::Active, RentalStatus::Overdue], true)
                || ! $rental->returnTimeHasPassed()) {
                return false;
            }

            $newlyOverdue = $rental->status !== RentalStatus::Overdue;
            $daysOverdue = $rental->currentOverdueDays();
            $rental->fill([
                'status' => RentalStatus::Overdue,
                'days_overdue' => $daysOverdue,
                'late_fee' => $rental->currentLateFee(),
            ]);

            if ($rental->isDirty()) {
                $rental->save();
            }

            if ($newlyOverdue) {
                $message = "\"{$rental->listing->name}\" is now {$daysOverdue} day(s) overdue. Late fee: ₱{$rental->late_fee}.";
                self::notify($rental->renter, NotificationType::RentalOverdue, 'Rental overdue', $message, self::urlFor($rental->renter, $rental));
                self::notify($rental->owner, NotificationType::RentalOverdue, 'Rental overdue', $message, self::urlFor($rental->owner, $rental));
            }

            return $newlyOverdue;
        }, 3);
    }

    /**
     * Notifies renters whose active rental's return date is tomorrow —
     * the "Return reminder" from the spec's notification list. Meant to be
     * run daily alongside markOverdueRentals().
     */
    public static function sendReturnReminders(): int
    {
        $count = 0;

        Rental::query()
            ->where('status', RentalStatus::Active)
            ->whereDate('end_date', now('Asia/Manila')->addDay()->toDateString())
            ->each(function (Rental $rental) use (&$count) {
                self::notify(
                    $rental->renter,
                    NotificationType::ReturnReminder,
                    'Return due tomorrow',
                    "\"{$rental->listing->name}\" is due back tomorrow ({$rental->end_date->format('M d, Y')}).",
                    self::urlFor($rental->renter, $rental),
                );

                $count++;
            });

        return $count;
    }

    private static function notify(User $user, NotificationType $type, string $title, string $message, string $url): void
    {
        if ($user->trashed()) {
            return;
        }
        $user->notify(new TalaNotification($type->value, $title, $message, $url));
    }

    private static function urlFor(User $user, Rental $rental): string
    {
        return $user->id === $rental->owner_id
            ? route('owner.rentals.show', $rental)
            : route('renter.rentals.show', $rental);
    }
}
