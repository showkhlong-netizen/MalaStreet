<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\ChatMessage;
use App\Models\MyStore;
use App\Models\Order;
use App\Models\RiderCodSettlement;
use App\Models\Setting;
use App\Models\UploadedMedia;
use App\Services\MyStoreTenantHydrator;
use App\Services\TenantDatabaseManager;
use App\Support\LoginLandingResolver;
use App\Support\StorefrontHelper;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;

class RiderController extends Controller
{
    public const DEFAULT_COD_LIMIT = 2000.00;
    public const DEFAULT_STORE_LAT = 6.5986936; // TRUST. default: Fatoni University
    public const DEFAULT_STORE_LNG = 101.3435207;

    /**
     * Ensure Rider Hub is currently restricted to TRUST. store only (same pattern as Accounting Kit).
     */
    protected function ensureTrustStore(): MyStore
    {
        $activeStore = TenantDatabaseManager::activeStore();
        $isTrust = $activeStore
            && !$activeStore->is_primary
            && (new MyStoreTenantHydrator())->isTrustStoreModel($activeStore);

        if (!$isTrust) {
            abort(403, 'แท็บไรเดอร์เปิดใช้งานเฉพาะร้าน TRUST. เท่านั้นในขณะนี้');
        }

        $this->ensureSchemaReady();

        return $activeStore;
    }

    /**
     * Idempotently ensure new rider/COD columns & settlement table exist on the active DB/tenant schema
     * (handles already-provisioned PostgreSQL tenant schemas like ms_s3_trust_2 transparently).
     */
    public static function ensureSchemaReady(): void
    {
        if (Schema::hasTable('orders') && !Schema::hasColumn('orders', 'rider_status')) {
            Schema::table('orders', function (Blueprint $table) {
                $cols = [
                    'delivery_address' => fn () => $table->text('delivery_address')->nullable(),
                    'delivery_lat' => fn () => $table->decimal('delivery_lat', 10, 7)->nullable(),
                    'delivery_lng' => fn () => $table->decimal('delivery_lng', 10, 7)->nullable(),
                    'delivery_fee' => fn () => $table->decimal('delivery_fee', 10, 2)->default(0),
                    'is_cod' => fn () => $table->boolean('is_cod')->default(false),
                    'cod_expected_amount' => fn () => $table->decimal('cod_expected_amount', 10, 2)->nullable(),
                    'cod_collected_amount' => fn () => $table->decimal('cod_collected_amount', 10, 2)->nullable(),
                    'cod_change_amount' => fn () => $table->decimal('cod_change_amount', 10, 2)->nullable(),
                    'cod_remitted_at' => fn () => $table->timestamp('cod_remitted_at')->nullable(),
                    'cod_settlement_id' => fn () => $table->unsignedBigInteger('cod_settlement_id')->nullable()->index(),
                    'rider_status' => fn () => $table->string('rider_status', 32)->nullable()->index(),
                    'rider_user_id' => fn () => $table->unsignedBigInteger('rider_user_id')->nullable()->index(),
                    'rider_name' => fn () => $table->string('rider_name', 120)->nullable(),
                    'rider_phone' => fn () => $table->string('rider_phone', 40)->nullable(),
                    'rider_lat' => fn () => $table->decimal('rider_lat', 10, 7)->nullable(),
                    'rider_lng' => fn () => $table->decimal('rider_lng', 10, 7)->nullable(),
                    'rider_location_updated_at' => fn () => $table->timestamp('rider_location_updated_at')->nullable(),
                    'rider_assigned_at' => fn () => $table->timestamp('rider_assigned_at')->nullable(),
                    'rider_picked_up_at' => fn () => $table->timestamp('rider_picked_up_at')->nullable(),
                    'rider_arrived_at' => fn () => $table->timestamp('rider_arrived_at')->nullable(),
                    'rider_delivered_at' => fn () => $table->timestamp('rider_delivered_at')->nullable(),
                    'pod_mode' => fn () => $table->string('pod_mode', 32)->nullable(),
                    'pod_photo_url' => fn () => $table->string('pod_photo_url', 500)->nullable(),
                    'pod_lat' => fn () => $table->decimal('pod_lat', 10, 7)->nullable(),
                    'pod_lng' => fn () => $table->decimal('pod_lng', 10, 7)->nullable(),
                    'pod_note' => fn () => $table->text('pod_note')->nullable(),
                    'pickup_photo_url' => fn () => $table->string('pickup_photo_url', 500)->nullable(),
                    'delivery_distance_km' => fn () => $table->decimal('delivery_distance_km', 8, 2)->nullable(),
                ];
                foreach ($cols as $colName => $define) {
                    if (!Schema::hasColumn('orders', $colName)) {
                        $define();
                    }
                }
            });
        } elseif (Schema::hasTable('orders')) {
            $missingCols = [];
            if (!Schema::hasColumn('orders', 'pickup_photo_url')) {
                $missingCols['pickup_photo_url'] = fn (Blueprint $table) => $table->string('pickup_photo_url', 500)->nullable();
            }
            if (!Schema::hasColumn('orders', 'delivery_distance_km')) {
                $missingCols['delivery_distance_km'] = fn (Blueprint $table) => $table->decimal('delivery_distance_km', 8, 2)->nullable();
            }
            if (!empty($missingCols)) {
                Schema::table('orders', function (Blueprint $table) use ($missingCols) {
                    foreach ($missingCols as $define) {
                        $define($table);
                    }
                });
            }
        }

        if (Schema::hasTable('chat_messages') && !Schema::hasColumn('chat_messages', 'sender_role')) {
            Schema::table('chat_messages', function (Blueprint $table) {
                $table->string('sender_role', 24)->nullable()->index();
            });
        }

        if (!Schema::hasTable('rider_cod_settlements')) {
            Schema::create('rider_cod_settlements', function (Blueprint $table) {
                $table->id();
                $table->string('settlement_no', 64)->unique();
                $table->unsignedBigInteger('rider_user_id')->nullable()->index();
                $table->string('rider_name', 120)->nullable();
                $table->integer('orders_count')->default(0);
                $table->decimal('total_cash_amount', 12, 2)->default(0);
                $table->decimal('total_transfer_amount', 12, 2)->default(0);
                $table->string('received_by_name', 120)->nullable();
                $table->text('order_nos_json')->nullable();
                $table->text('note')->nullable();
                $table->timestamp('remitted_at')->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Strictly verify whether current authenticated user is an Admin / Store Admin / Super Admin.
     */
    protected function isCurrentUserAdmin(): bool
    {
        $user = Auth::user();
        if (!$user) {
            return false;
        }
        $profile = LoginLandingResolver::resolveProfile($user, session('auth_user_profile'));
        return LoginLandingResolver::isAdmin($user, $profile) || LoginLandingResolver::isSuperAdmin($user);
    }

    protected function ensureAdminForRiderChat(Request $request): ?JsonResponse
    {
        if (!$this->isCurrentUserAdmin()) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'เฉพาะแอดมินเท่านั้นที่สามารถเข้าถึงหน้าแชทไรเดอร์ขณะออกส่งได้',
                ], 403);
            }
            abort(403, 'เฉพาะแอดมินเท่านั้นที่สามารถเข้าถึงหน้าแชทไรเดอร์ขณะออกส่งได้');
        }

        return null;
    }

