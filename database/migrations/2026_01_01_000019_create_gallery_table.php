<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gallery', function (Blueprint $table) {
            $table->id();
            $table->string('author', 255);
            $table->string('foto', 255);
            $table->timestamps();
            $table->unsignedBigInteger('sekolah_id')->nullable();

            $table->index('sekolah_id', 'gallery_sekolah_id_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gallery');
    }
};
