<?php

use App\Http\Controllers\OptionLookupController;
use App\Http\Controllers\ConversationController;
use App\Http\Controllers\PromoBannerController;
use App\Http\Controllers\ArticleController;
use App\Http\Controllers\ArticleCategoryController;
use App\Http\Controllers\ListingCategoryController;
use App\Http\Controllers\Controller;
use App\Http\Controllers\CurrencySetupController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\QuickReplyController;
use App\Http\Controllers\ListingFieldController;
use App\Http\Controllers\HelpTopicController;
use App\Http\Controllers\SpotlightController;
use App\Http\Controllers\ContentAssistantController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HomeLayoutController;
use App\Http\Controllers\MediaResizeController;
use App\Http\Controllers\SetupWizardController;
use App\Http\Controllers\ListingController;
use App\Http\Controllers\LocalizationController;
use App\Http\Controllers\LicenseKeyController;
use App\Http\Controllers\LicenseExtensionController;
use App\Http\Controllers\MarketModuleController;
use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\PlanController;
use App\Http\Controllers\Packages\ListingPlanController;
use App\Http\Controllers\Packages\PromotionPlanController;
use App\Http\Controllers\GeoRegionController;
use App\Http\Controllers\ExtensionManagerController;
use App\Http\Controllers\AbuseReasonController;
use App\Http\Controllers\StaffRoleController;
use App\Http\Controllers\SellerReviewController;
use App\Http\Controllers\SeoMetaController;
use App\Http\Controllers\PlatformSettingController;
use App\Http\Controllers\CarouselController;
use App\Http\Controllers\TeamMemberController;
use App\Http\Controllers\AppUpdateController;
use App\Http\Controllers\SafetyTipController;
use App\Http\Controllers\SellerVerificationController;
use App\Http\Controllers\PaymentCallbackController;
use App\Http\Middleware\SuperAdminOnly;
use App\Http\Controllers\Auth\LoginController;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Rap2hpoutre\LaravelLogViewer\LogViewerController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Auth::routes();

// Renewal must remain available on the login screen so an expired installation
// can pay and reactivate without first passing the license gate.
Route::middleware('throttle:10,1')->prefix('license/renewal')->name('admin.license.extend.')->group(function () {
    Route::get('plans', [LicenseExtensionController::class, 'listPlans'])->name('plans');
    Route::post('order', [LicenseExtensionController::class, 'createOrder'])->name('order');
    Route::post('verify', [LicenseExtensionController::class, 'confirmPayment'])->name('verify');
});
Route::post('change-password/send-reset-otp', [DashboardController::class, 'issueResetCode'])->name('admin.account.reset.send-code');
Route::post('change-password/verify-reset-otp', [DashboardController::class, 'confirmResetCode'])->name('admin.account.reset.verify-code');
Route::post('change-password/update-with-otp', [DashboardController::class, 'resetPasswordWithCode'])->name('admin.account.reset.save');
Route::get('forgot-password', [LoginController::class, 'showForgotPasswordForm'])->name('admin.forgot-password');

Route::get('/', static function () {
    if (Auth::user()) {
        return redirect('/home');
    }

    return view('auth.login');
});

Route::get('page/privacy-policy', function (Request $request) {
    $langId = $request->query('lang', 1); // default to English (id=1)

    // Fetch the privacy_policy setting
    $privacySetting = Setting::where('name', 'privacy_policy')->first();

    if (! $privacySetting) {
        return '';
    }

    // Try to get the translation
    $translation = $privacySetting->translations()
        ->where('language_id', $langId)
        ->first();

    $privacyPolicy = $translation->translated_value ?? $privacySetting->value;

    echo htmlspecialchars_decode($privacyPolicy);
})->name('pages.privacy-policy');

Route::get('page/contact-us', function (Request $request) {
    $langId = $request->query('lang', 1);
    $setting = Setting::where('name', 'contact_us')->first();
    if (! $setting) {
        return '';
    }

    $translation = $setting->translations()->where('language_id', $langId)->first();
    $content = $translation->translated_value ?? $setting->value;

    echo htmlspecialchars_decode($content);
})->name('pages.contact-us');

// Terms & Conditions
Route::get('page/terms-conditions', function (Request $request) {
    $langId = $request->query('lang', 1);
    $setting = Setting::where('name', 'terms_conditions')->first();
    if (! $setting) {
        return '';
    }

    $translation = $setting->translations()->where('language_id', $langId)->first();
    $content = $translation->translated_value ?? $setting->value;

    echo htmlspecialchars_decode($content);
})->name('pages.terms-conditions');

// Refund Policy
Route::get('page/refund-policy', function (Request $request) {
    $langId = $request->query('lang', 1);
    $setting = Setting::where('name', 'refund_policy')->first();
    if (! $setting) {
        return '';
    }

    $translation = $setting->translations()->where('language_id', $langId)->first();
    $content = $translation->translated_value ?? $setting->value;

    echo htmlspecialchars_decode($content);
})->name('pages.refund-policy');

Route::group(['prefix' => 'webhook'], static function () {
    Route::post('/stripe', [PaymentCallbackController::class, 'handleStripe']);
    Route::post('/paystack', [PaymentCallbackController::class, 'handlePaystack']);
    Route::post('/razorpay', [PaymentCallbackController::class, 'handleRazorpay']);
    Route::post('/phonePe', [PaymentCallbackController::class, 'handlePhonepe']);
    Route::post('/flutterwave', [PaymentCallbackController::class, 'handleFlutterwave']);
    Route::post('/paypal', [PaymentCallbackController::class, 'handlePaypal'])->name('payments.paypal.webhook');
    Route::post('/paytabs', [PaymentCallbackController::class, 'handlePaytabs'])->name('payments.paytabs.webhook');
    Route::post('/dpo', [PaymentCallbackController::class, 'handleDpo'])->name('payments.dpo.webhook');
    // Generic — shared by every plugin gateway that supports a webhook.
    Route::post('/plugin/{gateway}', [PaymentCallbackController::class, 'handlePlugin'])->name('payments.plugin.webhook');

});

