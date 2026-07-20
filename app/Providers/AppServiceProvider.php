<?php

namespace App\Providers;

use App\Models\Deposit;
use App\Models\Member;
use App\Models\PaymentReceipt;
use App\Models\Settings;
use App\Models\UpgradeRequest;
use App\Observers\DepositObserver;
use App\Observers\PaymentReceiptObserver;
use App\Observers\UpgradeRequestObserver;
use App\Support\SiteBranding;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Schema;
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

        Deposit::observe(DepositObserver::class);
        PaymentReceipt::observe(PaymentReceiptObserver::class);
        UpgradeRequest::observe(UpgradeRequestObserver::class);
        UpgradeRequest::observe(UpgradeRequestObserver::class);

        $this->configureMailFromSettings();

        if (Config::get('database.default') === 'sqlite') {
            $database = Config::get('database.connections.sqlite.database');

            if (is_string($database) && $database !== ':memory:' && ! file_exists($database)) {
                touch($database);
            }
        }
    }

    private function configureMailFromSettings(): void
    {
        try {
            if (! Schema::hasTable('settings')) {
                return;
            }

            $settings = Settings::current();

            if (filled($settings->mail_from_email)) {
                Config::set('mail.from.address', $settings->mail_from_email);
            }

            if (filled($settings->mail_from_name)) {
                Config::set('mail.from.name', $settings->mail_from_name);
            }

            if (filled($settings->mail_reply_to)) {
                Config::set('mail.reply_to', [
                    'address' => $settings->mail_reply_to,
                    'name' => $settings->mail_from_name ?? SiteBranding::name(),
                ]);
            }
        } catch (\Throwable) {
            // Database may be unavailable during early boot or migrations.
        }
    }
}
