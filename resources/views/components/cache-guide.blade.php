@props(['section' => 'dashboard'])

@php
$guides = [
    'dashboard' => [
        'title' => 'Cache Dashboard',
        'what' => 'A live overview of the whole caching system: total cache size, entry count, hit rate, expired entries, the active driver, and health checks. It also gives you one-click clear buttons for every cache group.',
        'how' => [
            'Read the hit rate — a high hit rate (80%+) means most requests are served straight from cache, which is the goal.',
            'Watch the health checks for warnings: large cache size, expired entries, or a low hit rate all point to something to act on.',
            'Use Quick Actions to clear a single group (e.g. Products) instead of everything when you change one part of the store.',
            'Check the charts to see whether cache size or the entry count is growing over time.',
        ],
        'speed' => [
            'A high hit rate is the #1 speed metric: cached responses skip the database and page-rendering work entirely.',
            'Clearing the right group (not everything) keeps the rest of the cache warm, so users do not pay the “cold cache” rebuild cost.',
            'Spotting a growing cache early prevents memory bloat that slows lookups over time.',
        ],
        'tip' => 'After deploying new code or changing settings, clear the cache once, then run Cache Warming so the first visitor is fast too.',
    ],
    'explorer' => [
        'title' => 'Cache Explorer',
        'what' => 'Lets you inspect individual cache entries — search by key, filter by category or status, sort by size or popularity, and view the raw value of any entry.',
        'how' => [
            'Search by key, e.g. product: or menu: to see that group’s entries.',
            'Sort by Largest to find bloated entries, or by Most Accessed to see what is actually being used.',
            'Click View on any row to read the stored value and expiry.',
            'Delete a single stale key (Copy the key first if you might need it).',
        ],
        'speed' => [
            'Large or orphaned keys waste memory and slow cache lookups; deleting them keeps the store lean.',
            'Expired entries linger in the registry — removing them keeps stats and cleanup accurate.',
            'Finding a key that is being hit very often tells you what is worth pre-warming.',
        ],
        'tip' => 'A good hygiene habit: after a big sale or import, sort by Largest and delete anything you no longer need.',
    ],
    'categories' => [
        'title' => 'Cache Categories',
        'what' => 'The cache is organised into groups (Products, Categories, Menus, SEO, PWA, etc.). This page clears or refreshes one group at a time instead of flushing everything.',
        'how' => [
            'Clear a group when its data changed — e.g. clear Product Cache after editing product prices.',
            'Use Refresh when you want the group emptied and immediately rebuilt.',
            'Leave the Application Cache (full flush) for the rare case you need to start completely fresh.',
        ],
        'speed' => [
            'Targeted clearing keeps 99% of the cache warm while updating only what changed — much faster than a full flush.',
            'Refresh rebuilds hot data in the background so the next visitor still gets a cached response.',
        ],
        'tip' => 'Pair this with Smart Rules so category/menu/product changes invalidate automatically and you rarely need to do it manually.',
    ],
    'drivers' => [
        'title' => 'Cache Drivers',
        'what' => 'Shows every configured cache driver (database, redis, file, array), whether it is connected, its latency, memory usage and version, and lets you switch the active driver.',
        'how' => [
            'Review the Connected/Unavailable status and latency for each driver.',
            'To go faster, switch the active driver to redis (in-memory) — the single biggest speed lever.',
            'Switching flushes the current cache, so re-warm afterwards.',
        ],
        'speed' => [
            'Redis lives in memory: reads are microseconds. Database/file drivers hit disk or SQL and are orders of magnitude slower.',
            'A healthy, low-latency driver directly reduces response time on every cached request.',
        ],
        'tip' => 'In production prefer redis (or another in-memory store). Keep the database driver for local development.',
    ],
    'schedule' => [
        'title' => 'Scheduled Cache Management',
        'what' => 'Sets up automatic maintenance: a schedule that clears expired entries and refreshes key caches on a timer (hourly, daily, weekly, or a custom cron).',
        'how' => [
            'Enable Automatic Cleanup and pick a frequency.',
            'Tick the actions you want — Clear Expired Entries is the core one.',
            'Use Run Now to execute the cleanup immediately without waiting for the schedule.',
        ],
        'speed' => [
            'Expired entries are removed automatically, so the cache never fills with dead data that slows lookups.',
            'Scheduled refreshes rebuild reports/settings during off-peak hours, keeping day-time responses fast.',
        ],
        'tip' => 'A daily clear-expired is a sensible default. Add weekly rebuilds for anything that changes slowly, like reports or SEO.',
    ],
    'rules' => [
        'title' => 'Smart Cache Rules',
        'what' => 'Automation that invalidates caches the moment data changes. Create a rule that maps an event (e.g. product.updated) to the cache groups it should clear.',
        'how' => [
            'Create a rule: give it the event name and tick which caches to invalidate.',
            'Example: product.updated → clear Product and Search caches.',
            'Toggle rules on/off without deleting them.',
        ],
        'speed' => [
            'Caches are never stale and never cleared too early — the invalidation happens exactly when data changes.',
            'Removes the need for manual clears, so you stop flushing everything “just in case”.',
        ],
        'tip' => 'The app already fires product, category, menu, brand and SEO events — wire a rule to each one you cache.',
    ],
    'logs' => [
        'title' => 'Cache Logs',
        'what' => 'A history of every cache operation: who cleared what, when, how long it took, and how many entries were removed. Includes filtering and CSV export.',
        'how' => [
            'Filter by action (clear, warm, restore) and status (success/error).',
            'Check Duration to find slow operations.',
            'Export CSV for a permanent audit trail.',
            'Clear Logs to wipe old history when it gets large.',
        ],
        'speed' => [
            'Frequent or slow clears are usually the cause of “why is my site slow after changes” — the logs make them visible.',
            'Seeing a clear happen constantly (e.g. every request) reveals a bug worth fixing.',
        ],
        'tip' => 'If you see an error status, that operation did not complete — check the linked category right away.',
    ],
    'settings' => [
        'title' => 'Cache Settings',
        'what' => 'The global configuration: default TTL (how long entries live), cache prefix, max cache size, the active driver, compression, statistics, alert thresholds, and the API token.',
        'how' => [
            'Set Default TTL — shorter = fresher data but fewer hits; longer = more hits but potentially stale data.',
            'Set a Max Cache Size so the cache cannot grow without bound.',
            'Enable cache warming, statistics and logging as desired.',
            'Regenerate the API token if it may have leaked.',
        ],
        'speed' => [
            'A well-tuned TTL balances freshness against hit rate — the sweet spot keeps most reads cached.',
            'A size cap prevents runaway memory on the server.',
            'Thresholds (size / hit-rate drop) feed the Notifications page so problems get caught early.',
        ],
        'tip' => 'Start with a 5-minute TTL for product data and tune from there based on the hit-rate charts.',
    ],
    'servers' => [
        'title' => 'Cache Servers',
        'what' => 'Lets you register additional servers and coordinate cache operations across a multi-server deployment, or see which host is the current one.',
        'how' => [
            'Register each server with its hostname and (for remote servers) base URL + API token.',
            'The Current server is the machine you are on — its Clear button acts on the local cache.',
            'Clear on a remote server flushes that host’s cache too.',
        ],
        'speed' => [
            'In a load-balanced setup, a cache clear on only one server means other servers keep serving stale data — coordinating clears keeps all servers consistent and fast.',
        ],
        'tip' => 'Remote clearing needs the other server to expose its own /api/cache endpoints with a token.',
    ],
    'performance' => [
        'title' => 'Cache Performance',
        'what' => 'A diagnostic view: driver latency, memory usage, disk cache size, average entry lifetime, hit-rate history, and lists of the largest, most-accessed, and least-used cache keys.',
        'how' => [
            'Watch latency and hit-rate charts over time to see trends, not one-off spikes.',
            'Check Largest Cache Keys — these cost the most memory.',
            'Check Least Used — candidates for manual deletion or a shorter TTL.',
        ],
        'speed' => [
            'Finding and removing oversized keys frees memory and speeds lookups.',
            'A falling hit rate tells you TTLs are too short or data churn is high — a clear signal to adjust settings.',
            'High driver latency (redis vs database) is visible here and justifies a driver switch.',
        ],
        'tip' => 'Compare hit rate before and after TTL changes — it is the clearest measure of whether the cache is working.',
    ],
    'notifications' => [
        'title' => 'Cache Notifications',
        'what' => 'Alerts raised automatically when something is off: cache size over the threshold, a sudden drop in hit rate, or a driver error. This page lists and manages them.',
        'how' => [
            'Review new alerts and mark them read once handled.',
            'Mark All Read to clear the queue after a maintenance pass.',
            'Thresholds are configured on the Settings page (size threshold, hit-rate drop).',
        ],
        'speed' => [
            'Proactive alerts catch a degrading cache (e.g. hit rate dropping) before users feel the slowdown.',
            'A “cache too large” alert is an early warning to run cleanup or raise the size cap deliberately.',
        ],
        'tip' => 'If you get the same alert repeatedly, the underlying cause (a leaky key or too-short TTL) needs fixing — not just dismissal.',
    ],
    'warming' => [
        'title' => 'Cache Warming',
        'what' => 'Pre-builds important caches (homepage widgets, categories, products, menus, sitemap) so they are already warm when users arrive — especially useful right after a full clear.',
        'how' => [
            'Tick the targets you want kept warm.',
            'Run Warm All after a full cache clear or after deploying new code.',
            'Use single-target buttons (e.g. Products) to warm just one group.',
        ],
        'speed' => [
            'Without warming, the first request after a clear pays the full rebuild cost and is slow. Warming pays that cost up-front, in the background.',
            'Consistent, fast first-load times improve both UX and SEO.',
        ],
        'tip' => 'Trigger warming automatically after a clear via the schedule (refresh actions) or a hook — never let the first visitor be the one who rebuilds the cache.',
    ],
];

