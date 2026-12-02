<?php $__env->startSection('title'); ?>
    <?php echo e(__('Feature Section')); ?>

<?php $__env->stopSection(); ?>

<?php $__env->startSection('page-title'); ?>
    <div class="page-title">
        <div class="row">
            <div class="col-12 col-md-7 order-md-1 order-last">
                <h4><?php echo $__env->yieldContent('title'); ?></h4>
                <p class="text-muted mb-0"><?php echo e(__('Create and manage reusable dynamic sections for your marketplace.')); ?></p>
            </div>
            <div class="col-12 col-md-5 order-md-2 order-first d-flex justify-content-end align-items-start">
                <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('feature-section-create')): ?>
                    <a data-side-drawer class="btn btn-primary" href="<?php echo e(route('feature-section.create')); ?>"
                        data-drawer-title="<?php echo e(__('Create Feature Section')); ?>" data-drawer-subtitle="<?php echo e(__('Configure a reusable dynamic section for your marketplace.')); ?>">+ <?php echo e(__('Create Section')); ?></a>
                <?php endif; ?>
            </div>
        </div>
    </div>
<?php $__env->stopSection(); ?>
<?php $__env->startSection('content'); ?>
    <section class="section">
        <div class="card">
            <div class="card-body">
                
                <div id="fs-toolbar" class="row g-2">
                    <?php if($modules->count() > 1): ?>
                        <div class="col-auto">
                            <select id="filter_module_id" class="form-select module-table-filter" data-table="#table_list" aria-label="<?php echo e(__('Module')); ?>">
                                <option value=""><?php echo e(__('All Modules')); ?></option>
                                <?php $__currentLoopData = $modules; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $module): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <option value="<?php echo e($module->id); ?>"><?php echo e($module->name); ?></option>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </select>
                        </div>
                    <?php endif; ?>
                    <div class="col-auto fs-category-filter-col">
                        <select id="fs-category-filter" class="form-select module-table-filter" data-table="#table_list" data-category-module="<?php echo e($categoryModuleId); ?>" aria-label="<?php echo e(__('Category')); ?>">
                            <option value=""><?php echo e(__('All Categories')); ?></option>
                            <?php echo $__env->make('category.dropdowntree', ['categories' => $categories], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                        </select>
                    </div>
                    <div class="col-auto">
                        <select id="fs-status-filter" class="form-select module-table-filter" data-table="#table_list" aria-label="<?php echo e(__('Status')); ?>">
                            <option value=""><?php echo e(__('All Status')); ?></option>
                            <option value="1"><?php echo e(__('Active')); ?></option>
                            <option value="0"><?php echo e(__('Inactive')); ?></option>
                        </select>
                    </div>
                </div>
                <small class="text-muted d-block mt-2">* <?php echo e(__("To change the order, Drag the Table column Up & Down")); ?></small>
                <?php
                    $cols = [
                        ['field'=>'style','title'=>__('Preview'),'formatter'=>'styleImageFormatter'],
                        ['field'=>'title','title'=>__('Section'),'sortable'=>true,'formatter'=>'featureSectionTitleFormatter','escape'=>false],
                    ];
                    if ($modules->count() > 1) {
                        $cols[] = ['field'=>'module_name','title'=>__('Module'),'sortable'=>false];
                    }
                    $cols = array_merge($cols, [
                        ['field'=>'style_name','title'=>__('Style'),'formatter'=>'featureSectionStyleFormatter'],
                        ['field'=>'filter','title'=>__('Rule'),'sortable'=>true,'formatter'=>'featureSectionRuleFormatter','escape'=>false],
                        ['field'=>'status','title'=>__('Status'),'sortable'=>true,
                            'formatter'=>auth()->user()->can('feature-section-update') ? 'statusSwitchFormatter' : 'sliderStatusBadgeFormatter'],
                        ['field'=>'used_on','title'=>__('Used On'),'sortable'=>false],
                    ]);
                    if(auth()->user()->canany(['feature-section-update','feature-section-delete'])) {
                        $cols[] = ['field'=>'operate','title'=>__('Action'),'escape'=>false,'sortable'=>false];
                    }
                ?>
                <?php if (isset($component)) { $__componentOriginalc8463834ba515134d5c98b88e1a9dc03 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalc8463834ba515134d5c98b88e1a9dc03 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.data-table','data' => ['id' => 'table_list','url' => route('feature-section.show',1),'clickToSelect' => true,'fixedColumns' => true,'tableName' => 'feature_sections','showExport' => true,'sortName' => 'sequence','sortOrder' => 'asc','exportFileName' => 'featured-section-list','toolbarId' => 'fs-toolbar','extra' => ['data-search-align'=>'right','data-query-params'=>'featureSectionQueryParams','data-id-field'=>'id','data-reorderable-rows'=>'true','data-use-row-attr-func'=>'true'],'columns' => $cols]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('data-table'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['id' => 'table_list','url' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(route('feature-section.show',1)),'click-to-select' => true,'fixed-columns' => true,'table-name' => 'feature_sections','show-export' => true,'sort-name' => 'sequence','sort-order' => 'asc','export-file-name' => 'featured-section-list','toolbar-id' => 'fs-toolbar','extra' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(['data-search-align'=>'right','data-query-params'=>'featureSectionQueryParams','data-id-field'=>'id','data-reorderable-rows'=>'true','data-use-row-attr-func'=>'true']),'columns' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($cols)]); ?>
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

<?php $__env->startSection('script'); ?>
    <script>
        // Category filter follows the module filter (lookup.categories); the table refresh comes from .module-table-filter.
        $('#filter_module_id').on('change', function () {
            loadCategoryOptionsForModule($('#fs-category-filter'), $(this).val() || '');
        });
    </script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.main', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\xampp\htdocs\Buysell Latest Code\buysell_new_admin_demo\resources\views/feature_section/index.blade.php ENDPATH**/ ?>