<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pengaturan notifikasi per mahasiswa
 * (mitigasi Responsible AI: "pengaturan waktu dan frekuensi notifikasi").
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Mulai diingatkan H-berapa sebelum deadline (1, 2, atau 3 hari).
            $table->unsignedTinyInteger('reminder_days')->default(2)->after('semester');
            // Tampilkan pop-up pengingat setelah login?
            $table->boolean('reminder_popup')->default(true)->after('reminder_days');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['reminder_days', 'reminder_popup']);
        });
    }
};