    public static function isDeliveryOrder(Order $order): bool
    {
        if (($order->order_type ?? '') === 'delivery') {
            return true;
        }
        $ext = strtolower(trim((string) ($order->external_platform ?? '')));
        if (in_array($ext, ['grabfood', 'shopeefood', 'lineman'], true)) {
            return true;
        }
        if (!empty($order->delivery_address) || $order->delivery_lat !== null || !empty($order->rider_status) || !empty($order->is_cod)) {
            return true;
        }
        $hay = mb_strtolower(trim(($order->pickup_time ?? '') . ' ' . ($order->notes ?? '')), 'UTF-8');
        return str_contains($hay, 'เดลิเวอรี่')
            || str_contains($hay, 'delivery')
            || str_contains($hay, 'จัดส่ง')
            || str_contains($hay, 'ส่งถึง');
    }

    protected function resolveOrderAddress(Order $order): string
    {
        $addr = trim((string) ($order->delivery_address ?? ''));
        if ($addr !== '') {
            return $addr;
        }
        $pickup = trim((string) ($order->pickup_time ?? ''));
        if (str_contains($pickup, 'เดลิเวอรี่:')) {
            return trim((string) Str::after($pickup, 'เดลิเวอรี่:'));
        }
        $notes = trim((string) ($order->notes ?? ''));
        if (str_contains($notes, 'จัดส่งที่:')) {
            return trim((string) Str::after($notes, 'จัดส่งที่:'));
        }
        return $pickup !== '' ? $pickup : ($notes !== '' ? $notes : 'ไม่ระบุที่อยู่จัดส่ง');
    }

