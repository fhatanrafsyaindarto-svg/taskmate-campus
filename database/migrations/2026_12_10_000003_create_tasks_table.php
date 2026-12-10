<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel tugas — wujud dari ABSTRAKSI (variabel kunci) di laporan CT:
 *   Nama tugas      -> title
 *   Mata kuliah     -> course_id
 *   Tanggal deadline-> deadline
 *   Status tugas    -> is_done + completed_at
 *                      (status "terlambat"/"segera" DIHITUNG dari deadline, tidak disimpan)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->string('title', 100);
            $table->text('description')->nullable();
            $table->dateTime('deadline');
            $table->boolean('is_done')->default(false);
            $table->dateTime('completed_at')->nullable();
            $table->timestamps();

            // Mempercepat query utama: "tugas milik user X, urut deadline terdekat".
            $table->index(['user_id', 'deadline']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tasks');
    }
};
