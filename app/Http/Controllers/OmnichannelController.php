<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\ChatMessage;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\SocialConversation;
use App\Services\OmnichannelChatService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;

class OmnichannelController extends Controller
{
    public function __construct(protected OmnichannelChatService $chatService)
    {
    }

    /**
     * Unified thread list combining MalaStreet Web/Order threads AND Social/External Delivery conversations.
     */
    public static function buildUnifiedThreads(?string $channelFilter = null, ?string $search = null, ?int $limit = 60): array
    {
        $threads = collect();
        $hasExtCol = Schema::hasColumn('orders', 'external_platform');
        $hasSocialTbl = Schema::hasTable('social_conversations');

        $recentOrders = Order::with('items')->latest('id')->take(40)->get();
        foreach ($recentOrders as $ord) {
            $chKey = ($hasExtCol && !empty($ord->external_platform))
                ? strtolower((string) $ord->external_platform)
                : 'web';

            $lastMsg = ChatMessage::where(function ($q) use ($ord) {
                $q->where('order_no', $ord->order_no);
                if (!empty($ord->customer_phone)) {
                    $q->orWhere('customer_phone', $ord->customer_phone);
                }
            })->latest('id')->first();

            $unread = ChatMessage::where('order_no', $ord->order_no)
                ->where('sender', 'customer')
                ->where('is_read', false)
                ->count();

            $isActive = in_array($ord->status, ['pending', 'confirmed', 'cooking', 'ready'], true);
            $isRecent = $lastMsg && $lastMsg->created_at && $lastMsg->created_at->gt(now()->subHours(12));
            $lastAt = $lastMsg?->created_at ?: $ord->created_at;
            $preview = $lastMsg?->message
                ?: ($lastMsg?->image_url ? '[ส่งรูปภาพ]' : ('สั่งอาหาร ' . ($ord->items->first()?->product_name ?? 'หม่าล่า') . '...'));

            $meta = SocialConversation::getChannelMeta($chKey);

            $threads->push([
                'thread_type' => 'order',
                'thread_key' => $ord->order_no,
                'order_no' => $ord->order_no,
                'order_id' => $ord->id,
                'queue_number' => $ord->queue_number,
                'external_order_id' => $hasExtCol ? ($ord->external_order_id ?? null) : null,
                'channel' => $chKey,
                'channel_meta' => $meta,
                'customer_name' => $ord->customer_name ?: ($chKey === 'web' ? 'ลูกค้าออนไลน์' : $meta['label']),
                'customer_phone' => $ord->customer_phone,
                'ip_address' => $ord->ip_address ?: '127.0.0.1',
                'total_amount' => (float) $ord->total_amount,
                'order_status' => $ord->status,
                'payment_status' => $ord->payment_status,
                'last_message' => $preview,
                'last_message_sender' => $lastMsg?->sender,
                'last_message_at' => $lastAt ? $lastAt->toIso8601String() : null,
                'time_hm' => $lastAt ? $lastAt->timezone('Asia/Bangkok')->format('H:i') . ' น.' : '',
                'unread_count' => $unread,
                'is_online' => ($isActive || $isRecent),
                'sort_ts' => $lastAt ? $lastAt->timestamp : 0,
            ]);
        }

        if ($hasSocialTbl) {
            $socialRows = SocialConversation::with('linkedOrder.items')
                ->orderByDesc('last_message_at')
                ->orderByDesc('id')
                ->take(50)
                ->get();

            foreach ($socialRows as $sc) {
                if (!empty($sc->linked_order_no) && $threads->firstWhere('order_no', $sc->linked_order_no)) {
                    // Merge unread/last message details into linked order thread if social conversation came later
                    $threads = $threads->map(function ($t) use ($sc) {
                        if (($t['order_no'] ?? null) === $sc->linked_order_no) {
                            $t['social_thread_key'] = $sc->thread_key;
                            $t['external_user_id'] = $sc->external_user_id;
                            $t['channel'] = $sc->channel;
                            $t['channel_meta'] = SocialConversation::getChannelMeta($sc->channel);
                            $t['unread_count'] = max((int) $t['unread_count'], (int) $sc->unread_count);
                            $scTs = $sc->last_message_at ? $sc->last_message_at->timestamp : 0;
                            if ($scTs >= ($t['sort_ts'] ?? 0) && !empty($sc->last_message)) {
                                $t['last_message'] = $sc->last_message;
                                $t['last_message_sender'] = $sc->last_message_sender;
                                $t['last_message_at'] = $sc->last_message_at->toIso8601String();
                                $t['time_hm'] = $sc->last_message_at->timezone('Asia/Bangkok')->format('H:i') . ' น.';
                                $t['sort_ts'] = $scTs;
                            }
                        }
                        return $t;
                    });
                    continue;
                }

                $meta = SocialConversation::getChannelMeta($sc->channel);
                $lastAt = $sc->last_message_at ?: $sc->updated_at;
                $isRecent = $lastAt && $lastAt->gt(now()->subHours(12));

                $threads->push([
                    'thread_type' => 'social',
                    'thread_key' => $sc->thread_key,
                    'social_thread_key' => $sc->thread_key,
                    'external_user_id' => $sc->external_user_id,
                    'order_no' => $sc->linked_order_no,
                    'order_id' => $sc->linked_order_id,
                    'queue_number' => $sc->linkedOrder?->queue_number,
                    'external_order_id' => $sc->metadata['external_order_id'] ?? null,
                    'channel' => $sc->channel,
                    'channel_meta' => $meta,
                    'customer_name' => $sc->customer_name ?: ($meta['label'] . ' User'),
                    'customer_phone' => $sc->customer_phone,
                    'ip_address' => null,
                    'total_amount' => (float) ($sc->linkedOrder?->total_amount ?? 0),
                    'order_status' => $sc->linkedOrder?->status,
                    'payment_status' => $sc->linkedOrder?->payment_status,
                    'last_message' => $sc->last_message ?: 'ข้อความใหม่',
                    'last_message_sender' => $sc->last_message_sender ?: 'customer',
                    'last_message_at' => $lastAt ? $lastAt->toIso8601String() : null,
                    'time_hm' => $lastAt ? $lastAt->timezone('Asia/Bangkok')->format('H:i') . ' น.' : '',
                    'unread_count' => (int) $sc->unread_count,
                    'is_online' => $isRecent || $sc->unread_count > 0,
                    'sort_ts' => $lastAt ? $lastAt->timestamp : 0,
                ]);
            }
        }

        $allSorted = $threads->sortByDesc('sort_ts')->values();

        // Channel counts across all threads (before filtering)
        $channelCounts = [
            'all' => $allSorted->count(),
            'web' => 0,
            'line' => 0,
            'facebook' => 0,
            'instagram' => 0,
            'tiktok' => 0,
            'delivery' => 0,
            'grabfood' => 0,
            'shopeefood' => 0,
            'lineman' => 0,
        ];
        $channelUnread = array_fill_keys(array_keys($channelCounts), 0);

        foreach ($allSorted as $item) {
            $ch = $item['channel'];
            $u = (int) ($item['unread_count'] ?? 0);
            $channelUnread['all'] += $u;
            if (isset($channelCounts[$ch])) {
                $channelCounts[$ch]++;
                $channelUnread[$ch] += $u;
            }
            if (in_array($ch, ['grabfood', 'shopeefood', 'lineman'], true)) {
                $channelCounts['delivery']++;
                $channelUnread['delivery'] += $u;
            }
        }

        $filtered = $allSorted;
        if ($channelFilter && $channelFilter !== 'all') {
            if ($channelFilter === 'delivery') {
                $filtered = $filtered->filter(fn ($t) => in_array($t['channel'], ['grabfood', 'shopeefood', 'lineman'], true));
            } else {
                $filtered = $filtered->filter(fn ($t) => $t['channel'] === $channelFilter);
            }
        }
        if ($search !== null && trim($search) !== '') {
            $q = mb_strtolower(trim($search), 'UTF-8');
            $filtered = $filtered->filter(function ($t) use ($q) {
                $hay = mb_strtolower(implode(' ', [
                    $t['customer_name'] ?? '',
                    $t['queue_number'] ?? '',
                    $t['order_no'] ?? '',
                    $t['external_order_id'] ?? '',
                    $t['external_user_id'] ?? '',
                    $t['customer_phone'] ?? '',
                    $t['ip_address'] ?? '',
                    $t['last_message'] ?? '',
                    $t['channel_meta']['label'] ?? '',
                ]), 'UTF-8');
                return str_contains($hay, $q);
            });
        }

        return [
            'threads' => $filtered->take($limit ?? 60)->values()->all(),
            'counts' => $channelCounts,
            'unread' => $channelUnread,
        ];
    }