    protected function buildRiderStatePayload(MyStore $store): array
    {
        $todayStart = Carbon::today('Asia/Bangkok')->startOfDay();
        $todayEnd = Carbon::today('Asia/Bangkok')->endOfDay();

        $allOrders = Order::with('items')
            ->where(function ($q) use ($todayStart, $todayEnd) {
                $q->whereIn('status', ['pending', 'confirmed', 'cooking', 'ready'])
                    ->orWhereBetween('completed_at', [$todayStart, $todayEnd])
                    ->orWhereBetween('created_at', [$todayStart, $todayEnd]);
            })
            ->orderByDesc('id')
            ->limit(250)
            ->get();

        // Also include any older unremitted COD delivery orders so held cash is never lost across midnight
        $unremittedOrders = Order::with('items')
            ->where('status', 'completed')
            ->whereNull('cod_remitted_at')
            ->where(function ($q) {
                $q->where('is_cod', true)
                    ->orWhere('paid_cash_amount', '>', 0)
                    ->orWhere('cod_collected_amount', '>', 0);
            })
            ->whereNotNull('rider_delivered_at')
            ->orderByDesc('rider_delivered_at')
            ->limit(100)
            ->get();

        $merged = $allOrders->concat($unremittedOrders)->unique('id')->values();
        $deliveryOrders = $merged->filter(fn (Order $o) => self::isDeliveryOrder($o))->values();

        // Batch unread chat counts per order_no
        $orderNos = $deliveryOrders->pluck('order_no')->filter()->values()->all();
        $unreadByOrder = [];
        if (!empty($orderNos) && Schema::hasTable('chat_messages')) {
            $rows = ChatMessage::whereIn('order_no', $orderNos)
                ->where('sender', 'customer')
                ->where('is_read', false)
                ->selectRaw('order_no, COUNT(*) as cnt')
                ->groupBy('order_no')
                ->get();
            foreach ($rows as $row) {
                $unreadByOrder[(string) $row->order_no] = (int) $row->cnt;
            }
        }

        $storeCtx = StorefrontHelper::resolveContext();
        $storeLat = (float) ($storeCtx['store_lat'] ?? self::DEFAULT_STORE_LAT);
        $storeLng = (float) ($storeCtx['store_lng'] ?? self::DEFAULT_STORE_LNG);
        $codLimit = (float) (Setting::get('rider_cod_limit', (string) self::DEFAULT_COD_LIMIT) ?: self::DEFAULT_COD_LIMIT);
        $isOnline = filter_var(Setting::get('rider_online_status', '1'), FILTER_VALIDATE_BOOLEAN);

        $serialized = $deliveryOrders->map(function (Order $order) use ($unreadByOrder, $store, $storeLat, $storeLng) {
            $isPaid = ($order->payment_status ?? '') === 'paid';
            $isCodFlag = (bool) ($order->is_cod ?? false)
                || (!$isPaid && strtolower((string) ($order->payment_method ?? '')) === 'cash');
            $total = round((float) ($order->total_amount ?? 0), 2);
            $expectedCod = $isCodFlag ? round((float) ($order->cod_expected_amount ?? $total), 2) : 0.0;
            $collectedCash = round((float) ($order->paid_cash_amount ?? $order->cod_collected_amount ?? 0), 2);
            if ($collectedCash > 0 && (float) ($order->cod_change_amount ?? 0) > 0 && $order->cod_collected_amount !== null) {
                $netCashHeld = max(0.0, round((float) $order->cod_collected_amount - (float) $order->cod_change_amount, 2));
            } else {
                $netCashHeld = max(0.0, round((float) ($order->paid_cash_amount ?? 0), 2));
            }
            $riderStatus = $order->status === 'completed'
                ? 'delivered'
                : ($order->rider_status ?: 'waiting');

            return [
                'id' => $order->id,
                'order_no' => (string) $order->order_no,
                'queue_number' => (string) ($order->queue_number ?? ''),
                'external_platform' => (string) ($order->external_platform ?? ''),
                'customer_name' => (string) ($order->customer_name ?: 'ลูกค้าเดลิเวอรี่'),
                'customer_phone' => (string) ($order->customer_phone ?? ''),
                'address' => $this->resolveOrderAddress($order),
                'delivery_lat' => $order->delivery_lat !== null ? (float) $order->delivery_lat : null,
                'delivery_lng' => $order->delivery_lng !== null ? (float) $order->delivery_lng : null,
                'delivery_fee' => round((float) ($order->delivery_fee ?? 0), 2),
                'distance_km' => $order->delivery_distance_km !== null
                    ? round((float) $order->delivery_distance_km, 2)
                    : (($order->delivery_lat !== null && $order->delivery_lng !== null)
                        ? StorefrontHelper::calculateDistanceKm($storeLat, $storeLng, (float) $order->delivery_lat, (float) $order->delivery_lng)
                        : null),
                'notes' => (string) ($order->notes ?? ''),
                'delivery_note' => (string) ($order->delivery_note ?? ''),
                'status' => (string) $order->status,
                'kitchen_step' => (int) ($order->kitchen_step ?? 1),
                'rider_status' => $riderStatus,
                'rider_name' => (string) ($order->rider_name ?? ''),
                'rider_lat' => $order->rider_lat !== null ? (float) $order->rider_lat : null,
                'rider_lng' => $order->rider_lng !== null ? (float) $order->rider_lng : null,
                'rider_location_updated_at' => $order->rider_location_updated_at?->copy()->timezone('Asia/Bangkok')->format('H:i:s'),
                'payment_method' => (string) ($order->payment_method ?? 'promptpay'),
                'payment_status' => (string) ($order->payment_status ?? 'unpaid'),
                'is_cod' => $isCodFlag,
                'is_paid' => $isPaid,
                'total_amount' => $total,
                'cod_expected_amount' => $expectedCod,
                'cod_collected_amount' => $order->cod_collected_amount !== null ? round((float) $order->cod_collected_amount, 2) : null,
                'cod_change_amount' => $order->cod_change_amount !== null ? round((float) $order->cod_change_amount, 2) : null,
                'paid_cash_amount' => $netCashHeld,
                'paid_transfer_amount' => round((float) ($order->paid_transfer_amount ?? 0), 2),
                'cod_remitted_at' => $order->cod_remitted_at?->copy()->timezone('Asia/Bangkok')->format('d/m/Y H:i'),
                'is_unremitted_cash' => $order->status === 'completed'
                    && $order->rider_delivered_at !== null
                    && $order->cod_remitted_at === null
                    && $netCashHeld > 0,
                'pickup_photo_url' => (string) ($order->pickup_photo_url ?? ''),
                'pod_mode' => (string) ($order->pod_mode ?? ''),
                'pod_photo_url' => (string) ($order->pod_photo_url ?? ''),
                'pod_note' => (string) ($order->pod_note ?? ''),
                'delivered_at' => $order->rider_delivered_at?->copy()->timezone('Asia/Bangkok')->format('H:i')
                    ?? $order->completed_at?->copy()->timezone('Asia/Bangkok')->format('H:i'),
                'created_time' => $order->created_at?->copy()->timezone('Asia/Bangkok')->format('H:i') ?? '',
                'unread_chat' => (int) ($unreadByOrder[(string) $order->order_no] ?? 0),
                'items_count' => (int) $order->items->sum('quantity_sticks'),
                'items' => $order->items->map(fn ($it) => [
                    'name' => (string) $it->product_name,
                    'qty' => (int) $it->quantity_sticks,
                    'price' => round((float) $it->unit_price, 2),
                    'subtotal' => round((float) $it->subtotal, 2),
                    'instructions' => (string) ($it->special_instructions ?? ''),
                ])->values()->all(),
                'track_url' => route('online.track', ['order_no' => $order->order_no, 'store' => $store->slug]),
            ];
        })->values();

        $waitingCount = $serialized->filter(fn ($o) => $o['status'] !== 'completed' && $o['status'] !== 'cancelled' && $o['rider_status'] === 'waiting')->count();
        $activeCount = $serialized->filter(fn ($o) => $o['status'] !== 'completed' && $o['status'] !== 'cancelled' && in_array($o['rider_status'], ['assigned', 'picked_up', 'arrived'], true))->count();
        $deliveredToday = $serialized->filter(fn ($o) => $o['status'] === 'completed' && $o['rider_status'] === 'delivered')->values();
        $unremittedList = $serialized->filter(fn ($o) => $o['is_unremitted_cash'])->values();
        $heldCashTotal = round((float) $unremittedList->sum('paid_cash_amount'), 2);
        $collectedTransferToday = round((float) $deliveredToday->sum('paid_transfer_amount'), 2);
        $remittedCashToday = round((float) RiderCodSettlement::whereBetween('remitted_at', [$todayStart, $todayEnd])->sum('total_cash_amount'), 2);
        $deliveryFeesToday = round((float) $deliveredToday->sum('delivery_fee'), 2);
        $totalUnreadChat = (int) $serialized->sum('unread_chat');

        $settlements = RiderCodSettlement::orderByDesc('id')
            ->limit(25)
            ->get()
            ->map(fn (RiderCodSettlement $s) => [
                'id' => $s->id,
                'settlement_no' => $s->settlement_no,
                'rider_name' => $s->rider_name ?: 'ไรเดอร์ร้าน',
                'orders_count' => (int) $s->orders_count,
                'total_cash_amount' => round((float) $s->total_cash_amount, 2),
                'total_transfer_amount' => round((float) $s->total_transfer_amount, 2),
                'received_by_name' => $s->received_by_name ?: '-',
                'note' => (string) ($s->note ?? ''),
                'remitted_at' => $s->remitted_at?->copy()->timezone('Asia/Bangkok')->format('d/m/Y H:i') ?? '',
            ])->values()->all();

        $riderUser = Auth::user();
        $riderProfile = LoginLandingResolver::resolveProfile($riderUser, session('auth_user_profile'));

        return [
            'success' => true,
            'store' => [
                'name' => $storeCtx['name'] ?: $store->name,
                'short_name' => $store->short_name ?: $store->name,
                'branch_name' => $storeCtx['branch_name'] ?? '',
                'slug' => $store->slug,
                'phone' => $storeCtx['phone'] ?: ($store->phone ?: ''),
                'address' => $storeCtx['address'] ?: ($store->address ?: ''),
                'map_url' => $storeCtx['map_url'] ?? '',
                'lat' => $storeLat,
                'lng' => $storeLng,
                'delivery_config' => $storeCtx['delivery_config'] ?? [],
            ],
            'rider' => [
                'name' => $riderProfile['name'] ?? ($riderUser?->name ?? 'ไรเดอร์ร้าน'),
                'is_online' => $isOnline,
                'is_admin' => $this->isCurrentUserAdmin(),
                'cod_limit' => $codLimit,
            ],
            'summary' => [
                'waiting_count' => $waitingCount,
                'active_count' => $activeCount,
                'delivered_today_count' => $deliveredToday->count(),
                'held_cash_total' => $heldCashTotal,
                'unremitted_count' => $unremittedList->count(),
                'collected_transfer_today' => $collectedTransferToday,
                'remitted_cash_today' => $remittedCashToday,
                'delivery_fees_today' => $deliveryFeesToday,
                'cod_over_limit' => $codLimit > 0 && $heldCashTotal >= $codLimit,
                'cod_ratio_pct' => $codLimit > 0 ? min(100, round(($heldCashTotal / $codLimit) * 100, 1)) : 0,
                'unread_chat_total' => $totalUnreadChat,
            ],
            'orders' => $serialized->all(),
            'settlements' => $settlements,
            'server_time' => Carbon::now('Asia/Bangkok')->format('H:i:s'),
        ];
    }

    public function index(): View
    {
        $store = $this->ensureTrustStore();
        $isAdmin = $this->isCurrentUserAdmin();
        $state = $this->buildRiderStatePayload($store);

        return view('rider.index', [
            'store' => $store,
            'isAdmin' => $isAdmin,
            'riderBoot' => $state,
        ]);
    }

    public function dispatchFrame(): View
    {
        $store = $this->ensureTrustStore();
        return view('rider.dispatch', [
            'store' => $store,
            'storeCtx' => StorefrontHelper::resolveContext(),
            'isAdmin' => $this->isCurrentUserAdmin(),
            'riderBoot' => $this->buildRiderStatePayload($store),
        ]);
    }

