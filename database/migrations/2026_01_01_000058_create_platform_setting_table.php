<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platform_setting', function (Blueprint $table) {
            $table->id();
            $table->string('key', 80);
            $table->text('value')->nullable();
            $table->timestamps();

            $table->unique('key', 'platform_setting_key_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_setting');
    }
};