/** Payment gateway callbacks */
// DPO routes
Route::match(['GET', 'POST'], 'response/dpo/success', [PaymentCallbackController::class, 'returnFromDpo'])->name('payments.dpo.return');
Route::match(['GET', 'POST'], 'response/dpo/success/web', [PaymentCallbackController::class, 'showDpoSuccess'])->name('payments.dpo.return.web');
// PayPal routes
Route::match(['GET', 'POST'], 'response/paypal/cancel', [PaymentCallbackController::class, 'cancelFromPaypal'])->name('payments.paypal.cancel');
Route::match(['GET', 'POST'], 'response/paypal/success', [PaymentCallbackController::class, 'returnFromPaypal'])->name('payments.paypal.return');
Route::match(['GET', 'POST'], 'response/paypal/success/web', [PaymentCallbackController::class, 'showPaypalSuccess'])->name('payments.paypal.return.web');
Route::match(['GET', 'POST'], 'response/paypal/cancel/web', [PaymentCallbackController::class, 'showPaypalCancelled'])->name('payments.paypal.cancel.web');
// PhonePe routes
Route::match(['GET', 'POST'], 'response/phonepe/success', [PaymentCallbackController::class, 'returnFromPhonepe'])->name('payments.phonepe.return');
Route::match(['GET', 'POST'], 'response/phonepe/success/web', [PlatformSettingController::class, 'showPhonepeSuccess'])->name('payments.phonepe.return.web');
// PayTabs routes
Route::match(['GET', 'POST'], 'response/paytabs/success', [PaymentCallbackController::class, 'returnFromPaytabs'])->name('payments.paytabs.return');
Route::match(['GET', 'POST'], 'response/paytabs/success/web', [PlatformSettingController::class, 'showPaytabsSuccess'])->name('payments.paytabs.return.web');
// PayStack routes
Route::match(['GET', 'POST'], 'response/paystack/success', [PaymentCallbackController::class, 'returnFromPaystack'])->name('payments.paystack.return');
Route::match(['GET', 'POST'], 'response/paystack/success/web', [PlatformSettingController::class, 'showPaystackSuccess'])->name('payments.paystack.return.web');
// FlutterWave routes
Route::match(['GET', 'POST'], 'response/flutter-wave/success', [PaymentCallbackController::class, 'returnFromFlutterwave'])->name('payments.flutterwave.return');
Route::match(['GET', 'POST'], 'response/flutter-wave/success/web', [PlatformSettingController::class, 'showFlutterwaveSuccess'])->name('payments.flutterwave.return.web');
// Plugin payment gateway return routes — shared by every type=payment
// plugin, not one pair per plugin.
Route::match(['GET', 'POST'], 'response/plugin-payment/success/{paymentTransactionId}', [PaymentCallbackController::class, 'returnFromPlugin'])->name('payments.plugin.return');
Route::match(['GET', 'POST'], 'response/plugin-payment/success/{paymentTransactionId}/web', [PaymentCallbackController::class, 'showPluginSuccess'])->name('payments.plugin.return.web');
Route::match(['GET', 'POST'], 'response/plugin-payment/failed/{paymentTransactionId}', [PaymentCallbackController::class, 'failFromPlugin'])->name('payments.plugin.failed');
Route::match(['GET', 'POST'], 'response/plugin-payment/failed/{paymentTransactionId}/web', [PaymentCallbackController::class, 'showPluginFailure'])->name('payments.plugin.failed.web');
/*************************************************** */

/* Non-Authenticated Common Functions */
Route::group(['prefix' => 'common'], static function () {
    Route::get('/js/lang', [Controller::class, 'serveTranslations'])->name('admin.common.translations');
});
Route::group(['prefix' => 'install'], static function () {
    Route::get('purchase-code', [SetupWizardController::class, 'showLicenseKeyForm'])->name('install.license-key.form');
    Route::post('purchase-code', [SetupWizardController::class, 'verifyLicenseKey'])->name('install.license-key.verify');
    Route::get('php-function', [SetupWizardController::class, 'showPhpChecks'])->name('install.php-checks');
});

