<?php

namespace App\Models;

use Database\Factories\TaskFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

/**
 * Tugas kuliah.
 *
 * ================================================================
 *  ATURAN INTI (hasil Abstraksi Computational Thinking)
 * ================================================================
 *  #1  Tugas ditampilkan berdasarkan deadline terdekat   -> scopePriority()
 *  #2  Sistem menghitung sisa hari menuju deadline        -> $task->days_left
 *  #3  Tugas yang selesai ditandai                        -> markDone()
 *  #4  Tugas yang terlambat diberikan penanda             -> $task->status
 *
 *  Semua halaman (dashboard, daftar tugas) memakai aturan dari SATU
 *  tempat ini, sehingga hasilnya selalu konsisten.
 * ================================================================
 */
class Task extends Model
{
    /** @use HasFactory<TaskFactory> */
    use HasFactory;

    /** Batas "segera": deadline dalam 2 hari ke depan (termasuk hari ini). */
    public const SOON_DAYS = 2;

    public const STATUS_DONE    = 'selesai';
    public const STATUS_OVERDUE = 'terlambat';
    public const STATUS_SOON    = 'segera';
    public const STATUS_ACTIVE  = 'aktif';

    protected $fillable = [
        'course_id',
        'title',
        'description',
        'deadline',
        'is_done',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'deadline'     => 'datetime',
            'completed_at' => 'datetime',
            'is_done'      => 'boolean',
        ];
    }

    // ---------------------------------------------------------------
    // Relasi
    // ---------------------------------------------------------------

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /** Lampiran dokumen (PDF, gambar, Word, dll). */
    public function attachments(): HasMany
    {
        return $this->hasMany(TaskAttachment::class)->orderBy('id');
    }

    /** Langkah-langkah kecil tugas ini (fitur "Pecah Tugas"), urut sesuai posisi. */
    public function steps(): HasMany
    {
        return $this->hasMany(TaskStep::class)->orderBy('position')->orderBy('id');
    }

    protected static function booted(): void
    {
        // Tugas dihapus -> folder lampirannya ikut dihapus (data lampiran terhapus lewat cascade).
        static::deleting(fn (Task $task) => Storage::disk('local')->deleteDirectory(TaskAttachment::directoryFor($task)));
    }

    // ---------------------------------------------------------------
    // ATURAN #1 — Urutkan berdasarkan deadline terdekat
    // ---------------------------------------------------------------

    /** Belum selesai di atas, lalu deadline paling dekat lebih dulu. */
    public function scopePriority(Builder $query): Builder
    {
        return $query->orderBy('is_done')->orderBy('deadline');
    }

    /**
     * Urutan sesuai Pengaturan Aplikasi mahasiswa. Tugas belum selesai selalu di atas.
     *   deadline -> Aturan #1 (default)
     *   newest   -> yang terakhir ditambahkan lebih dulu
     *   course   -> dikelompokkan per nama mata kuliah, lalu deadline terdekat
     */
    public function scopeSortedBy(Builder $query, ?string $mode): Builder
    {
        return match ($mode) {
            'newest' => $query->orderBy('is_done')->orderByDesc('created_at')->orderByDesc('id'),
            'course' => $query->orderBy('is_done')
                ->orderBy(Course::select('name')->whereColumn('courses.id', 'tasks.course_id'))
                ->orderBy('deadline'),
            default  => $query->priority(),
        };
    }

    /** Cari berdasarkan nama tugas. */
    /** Tambahkan jumlah langkah (steps_count) & yang selesai (steps_done_count) untuk kartu tugas. */
    public function scopeWithStepProgress(Builder $query): Builder
    {
        return $query->withCount(['steps', 'steps as steps_done_count' => fn ($q) => $q->where('is_done', true)]);
    }

    public function scopeSearch(Builder $query, ?string $keyword): Builder
    {
        return $query->when($keyword, fn ($q) => $q->where('title', 'like', '%' . $keyword . '%'));
    }

    /** Saring berdasarkan mata kuliah. */
    public function scopeForCourse(Builder $query, $courseId): Builder
    {
        return $query->when($courseId, fn ($q) => $q->where('course_id', $courseId));
    }

    // ---------------------------------------------------------------
    // ATURAN #2 — Hitung sisa hari menuju deadline
    // ---------------------------------------------------------------

    /**
     * Sisa hari kalender: 0 = hari ini, 1 = besok, negatif = sudah lewat.
     * Dihitung per TANGGAL (bukan per 24 jam) agar sesuai cara orang berpikir.
     */
    protected function daysLeft(): Attribute
    {
        return Attribute::get(fn () => (int) now()->startOfDay()
            ->diffInDays($this->deadline->copy()->startOfDay(), false));
    }

    // ---------------------------------------------------------------
    // ATURAN #3 — Tandai tugas yang selesai
    // ---------------------------------------------------------------

    /**
     * Saat ditandai selesai, waktu selesai dicatat (dipakai untuk statistik "tepat waktu").
     * Saat dibatalkan, waktu selesai dihapus.
     */
    public function markDone(bool $done): void
    {
        if ($done && ! $this->is_done) {
            $this->completed_at = now();
        }

        if (! $done) {
            $this->completed_at = null;
        }

        $this->is_done = $done;
    }

    /** Apakah tugas diselesaikan sebelum (atau tepat saat) deadline? */
    protected function finishedOnTime(): Attribute
    {
        return Attribute::get(fn () => $this->is_done
            && $this->completed_at !== null
            && $this->completed_at->lte($this->deadline));
    }

    // ---------------------------------------------------------------
    // ATURAN #4 — Beri penanda status (termasuk terlambat)
    // ---------------------------------------------------------------

    /**
     * Status dihitung, TIDAK disimpan di database, karena selalu berubah mengikuti waktu.
     *
     *   sudah selesai?                     -> selesai
     *   belum selesai & deadline lewat?    -> terlambat
     *   deadline <= 2 hari lagi?           -> segera
     *   selain itu                         -> aktif
     */
    protected function status(): Attribute
    {
        return Attribute::get(function () {
            if ($this->is_done) {
                return self::STATUS_DONE;
            }
            if ($this->deadline->isPast()) {
                return self::STATUS_OVERDUE;
            }
            if ($this->days_left <= self::SOON_DAYS) {
                return self::STATUS_SOON;
            }

            return self::STATUS_ACTIVE;
        });
    }

    /** Teks badge yang ramah dibaca, mis. "Besok", "6 hari lagi", "Terlambat 2 hari". */
    protected function statusLabel(): Attribute
    {
        return Attribute::get(function () {
            return match ($this->status) {
                self::STATUS_DONE    => 'Selesai',
                self::STATUS_OVERDUE => $this->days_left < 0
                    ? 'Terlambat ' . abs($this->days_left) . ' hari'
                    : 'Terlambat',
                default => match ($this->days_left) {
                    0       => 'Hari ini',
                    1       => 'Besok',
                    default => $this->days_left . ' hari lagi',
                },
            };
        });
    }

    /** Warna & ikon Bootstrap untuk setiap status. */
    protected function statusStyle(): Attribute
    {
        return Attribute::get(fn () => match ($this->status) {
            self::STATUS_DONE    => ['color' => 'success', 'icon' => 'bi-check-circle-fill'],
            self::STATUS_OVERDUE => ['color' => 'danger',  'icon' => 'bi-exclamation-triangle-fill'],
            self::STATUS_SOON    => ['color' => 'warning', 'icon' => 'bi-alarm-fill'],
            default              => ['color' => 'info',    'icon' => 'bi-hourglass-split'],
        });
    }
}
