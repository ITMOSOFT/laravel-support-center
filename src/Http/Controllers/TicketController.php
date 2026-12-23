<?php

namespace ItmoSoft\SupportCenter\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use ItmoSoft\SupportCenter\Models\SupportTicket;
use ItmoSoft\SupportCenter\Services\SupportCenter;

class TicketController extends Controller
{
    public function store(Request $request, SupportCenter $support): JsonResponse
    {
        $data = $request->validate([
            'subject' => ['required', 'string', 'max:190'],
            'message' => ['required', 'string', 'max:30000'],
            'requester_name' => ['nullable', 'string', 'max:190'],
            'requester_email' => ['nullable', 'email', 'max:190'],
            'category_id' => ['nullable', 'integer'],
            'tenant_id' => ['nullable', 'string', 'max:100'],
        ]);
        $result = $support->createTicket($data, $request->user());
        return response()->json([
            'ticket' => $result['ticket']->load('category', 'messages'),
            'guest_access_token' => $result['guest_access_token'],
        ], 201);
    }

    public function claim(Request $request, string $number, SupportCenter $support): JsonResponse
    {
        $customer = $request->user();
        abort_unless($customer, 401, 'A customer account is required to recover this ticket.');

        $ticket = SupportTicket::query()->where('number', $number)->firstOrFail();
        $ticket = $support->claimGuestTicket($ticket, $customer);

        return response()->json(['ticket' => $ticket->load('category', 'publicMessages')]);
    }

    public function show(Request $request, string $number, SupportCenter $support): JsonResponse
    {
        $ticket = SupportTicket::query()->where('number', $number)->firstOrFail();
        $user = $request->user();
        $token = (string) $request->bearerToken();
        $authorized = $user
            ? ($ticket->requester_type === $user->getMorphClass() && (string) $ticket->requester_id === (string) $user->getKey())
            : $support->guestCanAccessTicket($ticket, $token);
        abort_unless($authorized, 403);
        return response()->json(['ticket' => $ticket->load('category', 'publicMessages')]);
    }

    public function reply(Request $request, string $number, SupportCenter $support): JsonResponse
    {
        $data = $request->validate(['message' => ['required', 'string', 'max:30000']]);
        $ticket = SupportTicket::query()->where('number', $number)->firstOrFail();
        $user = $request->user();
        $authorized = $user
            ? ($ticket->requester_type === $user->getMorphClass() && (string) $ticket->requester_id === (string) $user->getKey())
            : $support->guestCanAccessTicket($ticket, (string) $request->bearerToken());
        abort_unless($authorized, 403);
        $message = $support->replyToTicket($ticket, $data['message'], $user, $ticket->requester_name, $ticket->requester_email);
        return response()->json(['message' => $message], 201);
    }
}
