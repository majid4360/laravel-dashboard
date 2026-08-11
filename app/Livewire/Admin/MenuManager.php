<?php

namespace App\Livewire\Admin;

use App\Models\Menu;
use App\Models\MenuItem;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\WithPagination;

class MenuManager extends Component
{
    use WithPagination;

    public string $search = '';
    public string $filterStatus = '';
    public ?int $previewId = null;

    // menu form
    public ?int $editingId = null;
    public string $name = '';
    public string $slug = '';
    public string $description = '';
    public string $type = 'navigation';
    public array $locations = [];
    public array $customLocations = [];
    public string $status = 'active';
    public int $sort_order = 0;

    // tree state
    public array $tree = []; // [key => ['menu_key'..., we'll store via keyed entries]]
    public array $expanded = [];
    public ?string $editingItemKey = null;
    public string $itemTitle = '';
    public string $itemSubtitle = '';
    public string $itemType = 'custom';
    public string $itemUrl = '';
    public string $itemIcon = '';
    public string $itemBadge = '';
    public string $itemPermission = '';
    public string $itemVisibility = '';
    public string $itemTarget = '';

    public const LOCATIONS = [
        'dashboard_sidebar' => 'Admin Dashboard Sidebar',
        'desktop_header' => 'Website Desktop Header',
        'mobile_menu' => 'Website Mobile Menu',
        'footer' => 'Footer Menu',
        'account' => 'Customer Account',
        'top_bar' => 'Top Bar',
        'bottom_nav' => 'Bottom Navigation',
        'sidebar_nav' => 'Sidebar Navigation',
        'category_nav' => 'Category Navigation',
        'mega_menu' => 'Mega Menu',
    ];

    public const ITEM_TYPES = ['custom' => 'Custom URL', 'route' => 'Custom Route', 'category' => 'Category', 'product' => 'Product', 'brand' => 'Brand', 'divider' => 'Divider', 'heading' => 'Heading', 'html' => 'HTML'];

    public const TYPE_GUIDES = [
        'custom' => 'A link to any external or internal URL. Enter the full address in the URL field.',
        'route' => 'Navigate to a Laravel named route (e.g. dashboard, products). Enter the route name in the URL field.',
        'category' => 'Automatically links to a product category page.',
        'product' => 'Direct link to a specific product page.',
        'brand' => 'Links to a brand / manufacturer page.',
        'divider' => 'A visual horizontal separator line between menu items (non-clickable).',
        'heading' => 'A non-clickable section title / group label.',
        'html' => 'A custom HTML block inserted directly into the menu.',
    ];

    public function createNew(): void
    {
        $this->resetMenuForm();
        $this->editingId = -1;
        $this->tree = [];
        $this->expanded = [];
    }

    public function edit(int $id): void
    {
        $menu = Menu::findOrFail($id);
        $this->editingId = $id;
        $this->name = $menu->name;
        $this->slug = $menu->slug;
        $this->description = $menu->description ?? '';
        $this->type = $menu->type;
        $this->locations = $menu->locations ?? [];
        $this->customLocations = array_values(array_filter(
            $this->locations,
            fn ($loc) => !isset(self::LOCATIONS[$loc])
        ));
        $this->locations = array_values(array_filter(
            $this->locations,
            fn ($loc) => isset(self::LOCATIONS[$loc])
        ));
        $this->status = $menu->status;
        $this->sort_order = $menu->sort_order;

        $this->buildTreeFromItems($id);
        $this->expandAll();
    }

    private function buildTreeFromItems(int $menuId): void
    {
        $items = MenuItem::where('menu_id', $menuId)->orderBy('sort_order')->get()->keyBy('id');
        $map = [];
        foreach ($items as $item) {
            $map['i' . $item->id] = [
                'key' => 'i' . $item->id,
                'id' => $item->id,
                'parent_key' => $item->parent_id ? ('i' . $item->parent_id) : null,
                'title' => $item->title,
                'subtitle' => $item->subtitle ?? '',
                'type' => $item->type,
                'url' => $item->url ?? '',
                'icon' => $item->icon ?? '',
                'badge' => $item->badge ?? '',
                'permission' => $item->permission ?? '',
                'visibility' => $item->visibility ?? '',
                'css_class' => $item->css_class ?? '',
                'target' => $item->target ?? '',
            ];
        }
        $this->tree = $map;
    }

    public function resetMenuForm(): void
    {
        $this->name = '';
        $this->slug = '';
        $this->description = '';
        $this->type = 'navigation';
        $this->locations = [];
        $this->customLocations = [];
        $this->status = 'active';
        $this->sort_order = 0;
    }

    public function cancel(): void
    {
        $this->editingId = null;
        $this->resetMenuForm();
        $this->tree = [];
        $this->expanded = [];
        $this->editingItemKey = null;
    }

    // --- Custom locations ---
    public function addCustomLocation(): void
    {
        $this->customLocations[] = '';
    }

    public function removeCustomLocation(int $index): void
    {
        unset($this->customLocations[$index]);
        $this->customLocations = array_values($this->customLocations);
    }

