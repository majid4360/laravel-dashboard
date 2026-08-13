<?php

use App\Http\Controllers\EditorImageController;
use Illuminate\Support\Facades\Route;

// ── Public ─────────────────────────────────────────────────────────────────
Route::view('/', 'welcome');
Route::get('blog', [\App\Http\Controllers\BlogController::class, 'index'])->name('blog.index');
Route::get('blog/{slug}', [\App\Http\Controllers\BlogController::class, 'show'])->name('blog.show');
Route::view('submit-ticket', 'ticket-form-public')->name('ticket.form');
Route::get('sw.js', fn () => response(view('sw'))->header('Content-Type', 'application/javascript'));

// ── Storefront (guest browsing + checkout) ─────────────────────────────────
Route::middleware('torob.capture')->group(function () {
    Route::view('shop', 'shop')->name('shop');
    Route::view('shop/{slug}', 'product-details')->name('shop.product');
    Route::view('checkout', 'checkout')->middleware('phone.verified')->name('checkout');
    Route::view('checkout/thank-you/{order}', 'order-confirmation')->name('checkout.thank-you');
});
Route::view('account/orders', 'account-orders')->name('account.orders');
Route::view('account/orders/{order}', 'account-order-detail')->name('account.order');

// ── Payment callbacks (must be public — banks POST here) ───────────────────
Route::post('payment/callback/{slug}', function (string $slug, \Illuminate\Http\Request $request) {
    $gateway = app(\App\Services\Payments\Gateways\GatewayRegistry::class)->resolve($slug);
    $callback = $gateway->verifyCallback($request->all());
    $payment = \App\Models\Payment::where('authority', $callback['authority'] ?? '')->first();
    if (!$payment) abort(404, 'Payment not found');
    $order = $payment->order;
    if ($payment->status === \App\Models\Payment::STATUS_PAID) {
        return redirect()->route('checkout.thank-you', ['order' => $order->order_number]);
    }
    $method = \App\Models\PaymentMethod::where('slug', $slug)->first();
    $gw = $method?->gateway ?? \App\Models\PaymentGateway::where('slug', $slug)->first();
    $settings = array_merge($gw?->api_keys ?? [], ['toman_to_rial' => $gw?->toman_to_rial, 'test_mode' => $gw?->test_mode]);
    $result = $gw->verifyTransaction($callback, $settings);
    $payment->update(['callback_json' => $request->all(), 'verification_json' => $result['raw'] ?? null, 'status' => $result['status'] === 'success' ? \App\Models\Payment::STATUS_PAID : \App\Models\Payment::STATUS_FAILED]);
    $result['status'] === 'success'
        ? app(\App\Services\Payments\PaymentService::class)->confirm($order, $result['raw'] ?? [], null, $callback['authority'] ?? null, $slug)
        : app(\App\Services\Payments\PaymentService::class)->fail($order, $result['raw'] ?? [], null, $slug);
    return redirect()->route($result['status'] === 'success' ? 'checkout.thank-you' : 'payment.failure', ['order' => $order->order_number]);
})->name('payment.callback');

Route::get('payment/simulate/{authority}', function (string $authority) {
    $payment = \App\Models\Payment::where('authority', $authority)->firstOrFail();
    $order = $payment->order;
    $gw = app(\App\Services\Payments\Gateways\GatewayRegistry::class)->resolve($payment->gateway);
    $cd = ['authority' => $authority, 'ResCode' => 0, 'OrderTotal' => (string) $order->total];
    $cb = $gw->verifyCallback($cd);
    $result = $gw->verifyTransaction($cb, ['test_mode' => true, 'toman_to_rial' => false]);
    $payment->update(['callback_json' => $cd, 'verification_json' => $result['raw'] ?? null, 'status' => \App\Models\Payment::STATUS_PAID, 'paid_at' => now()]);
    app(\App\Services\Payments\PaymentService::class)->confirm($order, $result['raw'] ?? [], null, $authority, $payment->gateway);
    return redirect()->route('checkout.thank-you', ['order' => $order->order_number]);
})->name('payment.simulate');

