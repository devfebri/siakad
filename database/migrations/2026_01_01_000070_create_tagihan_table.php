<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tagihan', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('sekolah_id');
            $table->unsignedBigInteger('siswa_id');
            $table->unsignedBigInteger('jenis_biaya_id')->nullable();
            $table->unsignedBigInteger('tahun_ajaran_id')->nullable();
            $table->string('nama', 150);
            $table->string('periode', 20);
            $table->unsignedBigInteger('jumlah');
            $table->unsignedBigInteger('terbayar')->default(0);
            $table->string('status', 10)->default('belum');
            $table->date('jatuh_tempo')->nullable();
            $table->string('catatan', 300)->nullable();
            $table->timestamps();

            $table->index('jatuh_tempo', 'tagihan_jatuh_tempo_index');
            $table->index('jenis_biaya_id', 'tagihan_jenis_biaya_id_index');
            $table->index('sekolah_id', 'tagihan_sekolah_id_index');
            $table->index('siswa_id', 'tagihan_siswa_id_index');
            $table->index('status', 'tagihan_status_index');
            $table->index('tahun_ajaran_id', 'tagihan_tahun_ajaran_id_index');
            $table->unique(['sekolah_id', 'siswa_id', 'jenis_biaya_id', 'periode'], 'tagihan_unik');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tagihan');
    }
};
