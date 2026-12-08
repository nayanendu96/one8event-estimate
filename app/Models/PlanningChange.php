<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlanningChange extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'planning_id',
        'user_id',
        'user_name',
        'batch',
        'subject',
        'field',
        'from_value',
        'to_value',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function planning(): BelongsTo
    {
        return $this->belongsTo(Planning::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
