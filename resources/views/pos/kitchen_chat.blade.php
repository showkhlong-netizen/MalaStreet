<!DOCTYPE html>
<html lang="th" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>แชทลูกค้า (แอดมินครัว) - หม่าล่าสตรีท</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('fonts/mala-street-font.css') }}">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        body { font-family: 'Prompt', sans-serif; }
        .hide-scrollbar::-webkit-scrollbar { display: none; }
        .hide-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
        .bubble-tail-right::after {
            content: '';
            position: absolute;
            bottom: 4px;
            right: -6px;
            width: 0;
            height: 0;
            border-top: 6px solid transparent;
            border-left: 8px solid #D90012;
            border-bottom: 6px solid transparent;
        }
        .bubble-tail-left::after {
            content: '';
            position: absolute;
            bottom: 4px;
            left: -6px;
            width: 0;
            height: 0;
            border-top: 6px solid transparent;
            border-right: 8px solid #ffffff;
            border-bottom: 6px solid transparent;
        }
        .in-kitchen-embed #kitchen-chat-shell {
            max-width: 100% !important;
            border-left-width: 0 !important;
            border-right-width: 0 !important;
            box-shadow: none !important;
        }
        .pill-push-btn {
            position: relative;
            overflow: hidden;
            user-select: none;
            -webkit-tap-highlight-color: transparent;
            outline: none !important;
            transition: transform 150ms cubic-bezier(0.22, 1, 0.36, 1),
                        box-shadow 150ms cubic-bezier(0.22, 1, 0.36, 1),
                        background-color 180ms ease,
                        border-color 160ms ease,
                        color 160ms ease;
            will-change: transform, box-shadow;
        }
        .pill-push-btn:focus-visible {
            box-shadow: 0 0 0 2px rgba(15, 23, 42, 0.25), 0 3px 0 rgba(15, 23, 42, 0.22);
        }
        .pill-push-active {
            box-shadow: 0 3px 0 rgba(15, 23, 42, 0.24), 0 4px 10px -2px rgba(15, 23, 42, 0.16);
        }
        .pill-push-idle {
            box-shadow: 0 2px 0 rgba(148, 163, 184, 0.32), 0 1px 3px rgba(15, 23, 42, 0.05);
        }
        @media (hover: hover) {
            .pill-push-btn:hover {
                transform: translateY(-1px);
            }
        }
        .pill-push-btn:active,
        .pill-push-btn.is-pressed {
            transform: translateY(2px) scale(0.955) !important;
            box-shadow: 0 1px 0 rgba(15, 23, 42, 0.2), inset 0 2px 4px rgba(0, 0, 0, 0.15) !important;
        }
        .pill-push-btn::after {
            content: '';
            position: absolute;
            inset: 0;
            background: radial-gradient(circle at center, rgba(255, 255, 255, 0.42) 0%, rgba(255, 255, 255, 0) 68%);
            opacity: 0;
            transform: scale(0.4);
            transition: opacity 260ms ease, transform 260ms cubic-bezier(0.22, 1, 0.36, 1);
            pointer-events: none;
        }
        .pill-push-btn:active::after,
        .pill-push-btn.is-pressed::after {
            opacity: 1;
            transform: scale(1.35);
            transition: none;
        }
    </style>
    <script>
        if (window.self !== window.top) {
            document.documentElement.classList.add('in-kitchen-embed');
        }
    </script>
