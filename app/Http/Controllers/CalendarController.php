<?php

namespace App\Http\Controllers;

use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * Kalender Tugas: tampilan bulanan, tanggal yang punya deadline diberi penanda warna.
 *   ?bulan=2026-12          -> bulan yang ditampilkan (default: bulan ini)
 *   ?tanggal=2026-12-18     -> tanggal yang dipilih (daftar tugasnya tampil di bawah)
 */
class CalendarController extends Controller
{
    public function __invoke(Request $request): View
    {
        $month = $this->parseMonth($request->query('bulan'));
        $gridStart = $month->copy()->startOfWeek(Carbon::MONDAY);
        $gridEnd   = $month->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY);

        $tasks = $request->user()->tasks()
            ->with('course')
            ->withCount('attachments')
            ->withStepProgress()
            ->whereBetween('deadline', [$gridStart, $gridEnd])
            ->orderBy('deadline')
            ->get();
        $byDate = $tasks->groupBy(fn (Task $t) => $t->deadline->toDateString());

        $days = [];
        for ($day = $gridStart->copy(); $day->lte($gridEnd); $day->addDay()) {
            $days[] = [
                'date'    => $day->copy(),
                'inMonth' => $day->month === $month->month,
                'isToday' => $day->isToday(),
                'tasks'   => $byDate->get($day->toDateString(), collect()),
            ];
        }

        $selected = $this->parseDay($request->query('tanggal'), $month)
            ?? (now()->isSameMonth($month) ? now()->startOfDay() : null);

        $inMonth = $tasks->filter(fn (Task $t) => $t->deadline->isSameMonth($month));
        $busiest = $inMonth->countBy(fn (Task $t) => $t->deadline->toDateString())->sortDesc();

        return view('calendar.index', [
            'month'         => $month,
            'days'          => $days,
            'selected'      => $selected,
            'selectedTasks' => $selected ? $byDate->get($selected->toDateString(), collect()) : collect(),
            'monthCount'    => $inMonth->count(),
            'monthOpen'     => $inMonth->where('is_done', false)->count(),
            'busiestDay'    => $busiest->isNotEmpty() && $busiest->first() >= 2
                ? ['date' => Carbon::parse($busiest->keys()->first()), 'count' => $busiest->first()]
                : null,
            'prevMonth'     => $month->copy()->subMonth()->format('Y-m'),
            'nextMonth'     => $month->copy()->addMonth()->format('Y-m'),
        ]);
    }

    /** "2026-12" -> 1 Des 2026. Nilai tidak valid -> bulan ini. */
    private function parseMonth(mixed $value): Carbon
    {
        if (is_string($value) && preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/', $value, $m)
            && $m[1] >= 2000 && $m[1] <= 2100) {
            return Carbon::create((int) $m[1], (int) $m[2], 1)->startOfDay();
        }

        return now()->startOfMonth()->startOfDay();
    }

    /** Tanggal dipilih, hanya jika valid dan berada di bulan yang ditampilkan. */
    private function parseDay(mixed $value, Carbon $month): ?Carbon
    {
        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }
        try {
            $day = Carbon::createFromFormat('!Y-m-d', $value);
        } catch (\Throwable) {
            return null;
        }

        return $day && $day->format('Y-m-d') === $value && $day->isSameMonth($month) ? $day : null;
    }
}
