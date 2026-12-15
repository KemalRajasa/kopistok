<?php

namespace Database\Factories;

use App\Models\Item;
use App\Models\StockOut;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StockOut>
 */
class StockOutFactory extends Factory
{
    public function definition(): array
    {
        return [
            'item_id' => Item::factory(),
            'user_id' => User::factory(),
            'qty' => fake()->randomFloat(2, 1, 10),
            'date' => fake()->dateTimeBetween('-30 days'),
            'note' => null,
        ];
    }
}
