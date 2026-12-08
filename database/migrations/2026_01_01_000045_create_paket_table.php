<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('paket', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 40);
            $table->string('nama', 80);
            $table->string('deskripsi', 300)->nullable();
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->boolean('aktif')->default(true);
            $table->timestamps();

            $table->unique('kode', 'paket_kode_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('paket');
    }
};
