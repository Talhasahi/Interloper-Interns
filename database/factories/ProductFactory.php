<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Category;
use App\Models\Product;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
final class ProductFactory extends Factory
{
    public function definition(): array
    {
        $cost = fake()->randomFloat(2, 8, 80);

        return [
            'tenant_id' => Tenant::factory(),
            'category_id' => fn (array $attributes): int => Category::factory()->create([
                'tenant_id' => $attributes['tenant_id'],
            ])->id,
            'sku' => strtoupper(fake()->unique()->bothify('SKU-####')),
            'title' => fake()->words(3, true),
            'cost' => $cost,
            'price' => round($cost * 1.25, 2),
            'quantity' => fake()->numberBetween(0, 40),
            'is_active' => true,
            'is_blocked' => false,
            'block_reason' => null,
        ];
    }

    public function blocked(): static
    {
        return $this->state(fn (): array => [
            'is_blocked' => true,
            'block_reason' => 'Blocked by course factory.',
        ]);
    }
}
