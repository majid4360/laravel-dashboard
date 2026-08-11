<?php

namespace Tests\Feature;

use App\Livewire\GlobalSearch;
use App\Models\Customer;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use App\Services\GlobalSearch\GlobalSearch as GlobalSearchService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class GlobalSearchTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $role = Role::create(['name' => 'Super', 'slug' => 'super-admin', 'is_super_admin' => true]);
        return User::factory()->create(['role_id' => $role->id]);
    }

    private function seedStore(): Product
    {
        $product = Product::factory()->create(['name' => 'iPhone 15 Pro', 'sku' => 'IP15', 'status' => 'active']);
        $product->meta()->updateOrCreate([], ['regular_price' => 999, 'sale_price' => null]);

        $customer = Customer::create(['name' => 'Majid', 'email' => 'majid@example.com', 'phone' => '0912']);
        Order::create(['customer_id' => $customer->id, 'total' => 999]);

        return $product;
    }

    public function test_search_page_renders_with_query(): void
    {
        $this->actingAs($this->admin());
        $this->seedStore();

        $this->get('/search?q=iPhone')->assertOk()->assertSee('iPhone 15 Pro');
    }

    public function test_searches_products_and_orders(): void
    {
        $this->actingAs($this->admin());
        $this->seedStore();

        Livewire::test(GlobalSearch::class)
            ->set('q', 'iPhone')
            ->assertSet('groups.products.items.0.title', 'iPhone 15 Pro');

        Livewire::test(GlobalSearch::class)
            ->set('q', 'ORD-000001')
            ->assertSet('groups.orders.items.0.title', 'ORD-000001');
    }

    public function test_operator_scopes_to_one_category(): void
    {
        $this->actingAs($this->admin());
        $this->seedStore();

        $component = Livewire::test(GlobalSearch::class)
            ->set('q', 'product:iPhone')
            ->assertHasNoErrors();

        $component->assertSet('groups.products.items.0.title', 'iPhone 15 Pro');
        // operator dropped the "product:" prefix and only the products group exists
        $this->assertArrayHasKey('products', $component->get('groups'));
        $this->assertArrayNotHasKey('orders', $component->get('groups'));
    }

    public function test_categories_are_permission_gated(): void
    {
        $role = Role::create(['name' => 'Warehouse', 'slug' => 'warehouse', 'is_super_admin' => false]);
        $user = User::factory()->create(['role_id' => $role->id]);
        $this->actingAs($user);

        $service = app(GlobalSearchService::class);
        $categories = $service->categories($user);

        // no role_permissions rows => nothing accessible except nothing; returns hidden
        $this->assertArrayNotHasKey('returns', $categories);
        $this->assertArrayNotHasKey('users', $categories);

        // super admin sees everything
        $this->assertArrayHasKey('returns', app(GlobalSearchService::class)->categories($this->admin()));
    }

    public function test_menu_item_search_links_to_its_destination(): void
    {
        $this->actingAs($this->admin());
        $menu = Menu::create(['name' => 'Main']);
        MenuItem::create(['menu_id' => $menu->id, 'title' => 'Orders Link', 'type' => 'route', 'url' => 'store.orders']);
        MenuItem::create(['menu_id' => $menu->id, 'title' => 'About Link', 'type' => 'custom', 'url' => '/about']);

        $items = Livewire::test(GlobalSearch::class)
            ->set('q', 'Link')
            ->get('groups')['menus']['items'];

        $urls = collect($items)->pluck('url');
        $this->assertTrue($urls->contains(route('store.orders')), 'route-type item should link to its named route');
        $this->assertTrue($urls->contains('/about'), 'custom item should link to its stored url');
    }

    public function test_search_records_recent_history(): void
    {
        $user = $this->admin();
        $this->actingAs($user);
        $this->seedStore();

        Livewire::test(GlobalSearch::class)
            ->set('q', 'iPhone')
            ->call('search');

        $this->assertDatabaseHas('user_search_history', ['user_id' => $user->id, 'query' => 'iPhone', 'hits' => 1]);
    }
}
