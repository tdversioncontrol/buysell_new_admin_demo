
<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames(([
    'title',
    'description' => null,
    'icon' => null,
    'image' => null,
    'placeholder' => null,
    'badge' => null,
    'selected' => false,
    'tile' => false,
]));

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

foreach (array_filter(([
    'title',
    'description' => null,
    'icon' => null,
    'image' => null,
    'placeholder' => null,
    'badge' => null,
    'selected' => false,
    'tile' => false,
]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>

<button type="button" <?php echo e($attributes->class(['ec-option-card', 'ec-option-tile' => $tile, 'selected' => $selected])); ?>>
    <span class="ec-option-corner">
        <?php if($badge): ?>
            <span class="ec-option-badge"><?php echo e($badge); ?></span>
        <?php endif; ?>
        <span class="ec-option-check" aria-hidden="true"><i class="ph-bold ph-check"></i></span>
    </span>
    <span class="<?php echo \Illuminate\Support\Arr::toCssClasses(["ec-option-icon", "is-image" => !$icon && $image]); ?>" aria-hidden="true">
        <?php if($icon): ?>
            <i class="ph-fill <?php echo e($icon); ?>"></i>
        <?php elseif($image): ?>
            
            <img src="<?php echo e($image); ?>" alt="" <?php if($placeholder): ?> data-custom-image="<?php echo e($placeholder); ?>" <?php endif; ?>>
        <?php endif; ?>
    </span>
    <span class="ec-option-title"><?php echo e($title); ?></span>
    <?php if($description): ?>
        <span class="ec-option-text"><?php echo e($description); ?></span>
    <?php endif; ?>
</button>
<?php /**PATH D:\xampp\htdocs\Buysell Latest Code\buysell_new_admin_demo\resources\views/components/option-card.blade.php ENDPATH**/ ?>