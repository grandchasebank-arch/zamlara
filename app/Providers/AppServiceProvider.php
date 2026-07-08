<?php

namespace App\Providers;

use App\Models\Member;
use App\Models\PaymentReceipt;
use App\Models\UpgradeRequest;
use App\Observers\PaymentReceiptObserver;
use App\Observers\UpgradeRequestObserver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Request::macro('member', function (): ?Member {
            /** @var Request $this */
            return $this->user()?->member;
        });

        PaymentReceipt::observe(PaymentReceiptObserver::class);
        UpgradeRequest::observe(UpgradeRequestObserver::class);

        if (Config::get('database.default') === 'sqlite') {
            $database = Config::get('database.connections.sqlite.database');

            if (is_string($database) && $database !== ':memory:' && ! file_exists($database)) {
                touch($database);
            }
        }
    }
}
