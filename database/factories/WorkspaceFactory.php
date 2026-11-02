<?php

namespace Database\Factories;

use App\Enums\WorkspaceStatus;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Workspace>
 */
class WorkspaceFactory extends Factory
{
    protected $model = Workspace::class;

    public function definition(): array
    {
        $name = fake()->unique()->company();

        return [
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(5)),
            'description' => fake()->sentence(),
            'tagline' => fake()->sentence(4),
            'email' => fake()->companyEmail(),
            'phone' => '+62812'.fake()->numerify('#######'),
            'timezone' => 'Asia/Jakarta',
            'currency' => 'IDR',
            'locale' => 'id',
            'status' => WorkspaceStatus::Active,
            'brand_color' => '#107B72',
        ];
    }
}
