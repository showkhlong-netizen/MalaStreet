<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('orders') && !Schema::hasColumn('orders', 'delivery_distance_km')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->decimal('delivery_distance_km', 8, 2)->nullable()->after('delivery_fee');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('orders') && Schema::hasColumn('orders', 'delivery_distance_km')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->dropColumn('delivery_distance_km');
            });
        }
    }
};
