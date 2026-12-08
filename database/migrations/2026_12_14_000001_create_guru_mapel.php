<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * "Mapel yang Diampu": satu guru boleh mengampu beberapa mapel (satu di antaranya utama).
 * guru.mapel_id tetap ada, kini boleh kosong dan selalu diselaraskan dengan mapel utama, supaya kode lama dan API tidak rusak.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('guru_mapel')) {
            Schema::create('guru_mapel', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('sekolah_id')->nullable()->index();
                $t->unsignedBigInteger('guru_id');
                $t->unsignedBigInteger('mapel_id');
                $t->boolean('utama')->default(false);
                $t->timestamps();

                $t->unique(['guru_id', 'mapel_id'], 'guru_mapel_unik');
                $t->index('mapel_id');
            });
        }

        Schema::table('guru', function (Blueprint $t) {
            $t->unsignedBigInteger('mapel_id')->nullable()->change();
        });

        // Isi dari kolom lama sebagai mapel utama. Aman dijalankan berulang: pasangan yang sudah ada dilewati.
        DB::table('guru')->whereNotNull('mapel_id')->orderBy('id')->each(function ($guru) {
            $ada = DB::table('guru_mapel')->where('guru_id', $guru->id)->where('mapel_id', $guru->mapel_id)->exists();
            if (! $ada) {
                DB::table('guru_mapel')->insert([
                    'sekolah_id' => $guru->sekolah_id, 'guru_id' => $guru->id, 'mapel_id' => $guru->mapel_id, 'utama' => true,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('guru_mapel'); // guru.mapel_id dibiarkan boleh kosong
    }
};
