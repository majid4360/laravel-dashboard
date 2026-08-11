<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\ProductAttributeTerm;
use App\Models\Role;
use App\Models\RolePermission;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $superAdmin = Role::create([
            'name' => 'Super Admin',
            'slug' => 'super-admin',
            'description' => 'Full access to all features',
            'is_super_admin' => true,
        ]);

        $customer = Role::create([
            'name' => 'Customer',
            'slug' => 'customer',
            'description' => 'Regular customer with limited access',
            'is_super_admin' => false,
        ]);

        RolePermission::insert([
            ['role_id' => $customer->id, 'route_name' => 'dashboard', 'created_at' => now(), 'updated_at' => now()],
            ['role_id' => $customer->id, 'route_name' => 'search', 'created_at' => now(), 'updated_at' => now()],
            ['role_id' => $customer->id, 'route_name' => 'users', 'created_at' => now(), 'updated_at' => now()],
            ['role_id' => $customer->id, 'route_name' => 'products', 'created_at' => now(), 'updated_at' => now()],
            ['role_id' => $customer->id, 'route_name' => 'products.create', 'created_at' => now(), 'updated_at' => now()],
            ['role_id' => $customer->id, 'route_name' => 'products.edit', 'created_at' => now(), 'updated_at' => now()],
            ['role_id' => $customer->id, 'route_name' => 'settings', 'created_at' => now(), 'updated_at' => now()],
            ['role_id' => $customer->id, 'route_name' => 'reports', 'created_at' => now(), 'updated_at' => now()],
            ['role_id' => $customer->id, 'route_name' => 'images', 'created_at' => now(), 'updated_at' => now()],
            ['role_id' => $customer->id, 'route_name' => 'brands', 'created_at' => now(), 'updated_at' => now()],
            ['role_id' => $customer->id, 'route_name' => 'brands.create', 'created_at' => now(), 'updated_at' => now()],
            ['role_id' => $customer->id, 'route_name' => 'brands.edit', 'created_at' => now(), 'updated_at' => now()],
            ['role_id' => $customer->id, 'route_name' => 'categories', 'created_at' => now(), 'updated_at' => now()],
            ['role_id' => $customer->id, 'route_name' => 'categories.create', 'created_at' => now(), 'updated_at' => now()],
            ['role_id' => $customer->id, 'route_name' => 'categories.edit', 'created_at' => now(), 'updated_at' => now()],
            ['role_id' => $customer->id, 'route_name' => 'tasks', 'created_at' => now(), 'updated_at' => now()],
            ['role_id' => $customer->id, 'route_name' => 'sliders', 'created_at' => now(), 'updated_at' => now()],
            ['role_id' => $customer->id, 'route_name' => 'slides', 'created_at' => now(), 'updated_at' => now()],
            ['role_id' => $customer->id, 'route_name' => 'popups', 'created_at' => now(), 'updated_at' => now()],
            ['role_id' => $customer->id, 'route_name' => 'float-blocks', 'created_at' => now(), 'updated_at' => now()],
            ['role_id' => $customer->id, 'route_name' => 'stories', 'created_at' => now(), 'updated_at' => now()],
            ['role_id' => $customer->id, 'route_name' => 'tickets', 'created_at' => now(), 'updated_at' => now()],
            ['role_id' => $customer->id, 'route_name' => 'appearance', 'created_at' => now(), 'updated_at' => now()],
            ['role_id' => $customer->id, 'route_name' => 'services', 'created_at' => now(), 'updated_at' => now()],
            ['role_id' => $customer->id, 'route_name' => 'services.categories.create', 'created_at' => now(), 'updated_at' => now()],
            ['role_id' => $customer->id, 'route_name' => 'services.categories.edit', 'created_at' => now(), 'updated_at' => now()],
            ['role_id' => $customer->id, 'route_name' => 'appointments', 'created_at' => now(), 'updated_at' => now()],
            ['role_id' => $customer->id, 'route_name' => 'appointments.services', 'created_at' => now(), 'updated_at' => now()],
            ['role_id' => $customer->id, 'route_name' => 'appointments.services.add', 'created_at' => now(), 'updated_at' => now()],
            ['role_id' => $customer->id, 'route_name' => 'appointments.customers', 'created_at' => now(), 'updated_at' => now()],
            ['role_id' => $customer->id, 'route_name' => 'appointments.settings', 'created_at' => now(), 'updated_at' => now()],
            ['role_id' => $customer->id, 'route_name' => 'appointments.dashboard', 'created_at' => now(), 'updated_at' => now()],
            ['role_id' => $customer->id, 'route_name' => 'book', 'created_at' => now(), 'updated_at' => now()],
            ['role_id' => $customer->id, 'route_name' => 'store.dashboard', 'created_at' => now(), 'updated_at' => now()],
            ['role_id' => $customer->id, 'route_name' => 'store.orders', 'created_at' => now(), 'updated_at' => now()],
            ['role_id' => $customer->id, 'route_name' => 'store.orders.detail', 'created_at' => now(), 'updated_at' => now()],
            ['role_id' => $customer->id, 'route_name' => 'store.inventory', 'created_at' => now(), 'updated_at' => now()],
            ['role_id' => $customer->id, 'route_name' => 'store.coupons', 'created_at' => now(), 'updated_at' => now()],
            ['role_id' => $customer->id, 'route_name' => 'store.shipping', 'created_at' => now(), 'updated_at' => now()],
            ['role_id' => $customer->id, 'route_name' => 'store.payments', 'created_at' => now(), 'updated_at' => now()],
            ['role_id' => $customer->id, 'route_name' => 'store.taxes', 'created_at' => now(), 'updated_at' => now()],
            ['role_id' => $customer->id, 'route_name' => 'store.settings', 'created_at' => now(), 'updated_at' => now()],
            ['role_id' => $customer->id, 'route_name' => 'store.customers', 'created_at' => now(), 'updated_at' => now()],
            ['role_id' => $customer->id, 'route_name' => 'store.returns', 'created_at' => now(), 'updated_at' => now()],
            ['role_id' => $customer->id, 'route_name' => 'store.reviews', 'created_at' => now(), 'updated_at' => now()],
            ['role_id' => $customer->id, 'route_name' => 'store.reviews.criteria', 'created_at' => now(), 'updated_at' => now()],
            ['role_id' => $customer->id, 'route_name' => 'shop', 'created_at' => now(), 'updated_at' => now()],
            ['role_id' => $customer->id, 'route_name' => 'shop.product', 'created_at' => now(), 'updated_at' => now()],
            ['role_id' => $customer->id, 'route_name' => 'size-guides', 'created_at' => now(), 'updated_at' => now()],
            ['role_id' => $customer->id, 'route_name' => 'faqs', 'created_at' => now(), 'updated_at' => now()],
            ['role_id' => $customer->id, 'route_name' => 'attributes', 'created_at' => now(), 'updated_at' => now()],
            ['role_id' => $customer->id, 'route_name' => 'menus', 'created_at' => now(), 'updated_at' => now()],
            ['role_id' => $customer->id, 'route_name' => 'push.dashboard', 'created_at' => now(), 'updated_at' => now()],
            ['role_id' => $customer->id, 'route_name' => 'push.subscribers', 'created_at' => now(), 'updated_at' => now()],
            ['role_id' => $customer->id, 'route_name' => 'push.templates', 'created_at' => now(), 'updated_at' => now()],
            ['role_id' => $customer->id, 'route_name' => 'push.compose', 'created_at' => now(), 'updated_at' => now()],
            ['role_id' => $customer->id, 'route_name' => 'push.automations', 'created_at' => now(), 'updated_at' => now()],
            ['role_id' => $customer->id, 'route_name' => 'push.history', 'created_at' => now(), 'updated_at' => now()],
            ['role_id' => $customer->id, 'route_name' => 'push.settings', 'created_at' => now(), 'updated_at' => now()],
            ['role_id' => $customer->id, 'route_name' => 'pwa.dashboard', 'created_at' => now(), 'updated_at' => now()],
            ['role_id' => $customer->id, 'route_name' => 'pwa.settings', 'created_at' => now(), 'updated_at' => now()],
            ['role_id' => $customer->id, 'route_name' => 'pwa.analytics', 'created_at' => now(), 'updated_at' => now()],
            ['role_id' => $customer->id, 'route_name' => 'seo.dashboard', 'created_at' => now(), 'updated_at' => now()],
            ['role_id' => $customer->id, 'route_name' => 'seo.schemas', 'created_at' => now(), 'updated_at' => now()],
            ['role_id' => $customer->id, 'route_name' => 'seo.settings', 'created_at' => now(), 'updated_at' => now()],
            ['role_id' => $customer->id, 'route_name' => 'seo.redirects', 'created_at' => now(), 'updated_at' => now()],
             ['role_id' => $customer->id, 'route_name' => 'seo.404', 'created_at' => now(), 'updated_at' => now()],
             ['role_id' => $customer->id, 'route_name' => 'seo.bulk', 'created_at' => now(), 'updated_at' => now()],
             ['role_id' => $customer->id, 'route_name' => 'sms.dashboard', 'created_at' => now(), 'updated_at' => now()],
             ['role_id' => $customer->id, 'route_name' => 'sms.compose', 'created_at' => now(), 'updated_at' => now()],
             ['role_id' => $customer->id, 'route_name' => 'sms.campaigns', 'created_at' => now(), 'updated_at' => now()],
             ['role_id' => $customer->id, 'route_name' => 'sms.templates', 'created_at' => now(), 'updated_at' => now()],
             ['role_id' => $customer->id, 'route_name' => 'sms.providers', 'created_at' => now(), 'updated_at' => now()],
             ['role_id' => $customer->id, 'route_name' => 'sms.logs', 'created_at' => now(), 'updated_at' => now()],
             ['role_id' => $customer->id, 'route_name' => 'sms.settings', 'created_at' => now(), 'updated_at' => now()],
         ]);

        $admin = User::factory()->create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'role_id' => $superAdmin->id,
        ]);

        $admin->logActivity('account_created', 'Admin account created');

        $customerUser = User::factory()->create([
            'name' => 'John Customer',
            'email' => 'customer@example.com',
            'role_id' => $customer->id,
        ]);

        $customerUser->logActivity('account_created', 'Customer account created');

        User::factory(49)->create(['role_id' => $customer->id]);

        // Brands
        foreach (['Nike', 'Adidas', 'Apple', 'Samsung', 'Sony'] as $name) {
            Brand::create(['name' => $name]);
        }

        // Categories
        $electronics = Category::create(['name' => 'Electronics']);
        $clothing = Category::create(['name' => 'Clothing']);
        Category::create(['name' => 'Phones', 'parent_id' => $electronics->id]);
        Category::create(['name' => 'Laptops', 'parent_id' => $electronics->id]);
        Category::create(['name' => 'Headphones', 'parent_id' => $electronics->id]);
        Category::create(['name' => 'Shoes', 'parent_id' => $clothing->id]);
        Category::create(['name' => 'T-Shirts', 'parent_id' => $clothing->id]);

        // Tags
        foreach (['New', 'Sale', 'Best Seller', 'Limited Edition', 'Eco'] as $name) {
            Tag::create(['name' => $name]);
        }

        // Attributes
        $color = ProductAttribute::create(['name' => 'Color']);
        $size = ProductAttribute::create(['name' => 'Size']);

        foreach (['Red', 'Blue', 'Green', 'Black', 'White'] as $term) {
            ProductAttributeTerm::create(['product_attribute_id' => $color->id, 'name' => $term]);
        }
        foreach (['Small', 'Medium', 'Large', 'XL'] as $term) {
            ProductAttributeTerm::create(['product_attribute_id' => $size->id, 'name' => $term]);
        }

        // Products
        $products = Product::factory(100)->create();
        $allCategories = Category::all();
        $leafCategories = $allCategories->whereNotNull('parent_id')->values();
        $products->each(function ($product) use ($allCategories, $leafCategories) {
            $pick = $leafCategories->count() ? $leafCategories->random() : $allCategories->random();
            $product->categories()->sync([$pick->id]);
        });

        // Appointment services
        \App\Models\AppointmentService::create(['name' => 'Haircut', 'description' => 'Classic haircut', 'duration' => 45, 'price' => 30, 'color' => '#6366f1', 'sort_order' => 1]);
        \App\Models\AppointmentService::create(['name' => 'Beard Trim', 'description' => 'Beard shaping and trim', 'duration' => 20, 'price' => 15, 'color' => '#10b981', 'sort_order' => 2]);
        \App\Models\AppointmentService::create(['name' => 'Full Package', 'description' => 'Haircut + beard + styling', 'duration' => 75, 'price' => 45, 'color' => '#f59e0b', 'sort_order' => 3]);

        // Iranian bank gateways (technical integrations)
        $gatewayRows = [
            ['name' => 'به‌پرداخت ملت', 'slug' => 'mellat', 'description' => 'پرداخت از طریق درگاه به پرداخت ملت', 'is_enabled' => true, 'toman_to_rial' => true, 'direct_redirect' => true, 'test_mode' => true, 'sort_order' => 1],
            ['name' => 'سامان', 'slug' => 'saman', 'description' => 'پرداخت آنلاین از طریق درگاه سامان', 'is_enabled' => false, 'sort_order' => 2],
            ['name' => 'پارسیان', 'slug' => 'parsian', 'description' => 'پرداخت از طریق درگاه پارسیان', 'is_enabled' => false, 'sort_order' => 3],
            ['name' => 'ملی', 'slug' => 'melli', 'description' => 'پرداخت از طریق درگاه ملی', 'is_enabled' => false, 'sort_order' => 4],
            ['name' => 'تجارت', 'slug' => 'tejarat', 'description' => 'پرداخت از طریق درگاه تجارت', 'is_enabled' => false, 'sort_order' => 5],
            ['name' => 'زرین‌پال', 'slug' => 'zarinpal', 'description' => 'پرداخت از طریق زرین‌پال', 'is_enabled' => false, 'sort_order' => 6],
        ];
        foreach ($gatewayRows as $row) {
            \App\Models\PaymentGateway::updateOrCreate(['slug' => $row['slug']], $row);
        }

        $this->call(MenuSeeder::class);
        $this->call(BlogSeeder::class);
        $this->call(ReviewCriteriaSeeder::class);
        $this->call(PushSeeder::class);
         $this->call(PwaSeeder::class);
         $this->call(SeoSeeder::class);
         $this->call(SmsSeeder::class);
        $this->call(CacheSeeder::class);
        $this->call(NewsletterSeeder::class);
        $this->call(TorobSeeder::class);
    }
}
