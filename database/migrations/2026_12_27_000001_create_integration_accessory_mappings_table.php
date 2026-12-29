<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('integration_accessory_mappings', function (Blueprint $table) {
            $table->id();
            $table->uuid('integration_uuid')->unique();
            $table->string('remote_system', 50);
            $table->foreignId('accessories_id')->constrained('accessories')->cascadeOnDelete();
            $table->unsignedBigInteger('remote_accessories_id');
            $table->timestamps();

            $table->unique(['remote_system', 'accessories_id'], 'int_acc_local_unique');
            $table->unique(['remote_system', 'remote_accessories_id'], 'int_acc_remote_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('integration_accessory_mappings');
    }
};
