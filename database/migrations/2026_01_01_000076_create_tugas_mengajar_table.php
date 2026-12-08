<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tugas_mengajar', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('sekolah_id')->nullable();
            $table->unsignedBigInteger('semester_id');
            $table->unsignedBigInteger('rombel_id');
            $table->unsignedBigInteger('mapel_id');
            $table->unsignedBigInteger('guru_id')->nullable();
            $table->unsignedTinyInteger('jp_per_minggu');
            $table->timestamps();

            $table->index('mapel_id', 'tugas_mengajar_mapel_id_index');
            $table->index('rombel_id', 'tugas_mengajar_rombel_id_index');
            $table->index('sekolah_id', 'tugas_mengajar_sekolah_id_index');
            $table->index(['semester_id', 'guru_id'], 'tugas_mengajar_semester_id_guru_id_index');
            $table->unique(['semester_id', 'rombel_id', 'mapel_id'], 'tugas_mengajar_unik');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tugas_mengajar');
    }
};