    public function chatFrame(Request $request): View
    {
        $store = $this->ensureTrustStore();
        $this->ensureAdminForRiderChat($request);

        return view('rider.chat', [
            'store' => $store,
            'storeCtx' => StorefrontHelper::resolveContext(),
            'riderBoot' => $this->buildRiderStatePayload($store),
            'initialOrderNo' => (string) $request->query('order_no', ''),
        ]);
    }

    public function walletFrame(): View
    {
        $store = $this->ensureTrustStore();

        return view('rider.wallet', [
            'store' => $store,
            'storeCtx' => StorefrontHelper::resolveContext(),
            'isAdmin' => $this->isCurrentUserAdmin(),
            'riderBoot' => $this->buildRiderStatePayload($store),
        ]);
    }

    public function stateJson(): JsonResponse
    {
        $store = $this->ensureTrustStore();
        return response()->json($this->buildRiderStatePayload($store));
    }

    public function toggleOnline(Request $request): JsonResponse
    {
        $store = $this->ensureTrustStore();
        $online = $request->boolean('online', true);
        Setting::set('rider_online_status', $online ? '1' : '0', 'rider');

        AuditLog::record(
            'rider',
            'status',
            $online ? 'ไรเดอร์เปิดโหมดพร้อมรับงาน' : 'ไรเดอร์พักการรับงานชั่วคราว',
            Auth::user()?->name ?? 'ไรเดอร์'
        );

        return response()->json([
            'success' => true,
            'is_online' => $online,
            'state' => $this->buildRiderStatePayload($store),
        ]);
    }

    public function saveStorePin(Request $request): JsonResponse
    {
        $store = $this->ensureTrustStore();
        $validated = $request->validate([
            'lat' => 'required|numeric|between:-90,90',
            'lng' => 'required|numeric|between:-180,180',
            'cod_limit' => 'nullable|numeric|min:0|max:500000',
        ]);

        Setting::set('rider_store_lat', (string) round((float) $validated['lat'], 7), 'rider');
        Setting::set('rider_store_lng', (string) round((float) $validated['lng'], 7), 'rider');
        if (isset($validated['cod_limit'])) {
            Setting::set('rider_cod_limit', (string) round((float) $validated['cod_limit'], 2), 'rider');
        }

        return response()->json([
            'success' => true,
            'state' => $this->buildRiderStatePayload($store),
        ]);
    }

    protected function decodeAndValidatePhotoUnder500KB(string $base64Input): ?string
    {
        $raw = trim($base64Input);
        if ($raw === '') {
            return null;
        }
        $data = str_contains($raw, ',') ? substr($raw, strpos($raw, ',') + 1) : $raw;
        $bin = base64_decode($data, true);
        if ($bin === false) {
            return null;
        }
        if (strlen($bin) > 512000) {
            return 'TOO_LARGE';
        }
        return $raw;
    }

    public function uploadOrderPhoto(Request $request, Order $order): JsonResponse
    {
        $store = $this->ensureTrustStore();
        $validated = $request->validate([
            'stage' => 'required|in:pickup,delivery',
            'photo_base64' => 'required|string',
            'note' => 'nullable|string|max:400',
            'send_chat' => 'nullable|boolean',
        ]);

        $checked = $this->decodeAndValidatePhotoUnder500KB($validated['photo_base64']);
        if ($checked === 'TOO_LARGE') {
            return response()->json([
                'success' => false,
                'message' => 'ขนาดไฟล์รูปเกิน 500 KB กรุณาถ่ายใหม่อีกครั้ง',
            ], 422);
        }
        if ($checked === null) {
            return response()->json([
                'success' => false,
                'message' => 'รูปแบบไฟล์รูปภาพไม่ถูกต้อง',
            ], 422);
        }

        $stage = $validated['stage'];
        $folder = $stage === 'pickup' ? 'rider_pickup' : 'pod';
        $prefix = ($stage === 'pickup' ? 'pickup_' : 'pod_') . $order->id;
        $url = UploadedMedia::storeBase64($folder, $checked, $prefix);
        if (!$url) {
            return response()->json(['success' => false, 'message' => 'บันทึกรูปไม่สำเร็จ'], 500);
        }

        if ($stage === 'pickup') {
            $order->pickup_photo_url = $url;
        } else {
            $order->pod_photo_url = $url;
        }
        $order->save();

        $user = Auth::user();
        $profile = LoginLandingResolver::resolveProfile($user, session('auth_user_profile'));
        $riderName = $profile['name'] ?? ($user?->name ?? 'ไรเดอร์ร้าน');
        $note = trim((string) ($validated['note'] ?? ''));

        if ($request->boolean('send_chat', true) && Schema::hasTable('chat_messages')) {
            $label = $stage === 'pickup'
                ? "ไรเดอร์ ({$riderName}) ถ่ายรูปยืนยันรับออเดอร์คิว {$order->queue_number} เรียบร้อยแล้วครับ"
                : "ไรเดอร์ ({$riderName}) ถ่ายรูปยืนยันการจัดส่งออเดอร์คิว {$order->queue_number} เรียบร้อยแล้วครับ";
            if ($note !== '') {
                $label .= "\nหมายเหตุ: {$note}";
            }
            $this->appendRiderChatMessage($order, $label, $url, $order->rider_lat, $order->rider_lng, $riderName);
        }

        AuditLog::record('rider', 'photo', $stage === 'pickup' ? 'ถ่ายรูปยืนยันรับของ' : 'ถ่ายรูปยืนยันส่งของ', "คิว {$order->queue_number} ({$order->order_no})");

        return response()->json([
            'success' => true,
            'stage' => $stage,
            'photo_url' => $url,
            'state' => $this->buildRiderStatePayload($store),
        ]);
    }

