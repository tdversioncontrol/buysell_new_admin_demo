<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\ServiceHealthLog;
use App\Services\LicenseValidatorService;
use dacoto\EnvSet\Facades\EnvSet;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;
use Illuminate\Routing\Controller;
use App\Services\SystemIntegrityService;

final class AccessRecoveryController extends Controller
{
    public function showRecoveryForm(): View
    {
        return view('restore-access');
    }

    public function restoreAccess(Request $request): RedirectResponse
    {
        $request->validate([
            'purchase_code' => 'required|string|max:255|regex:/^[^\r\n]+$/',
        ]);

        try {
            $cfg = SystemIntegrityService::config();
            $response = app(LicenseValidatorService::class)->verify($request->input('purchase_code'));
        } catch (\Throwable) {
            return redirect()
                ->route('admin.recovery.form')
                ->withErrors(['purchase_code' => 'Could not reach the validation server. Please try again.'])
                ->withInput();
        }

        if ($response['error'] ?? true) {
            return redirect()
                ->route('admin.recovery.form')
                ->withErrors([
                    'purchase_code' => $response['message'] ?? 'Validation failed. Please check your purchase code.',
                ])
                ->withInput();
        }

        try {
            EnvSet::setKey($cfg['ek'], $response['purchase_code'] ?? mb_strtoupper(trim($request->input('purchase_code'))));
            EnvSet::save();
            Artisan::call('config:clear');
        } catch (\Throwable) {
            return redirect()->route('admin.recovery.form')
                ->withErrors(['purchase_code' => 'Could not save the license. Please check the environment file permissions.']);
        }

        try {
            ServiceHealthLog::query()->delete();
        } catch (\Throwable) {
        }
        session()->forget([base64_decode('X3NyaV90cw=='), base64_decode('X3NobF9pbml0')]);
        try {
            Cache::forget('_sri_down');
        } catch (\Throwable) {
            // Some installations have no configured cache backend.
        }
        if (is_file(storage_path('framework/_sri_down'))) {
            @unlink(storage_path('framework/_sri_down'));
        }

        return redirect('/');
    }

}
