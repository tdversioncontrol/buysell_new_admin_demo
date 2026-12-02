<?php $__env->startSection('title'); ?>
    <?php echo e(__('Slider')); ?>

<?php $__env->stopSection(); ?>

<?php $__env->startSection('page-title'); ?>
    <div class="page-title">
        <div class="row">
            <div class="col-12 col-md-7 order-md-1 order-last">
                <h4><?php echo $__env->yieldContent('title'); ?></h4>
                <p class="text-muted mb-0"><?php echo e(__('Create and manage promotional sliders used across your marketplace homepages.')); ?></p>
            </div>
            <div class="col-12 col-md-5 order-md-2 order-first d-flex justify-content-end align-items-start">
                <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('slider-create')): ?>
                    <a data-side-drawer class="btn btn-primary" href="<?php echo e(route('slider.create')); ?>"
                        data-drawer-title="<?php echo e(__('Create Slider')); ?>" data-drawer-subtitle="<?php echo e(__('Update configuration and save your changes.')); ?>">+ <?php echo e(__('Create Slider')); ?></a>
                <?php endif; ?>
            </div>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
    <section class="section">
        <div class="card">
            <div class="card-body">
                
                <div id="slider-toolbar" class="row g-2">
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
                    <div class="col-auto">
                        <select id="slider-platform-filter" class="form-select module-table-filter" data-table="#table_list" aria-label="<?php echo e(__('Platform')); ?>">
                            <option value=""><?php echo e(__('All Platforms')); ?></option>
                            <option value="web"><?php echo e(__('Web Interface')); ?></option>
                            <option value="app"><?php echo e(__('Mobile App')); ?></option>
                        </select>
                    </div>
                    <div class="col-auto">
                        <select id="slider-status-filter" class="form-select module-table-filter" data-table="#table_list" aria-label="<?php echo e(__('Status')); ?>">
                            <option value=""><?php echo e(__('All Status')); ?></option>
                            <option value="1"><?php echo e(__('Active')); ?></option>
                            <option value="0"><?php echo e(__('Inactive')); ?></option>
                        </select>
                    </div>
                </div>
                <?php
                    $cols = [
                        // Hidden by default; switch it on from the table's column picker (handy when debugging).
                        ['field'=>'id','title'=>__('ID'),'sortable'=>true,'visible'=>false],
                        ['field'=>'image','title'=>__('Preview'),'sortable'=>false,'formatter'=>'imageFormatter'],
                        ['field'=>'name','title'=>__('Slider'),'sortable'=>true,'formatter'=>'sliderTitleFormatter','escape'=>false],
                    ];
                    if ($modules->count() > 1) {
                        $cols[] = ['field'=>'module_name','title'=>__('Module'),'sortable'=>false];
                    }
                    $cols = array_merge($cols, [
                        ['field'=>'destination_label','title'=>__('Destination'),'sortable'=>false,'formatter'=>'sliderDestinationFormatter','escape'=>false],
                        ['field'=>'location_label','title'=>__('Location'),'sortable'=>false],
                        // Toggle for staff who may update sliders; a read-only badge otherwise.
                        ['field'=>'status','title'=>__('Status'),'sortable'=>true,
                            'formatter'=>auth()->user()->can('slider-update') ? 'statusSwitchFormatter' : 'sliderStatusBadgeFormatter'],
                    ]);
                    if(auth()->user()->can('slider-delete')) {
                        $cols[] = ['field'=>'operate','title'=>__('Action'),'escape'=>false,'align'=>'center','sortable'=>false];
                    }
                ?>
                <?php if (isset($component)) { $__componentOriginalc8463834ba515134d5c98b88e1a9dc03 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalc8463834ba515134d5c98b88e1a9dc03 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.data-table','data' => ['id' => 'table_list','url' => route('slider.show',1),'clickToSelect' => true,'fixedColumns' => true,'showExport' => true,'exportFileName' => 'slider-list','toolbarId' => 'slider-toolbar','extra' => ['data-query-params'=>'sliderQueryParams','data-id-field'=>'id','data-search-align'=>'right'],'tableName' => 'sliders','columns' => $cols]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('data-table'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['id' => 'table_list','url' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(route('slider.show',1)),'click-to-select' => true,'fixed-columns' => true,'show-export' => true,'export-file-name' => 'slider-list','toolbar-id' => 'slider-toolbar','extra' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(['data-query-params'=>'sliderQueryParams','data-id-field'=>'id','data-search-align'=>'right']),'table-name' => 'sliders','columns' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($cols)]); ?>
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



<?php echo $__env->make('layouts.main', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\xampp\htdocs\Buysell Latest Code\buysell_new_admin_demo\resources\views/slider/index.blade.php ENDPATH**/ ?>