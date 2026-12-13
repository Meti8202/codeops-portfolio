<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Dish extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'restaurant',
        'restaurant_id',
        'price',
        'cost_price',
        'is_fasting',
        'area',
    ];

    protected function casts(): array
    {
        return [
            'is_fasting' => 'boolean',
            'price' => 'integer',
            'cost_price' => 'integer',
        ];
    }

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Restaurant::class);
    }

    public function scopeInArea(Builder $query, string $area): Builder
    {
        return $query->where('area', $area);
    }

    public function scopeMaxPrice(Builder $query, int $santim): Builder
    {
        return $query->where('price', '<=', $santim);
    }

    public function scopeFastingOnly(Builder $query): Builder
    {
        return $query->where('is_fasting', true);
    }

    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when(
                ! empty($filters['area']),
                fn(Builder $query) => $query->inArea($filters['area'])
            )
            ->when(
                isset($filters['max_price']),
                fn(Builder $query) => $query->maxPrice($filters['max_price'])
            )
            ->when(
                array_key_exists('fasting', $filters),
                fn(Builder $query) => $query->where('is_fasting', (bool) $filters['fasting'])
            );
    }
}
