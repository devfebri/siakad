<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ppdb_pendaftar', function (Blueprint $table) {
            $table->id();
            $table->string('no_pendaftaran', 30);
            $table->string('tahun_ajaran', 9);
            $table->string('nama', 120);
            $table->string('jenis_kelamin', 12);
            $table->string('agama', 20)->nullable();
            $table->string('tempat_lahir', 80);
            $table->date('tanggal_lahir');
            $table->string('nisn', 20)->nullable();
            $table->string('asal_sekolah', 120);
            $table->text('alamat');
            $table->string('nama_ortu', 120);
            $table->string('telepon', 25);
            $table->string('email', 150)->nullable();
            $table->string('jalur', 30);
            $table->string('peminatan', 30)->nullable();
            $table->decimal('nilai_rata', 5, 2)->nullable();
            $table->string('berkas', 255)->nullable();
            $table->string('status', 12)->default('menunggu');
            $table->unsignedBigInteger('siswa_id')->nullable();
            $table->timestamp('dijadikan_siswa_pada')->nullable();
            $table->text('catatan')->nullable();
            $table->timestamps();
            $table->unsignedBigInteger('sekolah_id')->nullable();

            $table->unique('no_pendaftaran', 'ppdb_pendaftar_no_pendaftaran_unique');
            $table->index('sekolah_id', 'ppdb_pendaftar_sekolah_id_index');
            $table->index('siswa_id', 'ppdb_pendaftar_siswa_id_index');
            $table->index('status', 'ppdb_pendaftar_status_index');
            $table->index('tahun_ajaran', 'ppdb_pendaftar_tahun_ajaran_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ppdb_pendaftar');
    }
};
