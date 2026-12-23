<?php

namespace ItmoSoft\SupportCenter\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupportTicketMessage extends Model
{
    protected $guarded = [];
    public function getTable(): string { return config('support-center.table_prefix', 'support_').'ticket_messages'; }
    public function ticket(): BelongsTo { return $this->belongsTo(SupportTicket::class, 'ticket_id'); }
    public function sender(): MorphTo { return $this->morphTo(); }
}