    public function updateOrderStep(Request $request, Order $order): JsonResponse
    {
        $store = $this->ensureTrustStore();
        $validated = $request->validate([
            'action' => 'required|in:accept,pickup,arrived,release',
            'pickup_photo_base64' => 'nullable|string',
            'lat' => 'nullable|numeric|between:-90,90',
            'lng' => 'nullable|numeric|between:-180,180',
        ]);

        $user = Auth::user();
        $profile = LoginLandingResolver::resolveProfile($user, session('auth_user_profile'));
        $riderName = $profile['name'] ?? ($user?->name ?? 'ไรเดอร์ร้าน');
        $now = Carbon::now('Asia/Bangkok');
        $action = $validated['action'];
        $pickupPhotoUrl = $order->pickup_photo_url;

        if ($action === 'accept') {
            $order->rider_status = 'assigned';
            $order->rider_user_id = $user?->id;
            $order->rider_name = $riderName;
            $order->rider_assigned_at = $order->rider_assigned_at ?: $now;
            if (in_array($order->status, ['pending'], true)) {
                $order->status = 'confirmed';
            }
            $label = 'ไรเดอร์รับงานจัดส่ง';
        } elseif ($action === 'pickup') {
            if (!empty($validated['pickup_photo_base64'])) {
                $checked = $this->decodeAndValidatePhotoUnder500KB($validated['pickup_photo_base64']);
                if ($checked === 'TOO_LARGE') {
                    return response()->json(['success' => false, 'message' => 'ขนาดไฟล์รูปเกิน 500 KB กรุณาถ่ายใหม่'], 422);
                }
                if ($checked !== null) {
                    $pickupPhotoUrl = UploadedMedia::storeBase64('rider_pickup', $checked, 'pickup_' . $order->id);
                    $order->pickup_photo_url = $pickupPhotoUrl;
                }
            }
            if (empty($order->pickup_photo_url)) {
                return response()->json([
                    'success' => false,
                    'require_photo' => 'pickup',
                    'message' => 'กรุณาถ่ายรูปยืนยันตอนรับของก่อนกดรับอาหารออกจากร้าน',
                ], 422);
            }
            $order->rider_status = 'picked_up';
            $order->rider_user_id = $order->rider_user_id ?: $user?->id;
            $order->rider_name = $order->rider_name ?: $riderName;
            $order->rider_assigned_at = $order->rider_assigned_at ?: $now;
            $order->rider_picked_up_at = $now;
            $order->kitchen_step = 3;
            $order->status = 'ready';
            $label = 'ไรเดอร์รับออเดอร์ออกจากร้าน (กำลังนำส่ง)';
        } elseif ($action === 'arrived') {
            $order->rider_status = 'arrived';
            $order->rider_arrived_at = $now;
            $label = 'ไรเดอร์ถึงจุดส่งลูกค้าแล้ว';
        } else {
            $order->rider_status = 'waiting';
            $order->rider_user_id = null;
            $order->rider_name = null;
            $order->rider_assigned_at = null;
            $order->rider_picked_up_at = null;
            $order->rider_arrived_at = null;
            $label = 'คืนงานส่งกลับคิวรอรับ';
        }

        if (isset($validated['lat'], $validated['lng'])) {
            $order->rider_lat = round((float) $validated['lat'], 7);
            $order->rider_lng = round((float) $validated['lng'], 7);
            $order->rider_location_updated_at = $now;
        }

        $order->save();

        // Notify customer chat thread automatically on pickup / arrival (with pickup photo attached!)
        if (in_array($action, ['pickup', 'arrived'], true) && Schema::hasTable('chat_messages')) {
            $autoText = $action === 'pickup'
                ? "ไรเดอร์ ({$riderName}) รับออเดอร์คิว {$order->queue_number} ออกจากร้านแล้ว กำลังเดินทางไปส่งครับ"
                : "ไรเดอร์ ({$riderName}) เดินทางถึงจุดส่งแล้วครับ กรุณารับสายหรือเตรียมรับออเดอร์คิว {$order->queue_number}";
            $attachImg = $action === 'pickup' ? $pickupPhotoUrl : null;
            $this->appendRiderChatMessage($order, $autoText, $attachImg, $order->rider_lat, $order->rider_lng, $riderName);
        }

        AuditLog::record('rider', 'step', $label, "คิว {$order->queue_number} ({$order->order_no})", [
            'order_id' => $order->id,
            'rider_status' => $order->rider_status,
        ]);

        return response()->json([
            'success' => true,
            'state' => $this->buildRiderStatePayload($store),
        ]);
    }

    public function updateLocation(Request $request, Order $order): JsonResponse
    {
        $store = $this->ensureTrustStore();
        $validated = $request->validate([
            'lat' => 'required|numeric|between:-90,90',
            'lng' => 'required|numeric|between:-180,180',
        ]);

        $now = Carbon::now('Asia/Bangkok');
        $lat = round((float) $validated['lat'], 7);
        $lng = round((float) $validated['lng'], 7);

        $order->rider_lat = $lat;
        $order->rider_lng = $lng;
        $order->rider_location_updated_at = $now;
        $order->save();

        return response()->json([
            'success' => true,
            'lat' => $lat,
            'lng' => $lng,
            'updated_at' => $now->format('H:i:s'),
            'state' => $this->buildRiderStatePayload($store),
        ]);
    }

