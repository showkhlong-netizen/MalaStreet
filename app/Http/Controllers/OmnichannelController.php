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
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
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
            $metaPagesRaw = json_decode((string) Setting::get('omnichannel_meta_pages_cache', '[]'), true);
            $metaPagesById = [];
            if (is_array($metaPagesRaw)) {
                foreach ($metaPagesRaw as $mp) {
                    if (!empty($mp['id'])) {
                        $metaPagesById[(string) $mp['id']] = $mp;
                    }
                }
            }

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
                            if (empty($t['customer_avatar']) && !empty($sc->metadata['customer_avatar'])) {
                                $t['customer_avatar'] = $sc->metadata['customer_avatar'];
                            }
                            if (empty($t['page_name']) && !empty($sc->metadata['page_name'])) {
                                $t['page_name'] = $sc->metadata['page_name'];
                            }
                            if (empty($t['page_avatar']) && !empty($sc->metadata['page_avatar'])) {
                                $t['page_avatar'] = $sc->metadata['page_avatar'];
                            }
                        }
                        return $t;
                    });
                    continue;
                }

                $meta = SocialConversation::getChannelMeta($sc->channel);
                $lastAt = $sc->last_message_at ?: $sc->updated_at;
                $isRecent = $lastAt && $lastAt->gt(now()->subHours(12));
                $pageId = trim((string) ($sc->metadata['page_id'] ?? ''));
                $cachedPage = $pageId !== '' ? ($metaPagesById[$pageId] ?? null) : null;
                $pageName = trim((string) ($sc->metadata['page_name'] ?? ($cachedPage['name'] ?? '')));
                $pageAvatar = trim((string) ($sc->metadata['page_avatar'] ?? ($cachedPage['avatar'] ?? '')));
                $customerAvatar = trim((string) ($sc->metadata['customer_avatar'] ?? ''));

                $threads->push([
                    'thread_type' => 'social',
                    'thread_key' => $sc->thread_key,
                    'social_thread_key' => $sc->thread_key,
                    'external_user_id' => $sc->external_user_id,
                    'order_no' => $sc->linked_order_no,
                    'order_id' => $sc->linked_order_id,
                    'queue_number' => $sc->linkedOrder?->queue_number,
                    'external_order_id' => $sc->metadata['external_order_id'] ?? null,
                    'page_id' => $pageId !== '' ? $pageId : null,
                    'page_name' => $pageName !== '' ? $pageName : null,
                    'page_avatar' => $pageAvatar !== '' ? $pageAvatar : null,
                    'channel' => $sc->channel,
                    'channel_meta' => $meta,
                    'customer_name' => $sc->customer_name ?: ($meta['label'] . ' User'),
                    'customer_avatar' => $customerAvatar !== '' ? $customerAvatar : null,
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
            'social' => 0,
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
            if (in_array($ch, ['line', 'facebook', 'instagram', 'tiktok'], true)) {
                $channelCounts['social']++;
                $channelUnread['social'] += $u;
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
            } elseif ($channelFilter === 'social') {
                $filtered = $filtered->filter(fn ($t) => in_array($t['channel'], ['line', 'facebook', 'instagram', 'tiktok'], true));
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
                    $t['page_name'] ?? '',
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

    public static function resolveMetaAppId(): string
    {
        return trim((string) (Setting::get('omnichannel_meta_app_id') ?: config('services.meta.app_id', '')));
    }

    public static function resolveMetaAppSecret(): string
    {
        return trim((string) (Setting::get('omnichannel_meta_app_secret') ?: config('services.meta.app_secret', '')));
    }

    public static function resolveMetaConfigId(): string
    {
        return trim((string) (Setting::get('omnichannel_meta_config_id') ?: config('services.meta.config_id', '')));
    }

    public static function resolveIgUnifiedConfigId(): string
    {
        $saved = trim((string) Setting::get('omnichannel_ig_unified_config_id', ''));
        if ($saved !== '') {
            return $saved;
        }
        $configured = trim((string) config('services.meta.ig_unified_config_id', ''));
        return $configured !== '' ? $configured : self::resolveMetaConfigId();
    }

    public static function resolveMetaGraphVersion(): string
    {
        $ver = trim((string) config('services.meta.graph_version', 'v21.0'));
        return $ver !== '' ? $ver : 'v21.0';
    }

    public static function resolveTiktokClientKey(): string
    {
        return trim((string) (Setting::get('omnichannel_tiktok_client_key') ?: config('services.tiktok.client_key', '')));
    }

    public static function resolveTiktokClientSecret(): string
    {
        return trim((string) (Setting::get('omnichannel_tiktok_client_secret') ?: config('services.tiktok.client_secret', '')));
    }

    public static function resolveInstagramAppId(): string
    {
        return trim((string) (Setting::get('omnichannel_ig_app_id') ?: config('services.instagram.app_id', '')));
    }

    public static function resolveInstagramAppSecret(): string
    {
        return trim((string) (Setting::get('omnichannel_ig_app_secret') ?: config('services.instagram.app_secret', '')));
    }

    private function resolveTokenAndHostForSocialConversation(?SocialConversation $sc): array
    {
        $meta = ($sc && is_array($sc->metadata)) ? $sc->metadata : [];
        $channel = strtolower((string) ($sc?->channel ?? 'facebook'));
        $igSource = strtolower(trim((string) ($meta['ig_source'] ?? '')));
        $igAccId = trim((string) ($meta['ig_account_id'] ?? ($meta['page_id'] ?? '')));

        if ($channel === 'instagram' && $igAccId !== '') {
            $standalone = json_decode((string) Setting::get('omnichannel_ig_standalone_accounts', '{}'), true) ?: [];
            $acc = is_array($standalone[$igAccId] ?? null) ? $standalone[$igAccId] : null;
            $authMode = strtolower(trim((string) ($acc['auth_mode'] ?? 'ig_direct')));

            if ($igSource === 'meta_unified' || ($acc !== null && $authMode === 'meta_unified' && empty($meta['page_id']))) {
                return [
                    'token' => $this->chatService->resolveValidInstagramAccountToken($igAccId),
                    'host' => 'https://graph.facebook.com',
                    'ig_source' => 'meta_unified',
                    'ig_id' => $igAccId,
                ];
            }

            if ($igSource === 'ig_direct' || ($acc !== null && empty($meta['page_id']))) {
                return [
                    'token' => $this->chatService->resolveValidInstagramAccountToken($igAccId),
                    'host' => 'https://graph.instagram.com',
                    'ig_source' => 'ig_direct',
                    'ig_id' => $igAccId,
                ];
            }
        }

        return [
            'token' => $this->resolveMetaPageToken((string) ($meta['page_id'] ?? '')),
            'host' => 'https://graph.facebook.com',
            'ig_source' => $igSource ?: 'meta_page',
            'ig_id' => $igAccId,
        ];
    }

    private function refreshCombinedIgSummarySettings(array $connectedPageIds, array $fullPages): void
    {
        $standalone = json_decode((string) Setting::get('omnichannel_ig_standalone_accounts', '{}'), true) ?: [];
        $igConnectedIds = json_decode((string) Setting::get('omnichannel_ig_connected_ids', '[]'), true);
        if (!is_array($igConnectedIds)) {
            $igConnectedIds = [];
        }
        $igConnectedIds = array_values(array_unique(array_filter(array_map('strval', $igConnectedIds), fn ($id) => isset($standalone[$id]))));

        $igIds = [];
        $igUsernames = [];
        $primaryIgToken = '';

        foreach ($connectedPageIds as $cid) {
            $page = $fullPages[(string) $cid] ?? null;
            if (!is_array($page)) {
                continue;
            }
            if (!empty($page['ig_id'])) {
                $igIds[] = (string) $page['ig_id'];
                if ($primaryIgToken === '' && !empty($page['access_token'])) {
                    $primaryIgToken = (string) $page['access_token'];
                }
            }
            if (!empty($page['ig_username'])) {
                $igUsernames[] = ltrim((string) $page['ig_username'], '@');
            }
        }

        foreach ($igConnectedIds as $igCid) {
            $acc = $standalone[$igCid] ?? null;
            if (!is_array($acc)) {
                continue;
            }
            $igIds[] = (string) ($acc['id'] ?? $igCid);
            if (!empty($acc['username'])) {
                $igUsernames[] = ltrim((string) $acc['username'], '@');
            }
            if ($primaryIgToken === '' && !empty($acc['access_token'])) {
                $primaryIgToken = (string) $acc['access_token'];
            }
        }

        $igUsernames = array_values(array_unique(array_filter($igUsernames)));
        Setting::set('omnichannel_ig_account_id', (string) ($igIds[0] ?? ''), 'omnichannel');
        Setting::set('omnichannel_ig_username', implode(', @', $igUsernames), 'omnichannel');
        Setting::set('omnichannel_ig_access_token', $primaryIgToken, 'omnichannel');
    }

    public static function getIntegrationStatusSummary(): array
    {
        $webhookCfg = PaymentWebhookController::getWebhookConfig();
        $metaVerifyToken = Setting::get('omnichannel_meta_verify_token');
        if (empty($metaVerifyToken)) {
            $metaVerifyToken = 'ms_meta_' . Str::random(16);
            Setting::set('omnichannel_meta_verify_token', $metaVerifyToken, 'omnichannel');
        }

        $metaAppId = self::resolveMetaAppId();
        $metaAppSecret = self::resolveMetaAppSecret();
        $metaConfigId = self::resolveMetaConfigId();
        $igUnifiedConfigId = self::resolveIgUnifiedConfigId();
        $igAppId = self::resolveInstagramAppId();
        $igAppSecret = self::resolveInstagramAppSecret();
        $tiktokClientKey = self::resolveTiktokClientKey();
        $tiktokClientSecret = self::resolveTiktokClientSecret();
        $metaPages = json_decode((string) Setting::get('omnichannel_meta_pages_cache', '[]'), true);
        $connectedPageIds = json_decode((string) Setting::get('omnichannel_fb_connected_page_ids', '[]'), true);
        if (!is_array($connectedPageIds)) {
            $connectedPageIds = [];
        }
        $primaryPageId = trim((string) Setting::get('omnichannel_fb_page_id', ''));
        if (empty($connectedPageIds) && $primaryPageId !== '') {
            $connectedPageIds = [$primaryPageId];
        }

        $standaloneRaw = json_decode((string) Setting::get('omnichannel_ig_standalone_accounts', '{}'), true) ?: [];
        $igConnectedIds = json_decode((string) Setting::get('omnichannel_ig_connected_ids', '[]'), true);
        if (!is_array($igConnectedIds)) {
            $igConnectedIds = [];
        }
        $igConnectedIds = array_values(array_unique(array_filter(array_map('strval', $igConnectedIds))));

        $igPublicAccounts = [];
        foreach ($standaloneRaw as $igKey => $acc) {
            if (!is_array($acc)) {
                continue;
            }
            $expDays = null;
            if (!empty($acc['expires_at'])) {
                try {
                    $expDays = max(0, (int) Carbon::now()->diffInDays(Carbon::parse((string) $acc['expires_at']), false));
                } catch (\Throwable $ignored) {
                }
            }
            $igPublicAccounts[] = [
                'id' => (string) ($acc['id'] ?? $igKey),
                'username' => (string) ($acc['username'] ?? ''),
                'name' => (string) ($acc['name'] ?? ($acc['username'] ?? 'Instagram')),
                'avatar' => (string) ($acc['avatar'] ?? ''),
                'auth_mode' => (string) ($acc['auth_mode'] ?? 'ig_direct'),
                'expires_at' => $acc['expires_at'] ?? null,
                'expires_days_left' => $expDays,
                'connected_at' => $acc['connected_at'] ?? null,
            ];
        }

        $hasMetaLinkedIg = !empty(Setting::get('omnichannel_ig_account_id')) && !empty(Setting::get('omnichannel_fb_page_token'));
        $hasStandaloneIg = !empty($igConnectedIds) && !empty($igPublicAccounts);

        return [
            'line_configured' => !empty(Setting::get('omnichannel_line_channel_token')),
            'line_channel_id' => trim((string) Setting::get('omnichannel_line_channel_id', '')),
            'line_has_secret' => !empty(Setting::get('omnichannel_line_channel_secret')),
            'fb_configured' => !empty(Setting::get('omnichannel_fb_page_token')),
            'fb_page_id' => $primaryPageId,
            'fb_page_name' => trim((string) Setting::get('omnichannel_fb_page_name', '')),
            'fb_page_avatar' => trim((string) Setting::get('omnichannel_fb_page_avatar', '')),
            'fb_connected_page_ids' => array_values(array_unique(array_filter(array_map('strval', $connectedPageIds)))),
            'ig_configured' => !empty(Setting::get('omnichannel_ig_access_token')) || $hasMetaLinkedIg || $hasStandaloneIg,
            'ig_account_id' => trim((string) Setting::get('omnichannel_ig_account_id', '')),
            'ig_username' => trim((string) Setting::get('omnichannel_ig_username', '')),
            'ig_app_configured' => $igAppId !== '' && $igAppSecret !== '',
            'ig_app_id' => $igAppId,
            'ig_has_secret' => $igAppSecret !== '',
            'ig_unified_config_id' => $igUnifiedConfigId,
            'ig_redirect_uri' => route('pos.omnichannel.oauth.instagram.callback'),
            'ig_standalone_accounts' => $igPublicAccounts,
            'ig_connected_ids' => $igConnectedIds,
            'meta_app_configured' => $metaAppId !== '' && $metaAppSecret !== '',
            'meta_app_id' => $metaAppId,
            'meta_config_id' => $metaConfigId,
            'meta_has_secret' => $metaAppSecret !== '',
            'meta_webhook_subscribed' => filter_var(Setting::get('omnichannel_meta_webhook_subscribed', '0'), FILTER_VALIDATE_BOOLEAN),
            'meta_pages' => is_array($metaPages) ? $metaPages : [],
            'meta_redirect_uri' => route('pos.omnichannel.oauth.meta.callback'),
            'meta_avatar_diag' => trim((string) Setting::get('omnichannel_meta_avatar_diag', '')),
            'tiktok_configured' => !empty(Setting::get('omnichannel_tiktok_access_token')),
            'tiktok_app_configured' => $tiktokClientKey !== '' && $tiktokClientSecret !== '',
            'tiktok_client_key' => $tiktokClientKey,
            'tiktok_has_secret' => $tiktokClientSecret !== '',
            'tiktok_open_id' => trim((string) Setting::get('omnichannel_tiktok_open_id', '')),
            'tiktok_display_name' => trim((string) Setting::get('omnichannel_tiktok_display_name', '')),
            'tiktok_redirect_uri' => route('pos.omnichannel.oauth.tiktok.callback'),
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
        $presentedMessages = collect();
        if ($activeThread) {
            $messages = $this->fetchMessagesForThread($activeThread['thread_key'], $activeThread['order_no'] ?? null);
            $presentedMessages = $this->chatService->presentThreadMessages(
                $messages,
                $activeThread['page_name'] ?? null,
                $activeThread['channel'] ?? 'web',
                $activeThread['customer_avatar'] ?? null
            );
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
            'presentedMessages',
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

        $pageId = trim((string) ($social?->metadata['page_id'] ?? ''));
        $pageName = trim((string) ($social?->metadata['page_name'] ?? ''));
        $pageAvatar = trim((string) ($social?->metadata['page_avatar'] ?? ''));
        if ($pageId !== '' && ($pageAvatar === '' || $pageName === '')) {
            $metaPagesRaw = json_decode((string) Setting::get('omnichannel_meta_pages_cache', '[]'), true) ?: [];
            foreach ($metaPagesRaw as $mp) {
                if ((string) ($mp['id'] ?? '') === $pageId) {
                    if ($pageAvatar === '') {
                        $pageAvatar = trim((string) ($mp['avatar'] ?? ''));
                    }
                    if ($pageName === '') {
                        $pageName = trim((string) ($mp['name'] ?? ''));
                    }
                    break;
                }
            }
        }

        $effChannel = $social?->channel ?? (($order && !empty($order->external_platform)) ? $order->external_platform : 'web');
        $customerAvatar = trim((string) ($social?->metadata['customer_avatar'] ?? ''));

        // On-demand profile picture refresh & stale/old Meta/IG thread history sync when opened by an admin
        if (!$request->boolean('silent', false) && $social && in_array($effChannel, ['facebook', 'instagram'], true)) {
            $nowTs = Carbon::now()->timestamp;
            $fbConvId = trim((string) ($social->metadata['fb_conversation_id'] ?? ''));
            $lastAttempt = (int) ($social->metadata['customer_avatar_attempted_at'] ?? 0);
            $avatarExpiring = $customerAvatar !== '' && $this->isMetaCdnUrlExpiringSoon($customerAvatar, $nowTs);
            $authMeta = null;
            $resolveAuthMeta = function () use (&$authMeta, $social): array {
                if ($authMeta === null) {
                    $authMeta = $this->resolveTokenAndHostForSocialConversation($social);
                }
                return $authMeta;
            };

            if (($customerAvatar === '' && ($nowTs - $lastAttempt) > 30) || ($avatarExpiring && ($nowTs - $lastAttempt) > 30)) {
                $ctxAuth = $resolveAuthMeta();
                $pageToken = (string) ($ctxAuth['token'] ?? '');
                $graphHost = (string) ($ctxAuth['host'] ?? 'https://graph.facebook.com');
                $extUid = trim((string) ($social->external_user_id ?? ''));
                if ($pageToken !== '' && $extUid !== '') {
                    $metaArr = is_array($social->metadata) ? $social->metadata : [];
                    $metaArr['customer_avatar_attempted_at'] = $nowTs;
                    $prof = $this->fetchMetaCustomerProfile($extUid, $pageToken, $effChannel, $fbConvId, false, $graphHost);
                    if (!empty($prof['avatar'])) {
                        $customerAvatar = $prof['avatar'];
                        $metaArr['customer_avatar'] = $customerAvatar;
                        $metaArr['customer_avatar_fetched_at'] = $nowTs;
                        Setting::set('omnichannel_meta_avatar_diag', '', 'omnichannel');
                    } elseif ($avatarExpiring && empty($prof['avatar'])) {
                        unset($metaArr['customer_avatar']);
                        $customerAvatar = '';
                    }
                    if (!empty($prof['name']) && (empty($social->customer_name) || str_starts_with($social->customer_name, 'ลูกค้า '))) {
                        $social->customer_name = $prof['name'];
                    }
                    $social->metadata = $metaArr;
                    $social->save();
                }
            }

            // Re-sync this specific conversation from Meta/IG when stale/never-synced so old chats heal timestamps & refresh CDN media URLs
            $lastThreadSync = (int) ($social->metadata['thread_synced_at'] ?? 0);
            if ($fbConvId !== '' && ($nowTs - $lastThreadSync) > 120) {
                $ctxAuth = $resolveAuthMeta();
                $pageToken = (string) ($ctxAuth['token'] ?? '');
                $graphHost = (string) ($ctxAuth['host'] ?? 'https://graph.facebook.com');
                if ($pageToken !== '') {
                    $metaArr = is_array($social->metadata) ? $social->metadata : [];
                    $metaArr['thread_synced_at'] = $nowTs;
                    $social->metadata = $metaArr;
                    $social->save();

                    try {
                        $fullPages = json_decode((string) Setting::get('omnichannel_meta_pages_tokens', '{}'), true) ?: [];
                        $graphVersion = self::resolveMetaGraphVersion();
                        $res = Http::withoutVerifying()->timeout(8)->get("{$graphHost}/{$graphVersion}/{$fbConvId}/messages", [
                            'fields' => 'id,message,created_time,from,to,is_unsupported,attachments{id,name,mime_type,size,file_url,image_data,video_data,generic_template},shares{id,name,description,link}',
                            'limit' => 50,
                            'access_token' => $pageToken,
                        ]);
                        if (!$res->successful() && (int) ($res->json('error.code') ?? 0) === 100) {
                            $res = Http::withoutVerifying()->timeout(8)->get("{$graphHost}/{$graphVersion}/{$fbConvId}/messages", [
                                'fields' => 'id,message,created_time,from,attachments{id,name,mime_type,size,file_url,image_data,video_data}',
                                'limit' => 50,
                                'access_token' => $pageToken,
                            ]);
                        }
                        if ($res->successful() && is_array($res->json('data')) && !empty($res->json('data'))) {
                            $pageInfo = $fullPages[$pageId] ?? ($fullPages['me'] ?? []);
                            $summary = ['conversations' => 0, 'messages' => 0, 'updated_messages' => 0, 'errors' => []];
                            $this->processMetaConversationMessages($social, $res->json('data'), [
                                'channel' => $effChannel,
                                'page_id' => $pageId !== '' ? $pageId : (string) ($pageInfo['id'] ?? ''),
                                'ig_id' => trim((string) ($ctxAuth['ig_id'] ?? ($pageInfo['ig_id'] ?? ''))),
                                'ig_username' => trim((string) ($social->metadata['ig_username'] ?? ($pageInfo['ig_username'] ?? ''))),
                                'page_name' => $pageName !== '' ? $pageName : (string) ($pageInfo['name'] ?? ($effChannel === 'instagram' ? 'Instagram' : 'Facebook Page')),
                                'page_token' => $pageToken,
                                'graph_host' => $graphHost,
                                'customer_id' => (string) ($social->external_user_id ?? ''),
                                'customer_name' => (string) ($social->customer_name ?? ''),
                                'graph_version' => $graphVersion,
                                'light_mode' => false,
                            ], $summary);
                            $social->refresh();
                            $customerAvatar = trim((string) ($social->metadata['customer_avatar'] ?? $customerAvatar));
                        }
                    } catch (\Throwable $e) {
                        Log::warning("On-demand thread sync failed ({$fbConvId}): " . $e->getMessage());
                    }
                }
            }
        }

        $messages = $this->chatService->presentThreadMessages(
            $this->fetchMessagesForThread($threadKey, $orderNo),
            $pageName !== '' ? $pageName : null,
            $effChannel,
            $customerAvatar !== '' ? $customerAvatar : null
        );
        if (!$request->boolean('silent', false)) {
            $this->markThreadRead($threadKey, $orderNo);
        }

        return response()->json([
            'success' => true,
            'thread_key' => $threadKey,
            'channel' => $effChannel,
            'channel_meta' => SocialConversation::getChannelMeta($effChannel),
            'page_name' => $pageName !== '' ? $pageName : null,
            'page_avatar' => $pageAvatar !== '' ? $pageAvatar : null,
            'customer_name' => $social?->customer_name ?? $order?->customer_name ?? null,
            'customer_avatar' => $customerAvatar !== '' ? $customerAvatar : null,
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

        $pageName = trim((string) ($social?->metadata['page_name'] ?? ''));
        $senderDisplay = trim((string) ($request->user()?->name ?? ''));
        if ($senderDisplay === '') {
            $senderDisplay = $pageName !== '' ? $pageName : ($channel === 'web' ? 'ร้านหม่าล่าสตรีท' : 'แอดมินร้าน');
        }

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
        if (Schema::hasColumn('chat_messages', 'sender_name')) {
            $msgData['sender_name'] = $senderDisplay;
            $msgData['message_type'] = 'text';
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
                $validated['image_url'] ?? null,
                null,
                $social->metadata['page_id'] ?? null,
                is_array($social->metadata) ? $social->metadata : []
            );

            if (!empty($dispatch['external_message_id']) && Schema::hasColumn('chat_messages', 'external_message_id')) {
                $chatMsg->external_message_id = $dispatch['external_message_id'];
                $chatMsg->save();
            }
        }

        return response()->json([
            'success' => true,
            'message' => $chatMsg,
            'dispatch' => $dispatch,
        ]);
    }

    /**
     * Delete a specific message from chat history and refresh thread preview.
     */
    public function deleteMessage(Request $request, ChatMessage $message): JsonResponse
    {
        $threadKey = (string) ($message->channel_thread_id ?: $message->order_no ?: $message->session_id);
        $orderNo = $message->order_no;
        $deletedId = $message->id;
        $message->delete();

        if ($threadKey !== '' && Schema::hasTable('social_conversations')) {
            $sc = SocialConversation::where('thread_key', $threadKey)->first();
            if ($sc) {
                $latest = $this->fetchMessagesForThread($threadKey, $orderNo)->last();
                if ($latest) {
                    $sc->last_message = $latest->message ?: '[ส่งรูปภาพ]';
                    $sc->last_message_sender = $latest->sender ?: 'customer';
                    $sc->last_message_at = $latest->created_at ?: Carbon::now();
                } else {
                    $sc->last_message = 'ไม่มีข้อความ';
                    $sc->last_message_sender = 'shop';
                }
                $sc->save();
            }
        }

        AuditLog::record('omnichannel', 'delete', "ลบข้อความแชท #{$deletedId} ในห้อง {$threadKey}", 'chat_message', 'chat_message', $deletedId);

        return response()->json([
            'success' => true,
            'deleted_id' => $deletedId,
            'message' => 'ลบข้อความออกจากระบบเรียบร้อยแล้ว',
        ]);
    }

    /**
     * Inspect a customer bank slip image (or correlated slip card) and cache parsed details cleanly.
     */
    public function inspectSlipMessage(Request $request, ChatMessage $message): JsonResponse
    {
        $threadKey = (string) ($message->channel_thread_id ?: $message->order_no ?: $message->session_id);
        $fallbackImg = trim((string) $request->input('slip_image', ''));
        if ($fallbackImg === '' && empty($message->image_url) && $threadKey !== '') {
            $msgs = $this->fetchMessagesForThread($threadKey, $message->order_no);
            $fallbackImg = (string) ($msgs->filter(fn ($m) => !empty($m->image_url))->last()?->image_url ?? '');
        }

        $result = $this->chatService->inspectSlipImage($message, $fallbackImg !== '' ? $fallbackImg : null);
        $fresh = $message->fresh() ?: $message;

        return response()->json([
            'success' => true,
            'ai_scanned' => (bool) ($result['ai_scanned'] ?? false),
            'cached' => (bool) ($result['cached'] ?? false),
            'message' => (string) ($result['message'] ?? ''),
            'slip_details' => $result['slip_details'] ?? null,
            'meta_payload' => $result['meta_payload'] ?? $fresh->meta_payload,
            'presented' => $this->chatService->presentChatMessage($fresh, null, $fresh->channel ?? 'web'),
        ]);
    }

    /**
     * AI-read/summarize a PDF, JPG, PNG, or TXT attachment inside a chat message and cache summary.
     */
    public function inspectFileMessage(Request $request, ChatMessage $message): JsonResponse
    {
        $idx = max(0, min(20, (int) $request->input('attachment_index', 0)));
        $result = $this->chatService->inspectDocumentOrMediaFile($message, $idx);
        $fresh = $message->fresh() ?: $message;

        return response()->json([
            'success' => true,
            'ai_scanned' => (bool) ($result['ai_scanned'] ?? false),
            'cached' => (bool) ($result['cached'] ?? false),
            'message' => (string) ($result['message'] ?? ''),
            'file_summary' => $result['file_summary'] ?? null,
            'meta_payload' => $result['meta_payload'] ?? $fresh->meta_payload,
            'presented' => $this->chatService->presentChatMessage($fresh, null, $fresh->channel ?? 'web'),
        ]);
    }

    /**
     * Securely proxy external Meta/LINE or UploadedMedia assets inline (PDF, JPG, PNG, MP4, MP3) with nosniff.
     */
    public function streamMessageMedia(Request $request, ChatMessage $message): Response
    {
        $idx = max(0, min(20, (int) $request->query('idx', 0)));
        $download = $request->boolean('download', false);
        $meta = is_array($message->meta_payload) ? $message->meta_payload : [];
        $atts = is_array($meta['attachments'] ?? null) ? $meta['attachments'] : [];
        $picked = $atts[$idx] ?? null;

        $targetUrl = trim((string) ($picked['url'] ?? ($idx === 0 ? ($meta['file_url'] ?? ($meta['video_url'] ?? ($meta['audio_url'] ?? ($message->image_url ?? '')))) : '')));
        if ($targetUrl === '') {
            abort(404, 'ไม่พบไฟล์สื่อในข้อความนี้');
        }

        $filename = trim((string) ($picked['file_name'] ?? ($meta['file_name'] ?? 'attachment')));
        $filename = preg_replace('/[^\p{L}\p{N}\s._-]+/u', '_', $filename) ?: 'attachment';
        $preferredMime = strtolower(trim((string) ($picked['mime_type'] ?? '')));

        $media = $this->chatService->resolveSafeExternalMedia($targetUrl, true, 8388608);
        if (!$media) {
            $relPath = ltrim((string) parse_url($targetUrl, PHP_URL_PATH), '/');
            if (str_starts_with($relPath, 'storage/') && Storage::disk('public')->exists(substr($relPath, 8))) {
                $rawBytes = Storage::disk('public')->get(substr($relPath, 8));
                $media = [
                    'mime_type' => Storage::disk('public')->mimeType(substr($relPath, 8)) ?: 'application/octet-stream',
                    'raw_bytes' => $rawBytes,
                ];
            }
        }

        // Auto-heal expired Meta CDN attachment URL using external_message_id when proxying inline
        if ((!$media || empty($media['raw_bytes'])) && !empty($message->external_message_id) && in_array($message->channel, ['facebook', 'instagram'], true)) {
            $refreshedUrl = $this->refreshMetaMessageAttachmentUrl($message, $idx);
            if ($refreshedUrl !== '' && $refreshedUrl !== $targetUrl) {
                $media = $this->chatService->resolveSafeExternalMedia($refreshedUrl, true, 8388608);
            }
        }

        if (!$media || empty($media['raw_bytes'])) {
            abort(404, 'ไม่สามารถดึงไฟล์ต้นฉบับได้ (ลิงก์ Meta อาจหมดอายุ กดซิงค์แชทล่าสุดเพื่ออัปเดตลิงก์)');
        }

        $mime = strtolower(trim((string) ($media['mime_type'] ?? '')));
        if ($mime === '' || $mime === 'application/octet-stream') {
            $mime = $preferredMime ?: 'application/octet-stream';
        }

        $safeInlineMimes = [
            'image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp',
            'application/pdf',
            'video/mp4', 'video/webm', 'video/quicktime',
            'audio/mpeg', 'audio/mp4', 'audio/ogg', 'audio/wav', 'audio/aac',
            'text/plain', 'text/csv',
        ];
        $canInline = !$download && in_array($mime, $safeInlineMimes, true);
        $disposition = $canInline ? 'inline' : 'attachment';
        $encodedName = rawurlencode($filename);

        return response($media['raw_bytes'], 200, [
            'Content-Type' => $mime,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=300',
            'Content-Disposition' => "{$disposition}; filename=\"{$filename}\"; filename*=UTF-8''{$encodedName}",
        ]);
    }

    /**
     * Same-origin proxy for social customer avatars (bypasses browser lookaside hotlink/tracking blocks and auto-refreshes expired Meta CDN links).
     */
    public function streamThreadAvatar(Request $request): Response
    {
        $threadKey = trim((string) $request->query('thread_key', ''));
        $sc = Schema::hasTable('social_conversations') && $threadKey !== ''
            ? SocialConversation::where('thread_key', $threadKey)->first()
            : null;
        if (!$sc) {
            abort(404, 'ไม่พบห้องสนทนา');
        }

        $meta = is_array($sc->metadata) ? $sc->metadata : [];
        $avatarUrl = trim((string) ($meta['customer_avatar'] ?? ''));
        $media = $avatarUrl !== '' ? $this->chatService->resolveSafeExternalMedia($avatarUrl, true, 2097152) : null;

        if ((!$media || empty($media['raw_bytes'])) && in_array($sc->channel, ['facebook', 'instagram'], true)) {
            $nowTs = Carbon::now()->timestamp;
            $lastProxyRefresh = (int) ($meta['customer_avatar_proxy_refresh_at'] ?? 0);
            if (($nowTs - $lastProxyRefresh) > 30) {
                $ctxAuth = $this->resolveTokenAndHostForSocialConversation($sc);
                $pageToken = (string) ($ctxAuth['token'] ?? '');
                $graphHost = (string) ($ctxAuth['host'] ?? 'https://graph.facebook.com');
                $extUid = trim((string) ($sc->external_user_id ?? ''));
                $fbConvId = trim((string) ($meta['fb_conversation_id'] ?? ''));
                if ($pageToken !== '' && $extUid !== '') {
                    $meta['customer_avatar_proxy_refresh_at'] = $nowTs;
                    $prof = $this->fetchMetaCustomerProfile($extUid, $pageToken, (string) $sc->channel, $fbConvId, false, $graphHost);
                    if (!empty($prof['avatar'])) {
                        $meta['customer_avatar'] = $prof['avatar'];
                        $meta['customer_avatar_fetched_at'] = $nowTs;
                        $avatarUrl = $prof['avatar'];
                        $media = $this->chatService->resolveSafeExternalMedia($avatarUrl, true, 2097152);
                    }
                    $sc->metadata = $meta;
                    $sc->save();
                }
            }
        }

        if (!$media || empty($media['raw_bytes'])) {
            abort(404, 'ไม่สามารถโหลดรูปโปรไฟล์ลูกค้าได้');
        }

        $mime = strtolower(trim((string) ($media['mime_type'] ?? 'image/jpeg')));
        if (!str_starts_with($mime, 'image/')) {
            $mime = 'image/jpeg';
        }

        return response($media['raw_bytes'], 200, [
            'Content-Type' => $mime,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=1800',
        ]);
    }

    private function resolveMetaPageToken(string $pageId = ''): string
    {
        $fullPages = json_decode((string) Setting::get('omnichannel_meta_pages_tokens', '{}'), true) ?: [];
        if ($pageId !== '' && !empty($fullPages[$pageId]['access_token'])) {
            return trim((string) $fullPages[$pageId]['access_token']);
        }
        return trim((string) ($fullPages['me']['access_token'] ?? Setting::get('omnichannel_fb_page_token', '')));
    }

    private function isMetaCdnUrlExpiringSoon(string $url, ?int $nowTs = null): bool
    {
        $clean = trim($url);
        if ($clean === '') {
            return false;
        }
        $queryStr = (string) parse_url($clean, PHP_URL_QUERY);
        if ($queryStr === '') {
            return false;
        }
        parse_str($queryStr, $q);
        $now = $nowTs ?? Carbon::now()->timestamp;
        if (!empty($q['ext']) && is_numeric($q['ext']) && (int) $q['ext'] <= ($now + 3600)) {
            return true;
        }
        if (!empty($q['oe']) && ctype_xdigit((string) $q['oe']) && hexdec((string) $q['oe']) <= ($now + 3600)) {
            return true;
        }
        return false;
    }

    private function refreshMetaMessageAttachmentUrl(ChatMessage $message, int $idx = 0): string
    {
        $extMsgId = trim((string) ($message->external_message_id ?? ''));
        $threadKey = trim((string) ($message->channel_thread_id ?? $message->session_id ?? ''));
        if ($extMsgId === '' || $threadKey === '' || !Schema::hasTable('social_conversations')) {
            return '';
        }

        $sc = SocialConversation::where('thread_key', $threadKey)->first();
        $ctxAuth = $this->resolveTokenAndHostForSocialConversation($sc);
        $pageToken = (string) ($ctxAuth['token'] ?? '');
        $graphHost = (string) ($ctxAuth['host'] ?? 'https://graph.facebook.com');
        if ($pageToken === '') {
            return '';
        }

        try {
            $graphVersion = self::resolveMetaGraphVersion();
            $res = Http::withoutVerifying()->timeout(5)->get("{$graphHost}/{$graphVersion}/{$extMsgId}", [
                'fields' => 'id,message,created_time,from,attachments{id,name,mime_type,size,file_url,image_data,video_data}',
                'access_token' => $pageToken,
            ]);
            if (!$res->successful() || !is_array($res->json())) {
                return '';
            }
            $parsed = $this->chatService->parseMetaGraphMessage($res->json());
            $oldMeta = is_array($message->meta_payload) ? $message->meta_payload : [];
            $newMeta = is_array($parsed['meta_payload'] ?? null) ? $parsed['meta_payload'] : [];
            foreach (['slip_details', 'file_summary'] as $preserveKey) {
                if (!empty($oldMeta[$preserveKey]) && empty($newMeta[$preserveKey])) {
                    $newMeta[$preserveKey] = $oldMeta[$preserveKey];
                }
            }
            if (!empty($parsed['image_url'])) {
                $message->image_url = $parsed['image_url'];
            }
            if (!empty($newMeta)) {
                $message->meta_payload = $newMeta;
            }
            $message->save();

            $atts = is_array($newMeta['attachments'] ?? null) ? $newMeta['attachments'] : [];
            $picked = $atts[$idx] ?? ($atts[0] ?? null);
            return trim((string) ($picked['url'] ?? ($newMeta['file_url'] ?? ($newMeta['video_url'] ?? ($newMeta['audio_url'] ?? ($message->image_url ?? ''))))));
        } catch (\Throwable $e) {
            return '';
        }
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

        $focusText = trim((string) $request->input('focus_message', ''));
        $msgs = $this->fetchMessagesForThread($threadKey, $orderNo);
        $lastCustomerMsg = $msgs->where('sender', 'customer')->last();
        $recentSlipImg = $lastCustomerMsg?->image_url
            ?: $msgs->where('sender', 'customer')->filter(fn ($m) => !empty($m->image_url))->last()?->image_url;

        $suggestion = $this->chatService->generateSmartReply(
            $focusText !== '' ? $focusText : ($lastCustomerMsg?->message ?: 'สวัสดีครับ'),
            $focusText !== '' ? null : $recentSlipImg,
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
            'omnichannel_line_channel_id',
            'omnichannel_line_channel_token',
            'omnichannel_line_channel_secret',
            'omnichannel_fb_page_token',
            'omnichannel_ig_access_token',
            'omnichannel_tiktok_access_token',
            'omnichannel_meta_verify_token',
            'omnichannel_meta_app_id',
            'omnichannel_meta_app_secret',
            'omnichannel_meta_config_id',
            'omnichannel_ig_unified_config_id',
            'omnichannel_ig_app_id',
            'omnichannel_ig_app_secret',
            'omnichannel_tiktok_client_key',
            'omnichannel_tiktok_client_secret',
        ];

        foreach ($keys as $key) {
            if ($request->has($key)) {
                Setting::set($key, trim((string) $request->input($key, '')), 'omnichannel');
            }
        }

        AuditLog::record('omnichannel', 'update', 'บันทึกการตั้งค่า Webhook/Token และ OAuth App ช่องทางโซเชียล', 'omnichannel_settings');

        return response()->json([
            'success' => true,
            'message' => 'บันทึกการตั้งค่าเชื่อมต่อระบบเรียบร้อยแล้ว',
            'status' => self::getIntegrationStatusSummary(),
        ]);
    }

    /**
     * Issue LINE OA short-lived Channel Access Token via LINE v2 OAuth (client_credentials).
     */
    public function issueLineTokenViaCredentials(Request $request): JsonResponse
    {
        $channelId = trim((string) ($request->input('channel_id') ?: Setting::get('omnichannel_line_channel_id', '')));
        $channelSecret = trim((string) ($request->input('channel_secret') ?: Setting::get('omnichannel_line_channel_secret', '')));

        if ($channelId === '' || $channelSecret === '') {
            return response()->json([
                'success' => false,
                'message' => 'กรุณากรอก LINE Channel ID และ Channel Secret ก่อนกดออก Token อัตโนมัติ',
            ], 422);
        }

        Setting::set('omnichannel_line_channel_id', $channelId, 'omnichannel');
        Setting::set('omnichannel_line_channel_secret', $channelSecret, 'omnichannel');

        try {
            $res = Http::asForm()->timeout(10)->post('https://api.line.me/v2/oauth/accessToken', [
                'grant_type' => 'client_credentials',
                'client_id' => $channelId,
                'client_secret' => $channelSecret,
            ]);

            $data = $res->json() ?: [];
            $accessToken = trim((string) ($data['access_token'] ?? ''));

            if (!$res->successful() || $accessToken === '') {
                $errMsg = $data['error_description'] ?? $data['error'] ?? 'LINE ปฏิเสธการออก Token (ตรวจสอบ Channel ID / Secret)';
                return response()->json(['success' => false, 'message' => $errMsg], 422);
            }

            Setting::set('omnichannel_line_channel_token', $accessToken, 'omnichannel');
            AuditLog::record('omnichannel', 'update', 'ออก LINE OA Channel Access Token ผ่าน v2 OAuth สำเร็จ', 'omnichannel_line');

            return response()->json([
                'success' => true,
                'message' => 'เชื่อมต่อ LINE OA และออก Token อัตโนมัติเรียบร้อยแล้ว!',
                'status' => self::getIntegrationStatusSummary(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('LINE token issue failed: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'เชื่อมต่อ LINE API ไม่สำเร็จ: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Step 1: Redirect merchant/admin to Facebook Login for Business OAuth (Page + Instagram Messaging / Unified Login).
     */
    public function metaOAuthRedirect(Request $request): RedirectResponse
    {
        $returnTo = $this->resolveOAuthReturnRoute($request->query('return_to'));
        $mode = strtolower(trim((string) $request->query('mode', 'meta'))) === 'ig_unified' ? 'ig_unified' : 'meta';
        $appId = self::resolveMetaAppId();
        $appSecret = self::resolveMetaAppSecret();

        if ($appId === '' || $appSecret === '') {
            return redirect()->route($returnTo, ['open_integrations' => 1])
                ->with('oauth_error', 'ยังไม่ได้ใส่ Meta App ID และ App Secret กรุณากรอกในส่วน "ตั้งค่า Meta App" แล้วกดบันทึกก่อนครับ');
        }

        $state = $this->buildSignedOAuthState('meta', $returnTo, $request, ['m' => $mode]);
        $request->session()->put('omni_meta_oauth_state', $state);
        $request->session()->put('omni_meta_return_to', $returnTo);

        $graphVersion = self::resolveMetaGraphVersion();
        $params = [
            'client_id' => $appId,
            'redirect_uri' => route('pos.omnichannel.oauth.meta.callback'),
            'state' => $state,
            'response_type' => 'code',
        ];

        if ($mode === 'ig_unified') {
            $igUnifiedConfigId = self::resolveIgUnifiedConfigId();
            if ($igUnifiedConfigId !== '') {
                $params['config_id'] = $igUnifiedConfigId;
                $params['override_default_response_type'] = 'true';
            } else {
                $params['scope'] = 'instagram_basic,instagram_manage_messages,instagram_manage_comments';
            }
        } else {
            $configId = self::resolveMetaConfigId();
            if ($configId !== '') {
                $params['config_id'] = $configId;
                $params['override_default_response_type'] = 'true';
            } else {
                // Default to Page/Messenger scopes accepted by Meta Business apps; optionally include Business Portfolio / IG scopes.
                $scopes = ['pages_show_list', 'pages_messaging', 'pages_manage_metadata'];
                if ($request->boolean('include_business', false)) {
                    $scopes[] = 'business_management';
                }
                if ($request->boolean('include_ig', false)) {
                    $scopes[] = 'pages_read_engagement';
                    $scopes[] = 'instagram_basic';
                    $scopes[] = 'instagram_manage_messages';
                }
                $params['scope'] = implode(',', $scopes);
            }
        }
        $query = http_build_query($params);

        return redirect()->away("https://www.facebook.com/{$graphVersion}/dialog/oauth?{$query}");
    }

    /**
     * Step 2: Handle Facebook/Instagram OAuth callback, fetch managed Pages or Unified Login IG SUAT accounts.
     */
    public function metaOAuthCallback(Request $request): RedirectResponse
    {
        $sessionReturnTo = $request->session()->pull('omni_meta_return_to');
        $expectedState = (string) $request->session()->pull('omni_meta_oauth_state', '');
        $incomingState = (string) $request->query('state', '');
        $verifiedState = $this->verifyOAuthState('meta', $incomingState, $expectedState, $request);
        $returnTo = $this->resolveOAuthReturnRoute($verifiedState['r'] ?? $sessionReturnTo);
        $mode = strtolower(trim((string) ($verifiedState['m'] ?? 'meta')));

        if ($request->filled('error')) {
            $desc = (string) ($request->query('error_description') ?: $request->query('error_reason') ?: $request->query('error'));
            return redirect()->route($returnTo, ['open_integrations' => 1])
                ->with('oauth_error', 'ยกเลิกหรือเชื่อมต่อ Facebook / Instagram ไม่สำเร็จ: ' . $desc);
        }

        if ($verifiedState === null) {
            return redirect()->route($returnTo, ['open_integrations' => 1])
                ->with('oauth_error', 'OAuth state ไม่ถูกต้องหรือหมดอายุ กรุณากดเชื่อมต่อใหม่อีกครั้ง');
        }

        $code = trim((string) $request->query('code', ''));
        $appId = self::resolveMetaAppId();
        $appSecret = self::resolveMetaAppSecret();
        $graphVersion = self::resolveMetaGraphVersion();

        if ($code === '' || $appId === '' || $appSecret === '') {
            return redirect()->route($returnTo, ['open_integrations' => 1])
                ->with('oauth_error', 'ข้อมูล Authorization Code หรือ Meta App ไม่ครบถ้วน');
        }

        try {
            $tokenRes = Http::withoutVerifying()->timeout(12)->get("https://graph.facebook.com/{$graphVersion}/oauth/access_token", [
                'client_id' => $appId,
                'client_secret' => $appSecret,
                'redirect_uri' => route('pos.omnichannel.oauth.meta.callback'),
                'code' => $code,
            ]);

            $tokenJson = $tokenRes->json() ?: [];
            $userToken = trim((string) ($tokenJson['access_token'] ?? ''));

            if (!$tokenRes->successful() || $userToken === '') {
                $msg = $tokenJson['error']['message'] ?? 'ไม่สามารถแลก Access Token จาก Meta ได้';
                return redirect()->route($returnTo, ['open_integrations' => 1])
                    ->with('oauth_error', $msg);
            }

            if ($mode === 'ig_unified') {
                return $this->completeUnifiedInstagramOAuth($userToken, $graphVersion, $appId, $appSecret, $returnTo);
            }

            // Exchange for long-lived user token when supported so Page Access Token stays valid long-term.
            $longRes = Http::withoutVerifying()->timeout(10)->get("https://graph.facebook.com/{$graphVersion}/oauth/access_token", [
                'grant_type' => 'fb_exchange_token',
                'client_id' => $appId,
                'client_secret' => $appSecret,
                'fb_exchange_token' => $userToken,
            ]);
            if ($longRes->successful() && !empty($longRes->json('access_token'))) {
                $userToken = (string) $longRes->json('access_token');
            }

            $rawPages = [];
            $fieldsToFetch = 'id,name,access_token,picture{url},instagram_business_account{id,username,profile_picture_url}';
            $nextUrl = "https://graph.facebook.com/{$graphVersion}/me/accounts";
            $nextParams = [
                'fields' => $fieldsToFetch,
                'limit' => 100,
                'access_token' => $userToken,
            ];

            for ($pageFetchCount = 0; $pageFetchCount < 5 && $nextUrl; $pageFetchCount++) {
                $pagesRes = Http::withoutVerifying()->timeout(12)->get($nextUrl, $nextParams);
                if (!$pagesRes->successful() && $pageFetchCount === 0) {
                    // Retry without instagram_business_account in case token only includes Page/Messenger scopes.
                    $nextParams['fields'] = 'id,name,access_token,picture{url}';
                    $pagesRes = Http::withoutVerifying()->timeout(12)->get($nextUrl, $nextParams);
                }

                if (!$pagesRes->successful()) {
                    break;
                }

                $batch = $pagesRes->json('data') ?: [];
                if (is_array($batch)) {
                    foreach ($batch as $item) {
                        $rawPages[] = $item;
                    }
                }

                $nextUrl = $pagesRes->json('paging.next');
                $nextParams = []; // Full cursor query is already embedded in paging.next
            }

            // Also attempt to fetch Pages inside Business Portfolios when business_management permission was granted.
            try {
                $bizRes = Http::withoutVerifying()->timeout(10)->get("https://graph.facebook.com/{$graphVersion}/me/businesses", [
                    'fields' => 'id,name,owned_pages.limit(100){id,name,access_token,picture{url},instagram_business_account{id,username,profile_picture_url}},client_pages.limit(100){id,name,access_token,picture{url},instagram_business_account{id,username,profile_picture_url}}',
                    'limit' => 50,
                    'access_token' => $userToken,
                ]);
                if (!$bizRes->successful()) {
                    $bizRes = Http::withoutVerifying()->timeout(10)->get("https://graph.facebook.com/{$graphVersion}/me/businesses", [
                        'fields' => 'id,name,owned_pages.limit(100){id,name,access_token,picture{url}},client_pages.limit(100){id,name,access_token,picture{url}}',
                        'limit' => 50,
                        'access_token' => $userToken,
                    ]);
                }
                if ($bizRes->successful()) {
                    foreach (($bizRes->json('data') ?: []) as $biz) {
                        $bizName = trim((string) ($biz['name'] ?? ''));
                        foreach (['owned_pages', 'client_pages'] as $edge) {
                            foreach (($biz[$edge]['data'] ?? []) as $bp) {
                                $bp['_portfolio_name'] = $bizName;
                                $rawPages[] = $bp;
                            }
                        }
                    }
                }
            } catch (\Throwable $ignored) {
            }

            if (empty($rawPages)) {
                // Fallback for Meta Business Config / Unified Login flows granting only Instagram assets (no FB Pages).
                $unifiedProbe = $this->discoverUnifiedInstagramAccounts($userToken, $graphVersion, $appId, $appSecret);
                if (!empty($unifiedProbe['accounts'])) {
                    return $this->completeUnifiedInstagramOAuth($userToken, $graphVersion, $appId, $appSecret, $returnTo, $unifiedProbe);
                }

                return redirect()->route($returnTo, ['open_integrations' => 1])
                    ->with('oauth_error', 'ไม่พบเพจ Facebook ที่คุณเป็นแอดมิน หรือยังไม่ได้อนุญาตสิทธิ์เข้าถึงเพจ');
            }

            $fullPages = [];
            $publicPages = [];
            $seenPageIds = [];
            foreach ($rawPages as $p) {
                $pageId = trim((string) ($p['id'] ?? ''));
                $pageToken = trim((string) ($p['access_token'] ?? ''));
                if ($pageId === '' || $pageToken === '' || isset($seenPageIds[$pageId])) {
                    continue;
                }
                $seenPageIds[$pageId] = true;
                $igAcc = is_array($p['instagram_business_account'] ?? null) ? $p['instagram_business_account'] : [];
                $avatar = (string) ($p['picture']['data']['url'] ?? '');
                $entry = [
                    'id' => $pageId,
                    'name' => trim((string) ($p['name'] ?? 'Facebook Page')),
                    'avatar' => $avatar,
                    'portfolio' => trim((string) ($p['_portfolio_name'] ?? '')),
                    'ig_id' => trim((string) ($igAcc['id'] ?? '')),
                    'ig_username' => trim((string) ($igAcc['username'] ?? '')),
                    'ig_avatar' => trim((string) ($igAcc['profile_picture_url'] ?? '')),
                ];
                $publicPages[] = $entry;
                $fullPages[$pageId] = $entry + ['access_token' => $pageToken];
            }

            if (empty($publicPages)) {
                return redirect()->route($returnTo, ['open_integrations' => 1])
                    ->with('oauth_error', 'Meta ไม่ได้ส่งสิทธิ์ Page Access Token กลับมา กรุณาอนุญาตสิทธิ์เพจในหน้าล็อกอิน');
            }

            Setting::set('omnichannel_meta_pages_cache', json_encode($publicPages, JSON_UNESCAPED_UNICODE), 'omnichannel');
            Setting::set('omnichannel_meta_pages_tokens', json_encode($fullPages, JSON_UNESCAPED_UNICODE), 'omnichannel');

            // Preserve already-connected pages that exist in the refreshed list, or default to the first page.
            $existingIds = json_decode((string) Setting::get('omnichannel_fb_connected_page_ids', '[]'), true);
            $validExisting = is_array($existingIds) ? array_values(array_filter($existingIds, fn ($id) => isset($fullPages[(string) $id]))) : [];
            $targetIds = !empty($validExisting) ? $validExisting : [(string) array_key_first($fullPages)];

            $subscribed = $this->syncConnectedMetaPages($targetIds, $fullPages);
            $syncStats = $this->syncMetaPageConversations($targetIds, $fullPages);

            $connectedNames = array_map(fn ($id) => $fullPages[$id]['name'] ?? $id, $targetIds);
            $pageLabel = implode(', ', $connectedNames);
            $subNote = $subscribed ? ' และเปิดรับ Webhook อัตโนมัติแล้ว' : '';
            $syncNote = $syncStats['conversations'] > 0
                ? " · ดึงแชทจริงเข้ามา {$syncStats['conversations']} ห้อง ({$syncStats['messages']} ข้อความ)"
                : '';

            AuditLog::record('omnichannel', 'update', "เชื่อมต่อ Meta OAuth สำเร็จ: {$pageLabel}", 'omnichannel_meta');

            return redirect()->route($returnTo, ['open_integrations' => 1, 'oauth_connected' => 'meta'])
                ->with('oauth_success', "เชื่อมต่อเพจ {$pageLabel}{$subNote}{$syncNote}");
        } catch (\Throwable $e) {
            Log::warning('Meta OAuth callback failed: ' . $e->getMessage());
            return redirect()->route($returnTo, ['open_integrations' => 1])
                ->with('oauth_error', 'เกิดข้อผิดพลาดระหว่างเชื่อมต่อ Meta: ' . $e->getMessage());
        }
    }

    /**
     * Complete Unified Login (SUAT) Instagram Business OAuth without affecting existing Facebook Pages.
     */
    private function completeUnifiedInstagramOAuth(
        string $userToken,
        string $graphVersion,
        string $appId,
        string $appSecret,
        string $returnTo,
        ?array $preDiscovered = null
    ): RedirectResponse {
        $discovered = $preDiscovered ?? $this->discoverUnifiedInstagramAccounts($userToken, $graphVersion, $appId, $appSecret);
        $igList = $discovered['accounts'] ?? [];

        if (empty($igList)) {
            return redirect()->route($returnTo, ['open_integrations' => 1])
                ->with('oauth_error', 'เข้าสู่ระบบ Meta Unified Login สำเร็จ แต่ยังไม่พบบัญชี Instagram ที่อนุญาต (กรุณาเช็กว่าติ๊กเลือกบัญชี Instagram ในหน้าต่างยินยอมแล้ว และลองทดสอบล็อกอินใหม่อีกครั้ง)');
        }

        $accounts = json_decode((string) Setting::get('omnichannel_ig_standalone_accounts', '{}'), true) ?: [];
        $igConnectedIds = json_decode((string) Setting::get('omnichannel_ig_connected_ids', '[]'), true);
        if (!is_array($igConnectedIds)) {
            $igConnectedIds = [];
        }
        $igConnectedIds = array_values(array_map('strval', $igConnectedIds));

        $nowIso = Carbon::now()->toIso8601String();
        $newIds = [];
        $labels = [];
        $anyWebhookSub = false;

        foreach ($igList as $igId => $info) {
            $igIdStr = (string) $igId;
            $username = ltrim(trim((string) ($info['username'] ?? '')), '@');
            $displayName = trim((string) ($info['name'] ?? '')) ?: ($username !== '' ? "@{$username}" : 'Instagram Business');
            $accounts[$igIdStr] = [
                'id' => $igIdStr,
                'username' => $username ?: ('ig_' . substr($igIdStr, -6)),
                'name' => $displayName,
                'avatar' => trim((string) ($info['avatar'] ?? '')),
                'access_token' => $userToken,
                'auth_mode' => 'meta_unified',
                'client_business_id' => !empty($discovered['client_business_id']) ? (string) $discovered['client_business_id'] : null,
                'expires_at' => null,
                'refreshed_at' => $nowIso,
                'connected_at' => $accounts[$igIdStr]['connected_at'] ?? $nowIso,
            ];
            $newIds[] = $igIdStr;
            $labels[] = '@' . $accounts[$igIdStr]['username'];
            if (!empty($info['webhook_subscribed'])) {
                $anyWebhookSub = true;
            }
        }

        $mergedConnectedIds = array_values(array_unique(array_filter(array_merge($igConnectedIds, $newIds))));
        Setting::set('omnichannel_ig_standalone_accounts', json_encode($accounts, JSON_UNESCAPED_UNICODE), 'omnichannel');
        Setting::set('omnichannel_ig_connected_ids', json_encode($mergedConnectedIds, JSON_UNESCAPED_UNICODE), 'omnichannel');

        $fullPages = json_decode((string) Setting::get('omnichannel_meta_pages_tokens', '{}'), true) ?: [];
        $connectedPageIds = json_decode((string) Setting::get('omnichannel_fb_connected_page_ids', '[]'), true);
        $this->refreshCombinedIgSummarySettings(is_array($connectedPageIds) ? $connectedPageIds : [], $fullPages);

        $syncStats = $this->syncMetaPageConversations([], [], 15, false, $newIds, $accounts);
        $labelStr = implode(', ', $labels);
        $subNote = $anyWebhookSub ? ' และเปิดรับ Webhook อัตโนมัติแล้ว' : '';
        $syncNote = ($syncStats['conversations'] ?? 0) > 0
            ? " · ดึงแชท IG เข้ามา {$syncStats['conversations']} ห้อง ({$syncStats['messages']} ข้อความ)"
            : '';

        AuditLog::record('omnichannel', 'update', "เชื่อมต่อ Instagram (Unified Login SUAT) สำเร็จ: {$labelStr}", 'omnichannel_instagram');

        return redirect()->route($returnTo, ['open_integrations' => 1, 'oauth_connected' => 'instagram'])
            ->with('oauth_success', "เชื่อมต่อ Instagram {$labelStr} (Unified Login · SUAT ไม่มีวันหมดอายุ) สำเร็จ{$subNote}{$syncNote}");
    }

    /**
     * Discover Instagram Business accounts accessible to a Unified Login System User Access Token (SUAT).
     */
    private function discoverUnifiedInstagramAccounts(string $token, string $graphVersion, string $appId, string $appSecret): array
    {
        $byId = [];
        $clientBusinessId = '';
        $meId = '';

        $addCandidate = function (array $row) use (&$byId): void {
            $id = trim((string) ($row['id'] ?? ''));
            if ($id === '' || !ctype_digit($id)) {
                return;
            }
            $prev = $byId[$id] ?? ['id' => $id, 'username' => '', 'name' => '', 'avatar' => '', 'webhook_subscribed' => false];
            $uname = ltrim(trim((string) ($row['username'] ?? '')), '@');
            $name = trim((string) ($row['name'] ?? ''));
            $avatar = trim((string) ($row['profile_picture_url'] ?? ($row['profile_pic'] ?? '')));
            if ($uname !== '' && $prev['username'] === '') {
                $prev['username'] = $uname;
            }
            if ($name !== '' && $prev['name'] === '') {
                $prev['name'] = $name;
            }
            if ($avatar !== '' && $prev['avatar'] === '') {
                $prev['avatar'] = $avatar;
            }
            $byId[$id] = $prev;
        };

        // 1. Query /me/assigned_instagram_accounts
        try {
            $res = Http::withoutVerifying()->timeout(8)->get("https://graph.facebook.com/{$graphVersion}/me/assigned_instagram_accounts", [
                'fields' => 'id,username',
                'limit' => 100,
                'access_token' => $token,
            ]);
            if ($res->successful()) {
                foreach (($res->json('data') ?: []) as $row) {
                    if (is_array($row)) {
                        $addCandidate($row);
                    }
                }
            }
        } catch (\Throwable $ignored) {
        }

        // 2. Query /me for SUAT id + client_business_id and explore business portfolio IG edges
        try {
            $meRes = Http::withoutVerifying()->timeout(8)->get("https://graph.facebook.com/{$graphVersion}/me", [
                'fields' => 'id,name,client_business_id',
                'access_token' => $token,
            ]);
            if ($meRes->successful() && is_array($meRes->json())) {
                $meJson = $meRes->json();
                $meId = trim((string) ($meJson['id'] ?? ''));
                $clientBusinessId = trim((string) ($meJson['client_business_id'] ?? ''));

                if ($meId !== '' && empty($byId)) {
                    try {
                        $sysIgRes = Http::withoutVerifying()->timeout(8)->get("https://graph.facebook.com/{$graphVersion}/{$meId}/assigned_instagram_accounts", [
                            'fields' => 'id,username',
                            'limit' => 100,
                            'access_token' => $token,
                        ]);
                        if ($sysIgRes->successful()) {
                            foreach (($sysIgRes->json('data') ?: []) as $row) {
                                if (is_array($row)) {
                                    $addCandidate($row);
                                }
                            }
                        }
                    } catch (\Throwable $ignored) {
                    }
                }

                if ($clientBusinessId !== '') {
                    foreach (['instagram_accounts', 'owned_instagram_accounts', 'client_instagram_accounts'] as $edge) {
                        try {
                            $bizIgRes = Http::withoutVerifying()->timeout(8)->get("https://graph.facebook.com/{$graphVersion}/{$clientBusinessId}/{$edge}", [
                                'fields' => 'id,username',
                                'limit' => 100,
                                'access_token' => $token,
                            ]);
                            if ($bizIgRes->successful()) {
                                foreach (($bizIgRes->json('data') ?: []) as $row) {
                                    if (is_array($row)) {
                                        $addCandidate($row);
                                    }
                                }
                            }
                        } catch (\Throwable $ignored) {
                        }
                    }
                }
            }
        } catch (\Throwable $ignored) {
        }

        // 3. Query /debug_token granular_scopes target_ids (surfaces consented IG IDs even without business_management)
        try {
            $dbgRes = Http::withoutVerifying()->timeout(8)->get("https://graph.facebook.com/{$graphVersion}/debug_token", [
                'input_token' => $token,
                'access_token' => "{$appId}|{$appSecret}",
            ]);
            if ($dbgRes->successful()) {
                $granular = $dbgRes->json('data.granular_scopes') ?: [];
                if (is_array($granular)) {
                    foreach ($granular as $gs) {
                        $scopeName = strtolower((string) ($gs['scope'] ?? ''));
                        if (!str_starts_with($scopeName, 'instagram_')) {
                            continue;
                        }
                        foreach (($gs['target_ids'] ?? []) as $tid) {
                            $tidStr = trim((string) $tid);
                            if ($tidStr !== '' && $tidStr !== $meId && $tidStr !== $clientBusinessId) {
                                $addCandidate(['id' => $tidStr]);
                            }
                        }
                    }
                }
            }
        } catch (\Throwable $ignored) {
        }

        // 4. Fallback via /me/accounts?fields=instagram_business_account if a Page was also attached
        try {
            $accRes = Http::withoutVerifying()->timeout(8)->get("https://graph.facebook.com/{$graphVersion}/me/accounts", [
                'fields' => 'id,name,instagram_business_account{id,username,profile_picture_url}',
                'limit' => 100,
                'access_token' => $token,
            ]);
            if ($accRes->successful()) {
                foreach (($accRes->json('data') ?: []) as $pg) {
                    if (!empty($pg['instagram_business_account']['id'])) {
                        $addCandidate($pg['instagram_business_account']);
                    }
                }
            }
        } catch (\Throwable $ignored) {
        }

        // Hydrate IG node metadata and subscribe account-level webhooks
        foreach ($byId as $igId => $entry) {
            if ($entry['username'] === '' || $entry['avatar'] === '') {
                try {
                    $nodeRes = Http::withoutVerifying()->timeout(6)->get("https://graph.facebook.com/{$graphVersion}/{$igId}", [
                        'fields' => 'id,username,name,profile_picture_url',
                        'access_token' => $token,
                    ]);
                    if (!$nodeRes->successful() && (int) ($nodeRes->json('error.code') ?? 0) === 100) {
                        $nodeRes = Http::withoutVerifying()->timeout(6)->get("https://graph.facebook.com/{$graphVersion}/{$igId}", [
                            'fields' => 'id,username,profile_picture_url',
                            'access_token' => $token,
                        ]);
                    }
                    if ($nodeRes->successful() && is_array($nodeRes->json())) {
                        $addCandidate($nodeRes->json());
                    }
                } catch (\Throwable $ignored) {
                }
            }

            if ($this->subscribeSingleMetaPageWebhook(['id' => $igId, 'access_token' => $token], 'messages,messaging_postbacks,message_reactions')) {
                $byId[$igId]['webhook_subscribed'] = true;
            }
        }

        return [
            'accounts' => $byId,
            'client_business_id' => $clientBusinessId,
        ];
    }

    /**
     * Switch active connected Facebook Page / IG Business account from cached OAuth pages.
     */
    public function metaSelectPage(Request $request): JsonResponse
    {
        $pageId = trim((string) $request->input('page_id', ''));
        $fullPages = json_decode((string) Setting::get('omnichannel_meta_pages_tokens', '{}'), true) ?: [];

        if ($pageId === '' || !isset($fullPages[$pageId])) {
            return response()->json(['success' => false, 'message' => 'ไม่พบข้อมูลเพจที่เลือก กรุณากดเชื่อมต่อด้วย Facebook ใหม่'], 404);
        }

        $subscribed = $this->syncConnectedMetaPages([$pageId], $fullPages);
        $syncStats = $this->syncMetaPageConversations([$pageId], $fullPages);
        $page = $fullPages[$pageId];
        $pageLabel = $page['name'] . (!empty($page['ig_username']) ? ' + IG @' . $page['ig_username'] : '');

        AuditLog::record('omnichannel', 'update', "สลับเพจ Meta ที่เชื่อมต่อเป็น {$pageLabel}", 'omnichannel_meta');

        return response()->json([
            'success' => true,
            'message' => "สลับไปใช้เพจ {$pageLabel} แล้ว"
                . ($syncStats['conversations'] > 0 ? " (ซิงค์แชทเข้ามา {$syncStats['conversations']} ห้อง)" : '')
                . ($subscribed ? ' พร้อมซิงค์ Webhook อัตโนมัติ' : ''),
            'sync' => $syncStats,
            'status' => self::getIntegrationStatusSummary(),
        ]);
    }

    /**
     * Toggle a Facebook Page / IG Business account ON/OFF so multiple branches can stay connected simultaneously.
     */
    public function metaTogglePage(Request $request): JsonResponse
    {
        $fullPages = json_decode((string) Setting::get('omnichannel_meta_pages_tokens', '{}'), true) ?: [];
        if (empty($fullPages)) {
            return response()->json(['success' => false, 'message' => 'ไม่พบข้อมูลเพจที่เลือก กรุณากดเชื่อมต่อด้วย Facebook ใหม่'], 404);
        }

        if ($request->has('page_ids') && is_array($request->input('page_ids'))) {
            $validIds = array_values(array_unique(array_filter(
                array_map('strval', $request->input('page_ids')),
                fn ($id) => isset($fullPages[$id])
            )));
        } else {
            $pageId = trim((string) $request->input('page_id', ''));
            if ($pageId === '' || !isset($fullPages[$pageId])) {
                return response()->json(['success' => false, 'message' => 'ไม่พบข้อมูลเพจที่เลือก กรุณากดเชื่อมต่อด้วย Facebook ใหม่'], 404);
            }

            $connectedIds = json_decode((string) Setting::get('omnichannel_fb_connected_page_ids', '[]'), true);
            if (!is_array($connectedIds) || empty($connectedIds)) {
                $primaryId = trim((string) Setting::get('omnichannel_fb_page_id', ''));
                $connectedIds = $primaryId !== '' ? [$primaryId] : [];
            }
            $connectedIds = array_values(array_unique(array_filter(array_map('strval', $connectedIds))));

            if (in_array($pageId, $connectedIds, true)) {
                $connectedIds = array_values(array_filter($connectedIds, fn ($id) => $id !== $pageId));
            } else {
                $connectedIds[] = $pageId;
            }

            $validIds = array_values(array_filter($connectedIds, fn ($id) => isset($fullPages[$id])));
        }

        $subscribed = $this->syncConnectedMetaPages($validIds, $fullPages);
        $syncStats = !empty($validIds) ? $this->syncMetaPageConversations($validIds, $fullPages) : ['conversations' => 0, 'messages' => 0, 'errors' => []];

        AuditLog::record('omnichannel', 'update', 'อัปเดตรายการเพจ Meta ที่เชื่อมต่อพร้อมกัน (' . count($validIds) . ' เพจ)', 'omnichannel_meta');

        $msg = count($validIds) > 0
            ? 'เชื่อมต่ออยู่ทั้งหมด ' . count($validIds) . ' เพจ'
                . ($syncStats['conversations'] > 0 ? " · ดึงแชทจริง {$syncStats['conversations']} ห้อง ({$syncStats['messages']} ข้อความ)" : '')
                . ($subscribed ? ' · Webhook ซิงค์อัตโนมัติ' : '')
            : 'ปิดการเชื่อมต่อเพจทั้งหมดแล้ว';

        if (!empty($syncStats['errors']) && $syncStats['conversations'] === 0) {
            $msg .= ' · หมายเหตุจาก Meta: ' . $syncStats['errors'][0];
        }

        return response()->json([
            'success' => true,
            'message' => $msg,
            'sync' => $syncStats,
            'status' => self::getIntegrationStatusSummary(),
        ]);
    }

    /**
     * Pull real conversations & messages on demand from all connected Meta Pages (and linked IG accounts).
     */
    public function syncMetaConversations(Request $request): JsonResponse
    {
        $isLight = $request->boolean('light', false);
        $fullPages = json_decode((string) Setting::get('omnichannel_meta_pages_tokens', '{}'), true) ?: [];
        $connectedIds = json_decode((string) Setting::get('omnichannel_fb_connected_page_ids', '[]'), true);
        if (!is_array($connectedIds) || empty($connectedIds)) {
            $primaryId = trim((string) Setting::get('omnichannel_fb_page_id', ''));
            $connectedIds = $primaryId !== '' ? [$primaryId] : [];
        }
        $connectedIds = array_values(array_unique(array_filter(array_map('strval', $connectedIds))));

        // Fallback to manual FB Page Token if connected via manual paste instead of OAuth
        if (empty($fullPages) && !empty(Setting::get('omnichannel_fb_page_token'))) {
            $manualToken = trim((string) Setting::get('omnichannel_fb_page_token'));
            $fullPages = ['me' => [
                'id' => trim((string) Setting::get('omnichannel_fb_page_id', '')) ?: 'me',
                'name' => trim((string) Setting::get('omnichannel_fb_page_name', '')) ?: 'Facebook Page',
                'access_token' => $manualToken,
            ]];
            $connectedIds = ['me'];
        }

        $standaloneIg = json_decode((string) Setting::get('omnichannel_ig_standalone_accounts', '{}'), true) ?: [];
        $igConnectedIds = json_decode((string) Setting::get('omnichannel_ig_connected_ids', '[]'), true);
        if (!is_array($igConnectedIds)) {
            $igConnectedIds = [];
        }
        $igConnectedIds = array_values(array_unique(array_filter(array_map('strval', $igConnectedIds), fn ($id) => isset($standaloneIg[$id]))));

        $hasMetaPages = !empty($connectedIds) && !empty($fullPages);
        $hasStandaloneIg = !empty($igConnectedIds) && !empty($standaloneIg);

        if (!$hasMetaPages && !$hasStandaloneIg) {
            return response()->json([
                'success' => false,
                'silent' => $isLight,
                'message' => 'กรุณากดเชื่อมต่อ Facebook Page หรือบัญชี Instagram ก่อนซิงค์ข้อความครับ',
            ], $isLight ? 200 : 422);
        }

        // Prevent redundant rapid Graph API hits when multiple admin browser tabs poll simultaneously
        if ($isLight) {
            $lastTs = (int) Setting::get('omnichannel_meta_light_sync_ts', '0');
            $nowTs = Carbon::now()->timestamp;
            if (($nowTs - $lastTs) < 3) {
                return response()->json([
                    'success' => true,
                    'throttled' => true,
                    'sync' => ['conversations' => 0, 'messages' => 0, 'updated_messages' => 0, 'errors' => []],
                    'synced_at' => Carbon::now('Asia/Bangkok')->format('H:i:s'),
                ]);
            }
            Setting::set('omnichannel_meta_light_sync_ts', (string) $nowTs, 'omnichannel');
        }

        $stats = $this->syncMetaPageConversations($connectedIds, $fullPages, $isLight ? 10 : 40, $isLight, $igConnectedIds, $standaloneIg);

        if ($stats['conversations'] === 0 && !empty($stats['errors'])) {
            return response()->json([
                'success' => false,
                'silent' => $isLight,
                'message' => 'ซิงค์จาก Meta / IG ไม่สำเร็จ: ' . implode(' | ', $stats['errors']),
                'sync' => $stats,
            ], $isLight ? 200 : 422);
        }

        if (($stats['avatars_fetched'] ?? 0) > 0) {
            Setting::set('omnichannel_meta_avatar_diag', '', 'omnichannel');
        } elseif (!empty($stats['avatar_error'])) {
            $hasAnyAvatar = SocialConversation::whereIn('channel', ['facebook', 'instagram'])
                ->get(['metadata'])
                ->contains(fn ($c) => !empty($c->metadata['customer_avatar']));
            Setting::set('omnichannel_meta_avatar_diag', $hasAnyAvatar ? '' : (string) $stats['avatar_error'], 'omnichannel');
        }

        $msg = $stats['conversations'] > 0
            ? "ซิงค์แชทจริงสำเร็จ {$stats['conversations']} ห้อง ({$stats['messages']} ข้อความใหม่"
                . (($stats['ig_conversations'] ?? 0) > 0 ? ", IG {$stats['ig_conversations']} ห้อง" : '')
                . (($stats['avatars_fetched'] ?? 0) > 0 ? ", รูปโปรไฟล์ {$stats['avatars_fetched']} คน" : '')
                . ')'
            : 'ซิงค์เรียบร้อยแล้ว (ยังไม่พบห้องแชทใหม่ หรือแอปยังไม่ได้รับสิทธิ์อ่านแชทลูกค้าจาก Meta)';

        if (($stats['avatars_fetched'] ?? 0) === 0 && !empty($stats['avatar_error'])) {
            $msg .= ' · รูปโปรไฟล์ลูกค้า: ' . $stats['avatar_error'];
        }

        if (!empty($stats['errors'])) {
            $msg .= ' · คำเตือน: ' . $stats['errors'][0];
        }

        return response()->json([
            'success' => true,
            'light' => $isLight,
            'message' => $msg,
            'sync' => $stats,
            'avatar_diag' => trim((string) Setting::get('omnichannel_meta_avatar_diag', '')),
            'synced_at' => Carbon::now('Asia/Bangkok')->format('H:i:s'),
        ]);
    }

    /**
     * Mode 2 Step 1: Redirect merchant/shop manager to standalone Instagram Business Login OAuth.
     */
    public function instagramOAuthRedirect(Request $request): RedirectResponse
    {
        $returnTo = $this->resolveOAuthReturnRoute($request->query('return_to'));
        $igAppId = self::resolveInstagramAppId();
        $igAppSecret = self::resolveInstagramAppSecret();

        if ($igAppId === '' || $igAppSecret === '') {
            return redirect()->route($returnTo, ['open_integrations' => 1])
                ->with('oauth_error', 'ยังไม่ได้ใส่ Instagram App ID และ Instagram App Secret กรุณากรอกในส่วน "ตั้งค่า Instagram App (เชื่อมแยก)" แล้วกดบันทึกก่อนครับ');
        }

        $state = $this->buildSignedOAuthState('instagram', $returnTo, $request);
        $request->session()->put('omni_ig_oauth_state', $state);
        $request->session()->put('omni_ig_return_to', $returnTo);

        $query = http_build_query([
            'client_id' => $igAppId,
            'redirect_uri' => route('pos.omnichannel.oauth.instagram.callback'),
            'response_type' => 'code',
            'scope' => 'instagram_business_basic,instagram_business_manage_messages',
            'state' => $state,
        ]);

        return redirect()->away("https://www.instagram.com/oauth/authorize?{$query}");
    }

    /**
     * Mode 2 Step 2: Handle Instagram Business Login OAuth callback, upgrade to 60-day token, save multi-account list, and pull DMs.
     */
    public function instagramOAuthCallback(Request $request): RedirectResponse
    {
        $sessionReturnTo = $request->session()->pull('omni_ig_return_to');
        $expectedState = (string) $request->session()->pull('omni_ig_oauth_state', '');
        $incomingState = (string) $request->query('state', '');
        $verifiedState = $this->verifyOAuthState('instagram', $incomingState, $expectedState, $request);
        $returnTo = $this->resolveOAuthReturnRoute($verifiedState['r'] ?? $sessionReturnTo);

        if ($request->filled('error')) {
            $desc = (string) ($request->query('error_description') ?: $request->query('error_reason') ?: $request->query('error'));
            return redirect()->route($returnTo, ['open_integrations' => 1])
                ->with('oauth_error', 'ยกเลิกหรือเชื่อมต่อ Instagram ไม่สำเร็จ: ' . $desc);
        }

        if ($verifiedState === null) {
            return redirect()->route($returnTo, ['open_integrations' => 1])
                ->with('oauth_error', 'Instagram OAuth state ไม่ถูกต้องหรือหมดอายุ กรุณากดเชื่อมต่อใหม่');
        }

        $code = trim((string) $request->query('code', ''));
        $igAppId = self::resolveInstagramAppId();
        $igAppSecret = self::resolveInstagramAppSecret();
        $graphVersion = self::resolveMetaGraphVersion();

        if ($code === '' || $igAppId === '' || $igAppSecret === '') {
            return redirect()->route($returnTo, ['open_integrations' => 1])
                ->with('oauth_error', 'ข้อมูล Authorization Code หรือ Instagram App ID / Secret ไม่ครบถ้วน');
        }

        try {
            $tokenRes = Http::asForm()->withoutVerifying()->timeout(12)->post('https://api.instagram.com/oauth/access_token', [
                'client_id' => $igAppId,
                'client_secret' => $igAppSecret,
                'grant_type' => 'authorization_code',
                'redirect_uri' => route('pos.omnichannel.oauth.instagram.callback'),
                'code' => $code,
            ]);

            $tokenJson = $tokenRes->json() ?: [];
            $data0 = (isset($tokenJson['data'][0]) && is_array($tokenJson['data'][0])) ? $tokenJson['data'][0] : $tokenJson;
            $shortToken = trim((string) ($data0['access_token'] ?? ''));
            $igUserId = trim((string) ($data0['user_id'] ?? ''));

            if (!$tokenRes->successful() || $shortToken === '') {
                $errMsg = $tokenJson['error_message'] ?? $tokenJson['error']['message'] ?? 'ไม่สามารถแลก Access Token จาก Instagram ได้';
                return redirect()->route($returnTo, ['open_integrations' => 1])
                    ->with('oauth_error', $errMsg);
            }

            $longToken = $shortToken;
            $expiresIn = 3600;
            try {
                $longRes = Http::withoutVerifying()->timeout(10)->get('https://graph.instagram.com/access_token', [
                    'grant_type' => 'ig_exchange_token',
                    'client_secret' => $igAppSecret,
                    'access_token' => $shortToken,
                ]);
                if ($longRes->successful() && !empty($longRes->json('access_token'))) {
                    $longToken = trim((string) $longRes->json('access_token'));
                    $expiresIn = max(3600, (int) ($longRes->json('expires_in') ?? 5184000));
                }
            } catch (\Throwable $ignored) {
            }

            $username = '';
            $displayName = '';
            $avatar = '';
            try {
                $meRes = Http::withoutVerifying()->timeout(8)->get("https://graph.instagram.com/{$graphVersion}/me", [
                    'fields' => 'user_id,id,username,name,profile_picture_url',
                    'access_token' => $longToken,
                ]);
                if ($meRes->successful() && is_array($meRes->json())) {
                    $me = $meRes->json();
                    $igUserId = trim((string) ($me['user_id'] ?? $me['id'] ?? $igUserId));
                    $username = ltrim(trim((string) ($me['username'] ?? '')), '@');
                    $displayName = trim((string) ($me['name'] ?? ($username ? "@{$username}" : 'Instagram Business')));
                    $avatar = trim((string) ($me['profile_picture_url'] ?? ''));
                }
            } catch (\Throwable $ignored) {
            }

            if ($igUserId === '') {
                $igUserId = 'ig_' . substr(sha1($longToken), 0, 12);
            }
            if ($username === '') {
                $username = 'ig_' . substr($igUserId, -6);
            }
            if ($displayName === '') {
                $displayName = "@{$username}";
            }

            $accounts = json_decode((string) Setting::get('omnichannel_ig_standalone_accounts', '{}'), true) ?: [];
            $nowIso = Carbon::now()->toIso8601String();
            $accounts[$igUserId] = [
                'id' => $igUserId,
                'username' => $username,
                'name' => $displayName,
                'avatar' => $avatar,
                'access_token' => $longToken,
                'expires_at' => Carbon::now()->addSeconds($expiresIn)->toIso8601String(),
                'refreshed_at' => $nowIso,
                'connected_at' => $accounts[$igUserId]['connected_at'] ?? $nowIso,
            ];
            Setting::set('omnichannel_ig_standalone_accounts', json_encode($accounts, JSON_UNESCAPED_UNICODE), 'omnichannel');

            $igConnectedIds = json_decode((string) Setting::get('omnichannel_ig_connected_ids', '[]'), true);
            if (!is_array($igConnectedIds)) {
                $igConnectedIds = [];
            }
            $igConnectedIds = array_values(array_unique(array_filter(array_merge(array_map('strval', $igConnectedIds), [$igUserId]))));
            Setting::set('omnichannel_ig_connected_ids', json_encode($igConnectedIds, JSON_UNESCAPED_UNICODE), 'omnichannel');

            $fullPages = json_decode((string) Setting::get('omnichannel_meta_pages_tokens', '{}'), true) ?: [];
            $connectedPageIds = json_decode((string) Setting::get('omnichannel_fb_connected_page_ids', '[]'), true);
            if (!is_array($connectedPageIds)) {
                $connectedPageIds = [];
            }
            $this->refreshCombinedIgSummarySettings($connectedPageIds, $fullPages);

            $syncStats = $this->syncMetaPageConversations([], [], 15, false, [$igUserId], $accounts);
            $syncNote = ($syncStats['conversations'] ?? 0) > 0
                ? " · ดึงแชท IG เข้ามา {$syncStats['conversations']} ห้อง ({$syncStats['messages']} ข้อความ)"
                : '';

            AuditLog::record('omnichannel', 'update', "เชื่อมต่อบัญชี Instagram แยกสำเร็จ: @{$username}", 'omnichannel_instagram');

            return redirect()->route($returnTo, ['open_integrations' => 1, 'oauth_connected' => 'instagram'])
                ->with('oauth_success', "เชื่อมต่อ Instagram @{$username} (ต่ออายุ Token 60 วันอัตโนมัติ) สำเร็จแล้ว{$syncNote}");
        } catch (\Throwable $e) {
            Log::warning('Instagram OAuth callback failed: ' . $e->getMessage());
            return redirect()->route($returnTo, ['open_integrations' => 1])
                ->with('oauth_error', 'เกิดข้อผิดพลาดระหว่างเชื่อมต่อ Instagram: ' . $e->getMessage());
        }
    }

    /**
     * Toggle standalone Instagram accounts ON/OFF simultaneously alongside Meta Pages.
     */
    public function instagramToggleAccount(Request $request): JsonResponse
    {
        $accounts = json_decode((string) Setting::get('omnichannel_ig_standalone_accounts', '{}'), true) ?: [];
        if (empty($accounts)) {
            return response()->json(['success' => false, 'message' => 'ไม่พบข้อมูลบัญชี Instagram ที่เชื่อมต่อไว้'], 404);
        }

        $rawIds = $request->input('account_ids', []);
        $validIds = is_array($rawIds)
            ? array_values(array_unique(array_filter(array_map('strval', $rawIds), fn ($id) => isset($accounts[$id]))))
            : [];

        Setting::set('omnichannel_ig_connected_ids', json_encode($validIds, JSON_UNESCAPED_UNICODE), 'omnichannel');

        $fullPages = json_decode((string) Setting::get('omnichannel_meta_pages_tokens', '{}'), true) ?: [];
        $connectedPageIds = json_decode((string) Setting::get('omnichannel_fb_connected_page_ids', '[]'), true);
        if (!is_array($connectedPageIds)) {
            $connectedPageIds = [];
        }
        $this->refreshCombinedIgSummarySettings($connectedPageIds, $fullPages);

        $syncStats = !empty($validIds)
            ? $this->syncMetaPageConversations([], [], 15, false, $validIds, $accounts)
            : ['conversations' => 0, 'messages' => 0, 'errors' => []];

        AuditLog::record('omnichannel', 'update', 'อัปเดตบัญชี Instagram แยกที่เชื่อมต่อ (' . count($validIds) . ' บัญชี)', 'omnichannel_instagram');

        $msg = count($validIds) > 0
            ? 'เปิดเชื่อมบัญชี IG แยก ' . count($validIds) . ' บัญชี'
                . (($syncStats['conversations'] ?? 0) > 0 ? " · ดึงแชท {$syncStats['conversations']} ห้อง" : '')
            : 'ปิดรับแชทจากบัญชี IG แยกทั้งหมดแล้ว';

        return response()->json([
            'success' => true,
            'message' => $msg,
            'sync' => $syncStats,
            'status' => self::getIntegrationStatusSummary(),
        ]);
    }

    /**
     * Step 1: Redirect admin to TikTok Business OAuth consent screen.
     */
    public function tiktokOAuthRedirect(Request $request): RedirectResponse
    {
        $returnTo = $this->resolveOAuthReturnRoute($request->query('return_to'));
        $clientKey = self::resolveTiktokClientKey();
        $clientSecret = self::resolveTiktokClientSecret();

        if ($clientKey === '' || $clientSecret === '') {
            return redirect()->route($returnTo, ['open_integrations' => 1])
                ->with('oauth_error', 'ยังไม่ได้ใส่ TikTok Client Key และ Client Secret กรุณากรอกในส่วน "ตั้งค่า TikTok App" แล้วกดบันทึกก่อนครับ');
        }

        $state = $this->buildSignedOAuthState('tiktok', $returnTo, $request);
        $request->session()->put('omni_tiktok_oauth_state', $state);
        $request->session()->put('omni_tiktok_return_to', $returnTo);

        $query = http_build_query([
            'client_key' => $clientKey,
            'scope' => 'user.info.basic,message.list,message.send',
            'response_type' => 'code',
            'redirect_uri' => route('pos.omnichannel.oauth.tiktok.callback'),
            'state' => $state,
        ]);

        return redirect()->away("https://www.tiktok.com/v2/auth/authorize/?{$query}");
    }

    /**
     * Step 2: Handle TikTok OAuth callback and exchange authorization code for access token.
     */
    public function tiktokOAuthCallback(Request $request): RedirectResponse
    {
        $sessionReturnTo = $request->session()->pull('omni_tiktok_return_to');
        $expectedState = (string) $request->session()->pull('omni_tiktok_oauth_state', '');
        $incomingState = (string) $request->query('state', '');
        $verifiedState = $this->verifyOAuthState('tiktok', $incomingState, $expectedState, $request);
        $returnTo = $this->resolveOAuthReturnRoute($verifiedState['r'] ?? $sessionReturnTo);

        if ($request->filled('error')) {
            $desc = (string) ($request->query('error_description') ?: $request->query('error'));
            return redirect()->route($returnTo, ['open_integrations' => 1])
                ->with('oauth_error', 'ยกเลิกหรือเชื่อมต่อ TikTok ไม่สำเร็จ: ' . $desc);
        }

        if ($verifiedState === null) {
            return redirect()->route($returnTo, ['open_integrations' => 1])
                ->with('oauth_error', 'TikTok OAuth state ไม่ถูกต้องหรือหมดอายุ กรุณากดเชื่อมต่อใหม่');
        }

        $code = trim((string) $request->query('code', ''));
        $clientKey = self::resolveTiktokClientKey();
        $clientSecret = self::resolveTiktokClientSecret();

        if ($code === '' || $clientKey === '' || $clientSecret === '') {
            return redirect()->route($returnTo, ['open_integrations' => 1])
                ->with('oauth_error', 'ข้อมูล Code หรือ TikTok Client Key / Secret ไม่ครบถ้วน');
        }

        try {
            $tokenRes = Http::asForm()->withoutVerifying()->timeout(12)->post('https://open.tiktokapis.com/v2/oauth/token/', [
                'client_key' => $clientKey,
                'client_secret' => $clientSecret,
                'code' => $code,
                'grant_type' => 'authorization_code',
                'redirect_uri' => route('pos.omnichannel.oauth.tiktok.callback'),
            ]);

            $tokenData = $tokenRes->json() ?: [];
            $accessToken = trim((string) ($tokenData['access_token'] ?? ''));

            if (!$tokenRes->successful() || $accessToken === '') {
                $errMsg = $tokenData['error_description'] ?? $tokenData['message'] ?? 'ไม่สามารถแลก Token จาก TikTok ได้';
                return redirect()->route($returnTo, ['open_integrations' => 1])
                    ->with('oauth_error', $errMsg);
            }

            $openId = trim((string) ($tokenData['open_id'] ?? ''));
            $refreshToken = trim((string) ($tokenData['refresh_token'] ?? ''));
            $expiresIn = (int) ($tokenData['expires_in'] ?? 86400);

            Setting::set('omnichannel_tiktok_access_token', $accessToken, 'omnichannel');
            if ($refreshToken !== '') {
                Setting::set('omnichannel_tiktok_refresh_token', $refreshToken, 'omnichannel');
            }
            if ($openId !== '') {
                Setting::set('omnichannel_tiktok_open_id', $openId, 'omnichannel');
            }
            Setting::set('omnichannel_tiktok_expires_at', Carbon::now()->addSeconds(max(60, $expiresIn))->toIso8601String(), 'omnichannel');

            $displayName = $openId !== '' ? ('TikTok (' . substr($openId, -6) . ')') : 'TikTok Business';
            try {
                $infoRes = Http::withoutVerifying()->timeout(8)->withToken($accessToken)
                    ->get('https://open.tiktokapis.com/v2/user/info/', ['fields' => 'open_id,display_name']);
                $fetchedName = trim((string) ($infoRes->json('data.user.display_name') ?? ''));
                if ($fetchedName !== '') {
                    $displayName = $fetchedName;
                }
            } catch (\Throwable $ignored) {
            }

            Setting::set('omnichannel_tiktok_display_name', $displayName, 'omnichannel');
            AuditLog::record('omnichannel', 'update', "เชื่อมต่อ TikTok OAuth สำเร็จ: {$displayName}", 'omnichannel_tiktok');

            return redirect()->route($returnTo, ['open_integrations' => 1, 'oauth_connected' => 'tiktok'])
                ->with('oauth_success', "เชื่อมต่อบัญชี {$displayName} เรียบร้อยแล้ว!");
        } catch (\Throwable $e) {
            Log::warning('TikTok OAuth callback failed: ' . $e->getMessage());
            return redirect()->route($returnTo, ['open_integrations' => 1])
                ->with('oauth_error', 'เกิดข้อผิดพลาดระหว่างเชื่อมต่อ TikTok: ' . $e->getMessage());
        }
    }

    /**
     * Disconnect a connected social channel cleanly.
     */
    public function disconnectChannelOAuth(Request $request): JsonResponse
    {
        $channel = strtolower(trim((string) $request->input('channel', '')));

        if (in_array($channel, ['meta', 'facebook', 'instagram', 'instagram_standalone'], true)) {
            if ($channel === 'instagram_standalone' || $channel === 'instagram') {
                $targetAccId = trim((string) $request->input('account_id', ''));
                $standalone = json_decode((string) Setting::get('omnichannel_ig_standalone_accounts', '{}'), true) ?: [];
                $igConnectedIds = json_decode((string) Setting::get('omnichannel_ig_connected_ids', '[]'), true);
                if (!is_array($igConnectedIds)) {
                    $igConnectedIds = [];
                }
                if ($targetAccId !== '') {
                    unset($standalone[$targetAccId]);
                    $igConnectedIds = array_values(array_filter(array_map('strval', $igConnectedIds), fn ($id) => $id !== $targetAccId));
                } else {
                    $standalone = [];
                    $igConnectedIds = [];
                }
                Setting::set('omnichannel_ig_standalone_accounts', json_encode($standalone, JSON_UNESCAPED_UNICODE), 'omnichannel');
                Setting::set('omnichannel_ig_connected_ids', json_encode($igConnectedIds, JSON_UNESCAPED_UNICODE), 'omnichannel');

                $fullPages = json_decode((string) Setting::get('omnichannel_meta_pages_tokens', '{}'), true) ?: [];
                $connectedPageIds = json_decode((string) Setting::get('omnichannel_fb_connected_page_ids', '[]'), true);
                $this->refreshCombinedIgSummarySettings(is_array($connectedPageIds) ? $connectedPageIds : [], $fullPages);
            } else {
                Setting::set('omnichannel_fb_page_token', '', 'omnichannel');
                Setting::set('omnichannel_fb_page_id', '', 'omnichannel');
                Setting::set('omnichannel_fb_page_name', '', 'omnichannel');
                Setting::set('omnichannel_fb_page_avatar', '', 'omnichannel');
                Setting::set('omnichannel_meta_webhook_subscribed', '0', 'omnichannel');
                Setting::set('omnichannel_fb_connected_page_ids', '[]', 'omnichannel');
                Setting::set('omnichannel_meta_pages_cache', '[]', 'omnichannel');
                Setting::set('omnichannel_meta_pages_tokens', '{}', 'omnichannel');
                $this->refreshCombinedIgSummarySettings([], []);
            }
        } elseif ($channel === 'tiktok') {
            Setting::set('omnichannel_tiktok_access_token', '', 'omnichannel');
            Setting::set('omnichannel_tiktok_refresh_token', '', 'omnichannel');
            Setting::set('omnichannel_tiktok_open_id', '', 'omnichannel');
            Setting::set('omnichannel_tiktok_display_name', '', 'omnichannel');
            Setting::set('omnichannel_tiktok_expires_at', '', 'omnichannel');
        } elseif ($channel === 'line') {
            Setting::set('omnichannel_line_channel_token', '', 'omnichannel');
            Setting::set('omnichannel_line_channel_secret', '', 'omnichannel');
            Setting::set('omnichannel_line_channel_id', '', 'omnichannel');
        } else {
            return response()->json(['success' => false, 'message' => 'ไม่พบช่องทางที่ต้องการยกเลิก'], 422);
        }

        AuditLog::record('omnichannel', 'update', "ยกเลิกการเชื่อมต่อช่องทาง {$channel}", 'omnichannel_disconnect');

        return response()->json([
            'success' => true,
            'message' => 'ยกเลิกการเชื่อมต่อเรียบร้อยแล้ว',
            'status' => self::getIntegrationStatusSummary(),
        ]);
    }

    private function syncConnectedMetaPages(array $pageIds, array $fullPages): bool
    {
        $cleanIds = array_values(array_filter(array_map('strval', $pageIds), fn ($id) => isset($fullPages[$id])));
        Setting::set('omnichannel_fb_connected_page_ids', json_encode($cleanIds, JSON_UNESCAPED_UNICODE), 'omnichannel');

        if (empty($cleanIds)) {
            Setting::set('omnichannel_fb_page_token', '', 'omnichannel');
            Setting::set('omnichannel_fb_page_id', '', 'omnichannel');
            Setting::set('omnichannel_fb_page_name', '', 'omnichannel');
            Setting::set('omnichannel_fb_page_avatar', '', 'omnichannel');
            Setting::set('omnichannel_meta_webhook_subscribed', '0', 'omnichannel');
            $this->refreshCombinedIgSummarySettings([], []);
            return false;
        }

        $primary = $fullPages[$cleanIds[0]];
        Setting::set('omnichannel_fb_page_token', (string) ($primary['access_token'] ?? ''), 'omnichannel');
        Setting::set('omnichannel_fb_page_id', (string) ($primary['id'] ?? ''), 'omnichannel');
        $names = array_values(array_filter(array_map(fn ($id) => $fullPages[$id]['name'] ?? '', $cleanIds)));
        Setting::set('omnichannel_fb_page_name', implode(', ', $names), 'omnichannel');
        Setting::set('omnichannel_fb_page_avatar', (string) ($primary['avatar'] ?? ''), 'omnichannel');

        $this->refreshCombinedIgSummarySettings($cleanIds, $fullPages);

        $allSubscribed = true;
        foreach ($cleanIds as $cid) {
            if (!$this->subscribeSingleMetaPageWebhook($fullPages[$cid])) {
                $allSubscribed = false;
            }
        }

        Setting::set('omnichannel_meta_webhook_subscribed', $allSubscribed ? '1' : '0', 'omnichannel');
        return $allSubscribed;
    }

    private function fetchMetaPageConversationsPayload(string $endpointUrl, string $pageToken, int $limit, int $msgLimit, string $platform = ''): array
    {
        $primaryFields = "id,updated_time,unread_count,participants{id,name,picture{url,is_silhouette}},messages.limit({$msgLimit}){id,message,created_time,from,to,is_unsupported,attachments{id,name,mime_type,size,file_url,image_data,video_data,generic_template},shares{id,name,description,link}}";
        $fallbackFields = "id,updated_time,unread_count,participants,messages.limit({$msgLimit}){id,message,created_time,from,attachments{id,name,mime_type,size,file_url,image_data,video_data}}";
        $liteFields = 'id,updated_time,unread_count,participants,messages.limit(10){id,message,created_time,from,attachments{id,name,mime_type,size,file_url,image_data,video_data}}';

        $attempts = [
            ['fields' => $primaryFields, 'limit' => $limit, 'timeout' => 10],
            ['fields' => $fallbackFields, 'limit' => $limit, 'timeout' => 10],
            ['fields' => $liteFields, 'limit' => min($limit, 15), 'timeout' => 10],
        ];

        $lastErr = '';
        foreach ($attempts as $i => $cfg) {
            try {
                $queryParams = array_filter([
                    'platform' => $platform !== '' ? $platform : null,
                    'fields' => $cfg['fields'],
                    'limit' => $cfg['limit'],
                    'access_token' => $pageToken,
                ], fn ($v) => $v !== null);

                $res = Http::withoutVerifying()->timeout($cfg['timeout'])->get($endpointUrl, $queryParams);
                if ($res->successful()) {
                    $rows = $res->json('data');
                    return ['ok' => true, 'data' => is_array($rows) ? $rows : []];
                }

                $errJson = $res->json('error') ?: [];
                $errCode = (int) ($errJson['code'] ?? 0);
                $lastErr = trim((string) ($errJson['message'] ?? ('HTTP ' . $res->status())));
                $isTransientOrFieldIssue = ($errCode === 100 && $i === 0)
                    || in_array($errCode, [1, 2, 4], true)
                    || $res->status() >= 500
                    || str_contains(strtolower($lastErr), 'reduce the amount of data');
                if (!$isTransientOrFieldIssue) {
                    return ['ok' => false, 'code' => $errCode, 'error' => $lastErr];
                }
            } catch (\Throwable $e) {
                $lastErr = $e->getMessage();
            }
        }

        return ['ok' => false, 'code' => 0, 'error' => $lastErr ?: 'เชื่อมต่อ Graph API ไม่สำเร็จ'];
    }

    /**
     * Fetch recent real conversations & messages across connected Meta Pages (FB + Page-linked IG) and Standalone IG accounts.
     */
    private function syncMetaPageConversations(
        array $pageIds,
        array $fullPages,
        int $limit = 15,
        bool $lightMode = false,
        array $igConnectedIds = [],
        array $standaloneIgAccounts = []
    ): array {
        $summary = [
            'conversations' => 0,
            'ig_conversations' => 0,
            'messages' => 0,
            'updated_messages' => 0,
            'avatars_fetched' => 0,
            'avatar_error' => null,
            'pages_synced' => 0,
            'pages_total' => count($pageIds) + count($igConnectedIds),
            'errors' => [],
        ];
        if (!Schema::hasTable('social_conversations') || !Schema::hasTable('chat_messages')) {
            return $summary;
        }

        $graphVersion = self::resolveMetaGraphVersion();
        $msgLimit = $lightMode ? 10 : 20;
        $maxProfileFetchesPerSource = $lightMode ? 6 : 20;
        $emptyAvatarCooldown = $lightMode ? 300 : 10;

        // Build unified sync sources: (1) Meta FB Page, (2) Meta Page-Linked IG, (3) Standalone IG Direct
        $sources = [];
        foreach ($pageIds as $pid) {
            $page = $fullPages[(string) $pid] ?? null;
            if (!$page || empty($page['access_token'])) {
                $summary['errors'][] = "เพจ {$pid}: ไม่พบ Page Access Token (กรุณากดเชื่อม Facebook OAuth ใหม่)";
                continue;
            }
            $pageId = (string) ($page['id'] ?? $pid);
            $igId = trim((string) ($page['ig_id'] ?? ''));
            $igUser = ltrim(trim((string) ($page['ig_username'] ?? '')), '@');
            $pageName = (string) ($page['name'] ?? 'Facebook Page');
            $pageAvatar = trim((string) ($page['avatar'] ?? ''));
            $igAvatar = trim((string) ($page['ig_avatar'] ?? '')) ?: $pageAvatar;
            $pageToken = (string) $page['access_token'];

            $sources[] = [
                'source_key' => "fb:{$pageId}",
                'channel' => 'facebook',
                'ig_source' => 'meta_page',
                'host' => 'https://graph.facebook.com',
                'endpoint' => "https://graph.facebook.com/{$graphVersion}/{$pageId}/conversations",
                'platform' => '',
                'page_id' => $pageId,
                'ig_id' => $igId,
                'ig_username' => $igUser,
                'label' => $pageName,
                'page_name' => $pageName,
                'page_avatar' => $pageAvatar,
                'token' => $pageToken,
                'optional' => false,
            ];

            if ($igId !== '') {
                $sources[] = [
                    'source_key' => "meta_ig:{$pageId}",
                    'channel' => 'instagram',
                    'ig_source' => 'meta_page',
                    'host' => 'https://graph.facebook.com',
                    'endpoint' => "https://graph.facebook.com/{$graphVersion}/{$pageId}/conversations",
                    'platform' => 'instagram',
                    'page_id' => $pageId,
                    'ig_id' => $igId,
                    'ig_username' => $igUser,
                    'label' => $igUser !== '' ? "IG @{$igUser}" : "{$pageName} (IG)",
                    'page_name' => $igUser !== '' ? "@{$igUser}" : $pageName,
                    'page_avatar' => $igAvatar,
                    'token' => $pageToken,
                    'optional' => true,
                ];
            }
        }

        foreach ($igConnectedIds as $igAccId) {
            $acc = $standaloneIgAccounts[(string) $igAccId] ?? null;
            if (!is_array($acc) || empty($acc['access_token'])) {
                $summary['errors'][] = "Instagram {$igAccId}: ไม่พบ Access Token กรุณาเชื่อมต่อบัญชี IG ใหม่";
                continue;
            }
            $igIdResolved = (string) ($acc['id'] ?? $igAccId);
            $igToken = $this->chatService->resolveValidInstagramAccountToken((string) $igAccId) ?: (string) $acc['access_token'];
            $igUser = ltrim(trim((string) ($acc['username'] ?? '')), '@');
            $igLabel = $igUser !== '' ? "@{$igUser}" : (string) ($acc['name'] ?? 'Instagram');
            $igAvatar = trim((string) ($acc['avatar'] ?? ''));
            $isUnified = strtolower(trim((string) ($acc['auth_mode'] ?? 'ig_direct'))) === 'meta_unified';

            $sources[] = [
                'source_key' => ($isUnified ? 'ig_unified:' : 'ig_direct:') . $igAccId,
                'channel' => 'instagram',
                'ig_source' => $isUnified ? 'meta_unified' : 'ig_direct',
                'host' => $isUnified ? 'https://graph.facebook.com' : 'https://graph.instagram.com',
                'endpoint' => $isUnified
                    ? "https://graph.facebook.com/{$graphVersion}/{$igIdResolved}/conversations"
                    : "https://graph.instagram.com/{$graphVersion}/me/conversations",
                'platform' => 'instagram',
                'page_id' => '',
                'ig_id' => $igIdResolved,
                'ig_username' => $igUser,
                'label' => "IG {$igLabel}",
                'page_name' => $igLabel,
                'page_avatar' => $igAvatar,
                'token' => $igToken,
                'optional' => false,
            ];
        }

        $pendingAvatarsBySource = [];

        // Phase 1: Pull and save conversations & messages across ALL sources first
        foreach ($sources as $src) {
            $fetched = $this->fetchMetaPageConversationsPayload(
                $src['endpoint'],
                $src['token'],
                $limit,
                $msgLimit,
                $src['platform']
            );

            if (empty($fetched['ok'])) {
                $errCode = (int) ($fetched['code'] ?? 0);
                $errMsg = (string) ($fetched['error'] ?? 'Unknown Graph error');
                $summary['errors'][] = "{$src['label']}: {$errMsg}";
                Log::warning("Meta/IG conversations sync failed for {$src['label']}: {$errMsg} (code={$errCode})");
                continue;
            }

            if (!$src['optional']) {
                $summary['pages_synced']++;
            }

            foreach ($fetched['data'] ?? [] as $conv) {
                try {
                    $this->upsertSyncedMetaOrIgConversation($conv, $src, $graphVersion, $lightMode, $emptyAvatarCooldown, $summary, $pendingAvatarsBySource);
                } catch (\Throwable $ce) {
                    if (count($summary['errors']) < 6) {
                        $summary['errors'][] = "{$src['label']}: " . $ce->getMessage();
                    }
                    Log::warning("Meta/IG conversation sync error ({$src['label']}): " . $ce->getMessage());
                }
            }
        }

        // Phase 2: Round-robin fallback avatar probes across sources within a bounded wall-clock budget
        if (!empty($pendingAvatarsBySource)) {
            $probeStartedAt = microtime(true);
            $maxProfileProbeSeconds = $lightMode ? 4.0 : 10.0;
            $sourceState = [];
            foreach (array_keys($pendingAvatarsBySource) as $sKey) {
                $sourceState[$sKey] = ['count' => 0, 'denied' => false, 'skip_part_pic' => false];
            }

            while (!empty($pendingAvatarsBySource) && (microtime(true) - $probeStartedAt) < $maxProfileProbeSeconds) {
                $madeProgress = false;
                foreach (array_keys($pendingAvatarsBySource) as $sKey) {
                    if ((microtime(true) - $probeStartedAt) >= $maxProfileProbeSeconds) {
                        break 2;
                    }
                    $st = &$sourceState[$sKey];
                    if ($st['denied'] || $st['count'] >= $maxProfileFetchesPerSource || empty($pendingAvatarsBySource[$sKey])) {
                        unset($pendingAvatarsBySource[$sKey]);
                        continue;
                    }

                    $item = array_shift($pendingAvatarsBySource[$sKey]);
                    $madeProgress = true;
                    $st['count']++;

                    /** @var SocialConversation $sc */
                    $sc = $item['sc'];
                    $nowTs = Carbon::now()->timestamp;
                    $scMeta = is_array($sc->metadata) ? $sc->metadata : [];
                    $scMeta['customer_avatar_attempted_at'] = $nowTs;

                    $prof = $this->fetchMetaCustomerProfile(
                        $item['customer_id'],
                        $item['token'],
                        $item['channel'],
                        $item['conv_id'],
                        $st['skip_part_pic'],
                        $item['host']
                    );
                    if (!empty($prof['avatar'])) {
                        $scMeta['customer_avatar'] = $prof['avatar'];
                        $scMeta['customer_avatar_fetched_at'] = $nowTs;
                        $summary['avatars_fetched']++;
                    } else {
                        if (!empty($prof['participants_unsupported'])) {
                            $st['skip_part_pic'] = true;
                        }
                        if (!empty($prof['permission_denied'])) {
                            $st['denied'] = true;
                        }
                        if (!empty($prof['error']) && empty($summary['avatar_error'])) {
                            $summary['avatar_error'] = $this->formatMetaAvatarDiagnostic((string) $prof['error'], (int) ($prof['error_code'] ?? 0));
                        }
                    }
                    if (!empty($prof['name']) && (str_starts_with((string) $sc->customer_name, 'ลูกค้า FB (') || str_starts_with((string) $sc->customer_name, 'ลูกค้า IG ('))) {
                        $sc->customer_name = mb_strimwidth((string) $prof['name'], 0, 240, '', 'UTF-8');
                    }
                    $sc->metadata = $scMeta;
                    $sc->save();
                }
                if (!$madeProgress) {
                    break;
                }
            }
        }

        return $summary;
    }

    private function upsertSyncedMetaOrIgConversation(
        array $conv,
        array $src,
        string $graphVersion,
        bool $lightMode,
        int $emptyAvatarCooldown,
        array &$summary,
        array &$pendingAvatarsBySource
    ): void {
        $rawMsgs = $conv['messages']['data'] ?? [];
        if (!is_array($rawMsgs) || empty($rawMsgs)) {
            return;
        }

        $channel = (string) ($src['channel'] ?? 'facebook');
        $pageId = (string) ($src['page_id'] ?? '');
        $igId = (string) ($src['ig_id'] ?? '');
        $igUsername = (string) ($src['ig_username'] ?? '');
        $pageName = (string) ($src['page_name'] ?? ($channel === 'instagram' ? 'Instagram' : 'Facebook Page'));
        $pageAvatar = (string) ($src['page_avatar'] ?? '');
        $token = (string) ($src['token'] ?? '');

        $isOwnId = fn (string $cand): bool => ($cand !== '' && (($pageId !== '' && $cand === $pageId) || ($igId !== '' && $cand === $igId)));
        $isOwnUsername = fn (string $candName): bool => $channel === 'instagram'
            && $igUsername !== ''
            && strtolower(ltrim(trim($candName), '@')) === strtolower($igUsername);

        $participantList = $conv['participants']['data'] ?? [];
        $customerId = '';
        $customerName = '';
        $participantAvatar = '';
        foreach ($participantList as $part) {
            $partId = trim((string) ($part['id'] ?? ''));
            $partUser = trim((string) ($part['username'] ?? ($part['name'] ?? '')));
            if ($partId !== '' && !$isOwnId($partId) && !$isOwnUsername($partUser)) {
                $customerId = $partId;
                $customerName = trim((string) ($part['name'] ?? ''));
                if ($customerName === '' && !empty($part['username'])) {
                    $customerName = '@' . ltrim((string) $part['username'], '@');
                }
                $pPic = $part['picture']['data'] ?? ($part['picture'] ?? []);
                if (is_array($pPic) && !empty($pPic['url']) && empty($pPic['is_silhouette'])) {
                    $participantAvatar = trim((string) $pPic['url']);
                }
                break;
            }
        }

        if ($customerId === '') {
            foreach ($rawMsgs as $rm) {
                $fid = trim((string) ($rm['from']['id'] ?? ''));
                $fName = trim((string) ($rm['from']['username'] ?? ($rm['from']['name'] ?? '')));
                if ($fid !== '' && !$isOwnId($fid) && !$isOwnUsername($fName)) {
                    $customerId = $fid;
                    $customerName = trim((string) ($rm['from']['name'] ?? $fName));
                    break;
                }
            }
        }

        if ($customerId === '') {
            $customerId = trim((string) ($conv['id'] ?? ''));
        }
        if ($customerId === '') {
            return;
        }
        if ($customerName === '') {
            $customerName = ($channel === 'instagram' ? 'ลูกค้า IG (' : 'ลูกค้า FB (') . substr($customerId, -5) . ')';
        }

        $threadKey = "{$channel}:{$customerId}";
        $sc = SocialConversation::firstOrNew(['thread_key' => $threadKey]);
        $sc->channel = $channel;
        $sc->external_user_id = mb_strimwidth($customerId, 0, 115, '', 'UTF-8');
        $sc->customer_name = mb_strimwidth($customerName, 0, 240, '', 'UTF-8');
        $nowTs = Carbon::now()->timestamp;
        $scMeta = array_filter(array_merge($sc->metadata ?? [], [
            'ig_source' => $channel === 'instagram' ? ($src['ig_source'] ?? null) : null,
            'ig_account_id' => $igId !== '' ? $igId : null,
            'ig_username' => $igUsername !== '' ? $igUsername : null,
            'page_id' => $pageId !== '' ? $pageId : null,
            'page_name' => $pageName,
            'page_avatar' => $pageAvatar !== '' ? $pageAvatar : null,
            'fb_conversation_id' => $conv['id'] ?? null,
            'thread_synced_at' => $nowTs,
        ]), fn ($v) => $v !== null);

        $existingAvatar = trim((string) ($scMeta['customer_avatar'] ?? ''));
        $avatarFetchedAt = (int) ($scMeta['customer_avatar_fetched_at'] ?? 0);
        $avatarAttemptedAt = (int) ($scMeta['customer_avatar_attempted_at'] ?? 0);
        $avatarExpiring = $existingAvatar !== '' && $this->isMetaCdnUrlExpiringSoon($existingAvatar, $nowTs);
        $needsAvatarRefresh = ($existingAvatar === '' && ($nowTs - $avatarAttemptedAt) > $emptyAvatarCooldown)
            || ($avatarExpiring && ($nowTs - $avatarAttemptedAt) > $emptyAvatarCooldown)
            || ($existingAvatar !== '' && ($nowTs - $avatarFetchedAt) > 21600);

        if ($participantAvatar !== '' && ($existingAvatar === '' || $avatarExpiring || ($nowTs - $avatarFetchedAt) > 21600)) {
            $scMeta['customer_avatar'] = $participantAvatar;
            $scMeta['customer_avatar_fetched_at'] = $nowTs;
            $scMeta['customer_avatar_attempted_at'] = $nowTs;
            $summary['avatars_fetched']++;
        } elseif ($needsAvatarRefresh && !str_starts_with($customerId, 't_')) {
            $pendingAvatarsBySource[$src['source_key']][] = [
                'sc' => $sc,
                'channel' => $channel,
                'host' => $src['host'],
                'token' => $token,
                'customer_id' => $customerId,
                'conv_id' => (string) ($conv['id'] ?? ''),
            ];
        }

        $sc->metadata = $scMeta;
        if (!$sc->exists) {
            $sc->is_ai_enabled = true;
        }

        $this->processMetaConversationMessages($sc, $rawMsgs, [
            'channel' => $channel,
            'page_id' => $pageId,
            'ig_id' => $igId,
            'ig_username' => $igUsername,
            'page_name' => $pageName,
            'page_token' => $token,
            'graph_host' => $src['host'],
            'customer_id' => $customerId,
            'customer_name' => $customerName,
            'graph_version' => $graphVersion,
            'light_mode' => $lightMode,
            'fb_updated_time' => $conv['updated_time'] ?? null,
            'fb_unread' => (int) ($conv['unread_count'] ?? 0),
        ], $summary);

        $summary['conversations']++;
        if ($channel === 'instagram') {
            $summary['ig_conversations'] = (int) ($summary['ig_conversations'] ?? 0) + 1;
        }
    }

    /**
     * Normalize, correlate, timestamp-heal (Asia/Bangkok), and upsert Meta Graph messages for a conversation.
     */
    private function processMetaConversationMessages(SocialConversation $sc, array $rawMsgs, array $ctx, array &$summary = []): void
    {
        $summary['messages'] = (int) ($summary['messages'] ?? 0);
        $summary['updated_messages'] = (int) ($summary['updated_messages'] ?? 0);

        $appTz = config('app.timezone', 'Asia/Bangkok') ?: 'Asia/Bangkok';
        $graphVersion = (string) ($ctx['graph_version'] ?? self::resolveMetaGraphVersion());
        $graphHost = rtrim((string) ($ctx['graph_host'] ?? 'https://graph.facebook.com'), '/');
        $channel = strtolower(trim((string) ($ctx['channel'] ?? ($sc->channel ?: 'facebook')))) ?: 'facebook';
        $pageId = (string) ($ctx['page_id'] ?? '');
        $igId = (string) ($ctx['ig_id'] ?? '');
        $igUsername = ltrim(strtolower(trim((string) ($ctx['ig_username'] ?? ''))), '@');
        $pageName = (string) ($ctx['page_name'] ?? ($channel === 'instagram' ? 'Instagram' : 'Facebook Page'));
        $pageToken = (string) ($ctx['page_token'] ?? '');
        $customerId = (string) ($ctx['customer_id'] ?? $sc->external_user_id ?? '');
        $customerName = trim((string) ($ctx['customer_name'] ?? '')) ?: ($sc->customer_name ?: ($channel === 'instagram' ? 'ลูกค้า IG' : 'ลูกค้า FB'));
        $lightMode = !empty($ctx['light_mode']);
        $threadKey = (string) $sc->thread_key;

        $hasChannelCol = Schema::hasColumn('chat_messages', 'channel');
        $hasExtMsgCol = Schema::hasColumn('chat_messages', 'external_message_id');
        $hasRichCols = Schema::hasColumn('chat_messages', 'message_type');

        $reversed = array_reverse(array_values($rawMsgs));
        $indexed = [];
        foreach ($reversed as $idx => $item) {
            $indexed[] = [
                'idx' => $idx,
                'ts' => !empty($item['created_time']) ? Carbon::parse($item['created_time'])->timestamp : 0,
                'data' => $item,
            ];
        }
        usort($indexed, fn (array $a, array $b) => ($a['ts'] <=> $b['ts']) ?: ($a['idx'] <=> $b['idx']));
        $orderedMsgs = array_column($indexed, 'data');

        // Pre-pass: locate transfer request notices, bank-slip payment confirmations, and slip images
        $transferNoticeTimestamps = [];
        $slipPaymentEvents = [];
        $batchImages = [];
        foreach ($orderedMsgs as $probe) {
            $pText = trim((string) ($probe['message'] ?? ''));
            $pTs = !empty($probe['created_time'])
                ? Carbon::parse($probe['created_time'])->timestamp
                : 0;
            $pImg = $probe['attachments']['data'][0]['image_data']['url']
                ?? ($probe['attachments']['data'][0]['file_url'] ?? null);

            if (!empty($pImg)) {
                $batchImages[] = ['ts' => $pTs, 'url' => (string) $pImg];
            }
            if ($pText !== '' && preg_match('/transfer request|คำขอให้โอน|ส่งคำขอให้โอน/iu', $pText)) {
                $transferNoticeTimestamps[] = $pTs;
            }
            if ($pText !== '' && ($slipEv = $this->chatService->classifyMetaPaymentSlipEvent($pText))) {
                $slipPaymentEvents[] = [
                    'ts' => $pTs,
                    'payer' => $slipEv['payer'] ?? $customerName,
                    'amount' => $slipEv['amount'] ?? null,
                ];
            }
        }

        $lastMsgText = $sc->last_message;
        $lastHumanPreview = null;
        $lastMsgSender = $sc->last_message_sender ?: 'customer';
        $lastMsgAt = $sc->last_message_at;
        $detailFetchCount = 0;

        foreach ($orderedMsgs as $m) {
            $extMsgId = trim((string) ($m['id'] ?? ''));
            $fromId = trim((string) ($m['from']['id'] ?? ''));
            $fromName = trim((string) ($m['from']['name'] ?? ($m['from']['username'] ?? '')));
            $fromUser = ltrim(strtolower(trim((string) ($m['from']['username'] ?? $fromName))), '@');
            $isShopSender = ($pageId !== '' && $fromId === $pageId)
                || ($igId !== '' && $fromId === $igId)
                || ($channel === 'instagram' && $igUsername !== '' && $fromUser !== '' && $fromUser === $igUsername);
            $sender = $isShopSender ? 'shop' : 'customer';
            $senderName = $isShopSender
                ? ($fromName !== '' ? $fromName : $pageName)
                : ($customerName !== '' ? $customerName : $fromName);

            $rawMsgText = trim((string) ($m['message'] ?? ''));
            $hasQuickMedia = !empty($m['attachments']['data'][0]['image_data']['url'])
                || !empty($m['attachments']['data'][0]['video_data']['url'])
                || !empty($m['attachments']['data'][0]['file_url'])
                || !empty($m['shares']['data'])
                || !empty($m['attachments']['data'][0]['generic_template']);

            $createdAt = !empty($m['created_time'])
                ? Carbon::parse($m['created_time'])->timezone($appTz)
                : Carbon::now($appTz);

            $existingRow = ($extMsgId !== '' && $hasExtMsgCol)
                ? ChatMessage::where('external_message_id', $extMsgId)->first()
                : null;

            // Secondary match for legacy rows imported before external_message_id existed (or UTC-shifted by 7h)
            if (!$existingRow && $extMsgId !== '' && $hasChannelCol && $rawMsgText !== '') {
                $candidateQuery = ChatMessage::where('channel_thread_id', $threadKey)
                    ->whereNull('external_message_id')
                    ->where('sender', $sender)
                    ->where('message', $rawMsgText)
                    ->get();
                foreach ($candidateQuery as $cand) {
                    $candTs = $cand->created_at ? $cand->created_at->timestamp : 0;
                    $utcMinus7 = $createdAt->copy()->subHours(7)->timestamp;
                    if (abs($candTs - $createdAt->timestamp) <= 120 || abs($candTs - $utcMinus7) <= 120) {
                        $existingRow = $cand;
                        break;
                    }
                }
            }

            // Fast skip in light background polling when existing message is already clean & synced
            if ($lightMode && $existingRow) {
                $exMsg = trim((string) ($existingRow->message ?? ''));
                $exTs = $existingRow->created_at ? $existingRow->created_at->timestamp : 0;
                $exClean = $exMsg !== '[ข้อความจาก Facebook]'
                    && !str_starts_with($exMsg, '[การ์ดหรือสื่อพิเศษ')
                    && abs($exTs - $createdAt->timestamp) <= 5;
                if ($exClean) {
                    $lastMsgText = $exMsg ?: '[ส่งรูปภาพ]';
                    if (($existingRow->message_type ?? 'text') !== 'system') {
                        $lastHumanPreview = $lastMsgText;
                    }
                    $lastMsgSender = $sender;
                    $lastMsgAt = $createdAt;
                    continue;
                }
            }

            // Deep detail probe on empty-text/unsupported Meta messages (caps at 6 per conversation)
            if ($rawMsgText === '' && !$hasQuickMedia && $extMsgId !== '' && $pageToken !== '' && $detailFetchCount < 6) {
                $detailFetchCount++;
                try {
                    $detailRes = Http::withoutVerifying()->timeout(4)->get("{$graphHost}/{$graphVersion}/{$extMsgId}", [
                        'fields' => 'id,message,created_time,from,to,is_unsupported,sticker,attachments{id,name,mime_type,size,file_url,image_data,video_data,generic_template},shares{id,name,description,link}',
                        'access_token' => $pageToken,
                    ]);
                    if ($detailRes->successful() && is_array($detailRes->json())) {
                        $m = array_replace_recursive($m, $detailRes->json());
                    }
                } catch (\Throwable $ignored) {
                }
            }

            $msgTs = $createdAt->timestamp;
            $hasNearbyTransfer = false;
            foreach ($transferNoticeTimestamps as $tTs) {
                if (abs($tTs - $msgTs) <= 180) {
                    $hasNearbyTransfer = true;
                    break;
                }
            }

            $nearbySlip = null;
            $bestSlipDiff = PHP_INT_MAX;
            foreach ($slipPaymentEvents as $sEv) {
                $diff = abs(($sEv['ts'] ?? 0) - $msgTs);
                if ($diff <= 900 && $diff < $bestSlipDiff) {
                    $bestSlipDiff = $diff;
                    $nearbySlip = $sEv;
                }
            }

            $nearestImgUrl = null;
            $bestImgDiff = PHP_INT_MAX;
            foreach ($batchImages as $bImg) {
                $diff = abs(($bImg['ts'] ?? 0) - $msgTs);
                if ($diff <= 900 && $diff < $bestImgDiff) {
                    $bestImgDiff = $diff;
                    $nearestImgUrl = $bImg['url'];
                }
            }

            $parsed = $this->chatService->parseMetaGraphMessage($m, [
                'has_nearby_transfer' => $hasNearbyTransfer,
                'has_nearby_slip_payment' => $nearbySlip !== null,
                'nearby_slip_payer' => $nearbySlip['payer'] ?? null,
                'nearby_slip_amount' => $nearbySlip['amount'] ?? null,
                'nearby_slip_image' => $nearestImgUrl,
                'page_name' => $pageName,
            ]);

            $lastMsgText = $parsed['preview_text'] ?: '[ส่งรูปภาพ]';
            if ($parsed['message_type'] !== 'system') {
                $lastHumanPreview = $lastMsgText;
            }
            $lastMsgSender = $sender;
            $lastMsgAt = $createdAt;

            $safeCustomerName = mb_strimwidth($customerName, 0, 240, '', 'UTF-8');
            $safeSenderName = mb_strimwidth($senderName, 0, 240, '', 'UTF-8');
            $safeExtMsgId = strlen($extMsgId) > 250 ? ('sha1:' . sha1($extMsgId)) : $extMsgId;

            if ($existingRow) {
                try {
                    // Heal previously synced Meta messages (Asia/Bangkok timestamps, sender_name, CDN URLs & attachments)
                    $existingRow->sender = $sender;
                    $existingRow->customer_name = $safeCustomerName;
                    $existingRow->message = $parsed['message'];
                    $existingRow->image_url = $parsed['image_url'] ?: $existingRow->image_url;
                    if ($hasExtMsgCol && $safeExtMsgId !== '' && empty($existingRow->external_message_id)) {
                        $existingRow->external_message_id = $safeExtMsgId;
                    }
                    if ($hasRichCols) {
                        $existingRow->sender_name = $safeSenderName;
                        $existingRow->message_type = $parsed['message_type'];
                        // Preserve any cached AI file_summary / slip_details if still valid
                        $oldMeta = is_array($existingRow->meta_payload) ? $existingRow->meta_payload : [];
                        $newMeta = is_array($parsed['meta_payload']) ? $parsed['meta_payload'] : [];
                        if (!empty($oldMeta['slip_details']) && empty($newMeta['slip_details'])) {
                            $newMeta['slip_details'] = $oldMeta['slip_details'];
                        }
                        if (!empty($oldMeta['file_summary']) && empty($newMeta['file_summary'])) {
                            $newMeta['file_summary'] = $oldMeta['file_summary'];
                        }
                        $existingRow->meta_payload = !empty($newMeta) ? $newMeta : $parsed['meta_payload'];
                    }
                    $existingRow->created_at = $createdAt;
                    $existingRow->updated_at = $createdAt;
                    $existingRow->save();
                    $summary['updated_messages']++;
                } catch (\Throwable $me) {
                    Log::warning("Meta message update skipped ({$threadKey}): " . $me->getMessage());
                }
                continue;
            }

            $msgData = [
                'session_id' => $threadKey,
                'order_id' => $sc->linked_order_id,
                'order_no' => $sc->linked_order_no,
                'customer_name' => $safeCustomerName,
                'customer_phone' => $sc->customer_phone,
                'sender' => $sender,
                'message' => $parsed['message'],
                'image_url' => $parsed['image_url'],
                'is_read' => $sender === 'shop',
            ];
            if ($hasChannelCol) {
                $msgData['channel'] = $channel;
                $msgData['channel_thread_id'] = $threadKey;
                $msgData['sender_external_id'] = mb_strimwidth($isShopSender ? ($fromId ?: ($igId ?: $pageId)) : $customerId, 0, 115, '', 'UTF-8');
                $msgData['external_message_id'] = $safeExtMsgId ?: null;
            }
            if ($hasRichCols) {
                $msgData['sender_name'] = $safeSenderName;
                $msgData['message_type'] = $parsed['message_type'];
                $msgData['meta_payload'] = $parsed['meta_payload'];
            }

            try {
                $row = new ChatMessage($msgData);
                $row->created_at = $createdAt;
                $row->updated_at = $createdAt;
                $row->save();
                $summary['messages']++;
            } catch (\Throwable $me) {
                Log::warning("Meta message insert skipped ({$threadKey}): " . $me->getMessage());
            }
        }

        $sc->last_message = $lastHumanPreview ?: ($lastMsgText ?: ($channel === 'instagram' ? 'ข้อความจาก Instagram' : 'ข้อความจาก Facebook'));
        $sc->last_message_sender = $lastMsgSender;
        if ($lastMsgAt) {
            $sc->last_message_at = $lastMsgAt;
        } elseif (!empty($ctx['fb_updated_time'])) {
            $sc->last_message_at = Carbon::parse($ctx['fb_updated_time'])->timezone($appTz);
        }
        if (isset($ctx['fb_unread'])) {
            $sc->unread_count = max((int) ($sc->unread_count ?? 0), (int) $ctx['fb_unread']);
        }
        $sc->save();
    }

    /**
     * Fetch Meta Messenger/Instagram customer profile (name + profile_pic) via Graph API with /picture & participants fallbacks.
     */
    private function fetchMetaCustomerProfile(string $psid, string $pageToken, string $channel = 'facebook', string $convId = '', bool $skipParticipantsPic = false, string $graphHost = 'https://graph.facebook.com'): array
    {
        $cleanId = trim($psid);
        $cleanTok = trim($pageToken);
        $cleanHost = rtrim($graphHost, '/');
        if ($cleanId === '' || $cleanTok === '' || str_starts_with($cleanId, 'sim_') || $cleanId === 'meta_user') {
            return [];
        }

        $graphVersion = self::resolveMetaGraphVersion();
        $fields = $channel === 'instagram'
            ? 'name,username,profile_pic'
            : 'name,first_name,last_name,profile_pic';

        $fullName = '';
        $pic = '';
        $lastErr = '';
        $lastErrCode = 0;
        $permissionDenied = false;
        $participantsUnsupported = false;

        try {
            $res = Http::withoutVerifying()->timeout(3)->get("{$cleanHost}/{$graphVersion}/{$cleanId}", [
                'fields' => $fields,
                'access_token' => $cleanTok,
            ]);

            if (!$res->successful()) {
                $errJson = $res->json('error') ?: [];
                $lastErr = trim((string) ($errJson['message'] ?? ''));
                $lastErrCode = (int) ($errJson['error_subcode'] ?? $errJson['code'] ?? 0);
                $primaryCode = (int) ($errJson['code'] ?? 0);

                // Only retry minimal profile_pic field when Graph returned #100 (unsupported field like first_name/last_name)
                if ($primaryCode === 100) {
                    $res = Http::withoutVerifying()->timeout(3)->get("{$cleanHost}/{$graphVersion}/{$cleanId}", [
                        'fields' => 'profile_pic',
                        'access_token' => $cleanTok,
                    ]);
                }
            }

            if ($res->successful() && is_array($res->json())) {
                $data = $res->json();
                $fullName = trim((string) ($data['name'] ?? ''));
                if ($fullName === '') {
                    $fullName = trim((string) (($data['first_name'] ?? '') . ' ' . ($data['last_name'] ?? '')));
                }
                if ($fullName === '') {
                    $fullName = trim((string) ($data['username'] ?? ''));
                }
                $pic = trim((string) ($data['profile_pic'] ?? ''));
            } elseif (!$res->successful()) {
                $errJson = $res->json('error') ?: [];
                $errMsg = trim((string) ($errJson['message'] ?? ''));
                $errCode = (int) ($errJson['error_subcode'] ?? $errJson['code'] ?? 0);
                $primaryCode = (int) ($errJson['code'] ?? 0);
                if ($errMsg !== '') {
                    $lastErr = $errMsg;
                }
                if ($errCode > 0) {
                    $lastErrCode = $errCode;
                }
                if (in_array($primaryCode, [10, 200], true) || str_contains(strtolower($lastErr), 'business asset user profile')) {
                    $permissionDenied = true;
                }
            }

            // Fallback 2: Graph API /{psid}/picture?type=large&redirect=false (returns JSON data.url)
            if ($pic === '' && $channel === 'facebook' && !$permissionDenied) {
                $picRes = Http::withoutVerifying()->timeout(3)->get("https://graph.facebook.com/{$graphVersion}/{$cleanId}/picture", [
                    'type' => 'large',
                    'redirect' => 'false',
                    'access_token' => $cleanTok,
                ]);
                if ($picRes->successful()) {
                    $picData = $picRes->json('data') ?: [];
                    if (!empty($picData['url']) && empty($picData['is_silhouette'])) {
                        $pic = trim((string) $picData['url']);
                    }
                } else {
                    $pErr = $picRes->json('error') ?: [];
                    $pCode = (int) ($pErr['code'] ?? 0);
                    $pMsg = trim((string) ($pErr['message'] ?? ''));
                    if ($pMsg !== '' && $lastErr === '') {
                        $lastErr = $pMsg;
                    }
                    if ($lastErrCode === 0 && $pCode > 0) {
                        $lastErrCode = (int) ($pErr['error_subcode'] ?? $pCode);
                    }
                    if (in_array($pCode, [10, 200], true) || str_contains(strtolower($pMsg), 'business asset user profile')) {
                        $permissionDenied = true;
                    }
                }
            }

            // Fallback 3: Conversation participants{id,name,picture}
            $cleanConvId = trim($convId);
            if ($pic === '' && $channel === 'facebook' && $cleanConvId !== '' && !$skipParticipantsPic && !$permissionDenied) {
                $convRes = Http::withoutVerifying()->timeout(3)->get("https://graph.facebook.com/{$graphVersion}/{$cleanConvId}", [
                    'fields' => 'participants{id,name,picture{url,is_silhouette}}',
                    'access_token' => $cleanTok,
                ]);
                if ($convRes->successful()) {
                    $parts = $convRes->json('participants.data') ?: [];
                    if (is_array($parts)) {
                        foreach ($parts as $part) {
                            if (trim((string) ($part['id'] ?? '')) === $cleanId) {
                                $pData = $part['picture']['data'] ?? ($part['picture'] ?? []);
                                if (!empty($pData['url']) && empty($pData['is_silhouette'])) {
                                    $pic = trim((string) $pData['url']);
                                }
                                if ($fullName === '' && !empty($part['name'])) {
                                    $fullName = trim((string) $part['name']);
                                }
                                break;
                            }
                        }
                    }
                } elseif ((int) ($convRes->json('error.code') ?? 0) === 100) {
                    $participantsUnsupported = true;
                }
            }

            if ($pic === '' && $lastErr !== '') {
                Log::info("Meta avatar fetch unavailable for {$cleanId}: {$lastErr}");
            }

            return array_filter([
                'name' => $fullName !== '' ? $fullName : null,
                'avatar' => $pic !== '' ? $pic : null,
                'error' => ($pic === '' && $lastErr !== '') ? $lastErr : null,
                'error_code' => ($pic === '' && $lastErrCode > 0) ? $lastErrCode : null,
                'permission_denied' => ($pic === '' && $permissionDenied) ? true : null,
                'participants_unsupported' => $participantsUnsupported ? true : null,
            ]);
        } catch (\Throwable $e) {
            return [];
        }
    }

    private function formatMetaAvatarDiagnostic(string $rawError, int $code = 0): string
    {
        $clean = trim($rawError);
        $lower = strtolower($clean);
        if ($code === 2018218 || str_contains($lower, 'no profile available')) {
            return 'Meta API ไม่ส่งรูปโปรไฟล์ลูกค้า (#2018218: ต้องอนุมัติสิทธิ์ Business Asset User Profile Access ใน Meta App Review หรือลูกค้าใช้บัญชีเบอร์โทร/จำกัดความเป็นส่วนตัว)';
        }
        if (in_array($code, [10, 200], true) || str_contains($lower, 'business asset user profile') || str_contains($lower, 'permission')) {
            return 'Meta API ยังไม่อนุญาตดึงรูปโปรไฟล์ลูกค้า (ต้องเปิดสิทธิ์ Business Asset User Profile Access / App Review หรือให้บัญชีเป็น Admin/Tester ของ Meta App)';
        }
        return mb_strimwidth($clean, 0, 180, '...');
    }

    private function subscribeSingleMetaPageWebhook(array $page, string $fields = 'messages,messaging_postbacks,message_reactions,messaging_seen'): bool
    {
        $pageId = trim((string) ($page['id'] ?? ''));
        $pageToken = trim((string) ($page['access_token'] ?? ''));
        if ($pageId === '' || $pageToken === '') {
            return false;
        }

        try {
            $graphVersion = self::resolveMetaGraphVersion();
            $subRes = Http::withoutVerifying()->timeout(10)->post("https://graph.facebook.com/{$graphVersion}/{$pageId}/subscribed_apps", [
                'subscribed_fields' => $fields,
                'access_token' => $pageToken,
            ]);
            return $subRes->successful() && (bool) ($subRes->json('success') ?? true);
        } catch (\Throwable $e) {
            Log::warning("Meta subscribed_apps failed for page {$pageId}: " . $e->getMessage());
            return false;
        }
    }

    private function buildSignedOAuthState(string $provider, string $returnTo, Request $request, array $extra = []): string
    {
        $payload = json_encode(array_merge([
            'p' => $provider,
            'r' => $returnTo,
            'u' => (int) ($request->user()?->id ?? 0),
            'n' => Str::random(16),
            'e' => Carbon::now()->addMinutes(20)->timestamp,
        ], $extra), JSON_UNESCAPED_SLASHES);

        $encoded = rtrim(strtr(base64_encode((string) $payload), '+/', '-_'), '=');
        $sig = hash_hmac('sha256', $encoded, (string) config('app.key', 'malastreet-fallback-key'));
        return $encoded . '.' . $sig;
    }

    private function verifyOAuthState(string $provider, string $incomingState, ?string $sessionState, Request $request): ?array
    {
        if ($incomingState === '') {
            return null;
        }

        if (str_contains($incomingState, '.')) {
            [$encoded, $sig] = explode('.', $incomingState, 2);
            $expectedSig = hash_hmac('sha256', $encoded, (string) config('app.key', 'malastreet-fallback-key'));
            if ($encoded !== '' && $sig !== '' && hash_equals($expectedSig, $sig)) {
                $padLen = (4 - (strlen($encoded) % 4)) % 4;
                $decoded = json_decode((string) base64_decode(strtr($encoded, '-_', '+/') . str_repeat('=', $padLen), true), true);
                $uid = (int) ($request->user()?->id ?? -1);
                if (
                    is_array($decoded)
                    && ($decoded['p'] ?? '') === $provider
                    && (int) ($decoded['u'] ?? -2) === $uid
                    && (int) ($decoded['e'] ?? 0) >= Carbon::now()->timestamp
                ) {
                    return $decoded;
                }
            }
        }

        if (!empty($sessionState) && hash_equals($sessionState, $incomingState)) {
            return ['p' => $provider, 'r' => null];
        }

        return null;
    }

    private function resolveOAuthReturnRoute(?string $target): string
    {
        if ($target === 'pos.omnichannel.chat' || $target === 'omnichannel') {
            return 'pos.omnichannel.chat';
        }
        return 'pos.kitchen';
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

                $existingLine = Schema::hasTable('social_conversations')
                    ? SocialConversation::where('thread_key', "line:{$userId}")->first()
                    : null;
                $lineName = $existingLine?->customer_name;
                $lineAvatar = trim((string) ($existingLine?->metadata['customer_avatar'] ?? ''));
                $lineToken = trim((string) Setting::get('omnichannel_line_channel_token', ''));

                if ($lineToken !== '' && $userId !== 'line_user' && !str_starts_with($userId, 'sim_')
                    && ($lineAvatar === '' || empty($lineName) || str_starts_with((string) $lineName, 'ลูกค้า LINE ('))) {
                    try {
                        $lineProf = Http::withoutVerifying()->timeout(3)->withToken($lineToken)
                            ->get("https://api.line.me/v2/bot/profile/{$userId}");
                        if ($lineProf->successful()) {
                            $dn = trim((string) ($lineProf->json('displayName') ?? ''));
                            $pu = trim((string) ($lineProf->json('pictureUrl') ?? ''));
                            if ($dn !== '') $lineName = $dn;
                            if ($pu !== '') $lineAvatar = $pu;
                        }
                    } catch (\Throwable $ignored) {
                    }
                }

                $lineMeta = array_filter([
                    'customer_avatar' => $lineAvatar !== '' ? $lineAvatar : null,
                    'customer_avatar_fetched_at' => $lineAvatar !== '' ? Carbon::now()->timestamp : null,
                ]);

                $this->chatService->ingestInboundSocialMessage([
                    'channel' => 'line',
                    'external_user_id' => $userId,
                    'customer_name' => $lineName ?: ('ลูกค้า LINE (' . substr($userId, -5) . ')'),
                    'message' => $text,
                    'external_message_id' => (string) ($ev['message']['id'] ?? ''),
                    'reply_token' => $ev['replyToken'] ?? null,
                    'metadata' => $lineMeta,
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

        $fullPages = json_decode((string) Setting::get('omnichannel_meta_pages_tokens', '{}'), true) ?: [];
        $standaloneIg = json_decode((string) Setting::get('omnichannel_ig_standalone_accounts', '{}'), true) ?: [];

        if (is_array($entries)) {
            foreach ($entries as $entry) {
                $entryPageId = trim((string) ($entry['id'] ?? ''));
                $matchedPage = ($entryPageId !== '' && $channel !== 'instagram') ? ($fullPages[$entryPageId] ?? null) : null;
                $matchedIgSource = null;
                $matchedIgUser = '';
                $matchedGraphHost = 'https://graph.facebook.com';

                if (!$matchedPage && $entryPageId !== '') {
                    foreach ($fullPages as $candidatePage) {
                        if (($candidatePage['ig_id'] ?? '') === $entryPageId || ($channel === 'facebook' && ($candidatePage['id'] ?? '') === $entryPageId)) {
                            $matchedPage = $candidatePage;
                            if ($channel === 'instagram') {
                                $matchedIgSource = 'meta_page';
                                $matchedIgUser = ltrim((string) ($candidatePage['ig_username'] ?? ''), '@');
                            }
                            break;
                        }
                    }
                }

                if (!$matchedPage && $channel === 'instagram' && $entryPageId !== '' && isset($standaloneIg[$entryPageId])) {
                    $acc = $standaloneIg[$entryPageId];
                    $matchedIgUser = ltrim((string) ($acc['username'] ?? ''), '@');
                    $isUnified = strtolower(trim((string) ($acc['auth_mode'] ?? 'ig_direct'))) === 'meta_unified';
                    $matchedPage = [
                        'id' => '',
                        'ig_id' => $entryPageId,
                        'name' => $matchedIgUser !== '' ? "@{$matchedIgUser}" : ($acc['name'] ?? 'Instagram'),
                        'avatar' => $acc['avatar'] ?? null,
                        'access_token' => $this->chatService->resolveValidInstagramAccountToken($entryPageId) ?: ($acc['access_token'] ?? ''),
                    ];
                    $matchedIgSource = $isUnified ? 'meta_unified' : 'ig_direct';
                    $matchedGraphHost = $isUnified ? 'https://graph.facebook.com' : 'https://graph.instagram.com';
                }

                $messaging = $entry['messaging'] ?? [];
                $appTz = config('app.timezone', 'Asia/Bangkok') ?: 'Asia/Bangkok';
                foreach ($messaging as $event) {
                    if (!isset($event['message'])) {
                        continue;
                    }
                    $isEcho = !empty($event['message']['is_echo']);
                    $customerExternalId = $isEcho
                        ? trim((string) ($event['recipient']['id'] ?? ''))
                        : trim((string) ($event['sender']['id'] ?? 'meta_user'));
                    if ($customerExternalId === '' || ($isEcho && $customerExternalId === $entryPageId)) {
                        continue;
                    }

                    $rawAtts = is_array($event['message']['attachments'] ?? null) ? $event['message']['attachments'] : [];
                    $rawAtt0 = $rawAtts[0] ?? [];
                    $attType = strtolower((string) ($rawAtt0['type'] ?? ''));
                    $attPayload = is_array($rawAtt0['payload'] ?? null) ? $rawAtt0['payload'] : [];
                    $text = trim((string) ($event['message']['text'] ?? ''));

                    $normalizedAtts = [];
                    foreach ($rawAtts as $ra) {
                        if (!is_array($ra)) continue;
                        $raType = strtolower((string) ($ra['type'] ?? ''));
                        $raPay = is_array($ra['payload'] ?? null) ? $ra['payload'] : [];
                        $raUrl = trim((string) ($raPay['url'] ?? ''));
                        if ($raUrl === '') continue;
                        $urlPath = (string) (parse_url($raUrl, PHP_URL_PATH) ?: '');
                        $raName = trim((string) ($raPay['title'] ?? basename($urlPath) ?: 'ไฟล์แนบ'));
                        $ext = strtoupper(pathinfo(parse_url($raUrl, PHP_URL_PATH) ?: $raName, PATHINFO_EXTENSION));
                        $kind = in_array($raType, ['image', 'video', 'audio', 'file'], true) ? $raType : 'file';
                        if ($kind === 'file') {
                            if (in_array($ext, ['JPG', 'JPEG', 'PNG', 'GIF', 'WEBP'], true)) $kind = 'image';
                            elseif (in_array($ext, ['MP4', 'MOV', 'WEBM', 'M4V'], true)) $kind = 'video';
                            elseif (in_array($ext, ['MP3', 'M4A', 'OGG', 'WAV', 'AAC'], true)) $kind = 'audio';
                        }
                        if ($ext === '') {
                            $ext = match ($kind) {
                                'image' => 'JPG',
                                'video' => 'MP4',
                                'audio' => 'MP3',
                                default => 'FILE',
                            };
                        }
                        $normalizedAtts[] = array_filter([
                            'kind' => $kind,
                            'url' => $raUrl,
                            'file_name' => $raName,
                            'ext' => $ext,
                            'is_sticker' => !empty($raPay['sticker_id']),
                        ]);
                    }

                    $pImg = collect($normalizedAtts)->firstWhere('kind', 'image');
                    $pVid = collect($normalizedAtts)->firstWhere('kind', 'video');
                    $pAud = collect($normalizedAtts)->firstWhere('kind', 'audio');
                    $pFile = collect($normalizedAtts)->firstWhere('kind', 'file');
                    $imgUrl = $pImg['url'] ?? ($attType === 'image' ? ($attPayload['url'] ?? null) : null);
                    $msgType = !empty($normalizedAtts) && empty($text) && !$imgUrl ? 'attachment' : 'text';
                    $metaPayload = !empty($normalizedAtts) ? array_filter([
                        'card_type' => $pFile ? 'file' : ($pVid ? 'video' : ($pAud ? 'audio' : (!empty($pImg['is_sticker']) ? 'sticker' : 'image'))),
                        'attachments' => $normalizedAtts,
                        'file_url' => $pFile['url'] ?? null,
                        'file_name' => $pFile['file_name'] ?? ($pVid['file_name'] ?? ($pAud['file_name'] ?? null)),
                        'ext' => $pFile['ext'] ?? ($pVid['ext'] ?? ($pAud['ext'] ?? ($pImg['ext'] ?? null))),
                        'video_url' => $pVid['url'] ?? null,
                        'audio_url' => $pAud['url'] ?? null,
                    ]) : null;

                    if ($text !== '' && empty($imgUrl) && empty($pVid) && empty($pAud) && empty($pFile) && ($sysNotice = $this->chatService->classifyMetaSystemNotice($text))) {
                        $msgType = 'system';
                        $text = $sysNotice['message'];
                        $metaPayload = array_filter([
                            'system_event' => $sysNotice['system_event'],
                            'raw_text' => trim((string) ($event['message']['text'] ?? '')),
                            'sub_text' => $sysNotice['sub_text'],
                        ]);
                    } elseif ($text !== '' && empty($imgUrl) && empty($pVid) && empty($pAud) && empty($pFile) && ($slipEv = $this->chatService->classifyMetaPaymentSlipEvent($text))) {
                        $msgType = 'slip_card';
                        $text = $slipEv['message'];
                        $metaPayload = array_filter([
                            'card_type' => 'bank_slip_verified',
                            'title' => $slipEv['title'],
                            'payer' => $slipEv['payer'],
                            'amount' => $slipEv['amount'],
                            'method' => $slipEv['method'],
                            'raw_text' => $slipEv['raw_text'],
                        ]);
                    } elseif ($text === '' && empty($imgUrl)) {
                        $tplTitle = trim((string) ($attPayload['elements'][0]['title'] ?? $attPayload['title'] ?? ''));
                        $rawJson = $tplTitle . ' ' . json_encode($attPayload, JSON_UNESCAPED_UNICODE);
                        if (preg_match('/ตรวจสอบยืนยันสลิป|bank\s*slip|สลิปธนาคาร|โอนเงินสำเร็จ/iu', $rawJson)) {
                            $msgType = 'slip_card';
                            $text = 'ตรวจสอบยืนยันสลิปธนาคารแล้ว';
                            $metaPayload = ['card_type' => 'bank_slip_verified', 'title' => $tplTitle ?: 'ตรวจสอบยืนยันสลิปธนาคารแล้ว', 'method' => 'สลิปโอนเงินธนาคาร'];
                        } elseif (preg_match('/promptpay|transfer|payment|พร้อมเพย์|โอน/iu', $rawJson)) {
                            $msgType = 'transfer_card';
                            $text = 'ส่งคำขอให้โอนแล้ว · PromptPay';
                            $metaPayload = ['card_type' => 'promptpay_transfer', 'title' => $tplTitle ?: 'ส่งคำขอให้โอนแล้ว', 'method' => 'PromptPay'];
                        } elseif ($pFile) {
                            $msgType = 'attachment';
                            $text = '[ไฟล์แนบ: ' . ($pFile['file_name'] ?: 'ไฟล์แนบ') . ']';
                        } elseif ($pVid) {
                            $msgType = 'attachment';
                            $text = '[วิดีโอ: ' . ($pVid['file_name'] ?: 'MP4') . ']';
                        } elseif ($pAud) {
                            $msgType = 'attachment';
                            $text = '[ไฟล์เสียง: ' . ($pAud['file_name'] ?: 'MP3') . ']';
                        } else {
                            $msgType = 'attachment';
                            $text = '[ข้อความแนบสื่อจาก ' . strtoupper($channel) . ']';
                            $metaPayload = ['card_type' => 'unsupported'];
                        }
                    }

                    $fallbackName = ($channel === 'instagram' ? 'ลูกค้า IG (' : 'ลูกค้า FB (') . substr($customerExternalId, -5) . ')';
                    $existingConv = Schema::hasTable('social_conversations')
                        ? SocialConversation::where('thread_key', "{$channel}:{$customerExternalId}")->first()
                        : null;
                    $resolvedName = $existingConv?->customer_name;
                    $resolvedAvatar = trim((string) ($existingConv?->metadata['customer_avatar'] ?? ''));
                    if (empty($resolvedName) || str_starts_with($resolvedName, 'ลูกค้า FB (') || str_starts_with($resolvedName, 'ลูกค้า IG (') || $resolvedAvatar === '') {
                        $tok = trim((string) ($matchedPage['access_token'] ?? Setting::get('omnichannel_fb_page_token', '')));
                        if ($tok !== '') {
                            $prof = $this->fetchMetaCustomerProfile($customerExternalId, $tok, $channel, '', false, $matchedGraphHost);
                            if (!empty($prof['name']) && (empty($resolvedName) || str_starts_with($resolvedName, 'ลูกค้า '))) {
                                $resolvedName = $prof['name'];
                            }
                            if (!empty($prof['avatar'])) {
                                $resolvedAvatar = $prof['avatar'];
                            }
                        }
                    }

                    $meta = array_filter([
                        'ig_source' => $channel === 'instagram' ? ($matchedIgSource ?: 'meta_page') : null,
                        'ig_account_id' => $channel === 'instagram' ? ($matchedPage['ig_id'] ?? ($entryPageId !== '' ? $entryPageId : null)) : null,
                        'ig_username' => $matchedIgUser !== '' ? $matchedIgUser : null,
                        'page_id' => !empty($matchedPage['id']) ? $matchedPage['id'] : (!in_array($matchedIgSource, ['ig_direct', 'meta_unified'], true) && $entryPageId !== '' ? $entryPageId : null),
                        'page_name' => $matchedIgSource === 'meta_page' && $matchedIgUser !== ''
                            ? "@{$matchedIgUser}"
                            : ($matchedPage['name'] ?? null),
                        'page_avatar' => !empty($matchedPage['ig_avatar']) && $channel === 'instagram'
                            ? $matchedPage['ig_avatar']
                            : ($matchedPage['avatar'] ?? null),
                        'customer_avatar' => $resolvedAvatar !== '' ? $resolvedAvatar : null,
                        'customer_avatar_fetched_at' => $resolvedAvatar !== '' ? Carbon::now()->timestamp : null,
                    ], fn ($v) => $v !== null);

                    $rawEventTs = (int) ($event['timestamp'] ?? 0);
                    $eventAt = $rawEventTs > 0
                        ? ($rawEventTs > 9999999999 ? Carbon::createFromTimestampMs($rawEventTs, $appTz) : Carbon::createFromTimestamp($rawEventTs, $appTz))
                        : Carbon::now($appTz);

                    $this->chatService->ingestInboundSocialMessage([
                        'channel' => $channel,
                        'external_user_id' => $customerExternalId,
                        'customer_name' => $resolvedName ?: $fallbackName,
                        'sender' => $isEcho ? 'shop' : 'customer',
                        'sender_name' => $isEcho ? ($matchedPage['name'] ?? 'แอดมิน Page') : null,
                        'message' => $text,
                        'message_type' => $msgType,
                        'meta_payload' => $metaPayload,
                        'image_url' => $imgUrl,
                        'external_message_id' => (string) ($event['message']['mid'] ?? ''),
                        'created_at' => $eventAt,
                        'metadata' => $meta,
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
