<?php

namespace App\Livewire\Admin;

use App\Models\Role;
use Livewire\Component;
use Livewire\WithPagination;

class RoleManager extends Component
{
    use WithPagination;

    public string $search = '';
    public ?Role $editingRole = null;
    public string $editName = '';
    public string $editDescription = '';
    public array $selectedRoutes = [];

    protected $queryString = ['search'];

    protected $rules = [
        'editName' => 'required|string|max:255',
        'editDescription' => 'nullable|string|max:1000',
        'selectedRoutes' => 'array',
    ];

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function createNew()
    {
        $this->cancel();
        $this->editingRole = new Role(); // dummy to show form
    }

    public function edit($id)
    {
        $this->editingRole = Role::with('permissions')->findOrFail($id);
        $this->editName = $this->editingRole->name;
        $this->editDescription = $this->editingRole->description;
        $this->selectedRoutes = $this->editingRole->permissions->pluck('route_name')->toArray();
    }

    public function save()
    {
        $this->validate();

        if ($this->editingRole && $this->editingRole->exists) {
            $role = $this->editingRole;
            $role->update([
                'name' => $this->editName,
                'description' => $this->editDescription,
            ]);
            $role->permissions()->delete();
            if ($this->selectedRoutes) {
                foreach ($this->selectedRoutes as $route) {
                    $role->permissions()->create(['route_name' => $route]);
                }
            }
            auth()->user()->logActivity('role_updated', "Updated role: {$role->name}");
            session()->flash('message', 'Role updated successfully.');
        } else {
            $role = Role::create([
                'name' => $this->editName,
                'description' => $this->editDescription,
                'slug' => \Illuminate\Support\Str::slug($this->editName),
            ]);
            if ($this->selectedRoutes) {
                foreach ($this->selectedRoutes as $route) {
                    $role->permissions()->create(['route_name' => $route]);
                }
            }
            auth()->user()->logActivity('role_created', "Created role: {$role->name}");
            session()->flash('message', 'Role created successfully.');
        }

        app(\App\Services\Cache\CacheManager::class)->clear('permission', ['quiet' => true]);

        $this->cancel();
    }

    public function cancel()
    {
        $this->editingRole = null;
        $this->editName = '';
        $this->editDescription = '';
        $this->selectedRoutes = [];
    }

    public function render()
    {
        $roles = Role::withCount('users')
            ->where('name', 'like', '%' . $this->search . '%')
            ->paginate(10);

        $availableRoutes = [
            'dashboard' => 'Dashboard',
            'users' => 'Users',
            'products' => 'Products',
            'products.create' => 'Products - Create',
            'products.edit' => 'Products - Edit',
            'settings' => 'Settings',
            'reports' => 'Reports',
            'images' => 'Image Library',
            'brands' => 'Brands',
            'brands.create' => 'Brands - Create',
            'brands.edit' => 'Brands - Edit',
            'categories' => 'Categories',
            'categories.create' => 'Categories - Create',
            'categories.edit' => 'Categories - Edit',
            'posts' => 'Blog Posts',
            'posts.create' => 'Blog Posts - Create',
            'posts.edit' => 'Blog Posts - Edit',
            'tasks' => 'Task Board',
            'sliders' => 'Sliders',
            'slides' => 'Slides',
            'popups' => 'Popups',
            'float-blocks' => 'Float Blocks',
            'stories' => 'Stories',
            'tickets' => 'Tickets',
            'appearance' => 'Appearance',
            'services' => 'Services',
            'services.categories.create' => 'Services - Add Category',
            'services.categories.edit' => 'Services - Edit Category',
            'appointments' => 'Appointments',
            'appointments.services' => 'Appointments - Services',
            'appointments.services.add' => 'Appointments - Add Service',
            'appointments.customers' => 'Appointments - Customers',
            'appointments.settings' => 'Appointments - Settings',
            'appointments.dashboard' => 'Appointments - Reports',
            'book' => 'Book Appointment',
            'store.dashboard' => 'Store Dashboard',
            'store.orders' => 'Orders',
            'store.inventory' => 'Inventory',
            'store.coupons' => 'Coupons',
            'store.shipping' => 'Shipping',
            'store.payments' => 'Payments',
            'store.taxes' => 'Taxes',
            'store.settings' => 'Store Settings',
            'store.customers' => 'Store Customers',
            'store.returns' => 'Returns (RMA)',
            'store.reviews' => 'Reviews',
            'size-guides' => 'Size Guides',
            'faqs' => 'FAQ Accordions',
            'attributes' => 'Attributes',
            'menus' => 'Menu Builder',
            'roles' => 'Roles Management',
            'activity-log' => 'Activity Log',
            'cache.dashboard' => 'Cache - Dashboard',
            'cache.explorer' => 'Cache - Explorer',
            'cache.categories' => 'Cache - Categories',
            'cache.drivers' => 'Cache - Drivers',
            'cache.schedule' => 'Cache - Schedule',
            'cache.rules' => 'Cache - Smart Rules',
            'cache.logs' => 'Cache - Logs',
            'cache.settings' => 'Cache - Settings',
            'cache.servers' => 'Cache - Servers',
            'cache.performance' => 'Cache - Performance',
            'cache.notifications' => 'Cache - Notifications',
            'cache.warming' => 'Cache - Warming',
            'cache.clear' => 'Cache - Clear Caches',
            'cache.warm' => 'Cache - Run Warming',
            'cache.backup' => 'Cache - Backup / Restore',
            'cache.export' => 'Cache - Export Logs',
            'cache.manage-drivers' => 'Cache - Manage Drivers',
        ];

        return view('livewire.admin.role-manager', [
            'roles' => $roles,
            'availableRoutes' => $availableRoutes,
        ]);
    }
}
