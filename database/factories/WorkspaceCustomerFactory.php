<?php

namespace Database\Factories;

use App\Models\CustomerAccount;
use App\Models\Workspace;
use App\Models\WorkspaceCustomer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WorkspaceCustomer>
 */
class WorkspaceCustomerFactory extends Factory
{
    protected $model = WorkspaceCustomer::class;

    public function definition(): array
    {
        return [
            'workspace_id' => Workspace::factory(),
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => '+62812'.fake()->numerify('#######'),
            'notes' => null,
        ];
    }

    public function linkedTo(CustomerAccount $account): static
    {
        return $this->state(fn () => [
            'customer_account_id' => $account->id,
            'linked_at' => now(),
        ]);
    }
}
