<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('site_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 100);
            $table->longText('value')->nullable();
            $table->timestamps();
            $table->unsignedBigInteger('sekolah_id')->nullable();

            $table->index('sekolah_id', 'site_settings_sekolah_id_index');
            $table->unique(['sekolah_id', 'key'], 'site_settings_sekolah_id_key_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_settings');
    }
};
