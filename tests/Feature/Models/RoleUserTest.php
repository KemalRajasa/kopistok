<?php

namespace Tests\Feature\Models;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleUserTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_belongs_to_role(): void
    {
        $role = Role::factory()->create(['name' => Role::STAFF]);
        $user = User::factory()->for($role)->create();

        $this->assertTrue($user->role->is($role));
        $this->assertTrue($role->users->first()->is($user));
    }

    public function test_role_seeder_creates_three_roles(): void
    {
        $this->seed(RoleSeeder::class);
        $this->seed(RoleSeeder::class); // re-run must not duplicate

        $this->assertEqualsCanonicalizing(
            ['admin', 'staff', 'owner'],
            Role::pluck('name')->all(),
        );
    }

    public function test_role_name_is_unique(): void
    {
        Role::factory()->create(['name' => Role::ADMIN]);

        $this->expectException(QueryException::class);
        Role::factory()->create(['name' => Role::ADMIN]);
    }
}
