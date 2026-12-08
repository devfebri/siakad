<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('langganan', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('sekolah_id');
            $table->unsignedBigInteger('paket_id');
            $table->unsignedBigInteger('invoice_id')->nullable();
            $table->unsignedTinyInteger('durasi_bulan');
            $table->date('mulai');
            $table->date('berakhir');
            $table->string('status', 15)->default('aktif');
            $table->boolean('trial')->default(false);
            $table->string('catatan', 300)->nullable();
            $table->timestamps();
            $table->timestamp('pengingat_h30_at')->nullable();
            $table->timestamp('pengingat_h7_at')->nullable();
            $table->timestamp('pengingat_h1_at')->nullable();

            $table->index('berakhir', 'langganan_berakhir_index');
            $table->index('invoice_id', 'langganan_invoice_id_index');
            $table->index('paket_id', 'langganan_paket_id_index');
            $table->index('sekolah_id', 'langganan_sekolah_id_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('langganan');
    }
};
