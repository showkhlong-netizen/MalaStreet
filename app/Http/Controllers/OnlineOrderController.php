<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\ChatMessage;
use App\Models\CustomerReward;
use App\Models\CustomerReview;
use App\Models\InventoryDaily;
use App\Models\MyStore;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\RewardRedemption;
use App\Models\Setting;
use App\Models\UploadedMedia;
use App\Services\OmnichannelChatService;
use App\Support\LoginLandingResolver;
use App\Support\StorefrontHelper;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;

class OnlineOrderController extends Controller
{
    /**
     * Customer 3-in-1 View Hub (สั่งออนไลน์, แชทลูกค้า, แต้มสะสม เรียง 3 จอพร้อมกัน)
     */
    public function hub(Request $request): View
    {
        return view('online.hub');
    }

    /**
     * Grab Food 100% Style Online Storefront for Takeaway Pickup.
     */
    public function index(Request $request): View|JsonResponse
    {
        $recommendedMaterialIds = array_values(array_unique(array_map(
            'intval',
            json_decode(Setting::get('recommended_material_ids', '[]'), true) ?: []
        )));

        $recommendedProducts = collect();
        if (!empty($recommendedMaterialIds)) {
            $orderMap = array_flip($recommendedMaterialIds);
            $recommendedProducts = Product::with(['rawMaterial', 'category'])
                ->whereIn('raw_material_id', $recommendedMaterialIds)
                ->where('is_available', true)
                ->get()
                ->unique('raw_material_id')
                ->sortBy(fn ($p) => $orderMap[(int) $p->raw_material_id] ?? 9999)
                ->values();
        }

        $storeCtx = StorefrontHelper::resolveContext();
        $loyaltyConfig = StorefrontHelper::getLoyaltyConfig();

        $defaultHeroImage = asset('assets/online/hero-banner-ref.png');
        $hasCustomStoreCover = $storeCtx['has_custom_cover'];
        $heroBannerImage = $storeCtx['cover_image_url'];
        $rawHeroPos = Setting::get('online_hero_banner_position', '{"x":50,"y":50,"scale":1}');
        $heroBannerPosition = is_array($rawHeroPos) ? $rawHeroPos : (json_decode($rawHeroPos, true) ?: ['x' => 50, 'y' => 50, 'scale' => 1]);
        $heroBannerHistory = json_decode(Setting::get('online_hero_banner_history', '[]'), true) ?: [];
        if (empty($heroBannerHistory)) {
            $heroBannerHistory = [$heroBannerImage ?: $defaultHeroImage];
        }

        $defaultLogoImage = asset('assets/brand/logo-card.png');
        $profileLogoImage = $storeCtx['logo_url'];
        $watermarkLogoImage = $storeCtx['watermark_logo_url'];
        $rawLogoPos = Setting::get('online_profile_logo_position', '{"x":50,"y":50,"scale":1}');
        $profileLogoPosition = is_array($rawLogoPos) ? $rawLogoPos : (json_decode($rawLogoPos, true) ?: ['x' => 50, 'y' => 50, 'scale' => 1]);
        $profileLogoHistory = json_decode(Setting::get('online_profile_logo_history', '[]'), true) ?: [];
        if (empty($profileLogoHistory)) {
            $profileLogoHistory = [$profileLogoImage ?: $defaultLogoImage];
        }

        $showPromoBanner = Setting::get('online_show_promo_banner', '1') !== '0';

        $categories = Category::where('is_active', true)
            ->with(['products' => function ($query) {
                $query->with(['rawMaterial', 'category'])
                    ->where('is_available', true)
                    ->orderBy('sort_order');
            }])
            ->orderBy('sort_order')
            ->get();

        // Lightweight live-sync endpoint: active category names/icons, products & recommended products (synced with the stock page)
        if ($request->boolean('categories_json')) {
            $emojiIcons = ['🥩', '🍗', '🍢', '🥬', '🍥', '🥤', '🍟'];
            $activeProducts = $categories->flatMap(fn ($c) => $c->products)->sortBy('sort_order')->values();
            return response()->json([
                'success' => true,
                'categories' => $categories
                    ->map(fn ($c) => [
                        'slug' => $c->slug,
                        'name' => $c->name,
                        'icon' => (empty($c->icon) || in_array($c->icon, $emojiIcons)) ? null : (str_starts_with($c->icon, 'http') ? $c->icon : asset($c->icon)),
                    ])->values(),
                'products' => $activeProducts->map(fn ($p) => [
                    'id' => $p->id,
                    'raw_material_id' => $p->raw_material_id,
                    'name' => $p->display_name ?: $p->name,
                    'price_per_stick' => (float) $p->price_per_stick,
                    'stock_sticks' => (int) $p->stock_sticks,
                    'image_url' => $p->display_image,
                    'category_slug' => $p->category?->slug ?? 'all',
                    'description' => $p->description,
                    'options' => ($storeCtx['is_trust'] || !empty($p->options_json)) ? $p->resolved_trust_options : [],
                ])->values(),
                'recommended_products' => $recommendedProducts->map(fn ($p) => [
                    'id' => $p->id,
                    'raw_material_id' => $p->raw_material_id,
                    'name' => $p->display_name ?: $p->name,
                    'price_per_stick' => (float) $p->price_per_stick,
                    'stock_sticks' => (int) $p->stock_sticks,
                    'image_url' => $p->display_image,
                    'category_slug' => $p->category?->slug ?? 'all',
                    'description' => $p->description,
                    'supports_grill' => (bool) $p->supports_grill,
                    'supports_soup' => (bool) $p->supports_soup,
                    'options' => ($storeCtx['is_trust'] || !empty($p->options_json)) ? $p->resolved_trust_options : [],
                ])->values(),
                'store_unit' => $storeCtx['unit'],
                'is_trust' => $storeCtx['is_trust'],
                'hero_banner' => [
                    'image' => $heroBannerImage,
                    'position' => $heroBannerPosition,
                    'history' => $heroBannerHistory,
                ],
                'profile_logo' => [
                    'image' => $profileLogoImage,
                    'position' => $profileLogoPosition,
                    'history' => $profileLogoHistory,
                ],
                'show_promo_banner' => $showPromoBanner,
                'show_loyalty_banner' => Setting::get('online_show_loyalty_banner', '1') !== '0',
            ]);
        }

        $featuredProducts = Product::with('rawMaterial')
            ->where('is_available', true)
            ->orderBy('sort_order')
            ->take(6)
            ->get();

        $savedCustomerProfile = $this->getSavedCustomerProfileByIp(
            $this->getClientIp($request),
            $this->resolveCustomerDeviceKey($request)
        );
        $promptPaySettings = PosController::getStorePromptPaySettings();
        if ($storeCtx['is_cloned']) {
            $promptPaySettings['store_name'] = $storeCtx['name'];
            $promptPaySettings['store_phone'] = $storeCtx['phone'];
        }

        $activePhone = $savedCustomerProfile['customer_phone'] ?: session('customer_phone', '');
        $activeVouchers = collect();
        if ($activePhone !== '' && Schema::hasTable('reward_redemptions')) {
            $activeVouchers = RewardRedemption::where('customer_phone', $activePhone)
                ->where('status', 'active')
                ->latest('id')
                ->get()
                ->filter(fn ($v) => !$v->expires_at || $v->expires_at->isFuture())
                ->values();
        }

        $showLoyaltyBanner = Setting::get('online_show_loyalty_banner', '1') !== '0';
        $promoConfig = StorefrontHelper::getPromotionsConfig();

        $qrTableNo = trim((string) $request->query('table', ''));
        $qrToken = trim((string) $request->query('t', ''));
        $qrTableContext = ['table_no' => null, 'valid' => false, 'expired' => false];
        if ($qrTableNo !== '' && preg_match('/^[0-9A-Za-z_-]{1,12}$/', $qrTableNo)) {
            $storedTokens = json_decode((string) Setting::get('pos_table_tokens_json', '{}'), true);
            $expectedToken = is_array($storedTokens) ? ($storedTokens[$qrTableNo] ?? null) : null;
            if ($qrToken !== '' && $expectedToken !== null && hash_equals((string) $expectedToken, $qrToken)) {
                $qrTableContext = ['table_no' => $qrTableNo, 'valid' => true, 'expired' => false];
            } elseif ($qrToken !== '' && $expectedToken !== null) {
                $qrTableContext = ['table_no' => $qrTableNo, 'valid' => false, 'expired' => true];
            } else {
                $qrTableContext = ['table_no' => $qrTableNo, 'valid' => true, 'expired' => false];
            }
        }

        $posTableLimit = max(1, min(100, (int) Setting::get('pos_table_limit', 20)));
        $posTableStatuses = json_decode((string) Setting::get('pos_table_statuses_json', '{}'), true);
        $posTableTimers = json_decode((string) Setting::get('pos_table_timers_json', '{}'), true);
        $posTableReservations = json_decode((string) Setting::get('pos_table_reservations_json', '{}'), true);
        $posTableStatuses = is_array($posTableStatuses) ? $posTableStatuses : [];
        $posTableTimers = is_array($posTableTimers) ? $posTableTimers : [];
        $posTableReservations = is_array($posTableReservations) ? $posTableReservations : [];
        $posTables = [];
        for ($i = 1; $i <= $posTableLimit; $i++) {
            $tNo = (string) $i;
            $tTimer = $posTableTimers[$tNo] ?? null;
            $isOccupied = ($posTableStatuses[$tNo] ?? '') === 'occupied'
                || (is_array($tTimer) && ($tTimer['status'] ?? '') === 'running');
            $isReserved = ($posTableStatuses[$tNo] ?? '') === 'reserved'
                || isset($posTableReservations[$tNo]);
            $posTables[] = [
                'no' => $tNo,
                'status' => $isOccupied ? 'occupied' : ($isReserved ? 'reserved' : 'available'),
            ];
        }

        return view('online.index', compact(
            'categories',
            'featuredProducts',
            'recommendedProducts',
            'heroBannerImage',
            'heroBannerPosition',
            'heroBannerHistory',
            'profileLogoImage',
            'profileLogoPosition',
            'profileLogoHistory',
            'watermarkLogoImage',
            'hasCustomStoreCover',
            'showPromoBanner',
            'showLoyaltyBanner',
            'savedCustomerProfile',
            'promptPaySettings',
            'storeCtx',
            'loyaltyConfig',
            'promoConfig',
            'activeVouchers',
            'qrTableContext',
            'posTables',
            'posTableLimit'
        ));
    }

