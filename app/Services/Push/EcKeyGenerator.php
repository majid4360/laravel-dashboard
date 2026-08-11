<?php

namespace App\Services\Push;

use RuntimeException;

class EcKeyGenerator
{
    /**
     * Generate a P-256 EC private key in PEM format.
     *
     * Uses PHP's OpenSSL when available, otherwise falls back to the
     * "openssl" CLI (some Windows PHP builds ship a broken OpenSSL that
     * cannot generate keys).
     */
    public static function generatePem(): string
    {
        $key = @openssl_pkey_new([
            'private_key_type' => OPENSSL_KEYTYPE_EC,
            'curve_name' => 'prime256v1',
        ]);

        if ($key) {
            openssl_pkey_export($key, $pem);
            return $pem;
        }

        return self::generateViaCli();
    }

    /**
     * Normalize an EC key component to raw bytes.
     *
     * PHP < 8.4 returns hex strings ("..."); PHP >= 8.4 returns raw binary.
     */
    public static function rawCoordinate(string $value): string
    {
        return (ctype_xdigit($value) && strlen($value) === 64) ? hex2bin($value) : $value;
    }

    /**
     * Build the raw uncompressed P-256 point (0x04 || X || Y) from key details.
     */
    public static function publicPoint(array $details): string
    {
        return "\x04" . self::rawCoordinate($details['ec']['x']) . self::rawCoordinate($details['ec']['y']);
    }

    /**
     * Extract the raw private scalar ("d") from key details.
     */
    public static function privateScalar(array $details): string
    {
        return self::rawCoordinate($details['ec']['d']);
    }

    private static function generateViaCli(): string
    {
        $binary = self::findBinary();
        if (!$binary) {
            throw new RuntimeException('Unable to generate an EC key: PHP OpenSSL keygen is unavailable and the "openssl" CLI was not found.');
        }

        $tmp = tempnam(sys_get_temp_dir(), 'ec_');
        if ($tmp === false) {
            throw new RuntimeException('Unable to create a temporary file for key generation.');
        }

        $command = escapeshellarg($binary)
            . ' genpkey -algorithm EC -pkeyopt ec_paramgen_curve:P-256'
            . ' -out ' . escapeshellarg($tmp);

        $output = [];
        $code = 0;
        exec($command . ' 2>&1', $output, $code);

        if ($code !== 0) {
            @unlink($tmp);
            throw new RuntimeException('OpenSSL CLI key generation failed: ' . trim(implode("\n", $output)));
        }

        $pem = file_get_contents($tmp);
        @unlink($tmp);

        if (!$pem || !openssl_pkey_get_private($pem)) {
            throw new RuntimeException('The generated EC key could not be loaded.');
        }

        return $pem;
    }

    private static function findBinary(): ?string
    {
        $candidates = PHP_OS_FAMILY === 'Windows'
            ? [
                'C:\xampp\apache\bin\openssl.exe',
                'C:\Program Files\OpenSSL-Win64\bin\openssl.exe',
                'C:\OpenSSL\bin\openssl.exe',
            ]
            : [
                '/usr/bin/openssl',
                '/usr/local/bin/openssl',
                '/opt/homebrew/bin/openssl',
            ];

        foreach ($candidates as $candidate) {
            if (is_executable($candidate)) {
                return $candidate;
            }
        }

        $which = PHP_OS_FAMILY === 'Windows' ? 'where openssl' : 'command -v openssl';
        $output = [];
        exec($which . ' 2>&1', $output, $code);
        if ($code === 0 && !empty($output[0])) {
            return trim($output[0]);
        }

        return null;
    }
}
