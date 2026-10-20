<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
       

        // 2. Stock Items (Master list of supplies like detergent, hangers, etc.)
        if (!Schema::hasTable('stock_items')) {
            Schema::create('stock_items', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('unit')->nullable(); // e.g., 'liters', 'kg', 'pieces'
                $table->timestamps();
            });
        }

        // 3. Stocks (Current inventory levels per branch)
        if (!Schema::hasTable('stocks')) {
            Schema::create('stocks', function (Blueprint $table) {
                $table->id();
                $table->foreignId('stock_item_id')->constrained('stock_items')->cascadeOnDelete();
                $table->decimal('quantity', 10, 2)->default(0);
                $table->foreignId('branch_id')->nullable()->constrained()->cascadeOnDelete();
                $table->timestamps();
            });
        }

        // 4. Purchases (Restocking records)
        if (!Schema::hasTable('purchases')) {
            Schema::create('purchases', function (Blueprint $table) {
                $table->id();
                $table->foreignId('stock_item_id')->constrained('stock_items')->cascadeOnDelete();
                $table->decimal('quantity', 10, 2);
                $table->decimal('cost', 10, 2)->nullable();
                $table->date('purchase_date');
                $table->string('supplier')->nullable();
                $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
                $table->timestamps();
            });
        }

        // 5. Stock Usages (Daily consumption of supplies)
        if (!Schema::hasTable('stock_usages')) {
            Schema::create('stock_usages', function (Blueprint $table) {
                $table->id();
                $table->foreignId('stock_item_id')->constrained('stock_items')->cascadeOnDelete();
                $table->decimal('quantity', 10, 2);
                $table->date('usage_date');
                $table->text('notes')->nullable();
                $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        // Drop in reverse order to respect foreign key constraints
        Schema::dropIfExists('stock_usages');
        Schema::dropIfExists('purchases');
        Schema::dropIfExists('stocks');
        Schema::dropIfExists('stock_items');
        Schema::dropIfExists('expenses');
    }
};