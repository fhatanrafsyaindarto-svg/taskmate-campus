<?php

namespace App\Http\Requests;

use App\Models\TaskAttachment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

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

            // Lampiran (opsional): maks. 5 file, 10 MB per file, jenis tertentu saja.
            // "extensions" mengecek nama file, "mimes" mengecek ISI file (agar .exe yang
            // diganti namanya jadi .pdf tetap ditolak).
            'attachments'   => ['nullable', 'array', 'max:'.TaskAttachment::MAX_FILES],
            'attachments.*' => [
                'file',
                'max:'.TaskAttachment::MAX_SIZE_KB,
                'extensions:'.implode(',', TaskAttachment::EXTENSIONS),
                'mimes:'.implode(',', TaskAttachment::EXTENSIONS),
            ],
        ];
    }

    /** Saat edit: lampiran lama + lampiran baru tidak boleh lebih dari 5. */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $task = $this->route('task');
                $existing = $task ? $task->attachments()->count() : 0;
                $new = count($this->file('attachments', []));

                if ($new > 0 && $existing + $new > TaskAttachment::MAX_FILES) {
                    $validator->errors()->add('attachments', sprintf(
                        'Maksimal %d lampiran per tugas. Tugas ini sudah punya %d lampiran, jadi hanya bisa menambah %d lagi.',
                        TaskAttachment::MAX_FILES, $existing, max(0, TaskAttachment::MAX_FILES - $existing)
                    ));
                }
            },
        ];
    }

    public function messages(): array
    {
        $types = strtoupper(implode(', ', TaskAttachment::EXTENSIONS));

        return [
            'attachments.max'          => 'Maksimal '.TaskAttachment::MAX_FILES.' lampiran per tugas.',
            'attachments.*.max'        => 'Lampiran ke-:position terlalu besar. Ukuran maksimal 10 MB per file.',
            'attachments.*.extensions' => "Lampiran ke-:position tidak didukung. Jenis yang diizinkan: {$types}.",
            'attachments.*.mimes'      => "Isi lampiran ke-:position tidak sesuai jenis file yang diizinkan ({$types}).",
            'attachments.*.uploaded'   => 'Lampiran ke-:position gagal diunggah. Pastikan ukurannya tidak lebih dari 10 MB.',
            'attachments.*.file'       => 'Lampiran ke-:position gagal diunggah. Coba pilih ulang file-nya.',
        ];
    }

    public function attributes(): array
    {
        return [
            'title'         => 'nama tugas',
            'course_id'     => 'mata kuliah',
            'deadline'      => 'tanggal deadline',
            'description'   => 'catatan',
            'attachments'   => 'lampiran',
            'attachments.*' => 'lampiran',
        ];
    }
}
