<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('log_aktivitas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('sekolah_id')->nullable();
            $table->string('aksi', 60);
            $table->string('deskripsi', 300);
            $table->text('data')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamps();

            $table->index('aksi', 'log_aktivitas_aksi_index');
            $table->index('sekolah_id', 'log_aktivitas_sekolah_id_index');
            $table->index('user_id', 'log_aktivitas_user_id_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('log_aktivitas');
    }
};
