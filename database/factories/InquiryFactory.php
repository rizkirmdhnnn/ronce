<?php

namespace Database\Factories;

use App\Enums\InquiryStatus;
use App\Models\Inquiry;
use App\Models\Service;
use App\Models\Workspace;
use App\Models\WorkspaceCustomer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Inquiry>
 */
class InquiryFactory extends Factory
{
    protected $model = Inquiry::class;

    public function definition(): array
    {
        return [
            'workspace_id' => Workspace::factory(),
            'workspace_customer_id' => WorkspaceCustomer::factory(),
            'reference' => 'REQ-TEST-'.fake()->unique()->numerify('######'),
            'booking_model' => 'PROJECT_QUOTE',
            'status' => InquiryStatus::New,
            'source' => 'PUBLIC',
            'booker_name' => fake()->name(),
            'booker_email' => fake()->safeEmail(),
            'booker_phone' => '+62812'.fake()->numerify('#######'),
            'service_snapshot' => [
                'name' => 'Demo Service',
                'booking_model' => 'PROJECT_QUOTE',
                'currency' => 'IDR',
                'base_price_minor' => 0,
            ],
            'answers' => ['brief' => 'Contoh brief proyek untuk pengujian otomatis.'],
            'timezone' => 'Asia/Jakarta',
        ];
    }

    public function appointment(): static
    {
        return $this->state(fn () => [
            'booking_model' => 'APPOINTMENT',
            'requested_date' => now('Asia/Jakarta')->addDays(3)->toDateString(),
            'requested_start_time' => '10:00',
        ]);
    }

    public function forCustomer(WorkspaceCustomer $customer): static
    {
        return $this->state(fn () => [
            'workspace_id' => $customer->workspace_id,
            'workspace_customer_id' => $customer->id,
        ]);
    }

    public function forService(Service $service): static
    {
        return $this->state(fn () => [
            'workspace_id' => $service->workspace_id,
            'service_id' => $service->id,
            'booking_model' => $service->booking_model,
            'service_snapshot' => [
                'name' => $service->name,
                'booking_model' => $service->booking_model->value,
                'currency' => $service->currency,
                'base_price_minor' => $service->base_price_minor,
            ],
        ]);
    }
}
