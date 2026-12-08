<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('struktur_kurikulum', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('sekolah_id')->nullable();
            $table->unsignedBigInteger('tahun_ajaran_id');
            $table->unsignedTinyInteger('tingkat');
            $table->unsignedBigInteger('mapel_id');
            $table->unsignedTinyInteger('jp_per_minggu');
            $table->timestamps();

            $table->index('mapel_id', 'struktur_kurikulum_mapel_id_index');
            $table->index('sekolah_id', 'struktur_kurikulum_sekolah_id_index');
            $table->unique(['tahun_ajaran_id', 'tingkat', 'mapel_id'], 'struktur_kurikulum_unik');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('struktur_kurikulum');
    }
};
