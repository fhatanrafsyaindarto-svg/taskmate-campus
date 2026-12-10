<?php

namespace App\Http\Controllers;

use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Notifikasi pengingat deadline di dalam website.
 */
class NotificationController extends Controller
{
    /** Halaman daftar notifikasi, dikelompokkan berdasarkan kedekatan deadline. */
    public function index(Request $request): View
    {
        $reminders = $request->user()->reminderTasks();

        $groups = [
            'Terlambat'      => $reminders->where('status', Task::STATUS_OVERDUE),
            'Hari ini'       => $reminders->where('status', '!=', Task::STATUS_OVERDUE)->where('days_left', 0),
            'Besok'          => $reminders->where('days_left', 1),
            '2–3 hari lagi'  => $reminders->where('days_left', '>=', 2),
        ];

        return view('notifications.index', [
            'groups' => array_filter($groups, fn ($group) => $group->isNotEmpty()),
            'total'  => $reminders->count(),
            'user'   => $request->user(),
        ]);
    }
}
