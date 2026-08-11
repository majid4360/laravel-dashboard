<?php

namespace App\Console\Commands;

use App\Services\Torob\TorobTokenService;
use Illuminate\Console\Command;

/**
 * Generate a Torob JWT for local/testing use.
 *
 * The signed token is verified by the same public key in config('torob.public_key')
 * and carries an `aud` claim matching your host so you can exercise the API
 * end-to-end in Nimbus/curl without needing a real Torob-signed token.
 */
class TorobTokenCommand extends Command
{
    protected $signature = 'torob:token
        {--host= : aud claim (defaults to APP_URL host). Use the Host header you will call the API with, e.g. localhost:8000}
        {--ttl=3600 : token lifetime in seconds}';

    protected $description = 'Issue a development-only Torob JWT (EdDSA) for testing the Product Sync / Order Tracking APIs';

    public function handle(TorobTokenService $tokens): int
    {
        $host = $this->option('host');
        if (! $host) {
            $host = (string) parse_url((string) config('app.url'), PHP_URL_HOST);
        }

        $ttl = max(60, (int) $this->option('ttl'));

        $jwt = $tokens->issueDevToken($host, $ttl);

        $this->info('Torob JWT issued (aud: '.$host.', ttl: '.$ttl.'s):');
        $this->line('');
        $this->line($jwt);
        $this->line('');
        $this->line('Usage:');
        $this->line('  -H "X-Torob-Token: '.$jwt.'"');
        $this->line('  -H "X-Torob-Token-Version: 1"');

        return self::SUCCESS;
    }
}