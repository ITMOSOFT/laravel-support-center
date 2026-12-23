<?php

namespace ItmoSoft\SupportCenter\Services;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use ItmoSoft\SupportCenter\Events\SupportChatMessageCreated;
use ItmoSoft\SupportCenter\Models\SupportActivity;
use ItmoSoft\SupportCenter\Models\SupportChatMessage;
use ItmoSoft\SupportCenter\Models\SupportConversation;
use ItmoSoft\SupportCenter\Models\SupportConversationParticipant;
use ItmoSoft\SupportCenter\Models\SupportTicket;
use ItmoSoft\SupportCenter\Models\SupportTicketMessage;

class SupportCenter
{
    /** @return array{ticket: SupportTicket, guest_access_token: ?string} */
    public function createTicket(array $data, ?object $requester = null): array
    {
        $guest = $requester === null;
        if ($guest && !config('support-center.guest_access.allow_guest_tickets', true)) {
            throw ValidationException::withMessages(['requester_email' => 'Guest support requests are disabled.']);
        }
        if ($guest && empty($data['requester_email'])) {
            throw ValidationException::withMessages(['requester_email' => 'An email address is required for guest tickets.']);
        }

        $rawToken = $guest ? Str::random(64) : null;
        $ticket = DB::transaction(function () use ($data, $requester, $rawToken) {
            $ticket = SupportTicket::query()->create([
                'number' => $this->ticketNumber(),
                'tenant_id' => $data['tenant_id'] ?? null,
                'category_id' => $data['category_id'] ?? null,
                'requester_type' => $requester?->getMorphClass(),
                'requester_id' => $requester?->getKey(),
                'requester_name' => $data['requester_name'] ?? $requester?->name,
                'requester_email' => $data['requester_email'] ?? $requester?->email,
                'order_type' => isset($data['order']) ? $data['order']->getMorphClass() : null,
                'order_id' => isset($data['order']) ? $data['order']->getKey() : null,
                'subject' => $data['subject'],
                'description' => $data['message'],
                'status' => 'open',
                // Customer-created tickets always start at normal priority.
                // Priority changes are reserved for authorized admin workflows.
                'priority' => 'normal',
                'guest_token_hash' => $rawToken ? hash('sha256', $rawToken) : null,
                'guest_token_expires_at' => $rawToken ? now()->addMinutes((int) config('support-center.guest_access.token_ttl_minutes', 10080)) : null,
            ]);
            SupportTicketMessage::query()->create([
                'ticket_id' => $ticket->id,
                'sender_type' => $requester?->getMorphClass(),
                'sender_id' => $requester?->getKey(),
                'sender_name' => $data['requester_name'] ?? $requester?->name,
                'sender_email' => $data['requester_email'] ?? $requester?->email,
                'body' => $data['message'],
            ]);
            $this->activity($ticket, null, $requester, 'ticket.created');
            return $ticket;
        });

        return ['ticket' => $ticket->load('messages'), 'guest_access_token' => $rawToken];
    }

    public function replyToTicket(SupportTicket $ticket, string $body, ?object $sender = null, ?string $senderName = null, ?string $senderEmail = null, bool $internal = false): SupportTicketMessage
    {
        if (trim($body) === '') {
            throw ValidationException::withMessages(['message' => 'A message is required.']);
        }
        return DB::transaction(function () use ($ticket, $body, $sender, $senderName, $senderEmail, $internal) {
            $message = $ticket->messages()->create([
                'sender_type' => $sender?->getMorphClass(), 'sender_id' => $sender?->getKey(),
                'sender_name' => $senderName ?? $sender?->name,
                'sender_email' => $senderEmail ?? $sender?->email,
                'body' => $body, 'is_internal' => $internal,
            ]);
            if (!$internal && !$ticket->first_response_at) {
                $isSupportReply = $sender !== null
                    || ($senderEmail !== null && strcasecmp($senderEmail, (string) $ticket->requester_email) !== 0);
                if ($isSupportReply) {
                    $ticket->forceFill(['first_response_at' => now()])->save();
                }
            }
            $this->activity($ticket, null, $sender, $internal ? 'ticket.internal_note_added' : 'ticket.replied');
            return $message;
        });
    }

