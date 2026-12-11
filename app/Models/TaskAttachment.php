<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * Satu file lampiran milik sebuah tugas.
 * File disimpan di disk "local" (storage/app/private) -> TIDAK bisa dibuka langsung dari browser,
 * hanya lewat AttachmentController yang mengecek pemiliknya.
 */
class TaskAttachment extends Model
{
    /** Aturan upload (dipakai di validasi & tampilan form). */
    public const MAX_FILES = 5;

    public const MAX_SIZE_KB = 10240; // 10 MB

    public const EXTENSIONS = ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'zip'];

    /** Jenis yang boleh dibuka langsung di browser (selain itu diunduh). */
    private const INLINE_EXTENSIONS = ['pdf', 'jpg', 'jpeg', 'png', 'txt'];

    protected $fillable = ['original_name', 'path', 'mime_type', 'size'];

    protected static function booted(): void
    {
        // Data lampiran dihapus -> file fisiknya ikut dihapus.
        static::deleted(fn (TaskAttachment $attachment) => Storage::disk('local')->delete($attachment->path));
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    /** Folder penyimpanan lampiran sebuah tugas: attachments/{user}/{task}. */
    public static function directoryFor(Task $task): string
    {
        return "attachments/{$task->user_id}/{$task->id}";
    }

    protected function extension(): Attribute
    {
        return Attribute::get(fn () => strtolower(pathinfo($this->original_name, PATHINFO_EXTENSION)));
    }

    public function isInline(): bool
    {
        return in_array($this->extension, self::INLINE_EXTENSIONS, true);
    }

    /** Ukuran yang mudah dibaca, mis. "1,2 MB" atau "350 KB". */
    protected function readableSize(): Attribute
    {
        return Attribute::get(fn () => $this->size >= 1048576
            ? number_format($this->size / 1048576, 1, ',', '.').' MB'
            : max(1, (int) round($this->size / 1024)).' KB');
    }

    /** Ikon Bootstrap Icons sesuai jenis file. */
    protected function icon(): Attribute
    {
        return Attribute::get(fn () => match ($this->extension) {
            'pdf'                => 'bi-file-earmark-pdf text-danger',
            'jpg', 'jpeg', 'png' => 'bi-file-earmark-image text-success',
            'doc', 'docx'        => 'bi-file-earmark-word text-primary',
            'xls', 'xlsx'        => 'bi-file-earmark-excel text-success',
            'ppt', 'pptx'        => 'bi-file-earmark-ppt text-warning',
            'zip'                => 'bi-file-earmark-zip text-secondary',
            default              => 'bi-file-earmark-text text-secondary',
        });
    }
}
