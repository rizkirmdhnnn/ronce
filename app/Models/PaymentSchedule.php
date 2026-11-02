<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $amount_minor
 * @property CarbonImmutable|null $due_date
 */
class PaymentSchedule extends Model
{
    protected $fillable = ['invoice_id', 'label', 'amount_minor', 'due_date', 'sort_order'];

    protected function casts(): array
    {
        return ['amount_minor' => 'integer', 'due_date' => 'date'];
    }

    /** @return BelongsTo<Invoice, $this> */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }
}
