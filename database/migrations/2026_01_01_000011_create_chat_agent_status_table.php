<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chat_agent_status', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('status', 10)->default('offline');
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();
            $table->unsignedBigInteger('sekolah_id')->nullable();

            $table->index('sekolah_id', 'chat_agent_status_sekolah_id_index');
            $table->unique('user_id', 'chat_agent_status_user_id_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_agent_status');
    }
};
