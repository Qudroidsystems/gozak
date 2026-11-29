<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * History of bulk price changes (Products › Bulk price update), with the old
 * prices of every product/option so a change can be undone.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('price_adjustments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->json('settings');                 // scope, field, method, value, rounding …
            $table->string('description', 500);       // "Selling price +10% · Category: Phones"
            $table->unsignedInteger('products_changed')->default(0);
            $table->unsignedInteger('variations_changed')->default(0);
            $table->longText('changes');              // JSON: [{t, id, before, after}, …]
            $table->timestamp('undone_at')->nullable();
            $table->foreignId('undone_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('price_adjustments');
    }
};
