<?php

namespace App\Support;

use App\Models\Task;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Membuat file kalender (.ics) berisi deadline tugas + 3 alarm bervariasi:
 *   H-3 (santai), H-1 (waspada), 3 jam sebelum deadline (darurat).
 * File dibuka di Google Calendar / Kalender HP, sehingga alarm tetap
 * berbunyi walaupun website TaskMate tidak dibuka.
 *
 * Format mengikuti standar iCalendar (RFC 5545).
 */
class CalendarAlarm
{
    /** [pemicu, teks] — pemicu relatif terhadap waktu deadline. */
    public const ALARMS = [
        ['-P3D',  'Santai: deadline 3 hari lagi'],
        ['-P1D',  'Waspada: deadline besok'],
        ['-PT3H', 'DARURAT: deadline 3 jam lagi!'],
    ];

    /** @param Collection<int, Task>|Task[] $tasks */
    public static function ics(iterable $tasks): string
    {
        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//TaskMate Campus//Alarm Deadline//ID',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'X-WR-CALNAME:Deadline TaskMate',
        ];

        foreach ($tasks as $task) {
            array_push($lines, ...self::event($task));
        }

        $lines[] = 'END:VCALENDAR';

        return implode("\r\n", array_map(self::fold(...), $lines)) . "\r\n";
    }

    /** @return string[] */
    private static function event(Task $task): array
    {
        $deadline = $task->deadline->copy()->utc();
        $title = 'Deadline: ' . $task->title;

        $lines = [
            'BEGIN:VEVENT',
            'UID:taskmate-task-' . $task->id . '@' . (parse_url(config('app.url'), PHP_URL_HOST) ?: 'taskmate'),
            'DTSTAMP:' . self::utc(now()),
            // Acara 30 menit yang BERAKHIR tepat di deadline, agar terlihat jelas di kalender.
            'DTSTART:' . self::utc($deadline->copy()->subMinutes(30)),
            'DTEND:' . self::utc($deadline),
            'SUMMARY:' . self::escape($title),
            'DESCRIPTION:' . self::escape(
                "Mata kuliah: {$task->course->name}\n"
                . 'Deadline: ' . $task->deadline->translatedFormat('l, d F Y · H:i') . " WIB\n"
                . 'Buka di TaskMate: ' . route('tasks.show', $task)
            ),
            'URL:' . route('tasks.show', $task),
            'CATEGORIES:' . self::escape($task->course->name),
        ];

        foreach (self::ALARMS as [$trigger, $text]) {
            array_push($lines,
                'BEGIN:VALARM',
                'ACTION:DISPLAY',
                'TRIGGER;RELATED=END:' . $trigger,
                'DESCRIPTION:' . self::escape($text . ' — ' . $task->title),
                'END:VALARM',
            );
        }

        $lines[] = 'END:VEVENT';

        return $lines;
    }

    /**
     * Tautan "Tambah ke Google Calendar" (untuk HP Android yang tidak bisa membuka .ics).
     * Catatan: lewat tautan ini Google memakai notifikasi default akun, bukan 3 alarm di atas.
     */
    public static function googleUrl(Task $task): string
    {
        $end = $task->deadline->copy()->utc();

        return 'https://calendar.google.com/calendar/render?' . http_build_query([
            'action'  => 'TEMPLATE',
            'text'    => 'Deadline: ' . $task->title,
            'dates'   => self::utc($end->copy()->subMinutes(30)) . '/' . self::utc($end),
            'details' => "Mata kuliah: {$task->course->name}\nBuka di TaskMate: " . route('tasks.show', $task),
        ], '', '&', PHP_QUERY_RFC3986);
    }

    private static function utc(Carbon $time): string
    {
        return $time->copy()->utc()->format('Ymd\THis\Z');
    }

    /** Escape teks sesuai RFC 5545: \ ; , dan baris baru. */
    private static function escape(string $text): string
    {
        return str_replace(['\\', ';', ',', "\r\n", "\n"], ['\\\\', '\;', '\,', '\n', '\n'], $text);
    }

    /** Baris lebih dari 75 byte dipotong, lanjutannya diawali spasi (tanpa memotong huruf UTF-8). */
    private static function fold(string $line): string
    {
        if (strlen($line) <= 75) {
            return $line;
        }

        $out = '';
        $current = '';
        foreach (mb_str_split($line) as $char) {
            $limit = $out === '' ? 75 : 74; // baris lanjutan sudah memakai 1 byte untuk spasi
            if (strlen($current . $char) > $limit) {
                $out .= ($out === '' ? '' : "\r\n ") . $current;
                $current = '';
            }
            $current .= $char;
        }

        return $out . "\r\n " . $current;
    }
}
