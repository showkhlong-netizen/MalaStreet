<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\CustomerReward;
use App\Models\CustomerReview;
use App\Models\Expense;
use App\Models\MyStore;
use App\Models\MyStoreEmployee;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\RawMaterial;
use App\Models\Receipt;
use App\Models\RewardRedemption;
use App\Models\Setting;
use App\Models\SocialConversation;
use App\Models\StaffProfile;
use App\Models\User;
use App\Services\TenantDatabaseManager;
use App\Support\LoginLandingResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MyStoreProvisioningTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        TenantDatabaseManager::flushRuntimeState();
        $testDir = storage_path('framework/testing/mystore_tenants');
        if (is_dir($testDir)) {
            foreach (glob($testDir . '/*') ?: [] as $file) {
                if (is_file($file)) {
                    @unlink($file);
                }
            }
        }
        parent::tearDown();
    }

    private function seedCoreUsers(): array
    {
        $root = User::create([
            'name' => 'Munib Salaemae',
            'email' => 'salaemaemunib@gmail.com',
            'password' => Hash::make('RootSecret99!'),
        ]);

        $normalAdmin = User::create([
            'name' => 'Branch Manager Admin',
            'email' => 'admin@malastreet.com',
            'password' => Hash::make('AdminPass123!'),
        ]);

        $partner = User::create([
            'name' => 'Partner Executive',
            'email' => 'partner@malastreet.com',
            'password' => Hash::make('PartnerPass123!'),
        ]);

        $somchai = User::create([
            'name' => 'Somchai Copy',
            'email' => 'somchai@malastreet.com',
            'password' => Hash::make('StaffPass123!'),
        ]);

        $suda = User::create([
            'name' => 'Suda Transfer',
            'email' => 'suda@malastreet.com',
            'password' => Hash::make('StaffPass123!'),
        ]);

        StaffProfile::create(['user_id' => $somchai->id, 'staff_code' => 'EMP-001', 'position' => 'แคชเชียร์', 'is_active' => true]);
        StaffProfile::create(['user_id' => $suda->id, 'staff_code' => 'EMP-002', 'position' => 'หัวหน้าครัว', 'is_active' => true]);

        Setting::set('access_users_list', json_encode([
            [
                'id' => 'usr_root',
                'name' => 'Munib Salaemae',
                'full_name' => 'Munib Salaemae',
                'email' => 'salaemaemunib@gmail.com',
                'role' => 'Admin',
                'role_label' => 'ผู้ดูแลระบบ (Admin)',
                'branch' => 'ทุกสาขา',
            ],
            [
                'id' => 'usr_admin',
                'name' => 'Branch Manager Admin',
                'full_name' => 'Branch Manager Admin',
                'email' => 'admin@malastreet.com',
                'role' => 'Admin',
                'role_label' => 'ผู้ดูแลระบบ (Admin)',
                'branch' => 'ทุกสาขา',
            ],
            [
                'id' => 'usr_partner',
                'name' => 'Partner Executive',
                'full_name' => 'Partner Executive',
                'email' => 'partner@malastreet.com',
                'role' => 'Admin',
                'role_label' => 'ผู้ดูแลระบบ (Admin)',
                'branch' => 'ทุกสาขา',
            ],
            [
                'id' => 'emp_copy',
                'name' => 'Somchai Copy',
                'full_name' => 'Somchai Copy',
                'email' => 'somchai@malastreet.com',
                'role' => 'Employee',
                'role_label' => 'แคชเชียร์หน้าร้าน',
                'branch' => 'สาขาหลัก',
                'position' => 'แคชเชียร์',
            ],
            [
                'id' => 'emp_transfer',
                'name' => 'Suda Transfer',
                'full_name' => 'Suda Transfer',
                'email' => 'suda@malastreet.com',
                'role' => 'Employee',
                'role_label' => 'หัวหน้าครัว',
                'branch' => 'สาขาหลัก',
                'position' => 'หัวหน้าครัว',
            ],
        ], JSON_UNESCAPED_UNICODE), 'access');

        Setting::set('employee_data_emp_copy', json_encode([
            'payroll' => ['base_salary' => 18000, 'ot_rate' => 75, 'allowance' => 1500, 'deduction' => 0],
            'schedule' => ['days' => ['จันทร์', 'อังคาร', 'พุธ', 'พฤหัส', 'ศุกร์'], 'start_time' => '08:00', 'end_time' => '17:00'],
            'wage_kpi' => ['wage_type' => 'monthly', 'daily_wage' => 600, 'regular_ot_rate' => 75],
        ], JSON_UNESCAPED_UNICODE), 'employee');

        Setting::set('employee_data_emp_transfer', json_encode([
            'payroll' => ['base_salary' => 22000, 'ot_rate' => 90, 'allowance' => 2000, 'deduction' => 0],
            'schedule' => ['days' => ['พุธ', 'พฤหัส', 'ศุกร์', 'เสาร์', 'อาทิตย์'], 'start_time' => '10:00', 'end_time' => '20:00'],
            'wage_kpi' => ['wage_type' => 'monthly', 'daily_wage' => 750, 'regular_ot_rate' => 90],
        ], JSON_UNESCAPED_UNICODE), 'employee');

        Setting::set('attendance_today_emp_copy_20261210', json_encode(['status' => 'checked_in', 'check_in_time' => '08:02']), 'attendance');
        Setting::set('attendance_today_emp_copy_20261211', json_encode(['status' => 'checked_in', 'check_in_time' => '08:00']), 'attendance');
        Setting::set('attendance_today_emp_transfer_20261211', json_encode(['status' => 'checked_in', 'check_in_time' => '09:58']), 'attendance');

        return compact('root', 'normalAdmin', 'partner', 'somchai', 'suda');
    }

    public function test_only_super_admin_sees_gold_mystore_button_after_profile_and_accesses_routes(): void
    {
        $users = $this->seedCoreUsers();

        // 1. Root Super Admin sees gold MyStore button placed AFTER #user-nav-dropdown-wrapper
        $resRoot = $this->actingAs($users['root'])->get('/admin/access');
        $resRoot->assertOk();
        $html = $resRoot->getContent();
        $resRoot->assertSee('id="nav-tab-mystore"', false);
        $resRoot->assertSee('#FFD700', false);
        $resRoot->assertSee('MyStore', false);

        $posProfile = strpos($html, 'id="user-nav-dropdown-wrapper"');
        $posMyStore = strpos($html, 'id="nav-tab-mystore"');
        $this->assertNotFalse($posProfile);
        $this->assertNotFalse($posMyStore);
        $this->assertGreaterThan($posProfile, $posMyStore, 'MyStore button must appear to the right after the profile pill');

        // Root Super Admin enters /mystore cleanly
        $this->actingAs($users['root'])
            ->get('/mystore')
            ->assertOk()
            ->assertSee('สร้างระบบ POS ร้านใหม่')
            ->assertSee('btn-open-superadmin-modal');

        // 2. Normal Admin (admin@malastreet.com) must NEVER see MyStore or access routes
        $resAdmin = $this->actingAs($users['normalAdmin'])->get('/pos');
        $resAdmin->assertOk();
        $resAdmin->assertDontSee('id="nav-tab-mystore"', false);

        $this->actingAs($users['normalAdmin'])->get('/mystore')->assertForbidden();
        $this->actingAs($users['normalAdmin'])->postJson('/mystore/stores', ['name' => 'Hack'])->assertForbidden();
        $this->actingAs($users['normalAdmin'])->postJson('/mystore/super-admins', ['emails' => ['admin@malastreet.com']])->assertForbidden();

        // 3. Employee must NEVER see MyStore or access routes
        $this->actingAs($users['somchai'])->get('/mystore')->assertForbidden();
    }

    public function test_only_root_super_admin_can_grant_or_revoke_super_admin_and_switch_user_is_guarded(): void
    {
        $users = $this->seedCoreUsers();

        // Non-root cannot switchUser into Root Super Admin
        $this->actingAs($users['normalAdmin'])
            ->post('/switch-user/usr_root')
            ->assertForbidden();

        // Root appoints partner@malastreet.com as secondary Super Admin
        $this->actingAs($users['root'])
            ->postJson('/mystore/super-admins', [
                'emails' => ['partner@malastreet.com'],
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('appointed_emails.0', 'partner@malastreet.com');

        // Partner can now see MyStore button & open /mystore, but CANNOT open or submit /mystore/super-admins
        $partnerNav = $this->actingAs($users['partner'])->get('/pos');
        $partnerNav->assertOk()->assertSee('id="nav-tab-mystore"', false);

        $this->actingAs($users['partner'])
            ->get('/mystore')
            ->assertOk()
            ->assertDontSee('btn-open-superadmin-modal');

        $this->actingAs($users['partner'])
            ->postJson('/mystore/super-admins', ['emails' => ['admin@malastreet.com']])
            ->assertForbidden();

        // Normal Admin cannot switchUser into appointed Super Admin either
        $this->actingAs($users['normalAdmin'])
            ->post('/switch-user/usr_partner')
            ->assertForbidden();

        // Root revokes partner -> partner loses access immediately
        $this->actingAs($users['root'])
            ->postJson('/mystore/super-admins', ['emails' => []])
            ->assertOk();

        $this->actingAs($users['partner'])->get('/mystore')->assertForbidden();
    }

    public function test_cloning_store_isolates_credentials_handles_history_toggles_and_copy_vs_transfer(): void
    {
        $users = $this->seedCoreUsers();

        // Seed Primary Store data
        $cat = Category::create(['name' => 'หม่าล่าเสียบไม้', 'slug' => 'mala-skewers', 'sort_order' => 1]);
        Product::create(['category_id' => $cat->id, 'name' => 'ไส้เป็ดหม่าล่า', 'price_per_stick' => 25, 'stock_sticks' => 50, 'is_available' => true, 'sort_order' => 1]);
        RawMaterial::create(['name' => 'พริกหม่าล่า', 'purchase_unit' => 'กิโลกรัม', 'current_stock_sticks' => 150, 'latest_cost_price' => 320, 'cost_per_stick' => 2.13]);
        Order::create([
            'order_no' => 'ORD-OLD-001',
            'queue_number' => 'A01',
            'order_type' => 'pos',
            'subtotal' => 150,
            'total_amount' => 150,
            'status' => 'completed',
        ]);
        Setting::set('meta_page_access_token', 'TOP_SECRET_META_TOKEN_DO_NOT_LEAK', 'omnichannel');
        Setting::set('store_tax_note', 'ใบกำกับภาษีร้านต้นแบบ', 'store');

        // Trigger Primary Store initialization
        $this->actingAs($users['root'])->get('/mystore')->assertOk();
        $primary = MyStore::where('is_primary', true)->firstOrFail();

        // Clone Primary -> Store 2 (Yala) WITH menu + materials + settings + salary + schedule,
        // WITHOUT old orders, WITHOUT attendance history, WITHOUT sync credentials!
        // Select somchai=copy, suda=transfer, plus attempt transfer on root (must fall back to copy!).
        $createRes = $this->actingAs($users['root'])->postJson('/mystore/stores', [
            'source_store_id' => $primary->id,
            'name' => 'หม่าล่าสตรีท ยะลา',
            'short_name' => 'Mala Yala',
            'slug' => 'mala-yala',
            'business_type' => 'หม่าล่า POS สาขาแยก',
            'phone' => '081-222-3333',
            'address' => 'ถ.สิโรรส อ.เมือง จ.ยะลา',
            'theme_color' => '#2563EB',
            'logo_icon' => 'flame',
            'login_title' => 'เข้าสู่ระบบ - หม่าล่าสตรีท ยะลา',
            'login_badge' => 'YALA BRANCH',
            'store_admin_name' => 'Yala Boss',
            'store_admin_email' => 'boss@malayala.com',
            'store_admin_password' => 'YalaSecret99!',
            'deployment_mode' => 'dedicated_cloud',
            'git_repo_url' => 'https://github.com/example/mala-yala.git',
            'git_branch' => 'yala-prod',
            'render_service_id' => 'mala-yala-pos',
            'render_deploy_hook_url' => 'https://api.render.com/deploy/srv-yalatest?key=abc',
            'db_connection_type' => 'dedicated_postgres',
            'db_host' => 'ep-yala.neon.tech',
            'db_name' => 'yala_pos',
            'db_url' => 'postgresql://yalauser:RawDbPass777@ep-yala.neon.tech/yala_pos?sslmode=require',
            'include_catalog_menu' => true,
            'include_raw_materials' => true,
            'include_store_settings' => true,
            'include_employees' => true,
            'emp_include_profile_permissions' => true,
            'emp_include_salary_payroll' => true,
            'emp_include_schedule_times' => true,
            'emp_include_attendance_history' => false,
            'include_history_orders' => false,
            'include_history_finance_inventory' => false,
            'include_history_omnichannel_chat' => false,
            'include_sync_credentials' => false,
            'selected_employees' => [
                ['key' => 'usr_root', 'mode' => 'transfer'],
                ['key' => 'emp_copy', 'mode' => 'copy'],
                ['key' => 'emp_transfer', 'mode' => 'transfer'],
            ],
        ]);

        $createRes->assertCreated()->assertJsonPath('success', true);
        $yala = MyStore::where('slug', 'mala-yala')->firstOrFail();

        // Isolation assertions: unique sync key, masked DB URL, secret never exposed
        $this->assertNotEquals($primary->sync_isolation_key, $yala->sync_isolation_key);
        $this->assertSame('postgresql://yalauser:****@ep-yala.neon.tech/yala_pos?sslmode=require', $yala->db_url_masked);
        $showRes = $this->actingAs($users['root'])->getJson("/mystore/stores/{$yala->id}");
        $showRes->assertOk();
        $this->assertStringNotContainsString('RawDbPass777', $showRes->getContent());
        $this->assertStringNotContainsString('YalaSecret99!', $showRes->getContent());

        // Catalog & Raw Materials copied; Orders & Sync Credentials excluded
        $catSnap = $yala->getSectionPayload('catalog', []);
        $this->assertCount(1, $catSnap['categories'] ?? []);
        $this->assertCount(1, $catSnap['products'] ?? []);
        $this->assertSame('ไส้เป็ดหม่าล่า', $catSnap['products'][0]['name']);
        $this->assertCount(1, $catSnap['raw_materials'] ?? []);

        $syncSnap = $yala->getSectionPayload('sync_settings', []);
        $this->assertArrayNotHasKey('meta_page_access_token', $syncSnap);
        $this->assertSame(0, $yala->orders_history_count);
        $this->assertSame(0, $yala->attendance_history_count);

        // Employee Copy vs Transfer assertions
        $yalaSomchai = MyStoreEmployee::where('store_id', $yala->id)->where('email', 'somchai@malastreet.com')->firstOrFail();
        $yalaSuda = MyStoreEmployee::where('store_id', $yala->id)->where('email', 'suda@malastreet.com')->firstOrFail();
        $yalaRoot = MyStoreEmployee::where('store_id', $yala->id)->where('email', 'salaemaemunib@gmail.com')->firstOrFail();

        $this->assertSame('copy', $yalaSomchai->transfer_mode);
        $this->assertSame('transfer', $yalaSuda->transfer_mode);
        $this->assertSame('copy', $yalaRoot->transfer_mode, 'Root Super Admin must never be transferred out of Primary');
        $this->assertSame(22000, $yalaSuda->decodeJsonColumn('payroll_json')['base_salary'] ?? null);
        $this->assertSame('10:00', $yalaSuda->decodeJsonColumn('schedule_json')['start_time'] ?? null);
        $this->assertCount(0, $yalaSomchai->decodeJsonColumn('attendance_logs_json', []));

        // Verify Primary store had Suda removed & deactivated, while Somchai & Root stayed active
        $primaryList = collect(LoginLandingResolver::getSavedUsersList(true))->pluck('email')->all();
        $this->assertNotContains('suda@malastreet.com', $primaryList);
        $this->assertContains('somchai@malastreet.com', $primaryList);
        $this->assertContains('salaemaemunib@gmail.com', $primaryList);
        $this->assertFalse((bool) StaffProfile::where('user_id', $users['suda']->id)->first()->is_active);
        $this->assertTrue((bool) StaffProfile::where('user_id', $users['somchai']->id)->first()->is_active);

        // Clone Primary -> Store 3 WITH history orders & WITH attendance history checked ON
        $pattaniRes = $this->actingAs($users['root'])->postJson('/mystore/stores', [
            'source_store_id' => $primary->id,
            'name' => 'หม่าล่าสตรีท ปัตตานี',
            'slug' => 'mala-pattani',
            'store_admin_email' => 'boss@malapattani.com',
            'store_admin_password' => 'PattaniSecret99!',
            'include_catalog_menu' => true,
            'include_raw_materials' => false,
            'include_employees' => true,
            'emp_include_attendance_history' => true,
            'include_history_orders' => true,
            'selected_employees' => [
                ['key' => 'emp_copy', 'mode' => 'copy'],
            ],
        ]);
        $pattaniRes->assertCreated();
        $pattani = MyStore::where('slug', 'mala-pattani')->firstOrFail();
        $this->assertSame(1, $pattani->orders_history_count);
        $this->assertSame(2, $pattani->attendance_history_count);

        // Chain-Clone Store 2 (Yala) -> Store 4 (Hat Yai) directly from non-primary cloned store!
        $hatyaiRes = $this->actingAs($users['root'])->postJson('/mystore/stores', [
            'source_store_id' => $yala->id,
            'name' => 'หม่าล่าสตรีท หาดใหญ่',
            'slug' => 'mala-hatyai',
            'store_admin_email' => 'boss@malahatyai.com',
            'store_admin_password' => 'HatyaiSecret99!',
            'include_catalog_menu' => true,
            'include_raw_materials' => true,
            'include_employees' => true,
            'selected_employees' => [
                ['key' => 'mse_' . $yalaSomchai->id, 'mode' => 'copy'],
            ],
        ]);
        $hatyaiRes->assertCreated();
        $hatyai = MyStore::where('slug', 'mala-hatyai')->firstOrFail();
        $this->assertSame($yala->id, $hatyai->cloned_from_store_id);
        $this->assertSame(1, $hatyai->products_count);
        $this->assertTrue(MyStoreEmployee::where('store_id', $hatyai->id)->where('email', 'somchai@malastreet.com')->exists());
    }

    public function test_isolated_store_edit_independent_deploy_hook_and_store_login_isolation(): void
    {
        $users = $this->seedCoreUsers();
        $cat = Category::create(['name' => 'เสียบไม้', 'slug' => 'skewers', 'sort_order' => 1]);
        Product::create(['category_id' => $cat->id, 'name' => 'เนื้อหม่าล่า', 'price_per_stick' => 30, 'stock_sticks' => 40, 'is_available' => true, 'sort_order' => 1]);

        $this->actingAs($users['root'])->get('/mystore')->assertOk();
        $primary = MyStore::where('is_primary', true)->firstOrFail();

        $this->actingAs($users['root'])->postJson('/mystore/stores', [
            'source_store_id' => $primary->id,
            'name' => 'ร้านแยกสาขาทดสอบ',
            'slug' => 'isolated-test-shop',
            'store_admin_email' => 'owner@isolatedshop.com',
            'store_admin_password' => 'OwnerPass123!',
            'render_deploy_hook_url' => 'https://api.render.com/deploy/srv-isolated?key=ok1',
            'include_employees' => true,
            'selected_employees' => [
                ['key' => 'emp_copy', 'mode' => 'copy'],
            ],
        ])->assertCreated();

        $store = MyStore::where('slug', 'isolated-test-shop')->firstOrFail();
        $oldSyncKey = $store->sync_isolation_key;

        // Post-creation edit + Regenerate sync key
        $this->actingAs($users['root'])->putJson("/mystore/stores/{$store->id}", [
            'name' => 'ร้านแยกสาขาทดสอบ V2',
            'app_version' => 'v2.1.0',
            'regenerate_sync_key' => true,
        ])->assertOk();

        $store->refresh();
        $this->assertSame('ร้านแยกสาขาทดสอบ V2', $store->name);
        $this->assertSame('v2.1.0', $store->app_version);
        $this->assertNotEquals($oldSyncKey, $store->sync_isolation_key);

        // Trigger independent deploy hook with Http::fake()
        Http::fake([
            'https://api.render.com/deploy/*' => Http::response(['deploy' => ['id' => 'dep-123']], 200),
        ]);

        $this->actingAs($users['root'])
            ->postJson("/mystore/stores/{$store->id}/deploy")
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('mode', 'render_hook');

        Http::assertSent(fn ($req) => $req->url() === 'https://api.render.com/deploy/srv-isolated?key=ok1');

        // Export Blueprint contains store's own sync key
        $this->actingAs($users['root'])
            ->getJson("/mystore/stores/{$store->id}/blueprint")
            ->assertOk()
            ->assertSee($store->sync_isolation_key, false);

        // Logout global session to test isolated /s/{slug}/login
        $this->post('/logout');

        // Unassociated primary employee (suda, NOT in isolated-test-shop) MUST be rejected!
        $this->postJson("/s/{$store->slug}/login", [
            'email' => 'suda@malastreet.com',
            'password' => 'StaffPass123!',
        ])->assertStatus(422);

        $this->get("/s/{$store->slug}/workspace")->assertRedirect("/s/{$store->slug}/login");

        // Store Admin authenticates cleanly into isolated workspace
        $this->post("/s/{$store->slug}/login", [
            'email' => 'owner@isolatedshop.com',
            'password' => 'OwnerPass123!',
        ])->assertRedirect("/s/{$store->slug}/workspace");

        $this->get("/s/{$store->slug}/workspace")
            ->assertOk()
            ->assertSee('ร้านแยกสาขาทดสอบ V2')
            ->assertSee('เนื้อหม่าล่า')
            ->assertSee('Somchai Copy')
            ->assertSee($store->sync_isolation_key);

        // Logout Store Admin and test copied employee Somchai Copy authenticating into store workspace
        $this->post("/s/{$store->slug}/logout")
            ->assertRedirect("/s/{$store->slug}/login");
        $this->get("/s/{$store->slug}/workspace")->assertRedirect("/s/{$store->slug}/login");

        $this->post("/s/{$store->slug}/login", [
            'email' => 'somchai@malastreet.com',
            'password' => 'StaffPass123!',
        ])->assertRedirect("/s/{$store->slug}/workspace");

        $this->get("/s/{$store->slug}/workspace")
            ->assertOk()
            ->assertSee('Somchai Copy');

        // Suspend Store -> copied employee login must be denied
        $this->post("/s/{$store->slug}/logout");
        $this->actingAs($users['root'])
            ->postJson("/mystore/stores/{$store->id}/status", ['status' => 'SUSPENDED'])
            ->assertOk()
            ->assertJsonPath('status', 'SUSPENDED');

        $this->post('/logout');
        $this->postJson("/s/{$store->slug}/login", [
            'email' => 'somchai@malastreet.com',
            'password' => 'StaffPass123!',
        ])->assertStatus(422);
    }

    public function test_optional_store_logo_watermark_and_cover_image_persist_and_render_across_views(): void
    {
        $users = $this->seedCoreUsers();
        $this->actingAs($users['root'])->get('/mystore')->assertOk();
        $primary = MyStore::where('is_primary', true)->firstOrFail();

        $samplePngDataUri = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8/5+hHgAHggJ/PchI7wAAAABJRU5ErkJggg==';

        $res = $this->actingAs($users['root'])->postJson('/mystore/stores', [
            'source_store_id' => $primary->id,
            'name' => 'แบรนด์สโตร์ ปัตตานี',
            'slug' => 'brand-store-pn',
            'store_admin_email' => 'owner@brandpn.com',
            'store_admin_password' => 'BrandPass99!',
            'logo_base64' => $samplePngDataUri,
            'watermark_logo_base64' => $samplePngDataUri,
            'cover_image_base64' => $samplePngDataUri,
        ]);

        $res->assertCreated()->assertJsonPath('success', true);
        $store = MyStore::where('slug', 'brand-store-pn')->firstOrFail();

        $this->assertNotNull($store->logo_url);
        $this->assertNotNull($store->watermark_logo_url);
        $this->assertNotNull($store->cover_image_url);
        $this->assertStringStartsWith('/media/mystore/', $store->logo_url);
        $this->assertStringStartsWith('/media/mystore/', $store->watermark_logo_url);
        $this->assertStringStartsWith('/media/mystore/', $store->cover_image_url);

        // Media endpoint serves stored assets cleanly
        $this->get($store->logo_url)->assertOk();
        $this->get($store->watermark_logo_url)->assertOk();
        $this->get($store->cover_image_url)->assertOk();

        // Store card on /mystore renders cover (1:2.5 aspect-[5/2]), solid logo, and watermark
        $this->actingAs($users['root'])
            ->get('/mystore')
            ->assertOk()
            ->assertSee($store->cover_image_url, false)
            ->assertSee($store->logo_url, false)
            ->assertSee($store->watermark_logo_url, false)
            ->assertSee('aspect-[5/2]', false);

        // Store Login & Isolated Store Workspace render uploaded branding assets
        $this->get("/s/{$store->slug}/login")
            ->assertOk()
            ->assertSee($store->cover_image_url, false)
            ->assertSee($store->logo_url, false)
            ->assertSee($store->watermark_logo_url, false);

        $this->actingAs($users['root'])
            ->get("/s/{$store->slug}/workspace")
            ->assertOk()
            ->assertSee($store->cover_image_url, false)
            ->assertSee($store->logo_url, false)
            ->assertSee($store->watermark_logo_url, false);

        // Clearing watermark via edit removes it while keeping solid logo and cover
        $this->actingAs($users['root'])
            ->putJson("/mystore/stores/{$store->id}", [
                'clear_watermark_logo' => true,
            ])
            ->assertOk();

        $store->refresh();
        $this->assertNull($store->watermark_logo_url);
        $this->assertNotNull($store->logo_url);
        $this->assertNotNull($store->cover_image_url);

        // Now upload branding onto Primary Store and confirm live POS navbar, receipts (POS & POS2), and Online QR menu!
        $this->actingAs($users['root'])
            ->putJson("/mystore/stores/{$primary->id}", [
                'logo_base64' => $samplePngDataUri,
                'watermark_logo_base64' => $samplePngDataUri,
                'cover_image_base64' => $samplePngDataUri,
            ])
            ->assertOk();

        $primary->refresh();

        // 1 & 2. POS / POS2 navbar top-left logo + 80mm Thermal Receipt header logo & center watermark
        $this->actingAs($users['root'])
            ->get('/pos')
            ->assertOk()
            ->assertSee('id="app-navbar-store-logo"', false)
            ->assertSee($primary->logo_url, false)
            ->assertSee($primary->watermark_logo_url, false);

        $this->actingAs($users['root'])
            ->get('/pos/2')
            ->assertOk()
            ->assertSee('id="app-navbar-store-logo"', false)
            ->assertSee($primary->logo_url, false)
            ->assertSee($primary->watermark_logo_url, false);

        // 3. Customer Online QR Menu (/order -> online.index) displays 1:2.5 cover banner, profile logo, and subtle watermark
        $this->get(route('online.index'))
            ->assertOk()
            ->assertSee('aspect-[5/2]', false)
            ->assertSee($primary->cover_image_url, false)
            ->assertSee($primary->logo_url, false)
            ->assertSee($primary->watermark_logo_url, false);
    }

    public function test_deleting_cloned_store_requires_confirmation_and_super_admin_password(): void
    {
        $users = $this->seedCoreUsers();
        $this->actingAs($users['root'])->get('/mystore')->assertOk();
        $primary = MyStore::where('is_primary', true)->firstOrFail();

        $samplePngDataUri = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8/5+hHgAHggJ/PchI7wAAAABJRU5ErkJggg==';

        $this->actingAs($users['root'])->postJson('/mystore/stores', [
            'source_store_id' => $primary->id,
            'name' => 'สาขาลบได้ 1',
            'slug' => 'deletable-branch',
            'store_admin_email' => 'owner@deletable.com',
            'store_admin_password' => 'Pass1234!',
            'logo_base64' => $samplePngDataUri,
        ])->assertCreated();

        $store = MyStore::where('slug', 'deletable-branch')->firstOrFail();

        // Child store cloned from deletable-branch verifies orphan cleanup keeps child alive
        $this->actingAs($users['root'])->postJson('/mystore/stores', [
            'source_store_id' => $store->id,
            'name' => 'สาขาลูก 2',
            'slug' => 'child-branch',
            'store_admin_email' => 'owner@child.com',
            'store_admin_password' => 'Pass1234!',
        ])->assertCreated();
        $child = MyStore::where('slug', 'child-branch')->firstOrFail();

        // UI renders delete button ONLY on non-primary stores, never Primary
        $this->actingAs($users['root'])
            ->get('/mystore')
            ->assertOk()
            ->assertSee("id=\"btn-delete-store-{$store->id}\"", false)
            ->assertDontSee("id=\"btn-delete-store-{$primary->id}\"", false)
            ->assertSee('id="mystore-delete-modal"', false);

        // Normal Admin cannot delete
        $this->actingAs($users['normalAdmin'])
            ->deleteJson("/mystore/stores/{$store->id}", [
                'confirm_delete' => true,
                'super_admin_password' => 'AdminPass123!',
            ])
            ->assertForbidden();

        // Primary Store cannot be deleted even by Root with valid password
        $this->actingAs($users['root'])
            ->deleteJson("/mystore/stores/{$primary->id}", [
                'confirm_delete' => true,
                'super_admin_password' => 'RootSecret99!',
            ])
            ->assertStatus(422);

        // Missing step-1 confirmation is rejected
        $this->actingAs($users['root'])
            ->deleteJson("/mystore/stores/{$store->id}", [
                'super_admin_password' => 'RootSecret99!',
            ])
            ->assertStatus(422);

        // Wrong Super Admin password is rejected and store remains intact
        $this->actingAs($users['root'])
            ->deleteJson("/mystore/stores/{$store->id}", [
                'confirm_delete' => true,
                'super_admin_password' => 'WrongPassword!',
            ])
            ->assertStatus(422);
        $this->assertDatabaseHas('my_stores', ['id' => $store->id]);

        // Valid 2-step confirmation + exact Super Admin password deletes cleanly
        $logoUrl = $store->logo_url;
        $this->actingAs($users['root'])
            ->deleteJson("/mystore/stores/{$store->id}", [
                'confirm_delete' => true,
                'super_admin_password' => 'RootSecret99!',
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseMissing('my_stores', ['id' => $store->id]);
        $this->assertDatabaseMissing('my_store_snapshots', ['store_id' => $store->id]);
        $this->assertDatabaseMissing('my_store_employees', ['store_id' => $store->id]);
        $this->get($logoUrl)->assertNotFound();

        // Primary Store & Child Store remain alive and child's parent ref cleanly cleared
        $this->assertDatabaseHas('my_stores', ['id' => $primary->id]);
        $child->refresh();
        $this->assertNull($child->cloned_from_store_id);
    }

    public function test_numbered_circle_steppers_create_module_bar_and_two_tier_edit_sync(): void
    {
        $users = $this->seedCoreUsers();
        $this->actingAs($users['root'])->get('/mystore')->assertOk();
        $primary = MyStore::where('is_primary', true)->firstOrFail();

        // Seed live data on Primary Store
        $cat = Category::create(['name' => 'หม่าล่าเสียบไม้', 'slug' => 'mala-skewers', 'sort_order' => 1]);
        Product::create([
            'category_id' => $cat->id,
            'name' => 'สามชั้นสไลซ์',
            'price_per_stick' => 25,
            'stock_sticks' => 50,
            'is_available' => true,
            'sort_order' => 1,
        ]);
        RawMaterial::create([
            'name' => 'พริกหม่าล่าซิงค์',
            'purchase_unit' => 'กิโลกรัม',
            'current_stock_sticks' => 150,
            'latest_cost_price' => 320,
            'cost_per_stick' => 2.13,
        ]);
        Order::create([
            'order_no' => 'ORD-SYNC-001',
            'queue_number' => 'S01',
            'order_type' => 'pos',
            'subtotal' => 125,
            'total_amount' => 125,
            'status' => 'completed',
        ]);
        SocialConversation::create([
            'channel' => 'facebook',
            'thread_key' => 'fb_sync_test_001',
            'external_user_id' => 'ext-sync-user-1',
            'customer_name' => 'ลูกค้าทดสอบซิงค์',
            'last_message' => 'สั่ง 5 ไม้ค่ะ',
            'last_message_sender' => 'customer',
            'last_message_at' => now(),
        ]);
        Setting::set('online_banner', 'https://example.com/banner.jpg');

        // Verify Console UI includes numbered circle steppers, thin lines, bold/thin weight rules, create module bar & edit sync tab
        $this->actingAs($users['root'])
            ->get('/mystore')
            ->assertOk()
            ->assertSee('step-circle', false)
            ->assertSee('step-label', false)
            ->assertSee('create-step-line', false)
            ->assertSee('edit-step-line', false)
            ->assertSee('mala-font-max-bold', false)
            ->assertSee('mala-font-thin', false)
            ->assertSee('id="create-clone-systems-bar"', false)
            ->assertSee('name="module_pos_cashier"', false)
            ->assertSee('id="edit-clone-sync-section"', false)
            ->assertSee('id="btn-edit-sync-core"', false)
            ->assertSee('id="btn-edit-sync-full"', false);

        // Create clean empty store first (so we test modular cloning selectively into an existing store)
        $this->actingAs($users['root'])->postJson('/mystore/stores', [
            'source_store_id' => null,
            'name' => 'สาขาซิงค์ทีละขั้น',
            'slug' => 'staged-sync-branch',
            'store_admin_email' => 'owner@stagedsync.com',
            'store_admin_password' => 'SyncPass123!',
            'module_pos_cashier' => false,
            'module_inventory_materials' => false,
            'module_kitchen_kds' => false,
            'module_online_qr' => false,
        ])->assertCreated();

        $store = MyStore::where('slug', 'staged-sync-branch')->firstOrFail();
        $origIsolationKey = $store->sync_isolation_key;
        $this->assertSame(0, $store->products_count);
        $this->assertSame(0, $store->materials_count);

        // Non-Super Admin must be blocked
        $this->actingAs($users['normalAdmin'])
            ->postJson("/mystore/stores/{$store->id}/sync-modules", [
                'sync_phase' => 'core',
            ])
            ->assertForbidden();

        // Primary store cannot be synced over from another store
        $this->actingAs($users['root'])
            ->postJson("/mystore/stores/{$primary->id}/sync-modules", [
                'sync_phase' => 'core',
            ])
            ->assertStatus(422);

        // Phase 1: Core Sync First (syncs POS Catalog, Materials, Settings, Online QR immediately; defers heavy orders/chat history)
        $this->actingAs($users['root'])
            ->postJson("/mystore/stores/{$store->id}/sync-modules", [
                'source_store_id' => $primary->id,
                'sync_phase' => 'core',
                'module_pos_cashier' => true,
                'module_inventory_materials' => true,
                'module_store_settings' => true,
                'module_online_qr' => true,
                'module_kitchen_kds' => true,
                'include_history_orders' => true,
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('deploy_status', 'core_synced')
            ->assertJsonPath('phase_results.0.phase', 'core');

        $store->refresh();
        $this->assertSame($origIsolationKey, $store->sync_isolation_key);
        $this->assertSame(1, $store->products_count);
        $this->assertSame(1, $store->materials_count);
        $this->assertSame(0, $store->orders_history_count);
        $onlineSnap = $store->getSectionPayload('online_storefront', []);
        $this->assertTrue(!empty($onlineSnap['settings']['online_banner']));

        // Phase 2: Staged Full System Sync (runs Core first, then Full KDS orders + Omnichannel chat)
        $this->actingAs($users['root'])
            ->postJson("/mystore/stores/{$store->id}/sync-modules", [
                'source_store_id' => $primary->id,
                'sync_phase' => 'staged_all',
                'module_pos_cashier' => true,
                'module_inventory_materials' => true,
                'module_store_settings' => true,
                'module_online_qr' => true,
                'module_kitchen_kds' => true,
                'module_omnichannel_chat' => true,
                'include_history_orders' => true,
                'include_history_omnichannel_chat' => true,
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('deploy_status', 'full_synced')
            ->assertJsonPath('phase_results.0.phase', 'core')
            ->assertJsonPath('phase_results.1.phase', 'full');

        $store->refresh();
        $this->assertSame($origIsolationKey, $store->sync_isolation_key);
        $this->assertSame(1, $store->orders_history_count);
        $chatSnap = $store->getSectionPayload('history_omnichannel', []);
        $this->assertCount(1, $chatSnap['conversations'] ?? []);
        $modSnap = $store->getSectionPayload('enabled_modules', []);
        $this->assertContains('omnichannel_chat', $modSnap['modules'] ?? []);
        $this->assertContains('pos_cashier', $modSnap['modules'] ?? []);
    }

    public function test_true_multi_store_live_runtime_and_multi_source_per_tab_mix_cloning(): void
    {
        $users = $this->seedCoreUsers();
        $this->actingAs($users['root'])->get('/mystore')->assertOk();
        $primary = MyStore::where('is_primary', true)->firstOrFail();

        // Seed Primary Store (Mala Street) live catalog & chat thread
        $malaCat = Category::create(['name' => 'หม่าล่าเสียบไม้', 'slug' => 'mala-mix-cat', 'sort_order' => 1]);
        Product::create([
            'category_id' => $malaCat->id,
            'name' => 'ไส้เป็ดหม่าล่าต้นแบบ',
            'price_per_stick' => 25,
            'stock_sticks' => 60,
            'is_available' => true,
            'sort_order' => 1,
        ]);
        SocialConversation::create([
            'channel' => 'facebook',
            'thread_key' => 'fb_mala_mix_chat_1',
            'external_user_id' => 'ext-mala-user-99',
            'customer_name' => 'ลูกค้าแชทหม่าล่าต้นแบบ',
            'last_message' => 'ขอสั่งหม่าล่า 10 ไม้ครับ',
            'last_message_sender' => 'customer',
            'last_message_at' => now(),
        ]);

        // Verify MyStore Console renders multi-source selector & 9-tab mix-and-match blueprint UI
        $this->actingAs($users['root'])
            ->get('/mystore')
            ->assertOk()
            ->assertSee('id="create-source-stores-picker"', false)
            ->assertSee('id="create-tab-blueprint-matrix"', false)
            ->assertSee('id="edit-source-stores-picker"', false)
            ->assertSee('id="edit-tab-blueprint-matrix"', false)
            ->assertSee('/s/' . $primary->slug . '/enter', false);

        // 1. Create Store A: Cafe Trust (isolated tenant DB on same cloud!)
        $this->actingAs($users['root'])->postJson('/mystore/stores', [
            'source_store_id' => null,
            'name' => 'Cafe Trust',
            'slug' => 'cafe-trust',
            'tagline' => 'Specialty Coffee POS',
            'store_admin_email' => 'owner@cafetrust.com',
            'store_admin_password' => 'CafePass123!',
        ])->assertCreated();

        $cafe = MyStore::where('slug', 'cafe-trust')->firstOrFail();

        // Populate live Cafe-only products & coffee beans strictly inside Cafe Trust's isolated Tenant DB
        TenantDatabaseManager::runOnStore($cafe, function () {
            $cafeCat = Category::create(['name' => 'กาแฟสด', 'slug' => 'fresh-coffee', 'sort_order' => 1]);
            Product::create([
                'category_id' => $cafeCat->id,
                'name' => 'ลาเต้เย็นสูตรคาเฟ่',
                'price_per_stick' => 65,
                'stock_sticks' => 100,
                'is_available' => true,
                'sort_order' => 1,
            ]);
            RawMaterial::create([
                'name' => 'เมล็ดกาแฟอาราบิก้าคั่วกลาง',
                'purchase_unit' => 'กิโลกรัม',
                'current_stock_sticks' => 80,
                'latest_cost_price' => 520,
                'cost_per_stick' => 6.5,
            ]);
        });

        // Primary DB MUST NOT contain Cafe Trust's product or raw material
        $this->assertFalse(Product::where('name', 'ลาเต้เย็นสูตรคาเฟ่')->exists());
        $this->assertFalse(RawMaterial::where('name', 'เมล็ดกาแฟอาราบิก้าคั่วกลาง')->exists());

        // Enter Cafe Trust live runtime via /s/cafe-trust/enter -> lands directly on real POS with Cafe branding & all 9 tabs!
        $this->actingAs($users['root'])
            ->get('/s/cafe-trust/enter')
            ->assertRedirect(route('pos.index'));

        $this->get('/pos')
            ->assertOk()
            ->assertSee('Cafe Trust')
            ->assertSee('ลาเต้เย็นสูตรคาเฟ่')
            ->assertDontSee('ไส้เป็ดหม่าล่าต้นแบบ')
            ->assertSee('id="nav-tab-pos"', false)
            ->assertSee('id="nav-tab-pos2"', false)
            ->assertSee('id="nav-tab-kitchen"', false)
            ->assertSee('id="nav-tab-chat"', false)
            ->assertDontSee('id="active-tenant-context-bar"', false)
            ->assertDontSee('พื้นที่ร้านแยกอิสระ')
            ->assertDontSee('ข้อมูลสรุปร้าน')
            ->assertDontSee('กลับร้านหลัก');

        // Return to Primary/MyStore cleanly
        $this->get('/mystore/exit-tenant')->assertRedirect(route('admin.dashboard'));

        // 2. Multi-Source Mix-and-Match Cloning (> 1 source store!):
        // Create Store B ("Hybrid Mala Cafe") combining:
        // - POS, POS 2, Inventory tabs cloned from Cafe Trust
        // - Chat tab cloned from Primary (Mala Street) WITH chat history
        // - Kitchen (KDS) tab explicitly DISABLED!
        $this->actingAs($users['root'])->postJson('/mystore/stores', [
            'source_store_ids' => [$primary->id, $cafe->id],
            'name' => 'Hybrid Mala Cafe',
            'slug' => 'hybrid-mala-cafe',
            'store_admin_email' => 'boss@hybridcafe.com',
            'store_admin_password' => 'HybridPass123!',
            'include_history_omnichannel_chat' => true,
            'tab_blueprint' => [
                'pos' => ['enabled' => true, 'source_store_id' => $cafe->id],
                'pos2' => ['enabled' => true, 'source_store_id' => $cafe->id],
                'kitchen' => ['enabled' => false, 'source_store_id' => $primary->id],
                'chat' => ['enabled' => true, 'source_store_id' => $primary->id],
                'customer_hub' => ['enabled' => true, 'source_store_id' => $cafe->id],
                'dashboard' => ['enabled' => true, 'source_store_id' => $primary->id],
                'inventory' => ['enabled' => true, 'source_store_id' => $cafe->id],
                'employees' => ['enabled' => true, 'source_store_id' => $primary->id],
                'access' => ['enabled' => true, 'source_store_id' => $primary->id],
            ],
        ])->assertCreated();

        $hybrid = MyStore::where('slug', 'hybrid-mala-cafe')->firstOrFail();
        $this->assertCount(2, $hybrid->source_store_ids);
        $this->assertFalse($hybrid->isTabEnabled('kitchen'));
        $this->assertTrue($hybrid->isTabEnabled('pos'));
        $this->assertTrue($hybrid->isTabEnabled('chat'));

        // MyStore card shows multi-source mixed badge and 8/9 tabs count
        $this->actingAs($users['root'])
            ->get('/mystore')
            ->assertOk()
            ->assertSee('โคลนผสม 2 ร้าน')
            ->assertSee('8/9 แท็บ');

        // Enter Hybrid Mala Cafe live runtime!
        $this->actingAs($users['root'])
            ->get('/s/hybrid-mala-cafe/enter')
            ->assertRedirect(route('pos.index'));

        // POS page shows Hybrid Mala Cafe branding, Cafe Trust's Latte (NOT Mala Skewer), hides disabled KDS tab, keeps Chat tab!
        $this->get('/pos')
            ->assertOk()
            ->assertSee('Hybrid Mala Cafe')
            ->assertSee('ลาเต้เย็นสูตรคาเฟ่')
            ->assertDontSee('ไส้เป็ดหม่าล่าต้นแบบ')
            ->assertSee('id="nav-tab-pos"', false)
            ->assertSee('id="nav-tab-pos2"', false)
            ->assertSee('id="nav-tab-chat"', false)
            ->assertDontSee('id="nav-tab-kitchen"', false);

        // Chat tab works live & contains Mala Street's cloned conversation thread!
        $this->get('/omnichannel-chat')->assertOk();
        $this->getJson('/pos/omnichannel-chat/threads')
            ->assertOk()
            ->assertJsonPath('threads.0.customer_name', 'ลูกค้าแชทหม่าล่าต้นแบบ');

        // Disabled Kitchen (KDS) tab is strictly blocked for Hybrid Mala Cafe
        $this->get('/pos/kitchen')->assertRedirect(route('pos.index'));
        $this->getJson('/pos/kitchen')->assertForbidden();

        // Exit tenant back to Primary Store: Mala Street still has its own menu & zero leakage from Cafe/Hybrid!
        $this->get('/mystore/exit-tenant')->assertRedirect(route('admin.dashboard'));
        $this->get('/pos')
            ->assertOk()
            ->assertSee('หม่าล่าสตรีท')
            ->assertSee('ไส้เป็ดหม่าล่าต้นแบบ')
            ->assertDontSee('ลาเต้เย็นสูตรคาเฟ่');
    }

    public function test_trust_store_inventory_shows_two_monochrome_pills_menu_and_unified_materials(): void
    {
        $users = $this->seedCoreUsers();
        $this->actingAs($users['root'])->get('/mystore')->assertOk();
        $primary = MyStore::where('is_primary', true)->firstOrFail();

        $cat = Category::create(['name' => 'กาแฟพิเศษ', 'slug' => 'coffee-special', 'sort_order' => 1]);
        $mat = RawMaterial::create([
            'name' => 'เมล็ดกาแฟซิงเกิลออริจิน',
            'purchase_unit' => 'ถุง 1 กก.',
            'current_stock_sticks' => 45,
            'latest_cost_price' => 650,
            'cost_per_stick' => 13,
        ]);
        Product::create([
            'category_id' => $cat->id,
            'raw_material_id' => $mat->id,
            'name' => 'เอสเปรสโซ่ร้อน TRUST',
            'price_per_stick' => 75,
            'stock_sticks' => 45,
            'is_available' => true,
            'sort_order' => 1,
        ]);

        $samplePng = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8/5+hHgAHggJ/PchI7wAAAABJRU5ErkJggg==';

        // Clone TRUST. without receipt history — all cloned raw_materials & products must still render!
        $this->actingAs($users['root'])->postJson('/mystore/stores', [
            'source_store_id' => $primary->id,
            'name' => 'TRUST.',
            'slug' => 'trust-2',
            'tagline' => 'ระบบ POS และจัดการร้านครบวงจร',
            'store_admin_email' => 'boss@trustcoffee.com',
            'store_admin_password' => 'TrustPass123!',
            'logo_base64' => $samplePng,
            'watermark_logo_base64' => $samplePng,
            'include_catalog_menu' => true,
            'include_raw_materials' => true,
            'include_history_finance_inventory' => false,
        ])->assertCreated();

        $trust = MyStore::where('slug', 'trust-2')->firstOrFail();

        // Enter TRUST. runtime and visit สต๊อกสินค้า (/admin/price-tracker)
        $this->actingAs($users['root'])->get("/s/{$trust->slug}/enter")->assertRedirect(route('pos.index'));

        // Navbar displays ONLY the prominent unboxed watermark logo (1 level bigger, matching icon height)
        $this->get('/admin/price-tracker')
            ->assertOk()
            ->assertSee('id="app-navbar-store-watermark-logo"', false)
            ->assertSee('h-14 sm:h-16 w-auto max-w-[250px]', false)
            ->assertSee('app-nav-compact-2', false)
            ->assertDontSee('id="app-navbar-store-subtitle"', false)
            ->assertDontSee('id="app-navbar-store-logo"', false)
            ->assertDontSee('id="app-navbar-store-name"', false)
            ->assertSee('1. เมนูในร้าน')
            ->assertSee('2. วัตถุดิบรวม')
            ->assertSee('3. บรรจุภัณฑ์')
            ->assertSee('data-group="store_menu"', false)
            ->assertSee('data-group="all_materials"', false)
            ->assertSee('data-group="packaging"', false)
            ->assertSee('data-role="group-icon"', false)
            ->assertSee('id="trust-store-menu-grid"', false)
            ->assertSee('เมนูกาแฟ')
            ->assertSee('เมนูนอนกาแฟ')
            ->assertSee('เมนู Soda')
            ->assertSee('เมนู ชา')
            ->assertSee('เมนู ขนม/โทสต์')
            ->assertSee('เมนูอาหาร')
            ->assertSee('เอสเปรสโซ่เย็น (Iced Espresso TRUST)')
            ->assertSee('ลาเต้เย็น (Iced Latte TRUST)')
            ->assertSee('มัทฉะลาเต้เย็น (Iced Matcha Latte)')
            ->assertSee('โกโก้เย็นซิกเนเจอร์ (Signature Iced Cocoa)')
            ->assertSee('อิตาเลียนโซดาสตรอว์เบอร์รี่')
            ->assertSee('ยูซุน้ำผึ้งโซดา (Yuzu Honey Soda)')
            ->assertSee('ชาไทยเย็น (Iced Thai Tea)')
            ->assertSee('ชามะนาวเย็น (Iced Lemon Tea)')
            ->assertSee('ฮันนี่โทสต์คาราเมลไอศกรีม')
            ->assertSee('โทสต์เนยน้ำตาลอบกรอบ')
            ->assertSee('ข้าวกะเพราหมูสับไข่ดาว')
            ->assertSee('สปาเก็ตตี้ขี้เมาไก่')
            ->assertSee('assets/trust/coffee-espresso.jpg', false)
            ->assertSee('assets/trust/coffee-latte.svg', false)
            ->assertSee('assets/trust/food-spaghetti.jpg', false)
            ->assertSee('เมล็ดกาแฟซิงเกิลออริจิน')
            ->assertDontSee('2. วัตถุดิบโฮมเมท')
            ->assertDontSee('3. ลูกชิ้น')
            ->assertDontSee('4. พาชนะและทั่วไป');

        // Verify Trust POS screen also renders all 6 cafe categories and 12 mock menu items
        $this->get('/pos')
            ->assertOk()
            ->assertSee('เมนูกาแฟ')
            ->assertSee('เมนูอาหาร')
            ->assertSee('ฮันนี่โทสต์คาราเมลไอศกรีม');

        // Verify Employees header logo matches the navbar watermark look cleanly without square cropping
        $this->get('/admin/employees')
            ->assertOk()
            ->assertSee('id="emp-header-store-watermark-logo"', false)
            ->assertSee('id="app-navbar-store-watermark-logo"', false)
            ->assertSee('h-14 sm:h-16 w-auto max-w-[250px]', false)
            ->assertSee($trust->watermark_logo_url, false);

        // Verify /media/mystore watermark resolves from Central DB even if local disk cache is cold while active tenant
        $wmKey = ltrim(preg_replace('#^/media/#', '', (string) $trust->watermark_logo_url), '/');
        $wmCacheFile = storage_path('app/media_cache/' . $wmKey);
        if (is_file($wmCacheFile)) {
            @unlink($wmCacheFile);
        }
        $this->get($trust->watermark_logo_url)->assertOk();

        // Primary store keeps its original 4 material group headings completely untouched
        $this->get('/mystore/exit-tenant')->assertRedirect(route('admin.dashboard'));
        $this->get('/admin/price-tracker')
            ->assertOk()
            ->assertSee('1. วัตถุดิบ')
            ->assertSee('2. วัตถุดิบโฮมเมท')
            ->assertSee('3. ลูกชิ้น')
            ->assertSee('4. พาชนะและทั่วไป')
            ->assertDontSee('id="trust-store-menu-grid"', false);
    }

    public function test_trust_store_menu_edit_and_pos_item_options_workflow(): void
    {
        $users = $this->seedCoreUsers();
        $this->actingAs($users['root'])->get('/mystore')->assertOk();
        $primary = MyStore::where('is_primary', true)->firstOrFail();

        $this->actingAs($users['root'])->postJson('/mystore/stores', [
            'source_store_id' => $primary->id,
            'name' => 'TRUST Cafe',
            'slug' => 'trust-cafe-opts',
            'tagline' => 'Trust Cafe POS',
            'store_admin_email' => 'cafe@trustcoffee.com',
            'store_admin_password' => 'TrustPass123!',
            'include_catalog_menu' => true,
            'include_raw_materials' => true,
            'include_history_finance_inventory' => false,
        ])->assertCreated();

        $trust = MyStore::where('slug', 'trust-cafe-opts')->firstOrFail();

        // Enter Trust store runtime
        $this->actingAs($users['root'])->get("/s/{$trust->slug}/enter")->assertRedirect(route('pos.index'));

        // Both POS and POS 2 hide Mala static cooking-style card and render per-item Cafe option modal + units
        foreach (['/pos', '/pos/2'] as $posUrl) {
            $this->get($posUrl)
                ->assertOk()
                ->assertDontSee('id="pos-top-cooking-card"', false)
                ->assertSee('id="trust-pos-item-option-modal"', false)
                ->assertSee('trust-opt-grid-4', false)
                ->assertSee('trust-opt-grid-3-multi', false)
                ->assertSee('resolveTrustChoiceGridClass', false)
                ->assertSee('formatTrustChoiceLabelHtml', false)
                ->assertSee('max-w-xl w-full shadow-2xl', false)
                ->assertSee('รูปแบบเครื่องดื่ม')
                ->assertSee('ระดับความหวาน')
                ->assertSee('ไม่หวาน (0%)')
                ->assertSee('/รายการ');
        }

        // Stock page removes the 'รายการวันนี้' button/sync UI, adds the '+ เพิ่มเมนู' button, and keeps 2-level scaling
        $this->get('/admin/price-tracker')
            ->assertOk()
            ->assertDontSee('id="hero-info-title"', false)
            ->assertDontSee('id="hero-info-subtitle"', false)
            ->assertDontSee('id="btn-filter-today"', false)
            ->assertDontSee('id="btn-sync-today"', false)
            ->assertDontSee('id="badge-count-today"', false)
            ->assertDontSee('syncTodayReceiptItems')
            ->assertDontSee('setPriceItemsFilter')
            ->assertSee('id="btn-add-store-menu"', false)
            ->assertSee('เพิ่มเมนู')
            ->assertSee('pt-tab-compact-2', false)
            ->assertSee('pt-modal-compact-2', false)
            ->assertSee('class="trust-menu-edit-btn', false)
            ->assertSee('id="trust-menu-edit-modal"', false)
            ->assertSee('id="btn-grid-3"', false)
            ->assertSee('id="btn-grid-4"', false)
            ->assertSee('id="btn-grid-5"', false)
            ->assertSee('onclick="setPriceGridColumns(5)"', false)
            ->assertSee('id="trust-store-menu-grid"', false)
            ->assertSee('class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 grid-cols-3-mode gap-4 transition-all"', false)
            ->assertSee('#trust-store-menu-grid.grid-cols-5-mode', false)
            ->assertSee('.trust-menu-header', false)
            ->assertDontSee('เปิดขายบน POS')
            ->assertSee('id="trust-menu-edit-avail-dot"', false)
            ->assertSee('onchange="syncTrustMenuAvailableSwitchUi()" class="sr-only peer"', false)
            ->assertSee('<span>พร้อมขาย</span>', false)
            ->assertSee('id="btn-cat-approval-toggle"', false)
            ->assertSee('<span>พร้อมขายทั้งหมวด</span>', false);

        $this->get('/admin/receipts?embed=1')
            ->assertOk()
            ->assertSee('pt-embed-compact-2', false);

        $this->get('/admin/inventory?embed=1')
            ->assertOk()
            ->assertSee('pt-embed-compact-2', false);

        // Customer 3-in-1 Hub renders the normal black app top navbar (Image 1) instead of its old standalone white bar (Image 2)
        $this->get('/order/hub?store=' . $trust->slug)
            ->assertOk()
            ->assertSee('id="app-main-header"', false)
            ->assertSee('TRUST Cafe')
            ->assertSee('id="nav-tab-customer-hub"', false)
            ->assertDontSee('(Customer 3-in-1 Hub)')
            ->assertDontSee('ซิงค์ 3 จอเรียลไทม์')
            ->assertDontSee('กลับ POS')
            ->assertSee('1. สั่งออนไลน์')
            ->assertSee('2. แชทลูกค้า')
            ->assertSee('3. แต้มสะสม')
            ->assertSee('store=' . $trust->slug, false);

        // Pick first seeded coffee product inside tenant DB and update via Store Menu Edit API
        $targetProduct = null;
        $altCategory = null;
        TenantDatabaseManager::runOnStore($trust, function () use (&$targetProduct, &$altCategory) {
            $targetProduct = Product::with('category')->orderBy('id')->firstOrFail();
            $altCategory = Category::orderBy('id')->firstOrFail();
        });

        $customOptions = [
            [
                'key' => 'sweetness',
                'label' => 'ระดับความหวาน',
                'type' => 'single',
                'required' => true,
                'choices' => [
                    ['key' => 'no_sugar', 'label' => 'ไม่หวาน (0%)', 'is_default' => false],
                    ['key' => 'less_sweet', 'label' => 'หวานน้อย (50%)', 'is_default' => true],
                    ['key' => 'normal_sweet', 'label' => 'หวานปกติ (100%)', 'is_default' => false],
                ],
            ],
            [
                'key' => 'milk_type',
                'label' => 'ชนิดนม',
                'type' => 'single',
                'required' => true,
                'choices' => [
                    ['key' => 'fresh', 'label' => 'นมสดปกติ', 'is_default' => true],
                    ['key' => 'oat', 'label' => 'นมโอ๊ต (Oat Milk)', 'is_default' => false],
                ],
            ],
        ];

        $this->postJson("/admin/price-tracker/store-menu/{$targetProduct->id}", [
            'name' => 'อเมริกาโน่คั่วเข้ม TRUST',
            'price_per_stick' => 85,
            'category_id' => $altCategory->id,
            'stock_sticks' => 77,
            'is_available' => 1,
            'description' => 'ปรับความหวานและเลือกชนิดนมได้',
            'options_json' => $customOptions,
        ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('product.name', 'อเมริกาโน่คั่วเข้ม TRUST')
            ->assertJsonPath('product.price_per_stick', 85)
            ->assertJsonPath('product.stock_sticks', 77)
            ->assertJsonPath('product.options.1.label', 'ชนิดนม');

        // Verify "+ เพิ่มเมนู" Store Menu Create API works end-to-end
        $this->postJson('/admin/price-tracker/store-menu', [
            'name' => 'อเมริกาโน่ส้มสด TRUST',
            'price_per_stick' => 95,
            'category_id' => $altCategory->id,
            'stock_sticks' => 40,
            'is_available' => 1,
            'description' => 'ส้มคั้นสดผสมช็อตเอสเปรสโซ่',
            'options_json' => $customOptions,
        ])
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('product.name', 'อเมริกาโน่ส้มสด TRUST')
            ->assertJsonPath('product.price_per_stick', 95);

        $this->get('/admin/price-tracker')
            ->assertOk()
            ->assertSee('อเมริกาโน่ส้มสด TRUST');

        // Verify POS JSON endpoint exposes the updated name, price, and custom options
        $this->getJson('/pos?json=1')
            ->assertOk()
            ->assertJsonPath('is_trust_store', true)
            ->assertJsonPath('products.0.name', 'อเมริกาโน่คั่วเข้ม TRUST')
            ->assertJsonPath('products.0.options.1.label', 'ชนิดนม')
            ->assertJsonPath('products.0.options.1.choices.1.label', 'นมโอ๊ต (Oat Milk)');

        // Verify submitting a POS order with selected cafe options persists cleanly
        $this->postJson('/pos/order', [
            'items' => [
                [
                    'product_id' => $targetProduct->id,
                    'quantity' => 2,
                    'cooking_type' => 'grill',
                    'grill_style' => 'brush',
                    'soup_style' => null,
                    'spiciness_level' => 'none',
                    'special_instructions' => 'ระดับความหวาน: ไม่หวาน (0%) • ชนิดนม: นมโอ๊ต (Oat Milk)',
                ],
            ],
            'payment_method' => 'cash',
            'cash_amount' => 170,
            'transfer_amount' => 0,
            'fulfillment_mode' => 'pos',
        ])
            ->assertSuccessful()
            ->assertJsonPath('success', true);

        // Exiting Trust returns Primary POS to its original Mala inline selector untouched
        $this->get('/mystore/exit-tenant')->assertRedirect(route('admin.dashboard'));
        $this->get('/pos')
            ->assertOk()
            ->assertSee('id="pos-top-cooking-card"', false)
            ->assertDontSee('id="trust-pos-item-option-modal"', false);
    }

    public function test_strict_cross_store_login_isolation_and_share_web_qr_link_modal(): void
    {
        $users = $this->seedCoreUsers();
        $this->actingAs($users['root'])->get('/mystore')->assertOk();
        $primary = MyStore::where('is_primary', true)->firstOrFail();

        // Clone Trust Store with the SAME email (salaemaemunib@gmail.com) as Root Super Admin
        // but a DIFFERENT dedicated store password ('TrustPassword99!'), while also copying
        // usr_root + emp_copy into selected_employees.
        $this->actingAs($users['root'])->postJson('/mystore/stores', [
            'source_store_id' => $primary->id,
            'name' => 'TRUST.',
            'slug' => 'trust',
            'tagline' => 'Trust Cafe POS',
            'store_admin_name' => 'Munib Trust Admin',
            'store_admin_email' => 'salaemaemunib@gmail.com',
            'store_admin_password' => 'TrustPassword99!',
            'include_employees' => true,
            'emp_include_profile_permissions' => true,
            'selected_employees' => [
                ['key' => 'usr_root', 'mode' => 'copy'],
                ['key' => 'emp_copy', 'mode' => 'copy'],
            ],
        ])->assertCreated();

        $trust = MyStore::where('slug', 'trust')->firstOrFail();

        // Verify employee clone did NOT overwrite Trust's admin password hash with Primary RootSecret99!
        $trust->refresh();
        $this->assertTrue(Hash::check('TrustPassword99!', (string) $trust->store_admin_password_hash));
        $this->assertFalse(Hash::check('RootSecret99!', (string) $trust->store_admin_password_hash));

        // Clone a second store (Mala Yala) to test cross-store isolation
        $this->actingAs($users['root'])->postJson('/mystore/stores', [
            'source_store_id' => $primary->id,
            'name' => 'Mala Yala',
            'slug' => 'mala-yala',
            'store_admin_name' => 'Yala Boss',
            'store_admin_email' => 'yala@malayala.com',
            'store_admin_password' => 'YalaPassword99!',
        ])->assertCreated();

        $yala = MyStore::where('slug', 'mala-yala')->firstOrFail();

        // Check /mystore page renders Share Web buttons + modal pointing ONLY to each store's login URL
        $primaryLoginUrl = route('login');
        $trustLoginUrl = route('mystore.store.login', $trust->slug);
        $yalaLoginUrl = route('mystore.store.login', $yala->slug);

        $this->actingAs($users['root'])
            ->get('/mystore')
            ->assertOk()
            ->assertSee('id="btn-share-store-' . $primary->id . '"', false)
            ->assertSee('id="btn-share-store-' . $trust->id . '"', false)
            ->assertSee('id="btn-share-store-' . $yala->id . '"', false)
            ->assertSee('แชร์เว็บ')
            ->assertSee('id="mystore-share-modal"', false)
            ->assertSee('id="share-mode-btn-qr"', false)
            ->assertSee('id="share-mode-btn-link"', false)
            ->assertSee('id="share-qr-image"', false)
            ->assertSee('id="share-store-url-input"', false)
            ->assertSee('id="btn-download-share-qr"', false)
            ->assertSee('id="btn-copy-share-link"', false)
            ->assertSee('QR Code')
            ->assertSee('แชร์เป็นลิงก์')
            ->assertSee($primaryLoginUrl, false)
            ->assertSee($trustLoginUrl, false)
            ->assertSee($yalaLoginUrl, false);

        // Store login screen must NOT expose a backlink to MyStore Control Center
        $this->get('/s/trust/login')
            ->assertOk()
            ->assertSee('TRUST.')
            ->assertDontSee('MyStore Control Center');

        // Logout Central session completely
        $this->post('/logout');

        // 1. Primary password ('RootSecret99!') MUST fail on Trust login even for the same email
        $this->postJson('/s/trust/login', [
            'email' => 'salaemaemunib@gmail.com',
            'password' => 'RootSecret99!',
        ])->assertStatus(422);

        // 2. Trust password ('TrustPassword99!') MUST fail on Primary login
        $this->post('/login', [
            'email' => 'salaemaemunib@gmail.com',
            'password' => 'TrustPassword99!',
        ])->assertRedirect();
        $this->assertGuest();

        // 3. Trust password MUST fail on Mala Yala store login
        $this->postJson('/s/mala-yala/login', [
            'email' => 'salaemaemunib@gmail.com',
            'password' => 'TrustPassword99!',
        ])->assertStatus(422);

        // 4. Direct login into Trust with TrustPassword99! succeeds cleanly in isolated mode
        $this->post('/s/trust/login', [
            'email' => 'salaemaemunib@gmail.com',
            'password' => 'TrustPassword99!',
        ])->assertRedirect('/s/trust/workspace');

        // Visiting live /pos inside direct Trust session MUST hide MyStore bridge and duplicate context sub-banner
        $this->get('/pos')
            ->assertOk()
            ->assertSee('TRUST.')
            ->assertDontSee('id="nav-tab-mystore"', false)
            ->assertDontSee('id="active-tenant-context-bar"', false)
            ->assertDontSee('id="btn-exit-tenant-to-primary"', false)
            ->assertDontSee('พื้นที่ร้านแยกอิสระ')
            ->assertDontSee('ข้อมูลสรุปร้าน')
            ->assertDontSee('กลับร้านหลัก');

        // Accessing /mystore or /mystore/exit-tenant directly while in standalone store session MUST NOT authenticate or allow access
        $this->get('/mystore')->assertRedirect('/login');
        $this->get('/mystore/exit-tenant')->assertRedirect('/login');
        $this->getJson("/mystore/stores/{$trust->id}")->assertUnauthorized();

        // Cannot jump to Mala Yala via /s/mala-yala/enter without Central Super Admin MyStore session
        $this->get('/s/mala-yala/enter')->assertRedirect('/s/mala-yala/login');

        // Switch user inside Trust remains scoped strictly to Trust without logging into Central guard
        $somchaiTrustEmp = MyStoreEmployee::where('store_id', $trust->id)
            ->where('email', 'somchai@malastreet.com')
            ->firstOrFail();
        $this->post('/switch-user/emp_t_' . $somchaiTrustEmp->id)->assertRedirect();
        $this->get('/pos')->assertRedirect(route('admin.employees.index'));
        $this->get('/admin/employees')
            ->assertOk()
            ->assertSee('Somchai Copy')
            ->assertDontSee('id="nav-tab-mystore"', false);

        // Logout inside direct Trust session redirects strictly back to /s/trust/login
        $this->post('/logout')->assertRedirect(route('mystore.store.login', $trust->slug));

        // 5. Re-login into Trust, then submit Primary /login while holding active Trust session keys:
        // Primary /login MUST wipe cloned store session keys and keep user inside Primary store.
        $this->post('/s/trust/login', [
            'email' => 'salaemaemunib@gmail.com',
            'password' => 'TrustPassword99!',
        ])->assertRedirect('/s/trust/workspace');

        $this->get('/login')->assertOk(); // /login must NOT auto-redirect to Trust while Trust session exists
        $this->post('/login', [
            'email' => 'salaemaemunib@gmail.com',
            'password' => 'RootSecret99!',
        ])->assertRedirect();

        $this->get('/pos')
            ->assertOk()
            ->assertSee('id="nav-tab-mystore"', false)
            ->assertDontSee('id="btn-exit-tenant-to-primary"', false);

        // 6. ONLY the MyStore button (/s/trust/enter) bridges Super Admin from Primary into Trust,
        // and duplicate tenant context sub-banner remains completely removed
        $this->get('/s/trust/enter')->assertRedirect(route('pos.index'));
        $this->get('/pos')
            ->assertOk()
            ->assertSee('TRUST.')
            ->assertSee('id="nav-tab-mystore"', false)
            ->assertDontSee('id="active-tenant-context-bar"', false)
            ->assertDontSee('id="btn-exit-tenant-to-primary"', false)
            ->assertDontSee('พื้นที่ร้านแยกอิสระ')
            ->assertDontSee('ข้อมูลสรุปร้าน')
            ->assertDontSee('กลับร้านหลัก');

        // Super Admin bridged via MyStore CAN access /mystore/exit-tenant back to Primary
        $this->get('/mystore/exit-tenant')->assertRedirect(route('admin.dashboard'));
    }

    public function test_concurrent_multi_store_logins_same_email_never_expire_or_logout_other_tabs(): void
    {
        $users = $this->seedCoreUsers();
        $this->actingAs($users['root'])->get('/mystore')->assertOk();

        // Clone two isolated stores BOTH sharing Super Admin's email (salaemaemunib@gmail.com) with distinct store passwords
        $this->actingAs($users['root'])->postJson('/mystore/stores', [
            'name' => 'TRUST.',
            'slug' => 'trust',
            'store_admin_name' => 'Trust Admin',
            'store_admin_email' => 'salaemaemunib@gmail.com',
            'store_admin_password' => 'TrustPassword99!',
        ])->assertCreated();

        $this->actingAs($users['root'])->postJson('/mystore/stores', [
            'name' => 'Mala Yala',
            'slug' => 'mala-yala',
            'store_admin_name' => 'Yala Admin',
            'store_admin_email' => 'salaemaemunib@gmail.com',
            'store_admin_password' => 'YalaPassword99!',
        ])->assertCreated();

        $trust = MyStore::where('slug', 'trust')->firstOrFail();
        $yala = MyStore::where('slug', 'mala-yala')->firstOrFail();

        // Start cleanly from logged-out browser session
        $this->post('/logout');

        // Tab 1: Login into Primary Store (Super Admin RootSecret99!)
        $this->post('/login', [
            'email' => 'salaemaemunib@gmail.com',
            'password' => 'RootSecret99!',
        ])->assertRedirect();

        $csrfBeforeOtherTabs = csrf_token();

        // Tab 2: In the SAME browser without logging out Tab 1, login directly into Trust Store (TrustPassword99!)
        $this->post('/s/trust/login', [
            'email' => 'salaemaemunib@gmail.com',
            'password' => 'TrustPassword99!',
        ])->assertRedirect('/s/trust/workspace');

        // Tab 3: Without logging out Tab 1 or Tab 2, login directly into Mala Yala Store (YalaPassword99!)
        $this->post('/s/mala-yala/login', [
            'email' => 'salaemaemunib@gmail.com',
            'password' => 'YalaPassword99!',
        ])->assertRedirect('/s/mala-yala/workspace');

        // CSRF token MUST remain preserved across concurrent logins so open tabs NEVER get 419/401 session expired
        $this->assertSame($csrfBeforeOtherTabs, csrf_token());

        // Primary password still CANNOT be used on direct store login, preserving credential isolation
        $this->postJson('/s/trust/login', [
            'email' => 'salaemaemunib@gmail.com',
            'password' => 'RootSecret99!',
        ])->assertStatus(422);

        // Verify ALL THREE stores remain logged in simultaneously & serve their own isolated context via _sc / header
        $this->get('/pos?_sc=primary')
            ->assertOk()
            ->assertSee('หม่าล่าสตรีท')
            ->assertSee('name="mystore-tab-slug" content="primary"', false)
            ->assertSee('id="nav-tab-mystore"', false);

        $this->get('/mystore')
            ->assertOk()
            ->assertSee('TRUST.')
            ->assertSee('Mala Yala');

        $this->getJson('/system/sync-state', ['X-MyStore-Slug' => 'primary'])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->get('/pos?_sc=trust')
            ->assertOk()
            ->assertSee('TRUST.')
            ->assertSee('name="mystore-tab-slug" content="trust"', false)
            ->assertSee('_sc=trust', false)
            ->assertSee(route('pos.kitchen', ['_sc' => 'trust']), false)
            ->assertDontSee('id="nav-tab-mystore"', false);

        $this->getJson('/system/sync-state', ['X-MyStore-Slug' => 'trust'])
            ->assertOk()
            ->assertJsonPath('success', true);

        // Opening direct store's workspace does NOT leak MyStore bridge button even when Primary Tab 1 is Super Admin
        $this->get('/s/trust/workspace')
            ->assertOk()
            ->assertSee('direct=1', false)
            ->assertDontSee(route('mystore.index'), false);

        $this->get('/pos?_sc=mala-yala')
            ->assertOk()
            ->assertSee('Mala Yala')
            ->assertSee('name="mystore-tab-slug" content="mala-yala"', false)
            ->assertDontSee('id="nav-tab-mystore"', false);

        $this->getJson('/system/sync-state', ['X-MyStore-Slug' => 'mala-yala'])
            ->assertOk()
            ->assertJsonPath('success', true);

        // Logging out ONLY Tab 2 (Trust) redirects ONLY Trust to /s/trust/login while Tab 1 (Primary) & Tab 3 (Mala Yala) keep working!
        $this->post('/logout?_sc=trust')
            ->assertRedirect(route('mystore.store.login', $trust->slug));

        $this->get('/pos?_sc=trust')->assertRedirect(route('mystore.store.login', $trust->slug));
        $this->getJson('/pos?_sc=trust')->assertUnauthorized();

        $this->get('/pos?_sc=primary')
            ->assertOk()
            ->assertSee('id="nav-tab-mystore"', false);
        $this->get('/mystore')->assertOk();
        $this->get('/pos?_sc=mala-yala')
            ->assertOk()
            ->assertSee('Mala Yala');

        // Logging out ONLY Tab 1 (Primary) logs out Primary while Tab 3 (Mala Yala) stays logged in!
        $this->post('/logout?_sc=primary')
            ->assertRedirect(route('login', ['reason' => 'logout']));

        $this->get('/pos?_sc=primary')->assertRedirect(route('login'));
        $this->get('/pos?_sc=mala-yala')
            ->assertOk()
            ->assertSee('Mala Yala');
    }

    public function test_trust_customer_3in1_hub_uses_trust_branding_cover_cafe_options_and_zero_mala_copy(): void
    {
        $users = $this->seedCoreUsers();
        $this->actingAs($users['root'])->get('/mystore')->assertOk();
        $primary = MyStore::where('is_primary', true)->firstOrFail();

        $this->actingAs($users['root'])->postJson('/mystore/stores', [
            'source_store_id' => $primary->id,
            'name' => 'TRUST.',
            'short_name' => 'TRUST.',
            'tagline' => 'Specialty Coffee & Bistro',
            'phone' => '081-222-3333',
            'address' => '99 ถนนคาเฟ่ TRUST',
            'slug' => 'trust-hub-check',
            'store_admin_email' => 'owner@trusthub.com',
            'store_admin_password' => 'TrustPass123!',
        ])->assertCreated();

        $trust = MyStore::where('slug', 'trust-hub-check')->firstOrFail();
        $clientServer = ['REMOTE_ADDR' => '172.16.88.15'];

        // Save IP customer profile against Trust storefront so name + phone resolve across 3-in-1 Hub frames
        $this->withServerVariables($clientServer)->postJson('/order/customer-profile?store=' . $trust->slug, [
            'customer_name' => 'คุณบอส',
            'customer_phone' => '0891112222',
            'customer_address' => 'โต๊ะ 4',
            'device_key' => 'trust_dev_boss',
        ])->assertOk();

        // 1. /order?store=trust-hub-check shows Trust branding, cover fallback, cafe options, /รายการ & zero Mala copy
        $this->withServerVariables($clientServer)->get('/order?store=' . $trust->slug)
            ->assertOk()
            ->assertSee('TRUST.')
            ->assertSee('Specialty Coffee & Bistro')
            ->assertSee('081-222-3333')
            ->assertSee('99 ถนนคาเฟ่ TRUST')
            ->assertSee('trust-cafe-cover.jpg', false)
            ->assertSee('/รายการ')
            ->assertSee('ระดับความหวาน')
            ->assertDontSee('หม่าล่าสตรีท')
            ->assertDontSee('สาขาสุขุมวิท')
            ->assertDontSee('16:00 – 02:00')
            ->assertDontSee('หม่าล่าย่าง')
            ->assertDontSee('/ไม้');

        // 2. /order/chat?store=trust-hub-check uses Trust welcome message, logo, & cafe quick-question chips
        $this->withServerVariables($clientServer)->get('/order/chat?store=' . $trust->slug)
            ->assertOk()
            ->assertSee('TRUST.')
            ->assertSee('ปรับระดับความหวาน')
            ->assertSee('เปลี่ยนเป็นนมโอ๊ต')
            ->assertDontSee('หม่าล่าสตรีท')
            ->assertDontSee('พริกหม่าล่า')
            ->assertDontSee('16:00 - 23:00');

        // 3. /order/rewards?store=trust-hub-check shows customer's own name, flexible 1 pt = ฿5 unlimited card, & cafe dishes
        $this->withServerVariables($clientServer)->get('/order/rewards?store=' . $trust->slug)
            ->assertOk()
            ->assertSee('คุณบอส')
            ->assertSee('0891112222')
            ->assertSee('1 แต้ม = ฿5')
            ->assertSee('สะสมได้เรื่อยๆ ไม่จำกัดเพดาน')
            ->assertSee('Virtual Member Card')
            ->assertSee('ข้อมูลสะสมแต้ม')
            ->assertSee('แลกแต้มได้เฉพาะสั่งออนไลน์เท่านั้น')
            ->assertSee('loyalty-card-number', false)
            ->assertSee('มัทฉะลาเต้')
            ->assertDontSee('หม่าล่าฟรี 1 ไม้')
            ->assertDontSee('หมูสามชั้น');

        // 4. Primary Store /order remains 100% authentic Mala Street
        $this->get('/order')
            ->assertOk()
            ->assertSee('ร้านหม่าล่าสตรีท (Mala Street)')
            ->assertSee('/ไม้')
            ->assertSee('สาขาสุขุมวิท');
    }

    public function test_admin_users_tab_loyalty_rules_unlimited_points_and_flexible_one_point_redemption_flow(): void
    {
        $users = $this->seedCoreUsers();
        $this->actingAs($users['root'])->get('/mystore')->assertOk();
        $primary = MyStore::where('is_primary', true)->firstOrFail();

        $this->actingAs($users['root'])->postJson('/mystore/stores', [
            'source_store_id' => $primary->id,
            'name' => 'TRUST.',
            'slug' => 'trust-loyalty-suite',
            'store_admin_email' => 'owner@trustloyalty.com',
            'store_admin_password' => 'TrustPass123!',
        ])->assertCreated();

        $trust = MyStore::where('slug', 'trust-loyalty-suite')->firstOrFail();

        // Enter Trust store as Super Admin & check new Users nav tab + /admin/users screen
        $this->actingAs($users['root'])
            ->get('/s/' . $trust->slug . '/enter')
            ->assertRedirect(route('pos.index'));

        $this->get('/admin/users?_sc=' . $trust->slug)
            ->assertOk()
            ->assertSee('id="nav-tab-users"', false)
            ->assertSee('ผู้ใช้งาน & ระบบสะสมแต้ม');

        // Configure loyalty rules via Users tab: 1 pt = 5 THB, min = 1 pt, max limit = 10 pts, review bonus = OFF initially
        $this->post('/admin/users/loyalty-settings?_sc=' . $trust->slug, [
            'points_enabled' => '1',
            'points_per_order' => 1,
            'point_value_baht' => 5,
            'min_points_to_redeem' => 1,
            'max_points_per_redeem' => 10,
            'review_bonus_enabled' => '0',
            'review_bonus_points' => 1,
        ])->assertRedirect(route('admin.users.loyalty'));

        $trustProduct = null;
        TenantDatabaseManager::runOnStore($trust, function () use (&$trustProduct) {
            $trustProduct = Product::orderBy('id')->firstOrFail();
        });

        // Submit 7 Trust orders (beyond old 5-point ceiling) with cafe custom options (no Mala grill/spice needed!)
        for ($i = 1; $i <= 7; $i++) {
            $this->postJson('/order/submit?store=' . $trust->slug, [
                'customer_name' => 'คุณเมษา',
                'customer_phone' => '0823334444',
                'pickup_time' => 'รับที่ร้าน',
                'payment_method' => 'cash',
                'items' => [
                    [
                        'product_id' => $trustProduct->id,
                        'quantity' => 1,
                        'cooking_type' => 'custom',
                        'spiciness_level' => 'none',
                        'special_instructions' => 'เย็น (Iced) • หวานน้อย (50%)',
                    ],
                ],
            ])->assertOk()->assertJsonPath('success', true);
        }

        // Verify unlimited accrual reached 7 points in Trust tenant
        TenantDatabaseManager::runOnStore($trust, function () {
            $reward = CustomerReward::where('customer_phone', '0823334444')->firstOrFail();
            $this->assertSame(7, (int) $reward->points);
            $this->assertSame(7, (int) $reward->total_stamps);
            $this->assertSame('คุณเมษา', $reward->customer_name);
        });

        // Exceeding admin Limit (11 > 10) is blocked cleanly
        $this->postJson('/order/rewards/redeem?store=' . $trust->slug, [
            'phone' => '0823334444',
            'points_to_redeem' => 11,
        ])->assertStatus(422);

        // Redeeming ONLY 1 point works immediately (1 pt = ฿5 discount!)
        $redeemRes = $this->postJson('/order/rewards/redeem?store=' . $trust->slug, [
            'phone' => '0823334444',
            'points_to_redeem' => 1,
        ]);
        $redeemRes->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('points_spent', 1)
            ->assertJsonPath('new_points', 6);
        $this->assertEquals(5.0, (float) $redeemRes->json('discount_amount'));
        $voucherCode = (string) $redeemRes->json('voucher.voucher_code');
        $this->assertNotEmpty($voucherCode);

        // Coupon validation & checkout consume the 1-pt ฿5 discount voucher
        $this->postJson('/order/validate-coupon?store=' . $trust->slug, [
            'coupon_code' => $voucherCode,
            'subtotal' => 65,
        ])->assertOk()
            ->assertJsonPath('valid', true)
            ->assertJsonPath('discount', 5);

        $this->postJson('/order/submit?store=' . $trust->slug, [
            'customer_name' => 'คุณเมษา',
            'customer_phone' => '0823334444',
            'pickup_time' => 'รับที่ร้าน',
            'payment_method' => 'cash',
            'coupon_code' => $voucherCode,
            'items' => [
                [
                    'product_id' => $trustProduct->id,
                    'quantity' => 1,
                    'cooking_type' => 'custom',
                    'spiciness_level' => 'none',
                    'special_instructions' => 'ร้อน (Hot)',
                ],
            ],
        ])->assertOk();

        TenantDatabaseManager::runOnStore($trust, function () use ($voucherCode) {
            $usedVoucher = RewardRedemption::where('voucher_code', $voucherCode)->firstOrFail();
            $this->assertSame('used', $usedVoucher->status);
            $latestOrder = Order::latest('id')->firstOrFail();
            $this->assertEquals(5.0, (float) $latestOrder->discount);
        });

        // Review bonus toggle OFF -> review saves with 0 bonus points (points stay 6+1=7)
        $this->postJson('/order/rewards/review?store=' . $trust->slug, [
            'customer_name' => 'คุณเมษา',
            'customer_phone' => '0823334444',
            'rating' => 5,
            'comment' => 'กาแฟอร่อยมากค่ะ',
        ])->assertOk()
            ->assertJsonPath('bonus_points', 0)
            ->assertJsonPath('points', 7);

        // Turn review bonus toggle ON in Users tab -> review awards +1 point!
        $this->post('/admin/users/loyalty-settings?_sc=' . $trust->slug, [
            'points_enabled' => '1',
            'points_per_order' => 1,
            'point_value_baht' => 5,
            'min_points_to_redeem' => 1,
            'max_points_per_redeem' => 0,
            'review_bonus_enabled' => '1',
            'review_bonus_points' => 1,
        ])->assertRedirect(route('admin.users.loyalty'));

        $this->postJson('/order/rewards/review?store=' . $trust->slug, [
            'customer_name' => 'คุณเมษา',
            'customer_phone' => '0823334444',
            'rating' => 5,
            'comment' => 'มัทฉะหอมละมุนสุดๆ',
        ])->assertOk()
            ->assertJsonPath('bonus_points', 1)
            ->assertJsonPath('points', 8);

        // Member directory on /admin/users lists คุณเมษา with updated points
        $this->get('/admin/users?_sc=' . $trust->slug)
            ->assertOk()
            ->assertSee('คุณเมษา')
            ->assertSee('0823334444')
            ->assertSee('8 แต้ม');

        // Loyalty page (separate) + register new member like mobile rewards form
        $this->get('/admin/users/loyalty?_sc=' . $trust->slug)
            ->assertOk()
            ->assertSee('ลงทะเบียนสมาชิกเพิ่ม')
            ->assertSee('ตั้งค่ากติกาแต้มสะสม');

        $this->post('/admin/users/register-member?_sc=' . $trust->slug, [
            'customer_name' => 'คุณใหม่',
            'customer_phone' => '095-555-6666',
            'starting_points' => 2,
        ])->assertRedirect(route('admin.users.loyalty'));

        $this->post('/admin/users/register-member?_sc=' . $trust->slug, [
            'customer_name' => 'ซ้ำ',
            'customer_phone' => '0955556666',
        ])->assertSessionHasErrors('customer_phone');

        TenantDatabaseManager::runOnStore($trust, function () {
            $m = CustomerReward::where('customer_phone', '0955556666')->firstOrFail();
            $this->assertSame('คุณใหม่', $m->customer_name);
            $this->assertSame(2, (int) $m->points);
        });
    }

    public function test_standalone_accounting_kit_tab_renders_only_for_trust_store_left_of_access_tab(): void
    {
        $users = $this->seedCoreUsers();

        // 1. All 7 unmodified exported kit files exist in public/vendor/mala-finance-kit
        foreach ([
            'index.html',
            'mala-finance.css',
            'mala-finance-data.js',
            'mala-pos-finance.js',
            'mala-overview.js',
            'mala-accounting.js',
            'README.md',
        ] as $kitFile) {
            $this->assertFileExists(public_path('vendor/mala-finance-kit/' . $kitFile));
        }

        // 2. Primary store MUST NOT show จัดการบัญชี tab and blocks /admin/accounting
        $this->actingAs($users['root'])
            ->get(route('pos.index'))
            ->assertOk()
            ->assertDontSee('id="nav-tab-accounting"', false);

        $this->actingAs($users['root'])
            ->get('/admin/accounting')
            ->assertStatus(403);

        $this->actingAs($users['root'])->get('/mystore')->assertOk();
        $primary = MyStore::where('is_primary', true)->firstOrFail();

        // 3. Provision a Trust store and a separate non-Trust store
        $this->actingAs($users['root'])->postJson('/mystore/stores', [
            'source_store_id' => $primary->id,
            'name' => 'TRUST.',
            'short_name' => 'TRUST.',
            'slug' => 'trust-acct-only',
            'store_admin_email' => 'owner@trustacct.com',
            'store_admin_password' => 'TrustPass123!',
            'business_type' => 'คาเฟ่ & บิสโทร',
        ])->assertCreated();

        $this->actingAs($users['root'])->postJson('/mystore/stores', [
            'source_store_id' => $primary->id,
            'name' => 'Other Ramen',
            'short_name' => 'RAMEN',
            'slug' => 'other-ramen-check',
            'store_admin_email' => 'owner@ramen.com',
            'store_admin_password' => 'RamenPass123!',
            'business_type' => 'ราเมง',
        ])->assertCreated();

        $trust = MyStore::where('slug', 'trust-acct-only')->firstOrFail();
        $other = MyStore::where('slug', 'other-ramen-check')->firstOrFail();

        // Non-Trust cloned store does not see จัดการบัญชี
        $this->get('/pos?_sc=' . $other->slug)
            ->assertOk()
            ->assertDontSee('id="nav-tab-accounting"', false);
        $this->get('/admin/accounting?_sc=' . $other->slug)
            ->assertStatus(403);

        // Trust store sees จัดการบัญชี right to the left of การเข้าถึง and renders unmodified kit iframe
        $accountingRes = $this->get('/admin/accounting?_sc=' . $trust->slug);
        $accountingRes->assertOk()
            ->assertSee('id="nav-tab-accounting"', false)
            ->assertSee('จัดการบัญชี')
            ->assertSee('vendor/mala-finance-kit/index.html', false);

        $html = $accountingRes->getContent();
        $acctPos = strpos($html, 'id="nav-tab-accounting"');
        $usersPos = strpos($html, 'id="nav-tab-users"');
        $accessPos = strpos($html, 'href="' . route('admin.access.index'));
        $this->assertNotFalse($acctPos);
        $this->assertNotFalse($usersPos);
        $this->assertNotFalse($accessPos);
        $this->assertTrue($usersPos < $acctPos && $acctPos < $accessPos);

        // Compact 2-level scaling & 5% side margins applied cleanly in CSS
        $kitCss = file_get_contents(public_path('vendor/mala-finance-kit/mala-finance.css'));
        $this->assertStringContainsString('zoom: 0.85;', $kitCss);
        $this->assertStringContainsString('padding: 14px 5% 32px !important;', $kitCss);
    }

    public function test_trust_employees_page_uses_50_50_split_monochrome_theme_compact_5pct_margins_and_cafe_copy(): void
    {
        $users = $this->seedCoreUsers();
        $this->actingAs($users['root'])->get('/mystore')->assertOk();
        $primary = MyStore::where('is_primary', true)->firstOrFail();

        $this->actingAs($users['root'])->postJson('/mystore/stores', [
            'source_store_id' => $primary->id,
            'name' => 'TAWARUT',
            'short_name' => 'TRUST.',
            'slug' => 'trust-emp-layout',
            'tagline' => 'Specialty Coffee & Bistro',
            'store_admin_email' => 'owner@trustemp.com',
            'store_admin_password' => 'TrustPass123!',
            'business_type' => 'คาเฟ่ & บิสโทร',
        ])->assertCreated();

        $trust = MyStore::where('slug', 'trust-emp-layout')->firstOrFail();

        $res = $this->get('/admin/employees?_sc=' . $trust->slug);
        $res->assertOk()
            ->assertSee('emp-page-outer')
            ->assertSee('emp-page-inner')
            ->assertSee('emp-modal-scale')
            ->assertSee('padding: 14px 5% 32px;', false)
            ->assertSee('zoom: 0.85;', false)
            ->assertSee('ระบบจัดการพนักงาน • TAWARUT')
            ->assertSee('พิกัดTRUST.:')
            ->assertSee('เช็คอินได้เฉพาะในเขตร้าน')
            ->assertSee('ภาพถ่ายสแกนหน้าบันทึกเวลา')
            ->assertSee('ภาพรวมพนักงาน')
            ->assertSee('สรุปยอดเงินเดือน')
            ->assertDontSee('ร้านหม่าล่าสตรีท')
            ->assertDontSee('Mala Restaurant')
            ->assertDontSee('พิกัดร้านหม่าล่า:');

        // Typography scaled up 2-3 levels by importance using distinct light, medium/semibold & black weights
        $res->assertSee('text-xl sm:text-2xl lg:text-[26px] font-black', false)
            ->assertSee('text-2xl sm:text-[32px] font-black', false)
            ->assertSee('text-[13.5px] sm:text-sm whitespace-nowrap', false)
            ->assertSee('font-light', false)
            ->assertSee('font-medium', false)
            ->assertSee('font-extrabold', false);

        // Verify left-half order: เช็คอินได้เฉพาะในเขตร้าน -> ภาพถ่ายสแกนหน้าบันทึกเวลา -> Right Half ภาพรวมพนักงาน
        $html = $res->getContent();
        $geofencePos = strpos($html, 'เช็คอินได้เฉพาะในเขตร้าน');
        $photosPos = strpos($html, 'ภาพถ่ายสแกนหน้าบันทึกเวลา');
        $overviewPos = strpos($html, 'id="tab-pane-overview"');
        $this->assertNotFalse($geofencePos);
        $this->assertNotFalse($photosPos);
        $this->assertNotFalse($overviewPos);
        $this->assertTrue($geofencePos < $photosPos && $photosPos < $overviewPos);
    }

    public function test_trust_accounting_kit_is_single_store_pulls_cafe_categories_and_persists_add_delete(): void
    {
        $users = $this->seedCoreUsers();
        $this->actingAs($users['root'])->get('/mystore')->assertOk();
        $primary = MyStore::where('is_primary', true)->firstOrFail();

        $this->actingAs($users['root'])->postJson('/mystore/stores', [
            'source_store_id' => $primary->id,
            'name' => 'TRUST.',
            'short_name' => 'TRUST.',
            'slug' => 'trust-acct-cats',
            'store_admin_email' => 'owner@trustcats.com',
            'store_admin_password' => 'TrustPass123!',
            'business_type' => 'คาเฟ่ & บิสโทร',
        ])->assertCreated();

        $this->actingAs($users['root'])->postJson('/mystore/stores', [
            'source_store_id' => $primary->id,
            'name' => 'Other Ramen Store',
            'short_name' => 'RAMEN2',
            'slug' => 'other-ramen-cats',
            'store_admin_email' => 'owner@ramencats.com',
            'store_admin_password' => 'RamenPass123!',
            'business_type' => 'ราเมง',
        ])->assertCreated();

        $trust = MyStore::where('slug', 'trust-acct-cats')->firstOrFail();
        $other = MyStore::where('slug', 'other-ramen-cats')->firstOrFail();

        // Non-Trust cloned store cannot save accounting categories
        $this->postJson('/admin/accounting/categories?_sc=' . $other->slug, [
            'action' => 'add',
            'name' => 'ของปลอม',
            'dir' => 'out',
        ])->assertStatus(403);

        // Seed Trust RawMaterials (ingredients + containers) & Expense fixed cost inside Trust tenant DB
        TenantDatabaseManager::runOnStore($trust, function () {
            RawMaterial::create([
                'name' => 'เมล็ดกาแฟเอธิโอเปียคั่วกลาง',
                'material_group' => 'ingredients',
                'latest_cost_price' => 590,
            ]);
            RawMaterial::create([
                'name' => 'แก้วไบโอ 16 ออนซ์',
                'material_group' => 'containers',
                'latest_cost_price' => 180,
            ]);
            Expense::create([
                'title' => 'ค่าเช่าเครื่องชง Espresso',
                'type' => 'fixed_cost',
                'category' => 'rent',
                'amount' => 4500,
                'expense_date' => now()->toDateString(),
            ]);
        });

        // 1. Load /admin/accounting in Trust context -> verifies single store + pulled Trust categories
        $res = $this->get('/admin/accounting?_sc=' . $trust->slug);
        $res->assertOk()
            ->assertSee('__MALA_TRUST_KIT_BOOT__', false)
            ->assertDontSee('สาขายะลา')
            ->assertDontSee('สาขาปัตตานี');

        $html = $res->getContent();
        preg_match('/window\.__MALA_TRUST_KIT_BOOT__\s*=\s*(\{.*?\});/s', $html, $matches);
        $this->assertNotEmpty($matches[1] ?? '');
        $boot = json_decode($matches[1], true);
        $this->assertIsArray($boot);
        $this->assertTrue($boot['singleStore'] ?? false);
        $this->assertCount(1, $boot['branches'] ?? []);
        $this->assertSame('TRUST.', $boot['branches'][0]['name'] ?? '');

        $catsByName = collect($boot['categories'] ?? [])->keyBy('name');
        $this->assertSame('ingredients', $catsByName['เมล็ดกาแฟเอธิโอเปียคั่วกลาง']['group'] ?? null);
        $this->assertSame('stock', $catsByName['เมล็ดกาแฟเอธิโอเปียคั่วกลาง']['source'] ?? null);
        $this->assertSame('packaging', $catsByName['แก้วไบโอ 16 ออนซ์']['group'] ?? null);
        $this->assertSame('stock', $catsByName['แก้วไบโอ 16 ออนซ์']['source'] ?? null);
        $this->assertSame('fixed_cost', $catsByName['ค่าเช่าเครื่องชง Espresso']['group'] ?? null);
        $this->assertSame('in', $catsByName['ยอดขายหน้าร้าน (POS)']['dir'] ?? null);

        // 2. Add new custom category via endpoint (BOTTOM "สร้างเพื่อเพิ่มรายการ" popup)
        $addRes = $this->postJson('/admin/accounting/categories?_sc=' . $trust->slug, [
            'action' => 'add',
            'name' => 'ไซรัปเฮเซลนัทพรีเมียม',
            'dir' => 'out',
            'group' => 'ingredients',
        ]);
        $addRes->assertOk()->assertJsonPath('success', true);
        $addedNames = collect($addRes->json('categories'))->pluck('name')->all();
        $this->assertContains('ไซรัปเฮเซลนัทพรีเมียม', $addedNames);

        // Reload page -> custom item persists
        $reloadAddRes = $this->get('/admin/accounting?_sc=' . $trust->slug);
        $reloadAddRes->assertOk()->assertSee('ไซรัปเฮเซลนัทพรีเมียม', false);

        // 3. Delete custom category & a default option via endpoint (3-dots popup)
        $delCustom = $this->postJson('/admin/accounting/categories?_sc=' . $trust->slug, [
            'action' => 'delete',
            'name' => 'ไซรัปเฮเซลนัทพรีเมียม',
        ]);
        $delCustom->assertOk()->assertJsonPath('success', true);
        $this->assertNotContains('ไซรัปเฮเซลนัทพรีเมียม', collect($delCustom->json('categories'))->pluck('name')->all());

        $delDefault = $this->postJson('/admin/accounting/categories?_sc=' . $trust->slug, [
            'action' => 'delete',
            'name' => 'OT',
        ]);
        $delDefault->assertOk()->assertJsonPath('success', true);
        $this->assertNotContains('OT', collect($delDefault->json('categories'))->pluck('name')->all());

        // Reload page -> deletions persist in active categories
        $reloadDelRes = $this->get('/admin/accounting?_sc=' . $trust->slug);
        $reloadDelRes->assertOk();
        preg_match('/window\.__MALA_TRUST_KIT_BOOT__\s*=\s*(\{.*?\});/s', $reloadDelRes->getContent(), $reloadMatches);
        $reloadedBoot = json_decode($reloadMatches[1] ?? '{}', true);
        $reloadedNames = collect($reloadedBoot['categories'] ?? [])->pluck('name')->all();
        $this->assertNotContains('ไซรัปเฮเซลนัทพรีเมียม', $reloadedNames);
        $this->assertNotContains('OT', $reloadedNames);

        // 4. Verify kit assets removed 2-branch split & camera defaults while adding interactive UI
        $posJs = file_get_contents(public_path('vendor/mala-finance-kit/mala-pos-finance.js'));
        $dataJs = file_get_contents(public_path('vendor/mala-finance-kit/mala-finance-data.js'));
        $acctJs = file_get_contents(public_path('vendor/mala-finance-kit/mala-accounting.js'));
        $this->assertStringNotContainsString('แยก 2 สาขา', $posJs);
        $this->assertStringNotContainsString('สาขายะลา', $posJs);
        $this->assertStringNotContainsString('สาขาปัตตานี', $posJs);
        $this->assertStringNotContainsString('บริการ - เช่าอุปกรณ์', $posJs);
        $this->assertStringContainsString('สร้างเพื่อเพิ่มรายการ', $posJs);
        $this->assertStringContainsString('bi-three-dots-vertical', $posJs);
        $this->assertStringContainsString('data-cat-confirm-delete', $posJs);
        $this->assertStringContainsString('setTrustBoot', $dataJs);
        $this->assertStringContainsString('ยอดขายและรายรับร้านกาแฟ', $acctJs);
    }

    public function test_trust_accounting_kit_syncs_pos_online_delivery_orders_expenses_and_persists_manual_entries(): void
    {
        $users = $this->seedCoreUsers();
        $this->actingAs($users['root'])->get('/mystore')->assertOk();
        $primary = MyStore::where('is_primary', true)->firstOrFail();

        $this->actingAs($users['root'])->postJson('/mystore/stores', [
            'source_store_id' => $primary->id,
            'name' => 'TRUST.',
            'short_name' => 'TRUST.',
            'slug' => 'trust-live-sync',
            'store_admin_email' => 'owner@trustsync.com',
            'store_admin_password' => 'TrustPass123!',
            'business_type' => 'คาเฟ่ & บิสโทร',
        ])->assertCreated();

        $trust = MyStore::where('slug', 'trust-live-sync')->firstOrFail();

        $product = TenantDatabaseManager::runOnStore($trust, function () {
            return Product::firstOrFail();
        });

        // 1. Place a POS Split Order (Cash + Transfer) in Trust
        $posRes = $this->actingAs($users['root'])->postJson('/pos/order?_sc=' . $trust->slug, [
            'items' => [[
                'product_id' => $product->id,
                'quantity' => 2,
                'cooking_type' => 'grill',
                'spiciness_level' => 'none',
            ]],
            'cash_amount' => 50,
            'transfer_amount' => ($product->price_per_stick * 2) - 50,
            'customer_name' => 'คุณต้น',
            'fulfillment_mode' => 'pos',
        ]);
        $posRes->assertOk()->assertJsonPath('success', true);
        $posOrderNo = $posRes->json('order.order_no');

        // 2. Place a Customer Online Order (รับที่ร้าน / เงินสด) from /order (Image 3)
        $onlPaidRes = $this->postJson('/order/submit?_sc=' . $trust->slug, [
            'customer_name' => 'คุณแพรวออนไลน์',
            'customer_phone' => '0812223344',
            'pickup_time' => 'รับที่ร้าน',
            'items' => [[
                'product_id' => $product->id,
                'quantity' => 1,
            ]],
            'payment_method' => 'cash',
        ]);
        $onlPaidRes->assertOk()->assertJsonPath('success', true);
        $onlinePaidNo = $onlPaidRes->json('order_no');

        // 3. Place an Awaiting PromptPay Online Order (unpaid -> should sync with isUnpaidPending = true, excludeFromTotals = true)
        $onlPendingRes = $this->postJson('/order/submit?_sc=' . $trust->slug, [
            'customer_name' => 'คุณกิ๊บคิวอาร์',
            'customer_phone' => '0897776655',
            'pickup_time' => 'สั่งเดลิเวอรี่ (ส่งที่บ้าน)',
            'items' => [[
                'product_id' => $product->id,
                'quantity' => 1,
            ]],
            'payment_method' => 'promptpay',
            'awaiting_payment' => true,
        ]);
        $onlPendingRes->assertOk()->assertJsonPath('success', true);
        $onlinePendingNo = $onlPendingRes->json('order_no');

        // Seed Expense & Receipt inside Trust tenant DB
        TenantDatabaseManager::runOnStore($trust, function () {
            Expense::create([
                'title' => 'ค่าเช่าพื้นที่ร้าน',
                'type' => 'fixed_cost',
                'category' => 'rent',
                'amount' => 3000,
                'expense_date' => now()->toDateString(),
            ]);
            Receipt::create([
                'receipt_no' => 'RC-001',
                'vendor_name' => 'Makro Coffee Supply',
                'purchase_date' => now()->toDateString(),
                'total_amount' => 950,
                'status' => 'completed',
            ]);
        });

        // 4. Load /admin/accounting -> boot includes real POS, Online, Expense, and Receipt rows (NO mock TX-TRUST-!)
        $acctPage = $this->actingAs($users['root'])->get('/admin/accounting?_sc=' . $trust->slug);
        $acctPage->assertOk();
        preg_match('/window\.__MALA_TRUST_KIT_BOOT__\s*=\s*(\{.*?\});/s', $acctPage->getContent(), $matches);
        $boot = json_decode($matches[1] ?? '{}', true);
        $syncData = $boot['syncData'] ?? [];

        $this->assertTrue($syncData['_fromLiveDbSync'] ?? false);
        $this->assertNotEmpty($boot['syncUrl'] ?? '');
        $this->assertNotEmpty($boot['saveEntriesUrl'] ?? '');
        $this->assertNotEmpty($boot['saveCashStateUrl'] ?? '');

        $txById = collect($syncData['accounting'] ?? [])->keyBy('id');
        $this->assertNull($txById['TX-TRUST-T01'] ?? null);

        $posTx = $txById['TX-POS-' . $posOrderNo] ?? null;
        $this->assertNotNull($posTx);
        $this->assertSame('split', $posTx['method']);
        $this->assertSame('ขายหน้าร้าน POS', $posTx['sourceLabel']);
        $this->assertFalse($posTx['excludeFromTotals']);

        $onlPaidTx = $txById['TX-ONL-' . $onlinePaidNo] ?? null;
        $this->assertNotNull($onlPaidTx);
        $this->assertSame('ยอดขายออนไลน์ (รับหน้าร้าน)', $onlPaidTx['category']);
        $this->assertSame('online_order', $onlPaidTx['sourceType']);
        $this->assertFalse($onlPaidTx['excludeFromTotals']);

        $onlPendingTx = $txById['TX-ONL-' . $onlinePendingNo] ?? null;
        $this->assertNotNull($onlPendingTx);
        $this->assertTrue($onlPendingTx['isUnpaidPending']);
        $this->assertTrue($onlPendingTx['excludeFromTotals']);

        $this->assertTrue($txById->keys()->contains(fn ($k) => str_starts_with((string) $k, 'EXP-')));
        $this->assertTrue($txById->keys()->contains(fn ($k) => str_starts_with((string) $k, 'RCP-')));

        // 5. Polling version check: unchanged returns true, then detects new POS order immediately
        $v1 = $syncData['version'] ?? '';
        $this->actingAs($users['root'])
            ->getJson('/admin/accounting/sync?_sc=' . $trust->slug . '&version=' . urlencode($v1))
            ->assertOk()
            ->assertJsonPath('unchanged', true);

        $posRes2 = $this->actingAs($users['root'])->postJson('/pos/order?_sc=' . $trust->slug, [
            'items' => [[
                'product_id' => $product->id,
                'quantity' => 1,
                'cooking_type' => 'grill',
                'spiciness_level' => 'none',
            ]],
            'payment_method' => 'cash',
            'customer_name' => 'ลูกค้าคนที่สอง',
        ]);
        $posRes2->assertOk();
        $secondOrderNo = $posRes2->json('order.order_no');

        $pollChanged = $this->actingAs($users['root'])
            ->getJson('/admin/accounting/sync?_sc=' . $trust->slug . '&version=' . urlencode($v1))
            ->assertOk()
            ->assertJsonPath('unchanged', false);
        $this->assertNotNull(collect($pollChanged->json('syncData.accounting'))->firstWhere('id', 'TX-POS-' . $secondOrderNo));

        // 6. Save manual entry & cash drawer state into Trust DB
        $this->actingAs($users['root'])->postJson('/admin/accounting/entries?_sc=' . $trust->slug, [
            'action' => 'upsert',
            'entry' => [
                'id' => 'MAN-TEST-1',
                'date' => now()->toDateString(),
                'type' => 'expense',
                'category' => 'ซื้อพาชนะ / บรรจุภัณฑ์ (รวม)',
                'description' => 'ซื้อหลอดกระดาษ 10 แพ็ค',
                'amount' => 240,
                'method' => 'cash',
            ],
        ])->assertOk()->assertJsonPath('success', true);

        $this->actingAs($users['root'])->postJson('/admin/accounting/cash-state?_sc=' . $trust->slug, [
            'key' => 'pos_daily_cash_records',
            'records' => [[
                'id' => 'dc_trust_today',
                'date' => now()->toDateString(),
                'actualCash' => 1500,
            ]],
        ])->assertOk()->assertJsonPath('success', true);

        $freshSync = $this->actingAs($users['root'])
            ->getJson('/admin/accounting/sync?_sc=' . $trust->slug)
            ->assertOk();
        $this->assertNotNull(collect($freshSync->json('syncData.accounting'))->firstWhere('id', 'MAN-TEST-1'));
        $this->assertCount(1, $freshSync->json('syncData.dailyCash'));

        // 7. Verify single-store UI removed branch selector in รายการล่าสุด & Tab 4 branch tabs
        $posJs = file_get_contents(public_path('vendor/mala-finance-kit/mala-pos-finance.js'));
        $acctJs = file_get_contents(public_path('vendor/mala-finance-kit/mala-accounting.js'));
        $this->assertStringContainsString('(!isSingleStore && branches && branches.length > 1 && setActiveId)', $posJs);
        $this->assertStringNotContainsString('เช่าหน้าร้าน', $posJs);
        $this->assertStringNotContainsString('บิลเช่าอุปกรณ์', $posJs);
        $this->assertStringContainsString("tabsEl.style.display = 'none';", $acctJs);
    }

    public function test_trust_pos_and_pos2_hero_banner_uses_dark_gray_gradient_black_switch_and_unclipped_menu(): void
    {
        $users = $this->seedCoreUsers();
        $this->actingAs($users['root'])->get('/mystore')->assertOk();
        $primary = MyStore::where('is_primary', true)->firstOrFail();

        $this->actingAs($users['root'])->postJson('/mystore/stores', [
            'source_store_id' => $primary->id,
            'name' => 'TRUST.',
            'short_name' => 'TRUST.',
            'slug' => 'trust-hero-ui',
            'store_admin_email' => 'owner@trustheroui.com',
            'store_admin_password' => 'TrustPass123!',
            'business_type' => 'คาเฟ่ & บิสโทร',
        ])->assertCreated();

        $trust = MyStore::where('slug', 'trust-hero-ui')->firstOrFail();

        // 1. Primary Mala Store preserves maroon #3D0307 banner while fixing overflow clipping
        foreach (['/pos', '/pos/2'] as $primaryRoute) {
            $primaryHtml = $this->actingAs($users['root'])->get($primaryRoute)->assertOk()->getContent();
            $this->assertStringContainsString('id="pos-hero-banner-section"', $primaryHtml);
            $this->assertStringContainsString('class="relative z-40 rounded-[22px] shadow-md border border-[#5A080C] bg-[#3D0307] p-3 sm:p-4"', $primaryHtml);
            $this->assertStringContainsString('document.body.appendChild(menu)', $primaryHtml);
            $this->assertStringContainsString('positionPosMasterSettingsMenu()', $primaryHtml);
        }

        // 2. Trust POS & POS 2 render black-to-gray gradient banner, black switch card, green/red switch states, and unclipped menu
        foreach (['/pos?_sc=' . $trust->slug, '/pos/2?_sc=' . $trust->slug] as $trustRoute) {
            $trustHtml = $this->actingAs($users['root'])->get($trustRoute)->assertOk()->getContent();
            $this->assertStringContainsString('id="pos-hero-banner-section"', $trustHtml);
            $this->assertStringContainsString('class="relative z-40 rounded-[22px] shadow-md border border-neutral-800 p-3 sm:p-4"', $trustHtml);
            $this->assertStringContainsString('linear-gradient(90deg, #09090b 0%, #52525b 100%)', $trustHtml);
            $this->assertStringContainsString('bg-[#090a0f]/95 border-white/15 shadow-black/40', $trustHtml);
            $this->assertStringContainsString('bg-[#22c55e]', $trustHtml);
            $this->assertStringContainsString('bg-[#ef4444]', $trustHtml);
            $this->assertStringContainsString('document.body.appendChild(menu)', $trustHtml);
            $this->assertStringContainsString('positionPosMasterSettingsMenu()', $trustHtml);
        }
    }

    public function test_trust_online_storefront_logo_not_clipped_and_metrics_row_centered(): void
    {
        $users = $this->seedCoreUsers();
        $this->actingAs($users['root'])->get('/mystore')->assertOk();
        $primary = MyStore::where('is_primary', true)->firstOrFail();

        $this->actingAs($users['root'])->postJson('/mystore/stores', [
            'source_store_id' => $primary->id,
            'name' => 'TRUST.',
            'short_name' => 'TRUST.',
            'slug' => 'trust-storefront-ui',
            'store_admin_email' => 'owner@truststorefront.com',
            'store_admin_password' => 'TrustPass123!',
            'business_type' => 'คาเฟ่ & บิสโทร',
            'logo_url' => 'https://example.com/trust-logo.png',
        ])->assertCreated();

        $trust = MyStore::where('slug', 'trust-storefront-ui')->firstOrFail();

        // 1. Trust storefront removes overflow-hidden on header section, uses bg-black + object-contain on logo, and centers metrics row
        $trustOrderHtml = $this->get('/order?_sc=' . $trust->slug)->assertOk()->getContent();
        $this->assertStringContainsString('<section class="relative z-10 -mt-6 bg-white rounded-t-[28px] px-3.5 pt-3 pb-2.5 shadow-sm">', $trustOrderHtml);
        $this->assertStringContainsString('class="relative z-20 w-[78px] h-[78px] rounded-[20px] border-[3px] border-white shadow-md overflow-hidden shrink-0 -mt-5 bg-black"', $trustOrderHtml);
        $this->assertStringContainsString('class="w-full h-full object-contain p-1 transition-all duration-150"', $trustOrderHtml);
        $this->assertStringContainsString('id="online-store-metrics-row"', $trustOrderHtml);
        $this->assertStringContainsString('w-full flex items-center justify-center flex-wrap', $trustOrderHtml);
        $this->assertStringContainsString('(รีวิวร้าน)', $trustOrderHtml);
        $this->assertStringContainsString('ส่งเร็ว ~15–20 นาที', $trustOrderHtml);
        $this->assertStringContainsString('ข้อมูลร้าน', $trustOrderHtml);

        // 2. Primary storefront also removes overflow-hidden clipping and keeps object-cover on #900000 badge
        $primaryOrderHtml = $this->get('/order')->assertOk()->getContent();
        $this->assertStringContainsString('<section class="relative z-10 -mt-6 bg-white rounded-t-[28px] px-3.5 pt-3 pb-2.5 shadow-sm">', $primaryOrderHtml);
        $this->assertStringContainsString('class="relative z-20 w-[78px] h-[78px] rounded-[20px] border-[3px] border-white shadow-md overflow-hidden shrink-0 -mt-5 bg-[#900000]"', $primaryOrderHtml);
        $this->assertStringContainsString('class="w-full h-full object-cover transition-all duration-150"', $primaryOrderHtml);
        $this->assertStringContainsString('id="online-store-metrics-row"', $primaryOrderHtml);

        // 3. Navbar & Store Login use object-contain for Trust logo_url
        $loginHtml = $this->get('/s/' . $trust->slug . '/login')->assertOk()->getContent();
        $this->assertStringContainsString('object-contain bg-black p-1', $loginHtml);

        $dashboardHtml = $this->actingAs($users['root'])->get('/admin?_sc=' . $trust->slug)->assertOk()->getContent();
        $this->assertStringContainsString('id="app-navbar-store-logo"', $dashboardHtml);
        $this->assertStringContainsString('object-contain p-0.5', $dashboardHtml);

        // 4. Customer Chat header loyalty button matches /order gift SVG + wiggle animation
        $trustChatHtml = $this->get('/order/chat?_sc=' . $trust->slug)->assertOk()->getContent();
        $this->assertStringContainsString('id="btn-chat-loyalty-gift"', $trustChatHtml);
        $this->assertStringContainsString('@keyframes gift-wiggle', $trustChatHtml);
        $this->assertStringContainsString('animate-gift-wiggle', $trustChatHtml);
        $this->assertStringContainsString('M20 7h-2.087A3.989', $trustChatHtml);
        $this->assertStringContainsString('w-4 h-4 text-[#0F172A] shrink-0 animate-gift-wiggle', $trustChatHtml);

        $primaryChatHtml = $this->get('/order/chat')->assertOk()->getContent();
        $this->assertStringContainsString('id="btn-chat-loyalty-gift"', $primaryChatHtml);
        $this->assertStringContainsString('w-4 h-4 text-[#D90012] shrink-0 animate-gift-wiggle', $primaryChatHtml);
    }

    public function test_trust_accounting_kit_syncs_all_order_statuses_with_cafe_order_modal_and_no_rental_copy(): void
    {
        $users = $this->seedCoreUsers();
        $this->actingAs($users['root'])->get('/mystore')->assertOk();
        $primary = MyStore::where('is_primary', true)->firstOrFail();

        $this->actingAs($users['root'])->postJson('/mystore/stores', [
            'source_store_id' => $primary->id,
            'name' => 'TRUST.',
            'short_name' => 'TRUST.',
            'slug' => 'trust-all-statuses',
            'store_admin_email' => 'owner@trustallstatuses.com',
            'store_admin_password' => 'TrustPass123!',
            'business_type' => 'คาเฟ่ & บิสโทร',
        ])->assertCreated();

        $trust = MyStore::where('slug', 'trust-all-statuses')->firstOrFail();

        // Seed orders covering every status: unpaid completed, cooking unpaid, paid completed, cancelled, and refunded
        TenantDatabaseManager::runOnStore($trust, function () {
            $product = Product::with('category')->firstOrFail();

            $makeOrder = function (string $no, string $queue, string $status, string $payStatus, string $opt = 'เย็น (Iced) · หวานปกติ (100%)') use ($product) {
                $ord = \App\Models\Order::create([
                    'order_no' => $no,
                    'queue_number' => $queue,
                    'order_type' => 'online',
                    'customer_name' => 'nana',
                    'customer_phone' => '0819998888',
                    'pickup_time' => 'รับที่ร้าน',
                    'status' => $status,
                    'payment_method' => 'promptpay',
                    'payment_status' => $payStatus,
                    'subtotal' => 210,
                    'total_amount' => 210,
                ]);
                \App\Models\OrderItem::create([
                    'order_id' => $ord->id,
                    'product_id' => $product->id,
                    'product_name' => 'เอสเปรสโซ่เย็น (Iced Espresso TRUST)',
                    'quantity_sticks' => 1,
                    'unit_price' => 65,
                    'subtotal' => 210,
                    'special_instructions' => $opt,
                ]);
                return $ord;
            };

            $makeOrder('MS-ONL-UNPAID-DONE', 'G01', 'completed', 'unpaid');
            $makeOrder('MS-ONL-COOKING-UNPAID', 'G02', 'cooking', 'unpaid');
            $makeOrder('MS-ONL-PAID-DONE', 'G03', 'completed', 'paid');
            $makeOrder('MS-ONL-CANCELLED', 'G04', 'cancelled', 'unpaid');
            $makeOrder('MS-ONL-REFUNDED', 'G05', 'completed', 'refunded');
        });

        $syncRes = $this->actingAs($users['root'])
            ->getJson('/admin/accounting/sync?_sc=' . $trust->slug)
            ->assertOk();

        $ordersById = collect($syncRes->json('syncData.orders'))->keyBy('id');
        $txById = collect($syncRes->json('syncData.accounting'))->keyBy('id');

        // 1. Every order across ALL statuses is present in orders & accounting with rich metadata
        $this->assertNotNull($ordersById['MS-ONL-UNPAID-DONE'] ?? null);
        $this->assertSame('completed', $ordersById['MS-ONL-UNPAID-DONE']['orderStatus']);
        $this->assertSame('ส่งมอบเรียบร้อยแล้ว', $ordersById['MS-ONL-UNPAID-DONE']['orderStatusLabel']);
        $this->assertSame('unpaid', $ordersById['MS-ONL-UNPAID-DONE']['paymentStatus']);
        $this->assertSame('ยังไม่ชำระ', $ordersById['MS-ONL-UNPAID-DONE']['paymentStatusLabel']);
        $this->assertSame('G01', $ordersById['MS-ONL-UNPAID-DONE']['queueNumber']);
        $this->assertSame('เย็น (Iced) · หวานปกติ (100%)', $ordersById['MS-ONL-UNPAID-DONE']['items'][0]['options']);
        $this->assertStringContainsString('/order/track/MS-ONL-UNPAID-DONE', $ordersById['MS-ONL-UNPAID-DONE']['trackUrl']);
        $this->assertTrue($txById['TX-ONL-MS-ONL-UNPAID-DONE']['isUnpaidPending']);
        $this->assertTrue($txById['TX-ONL-MS-ONL-UNPAID-DONE']['excludeFromTotals']);

        $this->assertNotNull($ordersById['MS-ONL-COOKING-UNPAID'] ?? null);
        $this->assertSame('กำลังชง / เตรียมเมนู', $ordersById['MS-ONL-COOKING-UNPAID']['orderStatusLabel']);

        $this->assertNotNull($ordersById['MS-ONL-PAID-DONE'] ?? null);
        $this->assertSame('ชำระเงินแล้ว', $ordersById['MS-ONL-PAID-DONE']['paymentStatusLabel']);
        $this->assertFalse($txById['TX-ONL-MS-ONL-PAID-DONE']['isUnpaidPending']);
        $this->assertFalse($txById['TX-ONL-MS-ONL-PAID-DONE']['excludeFromTotals']);

        $this->assertNotNull($ordersById['MS-ONL-CANCELLED'] ?? null);
        $this->assertTrue($ordersById['MS-ONL-CANCELLED']['isCancelled']);
        $this->assertTrue($txById['TX-ONL-MS-ONL-CANCELLED']['isCancelledOrder']);
        $this->assertTrue($txById['TX-ONL-MS-ONL-CANCELLED']['excludeFromTotals']);

        $this->assertNotNull($ordersById['MS-ONL-REFUNDED'] ?? null);
        $this->assertTrue($ordersById['MS-ONL-REFUNDED']['isRefunded']);
        $this->assertSame('คืนเงินแล้ว', $ordersById['MS-ONL-REFUNDED']['paymentStatusLabel']);
        $this->assertTrue($txById['TX-ONL-MS-ONL-REFUNDED']['isCancelledOrder']);
        $this->assertTrue($txById['TX-ONL-MS-ONL-REFUNDED']['excludeFromTotals']);

        // 2. Paying the unpaid order flips syncVersion immediately and clears isUnpaidPending / excludeFromTotals
        $vBefore = (string) $syncRes->json('version');
        TenantDatabaseManager::runOnStore($trust, function () {
            \App\Models\Order::where('order_no', 'MS-ONL-UNPAID-DONE')->update([
                'payment_status' => 'paid',
                'paid_at' => now(),
            ]);
        });
        $resAfter = $this->actingAs($users['root'])
            ->getJson('/admin/accounting/sync?_sc=' . $trust->slug . '&version=' . urlencode($vBefore))
            ->assertOk()
            ->assertJsonPath('unchanged', false);
        $updatedTx = collect($resAfter->json('syncData.accounting'))->firstWhere('id', 'TX-ONL-MS-ONL-UNPAID-DONE');
        $this->assertFalse($updatedTx['isUnpaidPending']);
        $this->assertFalse($updatedTx['excludeFromTotals']);

        // 3. Kit static assets use café order wording, เปิดดูออร์เดอร์ button, and live Order Detail modal with zero rental copy
        $posJs = file_get_contents(public_path('vendor/mala-finance-kit/mala-pos-finance.js'));
        $dataJs = file_get_contents(public_path('vendor/mala-finance-kit/mala-finance-data.js'));
        $indexHtml = file_get_contents(public_path('vendor/mala-finance-kit/index.html'));
        $ovJs = file_get_contents(public_path('vendor/mala-finance-kit/mala-overview.js'));

        $this->assertStringContainsString('เชื่อมโยงออร์เดอร์:', $posJs);
        $this->assertStringContainsString('เปิดดูออร์เดอร์', $posJs);
        $this->assertStringContainsString('cafe-order-detail-modal', $posJs);
        $this->assertStringContainsString('__openCafeOrderDetailModal', $posJs);
        $this->assertStringNotContainsString('เชื่อมโยงคิวเช่า', $posJs);
        $this->assertStringNotContainsString('เปิดดูคิวเช่า', $posJs);
        $this->assertStringNotContainsString('ผ่อนเช่าอุปกรณ์', $posJs);
        $this->assertStringNotContainsString('รายการเช่า', $indexHtml);
        $this->assertStringContainsString('เมนูกาแฟ', $indexHtml);
        $this->assertStringContainsString('__openCafeOrderDetailModal', $dataJs);
        $this->assertStringNotContainsString('ไม่มีรายการเช่าในช่วงเวลานี้', $ovJs);
    }

    public function test_trust_accounting_kit_treemap_capture_and_full_ledger_cash_sync_work_reliably(): void
    {
        $this->withoutVite();

        $users = $this->seedCoreUsers();
        $this->actingAs($users['root'])->get('/mystore')->assertOk();
        $primary = MyStore::where('is_primary', true)->firstOrFail();

        $slug = 'trust-treemap-' . \Illuminate\Support\Str::lower(\Illuminate\Support\Str::random(4));
        $this->actingAs($users['root'])->postJson('/mystore/stores', [
            'source_store_id' => $primary->id,
            'name' => 'TRUST.',
            'short_name' => 'TRUST.',
            'slug' => $slug,
            'store_admin_email' => 'owner@' . $slug . '.com',
            'store_admin_password' => 'TrustPass123!',
            'business_type' => 'คาเฟ่ & บิสโทร',
        ])->assertCreated();

        $trust = MyStore::where('slug', $slug)->firstOrFail();

        // Seed a DB expense to prove manual upsert_batch / delete_batch never clobber synced DB expenses
        TenantDatabaseManager::runOnStore($trust, function () {
            \App\Models\Expense::create([
                'title' => 'ค่านมสดสต็อกร้าน',
                'category' => 'ingredients',
                'type' => 'fixed_cost',
                'amount' => 450,
                'expense_date' => now('Asia/Bangkok')->toDateString(),
            ]);
        });

        // 1. Atomic batch upsert for cash-deposit linked transactions works without overwriting entries
        $batchRes = $this->actingAs($users['root'])
            ->postJson('/admin/accounting/entries?_sc=' . $trust->slug, [
                'action' => 'upsert_batch',
                'entries' => [
                    [
                        'id' => 'tx_dep_out_1700000100000',
                        'date' => now('Asia/Bangkok')->toDateString(),
                        'type' => 'expense',
                        'amount' => 500,
                        'description' => 'ขึ้นเงินโอน',
                        'category' => 'ขึ้นเงินโอน',
                        'method' => 'cash',
                        'isDeposit' => true,
                        'isInternalTransfer' => true,
                    ],
                    [
                        'id' => 'tx_dep_in_1700000100001',
                        'date' => now('Asia/Bangkok')->toDateString(),
                        'type' => 'income',
                        'amount' => 500,
                        'description' => 'ขึ้นเงินโอน (เข้าบัญชี)',
                        'category' => 'ขึ้นเงินโอน',
                        'method' => 'transfer',
                        'isDeposit' => true,
                        'isInternalTransfer' => true,
                    ],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $syncAccountingIds = collect($batchRes->json('syncData.accounting'))->pluck('id')->all();
        $this->assertContains('tx_dep_out_1700000100000', $syncAccountingIds);
        $this->assertContains('tx_dep_in_1700000100001', $syncAccountingIds);
        $this->assertNotEmpty(array_filter($syncAccountingIds, fn ($id) => str_starts_with((string) $id, 'EXP-')));

        // 2. Save daily cash count & cash deposit, then persist deleted cash ID and verify live sync excludes deleted item
        $vBeforeCash = (string) $batchRes->json('version');
        $cashSaveRes = $this->actingAs($users['root'])
            ->postJson('/admin/accounting/cash-state?_sc=' . $trust->slug, [
                'key' => 'pos_daily_cash_records',
                'records' => [[
                    'id' => 'dcr_2026-12-17_' . $trust->slug,
                    'date' => '2026-12-17',
                    'branchId' => $trust->slug,
                    'actualCash' => 1500,
                    'systemCash' => 1500,
                    'diff' => 0,
                ]],
            ])
            ->assertOk()
            ->assertJsonPath('success', true);
        $this->assertNotSame($vBeforeCash, (string) $cashSaveRes->json('version'));

        $this->actingAs($users['root'])
            ->postJson('/admin/accounting/cash-state?_sc=' . $trust->slug, [
                'key' => 'pos_cash_deposits',
                'records' => [[
                    'id' => 'dep_2026-12-17_1700000100000_' . $trust->slug,
                    'type' => 'deposit_transfer',
                    'date' => '2026-12-17',
                    'branchId' => $trust->slug,
                    'amount' => 500,
                    'netTransferAmount' => 500,
                ]],
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        // Deleting deposit ID removes it from live sync payload cleanly even if empty array sent next
        $this->actingAs($users['root'])
            ->postJson('/admin/accounting/cash-state?_sc=' . $trust->slug, [
                'key' => 'pos_deleted_cash_ids',
                'records' => ['dep_2026-12-17_1700000100000_' . $trust->slug],
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->actingAs($users['root'])
            ->postJson('/admin/accounting/cash-state?_sc=' . $trust->slug, [
                'key' => 'pos_cash_deposits',
                'records' => [],
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->actingAs($users['root'])
            ->postJson('/admin/accounting/entries?_sc=' . $trust->slug, [
                'action' => 'delete_batch',
                'entry_ids' => ['tx_dep_out_1700000100000', 'tx_dep_in_1700000100001'],
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $finalSync = $this->actingAs($users['root'])
            ->getJson('/admin/accounting/sync?_sc=' . $trust->slug)
            ->assertOk();

        $this->assertCount(1, $finalSync->json('syncData.dailyCash'));
        $this->assertCount(0, $finalSync->json('syncData.cashDeposits'));
        $this->assertContains('dep_2026-12-17_1700000100000_' . $trust->slug, $finalSync->json('syncData.deletedCashIds'));

        $finalIds = collect($finalSync->json('syncData.accounting'))->pluck('id')->all();
        $this->assertNotContains('tx_dep_out_1700000100000', $finalIds);
        $this->assertNotEmpty(array_filter($finalIds, fn ($id) => str_starts_with((string) $id, 'EXP-')));

        // 3. Kit JS assets include complete Café 4:3 Treemap engine, DateRangePicker, error boundary, and race-safe batch sync
        $posJs = file_get_contents(public_path('vendor/mala-finance-kit/mala-pos-finance.js'));
        $dataJs = file_get_contents(public_path('vendor/mala-finance-kit/mala-finance-data.js'));
        $indexHtml = file_get_contents(public_path('vendor/mala-finance-kit/index.html'));

        $this->assertStringContainsString('buildDailyTreemapModel', $posJs);
        $this->assertStringContainsString('renderTreemapCanvasJPG', $posJs);
        $this->assertStringContainsString('window.openRentalDatePicker', $posJs);
        $this->assertStringContainsString('inc_drinks', $posJs);
        $this->assertStringContainsString('ไม่สามารถสร้างภาพสรุป 4:3 ได้', $posJs);
        $this->assertStringContainsString('isProtectedSystemAccounting', $posJs);
        $this->assertStringNotContainsString("window.location.href = 'daily-operations.html'", $posJs);

        $this->assertStringContainsString('saveAccountingEntriesBatch', $dataJs);
        $this->assertStringContainsString('deleteAccountingEntriesBatch', $dataJs);
        $this->assertStringContainsString('_mutationEpoch', $dataJs);
        $this->assertStringContainsString('?v=20261217_8', $indexHtml);

        $this->assertNotSame($primary->slug, $trust->slug);
        $this->actingAs($users['root'])->get('/admin/accounting?_sc=' . $primary->slug)->assertForbidden();
    }

    public function test_trust_overview_uses_cafe_theme_sequence_and_reconciles_with_ledger(): void
    {
        $blade = file_get_contents(resource_path('views/admin/accounting/index.blade.php'));
        $indexHtml = file_get_contents(public_path('vendor/mala-finance-kit/index.html'));
        $overviewJs = file_get_contents(public_path('vendor/mala-finance-kit/mala-overview.js'));
        $dataJs = file_get_contents(public_path('vendor/mala-finance-kit/mala-finance-data.js'));
        $posJs = file_get_contents(public_path('vendor/mala-finance-kit/mala-pos-finance.js'));
        $css = file_get_contents(public_path('vendor/mala-finance-kit/mala-finance.css'));

        // 1. Accounting wrapper hashes index.html so overview HTML updates bust cache immediately
        $this->assertStringContainsString("vendor/mala-finance-kit/index.html", $blade);

        // 2. Reconciliation bar & audit modal triggers exist
        $this->assertStringContainsString('id="ov-sync-reconcile-bar"', $indexHtml);
        $this->assertStringContainsString('openOvSyncAuditModal()', $indexHtml);
        $this->assertStringContainsString('runManualOverviewSync()', $indexHtml);
        $this->assertStringContainsString('reconcileOverviewWithLedger', $dataJs);
        $this->assertStringContainsString('reconcileOverviewWithLedger', $overviewJs);
        $this->assertStringContainsString('updateOvReconciliationUI', $overviewJs);
        $this->assertStringContainsString('_resolveActiveBranchFilter', $overviewJs);
        $this->assertStringContainsString('OverviewKit.refresh', $posJs);

        // 3. Exact 4-card color sequence in BOTH rows: Black -> Gray -> White -> Cream
        $rankPos = strpos($indexHtml, 'id="pastel-rankings-section"');
        $summaryPos = strpos($indexHtml, 'id="pastel-summary-section"');
        $this->assertNotFalse($rankPos);
        $this->assertNotFalse($summaryPos);

        $row2Html = substr($indexHtml, $rankPos, $summaryPos - $rankPos);
        $row3Html = substr($indexHtml, $summaryPos);

        foreach ([$row2Html, $row3Html] as $rowHtml) {
            $blackPos = strpos($rowHtml, 'ov-theme-black');
            $grayPos = strpos($rowHtml, 'ov-theme-gray');
            $whitePos = strpos($rowHtml, 'ov-theme-white');
            $creamPos = strpos($rowHtml, 'ov-theme-cream');
            $this->assertNotFalse($blackPos);
            $this->assertNotFalse($grayPos);
            $this->assertNotFalse($whitePos);
            $this->assertNotFalse($creamPos);
            $this->assertLessThan($grayPos, $blackPos);
            $this->assertLessThan($whitePos, $grayPos);
            $this->assertLessThan($creamPos, $whitePos);
        }

        foreach (['.ov-theme-black', '.ov-theme-gray', '.ov-theme-white', '.ov-theme-cream', '.ov-reconcile-bar'] as $cssClass) {
            $this->assertStringContainsString($cssClass, $css);
        }

        // 4. Semantic accents (Red expense/negative, Green profit/sync, Blue average) & Trust Café terminology
        $this->assertStringContainsString('#dc2626', $overviewJs);
        $this->assertStringContainsString('#16a34a', $overviewJs);
        $this->assertStringContainsString('#0284c7', $overviewJs);
        $this->assertStringContainsString('ยอดขายหน้าร้าน POS', $indexHtml);
        $this->assertStringContainsString('สัดส่วนยอดขายร้านกาแฟและอาหารตามช่วงข้อมูล', $indexHtml);
        $this->assertStringContainsString('สัดส่วนหมวดหมู่เมนูร้านกาแฟ', $overviewJs);
        $this->assertStringContainsString('1. เมนูกาแฟ (Coffee)', $indexHtml);
        $this->assertStringContainsString('2. เมนูชา & มัทฉะ (Tea)', $indexHtml);
        $this->assertStringContainsString('3. โซดา & นอนกาแฟ', $indexHtml);
        $this->assertStringContainsString('4. ขนม/โทสต์ & อาหาร', $indexHtml);

        // 5. No lingering camera rental copy in Overview UI/JS
        foreach (['Sony', 'Canon', 'Cameras', 'Lenses', 'ไฟ-Softbox', 'ถ่ายรูปหน้าตรง', 'สัดส่วนหมวดหมู่อุปกรณ์', 'ไม่มีรายการเช่า', 'รายการเช่าและบริการ', 'ค่าเช่ากล้อง'] as $staleCopy) {
            $this->assertStringNotContainsString($staleCopy, $indexHtml);
            $this->assertStringNotContainsString($staleCopy, $overviewJs);
        }
    }

    public function test_trust_accounting_uses_monochrome_theme_instant_snapshot_and_4_tab_reconcile(): void
    {
        $indexHtml = file_get_contents(public_path('vendor/mala-finance-kit/index.html'));
        $accountingJs = file_get_contents(public_path('vendor/mala-finance-kit/mala-accounting.js'));
        $dataJs = file_get_contents(public_path('vendor/mala-finance-kit/mala-finance-data.js'));
        $posJs = file_get_contents(public_path('vendor/mala-finance-kit/mala-pos-finance.js'));
        $css = file_get_contents(public_path('vendor/mala-finance-kit/mala-finance.css'));

        // 1. Single-copy incremental snapshot & 4-tab reconciliation APIs wired across modules
        $this->assertStringContainsString('getPeriodLedgerSnapshot', $dataJs);
        $this->assertStringContainsString('reconcileAllTabsPeriod', $dataJs);
        $this->assertStringContainsString('reportTabLedgerTotals', $dataJs);
        $this->assertStringContainsString('invalidateSnapshotDates', $dataJs);

        $this->assertStringContainsString('getPeriodLedgerSnapshot', $accountingJs);
        $this->assertStringContainsString('reconcileAllTabsPeriod', $accountingJs);
        $this->assertStringContainsString('openAccSyncAuditModal', $accountingJs);
        $this->assertStringContainsString('runManualAccountingSync', $accountingJs);

        $this->assertStringContainsString("reportTabLedgerTotals('tx'", $posJs);
        $this->assertStringContainsString("reportTabLedgerTotals('daily'", $posJs);
        $this->assertStringContainsString('MalaFinanceKit.refreshSyncNow', $posJs);

        // 2. Monochrome Black/Gray/White + Semantic Red/Green/Blue + Overlap fix (.dash-icon.overhead, NO .fixed!)
        $this->assertStringContainsString("cls: 'overhead'", $accountingJs);
        $this->assertStringNotContainsString("cls: 'fixed'", $accountingJs);
        $this->assertStringContainsString('#dc2626', $accountingJs);
        $this->assertStringContainsString('#16a34a', $accountingJs);
        $this->assertStringContainsString('#0284c7', $css);

        $this->assertStringContainsString('id="acc-sync-reconcile-bar"', $indexHtml);
        $this->assertStringContainsString('id="acc-snap-speed-pill"', $indexHtml);
        $this->assertStringContainsString('id="sum-income-avg"', $indexHtml);
        $this->assertStringContainsString('id="sum-expense-avg"', $indexHtml);
        $this->assertStringContainsString('id="sum-balance-avg"', $indexHtml);
        $this->assertStringContainsString('bi-cash-stack', $indexHtml);
        $this->assertStringContainsString('bi-receipt', $indexHtml);
        $this->assertStringContainsString('bi-graph-up-arrow', $indexHtml);
        $this->assertStringNotContainsString('💰 รายได้รวม', $indexHtml);
        $this->assertStringNotContainsString('📤 รายจ่ายรวม', $indexHtml);
        $this->assertStringNotContainsString('📊 คงเหลือสุทธิ', $indexHtml);

        foreach (['.acc-reconcile-bar', '.sum-avg-badge', '.dash-icon.overhead', '.dash-item-icon.is-active', 'position: static !important;'] as $rule) {
            $this->assertStringContainsString($rule, $css);
        }

        // 3. No lingering camera rental copy or slow "ยังไม่ได้โหลด" historical block in Accounting tab
        foreach (['renderRentalReport', 'depositSeized', 'picked_up', 'ORD-POS-', 'ยังไม่ได้โหลด', 'ค่าปรับอุปกรณ์', 'เช่ากล้อง'] as $staleAcc) {
            $this->assertStringNotContainsString($staleAcc, $accountingJs);
        }
    }

    public function test_trust_daily_summary_tab_uses_monochrome_theme_and_aligned_cards(): void
    {
        $posJs = file_get_contents(public_path('vendor/mala-finance-kit/mala-pos-finance.js'));
        $css = file_get_contents(public_path('vendor/mala-finance-kit/mala-finance.css'));
        $indexHtml = file_get_contents(public_path('vendor/mala-finance-kit/index.html'));

        // Responsive monochrome grids exist in CSS
        foreach (['.daily-top-cards-grid', '.daily-hero-card', '.daily-bottom-grid'] as $cssRule) {
            $this->assertStringContainsString($cssRule, $css);
        }

        // DailySummary uses responsive grids, Obsidian Black hero card, monochrome group cards, and semantic badges
        $this->assertStringContainsString('className: "daily-top-cards-grid"', $posJs);
        $this->assertStringContainsString('className: "daily-hero-card"', $posJs);
        $this->assertStringContainsString('className: "daily-bottom-grid"', $posJs);
        $this->assertStringContainsString('สรุปรายวันและรายงานรายได้', $posJs);
        $this->assertStringContainsString('ซิงค์ตรงกับบันทึกรายการ & บัญชี 100%', $posJs);
        $this->assertStringContainsString('รวมรายจ่ายกลุ่มนี้', $posJs);
        $this->assertStringContainsString('รวมรายรับกลุ่มนี้', $posJs);
        $this->assertStringContainsString('ค่าเฉลี่ยสุทธิ / วัน', $posJs);
        $this->assertStringNotContainsString("const ROW_COLORS = ['#16a34a', '#2563eb', '#ea580c', '#7c3aed']", $posJs);
        $this->assertStringNotContainsString("รวมรายรับทั้งหมด", $posJs);
        $this->assertStringContainsString('?v=20261217_8', $indexHtml);

        // Full-screen unclipped 4:3 Capture Preview & parent iframe expansion
        $blade = file_get_contents(resource_path('views/admin/accounting/index.blade.php'));
        $this->assertStringContainsString('MALA_TRUST_CAPTURE_FULLSCREEN', $blade);
        $this->assertStringContainsString('setCaptureFullscreen', $blade);
        $this->assertStringContainsString('MALA_TRUST_CAPTURE_FULLSCREEN', $posJs);
        $this->assertStringContainsString('capture-preview-fullscreen-modal', $posJs);
        $this->assertStringContainsString('capturePreviewZoom', $posJs);
        $this->assertStringContainsString("maxHeight: '100%'", $posJs);
        $this->assertStringContainsString('.is-capture-fullscreen', $css);
        $this->assertStringContainsString('const closedMonthBadge = matchingClosure', $posJs);
        $this->assertStringContainsString('const dCe = _posEnsureCE(activeViewDate);', $posJs);
        $this->assertStringContainsString('}, [activeViewDate, todayInAmt, todayOutAmt, todayTotalCount]);', $posJs);
        $this->assertStringContainsString("mala-pos-finance.js?v=20261217_11", $indexHtml);
        $this->assertStringContainsString("fontSize: '13.5px'", $posJs);
        $this->assertStringContainsString("height: '9px'", $posJs);
        $this->assertStringContainsString('./lib/react.production.min.js', $indexHtml);
        $this->assertStringContainsString('./lib/react-dom.production.min.js', $indexHtml);
        $this->assertStringContainsString('./lib/chart.umd.min.js', $indexHtml);
        $this->assertFileExists(public_path('vendor/mala-finance-kit/lib/react.production.min.js'));
        $this->assertFileExists(public_path('vendor/mala-finance-kit/lib/react-dom.production.min.js'));
        $this->assertFileExists(public_path('vendor/mala-finance-kit/lib/chart.umd.min.js'));
        $this->assertStringContainsString('JSON_HEX_TAG', $blade);
        $this->assertStringContainsString("doc.readyState === 'complete'", $blade);
    }

    public function test_pos_daily_seq_table_selector_timer_and_kitchen_drafts_work_on_pos_and_pos2(): void
    {
        $users = $this->seedCoreUsers();
        $root = $users['root'];

        $category = Category::create([
            'name' => 'เนื้อและหมู',
            'slug' => 'beef-pork',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'สามชั้นหมาล่า',
            'price_per_stick' => 25,
            'stock_sticks' => 200,
            'sort_order' => 1,
            'is_available' => true,
        ]);

        // 1. Both POS and POS 2 render all new UI controls cleanly
        foreach (['/pos', '/pos/2'] as $posUrl) {
            $res = $this->actingAs($root)->get($posUrl);
            $res->assertOk();
            $res->assertSee('btn-pos-open-drafts', false);
            $res->assertSee('btn-pos-select-table', false);
            $res->assertSee('pos-table-modal', false);
            $res->assertSee('pos-table-action-modal', false);
            $res->assertSee('pos-drafts-modal', false);
            $res->assertSee('เลือกโต๊ะ', false);
            $res->assertSee('เปิดแบบร่าง', false);
        }

        // Verify POS & POS 2 templates stay synced and removed legacy elements from renderCart
        $posBlade = file_get_contents(resource_path('views/pos/index.blade.php'));
        $pos2Blade = file_get_contents(resource_path('views/pos/pos2.blade.php'));
        $this->assertStringContainsString('pos-cart-daily-seq-badge', $posBlade);
        $this->assertStringContainsString('pos-cart-daily-seq-badge', $pos2Blade);
        $this->assertStringNotContainsString('openDeleteGroupModal(', str_replace('function openDeleteGroupModal(', '', $posBlade));
        $this->assertStringNotContainsString('${group.typeLabel}', $posBlade);
        $this->assertStringNotContainsString('${group.groupSubtotal}', $posBlade);

        // 2. Table state read & custom settings save (limit 30, 5 cards per row)
        $this->actingAs($root)->getJson('/pos/table-state')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('cards_per_row', 5)
            ->assertJsonPath('next_queue_number', '01');

        $this->actingAs($root)->postJson('/pos/table-state', [
            'table_limit' => 30,
            'cards_per_row' => 5,
        ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('table_limit', 30)
            ->assertJsonPath('cards_per_row', 5);

        // 3. Create first POS order as draft on Table 05 -> daily seq 01 + starts table timer
        $todayPrefix = 'MS-POS-' . now('Asia/Bangkok')->format('Ymd') . '-';
        $draftRes = $this->actingAs($root)->postJson('/pos/order', [
            'items' => [[
                'product_id' => $product->id,
                'quantity' => 2,
                'cooking_type' => 'grill',
                'grill_style' => 'brush',
                'spiciness_level' => 'medium',
            ]],
            'is_draft' => true,
            'payment_method' => 'cash',
            'customer_name' => 'คุณบอส',
            'table_number' => '05',
            'fulfillment_mode' => 'pos',
        ]);

        $draftRes->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('order.queue_number', '01')
            ->assertJsonPath('order.payment_status', 'unpaid')
            ->assertJsonPath('table_timers.05.status', 'running')
            ->assertJsonPath('next_queue_number', '02')
            ->assertJsonPath('drafts_count', 1);

        $draftOrderId = (int) $draftRes->json('order.id');
        $this->assertStringStartsWith($todayPrefix, (string) $draftRes->json('order.order_no'));

        // 4. Create second POS order (paid) on Table 02 -> daily seq advances to 02
        $paidRes = $this->actingAs($root)->postJson('/pos/order', [
            'items' => [[
                'product_id' => $product->id,
                'quantity' => 1,
                'cooking_type' => 'grill',
                'grill_style' => 'brush',
                'spiciness_level' => 'mild',
            ]],
            'payment_method' => 'cash',
            'cash_received' => 50,
            'table_number' => '02',
            'fulfillment_mode' => 'pos',
        ]);

        $paidRes->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('order.queue_number', '02')
            ->assertJsonPath('table_timers.02.status', 'running')
            ->assertJsonPath('next_queue_number', '03');

        // 5. Fetch Kitchen-style drafts list and verify Table 05 draft appears with items
        $this->actingAs($root)->getJson('/pos/drafts')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('count', 1)
            ->assertJsonPath('drafts.0.id', $draftOrderId)
            ->assertJsonPath('drafts.0.table_number', '05')
            ->assertJsonPath('drafts.0.queue_number', '01');

        // 6. Pay draft from Drafts modal
        $this->actingAs($root)->postJson("/pos/drafts/{$draftOrderId}/pay", [
            'payment_method' => 'cash',
            'cash_received' => 100,
        ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('order.payment_status', 'paid')
            ->assertJsonPath('drafts_count', 0);

        // 7. Stop timer on Table 05
        $stopRes = $this->actingAs($root)->postJson('/pos/table-state', [
            'action' => 'stop_timer',
            'table_no' => '05',
        ])->assertOk()->assertJsonPath('success', true);

        $this->assertArrayNotHasKey('05', $stopRes->json('table_timers') ?? []);
        $this->assertArrayHasKey('02', $stopRes->json('table_timers') ?? []);
    }

    public function test_pos_table_share_qr_reset_filter_567_cols_and_status_colors_work_end_to_end(): void
    {
        $users = $this->seedCoreUsers();
        $root = $users['root'];

        // 1. Both POS and POS 2 render Image-2 toolbar (search, 5/6/7 switcher, filter select), 3 status colors, and Table Share QR modal
        foreach (['/pos', '/pos/2'] as $url) {
            $res = $this->actingAs($root)->get($url);
            $res->assertOk()
                ->assertSee('pos-table-search-input', false)
                ->assertSee('btn-table-cols-5', false)
                ->assertSee('btn-table-cols-6', false)
                ->assertSee('btn-table-cols-7', false)
                ->assertSee('pos-table-filter-select', false)
                ->assertSee('pos-table-share-modal', false)
                ->assertSee('btn-pos-reset-table-qr', false)
                ->assertSee('bg-emerald-50', false)
                ->assertSee('bg-slate-100/90', false)
                ->assertSee('bg-rose-50', false)
                ->assertSee('data-pos-table-share-btn', false);
        }

        // 2. Persistent table QR tokens stay identical across requests unless explicitly reset
        $firstState = $this->actingAs($root)->getJson('/pos/table-state')->assertOk()->json();
        $token04First = (string) ($firstState['table_tokens']['04'] ?? '');
        $token01First = (string) ($firstState['table_tokens']['01'] ?? '');
        $this->assertNotEmpty($token04First);
        $this->assertNotEmpty($token01First);

        $secondState = $this->actingAs($root)->getJson('/pos/table-state')->assertOk()->json();
        $this->assertSame($token04First, (string) ($secondState['table_tokens']['04'] ?? ''));

        // Valid QR token shows active table banner on /order
        $this->get('/order?table=04&t=' . $token04First)
            ->assertOk()
            ->assertSee('online-qr-table-banner', false)
            ->assertSee('โต๊ะ 04');

        // 3. Reset QR token for Table 04 -> generates new token, remembers it across reloads, and invalidates old token
        $resetRes = $this->actingAs($root)->postJson('/pos/table-state', [
            'action' => 'reset_qr_token',
            'table_no' => '04',
        ])->assertOk()->assertJsonPath('success', true);

        $token04Reset = (string) ($resetRes->json('table_tokens.04') ?? '');
        $this->assertNotEmpty($token04Reset);
        $this->assertNotSame($token04First, $token04Reset);
        $this->assertSame($token01First, (string) ($resetRes->json('table_tokens.01') ?? ''));

        $thirdState = $this->actingAs($root)->getJson('/pos/table-state')->assertOk()->json();
        $this->assertSame($token04Reset, (string) ($thirdState['table_tokens']['04'] ?? ''));

        $this->get('/order?table=04&t=' . $token04First)
            ->assertOk()
            ->assertSee('online-qr-table-expired-banner', false);

        $this->get('/order?table=04&t=' . $token04Reset)
            ->assertOk()
            ->assertSee('online-qr-table-banner', false);

        // 4. Table statuses (reserved=red, occupied=green, empty=light-gray) + 7 cols preset persist
        $this->actingAs($root)->postJson('/pos/table-state', [
            'cards_per_row' => 7,
            'action' => 'set_table_status',
            'table_no' => '03',
            'table_status' => 'reserved',
        ])->assertOk()
            ->assertJsonPath('cards_per_row', 7)
            ->assertJsonPath('table_statuses.03', 'reserved');

        $this->actingAs($root)->postJson('/pos/table-state', [
            'action' => 'set_table_status',
            'table_no' => '06',
            'table_status' => 'occupied',
        ])->assertOk()
            ->assertJsonPath('table_statuses.06', 'occupied')
            ->assertJsonPath('table_timers.06.status', 'running');
    }

    public function test_pos_member_auto_verify_60_40_split_balanced_action_bar_and_table_reservation_sync(): void
    {
        $users = $this->seedCoreUsers();
        $root = $users['root'];

        CustomerReward::create([
            'customer_phone' => '0819998888',
            'customer_name' => 'คุณบอส สมาชิกVIP',
            'points' => 120,
            'total_stamps' => 120,
            'free_skewers_redeemed' => 0,
        ]);

        // 1. Both POS & POS 2 render 60/40 inputs, Verify icon, balanced 3-button dark row, and Reservation modal
        foreach (['/pos', '/pos/2'] as $url) {
            $this->actingAs($root)->get($url)
                ->assertOk()
                ->assertSee('w-[60%]', false)
                ->assertSee('w-[40%]', false)
                ->assertSee('pos-member-phone-input', false)
                ->assertSee('pos-member-verify-icon', false)
                ->assertSee('bg-[#0EA5E9]', false)
                ->assertSee('grid grid-cols-3 gap-2 w-full', false)
                ->assertSee('btn-pos-open-drafts', false)
                ->assertSee('btn-pos-select-table', false)
                ->assertSee('btn-pos-reserve-table', false)
                ->assertSee('pos-table-reserve-modal', false)
                ->assertSee('btn-reserve-menu-select', false)
                ->assertSee('btn-reserve-menu-none', false);
        }

        // 2. Loyalty Member Auto-Check endpoint
        $partial = $this->actingAs($root)->getJson('/pos/member-lookup?q=0819')
            ->assertOk()
            ->assertJsonPath('is_member', false);
        $this->assertCount(1, $partial->json('matches'));

        $exact = $this->actingAs($root)->getJson('/pos/member-lookup?q=0819998888')
            ->assertOk()
            ->assertJsonPath('is_member', true)
            ->assertJsonPath('exact_member.customer_name', 'คุณบอส สมาชิกVIP')
            ->assertJsonPath('exact_member.points', 120);

        $this->actingAs($root)->getJson('/pos/member-lookup?q=0890000000')
            ->assertOk()
            ->assertJsonPath('is_member', false)
            ->assertJsonPath('exact_member', null);

        // 3. Reserve Table 07 with pre-selected menu -> syncs into table_statuses=reserved & table_reservations
        $resCreate = $this->actingAs($root)->postJson('/pos/table-state', [
            'action' => 'create_reservation',
            'table_no' => '07',
            'reserved_date' => '2026-12-17',
            'reserved_time' => '18:30',
            'customer_name' => 'คุณบอส สมาชิกVIP',
            'customer_phone' => '0819998888',
            'party_size' => 4,
            'menu_mode' => 'selected',
            'menu_items' => [
                ['product_id' => 1, 'name' => 'ลาเต้เย็น', 'price' => 70, 'qty' => 2],
            ],
            'notes' => 'ริมหน้าต่าง',
        ])->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('table_statuses.07', 'reserved')
            ->assertJsonPath('table_reservations.07.reserved_time', '18:30')
            ->assertJsonPath('table_reservations.07.customer_name', 'คุณบอส สมาชิกVIP')
            ->assertJsonPath('table_reservations.07.menu_mode', 'selected');

        // Also test pending menu reservation ("ยังไม่ได้") on Table 08
        $this->actingAs($root)->postJson('/pos/table-state', [
            'action' => 'create_reservation',
            'table_no' => '08',
            'reserved_time' => '19:00',
            'customer_name' => 'คุณมินต์',
            'menu_mode' => 'pending',
            'menu_items' => [],
        ])->assertOk()
            ->assertJsonPath('table_statuses.08', 'reserved')
            ->assertJsonPath('table_reservations.08.menu_mode', 'pending');

        // Verify persisted across table-state GET sync
        $this->actingAs($root)->getJson('/pos/table-state')
            ->assertOk()
            ->assertJsonPath('table_statuses.07', 'reserved')
            ->assertJsonPath('table_reservations.07.customer_phone', '0819998888')
            ->assertJsonPath('table_statuses.08', 'reserved');

        // 4. Cancel reservation clears status & reservation details
        $cancelRes = $this->actingAs($root)->postJson('/pos/table-state', [
            'action' => 'cancel_reservation',
            'table_no' => '07',
        ])->assertOk()->assertJsonPath('success', true);

        $this->assertArrayNotHasKey('07', $cancelRes->json('table_statuses') ?? []);
        $this->assertArrayNotHasKey('07', $cancelRes->json('table_reservations') ?? []);
    }

    public function test_mystore_button_persists_in_bridged_cloned_store_even_when_primary_times_out_or_logs_out(): void
    {
        $root = User::factory()->create([
            'name' => 'Munib Root',
            'email' => LoginLandingResolver::ROOT_SUPER_ADMIN_EMAIL,
            'password' => Hash::make('RootSecret99!'),
        ]);

        $trust = MyStore::create([
            'code' => 'ST-088',
            'slug' => 'trust-bridge',
            'name' => 'TRUST.',
            'short_name' => 'TAWARUT',
            'is_primary' => false,
            'status' => 'ACTIVE',
            'store_admin_name' => 'Mn',
            'store_admin_email' => LoginLandingResolver::ROOT_SUPER_ADMIN_EMAIL,
            'store_admin_password_hash' => Hash::make('TrustPass88!'),
            'db_connection_type' => 'isolated_snapshot',
            'db_name' => 'pos_trust_bridge',
            'sync_isolation_key' => 'iso_trust_bridge_88',
        ]);

        // 1. Login on Primary and enter cloned store via MyStore bridge (/s/{slug}/enter)
        $this->post('/login', [
            'email' => LoginLandingResolver::ROOT_SUPER_ADMIN_EMAIL,
            'password' => 'RootSecret99!',
        ])->assertRedirect();

        $this->get('/s/trust-bridge/enter')->assertRedirect();

        // Cloned store tab MUST see MyStore button
        $this->get('/pos?_sc=trust-bridge')
            ->assertOk()
            ->assertSee('id="nav-tab-mystore"', false);

        // 2. Primary tab hits Auto-Logout (/login?reason=timeout) while bridged cloned store tab is still open
        $this->get('/login?reason=timeout')->assertOk();

        // Bridged cloned store tab MUST STILL keep MyStore button & /mystore access
        $this->get('/pos?_sc=trust-bridge')
            ->assertOk()
            ->assertSee('id="nav-tab-mystore"', false);
        $this->get('/mystore')->assertOk();

        // 3. Primary tab explicitly logs out; bridged cloned store tab STILL keeps MyStore button
        $this->post('/logout?_sc=primary')->assertRedirect(route('login', ['reason' => 'logout']));
        $this->get('/pos?_sc=trust-bridge')
            ->assertOk()
            ->assertSee('id="nav-tab-mystore"', false);
        $this->get('/mystore')->assertOk();

        // 4. Cloned store login page shows subtle shortcut back to Primary Mala Street login
        $this->get('/s/trust-bridge/login')
            ->assertOk()
            ->assertSee('กลับหน้าร้านหลัก (หม่าล่าสตรีท / MyStore)')
            ->assertSee(route('login'), false);
    }

    public function test_trust_rider_hub_3_frames_cod_gps_pod_dual_sync_and_admin_only_chat(): void
    {
        $root = User::factory()->create([
            'name' => 'Munib Root',
            'email' => LoginLandingResolver::ROOT_SUPER_ADMIN_EMAIL,
            'password' => Hash::make('RootSecret99!'),
        ]);

        // 1. Primary Mala Street store MUST NOT show Rider tab & MUST block /rider
        $this->actingAs($root)->get('/pos?_sc=primary')
            ->assertOk()
            ->assertDontSee('id="nav-tab-rider"', false);
        $this->actingAs($root)->get('/rider?_sc=primary')->assertForbidden();

        // Provision TRUST. store via MyStore
        $trust = MyStore::create([
            'code' => 'ST-099',
            'slug' => 'trust-rider-test',
            'name' => 'TRUST.',
            'short_name' => 'TAWARUT',
            'is_primary' => false,
            'status' => 'ACTIVE',
            'store_admin_name' => 'Mn',
            'store_admin_email' => LoginLandingResolver::ROOT_SUPER_ADMIN_EMAIL,
            'store_admin_password_hash' => Hash::make('TrustPass99!'),
            'db_connection_type' => 'isolated_snapshot',
            'db_name' => 'pos_trust_rider_test',
            'sync_isolation_key' => 'iso_trust_rider_99',
        ]);

        $this->post('/login', [
            'email' => LoginLandingResolver::ROOT_SUPER_ADMIN_EMAIL,
            'password' => 'RootSecret99!',
        ])->assertRedirect();
        $this->get('/s/trust-rider-test/enter')->assertRedirect();

        // 2. TRUST. store navbar shows Rider tab & /rider renders 3 Mobile-First frames
        $this->get('/rider?_sc=trust-rider-test')
            ->assertOk()
            ->assertSee('id="nav-tab-rider"', false)
            ->assertSee('1. ส่งออเดอร์ &amp; แผนที่', false)
            ->assertSee('2. แชทไรเดอร์')
            ->assertSee('3. กระเป๋าเงิน COD &amp; ประวัติ', false)
            ->assertSee('id="rider-frame-dispatch"', false)
            ->assertSee('id="rider-frame-chat"', false)
            ->assertSee('id="rider-frame-wallet"', false);

        $this->get('/rider/dispatch?_sc=trust-rider-test')->assertOk()->assertSee('แผนที่เส้นทางจัดส่ง');
        $this->get('/rider/chat?_sc=trust-rider-test')->assertOk()->assertSee('RIDER · ADMIN');
        $this->get('/rider/wallet?_sc=trust-rider-test')->assertOk()->assertSee('กระเป๋าเงินสดไรเดอร์ (COD)');

        // Pick a real product inside TRUST. tenant
        $product = null;
        \App\Services\TenantDatabaseManager::runOnStore($trust, function () use (&$product) {
            $product = Product::first();
        });
        $this->assertNotNull($product);

        // 3. Customer submits COD Delivery order with GPS pin
        $submitRes = $this->postJson('/order/submit?store=trust-rider-test', [
            'customer_name' => 'คุณทดสอบ ไรเดอร์',
            'customer_phone' => '0891112222',
            'customer_address' => '99/1 ถนนสิโรรส ยะลา',
            'delivery_address' => '99/1 ถนนสิโรรส ยะลา',
            'delivery_lat' => 6.5451234,
            'delivery_lng' => 101.2856789,
            'pickup_time' => 'เดลิเวอรี่: 99/1 ถนนสิโรรส ยะลา',
            'payment_method' => 'cod',
            'is_cod' => true,
            'items' => [
                ['product_id' => $product->id, 'quantity' => 2, 'cooking_type' => 'custom'],
            ],
        ])->assertOk()->assertJsonPath('success', true);

        $orderNo = $submitRes->json('order_no');
        $orderId = (int) $submitRes->json('order_id');
        $computedDeliveryFee = (float) ($submitRes->json('delivery_fee') ?? 0);
        $this->assertGreaterThan(0, (float) ($submitRes->json('delivery_distance_km') ?? 0));
        $expectedTotal = (float) $product->price_per_stick * 2 + $computedDeliveryFee;

        // Minimal 1x1 PNG base64 for pickup & POD photo tests (strictly <= 500 KB)
        $tinyPng = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';
        $oversizedBase64 = 'data:image/jpeg;base64,' . base64_encode(str_repeat('A', 520000));

        // 4. Rider runs step flow: accept -> enforce pickup photo -> upload <=500KB -> pickup -> location -> arrived -> enforce delivery photo -> deliver (COD + POD photo)
        $this->postJson("/rider/orders/{$orderId}/step?_sc=trust-rider-test", ['action' => 'accept', 'lat' => 6.5411, 'lng' => 101.2804])
            ->assertOk()->assertJsonPath('success', true);

        // Mandatory pickup photo enforcement (422)
        $this->postJson("/rider/orders/{$orderId}/step?_sc=trust-rider-test", ['action' => 'pickup', 'lat' => 6.5420, 'lng' => 101.2815])
            ->assertStatus(422)->assertJsonPath('require_photo', 'pickup');

        // Reject > 500 KB photo payload on dedicated photo endpoint
        $this->postJson("/rider/orders/{$orderId}/photo?_sc=trust-rider-test", [
            'stage' => 'pickup',
            'photo_base64' => $oversizedBase64,
        ])->assertStatus(422)->assertJsonPath('success', false);

        // Reject > 500 KB on pickup step directly
        $this->postJson("/rider/orders/{$orderId}/step?_sc=trust-rider-test", [
            'action' => 'pickup',
            'pickup_photo_base64' => $oversizedBase64,
            'lat' => 6.5420,
            'lng' => 101.2815,
        ])->assertStatus(422)->assertJsonPath('success', false);

        // Advance pickup WITH valid <=500KB photo -> auto-attaches photo to customer chat
        $pickupRes = $this->postJson("/rider/orders/{$orderId}/step?_sc=trust-rider-test", [
            'action' => 'pickup',
            'pickup_photo_base64' => $tinyPng,
            'lat' => 6.5420,
            'lng' => 101.2815,
        ])->assertOk()->assertJsonPath('success', true);
        $this->assertNotEmpty(collect($pickupRes->json('state.orders'))->firstWhere('id', $orderId)['pickup_photo_url'] ?? '');

        // Retake/replace pickup photo via /photo endpoint (auto-sends to customer chat)
        $this->postJson("/rider/orders/{$orderId}/photo?_sc=trust-rider-test", [
            'stage' => 'pickup',
            'photo_base64' => $tinyPng,
            'note' => 'ถ่ายใหม่ชัดเจนแล้วครับ',
            'send_chat' => true,
        ])->assertOk()->assertJsonPath('success', true);

        $this->postJson("/rider/orders/{$orderId}/location?_sc=trust-rider-test", ['lat' => 6.5435, 'lng' => 101.2830])
            ->assertOk()->assertJsonPath('success', true);
        $this->postJson("/rider/orders/{$orderId}/step?_sc=trust-rider-test", ['action' => 'arrived'])
            ->assertOk()->assertJsonPath('success', true);

        // Mandatory delivery photo enforcement (422)
        $this->postJson("/rider/orders/{$orderId}/deliver?_sc=trust-rider-test", [
            'payment_mode' => 'cod_cash',
            'cash_received' => $expectedTotal + 100,
            'pod_mode' => 'drop_door',
            'pod_note' => 'วางไว้โต๊ะหน้าบ้าน',
        ])->assertStatus(422)->assertJsonPath('require_photo', 'delivery');

        $deliverRes = $this->postJson("/rider/orders/{$orderId}/deliver?_sc=trust-rider-test", [
            'payment_mode' => 'cod_cash',
            'cash_received' => $expectedTotal + 100,
            'pod_mode' => 'drop_door',
            'pod_photo_base64' => $tinyPng,
            'pod_note' => 'วางไว้โต๊ะหน้าบ้าน',
            'lat' => 6.5451,
            'lng' => 101.2856,
        ])->assertOk()->assertJsonPath('success', true);

        // 5. Dual Sync: COD Wallet holds exact cash AND Accounting sync immediately sees paid order with codHeldByRider=true
        $this->assertEquals($expectedTotal, (float) $deliverRes->json('state.summary.held_cash_total'));
        $syncRes = $this->getJson('/admin/accounting/sync?_sc=trust-rider-test')->assertOk();
        $syncedOrder = collect($syncRes->json('syncData.orders'))->firstWhere('id', $orderNo);
        $this->assertNotNull($syncedOrder);
        $this->assertSame('paid', $syncedOrder['paymentStatus']);
        $this->assertTrue($syncedOrder['codHeldByRider']);

        // 6. Admin sends Rider Chat message -> visible in customer chat with sender_role=rider
        $this->postJson('/rider/chat/send?_sc=trust-rider-test', [
            'order_no' => $orderNo,
            'message' => 'ใกล้ถึงหน้าบ้านแล้วครับ',
            'lat' => 6.5449,
            'lng' => 101.2852,
        ])->assertOk()->assertJsonPath('message.sender_role', 'rider');

        // 6b. Rider sends a compressed video clip via base64 -> stored with media_type=video, served with Accept-Ranges & ?download=1
        $tinyWebm = 'data:video/webm;base64,' . base64_encode('WEBM_TEST_VIDEO_PAYLOAD_BYTES_1234567890');
        $vidRes = $this->postJson('/rider/chat/send?_sc=trust-rider-test', [
            'order_no' => $orderNo,
            'message' => 'คลิปวีดีโอจุดวางของครับ',
            'media_type' => 'video',
            'image_base64' => $tinyWebm,
        ])->assertOk()->assertJsonPath('message.meta_payload.media_type', 'video');

        $riderVideoUrl = (string) $vidRes->json('message.image_url');
        $this->assertStringContainsString('/media/', $riderVideoUrl);
        $this->assertStringEndsWith('.webm', $riderVideoUrl);

        // Serve inline with Accept-Ranges + attachment download with ?download=1
        $streamResp = $this->get($riderVideoUrl . '?_sc=trust-rider-test')->assertOk();
        $this->assertSame('bytes', $streamResp->headers->get('Accept-Ranges'));
        $dlResp = $this->get($riderVideoUrl . '?download=1&_sc=trust-rider-test')->assertOk();
        $this->assertStringContainsString('attachment', (string) $dlResp->headers->get('Content-Disposition'));

        // Customer upload-image endpoint also supports video base64 saved in UploadedMedia
        $custVidUpload = $this->postJson('/order/chat/upload-image?store=trust-rider-test', [
            'image_base64' => $tinyWebm,
        ])->assertOk()->assertJsonPath('media_type', 'video');
        $this->assertStringContainsString('/media/', (string) $custVidUpload->json('url'));

        // Both Rider Chat & Customer Chat render ChatMedia viewer, recorder, chooser & save/download UI
        $this->get('/rider/chat?_sc=trust-rider-test')
            ->assertOk()
            ->assertSee('cm-viewer-modal', false)
            ->assertSee('cm-recorder-modal', false)
            ->assertSee('cm-chooser-modal', false);
        $this->get("/order/chat?store=trust-rider-test&order_no={$orderNo}")
            ->assertOk()
            ->assertSee('cm-viewer-modal', false)
            ->assertSee('cm-recorder-modal', false)
            ->assertSee('cm-chooser-modal', false);

        $custChat = $this->getJson("/order/chat/messages?store=trust-rider-test&order_no={$orderNo}")->assertOk();
        $riderPhotoMsgs = collect($custChat->json('messages'))->filter(fn ($m) => ($m['sender_role'] ?? '') === 'rider' && !empty($m['image_url']));
        $this->assertGreaterThanOrEqual(2, $riderPhotoMsgs->count());

        // Verify chat_messages preserves customer order IP address on rider auto-messages
        \App\Services\TenantDatabaseManager::runOnStore($trust, function () use ($orderNo) {
            $orderIp = \App\Models\Order::where('order_no', $orderNo)->value('ip_address');
            if ($orderIp && \Illuminate\Support\Facades\Schema::hasColumn('chat_messages', 'ip_address')) {
                $this->assertTrue(\App\Models\ChatMessage::where('order_no', $orderNo)->where('sender_role', 'rider')->where('ip_address', $orderIp)->exists());
            }
        });

        // Customer tracker API & HTML reflect rider status + POD photo
        $this->getJson("/order/status/{$orderNo}?store=trust-rider-test")
            ->assertOk()
            ->assertJsonPath('rider_status', 'delivered')
            ->assertJsonPath('is_cod', true);
        $this->get("/order/track/{$orderNo}?store=trust-rider-test")
            ->assertOk()
            ->assertSee('วางไว้หน้าประตู/จุดนัดพบ');

        // 7. Remit COD clears held cash back to 0 while order remains paid in accounting
        $remitRes = $this->postJson('/rider/cod/remit?_sc=trust-rider-test', [
            'received_by_name' => 'แคชเชียร์กะเย็น',
            'note' => 'ส่งครบถ้วน',
        ])->assertOk()->assertJsonPath('success', true);
        $this->assertEquals(0.0, (float) $remitRes->json('state.summary.held_cash_total'));
        $this->assertEquals($expectedTotal, (float) $remitRes->json('state.summary.remitted_cash_today'));

        // 8. Admin-Only lock: Non-admin employee MUST receive 403 on Rider Chat UI & API
        \App\Services\TenantDatabaseManager::runOnStore($trust, function () {
            $emp = \App\Models\MyStoreEmployee::create([
                'store_id' => MyStore::where('slug', 'trust-rider-test')->value('id'),
                'name' => 'Rider Staff',
                'full_name' => 'Rider Staff',
                'email' => 'rider.staff@trust.test',
                'password_hash' => Hash::make('EmpPass99!'),
                'role' => 'Employee',
                'role_label' => 'พนักงานส่งของ',
                'is_active' => true,
            ]);
            $this->assertNotNull($emp);
        });

        $this->post('/logout?_sc=trust-rider-test')->assertRedirect();
        $this->post('/s/trust-rider-test/login', [
            'email' => 'rider.staff@trust.test',
            'password' => 'EmpPass99!',
        ])->assertRedirect();

        // First GET of the day for non-admin employee completes daily face-scan landing gate
        $firstGet = $this->get('/rider?_sc=trust-rider-test');
        if ($firstGet->isRedirect()) {
            $this->get($firstGet->headers->get('Location'));
        }

        $this->get('/rider?_sc=trust-rider-test')
            ->assertOk()
            ->assertSee('เฉพาะแอดมินเท่านั้น')
            ->assertDontSee('id="rider-frame-chat"', false);
        $this->get('/rider/chat?_sc=trust-rider-test')->assertForbidden();
        $this->getJson("/rider/chat/messages?_sc=trust-rider-test&order_no={$orderNo}")->assertForbidden();
        $this->postJson('/rider/chat/send?_sc=trust-rider-test', ['order_no' => $orderNo, 'message' => 'blocked'])->assertForbidden();

        // Non-admin employee cannot change store settings / delivery fee tiers
        $this->postJson('/order/store-settings?store=trust-rider-test', [
            'branch_name' => 'สาขาแฮ็ค',
        ])->assertForbidden();
    }

    public function test_store_info_settings_google_maps_url_parse_distance_tiers_and_rider_sync(): void
    {
        // 1. Google Maps URL parser extracts exact !3d/!4d place marker over street-view camera @lat,lng
        $fatoniUrl = \App\Support\StorefrontHelper::TRUST_DEFAULT_MAP_URL;
        $parsed = \App\Support\StorefrontHelper::extractLatLngFromGoogleMapsUrl($fatoniUrl);
        $this->assertNotNull($parsed);
        $this->assertEqualsWithDelta(6.5986936, $parsed['lat'], 0.00001);
        $this->assertEqualsWithDelta(101.3435207, $parsed['lng'], 0.00001);

        // 2. Distance fee tier math (free 1 km, 1-3 km = 5 THB/km, >3 km = 10 THB/km, ceil)
        $cfg = [
            'enabled' => true,
            'free_km' => 1.0,
            'rate_per_km' => 5.0,
            'base_fee' => 0.0,
            'max_km' => 10.0,
            'rounding_mode' => 'ceil',
            'tiers' => [
                ['up_to_km' => 3.0, 'rate_per_km' => 5.0],
                ['up_to_km' => null, 'rate_per_km' => 10.0],
            ],
        ];
        $this->assertSame(0.0, \App\Support\StorefrontHelper::calculateDeliveryFee(0.8, $cfg)['fee']);
        $this->assertSame(5.0, \App\Support\StorefrontHelper::calculateDeliveryFee(2.0, $cfg)['fee']);
        $this->assertSame(20.0, \App\Support\StorefrontHelper::calculateDeliveryFee(4.0, $cfg)['fee']);
        $this->assertTrue(\App\Support\StorefrontHelper::calculateDeliveryFee(12.0, $cfg)['exceeds_max']);

        // 3. Provision TRUST. store & verify default storefront displays Fatoni University + branch + chooser
        $root = User::factory()->create([
            'name' => 'Munib Root Map',
            'email' => LoginLandingResolver::ROOT_SUPER_ADMIN_EMAIL,
            'password' => Hash::make('RootMap99!'),
        ]);
        $trust = MyStore::create([
            'code' => 'ST-098',
            'slug' => 'trust-map-sync',
            'name' => 'TRUST.',
            'short_name' => 'TAWARUT',
            'is_primary' => false,
            'status' => 'ACTIVE',
            'store_admin_name' => 'Owner Trust',
            'store_admin_email' => 'owner.maps@trust.test',
            'store_admin_password_hash' => Hash::make('TrustMap123!'),
            'db_connection_type' => 'isolated_snapshot',
            'db_name' => 'pos_trust_map_sync',
            'sync_isolation_key' => 'iso_trust_map_98',
        ]);

        $this->actingAs($root)->get('/order?store=trust-map-sync')
            ->assertOk()
            ->assertSee('มหาวิทยาลัยฟาฏอนี')
            ->assertSee('6.598694, 101.343521')
            ->assertSee('1 สาขา')
            ->assertSee('เปิดแผนที่')
            ->assertSee('โลเคชั่นร้าน / นำทาง')
            ->assertSee('store-map-chooser-modal', false)
            ->assertSee('success-pickup-store-map-card', false)
            ->assertSee('ss-pin-bar', false)
            ->assertDontSee('ลิงก์ Google Maps ของร้าน')
            ->assertSee('บันทึกแมพ')
            ->assertSee('แชร์แมพ')
            ->assertSee('คัดลอกลิงก์')
            ->assertSee('ตั้งค่าร้าน &amp; ค่าส่งระยะทาง', false);

        // 4. Guest MUST receive 401 on /order/store-settings
        auth()->logout();
        $this->postJson('/order/store-settings?store=trust-map-sync', [
            'branch_name' => 'Blocked',
        ])->assertStatus(401);

        // 5. Store Admin saves custom settings, map link, and tiered fee rules -> syncs with Rider Hub & Checkout
        $this->post('/s/trust-map-sync/login', [
            'email' => 'owner.maps@trust.test',
            'password' => 'TrustMap123!',
        ])->assertRedirect();

        $saveRes = $this->postJson('/order/store-settings?store=trust-map-sync', [
            'store_name' => 'TRUST.',
            'branch_name' => 'สาขามหาวิทยาลัยฟาฏอนี',
            'branch_count' => 1,
            'address' => 'มหาวิทยาลัยฟาฏอนี ต.เขาตูม อ.ยะรัง จ.ปัตตานี',
            'hours' => 'เปิดทุกวัน 08:00 – 21:00 น.',
            'phone' => '081-222-3333',
            'delivery_note' => 'ส่งด่วนรอบ ม.ฟาฏอนี ~15 นาที',
            'map_url' => $fatoniUrl,
            'delivery_fee_enabled' => true,
            'delivery_free_km' => 1,
            'delivery_rate_per_km' => 5,
            'delivery_base_fee' => 0,
            'delivery_max_km' => 5,
            'delivery_rounding_mode' => 'ceil',
            'delivery_fee_tiers' => [
                ['up_to_km' => 3, 'rate_per_km' => 5],
                ['up_to_km' => null, 'rate_per_km' => 10],
            ],
        ])->assertOk()->assertJsonPath('success', true);

        $this->assertEqualsWithDelta(6.5986936, (float) $saveRes->json('store.store_lat'), 0.00001);
        $this->assertEqualsWithDelta(101.3435207, (float) $saveRes->json('store.store_lng'), 0.00001);

        // Verify Rider Hub immediately uses the synced store origin coordinates
        $riderState = $this->getJson('/rider/state?_sc=trust-map-sync')->assertOk();
        $this->assertEqualsWithDelta(6.5986936, (float) $riderState->json('store.lat'), 0.00001);
        $this->assertEqualsWithDelta(101.3435207, (float) $riderState->json('store.lng'), 0.00001);

        // Verify Checkout calculates fee server-side & rejects exceeding max_km (5 km)
        $product = null;
        \App\Services\TenantDatabaseManager::runOnStore($trust, function () use (&$product) {
            $product = Product::first();
        });
        $this->assertNotNull($product);

        // ~1.8 km north of Fatoni University -> ceil(0.8) = 1 km -> ฿5
        $nearRes = $this->postJson('/order/submit?store=trust-map-sync', [
            'customer_name' => 'ลูกค้าใกล้มอ',
            'customer_phone' => '0811112222',
            'delivery_address' => 'หอพักหน้ามอ',
            'delivery_lat' => 6.6150,
            'delivery_lng' => 101.3435,
            'pickup_time' => 'เดลิเวอรี่: หอพักหน้ามอ',
            'payment_method' => 'cod',
            'items' => [['product_id' => $product->id, 'quantity' => 1, 'cooking_type' => 'custom']],
        ])->assertOk()->assertJsonPath('success', true);
        $this->assertSame(5.0, (float) $nearRes->json('delivery_fee'));
        $this->assertEquals((float) $product->price_per_stick + 5.0, (float) $nearRes->json('total_amount'));

        // ~9 km away (exceeds max_km=5) -> 422
        $this->postJson('/order/submit?store=trust-map-sync', [
            'customer_name' => 'ลูกค้าไกล',
            'customer_phone' => '0811113333',
            'delivery_address' => 'นอกเขต',
            'delivery_lat' => 6.5411,
            'delivery_lng' => 101.2804,
            'pickup_time' => 'เดลิเวอรี่: นอกเขต',
            'payment_method' => 'cod',
            'items' => [['product_id' => $product->id, 'quantity' => 1, 'cooking_type' => 'custom']],
        ])->assertStatus(422);
    }

    public function test_promotions_manager_baht_percent_selected_menus_1mb_poster_and_popup_settings(): void
    {
        $users = $this->seedCoreUsers();
        $root = $users['root'];

        $this->actingAs($root)->get('/order?admin=1')
            ->assertOk()
            ->assertSee('สร้างโปรโมชั่น')
            ->assertSee('btn-menu-create-promo', false)
            ->assertSee('promo-manager-modal', false)
            ->assertSee('promo-auto-popup-modal', false)
            ->assertSee('promo-poster-viewer-modal', false);

        $this->get('/order/chat')
            ->assertOk()
            ->assertSee('promo-auto-popup-modal', false);

        $this->get('/order/rewards')
            ->assertOk()
            ->assertSee('promo-auto-popup-modal', false);

        // Guest MUST get 401
        auth()->logout();
        $this->postJson('/order/promotions', ['title' => 'Blocked'])->assertStatus(401);
        $this->postJson('/order/promotions/popup-settings', [
            'popup_enabled' => true,
            'popup_on_open' => true,
            'popup_interval_enabled' => true,
            'popup_interval_minutes' => 5,
        ])->assertStatus(401);

        // Non-admin employee MUST get 403
        $employee = $users['somchai'];
        $this->actingAs($employee)->postJson('/order/promotions', [
            'title' => 'Denied',
            'discount_type' => 'baht',
            'discount_value' => 10,
            'apply_scope' => 'all',
        ])->assertStatus(403);

        // Admin creates products for selective menu discount tests
        $cat = \App\Models\Category::firstOrCreate(['slug' => 'promo-cat'], ['name' => 'หมวดโปรโมชั่น', 'is_active' => true, 'sort_order' => 99]);
        $p1 = Product::create([
            'category_id' => $cat->id,
            'name' => 'ชาไทยเย็น',
            'price_per_stick' => 100,
            'stock_sticks' => 50,
            'is_available' => true,
            'sort_order' => 1,
        ]);
        $p2 = Product::create([
            'category_id' => $cat->id,
            'name' => 'กาแฟดำ',
            'price_per_stick' => 100,
            'stock_sticks' => 50,
            'is_available' => true,
            'sort_order' => 2,
        ]);

        // Poster > 1 MB MUST be rejected with 422
        $tooBig = 'data:image/jpeg;base64,' . base64_encode(str_repeat('A', 1050000));
        $this->actingAs($root)->postJson('/order/promotions', [
            'title' => 'Oversized Poster',
            'discount_type' => 'baht',
            'discount_value' => 10,
            'apply_scope' => 'all',
            'poster_base64' => $tooBig,
        ])->assertStatus(422);

        // Valid tiny JPEG poster (<= 1 MB)
        $tinyPng = 'data:image/png;base64,' . base64_encode(base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='
        ));

        // 1. Percent promo scoped ONLY to p1 (20% off, max ฿50)
        $pctRes = $this->actingAs($root)->postJson('/order/promotions', [
            'title' => 'ลด 20% เฉพาะชาไทย',
            'code' => 'THAI20',
            'description' => 'พิเศษสำหรับเมนูชาไทยเท่านั้น',
            'discount_type' => 'percent',
            'discount_value' => 20,
            'min_order_amount' => 50,
            'max_discount_baht' => 50,
            'apply_scope' => 'selected',
            'product_ids' => [$p1->id],
            'poster_base64' => $tinyPng,
            'is_active' => true,
            'show_in_popup' => true,
        ])->assertOk()->assertJsonPath('success', true);

        $pctId = $pctRes->json('promotion.id');
        $posterUrl = $pctRes->json('promotion.poster_url');
        $this->assertNotEmpty($posterUrl);
        $this->assertStringStartsWith('/media/promos/', $posterUrl);
        $this->get($posterUrl . '?download=1')->assertOk();

        // 2. Baht promo for all menus (฿15 off min ฿50)
        $bahtRes = $this->actingAs($root)->postJson('/order/promotions', [
            'title' => 'ลดทันที 15 บาท',
            'code' => 'FLAT15',
            'discount_type' => 'baht',
            'discount_value' => 15,
            'min_order_amount' => 50,
            'apply_scope' => 'all',
            'is_active' => true,
            'show_in_popup' => false,
        ])->assertOk()->assertJsonPath('success', true);
        $bahtId = $bahtRes->json('promotion.id');

        // Validate THAI20 with only p2 (ineligible) -> 422
        $this->postJson('/order/validate-coupon', [
            'coupon_code' => 'THAI20',
            'subtotal' => 100,
            'items' => [['product_id' => $p2->id, 'quantity' => 1, 'unit_price' => 100]],
        ])->assertStatus(422);

        // Validate THAI20 with p1 (1 x 100) + p2 (2 x 100) -> 20% of 100 ONLY = ฿20
        $this->postJson('/order/validate-coupon', [
            'coupon_code' => 'THAI20',
            'subtotal' => 300,
            'items' => [
                ['product_id' => $p1->id, 'quantity' => 1, 'unit_price' => 100],
                ['product_id' => $p2->id, 'quantity' => 2, 'unit_price' => 100],
            ],
        ])->assertOk()->assertJsonPath('valid', true)->assertJsonPath('discount', 20);

        // Validate THAI20 with p1 (4 x 100 = 400 -> 20% = 80, capped at max ฿50!)
        $this->postJson('/order/validate-coupon', [
            'coupon_code' => 'THAI20',
            'subtotal' => 400,
            'items' => [['product_id' => $p1->id, 'quantity' => 4, 'unit_price' => 100]],
        ])->assertOk()->assertJsonPath('valid', true)->assertJsonPath('discount', 50);

        // Submit real order with THAI20 -> discount ฿50 applied server-side!
        $orderRes = $this->postJson('/order/submit', [
            'customer_name' => 'ลูกค้าโปร',
            'customer_phone' => '0898887777',
            'pickup_time' => 'รับทันที',
            'payment_method' => 'cod',
            'coupon_code' => 'THAI20',
            'items' => [['product_id' => $p1->id, 'quantity' => 4, 'cooking_type' => 'custom']],
        ])->assertOk()->assertJsonPath('success', true);
        $this->assertEquals(350.0, (float) $orderRes->json('total_amount'));

        // Validate FLAT15 for all menus
        $this->postJson('/order/validate-coupon', [
            'coupon_code' => 'FLAT15',
            'subtotal' => 100,
            'items' => [['product_id' => $p2->id, 'quantity' => 1, 'unit_price' => 100]],
        ])->assertOk()->assertJsonPath('valid', true)->assertJsonPath('discount', 15);

        // Save popup notification switches (on_open + 5-min repeat interval)
        $this->actingAs($root)->postJson('/order/promotions/popup-settings', [
            'popup_enabled' => true,
            'popup_on_open' => true,
            'popup_interval_enabled' => true,
            'popup_interval_minutes' => 5,
        ])->assertOk()
            ->assertJsonPath('config.popup_enabled', true)
            ->assertJsonPath('config.popup_on_open', true)
            ->assertJsonPath('config.popup_interval_enabled', true)
            ->assertJsonPath('config.popup_interval_minutes', 5);

        // GET /order/promotions returns popup list containing only THAI20 (show_in_popup=true)
        $listRes = $this->getJson('/order/promotions')->assertOk();
        $popupCodes = array_column($listRes->json('config.popup_promotions'), 'code');
        $this->assertSame(['THAI20'], $popupCodes);

        // Delete FLAT15 (keeps THAI20 and starter defaults until explicitly deleted)
        $this->actingAs($root)->deleteJson('/order/promotions/' . $bahtId)->assertOk()->assertJsonPath('success', true);
        $afterCodes = array_column($this->getJson('/order/promotions')->json('config.promotions'), 'code');
        $this->assertNotContains('FLAT15', $afterCodes);
        $this->assertContains('THAI20', $afterCodes);
    }

    public function test_reviews_monochrome_anonymous_admin_reveal_and_500kb_photo(): void
    {
        $users = $this->seedCoreUsers();
        $root = $users['root'];
        $employee = $users['somchai'];

        // Upload > 500 KB MUST be rejected with 422
        $tooBig = 'data:image/jpeg;base64,' . base64_encode(str_repeat('B', 520000));
        $this->postJson('/order/rewards/upload-image', [
            'image_base64' => $tooBig,
        ])->assertStatus(422);

        // Valid tiny PNG <= 500 KB persists to /media/reviews/ and is viewable/downloadable
        $tinyPng = 'data:image/png;base64,' . base64_encode(base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='
        ));
        $upRes = $this->postJson('/order/rewards/upload-image', [
            'image_base64' => $tinyPng,
        ])->assertOk()->assertJsonPath('success', true);

        $reviewImgUrl = $upRes->json('url');
        $this->assertStringStartsWith('/media/reviews/', $reviewImgUrl);
        $this->get($reviewImgUrl . '?download=1')->assertOk();

        // Guest customer submits anonymous review with uploaded image
        $subRes = $this->postJson('/order/rewards/review', [
            'customer_name' => 'ซ่อนลับพิเศษ',
            'customer_phone' => '0897776655',
            'rating' => 5,
            'comment' => 'กาแฟหอมอร่อยมากครับ รีวิวไม่ระบุตัวตน',
            'favorite_dishes' => 'ลาเต้เย็น',
            'image_url' => $reviewImgUrl,
            'is_anonymous' => true,
        ])->assertOk()->assertJsonPath('success', true);

        // JSON response for guest MUST mask identity
        $this->assertSame('ไม่ระบุตัวตน', $subRes->json('review.customer_name'));
        $this->assertSame('', $subRes->json('review.customer_phone'));
        $this->assertTrue((bool) $subRes->json('review.is_anonymous'));

        // Different guest IP MUST mask identity completely across entire HTML, hide admin reveal switch, and allow fullscreen image view
        $guestHtml = $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.55'])
            ->get('/order/rewards?phone=0810000000')
            ->assertOk()
            ->assertSee('review-anonymous-switch', false)
            ->assertSee('image-viewer-modal', false)
            ->assertSee('image-viewer-download', false)
            ->assertSee('ไม่ระบุตัวตน')
            ->assertSee($reviewImgUrl, false)
            ->assertDontSee('admin-reveal-anon-switch', false)
            ->assertDontSee('data-real-name=', false)
            ->assertDontSee('ซ่อนลับพิเศษ')
            ->assertDontSee('0897776655')
            ->assertDontSee('📷')
            ->assertDontSee('🚀')
            ->getContent();
        $this->assertStringNotContainsString('รับทันที +1 แต้ม 🎁', $guestHtml);

        // Non-admin employee (different IP) MUST NOT see admin reveal switch or real identity
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.56'])
            ->actingAs($employee)->get('/order/rewards?phone=0810000000')
            ->assertOk()
            ->assertDontSee('admin-reveal-anon-switch', false)
            ->assertDontSee('ซ่อนลับพิเศษ')
            ->assertDontSee('0897776655')
            ->assertSee($reviewImgUrl, false);

        // Admin MUST see admin reveal switch, real identity inside hidden data attributes, and clickable image
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.57'])
            ->actingAs($root)->get('/order/rewards?phone=0810000000')
            ->assertOk()
            ->assertSee('admin-reveal-anon-switch', false)
            ->assertSee('data-real-name="ซ่อนลับพิเศษ"', false)
            ->assertSee('data-real-phone="0897776655"', false)
            ->assertSee($reviewImgUrl, false);
    }

    public function test_order_tracking_cards_show_thai_date_prominent_time_and_daily_queue_number(): void
    {
        $cat = \App\Models\Category::firstOrCreate(['slug' => 'trk-cat'], ['name' => 'หมวดทดสอบ', 'is_active' => true, 'sort_order' => 1]);
        $product = Product::create([
            'category_id' => $cat->id,
            'name' => 'เอสเปรสโซ่เย็น',
            'price_per_stick' => 65,
            'stock_sticks' => 50,
            'is_available' => true,
            'sort_order' => 1,
        ]);

        $submitRes = $this->postJson('/order/submit', [
            'customer_name' => 'ลูกค้าทดสอบเวลา',
            'customer_phone' => '0812349999',
            'pickup_time' => 'รับทันที',
            'payment_method' => 'cod',
            'items' => [['product_id' => $product->id, 'quantity' => 1, 'cooking_type' => 'custom']],
        ])->assertOk()->assertJsonPath('success', true);

        $orderNo = $submitRes->json('order_no');
        $dailyQ = $submitRes->json('daily_queue_number');
        $dateTh = $submitRes->json('order_date_th');
        $timeTh = $submitRes->json('order_time_th');

        $this->assertNotEmpty($dailyQ);
        $this->assertMatchesRegularExpression('/^\d{2}$/', $dailyQ);
        $this->assertMatchesRegularExpression('/^\d{2}\/\d{2}\/\d{4}$/', $dateTh);
        $this->assertMatchesRegularExpression('/^\d{2}:\d{2}$/', $timeTh);

        $this->get('/order')
            ->assertOk()
            ->assertSee('success-daily-queue', false)
            ->assertSee('success-order-date', false)
            ->assertSee('success-order-time', false);

        $this->get('/order/chat?order_no=' . urlencode($orderNo))
            ->assertOk()
            ->assertSee('คิวรายวัน')
            ->assertSee('#' . $dailyQ)
            ->assertSee($dateTh)
            ->assertSee($timeTh);

        $this->get('/order/track/' . urlencode($orderNo))
            ->assertOk()
            ->assertSee('คิวรายวัน')
            ->assertSee('#' . $dailyQ)
            ->assertSee($dateTh)
            ->assertSee($timeTh);
    }

    public function test_online_hub_uses_silent_realtime_sync_without_iframe_reload_or_502_burst(): void
    {
        $users = $this->seedCoreUsers();
        $root = $users['root'];

        $this->actingAs($root)->get('/order/hub')
            ->assertOk()
            ->assertSee('id="frame-order"', false)
            ->assertSee('id="frame-chat"', false)
            ->assertSee('id="frame-rewards"', false)
            ->assertSee("type === 'online_order_created'", false)
            ->assertSee("type === 'online_state_updated'", false)
            ->assertSee("const onlineHubFrame = document.getElementById('frame-order')", false)
            ->assertSee("currMainGuard.querySelector('iframe')", false);

        $this->get('/order')
            ->assertOk()
            ->assertSee("type: 'online_order_created'", false)
            ->assertSee('__catLiveInFlight', false)
            ->assertSee('__catLiveBackoffUntil', false);

        $this->get('/order/chat')
            ->assertOk()
            ->assertSee('let ACTIVE_ORDER_NO =', false)
            ->assertSee('__chatPollInFlight', false)
            ->assertSee('__statusPollInFlight', false)
            ->assertSee("ev.data.type === 'online_order_created'", false)
            ->assertSee("ev.data.type === 'online_state_updated'", false)
            ->assertSee('if (!document.hidden) pollCustomerChatMessages()', false);

        $this->get('/order/rewards')
            ->assertOk()
            ->assertSee('refreshRewardsSilent', false)
            ->assertSee('MAX_REDEEM_SELECTABLE_LIVE', false)
            ->assertSee("ev.data.type === 'online_order_created'", false)
            ->assertDontSee('window.location.reload()', false);
    }

    public function test_rider_dispatch_buttons_split_card_and_fast_numeric_keypad(): void
    {
        $users = $this->seedCoreUsers();
        $root = $users['root'];

        MyStore::create([
            'code' => 'TRUST-KP',
            'name' => 'TRUST.',
            'slug' => 'trust-kp',
            'is_primary' => false,
            'status' => 'ACTIVE',
            'store_admin_name' => 'Owner',
            'store_admin_email' => 'owner.kp@trust.test',
            'store_admin_password_hash' => Hash::make('TrustKp123!'),
            'db_connection_type' => 'isolated_snapshot',
            'db_name' => 'pos_trust_kp',
            'sync_isolation_key' => 'iso_trust_kp',
        ]);

        $this->actingAs($root)->get('/rider/dispatch?_sc=trust-kp')
            ->assertOk()
            ->assertSee('bg-emerald-500 hover:bg-emerald-600 text-white text-[11.5px] font-bold shadow-xs cursor-pointer transition">รับงานส่ง</button>', false)
            ->assertSee('bg-rose-600 hover:bg-rose-700 text-white text-[11.5px] font-bold shadow-xs cursor-pointer transition">รับอาหารแล้ว / ออกส่ง</button>', false)
            ->assertDontSee('data-pm="already_paid"', false)
            ->assertDontSee('สด + โอน')
            ->assertSee('data-pm="split"', false)
            ->assertSee('แบ่งจ่าย')
            ->assertSee('deliver-amount-card', false)
            ->assertSee('รับเงินสด (บาท)')
            ->assertSee('ยอดเงินโอน (บาท)')
            ->assertDontSee('รับเงินสดจากลูกค้า (บาท)')
            ->assertDontSee('ยอดโอนเข้าบัญชีร้าน (บาท)')
            ->assertSee('deliver-keypad-panel', false)
            ->assertSee('ซ่อนแป้นพิมพ์')
            ->assertSee('ล้างค่า (C)')
            ->assertSee('✓ เสร็จสิ้น')
            ->assertSee('pod-btn aspect-square', false);
    }

    public function test_trust_iconic_avatar_system_tiers_2_shuffles_300kb_unlock_and_moderation(): void
    {
        $users = $this->seedCoreUsers();
        $root = $users['root'];
        $employee = $users['somchai'];

        // 1. Primary non-TRUST store MUST keep avatar system disabled
        $this->actingAs($root)->get('/order?admin=1')
            ->assertOk()
            ->assertDontSee('btn-menu-avatar-library', false)
            ->assertDontSee('customer-avatar-picker-modal', false);
        $this->getJson('/order/avatars/state')->assertOk()->assertJsonPath('enabled', false);

        // 2. Tier resolution covers Bronze / Silver / Gold / Platinum strictly
        $this->assertSame('Bronze', \App\Support\AvatarHelper::resolveMemberTier(0, 0)['label']);
        $this->assertSame('Silver', \App\Support\AvatarHelper::resolveMemberTier(3, 0)['label']);
        $this->assertSame('Gold', \App\Support\AvatarHelper::resolveMemberTier(6, 0)['label']);
        $this->assertSame('Platinum', \App\Support\AvatarHelper::resolveMemberTier(10, 0)['label']);

        // 3. Provision isolated TRUST. store
        MyStore::create([
            'code' => 'TRUST-AV',
            'name' => 'TRUST.',
            'slug' => 'trust-av',
            'is_primary' => false,
            'status' => 'ACTIVE',
            'store_admin_name' => 'Owner Trust',
            'store_admin_email' => 'owner.av@trust.test',
            'store_admin_password_hash' => Hash::make('TrustAv123!'),
            'db_connection_type' => 'isolated_snapshot',
            'db_name' => 'pos_trust_av',
            'sync_isolation_key' => 'iso_trust_av',
        ]);

        // UI renders on TRUST. with picker, cropper, admin library, skip & 2-shuffle buttons
        $this->actingAs($root)->get('/order?store=trust-av&admin=1')
            ->assertOk()
            ->assertSee('btn-menu-avatar-library', false)
            ->assertSee('customer-avatar-picker-modal', false)
            ->assertSee('avatar-crop-modal', false)
            ->assertSee('avatar-library-modal', false)
            ->assertSee('ข้ามไปก่อน')
            ->assertSee('สุ่มให้ฉัน (เหลือ 2 ครั้ง)');

        $this->get('/order/rewards?store=trust-av')
            ->assertOk()
            ->assertSee('เปลี่ยนอวาตาร์')
            ->assertSee('Bronze');

        // Guest 401 & Employee 403 on admin routes
        auth()->logout();
        $this->postJson('/order/avatars/admin/upload?store=trust-av', ['image_base64' => 'x'])->assertStatus(401);
        $this->actingAs($employee)->postJson('/order/avatars/admin/upload?store=trust-av', ['image_base64' => 'x'])->assertStatus(403);

        // Admin rejects > 300 KB avatar with 422
        $tooBig = 'data:image/jpeg;base64,' . base64_encode(str_repeat('Z', 315000));
        $this->actingAs($root)->postJson('/order/avatars/admin/upload?store=trust-av', [
            'image_base64' => $tooBig,
            'label' => 'Too Big',
        ])->assertStatus(422);

        // Admin uploads valid <= 300 KB locked avatar (requires 5 points)
        $tinyPng = 'data:image/png;base64,' . base64_encode(base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='
        ));
        $upRes = $this->actingAs($root)->postJson('/order/avatars/admin/upload?store=trust-av', [
            'image_base64' => $tinyPng,
            'label' => 'Trust VIP Gold',
            'category' => 'VIP',
            'unlock_type' => 'points',
            'unlock_value' => 5,
        ])->assertOk()->assertJsonPath('success', true);

        $lockedId = $upRes->json('avatar.id');
        $uploadedUrl = $upRes->json('avatar.url');
        $this->assertStringStartsWith('/media/avatars/', $uploadedUrl);

        // Guest customer with 0 pts CANNOT select locked avatar -> 422
        auth()->logout();
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.88'])
            ->postJson('/order/avatars/select?store=trust-av', [
                'avatar_id' => $lockedId,
                'device_key' => 'dev_av_test_1',
            ])->assertStatus(422);

        // Lucky Shuffle strictly allows ONLY 2 shuffles per device/IP -> 3rd returns 422
        $s1 = $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.88'])
            ->postJson('/order/avatars/shuffle?store=trust-av', ['device_key' => 'dev_av_test_1'])
            ->assertOk()->assertJsonPath('shuffle_remaining', 1);
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.88'])
            ->postJson('/order/avatars/shuffle?store=trust-av', [
                'device_key' => 'dev_av_test_1',
                'current_url' => $s1->json('picked.url'),
            ])
            ->assertOk()->assertJsonPath('shuffle_remaining', 0);
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.88'])
            ->postJson('/order/avatars/shuffle?store=trust-av', ['device_key' => 'dev_av_test_1'])
            ->assertStatus(422);

        // Customer uploads own custom avatar (<= 300 KB) + nickname -> logged for moderation
        $custSave = $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.88'])
            ->postJson('/order/avatars/select?store=trust-av', [
                'custom_avatar_base64' => $tinyPng,
                'customer_name' => 'คุณมินตรา',
                'device_key' => 'dev_av_test_1',
            ])->assertOk()->assertJsonPath('profile.avatar_is_custom', true);
        $this->assertStringStartsWith('/media/avatars/', $custSave->json('profile.avatar_url'));

        // Admin views moderation queue & resets customer back to store default
        $modRes = $this->actingAs($root)->getJson('/order/avatars/admin/moderation?store=trust-av')
            ->assertOk();
        $modItems = $modRes->json('items');
        $this->assertNotEmpty($modItems);
        $modId = $modItems[0]['id'];
        $this->actingAs($root)->postJson('/order/avatars/admin/reset-customer?store=trust-av', [
            'id' => $modId,
            'ip' => $modItems[0]['ip'],
            'device_key' => $modItems[0]['device_key'],
        ])->assertOk()->assertJsonPath('items', []);

        // Admin uses uploaded avatar as shop logo in 1 tap
        $this->actingAs($root)->postJson('/order/avatars/admin/use-as-shop?store=trust-av', [
            'url' => $uploadedUrl,
        ])->assertOk()->assertJsonPath('logo_url', $uploadedUrl);
    }

    public function test_save_map_button_generates_receipt_bill_without_stepper_and_with_qr_code_map(): void
    {
        $res = $this->get('/order')
            ->assertOk()
            ->assertSee('lastSubmittedOrderReceipt =', false)
            ->assertSee('async function saveStoreMapCard()', false)
            ->assertSee('QR CODE MAP')
            ->assertSee('สแกนเพื่อเปิดแผนที่')
            ->assertSee('นำทางไปร้าน')
            ->assertSee('คิวอาร์โค้ดนี้สำหรับพาโลเคชั่นไปยัง')
            ->assertSee('loadCanvasImageSafe')
            ->assertSee('api.qrserver.com/v1/create-qr-code/', false)
            ->assertSee('saved-map-bill-preview-modal', false)
            ->assertSee('saved-map-bill-preview-img', false)
            ->assertSee('btn-download-saved-map-bill', false)
            ->assertSee('downloadSavedMapBillPng', false)
            ->assertSee('closeSavedMapBillPreview', false)
            ->assertSee('<span>บันทึก</span>', false);

        // Ensure the removed status/stepper section (Image 4) and removed top skyline banner/logo
        // are NOT present inside saveStoreMapCard, that output is high-DPI JPG with preserved aspect ratio,
        // and that saveStoreMapCard previews the image first before downloading on click.
        $html = $res->getContent();
        $fnStart = strpos($html, 'async function saveStoreMapCard()');
        $this->assertNotFalse($fnStart);
        $fnEnd = strpos($html, 'let __pendingSavedMapBill = null;', $fnStart);
        $this->assertNotFalse($fnEnd);
        $saveFnOnly = substr($html, $fnStart, $fnEnd - $fnStart);
        $this->assertStringNotContainsString('รอร้านค้ายืนยันออร์เดอร์', $saveFnOnly);
        $this->assertStringNotContainsString('กำลังดำเนินการ...', $saveFnOnly);
        $this->assertStringNotContainsString('Soft Skyline Silhouette', $saveFnOnly);
        $this->assertStringNotContainsString('bannerGrad', $saveFnOnly);
        $this->assertStringNotContainsString('logoImg', $saveFnOnly);
        $this->assertStringNotContainsString('.slice(0, 34)', $saveFnOnly);
        $this->assertStringContainsString("canvas.toDataURL('image/jpeg', 0.95)", $saveFnOnly);
        $this->assertStringContainsString('${fileTag}.jpg', $saveFnOnly);
        $this->assertStringContainsString('const SCALE = 2;', $saveFnOnly);
        $this->assertStringContainsString('document.fonts.ready', $saveFnOnly);
        $this->assertStringContainsString('Math.min(maxQr / nw, maxQr / nh)', $saveFnOnly);
        $this->assertStringContainsString("previewModal.classList.remove('hidden')", $saveFnOnly);
        $this->assertStringNotContainsString('link.click()', $saveFnOnly);
    }

    public function test_pickup_preorder_replaces_duplicate_dropdown_and_syncs_table_reservation(): void
    {
        Setting::set('pos_table_limit', '10', 'pos');
        Setting::set('pos_table_statuses_json', json_encode(['2' => 'occupied'], JSON_UNESCAPED_UNICODE), 'pos');
        Setting::set('pos_table_reservations_json', '{}', 'pos');

        // 1. Checkout UI has preorder controls and NO duplicate 'เวลานัดรับ / จองคิว' dropdown
        $this->get('/order')
            ->assertOk()
            ->assertDontSee('เวลานัดรับ / จองคิว')
            ->assertDontSee('cust-pickup-time', false)
            ->assertSee('preorder-pickup-panel', false)
            ->assertSee('preorder-arrival-time', false)
            ->assertSee('preorder-table-grid-wrap', false)
            ->assertSee('preorder-note', false)
            ->assertSee('รายละเอียดสั่งล่วงหน้า (รับที่ร้าน)')
            ->assertSee('window.__POS_TABLES__', false);

        // 2. Submitting pickup preorder with arrival_time + table_number + preorder_note
        //    must NOT become delivery, must persist note & sync POS table reservation
        $cat = Category::firstOrCreate(['slug' => 'preorder-test'], ['name' => 'เครื่องดื่มทดสอบ', 'sort_order' => 1]);
        $product = Product::create([
            'category_id' => $cat->id,
            'name' => 'ลาเต้เย็นทดสอบ',
            'price_per_stick' => 70,
            'stock_sticks' => 50,
            'is_available' => true,
            'sort_order' => 1,
        ]);
        $res = $this->postJson('/order/submit', [
            'customer_name' => 'คุณต้น',
            'customer_phone' => '0812345678',
            'ordering_method' => 'pickup',
            'customer_address' => 'หอพักเดิมที่จำจาก IP',
            'pickup_time' => 'โต๊ะ 5 · สั่งล่วงหน้า 18:30 น.',
            'table_number' => '5',
            'table_source' => 'preorder',
            'arrival_time' => '18:30',
            'preorder_note' => 'มาถึงแล้วค่อยชง แยกน้ำแข็ง',
            'payment_method' => 'promptpay',
            'awaiting_payment' => true,
            'notes' => 'รับที่ร้าน/สั่งล่วงหน้า · สั่งล่วงหน้า 18:30 น. · โต๊ะ 5 · หมายเหตุ: มาถึงแล้วค่อยชง แยกน้ำแข็ง',
            'items' => [[
                'product_id' => $product->id,
                'quantity' => 2,
                'cooking_type' => 'custom',
            ]],
        ])->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('table_number', '5')
            ->assertJsonPath('arrival_time', '18:30')
            ->assertJsonPath('preorder_note', 'มาถึงแล้วค่อยชง แยกน้ำแข็ง');

        $orderNo = $res->json('order_no');
        $order = Order::where('order_no', $orderNo)->firstOrFail();
        $this->assertNull($order->delivery_address);
        $this->assertSame(0.0, (float) $order->delivery_fee);
        $this->assertStringContainsString('โต๊ะ 5', $order->pickup_time);
        $this->assertStringContainsString('18:30', $order->pickup_time);
        $this->assertStringContainsString('มาถึงแล้วค่อยชง แยกน้ำแข็ง', $order->notes);

        $statuses = json_decode((string) Setting::get('pos_table_statuses_json', '{}'), true);
        $reservations = json_decode((string) Setting::get('pos_table_reservations_json', '{}'), true);
        $this->assertSame('reserved', $statuses['5'] ?? null);
        $this->assertSame('18:30', $reservations['5']['reserved_time'] ?? null);
        $this->assertSame('มาถึงแล้วค่อยชง แยกน้ำแข็ง', $reservations['5']['notes'] ?? null);
        $this->assertSame($orderNo, $reservations['5']['order_no'] ?? null);
        $this->assertSame(2, $reservations['5']['menu_items'][0]['qty'] ?? null);

        // 3. Another customer cannot double-book the already-reserved table 5
        $this->postJson('/order/submit', [
            'customer_name' => 'คุณบี',
            'customer_phone' => '0899990000',
            'ordering_method' => 'pickup',
            'pickup_time' => 'โต๊ะ 5 · สั่งล่วงหน้า 18:45 น.',
            'table_number' => '5',
            'table_source' => 'preorder',
            'arrival_time' => '18:45',
            'payment_method' => 'cash',
            'items' => [[
                'product_id' => $product->id,
                'quantity' => 1,
                'cooking_type' => 'custom',
            ]],
        ])->assertStatus(422)
            ->assertJsonPath('success', false);
    }

    public function test_instore_order_goes_to_draft_supports_table_assignment_and_approves_to_kitchen(): void
    {
        $users = $this->seedCoreUsers();
        $cat = Category::firstOrCreate(['slug' => 'instore-test'], ['name' => 'เมนูหน้าร้านทดสอบ', 'sort_order' => 1]);
        $product = Product::create([
            'category_id' => $cat->id,
            'name' => 'อเมริกาโน่เย็นทดสอบ',
            'price_per_stick' => 60,
            'stock_sticks' => 50,
            'is_available' => true,
            'sort_order' => 1,
        ]);
        Setting::set('pos_table_limit', '12', 'pos');
        Setting::set('pos_table_statuses_json', '{}', 'pos');
        Setting::set('pos_table_reservations_json', '{}', 'pos');

        // 1. Storefront renames "จองคิว" -> "สั่งหน้าร้าน"
        $this->get('/order')
            ->assertOk()
            ->assertSee('สั่งหน้าร้าน')
            ->assertDontSee('>จองคิว<', false)
            ->assertSee('ส่งเข้าบิลร่าง');

        // 2. Submitting "สั่งหน้าร้าน" (ordering_method = booking) creates unpaid draft awaiting approval
        $submitRes = $this->postJson('/order/submit', [
            'customer_name' => 'คุณเมย์',
            'customer_phone' => '0865554444',
            'ordering_method' => 'booking',
            'pickup_time' => 'สั่งหน้าร้าน (รออนุมัติ) · 14:30 น.',
            'arrival_time' => '14:30',
            'preorder_note' => 'หวานน้อย',
            'payment_method' => 'promptpay',
            'awaiting_payment' => true,
            'items' => [[
                'product_id' => $product->id,
                'quantity' => 2,
                'cooking_type' => 'custom',
            ]],
        ])->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('is_instore_draft', true);

        $order = Order::where('order_no', $submitRes->json('order_no'))->firstOrFail();
        $this->assertSame('pending', $order->status);
        $this->assertSame('unpaid', $order->payment_status);
        $this->assertStringContainsString('รออนุมัติ', (string) $order->pickup_time);

        // 3. Before approval: appears in POS Drafts (flagged is_instore_online = true), NOT in Kitchen Display
        $draftsRes = $this->actingAs($users['root'])->getJson('/pos/drafts')
            ->assertOk()
            ->assertJsonPath('count', 1)
            ->assertJsonPath('drafts.0.is_instore_online', true)
            ->assertJsonPath('drafts.0.order_no', $order->order_no);
        $this->assertNotEmpty($draftsRes->json('drafts.0.id'));

        $this->actingAs($users['root'])->get('/pos/kitchen')
            ->assertOk()
            ->assertDontSee($order->order_no, false);

        // Check POS draft UI contains toolbar (search, 4/5/6 cols default 5, sort, 2 source filters),
        // Image 2 queue/date/time block (replacing old timeline bar), optional table picker, & 2 instore buttons
        $posRes = $this->actingAs($users['root'])->get('/pos')
            ->assertOk()
            ->assertSee('openDraftTablePicker', false)
            ->assertSee('อนุมัติออเดอร์')
            ->assertSee('แก้ไขออเดอร์')
            ->assertSee('pos-draft-table-picker-modal', false)
            ->assertSee('pos-drafts-toolbar', false)
            ->assertSee('pos-drafts-search-input', false)
            ->assertSee('pos-drafts-cols-switcher', false)
            ->assertSee('pos-drafts-sort-select', false)
            ->assertSee('data-draft-cols="4"', false)
            ->assertSee('data-draft-cols="5"', false)
            ->assertSee('data-draft-cols="6"', false)
            ->assertSee('let posDraftsCols = 5;', false)
            ->assertSee('data-draft-filter="instore_online"', false)
            ->assertSee('data-draft-filter="pos"', false)
            ->assertSee('แบบร่าง POS')
            ->assertSee('คิวรายวัน');
        $this->assertStringNotContainsString('Live Progress Timeline', $posRes->getContent());

        // Ensure draft API returns daily queue, Thai date, and Thai time fields
        $draftsRes
            ->assertJsonStructure(['drafts' => [['daily_queue_number', 'order_date_th', 'order_time_th']]]);

        // 4. Optional table assignment works from draft modal and syncs POS table state
        $this->actingAs($users['root'])->postJson("/pos/drafts/{$order->id}/assign-table", [
            'table_number' => '7',
        ])->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('table_number', '7');

        $order->refresh();
        $this->assertStringContainsString('โต๊ะ 7', (string) $order->pickup_time);
        $statuses = json_decode((string) Setting::get('pos_table_statuses_json', '{}'), true);
        $this->assertSame('reserved', $statuses['7'] ?? null);

        // 5. Approve order -> leaves Drafts and enters normal Kitchen Display
        $this->actingAs($users['root'])->postJson("/pos/drafts/{$order->id}/approve")
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('status', 'confirmed')
            ->assertJsonPath('drafts_count', 0);

        $order->refresh();
        $this->assertSame('confirmed', $order->status);
        $this->assertStringNotContainsString('รออนุมัติ', (string) $order->pickup_time);
        $this->assertStringContainsString('โต๊ะ 7', (string) $order->pickup_time);

        $this->actingAs($users['root'])->get('/pos/kitchen')
            ->assertOk()
            ->assertSee($order->order_no, false);
    }

    public function test_rider_issue_modal_has_two_step_cancel_order_with_reason_options(): void
    {
        $users = $this->seedCoreUsers();
        $trust = MyStore::create([
            'code' => 'TRUST-CN',
            'slug' => 'trust-cancel-test',
            'name' => 'TRUST.',
            'short_name' => 'TAWARUT',
            'is_primary' => false,
            'status' => 'ACTIVE',
            'store_admin_name' => 'Admin',
            'store_admin_email' => LoginLandingResolver::ROOT_SUPER_ADMIN_EMAIL,
            'store_admin_password_hash' => Hash::make('TrustPass88!'),
            'db_connection_type' => 'isolated_snapshot',
            'db_name' => 'pos_trust_cancel_test',
            'sync_isolation_key' => 'iso_trust_cancel_test',
        ]);
        $this->post('/login', [
            'email' => LoginLandingResolver::ROOT_SUPER_ADMIN_EMAIL,
            'password' => 'RootSecret99!',
        ])->assertRedirect();
        $this->get('/s/trust-cancel-test/enter')->assertRedirect();

        $order = null;
        $orderNo = 'MS-ONL-CANCEL-' . strtoupper(uniqid());
        \App\Services\TenantDatabaseManager::runOnStore($trust, function () use (&$order, $orderNo) {
            $cat = Category::firstOrCreate(['slug' => 'rider-cancel-cat'], ['name' => 'กาแฟทดสอบ', 'sort_order' => 1]);
            $product = Product::create([
                'category_id' => $cat->id,
                'name' => 'ลาเต้ไรเดอร์ทดสอบ',
                'price_per_stick' => 70,
                'stock_sticks' => 50,
                'is_available' => true,
                'sort_order' => 1,
            ]);
            $order = Order::create([
                'order_no' => $orderNo,
                'queue_number' => 'G99',
                'order_type' => 'online',
                'customer_name' => 'คุณทดสอบยกเลิก',
                'customer_phone' => '0811112222',
                'pickup_time' => 'เดลิเวอรี่: หน้ามอ',
                'delivery_address' => 'หน้ามอ',
                'status' => 'confirmed',
                'payment_method' => 'cash',
                'payment_status' => 'unpaid',
                'is_cod' => true,
                'subtotal' => 70,
                'total_amount' => 70,
                'rider_status' => 'assigned',
            ]);
            $order->items()->create([
                'product_id' => $product->id,
                'product_name' => $product->name,
                'quantity_sticks' => 1,
                'unit_price' => 70,
                'subtotal' => 70,
                'cooking_type' => 'grill',
                'spiciness_level' => 'none',
            ]);
        });

        // 1. Dispatch view renders cancel button inside issue modal + confirmation modal with reasons
        $this->get('/rider/dispatch?_sc=' . $trust->slug)
            ->assertOk()
            ->assertSee('btn-open-rider-cancel-modal', false)
            ->assertSee('cancel-order-modal', false)
            ->assertSee('ยืนยันยกเลิกออเดอร์')
            ->assertSee('ลูกค้าขอยกเลิกออเดอร์')
            ->assertSee('ติดต่อลูกค้าไม่ได้')
            ->assertSee('ที่อยู่นอกพื้นที่ / หมุดผิด')
            ->assertSee('สินค้าหมด / ทำรายการไม่ทัน');

        // 2. Cancelling with reason updates status to cancelled, appends note, and logs chat message
        $this->postJson("/rider/orders/{$order->id}/cancel?_sc=" . $trust->slug, [
                'cancel_reason' => 'unreachable',
                'note' => 'โทร 3 สายไม่รับ',
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('status', 'cancelled')
            ->assertJsonPath('cancel_reason', 'unreachable')
            ->assertJsonPath('cancel_reason_label', 'ติดต่อลูกค้าไม่ได้');

        \App\Services\TenantDatabaseManager::runOnStore($trust, function () use ($order, $orderNo) {
            $fresh = Order::findOrFail($order->id);
            $this->assertSame('cancelled', $fresh->status);
            $this->assertStringContainsString('ติดต่อลูกค้าไม่ได้', (string) $fresh->notes);
            $this->assertStringContainsString('โทร 3 สายไม่รับ', (string) $fresh->notes);
            $this->assertTrue(
                \App\Models\ChatMessage::where('order_no', $orderNo)
                    ->where('message', 'like', '%ยกเลิกออเดอร์%')
                    ->exists()
            );
        });

        // 3. Cannot cancel twice
        $this->postJson("/rider/orders/{$order->id}/cancel?_sc=" . $trust->slug, [
                'cancel_reason' => 'other',
            ])
            ->assertStatus(422)
            ->assertJsonPath('success', false);
    }
}
