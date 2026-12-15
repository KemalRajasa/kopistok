<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\StockOut;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private function role(string $name): Role
    {
        return Role::firstOrCreate(['name' => $name]);
    }

    private function userWithRole(string $role): User
    {
        return User::factory()->for($this->role($role))->create();
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Sari Barista',
            'email' => 'sari@kopistok.test',
            'role_id' => $this->role(Role::STAFF)->id,
            'is_active' => '1',
            'password' => 'kopi-susu-2026',
            'password_confirmation' => 'kopi-susu-2026',
        ], $overrides);
    }

    public function test_admin_creates_user_with_role(): void
    {
        $admin = $this->userWithRole(Role::ADMIN);

        $this->actingAs($admin)->get(route('users.create'))->assertOk();
        $this->actingAs($admin)->post(route('users.store'), $this->payload())
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('users.index'));

        $user = User::where('email', 'sari@kopistok.test')->sole();
        $this->assertTrue($user->hasRole(Role::STAFF));
        $this->assertTrue($user->is_active);
        $this->assertTrue(Hash::check('kopi-susu-2026', $user->password));
    }

    public function test_create_validation(): void
    {
        $admin = $this->userWithRole(Role::ADMIN);
        User::factory()->create(['email' => 'taken@kopistok.test']);

        $this->actingAs($admin)->post(route('users.store'), $this->payload([
            'email' => 'taken@kopistok.test',
            'role_id' => 999,
            'password' => 'short',
            'password_confirmation' => 'different',
        ]))->assertSessionHasErrors(['email', 'role_id', 'password']);

        $this->actingAs($admin)->post(route('users.store'), $this->payload(['password' => '', 'password_confirmation' => '']))
            ->assertSessionHasErrors('password');

        $this->assertSame(2, User::count());
    }

    public function test_edit_without_password_keeps_old_password(): void
    {
        $admin = $this->userWithRole(Role::ADMIN);
        $user = $this->userWithRole(Role::STAFF);

        $this->actingAs($admin)->get(route('users.edit', $user))->assertOk()->assertSee($user->email);
        $this->actingAs($admin)->put(route('users.update', $user), $this->payload([
            'name' => 'Renamed', 'email' => $user->email, 'password' => '', 'password_confirmation' => '',
        ]))->assertSessionHasNoErrors();

        $user->refresh();
        $this->assertSame('Renamed', $user->name);
        $this->assertTrue(Hash::check('password', $user->password));
    }

    public function test_edit_with_password_changes_it(): void
    {
        $admin = $this->userWithRole(Role::ADMIN);
        $user = $this->userWithRole(Role::STAFF);

        $this->actingAs($admin)->put(route('users.update', $user), $this->payload(['email' => $user->email]))
            ->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('kopi-susu-2026', $user->fresh()->password));
    }

    public function test_admin_can_deactivate_and_change_role_of_others(): void
    {
        $admin = $this->userWithRole(Role::ADMIN);
        $user = $this->userWithRole(Role::STAFF);

        $this->actingAs($admin)->put(route('users.update', $user), $this->payload([
            'email' => $user->email, 'role_id' => $this->role(Role::OWNER)->id, 'is_active' => '0', 'password' => '', 'password_confirmation' => '',
        ]))->assertSessionHasNoErrors();

        $user->refresh();
        $this->assertTrue($user->hasRole(Role::OWNER));
        $this->assertFalse($user->is_active);
    }

    public function test_admin_cannot_demote_or_deactivate_self(): void
    {
        $admin = $this->userWithRole(Role::ADMIN);
        $base = ['email' => $admin->email, 'role_id' => $admin->role_id, 'password' => '', 'password_confirmation' => ''];

        $this->actingAs($admin)->put(route('users.update', $admin), $this->payload([...$base, 'role_id' => $this->role(Role::STAFF)->id]))
            ->assertSessionHasErrors('role_id');
        $this->actingAs($admin)->put(route('users.update', $admin), $this->payload([...$base, 'is_active' => '0']))
            ->assertSessionHasErrors('is_active');

        $admin->refresh();
        $this->assertTrue($admin->hasRole(Role::ADMIN));
        $this->assertTrue($admin->is_active);
    }

    public function test_admin_cannot_delete_self(): void
    {
        $admin = $this->userWithRole(Role::ADMIN);

        $this->actingAs($admin)->delete(route('users.destroy', $admin))->assertSessionHas('error');

        $this->assertModelExists($admin);
    }

    public function test_cannot_delete_user_with_history(): void
    {
        $out = StockOut::factory()->create();

        $this->actingAs($this->userWithRole(Role::ADMIN))
            ->delete(route('users.destroy', $out->user))
            ->assertSessionHas('error');

        $this->assertModelExists($out->user);
    }

    public function test_admin_deletes_user_without_history(): void
    {
        $user = $this->userWithRole(Role::STAFF);

        $this->actingAs($this->userWithRole(Role::ADMIN))
            ->delete(route('users.destroy', $user))
            ->assertRedirect(route('users.index'))
            ->assertSessionHas('status');

        $this->assertModelMissing($user);
    }

    public function test_admin_sees_user_list(): void
    {
        $user = User::factory()->for($this->role(Role::OWNER))->inactive()->create(['name' => 'Pemilik Lama']);

        $this->actingAs($this->userWithRole(Role::ADMIN))->get(route('users.index'))
            ->assertOk()
            ->assertSee('Pemilik Lama')
            ->assertSee('Inactive');
    }

    public function test_non_admins_are_forbidden(): void
    {
        $target = $this->userWithRole(Role::STAFF);

        foreach ([Role::STAFF, Role::OWNER] as $role) {
            $user = $this->userWithRole($role);
            $this->actingAs($user)->get(route('users.index'))->assertForbidden();
            $this->actingAs($user)->get(route('users.create'))->assertForbidden();
            $this->actingAs($user)->post(route('users.store'), $this->payload())->assertForbidden();
            $this->actingAs($user)->get(route('users.edit', $target))->assertForbidden();
            $this->actingAs($user)->put(route('users.update', $target), $this->payload())->assertForbidden();
            $this->actingAs($user)->delete(route('users.destroy', $target))->assertForbidden();
        }

        $this->assertModelExists($target);
    }
}
