<?php

use Illuminate\Support\Facades\Route;
use ItmoSoft\SupportCenter\Http\Controllers\ChatController;
use ItmoSoft\SupportCenter\Http\Controllers\TicketController;

$prefix = trim((string) config('support-center.route.prefix', 'support/api'), '/');
Route::middleware((array) config('support-center.route.middleware', ['api']))->prefix($prefix)->group(function () {
    Route::post('tickets', [TicketController::class, 'store'])->name('support.tickets.store');
    Route::post('tickets/{number}/claim', [TicketController::class, 'claim'])->name('support.tickets.claim');
    Route::get('tickets/{number}', [TicketController::class, 'show'])->name('support.tickets.show');
    Route::post('tickets/{number}/messages', [TicketController::class, 'reply'])->name('support.tickets.reply');
    Route::post('conversations', [ChatController::class, 'store'])->name('support.conversations.store');
    Route::get('conversations/unread-count', [ChatController::class, 'unreadCount'])->middleware(['auth:sanctum'])->name('support.conversations.unread-count');
    Route::get('conversations/{conversation}/unread-count', [ChatController::class, 'conversationUnreadCount'])->name('support.conversations.unread-count.single');
    Route::post('conversations/{conversation}/claim', [ChatController::class, 'claim'])->name('support.conversations.claim');
    Route::get('conversations/{conversation}/messages', [ChatController::class, 'messages'])->name('support.conversations.messages');
    Route::post('conversations/{conversation}/messages', [ChatController::class, 'send'])->name('support.conversations.send');
});
