
<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames((['languages', 'select', 'selected' => null, 'withSelect' => true]));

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

foreach (array_filter((['languages', 'select', 'selected' => null, 'withSelect' => true]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>

<?php
    $selected ??= $languages->first()?->id;
?>

<div <?php echo e($attributes->merge(['class' => 'ec-lang-pills', 'role' => 'tablist', 'data-select' => $select])); ?>>
    <?php $__currentLoopData = $languages; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $lang): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <button type="button" class="ec-lang-pill <?php echo e($lang->id == $selected ? 'active' : ''); ?>" data-lang-id="<?php echo e($lang->id); ?>" role="tab"><?php echo e($lang->name); ?></button>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</div>
<?php if($withSelect): ?>
    <select class="d-none ec-lang-select" id="<?php echo e($select); ?>" aria-hidden="true" tabindex="-1">
        <?php $__currentLoopData = $languages; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $lang): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <option value="<?php echo e($lang->id); ?>" data-code="<?php echo e($lang->code); ?>" <?php if($lang->id == $selected): echo 'selected'; endif; ?>><?php echo e($lang->name); ?></option>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </select>
<?php endif; ?>
<?php /**PATH D:\xampp\htdocs\Buysell Latest Code\buysell_new_admin_demo\resources\views/components/lang-pills.blade.php ENDPATH**/ ?>