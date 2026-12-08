<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ketersediaan_guru', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('sekolah_id')->nullable();
            $table->unsignedBigInteger('guru_id');
            $table->unsignedBigInteger('semester_id');
            $table->unsignedTinyInteger('hari');
            $table->time('mulai');
            $table->time('selesai');
            $table->string('keterangan', 120)->nullable();
            $table->timestamps();

            $table->index('sekolah_id', 'ketersediaan_guru_sekolah_id_index');
            $table->index(['semester_id', 'guru_id'], 'ketersediaan_guru_semester_id_guru_id_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ketersediaan_guru');
    }
};
