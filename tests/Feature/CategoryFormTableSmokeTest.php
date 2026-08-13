<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryFormTableSmokeTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $role = Role::create(['name' => 'Super Admin', 'slug' => 'super-admin', 'is_super_admin' => true]);
        return User::factory()->create(['role_id' => $role->id]);
    }

    public function test_create_page_renders_categories_table(): void
    {
        Category::create(['name' => 'Root Cat', 'slug' => 'root-cat']);
        Category::create(['name' => 'Child Cat', 'slug' => 'child-cat', 'parent_id' => 1]);

        $this->actingAs($this->admin())
            ->get('/manager/categories/create')
            ->assertOk()
            ->assertSee('Root Cat')
            ->assertSee('Child Cat');
    }

    public function test_edit_page_renders_categories_table(): void
    {
        $category = Category::create(['name' => 'To Edit', 'slug' => 'to-edit']);
        Category::create(['name' => 'Other Cat', 'slug' => 'other-cat']);

        $this->actingAs($this->admin())
            ->get("/manager/categories/{$category->id}/edit")
            ->assertOk()
            ->assertSee('To Edit')
            ->assertSee('Other Cat');
    }
}