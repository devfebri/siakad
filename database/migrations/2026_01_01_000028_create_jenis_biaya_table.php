<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jenis_biaya', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('sekolah_id');
            $table->string('nama', 100);
            $table->unsignedBigInteger('nominal')->default(0);
            $table->string('jenis', 10)->default('bulanan');
            $table->boolean('aktif')->default(true);
            $table->timestamps();

            $table->index('sekolah_id', 'jenis_biaya_sekolah_id_index');
            $table->unique(['sekolah_id', 'nama'], 'jenis_biaya_sekolah_id_nama_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jenis_biaya');
    }
};
