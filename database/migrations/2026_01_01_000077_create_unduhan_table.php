<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('unduhan', function (Blueprint $table) {
            $table->id();
            $table->string('judul', 150);
            $table->string('kategori', 60)->default('Umum');
            $table->text('deskripsi')->nullable();
            $table->string('berkas', 120);
            $table->string('nama_asli', 150);
            $table->string('mime', 100);
            $table->unsignedInteger('ukuran');
            $table->unsignedInteger('jumlah_unduh')->default(0);
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->boolean('aktif')->default(true);
            $table->timestamps();
            $table->unsignedBigInteger('sekolah_id')->nullable();

            $table->index('aktif', 'unduhan_aktif_index');
            $table->index('kategori', 'unduhan_kategori_index');
            $table->index('sekolah_id', 'unduhan_sekolah_id_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('unduhan');
    }
};
