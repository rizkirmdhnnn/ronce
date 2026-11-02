<?php

namespace Database\Factories;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    protected $model = Payment::class;

    public function definition(): array
    {
        return [
            'workspace_id' => Workspace::factory(),
            'reference' => 'PAY-TEST-'.fake()->unique()->numerify('######'),
            'amount_minor' => 500000,
            'currency' => 'IDR',
            'method' => PaymentMethod::BankTransfer,
            'status' => PaymentStatus::PendingVerification,
            'received_at' => now()->toDateString(),
        ];
    }

    public function confirmed(): static
    {
        return $this->state(fn () => [
            'status' => PaymentStatus::Confirmed,
            'verified_at' => now(),
        ]);
    }
}
