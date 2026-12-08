<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('oauth_clients', function (Blueprint $table) {
            $table->char('id', 36);
            $table->string('owner_type', 255)->nullable();
            $table->unsignedBigInteger('owner_id')->nullable();
            $table->string('name', 255);
            $table->string('secret', 255)->nullable();
            $table->string('provider', 255)->nullable();
            $table->text('redirect_uris');
            $table->text('grant_types');
            $table->boolean('revoked');
            $table->timestamps();
            $table->primary(['id']);

            $table->index(['owner_type', 'owner_id'], 'oauth_clients_owner_type_owner_id_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('oauth_clients');
    }
};
