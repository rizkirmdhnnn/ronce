<?php

namespace App\Models;

use App\Enums\BookingModel;
use App\Enums\PriceDisplayMode;
use App\Enums\ServiceStatus;
use Database\Factories\ServiceFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property BookingModel $booking_model
 * @property ServiceStatus $status
 * @property PriceDisplayMode $price_display_mode
 * @property int $base_price_minor
 * @property Workspace $workspace
 */
class Service extends Model
{
    /** @use HasFactory<ServiceFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'workspace_id', 'name', 'slug', 'description', 'category', 'status',
        'booking_model', 'price_display_mode', 'base_price_minor', 'currency',
        'duration_minutes', 'slot_interval_minutes', 'buffer_before_minutes',
        'buffer_after_minutes', 'min_lead_time_hours', 'max_booking_days_ahead',
        'capacity', 'instant_confirmation', 'deposit_percent', 'location',
        'cancellation_policy', 'booking_terms', 'is_public', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'status' => ServiceStatus::class,
            'booking_model' => BookingModel::class,
            'price_display_mode' => PriceDisplayMode::class,
            'base_price_minor' => 'integer',
            'duration_minutes' => 'integer',
            'slot_interval_minutes' => 'integer',
            'min_lead_time_hours' => 'integer',
            'max_booking_days_ahead' => 'integer',
            'instant_confirmation' => 'boolean',
            'is_public' => 'boolean',
        ];
    }

    /** @return BelongsTo<Workspace, $this> */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    /** @return HasMany<ServicePackage, $this> */
    public function packages(): HasMany
    {
        return $this->hasMany(ServicePackage::class)->orderBy('sort_order');
    }

    /** @return HasMany<ServiceAddon, $this> */
    public function addons(): HasMany
    {
        return $this->hasMany(ServiceAddon::class)->orderBy('sort_order');
    }

    /** @return HasMany<ServiceFormField, $this> */
    public function formFields(): HasMany
    {
        return $this->hasMany(ServiceFormField::class)->orderBy('sort_order');
    }

    /** @return HasMany<AvailabilityRule, $this> */
    public function availabilityRules(): HasMany
    {
        return $this->hasMany(AvailabilityRule::class)->orderBy('day_of_week');
    }

    /** @return HasMany<AvailabilityException, $this> */
    public function availabilityExceptions(): HasMany
    {
        return $this->hasMany(AvailabilityException::class);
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

    /**
     * @param  Builder<Service>  $query
     * @return Builder<Service>
     */
    public function scopePublished($query)
    {
        return $query->where('status', ServiceStatus::Published->value)->where('is_public', true);
    }

    public function isPublished(): bool
    {
        return $this->status === ServiceStatus::Published && $this->is_public;
    }

    public function defaultPackage(): ?ServicePackage
    {
        return $this->packages->firstWhere('is_default', true) ?? $this->packages->first();
    }

    public function priceLabel(): string
    {
        return match ($this->price_display_mode) {
            PriceDisplayMode::Fixed => 'Rp'.number_format($this->base_price_minor, 0, ',', '.'),
            PriceDisplayMode::StartingFrom => 'Mulai Rp'.number_format($this->base_price_minor, 0, ',', '.'),
            PriceDisplayMode::QuoteRequired => 'Perlu penawaran',
            PriceDisplayMode::NoPublicPrice => 'Hubungi kami',
        };
    }
}
