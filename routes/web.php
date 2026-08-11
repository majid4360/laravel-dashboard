<?php

use App\Http\Controllers\EditorImageController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome');

Route::get('blog', [\App\Http\Controllers\BlogController::class, 'index'])->name('blog.index');
Route::get('blog/{slug}', [\App\Http\Controllers\BlogController::class, 'show'])->name('blog.show');
Route::view('submit-ticket', 'ticket-form-public')->name('ticket.form');

Route::middleware(['auth', 'verified', 'role.access'])->group(function () {
    Route::post('upload-editor-image', [EditorImageController::class, 'upload'])
        ->withoutMiddleware(['role.access'])
        ->middleware(['auth', 'verified'])
        ->name('editor.image-upload');

    Route::view('dashboard', 'dashboard')->name('dashboard');
    Route::view('search', 'search')->name('search');
    Route::view('users', 'users')->name('users');
    Route::view('products', 'products')->name('products');
    Route::view('products/create', 'product-create')->name('products.create');
    Route::view('products/{id}/edit', 'product-edit')->name('products.edit');
    Route::view('settings', 'settings')->name('settings');
    Route::view('reports', 'reports')->name('reports');
    Route::get('reports/export', function (\Illuminate\Http\Request $request) {
        $svc = app(\App\Services\Reports\ReportsService::class);
        $period = $svc->period($request->input('period', 'this_month'), $request->input('from'), $request->input('to'));
        $rows = $svc->exportRows($period, $request->input('status', ''));
        $esc = fn ($v) => '"' . str_replace('"', '""', (string) $v) . '"';
        $csv = implode("\n", array_map(fn ($r) => implode(',', array_map($esc, $r)), $rows));
        return response($csv)
            ->header('Content-Type', 'text/csv')
            ->header('Content-Disposition', 'attachment; filename="reports-' . strtolower(str_replace(' ', '-', $period['label'])) . '.csv"');
    })->name('reports.export');
    Route::view('roles', 'roles')->name('roles');
    Route::view('activity-log', 'activity-log')->name('activity-log');
    Route::view('images', 'images-upload')->name('images');
    Route::view('brands', 'brands')->name('brands');
    Route::view('brands/create', 'brand-create')->name('brands.create');
    Route::view('brands/{id}/edit', 'brand-edit')->name('brands.edit');
    Route::view('categories', 'categories')->name('categories');
    Route::view('categories/create', 'category-create')->name('categories.create');
    Route::view('categories/{id}/edit', 'category-edit')->name('categories.edit');
    Route::view('tasks', 'tasks')->name('tasks');
    Route::view('sliders', 'sliders')->name('sliders');
    Route::view('popups', 'popups')->name('popups');
    Route::view('float-blocks', 'float-blocks')->name('float-blocks');
    Route::view('stories', 'stories')->name('stories');
    Route::view('tickets', 'tickets')->name('tickets');
    Route::view('appearance', 'appearance')->name('appearance');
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
    Route::view('store', 'store-dashboard')->name('store.dashboard');
    Route::view('store/orders', 'store-orders')->name('store.orders');
    Route::view('store/inventory', 'store-inventory')->name('store.inventory');
    Route::view('store/coupons', 'store-coupons')->name('store.coupons');
    Route::view('store/shipping', 'store-shipping')->name('store.shipping');
    Route::view('store/payments', 'store-payments')->name('store.payments');
    Route::view('store/taxes', 'store-taxes')->name('store.taxes');
    Route::view('store/settings', 'store-settings')->name('store.settings');
    Route::view('torob', 'torob-settings')->name('torob.settings');
    Route::view('store/customers', 'store-customers')->name('store.customers');
    Route::view('store/returns', 'store-returns')->name('store.returns');
    Route::view('store/reviews', 'store-reviews')->name('store.reviews');
    Route::view('store/reviews/criteria', 'review-criteria')->name('store.reviews.criteria');
    Route::view('store/payments/gateways', 'gateway-settings')->name('store.payments.gateways');
    Route::view('store/payments/transactions', 'transactions')->name('store.payments.transactions');
    Route::view('push', 'push-dashboard')->name('push.dashboard');
    Route::view('push/subscribers', 'push-subscribers')->name('push.subscribers');
    Route::view('push/templates', 'push-templates')->name('push.templates');
    Route::view('push/compose', 'push-compose')->name('push.compose');
    Route::view('push/automations', 'push-automations')->name('push.automations');
    Route::view('push/history', 'push-history')->name('push.history');
    Route::view('push/settings', 'push-settings')->name('push.settings');
    Route::view('pwa', 'pwa-dashboard')->name('pwa.dashboard');
    Route::view('pwa/settings', 'pwa-settings')->name('pwa.settings');
    Route::view('pwa/analytics', 'pwa-analytics')->name('pwa.analytics');
    Route::view('seo', 'seo-dashboard')->name('seo.dashboard');
    Route::view('seo/settings', 'seo-settings')->name('seo.settings');
    Route::view('seo/schemas', 'seo-schemas')->name('seo.schemas');
    Route::view('seo/redirects', 'seo-redirects')->name('seo.redirects');
    Route::view('seo/404', 'seo-404')->name('seo.404');
    Route::view('seo/bulk', 'seo-bulk')->name('seo.bulk');
    Route::view('size-guides', 'size-guides')->name('size-guides');
    Route::view('faqs', 'faqs')->name('faqs');
    Route::view('attributes', 'attributes')->name('attributes');
    Route::view('menus', 'menus')->name('menus');
    Route::view('route-list', 'route-list')->name('route-list');
    Route::view('store/orders/detail/{order}', 'store-orders-detail')->name('store.orders.detail');
    Route::get('sliders/{id}/slides', function ($id) {
        $slider = \App\Models\Slider::findOrFail($id);
        return view('slides', compact('slider'));
    })->name('slides');
    Route::view('posts', 'admin-posts')->name('posts');
    Route::view('posts/create', 'post-create')->name('posts.create');
    Route::view('posts/{id}/edit', 'post-edit')->name('posts.edit');

    // --- SMS Center ---
    Route::view('sms', 'sms-dashboard')->name('sms.dashboard');
    Route::view('sms/compose', 'sms-compose')->name('sms.compose');
    Route::view('sms/providers', 'sms-providers')->name('sms.providers');
    Route::view('sms/templates', 'sms-templates')->name('sms.templates');
    Route::view('sms/campaigns', 'sms-campaigns')->name('sms.campaigns');
    Route::view('sms/logs', 'sms-logs')->name('sms.logs');
    Route::view('sms/settings', 'sms-settings')->name('sms.settings');

    // --- Newsletter Center ---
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

    // --- Cache Management ---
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
});