Route::view('payment/failure/{order}', 'payment-failure')->name('payment.failure');
Route::view('profile', 'profile')->middleware(['auth'])->name('profile');

// ── Public APIs ────────────────────────────────────────────────────────────
Route::post('push/subscribe', function (\Illuminate\Http\Request $request) {
    $request->validate(['endpoint' => 'required|url', 'p256dh' => 'nullable|string', 'auth_secret' => 'nullable|string']);
    $s = app(\App\Services\Push\PushService::class)->subscribe(array_merge($request->only(['endpoint', 'p256dh', 'auth_secret', 'device_name', 'browser', 'os', 'device_type', 'country', 'language']), ['device_type' => $request->input('device_type', 'unknown')]), auth()->id());
    return response()->json(['ok' => true, 'token' => $s->token]);
})->middleware('throttle:10,1');

Route::post('push/unsubscribe', function (\Illuminate\Http\Request $request) {
    $request->validate(['endpoint' => 'required|url']);
    app(\App\Services\Push\PushService::class)->unsubscribe($request->input('endpoint'));
    return response()->json(['ok' => true]);
})->middleware('throttle:10,1');

Route::post('push/preferences', function (\Illuminate\Http\Request $request) {
    $request->validate(['token' => 'required|string']);
    $sub = \App\Models\PushSubscriber::where('token', $request->input('token'))->first();
    if (!$sub) return response()->json(['ok' => false, 'error' => 'Invalid token'], 404);
    $prefs = [];
    foreach (\App\Models\PushPreference::KEYS as $k => $_) $prefs[$k] = (bool) $request->input($k, true);
    app(\App\Services\Push\PushService::class)->updatePreferences($sub, $prefs);
    return response()->json(['ok' => true]);
})->middleware('throttle:20,1');

Route::post('push/events', function (\Illuminate\Http\Request $request) {
    $request->validate(['notification_id' => 'required|integer', 'token' => 'required|string', 'event' => 'required|in:delivered,opened,clicked,dismissed']);
    $sub = \App\Models\PushSubscriber::where('token', $request->input('token'))->first();
    if ($sub) app(\App\Services\Push\PushService::class)->recordEvent((int) $request->input('notification_id'), $sub->id, $request->input('event'));
    return response()->json(['ok' => true]);
})->middleware('throttle:60,1');

Route::get('sitemap.xml', function () {
    $entries = app(\App\Services\Seo\SeoService::class)->sitemapEntries();
    $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n<urlset xmlns='http://www.sitemaps.org/schemas/sitemap/0.9'>\n";
    foreach ($entries as $e) { $xml .= "<url>\n  <loc>" . e($e['loc']) . "</loc>\n" . ($e['lastmod'] ? "  <lastmod>{$e['lastmod']}</lastmod>\n" : '') . "  <changefreq>{$e['changefreq']}</changefreq>\n  <priority>{$e['priority']}</priority>\n</url>\n"; }
    return response($xml . '</urlset>')->header('Content-Type', 'application/xml');
});
Route::get('robots.txt', fn () => response(app(\App\Services\Seo\SeoService::class)->robotsTxt())->header('Content-Type', 'text/plain'));
Route::get('manifest.webmanifest', fn () => response()->json(app(\App\Services\Pwa\PwaService::class)->manifest(), 200, ['Content-Type' => 'application/manifest+json']));
Route::get('pwa-config.json', fn () => response()->json(app(\App\Services\Pwa\PwaService::class)->serviceWorkerConfig(), 200, ['Content-Type' => 'application/json']));

Route::post('pwa/install', fn (\Illuminate\Http\Request $request) => response()->json(['ok' => true, 'token' => app(\App\Services\Pwa\PwaService::class)->trackInstallation($request->only(['device_name', 'browser', 'os', 'device_type', 'country', 'language', 'screen_resolution', 'app_version', 'install_source']), auth()->id())->token]))->middleware('throttle:10,1');
Route::post('pwa/usage', fn (\Illuminate\Http\Request $request) => response()->json(['ok' => true]))->middleware('throttle:120,1');
Route::post('pwa/sync', function (\Illuminate\Http\Request $request) {
    $request->validate(['actions' => 'required|array']);
    $ok = $failed = 0;
    foreach ($request->input('actions') as $action) { try { \App\Services\Pwa\PwaSyncService::handle($action); $ok++; } catch (\Throwable $e) { $failed++; } }
    app(\App\Services\Pwa\PwaService::class)->recordUsage(['event' => $failed ? 'sync_failed' : 'sync_success', 'data' => ['ok' => $ok, 'failed' => $failed]]);
    return response()->json(['ok' => $ok, 'failed' => $failed]);
})->middleware('throttle:30,1');

