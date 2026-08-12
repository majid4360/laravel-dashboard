<?php

namespace Tests\Feature;

use App\Livewire\Admin\ProductForm;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\ProductAttributeTerm;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProductAttributePersistenceTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $role = Role::create(['name' => 'Super Admin', 'slug' => 'super-admin', 'is_super_admin' => true]);
        return User::factory()->create(['role_id' => $role->id]);
    }

    public function test_assigned_attributes_survive_save_and_reload(): void
    {
        $this->actingAs($this->admin());

        $color = ProductAttribute::create(['name' => 'Color', 'type' => 'select']);
        $red = ProductAttributeTerm::create(['product_attribute_id' => $color->id, 'name' => 'Red']);
        $blue = ProductAttributeTerm::create(['product_attribute_id' => $color->id, 'name' => 'Blue']);

        $product = Product::factory()->create([
            'name' => 'Test Shirt',
            'type' => 'variable',
        ]);

        // Simulate the user assigning Color → Red/Blue and saving.
        Livewire::test(ProductForm::class, ['id' => $product->id])
            ->set('attributeSelections', [
                [
                    'attribute_id' => (string) $color->id,
                    'term_ids' => [(string) $red->id, (string) $blue->id],
                    'visible' => true,
                    'for_variations' => true,
                ],
            ])
            ->call('save')
            ->assertHasNoErrors();

        // Reload in a NEW component (simulates page refresh) → selections must come back.
        Livewire::test(ProductForm::class, ['id' => $product->id])
            ->assertSet('attributeSelections', [
                [
                    'attribute_id' => (string) $color->id,
                    'term_ids' => [(string) $red->id, (string) $blue->id],
                    'visible' => true,
                    'for_variations' => true,
                ],
            ]);
    }
}