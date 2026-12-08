<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengumuman', function (Blueprint $table) {
            $table->increments('pengumuman_id');
            $table->string('pengumuman_judul', 150);
            $table->text('pengumuman_deskripsi');
            $table->timestamp('pengumuman_tanggal')->useCurrent();
            $table->string('pengumuman_author', 100);
            $table->timestamps();
            $table->unsignedBigInteger('sekolah_id')->nullable();

            $table->index('sekolah_id', 'pengumuman_sekolah_id_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengumuman');
    }
};