Route::group(['middleware' => ['auth', 'language']], static function () {
    /*** Authenticated Common Functions ***/
    Route::group(['prefix' => 'common'], static function () {
        Route::put('/change-row-order', [Controller::class, 'saveRowOrder'])->name('admin.common.row-order.save');
        Route::put('/change-status', [Controller::class, 'toggleStatus'])->name('admin.common.status.toggle');
    });

    /*** Home Module : START ***/
    Route::get('/home', [DashboardController::class, 'index'])->name('admin.dashboard');
    Route::get('/home/recent-ads', [DashboardController::class, 'listRecentListings'])->name('admin.dashboard.recent-listings');
    Route::get('/home/recent-reports', [DashboardController::class, 'listRecentReports'])->name('admin.dashboard.recent-reports');
    Route::get('/home/top-customers', [DashboardController::class, 'listTopCustomers'])->name('admin.dashboard.top-customers');
    Route::get('/home/most-viewed', [DashboardController::class, 'listMostViewed'])->name('admin.dashboard.most-viewed');
    Route::get('change-password', [DashboardController::class, 'showPasswordForm'])->name('admin.account.password');
    Route::post('change-password', [DashboardController::class, 'savePassword'])->name('admin.account.password.save');

    Route::get('change-profile', [DashboardController::class, 'showProfileForm'])->name('admin.account.profile');
    Route::post('change-profile', [DashboardController::class, 'saveProfile'])->name('admin.account.profile.save');
    /*** Home Module : END ***/

    /*** Category Module : START ***/
    Route::group(['prefix' => 'category'], static function () {
        // Bulk operations routes must come BEFORE resource route to avoid route conflicts
        Route::get('/bulk-upload', [ListingCategoryController::class, 'showImportForm'])->name('admin.categories.import');
        Route::post('/bulk-upload', [ListingCategoryController::class, 'importCategories'])->name('admin.categories.import.process');
        Route::get('/bulk-upload/example', [ListingCategoryController::class, 'downloadImportTemplate'])->name('admin.categories.import.template');
        Route::post('/bulk-upload/gallery/upload', [ListingCategoryController::class, 'storeGalleryImage'])->name('admin.categories.gallery.store');
        Route::get('/bulk-upload/gallery/list', [ListingCategoryController::class, 'listGalleryImages'])->name('admin.categories.gallery.list');
        Route::get('/bulk-update', [ListingCategoryController::class, 'showBulkEditForm'])->name('admin.categories.bulk-edit');
        Route::get('/bulk-update/download', [ListingCategoryController::class, 'exportCategories'])->name('admin.categories.bulk-edit.export');
        Route::post('/bulk-update', [ListingCategoryController::class, 'applyBulkEdit'])->name('admin.categories.bulk-edit.process');
        Route::get('/categories/order', [ListingCategoryController::class, 'showSortPage'])->name('admin.categories.sort');
        Route::post('categories/change-order', [ListingCategoryController::class, 'saveSortOrder'])->name('admin.categories.sort.save');
        Route::get('/{id}/subcategories', [ListingCategoryController::class, 'listSubcategories'])->name('admin.categories.subcategories');
        Route::get('/{id}/custom-fields', [ListingCategoryController::class, 'showCustomFields'])->name('admin.categories.custom-fields');
        Route::get('/{id}/custom-fields/show', [ListingCategoryController::class, 'listCustomFields'])->name('admin.categories.custom-fields.list');
        Route::delete('/{id}/custom-fields/{customFieldID}/delete', [ListingCategoryController::class, 'detachCustomField'])->name('admin.categories.custom-fields.detach');
        Route::get('/{id}/sub-category/change-order', [ListingCategoryController::class, 'showSubcategorySortPage'])->name('admin.categories.subcategories.sort');
    });
    Route::resource('category', ListingCategoryController::class)->names('admin.categories');
    /*** Category Module : END ***/

    /*** Chat Template Module : START ***/
    Route::resource('chat-templates', QuickReplyController::class)->names('admin.quick-replies');
    /*** Chat Template Module : END ***/

    /*** Custom Field Module : START ***/
    Route::group(['prefix' => 'custom-fields'], static function () {
        Route::post('/{id}/value/add', [ListingFieldController::class, 'storeFieldValue'])->name('admin.listing-fields.values.store');
        Route::get('/{id}/value/show', [ListingFieldController::class, 'listFieldValues'])->name('admin.listing-fields.values.list');
        Route::put('/{id}/value/edit', [ListingFieldController::class, 'changeFieldValue'])->name('admin.listing-fields.values.update');
        Route::delete('/{id}/value/{value}/delete', [ListingFieldController::class, 'removeFieldValue'])->name('admin.listing-fields.values.remove');
        Route::get('/bulk-upload', [ListingFieldController::class, 'showImportForm'])->name('admin.listing-fields.import');
        Route::post('/bulk-upload', [ListingFieldController::class, 'importFields'])->name('admin.listing-fields.import.process');
        Route::get('/bulk-upload/example', [ListingFieldController::class, 'downloadImportTemplate'])->name('admin.listing-fields.import.template');
        Route::get('/bulk-upload/instructions-pdf', [ListingFieldController::class, 'downloadImportGuide'])->name('admin.listing-fields.import.guide');
        Route::post('/bulk-upload/gallery/upload', [ListingFieldController::class, 'storeGalleryImage'])->name('admin.listing-fields.gallery.store');
        Route::get('/bulk-upload/gallery/list', [ListingFieldController::class, 'listGalleryImages'])->name('admin.listing-fields.gallery.list');
        Route::get('/bulk-update', [ListingFieldController::class, 'showBulkEditForm'])->name('admin.listing-fields.bulk-edit');
        Route::get('/bulk-update/download', [ListingFieldController::class, 'exportFields'])->name('admin.listing-fields.bulk-edit.export');
        Route::post('/bulk-update', [ListingFieldController::class, 'applyBulkEdit'])->name('admin.listing-fields.bulk-edit.process');
    });
    Route::resource('custom-fields', ListingFieldController::class)->names('admin.listing-fields');
    /*** Custom Field Module : END ***/

    /* NOTE : Improve this mess of routes */

    /** Verification Field Routes */
    Route::group(['prefix' => 'verification-field'], static function () {
        Route::get('/', [SellerVerificationController::class, 'showFields'])->name('admin.seller-verifications.fields.index');
        Route::get('/list', [SellerVerificationController::class, 'listFields'])->name('admin.seller-verifications.fields.list');
        Route::get('/{id}/edit', [SellerVerificationController::class, 'edit'])->name('admin.seller-verifications.fields.edit');
        Route::put('/{id}', [SellerVerificationController::class, 'update'])->name('admin.seller-verifications.fields.update');
        Route::delete('/{id}/delete', [SellerVerificationController::class, 'destroy'])->name('admin.seller-verifications.fields.remove');
    });

    /** Seller Verification Routes */
    Route::group(['prefix' => 'seller-verification'], static function () {
        Route::put('/{id}/approval', [SellerVerificationController::class, 'reviewSeller'])->name('admin.seller-verifications.review');
        Route::get('/verification-requests', [SellerVerificationController::class, 'show'])->name('admin.seller-verifications.requests.list');
        Route::get('/verification-details/{id}', [SellerVerificationController::class, 'showRequestDetails']);
        Route::put('/seller-verification/status-change', [SellerVerificationController::class, 'updateStatus'])->name('admin.seller-verifications.status');
        Route::post('/{id}/value/add', [SellerVerificationController::class, 'storeFieldValue'])->name('admin.seller-verifications.values.store');
        Route::get('/{id}/value/show', [SellerVerificationController::class, 'listFieldValues'])->name('admin.seller-verifications.values.list');
        Route::put('/{id}/value/edit', [SellerVerificationController::class, 'changeFieldValue'])->name('admin.seller-verifications.values.update');
        Route::delete('/{id}/value/{value}/delete', [SellerVerificationController::class, 'removeFieldValue'])->name('admin.seller-verifications.values.remove');
    });
    Route::resource('seller-verification', SellerVerificationController::class)->names('admin.seller-verifications');

    /*** Item Module : START ***/
    Route::group(['prefix' => 'advertisement'], static function () {
        Route::post('/approval', [ListingController::class, 'reviewListing'])->name('admin.listings.review');
        Route::post('/bulk-approval', [ListingController::class, 'reviewListingsInBulk'])->name('admin.listings.review.bulk');
        Route::get('/{id}/edit', [ListingController::class, 'showEditForm'])->name('admin.listings.edit');
    });
    Route::get('/get-custom-fields/{categoryId}', [ListingController::class, 'loadCustomFields']);
    Route::resource('advertisement', ListingController::class)->except(['edit'])->names('admin.listings');
    Route::get('item/create', [ListingController::class, 'create'])->name('admin.listings.new');
    Route::get('item/states/search', [ListingController::class, 'findStates'])->name('admin.listings.states.search');
    Route::get('item/cities/search', [ListingController::class, 'findCities'])->name('admin.listings.cities.search');
    Route::get('/get-parent-categories', [ListingController::class, 'listParentCategories'])->name('admin.listings.categories.parents');
    Route::get('/get-subcategories', [ListingController::class, 'listSubcategories'])->name('admin.listings.categories.children');
    /*** Item Module : END ***/

    /*** Admin Chat Module : START ***/
    Route::group(['prefix' => 'admin-chat'], static function () {
        Route::get('/', [ConversationController::class, 'index'])->name('admin.conversations.index');
        Route::get('/products', [ConversationController::class, 'listChatListings'])->name('admin.conversations.listings');
        Route::get('/chat-list', [ConversationController::class, 'listConversations'])->name('admin.conversations.list');
        Route::get('/messages', [ConversationController::class, 'listMessages'])->name('admin.conversations.messages');
        Route::get('/link-preview', [ConversationController::class, 'showLinkPreview'])->name('admin.conversations.link-preview');
        Route::post('/send-message', [ConversationController::class, 'postMessage'])->name('admin.conversations.messages.send');
        Route::post('/send-offer', [ConversationController::class, 'postOffer'])->name('admin.conversations.offers.send');
        Route::post('/register-fcm-token', [ConversationController::class, 'storeFcmToken'])->name('admin.conversations.push-token.store');
        Route::post('/delete-chat', [ConversationController::class, 'removeConversation'])->name('admin.conversations.remove');
        Route::post('/delete-messages', [ConversationController::class, 'removeMessages'])->name('admin.conversations.messages.remove');
        Route::post('/block-user', [ConversationController::class, 'blockMember'])->name('admin.conversations.members.block');
        Route::post('/unblock-user', [ConversationController::class, 'unblockMember'])->name('admin.conversations.members.unblock');
    });
    /*** Admin Chat Module : END ***/

    Route::resource('seller-review', SellerReviewController::class)->names('admin.seller-reviews');
    Route::group(['prefix' => 'review-report', 'as' => 'admin.review-reports.'], static function () {
        Route::get('/', [SellerReviewController::class, 'showReviewReports'])->name('index');
        Route::get('/show', [SellerReviewController::class, 'listReviewReports'])->name('show');
    });

    /*** Setting Module : START ***/
    Route::group(['prefix' => 'settings'], static function () {
        Route::get('/', [PlatformSettingController::class, 'index'])->name('admin.preferences.index');
        Route::post('/store', [PlatformSettingController::class, 'store'])->name('admin.preferences.save');
        Route::get('image-cache/stats', [PlatformSettingController::class, 'showImageCacheStats'])->name('admin.preferences.image-cache.stats');
        Route::post('image-cache/clear', [PlatformSettingController::class, 'flushImageCache'])->name('admin.preferences.image-cache.flush');

        Route::get('system', [PlatformSettingController::class, 'showPage'])->name('admin.preferences.general');
        Route::get('about-us', [PlatformSettingController::class, 'showPage'])->name('admin.preferences.about-us');
        Route::get('privacy-policy', [PlatformSettingController::class, 'showPage'])->name('admin.preferences.privacy-policy');
        Route::get('contact-us', [PlatformSettingController::class, 'showPage'])->name('admin.preferences.contact-us');
        Route::get('terms-conditions', [PlatformSettingController::class, 'showPage'])->name('admin.preferences.terms-conditions');

        Route::get('firebase', [PlatformSettingController::class, 'showPage'])->name('admin.preferences.firebase');
        Route::post('firebase/update', [PlatformSettingController::class, 'saveFirebase'])->name('admin.preferences.firebase.save');

        Route::get('payment-gateway', [PlatformSettingController::class, 'showPaymentGateways'])->name('admin.preferences.payment-gateway');
        Route::post('payment-gateway', [PlatformSettingController::class, 'savePaymentGateways'])->name('admin.preferences.payment-gateway.save');
        Route::get('language', [PlatformSettingController::class, 'showPage'])->name('admin.preferences.language');
        Route::get('default-currency', [PlatformSettingController::class, 'showPage'])->name('admin.preferences.default-currency');
        Route::get('admob', [PlatformSettingController::class, 'showPage'])->name('admin.preferences.admob');
        Route::get('adsense', [PlatformSettingController::class, 'showPage'])->name('admin.preferences.adsense');
        Route::get('/system-status', [PlatformSettingController::class, 'showSystemStatus'])->name('admin.preferences.system-status');
        Route::post('/toggle-storage-link', [PlatformSettingController::class, 'switchStorageLink'])->name('admin.preferences.storage-link.toggle');
        Route::get('error-logs', [LogViewerController::class, 'index'])->name('admin.preferences.error-logs');
        Route::get('seo-setting', [PlatformSettingController::class, 'showPage'])->name('admin.preferences.seo');
        Route::get('file-manager', [PlatformSettingController::class, 'showPage'])->name('admin.preferences.file-manager');
        Route::get('web-settings', [PlatformSettingController::class, 'showPage'])->name('admin.preferences.website');
        Route::get('notification-setting', [PlatformSettingController::class, 'showPage'])->name('admin.preferences.notifications');
        Route::get('login-method', [PlatformSettingController::class, 'showPage'])->name('admin.preferences.login-method');
        Route::post('file-manager-store', [PlatformSettingController::class, 'saveFileManager'])->name('admin.preferences.file-manager.save');
        Route::get('manage-bank-account-details', [PlatformSettingController::class, 'showPage'])->name('admin.preferences.bank-details');
        Route::get('refund-policy', [PlatformSettingController::class, 'showPage'])->name('admin.preferences.refund-policy');
        Route::get('dummy-data', [PlatformSettingController::class, 'showDemoData'])->name('admin.preferences.demo-data');
        Route::get('watermark-settings', [PlatformSettingController::class, 'showPage'])->name('admin.preferences.watermark');
        Route::get('refer-earn', [PlatformSettingController::class, 'showPage'])->name('admin.preferences.refer-earn');
        Route::post('dummy-data/import', [PlatformSettingController::class, 'loadDemoData'])->name('admin.preferences.demo-data.load');
        Route::post('dummy-data/delete', [PlatformSettingController::class, 'purgeDemoData'])->name('admin.preferences.demo-data.purge');
        Route::post('watermark-settings/store', [PlatformSettingController::class, 'saveWatermark'])->name('admin.preferences.watermark.save');
        Route::get('email-templates', [PlatformSettingController::class, 'showEmailTemplates'])->name('admin.preferences.email-templates');
        Route::get('email-templates/list', [PlatformSettingController::class, 'listEmailTemplates'])->name('admin.preferences.email-templates.list');
        Route::get('email-templates/{template}/edit', [PlatformSettingController::class, 'editEmailTemplate'])->name('admin.preferences.email-templates.edit');
        Route::post('email-templates/{template}/store', [PlatformSettingController::class, 'saveEmailTemplate'])->name('admin.preferences.email-templates.save');
        Route::get('gemini-settings', [PlatformSettingController::class, 'showPage'])->name('admin.preferences.gemini');
        Route::post('gemini-settings/store', [PlatformSettingController::class, 'saveGemini'])->name('admin.preferences.gemini.save');
        Route::post('gemini-settings/clear-cache', [PlatformSettingController::class, 'flushGeminiCache'])->name('admin.preferences.gemini.flush-cache');
        Route::post('gemini-settings/fetch-models', [PlatformSettingController::class, 'listGeminiModels'])->name('admin.preferences.gemini.models');
        Route::get('reel-settings', [PlatformSettingController::class, 'showPage'])->name('admin.preferences.reels');
        Route::post('reel-settings/store', [PlatformSettingController::class, 'saveReels'])->name('admin.preferences.reels.save');
    });
    Route::group(['prefix' => 'system-update'], static function () {
        Route::get('/', [AppUpdateController::class, 'index'])->name('admin.app-update.index');
        Route::post('/', [AppUpdateController::class, 'update'])->name('admin.app-update.run');
    });
    Route::get('reset-purchase-code', [AppUpdateController::class, 'clearLicenseKey'])->name('admin.app-update.clear-license-key');
    Route::post('license/update', [LicenseKeyController::class, 'update'])
        ->middleware(SuperAdminOnly::class)
        ->name('admin.license.save');
    /*** Setting Module : END ***/

    /*** Plugin Manager : START ***/
    Route::group(['prefix' => 'plugin-manager'], static function () {
        Route::get('/', [ExtensionManagerController::class, 'index'])->name('admin.extensions.index');
        Route::get('installed', [ExtensionManagerController::class, 'listInstalled'])->name('admin.extensions.installed');
        Route::get('install/{slug?}', [ExtensionManagerController::class, 'showInstallForm'])->name('admin.extensions.install-form');
        Route::post('install', [ExtensionManagerController::class, 'install'])->name('admin.extensions.install');
        Route::post('{slug}/toggle', [ExtensionManagerController::class, 'switchEnabled'])->name('admin.extensions.toggle');
        Route::get('{slug}/update', [ExtensionManagerController::class, 'showUpdateForm'])->name('admin.extensions.update-form');
        Route::post('{slug}/update', [ExtensionManagerController::class, 'update'])->name('admin.extensions.update');
        Route::post('refresh-catalog', [ExtensionManagerController::class, 'reloadCatalog'])
            ->middleware('throttle:5,60')
            ->name('admin.extensions.refresh-catalog');
    });
    /*** Plugin Manager : END ***/

    /*** Modules : START ***/
    Route::group(['prefix' => 'modules'], static function () {
        Route::get('/', [MarketModuleController::class, 'index'])->name('admin.market-modules.index');
        Route::get('{module}/edit', [MarketModuleController::class, 'edit'])->name('admin.market-modules.edit');
        Route::put('{module}', [MarketModuleController::class, 'update'])->name('admin.market-modules.update');
        Route::delete('{module}', [MarketModuleController::class, 'destroy'])->name('admin.market-modules.destroy');
    });
    // Deliberately no create/store route — modules are install-only
    // (seeded core migration, or a future plugin install). The absent
    // route IS the enforcement.
    /*** Modules : END ***/

    /*** Gemini AI Generation : START ***/
    Route::post('gemini/generate-description', [ContentAssistantController::class, 'writeDescription'])->name('admin.assistant.describe');
    Route::post('gemini/generate-meta', [ContentAssistantController::class, 'writeMetaDetails'])->name('admin.assistant.meta');
    Route::post('gemini/auto-translate', [ContentAssistantController::class, 'translateContent'])->name('admin.assistant.translate');
    /*** Gemini AI Generation : END ***/

    /*** Language Module : START ***/
    Route::group(['prefix' => 'language'], static function () {
        Route::get('set-language/{lang}', [LocalizationController::class, 'switchLanguage'])->name('admin.languages.switch');
        Route::put('/language/update/{id}/{type}', [LocalizationController::class, 'saveTranslations'])->name('admin.languages.translations.save');
        Route::get('languageedit/{id}/{type}', [LocalizationController::class, 'showTranslationEditor'])->name('admin.languages.translations.edit');
    });
    Route::post('/language/set-default', [LocalizationController::class, 'saveDefaultLanguage'])
        ->name('admin.languages.set-default');
    Route::resource('language', LocalizationController::class)->names('admin.languages');
    Route::get('language/{id}/download/{type}', [LocalizationController::class, 'downloadTranslations'])->name('admin.languages.download');

    /*** Language Module : END ***/

    Route::resource('seo-setting', SeoMetaController::class)->names('admin.seo-entries');

    /*** User Module : START ***/
    Route::group(['prefix' => 'staff'], static function () {
        Route::put('/{id}/change-password', [TeamMemberController::class, 'resetPassword'])->name('admin.team.reset-password');
    });
    Route::resource('staff', TeamMemberController::class)->names('admin.team');

    /*** User Module : END ***/

    /*** Customer Module : START ***/
    Route::group(['prefix' => 'customer'], static function () {
        Route::post('/assign-package', [MemberController::class, 'assignPlan'])->name('admin.members.assign-plan');
        Route::get('/active-packages', [MemberController::class, 'listActivePlans'])->name('admin.members.active-plans');
        Route::post('/cancel-package', [MemberController::class, 'cancelPlan'])->name('admin.members.cancel-plan');
    });
    Route::resource('customer', MemberController::class)->names('admin.members');

    /*** Customer Module : END ***/

    /*** Admin Lookups : START ***/
    // Shared category / item sources for admin form dropdowns — see OptionLookupController for callers.
    Route::group(['prefix' => 'lookup', 'as' => 'admin.options.'], static function () {
        Route::get('items', [OptionLookupController::class, 'listListings'])->name('listings');
        Route::get('categories', [OptionLookupController::class, 'listCategories'])->name('categories');
    });
    /*** Admin Lookups : END ***/

    /*** Slider Module : START ***/
    // Replaced by lookup.items + client-side category filtering (Slider create). Commented out during the lookup consolidation; delete together with CarouselController::loadTargets() once confirmed.
    // Route::get('slider/items-and-categories', [CarouselController::class, 'loadTargets'])->name('admin.carousels.targets');
    Route::resource('slider', CarouselController::class)->names('admin.carousels');
    /*** Slider Module : END ***/

    /*** Banner Ad Module : START ***/
    // Replaced by lookup.items (Banner Ad create/edit now calls OptionLookupController::listListings). Commented out during the lookup consolidation; delete together with its controller method once confirmed.
    // Route::get('banner-ad/items-by-category', [PromoBannerController::class, 'listListingsByCategory'])->name('admin.promo-banners.listings-by-category');
    Route::get('banner-ad/existing-banners', [PromoBannerController::class, 'listActiveBanners'])->name('admin.promo-banners.active');
    Route::resource('banner-ad', PromoBannerController::class)->names('admin.promo-banners');
    /*** Banner Ad Module : END ***/

    /*** Package Module : STARTS ***/
    Route::group(['prefix' => 'users-packages'], static function () {
        Route::get('/', [PlanController::class, 'showPurchases'])->name('admin.plan-purchases.index');
        Route::get('show', [PlanController::class, 'listPurchases'])->name('admin.plan-purchases.list');
    });

    Route::group(['prefix' => 'payment-transactions'], static function () {
        Route::get('/', [PlanController::class, 'showTransactions'])->name('admin.transactions.index');
        Route::get('show', [PlanController::class, 'listTransactions'])->name('admin.transactions.list');
        Route::get('/{id}/receipt', [PlanController::class, 'showReceipt'])->name('admin.transactions.receipt');
    });

    Route::group(['prefix' => 'bank-transfer'], static function () {
        Route::get('/', [PlanController::class, 'showBankTransfers'])->name('admin.bank-transfers.index');
        Route::get('/show', [PlanController::class, 'listBankTransfers'])->name('admin.bank-transfers.list');
        Route::put('/{id}/update', [PlanController::class, 'reviewBankTransfer'])->name('admin.bank-transfers.review');
    });
    // Ad Packages (type item_listing) — sidebar Package Management → Ad Packages.
    Route::put('ad-packages/{id}/discontinue', [ListingPlanController::class, 'retire'])->name('admin.listing-plans.retire');
    Route::resource('ad-packages', ListingPlanController::class)->except(['destroy'])->names('admin.listing-plans');

    // Featured Packages (type advertisement) — sidebar Package Management → Featured Packages.
    Route::put('featured-packages/{id}/discontinue', [PromotionPlanController::class, 'retire'])->name('admin.promotion-plans.retire');
    Route::resource('featured-packages', PromotionPlanController::class)->except(['destroy'])->names('admin.promotion-plans');

    // Legacy URL: /package was the combined Ad + Featured package list before the two were split
    // into their own sidebar entries. Kept only so old bookmarks / links land on Ad Packages.
    Route::get('package', fn () => to_route('admin.listing-plans.index'))->name('admin.plans.index');
    /*** Package Module : ENDS ***/

    /*** Report Reason Module : START ***/
    // Route::group(['prefix' => 'report-reasons'], static function () {
    // });
    Route::get('user-report', [AbuseReasonController::class, 'showMemberReports'])->name('admin.member-reports.index');
    Route::get('user-report/show', [AbuseReasonController::class, 'listMemberReports'])->name('admin.member-reports.list');
    Route::resource('report-reasons', AbuseReasonController::class)->names('admin.abuse-reasons');
    /*** Report Reason Module : END ***/

    /*** Notification Module : START ***/
    Route::group(['prefix' => 'notification'], static function () {
        Route::delete('/batch-delete', [AnnouncementController::class, 'removeSelected'])->name('admin.announcements.remove-selected');
    });
    Route::resource('notification', AnnouncementController::class)->names('admin.announcements');
    /*** Notification Module : END ***/

    /*** Feature Section Module : START ***/
    // Replaced by lookup.items (Feature Section form now calls OptionLookupController::listListings). Commented out during the lookup consolidation; delete together with its controller method once confirmed.
    // Route::get('feature-section/items-by-category', [SpotlightController::class, 'listListingsByCategory'])->name('admin.spotlights.listings-by-category');
    // Unused: no view or JS calls it. Commented out during the lookup consolidation; delete together with SpotlightController::listListingsByIds() once confirmed.
    // Route::get('feature-section/items-by-ids', [SpotlightController::class, 'listListingsByIds'])->name('admin.spotlights.listings-by-ids');
    Route::resource('feature-section', SpotlightController::class)->names('admin.spotlights');
    /*** Feature Section Module : END ***/

    /*** Home Screen Section Module : START ***/
    Route::group(['prefix' => 'home-screen-sections'], static function () {
        Route::get('/', [HomeLayoutController::class, 'index'])->name('admin.home-layout.index');
        Route::get('/popular-categories', [HomeLayoutController::class, 'showPopularCategories'])->name('admin.home-layout.popular-categories.index');
        Route::get('/popular-categories/create', [HomeLayoutController::class, 'showPopularCategoryForm'])->name('admin.home-layout.popular-categories.create');
        Route::get('/popular-categories/list', [HomeLayoutController::class, 'listPopularCategories'])->name('admin.home-layout.popular-categories.list');
        // Replaced by lookup.categories?exclude_popular=1 (Home Screen popular categories). Commented out during the lookup consolidation; delete together with HomeLayoutController::listCategoryOptions() once confirmed.
        // Route::get('/popular-categories/category-options', [HomeLayoutController::class, 'listCategoryOptions'])->name('admin.home-layout.popular-categories.options');
        Route::post('/popular-categories', [HomeLayoutController::class, 'addPopularCategories'])->name('admin.home-layout.popular-categories.store');
        Route::delete('/popular-categories/{id}', [HomeLayoutController::class, 'removePopularCategory'])->name('admin.home-layout.popular-categories.remove');
        Route::get('/popular-categories/order', [HomeLayoutController::class, 'showPopularCategorySort'])->name('admin.home-layout.popular-categories.sort');
        Route::post('/popular-categories/change-order', [HomeLayoutController::class, 'savePopularCategorySort'])->name('admin.home-layout.popular-categories.sort.save');
    });
    /*** Home Screen Section Module : END ***/

    /*** Roles Module : END ***/
    Route::get('/roles-list', [StaffRoleController::class, 'listRoles'])->name('admin.staff-roles.list');
    Route::resource('roles', StaffRoleController::class)->names('admin.staff-roles');
    /*** Roles Module : END ***/

    /*** Tips Module : END ***/
    Route::resource('tips', SafetyTipController::class)->names('admin.safety-tips');
    /*** Tips Module : END ***/

    /*** Blog Module : END ***/
    // Before the resource route, whose blog/{blog} would otherwise catch this URL.
    Route::get('blog/categories', [ArticleController::class, 'listCategories'])->name('admin.articles.categories');
    Route::resource('blog', ArticleController::class)->names('admin.articles');
    Route::resource('blog-category', ArticleCategoryController::class)->names('admin.article-categories');
    /*** Blog Module : END ***/

    Route::resource('faq', HelpTopicController::class)->names('admin.help-topics');

    Route::resource('currency', CurrencySetupController::class)->names('admin.currencies');
    Route::get('currency/country/{country}/data', [CurrencySetupController::class, 'showCountryCurrency'])->name('admin.currencies.country-data');

    Route::group(['prefix' => 'countries'], static function () {
        Route::get('/', [GeoRegionController::class, 'showCountries'])->name('admin.regions.countries.index');
        Route::get('/show', [GeoRegionController::class, 'listCountries'])->name('admin.regions.countries.list');
        Route::post('/import', [GeoRegionController::class, 'importCountries'])->name('admin.regions.countries.import');
        Route::delete('/{id}/delete', [GeoRegionController::class, 'removeCountry'])->name('admin.regions.countries.remove');
        Route::get('/country-translation', [GeoRegionController::class, 'showCountryTranslationForm'])->name('admin.regions.countries.translations');
        Route::put('/update-country-translation', [GeoRegionController::class, 'saveCountryTranslations'])->name('admin.regions.countries.translations.save');
    });

    Route::group(['prefix' => 'states'], static function () {
        Route::get('/', [GeoRegionController::class, 'showStates'])->name('admin.regions.states.index');
        Route::get('/show', [GeoRegionController::class, 'listStates'])->name('admin.regions.states.list');
        Route::get('/search', [GeoRegionController::class, 'searchStates'])->name('admin.regions.states.search');
        Route::delete('/{id}/delete', [GeoRegionController::class, 'removeState'])->name('admin.regions.states.remove');
        Route::get('/state-translation', [GeoRegionController::class, 'showStateTranslationForm'])->name('admin.regions.states.translations');
        Route::put('/update-state-translation', [GeoRegionController::class, 'saveStateTranslations'])->name('admin.regions.states.translations.save');
    });

    Route::group(['prefix' => 'cities'], static function () {
        Route::get('/', [GeoRegionController::class, 'showCities'])->name('admin.regions.cities.index');
        Route::get('/create', [GeoRegionController::class, 'showCityForm'])->name('admin.regions.cities.create');
        Route::get('/show', [GeoRegionController::class, 'listCities'])->name('admin.regions.cities.list');
        Route::get('/search', [GeoRegionController::class, 'searchCities'])->name('admin.regions.cities.search');
        Route::get('/city-translation', [GeoRegionController::class, 'showCityTranslationForm'])->name('admin.regions.cities.translations');
        Route::put('/update-city-translation', [GeoRegionController::class, 'saveCityTranslations'])->name('admin.regions.cities.translations.save');
    });
    Route::get('/city-translations/{state}', [GeoRegionController::class, 'listCitiesForState']);
    /*** Area Module : START ***/
    Route::group(['prefix' => 'area'], static function () {
        Route::get('/', [GeoRegionController::class, 'showAreas'])->name('admin.regions.areas.index');
        Route::get('/create', [GeoRegionController::class, 'showAreaForm'])->name('admin.regions.areas.create');
        Route::post('/create', [GeoRegionController::class, 'storeArea'])->name('admin.regions.areas.store');
        Route::get('/show/{id}', [GeoRegionController::class, 'listAreas'])->name('admin.regions.areas.list');
        Route::put('/{id}/update-area', [GeoRegionController::class, 'changeArea'])->name('admin.regions.areas.update');
        Route::delete('/{id}/delete-area', [GeoRegionController::class, 'removeArea'])->name('admin.regions.areas.remove');
        Route::post('/create-city', [GeoRegionController::class, 'storeCity'])->name('admin.regions.cities.store');
        Route::put('/{id}/update', [GeoRegionController::class, 'changeCity'])->name('admin.regions.cities.update');
        Route::delete('/{id}/delete', [GeoRegionController::class, 'removeCity'])->name('admin.regions.cities.remove');
    });
    // Area Translation Routes
    Route::get('/area-translations', [GeoRegionController::class, 'showAreaTranslationForm'])->name('admin.regions.areas.translations');
    Route::get('/area-translations/{city}', [GeoRegionController::class, 'listAreasForCity']);
    Route::put('/area-translations/update', [GeoRegionController::class, 'saveAreaTranslations'])->name('admin.regions.areas.translations.save');
    Route::group(['prefix' => 'contact-us'], static function () {
        Route::get('/', [Controller::class, 'showContactMessages'])->name('admin.contact-messages.index');
        Route::get('/show', [Controller::class, 'listContactMessages'])->name('admin.contact-messages.list');
    });
    /*** Area Module : END ***/
});

