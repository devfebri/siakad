<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jam_pelajaran_template', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('sekolah_id')->nullable();
            $table->unsignedBigInteger('tahun_ajaran_id');
            $table->string('nama', 60);
            $table->json('hari');
            $table->timestamps();

            $table->index('sekolah_id', 'jam_pelajaran_template_sekolah_id_index');
            $table->index('tahun_ajaran_id', 'jam_pelajaran_template_tahun_ajaran_id_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jam_pelajaran_template');
    }
};
