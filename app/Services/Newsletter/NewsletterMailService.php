<?php

namespace App\Services\Newsletter;

use App\Models\NewsletterCampaign;
use App\Models\NewsletterCampaignRecipient;
use App\Models\NewsletterSetting;
use App\Models\NewsletterSubscriber;
use App\Models\Product;
use App\Models\StoreSetting;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class NewsletterMailService
{
    /**
     * Render campaign blocks + variables into a full HTML email.
     */
    public function render(NewsletterCampaign $campaign, NewsletterSubscriber $subscriber): string
    {
        $blocks = is_array($campaign->content) ? $campaign->content : (json_decode((string) $campaign->content, true) ?: []);
        $html = '';

        foreach ($blocks as $block) {
            $html .= $this->renderBlock($block, $subscriber);
        }

        $unsubscribeUrl = $this->trackingUrl('unsub', $campaign, $subscriber, null);
        $storeName = StoreSetting::getValue('store_name', config('app.name', 'Our Store'));
        $storeUrl = url('/');

        $vars = [
            '{first_name}' => $subscriber->first_name ?: $subscriber->email,
            '{last_name}' => $subscriber->last_name ?? '',
            '{email}' => $subscriber->email,
            '{unsubscribe_url}' => $unsubscribeUrl,
            '{store_name}' => $storeName,
            '{store_url}' => $storeUrl,
            '{preferences_url}' => $this->preferencesUrl($subscriber),
            '{site_name}' => $storeName,
        ];

        $html = strtr($html, $vars);

        return view('email.newsletter-layout', [
            'html' => $html,
            'campaign' => $campaign,
            'unsubscribeUrl' => $unsubscribeUrl,
            'preferencesUrl' => $this->preferencesUrl($subscriber),
            'trackOpenUrl' => $this->trackingUrl('open', $campaign, $subscriber, null),
        ])->render();
    }

    public function renderBlock(array $block, NewsletterSubscriber $subscriber): string
    {
        $type = $block['type'] ?? 'paragraph';
        $data = $block['data'] ?? [];

        switch ($type) {
            case 'heading':
                $tag = $data['level'] ?? 'h2';
                return "<{$tag} style=\"margin:0 0 16px;font-family:Arial,sans-serif;color:#111827;line-height:1.3;\">" . e($data['text'] ?? '') . "</{$tag}>";
            case 'paragraph':
                return '<p style="margin:0 0 16px;font-family:Arial,sans-serif;color:#374151;font-size:15px;line-height:1.6;">' . nl2br(e($data['text'] ?? '')) . '</p>';
            case 'image':
                $src = $data['src'] ?? '';
                return $src ? '<img src="' . e($src) . '" alt="' . e($data['alt'] ?? '') . '" style="max-width:100%;height:auto;border-radius:8px;margin:0 0 16px;">' : '';
            case 'button':
                $href = $this->trackingUrl('click', null, $subscriber, $data['url'] ?? '#');
                $label = $data['label'] ?? 'Learn More';
                return '<div style="margin:0 0 16px;text-align:' . e($data['align'] ?? 'center') . ';"><a href="' . $href . '" style="display:inline-block;background-color:' . e($data['color'] ?? '#6366f1') . ';color:#ffffff;text-decoration:none;padding:12px 28px;border-radius:8px;font-family:Arial,sans-serif;font-weight:600;">' . e($label) . '</a></div>';
            case 'divider':
                return '<hr style="border:none;border-top:1px solid #E5E7EB;margin:24px 0;">';
            case 'social':
                return $this->socialBlock($data);
            case 'product':
                $product = Product::find($data['product_id'] ?? null);
                return $product ? $this->productCard($product, $data) : '';
            case 'product_grid':
                $ids = $data['product_ids'] ?? [];
                $order = $data['order'] ?? null;
                $query = Product::query();
                if ($order === 'latest') {
                    $query->latest();
                } elseif ($order === 'best_selling') {
                    $query->orderByDesc('sold_count');
                } elseif ($order === 'sale') {
                    $query->whereNotNull('sale_price')->orWhere('sale_price', '>', 0);
                } elseif ($order === 'featured') {
                    $query->where('is_featured', true);
                } elseif ($order === 'category' && ($data['category_id'] ?? null)) {
                    $query->whereHas('categories', fn ($q) => $q->whereKey($data['category_id']));
                }
                if ($ids) {
                    $query->whereIn('id', $ids);
                }
                $products = $query->limit((int) ($data['limit'] ?? 4))->get();
                return $this->productGrid($products);
            case 'custom_html':
                return $data['html'] ?? '';
            default:
                return '';
        }
    }

    private function socialBlock(array $data): string
    {
        $icons = [
            'facebook' => ['#1877F2', 'f'],
            'instagram' => ['#E4405F', 'i'],
            'twitter' => ['#000000', 'x'],
            'youtube' => ['#FF0000', 'y'],
            'telegram' => ['#229ED9', 't'],
        ];
        $links = $data['links'] ?? [];
        $html = '<table cellpadding="0" cellspacing="0" style="margin:0 0 16px;"><tr>';
        foreach ($icons as $key => [$color, $label]) {
            if (($links[$key] ?? '') === '') {
                continue;
            }
            $html .= '<td style="padding:0 6px;"><a href="' . e($this->trackingUrl('click', null, null, $links[$key])) . '" style="display:inline-block;width:36px;height:36px;line-height:36px;text-align:center;border-radius:50%;background:' . $color . ';color:#fff;text-decoration:none;font-family:Arial;font-weight:700;">' . $label . '</a></td>';
        }
        return $html . '</tr></table>';
    }

    private function productCard(Product $product, array $data = []): string
    {
        $price = $product->sale_price > 0 ? $product->sale_price : $product->price;
        $image = $product->image ?? '';
        $var = [
            '{product_name}' => $product->name,
            '{product_url}' => url('/shop/' . $product->slug),
            '{product_price}' => number_format((float) $price, 2),
            '{product_sale_price}' => $product->sale_price > 0 ? number_format((float) $product->sale_price, 2) : '',
            '{product_image}' => $image,
            '{product_description}' => Str::limit(strip_tags($product->description ?? ''), 120),
        ];
        $html = '<div style="margin:0 0 16px;border:1px solid #E5E7EB;border-radius:12px;overflow:hidden;">';
        if ($image && ($data['show_image'] ?? true)) {
            $html .= '<a href="' . e($var['{product_url}']) . '"><img src="' . e($image) . '" style="width:100%;max-height:280px;object-fit:cover;"></a>';
        }
        $html .= '<div style="padding:16px;"><h3 style="margin:0 0 8px;font-size:17px;"><a href="' . e($var['{product_url}']) . '" style="color:#111827;text-decoration:none;">' . e($product->name) . '</a></h3>';
        if ($data['show_description'] ?? true) {
            $html .= '<p style="margin:0 0 12px;color:#6B7280;font-size:13px;">' . e($var['{product_description}']) . '</p>';
        }
        if ($data['show_price'] ?? true) {
            $html .= '<div style="font-size:15px;font-weight:700;color:#111827;">' . $var['{product_price}'];
            if ($product->sale_price > 0) {
                $html .= ' <span style="color:#EF4444;text-decoration:line-through;font-weight:400;font-size:13px;">' . e(number_format((float) $product->price, 2)) . '</span>';
            }
            $html .= '</div>';
        }
        $html .= '</div></div>';
        return $html;
    }

    private function productGrid($products): string
    {
        if (!$products->count()) {
            return '';
        }
        $html = '<table cellpadding="0" cellspacing="0" width="100%" style="margin:0 0 16px;"><tr>';
        foreach ($products as $product) {
            $image = $product->image ?? '';
            $html .= '<td width="50%" style="padding:6px;vertical-align:top;">';
            $html .= '<div style="border:1px solid #E5E7EB;border-radius:10px;overflow:hidden;">';
            if ($image) {
                $html .= '<a href="' . e(url('/shop/' . $product->slug)) . '"><img src="' . e($image) . '" style="width:100%;height:150px;object-fit:cover;"></a>';
            }
            $html .= '<div style="padding:10px;">';
            $html .= '<p style="margin:0 0 6px;font-size:13px;font-weight:600;color:#111827;"><a href="' . e(url('/shop/' . $product->slug)) . '" style="color:#111827;text-decoration:none;">' . e(Str::limit($product->name, 40)) . '</a></p>';
            $price = $product->sale_price > 0 ? $product->sale_price : $product->price;
            $html .= '<p style="margin:0;font-size:14px;font-weight:700;color:#111827;">$' . number_format((float) $price, 2) . '</p>';
            $html .= '</div></div></td>';
        }
        $html .= '</tr></table>';
        return $html;
    }

    /**
     * Build tracking URL. For opens -> pixel endpoint, clicks -> redirect endpoint,
     * unsub -> unsubscribe page with token.
     */
    public function trackingUrl(string $kind, ?NewsletterCampaign $campaign, ?NewsletterSubscriber $subscriber, ?string $url): string
    {
        if ($kind === 'unsub' && $subscriber) {
            return route('newsletter.unsubscribe', ['token' => $subscriber->unsubscribe_token]);
        }
        if ($kind === 'open' && $campaign && $subscriber) {
            return route('newsletter.track.open', ['campaign' => $campaign->id, 'subscriber' => $subscriber->id]);
        }
        if ($kind === 'click' && $campaign && $subscriber) {
            return url('/newsletter/track/click/' . $campaign->id . '/' . $subscriber->id . '?url=' . urlencode((string) $url));
        }
        return $url ?: url('/');
    }

    private function preferencesUrl(NewsletterSubscriber $subscriber): string
    {
        return route('newsletter.preferences', ['token' => $subscriber->unsubscribe_token]);
    }

    /**
     * Send the actual email via Laravel's mail system, tracking the recipient.
     * Called from the SendCampaignEmail job.
     */
    public function send(NewsletterCampaign $campaign, NewsletterCampaignRecipient $recipient): bool
    {
        $subscriber = $recipient->subscriber;
        $settings = NewsletterSetting::current();

        $html = $this->render($campaign, $subscriber);

        $fromEmail = $campaign->from_email ?: $settings->from_email ?: config('mail.from.address');
        $fromName = $campaign->from_name ?: $settings->from_name ?: config('mail.from.name', 'Newsletter');

        Mail::html($html, function ($message) use ($campaign, $subscriber, $fromEmail, $fromName) {
            $message->to($subscriber->email, $subscriber->full_name)
                ->subject($campaign->subject)
                ->from($fromEmail, $fromName)
                ->replyTo($campaign->reply_to_email ?: config('mail.from.address'), $fromName);
        });

        $recipient->update([
            'status' => 'delivered',
            'message_id' => 'nl-' . $campaign->id . '-' . $subscriber->id . '-' . Str::random(8),
            'sent_at' => now(),
        ]);

        $subscriber->update(['last_email_sent_at' => now()]);
        $campaign->increment('sent_count');
        $campaign->increment('delivered_count');

        return true;
    }
}