    // --- Tree operations ---
    public function addItem(?string $parentKey = null): void
    {
        $key = 'n' . uniqid();
        $this->tree[$key] = [
            'key' => $key, 'id' => null, 'parent_key' => $parentKey,
            'title' => 'New item', 'subtitle' => '', 'type' => 'custom', 'url' => '',
            'icon' => '', 'badge' => '', 'permission' => '', 'visibility' => '',
            'css_class' => '', 'target' => '',
        ];
        if ($parentKey && !in_array($parentKey, $this->expanded)) {
            $this->expanded[] = $parentKey;
        }
        $this->editingItemKey = $key;
        $this->loadItemFields($key);
    }

    public function toggleExpand(string $key): void
    {
        if (in_array($key, $this->expanded)) {
            $this->expanded = array_values(array_filter($this->expanded, fn ($k) => $k !== $key));
        } else {
            $this->expanded[] = $key;
        }
    }

    public function expandAll(): void
    {
        $this->expanded = array_keys($this->tree);
    }

    public function collapseAll(): void
    {
        $this->expanded = [];
    }

    public function duplicateItem(string $key): void
    {
        $item = $this->tree[$key] ?? null;
        if (!$item) return;
        $newKey = 't' . uniqid();
        $copy = $item;
        $copy['key'] = $newKey;
        $copy['id'] = null;
        $copy['title'] = $item['title'] . ' (copy)';
        // copy children recursively
        $orphans = $this->collectChildren($key);
        $this->tree[$newKey] = $copy;
        foreach ($orphans as $childKey) {
            $childCopy = $this->tree[$childKey];
            $childCopy['key'] = 't' . uniqid();
            $childCopy['id'] = null;
            $this->tree[$childCopy['key']] = $childCopy;
        }
    }

    private function collectChildren(string $parentKey): array
    {
        $children = [];
        foreach ($this->tree as $key => $item) {
            if ($item['parent_key'] === $parentKey) {
                $children[$key] = $item;
                $grandChildren = $this->collectChildren($key);
                foreach ($grandChildren as $gk => $gv) {
                    $children[$gk] = $gv;
                }
            }
        }
        return $children;
    }

    public function removeItem(string $key): void
    {
        $allKeys = array_keys($this->collectChildren($key));
        $allKeys[] = $key;
        foreach ($allKeys as $k) {
            unset($this->tree[$k]);
        }
        $this->expanded = array_values(array_filter($this->expanded, fn ($k) => isset($this->tree[$k])));
        if ($this->editingItemKey === $key) {
            $this->editingItemKey = null;
        }
    }

    public function moveItemUp(string $key): void
    {
        $siblings = $this->siblings($key);
        $pos = array_search($key, $siblings);
        if ($pos && $pos > 0) {
            $this->swapKeys($siblings[$pos - 1], $siblings[$pos]);
        }
    }

    public function moveItemDown(string $key): void
    {
        $siblings = $this->siblings($key);
        $pos = array_search($key, $siblings);
        if ($pos !== false && $pos < count($siblings) - 1) {
            $this->swapKeys($siblings[$pos + 1], $siblings[$pos]);
        }
    }

    private function siblings(string $key): array
    {
        $item = $this->tree[$key] ?? null;
        if (!$item) return [];
        $parent = $item['parent_key'];
        $siblings = [];
        foreach ($this->tree as $k => $i) {
            if ($i['parent_key'] === $parent) {
                $siblings[] = $k;
            }
        }
        return $siblings;
    }

    private function swapKeys(string $a, string $b): void
    {
        $tmp = $this->tree[$a];
        $this->tree[$a] = $this->tree[$b];
        $this->tree[$b] = $tmp;
    }

    // --- Item editor ---
    public function editItem(string $key): void
    {
        $this->editingItemKey = $key;
        $this->loadItemFields($key);
    }

    public function cancelItemEdit(): void
    {
        $this->editingItemKey = null;
        $this->resetItemFields();
    }

    private function loadItemFields(string $key): void
    {
        $item = $this->tree[$key];
        $this->itemTitle = $item['title'];
        $this->itemSubtitle = $item['subtitle'];
        $this->itemType = $item['type'];
        $this->itemUrl = $item['url'];
        $this->itemIcon = $item['icon'];
        $this->itemBadge = $item['badge'];
        $this->itemPermission = $item['permission'];
        $this->itemVisibility = $item['visibility'];
    }

    private function resetItemFields(): void
    {
        $this->itemTitle = '';
        $this->itemSubtitle = '';
        $this->itemType = 'custom';
        $this->itemUrl = '';
        $this->itemIcon = '';
        $this->itemBadge = '';
        $this->itemPermission = '';
        $this->itemVisibility = '';
    }

    public function applyItemEdit(): void
    {
        $key = $this->editingItemKey;
        if (!$key || !isset($this->tree[$key])) return;
        $this->tree[$key]['title'] = $this->itemTitle;
        $this->tree[$key]['subtitle'] = $this->itemSubtitle;
        $this->tree[$key]['type'] = $this->itemType;
        $this->tree[$key]['url'] = $this->itemUrl;
        $this->tree[$key]['icon'] = $this->itemIcon;
        $this->tree[$key]['badge'] = $this->itemBadge;
        $this->tree[$key]['permission'] = $this->itemPermission;
        $this->tree[$key]['visibility'] = $this->itemVisibility;
        $this->editingItemKey = null;
        $this->resetItemFields();
    }

