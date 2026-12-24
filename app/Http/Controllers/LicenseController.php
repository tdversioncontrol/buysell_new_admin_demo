<?php

namespace App\Http\Controllers;

use App\Models\ServiceHealthLog;
use App\Services\LicenseValidatorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use RuntimeException;
use Throwable;
use dacoto\EnvSet\Facades\EnvSet;

class LicenseController extends Controller
{
    /**
     * Validate and replace the installed app-wide purchase code.
     *
     * This route is protected by auth + SuperAdminOnly in routes/web.php.
     */
    public function update(Request $request, LicenseValidatorService $licenseValidator): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'purchase_code' => ['required', 'string', 'max:255', 'regex:/^[^\r\n]+$/'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first('purchase_code'),
                'errors' => $validator->errors(),
            ], 422);
        }

        $purchaseCode = trim((string) $request->input('purchase_code'));

        try {
            $validation = $licenseValidator->verify($purchaseCode);
        } catch (RuntimeException $exception) {
            Log::warning('License update could not reach the validator.', [
                'exception' => $exception::class,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'The license validator could not be reached. Please try again.',
            ], 502);
        }

        if (($validation['error'] ?? true) !== false) {
            return response()->json([
                'success' => false,
                'message' => (string) ($validation['message'] ?? 'The purchase code is not valid.'),
                'reason' => $validation['reason'] ?? null,
            ], 422);
        }

        // The provider returns its canonical (uppercase) purchase code. Store
        // that value so later status checks hash the same value as the server.
        $canonicalCode = trim((string) ($validation['purchase_code'] ?? ''));
        if ($canonicalCode === '') {
            return response()->json([
                'success' => false,
                'message' => 'The validator returned an incomplete license response.',
            ], 502);
        }

        try {
            EnvSet::setKey('APPSECRET', $canonicalCode);
            EnvSet::save();
            Artisan::call('config:clear');

            // Make the new key available during this request too. The next
            // request will read it from .env normally.
            config([
                'services.license_validator.key' => $canonicalCode,
                'services.license_status.key' => $canonicalCode,
            ]);

            $this->clearLicenseRuntimeState($request);
        } catch (Throwable $exception) {
            Log::error('License update could not be saved.', [
                'exception' => $exception::class,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'The license could not be saved. Check the environment file permissions.',
            ], 500);
        }

        return response()->json([
            'success' => true,
            'message' => 'License updated successfully.',
            'license' => [
                'status' => $validation['status'] ?? 'valid',
                'item_id' => (string) ($validation['item_id'] ?? config('services.license_validator.item_id')),
                'expires_at' => $validation['expires_at'] ?? null,
                'purchase_code_last_four' => substr($canonicalCode, -4),
            ],
        ]);
    }

    private function clearLicenseRuntimeState(Request $request): void
    {
        try {
            ServiceHealthLog::query()->delete();
        } catch (Throwable) {
            // The table may not exist during an incomplete installation.
        }

        $request->session()->forget([
            '_sri_ts',
            '_shl_init',
            'license_warning',
            'license_renewal_available',
        ]);

        try {
            Cache::forget('_sri_down');
        } catch (Throwable) {
            // Some installations have no configured cache backend.
        }

        $downFile = storage_path('framework/_sri_down');
        if (is_file($downFile)) {
            @unlink($downFile);
        }
    }
}
