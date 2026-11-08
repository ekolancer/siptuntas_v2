<?php

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $public_id
 * @property int $content_version
 * @property int $lock_version
 * @property int $audit_report_id
 * @property numeric-string|null $original_amount
 * @property numeric-string|null $initial_btl_amount
 * @property numeric-string|null $effective_baseline_amount
 */
class Finding extends Model
{
    use HasPublicId;

    protected $guarded = ['id', 'public_id'];

    protected function casts(): array
    {
        return [
            'original_amount' => 'decimal:2', 'initial_btl_amount' => 'decimal:2',
            'effective_baseline_amount' => 'decimal:2', 'content_version' => 'integer', 'lock_version' => 'integer',
        ];
    }

    /** @return BelongsTo<AuditReport, $this> */
    public function report(): BelongsTo
    {
        return $this->belongsTo(AuditReport::class, 'audit_report_id');
    }

    /** @return HasMany<Recommendation, $this> */
    public function recommendations(): HasMany
    {
        return $this->hasMany(Recommendation::class)->whereNull('archived_at')->orderBy('sequence');
    }
}
