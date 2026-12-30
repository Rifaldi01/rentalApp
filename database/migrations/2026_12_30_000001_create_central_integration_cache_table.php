<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('central_integration_cache', function (Blueprint $table) {
            $table->id();
            $table->string('system_code', 50)->unique();
            $table->unsignedBigInteger('config_version')->default(0);
            $table->boolean('management_enabled')->default(false);
            $table->boolean('hub_active')->default(false);
            $table->string('status', 30)->default('not_enrolled');
            $table->longText('configuration')->nullable();
            $table->timestamp('pulled_at')->nullable();
            $table->timestamp('last_attempt_at')->nullable();
            $table->text('last_error')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('central_integration_cache');
    }
};
