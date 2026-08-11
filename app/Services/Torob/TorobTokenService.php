<?php

namespace App\Services\Torob;

use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * EdDSA (Ed25519) JWT handling for Torob's X-Torob-Token authentication.
 *
 * - verify(): validates signatures Torob creates (SPKI public key, per spec)
 * - issueDevToken(): creates local test tokens signed with TOROB_DEV_SIGNING_SEED
 *   (verified by the same public key; seed null-byte padded if needed)
 *   https://datatracker.ietf.org/doc/html/rfc8037
 */
class TorobTokenService
{
    /** @var string raw 32-byte ed25519 public key (derived from SPKI) */
    private string $publicKey;

    public function __construct(?string $spkiPublicKey = null)
    {
        $spki = $spkiPublicKey ?: (string) config('torob.public_key');
        $this->publicKey = $this->deriveRawPublicKey($spki);
    }

    /**
     * Torob provides the key as a base64 DER SubjectPublicKeyInfo blob.
     * The trailing 32 bytes ARE the raw ed25519 public key (matches the
     * official firebase/php-jwt sample: substr(base64_decode($key), -32)).
     */
    private function deriveRawPublicKey(string $base64Spki): string
    {
        $der = base64_decode($base64Spki, true);
        if ($der === false || strlen($der) < 32) {
            throw new RuntimeException('Invalid Torob public key.');
        }

        return substr($der, -32);
    }

    public static function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    public static function base64UrlDecode(string $data): string
    {
        $b64 = strtr($data, '-_', '+/');
        $padded = str_pad($b64, (int) ceil(strlen($b64) / 4) * 4, '=', STR_PAD_RIGHT);

        return base64_decode($padded, true) ?: '';
    }

    /**
     * Parse + cryptographically verify a Torob JWT, then validate
     * exp / nbf / aud claims.
     *
     * @throws TorobAuthException when any check fails.
     */
    public function verify(string $token, string $expectedAud): object
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3 || $parts[0] === '' || $parts[1] === '' || $parts[2] === '') {
            throw new TorobAuthException('Malformed JWT.');
        }

        [$headerB64, $payloadB64, $signatureB64] = $parts;

        $header = json_decode(self::base64UrlDecode($headerB64), true);
        $payload = json_decode(self::base64UrlDecode($payloadB64), true);
        $signature = self::base64UrlDecode($signatureB64);

        if (!is_array($header) || !is_array($payload)) {
            throw new TorobAuthException('Invalid JWT encoding.');
        }

        $alg = strtoupper((string) ($header['alg'] ?? ''));
        if (!in_array($alg, ['EDDSA', 'ED25519'], true)) {
            throw new TorobAuthException('Unsupported JWT algorithm: '.($header['alg'] ?? 'none').'.');
        }

        $signingInput = $headerB64.'.'.$payloadB64;

        try {
            $valid = sodium_crypto_sign_verify_detached($signature, $signingInput, $this->publicKey);
        } catch (\SodiumException $e) {
            // Malformed signature (wrong length, invalid base64, etc.)
            throw new TorobAuthException('Invalid JWT signature.');
        }

        if (!$valid) {
            throw new TorobAuthException('Invalid JWT signature.');
        }

        $this->validateClaims($payload, $expectedAud);

        return (object) $payload;
    }

    private function validateClaims(array $payload, string $expectedAud): void
    {
        $now = time();
        $leeway = (int) config('torob.leeway', 60);

        if (isset($payload['nbf']) && $now + $leeway < (int) $payload['nbf']) {
            throw new TorobAuthException('JWT not yet valid (nbf).');
        }

        if (isset($payload['exp']) && $now - $leeway >= (int) $payload['exp']) {
            throw new TorobAuthException('JWT has expired.');
        }

        $aud = $payload['aud'] ?? null;
        if ($aud !== $expectedAud) {
            throw new TorobAuthException(
                "JWT audience mismatch: expected \"{$expectedAud}\", got \"".($aud ?: 'none').'\"'
            );
        }
    }

    /**
     * Create a signed JWT for local testing.
     * TOROB_DEV_SIGNING_SEED must encode a 32-byte ed25519 seed (base64url).
     */
    public function issueDevToken(string $aud, int $ttlSeconds = 3600): string
    {
        $seed = (string) config('torob.dev_signing_seed');
        $keypair = sodium_crypto_sign_seed_keypair($this->decodeSeed($seed));
        $secret = sodium_crypto_sign_secretkey($keypair);

        $header = ['alg' => 'EdDSA', 'typ' => 'JWT', 'v' => 1];
        $now = time();
        $payload = [
            'aud' => $aud,
            'exp' => $now + $ttlSeconds,
            'nbf' => $now,
        ];

        $headerB64 = self::base64UrlEncode((string) json_encode($header));
        $payloadB64 = self::base64UrlEncode((string) json_encode($payload));
        $signingInput = $headerB64.'.'.$payloadB64;

        $signature = sodium_crypto_sign_detached($signingInput, $secret);

        return $signingInput.'.'.self::base64UrlEncode($signature);
    }

    private function decodeSeed(string $value): string
    {
        $decoded = self::base64UrlDecode($value);
        if (strlen($decoded) < 32) {
            // Allow a 31-byte or shorter value to be null-padded to 32 bytes
            // (used in the bundled .env.example seed).
            $decoded = str_pad($decoded, 32, "\0");
        }

        return substr($decoded, 0, 32);
    }

    public function rawPublicKey(): string
    {
        return $this->publicKey;
    }
}

class TorobAuthException extends RuntimeException
{
    public function __construct(string $message)
    {
        parent::__construct($message);
        Log::channel('stack')->warning('Torob JWT rejected: '.$message);
    }
}