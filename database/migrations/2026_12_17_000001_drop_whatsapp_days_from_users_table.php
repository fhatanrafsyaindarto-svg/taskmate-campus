<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fitur "pilih sendiri hari pengingat WA" dibatalkan: pengingat WhatsApp kembali
 * selalu H-2 dan H-1. Kolom `whatsapp_days` sempat dibuat di database online,
 * jadi dihapus di sini. Dicek dulu agar aman di database yang tidak pernah memilikinya.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('users', 'whatsapp_days')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('whatsapp_days');
            });
        }
    }

    public function down(): void
    {
        // Tidak dibuat ulang: fiturnya memang dibatalkan.
    }
};
