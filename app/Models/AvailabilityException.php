<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AvailabilityException extends Model
{
    protected $fillable = ['service_id', 'date', 'is_closed', 'start_time', 'end_time', 'note'];

    protected function casts(): array
    {
        return ['is_closed' => 'boolean', 'date' => 'date'];
    }

    /** @return BelongsTo<Service, $this> */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }
}
