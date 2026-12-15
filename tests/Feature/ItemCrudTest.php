<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\Role;
use App\Models\StockIn;
use App\Models\StockOut;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ItemCrudTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(string $role): User
    {
        return User::factory()->for(Role::firstOrCreate(['name' => $role]))->create();
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'category_id' => Category::factory()->create()->id,
            'supplier_id' => null,
            'code' => 'BNS-001',
            'name' => 'Arabica Gayo',
            'unit' => 'kg',
            'min_stock' => '2.5',
        ], $overrides);
    }

    public function test_admin_creates_item_with_zero_stock_even_if_stock_posted(): void
    {
        $admin = $this->userWithRole(Role::ADMIN);

        $this->actingAs($admin)->get(route('items.create'))->assertOk();
        $this->actingAs($admin)->post(route('items.store'), $this->payload(['stock' => 99]))
            ->assertRedirect(route('items.index'));

        $item = Item::sole();
        $this->assertSame('Arabica Gayo', $item->name);
        $this->assertSame('2.50', $item->min_stock);
        $this->assertSame('0.00', $item->stock);
    }

    public function test_admin_updates_item_keeping_same_code(): void
    {
        $admin = $this->userWithRole(Role::ADMIN);
        $item = Item::factory()->create(['code' => 'MLK-001', 'stock' => 7]);

        $this->actingAs($admin)->get(route('items.edit', $item))->assertOk()->assertSee('MLK-001');
        $this->actingAs($admin)
            ->put(route('items.update', $item), $this->payload(['code' => 'MLK-001', 'name' => 'Fresh Milk', 'stock' => 0]))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('items.index'));

        $item->refresh();
        $this->assertSame('Fresh Milk', $item->name);
        $this->assertSame('7.00', $item->stock);
    }

    public function test_invalid_item_is_rejected(): void
    {
        Item::factory()->create(['code' => 'BNS-001']);

        $this->actingAs($this->userWithRole(Role::ADMIN))
            ->post(route('items.store'), $this->payload([
                'code' => 'BNS-001', 'unit' => 'bucket', 'min_stock' => '-1', 'category_id' => 999,
            ]))
            ->assertSessionHasErrors(['code', 'unit', 'min_stock', 'category_id']);

        $this->assertSame(1, Item::count());
    }

    public function test_unit_cannot_change_once_item_has_movements(): void
    {
        $admin = $this->userWithRole(Role::ADMIN);
        $item = Item::factory()->create(['code' => 'BNS-002', 'unit' => 'kg']);
        StockOut::factory()->for($item)->create();

        $this->actingAs($admin)
            ->put(route('items.update', $item), $this->payload(['code' => 'BNS-002', 'unit' => 'pcs']))
            ->assertSessionHasErrors('unit');
        $this->assertSame('kg', $item->fresh()->unit);

        $this->actingAs($admin)
            ->put(route('items.update', $item), $this->payload(['code' => 'BNS-002', 'unit' => 'kg', 'name' => 'Renamed']))
            ->assertSessionHasNoErrors();
        $this->assertSame('Renamed', $item->fresh()->name);
    }

    public function test_cannot_delete_item_with_movements(): void
    {
        $in = StockIn::factory()->create();

        $this->actingAs($this->userWithRole(Role::ADMIN))
            ->delete(route('items.destroy', $in->item))
            ->assertSessionHas('error');

        $this->assertModelExists($in->item);
    }

    public function test_admin_deletes_unused_item(): void
    {
        $item = Item::factory()->create();

        $this->actingAs($this->userWithRole(Role::ADMIN))
            ->delete(route('items.destroy', $item))
            ->assertRedirect(route('items.index'))
            ->assertSessionHas('status');

        $this->assertModelMissing($item);
    }

    public function test_search_category_and_low_stock_filters(): void
    {
        $user = $this->userWithRole(Role::OWNER);
        $dairy = Category::factory()->create(['name' => 'Dairy']);
        Item::factory()->for($dairy)->create(['code' => 'MLK-001', 'name' => 'Fresh Milk', 'stock' => 1, 'min_stock' => 5]);
        Item::factory()->create(['code' => 'BNS-001', 'name' => 'Arabica Gayo', 'stock' => 20, 'min_stock' => 5]);

        $this->actingAs($user)->get(route('items.index'))
            ->assertOk()->assertSee('Fresh Milk')->assertSee('Arabica Gayo');
        $this->actingAs($user)->get(route('items.index', ['q' => 'arabica']))
            ->assertSee('Arabica Gayo')->assertDontSee('Fresh Milk');
        $this->actingAs($user)->get(route('items.index', ['q' => 'MLK']))
            ->assertSee('Fresh Milk')->assertDontSee('Arabica Gayo');
        $this->actingAs($user)->get(route('items.index', ['low' => 1]))
            ->assertSee('Fresh Milk')->assertDontSee('Arabica Gayo');
        $this->actingAs($user)->get(route('items.index', ['category' => $dairy->id]))
            ->assertSee('Fresh Milk')->assertDontSee('Arabica Gayo');
    }

    public function test_staff_can_view_but_not_change_items(): void
    {
        $item = Item::factory()->create();
        $staff = $this->userWithRole(Role::STAFF);

        $this->actingAs($staff)->get(route('items.index'))->assertOk()->assertSee($item->name);
        $this->actingAs($staff)->get(route('items.create'))->assertForbidden();
        $this->actingAs($staff)->post(route('items.store'), $this->payload())->assertForbidden();
        $this->actingAs($staff)->put(route('items.update', $item), $this->payload())->assertForbidden();
        $this->actingAs($staff)->delete(route('items.destroy', $item))->assertForbidden();
    }
}
