<?php

namespace App\Support;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Str;

final class PublicId
{
    public static function where(Builder $query, string $value): Builder
    {
        if (Str::isUuid($value)) {
            return $query->where('public_id', strtolower($value));
        }

        abort_if(filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false, 404);

        return $query->where('id', $value);
    }
}
