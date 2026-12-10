<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi form Tambah & Edit Tugas (dipakai bersama oleh store dan update).
 */
class TaskRequest extends FormRequest
{
    /**
     * Cek HAK AKSES dulu, sebelum validasi data.
     * - Tambah tugas (tidak ada {task} di URL): semua mahasiswa yang login boleh.
     * - Edit tugas: hanya pemilik tugas (aturan di TaskPolicy), selain itu 403.
     */
    public function authorize(): bool
    {
        $task = $this->route('task');

        return $task === null || $this->user()->can('update', $task);
    }

    public function rules(): array
    {
        return [
            'title'       => ['required', 'string', 'max:100'],
            // Mata kuliah harus ada DAN milik mahasiswa yang sedang login.
            'course_id'   => ['required', Rule::exists('courses', 'id')->where('user_id', $this->user()->id)],
            'deadline'    => ['required', 'date'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_done'     => ['nullable', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'title'       => 'nama tugas',
            'course_id'   => 'mata kuliah',
            'deadline'    => 'tanggal deadline',
            'description' => 'catatan',
        ];
    }
}
