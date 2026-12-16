<?php

namespace App\Http\Controllers;

use App\Http\Requests\TaskRequest;
use App\Models\Task;
use App\Models\TaskAttachment;
use App\Support\LearningSources;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * CRUD Tugas: lihat daftar, tambah, edit, hapus, dan tandai selesai.
 */
class TaskController extends Controller
{
    /** Daftar tugas: pencarian, filter mata kuliah & status, urut deadline terdekat. */
    public function index(Request $request): View
    {
        $filters = $request->only(['q', 'course', 'status']);

        $tasks = $request->user()->tasks()
            ->with('course')
            ->withCount('attachments')
            ->search($filters['q'] ?? null)
            ->forCourse($filters['course'] ?? null)
            ->sortedBy($request->user()->task_sort)   // default: Aturan #1, deadline terdekat dulu
            ->get();

        // Ringkasan dihitung SEBELUM filter status, agar angkanya tetap utuh.
        $summary = $tasks->countBy('status');

        // Status tidak disimpan di database (dihitung), jadi disaring di sini.
        if (! empty($filters['status'])) {
            $tasks = $tasks->where('status', $filters['status'])->values();
        }

        return view('tasks.index', [
            'tasks'   => $tasks,
            'summary' => $summary,
            'total'   => $summary->sum(),
            'filters' => $filters,
            'courses' => $request->user()->courses()->orderBy('name')->get(),
        ]);
    }

    /** Form tambah tugas. */
    public function create(Request $request): View
    {
        return view('tasks.create', [
            'task'    => new Task(),
            'courses' => $request->user()->courses()->orderBy('name')->get(),
        ]);
    }

    /** Simpan tugas baru. */
    public function store(TaskRequest $request): RedirectResponse
    {
        // Dibuat lewat relasi -> user_id otomatis milik mahasiswa yang login.
        $task = $request->user()->tasks()->make($request->safe()->except(['is_done', 'attachments']));
        $task->markDone($request->boolean('is_done'));
        $task->save();
        $this->storeAttachments($request, $task);

        return redirect()->route('tasks.index')
            ->with('success', "Tugas \"{$task->title}\" berhasil ditambahkan.");
    }

    /**
     * Halaman detail tugas + Rekomendasi Sumber Belajar.
     * Kata kunci otomatis diambil dari judul tugas, tetapi bisa diganti
     * mahasiswa lewat kolom pencarian (?q=...).
     */
    public function show(Request $request, Task $task): View
    {
        Gate::authorize('view', $task);

        $task->load(['course', 'attachments']);

        $autoKeyword = LearningSources::keywordFor($task);
        $custom = $request->query('q');
        $keyword = is_string($custom) && trim($custom) !== ''
            ? mb_substr(trim($custom), 0, 150)
            : $autoKeyword;

        return view('tasks.show', [
            'task'        => $task,
            'keyword'     => $keyword,
            'autoKeyword' => $autoKeyword,
            'sources'     => LearningSources::for($keyword),
        ]);
    }

    /** Form edit tugas. */
    public function edit(Request $request, Task $task): View
    {
        Gate::authorize('update', $task);

        return view('tasks.edit', [
            'task'    => $task->load('attachments'),
            'courses' => $request->user()->courses()->orderBy('name')->get(),
        ]);
    }

    /** Simpan perubahan tugas. */
    public function update(TaskRequest $request, Task $task): RedirectResponse
    {
        // Hak akses sudah dicek di TaskRequest::authorize()
        $task->fill($request->safe()->except(['is_done', 'attachments']));
        $task->markDone($request->boolean('is_done'));
        $task->save();
        $this->storeAttachments($request, $task);

        return redirect()->route('tasks.index')
            ->with('success', "Tugas \"{$task->title}\" berhasil diperbarui.");
    }

    /** Hapus tugas. */
    public function destroy(Task $task): RedirectResponse
    {
        Gate::authorize('delete', $task);

        $task->delete();

        return redirect()->route('tasks.index')
            ->with('success', "Tugas \"{$task->title}\" berhasil dihapus.");
    }

    /**
     * Simpan file lampiran yang di-upload ke storage PRIVAT (storage/app/private),
     * dengan nama acak agar tidak bisa ditebak. Nama asli disimpan di database.
     */
    private function storeAttachments(TaskRequest $request, Task $task): void
    {
        foreach ($request->file('attachments', []) as $file) {
            $task->attachments()->create([
                'original_name' => mb_substr(basename($file->getClientOriginalName()), 0, 255),
                'path'          => $file->store(TaskAttachment::directoryFor($task), 'local'),
                'mime_type'     => $file->getMimeType(),
                'size'          => $file->getSize(),
            ]);
        }
    }

    /** Tombol cepat: tandai selesai / batalkan selesai. */
    public function toggle(Task $task): RedirectResponse
    {
        Gate::authorize('update', $task);

        $task->markDone(! $task->is_done);
        $task->save();

        return back()->with('success', $task->is_done
            ? "Mantap! \"{$task->title}\" ditandai selesai."
            : "\"{$task->title}\" dikembalikan ke daftar aktif.");
    }
}
