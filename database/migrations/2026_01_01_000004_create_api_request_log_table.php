<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('api_request_log', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('sekolah_id');
            $table->date('tanggal');
            $table->unsignedInteger('jumlah')->default(0);
            $table->timestamps();

            $table->index('sekolah_id', 'api_request_log_sekolah_id_index');
            $table->unique(['sekolah_id', 'tanggal'], 'api_request_log_sekolah_id_tanggal_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('api_request_log');
    }
};
