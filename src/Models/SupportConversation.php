<?php

namespace ItmoSoft\SupportCenter\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SupportConversation extends Model
{
    protected $guarded = [];
    protected function casts(): array
    {
        return [
            'guest_token_expires_at' => 'datetime',
            'last_message_at' => 'datetime',
        ];
    }
    public function getTable(): string { return config('support-center.table_prefix', 'support_').'conversations'; }
    public function customer(): MorphTo { return $this->morphTo(); }
    public function assignedAgent(): MorphTo { return $this->morphTo('assigned_agent'); }
    public function ticket() { return $this->belongsTo(SupportTicket::class, 'ticket_id'); }
    public function messages(): HasMany { return $this->hasMany(SupportChatMessage::class, 'conversation_id'); }
    public function participants(): HasMany { return $this->hasMany(SupportConversationParticipant::class, 'conversation_id'); }
    public function activities(): HasMany { return $this->hasMany(SupportActivity::class, 'conversation_id'); }
    public function scopeForTenant(Builder $query, string|int|null $tenantId): Builder { return $query->where('tenant_id', $tenantId); }
}
