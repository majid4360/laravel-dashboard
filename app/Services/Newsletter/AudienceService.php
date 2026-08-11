<?php

namespace App\Services\Newsletter;

use App\Models\NewsletterSubscriber;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class AudienceService
{
    /**
     * Build a subscriber query from audience criteria.
     * Always excludes unsubscribed/bounced/suppressed statuses.
     *
     * E-commerce matching: a subscriber is a "customer" when a Customer row
     * exists with the same email address.
     */
    public function query(array $audience = null): Builder
    {
        $audience = $audience ?: [];
        $mode = $audience['mode'] ?? 'all';

        $q = NewsletterSubscriber::query()
            ->whereIn('status', [NewsletterSubscriber::STATUS_ACTIVE, NewsletterSubscriber::STATUS_PENDING])
            ->with('tagsRelation');

        // ---- Audience type ----
        if ($mode === 'customers' || $mode === 'repeat_customers') {
            $q->whereExists(function ($sub) {
                $sub->select(DB::raw(1))
                    ->from('customers')
                    ->whereColumn('customers.email', 'newsletter_subscribers.email')
                    ->whereNull('customers.deleted_at');
            });
        }

        if ($mode === 'non_customers') {
            $q->whereNotExists(function ($sub) {
                $sub->select(DB::raw(1))
                    ->from('customers')
                    ->whereColumn('customers.email', 'newsletter_subscribers.email')
                    ->whereNull('customers.deleted_at');
            });
        }

        if ($mode === 'new') {
            $days = max(1, (int) ($audience['new_subscribers_days'] ?? 30));
            $q->where('subscribed_at', '>=', now()->subDays($days));
        }

        // ---- Purchase history ----
        if (!empty($audience['min_spent'])) {
            $q->whereExists(function ($sub) use ($audience) {
                $sub->select(DB::raw(1))
                    ->from('orders')
                    ->join('customers', 'customers.id', '=', 'orders.customer_id')
                    ->whereColumn('customers.email', 'newsletter_subscribers.email')
                    ->whereNull('orders.deleted_at')
                    ->whereIn('orders.status', ['completed', 'processing', 'shipped', 'delivered', 'paid'])
                    ->groupBy('orders.customer_id')
                    ->havingRaw('SUM(orders.total) >= ?', [(float) $audience['min_spent']]);
            });
        }

        if (!empty($audience['purchased_product'])) {
            $q->whereExists(function ($sub) use ($audience) {
                $sub->select(DB::raw(1))
                    ->from('order_items')
                    ->join('orders', 'orders.id', '=', 'order_items.order_id')
                    ->join('customers', 'customers.id', '=', 'orders.customer_id')
                    ->whereColumn('customers.email', 'newsletter_subscribers.email')
                    ->whereNull('orders.deleted_at')
                    ->where('order_items.product_id', (int) $audience['purchased_product']);
            });
        }

        if (!empty($audience['category_id'])) {
            $q->whereExists(function ($sub) use ($audience) {
                $sub->select(DB::raw(1))
                    ->from('order_items')
                    ->join('orders', 'orders.id', '=', 'order_items.order_id')
                    ->join('customers', 'customers.id', '=', 'orders.customer_id')
                    ->join('product_category', 'product_category.product_id', '=', 'order_items.product_id')
                    ->whereColumn('customers.email', 'newsletter_subscribers.email')
                    ->whereNull('orders.deleted_at')
                    ->where('product_category.category_id', (int) $audience['category_id']);
            });
        }

        if (!empty($audience['ordered_within_days'])) {
            $days = (int) $audience['ordered_within_days'];
            $q->whereExists(function ($sub) use ($days) {
                $sub->select(DB::raw(1))
                    ->from('orders')
                    ->join('customers', 'customers.id', '=', 'orders.customer_id')
                    ->whereColumn('customers.email', 'newsletter_subscribers.email')
                    ->whereNull('orders.deleted_at')
                    ->where('orders.created_at', '>=', now()->subDays($days));
            });
        }

        if (!empty($audience['not_ordered_days'])) {
            $days = (int) $audience['not_ordered_days'];
            $q->whereExists(function ($sub) use ($days) {
                $sub->select(DB::raw(1))
                    ->from('orders')
                    ->join('customers', 'customers.id', '=', 'orders.customer_id')
                    ->whereColumn('customers.email', 'newsletter_subscribers.email')
                    ->whereNull('orders.deleted_at')
                    ->havingRaw('MAX(orders.created_at) < ?', [now()->subDays($days)]);
            });
        }

        // ---- Tags ----
        if (!empty($audience['tags'])) {
            $tagIds = (array) $audience['tags'];
            $q->whereHas('tagsRelation', function ($t) use ($tagIds) {
                $t->whereIn('newsletter_tags.id', $tagIds);
            });
        }

        // ---- Preferences ----
        if (!empty($audience['preferences'])) {
            $prefs = (array) $audience['preferences'];
            $q->whereHas('preferences', function ($p) use ($prefs) {
                $p->whereIn('category', $prefs)->where('enabled', true);
            }, '=', count($prefs));
        }

        // ---- Exclusions ----
        if (!empty($audience['exclude_tags'])) {
            $q->whereDoesntHave('tagsRelation', function ($t) use ($audience) {
                $t->whereIn('newsletter_tags.id', (array) $audience['exclude_tags']);
            });
        }

        return $q;
    }

    public function count(array $audience = null): int
    {
        return $this->query($audience)->count();
    }

    public function ids(array $audience = null): array
    {
        return $this->query($audience)->pluck('newsletter_subscribers.id')->all();
    }
}