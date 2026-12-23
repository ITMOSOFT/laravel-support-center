<?php

namespace ItmoSoft\SupportCenter\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SupportTicket extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['guest_token_expires_at' => 'datetime', 'first_response_at' => 'datetime', 'resolved_at' => 'datetime', 'closed_at' => 'datetime'];
    }

    public function getTable(): string { return config('support-center.table_prefix', 'support_').'tickets'; }
    public function category(): BelongsTo { return $this->belongsTo(SupportCategory::class, 'category_id'); }
    public function requester(): MorphTo { return $this->morphTo(); }
    public function assignedAgent(): MorphTo { return $this->morphTo('assigned_agent'); }
    public function order(): MorphTo { return $this->morphTo(); }
    public function messages(): HasMany { return $this->hasMany(SupportTicketMessage::class, 'ticket_id'); }
    public function publicMessages(): HasMany { return $this->messages()->where('is_internal', false); }
    public function activities(): HasMany { return $this->hasMany(SupportActivity::class, 'ticket_id'); }

    public function scopeForTenant(Builder $query, string|int|null $tenantId): Builder
    {
        return $query->where('tenant_id', $tenantId);
    }
}
