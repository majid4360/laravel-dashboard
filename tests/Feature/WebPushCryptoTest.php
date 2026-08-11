<?php

namespace Tests\Feature;

use App\Services\Push\Drivers\WebPushDriver;
use App\Services\Push\EcKeyGenerator;
use Tests\TestCase;

class WebPushCryptoTest extends TestCase
{
    public function test_ec_key_generator_produces_loadable_p256_key(): void
    {
        $pem = EcKeyGenerator::generatePem();
        $this->assertStringContainsString('BEGIN PRIVATE KEY', $pem);

        $key = openssl_pkey_get_private($pem);
        $this->assertNotFalse($key);

        $details = openssl_pkey_get_details($key);
        $this->assertSame('prime256v1', $details['ec']['curve_name']);
        $this->assertSame(32, strlen(EcKeyGenerator::privateScalar($details)));

        // raw public point must be the uncompressed P-256 point (65 bytes, 0x04)
        $point = EcKeyGenerator::publicPoint($details);
        $this->assertSame(65, strlen($point));
        $this->assertSame("\x04", $point[0]);
    }

    public function test_web_push_encryption_round_trips_per_rfc8291(): void
    {
        // Simulate the client (subscriber): generate its own P-256 keypair + auth secret.
        $clientPem = EcKeyGenerator::generatePem();
        $clientKey = openssl_pkey_get_private($clientPem);
        $clientDetails = openssl_pkey_get_details($clientKey);
        $clientPublicRaw = EcKeyGenerator::publicPoint($clientDetails);
        $auth = random_bytes(16);

        $payload = [
            'title' => 'Hello',
            'body' => 'Web Push works',
            'url' => '/shop',
            'actions' => [['action' => 'open', 'title' => 'Open', 'url' => '/shop']],
            'data' => ['notification_id' => [['id' => 42]]],
        ];

        $driver = new WebPushDriver();
        $encrypted = $this->invokeEncryptPayload(
            $driver,
            $payload,
            $this->base64Url($clientPublicRaw),
            $this->base64Url($auth),
        );

        // Parse the aes128gcm record: salt(16) || rs(4) || idlen(1) || keyid || ciphertext || tag(16)
        $this->assertGreaterThan(38, strlen($encrypted), 'Encrypted payload too short');
        $idLen = ord($encrypted[20]);
        $this->assertSame(65, $idLen, 'Server key id should be the 65-byte P-256 point');
        $serverPublicRaw = substr($encrypted, 21, $idLen);
        $record = substr($encrypted, 21 + $idLen);
        $ciphertext = substr($record, 0, -16);
        $tag = substr($record, -16);

        // Shared secret from the client's perspective (client private + server public).
        $serverSpki = hex2bin('3059301306072a8648ce3d020106082a8648ce3d030107034200') . $serverPublicRaw;
        $serverPem = "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode($serverSpki), 64, "\n") . "-----END PUBLIC KEY-----";
        $shared = openssl_pkey_derive($serverPem, $clientKey);
        $this->assertNotFalse($shared, 'ECDH derivation failed');

        // RFC 8291 receiver-side key derivation.
        $prk = hash_hmac('sha256', $shared, $auth, true);
        $ikm = $this->hkdfExpand($prk, "WebPush: info\0" . $clientPublicRaw . $serverPublicRaw, 32);
        $cek = $this->hkdfExpand($ikm, "Content-Encoding: aes128gcm\x01", 16);
        $nonce = $this->hkdfExpand($ikm, "Content-Encoding: nonce" . $clientPublicRaw . $serverPublicRaw, 12);

        $plaintext = openssl_decrypt($ciphertext, 'aes-128-gcm', $cek, OPENSSL_RAW_DATA, $nonce, $tag);
        $this->assertNotFalse($plaintext, 'AES-GCM decryption failed');
        $this->assertSame("\x02", substr($plaintext, -1), 'Missing padding delimiter');

        $decoded = json_decode(substr($plaintext, 0, -1), true);
        $this->assertSame($payload['title'], $decoded['title']);
        $this->assertSame($payload['body'], $decoded['body']);
        $this->assertSame($payload['url'], $decoded['url']);
        $this->assertSame($payload['actions'], $decoded['actions']);
        $this->assertSame(42, $decoded['data']['notification_id'][0]['id']);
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

    private function invokeEncryptPayload(WebPushDriver $driver, array $payload, string $clientPublicB64, string $authSecretB64): string
    {
        $method = new \ReflectionMethod($driver, 'encryptPayload');
        return $method->invoke($driver, $payload, $clientPublicB64, $authSecretB64);
    }
}