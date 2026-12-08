<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guru_mapel', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('sekolah_id')->nullable();
            $table->unsignedBigInteger('guru_id');
            $table->unsignedBigInteger('mapel_id');
            $table->boolean('utama')->default(false);
            $table->timestamps();

            $table->index('mapel_id', 'guru_mapel_mapel_id_index');
            $table->index('sekolah_id', 'guru_mapel_sekolah_id_index');
            $table->unique(['guru_id', 'mapel_id'], 'guru_mapel_unik');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('guru_mapel');
    }
};
