<?php

namespace App\Http\Controllers;

use App\Models\Course;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Kelola mata kuliah: lihat, tambah, hapus.
 */
class CourseController extends Controller
{
    public function index(Request $request): View
    {
        $courses = $request->user()->courses()
            ->withCount('tasks')
            ->orderBy('name')
            ->get();

        return view('courses.index', compact('courses'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => [
                'required', 'string', 'max:100',
                // Nama tidak boleh dobel untuk mahasiswa yang sama.
                Rule::unique('courses')->where('user_id', $request->user()->id),
            ],
        ], [], ['name' => 'nama mata kuliah']);

        $course = $request->user()->courses()->create($validated);

        return back()->with('success', "Mata kuliah \"{$course->name}\" berhasil ditambahkan.");
    }

    public function destroy(Course $course): RedirectResponse
    {
        Gate::authorize('delete', $course);

        $course->delete(); // tugas di dalamnya ikut terhapus (cascade)

        return back()->with('success', "Mata kuliah \"{$course->name}\" berhasil dihapus.");
    }
}
