<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('callback_gateway', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('sekolah_id')->nullable();
            $table->string('driver', 20);
            $table->string('kunci', 150);
            $table->string('order_id', 64)->nullable();
            $table->string('status', 15)->nullable();
            $table->boolean('valid')->default(false);
            $table->string('hasil', 40)->nullable();
            $table->text('payload')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamps();

            $table->index(['driver', 'kunci'], 'callback_gateway_driver_kunci_index');
            $table->index('order_id', 'callback_gateway_order_id_index');
            $table->index('sekolah_id', 'callback_gateway_sekolah_id_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('callback_gateway');
    }
};