// Apache rewrites /storage/{path}?w=..&h=..&q=.. straight to index.php, keeping the original URI.
// Nginx instead rewrites to /image-resize/{path}, so both prefixes are routed here.
Route::get('/storage/{path}', [MediaResizeController::class, 'renderResized'])
    ->where('path', '.*')
    ->name('media.storage');
Route::get('/image-resize/{path}', [MediaResizeController::class, 'renderResized'])
    ->where('path', '.*')
    ->name('media.resize');



/**
 * COMMANDS
*/

// // Migrate
Route::get('/migrate/{command}', function ($command) {
    
    if ($command == 'run'){
        Artisan::call('migrate');
    }elseif ($command == 'status'){
        Artisan::call('migrate:status');
    } else {
        abort(404);
    }

    echo '<pre>' . Artisan::output() . '</pre>';
});

// // Migrate Rollback
// Route::get('/migrate-rollback', static function () {
//     Artisan::call('migrate:rollback');
//     echo 'done';
// });

// // Seeder
// Route::get('/seeder', static function () {
//     Artisan::call('db:seed --class=SystemUpgradeSeeder');
//     return redirect()->back();
// });

// Clear Cache
Route::get('clear', static function () {
    Artisan::call('config:clear');
    Artisan::call('view:clear');
    Artisan::call('cache:clear');
    Artisan::call('optimize:clear');
    Artisan::call('debugbar:clear');
    return redirect()->back();
});

// Storage Link
Route::get('storage-link', static function () {
    Artisan::call('storage:link');
});

// Run Scheduler
Route::get('/run-scheduler', function () {
    // Use atomic lock to prevent overlaps
    $lock = Cache::lock('scheduler_running', 60); // lock for 60 seconds

    if (!$lock->get()) {
        return response()->json(['status' => 'Already processing']);
    }

    try {
        Artisan::call('schedule:run', ['--quiet' => true]);
        return response()->json(['status' => 'Scheduler processed']);
    } finally {
        optional($lock)->release();
    }
});

// Access Restoration Routes
Route::get('restore-access', [\App\Http\Controllers\AccessRecoveryController::class, 'showRecoveryForm'])->name('admin.recovery.form');
Route::post('restore-access', [\App\Http\Controllers\AccessRecoveryController::class, 'restoreAccess'])->name('admin.recovery.submit');
