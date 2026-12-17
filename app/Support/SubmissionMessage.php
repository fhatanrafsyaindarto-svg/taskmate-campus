<?php

namespace App\Support;

use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * Teks pengumpulan tugas yang sopan, siap disalin ke WhatsApp/email/e-learning.
 * Berbasis template (tanpa AI), diisi dari data tugas & profil mahasiswa.
 *
 *   islami -> dibuka "Assalamu'alaikum ..." dan ditutup "Wassalamu'alaikum ..."
 *   formal -> dibuka "Selamat pagi/siang/sore/malam" sesuai jam
 *
 * Jika tugas sudah lewat deadline (dan belum selesai), kalimatnya otomatis
 * menyertakan permohonan maaf atas keterlambatan.
 */
class SubmissionMessage
{
    public const STYLES = [
        'islami' => 'Islami',
        'formal' => 'Formal Umum',
    ];

    /** @return array<string, string> gaya => teks */
    public static function all(Task $task, User $user): array
    {
        $texts = [];
        foreach (array_keys(self::STYLES) as $style) {
            $texts[$style] = self::make($task, $user, $style);
        }

        return $texts;
    }

    public static function make(Task $task, User $user, string $style = 'islami'): string
    {
        $late = ! $task->is_done && $task->deadline->isPast();

        $opening = $style === 'islami'
            ? "Assalamu'alaikum warahmatullahi wabarakatuh."
            : self::greeting(now()) . ', Bapak/Ibu.';

        $closing = $style === 'islami'
            ? "Wassalamu'alaikum warahmatullahi wabarakatuh."
            : 'Hormat saya,';

        $request = $late
            ? "Mohon maaf mengganggu waktunya, Bapak/Ibu. Izin mengumpulkan tugas “{$task->title}” mata kuliah {$task->course->name}. "
              . 'Saya mohon maaf karena pengumpulan ini melewati batas waktu yang telah ditentukan.'
            : "Mohon maaf mengganggu waktunya, Bapak/Ibu. Izin mengumpulkan tugas “{$task->title}” mata kuliah {$task->course->name}.";

        $identity = ['Nama: ' . $user->name];
        $identity[] = 'NIM: ' . ($user->nim ?: '(belum diisi)');
        if ($user->prodi) {
            $identity[] = 'Prodi: ' . $user->prodi . ($user->semester ? ' – Semester ' . $user->semester : '');
        } elseif ($user->semester) {
            $identity[] = 'Semester ' . $user->semester;
        }

        $thanks = $late
            ? 'Terima kasih atas perhatian dan kebijaksanaan Bapak/Ibu.'
            : 'Terima kasih atas perhatiannya.';

        $lines = [$opening, '', $request, '', ...$identity, '', $thanks, '', $closing];
        if ($style !== 'islami') {
            $lines[] = $user->name;
        }

        return implode("\n", $lines);
    }

    /** Sapaan sesuai jam (WIB, mengikuti zona waktu aplikasi). */
    public static function greeting(Carbon $time): string
    {
        return match (true) {
            $time->hour < 11 => 'Selamat pagi',
            $time->hour < 15 => 'Selamat siang',
            $time->hour < 18 => 'Selamat sore',
            default          => 'Selamat malam',
        };
    }
}
