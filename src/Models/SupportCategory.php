<?php

namespace ItmoSoft\SupportCenter\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SupportCategory extends Model
{
    protected $guarded = [];

    public function getTable(): string
    {
        return config('support-center.table_prefix', 'support_').'categories';
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(SupportTicket::class, 'category_id');
    }
}
