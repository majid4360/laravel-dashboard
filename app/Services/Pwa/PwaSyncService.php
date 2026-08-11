<?php

namespace App\Services\Pwa;

use Illuminate\Support\Facades\Log;

class PwaSyncService
{
    public static function handle(array $action): void
    {
        $type = $action['type'] ?? null;
        $data = $action['data'] ?? [];

        switch ($type) {
            case 'cart':
                self::syncCart($data);
                break;
            case 'wishlist':
                self::syncWishlist($data);
                break;
            case 'review':
                self::syncReview($data);
                break;
            case 'contact':
                self::syncContact($data);
                break;
            case 'appointment':
                self::syncAppointment($data);
                break;
            default:
                Log::warning('PWA sync: unknown action type', ['action' => $action]);
        }
    }

    private static function syncCart(array $data): void
    {
        $session = session()->get('shop_cart', []);
        foreach (($data['items'] ?? []) as $item) {
            $productId = (int) ($item['product_id'] ?? 0);
            if ($productId) {
                $session[$productId] = (int) ($item['quantity'] ?? 1);
            }
        }
        session()->put('shop_cart', $session);
    }

    private static function syncWishlist(array $data): void
    {
        $list = session()->get('wishlist', []);
        foreach (($data['product_ids'] ?? []) as $id) {
            if (!in_array((int) $id, $list)) {
                $list[] = (int) $id;
            }
        }
        session()->put('wishlist', $list);
    }

    private static function syncReview(array $data): void
    {
        $productId = (int) ($data['product_id'] ?? 0);
        $rating = (int) ($data['rating'] ?? 5);
        $comment = trim($data['comment'] ?? '');

        if (!$productId || $comment === '') {
            return;
        }

        $customer = auth()->user()
            ? \App\Models\Customer::where('email', auth()->user()->email)->first()
            : null;

        \App\Models\Review::create([
            'product_id' => $productId,
            'customer_id' => $customer?->id,
            'rating' => max(1, min(5, $rating)),
            'title' => 'Offline review',
            'content' => $comment,
            'comment' => $comment,
            'status' => 'pending',
            'approved' => false,
        ]);
    }

    private static function syncContact(array $data): void
    {
        // Store offline contact submissions as pending; could route to tickets
        \Illuminate\Support\Facades\Log::info('PWA offline contact queued', $data);
    }

    private static function syncAppointment(array $data): void
    {
        \Illuminate\Support\Facades\Log::info('PWA offline appointment queued', $data);
    }
}
