<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guru', function (Blueprint $table) {
            $table->id();
            $table->string('nip_guru', 100);
            $table->string('nama_guru', 200);
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('mapel_id')->nullable();
            $table->string('jenis_kelamin', 100);
            $table->string('no_hp', 100);
            $table->dateTime('tanggal_lahir');
            $table->string('avatar', 110)->nullable();
            $table->timestamps();
            $table->unsignedBigInteger('sekolah_id')->nullable();

            $table->index('mapel_id', 'guru_mapel_id_index');
            $table->index('sekolah_id', 'guru_sekolah_id_index');
            $table->index('user_id', 'guru_user_id_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('guru');
    }
};
