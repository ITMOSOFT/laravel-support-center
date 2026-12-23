<?php

namespace ItmoSoft\SupportCenter\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use ItmoSoft\SupportCenter\Models\SupportConversation;
use ItmoSoft\SupportCenter\Services\SupportCenter;

class ChatController extends Controller
{
    public function store(Request $request, SupportCenter $support): JsonResponse
    {
        $data = $request->validate([
            'subject' => ['nullable', 'string', 'max:190'],
            'guest_name' => ['nullable', 'string', 'max:190'],
            'guest_email' => ['nullable', 'email', 'max:190'],
            'tenant_id' => ['nullable', 'string', 'max:100'],
            'ticket_id' => ['nullable', 'integer'],
        ]);
        $result = $support->createConversation($data, $request->user());
        return response()->json(['conversation' => $result['conversation'], 'guest_access_token' => $result['guest_access_token']], 201);
    }

    public function claim(Request $request, int $conversation, SupportCenter $support): JsonResponse
    {
        $customer = $request->user();
        abort_unless($customer, 401, 'A customer account is required to recover this conversation.');

        $chat = SupportConversation::query()->findOrFail($conversation);
        $chat = $support->claimGuestConversation($chat, $customer);

        return response()->json(['conversation' => $chat]);
    }

    public function unreadCount(Request $request): JsonResponse
    {
        $customer = $request->user();
        abort_unless($customer, 401);
        $count = \ItmoSoft\SupportCenter\Models\SupportChatMessage::query()
            ->whereNull('read_at')
            ->whereHas('conversation', fn ($q) => $q->where('customer_type', $customer->getMorphClass())->where('customer_id', $customer->getKey()))
            ->where(function ($q) use ($customer) { $q->whereNull('sender_type')->orWhere('sender_type', '!=', $customer->getMorphClass())->orWhere('sender_id', '!=', $customer->getKey()); })
            ->count();
        return response()->json(['data' => ['unread_count' => $count]]);
    }

    public function conversationUnreadCount(Request $request, int $conversation, SupportCenter $support): JsonResponse
    {
        $chat = SupportConversation::query()->findOrFail($conversation);
        $this->authorizeAccess($request, $chat, $support);
        $customer = $request->user();
        $query = $chat->messages()->whereNull('read_at');
        if ($customer && $chat->customer_type === $customer->getMorphClass() && (string) $chat->customer_id === (string) $customer->getKey()) {
            $query->where(function ($q) use ($customer) { $q->whereNull('sender_type')->orWhere('sender_type', '!=', $customer->getMorphClass())->orWhere('sender_id', '!=', $customer->getKey()); });
        } else {
            $query->whereNotNull('sender_type');
        }
        return response()->json(['data' => ['unread_count' => $query->count()]]);
    }

    public function messages(Request $request, int $conversation, SupportCenter $support): JsonResponse
    {
        $chat = SupportConversation::query()->findOrFail($conversation);
        $this->authorizeAccess($request, $chat, $support);
        if ($request->user() && $chat->customer_type === $request->user()->getMorphClass() && (string) $chat->customer_id === (string) $request->user()->getKey()) {
            $chat->messages()->whereNull('read_at')->where(function ($q) use ($request) { $q->whereNull('sender_type')->orWhere('sender_type', '!=', $request->user()->getMorphClass())->orWhere('sender_id', '!=', $request->user()->getKey()); })->update(['read_at' => now()]);
        } elseif (! $request->user()) {
            $chat->messages()->whereNull('read_at')->whereNotNull('sender_type')->update(['read_at' => now()]);
        }
        return response()->json(['messages' => $chat->messages()->orderBy('id')->paginate(50)]);
    }

    public function send(Request $request, int $conversation, SupportCenter $support): JsonResponse
    {
        $data = $request->validate(['message' => ['required', 'string', 'max:10000']]);
        $chat = SupportConversation::query()->findOrFail($conversation);
        $this->authorizeAccess($request, $chat, $support);
        $message = $support->sendChatMessage($chat, $data['message'], $request->user(), $chat->guest_name, $chat->guest_email);
        return response()->json(['message' => $message], 201);
    }

    private function authorizeAccess(Request $request, SupportConversation $chat, SupportCenter $support): void
    {
        $user = $request->user();
        $authorized = $user
            ? (($chat->customer_type === $user->getMorphClass() && (string) $chat->customer_id === (string) $user->getKey())
                || $chat->participants()->where('participant_type', $user->getMorphClass())->where('participant_id', $user->getKey())->exists()
                || ($chat->assigned_agent_type === $user->getMorphClass() && (string) $chat->assigned_agent_id === (string) $user->getKey()))
            : $support->guestCanAccessConversation($chat, (string) $request->bearerToken());
        abort_unless($authorized, 403);
    }
}
