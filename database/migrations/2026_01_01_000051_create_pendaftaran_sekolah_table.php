<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pendaftaran_sekolah', function (Blueprint $table) {
            $table->id();
            $table->string('token_hash', 64);
            $table->string('email', 191);
            $table->string('subdomain', 60);
            $table->string('npsn', 20)->nullable();
            $table->text('data');
            $table->boolean('pakai_trial')->default(false);
            $table->timestamp('kedaluwarsa_pada');
            $table->timestamp('diverifikasi_pada')->nullable();
            $table->unsignedBigInteger('sekolah_id')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamps();

            $table->index('email', 'pendaftaran_sekolah_email_index');
            $table->index('npsn', 'pendaftaran_sekolah_npsn_index');
            $table->index('subdomain', 'pendaftaran_sekolah_subdomain_index');
            $table->unique('token_hash', 'pendaftaran_sekolah_token_hash_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pendaftaran_sekolah');
    }
};
