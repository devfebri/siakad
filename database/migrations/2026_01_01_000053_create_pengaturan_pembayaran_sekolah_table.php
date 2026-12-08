<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengaturan_pembayaran_sekolah', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('sekolah_id');
            $table->string('driver', 20)->default('nonaktif');
            $table->boolean('sandbox')->default(true);
            $table->text('midtrans_server_key')->nullable();
            $table->text('xendit_secret_key')->nullable();
            $table->text('xendit_callback_token')->nullable();
            $table->string('biaya_admin_ditanggung', 10)->default('sekolah');
            $table->unsignedInteger('biaya_admin_tetap')->default(0);
            $table->decimal('biaya_admin_persen', 5, 2)->default(0.00);
            $table->string('webhook_token', 64);
            $table->timestamps();

            $table->unique('sekolah_id', 'pengaturan_pembayaran_sekolah_sekolah_id_unique');
            $table->unique('webhook_token', 'pengaturan_pembayaran_sekolah_webhook_token_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengaturan_pembayaran_sekolah');
    }
};
