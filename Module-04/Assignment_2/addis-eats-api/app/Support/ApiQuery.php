<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

final class ApiQuery
{
    public static function applySort(Builder $query, Request $request, array $allowed, string $default): Builder
    {
        $sort = $request->string('sort', $default)->toString();
        $direction = str_starts_with($sort, '-') ? 'desc' : 'asc';
        $column = ltrim($sort, '-');
        return $query->orderBy(in_array($column, $allowed, true) ? $column : $default, $direction);
    }

    public static function perPage(Request $request, int $default = 15, int $max = 100): int
    {
        return min(max($request->integer('per_page', $default) ?: $default, 1), $max);
    }
}
