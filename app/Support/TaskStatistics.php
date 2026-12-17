<?php

namespace App\Support;

use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Data untuk halaman Statistik. Semua dihitung dari tugas yang sudah ada
 * (deadline & waktu selesai) — tanpa tabel tambahan, tanpa AI.
 */
class TaskStatistics
{
    /** Jumlah minggu yang ditampilkan di grafik "Selesai per Minggu". */
    public const WEEKS = 8;

    /** Jangkauan pencarian "minggu terpadat ke depan". */
    public const AHEAD_WEEKS = 4;

    private Collection $tasks;

    public function __construct(User $user)
    {
        $this->tasks = $user->tasks()->with('course')->get();
    }

    public static function for(User $user): self
    {
        return new self($user);
    }

    /** Ringkasan angka di bagian atas. */
    public function summary(): array
    {
        $total  = $this->tasks->count();
        $done   = $this->tasks->where('is_done', true)->count();
        $onTime = $this->tasks->where('finished_on_time', true)->count();

        return [
            'total'       => $total,
            'done'        => $done,
            'done_pct'    => $total ? (int) round($done / $total * 100) : 0,
            'on_time'     => $onTime,
            'on_time_pct' => $done ? (int) round($onTime / $done * 100) : 0, // dari yang sudah selesai
            'overdue'     => $this->tasks->where('status', Task::STATUS_OVERDUE)->count(),
            'active'      => $this->tasks->whereIn('status', [Task::STATUS_ACTIVE, Task::STATUS_SOON])->count(),
        ];
    }

    /**
     * Tugas selesai per minggu (Senin–Minggu), 8 minggu terakhir termasuk minggu ini.
     *
     * @return array<int, array{start:Carbon,label:string,range:string,count:int,current:bool}>
     */
    public function weekly(): array
    {
        $thisWeek = now()->startOfWeek(Carbon::MONDAY);
        $weeks = [];

        for ($i = self::WEEKS - 1; $i >= 0; $i--) {
            $start = $thisWeek->copy()->subWeeks($i);
            $end   = $start->copy()->endOfWeek(Carbon::SUNDAY);

            $weeks[] = [
                'start'   => $start,
                'label'   => $start->translatedFormat('d M'),
                'range'   => $start->translatedFormat('d M') . ' – ' . $end->translatedFormat('d M'),
                'count'   => $this->doneTasks()->filter(fn (Task $t) => $t->completed_at->between($start, $end))->count(),
                'current' => $i === 0,
            ];
        }

        return $weeks;
    }

    /**
     * Rincian per mata kuliah, diurutkan dari yang tugasnya paling banyak.
     *
     * @return Collection<int, array{name:string,total:int,done:int,active:int,overdue:int}>
     */
    public function perCourse(): Collection
    {
        return $this->tasks->groupBy('course_id')
            ->map(fn (Collection $tasks) => [
                'name'    => $tasks->first()->course->name,
                'total'   => $tasks->count(),
                'done'    => $tasks->where('status', Task::STATUS_DONE)->count(),
                'active'  => $tasks->whereIn('status', [Task::STATUS_ACTIVE, Task::STATUS_SOON])->count(),
                'overdue' => $tasks->where('status', Task::STATUS_OVERDUE)->count(),
            ])
            ->sortBy([['total', 'desc'], ['name', 'asc']])
            ->values();
    }

    /** Dari tugas yang sudah selesai: berapa tepat waktu, berapa terlambat. */
    public function punctuality(): array
    {
        $done   = $this->doneTasks();
        $onTime = $done->where('finished_on_time', true)->count();
        $late   = $done->count() - $onTime;

        return [
            'on_time' => $onTime,
            'late'    => $late,
            'total'   => $done->count(),
            'pct'     => $done->count() ? (int) round($onTime / $done->count() * 100) : 0,
        ];
    }

