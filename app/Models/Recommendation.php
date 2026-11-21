<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $content_version
 * @property int|null $current_submission_id
 * @property int|null $current_review_id
 * @property int|null $current_finalization_id
 * @property string $business_status
 * @property string $workflow_stage
 * @property numeric-string|null $original_baseline_amount
 * @property numeric-string|null $effective_baseline_amount
 */
class Recommendation extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['original_baseline_amount' => 'decimal:2', 'effective_baseline_amount' => 'decimal:2'];
    }

    /** @return BelongsTo<Finding, $this> */
    public function finding(): BelongsTo
    {
        return $this->belongsTo(Finding::class);
    }
}
