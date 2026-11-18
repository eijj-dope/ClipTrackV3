<?php

namespace App\Providers;

use App\Models\SiteSetting;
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
        // Emails and texts use the shop name, address and phone the admin set on the Website page
        // (falls back to the .env values if nothing was changed, or before the tables exist).
        try {
            $o = SiteSetting::overrides();
            foreach (['shopName' => 'name', 'address' => 'address', 'phone' => 'phone'] as $from => $to) {
                if (!empty($o[$from])) {
                    config(['clipshop.' . $to => $o[$from]]);
                }
            }
        } catch (\Throwable $e) {
            // not migrated yet
        }
    }
}
