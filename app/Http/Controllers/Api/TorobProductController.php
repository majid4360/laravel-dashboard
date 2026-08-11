<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\TorobSyncLog;
use App\Services\Torob\TorobProductService;
use Illuminate\Http\Request;

class TorobProductController extends Controller
{
    public function __construct(private readonly TorobProductService $products)
    {
    }

    /**
     * POST /torob_api/v3/products
     *
     * Torob API v3 product sync endpoint. Supports pagination, lookup by
     * page_urls and lookup by page_uniques. JWT-protected via TorobJwtAuth.
     */
    public function index(Request $request)
    {
        $result = $this->products->handle($request);

        // Log inbound sync attempts for observability.
        TorobSyncLog::create([
            'direction' => TorobSyncLog::DIRECTION_IN,
            'endpoint' => '/torob_api/v3/products',
            'status' => $result['status'] === 200 ? 'success' : 'failed',
            'records' => is_array($result['body']['products'] ?? null) ? count($result['body']['products']) : 0,
            'error' => $result['status'] !== 200 ? ($result['body']['error'] ?? null) : null,
            'meta' => ['host' => $request->getHost()],
        ]);

        return response()->json($result['body'], $result['status']);
    }
}