    // --- Save menu + tree ---
    public function save(): void
    {
        $this->validate(['name' => 'required|string|max:255']);

        $locations = $this->locations;
        foreach ($this->customLocations as $loc) {
            $loc = trim($loc);
            if ($loc !== '' && !in_array($loc, $locations)) {
                $locations[] = $loc;
            }
        }

        $data = [
            'name' => $this->name,
            'slug' => $this->slug ?: Str::slug($this->name),
            'description' => $this->description,
            'type' => $this->type,
            'locations' => $locations,
            'status' => $this->status,
            'sort_order' => $this->sort_order,
        ];

        if ($this->editingId === -1) {
            $menu = Menu::create($data);
        } else {
            $menu = Menu::findOrFail($this->editingId);
            $menu->update($data);
        }

        $menu->items()->delete();
        $keyToId = [];
        foreach ($this->tree as $key => $item) {
            $node = $menu->items()->create([
                'parent_id' => $item['parent_key'] && isset($keyToId[$item['parent_key']]) ? $keyToId[$item['parent_key']] : null,
                'title' => $item['title'],
                'subtitle' => $item['subtitle'],
                'type' => $item['type'],
                'url' => $item['url'] ?: null,
                'icon' => $item['icon'] ?: null,
                'badge' => $item['badge'] ?: null,
                'permission' => $item['permission'] ?: null,
                'visibility' => $item['visibility'] ?: null,
                'css_class' => $item['css_class'] ?? null,
                'target' => $item['target'] ?? null,
                'sort_order' => 0,
            ]);
            $keyToId[$key] = $node->id;
        }
        // set sort_order by sibling order
        foreach ($this->tree as $key => $item) {
            $siblings = $this->siblings($key);
            MenuItem::where('id', $keyToId[$key])->update(['sort_order' => array_search($key, $siblings)]);
        }

        $this->editingId = $menu->id;
        session()->flash('message', 'Menu saved.');
    }

    public function duplicate(int $id): void
    {
        $menu = Menu::with('items')->findOrFail($id);
        $copy = Menu::create([
            'name' => $menu->name . ' (Copy)',
            'slug' => Str::slug($menu->name . '-copy'),
            'description' => $menu->description,
            'type' => $menu->type,
            'locations' => $menu->locations,
            'status' => 'draft',
            'sort_order' => $menu->sort_order,
        ]);
        $idMap = [];
        foreach ($menu->items()->orderBy('sort_order')->get() as $item) {
            $newItem = $copy->items()->create([
                'parent_id' => $item->parent_id && isset($idMap[$item->parent_id]) ? $idMap[$item->parent_id] : null,
                'title' => $item->title,
                'subtitle' => $item->subtitle,
                'type' => $item->type,
                'url' => $item->url,
                'icon' => $item->icon,
                'badge' => $item->badge,
                'permission' => $item->permission,
                'visibility' => $item->visibility,
                'css_class' => $item->css_class,
                'target' => $item->target,
                'sort_order' => $item->sort_order,
            ]);
            $idMap[$item->id] = $newItem->id;
        }
        session()->flash('message', 'Menu duplicated.');
    }

    public function delete(int $id): void
    {
        Menu::findOrFail($id)->delete();
        session()->flash('message', 'Menu deleted.');
    }

    public function preview(int $id): void
    {
        $this->previewId = $id;
    }

    public function closePreview(): void
    {
        $this->previewId = null;
    }

    // export/import JSON
    public function export(int $id): void
    {
        $menu = Menu::with('items')->findOrFail($id);
        $data = $menu->items->map(fn ($i) => [
            'parent_id' => $i->parent_id, 'title' => $i->title, 'subtitle' => $i->subtitle, 'type' => $i->type,
            'url' => $i->url, 'icon' => $i->icon, 'badge' => $i->badge, 'permission' => $i->permission,
            'visibility' => $i->visibility, 'css_class' => $i->css_class, 'target' => $i->target, 'sort_order' => $i->sort_order,
        ]);
        session()->flash('message', json_encode($data));
    }

    public function render()
    {
        $menus = Menu::withCount('items')
            ->when($this->search, fn ($q) => $q->where('name', 'like', '%' . $this->search . '%'))
            ->when($this->filterStatus, fn ($q) => $q->where('status', $this->filterStatus))
            ->latest()->paginate(10);

        $preview = $this->previewId ? Menu::with('items')->find($this->previewId) : null;
        $roles = \App\Models\Role::orderBy('name')->get();

        return view('livewire.admin.menu-manager', [
            'menus' => $menus,
            'preview' => $preview,
            'locations' => self::LOCATIONS,
            'itemTypes' => self::ITEM_TYPES,
            'typeGuides' => self::TYPE_GUIDES,
            'roles' => $roles,
        ]);
    }
}