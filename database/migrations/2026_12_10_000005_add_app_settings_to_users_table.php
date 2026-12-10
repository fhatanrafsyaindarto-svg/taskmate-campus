<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pengaturan Aplikasi per mahasiswa (kartu "Pengaturan Aplikasi" di halaman Profil).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Urutan default daftar tugas: deadline | newest | course
            $table->string('task_sort', 20)->default('deadline')->after('reminder_popup');
            // Tampilkan kartu statistik di dashboard?
            $table->boolean('show_summary')->default(true)->after('task_sort');
            // Mode tampilan: light | dark
            $table->string('theme', 10)->default('light')->after('show_summary');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['task_sort', 'show_summary', 'theme']);
        });
    }
};
