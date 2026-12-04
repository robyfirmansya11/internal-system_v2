<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PettyCashEntry extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['date' => 'date'];
    }

    public function account()
    {
        return $this->belongsTo(PettyCashAccount::class, 'account_id');
    }

    public function actor()
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
