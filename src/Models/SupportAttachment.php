<?php

namespace ItmoSoft\SupportCenter\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class SupportAttachment extends Model
{
    protected $guarded = [];
    public function getTable(): string { return config('support-center.table_prefix', 'support_').'attachments'; }
    public function attachable(): MorphTo { return $this->morphTo(); }
    public function uploadedBy(): MorphTo { return $this->morphTo('uploaded_by'); }
}
