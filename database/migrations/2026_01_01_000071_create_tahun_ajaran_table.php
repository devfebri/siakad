<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tahun_ajaran', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('sekolah_id');
            $table->string('nama', 9);
            $table->date('mulai');
            $table->date('selesai');
            $table->timestamps();
            $table->string('status', 10)->default('draf');
            $table->unsignedBigInteger('dari_tahun_id')->nullable();

            $table->index('sekolah_id', 'tahun_ajaran_sekolah_id_index');
            $table->unique(['sekolah_id', 'nama'], 'tahun_ajaran_sekolah_id_nama_unique');
            $table->index('status', 'tahun_ajaran_status_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tahun_ajaran');
    }
};
