<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chat_attachments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('message_id');
            $table->string('path', 200);
            $table->string('nama_asli', 200);
            $table->string('mime', 80);
            $table->unsignedInteger('ukuran');
            $table->timestamps();
            $table->unsignedBigInteger('sekolah_id')->nullable();

            $table->index('message_id', 'chat_attachments_message_id_index');
            $table->index('sekolah_id', 'chat_attachments_sekolah_id_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_attachments');
    }
};
