<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Pembagian tugas mengajar: guru untuk tiap mapel di tiap rombel, per semester. guru_id kosong = belum ada guru. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tugas_mengajar', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('sekolah_id')->nullable()->index();
            $t->unsignedBigInteger('semester_id');
            $t->unsignedBigInteger('rombel_id');
            $t->unsignedBigInteger('mapel_id');
            $t->unsignedBigInteger('guru_id')->nullable();
            $t->unsignedTinyInteger('jp_per_minggu');
            $t->timestamps();

            $t->unique(['semester_id', 'rombel_id', 'mapel_id'], 'tugas_mengajar_unik');
            $t->index(['semester_id', 'guru_id']);
            $t->index('rombel_id');
            $t->index('mapel_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tugas_mengajar');
    }
};
