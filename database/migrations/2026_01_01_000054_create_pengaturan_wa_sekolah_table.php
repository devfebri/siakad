<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengaturan_wa_sekolah', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('sekolah_id');
            $table->boolean('aktif')->default(false);
            $table->string('driver', 20)->default('fonnte');
            $table->text('token')->nullable();
            $table->text('kunci2')->nullable();
            $table->string('server_url', 200)->nullable();
            $table->string('nomor_admin', 25)->nullable();
            $table->unsignedSmallInteger('batas_per_menit')->default(20);
            $table->text('event_aktif')->nullable();
            $table->text('templat')->nullable();
            $table->timestamps();

            $table->unique('sekolah_id', 'pengaturan_wa_sekolah_sekolah_id_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengaturan_wa_sekolah');
    }
};
