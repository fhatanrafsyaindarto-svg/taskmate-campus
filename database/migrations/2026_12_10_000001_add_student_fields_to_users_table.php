<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Menambahkan data kemahasiswaan ke tabel users.
 * Dibuat nullable agar akun tetap bisa dibuat walau data belum lengkap.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('nim', 20)->nullable()->after('name');
            $table->string('prodi', 100)->nullable()->after('nim');
            $table->unsignedTinyInteger('semester')->nullable()->after('prodi');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['nim', 'prodi', 'semester']);
        });
    }
};
