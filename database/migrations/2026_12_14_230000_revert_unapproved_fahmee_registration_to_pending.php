<?php

use App\Models\AuditLog;
use App\Models\Setting;
use App\Models\User;
use App\Services\AccessControlService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TARGET_EMAIL = 'fahamy28715@gmail.com';

    public function up(): void
    {
        if (!Schema::hasTable('settings') || !Schema::hasTable('users')) {
            return;
        }

        $targetEmail = self::TARGET_EMAIL;

        $userModel = User::whereRaw('LOWER(email) = ?', [$targetEmail])->first();
        $savedUsers = json_decode((string) Setting::get('access_users_list', '[]'), true) ?: [];

        $matchedListEntries = [];
        $remainingUsers = [];
        foreach ($savedUsers as $entry) {
            $entryEmail = strtolower(trim((string) ($entry['email'] ?? '')));
            if ($entryEmail === $targetEmail) {
                $matchedListEntries[] = $entry;
            } else {
                $remainingUsers[] = $entry;
            }
        }

        // If account is neither in users nor access_users_list, nothing to revert (idempotent).
        if (!$userModel && empty($matchedListEntries)) {
            return;
        }

        $primaryEntry = $matchedListEntries[0] ?? null;
        $matchedUserIds = collect($matchedListEntries)
            ->pluck('id')
            ->filter()
            ->map(fn($id) => (string) $id)
            ->values()
            ->all();

        $empData = [];
        foreach ($matchedUserIds as $empId) {
            $decoded = json_decode((string) Setting::get("employee_data_{$empId}", '{}'), true);
            if (is_array($decoded) && !empty($decoded)) {
                $empData = $decoded;
                break;
            }
        }

        $staffPhone = null;
        if ($userModel && Schema::hasTable('staff_profiles')) {
            $staffPhone = DB::table('staff_profiles')->where('user_id', $userModel->id)->value('phone');
        }

        $name = trim((string) ($primaryEntry['name'] ?? ($empData['profile']['name'] ?? ($userModel?->name ?? 'Fahmee'))));
        $phone = trim((string) ($primaryEntry['phone'] ?? ($empData['profile']['phone'] ?? ($staffPhone ?? '-')))) ?: '-';
        $avatar = $primaryEntry['avatar'] ?? null;
        $requestedPosition = trim((string) ($primaryEntry['position'] ?? ($empData['profile']['position'] ?? 'ผู้ดูแลระบบ (Admin)'))) ?: 'ผู้ดูแลระบบ (Admin)';
        $createdAt = (string) ($primaryEntry['created_at'] ?? ($userModel?->created_at?->toDateTimeString() ?? now()->toDateTimeString()));

        // Preserve existing user password hash if available so Admin approval unlocks their original password.
        if ($userModel && !empty($userModel->password)) {
            $passwordHash = (string) $userModel->password;
        } elseif (!empty($empData['profile']['password'])) {
            $passwordHash = Hash::make((string) $empData['profile']['password']);
        } else {
            $passwordHash = Hash::make('password123');
        }

        // 1. Place back into pending_register_requests if not already waiting there
        $pending = json_decode((string) Setting::get('pending_register_requests', '[]'), true) ?: [];
        $alreadyPending = collect($pending)->contains(function ($r) use ($targetEmail) {
            return strtolower(trim((string) ($r['email'] ?? ''))) === $targetEmail;
        });

        if (!$alreadyPending) {
            array_unshift($pending, [
                'id' => 'req_reverted_fahmee_' . time(),
                'name' => $name,
                'email' => $targetEmail,
                'password_hash' => $passwordHash,
                'phone' => $phone,
                'position' => $requestedPosition,
                'requested_position' => $requestedPosition,
                'requested_admin' => true,
                'role' => 'Pending',
                'avatar' => $avatar,
                'status' => 'pending',
                'created_at' => $createdAt,
            ]);
            Setting::set('pending_register_requests', json_encode(array_values($pending)), 'access');
        }

        // 2. Remove from active access_users_list & clear employee_data_* / legacy permission cache
        if (count($remainingUsers) !== count($savedUsers)) {
            Setting::set('access_users_list', json_encode(array_values($remainingUsers)), 'access');
        }

        foreach ($matchedUserIds as $empId) {
            DB::table('settings')->where('key', "employee_data_{$empId}")->delete();
            AccessControlService::purgeLegacyPermissionCache($empId);
        }

        // 3. Reassign FK references & remove active User / StaffProfile / Branch / Sessions
        if ($userModel) {
            AccessControlService::purgeLegacyPermissionCache((string) $userModel->id);

            $fallbackAdmin = User::whereRaw('LOWER(email) IN (?, ?)', ['salaemaemunib@gmail.com', 'admin@malastreet.com'])
                ->where('id', '!=', $userModel->id)
                ->orderBy('id')
                ->first()
                ?: User::where('id', '!=', $userModel->id)->orderBy('id')->first();

            if ($fallbackAdmin) {
                AccessControlService::reassignAndDeleteUser($userModel, (int) $fallbackAdmin->id);
            } else {
                $uid = $userModel->id;
                foreach (['user_permission_overrides', 'branch_user', 'staff_profiles', 'sessions'] as $pivotTable) {
                    if (Schema::hasTable($pivotTable)) {
                        DB::table($pivotTable)->where('user_id', $uid)->delete();
                    }
                }
                $userModel->delete();
            }
        }

        try {
            if (Schema::hasTable('audit_logs')) {
                AuditLog::record(
                    'access',
                    'revert_to_pending',
                    "ย้ายบัญชี {$name} ({$targetEmail}) กลับไปรอในหน้าลงทะเบียนขอสิทธิ์ (รอแอดมินตรวจสอบและกำหนดสิทธิ์ใหม่)",
                    $name,
                    'pending_registration',
                    $targetEmail
                );
            }
        } catch (\Throwable $e) {
            // Non-blocking during migration
        }
    }

    public function down(): void
    {
        // Intentionally left non-destructive so security reversion is never rolled back automatically.
    }
};
