<?php

use App\Http\Controllers\Api\AccountAccessApiController;
use App\Http\Controllers\Api\ShortVideoApiController;
use App\Http\Controllers\Api\ArticleApiController;
use App\Http\Controllers\Api\ListingCategoryApiController;
use App\Http\Controllers\Api\ConversationApiController;
use App\Http\Controllers\Api\SpotlightApiController;
use App\Http\Controllers\Api\CommonApiController;
use App\Http\Controllers\Api\HomeFeedApiController;
use App\Http\Controllers\Api\ListingApiController;
use App\Http\Controllers\Api\JobApplicationApiController;
use App\Http\Controllers\Api\GeoRegionApiController;
use App\Http\Controllers\Api\MarketModuleApiController;
use App\Http\Controllers\Api\PlanApiController;
use App\Http\Controllers\Api\CheckoutApiController;
use App\Http\Controllers\Api\RewardApiController;
use App\Http\Controllers\Api\FeedbackApiController;
use App\Http\Controllers\Api\DiscoveryApiController;
use App\Http\Controllers\Api\PlatformSettingApiController;
use App\Http\Controllers\Api\MemberRelationApiController;
use App\Http\Controllers\Api\MemberApiController;
use App\Http\Controllers\Api\SellerVerificationApiController;
use App\Http\Controllers\ContentAssistantController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

