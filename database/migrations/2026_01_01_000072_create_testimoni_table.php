<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('testimoni', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 100);
            $table->string('peran', 120)->nullable();
            $table->string('foto', 100)->nullable();
            $table->text('isi');
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->boolean('aktif')->default(true);
            $table->timestamps();
            $table->unsignedBigInteger('sekolah_id')->nullable();

            $table->index('sekolah_id', 'testimoni_sekolah_id_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('testimoni');
    }
};
