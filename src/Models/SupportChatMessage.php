<?php

namespace ItmoSoft\SupportCenter\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupportChatMessage extends Model
{
    protected $guarded = [];
    protected function casts(): array { return ['metadata' => 'array', 'read_at' => 'datetime']; }
    public function getTable(): string { return config('support-center.table_prefix', 'support_').'chat_messages'; }
    public function conversation(): BelongsTo { return $this->belongsTo(SupportConversation::class, 'conversation_id'); }
    public function sender(): MorphTo { return $this->morphTo(); }
}
