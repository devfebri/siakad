<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('berita_media', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('sekolah_id')->nullable();
            $table->unsignedBigInteger('berita_id');
            $table->string('jenis', 10); // foto | video
            $table->string('file', 120)->nullable(); // nama berkas di storage/berita/media (foto atau video unggahan)
            $table->string('url', 255)->nullable(); // tautan YouTube/Vimeo (video tanpa unggahan)
            $table->string('keterangan', 150)->nullable();
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->timestamps();

            $table->index('berita_id', 'berita_media_berita_id_index');
            $table->index('sekolah_id', 'berita_media_sekolah_id_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('berita_media');
    }
};
