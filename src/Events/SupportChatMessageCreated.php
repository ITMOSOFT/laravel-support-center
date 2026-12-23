<?php

namespace ItmoSoft\SupportCenter\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Queue\SerializesModels;
use ItmoSoft\SupportCenter\Models\SupportChatMessage;

class SupportChatMessageCreated implements ShouldBroadcast
{
    use SerializesModels;

    public function __construct(public SupportChatMessage $message) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel('support.conversation.'.$this->message->conversation_id)];
    }

    public function broadcastAs(): string { return 'message.created'; }

    public function broadcastWith(): array
    {
        return [
            'id' => $this->message->id,
            'conversation_id' => $this->message->conversation_id,
            'sender_name' => $this->message->sender_name,
            'body' => $this->message->body,
            'metadata' => $this->message->metadata,
            'created_at' => $this->message->created_at?->toISOString(),
        ];
    }
}
