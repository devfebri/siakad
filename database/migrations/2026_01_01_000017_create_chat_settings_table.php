<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chat_settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('sekolah_id')->nullable();
            $table->string('key', 60);
            $table->text('value')->nullable();
            $table->timestamps();

            $table->index('sekolah_id', 'chat_settings_sekolah_id_index');
            $table->unique(['sekolah_id', 'key'], 'chat_settings_sekolah_id_key_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_settings');
    }
};
