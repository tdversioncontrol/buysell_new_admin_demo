
<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames((['id', 'steps' => []]));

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

foreach (array_filter((['id', 'steps' => []]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>

<ul <?php echo e($attributes->merge(['class' => 'nav ec-stepper', 'id' => $id, 'role' => 'tablist'])); ?>>
    <?php $__currentLoopData = $steps; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $step): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <li class="nav-item" <?php if(isset($step['id'])): ?> id="<?php echo e($step['id']); ?>" <?php endif; ?> <?php if(!empty($step['hidden'])): ?> style="display: none;" <?php endif; ?>>
            <a class="nav-link <?php echo e($index === 0 ? 'active' : ''); ?>" data-bs-toggle="tab" href="#<?php echo e($step['target']); ?>" role="tab">
                <span class="ec-step-num" aria-hidden="true"><i class="ph-bold ph-check"></i></span>
                <span class="ec-step-label"><?php echo e($step['label']); ?></span>
            </a>
        </li>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</ul>
<?php /**PATH D:\xampp\htdocs\Buysell Latest Code\buysell_new_admin_demo\resources\views/components/wizard-stepper.blade.php ENDPATH**/ ?>