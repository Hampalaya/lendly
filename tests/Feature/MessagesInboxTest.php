<?php

namespace Tests\Feature;

use App\Enums\ListingStatus;
use App\Livewire\Messages\Index as MessagesIndex;
use App\Livewire\Messages\ListingChat;
use App\Livewire\Messages\ListingShow;
use App\Livewire\Messages\Show as MessagesShow;
use App\Models\Category;
use App\Models\Listing;
use App\Models\ListingConversation;
use App\Models\Message;
use App\Models\RentalRequest;
use App\Models\User;
use App\Notifications\TalaNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

// FR-33: users can view their complete message history, organized per conversation thread.
class MessagesInboxTest extends TestCase
{
    use RefreshDatabase;

    private function listingFor(User $owner): Listing
    {
        $category = Category::firstOrCreate(['slug' => 'inbox-tools'], ['name' => 'Inbox Tools']);

        return Listing::create([
            'owner_id' => $owner->id,
            'category_id' => $category->id,
            'name' => 'Inbox Item',
            'description' => 'x',
            'condition' => 'good',
            'price_per_day' => 100,
            'security_deposit' => 500,
            'location' => 'Manila',
            'max_rental_duration_days' => 10,
            'status' => ListingStatus::Published,
            'is_available' => true,
            'pickup_available' => true,
        ]);
    }

    private function requestFor(User $owner, User $renter, Listing $listing): RentalRequest
    {
        return RentalRequest::create([
            'listing_id' => $listing->id,
            'renter_id' => $renter->id,
            'start_date' => now()->addDays(3),
            'end_date' => now()->addDays(5),
            'rental_days' => 3,
            'fulfillment_method' => 'pickup',
            'rental_fee' => 300,
            'commission_rate' => 10,
            'commission_amount' => 30,
            'security_deposit' => 500,
            'total_amount' => 830,
            'status' => 'requested',
        ]);
    }

    public function test_inbox_shows_one_thread_per_conversation_with_the_latest_message_preview(): void
    {
        $owner = User::factory()->create();
        $renterA = User::factory()->create();
        $renterB = User::factory()->create();
        $listing = $this->listingFor($owner);

        $requestA = $this->requestFor($owner, $renterA, $listing);
        $requestB = $this->requestFor($owner, $renterB, $listing);

        Message::create(['rental_request_id' => $requestA->id, 'sender_id' => $renterA->id, 'receiver_id' => $owner->id, 'body' => 'Hi from A']);
        Message::create(['rental_request_id' => $requestA->id, 'sender_id' => $owner->id, 'receiver_id' => $renterA->id, 'body' => 'Hi back']);
        Message::create(['rental_request_id' => $requestB->id, 'sender_id' => $renterB->id, 'receiver_id' => $owner->id, 'body' => 'Hi from B']);

        $component = Livewire::actingAs($owner)->test(MessagesIndex::class);
        $threads = $component->viewData('threads');

        $this->assertCount(2, $threads, 'one thread per conversation, not per message');

        $threadA = $threads->firstWhere(fn ($t) => $t['rentalRequest']->id === $requestA->id);
        $this->assertSame('Hi back', $threadA['lastMessage']->body, 'preview must be the latest message, not the first one');

        $this->actingAs($owner)->get(route('messages.index'))
            ->assertOk()
            ->assertSee('Hi back')
            ->assertSee('Hi from B');
    }

    public function test_a_request_with_no_messages_yet_does_not_appear_in_the_inbox(): void
    {
        $owner = User::factory()->create();
        $renter = User::factory()->create();
        $listing = $this->listingFor($owner);
        $this->requestFor($owner, $renter, $listing);

        $component = Livewire::actingAs($owner)->test(MessagesIndex::class);
        $this->assertCount(0, $component->viewData('threads'));
    }

