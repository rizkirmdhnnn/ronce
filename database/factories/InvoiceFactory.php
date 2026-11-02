<?php

namespace Database\Factories;

use App\Enums\InvoiceDocumentStatus;
use App\Models\Invoice;
use App\Models\Workspace;
use App\Models\WorkspaceCustomer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Invoice>
 */
class InvoiceFactory extends Factory
{
    protected $model = Invoice::class;

    public function definition(): array
    {
        return [
            'workspace_id' => Workspace::factory(),
            'workspace_customer_id' => WorkspaceCustomer::factory(),
            'number' => 'INV-TEST-'.fake()->unique()->numerify('######'),
            'document_status' => InvoiceDocumentStatus::Draft,
            'currency' => 'IDR',
            'subtotal_minor' => 1000000,
            'discount_minor' => 0,
            'total_minor' => 1000000,
            'due_date' => now()->addDays(7)->toDateString(),
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Invoice $invoice) {
            if ($invoice->items()->count() === 0) {
                $invoice->items()->create([
                    'description' => 'Layanan',
                    'quantity' => 1,
                    'unit_price_minor' => $invoice->subtotal_minor,
                    'total_minor' => $invoice->subtotal_minor,
                    'sort_order' => 0,
                ]);
            }
        });
    }

    public function issued(): static
    {
        return $this->state(fn () => [
            'document_status' => InvoiceDocumentStatus::Issued,
            'issue_date' => now()->toDateString(),
            'issued_at' => now(),
        ])->afterCreating(function (Invoice $invoice) {
            if ($invoice->schedules()->count() === 0) {
                $invoice->schedules()->create([
                    'label' => 'Pelunasan',
                    'amount_minor' => $invoice->total_minor,
                    'due_date' => $invoice->due_date,
                    'sort_order' => 0,
                ]);
            }
        });
    }
}
