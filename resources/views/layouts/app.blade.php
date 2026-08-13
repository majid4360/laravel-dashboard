<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <script>
        if (localStorage.getItem('theme') === 'dark') {
            document.documentElement.classList.add('dark');
        }
    </script>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @php
        $seoSettings = \App\Models\SeoSetting::allSettings();
        $seoService = app(\App\Services\Seo\SeoService::class);
        $seoTitle = $seoSettings['homepage_title'] ?? '{site_name}';
        $seoDescription = $seoSettings['homepage_description'] ?? '';
        $seoCanonical = $seoSettings['homepage_canonical'] ?? url()->current();
        $seoRobots = ['index', 'follow'];
        $seoOgTitle = $seoTitle;
        $seoOgDesc = $seoDescription;
        $seoOgImage = $seoSettings['homepage_og_image'] ?? '';
        $seoTwitterCard = 'summary_large_image';
        $seoOgTitle = $seoService->renderTemplate($seoOgTitle);
        $seoTwitterImage = $seoSettings['homepage_twitter_image'] ?? '';
        $seoSchemas = [];
        $activeSeo = null;
        $activeModel = null;

        // Resolve the current content model from the route so per-page SEO applies.
        $route = request()->route();
        $routeName = $route?->getName();
        $routeParams = $route?->parameters() ?? [];
        if ($routeName === 'shop.product' && isset($routeParams['slug'])) {
            $activeModel = \App\Models\Product::with('meta', 'brand')->where('slug', $routeParams['slug'])->first();
        } elseif ($routeName === 'blog.show' && isset($routeParams['slug'])) {
            $activeModel = \App\Models\Post::where('slug', $routeParams['slug'])->first();
        }

        if ($activeModel) {
            $activeSeo = $activeModel->seoMeta()->first();
        }

        if ($activeSeo) {
            $seoTitle = $activeSeo->title ?: $seoTitle;
            $seoDescription = $activeSeo->description ?: $seoDescription;
            $seoCanonical = $activeSeo->canonical_url ?: $seoCanonical;
            $seoRobots = [$activeSeo->robots['index'] ?? true ? 'index' : 'noindex', $activeSeo->robots['follow'] ?? true ? 'follow' : 'nofollow'];
            $seoOgTitle = $activeSeo->og_title ?: $seoTitle;
            $seoOgDesc = $activeSeo->og_description ?: $seoDescription;
            $seoOgImage = $activeSeo->og_image ?: $seoOgImage;
            $seoTwitterCard = $activeSeo->twitter_card ?: $seoTwitterCard;
            $seoTwitterImage = $activeSeo->twitter_image ?: $seoTwitterImage;

            // Build real schemas from the selected schema types
            $schemaTypes = $activeSeo->schema_types ?: [];
            if ($schemaTypes) {
                $schemaBase = [
                    'url' => $seoCanonical ?: url()->current(),
                    'title' => $seoOgTitle,
                    'description' => $seoDescription,
                ];
                if ($activeModel instanceof \App\Models\Product) {
                    $schemaBase['name'] = $activeModel->name;
                    $schemaBase['image'] = $activeModel->main_image ? \Illuminate\Support\Facades\Storage::url($activeModel->main_image) : null;
                    $schemaBase['price'] = $activeModel->meta?->sale_price ?? $activeModel->meta?->regular_price ?? null;
                    $schemaBase['sku'] = $activeModel->sku;
                    $schemaBase['brand'] = $activeModel->brand?->name;
                    $schemaBase['rating'] = $activeModel->reviews()->where('status', 'approved')->avg('rating');
                    $schemaBase['reviewCount'] = $activeModel->reviews()->where('status', 'approved')->count();
                    $schemaBase['inStock'] = ($activeModel->meta?->stock_status ?? 'instock') !== 'outofstock';
                    $schemaBase['datePublished'] = $activeModel->created_at?->toIso8601String();
                } elseif ($activeModel instanceof \App\Models\Post) {
                    $schemaBase['author'] = $activeModel->user?->name;
                    $schemaBase['datePublished'] = $activeModel->published_at?->toIso8601String();
                    $schemaBase['dateModified'] = $activeModel->updated_at?->toIso8601String();
                }
                foreach ($schemaTypes as $schemaType) {
                    $built = $seoService->buildSchema($schemaType, $schemaBase);
                    if ($built) {
                        $seoSchemas[] = $built;
                    }
                }
            }

            // Manual JSON-LD override takes precedence
            if ($activeSeo->schema) {
                $seoSchemas[] = $activeSeo->schema;
            }
        }

        if (empty($seoSchemas)) {
            $seoSchemas[] = $seoService->buildSchema('Organization');
            $seoSchemas[] = $seoService->buildSchema('WebSite');
        }
    @endphp
    <title>{{ $seoService->renderTemplate($seoTitle) }}</title>
    <meta name="description" content="{{ $seoDescription }}">
    <meta name="robots" content="{{ implode(', ', $seoRobots) }}">
    @if ($seoCanonical) <link rel="canonical" href="{{ $seoCanonical }}"> @endif
    <meta property="og:title" content="{{ $seoOgTitle }}">
    <meta property="og:description" content="{{ $seoOgDesc }}">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url()->current() }}">
    @if ($seoOgImage) <meta property="og:image" content="{{ $seoOgImage }}"> @endif
    <meta name="twitter:card" content="{{ $seoTwitterCard }}">
    <meta name="twitter:title" content="{{ $seoOgTitle }}">
    <meta name="twitter:description" content="{{ $seoOgDesc }}">
    @if ($seoTwitterImage) <meta name="twitter:image" content="{{ $seoTwitterImage }}"> @endif
    @foreach ($seoSchemas as $schema)
        @if ($schema)
            <script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_SLASHES) !!}</script>
        @endif
    @endforeach
    {!! $seoSettings['header_scripts'] ?? '' !!}
    @php
        $appearance = \App\Models\AppearanceSetting::allSettings();
        $favicon = $appearance['favicon'] ?? null;
        $faviconRetina = $appearance['favicon_retina'] ?? null;
        $primaryColor = $appearance['primary_color'] ?? '#4f46e5';
        $bgColor = $appearance['background_color'] ?? '#f9fafb';
        $linkColor = $appearance['link_color'] ?? '#4f46e5';
    @endphp
    @if ($favicon)
        <link rel="icon" href="{{ Storage::url($favicon) }}" sizes="32x32">
    @endif
    @if ($faviconRetina)
        <link rel="icon" href="{{ Storage::url($faviconRetina) }}" sizes="64x64">
    @endif
    <style>
        :root { --color-primary: {{ $primaryColor }}; --color-link: {{ $linkColor }}; --color-bg: {{ $bgColor }}; }
        body { background-color: var(--color-bg); }
        a { color: var(--color-link); }
    </style>
    <link rel="manifest" href="/manifest.webmanifest">
    <meta name="theme-color" content="#4f46e5">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/main.min.css">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="font-sans antialiased bg-gray-50 text-gray-900 dark:bg-gray-950 dark:text-gray-100">
    <div x-data="{ sidebarOpen: false, dark: document.documentElement.classList.contains('dark') }" x-init="$watch('dark', val => { document.documentElement.classList.toggle('dark', val); localStorage.setItem('theme', val ? 'dark' : 'light'); })" class="min-h-screen flex">
        <livewire:admin.sidebar />

        <div
            x-show="sidebarOpen"
            @click="sidebarOpen = false"
            x-transition:enter="transition-opacity duration-300"
            x-transition:leave="transition-opacity duration-300"
            class="fixed inset-0 z-40 bg-gray-900/50 dark:bg-gray-950/80 lg:hidden backdrop-blur-sm"
            style="display: none;"
        ></div>

        <div class="flex-1 flex flex-col min-w-0">
            @php
                $notifImage = $appearance['notif_bar_image'] ?? null;
                $notifLink = $appearance['notif_bar_link'] ?? null;
                $notifSticky = ($appearance['notif_bar_sticky'] ?? '0') === '1';
                $notifFirstOnly = ($appearance['notif_bar_first_page_only'] ?? '0') === '1';
                $notifDesktopOnly = ($appearance['notif_bar_desktop_only'] ?? '0') === '1';
                $logo = $appearance['logo'] ?? null;
            @endphp
            @if ($notifImage && (!$notifFirstOnly || request()->is('/')))
                <div class="{{ $notifSticky ? 'sticky top-0' : '' }} {{ $notifDesktopOnly ? 'hidden lg:block' : '' }} z-20 bg-white dark:bg-gray-900 border-b border-gray-200 dark:border-gray-800">
                    <a href="{{ $notifLink ?: '#' }}" target="_blank" class="block w-full">
                        <img src="{{ Storage::url($notifImage) }}" alt="Notification" class="w-full object-cover" style="max-height:60px;">
                    </a>
                </div>
            @endif
            <header class="sticky top-0 z-30 bg-white dark:bg-gray-900 border-b border-gray-200 dark:border-gray-800 shadow-sm">
                <div class="flex items-center justify-between h-16 px-4 sm:px-6">
                    <div class="flex items-center gap-3">
                        <button @click="sidebarOpen = !sidebarOpen" class="p-2 rounded-md text-gray-500 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 hover:text-gray-700 dark:hover:text-gray-200 lg:hidden">
                            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                            </svg>
                        </button>
                        <form method="GET" action="{{ route('search') }}" class="relative hidden sm:block">
                            <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400 dark:text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                            <input type="text" name="q" placeholder="Search…" class="w-64 pl-9 pr-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-gray-50 dark:bg-gray-800 focus:bg-white dark:focus:bg-gray-800 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 dark:text-gray-200 dark:placeholder-gray-400">
                        </form>
                    </div>

                    <div class="flex items-center gap-3">
                        <button @click="dark = !dark" class="p-2 text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-800 rounded-lg transition-colors" title="Toggle theme">
                            <svg x-show="!dark" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z" />
                            </svg>
                            <svg x-show="dark" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" style="display: none;">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
                            </svg>
                        </button>

                        <livewire:admin.notification-bell />

                        <div x-data="{ open: false }" class="relative">
                            @auth
                            <button @click="open = !open" class="flex items-center gap-2 p-1.5 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-800 transition-colors">
                                <div class="w-8 h-8 bg-indigo-600 rounded-full flex items-center justify-center text-sm font-medium text-white">
                                    {{ substr(auth()->user()->name, 0, 2) }}
                                </div>
                                <span class="hidden md:block text-sm font-medium text-gray-700 dark:text-gray-300">{{ auth()->user()->name }}</span>
                                <svg class="hidden md:block w-4 h-4 text-gray-400 dark:text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                </svg>
                            </button>
                            @else
                            <a href="{{ route('login') }}" class="px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-lg hover:bg-indigo-700 transition-colors">Sign In</a>
                            @endauth

                            @auth
                            <div
                                x-show="open"
                                @click.away="open = false"
                                x-transition:enter="transition ease-out duration-200"
                                x-transition:enter-start="opacity-0 scale-95"
                                x-transition:enter-end="opacity-100 scale-100"
                                x-transition:leave="transition ease-in duration-150"
                                x-transition:leave-start="opacity-100 scale-100"
                                x-transition:leave-end="opacity-0 scale-95"
                                class="absolute right-0 mt-2 w-48 bg-white dark:bg-gray-800 rounded-xl shadow-lg dark:shadow-2xl border border-gray-200 dark:border-gray-700 py-1 z-50"
                                style="display: none;"
                            >
                                <a href="{{ route('profile') }}" wire:navigate class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700">Profile</a>
                                <hr class="my-1 border-gray-200 dark:border-gray-700">
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="block w-full text-left px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700">Log Out</button>
                                </form>
                            </div>
                            @endauth
                        </div>
                    </div>
                </div>
            </header>

            <main class="flex-1 p-4 sm:p-6 lg:p-8">
                {{ $slot }}
            </main>

            <footer class="bg-white dark:bg-gray-900 border-t border-gray-200 dark:border-gray-800 px-6 py-4">
                <p class="text-sm text-gray-500 dark:text-gray-400 text-center">&copy; {{ date('Y') }} {{ config('app.name') }}. All rights reserved.</p>
            </footer>
        </div>
    </div>

    <livewire:popup-display />
    <livewire:float-block-display />
    <livewire:story-display />
    <livewire:faq-display />
    <livewire:pwa-install-prompt />

    <div
        x-data="{ toasts: [], show(e) { const id = Math.random(); this.toasts.push({ id, message: e.detail.message, type: e.detail.type ?? 'success' }); setTimeout(() => this.toasts = this.toasts.filter(t => t.id !== id), 4200); } }"
        class="fixed bottom-4 right-4 z-[100] space-y-2 w-80 max-w-[90vw]"
        @toast.window="show($event)"
    >
        <template x-for="t in toasts" :key="t.id">
            <div x-transition.opacity
                 :class="t.type === 'error' ? 'bg-red-600' : t.type === 'warning' ? 'bg-amber-600' : 'bg-emerald-600'"
                 class="rounded-lg shadow-lg px-4 py-3 text-white text-sm font-medium">
                <span x-text="t.message"></span>
            </div>
        </template>
    </div>

    @livewireScripts
    @stack('scripts')
    {!! \App\Models\SeoSetting::get('body_scripts', '') !!}
    @php if (\App\Models\PwaSetting::get('enabled', '1') === '1') { @endphp
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (navigator.serviceWorker) {
                navigator.serviceWorker.register('/sw.js').catch(() => {});
            }
            fetch('/pwa/usage', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                body: JSON.stringify({ event: 'visit', path: window.location.pathname }),
            }).catch(() => {});
        });
    </script>
    @php } @endphp
    {!! \App\Models\SeoSetting::get('footer_scripts', '') !!}
</body>
</html>
