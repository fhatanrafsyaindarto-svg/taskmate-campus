<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pengingat WhatsApp: mahasiswa memilih sendiri kapan diingatkan (H-3, H-2, H-1, Hari-H).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Daftar sisa hari dipisah koma, mis. "2,1" = H-2 dan H-1 (bawaan), "0" = Hari-H.
            $table->string('whatsapp_days', 20)->default('2,1')->after('whatsapp_hour');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('whatsapp_days');
        });
    }
};
