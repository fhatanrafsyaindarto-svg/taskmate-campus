<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu langkah kecil dari sebuah tugas (fitur "Pecah Tugas").
 * Memecah tugas besar menjadi langkah kecil = dekomposisi dalam Computational Thinking.
 */
class TaskStep extends Model
{
    /** Batas jumlah langkah per tugas agar tetap ringkas. */
    public const MAX_PER_TASK = 20;

    /** Langkah standar yang bisa ditambahkan sekali klik. */
    public const TEMPLATE = [
        'Pahami soal & ketentuan tugas',
        'Cari referensi / sumber belajar',
        'Buat kerangka / rancangan',
        'Kerjakan isi tugas',
        'Cek ulang (format, typo, daftar pustaka)',
        'Kumpulkan tugas',
    ];

    protected $fillable = ['title', 'is_done', 'position'];

    protected $attributes = ['is_done' => false];

    protected function casts(): array
    {
        return ['is_done' => 'boolean'];
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }
}
