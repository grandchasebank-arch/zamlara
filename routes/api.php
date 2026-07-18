<?php

use App\Http\Controllers\Admin\MemberBadgeController;
use App\Http\Controllers\Admin\MemberController;
use App\Http\Controllers\Admin\MemberFeatureOverrideController;
use App\Http\Controllers\Admin\ProfitDistributionController as AdminProfitDistributionController;
use App\Http\Controllers\Admin\UpgradeRequestController as AdminUpgradeRequestController;
use App\Http\Controllers\Auth\ApiTokenController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\TierController;
use App\Http\Controllers\User\EventBookingController;
use App\Http\Controllers\User\FeatureFlagController;
use App\Http\Controllers\User\MemberProfileController;
use App\Http\Controllers\User\NotificationController;
use App\Http\Controllers\User\PaymentReceiptController;
use App\Http\Controllers\User\ProfitDistributionController;
use App\Http\Controllers\User\UpgradeRequestController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/tokens', [ApiTokenController::class, 'store'])->middleware('throttle:6,1');

Route::get('/tiers', [TierController::class, 'index']);
Route::get('/settings/public', [SettingsController::class, 'public']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', function (Request $request) {
        return response()->json([
            'success' => true,
            'data' => $request->user()->load('member'),
        ]);
    });

    Route::middleware('member')->group(function () {
        Route::get('/feature-flags', [FeatureFlagController::class, 'index']);
        Route::get('/members/me', [MemberProfileController::class, 'show']);
        Route::patch('/members/me', [MemberProfileController::class, 'update']);
        Route::get('/notifications', [NotificationController::class, 'index']);
        Route::patch('/notifications/read-all', [NotificationController::class, 'markAllRead']);
        Route::patch('/notifications/{notification}', [NotificationController::class, 'update']);
        Route::get('/upgrade-requests', [UpgradeRequestController::class, 'index']);
        Route::post('/upgrade-requests', [UpgradeRequestController::class, 'store']);
        Route::get('/upgrade-requests/{upgradeRequest}', [UpgradeRequestController::class, 'show']);
        Route::delete('/upgrade-requests/{upgradeRequest}', [UpgradeRequestController::class, 'destroy']);
        Route::get('/upgrade-requests/{upgradeRequest}/receipts', [PaymentReceiptController::class, 'index']);
        Route::post('/upgrade-requests/{upgradeRequest}/receipts', [PaymentReceiptController::class, 'store']);
        Route::get('/profit-distributions', [ProfitDistributionController::class, 'index']);
        Route::get('/profit-distributions/{profitDistribution}', [ProfitDistributionController::class, 'show']);
        Route::get('/event-bookings', [EventBookingController::class, 'index']);
        Route::post('/event-bookings', [EventBookingController::class, 'store']);
        Route::delete('/event-bookings/{eventBooking}', [EventBookingController::class, 'destroy']);
    });

    Route::middleware(['member', 'member.admin'])->prefix('admin')->group(function () {
        Route::get('/members', [MemberController::class, 'index']);
        Route::patch('/members/{member}', [MemberController::class, 'update']);
        Route::put('/members/{member}/badge', [MemberBadgeController::class, 'assign']);
        Route::delete('/members/{member}/badge', [MemberBadgeController::class, 'clear']);
        Route::get('/upgrade-requests', [AdminUpgradeRequestController::class, 'index']);
        Route::patch('/upgrade-requests/{upgradeRequest}', [AdminUpgradeRequestController::class, 'update']);
        Route::patch('/receipts/{paymentReceipt}', [AdminUpgradeRequestController::class, 'reviewReceipt']);
        Route::get('/profit-distributions', [AdminProfitDistributionController::class, 'index']);
        Route::get('/members/{member}/feature-overrides', [MemberFeatureOverrideController::class, 'index']);
        Route::put('/members/{member}/feature-overrides/{flagKey}', [MemberFeatureOverrideController::class, 'upsert']);
        Route::delete('/members/{member}/feature-overrides/{flagKey}', [MemberFeatureOverrideController::class, 'destroy']);
    });
});
