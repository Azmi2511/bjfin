<?php

namespace App\Providers;

use App\Models\Transaksi;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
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
        if (app()->environment('production')) {
            URL::forceScheme('https');
        }

        // Share pending validation count and recent notifications with all views
        View::composer('*', function ($view) {
            if (!app()->runningInConsole() && \Illuminate\Support\Facades\Schema::hasTable('transactions')) {
                try {
                    $pendingValidationCount = Transaksi::where('status', 'menunggu')->count();
                    $recentPendingTransactions = Transaksi::with('unitUsaha')
                        ->where('status', 'menunggu')
                        ->latest('tanggal')
                        ->latest('id_transaksi')
                        ->take(5)
                        ->get();

                    $view->with('pendingValidationCount', $pendingValidationCount);
                    $view->with('recentPendingTransactions', $recentPendingTransactions);
                } catch (\Throwable $e) {
                    $view->with('pendingValidationCount', 0);
                    $view->with('recentPendingTransactions', collect());
                }
            } else {
                $view->with('pendingValidationCount', 0);
                $view->with('recentPendingTransactions', collect());
            }
        });
    }
}

