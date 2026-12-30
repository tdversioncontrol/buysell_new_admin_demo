<?php

namespace App\Http\Controllers;

use App\Services\LicenseRenewalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class LicenseExtensionController extends Controller
{
    public function listPlans(LicenseRenewalService $renewal): JsonResponse
    {
        try {
            $plans = $renewal->plans();
        } catch (RuntimeException $exception) {
            Log::warning('Loading license renewal plans failed.', ['error' => $exception->getMessage()]);

            return response()->json(['message' => $exception->getMessage()], 502);
        }

        return response()->json(['data' => $plans])->header('Cache-Control', 'no-store');
    }

    public function createOrder(Request $request, LicenseRenewalService $renewal): JsonResponse
    {
        $validated = $request->validate([
            'plan_id' => ['required', 'integer', 'min:1'],
        ]);

        try {
            $order = $renewal->createOrder((int) $validated['plan_id']);
        } catch (RuntimeException $exception) {
            Log::warning('License renewal order creation failed.', ['error' => $exception->getMessage()]);

            return response()->json(['message' => $exception->getMessage()], 502);
        }

        return response()->json($order)->header('Cache-Control', 'no-store');
    }

    public function confirmPayment(Request $request, LicenseRenewalService $renewal): JsonResponse
    {
        $validated = $request->validate([
            'plan_id' => ['required', 'integer', 'min:1'],
            'razorpay_order_id' => ['required', 'string', 'max:64', 'regex:/^order_[A-Za-z0-9]+$/'],
            'razorpay_payment_id' => ['required', 'string', 'max:64', 'regex:/^pay_[A-Za-z0-9]+$/'],
            'razorpay_signature' => ['required', 'string', 'size:64', 'regex:/^[a-fA-F0-9]{64}$/'],
        ]);

        try {
            $result = $renewal->verifyPayment((int) $validated['plan_id'], $validated);
        } catch (RuntimeException $exception) {
            Log::warning('License renewal payment verification failed.', [
                'order_id' => $validated['razorpay_order_id'],
                'error' => $exception->getMessage(),
            ]);

            return response()->json(['message' => $exception->getMessage()], 422);
        }

        // The dashboard warning is stored at login time. Once the license
        // server confirms renewal, remove that stale session state before the
        // browser returns to the dashboard.
        $request->session()->forget(['license_warning', 'license_renewal_available']);

        return response()->json([
            'message' => (string) ($result['message'] ?? 'Payment received. Your license has been renewed.'),
            'redirect' => $request->user() ? route('admin.dashboard') : route('login'),
        ])->header('Cache-Control', 'no-store');
    }
}
