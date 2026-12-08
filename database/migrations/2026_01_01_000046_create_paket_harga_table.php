<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('paket_harga', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('paket_id');
            $table->unsignedTinyInteger('durasi_bulan');
            $table->unsignedBigInteger('harga');
            $table->timestamps();

            $table->unique(['paket_id', 'durasi_bulan'], 'paket_harga_paket_id_durasi_bulan_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('paket_harga');
    }
};
