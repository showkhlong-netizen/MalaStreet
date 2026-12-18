<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\ChatMessage;
use App\Models\CustomerReward;
use App\Models\InventoryDaily;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PriceHistory;
use App\Models\Product;
use App\Models\Setting;
use App\Models\SocialConversation;
use App\Services\MyStoreTenantHydrator;
use App\Services\TenantDatabaseManager;
use App\Support\StorefrontHelper;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PosController extends Controller
{
    /**
     * Save global POS cart panel size level (1..10) for all users.
     */
    public function saveCartPanelSize(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'level' => 'required|integer|min:1|max:10',
        ]);
        $level = (int) $validated['level'];
        $version = (string) time();
        Setting::set('pos_cart_panel_level', (string) $level, 'pos');
        Setting::set('pos_cart_panel_version', $version, 'pos');

        return response()->json([
            'success' => true,
            'level' => $level,
            'version' => $version,
            'message' => "บันทึกขนาดหน้าต่างระดับ {$level}/10 สำหรับทุกคนแล้ว",
        ]);
    }

    /**
     * Display POS Cashier interface.
     */
    public function index(Request $request): View|JsonResponse
    {
        return $this->buildCashierScreenResponse($request, 'pos.index');
    }

    /**
     * Display POS 2 Cashier interface (exact live-synced sibling workspace).
     */
    public function pos2(Request $request): View|JsonResponse
    {
        return $this->buildCashierScreenResponse($request, 'pos.pos2');
    }

    /**
     * Build the shared POS Cashier HTML or JSON sync response for POS and POS 2.
     */
    protected function buildCashierScreenResponse(Request $request, string $view): View|JsonResponse
    {
        $activeStore = TenantDatabaseManager::activeStore();
        $hydrator = new MyStoreTenantHydrator();
        $isTrustStore = $hydrator->isTrustStoreModel($activeStore);
        if ($isTrustStore) {
            $hydrator->ensureTrustCafeCategoriesAndMockMenuInCurrentTenant();
        }

        $categories = Category::with(['products' => function ($query) {
            $query->with('rawMaterial')->where('is_available', true)->orderBy('sort_order');
        }])->where('is_active', true)->orderBy('sort_order')->get();

        if ($request->wantsJson() || $request->boolean('json')) {
            $allProducts = $categories->flatMap(fn ($c) => $c->products)->sortBy('sort_order')->values();
            return response()->json([
                'success' => true,
                'is_trust_store' => $isTrustStore,
                'products' => $allProducts->map(fn ($p) => [
                    'id' => $p->id,
                    'name' => $p->display_name,
                    'original_name' => $p->name,
                    'description' => $p->description,
                    'image_url' => $p->display_image,
                    'price_per_stick' => (float) $p->price_per_stick,
                    'stock_sticks' => (int) $p->stock_sticks,
                    'raw_material_id' => $p->raw_material_id,
                    'category_slug' => $p->category->slug ?? 'all',
                    'options' => $isTrustStore ? $p->resolved_trust_options : [],
                ])->values(),
                // Active categories (name/icon) so the cashier pills stay in sync with the stock page
                'categories' => $categories->map(fn ($c) => [
                    'id' => $c->id,
                    'slug' => $c->slug,
                    'name' => $c->name,
                    'icon' => (empty($c->icon) || in_array($c->icon, ['🥩', '🍗', '🍢', '🥬', '🍥', '🥤', '🍟'])) ? null : (str_starts_with($c->icon, 'http') ? $c->icon : asset($c->icon)),
                ])->values(),
            ]);
        }

        $today = Carbon::today('Asia/Bangkok');
        $dayStart = $today->copy()->startOfDay();
        $dayEnd = $today->copy()->endOfDay();
        $datePrefix = 'MS-POS-' . $today->format('Ymd') . '-';

        // Today's stats for POS (Asia/Bangkok daily reset)
        $todayOrders = Order::whereBetween('created_at', [$dayStart, $dayEnd])->orderByDesc('created_at')->get();
        $totalSalesToday = $todayOrders->where('payment_status', 'paid')->sum('total_amount');
        $totalOrdersToday = $todayOrders->count();
        $todayPosOrders = Order::where('order_type', 'pos')
            ->where(function ($q) use ($dayStart, $dayEnd, $datePrefix) {
                $q->whereBetween('created_at', [$dayStart, $dayEnd])
                    ->orWhere('order_no', 'like', $datePrefix . '%');
            })
            ->get(['id', 'order_no']);
        $maxPosSeq = $todayPosOrders->count();
        foreach ($todayPosOrders as $existingPos) {
            if (preg_match('/^' . preg_quote($datePrefix, '/') . '(\d+)/', (string) $existingPos->order_no, $m)) {
                $maxPosSeq = max($maxPosSeq, (int) $m[1]);
            }
        }
        $nextDailySeq = $maxPosSeq + 1;
        $nextQueueNumber = str_pad($nextDailySeq, 2, '0', STR_PAD_LEFT);
        $nextOrderRefPreview = $datePrefix . str_pad($nextDailySeq, 3, '0', STR_PAD_LEFT);
        $posTodayDateKey = $today->format('Ymd');
        $posDraftsCount = $this->draftOrdersQuery()->count();
        $posTableLimit = max(1, min(100, (int) Setting::get('pos_table_limit', 20)));
        $posTableConfig = [
            'table_limit' => $posTableLimit,
            'cards_per_row' => max(2, min(8, (int) Setting::get('pos_table_cards_per_row', 5))),
            'table_timers' => json_decode((string) Setting::get('pos_table_timers_json', '{}'), true) ?: [],
            'table_statuses' => $this->resolvePosTableStatuses(),
            'table_reservations' => $this->resolvePosTableReservations(),
            'table_tokens' => $this->resolvePosTableTokens($posTableLimit),
            'table_share_base_url' => $this->resolvePosTableShareBaseUrl(),
        ];

        $priceHistoriesCount = PriceHistory::count();
        $livePosOrders = $this->buildLivePosOrders();
        $onlineOrderStatus = Setting::get('online_order_status', 'preview');

        $posHeroBannerImage = Setting::get('pos_hero_banner_image', '');
        $posHeroHistoryB64 = json_decode(Setting::get('pos_hero_banner_history_b64', '{}'), true) ?: [];
        $activeHeroB64 = $posHeroHistoryB64[$posHeroBannerImage] ?? Setting::get('pos_hero_banner_base64');
        $posHeroBannerImage = $this->restorePersistedHeroUrl($posHeroBannerImage, $activeHeroB64);

        $rawPosHeroPos = Setting::get('pos_hero_banner_position', '{"x":50,"y":50,"scale":1}');
        $posHeroBannerPosition = json_decode($rawPosHeroPos, true) ?: ['x' => 50, 'y' => 50, 'scale' => 1];
        $rawHistory = json_decode(Setting::get('pos_hero_banner_history', '[]'), true) ?: [];
        $posHeroBannerHistory = array_values(array_map(
            fn ($url) => $this->restorePersistedHeroUrl((string) $url, $posHeroHistoryB64[$url] ?? null),
            $rawHistory
        ));

        $promptPaySettings = self::getStorePromptPaySettings();
        $webhookConfig = PaymentWebhookController::getWebhookConfig();
        $globalCartLevel = max(1, min(10, (int) Setting::get('pos_cart_panel_level', 5)));
        $globalCartVersion = (string) Setting::get('pos_cart_panel_version', '0');

        return view($view, compact(
            'categories',
            'todayOrders',
            'totalSalesToday',
            'globalCartLevel',
            'globalCartVersion',
            'totalOrdersToday',
            'nextDailySeq',
            'nextQueueNumber',
            'nextOrderRefPreview',
            'posTodayDateKey',
            'posDraftsCount',
            'posTableConfig',
            'priceHistoriesCount',
            'livePosOrders',
            'onlineOrderStatus',
            'posHeroBannerImage',
            'posHeroBannerPosition',
            'posHeroBannerHistory',
            'promptPaySettings',
            'webhookConfig',
            'isTrustStore',
            'activeStore'
        ));
    }

    /**
     * Toggle online ordering mode between 'preview' and 'live' from POS Cashier.
     */
    public function toggleOnlineMode(Request $request): JsonResponse|\Illuminate\Http\RedirectResponse
    {
        $targetMode = $request->input('mode') === 'live' ? 'live' : 'preview';
        Setting::set('online_order_status', $targetMode);

        $msg = $targetMode === 'live'
            ? 'เปิดบริการสั่งออนไลน์รับออเดอร์จริงเรียบร้อยแล้ว!'
            : 'ปิดบริการออนไลน์ชั่วคราว (โหมดพรีวิว) เรียบร้อยแล้ว';

        AuditLog::record(
            'pos',
            'update',
            $msg,
            "Online Order Mode: {$targetMode}",
            'setting',
            'online_order_status'
        );

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'mode' => $targetMode,
                'message' => $msg,
            ]);
        }

        return redirect()->back()->with('success', $msg);
    }

    /**
     * Restore an ephemeral /uploads/hero file from its DB base64 backup after redeploy/restart.
     */
    protected function restorePersistedHeroUrl(?string $url, ?string $base64Backup): string
    {
        $url = trim((string) $url);
        if ($url === '') {
            return '';
        }

        if (str_contains($url, '/uploads/hero/')) {
            $parsedPath = parse_url($url, PHP_URL_PATH);
            $fullPath = $parsedPath ? public_path(ltrim($parsedPath, '/')) : null;

            if ($fullPath && !file_exists($fullPath) && $base64Backup && str_starts_with($base64Backup, 'data:image/')) {
                $commaPos = strpos($base64Backup, ',');
                $decoded = $commaPos !== false ? base64_decode(substr($base64Backup, $commaPos + 1)) : false;
                if ($decoded !== false && strlen($decoded) > 50) {
                    $dir = dirname($fullPath);
                    if (!file_exists($dir)) {
                        @mkdir($dir, 0755, true);
                    }
                    @file_put_contents($fullPath, $decoded);
                }

                if (!file_exists($fullPath)) {
                    return $base64Backup;
                }
            }
        }

        return $url;
    }

    /**
     * Store new POS order.
     */
    public function storeOrder(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.cooking_type' => 'required|in:grill,soup',
            'items.*.grill_style' => 'nullable|in:brush,dip',
            'items.*.soup_style' => 'nullable|in:mala_rich,tomyum_rich,black_soup',
            'items.*.spiciness_level' => 'required|in:none,mild,medium,hot',
            'items.*.special_instructions' => 'nullable|string|max:500',
            'payment_method' => 'nullable|in:cash,promptpay',
            'cash_received' => 'nullable|numeric|min:0',
            'cash_amount' => 'nullable|numeric|min:0',
            'transfer_amount' => 'nullable|numeric|min:0',
            'is_draft' => 'nullable|boolean',
            'awaiting_webhook' => 'nullable|boolean',
            'customer_name' => 'nullable|string|max:100',
            'customer_phone' => 'nullable|string|max:20',
            'coupon_code' => 'nullable|string|max:30',
            'fulfillment_mode' => 'nullable|in:pos,delivery,pickup',
            'table_number' => 'nullable|string|max:20',
            'notes' => 'nullable|string|max:255',
        ]);

        $order = DB::transaction(function () use ($validated, $request) {
            $today = Carbon::today('Asia/Bangkok');
            $dayStart = $today->copy()->startOfDay();
            $dayEnd = $today->copy()->endOfDay();
            $datePrefix = 'MS-POS-' . $today->format('Ymd') . '-';

            $existingPosToday = Order::where('order_type', 'pos')
                ->where(function ($q) use ($dayStart, $dayEnd, $datePrefix) {
                    $q->whereBetween('created_at', [$dayStart, $dayEnd])
                        ->orWhere('order_no', 'like', $datePrefix . '%');
                })
                ->lockForUpdate()
                ->get(['id', 'order_no']);

            $maxSeq = $existingPosToday->count();
            foreach ($existingPosToday as $existing) {
                if (preg_match('/^' . preg_quote($datePrefix, '/') . '(\d+)/', (string) $existing->order_no, $m)) {
                    $maxSeq = max($maxSeq, (int) $m[1]);
                }
            }
            $nextSeq = $maxSeq + 1;
            $queueNumber = str_pad($nextSeq, 2, '0', STR_PAD_LEFT);
            $uniqueSuffix = strtoupper(\Illuminate\Support\Str::random(3));
            $orderNo = $datePrefix . str_pad($nextSeq, 3, '0', STR_PAD_LEFT) . '-' . $uniqueSuffix;

            $subtotal = 0;
            $soupSubtotal = 0;
            $soupExtraTotal = 0;
            $orderItemsData = [];

            foreach ($validated['items'] as $item) {
                $product = Product::findOrFail($item['product_id']);
                $qty = (int) $item['quantity'];
                $lineSubtotal = $product->price_per_stick * $qty;
                $subtotal += $lineSubtotal;

                if ($item['cooking_type'] === 'soup') {
                    $soupSubtotal += $lineSubtotal;
                }

                // Deduct inventory sticks from Product
                $product->decrement('stock_sticks', $qty);

                // Update or create InventoryDaily for today
                $inventory = InventoryDaily::firstOrCreate(
                    [
                        'record_date' => $today,
                        'product_id' => $product->id,
                    ],
                    [
                        'opening_sticks' => $product->stock_sticks + $qty, // default assumption
                        'added_sticks' => 0,
                        'sold_sticks' => 0,
                        'waste_sticks' => 0,
                        'expected_closing_sticks' => $product->stock_sticks,
                    ]
                );

                $inventory->increment('sold_sticks', $qty);
                $inventory->expected_closing_sticks = max(0, ($inventory->opening_sticks + $inventory->added_sticks) - $inventory->sold_sticks - $inventory->waste_sticks);
                $inventory->save();

                $orderItemsData[] = [
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'quantity_sticks' => $qty,
                    'unit_price' => $product->price_per_stick,
                    'subtotal' => $lineSubtotal,
                    'cooking_type' => $item['cooking_type'],
                    'grill_style' => $item['cooking_type'] === 'grill' ? ($item['grill_style'] ?? 'brush') : null,
                    'soup_style' => $item['cooking_type'] === 'soup' ? ($item['soup_style'] ?? 'mala_rich') : null,
                    'spiciness_level' => $item['spiciness_level'] ?? 'medium',
                    'special_instructions' => $item['special_instructions'] ?? null,
                ];
            }

            // กติกาค่าน้ำซุปหม่าล่า: ขั้นต่ำ 45 บาท ฟรี (หากสั่งแบบน้ำซุปไม่ถึง 45 บาท บวกค่าน้ำซุป 5 บาท)
            $soupExtraTotal = ($soupSubtotal > 0 && $soupSubtotal < 45) ? 5.00 : 0.00;
            $fulfillmentMode = $validated['fulfillment_mode'] ?? 'pos';
            $deliveryFee = 0.00;
            $discountAmount = 0.00;
            $couponCode = strtoupper(trim($validated['coupon_code'] ?? ''));

            if ($couponCode === 'DISC10' && $subtotal >= 150) {
                $discountAmount = 10.00;
            } elseif ($couponCode === 'DISC20' && $subtotal >= 300) {
                $discountAmount = 20.00;
            }

            $totalExtra = $soupExtraTotal;
            $totalAmount = max(0, $subtotal + $totalExtra - $discountAmount);
            $isDraft = (bool) ($validated['is_draft'] ?? false);
            $awaitingWebhook = (bool) ($validated['awaiting_webhook'] ?? false);
            $isUnpaid = $isDraft || $awaitingWebhook;
            $paymentMethod = $validated['payment_method'] ?? 'cash';

            $cashAmountInput = isset($validated['cash_amount']) ? (float) $validated['cash_amount'] : null;
            $transferAmountInput = isset($validated['transfer_amount']) ? (float) $validated['transfer_amount'] : null;

            $cashReceived = $validated['cash_received'] ?? null;
            $changeAmount = null;

            if ($cashAmountInput !== null || $transferAmountInput !== null) {
                $cashVal = max(0, (float) ($cashAmountInput ?? 0));
                $transferVal = max(0, (float) ($transferAmountInput ?? 0));
                if ($transferVal > 0 && $cashVal <= 0) {
                    $paymentMethod = 'promptpay';
                } elseif ($cashVal > 0 && $transferVal <= 0) {
                    $paymentMethod = 'cash';
                } elseif ($transferVal > 0 && $cashVal > 0) {
                    $paymentMethod = 'promptpay';
                }
                $cashReceived = $cashVal > 0 ? $cashVal : null;
                $changeAmount = max(0, ($cashVal + $transferVal) - $totalAmount);
            } elseif ($paymentMethod === 'cash' && $cashReceived !== null) {
                $changeAmount = max(0, $cashReceived - $totalAmount);
            }

            $tableNo = trim((string) ($validated['table_number'] ?? ''));
            $pickupLabel = $fulfillmentMode === 'delivery'
                ? 'เดลิเวอรี่ (ส่งที่บ้าน)'
                : ($fulfillmentMode === 'pickup' ? 'รับที่ร้าน' : 'บริการหน้าร้าน');
            if ($tableNo !== '') {
                $pickupLabel = "โต๊ะ {$tableNo} · {$pickupLabel}";
            }

            $order = Order::create([
                'order_no' => $orderNo,
                'queue_number' => $queueNumber,
                'order_type' => 'pos',
                'customer_name' => ($validated['customer_name'] ?? null) ?: ($tableNo !== '' ? "ลูกค้าโต๊ะ {$tableNo}" : 'ลูกค้าหน้าร้าน'),
                'customer_phone' => $validated['customer_phone'] ?? null,
                'pickup_time' => $pickupLabel,
                'status' => 'cooking', // POS orders immediately start cooking
                'payment_method' => $paymentMethod,
                'payment_status' => $isUnpaid ? 'unpaid' : 'paid',
                'subtotal' => $subtotal,
                'soup_extra' => $totalExtra,
                'discount' => $discountAmount,
                'total_amount' => $totalAmount,
                'cash_received' => $cashReceived,
                'change_amount' => $changeAmount,
                'paid_cash_amount' => $cashAmountInput !== null ? max(0, $cashAmountInput) : null,
                'paid_transfer_amount' => $transferAmountInput !== null ? max(0, $transferAmountInput) : null,
                'notes' => $validated['notes'] ?? null,
                'paid_at' => $isUnpaid ? null : Carbon::now(),
            ]);

            foreach ($orderItemsData as $itemData) {
                $order->items()->create($itemData);
            }

            $order->load('items.product');

            return $order;
        });

        $tableNo = trim((string) ($validated['table_number'] ?? ''));
        $tableTimers = json_decode((string) Setting::get('pos_table_timers_json', '{}'), true) ?: [];
        $tableStatuses = $this->resolvePosTableStatuses();
        $tableReservations = $this->resolvePosTableReservations();
        if ($tableNo !== '') {
            $tableTimers[$tableNo] = [
                'tableNo' => $tableNo,
                'status' => 'running',
                'startedAtMs' => (int) round(microtime(true) * 1000),
                'stoppedAtMs' => null,
                'orderNo' => $order->order_no,
                'dailySeq' => $order->queue_number,
                'totalAmount' => (float) $order->total_amount,
            ];
            Setting::set('pos_table_timers_json', json_encode($tableTimers, JSON_UNESCAPED_UNICODE), 'pos');
            if (($tableStatuses[$tableNo] ?? null) === 'reserved') {
                unset($tableStatuses[$tableNo]);
                Setting::set('pos_table_statuses_json', json_encode($tableStatuses, JSON_UNESCAPED_UNICODE), 'pos');
            }
            if (isset($tableReservations[$tableNo])) {
                unset($tableReservations[$tableNo]);
                Setting::set('pos_table_reservations_json', json_encode($tableReservations, JSON_UNESCAPED_UNICODE), 'pos');
            }
        }

        $todayPosAfter = Carbon::today('Asia/Bangkok');
        $datePrefixAfter = 'MS-POS-' . $todayPosAfter->format('Ymd') . '-';
        $currentSeqNum = (int) ltrim((string) $order->queue_number, '0');
        $nextDailySeqAfter = max(1, $currentSeqNum + 1);
        $draftsCountAfter = $this->draftOrdersQuery()->count();

        AuditLog::record(
            'pos',
            'create',
            $order->payment_status === 'paid' ? 'เปิดบิลขายหน้าร้าน (POS)' : 'บันทึกร่างออเดอร์หน้าร้าน (POS)',
            "คิว {$order->queue_number} ({$order->order_no}) ยอด ฿" . number_format((float) $order->total_amount, 2),
            [
                'order_id' => $order->id,
                'order_no' => $order->order_no,
                'queue_number' => $order->queue_number,
                'table_number' => $tableNo,
                'total_amount' => $order->total_amount,
                'payment_method' => $order->payment_method,
                'payment_status' => $order->payment_status,
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'บันทึกออเดอร์หน้าร้านเรียบร้อยแล้ว',
            'order' => $order,
            'table_number' => $tableNo,
            'table_timers' => $tableTimers,
            'table_statuses' => $tableStatuses,
            'table_reservations' => $tableReservations,
            'next_daily_seq' => $nextDailySeqAfter,
            'next_queue_number' => str_pad($nextDailySeqAfter, 2, '0', STR_PAD_LEFT),
            'next_order_ref_preview' => $datePrefixAfter . str_pad($nextDailySeqAfter, 3, '0', STR_PAD_LEFT),
            'today_date_key' => $todayPosAfter->format('Ymd'),
            'drafts_count' => $draftsCountAfter,
        ]);
    }

    /**
     * Shared query for unpaid POS drafts and pending online in-store draft orders ("สั่งหน้าร้าน").
     */
    protected function draftOrdersQuery()
    {
        return Order::where('payment_status', 'unpaid')
            ->whereNotIn('status', ['cancelled', 'completed'])
            ->where(function ($q) {
                $q->where('order_type', 'pos')
                    ->orWhere('pickup_time', 'like', '%รออนุมัติ%');
            });
    }

    /**
     * List unpaid POS draft orders (and online "สั่งหน้าร้าน" drafts awaiting approval) formatted for the Kitchen-style POS Drafts modal.
     */
    public function getDraftOrders(): JsonResponse
    {
        $drafts = $this->draftOrdersQuery()
            ->with('items')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(60)
            ->get();

        $storeCtx = StorefrontHelper::resolveContext();
        $activeStore = TenantDatabaseManager::activeStore();
        $storeName = $activeStore->name ?? ($storeCtx['brand_name'] ?? 'TRUST.');

        $payload = $drafts->map(function (Order $order) use ($storeName) {
            $tableNo = '';
            if (preg_match('/โต๊ะ\s*([A-Za-z0-9_-]+)/u', (string) ($order->pickup_time ?? ''), $tm)) {
                $tableNo = $tm[1];
            }
            $isInstoreOnline = ($order->order_type === 'online')
                && str_contains((string) ($order->pickup_time ?? ''), 'รออนุมัติ');

            return [
                'id' => $order->id,
                'order_no' => $order->order_no,
                'queue_number' => $order->queue_number,
                'daily_queue_number' => $order->daily_queue_number,
                'order_date_th' => $order->thai_order_date,
                'order_time_th' => $order->thai_order_time,
                'order_type' => $order->order_type,
                'is_instore_online' => $isInstoreOnline,
                'table_number' => $tableNo,
                'customer_name' => $order->customer_name ?: 'ลูกค้าหน้าร้าน',
                'customer_phone' => $order->customer_phone ?? '',
                'pickup_time' => $order->pickup_time ?: 'บริการหน้าร้าน',
                'status' => $order->status,
                'payment_status' => $order->payment_status,
                'payment_method' => $order->payment_method,
                'subtotal' => (float) $order->subtotal,
                'soup_extra' => (float) $order->soup_extra,
                'discount' => (float) $order->discount,
                'total_amount' => (float) $order->total_amount,
                'notes' => $order->notes ?? '',
                'store_name' => $storeName,
                'created_at_hm' => $order->created_at ? $order->created_at->timezone('Asia/Bangkok')->format('H:i') : '',
                'created_at_ts' => $order->created_at ? ($order->created_at->timestamp * 1000) : 0,
                'items_count' => $order->items->count(),
                'items' => $order->items->map(fn (OrderItem $item) => [
                    'product_id' => $item->product_id,
                    'product_name' => $item->product_name,
                    'quantity' => (int) $item->quantity_sticks,
                    'unit_price' => (float) $item->unit_price,
                    'subtotal' => (float) $item->subtotal,
                    'cooking_type' => $item->cooking_type,
                    'grill_style' => $item->grill_style,
                    'soup_style' => $item->soup_style,
                    'spiciness_level' => $item->spiciness_level,
                    'special_instructions' => $item->special_instructions ?? '',
                ])->values()->all(),
            ];
        })->values()->all();

        return response()->json([
            'success' => true,
            'count' => count($payload),
            'drafts' => $payload,
        ]);
    }

    /**
     * Settle/pay an existing POS draft order cleanly without double-deducting inventory.
     */
    public function payDraftOrder(Request $request, Order $order): JsonResponse
    {
        $validated = $request->validate([
            'payment_method' => 'nullable|in:cash,promptpay',
            'cash_amount' => 'nullable|numeric|min:0',
            'transfer_amount' => 'nullable|numeric|min:0',
            'cash_received' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string|max:255',
            'complete_order' => 'nullable|boolean',
        ]);

        if ($order->payment_status === 'paid') {
            return response()->json([
                'success' => false,
                'message' => 'บิลนี้ชำระเงินแล้ว',
            ], 422);
        }

        $totalAmount = (float) $order->total_amount;
        $cashAmt = isset($validated['cash_amount']) ? max(0.0, (float) $validated['cash_amount']) : null;
        $transferAmt = isset($validated['transfer_amount']) ? max(0.0, (float) $validated['transfer_amount']) : null;
        $payMethod = $validated['payment_method'] ?? 'cash';

        if ($cashAmt !== null || $transferAmt !== null) {
            $cVal = (float) ($cashAmt ?? 0);
            $tVal = (float) ($transferAmt ?? 0);
            if ($tVal > 0 && $cVal <= 0) {
                $payMethod = 'promptpay';
            } elseif ($cVal > 0 && $tVal <= 0) {
                $payMethod = 'cash';
            } elseif ($tVal > 0 && $cVal > 0) {
                $payMethod = 'promptpay';
            }
            $order->paid_cash_amount = $cVal;
            $order->paid_transfer_amount = $tVal;
            $order->cash_received = $cVal > 0 ? $cVal : null;
            $order->change_amount = max(0, ($cVal + $tVal) - $totalAmount);
        } elseif ($payMethod === 'cash' && isset($validated['cash_received'])) {
            $recv = max(0, (float) $validated['cash_received']);
            $order->cash_received = $recv;
            $order->paid_cash_amount = min($totalAmount, $recv);
            $order->paid_transfer_amount = 0;
            $order->change_amount = max(0, $recv - $totalAmount);
        } else {
            $order->paid_cash_amount = $payMethod === 'cash' ? $totalAmount : 0;
            $order->paid_transfer_amount = $payMethod === 'promptpay' ? $totalAmount : 0;
        }

        $order->payment_method = $payMethod;
        $order->payment_status = 'paid';
        $order->paid_at = Carbon::now();
        if (!empty($validated['complete_order'])) {
            $order->status = 'completed';
            $order->completed_at = Carbon::now();
        }
        if (array_key_exists('notes', $validated) && trim((string) $validated['notes']) !== '') {
            $order->notes = trim((string) $validated['notes']);
        }
        $order->save();
        $order->load('items.product');

        AuditLog::record(
            'pos',
            'update',
            'รับชำระเงินจากแบบร่าง POS',
            "คิว {$order->queue_number} ({$order->order_no}) ยอด ฿" . number_format($totalAmount, 2),
            [
                'order_id' => $order->id,
                'order_no' => $order->order_no,
                'payment_method' => $order->payment_method,
                'total_amount' => $totalAmount,
            ]
        );

        $draftsRemaining = $this->draftOrdersQuery()->count();

        return response()->json([
            'success' => true,
            'message' => 'รับชำระเงินจากบิลแบบร่างเรียบร้อยแล้ว',
            'order' => $order,
            'drafts_count' => $draftsRemaining,
        ]);
    }

    /**
     * Approve an online "สั่งหน้าร้าน" draft order so it enters the normal Kitchen Display queue.
     */
    public function approveDraftOrder(Order $order): JsonResponse
    {
        if (in_array($order->status, ['cancelled', 'completed'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'ไม่สามารถอนุมัติออเดอร์ที่เสร็จสิ้นหรือยกเลิกแล้ว',
            ], 422);
        }

        $cleanPickup = trim((string) preg_replace('/\s*\(รออนุมัติ\)/u', '', (string) ($order->pickup_time ?? '')));
        $cleanPickup = trim((string) preg_replace('/\s{2,}/u', ' ', $cleanPickup));
        if ($cleanPickup === '') {
            $cleanPickup = 'สั่งหน้าร้าน';
        }

        $order->update([
            'status' => 'confirmed',
            'pickup_time' => mb_substr($cleanPickup, 0, 100),
        ]);

        if ($order->order_no) {
            ChatMessage::create([
                'session_id' => session()->getId(),
                'order_id' => $order->id,
                'order_no' => $order->order_no,
                'customer_name' => $order->customer_name ?: 'ลูกค้า',
                'customer_phone' => $order->customer_phone,
                'sender' => 'shop',
                'message' => "ทางร้านอนุมัติออเดอร์สั่งหน้าร้านคิว [{$order->queue_number}] ({$order->order_no}) เรียบร้อยแล้ว กำลังส่งเข้าครัวเพื่อจัดเตรียมครับ!",
                'is_read' => false,
            ]);
        }

        AuditLog::record(
            'pos',
            'update',
            "อนุมัติออเดอร์สั่งหน้าร้านคิว {$order->queue_number} ({$order->order_no}) เข้าจอครัว",
            "{$order->queue_number} ({$order->order_no})",
            'order',
            (string) $order->id,
            ['status' => 'confirmed', 'pickup_time' => $order->pickup_time]
        );

        return response()->json([
            'success' => true,
            'message' => "อนุมัติออเดอร์คิว {$order->queue_number} ส่งเข้าจอครัวเรียบร้อยแล้ว",
            'order_id' => $order->id,
            'status' => $order->status,
            'pickup_time' => $order->pickup_time,
            'drafts_count' => $this->draftOrdersQuery()->count(),
        ]);
    }

    /**
     * Assign or clear an optional table number on any POS draft bill (synced with POS table state).
     */
    public function assignDraftTable(Request $request, Order $order): JsonResponse
    {
        $validated = $request->validate([
            'table_number' => 'nullable|string|max:20',
        ]);

        $tableNo = trim((string) ($validated['table_number'] ?? ''));
        $tableLimit = max(1, min(100, (int) Setting::get('pos_table_limit', 20)));
        if ($tableNo !== '') {
            if (!preg_match('/^[0-9A-Za-z_-]{1,12}$/', $tableNo) || (ctype_digit($tableNo) && ((int) $tableNo < 1 || (int) $tableNo > $tableLimit))) {
                return response()->json([
                    'success' => false,
                    'message' => "กรุณาเลือกโต๊ะระหว่าง 1 ถึง {$tableLimit}",
                ], 422);
            }
        }

        $basePickup = trim((string) preg_replace('/^โต๊ะ\s*[A-Za-z0-9_-]+\s*·\s*/u', '', (string) ($order->pickup_time ?? '')));
        if ($basePickup === '') {
            $basePickup = $order->order_type === 'online' ? 'สั่งหน้าร้าน (รออนุมัติ)' : 'บริการหน้าร้าน';
        }
        $newPickup = $tableNo !== '' ? "โต๊ะ {$tableNo} · {$basePickup}" : $basePickup;

        $oldTableNo = '';
        if (preg_match('/โต๊ะ\s*([A-Za-z0-9_-]+)/u', (string) ($order->pickup_time ?? ''), $tm)) {
            $oldTableNo = $tm[1];
        }

        $order->update([
            'pickup_time' => mb_substr($newPickup, 0, 100),
        ]);

        $statuses = $this->resolvePosTableStatuses();
        $timers = json_decode((string) Setting::get('pos_table_timers_json', '{}'), true) ?: [];
        $reservations = $this->resolvePosTableReservations();

        if ($oldTableNo !== '' && $oldTableNo !== $tableNo) {
            if (($reservations[$oldTableNo]['order_no'] ?? '') === $order->order_no) {
                unset($reservations[$oldTableNo]);
                if (($statuses[$oldTableNo] ?? '') === 'reserved') {
                    unset($statuses[$oldTableNo]);
                }
            }
        }

        if ($tableNo !== '') {
            $isOccupied = ($statuses[$tableNo] ?? '') === 'occupied'
                || (is_array($timers[$tableNo] ?? null) && ($timers[$tableNo]['status'] ?? '') === 'running');
            if (!$isOccupied) {
                $statuses[$tableNo] = 'reserved';
                $reservations[$tableNo] = [
                    'table_no' => $tableNo,
                    'reserved_date' => Carbon::today('Asia/Bangkok')->format('Y-m-d'),
                    'reserved_time' => Carbon::now('Asia/Bangkok')->format('H:i'),
                    'customer_name' => $order->customer_name ?: 'ลูกค้าหน้าร้าน',
                    'customer_phone' => $order->customer_phone ?? '',
                    'party_size' => 1,
                    'menu_mode' => 'selected',
                    'menu_items' => $order->items()->get()->map(fn (OrderItem $it) => [
                        'name' => $it->product_name,
                        'qty' => (int) ($it->quantity_sticks ?? 1),
                        'price' => (float) ($it->unit_price ?? 0),
                    ])->values()->all(),
                    'notes' => $order->notes ?? '',
                    'source' => 'draft_assign',
                    'order_no' => $order->order_no,
                    'created_at' => Carbon::now('Asia/Bangkok')->toIso8601String(),
                ];
            }
        }

        Setting::set('pos_table_statuses_json', json_encode($statuses, JSON_UNESCAPED_UNICODE), 'pos');
        Setting::set('pos_table_reservations_json', json_encode($reservations, JSON_UNESCAPED_UNICODE), 'pos');

        return response()->json([
            'success' => true,
            'message' => $tableNo !== '' ? "เลือกโต๊ะ {$tableNo} ให้บิลคิว {$order->queue_number} แล้ว" : "ล้างโต๊ะออกจากบิลคิว {$order->queue_number} แล้ว",
            'order_id' => $order->id,
            'table_number' => $tableNo,
            'pickup_time' => $order->pickup_time,
            'table_statuses' => $statuses,
            'table_reservations' => $reservations,
        ]);
    }

    /**
     * Get live POS Table configuration, timers & daily queue counter.
     */
    /**
     * Resolve persistent per-table QR share tokens (preserved until explicitly reset).
     */
    protected function resolvePosTableTokens(int $tableLimit = 20): array
    {
        $raw = json_decode((string) Setting::get('pos_table_tokens_json', '{}'), true);
        $tokens = is_array($raw) ? $raw : [];
        $changed = false;
        $maxCount = max(20, min(100, $tableLimit));

        for ($i = 1; $i <= $maxCount; $i++) {
            $tNo = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
            if (empty($tokens[$tNo]) || !is_string($tokens[$tNo])) {
                $tokens[$tNo] = Str::lower(Str::random(12));
                $changed = true;
            }
        }

        if ($changed) {
            Setting::set('pos_table_tokens_json', json_encode($tokens, JSON_UNESCAPED_UNICODE), 'pos');
        }

        return $tokens;
    }

    /**
     * Resolve explicit table status map (e.g. reserved / occupied).
     */
    protected function resolvePosTableStatuses(): array
    {
        $raw = json_decode((string) Setting::get('pos_table_statuses_json', '{}'), true);
        return is_array($raw) ? $raw : [];
    }

    /**
     * Resolve persisted table reservation details keyed by table number.
     */
    protected function resolvePosTableReservations(): array
    {
        $raw = json_decode((string) Setting::get('pos_table_reservations_json', '{}'), true);
        return is_array($raw) ? $raw : [];
    }

    /**
     * Lookup loyalty member by phone number (for POS auto-check + auto-fill customer name).
     */
    public function lookupMember(Request $request): JsonResponse
    {
        $qRaw = trim((string) $request->query('q', ''));
        $digits = preg_replace('/[^0-9]/', '', $qRaw);

        $matches = [];
        $exactMember = null;

        if (($digits !== '' || $qRaw !== '') && Schema::hasTable('customer_rewards')) {
            $query = CustomerReward::query();
            if ($digits !== '') {
                $query->where('customer_phone', 'like', '%' . $digits . '%');
            } else {
                $query->where(function ($sub) use ($qRaw) {
                    $sub->where('customer_name', 'like', '%' . $qRaw . '%')
                        ->orWhere('customer_phone', 'like', '%' . $qRaw . '%');
                });
            }

            $rows = $query->orderByDesc('points')->orderByDesc('updated_at')->limit(8)->get();

            foreach ($rows as $row) {
                $rowPhoneDigits = preg_replace('/[^0-9]/', '', (string) $row->customer_phone);
                $memberName = trim((string) ($row->customer_name ?? ''));
                if ($memberName === '' && Schema::hasTable('orders')) {
                    $memberName = trim((string) (Order::where('customer_phone', $row->customer_phone)
                        ->whereNotNull('customer_name')
                        ->latest('id')
                        ->value('customer_name') ?? ''));
                }
                if ($memberName === '') {
                    $memberName = 'สมาชิก (' . $row->customer_phone . ')';
                }

                $item = [
                    'id' => $row->id,
                    'customer_phone' => (string) $row->customer_phone,
                    'customer_name' => $memberName,
                    'points' => (int) ($row->points ?? 0),
                    'total_stamps' => (int) ($row->total_stamps ?? 0),
                ];
                $matches[] = $item;

                if ($digits !== '' && ($rowPhoneDigits === $digits || (string) $row->customer_phone === $qRaw)) {
                    $exactMember = $item;
                } elseif ($qRaw !== '' && (string) $row->customer_phone === $qRaw) {
                    $exactMember = $item;
                }
            }
        }

        return response()->json([
            'success' => true,
            'is_member' => $exactMember !== null,
            'exact_member' => $exactMember,
            'matches' => $matches,
        ]);
    }

    /**
     * Base storefront URL used for per-table share links & QR codes.
     */
    protected function resolvePosTableShareBaseUrl(): string
    {
        $activeStore = TenantDatabaseManager::activeStore();
        return ($activeStore && !$activeStore->is_primary)
            ? route('online.index', ['_sc' => $activeStore->slug])
            : route('online.index');
    }

    public function getTableState(): JsonResponse
    {
        $today = Carbon::today('Asia/Bangkok');
        $dayStart = $today->copy()->startOfDay();
        $dayEnd = $today->copy()->endOfDay();
        $datePrefix = 'MS-POS-' . $today->format('Ymd') . '-';

        $todayPosOrders = Order::where('order_type', 'pos')
            ->where(function ($q) use ($dayStart, $dayEnd, $datePrefix) {
                $q->whereBetween('created_at', [$dayStart, $dayEnd])
                    ->orWhere('order_no', 'like', $datePrefix . '%');
            })
            ->get(['id', 'order_no']);
        $maxSeq = $todayPosOrders->count();
        foreach ($todayPosOrders as $existing) {
            if (preg_match('/^' . preg_quote($datePrefix, '/') . '(\d+)/', (string) $existing->order_no, $m)) {
                $maxSeq = max($maxSeq, (int) $m[1]);
            }
        }
        $nextSeq = $maxSeq + 1;
        $tableLimit = max(1, min(100, (int) Setting::get('pos_table_limit', 20)));

        return response()->json([
            'success' => true,
            'table_limit' => $tableLimit,
            'cards_per_row' => max(2, min(8, (int) Setting::get('pos_table_cards_per_row', 5))),
            'table_timers' => json_decode((string) Setting::get('pos_table_timers_json', '{}'), true) ?: [],
            'table_statuses' => $this->resolvePosTableStatuses(),
            'table_reservations' => $this->resolvePosTableReservations(),
            'table_tokens' => $this->resolvePosTableTokens($tableLimit),
            'table_share_base_url' => $this->resolvePosTableShareBaseUrl(),
            'next_daily_seq' => $nextSeq,
            'next_queue_number' => str_pad($nextSeq, 2, '0', STR_PAD_LEFT),
            'next_order_ref_preview' => $datePrefix . str_pad($nextSeq, 3, '0', STR_PAD_LEFT),
            'today_date_key' => $today->format('Ymd'),
            'drafts_count' => $this->draftOrdersQuery()->count(),
        ]);
    }

    /**
     * Save POS Table limits/columns settings, start/stop/clear a table timer, set table status, reset QR token, or manage reservations.
     */
    public function saveTableState(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'table_limit' => 'nullable|integer|min:1|max:100',
            'cards_per_row' => 'nullable|integer|min:2|max:8',
            'action' => 'nullable|in:stop_timer,start_timer,clear_table,reset_qr_token,set_table_status,create_reservation,cancel_reservation',
            'table_no' => 'nullable|string|max:20',
            'table_status' => 'nullable|in:empty,occupied,reserved',
            'order_no' => 'nullable|string|max:60',
            'daily_seq' => 'nullable|string|max:10',
            'reserved_date' => 'nullable|string|max:20',
            'reserved_time' => 'nullable|string|max:30',
            'customer_name' => 'nullable|string|max:100',
            'customer_phone' => 'nullable|string|max:30',
            'party_size' => 'nullable|integer|min:1|max:50',
            'menu_mode' => 'nullable|in:selected,pending',
            'menu_items' => 'nullable|array',
            'notes' => 'nullable|string|max:255',
        ]);

        if (isset($validated['table_limit'])) {
            Setting::set('pos_table_limit', (string) $validated['table_limit'], 'pos');
        }
        if (isset($validated['cards_per_row'])) {
            Setting::set('pos_table_cards_per_row', (string) $validated['cards_per_row'], 'pos');
        }

        $tableLimit = max(1, min(100, (int) Setting::get('pos_table_limit', 20)));
        $timers = json_decode((string) Setting::get('pos_table_timers_json', '{}'), true) ?: [];
        $statuses = $this->resolvePosTableStatuses();
        $reservations = $this->resolvePosTableReservations();
        $tokens = $this->resolvePosTableTokens($tableLimit);

        $tableNo = trim((string) ($validated['table_no'] ?? ''));
        $action = $validated['action'] ?? null;

        if ($tableNo !== '' && $action) {
            if ($action === 'start_timer') {
                $timers[$tableNo] = [
                    'tableNo' => $tableNo,
                    'status' => 'running',
                    'startedAtMs' => (int) round(microtime(true) * 1000),
                    'stoppedAtMs' => null,
                    'orderNo' => $validated['order_no'] ?? ($timers[$tableNo]['orderNo'] ?? ''),
                    'dailySeq' => $validated['daily_seq'] ?? ($timers[$tableNo]['dailySeq'] ?? ''),
                ];
                unset($statuses[$tableNo], $reservations[$tableNo]);
                Setting::set('pos_table_timers_json', json_encode($timers, JSON_UNESCAPED_UNICODE), 'pos');
                Setting::set('pos_table_statuses_json', json_encode($statuses, JSON_UNESCAPED_UNICODE), 'pos');
                Setting::set('pos_table_reservations_json', json_encode($reservations, JSON_UNESCAPED_UNICODE), 'pos');
            } elseif ($action === 'stop_timer' || $action === 'clear_table') {
                unset($timers[$tableNo], $statuses[$tableNo], $reservations[$tableNo]);
                Setting::set('pos_table_timers_json', json_encode($timers, JSON_UNESCAPED_UNICODE), 'pos');
                Setting::set('pos_table_statuses_json', json_encode($statuses, JSON_UNESCAPED_UNICODE), 'pos');
                Setting::set('pos_table_reservations_json', json_encode($reservations, JSON_UNESCAPED_UNICODE), 'pos');
            } elseif ($action === 'reset_qr_token') {
                $tokens[$tableNo] = Str::lower(Str::random(12));
                Setting::set('pos_table_tokens_json', json_encode($tokens, JSON_UNESCAPED_UNICODE), 'pos');
                AuditLog::record(
                    'pos',
                    'update',
                    "รีเซ็ต QR Code โต๊ะ {$tableNo}",
                    "สร้างลิงก์/QR Code ใหม่สำหรับโต๊ะ {$tableNo}",
                    ['table_no' => $tableNo, 'new_token' => $tokens[$tableNo]]
                );
            } elseif ($action === 'create_reservation') {
                $custName = trim((string) ($validated['customer_name'] ?? ''));
                $resTime = trim((string) ($validated['reserved_time'] ?? ''));
                if ($custName === '' || $resTime === '') {
                    return response()->json([
                        'success' => false,
                        'message' => 'กรุณาระบุชื่อผู้จองและเวลาที่จองโต๊ะ',
                    ], 422);
                }
                $resDate = trim((string) ($validated['reserved_date'] ?? '')) ?: Carbon::today('Asia/Bangkok')->format('Y-m-d');
                $menuMode = ($validated['menu_mode'] ?? 'pending') === 'selected' ? 'selected' : 'pending';
                $menuItems = is_array($validated['menu_items'] ?? null) ? array_values($validated['menu_items']) : [];
                $reservations[$tableNo] = [
                    'table_no' => $tableNo,
                    'reserved_date' => $resDate,
                    'reserved_time' => $resTime,
                    'customer_name' => $custName,
                    'customer_phone' => trim((string) ($validated['customer_phone'] ?? '')),
                    'party_size' => (int) ($validated['party_size'] ?? 2),
                    'menu_mode' => ($menuMode === 'selected' && count($menuItems) > 0) ? 'selected' : 'pending',
                    'menu_items' => $menuItems,
                    'notes' => trim((string) ($validated['notes'] ?? '')),
                    'created_at' => Carbon::now('Asia/Bangkok')->toIso8601String(),
                ];
                unset($timers[$tableNo]);
                $statuses[$tableNo] = 'reserved';
                Setting::set('pos_table_timers_json', json_encode($timers, JSON_UNESCAPED_UNICODE), 'pos');
                Setting::set('pos_table_statuses_json', json_encode($statuses, JSON_UNESCAPED_UNICODE), 'pos');
                Setting::set('pos_table_reservations_json', json_encode($reservations, JSON_UNESCAPED_UNICODE), 'pos');
                AuditLog::record(
                    'pos',
                    'create',
                    "จองโต๊ะ {$tableNo} เวลา {$resTime} น. ({$custName})",
                    "รายละเอียดจองโต๊ะ {$tableNo}",
                    $reservations[$tableNo]
                );
            } elseif ($action === 'cancel_reservation') {
                unset($reservations[$tableNo]);
                if (($statuses[$tableNo] ?? '') === 'reserved') {
                    unset($statuses[$tableNo]);
                }
                Setting::set('pos_table_statuses_json', json_encode($statuses, JSON_UNESCAPED_UNICODE), 'pos');
                Setting::set('pos_table_reservations_json', json_encode($reservations, JSON_UNESCAPED_UNICODE), 'pos');
            } elseif ($action === 'set_table_status') {
                $newStatus = $validated['table_status'] ?? 'empty';
                if ($newStatus === 'empty') {
                    unset($statuses[$tableNo], $timers[$tableNo], $reservations[$tableNo]);
                    Setting::set('pos_table_timers_json', json_encode($timers, JSON_UNESCAPED_UNICODE), 'pos');
                    Setting::set('pos_table_reservations_json', json_encode($reservations, JSON_UNESCAPED_UNICODE), 'pos');
                } elseif ($newStatus === 'reserved') {
                    unset($timers[$tableNo]);
                    $statuses[$tableNo] = 'reserved';
                    Setting::set('pos_table_timers_json', json_encode($timers, JSON_UNESCAPED_UNICODE), 'pos');
                } elseif ($newStatus === 'occupied') {
                    $statuses[$tableNo] = 'occupied';
                    unset($reservations[$tableNo]);
                    Setting::set('pos_table_reservations_json', json_encode($reservations, JSON_UNESCAPED_UNICODE), 'pos');
                    if (empty($timers[$tableNo]) || ($timers[$tableNo]['status'] ?? '') !== 'running') {
                        $timers[$tableNo] = [
                            'tableNo' => $tableNo,
                            'status' => 'running',
                            'startedAtMs' => (int) round(microtime(true) * 1000),
                            'stoppedAtMs' => null,
                            'orderNo' => '',
                            'dailySeq' => '',
                        ];
                        Setting::set('pos_table_timers_json', json_encode($timers, JSON_UNESCAPED_UNICODE), 'pos');
                    }
                }
                Setting::set('pos_table_statuses_json', json_encode($statuses, JSON_UNESCAPED_UNICODE), 'pos');
            }
        }

        return response()->json([
            'success' => true,
            'table_limit' => $tableLimit,
            'cards_per_row' => max(2, min(8, (int) Setting::get('pos_table_cards_per_row', 5))),
            'table_timers' => $timers,
            'table_statuses' => $statuses,
            'table_reservations' => $reservations,
            'table_tokens' => $tokens,
            'table_share_base_url' => $this->resolvePosTableShareBaseUrl(),
        ]);
    }

    /**
     * Kitchen Display System (KDS / จอครัว).
     */
    public function kitchen(): View
    {
        $today = Carbon::today('Asia/Bangkok');
        $storeCtx = StorefrontHelper::resolveContext();
        $activeOrders = Order::with('items')
            ->whereIn('status', ['pending', 'confirmed', 'cooking', 'ready'])
            ->where(function ($q) {
                $q->whereNull('pickup_time')
                    ->orWhere('pickup_time', 'not like', '%รออนุมัติ%');
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        // Daily-only completed history for today (automatically resets to 0 on next day)
        $completedOrders = $this->getKitchenHistoryOrdersForDate($today, $today);
        $completedCount = $completedOrders->count();
        $unreadChatCount = ChatMessage::where('sender', 'customer')->where('is_read', false)->count();
        $activeProducts = Product::where('is_available', true)
            ->orderBy('sort_order')
            ->get(['id', 'name', 'price_per_stick', 'image_url', 'supports_grill', 'supports_soup']);

        $hasExtCol = Schema::hasColumn('orders', 'external_platform');
        $externalDeliveryCounts = [
            'grabfood' => $hasExtCol ? $activeOrders->where('external_platform', 'grabfood')->count() : 0,
            'shopeefood' => $hasExtCol ? $activeOrders->where('external_platform', 'shopeefood')->count() : 0,
            'lineman' => $hasExtCol ? $activeOrders->where('external_platform', 'lineman')->count() : 0,
        ];
        $omnichannelBundle = OmnichannelController::buildUnifiedThreads();
        $channelUnreadCounts = $omnichannelBundle['unread'];
        $integrationStatus = OmnichannelController::getIntegrationStatusSummary();

        return view('pos.kitchen', compact(
            'activeOrders',
            'completedOrders',
            'completedCount',
            'unreadChatCount',
            'activeProducts',
            'externalDeliveryCounts',
            'channelUnreadCounts',
            'integrationStatus',
            'storeCtx'
        ));
    }

    /**
     * Fetch daily transaction history / advance scheduled orders for a specific date (Asia/Bangkok).
     */
    public function kitchenHistory(Request $request): JsonResponse
    {
        $todayBangkok = Carbon::today('Asia/Bangkok');
        $rawDate = trim((string) $request->query('date', ''));

        try {
            $targetDate = $rawDate !== ''
                ? Carbon::createFromFormat('Y-m-d', $rawDate, 'Asia/Bangkok')->startOfDay()
                : $todayBangkok->copy();
        } catch (\Throwable $e) {
            $targetDate = $todayBangkok->copy();
        }

        $targetKey = $targetDate->format('Y-m-d');
        $todayKey = $todayBangkok->format('Y-m-d');
        $orders = $this->getKitchenHistoryOrdersForDate($targetDate, $todayBangkok);
        $storeCtx = StorefrontHelper::resolveContext();

        $thaiMonths = [
            1 => 'ม.ค.', 2 => 'ก.พ.', 3 => 'มี.ค.', 4 => 'เม.ย.',
            5 => 'พ.ค.', 6 => 'มิ.ย.', 7 => 'ก.ค.', 8 => 'ส.ค.',
            9 => 'ก.ย.', 10 => 'ต.ค.', 11 => 'พ.ย.', 12 => 'ธ.ค.',
        ];
        $dateDisplay = $targetDate->day . ' ' . ($thaiMonths[$targetDate->month] ?? '') . ' ' . ($targetDate->year + 543);

        $yesterdayKey = $todayBangkok->copy()->subDay()->format('Y-m-d');
        $tomorrowKey = $todayBangkok->copy()->addDay()->format('Y-m-d');
        $relativeLabel = match (true) {
            $targetKey === $todayKey => 'วันนี้',
            $targetKey === $yesterdayKey => 'เมื่อวาน',
            $targetKey === $tomorrowKey => 'พรุ่งนี้ (สั่งล่วงหน้า)',
            $targetKey > $todayKey => 'สั่งล่วงหน้า',
            default => 'ย้อนหลัง',
        };

        $html = view('pos.partials.kitchen-history-cards', [
            'orders' => $orders,
            'storeCtx' => $storeCtx,
            'targetDate' => $targetKey,
            'todayDate' => $todayKey,
            'isFutureDate' => $targetKey > $todayKey,
        ])->render();

        return response()->json([
            'success' => true,
            'date' => $targetKey,
            'prev_date' => $targetDate->copy()->subDay()->format('Y-m-d'),
            'next_date' => $targetDate->copy()->addDay()->format('Y-m-d'),
            'date_display' => $dateDisplay,
            'relative_label' => $relativeLabel,
            'is_today' => $targetKey === $todayKey,
            'is_future' => $targetKey > $todayKey,
            'count' => $orders->count(),
            'orders_map' => $orders->keyBy('id'),
            'html' => $html,
        ]);
    }

    /**
     * Query daily completed transactions (today/past) or scheduled pre-orders (future dates).
     */
    protected function getKitchenHistoryOrdersForDate(Carbon $targetDate, Carbon $todayBangkok): Collection
    {
        $targetKey = $targetDate->format('Y-m-d');
        $todayKey = $todayBangkok->format('Y-m-d');
        $isFuture = $targetKey > $todayKey;

        $candidates = Order::with('items')
            ->when(
                $isFuture,
                fn ($q) => $q->whereIn('status', ['pending', 'confirmed', 'cooking', 'ready', 'completed']),
                fn ($q) => $q->where('status', 'completed')
            )
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->limit(250)
            ->get();

        return $candidates->filter(function (Order $order) use ($targetKey, $isFuture) {
            $scheduledKey = $this->resolveOrderScheduledDateKey($order);
            if ($isFuture) {
                return $scheduledKey === $targetKey;
            }
            if ($scheduledKey !== null) {
                return $scheduledKey === $targetKey;
            }
            $refTs = $order->updated_at ?? $order->created_at;
            return $refTs && $refTs->timezone('Asia/Bangkok')->format('Y-m-d') === $targetKey;
        })->values();
    }

    /**
     * Extract explicit scheduled date (ISO YYYY-MM-DD, Thai dd/mm/YYYY, or relative พรุ่งนี้) from pickup_time/notes.
     */
    protected function resolveOrderScheduledDateKey(Order $order): ?string
    {
        $haystack = trim(($order->pickup_time ?? '') . ' ' . ($order->notes ?? ''));
        if ($haystack === '') {
            return null;
        }
        if (preg_match('/(\d{4})-(\d{2})-(\d{2})/', $haystack, $m)) {
            return "{$m[1]}-{$m[2]}-{$m[3]}";
        }
        if (preg_match('/(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})/', $haystack, $m)) {
            $yr = (int) $m[3];
            if ($yr >= 2500) {
                $yr -= 543;
            }
            return sprintf('%04d-%02d-%02d', $yr, (int) $m[2], (int) $m[1]);
        }
        if (str_contains($haystack, 'พรุ่งนี้') && $order->created_at) {
            return $order->created_at->timezone('Asia/Bangkok')->copy()->addDay()->format('Y-m-d');
        }
        return null;
    }

    /**
     * Return live storefront & online orders for POS real-time sync.
     */
    public function liveOrders(Request $request): JsonResponse
    {
        $latestOrderTs = (string) (Order::max('updated_at') ?? '');
        $orderCount = (int) Order::count();
        $unreadChatCount = (int) ChatMessage::where('sender', 'customer')->where('is_read', false)->count();
        $version = md5($latestOrderTs . '|' . $orderCount . '|' . $unreadChatCount);

        if ($request->filled('version') && $request->query('version') === $version) {
            return response()->json([
                'unchanged' => true,
                'version' => $version,
                'server_time' => Carbon::now('Asia/Bangkok')->format('H:i:s'),
            ]);
        }

        return response()->json([
            'unchanged' => false,
            'version' => $version,
            'orders' => $this->buildLivePosOrders(),
            'server_time' => Carbon::now('Asia/Bangkok')->format('H:i:s'),
        ]);
    }

    /**
     * Build active and today's orders payload for the POS storefront queue panel.
     */
    private function buildLivePosOrders(): array
    {
        $today = Carbon::today('Asia/Bangkok');

        $orders = Order::with('items')
            ->where(function ($query) use ($today) {
                $query->whereIn('status', ['pending', 'confirmed', 'cooking', 'ready'])
                    ->orWhereDate('created_at', $today);
            })
            ->orderByRaw("CASE WHEN status IN ('pending','confirmed','cooking','ready') THEN 0 ELSE 1 END")
            ->orderByDesc('created_at')
            ->limit(40)
            ->get();

        $unreadByOrder = collect();
        if ($orders->isNotEmpty()) {
            $unreadByOrder = ChatMessage::whereIn('order_no', $orders->pluck('order_no'))
                ->where('sender', 'customer')
                ->where('is_read', false)
                ->selectRaw('order_no, COUNT(*) as cnt')
                ->groupBy('order_no')
                ->pluck('cnt', 'order_no');
        }

        return $orders->map(function (Order $order) use ($unreadByOrder) {
            $itemsSummary = $order->items->map(function (OrderItem $item) {
                $qty = (int) ($item->quantity_sticks ?? 0);
                return trim($item->product_name . ' x' . $qty);
            })->implode(', ');

            return [
                'id' => $order->id,
                'order_no' => $order->order_no,
                'queue_number' => $order->queue_number ?? '-',
                'order_type' => $order->order_type ?? 'pos',
                'customer_name' => $order->customer_name ?: ($order->order_type === 'online' ? 'ลูกค้าออนไลน์' : 'ลูกค้าหน้าร้าน'),
                'customer_phone' => $order->customer_phone ?? '',
                'pickup_time' => $order->pickup_time ?? '',
                'status' => $order->status,
                'total_amount' => (float) $order->total_amount,
                'items_count' => $order->items->count(),
                'items_summary' => $itemsSummary ?: '-',
                'unread_chat' => (int) ($unreadByOrder[$order->order_no] ?? 0),
                'created_at_hm' => $order->created_at ? $order->created_at->timezone('Asia/Bangkok')->format('H:i') : '',
            ];
        })->values()->all();
    }

    /**
     * Admin Kitchen Chat (Mobile Frame Layout with IP & Order Tracking).
     */
    public function kitchenChat(Request $request): View
    {
        $orderNo = $request->query('order_no');
        $activeOrder = null;

        if ($orderNo) {
            $activeOrder = Order::with('items')->where('order_no', $orderNo)->first();
        }

        // Get recent orders list for LINE / Messenger chat inbox
        $recentOrders = Order::with('items')
            ->latest('id')
            ->take(35)
            ->get();

        $recentOrders->each(function ($ord) {
            $lastMsg = ChatMessage::where(function ($q) use ($ord) {
                $q->where('order_no', $ord->order_no);
                if ($ord->customer_phone) {
                    $q->orWhere('customer_phone', $ord->customer_phone);
                }
            })->latest('id')->first();

            $ord->last_message = $lastMsg ? $lastMsg->message : null;
            $ord->last_message_time = $lastMsg ? $lastMsg->created_at : $ord->created_at;
            $ord->last_message_sender = $lastMsg ? $lastMsg->sender : null;

            $ord->unread_count = ChatMessage::where('order_no', $ord->order_no)
                ->where('sender', 'customer')
                ->where('is_read', false)
                ->count();

            // Online criteria: active order in kitchen OR message within last 12 hours
            $isActiveInKitchen = in_array($ord->status, ['pending', 'confirmed', 'cooking', 'ready']);
            $isRecent = $lastMsg && $lastMsg->created_at && $lastMsg->created_at->gt(now()->subHours(12));
            $ord->is_online = $isActiveInKitchen || $isRecent;
        });

        // Split into Online and Offline collections
        $onlineOrders = $recentOrders->filter(fn($o) => $o->is_online)->values();
        $offlineOrders = $recentOrders->filter(fn($o) => !$o->is_online)->values();

        // Get messages for current active order/customer (if viewing chat room)
        $messages = collect();
        $targetIp = '127.0.0.1';

        if ($activeOrder) {
            $messages = ChatMessage::where(function ($q) use ($activeOrder) {
                $q->where('order_no', $activeOrder->order_no);
                if ($activeOrder->customer_phone) {
                    $q->orWhere('customer_phone', $activeOrder->customer_phone);
                }
            })->orderBy('created_at', 'asc')->get();

            // Mark customer messages as read
            ChatMessage::where('order_no', $activeOrder->order_no)
                ->where('sender', 'customer')
                ->where('is_read', false)
                ->update(['is_read' => true]);

            // Resolve IP
            $targetIp = $activeOrder->ip_address;
            if (empty($targetIp)) {
                $lastMsgWithIp = $messages->whereNotNull('ip_address')->last();
                $targetIp = $lastMsgWithIp ? $lastMsgWithIp->ip_address : null;
            }
        }

        if (empty($targetIp)) {
            $targetIp = $this->getClientIp($request);
        }

        // Unread count across all orders
        $totalUnread = ChatMessage::where('sender', 'customer')->where('is_read', false)->count();
        $aiAutoReplyEnabled = filter_var(Setting::get('chat_ai_auto_reply_enabled', '1'), FILTER_VALIDATE_BOOLEAN);
        $hasGeminiKey = !empty(env('GEMINI_API_KEY')) || !empty(config('services.gemini.key')) || !empty(Setting::get('gemini_api_key'));

        $threadKeyParam = $request->query('thread_key');
        $omnichannelBundle = OmnichannelController::buildUnifiedThreads();
        $unifiedThreads = $omnichannelBundle['threads'];
        $channelCounts = $omnichannelBundle['counts'];
        $channelUnread = $omnichannelBundle['unread'];
        $activeSocialThread = null;
        if (Schema::hasTable('social_conversations')) {
            if ($threadKeyParam) {
                $activeSocialThread = SocialConversation::with('linkedOrder.items')->where('thread_key', $threadKeyParam)->first();
                if ($activeSocialThread && !$activeOrder) {
                    $messages = ChatMessage::where('channel_thread_id', $activeSocialThread->thread_key)->orderBy('created_at', 'asc')->get();
                    ChatMessage::where('channel_thread_id', $activeSocialThread->thread_key)->where('sender', 'customer')->where('is_read', false)->update(['is_read' => true]);
                    $activeSocialThread->update(['unread_count' => 0]);
                }
            } elseif ($activeOrder) {
                $activeSocialThread = SocialConversation::with('linkedOrder.items')
                    ->where('linked_order_no', $activeOrder->order_no)
                    ->first();
            }
        }

        $linkedOrder = $activeOrder ?: $activeSocialThread?->linkedOrder;
        if (!$linkedOrder && !empty($activeSocialThread?->linked_order_no)) {
            $linkedOrder = Order::with('items')->where('order_no', $activeSocialThread->linked_order_no)->first();
        }

        $activePageId = trim((string) ($activeSocialThread?->metadata['page_id'] ?? ''));
        $activePageName = trim((string) ($activeSocialThread?->metadata['page_name'] ?? ''));
        $activePageAvatar = trim((string) ($activeSocialThread?->metadata['page_avatar'] ?? ''));
        if ($activePageId !== '' && ($activePageName === '' || $activePageAvatar === '')) {
            $metaPagesRaw = json_decode((string) Setting::get('omnichannel_meta_pages_cache', '[]'), true) ?: [];
            foreach ($metaPagesRaw as $mp) {
                if ((string) ($mp['id'] ?? '') === $activePageId) {
                    if ($activePageName === '') {
                        $activePageName = trim((string) ($mp['name'] ?? ''));
                    }
                    if ($activePageAvatar === '') {
                        $activePageAvatar = trim((string) ($mp['avatar'] ?? ''));
                    }
                    break;
                }
            }
        }
        $activeCustomerAvatar = trim((string) ($activeSocialThread?->metadata['customer_avatar'] ?? ''));

        return view('pos.kitchen_chat', compact(
            'activeOrder',
            'linkedOrder',
            'activeSocialThread',
            'activePageName',
            'activePageAvatar',
            'activeCustomerAvatar',
            'threadKeyParam',
            'recentOrders',
            'onlineOrders',
            'offlineOrders',
            'unifiedThreads',
            'channelCounts',
            'channelUnread',
            'messages',
            'targetIp',
            'totalUnread',
            'orderNo',
            'aiAutoReplyEnabled',
            'hasGeminiKey'
        ));
    }

    /**
     * Toggle AI Auto-Reply for customer chat ON / OFF.
     */
    public function toggleChatAiAutoReply(Request $request): JsonResponse
    {
        $current = filter_var(Setting::get('chat_ai_auto_reply_enabled', '1'), FILTER_VALIDATE_BOOLEAN);
        $enabled = $request->has('enabled') ? $request->boolean('enabled') : !$current;

        Setting::set('chat_ai_auto_reply_enabled', $enabled ? '1' : '0', 'chat');

        AuditLog::record(
            'chat',
            'update',
            $enabled ? 'เปิดโหมดตอบแชท AI อัตโนมัติ' : 'ปิดโหมดตอบแชท AI อัตโนมัติ (แอดมินตอบเอง)',
            'chat_ai_auto_reply_enabled',
            'setting',
            null,
            ['enabled' => $enabled]
        );

        return response()->json([
            'success' => true,
            'enabled' => $enabled,
            'message' => $enabled
                ? 'เปิดใช้งานตอบแชท AI อัตโนมัติแล้ว'
                : 'ปิดตอบแชท AI อัตโนมัติแล้ว (แอดมินตอบแชทเอง)',
        ]);
    }

    /**
     * Save Gemini API Key from Kitchen Chat panel into persistent Settings.
     */
    public function saveChatGeminiKey(Request $request): JsonResponse
    {
        $key = trim((string) $request->input('gemini_api_key', ''));
        if ($key === '') {
            return response()->json([
                'success' => false,
                'message' => 'กรุณาระบุ Gemini API Key',
            ], 422);
        }

        Setting::set('gemini_api_key', $key, 'ai');

        AuditLog::record(
            'chat',
            'update',
            'บันทึก Gemini API Key สำหรับระบบตอบแชท AI',
            'gemini_api_key',
            'setting'
        );

        return response()->json([
            'success' => true,
            'has_key' => true,
            'message' => 'บันทึก Gemini API Key เรียบร้อยแล้ว! ระบบแชท Gemini AI พร้อมใช้งานทันที',
        ]);
    }

    /**
     * Send message from admin / kitchen.
     */
    public function sendAdminChatMessage(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'message' => 'nullable|string|max:1000',
            'image_url' => 'nullable|string|max:500',
            'order_no' => 'nullable|string|max:100',
            'customer_name' => 'nullable|string|max:100',
            'customer_phone' => 'nullable|string|max:50',
            'ip_address' => 'nullable|string|max:50',
        ]);

        if (empty($validated['message']) && empty($validated['image_url'])) {
            return response()->json(['success' => false, 'message' => 'กรุณากรอกข้อความหรือแนบรูปภาพ'], 422);
        }

        $order = null;
        if (!empty($validated['order_no'])) {
            $order = Order::where('order_no', $validated['order_no'])->first();
        }

        $ipAddress = $validated['ip_address'] ?? ($order ? $order->ip_address : $this->getClientIp($request));

        $chatMsg = ChatMessage::create([
            'session_id' => session()->getId(),
            'order_id' => $order ? $order->id : null,
            'order_no' => $validated['order_no'] ?? ($order ? $order->order_no : null),
            'customer_name' => $validated['customer_name'] ?? ($order ? $order->customer_name : 'ลูกค้า'),
            'customer_phone' => $validated['customer_phone'] ?? ($order ? $order->customer_phone : null),
            'ip_address' => $ipAddress,
            'sender' => 'shop',
            'message' => $validated['message'] ?? null,
            'image_url' => $validated['image_url'] ?? null,
            'is_read' => false,
        ]);

        return response()->json([
            'success' => true,
            'message' => $chatMsg,
        ]);
    }

    /**
     * Fetch messages for Admin Kitchen chat via polling.
     */
    public function getAdminChatMessages(Request $request): JsonResponse
    {
        $orderNo = $request->query('order_no');
        $phone = $request->query('phone');

        $query = ChatMessage::query();
        if ($orderNo) {
            $query->where(function ($q) use ($orderNo, $phone) {
                $q->where('order_no', $orderNo);
                if ($phone) {
                    $q->orWhere('customer_phone', $phone);
                }
            });
        } elseif ($phone) {
            $query->where('customer_phone', $phone);
        }

        $messages = $query->orderBy('created_at', 'asc')->get();

        // Mark as read
        if ($orderNo) {
            ChatMessage::where('order_no', $orderNo)
                ->where('sender', 'customer')
                ->where('is_read', false)
                ->update(['is_read' => true]);
        }

        $totalUnread = ChatMessage::where('sender', 'customer')->where('is_read', false)->count();

        return response()->json([
            'success' => true,
            'messages' => $messages,
            'total_unread' => $totalUnread,
        ]);
    }

    /**
     * Resolve true client device IP address behind Cloudflare / reverse proxy.
     */
    public function getClientIp(Request $request): string
    {
        $ip = $request->header('cf-connecting-ip')
            ?: $request->header('x-real-ip')
            ?: $request->header('x-forwarded-for')
            ?: $request->ip();

        if (str_contains($ip, ',')) {
            $ip = trim(explode(',', $ip)[0]);
        }

        return $ip ?: '127.0.0.1';
    }

    /**
     * Update order status (pending -> cooking -> ready -> completed).
     */
    public function updateStatus(Request $request, Order $order): JsonResponse
    {
        $validated = $request->validate([
            'status' => 'required|in:pending,confirmed,cooking,ready,completed,cancelled',
            'mark_paid' => 'nullable|boolean',
        ]);

        $oldStatus = $order->status;
        $order->status = $validated['status'];
        if (!empty($validated['mark_paid']) && $order->payment_status !== 'paid') {
            $order->payment_status = 'paid';
            $order->paid_at = Carbon::now();
        }
        if ($validated['status'] === 'completed') {
            $order->completed_at = Carbon::now();
        }
        $order->save();

        $statusLabels = [
            'pending' => 'รอคิว',
            'confirmed' => 'รับออเดอร์',
            'cooking' => 'กำลังปรุง',
            'ready' => 'พร้อมเสิร์ฟ',
            'completed' => 'เสร็จสิ้น',
            'cancelled' => 'ยกเลิกออเดอร์',
        ];
        $statusLabel = $statusLabels[$validated['status']] ?? $validated['status'];

        AuditLog::record(
            'kitchen',
            'status',
            "อัปเดตสถานะครัว: {$statusLabel}",
            "คิว {$order->queue_number} ({$order->order_no})",
            [
                'order_id' => $order->id,
                'old_status' => $oldStatus,
                'new_status' => $order->status,
            ]
        );

        return response()->json([
            'success' => true,
            'status' => $order->status,
            'completed_at' => $order->completed_at ? $order->completed_at->toTimeString() : null,
        ]);
    }

    /**
     * Advance or revert a Delivery order across Kitchen 3-step workflow.
     */
    public function updateDeliveryKitchenStep(Request $request, Order $order): JsonResponse
    {
        $validated = $request->validate([
            'action' => 'required|in:accept,start_cooking,mark_ready,back_to_step1',
        ]);

        $oldStatus = $order->status;
        $action = $validated['action'];

        if ($action === 'accept') {
            $order->kitchen_step = 2;
            $order->cooking_started_at = null;
            if (in_array($order->status, ['pending', 'ready'], true)) {
                $order->status = 'confirmed';
            }
        } elseif ($action === 'start_cooking') {
            $order->kitchen_step = 2;
            $order->cooking_started_at = $order->cooking_started_at ?: Carbon::now();
            $order->status = 'cooking';
        } elseif ($action === 'mark_ready') {
            $order->kitchen_step = 3;
            $order->status = 'ready';
        } elseif ($action === 'back_to_step1') {
            $order->kitchen_step = 1;
            $order->cooking_started_at = null;
            if (in_array($order->status, ['confirmed', 'cooking', 'ready'], true)) {
                $order->status = 'confirmed';
            }
        }

        $order->save();

        AuditLog::record(
            'kitchen',
            'status',
            "อัปเดตขั้นตอน Delivery ({$action})",
            "คิว {$order->queue_number} ({$order->order_no})",
            [
                'order_id' => $order->id,
                'action' => $action,
                'old_status' => $oldStatus,
                'new_status' => $order->status,
                'kitchen_step' => $order->kitchen_step,
            ]
        );

        return response()->json([
            'success' => true,
            'kitchen_step' => $order->kitchen_step,
            'status' => $order->status,
            'cooking_started_at' => $order->cooking_started_at?->toIso8601String(),
        ]);
    }

    /**
     * Update order items and totals from Kitchen Step 1 Edit modal.
     */
    public function updateOrderItems(Request $request, Order $order): JsonResponse
    {
        $validated = $request->validate([
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'nullable|integer|exists:products,id',
            'items.*.product_name' => 'required|string|max:255',
            'items.*.quantity_sticks' => 'required|integer|min:1|max:999',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.cooking_type' => 'required|in:grill,soup',
            'items.*.grill_style' => 'nullable|string|max:50',
            'items.*.soup_style' => 'nullable|string|max:50',
            'items.*.spiciness_level' => 'required|in:none,mild,medium,hot',
            'items.*.special_instructions' => 'nullable|string|max:500',
            'pickup_time' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:1000',
        ]);

        DB::transaction(function () use ($order, $validated) {
            $oldQtyByProduct = $order->items()
                ->whereNotNull('product_id')
                ->selectRaw('product_id, SUM(quantity_sticks) as qty')
                ->groupBy('product_id')
                ->pluck('qty', 'product_id')
                ->all();

            $newQtyByProduct = [];
            $subtotal = 0;

            $order->items()->delete();
            foreach ($validated['items'] as $row) {
                $qty = (int) $row['quantity_sticks'];
                $unitPrice = (float) $row['unit_price'];
                $lineSubtotal = round($qty * $unitPrice, 2);
                $subtotal += $lineSubtotal;

                if (!empty($row['product_id'])) {
                    $pid = (int) $row['product_id'];
                    $newQtyByProduct[$pid] = ($newQtyByProduct[$pid] ?? 0) + $qty;
                }

                $order->items()->create([
                    'product_id' => $row['product_id'] ?? null,
                    'product_name' => trim($row['product_name']),
                    'quantity_sticks' => $qty,
                    'unit_price' => $unitPrice,
                    'subtotal' => $lineSubtotal,
                    'cooking_type' => $row['cooking_type'],
                    'grill_style' => $row['cooking_type'] === 'grill' ? ($row['grill_style'] ?? 'brush') : null,
                    'soup_style' => $row['cooking_type'] === 'soup' ? ($row['soup_style'] ?? 'mala_rich') : null,
                    'spiciness_level' => $row['spiciness_level'],
                    'special_instructions' => $row['special_instructions'] ?? null,
                ]);
            }

            // Reconcile product stock_sticks delta
            $allProductIds = array_unique(array_merge(array_keys($oldQtyByProduct), array_keys($newQtyByProduct)));
            foreach ($allProductIds as $pid) {
                $delta = ($newQtyByProduct[$pid] ?? 0) - ($oldQtyByProduct[$pid] ?? 0);
                if ($delta !== 0) {
                    $product = Product::find($pid);
                    if ($product) {
                        $product->stock_sticks = max(0, (int) $product->stock_sticks - $delta);
                        $product->save();
                    }
                }
            }

            if (array_key_exists('pickup_time', $validated) && $validated['pickup_time'] !== null) {
                $order->pickup_time = trim($validated['pickup_time']);
            }
            if (array_key_exists('notes', $validated)) {
                $order->notes = $validated['notes'] !== null ? trim($validated['notes']) : null;
            }
            $order->subtotal = round($subtotal, 2);
            $order->total_amount = round(max(0, $subtotal + (float) $order->soup_extra - (float) $order->discount), 2);
            $order->save();
        });

        $order->load('items');

        AuditLog::record(
            'kitchen',
            'update',
            'แก้ไขออเดอร์ Delivery ในครัว',
            "คิว {$order->queue_number} ({$order->order_no}) ยอดใหม่ ฿" . number_format((float) $order->total_amount, 2),
            ['order_id' => $order->id, 'total_amount' => (float) $order->total_amount]
        );

        return response()->json([
            'success' => true,
            'order' => $order,
        ]);
    }

    /**
     * Cancel/delete an order from Kitchen Step 1 using admin PIN (1122).
     */
    public function cancelOrderWithPin(Request $request, Order $order): JsonResponse
    {
        $validated = $request->validate([
            'pin' => 'required|string|max:20',
        ]);

        if (trim($validated['pin']) !== '1122') {
            return response()->json([
                'success' => false,
                'message' => 'รหัส PIN ไม่ถูกต้อง (กรุณากรอก 1122)',
            ], 422);
        }

        if ($order->status !== 'cancelled') {
            DB::transaction(function () use ($order) {
                $invDate = $order->created_at
                    ? $order->created_at->copy()->timezone('Asia/Bangkok')->toDateString()
                    : Carbon::today('Asia/Bangkok')->toDateString();

                foreach ($order->items as $item) {
                    if ($item->product_id) {
                        $qty = (int) $item->quantity_sticks;
                        Product::where('id', $item->product_id)->increment('stock_sticks', $qty);

                        $inv = InventoryDaily::whereDate('record_date', $invDate)
                            ->where('product_id', $item->product_id)
                            ->first();
                        if ($inv) {
                            $inv->sold_sticks = max(0, (int) $inv->sold_sticks - $qty);
                            $inv->expected_closing_sticks = max(0, ($inv->opening_sticks + $inv->added_sticks) - $inv->sold_sticks - $inv->waste_sticks);
                            $inv->save();
                        }
                    }
                }
                $order->status = 'cancelled';
                $order->save();
            });

            AuditLog::record(
                'kitchen',
                'delete',
                'ยกเลิก/ลบออเดอร์ด้วยรหัส PIN',
                "คิว {$order->queue_number} ({$order->order_no})",
                ['order_id' => $order->id]
            );
        }

        return response()->json([
            'success' => true,
            'message' => 'ยกเลิกออเดอร์เรียบร้อยแล้ว',
        ]);
    }

    /**
     * Complete a Delivery order with cash/transfer split payment summary and note.
     */
    public function completeDeliveryOrder(Request $request, Order $order): JsonResponse
    {
        $validated = $request->validate([
            'cash_amount' => 'required|numeric|min:0',
            'transfer_amount' => 'required|numeric|min:0',
            'delivery_note' => 'nullable|string|max:1000',
        ]);

        $cashAmount = round((float) $validated['cash_amount'], 2);
        $transferAmount = round((float) $validated['transfer_amount'], 2);

        $order->paid_cash_amount = $cashAmount;
        $order->paid_transfer_amount = $transferAmount;
        $order->delivery_note = isset($validated['delivery_note']) && trim((string) $validated['delivery_note']) !== ''
            ? trim((string) $validated['delivery_note'])
            : null;
        if ($transferAmount > 0 && $cashAmount <= 0) {
            $order->payment_method = 'promptpay';
        } elseif ($cashAmount > 0 && $transferAmount <= 0) {
            $order->payment_method = 'cash';
        }
        $order->payment_status = 'paid';
        $order->paid_at = $order->paid_at ?: Carbon::now();
        $order->status = 'completed';
        $order->completed_at = Carbon::now();
        $order->save();

        AuditLog::record(
            'kitchen',
            'status',
            'ปิดออเดอร์ Delivery สำเร็จ',
            "คิว {$order->queue_number} (สด ฿" . number_format($cashAmount, 2) . " / โอน ฿" . number_format($transferAmount, 2) . ")",
            [
                'order_id' => $order->id,
                'cash_amount' => $cashAmount,
                'transfer_amount' => $transferAmount,
                'delivery_note' => $order->delivery_note,
            ]
        );

        return response()->json([
            'success' => true,
            'status' => $order->status,
            'paid_cash_amount' => $cashAmount,
            'paid_transfer_amount' => $transferAmount,
        ]);
    }

    public static function getStorePromptPaySettings(): array
    {
        $defaultPayload = '0002010102110216478772000407574704155303920004076001531343007640052044640122194421100130810016A00000067701011201150107536000315010214KB0000020757060320KPS004KB00000207570631690016A00000067701011301030040214KB0000020757060420KPS004KB00000207570651430014A000000004101001064169710211123456789015204731153037645802TH5913CHAWKLONG.PRO6004CITY622505094548452260708421944216304D288';

        $payload = Setting::get('store_promptpay_qr_payload', $defaultPayload) ?: $defaultPayload;
        $storeName = Setting::get('store_name', 'ร้านหม่าล่าสตรีท (Mala Street)') ?: 'ร้านหม่าล่าสตรีท (Mala Street)';
        $storePhone = Setting::get('store_phone', '089-123-4567') ?: '089-123-4567';
        $receiptNote = Setting::get('store_receipt_note', 'สแกนได้ทุกแอปธนาคารไทย ยอดเงินจะขึ้นตรงอัตโนมัติ') ?: 'สแกนได้ทุกแอปธนาคารไทย ยอดเงินจะขึ้นตรงอัตโนมัติ';
        $accountName = Setting::get('store_promptpay_account_name', 'มูนีบ สและแม') ?: 'มูนีบ สและแม';
        $accountNo = Setting::get('store_promptpay_account_no', '098-1-53225-2 (กสิกรไทย)') ?: '098-1-53225-2 (กสิกรไทย)';
        $activeImage = Setting::get('store_promptpay_active_image', '');
        $activeQrId = Setting::get('store_promptpay_active_qr_id', 'qr_default');

        $history = json_decode(Setting::get('store_promptpay_qr_history', '[]'), true);
        if (!is_array($history) || empty($history)) {
            $history = [
                [
                    'id' => 'qr_default',
                    'label' => 'QR หลักของร้าน',
                    'store_name' => $storeName,
                    'account_name' => $accountName,
                    'account_no' => $accountNo,
                    'payload' => $payload,
                    'image_data' => $activeImage,
                    'created_at' => Carbon::now('Asia/Bangkok')->format('d/m/Y H:i'),
                ],
            ];
            Setting::set('store_promptpay_qr_history', json_encode($history, JSON_UNESCAPED_UNICODE), 'payment');
        }

        return [
            'payload' => $payload,
            'store_name' => $storeName,
            'store_phone' => $storePhone,
            'receipt_note' => $receiptNote,
            'account_name' => $accountName,
            'account_no' => $accountNo,
            'active_image' => $activeImage,
            'active_qr_id' => $activeQrId,
            'history' => array_values($history),
        ];
    }

    /**
     * Save or replace the store's PromptPay EMVCo QR payload, uploaded QR image archive & store/cashier info.
     */
    public function savePromptPayQr(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'payload' => 'required|string|min:10|max:1000',
            'store_name' => 'nullable|string|max:150',
            'store_phone' => 'nullable|string|max:50',
            'receipt_note' => 'nullable|string|max:250',
            'account_name' => 'nullable|string|max:120',
            'account_no' => 'nullable|string|max:120',
            'label' => 'nullable|string|max:120',
            'image_data' => 'nullable|string|max:900000',
        ]);

        $payload = trim($validated['payload']);
        $storeName = trim((string) ($validated['store_name'] ?? ''));
        $storePhone = trim((string) ($validated['store_phone'] ?? ''));
        $receiptNote = trim((string) ($validated['receipt_note'] ?? ''));
        $accountName = trim((string) ($validated['account_name'] ?? ''));
        $accountNo = trim((string) ($validated['account_no'] ?? ''));
        $label = trim((string) ($validated['label'] ?? ''));
        $imageData = trim((string) ($validated['image_data'] ?? ''));

        $current = self::getStorePromptPaySettings();
        $finalStoreName = $storeName !== '' ? $storeName : $current['store_name'];
        $finalStorePhone = $storePhone !== '' ? $storePhone : $current['store_phone'];
        $finalReceiptNote = $receiptNote !== '' ? $receiptNote : $current['receipt_note'];
        $finalAccountName = $accountName !== '' ? $accountName : $current['account_name'];
        $finalAccountNo = $accountNo !== '' ? $accountNo : $current['account_no'];

        Setting::set('store_promptpay_qr_payload', $payload, 'payment');
        Setting::set('store_name', $finalStoreName, 'payment');
        Setting::set('store_phone', $finalStorePhone, 'payment');
        Setting::set('store_receipt_note', $finalReceiptNote, 'payment');
        Setting::set('store_promptpay_account_name', $finalAccountName, 'payment');
        Setting::set('store_promptpay_account_no', $finalAccountNo, 'payment');

        $history = $current['history'];
        $existingIndex = null;
        foreach ($history as $idx => $item) {
            if (($item['payload'] ?? '') === $payload) {
                $existingIndex = $idx;
                break;
            }
        }

        $finalImage = $imageData !== ''
            ? $imageData
            : ($existingIndex !== null ? ($history[$existingIndex]['image_data'] ?? '') : $current['active_image']);

        $presetId = $existingIndex !== null
            ? ($history[$existingIndex]['id'] ?? ('qr_' . uniqid()))
            : ('qr_' . uniqid());

        $entry = [
            'id' => $presetId,
            'label' => $label !== '' ? $label : ($finalAccountNo ?: 'QR พร้อมเพย์'),
            'store_name' => $finalStoreName,
            'account_name' => $finalAccountName,
            'account_no' => $finalAccountNo,
            'payload' => $payload,
            'image_data' => $finalImage,
            'created_at' => Carbon::now('Asia/Bangkok')->format('d/m/Y H:i'),
        ];

        if ($existingIndex !== null) {
            unset($history[$existingIndex]);
        }
        array_unshift($history, $entry);
        $history = array_values(array_slice($history, 0, 30));

        Setting::set('store_promptpay_qr_history', json_encode($history, JSON_UNESCAPED_UNICODE), 'payment');
        Setting::set('store_promptpay_active_image', $finalImage, 'payment');
        Setting::set('store_promptpay_active_qr_id', $presetId, 'payment');

        AuditLog::record(
            'pos',
            'settings',
            'อัปเดตจัดการแคชเชียร์ & QR พร้อมเพย์',
            "{$finalStoreName} • {$finalAccountName} ({$finalAccountNo})",
            ['payload_length' => strlen($payload), 'preset_id' => $presetId]
        );

        return response()->json([
            'success' => true,
            'message' => 'บันทึกการตั้งค่าแคชเชียร์ & QR พร้อมเพย์เรียบร้อยแล้ว (เก็บภาพเข้าคลังและมีผลทั้ง POS และออนไลน์)',
            'settings' => self::getStorePromptPaySettings(),
        ]);
    }

    /**
     * Switch active PromptPay QR to a previously saved preset in history.
     */
    public function activatePromptPayQrPreset(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id' => 'required|string|max:100',
        ]);

        $current = self::getStorePromptPaySettings();
        $found = collect($current['history'])->firstWhere('id', $validated['id']);

        if (!$found) {
            return response()->json(['success' => false, 'message' => 'ไม่พบรายการ QR ที่เลือก'], 404);
        }

        Setting::set('store_promptpay_qr_payload', $found['payload'], 'payment');
        if (!empty($found['store_name'])) {
            Setting::set('store_name', $found['store_name'], 'payment');
        }
        if (!empty($found['account_name'])) {
            Setting::set('store_promptpay_account_name', $found['account_name'], 'payment');
        }
        if (!empty($found['account_no'])) {
            Setting::set('store_promptpay_account_no', $found['account_no'], 'payment');
        }
        Setting::set('store_promptpay_active_image', (string) ($found['image_data'] ?? ''), 'payment');
        Setting::set('store_promptpay_active_qr_id', $found['id'], 'payment');

        AuditLog::record(
            'pos',
            'settings',
            'สลับใช้งาน QR พร้อมเพย์จากคลัง',
            ($found['label'] ?? 'QR') . ' • ' . ($found['account_no'] ?? ''),
            ['preset_id' => $found['id']]
        );

        return response()->json([
            'success' => true,
            'message' => 'สลับมาใช้งาน QR "' . ($found['label'] ?? $found['account_no']) . '" เรียบร้อยแล้ว',
            'settings' => self::getStorePromptPaySettings(),
        ]);
    }

    /**
     * Remove a saved QR preset from history.
     */
    public function deletePromptPayQrPreset(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id' => 'required|string|max:100',
        ]);

        $current = self::getStorePromptPaySettings();
        $filtered = array_values(array_filter(
            $current['history'],
            fn ($item) => ($item['id'] ?? '') !== $validated['id']
        ));

        Setting::set('store_promptpay_qr_history', json_encode($filtered, JSON_UNESCAPED_UNICODE), 'payment');

        return response()->json([
            'success' => true,
            'message' => 'ลบรายการออกจากคลัง QR แล้ว',
            'settings' => self::getStorePromptPaySettings(),
        ]);
    }
}