    public function deliverOrder(Request $request, Order $order): JsonResponse
    {
        $store = $this->ensureTrustStore();
        $validated = $request->validate([
            'payment_mode' => 'required|in:already_paid,cod_cash,transfer,split',
            'cash_received' => 'nullable|numeric|min:0',
            'transfer_amount' => 'nullable|numeric|min:0',
            'pod_mode' => 'required|in:handover,drop_door',
            'pod_photo_base64' => 'nullable|string',
            'pod_note' => 'nullable|string|max:500',
            'lat' => 'nullable|numeric|between:-90,90',
            'lng' => 'nullable|numeric|between:-180,180',
        ]);

        $user = Auth::user();
        $profile = LoginLandingResolver::resolveProfile($user, session('auth_user_profile'));
        $riderName = $profile['name'] ?? ($user?->name ?? 'ไรเดอร์ร้าน');
        $now = Carbon::now('Asia/Bangkok');
        $total = round((float) ($order->total_amount ?? 0), 2);
        $mode = $validated['payment_mode'];

        $podPhotoUrl = $order->pod_photo_url;
        if (!empty($validated['pod_photo_base64'])) {
            $checked = $this->decodeAndValidatePhotoUnder500KB($validated['pod_photo_base64']);
            if ($checked === 'TOO_LARGE') {
                return response()->json([
                    'success' => false,
                    'message' => 'ขนาดไฟล์รูปเกิน 500 KB กรุณาถ่ายใหม่อีกครั้ง',
                ], 422);
            }
            if ($checked !== null) {
                $saved = UploadedMedia::storeBase64('pod', $checked, 'pod_' . $order->id);
                if ($saved) {
                    $podPhotoUrl = $saved;
                }
            }
        }
        if (empty($podPhotoUrl)) {
            return response()->json([
                'success' => false,
                'require_photo' => 'delivery',
                'message' => 'กรุณาถ่ายรูปหลักฐานการส่งของก่อนกดยืนยันส่งมอบสำเร็จ',
            ], 422);
        }

        $cashCollected = null;
        $changeAmount = 0.0;
        $netCash = 0.0;
        $netTransfer = 0.0;

        if ($mode === 'cod_cash') {
            $cashCollected = round((float) ($validated['cash_received'] ?? $total), 2);
            if ($cashCollected < $total) {
                return response()->json([
                    'success' => false,
                    'message' => 'ยอดเงินสดที่รับมาน้อยกว่ายอดออเดอร์ (฿' . number_format($total, 2) . ')',
                ], 422);
            }
            $changeAmount = round(max(0.0, $cashCollected - $total), 2);
            $netCash = $total;
            $order->payment_method = 'cash';
            $order->is_cod = true;
            $order->cod_expected_amount = $order->cod_expected_amount ?? $total;
            $order->cod_collected_amount = $cashCollected;
            $order->cod_change_amount = $changeAmount;
            $order->paid_cash_amount = $netCash;
            $order->paid_transfer_amount = 0;
        } elseif ($mode === 'transfer') {
            $netTransfer = round((float) ($validated['transfer_amount'] ?? $total), 2);
            $order->payment_method = 'promptpay';
            $order->paid_cash_amount = 0;
            $order->paid_transfer_amount = $netTransfer > 0 ? $netTransfer : $total;
        } elseif ($mode === 'split') {
            $cashInput = round((float) ($validated['cash_received'] ?? 0), 2);
            $transferInput = round((float) ($validated['transfer_amount'] ?? 0), 2);
            if (($cashInput + $transferInput) < $total) {
                return response()->json([
                    'success' => false,
                    'message' => 'ยอดรวมเงินสด + โอนน้อยกว่ายอดออเดอร์ (฿' . number_format($total, 2) . ')',
                ], 422);
            }
            $netTransfer = min($total, $transferInput);
            $netCash = max(0.0, round($total - $netTransfer, 2));
            $changeAmount = max(0.0, round($cashInput - $netCash, 2));
            $cashCollected = $cashInput;
            $order->cod_collected_amount = $cashCollected;
            $order->cod_change_amount = $changeAmount;
            $order->paid_cash_amount = $netCash;
            $order->paid_transfer_amount = $netTransfer;
        } else {
            // already_paid: keep original paid channel intact
            if (strtolower((string) $order->payment_method) === 'cash') {
                $order->paid_cash_amount = $order->paid_cash_amount ?? $total;
            } else {
                $order->paid_transfer_amount = $order->paid_transfer_amount ?? $total;
            }
        }

        // Dual sync: mark order paid & completed so Accounting / Overview updates immediately,
        // while leaving cod_remitted_at NULL so Rider COD Wallet tracks held cash until remitted!
        $order->payment_status = 'paid';
        $order->paid_at = $order->paid_at ?: $now;
        $order->status = 'completed';
        $order->completed_at = $now;
        $order->rider_status = 'delivered';
        $order->rider_user_id = $order->rider_user_id ?: $user?->id;
        $order->rider_name = $order->rider_name ?: $riderName;
        $order->rider_assigned_at = $order->rider_assigned_at ?: $now;
        $order->rider_picked_up_at = $order->rider_picked_up_at ?: $now;
        $order->rider_arrived_at = $order->rider_arrived_at ?: $now;
        $order->rider_delivered_at = $now;
        $order->pod_mode = $validated['pod_mode'];
        $order->pod_photo_url = $podPhotoUrl;
        $order->pod_note = isset($validated['pod_note']) ? trim((string) $validated['pod_note']) : null;
        if (isset($validated['lat'], $validated['lng'])) {
            $order->pod_lat = round((float) $validated['lat'], 7);
            $order->pod_lng = round((float) $validated['lng'], 7);
            $order->rider_lat = $order->pod_lat;
            $order->rider_lng = $order->pod_lng;
            $order->rider_location_updated_at = $now;
        }
        if (!empty($order->pod_note)) {
            $order->delivery_note = trim(((string) ($order->delivery_note ?? '')) . ' ' . $order->pod_note);
        }
        $order->save();

        // Post delivery proof notice into customer chat
        if (Schema::hasTable('chat_messages')) {
            $podLabel = $validated['pod_mode'] === 'drop_door' ? 'วางไว้หน้าประตู/จุดนัดพบ' : 'ส่งถึงมือลูกค้า';
            $cashText = $netCash > 0 ? ' · รับเงินสด COD ฿' . number_format($netCash, 2) : '';
            $msgText = "ส่งมอบออเดอร์คิว {$order->queue_number} เรียบร้อยแล้ว ({$podLabel}){$cashText}";
            if (!empty($order->pod_note)) {
                $msgText .= "\nหมายเหตุ: {$order->pod_note}";
            }
            $this->appendRiderChatMessage($order, $msgText, $podPhotoUrl, $order->pod_lat, $order->pod_lng, $riderName);
        }

        AuditLog::record(
            'rider',
            'delivered',
            'ไรเดอร์ส่งมอบออเดอร์สำเร็จ (ซิงค์บัญชี + กระเป๋าเงิน COD)',
            "คิว {$order->queue_number} · สด ฿" . number_format($netCash, 2) . ' / โอน ฿' . number_format($netTransfer, 2),
            [
                'order_id' => $order->id,
                'payment_mode' => $mode,
                'pod_mode' => $order->pod_mode,
                'has_photo' => !empty($podPhotoUrl),
            ]
        );

        return response()->json([
            'success' => true,
            'state' => $this->buildRiderStatePayload($store),
        ]);
    }

    public function reportIssue(Request $request, Order $order): JsonResponse
    {
        $store = $this->ensureTrustStore();
        $validated = $request->validate([
            'issue_type' => 'required|in:unreachable,wait_over_10,wrong_address,damaged,other',
            'note' => 'nullable|string|max:500',
        ]);

        $labels = [
            'unreachable' => 'ติดต่อลูกค้าไม่ได้',
            'wait_over_10' => 'รอลูกค้าเกิน 10 นาที',
            'wrong_address' => 'ที่อยู่ / หมุดแผนที่ไม่ตรง',
            'damaged' => 'สินค้า/บรรจุภัณฑ์เสียหาย',
            'other' => 'แจ้งปัญหาจัดส่งเพิ่มเติม',
        ];
        $label = $labels[$validated['issue_type']] ?? 'แจ้งปัญหาจัดส่ง';
        $note = trim((string) ($validated['note'] ?? ''));

        AuditLog::record('rider', 'issue', "แจ้งปัญหา: {$label}", "คิว {$order->queue_number} ({$order->order_no})", [
            'order_id' => $order->id,
            'issue_type' => $validated['issue_type'],
            'note' => $note,
        ]);

        if (Schema::hasTable('chat_messages')) {
            $msg = "[แจ้งปัญหาจัดส่ง] {$label}" . ($note !== '' ? " — {$note}" : '');
            $this->appendRiderChatMessage($order, $msg, null, $order->rider_lat, $order->rider_lng, Auth::user()?->name ?? 'ไรเดอร์ร้าน');
        }

        return response()->json([
            'success' => true,
            'message' => 'บันทึกแจ้งปัญหาเรียบร้อยแล้ว',
            'state' => $this->buildRiderStatePayload($store),
        ]);
    }

    public function cancelOrder(Request $request, Order $order): JsonResponse
    {
        $store = $this->ensureTrustStore();
        $validated = $request->validate([
            'cancel_reason' => 'required|in:customer_cancelled,unreachable,wait_over_10,wrong_address,out_of_stock,damaged,other',
            'note' => 'nullable|string|max:500',
        ]);

        if ($order->status === 'completed') {
            return response()->json([
                'success' => false,
                'message' => 'ไม่สามารถยกเลิกออเดอร์ที่ส่งมอบสำเร็จแล้ว',
            ], 422);
        }
        if ($order->status === 'cancelled') {
            return response()->json([
                'success' => false,
                'message' => 'ออเดอร์นี้ถูกยกเลิกไปแล้ว',
            ], 422);
        }

        $labels = [
            'customer_cancelled' => 'ลูกค้าขอยกเลิกออเดอร์',
            'unreachable' => 'ติดต่อลูกค้าไม่ได้',
            'wait_over_10' => 'รอลูกค้าเกิน 10 นาที / ไม่มีผู้รับ',
            'wrong_address' => 'ที่อยู่นอกพื้นที่ / หมุดผิด',
            'out_of_stock' => 'สินค้าหมด / ทำรายการไม่ทัน',
            'damaged' => 'สินค้าเสียหายระหว่างจัดส่ง',
            'other' => 'สาเหตุอื่น ๆ',
        ];
        $label = $labels[$validated['cancel_reason']] ?? 'ยกเลิกออเดอร์';
        $note = trim((string) ($validated['note'] ?? ''));
        $reasonText = "[ยกเลิกออเดอร์] {$label}" . ($note !== '' ? " — {$note}" : '');
        $existingNotes = trim((string) ($order->notes ?? ''));
        $updatedNotes = $existingNotes !== '' ? "{$existingNotes} | {$reasonText}" : $reasonText;

        $order->update([
            'status' => 'cancelled',
            'notes' => mb_substr($updatedNotes, 0, 255),
        ]);

        AuditLog::record('rider', 'cancel', "ยกเลิกออเดอร์: {$label}", "คิว {$order->queue_number} ({$order->order_no})", [
            'order_id' => $order->id,
            'cancel_reason' => $validated['cancel_reason'],
            'note' => $note,
        ]);

        if (Schema::hasTable('chat_messages')) {
            $this->appendRiderChatMessage($order, $reasonText, null, $order->rider_lat, $order->rider_lng, Auth::user()?->name ?? 'ไรเดอร์ร้าน');
        }

        return response()->json([
            'success' => true,
            'message' => "ยกเลิกออเดอร์คิว {$order->queue_number} เรียบร้อยแล้ว",
            'order_id' => $order->id,
            'status' => 'cancelled',
            'cancel_reason' => $validated['cancel_reason'],
            'cancel_reason_label' => $label,
            'state' => $this->buildRiderStatePayload($store),
        ]);
    }

