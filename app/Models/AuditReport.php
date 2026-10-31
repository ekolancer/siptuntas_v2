<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $lock_version
 */
class AuditReport extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['report_date' => 'date:Y-m-d', 'lock_version' => 'integer'];
    }

    /** @return HasMany<Finding, $this> */
    public function findings(): HasMany
    {
        return $this->hasMany(Finding::class);
    }
}