    /**
     * Validate a storefront coupon, custom promotion, or redeemed loyalty point voucher dynamically.
     */
    public function validateCoupon(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'coupon_code' => 'required|string|max:40',
            'subtotal' => 'nullable|numeric|min:0',
            'items' => 'nullable|array|max:200',
            'items.*.product_id' => 'required_with:items|integer|min:1',
            'items.*.quantity' => 'nullable|integer|min:0',
            'items.*.unit_price' => 'nullable|numeric|min:0',
            'items.*.subtotal' => 'nullable|numeric|min:0',
        ]);

        $rawItems = $validated['items'] ?? [];
        $cartItems = [];
        $computedSubtotal = 0.0;
        if (is_array($rawItems) && !empty($rawItems)) {
            $productPrices = Product::whereIn('id', array_values(array_unique(array_map(fn ($i) => (int) ($i['product_id'] ?? 0), $rawItems))))
                ->pluck('price_per_stick', 'id');
            foreach ($rawItems as $item) {
                $pid = (int) ($item['product_id'] ?? 0);
                $qty = max(0, (int) ($item['quantity'] ?? 0));
                $unitPrice = isset($item['unit_price']) ? max(0.0, (float) $item['unit_price']) : (float) ($productPrices[$pid] ?? 0);
                $lineSub = isset($item['subtotal']) ? max(0.0, (float) $item['subtotal']) : ($qty * $unitPrice);
                $computedSubtotal += $lineSub;
                $cartItems[] = [
                    'product_id' => $pid,
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                    'subtotal' => $lineSub,
                ];
            }
        }

        $effectiveSubtotal = isset($validated['subtotal']) && (float) $validated['subtotal'] > 0
            ? (float) $validated['subtotal']
            : $computedSubtotal;

        $resolved = StorefrontHelper::resolveCouponDiscount(
            $validated['coupon_code'],
            $effectiveSubtotal,
            0.0,
            $cartItems
        );

        return response()->json([
            'success' => $resolved['valid'],
            'valid' => $resolved['valid'],
            'code' => $resolved['code'],
            'discount' => (float) $resolved['discount'],
            'eligible_subtotal' => isset($resolved['eligible_subtotal']) ? (float) $resolved['eligible_subtotal'] : null,
            'message' => $resolved['message'],
        ], $resolved['valid'] ? 200 : 422);
    }

    /**
     * Checkout Screen with PromptPay Payment & Canvas Compression Slip Upload.
     */
    public function checkout(): View
    {
        return view('online.checkout');
    }

    /**
     * Store new online order with promptpay slip.
     */
    public function storeOrder(Request $request): JsonResponse
    {
        $storeCtx = StorefrontHelper::resolveContext();
        $loyaltyConfig = StorefrontHelper::getLoyaltyConfig();

        $validated = $request->validate([
            'customer_name' => 'required|string|max:100',
            'customer_phone' => 'required|string|max:20',
            'pickup_time' => 'required|string|max:100',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.cooking_type' => 'nullable|in:grill,soup,custom',
            'items.*.grill_style' => 'nullable|in:brush,dip',
            'items.*.soup_style' => 'nullable|in:mala_rich,tomyum_rich,black_soup',
            'items.*.spiciness_level' => 'nullable|in:none,mild,medium,hot',
            'items.*.special_instructions' => 'nullable|string|max:255',
            'soup_extra' => 'nullable|numeric|min:0',
            'delivery_address' => 'nullable|string|max:500',
            'delivery_lat' => 'nullable|numeric|between:-90,90',
            'delivery_lng' => 'nullable|numeric|between:-180,180',
            'delivery_fee' => 'nullable|numeric|min:0|max:1000',
            'is_cod' => 'nullable|boolean',
            'coupon_code' => 'nullable|string|max:40',
            'payment_method' => 'nullable|in:cash,promptpay,cod',
            'slip_base64' => 'nullable|string', // Support HTML5 canvas compressed base64
            'notes' => 'nullable|string|max:255',
            'ordering_method' => 'nullable|in:delivery,pickup,booking',
            'table_number' => 'nullable|string|max:20',
            'table_source' => 'nullable|in:preorder,qr',
            'arrival_time' => 'nullable|string|max:40',
            'preorder_note' => 'nullable|string|max:255',
        ]);

        // Ensure new rider/COD columns exist even on already-provisioned tenant schemas
        \App\Http\Controllers\RiderController::ensureSchemaReady();

        $orderingMethodInput = (string) ($validated['ordering_method'] ?? '');
        $selectedTableNo = trim((string) ($validated['table_number'] ?? ''));
        $tableSource = (string) ($validated['table_source'] ?? '');
        $arrivalTimeInput = trim((string) ($validated['arrival_time'] ?? ''));
        $preorderNoteInput = trim((string) ($validated['preorder_note'] ?? ''));

        $isInstoreDraft = $orderingMethodInput === 'booking';
        $rawPayMethod = (string) ($validated['payment_method'] ?? 'promptpay');
        $isCodOrder = !$isInstoreDraft && ($rawPayMethod === 'cod' || $request->boolean('is_cod', false));
        $dbPaymentMethod = $isInstoreDraft ? 'cash' : ($isCodOrder ? 'cash' : $rawPayMethod);
        $awaitingPayment = !$isInstoreDraft && $request->boolean('awaiting_payment', false) && ($dbPaymentMethod === 'promptpay');

        if ($selectedTableNo !== '') {
            if (!preg_match('/^[0-9A-Za-z_-]{1,12}$/', $selectedTableNo)) {
                return response()->json([
                    'success' => false,
                    'message' => 'หมายเลขโต๊ะไม่ถูกต้อง',
                ], 422);
            }
            $posTableLimit = max(1, min(100, (int) Setting::get('pos_table_limit', 20)));
            if (ctype_digit($selectedTableNo) && ((int) $selectedTableNo < 1 || (int) $selectedTableNo > $posTableLimit)) {
                return response()->json([
                    'success' => false,
                    'message' => "กรุณาเลือกโต๊ะระหว่าง 1 ถึง {$posTableLimit}",
                ], 422);
            }
            if ($tableSource === 'preorder') {
                $curStatuses = json_decode((string) Setting::get('pos_table_statuses_json', '{}'), true);
                $curTimers = json_decode((string) Setting::get('pos_table_timers_json', '{}'), true);
                $curReservations = json_decode((string) Setting::get('pos_table_reservations_json', '{}'), true);
                $curStatuses = is_array($curStatuses) ? $curStatuses : [];
                $curTimers = is_array($curTimers) ? $curTimers : [];
                $curReservations = is_array($curReservations) ? $curReservations : [];
                $isOccupiedNow = ($curStatuses[$selectedTableNo] ?? '') === 'occupied'
                    || (is_array($curTimers[$selectedTableNo] ?? null) && ($curTimers[$selectedTableNo]['status'] ?? '') === 'running');
                $existingRes = is_array($curReservations[$selectedTableNo] ?? null) ? $curReservations[$selectedTableNo] : null;
                $isReservedByOther = (($curStatuses[$selectedTableNo] ?? '') === 'reserved' || $existingRes !== null)
                    && trim((string) ($existingRes['customer_phone'] ?? '')) !== trim((string) $validated['customer_phone']);
                if ($isOccupiedNow) {
                    return response()->json([
                        'success' => false,
                        'message' => "โต๊ะ {$selectedTableNo} มีลูกค้านั่งอยู่ กรุณาเลือกโต๊ะอื่น",
                    ], 422);
                }
                if ($isReservedByOther) {
                    return response()->json([
                        'success' => false,
                        'message' => "โต๊ะ {$selectedTableNo} ถูกจองแล้ว กรุณาเลือกโต๊ะอื่น",
                    ], 422);
                }
            }
        }

        // Compute authoritative delivery distance & fee from store origin coordinates
        $addrInputCheck = trim((string) ($validated['delivery_address'] ?? $request->input('customer_address', '')));
        $isDelivOrder = $orderingMethodInput === 'delivery'
            || ($orderingMethodInput === '' && (
                str_contains(mb_strtolower($validated['pickup_time'] ?? '', 'UTF-8'), 'เดลิเวอรี่')
                || $addrInputCheck !== ''
                || (isset($validated['delivery_lat']) && isset($validated['delivery_lng']))
            ));
        $delivLat = isset($validated['delivery_lat']) ? round((float) $validated['delivery_lat'], 7) : null;
        $delivLng = isset($validated['delivery_lng']) ? round((float) $validated['delivery_lng'], 7) : null;
        $computedDistanceKm = null;
        $computedDeliveryFee = 0.0;
        if ($isDelivOrder && $delivLat !== null && $delivLng !== null) {
            $computedDistanceKm = StorefrontHelper::calculateDistanceKm(
                (float) ($storeCtx['store_lat'] ?? StorefrontHelper::TRUST_DEFAULT_LAT),
                (float) ($storeCtx['store_lng'] ?? StorefrontHelper::TRUST_DEFAULT_LNG),
                $delivLat,
                $delivLng
            );
            $feeCalc = StorefrontHelper::calculateDeliveryFee($computedDistanceKm, $storeCtx['delivery_config'] ?? null);
            if (!empty($feeCalc['exceeds_max'])) {
                $maxKm = $storeCtx['delivery_config']['max_km'] ?? 0;
                return response()->json([
                    'success' => false,
                    'message' => "ตำแหน่งจัดส่งอยู่ห่างจากร้าน {$computedDistanceKm} กม. ซึ่งเกินระยะจัดส่งสูงสุด {$maxKm} กม.",
                ], 422);
            }
            $computedDeliveryFee = round((float) $feeCalc['fee'], 2);
        }

        $order = DB::transaction(function () use ($validated, $request, $awaitingPayment, $isCodOrder, $isInstoreDraft, $dbPaymentMethod, $storeCtx, $loyaltyConfig, $computedDistanceKm, $computedDeliveryFee, $isDelivOrder, $delivLat, $delivLng, $orderingMethodInput, $selectedTableNo, $arrivalTimeInput, $preorderNoteInput) {
            $today = Carbon::today('Asia/Bangkok');
            $dayStart = $today->copy()->startOfDay();
            $dayEnd = $today->copy()->endOfDay();
            $datePrefix = 'MS-ONL-' . $today->format('Ymd') . '-';

            $existingTodayOrders = Order::where('order_type', 'online')
                ->where(function ($q) use ($dayStart, $dayEnd, $datePrefix) {
                    $q->whereBetween('created_at', [$dayStart, $dayEnd])
                        ->orWhere('order_no', 'like', $datePrefix . '%');
                })
                ->lockForUpdate()
                ->get(['id', 'order_no']);

            $maxSeq = $existingTodayOrders->count();
            foreach ($existingTodayOrders as $existing) {
                if (preg_match('/^' . preg_quote($datePrefix, '/') . '(\d+)/', (string) $existing->order_no, $m)) {
                    $maxSeq = max($maxSeq, (int) $m[1]);
                }
            }
            $nextSeq = $maxSeq + 1;
            $queueNumber = 'G' . str_pad($nextSeq, 2, '0', STR_PAD_LEFT);
            $uniqueSuffix = strtoupper(Str::random(3));
            $orderNo = $datePrefix . str_pad($nextSeq, 3, '0', STR_PAD_LEFT) . '-' . $uniqueSuffix;

            $subtotal = 0;
            $soupExtraTotal = (float) ($validated['soup_extra'] ?? 0);
            $orderItemsData = [];

            foreach ($validated['items'] as $item) {
                $product = Product::findOrFail($item['product_id']);
                $qty = (int) $item['quantity'];
                $lineSubtotal = $product->price_per_stick * $qty;
                $subtotal += $lineSubtotal;

                // Decrement stock
                $product->decrement('stock_sticks', $qty);

                // Update inventory record
                $inventory = InventoryDaily::firstOrCreate(
                    [
                        'record_date' => $today,
                        'product_id' => $product->id,
                    ],
                    [
                        'opening_sticks' => $product->stock_sticks + $qty,
                        'added_sticks' => 0,
                        'sold_sticks' => 0,
                        'waste_sticks' => 0,
                        'expected_closing_sticks' => $product->stock_sticks,
                    ]
                );

                $inventory->increment('sold_sticks', $qty);
                $inventory->expected_closing_sticks = max(0, ($inventory->opening_sticks + $inventory->added_sticks) - $inventory->sold_sticks - $inventory->waste_sticks);
                $inventory->save();

                $cookType = $item['cooking_type'] ?? ($storeCtx['is_trust'] ? 'custom' : 'grill');
                $defaultSpice = $storeCtx['is_trust'] ? 'none' : 'medium';

                $orderItemsData[] = [
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'quantity_sticks' => $qty,
                    'unit_price' => $product->price_per_stick,
                    'subtotal' => $lineSubtotal,
                    'cooking_type' => $cookType === 'custom' ? 'grill' : $cookType,
                    'grill_style' => $cookType === 'grill' ? ($item['grill_style'] ?? 'brush') : null,
                    'soup_style' => $cookType === 'soup' ? ($item['soup_style'] ?? 'mala_rich') : null,
                    'spiciness_level' => $item['spiciness_level'] ?? $defaultSpice,
                    'special_instructions' => $item['special_instructions'] ?? null,
                ];
            }

            $discountAmount = 0.00;
            $couponCode = strtoupper(trim((string) ($validated['coupon_code'] ?? '')));
            if ($couponCode !== '') {
                $couponResolved = StorefrontHelper::resolveCouponDiscount($couponCode, (float) $subtotal, (float) $soupExtraTotal, $orderItemsData);
                if (!empty($couponResolved['valid'])) {
                    $discountAmount = round(min((float) $couponResolved['discount'], max(0.0, (float) $subtotal + (float) $soupExtraTotal)), 2);
                    if (!empty($couponResolved['redemption']) && $couponResolved['redemption'] instanceof RewardRedemption) {
                        $couponResolved['redemption']->update([
                            'status' => 'used',
                            'used_at' => Carbon::now(),
                        ]);
                    }
                }
            }

            $totalAmount = max(0, $subtotal + $soupExtraTotal - $discountAmount + $computedDeliveryFee);
            $paymentMethod = $dbPaymentMethod;
            $slipPath = null;

            // Save compressed slip if provided (persisted to Cloud DB)
            if (!empty($validated['slip_base64'])) {
                $slipPath = UploadedMedia::storeBase64('slips', $validated['slip_base64'], 'slip');
            } elseif ($request->hasFile('slip_file')) {
                $file = $request->file('slip_file');
                $fileName = 'slip_' . time() . '_' . Str::random(8) . '.' . ($file->getClientOriginalExtension() ?: 'jpg');
                $slipPath = UploadedMedia::storeUploadedFile('slips/' . $fileName, $file);
            }

            $clientIp = $this->getClientIp($request);

            if ($awaitingPayment && $totalAmount > 0) {
                $recentUnpaidAmounts = Order::where('payment_method', 'promptpay')
                    ->where('payment_status', 'unpaid')
                    ->whereIn('status', ['pending', 'confirmed'])
                    ->where('created_at', '>=', Carbon::now()->subMinutes(15))
                    ->pluck('total_amount')
                    ->map(fn ($v) => round((float) $v, 2))
                    ->all();

                $candidateAmount = round((float) $totalAmount, 2);
                $step = 0;
                while (in_array($candidateAmount, $recentUnpaidAmounts, true) && $step < 99) {
                    $step++;
                    $candidateAmount = round((float) $totalAmount + ($step * 0.01), 2);
                }
                $totalAmount = $candidateAmount;
            }

            $normalizedPickupTime = mb_substr($validated['pickup_time'], 0, 100);
            if ($isInstoreDraft && !str_contains($normalizedPickupTime, 'รออนุมัติ')) {
                $normalizedPickupTime = mb_substr(
                    ($selectedTableNo !== '' ? "โต๊ะ {$selectedTableNo} · " : '')
                    . 'สั่งหน้าร้าน (รออนุมัติ)'
                    . ($arrivalTimeInput !== '' && $arrivalTimeInput !== 'now' ? " · {$arrivalTimeInput} น." : ''),
                    0,
                    100
                );
            }
            $orderData = [
                'order_no' => $orderNo,
                'queue_number' => $queueNumber,
                'order_type' => 'online',
                'customer_name' => $validated['customer_name'],
                'customer_phone' => $validated['customer_phone'],
                'ip_address' => $clientIp,
                'pickup_time' => $normalizedPickupTime,
                'status' => ($isInstoreDraft || $awaitingPayment || $isCodOrder) ? 'pending' : 'confirmed',
                'payment_method' => $paymentMethod,
                'payment_status' => ($isInstoreDraft || $awaitingPayment || $isCodOrder) ? 'unpaid' : 'paid',
                'subtotal' => $subtotal,
                'soup_extra' => $soupExtraTotal,
                'discount' => $discountAmount,
                'total_amount' => $totalAmount,
                'slip_image' => $slipPath,
                'notes' => isset($validated['notes']) ? mb_substr((string) $validated['notes'], 0, 255) : null,
                'paid_at' => ($isInstoreDraft || $awaitingPayment || $isCodOrder) ? null : Carbon::now(),
            ];
            if (Schema::hasColumn('orders', 'delivery_address')) {
                $addrInput = $isDelivOrder ? trim((string) ($validated['delivery_address'] ?? $request->input('customer_address', ''))) : '';
                $orderData['delivery_address'] = $addrInput !== '' ? $addrInput : null;
                $orderData['delivery_lat'] = $isDelivOrder ? $delivLat : null;
                $orderData['delivery_lng'] = $isDelivOrder ? $delivLng : null;
                $orderData['delivery_fee'] = $isDelivOrder ? $computedDeliveryFee : 0.0;
                if (Schema::hasColumn('orders', 'delivery_distance_km')) {
                    $orderData['delivery_distance_km'] = $isDelivOrder ? $computedDistanceKm : null;
                }
                $orderData['is_cod'] = $isCodOrder;
                $orderData['cod_expected_amount'] = $isCodOrder ? $totalAmount : null;
                if ($isDelivOrder && Schema::hasColumn('orders', 'rider_status')) {
                    $orderData['rider_status'] = 'waiting';
                }
            }
            $order = Order::create($orderData);

            $profilePatch = [
                'customer_name' => $validated['customer_name'],
                'customer_phone' => $validated['customer_phone'],
            ];
            if ($isDelivOrder) {
                $profilePatch['customer_address'] = (string) $request->input('customer_address', '');
            }
            $this->saveCustomerProfileByIp($clientIp, $profilePatch, $this->resolveCustomerDeviceKey($request));

            foreach ($orderItemsData as $itemData) {
                $order->items()->create($itemData);
            }

            // Sync chosen preorder table into POS table reservation state (if table is not occupied)
            if ($selectedTableNo !== '' && ($orderingMethodInput === 'pickup' || $orderingMethodInput === 'booking')) {
                $statuses = json_decode((string) Setting::get('pos_table_statuses_json', '{}'), true);
                $timers = json_decode((string) Setting::get('pos_table_timers_json', '{}'), true);
                $reservations = json_decode((string) Setting::get('pos_table_reservations_json', '{}'), true);
                $statuses = is_array($statuses) ? $statuses : [];
                $timers = is_array($timers) ? $timers : [];
                $reservations = is_array($reservations) ? $reservations : [];
                $isOccupied = ($statuses[$selectedTableNo] ?? '') === 'occupied'
                    || (is_array($timers[$selectedTableNo] ?? null) && ($timers[$selectedTableNo]['status'] ?? '') === 'running');
                if (!$isOccupied) {
                    $resTimeLabel = ($arrivalTimeInput !== '' && $arrivalTimeInput !== 'now')
                        ? $arrivalTimeInput
                        : Carbon::now('Asia/Bangkok')->addMinutes(20)->format('H:i');
                    $reservations[$selectedTableNo] = [
                        'table_no' => $selectedTableNo,
                        'reserved_date' => $today->format('Y-m-d'),
                        'reserved_time' => $resTimeLabel,
                        'customer_name' => $validated['customer_name'],
                        'customer_phone' => $validated['customer_phone'],
                        'party_size' => 1,
                        'menu_mode' => 'selected',
                        'menu_items' => array_map(fn ($it) => [
                            'name' => $it['product_name'],
                            'qty' => (int) ($it['quantity_sticks'] ?? 1),
                            'price' => (float) ($it['unit_price'] ?? 0),
                        ], $orderItemsData),
                        'notes' => $preorderNoteInput,
                        'source' => 'online_preorder',
                        'order_no' => $order->order_no,
                        'created_at' => Carbon::now('Asia/Bangkok')->toIso8601String(),
                    ];
                    $statuses[$selectedTableNo] = 'reserved';
                    Setting::set('pos_table_statuses_json', json_encode($statuses, JSON_UNESCAPED_UNICODE), 'pos');
                    Setting::set('pos_table_reservations_json', json_encode($reservations, JSON_UNESCAPED_UNICODE), 'pos');
                }
            }

            // Record unlimited customer loyalty points when enabled in admin Users & Loyalty config
            if (!empty($validated['customer_phone'])) {
                $cleanPhone = trim($validated['customer_phone']);
                $reward = CustomerReward::firstOrCreate(
                    ['customer_phone' => $cleanPhone],
                    [
                        'customer_name' => $validated['customer_name'] ?? 'ลูกค้าออนไลน์',
                        'points' => 0,
                        'total_stamps' => 0,
                        'free_skewers_redeemed' => 0,
                    ]
                );
                if (!empty($loyaltyConfig['enabled']) && $loyaltyConfig['points_per_order'] > 0) {
                    $reward->increment('points', (int) $loyaltyConfig['points_per_order']);
                    $reward->increment('total_stamps', (int) $loyaltyConfig['points_per_order']);
                }
                if (!empty($validated['customer_name'])) {
                    $reward->customer_name = $validated['customer_name'];
                    $reward->save();
                }
                session(['customer_phone' => $cleanPhone]);
                session(['last_order_no' => $order->order_no]);
            }

            // Sync with Chat: Seed a store-appropriate order notification in chat
            $confirmTemplate = $storeCtx['copy']['order_confirm_chat']
                ?? 'สวัสดีครับคุณ %s ได้รับคำสั่งซื้อคิว [%s] (%s) เรียบร้อยแล้วครับ!';
            $confirmMessage = sprintf(
                $confirmTemplate,
                $order->customer_name ?: 'ลูกค้า',
                $order->queue_number,
                $order->order_no
            );
            if ($orderingMethodInput === 'pickup' || $orderingMethodInput === 'booking') {
                $metaParts = [];
                if ($order->pickup_time) {
                    $metaParts[] = $order->pickup_time;
                }
                if ($preorderNoteInput !== '') {
                    $metaParts[] = 'หมายเหตุ: ' . $preorderNoteInput;
                }
                if (!empty($metaParts)) {
                    $confirmMessage .= "\n" . implode(' · ', $metaParts);
                }
            }

            ChatMessage::create([
                'session_id' => session()->getId(),
                'order_id' => $order->id,
                'order_no' => $order->order_no,
                'customer_name' => $order->customer_name,
                'customer_phone' => $order->customer_phone,
                'sender' => 'shop',
                'message' => $confirmMessage,
                'is_read' => false,
            ]);

            return $order;
        });

        \App\Models\AuditLog::record(
            'online',
            'create',
            "รับออเดอร์ออนไลน์คิว {$order->queue_number} ({$order->order_no}) ลูกค้า: {$order->customer_name} ยอด ฿" . number_format($order->total_amount, 2),
            "{$order->queue_number} ({$order->order_no})",
            'order',
            (string) $order->id,
            ['queue' => $order->queue_number, 'customer' => $order->customer_name, 'total' => $order->total_amount]
        );

        $promptPayPayload = PosController::getStorePromptPaySettings();
        if ($storeCtx['is_cloned']) {
            $promptPayPayload['store_name'] = $storeCtx['name'];
            $promptPayPayload['store_phone'] = $storeCtx['phone'];
        }

        return response()->json([
            'success' => true,
            'message' => $isInstoreDraft
                ? 'ส่งรายการสั่งหน้าร้านเข้าบิลร่างแล้ว รอพนักงานอนุมัติ'
                : ($isCodOrder
                    ? 'รับออเดอร์เก็บเงินปลายทาง (COD) เรียบร้อยแล้ว'
                    : ($awaitingPayment ? 'สร้างรายการรอชำระเงินแล้ว' : 'ส่งออเดอร์สำเร็จ ชำระเงินเรียบร้อยแล้ว')),
            'is_instore_draft' => $isInstoreDraft,
            'order_id' => $order->id,
            'order_no' => $order->order_no,
            'queue_number' => $order->queue_number,
            'daily_queue_number' => $order->daily_queue_number,
            'order_date_th' => $order->thai_order_date,
            'order_time_th' => $order->thai_order_time,
            'total_amount' => (float) $order->total_amount,
            'delivery_distance_km' => $computedDistanceKm,
            'delivery_fee' => $computedDeliveryFee,
            'is_cod' => $isCodOrder,
            'awaiting_payment' => $awaitingPayment,
            'table_number' => $selectedTableNo !== '' ? $selectedTableNo : null,
            'arrival_time' => $arrivalTimeInput !== '' ? $arrivalTimeInput : null,
            'preorder_note' => $preorderNoteInput !== '' ? $preorderNoteInput : null,
            'promptpay_settings' => $promptPayPayload,
            'redirect_url' => route('online.track', array_merge(['order_no' => $order->order_no], StorefrontHelper::storeQueryParams($storeCtx))),
        ]);
    }

    /**
     * Customer Chat Screen (Shopee-like live chat synced with orders).
     */
    public function chat(Request $request): View
    {
        $storeCtx = StorefrontHelper::resolveContext($request);
        $orderNo = $request->query('order_no') ?: session('last_order_no');
        $activeOrder = null;
        if ($orderNo) {
            $activeOrder = Order::with('items')->where('order_no', $orderNo)->first();
        }
        if (!$activeOrder) {
            $activeOrder = Order::with('items')->where('order_type', 'online')->latest('id')->first();
        }

        $recentOrders = Order::where('order_type', 'online')
            ->latest('id')
            ->take(8)
            ->get();

        $sessionId = session()->getId();
        $phone = $request->query('phone') ?: ($activeOrder ? $activeOrder->customer_phone : session('customer_phone'));

        $query = ChatMessage::query();
        if ($activeOrder) {
            $query->where(function ($q) use ($activeOrder, $sessionId, $phone) {
                $q->where('order_no', $activeOrder->order_no);
                if ($phone) {
                    $q->orWhere('customer_phone', $phone);
                }
                $q->orWhere('session_id', $sessionId);
            });
        } elseif ($phone) {
            $query->where('customer_phone', $phone);
        } else {
            $query->where('session_id', $sessionId);
        }

        $messages = $query->orderBy('created_at', 'asc')->get();

        $welcomeMessage = $storeCtx['is_cloned']
            ? ('สวัสดีครับคุณลูกค้า! ' . $storeCtx['name'] . ' ยินดีให้บริการครับ ☕ หากมีข้อสงสัยเกี่ยวกับออเดอร์ สอบถามระดับความหวาน ปรับสูตรเครื่องดื่ม หรือขออะไรเพิ่มเติมพิมพ์ไว้ในนี้ได้เลยครับ')
            : 'สวัสดีครับคุณลูกค้า! ร้านหม่าล่าสตรีทยินดีให้บริการครับ 🔥 หากมีข้อสงสัยเกี่ยวกับออเดอร์ สอบถามระดับความเผ็ดชา หรือขออะไรเพิ่มเติมพิมพ์ไว้ในนี้ได้เลยครับ 🍢';

        if ($storeCtx['is_cloned']) {
            foreach ($messages as $existingMsg) {
                if ($existingMsg->sender === 'shop' && str_contains((string) $existingMsg->message, 'ร้านหม่าล่าสตรีทยินดีให้บริการ')) {
                    $existingMsg->message = $welcomeMessage;
                    $existingMsg->save();
                }
            }
        }

        if ($messages->isEmpty()) {
            $welcome = ChatMessage::create([
                'session_id' => $sessionId,
                'order_no' => $activeOrder ? $activeOrder->order_no : null,
                'customer_name' => $activeOrder ? $activeOrder->customer_name : (session('customer_name') ?: 'ลูกค้า'),
                'customer_phone' => $phone,
                'sender' => 'shop',
                'message' => $welcomeMessage,
                'is_read' => false,
            ]);
            $messages = collect([$welcome]);
        }

        $aiAutoReplyEnabled = filter_var(Setting::get('chat_ai_auto_reply_enabled', '1'), FILTER_VALIDATE_BOOLEAN);

        return view('online.chat', compact('activeOrder', 'recentOrders', 'messages', 'phone', 'aiAutoReplyEnabled', 'storeCtx'));
    }

    /**
     * Get chat messages JSON for real-time live poll.
     */
    public function getChatMessages(Request $request): JsonResponse
    {
        $orderNo = $request->query('order_no');
        $phone = $request->query('phone');
        $sessionId = session()->getId();

        $query = ChatMessage::query();
        if ($orderNo) {
            $query->where('order_no', $orderNo);
        } elseif ($phone) {
            $query->where('customer_phone', $phone);
        } else {
            $query->where('session_id', $sessionId);
        }

        $messages = $query->orderBy('created_at', 'asc')->get();

        return response()->json([
            'success' => true,
            'messages' => $messages,
        ]);
    }

    /**
     * Send a customer chat message with optional image URL and smart bot reply.
     */
    public function sendChatMessage(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'message' => 'nullable|string|max:1000',
            'image_url' => 'nullable|string|max:500',
            'media_type' => 'nullable|in:image,video',
            'order_no' => 'nullable|string|max:100',
            'customer_name' => 'nullable|string|max:100',
            'customer_phone' => 'nullable|string|max:50',
        ]);

        if (empty($validated['message']) && empty($validated['image_url'])) {
            return response()->json(['success' => false, 'message' => 'กรุณากรอกข้อความหรือแนบรูป/วีดีโอ'], 422);
        }

        $sessionId = session()->getId();
        $order = null;
        if (!empty($validated['order_no'])) {
            $order = Order::where('order_no', $validated['order_no'])->first();
        }

        $clientIp = $this->getClientIp($request);
        $mediaMeta = null;
        $imgUrl = $validated['image_url'] ?? null;
        if ($imgUrl) {
            $isVid = ($validated['media_type'] ?? '') === 'video'
                || preg_match('/\.(mp4|webm|mov|m4v|3gp|ogg)(\?|$)/i', $imgUrl);
            $mediaMeta = ['media_type' => $isVid ? 'video' : 'image'];
        }

        $chatPayload = [
            'session_id' => $sessionId,
            'order_id' => $order ? $order->id : null,
            'order_no' => $validated['order_no'] ?? ($order ? $order->order_no : null),
            'customer_name' => $validated['customer_name'] ?? ($order ? $order->customer_name : 'ลูกค้า'),
            'customer_phone' => $validated['customer_phone'] ?? ($order ? $order->customer_phone : null),
            'ip_address' => $clientIp,
            'sender' => 'customer',
            'message' => $validated['message'] ?? null,
            'image_url' => $validated['image_url'] ?? null,
            'is_read' => false,
        ];
        if ($mediaMeta && Schema::hasColumn('chat_messages', 'meta_payload')) {
            $chatPayload['meta_payload'] = $mediaMeta;
        }
        $chatMsg = ChatMessage::create($chatPayload);

        // If order exists and has no ip_address, save it now
        if ($order && empty($order->ip_address)) {
            $order->update(['ip_address' => $clientIp]);
        }

        // Smart AI Auto-Reply (controlled by chat_ai_auto_reply_enabled setting)
        $aiAutoReplyEnabled = filter_var(Setting::get('chat_ai_auto_reply_enabled', '1'), FILTER_VALIDATE_BOOLEAN);
        $botReply = null;
        if ($aiAutoReplyEnabled) {
            $replyText = $this->generateSmartChatReply(
                $validated['message'] ?? null,
                $validated['image_url'] ?? null,
                $order,
                $sessionId,
                $chatMsg->id
            );

            if ($replyText) {
                $botReply = ChatMessage::create([
                    'session_id' => $sessionId,
                    'order_id' => $order ? $order->id : null,
                    'order_no' => $chatMsg->order_no,
                    'customer_name' => $chatMsg->customer_name,
                    'customer_phone' => $chatMsg->customer_phone,
                    'ip_address' => $clientIp,
                    'sender' => 'shop',
                    'message' => $replyText,
                    'is_read' => false,
                ]);
            }
        }

        return response()->json([
            'success' => true,
            'message' => $chatMsg,
            'bot_reply' => $botReply,
            'ai_auto_reply_enabled' => $aiAutoReplyEnabled,
        ]);
    }

    /**
     * Generate Smart AI Chat Reply (Hybrid Free-Tier shared via OmnichannelChatService).
     */
    protected function generateSmartChatReply(?string $userMessage, ?string $imageUrl, ?Order $order, string $sessionId, ?int $excludeMessageId = null): string
    {
        return app(OmnichannelChatService::class)->generateSmartReply($userMessage, $imageUrl, $order, $sessionId, $excludeMessageId, 'web');
    }

    protected function tryZeroQuotaDbReply(?string $userMessage, ?string $imageUrl, ?Order $order): ?string
    {
        return app(OmnichannelChatService::class)->tryZeroQuotaDbReply($userMessage, $imageUrl, $order);
    }

    protected function callGeminiChat(?string $userMessage, ?string $imageUrl, ?Order $order, string $sessionId, string $apiKey, ?int $excludeMessageId = null): ?string
    {
        return app(OmnichannelChatService::class)->callGeminiChat($userMessage, $imageUrl, $order, $sessionId, $apiKey, $excludeMessageId, 'web');
    }

    protected function getRuleBasedReply(?string $userMessage, ?string $imageUrl, ?Order $order): string
    {
        return app(OmnichannelChatService::class)->getRuleBasedReply($userMessage, $imageUrl, $order);
    }

    /**
     * Upload and persist chat photo or compressed video via UploadedMedia (Cloud DB + Range streaming).
     */
    public function uploadChatImage(Request $request): JsonResponse
    {
        // 1. Direct Multipart Upload (preferred for compressed videos & images, max 8 MB)
        $uploadedFile = $request->file('media_file') ?: $request->file('image_file') ?: $request->file('video_file');
        if ($uploadedFile) {
            if (!$uploadedFile->isValid()) {
                return response()->json(['success' => false, 'message' => 'อัปโหลดไฟล์ไม่สำเร็จ กรุณาลองใหม่'], 422);
            }
            $mime = strtolower((string) ($uploadedFile->getMimeType() ?: ''));
            $isVideo = str_starts_with($mime, 'video/')
                || in_array(strtolower((string) $uploadedFile->getClientOriginalExtension()), ['mp4', 'webm', 'mov', 'm4v', '3gp', 'ogg'], true);
            $isImage = str_starts_with($mime, 'image/');
            if (!$isVideo && !$isImage) {
                return response()->json(['success' => false, 'message' => 'รองรับเฉพาะไฟล์รูปภาพหรือวีดีโอเท่านั้น'], 422);
            }
            $maxBytes = $isVideo ? 8 * 1024 * 1024 : 5 * 1024 * 1024;
            if ($uploadedFile->getSize() > $maxBytes) {
                return response()->json([
                    'success' => false,
                    'message' => $isVideo ? 'ขนาดคลิปวีดีโอเกิน 8 MB กรุณาอัดคลิปให้สั้นลงครับ' : 'ขนาดรูปภาพเกิน 5 MB',
                ], 422);
            }
            $ext = strtolower($uploadedFile->getClientOriginalExtension() ?: ($isVideo ? 'mp4' : 'jpg'));
            if ($ext === 'jpeg') {
                $ext = 'jpg';
            }
            $filename = 'chat_' . time() . '_' . Str::lower(Str::random(8)) . '.' . $ext;
            $url = UploadedMedia::storeUploadedFile('chat/' . $filename, $uploadedFile);

            return response()->json([
                'success' => true,
                'url' => $url,
                'media_type' => $isVideo ? 'video' : 'image',
                'size_kb' => (int) ceil($uploadedFile->getSize() / 1024),
                'filename' => $filename,
            ]);
        }

        // 2. Base64 (from HTML5 Canvas image compressor or MediaRecorder video blob)
        if ($request->filled('image_base64')) {
            $base64 = trim((string) $request->input('image_base64'));
            $isVideo = str_starts_with(strtolower($base64), 'data:video/');
            $payloadPart = str_contains($base64, ',') ? substr($base64, strpos($base64, ',') + 1) : $base64;
            $decodedLen = strlen((string) base64_decode($payloadPart, true));
            $maxBytes = $isVideo ? 8 * 1024 * 1024 : 5 * 1024 * 1024;
            if ($decodedLen > $maxBytes) {
                return response()->json([
                    'success' => false,
                    'message' => $isVideo ? 'ขนาดคลิปวีดีโอเกิน 8 MB กรุณาอัดคลิปให้สั้นลงครับ' : 'ขนาดรูปภาพเกิน 5 MB',
                ], 422);
            }
            $url = UploadedMedia::storeBase64('chat', $base64, 'chat');
            if ($url) {
                return response()->json([
                    'success' => true,
                    'url' => $url,
                    'media_type' => $isVideo ? 'video' : 'image',
                    'size_kb' => (int) ceil($decodedLen / 1024),
                    'filename' => basename($url),
                ]);
            }
        }

        return response()->json(['success' => false, 'message' => 'ไม่พบไฟล์รูปภาพหรือวีดีโอ'], 422);
    }

    /**
     * Customer Rewards Screen (Loyalty points: 1 order = 1 pt, 5 pts = 1 free stick, review = +1 pt).
     */
    public function rewards(Request $request): View
    {
        $storeCtx = StorefrontHelper::resolveContext();
        $loyaltyConfig = StorefrontHelper::getLoyaltyConfig();

        $clientIp = $this->getClientIp($request);
        $deviceKey = $this->resolveCustomerDeviceKey($request);
        $ipProfile = $this->getSavedCustomerProfileByIp($clientIp, $deviceKey);
        $queryPhone = trim((string) $request->query('phone', ''));

        $phone = $queryPhone !== ''
            ? $queryPhone
            : (($ipProfile['customer_phone'] ?? '') !== ''
                ? $ipProfile['customer_phone']
                : session('customer_phone', '089-123-4567'));

        $cleanPhone = preg_replace('/[^0-9]/', '', $phone);
        if (empty($cleanPhone)) {
            $phone = '089-123-4567';
        }

        if ($phone !== '089-123-4567') {
            session(['customer_phone' => $phone]);
            if ($queryPhone !== '') {
                $this->saveCustomerProfileByIp($clientIp, ['customer_phone' => $phone], $deviceKey);
            }
        }
        $hasIpSavedPhone = !empty($ipProfile['customer_phone']) || !empty($ipProfile['customer_name']) || ($queryPhone !== '' && $queryPhone !== '089-123-4567');

        $defaultMemberName = !empty($ipProfile['customer_name'])
            ? $ipProfile['customer_name']
            : ('สมาชิก ' . $storeCtx['short_name']);

        $reward = CustomerReward::firstOrCreate(
            ['customer_phone' => $phone],
            [
                'customer_name' => $defaultMemberName,
                'points' => 3, // Friendly initial points for demonstration
                'total_stamps' => 3,
                'free_skewers_redeemed' => 0,
            ]
        );

        // Sync saved real customer name onto placeholder reward profile automatically
        if (!empty($ipProfile['customer_name'])) {
            $placeholders = ['ลูกค้า', 'ลูกค้าออนไลน์', 'ลูกค้าประจำหม่าล่าสตรีท', ''];
            $curName = trim((string) $reward->customer_name);
            if (in_array($curName, $placeholders, true) || str_starts_with($curName, 'สมาชิก ')) {
                $reward->customer_name = $ipProfile['customer_name'];
                $reward->save();
            }
        }

        $vouchers = RewardRedemption::where('customer_phone', $phone)
            ->latest('id')
            ->get();

        $reviews = CustomerReview::latest('id')->take(20)->get();

        // Seed store-appropriate sample reviews if empty
        if ($reviews->isEmpty()) {
            if ($storeCtx['is_cloned']) {
                $sampleReviews = [
                    [
                        'customer_name' => 'คุณณัฐดนัย (สมาชิกประจำ)',
                        'customer_phone' => '081-xxx-5678',
                        'order_no' => 'TR-ONL-001',
                        'rating' => 5,
                        'favorite_dishes' => 'เอสเปรสโซ่เย็น, มัทฉะลาเต้, ฮันนี่โทสต์',
                        'comment' => 'กาแฟหอมเข้มลงตัวมากครับ ปรับความหวานได้ตามใจ สั่งล่วงหน้ามารับหน้าร้านสะดวกสุดๆ ได้แต้มสะสมเป็นส่วนลดด้วย!',
                        'image_url' => asset('assets/trust/coffee-espresso.jpg'),
                        'bonus_points' => 1,
                    ],
                    [
                        'customer_name' => 'คุณพิมพ์ชนก',
                        'customer_phone' => '089-xxx-9912',
                        'order_no' => 'TR-ONL-002',
                        'rating' => 5,
                        'favorite_dishes' => 'ลาเต้เย็น, สปาเก็ตตี้คาโบนาร่า',
                        'comment' => 'ลาเต้นุ่มละมุนมากค่ะ บรรยากาศร้านดี เมนูอาหารและขนมอร่อยทุกอย่าง มีแต้ม 1 แต้มก็ใช้ลด ฿5 ได้เลย คุ้มมาก',
                        'image_url' => asset('assets/trust/coffee-latte.jpg'),
                        'bonus_points' => 1,
                    ],
                    [
                        'customer_name' => 'คุณภัทรพล',
                        'customer_phone' => '092-xxx-4321',
                        'order_no' => 'TR-ONL-003',
                        'rating' => 5,
                        'favorite_dishes' => 'ยูซุน้ำผึ้งโซดา, ช็อกโกแลตเข้มข้น',
                        'comment' => 'ยูซุโซดาสดชื่นมากครับ สั่งผ่านมือถือสะสมแต้มได้เรื่อยๆ ไม่จำกัดรอบ ประทับใจครับ ⭐⭐⭐⭐⭐',
                        'image_url' => asset('assets/trust/soda-yuzu.jpg'),
                        'bonus_points' => 1,
                    ],
                ];
            } else {
                $sampleReviews = [
                    [
                        'customer_name' => 'คุณพิมลภัส (ลูกค้าประจำ)',
                        'customer_phone' => '081-xxx-5678',
                        'order_no' => 'MS-ONL-20261110-001',
                        'rating' => 5,
                        'favorite_dishes' => 'หมูสามชั้น, เอ็นไก่, น้ำซุปหม่าล่าเข้มข้น',
                        'comment' => 'หม่าล่าอร่อยมากกก เผ็ดชาถึงใจ ย่างเตาถ่านหอมกรุ่น สั่งมากินกับเพื่อนทุกอาทิตย์เลยค่ะ ได้แต้มสะสมเป็นส่วนลดอีก คุ้มมาก!',
                        'image_url' => asset('assets/menu/pork-belly.jpg'),
                        'bonus_points' => 1,
                    ],
                    [
                        'customer_name' => 'คุณธนกฤต',
                        'customer_phone' => '089-xxx-9912',
                        'order_no' => 'MS-ONL-20261110-002',
                        'rating' => 5,
                        'favorite_dishes' => 'เนื้อริบอาย, เห็ดเข็มทองพันเบคอน',
                        'comment' => 'ซอสจุ่มเด็ดจริง เผ็ดชากำลังดี ไม้ใหญ่เครื่องแน่น สั่งออนไลน์มารับหน้าร้านสะดวกมาก ไม่ต้องรอคิวนาน',
                        'image_url' => asset('assets/menu/chicken-tendon.jpg'),
                        'bonus_points' => 1,
                    ],
                    [
                        'customer_name' => 'คุณนภัสสร',
                        'customer_phone' => '092-xxx-4321',
                        'order_no' => 'MS-ONL-20261109-005',
                        'rating' => 5,
                        'favorite_dishes' => 'เต้าหู้ชีส, ลูกชิ้นเอ็นเนื้อ',
                        'comment' => 'สะสมแต้มแลกส่วนลดได้จริง ยื่นคูปองหรือใส่โค้ดสั่งออนไลน์ได้เลย บริการดีประทับใจสุดๆ ค่ะ ⭐⭐⭐⭐⭐',
                        'image_url' => asset('assets/menu/cheese-tofu.jpg'),
                        'bonus_points' => 1,
                    ],
                ];
            }
            foreach ($sampleReviews as $s) {
                CustomerReview::create($s);
            }
            $reviews = CustomerReview::latest('id')->take(20)->get();
        }

        $recentOrders = Order::where('customer_phone', $phone)->orWhere('customer_phone', $cleanPhone)->latest('id')->take(5)->get();

        $isStoreAdmin = $this->isCurrentUserStoreAdmin();
        $hasAnonCol = Schema::hasColumn('customer_reviews', 'is_anonymous');
        $anonFallbackIds = json_decode((string) Setting::get('anonymous_review_ids_json', '[]'), true);
        $anonFallbackIds = is_array($anonFallbackIds) ? array_map('intval', $anonFallbackIds) : [];

        $reviews->transform(function (CustomerReview $rev) use ($isStoreAdmin, $hasAnonCol, $anonFallbackIds, $storeCtx) {
            $isAnon = $hasAnonCol
                ? (bool) $rev->is_anonymous
                : in_array((int) $rev->id, $anonFallbackIds, true);
            $rev->effective_is_anonymous = $isAnon;
            if (!empty($storeCtx['is_trust'])) {
                $stats = \App\Support\AvatarHelper::resolveCustomerStats((string) $rev->customer_phone);
                $rev->author_tier = $stats['tier'];
                $rev->author_avatar_url = (!$isAnon || $isStoreAdmin)
                    ? \App\Support\AvatarHelper::getPhoneAvatar((string) $rev->customer_phone)
                    : null;
            } else {
                $rev->author_tier = null;
                $rev->author_avatar_url = null;
            }
            if ($isAnon && $isStoreAdmin) {
                $rev->real_author_name = (string) $rev->customer_name;
                $rev->real_author_phone = (string) $rev->customer_phone;
            } elseif ($isAnon && !$isStoreAdmin) {
                // Never leak identity of anonymous reviewers to non-admin clients
                $rev->customer_name = 'ไม่ระบุตัวตน';
                $rev->customer_phone = '';
                $rev->real_author_name = null;
                $rev->real_author_phone = null;
                $rev->author_avatar_url = null;
            }
            return $rev;
        });

        $customerTier = !empty($storeCtx['is_trust'])
            ? \App\Support\AvatarHelper::resolveMemberTier($recentOrders->count() ?: (int) $reward->total_stamps, (int) $reward->total_stamps)
            : null;
        $customerAvatarUrl = !empty($storeCtx['is_trust'])
            ? ($this->getSavedCustomerProfileByIp($this->getClientIp($request), $this->resolveCustomerDeviceKey($request))['avatar_url']
                ?: \App\Support\AvatarHelper::getPhoneAvatar((string) $reward->customer_phone))
            : null;

        return view('online.rewards', compact(
            'reward',
            'vouchers',
            'reviews',
            'recentOrders',
            'phone',
            'hasIpSavedPhone',
            'storeCtx',
            'loyaltyConfig',
            'isStoreAdmin',
            'customerTier',
            'customerAvatarUrl'
        ));
    }

    /**
     * AJAX Lookup Customer Rewards by Phone & optional Name (synced with IP/device persistence).
     */
    public function lookupRewards(Request $request): JsonResponse
    {
        $storeCtx = StorefrontHelper::resolveContext();
        $validated = $request->validate([
            'phone' => 'required|string|max:50',
            'customer_name' => 'nullable|string|max:100',
            'device_key' => 'nullable|string|max:120',
        ]);
        $phone = trim($validated['phone']);
        $inputName = trim((string) ($validated['customer_name'] ?? ''));

        $clientIp = $this->getClientIp($request);
        $deviceKey = $this->resolveCustomerDeviceKey($request, $validated['device_key'] ?? null);
        $existingIpProfile = $this->getSavedCustomerProfileByIp($clientIp, $deviceKey);

        $defaultName = $inputName !== ''
            ? $inputName
            : (!empty($existingIpProfile['customer_name']) ? $existingIpProfile['customer_name'] : ('สมาชิก ' . $storeCtx['short_name']));

        $reward = CustomerReward::firstOrCreate(
            ['customer_phone' => $phone],
            ['customer_name' => $defaultName, 'points' => 0, 'total_stamps' => 0, 'free_skewers_redeemed' => 0]
        );

        if ($inputName !== '') {
            $reward->customer_name = $inputName;
            $reward->save();
        }

        session(['customer_phone' => $phone]);

        $ipPatch = ['customer_phone' => $phone];
        if ($inputName !== '') {
            $ipPatch['customer_name'] = $inputName;
        } elseif (!empty($reward->customer_name) && !str_starts_with((string) $reward->customer_name, 'สมาชิก ') && empty($existingIpProfile['customer_name'])) {
            $ipPatch['customer_name'] = $reward->customer_name;
        }
        $this->saveCustomerProfileByIp($clientIp, $ipPatch, $deviceKey);

        $vouchers = RewardRedemption::where('customer_phone', $phone)->latest('id')->get();

        $response = response()->json([
            'success' => true,
            'reward' => $reward,
            'vouchers' => $vouchers,
        ]);

        if ($deviceKey !== '') {
            $response->withCookie(cookie('mala_device_key', $deviceKey, 60 * 24 * 180, '/', null, false, false));
        }

        return $response;
    }

    /**
     * Check whether current authenticated user is Store Admin, Super Admin, or active cloned store owner.
     */
    protected function isCurrentUserStoreAdmin(): bool
    {
        $user = Auth::user();
        if (!$user) {
            return false;
        }
        $profile = LoginLandingResolver::resolveProfile($user, session('auth_user_profile'));
        $activeStore = \App\Services\TenantDatabaseManager::activeStore();
        $ownerEmail = strtolower(trim((string) ($activeStore?->store_admin_email ?? '')));
        $isStoreOwner = $ownerEmail !== '' && strtolower(trim((string) $user->email)) === $ownerEmail;
        return LoginLandingResolver::isAdmin($user, $profile) || LoginLandingResolver::isSuperAdmin($user) || $isStoreOwner;
    }

    /**
     * Upload a compressed review image strictly <= 500 KB persisted in Cloud DB (/media/reviews/...).
     */
    public function uploadReviewImage(Request $request): JsonResponse
    {
        $maxBytes = 500 * 1024; // 512,000 bytes (strictly 500 KB)

        if ($request->hasFile('image_file')) {
            $file = $request->file('image_file');
            if (!$file || !$file->isValid()) {
                return response()->json(['success' => false, 'message' => 'อัปโหลดรูปภาพไม่สำเร็จ กรุณาลองใหม่'], 422);
            }
            $mime = strtolower((string) ($file->getMimeType() ?: ''));
            if (!str_starts_with($mime, 'image/')) {
                return response()->json(['success' => false, 'message' => 'รองรับเฉพาะไฟล์รูปภาพเท่านั้น'], 422);
            }
            if ($file->getSize() > $maxBytes) {
                return response()->json(['success' => false, 'message' => 'รูปภาพรีวิวต้องมีขนาดไม่เกิน 500 KB'], 422);
            }
            $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
            if ($ext === 'jpeg') {
                $ext = 'jpg';
            }
            $filename = 'review_' . time() . '_' . Str::lower(Str::random(8)) . '.' . $ext;
            $url = UploadedMedia::storeUploadedFile('reviews/' . $filename, $file);
            return response()->json([
                'success' => true,
                'url' => $url,
                'size_kb' => (int) ceil($file->getSize() / 1024),
                'filename' => $filename,
            ]);
        }

        $base64 = trim((string) $request->input('image_base64', ''));
        if ($base64 === '') {
            return response()->json(['success' => false, 'message' => 'ไม่พบไฟล์รูปภาพรีวิว'], 422);
        }
        $raw = $base64;
        if (preg_match('/^data:image\/[a-zA-Z0-9\+\-\.]+;base64,/', $raw)) {
            $raw = substr($raw, strpos($raw, ',') + 1);
        }
        $decoded = base64_decode($raw, true);
        if ($decoded === false || strlen($decoded) < 20) {
            return response()->json(['success' => false, 'message' => 'ไฟล์รูปภาพไม่ถูกต้อง กรุณาอัปโหลดใหม่'], 422);
        }
        if (strlen($decoded) > $maxBytes) {
            return response()->json(['success' => false, 'message' => 'รูปภาพรีวิวต้องมีขนาดไม่เกิน 500 KB (ระบบจะบีบอัดให้อัตโนมัติ)'], 422);
        }
        $url = UploadedMedia::storeBase64('reviews', $base64, 'review');
        if (!$url) {
            return response()->json(['success' => false, 'message' => 'ไม่สามารถบันทึกรูปภาพรีวิวได้'], 422);
        }

        return response()->json([
            'success' => true,
            'url' => $url,
            'size_kb' => (int) ceil(strlen($decoded) / 1024),
            'filename' => basename($url),
        ]);
    }

    /**
     * Submit customer review and optionally award bonus points (controlled by Users tab toggle).
     */
    public function submitReview(Request $request): JsonResponse
    {
        $loyaltyConfig = StorefrontHelper::getLoyaltyConfig();
        $validated = $request->validate([
            'customer_name' => 'required|string|max:100',
            'customer_phone' => 'required|string|max:50',
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'required|string|max:1000',
            'favorite_dishes' => 'nullable|string|max:255',
            'image_url' => 'nullable|string|max:500',
            'image_base64' => 'nullable|string',
            'is_anonymous' => 'nullable|boolean',
            'order_no' => 'nullable|string|max:100',
            'device_key' => 'nullable|string|max:120',
        ]);

        $finalImageUrl = trim((string) ($validated['image_url'] ?? ''));
        $rawImageBase64 = trim((string) ($validated['image_base64'] ?? ''));
        if ($rawImageBase64 !== '') {
            $raw = $rawImageBase64;
            if (preg_match('/^data:image\/[a-zA-Z0-9\+\-\.]+;base64,/', $raw)) {
                $raw = substr($raw, strpos($raw, ',') + 1);
            }
            $decoded = base64_decode($raw, true);
            if ($decoded === false || strlen($decoded) < 20) {
                return response()->json(['success' => false, 'message' => 'ไฟล์รูปภาพไม่ถูกต้อง กรุณาอัปโหลดใหม่'], 422);
            }
            if (strlen($decoded) > 500 * 1024) {
                return response()->json(['success' => false, 'message' => 'รูปภาพรีวิวต้องมีขนาดไม่เกิน 500 KB'], 422);
            }
            $stored = UploadedMedia::storeBase64('reviews', $rawImageBase64, 'review');
            if ($stored) {
                $finalImageUrl = $stored;
            }
        }

        $isAnonymous = !empty($validated['is_anonymous']);
        $hasAnonCol = Schema::hasColumn('customer_reviews', 'is_anonymous');

        $phone = trim($validated['customer_phone']);
        $awardBonus = !empty($loyaltyConfig['enabled'])
            && !empty($loyaltyConfig['review_bonus_enabled'])
            && (int) $loyaltyConfig['review_bonus_points'] > 0;
        $bonusPoints = $awardBonus ? (int) $loyaltyConfig['review_bonus_points'] : 0;

        $createData = [
            'customer_name' => $validated['customer_name'],
            'customer_phone' => $phone,
            'rating' => (int) $validated['rating'],
            'comment' => $validated['comment'],
            'favorite_dishes' => $validated['favorite_dishes'] ?? null,
            'image_url' => $finalImageUrl !== '' ? $finalImageUrl : null,
            'order_no' => $validated['order_no'] ?? null,
            'bonus_points' => $bonusPoints,
        ];
        if ($hasAnonCol) {
            $createData['is_anonymous'] = $isAnonymous;
        }
        $review = CustomerReview::create($createData);

        if (!$hasAnonCol && $isAnonymous) {
            $anonIds = json_decode((string) Setting::get('anonymous_review_ids_json', '[]'), true);
            $anonIds = is_array($anonIds) ? array_map('intval', $anonIds) : [];
            if (!in_array((int) $review->id, $anonIds, true)) {
                $anonIds[] = (int) $review->id;
                Setting::set('anonymous_review_ids_json', json_encode(array_values($anonIds)), 'storefront');
            }
        }

        $reward = CustomerReward::firstOrCreate(
            ['customer_phone' => $phone],
            ['customer_name' => $validated['customer_name'], 'points' => 0, 'total_stamps' => 0, 'free_skewers_redeemed' => 0]
        );
        if ($bonusPoints > 0) {
            $reward->increment('points', $bonusPoints);
            $reward->increment('total_stamps', $bonusPoints);
        }
        if (!empty($validated['customer_name'])) {
            $reward->customer_name = $validated['customer_name'];
            $reward->save();
        }

        // Persist customer name + phone back to IP & device backup seamlessly
        $clientIp = $this->getClientIp($request);
        $deviceKey = $this->resolveCustomerDeviceKey($request, $validated['device_key'] ?? null);
        $this->saveCustomerProfileByIp($clientIp, [
            'customer_name' => $validated['customer_name'],
            'customer_phone' => $phone,
        ], $deviceKey);
        session(['customer_phone' => $phone]);

        $msg = $bonusPoints > 0
            ? "ขอบคุณสำหรับรีวิว! คุณได้รับแต้มสะสมเพิ่ม +{$bonusPoints} แต้มเรียบร้อยแล้ว"
            : 'ขอบคุณสำหรับรีวิวและความคิดเห็นของคุณ!';

        $reviewPayload = $review->toArray();
        $reviewPayload['is_anonymous'] = $isAnonymous;
        if ($isAnonymous && !$this->isCurrentUserStoreAdmin()) {
            $reviewPayload['customer_name'] = 'ไม่ระบุตัวตน';
            $reviewPayload['customer_phone'] = '';
        }

        return response()->json([
            'success' => true,
            'message' => $msg,
            'bonus_points' => $bonusPoints,
            'review' => $reviewPayload,
            'points' => $reward->points,
            'total_stamps' => $reward->total_stamps,
        ]);
    }

    /**
     * Redeem any flexible number of points (>= min, default 1 pt = 5 THB discount) into an active voucher.
     */
    public function redeemReward(Request $request): JsonResponse
    {
        $storeCtx = StorefrontHelper::resolveContext();
        $loyaltyConfig = StorefrontHelper::getLoyaltyConfig();

        if (empty($loyaltyConfig['enabled'])) {
            return response()->json([
                'success' => false,
                'message' => 'ขณะนี้ร้านค้าปิดใช้งานระบบแลกแต้มชั่วคราว',
            ], 422);
        }

        $validated = $request->validate([
            'phone' => 'required|string|max:50',
            'points_to_redeem' => 'nullable|integer|min:1',
        ]);

        $phone = trim($validated['phone']);
        $minPts = (int) $loyaltyConfig['min_points_to_redeem'];
        $maxLimit = (int) $loyaltyConfig['max_points_per_redeem'];
        $ptsToRedeem = (int) ($validated['points_to_redeem'] ?? $minPts);

        if ($ptsToRedeem < $minPts) {
            return response()->json([
                'success' => false,
                'message' => "ต้องใช้แต้มอย่างน้อย {$minPts} แต้มในการแลกส่วนลด",
            ], 422);
        }

        if ($maxLimit > 0 && $ptsToRedeem > $maxLimit) {
            return response()->json([
                'success' => false,
                'message' => "แลกได้สูงสุดครั้งละ {$maxLimit} แต้มตามเงื่อนไขร้าน",
            ], 422);
        }

        $reward = CustomerReward::where('customer_phone', $phone)->first();

        if (!$reward || $reward->points < $ptsToRedeem) {
            return response()->json([
                'success' => false,
                'message' => 'แต้มสะสมของคุณไม่เพียงพอ (มี ' . ($reward ? $reward->points : 0) . " แต้ม แต่ต้องการใช้ {$ptsToRedeem} แต้ม)",
            ], 422);
        }

        $discountBaht = round($ptsToRedeem * $loyaltyConfig['point_value_baht'], 2);

        $reward->decrement('points', $ptsToRedeem);
        $reward->increment('free_skewers_redeemed', 1);

        $voucherCode = 'PTS-' . strtoupper(Str::random(6));
        $rewardTitle = 'ส่วนลด ฿' . number_format($discountBaht, 0) . " (ใช้ {$ptsToRedeem} แต้ม • {$storeCtx['short_name']})";

        $createData = [
            'customer_phone' => $phone,
            'voucher_code' => $voucherCode,
            'reward_title' => $rewardTitle,
            'points_spent' => $ptsToRedeem,
            'status' => 'active',
            'expires_at' => Carbon::now()->addDays(30),
        ];
        if (Schema::hasColumn('reward_redemptions', 'discount_amount')) {
            $createData['discount_amount'] = $discountBaht;
        }

        $redemption = RewardRedemption::create($createData);

        return response()->json([
            'success' => true,
            'message' => "แลกแต้มสำเร็จ! รับคูปองส่วนลด ฿" . number_format($discountBaht, 0) . " รหัส: {$voucherCode}",
            'voucher' => $redemption,
            'discount_amount' => $discountBaht,
            'points_spent' => $ptsToRedeem,
            'new_points' => $reward->points,
        ]);
    }

    /**
     * Grab Food Live Order Tracking View.
     */
    public function track(string $order_no): View
    {
        $storeCtx = StorefrontHelper::resolveContext();
        $order = Order::with('items')->where('order_no', $order_no)->firstOrFail();
        return view('online.track', compact('order', 'storeCtx'));
    }

    /**
     * Live JSON status endpoint for AJAX poll in Grab tracker.
     */
    public function statusJson(string $order_no): JsonResponse
    {
        $storeCtx = StorefrontHelper::resolveContext();
        $order = Order::where('order_no', $order_no)->firstOrFail();

        return response()->json([
            'status' => $order->status,
            'queue_number' => $order->queue_number,
            'rider_status' => $order->rider_status ?? null,
            'rider_name' => $order->rider_name ?? null,
            'rider_lat' => $order->rider_lat !== null ? (float) $order->rider_lat : null,
            'rider_lng' => $order->rider_lng !== null ? (float) $order->rider_lng : null,
            'delivery_lat' => $order->delivery_lat !== null ? (float) $order->delivery_lat : null,
            'delivery_lng' => $order->delivery_lng !== null ? (float) $order->delivery_lng : null,
            'delivery_distance_km' => $order->delivery_distance_km !== null ? (float) $order->delivery_distance_km : null,
            'delivery_fee' => round((float) ($order->delivery_fee ?? 0), 2),
            'store_lat' => (float) ($storeCtx['store_lat'] ?? StorefrontHelper::TRUST_DEFAULT_LAT),
            'store_lng' => (float) ($storeCtx['store_lng'] ?? StorefrontHelper::TRUST_DEFAULT_LNG),
            'pod_photo_url' => $order->pod_photo_url ?? null,
            'pod_mode' => $order->pod_mode ?? null,
            'is_cod' => (bool) ($order->is_cod ?? false),
            'updated_at' => $order->updated_at->toTimeString(),
        ]);
    }

    /**
     * Update active Online Hero Banner image and position.
     */
    private function heroBannerPrefix(Request $request): string
    {
        return $request->input('scope') === 'pos' ? 'pos_hero_banner' : 'online_hero_banner';
    }

    public function updateHeroBanner(Request $request): JsonResponse
    {
        $prefix = $this->heroBannerPrefix($request);
        $isPos = $prefix === 'pos_hero_banner';

        $validated = $request->validate([
            'image_url' => $isPos ? 'nullable|string' : 'required|string',
            'pos_x' => 'nullable|numeric|min:0|max:100',
            'pos_y' => 'nullable|numeric|min:0|max:100',
            'scale' => 'nullable|numeric|min:0.5|max:3',
        ]);

        $imageUrl = trim((string) ($validated['image_url'] ?? ''));
        $position = [
            'x' => isset($validated['pos_x']) ? round((float) $validated['pos_x'], 1) : 50,
            'y' => isset($validated['pos_y']) ? round((float) $validated['pos_y'], 1) : 50,
            'scale' => isset($validated['scale']) ? round((float) $validated['scale'], 2) : 1.0,
        ];

        Setting::set("{$prefix}_image", $imageUrl, 'storefront');
        Setting::set("{$prefix}_position", json_encode($position), 'storefront');

        // Update history
        $history = json_decode(Setting::get("{$prefix}_history", '[]'), true) ?: [];
        if (!$isPos) {
            $defaultHeroImage = asset('assets/online/hero-banner-ref.png');
            if (!in_array($defaultHeroImage, $history)) {
                $history[] = $defaultHeroImage;
            }
        }
        if ($imageUrl !== '') {
            if (!in_array($imageUrl, $history)) {
                array_unshift($history, $imageUrl);
            } else {
                $history = array_values(array_diff($history, [$imageUrl]));
                array_unshift($history, $imageUrl);
            }
        }
        $history = array_slice($history, 0, 24);
        Setting::set("{$prefix}_history", json_encode($history), 'storefront');

        // Keep active base64 backup in sync with the chosen image
        $historyB64 = json_decode(Setting::get("{$prefix}_history_b64", '{}'), true) ?: [];
        if ($imageUrl === '') {
            Setting::set("{$prefix}_base64", '', 'storefront');
        } elseif (str_starts_with($imageUrl, 'data:image/')) {
            Setting::set("{$prefix}_base64", $imageUrl, 'storefront');
        } elseif (!empty($historyB64[$imageUrl])) {
            Setting::set("{$prefix}_base64", $historyB64[$imageUrl], 'storefront');
        }

        return response()->json([
            'success' => true,
            'message' => $imageUrl === '' ? 'ลบภาพปกหน้าร้านเรียบร้อยแล้ว' : 'บันทึกภาพปกหน้าร้านและตำแหน่งแสดงผลเรียบร้อยแล้ว 🔥',
            'image_url' => $imageUrl,
            'position' => $position,
            'history' => $history,
        ]);
    }

    /**
     * Upload and canvas-compress a new Online Hero Banner image, converting to URL immediately.
     */
    public function uploadHeroBannerImage(Request $request): JsonResponse
    {
        $prefix = $this->heroBannerPrefix($request);
        $isPos = $prefix === 'pos_hero_banner';
        $destDir = public_path('uploads/hero');
        if (!file_exists($destDir)) {
            mkdir($destDir, 0755, true);
        }

        $imageUrl = null;

        // Process client canvas-compressed base64 or file upload
        if ($request->filled('image_base64')) {
            $base64 = $request->input('image_base64');
            $ext = 'jpg';
            if (preg_match('/^data:image\/(\w+);base64,/', $base64, $matches)) {
                $ext = strtolower($matches[1]);
                if ($ext === 'jpeg') $ext = 'jpg';
                $base64 = substr($base64, strpos($base64, ',') + 1);
            }
            $decoded = base64_decode($base64);
            if ($decoded !== false && strlen($decoded) > 50) {
                $filename = 'hero_' . time() . '_' . Str::random(6) . '.' . $ext;
                file_put_contents($destDir . '/' . $filename, $decoded);
                $imageUrl = asset('uploads/hero/' . $filename);
            }
        } elseif ($request->hasFile('image_file')) {
            $file = $request->file('image_file');
            if ($file->isValid()) {
                $ext = strtolower($file->getClientOriginalExtension()) ?: 'jpg';
                if ($ext === 'jpeg') $ext = 'jpg';
                $filename = 'hero_' . time() . '_' . Str::random(6) . '.' . $ext;
                $file->move($destDir, $filename);
                $imageUrl = asset('uploads/hero/' . $filename);
            }
        }

        if (!$imageUrl) {
            return response()->json([
                'success' => false,
                'message' => 'ไม่พบไฟล์ภาพหรือการประมวลผลล้มเหลว กรุณาลองใหม่อีกครั้ง',
            ], 422);
        }

        // Persist immediately as active and save base64 backup in DB (survives ephemeral container deploys)
        Setting::set("{$prefix}_image", $imageUrl, 'storefront');
        $rawBase64 = $request->input('image_base64');
        if (!$rawBase64 && $imageUrl && str_contains($imageUrl, '/uploads/hero/')) {
            $savedPath = public_path('uploads/hero/' . basename(parse_url($imageUrl, PHP_URL_PATH)));
            if (file_exists($savedPath)) {
                $mime = mime_content_type($savedPath) ?: 'image/jpeg';
                $rawBase64 = 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($savedPath));
            }
        }
        if ($rawBase64) {
            Setting::set("{$prefix}_base64", $rawBase64, 'storefront');
            $historyB64 = json_decode(Setting::get("{$prefix}_history_b64", '{}'), true) ?: [];
            $historyB64[$imageUrl] = $rawBase64;
            // Keep most recent 12 base64 entries in DB
            if (count($historyB64) > 12) {
                $historyB64 = array_slice($historyB64, -12, 12, true);
            }
            Setting::set("{$prefix}_history_b64", json_encode($historyB64), 'storefront');
        }

        // Add to history
        $history = json_decode(Setting::get("{$prefix}_history", '[]'), true) ?: [];
        if (!$isPos) {
            $defaultHeroImage = asset('assets/online/hero-banner-ref.png');
            if (!in_array($defaultHeroImage, $history)) {
                $history[] = $defaultHeroImage;
            }
        }
        if (!in_array($imageUrl, $history)) {
            array_unshift($history, $imageUrl);
        }
        $history = array_slice($history, 0, 24);
        Setting::set("{$prefix}_history", json_encode($history), 'storefront');

        return response()->json([
            'success' => true,
            'message' => 'อัปโหลดและแปลงภาพปกเป็น URL สำเร็จแล้ว',
            'url' => $imageUrl,
            'history' => $history,
        ]);
    }

    /**
     * Delete an image from hero banner history.
     */
    public function deleteHeroBannerHistory(Request $request): JsonResponse
    {
        $prefix = $this->heroBannerPrefix($request);
        $isPos = $prefix === 'pos_hero_banner';
        $imageUrl = trim((string) $request->input('image_url'));
        if (empty($imageUrl)) {
            return response()->json(['success' => false, 'message' => 'กรุณาระบุ URL ภาพ'], 422);
        }

        $defaultHeroImage = $isPos ? '' : asset('assets/online/hero-banner-ref.png');
        if (!$isPos && str_contains($imageUrl, 'hero-banner-ref.png')) {
            return response()->json(['success' => false, 'message' => 'ภาพปกเริ่มต้นของระบบไม่สามารถลบได้'], 422);
        }

        $history = json_decode(Setting::get("{$prefix}_history", '[]'), true) ?: [];
        $history = array_values(array_filter($history, fn ($url) => trim($url) !== $imageUrl));
        if (!$isPos && empty($history)) {
            $history = [$defaultHeroImage];
        }
        Setting::set("{$prefix}_history", json_encode($history), 'storefront');

        $historyB64 = json_decode(Setting::get("{$prefix}_history_b64", '{}'), true) ?: [];
        if (isset($historyB64[$imageUrl])) {
            unset($historyB64[$imageUrl]);
            Setting::set("{$prefix}_history_b64", json_encode($historyB64), 'storefront');
        }

        // If active image was deleted, fallback to default
        $currentActive = Setting::get("{$prefix}_image");
        $newActive = $currentActive;
        if ($currentActive === $imageUrl) {
            $newActive = $history[0] ?? $defaultHeroImage;
            Setting::set("{$prefix}_image", $newActive, 'storefront');
            Setting::set("{$prefix}_base64", $historyB64[$newActive] ?? '', 'storefront');
        }

        // Try deleting file if stored in uploads/hero
        if (str_contains($imageUrl, '/uploads/hero/')) {
            $filename = basename(parse_url($imageUrl, PHP_URL_PATH));
            $path = public_path('uploads/hero/' . $filename);
            if (file_exists($path)) {
                @unlink($path);
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'ลบภาพปกออกจากประวัติเรียบร้อยแล้ว',
            'active_image' => $newActive,
            'history' => $history,
        ]);
    }

    /**
     * Update storefront Profile / Logo image and focal position.
     */
    public function updateProfileLogo(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'image_url' => 'required|string|max:1000',
            'pos_x' => 'nullable|numeric|min:0|max:100',
            'pos_y' => 'nullable|numeric|min:0|max:100',
            'scale' => 'nullable|numeric|min:0.5|max:3',
        ]);

        $imageUrl = trim($validated['image_url']);
        $position = [
            'x' => isset($validated['pos_x']) ? round((float) $validated['pos_x'], 1) : 50,
            'y' => isset($validated['pos_y']) ? round((float) $validated['pos_y'], 1) : 50,
            'scale' => isset($validated['scale']) ? round((float) $validated['scale'], 2) : 1.0,
        ];

        Setting::set('online_profile_logo_image', $imageUrl, 'storefront');
        Setting::set('online_profile_logo_position', json_encode($position), 'storefront');

        // Update history
        $history = json_decode(Setting::get('online_profile_logo_history', '[]'), true) ?: [];
        $defaultLogo = asset('assets/brand/logo-card.png');
        if (!in_array($defaultLogo, $history)) {
            $history[] = $defaultLogo;
        }
        if (!in_array($imageUrl, $history)) {
            array_unshift($history, $imageUrl);
        } else {
            $history = array_values(array_diff($history, [$imageUrl]));
            array_unshift($history, $imageUrl);
        }
        $history = array_slice($history, 0, 24);
        Setting::set('online_profile_logo_history', json_encode($history), 'storefront');

        return response()->json([
            'success' => true,
            'message' => 'บันทึกรูปโปรไฟล์และตำแหน่งแสดงผลเรียบร้อยแล้ว 🔥',
            'image_url' => $imageUrl,
            'position' => $position,
            'history' => $history,
        ]);
    }

    /**
     * Upload and canvas-compress a new Online Profile / Logo image, converting to URL immediately.
     */
    public function uploadProfileLogoImage(Request $request): JsonResponse
    {
        $destDir = public_path('uploads/logo');
        if (!file_exists($destDir)) {
            mkdir($destDir, 0755, true);
        }

        $imageUrl = null;

        if ($request->filled('image_base64')) {
            $base64 = $request->input('image_base64');
            $ext = 'png';
            if (preg_match('/^data:image\/(\w+);base64,/', $base64, $matches)) {
                $ext = strtolower($matches[1]);
                if ($ext === 'jpeg') $ext = 'jpg';
                $base64 = substr($base64, strpos($base64, ',') + 1);
            }
            $decoded = base64_decode($base64);
            if ($decoded !== false && strlen($decoded) > 50) {
                $filename = 'logo_' . time() . '_' . Str::random(6) . '.' . $ext;
                file_put_contents($destDir . '/' . $filename, $decoded);
                $imageUrl = asset('uploads/logo/' . $filename);
            }
        } elseif ($request->hasFile('image_file')) {
            $file = $request->file('image_file');
            if ($file->isValid()) {
                $ext = strtolower($file->getClientOriginalExtension()) ?: 'png';
                if ($ext === 'jpeg') $ext = 'jpg';
                $filename = 'logo_' . time() . '_' . Str::random(6) . '.' . $ext;
                $file->move($destDir, $filename);
                $imageUrl = asset('uploads/logo/' . $filename);
            }
        }

        if (!$imageUrl) {
            return response()->json([
                'success' => false,
                'message' => 'ไม่พบไฟล์ภาพหรือการประมวลผลล้มเหลว กรุณาลองใหม่อีกครั้ง',
            ], 422);
        }

        // Persist immediately as active and save base64 backup
        Setting::set('online_profile_logo_image', $imageUrl, 'storefront');
        if ($request->filled('image_base64')) {
            Setting::set('online_profile_logo_base64', $request->input('image_base64'), 'storefront');
        }

        $history = json_decode(Setting::get('online_profile_logo_history', '[]'), true) ?: [];
        $defaultLogo = asset('assets/brand/logo-card.png');
        if (!in_array($defaultLogo, $history)) {
            $history[] = $defaultLogo;
        }
        if (!in_array($imageUrl, $history)) {
            array_unshift($history, $imageUrl);
        }
        $history = array_slice($history, 0, 24);
        Setting::set('online_profile_logo_history', json_encode($history), 'storefront');

        return response()->json([
            'success' => true,
            'message' => 'อัปโหลดและแปลงรูปโปรไฟล์เป็น URL สำเร็จแล้ว',
            'url' => $imageUrl,
            'history' => $history,
        ]);
    }

    /**
     * Delete an image from profile logo history.
     */
    public function deleteProfileLogoHistory(Request $request): JsonResponse
    {
        $imageUrl = trim((string) $request->input('image_url'));
        if (empty($imageUrl)) {
            return response()->json(['success' => false, 'message' => 'กรุณาระบุ URL ภาพ'], 422);
        }

        $defaultLogo = asset('assets/brand/logo-card.png');
        if (str_contains($imageUrl, 'logo-card.png')) {
            return response()->json(['success' => false, 'message' => 'รูปโปรไฟล์เริ่มต้นของระบบไม่สามารถลบได้'], 422);
        }

        $history = json_decode(Setting::get('online_profile_logo_history', '[]'), true) ?: [];
        $history = array_values(array_filter($history, fn ($url) => trim($url) !== $imageUrl));
        if (empty($history)) {
            $history = [$defaultLogo];
        }
        Setting::set('online_profile_logo_history', json_encode($history), 'storefront');

        $currentActive = Setting::get('online_profile_logo_image');
        $newActive = $currentActive;
        if ($currentActive === $imageUrl) {
            $newActive = $history[0] ?? $defaultLogo;
            Setting::set('online_profile_logo_image', $newActive, 'storefront');
        }

        if (str_contains($imageUrl, '/uploads/logo/')) {
            $filename = basename(parse_url($imageUrl, PHP_URL_PATH));
            $path = public_path('uploads/logo/' . $filename);
            if (file_exists($path)) {
                @unlink($path);
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'ลบรูปโปรไฟล์ออกจากประวัติเรียบร้อยแล้ว',
            'active_image' => $newActive,
            'history' => $history,
        ]);
    }

    /**
     * Toggle storefront promotion voucher banner visibility.
     */
    public function togglePromoBanner(Request $request): JsonResponse
    {
        $show = $request->has('show') ? $request->boolean('show') : (Setting::get('online_show_promo_banner', '1') === '0');
        Setting::set('online_show_promo_banner', $show ? '1' : '0', 'storefront');

        return response()->json([
            'success' => true,
            'message' => $show ? 'เปิดการแสดงแถบโปรโมชั่นแล้ว' : 'ปิดการแสดงแถบโปรโมชั่นแล้ว',
            'show' => $show,
        ]);
    }

    /**
     * Toggle storefront loyalty stamp banner visibility.
     */
    public function toggleLoyaltyBanner(Request $request): JsonResponse
    {
        $show = $request->has('show') ? $request->boolean('show') : (Setting::get('online_show_loyalty_banner', '1') === '0');
        Setting::set('online_show_loyalty_banner', $show ? '1' : '0', 'storefront');

        return response()->json([
            'success' => true,
            'message' => $show ? 'เปิดการแสดงแถบสะสมแต้มแล้ว' : 'ปิดการแสดงแถบสะสมแต้มแล้ว',
            'show' => $show,
        ]);
    }

    /**
     * Get Iconic Avatar library state, current customer avatar/tier, and shuffle allowance (TRUST. only).
     */
    public function getAvatarState(Request $request): JsonResponse
    {
        $ctx = StorefrontHelper::resolveContext();
        if (!\App\Support\AvatarHelper::isEnabledForContext($ctx)) {
            return response()->json(['success' => true, 'enabled' => false]);
        }

        $ip = $this->getClientIp($request);
        $deviceKey = $this->resolveCustomerDeviceKey($request);
        $profile = $this->getSavedCustomerProfileByIp($ip, $deviceKey);
        $stats = \App\Support\AvatarHelper::resolveCustomerStats($profile['customer_phone'] ?: session('customer_phone', ''));
        $cfg = \App\Support\AvatarHelper::getLibraryConfig();

        $visible = array_map(function ($av) use ($stats) {
            $av['unlocked'] = \App\Support\AvatarHelper::isAvatarUnlocked($av, $stats['points'], $stats['total_orders']);
            return $av;
        }, $cfg['visible_avatars']);

        $all = array_map(function ($av) use ($stats) {
            $av['unlocked'] = \App\Support\AvatarHelper::isAvatarUnlocked($av, $stats['points'], $stats['total_orders']);
            return $av;
        }, $cfg['avatars']);

        $usedShuffles = max(0, (int) ($profile['avatar_shuffle_count'] ?? 0));
        $remaining = max(0, \App\Support\AvatarHelper::MAX_SHUFFLES - $usedShuffles);

        return response()->json([
            'success' => true,
            'enabled' => true,
            'config' => array_merge($cfg, [
                'visible_avatars' => $visible,
                'avatars' => $this->isCurrentUserStoreAdmin() ? $all : $visible,
            ]),
            'profile' => [
                'customer_name' => $profile['customer_name'] ?? '',
                'customer_phone' => $profile['customer_phone'] ?? '',
                'avatar_url' => $profile['avatar_url'] ?? '',
                'avatar_is_custom' => !empty($profile['avatar_is_custom']),
                'avatar_label' => $profile['avatar_label'] ?? '',
                'avatar_shuffle_count' => $usedShuffles,
                'shuffle_remaining' => $remaining,
            ],
            'stats' => $stats,
        ])->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }

    /**
     * Save customer chosen iconic avatar or custom uploaded avatar (<= 300 KB) + optional nickname.
     */
    public function selectCustomerAvatar(Request $request): JsonResponse
    {
        $ctx = StorefrontHelper::resolveContext();
        if (!\App\Support\AvatarHelper::isEnabledForContext($ctx)) {
            return response()->json(['success' => false, 'message' => 'ระบบอวาตาร์เปิดใช้งานเฉพาะร้าน TRUST.'], 403);
        }

        $validated = $request->validate([
            'avatar_id' => 'nullable|string|max:80',
            'custom_avatar_base64' => 'nullable|string',
            'customer_name' => 'nullable|string|max:80',
            'device_key' => 'nullable|string|max:120',
        ]);

        $ip = $this->getClientIp($request);
        $deviceKey = $this->resolveCustomerDeviceKey($request, $validated['device_key'] ?? null);
        $existing = $this->getSavedCustomerProfileByIp($ip, $deviceKey);
        $phone = $existing['customer_phone'] ?: session('customer_phone', '');
        $stats = \App\Support\AvatarHelper::resolveCustomerStats($phone);
        $cfg = \App\Support\AvatarHelper::getLibraryConfig();

        $chosenUrl = '';
        $chosenLabel = '';
        $isCustom = false;

        if (!empty($validated['custom_avatar_base64'])) {
            if (empty($cfg['allow_customer_upload'])) {
                return response()->json(['success' => false, 'message' => 'ร้านค้าปิดการอัปโหลดรูปส่วนตัวชั่วคราว'], 403);
            }
            $stored = \App\Support\AvatarHelper::decodeAndStore300KB($validated['custom_avatar_base64'], 'cust_av');
            if (!$stored['ok']) {
                return response()->json(['success' => false, 'message' => $stored['message']], 422);
            }
            $chosenUrl = $stored['url'];
            $chosenLabel = 'รูปส่วนตัว';
            $isCustom = true;
        } else {
            $aid = trim((string) ($validated['avatar_id'] ?? ''));
            $found = null;
            foreach ($cfg['visible_avatars'] as $av) {
                if (($av['id'] ?? '') === $aid) {
                    $found = $av;
                    break;
                }
            }
            if (!$found) {
                return response()->json(['success' => false, 'message' => 'ไม่พบภาพไอคอนนิกที่เลือก'], 404);
            }
            if (!\App\Support\AvatarHelper::isAvatarUnlocked($found, $stats['points'], $stats['total_orders'])) {
                $reqTxt = $found['unlock_type'] === 'points'
                    ? "ต้องมีแต้มสะสมอย่างน้อย {$found['unlock_value']} แต้ม"
                    : "ต้องสั่งซื้ออย่างน้อย {$found['unlock_value']} ออร์เดอร์";
                return response()->json(['success' => false, 'message' => "อวาตาร์นี้ยังล็อกอยู่ ({$reqTxt})"], 422);
            }
            $chosenUrl = $found['url'];
            $chosenLabel = $found['label'];
            $isCustom = false;
        }

        $patch = [
            'avatar_url' => $chosenUrl,
            'avatar_is_custom' => $isCustom,
            'avatar_label' => $chosenLabel,
        ];
        if (array_key_exists('customer_name', $validated) && trim((string) $validated['customer_name']) !== '') {
            $patch['customer_name'] = trim((string) $validated['customer_name']);
        }
        $saved = $this->saveCustomerProfileByIp($ip, $patch, $deviceKey);

        if ($saved['customer_phone'] !== '') {
            \App\Support\AvatarHelper::bindPhoneAvatar($saved['customer_phone'], $chosenUrl, $isCustom);
        }
        if ($isCustom) {
            \App\Support\AvatarHelper::recordCustomerCustomAvatar([
                'ip' => $ip,
                'device_key' => $deviceKey,
                'customer_name' => $saved['customer_name'] ?: 'ลูกค้า',
                'customer_phone' => $saved['customer_phone'] ?: '',
                'avatar_url' => $chosenUrl,
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'บันทึกภาพโปรไฟล์เรียบร้อยแล้ว',
            'profile' => array_merge($saved, [
                'shuffle_remaining' => max(0, \App\Support\AvatarHelper::MAX_SHUFFLES - (int) ($saved['avatar_shuffle_count'] ?? 0)),
            ]),
            'stats' => $stats,
        ]);
    }

    /**
     * Lucky Shuffle endpoint strictly limited to 2 shuffles per customer IP/device!
     */
    public function shuffleCustomerAvatar(Request $request): JsonResponse
    {
        $ctx = StorefrontHelper::resolveContext();
        if (!\App\Support\AvatarHelper::isEnabledForContext($ctx)) {
            return response()->json(['success' => false, 'message' => 'ระบบอวาตาร์เปิดใช้งานเฉพาะร้าน TRUST.'], 403);
        }

        $ip = $this->getClientIp($request);
        $deviceKey = $this->resolveCustomerDeviceKey($request, $request->input('device_key'));
        $existing = $this->getSavedCustomerProfileByIp($ip, $deviceKey);
        $used = max(0, (int) ($existing['avatar_shuffle_count'] ?? 0));

        if ($used >= \App\Support\AvatarHelper::MAX_SHUFFLES) {
            return response()->json([
                'success' => false,
                'message' => 'คุณสุ่มครบ 2 ครั้งแล้ว สามารถแตะเลือกภาพเองได้ตามใจชอบ',
                'shuffle_remaining' => 0,
            ], 422);
        }

        $phone = $existing['customer_phone'] ?: session('customer_phone', '');
        $stats = \App\Support\AvatarHelper::resolveCustomerStats($phone);
        $cfg = \App\Support\AvatarHelper::getLibraryConfig();

        $unlocked = array_values(array_filter(
            $cfg['visible_avatars'],
            fn ($av) => \App\Support\AvatarHelper::isAvatarUnlocked($av, $stats['points'], $stats['total_orders'])
        ));
        if (empty($unlocked)) {
            return response()->json(['success' => false, 'message' => 'ยังไม่มีภาพไอคอนนิกที่ปลดล็อกให้สุ่ม'], 422);
        }

        $currentUrl = (string) ($request->input('current_url') ?: ($existing['avatar_url'] ?? ''));
        $pool = array_values(array_filter($unlocked, fn ($av) => ($av['url'] ?? '') !== $currentUrl));
        if (empty($pool)) {
            $pool = $unlocked;
        }
        $picked = $pool[random_int(0, count($pool) - 1)];

        $newUsed = $used + 1;
        $this->saveCustomerProfileByIp($ip, [
            'avatar_shuffle_count' => $newUsed,
        ], $deviceKey);

        return response()->json([
            'success' => true,
            'picked' => $picked,
            'shuffle_count' => $newUsed,
            'shuffle_remaining' => max(0, \App\Support\AvatarHelper::MAX_SHUFFLES - $newUsed),
        ]);
    }

    /**
     * Admin: Upload an iconic avatar into store library (unlimited count, strictly <= 300 KB).
     */
    public function adminUploadAvatar(Request $request): JsonResponse
    {
        if ($denied = $this->authorizeStoreAdmin('กรุณาเข้าสู่ระบบแอดมินก่อน', 'เฉพาะแอดมินเท่านั้น')) {
            return $denied;
        }
        $validated = $request->validate([
            'image_base64' => 'required|string',
            'label' => 'nullable|string|max:60',
            'category' => 'nullable|string|max:40',
            'unlock_type' => 'nullable|in:free,points,orders',
            'unlock_value' => 'nullable|integer|min:0|max:10000',
            'is_default' => 'nullable|boolean',
            'is_pinned' => 'nullable|boolean',
        ]);

        $stored = \App\Support\AvatarHelper::decodeAndStore300KB($validated['image_base64'], 'iconic');
        if (!$stored['ok']) {
            return response()->json(['success' => false, 'message' => $stored['message']], 422);
        }

        $cfg = \App\Support\AvatarHelper::getLibraryConfig();
        $list = $cfg['avatars'];
        $makeDefault = !empty($validated['is_default']);
        if ($makeDefault) {
            foreach ($list as &$row) {
                $row['is_default'] = false;
            }
            unset($row);
        }
        $newAvatar = \App\Support\AvatarHelper::normalizeAvatar([
            'id' => 'av_' . strtolower(Str::random(10)),
            'label' => trim((string) ($validated['label'] ?? 'Iconic')) ?: 'Iconic',
            'category' => trim((string) ($validated['category'] ?? 'คาเฟ่')) ?: 'คาเฟ่',
            'url' => $stored['url'],
            'unlock_type' => $validated['unlock_type'] ?? 'free',
            'unlock_value' => (int) ($validated['unlock_value'] ?? 0),
            'is_default' => $makeDefault,
            'is_pinned' => !empty($validated['is_pinned']),
            'is_hidden' => false,
            'is_starter' => false,
        ]);
        array_unshift($list, $newAvatar);
        \App\Support\AvatarHelper::saveLibraryAvatars($list);

        return response()->json([
            'success' => true,
            'message' => 'เพิ่มภาพไอคอนนิกเรียบร้อยแล้ว',
            'avatar' => $newAvatar,
            'size_kb' => $stored['size_kb'],
            'config' => \App\Support\AvatarHelper::getLibraryConfig(),
        ]);
    }

    /**
     * Admin: Update avatar label, category, unlock rule, default, pin, or visibility.
     */
    public function adminUpdateAvatar(Request $request, string $id): JsonResponse
    {
        if ($denied = $this->authorizeStoreAdmin('กรุณาเข้าสู่ระบบแอดมินก่อน', 'เฉพาะแอดมินเท่านั้น')) {
            return $denied;
        }
        $validated = $request->validate([
            'label' => 'nullable|string|max:60',
            'category' => 'nullable|string|max:40',
            'unlock_type' => 'nullable|in:free,points,orders',
            'unlock_value' => 'nullable|integer|min:0|max:10000',
            'is_default' => 'nullable|boolean',
            'is_pinned' => 'nullable|boolean',
            'is_hidden' => 'nullable|boolean',
        ]);

        $cfg = \App\Support\AvatarHelper::getLibraryConfig();
        $list = $cfg['avatars'];
        $found = false;
        if (!empty($validated['is_default'])) {
            foreach ($list as &$row) {
                $row['is_default'] = false;
            }
            unset($row);
        }
        foreach ($list as &$row) {
            if (($row['id'] ?? '') === $id) {
                foreach (['label', 'category', 'unlock_type', 'unlock_value', 'is_default', 'is_pinned', 'is_hidden'] as $k) {
                    if (array_key_exists($k, $validated)) {
                        $row[$k] = $validated[$k];
                    }
                }
                $row = \App\Support\AvatarHelper::normalizeAvatar($row);
                $found = true;
                break;
            }
        }
        unset($row);

        if (!$found) {
            return response()->json(['success' => false, 'message' => 'ไม่พบภาพไอคอนนิกนี้'], 404);
        }
        \App\Support\AvatarHelper::saveLibraryAvatars($list);

        return response()->json([
            'success' => true,
            'message' => 'อัปเดตข้อมูลอวาตาร์เรียบร้อยแล้ว',
            'config' => \App\Support\AvatarHelper::getLibraryConfig(),
        ]);
    }

    /**
     * Admin: Delete an iconic avatar from the store library.
     */
    public function adminDeleteAvatar(string $id): JsonResponse
    {
        if ($denied = $this->authorizeStoreAdmin('กรุณาเข้าสู่ระบบแอดมินก่อน', 'เฉพาะแอดมินเท่านั้น')) {
            return $denied;
        }
        $cfg = \App\Support\AvatarHelper::getLibraryConfig();
        $before = count($cfg['avatars']);
        $remaining = array_values(array_filter($cfg['avatars'], fn ($a) => ($a['id'] ?? '') !== $id));
        if (count($remaining) === $before) {
            return response()->json(['success' => false, 'message' => 'ไม่พบภาพไอคอนนิกที่ต้องการลบ'], 404);
        }
        \App\Support\AvatarHelper::saveLibraryAvatars($remaining);

        return response()->json([
            'success' => true,
            'message' => 'ลบภาพไอคอนนิกแล้ว',
            'config' => \App\Support\AvatarHelper::getLibraryConfig(),
        ]);
    }

    /**
     * Admin: Toggle avatar picker settings.
     */
    public function adminSaveAvatarSettings(Request $request): JsonResponse
    {
        if ($denied = $this->authorizeStoreAdmin('กรุณาเข้าสู่ระบบแอดมินก่อน', 'เฉพาะแอดมินเท่านั้น')) {
            return $denied;
        }
        $validated = $request->validate([
            'picker_on_first_visit' => 'required|boolean',
            'allow_customer_upload' => 'required|boolean',
            'allow_customer_change' => 'required|boolean',
        ]);
        Setting::set('avatar_picker_on_first_visit', $validated['picker_on_first_visit'] ? '1' : '0', 'storefront');
        Setting::set('avatar_allow_customer_upload', $validated['allow_customer_upload'] ? '1' : '0', 'storefront');
        Setting::set('avatar_allow_customer_change', $validated['allow_customer_change'] ? '1' : '0', 'storefront');

        return response()->json([
            'success' => true,
            'message' => 'บันทึกตั้งค่าระบบอวาตาร์เรียบร้อยแล้ว',
            'config' => \App\Support\AvatarHelper::getLibraryConfig(),
        ]);
    }

    /**
     * Admin: One-tap use any iconic avatar as shop profile / chat logo.
     */
    public function adminUseAvatarAsShopLogo(Request $request): JsonResponse
    {
        if ($denied = $this->authorizeStoreAdmin('กรุณาเข้าสู่ระบบแอดมินก่อน', 'เฉพาะแอดมินเท่านั้น')) {
            return $denied;
        }
        $validated = $request->validate(['url' => 'required|string|max:2000']);
        $url = trim($validated['url']);
        Setting::set('online_profile_logo_image', $url, 'storefront');
        $activeStore = \App\Services\TenantDatabaseManager::activeStore();
        if ($activeStore && !$activeStore->is_primary) {
            $activeStore->logo_url = $url;
            $activeStore->save();
        }
        $history = json_decode((string) Setting::get('online_profile_logo_history', '[]'), true) ?: [];
        if (!in_array($url, $history, true)) {
            array_unshift($history, $url);
            $history = array_slice($history, 0, 12);
            Setting::set('online_profile_logo_history', json_encode($history, JSON_UNESCAPED_UNICODE), 'storefront');
        }

        return response()->json([
            'success' => true,
            'message' => 'ตั้งภาพนี้เป็นรูปโปรไฟล์ร้านเรียบร้อยแล้ว',
            'logo_url' => $url,
        ]);
    }

    /**
     * Admin: List customer-uploaded custom avatars for moderation.
     */
    public function adminAvatarModeration(): JsonResponse
    {
        if ($denied = $this->authorizeStoreAdmin('กรุณาเข้าสู่ระบบแอดมินก่อน', 'เฉพาะแอดมินเท่านั้น')) {
            return $denied;
        }
        return response()->json([
            'success' => true,
            'items' => \App\Support\AvatarHelper::getModerationLog(),
        ]);
    }

    /**
     * Admin: Reset a customer's custom uploaded avatar back to store default icon.
     */
    public function adminResetCustomerAvatar(Request $request): JsonResponse
    {
        if ($denied = $this->authorizeStoreAdmin('กรุณาเข้าสู่ระบบแอดมินก่อน', 'เฉพาะแอดมินเท่านั้น')) {
            return $denied;
        }
        $validated = $request->validate([
            'id' => 'required|string|max:80',
            'ip' => 'nullable|string|max:120',
            'device_key' => 'nullable|string|max:120',
            'customer_phone' => 'nullable|string|max:50',
        ]);
        $cfg = \App\Support\AvatarHelper::getLibraryConfig();
        $fallbackUrl = (string) ($cfg['default_avatar']['url'] ?? '');
        $fallbackLabel = (string) ($cfg['default_avatar']['label'] ?? 'Default');

        $ip = trim((string) ($validated['ip'] ?? ''));
        $dk = trim((string) ($validated['device_key'] ?? ''));
        if ($ip !== '' || $dk !== '') {
            $this->saveCustomerProfileByIp($ip ?: '0.0.0.0', [
                'avatar_url' => $fallbackUrl,
                'avatar_is_custom' => false,
                'avatar_label' => $fallbackLabel,
            ], $dk);
        }
        if (!empty($validated['customer_phone'])) {
            if ($fallbackUrl !== '') {
                \App\Support\AvatarHelper::bindPhoneAvatar($validated['customer_phone'], $fallbackUrl, false);
            } else {
                \App\Support\AvatarHelper::clearPhoneAvatar($validated['customer_phone']);
            }
        }
        \App\Support\AvatarHelper::removeModerationEntry($validated['id'], $dk ?: null);

        return response()->json([
            'success' => true,
            'message' => 'รีเซ็ตภาพโปรไฟล์ลูกค้ากลับเป็นอวาตาร์ร้านเรียบร้อยแล้ว',
            'items' => \App\Support\AvatarHelper::getModerationLog(),
        ]);
    }

    /**
     * Shared guard allowing Admin, SuperAdmin, or active cloned store owner email.
     */
    protected function authorizeStoreAdmin(string $guestMsg, string $forbiddenMsg): ?JsonResponse
    {
        if (!Auth::user()) {
            return response()->json(['success' => false, 'message' => $guestMsg], 401);
        }
        if (!$this->isCurrentUserStoreAdmin()) {
            return response()->json(['success' => false, 'message' => $forbiddenMsg], 403);
        }
        return null;
    }

    /**
     * List storefront promotions & auto-popup settings (public read for live sync).
     */
    public function listPromotions(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'config' => StorefrontHelper::getPromotionsConfig(),
        ])->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }

    /**
     * Create or update a storefront promotion with optional poster compressed <= 1 MB.
     */
    public function savePromotion(Request $request): JsonResponse
    {
        if ($denied = $this->authorizeStoreAdmin(
            'กรุณาเข้าสู่ระบบแอดมินก่อนจัดการโปรโมชั่น',
            'เฉพาะแอดมินเท่านั้นที่สามารถจัดการโปรโมชั่นได้'
        )) {
            return $denied;
        }

        $validated = $request->validate([
            'id' => 'nullable|string|max:80',
            'title' => 'required|string|max:120',
            'code' => 'nullable|string|max:40',
            'description' => 'nullable|string|max:400',
            'discount_type' => 'required|in:baht,percent',
            'discount_value' => 'required|numeric|gt:0|max:100000',
            'min_order_amount' => 'nullable|numeric|min:0|max:1000000',
            'max_discount_baht' => 'nullable|numeric|min:0|max:100000',
            'apply_scope' => 'required|in:all,selected',
            'product_ids' => 'nullable|array|max:500',
            'product_ids.*' => 'integer|min:1',
            'start_date' => 'nullable|date_format:Y-m-d',
            'end_date' => 'nullable|date_format:Y-m-d',
            'is_active' => 'nullable|boolean',
            'show_in_popup' => 'nullable|boolean',
            'remove_poster' => 'nullable|boolean',
            'poster_base64' => 'nullable|string',
        ]);

        if ($validated['discount_type'] === 'percent' && (float) $validated['discount_value'] > 100) {
            return response()->json(['success' => false, 'message' => 'ส่วนลดเปอร์เซ็นต์ต้องไม่เกิน 100%'], 422);
        }
        if (!empty($validated['start_date']) && !empty($validated['end_date']) && $validated['end_date'] < $validated['start_date']) {
            return response()->json(['success' => false, 'message' => 'วันสิ้นสุดโปรโมชั่นต้องไม่น้อยกว่าวันเริ่มต้น'], 422);
        }
        if ($validated['apply_scope'] === 'selected' && empty($validated['product_ids'])) {
            return response()->json(['success' => false, 'message' => 'กรุณาเลือกอย่างน้อย 1 เมนูที่ร่วมรายการ'], 422);
        }

        $posterBase64 = trim((string) ($validated['poster_base64'] ?? ''));
        $uploadedPosterUrl = null;
        if ($posterBase64 !== '') {
            $rawB64 = $posterBase64;
            if (preg_match('/^data:image\/[a-zA-Z0-9\+\-\.]+;base64,/', $rawB64)) {
                $rawB64 = substr($rawB64, strpos($rawB64, ',') + 1);
            }
            $decoded = base64_decode($rawB64, true);
            if ($decoded === false || strlen($decoded) < 20) {
                return response()->json(['success' => false, 'message' => 'ไฟล์รูปโปสเตอร์ไม่ถูกต้อง กรุณาอัปโหลดใหม่'], 422);
            }
            if (strlen($decoded) > 1048576) {
                return response()->json(['success' => false, 'message' => 'รูปโปสเตอร์ต้องมีขนาดไม่เกิน 1 MB (ระบบจะบีบอัดให้อัตโนมัติ)'], 422);
            }
            $uploadedPosterUrl = UploadedMedia::storeBase64('promos', $posterBase64, 'promo');
            if (!$uploadedPosterUrl) {
                return response()->json(['success' => false, 'message' => 'ไม่สามารถบันทึกรูปโปสเตอร์ได้'], 422);
            }
        }

        $cfg = StorefrontHelper::getPromotionsConfig();
        $list = $cfg['promotions'];

        $promoId = trim((string) ($validated['id'] ?? ''));
        $existingIdx = -1;
        if ($promoId !== '') {
            foreach ($list as $idx => $item) {
                if (($item['id'] ?? '') === $promoId) {
                    $existingIdx = $idx;
                    break;
                }
            }
        }

        $cleanCode = strtoupper(preg_replace('/[^A-Za-z0-9_-]/', '', trim((string) ($validated['code'] ?? ''))));
        if ($cleanCode === '') {
            $cleanCode = 'PRO' . strtoupper(Str::random(5));
        }

        foreach ($list as $idx => $item) {
            if ($idx !== $existingIdx && strtoupper((string) ($item['code'] ?? '')) === $cleanCode) {
                return response()->json(['success' => false, 'message' => "โค้ดโปรโมชั่น {$cleanCode} ซ้ำกับรายการที่มีอยู่แล้ว"], 422);
            }
        }

        $existingPoster = $existingIdx >= 0 ? ($list[$existingIdx]['poster_url'] ?? null) : null;
        $finalPoster = $uploadedPosterUrl !== null
            ? $uploadedPosterUrl
            : (!empty($validated['remove_poster']) ? null : $existingPoster);

        $savedRecord = StorefrontHelper::normalizePromotion([
            'id' => $existingIdx >= 0 ? $list[$existingIdx]['id'] : ('promo_' . strtolower(Str::random(10))),
            'title' => $validated['title'],
            'code' => $cleanCode,
            'description' => $validated['description'] ?? '',
            'discount_type' => $validated['discount_type'],
            'discount_value' => (float) $validated['discount_value'],
            'min_order_amount' => (float) ($validated['min_order_amount'] ?? 0),
            'max_discount_baht' => isset($validated['max_discount_baht']) && $validated['max_discount_baht'] !== null && (float) $validated['max_discount_baht'] > 0
                ? (float) $validated['max_discount_baht']
                : null,
            'apply_scope' => $validated['apply_scope'],
            'product_ids' => $validated['apply_scope'] === 'selected' ? ($validated['product_ids'] ?? []) : [],
            'poster_url' => $finalPoster,
            'start_date' => $validated['start_date'] ?? null,
            'end_date' => $validated['end_date'] ?? null,
            'is_active' => array_key_exists('is_active', $validated) ? (bool) $validated['is_active'] : true,
            'show_in_popup' => array_key_exists('show_in_popup', $validated) ? (bool) $validated['show_in_popup'] : true,
            'is_default' => false,
        ]);

        if ($existingIdx >= 0) {
            $list[$existingIdx] = $savedRecord;
        } else {
            array_unshift($list, $savedRecord);
        }

        Setting::set('online_promotions_json', json_encode(array_values($list), JSON_UNESCAPED_UNICODE), 'storefront');

        return response()->json([
            'success' => true,
            'message' => $existingIdx >= 0 ? 'อัปเดตโปรโมชั่นเรียบร้อยแล้ว' : 'สร้างโปรโมชั่นใหม่เรียบร้อยแล้ว',
            'promotion' => $savedRecord,
            'config' => StorefrontHelper::getPromotionsConfig(),
        ]);
    }

    /**
     * Delete a storefront promotion by ID.
     */
    public function deletePromotion(string $id): JsonResponse
    {
        if ($denied = $this->authorizeStoreAdmin(
            'กรุณาเข้าสู่ระบบแอดมินก่อนลบโปรโมชั่น',
            'เฉพาะแอดมินเท่านั้นที่สามารถลบโปรโมชั่นได้'
        )) {
            return $denied;
        }

        $cfg = StorefrontHelper::getPromotionsConfig();
        $beforeCount = count($cfg['promotions']);
        $remaining = array_values(array_filter(
            $cfg['promotions'],
            fn (array $p) => ($p['id'] ?? '') !== $id
        ));

        if (count($remaining) === $beforeCount) {
            return response()->json(['success' => false, 'message' => 'ไม่พบโปรโมชั่นที่ต้องการลบ'], 404);
        }

        Setting::set('online_promotions_json', json_encode($remaining, JSON_UNESCAPED_UNICODE), 'storefront');

        return response()->json([
            'success' => true,
            'message' => 'ลบโปรโมชั่นเรียบร้อยแล้ว',
            'config' => StorefrontHelper::getPromotionsConfig(),
        ]);
    }

    /**
     * Save popup notification switches (show on app open + interval minutes across customer pages).
     */
    public function savePromotionPopupSettings(Request $request): JsonResponse
    {
        if ($denied = $this->authorizeStoreAdmin(
            'กรุณาเข้าสู่ระบบแอดมินก่อนตั้งค่าป๊อปอัปโปรโมชั่น',
            'เฉพาะแอดมินเท่านั้นที่สามารถตั้งค่าป๊อปอัปโปรโมชั่นได้'
        )) {
            return $denied;
        }

        $validated = $request->validate([
            'popup_enabled' => 'required|boolean',
            'popup_on_open' => 'required|boolean',
            'popup_interval_enabled' => 'required|boolean',
            'popup_interval_minutes' => 'required|integer|min:1|max:1440',
        ]);

        Setting::set('online_promo_popup_enabled', $validated['popup_enabled'] ? '1' : '0', 'storefront');
        Setting::set('online_promo_popup_on_open', $validated['popup_on_open'] ? '1' : '0', 'storefront');
        Setting::set('online_promo_popup_interval_enabled', $validated['popup_interval_enabled'] ? '1' : '0', 'storefront');
        Setting::set('online_promo_popup_interval_minutes', (string) $validated['popup_interval_minutes'], 'storefront');

        return response()->json([
            'success' => true,
            'message' => 'บันทึกตั้งค่าป๊อปอัปโปรโมชั่นเรียบร้อยแล้ว',
            'config' => StorefrontHelper::getPromotionsConfig(),
        ]);
    }

    /**
     * Save store info, branch details, Google Maps link/coordinates (synced with Rider Hub),
     * and distance-based delivery fee tiers (Admin/SuperAdmin only).
     */
    public function saveStoreSettings(Request $request): JsonResponse
    {
        if ($denied = $this->authorizeStoreAdmin(
            'กรุณาเข้าสู่ระบบแอดมินก่อนแก้ไขการตั้งค่าร้าน',
            'เฉพาะแอดมินเท่านั้นที่สามารถแก้ไขการตั้งค่าร้านได้'
        )) {
            return $denied;
        }

        $validated = $request->validate([
            'store_name' => 'nullable|string|max:120',
            'branch_name' => 'nullable|string|max:120',
            'branch_count' => 'nullable|integer|min:1|max:500',
            'address' => 'nullable|string|max:400',
            'hours' => 'nullable|string|max:160',
            'phone' => 'nullable|string|max:60',
            'delivery_note' => 'nullable|string|max:200',
            'map_url' => 'nullable|string|max:1200',
            'store_lat' => 'nullable|numeric|between:-90,90',
            'store_lng' => 'nullable|numeric|between:-180,180',
            'delivery_fee_enabled' => 'nullable|boolean',
            'delivery_free_km' => 'nullable|numeric|min:0|max:200',
            'delivery_rate_per_km' => 'nullable|numeric|min:0|max:500',
            'delivery_base_fee' => 'nullable|numeric|min:0|max:1000',
            'delivery_max_km' => 'nullable|numeric|min:0|max:500',
            'delivery_rounding_mode' => 'nullable|in:ceil,exact',
            'delivery_fee_tiers' => 'nullable|array|max:12',
            'delivery_fee_tiers.*.up_to_km' => 'nullable|numeric|min:0|max:500',
            'delivery_fee_tiers.*.rate_per_km' => 'required_with:delivery_fee_tiers|numeric|min:0|max:500',
        ]);

        $mapUrl = trim((string) ($validated['map_url'] ?? ''));
        $lat = isset($validated['store_lat']) && $validated['store_lat'] !== null ? round((float) $validated['store_lat'], 7) : null;
        $lng = isset($validated['store_lng']) && $validated['store_lng'] !== null ? round((float) $validated['store_lng'], 7) : null;

        if ($mapUrl !== '' && ($lat === null || $lng === null)) {
            $parsed = StorefrontHelper::extractLatLngFromGoogleMapsUrl($mapUrl);
            if ($parsed) {
                $lat = $parsed['lat'];
                $lng = $parsed['lng'];
            }
        }

        if (array_key_exists('store_name', $validated)) {
            Setting::set('store_info_name', trim((string) ($validated['store_name'] ?? '')), 'storefront');
        }
        if (array_key_exists('branch_name', $validated)) {
            Setting::set('store_branch_name', trim((string) ($validated['branch_name'] ?? '')), 'storefront');
        }
        if (array_key_exists('branch_count', $validated) && $validated['branch_count'] !== null) {
            Setting::set('store_branch_count', (string) max(1, (int) $validated['branch_count']), 'storefront');
        }
        if (array_key_exists('address', $validated)) {
            Setting::set('store_info_address', trim((string) ($validated['address'] ?? '')), 'storefront');
        }
        if (array_key_exists('hours', $validated)) {
            Setting::set('store_info_hours', trim((string) ($validated['hours'] ?? '')), 'storefront');
        }
        if (array_key_exists('phone', $validated)) {
            Setting::set('store_phone', trim((string) ($validated['phone'] ?? '')), 'storefront');
        }
        if (array_key_exists('delivery_note', $validated)) {
            Setting::set('store_delivery_note', trim((string) ($validated['delivery_note'] ?? '')), 'storefront');
        }
        if ($mapUrl !== '') {
            Setting::set('store_map_url', $mapUrl, 'storefront');
        }
        // Sync canonical store origin coordinates shared with Rider Hub
        if ($lat !== null && $lng !== null) {
            Setting::set('rider_store_lat', (string) $lat, 'rider');
            Setting::set('rider_store_lng', (string) $lng, 'rider');
        }

        if (array_key_exists('delivery_fee_enabled', $validated)) {
            Setting::set('delivery_fee_enabled', !empty($validated['delivery_fee_enabled']) ? '1' : '0', 'storefront');
        }
        if (array_key_exists('delivery_free_km', $validated) && $validated['delivery_free_km'] !== null) {
            Setting::set('delivery_free_km', (string) round((float) $validated['delivery_free_km'], 2), 'storefront');
        }
        if (array_key_exists('delivery_rate_per_km', $validated) && $validated['delivery_rate_per_km'] !== null) {
            Setting::set('delivery_rate_per_km', (string) round((float) $validated['delivery_rate_per_km'], 2), 'storefront');
        }
        if (array_key_exists('delivery_base_fee', $validated) && $validated['delivery_base_fee'] !== null) {
            Setting::set('delivery_base_fee', (string) round((float) $validated['delivery_base_fee'], 2), 'storefront');
        }
        if (array_key_exists('delivery_max_km', $validated) && $validated['delivery_max_km'] !== null) {
            Setting::set('delivery_max_km', (string) round((float) $validated['delivery_max_km'], 2), 'storefront');
        }
        if (array_key_exists('delivery_rounding_mode', $validated) && $validated['delivery_rounding_mode'] !== null) {
            Setting::set('delivery_rounding_mode', $validated['delivery_rounding_mode'], 'storefront');
        }
        if (array_key_exists('delivery_fee_tiers', $validated)) {
            $cleanTiers = [];
            foreach (($validated['delivery_fee_tiers'] ?? []) as $t) {
                $cleanTiers[] = [
                    'up_to_km' => isset($t['up_to_km']) && $t['up_to_km'] !== null && $t['up_to_km'] !== ''
                        ? round((float) $t['up_to_km'], 2)
                        : null,
                    'rate_per_km' => round(max(0.0, (float) ($t['rate_per_km'] ?? 0)), 2),
                ];
            }
            Setting::set('delivery_fee_tiers_json', json_encode($cleanTiers, JSON_UNESCAPED_UNICODE), 'storefront');
        }

        $ctx = StorefrontHelper::resolveContext();
        return response()->json([
            'success' => true,
            'message' => 'บันทึกข้อมูลร้าน พิกัด และค่าส่งตามระยะทางเรียบร้อยแล้ว',
            'store' => [
                'name' => $ctx['name'],
                'branch_name' => $ctx['branch_name'],
                'branch_count' => $ctx['branch_count'],
                'address' => $ctx['address'],
                'hours' => $ctx['hours'],
                'phone' => $ctx['phone'],
                'delivery_note' => $ctx['delivery_note'],
                'map_url' => $ctx['map_url'],
                'store_lat' => $ctx['store_lat'],
                'store_lng' => $ctx['store_lng'],
                'delivery_config' => $ctx['delivery_config'],
                'delivery_fee_summary' => $ctx['delivery_fee_summary'],
            ],
        ]);
    }

    /**
     * Immediately inspect client IP (and Cloud device backup) when entering /order.
     */
    public function getCustomerProfile(Request $request): JsonResponse
    {
        $clientIp = $this->getClientIp($request);
        $deviceKey = $this->resolveCustomerDeviceKey($request);
        $profile = $this->getSavedCustomerProfileByIp($clientIp, $deviceKey);

        return response()->json([
            'success' => true,
            'ip' => $clientIp,
            'found' => !empty($profile['customer_name']) || !empty($profile['customer_phone']) || !empty($profile['customer_address']),
            'profile' => $profile,
        ])->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }

    /**
     * Auto-save latest customer order profile keyed by client device IP (and Cloud device key).
     */
    public function saveCustomerProfile(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'customer_name' => 'nullable|string|max:100',
            'customer_phone' => 'nullable|string|max:30',
            'customer_address' => 'nullable|string|max:500',
            'device_key' => 'nullable|string|max:120',
        ]);

        $clientIp = $this->getClientIp($request);
        $deviceKey = $this->resolveCustomerDeviceKey($request, $validated['device_key'] ?? null);
        $profile = $this->saveCustomerProfileByIp($clientIp, $validated, $deviceKey);
        if (!empty($profile['customer_phone'])) {
            session(['customer_phone' => $profile['customer_phone']]);
        }

        $response = response()->json([
            'success' => true,
            'ip' => $clientIp,
            'profile' => $profile,
        ]);

        if ($deviceKey !== '') {
            $response->withCookie(cookie('mala_device_key', $deviceKey, 60 * 24 * 180, '/', null, false, false));
        }

        return $response;
    }

    private function resolveCustomerDeviceKey(Request $request, ?string $explicitKey = null): string
    {
        $raw = $explicitKey
            ?: $request->input('device_key')
            ?: $request->query('device_key')
            ?: $request->header('X-Device-Key')
            ?: $request->cookie('mala_device_key');

        $clean = preg_replace('/[^a-zA-Z0-9_-]/', '', trim((string) $raw));
        return substr((string) $clean, 0, 80);
    }

    private function customerProfileSettingKey(string $ip): string
    {
        return 'online_customer_profile_' . md5(trim($ip));
    }

    private function customerDeviceSettingKey(string $deviceKey): string
    {
        return 'online_customer_device_' . md5(trim($deviceKey));
    }

    private function decodeSavedCustomerProfile(?string $raw): ?array
    {
        if (!$raw) {
            return null;
        }
        $decoded = json_decode((string) $raw, true);
        if (!is_array($decoded)) {
            return null;
        }
        $name = (string) ($decoded['customer_name'] ?? '');
        $phone = (string) ($decoded['customer_phone'] ?? '');
        $address = (string) ($decoded['customer_address'] ?? '');
        $avatarUrl = (string) ($decoded['avatar_url'] ?? '');
        $shuffleCount = max(0, (int) ($decoded['avatar_shuffle_count'] ?? 0));
        if ($name === '' && $phone === '' && $address === '' && $avatarUrl === '' && $shuffleCount === 0) {
            return null;
        }

        return [
            'customer_name' => $name,
            'customer_phone' => $phone,
            'customer_address' => $address,
            'avatar_url' => $avatarUrl,
            'avatar_is_custom' => !empty($decoded['avatar_is_custom']),
            'avatar_label' => (string) ($decoded['avatar_label'] ?? ''),
            'avatar_shuffle_count' => $shuffleCount,
        ];
    }

    private function getSavedCustomerProfileByIp(string $ip, string $deviceKey = ''): array
    {
        $fromIp = $this->decodeSavedCustomerProfile(Setting::get($this->customerProfileSettingKey($ip)));
        if ($fromIp !== null) {
            return $fromIp;
        }

        // Fallback 1: Latest online order from this exact IP
        $latestOrder = Order::where('ip_address', $ip)
            ->where('order_type', 'online')
            ->latest('id')
            ->first(['customer_name', 'customer_phone']);

        if ($latestOrder && (!empty($latestOrder->customer_name) || !empty($latestOrder->customer_phone))) {
            return [
                'customer_name' => (string) ($latestOrder->customer_name ?? ''),
                'customer_phone' => (string) ($latestOrder->customer_phone ?? ''),
                'customer_address' => '',
            ];
        }

        // Fallback 2: Cloud DB device backup (for mobile 4G/5G dynamic IP changes) -> re-bind to current IP automatically
        if ($deviceKey !== '') {
            $fromDevice = $this->decodeSavedCustomerProfile(Setting::get($this->customerDeviceSettingKey($deviceKey)));
            if ($fromDevice !== null) {
                $rebound = array_merge($fromDevice, [
                    'ip' => $ip,
                    'updated_at' => Carbon::now('Asia/Bangkok')->toIso8601String(),
                ]);
                Setting::set(
                    $this->customerProfileSettingKey($ip),
                    json_encode($rebound, JSON_UNESCAPED_UNICODE),
                    'customer_profile'
                );
                return $fromDevice;
            }
        }

        return [
            'customer_name' => '',
            'customer_phone' => '',
            'customer_address' => '',
            'avatar_url' => '',
            'avatar_is_custom' => false,
            'avatar_label' => '',
            'avatar_shuffle_count' => 0,
        ];
    }

    private function saveCustomerProfileByIp(string $ip, array $data, string $deviceKey = ''): array
    {
        $existing = $this->getSavedCustomerProfileByIp($ip, $deviceKey);

        $profile = [
            'customer_name' => array_key_exists('customer_name', $data) ? trim((string) ($data['customer_name'] ?? '')) : ($existing['customer_name'] ?? ''),
            'customer_phone' => array_key_exists('customer_phone', $data) ? trim((string) ($data['customer_phone'] ?? '')) : ($existing['customer_phone'] ?? ''),
            'customer_address' => array_key_exists('customer_address', $data) ? trim((string) ($data['customer_address'] ?? '')) : ($existing['customer_address'] ?? ''),
            'avatar_url' => array_key_exists('avatar_url', $data) ? trim((string) ($data['avatar_url'] ?? '')) : ($existing['avatar_url'] ?? ''),
            'avatar_is_custom' => array_key_exists('avatar_is_custom', $data) ? (bool) $data['avatar_is_custom'] : (bool) ($existing['avatar_is_custom'] ?? false),
            'avatar_label' => array_key_exists('avatar_label', $data) ? trim((string) ($data['avatar_label'] ?? '')) : ($existing['avatar_label'] ?? ''),
            'avatar_shuffle_count' => array_key_exists('avatar_shuffle_count', $data) ? max(0, (int) $data['avatar_shuffle_count']) : max(0, (int) ($existing['avatar_shuffle_count'] ?? 0)),
            'ip' => $ip,
            'updated_at' => Carbon::now('Asia/Bangkok')->toIso8601String(),
        ];

        $encoded = json_encode($profile, JSON_UNESCAPED_UNICODE);
        Setting::set(
            $this->customerProfileSettingKey($ip),
            $encoded,
            'customer_profile'
        );

        if ($deviceKey !== '') {
            Setting::set(
                $this->customerDeviceSettingKey($deviceKey),
                $encoded,
                'customer_profile_device'
            );
        }

        return $profile;
    }

    /**
     * Resolve true client device IP address behind Cloudflare / Render reverse proxy.
     */
    public function getClientIp(Request $request): string
    {
        $candidates = [];
        foreach (['cf-connecting-ip', 'true-client-ip', 'x-forwarded-for', 'x-real-ip'] as $header) {
            $val = (string) $request->header($header, '');
            if ($val !== '') {
                foreach (explode(',', $val) as $part) {
                    $trimmed = trim($part);
                    if (filter_var($trimmed, FILTER_VALIDATE_IP)) {
                        $candidates[] = $trimmed;
                    }
                }
            }
        }

        $laravelIp = (string) ($request->ip() ?? '');
        if ($laravelIp !== '' && filter_var($laravelIp, FILTER_VALIDATE_IP)) {
            $candidates[] = $laravelIp;
        }

        foreach ($candidates as $ip) {
            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                return $ip;
            }
        }

        return $candidates[0] ?? '127.0.0.1';
    }
}
