<?php

namespace App\Livewire\Messages\Concerns;

use App\Models\ListingConversation;
use App\Models\Message;
use App\Models\RentalRequest;
use App\Models\User;
use App\Support\ConversationNames;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Livewire\Attributes\Url;

/**
 * Shared between Index and Show so both can render the same left-hand
 * conversation list in the Messenger-style split view — Show needs it
 * alongside the active thread, not just Index.
 */
trait ListsThreads
{
    #[Url]
    public string $search = '';

    public string $threadFilter = 'all';

    public string $threadSort = 'latest';

    public function toggleThreadSort(): void
    {
        $this->threadSort = $this->threadSort === 'latest' ? 'oldest' : 'latest';
    }

    protected function threadsForCurrentUser(): Collection
    {
        $member = auth()->user();
        $latestMessage = fn ($query) => $query->reorder('created_at', 'desc')->orderByDesc('id')->limit(1);
        $unreadMessages = fn ($query) => $query->where('receiver_id', $member->id)->whereNull('read_at');
        $activity = fn ($thread) => [$thread['lastMessage']->created_at, $thread['lastMessage']->id];

        $rentalThreads = $this->rentalRequestsFor($member)
            ->whereHas('messages')
            ->with(['listing.owner', 'renter', 'messages' => $latestMessage])
            ->withCount(['messages as unread_count' => $unreadMessages])
            ->get()
            ->map(fn (RentalRequest $rentalRequest) => [
                'rentalRequest' => $rentalRequest,
                'id' => $rentalRequest->id,
                'url' => route('rental-requests.chat', $rentalRequest),
                'listing' => $rentalRequest->listing,
                'otherParty' => $rentalRequest->otherPartyFor($member),
                'lastMessage' => $rentalRequest->messages->first(),
                'unreadCount' => $rentalRequest->unread_count,
            ]);

        $listingThreads = $this->listingConversationsFor($member)
            ->whereHas('messages')
            ->with(['listing', 'owner', 'renter', 'messages' => $latestMessage])
            ->withCount(['messages as unread_count' => $unreadMessages])
            ->get()
            ->map(fn (ListingConversation $conversation) => [
                'listingConversation' => $conversation,
                'id' => 'listing-'.$conversation->id,
                'url' => route('listing-conversations.show', $conversation),
                'listing' => $conversation->listing,
                'otherParty' => $conversation->otherPartyFor($member),
                'lastMessage' => $conversation->messages->first(),
                'unreadCount' => $conversation->unread_count,
            ]);

        $search = trim($this->search);

        return $rentalThreads->concat($listingThreads)
            ->filter(fn ($thread) => $thread['lastMessage'] !== null)
            ->sortByDesc($activity)
            ->groupBy('otherParty.id')
            ->map(function (Collection $contexts) use ($search) {
                $name = ConversationNames::display($contexts->first()['otherParty']);
                $preview = $contexts
                    ->filter(fn ($thread) => match ($this->threadFilter) {
                        'unread' => $thread['unreadCount'] > 0,
                        'rentals' => isset($thread['rentalRequest']),
                        'listings' => isset($thread['listingConversation']),
                        default => true,
                    })
                    ->first(fn ($thread) => $search === '' || Str::contains($name.' '.$thread['listing']->name, $search, ignoreCase: true));

                return $preview ? array_replace($preview, [
                    'displayName' => $name, 'unreadCount' => $contexts->sum('unreadCount'),
                ]) : null;
            })
            ->filter()
            ->sortBy($activity, SORT_REGULAR, $this->threadSort !== 'oldest')
            ->values();
    }

    protected function messagesWith(User $contact): Collection
    {
        $member = auth()->user();
        $rentalRequests = $this->rentalRequestsFor($member)
            ->where(fn (Builder $query) => $query->where('renter_id', $contact->id)
                ->orWhereRelation('listing', 'owner_id', $contact->id))
            ->select('id');
        $listingConversations = $this->listingConversationsFor($member)
            ->where(fn (Builder $query) => $query->where('renter_id', $contact->id)->orWhere('owner_id', $contact->id))
            ->select('id');

        $participants = [$member->id, $contact->id];
        $messages = Message::query()
            ->whereIn('sender_id', $participants)
            ->whereIn('receiver_id', $participants)
            ->whereColumn('sender_id', '!=', 'receiver_id')
            ->where(fn (Builder $query) => $query->whereIn('listing_conversation_id', $listingConversations)
                ->orWhere(fn (Builder $query) => $query->whereNull('listing_conversation_id')
                    ->whereIn('rental_request_id', $rentalRequests)));

        (clone $messages)->where('receiver_id', $member->id)->whereNull('read_at')->update(['read_at' => now()]);

        return $messages->with(['rentalRequest.listing', 'listingConversation.listing'])
            ->orderBy('created_at')->orderBy('id')->get();
    }

    private function rentalRequestsFor(User $member): Builder
    {
        return RentalRequest::query()->where(function (Builder $query) use ($member) {
            if (session('active_interface') !== 'owner') {
                $query->where('renter_id', $member->id);
            }

            if (session('active_interface') !== 'renter') {
                $query->orWhereRelation('listing', 'owner_id', $member->id);
            }
        });
    }

    private function listingConversationsFor(User $member): Builder
    {
        return ListingConversation::query()->where(function (Builder $query) use ($member) {
            if (session('active_interface') !== 'owner') {
                $query->where('renter_id', $member->id);
            }

            if (session('active_interface') !== 'renter') {
                $query->orWhere('owner_id', $member->id);
            }
        });
    }
}
