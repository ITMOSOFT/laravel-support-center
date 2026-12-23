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

    public function messages(Request $request, int $conversation, SupportCenter $support): JsonResponse
    {
        $chat = SupportConversation::query()->findOrFail($conversation);
        $this->authorizeAccess($request, $chat, $support);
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
