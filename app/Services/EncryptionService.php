<?php

namespace App\Services;

class EncryptionService
{
    public function encrypt(array $ballots, string $aesKey): string
    {
        $payload = json_encode($ballots);
        $iv = random_bytes(12);

        $ciphertext = openssl_encrypt(
            $payload,
            'aes-256-gcm',
            hex2bin($aesKey),
            OPENSSL_RAW_DATA,
            $iv,
            $tag,
        );

        if ($ciphertext === false) {
            throw new \RuntimeException('Failed to encrypt payload');
        }

        return base64_encode($iv.$ciphertext.$tag);
    }

    public function computeChecksum(string $payload): string
    {
        return hash('sha256', $payload);
    }

    public function validateChecksum(string $payload, string $expectedChecksum): bool
    {
        $computed = hash('sha256', $payload);

        return hash_equals($computed, $expectedChecksum);
    }

    public function generateAesKey(): string
    {
        return bin2hex(random_bytes(32));
    }

    public function chunkPayload(string $data, int $chunkSize = 524288): array
    {
        $chunks = [];
        $total = strlen($data);

        for ($i = 0; $i < $total; $i += $chunkSize) {
            $chunks[] = substr($data, $i, $chunkSize);
        }

        return $chunks;
    }
}
