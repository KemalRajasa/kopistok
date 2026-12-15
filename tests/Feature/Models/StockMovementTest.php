<?php

namespace Tests\Feature\Models;

use App\Models\Item;
use App\Models\StockIn;
use App\Models\StockOut;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockMovementTest extends TestCase
{
    use RefreshDatabase;

    public function test_stock_in_relations(): void
    {
        $item = Item::factory()->create();
        $user = User::factory()->create();
        $supplier = Supplier::factory()->create();

        $in = StockIn::factory()->for($item)->for($user)->for($supplier)->create();

        $this->assertTrue($in->item->is($item));
        $this->assertTrue($in->user->is($user));
        $this->assertTrue($in->supplier->is($supplier));
        $this->assertTrue($item->stockIns->first()->is($in));
        $this->assertTrue($user->stockIns->first()->is($in));
    }

    public function test_stock_out_relations(): void
    {
        $out = StockOut::factory()->create();

        $this->assertTrue($out->item->stockOuts->first()->is($out));
        $this->assertTrue($out->user->stockOuts->first()->is($out));
    }

    public function test_fractional_qty_round_trips(): void
    {
        $in = StockIn::factory()->create(['qty' => 0.5, 'unit_price' => 125000]);

        $fresh = $in->fresh();
        $this->assertSame('0.50', $fresh->qty);
        $this->assertSame('125000.00', $fresh->unit_price);
    }

    public function test_cannot_delete_item_with_history(): void
    {
        $out = StockOut::factory()->create();

        $this->expectException(QueryException::class);
        $out->item->delete();
    }

    public function test_cannot_delete_user_with_history(): void
    {
        $in = StockIn::factory()->create();

        $this->expectException(QueryException::class);
        $in->user->delete();
    }

    public function test_cannot_delete_supplier_with_purchase_history(): void
    {
        $in = StockIn::factory()->create();

        $this->expectException(QueryException::class);
        $in->supplier->delete();
    }
}
