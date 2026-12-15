<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\Role;
use App\Models\StockIn;
use App\Models\StockOut;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(string $role): User
    {
        return User::factory()->for(Role::firstOrCreate(['name' => $role]))->create();
    }

    public function test_every_role_sees_dashboard(): void
    {
        foreach (Role::ALL as $role) {
            $this->actingAs($this->userWithRole($role))->get(route('dashboard'))->assertOk()->assertSee('Dashboard');
        }
        $this->app['auth']->logout();
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_kpis_count_this_month_only(): void
    {
        $item = Item::factory()->create();
        StockIn::factory()->for($item)->create(['qty' => 2, 'unit_price' => 10000, 'date' => now()]);
        StockIn::factory()->for($item)->create(['qty' => 1.5, 'unit_price' => 2000, 'date' => now()->startOfMonth()]);
        StockIn::factory()->for($item)->create(['qty' => 100, 'unit_price' => 99999, 'date' => now()->startOfMonth()->subDay()]);
        StockOut::factory()->for($item)->count(3)->create(['date' => now()]);

        $this->actingAs($this->userWithRole(Role::OWNER))->get(route('dashboard'))
            ->assertViewHas('monthInCount', 2)
            ->assertViewHas('monthOutCount', 3)
            ->assertSee('Rp 23.000');
    }

    public function test_low_stock_list_shows_only_low_items_with_restock_link(): void
    {
        $low = Item::factory()->create(['name' => 'Oat Milk', 'stock' => 1, 'min_stock' => 6]);
        Item::factory()->create(['name' => 'Arabica Gayo', 'stock' => 20, 'min_stock' => 5]);

        $this->actingAs($this->userWithRole(Role::STAFF))->get(route('dashboard'))
            ->assertViewHas('lowCount', 1)
            ->assertSee('Oat Milk')
            ->assertDontSee('Arabica Gayo')
            ->assertSee(route('stock-ins.create', ['item_id' => $low->id]), false);
    }

    public function test_owner_does_not_get_restock_link(): void
    {
        $low = Item::factory()->create(['stock' => 1, 'min_stock' => 6]);

        $this->actingAs($this->userWithRole(Role::OWNER))->get(route('dashboard'))
            ->assertDontSee(route('stock-ins.create', ['item_id' => $low->id]), false);
    }

    public function test_most_used_ranks_by_quantity_in_last_7_days(): void
    {
        $milk = Item::factory()->create(['name' => 'Fresh Milk']);
        $beans = Item::factory()->create(['name' => 'Arabica Gayo']);
        $old = Item::factory()->create(['name' => 'Old Syrup']);
        StockOut::factory()->for($milk)->create(['qty' => 3, 'date' => now()]);
        StockOut::factory()->for($milk)->create(['qty' => 4, 'date' => now()->subDays(6)]);
        StockOut::factory()->for($beans)->create(['qty' => 2, 'date' => now()->subDay()]);
        StockOut::factory()->for($old)->create(['qty' => 50, 'date' => now()->subDays(7)]);

        $response = $this->actingAs($this->userWithRole(Role::OWNER))->get(route('dashboard'));

        $topUsed = $response->viewData('topUsed');
        $this->assertSame(['Fresh Milk', 'Arabica Gayo'], $topUsed->pluck('name')->all());
        $this->assertEquals(7, $topUsed->first()->used);
    }

    public function test_empty_database_renders(): void
    {
        $this->actingAs($this->userWithRole(Role::ADMIN))->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Nothing is running low');
    }

    public function test_zero_minimum_item_does_not_break_meter(): void
    {
        Item::factory()->create(['name' => 'Straws', 'stock' => 0, 'min_stock' => 0]);

        $this->actingAs($this->userWithRole(Role::ADMIN))->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Straws')
            ->assertSee('Out');
    }
}
