<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Draf jadwal (disusun admin, baru berlaku setelah diterbitkan) dan hari/jam guru tidak bisa mengajar. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jadwal_draf', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('sekolah_id')->nullable()->index();
            $t->unsignedBigInteger('semester_id');
            $t->unsignedBigInteger('rombel_id');
            $t->unsignedBigInteger('tugas_mengajar_id');
            $t->unsignedTinyInteger('hari'); // 1 = Senin
            $t->unsignedTinyInteger('jam_ke_mulai')->nullable(); // kosong pada jadwal lama yang belum dipetakan ke jam pelajaran
            $t->unsignedTinyInteger('jam_ke_selesai')->nullable();
            $t->unsignedTinyInteger('jp'); // jumlah JP yang dipakai blok ini
            $t->time('jam_mulai');
            $t->time('jam_selesai');
            $t->string('ruang', 40)->nullable();
            $t->timestamps();

            $t->index(['semester_id', 'rombel_id', 'hari']);
            $t->index(['semester_id', 'hari']);
            $t->index('tugas_mengajar_id');
        });

        Schema::create('ketersediaan_guru', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('sekolah_id')->nullable()->index();
            $t->unsignedBigInteger('guru_id');
            $t->unsignedBigInteger('semester_id');
            $t->unsignedTinyInteger('hari');
            $t->time('mulai');
            $t->time('selesai');
            $t->string('keterangan', 120)->nullable();
            $t->timestamps();

            $t->index(['semester_id', 'guru_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ketersediaan_guru');
        Schema::dropIfExists('jadwal_draf');
    }
};
