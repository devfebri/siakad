<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jam_pelajaran_slot', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('sekolah_id')->nullable();
            $table->unsignedBigInteger('template_id');
            $table->unsignedSmallInteger('urutan');
            $table->string('jenis', 12);
            $table->unsignedTinyInteger('jam_ke')->nullable();
            $table->string('label', 60)->nullable();
            $table->time('mulai');
            $table->time('selesai');
            $table->timestamps();

            $table->index('sekolah_id', 'jam_pelajaran_slot_sekolah_id_index');
            $table->unique(['template_id', 'urutan'], 'jam_pelajaran_slot_urutan');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jam_pelajaran_slot');
    }
};
