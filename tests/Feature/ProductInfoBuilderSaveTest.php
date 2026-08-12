<?php

namespace Tests\Feature;

use App\Livewire\Admin\ProductInfoBuilder;
use App\Models\Product;
use App\Models\ProductInformationSection;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProductInfoBuilderSaveTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $role = Role::create(['name' => 'Super Admin', 'slug' => 'super-admin', 'is_super_admin' => true]);
        return User::factory()->create(['role_id' => $role->id]);
    }

    public function test_save_persists_sections_items_and_media(): void
    {
        $this->actingAs($this->admin());
        $product = Product::factory()->create(['name' => 'Builder Product']);

        Livewire::test(ProductInfoBuilder::class, ['productId' => $product->id])
            ->call('addSection', 'specifications')
            ->set('builder.0.title', 'Specifications')
            ->set('builder.0.items.0.key', 'Brand')
            ->set('builder.0.items.0.value', 'Acme')
            ->call('addMedia', 0)
            ->set('builder.0.media.0.type', 'image')
            ->set('builder.0.media.0.url', 'https://example.com/img.jpg')
            ->call('save')
            ->assertHasNoErrors();

        $section = ProductInformationSection::where('product_id', '=', $product->id, 'and')->first();
        $this->assertNotNull($section);
        $this->assertSame('specifications', $section->type);
        $this->assertSame('Specifications', $section->title);

        $items = $section->items;
        $this->assertCount(1, $items);
        $this->assertSame('Brand', $items[0]->key);
        $this->assertSame('Acme', $items[0]->value);

        $media = $section->media;
        $this->assertCount(1, $media);
        $this->assertSame('image', $media[0]->type);
        $this->assertSame('https://example.com/img.jpg', $media[0]->url);
    }

    public function test_mount_reloads_existing_sections(): void
    {
        $this->actingAs($this->admin());
        $product = Product::factory()->create(['name' => 'Reload Product']);

        Livewire::test(ProductInfoBuilder::class, ['productId' => $product->id])
            ->call('addSection', 'faq')
            ->set('builder.0.title', 'FAQ')
            ->call('addItem', 0)
            ->set('builder.0.items.0.key', 'Q1')
            ->set('builder.0.items.0.value', 'Answer')
            ->call('save')
            ->assertHasNoErrors();

        // Fresh mount simulates page refresh → sections, items, media must come back.
        Livewire::test(ProductInfoBuilder::class, ['productId' => $product->id])
            ->assertSet('builder.0.title', 'FAQ')
            ->assertSet('builder.0.type', 'faq')
            ->assertSet('builder.0.items.0.key', 'Q1')
            ->assertSet('builder.0.items.0.value', 'Answer');
    }
}