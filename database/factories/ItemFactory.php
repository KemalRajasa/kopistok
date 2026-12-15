<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Item;
use App\Models\Supplier;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Item>
 */
class ItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'category_id' => Category::factory(),
            'supplier_id' => Supplier::factory(),
            'code' => fake()->unique()->bothify('ITM-####'),
            'name' => fake()->words(2, true),
            'unit' => fake()->randomElement(['kg', 'L', 'pcs']),
            'stock' => fake()->randomFloat(2, 0, 100),
            'min_stock' => fake()->randomFloat(2, 1, 10),
        ];
    }
}
