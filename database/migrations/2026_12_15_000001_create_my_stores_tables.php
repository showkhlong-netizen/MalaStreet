<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('my_stores')) {
            Schema::create('my_stores', function (Blueprint $table) {
                $table->id();
                $table->string('code', 40)->unique();
                $table->string('slug', 80)->unique();
                $table->string('name', 160);
                $table->string('short_name', 60)->nullable();
                $table->string('tagline', 220)->nullable();
                $table->string('business_type', 100)->default('ร้านอาหาร / หม่าล่า POS');
                $table->string('phone', 50)->nullable();
                $table->text('address')->nullable();
                $table->string('tax_id', 60)->nullable();

                // Branding & Dedicated Login Configuration
                $table->string('theme_color', 24)->default('#D97706');
                $table->string('logo_icon', 40)->default('storefront');
                $table->text('logo_url')->nullable();
                $table->string('login_title', 160)->nullable();
                $table->string('login_subtitle', 240)->nullable();
                $table->string('login_badge', 80)->nullable();

                // Lineage & Store Admin Credentials (isolated login per store)
                $table->unsignedBigInteger('cloned_from_store_id')->nullable()->index();
                $table->boolean('is_primary')->default(false)->index();
                $table->string('status', 30)->default('ACTIVE')->index();
                $table->string('store_admin_name', 120)->nullable();
                $table->string('store_admin_email', 160)->nullable()->index();
                $table->string('store_admin_password_hash')->nullable();

                // Independent Deployment, Sync & Database Isolation
                $table->string('deployment_mode', 40)->default('integrated_isolated');
                $table->text('app_url')->nullable();
                $table->text('git_repo_url')->nullable();
                $table->string('git_branch', 80)->default('main');
                $table->string('render_service_id', 120)->nullable();
                $table->text('render_deploy_hook_url')->nullable();
                $table->string('db_connection_type', 40)->default('isolated_snapshot');
                $table->string('db_host', 160)->nullable();
                $table->string('db_name', 120)->nullable();
                $table->text('db_url_masked')->nullable();
                $table->longText('db_url_encrypted')->nullable();
                $table->string('sync_isolation_key', 64)->unique();
                $table->string('app_version', 40)->default('v1.0.0');
                $table->timestamp('last_deployed_at')->nullable();
                $table->string('last_deploy_status', 40)->nullable();
                $table->text('last_deploy_note')->nullable();

                // Clone Audit & Cached Counts
                $table->longText('clone_options_json')->nullable();
                $table->unsignedInteger('categories_count')->default(0);
                $table->unsignedInteger('products_count')->default(0);
                $table->unsignedInteger('materials_count')->default(0);
                $table->unsignedInteger('employees_count')->default(0);
                $table->unsignedInteger('orders_history_count')->default(0);
                $table->unsignedInteger('attendance_history_count')->default(0);
                $table->string('created_by_email', 160)->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('my_store_snapshots')) {
            Schema::create('my_store_snapshots', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('store_id')->index();
                $table->string('section', 60)->index();
                $table->longText('payload_json');
                $table->unsignedInteger('items_count')->default(0);
                $table->timestamps();

                $table->unique(['store_id', 'section']);
            });
        }

        if (!Schema::hasTable('my_store_employees')) {
            Schema::create('my_store_employees', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('store_id')->index();
                $table->string('source_employee_key', 100)->nullable()->index();
                $table->string('transfer_mode', 20)->default('copy'); // copy, transfer, created
                $table->string('name', 150);
                $table->string('full_name', 180)->nullable();
                $table->string('email', 160)->index();
                $table->string('phone', 50)->nullable();
                $table->string('role', 40)->default('Employee');
                $table->string('role_label', 120)->nullable();
                $table->string('branch', 120)->nullable();
                $table->string('position', 120)->nullable();
                $table->string('job_title', 120)->nullable();
                $table->string('initials', 10)->nullable();
                $table->string('color', 40)->default('bg-blue-600');
                $table->boolean('is_active')->default(true);
                $table->string('password_hash')->nullable();
                $table->longText('permissions_json')->nullable();
                $table->longText('profile_json')->nullable();
                $table->longText('schedule_json')->nullable();
                $table->longText('payroll_json')->nullable();
                $table->longText('leave_json')->nullable();
                $table->longText('wage_kpi_json')->nullable();
                $table->longText('attendance_logs_json')->nullable();
                $table->timestamps();

                $table->unique(['store_id', 'email']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('my_store_employees');
        Schema::dropIfExists('my_store_snapshots');
        Schema::dropIfExists('my_stores');
    }
};
