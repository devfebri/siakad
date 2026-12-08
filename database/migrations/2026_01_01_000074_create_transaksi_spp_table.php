<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transaksi_spp', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('sekolah_id');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('driver', 20);
            $table->string('order_id', 64);
            $table->unsignedBigInteger('subtotal');
            $table->unsignedBigInteger('biaya_admin')->default(0);
            $table->string('biaya_ditanggung', 10)->default('sekolah');
            $table->unsignedBigInteger('total');
            $table->string('status', 15)->default('menunggu');
            $table->text('url_bayar')->nullable();
            $table->string('referensi', 120)->nullable();
            $table->string('metode', 60)->nullable();
            $table->timestamp('kedaluwarsa_pada')->nullable();
            $table->timestamp('dibayar_pada')->nullable();
            $table->string('catatan', 300)->nullable();
            $table->timestamps();

            $table->unique('order_id', 'transaksi_spp_order_id_unique');
            $table->index('sekolah_id', 'transaksi_spp_sekolah_id_index');
            $table->index('status', 'transaksi_spp_status_index');
            $table->index('user_id', 'transaksi_spp_user_id_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transaksi_spp');
    }
};
