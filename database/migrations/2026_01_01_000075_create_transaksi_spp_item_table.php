<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transaksi_spp_item', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('transaksi_spp_id');
            $table->unsignedBigInteger('tagihan_id');
            $table->unsignedBigInteger('jumlah');
            $table->timestamps();

            $table->index('tagihan_id', 'transaksi_spp_item_tagihan_id_index');
            $table->index('transaksi_spp_id', 'transaksi_spp_item_transaksi_spp_id_index');
            $table->unique(['transaksi_spp_id', 'tagihan_id'], 'transaksi_spp_item_transaksi_spp_id_tagihan_id_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transaksi_spp_item');
    }
};
