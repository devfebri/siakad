<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('peran_user', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('peran_id');
            $table->timestamps();

            $table->index('peran_id', 'peran_user_peran_id_index');
            $table->index('user_id', 'peran_user_user_id_index');
            $table->unique(['user_id', 'peran_id'], 'peran_user_user_id_peran_id_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('peran_user');
    }
};
