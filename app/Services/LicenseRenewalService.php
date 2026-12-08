<?php

namespace App\Services;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class LicenseRenewalService
{
    /** @return array<int, array<string, mixed>> */
    public function plans(): array
    {
        $url = trim((string) config('services.license_renewal.plans_url'));

        if ($url === '') {
            throw new RuntimeException('License renewal plans are not configured.');
        }

        try {
            $response = $this->http()->get($url);
        } catch (Throwable $exception) {
            report($exception);
            throw new RuntimeException('Could not reach the license plan service. Please try again.', 0, $exception);
        }

        if ($response->failed()) {
            throw new RuntimeException('The license plan service rejected the request.');
        }

        $body = $this->json($response);
        if (! is_array($body['data'] ?? null)) {
            throw new RuntimeException('The license plan service returned an invalid response.');
        }

        $projectId = $this->projectId();

        $plans = array_values(array_filter($body['data'], static function (mixed $plan) use ($projectId): bool {
            return is_array($plan)
                && filter_var($plan['id'] ?? null, FILTER_VALIDATE_INT) !== false
                && is_string($plan['plan_name'] ?? null)
                && is_numeric($plan['plan_price'] ?? null)
                && filter_var($plan['plan_duration'] ?? null, FILTER_VALIDATE_INT) !== false
                && is_array($plan['project'] ?? null)
                && (int) ($plan['project']['id'] ?? 0) === $projectId;
        }));

        usort($plans, static function (array $left, array $right): int {
            $priceOrder = (float) $left['plan_price'] <=> (float) $right['plan_price'];

            return $priceOrder !== 0
                ? $priceOrder
                : (int) $left['id'] <=> (int) $right['id'];
        });

        return $plans;
    }

    /** @return array<string, mixed> */
    public function createOrder(int $planId): array
    {
        $planExists = collect($this->plans())->contains(
            static fn (array $plan): bool => (int) $plan['id'] === $planId
        );

        if (! $planExists) {
            throw new RuntimeException('The selected renewal plan is not available for this product.');
        }

        $url = trim((string) config('services.license_renewal.order_url'));
        if ($url === '') {
            throw new RuntimeException('License renewal payments are not configured.');
        }

        $body = $this->json($this->post($url, [
            'license_key_hash' => $this->licenseKeyHash(),
            'domain_url' => url('/'),
            'item_id' => (string) config('services.license_validator.item_id'),
            'project_id' => $this->projectId(),
            'plan_id' => $planId,
        ]));
        $checkout = is_array($body['checkout'] ?? null) ? $body['checkout'] : $body;

        $keyId = (string) ($checkout['key_id'] ?? $checkout['key'] ?? '');
        $orderId = (string) ($checkout['order_id'] ?? '');
        $amount = filter_var($checkout['amount'] ?? null, FILTER_VALIDATE_INT);
        $currency = strtoupper((string) ($checkout['currency'] ?? ''));

        if (! str_starts_with($keyId, 'rzp_')
            || ! str_starts_with($orderId, 'order_')
            || $amount === false || $amount < 1
            || ! preg_match('/^[A-Z]{3}$/', $currency)) {
            throw new RuntimeException('The license server returned an invalid Razorpay order.');
        }

        return [
            'key_id' => $keyId,
            'order_id' => $orderId,
            'amount' => $amount,
            'currency' => $currency,
            'name' => (string) ($checkout['name'] ?? config('app.name')),
            'description' => (string) ($checkout['description'] ?? 'License renewal'),
            'image' => (string) ($checkout['image'] ?? ''),
            'prefill' => is_array($checkout['prefill'] ?? null) ? $checkout['prefill'] : [],
        ];
    }

    /** @param array{razorpay_order_id:string, razorpay_payment_id:string, razorpay_signature:string} $payment */
    public function verifyPayment(int $planId, array $payment): array
    {
        $url = trim((string) config('services.license_renewal.verify_url'));
        if ($url === '') {
            throw new RuntimeException('License renewal verification is not configured.');
        }

        $body = $this->json($this->post($url, [
            'license_key_hash' => $this->licenseKeyHash(),
            'domain_url' => url('/'),
            'item_id' => (string) config('services.license_validator.item_id'),
            'project_id' => $this->projectId(),
            'plan_id' => $planId,
            'razorpay_order_id' => $payment['razorpay_order_id'],
            'razorpay_payment_id' => $payment['razorpay_payment_id'],
            'razorpay_signature' => $payment['razorpay_signature'],
        ]));

        $verified = ($body['ok'] ?? false) === true
            || in_array($body['status'] ?? null, ['paid', 'valid', 'renewed'], true);

        if (! $verified) {
            throw new RuntimeException((string) ($body['message'] ?? 'Razorpay could not verify the payment.'));
        }

        return $body;
    }

    private function http(): \Illuminate\Http\Client\PendingRequest
    {
        return Http::acceptJson()
            ->asJson()
            ->connectTimeout((int) config('services.license_renewal.connect_timeout', 5))
            ->timeout((int) config('services.license_renewal.timeout', 15));
    }

    /** @param array<string, mixed> $payload */
    private function post(string $url, array $payload): Response
    {
        try {
            $response = $this->http()->post($url, $payload);
        } catch (Throwable $exception) {
            report($exception);
            throw new RuntimeException('Could not reach the license payment service. Please try again.', 0, $exception);
        }

        if ($response->failed()) {
            $message = $response->json('message');
            throw new RuntimeException(is_string($message) && $message !== ''
                ? $message
                : 'The license payment service rejected the request.');
        }

        return $response;
    }

    /** @return array<string, mixed> */
    private function json(Response $response): array
    {
        $body = $response->json();
        if (! is_array($body)) {
            throw new RuntimeException('The license payment service returned an invalid response.');
        }

        return $body;
    }

    private function projectId(): int
    {
        $projectId = (int) config('services.license_renewal.project_id');
        if ($projectId < 1) {
            throw new RuntimeException('The license renewal project is not configured.');
        }

        return $projectId;
    }

    private function licenseKeyHash(): string
    {
        $licenseKey = trim((string) config('services.license_status.key'));
        if ($licenseKey === '') {
            throw new RuntimeException('This installation has no renewable license.');
        }

        return hash('sha256', $licenseKey);
    }
}
