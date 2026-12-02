<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserDriverProfile extends Model
{
    protected $fillable = [
        'user_id',
        'licence_number',
        'licence_expiry',
        'licence_image_path',
        'vehicle_number',
        'vehicle_type',
    ];

    protected function casts(): array
    {
        return [
            'licence_expiry' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
