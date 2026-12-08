<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengaturan', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 255)->nullable();
            $table->string('judul', 200)->nullable();
            $table->text('deskripsi')->nullable();
            $table->string('gambar', 255)->nullable();
            $table->timestamps();
            $table->unsignedBigInteger('sekolah_id')->nullable();
            $table->unsignedTinyInteger('slot')->nullable();

            $table->index('sekolah_id', 'pengaturan_sekolah_id_index');
            $table->unique(['sekolah_id', 'slot'], 'pengaturan_sekolah_id_slot_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengaturan');
    }
};
