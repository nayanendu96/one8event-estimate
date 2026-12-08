<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Party extends Model
{
    protected $fillable = [
        'business_name',
        'business_shortname',
        'gstin',
        'state',
        'gst_address',
        'current_address',
    ];

    public function contacts(): HasMany
    {
        return $this->hasMany(PartyContact::class)->orderBy('sort_order')->orderBy('id');
    }
}
