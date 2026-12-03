<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Vendor extends Model
{
    protected $fillable = [
        'name',
        'short_name',
        'category_id',
        'phone',
        'credit_days',
        'gstin',
        'state',
        'gst_address',
        'contact_name',
        'contact_phone',
        'bank_name',
        'account_holder',
        'account_number',
        'ifsc',
        'branch',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'category_id' => 'integer',
            'credit_days' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(EstimateCategory::class, 'category_id');
    }
}
