<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rombel', function (Blueprint $table) {
            $table->id();
            $table->string('nama_kelas', 100);
            $table->timestamps();
            $table->unsignedBigInteger('sekolah_id')->nullable();
            $table->unsignedBigInteger('tahun_ajaran_id')->nullable();
            $table->string('tingkat', 10)->nullable();
            $table->unsignedBigInteger('wali_guru_id')->nullable();

            $table->index('sekolah_id', 'kelas_sekolah_id_index');
            $table->index('tahun_ajaran_id', 'rombel_tahun_ajaran_id_index');
            $table->index('wali_guru_id', 'rombel_wali_guru_id_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rombel');
    }
};
