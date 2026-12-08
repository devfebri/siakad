<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Template jam pelajaran (bel): daftar slot berurutan, dipasang ke hari-hari sekolah, per tahun ajaran. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jam_pelajaran_template', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('sekolah_id')->nullable()->index();
            $t->unsignedBigInteger('tahun_ajaran_id')->index();
            $t->string('nama', 60);
            $t->json('hari'); // nomor hari yang memakai template ini, 1 = Senin
            $t->timestamps();
        });

        Schema::create('jam_pelajaran_slot', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('sekolah_id')->nullable()->index();
            $t->unsignedBigInteger('template_id');
            $t->unsignedSmallInteger('urutan');
            $t->string('jenis', 12); // pelajaran | istirahat | kegiatan
            $t->unsignedTinyInteger('jam_ke')->nullable(); // hanya untuk jenis pelajaran
            $t->string('label', 60)->nullable();
            $t->time('mulai');
            $t->time('selesai');
            $t->timestamps();

            $t->unique(['template_id', 'urutan'], 'jam_pelajaran_slot_urutan');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jam_pelajaran_slot');
        Schema::dropIfExists('jam_pelajaran_template');
    }
};
