<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * "Buku catatan" Pengingat WhatsApp:
 * satu baris = satu tugas yang SUDAH diingatkan pada tanggal tertentu.
 * Dipakai agar satu tugas tidak diingatkan dua kali di hari yang sama,
 * walaupun perintah pengingat berjalan setiap jam.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('whatsapp_reminder_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('days_before');   // 2 = H-2, 1 = H-1
            $table->date('sent_on');                      // tanggal pesan dikirim (WIB)
            $table->timestamps();

            $table->unique(['task_id', 'sent_on']);       // maks. 1 pengingat per tugas per hari
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_reminder_logs');
    }
};
