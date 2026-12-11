<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lampiran dokumen tugas (PDF, gambar, Word, dll).
 * File-nya disimpan di storage privat; tabel ini hanya menyimpan data file-nya.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('task_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_id')->constrained()->cascadeOnDelete();
            $table->string('original_name');            // nama asli, mis. "Soal Bab 3.pdf"
            $table->string('path');                     // lokasi di storage (nama acak)
            $table->string('mime_type', 150)->nullable();
            $table->unsignedBigInteger('size');         // ukuran dalam byte
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('task_attachments');
    }
};