// --- Public storefront (guest browsing + checkout) ---
// Capture Torob click attribution (?torob_clid=...) for order tracking.
Route::middleware('torob.capture')->group(function () {
    Route::view('shop', 'shop')->name('shop');
    Route::view('shop/{slug}', 'product-details')->name('shop.product');
    Route::view('checkout', 'checkout')
        ->middleware('phone.verified')
        ->name('checkout');
    Route::view('checkout/thank-you/{order}', 'order-confirmation')->name('checkout.thank-you');
});
Route::view('account/orders', 'account-orders')->name('account.orders');
Route::view('account/orders/{order}', 'account-order-detail')->name('account.order');

Route::get('checkout/simulate/{order}', function (\App\Models\Order $order) {
    app(\App\Services\Payments\PaymentService::class)->confirm($order, gateway: 'simulate');
    session()->push('my_orders', $order->order_number);
    return redirect()->route('checkout.thank-you', ['order' => $order->order_number]);
})->name('checkout.simulate');

Route::get('order/{order}/invoice', function (\App\Models\Order $order) {
    $claimed = in_array($order->order_number, session()->get('my_orders', []), true);
    abort_unless($claimed || auth()->user(), 404);
    return view('order-invoice', compact('order'));
})->name('order.invoice');

// --- Payment callback / simulate ---
Route::post('payment/callback/{slug}', function (string $slug, \Illuminate\Http\Request $request) {
    $gateway = app(\App\Services\Payments\Gateways\GatewayRegistry::class)->resolve($slug);
    $callback = $gateway->verifyCallback($request->all());
    $payment = \App\Models\Payment::where('authority', $callback['authority'] ?? '')->first();
    if (!$payment) {
        abort(404, 'Payment not found');
    }
    $order = $payment->order;

    if ($payment->status === \App\Models\Payment::STATUS_PAID) {
        return redirect()->route('checkout.thank-you', ['order' => $order->order_number]);
    }

    $method = \App\Models\PaymentMethod::where('slug', $slug)->first();
    $gateway = $method?->gateway ?? \App\Models\PaymentGateway::where('slug', $slug)->first();
    $settings = array_merge($gateway?->api_keys ?? [], [
        'toman_to_rial' => $gateway?->toman_to_rial ?? false,
        'test_mode'     => $gateway?->test_mode ?? false,
    ]);
    $result = $gateway->verifyTransaction($callback, $settings);

    $payment->update([
        'callback_json'      => $request->all(),
        'verification_json'  => $result['raw'] ?? null,
        'status'             => $result['status'] === 'success' ? \App\Models\Payment::STATUS_PAID : \App\Models\Payment::STATUS_FAILED,
    ]);

    if ($result['status'] === 'success') {
        app(\App\Services\Payments\PaymentService::class)->confirm($order, $result['raw'] ?? [], null, $callback['authority'] ?? null, $slug);
    } else {
        app(\App\Services\Payments\PaymentService::class)->fail($order, $result['raw'] ?? [], null, $slug);
    }

    return redirect()->route($result['status'] === 'success' ? 'checkout.thank-you' : 'payment.failure', ['order' => $order->order_number]);
})->name('payment.callback');

