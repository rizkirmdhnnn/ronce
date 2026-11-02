<?php

namespace App\Models;

use App\Enums\DeliveryVisibility;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property DeliveryVisibility $visibility
 */
class JobDeliveryLink extends Model
{
    protected $fillable = ['job_id', 'label', 'url', 'visibility', 'created_by'];

    protected function casts(): array
    {
        return ['visibility' => DeliveryVisibility::class];
    }

    /** @return BelongsTo<Job, $this> */
    public function job(): BelongsTo
    {
        return $this->belongsTo(Job::class);
    }
}
