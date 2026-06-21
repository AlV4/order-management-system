<?php

declare(strict_types=1);

namespace Modules\Catalog\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Catalog\Models\Category;
use Modules\Catalog\Models\Product;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    protected $model = Product::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'category_id' => Category::factory(),
            'name' => $this->faker->words(3, true),
            'description' => $this->faker->paragraph(),
            // Price in cents: range $5.00–$500.00 (500–50000 cents)
            'price_cents' => $this->faker->numberBetween(500, 50000),
            'stock_quantity' => $this->faker->numberBetween(0, 100),
        ];
    }

    /**
     * State for an in-stock product (stock_quantity > 0).
     */
    public function inStock(): static
    {
        return $this->state(fn (array $attributes): array => [
            'stock_quantity' => $this->faker->numberBetween(1, 100),
        ]);
    }

    /**
     * State for an out-of-stock product.
     */
    public function outOfStock(): static
    {
        return $this->state(fn (array $attributes): array => [
            'stock_quantity' => 0,
        ]);
    }
}