$g = $guides[$section] ?? $guides['dashboard'];
@endphp

<div x-data="{ open: true }" class="bg-white dark:bg-gray-900 rounded-xl border border-indigo-200 dark:border-indigo-900/40 overflow-hidden">
    <button type="button" @click="open = !open"
            class="w-full flex items-center justify-between gap-3 px-5 py-3 text-left bg-indigo-50 dark:bg-indigo-900/20 hover:bg-indigo-100 dark:hover:bg-indigo-900/30 transition">
        <span class="flex items-center gap-2 text-sm font-semibold text-indigo-700 dark:text-indigo-300">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
            </svg>
            {{ $g['title'] }} — how to use &amp; what it does for speed
        </span>
        <span class="text-indigo-500 dark:text-indigo-400" x-show="open">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7"/></svg>
        </span>
        <span class="text-indigo-500 dark:text-indigo-400" x-show="!open">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
        </span>
    </button>

    <div x-show="open" class="px-5 py-4 space-y-4">
        <div>
            <h4 class="text-xs font-bold uppercase tracking-wider text-gray-400 dark:text-gray-500 mb-1">What this page does</h4>
            <p class="text-sm text-gray-700 dark:text-gray-300 leading-relaxed">{{ $g['what'] }}</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <h4 class="text-xs font-bold uppercase tracking-wider text-gray-400 dark:text-gray-500 mb-2">How to use it</h4>
                <ol class="space-y-1.5 text-sm text-gray-700 dark:text-gray-300">
                    @foreach ($g['how'] as $i => $step)
                        <li class="flex gap-2">
                            <span class="shrink-0 mt-0.5 inline-flex items-center justify-center w-5 h-5 rounded-full bg-indigo-100 dark:bg-indigo-900/40 text-indigo-700 dark:text-indigo-300 text-xs font-semibold">{{ $i + 1 }}</span>
                            <span>{{ $step }}</span>
                        </li>
                    @endforeach
                </ol>
            </div>
            <div>
                <h4 class="text-xs font-bold uppercase tracking-wider text-gray-400 dark:text-gray-500 mb-2">What it does for speed</h4>
                <ul class="space-y-1.5 text-sm text-gray-700 dark:text-gray-300">
                    @foreach ($g['speed'] as $benefit)
                        <li class="flex gap-2">
                            <svg class="w-4 h-4 shrink-0 mt-0.5 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                            <span>{{ $benefit }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>

        @if (isset($g['tip']))
            <div class="rounded-lg bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-200 dark:border-emerald-800 px-4 py-3 text-sm text-emerald-800 dark:text-emerald-300">
                <span class="font-semibold">Pro tip: </span>{{ $g['tip'] }}
            </div>
        @endif
    </div>
</div>