Route::get('payment/simulate/{authority}', function (string $authority) {
    $payment = \App\Models\Payment::where('authority', $authority)->firstOrFail();
    $order = $payment->order;
    $gateway = app(\App\Services\Payments\Gateways\GatewayRegistry::class)->resolve($payment->gateway);

    $callbackData = ['authority' => $authority, 'ResCode' => 0, 'OrderTotal' => (string) $order->total];
    $callback = $gateway->verifyCallback($callbackData);
    $result = $gateway->verifyTransaction($callback, ['test_mode' => true, 'toman_to_rial' => false]);

    $payment->update([
        'callback_json'      => $callbackData,
        'verification_json'  => $result['raw'] ?? null,
        'status'             => \App\Models\Payment::STATUS_PAID,
        'paid_at'            => now(),
    ]);

    app(\App\Services\Payments\PaymentService::class)->confirm($order, $result['raw'] ?? [], null, $authority, $payment->gateway);

    return redirect()->route('checkout.thank-you', ['order' => $order->order_number]);
})->name('payment.simulate');

Route::view('payment/failure/{order}', 'payment-failure')->name('payment.failure');

Route::view('profile', 'profile')
    ->middleware(['auth'])
    ->name('profile');



// --- Push notification public endpoints ---
Route::post('push/subscribe', function (\Illuminate\Http\Request $request) {
    $request->validate([
        'endpoint' => 'required|url',
        'p256dh' => 'nullable|string',
        'auth_secret' => 'nullable|string',
    ]);

    $subscriber = app(\App\Services\Push\PushService::class)->subscribe(
        array_merge($request->only(['endpoint', 'p256dh', 'auth_secret', 'device_name', 'browser', 'os', 'device_type', 'country', 'language']), [
            'device_type' => $request->input('device_type', 'unknown'),
        ]),
        auth()->id(),
    );

    return response()->json(['ok' => true, 'token' => $subscriber->token]);
})->middleware('throttle:10,1');

Route::post('push/unsubscribe', function (\Illuminate\Http\Request $request) {
    $request->validate(['endpoint' => 'required|url']);
    app(\App\Services\Push\PushService::class)->unsubscribe($request->input('endpoint'));
    return response()->json(['ok' => true]);
})->middleware('throttle:10,1');

Route::post('push/preferences', function (\Illuminate\Http\Request $request) {
    $request->validate(['token' => 'required|string']);
    $subscriber = \App\Models\PushSubscriber::where('token', $request->input('token'))->first();
    if (!$subscriber) {
        return response()->json(['ok' => false, 'error' => 'Invalid token'], 404);
    }
    $prefs = [];
    foreach (\App\Models\PushPreference::KEYS as $key => $label) {
        $prefs[$key] = (bool) $request->input($key, true);
    }
    app(\App\Services\Push\PushService::class)->updatePreferences($subscriber, $prefs);
    return response()->json(['ok' => true]);
})->middleware('throttle:20,1');

Route::post('push/events', function (\Illuminate\Http\Request $request) {
    $request->validate([
        'notification_id' => 'required|integer',
        'token' => 'required|string',
        'event' => 'required|in:delivered,opened,clicked,dismissed',
    ]);
    $subscriber = \App\Models\PushSubscriber::where('token', $request->input('token'))->first();
    if ($subscriber) {
        app(\App\Services\Push\PushService::class)->recordEvent(
            (int) $request->input('notification_id'),
            $subscriber->id,
            $request->input('event'),
        );
    }
    return response()->json(['ok' => true]);
})->middleware('throttle:60,1');

Route::get('sw.js', function () {
    return response(view('sw'))->header('Content-Type', 'application/javascript');
});