Route::prefix('api/cache')->middleware(['cache.api', 'throttle:60,1'])->group(function () {
    Route::get('stats', fn () => response()->json(app(\App\Services\Cache\CacheManager::class)->stats()));
    Route::get('drivers', function () {
        $dm = app(\App\Services\Cache\CacheDriverManager::class);
        return response()->json(['active' => $dm->active(), 'drivers' => collect($dm->configured())->map(fn ($s) => $dm->inspect($s))->values()]);
    });
    Route::get('entries', fn (\Illuminate\Http\Request $request) => response()->json(app(\App\Services\Cache\CacheManager::class)->exploreEntries($request->only(['category', 'q', 'status', 'sort']), (int) $request->input('per_page', 25))));
    Route::get('logs', fn (\Illuminate\Http\Request $request) => response()->json(\App\Models\CacheLog::with('user')->when($request->input('action'), fn ($q, $a) => $q->where('action', $a))->latest()->limit((int) $request->input('limit', 50))->get()));
    Route::post('clear', fn (\Illuminate\Http\Request $request) => response()->json(['ok' => true, 'result' => app(\App\Services\Cache\CacheManager::class)->clear($request->input('category', 'app'))]));
    Route::post('clear-all', fn () => response()->json(['ok' => true, 'result' => app(\App\Services\Cache\CacheManager::class)->clearAll()]));
    Route::post('refresh', fn (\Illuminate\Http\Request $request) => response()->json(['ok' => true, 'result' => app(\App\Services\Cache\CacheManager::class)->refresh($request->input('category'))]));
    Route::post('warm', fn (\Illuminate\Http\Request $request) => response()->json(app(\App\Services\Cache\CacheManager::class)->warm($request->input('category'))));
});

