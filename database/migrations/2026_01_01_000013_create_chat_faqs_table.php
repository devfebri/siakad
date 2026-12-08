<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chat_faqs', function (Blueprint $table) {
            $table->id();
            $table->string('pertanyaan', 200);
            $table->string('kata_kunci', 300);
            $table->text('jawaban');
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->boolean('aktif')->default(true);
            $table->timestamps();
            $table->unsignedBigInteger('sekolah_id')->nullable();

            $table->index('sekolah_id', 'chat_faqs_sekolah_id_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_faqs');
    }
};