    public function test_inbox_groups_inquiries_and_bookings_by_member_and_opens_the_combined_history(): void
    {
        $owner = User::factory()->create();
        $alice = User::factory()->create(['name' => 'Alice Santos']);
        $anotherAlice = User::factory()->create(['name' => 'Alice Santos']);
        $drill = $this->listingFor($owner);
        $drill->update(['name' => 'Power Drill']);
        $camera = $this->listingFor($owner);
        $camera->update(['name' => 'Cinema Camera']);
        $request = $this->requestFor($owner, $alice, $drill);
        $inquiry = ListingConversation::create([
            'listing_id' => $camera->id,
            'renter_id' => $alice->id,
            'owner_id' => $owner->id,
            'conversation_names' => [$alice->id => 'Old demo alias'],
        ]);
        $otherRequest = $this->requestFor($owner, $anotherAlice, $drill);
        $bookingMessage = $request->messages()->create([
            'sender_id' => $alice->id, 'receiver_id' => $owner->id, 'body' => 'Drill pickup time',
        ]);
        $inquiryMessage = $inquiry->messages()->create([
            'sender_id' => $alice->id, 'receiver_id' => $owner->id, 'body' => 'Camera availability',
        ]);
        $otherMessage = $otherRequest->messages()->create([
            'sender_id' => $anotherAlice->id, 'receiver_id' => $owner->id, 'body' => 'Different account history',
        ]);

        $inbox = Livewire::actingAs($owner)->test(MessagesIndex::class);
        $threads = $inbox->viewData('threads');
        $this->assertCount(2, $threads);
        $thread = $threads->first(fn ($thread) => $thread['otherParty']->is($alice));
        $this->assertSame('Alice Santos', $thread['displayName']);
        $this->assertSame('Camera availability', $thread['lastMessage']->body);
        $this->assertSame(2, $thread['unreadCount']);
        $inbox->set('search', 'Power Drill')->assertSee('Drill pickup time')->assertDontSee('Camera availability');
        $inbox->set('search', '')->set('threadFilter', 'rentals')
            ->assertSee('Drill pickup time')->assertDontSee('Camera availability');

        $conversation = Livewire::actingAs($owner)->test(ListingShow::class, ['conversation' => $inquiry])
            ->assertSeeInOrder(['Drill pickup time', 'Camera availability'])
            ->assertDontSee('Old demo alias');
        $this->assertSame(
            ['Drill pickup time', 'Camera availability'],
            $conversation->viewData('messages')->pluck('body')->all(),
        );

        $this->assertNotNull($bookingMessage->fresh()->read_at);
        $this->assertNotNull($inquiryMessage->fresh()->read_at);
        $this->assertNull($otherMessage->fresh()->read_at);

        Livewire::actingAs($owner)->test(MessagesShow::class, ['rentalRequest' => $request])
            ->set('body', 'Pickup at ten.')->call('send')->assertHasNoErrors();
        $this->assertDatabaseHas('messages', [
            'rental_request_id' => $request->id, 'receiver_id' => $alice->id, 'body' => 'Pickup at ten.',
        ]);
    }

    public function test_search_filters_both_chat_types_by_person_or_item_without_replacing_the_active_chat(): void
    {
        $owner = User::factory()->create();
        $alice = User::factory()->create(['name' => 'Alice Santos']);
        $bob = User::factory()->create(['name' => 'Bob Reyes']);
        $drill = $this->listingFor($owner);
        $drill->update(['name' => 'Power Drill']);
        $camera = $this->listingFor($owner);
        $camera->update(['name' => 'Cinema Camera']);
        $request = $this->requestFor($owner, $alice, $drill);
        Message::create(['rental_request_id' => $request->id, 'sender_id' => $alice->id, 'receiver_id' => $owner->id, 'body' => 'Drill question']);
        $conversation = ListingConversation::create(['listing_id' => $camera->id, 'renter_id' => $bob->id, 'owner_id' => $owner->id]);
        $conversation->messages()->create(['sender_id' => $bob->id, 'receiver_id' => $owner->id, 'body' => 'Camera question']);

        $component = Livewire::actingAs($owner)->test(MessagesIndex::class)->assertSee('Search people or items');
        $this->assertCount(2, $component->viewData('threads'));
        $component->set('search', 'ALICE')->assertSee('Drill question')->assertDontSee('Camera question');
        $component->set('search', '  camera  ')->assertSee('Camera question')->assertDontSee('Drill question');
        $component->set('search', 'nonexistent')->assertSee('No conversations found');
        $this->assertCount(0, $component->viewData('threads'));
        $component->set('search', '');
        $this->assertCount(2, $component->viewData('threads'));

        $listingChat = Livewire::actingAs($owner)->test(ListingChat::class, ['conversation' => $conversation])
            ->set('search', 'Alice')->assertSee('Camera question');
        $this->assertSame([$request->id], $listingChat->viewData('threads')->pluck('id')->all());
        $rentalChat = Livewire::actingAs($owner)->test(MessagesShow::class, ['rentalRequest' => $request])
            ->set('search', 'Bob')->assertSee('Drill question');
        $this->assertSame(['listing-'.$conversation->id], $rentalChat->viewData('threads')->pluck('id')->all());
    }

