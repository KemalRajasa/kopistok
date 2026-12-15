<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(string $role): User
    {
        return User::factory()->for(Role::firstOrCreate(['name' => $role]))->create();
    }

    public function test_admin_creates_updates_and_deletes_category(): void
    {
        $admin = $this->userWithRole(Role::ADMIN);

        $this->actingAs($admin)->post(route('categories.store'), ['name' => 'Beans'])
            ->assertRedirect(route('categories.index'));
        $category = Category::sole();
        $this->assertSame('Beans', $category->name);

        $this->actingAs($admin)->put(route('categories.update', $category), ['name' => 'Coffee Beans'])
            ->assertRedirect(route('categories.index'));
        $this->assertSame('Coffee Beans', $category->fresh()->name);

        $this->actingAs($admin)->delete(route('categories.destroy', $category))
            ->assertRedirect(route('categories.index'))
            ->assertSessionHas('status');
        $this->assertModelMissing($category);
    }

    public function test_name_must_be_unique_but_can_keep_own_name(): void
    {
        $admin = $this->userWithRole(Role::ADMIN);
        Category::factory()->create(['name' => 'Dairy']);
        $syrup = Category::factory()->create(['name' => 'Syrup']);

        $this->actingAs($admin)->post(route('categories.store'), ['name' => 'Dairy'])
            ->assertSessionHasErrors('name');
        $this->actingAs($admin)->put(route('categories.update', $syrup), ['name' => 'Syrup'])
            ->assertSessionHasNoErrors();
        $this->actingAs($admin)->post(route('categories.store'), ['name' => ''])
            ->assertSessionHasErrors('name');
    }

    public function test_cannot_delete_category_with_items(): void
    {
        $item = Item::factory()->create();

        $this->actingAs($this->userWithRole(Role::ADMIN))
            ->delete(route('categories.destroy', $item->category))
            ->assertSessionHas('error');

        $this->assertModelExists($item->category);
    }

    public function test_staff_and_owner_can_view_but_not_change(): void
    {
        $category = Category::factory()->create(['name' => 'Packaging']);

        foreach ([Role::STAFF, Role::OWNER] as $role) {
            $user = $this->userWithRole($role);
            $this->actingAs($user)->get(route('categories.index'))->assertOk()->assertSee('Packaging');
            $this->actingAs($user)->get(route('categories.create'))->assertForbidden();
            $this->actingAs($user)->post(route('categories.store'), ['name' => 'X'])->assertForbidden();
            $this->actingAs($user)->get(route('categories.edit', $category))->assertForbidden();
            $this->actingAs($user)->put(route('categories.update', $category), ['name' => 'X'])->assertForbidden();
            $this->actingAs($user)->delete(route('categories.destroy', $category))->assertForbidden();
        }

        $this->assertSame('Packaging', $category->fresh()->name);
    }

    public function test_admin_sees_forms(): void
    {
        $admin = $this->userWithRole(Role::ADMIN);
        $category = Category::factory()->create(['name' => 'Tea']);

        $this->actingAs($admin)->get(route('categories.create'))->assertOk();
        $this->actingAs($admin)->get(route('categories.edit', $category))->assertOk()->assertSee('Tea');
    }
}