    public static function getIntegrationStatusSummary(): array
    {
        $webhookCfg = PaymentWebhookController::getWebhookConfig();
        $metaVerifyToken = Setting::get('omnichannel_meta_verify_token');
        if (empty($metaVerifyToken)) {
            $metaVerifyToken = 'ms_meta_' . Str::random(16);
            Setting::set('omnichannel_meta_verify_token', $metaVerifyToken, 'omnichannel');
        }

        return [
            'line_configured' => !empty(Setting::get('omnichannel_line_channel_token')),
            'fb_configured' => !empty(Setting::get('omnichannel_fb_page_token')),
            'ig_configured' => !empty(Setting::get('omnichannel_ig_access_token')) || !empty(Setting::get('omnichannel_fb_page_token')),
            'tiktok_configured' => !empty(Setting::get('omnichannel_tiktok_access_token')),
            'delivery_webhook_url' => url('/webhooks/delivery/order'),
            'line_webhook_url' => url('/webhooks/chat/line'),
            'meta_webhook_url' => url('/webhooks/chat/meta'),
            'tiktok_webhook_url' => url('/webhooks/chat/tiktok'),
            'webhook_secret' => $webhookCfg['secret'],
            'meta_verify_token' => $metaVerifyToken,
        ];
    }

    /**
     * Dedicated Multi-Platform Admin Omnichannel Chat Window.
     */
    public function omnichannelChat(Request $request): View
    {
        $selectedChannel = strtolower((string) $request->query('channel', 'all'));
        $selectedThreadKey = trim((string) $request->query('thread', $request->query('order_no', '')));

        $bundle = self::buildUnifiedThreads($selectedChannel === 'all' ? null : $selectedChannel);
        $threads = collect($bundle['threads']);
        $channelCounts = $bundle['counts'];
        $channelUnread = $bundle['unread'];

        if ($selectedThreadKey === '' && $threads->isNotEmpty()) {
            $selectedThreadKey = (string) $threads->first()['thread_key'];
        }

        $activeThread = $threads->first(fn ($t) => $t['thread_key'] === $selectedThreadKey || ($t['order_no'] ?? null) === $selectedThreadKey)
            ?: $threads->first();

        $activeOrder = (!empty($activeThread['order_no']))
            ? Order::with('items')->where('order_no', $activeThread['order_no'])->first()
            : null;

        $messages = collect();
        if ($activeThread) {
            $messages = $this->fetchMessagesForThread($activeThread['thread_key'], $activeThread['order_no'] ?? null);
            $this->markThreadRead($activeThread['thread_key'], $activeThread['order_no'] ?? null);
        }

        $aiAutoReplyEnabled = filter_var(Setting::get('chat_ai_auto_reply_enabled', '1'), FILTER_VALIDATE_BOOLEAN);
        $hasGeminiKey = !empty($this->chatService->resolveGeminiKey());
        $integrationStatus = self::getIntegrationStatusSummary();
        $activeProducts = Product::where('is_available', true)->orderBy('sort_order')->get(['id', 'name', 'price_per_stick', 'image_url', 'stock_sticks']);

        return view('pos.omnichannel_chat', compact(
            'threads',
            'channelCounts',
            'channelUnread',
            'selectedChannel',
            'activeThread',
            'activeOrder',
            'messages',
            'aiAutoReplyEnabled',
            'hasGeminiKey',
            'integrationStatus',
            'activeProducts'
        ));
    }

