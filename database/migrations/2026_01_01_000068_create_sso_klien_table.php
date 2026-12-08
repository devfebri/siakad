<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sso_klien', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('sekolah_id');
            $table->string('nama', 100)->default('E-Learning');
            $table->char('client_id', 36);
            $table->text('redirect_url')->nullable();
            $table->text('elearning_url')->nullable();
            $table->text('webhook_url')->nullable();
            $table->text('webhook_secret')->nullable();
            $table->boolean('aktif')->default(false);
            $table->boolean('sso_aktif')->default(false);
            $table->timestamp('terakhir_dipakai')->nullable();
            $table->timestamps();

            $table->unique('client_id', 'sso_klien_client_id_unique');
            $table->unique('sekolah_id', 'sso_klien_sekolah_id_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sso_klien');
    }
};
