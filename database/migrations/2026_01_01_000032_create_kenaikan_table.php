<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kenaikan', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('sekolah_id');
            $table->unsignedBigInteger('siswa_id');
            $table->unsignedBigInteger('tahun_ajaran_id');
            $table->unsignedBigInteger('tahun_ajaran_tujuan_id');
            $table->unsignedBigInteger('rombel_asal_id');
            $table->unsignedBigInteger('rombel_tujuan_id')->nullable();
            $table->string('hasil', 12);
            $table->string('no_ijazah', 60)->nullable();
            $table->unsignedBigInteger('diproses_oleh')->nullable();
            $table->timestamps();

            $table->index('sekolah_id', 'kenaikan_sekolah_id_index');
            $table->unique(['siswa_id', 'tahun_ajaran_id'], 'kenaikan_siswa_id_tahun_ajaran_id_unique');
            $table->index('tahun_ajaran_tujuan_id', 'kenaikan_tahun_ajaran_tujuan_id_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kenaikan');
    }
};
