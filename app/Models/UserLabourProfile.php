<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserLabourProfile extends Model
{
    protected $fillable = [
        'user_id',
        'aadhaar_number',
        'aadhaar_front_path',
        'aadhaar_back_path',
        'bank_name',
        'account_name',
        'account_number',
        'ifsc',
        'branch',
        'passbook_path',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
