<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chat_messages', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('session_id');
            $table->string('sender', 10);
            $table->unsignedBigInteger('user_id')->nullable();
            $table->text('body');
            $table->text('meta')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            $table->unsignedBigInteger('sekolah_id')->nullable();

            $table->index('sekolah_id', 'chat_messages_sekolah_id_index');
            $table->index(['session_id', 'id'], 'chat_messages_session_id_id_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_messages');
    }
};
