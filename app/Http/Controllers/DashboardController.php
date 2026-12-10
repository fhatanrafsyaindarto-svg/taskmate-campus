<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Dashboard: ringkasan statistik + prioritas tugas hari ini.
 * Perhitungan statistik ada di User::taskStats() (dipakai juga oleh halaman Profil).
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user  = $request->user();
        $stats = $user->taskStats();

        // Prioritas: 3 tugas belum selesai dengan deadline paling dekat (yang terlambat ikut paling atas).
        $priorities = $stats['tasks']->where('is_done', false)->take(3);

        $courses = $user->courses()
            ->withCount(['tasks as active_tasks_count' => fn ($q) => $q->where('is_done', false)])
            ->orderBy('name')
            ->get();

        return view('dashboard', compact('user', 'stats', 'priorities', 'courses'));
    }
}
