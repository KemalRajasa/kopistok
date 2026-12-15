<?php

namespace Tests\Feature\Models;

use App\Models\Category;
use App\Models\Item;
use App\Models\Supplier;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ItemTest extends TestCase
{
    use RefreshDatabase;

    public function test_item_relations(): void
    {
        $category = Category::factory()->create(['name' => 'Dairy']);
        $supplier = Supplier::factory()->create();
        $item = Item::factory()->for($category)->for($supplier)->create();

        $this->assertTrue($item->category->is($category));
        $this->assertTrue($item->supplier->is($supplier));
        $this->assertTrue($category->items->first()->is($item));
        $this->assertTrue($supplier->items->first()->is($item));
    }

    public function test_low_stock_scope_returns_only_items_at_or_below_min(): void
    {
        $below = Item::factory()->create(['stock' => 2, 'min_stock' => 5]);
        $equal = Item::factory()->create(['stock' => 5, 'min_stock' => 5]);
        Item::factory()->create(['stock' => 9, 'min_stock' => 5]);

        $this->assertEqualsCanonicalizing(
            [$below->id, $equal->id],
            Item::lowStock()->pluck('id')->all(),
        );
    }

    public function test_item_code_is_unique(): void
    {
        Item::factory()->create(['code' => 'BNS-001']);

        $this->expectException(QueryException::class);
        Item::factory()->create(['code' => 'BNS-001']);
    }

    public function test_category_name_is_unique(): void
    {
        Category::factory()->create(['name' => 'Syrup']);

        $this->expectException(QueryException::class);
        Category::factory()->create(['name' => 'Syrup']);
    }

    public function test_deleting_supplier_keeps_item_and_clears_default_supplier(): void
    {
        $item = Item::factory()->create();

        $item->supplier->delete();

        $this->assertNull($item->fresh()->supplier_id);
    }
}
