<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nilai', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('siswa_id');
            $table->unsignedBigInteger('kelas_id');
            $table->unsignedBigInteger('mapel_id');
            $table->string('jenis', 12);
            $table->decimal('nilai', 5, 2);
            $table->unsignedBigInteger('dicatat_oleh')->nullable();
            $table->timestamps();
            $table->unsignedBigInteger('sekolah_id')->nullable();
            $table->unsignedBigInteger('semester_id')->nullable();

            $table->index('kelas_id', 'nilai_kelas_id_index');
            $table->index('mapel_id', 'nilai_mapel_id_index');
            $table->index('sekolah_id', 'nilai_sekolah_id_index');
            $table->index('semester_id', 'nilai_semester_id_index');
            $table->index('siswa_id', 'nilai_siswa_id_index');
            $table->unique(['siswa_id', 'mapel_id', 'semester_id', 'jenis'], 'nilai_unik');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nilai');
    }
};
