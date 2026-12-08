<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('siswa', function (Blueprint $table) {
            $table->id();
            $table->string('nisn', 100);
            $table->string('nama_siswa', 100);
            $table->string('agama', 100);
            $table->string('jenis_kelamin', 100);
            $table->date('tanggal_lahir');
            $table->string('avatar', 200)->nullable();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('kelas_id')->nullable();
            $table->timestamps();
            $table->unsignedBigInteger('sekolah_id')->nullable();
            $table->string('status', 15)->default('aktif');

            $table->index('kelas_id', 'siswa_kelas_id_index');
            $table->index('sekolah_id', 'siswa_sekolah_id_index');
            $table->index('status', 'siswa_status_index');
            $table->index('user_id', 'siswa_user_id_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('siswa');
    }
};
