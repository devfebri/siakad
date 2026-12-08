<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mapel', function (Blueprint $table) {
            $table->id();
            $table->string('mapel_nama', 200);
            $table->timestamps();
            $table->unsignedBigInteger('sekolah_id')->nullable();

            $table->index('sekolah_id', 'mapel_sekolah_id_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mapel');
    }
};
