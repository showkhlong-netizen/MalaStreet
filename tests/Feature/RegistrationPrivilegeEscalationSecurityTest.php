<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Setting;
use App\Models\StaffProfile;
use App\Models\User;
use App\Support\LoginLandingResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RegistrationPrivilegeEscalationSecurityTest extends TestCase
{
    use RefreshDatabase;

    private function createRootAdmin(): User
    {
        $admin = User::firstOrCreate(
            ['email' => 'salaemaemunib@gmail.com'],
            [
                'name' => 'Munib Root Admin',
                'password' => Hash::make('MunibStrong99!'),
            ]
        );

        Setting::set('access_users_list', json_encode([
            [
                'id' => 'usr_root_admin',
                'name' => 'Munib Root Admin',
                'full_name' => 'Munib Root Admin',
                'email' => 'salaemaemunib@gmail.com',
                'role' => 'Admin',
                'role_label' => 'ผู้ดูแลระบบ (Admin)',
                'position' => 'เจ้าของร้าน',
                'branch' => 'ทุกสาขา',
                'is_test' => false,
            ],
        ]), 'access');

        return $admin;
    }

    public function test_public_registration_requesting_admin_cannot_create_active_admin_or_login(): void
    {
        $this->createRootAdmin();

        // Attacker crafts public POST trying to force both role=Admin and position=ผู้ดูแลระบบ (Admin)
        $res = $this->postJson('/register-request', [
            'name' => 'Evil Applicant',
            'email' => 'attacker@malastreet.com',
            'password' => 'hacker999',
            'phone' => '080-000-0000',
            'position' => 'ผู้ดูแลระบบ (Admin)',
            'role' => 'Admin',
        ]);

        $res->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('pending_approval', true);

        // Must NOT create any User record or add to active access_users_list
        $this->assertNull(User::where('email', 'attacker@malastreet.com')->first());
        $savedUsers = json_decode((string) Setting::get('access_users_list', '[]'), true) ?: [];
        $this->assertFalse(collect($savedUsers)->contains(fn($u) => strtolower($u['email'] ?? '') === 'attacker@malastreet.com'));

        // Must reside strictly in pending_register_requests with role='Pending' & no plaintext password
        $pending = json_decode((string) Setting::get('pending_register_requests', '[]'), true) ?: [];
        $entry = collect($pending)->firstWhere('email', 'attacker@malastreet.com');
        $this->assertNotNull($entry);
        $this->assertSame('Pending', $entry['role']);
        $this->assertSame('pending', $entry['status']);
        $this->assertTrue((bool) ($entry['requested_admin'] ?? false));
        $this->assertArrayNotHasKey('password', $entry);
        $this->assertTrue(Hash::check('hacker999', $entry['password_hash']));

        // Cannot login via submitted password or password123 fallback while pending
        $this->post('/login', ['email' => 'attacker@malastreet.com', 'password' => 'hacker999'])->assertRedirect();
        $this->assertGuest();

        $this->post('/login', ['email' => 'attacker@malastreet.com', 'password' => 'password123'])->assertRedirect();
        $this->assertGuest();
    }

    public function test_non_admin_staff_cannot_approve_registrations_or_escalate_via_switch_user(): void
    {
        $this->createRootAdmin();

        $regRes = $this->postJson('/register-request', [
            'name' => 'Pending Attacker',
            'email' => 'pending.evil@malastreet.com',
            'password' => 'secret123',
            'position' => 'ผู้ดูแลระบบ (Admin)',
            'role' => 'Admin',
        ]);
        $reqId = $regRes->json('request_id');

        // Normal Cashier / Employee user
        $staff = User::create([
            'name' => 'Cashier Staff',
            'email' => 'cashier@malastreet.com',
            'password' => Hash::make('staffpass'),
        ]);
        $cashierRoleId = DB::table('roles')->where('name', 'cashier')->value('id');
        StaffProfile::create([
            'user_id' => $staff->id,
            'role_id' => $cashierRoleId,
            'is_active' => true,
        ]);
        $savedUsers = json_decode((string) Setting::get('access_users_list', '[]'), true) ?: [];
        $savedUsers[] = [
            'id' => 'usr_cashier',
            'name' => 'Cashier Staff',
            'email' => 'cashier@malastreet.com',
            'role' => 'Employee',
            'branch' => 'สาขายะลา',
        ];
        Setting::set('access_users_list', json_encode($savedUsers), 'access');

        // Cashier MUST receive 403 on approve, reject, and switch-user endpoints
        $this->actingAs($staff)->postJson("/admin/access/register-requests/{$reqId}/approve", [
            'role' => 'Admin',
        ])->assertStatus(403);

        $this->actingAs($staff)->postJson("/admin/access/register-requests/{$reqId}/reject")
            ->assertStatus(403);

        $this->actingAs($staff)->post('/switch-user/usr_root_admin')
            ->assertStatus(403);
        $this->assertSame('cashier@malastreet.com', auth()->user()->email);

        // Request must still be pending and unapproved
        $pending = json_decode((string) Setting::get('pending_register_requests', '[]'), true) ?: [];
        $this->assertCount(1, $pending);
        $this->assertNull(User::where('email', 'pending.evil@malastreet.com')->first());
    }

    public function test_admin_approval_requires_explicit_role_and_strips_self_requested_admin(): void
    {
        $admin = $this->createRootAdmin();

        // Applicant A requests Admin, Admin approves without explicitly requesting Admin (defaults to Employee)
        $regA = $this->postJson('/register-request', [
            'name' => 'Applicant A',
            'email' => 'applica@malastreet.com',
            'password' => 'PassA123!',
            'position' => 'ผู้ดูแลระบบ (Admin)',
            'role' => 'Admin',
        ]);
        $reqAId = $regA->json('request_id');

        $approveA = $this->actingAs($admin)->postJson("/admin/access/register-requests/{$reqAId}/approve", []);
        $approveA->assertOk()
            ->assertJsonPath('assigned_role', 'Employee')
            ->assertJsonPath('user.role', 'Employee')
            ->assertJsonPath('user.position', 'พนง. บริการประจำ');

        $userA = User::where('email', 'applica@malastreet.com')->first();
        $this->assertNotNull($userA);
        $this->assertFalse(LoginLandingResolver::isAdmin($userA));
        $this->assertSame('cashier', $userA->getRoleName());
        $this->actingAs($userA)->getJson('/admin/access')->assertStatus(403);

        // Applicant B requests Admin, Admin assigns Customer (zero backend permissions)
        $regB = $this->postJson('/register-request', [
            'name' => 'Applicant B',
            'email' => 'applicb@malastreet.com',
            'password' => 'PassB123!',
            'position' => 'ผู้ดูแลระบบ (Admin)',
            'role' => 'Admin',
        ]);
        $reqBId = $regB->json('request_id');

        $approveB = $this->actingAs($admin)->postJson("/admin/access/register-requests/{$reqBId}/approve", [
            'role' => 'Customer',
            'branch' => 'ทุกสาขา',
        ]);
        $approveB->assertOk()->assertJsonPath('assigned_role', 'Customer');
        $userB = User::where('email', 'applicb@malastreet.com')->first();
        $this->assertNotNull($userB);
        $this->assertFalse($userB->hasPermission('pos.orders.view'));
        $this->assertFalse($userB->hasPermission('access.users.view'));

        // Applicant C approved explicitly as Admin by Super Admin
        $regC = $this->postJson('/register-request', [
            'name' => 'Co Owner',
            'email' => 'coowner@malastreet.com',
            'password' => 'OwnerPass99',
            'position' => 'ผู้ช่วยแอดมิน',
        ]);
        $approveC = $this->actingAs($admin)->postJson("/admin/access/register-requests/{$regC->json('request_id')}/approve", [
            'role' => 'Admin',
            'position' => 'ผู้ดูแลระบบ (Admin)',
            'branch' => 'ทุกสาขา',
        ]);
        $approveC->assertOk()->assertJsonPath('assigned_role', 'Admin');
        $userC = User::where('email', 'coowner@malastreet.com')->first();
        $this->assertTrue(LoginLandingResolver::isAdmin($userC));
        $this->assertSame('admin', $userC->getRoleName());

        // Approved user cannot log in with backdoor 'password123', only their real password
        $this->post('/logout');
        $this->post('/login', ['email' => 'applica@malastreet.com', 'password' => 'password123'])->assertRedirect();
        $this->assertGuest();

        $this->post('/login', ['email' => 'applica@malastreet.com', 'password' => 'PassA123!'])->assertRedirect();
        $this->assertAuthenticatedAs($userA);
    }

    public function test_fahmee_reversion_migration_moves_active_admin_back_to_pending_queue(): void
    {
        $admin = $this->createRootAdmin();

        // Simulate production vulnerability state: Fahmee registered as Admin directly
        $fahmee = User::create([
            'name' => 'Fahmee',
            'email' => 'fahamy28715@gmail.com',
            'password' => Hash::make('FahmeeRealPass2026'),
        ]);
        $adminRoleId = DB::table('roles')->where('name', 'admin')->value('id');
        StaffProfile::create([
            'user_id' => $fahmee->id,
            'role_id' => $adminRoleId,
            'employee_code' => sprintf('MALA-%03d', $fahmee->id),
            'phone' => '089-111-2222',
            'is_active' => true,
        ]);

        $savedUsers = json_decode((string) Setting::get('access_users_list', '[]'), true) ?: [];
        array_unshift($savedUsers, [
            'id' => 'usr_fahmee_legacy',
            'name' => 'Fahmee',
            'full_name' => 'Fahmee',
            'email' => 'fahamy28715@gmail.com',
            'phone' => '089-111-2222',
            'role' => 'Admin',
            'role_label' => 'ผู้ดูแลระบบ (Admin)',
            'position' => 'ผู้ดูแลระบบ (Admin)',
            'branch' => 'ทุกสาขา',
            'is_test' => false,
        ]);
        Setting::set('access_users_list', json_encode($savedUsers), 'access');
        Setting::set('employee_data_usr_fahmee_legacy', json_encode([
            'profile' => [
                'name' => 'Fahmee',
                'email' => 'fahamy28715@gmail.com',
                'role' => 'Admin',
                'position' => 'ผู้ดูแลระบบ (Admin)',
                'password' => 'FahmeeRealPass2026',
            ],
        ]), 'employees');

        DB::table('sessions')->insert([
            'id' => 'sess_fahmee_active',
            'user_id' => $fahmee->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'TestBrowser',
            'payload' => base64_encode('test'),
            'last_activity' => time(),
        ]);

        DB::table('audit_logs')->insert([
            'user_id' => $fahmee->id,
            'user_name' => 'Fahmee',
            'user_role' => 'Admin',
            'module' => 'access',
            'action' => 'register_instant',
            'action_label' => 'legacy entry',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Run reversion migration (twice to guarantee idempotency)
        $migration = require database_path('migrations/2026_12_14_230000_revert_unapproved_fahmee_registration_to_pending.php');
        $migration->up();
        $migration->up();

        // Active Admin records, sessions, and employee_data for Fahmee MUST be removed
        $this->assertNull(User::where('email', 'fahamy28715@gmail.com')->first());
        $this->assertNull(DB::table('sessions')->where('id', 'sess_fahmee_active')->first());
        $this->assertNull(Setting::where('key', 'employee_data_usr_fahmee_legacy')->first());

        $afterUsers = json_decode((string) Setting::get('access_users_list', '[]'), true) ?: [];
        $this->assertFalse(collect($afterUsers)->contains(fn($u) => strtolower($u['email'] ?? '') === 'fahamy28715@gmail.com'));

        // AuditLog FK cleanly reassigned to root Admin instead of failing or deleting log
        $reassignedLog = AuditLog::where('action', 'register_instant')->first();
        $this->assertNotNull($reassignedLog);
        $this->assertSame($admin->id, (int) $reassignedLog->user_id);

        // Pending queue MUST hold exactly one pending record for Fahmee with preserved password hash
        $pending = json_decode((string) Setting::get('pending_register_requests', '[]'), true) ?: [];
        $fahmeePending = collect($pending)->where('email', 'fahamy28715@gmail.com')->values();
        $this->assertCount(1, $fahmeePending);
        $this->assertSame('Fahmee', $fahmeePending[0]['name']);
        $this->assertSame('Pending', $fahmeePending[0]['role']);
        $this->assertTrue((bool) $fahmeePending[0]['requested_admin']);
        $this->assertTrue(Hash::check('FahmeeRealPass2026', $fahmeePending[0]['password_hash']));

        // Attempting to login as Fahmee while waiting MUST fail
        $this->post('/login', [
            'email' => 'fahamy28715@gmail.com',
            'password' => 'FahmeeRealPass2026',
        ])->assertRedirect();
        $this->assertGuest();

        // Pending card renders inside /admin/access?tab=register with warning & explicit role selector defaulted to Employee
        $page = $this->actingAs($admin)->get('/admin/access?tab=register');
        $page->assertOk();
        $page->assertSee('fahamy28715@gmail.com', false);
        $page->assertSee('ผู้สมัครขอสิทธิ์ Admin', false);
        $page->assertSee('ยืนยันสิทธิ์ &amp; อนุมัติใช้งาน', false);

        // Once Admin assigns Employee (or Admin) and approves, Fahmee can login with her original password
        $reqId = $fahmeePending[0]['id'];
        $approveRes = $this->actingAs($admin)->postJson("/admin/access/register-requests/{$reqId}/approve", [
            'role' => 'Employee',
            'position' => 'พนักงานหน้าร้าน',
            'branch' => 'สาขายะลา',
        ]);
        $approveRes->assertOk()->assertJsonPath('assigned_role', 'Employee');

        $this->post('/logout');
        $this->post('/login', [
            'email' => 'fahamy28715@gmail.com',
            'password' => 'FahmeeRealPass2026',
        ])->assertRedirect();
        $this->assertAuthenticated();
        $this->assertSame('fahamy28715@gmail.com', auth()->user()->email);
        $this->assertFalse(LoginLandingResolver::isAdmin(auth()->user()));
    }
}
