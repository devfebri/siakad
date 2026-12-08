<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('semester', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('sekolah_id');
            $table->unsignedBigInteger('tahun_ajaran_id');
            $table->string('jenis', 6);
            $table->date('mulai');
            $table->date('selesai');
            $table->unsignedTinyInteger('kkm')->default(70);
            $table->boolean('aktif')->default(false);
            $table->timestamps();

            $table->index('sekolah_id', 'semester_sekolah_id_index');
            $table->index('tahun_ajaran_id', 'semester_tahun_ajaran_id_index');
            $table->unique(['tahun_ajaran_id', 'jenis'], 'semester_tahun_ajaran_id_jenis_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('semester');
    }
};
