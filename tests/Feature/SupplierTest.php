<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\Role;
use App\Models\StockIn;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupplierTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(string $role): User
    {
        return User::factory()->for(Role::firstOrCreate(['name' => $role]))->create();
    }

    public function test_admin_creates_updates_and_deletes_supplier(): void
    {
        $admin = $this->userWithRole(Role::ADMIN);
        $data = ['name' => 'Kopi Nusantara', 'phone' => '+62 812-3456-7890', 'address' => 'Jl. Kopi 1, Surabaya'];

        $this->actingAs($admin)->get(route('suppliers.create'))->assertOk();
        $this->actingAs($admin)->post(route('suppliers.store'), $data)
            ->assertRedirect(route('suppliers.index'));
        $supplier = Supplier::sole();
        $this->assertSame('+62 812-3456-7890', $supplier->phone);

        $this->actingAs($admin)->get(route('suppliers.edit', $supplier))->assertOk()->assertSee('Kopi Nusantara');
        $this->actingAs($admin)->put(route('suppliers.update', $supplier), ['name' => 'Kopi Nusantara Jaya', 'phone' => '', 'address' => ''])
            ->assertRedirect(route('suppliers.index'));
        $this->assertSame('Kopi Nusantara Jaya', $supplier->fresh()->name);
        $this->assertNull($supplier->fresh()->phone);

        $this->actingAs($admin)->delete(route('suppliers.destroy', $supplier))
            ->assertSessionHas('status');
        $this->assertModelMissing($supplier);
    }

    public function test_phone_rejects_letters_and_name_is_required(): void
    {
        $this->actingAs($this->userWithRole(Role::ADMIN))
            ->post(route('suppliers.store'), ['name' => '', 'phone' => 'call me'])
            ->assertSessionHasErrors(['name', 'phone']);

        $this->assertSame(0, Supplier::count());
    }

    public function test_cannot_delete_supplier_with_purchase_history(): void
    {
        $in = StockIn::factory()->create();

        $this->actingAs($this->userWithRole(Role::ADMIN))
            ->delete(route('suppliers.destroy', $in->supplier))
            ->assertSessionHas('error');

        $this->assertModelExists($in->supplier);
    }

    public function test_deleting_default_supplier_keeps_item(): void
    {
        $item = Item::factory()->create();

        $this->actingAs($this->userWithRole(Role::ADMIN))
            ->delete(route('suppliers.destroy', $item->supplier))
            ->assertSessionHas('status');

        $this->assertModelExists($item);
        $this->assertNull($item->fresh()->supplier_id);
    }

    public function test_staff_can_view_but_not_change_suppliers(): void
    {
        $supplier = Supplier::factory()->create(['name' => 'Susu Segar']);
        $staff = $this->userWithRole(Role::STAFF);

        $this->actingAs($staff)->get(route('suppliers.index'))->assertOk()->assertSee('Susu Segar');
        $this->actingAs($staff)->post(route('suppliers.store'), ['name' => 'X'])->assertForbidden();
        $this->actingAs($staff)->put(route('suppliers.update', $supplier), ['name' => 'X'])->assertForbidden();
        $this->actingAs($staff)->delete(route('suppliers.destroy', $supplier))->assertForbidden();
    }
}