    public function threadsJson(Request $request): JsonResponse
    {
        $channel = $request->query('channel');
        $search = $request->query('q');
        $bundle = self::buildUnifiedThreads($channel, $search);

        return response()->json([
            'success' => true,
            'threads' => $bundle['threads'],
            'counts' => $bundle['counts'],
            'unread' => $bundle['unread'],
        ]);
    }

    public function messagesJson(Request $request): JsonResponse
    {
        $threadKey = trim((string) $request->query('thread_key', $request->query('order_no', '')));
        if ($threadKey === '') {
            return response()->json(['success' => true, 'messages' => []]);
        }

        $social = Schema::hasTable('social_conversations')
            ? SocialConversation::with('linkedOrder.items')->where('thread_key', $threadKey)->first()
            : null;
        $orderNo = $social?->linked_order_no ?: (!str_contains($threadKey, ':') ? $threadKey : null);
        $order = $orderNo ? Order::with('items')->where('order_no', $orderNo)->first() : null;

        $messages = $this->fetchMessagesForThread($threadKey, $orderNo);
        $this->markThreadRead($threadKey, $orderNo);

        return response()->json([
            'success' => true,
            'thread_key' => $threadKey,
            'channel' => $social?->channel ?? (($order && !empty($order->external_platform)) ? $order->external_platform : 'web'),
            'channel_meta' => SocialConversation::getChannelMeta($social?->channel ?? (($order && !empty($order->external_platform)) ? $order->external_platform : 'web')),
            'order' => $order,
            'messages' => $messages,
        ]);
    }

