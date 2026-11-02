<?php

namespace Database\Factories;

use App\Enums\JobStatus;
use App\Models\Booking;
use App\Models\Job;
use App\Models\Workspace;
use App\Models\WorkspaceCustomer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Job>
 */
class JobFactory extends Factory
{
    protected $model = Job::class;

    public function definition(): array
    {
        return [
            'workspace_id' => Workspace::factory(),
            'booking_id' => null,
            'workspace_customer_id' => WorkspaceCustomer::factory(),
            'reference' => 'JOB-TEST-'.fake()->unique()->numerify('######'),
            'title' => fake()->sentence(3),
            'status' => JobStatus::NotStarted,
        ];
    }

    public function forBooking(Booking $booking): static
    {
        return $this->state(fn () => [
            'workspace_id' => $booking->workspace_id,
            'booking_id' => $booking->id,
            'quotation_id' => $booking->quotation_id,
            'workspace_customer_id' => $booking->workspace_customer_id,
        ]);
    }
}
