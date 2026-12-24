<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class LicenseValidatorService
{
    public function domain(): string
    {
        // Match the full application URL sent by the installer/reference project.
        return rtrim((string) url('/'), '/');
    }

    public function verify(string $purchaseCode, ?string $domain = null): array
    {
        $url = trim((string) config('services.license_validator.url'));
        if ($url === '' || trim($purchaseCode) === '') {
            throw new RuntimeException('License validation is not configured.');
        }

        $response = Http::acceptJson()
            ->connectTimeout((int) config('services.license_validator.connect_timeout', 5))
            ->timeout((int) config('services.license_validator.timeout', 30))
            ->get($url, [
                'purchase_code' => $purchaseCode,
                'domain_url' => $domain ?? $this->domain(),
                'item_id' => config('services.license_validator.item_id'),
            ]);

        $data = $response->json();
        $error = is_array($data) ? $this->normalizeErrorFlag($data['error'] ?? null) : null;

        if (! $response->successful() || ! is_array($data) || $error === null) {
            throw new RuntimeException('The license validator returned an unexpected response.');
        }

        // The current provider returns 0/1, while older compatible validators
        // returned false/true. Keep one boolean contract inside this app.
        $data['error'] = $error;

        // Successful replies must identify the code/product that was checked,
        // matching the reference validator contract. Error replies may omit them.
        if ($data['error'] === false && (
            ! is_string($data['purchase_code'] ?? null)
            || strcasecmp(trim($data['purchase_code']), trim($purchaseCode)) !== 0
            || (string) ($data['item_id'] ?? '') !== (string) config('services.license_validator.item_id')
            || ! isset($data['token'], $data['username'])
        )) {
            throw new RuntimeException('The license validator returned an invalid verification response.');
        }

        if (is_string($data['purchase_code'] ?? null)) {
            $data['purchase_code'] = mb_strtoupper(trim($data['purchase_code']));
        }

        if (isset($data['message']) && ! is_string($data['message'])) {
            throw new RuntimeException('The license validator returned an invalid message.');
        }
        $data['message'] ??= $data['error'] ? 'License validation failed.' : 'License validated.';

        return $data;
    }

    private function normalizeErrorFlag(mixed $value): ?bool
    {
        if (is_bool($value)) {
            return $value;
        }

        if (is_int($value) && in_array($value, [0, 1], true)) {
            return $value === 1;
        }

        if (is_string($value)) {
            return match (mb_strtolower(trim($value))) {
                '0', 'false' => false,
                '1', 'true' => true,
                default => null,
            };
        }

        return null;
    }
}
