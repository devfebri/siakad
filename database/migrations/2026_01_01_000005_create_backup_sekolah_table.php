<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('backup_sekolah', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('sekolah_id');
            $table->string('jenis', 12)->default('manual');
            $table->string('status', 12)->default('berjalan');
            $table->string('berkas', 255)->nullable();
            $table->unsignedBigInteger('ukuran')->default(0);
            $table->string('checksum', 64)->nullable();
            $table->unsignedInteger('jumlah_tabel')->default(0);
            $table->unsignedInteger('jumlah_baris')->default(0);
            $table->unsignedInteger('jumlah_berkas')->default(0);
            $table->unsignedBigInteger('dibuat_oleh')->nullable();
            $table->string('galat', 300)->nullable();
            $table->timestamps();

            $table->index('sekolah_id', 'backup_sekolah_sekolah_id_index');
            $table->index('status', 'backup_sekolah_status_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('backup_sekolah');
    }
};
