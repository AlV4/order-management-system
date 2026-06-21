<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Create the order_items table.
 *
 * This stores a SNAPSHOT of product data at the time of ordering:
 *   - product_id: plain integer reference (NOT a foreign key to catalog tables — ADR-0002)
 *   - product_name: snapshotted at order time, survives later catalog changes
 *   - unit_price: integer cents, snapshotted (historical price preserved)
 *   - quantity: units ordered
 *
 * The FK on order_id is within the Order module only — permitted (same module boundary).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();

            // Snapshot fields — no FK to catalog (ADR-0002)
            $table->unsignedBigInteger('product_id'); // plain reference, no FK constraint
            $table->string('product_name');           // captured at order time
            $table->unsignedBigInteger('unit_price'); // integer cents, captured at order time
            $table->unsignedInteger('quantity');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};
