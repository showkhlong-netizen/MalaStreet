<!DOCTYPE html>
<html lang="th" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>กล่องข้อความ (Omnichannel Inbox) - หม่าล่าสตรีท</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('fonts/mala-street-font.css') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
    </style>
</head>
<body class="h-screen bg-[#EEF2F6] text-slate-900 flex overflow-hidden font-prompt selection:bg-[#0A66C2] selection:text-white">

    @php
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

        $actMeta = $activeThread ? $activeThread['channel_meta'] : \App\Models\SocialConversation::getChannelMeta('web');
    @endphp

    <!-- LEFT VERTICAL NAV RAIL (Meta Business Suite Sidebar Style - Single-Color Icons) -->
    <aside class="hidden sm:flex w-[54px] bg-white border-r border-slate-200/90 flex-col items-center justify-between py-3 shrink-0 z-20">
        <div class="flex flex-col items-center gap-2.5 w-full px-1.5">
            <!-- Brand Monogram -->
            <a href="{{ route('pos.kitchen') }}" title="กลับหน้าจอครัว KDS"
               class="w-9 h-9 rounded-full bg-slate-900 text-white flex items-center justify-center font-black text-xs tracking-tight shadow-2xs hover:bg-[#0A66C2] transition-colors">
                MS
            </a>

            <div class="w-6 h-px bg-slate-200 my-0.5"></div>

            <!-- KDS Kitchen -->
            <a href="{{ route('pos.kitchen') }}" title="หน้าจอครัว KDS"
               class="w-9 h-9 rounded-lg text-slate-600 hover:bg-slate-100 hover:text-slate-900 flex items-center justify-center transition-colors">
                <svg class="w-5 h-5 stroke-current" fill="none" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 10.5L12 3l9 7.5V20a1 1 0 01-1 1h-5.5v-6h-5v6H4a1 1 0 01-1-1v-9.5z" />
                </svg>
            </a>

            <!-- Active Inbox Nav -->
            <button type="button" onclick="selectOmniPlatformTab('all')" title="กล่องข้อความทั้งหมด"
               class="w-9 h-9 rounded-lg bg-[#EBF5FF] text-[#0A66C2] flex items-center justify-center transition-colors cursor-pointer">
                <svg class="w-5 h-5 stroke-current" fill="none" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M21 11.5c0 4.418-4.03 8-9 8a9.86 9.86 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.882 9 7.5z" />
                </svg>
            </button>

            <!-- Delivery Filter -->
            <button type="button" onclick="selectOmniPlatformTab('delivery')" title="ดูข้อความ/บิล Delivery ภายนอกทั้งหมด"
               class="w-9 h-9 rounded-lg text-slate-600 hover:bg-slate-100 hover:text-slate-900 flex items-center justify-center transition-colors cursor-pointer">
                <svg class="w-5 h-5 stroke-current" fill="none" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 7h12l1 12H5L6 7z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 7V6a3 3 0 016 0v1" />
                </svg>
            </button>

            <!-- Kitchen Sidebar Chat -->
            <a href="{{ route('kitchen.chat') }}" title="หน้าต่างแชทแบบย่อข้างจอครัว"
               class="w-9 h-9 rounded-lg text-slate-600 hover:bg-slate-100 hover:text-slate-900 flex items-center justify-center transition-colors">
                <svg class="w-5 h-5 stroke-current" fill="none" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h10M4 18h7" />
                </svg>
            </a>

            <!-- Reload -->
            <button type="button" onclick="window.location.reload()" title="รีเฟรชกล่องข้อความ"
               class="w-9 h-9 rounded-lg text-slate-600 hover:bg-slate-100 hover:text-slate-900 flex items-center justify-center transition-colors cursor-pointer">
                <svg class="w-5 h-5 stroke-current" fill="none" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                </svg>
            </button>
        </div>

        <!-- Bottom Rail Controls -->
        <div class="flex flex-col items-center gap-2 w-full px-1.5">
            <button type="button" onclick="openSimModal()" title="ทดสอบรับแชทโซเชียล / Delivery"
               class="w-9 h-9 rounded-lg text-slate-600 hover:bg-slate-100 hover:text-slate-900 flex items-center justify-center transition-colors cursor-pointer">
                <svg class="w-5 h-5 stroke-current" fill="none" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 3h6m-5 0v5.5L5.2 17.6A2 2 0 007 20.5h10a2 2 0 001.8-2.9L14 8.5V3" />
                </svg>
            </button>
            <button type="button" onclick="toggleGlobalAiSwitch()" title="สลับเปิด/ปิด AI ตอบแชทอัตโนมัติ"
               class="w-9 h-9 rounded-lg text-slate-600 hover:bg-slate-100 hover:text-slate-900 flex items-center justify-center transition-colors cursor-pointer">
                <svg class="w-5 h-5 stroke-current" fill="none" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9.75 3v2.25M14.25 3v2.25M4.5 9.75h15a1.5 1.5 0 011.5 1.5v6a3 3 0 01-3 3H6a3 3 0 01-3-3v-6a1.5 1.5 0 011.5-1.5z" />
                    <circle cx="9.5" cy="14" r="1" fill="currentColor" stroke="none"/>
                    <circle cx="14.5" cy="14" r="1" fill="currentColor" stroke="none"/>
                </svg>
            </button>
        </div>
    </aside>

    <!-- RIGHT WORKSPACE AREA -->
    <div class="flex-1 min-w-0 flex flex-col overflow-hidden bg-gradient-to-br from-[#EDF2F7] via-[#F2F5F9] to-[#E9EEF5] p-2.5 sm:p-4 lg:px-5 lg:py-3.5 gap-3">

        <!-- TOP WORKSPACE TITLE BAR (Matches Image 1 & 3 Header) -->
        <header class="flex flex-col md:flex-row md:items-center justify-between gap-2.5 shrink-0 px-0.5">
            <div class="min-w-0">
                <h1 class="text-[19px] sm:text-[21px] font-black text-slate-900 tracking-tight leading-tight">กล่องข้อความ</h1>
                <p class="text-[11.5px] text-slate-600 font-medium truncate mt-0.5">
                    ศูนย์รวมตอบแชททุกแพลตฟอร์ม (Omnichannel Inbox) · ตอบกลับข้อความ ตั้งค่าระบบอัตโนมัติ และส่งบิลเข้าครัว
                </p>
            </div>

            <!-- Right Controls (Meta Business Suite Neutral Pills + Single-Color Icons) -->
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <button type="button" onclick="openIntegrationHubModal()"
                    class="px-3 py-1.5 rounded-lg bg-[#1877F2] hover:bg-[#1565D8] text-white shadow-2xs text-xs font-extrabold inline-flex items-center gap-1.5 cursor-pointer transition-colors whitespace-nowrap">
                    <svg class="w-4 h-4 stroke-current" fill="none" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1" />
                    </svg>
                    <span>เชื่อมต่อโซเชียล (OAuth)</span>
                </button>

                <button type="button" onclick="openSimModal()"
                    class="px-3 py-1.5 rounded-lg bg-white hover:bg-slate-50 text-slate-800 border border-slate-200/90 shadow-2xs text-xs font-bold inline-flex items-center gap-1.5 cursor-pointer transition-colors whitespace-nowrap">
                    <svg class="w-4 h-4 stroke-current text-slate-700" fill="none" stroke-width="1.9" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 3h6m-5 0v5.5L5.2 17.6A2 2 0 007 20.5h10a2 2 0 001.8-2.9L14 8.5V3" />
                    </svg>
                    <span>ทดสอบรับแชทโซเชียล / Delivery</span>
                </button>

                <button type="button" onclick="toggleGlobalAiSwitch()" id="omni-ai-switch-btn"
                    class="px-3 py-1.5 rounded-lg text-xs font-bold border shadow-2xs inline-flex items-center gap-1.5 cursor-pointer transition-colors whitespace-nowrap {{ ($aiAutoReplyEnabled ?? true) ? 'bg-[#EBF5FF] text-[#0A66C2] border-[#BDDDFC]' : 'bg-white text-slate-600 border-slate-200' }}">
                    <svg class="w-4 h-4 stroke-current shrink-0" fill="none" stroke-width="1.9" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.75 3v2.25M14.25 3v2.25M4.5 9.75h15a1.5 1.5 0 011.5 1.5v6a3 3 0 01-3 3H6a3 3 0 01-3-3v-6a1.5 1.5 0 011.5-1.5z" />
                    </svg>
                    <span id="omni-ai-switch-label">{{ ($aiAutoReplyEnabled ?? true) ? 'AI ตอบอัตโนมัติ: เปิด' : 'AI ตอบอัตโนมัติ: ปิด' }}</span>
                </button>

                <a href="{{ route('pos.kitchen') }}"
                    class="px-3 py-1.5 rounded-lg bg-white hover:bg-slate-50 text-slate-700 border border-slate-200/90 shadow-2xs text-xs font-bold inline-flex items-center gap-1.5 transition-colors whitespace-nowrap">
                    <svg class="w-3.5 h-3.5 stroke-current" fill="none" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                    </svg>
                    <span>จอครัว KDS</span>
                </a>
            </div>
        </header>

        <!-- MAIN ROUNDED WHITE WORKSPACE CARD (Matches Image 1 & 3 Card Container) -->
        <div class="flex-1 min-h-0 bg-white rounded-xl border border-slate-200/90 shadow-xs flex flex-col overflow-hidden">

            <!-- FULL-WIDTH TOP PLATFORM TABS BAR (Matches Image 3 with Monochrome Single-Color Icons) -->
            <div id="omni-platform-tabs" class="px-3 sm:px-4 py-2 border-b border-slate-200 bg-white flex items-center gap-1 overflow-x-auto no-scrollbar shrink-0">
                @php
                    $platActiveClsMap = [
                        'all' => 'bg-[#0A66C2] text-white shadow-xs',
                        'web' => 'bg-[#E50914] text-white shadow-xs',
                        'line' => 'bg-[#06C755] text-white shadow-xs',
                        'facebook' => 'bg-[#1877F2] text-white shadow-xs',
                        'instagram' => 'bg-gradient-to-r from-[#D62976] via-[#C13584] to-[#962FBF] text-white shadow-xs',
                        'tiktok' => 'bg-[#111827] text-white shadow-xs',
                        'grabfood' => 'bg-[#00B14F] text-white shadow-xs',
                        'shopeefood' => 'bg-[#EE4D2D] text-white shadow-xs',
                        'lineman' => 'bg-[#00B900] text-white shadow-xs',
                    ];
                @endphp
                @foreach($platTabs as $pt)
                    @php
                        $cnt = (int) ($channelCounts[$pt['key']] ?? 0);
                        $unr = (int) ($channelUnread[$pt['key']] ?? 0);
                        $isTabActive = ($selectedChannel ?? 'all') === $pt['key'];
                        $actBgCls = $platActiveClsMap[$pt['key']] ?? 'bg-[#0A66C2] text-white shadow-xs';
                    @endphp
                    <button type="button" data-plat="{{ $pt['key'] }}" onclick="selectOmniPlatformTab('{{ $pt['key'] }}')"
                        class="omni-plat-tab shrink-0 px-3.5 py-1.5 rounded-xl text-[12px] font-bold transition-all cursor-pointer inline-flex items-center gap-1.5 whitespace-nowrap {{ $isTabActive ? $actBgCls : 'text-slate-700 hover:bg-slate-100' }}">
                        {!! $channelIconSvg($pt['key'], 'w-4 h-4') !!}
                        <span>{{ $pt['label'] }}</span>
                        @if($unr > 0 && $pt['key'] !== 'all')
                            <span class="px-1.5 py-0.2 rounded-full bg-[#B91C1C] text-white text-[10px] font-extrabold leading-tight">{{ $unr > 9 ? '9+' : $unr }}</span>
                        @else
                            <span class="omni-plat-count px-1.5 py-0.2 rounded-full text-[10.5px] font-semibold {{ $isTabActive ? 'bg-white/25 text-white' : 'bg-slate-100 text-slate-500' }}">{{ $cnt }}</span>
                        @endif
                    </button>
                @endforeach
            </div>

            <!-- 3-COLUMN INBOX BODY -->
            <div class="flex-1 min-h-0 flex overflow-hidden">

                <!-- COLUMN 1: THREAD SEARCH, FILTERS & INBOX LIST -->
                <aside class="w-full md:w-[320px] xl:w-[350px] bg-white border-r border-slate-200 flex flex-col min-h-0 shrink-0">
                    <!-- Search & Quick Filter Pills (Image 1 Layout) -->
                    <div class="p-3 border-b border-slate-200/80 space-y-2 shrink-0">
                        <div class="flex items-center gap-2">
                            <div class="relative flex-1 min-w-0">
                                <svg class="w-3.5 h-3.5 text-slate-400 stroke-current absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke-width="2" viewBox="0 0 24 24">
                                    <circle cx="11" cy="11" r="7"/>
                                    <path stroke-linecap="round" d="M20 20l-3.5-3.5"/>
                                </svg>
                                <input type="text" id="omni-search-input" oninput="filterOmniThreads()"
                                    placeholder="ค้นหาชื่อ, คิว, แพลตฟอร์ม..."
                                    class="w-full pl-8 pr-3 py-1.5 rounded-lg bg-[#F0F2F5] focus:bg-white border border-transparent focus:border-[#0A66C2] text-xs text-slate-800 placeholder-slate-500 focus:outline-none transition">
                            </div>
                            <button type="button" onclick="window.location.reload()"
                                class="px-2.5 py-1.5 rounded-lg bg-white hover:bg-slate-100 border border-slate-200 text-slate-700 text-[11.5px] font-bold inline-flex items-center gap-1 cursor-pointer shrink-0">
                                <svg class="w-3.5 h-3.5 stroke-current" fill="none" stroke-width="1.9" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M7 12h10m-7 6h4"/>
                                </svg>
                                <span>จัดการ</span>
                            </button>
                        </div>

                        <!-- Meta Quick Filter Chips -->
                        <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar">
                            <button type="button" data-qfilter="all" onclick="setOmniQuickFilter('all')"
                                class="omni-qfilter shrink-0 px-2.5 py-1 rounded-full text-[11px] font-semibold cursor-pointer transition bg-[#EBF5FF] text-[#0A66C2]">
                                ทั้งหมด
                            </button>
                            <button type="button" data-qfilter="unread" onclick="setOmniQuickFilter('unread')"
                                class="omni-qfilter shrink-0 px-2.5 py-1 rounded-full text-[11px] font-semibold cursor-pointer transition bg-[#F0F2F5] text-slate-700 hover:bg-slate-200">
                                ยังไม่ได้อ่าน
                            </button>
                            <button type="button" data-qfilter="has_order" onclick="setOmniQuickFilter('has_order')"
                                class="omni-qfilter shrink-0 px-2.5 py-1 rounded-full text-[11px] font-semibold cursor-pointer transition bg-[#F0F2F5] text-slate-700 hover:bg-slate-200">
                                มีออเดอร์แล้ว
                            </button>
                            <button type="button" data-qfilter="delivery" onclick="setOmniQuickFilter('delivery')"
                                class="omni-qfilter shrink-0 px-2.5 py-1 rounded-full text-[11px] font-semibold cursor-pointer transition bg-[#F0F2F5] text-slate-700 hover:bg-slate-200">
                                Delivery ภายนอก
                            </button>
                        </div>
                    </div>

                    <!-- Conversations List -->
                    <div id="omni-threads-list" class="flex-1 overflow-y-auto divide-y divide-slate-100">
                        @forelse($threads as $th)
                            @php
                                $cMeta = $th['channel_meta'];
                                $isSelected = ($activeThread['thread_key'] ?? '') === $th['thread_key'];
                                $hasUnread = (int) ($th['unread_count'] ?? 0) > 0;
                                $hasOrder = !empty($th['order_no']);
                            @endphp
                            <button type="button"
                                onclick="loadOmniThread('{{ $th['thread_key'] }}')"
                                data-thread-key="{{ $th['thread_key'] }}"
                                data-channel="{{ $th['channel'] }}"
                                data-unread="{{ $hasUnread ? '1' : '0' }}"
                                data-has-order="{{ $hasOrder ? '1' : '0' }}"
                                data-search="{{ mb_strtolower(($th['customer_name'] ?? '') . ' ' . ($th['queue_number'] ?? '') . ' ' . ($th['external_order_id'] ?? '') . ' ' . ($cMeta['label'] ?? '') . ' ' . ($th['last_message'] ?? ''), 'UTF-8') }}"
                                class="omni-thread-row w-full text-left px-3.5 py-3 hover:bg-slate-50 transition-all flex items-start gap-3 cursor-pointer {{ $isSelected ? 'bg-[#EBF5FF]/70 border-r-[3px] border-r-[#0A66C2]' : '' }}">

                                <!-- Round Avatar + Brand Rounded-Square App Icon -->
                                <div class="relative shrink-0 mt-0.5">
                                    <div class="w-10 h-10 rounded-full bg-slate-200 text-slate-700 flex items-center justify-center font-bold text-sm">
                                        {{ mb_substr($th['customer_name'] ?: 'ล', 0, 1) }}
                                    </div>
                                    <span class="absolute -bottom-0.5 -right-0.5 ring-2 ring-white rounded-[6px]" title="มาจาก {{ $cMeta['label'] }}">
                                        {!! $channelBrandTile($th['channel'], 'w-[18px] h-[18px] rounded-[5px]', 'w-3 h-3') !!}
                                    </span>
                                </div>

                                <div class="flex-1 min-w-0">
                                    <!-- Top Row: Customer Name + Time -->
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="omni-row-name text-[13px] font-bold text-slate-900 truncate">{{ $th['customer_name'] }}</span>
                                        <span class="text-[11px] text-slate-400 font-medium tabular-nums shrink-0">{{ $th['time_hm'] }}</span>
                                    </div>

                                    <!-- Middle Row: Last Message Preview + Unread Dot -->
                                    <div class="flex items-center justify-between gap-2 mt-0.5">
                                        <p class="text-[12px] {{ $hasUnread ? 'font-bold text-slate-900' : 'text-slate-600' }} truncate">
                                            @if(($th['last_message_sender'] ?? '') === 'shop')
                                                <span class="text-slate-500 font-medium">คุณ: </span>
                                            @endif
                                            <span>{{ $th['last_message'] }}</span>
                                        </p>
                                        @if($hasUnread)
                                            <span class="px-1.5 py-0.2 rounded-full bg-[#0A66C2] text-white text-[10px] font-bold shrink-0">{{ $th['unread_count'] }}</span>
                                        @endif
                                    </div>

                                    <!-- Bottom Row: Brand App Icon + Origin Platform Name + Queue Pill -->
                                    <div class="flex items-center flex-wrap gap-1 mt-1.5">
                                        <span class="inline-flex items-center gap-1.5 pl-1 pr-2 py-0.5 rounded-md bg-[#F0F2F5] text-slate-800 text-[10.5px] font-bold">
                                            {!! $channelBrandTile($th['channel'], 'w-4 h-4 rounded-[4px]', 'w-2.5 h-2.5') !!}
                                            <span>มาจาก {{ $cMeta['label'] }}</span>
                                        </span>
                                        @if(!empty($th['queue_number']))
                                            <span class="px-1.5 py-0.5 rounded bg-slate-800 text-white text-[10px] font-bold">คิว {{ $th['queue_number'] }}</span>
                                        @endif
                                        @if(!empty($th['external_order_id']))
                                            <span class="px-1.5 py-0.5 rounded bg-slate-100 border border-slate-200 text-slate-700 text-[10px] font-bold">#{{ $th['external_order_id'] }}</span>
                                        @endif
                                    </div>
                                </div>
                            </button>
                        @empty
                            <div class="p-10 text-center text-xs text-slate-400">
                                ยังไม่มีแชทเข้ามา กดปุ่ม "ทดสอบรับแชทโซเชียล / Delivery" ด้านบนเพื่อทดลองได้ทันที
                            </div>
                        @endforelse
                        <div id="omni-threads-empty-filtered" class="hidden p-10 text-center text-xs text-slate-400">
                            ยังไม่มีข้อความในแพลตฟอร์มหรือตัวกรองนี้
                        </div>
                    </div>
                </aside>

                <!-- COLUMN 2: CONVERSATION STREAM & META COMPOSER -->
                <main class="flex-1 flex flex-col bg-white min-w-0">
                    <!-- Active Conversation Header -->
                    <div class="bg-white px-5 py-2.5 border-b border-slate-200 flex items-center justify-between gap-3 shrink-0">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-9 h-9 rounded-full bg-slate-200 text-slate-700 font-bold text-xs flex items-center justify-center shrink-0" id="omni-active-avatar">
                                {{ $activeThread ? mb_substr($activeThread['customer_name'] ?: 'ล', 0, 1) : 'ล' }}
                            </div>
                            <div class="min-w-0">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <h2 id="omni-active-customer-name" class="text-[14px] font-bold text-slate-900 truncate">
                                        {{ $activeThread['customer_name'] ?? 'เลือกห้องสนทนา' }}
                                    </h2>
                                    <span id="omni-active-source-badge" class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#F0F2F5] text-slate-700 border border-slate-200/80 shrink-0">
                                        {!! $channelIconSvg($activeThread['channel'] ?? 'web', 'w-3.5 h-3.5') !!}
                                        <span>มาจาก: {{ $actMeta['label'] }}</span>
                                    </span>
                                </div>
                                <div id="omni-active-sub" class="text-[11px] text-slate-500 font-mono truncate">
                                    {{ $activeThread['order_no'] ?? $activeThread['thread_key'] ?? '' }}
                                </div>
                            </div>
                        </div>

                        <!-- Right Action Icons (Single-Color Monochrome Meta Toolbar) -->
                        <div class="flex items-center gap-1 shrink-0">
                            <span id="omni-dispatch-status" class="text-[11px] font-semibold text-slate-500 hidden sm:inline mr-1"></span>
                            <button type="button" onclick="loadOmniThread(currentOmniThreadKey)" title="รีเฟรชแชทนี้"
                                class="w-8 h-8 rounded-lg hover:bg-slate-100 text-slate-600 flex items-center justify-center cursor-pointer transition-colors">
                                <svg class="w-4 h-4 stroke-current" fill="none" stroke-width="1.9" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                                </svg>
                            </button>
                            <button type="button" onclick="suggestAiDraftForActive()" title="ให้ AI ช่วยร่างคำตอบ"
                                class="w-8 h-8 rounded-lg hover:bg-slate-100 text-slate-600 flex items-center justify-center cursor-pointer transition-colors">
                                <svg class="w-4 h-4 stroke-current" fill="none" stroke-width="1.9" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 3l1.8 4.2L18 9l-4.2 1.8L12 15l-1.8-4.2L6 9l4.2-1.8L12 3z"/>
                                </svg>
                            </button>
                        </div>
                    </div>

                    <!-- Messages Stream -->
                    <div id="omni-messages-stream" class="flex-1 overflow-y-auto px-5 py-4 space-y-3 bg-white">
                        @foreach($messages as $msg)
                            @if($msg->sender === 'shop')
                                <div class="flex flex-col items-end">
                                    <div class="max-w-[75%] bg-[#0084FF] text-white rounded-2xl px-4 py-2.5 text-[13px] leading-relaxed shadow-2xs">
                                        <div class="whitespace-pre-line">{{ $msg->message }}</div>
                                        @if($msg->image_url)
                                            <img src="{{ $msg->image_url }}" alt="img" class="mt-2 rounded-xl max-h-52 object-cover">
                                        @endif
                                    </div>
                                    <span class="text-[10.5px] text-slate-400 mt-1 px-1">
                                        ส่งโดย ร้านหม่าล่าสตรีท · {{ $msg->created_at ? $msg->created_at->timezone('Asia/Bangkok')->format('H:i') : '' }}
                                    </span>
                                </div>
                            @else
                                <div class="flex items-end gap-2">
                                    <div class="w-7 h-7 rounded-full bg-slate-200 text-slate-700 font-bold text-[11px] flex items-center justify-center shrink-0 mb-4">
                                        {{ mb_substr($msg->customer_name ?: 'ล', 0, 1) }}
                                    </div>
                                    <div class="flex flex-col items-start max-w-[75%]">
                                        <div class="bg-[#F0F2F5] text-slate-900 rounded-2xl px-4 py-2.5 text-[13px] leading-relaxed">
                                            <div class="whitespace-pre-line">{{ $msg->message }}</div>
                                            @if($msg->image_url)
                                                <img src="{{ $msg->image_url }}" alt="img" class="mt-2 rounded-xl max-h-52 object-cover">
                                            @endif
                                        </div>
                                        <span class="text-[10.5px] text-slate-400 mt-1 px-1">
                                            {{ $msg->customer_name ?: 'ลูกค้า' }} · {{ $msg->created_at ? $msg->created_at->timezone('Asia/Bangkok')->format('H:i') : '' }}
                                        </span>
                                    </div>
                                </div>
                            @endif
                        @endforeach
                    </div>

                    <!-- Suggested Reply & Composer Box (Meta Business Suite Bottom Style) -->
                    <div class="bg-white border-t border-slate-200 px-4 pt-2.5 pb-3 space-y-2 shrink-0">
                        <div class="flex items-center justify-between gap-2 flex-wrap">
                            <span class="text-[11px] font-semibold text-slate-500">ข้อความตอบกลับที่แนะนำ · คลิกเพื่อแทรก</span>
                            <button type="button" onclick="suggestAiDraftForActive()" id="btn-omni-ai-draft"
                                class="px-2.5 py-1 rounded-lg bg-[#EBF5FF] hover:bg-[#DCEEFF] text-[#0A66C2] text-[11px] font-bold inline-flex items-center gap-1 cursor-pointer transition-colors">
                                <svg class="w-3.5 h-3.5 stroke-current" fill="none" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 3l1.8 4.2L18 9l-4.2 1.8L12 15l-1.8-4.2L6 9l4.2-1.8L12 3z"/>
                                </svg>
                                <span>ให้ AI ช่วยร่างคำตอบ</span>
                            </button>
                        </div>

                        <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar">
                            <button type="button" onclick="fillReplyPreset('สวัสดีครับ ทางร้านกำลังย่างให้ใหม่อยู่นะครับ')"
                                class="shrink-0 px-2.5 py-1 rounded-lg bg-[#F0F2F5] hover:bg-slate-200 text-slate-700 text-[11.5px] font-medium cursor-pointer transition-colors">
                                กำลังย่างให้ครับ
                            </button>
                            <button type="button" onclick="fillReplyPreset('ทำเสร็จพร้อมรับ / รอไรเดอร์มารับแล้วครับ')"
                                class="shrink-0 px-2.5 py-1 rounded-lg bg-[#F0F2F5] hover:bg-slate-200 text-slate-700 text-[11.5px] font-medium cursor-pointer transition-colors">
                                เสร็จพร้อมรับแล้ว
                            </button>
                            <button type="button" onclick="fillReplyPreset('สวัสดีครับ รับออเดอร์เรียบร้อยแล้วครับ')"
                                class="shrink-0 px-2.5 py-1 rounded-lg bg-[#F0F2F5] hover:bg-slate-200 text-slate-700 text-[11.5px] font-medium cursor-pointer transition-colors">
                                รับออเดอร์เรียบร้อยครับ
                            </button>
                        </div>

                        <form onsubmit="submitOmniReply(event)" class="rounded-2xl border border-slate-300 bg-white px-3 py-1.5 flex items-center gap-2 focus-within:border-[#0A66C2] focus-within:ring-2 focus-within:ring-[#0A66C2]/15 transition">
                            <div class="w-7 h-7 rounded-full bg-slate-900 text-white text-[10px] font-black flex items-center justify-center shrink-0">MS</div>
                            <input type="text" id="omni-reply-input" placeholder="ตอบกลับข้อความใน {{ $actMeta['label'] }}..."
                                class="flex-1 py-1.5 bg-transparent text-[13px] font-medium text-slate-900 placeholder-slate-400 focus:outline-none">
                            <button type="submit" id="btn-omni-send"
                                class="px-3.5 py-1.5 rounded-xl bg-[#0084FF] hover:bg-[#0073E6] text-white text-xs font-bold inline-flex items-center gap-1.5 cursor-pointer transition-colors shrink-0">
                                <span>ส่งข้อความ</span>
                                <svg class="w-3.5 h-3.5 fill-current" viewBox="0 0 24 24">
                                    <path d="M2.01 21L23 12 2.01 3 2 10l15 2-15 2z"/>
                                </svg>
                            </button>
                        </form>
                    </div>
                </main>

                <!-- COLUMN 3: PANCAKE-STYLE 2-TAB ORDER CREATION & CUSTOMER INFO PANEL -->
                <aside class="hidden lg:flex w-[320px] xl:w-[345px] bg-white border-l border-slate-200 flex-col min-h-0 shrink-0">
                    <!-- Top 2 Tabs: ข้อมูล | สร้างคำสั่งซื้อ -->
                    <div class="grid grid-cols-2 border-b border-slate-200 bg-white shrink-0">
                        <button type="button" id="omni-rtab-info" onclick="switchRightPanelTab('info')"
                            class="py-2.5 text-[12.5px] font-bold text-slate-500 hover:text-slate-800 border-b-2 border-transparent transition cursor-pointer">
                            ข้อมูล
                        </button>
                        <button type="button" id="omni-rtab-order" onclick="switchRightPanelTab('order')"
                            class="py-2.5 text-[12.5px] font-bold text-[#0A66C2] border-b-2 border-[#0A66C2] transition cursor-pointer">
                            สร้างคำสั่งซื้อ
                        </button>
                    </div>

                    <!-- TAB 1: ข้อมูล (Customer Profile & Active Order Card) -->
                    <div id="omni-rpnl-info" class="hidden flex-col flex-1 overflow-y-auto divide-y divide-slate-200/80">
                        <div class="p-4 flex items-center gap-3">
                            <div class="w-11 h-11 rounded-full bg-slate-200 text-slate-700 font-bold text-base flex items-center justify-center shrink-0" id="omni-right-avatar">
                                {{ $activeThread ? mb_substr($activeThread['customer_name'] ?: 'ล', 0, 1) : 'ล' }}
                            </div>
                            <div class="min-w-0">
                                <h3 id="omni-right-customer-name" class="text-[14px] font-bold text-slate-900 truncate">
                                    {{ $activeThread['customer_name'] ?? 'เลือกลูกค้า' }}
                                </h3>
                                <div id="omni-right-channel-label" class="text-[11.5px] text-slate-500 truncate">
                                    มาจาก {{ $actMeta['label'] }}
                                </div>
                            </div>
                        </div>

                        <div class="p-4 space-y-2.5 text-xs">
                            <h4 class="text-[13px] font-bold text-slate-900">เกี่ยวกับ</h4>
                            <div class="flex items-center gap-2 text-slate-600">
                                {!! $channelIconSvg($activeThread['channel'] ?? 'web', 'w-4 h-4 text-slate-500') !!}
                                <span>ช่องทาง: <strong id="omni-about-channel" class="text-slate-800">{{ $actMeta['label'] }}</strong></span>
                            </div>
                            <div class="flex items-center gap-2 text-slate-600">
                                <svg class="w-4 h-4 text-slate-500 stroke-current shrink-0" fill="none" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                                </svg>
                                <span id="omni-about-phone" class="truncate">{{ $activeThread['customer_phone'] ?? ($activeThread['ip_address'] ?? 'ไม่ได้ระบุเบอร์/IP') }}</span>
                            </div>
                        </div>

                        <div class="p-4 space-y-3">
                            <h4 class="text-[13px] font-bold text-slate-900">สถานะคำสั่งซื้อ</h4>
                            <div id="omni-order-card" class="p-3 rounded-xl bg-[#F8FAFC] border border-slate-200 text-xs space-y-2">
                                @if($activeOrder)
                                    <div class="flex items-center justify-between">
                                        <span class="px-2 py-0.5 rounded bg-slate-900 text-white font-bold">คิว {{ $activeOrder->queue_number }}</span>
                                        <span class="font-bold text-[#0A66C2]">฿{{ number_format($activeOrder->total_amount, 2) }}</span>
                                    </div>
                                    <div class="text-[11px] text-slate-600">สถานะ: <strong>{{ $activeOrder->status }}</strong></div>
                                    <div class="space-y-1 pt-1 border-t border-slate-200">
                                        @foreach($activeOrder->items as $it)
                                            <div class="flex justify-between"><span>{{ $it->product_name }}</span><span class="font-bold">x{{ $it->quantity_sticks }}</span></div>
                                        @endforeach
                                    </div>
                                @else
                                    <div class="text-slate-500">แชทนี้ยังไม่ได้ผูกออเดอร์ สามารถสร้างคำสั่งซื้อส่งเข้าจอครัวได้ที่แท็บ "สร้างคำสั่งซื้อ"</div>
                                @endif
                            </div>
                        </div>
                    </div>

                    <!-- TAB 2: สร้างคำสั่งซื้อ (1:1 Image 1 Layout) -->
                    <div id="omni-rpnl-order" class="flex-1 flex flex-col min-h-0">
                        <div class="flex-1 overflow-y-auto divide-y divide-slate-200/80">
                            <!-- 1. ลูกค้า -->
                            <div class="p-3.5 space-y-2">
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center gap-1.5 text-[12.5px] font-bold text-slate-900">
                                        <svg class="w-4 h-4 text-slate-700 stroke-current" fill="none" stroke-width="1.8" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                        </svg>
                                        <span>ลูกค้า</span>
                                    </div>
                                    <span id="ord-channel-pill" class="text-[10.5px] font-bold text-[#0A66C2] bg-[#EBF5FF] px-2 py-0.5 rounded">{{ $actMeta['label'] }}</span>
                                </div>

                                <div class="grid grid-cols-2 gap-1.5">
                                    <input type="text" id="ord-cust-name" value="{{ $activeThread['customer_name'] ?? '' }}" placeholder="ชื่อลูกค้า"
                                        class="w-full px-2.5 py-1.5 rounded-lg bg-[#F0F2F5] focus:bg-white border border-transparent focus:border-[#0A66C2] text-xs font-semibold text-slate-900 focus:outline-none">
                                    <input type="text" id="ord-cust-phone" value="{{ $activeThread['customer_phone'] ?? '' }}" placeholder="เบอร์โทร"
                                        class="w-full px-2.5 py-1.5 rounded-lg bg-[#F0F2F5] focus:bg-white border border-transparent focus:border-[#0A66C2] text-xs font-semibold text-slate-900 focus:outline-none">
                                </div>
                                <input type="text" id="ord-cust-address" placeholder="ที่อยู่จัดส่ง / เลขโต๊ะ / หมายเหตุเพิ่มเติม..."
                                    class="w-full px-2.5 py-1.5 rounded-lg bg-[#F0F2F5] focus:bg-white border border-transparent focus:border-[#0A66C2] text-xs text-slate-800 focus:outline-none">
                            </div>

                            <!-- 2. สินค้า -->
                            <div class="p-3.5 space-y-2.5">
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center gap-1.5 text-[12.5px] font-bold text-slate-900">
                                        <svg class="w-4 h-4 text-slate-700 stroke-current" fill="none" stroke-width="1.8" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/>
                                        </svg>
                                        <span>สินค้า</span>
                                    </div>
                                    <span class="text-[11px] font-bold text-[#0A66C2]">คลังหน้าร้าน &rsaquo;</span>
                                </div>

                                <!-- Table Header + Rows -->
                                <div class="border border-slate-200 rounded-xl overflow-hidden bg-white">
                                    <div class="grid grid-cols-12 bg-[#F8FAFC] border-b border-slate-200 px-2.5 py-1.5 text-[10.5px] font-bold text-slate-600">
                                        <span class="col-span-5">สินค้า</span>
                                        <span class="col-span-2 text-center">จำนวน :<span id="ord-total-qty">0</span></span>
                                        <span class="col-span-2 text-right">ราคา</span>
                                        <span class="col-span-3 text-right">ราคาทั้งหมด</span>
                                    </div>
                                    <div id="omni-chat-cart" class="divide-y divide-slate-100 text-xs">
                                        <div class="p-3 text-center text-[11px] text-slate-400">ยังไม่มีสินค้า — ค้นหาหรือเลือกเมนูด้านล่าง</div>
                                    </div>
                                </div>

                                <!-- Search Product + 2/3 Column Toggle + Quick Add Button -->
                                <div class="flex items-center gap-1.5">
                                    <div class="relative flex-1 min-w-0">
                                        <svg class="w-3.5 h-3.5 text-slate-400 stroke-current absolute left-2.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke-width="2" viewBox="0 0 24 24">
                                            <circle cx="11" cy="11" r="7"/>
                                            <path stroke-linecap="round" d="M20 20l-3.5-3.5"/>
                                        </svg>
                                        <input type="text" id="ord-prod-search" oninput="filterOrderProductPicker(this.value)" placeholder="ค้นหาสินค้า..."
                                            class="w-full pl-8 pr-2.5 py-1.5 rounded-lg bg-[#F0F2F5] focus:bg-white border border-transparent focus:border-[#0A66C2] text-xs text-slate-800 focus:outline-none">
                                    </div>

                                    <!-- 2 / 3 Columns Toggle Pill (Matches Image 4) -->
                                    <div class="inline-flex items-center bg-slate-100 rounded-full p-0.5 border border-slate-200/90 shrink-0">
                                        <button type="button" id="btn-ord-cols-2" onclick="setOrderPickerCols(2)" title="แสดง 2 รายการต่อแถว"
                                            class="px-2 py-1 rounded-full text-[10.5px] font-extrabold flex items-center gap-1 transition-all bg-[#E50914] text-white shadow-2xs cursor-pointer">
                                            <svg class="w-3 h-3 fill-current" viewBox="0 0 16 16">
                                                <rect x="2" y="4" width="4.5" height="8" rx="1"/>
                                                <rect x="9.5" y="4" width="4.5" height="8" rx="1"/>
                                            </svg>
                                            <span>2</span>
                                        </button>
                                        <button type="button" id="btn-ord-cols-3" onclick="setOrderPickerCols(3)" title="แสดง 3 รายการต่อแถว"
                                            class="px-2 py-1 rounded-full text-[10.5px] font-extrabold flex items-center gap-1 transition-all text-slate-500 hover:text-slate-800 cursor-pointer">
                                            <svg class="w-3 h-3 fill-current" viewBox="0 0 18 16">
                                                <rect x="1.5" y="4" width="3.5" height="8" rx="1"/>
                                                <rect x="7.2" y="4" width="3.5" height="8" rx="1"/>
                                                <rect x="12.9" y="4" width="3.5" height="8" rx="1"/>
                                            </svg>
                                            <span>3</span>
                                        </button>
                                    </div>

                                    <button type="button" onclick="document.getElementById('ord-prod-picker')?.classList.toggle('hidden')" title="แสดง/ซ่อนรายการสินค้า"
                                        class="w-7 h-7 rounded-lg bg-[#0A66C2] hover:bg-[#0052A3] text-white font-bold text-sm flex items-center justify-center shrink-0 cursor-pointer transition-colors">
                                        +
                                    </button>
                                </div>

                                <!-- Product Pills Grid (Matches Image 2 Rounded Image Pills, Products Only) -->
                                <div id="ord-prod-picker" class="grid grid-cols-2 gap-1.5 max-h-44 overflow-y-auto pt-0.5 pr-0.5">
                                    @foreach(($activeProducts ?? collect()) as $prod)
                                        <button type="button" data-pname="{{ mb_strtolower($prod->name, 'UTF-8') }}"
                                            onclick="addChatOrderItem({{ $prod->id }}, '{{ addslashes($prod->name) }}', {{ (float) $prod->price_per_stick }})"
                                            class="ord-pick-btn w-full min-w-0 px-2 py-1.5 rounded-full bg-white hover:bg-[#EBF5FF] border border-slate-200/90 shadow-2xs flex items-center gap-1.5 text-left cursor-pointer transition-all group">
                                            @if(!empty($prod->image_url))
                                                <img src="{{ $prod->image_url }}" alt="{{ $prod->name }}" class="w-6 h-6 rounded-full object-cover bg-slate-100 shrink-0 border border-slate-200/60">
                                            @else
                                                <span class="w-6 h-6 rounded-full bg-slate-100 text-slate-500 flex items-center justify-center shrink-0">
                                                    <svg class="w-3.5 h-3.5 stroke-current" fill="none" stroke-width="1.8" viewBox="0 0 24 24">
                                                        <circle cx="12" cy="12" r="7"/>
                                                        <path stroke-linecap="round" d="M12 9v6M9 12h6"/>
                                                    </svg>
                                                </span>
                                            @endif
                                            <span class="text-[11px] font-bold text-slate-900 group-hover:text-[#0A66C2] truncate flex-1">{{ $prod->name }}</span>
                                        </button>
                                    @endforeach
                                </div>
                            </div>

                            <!-- 3. การชำระเงิน -->
                            <div class="p-3.5 space-y-2.5 text-xs">
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center gap-1.5 text-[12.5px] font-bold text-slate-900">
                                        <svg class="w-4 h-4 text-slate-700 stroke-current" fill="none" stroke-width="1.8" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 7a2 2 0 012-2h14a2 2 0 012 2v10a2 2 0 01-2 2H5a2 2 0 01-2-2V7z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 12h4"/>
                                        </svg>
                                        <span>การชำระเงิน</span>
                                    </div>
                                    <span class="text-[11px] font-bold text-[#0A66C2]">เงินสด / โอน &rsaquo;</span>
                                </div>

                                <div class="flex items-center gap-4 text-[11.5px] font-semibold text-slate-700">
                                    <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                        <input type="checkbox" id="ord-free-ship" onchange="recalcChatOrderSummary()" class="rounded border-slate-300 text-[#0A66C2]">
                                        <span>ฟรีค่าจัดส่ง</span>
                                    </label>
                                    <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                        <input type="checkbox" id="ord-is-transfer" class="rounded border-slate-300 text-[#0A66C2]">
                                        <span>โอนเงิน</span>
                                    </label>
                                </div>

                                <div class="space-y-1.5 text-[11.5px]">
                                    <div class="flex items-center justify-between text-slate-700">
                                        <span>ราคารวมการสั่งซื้อ</span>
                                        <span id="ord-subtotal" class="font-bold text-slate-900 tabular-nums">0 ฿</span>
                                    </div>
                                    <div class="flex items-center justify-between text-slate-700">
                                        <span>ค่าขนส่ง</span>
                                        <div class="flex items-center gap-1">
                                            <input type="number" id="ord-shipping" value="0" min="0" oninput="recalcChatOrderSummary()"
                                                class="w-20 px-2 py-1 rounded bg-[#F0F2F5] text-right font-semibold text-slate-900 focus:outline-none">
                                            <span>฿</span>
                                        </div>
                                    </div>
                                    <div class="flex items-center justify-between text-slate-700">
                                        <span>ส่วนลด</span>
                                        <div class="flex items-center gap-1">
                                            <input type="number" id="ord-discount" value="0" min="0" oninput="recalcChatOrderSummary()"
                                                class="w-20 px-2 py-1 rounded bg-[#F0F2F5] text-right font-semibold text-slate-900 focus:outline-none">
                                            <span>฿</span>
                                        </div>
                                    </div>
                                </div>

                                <div id="ord-grand-total" class="text-right text-[17px] font-black text-[#16A34A] tabular-nums pt-0.5">
                                    0.00 ฿
                                </div>
                            </div>
                        </div>

                        <!-- Bottom Sticky Action Buttons: รีเซ็ต | สร้างคำสั่งซื้อ -->
                        <div class="p-3 border-t border-slate-200 bg-white grid grid-cols-2 gap-2 shrink-0">
                            <button type="button" onclick="resetChatOrderForm()"
                                class="py-2 rounded-lg bg-[#F0F2F5] hover:bg-slate-200 text-slate-700 text-xs font-bold cursor-pointer transition-colors">
                                รีเซ็ต
                            </button>
                            <button type="button" onclick="submitCreateOrderFromChat()"
                                class="py-2 rounded-lg bg-[#0A66C2] hover:bg-[#0052A3] text-white text-xs font-bold cursor-pointer transition-colors">
                                สร้างคำสั่งซื้อ
                            </button>
                        </div>
                    </div>
                </aside>
            </div>
        </div>
    </div>

    <!-- SIMULATOR MODAL FOR TESTING MULTI-PLATFORM CHATS -->
    <div id="omni-sim-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-[1px] p-4"
         onclick="if(event.target === this) closeSimModal()">
        <div class="bg-white rounded-2xl max-w-md w-full p-5 shadow-2xl space-y-3 text-xs border border-slate-200">
            <div class="flex items-center justify-between">
                <h3 class="text-sm font-bold text-slate-900">ทดสอบรับข้อความเข้าจากแพลตฟอร์มต่างๆ</h3>
                <button type="button" onclick="closeSimModal()" class="w-7 h-7 rounded-full hover:bg-slate-100 text-slate-500 font-bold cursor-pointer flex items-center justify-center">✕</button>
            </div>
            <div class="relative">
                <label class="font-bold text-slate-700 block mb-1.5">เลือกแพลตฟอร์มที่มา</label>
                <input type="hidden" id="sim-channel" value="instagram">

                <!-- Trigger Pill (Matches Top Chip in Image 2) -->
                <button type="button" id="sim-channel-trigger" onclick="toggleSimChannelDropdown()"
                    class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 flex items-center justify-between gap-2 cursor-pointer transition">
                    <span id="sim-channel-pill" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-gradient-to-r from-[#D62976] via-[#C13584] to-[#962FBF] text-white text-[11.5px] font-bold shadow-2xs">
                        {!! $channelIconSvg('instagram', 'w-3.5 h-3.5') !!}
                        <span>Instagram (ไอจี)</span>
                    </span>
                    <svg class="w-4 h-4 text-slate-400 stroke-current shrink-0" fill="none" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>

                <!-- Custom Brand Card Dropdown (Matches Image 2 Card Stack) -->
                <div id="sim-channel-dropdown" class="hidden absolute left-0 right-0 top-full mt-1.5 z-50 bg-white rounded-2xl border border-slate-200 shadow-2xl p-2.5 space-y-2 max-h-[340px] overflow-y-auto">
                    @php
                        $simPlatforms = [
                            ['key' => 'instagram', 'name' => 'Instagram (ไอจี)', 'sub' => 'Instagram DM & Stories', 'cls' => 'bg-gradient-to-r from-[#D62976] via-[#C13584] to-[#962FBF]'],
                            ['key' => 'shopeefood', 'name' => 'ShopeeFood', 'sub' => 'แชท & ออเดอร์ ShopeeFood', 'cls' => 'bg-[#EE4D2D]'],
                            ['key' => 'grabfood', 'name' => 'GrabFood', 'sub' => 'แชท & ออเดอร์ GrabFood', 'cls' => 'bg-[#00B14F]'],
                            ['key' => 'lineman', 'name' => 'LINE MAN', 'sub' => 'แชท & ออเดอร์ LINE MAN', 'cls' => 'bg-[#00B900]'],
                            ['key' => 'line', 'name' => 'LINE OA', 'sub' => 'ข้อความ LINE Official', 'cls' => 'bg-[#06C755]'],
                            ['key' => 'facebook', 'name' => 'Facebook Page', 'sub' => 'Messenger & แฟนเพจร้าน', 'cls' => 'bg-[#1877F2]'],
                            ['key' => 'tiktok', 'name' => 'TikTok DM', 'sub' => 'ข้อความ TikTok วิดีโอสั้น', 'cls' => 'bg-[#111827]'],
                        ];
                    @endphp
                    @foreach($simPlatforms as $sp)
                        @php $isSelSim = $sp['key'] === 'instagram'; @endphp
                        <button type="button" data-sim-key="{{ $sp['key'] }}" data-sim-name="{{ $sp['name'] }}" data-sim-cls="{{ $sp['cls'] }}"
                            onclick="selectSimChannelOption('{{ $sp['key'] }}')"
                            class="sim-plat-card w-full px-3.5 py-2.5 rounded-xl {{ $sp['cls'] }} text-white flex items-center justify-between gap-3 shadow-xs hover:brightness-105 transition cursor-pointer text-left">
                            <div class="flex items-center gap-3 min-w-0">
                                <span class="w-8 h-8 rounded-lg bg-white/15 flex items-center justify-center shrink-0">
                                    {!! $channelIconSvg($sp['key'], 'w-4 h-4 text-white') !!}
                                </span>
                                <div class="min-w-0 leading-tight">
                                    <div class="text-[13px] font-extrabold truncate">{{ $sp['name'] }}</div>
                                    <div class="text-[11px] text-white/85 truncate mt-0.5">{{ $sp['sub'] }}</div>
                                </div>
                            </div>
                            <span class="sim-plat-check w-5 h-5 rounded-full bg-white text-slate-900 flex items-center justify-center shrink-0 shadow-2xs {{ $isSelSim ? '' : 'opacity-40' }}">
                                <svg class="w-3 h-3 stroke-current" fill="none" stroke-width="2.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                </svg>
                            </span>
                        </button>
                    @endforeach
                    <div class="pt-1.5 border-t border-slate-100 flex items-center justify-between gap-2 text-[11px]">
                        <span class="text-slate-500">กดเพื่อเลือกแพลตฟอร์มจำลอง</span>
                        <button type="button" onclick="closeSimChannelDropdown()" class="px-3 py-1.5 rounded-lg bg-[#0A66C2] text-white font-bold cursor-pointer">เสร็จสิ้น</button>
                    </div>
                </div>
            </div>
            <div>
                <label class="font-bold text-slate-700 block mb-1">ชื่อลูกค้า / ผู้ทัก</label>
                <input type="text" id="sim-name" value="คุณพลอย (IG)" class="w-full px-3 py-2 rounded-lg border border-slate-200 font-semibold">
            </div>
            <div>
                <label class="font-bold text-slate-700 block mb-1">เลขออเดอร์ (ถ้ามี เช่น SF-8821)</label>
                <input type="text" id="sim-ext-id" placeholder="SF-8821 (ไม่บังคับ)" class="w-full px-3 py-2 rounded-lg border border-slate-200 font-mono">
            </div>
            <div>
                <label class="font-bold text-slate-700 block mb-1">ข้อความจากลูกค้า</label>
                <textarea id="sim-message" rows="2" class="w-full px-3 py-2 rounded-lg border border-slate-200">สอบถามครับ ร้านเปิดกี่โมง และมีหมูสามชั้นเหลือไหมครับ</textarea>
            </div>
            <div class="flex justify-end gap-2 pt-1">
                <button type="button" onclick="closeSimModal()" class="px-4 py-2 rounded-lg bg-slate-100 text-slate-700 font-bold cursor-pointer">ยกเลิก</button>
                <button type="button" onclick="submitSimulatedChat()" class="px-4 py-2 rounded-lg bg-[#0A66C2] hover:bg-[#0052A3] text-white font-bold cursor-pointer">ส่งจำลองข้อความเข้า</button>
            </div>
        </div>
    </div>

    @include('pos.partials.omnichannel_connect_modal', [
        'integrationStatus' => $integrationStatus ?? [],
        'oauthReturnTo' => 'omnichannel',
    ])

    <script>
        const OMNI_CSRF = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        let currentOmniThreadKey = @json($activeThread['thread_key'] ?? '');
        let currentOmniChannel = @json($activeThread['channel'] ?? 'web');
        let currentOmniOrderNo = @json($activeThread['order_no'] ?? '');
        let currentOmniTabFilter = @json($selectedChannel ?? 'all');
        let currentOmniQuickFilter = 'all';
        let chatOrderCart = [];

        const CHANNEL_ICON_MAP = {
            web: '<svg class="w-3.5 h-3.5 stroke-current shrink-0" fill="none" stroke-width="1.9" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" stroke-linejoin="round" d="M3 12h18M12 3a14.5 14.5 0 014 9 14.5 14.5 0 01-4 9 14.5 14.5 0 01-4-9 14.5 14.5 0 014-9z"/></svg>',
            line: '<svg class="w-3.5 h-3.5 stroke-current shrink-0" fill="none" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 11.5c0 4.142-4.03 7.5-9 7.5a10.4 10.4 0 01-3.385-.556L4 20l1.19-3.168C4.434 15.656 4 14.132 4 12.5 4 8.358 8.03 5 13 5s8 3.358 8 6.5z"/></svg>',
            facebook: '<svg class="w-3.5 h-3.5 stroke-current shrink-0" fill="none" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3a9 9 0 00-9 9c0 2.55 1.06 4.85 2.76 6.49V21l2.7-1.48c1.1.3 2.29.48 3.54.48a9 9 0 100-18z"/></svg>',
            instagram: '<svg class="w-3.5 h-3.5 stroke-current shrink-0" fill="none" stroke-width="1.9" viewBox="0 0 24 24"><rect x="3.5" y="3.5" width="17" height="17" rx="5"/><circle cx="12" cy="12" r="3.75"/></svg>',
            tiktok: '<svg class="w-3.5 h-3.5 stroke-current shrink-0" fill="none" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14 4v11.5a3.5 3.5 0 11-3.5-3.5c.35 0 .7.05 1 .15V4h2.5c.7 2.4 2.3 3.9 4.5 4.3V11"/></svg>',
            grabfood: '<svg class="w-3.5 h-3.5 stroke-current shrink-0" fill="none" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 7h12l1 12H5L6 7z"/><path stroke-linecap="round" stroke-linejoin="round" d="M9 7V6a3 3 0 016 0v1"/></svg>',
            shopeefood: '<svg class="w-3.5 h-3.5 stroke-current shrink-0" fill="none" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 7h12l1 12H5L6 7z"/><path stroke-linecap="round" stroke-linejoin="round" d="M9 7V6a3 3 0 016 0v1"/></svg>',
            lineman: '<svg class="w-3.5 h-3.5 stroke-current shrink-0" fill="none" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 7h12l1 12H5L6 7z"/><path stroke-linecap="round" stroke-linejoin="round" d="M9 7V6a3 3 0 016 0v1"/></svg>',
        };

        const OMNI_TAB_ACTIVE_CLS = {
            all: 'bg-[#0A66C2] text-white shadow-xs',
            web: 'bg-[#E50914] text-white shadow-xs',
            line: 'bg-[#06C755] text-white shadow-xs',
            facebook: 'bg-[#1877F2] text-white shadow-xs',
            instagram: 'bg-gradient-to-r from-[#D62976] via-[#C13584] to-[#962FBF] text-white shadow-xs',
            tiktok: 'bg-[#111827] text-white shadow-xs',
            grabfood: 'bg-[#00B14F] text-white shadow-xs',
            shopeefood: 'bg-[#EE4D2D] text-white shadow-xs',
            lineman: 'bg-[#00B900] text-white shadow-xs',
        };

        function selectOmniPlatformTab(key) {
            currentOmniTabFilter = key || 'all';
            document.querySelectorAll('.omni-plat-tab').forEach((btn) => {
                const plat = btn.dataset.plat || 'all';
                const act = plat === currentOmniTabFilter;
                const activeBg = OMNI_TAB_ACTIVE_CLS[plat] || OMNI_TAB_ACTIVE_CLS.all;
                btn.className = act
                    ? `omni-plat-tab shrink-0 px-3.5 py-1.5 rounded-xl text-[12px] font-bold transition-all cursor-pointer inline-flex items-center gap-1.5 whitespace-nowrap ${activeBg}`
                    : 'omni-plat-tab shrink-0 px-3.5 py-1.5 rounded-xl text-[12px] font-bold transition-all cursor-pointer inline-flex items-center gap-1.5 whitespace-nowrap text-slate-700 hover:bg-slate-100';
                const cntBadge = btn.querySelector('.omni-plat-count');
                if (cntBadge) {
                    cntBadge.className = act
                        ? 'omni-plat-count px-1.5 py-0.2 rounded-full text-[10.5px] font-semibold bg-white/25 text-white'
                        : 'omni-plat-count px-1.5 py-0.2 rounded-full text-[10.5px] font-semibold bg-slate-100 text-slate-500';
                }
            });
            filterOmniThreads();
        }

        function setOmniQuickFilter(mode) {
            currentOmniQuickFilter = mode || 'all';
            document.querySelectorAll('.omni-qfilter').forEach((btn) => {
                const act = btn.dataset.qfilter === currentOmniQuickFilter;
                btn.className = act
                    ? 'omni-qfilter shrink-0 px-2.5 py-1 rounded-full text-[11px] font-semibold cursor-pointer transition bg-[#EBF5FF] text-[#0A66C2]'
                    : 'omni-qfilter shrink-0 px-2.5 py-1 rounded-full text-[11px] font-semibold cursor-pointer transition bg-[#F0F2F5] text-slate-700 hover:bg-slate-200';
            });
            filterOmniThreads();
        }

        function filterOmniThreads() {
            const q = (document.getElementById('omni-search-input')?.value || '').trim().toLowerCase();
            let visibleCount = 0;
            document.querySelectorAll('.omni-thread-row').forEach((row) => {
                const ch = row.dataset.channel || 'web';
                const hay = row.dataset.search || '';
                const isUnread = row.dataset.unread === '1';
                const hasOrder = row.dataset.hasOrder === '1';

                const matchPlat = currentOmniTabFilter === 'all'
                    || (currentOmniTabFilter === 'delivery' ? ['grabfood', 'shopeefood', 'lineman'].includes(ch) : ch === currentOmniTabFilter);

                let matchQuick = true;
                if (currentOmniQuickFilter === 'unread') matchQuick = isUnread;
                else if (currentOmniQuickFilter === 'has_order') matchQuick = hasOrder;
                else if (currentOmniQuickFilter === 'delivery') matchQuick = ['grabfood', 'shopeefood', 'lineman'].includes(ch);

                const matchQ = !q || hay.includes(q);
                const show = matchPlat && matchQuick && matchQ;
                row.classList.toggle('hidden', !show);
                if (show) visibleCount++;
            });
            const emptyFiltered = document.getElementById('omni-threads-empty-filtered');
            if (emptyFiltered) {
                emptyFiltered.classList.toggle('hidden', visibleCount > 0 || document.querySelectorAll('.omni-thread-row').length === 0);
            }
        }

        async function loadOmniThread(threadKey) {
            if (!threadKey) return;
            currentOmniThreadKey = threadKey;
            try {
                const res = await fetch(`{{ route('pos.omnichannel.messages') }}?thread_key=${encodeURIComponent(threadKey)}`, {
                    headers: { 'Accept': 'application/json' }
                });
                const data = await res.json();
                if (!data.success) return;

                currentOmniChannel = data.channel || 'web';
                currentOmniOrderNo = data.order?.order_no || '';
                const chLabel = data.channel_meta?.label || 'เว็บร้านค้า';
                const iconSvg = CHANNEL_ICON_MAP[currentOmniChannel] || CHANNEL_ICON_MAP.web;

                const badgeEl = document.getElementById('omni-active-source-badge');
                if (badgeEl && data.channel_meta) {
                    badgeEl.className = 'inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#F0F2F5] text-slate-700 border border-slate-200/80 shrink-0';
                    badgeEl.innerHTML = `${iconSvg}<span>มาจาก: ${escHtml(chLabel)}</span>`;
                }

                const replyInput = document.getElementById('omni-reply-input');
                if (replyInput) replyInput.placeholder = `ตอบกลับข้อความใน ${chLabel}...`;

                const orderCard = document.getElementById('omni-order-card');
                if (orderCard) {
                    if (data.order) {
                        const ordItemsHtml = (data.order.items || []).map((it) => `<div class="flex justify-between"><span>${escHtml(it.product_name || '')}</span><span class="font-bold">x${Number(it.quantity_sticks || it.quantity || 1)}</span></div>`).join('');
                        orderCard.innerHTML = `<div class="flex items-center justify-between">
                            <span class="px-2 py-0.5 rounded bg-slate-900 text-white font-bold">คิว ${escHtml(data.order.queue_number || '-')}</span>
                            <span class="font-bold text-[#0A66C2]">฿${Number(data.order.total_amount || 0).toFixed(2)}</span>
                        </div>
                        <div class="text-[11px] text-slate-600">สถานะ: <strong>${escHtml(data.order.status || '')}</strong></div>
                        <div class="space-y-1 pt-1 border-t border-slate-200">${ordItemsHtml}</div>`;
                    } else {
                        orderCard.innerHTML = '<div class="text-slate-500">แชทนี้ยังไม่ได้ผูกออเดอร์ สามารถสร้างคำสั่งซื้อส่งเข้าจอครัวจากด้านล่างได้เลย</div>';
                    }
                }
                const aboutPhoneEl = document.getElementById('omni-about-phone');
                if (aboutPhoneEl) {
                    aboutPhoneEl.textContent = data.order?.customer_phone || data.order?.ip_address || 'ไม่ได้ระบุเบอร์/IP';
                }

                const stream = document.getElementById('omni-messages-stream');
                if (stream) {
                    stream.innerHTML = (data.messages || []).map((m) => {
                        const imgHtml = m.image_url ? `<img src="${escHtml(m.image_url)}" alt="img" class="mt-2 rounded-xl max-h-52 object-cover">` : '';
                        if (m.sender === 'shop') {
                            return `<div class="flex flex-col items-end">
                                <div class="max-w-[75%] bg-[#0084FF] text-white rounded-2xl px-4 py-2.5 text-[13px] leading-relaxed shadow-2xs">
                                    <div class="whitespace-pre-line">${escHtml(m.message || '')}</div>${imgHtml}
                                </div>
                                <span class="text-[10.5px] text-slate-400 mt-1 px-1">ส่งโดย ร้านหม่าล่าสตรีท</span>
                            </div>`;
                        }
                        const custInitial = escHtml((m.customer_name || 'ล').slice(0, 1));
                        return `<div class="flex items-end gap-2">
                            <div class="w-7 h-7 rounded-full bg-slate-200 text-slate-700 font-bold text-[11px] flex items-center justify-center shrink-0 mb-4">${custInitial}</div>
                            <div class="flex flex-col items-start max-w-[75%]">
                                <div class="bg-[#F0F2F5] text-slate-900 rounded-2xl px-4 py-2.5 text-[13px] leading-relaxed">
                                    <div class="whitespace-pre-line">${escHtml(m.message || '')}</div>${imgHtml}
                                </div>
                                <span class="text-[10.5px] text-slate-400 mt-1 px-1">${escHtml(m.customer_name || 'ลูกค้า')}</span>
                            </div>
                        </div>`;
                    }).join('');
                    stream.scrollTop = stream.scrollHeight;
                }

                document.querySelectorAll('.omni-thread-row').forEach((r) => {
                    const isSel = r.dataset.threadKey === threadKey;
                    r.classList.toggle('bg-[#EBF5FF]/70', isSel);
                    r.classList.toggle('border-r-[3px]', isSel);
                    r.classList.toggle('border-r-[#0A66C2]', isSel);
                    if (isSel) {
                        const rowName = r.querySelector('.omni-row-name')?.textContent || 'ลูกค้า';
                        const initial = rowName.trim().slice(0, 1) || 'ล';
                        ['omni-active-customer-name', 'omni-right-customer-name'].forEach((id) => {
                            const el = document.getElementById(id);
                            if (el) el.textContent = rowName;
                        });
                        ['omni-active-avatar', 'omni-right-avatar'].forEach((id) => {
                            const el = document.getElementById(id);
                            if (el) el.textContent = initial;
                        });
                        const subEl = document.getElementById('omni-active-sub');
                        if (subEl) subEl.textContent = currentOmniOrderNo || threadKey;
                        const rightCh = document.getElementById('omni-right-channel-label');
                        if (rightCh) rightCh.textContent = `มาจาก ${chLabel}`;
                        const aboutCh = document.getElementById('omni-about-channel');
                        if (aboutCh) aboutCh.textContent = chLabel;
                    }
                });
            } catch (e) {}
        }

        function fillReplyPreset(text) {
            const inp = document.getElementById('omni-reply-input');
            if (inp) { inp.value = text; inp.focus(); }
        }

        async function suggestAiDraftForActive() {
            const btn = document.getElementById('btn-omni-ai-draft');
            if (btn) { btn.disabled = true; btn.querySelector('span')?.textContent && (btn.querySelector('span').textContent = 'กำลังคิดคำตอบ...'); }
            try {
                const res = await fetch("{{ route('pos.omnichannel.ai_suggest') }}", {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': OMNI_CSRF, 'Accept': 'application/json' },
                    body: JSON.stringify({ thread_key: currentOmniThreadKey, order_no: currentOmniOrderNo }),
                });
                const data = await res.json();
                if (data.success && data.suggestion) {
                    fillReplyPreset(data.suggestion);
                }
            } finally {
                if (btn) { btn.disabled = false; btn.querySelector('span') && (btn.querySelector('span').textContent = 'ให้ AI ช่วยร่างคำตอบ'); }
            }
        }

        async function submitOmniReply(e) {
            e.preventDefault();
            const inp = document.getElementById('omni-reply-input');
            const text = (inp?.value || '').trim();
            if (!text || !currentOmniThreadKey) return;
            inp.value = '';

            const res = await fetch("{{ route('pos.omnichannel.send') }}", {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': OMNI_CSRF, 'Accept': 'application/json' },
                body: JSON.stringify({
                    thread_key: currentOmniThreadKey,
                    order_no: currentOmniOrderNo,
                    channel: currentOmniChannel,
                    message: text,
                }),
            });
            const data = await res.json();
            if (data.success) {
                const stEl = document.getElementById('omni-dispatch-status');
                if (stEl && data.dispatch) {
                    stEl.textContent = data.dispatch.dispatched
                        ? `ส่งออกไปที่ ${currentOmniChannel.toUpperCase()} สำเร็จ ✓`
                        : 'บันทึกข้อความเรียบร้อย';
                }
                await loadOmniThread(currentOmniThreadKey);
            }
        }

        function switchRightPanelTab(tab) {
            const isOrder = tab === 'order';
            document.getElementById('omni-rpnl-info')?.classList.toggle('hidden', isOrder);
            document.getElementById('omni-rpnl-info')?.classList.toggle('flex', !isOrder);
            document.getElementById('omni-rpnl-order')?.classList.toggle('hidden', !isOrder);
            document.getElementById('omni-rpnl-order')?.classList.toggle('flex', isOrder);

            const tInfo = document.getElementById('omni-rtab-info');
            const tOrder = document.getElementById('omni-rtab-order');
            if (tInfo) {
                tInfo.className = !isOrder
                    ? 'py-2.5 text-[12.5px] font-bold text-[#0A66C2] border-b-2 border-[#0A66C2] transition cursor-pointer'
                    : 'py-2.5 text-[12.5px] font-bold text-slate-500 hover:text-slate-800 border-b-2 border-transparent transition cursor-pointer';
            }
            if (tOrder) {
                tOrder.className = isOrder
                    ? 'py-2.5 text-[12.5px] font-bold text-[#0A66C2] border-b-2 border-[#0A66C2] transition cursor-pointer'
                    : 'py-2.5 text-[12.5px] font-bold text-slate-500 hover:text-slate-800 border-b-2 border-transparent transition cursor-pointer';
            }
        }

        function setOrderPickerCols(cols) {
            const c = cols === 3 ? 3 : 2;
            const picker = document.getElementById('ord-prod-picker');
            if (picker) {
                picker.className = c === 3
                    ? 'grid grid-cols-3 gap-1.5 max-h-44 overflow-y-auto pt-0.5 pr-0.5'
                    : 'grid grid-cols-2 gap-1.5 max-h-44 overflow-y-auto pt-0.5 pr-0.5';
            }
            const b2 = document.getElementById('btn-ord-cols-2');
            const b3 = document.getElementById('btn-ord-cols-3');
            const actCls = 'px-2 py-1 rounded-full text-[10.5px] font-extrabold flex items-center gap-1 transition-all bg-[#E50914] text-white shadow-2xs cursor-pointer';
            const inactCls = 'px-2 py-1 rounded-full text-[10.5px] font-extrabold flex items-center gap-1 transition-all text-slate-500 hover:text-slate-800 cursor-pointer';
            if (b2) b2.className = c === 2 ? actCls : inactCls;
            if (b3) b3.className = c === 3 ? actCls : inactCls;
        }

        function filterOrderProductPicker(query) {
            const q = (query || '').trim().toLowerCase();
            document.querySelectorAll('.ord-pick-btn').forEach((btn) => {
                const name = btn.dataset.pname || '';
                btn.classList.toggle('hidden', q !== '' && !name.includes(q));
            });
        }

        function addChatOrderItem(id, name, price) {
            const ex = chatOrderCart.find((i) => i.product_id === id);
            if (ex) ex.quantity_sticks++;
            else chatOrderCart.push({ product_id: id, product_name: name, quantity_sticks: 1, unit_price: Number(price || 0), cooking_type: 'grill' });
            renderChatOrderCart();
        }

        function updateCartItemQty(idx, val) {
            if (!chatOrderCart[idx]) return;
            chatOrderCart[idx].quantity_sticks = Math.max(1, parseInt(val || 1, 10));
            renderChatOrderCart();
        }

        function updateCartItemPrice(idx, val) {
            if (!chatOrderCart[idx]) return;
            chatOrderCart[idx].unit_price = Math.max(0, parseFloat(val || 0));
            renderChatOrderCart();
        }

        function renderChatOrderCart() {
            const wrap = document.getElementById('omni-chat-cart');
            if (!wrap) return;
            if (chatOrderCart.length === 0) {
                wrap.innerHTML = '<div class="p-3 text-center text-[11px] text-slate-400">ยังไม่มีสินค้า — ค้นหาหรือเลือกเมนูด้านล่าง</div>';
            } else {
                wrap.innerHTML = chatOrderCart.map((it, idx) => {
                    const lineTotal = (Number(it.quantity_sticks || 1) * Number(it.unit_price || 0)).toLocaleString('en-US', { minimumFractionDigits: 0, maximumFractionDigits: 2 });
                    return `<div class="grid grid-cols-12 items-center gap-1 px-2.5 py-2 text-[11.5px]">
                        <div class="col-span-5 min-w-0 flex items-center gap-1">
                            <button type="button" onclick="chatOrderCart.splice(${idx}, 1); renderChatOrderCart();" class="text-slate-400 hover:text-rose-600 font-bold cursor-pointer shrink-0">✕</button>
                            <span class="truncate font-semibold text-slate-800">${escHtml(it.product_name)}</span>
                        </div>
                        <div class="col-span-2 flex justify-center">
                            <input type="number" min="1" value="${it.quantity_sticks}" onchange="updateCartItemQty(${idx}, this.value)"
                                class="w-10 px-1 py-0.5 rounded bg-[#F0F2F5] text-center font-bold text-slate-900 focus:outline-none">
                        </div>
                        <div class="col-span-2 flex justify-end">
                            <input type="number" min="0" value="${it.unit_price}" onchange="updateCartItemPrice(${idx}, this.value)"
                                class="w-12 px-1 py-0.5 rounded bg-[#F0F2F5] text-right font-semibold text-slate-900 focus:outline-none">
                        </div>
                        <div class="col-span-3 text-right font-bold text-slate-900 tabular-nums">${lineTotal} ฿</div>
                    </div>`;
                }).join('');
            }
            recalcChatOrderSummary();
        }

        function recalcChatOrderSummary() {
            let totalQty = 0;
            let subtotal = 0;
            chatOrderCart.forEach((it) => {
                const q = Math.max(1, Number(it.quantity_sticks || 1));
                const p = Math.max(0, Number(it.unit_price || 0));
                totalQty += q;
                subtotal += q * p;
            });
            const freeShip = !!document.getElementById('ord-free-ship')?.checked;
            const shipFee = freeShip ? 0 : Math.max(0, parseFloat(document.getElementById('ord-shipping')?.value || '0') || 0);
            const discount = Math.max(0, parseFloat(document.getElementById('ord-discount')?.value || '0') || 0);
            const grand = Math.max(0, subtotal + shipFee - discount);

            const qtyEl = document.getElementById('ord-total-qty');
            if (qtyEl) qtyEl.textContent = String(totalQty);
            const subEl = document.getElementById('ord-subtotal');
            if (subEl) subEl.textContent = `${subtotal.toLocaleString('en-US', { maximumFractionDigits: 2 })} ฿`;
            const grandEl = document.getElementById('ord-grand-total');
            if (grandEl) grandEl.textContent = `${grand.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} ฿`;
        }

        function resetChatOrderForm() {
            chatOrderCart = [];
            const addr = document.getElementById('ord-cust-address');
            if (addr) addr.value = '';
            const ship = document.getElementById('ord-shipping');
            if (ship) ship.value = '0';
            const disc = document.getElementById('ord-discount');
            if (disc) disc.value = '0';
            const freeShip = document.getElementById('ord-free-ship');
            if (freeShip) freeShip.checked = false;
            const isTransfer = document.getElementById('ord-is-transfer');
            if (isTransfer) isTransfer.checked = false;
            renderChatOrderCart();
        }

        async function submitCreateOrderFromChat() {
            if (!currentOmniThreadKey || chatOrderCart.length === 0) {
                alert('กรุณาเลือกสินค้าอย่างน้อย 1 รายการก่อนสร้างคำสั่งซื้อ');
                return;
            }
            const custName = (document.getElementById('ord-cust-name')?.value || '').trim();
            const custPhone = (document.getElementById('ord-cust-phone')?.value || '').trim();
            const custAddr = (document.getElementById('ord-cust-address')?.value || '').trim();
            const isTransfer = !!document.getElementById('ord-is-transfer')?.checked;
            const notesParts = [];
            if (custPhone) notesParts.push(`โทร: ${custPhone}`);
            if (custAddr) notesParts.push(custAddr);
            if (isTransfer) notesParts.push('ชำระ: โอนเงิน');

            const res = await fetch("{{ route('pos.omnichannel.create_order') }}", {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': OMNI_CSRF, 'Accept': 'application/json' },
                body: JSON.stringify({
                    thread_key: currentOmniThreadKey,
                    channel: currentOmniChannel,
                    customer_name: custName || undefined,
                    notes: notesParts.join(' · ') || undefined,
                    items: chatOrderCart,
                }),
            });
            const data = await res.json();
            if (res.ok && data.success) {
                resetChatOrderForm();
                alert(data.message || 'สร้างคำสั่งซื้อเข้าจอครัวสำเร็จ!');
                window.location.reload();
            } else {
                alert(data.message || 'ไม่สามารถสร้างออเดอร์ได้');
            }
        }

        async function toggleGlobalAiSwitch() {
            const res = await fetch("{{ route('kitchen.chat.toggle_ai') }}", {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': OMNI_CSRF, 'Accept': 'application/json' },
                body: JSON.stringify({}),
            });
            const data = await res.json();
            if (data.success) {
                const lbl = document.getElementById('omni-ai-switch-label');
                const btn = document.getElementById('omni-ai-switch-btn');
                if (lbl) lbl.textContent = data.enabled ? 'AI ตอบอัตโนมัติ: เปิด' : 'AI ตอบอัตโนมัติ: ปิด';
                if (btn) {
                    btn.className = data.enabled
                        ? 'px-3 py-1.5 rounded-lg text-xs font-bold border shadow-2xs inline-flex items-center gap-1.5 cursor-pointer transition-colors whitespace-nowrap bg-[#EBF5FF] text-[#0A66C2] border-[#BDDDFC]'
                        : 'px-3 py-1.5 rounded-lg text-xs font-bold border shadow-2xs inline-flex items-center gap-1.5 cursor-pointer transition-colors whitespace-nowrap bg-white text-slate-600 border-slate-200';
                }
            }
        }

        function openSimModal() {
            document.getElementById('omni-sim-modal').classList.remove('hidden');
            document.getElementById('omni-sim-modal').classList.add('flex');
        }
        function closeSimModal() {
            closeSimChannelDropdown();
            document.getElementById('omni-sim-modal').classList.add('hidden');
            document.getElementById('omni-sim-modal').classList.remove('flex');
        }
        function toggleSimChannelDropdown() {
            document.getElementById('sim-channel-dropdown')?.classList.toggle('hidden');
        }
        function closeSimChannelDropdown() {
            document.getElementById('sim-channel-dropdown')?.classList.add('hidden');
        }
        function selectSimChannelOption(key) {
            const input = document.getElementById('sim-channel');
            if (input) input.value = key;

            const pill = document.getElementById('sim-channel-pill');
            const selectedBtn = document.querySelector(`.sim-plat-card[data-sim-key="${key}"]`);
            if (pill && selectedBtn) {
                const name = selectedBtn.dataset.simName || key;
                const cls = selectedBtn.dataset.simCls || 'bg-[#0A66C2]';
                const svg = CHANNEL_ICON_MAP[key] || CHANNEL_ICON_MAP.web;
                pill.className = `inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full ${cls} text-white text-[11.5px] font-bold shadow-2xs`;
                pill.innerHTML = `${svg}<span>${escHtml(name)}</span>`;
            }

            document.querySelectorAll('.sim-plat-card').forEach((card) => {
                const isSel = card.dataset.simKey === key;
                const chk = card.querySelector('.sim-plat-check');
                if (chk) {
                    chk.classList.toggle('opacity-40', !isSel);
                }
            });
            closeSimChannelDropdown();
        }
        async function submitSimulatedChat() {
            const res = await fetch("{{ route('pos.omnichannel.simulate') }}", {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': OMNI_CSRF, 'Accept': 'application/json' },
                body: JSON.stringify({
                    channel: document.getElementById('sim-channel').value,
                    customer_name: document.getElementById('sim-name').value,
                    external_order_id: document.getElementById('sim-ext-id').value,
                    message: document.getElementById('sim-message').value,
                }),
            });
            const data = await res.json();
            if (res.ok && data.success) {
                closeSimModal();
                window.location.href = `{{ route('kitchen.omnichannel_chat') }}?thread=${encodeURIComponent(data.thread_key)}`;
            }
        }

        function escHtml(s) {
            return String(s || '').replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[m]));
        }
    </script>
</body>
</html>