/* Authenticated Routes */
Route::group(['middleware' => ['auth:sanctum']], static function () {

    /* Auth Module */
    Route::post('reset-password', [AccountAccessApiController::class, 'changePassword']);
    Route::post('logout', [AccountAccessApiController::class, 'endSession']);
    Route::delete('delete-user', [AccountAccessApiController::class, 'closeAccount']);

    /* User Module */
    Route::post('update-profile', [MemberApiController::class, 'saveProfile']);
    Route::get('get-user-info', [MemberApiController::class, 'fetchProfile']);
    Route::get('get-notification-list', [MemberApiController::class, 'fetchNotifications']);

    /* Item Module */
    Route::get('my-items', [ListingApiController::class, 'fetchMyListings']);
    Route::post('add-item', [ListingApiController::class, 'createListing']);
    Route::post('update-item', [ListingApiController::class, 'updateListing']);
    Route::post('delete-item', [ListingApiController::class, 'removeListing']);
    Route::post('update-item-status', [ListingApiController::class, 'changeListingStatus']);
    Route::get('item-buyer-list', [ListingApiController::class, 'fetchListingBuyers']);
    Route::post('renew-item', [ListingApiController::class, 'renewListing']);
    Route::post('make-item-featured', [ListingApiController::class, 'featureListing']);
    Route::post('manage-favourite', [ListingApiController::class, 'toggleFavourite']);
    Route::get('get-favourite-item', [ListingApiController::class, 'fetchFavouriteListings']);
    Route::get('get-limits', [ListingApiController::class, 'fetchPostingLimits']);
    Route::get('get-item-status', [ListingApiController::class, 'fetchListingStatus']);
    Route::post('upload-media', [ListingApiController::class, 'storeMedia']);
    Route::get('my-purchased-items', [ListingApiController::class, 'fetchPurchasesForReview']);

    /* Review Module */
    Route::post('add-item-review', [FeedbackApiController::class, 'submitReview']);
    Route::get('my-review', [FeedbackApiController::class, 'fetchMyReviews']);
    Route::post('add-review-report', [FeedbackApiController::class, 'reportReview']);

    /* Package Module */
    Route::get('get-user-purchased-packages', [PlanApiController::class, 'fetchPurchasedPlans']);
    Route::post('assign-free-package', [PlanApiController::class, 'claimFreePlan']);

    /* Payment Module */
    Route::get('get-payment-settings', [CheckoutApiController::class, 'fetchPaymentOptions']);
    Route::post('payment-intent', [CheckoutApiController::class, 'createPaymentIntent']);
    Route::get('payment-transactions', [CheckoutApiController::class, 'fetchTransactions']);
    Route::post('in-app-purchase', [CheckoutApiController::class, 'confirmInAppPurchase']);
    Route::post('bank-transfer-update', [CheckoutApiController::class, 'submitBankTransfer']);
    Route::get('get-payment-receipt', [CheckoutApiController::class, 'fetchReceipt']);
    Route::post('make-payment-transaction-fail', [CheckoutApiController::class, 'failTransaction']);

    /* General Module */
    Route::get('get-enabled-plugins', [CommonApiController::class, 'fetchEnabledPlugins']);

    /* Referral Module */
    // Route::get('calculate-referral-points-for-package', [RewardApiController::class, 'calculatePlanPoints']);
    // Route::get('refer-points-balance', [RewardApiController::class, 'fetchPointsBalance']);
    // Route::get('refer-points-history', [RewardApiController::class, 'fetchPointsHistory']);
    // Route::get('referral-code', [RewardApiController::class, 'fetchReferralCode']);

    /* Chat Module */
    Route::post('item-offer', [ConversationApiController::class, 'submitOffer']);
    Route::get('item-offer-list', [ConversationApiController::class, 'fetchOffers']);
    Route::get('chat-list', [ConversationApiController::class, 'fetchConversations']);
    Route::post('send-message', [ConversationApiController::class, 'postMessage']);
    Route::get('chat-messages', [ConversationApiController::class, 'fetchMessages']);
    Route::post('delete-chat', [ConversationApiController::class, 'removeConversation']);
    Route::post('delete-chat-messages', [ConversationApiController::class, 'removeMessages']);
    Route::get('chat-template-questions', [ConversationApiController::class, 'fetchQuickReplies']);

    /* Social Module (Block + Follow) */
    Route::post('block-user', [MemberRelationApiController::class, 'blockMember']);
    Route::post('unblock-user', [MemberRelationApiController::class, 'unblockMember']);
    Route::get('blocked-users', [MemberRelationApiController::class, 'fetchBlockedMembers']);
    Route::post('follow-user', [MemberRelationApiController::class, 'followMember']);
    Route::post('unfollow-user', [MemberRelationApiController::class, 'unfollowMember']);

    /* Verification Module */
    Route::get('verification-fields', [SellerVerificationApiController::class, 'fetchFields']);
    Route::post('send-verification-request', [SellerVerificationApiController::class, 'submitRequest']);
    Route::get('verification-request', [SellerVerificationApiController::class, 'fetchRequest']);

    /* Job Module */
    Route::post('job-apply', [JobApplicationApiController::class, 'submitApplication']);
    Route::get('get-job-applications', [JobApplicationApiController::class, 'fetchReceivedApplications']);
    Route::get('my-job-applications', [JobApplicationApiController::class, 'fetchMyApplications']);
    Route::post('update-job-applications-status', [JobApplicationApiController::class, 'changeApplicationStatus']);

    /* Settings Module (auth) */
    Route::post('add-reports', [PlatformSettingApiController::class, 'submitReport']);

    /* Blog Feedback Module */
    Route::post('set-blog-feedback', [ArticleApiController::class, 'submitFeedback']);

    /* Reel Module */
    Route::post('manage-reel-like', [ShortVideoApiController::class, 'toggleVideoLike']);
    Route::get('get-liked-reels', [ShortVideoApiController::class, 'fetchLikedVideos']);
    Route::get('get-my-reels', [ShortVideoApiController::class, 'fetchMyVideos']);

    /** Gemini AI */
    Route::group(['prefix' => 'gemini'], function () {
        Route::post('generate-description', [ContentAssistantController::class, 'writeDescription']);
        Route::post('generate-meta', [ContentAssistantController::class, 'writeMetaDetails']);
    });
});

/* Non-Authenticated Routes */

/* Auth Module */
Route::post('user-signup', [AccountAccessApiController::class, 'registerMember']);
Route::get('user-exists', [AccountAccessApiController::class, 'checkMemberExists']);
Route::get('get-otp', [AccountAccessApiController::class, 'issueOtp']);
Route::get('verify-otp', [AccountAccessApiController::class, 'confirmOtp']);

