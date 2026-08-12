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

class GenerateVariationsTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $role = Role::create(['name' => 'Super Admin', 'slug' => 'super-admin', 'is_super_admin' => true]);
        return User::factory()->create(['role_id' => $role->id]);
    }

    public function test_generate_variations_creates_cartesian_combinations(): void
    {
        $this->actingAs($this->admin());

        $color = ProductAttribute::create(['name' => 'Color', 'type' => 'select']);
        $size = ProductAttribute::create(['name' => 'Size', 'type' => 'select']);
        $red = ProductAttributeTerm::create(['product_attribute_id' => $color->id, 'name' => 'Red']);
        $blue = ProductAttributeTerm::create(['product_attribute_id' => $color->id, 'name' => 'Blue']);
        $large = ProductAttributeTerm::create(['product_attribute_id' => $size->id, 'name' => 'Large']);
        $small = ProductAttributeTerm::create(['product_attribute_id' => $size->id, 'name' => 'Small']);

        $product = Product::factory()->create(['type' => 'variable']);

        Livewire::test(ProductForm::class, ['id' => $product->id])
            ->call('generateVariationsFromAttributes')
            ->assertSet('generateVariations', true)
            ->assertSet('variations', []) // no for_variations selected yet → nothing generated

            ->set('attributeSelections', [
                [
                    'attribute_id' => (string) $color->id,
                    'term_ids' => [(string) $red->id, (string) $blue->id],
                    'visible' => true,
                    'for_variations' => true,
                ],
                [
                    'attribute_id' => (string) $size->id,
                    'term_ids' => [(string) $large->id, (string) $small->id],
                    'visible' => true,
                    'for_variations' => true,
                ],
            ])
            ->call('generateVariationsFromAttributes')
            ->assertSet('variations', function ($variations) {
                $this->assertCount(4, $variations);

                $combos = array_map(fn ($v) => $v['attributes'], $variations);

                $this->assertContains(['Color' => 'Red', 'Size' => 'Large'], $combos);
                $this->assertContains(['Color' => 'Red', 'Size' => 'Small'], $combos);
                $this->assertContains(['Color' => 'Blue', 'Size' => 'Large'], $combos);
                $this->assertContains(['Color' => 'Blue', 'Size' => 'Small'], $combos);

                // default stock status and no id (not yet persisted)
                foreach ($variations as $v) {
                    $this->assertSame('instock', $v['stock_status']);
                    $this->assertNull($v['id']);
                    $this->assertFalse($v['is_default']);
                    $this->assertSame('', $v['sku']);
                    $this->assertSame('', $v['regular_price']);
                    $this->assertSame('', $v['sale_price']);
                }

                return true;
            });
    }

    public function test_generate_variations_ignores_selections_not_marked_for_variations(): void
    {
        $this->actingAs($this->admin());

        $color = ProductAttribute::create(['name' => 'Color', 'type' => 'select']);
        $red = ProductAttributeTerm::create(['product_attribute_id' => $color->id, 'name' => 'Red']);
        $blue = ProductAttributeTerm::create(['product_attribute_id' => $color->id, 'name' => 'Blue']);

        $product = Product::factory()->create(['type' => 'variable']);

        Livewire::test(ProductForm::class, ['id' => $product->id])
            ->set('attributeSelections', [
                [
                    'attribute_id' => (string) $color->id,
                    'term_ids' => [(string) $red->id, (string) $blue->id],
                    'visible' => true,
                    'for_variations' => false, // not used for variations
                ],
            ])
            ->call('generateVariationsFromAttributes')
            ->assertSet('variations', []);
    }
}