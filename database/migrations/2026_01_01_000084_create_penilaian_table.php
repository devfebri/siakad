<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Alur penilaian: periode per semester, lembar nilai per mapel-rombel-semester (bobot, status, draft, validasi). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('semester', function (Blueprint $table) {
            $table->boolean('penilaian_dibuka')->default(false);
            $table->timestamp('penilaian_diubah_at')->nullable();
            $table->unsignedBigInteger('penilaian_diubah_oleh')->nullable();
        });

        Schema::create('penilaian', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('sekolah_id')->nullable()->index();
            $table->unsignedBigInteger('semester_id');
            $table->unsignedBigInteger('rombel_id');
            $table->unsignedBigInteger('mapel_id');
            $table->unsignedBigInteger('guru_id')->nullable()->index();
            foreach (['absensi', 'tugas', 'uh', 'uts', 'uas'] as $komponen) {
                $table->unsignedTinyInteger("bobot_$komponen")->nullable();
            }
            $table->string('status', 12)->default('draft');
            $table->timestamp('dikirim_draft_at')->nullable();
            $table->json('draft_data')->nullable();
            $table->timestamp('disimpan_permanen_at')->nullable();
            $table->unsignedBigInteger('divalidasi_oleh')->nullable();
            $table->timestamp('divalidasi_at')->nullable();
            $table->unsignedBigInteger('dikembalikan_oleh')->nullable();
            $table->timestamp('dikembalikan_at')->nullable();
            $table->string('catatan_pengembalian', 500)->nullable();
            $table->timestamps();

            $table->unique(['semester_id', 'rombel_id', 'mapel_id'], 'penilaian_unik');
        });

        $this->isiDataLama();
    }

    /**
     * Nilai yang sudah ada sebelum alur ini. Semester lampau dianggap sudah sah (divalidasi, bobot lama sekolah) supaya
     * rapornya tidak hilang. Semester yang sedang aktif menjadi draft tanpa bobot: guru melengkapinya lewat alur baru.
     */
    public function isiDataLama(): void
    {
        $semester = DB::table('semester')->get(['id', 'aktif'])->keyBy('id');
        $bobot = Schema::hasTable('bobot_nilai') ? DB::table('bobot_nilai')->get()->groupBy('sekolah_id') : collect();
        $bawaan = ['tugas' => 20, 'uh' => 20, 'uts' => 25, 'uas' => 35];

        $lembar = DB::table('nilai')->whereNotNull('semester_id')
            ->select('sekolah_id', 'semester_id', 'kelas_id', 'mapel_id')->distinct()->get();

        foreach ($lembar as $l) {
            $lampau = isset($semester[$l->semester_id]) && ! $semester[$l->semester_id]->aktif;
            $milikSekolah = $bobot->get($l->sekolah_id)?->pluck('bobot', 'jenis')->all() ?: $bawaan;

            DB::table('penilaian')->insertOrIgnore([
                'sekolah_id' => $l->sekolah_id, 'semester_id' => $l->semester_id, 'rombel_id' => $l->kelas_id, 'mapel_id' => $l->mapel_id,
                'bobot_absensi' => $lampau ? 0 : null,
                'bobot_tugas' => $lampau ? ($milikSekolah['tugas'] ?? 0) : null,
                'bobot_uh' => $lampau ? ($milikSekolah['uh'] ?? 0) : null,
                'bobot_uts' => $lampau ? ($milikSekolah['uts'] ?? 0) : null,
                'bobot_uas' => $lampau ? ($milikSekolah['uas'] ?? 0) : null,
                'status' => $lampau ? 'divalidasi' : 'draft',
                'divalidasi_at' => $lampau ? now() : null,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('penilaian');
        Schema::table('semester', fn (Blueprint $table) => $table->dropColumn(['penilaian_dibuka', 'penilaian_diubah_at', 'penilaian_diubah_oleh']));
    }
};
