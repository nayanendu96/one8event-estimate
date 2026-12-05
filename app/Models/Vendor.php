<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Vendor extends Model
{
    public const RATE_UNITS = [
        'hour' => 'Per hour',
        'day' => 'Per day',
        'package' => 'Package',
        'shift' => 'Per shift',
        'event' => 'Per event',
        'person' => 'Per person',
        'sqft' => 'Per sq.ft',
    ];

    protected $fillable = [
        'name',
        'short_name',
        'category_id',
        'phone',
        'credit_days',
        'rate_price',
        'rate_unit',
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
            'rate_price' => 'decimal:2',
        ];
    }

    public function rateLabel(): ?string
    {
        if ($this->rate_price === null || $this->rate_unit === null) {
            return null;
        }

        $unit = self::RATE_UNITS[$this->rate_unit] ?? $this->rate_unit;

        return number_format((float) $this->rate_price, 2).' / '.$unit;
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(EstimateCategory::class, 'category_id');
    }
}
