<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('absensi', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('siswa_id');
            $table->unsignedBigInteger('kelas_id');
            $table->date('tanggal');
            $table->string('status', 10);
            $table->string('keterangan', 150)->nullable();
            $table->unsignedBigInteger('dicatat_oleh')->nullable();
            $table->timestamps();
            $table->unsignedBigInteger('sekolah_id')->nullable();
            $table->unsignedBigInteger('semester_id')->nullable();
            $table->string('sumber', 20)->default('manual');
            $table->timestamp('notifikasi_wa_at')->nullable();

            $table->index('kelas_id', 'absensi_kelas_id_index');
            $table->index(['kelas_id', 'tanggal'], 'absensi_kelas_id_tanggal_index');
            $table->index('sekolah_id', 'absensi_sekolah_id_index');
            $table->index(['sekolah_id', 'tanggal'], 'absensi_sekolah_id_tanggal_index');
            $table->index('semester_id', 'absensi_semester_id_index');
            $table->unique(['siswa_id', 'tanggal'], 'absensi_siswa_id_tanggal_unique');
            $table->index('sumber', 'absensi_sumber_index');
            $table->index('tanggal', 'absensi_tanggal_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('absensi');
    }
};
