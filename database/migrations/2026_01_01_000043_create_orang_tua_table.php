<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orang_tua', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('sekolah_id');
            $table->unsignedBigInteger('user_id');
            $table->string('nama', 100);
            $table->string('no_hp', 30)->nullable();
            $table->string('pekerjaan', 100)->nullable();
            $table->string('alamat', 255)->nullable();
            $table->timestamps();

            $table->index('sekolah_id', 'orang_tua_sekolah_id_index');
            $table->unique('user_id', 'orang_tua_user_id_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orang_tua');
    }
};
