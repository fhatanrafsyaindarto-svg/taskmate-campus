<?php

namespace App\Support;

use App\Models\Task;

/**
 * Rekomendasi Sumber Belajar untuk sebuah tugas (TANPA AI, murni aturan).
 *
 * ================================================================
 *  ALUR COMPUTATIONAL THINKING
 * ================================================================
 *  Dekomposisi   : tugas dipecah -> judul tugas + nama mata kuliah.
 *  Abstraksi     : kata umum yang tidak membantu pencarian
 *                  ("tugas", "makalah", "pertemuan 3", ...) dibuang.
 *  Pola          : setiap situs memakai pola alamat yang sama,
 *                  alamat-situs + kata kunci (di-encode).
 *  Algoritma     : kata kunci dimasukkan ke pola tiap situs
 *                  -> hasilnya daftar tombol pencarian.
 * ================================================================
 */
class LearningSources
{
    /**
     * Kata yang menjelaskan JENIS tugas, bukan TOPIK-nya.
     * Dibuang agar hasil pencarian fokus ke materi.
     */
    public const STOP_WORDS = [
        'tugas', 'makalah', 'laporan', 'praktikum', 'resume', 'ringkasan', 'rangkuman',
        'kuis', 'quiz', 'uts', 'uas', 'ujian', 'latihan', 'soal', 'jawaban', 'pr',
        'presentasi', 'ppt', 'slide', 'paper', 'esai', 'essay', 'artikel', 'review',
        'individu', 'kelompok', 'mandiri', 'pertemuan', 'minggu', 'bab', 'ke', 'dan',
        'tentang', 'mengenai', 'membuat', 'buat', 'kerjakan', 'mengerjakan', 'final', 'revisi',
    ];

    /**
     * Daftar situs sumber belajar.
     * {q} akan diganti dengan kata kunci pencarian.
     */
    public const SITES = [
        [
            'name'  => 'Google Scholar',
            'about' => 'Jurnal & artikel ilmiah',
            'icon'  => 'bi-mortarboard-fill',
            'color' => 'primary',
            'url'   => 'https://scholar.google.com/scholar?q={q}',
        ],
        [
            'name'  => 'Garuda',
            'about' => 'Jurnal ilmiah Indonesia',
            'icon'  => 'bi-journal-text',
            'color' => 'danger',
            'url'   => 'https://garuda.kemdiktisaintek.go.id/documents?q={q}',
        ],
        [
            'name'  => 'Wikipedia',
            'about' => 'Memahami konsep dasar',
            'icon'  => 'bi-wikipedia',
            'color' => 'secondary',
            'url'   => 'https://id.wikipedia.org/w/index.php?search={q}',
        ],
        [
            'name'  => 'YouTube',
            'about' => 'Video penjelasan & tutorial',
            'icon'  => 'bi-youtube',
            'color' => 'danger',
            'url'   => 'https://www.youtube.com/results?search_query={q}',
        ],
        [
            'name'  => 'Google Books',
            'about' => 'Buku referensi',
            'icon'  => 'bi-book-half',
            'color' => 'success',
            'url'   => 'https://www.google.com/search?tbm=bks&q={q}',
        ],
    ];

    /**
     * Kata kunci otomatis dari tugas (langkah Dekomposisi + Abstraksi).
     * Contoh: "Makalah Algoritma Sorting (Pertemuan 5)" -> "Algoritma Sorting".
     * Jika semua kata terbuang, pakai nama mata kuliah sebagai cadangan.
     */
    public static function keywordFor(Task $task): string
    {
        // Pecah judul menjadi kata; tanda baca dianggap pemisah.
        $words = preg_split('/[^\p{L}\p{N}\-]+/u', $task->title, -1, PREG_SPLIT_NO_EMPTY);

        $topic = collect($words)
            ->reject(fn ($word) => in_array(mb_strtolower($word), self::STOP_WORDS, true))
            ->reject(fn ($word) => preg_match('/^\d+$/', $word))   // angka saja ("5") tidak membantu
            ->implode(' ');

        return $topic !== '' ? $topic : ($task->course?->name ?? $task->title);
    }

    /**
     * Daftar tombol sumber belajar untuk kata kunci tertentu (langkah Pola + Algoritma).
     *
     * @return list<array{name: string, about: string, icon: string, color: string, url: string}>
     */
    public static function for(string $keyword): array
    {
        $keyword = trim($keyword);

        return array_map(fn (array $site) => [
            ...$site,
            'url' => str_replace('{q}', rawurlencode($keyword), $site['url']),
        ], self::SITES);
    }
}
