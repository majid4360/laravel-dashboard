<?php

namespace App\Services\Pwa;

use App\Models\PwaInstallation;
use App\Models\PwaSetting;
use App\Models\PwaUsage;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PwaService
{
    public const ICON_SIZES = [72, 96, 128, 144, 152, 192, 384, 512];

    // --- Manifest ---
    public function manifest(): array
    {
        $s = PwaSetting::allSettings();

        $icons = [];
        $iconPath = $s['icon_base'] ?? null;
        foreach (self::ICON_SIZES as $size) {
            $src = $s["icon_{$size}"] ?? ($iconPath ? str_replace('{size}', (string) $size, $iconPath) : null);
            if ($src) {
                $icons[] = ['src' => Storage::url($src), 'sizes' => "{$size}x{$size}", 'type' => 'image/png', 'purpose' => 'any maskable'];
            }
        }

        // Fallback compliant icons if none uploaded
        if (empty($icons)) {
            $icons = [
                ['src' => 'https://placehold.co/192x192/4f46e5/white?text=PWA', 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any maskable'],
                ['src' => 'https://placehold.co/512x512/4f46e5/white?text=PWA', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any maskable'],
            ];
        }

        $screenshots = [
            [
                'src' => 'https://placehold.co/1280x720/4f46e5/white?text=Desktop+View',
                'sizes' => '1280x720',
                'type' => 'image/png',
                'form_factor' => 'wide',
                'label' => 'Application Dashboard (Desktop)',
            ],
            [
                'src' => 'https://placehold.co/750x1334/4f46e5/white?text=Mobile+View',
                'sizes' => '750x1334',
                'type' => 'image/png',
                'form_factor' => 'narrow',
                'label' => 'Application Dashboard (Mobile)',
            ],
        ];

        $shortcuts = [];
        foreach (json_decode($s['shortcuts'] ?? '[]', true) ?: [] as $sc) {
            if (!empty($sc['name']) && !empty($sc['url'])) {
                $shortcuts[] = [
                    'name' => $sc['name'],
                    'short_name' => $sc['short_name'] ?? $sc['name'],
                    'description' => $sc['description'] ?? null,
                    'url' => $sc['url'],
                    'icons' => $icons ? [$icons[count($icons) - 1]] : [],
                ];
            }
        }

        $categories = [];
        foreach (json_decode($s['categories'] ?? '["shopping"]', true) ?: ['shopping'] as $cat) {
            $categories[] = $cat;
        }

        return [
            'id' => '/',
            'name' => $s['app_name'] ?? config('app.name', 'Laravel'),
            'short_name' => $s['short_name'] ?? config('app.name', 'Laravel'),
            'description' => $s['description'] ?? 'Progressive Web Application',
            'start_url' => $s['start_url'] ?? '/',
            'scope' => $s['scope'] ?? '/',
            'display' => $s['display_mode'] ?? 'standalone',
            'orientation' => $s['orientation'] ?? 'any',
            'background_color' => $s['background_color'] ?? '#ffffff',
            'theme_color' => $s['theme_color'] ?? '#4f46e5',
            'lang' => $s['language'] ?? 'en',
            'categories' => $categories,
            'icons' => $icons,
            'screenshots' => $screenshots,
            'shortcuts' => $shortcuts,
        ];
    }

    public function serviceWorkerConfig(): array
    {
        $s = PwaSetting::allSettings();

        return [
            'enabled' => ($s['enabled'] ?? '1') === '1',
            'cache_strategy' => $s['cache_strategy'] ?? 'stale_while_revalidate',
            'cache_max_size' => (int) ($s['cache_max_size'] ?? 50),
            'cache_duration' => (int) ($s['cache_duration'] ?? 86400),
            'auto_refresh' => ($s['auto_refresh'] ?? '1') === '1',
            'offline_enabled' => ($s['offline_enabled'] ?? '1') === '1',
            'offline_pages' => json_decode($s['offline_pages'] ?? '["/", "/shop", "/blog"]', true) ?: [],
            'offline_message' => $s['offline_message'] ?? 'You are offline. Please check your connection and try again.',
            'offline_image' => $s['offline_image'] ?? null,
            'offline_retry' => ($s['offline_retry'] ?? '1') === '1',
            'offline_assets' => json_decode($s['offline_assets'] ?? '[]', true) ?: [],
            'background_sync' => ($s['background_sync'] ?? '1') === '1',
            'sync_actions' => json_decode($s['sync_actions'] ?? '[]', true) ?: [],
            'push_integration' => ($s['push_integration'] ?? '1') === '1',
            'badge_count' => ($s['badge_count'] ?? '1') === '1',
            'update_strategy' => $s['update_strategy'] ?? 'automatic',
            'app_version' => $s['app_version'] ?? '1.0.0',
            'install_prompt_enabled' => ($s['install_prompt_enabled'] ?? '1') === '1',
            'install_prompt_title' => $s['install_prompt_title'] ?? 'Install {app_name}',
            'install_prompt_message' => $s['install_prompt_message'] ?? 'Get instant access with one tap.',
            'install_button_text' => $s['install_button_text'] ?? 'Install App',
            'install_reminder_interval' => (int) ($s['install_reminder_interval'] ?? 3),
            'install_after_visits' => (int) ($s['install_after_visits'] ?? 2),
            'install_after_seconds' => (int) ($s['install_after_seconds'] ?? 15),
            'https_verify' => ($s['https_verify'] ?? '1') === '1',
            'allowed_domains' => $s['allowed_domains'] ?? null,
        ];
    }

    // --- Installations ---
    public function trackInstallation(array $data, ?int $userId = null): PwaInstallation
    {
        $installation = PwaInstallation::updateOrCreate(
            ['token' => $data['token'] ?? Str::random(64)],
            [
                'user_id' => $userId,
                'device_name' => $data['device_name'] ?? null,
                'browser' => $data['browser'] ?? null,
                'os' => $data['os'] ?? null,
                'device_type' => $data['device_type'] ?? 'unknown',
                'country' => $data['country'] ?? null,
                'language' => $data['language'] ?? null,
                'screen_resolution' => $data['screen_resolution'] ?? null,
                'app_version' => $data['app_version'] ?? null,
                'install_source' => $data['install_source'] ?? 'banner',
                'status' => 'installed',
                'installed_at' => now(),
                'last_active_at' => now(),
            ]
        );

        $installation->usage()->create([
            'event' => 'install',
            'occurred_at' => now(),
        ]);

        return $installation;
    }

    public function recordUsage(array $data): void
    {
        $installation = null;
        if (!empty($data['token'])) {
            $installation = PwaInstallation::where('token', $data['token'])->first();
            if ($installation) {
                $installation->update(['last_active_at' => now()]);
            }
        }

        PwaUsage::create([
            'installation_id' => $installation?->id,
            'event' => $data['event'] ?? 'visit',
            'path' => $data['path'] ?? null,
            'device_type' => $data['device_type'] ?? null,
            'os' => $data['os'] ?? null,
            'browser' => $data['browser'] ?? null,
            'country' => $data['country'] ?? null,
            'language' => $data['language'] ?? null,
            'screen_resolution' => $data['screen_resolution'] ?? null,
            'app_version' => $data['app_version'] ?? null,
            'data' => isset($data['data']) ? json_encode($data['data']) : null,
            'occurred_at' => now(),
        ]);
    }

    // --- Icon generation ---
    public function generateIconsFromSource(string $sourcePath): array
    {
        $generated = [];
        $manager = new \Intervention\Image\ImageManager(new \Intervention\Image\Drivers\Gd\Driver());
        $source = $manager->decodePath(storage_path('app/public/' . $sourcePath));

        foreach (self::ICON_SIZES as $size) {
            $img = $manager->decodePath(storage_path('app/public/' . $sourcePath));
            $img->cover($size, $size);
            $filename = "pwa/icon-{$size}x{$size}.png";
            $img->encode()->save(storage_path("app/public/{$filename}"));
            $generated["icon_{$size}"] = $filename;
        }

        return $generated;
    }
}
