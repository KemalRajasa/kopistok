<?php

namespace Database\Factories;

use App\Models\Item;
use App\Models\StockIn;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StockIn>
 */
class StockInFactory extends Factory
{
    public function definition(): array
    {
        return [
            'item_id' => Item::factory(),
            'user_id' => User::factory(),
            'supplier_id' => Supplier::factory(),
            'qty' => fake()->randomFloat(2, 1, 50),
            'unit_price' => fake()->randomFloat(2, 5000, 250000),
            'date' => fake()->dateTimeBetween('-30 days'),
            'note' => null,
        ];
    }
}
