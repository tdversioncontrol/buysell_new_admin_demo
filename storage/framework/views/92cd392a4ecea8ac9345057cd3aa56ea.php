<?php if(request()->header('X-Side-Drawer')): ?>
    
    <template class="side-drawer-meta" data-title="<?php echo $__env->yieldContent('title'); ?>"></template>
    
    <?php
        $drawerErrors = session('errors');
        $drawerErrors = $drawerErrors instanceof \Illuminate\Support\ViewErrorBag ? $drawerErrors->all() : array_values(array_filter((array) $drawerErrors));
    ?>
    <template class="side-drawer-flash" data-success="<?php echo e(session('success')); ?>" data-error="<?php echo e(session('error')); ?>" data-errors="<?php echo e(json_encode($drawerErrors)); ?>"></template>
    <?php echo $__env->yieldContent('css'); ?>
    <div class="side-drawer-page">
        <?php echo $__env->yieldContent('content'); ?>
    </div>
    <?php echo $__env->yieldContent('js'); ?>
    <?php echo $__env->yieldContent('script'); ?>
<?php else: ?>
<!DOCTYPE html>
<html lang="<?php echo e(app()->getLocale()); ?>" <?php if(!empty($lang) && $lang->rtl): ?> dir="rtl" <?php endif; ?>>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="shortcut icon" href="<?php echo e($favicon ?? url('assets/images/logo/favicon.png')); ?>" type="image/x-icon">
    <title><?php echo $__env->yieldContent('title'); ?> || <?php echo e(config('app.name')); ?></title>
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>"/>
    <?php echo $__env->make('layouts.include', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <?php echo $__env->yieldContent('css'); ?>
</head>
<body>
<div id="app">
    <?php echo $__env->make('layouts.sidebar', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <div id="main" class='layout-navbar'>
        <?php echo $__env->make('layouts.topbar', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <div id="main-content">
            <div class="page-heading">
                <?php echo $__env->yieldContent('page-title'); ?>
            </div>
            <?php echo $__env->yieldContent('content'); ?>
        </div>
    </div>
    <div class="wrapper mt-5">
        <div class="content">
            <?php echo $__env->make('layouts.footer', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        </div>
    </div>
</div>
<?php echo $__env->make('layouts.footer_script', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<?php echo $__env->make('layouts.web-setup-popup', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<?php echo $__env->make('layouts.side-drawer', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<?php echo $__env->yieldContent('js'); ?>
<?php echo $__env->yieldContent('script'); ?>

<?php if(config('app.demo_mode') && config('app.purchase_url')): ?>
    <!-- Floating Buy Now Button -->
    <div id="buyNowFloatBtn" class="buy-now-float-btn">
        <a href="<?php echo e(config('app.purchase_url')); ?>" target="_blank" class="buy-now-btn-content" rel="noopener noreferrer">
            <div class="buy-now-icon-wrapper">
                <i class="fas fa-shopping-bag"></i>
            </div>
            <div class="buy-now-text-wrapper">
                <span class="buy-now-btn-title"><?php echo e(__('Buy Now')); ?></span>
                <span class="buy-now-btn-desc"><?php echo e(__('Like what you see? Get the full version')); ?></span>
            </div>
        </a>
        <div id="buyNowToggle" class="buy-now-btn-action">
            <i class="fas fa-chevron-right"></i>
        </div>
    </div>
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            const btn = document.getElementById('buyNowFloatBtn');
            const toggle = document.getElementById('buyNowToggle');
            if (btn && toggle) {
                // Read stored state
                const isCollapsed = localStorage.getItem('buy_now_collapsed') === 'true';
                if (isCollapsed) {
                    btn.classList.add('buy-now-collapsed');
                }

                toggle.addEventListener('click', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    const collapsed = btn.classList.toggle('buy-now-collapsed');
                    localStorage.setItem('buy_now_collapsed', collapsed ? 'true' : 'false');
                });
            }
        });
    </script>
<?php endif; ?>
</body>
</html>
<?php endif; ?>
<?php /**PATH D:\xampp\htdocs\Buysell Latest Code\buysell_new_admin_demo\resources\views/layouts/main.blade.php ENDPATH**/ ?>