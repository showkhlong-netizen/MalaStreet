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
    </style>
</head>
<body class="h-full min-h-screen bg-[#F1F5F9] flex justify-center items-stretch selection:bg-[#E60018] selection:text-white">

    <!-- MOBILE CONTAINER (400 - 430px Frame Layout ตรงกลางจอคอมพิวเตอร์ / ฝั่งขวาของจอครัว) -->
    <div class="w-full max-w-[430px] h-full min-h-screen bg-white shadow-xl border-x border-slate-200/80 flex flex-col justify-between relative overflow-hidden">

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
                'web' => 0,
                'line' => 0,
                'facebook' => 0,
                'instagram' => 0,
                'tiktok' => 0,
                'delivery' => 0,
            ];
            $chUnread = $channelUnread ?? [];
            $onlineThreadsCount = collect($unifiedList)->where('is_online', true)->count();
            $offlineThreadsCount = max(0, count($unifiedList) - $onlineThreadsCount);
        @endphp

        <!-- VIEW 1: CHAT INBOX LIST (รวมแชททุกแพลตฟอร์ม + สลับดูแยกค่ายได้) -->
        <!-- ========================================================================= -->
        <div id="view-chat-inbox" class="{{ $hasActiveRoom ? 'hidden' : 'flex' }} flex-col flex-1 h-full min-h-0">

            <!-- 1.1 TOP BAR (OMNICHANNEL COMPACT SWITCHER HEADER) -->
            <header class="bg-white text-slate-900 px-3.5 pt-3 pb-2.5 shadow-2xs border-b border-slate-200 shrink-0">
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div class="relative shrink-0">
                            <div class="w-9 h-9 rounded-full bg-gradient-to-tr from-rose-600 to-amber-500 flex items-center justify-center text-white font-bold text-sm shadow-xs border border-rose-300/60">
                                💬
                            </div>
                            <span class="absolute bottom-0 right-0 w-2.5 h-2.5 rounded-full bg-emerald-500 border-2 border-white animate-pulse"></span>
                        </div>
                        <div class="min-w-0 leading-tight">
                            <div class="flex items-center gap-1.5">
                                <h1 class="text-sm font-extrabold text-slate-900 truncate">กล่องข้อความลูกค้า</h1>
                                <span class="text-[9px] bg-rose-50 text-rose-600 border border-rose-200 font-extrabold px-1.5 py-0.2 rounded-full shrink-0">รวมทุกค่าย</span>
                            </div>
                            <p class="text-[10.5px] text-slate-500 truncate mt-0.5">รวมแชทเว็บ, LINE, FB, IG, TikTok & Delivery</p>
                        </div>
                    </div>

                    <!-- Right Controls: Online/Offline Switch, Refresh & Popout to Omnichannel Hub -->
                    <div class="flex items-center gap-1.5 shrink-0">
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
                        <button type="button"
                                onclick="window.location.reload()"
                                class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-600 border border-slate-200/80 flex items-center justify-center transition-all cursor-pointer active:scale-95"
                                title="รีเฟรชรายการแชท">
                            <svg class="w-3.5 h-3.5 stroke-current" fill="none" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                            </svg>
                        </button>
                        <a href="{{ route('kitchen.omnichannel_chat') }}" target="_blank"
                           id="btn-open-omnichannel-hub"
                           class="w-8 h-8 rounded-full bg-slate-900 hover:bg-rose-600 text-white border border-slate-800 flex items-center justify-center transition-all active:scale-95"
                           title="เปิดหน้าต่างรวมแชททุกแพลตฟอร์มแบบเต็มจอ">
                            <svg class="w-3.5 h-3.5 stroke-current" fill="none" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                            </svg>
                        </a>
                    </div>
                </div>

                <!-- 1.15 AI AUTO-REPLY SWITCH BAR -->
                <div class="mt-2.5 px-3 py-2 rounded-xl border transition-all flex items-center justify-between gap-2 {{ ($aiAutoReplyEnabled ?? true) ? 'bg-emerald-50/80 border-emerald-200/90' : 'bg-slate-50 border-slate-200' }}"
                     id="ai-toggle-banner-inbox">
                    <div class="flex items-center gap-2 min-w-0">
                        <span id="ai-toggle-icon-inbox" class="w-7 h-7 rounded-lg flex items-center justify-center shrink-0 {{ ($aiAutoReplyEnabled ?? true) ? 'bg-emerald-600 text-white' : 'bg-slate-200 text-slate-500' }}">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9.75 3v2.25M14.25 3v2.25M4.5 9.75h15a1.5 1.5 0 011.5 1.5v6a3 3 0 01-3 3H6a3 3 0 01-3-3v-6a1.5 1.5 0 011.5-1.5zm4.5 4.5h.008v.008H9v-.008zm6 0h.008v.008H15v-.008z" />
                            </svg>
                        </span>
                        <div class="min-w-0 leading-tight">
                            <div class="text-[11.5px] font-extrabold text-slate-900 truncate">ตอบแชท AI อัตโนมัติ</div>
                            <div id="ai-toggle-subtext-inbox" class="text-[10px] font-semibold truncate {{ ($aiAutoReplyEnabled ?? true) ? 'text-emerald-700' : 'text-slate-500' }}">
                                @if($aiAutoReplyEnabled ?? true)
                                    {{ ($hasGeminiKey ?? false) ? 'เปิดอยู่ • Gemini AI + คีย์เวิร์ดสำรอง' : 'เปิดอยู่ • ตอบอัตโนมัติตามคีย์เวิร์ด' }}
                                @else
                                    ปิดอยู่ • แอดมินตอบแชทเอง
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center gap-1.5 shrink-0">
                        <button type="button"
                                onclick="toggleChatGeminiKeyDrawer()"
                                id="chat-gemini-key-btn"
                                class="px-2 py-1 rounded-lg border text-[10px] font-bold transition cursor-pointer {{ ($hasGeminiKey ?? false) ? 'bg-white/90 text-slate-600 border-slate-200 hover:bg-white' : 'bg-amber-100 text-amber-800 border-amber-300 hover:bg-amber-200' }}"
                                title="ตั้งค่า Gemini API Key">
                            {{ ($hasGeminiKey ?? false) ? 'แก้ Key' : 'ใส่ Key' }}
                        </button>
                        <button type="button"
                                role="switch"
                                aria-checked="{{ ($aiAutoReplyEnabled ?? true) ? 'true' : 'false' }}"
                                id="ai-auto-reply-toggle-inbox"
                                onclick="toggleAiAutoReply()"
                                class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none {{ ($aiAutoReplyEnabled ?? true) ? 'bg-emerald-600' : 'bg-slate-300' }}"
                                title="เปิด/ปิดระบบตอบแชทอัตโนมัติด้วย AI">
                            <span id="ai-auto-reply-knob-inbox"
                                  class="pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow-sm ring-0 transition duration-200 ease-in-out {{ ($aiAutoReplyEnabled ?? true) ? 'translate-x-5' : 'translate-x-0' }}"></span>
                        </button>
                    </div>
                </div>

                <!-- 1.16 COLLAPSIBLE GEMINI API KEY DRAWER -->
                <div id="chat-gemini-key-drawer" class="hidden mt-2 p-2.5 bg-amber-50/90 border border-amber-200 rounded-xl space-y-1.5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[10.5px] font-bold text-amber-950">Gemini API Key (ใช้ได้ทั้งแชทและสแกนใบเสร็จ)</span>
                        <a href="https://aistudio.google.com/app/apikey" target="_blank" rel="noopener" class="text-[10px] font-semibold text-rose-600 hover:underline shrink-0">
                            รับ Key ฟรี &rarr;
                        </a>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <input type="password"
                               id="chat-gemini-key-input"
                               placeholder="วาง API Key เช่น AIzaSy..."
                               class="flex-1 min-w-0 bg-white border border-amber-300 rounded-lg px-2.5 py-1.5 text-[11px] font-mono text-slate-800 focus:outline-none focus:ring-1 focus:ring-amber-500">
                        <button type="button"
                                onclick="saveChatGeminiKey()"
                                id="chat-gemini-save-btn"
                                class="px-3 py-1.5 rounded-lg bg-amber-600 hover:bg-amber-500 text-white text-[11px] font-bold transition cursor-pointer shrink-0 active:scale-95">
                            บันทึก
                        </button>
                    </div>
                </div>

                <!-- 1.2 SEARCH INPUT -->
                <div class="mt-2.5 relative">
                    <input type="text"
                           id="inbox-search-input"
                           oninput="filterInboxItems(this.value)"
                           placeholder="🔍 ค้นหาชื่อ, เลขคิว, LINE, ไอจี, ShopeeFood, IP..."
                           class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-1.5 text-xs text-slate-800 placeholder-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-rose-500/20 focus:border-rose-500 transition font-prompt">
                </div>

                <!-- 1.3 PLATFORM SWITCHER BAR (รวมแชท / สลับดูตามแพลตฟอร์ม) -->
                @php
                    $switcherChannels = [
                        ['key' => 'all', 'label' => 'รวมแชท', 'emoji' => '🔥'],
                        ['key' => 'web', 'label' => 'เว็บ', 'emoji' => '🌐'],
                        ['key' => 'line', 'label' => 'LINE', 'emoji' => '💬'],
                        ['key' => 'facebook', 'label' => 'FB', 'emoji' => '📘'],
                        ['key' => 'instagram', 'label' => 'ไอจี', 'emoji' => '📸'],
                        ['key' => 'tiktok', 'label' => 'TikTok', 'emoji' => '🎵'],
                        ['key' => 'delivery', 'label' => 'Delivery', 'emoji' => '🛵'],
                    ];
                @endphp
                <div id="inbox-channel-tabs" class="mt-2 flex items-center gap-1.5 overflow-x-auto hide-scrollbar pb-0.5">
                    @foreach($switcherChannels as $sw)
                        @php
                            $cnt = (int) ($chCounts[$sw['key']] ?? 0);
                            $unreadSw = (int) ($chUnread[$sw['key']] ?? 0);
                        @endphp
                        <button type="button"
                                data-inbox-channel="{{ $sw['key'] }}"
                                onclick="setInboxChannelFilter('{{ $sw['key'] }}')"
                                class="inbox-channel-pill shrink-0 inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10.5px] font-bold border transition-all cursor-pointer {{ $sw['key'] === 'all' ? 'bg-slate-900 text-white border-slate-900 shadow-2xs' : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-slate-100' }}">
                            <span>{{ $sw['emoji'] }}</span>
                            <span>{{ $sw['label'] }}</span>
                            <span class="inbox-ch-count px-1 py-0.2 rounded-full text-[9.5px] {{ $sw['key'] === 'all' ? 'bg-white/20 text-white' : 'bg-white text-slate-600 border border-slate-200' }}">{{ $cnt }}</span>
                            @if($unreadSw > 0 && $sw['key'] !== 'all')
                                <span class="w-1.5 h-1.5 rounded-full bg-rose-500 animate-pulse"></span>
                            @endif
                        </button>
                    @endforeach
                </div>
            </header>

            <!-- 1.4 UNIFIED OMNICHANNEL INBOX LIST -->
            <main class="flex-1 overflow-y-auto divide-y divide-slate-100 bg-white hide-scrollbar" id="inbox-chats-container">
                @forelse($unifiedList as $t)
                    @php
                        $chKey = $t['channel'] ?? 'web';
                        $chMeta = $t['channel_meta'] ?? \App\Models\SocialConversation::getChannelMeta($chKey);
                        $isOnline = (bool) ($t['is_online'] ?? false);
                        $unread = (int) ($t['unread_count'] ?? 0);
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
                    <div class="inbox-item-row p-3 hover:bg-slate-50 transition-all cursor-pointer flex items-center gap-3 active:bg-slate-100/90 select-none {{ $unread > 0 ? 'bg-rose-50/40' : '' }}"
                         data-channel="{{ $chKey }}"
                         data-thread-key="{{ $t['thread_key'] }}"
                         data-order-no="{{ $t['order_no'] ?? '' }}"
                         data-online="{{ $isOnline ? '1' : '0' }}"
                         data-search="{{ $searchBlob }}"
                         onclick="openChatRoom('{{ $t['thread_key'] }}', '{{ $t['order_no'] ?? '' }}')">

                        <!-- Avatar with Online/Offline indicator -->
                        <div class="relative shrink-0">
                            <div class="w-11 h-11 rounded-2xl {{ $isOnline ? 'bg-gradient-to-tr from-rose-500 to-amber-500 text-white' : 'bg-slate-200 text-slate-600' }} flex items-center justify-center font-extrabold text-sm shadow-2xs">
                                {{ mb_substr($t['customer_name'] ?: 'ล', 0, 1) }}
                            </div>
                            @if($isOnline)
                                <span class="absolute -bottom-0.5 -right-0.5 w-3.5 h-3.5 rounded-full bg-emerald-500 border-2 border-white animate-pulse" title="ออนไลน์"></span>
                            @else
                                <span class="absolute -bottom-0.5 -right-0.5 w-3 h-3 rounded-full bg-slate-400 border-2 border-white" title="ออฟไลน์"></span>
                            @endif
                        </div>

                        <!-- Chat Details -->
                        <div class="flex-1 min-w-0">
                            <!-- Line 1: Origin Source Badge + Queue Pill + Customer Name -->
                            <div class="flex items-center justify-between gap-1">
                                <div class="flex items-center gap-1.5 min-w-0">
                                    <span class="px-1.5 py-0.5 rounded-md border text-[9.5px] font-black shrink-0 {{ $chMeta['pill_cls'] }}" title="มาจาก {{ $chMeta['label'] }}">
                                        {{ $chMeta['emoji'] }} {{ $chMeta['short'] }}
                                    </span>
                                    @if(!empty($t['queue_number']))
                                        <span class="px-1.5 py-0.5 rounded-md {{ $isOnline ? 'bg-slate-900 text-white' : 'bg-slate-200 text-slate-700' }} font-black text-[10.5px] shrink-0 tracking-tight">
                                            คิว {{ $t['queue_number'] }}
                                        </span>
                                    @elseif(!empty($t['external_order_id']))
                                        <span class="px-1.5 py-0.5 rounded-md bg-slate-800 text-white font-black text-[10px] shrink-0">
                                            #{{ $t['external_order_id'] }}
                                        </span>
                                    @endif
                                    <span class="text-[12.5px] font-extrabold text-slate-900 truncate">
                                        {{ $t['customer_name'] ?: 'ลูกค้า' }}
                                    </span>
                                </div>
                                <span class="text-[10px] text-slate-400 shrink-0 font-mono">
                                    {{ $timeStr }}
                                </span>
                            </div>

                            <!-- Line 2: Origin Source Label / IP + Total -->
                            <div class="flex items-center justify-between text-[10.5px] mt-0.5 gap-1">
                                <span class="font-mono text-slate-600 font-semibold truncate flex items-center gap-1">
                                    <span class="text-rose-600 font-bold">มาจาก {{ $chMeta['label'] }}</span>
                                    @if($chKey === 'web' && $ordIp)
                                        <span class="text-amber-700">· IP: {{ $ordIp }}</span>
                                    @elseif(!empty($t['customer_phone']))
                                        <span class="text-slate-400 font-normal">({{ $t['customer_phone'] }})</span>
                                    @endif
                                </span>
                                @if(($t['total_amount'] ?? 0) > 0)
                                    <span class="font-bold text-slate-800 font-mono shrink-0">
                                        ฿{{ number_format((float) $t['total_amount'], 0) }}
                                    </span>
                                @endif
                            </div>

                            <!-- Line 3: Last Message Preview + Unread Badge -->
                            <div class="flex items-center justify-between gap-2 mt-0.5">
                                <p class="text-[11.5px] text-slate-500 truncate leading-snug">
                                    @if($isSenderShop)
                                        <span class="text-rose-600 font-bold">คุณ: </span>
                                    @endif
                                    <span>{{ $preview }}</span>
                                </p>
                                @if($unread > 0)
                                    <span class="px-1.5 py-0.5 rounded-full text-[10px] font-black bg-[#D90012] text-white shrink-0 animate-bounce">
                                        {{ $unread }}
                                    </span>
                                @endif
                            </div>
                        </div>

                        <!-- Right Chevron -->
                        <div class="text-slate-300 shrink-0 pl-1">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                            </svg>
                        </div>
                    </div>
                @empty
                    <div class="text-center py-16 px-4 text-slate-400">
                        <div class="w-12 h-12 rounded-full bg-slate-100 flex items-center justify-center mx-auto text-xl mb-2">💬</div>
                        <p class="text-xs font-bold text-slate-600">ยังไม่มีรายการแชทจากช่องทางใดๆ</p>
                    </div>
                @endforelse
            </main>

            <!-- 1.5 INBOX FOOTER: STATS BAR -->
            <footer class="p-2.5 bg-slate-50 border-t border-slate-200/90 text-center shrink-0 flex items-center justify-between text-xs text-slate-500">
                <span class="text-[11px] font-medium flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                    <span>รวมทุกช่องทาง (Live Sync)</span>
                </span>
                <span class="text-[11px] font-bold text-slate-700">
                    🟢 Online {{ $onlineThreadsCount }} • ⚪ Offline {{ $offlineThreadsCount }}
                </span>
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

                            @if($isShop)
                                <div class="flex items-end justify-end gap-1.5 ml-auto max-w-[85%] animate-in fade-in slide-in-from-bottom-2 duration-150">
                                    <div class="relative bg-[#D90012] text-white rounded-2xl rounded-tr-xs px-3.5 py-2 shadow-2xs bubble-tail-right text-[12.5px] leading-relaxed">
                                        <div class="text-[9.5px] font-black text-rose-200 mb-0.5 flex items-center justify-end gap-1">
                                            <span>คุณ (แอดมินร้านค้า)</span>
                                            <span>👨‍🍳</span>
                                        </div>
                                        <div class="whitespace-pre-line">{{ $msg->message }}</div>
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
                                <div class="flex items-start gap-2 max-w-[85%] animate-in fade-in slide-in-from-bottom-2 duration-150">
                                    <div class="w-7 h-7 rounded-full bg-slate-900 text-white font-bold text-xs flex items-center justify-center shrink-0 mt-0.5 shadow-2xs">👤</div>
                                    <div class="relative bg-white text-slate-800 rounded-2xl rounded-tl-xs px-3.5 py-2 shadow-2xs border border-slate-200/90 bubble-tail-left text-[12.5px] leading-relaxed">
                                        <div class="flex items-center justify-between gap-2 mb-0.5">
                                            <span class="text-[10px] font-bold text-slate-900">{{ $msg->customer_name ?: 'ลูกค้า' }}</span>
                                            @if($msg->ip_address)
                                                <span class="text-[8.5px] bg-slate-100 text-slate-500 font-mono px-1 rounded border border-slate-200">
                                                    IP: {{ $msg->ip_address }}
                                                </span>
                                            @endif
                                        </div>
                                        <div class="whitespace-pre-line text-slate-800 font-medium">{{ $msg->message }}</div>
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
        let currentTabFilter = 'online'; // 'online', 'offline', 'all'
        let currentChannelFilter = localStorage.getItem('kitchen_chat_channel_filter') || 'all';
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
            renderInboxChannelTabsUI();
            applyInboxFilter();
            scrollToBottom();
            // Start polling every 3 seconds for new chat messages
            setInterval(pollNewMessages, 3000);
        });

        function setInboxChannelFilter(channel) {
            currentChannelFilter = channel || 'all';
            localStorage.setItem('kitchen_chat_channel_filter', currentChannelFilter);
            renderInboxChannelTabsUI();
            applyInboxFilter();
        }

        function renderInboxChannelTabsUI() {
            document.querySelectorAll('.inbox-channel-pill').forEach((btn) => {
                const ch = btn.getAttribute('data-inbox-channel') || 'all';
                const active = ch === currentChannelFilter;
                btn.className = active
                    ? 'inbox-channel-pill shrink-0 inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10.5px] font-bold border transition-all cursor-pointer bg-slate-900 text-white border-slate-900 shadow-2xs'
                    : 'inbox-channel-pill shrink-0 inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10.5px] font-bold border transition-all cursor-pointer bg-slate-50 text-slate-700 border-slate-200 hover:bg-slate-100';
                const badge = btn.querySelector('.inbox-ch-count');
                if (badge) {
                    badge.className = active
                        ? 'inbox-ch-count px-1 py-0.2 rounded-full text-[9.5px] bg-white/20 text-white'
                        : 'inbox-ch-count px-1 py-0.2 rounded-full text-[9.5px] bg-white text-slate-600 border border-slate-200';
                }
            });
        }

        // 1. INBOX SWITCH: ONLINE vs OFFLINE
        function toggleInboxOnlineSwitch() {
            setInboxFilter(currentTabFilter === 'online' ? 'offline' : 'online');
        }

        function setInboxFilter(filter) {
            currentTabFilter = filter;
            const sw = document.getElementById('inbox-online-switch');
            const knob = document.getElementById('inbox-online-switch-knob');

            if (sw && knob) {
                if (filter === 'online') {
                    sw.setAttribute('aria-checked', 'true');
                    sw.className = 'relative inline-flex h-5 w-9 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none bg-emerald-500';
                    knob.className = 'pointer-events-none inline-block h-4 w-4 transform rounded-full bg-white shadow-sm ring-0 transition duration-200 ease-in-out translate-x-4';
                } else {
                    sw.setAttribute('aria-checked', 'false');
                    sw.className = 'relative inline-flex h-5 w-9 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none bg-slate-300';
                    knob.className = 'pointer-events-none inline-block h-4 w-4 transform rounded-full bg-white shadow-sm ring-0 transition duration-200 ease-in-out translate-x-0';
                }
            }

            applyInboxFilter();
        }

        function applyInboxFilter() {
            const rows = document.querySelectorAll('.inbox-item-row');
            const searchQuery = (document.getElementById('inbox-search-input')?.value || '').trim().toLowerCase();

            rows.forEach(row => {
                const isOnline = row.getAttribute('data-online') === '1';
                const rowChannel = (row.getAttribute('data-channel') || 'web').toLowerCase();
                const searchData = row.getAttribute('data-search') || '';

                let matchesChannel = true;
                if (currentChannelFilter === 'delivery') {
                    matchesChannel = ['grabfood', 'shopeefood', 'lineman'].includes(rowChannel);
                } else if (currentChannelFilter !== 'all') {
                    matchesChannel = (rowChannel === currentChannelFilter);
                }

                let matchesTab = true;
                if (currentChannelFilter === 'all' && !searchQuery) {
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

                if (matchesChannel && matchesTab && matchesSearch) {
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

        function appendAdminBubble(text, imageUrl) {
            const list = document.getElementById('messages-list');
            const now = new Date();
            const timeStr = `${String(now.getHours()).padStart(2, '0')}:${String(now.getMinutes()).padStart(2, '0')} น.`;

            let imgHtml = '';
            if (imageUrl) {
                imgHtml = `<div class="mt-2 rounded-xl overflow-hidden border border-white/30 bg-black/20"><img src="${imageUrl}" alt="ภาพแนบ" class="w-full max-h-48 object-cover cursor-pointer" onclick="viewFullImage('${imageUrl}')"></div>`;
            }

            const html = `
                <div class="flex items-end justify-end gap-1.5 ml-auto max-w-[85%] animate-in fade-in slide-in-from-bottom-2 duration-150">
                    <div class="relative bg-[#D90012] text-white rounded-2xl rounded-tr-xs px-3.5 py-2 shadow-2xs bubble-tail-right text-[12.5px] leading-relaxed">
                        <div class="text-[9.5px] font-black text-rose-200 mb-0.5 flex items-center justify-end gap-1">
                            <span>คุณ (แอดมินร้านค้า)</span>
                            <span>👨‍🍳</span>
                        </div>
                        <div class="whitespace-pre-line">${escapeHtml(text)}</div>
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
                <div class="flex items-start gap-2 max-w-[85%] animate-in fade-in slide-in-from-bottom-2 duration-150">
                    <div class="w-7 h-7 rounded-full bg-slate-900 text-white font-bold text-xs flex items-center justify-center shrink-0 mt-0.5 shadow-2xs">👤</div>
                    <div class="relative bg-white text-slate-800 rounded-2xl rounded-tl-xs px-3.5 py-2 shadow-2xs border border-slate-200/90 bubble-tail-left text-[12.5px] leading-relaxed">
                        <div class="flex items-center justify-between gap-2 mb-0.5">
                            <span class="text-[10px] font-bold text-slate-900">${escapeHtml(CUSTOMER_NAME)}</span>
                            ${ipBadge}
                        </div>
                        <div class="whitespace-pre-line text-slate-800 font-medium">${escapeHtml(text)}</div>
                        ${imgHtml}
                        <div class="text-[9px] text-slate-400 text-right mt-1 font-mono">${timeStr}</div>
                    </div>
                </div>
            `;
            list.insertAdjacentHTML('beforeend', html);
        }

        // 5. Poll New Messages from Server
        async function pollNewMessages() {
            const tKey = ACTIVE_THREAD_KEY || ACTIVE_ORDER_NO;
            if (!tKey) return;

            try {
                const response = await fetch(`{{ route('pos.omnichannel.messages') }}?thread_key=${encodeURIComponent(tKey)}`);
                const data = await response.json();

                if (data.success && data.messages) {
                    if (data.messages.length > lastMessageCount) {
                        const newMsgs = data.messages.slice(lastMessageCount);
                        newMsgs.forEach(m => {
                            if (m.sender === 'customer') {
                                appendCustomerBubble(m.message || '', m.image_url, m.ip_address);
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
