<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\Role;
use App\Models\StockOut;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockOutTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(string $role): User
    {
        return User::factory()->for(Role::firstOrCreate(['name' => $role]))->create();
    }

    private function payload(Item $item, string $qty): array
    {
        return [
            'item_id' => $item->id,
            'qty' => $qty,
            'date' => now()->toDateString(),
            'note' => 'Morning shift',
        ];
    }

    public function test_staff_records_stock_out_and_stock_decreases(): void
    {
        $staff = $this->userWithRole(Role::STAFF);
        $item = Item::factory()->create(['stock' => 10]);

        $this->actingAs($staff)
            ->post(route('stock-outs.store'), $this->payload($item, '2.5'))
            ->assertRedirect(route('stock-outs.index'))
            ->assertSessionHas('status');

        $this->assertSame('7.50', $item->fresh()->stock);
        $this->assertSame($staff->id, StockOut::sole()->user_id);
    }

    public function test_stock_out_cannot_exceed_stock(): void
    {
        $item = Item::factory()->create(['stock' => 3]);

        $this->actingAs($this->userWithRole(Role::STAFF))
            ->post(route('stock-outs.store'), $this->payload($item, '3.01'))
            ->assertSessionHasErrors('qty');

        $this->assertSame('3.00', $item->fresh()->stock);
        $this->assertSame(0, StockOut::count());
    }

    public function test_stock_out_of_entire_stock_then_second_fails(): void
    {
        $staff = $this->userWithRole(Role::STAFF);
        $item = Item::factory()->create(['stock' => 4]);

        $this->actingAs($staff)->post(route('stock-outs.store'), $this->payload($item, '4'))
            ->assertSessionHasNoErrors();
        $this->actingAs($staff)->post(route('stock-outs.store'), $this->payload($item, '0.01'))
            ->assertSessionHasErrors('qty');

        $this->assertSame('0.00', $item->fresh()->stock);
        $this->assertSame(1, StockOut::count());
    }

    public function test_admin_deletes_stock_out_and_stock_is_restored(): void
    {
        $item = Item::factory()->create(['stock' => 1]);
        $out = StockOut::factory()->for($item)->create(['qty' => 4]);

        $this->actingAs($this->userWithRole(Role::ADMIN))
            ->delete(route('stock-outs.destroy', $out))
            ->assertRedirect(route('stock-outs.index'));

        $this->assertModelMissing($out);
        $this->assertSame('5.00', $item->fresh()->stock);
    }

    public function test_owner_cannot_record_stock_out(): void
    {
        $item = Item::factory()->create(['stock' => 10]);

        $this->actingAs($this->userWithRole(Role::OWNER))
            ->post(route('stock-outs.store'), $this->payload($item, '1'))
            ->assertForbidden();

        $this->assertSame('10.00', $item->fresh()->stock);
    }

    public function test_list_and_form_render(): void
    {
        $out = StockOut::factory()->create();

        $this->actingAs($this->userWithRole(Role::OWNER))
            ->get(route('stock-outs.index'))
            ->assertOk()
            ->assertSee($out->item->name);
        $this->actingAs($this->userWithRole(Role::STAFF))
            ->get(route('stock-outs.create'))
            ->assertOk()
            ->assertSee($out->item->name);
    }
}
