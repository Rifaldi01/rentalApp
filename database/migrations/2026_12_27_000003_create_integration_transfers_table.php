<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('integration_transfers', function (Blueprint $table) {
            $table->id();
            $table->uuid('transfer_uuid')->unique();
            $table->string('direction', 20); // outgoing | incoming
            $table->string('requester_system', 50);
            $table->string('provider_system', 50);
            $table->string('status', 30)->default('pending');
            $table->string('reference')->nullable();
            $table->text('notes')->nullable();
            $table->json('metadata')->nullable();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('shipped_at')->nullable();
            $table->timestamp('received_at')->nullable();
            $table->timestamp('returned_at')->nullable();
            $table->timestamp('stock_moved_at')->nullable();
            $table->timestamp('stock_returned_at')->nullable();
            $table->timestamps();

            $table->index(['direction', 'status']);
            $table->index(['requester_system', 'provider_system']);
        });

        Schema::create('integration_transfer_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('integration_transfer_id')->constrained('integration_transfers')->cascadeOnDelete();
            $table->string('item_type', 20); // accessory | item
            $table->unsignedBigInteger('remote_item_id')->nullable();
            $table->foreignId('accessories_id')->nullable()->constrained('accessories')->nullOnDelete();
            $table->foreignId('item_id')->nullable()->constrained('items')->nullOnDelete();
            $table->string('integration_uuid', 36)->nullable();
            $table->string('name');
            $table->string('serial_number', 100)->nullable();
            $table->unsignedInteger('quantity')->default(1);
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['item_type', 'remote_item_id']);
            $table->index('integration_uuid');
            $table->unique(['integration_transfer_id', 'item_type', 'serial_number'], 'int_transfer_serial_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('integration_transfer_lines');
        Schema::dropIfExists('integration_transfers');
    }
};