    public function guestCanAccessTicket(SupportTicket $ticket, string $token): bool
    {
        return $ticket->guest_token_hash !== null
            && $ticket->guest_token_expires_at?->isFuture()
            && hash_equals($ticket->guest_token_hash, hash('sha256', $token));
    }

    /** Claim an unowned guest ticket after the customer authenticates with the same email. */
    public function claimGuestTicket(SupportTicket $ticket, object $customer): SupportTicket
    {
        return DB::transaction(function () use ($ticket, $customer) {
            $ticket = SupportTicket::query()->lockForUpdate()->findOrFail($ticket->getKey());
            $type = $customer->getMorphClass();
            $id = (string) $customer->getKey();

            if ($ticket->requester_type === $type && (string) $ticket->requester_id === $id) {
                return $ticket;
            }

            if ($ticket->requester_type !== null || $ticket->requester_id !== null
                || ! filled($customer->email)
                || strcasecmp(trim((string) $ticket->requester_email), trim((string) $customer->email)) !== 0) {
                throw new AuthorizationException('This support ticket cannot be linked to the signed-in customer account.');
            }

            $ticket->forceFill([
                'requester_type' => $type,
                'requester_id' => $customer->getKey(),
                'requester_name' => $ticket->requester_name ?: ($customer->name ?? $customer->email),
                'requester_email' => $customer->email,
                'guest_token_hash' => null,
                'guest_token_expires_at' => null,
            ])->save();

            $this->activity($ticket, null, $customer, 'ticket.claimed_by_customer');

            return $ticket->refresh();
        });
    }

    public function createConversation(array $data, ?object $customer = null): array
    {
        $guest = $customer === null;
        if ($guest && empty($data['guest_email'])) {
            throw ValidationException::withMessages(['guest_email' => 'Guest email is required.']);
        }
        $token = $guest ? Str::random(64) : null;
        $conversation = DB::transaction(function () use ($data, $customer, $token) {
            $conversation = SupportConversation::query()->create([
                'tenant_id' => $data['tenant_id'] ?? null,
                'ticket_id' => $data['ticket_id'] ?? null,
                'customer_type' => $customer?->getMorphClass(),
                'customer_id' => $customer?->getKey(),
                'guest_name' => $data['guest_name'] ?? $customer?->name,
                'guest_email' => $data['guest_email'] ?? $customer?->email,
                'guest_token_hash' => $token ? hash('sha256', $token) : null,
                'guest_token_expires_at' => $token ? now()->addMinutes((int) config('support-center.guest_access.token_ttl_minutes', 10080)) : null,
                'subject' => $data['subject'] ?? 'Customer support chat',
                'status' => 'open',
            ]);
            if ($customer) {
                $conversation->participants()->create(['participant_type' => $customer->getMorphClass(), 'participant_id' => $customer->getKey(), 'role' => 'customer']);
            }
            $this->activity(null, $conversation, $customer, 'chat.started');
            return $conversation;
        });
        return ['conversation' => $conversation, 'guest_access_token' => $token];
    }

    public function guestCanAccessConversation(SupportConversation $conversation, ?string $token): bool
    {
        return $token !== null
            && $token !== ''
            && $conversation->guest_token_hash !== null
            && $conversation->guest_token_expires_at?->isFuture() === true
            && hash_equals($conversation->guest_token_hash, hash('sha256', $token));
    }

    /** Claim an unowned guest conversation after the customer authenticates with the same email. */
    public function claimGuestConversation(SupportConversation $conversation, object $customer): SupportConversation
    {
        return DB::transaction(function () use ($conversation, $customer) {
            $conversation = SupportConversation::query()->lockForUpdate()->findOrFail($conversation->getKey());
            $type = $customer->getMorphClass();
            $id = (string) $customer->getKey();

            if ($conversation->customer_type === $type && (string) $conversation->customer_id === $id) {
                return $conversation;
            }

            if ($conversation->customer_type !== null || $conversation->customer_id !== null
                || ! filled($customer->email)
                || strcasecmp(trim((string) $conversation->guest_email), trim((string) $customer->email)) !== 0) {
                throw new AuthorizationException('This support conversation cannot be linked to the signed-in customer account.');
            }

            $conversation->forceFill([
                'customer_type' => $type,
                'customer_id' => $customer->getKey(),
                'guest_name' => $conversation->guest_name ?: ($customer->name ?? $customer->email),
                'guest_email' => $customer->email,
                'guest_token_hash' => null,
                'guest_token_expires_at' => null,
            ])->save();

            $conversation->participants()->firstOrCreate([
                'participant_type' => $type,
                'participant_id' => $customer->getKey(),
            ], ['role' => 'customer']);

            $this->activity(null, $conversation, $customer, 'chat.claimed_by_customer');

            return $conversation->refresh();
        });
    }

