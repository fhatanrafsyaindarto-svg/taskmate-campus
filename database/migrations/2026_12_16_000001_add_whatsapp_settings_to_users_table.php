<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pengaturan Pengingat WhatsApp per mahasiswa (kartu "Pengingat WhatsApp" di halaman Profil).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Nomor WA format internasional tanpa "+", mis. 6281234567890. Boleh kosong.
            $table->string('whatsapp_number', 20)->nullable()->after('theme');
            // Mahasiswa sendiri yang memilih mau dikirimi pengingat atau tidak (default: mati).
            $table->boolean('whatsapp_reminder')->default(false)->after('whatsapp_number');
            // Jam kirim pengingat H-2 dan H-1, 0-23 (WIB).
            $table->unsignedTinyInteger('whatsapp_hour')->default(7)->after('whatsapp_reminder');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['whatsapp_number', 'whatsapp_reminder', 'whatsapp_hour']);
        });
    }
};
