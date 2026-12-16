<?php

namespace App\Console\Commands;

use App\Services\WhatsAppReminder;
use App\Services\WhatsAppSender;
use Illuminate\Console\Command;

/**
 * php artisan reminders:whatsapp
 *
 * Dijalankan setiap jam:
 *   - di Railway oleh Cron Service (lihat README, bagian Deploy),
 *   - di laptop oleh `php artisan schedule:work` (lihat routes/console.php).
 */
class SendWhatsAppReminders extends Command
{
    protected $signature = 'reminders:whatsapp';

    protected $description = 'Kirim pengingat WhatsApp (H-3/H-2/H-1/Hari-H sesuai pilihan) ke mahasiswa yang jam kirimnya sudah tiba';

    public function handle(WhatsAppReminder $reminder, WhatsAppSender $sender): int
    {
        if (! $sender->isConfigured()) {
            $this->warn('FONNTE_TOKEN belum diisi. Pengingat WhatsApp tidak dikirim.');

            return self::SUCCESS;
        }

        $this->info('Mengecek pengingat WhatsApp: ' . now()->format('d-m-Y H:i') . ' WIB');

        $summary = $reminder->run();

        $this->info("Terkirim: {$summary['sent']} · Tidak ada tugas untuk diingatkan: {$summary['skipped']} · Gagal: {$summary['failed']}");

        if ($summary['failed'] > 0) {
            $this->warn('Sebagian pesan gagal (lihat log). Akan dicoba lagi pada jam berikutnya.');
        }

        // Selalu SUCCESS: jika FAILURE, Railway bisa langsung mengulang perintah ini berkali-kali.
        // Percobaan ulang yang benar sudah diatur sendiri: setiap jam.
        return self::SUCCESS;
    }
}
