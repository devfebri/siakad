<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wa_log', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('sekolah_id');
            $table->string('kejadian', 30);
            $table->string('referensi', 120);
            $table->string('nomor', 20);
            $table->text('pesan');
            $table->string('status', 12)->default('antri');
            $table->unsignedTinyInteger('percobaan')->default(0);
            $table->string('galat', 300)->nullable();
            $table->string('id_pesan', 100)->nullable();
            $table->string('driver', 20)->nullable();
            $table->timestamp('terkirim_pada')->nullable();
            $table->timestamps();

            $table->index('sekolah_id', 'wa_log_sekolah_id_index');
            $table->index('status', 'wa_log_status_index');
            $table->unique(['sekolah_id', 'kejadian', 'referensi', 'nomor'], 'wa_log_unik');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wa_log');
    }
};