    public function test_custom_and_google_display_names_appear_in_the_inbox_and_header_and_can_be_searched(): void
    {
        $owner = User::factory()->create([
            'name' => 'Owner Profile Name',
            'chat_display_name' => 'Jamie',
            'google_id' => 'verified-google-owner',
            'google_display_name' => 'Owner Google Name',
        ]);
        $renter = User::factory()->create();
        $request = $this->requestFor($owner, $renter, $this->listingFor($owner));
        $request->messages()->create([
            'sender_id' => $owner->id, 'receiver_id' => $renter->id, 'body' => 'Pickup details',
        ]);
        $this->withSession(['active_interface' => 'renter']);

        Livewire::actingAs($renter)->test(MessagesIndex::class)
            ->set('search', 'Jamie')->assertSee('Jamie')->assertSee('Pickup details');
        Livewire::actingAs($renter)->test(MessagesShow::class, ['rentalRequest' => $request])
            ->assertSee('Jamie')->assertDontSee('Owner Google Name')->assertDontSee('Owner Profile Name');

        $owner->update(['chat_display_name' => null]);

        Livewire::actingAs($renter)->test(MessagesIndex::class)
            ->set('search', 'Owner Google Name')->assertSee('Owner Google Name')->assertSee('Pickup details');
        Livewire::actingAs($renter)->test(MessagesShow::class, ['rentalRequest' => $request])
            ->assertSee('Owner Google Name')->assertDontSee('Jamie');
    }

    public function test_unread_count_per_thread_is_correct(): void
    {
        $owner = User::factory()->create();
        $renter = User::factory()->create();
        $listing = $this->listingFor($owner);
        $request = $this->requestFor($owner, $renter, $listing);

        Message::create(['rental_request_id' => $request->id, 'sender_id' => $renter->id, 'receiver_id' => $owner->id, 'body' => 'One']);
        Message::create(['rental_request_id' => $request->id, 'sender_id' => $renter->id, 'receiver_id' => $owner->id, 'body' => 'Two']);

        $component = Livewire::actingAs($owner)->test(MessagesIndex::class);
        $thread = $component->viewData('threads')->first();

        $this->assertSame(2, $thread['unreadCount']);
    }

    public function test_messages_and_chat_access_are_separate_for_each_interface(): void
    {
        $member = User::factory()->create();
        $other = User::factory()->create();
        $ownerRequest = $this->requestFor($member, $other, $this->listingFor($member));
        $renterRequest = $this->requestFor($other, $member, $this->listingFor($other));

        foreach ([$ownerRequest, $renterRequest] as $request) {
            Message::create(['rental_request_id' => $request->id, 'sender_id' => $other->id, 'receiver_id' => $member->id, 'body' => 'Message for request '.$request->id]);
        }

        $this->withSession(['active_interface' => 'owner']);
        $threads = Livewire::actingAs($member)->test(MessagesIndex::class)->viewData('threads');
        $this->assertSame([$ownerRequest->id], $threads->pluck('rentalRequest.id')->all());
        $this->assertSame(1, $member->unreadMessagesCount());
        Livewire::actingAs($member)->test(MessagesShow::class, ['rentalRequest' => $renterRequest])->assertForbidden();
        Livewire::actingAs($member)->test(MessagesShow::class, ['rentalRequest' => $ownerRequest])
            ->assertDontSee('Message for request '.$renterRequest->id);

        $this->withSession(['active_interface' => 'renter']);
        $threads = Livewire::actingAs($member)->test(MessagesIndex::class)->viewData('threads');
        $this->assertSame([$renterRequest->id], $threads->pluck('rentalRequest.id')->all());
        $this->assertSame(1, $member->unreadMessagesCount());
        Livewire::actingAs($member)->test(MessagesShow::class, ['rentalRequest' => $ownerRequest])->assertForbidden();
    }

    public function test_notifications_only_show_activity_for_the_selected_interface(): void
    {
        $member = User::factory()->create();
        $other = User::factory()->create();
        $ownerRequest = $this->requestFor($member, $other, $this->listingFor($member));
        $renterRequest = $this->requestFor($other, $member, $this->listingFor($other));

        foreach ([
            'Owner request' => route('owner.rental-requests.index'),
            'Renter request' => route('renter.rental-requests.index'),
            'Owner chat' => route('rental-requests.chat', $ownerRequest),
            'Renter chat' => route('rental-requests.chat', $renterRequest),
        ] as $title => $url) {
            $member->notify(new TalaNotification('new_message', $title, 'Activity', $url));
        }

        $this->actingAs($member)->withSession(['active_interface' => 'owner']);
        $this->get('/notifications')->assertOk()->assertSee('Owner request')->assertSee('Owner chat')
            ->assertDontSee('Renter request')->assertDontSee('Renter chat');

        $this->withSession(['active_interface' => 'renter']);
        $this->get('/notifications')->assertOk()->assertSee('Renter request')->assertSee('Renter chat')
            ->assertDontSee('Owner request')->assertDontSee('Owner chat');
    }
}
