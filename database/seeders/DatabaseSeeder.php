<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Data contoh untuk demo, diambil dari wireframe TaskMate Campus.
 *
 * Deadline dibuat RELATIF terhadap waktu sekarang (now()), sehingga kapan pun
 * seeder dijalankan, statusnya tetap bervariasi: ada yang terlambat, segera,
 * masih lama, dan sudah selesai.
 *
 * Jalankan ulang kapan saja dengan:  php artisan migrate:fresh --seed
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Aman dijalankan berkali-kali (mis. di server Railway): kalau akun demo
        // sudah ada, seeder berhenti agar data tidak dobel.
        if (User::where('email', 'demo@taskmate.test')->exists()) {
            $this->command?->info('Akun demo sudah ada, seeder dilewati.');

            return;
        }

        $user = User::create([
            'name'     => 'Muhammad Fauzan',
            'nim'      => '1227050089',
            'prodi'    => 'Teknik Informatika',
            'semester' => 4,
            'email'    => 'demo@taskmate.test',
            'password' => 'password', // otomatis di-hash oleh cast 'hashed' di Model User
            'email_verified_at' => now(),
        ]);

        // Mata kuliah aktif (sesuai wireframe)
        $courses = collect([
            'Kalkulus',
            'Pemrograman Dasar',
            'Jaringan Komputer',
            'Pendidikan Pancasila',
            'Computational Thinking',
        ])->mapWithKeys(fn ($name) => [$name => $user->courses()->create(['name' => $name])]);

        // [judul, mata kuliah, deadline, selesai?, waktu selesai]
        $tasks = [
            ['Tugas Kalkulus: Limit & Turunan',      'Kalkulus',               now()->subDays(2)->setTime(23, 59), false, null],
            ['Tugas Algoritma Pemrograman',          'Pemrograman Dasar',      now()->addDays(2)->setTime(23, 59), false, null],
            ['Laporan Praktikum Subnetting',         'Jaringan Komputer',      now()->addDays(4)->setTime(16, 0),  false, null],
            ['Makalah Nilai-Nilai Pancasila',        'Pendidikan Pancasila',   now()->addDays(6)->setTime(23, 59), false, null],
            ['Resume Materi Dekomposisi',            'Computational Thinking', now()->subDays(5)->setTime(23, 59), true,  now()->subDays(6)],
            ['Kuis Online Bab 3',                    'Kalkulus',               now()->subDays(8)->setTime(10, 0),  true,  now()->subDays(9)],
            ['Presentasi Proyek TaskMate Campus',    'Computational Thinking', now()->addDays(10)->setTime(8, 0),  false, null],
        ];

        foreach ($tasks as [$title, $courseName, $deadline, $isDone, $completedAt]) {
            $user->tasks()->create([
                'course_id'    => $courses[$courseName]->id,
                'title'        => $title,
                'deadline'     => $deadline,
                'is_done'      => $isDone,
                'completed_at' => $completedAt,
            ]);
        }
    }
}
