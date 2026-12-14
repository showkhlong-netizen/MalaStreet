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
            $threadKeyParam = $threadKeyParam ?? '';
            $hasActiveOrderRoom = !empty($orderNo) && !empty($activeOrder);
            $hasActiveSocialRoom = !empty($activeSocialThread);
            $hasActiveRoom = $hasActiveOrderRoom || $hasActiveSocialRoom;

            $activeChannel = $hasActiveSocialRoom
                ? strtolower(trim((string) ($activeSocialThread->channel ?: 'line')))
                : ($hasActiveOrderRoom ? strtolower(trim((string) ($activeOrder->external_platform ?: 'web'))) : 'web');
            $activeChannelMeta = \App\Models\SocialConversation::getChannelMeta($activeChannel);
            $activeThreadKey = $hasActiveOrderRoom
                ? ($threadKeyParam ?: $activeOrder->order_no)
                : ($hasActiveSocialRoom ? $activeSocialThread->thread_key : '');

            $roomCustomerName = $hasActiveOrderRoom
                ? ($activeOrder->customer_name ?: ($activeChannel === 'web' ? 'ลูกค้า' : $activeChannelMeta['label']))
                : ($hasActiveSocialRoom ? ($activeSocialThread->customer_name ?: $activeChannelMeta['label']) : 'ลูกค้า');
            $roomIsOnline = $hasActiveOrderRoom
                ? (bool) $activeOrder->is_online
                : ($hasActiveSocialRoom ? (($activeSocialThread->unread_count ?? 0) > 0 || ($activeSocialThread->last_message_at && $activeSocialThread->last_message_at->gt(now()->subHours(12)))) : false);
            $roomSubLine = $hasActiveOrderRoom
                ? ($activeOrder->order_no . (!empty($activeOrder->external_order_id) ? ' · #' . $activeOrder->external_order_id : ''))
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
            <div id="inbox-channel-tabs" class="px-3 py-2 border-b border-slate-200 bg-white flex items-center gap-1 overflow-x-auto hide-scrollbar shrink-0">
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
                                class="inbox-channel-pill shrink-0 px-3.5 py-1.5 rounded-xl text-[12px] font-bold transition-all cursor-pointer inline-flex items-center gap-1.5 whitespace-nowrap {{ $isTabActive ? $actBgCls : 'text-slate-700 hover:bg-slate-100' }}">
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
                                class="inbox-channel-pill shrink-0 px-3.5 py-1.5 rounded-xl text-[12px] font-bold transition-all cursor-pointer {{ $showTabBtn ? 'inline-flex' : 'hidden' }} items-center gap-1.5 whitespace-nowrap {{ $isTabActive ? $actBgCls : 'text-slate-700 hover:bg-slate-100' }}">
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
                <div class="flex items-center gap-1.5 overflow-x-auto hide-scrollbar">
                    <button type="button" data-qfilter="all" onclick="setInboxQuickFilter('all')"
                            class="inbox-qfilter shrink-0 px-2.5 py-1 rounded-full text-[11px] font-semibold cursor-pointer transition bg-[#EBF5FF] text-[#0A66C2]">
                        ทั้งหมด
                    </button>
                    <button type="button" data-qfilter="unread" onclick="setInboxQuickFilter('unread')"
                            class="inbox-qfilter shrink-0 px-2.5 py-1 rounded-full text-[11px] font-semibold cursor-pointer transition bg-[#F0F2F5] text-slate-700 hover:bg-slate-200">
                        ยังไม่ได้อ่าน
                    </button>
                    <button type="button" data-qfilter="has_order" onclick="setInboxQuickFilter('has_order')"
                            class="inbox-qfilter shrink-0 px-2.5 py-1 rounded-full text-[11px] font-semibold cursor-pointer transition bg-[#F0F2F5] text-slate-700 hover:bg-slate-200">
                        มีออเดอร์แล้ว
                    </button>
                    <button type="button" data-qfilter="delivery" onclick="setInboxQuickFilter('delivery')"
                            class="inbox-qfilter shrink-0 px-2.5 py-1 rounded-full text-[11px] font-semibold cursor-pointer transition bg-[#F0F2F5] text-slate-700 hover:bg-slate-200">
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
        <!-- VIEW 2: CHAT ROOM VIEW (หน้าต่างสนทนาของออเดอร์หรือโซเชียลที่เลือก)        -->
        <!-- ========================================================================= -->
        <div id="view-chat-room" class="{{ $hasActiveRoom ? 'flex' : 'hidden' }} flex-col flex-1 h-full min-h-0">

            <!-- 2.1 ROOM TOP HEADER -->
            <header class="sticky top-0 z-30 bg-white text-slate-900 px-3 py-2 shadow-2xs border-b border-slate-200 shrink-0">
                <div class="flex items-center justify-between gap-2">
                    <!-- Back Button to Unified Inbox List -->
                    <div class="flex items-center gap-2 min-w-0">
                        <button type="button"
                                onclick="backToInboxView()"
                                class="py-1 px-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 flex items-center gap-1 transition-all shrink-0 active:scale-95 text-xs font-bold border border-slate-200"
                                title="กลับหน้ารวมแชท (Chat List)">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                            </svg>
                            <span>แชท</span>
                        </button>

                        <!-- Customer Avatar & Online Dot -->
                        <div class="relative shrink-0">
                            <div class="w-8 h-8 rounded-full bg-gradient-to-tr from-rose-600 to-amber-500 flex items-center justify-center text-white font-bold text-xs shadow-xs">
                                👤
                            </div>
                            <span class="absolute bottom-0 right-0 w-2.5 h-2.5 rounded-full {{ $roomIsOnline ? 'bg-emerald-500' : 'bg-slate-400' }} border-2 border-white"></span>
                        </div>

                        <!-- Customer Name, Channel Origin & Status -->
                        <div class="min-w-0 leading-tight">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <h1 class="text-[13px] font-bold text-slate-900 truncate" id="room-header-name">
                                    {{ $roomCustomerName }}
                                </h1>
                                <span id="room-header-platform-badge" class="text-[9px] font-black px-1.5 py-0.2 rounded-full border shrink-0 {{ $activeChannelMeta['pill_cls'] }}">
                                    {{ $activeChannelMeta['emoji'] }} มาจาก {{ $activeChannelMeta['label'] }}
                                </span>
                                @if($hasActiveRoom)
                                    <span class="text-[9px] {{ $roomIsOnline ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-slate-100 text-slate-500 border-slate-200' }} border font-extrabold px-1.5 py-0.2 rounded-full shrink-0">
                                        {{ $roomIsOnline ? 'Online' : 'Offline' }}
                                    </span>
                                @endif
                            </div>
                            <div class="text-[10px] text-slate-500 font-mono truncate" id="room-header-order-no">
                                {{ $roomSubLine }}
                            </div>
                        </div>
                    </div>

                    <!-- Right Action: AI Toggle + Queue tag -->
                    <div class="flex items-center gap-1.5 shrink-0">
                        <button type="button"
                                onclick="toggleAiAutoReply()"
                                id="ai-auto-reply-toggle-room"
                                class="inline-flex items-center gap-1.5 px-2 py-1 rounded-full border text-[10px] font-bold transition cursor-pointer {{ ($aiAutoReplyEnabled ?? true) ? 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100' : 'bg-slate-100 text-slate-600 border-slate-200 hover:bg-slate-200' }}"
                                title="เปิด/ปิดตอบแชท AI อัตโนมัติ">
                            <span id="ai-room-dot" class="w-2 h-2 rounded-full {{ ($aiAutoReplyEnabled ?? true) ? 'bg-emerald-500 animate-pulse' : 'bg-slate-400' }}"></span>
                            <span id="ai-room-label">{{ ($aiAutoReplyEnabled ?? true) ? 'AI เปิด' : 'AI ปิด' }}</span>
                        </button>
                        @if($hasActiveOrderRoom)
                            <span class="px-2 py-0.5 rounded-md bg-rose-600 text-white font-black text-xs shrink-0 tracking-tight" id="room-header-queue">
                                คิว {{ $activeOrder->queue_number }}
                            </span>
                        @elseif($hasActiveSocialRoom)
                            <a href="{{ route('kitchen.omnichannel_chat', ['thread_key' => $activeThreadKey]) }}" target="_blank"
                               class="px-2 py-0.5 rounded-md bg-slate-900 hover:bg-rose-600 text-white font-bold text-[10px] shrink-0 transition"
                               title="เปิดในหน้าต่างรวมแชทเต็มจอ">
                                เต็มจอ ↗
                            </a>
                        @endif
                    </div>
                </div>
            </header>

            <!-- 2.2 ORDER / CHANNEL BINDING CARD -->
            @if($hasActiveOrderRoom)
            <div class="bg-slate-50 text-slate-800 px-3.5 py-2 border-b border-slate-200 shrink-0">
                <div class="flex items-center justify-between text-[10.5px]">
                    <div class="flex items-center gap-1.5 text-amber-700 font-mono font-semibold">
                        <svg class="w-3.5 h-3.5 text-amber-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <circle cx="12" cy="12" r="10" stroke-width="1.8"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2 12h20M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/>
                        </svg>
                        <span>IP เครื่องลูกค้า:</span>
                        <span class="text-slate-900 bg-white border border-slate-200 px-1.5 py-0.2 rounded font-black tracking-tight" id="active-device-ip">
                            {{ $targetIp }}
                        </span>
                    </div>

                    <div class="flex items-center gap-1 text-[10px] text-emerald-600 font-semibold">
                        <svg class="w-3 h-3 text-emerald-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                        </svg>
                        <span>จับคู่สำเร็จ</span>
                    </div>
                </div>

                <!-- Order items summary -->
                @if($activeOrder->items && $activeOrder->items->count() > 0)
                <div class="mt-1.5 text-[10.5px] text-slate-700 truncate bg-white px-2 py-1 rounded-lg border border-slate-200/90 flex items-center justify-between">
                    <span class="truncate">
                        <strong class="text-rose-600">🍢 เมนู ({{ $activeOrder->items->count() }}):</strong>
                        @foreach($activeOrder->items->take(2) as $it)
                            <span>{{ $it->product_name }} ({{ $it->quantity }}x)@if(!$loop->last), @endif</span>
                        @endforeach
                        @if($activeOrder->items->count() > 2)
                            <span class="text-slate-500">+{{ $activeOrder->items->count() - 2 }}</span>
                        @endif
                    </span>
                    <span class="text-rose-600 font-bold font-mono shrink-0 pl-1">฿{{ number_format($activeOrder->total_amount, 0) }}</span>
                </div>
                @endif
            </div>
            @elseif($hasActiveSocialRoom)
            <div class="bg-slate-50 text-slate-800 px-3.5 py-2 border-b border-slate-200 shrink-0">
                <div class="flex items-center justify-between gap-2 text-[10.5px]">
                    <div class="flex items-center gap-1.5 font-semibold text-slate-700 truncate">
                        <span>{{ $activeChannelMeta['emoji'] }}</span>
                        <span>ช่องทางต้นทาง: <strong class="text-rose-600">มาจาก {{ $activeChannelMeta['label'] }}</strong></span>
                    </div>
                    <a href="{{ route('kitchen.omnichannel_chat', ['thread_key' => $activeThreadKey]) }}" target="_blank"
                       class="px-2 py-0.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-[10px] font-bold shrink-0 transition">
                        + เปิดบิลลงครัว
                    </a>
                </div>
            </div>
            @endif

            <!-- 2.3 CHAT MESSAGES CONTAINER -->
            <main id="chat-messages-container" class="flex-1 overflow-y-auto p-3.5 space-y-3 hide-scrollbar">
                <div class="flex items-center justify-center my-1">
                    <span class="px-3 py-1 rounded-full bg-slate-200/80 text-[10.5px] font-bold text-slate-600 shadow-2xs">
                        วันนี้ · {{ \App\Support\ThaiDate::format(now(), false) }}
                    </span>
                </div>

                <div id="messages-list" class="space-y-3">
                    @if($messages->isEmpty())
                        <div class="text-center py-10 px-4" id="empty-chat-state">
                            <div class="w-14 h-14 rounded-full bg-slate-200/90 text-slate-500 flex items-center justify-center mx-auto text-2xl mb-2.5">💬</div>
                            <h3 class="text-xs font-bold text-slate-700">เริ่มสนทนากับลูกค้า</h3>
                            <p class="text-[11px] text-slate-500 mt-1 max-w-xs mx-auto">
                                พิมพ์ข้อความหรือกดคำตอบด่วนด้านล่าง เพื่อแจ้งสถานะการทำอาหารให้ลูกค้ารายนี้
                            </p>
                        </div>
                    @else
                        @foreach($messages as $msg)
                            @php
                                $isShop = $msg->sender === 'shop';
                                $timeStr = $msg->created_at ? $msg->created_at->timezone('Asia/Bangkok')->format('H:i') . ' น.' : '';
                            @endphp

                            @php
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
                            @if($isShop)
                                <div class="flex items-end justify-end gap-1.5 ml-auto max-w-[85%] min-w-0 animate-in fade-in slide-in-from-bottom-2 duration-150">
                                    <div class="relative min-w-0 max-w-full bg-[#D90012] text-white rounded-2xl rounded-tr-xs px-3.5 py-2 shadow-2xs bubble-tail-right text-[12.5px] leading-relaxed">
                                        <div class="text-[9.5px] font-black text-rose-200 mb-0.5 flex items-center justify-end gap-1">
                                            <span>คุณ (แอดมินร้านค้า)</span>
                                            <span>👨‍🍳</span>
                                        </div>
                                        <div class="whitespace-pre-line break-words [overflow-wrap:anywhere]">{!! $formatKitchenMsgText((string) $msg->message, false) !!}</div>
                                        @if($msg->image_url)
                                            <div class="mt-2 rounded-xl overflow-hidden border border-white/30 bg-black/20">
                                                <img src="{{ $msg->image_url }}" alt="ภาพแนบ" class="w-full max-h-48 object-cover cursor-pointer" onclick="viewFullImage('{{ $msg->image_url }}')">
                                            </div>
                                        @endif
                                        <div class="text-[9px] text-white/70 text-right mt-1 font-mono flex items-center justify-end gap-1">
                                            <span>{{ $timeStr }}</span>
                                            <span>✓✓</span>
                                        </div>
                                    </div>
                                </div>
                            @else
                                <div class="flex items-start gap-2 max-w-[85%] min-w-0 animate-in fade-in slide-in-from-bottom-2 duration-150">
                                    <div class="w-7 h-7 rounded-full bg-slate-900 text-white font-bold text-xs flex items-center justify-center shrink-0 mt-0.5 shadow-2xs">👤</div>
                                    <div class="relative min-w-0 max-w-full bg-white text-slate-800 rounded-2xl rounded-tl-xs px-3.5 py-2 shadow-2xs border border-slate-200/90 bubble-tail-left text-[12.5px] leading-relaxed">
                                        <div class="flex items-center justify-between gap-2 mb-0.5">
                                            <span class="text-[10px] font-bold text-slate-900">{{ $msg->customer_name ?: 'ลูกค้า' }}</span>
                                            @if($msg->ip_address)
                                                <span class="text-[8.5px] bg-slate-100 text-slate-500 font-mono px-1 rounded border border-slate-200">
                                                    IP: {{ $msg->ip_address }}
                                                </span>
                                            @endif
                                        </div>
                                        <div class="whitespace-pre-line break-words [overflow-wrap:anywhere] text-slate-800 font-medium">{!! $formatKitchenMsgText((string) $msg->message, true) !!}</div>
                                        @if($msg->image_url)
                                            <div class="mt-2 rounded-xl overflow-hidden border border-slate-200 bg-slate-50">
                                                <img src="{{ $msg->image_url }}" alt="ภาพแนบ" class="w-full max-h-48 object-cover cursor-pointer" onclick="viewFullImage('{{ $msg->image_url }}')">
                                            </div>
                                        @endif
                                        <div class="text-[9px] text-slate-400 text-right mt-1 font-mono">{{ $timeStr }}</div>
                                    </div>
                                </div>
                            @endif
                        @endforeach
                    @endif
                </div>
            </main>

            <!-- 2.4 KITCHEN QUICK REPLIES CHIPS -->
            <div class="px-3 pt-2 pb-1.5 bg-slate-100 border-t border-slate-200/80 overflow-x-auto hide-scrollbar flex items-center gap-1.5 shrink-0">
                <span class="text-[10px] text-slate-500 font-bold shrink-0">ตอบด่วน:</span>
                <button type="button" onclick="sendQuickReply('🔥 กำลังย่างเตาถ่านให้ร้อนๆ หอมกรุ่นครับ')"
                        class="text-[11px] font-semibold text-slate-700 bg-white hover:bg-rose-50 hover:text-rose-600 hover:border-rose-300 px-2.5 py-1 rounded-full border border-slate-300/80 shrink-0 transition-all active:scale-95 shadow-2xs">
                    🔥 กำลังย่างเตาถ่าน
                </button>
                <button type="button" onclick="sendQuickReply('🍲 น้ำซุปกำลังเดือดเข้มข้น จัดเตรียมให้เรียบร้อยครับ')"
                        class="text-[11px] font-semibold text-slate-700 bg-white hover:bg-rose-50 hover:text-rose-600 hover:border-rose-300 px-2.5 py-1 rounded-full border border-slate-300/80 shrink-0 transition-all active:scale-95 shadow-2xs">
                    🍲 กำลังต้มซุป
                </button>
                <button type="button" onclick="sendQuickReply('✅ ปรุงเสร็จเรียบร้อยแล้วครับ สามารถเข้ามารับที่หน้าร้านได้เลยครับ')"
                        class="text-[11px] font-semibold text-slate-700 bg-white hover:bg-emerald-50 hover:text-emerald-700 hover:border-emerald-300 px-2.5 py-1 rounded-full border border-slate-300/80 shrink-0 transition-all active:scale-95 shadow-2xs">
                    ✅ ปรุงเสร็จแล้ว มารับได้เลย
                </button>
                <button type="button" onclick="sendQuickReply('🌶️ รับทราบระดับความเผ็ดชาครับ ทางร้านปรับสูตรพิเศษให้ตามที่ขอครับ')"
                        class="text-[11px] font-semibold text-slate-700 bg-white hover:bg-rose-50 hover:text-rose-600 hover:border-rose-300 px-2.5 py-1 rounded-full border border-slate-300/80 shrink-0 transition-all active:scale-95 shadow-2xs">
                    🌶️ ปรับความเผ็ดให้แล้ว
                </button>
                <button type="button" onclick="sendQuickReply('🛵 ไรเดอร์กำลังเดินทางมา รอสักครู่เดียวครับ')"
                        class="text-[11px] font-semibold text-slate-700 bg-white hover:bg-amber-50 hover:text-amber-700 hover:border-amber-300 px-2.5 py-1 rounded-full border border-slate-300/80 shrink-0 transition-all active:scale-95 shadow-2xs">
                    🛵 ไรเดอร์กำลังมา
                </button>
            </div>

            <!-- 2.5 CHAT INPUT BAR -->
            <footer class="bg-white border-t border-slate-200 p-2.5 shrink-0 relative z-20">
                <div id="attached-image-preview-bar" class="hidden mb-2 p-2 bg-slate-50 border border-slate-200 rounded-xl items-center justify-between gap-2">
                    <div class="flex items-center gap-2 min-w-0">
                        <img id="attached-preview-img" src="" alt="แนบรูป" class="w-10 h-10 object-cover rounded-lg border border-slate-300">
                        <span class="text-xs text-slate-600 truncate font-medium">แนบภาพประกอบออเดอร์</span>
                    </div>
                    <button type="button" onclick="cancelImageAttachment()" class="text-rose-600 hover:text-rose-700 p-1 text-xs font-bold">
                        ✕ ยกเลิก
                    </button>
                </div>

                <form id="chat-form" onsubmit="handleChatSubmit(event)" class="flex items-center gap-1.5">
                    <button type="button"
                            onclick="document.getElementById('chat-image-input').click()"
                            class="w-9 h-9 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-600 flex items-center justify-center transition shrink-0 active:scale-95 cursor-pointer"
                            title="แนบรูปภาพ">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                        </svg>
                    </button>
                    <input type="file" id="chat-image-input" accept="image/*" class="hidden" onchange="handleImageSelection(event)">

                    <input type="text"
                           id="chat-message-input"
                           placeholder="พิมพ์ข้อความตอบกลับลูกค้า..."
                           autocomplete="off"
                           class="flex-1 bg-slate-100 border border-slate-200 rounded-full px-4 py-2 text-xs sm:text-[13px] text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-rose-500 focus:bg-white transition">

                    <button type="submit"
                            id="send-button"
                            class="w-9 h-9 rounded-full bg-gradient-to-r from-[#D90012] to-[#B8000F] hover:from-[#B8000F] hover:to-[#900000] text-white flex items-center justify-center transition shrink-0 shadow-sm shadow-rose-950/20 active:scale-95 cursor-pointer">
                        <svg class="w-4 h-4 translate-x-0.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M12 5l7 7-7 7" />
                        </svg>
                    </button>
                </form>
            </footer>
        </div>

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
        let ACTIVE_ORDER_NO = "{{ $activeOrder ? $activeOrder->order_no : '' }}";
        let CUSTOMER_NAME = @json($roomCustomerName ?? 'ลูกค้า');
        let CUSTOMER_PHONE = "{{ $activeOrder ? $activeOrder->customer_phone : ($activeSocialThread->customer_phone ?? '') }}";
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
            const banner = document.getElementById('ai-toggle-banner-inbox');
            const iconBox = document.getElementById('ai-toggle-icon-inbox');
            const subtext = document.getElementById('ai-toggle-subtext-inbox');
            const switchBtn = document.getElementById('ai-auto-reply-toggle-inbox');
            const knob = document.getElementById('ai-auto-reply-knob-inbox');
            const roomBtn = document.getElementById('ai-auto-reply-toggle-room');
            const roomDot = document.getElementById('ai-room-dot');
            const roomLabel = document.getElementById('ai-room-label');

            if (aiAutoReplyEnabled) {
                if (banner) banner.className = 'mt-2.5 px-3 py-2 rounded-xl border transition-all flex items-center justify-between gap-2 bg-emerald-50/80 border-emerald-200/90';
                if (iconBox) iconBox.className = 'w-7 h-7 rounded-lg flex items-center justify-center shrink-0 bg-emerald-600 text-white';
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
                if (roomBtn) roomBtn.className = 'inline-flex items-center gap-1.5 px-2 py-1 rounded-full border text-[10px] font-bold transition cursor-pointer bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100';
                if (roomDot) roomDot.className = 'w-2 h-2 rounded-full bg-emerald-500 animate-pulse';
                if (roomLabel) roomLabel.innerText = 'AI เปิด';
            } else {
                if (banner) banner.className = 'mt-2.5 px-3 py-2 rounded-xl border transition-all flex items-center justify-between gap-2 bg-slate-50 border-slate-200';
                if (iconBox) iconBox.className = 'w-7 h-7 rounded-lg flex items-center justify-center shrink-0 bg-slate-200 text-slate-500';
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
                if (roomBtn) roomBtn.className = 'inline-flex items-center gap-1.5 px-2 py-1 rounded-full border text-[10px] font-bold transition cursor-pointer bg-slate-100 text-slate-600 border-slate-200 hover:bg-slate-200';
                if (roomDot) roomDot.className = 'w-2 h-2 rounded-full bg-slate-400';
                if (roomLabel) roomLabel.innerText = 'AI ปิด';
            }
        }

        window.addEventListener('DOMContentLoaded', () => {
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

        function renderInboxAllSwitchUi() {
            const btn = document.getElementById('inbox-all-cycle-btn');
            if (!btn) return;
            const isActiveGroup = INBOX_ALL_CYCLE_MODES.includes(currentChannelFilter);
            const mode = INBOX_ALL_CYCLE_MODES.includes(currentInboxAllMode) ? currentInboxAllMode : 'all';
            const meta = INBOX_ALL_CYCLE_META[mode] || INBOX_ALL_CYCLE_META.all;

            btn.dataset.cycleMode = mode;
            btn.className = isActiveGroup
                ? `inbox-channel-pill shrink-0 px-3.5 py-1.5 rounded-xl text-[12px] font-bold transition-all cursor-pointer inline-flex items-center gap-1.5 whitespace-nowrap ${meta.bg}`
                : 'inbox-channel-pill shrink-0 px-3.5 py-1.5 rounded-xl text-[12px] font-bold transition-all cursor-pointer inline-flex items-center gap-1.5 whitespace-nowrap text-slate-700 hover:bg-slate-100';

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

        function setInboxChannelFilter(channel) {
            currentChannelFilter = channel || 'all';
            if (INBOX_ALL_CYCLE_MODES.includes(currentChannelFilter)) {
                currentInboxAllMode = currentChannelFilter;
                localStorage.setItem('kitchen_chat_all_cycle_mode', currentInboxAllMode);
            }
            localStorage.setItem('kitchen_chat_channel_filter', currentChannelFilter);
            renderInboxChannelTabsUI();
            applyInboxFilter();
        }

        function setInboxQuickFilter(qf) {
            currentQuickFilter = qf || 'all';
            document.querySelectorAll('.inbox-qfilter').forEach((btn) => {
                const active = btn.getAttribute('data-qfilter') === currentQuickFilter;
                btn.className = active
                    ? 'inbox-qfilter shrink-0 px-2.5 py-1 rounded-full text-[11px] font-semibold cursor-pointer transition bg-[#EBF5FF] text-[#0A66C2]'
                    : 'inbox-qfilter shrink-0 px-2.5 py-1 rounded-full text-[11px] font-semibold cursor-pointer transition bg-[#F0F2F5] text-slate-700 hover:bg-slate-200';
            });
            applyInboxFilter();
        }

        function renderInboxChannelTabsUI() {
            document.querySelectorAll('#inbox-channel-tabs .inbox-channel-pill[data-inbox-channel]').forEach((btn) => {
                if (btn.id === 'inbox-all-cycle-btn') return;
                const ch = btn.getAttribute('data-inbox-channel') || 'all';
                const active = ch === currentChannelFilter;
                const activeCls = INBOX_PLAT_ACTIVE_CLS[ch] || INBOX_PLAT_ACTIVE_CLS.all;
                btn.className = 'inbox-channel-pill shrink-0 px-3.5 py-1.5 rounded-xl text-[12px] font-bold transition-all cursor-pointer items-center gap-1.5 whitespace-nowrap ' +
                    (active ? activeCls : 'text-slate-700 hover:bg-slate-100');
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

        function appendAdminBubble(text, imageUrl) {
            const list = document.getElementById('messages-list');
            const now = new Date();
            const timeStr = `${String(now.getHours()).padStart(2, '0')}:${String(now.getMinutes()).padStart(2, '0')} น.`;

            let imgHtml = '';
            if (imageUrl) {
                imgHtml = `<div class="mt-2 rounded-xl overflow-hidden border border-white/30 bg-black/20"><img src="${imageUrl}" alt="ภาพแนบ" class="w-full max-h-48 object-cover cursor-pointer" onclick="viewFullImage('${imageUrl}')"></div>`;
            }

            const html = `
                <div class="flex items-end justify-end gap-1.5 ml-auto max-w-[85%] min-w-0 animate-in fade-in slide-in-from-bottom-2 duration-150">
                    <div class="relative min-w-0 max-w-full bg-[#D90012] text-white rounded-2xl rounded-tr-xs px-3.5 py-2 shadow-2xs bubble-tail-right text-[12.5px] leading-relaxed">
                        <div class="text-[9.5px] font-black text-rose-200 mb-0.5 flex items-center justify-end gap-1">
                            <span>คุณ (แอดมินร้านค้า)</span>
                            <span>👨‍🍳</span>
                        </div>
                        <div class="whitespace-pre-line break-words [overflow-wrap:anywhere]">${linkifyKitchenText(text, false)}</div>
                        ${imgHtml}
                        <div class="text-[9px] text-white/70 text-right mt-1 font-mono flex items-center justify-end gap-1">
                            <span>${timeStr}</span>
                            <span>✓✓</span>
                        </div>
                    </div>
                </div>
            `;
            list.insertAdjacentHTML('beforeend', html);
        }

        function appendCustomerBubble(text, imageUrl, ip) {
            const list = document.getElementById('messages-list');
            const now = new Date();
            const timeStr = `${String(now.getHours()).padStart(2, '0')}:${String(now.getMinutes()).padStart(2, '0')} น.`;

            let imgHtml = '';
            if (imageUrl) {
                imgHtml = `<div class="mt-2 rounded-xl overflow-hidden border border-slate-200 bg-slate-50"><img src="${imageUrl}" alt="ภาพแนบ" class="w-full max-h-48 object-cover cursor-pointer" onclick="viewFullImage('${imageUrl}')"></div>`;
            }

            const ipBadge = ip ? `<span class="text-[8.5px] bg-slate-100 text-slate-500 font-mono px-1 rounded border border-slate-200">IP: ${escapeHtml(ip)}</span>` : '';

            const html = `
                <div class="flex items-start gap-2 max-w-[85%] min-w-0 animate-in fade-in slide-in-from-bottom-2 duration-150">
                    <div class="w-7 h-7 rounded-full bg-slate-900 text-white font-bold text-xs flex items-center justify-center shrink-0 mt-0.5 shadow-2xs">👤</div>
                    <div class="relative min-w-0 max-w-full bg-white text-slate-800 rounded-2xl rounded-tl-xs px-3.5 py-2 shadow-2xs border border-slate-200/90 bubble-tail-left text-[12.5px] leading-relaxed">
                        <div class="flex items-center justify-between gap-2 mb-0.5">
                            <span class="text-[10px] font-bold text-slate-900">${escapeHtml(CUSTOMER_NAME)}</span>
                            ${ipBadge}
                        </div>
                        <div class="whitespace-pre-line break-words [overflow-wrap:anywhere] text-slate-800 font-medium">${linkifyKitchenText(text, true)}</div>
                        ${imgHtml}
                        <div class="text-[9px] text-slate-400 text-right mt-1 font-mono">${timeStr}</div>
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
                        const newMsgs = data.messages.slice(lastMessageCount);
                        newMsgs.forEach(m => {
                            if (m.sender === 'customer') {
                                appendCustomerBubble(m.message || '', m.image_url, m.ip_address);
                            } else if (m.sender === 'shop' && (m.message_type || 'text') !== 'system') {
                                appendAdminBubble(m.message || '', m.image_url);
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
