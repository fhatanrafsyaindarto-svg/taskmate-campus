<?php

namespace App\Services;

use App\Models\Task;
use App\Models\User;
use App\Models\WhatsappReminderLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Pengingat WhatsApp otomatis: H-3 / H-2 / H-1 / Hari-H, sesuai pilihan tiap mahasiswa
 * (bawaan: H-2 dan H-1).
 *
 * ================================================================
 *  ALGORITMA (dijalankan setiap jam oleh `php artisan reminders:whatsapp`)
 * ================================================================
 *  1. Cari mahasiswa yang: pengingat WA aktif, punya nomor,
 *     dan jam kirim pilihannya SUDAH TIBA hari ini.
 *  2. Untuk tiap mahasiswa, ambil tugas yang:
 *       - belum selesai                      (Aturan #3)
 *       - deadline-nya belum lewat
 *       - sisa harinya termasuk pilihan mahasiswa, mis. 2 atau 1
 *                                             (Aturan #2: $task->days_left)
 *       - BELUM diingatkan hari ini           (buku catatan)
 *  3. Tidak ada tugas? Lewati. Ada? Susun SATU pesan ringkasan.
 *  4. Kirim lewat Fonnte. Berhasil -> catat di buku catatan.
 *     Gagal -> tidak dicatat, jadi dicoba lagi pada jam berikutnya.
 * ================================================================
 *
 *  Kenapa "jam pilihan SUDAH TIBA" (<=), bukan "jam pilihan = jam sekarang"?
 *  Jika server sempat mati tepat di jam itu, pengingat tetap terkirim
 *  pada jam berikutnya, tidak hilang begitu saja.
 */
class WhatsAppReminder
{
    /** Judul kelompok di pesan WA, urut dari yang paling mendesak. */
    public const GROUP_TITLES = [
        0 => 'Hari ini (Hari-H)',
        1 => 'Besok (H-1)',
        2 => '2 hari lagi (H-2)',
        3 => '3 hari lagi (H-3)',
    ];

    public function __construct(private WhatsAppSender $sender) {}

    /** Langkah 1: mahasiswa yang perlu dicek sekarang. */
    public function dueUsers(): Builder
    {
        return User::query()
            ->where('whatsapp_reminder', true)
            ->whereNotNull('whatsapp_number')
            ->where('whatsapp_hour', '<=', now()->hour);
    }

    /** Langkah 2: tugas mahasiswa yang perlu diingatkan hari ini. */
    public function tasksFor(User $user): Collection
    {
        $alreadySentToday = WhatsappReminderLog::where('sent_on', now()->toDateString())->select('task_id');

        return $user->tasks()
            ->with('course')
            ->where('is_done', false)
            ->where('deadline', '>', now())
            ->whereNotIn('id', $alreadySentToday)
            ->orderBy('deadline')
            ->get()
            ->filter(fn (Task $task) => in_array($task->days_left, $user->whatsapp_days, true))
            ->values();
    }

    /** Langkah 3: susun satu pesan ringkasan (format tebal WhatsApp: *teks*). */
    public function buildMessage(User $user, Collection $tasks): string
    {
        $lines = ["⏰ *Pengingat TaskMate Campus*", '', "Halo {$user->name}, ada {$tasks->count()} tugas yang belum selesai:"];

        foreach (self::GROUP_TITLES as $days => $title) {   // yang paling mendesak ditulis lebih dulu
            $group = $tasks->where('days_left', $days);
            if ($group->isEmpty()) {
                continue;
            }

            $lines[] = '';
            $lines[] = "*{$title}:*";

            foreach ($group as $task) {
                $deadline = $task->deadline->locale('id')->translatedFormat('l, d M · H:i');
                $lines[] = "• {$task->title} — {$task->course->name} ({$deadline} WIB)";
            }
        }

        $lines[] = '';
        $lines[] = 'Buka TaskMate: ' . route('tasks.index');
        $lines[] = 'Semangat mengerjakan! 💪';

        return implode("\n", $lines);
    }

    /**
     * Langkah 4: jalankan semuanya.
     *
     * @return array{sent: int, skipped: int, failed: int}
     */
    public function run(): array
    {
        $summary = ['sent' => 0, 'skipped' => 0, 'failed' => 0];

        $this->dueUsers()->each(function (User $user) use (&$summary) {
            $tasks = $this->tasksFor($user);

            if ($tasks->isEmpty()) {
                $summary['skipped']++;

                return;
            }

            $result = $this->sender->send($user->whatsapp_number, $this->buildMessage($user, $tasks));

            if (! $result['ok']) {
                $summary['failed']++;

                return;   // tidak dicatat -> dicoba lagi jam berikutnya
            }

            foreach ($tasks as $task) {
                WhatsappReminderLog::create([
                    'task_id'     => $task->id,
                    'days_before' => $task->days_left,
                    'sent_on'     => now()->toDateString(),
                ]);
            }
            $summary['sent']++;
        });

        return $summary;
    }
}
