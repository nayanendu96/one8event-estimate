<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlanningLine extends Model
{
    protected $fillable = [
        'planning_id',
        'row_id',
        'category_id',
        'category_name',
        'sort',
        'item_name',
        'description',
        'size',
        'unit',
        'qty',
        'client_rate',
        'b2v_rate',
        'vendor_id',
        'agreed_rate',
        'gst_rate',
        'amount',
        'gst_amount',
        'removed',
    ];

    protected function casts(): array
    {
        return [
            'client_rate' => 'decimal:2',
            'b2v_rate' => 'decimal:2',
            'agreed_rate' => 'decimal:2',
            'gst_rate' => 'decimal:2',
            'amount' => 'decimal:2',
            'gst_amount' => 'decimal:2',
            'removed' => 'boolean',
        ];
    }

    public function planning(): BelongsTo
    {
        return $this->belongsTo(Planning::class);
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function gross(): float
    {
        return round((float) $this->amount + (float) $this->gst_amount, 2);
    }
}
