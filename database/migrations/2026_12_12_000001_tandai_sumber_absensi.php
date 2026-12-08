<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Persiapan Ruang Hadir: sumber tiap baris absensi dan penanda notifikasi WhatsApp. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('absensi', function (Blueprint $t) {
            if (! Schema::hasColumn('absensi', 'sumber')) {
                $t->string('sumber', 20)->default('manual')->index(); // manual | ruang_hadir
            }
            if (! Schema::hasColumn('absensi', 'notifikasi_wa_at')) {
                $t->timestamp('notifikasi_wa_at')->nullable();
            }
            if (! Schema::hasIndex('absensi', ['sekolah_id', 'tanggal'])) {
                $t->index(['sekolah_id', 'tanggal']);
            }
        });
    }

    public function down(): void
    {
        Schema::table('absensi', function (Blueprint $t) {
            $t->dropIndex(['sekolah_id', 'tanggal']);
            $t->dropIndex(['sumber']);
            $t->dropColumn(['sumber', 'notifikasi_wa_at']);
        });
    }
};
