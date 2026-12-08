<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('webhook_log', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('sekolah_id');
            $table->unsignedBigInteger('sso_klien_id');
            $table->char('pengiriman_id', 36);
            $table->string('event', 60);
            $table->unsignedTinyInteger('percobaan')->default(1);
            $table->string('status', 12);
            $table->unsignedSmallInteger('http_status')->nullable();
            $table->string('pesan', 300)->nullable();
            $table->unsignedInteger('durasi_ms')->nullable();
            $table->timestamps();

            $table->index('pengiriman_id', 'webhook_log_pengiriman_id_index');
            $table->index('sekolah_id', 'webhook_log_sekolah_id_index');
            $table->index('sso_klien_id', 'webhook_log_sso_klien_id_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('webhook_log');
    }
};