</head>
<body class="h-full min-h-screen bg-[#F1F5F9] flex justify-center items-stretch selection:bg-[#E60018] selection:text-white">

    <!-- MOBILE CONTAINER (ขยายเต็มความกว้างเมื่อฝังในการ์ดแชทขวาจอครัว / 490px เมื่อเปิดเดี่ยว) -->
    <div id="kitchen-chat-shell" class="w-full max-w-[490px] h-full min-h-screen bg-white shadow-xl border-x border-slate-200/80 flex flex-col justify-between relative overflow-hidden">

        <!-- ========================================================================= -->
        @php
            $activeSocialThread = $activeSocialThread ?? null;
            $linkedOrder = $linkedOrder ?? $activeOrder ?? null;
            $threadKeyParam = $threadKeyParam ?? '';
            $hasActiveOrderRoom = !empty($linkedOrder);
            $hasActiveSocialRoom = !empty($activeSocialThread);
            $hasActiveRoom = $hasActiveOrderRoom || $hasActiveSocialRoom || !empty($orderNo);

            $activeChannel = $hasActiveSocialRoom
                ? strtolower(trim((string) ($activeSocialThread->channel ?: 'line')))
                : ($hasActiveOrderRoom ? strtolower(trim((string) ($linkedOrder->external_platform ?: 'web'))) : 'web');
            $activeChannelMeta = \App\Models\SocialConversation::getChannelMeta($activeChannel);
            $activeThreadKey = $hasActiveSocialRoom
                ? $activeSocialThread->thread_key
                : ($hasActiveOrderRoom ? ($threadKeyParam ?: $linkedOrder->order_no) : '');

            $roomPageName = trim((string) ($activePageName ?? ($activeSocialThread?->metadata['page_name'] ?? '')));
            $roomPageAvatar = trim((string) ($activePageAvatar ?? ($activeSocialThread?->metadata['page_avatar'] ?? '')));
            $roomCustomerAvatar = trim((string) ($activeCustomerAvatar ?? ($activeSocialThread?->metadata['customer_avatar'] ?? '')));
            $roomCustomerAvatarUrl = (($roomCustomerAvatar !== '' || $hasActiveSocialRoom) && $activeThreadKey !== '')
                ? route('pos.omnichannel.threads.avatar', ['thread_key' => $activeThreadKey])
                : '';

            $roomCustomerName = $hasActiveSocialRoom
                ? ($activeSocialThread->customer_name ?: ($linkedOrder?->customer_name ?: $activeChannelMeta['label']))
                : ($hasActiveOrderRoom ? ($linkedOrder->customer_name ?: ($activeChannel === 'web' ? 'ลูกค้า' : $activeChannelMeta['label'])) : 'ลูกค้า');
            $roomInitial = mb_substr(trim((string) $roomCustomerName) ?: 'ล', 0, 1);
            $roomCustomerPhone = trim((string) ($linkedOrder?->customer_phone ?? $activeSocialThread?->customer_phone ?? ''));

            $roomIsOnline = $hasActiveOrderRoom
                ? (in_array($linkedOrder->status, ['pending', 'confirmed', 'cooking', 'ready'], true) || (bool) ($linkedOrder->is_online ?? false))
                : ($hasActiveSocialRoom ? (($activeSocialThread->unread_count ?? 0) > 0 || ($activeSocialThread->last_message_at && $activeSocialThread->last_message_at->gt(now()->subHours(12)))) : false);
            $roomSubLine = $hasActiveOrderRoom
                ? ($linkedOrder->order_no . (!empty($linkedOrder->external_order_id) ? ' · #' . $linkedOrder->external_order_id : ''))
                : ($hasActiveSocialRoom ? ('ID: ' . ($activeSocialThread->external_user_id ?: $activeSocialThread->thread_key)) : '');

            $unifiedList = $unifiedThreads ?? [];
            $chCounts = $channelCounts ?? [
                'all' => count($unifiedList),
                'social' => 0,
                'web' => 0,
                'line' => 0,
                'facebook' => 0,
                'instagram' => 0,
                'tiktok' => 0,
                'grabfood' => 0,
                'shopeefood' => 0,
                'lineman' => 0,
                'delivery' => 0,
            ];
            $chUnread = $channelUnread ?? [];
            $onlineThreadsCount = collect($unifiedList)->where('is_online', true)->count();
            $offlineThreadsCount = max(0, count($unifiedList) - $onlineThreadsCount);

            $channelIconSvg = function (?string $ch, string $cls = 'w-4 h-4'): string {
                $k = strtolower(trim((string) $ch)) ?: 'web';
                return match ($k) {
                    'all' => '<svg class="'.$cls.' stroke-current shrink-0" fill="none" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/></svg>',
                    'web' => '<svg class="'.$cls.' stroke-current shrink-0" fill="none" stroke-width="1.9" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" stroke-linejoin="round" d="M3 12h18M12 3a14.5 14.5 0 014 9 14.5 14.5 0 01-4 9 14.5 14.5 0 01-4-9 14.5 14.5 0 014-9z"/></svg>',
                    'line' => '<svg class="'.$cls.' stroke-current shrink-0" fill="none" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 11.5c0 4.142-4.03 7.5-9 7.5a10.4 10.4 0 01-3.385-.556L4 20l1.19-3.168C4.434 15.656 4 14.132 4 12.5 4 8.358 8.03 5 13 5s8 3.358 8 6.5z"/><path stroke-linecap="round" stroke-linejoin="round" d="M9 11.5h.01M12 11.5h.01M15 11.5h.01"/></svg>',
                    'facebook' => '<svg class="'.$cls.' stroke-current shrink-0" fill="none" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3a9 9 0 00-9 9c0 2.55 1.06 4.85 2.76 6.49V21l2.7-1.48c1.1.3 2.29.48 3.54.48a9 9 0 100-18z"/><path stroke-linecap="round" stroke-linejoin="round" d="M8.5 13.5l2.7-3.2 2.1 2 2.7-2.8-2.7 3.2-2.1-2-2.7 2.8z"/></svg>',
                    'instagram' => '<svg class="'.$cls.' stroke-current shrink-0" fill="none" stroke-width="1.9" viewBox="0 0 24 24"><rect x="3.5" y="3.5" width="17" height="17" rx="5"/><circle cx="12" cy="12" r="3.75"/><circle cx="17.2" cy="6.8" r="0.8" fill="currentColor" stroke="none"/></svg>',
                    'tiktok' => '<svg class="'.$cls.' stroke-current shrink-0" fill="none" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14 4v11.5a3.5 3.5 0 11-3.5-3.5c.35 0 .7.05 1 .15V4h2.5c.7 2.4 2.3 3.9 4.5 4.3V11c-1.8-.1-3.4-.8-4.5-2"/></svg>',
                    'grabfood', 'shopeefood', 'lineman', 'delivery' => '<svg class="'.$cls.' stroke-current shrink-0" fill="none" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 7h12l1 12H5L6 7z"/><path stroke-linecap="round" stroke-linejoin="round" d="M9 7V6a3 3 0 016 0v1"/></svg>',
                    default => '<svg class="'.$cls.' stroke-current shrink-0" fill="none" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/></svg>',
                };
            };

            $channelBrandTile = function (?string $ch, string $boxCls = 'w-[18px] h-[18px] rounded-[5px]', string $iconCls = 'w-3 h-3') use ($channelIconSvg): string {
                $k = strtolower(trim((string) $ch)) ?: 'web';
                $bg = match ($k) {
                    'tiktok' => 'bg-[#111827] text-white',
                    'instagram' => 'bg-gradient-to-tr from-[#F58529] via-[#DD2A7B] to-[#8134AF] text-white',
                    'facebook' => 'bg-[#1877F2] text-white',
                    'line' => 'bg-[#06C755] text-white',
                    'grabfood' => 'bg-[#00B14F] text-white',
                    'shopeefood' => 'bg-[#EE4D2D] text-white',
                    'lineman' => 'bg-[#00B900] text-white',
                    default => 'bg-[#E50914] text-white',
                };
                $svg = $k === 'facebook'
                    ? '<svg class="'.$iconCls.' fill-current shrink-0" viewBox="0 0 24 24"><path d="M12 2a10 10 0 00-1.56 19.88v-6.96H7.9v-2.9h2.54V9.8c0-2.5 1.49-3.89 3.78-3.89 1.1 0 2.24.2 2.24.2v2.46H15.2c-1.24 0-1.63.77-1.63 1.56v1.89h2.78l-.44 2.9h-2.34v6.96A10 10 0 0012 2z"/></svg>'
                    : $channelIconSvg($k, $iconCls);
                return '<span class="inline-flex items-center justify-center shrink-0 '.$boxCls.' '.$bg.' shadow-2xs">'.$svg.'</span>';
            };

            $platTabs = [
                ['key' => 'all', 'label' => 'ข้อความทั้งหมด'],
                ['key' => 'web', 'label' => 'เว็บร้านค้า'],
                ['key' => 'line', 'label' => 'LINE OA'],
                ['key' => 'facebook', 'label' => 'Facebook'],
                ['key' => 'instagram', 'label' => 'Instagram'],
                ['key' => 'tiktok', 'label' => 'TikTok'],
                ['key' => 'grabfood', 'label' => 'GrabFood'],
                ['key' => 'shopeefood', 'label' => 'ShopeeFood'],
                ['key' => 'lineman', 'label' => 'LINE MAN'],
            ];
        @endphp

        <!-- VIEW 1: CHAT INBOX LIST (Meta Business Suite Inbox Style + Online/Offline Switch Footer) -->
        <!-- ========================================================================= -->
        <div id="view-chat-inbox" class="{{ $hasActiveRoom ? 'hidden' : 'flex' }} flex-col flex-1 h-full min-h-0 bg-white">

            <!-- 1.1 TOP PLATFORM TABS BAR (Synced 1:1 with Omnichannel 3-Mode Switch & Platform Tabs) -->
            <div id="inbox-channel-tabs" class="px-3 py-2.5 border-b border-slate-200 bg-white flex items-center gap-1.5 overflow-x-auto hide-scrollbar shrink-0">
                @php
                    $kActiveClsMap = [
                        'all' => 'bg-[#0A66C2] text-white shadow-xs',
                        'social' => 'bg-[#4F46E5] text-white shadow-xs',
                        'delivery' => 'bg-[#00B14F] text-white shadow-xs',
                        'web' => 'bg-[#E50914] text-white shadow-xs',
                        'line' => 'bg-[#06C755] text-white shadow-xs',
                        'facebook' => 'bg-[#1877F2] text-white shadow-xs',
                        'instagram' => 'bg-gradient-to-r from-[#D62976] via-[#C13584] to-[#962FBF] text-white shadow-xs',
                        'tiktok' => 'bg-[#111827] text-white shadow-xs',
                        'grabfood' => 'bg-[#00B14F] text-white shadow-xs',
                        'shopeefood' => 'bg-[#EE4D2D] text-white shadow-xs',
                        'lineman' => 'bg-[#00B900] text-white shadow-xs',
                    ];
                    $kSelCh = strtolower(trim((string) request()->query('channel', 'all')));
                    $kInitAllMode = in_array($kSelCh, ['all', 'social', 'delivery'], true) ? $kSelCh : 'all';
                    $kAllModeMeta = [
                        'all' => ['label' => 'ข้อความทั้งหมด', 'bg' => $kActiveClsMap['all'], 'cnt' => (int) ($chCounts['all'] ?? 0)],
                        'social' => ['label' => 'โซเชียลทั้งหมด', 'bg' => $kActiveClsMap['social'], 'cnt' => (int) ($chCounts['social'] ?? 0)],
                        'delivery' => ['label' => 'เดลิเวอรี่ทั้งหมด', 'bg' => $kActiveClsMap['delivery'], 'cnt' => (int) ($chCounts['delivery'] ?? 0)],
                    ];
                @endphp
                @foreach($platTabs as $pt)
                    @php
                        $cnt = (int) ($chCounts[$pt['key']] ?? 0);
                        $unreadSw = (int) ($chUnread[$pt['key']] ?? 0);
                        $isGroupAll = $pt['key'] === 'all';
                        $isTabActive = $isGroupAll ? in_array($kSelCh, ['all', 'social', 'delivery'], true) : ($kSelCh === $pt['key']);
                        $curKAllMeta = $kAllModeMeta[$kInitAllMode];
                        $actBgCls = $isGroupAll ? $curKAllMeta['bg'] : ($kActiveClsMap[$pt['key']] ?? $kActiveClsMap['all']);
                    @endphp
                    @if($isGroupAll)
                        <button type="button"
                                id="inbox-all-cycle-btn"
                                data-inbox-channel="all"
                                data-cycle-mode="{{ $kInitAllMode }}"
                                onclick="cycleInboxAllSwitch()"
                                title="กดสลับโหมด 1: ข้อความทั้งหมด → 2: โซเชียลทั้งหมด → 3: เดลิเวอรี่ทั้งหมด"
                                class="inbox-channel-pill pill-push-btn shrink-0 px-3.5 py-1.5 rounded-xl text-[12px] font-bold cursor-pointer inline-flex items-center gap-1.5 whitespace-nowrap {{ $isTabActive ? 'pill-push-active ' . $actBgCls : 'pill-push-idle bg-white text-slate-700 border border-slate-200/80 hover:bg-slate-50' }}">
                            {!! $channelIconSvg('all', 'w-4 h-4') !!}
                            <span id="inbox-all-cycle-label">{{ $curKAllMeta['label'] }}</span>
                            <span id="inbox-all-cycle-count" class="inbox-ch-count px-1.5 py-0.2 rounded-full text-[10.5px] font-semibold {{ $isTabActive ? 'bg-white/25 text-white' : 'bg-slate-100 text-slate-500' }}">{{ $curKAllMeta['cnt'] }}</span>
                            <span id="inbox-all-switch-pips" class="ml-0.5 inline-flex items-center gap-0.5 px-1.5 py-1 rounded-full {{ $isTabActive ? 'bg-black/20' : 'bg-slate-200/80' }}" aria-hidden="true">
                                @foreach(['all', 'social', 'delivery'] as $sMode)
                                    @php
                                        $pipOn = $kInitAllMode === $sMode;
                                        $pipCls = $isTabActive
                                            ? ($pipOn ? 'w-3 h-1.5 rounded-full bg-white shadow-2xs' : 'w-1.5 h-1.5 rounded-full bg-white/40')
                                            : ($pipOn ? 'w-3 h-1.5 rounded-full bg-slate-700' : 'w-1.5 h-1.5 rounded-full bg-slate-400/70');
                                    @endphp
                                    <span data-switch-mode="{{ $sMode }}" class="inbox-switch-pip transition-all {{ $pipCls }}"></span>
                                @endforeach
                            </span>
                        </button>
                    @else
                        @php
                            $platGroup = in_array($pt['key'], ['line', 'facebook', 'instagram', 'tiktok'], true)
                                ? 'social'
                                : (in_array($pt['key'], ['grabfood', 'shopeefood', 'lineman'], true) ? 'delivery' : 'web');
                            $showTabBtn = ($kInitAllMode === 'all') || ($platGroup === $kInitAllMode);
                        @endphp
                        <button type="button"
                                data-inbox-channel="{{ $pt['key'] }}"
                                data-plat-group="{{ $platGroup }}"
                                onclick="setInboxChannelFilter('{{ $pt['key'] }}')"
                                class="inbox-channel-pill pill-push-btn shrink-0 px-3.5 py-1.5 rounded-xl text-[12px] font-bold cursor-pointer {{ $showTabBtn ? 'inline-flex' : 'hidden' }} items-center gap-1.5 whitespace-nowrap {{ $isTabActive ? 'pill-push-active ' . $actBgCls : 'pill-push-idle bg-white text-slate-700 border border-slate-200/80 hover:bg-slate-50' }}">
                            {!! $channelIconSvg($pt['key'], 'w-4 h-4') !!}
                            <span>{{ $pt['label'] }}</span>
                            @if($unreadSw > 0)
                                <span class="inbox-ch-count inbox-ch-unread px-1.5 py-0.2 rounded-full bg-[#B91C1C] text-white text-[10px] font-extrabold leading-tight">{{ $unreadSw > 9 ? '9+' : $unreadSw }}</span>
                            @else
                                <span class="inbox-ch-count px-1.5 py-0.2 rounded-full text-[10.5px] font-semibold {{ $isTabActive ? 'bg-white/25 text-white' : 'bg-slate-100 text-slate-500' }}">{{ $cnt }}</span>
                            @endif
                        </button>
                    @endif
                @endforeach
            </div>

            <!-- 1.2 SEARCH, MANAGE & QUICK FILTER PILLS -->
            <div class="p-3 border-b border-slate-200/80 space-y-2 shrink-0 bg-white">
                <div class="flex items-center gap-2">
                    <div class="relative flex-1 min-w-0">
                        <svg class="w-3.5 h-3.5 text-slate-400 stroke-current absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke-width="2" viewBox="0 0 24 24">
                            <circle cx="11" cy="11" r="7"/>
                            <path stroke-linecap="round" d="M20 20l-3.5-3.5"/>
                        </svg>
                        <input type="text"
                               id="inbox-search-input"
                               oninput="filterInboxItems(this.value)"
                               placeholder="ค้นหาชื่อ, คิว, แพลตฟอร์ม..."
                               class="w-full pl-8 pr-3 py-1.5 rounded-lg bg-[#F0F2F5] focus:bg-white border border-transparent focus:border-[#0A66C2] text-xs text-slate-800 placeholder-slate-500 focus:outline-none transition font-prompt">
                    </div>
                    <button type="button"
                            onclick="window.location.reload()"
                            class="px-2.5 py-1.5 rounded-lg bg-white hover:bg-slate-100 border border-slate-200 text-slate-700 text-[11.5px] font-bold inline-flex items-center gap-1 cursor-pointer shrink-0"
                            title="รีเฟรชรายการแชท">
                        <svg class="w-3.5 h-3.5 stroke-current" fill="none" stroke-width="1.9" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M7 12h10m-7 6h4"/>
                        </svg>
                        <span>จัดการ</span>
                    </button>
                </div>

                <!-- Meta Quick Filter Chips -->
                <div id="inbox-quick-filters" class="flex items-center gap-1.5 overflow-x-auto hide-scrollbar py-1">
                    <button type="button" data-qfilter="all" onclick="setInboxQuickFilter('all')"
                            class="inbox-qfilter pill-push-btn pill-push-active shrink-0 px-2.5 py-1 rounded-full text-[11px] font-semibold cursor-pointer bg-[#EBF5FF] text-[#0A66C2] border border-sky-200/80">
                        ทั้งหมด
                    </button>
                    <button type="button" data-qfilter="unread" onclick="setInboxQuickFilter('unread')"
                            class="inbox-qfilter pill-push-btn pill-push-idle shrink-0 px-2.5 py-1 rounded-full text-[11px] font-semibold cursor-pointer bg-white text-slate-700 hover:bg-slate-100 border border-slate-200/80">
                        ยังไม่ได้อ่าน
                    </button>
                    <button type="button" data-qfilter="has_order" onclick="setInboxQuickFilter('has_order')"
                            class="inbox-qfilter pill-push-btn pill-push-idle shrink-0 px-2.5 py-1 rounded-full text-[11px] font-semibold cursor-pointer bg-white text-slate-700 hover:bg-slate-100 border border-slate-200/80">
                        มีออเดอร์แล้ว
                    </button>
                    <button type="button" data-qfilter="delivery" onclick="setInboxQuickFilter('delivery')"
                            class="inbox-qfilter pill-push-btn pill-push-idle shrink-0 px-2.5 py-1 rounded-full text-[11px] font-semibold cursor-pointer bg-white text-slate-700 hover:bg-slate-100 border border-slate-200/80">
                        Delivery ภายนอก
                    </button>
                </div>
            </div>

            <!-- 1.3 UNIFIED OMNICHANNEL INBOX LIST -->
            <main class="flex-1 overflow-y-auto divide-y divide-slate-100 bg-white hide-scrollbar" id="inbox-chats-container">
                @forelse($unifiedList as $t)
                    @php
                        $chKey = $t['channel'] ?? 'web';
                        $chMeta = $t['channel_meta'] ?? \App\Models\SocialConversation::getChannelMeta($chKey);
                        $isOnline = (bool) ($t['is_online'] ?? false);
                        $unread = (int) ($t['unread_count'] ?? 0);
                        $hasOrder = !empty($t['order_no']);
                        $ordIp = $t['ip_address'] ?? null;
                        $timeStr = $t['time_hm'] ?? '';
                        $preview = $t['last_message'] ?? 'ข้อความใหม่...';
                        $isSenderShop = ($t['last_message_sender'] ?? '') === 'shop';
                        $searchBlob = mb_strtolower(trim(
                            ($t['customer_name'] ?? '') . ' ' .
                            ($t['queue_number'] ?? '') . ' ' .
                            ($t['order_no'] ?? '') . ' ' .
                            ($t['external_order_id'] ?? '') . ' ' .
                            ($t['external_user_id'] ?? '') . ' ' .
                            ($ordIp ?? '') . ' ' .
                            ($chMeta['label'] ?? '') . ' ' .
                            ($chKey) . ' ' .
                            $preview
                        ), 'UTF-8');
                    @endphp
                    <button type="button"
                         class="inbox-item-row w-full text-left px-3.5 py-3 hover:bg-slate-50 transition-all flex items-start gap-3 cursor-pointer {{ $unread > 0 ? 'bg-[#EBF5FF]/55' : '' }}"
                         data-channel="{{ $chKey }}"
                         data-thread-key="{{ $t['thread_key'] }}"
                         data-order-no="{{ $t['order_no'] ?? '' }}"
                         data-online="{{ $isOnline ? '1' : '0' }}"
                         data-unread="{{ $unread > 0 ? '1' : '0' }}"
                         data-has-order="{{ $hasOrder ? '1' : '0' }}"
                         data-search="{{ $searchBlob }}"
                         onclick="openChatRoom('{{ $t['thread_key'] }}', '{{ $t['order_no'] ?? '' }}')">

                        <!-- Round Avatar + Brand Rounded-Square App Icon -->
                        <div class="relative shrink-0 mt-0.5">
                            <div class="w-10 h-10 rounded-full bg-slate-200 text-slate-700 flex items-center justify-center font-bold text-sm">
                                {{ mb_substr($t['customer_name'] ?: 'ล', 0, 1) }}
                            </div>
                            <span class="absolute -bottom-0.5 -right-0.5 ring-2 ring-white rounded-[6px]" title="มาจาก {{ $chMeta['label'] }}">
                                {!! $channelBrandTile($chKey, 'w-[18px] h-[18px] rounded-[5px]', 'w-3 h-3') !!}
                            </span>
                        </div>

                        <div class="flex-1 min-w-0">
                            <!-- Top Row: Customer Name + Time -->
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[13px] font-bold text-slate-900 truncate">{{ $t['customer_name'] ?: 'ลูกค้า' }}</span>
                                <span class="text-[11px] text-slate-400 font-medium tabular-nums shrink-0">{{ $timeStr }}</span>
                            </div>

                            <!-- Middle Row: Last Message Preview + Unread Pill -->
                            <div class="flex items-center justify-between gap-2 mt-0.5">
                                <p class="text-[12px] {{ $unread > 0 ? 'font-bold text-slate-900' : 'text-slate-600' }} truncate">
                                    @if($isSenderShop)
                                        <span class="text-slate-500 font-medium">คุณ: </span>
                                    @endif
                                    <span>{{ $preview }}</span>
                                </p>
                                @if($unread > 0)
                                    <span class="px-1.5 py-0.2 rounded-full bg-[#0A66C2] text-white text-[10px] font-bold shrink-0">{{ $unread }}</span>
                                @endif
                            </div>

                            <!-- Bottom Row: Brand/Page Profile Icon + Page/Origin Name + Queue Pill -->
                            <div class="flex items-center flex-wrap gap-1 mt-1.5">
                                @if(!empty($t['page_name']))
                                    <span class="inline-flex items-center gap-1.5 pl-0.5 pr-2.5 py-0.5 rounded-full bg-[#F0F2F5] text-slate-800 text-[10.5px] font-bold max-w-full">
                                        @if(!empty($t['page_avatar']))
                                            <img src="{{ $t['page_avatar'] }}" alt="{{ $t['page_name'] }}"
                                                 onerror="this.style.display='none'; this.nextElementSibling.style.display='inline-flex';"
                                                 class="w-4 h-4 rounded-full object-cover border border-white shrink-0">
                                            <span style="display:none">{!! $channelBrandTile($chKey, 'w-4 h-4 rounded-full', 'w-2.5 h-2.5') !!}</span>
                                        @else
                                            {!! $channelBrandTile($chKey, 'w-4 h-4 rounded-full', 'w-2.5 h-2.5') !!}
                                        @endif
                                        <span class="truncate">{{ $t['page_name'] }}</span>
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 pl-1 pr-2 py-0.5 rounded-md bg-[#F0F2F5] text-slate-800 text-[10.5px] font-bold max-w-full">
                                        {!! $channelBrandTile($chKey, 'w-4 h-4 rounded-[4px]', 'w-2.5 h-2.5') !!}
                                        <span class="truncate">มาจาก {{ $chMeta['label'] }}</span>
                                    </span>
                                @endif
                                @if(!empty($t['queue_number']))
                                    <span class="px-1.5 py-0.5 rounded bg-slate-800 text-white text-[10px] font-bold">คิว {{ $t['queue_number'] }}</span>
                                @endif
                                @if(!empty($t['external_order_id']))
                                    <span class="px-1.5 py-0.5 rounded bg-slate-100 border border-slate-200 text-slate-700 text-[10px] font-bold">#{{ $t['external_order_id'] }}</span>
                                @endif
                            </div>
                        </div>
                    </button>
                @empty
                    <div class="text-center py-16 px-4 text-slate-400">
                        <div class="w-12 h-12 rounded-full bg-slate-100 flex items-center justify-center mx-auto text-xl mb-2">💬</div>
                        <p class="text-xs font-bold text-slate-600">ยังไม่มีรายการแชทจากช่องทางใดๆ</p>
                    </div>
                @endforelse
            </main>

            <!-- 1.4 COMPACT FOOTER BAR WITH ONLINE / OFFLINE SWITCH -->
            <footer class="px-3.5 py-2 bg-slate-50/90 border-t border-slate-200 shrink-0 flex items-center justify-between gap-2 text-xs text-slate-600">
                <span class="text-[11px] font-semibold flex items-center gap-1.5 min-w-0 truncate">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse shrink-0"></span>
                    <span class="truncate">Online {{ $onlineThreadsCount }} • Offline {{ $offlineThreadsCount }}</span>
                </span>
                <div class="flex items-center gap-2 shrink-0">
                    <span id="inbox-online-switch-label" class="text-[11px] font-bold text-emerald-700">ออนไลน์</span>
                    <button type="button"
                            role="switch"
                            aria-checked="true"
                            id="inbox-online-switch"
                            onclick="toggleInboxOnlineSwitch()"
                            class="relative inline-flex h-5 w-9 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none bg-emerald-500"
                            title="สลับดูแชท Online ({{ $onlineThreadsCount }}) / Offline ({{ $offlineThreadsCount }})">
                        <span id="inbox-online-switch-knob"
                              class="pointer-events-none inline-block h-4 w-4 transform rounded-full bg-white shadow-sm ring-0 transition duration-200 ease-in-out translate-x-4"></span>
                    </button>
                </div>
            </footer>
        </div>

        <!-- ========================================================================= -->
        <!-- VIEW 2: CHAT ROOM VIEW (Matches Online Customer Chat Layout + Settings ☰)  -->
        <!-- ========================================================================= -->
        <div id="view-chat-room" class="{{ $hasActiveRoom ? 'flex' : 'hidden' }} flex-col flex-1 h-full min-h-0 bg-[#F6F7F9]">

            <!-- 2.1 CLEAN STICKY TOP HEADER (Matches Image 1) -->
            <header class="sticky top-0 z-30 bg-white/95 backdrop-blur-md border-b border-slate-200/80 px-3.5 py-2.5 shadow-xs relative shrink-0">
                <div class="flex items-center justify-between gap-2">
                    <!-- Back Circle + Customer Avatar + Live Info -->
                    <div class="flex items-center gap-2.5 min-w-0">
                        <button type="button"
                                onclick="backToInboxView()"
                                class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-700 flex items-center justify-center transition-all shrink-0 active:scale-95 cursor-pointer"
                                title="กลับหน้ารวมแชท">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                            </svg>
                        </button>

                        <!-- Customer Avatar + Brand App Corner Badge (Matches Image 2) -->
                        <div class="relative shrink-0">
                            @if($roomCustomerAvatarUrl !== '')
                                <img src="{{ $roomCustomerAvatarUrl }}"
                                     alt="{{ $roomCustomerName }}"
                                     onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"
                                     class="w-10 h-10 rounded-full object-cover bg-slate-200 border border-slate-200/80 shadow-2xs">
                                <div style="display:none"
                                     class="w-10 h-10 rounded-full bg-slate-200 text-slate-700 items-center justify-center font-bold text-sm">
                                    {{ $roomInitial }}
                                </div>
                            @else
                                <div class="w-10 h-10 rounded-full bg-slate-200 text-slate-700 flex items-center justify-center font-bold text-sm">
                                    {{ $roomInitial }}
                                </div>
                            @endif
                            <span class="absolute -bottom-0.5 -right-0.5 ring-2 ring-white rounded-[6px]" title="มาจาก {{ $activeChannelMeta['label'] }}">
                                {!! $channelBrandTile($activeChannel, 'w-[18px] h-[18px] rounded-[5px]', 'w-3 h-3') !!}
                            </span>
                        </div>

                        <!-- Name + Page Profile Pill + Live AI Status (Matches Image 2) -->
                        <div class="min-w-0 leading-tight">
                            <div class="flex items-center gap-1.5 min-w-0">
                                <h1 class="text-[13.5px] font-bold text-slate-900 truncate" id="room-header-name">
                                    {{ $roomCustomerName }}
                                </h1>
                                @if($roomPageName !== '')
                                    <span id="room-header-platform-badge"
                                          class="inline-flex items-center gap-1.5 pl-0.5 pr-2 py-0.5 rounded-full bg-[#F0F2F5] text-slate-800 text-[10.5px] font-bold shrink-0 max-w-[165px]">
                                        @if($roomPageAvatar !== '')
                                            <img src="{{ $roomPageAvatar }}" alt="{{ $roomPageName }}"
                                                 onerror="this.style.display='none'; this.nextElementSibling.style.display='inline-flex';"
                                                 class="w-4 h-4 rounded-full object-cover border border-white shrink-0">
                                            <span style="display:none">{!! $channelBrandTile($activeChannel, 'w-4 h-4 rounded-full', 'w-2.5 h-2.5') !!}</span>
                                        @else
                                            {!! $channelBrandTile($activeChannel, 'w-4 h-4 rounded-full', 'w-2.5 h-2.5') !!}
                                        @endif
                                        <span class="truncate">{{ $roomPageName }}</span>
                                    </span>
                                @else
                                    <span id="room-header-platform-badge"
                                          class="inline-flex items-center gap-1.5 pl-1 pr-2 py-0.5 rounded-full bg-[#F0F2F5] text-slate-800 text-[10.5px] font-bold shrink-0 max-w-[165px]">
                                        {!! $channelBrandTile($activeChannel, 'w-4 h-4 rounded-full', 'w-2.5 h-2.5') !!}
                                        <span class="truncate">มาจาก {{ $activeChannelMeta['label'] }}</span>
                                    </span>
                                @endif
                            </div>
                            <div class="text-[10px] {{ $roomIsOnline ? 'text-emerald-600' : 'text-slate-500' }} font-medium flex items-center gap-1 truncate">
                                <span class="w-1.5 h-1.5 rounded-full {{ $roomIsOnline ? 'bg-emerald-500 animate-pulse' : 'bg-slate-400' }} shrink-0"></span>
                                <span class="truncate">
                                    {{ $roomIsOnline ? 'กำลังออนไลน์' : 'ออฟไลน์' }} •
                                    <span id="ai-room-status-inline">{{ ($aiAutoReplyEnabled ?? true) ? 'AI ตอบกลับทันที' : 'แอดมินร้านดูแลแชท' }}</span>
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Right Circular Icons: Call/Contact, AI Suggest Draft, Settings Menu (☰) -->
                    <div class="flex items-center gap-1 shrink-0">
                        <button type="button"
                                onclick="openRoomContactModal()"
                                class="w-8 h-8 rounded-full bg-slate-100 hover:bg-emerald-50 hover:text-emerald-600 text-slate-700 flex items-center justify-center transition-all cursor-pointer active:scale-95"
                                title="ข้อมูลติดต่อ & โทรลูกค้า">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                            </svg>
                        </button>

                        <button type="button"
                                id="btn-room-ai-draft"
                                onclick="suggestKitchenAiDraft()"
                                class="w-8 h-8 rounded-full bg-slate-100 hover:bg-rose-50 hover:text-rose-600 text-slate-700 flex items-center justify-center transition-all cursor-pointer active:scale-95"
                                title="ให้ AI ช่วยร่างคำตอบลงช่องพิมพ์">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 3l1.8 4.2L18 9l-4.2 1.8L12 15l-1.8-4.2L6 9l4.2-1.8L12 3z" />
                            </svg>
                        </button>

                        <button type="button"
                                id="room-settings-menu-btn"
                                onclick="toggleRoomSettingsMenu()"
                                aria-expanded="false"
                                aria-label="ตั้งค่าและสวิตช์แชท"
                                class="relative w-8 h-8 rounded-full bg-amber-50 hover:bg-amber-100 text-slate-800 flex items-center justify-center transition-all shrink-0 active:scale-95 border border-amber-200 cursor-pointer"
                                title="ตั้งค่า เปิด-ปิด AI และรายละเอียดแชท">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                            </svg>
                            <span id="ai-room-dot" class="absolute top-0.5 right-0.5 w-2 h-2 rounded-full border border-white {{ ($aiAutoReplyEnabled ?? true) ? 'bg-emerald-500 animate-pulse' : 'bg-slate-400' }}"></span>
                        </button>
                    </div>
                </div>

                <!-- 2.1b DROPDOWN SETTINGS & SWITCHES MENU (Hidden cleanly inside ☰) -->
                <div id="room-settings-menu" class="hidden absolute right-3 top-14 z-50 w-72 rounded-2xl bg-white border border-slate-200 shadow-2xl p-3 space-y-2.5 text-xs">
                    <div class="flex items-center justify-between pb-2 border-b border-slate-100">
                        <span class="font-extrabold text-slate-900">ตั้งค่าและสวิตช์ห้องแชท</span>
                        <button type="button" onclick="toggleRoomSettingsMenu(false)" class="w-6 h-6 rounded-full hover:bg-slate-100 text-slate-400 hover:text-slate-700 flex items-center justify-center cursor-pointer text-xs">✕</button>
                    </div>

                    <!-- Switch 1: AI Auto-Reply -->
                    <div class="flex items-center justify-between gap-2 p-2 rounded-xl bg-slate-50 border border-slate-200/80">
                        <div class="min-w-0">
                            <div class="font-bold text-slate-800 text-[11.5px]">ตอบแชท AI อัตโนมัติ</div>
                            <div id="ai-toggle-subtext-inbox" class="text-[10px] {{ ($aiAutoReplyEnabled ?? true) ? 'text-emerald-700 font-semibold' : 'text-slate-500' }} truncate">
                                @if($aiAutoReplyEnabled ?? true)
                                    {{ ($hasGeminiKey ?? false) ? 'เปิดอยู่ • Gemini AI + คีย์เวิร์ดสำรอง' : 'เปิดอยู่ • ตอบอัตโนมัติตามคีย์เวิร์ด' }}
                                @else
                                    ปิดอยู่ • แอดมินตอบแชทเอง
                                @endif
                            </div>
                        </div>
                        <button type="button"
                                role="switch"
                                aria-checked="{{ ($aiAutoReplyEnabled ?? true) ? 'true' : 'false' }}"
                                id="ai-auto-reply-toggle-room"
                                onclick="toggleAiAutoReply()"
                                class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none {{ ($aiAutoReplyEnabled ?? true) ? 'bg-emerald-600' : 'bg-slate-300' }}">
                            <span id="ai-auto-reply-knob-inbox"
                                  class="pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow-sm ring-0 transition duration-200 ease-in-out {{ ($aiAutoReplyEnabled ?? true) ? 'translate-x-5' : 'translate-x-0' }}"></span>
                        </button>
                    </div>

                    <!-- Gemini API Key Setup -->
                    <div class="rounded-xl border border-slate-200/80 p-2 bg-white space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[11px] font-bold text-slate-700">ตั้งค่า Gemini AI Key</span>
                            <button type="button"
                                    id="chat-gemini-key-btn"
                                    onclick="toggleChatGeminiKeyDrawer()"
                                    class="px-2 py-0.5 rounded-lg border text-[10px] font-bold transition cursor-pointer {{ ($hasGeminiKey ?? false) ? 'bg-slate-100 text-slate-700 border-slate-200 hover:bg-slate-200' : 'bg-rose-50 text-rose-700 border-rose-200 hover:bg-rose-100' }}">
                                {{ ($hasGeminiKey ?? false) ? 'แก้ Key' : 'ใส่ Key' }}
                            </button>
                        </div>
                        <div id="chat-gemini-key-drawer" class="hidden space-y-1.5 pt-1 border-t border-slate-100">
                            <input type="password"
                                   id="chat-gemini-key-input"
                                   placeholder="วาง Gemini API Key (AIza...)"
                                   class="w-full px-2.5 py-1.5 rounded-lg border border-slate-200 text-[11px] font-mono text-slate-800 focus:outline-none focus:border-rose-500">
                            <button type="button"
                                    id="chat-gemini-save-btn"
                                    onclick="saveChatGeminiKey()"
                                    class="w-full py-1.5 rounded-lg bg-slate-900 hover:bg-black text-white text-[11px] font-bold cursor-pointer">
                                บันทึก API Key
                            </button>
                        </div>
                    </div>

                    <!-- Switch 2: Show/Hide Order Sync Bar -->
                    <div class="flex items-center justify-between gap-2 p-2 rounded-xl bg-slate-50 border border-slate-200/80">
                        <div class="min-w-0">
                            <div class="font-bold text-slate-800 text-[11.5px]">แสดงแถบออเดอร์ด้านบน</div>
                            <div class="text-[10px] text-slate-500">ซ่อนเพื่อขยายพื้นที่ดูประวัติแชท</div>
                        </div>
                        <button type="button"
                                role="switch"
                                aria-checked="true"
                                id="room-order-bar-switch"
                                onclick="toggleRoomOrderBarVisible()"
                                class="relative inline-flex h-5 w-9 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none bg-emerald-600">
                            <span id="room-order-bar-knob"
                                  class="pointer-events-none inline-block h-4 w-4 transform rounded-full bg-white shadow-sm ring-0 transition duration-200 ease-in-out translate-x-4"></span>
                        </button>
                    </div>

                    <!-- Quick Actions inside ☰ -->
                    <div class="grid grid-cols-2 gap-1.5 pt-0.5">
                        <button type="button" onclick="syncKitchenRoomNow()"
                                class="px-2.5 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 font-bold text-[11px] cursor-pointer text-center">
                            ↻ ซิงค์แชทล่าสุด
                        </button>
                        <a href="{{ route('kitchen.omnichannel_chat', array_filter(['thread_key' => $activeThreadKey])) }}"
                           target="_blank"
                           class="px-2.5 py-1.5 rounded-xl bg-slate-900 hover:bg-black text-white font-bold text-[11px] text-center">
                            เต็มจอ ↗
                        </a>
                    </div>

                    <!-- Hidden Technical Details (Source, ID, IP) -->
                    <div class="rounded-xl bg-slate-50/90 border border-slate-200/70 p-2 text-[10.5px] text-slate-600 space-y-1">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-slate-400">ช่องทางต้นทาง:</span>
                            <span class="font-bold text-slate-800 truncate">มาจาก {{ $activeChannelMeta['label'] }}</span>
                        </div>
                        @if($roomPageName !== '')
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-slate-400">เพจ / บัญชี:</span>
                                <span class="font-bold text-slate-800 truncate">{{ $roomPageName }}</span>
                            </div>
                        @endif
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-slate-400">รหัสอ้างอิง:</span>
                            <span class="font-mono text-slate-700 truncate">{{ $roomSubLine ?: $activeThreadKey }}</span>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-slate-400">IP เครื่องลูกค้า:</span>
                            <span class="font-mono text-slate-800 font-semibold" id="active-device-ip">{{ $targetIp }}</span>
                        </div>
                    </div>
                </div>

                <!-- 2.2 ORDER SYNC BAR (Matches Image 1 Row 2 + Collapsible Timeline Strip) -->
                <div id="room-order-sync-wrap">
                    <div class="mt-2 pt-2 border-t border-slate-100 flex items-center justify-between gap-2 text-xs">
                        @if($hasActiveOrderRoom)
                            <div class="flex items-center gap-2 min-w-0">
                                <span class="bg-rose-50 text-rose-700 font-extrabold px-2 py-0.5 rounded-md border border-rose-200 shrink-0" id="room-header-queue">
                                    คิว {{ $linkedOrder->queue_number }}
                                </span>
                                <div class="min-w-0 leading-tight">
                                    <div class="font-bold text-slate-800 truncate text-[11.5px]" id="room-header-order-no">
                                        {{ $linkedOrder->order_no }}
                                    </div>
                                    <div class="text-[9.5px] text-slate-500 truncate">
                                        {{ $linkedOrder->items->count() }} รายการ • รวม ฿{{ number_format($linkedOrder->total_amount, 0) }}
                                        (<span id="room-order-status-label">{{ match($linkedOrder->status) {
                                            'pending' => 'รอยืนยัน',
                                            'confirmed' => 'รับออเดอร์แล้ว',
                                            'cooking' => '🔥 กำลังย่างในครัว',
                                            'ready' => '🎉 พร้อมรับหน้าร้าน',
                                            'completed' => '✅ จัดส่งสำเร็จ',
                                            default => $linkedOrder->status
                                        } }}</span>)
                                    </div>
                                </div>
                            </div>

                            <div class="flex items-center gap-1 shrink-0">
                                <button type="button"
                                        onclick="sendOrderCardToChat('{{ $linkedOrder->order_no }}', '{{ $linkedOrder->queue_number }}', '{{ $linkedOrder->total_amount }}', '{{ $linkedOrder->items->count() }}', '{{ $linkedOrder->status }}')"
                                        class="bg-slate-900 hover:bg-black active:scale-95 text-white text-[10px] font-bold px-2 py-1 rounded-lg transition-all flex items-center gap-1 shadow-2xs cursor-pointer">
                                    <span>แชร์ออเดอร์</span>
                                </button>
                                <button type="button"
                                        onclick="openKitchenOrderDetailSheet()"
                                        class="bg-[#00C853] hover:bg-[#00B248] active:scale-95 text-white text-[10px] font-bold px-2.5 py-1 rounded-lg transition-all flex items-center gap-0.5 shadow-2xs cursor-pointer">
                                    <span>ติดตามออเดอร์</span>
                                </button>
                                <button type="button"
                                        id="room-timeline-toggle-btn"
                                        onclick="toggleRoomOrderTimeline()"
                                        class="text-slate-400 hover:text-slate-600 text-xs px-1 cursor-pointer transition-transform"
                                        title="ย่อ / ขยายแถบสถานะออเดอร์">
                                    ▼
                                </button>
                            </div>
                        @else
                            <div class="flex items-center gap-2 min-w-0">
                                <span class="bg-rose-50 text-rose-700 font-extrabold px-2 py-0.5 rounded-md border border-rose-200 shrink-0">
                                    {{ $activeChannelMeta['short'] }}
                                </span>
                                <div class="min-w-0 leading-tight">
                                    <div class="font-bold text-slate-800 truncate text-[11.5px]" id="room-header-order-no">
                                        {{ $roomPageName !== '' ? $roomPageName : ('มาจาก ' . $activeChannelMeta['label']) }}
                                    </div>
                                    <div class="text-[9.5px] text-slate-500 truncate">
                                        ยังไม่มีบิลเชื่อมต่อ • ส่งออเดอร์เข้าครัวได้ทันที
                                    </div>
                                </div>
                            </div>

                            <div class="flex items-center gap-1 shrink-0">
                                <a href="{{ route('kitchen.omnichannel_chat', ['thread_key' => $activeThreadKey]) }}"
                                   target="_blank"
                                   class="bg-slate-900 hover:bg-black active:scale-95 text-white text-[10px] font-bold px-2 py-1 rounded-lg transition-all flex items-center gap-1 shadow-2xs">
                                    <span>จัดการแชท</span>
                                </a>
                                <button type="button"
                                        onclick="openRoomQuickBillModal()"
                                        class="bg-[#00C853] hover:bg-[#00B248] active:scale-95 text-white text-[10px] font-bold px-2.5 py-1 rounded-lg transition-all flex items-center gap-0.5 shadow-2xs cursor-pointer">
                                    <span>+ เปิดบิลลงครัว</span>
                                </button>
                            </div>
                        @endif
                    </div>

                    @if($hasActiveOrderRoom)
                        <!-- Compact Live Order Timeline Strip (Matches Image 1 Progress Card) -->
                        <div id="room-order-timeline-strip"
                             onclick="openKitchenOrderDetailSheet()"
                             role="button"
                             tabindex="0"
                             class="mt-2 pt-2.5 border-t border-slate-100 cursor-pointer hover:bg-rose-50/40 -mx-3.5 px-3.5 pb-1 transition-colors">
                            @include('online.partials.order-timeline-stepper', ['variant' => 'strip', 'order' => $linkedOrder])
                        </div>
                    @endif
                </div>
            </header>

            <!-- 2.3 CHAT MESSAGES CONTAINER (Matches Image 1 Canvas & Cards) -->
            <main id="chat-messages-container" class="flex-1 overflow-y-auto p-3.5 space-y-3.5 hide-scrollbar bg-[#F6F7F9]">
                <div class="text-center my-2">
                    <span class="bg-slate-200 text-slate-600 text-[10px] font-bold px-3 py-1 rounded-full uppercase tracking-wider">
                        วันนี้ • วันที่ {{ now()->timezone('Asia/Bangkok')->format('d/m/Y') }}
                    </span>
                </div>

                <div id="messages-list" class="space-y-3">
                    @if($messages->isEmpty())
                        <div class="text-center py-10 px-4" id="empty-chat-state">
                            <div class="w-14 h-14 rounded-full bg-white text-slate-500 border border-slate-200 flex items-center justify-center mx-auto text-2xl mb-2.5 shadow-2xs">💬</div>
                            <h3 class="text-xs font-bold text-slate-700">เริ่มสนทนากับลูกค้า</h3>
                            <p class="text-[11px] text-slate-500 mt-1 max-w-xs mx-auto">
                                พิมพ์ข้อความหรือกดคำตอบด่วนด้านล่าง เพื่อแจ้งสถานะการทำอาหารให้ลูกค้ารายนี้
                            </p>
                        </div>
                    @else
                        @foreach($messages as $msg)
                            @php
                                $isShop = $msg->sender === 'shop';
                                $isSystem = ($msg->message_type ?? 'text') === 'system';
                                $timeStr = $msg->created_at ? $msg->created_at->timezone('Asia/Bangkok')->format('H:i') . ' น.' : '';
                                $metaPayload = is_array($msg->meta_payload ?? null)
                                    ? $msg->meta_payload
                                    : (is_string($msg->meta_payload ?? null) ? json_decode($msg->meta_payload, true) : []);
                                $attList = is_array($metaPayload['attachments'] ?? null) ? $metaPayload['attachments'] : [];
                                $attImageUrls = [];
                                if (!empty($msg->image_url)) {
                                    $u = (string) $msg->image_url;
                                    if (str_contains($u, 'fbsbx.com') || str_contains($u, 'fbcdn.net') || str_contains($u, 'cdninstagram.com')) {
                                        $u = route('pos.omnichannel.messages.media', ['message' => $msg->id]);
                                    }
                                    $attImageUrls[] = $u;
                                }
                                foreach ($attList as $attIdx => $attItem) {
                                    if (($attItem['kind'] ?? '') === 'image' && !empty($attItem['url'])) {
                                        $au = (string) $attItem['url'];
                                        if (str_contains($au, 'fbsbx.com') || str_contains($au, 'fbcdn.net') || str_contains($au, 'cdninstagram.com')) {
                                            $au = route('pos.omnichannel.messages.media', ['message' => $msg->id]) . '?idx=' . $attIdx;
                                        }
                                        if (!in_array($au, $attImageUrls, true)) {
                                            $attImageUrls[] = $au;
                                        }
                                    }
                                }

                                $formatKitchenMsgText = function (string $text, bool $isLight = true): string {
                                    if ($text === '') return '';
                                    $cls = $isLight ? 'underline text-[#0A66C2] break-all [overflow-wrap:anywhere]' : 'underline text-white break-all [overflow-wrap:anywhere]';
                                    $parts = preg_split('/(https?:\/\/[^\s<>"\']+)/iu', $text, -1, PREG_SPLIT_DELIM_CAPTURE);
                                    if (!is_array($parts)) return e($text);
                                    $out = '';
                                    foreach ($parts as $i => $p) {
                                        if ($p === '') continue;
                                        if ($i % 2 === 1) {
                                            $u = e($p);
                                            $out .= '<a href="' . $u . '" target="_blank" rel="noopener" class="' . $cls . '">' . $u . '</a>';
                                        } else {
                                            $out .= e($p);
                                        }
                                    }
                                    return $out;
                                };
                            @endphp
                            @if($isSystem)
                                <div class="text-center my-1">
                                    <span class="inline-block px-3 py-0.5 rounded-full bg-slate-200/75 text-[10px] font-semibold text-slate-500">
                                        {{ $msg->message }}
                                    </span>
                                </div>
                            @elseif($isShop)
                                <div class="flex items-end justify-end gap-1.5 ml-auto max-w-[85%] min-w-0 animate-in fade-in slide-in-from-bottom-2 duration-150" data-msg-id="{{ $msg->id }}">
                                    <div class="relative min-w-0 max-w-full bg-[#D90012] text-white rounded-2xl rounded-tr-xs px-3.5 py-2 shadow-2xs bubble-tail-right text-[12.5px] leading-relaxed">
                                        @if(!empty($msg->message))
                                            <div class="whitespace-pre-line break-words [overflow-wrap:anywhere]">{!! $formatKitchenMsgText((string) $msg->message, false) !!}</div>
                                        @endif
                                        @if(count($attImageUrls) > 1)
                                            <div class="mt-2 grid grid-cols-2 gap-1 rounded-xl overflow-hidden">
                                                @foreach($attImageUrls as $imgU)
                                                    <img src="{{ $imgU }}" alt="ภาพแนบ" class="w-full aspect-square object-cover cursor-pointer" onclick="viewFullImage('{{ $imgU }}')">
                                                @endforeach
                                            </div>
                                        @elseif(count($attImageUrls) === 1)
                                            <div class="mt-2 rounded-xl overflow-hidden">
                                                <img src="{{ $attImageUrls[0] }}" alt="ภาพแนบ" class="w-full max-h-48 object-cover cursor-pointer" onclick="viewFullImage('{{ $attImageUrls[0] }}')">
                                            </div>
                                        @endif
                                        <div class="text-[9.5px] text-white/75 text-right mt-1 font-mono flex items-center justify-end gap-1">
                                            <span>{{ $timeStr }}</span>
                                            <span>✓✓</span>
                                        </div>
                                    </div>
                                </div>
                            @else
                                <div class="flex items-start gap-2 max-w-[85%] min-w-0 animate-in fade-in slide-in-from-bottom-2 duration-150" data-msg-id="{{ $msg->id }}">
                                    @if($roomCustomerAvatarUrl !== '')
                                        <img src="{{ $roomCustomerAvatarUrl }}"
                                             alt="{{ $msg->customer_name ?: $roomCustomerName }}"
                                             onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"
                                             class="w-7 h-7 rounded-full object-cover shrink-0 mt-0.5 bg-slate-200 border border-slate-200">
                                        <div style="display:none"
                                             class="w-7 h-7 rounded-full bg-slate-200 text-slate-700 font-bold text-[11px] items-center justify-center shrink-0 mt-0.5">
                                            {{ $roomInitial }}
                                        </div>
                                    @else
                                        <div class="w-7 h-7 rounded-full bg-slate-200 text-slate-700 font-bold text-[11px] flex items-center justify-center shrink-0 mt-0.5">
                                            {{ $roomInitial }}
                                        </div>
                                    @endif
                                    <div class="relative min-w-0 max-w-full bg-white text-slate-800 rounded-2xl rounded-tl-xs px-3.5 py-2 shadow-2xs border border-slate-200/80 bubble-tail-left text-[12.5px] leading-relaxed">
                                        <div class="text-[10px] font-bold text-rose-600 mb-0.5 truncate">{{ $msg->customer_name ?: $roomCustomerName }}</div>
                                        @if(!empty($msg->message))
                                            <div class="whitespace-pre-line break-words [overflow-wrap:anywhere]">{!! $formatKitchenMsgText((string) $msg->message, true) !!}</div>
                                        @endif
                                        @if(count($attImageUrls) > 1)
                                            <div class="mt-2 grid grid-cols-2 gap-1 rounded-xl overflow-hidden">
                                                @foreach($attImageUrls as $imgU)
                                                    <img src="{{ $imgU }}" alt="ภาพแนบ" class="w-full aspect-square object-cover cursor-pointer" onclick="viewFullImage('{{ $imgU }}')">
                                                @endforeach
                                            </div>
                                        @elseif(count($attImageUrls) === 1)
                                            <div class="mt-2 rounded-xl overflow-hidden">
                                                <img src="{{ $attImageUrls[0] }}" alt="ภาพแนบ" class="w-full max-h-48 object-cover cursor-pointer" onclick="viewFullImage('{{ $attImageUrls[0] }}')">
                                            </div>
                                        @endif
                                        <div class="text-[9.5px] text-slate-400 text-right mt-1 font-mono">{{ $timeStr }}</div>
                                    </div>
                                </div>
                            @endif
                        @endforeach
                    @endif
                </div>
            </main>

            <!-- 2.4 KITCHEN QUICK REPLIES CHIPS (Matches Image 1 Strip) -->
            <div class="px-3.5 py-1.5 bg-slate-100/90 border-t border-slate-200/80 overflow-x-auto whitespace-nowrap hide-scrollbar flex items-center gap-1.5 shrink-0">
                <span class="text-[10px] text-slate-400 font-bold shrink-0">ตอบด่วน:</span>
                <button type="button" onclick="sendQuickReply('🔥 กำลังย่างเตาถ่านให้ร้อนๆ หอมกรุ่นครับ')"
                        class="bg-white hover:bg-slate-50 text-slate-700 text-[10.5px] font-medium px-2.5 py-1 rounded-full border border-slate-200/80 shadow-2xs shrink-0 active:scale-95 transition-all cursor-pointer">
                    🔥 กำลังย่างเตาถ่าน
                </button>
                <button type="button" onclick="sendQuickReply('🍲 น้ำซุปกำลังเดือดเข้มข้น จัดเตรียมให้เรียบร้อยครับ')"
                        class="bg-white hover:bg-slate-50 text-slate-700 text-[10.5px] font-medium px-2.5 py-1 rounded-full border border-slate-200/80 shadow-2xs shrink-0 active:scale-95 transition-all cursor-pointer">
                    🍲 กำลังต้มซุป
                </button>
                <button type="button" onclick="sendQuickReply('✅ ปรุงเสร็จเรียบร้อยแล้วครับ สามารถเข้ามารับที่หน้าร้านได้เลยครับ')"
                        class="bg-white hover:bg-slate-50 text-slate-700 text-[10.5px] font-medium px-2.5 py-1 rounded-full border border-slate-200/80 shadow-2xs shrink-0 active:scale-95 transition-all cursor-pointer">
                    ✅ ปรุงเสร็จแล้ว มารับได้เลย
                </button>
                <button type="button" onclick="sendQuickReply('🌶️ รับทราบระดับความเผ็ดชาครับ ทางร้านปรับสูตรพิเศษให้ตามที่ขอครับ')"
                        class="bg-white hover:bg-slate-50 text-slate-700 text-[10.5px] font-medium px-2.5 py-1 rounded-full border border-slate-200/80 shadow-2xs shrink-0 active:scale-95 transition-all cursor-pointer">
                    🌶️ ปรับความเผ็ดให้แล้ว
                </button>
                <button type="button" onclick="sendQuickReply('🛵 ไรเดอร์กำลังเดินทางมา รอสักครู่เดียวครับ')"
                        class="bg-white hover:bg-slate-50 text-slate-700 text-[10.5px] font-medium px-2.5 py-1 rounded-full border border-slate-200/80 shadow-2xs shrink-0 active:scale-95 transition-all cursor-pointer">
                    🛵 ไรเดอร์กำลังมา
                </button>
            </div>

            <!-- 2.5 CHAT INPUT BAR (Matches Image 1 Camera + Pill Input + Crimson Arrow) -->
            <footer class="bg-white border-t border-slate-200 px-3 py-2 shadow-lg z-30 shrink-0">
                <div id="attached-image-preview-bar" class="hidden mb-2 p-2 bg-amber-50 border border-amber-200 rounded-xl items-center justify-between gap-2">
                    <div class="flex items-center gap-2 min-w-0">
                        <img id="attached-preview-img" src="" alt="แนบรูป" class="w-10 h-10 object-cover rounded-lg border border-amber-300 shadow-xs">
                        <span class="text-[11px] text-amber-950 truncate font-bold">แนบภาพประกอบออเดอร์</span>
                    </div>
                    <button type="button" onclick="cancelImageAttachment()" class="w-6 h-6 rounded-full bg-slate-200 hover:bg-rose-100 hover:text-rose-600 text-slate-600 flex items-center justify-center text-xs font-bold cursor-pointer">
                        ✕
                    </button>
                </div>

                <form id="chat-form" onsubmit="handleChatSubmit(event)" class="flex items-center gap-2">
                    <button type="button"
                            onclick="document.getElementById('chat-image-input').click()"
                            class="w-9 h-9 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-700 flex items-center justify-center transition-all cursor-pointer active:scale-95 shrink-0"
                            title="ถ่ายภาพหรือแนบรูปภาพ">
                        <svg class="w-5 h-5 text-slate-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                    </button>
                    <input type="file" id="chat-image-input" accept="image/*" class="hidden" onchange="handleImageSelection(event)">

                    <input type="text"
                           id="chat-message-input"
                           placeholder="พิมพ์ข้อความตอบกลับลูกค้า..."
                           autocomplete="off"
                           class="flex-1 bg-slate-100 focus:bg-white text-slate-900 text-[12.5px] rounded-full pl-3.5 pr-4 py-2 border border-slate-200 focus:border-rose-500 focus:ring-2 focus:ring-rose-200 outline-none transition-all">

                    <button type="submit"
                            id="send-button"
                            class="w-9 h-9 rounded-full bg-[#D90012] hover:bg-[#B8000F] active:scale-95 text-white flex items-center justify-center shadow-md shadow-rose-900/30 transition-all cursor-pointer shrink-0">
                        <svg class="w-4 h-4 ml-0.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M12 5l7 7-7 7" />
                        </svg>
                    </button>
                </form>
            </footer>
        </div>

        <!-- ========================================================================= -->
        <!-- CONTACT / CUSTOMER INFO MODAL (Phone Circle Icon)                         -->
        <!-- ========================================================================= -->
        <div id="room-contact-modal" class="fixed inset-0 z-50 bg-black/60 backdrop-blur-xs hidden items-center justify-center p-4" onclick="if (event.target === this) closeRoomContactModal()">
            <div class="bg-white rounded-3xl p-5 max-w-xs w-full shadow-2xl relative space-y-3.5 text-center">
                <button type="button" onclick="closeRoomContactModal()" class="absolute top-3.5 right-3.5 w-7 h-7 rounded-full hover:bg-slate-100 text-slate-400 hover:text-slate-700 flex items-center justify-center text-sm cursor-pointer">✕</button>
                <div class="w-12 h-12 rounded-full bg-rose-50 text-[#D90012] flex items-center justify-center mx-auto text-xl border border-rose-200 font-bold">
                    {{ $roomInitial }}
                </div>
                <div>
                    <h3 class="text-sm font-extrabold text-slate-900">{{ $roomCustomerName }}</h3>
                    <p class="text-[11px] text-slate-500 mt-0.5">มาจาก {{ $activeChannelMeta['label'] }}@if($roomPageName !== '') · {{ $roomPageName }}@endif</p>
                </div>
                <div class="p-3 bg-slate-50 rounded-2xl border border-slate-200 text-left text-xs space-y-1.5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-slate-500">เบอร์โทรลูกค้า:</span>
                        <span class="font-bold text-slate-900">{{ $roomCustomerPhone !== '' ? $roomCustomerPhone : 'ไม่ได้ระบุ' }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-slate-500">IP เครื่อง:</span>
                        <span class="font-mono font-semibold text-slate-800">{{ $targetIp }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-slate-500">รหัสห้อง:</span>
                        <span class="font-mono text-[10.5px] text-slate-700 truncate max-w-[165px]">{{ $roomSubLine ?: $activeThreadKey }}</span>
                    </div>
                </div>
                <div class="flex gap-2">
                    <button type="button" onclick="closeRoomContactModal()" class="flex-1 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs cursor-pointer">ปิด</button>
                    @if($roomCustomerPhone !== '')
                        <a href="tel:{{ $roomCustomerPhone }}" class="flex-1 py-2 rounded-xl bg-[#00C853] hover:bg-[#00B248] text-white font-bold text-xs flex items-center justify-center shadow-sm">โทรหาลูกค้า</a>
                    @else
                        <a href="{{ route('kitchen.omnichannel_chat', ['thread_key' => $activeThreadKey]) }}" target="_blank" class="flex-1 py-2 rounded-xl bg-slate-900 hover:bg-black text-white font-bold text-xs flex items-center justify-center">เปิดเต็มจอ ↗</a>
                    @endif
                </div>
            </div>
        </div>

        <!-- ========================================================================= -->
        <!-- QUICK CREATE BILL MODAL (+ เปิดบิลลงครัว from Chat)                       -->
        <!-- ========================================================================= -->
        <div id="room-quick-bill-modal" class="fixed inset-0 z-50 bg-black/60 backdrop-blur-xs hidden items-end sm:items-center justify-center p-0 sm:p-4" onclick="if (event.target === this) closeRoomQuickBillModal()">
            <div class="bg-white rounded-t-3xl sm:rounded-3xl p-5 max-w-sm w-full shadow-2xl space-y-3">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-extrabold text-slate-900">เปิดบิลลงครัวจากแชท</h3>
                    <button type="button" onclick="closeRoomQuickBillModal()" class="w-7 h-7 rounded-full hover:bg-slate-100 text-slate-400 hover:text-slate-700 flex items-center justify-center cursor-pointer">✕</button>
                </div>
                <form onsubmit="submitRoomQuickBill(event)" class="space-y-2.5 text-xs">
                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 mb-1">ชื่อลูกค้า</label>
                        <input type="text" id="qb-customer-name" value="{{ $roomCustomerName }}" class="w-full px-3 py-1.5 rounded-xl border border-slate-200 text-slate-900 font-semibold">
                    </div>
                    <div class="grid grid-cols-3 gap-2">
                        <div class="col-span-2">
                            <label class="block text-[11px] font-bold text-slate-600 mb-1">รายการอาหาร</label>
                            <input type="text" id="qb-item-name" required placeholder="เช่น เซตหม่าล่าปิ้งย่าง" class="w-full px-3 py-1.5 rounded-xl border border-slate-200 text-slate-900">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-600 mb-1">จำนวน</label>
                            <input type="number" id="qb-item-qty" min="1" value="1" required class="w-full px-3 py-1.5 rounded-xl border border-slate-200 text-slate-900 font-bold text-center">
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-[11px] font-bold text-slate-600 mb-1">ราคา/หน่วย (฿)</label>
                            <input type="number" id="qb-item-price" min="0" value="100" required class="w-full px-3 py-1.5 rounded-xl border border-slate-200 text-slate-900 font-bold">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-600 mb-1">วิธีปรุง</label>
                            <select id="qb-item-cook" class="w-full px-2.5 py-1.5 rounded-xl border border-slate-200 text-slate-900 font-semibold">
                                <option value="grill">ปิ้งย่างเตาถ่าน</option>
                                <option value="soup">ต้มซุปหม่าล่า</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 mb-1">หมายเหตุถึงครัว</label>
                        <input type="text" id="qb-notes" placeholder="ระดับความเผ็ดชา / จัดส่ง..." class="w-full px-3 py-1.5 rounded-xl border border-slate-200 text-slate-900">
                    </div>
                    <div class="flex gap-2 pt-1">
                        <a href="{{ route('kitchen.omnichannel_chat', ['thread_key' => $activeThreadKey]) }}" target="_blank"
                           class="px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-[11px] flex items-center justify-center shrink-0">
                            เลือกเมนูเต็ม ↗
                        </a>
                        <button type="submit" id="qb-submit-btn"
                                class="flex-1 py-2 rounded-xl bg-[#00C853] hover:bg-[#00B248] text-white font-bold text-xs cursor-pointer shadow-sm">
                            ยืนยันส่งเข้าครัว
                        </button>
                    </div>
                </form>
            </div>
        </div>

        @if($hasActiveOrderRoom)
        <!-- ========================================================================= -->
        <!-- ORDER DETAIL TRACKING SHEET (Matches Image 1 Red Mascot Sheet)             -->
        <!-- ========================================================================= -->
        <div id="kitchen-order-detail-sheet" class="fixed inset-0 z-50 hidden justify-center bg-black/60 backdrop-blur-xs" onclick="if (event.target === this) closeKitchenOrderDetailSheet()">
            <div class="w-full max-w-[490px] h-full bg-white flex flex-col overflow-y-auto hide-scrollbar relative shadow-2xl">
                <div class="relative h-40 bg-gradient-to-b from-[#FFE4E6] via-[#FFF1F2] to-[#FECDD3] overflow-hidden shrink-0">
                    <div class="relative z-20 flex items-center justify-between px-4 pt-3.5">
                        <button type="button" onclick="closeKitchenOrderDetailSheet()" aria-label="ปิดรายละเอียดออเดอร์"
                                class="w-9 h-9 rounded-full bg-white hover:bg-slate-50 text-slate-700 shadow-md flex items-center justify-center transition-all cursor-pointer active:scale-95">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </button>
                        <span class="px-3.5 py-1 rounded-full bg-white text-[#D90012] font-extrabold text-[11.5px] shadow-md border border-rose-100">
                            คิว {{ $linkedOrder->queue_number }}
                        </span>
                    </div>
                    <div class="relative z-10 flex justify-center -mt-2">
                        <svg class="w-24 h-24 drop-shadow-md" viewBox="0 0 120 120" fill="none">
                            <ellipse cx="60" cy="110" rx="26" ry="5" fill="#BE123C" fill-opacity="0.18"/>
                            <rect x="47" y="84" width="9" height="22" rx="4" fill="#1F2937"/>
                            <rect x="64" y="84" width="9" height="22" rx="4" fill="#1F2937"/>
                            <path d="M40 58C40 51 48 48 60 48C72 48 80 51 80 58L82 86C82 89 79 91 75 91H45C41 91 38 89 38 86L40 58Z" fill="#D90012"/>
                            <rect x="52" y="53" width="16" height="33" rx="4" fill="#FFFFFF"/>
                            <text x="60" y="73" text-anchor="middle" font-size="11" font-weight="900" fill="#D90012" font-family="sans-serif">M</text>
                            <circle cx="60" cy="34" r="19" fill="#FFFFFF" stroke="#1E293B" stroke-width="2"/>
                            <path d="M39 32C39 17 48 10 60 10C72 10 81 17 81 32H39Z" fill="#D90012"/>
                            <circle cx="53" cy="38" r="2.2" fill="#1E293B"/>
                            <circle cx="67" cy="38" r="2.2" fill="#1E293B"/>
                            <path d="M56 44C58 46.5 62 46.5 64 44" stroke="#D90012" stroke-width="2.2" stroke-linecap="round"/>
                        </svg>
                    </div>
                </div>
                <div class="-mt-4 rounded-t-[24px] bg-white relative z-20 px-5 pt-3 pb-6 flex-1 shadow-[0_-6px_24px_rgba(0,0,0,0.06)] space-y-3">
                    <div class="w-10 h-1 rounded-full bg-slate-200 mx-auto"></div>
                    @include('online.partials.order-timeline-stepper', ['variant' => 'sheet', 'order' => $linkedOrder])
                    <hr class="border-slate-100">
                    <div class="space-y-2 text-xs">
                        <div class="flex items-center justify-between text-slate-600">
                            <span>ยอดรวมออเดอร์</span>
                            <span class="font-bold text-slate-900 text-sm">฿{{ number_format($linkedOrder->total_amount, 2) }}</span>
                        </div>
                        <div class="space-y-2 pt-1">
                            @foreach($linkedOrder->items as $item)
                                <div class="flex items-start justify-between gap-2 text-xs">
                                    <span class="font-bold text-slate-800">{{ $item->quantity_sticks }}x {{ $item->product_name }}</span>
                                    <span class="font-semibold text-slate-600 shrink-0">฿{{ number_format($item->subtotal, 2) }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                    <div class="pt-2 flex gap-2">
                        <button type="button" onclick="closeKitchenOrderDetailSheet()" class="flex-1 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs cursor-pointer">ปิด</button>
                        <button type="button" onclick="openLinkedOrderInKitchenParent({{ $linkedOrder->id }})" class="flex-1 py-2 rounded-xl bg-[#D90012] hover:bg-[#B8000F] text-white font-bold text-xs cursor-pointer shadow-sm">
                            เปิดบิลในจอครัว
                        </button>
                    </div>
                </div>
            </div>
        </div>
        @endif

        <!-- ========================================================================= -->
        <!-- IMAGE VIEWER FULLSCREEN MODAL                                             -->
        <!-- ========================================================================= -->
        <div id="image-viewer-modal" class="fixed inset-0 z-50 bg-black/90 hidden items-center justify-center p-4" onclick="closeImageViewer()">
            <img id="image-viewer-img" src="" alt="ภาพเต็ม" class="max-w-full max-h-[85vh] object-contain rounded-2xl shadow-2xl">
        </div>

    </div>

    <!-- ===================================================================== -->
    <!-- SCRIPT LOGIC (INBOX TABS, FILTER, LIVE SYNC, SENDING)                 -->
    <!-- ===================================================================== -->
    <script>
        const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        let ACTIVE_THREAD_KEY = @json($activeThreadKey ?? '');
        let ACTIVE_CHANNEL = @json($activeChannel ?? 'web');
        let ACTIVE_ORDER_NO = "{{ $linkedOrder ? $linkedOrder->order_no : '' }}";
        let CUSTOMER_NAME = @json($roomCustomerName ?? 'ลูกค้า');
        let CUSTOMER_INITIAL = @json($roomInitial ?? 'ล');
        let CUSTOMER_AVATAR_URL = @json($roomCustomerAvatarUrl ?? '');
        let CUSTOMER_PHONE = @json($roomCustomerPhone ?? '');
        let TARGET_IP = "{{ $targetIp }}";

        let currentAttachedImageUrl = null;
        let lastMessageCount = {{ $messages->count() }};
        let currentTabFilter = 'online'; // 'online', 'offline'
        let currentQuickFilter = 'all'; // 'all', 'unread', 'has_order', 'delivery'
        const _urlKitchenCh = new URLSearchParams(window.location.search).get('channel');
        let currentChannelFilter = (_urlKitchenCh || localStorage.getItem('kitchen_chat_channel_filter') || 'all').toLowerCase().trim();
        let aiAutoReplyEnabled = {{ ($aiAutoReplyEnabled ?? true) ? 'true' : 'false' }};
        let hasGeminiKey = {{ ($hasGeminiKey ?? false) ? 'true' : 'false' }};
        let isTogglingAi = false;

        function toggleChatGeminiKeyDrawer() {
            const drawer = document.getElementById('chat-gemini-key-drawer');
            if (drawer) {
                drawer.classList.toggle('hidden');
                if (!drawer.classList.contains('hidden')) {
                    document.getElementById('chat-gemini-key-input')?.focus();
                }
            }
        }

        async function saveChatGeminiKey() {
            const input = document.getElementById('chat-gemini-key-input');
            const btn = document.getElementById('chat-gemini-save-btn');
            const keyVal = (input?.value || '').trim();
            if (!keyVal) {
                alert('กรุณากรอก Gemini API Key');
                return;
            }
            if (btn) {
                btn.disabled = true;
                btn.innerText = 'กำลังบันทึก...';
            }
            try {
                const response = await fetch("{{ route('kitchen.chat.save_gemini_key') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': CSRF_TOKEN,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ gemini_api_key: keyVal })
                });
                const data = await response.json();
                if (data.success) {
                    hasGeminiKey = true;
                    if (input) input.value = '';
                    document.getElementById('chat-gemini-key-drawer')?.classList.add('hidden');
                    const keyBtn = document.getElementById('chat-gemini-key-btn');
                    if (keyBtn) {
                        keyBtn.innerText = 'แก้ Key';
                        keyBtn.className = 'px-2 py-1 rounded-lg border text-[10px] font-bold transition cursor-pointer bg-white/90 text-slate-600 border-slate-200 hover:bg-white';
                    }
                    renderAiToggleUI();
                    alert(data.message || 'บันทึก Gemini API Key เรียบร้อยแล้ว');
                } else {
                    alert(data.message || 'ไม่สามารถบันทึก Key ได้');
                }
            } catch (err) {
                console.error('Save Gemini key error:', err);
                alert('เกิดข้อผิดพลาดในการเชื่อมต่อ');
            } finally {
                if (btn) {
                    btn.disabled = false;
                    btn.innerText = 'บันทึก';
                }
            }
        }

        async function toggleAiAutoReply() {
            if (isTogglingAi) return;
            isTogglingAi = true;
            const nextState = !aiAutoReplyEnabled;

            try {
                const response = await fetch("{{ route('kitchen.chat.toggle_ai') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': CSRF_TOKEN,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ enabled: nextState })
                });
                const data = await response.json();
                if (data.success) {
                    aiAutoReplyEnabled = !!data.enabled;
                    renderAiToggleUI();
                } else {
                    alert(data.message || 'ไม่สามารถเปลี่ยนสถานะ AI ได้');
                }
            } catch (err) {
                console.error('Toggle AI error:', err);
                alert('เกิดข้อผิดพลาดในการเชื่อมต่อ กรุณาลองใหม่อีกครั้ง');
            } finally {
                isTogglingAi = false;
            }
        }

        function renderAiToggleUI() {
            const subtext = document.getElementById('ai-toggle-subtext-inbox');
            const switchBtn = document.getElementById('ai-auto-reply-toggle-room');
            const knob = document.getElementById('ai-auto-reply-knob-inbox');
            const roomDot = document.getElementById('ai-room-dot');
            const inlineText = document.getElementById('ai-room-status-inline');

            if (aiAutoReplyEnabled) {
                if (subtext) {
                    subtext.className = 'text-[10px] font-semibold truncate text-emerald-700';
                    subtext.innerText = hasGeminiKey
                        ? 'เปิดอยู่ • Gemini AI + คีย์เวิร์ดสำรอง'
                        : 'เปิดอยู่ • ตอบอัตโนมัติตามคีย์เวิร์ด';
                }
                if (switchBtn) {
                    switchBtn.setAttribute('aria-checked', 'true');
                    switchBtn.className = 'relative inline-flex h-6 w-11 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none bg-emerald-600';
                }
                if (knob) {
                    knob.className = 'pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow-sm ring-0 transition duration-200 ease-in-out translate-x-5';
                }
                if (roomDot) roomDot.className = 'absolute top-0.5 right-0.5 w-2 h-2 rounded-full border border-white bg-emerald-500 animate-pulse';
                if (inlineText) inlineText.innerText = 'AI ตอบกลับทันที';
            } else {
                if (subtext) {
                    subtext.className = 'text-[10px] font-semibold truncate text-slate-500';
                    subtext.innerText = 'ปิดอยู่ • แอดมินตอบแชทเอง';
                }
                if (switchBtn) {
                    switchBtn.setAttribute('aria-checked', 'false');
                    switchBtn.className = 'relative inline-flex h-6 w-11 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none bg-slate-300';
                }
                if (knob) {
                    knob.className = 'pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow-sm ring-0 transition duration-200 ease-in-out translate-x-0';
                }
                if (roomDot) roomDot.className = 'absolute top-0.5 right-0.5 w-2 h-2 rounded-full border border-white bg-slate-400';
                if (inlineText) inlineText.innerText = 'แอดมินร้านดูแลแชท';
            }
        }

        function toggleRoomSettingsMenu(forceOpen = null) {
            const menu = document.getElementById('room-settings-menu');
            const btn = document.getElementById('room-settings-menu-btn');
            if (!menu) return;
            const willShow = forceOpen === null ? menu.classList.contains('hidden') : !!forceOpen;
            menu.classList.toggle('hidden', !willShow);
            if (btn) btn.setAttribute('aria-expanded', willShow ? 'true' : 'false');
        }

        document.addEventListener('click', (e) => {
            const menu = document.getElementById('room-settings-menu');
            const btn = document.getElementById('room-settings-menu-btn');
            if (!menu || menu.classList.contains('hidden')) return;
            if (!menu.contains(e.target) && (!btn || !btn.contains(e.target))) {
                toggleRoomSettingsMenu(false);
            }
        });

        let showRoomOrderBar = localStorage.getItem('kitchen_chat_show_order_bar') !== '0';
        function syncRoomOrderBarUI() {
            const wrap = document.getElementById('room-order-sync-wrap');
            const sw = document.getElementById('room-order-bar-switch');
            const knob = document.getElementById('room-order-bar-knob');
            if (wrap) wrap.classList.toggle('hidden', !showRoomOrderBar);
            if (sw && knob) {
                sw.setAttribute('aria-checked', showRoomOrderBar ? 'true' : 'false');
                sw.className = 'relative inline-flex h-5 w-9 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none ' +
                    (showRoomOrderBar ? 'bg-emerald-600' : 'bg-slate-300');
                knob.className = 'pointer-events-none inline-block h-4 w-4 transform rounded-full bg-white shadow-sm ring-0 transition duration-200 ease-in-out ' +
                    (showRoomOrderBar ? 'translate-x-4' : 'translate-x-0');
            }
        }
        function toggleRoomOrderBarVisible() {
            showRoomOrderBar = !showRoomOrderBar;
            localStorage.setItem('kitchen_chat_show_order_bar', showRoomOrderBar ? '1' : '0');
            syncRoomOrderBarUI();
        }

        let isRoomTimelineCollapsed = localStorage.getItem('kitchen_chat_timeline_collapsed') === '1';
        function syncRoomOrderTimelineUI() {
            const strip = document.getElementById('room-order-timeline-strip');
            const btn = document.getElementById('room-timeline-toggle-btn');
            if (strip) strip.classList.toggle('hidden', isRoomTimelineCollapsed);
            if (btn) btn.style.transform = isRoomTimelineCollapsed ? 'rotate(-90deg)' : 'rotate(0deg)';
        }
        function toggleRoomOrderTimeline() {
            isRoomTimelineCollapsed = !isRoomTimelineCollapsed;
            localStorage.setItem('kitchen_chat_timeline_collapsed', isRoomTimelineCollapsed ? '1' : '0');
            syncRoomOrderTimelineUI();
        }

        function openRoomContactModal() {
            const m = document.getElementById('room-contact-modal');
            if (!m) return;
            m.classList.remove('hidden');
            m.classList.add('flex');
        }
        function closeRoomContactModal() {
            const m = document.getElementById('room-contact-modal');
            if (!m) return;
            m.classList.add('hidden');
            m.classList.remove('flex');
        }

        function openRoomQuickBillModal() {
            const m = document.getElementById('room-quick-bill-modal');
            if (!m) return;
            m.classList.remove('hidden');
            m.classList.add('flex');
            document.getElementById('qb-item-name')?.focus();
        }
        function closeRoomQuickBillModal() {
            const m = document.getElementById('room-quick-bill-modal');
            if (!m) return;
            m.classList.add('hidden');
            m.classList.remove('flex');
        }

        async function submitRoomQuickBill(event) {
            event.preventDefault();
            const btn = document.getElementById('qb-submit-btn');
            const customerName = (document.getElementById('qb-customer-name')?.value || '').trim();
            const productName = (document.getElementById('qb-item-name')?.value || '').trim();
            const qty = Math.max(1, Number(document.getElementById('qb-item-qty')?.value || 1));
            const price = Math.max(0, Number(document.getElementById('qb-item-price')?.value || 0));
            const cook = document.getElementById('qb-item-cook')?.value || 'grill';
            const notes = (document.getElementById('qb-notes')?.value || '').trim();
            if (!productName) return;

            if (btn) {
                btn.disabled = true;
                btn.innerText = 'กำลังส่งเข้าครัว...';
            }
            try {
                const res = await fetch("{{ route('pos.omnichannel.create_order') }}", {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
                    body: JSON.stringify({
                        thread_key: ACTIVE_THREAD_KEY || ACTIVE_ORDER_NO,
                        channel: ACTIVE_CHANNEL || 'facebook',
                        customer_name: customerName || CUSTOMER_NAME,
                        notes: notes || null,
                        items: [{
                            product_id: null,
                            product_name: productName,
                            quantity_sticks: qty,
                            unit_price: price,
                            cooking_type: cook,
                        }],
                    }),
                });
                const data = await res.json();
                if (res.ok && data.success && data.order) {
                    closeRoomQuickBillModal();
                    window.location.href = "{{ route('pos.kitchen.chat') }}?order_no=" + encodeURIComponent(data.order.order_no) + "&thread_key=" + encodeURIComponent(ACTIVE_THREAD_KEY || data.order.order_no);
                } else {
                    alert(data.message || 'ไม่สามารถสร้างบิลเข้าครัวได้');
                }
            } catch (err) {
                alert('เชื่อมต่อเซิร์ฟเวอร์ไม่ได้ กรุณาลองอีกครั้ง');
            } finally {
                if (btn) {
                    btn.disabled = false;
                    btn.innerText = 'ยืนยันส่งเข้าครัว';
                }
            }
        }

        function openKitchenOrderDetailSheet() {
            const sheet = document.getElementById('kitchen-order-detail-sheet');
            if (!sheet) return;
            sheet.classList.remove('hidden');
            sheet.classList.add('flex');
        }
        function closeKitchenOrderDetailSheet() {
            const sheet = document.getElementById('kitchen-order-detail-sheet');
            if (!sheet) return;
            sheet.classList.add('hidden');
            sheet.classList.remove('flex');
        }
        function openLinkedOrderInKitchenParent(orderId) {
            if (window.parent && typeof window.parent.openOrderModal === 'function') {
                closeKitchenOrderDetailSheet();
                window.parent.openOrderModal(orderId);
            } else {
                window.open("{{ route('pos.kitchen') }}?order_no=" + encodeURIComponent(ACTIVE_ORDER_NO), '_blank');
            }
        }

        function sendOrderCardToChat(orderNo, queueNo, totalAmount, itemCount, status) {
            const statusTh = {
                pending: 'รอยืนยัน',
                confirmed: 'ร้านรับออเดอร์แล้ว',
                cooking: 'กำลังปิ้งย่างในครัว',
                ready: 'ปรุงเสร็จแล้ว พร้อมรับ/ส่ง!',
                completed: 'จัดส่งเรียบร้อยแล้ว',
            }[status] || status;
            const summaryMsg = `📦 สรุปออเดอร์คิว ${queueNo} (${orderNo})\n• ${itemCount} รายการ · ยอดรวม ฿${Number(totalAmount || 0).toLocaleString()}\n• สถานะล่าสุด: ${statusTh}`;
            submitAdminMessage(summaryMsg, null);
        }

        async function suggestKitchenAiDraft() {
            const tKey = ACTIVE_THREAD_KEY || ACTIVE_ORDER_NO;
            const inputEl = document.getElementById('chat-message-input');
            const btn = document.getElementById('btn-room-ai-draft');
            if (!tKey || !inputEl) return;
            if (btn) btn.classList.add('animate-pulse');
            try {
                const res = await fetch("{{ route('pos.omnichannel.ai_suggest') }}", {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
                    body: JSON.stringify({ thread_key: tKey }),
                });
                const data = await res.json();
                if (data.success && (data.reply || data.suggestion)) {
                    inputEl.value = data.reply || data.suggestion;
                    inputEl.focus();
                } else {
                    alert(data.message || 'ยังไม่มีข้อความพอให้ AI ร่างคำตอบ');
                }
            } catch (err) {
                alert('เชื่อมต่อ AI ช่วยร่างคำตอบไม่สำเร็จ');
            } finally {
                if (btn) btn.classList.remove('animate-pulse');
            }
        }

        async function syncKitchenRoomNow() {
            toggleRoomSettingsMenu(false);
            try {
                await fetch("{{ route('pos.omnichannel.oauth.meta.sync') }}", {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
                    body: JSON.stringify({ light: true }),
                });
                await pollNewMessages();
            } catch (e) {}
        }

        window.addEventListener('DOMContentLoaded', () => {
            syncRoomOrderBarUI();
            syncRoomOrderTimelineUI();
            const tabsBar = document.getElementById('inbox-channel-tabs');
            if (tabsBar) {
                tabsBar.addEventListener('wheel', (e) => {
                    if (Math.abs(e.deltaY) > Math.abs(e.deltaX)) {
                        tabsBar.scrollLeft += e.deltaY;
                        e.preventDefault();
                    }
                }, { passive: false });
            }
            renderInboxChannelTabsUI();
            applyInboxFilter();
            const initTargetBtn = INBOX_ALL_CYCLE_MODES.includes(currentChannelFilter)
                ? document.getElementById('inbox-all-cycle-btn')
                : document.querySelector(`#inbox-channel-tabs .inbox-channel-pill[data-inbox-channel="${CSS.escape(currentChannelFilter)}"]`);
            scrollTabToCenter(tabsBar, initTargetBtn, true);
            scrollToBottom();
            // Start polling every 3 seconds for new chat messages
            setInterval(pollNewMessages, 3000);
        });

        const INBOX_PLAT_ACTIVE_CLS = {
            all: 'bg-[#0A66C2] text-white shadow-xs',
            social: 'bg-[#4F46E5] text-white shadow-xs',
            delivery: 'bg-[#00B14F] text-white shadow-xs',
            web: 'bg-[#E50914] text-white shadow-xs',
            line: 'bg-[#06C755] text-white shadow-xs',
            facebook: 'bg-[#1877F2] text-white shadow-xs',
            instagram: 'bg-gradient-to-r from-[#D62976] via-[#C13584] to-[#962FBF] text-white shadow-xs',
            tiktok: 'bg-[#111827] text-white shadow-xs',
            grabfood: 'bg-[#00B14F] text-white shadow-xs',
            shopeefood: 'bg-[#EE4D2D] text-white shadow-xs',
            lineman: 'bg-[#00B900] text-white shadow-xs',
        };
        const INBOX_ALL_CYCLE_MODES = ['all', 'social', 'delivery'];
        const INBOX_ALL_CYCLE_META = {
            all: { label: 'ข้อความทั้งหมด', bg: INBOX_PLAT_ACTIVE_CLS.all },
            social: { label: 'โซเชียลทั้งหมด', bg: INBOX_PLAT_ACTIVE_CLS.social },
            delivery: { label: 'เดลิเวอรี่ทั้งหมด', bg: INBOX_PLAT_ACTIVE_CLS.delivery },
        };
        const inboxAllCountsCache = {
            all: {{ (int) ($chCounts['all'] ?? 0) }},
            social: {{ (int) ($chCounts['social'] ?? 0) }},
            delivery: {{ (int) ($chCounts['delivery'] ?? 0) }},
        };
        if (!INBOX_PLAT_ACTIVE_CLS[currentChannelFilter]) {
            currentChannelFilter = 'all';
        }
        let currentInboxAllMode = INBOX_ALL_CYCLE_MODES.includes(currentChannelFilter)
            ? currentChannelFilter
            : (INBOX_ALL_CYCLE_MODES.includes(localStorage.getItem('kitchen_chat_all_cycle_mode') || '')
                ? localStorage.getItem('kitchen_chat_all_cycle_mode')
                : 'all');

        function scrollTabToCenter(containerEl, btnEl, instant = false) {
            if (!containerEl || !btnEl || btnEl.classList.contains('hidden')) return;
            requestAnimationFrame(() => {
                const cWidth = containerEl.clientWidth;
                const maxScroll = Math.max(0, containerEl.scrollWidth - cWidth);
                if (maxScroll <= 0 || !cWidth) return;
                const cRect = containerEl.getBoundingClientRect();
                const bRect = btnEl.getBoundingClientRect();
                const btnCenter = containerEl.scrollLeft + (bRect.left - cRect.left) + (bRect.width / 2);
                const targetLeft = Math.max(0, Math.min(maxScroll, btnCenter - (cWidth / 2)));
                if (instant || Math.abs(targetLeft - containerEl.scrollLeft) < 1) {
                    containerEl.scrollLeft = targetLeft;
                    return;
                }
                const startLeft = containerEl.scrollLeft;
                const delta = targetLeft - startLeft;
                const startTime = performance.now();
                const duration = 260;
                if (containerEl.__scrollAnimId) cancelAnimationFrame(containerEl.__scrollAnimId);
                const step = (now) => {
                    const t = Math.min(1, (now - startTime) / duration);
                    const ease = 1 - Math.pow(1 - t, 3);
                    containerEl.scrollLeft = startLeft + delta * ease;
                    if (t < 1) {
                        containerEl.__scrollAnimId = requestAnimationFrame(step);
                    } else {
                        containerEl.__scrollAnimId = null;
                    }
                };
                containerEl.__scrollAnimId = requestAnimationFrame(step);
            });
        }

        document.addEventListener('pointerdown', (e) => {
            const pill = e.target?.closest?.('.pill-push-btn');
            if (!pill) return;
            pill.classList.add('is-pressed');
            const rel = () => pill.classList.remove('is-pressed');
            pill.addEventListener('pointerup', rel, { once: true });
            pill.addEventListener('pointerleave', rel, { once: true });
            pill.addEventListener('pointercancel', rel, { once: true });
            setTimeout(rel, 220);
        });

        function renderInboxAllSwitchUi() {
            const btn = document.getElementById('inbox-all-cycle-btn');
            if (!btn) return;
            const isActiveGroup = INBOX_ALL_CYCLE_MODES.includes(currentChannelFilter);
            const mode = INBOX_ALL_CYCLE_MODES.includes(currentInboxAllMode) ? currentInboxAllMode : 'all';
            const meta = INBOX_ALL_CYCLE_META[mode] || INBOX_ALL_CYCLE_META.all;

            btn.dataset.cycleMode = mode;
            btn.className = isActiveGroup
                ? `inbox-channel-pill pill-push-btn pill-push-active shrink-0 px-3.5 py-1.5 rounded-xl text-[12px] font-bold cursor-pointer inline-flex items-center gap-1.5 whitespace-nowrap ${meta.bg}`
                : 'inbox-channel-pill pill-push-btn pill-push-idle shrink-0 px-3.5 py-1.5 rounded-xl text-[12px] font-bold cursor-pointer inline-flex items-center gap-1.5 whitespace-nowrap bg-white text-slate-700 border border-slate-200/80 hover:bg-slate-50';

            const lbl = document.getElementById('inbox-all-cycle-label');
            if (lbl) lbl.textContent = meta.label;

            const cntEl = document.getElementById('inbox-all-cycle-count');
            if (cntEl) {
                cntEl.textContent = String(Number(inboxAllCountsCache[mode] || 0));
                cntEl.className = isActiveGroup
                    ? 'inbox-ch-count px-1.5 py-0.2 rounded-full text-[10.5px] font-semibold bg-white/25 text-white'
                    : 'inbox-ch-count px-1.5 py-0.2 rounded-full text-[10.5px] font-semibold bg-slate-100 text-slate-500';
            }

            const track = document.getElementById('inbox-all-switch-pips');
            if (track) {
                track.className = isActiveGroup
                    ? 'ml-0.5 inline-flex items-center gap-0.5 px-1.5 py-1 rounded-full bg-black/20'
                    : 'ml-0.5 inline-flex items-center gap-0.5 px-1.5 py-1 rounded-full bg-slate-200/80';
                track.querySelectorAll('.inbox-switch-pip').forEach((pip) => {
                    const isOn = pip.dataset.switchMode === mode;
                    pip.className = isActiveGroup
                        ? (isOn ? 'inbox-switch-pip transition-all w-3 h-1.5 rounded-full bg-white shadow-2xs' : 'inbox-switch-pip transition-all w-1.5 h-1.5 rounded-full bg-white/40')
                        : (isOn ? 'inbox-switch-pip transition-all w-3 h-1.5 rounded-full bg-slate-700' : 'inbox-switch-pip transition-all w-1.5 h-1.5 rounded-full bg-slate-400/70');
                });
            }

            // Sync platform tabs visibility to match the active 3-way switch (All / Social / Delivery)
            document.querySelectorAll('#inbox-channel-tabs .inbox-channel-pill[data-inbox-channel]').forEach((tabBtn) => {
                if (tabBtn.id === 'inbox-all-cycle-btn') return;
                const grp = tabBtn.dataset.platGroup || 'web';
                const showTab = (mode === 'all') || (grp === mode);
                tabBtn.classList.toggle('hidden', !showTab);
                tabBtn.classList.toggle('inline-flex', showTab);
            });
        }

        function cycleInboxAllSwitch() {
            const wasActiveGroup = INBOX_ALL_CYCLE_MODES.includes(currentChannelFilter);
            if (!wasActiveGroup) {
                setInboxChannelFilter(currentInboxAllMode || 'all');
                return;
            }
            const curIdx = INBOX_ALL_CYCLE_MODES.indexOf(currentInboxAllMode);
            const nextMode = INBOX_ALL_CYCLE_MODES[(curIdx + 1) % INBOX_ALL_CYCLE_MODES.length];
            setInboxChannelFilter(nextMode);
        }

        function setInboxChannelFilter(channel, instantScroll = false) {
            currentChannelFilter = channel || 'all';
            if (INBOX_ALL_CYCLE_MODES.includes(currentChannelFilter)) {
                currentInboxAllMode = currentChannelFilter;
                localStorage.setItem('kitchen_chat_all_cycle_mode', currentInboxAllMode);
            }
            localStorage.setItem('kitchen_chat_channel_filter', currentChannelFilter);
            renderInboxChannelTabsUI();
            applyInboxFilter();

            const tabsBar = document.getElementById('inbox-channel-tabs');
            const targetBtn = INBOX_ALL_CYCLE_MODES.includes(currentChannelFilter)
                ? document.getElementById('inbox-all-cycle-btn')
                : document.querySelector(`#inbox-channel-tabs .inbox-channel-pill[data-inbox-channel="${CSS.escape(currentChannelFilter)}"]`);
            scrollTabToCenter(tabsBar, targetBtn, instantScroll);
        }

        function setInboxQuickFilter(qf) {
            currentQuickFilter = qf || 'all';
            let activeBtn = null;
            document.querySelectorAll('.inbox-qfilter').forEach((btn) => {
                const active = btn.getAttribute('data-qfilter') === currentQuickFilter;
                if (active) activeBtn = btn;
                btn.className = active
                    ? 'inbox-qfilter pill-push-btn pill-push-active shrink-0 px-2.5 py-1 rounded-full text-[11px] font-semibold cursor-pointer bg-[#EBF5FF] text-[#0A66C2] border border-sky-200/80'
                    : 'inbox-qfilter pill-push-btn pill-push-idle shrink-0 px-2.5 py-1 rounded-full text-[11px] font-semibold cursor-pointer bg-white text-slate-700 hover:bg-slate-100 border border-slate-200/80';
            });
            applyInboxFilter();
            scrollTabToCenter(document.getElementById('inbox-quick-filters'), activeBtn, false);
        }

        function renderInboxChannelTabsUI() {
            document.querySelectorAll('#inbox-channel-tabs .inbox-channel-pill[data-inbox-channel]').forEach((btn) => {
                if (btn.id === 'inbox-all-cycle-btn') return;
                const ch = btn.getAttribute('data-inbox-channel') || 'all';
                const active = ch === currentChannelFilter;
                const activeCls = INBOX_PLAT_ACTIVE_CLS[ch] || INBOX_PLAT_ACTIVE_CLS.all;
                btn.className = 'inbox-channel-pill pill-push-btn shrink-0 px-3.5 py-1.5 rounded-xl text-[12px] font-bold cursor-pointer items-center gap-1.5 whitespace-nowrap ' +
                    (active ? `pill-push-active ${activeCls}` : 'pill-push-idle bg-white text-slate-700 border border-slate-200/80 hover:bg-slate-50');
                const badge = btn.querySelector('.inbox-ch-count');
                if (badge && !badge.classList.contains('inbox-ch-unread')) {
                    badge.className = 'inbox-ch-count px-1.5 py-0.2 rounded-full text-[10.5px] font-semibold ' +
                        (active ? 'bg-white/25 text-white' : 'bg-slate-100 text-slate-500');
                }
            });
            renderInboxAllSwitchUi();
        }

        // 1. INBOX SWITCH: ONLINE vs OFFLINE
        function toggleInboxOnlineSwitch() {
            setInboxFilter(currentTabFilter === 'online' ? 'offline' : 'online');
        }

        function setInboxFilter(filter) {
            currentTabFilter = filter;
            const sw = document.getElementById('inbox-online-switch');
            const knob = document.getElementById('inbox-online-switch-knob');
            const lbl = document.getElementById('inbox-online-switch-label');

            if (sw && knob) {
                if (filter === 'online') {
                    sw.setAttribute('aria-checked', 'true');
                    sw.className = 'relative inline-flex h-5 w-9 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none bg-emerald-500';
                    knob.className = 'pointer-events-none inline-block h-4 w-4 transform rounded-full bg-white shadow-sm ring-0 transition duration-200 ease-in-out translate-x-4';
                    if (lbl) {
                        lbl.textContent = 'ออนไลน์';
                        lbl.className = 'text-[11px] font-bold text-emerald-700';
                    }
                } else {
                    sw.setAttribute('aria-checked', 'false');
                    sw.className = 'relative inline-flex h-5 w-9 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none bg-slate-300';
                    knob.className = 'pointer-events-none inline-block h-4 w-4 transform rounded-full bg-white shadow-sm ring-0 transition duration-200 ease-in-out translate-x-0';
                    if (lbl) {
                        lbl.textContent = 'ออฟไลน์';
                        lbl.className = 'text-[11px] font-bold text-slate-500';
                    }
                }
            }

            applyInboxFilter();
        }

        function applyInboxFilter() {
            const rows = document.querySelectorAll('.inbox-item-row');
            const searchQuery = (document.getElementById('inbox-search-input')?.value || '').trim().toLowerCase();

            rows.forEach(row => {
                const isOnline = row.getAttribute('data-online') === '1';
                const isUnread = row.getAttribute('data-unread') === '1';
                const hasOrder = row.getAttribute('data-has-order') === '1';
                const rowChannel = (row.getAttribute('data-channel') || 'web').toLowerCase();
                const searchData = row.getAttribute('data-search') || '';

                let matchesChannel = true;
                if (currentChannelFilter === 'social') {
                    matchesChannel = ['line', 'facebook', 'instagram', 'tiktok'].includes(rowChannel);
                } else if (currentChannelFilter === 'delivery') {
                    matchesChannel = ['grabfood', 'shopeefood', 'lineman'].includes(rowChannel);
                } else if (currentChannelFilter !== 'all') {
                    matchesChannel = (rowChannel === currentChannelFilter);
                }

                let matchesQuick = true;
                if (currentQuickFilter === 'unread') {
                    matchesQuick = isUnread;
                } else if (currentQuickFilter === 'has_order') {
                    matchesQuick = hasOrder;
                } else if (currentQuickFilter === 'delivery') {
                    matchesQuick = ['grabfood', 'shopeefood', 'lineman'].includes(rowChannel);
                }

                let matchesTab = true;
                if (currentChannelFilter === 'all' && currentQuickFilter === 'all' && !searchQuery) {
                    if (currentTabFilter === 'online') {
                        matchesTab = isOnline;
                    } else if (currentTabFilter === 'offline') {
                        matchesTab = !isOnline;
                    }
                }

                let matchesSearch = true;
                if (searchQuery) {
                    matchesSearch = searchData.includes(searchQuery);
                }

                if (matchesChannel && matchesQuick && matchesTab && matchesSearch) {
                    row.classList.remove('hidden');
                    row.classList.add('flex');
                } else {
                    row.classList.add('hidden');
                    row.classList.remove('flex');
                }
            });
        }

        function filterInboxItems(val) {
            applyInboxFilter();
        }

        // 2. SWITCH TO SPECIFIC CHAT ROOM
        function openChatRoom(threadKey, orderNo) {
            const key = threadKey || orderNo || '';
            if (orderNo) {
                window.location.href = "{{ route('pos.kitchen.chat') }}?order_no=" + encodeURIComponent(orderNo) + "&thread_key=" + encodeURIComponent(key);
            } else {
                window.location.href = "{{ route('pos.kitchen.chat') }}?thread_key=" + encodeURIComponent(key);
            }
        }

        // 3. BACK TO MESSENGER INBOX LIST (กดย้อนกลับหน้าต่างแรก)
        function backToInboxView() {
            const viewInbox = document.getElementById('view-chat-inbox');
            const viewRoom = document.getElementById('view-chat-room');
            if (viewInbox && viewRoom) {
                viewRoom.classList.add('hidden');
                viewRoom.classList.remove('flex');
                viewInbox.classList.remove('hidden');
                viewInbox.classList.add('flex');
                ACTIVE_ORDER_NO = '';
                ACTIVE_THREAD_KEY = '';
                // Remove order_no & thread_key from URL cleanly
                const url = new URL(window.location.href);
                url.searchParams.delete('order_no');
                url.searchParams.delete('thread_key');
                window.history.replaceState({}, '', url.toString());
                localStorage.removeItem('kitchen_active_chat_order');
            } else {
                window.location.href = "{{ route('pos.kitchen.chat') }}";
            }
        }

        function scrollToBottom() {
            const container = document.getElementById('chat-messages-container');
            if (container) {
                container.scrollTop = container.scrollHeight;
            }
        }

        // 4. Handle Form Submit
        function handleChatSubmit(event) {
            event.preventDefault();
            const input = document.getElementById('chat-message-input');
            const text = input.value.trim();

            if (!text && !currentAttachedImageUrl) return;

            submitAdminMessage(text, currentAttachedImageUrl);
            input.value = '';
            cancelImageAttachment();
        }

        function sendQuickReply(text) {
            submitAdminMessage(text, null);
        }

        async function submitAdminMessage(text, imageUrl) {
            const emptyState = document.getElementById('empty-chat-state');
            if (emptyState) emptyState.remove();

            appendAdminBubble(text, imageUrl);
            if (typeof lastMessageCount === 'number') lastMessageCount++;
            scrollToBottom();

            try {
                const response = await fetch("{{ route('pos.omnichannel.send') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': CSRF_TOKEN,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        thread_key: ACTIVE_THREAD_KEY || ACTIVE_ORDER_NO,
                        order_no: ACTIVE_ORDER_NO || null,
                        channel: ACTIVE_CHANNEL || 'web',
                        message: text,
                        image_url: imageUrl
                    })
                });

                const data = await response.json();
                if (!data.success) {
                    console.error('Send error:', data.message);
                }
            } catch (err) {
                console.error('Chat error:', err);
            }
        }

        function linkifyKitchenText(str, isLight = true) {
            const raw = String(str || '');
            const cls = isLight ? 'underline text-[#0A66C2] break-all [overflow-wrap:anywhere]' : 'underline text-white break-all [overflow-wrap:anywhere]';
            const urlRe = /https?:\/\/[^\s<>"']+/gi;
            let out = '', lastIdx = 0, m;
            while ((m = urlRe.exec(raw)) !== null) {
                if (m.index > lastIdx) out += escapeHtml(raw.slice(lastIdx, m.index));
                const u = escapeHtml(m[0]);
                out += `<a href="${u}" target="_blank" rel="noopener" class="${cls}">${u}</a>`;
                lastIdx = urlRe.lastIndex;
            }
            if (lastIdx < raw.length) out += escapeHtml(raw.slice(lastIdx));
            return out;
        }

        const KITCHEN_MEDIA_PROXY_TPL = @json(route('pos.omnichannel.messages.media', ['message' => '__MSG_ID__']));

        function resolveKitchenMsgImages(m) {
            const urls = [];
            const proxyBase = m && m.id ? KITCHEN_MEDIA_PROXY_TPL.replace('__MSG_ID__', String(m.id)) : '';
            const needsProxy = (u) => /fbsbx\.com|fbcdn\.net|cdninstagram\.com/i.test(String(u || ''));

            if (m && m.image_url) {
                urls.push(needsProxy(m.image_url) && proxyBase ? proxyBase : m.image_url);
            }
            const atts = m && m.meta_payload && Array.isArray(m.meta_payload.attachments) ? m.meta_payload.attachments : [];
            atts.forEach((a, idx) => {
                if (a && a.kind === 'image' && a.url) {
                    const u = needsProxy(a.url) && proxyBase ? `${proxyBase}?idx=${idx}` : a.url;
                    if (!urls.includes(u)) urls.push(u);
                }
            });
            return urls;
        }

        function buildKitchenImagesHtml(imageOrUrls) {
            const urls = Array.isArray(imageOrUrls) ? imageOrUrls.filter(Boolean) : (imageOrUrls ? [imageOrUrls] : []);
            if (!urls.length) return '';
            if (urls.length > 1) {
                const imgs = urls.map((u) => `<img src="${escapeHtml(u)}" alt="ภาพแนบ" class="w-full aspect-square object-cover cursor-pointer" onclick="viewFullImage('${escapeHtml(u)}')">`).join('');
                return `<div class="mt-2 grid grid-cols-2 gap-1 rounded-xl overflow-hidden">${imgs}</div>`;
            }
            const u = escapeHtml(urls[0]);
            return `<div class="mt-2 rounded-xl overflow-hidden"><img src="${u}" alt="ภาพแนบ" class="w-full max-h-48 object-cover cursor-pointer" onclick="viewFullImage('${u}')"></div>`;
        }

        function buildCustomerAvatarHtml() {
            const init = escapeHtml(CUSTOMER_INITIAL || 'ล');
            if (CUSTOMER_AVATAR_URL) {
                return `<img src="${CUSTOMER_AVATAR_URL}" alt="${escapeHtml(CUSTOMER_NAME)}" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';" class="w-7 h-7 rounded-full object-cover shrink-0 mt-0.5 bg-slate-200 border border-slate-200"><div style="display:none" class="w-7 h-7 rounded-full bg-slate-200 text-slate-700 font-bold text-[11px] items-center justify-center shrink-0 mt-0.5">${init}</div>`;
            }
            return `<div class="w-7 h-7 rounded-full bg-slate-200 text-slate-700 font-bold text-[11px] flex items-center justify-center shrink-0 mt-0.5">${init}</div>`;
        }

        function appendAdminBubble(text, imageOrUrls, timeHm = null) {
            const list = document.getElementById('messages-list');
            const now = new Date();
            const timeStr = timeHm || `${String(now.getHours()).padStart(2, '0')}:${String(now.getMinutes()).padStart(2, '0')} น.`;
            const bodyHtml = text ? `<div class="whitespace-pre-line break-words [overflow-wrap:anywhere]">${linkifyKitchenText(text, false)}</div>` : '';
            const imgHtml = buildKitchenImagesHtml(imageOrUrls);

            const html = `
                <div class="flex items-end justify-end gap-1.5 ml-auto max-w-[85%] min-w-0 animate-in fade-in slide-in-from-bottom-2 duration-150">
                    <div class="relative min-w-0 max-w-full bg-[#D90012] text-white rounded-2xl rounded-tr-xs px-3.5 py-2 shadow-2xs bubble-tail-right text-[12.5px] leading-relaxed">
                        ${bodyHtml}
                        ${imgHtml}
                        <div class="text-[9.5px] text-white/75 text-right mt-1 font-mono flex items-center justify-end gap-1">
                            <span>${escapeHtml(timeStr)}</span>
                            <span>✓✓</span>
                        </div>
                    </div>
                </div>
            `;
            list.insertAdjacentHTML('beforeend', html);
        }

        function appendCustomerBubble(text, imageOrUrls, timeHm = null, senderName = null) {
            const list = document.getElementById('messages-list');
            const now = new Date();
            const timeStr = timeHm || `${String(now.getHours()).padStart(2, '0')}:${String(now.getMinutes()).padStart(2, '0')} น.`;
            const bodyHtml = text ? `<div class="whitespace-pre-line break-words [overflow-wrap:anywhere]">${linkifyKitchenText(text, true)}</div>` : '';
            const imgHtml = buildKitchenImagesHtml(imageOrUrls);

            const html = `
                <div class="flex items-start gap-2 max-w-[85%] min-w-0 animate-in fade-in slide-in-from-bottom-2 duration-150">
                    ${buildCustomerAvatarHtml()}
                    <div class="relative min-w-0 max-w-full bg-white text-slate-800 rounded-2xl rounded-tl-xs px-3.5 py-2 shadow-2xs border border-slate-200/80 bubble-tail-left text-[12.5px] leading-relaxed">
                        <div class="text-[10px] font-bold text-rose-600 mb-0.5 truncate">${escapeHtml(senderName || CUSTOMER_NAME)}</div>
                        ${bodyHtml}
                        ${imgHtml}
                        <div class="text-[9.5px] text-slate-400 text-right mt-1 font-mono">${escapeHtml(timeStr)}</div>
                    </div>
                </div>
            `;
            list.insertAdjacentHTML('beforeend', html);
        }

        // 5. Poll New Messages + Periodic Light Meta Background Sync
        let kitchenPollTick = 0;
        let isKitchenMetaSyncBusy = false;
        async function pollNewMessages() {
            if (document.hidden) return;
            kitchenPollTick++;
            if (kitchenPollTick % 5 === 1 && !isKitchenMetaSyncBusy) {
                isKitchenMetaSyncBusy = true;
                fetch("{{ route('pos.omnichannel.oauth.meta.sync') }}", {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
                    body: JSON.stringify({ light: true }),
                }).catch(() => {}).finally(() => { isKitchenMetaSyncBusy = false; });
            }

            const tKey = ACTIVE_THREAD_KEY || ACTIVE_ORDER_NO;
            if (!tKey) return;

            try {
                const response = await fetch(`{{ route('pos.omnichannel.messages') }}?thread_key=${encodeURIComponent(tKey)}&silent=1`, { cache: 'no-store' });
                const data = await response.json();

                if (data.success && data.messages) {
                    if (data.messages.length > lastMessageCount) {
                        const emptyState = document.getElementById('empty-chat-state');
                        if (emptyState) emptyState.remove();
                        const newMsgs = data.messages.slice(lastMessageCount);
                        newMsgs.forEach(m => {
                            const imgs = resolveKitchenMsgImages(m);
                            if (m.sender === 'customer') {
                                appendCustomerBubble(m.message || '', imgs, m.time_hm || null, m.customer_name || null);
                            } else if (m.sender === 'shop' && (m.message_type || 'text') !== 'system') {
                                appendAdminBubble(m.message || '', imgs, m.time_hm || null);
                            }
                        });
                        lastMessageCount = data.messages.length;
                        scrollToBottom();
                    }
                }
            } catch (err) {}
        }

        // 6. Image Upload Handling
        async function handleImageSelection(event) {
            const file = event.target.files[0];
            if (!file) return;

            const reader = new FileReader();
            reader.onload = async function(e) {
                const base64 = e.target.result;
                document.getElementById('attached-preview-img').src = base64;
                document.getElementById('attached-image-preview-bar').classList.remove('hidden');
                document.getElementById('attached-image-preview-bar').classList.add('flex');

                try {
                    const response = await fetch("{{ route('online.chat.upload_image') }}", {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': CSRF_TOKEN,
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({ image_base64: base64 })
                    });
                    const resData = await response.json();
                    if (resData.success && resData.url) {
                        currentAttachedImageUrl = resData.url;
                    }
                } catch (err) {
                    console.error('Image upload err:', err);
                }
            };
            reader.readAsDataURL(file);
        }

        function cancelImageAttachment() {
            currentAttachedImageUrl = null;
            document.getElementById('chat-image-input').value = '';
            document.getElementById('attached-preview-img').src = '';
            document.getElementById('attached-image-preview-bar').classList.add('hidden');
            document.getElementById('attached-image-preview-bar').classList.remove('flex');
        }

        function viewFullImage(url) {
            const modal = document.getElementById('image-viewer-modal');
            const img = document.getElementById('image-viewer-img');
            img.src = url;
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeImageViewer() {
            const modal = document.getElementById('image-viewer-modal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        function escapeHtml(str) {
            if (!str) return '';
            return str.replace(/[&<>"']/g, function (m) {
                return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[m];
            });
        }
    </script>
</body>
</html>
