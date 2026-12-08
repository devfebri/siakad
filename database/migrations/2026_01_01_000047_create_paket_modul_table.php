<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('paket_modul', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('paket_id');
            $table->unsignedBigInteger('modul_id');

            $table->unique(['paket_id', 'modul_id'], 'paket_modul_paket_id_modul_id_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('paket_modul');
    }
};
