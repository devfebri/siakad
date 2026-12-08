<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rombel_siswa', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('sekolah_id');
            $table->unsignedBigInteger('rombel_id');
            $table->unsignedBigInteger('siswa_id');
            $table->unsignedBigInteger('tahun_ajaran_id');
            $table->timestamps();

            $table->index('rombel_id', 'rombel_siswa_rombel_id_index');
            $table->index('sekolah_id', 'rombel_siswa_sekolah_id_index');
            $table->index('siswa_id', 'rombel_siswa_siswa_id_index');
            $table->unique(['siswa_id', 'tahun_ajaran_id'], 'rombel_siswa_siswa_id_tahun_ajaran_id_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rombel_siswa');
    }
};
