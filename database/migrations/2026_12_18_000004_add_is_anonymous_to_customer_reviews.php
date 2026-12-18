<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('customer_reviews') && !Schema::hasColumn('customer_reviews', 'is_anonymous')) {
            Schema::table('customer_reviews', function (Blueprint $table) {
                $table->boolean('is_anonymous')->default(false)->after('customer_phone');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('customer_reviews') && Schema::hasColumn('customer_reviews', 'is_anonymous')) {
            Schema::table('customer_reviews', function (Blueprint $table) {
                $table->dropColumn('is_anonymous');
            });
        }
    }
};
