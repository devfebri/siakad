<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('program_unggulan', function (Blueprint $table) {
            $table->id();
            $table->string('judul', 100);
            $table->string('deskripsi', 300)->nullable();
            $table->string('ikon', 40)->default('book');
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->boolean('aktif')->default(true);
            $table->timestamps();
            $table->unsignedBigInteger('sekolah_id')->nullable();

            $table->index('sekolah_id', 'program_unggulan_sekolah_id_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('program_unggulan');
    }
};
