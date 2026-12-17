<?php

namespace App\Http\Controllers;

use App\Support\TaskStatistics;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Halaman Statistik: ringkasan, grafik selesai per minggu, rincian per mata kuliah,
 * ketepatan waktu, dan catatan otomatis. Perhitungan ada di App\Support\TaskStatistics.
 */
class StatisticsController extends Controller
{
    public function __invoke(Request $request): View
    {
        $stats = TaskStatistics::for($request->user());

        return view('statistics.index', [
            'summary'     => $stats->summary(),
            'weekly'      => $stats->weekly(),
            'courses'     => $stats->perCourse(),
            'punctuality' => $stats->punctuality(),
            'insights'    => $stats->insights(),
        ]);
    }
}
