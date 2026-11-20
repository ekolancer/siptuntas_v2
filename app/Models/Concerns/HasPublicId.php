<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Support\Str;

trait HasPublicId
{
    use HasUuids {
        resolveRouteBindingQuery as resolveUuidRouteBindingQuery;
    }

    /** @return list<string> */
    public function uniqueIds(): array
    {
        return ['public_id'];
    }

    public function newUniqueId(): string
    {
        return (string) Str::uuid();
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function resolveRouteBindingQuery($query, $value, $field = null)
    {
        // Existing bookmarks and notifications still carry numeric IDs.
        if ($field === null && filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) !== false) {
            return $query->where($this->getQualifiedKeyName(), $value);
        }

        return $this->resolveUuidRouteBindingQuery($query, $value, $field);
    }
}