Route::get('sitemap.xml', function () {
    $entries = app(\App\Services\Seo\SeoService::class)->sitemapEntries();
    $content = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    $content .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    foreach ($entries as $entry) {
        $content .= '  <url>' . "\n";
        $content .= '    <loc>' . e($entry['loc']) . '</loc>' . "\n";
        if ($entry['lastmod']) $content .= '    <lastmod>' . $entry['lastmod'] . '</lastmod>' . "\n";
        $content .= '    <changefreq>' . $entry['changefreq'] . '</changefreq>' . "\n";
        $content .= '    <priority>' . $entry['priority'] . '</priority>' . "\n";
        $content .= '  </url>' . "\n";
    }
    $content .= '</urlset>';
    return response($content)->header('Content-Type', 'application/xml');
});

Route::get('robots.txt', function () {
    return response(app(\App\Services\Seo\SeoService::class)->robotsTxt())
        ->header('Content-Type', 'text/plain');
});

Route::get('manifest.webmanifest', function () {
    $manifest = app(\App\Services\Pwa\PwaService::class)->manifest();
    return response()->json($manifest, 200, ['Content-Type' => 'application/manifest+json']);
});

Route::get('pwa-config.json', function () {
    $config = app(\App\Services\Pwa\PwaService::class)->serviceWorkerConfig();
    return response()->json($config, 200, ['Content-Type' => 'application/json']);
});

// --- PWA tracking + background sync ---
Route::post('pwa/install', function (\Illuminate\Http\Request $request) {
    $request->validate(['device_type' => 'nullable|string']);
    $installation = app(\App\Services\Pwa\PwaService::class)->trackInstallation(
        $request->only(['device_name', 'browser', 'os', 'device_type', 'country', 'language', 'screen_resolution', 'app_version', 'install_source']),
        auth()->id(),
    );
    return response()->json(['ok' => true, 'token' => $installation->token]);
})->middleware('throttle:10,1');

Route::post('pwa/usage', function (\Illuminate\Http\Request $request) {
    app(\App\Services\Pwa\PwaService::class)->recordUsage(
        $request->only(['token', 'event', 'path', 'device_type', 'os', 'browser', 'country', 'language', 'screen_resolution', 'app_version', 'data'])
    );
    return response()->json(['ok' => true]);
})->middleware('throttle:120,1');

Route::post('pwa/sync', function (\Illuminate\Http\Request $request) {
    $request->validate(['actions' => 'required|array']);
    $actions = $request->input('actions', []);
    $ok = 0;
    $failed = 0;

    foreach ($actions as $action) {
        try {
            \App\Services\Pwa\PwaSyncService::handle($action);
            $ok++;
        } catch (\Throwable $e) {
            $failed++;
        }
    }

    app(\App\Services\Pwa\PwaService::class)->recordUsage([
        'token' => $request->input('token'),
        'event' => $failed ? 'sync_failed' : 'sync_success',
        'data' => ['ok' => $ok, 'failed' => $failed],
    ]);

    return response()->json(['ok' => $ok, 'failed' => $failed]);
})->middleware('throttle:30,1');

// --- SMS delivery callback ---
Route::post('sms/webhook/{provider}', function (string $provider, \Illuminate\Http\Request $request) {
    $smsProvider = \App\Models\SmsProvider::where('slug', $provider)->where('is_active', true)->firstOrFail();

    $payload = $request->all();

    // Common message_id extraction across providers.
    $messageId = $payload['message_id']
        ?? $payload['messageId']
        ?? $payload['id']
        ?? $payload['msgid']
        ?? $payload['msg_id']
        ?? $request->input('messageid');

    $status = strtolower($payload['status'] ?? $payload['delivery_status'] ?? 'unknown');
    $map = [
        '5' => 'delivered', '6' => 'failed', '10' => 'delivered', '11' => 'failed',
        'delivered' => 'delivered', 'deliverd' => 'delivered', 'received' => 'delivered',
        'failed' => 'failed', 'undelivered' => 'failed', 'error' => 'failed',
        'sent' => 'sent', 'queued' => 'queued', 'pending' => 'pending',
    ];
    $resolved = $map[$status] ?? $status;

    \App\Models\SmsWebhook::create([
        'provider_id' => $smsProvider->id,
        'event' => 'delivery',
        'url' => $request->fullUrl(),
        'secret' => $request->header('X-Webhook-Secret'),
        'last_triggered_at' => now(),
        'trigger_count' => 1,
    ]);

    if ($messageId) {
        \App\Models\SmsLog::where('provider_id', $smsProvider->id)
            ->where('message_id', $messageId)
            ->update(['status' => $resolved]);
    }

    return response()->json(['ok' => true]);
})->middleware('throttle:120,1');

