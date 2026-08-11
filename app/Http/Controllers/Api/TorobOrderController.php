<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\TorobShopSetting;
use App\Models\TorobSyncLog;
use App\Services\Torob\TorobOrderService;
use Illuminate\Http\Request;

class TorobOrderController extends Controller
{
    public function __construct(private readonly TorobOrderService $orders)
    {
    }

    /**
     * GET /torob/v1/orders?purchase_timestamp_gt=...&limit=...
     *
     * Order Tracking endpoint for Torob-referred sales.
     * Returns HTTP 403 when the shop has not enabled order sync access.
     */
    public function index(Request $request)
    {
        $settings = TorobShopSetting::current();

        // Shop-generator requirement: per-shop opt-in gate.
        if (! $settings->orders_sync_enabled) {
            return response()->json([
                'error' => 'Order tracking is not enabled for this shop.',
            ], 403);
        }

        $purchaseTimestampGt = (string) $request->query('purchase_timestamp_gt', '');
        if ($purchaseTimestampGt === '') {
            return response()->json([
                'error' => 'purchase_timestamp_gt parameter is required',
            ], 400);
        }

        try {
            $parsed = \Illuminate\Support\Carbon::parse($purchaseTimestampGt);
        } catch (\Throwable) {
            return response()->json([
                'error' => 'purchase_timestamp_gt must be a valid ISO 8601 datetime',
            ], 400);
        }

        $limit = filter_var($request->query('limit', 100), FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => 1000],
        ]);

        if ($limit === false) {
            return response()->json([
                'error' => 'limit must be an integer between 1 and 1000',
            ], 400);
        }

        $data = $this->orders->orders($settings, $parsed->toISOString(), $limit);

        TorobSyncLog::create([
            'direction' => TorobSyncLog::DIRECTION_IN,
            'endpoint' => '/torob/v1/orders',
            'status' => 'success',
            'records' => count($data),
            'meta' => ['host' => $request->getHost(), 'after' => $purchaseTimestampGt],
        ]);

        return response()->json([
            'success' => true,
            'data' => $data,
        ]);
    }
}