<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Create the orders table.
 *
 * total_amount is stored as integer cents (ADR-0002: no float drift).
 * status uses the OrderStatus enum string values.
 * No foreign key to catalog tables — the order module is self-contained (ADR-0002).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table): void {
            $table->id();
            $table->string('customer_name');
            $table->string('customer_email');
            $table->unsignedBigInteger('total_amount'); // integer cents
            $table->string('status')->default('pending');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
