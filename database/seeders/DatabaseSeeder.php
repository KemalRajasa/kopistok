<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Item;
use App\Models\Role;
use App\Models\Supplier;
use App\Models\User;
use App\Services\StockService;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /** Demo logins (password: "password"): admin@, staff@, owner@kopistok.test */
    public function run(StockService $stock): void
    {
        $this->call(RoleSeeder::class);

        $users = [];
        foreach (['admin' => 'Admin KopiStok', 'staff' => 'Staf Gudang', 'owner' => 'Pemilik Kafe'] as $role => $name) {
            $users[$role] = User::factory()->create([
                'role_id' => Role::where('name', $role)->value('id'),
                'name' => $name,
                'email' => "{$role}@kopistok.test",
            ]);
        }

        $categories = collect(['Beans', 'Dairy', 'Syrup', 'Packaging'])
            ->mapWithKeys(fn ($name) => [$name => Category::create(['name' => $name])]);

        $roastery = Supplier::create(['name' => 'Roastery Nusantara', 'phone' => '0812-1111-2222', 'address' => 'Jl. Kopi 12, Surabaya']);
        $dairy = Supplier::create(['name' => 'Susu Segar Jaya', 'phone' => '0813-3333-4444', 'address' => 'Jl. Peternakan 5, Malang']);
        $pack = Supplier::create(['name' => 'Kemasan Prima', 'phone' => '031-555-6666', 'address' => 'Jl. Industri 8, Sidoarjo']);

        // [category, supplier, code, name, unit, min, received, unit price, used]
        $rows = [
            ['Beans', $roastery, 'BNS-001', 'Arabica Gayo', 'kg', 5, 12, 180000, 4.5],
            ['Beans', $roastery, 'BNS-002', 'Robusta Dampit', 'kg', 5, 6, 95000, 2],
            ['Dairy', $dairy, 'MLK-001', 'Fresh Milk', 'L', 20, 30, 18000, 26],
            ['Dairy', $dairy, 'MLK-002', 'Oat Milk', 'L', 6, 12, 42000, 3],
            ['Syrup', $roastery, 'SYR-001', 'Caramel Syrup', 'L', 2, 3, 120000, 0.5],
            ['Syrup', $roastery, 'SYR-002', 'Vanilla Syrup', 'L', 2, 2, 115000, 1.5],
            ['Packaging', $pack, 'PCK-001', 'Cup 12oz', 'pcs', 200, 500, 850, 180],
            ['Packaging', $pack, 'PCK-002', 'Cup Lid', 'pcs', 200, 500, 400, 350],
        ];

        foreach ($rows as [$category, $supplier, $code, $name, $unit, $min, $received, $price, $used]) {
            $item = Item::create([
                'category_id' => $categories[$category]->id,
                'supplier_id' => $supplier->id,
                'code' => $code, 'name' => $name, 'unit' => $unit, 'min_stock' => $min,
            ]);

            $stock->recordIn($users['staff'], [
                'item_id' => $item->id, 'supplier_id' => $supplier->id,
                'qty' => $received, 'unit_price' => $price, 'date' => now()->subDays(7)->toDateString(),
            ]);
            $stock->recordOut($users['staff'], [
                'item_id' => $item->id, 'qty' => $used, 'date' => now()->subDay()->toDateString(), 'note' => 'Bar usage',
            ]);
        }
    }
}
