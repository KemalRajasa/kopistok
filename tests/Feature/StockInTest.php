<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\Role;
use App\Models\StockIn;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockInTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(string $role): User
    {
        return User::factory()->for(Role::firstOrCreate(['name' => $role]))->create();
    }

    private function payload(Item $item, array $overrides = []): array
    {
        return array_merge([
            'item_id' => $item->id,
            'supplier_id' => Supplier::factory()->create()->id,
            'qty' => '2.5',
            'unit_price' => '125000',
            'date' => now()->toDateString(),
            'note' => 'Weekly beans',
        ], $overrides);
    }

    public function test_staff_records_stock_in_and_stock_increases(): void
    {
        $staff = $this->userWithRole(Role::STAFF);
        $other = $this->userWithRole(Role::ADMIN);
        $item = Item::factory()->create(['stock' => 5]);

        $this->actingAs($staff)
            ->post(route('stock-ins.store'), $this->payload($item, ['user_id' => $other->id]))
            ->assertRedirect(route('stock-ins.index'))
            ->assertSessionHas('status');

        $this->assertSame('7.50', $item->fresh()->stock);
        $this->assertSame($staff->id, StockIn::sole()->user_id);
    }

    public function test_owner_cannot_record_stock_in(): void
    {
        $item = Item::factory()->create();

        $this->actingAs($this->userWithRole(Role::OWNER))
            ->post(route('stock-ins.store'), $this->payload($item))
            ->assertForbidden();
        $this->actingAs($this->userWithRole(Role::OWNER))
            ->get(route('stock-ins.create'))
            ->assertForbidden();

        $this->assertSame(0, StockIn::count());
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('stock-ins.index'))->assertRedirect(route('login'));
    }

    public function test_invalid_input_is_rejected(): void
    {
        $staff = $this->userWithRole(Role::STAFF);
        $item = Item::factory()->create(['stock' => 5]);

        $cases = [
            ['qty' => '0'],
            ['qty' => '-1'],
            ['qty' => '1.234'],
            ['date' => now()->addDay()->toDateString()],
            ['item_id' => 999],
            ['supplier_id' => 999],
        ];
        foreach ($cases as $override) {
            $this->actingAs($staff)
                ->post(route('stock-ins.store'), $this->payload($item, $override))
                ->assertSessionHasErrors(array_key_first($override));
        }

        $this->assertSame(0, StockIn::count());
        $this->assertSame('5.00', $item->fresh()->stock);
    }

    public function test_any_role_can_view_list_and_create_form(): void
    {
        $in = StockIn::factory()->create();

        foreach (Role::ALL as $role) {
            $this->actingAs($this->userWithRole($role))
                ->get(route('stock-ins.index'))
                ->assertOk()
                ->assertSee($in->item->name);
        }

        $this->actingAs($this->userWithRole(Role::STAFF))
            ->get(route('stock-ins.create'))
            ->assertOk()
            ->assertSee($in->item->name);
    }

    public function test_admin_deletes_stock_in_and_stock_decreases(): void
    {
        $item = Item::factory()->create(['stock' => 10]);
        $in = StockIn::factory()->for($item)->create(['qty' => 4]);

        $this->actingAs($this->userWithRole(Role::ADMIN))
            ->delete(route('stock-ins.destroy', $in))
            ->assertRedirect(route('stock-ins.index'));

        $this->assertModelMissing($in);
        $this->assertSame('6.00', $item->fresh()->stock);
    }

    public function test_cannot_delete_stock_in_already_used(): void
    {
        $item = Item::factory()->create(['stock' => 1]);
        $in = StockIn::factory()->for($item)->create(['qty' => 5]);

        $this->actingAs($this->userWithRole(Role::ADMIN))
            ->delete(route('stock-ins.destroy', $in))
            ->assertSessionHasErrors('stock');

        $this->assertModelExists($in);
        $this->assertSame('1.00', $item->fresh()->stock);
    }

    public function test_staff_cannot_delete(): void
    {
        $in = StockIn::factory()->create();

        $this->actingAs($this->userWithRole(Role::STAFF))
            ->delete(route('stock-ins.destroy', $in))
            ->assertForbidden();

        $this->assertModelExists($in);
    }
}
