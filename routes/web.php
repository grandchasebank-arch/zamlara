<?php

use App\Http\Controllers\Admin\DepositProofController;
use App\Http\Controllers\Admin\UserImpersonationController;
use App\Http\Controllers\PwaManifestController;
use App\Http\Controllers\Portal\AccountController;
use App\Http\Controllers\Portal\DashboardController;
use App\Http\Controllers\Portal\DepositController;
use App\Http\Controllers\Portal\NotificationController;
use App\Http\Controllers\Portal\ProfileController;
use App\Http\Controllers\Portal\ReceiptController;
use App\Http\Controllers\Portal\UpgradeController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/manifest.webmanifest', PwaManifestController::class)->name('pwa.manifest');

Route::get('/preview-mail', function () {
    abort_unless(app()->environment('local'), 404);

    $which = request()->query('mail', 'test');

    if ($which === 'test') {
        return new \App\Mail\TestEmail;
    }

    $user = \App\Models\User::query()->first();
    $member = $user?->member ?? \App\Models\Member::query()->first();

    abort_if($member === null, 404, 'Create a member first to preview mailables.');

    return match ($which) {
        'welcome' => new \App\Mail\WelcomeMail($member),
        'deposit' => (function () use ($member) {
            $deposit = \App\Models\Deposit::query()->where('member_id', $member->id)->latest()->first()
                ?? \App\Models\Deposit::factory()->underReview()->create(['member_id' => $member->id]);

            return new \App\Mail\DepositStatusMail($member, $deposit, $deposit->status->getValue());
        })(),
        'deposit-confirmed' => (function () use ($member) {
            $deposit = \App\Models\Deposit::query()->where('member_id', $member->id)->latest()->first()
                ?? \App\Models\Deposit::factory()->underReview()->create(['member_id' => $member->id]);

            return new \App\Mail\DepositStatusMail($member, $deposit, 'confirmed');
        })(),
        'upgrade' => (function () use ($member) {
            $upgrade = \App\Models\UpgradeRequest::query()->where('member_id', $member->id)->latest()->first();
            abort_if($upgrade === null, 404, 'No upgrade request to preview.');

            return new \App\Mail\UpgradeStatusMail($member, $upgrade, $upgrade->status);
        })(),
        'receipt' => (function () use ($member) {
            $receipt = \App\Models\PaymentReceipt::query()
                ->whereHas('upgradeRequest', fn ($q) => $q->where('member_id', $member->id))
                ->latest()
                ->first();
            abort_if($receipt === null, 404, 'No payment receipt to preview.');

            return new \App\Mail\ReceiptReviewMail(
                $member,
                $receipt,
                \App\Enums\PaymentReceiptStatus::Accepted,
            );
        })(),
        default => abort(404, 'Unknown mail preview. Try ?mail=welcome|deposit|deposit-confirmed|upgrade|receipt|test'),
    };
})->name('preview-mail');

Route::get('/', function () {
    return Inertia::render('welcome');
})->name('home');

Route::middleware('auth:admin')->group(function () {
    Route::get('admin/switch-user/{user}', [UserImpersonationController::class, 'switch'])
        ->name('admin.switch-user');
    Route::get('admin/deposits/{deposit}/proof', [DepositProofController::class, 'show'])
        ->name('admin.deposits.proof');
});

Route::middleware(['auth', 'portal.member'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');
    Route::get('account', [AccountController::class, 'index'])->name('portal.account');
    Route::get('profile', [ProfileController::class, 'edit'])->name('portal.profile');
    Route::patch('profile', [ProfileController::class, 'update'])->name('portal.profile.update');
    Route::get('deposits', [DepositController::class, 'index'])->name('portal.deposits');
    Route::get('deposits/history', [DepositController::class, 'history'])->name('portal.deposits.history');
    Route::get('deposits/new', [DepositController::class, 'create'])->name('portal.deposits.create');
    Route::post('deposits/start', [DepositController::class, 'start'])->name('portal.deposits.start');
    Route::get('deposits/payment', [DepositController::class, 'payment'])->name('portal.deposits.payment');
    Route::post('deposits', [DepositController::class, 'store'])->name('portal.deposits.store');
    Route::get('deposits/{deposit}', [DepositController::class, 'show'])->name('portal.deposits.show');
    Route::get('deposits/{deposit}/receipt', [DepositController::class, 'receipt'])->name('portal.deposits.receipt');
    Route::get('upgrades', [UpgradeController::class, 'index'])->name('portal.upgrades');
    Route::post('upgrades', [UpgradeController::class, 'store'])->name('portal.upgrades.store');
    Route::delete('upgrades/{upgradeRequest}', [UpgradeController::class, 'destroy'])->name('portal.upgrades.destroy');
    Route::get('receipts', [ReceiptController::class, 'index'])->name('portal.receipts');
    Route::post('receipts', [ReceiptController::class, 'store'])->name('portal.receipts.store');
    Route::get('notifications', [NotificationController::class, 'index'])->name('portal.notifications');
    Route::patch('notifications/read-all', [NotificationController::class, 'markAllRead'])->name('portal.notifications.read-all');
    Route::patch('notifications/{notification}', [NotificationController::class, 'update'])->name('portal.notifications.update');
});

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
