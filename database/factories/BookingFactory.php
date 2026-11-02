<?php

namespace Database\Factories;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Inquiry;
use App\Models\Workspace;
use App\Models\WorkspaceCustomer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Booking>
 */
class BookingFactory extends Factory
{
    protected $model = Booking::class;

    public function definition(): array
    {
        return [
            'workspace_id' => Workspace::factory(),
            'inquiry_id' => null,
            'workspace_customer_id' => WorkspaceCustomer::factory(),
            'reference' => 'BKG-TEST-'.fake()->unique()->numerify('######'),
            'booking_model' => 'PROJECT_QUOTE',
            'status' => BookingStatus::PendingReview,
            'timezone' => 'Asia/Jakarta',
            'service_snapshot' => [
                'name' => 'Demo Service',
                'booking_model' => 'PROJECT_QUOTE',
                'currency' => 'IDR',
            ],
            'agreed_total_minor' => 1000000,
            'currency' => 'IDR',
        ];
    }

    public function forInquiry(Inquiry $inquiry): static
    {
        return $this->state(fn () => [
            'workspace_id' => $inquiry->workspace_id,
            'inquiry_id' => $inquiry->id,
            'workspace_customer_id' => $inquiry->workspace_customer_id,
            'booking_model' => $inquiry->booking_model,
            'service_snapshot' => $inquiry->service_snapshot,
        ]);
    }

    public function confirmed(): static
    {
        return $this->state(fn () => [
            'status' => BookingStatus::Confirmed,
            'confirmed_at' => now(),
        ]);
    }
}
