<?php

namespace App\Livewire\Messages;

use App\Enums\NotificationType;
use App\Livewire\Messages\Concerns\ListsThreads;
use App\Models\Message;
use App\Models\RentalRequest;
use App\Notifications\TalaNotification;
use App\Support\ConversationNames;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Show extends Component
{
    use ListsThreads;

    public RentalRequest $rentalRequest;

    public string $body = '';

    public function mount(RentalRequest $rentalRequest): void
    {
        $this->authorize('converse', $rentalRequest);

        $this->rentalRequest = $rentalRequest;
    }

    public function send(): void
    {
        $this->authorize('converse', $this->rentalRequest);
        $this->validate(['body' => ['required', 'string', 'max:2000']]);

        $otherParty = $this->rentalRequest->otherPartyFor(auth()->user());
        $this->authorize('converse', $this->rentalRequest);
        abort_if($otherParty->trashed() || $otherParty->isSuspended(), 403, 'This account is unavailable for new messages.');

        Message::create([
            'rental_request_id' => $this->rentalRequest->id,
            'sender_id' => auth()->id(),
            'receiver_id' => $otherParty->id,
            'body' => $this->body,
        ]);

        $otherParty->notify(new TalaNotification(
            NotificationType::NewMessage->value,
            'New message',
            ConversationNames::display(auth()->user()).' sent you a message about "'.$this->rentalRequest->listing->name.'".',
            route('rental-requests.chat', $this->rentalRequest),
        ));

        $this->reset('body');
        $this->dispatch('message-sent');
    }

    public function render(): View
    {
        $this->rentalRequest->refresh();
        $this->authorize('converse', $this->rentalRequest);
        $this->rentalRequest->load(['listing.images', 'listing.owner', 'renter']);
        $otherParty = $this->rentalRequest->otherPartyFor(auth()->user());

        return view('livewire.messages.show', [
            'listing' => $this->rentalRequest->listing,
            'messages' => $this->messagesWith($otherParty),
            'activeId' => $this->rentalRequest->id,
            'otherParty' => $otherParty,
            'otherPartyName' => ConversationNames::display($otherParty),
            'threads' => $this->threadsForCurrentUser(),
        ]);
    }
}
