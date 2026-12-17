<?php

namespace App\Providers;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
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
        // Nama hari & bulan dalam Bahasa Indonesia, mis. "Jumat, 12 Desember 2026"
        Carbon::setLocale(config('app.locale'));

        // Kalau APP_URL memakai https:// (hosting dengan SSL), paksa semua link ikut https://
        // agar CSS/JS tidak diblokir browser. Kalau masih http://, dibiarkan apa adanya.
        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        // View Composer: kirim data notifikasi ke layout di SEMUA halaman (lonceng & pop-up).
        View::composer('layouts.app', function ($view) {
            $user = Auth::user();
            $reminders = $user?->reminderTasks() ?? collect();

            // pull() = ambil lalu hapus, sehingga pop-up hanya muncul sekali per login.
            $showPopup = session()->pull('reminder_popup_pending', false)
                && $user?->reminder_popup
                && $reminders->isNotEmpty();

            $view->with([
                'reminders'          => $reminders,
                'showReminderPopup'  => $showPopup,
                'alarm'              => $user ? ['sound' => $user->alarm_sound, 'tasks' => $user->alarmTasks()] : null,
            ]);
        });
    }
}
