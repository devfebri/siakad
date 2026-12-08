<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Jam pelajaran (JP) per minggu untuk tiap mapel di tiap tingkat, per tahun ajaran. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('struktur_kurikulum', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('sekolah_id')->nullable()->index();
            $t->unsignedBigInteger('tahun_ajaran_id');
            $t->unsignedTinyInteger('tingkat'); // 1-12
            $t->unsignedBigInteger('mapel_id');
            $t->unsignedTinyInteger('jp_per_minggu');
            $t->timestamps();

            $t->unique(['tahun_ajaran_id', 'tingkat', 'mapel_id'], 'struktur_kurikulum_unik');
            $t->index('mapel_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('struktur_kurikulum');
    }
};
