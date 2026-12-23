<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        $p = config('support-center.table_prefix', 'support_');

        Schema::create($p.'categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create($p.'tickets', function (Blueprint $table) use ($p) {
            $table->id();
            $table->string('number')->unique();
            $table->string('tenant_id')->nullable()->index();
            $table->foreignId('category_id')->nullable()->constrained($p.'categories')->nullOnDelete();
            $table->nullableMorphs('requester', 'sc_tickets_requester_idx');
            $table->string('requester_name')->nullable();
            $table->string('requester_email')->index();
            $table->nullableMorphs('assigned_agent', 'sc_tickets_agent_idx');
            $table->nullableMorphs('order', 'sc_tickets_order_idx');
            $table->string('subject');
            $table->longText('description');
            $table->string('status')->default('open')->index();
            $table->string('priority')->default('normal')->index();
            $table->string('guest_token_hash', 64)->nullable();
            $table->timestamp('guest_token_expires_at')->nullable();
            $table->timestamp('first_response_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
            $table->index(['tenant_id', 'status']);
        });

        Schema::create($p.'ticket_messages', function (Blueprint $table) use ($p) {
            $table->id();
            $table->foreignId('ticket_id')->constrained($p.'tickets')->cascadeOnDelete();
            $table->nullableMorphs('sender', 'sc_ticket_messages_sender_idx');
            $table->string('sender_name')->nullable();
            $table->string('sender_email')->nullable();
            $table->longText('body');
            $table->boolean('is_internal')->default(false)->index();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        Schema::create($p.'conversations', function (Blueprint $table) use ($p) {
            $table->id();
            $table->string('tenant_id')->nullable()->index();
            $table->foreignId('ticket_id')->nullable()->constrained($p.'tickets')->nullOnDelete();
            $table->nullableMorphs('customer', 'sc_conversations_customer_idx');
            $table->string('guest_name')->nullable();
            $table->string('guest_email')->nullable();
            $table->string('guest_token_hash', 64)->nullable();
            $table->timestamp('guest_token_expires_at')->nullable();
            $table->nullableMorphs('assigned_agent', 'sc_conversations_agent_idx');
            $table->string('subject')->nullable();
            $table->string('status')->default('open')->index();
            $table->timestamp('last_message_at')->nullable();
            $table->timestamps();
        });

        Schema::create($p.'conversation_participants', function (Blueprint $table) use ($p) {
            $table->id();
            $table->foreignId('conversation_id')->constrained($p.'conversations')->cascadeOnDelete();
            $table->morphs('participant', 'sc_conv_participant_morph_idx');
            $table->string('role')->default('customer');
            $table->timestamp('last_read_at')->nullable();
            $table->timestamps();
            $table->unique(['conversation_id', 'participant_type', 'participant_id'], 'support_conv_participant_unique');
        });

        Schema::create($p.'chat_messages', function (Blueprint $table) use ($p) {
            $table->id();
            $table->foreignId('conversation_id')->constrained($p.'conversations')->cascadeOnDelete();
            $table->nullableMorphs('sender', 'sc_chat_messages_sender_idx');
            $table->string('sender_name')->nullable();
            $table->string('sender_email')->nullable();
            $table->longText('body');
            $table->json('metadata')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            $table->index(['conversation_id', 'created_at']);
        });

        Schema::create($p.'attachments', function (Blueprint $table) {
            $table->id();
            $table->morphs('attachable', 'sc_attachments_attachable_idx');
            $table->string('disk');
            $table->string('path');
            $table->string('original_name');
            $table->string('mime_type')->nullable();
            $table->unsignedBigInteger('size')->default(0);
            $table->nullableMorphs('uploaded_by', 'sc_attachments_uploader_idx');
            $table->timestamps();
        });

        Schema::create($p.'activities', function (Blueprint $table) use ($p) {
            $table->id();
            $table->foreignId('ticket_id')->nullable()->constrained($p.'tickets')->cascadeOnDelete();
            $table->foreignId('conversation_id')->nullable()->constrained($p.'conversations')->cascadeOnDelete();
            $table->nullableMorphs('actor', 'sc_activities_actor_idx');
            $table->string('event');
            $table->json('properties')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        $p = config('support-center.table_prefix', 'support_');
        foreach (['activities', 'attachments', 'chat_messages', 'conversation_participants', 'conversations', 'ticket_messages', 'tickets', 'categories'] as $table) {
            Schema::dropIfExists($p.$table);
        }
    }
};
