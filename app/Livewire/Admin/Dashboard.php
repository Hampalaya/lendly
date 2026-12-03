<?php

namespace App\Livewire\Admin;

use App\Enums\DisputeStatus;
use App\Enums\ListingStatus;
use App\Enums\RentalStatus;
use App\Enums\UserStatus;
use App\Livewire\Concerns\FiltersRecords;
use App\Models\Dispute;
use App\Models\IdentitySubmission;
use App\Models\Listing;
use App\Models\Rental;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Dashboard extends Component
{
    use FiltersRecords;
    use WithPagination;

    #[Url]
    public string $search = '';

    public string $userStatus = 'all';

    public function updatingUserStatus(): void
    {
        $this->resetPage();
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function toggleSuspension(int $userId): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);
        $user = User::findOrFail($userId);

        abort_if($user->isAdmin(), 403, 'Admin accounts cannot be suspended.');
        abort_if($user->id === auth()->id(), 403);

        if ($user->isSuspended()) {
            $user->update(['status' => UserStatus::Active, 'suspended_at' => null, 'suspension_reason' => null]);
        } else {
            $user->update(['status' => UserStatus::Suspended, 'suspended_at' => now(), 'suspension_reason' => 'Suspended by admin']);
        }
    }

    public function render(): View
    {
        abort_unless(auth()->user()?->isAdmin(), 403);
        $users = $this->filterRecords(User::query()
            ->when($this->userStatus !== 'all', fn ($query) => $query->where('status', $this->userStatus))
            ->when($this->search, fn ($query) => $query->where(fn ($q) => $q
                ->where('name', 'like', "%{$this->search}%")
                ->orWhere('email', 'like', "%{$this->search}%")
            ))
            ->orderByDesc('created_at'), [], [])->paginate(10);

        $paidRentals = Rental::query()->whereNotNull('paid_at');
        $currentMonth = now('Asia/Manila')->startOfMonth()->toImmutable();

        $revenueByMonth = (clone $paidRentals)
            ->where('paid_at', '>=', $currentMonth->subMonths(5)->utc())
            ->get(['paid_at', 'commission_amount'])
            ->groupBy(fn (Rental $rental) => $rental->paid_at->copy()->setTimezone('Asia/Manila')->format('Y-m'))
            ->map(fn ($group) => $group->sum('commission_amount'));

        $monthlyRevenue = collect(range(5, 0))->map(function (int $monthsAgo) use ($revenueByMonth, $currentMonth) {
            $date = $currentMonth->subMonths($monthsAgo);
            $key = $date->format('Y-m');
            $total = (float) ($revenueByMonth[$key] ?? 0);

            return [
                'label' => $date->format('M'),
                'value' => $total,
                'display' => '₱'.number_format($total, 0),
                'color' => 'bg-blue-600',
            ];
        });

        $rentalsByStatus = collect(RentalStatus::cases())->map(fn (RentalStatus $status) => [
            'label' => $status->label(),
            'value' => Rental::withCurrentStatus($status)->count(),
            'color' => match ($status->badgeColor()) {
                'amber' => '#d97706',
                'teal' => '#2563eb',
                'green' => '#059669',
                'red' => '#e11d48',
                default => '#94a3b8',
            },
        ])->filter(fn ($row) => $row['value'] > 0)->values();

        return view('livewire.admin.dashboard', [
            'users' => $users,
            'totalUsers' => User::count(),
            'pendingIdentityCount' => IdentitySubmission::where('status', 'pending')->count(),
            'suspendedUsers' => User::where('status', UserStatus::Suspended)->count(),
            'activeListingsCount' => Listing::where('status', ListingStatus::Published)->count(),
            'pendingListingsCount' => Listing::where('status', ListingStatus::PendingApproval)->count(),
            'activeRentalsCount' => Rental::withCurrentStatus(RentalStatus::Active)->count(),
            'completedRentalsCount' => Rental::where('status', RentalStatus::Completed)->count(),
            'overdueRentalsCount' => Rental::withCurrentStatus(RentalStatus::Overdue)->count(),
            'openDisputesCount' => Dispute::where('status', DisputeStatus::Open)->count(),
            'transactionValue' => (clone $paidRentals)->sum('total_amount'),
            'platformRevenue' => (clone $paidRentals)->sum('commission_amount'),
            'monthlyRevenue' => $monthlyRevenue,
            'rentalsByStatus' => $rentalsByStatus,
        ]);
    }
}
