<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jadwal_terbit_log', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('sekolah_id')->nullable();
            $table->unsignedBigInteger('semester_id');
            $table->date('berlaku_mulai');
            $table->unsignedBigInteger('oleh')->nullable();
            $table->json('ringkasan');
            $table->timestamps();

            $table->index('sekolah_id', 'jadwal_terbit_log_sekolah_id_index');
            $table->index(['semester_id', 'berlaku_mulai'], 'jadwal_terbit_log_semester_id_berlaku_mulai_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jadwal_terbit_log');
    }
};
