<?php

namespace App\Listeners;

use Illuminate\Auth\Events\Login;

/**
 * Setiap kali mahasiswa berhasil login, tandai di session bahwa
 * pop-up pengingat perlu ditampilkan SEKALI di halaman berikutnya.
 * (Listener ini ditemukan otomatis oleh Laravel lewat type-hint event Login.)
 */
class QueueReminderPopup
{
    public function handle(Login $event): void
    {
        session()->put('reminder_popup_pending', true);
    }
}
