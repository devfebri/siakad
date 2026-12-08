<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('usulan_kenaikan', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('sekolah_id');
            $table->unsignedBigInteger('siswa_id');
            $table->unsignedBigInteger('tahun_ajaran_id');
            $table->unsignedBigInteger('rombel_id');
            $table->string('usulan', 12);
            $table->string('catatan', 300)->nullable();
            $table->unsignedBigInteger('diusulkan_oleh')->nullable();
            $table->timestamps();

            $table->index('sekolah_id', 'usulan_kenaikan_sekolah_id_index');
            $table->unique(['siswa_id', 'tahun_ajaran_id'], 'usulan_kenaikan_siswa_id_tahun_ajaran_id_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('usulan_kenaikan');
    }
};
