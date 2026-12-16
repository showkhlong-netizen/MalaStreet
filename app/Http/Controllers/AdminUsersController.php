<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\CustomerReward;
use App\Models\Order;
use App\Models\RewardRedemption;
use App\Models\Setting;
use App\Support\StorefrontHelper;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class AdminUsersController extends Controller
{
    public function loyalty(Request $request): View
    {
        return $this->index($request, 'loyalty');
    }

    public function registerMember(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'customer_name' => 'required|string|max:100',
            'customer_phone' => ['required', 'string', 'max:20', 'regex:/^[0-9\-\s+]{9,20}$/'],
            'starting_points' => 'nullable|integer|min:0|max:10000',
        ], [
            'customer_name.required' => 'กรุณากรอกชื่อสมาชิก',
            'customer_phone.required' => 'กรุณากรอกเบอร์โทรสมาชิก',
            'customer_phone.regex' => 'รูปแบบเบอร์โทรไม่ถูกต้อง',
        ]);

        $phone = preg_replace('/[^0-9]/', '', $validated['customer_phone']);
        if (strlen($phone) < 9) {
            return back()->withInput()->withErrors(['customer_phone' => 'รูปแบบเบอร์โทรไม่ถูกต้อง']);
        }

        if (CustomerReward::whereIn('customer_phone', array_unique([$phone, trim($validated['customer_phone'])]))->exists()) {
            return back()->withInput()->withErrors(['customer_phone' => "เบอร์ {$phone} เป็นสมาชิกอยู่แล้ว"]);
        }

        $points = (int) ($validated['starting_points'] ?? 0);
        $reward = CustomerReward::create([
            'customer_phone' => $phone,
            'customer_name' => trim($validated['customer_name']),
            'points' => $points,
            'total_stamps' => $points,
            'free_skewers_redeemed' => 0,
        ]);

        AuditLog::record(
            'users',
            'create',
            "ลงทะเบียนสมาชิกสะสมแต้มใหม่ {$reward->customer_name} ({$phone}) แต้มเริ่มต้น {$points}",
            $phone,
            'customer_reward',
            (string) $reward->id
        );

        return redirect()
            ->route('admin.users.loyalty')
            ->with('success', "ลงทะเบียนสมาชิก {$reward->customer_name} ({$phone}) เรียบร้อยแล้ว");
    }

    public function index(Request $request, string $page = 'users'): View
    {
        $storeCtx = StorefrontHelper::resolveContext();
        $loyaltyConfig = StorefrontHelper::getLoyaltyConfig();

        $members = Schema::hasTable('customer_rewards')
            ? CustomerReward::orderByDesc('points')->orderByDesc('updated_at')->get()
            : collect();

        $recentVouchers = Schema::hasTable('reward_redemptions')
            ? RewardRedemption::orderByDesc('id')->limit(30)->get()
            : collect();

        // Map known IP profiles cleanly by phone so admin can see whether member has IP memory active
        $ipProfilesByPhone = [];
        if (Schema::hasTable('settings')) {
            $ipRows = Setting::where('key', 'like', 'online_customer_profile_%')->get();
            foreach ($ipRows as $row) {
                $decoded = json_decode((string) $row->value, true);
                if (!is_array($decoded)) {
                    continue;
                }
                $phoneKey = preg_replace('/[^0-9]/', '', (string) ($decoded['customer_phone'] ?? ''));
                if ($phoneKey !== '') {
                    $ipProfilesByPhone[$phoneKey] = [
                        'ip' => $decoded['ip'] ?? 'บันทึกแล้ว',
                        'name' => $decoded['customer_name'] ?? '',
                        'address' => $decoded['customer_address'] ?? '',
                        'updated_at' => $decoded['updated_at'] ?? null,
                    ];
                }
            }
        }

        // Order counts grouped by phone
        $orderStatsByPhone = [];
        if (Schema::hasTable('orders')) {
            $orders = Order::whereNotNull('customer_phone')
                ->where('customer_phone', '!=', '')
                ->get(['customer_phone', 'total_amount', 'created_at']);
            foreach ($orders as $o) {
                $clean = preg_replace('/[^0-9]/', '', (string) $o->customer_phone);
                if ($clean === '') {
                    continue;
                }
                if (!isset($orderStatsByPhone[$clean])) {
                    $orderStatsByPhone[$clean] = ['count' => 0, 'total_spent' => 0.0, 'last_order_at' => null];
                }
                $orderStatsByPhone[$clean]['count']++;
                $orderStatsByPhone[$clean]['total_spent'] += (float) $o->total_amount;
                if (!$orderStatsByPhone[$clean]['last_order_at'] || ($o->created_at && $o->created_at > $orderStatsByPhone[$clean]['last_order_at'])) {
                    $orderStatsByPhone[$clean]['last_order_at'] = $o->created_at;
                }
            }
        }

        return view('admin.users.index', compact(
            'storeCtx',
            'loyaltyConfig',
            'members',
            'recentVouchers',
            'ipProfilesByPhone',
            'orderStatsByPhone',
            'page'
        ));
    }

    public function saveLoyaltySettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'points_per_order' => 'required|integer|min:0|max:100',
            'point_value_baht' => 'required|numeric|min:1|max:5000',
            'min_points_to_redeem' => 'required|integer|min:1|max:1000',
            'max_points_per_redeem' => 'required|integer|min:0|max:10000',
            'review_bonus_points' => 'required|integer|min:0|max:100',
        ]);

        $pointsEnabled = $request->boolean('points_enabled');
        $reviewBonusEnabled = $request->boolean('review_bonus_enabled');

        Setting::set('loyalty_points_enabled', $pointsEnabled ? '1' : '0', 'loyalty');
        Setting::set('loyalty_points_per_order', (string) $validated['points_per_order'], 'loyalty');
        Setting::set('loyalty_point_value_baht', (string) round((float) $validated['point_value_baht'], 2), 'loyalty');
        Setting::set('loyalty_min_points_to_redeem', (string) $validated['min_points_to_redeem'], 'loyalty');
        Setting::set('loyalty_max_points_per_redeem', (string) $validated['max_points_per_redeem'], 'loyalty');
        Setting::set('loyalty_review_bonus_enabled', $reviewBonusEnabled ? '1' : '0', 'loyalty');
        Setting::set('loyalty_review_bonus_points', (string) $validated['review_bonus_points'], 'loyalty');

        AuditLog::record(
            'users',
            'update',
            "อัปเดตกติกาแต้มสะสมผู้ใช้งาน (1 แต้ม = ฿{$validated['point_value_baht']}, ขั้นต่ำ {$validated['min_points_to_redeem']} แต้ม, Limit: " . ($validated['max_points_per_redeem'] ?: 'ไม่จำกัด') . ')',
            'Loyalty Config',
            'setting',
            'loyalty_config'
        );

        return redirect()
            ->route('admin.users.loyalty')
            ->with('success', 'บันทึกการตั้งค่าระบบแต้มสะสมและโบนัสรีวิวเรียบร้อยแล้ว');
    }

    public function adjustPoints(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'reward_id' => 'required|exists:customer_rewards,id',
            'delta_points' => 'required|integer|min:-1000|max:1000|not_in:0',
            'reason' => 'nullable|string|max:200',
        ]);

        $reward = CustomerReward::findOrFail($validated['reward_id']);
        $delta = (int) $validated['delta_points'];
        $newPoints = max(0, (int) $reward->points + $delta);

        $reward->points = $newPoints;
        if ($delta > 0) {
            $reward->total_stamps = (int) $reward->total_stamps + $delta;
        }
        $reward->save();

        AuditLog::record(
            'users',
            'update',
            "ปรับแต้มสะสมลูกค้า {$reward->customer_phone} ({$delta} แต้ม -> คงเหลือ {$newPoints} แต้ม)",
            $reward->customer_phone,
            'customer_reward',
            (string) $reward->id
        );

        return back()
            ->with('success', "อัปเดตแต้มของ {$reward->customer_phone} เป็น {$newPoints} แต้มเรียบร้อยแล้ว");
    }
}
