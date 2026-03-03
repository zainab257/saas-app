<?php

use App\Http\Controllers\Api\Admin\AdminDashboardController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\OrganizationController;
use App\Http\Controllers\Api\ProjectController;
use App\Http\Controllers\Api\SubscriptionController;
use App\Http\Middleware\EnsureOrganizationMember;
use App\Http\Middleware\EnsureUserIsAdmin;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Auth Routes
|--------------------------------------------------------------------------
*/
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

/*
|--------------------------------------------------------------------------
| Subscription Plans (public)
|--------------------------------------------------------------------------
*/
Route::get('/plans', [SubscriptionController::class, 'plans']);

/*
|--------------------------------------------------------------------------
| Authenticated Routes
|--------------------------------------------------------------------------
*/
Route::middleware('auth:sanctum')->group(function () {

    // Auth
    Route::get('/user', [AuthController::class, 'user']);
    Route::post('/logout', [AuthController::class, 'logout']);

    // Organizations
    Route::apiResource('organizations', OrganizationController::class);

    // Organization-scoped routes
    Route::prefix('organizations/{organization}')->middleware(EnsureOrganizationMember::class)->group(function () {

        // Dashboard
        Route::get('/dashboard', [DashboardController::class, 'index']);

        // Members
        Route::get('/members', [OrganizationController::class, 'members']);
        Route::post('/members', [OrganizationController::class, 'inviteMember']);
        Route::delete('/members/{user}', [OrganizationController::class, 'removeMember']);

        // Projects
        Route::apiResource('projects', ProjectController::class);

        // Billing / Subscriptions
        Route::prefix('billing')->group(function () {
            Route::get('/status', [SubscriptionController::class, 'status']);
            Route::post('/subscribe', [SubscriptionController::class, 'subscribe']);
            Route::post('/swap', [SubscriptionController::class, 'swap']);
            Route::post('/cancel', [SubscriptionController::class, 'cancel']);
            Route::post('/resume', [SubscriptionController::class, 'resume']);
            Route::get('/portal', [SubscriptionController::class, 'billingPortal']);
        });
    });

    /*
    |--------------------------------------------------------------------------
    | Admin Routes (SaaS Owner)
    |--------------------------------------------------------------------------
    */
    Route::prefix('admin')->middleware(EnsureUserIsAdmin::class)->group(function () {
        Route::get('/stats', [AdminDashboardController::class, 'stats']);
        Route::get('/revenue', [AdminDashboardController::class, 'revenue']);
        Route::get('/activity', [AdminDashboardController::class, 'activity']);
        Route::get('/settings', [AdminDashboardController::class, 'settings']);

        // Users management
        Route::get('/users', [AdminDashboardController::class, 'users']);
        Route::post('/users', [AdminDashboardController::class, 'storeUser']);
        Route::get('/users/{user}', [AdminDashboardController::class, 'showUser']);
        Route::put('/users/{user}', [AdminDashboardController::class, 'updateUser']);
        Route::post('/users/{user}/toggle-admin', [AdminDashboardController::class, 'toggleAdmin']);
        Route::delete('/users/{user}', [AdminDashboardController::class, 'deleteUser']);

        // Organizations management
        Route::get('/organizations', [AdminDashboardController::class, 'organizations']);
        Route::post('/organizations', [AdminDashboardController::class, 'storeOrganization']);
        Route::get('/organizations/{organization}', [AdminDashboardController::class, 'showOrganization']);
        Route::delete('/organizations/{organization}', [AdminDashboardController::class, 'deleteOrganization']);

        // Projects management
        Route::get('/projects', [AdminDashboardController::class, 'projects']);
        Route::post('/projects', [AdminDashboardController::class, 'storeProject']);

        // Subscriptions
        Route::get('/subscriptions', [AdminDashboardController::class, 'subscriptions']);
    });
});
