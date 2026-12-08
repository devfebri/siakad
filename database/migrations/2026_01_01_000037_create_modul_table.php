<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('modul', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 40);
            $table->string('nama', 80);
            $table->string('deskripsi', 200)->nullable();
            $table->timestamps();

            $table->unique('kode', 'modul_kode_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('modul');
    }
};
