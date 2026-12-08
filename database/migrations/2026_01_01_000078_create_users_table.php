<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name', 255);
            $table->string('username', 50)->nullable();
            $table->string('email', 255);
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password', 255);
            $table->text('cek_password')->nullable();
            $table->string('remember_token', 100)->nullable();
            $table->timestamp('login_terakhir_at')->nullable();
            $table->timestamps();
            $table->unsignedBigInteger('sekolah_id')->nullable();
            $table->boolean('aktif')->default(true);

            $table->unique(['sekolah_id', 'email'], 'users_sekolah_id_email_unique');
            $table->index('sekolah_id', 'users_sekolah_id_index');
            $table->unique(['sekolah_id', 'username'], 'users_sekolah_id_username_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