    public function remitCod(Request $request): JsonResponse
    {
        $store = $this->ensureTrustStore();
        $validated = $request->validate([
            'received_by_name' => 'nullable|string|max:120',
            'note' => 'nullable|string|max:500',
            'order_ids' => 'nullable|array',
            'order_ids.*' => 'integer',
        ]);

        $now = Carbon::now('Asia/Bangkok');
        $user = Auth::user();
        $profile = LoginLandingResolver::resolveProfile($user, session('auth_user_profile'));
        $riderName = $profile['name'] ?? ($user?->name ?? 'ไรเดอร์ร้าน');
        $receivedBy = trim((string) ($validated['received_by_name'] ?? '')) ?: $riderName;

        $query = Order::where('status', 'completed')
            ->whereNull('cod_remitted_at')
            ->whereNotNull('rider_delivered_at')
            ->where('paid_cash_amount', '>', 0);

        if (!empty($validated['order_ids'])) {
            $query->whereIn('id', $validated['order_ids']);
        }

        $orders = $query->get();
        if ($orders->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'ไม่มียอดเงินสด COD ค้างส่งคืนร้านในขณะนี้',
            ], 422);
        }

        $totalCash = round((float) $orders->sum('paid_cash_amount'), 2);
        $totalTransfer = round((float) $orders->sum('paid_transfer_amount'), 2);

        $settlement = DB::transaction(function () use ($orders, $user, $riderName, $totalCash, $totalTransfer, $receivedBy, $validated, $now) {
            $seqNo = 'COD-' . $now->format('Ymd-His') . '-' . strtoupper(Str::random(3));
            $settlement = RiderCodSettlement::create([
                'settlement_no' => $seqNo,
                'rider_user_id' => $user?->id,
                'rider_name' => $riderName,
                'orders_count' => $orders->count(),
                'total_cash_amount' => $totalCash,
                'total_transfer_amount' => $totalTransfer,
                'received_by_name' => $receivedBy,
                'order_nos_json' => json_encode($orders->pluck('order_no')->values()->all(), JSON_UNESCAPED_UNICODE),
                'note' => trim((string) ($validated['note'] ?? '')),
                'remitted_at' => $now,
            ]);

            Order::whereIn('id', $orders->pluck('id')->all())->update([
                'cod_remitted_at' => $now,
                'cod_settlement_id' => $settlement->id,
            ]);

            return $settlement;
        });

        AuditLog::record(
            'rider',
            'cod_remit',
            "ปิดรอบส่งเงินสด COD คืนร้าน {$settlement->settlement_no}",
            "จำนวน {$settlement->orders_count} ออเดอร์ · เงินสด ฿" . number_format($totalCash, 2),
            ['settlement_id' => $settlement->id, 'received_by' => $receivedBy]
        );

        return response()->json([
            'success' => true,
            'settlement' => $settlement,
            'state' => $this->buildRiderStatePayload($store),
        ]);
    }

    public function getChatMessages(Request $request): JsonResponse
    {
        $this->ensureTrustStore();
        if ($denied = $this->ensureAdminForRiderChat($request)) {
            return $denied;
        }

        $orderNo = trim((string) $request->query('order_no', ''));
        if ($orderNo === '') {
            return response()->json(['success' => true, 'messages' => [], 'order' => null]);
        }

        $order = Order::with('items')->where('order_no', $orderNo)->first();
        if (!$order) {
            return response()->json(['success' => false, 'message' => 'ไม่พบออเดอร์'], 404);
        }

        $messages = ChatMessage::where('order_no', $orderNo)
            ->orderBy('created_at', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        // Mark customer messages as read when Admin views the rider thread
        ChatMessage::where('order_no', $orderNo)
            ->where('sender', 'customer')
            ->where('is_read', false)
            ->update(['is_read' => true]);

        $storeCtx = StorefrontHelper::resolveContext();
        $storeLat = (float) ($storeCtx['store_lat'] ?? self::DEFAULT_STORE_LAT);
        $storeLng = (float) ($storeCtx['store_lng'] ?? self::DEFAULT_STORE_LNG);

        return response()->json([
            'success' => true,
            'store' => [
                'lat' => $storeLat,
                'lng' => $storeLng,
                'map_url' => $storeCtx['map_url'] ?? '',
            ],
            'order' => [
                'id' => $order->id,
                'order_no' => $order->order_no,
                'queue_number' => $order->queue_number,
                'customer_name' => $order->customer_name ?: 'ลูกค้า',
                'customer_phone' => $order->customer_phone ?: '',
                'address' => $this->resolveOrderAddress($order),
                'status' => $order->status,
                'rider_status' => $order->status === 'completed' ? 'delivered' : ($order->rider_status ?: 'waiting'),
                'rider_lat' => $order->rider_lat !== null ? (float) $order->rider_lat : null,
                'rider_lng' => $order->rider_lng !== null ? (float) $order->rider_lng : null,
                'delivery_lat' => $order->delivery_lat !== null ? (float) $order->delivery_lat : null,
                'delivery_lng' => $order->delivery_lng !== null ? (float) $order->delivery_lng : null,
                'store_lat' => $storeLat,
                'store_lng' => $storeLng,
                'distance_km' => $order->delivery_distance_km !== null
                    ? round((float) $order->delivery_distance_km, 2)
                    : (($order->delivery_lat !== null && $order->delivery_lng !== null)
                        ? StorefrontHelper::calculateDistanceKm($storeLat, $storeLng, (float) $order->delivery_lat, (float) $order->delivery_lng)
                        : null),
                'total_amount' => round((float) $order->total_amount, 2),
                'is_cod' => (bool) ($order->is_cod ?? false),
                'items_count' => (int) $order->items->sum('quantity_sticks'),
            ],
            'messages' => $messages->map(function (ChatMessage $m) {
                $meta = is_array($m->meta_payload) ? $m->meta_payload : [];
                $role = $m->sender_role ?: ($meta['sender_role'] ?? ($m->sender === 'customer' ? 'customer' : 'shop'));
                return [
                    'id' => $m->id,
                    'sender' => $m->sender,
                    'sender_role' => $role,
                    'sender_name' => $m->sender_name ?: ($meta['sender_name'] ?? null),
                    'message' => $m->message,
                    'image_url' => $m->image_url,
                    'meta_payload' => $meta,
                    'time' => $m->created_at?->copy()->timezone('Asia/Bangkok')->format('H:i') . ' น.',
                ];
            })->values()->all(),
        ]);
    }

    public function sendChatMessage(Request $request): JsonResponse
    {
        $this->ensureTrustStore();
        if ($denied = $this->ensureAdminForRiderChat($request)) {
            return $denied;
        }

        $validated = $request->validate([
            'order_no' => 'required|string|max:100',
            'message' => 'nullable|string|max:1000',
            'image_base64' => 'nullable|string',
            'media_file' => 'nullable|file|max:8192|mimetypes:image/jpeg,image/png,image/webp,image/gif,video/mp4,video/webm,video/quicktime,video/x-m4v,video/3gpp,video/ogg',
            'media_type' => 'nullable|in:image,video',
            'lat' => 'nullable|numeric|between:-90,90',
            'lng' => 'nullable|numeric|between:-180,180',
        ]);

        $order = Order::where('order_no', $validated['order_no'])->firstOrFail();
        $msgText = trim((string) ($validated['message'] ?? ''));
        $imageUrl = null;
        $mediaType = null;
        if ($request->hasFile('media_file') && $request->file('media_file')->isValid()) {
            $file = $request->file('media_file');
            $mime = strtolower((string) ($file->getMimeType() ?: ''));
            $isVideo = str_starts_with($mime, 'video/') || ($validated['media_type'] ?? '') === 'video';
            $ext = strtolower($file->getClientOriginalExtension() ?: ($isVideo ? 'mp4' : 'jpg'));
            if ($ext === 'jpeg') {
                $ext = 'jpg';
            }
            $mediaType = $isVideo ? 'video' : 'image';
            $key = 'rider_chat/rc_' . $order->id . '_' . time() . '_' . Str::lower(Str::random(6)) . '.' . $ext;
            $imageUrl = UploadedMedia::storeUploadedFile($key, $file);
        } elseif (!empty($validated['image_base64'])) {
            $rawB64 = (string) $validated['image_base64'];
            $isVideoB64 = str_starts_with(strtolower(trim($rawB64)), 'data:video/') || ($validated['media_type'] ?? '') === 'video';
            $payloadPart = str_contains($rawB64, ',') ? substr($rawB64, strpos($rawB64, ',') + 1) : $rawB64;
            $binLen = strlen((string) base64_decode($payloadPart, true));
            $maxBytes = $isVideoB64 ? 8 * 1024 * 1024 : 2 * 1024 * 1024;
            if ($binLen > $maxBytes) {
                return response()->json([
                    'success' => false,
                    'message' => $isVideoB64 ? 'ขนาดคลิปวีดีโอเกิน 8 MB กรุณาอัดคลิปให้สั้นลงครับ' : 'ขนาดไฟล์รูปภาพใหญ่เกินไป',
                ], 422);
            }
            $mediaType = $isVideoB64 ? 'video' : 'image';
            $imageUrl = UploadedMedia::storeBase64('rider_chat', $rawB64, 'rc_' . $order->id);
        }

        $lat = isset($validated['lat']) ? round((float) $validated['lat'], 7) : null;
        $lng = isset($validated['lng']) ? round((float) $validated['lng'], 7) : null;
        if ($msgText === '' && $imageUrl === null && ($lat === null || $lng === null)) {
            return response()->json(['success' => false, 'message' => 'กรุณากรอกข้อความ แนบรูป/วีดีโอ หรือแชร์พิกัด'], 422);
        }

        if ($lat !== null && $lng !== null) {
            $order->rider_lat = $lat;
            $order->rider_lng = $lng;
            $order->rider_location_updated_at = Carbon::now('Asia/Bangkok');
            $order->save();
            if ($msgText === '') {
                $msgText = "แชร์ตำแหน่งปัจจุบันของไรเดอร์: https://maps.google.com/?q={$lat},{$lng}";
            }
        }

        $user = Auth::user();
        $profile = LoginLandingResolver::resolveProfile($user, session('auth_user_profile'));
        $riderName = $profile['name'] ?? ($user?->name ?? 'ไรเดอร์ร้าน');

        $chat = $this->appendRiderChatMessage($order, $msgText, $imageUrl, $lat, $lng, $riderName, $mediaType);

        return response()->json([
            'success' => true,
            'message' => [
                'id' => $chat->id,
                'sender' => $chat->sender,
                'sender_role' => 'rider',
                'sender_name' => $riderName,
                'message' => $chat->message,
                'image_url' => $chat->image_url,
                'meta_payload' => $chat->meta_payload,
                'time' => $chat->created_at?->copy()->timezone('Asia/Bangkok')->format('H:i') . ' น.',
            ],
        ]);
    }

    protected function appendRiderChatMessage(
        Order $order,
        string $message,
        ?string $imageUrl,
        ?float $lat,
        ?float $lng,
        string $riderName,
        ?string $mediaType = null
    ): ChatMessage {
        $meta = [
            'sender_role' => 'rider',
            'sender_name' => $riderName,
            'order_no' => $order->order_no,
            'queue_number' => $order->queue_number,
        ];
        if ($mediaType) {
            $meta['media_type'] = $mediaType;
        } elseif ($imageUrl && preg_match('/\.(mp4|webm|mov|m4v|3gp|ogg)(\?|$)/i', $imageUrl)) {
            $meta['media_type'] = 'video';
        }
        if ($lat !== null && $lng !== null) {
            $meta['lat'] = $lat;
            $meta['lng'] = $lng;
            $meta['map_url'] = "https://maps.google.com/?q={$lat},{$lng}";
        }

        $payload = [
            'session_id' => 'rider_' . $order->order_no,
            'order_id' => $order->id,
            'order_no' => $order->order_no,
            'customer_name' => $order->customer_name,
            'customer_phone' => $order->customer_phone,
            'sender' => 'shop',
            'message' => $message,
            'image_url' => $imageUrl,
            'is_read' => false,
        ];
        if (Schema::hasColumn('chat_messages', 'ip_address') && !empty($order->ip_address)) {
            $payload['ip_address'] = $order->ip_address;
        }
        if (Schema::hasColumn('chat_messages', 'sender_role')) {
            $payload['sender_role'] = 'rider';
        }
        if (Schema::hasColumn('chat_messages', 'sender_name')) {
            $payload['sender_name'] = $riderName . ' (ไรเดอร์)';
        }
        if (Schema::hasColumn('chat_messages', 'meta_payload')) {
            $payload['meta_payload'] = $meta;
        }
        if (Schema::hasColumn('chat_messages', 'channel')) {
            $payload['channel'] = 'web';
        }

        return ChatMessage::create($payload);
    }
}
