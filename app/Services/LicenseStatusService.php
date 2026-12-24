<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class LicenseStatusService
{
    /**
     * Check the locally configured license against the central license server.
     *
     * @return array{valid: bool, status: string, message: string|null, warning: string|null}
     */
    public function check(): array
    {
        $licenseKey = trim((string) config('services.license_status.key'));
        $url = trim((string) config('services.license_status.url'));

        if ($licenseKey === '' || $url === '') {
            return $this->invalid(
                'configuration_error',
                'License validation is not configured. Please contact support.'
            );
        }

        try {
            $response = Http::acceptJson()
                ->asJson()
                ->connectTimeout((int) config('services.license_status.connect_timeout', 5))
                ->timeout((int) config('services.license_status.timeout', 10))
                ->post($url, [
                    'license_key_hash' => hash('sha256', $licenseKey),
                    // Required by the current license server; older servers ignore them.
                    'domain_url' => app(LicenseValidatorService::class)->domain(),
                    'item_id' => (string) config('services.license_validator.item_id'),
                ]);

            if ($response->status() === 404) {
                return $this->invalid('not_found', 'The configured license was not found. Please contact support.');
            }

            if (! $response->successful()) {
                Log::warning('License status API returned an unsuccessful response.', [
                    'status_code' => $response->status(),
                ]);

                return $this->invalid(
                    'unavailable',
                    'The license could not be verified right now. Please try again or contact support.'
                );
            }

            $payload = $response->json();
            $status = is_array($payload) ? ($payload['status'] ?? null) : null;
            $exists = is_array($payload) && ($payload['exists'] ?? false) === true;

            if (! is_string($status) || ! $exists) {
                return $this->invalid('invalid_response', 'The license server returned an invalid response. Please contact support.');
            }

            if (in_array($status, ['active', 'expiring_soon'], true)) {
                $warning = $status === 'expiring_soon' && is_string($payload['warning'] ?? null)
                    ? $payload['warning']
                    : null;

                return [
                    'valid' => true,
                    'status' => $status,
                    'message' => null,
                    'warning' => $warning,
                ];
            }

            $message = match ($status) {
                'expired' => is_string($payload['warning'] ?? null)
                    ? $payload['warning']
                    : 'Your license has expired. Please renew it to use the system.',
                'revoked' => 'This license has been revoked. Please contact support.',
                'not_found' => 'The configured license was not found. Please contact support.',
                default => 'The configured license is not valid. Please contact support.',
            };

            return $this->invalid($status, $message);
        } catch (Throwable $exception) {
            Log::warning('License status API could not be reached.', [
                'exception' => $exception->getMessage(),
            ]);

            return $this->invalid(
                'unavailable',
                'The license server could not be reached. Please try again or contact support.'
            );
        }
    }

    /** @return array{valid: false, status: string, message: string, warning: null} */
    private function invalid(string $status, string $message): array
    {
        return [
            'valid' => false,
            'status' => $status,
            'message' => $message,
            'warning' => null,
        ];
    }
}
