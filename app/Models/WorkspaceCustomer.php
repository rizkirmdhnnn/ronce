<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\WorkspaceCustomerFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property string $name
 * @property string|null $email
 * @property string|null $phone
 * @property string|null $notes
 * @property array<int, string>|null $tags
 * @property CarbonImmutable|null $linked_at
 * @property CustomerAccount|null $account
 */
class WorkspaceCustomer extends Model
{
    /** @use HasFactory<WorkspaceCustomerFactory> */
    use HasFactory;

    protected $fillable = [
        'workspace_id', 'name', 'email', 'phone', 'notes', 'tags',
        'customer_account_id', 'linked_at', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'tags' => 'array',
            'linked_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Workspace, $this> */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    /** @return BelongsTo<CustomerAccount, $this> */
    public function account(): BelongsTo
    {
        return $this->belongsTo(CustomerAccount::class, 'customer_account_id');
    }

    /** @return HasMany<Inquiry, $this> */
    public function inquiries(): HasMany
    {
        return $this->hasMany(Inquiry::class);
    }

    /** @return HasMany<Booking, $this> */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /** @return HasMany<Job, $this> */
    public function jobs(): HasMany
    {
        return $this->hasMany(Job::class);
    }

    /** @return HasMany<Invoice, $this> */
    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }
}
