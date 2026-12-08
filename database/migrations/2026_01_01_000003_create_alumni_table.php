<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('alumni', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('sekolah_id');
            $table->unsignedBigInteger('siswa_id');
            $table->unsignedSmallInteger('angkatan');
            $table->date('tanggal_lulus');
            $table->string('status', 12)->default('lulus');
            $table->string('no_ijazah', 60)->nullable();
            $table->timestamps();

            $table->index('angkatan', 'alumni_angkatan_index');
            $table->index('sekolah_id', 'alumni_sekolah_id_index');
            $table->unique('siswa_id', 'alumni_siswa_id_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alumni');
    }
};
