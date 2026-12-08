<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('berita', function (Blueprint $table) {
            $table->id();
            $table->string('berita_judul', 100);
            $table->text('berita_isi');
            $table->timestamp('berita_tanggal')->useCurrent();
            $table->unsignedBigInteger('kategori_id');
            $table->unsignedInteger('berita_views')->default(0);
            $table->string('berita_gambar', 100)->nullable();
            $table->string('berita_img_slider', 200)->nullable();
            $table->string('author', 200);
            $table->string('berita_slug', 200);
            $table->timestamps();
            $table->unsignedBigInteger('sekolah_id')->nullable();

            $table->index('berita_slug', 'berita_berita_slug_index');
            $table->index('kategori_id', 'berita_kategori_id_index');
            $table->index('sekolah_id', 'berita_sekolah_id_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('berita');
    }
};
