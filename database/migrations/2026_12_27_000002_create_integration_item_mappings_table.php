<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('integration_item_mappings', function (Blueprint $table) {
            $table->id();
            $table->uuid('integration_uuid')->unique();
            $table->string('remote_system', 50);
            $table->foreignId('item_id')->constrained('items')->cascadeOnDelete();
            $table->unsignedBigInteger('remote_item_id');
            $table->string('serial_number', 100);
            $table->timestamps();

            $table->unique(['remote_system', 'item_id'], 'int_item_local_unique');
            $table->unique(['remote_system', 'remote_item_id'], 'int_item_remote_unique');
            $table->unique(['remote_system', 'serial_number'], 'int_item_serial_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('integration_item_mappings');
    }
};
