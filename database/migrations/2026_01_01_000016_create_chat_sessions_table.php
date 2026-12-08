<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chat_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('token', 64);
            $table->string('riwayat_token', 40)->nullable();
            $table->string('nama', 100);
            $table->string('email', 150);
            $table->string('whatsapp', 25)->nullable();
            $table->string('topik', 60);
            $table->string('status', 15)->default('menunggu');
            $table->unsignedBigInteger('agent_id')->nullable();
            $table->boolean('persetujuan')->default(false);
            $table->boolean('balas_email')->default(false);
            $table->timestamp('visitor_typing_at')->nullable();
            $table->timestamp('agent_typing_at')->nullable();
            $table->timestamp('last_visitor_at')->nullable();
            $table->timestamp('taken_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamp('email_balasan_at')->nullable();
            $table->timestamp('email_admin_at')->nullable();
            $table->unsignedTinyInteger('rating')->nullable();
            $table->string('rating_komentar', 300)->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamps();
            $table->unsignedBigInteger('sekolah_id')->nullable();

            $table->index('agent_id', 'chat_sessions_agent_id_index');
            $table->unique('riwayat_token', 'chat_sessions_riwayat_token_unique');
            $table->index('sekolah_id', 'chat_sessions_sekolah_id_index');
            $table->index('status', 'chat_sessions_status_index');
            $table->unique('token', 'chat_sessions_token_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_sessions');
    }
};
