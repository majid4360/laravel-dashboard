<?php

namespace Tests\Feature;

use App\Livewire\Admin\ShippingManager;
use App\Models\Role;
use App\Models\ShippingZone;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ShippingManagerTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $role = Role::create(['name' => 'Super', 'slug' => 'super-admin', 'is_super_admin' => true]);
        return User::factory()->create(['role_id' => $role->id]);
    }

    public function test_saving_zone_persists_selected_countries(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(ShippingManager::class)
            ->call('createZone')
            ->set('zoneName', 'Test Zone')
            ->set('zoneCountries', ['US', 'CA', 'GB'])
            ->call('saveZone');

        $this->assertDatabaseHas('shipping_zones', ['name' => 'Test Zone']);
        $zone = ShippingZone::where('name', 'Test Zone')->first();
        $this->assertSame(['US', 'CA', 'GB'], $zone->countries);
    }

    public function test_country_codes_are_normalized_to_uppercase(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(ShippingManager::class)
            ->call('createZone')
            ->set('zoneName', 'US Zone')
            ->set('zoneCountries', ['us', ' ca '])
            ->call('saveZone');

        $zone = ShippingZone::where('name', 'US Zone')->first();
        $this->assertSame(['US', 'CA'], $zone->countries);
    }

    public function test_save_zone_with_no_countries_means_all_countries(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(ShippingManager::class)
            ->call('createZone')
            ->set('zoneName', 'Empty Zone')
            ->set('zoneCountries', [])
            ->call('saveZone')
            ->assertHasNoErrors();

        $zone = ShippingZone::where('name', 'Empty Zone')->first();
        $this->assertSame([], $zone->countries ?? []);
    }
}