/* User Module */
Route::get('get-seller', [MemberApiController::class, 'fetchSeller']);
Route::get('get-seller-slug', [MemberApiController::class, 'fetchSellerSlugs']);

/* Social Module */
Route::get('followers', [MemberRelationApiController::class, 'fetchFollowers']);
Route::get('following', [MemberRelationApiController::class, 'fetchFollowing']);

/* Module Module */
Route::get('get-modules', [MarketModuleApiController::class, 'fetchModules']);

/* Category Module */
Route::get('get-parent-categories', [ListingCategoryApiController::class, 'fetchParentTree']);
Route::get('get-categories', [ListingCategoryApiController::class, 'fetchSubcategories']);
Route::get('get-categories-slug', [ListingCategoryApiController::class, 'fetchCategorySlugs']);
Route::get('get-customfields', [ListingCategoryApiController::class, 'fetchCustomFields']);

/* Settings Module */
Route::get('get-system-settings', [PlatformSettingApiController::class, 'fetchSystemSettings']);
Route::get('seo-settings', [PlatformSettingApiController::class, 'fetchSeoSettings']);
Route::get('get-currencies', [PlatformSettingApiController::class, 'fetchCurrencies']);
Route::get('get-languages', [PlatformSettingApiController::class, 'fetchLanguages']);
Route::get('get-site-config', [PlatformSettingApiController::class, 'fetchSiteConfig']);
Route::get('get-slider', [PlatformSettingApiController::class, 'fetchSliders']);
Route::get('get-report-reasons', [PlatformSettingApiController::class, 'fetchReportReasons']);
Route::get('faq', [PlatformSettingApiController::class, 'fetchFaqs']);
Route::get('tips', [PlatformSettingApiController::class, 'fetchTips']);
Route::post('contact-us', [PlatformSettingApiController::class, 'submitContactMessage']);

/* Package Module */
Route::get('get-package', [PlanApiController::class, 'fetchPlans']);
// Route::get('app-payment-status', [PlanApiController::class, 'checkAppPaymentStatus']);

/* Reel Module (public) */
Route::get('get-reels', [ShortVideoApiController::class, 'fetchVideos']);

/* Item Module */
Route::get('get-item-list', [ListingApiController::class, 'fetchListings']);
Route::get('global-search', [DiscoveryApiController::class, 'searchEverything']);
Route::get('get-item-slug', [ListingApiController::class, 'fetchListingSlugs']);
Route::get('get-item-details', [ListingApiController::class, 'fetchListingDetails']);

/* Blog Module */
Route::get('blogs', [ArticleApiController::class, 'fetchArticles']);
Route::get('blog-tags', [ArticleApiController::class, 'fetchTags']);
Route::get('get-blogs-slug', [ArticleApiController::class, 'fetchArticleSlugs']);
Route::get('get-blog-categories', [ArticleApiController::class, 'fetchCategories']);
Route::get('get-blog-categories-slug', [ArticleApiController::class, 'fetchCategorySlugs']);
Route::get('get-popular-blogs', [ArticleApiController::class, 'fetchPopularArticles']);

/* Location Module */
Route::get('countries', [GeoRegionApiController::class, 'fetchCountries']);
Route::get('states', [GeoRegionApiController::class, 'fetchStates']);
Route::get('cities', [GeoRegionApiController::class, 'fetchCities']);
Route::get('areas', [GeoRegionApiController::class, 'fetchAreas']);
Route::get('get-location', [GeoRegionApiController::class, 'resolveLocation']);

/* Featured Section Module */
Route::get('get-featured-section', [SpotlightApiController::class, 'fetchSpotlights']);
Route::get('get-featured-section-slug', [SpotlightApiController::class, 'fetchSpotlightSlugs']);
Route::get('get-featured-categories', [SpotlightApiController::class, 'fetchSpotlightCategories']);

/* Home Screen Module */
Route::get('get-home-screen', [HomeFeedApiController::class, 'fetchHomeFeed']);
Route::get('get-popular-categories', [HomeFeedApiController::class, 'fetchPopularCategories']);


/** General APIs */
// Banner API
Route::get('get-banner-ads', [CommonApiController::class, 'fetchPromoBanners']);