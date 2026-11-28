<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('raw_materials') && !Schema::hasColumn('raw_materials', 'material_group')) {
            Schema::table('raw_materials', function (Blueprint $table) {
                $table->string('material_group', 50)->nullable()->after('category_slug');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('raw_materials') && Schema::hasColumn('raw_materials', 'material_group')) {
            Schema::table('raw_materials', function (Blueprint $table) {
                $table->dropColumn('material_group');
            });
        }
    }
};
