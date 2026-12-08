<?php

namespace App\Providers;

use App\Models\WaChatSession;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Throwable;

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
        View::composer('layouts.admin', function ($view): void {
            $handoffCount = 0;

            try {
                if (Schema::hasTable('wa_chat_sessions')) {
                    $handoffCount = WaChatSession::activeHandoff()->count();
                }
            } catch (Throwable) {
                $handoffCount = 0;
            }

            $view->with('handoffCount', $handoffCount);
        });
    }
}
