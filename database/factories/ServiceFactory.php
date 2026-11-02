<?php

namespace Database\Factories;

use App\Enums\BookingModel;
use App\Enums\PriceDisplayMode;
use App\Enums\ServiceStatus;
use App\Models\AvailabilityRule;
use App\Models\Service;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Service>
 */
class ServiceFactory extends Factory
{
    protected $model = Service::class;

    public function definition(): array
    {
        $name = implode(' ', (array) fake()->unique()->words(3));

        return [
            'workspace_id' => Workspace::factory(),
            'name' => Str::title($name),
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(4)),
            'description' => fake()->sentence(),
            'category' => 'Fotografi',
            'status' => ServiceStatus::Draft,
            'booking_model' => BookingModel::Appointment,
            'price_display_mode' => PriceDisplayMode::Fixed,
            'base_price_minor' => 750000,
            'currency' => 'IDR',
            'duration_minutes' => 60,
            'slot_interval_minutes' => 60,
            'min_lead_time_hours' => 1,
            'max_booking_days_ahead' => 60,
            'instant_confirmation' => false,
            'deposit_percent' => 0,
            'is_public' => true,
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Service $service) {
            if ($service->booking_model === BookingModel::Appointment && $service->availabilityRules()->count() === 0) {
                foreach ([1, 2, 3, 4, 5, 6] as $day) {
                    AvailabilityRule::query()->create([
                        'service_id' => $service->id,
                        'day_of_week' => $day,
                        'start_time' => '09:00',
                        'end_time' => '17:00',
                        'is_active' => true,
                    ]);
                }
            }
        });
    }

    public function appointment(): static
    {
        return $this->state(fn () => [
            'booking_model' => BookingModel::Appointment,
            'status' => ServiceStatus::Published,
            'is_public' => true,
        ]);
    }

    public function event(): static
    {
        return $this->state(fn () => [
            'booking_model' => BookingModel::EventDate,
            'status' => ServiceStatus::Published,
            'is_public' => true,
            'price_display_mode' => PriceDisplayMode::StartingFrom,
        ]);
    }

    public function project(): static
    {
        return $this->state(fn () => [
            'booking_model' => BookingModel::ProjectQuote,
            'status' => ServiceStatus::Published,
            'is_public' => true,
            'price_display_mode' => PriceDisplayMode::QuoteRequired,
            'base_price_minor' => 0,
        ]);
    }

    public function published(): static
    {
        return $this->state(fn () => ['status' => ServiceStatus::Published]);
    }

    public function draft(): static
    {
        return $this->state(fn () => ['status' => ServiceStatus::Draft]);
    }

    public function forWorkspace(Workspace $workspace): static
    {
        return $this->state(fn () => ['workspace_id' => $workspace->id]);
    }
}
