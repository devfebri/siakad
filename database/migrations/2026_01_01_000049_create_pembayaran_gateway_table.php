<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pembayaran_gateway', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('invoice_id');
            $table->string('driver', 20);
            $table->string('order_id', 64);
            $table->unsignedBigInteger('jumlah');
            $table->string('status', 15)->default('menunggu');
            $table->text('url_bayar')->nullable();
            $table->string('referensi', 120)->nullable();
            $table->string('metode', 60)->nullable();
            $table->timestamp('kedaluwarsa_pada')->nullable();
            $table->timestamp('dibayar_pada')->nullable();
            $table->string('catatan', 300)->nullable();
            $table->timestamps();

            $table->index('invoice_id', 'pembayaran_gateway_invoice_id_index');
            $table->unique('order_id', 'pembayaran_gateway_order_id_unique');
            $table->index('status', 'pembayaran_gateway_status_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pembayaran_gateway');
    }
};
