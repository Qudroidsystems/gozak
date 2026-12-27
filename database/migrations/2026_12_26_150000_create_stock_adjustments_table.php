<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * History of bulk stock updates (Products › Bulk stock update), with what was
 * added to or taken from every product/option so an update can be undone.
 * The stock itself stays in the `stocks` ledger.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_adjustments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('stock_location_id')->nullable()->constrained()->nullOnDelete();
            $table->json('settings');                 // scope, method, quantity, location, reason …
            $table->string('description', 500);       // "+50 each · All products · Main Warehouse"
            $table->unsignedInteger('products_changed')->default(0);
            $table->unsignedInteger('variations_changed')->default(0);
            $table->bigInteger('units')->default(0);  // net units added (negative = taken out)
            $table->longText('changes');              // JSON: [{p: product, v: option|null, q: signed quantity}, …]
            $table->timestamp('undone_at')->nullable();
            $table->foreignId('undone_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_adjustments');
    }
};
