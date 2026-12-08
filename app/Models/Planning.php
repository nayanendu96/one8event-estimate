<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class Planning extends Model
{
    protected $fillable = [
        'estimate_id',
        'company_name',
        'event_date',
        'notes',
        'marked_complete',
    ];

    protected function casts(): array
    {
        return [
            'event_date' => 'date',
            'marked_complete' => 'boolean',
        ];
    }

    public function estimate(): BelongsTo
    {
        return $this->belongsTo(Estimate::class, 'estimate_id', 'id');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(PlanningLine::class)->orderBy('sort')->orderBy('id');
    }

    public function manpower(): HasMany
    {
        return $this->hasMany(PlanningManpower::class)->orderBy('id');
    }

    public function advances(): HasMany
    {
        return $this->hasMany(PlanningAdvance::class)->orderByDesc('paid_on')->orderByDesc('id');
    }

    public function changes(): HasMany
    {
        return $this->hasMany(PlanningChange::class)->orderByDesc('id');
    }

    public function changeGroups(): Collection
    {
        $changes = $this->relationLoaded('changes')
            ? $this->getRelation('changes')
            : $this->changes()->get();

        return $changes->groupBy('batch');
    }
}
