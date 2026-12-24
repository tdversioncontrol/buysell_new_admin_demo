<?php

namespace App\Http\Controllers;

use App\Services\LicenseValidatorService;
use dacoto\EnvSet\Facades\EnvSet;
use dacoto\LaravelWizardInstaller\Controllers\InstallFolderController;
use dacoto\LaravelWizardInstaller\Controllers\InstallServerController;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Routing\Controller;

class InstallerController extends Controller {
    public function purchaseCodeIndex() {
        if (!(new InstallServerController())->check() || !(new InstallFolderController())->check()) {
            return redirect()->route('LaravelWizardInstaller::install.folders');
        }
        return view('vendor.installer.steps.purchase-code');
    }


    public function checkPurchaseCode(Request $request) {
        try {
            $request->validate(['purchase_code' => 'required|string|max:255|regex:/^[^\r\n]+$/']);
            $response = app(LicenseValidatorService::class)->verify($request->input('purchase_code'));
            if ($response['error']) {
                return view('installer::steps.purchase-code', ['error' => $response['message'] ?? 'License validation failed.']);
            }

            EnvSet::setKey('APPSECRET', $response['purchase_code'] ?? mb_strtoupper(trim($request->input('purchase_code'))));
            EnvSet::save();
            Artisan::call('config:clear');
            return redirect()->route('install.php-function.index');
        } catch (Exception $e) {
            $values = [
                'purchase_code' => $request->get("purchase_code"),
            ];
            return view('vendor.installer.steps.purchase-code', ['values' => $values, 'error' => $e->getMessage()]);
        }
    }

    public function phpFunctionIndex() {
        if (!(new InstallServerController())->check() || !(new InstallFolderController())->check()) {
            return redirect()->route('LaravelWizardInstaller::install.purchase_code');
        }
        return view('vendor.installer.steps.symlink_basedir_check', [
            'result' => $this->checkSymlink(),
            'baseDir' =>$this->checkBaseDir(),
            'procOpen' => $this->checkProcOpen()
        ]);
    }

    public function checkSymlink(): bool
    {
        return function_exists('symlink');
    }
    public function checkProcOpen(): bool
    {
        return function_exists('proc_open');
    }
    public function checkBaseDir(): bool
    {
        $openBaseDir = ini_get('open_basedir');
        if ($openBaseDir) {
            return false;
        }
        return true;
    }

}
