<?php

namespace Database\Factories;

use App\Enums\QuotationStatus;
use App\Models\Inquiry;
use App\Models\Quotation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Quotation>
 */
class QuotationFactory extends Factory
{
    protected $model = Quotation::class;

    public function definition(): array
    {
        return [
            'inquiry_id' => Inquiry::factory(),
            'version' => 1,
            'reference' => 'QTN-TEST-'.fake()->unique()->numerify('######'),
            'status' => QuotationStatus::Draft,
            'currency' => 'IDR',
            'subtotal_minor' => 1000000,
            'discount_minor' => 0,
            'total_minor' => 1000000,
            'valid_until' => now()->addDays(14)->toDateString(),
            'terms' => 'Contoh syarat penawaran.',
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Quotation $quotation) {
            if ($quotation->items()->count() === 0) {
                $quotation->items()->create([
                    'description' => 'Paket layanan',
                    'quantity' => 1,
                    'unit_price_minor' => $quotation->subtotal_minor,
                    'total_minor' => $quotation->subtotal_minor,
                    'sort_order' => 0,
                ]);
            }
        });
    }

    public function sent(): static
    {
        return $this->state(fn () => [
            'status' => QuotationStatus::Sent,
            'sent_at' => now(),
        ]);
    }
}
