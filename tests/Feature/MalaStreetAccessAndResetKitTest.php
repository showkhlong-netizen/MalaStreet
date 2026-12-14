<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\DataResetSnapshot;
use App\Models\Expense;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MalaStreetAccessAndResetKitTest extends TestCase
{
    use RefreshDatabase;

    public function test_kit_tables_permissions_and_30_day_data_reset_restore_work_end_to_end(): void
    {
        $admin = User::create([
            'name' => 'Munib Salaemae',
            'email' => 'salaemaemunib@gmail.com',
            'password' => Hash::make('1122'),
        ]);

        // 1. Roles & Branches seeded by migration
        $rolesCount = DB::table('roles')->count();
        $this->assertSame(6, $rolesCount);
        $this->assertGreaterThanOrEqual(3, Branch::count());
        $this->assertSame('admin', $admin->getRoleName());
        $this->assertTrue($admin->hasPermission('access.reset.delete'));

        // 2. Seed a POS order and an expense in MalaStreet
        $order = Order::create([
            'order_no' => 'MS-20261114-001',
            'queue_number' => 'A01',
            'order_type' => 'pos',
            'customer_name' => 'ลูกค้าทดสอบ',
            'status' => 'completed',
            'payment_method' => 'cash',
            'payment_status' => 'paid',
            'subtotal' => 150,
            'soup_extra' => 0,
            'discount' => 0,
            'total_amount' => 150,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_name' => 'สามชั้นหม่าล่า',
            'unit_price' => 15,
            'quantity_sticks' => 10,
            'subtotal' => 150,
        ]);

        Expense::create([
            'title' => 'ค่าวัตถุดิบสด',
            'type' => 'daily_operating',
            'category' => 'ingredients',
            'amount' => 500,
            'expense_date' => now()->toDateString(),
        ]);

        // 3. Stats endpoint returns live counts
        $statsRes = $this->actingAs($admin)->getJson('/access/reset/stats?branch_id=ALL');
        $statsRes->assertOk()->assertJsonPath('success', true);
        $this->assertSame(1, $statsRes->json('stats.POS_ORDERS.count'));
        $this->assertEquals(150.0, $statsRes->json('stats.POS_ORDERS.total_amount'));
        $this->assertSame(1, $statsRes->json('stats.DAILY_EXPENSES.count'));

        // 4. Execute Reset for POS_ORDERS (backed up for 30 days)
        $execRes = $this->actingAs($admin)->postJson('/access/reset/execute', [
            'scope_key' => 'POS_ORDERS',
            'date_filter' => 'ALL',
            'branch_id' => 'ALL',
            'confirm_mode' => 'code',
            'confirm_value' => 'RESET',
            'reason' => 'ล้างบิลทดสอบ',
        ]);
        $execRes->assertOk()->assertJsonPath('success', true);
        $snapshotId = $execRes->json('snapshot.id');
        $this->assertNotNull($snapshotId);
        $this->assertSame(0, Order::count());
        $this->assertSame(0, OrderItem::count());

        // 5. Restore from 30-day snapshot
        $restoreRes = $this->actingAs($admin)->postJson("/access/reset/{$snapshotId}/restore", [
            'confirm_mode' => 'password',
            'confirm_value' => '1122',
        ]);
        $restoreRes->assertOk()->assertJsonPath('success', true);
        $this->assertSame(1, Order::count());
        $this->assertSame(1, OrderItem::count());
        $this->assertTrue((bool) Order::first()->is_restored);

        // 6. Purge snapshot from backup bin without deleting live orders
        $purgeRes = $this->actingAs($admin)->deleteJson("/access/reset/{$snapshotId}/purge", [
            'confirm_mode' => 'code',
            'confirm_value' => 'RESET',
        ]);
        $purgeRes->assertOk()->assertJsonPath('success', true);
        $this->assertSame(0, DataResetSnapshot::count());
        $this->assertSame(1, Order::count());

        // 7. Save per-user permissions & branch binding
        $staff = User::create([
            'name' => 'พนักงานสาขายะลา',
            'email' => 'yala.staff@malastreet.com',
            'password' => Hash::make('1234'),
        ]);
        $branchId = Branch::first()->id;

        $permRes = $this->actingAs($admin)->postJson("/access/users/{$staff->id}/permissions", [
            'permissions' => ['pos.orders.view', 'pos.orders.create', 'kitchen.queue.view'],
            'branch_ids' => [$branchId],
        ]);
        $permRes->assertOk()->assertJsonPath('success', true);
        $this->assertSame([$branchId], $permRes->json('branch_ids'));

        // 8. Verify /admin/access?tab=reset renders the Reset Hub UI cleanly
        $page = $this->actingAs($admin)->get('/admin/access?tab=reset');
        $page->assertOk();
        $page->assertSee('ระบบรีเซ็ทข้อมูลร้านหม่าล่าสตรีท', false);
        $page->assertSee('ถังสำรองข้อมูล 30 วัน', false);

        // 9. Verify POST /admin/access/save purges legacy permissions_user_* and enforces page access
        \App\Models\Setting::set("permissions_user_{$staff->id}", json_encode(['legacy' => true]));
        $saveRes = $this->actingAs($admin)->postJson('/admin/access/save', [
            'user_id' => (string) $staff->id,
            'permissions' => [
                'pos.orders' => ['view' => true, 'create' => true],
                'employees.attendance' => ['view' => true, 'create' => true],
            ],
            'branch_ids' => [$branchId],
        ]);
        $saveRes->assertOk()->assertJsonPath('success', true);
        $this->assertNull(\App\Models\Setting::where('key', "permissions_user_{$staff->id}")->first());
        $this->assertTrue($staff->fresh()->hasPermission('pos.orders.view'));
        $this->assertFalse($staff->fresh()->hasPermission('finance.daily.view'));

        // Staff has pos.orders.view + employees.attendance.view -> first visit redirects to /admin/employees (200 OK), then /pos is 200 OK, and /admin/expenses is 403
        \App\Support\LoginLandingResolver::markEmployeeDailyFirstLoginDone($staff->fresh());

        $this->actingAs($staff->fresh())
            ->get('/pos')
            ->assertOk();

        $this->actingAs($staff->fresh())
            ->getJson('/admin/expenses')
            ->assertStatus(403);

        // 10. Verify Employee page shows ONLY the logged-in employee's own data when not an admin
        \App\Models\Setting::set('access_users_list', json_encode([
            [
                'id' => 'usr_staff_1',
                'name' => 'พนักงานสาขายะลา',
                'email' => 'yala.staff@malastreet.com',
                'role' => 'Employee',
                'role_label' => 'พนักงานร้าน (Employee)',
                'branch' => 'สาขายะลา',
            ],
            [
                'id' => 'usr_staff_2',
                'name' => 'สมชาย พนักงานอีกคน',
                'email' => 'somchai.other@malastreet.com',
                'role' => 'Employee',
                'role_label' => 'พนักงานร้าน (Employee)',
                'branch' => 'สาขาปัตตานี',
            ],
        ]));

        // Staff syncData returns only 1 payroll card (their own) and never exposes other employees
        $empSyncRes = $this->actingAs($staff->fresh())->getJson('/admin/employees/sync-data');
        $empSyncRes->assertOk()
            ->assertJsonCount(1, 'payrollCards')
            ->assertJsonPath('payrollCards.0.name', 'พนักงานสาขายะลา')
            ->assertJsonPath('employeeUiPermissions.is_self_only', true);

        // Admin syncData returns all employees
        $admSyncRes = $this->actingAs($admin)->getJson('/admin/employees/sync-data');
        $admSyncRes->assertOk()
            ->assertJsonCount(2, 'payrollCards')
            ->assertJsonPath('employeeUiPermissions.is_self_only', false);
    }

    public function test_access_page_all_tabs_render_cleanly_with_compact_wrapped_nav(): void
    {
        $admin = User::create([
            'name' => 'Admin Compact Access',
            'email' => 'admin-compact@malastreet.com',
            'password' => Hash::make('password123'),
        ]);
        $tabs = ['users', 'permissions', 'autologout', 'register', 'audit', 'reset', 'cashier'];

        foreach ($tabs as $tab) {
            $res = $this->actingAs($admin)->get('/admin/access?tab=' . $tab);
            $res->assertOk();
            $res->assertSee('flex-wrap items-center gap-1', false);
            $res->assertSee('text-base sm:text-lg font-black text-slate-900', false);
            $res->assertSee('subtab-btn shrink-0 py-1 px-2.5', false);
            $res->assertSee('subtab-btn-register', false);
            $res->assertSee('subtab-btn-users', false);
            $res->assertSee('subtab-btn-permissions', false);
            $res->assertSee('subtab-btn-autologout', false);
            $res->assertSee('subtab-btn-audit', false);
            $res->assertSee('subtab-btn-reset', false);
            $res->assertSee('subtab-btn-cashier', false);
            $html = $res->getContent();
            $this->assertLessThan(strpos($html, 'id="subtab-btn-users"'), strpos($html, 'id="subtab-btn-register"'));
        }
    }
}
