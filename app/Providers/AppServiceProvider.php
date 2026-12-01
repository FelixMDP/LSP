<?php

namespace App\Providers;

use App\Models\Pembayaran;
use App\Models\PendaftaranVaksinasi;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View as ViewInstance;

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
        View::composer('partials.app-sidebar', function (ViewInstance $view): void {
            $user = auth()->user();
            $pendingCounts = [
                'accounts' => 0,
                'registrations' => 0,
                'payments' => 0,
            ];

            if ($user->getAttribute('role') === 'admin') {
                $pendingCounts['accounts'] = User::query()
                    ->where('role', 'peserta')
                    ->where('status_akun', 'pending')
                    ->count();
                $pendingCounts['registrations'] = PendaftaranVaksinasi::query()
                    ->where('status_pendaftaran', PendaftaranVaksinasi::STATUS_PENDING)
                    ->count();
                $pendingCounts['payments'] = Pembayaran::query()
                    ->where('status_pembayaran', Pembayaran::STATUS_PENDING)
                    ->count();
            } else {
                $pendingCounts['registrations'] = PendaftaranVaksinasi::query()
                    ->where('user_id', $user->getKey())
                    ->where('status_pendaftaran', PendaftaranVaksinasi::STATUS_PENDING)
                    ->count();
                $pendingCounts['payments'] = Pembayaran::query()
                    ->where('status_pembayaran', Pembayaran::STATUS_PENDING)
                    ->whereHas('pendaftaran', function (Builder $query) use ($user): void {
                        $query->where('user_id', $user->getKey());
                    })
                    ->count();
            }

            $view->with('sidebarNotifications', $pendingCounts);
        });
    }
}
