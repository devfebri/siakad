<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Jadwal terbit berlaku per tanggal. Kolom lama tidak berubah arti; baris lama (tanggal kosong) dianggap berlaku sepanjang semesternya.
 * Aplikasi lain (Ruang Hadir, E-Learning) harus menyaring dengan: (berlaku_mulai IS NULL OR berlaku_mulai <= :tgl) AND (berlaku_sampai IS NULL OR berlaku_sampai >= :tgl).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jadwal', function (Blueprint $t) {
            $t->unsignedBigInteger('tugas_mengajar_id')->nullable()->index();
            $t->unsignedTinyInteger('jam_ke_mulai')->nullable();
            $t->unsignedTinyInteger('jam_ke_selesai')->nullable();
            $t->date('berlaku_mulai')->nullable();
            $t->date('berlaku_sampai')->nullable();
            $t->index(['semester_id', 'berlaku_mulai', 'berlaku_sampai'], 'jadwal_berlaku_index');
        });

        Schema::create('jadwal_terbit_log', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('sekolah_id')->nullable()->index();
            $t->unsignedBigInteger('semester_id');
            $t->date('berlaku_mulai');
            $t->unsignedBigInteger('oleh')->nullable();
            $t->json('ringkasan');
            $t->timestamps();

            $t->index(['semester_id', 'berlaku_mulai']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jadwal_terbit_log');
        Schema::table('jadwal', function (Blueprint $t) {
            $t->dropIndex('jadwal_berlaku_index');
            $t->dropColumn(['tugas_mengajar_id', 'jam_ke_mulai', 'jam_ke_selesai', 'berlaku_mulai', 'berlaku_sampai']);
        });
    }
};
