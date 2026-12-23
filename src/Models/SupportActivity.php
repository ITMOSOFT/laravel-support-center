<?php

namespace ItmoSoft\SupportCenter\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class SupportActivity extends Model
{
    protected $guarded = [];
    protected function casts(): array { return ['properties' => 'array']; }
    public function getTable(): string { return config('support-center.table_prefix', 'support_').'activities'; }
    public function actor(): MorphTo { return $this->morphTo(); }
}
