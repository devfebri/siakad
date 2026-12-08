<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bobot_nilai', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('sekolah_id');
            $table->string('jenis', 12);
            $table->string('label', 40);
            $table->unsignedTinyInteger('bobot');
            $table->unsignedTinyInteger('urutan')->default(0);
            $table->timestamps();

            $table->index('sekolah_id', 'bobot_nilai_sekolah_id_index');
            $table->unique(['sekolah_id', 'jenis'], 'bobot_nilai_sekolah_id_jenis_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bobot_nilai');
    }
};
