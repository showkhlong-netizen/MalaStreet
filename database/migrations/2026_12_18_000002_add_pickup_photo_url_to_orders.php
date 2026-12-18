<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('orders') && !Schema::hasColumn('orders', 'pickup_photo_url')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->string('pickup_photo_url', 500)->nullable()->after('rider_picked_up_at');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('orders') && Schema::hasColumn('orders', 'pickup_photo_url')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->dropColumn('pickup_photo_url');
            });
        }
    }
};