// ════════════════════════════════════════════════════════════════════════════
//  ADMIN — /manager/*
// ════════════════════════════════════════════════════════════════════════════
Route::prefix('manager')->middleware(['auth', 'verified', 'role.access'])->group(function () {

    // ── Dashboard ───────────────────────────────────────────────────────────
    Route::view('dashboard', 'dashboard')->name('dashboard');
    Route::view('search', 'search')->name('search');

    // ── Uploads ─────────────────────────────────────────────────────────────
    Route::post('upload-editor-image', [EditorImageController::class, 'upload'])
        ->withoutMiddleware(['role.access'])->middleware(['auth', 'verified'])->name('editor.image-upload');
    Route::view('images', 'images-upload')->name('images');

    // ── Users & Roles ───────────────────────────────────────────────────────
    Route::view('users', 'users')->name('users');
    Route::view('roles', 'roles')->name('roles');
    Route::view('activity-log', 'activity-log')->name('activity-log');

    // ── Catalog ─────────────────────────────────────────────────────────────
    Route::view('products', 'products')->name('products');
    Route::view('products/create', 'product-create')->name('products.create');
    Route::view('products/{id}/edit', 'product-edit')->name('products.edit');
    Route::view('brands', 'brands')->name('brands');
    Route::view('brands/create', 'brand-create')->name('brands.create');
    Route::view('brands/{id}/edit', 'brand-edit')->name('brands.edit');
    Route::view('categories', 'categories')->name('categories');
    Route::view('categories/create', 'category-create')->name('categories.create');
    Route::view('categories/{id}/edit', 'category-edit')->name('categories.edit');
    Route::view('attributes', 'attributes')->name('attributes');
    Route::view('size-guides', 'size-guides')->name('size-guides');
    Route::view('faqs', 'faqs')->name('faqs');
    Route::view('images', 'images-upload')->name('images');

    // ── Store ───────────────────────────────────────────────────────────────
    Route::view('store', 'store-dashboard')->name('store.dashboard');
    Route::view('store/orders', 'store-orders')->name('store.orders');
    Route::view('store/orders/detail/{order}', 'store-orders-detail')->name('store.orders.detail');
    Route::view('store/inventory', 'store-inventory')->name('store.inventory');
    Route::view('store/coupons', 'store-coupons')->name('store.coupons');
    Route::view('store/shipping', 'store-shipping')->name('store.shipping');
    Route::view('store/payments', 'store-payments')->name('store.payments');
    Route::view('store/payments/gateways', 'gateway-settings')->name('store.payments.gateways');
    Route::view('store/payments/transactions', 'transactions')->name('store.payments.transactions');
    Route::view('store/taxes', 'store-taxes')->name('store.taxes');
    Route::view('store/settings', 'store-settings')->name('store.settings');
    Route::view('store/customers', 'store-customers')->name('store.customers');
    Route::view('store/returns', 'store-returns')->name('store.returns');
    Route::view('store/reviews', 'store-reviews')->name('store.reviews');
    Route::view('store/reviews/criteria', 'review-criteria')->name('store.reviews.criteria');
    Route::view('torob', 'torob-settings')->name('torob.settings');

    // ── Reports ─────────────────────────────────────────────────────────────
    Route::view('reports', 'reports')->name('reports');
    Route::get('reports/export', function (\Illuminate\Http\Request $request) {
        $svc = app(\App\Services\Reports\ReportsService::class);
        $period = $svc->period($request->input('period', 'this_month'), $request->input('from'), $request->input('to'));
        $rows = $svc->exportRows($period, $request->input('status', ''));
        $esc = fn ($v) => '"' . str_replace('"', '""', (string) $v) . '"';
        $csv = implode("\n", array_map(fn ($r) => implode(',', array_map($esc, $r)), $rows));
        return response($csv)->header('Content-Type', 'text/csv')
            ->header('Content-Disposition', 'attachment; filename="reports-' . strtolower(str_replace(' ', '-', $period['label'])) . '.csv"');
    })->name('reports.export');

    // ── Content ─────────────────────────────────────────────────────────────
    Route::view('tasks', 'tasks')->name('tasks');
    Route::view('sliders', 'sliders')->name('sliders');
    Route::view('popups', 'popups')->name('popups');
    Route::view('float-blocks', 'float-blocks')->name('float-blocks');
    Route::view('stories', 'stories')->name('stories');
    Route::view('tickets', 'tickets')->name('tickets');
    Route::view('appearance', 'appearance')->name('appearance');
    Route::view('settings', 'settings')->name('settings');
    Route::view('menus', 'menus')->name('menus');
    Route::view('route-list', 'route-list')->name('route-list');

    // ── Slides ──────────────────────────────────────────────────────────────
    Route::get('sliders/{id}/slides', function ($id) {
        return view('slides', ['slider' => \App\Models\Slider::findOrFail($id)]);
    })->name('slides');

    // ── Posts ───────────────────────────────────────────────────────────────
    Route::view('posts', 'admin-posts')->name('posts');
    Route::view('posts/create', 'post-create')->name('posts.create');
    Route::view('posts/{id}/edit', 'post-edit')->name('posts.edit');

    // ── Services & Appointments ─────────────────────────────────────────────
    Route::view('services', 'services')->name('services');
    Route::view('services/categories/create', 'service-category-form')->name('services.categories.create');
    Route::view('services/categories/{id}/edit', 'service-category-form')->name('services.categories.edit');
    Route::view('appointments', 'appointments')->name('appointments');
    Route::view('appointments/services', 'appointment-services')->name('appointments.services');
    Route::view('appointments/services/add', 'appointment-service-add')->name('appointments.services.add');
    Route::view('appointments/customers', 'appointment-customers')->name('appointments.customers');
    Route::view('appointments/settings', 'appointment-settings')->name('appointments.settings');
    Route::view('appointments/dashboard', 'appointment-dashboard')->name('appointments.dashboard');
    Route::view('book', 'book')->name('book');

    // ── Cache ───────────────────────────────────────────────────────────────
    Route::view('cache', 'cache-dashboard')->name('cache.dashboard');
    Route::view('cache/explorer', 'cache-explorer')->name('cache.explorer');
    Route::view('cache/categories', 'cache-categories')->name('cache.categories');
    Route::view('cache/drivers', 'cache-drivers')->name('cache.drivers');
    Route::view('cache/schedule', 'cache-schedule')->name('cache.schedule');
    Route::view('cache/rules', 'cache-rules')->name('cache.rules');
    Route::view('cache/logs', 'cache-logs')->name('cache.logs');
    Route::view('cache/settings', 'cache-settings')->name('cache.settings');
    Route::view('cache/servers', 'cache-servers')->name('cache.servers');
    Route::view('cache/performance', 'cache-performance')->name('cache.performance');
    Route::view('cache/notifications', 'cache-notifications')->name('cache.notifications');
    Route::view('cache/warming', 'cache-warming')->name('cache.warming');

    // ── Push ────────────────────────────────────────────────────────────────
    Route::view('push', 'push-dashboard')->name('push.dashboard');
    Route::view('push/subscribers', 'push-subscribers')->name('push.subscribers');
    Route::view('push/templates', 'push-templates')->name('push.templates');
    Route::view('push/compose', 'push-compose')->name('push.compose');
    Route::view('push/automations', 'push-automations')->name('push.automations');
    Route::view('push/history', 'push-history')->name('push.history');
    Route::view('push/settings', 'push-settings')->name('push.settings');

    // ── PWA ─────────────────────────────────────────────────────────────────
    Route::view('pwa', 'pwa-dashboard')->name('pwa.dashboard');
    Route::view('pwa/settings', 'pwa-settings')->name('pwa.settings');
    Route::view('pwa/analytics', 'pwa-analytics')->name('pwa.analytics');

    // ── SEO ─────────────────────────────────────────────────────────────────
    Route::view('seo', 'seo-dashboard')->name('seo.dashboard');
    Route::view('seo/settings', 'seo-settings')->name('seo.settings');
    Route::view('seo/schemas', 'seo-schemas')->name('seo.schemas');
    Route::view('seo/redirects', 'seo-redirects')->name('seo.redirects');
    Route::view('seo/404', 'seo-404')->name('seo.404');
    Route::view('seo/bulk', 'seo-bulk')->name('seo.bulk');

    // ── SMS ─────────────────────────────────────────────────────────────────
    Route::view('sms', 'sms-dashboard')->name('sms.dashboard');
    Route::view('sms/compose', 'sms-compose')->name('sms.compose');
    Route::view('sms/providers', 'sms-providers')->name('sms.providers');
    Route::view('sms/templates', 'sms-templates')->name('sms.templates');
    Route::view('sms/campaigns', 'sms-campaigns')->name('sms.campaigns');
    Route::view('sms/logs', 'sms-logs')->name('sms.logs');
    Route::view('sms/settings', 'sms-settings')->name('sms.settings');

    // ── Newsletter ──────────────────────────────────────────────────────────
    Route::view('newsletter', 'newsletter-dashboard')->name('newsletter.dashboard');
    Route::view('newsletter/subscribers', 'newsletter-subscribers')->name('newsletter.subscribers');
    Route::view('newsletter/campaigns', 'newsletter-campaigns')->name('newsletter.campaigns');
    Route::view('newsletter/campaigns/create', 'newsletter-campaign-form')->name('newsletter.campaigns.create');
    Route::view('newsletter/campaigns/{id}/edit', 'newsletter-campaign-form')->name('newsletter.campaigns.edit');
    Route::view('newsletter/templates', 'newsletter-templates')->name('newsletter.templates');
    Route::view('newsletter/templates/create', 'newsletter-template-form')->name('newsletter.templates.create');
    Route::view('newsletter/templates/{id}/edit', 'newsletter-template-form')->name('newsletter.templates.edit');
    Route::view('newsletter/automations', 'newsletter-automations')->name('newsletter.automations');
    Route::view('newsletter/settings', 'newsletter-settings')->name('newsletter.settings');
});

require __DIR__.'/auth.php';