    /**
     * "Catatan untukmu": kalimat otomatis berbasis aturan sederhana.
     * Catatan hanya muncul jika datanya cukup (tidak mengarang).
     *
     * @return array<int, array{icon:string,color:string,text:string}>
     */
    public function insights(): array
    {
        $notes = [];

        // 1. Perbandingan minggu ini vs minggu lalu
        $weekly = $this->weekly();
        $now  = $weekly[self::WEEKS - 1]['count'];
        $prev = $weekly[self::WEEKS - 2]['count'];
        if ($now > 0 && $now > $prev) {
            $notes[] = ['icon' => 'bi-fire', 'color' => 'success',
                'text' => "Kamu menyelesaikan {$now} tugas minggu ini, lebih banyak dari minggu lalu ({$prev}). Pertahankan!"];
        } elseif ($now > 0) {
            $notes[] = ['icon' => 'bi-check2-circle', 'color' => 'success',
                'text' => "Minggu ini kamu sudah menyelesaikan {$now} tugas."];
        } elseif ($prev > 0) {
            $notes[] = ['icon' => 'bi-hourglass-split', 'color' => 'secondary',
                'text' => "Belum ada tugas yang selesai minggu ini. Minggu lalu kamu menyelesaikan {$prev} tugas — yuk mulai satu!"];
        }

        // 2. Hari paling produktif (berdasarkan hari tugas ditandai selesai)
        $byDay = $this->doneTasks()->countBy(fn (Task $t) => $t->completed_at->dayOfWeekIso);
        if ($byDay->isNotEmpty() && $byDay->max() >= 2) {
            $best = $byDay->sortDesc()->keys()->first();
            $dayName = Carbon::now()->startOfWeek(Carbon::MONDAY)->addDays($best - 1)->translatedFormat('l');
            $notes[] = ['icon' => 'bi-trophy-fill', 'color' => 'warning',
                'text' => "Hari paling produktif: {$dayName} ({$byDay->max()} tugas selesai)."];
        }

        // 3. Mata kuliah yang paling sering terlambat (sedang terlambat + selesai telat)
        $late = $this->tasks
            ->filter(fn (Task $t) => $t->status === Task::STATUS_OVERDUE || ($t->is_done && ! $t->finished_on_time))
            ->countBy(fn (Task $t) => $t->course->name);
        if ($late->isNotEmpty() && $late->max() >= 2) {   // minimal 2 agar bermakna
            $name = $late->sortDesc()->keys()->first();
            $notes[] = ['icon' => 'bi-exclamation-triangle-fill', 'color' => 'danger',
                'text' => "Mata kuliah paling sering terlambat: {$name} ({$late->max()} tugas). Coba mulai lebih awal."];
        }

        // 4. Minggu terpadat ke depan (deadline tugas yang belum selesai)
        $busiest = null;
        $start = now()->startOfWeek(Carbon::MONDAY);
        for ($i = 0; $i < self::AHEAD_WEEKS; $i++) {
            $from = $start->copy()->addWeeks($i);
            $to   = $from->copy()->endOfWeek(Carbon::SUNDAY);
            $count = $this->tasks->filter(fn (Task $t) => ! $t->is_done
                && $t->deadline->isFuture() && $t->deadline->between($from, $to))->count();
            if ($count >= 2 && ($busiest === null || $count > $busiest['count'])) {
                $busiest = ['count' => $count, 'range' => $from->translatedFormat('d M') . '–' . $to->translatedFormat('d M')];
            }
        }
        if ($busiest) {
            $notes[] = ['icon' => 'bi-calendar-week-fill', 'color' => 'info',
                'text' => "Minggu terpadat ke depan: {$busiest['range']} ({$busiest['count']} deadline). Cicil dari sekarang."];
        }

        return $notes;
    }

    /** Tugas selesai yang punya waktu selesai tercatat. */
    private function doneTasks(): Collection
    {
        return $this->tasks->filter(fn (Task $t) => $t->is_done && $t->completed_at !== null)->values();
    }
}
