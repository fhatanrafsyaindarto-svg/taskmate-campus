<?php

namespace App\Http\Controllers;

use App\Models\Task;
use App\Models\TaskStep;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Fitur "Pecah Tugas": tambah, centang, dan hapus langkah kecil sebuah tugas.
 * Hanya pemilik tugas yang boleh mengubah langkahnya.
 */
class TaskStepController extends Controller
{
    /** Tambah satu langkah. */
    public function store(Request $request, Task $task): RedirectResponse
    {
        Gate::authorize('update', $task);

        $data = $request->validateWithBag('steps', [
            'title' => ['required', 'string', 'max:150'],
        ], [], ['title' => 'langkah']);

        if ($task->steps()->count() >= TaskStep::MAX_PER_TASK) {
            return $this->back($task)->with('error', 'Maksimal ' . TaskStep::MAX_PER_TASK . ' langkah per tugas.');
        }

        $task->steps()->create([
            'title'    => trim($data['title']),
            'position' => (int) $task->steps()->max('position') + 1,
        ]);

        return $this->back($task);
    }

    /** Tambah langkah standar sekaligus (hanya jika belum ada langkah). */
    public function template(Task $task): RedirectResponse
    {
        Gate::authorize('update', $task);

        if ($task->steps()->exists()) {
            return $this->back($task)->with('error', 'Langkah standar hanya bisa dipakai saat daftar langkah masih kosong.');
        }

        foreach (TaskStep::TEMPLATE as $i => $title) {
            $task->steps()->create(['title' => $title, 'position' => $i + 1]);
        }

        return $this->back($task)->with('success', 'Langkah standar ditambahkan. Sesuaikan dengan tugasmu ya!');
    }

    /** Centang / batal centang langkah. */
    public function toggle(TaskStep $step): RedirectResponse
    {
        Gate::authorize('update', $step->task);

        $step->update(['is_done' => ! $step->is_done]);

        return $this->back($step->task);
    }

    /** Hapus langkah. */
    public function destroy(TaskStep $step): RedirectResponse
    {
        Gate::authorize('update', $step->task);

        $task = $step->task;
        $step->delete();

        return $this->back($task);
    }

    private function back(Task $task): RedirectResponse
    {
        return redirect()->to(route('tasks.show', $task) . '#pecah-tugas');
    }
}
