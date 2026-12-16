<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('reward_redemptions') && !Schema::hasColumn('reward_redemptions', 'discount_amount')) {
            Schema::table('reward_redemptions', function (Blueprint $table) {
                $table->decimal('discount_amount', 10, 2)->nullable()->after('points_spent');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('reward_redemptions') && Schema::hasColumn('reward_redemptions', 'discount_amount')) {
            Schema::table('reward_redemptions', function (Blueprint $table) {
                $table->dropColumn('discount_amount');
            });
        }
    }
};
