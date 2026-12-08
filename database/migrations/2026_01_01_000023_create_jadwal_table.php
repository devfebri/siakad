<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jadwal', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('kelas_id');
            $table->unsignedBigInteger('mapel_id');
            $table->unsignedBigInteger('guru_id')->nullable();
            $table->unsignedTinyInteger('hari');
            $table->time('jam_mulai');
            $table->time('jam_selesai');
            $table->string('ruang', 40)->nullable();
            $table->timestamps();
            $table->unsignedBigInteger('sekolah_id')->nullable();
            $table->unsignedBigInteger('semester_id')->nullable();
            $table->unsignedBigInteger('tugas_mengajar_id')->nullable();
            $table->unsignedTinyInteger('jam_ke_mulai')->nullable();
            $table->unsignedTinyInteger('jam_ke_selesai')->nullable();
            $table->date('berlaku_mulai')->nullable();
            $table->date('berlaku_sampai')->nullable();

            $table->index(['semester_id', 'berlaku_mulai', 'berlaku_sampai'], 'jadwal_berlaku_index');
            $table->index(['guru_id', 'hari'], 'jadwal_guru_id_hari_index');
            $table->index('guru_id', 'jadwal_guru_id_index');
            $table->index(['kelas_id', 'hari'], 'jadwal_kelas_id_hari_index');
            $table->index('kelas_id', 'jadwal_kelas_id_index');
            $table->index('mapel_id', 'jadwal_mapel_id_index');
            $table->index('sekolah_id', 'jadwal_sekolah_id_index');
            $table->index('semester_id', 'jadwal_semester_id_index');
            $table->index('tugas_mengajar_id', 'jadwal_tugas_mengajar_id_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jadwal');
    }
};
