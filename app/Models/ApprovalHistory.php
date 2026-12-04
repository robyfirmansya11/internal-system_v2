<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ApprovalHistory extends Model
{
    protected $fillable = ['user_id', 'action', 'status_before', 'status_after', 'approval_level', 'note'];

    protected static function booted(): void
    {
        static::creating(function (self $history) {
            $actor = User::find($history->user_id);
            $history->actor_name = $actor?->name;
            $history->actor_position = $actor?->jabatan;
        });
    }

    public function approvable(): MorphTo
    {
        return $this->morphTo();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
