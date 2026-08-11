<nav
    x-data
    :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
    class="fixed inset-y-0 left-0 z-50 w-64 bg-white dark:bg-gray-900 border-r border-gray-200 dark:border-gray-800 transform transition-transform duration-300 ease-in-out lg:translate-x-0 lg:static lg:inset-auto lg:z-auto"
>
    <div class="flex items-center justify-between h-16 px-6 border-b border-gray-200 dark:border-gray-800">
        @php $appearanceLogos = \App\Models\AppearanceSetting::allSettings(); @endphp
        <a href="{{ route('dashboard') }}" wire:navigate class="flex items-center gap-2">
            @if (($appearanceLogos['mobile_menu_logo'] ?? null) && auth()->check() && auth()->user()->isSuperAdmin())
                <img src="{{ Storage::url($appearanceLogos['mobile_menu_logo']) }}" class="block h-9 lg:hidden object-contain">
                <img src="{{ Storage::url($appearanceLogos['logo'] ?? $appearanceLogos['mobile_menu_logo']) }}" class="hidden lg:block h-9 object-contain">
            @elseif (($appearanceLogos['logo'] ?? null))
                <img src="{{ Storage::url($appearanceLogos['logo']) }}" class="h-9 object-contain">
            @else
                <svg class="w-8 h-8 text-indigo-600 dark:text-indigo-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z" />
                </svg>
                <span class="text-xl font-bold text-gray-800 dark:text-gray-100">AdminPanel</span>
            @endif
        </a>
        <button @click="sidebarOpen = false" class="p-1 rounded-md text-gray-400 dark:text-gray-500 hover:text-gray-600 dark:hover:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 lg:hidden">
            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    </div>

    <div class="flex flex-col flex-1 overflow-y-auto">
        <nav class="flex-1 px-4 py-4 space-y-4">
            @php
                $currentRoute = request()->route()?->getName();
                $sidebarMenu = app(\App\Services\Cache\CacheManager::class)->remember(
                    'menu',
                    'menu.dashboard-sidebar',
                    (int) \App\Models\CacheSetting::getValue('default_ttl', 300),
                    fn () => \App\Models\Menu::with('rootItems.children')->where('slug', 'dashboard-sidebar')->where('status', 'active')->first()
                );
                $groups = $sidebarMenu?->rootItems ?? collect();
            @endphp

            @forelse ($groups as $group)
                <div>
                    @if ($group->type === 'heading')
                        <h3 class="px-3 mb-1 text-[10px] font-bold uppercase tracking-wider text-gray-400 dark:text-gray-500">{{ $group->title }}</h3>
                    @else
                        @php
                            $gActive = $group->type === 'route' && $currentRoute === $group->url;
                            $gHref = $group->type === 'route' ? route($group->url) : $group->url;
                        @endphp
                        <a href="{{ $gHref }}" wire:navigate @click="sidebarOpen = false"
                           class="flex items-center gap-3 px-3 py-0.5 text-sm font-medium rounded-lg transition-colors duration-150 {{ $gActive ? 'bg-indigo-50 dark:bg-indigo-900/30 text-indigo-700 dark:text-indigo-300' : 'text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 hover:text-gray-900 dark:hover:text-gray-100' }}">
                            @if ($group->icon)
                                <svg class="w-5 h-5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="{{ $group->icon }}" />
                                </svg>
                            @endif
                            {{ $group->title }}
                        </a>
                    @endif

                    <div class="mt-1 space-y-1">
                        @foreach ($group->children as $item)
                            @if ($item->permission && !auth()->user()?->isSuperAdmin())
                                @continue
                            @endif
                            @php
                                $isActive = $item->type === 'route' && $currentRoute === $item->url;
                                $href = $item->type === 'route' ? route($item->url) : $item->url;
                            @endphp
                            <a href="{{ $href }}" wire:navigate @click="sidebarOpen = false"
                               class="flex items-center gap-3 px-3 py-2 text-sm rounded-lg transition-colors duration-150 {{ $isActive ? 'bg-indigo-50 dark:bg-indigo-900/30 text-indigo-700 dark:text-indigo-300' : 'text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 hover:text-gray-900 dark:hover:text-gray-100' }}">
                                @if ($item->icon)
                                    <svg class="w-5 h-5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item->icon }}" />
                                    </svg>
                                @endif
                                {{ $item->title }}
                            </a>
                        @endforeach
                    </div>
                </div>
            @empty
                <p class="text-xs text-gray-400 px-3">Sidebar menu not seeded. Run: php artisan db:seed --class=MenuSeeder</p>
            @endforelse
        </nav>
    </div>

    <div
        x-show="sidebarOpen"
        @click="sidebarOpen = false"
        class="fixed inset-0 z-[-1] bg-gray-900/50 dark:bg-gray-950/80 lg:hidden"
        style="display: none;"
    ></div>
</nav>
