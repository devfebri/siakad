<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sekolah', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 150);
            $table->string('npsn', 20)->nullable();
            $table->string('jenjang', 20)->default('SMA');
            $table->string('subdomain', 60);
            $table->string('domain_kustom', 150)->nullable();
            $table->string('domain_token', 40)->nullable();
            $table->timestamp('domain_terverifikasi_pada')->nullable();
            $table->string('status', 15)->default('aktif');
            $table->timestamp('dinonaktifkan_pada')->nullable();
            $table->timestamp('diarsipkan_pada')->nullable();
            $table->boolean('tanpa_batas')->default(false);
            $table->timestamps();

            $table->unique('domain_kustom', 'sekolah_domain_kustom_unique');
            $table->index('status', 'sekolah_status_index');
            $table->unique('subdomain', 'sekolah_subdomain_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sekolah');
    }
};
