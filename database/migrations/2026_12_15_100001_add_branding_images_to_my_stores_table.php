<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('my_stores')) {
            Schema::table('my_stores', function (Blueprint $table) {
                if (!Schema::hasColumn('my_stores', 'watermark_logo_url')) {
                    $table->text('watermark_logo_url')->nullable()->after('logo_url');
                }
                if (!Schema::hasColumn('my_stores', 'cover_image_url')) {
                    $table->text('cover_image_url')->nullable()->after('watermark_logo_url');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('my_stores')) {
            Schema::table('my_stores', function (Blueprint $table) {
                if (Schema::hasColumn('my_stores', 'cover_image_url')) {
                    $table->dropColumn('cover_image_url');
                }
                if (Schema::hasColumn('my_stores', 'watermark_logo_url')) {
                    $table->dropColumn('watermark_logo_url');
                }
            });
        }
    }
};
