<?php

namespace App\Services\Push\Drivers;

use App\Models\PushSubscriber;
use App\Models\PushSetting;
use App\Services\Push\EcKeyGenerator;
use GuzzleHttp\Client;
use GuzzleHttp\RequestOptions;

class WebPushDriver implements PushDriver
{
    private Client $client;

    public function __construct()
    {
        $this->client = new Client(['timeout' => 10]);
    }

    public function send(PushSubscriber $subscriber, array $payload): array
    {
        $vapidPublic = PushSetting::get('vapid_public_key');
        $vapidPrivate = PushSetting::get('vapid_private_key');
        $vapidSubject = PushSetting::get('vapid_subject', url('/'));

        if (!$vapidPublic || !$vapidPrivate) {
            return ['ok' => false, 'error' => 'VAPID keys not configured.'];
        }

        if (!$subscriber->p256dh || !$subscriber->auth_secret) {
            return ['ok' => false, 'error' => 'Missing subscription keys.'];
        }

        try {
            $endpoint = $subscriber->endpoint;
            $audience = parse_url($endpoint, PHP_URL_SCHEME) . '://' . parse_url($endpoint, PHP_URL_HOST);

            $header = $this->vapidHeader($vapidPublic, $vapidPrivate, $vapidSubject, $audience);
            $body = $this->encryptPayload($payload, $subscriber->p256dh, $subscriber->auth_secret);

            $response = $this->client->post($endpoint, [
                RequestOptions::HEADERS => array_merge($header, [
                    'Content-Encoding' => 'aes128gcm',
                    'TTL' => (string) ($payload['ttl'] ?? 86400),
                    'Urgency' => $payload['urgency'] ?? 'normal',
                    'Content-Type' => 'application/octet-stream',
                ]),
                RequestOptions::BODY => $body,
            ]);

            $status = $response->getStatusCode();
            if ($status >= 200 && $status < 300) {
                return ['ok' => true, 'status' => $status];
            }
            return ['ok' => false, 'status' => $status, 'error' => 'Push service returned ' . $status];
        } catch (\Exception $e) {
            $code = $e instanceof \GuzzleHttp\Exception\GuzzleException ? ($e->getResponse()?->getStatusCode() ?? 0) : 0;
            if (in_array($code, [404, 410], true)) {
                return ['ok' => false, 'expired' => true, 'error' => $e->getMessage()];
            }
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    private function vapidHeader(string $publicKey, string $privateKey, string $subject, string $audience): array
    {
        $signingInput = $this->base64Url(json_encode(['typ' => 'JWT', 'alg' => 'ES256']))
            . '.' . $this->base64Url(json_encode(['aud' => $audience, 'exp' => time() + 3600, 'sub' => $subject]));

        return [
            'Authorization' => 'vapid t=' . $signingInput . '.' . $this->ecdsaSign($signingInput, $privateKey) . ', k=' . $publicKey,
        ];
    }

    private function ecdsaSign(string $data, string $privateKey): string
    {
        $key = openssl_pkey_get_private($privateKey);
        if (!$key) {
            throw new \RuntimeException('Invalid VAPID private key.');
        }
        openssl_sign($data, $signature, $key, 'sha256');
        return $this->base64Url($this->derToRaw($signature));
    }

    private function derToRaw(string $der): string
    {
        // ASN.1 DER: 0x30 len 0x02 rlen r 0x02 slen s
        $pos = 0;
        $pos += 2; // sequence header
        if (ord($der[$pos]) === 0x00) {
            $pos++; // skip leading 0x00 in r length
        }
        $pos++; // 0x02
        $rLen = ord($der[$pos]);
        $pos++;
        $r = substr($der, $pos, $rLen);
        $pos += $rLen;
        $pos++; // 0x02
        if (ord($der[$pos]) === 0x00) {
            $pos++;
        }
        $sLen = ord($der[$pos]);
        $pos++;
        $s = substr($der, $pos, $sLen);

        return str_pad(ltrim($r, "\x00"), 32, "\x00", STR_PAD_LEFT)
            . str_pad(ltrim($s, "\x00"), 32, "\x00", STR_PAD_LEFT);
    }

    private function encryptPayload(array $payload, string $clientPublicKeyB64, string $authSecretB64): string
    {
        $message = json_encode([
            'title' => $payload['title'] ?? '',
            'body' => $payload['body'] ?? '',
            'icon' => $payload['icon'] ?? null,
            'badge' => $payload['badge'] ?? null,
            'image' => $payload['image'] ?? null,
            'url' => $payload['url'] ?? '/',
            'actions' => $payload['actions'] ?? [],
            'data' => $payload['data'] ?? [],
        ], JSON_UNESCAPED_SLASHES);

        $clientPublicKeyRaw = $this->base64UrlDecode($clientPublicKeyB64);
        $authSecret = $this->base64UrlDecode($authSecretB64);

        // Server ephemeral EC key (raw P-256 point)
        [$serverPem, $serverPublicRaw] = $this->generateEcKey();

        $shared = $this->deriveSharedSecret($clientPublicKeyRaw, $serverPem);

        // RFC 8291 key derivation (aes128gcm)
        // PRK_key = HKDF-Extract(auth_secret, ecdh_secret) = HMAC(auth_secret, ecdh_secret)
        $prk = hash_hmac('sha256', $shared, $authSecret, true);

        // IKM = HKDF-Expand(PRK_key, "WebPush: info" || 0x00 || ua_public || as_public, 32)
        $ikm = $this->hkdfExpand($prk, "WebPush: info\0" . $clientPublicKeyRaw . $serverPublicRaw, 32);

        // CEK = HKDF-Expand(IKM, "Content-Encoding: aes128gcm" || 0x01, 16)
        $contentEncryptionKey = $this->hkdfExpand($ikm, "Content-Encoding: aes128gcm" . "\x01", 16);

        // NONCE = HKDF-Expand(IKM, "Content-Encoding: nonce" || ua_public || as_public, 12)
        $nonce = $this->hkdfExpand($ikm, "Content-Encoding: nonce" . $clientPublicKeyRaw . $serverPublicRaw, 12);

        $padded = $message . "\x02";
        $tag = '';
        $ciphertext = openssl_encrypt($padded, 'aes-128-gcm', $contentEncryptionKey, OPENSSL_RAW_DATA, $nonce, $tag);

        $salt = random_bytes(16);
        $header = $salt . pack('N', 4096) . chr(strlen($serverPublicRaw)) . $serverPublicRaw;

        return $header . $ciphertext . $tag;
    }

    private function generateEcKey(): array
    {
        $pem = EcKeyGenerator::generatePem();
        $key = openssl_pkey_get_private($pem);
        if (!$key) {
            throw new \RuntimeException('Failed to load generated EC key.');
        }
        $details = openssl_pkey_get_details($key);
        if (!$details || empty($details['ec']['x']) || empty($details['ec']['y'])) {
            throw new \RuntimeException('Failed to read EC key details.');
        }

        // Raw uncompressed P-256 point: 0x04 || X || Y (65 bytes)
        $publicRaw = EcKeyGenerator::publicPoint($details);

        return [$pem, $publicRaw];
    }

    private function deriveSharedSecret(string $clientPublicRaw, string $serverPem): string
    {
        // Build SPKI PEM from raw client public point
        $spkiDer = hex2bin('3059301306072a8648ce3d020106082a8648ce3d030107034200') . $clientPublicRaw;
        $pem = "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode($spkiDer), 64, "\n") . "-----END PUBLIC KEY-----";

        $serverKey = openssl_pkey_get_private($serverPem);
        if (!$serverKey) {
            throw new \RuntimeException('Failed to load server EC private key.');
        }

        $shared = @openssl_pkey_derive($pem, $serverKey);
        if ($shared === false) {
            throw new \RuntimeException('ECDH key derivation failed.');
        }
        return $shared;
    }

    private function hkdfExpand(string $prk, string $info, int $length): string
    {
        $t = '';
        $last = '';
        for ($i = 1; strlen($t) < $length; $i++) {
            $last = hash_hmac('sha256', $last . $info . chr($i), $prk, true);
            $t .= $last;
        }
        return substr($t, 0, $length);
    }

    private function base64Url(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private function base64UrlDecode(string $data): string
    {
        return base64_decode(strtr($data, '-_', '+/'));
    }
}