    public function sendChatMessage(SupportConversation $conversation, string $body, ?object $sender = null, ?string $senderName = null, ?string $senderEmail = null, array $metadata = []): SupportChatMessage
    {
        if (trim($body) === '') {
            throw ValidationException::withMessages(['message' => 'A message is required.']);
        }
        $message = DB::transaction(function () use ($conversation, $body, $sender, $senderName, $senderEmail, $metadata) {
            $message = $conversation->messages()->create([
                'sender_type' => $sender?->getMorphClass(), 'sender_id' => $sender?->getKey(),
                'sender_name' => $senderName ?? $sender?->name,
                'sender_email' => $senderEmail ?? $sender?->email,
                'body' => $body, 'metadata' => $metadata,
            ]);
            $conversation->forceFill(['last_message_at' => now()])->save();
            $this->activity(null, $conversation, $sender, 'chat.message_sent', ['message_id' => $message->id]);
            return $message;
        });
        if (config('support-center.chat.broadcast', true)) {
            event(new SupportChatMessageCreated($message));
        }
        return $message;
    }

    public function assignConversation(SupportConversation $conversation, object $agent): SupportConversation
    {
        $conversation->forceFill([
            'assigned_agent_type' => $agent->getMorphClass(),
            'assigned_agent_id' => $agent->getKey(),
            'status' => 'open',
        ])->save();
        $conversation->participants()->firstOrCreate([
            'participant_type' => $agent->getMorphClass(),
            'participant_id' => $agent->getKey(),
        ], ['role' => 'agent']);
        $this->activity(null, $conversation, $agent, 'chat.assigned');
        return $conversation->refresh();
    }

    public function assignTicket(SupportTicket $ticket, object $agent): SupportTicket
    {
        $ticket->forceFill(['assigned_agent_type' => $agent->getMorphClass(), 'assigned_agent_id' => $agent->getKey(), 'status' => 'in_progress'])->save();
        $this->activity($ticket, null, $agent, 'ticket.assigned');
        return $ticket->refresh();
    }

    public function setTicketPriority(SupportTicket $ticket, string $priority, ?object $actor = null): SupportTicket
    {
        if (!in_array($priority, ['low', 'normal', 'high', 'urgent'], true)) {
            throw ValidationException::withMessages(['priority' => 'Unsupported ticket priority.']);
        }

        $ticket->forceFill(['priority' => $priority])->save();
        $this->activity($ticket, null, $actor, 'ticket.priority_changed', ['priority' => $priority]);

        return $ticket->refresh();
    }

    public function setTicketStatus(SupportTicket $ticket, string $status, ?object $actor = null): SupportTicket
    {
        if (!in_array($status, config('support-center.statuses', []), true)) {
            throw ValidationException::withMessages(['status' => 'Unsupported ticket status.']);
        }
        $ticket->forceFill([
            'status' => $status,
            'resolved_at' => $status === 'resolved' ? now() : ($status === 'open' || $status === 'in_progress' ? null : $ticket->resolved_at),
            'closed_at' => $status === 'closed' ? now() : ($status === 'open' || $status === 'in_progress' ? null : $ticket->closed_at),
        ])->save();
        $this->activity($ticket, null, $actor, 'ticket.status_changed', ['status' => $status]);
        return $ticket->refresh();
    }

    private function ticketNumber(): string
    {
        do { $number = 'SUP-'.now()->format('ymd').'-'.Str::upper(Str::random(6)); }
        while (SupportTicket::query()->where('number', $number)->exists());
        return $number;
    }

    private function activity(?SupportTicket $ticket, ?SupportConversation $conversation, ?object $actor, string $event, array $properties = []): void
    {
        SupportActivity::query()->create([
            'ticket_id' => $ticket?->id, 'conversation_id' => $conversation?->id,
            'actor_type' => $actor?->getMorphClass(), 'actor_id' => $actor?->getKey(),
            'event' => $event, 'properties' => $properties,
        ]);
    }
}