    /**
     * Send admin reply to EITHER web order thread OR social platform thread (+ outbound API push).
     */
    public function sendReply(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'thread_key' => 'nullable|string|max:140',
            'order_no' => 'nullable|string|max:100',
            'channel' => 'nullable|string|max:32',
            'message' => 'nullable|string|max:2000',
            'image_url' => 'nullable|string|max:500',
        ]);

        if (empty($validated['message']) && empty($validated['image_url'])) {
            return response()->json(['success' => false, 'message' => 'กรุณากรอกข้อความหรือแนบรูปภาพ'], 422);
        }

        $threadKey = trim((string) ($validated['thread_key'] ?? $validated['order_no'] ?? ''));
        $social = Schema::hasTable('social_conversations') && $threadKey !== ''
            ? SocialConversation::where('thread_key', $threadKey)->first()
            : null;

        $orderNo = $validated['order_no'] ?? $social?->linked_order_no ?? (!str_contains($threadKey, ':') ? $threadKey : null);
        $order = $orderNo ? Order::where('order_no', $orderNo)->first() : null;
        $channel = strtolower(trim((string) ($validated['channel'] ?? $social?->channel ?? ($order?->external_platform ?? 'web'))));

        $msgData = [
            'session_id' => $threadKey ?: session()->getId(),
            'order_id' => $order?->id,
            'order_no' => $order?->order_no,
            'customer_name' => $social?->customer_name ?? $order?->customer_name ?? 'ลูกค้า',
            'customer_phone' => $social?->customer_phone ?? $order?->customer_phone,
            'ip_address' => $order?->ip_address,
            'sender' => 'shop',
            'message' => $validated['message'] ?? null,
            'image_url' => $validated['image_url'] ?? null,
            'is_read' => true,
        ];
        if (Schema::hasColumn('chat_messages', 'channel')) {
            $msgData['channel'] = $channel;
            $msgData['channel_thread_id'] = $threadKey ?: $order?->order_no;
        }
        $chatMsg = ChatMessage::create($msgData);

        if ($social) {
            $social->last_message = $validated['message'] ?? '[ส่งรูปภาพ]';
            $social->last_message_sender = 'shop';
            $social->last_message_at = Carbon::now();
            $social->unread_count = 0;
            $social->save();
        }

        $dispatch = ['dispatched' => false, 'reason' => 'local_web'];
        if ($channel !== 'web' && $social?->external_user_id) {
            $dispatch = $this->chatService->dispatchOutboundMessage(
                $channel,
                $social->external_user_id,
                $validated['message'] ?? null,
                $validated['image_url'] ?? null
            );
        }

        return response()->json([
            'success' => true,
            'message' => $chatMsg,
            'dispatch' => $dispatch,
        ]);
    }

    /**
     * AI Draft suggestion for active thread without auto-sending.
     */
    public function aiSuggestReply(Request $request): JsonResponse
    {
        $threadKey = trim((string) $request->input('thread_key', ''));
        $social = Schema::hasTable('social_conversations') && $threadKey !== ''
            ? SocialConversation::where('thread_key', $threadKey)->first()
            : null;
        $orderNo = $request->input('order_no') ?: $social?->linked_order_no ?: (!str_contains($threadKey, ':') ? $threadKey : null);
        $order = $orderNo ? Order::where('order_no', $orderNo)->first() : null;
        $channel = $social?->channel ?? $order?->external_platform ?? 'web';

        $msgs = $this->fetchMessagesForThread($threadKey, $orderNo);
        $lastCustomerMsg = $msgs->where('sender', 'customer')->last();

        $suggestion = $this->chatService->generateSmartReply(
            $lastCustomerMsg?->message ?: 'สวัสดีครับ',
            $lastCustomerMsg?->image_url,
            $order,
            $threadKey ?: ($orderNo ?: 'draft'),
            null,
            $channel
        );

        return response()->json([
            'success' => true,
            'suggestion' => $suggestion,
        ]);
    }

    /**
     * Create a Kitchen Display order directly from a Social Chat thread (e.g. Instagram DM / LINE / ShopeeFood).
     */
    public function createOrderFromChat(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'thread_key' => 'required|string|max:140',
            'channel' => 'nullable|string|max:32',
            'customer_name' => 'nullable|string|max:120',
            'external_order_id' => 'nullable|string|max:100',
            'notes' => 'nullable|string|max:500',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'nullable|integer',
            'items.*.product_name' => 'required|string|max:200',
            'items.*.quantity_sticks' => 'required|integer|min:1',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.cooking_type' => 'nullable|string|in:grill,soup',
        ]);

        $social = SocialConversation::where('thread_key', $validated['thread_key'])->first();
        $platform = strtolower(trim((string) ($validated['channel'] ?? $social?->channel ?? 'line')));

        $order = $this->chatService->createKitchenOrderFromChannel([
            'platform' => $platform,
            'customer_name' => $validated['customer_name'] ?? $social?->customer_name,
            'customer_phone' => $social?->customer_phone,
            'external_order_id' => $validated['external_order_id'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'items' => $validated['items'],
        ]);

        if ($social) {
            $social->linked_order_id = $order->id;
            $social->linked_order_no = $order->order_no;
            $social->save();
            ChatMessage::where('channel_thread_id', $social->thread_key)->update([
                'order_id' => $order->id,
                'order_no' => $order->order_no,
            ]);
        }

        return response()->json([
            'success' => true,
            'order' => $order,
            'message' => "สร้างออเดอร์คิว {$order->queue_number} เข้าจอครัวเรียบร้อยแล้ว!",
        ]);
    }

    /**
     * Simulate or test an inbound social/delivery chat from Admin UI cleanly.
     */
    public function simulateInboundMessage(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'channel' => 'required|string|in:line,facebook,instagram,tiktok,grabfood,shopeefood,lineman',
            'customer_name' => 'required|string|max:120',
            'message' => 'required|string|max:1000',
            'external_order_id' => 'nullable|string|max:80',
        ]);

        $slugUser = Str::slug($validated['customer_name']) ?: 'guest';
        $extUserId = 'sim_' . $slugUser;
        $threadKey = $validated['channel'] . ':' . $extUserId;

        $result = $this->chatService->ingestInboundSocialMessage([
            'channel' => $validated['channel'],
            'thread_key' => $threadKey,
            'external_user_id' => $extUserId,
            'customer_name' => $validated['customer_name'],
            'message' => $validated['message'],
            'metadata' => !empty($validated['external_order_id']) ? ['external_order_id' => $validated['external_order_id']] : [],
        ]);

        return response()->json([
            'success' => true,
            'thread_key' => $threadKey,
            'conversation' => $result['conversation'],
            'inbound_message' => $result['inbound_message'],
            'bot_reply' => $result['bot_reply'],
        ]);
    }

    /**
     * Save Omnichannel Tokens & Secrets in persistent Settings.
     */
    public function saveIntegrationSettings(Request $request): JsonResponse
    {
        $keys = [
            'omnichannel_line_channel_token',
            'omnichannel_line_channel_secret',
            'omnichannel_fb_page_token',
            'omnichannel_ig_access_token',
            'omnichannel_tiktok_access_token',
            'omnichannel_meta_verify_token',
        ];

        foreach ($keys as $key) {
            if ($request->has($key)) {
                Setting::set($key, trim((string) $request->input($key, '')), 'omnichannel');
            }
        }

        AuditLog::record('omnichannel', 'update', 'บันทึกการตั้งค่า Webhook/Token ช่องทางโซเชียล', 'omnichannel_settings');

        return response()->json([
            'success' => true,
            'message' => 'บันทึกการตั้งค่าเชื่อมต่อระบบเรียบร้อยแล้ว',
            'status' => self::getIntegrationStatusSummary(),
        ]);
    }

    /**
     * AI Parse External Delivery bill text or tablet screenshot into menu items.
     */
    public function parseExternalDeliveryAi(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'platform' => 'required|string|in:grabfood,shopeefood,lineman,other_delivery',
            'raw_text' => 'nullable|string|max:4000',
            'image_base64' => 'nullable|string',
        ]);

        if (empty($validated['raw_text']) && empty($validated['image_base64'])) {
            return response()->json(['success' => false, 'message' => 'กรุณาวางข้อความออเดอร์ หรืออัปโหลดภาพหน้าจอบิลจากแอปไรเดอร์'], 422);
        }

        $parsed = $this->chatService->parseExternalDeliveryOrder(
            $validated['raw_text'] ?? null,
            $validated['image_base64'] ?? null,
            $validated['platform']
        );

        return response()->json([
            'success' => true,
            'parsed' => $parsed,
        ]);
    }

    /**
     * Import External Delivery order directly into KDS & Inventory (from Modal or Quick Import).
     */
    public function importExternalDelivery(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'platform' => 'required|string|in:grabfood,shopeefood,lineman,other_delivery',
            'external_order_id' => 'nullable|string|max:100',
            'customer_name' => 'nullable|string|max:120',
            'notes' => 'nullable|string|max:500',
            'raw_text' => 'nullable|string|max:4000',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'nullable|integer',
            'items.*.product_name' => 'required|string|max:200',
            'items.*.quantity_sticks' => 'required|integer|min:1',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.cooking_type' => 'nullable|string|in:grill,soup',
            'items.*.spiciness_level' => 'nullable|string|max:30',
        ]);

        $order = $this->chatService->createKitchenOrderFromChannel($validated);

        // Also register note thread in Omnichannel Chat so delivery alerts/notes are searchable in Chat Hub
        if (!empty($validated['notes']) || !empty($validated['external_order_id'])) {
            $extCode = $validated['external_order_id'] ?: $order->queue_number;
            $notePreview = $validated['notes'] ?: "ออเดอร์เข้าใหม่จาก " . SocialConversation::getChannelMeta($validated['platform'])['label'];
            SocialConversation::updateOrCreate(
                ['thread_key' => $validated['platform'] . ':' . $extCode],
                [
                    'channel' => $validated['platform'],
                    'external_user_id' => $extCode,
                    'customer_name' => $order->customer_name,
                    'linked_order_id' => $order->id,
                    'linked_order_no' => $order->order_no,
                    'last_message' => $notePreview,
                    'last_message_sender' => 'customer',
                    'last_message_at' => Carbon::now(),
                    'unread_count' => 1,
                    'is_ai_enabled' => false,
                    'metadata' => ['external_order_id' => $extCode],
                ]
            );
        }

        AuditLog::record(
            'kitchen',
            'create',
            'รับออเดอร์ Delivery ภายนอกเข้าจอครัว',
            $order->order_no,
            'order',
            $order->id,
            ['platform' => $validated['platform'], 'external_order_id' => $validated['external_order_id'] ?? null]
        );

        return response()->json([
            'success' => true,
            'order' => $order,
            'message' => "นำเข้าออเดอร์คิว {$order->queue_number} เข้าจอครัว และตัดสต็อกเรียบร้อยแล้ว!",
        ]);
    }

    // ==================== EXTERNAL PUBLIC WEBHOOKS (CSRF EXEMPT) ====================

    public function handleLineWebhook(Request $request): JsonResponse
    {
        $channelSecret = trim((string) Setting::get('omnichannel_line_channel_secret', ''));
        if ($channelSecret !== '') {
            $sig = (string) $request->header('X-Line-Signature', '');
            $expected = base64_encode(hash_hmac('sha256', (string) $request->getContent(), $channelSecret, true));
            if ($sig === '' || !hash_equals($expected, $sig)) {
                return response()->json(['success' => false, 'message' => 'Invalid LINE signature'], 401);
            }
        }

        $events = $request->input('events', []);
        $processed = 0;
        if (is_array($events)) {
            foreach ($events as $ev) {
                if (($ev['type'] ?? '') !== 'message') {
                    continue;
                }
                $userId = (string) ($ev['source']['userId'] ?? 'line_user');
                $msgType = $ev['message']['type'] ?? 'text';
                $text = $msgType === 'text' ? ($ev['message']['text'] ?? '') : "[LINE {$msgType}]";

                $this->chatService->ingestInboundSocialMessage([
                    'channel' => 'line',
                    'external_user_id' => $userId,
                    'customer_name' => 'ลูกค้า LINE (' . substr($userId, -5) . ')',
                    'message' => $text,
                    'external_message_id' => (string) ($ev['message']['id'] ?? ''),
                    'reply_token' => $ev['replyToken'] ?? null,
                ]);
                $processed++;
            }
        }

        return response()->json(['success' => true, 'processed' => $processed]);
    }

    public function verifyMetaWebhook(Request $request): Response
    {
        $verifyToken = trim((string) Setting::get('omnichannel_meta_verify_token', ''));
        $mode = $request->query('hub_mode') ?? $request->input('hub.mode');
        $token = $request->query('hub_verify_token') ?? $request->input('hub.verify_token');
        $challenge = (string) ($request->query('hub_challenge') ?? $request->input('hub.challenge', ''));

        if ($mode === 'subscribe' && $verifyToken !== '' && hash_equals($verifyToken, (string) $token)) {
            return response($challenge, 200);
        }

        return response('Forbidden', 403);
    }

    public function handleMetaWebhook(Request $request): JsonResponse
    {
        $objectType = strtolower((string) $request->input('object', 'page'));
        $channel = $objectType === 'instagram' ? 'instagram' : 'facebook';
        $entries = $request->input('entry', []);
        $processed = 0;

        if (is_array($entries)) {
            foreach ($entries as $entry) {
                $messaging = $entry['messaging'] ?? [];
                foreach ($messaging as $event) {
                    if (!isset($event['message']) || !empty($event['message']['is_echo'])) {
                        continue;
                    }
                    $senderId = (string) ($event['sender']['id'] ?? 'meta_user');
                    $text = trim((string) ($event['message']['text'] ?? ''));
                    $imgUrl = $event['message']['attachments'][0]['payload']['url'] ?? null;
                    if ($text === '' && empty($imgUrl)) {
                        $text = '[ข้อความแนบสื่อจาก ' . strtoupper($channel) . ']';
                    }

                    $this->chatService->ingestInboundSocialMessage([
                        'channel' => $channel,
                        'external_user_id' => $senderId,
                        'customer_name' => ($channel === 'instagram' ? 'ลูกค้า IG (' : 'ลูกค้า FB (') . substr($senderId, -5) . ')',
                        'message' => $text,
                        'image_url' => $imgUrl,
                        'external_message_id' => (string) ($event['message']['mid'] ?? ''),
                    ]);
                    $processed++;
                }
            }
        }

        return response()->json(['success' => true, 'channel' => $channel, 'processed' => $processed]);
    }

    public function handleTiktokWebhook(Request $request): JsonResponse
    {
        $userId = (string) ($request->input('user_openid') ?? $request->input('sender_id') ?? 'tt_user');
        $rawContent = $request->input('content');
        $contentArr = is_string($rawContent) ? json_decode($rawContent, true) : (is_array($rawContent) ? $rawContent : []);
        $text = trim((string) ($contentArr['text'] ?? $request->input('text') ?? $request->input('message') ?? ''));

        if ($text !== '') {
            $this->chatService->ingestInboundSocialMessage([
                'channel' => 'tiktok',
                'external_user_id' => $userId,
                'customer_name' => 'ลูกค้า TikTok (' . substr($userId, -5) . ')',
                'message' => $text,
                'external_message_id' => (string) ($contentArr['message_id'] ?? ''),
            ]);
        }

        return response()->json(['success' => true]);
    }

    /**
     * External Delivery Webhook (Android Notification Bridge / Aggregator Middleware for GrabFood / ShopeeFood / LINE MAN).
     */
    public function handleDeliveryWebhook(Request $request): JsonResponse
    {
        $config = PaymentWebhookController::getWebhookConfig();
        $secret = (string) ($request->header('X-Webhook-Secret') ?: $request->input('secret') ?: $request->query('secret', ''));
        if ($secret === '' || !hash_equals($config['secret'], $secret)) {
            return response()->json(['success' => false, 'message' => 'Unauthorized delivery webhook secret'], 401);
        }

        $rawText = trim((string) ($request->input('message') ?? $request->input('notification') ?? $request->input('text') ?? ''));
        $rawHay = mb_strtolower($rawText . ' ' . (string) $request->input('app_name', '') . ' ' . (string) $request->input('platform', ''));

        $platform = strtolower(trim((string) $request->input('platform', '')));
        if (!in_array($platform, ['grabfood', 'shopeefood', 'lineman'], true)) {
            if (str_contains($rawHay, 'grab')) {
                $platform = 'grabfood';
            } elseif (str_contains($rawHay, 'shopee')) {
                $platform = 'shopeefood';
            } elseif (str_contains($rawHay, 'line man') || str_contains($rawHay, 'lineman') || str_contains($rawHay, 'wongnai')) {
                $platform = 'lineman';
            } else {
                $platform = 'grabfood';
            }
        }

        $items = $request->input('items');
        $parsedMeta = ['external_order_id' => $request->input('external_order_id'), 'customer_name' => $request->input('customer_name'), 'notes' => $request->input('notes')];

        if (!is_array($items) || count($items) === 0) {
            $parsed = $this->chatService->parseExternalDeliveryOrder($rawText, null, $platform);
            $items = $parsed['items'];
            $parsedMeta['external_order_id'] = $parsedMeta['external_order_id'] ?: ($parsed['external_order_id'] ?? null);
            $parsedMeta['customer_name'] = $parsedMeta['customer_name'] ?: ($parsed['customer_name'] ?? null);
            if (empty($parsedMeta['notes']) && $rawText !== '') {
                $parsedMeta['notes'] = mb_substr($rawText, 0, 400);
            }
        }

        // If webhook came from a short notification without recognizable product lines, store an immediate alert card item so the kitchen sees it!
        if (empty($items)) {
            $items = [[
                'product_id' => null,
                'product_name' => 'ออเดอร์แจ้งเตือนจาก ' . SocialConversation::getChannelMeta($platform)['label'] . ' (ตรวจสอบรายละเอียดในแอปไรเดอร์)',
                'quantity_sticks' => 1,
                'unit_price' => max(0, (float) $request->input('total_amount', 0)),
                'cooking_type' => 'grill',
                'spiciness_level' => 'medium',
            ]];
        }

        $order = $this->chatService->createKitchenOrderFromChannel([
            'platform' => $platform,
            'external_order_id' => $parsedMeta['external_order_id'],
            'customer_name' => $parsedMeta['customer_name'],
            'notes' => $parsedMeta['notes'],
            'raw_text' => $rawText,
            'total_amount' => $request->input('total_amount'),
            'items' => $items,
        ]);

        return response()->json([
            'success' => true,
            'order_id' => $order->id,
            'order_no' => $order->order_no,
            'queue_number' => $order->queue_number,
            'platform' => $platform,
        ]);
    }

    private function fetchMessagesForThread(?string $threadKey, ?string $orderNo)
    {
        $hasThreadCol = Schema::hasColumn('chat_messages', 'channel_thread_id');

        return ChatMessage::where(function ($q) use ($threadKey, $orderNo, $hasThreadCol) {
            if ($orderNo) {
                $q->where('order_no', $orderNo);
            }
            if ($hasThreadCol && $threadKey) {
                $q->orWhere('channel_thread_id', $threadKey);
            }
        })->orderBy('created_at', 'asc')->orderBy('id', 'asc')->get();
    }

    private function markThreadRead(?string $threadKey, ?string $orderNo): void
    {
        if ($orderNo) {
            ChatMessage::where('order_no', $orderNo)->where('sender', 'customer')->where('is_read', false)->update(['is_read' => true]);
        }
        if ($threadKey && Schema::hasColumn('chat_messages', 'channel_thread_id')) {
            ChatMessage::where('channel_thread_id', $threadKey)->where('sender', 'customer')->where('is_read', false)->update(['is_read' => true]);
        }
        if ($threadKey && Schema::hasTable('social_conversations')) {
            SocialConversation::where('thread_key', $threadKey)->update(['unread_count' => 0]);
        }
    }
}
