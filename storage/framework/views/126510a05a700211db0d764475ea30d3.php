
<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames((['title', 'subtitle' => null, 'icon' => null, 'hint' => null]));

foreach ($attributes->all() as $__key => $__value) {
    if (in_array($__key, $__propNames)) {
        $$__key = $$__key ?? $__value;
    } else {
        $__newAttributes[$__key] = $__value;
    }
}

$attributes = new \Illuminate\View\ComponentAttributeBag($__newAttributes);

unset($__propNames);
unset($__newAttributes);

foreach (array_filter((['title', 'subtitle' => null, 'icon' => null, 'hint' => null]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>

<div <?php echo e($attributes->merge(['class' => 'ec-section'])); ?>>
    <div class="ec-section-head">
        <?php if($icon): ?>
            <span class="ec-section-icon" aria-hidden="true"><i class="ph-fill <?php echo e($icon); ?>"></i></span>
        <?php endif; ?>
        <div class="ec-section-heading">
            <h5 class="ec-section-title"><?php echo e($title); ?><?php if($hint): ?> <span class="ec-section-hint"><?php echo e($hint); ?></span><?php endif; ?></h5>
            <?php if($subtitle): ?>
                <p class="ec-section-subtitle"><?php echo e($subtitle); ?></p>
            <?php endif; ?>
        </div>
        <?php if(isset($actions)): ?>
            <div class="ec-section-actions"><?php echo e($actions); ?></div>
        <?php endif; ?>
    </div>
    <div class="ec-section-body">
        <?php echo e($slot); ?>

    </div>
</div>
<?php /**PATH D:\xampp\htdocs\Buysell Latest Code\buysell_new_admin_demo\resources\views/components/form-section.blade.php ENDPATH**/ ?>