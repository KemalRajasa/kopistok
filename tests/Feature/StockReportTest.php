<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\Role;
use App\Models\StockIn;
use App\Models\StockOut;
use App\Models\User;
use App\Services\StockReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class StockReportTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(string $role): User
    {
        return User::factory()->for(Role::firstOrCreate(['name' => $role]))->create();
    }

    public function test_summary_splits_movements_before_during_after_period(): void
    {
        $from = Carbon::parse('2026-11-01');
        $to = Carbon::parse('2026-11-30');
        // Stock 20 = 7 older + 5 (Oct 31) -> opening 12; +10 -4 in Nov -> closing 18; +3 -1 in Dec -> 20.
        $item = Item::factory()->create(['stock' => 20]);
        StockIn::factory()->for($item)->create(['qty' => 5, 'unit_price' => 1000, 'date' => '2026-10-31']);
        StockIn::factory()->for($item)->create(['qty' => 10, 'unit_price' => 1500, 'date' => '2026-11-01']);
        StockOut::factory()->for($item)->create(['qty' => 4, 'date' => '2026-11-30']);
        StockIn::factory()->for($item)->create(['qty' => 3, 'unit_price' => 9999, 'date' => '2026-12-01']);
        StockOut::factory()->for($item)->create(['qty' => 1, 'date' => '2026-12-02']);

        $row = app(StockReport::class)->summary($from, $to)->sole();

        $this->assertTrue($row->item->is($item));
        $this->assertEqualsWithDelta(12, $row->opening, 0.001);
        $this->assertEqualsWithDelta(10, $row->in, 0.001);
        $this->assertEqualsWithDelta(4, $row->out, 0.001);
        $this->assertEqualsWithDelta(18, $row->closing, 0.001);
        $this->assertEqualsWithDelta(15000, $row->value, 0.001);
    }

    public function test_item_without_movements(): void
    {
        Item::factory()->create(['stock' => 12.5]);

        $row = app(StockReport::class)->summary(Carbon::parse('2026-11-01'), Carbon::parse('2026-11-30'))->sole();

        $this->assertEqualsWithDelta(12.5, $row->opening, 0.001);
        $this->assertEqualsWithDelta(0, $row->in, 0.001);
        $this->assertEqualsWithDelta(0, $row->out, 0.001);
        $this->assertEqualsWithDelta(12.5, $row->closing, 0.001);
    }

    public function test_report_page_defaults_to_this_month(): void
    {
        $item = Item::factory()->create(['name' => 'Arabica Gayo']);
        StockIn::factory()->for($item)->create(['qty' => 2, 'unit_price' => 50000, 'date' => now()]);

        $this->actingAs($this->userWithRole(Role::OWNER))->get(route('reports.stock'))
            ->assertOk()
            ->assertSee(now()->startOfMonth()->toDateString())
            ->assertSee(now()->toDateString())
            ->assertSee('Arabica Gayo')
            ->assertSee('Rp 100.000');
    }

    public function test_report_accepts_custom_period(): void
    {
        $this->actingAs($this->userWithRole(Role::STAFF))
            ->get(route('reports.stock', ['from' => '2026-01-01', 'to' => '2026-03-31']))
            ->assertOk()
            ->assertSessionHasNoErrors()
            ->assertSee('01 Jan 2026');
    }

    public function test_report_rejects_bad_period(): void
    {
        $user = $this->userWithRole(Role::OWNER);

        $this->actingAs($user)
            ->get(route('reports.stock', ['from' => '2026-03-01', 'to' => '2026-02-01']))
            ->assertSessionHasErrors('to');
        $this->actingAs($user)
            ->get(route('reports.stock', ['from' => now()->toDateString(), 'to' => now()->addDay()->toDateString()]))
            ->assertSessionHasErrors('to');
        $this->actingAs($user)
            ->get(route('reports.stock', ['from' => '2024-01-01', 'to' => '2026-01-01']))
            ->assertSessionHasErrors('to');
    }
}
