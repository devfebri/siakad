<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orang_tua_siswa', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('sekolah_id');
            $table->unsignedBigInteger('orang_tua_id');
            $table->unsignedBigInteger('siswa_id');
            $table->string('hubungan', 10)->default('wali');
            $table->timestamps();

            $table->unique(['orang_tua_id', 'siswa_id'], 'orang_tua_siswa_orang_tua_id_siswa_id_unique');
            $table->index('sekolah_id', 'orang_tua_siswa_sekolah_id_index');
            $table->index('siswa_id', 'orang_tua_siswa_siswa_id_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orang_tua_siswa');
    }
};
