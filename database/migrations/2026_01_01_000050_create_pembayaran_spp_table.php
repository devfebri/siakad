<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pembayaran_spp', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('sekolah_id');
            $table->string('nomor', 30);
            $table->unsignedBigInteger('tagihan_id');
            $table->string('transaksi_id', 64)->nullable();
            $table->unsignedBigInteger('jumlah');
            $table->string('metode', 15)->default('tunai');
            $table->date('tanggal');
            $table->string('referensi', 120)->nullable();
            $table->string('catatan', 300)->nullable();
            $table->unsignedBigInteger('diterima_oleh')->nullable();
            $table->timestamp('dibatalkan_pada')->nullable();
            $table->string('alasan_batal', 200)->nullable();
            $table->timestamps();

            $table->index('sekolah_id', 'pembayaran_spp_sekolah_id_index');
            $table->unique(['sekolah_id', 'nomor'], 'pembayaran_spp_sekolah_id_nomor_unique');
            $table->index('tagihan_id', 'pembayaran_spp_tagihan_id_index');
            $table->index('transaksi_id', 'pembayaran_spp_transaksi_id_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pembayaran_spp');
    }
};
