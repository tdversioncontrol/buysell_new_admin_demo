<?php $__env->startSection('title'); ?>
    <?php echo e(__("Categories")); ?>

<?php $__env->stopSection(); ?>

<?php $__env->startSection('page-title'); ?>
    <div class="page-title">
        <div class="row align-items-center">
            <div class="col-12 col-md-6">
                <h4 class="mb-0"><?php echo $__env->yieldContent('title'); ?></h4>
                <p class="text-muted mb-0"><?php echo e(__('Manage categories and subcategories for active modules.')); ?></p>
            </div>
            <div class="col-12 col-md-6 d-flex justify-content-end">
                <?php if(!empty($category)): ?>
                    <a class="btn btn-primary me-2" href="<?php echo e(route('category.index')); ?>">< <?php echo e(__("Back to All Categories")); ?> </a>
                    <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('category-create')): ?>
                        <a class="btn btn-primary me-2" href="<?php echo e(route('category.create', ['id' => $category->id])); ?>" data-side-drawer data-drawer-title="<?php echo e(__('Add Subcategory')); ?>" data-drawer-subtitle="<?php echo e(__('Fill in the details and save your changes.')); ?>">+ <?php echo e(__("Add Subcategory")); ?> - /<?php echo e($category->name); ?> </a>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="d-flex flex-wrap gap-2">
                        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('category-create')): ?>
                            <a class="btn btn-primary" href="<?php echo e(route('category.create')); ?>" data-side-drawer data-drawer-title="<?php echo e(__('Add Category')); ?>" data-drawer-subtitle="<?php echo e(__('Fill in the details and save your changes.')); ?>">+ <?php echo e(__("Add Category")); ?> </a>
                            <a href="<?php echo e(route('category.bulk-upload')); ?>" class="btn btn-light border">
                                <i class="ph-bold ph-upload-simple"></i> <span class="d-none d-sm-inline"><?php echo e(__("Bulk Upload")); ?></span><span class="d-sm-none"><?php echo e(__("Upload")); ?></span>
                            </a>
                        <?php endif; ?>
                        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('category-update')): ?>
                            <a href="<?php echo e(route('category.bulk-update')); ?>" class="btn btn-light border">
                                <i class="ph-bold ph-note-pencil"></i> <span class="d-none d-sm-inline"><?php echo e(__("Bulk Update")); ?></span><span class="d-sm-none"><?php echo e(__("Update")); ?></span>
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
    <?php
        // Module icon: the uploaded icon, else a generic one.
        $moduleIcon = fn ($module) => $module?->icon
            ? '<img src="'.e($module->icon).'" alt="" data-no-auto-error>'
            : '<i class="ph-fill ph-squares-four"></i>';
        $statLine = fn ($stat) => __(':categories Categories', ['categories' => $stat['categories']]).' · '
            .__(':subcategories Subcategories', ['subcategories' => $stat['subcategories']]).' · '
            .__(':listings Active Listings', ['listings' => number_format($stat['listings'])]);
    ?>
    <section class="section category-index-page">
        <?php if($modules->count() > 1): ?>
            
            <nav class="cat-module-tabs" role="tablist">
                <a href="<?php echo e(route('category.index')); ?>" class="cat-module-tab <?php echo e($selectedModule ? '' : 'active'); ?>"><i class="ph-fill ph-stack"></i> <?php echo e(__('All Modules')); ?></a>
                <?php $__currentLoopData = $modules; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $module): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <a href="<?php echo e(route('category.index', ['module_id' => $module->id])); ?>" class="cat-module-tab <?php echo e($selectedModule?->id === $module->id ? 'active' : ''); ?>">
                        <span class="cat-module-tab-icon"><?php echo $moduleIcon($module); ?></span> <?php echo e($module->name); ?>

                    </a>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </nav>
        <?php endif; ?>

        <?php if(! $selectedModule): ?>
            
            <?php $__currentLoopData = $overview; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $group): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <div class="card cat-overview-card">
                    <a class="cat-module-head" href="<?php echo e(route('category.index', ['module_id' => $group['module']->id])); ?>">
                        <span class="cat-module-icon"><?php echo $moduleIcon($group['module']); ?></span>
                        <span class="flex-grow-1">
                            <strong class="d-block"><?php echo e($group['module']->name); ?></strong>
                            <small class="text-muted cat-stat-categories"><?php echo e($statLine($group['stats'])); ?></small>
                        </span>
                        <span class="badge cat-count-badge"><?php echo e(__(':count Categories', ['count' => $group['stats']['categories']])); ?></span>
                        <i class="ph-bold ph-caret-right cat-chevron"></i>
                    </a>
                    <?php $__empty_1 = true; $__currentLoopData = $group['categories']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $category): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <div class="cat-overview-row">
                            <span class="cat-overview-name"><?php echo e($category->name); ?></span>
                            <a href="<?php echo e(url('category/'.$category->id.'/custom-fields')); ?>" class="cat-overview-fields"><i class="ph-bold ph-list-bullets"></i> <?php echo e(__(':count Custom Fields', ['count' => $category->custom_fields_count])); ?></a>
                            <span class="cat-overview-ads"><?php echo e(__(':count Ads', ['count' => number_format($category->all_items_count)])); ?></span>
                        </div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <div class="cat-overview-row text-muted"><?php echo e(__('No categories yet.')); ?></div>
                    <?php endif; ?>
                    <?php if($group['stats']['categories'] > 0): ?>
                        <a class="cat-overview-more" href="<?php echo e(route('category.index', ['module_id' => $group['module']->id])); ?>">
                            <?php echo e(__('View all :count categories', ['count' => $group['stats']['categories']])); ?> <i class="ph-bold ph-arrow-right"></i>
                        </a>
                    <?php endif; ?>
                </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        <?php else: ?>
            
            <div class="card cat-table-card">
                <div class="cat-module-head">
                    <span class="cat-module-icon"><?php echo $moduleIcon($selectedModule); ?></span>
                    <span class="flex-grow-1">
                        <strong class="d-block"><?php echo e($selectedModule->name); ?></strong>
                        <small class="text-muted cat-stat-categories"><?php echo e($statLine($stats[$selectedModule->id] ?? ['categories' => 0, 'subcategories' => 0, 'listings' => 0])); ?></small>
                    </span>
                    <a href="<?php echo e(route('category.order')); ?>" class="btn btn-light border btn-sm"><i class="ph-bold ph-arrows-down-up"></i> <?php echo e(__('Set Order of Categories')); ?></a>
                </div>
                <div class="card-body">
                    <input type="hidden" id="filter_module_id" value="<?php echo e($modules->count() > 1 ? $selectedModule->id : ''); ?>">
                    <?php
                        $cols = [
                            // Hidden by default (column picker).
                            ['field'=>'id','title'=>__('ID'),'align'=>'center','sortable'=>true,'visible'=>false],
                            ['field'=>'name','title'=>__('Category'),'sortable'=>true,'formatter'=>'categoryTreeNameFormatter','escape'=>false],
                            ['field'=>'image','title'=>__('Image'),'align'=>'center','formatter'=>'imageFormatter'],
                            ['field'=>'subcategories_count','title'=>__('Subcategories'),'sortable'=>false,'formatter'=>'categoryCountFormatter'],
                            ['field'=>'custom_fields_count','title'=>__('Fields'),'sortable'=>false,'formatter'=>'categoryFieldsFormatter','escape'=>false],
                            ['field'=>'advertisements_count','title'=>__('Listings'),'sortable'=>true,'formatter'=>'categoryCountFormatter'],
                        ];
                        if(auth()->user()->can('category-update')) {
                            $cols[] = ['field'=>'status','title'=>__('Status'),'sortable'=>true,'formatter'=>'statusSwitchFormatter'];
                        }
                        if(auth()->user()->canany(['category-update','category-delete'])) {
                            $cols[] = ['field'=>'operate','title'=>__('Actions'),'escape'=>false,'sortable'=>false];
                        }
                    ?>
                    <?php if (isset($component)) { $__componentOriginalc8463834ba515134d5c98b88e1a9dc03 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalc8463834ba515134d5c98b88e1a9dc03 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.data-table','data' => ['id' => 'table_list','url' => route('category.show', 0),'clickToSelect' => true,'sortName' => 'sequence','sortOrder' => 'asc','tableName' => 'categories','mobileResponsive' => false,'showExport' => true,'exportFileName' => 'category-list','extra' => ['data-search-align'=>'right','data-query-params'=>'moduleQueryParams','data-use-row-attr-func'=>'true'],'columns' => $cols]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('data-table'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['id' => 'table_list','url' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(route('category.show', 0)),'click-to-select' => true,'sort-name' => 'sequence','sort-order' => 'asc','table-name' => 'categories','mobile-responsive' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(false),'show-export' => true,'export-file-name' => 'category-list','extra' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(['data-search-align'=>'right','data-query-params'=>'moduleQueryParams','data-use-row-attr-func'=>'true']),'columns' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($cols)]); ?>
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
        <?php endif; ?>
    </section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.main', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\xampp\htdocs\Buysell Latest Code\buysell_new_admin_demo\resources\views/category/index.blade.php ENDPATH**/ ?>