<?php

namespace App\Support;

use App\Models\Task;
use Illuminate\Support\Collection;

/**
 * Membagi daftar tugas menjadi beberapa kelompok berjudul agar yang
 * mendesak langsung terlihat. Urutan di dalam tiap kelompok TIDAK diubah
 * (tetap mengikuti urutan dari query, mis. deadline terdekat dulu).
 *
 *   mode "deadline" -> Terlambat · Mendesak · Minggu Ini · Nanti · Selesai
 *   mode "course"   -> satu kelompok per mata kuliah · Selesai
 *   mode "newest"   -> satu daftar tanpa judul (urutan terbaru dipertahankan)
 */
class TaskGroups
{
    /** Batas "Minggu Ini": deadline dalam 7 hari ke depan. */
    public const WEEK_DAYS = 7;

    /**
     * @return Collection<int, array{key:string,title:string,icon:string,color:string,collapsed:bool,tasks:Collection}>
     */
    public static function make(Collection $tasks, ?string $mode): Collection
    {
        if ($mode === 'newest') {
            return collect([self::group('semua', '', '', 'secondary', $tasks)])
                ->filter(fn ($g) => $g['tasks']->isNotEmpty())->values();
        }

        [$done, $open] = $tasks->partition(fn (Task $t) => $t->is_done);

        $groups = $mode === 'course'
            ? self::byCourse($open)
            : self::byUrgency($open);

        // Tugas selesai selalu paling bawah dan dilipat agar tidak mengganggu.
        $groups->push(self::group('selesai', 'Selesai', 'bi-check-circle-fill', 'success', $done, collapsed: true));

        return $groups->filter(fn ($g) => $g['tasks']->isNotEmpty())->values();
    }

    /** Kelompok berdasarkan seberapa dekat deadline-nya. */
    private static function byUrgency(Collection $open): Collection
    {
        $bucket = function (Task $t): string {
            return match (true) {
                $t->deadline->isPast()                => 'terlambat',
                $t->days_left <= Task::SOON_DAYS      => 'mendesak',
                $t->days_left <= self::WEEK_DAYS      => 'minggu',
                default                               => 'nanti',
            };
        };
        $split = $open->groupBy($bucket);

        return collect([
            self::group('terlambat', 'Terlambat', 'bi-exclamation-octagon-fill', 'danger', $split->get('terlambat', collect())),
            self::group('mendesak', 'Mendesak · ≤ ' . Task::SOON_DAYS . ' hari lagi', 'bi-alarm-fill', 'warning', $split->get('mendesak', collect())),
            self::group('minggu', 'Minggu Ini', 'bi-calendar-week-fill', 'info', $split->get('minggu', collect())),
            self::group('nanti', 'Nanti', 'bi-hourglass-split', 'secondary', $split->get('nanti', collect())),
        ]);
    }

    /** Satu kelompok per mata kuliah (urutan nama mengikuti query). */
    private static function byCourse(Collection $open): Collection
    {
        return $open->groupBy(fn (Task $t) => $t->course_id)
            ->map(function (Collection $tasks) {
                $course = $tasks->first()->course;
                $urgent = $tasks->contains(fn (Task $t) => in_array($t->status, [Task::STATUS_OVERDUE, Task::STATUS_SOON], true));

                return self::group('mk-' . $course->id, $course->name, 'bi-journal-bookmark-fill', $urgent ? 'warning' : 'primary', $tasks);
            })
            ->values();
    }

    private static function group(string $key, string $title, string $icon, string $color, Collection $tasks, bool $collapsed = false): array
    {
        return compact('key', 'title', 'icon', 'color', 'collapsed') + ['tasks' => $tasks->values()];
    }
}
