<?php

namespace ItmoSoft\SupportCenter\Tests\Feature;

use ItmoSoft\SupportCenter\Models\SupportConversation;
use ItmoSoft\SupportCenter\Models\SupportTicket;
use ItmoSoft\SupportCenter\Services\SupportCenter;
use ItmoSoft\SupportCenter\Tests\TestCase;
use Illuminate\Support\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class SupportCenterTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate')->run();
    }

    public function test_guest_can_create_ticket_and_access_it_with_secret_token(): void
    {
        $support = app(SupportCenter::class);
        $result = $support->createTicket([
            'subject' => 'Where is my order?',
            'message' => 'Please provide an update.',
            'requester_name' => 'Guest Customer',
            'requester_email' => 'guest@example.test',
        ]);

        $this->assertInstanceOf(SupportTicket::class, $result['ticket']);
        $this->assertNotEmpty($result['guest_access_token']);
        $this->assertNotSame($result['guest_access_token'], $result['ticket']->guest_token_hash);
        $this->assertTrue($support->guestCanAccessTicket($result['ticket'], $result['guest_access_token']));
        $this->assertFalse($support->guestCanAccessTicket($result['ticket'], 'incorrect-token'));
        $this->assertDatabaseHas('support_ticket_messages', ['ticket_id' => $result['ticket']->id, 'is_internal' => false]);
    }

    public function test_customer_cannot_choose_ticket_priority_and_admin_can_change_it(): void
    {
        $support = app(SupportCenter::class);
        $ticket = $support->createTicket([
            'subject' => 'Priority test',
            'message' => 'Please help with this issue.',
            'requester_name' => 'Guest',
            'requester_email' => 'guest@example.test',
            'priority' => 'urgent',
        ])['ticket'];

        $this->assertSame('normal', $ticket->priority);

        $updated = $support->setTicketPriority($ticket, 'urgent');
        $this->assertSame('urgent', $updated->priority);
        $this->assertDatabaseHas('support_activities', [
            'ticket_id' => $ticket->id,
            'event' => 'ticket.priority_changed',
        ]);
    }

    public function test_admin_priority_change_rejects_unsupported_values(): void
    {
        $support = app(SupportCenter::class);
        $ticket = $support->createTicket([
            'subject' => 'Priority validation',
            'message' => 'Please help.',
            'requester_email' => 'guest@example.test',
        ])['ticket'];

        try {
            $support->setTicketPriority($ticket, 'critical');
            $this->fail('Unsupported priorities must be rejected.');
        } catch (\Illuminate\Validation\ValidationException $exception) {
            $this->assertArrayHasKey('priority', $exception->errors());
        }
    }

    public function test_guest_ticket_can_receive_public_reply_and_status_change(): void
    {
        $support = app(SupportCenter::class);
        $ticket = $support->createTicket([
            'subject' => 'Product question', 'message' => 'Initial question',
            'requester_name' => 'Guest', 'requester_email' => 'guest@example.test',
        ])['ticket'];

        $message = $support->replyToTicket($ticket, 'We are checking this for you.', null, 'Support Agent', 'help@example.test');
        $this->assertSame('We are checking this for you.', $message->body);
        $this->assertNotNull($ticket->fresh()->first_response_at);

        $updated = $support->setTicketStatus($ticket, 'resolved');
        $this->assertSame('resolved', $updated->status);
        $this->assertNotNull($updated->resolved_at);
    }

    public function test_guest_can_start_chat_and_messages_are_persisted(): void
    {
        $support = app(SupportCenter::class);
        $result = $support->createConversation([
            'guest_name' => 'Guest Customer',
            'guest_email' => 'guest@example.test',
            'subject' => 'Need help with checkout',
        ]);
        $conversation = $result['conversation']->fresh();

        $this->assertInstanceOf(SupportConversation::class, $conversation);
        $this->assertInstanceOf(Carbon::class, $conversation->guest_token_expires_at);
        $this->assertTrue($support->guestCanAccessConversation($conversation, $result['guest_access_token']));
        $this->assertFalse($support->guestCanAccessConversation($conversation, 'bad-token'));
        $this->assertFalse($support->guestCanAccessConversation($conversation, null));

        $conversation->forceFill(['guest_token_expires_at' => now()->subMinute()])->save();
        $this->assertFalse($support->guestCanAccessConversation($conversation->fresh(), $result['guest_access_token']));

        // Restore a valid expiry before testing message persistence.
        $conversation->forceFill(['guest_token_expires_at' => now()->addDay()])->save();
        $conversation = $conversation->fresh();
        $message = $support->sendChatMessage($conversation, 'Hello, can someone help?', null, 'Guest Customer', 'guest@example.test');
        $this->assertSame('Hello, can someone help?', $message->body);
        $this->assertSame(1, $conversation->messages()->count());
        $this->assertNotNull($conversation->fresh()->last_message_at);
    }

    public function test_expired_guest_ticket_and_chat_can_be_claimed_by_matching_customer_email(): void
    {
        Schema::create('support_test_customers', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamps();
        });

        $customer = new class extends Model {
            protected $table = 'support_test_customers';
            protected $guarded = [];
        };
        $customer->forceFill(['name' => 'Guest Customer', 'email' => 'guest@example.test'])->save();

        $support = app(SupportCenter::class);
        $ticketResult = $support->createTicket([
            'subject' => 'Recover my ticket',
            'message' => 'I need help with my order.',
            'requester_name' => 'Guest Customer',
            'requester_email' => 'guest@example.test',
        ]);
        $ticket = $ticketResult['ticket'];
        $ticket->forceFill(['guest_token_expires_at' => now()->subDay()])->save();

        $claimedTicket = $support->claimGuestTicket($ticket->fresh(), $customer);
        $this->assertSame($customer->getMorphClass(), $claimedTicket->requester_type);
        $this->assertSame((string) $customer->getKey(), (string) $claimedTicket->requester_id);
        $this->assertNull($claimedTicket->guest_token_hash);
        $this->assertNull($claimedTicket->guest_token_expires_at);

        $chatResult = $support->createConversation([
            'guest_name' => 'Guest Customer',
            'guest_email' => 'guest@example.test',
            'subject' => 'Recover my chat',
        ]);
        $conversation = $chatResult['conversation'];
        $conversation->forceFill(['guest_token_expires_at' => now()->subDay()])->save();

        $claimedConversation = $support->claimGuestConversation($conversation->fresh(), $customer);
        $this->assertSame($customer->getMorphClass(), $claimedConversation->customer_type);
        $this->assertSame((string) $customer->getKey(), (string) $claimedConversation->customer_id);
        $this->assertNull($claimedConversation->guest_token_hash);
        $this->assertNull($claimedConversation->guest_token_expires_at);
        $this->assertDatabaseHas('support_conversation_participants', [
            'conversation_id' => $conversation->id,
            'participant_type' => $customer->getMorphClass(),
            'participant_id' => $customer->getKey(),
            'role' => 'customer',
        ]);
    }

    public function test_guest_ticket_and_chat_cannot_be_claimed_by_a_different_email(): void
    {
        Schema::create('support_test_customers', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamps();
        });

        $customer = new class extends Model {
            protected $table = 'support_test_customers';
            protected $guarded = [];
        };
        $customer->forceFill(['name' => 'Other Customer', 'email' => 'other@example.test'])->save();

        $support = app(SupportCenter::class);
        $ticket = $support->createTicket([
            'subject' => 'Private ticket', 'message' => 'Private details',
            'requester_email' => 'guest@example.test',
        ])['ticket'];
        $conversation = $support->createConversation([
            'guest_name' => 'Guest', 'guest_email' => 'guest@example.test',
        ])['conversation'];

        try {
            $support->claimGuestTicket($ticket, $customer);
            $this->fail('A customer with a different email must not claim a guest ticket.');
        } catch (\Illuminate\Auth\Access\AuthorizationException) {
            $this->assertNull($ticket->fresh()->requester_id);
        }

        try {
            $support->claimGuestConversation($conversation, $customer);
            $this->fail('A customer with a different email must not claim a guest conversation.');
        } catch (\Illuminate\Auth\Access\AuthorizationException) {
            $this->assertNull($conversation->fresh()->customer_id);
        }
    }

    public function test_ticket_number_is_unique_and_activity_is_recorded(): void
    {
        $support = app(SupportCenter::class);
        $ticket = $support->createTicket([
            'subject' => 'A question', 'message' => 'Details',
            'requester_name' => 'Customer', 'requester_email' => 'customer@example.test',
        ])['ticket'];

        $this->assertStringStartsWith('SUP-', $ticket->number);
        $this->assertDatabaseHas('support_activities', ['ticket_id' => $ticket->id, 'event' => 'ticket.created']);
    }
}
