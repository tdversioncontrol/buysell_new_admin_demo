{{-- Sidebar → Package Management → Featured Packages (PromotionPlanController::index). --}}
@extends('packages.partials.list', [
    'title' => __('Featured Packages'),
    'createLabel' => __('Create Featured Package'),
    'exportName' => 'featured-package-list',
    'showVideoColumn' => false,
])
