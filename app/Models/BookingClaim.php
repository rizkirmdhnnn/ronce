<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingClaim extends Model
{
    protected $fillable = [
        'workspace_customer_id', 'customer_account_id', 'inquiry_id', 'method', 'claimed_at',
    ];

    protected function casts(): array
    {
        return ['claimed_at' => 'datetime'];
    }

    /** @return BelongsTo<WorkspaceCustomer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(WorkspaceCustomer::class, 'workspace_customer_id');
    }

    /** @return BelongsTo<CustomerAccount, $this> */
    public function account(): BelongsTo
    {
        return $this->belongsTo(CustomerAccount::class, 'customer_account_id');
    }
}