// --- Cache management API (token + rate limited) ---
Route::prefix('api/cache')->middleware(['cache.api', 'throttle:60,1'])->group(function () {
    Route::get('stats', function () {
        return response()->json(app(\App\Services\Cache\CacheManager::class)->stats());
    });

    Route::get('drivers', function () {
        $drivers = app(\App\Services\Cache\CacheDriverManager::class);
        return response()->json([
            'active' => $drivers->active(),
            'drivers' => collect($drivers->configured())
                ->map(fn ($store) => $drivers->inspect($store))
                ->values(),
        ]);
    });

    Route::get('entries', function (\Illuminate\Http\Request $request) {
        $entries = app(\App\Services\Cache\CacheManager::class)->exploreEntries(
            $request->only(['category', 'q', 'status', 'sort']),
            (int) $request->input('per_page', 25),
        );
        return response()->json($entries);
    });

    Route::get('logs', function (\Illuminate\Http\Request $request) {
        return response()->json(\App\Models\CacheLog::with('user')
            ->when($request->input('action'), fn ($q, $a) => $q->where('action', $a))
            ->latest()
            ->limit((int) $request->input('limit', 50))
            ->get());
    });

    Route::post('clear', function (\Illuminate\Http\Request $request) {
        $category = $request->input('category', 'app');
        try {
            return response()->json(['ok' => true, 'result' => app(\App\Services\Cache\CacheManager::class)->clear($category)]);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()], 422);
        }
    });

    Route::post('clear-all', function () {
        return response()->json(['ok' => true, 'result' => app(\App\Services\Cache\CacheManager::class)->clearAll()]);
    });

    Route::post('refresh', function (\Illuminate\Http\Request $request) {
        $category = $request->input('category');
        try {
            return response()->json(['ok' => true, 'result' => app(\App\Services\Cache\CacheManager::class)->refresh($category)]);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()], 422);
        }
    });

    Route::post('warm', function (\Illuminate\Http\Request $request) {
        return response()->json(app(\App\Services\Cache\CacheManager::class)->warm($request->input('category')));
    });
});

// --- Newsletter public endpoints ---
Route::post('newsletter/subscribe', function (\Illuminate\Http\Request $request) {
    $request->validate([
        'email' => 'required|email',
        'first_name' => 'nullable|string|max:255',
        'last_name' => 'nullable|string|max:255',
    ]);

    $subscriber = app(\App\Services\Newsletter\SubscriberService::class)->subscribe(
        $request->input('email'),
        [
            'first_name' => $request->input('first_name'),
            'last_name' => $request->input('last_name'),
            'source' => 'public_form',
        ]
    );

    return response()->json([
        'ok' => true,
        'pending' => $subscriber->status === \App\Models\NewsletterSubscriber::STATUS_PENDING,
        'message' => $subscriber->status === \App\Models\NewsletterSubscriber::STATUS_PENDING
            ? 'Almost done — check your inbox to confirm.'
            : 'You are subscribed! Thanks for joining.',
    ]);
})->middleware('throttle:10,1');

Route::get('newsletter/confirm/{token}', [\App\Http\Controllers\NewsletterTrackingController::class, 'confirm'])
    ->name('newsletter.confirm');

Route::get('newsletter/unsubscribe/{token}', function (string $token) {
    return view('newsletter.unsubscribe', ['token' => $token]);
})->name('newsletter.unsubscribe');

Route::get('newsletter/preferences/{token}', function (string $token) {
    return view('newsletter.preferences', ['token' => $token]);
})->name('newsletter.preferences');

// --- Email tracking ---
Route::get('newsletter/track/open/{campaign}/{subscriber}', [\App\Http\Controllers\NewsletterTrackingController::class, 'open'])
    ->name('newsletter.track.open')
    ->middleware('throttle:120,1');

Route::get('newsletter/track/click/{campaign}/{subscriber}', [\App\Http\Controllers\NewsletterTrackingController::class, 'click'])
    ->name('newsletter.track.click')
    ->middleware('throttle:120,1');

Route::post('newsletter/webhook', [\App\Http\Controllers\NewsletterTrackingController::class, 'webhook'])
    ->name('newsletter.webhook')
    ->middleware('throttle:120,1');

require __DIR__.'/auth.php';
