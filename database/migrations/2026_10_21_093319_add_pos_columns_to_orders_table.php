<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
   public function up(): void
{
    Schema::table('orders', function (Blueprint $table) {
        if (!Schema::hasColumn('orders', 'delivery_method')) {
            $table->string('delivery_method')->default('pickup');
        }
        if (!Schema::hasColumn('orders', 'collection_time')) {
            $table->dateTime('collection_time')->nullable();
        }
        if (!Schema::hasColumn('orders', 'tracking_barcode')) {
            $table->string('tracking_barcode')->nullable();
        }
    });
}

public function down(): void
{
    Schema::table('orders', function (Blueprint $table) {
        if (Schema::hasColumn('orders', 'delivery_method')) {
            $table->dropColumn('delivery_method');
        }
        if (Schema::hasColumn('orders', 'collection_time')) {
            $table->dropColumn('collection_time');
        }
        if (Schema::hasColumn('orders', 'tracking_barcode')) {
            $table->dropColumn('tracking_barcode');
        }
    });
}
};
