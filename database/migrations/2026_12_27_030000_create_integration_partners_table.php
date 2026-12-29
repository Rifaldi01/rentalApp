<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('integration_partners', function (Blueprint $table) {
            $table->id();
            $table->string('system_code', 50)->unique();
            $table->string('name', 100);
            $table->string('base_url', 500)->nullable();
            $table->text('api_key')->nullable();
            $table->string('api_key_hash', 64)->nullable()->index();
            $table->json('permissions')->nullable();
            $table->boolean('is_active')->default(false);
            $table->timestamp('last_connected_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('integration_partners');
    }
};