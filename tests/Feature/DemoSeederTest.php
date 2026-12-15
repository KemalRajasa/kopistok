<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeds_three_active_demo_accounts_and_items(): void
    {
        $this->seed(DatabaseSeeder::class);

        foreach (['admin', 'staff', 'owner'] as $role) {
            $user = User::where('email', "{$role}@kopistok.test")->firstOrFail();
            $this->assertSame($role, $user->role->name);
            $this->assertTrue($user->is_active);
            $this->assertTrue(Hash::check('password', $user->password));
        }
        $this->assertSame(8, Item::count());
        $this->assertSame(4, Item::lowStock()->count());
    }
}
