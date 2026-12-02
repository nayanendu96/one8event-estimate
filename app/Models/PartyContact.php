<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PartyContact extends Model
{
    protected $fillable = [
        'party_id',
        'name',
        'phone',
        'sort_order',
    ];

    public function party(): BelongsTo
    {
        return $this->belongsTo(Party::class);
    }
}
