<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jadwal_draf', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('sekolah_id')->nullable();
            $table->unsignedBigInteger('semester_id');
            $table->unsignedBigInteger('rombel_id');
            $table->unsignedBigInteger('tugas_mengajar_id');
            $table->unsignedTinyInteger('hari');
            $table->unsignedTinyInteger('jam_ke_mulai')->nullable();
            $table->unsignedTinyInteger('jam_ke_selesai')->nullable();
            $table->unsignedTinyInteger('jp');
            $table->time('jam_mulai');
            $table->time('jam_selesai');
            $table->string('ruang', 40)->nullable();
            $table->timestamps();

            $table->index('sekolah_id', 'jadwal_draf_sekolah_id_index');
            $table->index(['semester_id', 'hari'], 'jadwal_draf_semester_id_hari_index');
            $table->index(['semester_id', 'rombel_id', 'hari'], 'jadwal_draf_semester_id_rombel_id_hari_index');
            $table->index('tugas_mengajar_id', 'jadwal_draf_tugas_mengajar_id_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jadwal_draf');
    }
};
