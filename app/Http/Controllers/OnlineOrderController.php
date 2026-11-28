<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\ChatMessage;
use App\Models\CustomerReward;
use App\Models\CustomerReview;
use App\Models\InventoryDaily;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\RewardRedemption;
use App\Models\Setting;
use App\Models\UploadedMedia;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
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

        $defaultHeroImage = asset('assets/online/hero-banner-ref.png');
        $heroBannerImage = Setting::get('online_hero_banner_image') ?: $defaultHeroImage;
        if (str_contains($heroBannerImage, '/uploads/hero/')) {
            $parsedPath = parse_url($heroBannerImage, PHP_URL_PATH);
            if ($parsedPath && !file_exists(public_path(ltrim($parsedPath, '/')))) {
                $savedBase64 = Setting::get('online_hero_banner_base64');
                if ($savedBase64) {
                    $heroBannerImage = $savedBase64;
                }
            }
        }
        $rawHeroPos = Setting::get('online_hero_banner_position', '{"x":50,"y":50,"scale":1}');
        $heroBannerPosition = is_array($rawHeroPos) ? $rawHeroPos : (json_decode($rawHeroPos, true) ?: ['x' => 50, 'y' => 50, 'scale' => 1]);
        $heroBannerHistory = json_decode(Setting::get('online_hero_banner_history', '[]'), true) ?: [];
        if (empty($heroBannerHistory)) {
            $heroBannerHistory = [$defaultHeroImage];
        }

        $defaultLogoImage = asset('assets/brand/logo-card.png');
        $profileLogoImage = Setting::get('online_profile_logo_image') ?: $defaultLogoImage;
        if (str_contains($profileLogoImage, '/uploads/logo/')) {
            $parsedPath = parse_url($profileLogoImage, PHP_URL_PATH);
            if ($parsedPath && !file_exists(public_path(ltrim($parsedPath, '/')))) {
                $savedBase64 = Setting::get('online_profile_logo_base64');
                if ($savedBase64) {
                    $profileLogoImage = $savedBase64;
                }
            }
        }
        $rawLogoPos = Setting::get('online_profile_logo_position', '{"x":50,"y":50,"scale":1}');
        $profileLogoPosition = is_array($rawLogoPos) ? $rawLogoPos : (json_decode($rawLogoPos, true) ?: ['x' => 50, 'y' => 50, 'scale' => 1]);
        $profileLogoHistory = json_decode(Setting::get('online_profile_logo_history', '[]'), true) ?: [];
        if (empty($profileLogoHistory)) {
            $profileLogoHistory = [$defaultLogoImage];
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
                ])->values(),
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

        $showLoyaltyBanner = Setting::get('online_show_loyalty_banner', '1') !== '0';

        return view('online.index', compact('categories', 'featuredProducts', 'recommendedProducts', 'heroBannerImage', 'heroBannerPosition', 'heroBannerHistory', 'profileLogoImage', 'profileLogoPosition', 'profileLogoHistory', 'showPromoBanner', 'showLoyaltyBanner', 'savedCustomerProfile', 'promptPaySettings'));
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
        $validated = $request->validate([
            'customer_name' => 'required|string|max:100',
            'customer_phone' => 'required|string|max:20',
            'pickup_time' => 'required|string|max:100',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.cooking_type' => 'required|in:grill,soup',
            'items.*.grill_style' => 'nullable|in:brush,dip',
            'items.*.soup_style' => 'nullable|in:mala_rich,tomyum_rich,black_soup',
            'items.*.spiciness_level' => 'required|in:none,mild,medium,hot',
            'items.*.special_instructions' => 'nullable|string|max:255',
            'soup_extra' => 'nullable|numeric|min:0',
            'coupon_code' => 'nullable|string|max:30',
            'payment_method' => 'nullable|in:cash,promptpay',
            'slip_base64' => 'nullable|string', // Support HTML5 canvas compressed base64
            'notes' => 'nullable|string|max:255',
        ]);

        $awaitingPayment = $request->boolean('awaiting_payment', false) && (($validated['payment_method'] ?? 'promptpay') === 'promptpay');

        $order = DB::transaction(function () use ($validated, $request, $awaitingPayment) {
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

            $discountAmount = 0.00;
            $couponCode = strtoupper(trim($validated['coupon_code'] ?? ''));
            if ($couponCode === 'DISC10' && $subtotal >= 150) {
                $discountAmount = 10.00;
            } elseif ($couponCode === 'DISC20' && $subtotal >= 300) {
                $discountAmount = 20.00;
            } elseif ($couponCode === 'FREESHIP' && $subtotal >= 400) {
                $discountAmount = min(30.00, $soupExtraTotal > 0 ? $soupExtraTotal : 30.00);
            }

            $totalAmount = max(0, $subtotal + $soupExtraTotal - $discountAmount);
            $paymentMethod = $validated['payment_method'] ?? 'promptpay';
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

            $order = Order::create([
                'order_no' => $orderNo,
                'queue_number' => $queueNumber,
                'order_type' => 'online',
                'customer_name' => $validated['customer_name'],
                'customer_phone' => $validated['customer_phone'],
                'ip_address' => $clientIp,
                'pickup_time' => $validated['pickup_time'],
                'status' => $awaitingPayment ? 'pending' : 'confirmed',
                'payment_method' => $paymentMethod,
                'payment_status' => $awaitingPayment ? 'unpaid' : 'paid',
                'subtotal' => $subtotal,
                'soup_extra' => $soupExtraTotal,
                'discount' => $discountAmount,
                'total_amount' => $totalAmount,
                'slip_image' => $slipPath,
                'notes' => $validated['notes'] ?? null,
                'paid_at' => $awaitingPayment ? null : Carbon::now(),
            ]);

            $this->saveCustomerProfileByIp($clientIp, [
                'customer_name' => $validated['customer_name'],
                'customer_phone' => $validated['customer_phone'],
                'customer_address' => (string) $request->input('customer_address', ''),
            ], $this->resolveCustomerDeviceKey($request));

            foreach ($orderItemsData as $itemData) {
                $order->items()->create($itemData);
            }

            // Record customer loyalty point (+1 stamp for purchase: ซื้อ 1 ครั้ง = ได้ 1 แต้ม)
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
                $reward->increment('points', 1);
                $reward->increment('total_stamps', 1);
                if (!empty($validated['customer_name'])) {
                    $reward->customer_name = $validated['customer_name'];
                    $reward->save();
                }
                session(['customer_phone' => $cleanPhone]);
                session(['last_order_no' => $order->order_no]);
            }

            // Sync with Chat: Seed an order notification in the chat
            ChatMessage::create([
                'session_id' => session()->getId(),
                'order_id' => $order->id,
                'order_no' => $order->order_no,
                'customer_name' => $order->customer_name,
                'customer_phone' => $order->customer_phone,
                'sender' => 'shop',
                'message' => 'สวัสดีครับคุณ ' . ($order->customer_name ?: 'ลูกค้า') . ' ร้านหม่าล่าสตรีทได้รับคำสั่งซื้อคิว [' . $order->queue_number . '] (' . $order->order_no . ') เรียบร้อยแล้วครับ! กำลังเร่งย่างเตาถ่านให้ตามคิว หากต้องการสอบถามระดับความเผ็ดหรือขอสิ่งใดเพิ่มเติม พิมพ์บอกได้เลยครับ 🔥🍢',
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

        return response()->json([
            'success' => true,
            'message' => $awaitingPayment ? 'สร้างรายการรอชำระเงินแล้ว' : 'ส่งออเดอร์สำเร็จ ชำระเงินเรียบร้อยแล้ว',
            'order_no' => $order->order_no,
            'queue_number' => $order->queue_number,
            'total_amount' => (float) $order->total_amount,
            'awaiting_payment' => $awaitingPayment,
            'promptpay_settings' => PosController::getStorePromptPaySettings(),
            'redirect_url' => route('online.track', ['order_no' => $order->order_no]),
        ]);
    }

    /**
     * Customer Chat Screen (Shopee-like live chat synced with orders).
     */
    public function chat(Request $request): View
    {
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

        if ($messages->isEmpty()) {
            $welcome = ChatMessage::create([
                'session_id' => $sessionId,
                'order_no' => $activeOrder ? $activeOrder->order_no : null,
                'customer_name' => $activeOrder ? $activeOrder->customer_name : 'ลูกค้า',
                'customer_phone' => $phone,
                'sender' => 'shop',
                'message' => 'สวัสดีครับคุณลูกค้า! ร้านหม่าล่าสตรีทยินดีให้บริการครับ 🔥 หากมีข้อสงสัยเกี่ยวกับออเดอร์ สอบถามระดับความเผ็ดชา หรือขออะไรเพิ่มเติมพิมพ์ไว้ในนี้ได้เลยครับ 🍢',
                'is_read' => false,
            ]);
            $messages = collect([$welcome]);
        }

        $aiAutoReplyEnabled = filter_var(Setting::get('chat_ai_auto_reply_enabled', '1'), FILTER_VALIDATE_BOOLEAN);

        return view('online.chat', compact('activeOrder', 'recentOrders', 'messages', 'phone', 'aiAutoReplyEnabled'));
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
            'order_no' => 'nullable|string|max:100',
            'customer_name' => 'nullable|string|max:100',
            'customer_phone' => 'nullable|string|max:50',
        ]);

        if (empty($validated['message']) && empty($validated['image_url'])) {
            return response()->json(['success' => false, 'message' => 'กรุณากรอกข้อความหรือแนบรูปภาพ'], 422);
        }

        $sessionId = session()->getId();
        $order = null;
        if (!empty($validated['order_no'])) {
            $order = Order::where('order_no', $validated['order_no'])->first();
        }

        $clientIp = $this->getClientIp($request);

        $chatMsg = ChatMessage::create([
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
        ]);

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
     * Generate Smart AI Chat Reply (Hybrid Free-Tier: instant DB reply for simple lookups + Gemini Flash with Cloud DB images & live stock).
     */
    protected function generateSmartChatReply(?string $userMessage, ?string $imageUrl, ?Order $order, string $sessionId, ?int $excludeMessageId = null): string
    {
        // Hybrid quota-saver: answer simple single-intent status/hours/loyalty lookups directly from DB at zero API cost
        $instantReply = $this->tryZeroQuotaDbReply($userMessage, $imageUrl, $order);
        if (!empty($instantReply)) {
            return $instantReply;
        }

        $apiKey = env('GEMINI_API_KEY') ?: config('services.gemini.key') ?: Setting::get('gemini_api_key');

        if (!empty($apiKey) && (!empty($userMessage) || !empty($imageUrl))) {
            try {
                $aiReply = $this->callGeminiChat($userMessage, $imageUrl, $order, $sessionId, $apiKey, $excludeMessageId);
                if (!empty($aiReply)) {
                    return $aiReply;
                }
            } catch (\Throwable $e) {
                Log::warning('Gemini Chat AI Error, falling back to rule-based reply: ' . $e->getMessage());
            }
        }

        return $this->getRuleBasedReply($userMessage, $imageUrl, $order);
    }

    /**
     * Handle simple high-frequency queries directly from DB without consuming Free-Tier Gemini quota.
     */
    protected function tryZeroQuotaDbReply(?string $userMessage, ?string $imageUrl, ?Order $order): ?string
    {
        if (!empty($imageUrl) || empty($userMessage)) {
            return null;
        }

        $userText = mb_strtolower(trim($userMessage), 'UTF-8');
        if (mb_strlen($userText, 'UTF-8') > 80) {
            return null;
        }

        if ($order && (str_contains($userText, 'ถึงไหน') || str_contains($userText, 'สถานะ') || str_contains($userText, 'เสร็จยัง'))) {
            return $this->getRuleBasedReply($userMessage, null, $order);
        }

        if ((str_contains($userText, 'เปิดกี่โมง') || str_contains($userText, 'ปิดกี่โมง') || str_contains($userText, 'เวลาเปิด'))
            && !str_contains($userText, 'เมนู') && !str_contains($userText, 'สั่ง')) {
            return "📍 ร้านหม่าล่าสตรีท เปิดบริการทุกวัน 16:00 - 23:00 น. (อยู่หน้าตลาดสตรีทฟู้ด ใกล้สี่แยก มีที่จอดรถหน้าร้านครับ) 🍢🔥";
        }

        if (preg_match('/0[689]\d{8}/', str_replace(['-', ' '], '', $userText), $pm)
            && (str_contains($userText, 'แต้ม') || str_contains($userText, 'สะสม') || str_contains($userText, 'กี่แต้ม'))) {
            $reward = CustomerReward::where('phone', $pm[0])->first();
            $pts = $reward ? (int) $reward->points : 0;
            $need = max(0, 5 - $pts);
            return "เบอร์ {$pm[0]} มีแต้มสะสมปัจจุบัน {$pts} แต้มครับ (สะสมครบ 5 แต้มแลกฟรี 1 ไม้ • " . ($need === 0 ? 'พร้อมแลกฟรีได้เลย!' : "ขาดอีก {$need} แต้ม") . ") 🎁";
        }

        return null;
    }

    /**
     * Call Google Gemini API to generate contextual chat response (Free-Tier Flash pipeline + Cloud DB media support).
     */
    protected function callGeminiChat(?string $userMessage, ?string $imageUrl, ?Order $order, string $sessionId, string $apiKey, ?int $excludeMessageId = null): ?string
    {
        // 1. Gather Live Shop Inventory, Prices & Menu Context
        $products = Product::orderBy('sort_order')
            ->get(['name', 'price_per_stick', 'stock_sticks', 'is_available']);
        $menuStockSummary = $products
            ->filter(fn($p) => $p->is_available && (int) $p->stock_sticks > 0)
            ->take(20)
            ->map(fn($p) => "{$p->name} (฿" . number_format((float) $p->price_per_stick, 0) . "/ไม้, เหลือ {$p->stock_sticks})")
            ->implode(', ');
        $outOfStockList = $products
            ->filter(fn($p) => !$p->is_available || (int) $p->stock_sticks <= 0)
            ->pluck('name')
            ->take(8)
            ->implode(', ');

        // 2. Gather Order Context + Loyalty Points Context
        $rewardContext = '';
        if ($order) {
            $order->loadMissing('items');
            $itemsSummary = $order->items
                ? $order->items->map(fn($it) => $it->product_name . ' x' . ($it->quantity_sticks ?? $it->quantity ?? 1))->implode(', ')
                : '-';
            $statusMap = [
                'pending' => 'รอร้านค้ายืนยันคำสั่งซื้อ',
                'confirmed' => 'ร้านรับออเดอร์แล้ว กำลังรอคิวขึ้นเตา',
                'cooking' => '🔥 กำลังย่างเตาถ่าน / ต้มซุปในครัว',
                'ready' => '🎉 ทำเสร็จแล้ว พร้อมให้รับที่หน้าร้านได้เลยครับ!',
                'completed' => '✅ ส่งมอบอาหารเรียบร้อยแล้ว',
                'cancelled' => '❌ ยกเลิกคำสั่งซื้อแล้ว',
            ];
            $statusText = $statusMap[$order->status] ?? $order->status;
            $orderTotal = $order->total_amount ?? $order->subtotal ?? 0;
            $payLabel = ($order->payment_status === 'paid') ? 'ชำระเงินแล้ว' : 'รอชำระเงิน';
            $orderContext = "ข้อมูลออเดอร์ของลูกค้าที่กำลังคุยอยู่:\n"
                . "- รหัสออเดอร์: {$order->order_no}\n"
                . "- หมายเลขคิว: คิวที่ {$order->queue_number}\n"
                . "- สถานะปัจจุบัน: {$statusText} ({$payLabel})\n"
                . "- ยอดรวม: ฿" . number_format((float) $orderTotal, 2) . "\n"
                . "- รายการอาหาร: {$itemsSummary}";

            if (!empty($order->customer_phone)) {
                $reward = CustomerReward::where('phone', $order->customer_phone)->first();
                if ($reward) {
                    $rewardContext = "\n- แต้มสะสมลูกค้า ({$order->customer_phone}): {$reward->points} แต้ม (ครบ 5 แต้มแลกฟรี 1 ไม้)";
                }
            }
        } else {
            $orderContext = "ลูกค้ายังไม่มีออเดอร์ในระบบ กำลังเลือกดูเมนูหรือสอบถามข้อมูลทั่วไป";
            if (!empty($userMessage) && preg_match('/0[689]\d{8}/', str_replace(['-', ' '], '', $userMessage), $pm)) {
                $reward = CustomerReward::where('phone', $pm[0])->first();
                $pts = $reward ? (int) $reward->points : 0;
                $rewardContext = "\n- แต้มสะสมลูกค้า ({$pm[0]}): {$pts} แต้ม (ครบ 5 แต้มแลกฟรี 1 ไม้)";
            }
        }

        // 3. Build System Instruction
        $systemInstruction = "คุณคือ \"น้องหม่าล่า\" แอดมิน AI อัจฉริยะประจำร้าน \"หม่าล่าสตรีท (Mala Street)\" 🍢🔥\n"
            . "ทำหน้าที่บริการลูกค้า พูดคุยสุภาพ อบอุ่น เป็นมิตร น่ารัก มีหางเสียง \"ครับ/ยินดีให้บริการครับ\" และใส่อีโมจิอาหาร เช่น 🍢🔥🌶️🍲✨ อย่างเหมาะสม\n\n"
            . "[ข้อมูลร้านค้า & สต็อกสดปัจจุบัน]\n"
            . "- ชื่อร้าน: ร้านหม่าล่าสตรีท (Mala Street)\n"
            . "- สโลแกน: เผ็ดชา ต้นตำรับ ไม้เดียว ปิ้งย่าง น้ำจิ้มสูตรพิเศษ\n"
            . "- เวลาเปิดบริการ: เปิดทุกวัน 16:00 - 23:00 น.\n"
            . "- พิกัด/ที่อยู่: หน้าตลาดสตรีทฟู้ด ใกล้สี่แยก มีที่จอดรถหน้าร้านสะดวกสบาย\n"
            . "- รูปแบบอาหาร: หม่าล่าปิ้งย่างเตาถ่าน, ต้มซุปหม่าล่า (ขั้นต่ำ 45 บาท ฟรีน้ำซุป หากไม่ถึง 45 บาท บวกค่าน้ำซุป 5 บาท), ของทานเล่น\n"
            . "- ระดับความเผ็ด: เผ็ดน้อย, เผ็ดกลาง, เผ็ดมาก, เผ็ดชาสะใจ (แยกพริกได้)\n"
            . "- เมนูพร้อมขาย & สต็อกสดตอนนี้: " . ($menuStockSummary ?: 'เนื้อโคขุน, หมูสามชั้นพันเห็ดเข็มทอง, ลูกชิ้น, ไส้กรอกไก่') . "\n"
            . (!empty($outOfStockList) ? "- เมนูที่หมดชั่วคราว: {$outOfStockList}\n" : '')
            . "\n[ข้อมูลลูกค้า]\n"
            . "{$orderContext}{$rewardContext}\n\n"
            . "[กฎการตอบ]\n"
            . "1. ตอบให้ตรงประเด็น ชัดเจน สุภาพ กระชับ (1-3 ประโยคเป็นหลัก ไม่ตอบยาวเกินไป)\n"
            . "2. หากลูกค้าถามเรื่องคิว สถานะออเดอร์ สต็อกสินค้าคงเหลือ หรือแต้มสะสม ให้ใช้ข้อมูลจริงข้างต้นตอบอย่างแม่นยำ\n"
            . "3. หากลูกค้าส่งรูปภาพ (เช่น สลิปโอนเงิน หรือรูปอาหาร) ให้ตรวจสอบรายละเอียดหลักในภาพแล้วตอบรับอย่างสุภาพ\n"
            . "4. หากลูกค้าถามเรื่องที่เกินขอบเขต หรือต้องการคุยกับเจ้าของร้าน ให้แจ้งว่าทางร้านบันทึกเรื่องไว้ให้แล้ว แอดมินจะติดต่อกลับโดยตรงครับ";

        // 4. Retrieve recent chat history (last 4 messages, excluding the current message being answered)
        $historyQuery = ChatMessage::query();
        if ($order && !empty($order->order_no)) {
            $historyQuery->where('order_no', $order->order_no);
        } else {
            $historyQuery->where('session_id', $sessionId);
        }
        if ($excludeMessageId) {
            $historyQuery->where('id', '<', $excludeMessageId);
        }
        $recentMsgs = $historyQuery
            ->orderBy('id', 'desc')
            ->take(4)
            ->get()
            ->reverse();

        $contents = [];

        foreach ($recentMsgs as $m) {
            $role = ($m->sender === 'customer') ? 'user' : 'model';
            $text = $m->message ?: ($m->image_url ? '[แนบรูปภาพ]' : '');
            if (!empty($text)) {
                $contents[] = [
                    'role' => $role,
                    'parts' => [['text' => $text]]
                ];
            }
        }

        // Add current user prompt
        $currentParts = [];
        if (!empty($userMessage)) {
            $currentParts[] = ['text' => $userMessage];
        }
        if (!empty($imageUrl)) {
            $parsedUrl = parse_url($imageUrl, PHP_URL_PATH) ?: $imageUrl;
            $relPath = ltrim($parsedUrl, '/');
            $localPath = public_path($relPath);
            $inlineMime = null;
            $inlineBase64 = null;

            if (is_file($localPath) && filesize($localPath) < 4000000) {
                $inlineMime = mime_content_type($localPath) ?: 'image/jpeg';
                $inlineBase64 = base64_encode(file_get_contents($localPath));
            } else {
                $mediaKey = str_starts_with($relPath, 'media/') ? substr($relPath, 6) : $relPath;
                $mediaRecord = UploadedMedia::findByKey($mediaKey);
                if ($mediaRecord && !empty($mediaRecord->data_base64)) {
                    $inlineMime = $mediaRecord->mime_type ?: 'image/jpeg';
                    $inlineBase64 = $mediaRecord->data_base64;
                }
            }

            if ($inlineBase64) {
                $currentParts[] = [
                    'inline_data' => [
                        'mime_type' => $inlineMime,
                        'data' => $inlineBase64,
                    ]
                ];
            } else {
                $currentParts[] = ['text' => '[ลูกค้าส่งรูปภาพ: ' . $imageUrl . ']'];
            }
        }

        if (empty($currentParts)) {
            return null;
        }

        $contents[] = [
            'role' => 'user',
            'parts' => $currentParts
        ];

        // 5. Call Gemini API (Free-Tier Flash lineup prioritized for speed & zero cost)
        $candidateModels = ['gemini-3.8-flash', 'gemini-3.5-flash-lite', 'gemini-2.5-flash', 'gemini-flash-lite-latest'];

        foreach ($candidateModels as $model) {
            try {
                $response = Http::withoutVerifying()
                    ->timeout(6)
                    ->withHeaders(['Content-Type' => 'application/json'])
                    ->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}", [
                        'systemInstruction' => [
                            'parts' => [
                                ['text' => $systemInstruction]
                            ]
                        ],
                        'contents' => $contents,
                        'generationConfig' => [
                            'temperature' => 0.7,
                            'maxOutputTokens' => 300,
                        ]
                    ]);

                if ($response->successful()) {
                    $json = $response->json();
                    $replyText = $json['candidates'][0]['content']['parts'][0]['text'] ?? null;
                    if (!empty($replyText)) {
                        return trim($replyText);
                    }
                }
            } catch (\Throwable $ex) {
                Log::warning("Gemini chat model {$model} attempt failed: " . $ex->getMessage());
            }
        }

        return null;
    }

    /**
     * Rule-based fallback auto-reply if Gemini API is unavailable or offline.
     */
    protected function getRuleBasedReply(?string $userMessage, ?string $imageUrl, ?Order $order): string
    {
        $userText = mb_strtolower($userMessage ?? '');

        if (str_contains($userText, 'ถึงไหน') || str_contains($userText, 'สถานะ') || str_contains($userText, 'คิว') || str_contains($userText, 'เสร็จยัง')) {
            $statusText = 'รอยืนยัน';
            $qNum = '-';
            if ($order) {
                $statusMap = [
                    'pending' => 'รอร้านค้ายืนยันคำสั่งซื้อ',
                    'confirmed' => 'ร้านรับออเดอร์แล้ว กำลังรอคิวขึ้นเตา',
                    'cooking' => '🔥 กำลังย่างเตาถ่าน / ต้มซุปในครัว',
                    'ready' => '🎉 ทำเสร็จแล้ว พร้อมให้รับที่หน้าร้านได้เลยครับ!',
                    'completed' => '✅ ส่งมอบอาหารเรียบร้อยแล้ว',
                ];
                $statusText = $statusMap[$order->status] ?? $order->status;
                $qNum = $order->queue_number;
            }
            return "ขณะนี้ออเดอร์คิว [{$qNum}] อยู่ในสถานะ: \"{$statusText}\" ครับ ทางร้านกำลังเร่งทำให้เต็มที่ครับ 🙏";
        } elseif (str_contains($userText, 'พริก') || str_contains($userText, 'เผ็ด') || str_contains($userText, 'ชา') || str_contains($userText, 'ซอส')) {
            return "รับทราบครับ! ทางร้านแจ้งเตาปิ้งย่างเพื่อปรับความเผ็ดชาและรสชาติตามที่คุณลูกค้าต้องการเรียบร้อยครับ 🌶️🔥";
        } elseif (str_contains($userText, 'ที่อยู่') || str_contains($userText, 'ร้านอยู่') || str_contains($userText, 'พิกัด') || str_contains($userText, 'แผนที่')) {
            return "📍 ร้านหม่าล่าสตรีท ตั้งอยู่หน้าตลาดสตรีทฟู้ด ใกล้สี่แยก มีที่จอดรถหน้าร้านสะดวกสบาย เปิดทุกวัน 16:00 - 23:00 น. ครับ";
        } elseif (!empty($imageUrl)) {
            return "ได้รับรูปภาพเรียบร้อยแล้วครับ ขอบคุณที่ส่งภาพให้ทางร้านตรวจสอบครับ 📸✨";
        } elseif (str_contains($userText, 'สวัสดี') || str_contains($userText, 'ดีครับ') || str_contains($userText, 'ดีค่ะ')) {
            return "สวัสดีครับ! หากต้องการสอบถามรายการอาหาร หรือปรับเปลี่ยนอะไรในออเดอร์ แจ้งไว้ได้เลยนะครับ 🍢";
        } else {
            return "รับทราบข้อความครับ ร้านหม่าล่าสตรีทได้รับข้อความของคุณแล้ว และยินดีดูแลคุณลูกค้าอย่างเต็มที่ครับ 🙏✨";
        }
    }

    /**
     * Upload and compress chat photo to URL.
     */
    public function uploadChatImage(Request $request): JsonResponse
    {
        $destDir = public_path('assets/chat');
        if (!file_exists($destDir)) {
            mkdir($destDir, 0777, true);
        }

        // 1. Base64 (from HTML5 Canvas client compressor)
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
                $filename = 'chat_' . time() . '_' . Str::random(8) . '.' . $ext;
                file_put_contents($destDir . '/' . $filename, $decoded);
                $url = asset('assets/chat/' . $filename);
                return response()->json([
                    'success' => true,
                    'url' => $url,
                    'filename' => $filename,
                ]);
            }
        }

        // 2. Direct File Upload
        if ($request->hasFile('image_file')) {
            $file = $request->file('image_file');
            if ($file->isValid()) {
                $ext = strtolower($file->getClientOriginalExtension()) ?: 'jpg';
                $filename = 'chat_' . time() . '_' . Str::random(8) . '.' . $ext;
                $file->move($destDir, $filename);
                $url = asset('assets/chat/' . $filename);
                return response()->json([
                    'success' => true,
                    'url' => $url,
                    'filename' => $filename,
                ]);
            }
        }

        return response()->json(['success' => false, 'message' => 'ไม่พบไฟล์รูปภาพ'], 422);
    }

    /**
     * Customer Rewards Screen (Loyalty points: 1 order = 1 pt, 5 pts = 1 free stick, review = +1 pt).
     */
    public function rewards(Request $request): View
    {
        $clientIp = $this->getClientIp($request);
        $ipProfile = $this->getSavedCustomerProfileByIp($clientIp);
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
                $this->saveCustomerProfileByIp($clientIp, ['customer_phone' => $phone]);
            }
        }
        $hasIpSavedPhone = !empty($ipProfile['customer_phone']) || ($queryPhone !== '' && $queryPhone !== '089-123-4567');

        $reward = CustomerReward::firstOrCreate(
            ['customer_phone' => $phone],
            [
                'customer_name' => 'ลูกค้าประจำหม่าล่าสตรีท',
                'points' => 3, // Initial friendly starting stamps for demonstration
                'total_stamps' => 3,
                'free_skewers_redeemed' => 0,
            ]
        );

        $vouchers = RewardRedemption::where('customer_phone', $phone)
            ->latest('id')
            ->get();

        $reviews = CustomerReview::latest('id')->take(20)->get();

        // Seed sample reviews if empty
        if ($reviews->isEmpty()) {
            $sampleReviews = [
                [
                    'customer_name' => 'คุณพิมลภัส (ลูกค้าประจำ)',
                    'customer_phone' => '081-xxx-5678',
                    'order_no' => 'MS-ONL-20261110-001',
                    'rating' => 5,
                    'favorite_dishes' => 'หมูสามชั้น, เอ็นไก่, น้ำซุปหม่าล่าเข้มข้น',
                    'comment' => 'หม่าล่าอร่อยมากกก เผ็ดชาถึงใจ ย่างเตาถ่านหอมกรุ่น สั่งมากินกับเพื่อนทุกอาทิตย์เลยค่ะ ได้แต้มสะสมแลกฟรีอีก คุ้มมาก!',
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
                    'comment' => 'ครบ 5 แต้มแลกหม่าล่าฟรี 1 ไม้ได้จริง ยื่นคูปองให้พนักงานได้เลย บริการดีประทับใจสุดๆ ค่ะ ⭐⭐⭐⭐⭐',
                    'image_url' => asset('assets/menu/cheese-tofu.jpg'),
                    'bonus_points' => 1,
                ],
            ];
            foreach ($sampleReviews as $s) {
                CustomerReview::create($s);
            }
            $reviews = CustomerReview::latest('id')->take(20)->get();
        }

        $recentOrders = Order::where('customer_phone', $phone)->orWhere('customer_phone', $cleanPhone)->latest('id')->take(5)->get();

        return view('online.rewards', compact('reward', 'vouchers', 'reviews', 'recentOrders', 'phone', 'hasIpSavedPhone'));
    }

    /**
     * AJAX Lookup Customer Rewards by Phone.
     */
    public function lookupRewards(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'phone' => 'required|string|max:50',
        ]);
        $phone = trim($validated['phone']);
        $reward = CustomerReward::firstOrCreate(
            ['customer_phone' => $phone],
            ['customer_name' => 'ลูกค้า', 'points' => 0, 'total_stamps' => 0, 'free_skewers_redeemed' => 0]
        );
        session(['customer_phone' => $phone]);
        $this->saveCustomerProfileByIp($this->getClientIp($request), ['customer_phone' => $phone]);

        $vouchers = RewardRedemption::where('customer_phone', $phone)->latest('id')->get();

        return response()->json([
            'success' => true,
            'reward' => $reward,
            'vouchers' => $vouchers,
        ]);
    }

    /**
     * Submit customer review and award +1 loyalty point instantly.
     */
    public function submitReview(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'customer_name' => 'required|string|max:100',
            'customer_phone' => 'required|string|max:50',
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'required|string|max:1000',
            'favorite_dishes' => 'nullable|string|max:255',
            'image_url' => 'nullable|string|max:500',
            'order_no' => 'nullable|string|max:100',
        ]);

        $phone = trim($validated['customer_phone']);

        $review = CustomerReview::create([
            'customer_name' => $validated['customer_name'],
            'customer_phone' => $phone,
            'rating' => (int) $validated['rating'],
            'comment' => $validated['comment'],
            'favorite_dishes' => $validated['favorite_dishes'] ?? null,
            'image_url' => $validated['image_url'] ?? null,
            'order_no' => $validated['order_no'] ?? null,
            'bonus_points' => 1,
        ]);

        // Reward customer with +1 point for review!
        $reward = CustomerReward::firstOrCreate(
            ['customer_phone' => $phone],
            ['customer_name' => $validated['customer_name'], 'points' => 0, 'total_stamps' => 0, 'free_skewers_redeemed' => 0]
        );
        $reward->increment('points', 1);
        $reward->increment('total_stamps', 1);
        if (!empty($validated['customer_name'])) {
            $reward->customer_name = $validated['customer_name'];
            $reward->save();
        }

        return response()->json([
            'success' => true,
            'message' => 'ขอบคุณสำหรับรีวิว! คุณได้รับแต้มสะสมเพิ่ม +1 แต้มเรียบร้อยแล้ว',
            'review' => $review,
            'points' => $reward->points,
            'total_stamps' => $reward->total_stamps,
        ]);
    }

    /**
     * Redeem 5 loyalty points for 1 Free Skewer voucher.
     */
    public function redeemReward(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'phone' => 'required|string|max:50',
        ]);

        $phone = trim($validated['phone']);
        $reward = CustomerReward::where('customer_phone', $phone)->first();

        if (!$reward || $reward->points < 5) {
            return response()->json([
                'success' => false,
                'message' => 'แต้มสะสมของคุณยังไม่ครบ 5 แต้ม (ปัจจุบันมี ' . ($reward ? $reward->points : 0) . ' แต้ม)',
            ], 422);
        }

        // Deduct 5 points and generate voucher
        $reward->decrement('points', 5);
        $reward->increment('free_skewers_redeemed', 1);

        $voucherCode = 'FREE-' . strtoupper(Str::random(6));

        $redemption = RewardRedemption::create([
            'customer_phone' => $phone,
            'voucher_code' => $voucherCode,
            'reward_title' => 'ฟรีหม่าล่า 1 ไม้ (เลือกรสชาติและระดับความเผ็ดได้ตามใจชอบ)',
            'points_spent' => 5,
            'status' => 'active',
            'expires_at' => Carbon::now()->addDays(30),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'แลกรับสิทธิ์สำเร็จ! รับคูปองฟรีหม่าล่า 1 ไม้ รหัส: ' . $voucherCode,
            'voucher' => $redemption,
            'new_points' => $reward->points,
        ]);
    }

    /**
     * Grab Food Live Order Tracking View.
     */
    public function track(string $order_no): View
    {
        $order = Order::with('items')->where('order_no', $order_no)->firstOrFail();
        return view('online.track', compact('order'));
    }

    /**
     * Live JSON status endpoint for AJAX poll in Grab tracker.
     */
    public function statusJson(string $order_no): JsonResponse
    {
        $order = Order::where('order_no', $order_no)->firstOrFail();

        return response()->json([
            'status' => $order->status,
            'queue_number' => $order->queue_number,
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
        if ($name === '' && $phone === '' && $address === '') {
            return null;
        }

        return [
            'customer_name' => $name,
            'customer_phone' => $phone,
            'customer_address' => $address,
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
        ];
    }

    private function saveCustomerProfileByIp(string $ip, array $data, string $deviceKey = ''): array
    {
        $existing = $this->getSavedCustomerProfileByIp($ip, $deviceKey);

        $profile = [
            'customer_name' => array_key_exists('customer_name', $data) ? trim((string) ($data['customer_name'] ?? '')) : $existing['customer_name'],
            'customer_phone' => array_key_exists('customer_phone', $data) ? trim((string) ($data['customer_phone'] ?? '')) : $existing['customer_phone'],
            'customer_address' => array_key_exists('customer_address', $data) ? trim((string) ($data['customer_address'] ?? '')) : $existing['customer_address'],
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
