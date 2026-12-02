<?php $__env->startSection('title'); ?>
    <?php echo e(__('Modules')); ?>

<?php $__env->stopSection(); ?>

<?php $__env->startSection('page-title'); ?>
    <div class="page-title">
        <div class="row align-items-center">
            <div class="col-12 col-md-7">
                <h4 class="mb-1"><?php echo $__env->yieldContent('title'); ?></h4>
                <p class="text-muted small mb-0"><?php echo e(__('Manage marketplace modules and control which business areas are available on your platform.')); ?></p>
            </div>
            <div class="col-12 col-md-5 d-flex justify-content-md-end mt-3 mt-md-0">
                
                <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('module-update')): ?>
                    <a href="<?php echo e(route('plugin-manager.index')); ?>" class="btn btn-primary">
                        <i class="ph-bold ph-plus me-1"></i><?php echo e(__('Add Module')); ?>

                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
    <section class="section">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
            <ul class="nav underline-tabs" id="moduleTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" data-filter="all" type="button">
                        <?php echo e(__('All Modules')); ?> <span class="tab-count">(<?php echo e($moduleCounts['all']); ?>)</span>
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" data-filter="active" type="button">
                        <?php echo e(__('Active')); ?> <span class="tab-count">(<?php echo e($moduleCounts['active']); ?>)</span>
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" data-filter="inactive" type="button">
                        <?php echo e(__('Inactive')); ?> <span class="tab-count">(<?php echo e($moduleCounts['inactive']); ?>)</span>
                    </button>
                </li>
            </ul>
        </div>

        <div id="module-list" class="d-flex flex-column gap-3">
            <?php $__currentLoopData = $modules; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $module): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php
                    $isLastActive = $module->status && $activeModuleIds->count() === 1 && $activeModuleIds->contains($module->id);
                    $moduleStats = $stats[$module->id] ?? ['categories' => 0, 'fields' => 0, 'listings' => 0, 'packages' => 0];
                    $license = $module->plugin_slug ? ($licenses[$module->plugin_slug] ?? null) : null;
                ?>
                <div class="card module-card shadow-sm mb-0" data-status="<?php echo e($module->status ? 'active' : 'inactive'); ?>">
                    <div class="card-body">
                        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
                            <div class="d-flex gap-3">
                                <div class="module-card-icon">
                                    <img src="<?php echo e($module->icon); ?>" alt="<?php echo e($module->name); ?>" onerror="onErrorImage(event)">
                                </div>
                                <div>
                                    <div class="d-flex align-items-center gap-2 flex-wrap">
                                        <span class="fw-bold fs-6"><?php echo e($module->name); ?></span>
                                        <?php if($module->status): ?>
                                            <span class="badge rounded-pill text-bg-success-subtle text-success"><?php echo e(__('Active')); ?></span>
                                        <?php else: ?>
                                            <span class="badge rounded-pill text-bg-secondary-subtle text-secondary"><?php echo e(__('Inactive')); ?></span>
                                        <?php endif; ?>
                                        <?php if($module->isDefault()): ?>
                                            <span class="badge rounded-pill text-bg-info-subtle text-info"><?php echo e(__('Default')); ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <p class="text-muted small mb-1"><?php echo e($module->description); ?></p>
                                    <div class="d-flex flex-wrap gap-3 small text-muted">
                                        <span><i class="ph ph-link me-1"></i>/<?php echo e($module->path_prefix); ?></span>
                                    </div>
                                </div>
                            </div>

                            <div class="d-flex align-items-center gap-3">
                                <div class="module-stat">
                                    <div class="module-stat-value"><?php echo e(number_format($moduleStats['categories'])); ?></div>
                                    <div class="module-stat-label"><?php echo e(__('Categories')); ?></div>
                                </div>
                                <div class="module-stat">
                                    <div class="module-stat-value"><?php echo e(number_format($moduleStats['fields'])); ?></div>
                                    <div class="module-stat-label"><?php echo e(__('Fields')); ?></div>
                                </div>
                                <div class="module-stat">
                                    <div class="module-stat-value text-primary"><?php echo e(number_format($moduleStats['listings'])); ?></div>
                                    <div class="module-stat-label"><?php echo e(__('Listings')); ?></div>
                                </div>
                                <div class="module-stat">
                                    <div class="module-stat-value"><?php echo e(number_format($moduleStats['packages'])); ?></div>
                                    <div class="module-stat-label"><?php echo e(__('Packages')); ?></div>
                                </div>

                                <div class="module-stats-divider d-none d-md-block"></div>

                                <div class="dropdown">
                                    <button class="btn btn-sm btn-light border" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                        <i class="ph ph-dots-three-vertical"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end">
                                        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('module-update')): ?>
                                            <li>
                                                <a class="dropdown-item" data-side-drawer href="<?php echo e(route('modules.edit', $module->id)); ?>">
                                                    <i class="ph ph-pencil-simple me-2"></i><?php echo e(__('Edit')); ?>

                                                </a>
                                            </li>
                                            <li>
                                                <a class="dropdown-item module-status-toggle <?php echo e($isLastActive ? 'disabled' : ''); ?>"
                                                   href="#"
                                                   data-id="<?php echo e($module->id); ?>"
                                                   data-status="<?php echo e($module->status ? 1 : 0); ?>"
                                                   <?php if($isLastActive): ?> title="<?php echo e(__('At least one module must stay active')); ?>" <?php endif; ?>>
                                                    <?php if($module->status): ?>
                                                        <i class="ph ph-pause-circle me-2"></i><?php echo e(__('Deactivate')); ?>

                                                    <?php else: ?>
                                                        <i class="ph ph-play-circle me-2"></i><?php echo e(__('Activate')); ?>

                                                    <?php endif; ?>
                                                </a>
                                            </li>
                                        <?php endif; ?>
                                        <?php if($license): ?>
                                            <li>
                                                <a class="dropdown-item" href="<?php echo e(route('plugin-manager.index')); ?>">
                                                    <i class="ph ph-key me-2"></i><?php echo e(__('Manage License')); ?>

                                                </a>
                                            </li>
                                        <?php endif; ?>
                                        <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('module-update')): ?>
                                            <li><hr class="dropdown-divider"></li>
                                            <li>
                                                <a class="dropdown-item text-danger module-delete <?php echo e($isLastActive ? 'disabled' : ''); ?>"
                                                   href="#"
                                                   data-id="<?php echo e($module->id); ?>"
                                                   data-name="<?php echo e($module->name); ?>"
                                                   <?php if($isLastActive): ?> title="<?php echo e(__('At least one module must stay active')); ?>" <?php endif; ?>>
                                                    <i class="ph ph-trash me-2"></i><?php echo e(__('Delete')); ?>

                                                </a>
                                            </li>
                                        <?php endif; ?>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>

        
        <div class="mt-3">
            <?php echo e($modules->links()); ?>

        </div>
    </section>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('script'); ?>
    <script>
        // All / Active / Inactive tabs — pure client-side filtering, no server round trip.
        document.querySelectorAll('#moduleTabs .nav-link').forEach(function (tab) {
            tab.addEventListener('click', function () {
                document.querySelectorAll('#moduleTabs .nav-link').forEach(t => t.classList.remove('active'));
                this.classList.add('active');

                const filter = this.getAttribute('data-filter');
                document.querySelectorAll('#module-list > [data-status]').forEach(function (card) {
                    card.style.display = (filter === 'all' || card.getAttribute('data-status') === filter) ? '' : 'none';
                });
            });
        });

        $(document).on('click', '.module-status-toggle', function (e) {
            e.preventDefault();
            if ($(this).hasClass('disabled')) {
                return;
            }

            const id = $(this).data('id');
            const willActivate = $(this).data('status') == 0;

            Swal.fire({
                title: "<?php echo e(__('Are you sure?')); ?>",
                text: willActivate
                    ? "<?php echo e(__('This will activate the module.')); ?>"
                    : "<?php echo e(__('This will deactivate the module.')); ?>",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: "<?php echo e(__('Yes')); ?>",
            }).then((result) => {
                if (!result.isConfirmed) {
                    return;
                }

                ajaxRequest('PUT', window.baseurl + 'common/change-status', {
                    id: id,
                    table: 'modules',
                    status: willActivate ? 1 : 0,
                }, null, function (response) {
                    showSuccessToast(response.message);
                    location.reload();
                }, function (error) {
                    showErrorToast(error.message);
                });
            });
        });

        $(document).on('click', '.module-delete', function (e) {
            e.preventDefault();
            if ($(this).hasClass('disabled')) {
                return;
            }

            const id = $(this).data('id');
            const name = $(this).data('name');

            Swal.fire({
                title: "<?php echo e(__('Are you sure?')); ?>",
                text: "<?php echo e(__('This will permanently delete')); ?> " + name + ".",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: "<?php echo e(__('Yes, delete it!')); ?>",
            }).then((result) => {
                if (!result.isConfirmed) {
                    return;
                }

                ajaxRequest('DELETE', window.baseurl + 'modules/' + id, {}, null, function (response) {
                    showSuccessToast(response.message);
                    location.reload();
                }, function (error) {
                    showErrorToast(error.message);
                });
            });
        });
    </script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.main', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\xampp\htdocs\Buysell Latest Code\buysell_new_admin_demo\resources\views/modules/index.blade.php ENDPATH**/ ?>