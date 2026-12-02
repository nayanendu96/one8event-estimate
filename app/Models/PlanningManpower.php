<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlanningManpower extends Model
{
    protected $table = 'planning_manpower';

    protected $fillable = [
        'planning_id',
        'user_id',
        'role',
        'days',
        'rate',
    ];

    protected function casts(): array
    {
        return [
            'days' => 'decimal:2',
            'rate' => 'decimal:2',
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
