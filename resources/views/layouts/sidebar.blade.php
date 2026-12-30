<div id="sidebar" class="active">
    <div class="sidebar-wrapper active">
        <div class="sidebar-header position-relative">
            <div class="d-flex align-items-center justify-content-between">
                <div class="logo">
                    <a href="{{ url('home') }}">
                        <img src="{{ $company_logo ?? '' }}"
                            data-custom-image="{{ url('assets/images/logo/sidebar_logo.png') }}" alt="Logo"
                            srcset="">
                    </a>
                </div>
                <a href="#" class="burger-btn burger-toggle sidebar-burger-btn d-block ms-2">
                    <i class="bi bi-justify fs-3"></i>
                </a>
            </div>
        </div>

        <div class="sidebar-menu">
            <ul class="menu" id="sidebarMenu">
                <li class="sidebar-item">
                    <a href="{{ url('home') }}" class='sidebar-link'>
                        <i class="ph-fill ph-squares-four"></i>
                        <span class="menu-item">{{ __('Dashboard') }}</span>
                    </a>
                </li>
                @canany(['module-list', 'module-update', 'advertisement-list', 'advertisement-create', 'advertisement-update', 'advertisement-delete','category-list', 'category-create', 'category-update', 'category-delete', 'custom-field-list',
                    'custom-field-create', 'custom-field-update', 'custom-field-delete','feature-section-list', 'feature-section-create', 'feature-section-update',
                    'feature-section-delete','slider-list', 'slider-create', 'slider-update', 'slider-delete', 'home-screen-section-list', 'home-screen-section-update',
                    'tip-list', 'tip-create', 'tip-update', 'tip-delete',
                    'banner-ad-list', 'banner-ad-create', 'banner-ad-update', 'banner-ad-delete'])
                    <li class="sidebar-item has-sub">
                        <a href="#" class='sidebar-link'>
                            <i class="ph-fill ph-megaphone"></i>
                            <span class="menu-item">{{ __('Ads Listing') }}</span>
                        </a>
                        <ul class="submenu" style="padding-inline-start: 0rem">
                           @canany(['advertisement-list', 'advertisement-create', 'advertisement-update', 'advertisement-delete'])
                                <li class="submenu-item">
                                    <a href="{{ route('admin.listings.index') }}">{{ __('All Ads') }}</a>
                                </li>
                            @endcanany
                            @canany(['module-list', 'module-update'])
                                <li class="submenu-item">
                                    <a href="{{ route('admin.market-modules.index') }}">{{ __('Modules') }}</a>
                                </li>
                            @endcanany
                            @canany(['category-list', 'category-create', 'category-update', 'category-delete'])
                                <li class="submenu-item">
                                    <a href="{{ route('admin.categories.index') }}">{{ __('Categories') }}</a>
                                </li>
                            @endcanany
                            @canany(['custom-field-list', 'custom-field-create', 'custom-field-update', 'custom-field-delete'])
                                <li class="submenu-item">
                                    <a href="{{ route('admin.listing-fields.index') }}">{{ __('Custom Fields') }}</a>
                                </li>
                            @endcanany
                        </ul>
                    </li>
                @endcanany


                @canany(['advertisement-list', 'advertisement-create', 'advertisement-update', 'advertisement-delete','category-list', 'category-create', 'category-update', 'category-delete', 'custom-field-list',
                    'custom-field-create', 'custom-field-update', 'custom-field-delete','feature-section-list', 'feature-section-create', 'feature-section-update',
                    'feature-section-delete','slider-list', 'slider-create', 'slider-update', 'slider-delete', 'home-screen-section-list', 'home-screen-section-update',
                    'tip-list', 'tip-create', 'tip-update', 'tip-delete',
                    'banner-ad-list', 'banner-ad-create', 'banner-ad-update', 'banner-ad-delete'])
                    <li class="sidebar-item has-sub">
                        <a href="#" class='sidebar-link'>
                            <i class="ph-fill ph-images"></i>
                            <span class="menu-item">{{ __('Content Management') }}</span>
                        </a>
                        <ul class="submenu" style="padding-inline-start: 0rem">
                            @canany(['slider-list', 'slider-create', 'slider-update', 'slider-delete'])
                                <li class="submenu-item">
                                    <a href="{{ url('slider') }}">{{ __('Slider') }}</a>
                                </li>
                            @endcanany
                            @canany(['home-screen-section-list', 'home-screen-section-update'])
                                <li class="submenu-item">
                                    <a href="{{ route('admin.home-layout.popular-categories.index') }}">{{ __('Popular Categories') }}</a>
                                </li>
                                <li class="submenu-item">
                                    <a href="{{ route('admin.home-layout.index') }}">{{ __('Home Screen') }}</a>
                                </li>
                            @endcanany
                            @canany(['feature-section-list', 'feature-section-create', 'feature-section-update',
                                'feature-section-delete'])
                                <li class="submenu-item">
                                    <a href="{{ route('admin.spotlights.index') }}">{{ __('Feature Section') }}</a>
                                </li>
                            @endcanany
                            @canany(['tip-list', 'tip-create', 'tip-update', 'tip-delete'])
                                <li class="submenu-item">
                                    <a href="{{ route('admin.safety-tips.index') }}">{{ __('Offer Item Tips') }}</a>
                                </li>
                            @endcanany
                            @canany(['banner-ad-list', 'banner-ad-create', 'banner-ad-update', 'banner-ad-delete'])
                                <li class="submenu-item">
                                    <a href="{{ route('admin.promo-banners.index') }}">{{ __('Banner Ads') }}</a>
                                </li>
                            @endcanany
                        </ul>
                    </li>
                @endcanany

                @canany(['admin-chat-manage', 'chat-template-list', 'chat-template-create', 'chat-template-update', 'chat-template-delete'])
                    <li class="sidebar-item has-sub">
                        <a href="#" class='sidebar-link'>
                            <i class="ph-fill ph-chats-teardrop"></i>
                            <span class="menu-item">{{ __('Chat Management') }}</span>
                        </a>
                        <ul class="submenu" style="padding-inline-start: 0rem">
                            @can('admin-chat-manage')
                                <li class="submenu-item">
                                    <a href="{{ route('admin.conversations.index') }}">{{ __('Chats') }}</a>
                                </li>
                            @endcan
                            @canany(['chat-template-list', 'chat-template-create', 'chat-template-update', 'chat-template-delete'])
                                <li class="submenu-item">
                                    <a href="{{ route('admin.quick-replies.index') }}">{{ __('Chat Templates') }}</a>
                                </li>
                            @endcanany
                        </ul>
                    </li>
                @endcanany

                @canany(['advertisement-listing-package-list', 'advertisement-listing-package-create',
                    'advertisement-listing-package-update', 'advertisement-listing-package-delete',
                    'featured-advertisement-package-list', 'featured-advertisement-package-create',
                    'featured-advertisement-package-update', 'featured-advertisement-package-delete', 'user-package-list',
                    'payment-transactions-list'])
                    <li class="sidebar-item has-sub">
                        <a href="#" class='sidebar-link'>
                            <i class="ph-fill ph-package"></i>
                            <span class="menu-item">{{ __('Package Management') }}</span>
                        </a>    
                        <ul class="submenu" style="padding-inline-start: 0rem">
                            @canany(['advertisement-listing-package-list', 'advertisement-listing-package-create',
                                'advertisement-listing-package-update', 'advertisement-listing-package-delete'])
                                <li class="submenu-item">
                                    <a href="{{ route('admin.listing-plans.index') }}">{{ __('Ad Packages') }}</a>
                                </li>
                            @endcanany
                            @canany(['featured-advertisement-package-list', 'featured-advertisement-package-create',
                                'featured-advertisement-package-update', 'featured-advertisement-package-delete'])
                                <li class="submenu-item">
                                    <a href="{{ route('admin.promotion-plans.index') }}">{{ __('Featured Packages') }}</a>
                                </li>
                            @endcanany
                            @can('user-package-list')
                                <li class="submenu-item">
                                    <a href="{{ route('admin.plan-purchases.index') }}">{{ __('User Subscriptions') }}</a>
                                </li>
                            @endcan
                            @can('payment-transactions-list')
                                <li class="submenu-item">
                                    <a href="{{ route('admin.transactions.index') }}">{{ __('Payment Transactions') }}</a>
                                </li>
                            @endcan
                            @can('payment-transactions-list')
                                <li class="submenu-item">
                                    <a href="{{ route('admin.bank-transfers.index') }}">{{ __('Bank Transfer') }}</a>
                                </li>
                            @endcan
                        </ul>
                    </li>
                @endcanany

                @canany(['seller-verification-field-list', 'seller-verification-field-create',
                    'seller-verification-field-update', 'seller-verification-field-delete',
                    'seller-verification-request-list', 'seller-verification-request-create',
                    'seller-verification-request-update', 'seller-verification-request-delete', 'seller-review-list',
                    'seller-review-update', 'seller-review-delete'])
                    <li class="sidebar-item has-sub">
                        <a href="#" class='sidebar-link'>
                            <i class="ph-fill ph-storefront"></i>
                            <span class="menu-item">{{ __('Seller Management') }}</span>
                        </a>
                        <ul class="submenu" style="padding-inline-start: 0rem">
                            @canany(['seller-verification-field-list', 'seller-verification-field-create',
                                'seller-verification-field-update', 'seller-verification-field-delete'])
                                <li class="submenu-item">
                                    <a href="{{ route('admin.seller-verifications.fields.index') }}">{{ __('Verification Fields') }}</a>
                                </li>
                            @endcanany
                            @canany(['seller-verification-request-list', 'seller-verification-request-create',
                                'seller-verification-request-update', 'seller-verification-request-delete'])
                                <li class="submenu-item">
                                    <a href="{{ route('admin.seller-verifications.index') }}">{{ __('Seller Verification') }}</a>
                                </li>
                            @endcanany
                            @canany(['seller-review-list', 'seller-review-update', 'seller-review-delete'])
                                <li class="submenu-item">
                                    <a href="{{ route('admin.seller-reviews.index') }}">{{ __('Seller Review') }}</a>
                                </li>
                            @endcanany
                            @canany(['seller-review-list', 'seller-review-update', 'seller-review-delete'])
                                <li class="submenu-item">
                                    <a href="{{ route('admin.review-reports.index') }}">{{ __('Seller Review Report') }}</a>
                                </li>
                            @endcanany
                        </ul>
                    </li>
                @endcanany
                @canany(['blog-list', 'blog-create', 'blog-update', 'blog-delete',
                    'faq-create', 'faq-list', 'faq-update',  'faq-delete'])
                    <li class="sidebar-item has-sub">
                        <a href="#" class='sidebar-link'>
                            <i class="ph-fill ph-newspaper"></i>
                            <span class="menu-item">{{ __('Forms & Blogs') }}</span>
                        </a>
                        <ul class="submenu" style="padding-inline-start: 0rem">

                            @canany(['blog-list', 'blog-create', 'blog-update', 'blog-delete'])
                                <li class="submenu-item">
                                    <a href="{{ route('admin.articles.index') }}">{{ __('Blogs') }}</a>
                                </li>
                                <li class="submenu-item">
                                    <a href="{{ route('admin.article-categories.index') }}">{{ __('Blog Category') }}</a>
                                </li>
                            @endcanany
                            @canany(['faq-create', 'faq-list', 'faq-update', 'faq-delete'])
                                <li class="submenu-item">
                                    <a href="{{ route('admin.help-topics.index') }}">{{ __('FAQs') }}</a>
                                </li>
                            @endcanany
                        </ul>
                    </li>
                @endcanany


                @canany(['role-list', 'role-create', 'role-update', 'role-delete', 'staff-list', 'staff-create',
                    'staff-update', 'staff-delete', 'customer-list', 'customer-create', 'customer-update', 'customer-delete',
                    'user-queries-list'])
                    <li class="sidebar-item has-sub">
                        <a href="#" class='sidebar-link'>
                            <i class="ph-fill ph-users"></i>
                            <span class="menu-item">{{ __('Customers & Roles') }}</span>
                        </a>
                        <ul class="submenu" style="padding-inline-start: 0rem">
                            @canany(['customer-list', 'customer-create', 'customer-update', 'customer-delete'])
                                <li class="submenu-item">
                                    <a href="{{ url('customer') }}">{{ __('Customers') }}</a>
                                </li>
                            @endcanany
                            @canany(['role-list', 'role-create', 'role-update', 'role-delete'])
                                <li class="submenu-item">
                                    <a href="{{ route('admin.staff-roles.index') }}">{{ __('Role') }}</a>
                                </li>
                            @endcanany
                            @canany(['staff-list', 'staff-create', 'staff-update', 'staff-delete'])
                                <li class="submenu-item">
                                    <a href="{{ route('admin.team.index') }}">{{ __('Staff Management') }}</a>
                                </li>
                            @endcanany
                            @canany(['user-queries-list'])
                                <li class="submenu-item">
                                    <a href="{{ route('admin.contact-messages.index') }}">{{ __('User Queries') }}</a>
                                </li>
                            @endcanany
                        </ul>
                    </li>
                @endcanany
                @canany(['currency-list', 'currency-create', 'currency-update', 'currency-delete', 'country-list',
                    'country-create', 'country-update', 'country-delete', 'state-list', 'state-create', 'state-update',
                    'state-delete', 'city-list', 'city-create', 'city-update', 'city-delete','area-create', 'area-list', 'area-update', 'area-delete'])
                    <li class="sidebar-item has-sub">
                        <a href="#" class='sidebar-link'>
                            <i class="ph-fill ph-map-pin"></i>
                            <span class="menu-item">{{ __('Location') }}</span>
                        </a>
                        <ul class="submenu" style="padding-inline-start: 0rem">
                            @canany(['currency-list', 'currency-create', 'currency-update', 'currency-delete'])
                                <li class="submenu-item">
                                    <a href="{{ route('admin.currencies.index') }}">{{ __('Currencies') }}</a>
                                </li>
                            @endcanany
                            @canany(['country-list', 'country-create', 'country-update', 'country-delete'])
                                <li class="submenu-item">
                                    <a href="{{ route('admin.regions.countries.index') }}">{{ __('Countries') }}</a>
                                </li>
                            @endcanany
                            @canany(['state-list', 'state-create', 'state-update', 'state-delete'])
                                <li class="submenu-item">
                                    <a href="{{ route('admin.regions.states.index') }}">{{ __('States') }}</a>
                                </li>
                            @endcanany
                            @canany(['city-list', 'city-create', 'city-update', 'city-delete'])
                                <li class="submenu-item">
                                    <a href="{{ route('admin.regions.cities.index') }}">{{ __('Cities') }}</a>
                                </li>
                            @endcanany
                            @canany(['area-list', 'area-create', 'area-update', 'area-delete'])
                                <li class="submenu-item">
                                    <a href="{{ route('admin.regions.areas.index') }}">{{ __('Areas') }}</a>
                                </li>
                            @endcanany
                        </ul>
                    </li>
                @endcanany
                @canany(['report-reason-list', 'report-reason-create', 'report-reason-update', 'report-reason-delete', 'user-reports-list'])
                    <li class="sidebar-item has-sub">
                        <a href="#" class='sidebar-link'>
                            <i class="ph-fill ph-chart-bar"></i>
                            <span class="menu-item">{{ __('Reports') }}</span>
                        </a>
                        <ul class="submenu" style="padding-inline-start: 0rem">
                            @canany(['report-reason-list', 'report-reason-create', 'report-reason-update', 'report-reason-delete'])
                                <li class="submenu-item">
                                    <a href="{{ route('admin.abuse-reasons.index') }}">{{ __('Report Reasons') }}</a>
                                </li>
                            @endcanany
                            @canany(['user-reports-list'])
                                <li class="submenu-item">
                                    <a href="{{ route('admin.member-reports.index') }}">{{ __('User Reports') }}</a>
                                </li>
                            @endcanany
                        </ul>
                    </li>
                @endcanany
                @canany(['notification-list', 'notification-create', 'notification-update', 'notification-delete'])
                    <li class="sidebar-item">
                        <a href="{{ url('notification') }}" class='sidebar-link'>
                            <i class="ph-fill ph-bell-ringing"></i>
                            <span class="menu-item">{{ __('Notification') }}</span>
                        </a>
                    </li>
                @endcanany

                @can('settings-update')
                <div class="sidebar-new-title">{{ __('Settings') }}</div>
                @endcan
                @can('settings-update')
                    <li class="sidebar-item">
                        <a href="{{ route('admin.preferences.index') }}" class='sidebar-link'>
                            <i class="ph-fill ph-gear-six"></i>
                            <span class="menu-item">{{ __('Settings') }}</span>
                        </a>
                    </li>
                @endcan
               @can('settings-update')
                    @if (\Illuminate\Support\Facades\Auth::user()->hasRole('Super Admin'))
                        <li class="sidebar-item">
                            <a href="{{ route('admin.app-update.index') }}" class='sidebar-link'>
                                <i class="ph-fill ph-cloud-arrow-down"></i>
                                <span class="menu-item">{{ __('System Update') }}</span>
                            </a>
                        </li>
                    @endif
                @endcan
            </ul>
        </div>
    </div>
</div>
