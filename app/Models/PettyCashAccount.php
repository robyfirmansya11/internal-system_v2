<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PettyCashAccount extends Model
{
    protected $guarded = [];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function entries()
    {
        return $this->hasMany(PettyCashEntry::class, 'account_id');
    }
}
