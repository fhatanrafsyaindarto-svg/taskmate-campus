<?php

namespace App\Http\Controllers;

use App\Models\TaskAttachment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Membuka / mengunduh dan menghapus lampiran tugas.
 * Hak akses mengikuti tugasnya (TaskPolicy): hanya pemilik tugas yang boleh.
 */
class AttachmentController extends Controller
{
    /** Buka lampiran: PDF/gambar/TXT tampil di browser, jenis lain langsung diunduh. */
    public function show(TaskAttachment $attachment): StreamedResponse
    {
        Gate::authorize('update', $attachment->task);

        $disk = Storage::disk('local');
        abort_unless($disk->exists($attachment->path), 404, 'File lampiran tidak ditemukan.');

        $headers = ['X-Content-Type-Options' => 'nosniff'];

        return $attachment->isInline()
            ? $disk->response($attachment->path, $attachment->original_name, $headers)
            : $disk->download($attachment->path, $attachment->original_name, $headers);
    }

    /** Hapus satu lampiran (file fisiknya ikut terhapus, lihat TaskAttachment::booted). */
    public function destroy(TaskAttachment $attachment): RedirectResponse
    {
        Gate::authorize('update', $attachment->task);

        $attachment->delete();

        return redirect()->route('tasks.edit', $attachment->task_id)
            ->with('success', "Lampiran \"{$attachment->original_name}\" berhasil dihapus.");
    }
}
