<?php $__env->startSection('title'); ?>
    <?php echo e(__('Popular Categories')); ?>

<?php $__env->stopSection(); ?>

<?php $__env->startSection('page-title'); ?>
    <div class="page-title">
        <div class="row">
            <div class="col-12 col-md-7 order-md-1 order-last">
                <h4><?php echo $__env->yieldContent('title'); ?></h4>
                <p class="text-muted mb-0"><?php echo e(__('Manage categories highlighted across marketplace homepages.')); ?></p>
            </div>
            <div class="col-12 col-md-5 order-md-2 order-first d-flex justify-content-end align-items-start gap-2">
                <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('home-screen-section-update')): ?>
                    <?php if($popularCategoriesCount > 1): ?>
                        <a href="<?php echo e(route('home-screen-section.popular-categories.order')); ?>" class="btn btn-light border"><i class="ph-bold ph-arrows-down-up"></i> <?php echo e(__('Change Order')); ?></a>
                    <?php endif; ?>
                    <a data-side-drawer class="btn btn-primary" href="<?php echo e(route('home-screen-section.popular-categories.create')); ?>"
                       data-drawer-title="<?php echo e(__('Add Popular Categories')); ?>" data-drawer-subtitle="<?php echo e(__('Choose categories and subcategories from the tree view.')); ?>">+ <?php echo e(__('Add Categories')); ?></a>
                <?php endif; ?>
            </div>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
    <section class="section">
        <div class="card">
            <div class="card-body">
                <div id="pc-toolbar" class="row g-2">
                    <?php if($modules->count() > 1): ?>
                        <div class="col-auto">
                            <select id="filter_module_id" class="form-select module-table-filter" data-table="#popular_categories_table" aria-label="<?php echo e(__('Module')); ?>">
                                <option value=""><?php echo e(__('All Modules')); ?></option>
                                <?php $__currentLoopData = $modules; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $module): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <option value="<?php echo e($module->id); ?>"><?php echo e($module->name); ?></option>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </select>
                        </div>
                    <?php endif; ?>
                    <div class="col-auto">
                        <select id="pc-status-filter" class="form-select module-table-filter" data-table="#popular_categories_table" aria-label="<?php echo e(__('Status')); ?>">
                            <option value=""><?php echo e(__('All Status')); ?></option>
                            <option value="1"><?php echo e(__('Active')); ?></option>
                            <option value="0"><?php echo e(__('Inactive')); ?></option>
                        </select>
                    </div>
                </div>
                <?php
                    $cols = [];
                    if ($modules->count() > 1) {
                        $cols[] = ['field'=>'module_name','title'=>__('Module')];
                    }
                    $cols = array_merge($cols, [
                        ['field'=>'category_name','title'=>__('Category'),'formatter'=>'boldFormatter'],
                        ['field'=>'subcategory_name','title'=>__('Subcategory'),'formatter'=>'dashFormatter'],
                        ['field'=>'used_on','title'=>__('Used On')],
                        ['field'=>'status','title'=>__('Status'),'sortable'=>true,
                            'formatter'=>auth()->user()->can('home-screen-section-update') ? 'statusSwitchFormatter' : 'sliderStatusBadgeFormatter'],
                    ]);
                    if (auth()->user()->can('home-screen-section-update')) {
                        $cols[] = ['field'=>'operate','title'=>__('Action'),'escape'=>false,'align'=>'center'];
                    }
                ?>
                <?php if (isset($component)) { $__componentOriginalc8463834ba515134d5c98b88e1a9dc03 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalc8463834ba515134d5c98b88e1a9dc03 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.data-table','data' => ['id' => 'popular_categories_table','url' => route('home-screen-section.popular-categories.list'),'sortName' => 'sequence','sortOrder' => 'asc','toolbarId' => 'pc-toolbar','tableName' => 'popular_categories','extra' => ['data-query-params' => 'popularCategoriesQueryParams', 'data-id-field' => 'id'],'columns' => $cols]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('data-table'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['id' => 'popular_categories_table','url' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(route('home-screen-section.popular-categories.list')),'sort-name' => 'sequence','sort-order' => 'asc','toolbar-id' => 'pc-toolbar','table-name' => 'popular_categories','extra' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(['data-query-params' => 'popularCategoriesQueryParams', 'data-id-field' => 'id']),'columns' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($cols)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalc8463834ba515134d5c98b88e1a9dc03)): ?>
<?php $attributes = $__attributesOriginalc8463834ba515134d5c98b88e1a9dc03; ?>
<?php unset($__attributesOriginalc8463834ba515134d5c98b88e1a9dc03); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalc8463834ba515134d5c98b88e1a9dc03)): ?>
<?php $component = $__componentOriginalc8463834ba515134d5c98b88e1a9dc03; ?>
<?php unset($__componentOriginalc8463834ba515134d5c98b88e1a9dc03); ?>
<?php endif; ?>
            </div>
        </div>
    </section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.main', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\xampp\htdocs\Buysell Latest Code\buysell_new_admin_demo\resources\views/home_screen_section/popular-categories.blade.php ENDPATH**/ ?>