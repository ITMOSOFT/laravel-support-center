<?php

namespace ItmoSoft\SupportCenter\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupportConversationParticipant extends Model
{
    protected $guarded = [];
    protected function casts(): array
    {
        return ['last_read_at' => 'datetime'];
    }
    public function getTable(): string { return config('support-center.table_prefix', 'support_').'conversation_participants'; }
    public function conversation(): BelongsTo { return $this->belongsTo(SupportConversation::class, 'conversation_id'); }
    public function participant(): MorphTo { return $this->morphTo(); }
}
