<?php

namespace App\SMS;

use App\Models\SmsShortcode;

class ShortcodeResolver
{
    /** @var array<string, SmsShortcode>|null */
    protected ?array $cache = null;

    /** Replace all shortcodes like {site_name}, {user_name} in a message. */
    public function resolve(string $message, array $context = []): string
    {
        $shortcodes = $this->all();

        return preg_replace_callback('/\{(\w+)\}/', function ($matches) use ($shortcodes, $context) {
            $code = $matches[1];

            if (array_key_exists($code, $context)) {
                return (string) $context[$code];
            }

            $shortcode = $shortcodes[$code] ?? null;
            if (!$shortcode) {
                return $matches[0];
            }

            return (string) ($shortcode->has_value ? $this->resolveValue($shortcode, $context) : $shortcode->name);
        }, $message);
    }

    /** Replace shortcodes, leaving unknown ones removed. */
    public function resolveStrict(string $message, array $context = []): string
    {
        $shortcodes = $this->all();

        return preg_replace_callback('/\{(\w+)\}/', function ($matches) use ($shortcodes, $context) {
            $code = $matches[1];

            if (array_key_exists($code, $context)) {
                return (string) $context[$code];
            }

            $shortcode = $shortcodes[$code] ?? null;
            if (!$shortcode) {
                return '';
            }

            return (string) ($shortcode->has_value ? $this->resolveValue($shortcode, $context) : $shortcode->name);
        }, $message);
    }

    /** @return array<string, SmsShortcode> */
    public function all(): array
    {
        if ($this->cache !== null) {
            return $this->cache;
        }

        $this->cache = SmsShortcode::where('is_active', true)->get()
            ->keyBy('code')
            ->all();

        return $this->cache;
    }

    public function flushCache(): void
    {
        $this->cache = null;
    }

    protected function resolveValue(SmsShortcode $shortcode, array $context): string
    {
        // 'value' shortcodes embed a generator expression, e.g. value:uuid or value:random:6
        $prefix = $shortcode->name;
        if (str_starts_with($prefix, 'value:')) {
            $params = explode(':', $prefix);
            switch ($params[1] ?? '') {
                case 'uuid':
                    return (string) \Illuminate\Support\Str::uuid();
                case 'random':
                    return (string) \Illuminate\Support\Str::random((int) ($params[2] ?? 8));
                case 'number':
                    return (string) random_int(0, 999999);
                case 'date':
                    return now()->format($params[2] ?? 'Y-m-d');
                case 'time':
                    return now()->format('H:i');
            }
        }

        // Generic pick from context if the variable name matches.
        return (string) ($context[$shortcode->name] ?? $shortcode->name);
    }
}