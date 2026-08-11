<?php

namespace Tests\Feature;

use App\Models\CacheEntry;
use App\Models\CacheServer;
use App\Models\CacheSetting;
use App\Models\CacheSmartRule;
use App\Models\CacheSnapshot;
use App\Services\Cache\CacheManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class CacheManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function cache(): CacheManager
    {
        return app(CacheManager::class);
    }

    public function test_categories_and_category_lookup(): void
    {
        $categories = $this->cache()->categories();
        $this->assertNotEmpty($categories);
        $this->assertArrayHasKey('product', $this->ids($categories));

        $product = $this->cache()->category('product');
        $this->assertNotNull($product);
        $this->assertSame('Product Cache', $product['label']);
        $this->assertSame('registry', $product['provider']);

        $this->assertNull($this->cache()->category('does-not-exist'));
    }

    public function test_remember_and_register_entry(): void
    {
        $value = $this->cache()->remember('product', 'product.test.1', 300, fn () => ['name' => 'Widget']);
        $this->assertSame(['name' => 'Widget'], $value);

        $entry = CacheEntry::where('key', 'product.test.1')->first();
        $this->assertNotNull($entry);
        $this->assertSame('product', $entry->category);
        $this->assertSame('array', $entry->value_type);
        $this->assertGreaterThan(0, $entry->size_bytes);
    }

    public function test_clear_registry_category_removes_entries(): void
    {
        $this->cache()->remember('product', 'product.test.1', 300, fn () => 'a');
        $this->cache()->remember('product', 'product.test.2', 300, fn () => 'b');
        $this->cache()->remember('menu', 'menu.main', 300, fn () => 'c');

        $this->assertSame(2, CacheEntry::where('category', 'product')->count());

        $result = $this->cache()->clear('product');

        $this->assertSame(2, $result['files_removed']);
        $this->assertSame('success', $result['status']);
        $this->assertSame(0, CacheEntry::where('category', 'product')->count());
        $this->assertSame(1, CacheEntry::where('category', 'menu')->count());
    }

    public function test_clear_unknown_category_throws(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->cache()->clear('nope');
    }

    public function test_clear_all_flushes(): void
    {
        $this->cache()->remember('product', 'product.test.1', 300, fn () => 'a');
        $this->cache()->remember('menu', 'menu.main', 300, fn () => 'b');

        $this->cache()->clearAll();

        $this->assertSame(0, CacheEntry::count());
        $this->assertNotNull(CacheSetting::getValue('last_clear_at'));
    }

    public function test_stats_shape_and_hit_rate(): void
    {
        \App\Services\Cache\CacheMetricsRecorder::flush();
        CacheSetting::setValue('stats_total_hits', 90);
        CacheSetting::setValue('stats_total_misses', 10);

        $stats = $this->cache()->stats();

        $this->assertArrayHasKey('total_entries', $stats);
        $this->assertArrayHasKey('hit_rate', $stats);
        $this->assertArrayHasKey('driver', $stats);
        $this->assertEqualsWithDelta(90.0, $stats['hit_rate'], 0.5);
        $this->assertEqualsWithDelta(10.0, $stats['miss_rate'], 0.5);
    }

    public function test_explore_entries_filters_and_sorts(): void
    {
        $this->cache()->remember('product', 'product.alpha', 300, fn () => 'a');
        $this->cache()->remember('product', 'product.beta', -10, fn () => 'b');
        $this->cache()->remember('menu', 'menu.main', 300, fn () => 'c');

        $all = $this->cache()->exploreEntries();
        $this->assertSame(3, $all->total());

        $product = $this->cache()->exploreEntries(['category' => 'product']);
        $this->assertSame(2, $product->total());

        $q = $this->cache()->exploreEntries(['q' => 'alpha']);
        $this->assertSame(1, $q->total());

        $expired = $this->cache()->exploreEntries(['status' => 'expired']);
        $this->assertSame(1, $expired->total());
    }

    public function test_snapshot_records_a_row(): void
    {
        $this->cache()->snapshot();

        $this->assertSame(1, CacheSnapshot::count());
        $snapshot = CacheSnapshot::first();
        $this->assertNotNull($snapshot->captured_at);
        $this->assertArrayHasKey('driver', $snapshot->data);
    }

    public function test_clear_expired_removes_only_expired(): void
    {
        $this->cache()->remember('product', 'product.keep', 300, fn () => 'a');
        $this->cache()->remember('product', 'product.gone', -10, fn () => 'b');

        $removed = $this->cache()->clearExpired();

        $this->assertSame(1, $removed);
        $this->assertDatabaseHas('cache_entries', ['key' => 'product.keep']);
        $this->assertDatabaseMissing('cache_entries', ['key' => 'product.gone']);
    }

    public function test_trigger_event_clears_smart_rule_targets(): void
    {
        CacheSmartRule::create([
            'event' => 'product.updated',
            'cache_types' => ['product', 'search'],
            'is_enabled' => true,
        ]);

        $this->cache()->remember('product', 'product.test.1', 300, fn () => 'a');
        $this->cache()->remember('search', 'search.term', 300, fn () => 'b');
        $this->cache()->remember('menu', 'menu.main', 300, fn () => 'c');

        $this->cache()->triggerEvent('product.updated');

        $this->assertSame(0, CacheEntry::whereIn('category', ['product', 'search'])->count());
        $this->assertSame(1, CacheEntry::where('category', 'menu')->count());
    }

    public function test_warm_products_does_not_throw(): void
    {
        $result = $this->cache()->warm('product');
        $this->assertSame('success', $result['status']);
        $this->assertContains('product', $result['targets']);
    }

    public function test_backup_and_restore_round_trip(): void
    {
        $this->cache()->remember('product', 'product.test.1', 300, fn () => 'value-one');

        $backup = $this->cache()->backup();
        $this->assertSame('success', $backup['status']);

        $this->cache()->clear('product');
        $this->assertSame(0, CacheEntry::count());

        $restore = $this->cache()->restore($backup['file']);
        $this->assertSame('success', $restore['status']);

        $this->assertSame('value-one', Cache::get('product.test.1'));
    }

    public function test_settings_round_trip(): void
    {
        $this->cache()->setSetting('default_ttl', '600');
        $this->assertSame('600', $this->cache()->setting('default_ttl'));

        $this->cache()->setMany(['a' => '1', 'b' => '2']);
        $this->assertSame('1', $this->cache()->setting('a'));
        $this->assertSame('2', $this->cache()->setting('b'));
    }

    public function test_can_requires_authenticated_user_and_grants_super_admin(): void
    {
        $this->assertFalse($this->cache()->can('clear'));

        $role = \App\Models\Role::create(['name' => 'Super Admin', 'slug' => 'super-admin', 'is_super_admin' => true]);
        $user = \App\Models\User::factory()->create(['role_id' => $role->id]);
        $this->actingAs($user);

        $this->assertTrue($this->cache()->can('clear'));
        $this->assertTrue($this->cache()->can('warm'));
        $this->assertTrue($this->cache()->can('manage'));
    }

    public function test_snapshot_command_runs(): void
    {
        $this->artisan('cache:snapshot')->assertSuccessful();
        $this->assertSame(1, CacheSnapshot::count());
    }

    public function test_clear_product_command_runs(): void
    {
        $this->cache()->remember('product', 'product.test.1', 300, fn () => 'a');
        $this->artisan('cache:clear', ['category' => 'product'])->assertSuccessful();
        $this->assertSame(0, CacheEntry::where('category', 'product')->count());
    }

    public function test_api_returns_503_until_configured(): void
    {
        $this->getJson('/api/cache/stats')->assertStatus(503);
    }

    public function test_api_stats_requires_valid_token(): void
    {
        CacheSetting::setValue('api_token', 'cache_valid_test_token');

        $this->getJson('/api/cache/stats')->assertUnauthorized();
        $this->getJson('/api/cache/stats', ['Authorization' => 'Bearer wrong-token'])->assertUnauthorized();
        $this->getJson('/api/cache/stats', ['Authorization' => 'Bearer cache_valid_test_token'])
            ->assertOk()
            ->assertJsonPath('driver', 'array');
    }

    public function test_api_clear_requires_valid_token(): void
    {
        CacheSetting::setValue('api_token', 'cache_valid_test_token');

        $this->postJson('/api/cache/clear', ['category' => 'product'])->assertUnauthorized();
        $this->postJson('/api/cache/clear', ['category' => 'product'], ['Authorization' => 'Bearer cache_valid_test_token'])
            ->assertOk()
            ->assertJsonPath('ok', true);
    }

    public function test_api_clear_rejects_unknown_category(): void
    {
        CacheSetting::setValue('api_token', 'cache_valid_test_token');
        $this->postJson('/api/cache/clear', ['category' => 'nope'], ['Authorization' => 'Bearer cache_valid_test_token'])
            ->assertStatus(422);
    }

    public function test_cache_server_registration(): void
    {
        $server = CacheServer::create([
            'name' => 'web-01',
            'hostname' => gethostname(),
            'driver' => 'database',
            'status' => 'ok',
        ]);
        $this->assertTrue($server->is_current);
    }

    public static function cachePageProvider(): array
    {
        return [
            'dashboard' => ['cache'],
            'explorer' => ['cache/explorer'],
            'categories' => ['cache/categories'],
            'drivers' => ['cache/drivers'],
            'schedule' => ['cache/schedule'],
            'rules' => ['cache/rules'],
            'logs' => ['cache/logs'],
            'settings' => ['cache/settings'],
            'servers' => ['cache/servers'],
            'performance' => ['cache/performance'],
            'notifications' => ['cache/notifications'],
            'warming' => ['cache/warming'],
        ];
    }

    /** @dataProvider cachePageProvider */
    public function test_cache_page_renders_for_super_admin(string $path): void
    {
        // The array cache store is not transaction-bound, so flush any state
        // left by earlier tests to keep this assertion deterministic.
        Cache::flush();

        $role = \App\Models\Role::create(['name' => 'Super Admin', 'slug' => 'super-admin', 'is_super_admin' => true]);
        $user = \App\Models\User::factory()->create(['role_id' => $role->id]);
        $this->actingAs($user);

        $this->get($path)
            ->assertOk()
            ->assertSee('what it does for speed')
            ->assertSee('How to use it');
    }

    protected function ids(array $categories): array
    {
        return array_column($categories, 'id', 'id');
    }
}
