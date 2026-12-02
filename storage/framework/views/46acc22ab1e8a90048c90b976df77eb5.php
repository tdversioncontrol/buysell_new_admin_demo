
<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames((['title', 'edit' => null]));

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

foreach (array_filter((['title', 'edit' => null]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>

<div <?php echo e($attributes->merge(['class' => 'ec-summary-card'])); ?>>
    <div class="ec-summary-head">
        <h5 class="ec-summary-title"><?php echo e($title); ?></h5>
        <?php if($edit): ?>
            <button type="button" class="ec-summary-edit" data-goto-step="<?php echo e($edit); ?>"><?php echo e(__('Edit')); ?></button>
        <?php endif; ?>
    </div>
    <div class="ec-summary-rows">
        <?php echo e($slot); ?>

    </div>
</div>
<?php /**PATH D:\xampp\htdocs\Buysell Latest Code\buysell_new_admin_demo\resources\views/components/summary-card.blade.php ENDPATH**/ ?>