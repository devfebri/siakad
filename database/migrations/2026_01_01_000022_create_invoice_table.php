<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoice', function (Blueprint $table) {
            $table->id();
            $table->string('nomor', 30);
            $table->unsignedBigInteger('sekolah_id');
            $table->unsignedBigInteger('paket_id');
            $table->unsignedTinyInteger('durasi_bulan');
            $table->unsignedBigInteger('jumlah');
            $table->string('status', 15)->default('menunggu');
            $table->date('jatuh_tempo')->nullable();
            $table->dateTime('dibayar_pada')->nullable();
            $table->string('metode', 60)->nullable();
            $table->string('catatan', 300)->nullable();
            $table->unsignedBigInteger('dikonfirmasi_oleh')->nullable();
            $table->unsignedBigInteger('langganan_id')->nullable();
            $table->timestamps();

            $table->unique('nomor', 'invoice_nomor_unique');
            $table->index('paket_id', 'invoice_paket_id_index');
            $table->index('sekolah_id', 'invoice_sekolah_id_index');
            $table->index('status', 'invoice_status_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice');
    }
};
