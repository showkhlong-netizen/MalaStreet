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
        #omni-right-panel {
            transition: width 280ms cubic-bezier(0.22, 1, 0.36, 1), transform 280ms cubic-bezier(0.22, 1, 0.36, 1), opacity 220ms ease;
        }
        #omni-right-panel[data-collapsed="true"] {
            width: 0 !important;
            border-left-width: 0 !important;
            transform: translateX(100%) !important;
            opacity: 0 !important;
            pointer-events: none !important;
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

        $channelBrandTile = function (?string $ch, string $boxCls = 'w-[15px] h-[15px] rounded-[4px]', string $iconCls = 'w-2.5 h-2.5') use ($channelIconSvg): string {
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

        $avatarProxyBase = route('pos.omnichannel.threads.avatar');
        $renderCustomerAvatar = function (?string $avatarUrl, ?string $name, string $sizeCls = 'w-8 h-8 text-xs', ?string $threadKey = null) use ($avatarProxyBase): string {
            $cleanUrl = trim((string) $avatarUrl);
            $cleanName = trim((string) $name) ?: 'ลูกค้า';
            $cleanKey = trim((string) $threadKey);
            $proxyUrl = ($cleanKey !== '') ? ($avatarProxyBase . '?thread_key=' . rawurlencode($cleanKey)) : '';
            $initial = e(mb_substr($cleanName, 0, 1));
            $fallback = '<div style="' . ($cleanUrl !== '' ? 'display:none' : '') . '" class="' . $sizeCls . ' rounded-full bg-slate-200 text-slate-700 font-bold flex items-center justify-center shrink-0">' . $initial . '</div>';
            if ($cleanUrl !== '') {
                $proxyAttr = $proxyUrl !== '' ? ' data-proxy-src="' . e($proxyUrl) . '"' : '';
                return '<img src="' . e($cleanUrl) . '" alt="' . e($cleanName) . '"' . $proxyAttr . ' referrerpolicy="no-referrer" onerror="omniHandleImgFallback(this, true)" class="' . $sizeCls . ' rounded-full object-cover border border-slate-200/80 shrink-0 bg-slate-100">' . $fallback;
            }
            return $fallback;
        };
    @endphp

    <!-- LEFT VERTICAL NAV RAIL (Meta Business Suite Sidebar Style - Single-Color Icons) -->
    <aside class="hidden sm:flex w-[44px] bg-white border-r border-slate-200/90 flex-col items-center justify-between py-2 shrink-0 z-20">
        <div class="flex flex-col items-center gap-1.5 w-full px-1">
            <!-- Brand Monogram -->
            <a href="{{ route('pos.kitchen') }}" title="กลับหน้าจอครัว KDS"
               class="w-7 h-7 rounded-full bg-slate-900 text-white flex items-center justify-center font-black text-[10px] tracking-tight shadow-2xs hover:bg-[#0A66C2] transition-colors">
                MS
            </a>

            <div class="w-5 h-px bg-slate-200 my-0.5"></div>

            <!-- KDS Kitchen -->
            <a href="{{ route('pos.kitchen') }}" title="หน้าจอครัว KDS"
               class="w-7 h-7 rounded-md text-slate-600 hover:bg-slate-100 hover:text-slate-900 flex items-center justify-center transition-colors">
                <svg class="w-4 h-4 stroke-current" fill="none" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 10.5L12 3l9 7.5V20a1 1 0 01-1 1h-5.5v-6h-5v6H4a1 1 0 01-1-1v-9.5z" />
                </svg>
            </a>

            <!-- Active Inbox Nav -->
            <button type="button" onclick="selectOmniPlatformTab('all')" title="กล่องข้อความทั้งหมด"
               class="w-7 h-7 rounded-md bg-[#EBF5FF] text-[#0A66C2] flex items-center justify-center transition-colors cursor-pointer">
                <svg class="w-4 h-4 stroke-current" fill="none" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M21 11.5c0 4.418-4.03 8-9 8a9.86 9.86 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.882 9 7.5z" />
                </svg>
            </button>

            <!-- Delivery Filter -->
            <button type="button" onclick="selectOmniPlatformTab('delivery')" title="ดูข้อความ/บิล Delivery ภายนอกทั้งหมด"
               class="w-7 h-7 rounded-md text-slate-600 hover:bg-slate-100 hover:text-slate-900 flex items-center justify-center transition-colors cursor-pointer">
                <svg class="w-4 h-4 stroke-current" fill="none" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 7h12l1 12H5L6 7z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 7V6a3 3 0 016 0v1" />
                </svg>
            </button>

            <!-- Kitchen Sidebar Chat -->
            <a href="{{ route('kitchen.chat') }}" title="หน้าต่างแชทแบบย่อข้างจอครัว"
               class="w-7 h-7 rounded-md text-slate-600 hover:bg-slate-100 hover:text-slate-900 flex items-center justify-center transition-colors">
                <svg class="w-4 h-4 stroke-current" fill="none" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h10M4 18h7" />
                </svg>
            </a>

            <!-- Reload -->
            <button type="button" onclick="window.location.reload()" title="รีเฟรชกล่องข้อความ"
               class="w-7 h-7 rounded-md text-slate-600 hover:bg-slate-100 hover:text-slate-900 flex items-center justify-center transition-colors cursor-pointer">
                <svg class="w-4 h-4 stroke-current" fill="none" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                </svg>
            </button>
        </div>

        <!-- Bottom Rail Controls -->
        <div class="flex flex-col items-center gap-1.5 w-full px-1">
            <button type="button" onclick="syncRealMetaConversations(this)" title="ซิงค์ข้อความจริงจากเพจ Facebook"
               class="w-7 h-7 rounded-md text-slate-600 hover:bg-slate-100 hover:text-slate-900 flex items-center justify-center transition-colors cursor-pointer">
                <svg class="w-4 h-4 stroke-current" fill="none" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                </svg>
            </button>
            <button type="button" onclick="toggleGlobalAiSwitch()" title="สลับเปิด/ปิด AI ตอบแชทอัตโนมัติ"
               class="w-7 h-7 rounded-md text-slate-600 hover:bg-slate-100 hover:text-slate-900 flex items-center justify-center transition-colors cursor-pointer">
                <svg class="w-4 h-4 stroke-current" fill="none" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9.75 3v2.25M14.25 3v2.25M4.5 9.75h15a1.5 1.5 0 011.5 1.5v6a3 3 0 01-3 3H6a3 3 0 01-3-3v-6a1.5 1.5 0 011.5-1.5z" />
                    <circle cx="9.5" cy="14" r="1" fill="currentColor" stroke="none"/>
                    <circle cx="14.5" cy="14" r="1" fill="currentColor" stroke="none"/>
                </svg>
            </button>
        </div>
    </aside>

    <!-- RIGHT WORKSPACE AREA -->
    <div class="flex-1 min-w-0 flex flex-col overflow-hidden bg-gradient-to-br from-[#EDF2F7] via-[#F2F5F9] to-[#E9EEF5] p-2 sm:p-2.5 lg:px-3.5 lg:py-2.5 gap-2">

        <!-- TOP WORKSPACE TITLE BAR (Matches Image 1 & 3 Header) -->
        <header class="flex flex-col md:flex-row md:items-center justify-between gap-2 shrink-0 px-0.5">
            <div class="min-w-0">
                <h1 class="text-sm sm:text-[15px] font-black text-slate-900 tracking-tight leading-tight">กล่องข้อความ</h1>
                <p class="text-[9.5px] text-slate-600 font-medium truncate mt-0.5">
                    ศูนย์รวมตอบแชททุกแพลตฟอร์ม (Omnichannel Inbox) · ตอบกลับข้อความ ตั้งค่าระบบอัตโนมัติ และส่งบิลเข้าครัว
                </p>
            </div>

            <!-- Right Controls (Meta Business Suite Neutral Pills + Single-Color Icons) -->
            <div class="flex flex-wrap items-center gap-1.5 shrink-0">
                <button type="button" onclick="openIntegrationHubModal()"
                    class="px-2.5 py-1 rounded-md bg-[#1877F2] hover:bg-[#1565D8] text-white shadow-2xs text-[10px] font-extrabold inline-flex items-center gap-1 cursor-pointer transition-colors whitespace-nowrap">
                    <svg class="w-3 h-3 stroke-current" fill="none" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1" />
                    </svg>
                    <span>เชื่อมต่อโซเชียล (OAuth)</span>
                </button>

                <span id="omni-live-sync-pill" class="px-2 py-1 rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200 text-[9.5px] font-bold inline-flex items-center gap-1 whitespace-nowrap">
                    <span id="omni-live-sync-dot" class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                    <span id="omni-live-sync-label">อัปเดตอัตโนมัติ</span>
                </span>

                <button type="button" onclick="syncRealMetaConversations(this)" id="btn-sync-meta-chats"
                    class="px-2.5 py-1 rounded-md bg-white hover:bg-slate-50 text-slate-800 border border-slate-200/90 shadow-2xs text-[10px] font-bold inline-flex items-center gap-1 cursor-pointer transition-colors whitespace-nowrap">
                    <svg class="w-3 h-3 stroke-current text-[#1877F2]" fill="none" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                    </svg>
                    <span>ซิงค์แชทจาก Facebook</span>
                </button>

                <button type="button" onclick="toggleGlobalAiSwitch()" id="omni-ai-switch-btn"
                    class="px-2.5 py-1 rounded-md text-[10px] font-bold border shadow-2xs inline-flex items-center gap-1 cursor-pointer transition-colors whitespace-nowrap {{ ($aiAutoReplyEnabled ?? true) ? 'bg-[#EBF5FF] text-[#0A66C2] border-[#BDDDFC]' : 'bg-white text-slate-600 border-slate-200' }}">
                    <svg class="w-3 h-3 stroke-current shrink-0" fill="none" stroke-width="1.9" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.75 3v2.25M14.25 3v2.25M4.5 9.75h15a1.5 1.5 0 011.5 1.5v6a3 3 0 01-3 3H6a3 3 0 01-3-3v-6a1.5 1.5 0 011.5-1.5z" />
                    </svg>
                    <span id="omni-ai-switch-label">{{ ($aiAutoReplyEnabled ?? true) ? 'AI ตอบอัตโนมัติ: เปิด' : 'AI ตอบอัตโนมัติ: ปิด' }}</span>
                </button>

                <a href="{{ route('pos.kitchen') }}"
                    class="px-2.5 py-1 rounded-md bg-white hover:bg-slate-50 text-slate-700 border border-slate-200/90 shadow-2xs text-[10px] font-bold inline-flex items-center gap-1 transition-colors whitespace-nowrap">
                    <svg class="w-3 h-3 stroke-current" fill="none" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                    </svg>
                    <span>จอครัว KDS</span>
                </a>
            </div>
        </header>

        <!-- MAIN ROUNDED WHITE WORKSPACE CARD (Matches Image 1 & 3 Card Container) -->
        <div class="flex-1 min-h-0 bg-white rounded-lg border border-slate-200/90 shadow-xs flex flex-col overflow-hidden">

            <!-- FULL-WIDTH TOP PLATFORM TABS BAR (Matches Image 3 with Monochrome Single-Color Icons) -->
            <div id="omni-platform-tabs" class="px-2.5 sm:px-3 py-1.5 border-b border-slate-200 bg-white flex items-center gap-1 overflow-x-auto no-scrollbar shrink-0">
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
                        $isGroupAll = $pt['key'] === 'all';
                        $selCh = $selectedChannel ?? 'all';
                        $initAllMode = in_array($selCh, ['all', 'social', 'delivery'], true) ? $selCh : 'all';
                        $isTabActive = $isGroupAll ? in_array($selCh, ['all', 'social', 'delivery'], true) : ($selCh === $pt['key']);
                        $allModeMeta = [
                            'all' => ['label' => 'ข้อความทั้งหมด', 'bg' => 'bg-[#0A66C2] text-white shadow-xs', 'cnt' => (int) ($channelCounts['all'] ?? 0)],
                            'social' => ['label' => 'โซเชียลทั้งหมด', 'bg' => 'bg-[#4F46E5] text-white shadow-xs', 'cnt' => (int) ($channelCounts['social'] ?? 0)],
                            'delivery' => ['label' => 'เดลิเวอรี่ทั้งหมด', 'bg' => 'bg-[#00B14F] text-white shadow-xs', 'cnt' => (int) ($channelCounts['delivery'] ?? 0)],
                        ];
                        $curAllMeta = $allModeMeta[$initAllMode];
                        $actBgCls = $isGroupAll ? $curAllMeta['bg'] : ($platActiveClsMap[$pt['key']] ?? 'bg-[#0A66C2] text-white shadow-xs');
                    @endphp
                    @if($isGroupAll)
                        <button type="button" id="omni-all-cycle-btn" data-plat="all" data-cycle-mode="{{ $initAllMode }}" onclick="cycleOmniAllSwitch()"
                            title="กดสลับโหมด 1: ข้อความทั้งหมด → 2: โซเชียลทั้งหมด → 3: เดลิเวอรี่ทั้งหมด"
                            class="omni-plat-tab pill-push-btn shrink-0 px-2.5 py-1 rounded-lg text-[10px] font-bold cursor-pointer inline-flex items-center gap-1 whitespace-nowrap {{ $isTabActive ? 'pill-push-active ' . $actBgCls : 'pill-push-idle bg-white text-slate-700 border border-slate-200/80 hover:bg-slate-50' }}">
                            {!! $channelIconSvg('all', 'w-3 h-3') !!}
                            <span id="omni-all-cycle-label">{{ $curAllMeta['label'] }}</span>
                            <span id="omni-all-cycle-count" class="omni-plat-count px-1 py-0.2 rounded-full text-[9px] font-semibold {{ $isTabActive ? 'bg-white/25 text-white' : 'bg-slate-100 text-slate-500' }}">{{ $curAllMeta['cnt'] }}</span>
                            <span id="omni-all-switch-pips" class="ml-0.5 inline-flex items-center gap-0.5 px-1 py-0.5 rounded-full {{ $isTabActive ? 'bg-black/20' : 'bg-slate-200/80' }}" aria-hidden="true">
                                @foreach(['all', 'social', 'delivery'] as $sMode)
                                    @php
                                        $pipOn = $initAllMode === $sMode;
                                        $pipCls = $isTabActive
                                            ? ($pipOn ? 'w-2.5 h-1 rounded-full bg-white shadow-2xs' : 'w-1 h-1 rounded-full bg-white/40')
                                            : ($pipOn ? 'w-2.5 h-1 rounded-full bg-slate-700' : 'w-1 h-1 rounded-full bg-slate-400/70');
                                    @endphp
                                    <span data-switch-mode="{{ $sMode }}" class="omni-switch-pip transition-all {{ $pipCls }}"></span>
                                @endforeach
                            </span>
                        </button>
                    @else
                        @php
                            $platGroup = in_array($pt['key'], ['line', 'facebook', 'instagram', 'tiktok'], true)
                                ? 'social'
                                : (in_array($pt['key'], ['grabfood', 'shopeefood', 'lineman'], true) ? 'delivery' : 'web');
                            $showTabBtn = ($initAllMode === 'all') || ($platGroup === $initAllMode);
                        @endphp
                        <button type="button" data-plat="{{ $pt['key'] }}" data-plat-group="{{ $platGroup }}" onclick="selectOmniPlatformTab('{{ $pt['key'] }}')"
                            class="omni-plat-tab pill-push-btn shrink-0 px-2.5 py-1 rounded-lg text-[10px] font-bold cursor-pointer {{ $showTabBtn ? 'inline-flex' : 'hidden' }} items-center gap-1 whitespace-nowrap {{ $isTabActive ? 'pill-push-active ' . $actBgCls : 'pill-push-idle bg-white text-slate-700 border border-slate-200/80 hover:bg-slate-50' }}">
                            {!! $channelIconSvg($pt['key'], 'w-3 h-3') !!}
                            <span>{{ $pt['label'] }}</span>
                            @if($unr > 0)
                                <span class="omni-plat-unread px-1 py-0.2 rounded-full bg-[#B91C1C] text-white text-[8.5px] font-extrabold leading-tight">{{ $unr > 9 ? '9+' : $unr }}</span>
                            @else
                                <span class="omni-plat-count px-1 py-0.2 rounded-full text-[9px] font-semibold {{ $isTabActive ? 'bg-white/25 text-white' : 'bg-slate-100 text-slate-500' }}">{{ $cnt }}</span>
                            @endif
                        </button>
                    @endif
                @endforeach
            </div>

            <!-- 3-COLUMN INBOX BODY -->
            <div class="flex-1 min-h-0 flex overflow-hidden relative">

                <!-- COLUMN 1: THREAD SEARCH, FILTERS & INBOX LIST -->
                <aside class="w-full md:w-[270px] xl:w-[292px] bg-white border-r border-slate-200 flex flex-col min-h-0 shrink-0">
                    <!-- Search & Quick Filter Pills (Image 1 Layout) -->
                    <div class="p-2 border-b border-slate-200/80 space-y-1.5 shrink-0">
                        <div class="flex items-center gap-1.5">
                            <div class="relative flex-1 min-w-0">
                                <svg class="w-3 h-3 text-slate-400 stroke-current absolute left-2.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke-width="2" viewBox="0 0 24 24">
                                    <circle cx="11" cy="11" r="7"/>
                                    <path stroke-linecap="round" d="M20 20l-3.5-3.5"/>
                                </svg>
                                <input type="text" id="omni-search-input" oninput="filterOmniThreads()"
                                    placeholder="ค้นหาชื่อ, คิว, แพลตฟอร์ม..."
                                    class="w-full pl-7 pr-2.5 py-1 rounded-md bg-[#F0F2F5] focus:bg-white border border-transparent focus:border-[#0A66C2] text-[10.5px] text-slate-800 placeholder-slate-500 focus:outline-none transition">
                            </div>
                            <button type="button" onclick="refreshOmnichannelLive(true)" title="รีเฟรชรายการแชทล่าสุด"
                                class="px-2 py-1 rounded-md bg-white hover:bg-slate-100 border border-slate-200 text-slate-700 text-[10px] font-bold inline-flex items-center gap-1 cursor-pointer shrink-0">
                                <svg class="w-3 h-3 stroke-current" fill="none" stroke-width="1.9" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M7 12h10m-7 6h4"/>
                                </svg>
                                <span>จัดการ</span>
                            </button>
                        </div>

                        <!-- Meta Quick Filter Chips -->
                        <div id="omni-quick-filters" class="flex items-center gap-1 overflow-x-auto no-scrollbar py-0.5">
                            <button type="button" data-qfilter="all" onclick="setOmniQuickFilter('all')"
                                class="omni-qfilter pill-push-btn pill-push-active shrink-0 px-2 py-0.5 rounded-full text-[9.5px] font-semibold cursor-pointer bg-[#EBF5FF] text-[#0A66C2] border border-sky-200/80">
                                ทั้งหมด
                            </button>
                            <button type="button" data-qfilter="unread" onclick="setOmniQuickFilter('unread')"
                                class="omni-qfilter pill-push-btn pill-push-idle shrink-0 px-2 py-0.5 rounded-full text-[9.5px] font-semibold cursor-pointer bg-white text-slate-700 hover:bg-slate-100 border border-slate-200/80">
                                ยังไม่ได้อ่าน
                            </button>
                            <button type="button" data-qfilter="has_order" onclick="setOmniQuickFilter('has_order')"
                                class="omni-qfilter pill-push-btn pill-push-idle shrink-0 px-2 py-0.5 rounded-full text-[9.5px] font-semibold cursor-pointer bg-white text-slate-700 hover:bg-slate-100 border border-slate-200/80">
                                มีออเดอร์แล้ว
                            </button>
                            <button type="button" data-qfilter="delivery" onclick="setOmniQuickFilter('delivery')"
                                class="omni-qfilter pill-push-btn pill-push-idle shrink-0 px-2 py-0.5 rounded-full text-[9.5px] font-semibold cursor-pointer bg-white text-slate-700 hover:bg-slate-100 border border-slate-200/80">
                                Delivery ภายนอก
                            </button>
                        </div>

                        @php $metaAvatarDiag = trim((string) ($integrationStatus['meta_avatar_diag'] ?? '')); @endphp
                        <div id="omni-avatar-diag-banner" class="{{ $metaAvatarDiag !== '' ? '' : 'hidden ' }}px-2 py-1 rounded-md bg-amber-50 border border-amber-200/90 text-[9px] text-amber-900 leading-snug flex items-start justify-between gap-1.5">
                            <span id="omni-avatar-diag-text">{{ $metaAvatarDiag }}</span>
                            <button type="button" onclick="this.parentElement.classList.add('hidden')" title="ซ่อนคำแนะนำ" class="text-amber-600 hover:text-amber-900 font-bold shrink-0 px-0.5 cursor-pointer">×</button>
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
                                class="omni-thread-row w-full text-left px-2.5 py-2 hover:bg-slate-50 transition-all flex items-start gap-2 cursor-pointer {{ $isSelected ? 'bg-[#EBF5FF]/70 border-r-[3px] border-r-[#0A66C2]' : '' }}">

                                <!-- Round Customer Profile Avatar + Brand Rounded-Square App Icon -->
                                <div class="relative shrink-0 mt-0.5">
                                    <span class="omni-row-cust-avatar inline-flex">{!! $renderCustomerAvatar($th['customer_avatar'] ?? null, $th['customer_name'] ?? 'ลูกค้า', 'w-8 h-8 text-xs', $th['thread_key'] ?? '') !!}</span>
                                    <span class="absolute -bottom-0.5 -right-0.5 ring-[1.5px] ring-white rounded-[4px]" title="มาจาก {{ $cMeta['label'] }}">
                                        {!! $channelBrandTile($th['channel'], 'w-[15px] h-[15px] rounded-[4px]', 'w-2.5 h-2.5') !!}
                                    </span>
                                </div>

                                <div class="flex-1 min-w-0">
                                    <!-- Top Row: Customer Name + Time -->
                                    <div class="flex items-center justify-between gap-1.5">
                                        <span class="omni-row-name text-[11px] font-bold text-slate-900 truncate">{{ $th['customer_name'] }}</span>
                                        <span class="text-[9.5px] text-slate-400 font-medium tabular-nums shrink-0">{{ $th['time_hm'] }}</span>
                                    </div>

                                    <!-- Middle Row: Last Message Preview + Unread Dot -->
                                    <div class="flex items-center justify-between gap-1.5 mt-0.5">
                                        <p class="text-[10px] {{ $hasUnread ? 'font-bold text-slate-900' : 'text-slate-600' }} truncate">
                                            @if(($th['last_message_sender'] ?? '') === 'shop')
                                                <span class="text-slate-500 font-medium">คุณ: </span>
                                            @endif
                                            <span>{{ $th['last_message'] }}</span>
                                        </p>
                                        @if($hasUnread)
                                            <span class="px-1 py-0.2 rounded-full bg-[#0A66C2] text-white text-[8.5px] font-bold shrink-0">{{ $th['unread_count'] }}</span>
                                        @endif
                                    </div>

                                    <!-- Bottom Row: Brand/Page Profile Icon + Page/Origin Name + Queue Pill -->
                                    <div class="flex items-center flex-wrap gap-1 mt-1">
                                        @if(!empty($th['page_name']))
                                            <span class="inline-flex items-center gap-1 pl-0.5 pr-2 py-0.5 rounded-full bg-[#F0F2F5] text-slate-800 text-[9px] font-bold max-w-full">
                                                @if(!empty($th['page_avatar']))
                                                    <img src="{{ $th['page_avatar'] }}" alt="{{ $th['page_name'] }}"
                                                         onerror="this.style.display='none'; this.nextElementSibling.style.display='inline-flex';"
                                                         class="w-3.5 h-3.5 rounded-full object-cover border border-white shrink-0">
                                                    <span style="display:none">{!! $channelBrandTile($th['channel'], 'w-3.5 h-3.5 rounded-full', 'w-2 h-2') !!}</span>
                                                @else
                                                    {!! $channelBrandTile($th['channel'], 'w-3.5 h-3.5 rounded-full', 'w-2 h-2') !!}
                                                @endif
                                                <span class="truncate">{{ $th['page_name'] }}</span>
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 pl-1 pr-1.5 py-0.5 rounded bg-[#F0F2F5] text-slate-800 text-[9px] font-bold max-w-full">
                                                {!! $channelBrandTile($th['channel'], 'w-3.5 h-3.5 rounded-[3px]', 'w-2 h-2') !!}
                                                <span class="truncate">มาจาก {{ $cMeta['label'] }}</span>
                                            </span>
                                        @endif
                                        @if(!empty($th['queue_number']))
                                            <span class="px-1 py-0.2 rounded bg-slate-800 text-white text-[8.5px] font-bold">คิว {{ $th['queue_number'] }}</span>
                                        @endif
                                        @if(!empty($th['external_order_id']))
                                            <span class="px-1 py-0.2 rounded bg-slate-100 border border-slate-200 text-slate-700 text-[8.5px] font-bold">#{{ $th['external_order_id'] }}</span>
                                        @endif
                                    </div>
                                </div>
                            </button>
                        @empty
                            <div class="p-6 text-center text-[10.5px] text-slate-400">
                                ยังไม่มีแชทเข้ามา กดปุ่ม "ซิงค์แชทจาก Facebook" ด้านบนเพื่อดึงข้อความจริงจากเพจที่เชื่อมต่อ
                            </div>
                        @endforelse
                        <div id="omni-threads-empty-filtered" class="hidden p-6 text-center text-[10.5px] text-slate-400">
                            ยังไม่มีข้อความในแพลตฟอร์มหรือตัวกรองนี้
                        </div>
                    </div>
                </aside>

                <!-- COLUMN 2: CONVERSATION STREAM & META COMPOSER -->
                <main class="flex-1 flex flex-col bg-white min-w-0">
                    <!-- Active Conversation Header -->
                    <div class="bg-white px-3.5 py-1.5 border-b border-slate-200 flex items-center justify-between gap-2 shrink-0">
                        <div class="flex items-center gap-2 min-w-0">
                            <div class="shrink-0 flex items-center" id="omni-active-avatar-wrap">
                                {!! $renderCustomerAvatar($activeThread['customer_avatar'] ?? null, $activeThread['customer_name'] ?? 'ลูกค้า', 'w-7 h-7 text-[10px]', $activeThread['thread_key'] ?? '') !!}
                            </div>
                            <div class="min-w-0">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <h2 id="omni-active-customer-name" class="text-xs font-bold text-slate-900 truncate">
                                        {{ $activeThread['customer_name'] ?? 'เลือกห้องสนทนา' }}
                                    </h2>
                                    <span id="omni-active-source-badge" class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[9.5px] font-bold bg-[#F0F2F5] text-slate-700 border border-slate-200/80 shrink-0">
                                        @if(!empty($activeThread['page_name']))
                                            @if(!empty($activeThread['page_avatar']))
                                                <img src="{{ $activeThread['page_avatar'] }}" alt="{{ $activeThread['page_name'] }}" class="w-3.5 h-3.5 rounded-full object-cover shrink-0">
                                            @else
                                                {!! $channelIconSvg($activeThread['channel'] ?? 'facebook', 'w-3 h-3') !!}
                                            @endif
                                            <span>{{ $activeThread['page_name'] }}</span>
                                        @else
                                            {!! $channelIconSvg($activeThread['channel'] ?? 'web', 'w-3 h-3') !!}
                                            <span>มาจาก: {{ $actMeta['label'] }}</span>
                                        @endif
                                    </span>
                                </div>
                                <div id="omni-active-sub" class="text-[9.5px] text-slate-500 font-mono truncate">
                                    {{ $activeThread['order_no'] ?? $activeThread['thread_key'] ?? '' }}
                                </div>
                            </div>
                        </div>

                        <!-- Right Action Icons (Single-Color Monochrome Meta Toolbar) -->
                        <div class="flex items-center gap-1 shrink-0">
                            <span id="omni-dispatch-status" class="text-[9.5px] font-semibold text-slate-500 hidden sm:inline mr-1"></span>
                            <button type="button" onclick="loadOmniThread(currentOmniThreadKey)" title="รีเฟรชแชทนี้"
                                class="w-7 h-7 rounded-md hover:bg-slate-100 text-slate-600 flex items-center justify-center cursor-pointer transition-colors">
                                <svg class="w-3.5 h-3.5 stroke-current" fill="none" stroke-width="1.9" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                                </svg>
                            </button>
                            <button type="button" onclick="suggestAiDraftForActive()" title="ให้ AI ช่วยร่างคำตอบ"
                                class="w-7 h-7 rounded-md hover:bg-slate-100 text-slate-600 flex items-center justify-center cursor-pointer transition-colors">
                                <svg class="w-3.5 h-3.5 stroke-current" fill="none" stroke-width="1.9" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 3l1.8 4.2L18 9l-4.2 1.8L12 15l-1.8-4.2L6 9l4.2-1.8L12 3z"/>
                                </svg>
                            </button>
                            <button type="button" id="btn-toggle-omni-right-panel" onclick="toggleOmniRightPanel()" title="สไลด์เปิด/ปิดแถบข้อมูลและสร้างคำสั่งซื้อ"
                                class="h-7 px-2 rounded-md bg-slate-100 hover:bg-slate-200/80 text-slate-800 inline-flex items-center gap-1 text-[9.5px] font-bold cursor-pointer transition-colors">
                                <svg class="w-3.5 h-3.5 stroke-current" fill="none" stroke-width="1.9" viewBox="0 0 24 24">
                                    <rect x="3" y="4" width="18" height="16" rx="2"/>
                                    <path stroke-linecap="round" d="M15 4v16"/>
                                </svg>
                                <span id="btn-toggle-omni-right-label" class="hidden sm:inline">พับแถบขวา</span>
                            </button>
                        </div>
                    </div>

                    <!-- Messages Stream (Single click = show time · Double click = message actions) -->
                    <div id="omni-messages-stream" class="flex-1 overflow-y-auto overflow-x-hidden px-3.5 py-2.5 space-y-2 bg-white">
                        @php
                            $mediaProxyTpl = route('pos.omnichannel.messages.media', ['message' => '__MSG_ID__']);
                            $formatBubbleTextHtml = function (string $text, bool $isLightBubble = true): string {
                                if ($text === '') return '';
                                $linkCls = $isLightBubble
                                    ? 'underline text-[#0A66C2] hover:text-[#084d94] break-all [overflow-wrap:anywhere] whitespace-normal font-medium'
                                    : 'underline text-white hover:text-slate-100 break-all [overflow-wrap:anywhere] whitespace-normal font-medium';
                                $parts = preg_split('/(https?:\/\/[^\s<>"\']+)/iu', $text, -1, PREG_SPLIT_DELIM_CAPTURE);
                                if (!is_array($parts)) {
                                    return e($text);
                                }
                                $out = '';
                                foreach ($parts as $i => $part) {
                                    if ($part === '') continue;
                                    if ($i % 2 === 1) {
                                        $safeUrl = e($part);
                                        $out .= '<a href="' . $safeUrl . '" target="_blank" rel="noopener" onclick="event.stopPropagation()" class="' . $linkCls . '">' . $safeUrl . '</a>';
                                    } else {
                                        $out .= e($part);
                                    }
                                }
                                return $out;
                            };
                            $renderBubbleAttachments = function (array $mMeta, string $mType, $mId, string $primaryImg, bool $isLightBubble = true) use ($mediaProxyTpl): array {
                                $atts = is_array($mMeta['attachments'] ?? null) ? $mMeta['attachments'] : [];
                                if (empty($atts)) {
                                    $singleUrl = trim((string) ($mMeta['file_url'] ?? $mMeta['video_url'] ?? $mMeta['audio_url'] ?? ''));
                                    if ($singleUrl !== '') {
                                        $fname = trim((string) ($mMeta['file_name'] ?? 'ไฟล์แนบ'));
                                        $ext = strtoupper(trim((string) ($mMeta['ext'] ?? pathinfo((string) (parse_url($singleUrl, PHP_URL_PATH) ?: $fname), PATHINFO_EXTENSION))));
                                        $kind = !empty($mMeta['video_url']) ? 'video' : (!empty($mMeta['audio_url']) ? 'audio' : 'file');
                                        $atts[] = array_filter([
                                            'kind' => $kind,
                                            'url' => $singleUrl,
                                            'file_name' => $fname,
                                            'ext' => $ext ?: strtoupper($kind),
                                            'size_label' => $mMeta['size_label'] ?? null,
                                        ]);
                                    }
                                }

                                $hasId = $mId !== '' && $mId !== null;
                                $proxyBase = $hasId ? str_replace('__MSG_ID__', rawurlencode((string) $mId), $mediaProxyTpl) : '';
                                $hasAiSummary = !empty($mMeta['file_summary']) && is_array($mMeta['file_summary']);
                                $imageEntries = [];
                                $seenPrimary = false;
                                $hasNonImage = !empty($mMeta['link']) || !empty($mMeta['note']) || !empty($mMeta['is_sticker']);
                                $otherHtml = '';

                                foreach ($atts as $idx => $att) {
                                    if (!is_array($att)) continue;
                                    $kind = strtolower((string) ($att['kind'] ?? 'file'));
                                    $rawUrl = trim((string) ($att['url'] ?? ''));
                                    if ($rawUrl === '') continue;
                                    if ($kind !== 'image') {
                                        $hasNonImage = true;
                                    }

                                    $streamUrl = $hasId ? ($proxyBase . '?idx=' . (int) $idx) : $rawUrl;
                                    $dlUrl = $hasId ? ($proxyBase . '?idx=' . (int) $idx . '&download=1') : $rawUrl;
                                    $fName = trim((string) ($att['file_name'] ?? 'ไฟล์แนบ')) ?: 'ไฟล์แนบ';
                                    $ext = strtoupper(trim((string) ($att['ext'] ?? pathinfo((string) (parse_url($rawUrl, PHP_URL_PATH) ?: $fName), PATHINFO_EXTENSION))));
                                    if ($ext === '') $ext = strtoupper($kind === 'file' ? 'FILE' : $kind);
                                    $sizeLbl = trim((string) ($att['size_label'] ?? ($mMeta['size_label'] ?? '')));
                                    $metaLine = trim(($sizeLbl !== '' ? $sizeLbl . ' · ' : '') . $ext);

                                    if ($kind === 'image') {
                                        if ($primaryImg !== '' && $rawUrl === $primaryImg) $seenPrimary = true;
                                        $imageEntries[] = [
                                            'idx' => (int) $idx,
                                            'url' => $rawUrl,
                                            'stream_url' => $streamUrl,
                                            'file_name' => $fName,
                                            'ext' => $ext,
                                            'size_label' => $sizeLbl,
                                            'mime_type' => (string) ($att['mime_type'] ?? 'image/jpeg'),
                                        ];
                                    } elseif ($kind === 'video') {
                                        $otherHtml .= '<div onclick="event.stopPropagation()" class="mt-1.5 rounded-lg overflow-hidden border border-slate-200/90 bg-slate-950 text-white">'
                                            . '<video controls playsinline preload="metadata" src="' . e($streamUrl) . '" class="max-h-44 w-full bg-black"></video>'
                                            . '<div class="px-2 py-1 bg-slate-900 flex items-center justify-between gap-2 text-[9.5px]">'
                                            . '<span class="truncate text-slate-200">' . e($fName) . ($sizeLbl !== '' ? ' · ' . e($sizeLbl) : '') . '</span>'
                                            . '<button type="button" onclick="openMediaViewerModal(this.closest(\'.omni-msg-item\'), ' . (int) $idx . ', event)" class="shrink-0 font-bold text-white hover:underline cursor-pointer">ขยาย ↗</button>'
                                            . '</div></div>';
                                    } elseif ($kind === 'audio') {
                                        $otherHtml .= '<div onclick="event.stopPropagation()" class="mt-1.5 rounded-lg bg-white border border-slate-200/90 p-2 text-slate-900 min-w-[200px]">'
                                            . '<div class="flex items-center justify-between gap-2 text-[9.5px] font-bold text-slate-700 mb-1">'
                                            . '<span class="truncate">🔊 ' . e($fName) . '</span>'
                                            . '<span class="text-slate-400 shrink-0">' . e($metaLine) . '</span>'
                                            . '</div>'
                                            . '<audio controls preload="metadata" src="' . e($streamUrl) . '" class="w-full h-7"></audio>'
                                            . '</div>';
                                    } else {
                                        $aiBadge = $hasAiSummary ? '<span class="inline-flex items-center px-1 py-0.2 rounded bg-emerald-50 text-emerald-700 border border-emerald-200 text-[8.5px] font-bold">✓ AI อ่านแล้ว</span>' : '';
                                        $otherHtml .= '<div onclick="event.stopPropagation()" class="mt-1.5 rounded-lg bg-white hover:bg-slate-50 border border-slate-200/90 p-2 flex items-center gap-2 text-slate-900 w-full max-w-full min-w-0 shadow-2xs">'
                                            . '<div class="w-7 h-7 rounded-full bg-slate-100 border border-slate-200 flex items-center justify-center shrink-0 font-extrabold text-[9px] text-slate-800">' . e(substr($ext, 0, 4)) . '</div>'
                                            . '<div class="min-w-0 flex-1">'
                                            . '<div class="text-[10.5px] font-bold text-slate-900 break-words [overflow-wrap:anywhere] leading-snug">' . e($fName) . '</div>'
                                            . '<div class="flex items-center gap-1 flex-wrap text-[9.5px] text-slate-500 mt-0.5"><span>' . e($metaLine) . '</span>' . $aiBadge . '</div>'
                                            . '</div>'
                                            . '<div class="flex items-center gap-1 shrink-0">'
                                            . '<button type="button" onclick="openMediaViewerModal(this.closest(\'.omni-msg-item\'), ' . (int) $idx . ', event)" class="px-1.5 py-0.5 rounded-md bg-slate-900 hover:bg-slate-800 text-white text-[9px] font-bold cursor-pointer transition">เปิดอ่าน</button>'
                                            . '<a href="' . e($dlUrl) . '" target="_blank" rel="noopener" title="ดาวน์โหลดไฟล์" class="w-6 h-6 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-700 flex items-center justify-center text-[10px] font-bold">↓</a>'
                                            . '</div></div>';
                                    }
                                }

                                if ($primaryImg !== '' && !$seenPrimary) {
                                    array_unshift($imageEntries, [
                                        'idx' => 0,
                                        'url' => $primaryImg,
                                        'stream_url' => $hasId ? ($proxyBase . '?idx=0') : $primaryImg,
                                        'file_name' => (string) ($mMeta['file_name'] ?? 'รูปภาพจากแชท'),
                                        'ext' => (string) ($mMeta['ext'] ?? 'JPG'),
                                        'size_label' => (string) ($mMeta['size_label'] ?? ''),
                                        'mime_type' => 'image/jpeg',
                                    ]);
                                }

                                if (count($imageEntries) >= 2) {
                                    $gridMargin = $otherHtml !== '' ? 'mt-1.5 ' : '';
                                    $gridHtml = '<div class="grid grid-cols-2 gap-0.5 ' . $gridMargin . 'w-[228px] max-w-full rounded-xl overflow-hidden bg-white">';
                                    foreach ($imageEntries as $ie) {
                                        $gridHtml .= '<button type="button" class="omni-album-tile aspect-square w-full overflow-hidden bg-slate-100 block cursor-zoom-in relative group/img" '
                                            . 'data-msg-id="' . e((string) $mId) . '" data-att-idx="' . (int) $ie['idx'] . '" data-url="' . e($ie['url']) . '" '
                                            . 'data-title="' . e($ie['file_name']) . '" data-ext="' . e($ie['ext']) . '" data-size-label="' . e($ie['size_label']) . '" data-mime="' . e($ie['mime_type']) . '" '
                                            . 'onclick="openAlbumTileViewer(this, event)">'
                                            . '<img src="' . e($ie['url']) . '" data-proxy-src="' . e($ie['stream_url'] ?? $ie['url']) . '" referrerpolicy="no-referrer" onerror="omniHandleImgFallback(this, false)" alt="img" class="w-full h-full object-cover group-hover/img:scale-105 transition duration-200">'
                                            . '</button>';
                                    }
                                    $gridHtml .= '</div>';
                                    $otherHtml .= $gridHtml;
                                }

                                if (!empty($mMeta['link'])) {
                                    $linkColor = $isLightBubble ? 'text-[#0A66C2] hover:text-[#084d94]' : 'text-white hover:text-slate-100';
                                    $otherHtml .= '<a href="' . e((string) $mMeta['link']) . '" target="_blank" rel="noopener" onclick="event.stopPropagation()" class="mt-1 block text-[10px] font-bold underline ' . $linkColor . ' break-all [overflow-wrap:anywhere] whitespace-normal leading-snug">' . e((string) $mMeta['link']) . ' ↗</a>';
                                }
                                if (!empty($mMeta['note']) && $mType === 'attachment') {
                                    $otherHtml .= '<div class="mt-1 text-[9px] text-slate-500 break-words [overflow-wrap:anywhere]">' . e((string) $mMeta['note']) . '</div>';
                                }

                                $singleImgIdx = (count($imageEntries) === 1) ? (int) $imageEntries[0]['idx'] : 0;
                                return [
                                    'html' => $otherHtml,
                                    'has_non_image' => $hasNonImage,
                                    'has_multi_images' => count($imageEntries) >= 2,
                                    'single_img_url' => (count($imageEntries) === 1) ? $imageEntries[0]['url'] : '',
                                    'single_img_stream_url' => (count($imageEntries) === 1) ? ($imageEntries[0]['stream_url'] ?? $imageEntries[0]['url']) : '',
                                    'single_img_idx' => $singleImgIdx,
                                ];
                            };

                            $normalizedFeed = [];
                            foreach (($presentedMessages ?? $messages) as $rawItem) {
                                $mArr = is_array($rawItem)
                                    ? $rawItem
                                    : app(\App\Services\OmnichannelChatService::class)->presentChatMessage(
                                        $rawItem,
                                        $activeThread['page_name'] ?? null,
                                        $activeThread['channel'] ?? 'web'
                                    );
                                $mArr['_ts'] = !empty($mArr['iso_at']) ? strtotime((string) $mArr['iso_at']) : (!empty($mArr['created_at']) ? strtotime((string) $mArr['created_at']) : 0);
                                $mMeta = is_array($mArr['meta_payload'] ?? null) ? $mArr['meta_payload'] : [];
                                $atts = is_array($mMeta['attachments'] ?? null) ? $mMeta['attachments'] : [];
                                $nonImgAtts = array_filter($atts, fn ($a) => is_array($a) && strtolower((string) ($a['kind'] ?? 'file')) !== 'image');
                                $mArr['_is_pure_photo'] = in_array((string) ($mArr['message_type'] ?? 'text'), ['text', 'attachment'], true)
                                    && trim((string) ($mArr['message'] ?? '')) === ''
                                    && trim((string) ($mArr['image_url'] ?? '')) !== ''
                                    && empty($mMeta['is_sticker'])
                                    && empty($mMeta['file_url'])
                                    && empty($mMeta['video_url'])
                                    && empty($mMeta['audio_url'])
                                    && empty($mMeta['link'])
                                    && empty($mMeta['slip_details'])
                                    && empty($nonImgAtts);
                                $normalizedFeed[] = $mArr;
                            }

                            $groupedFeed = [];
                            foreach ($normalizedFeed as $item) {
                                $lastIdx = count($groupedFeed) - 1;
                                if ($lastIdx >= 0 && $groupedFeed[$lastIdx]['kind'] === 'photo_run' && $item['_is_pure_photo']) {
                                    $prev = end($groupedFeed[$lastIdx]['items']);
                                    if (($prev['sender'] ?? 'customer') === ($item['sender'] ?? 'customer')
                                        && abs((int) ($item['_ts'] ?? 0) - (int) ($prev['_ts'] ?? 0)) <= 120) {
                                        $groupedFeed[$lastIdx]['items'][] = $item;
                                        continue;
                                    }
                                }
                                $groupedFeed[] = [
                                    'kind' => $item['_is_pure_photo'] ? 'photo_run' : 'single',
                                    'items' => [$item],
                                ];
                            }
                        @endphp
                        @foreach($groupedFeed as $grp)
                            @if($grp['kind'] === 'photo_run' && count($grp['items']) >= 2)
                                @php
                                    $firstM = $grp['items'][0];
                                    $lastM = end($grp['items']);
                                    $gSender = $firstM['sender'] ?? 'customer';
                                    $gSenderDisplay = $firstM['sender_display'] ?? ($gSender === 'shop' ? ($activeThread['page_name'] ?? 'แอดมินร้าน') : 'ลูกค้า');
                                    $gCustAvatar = (string) ($firstM['customer_avatar'] ?? ($activeThread['customer_avatar'] ?? ''));
                                    $gTimeFull = (string) ($lastM['time_full'] ?? ($lastM['time_hm'] ?? ''));
                                    $albumTiles = [];
                                    foreach ($grp['items'] as $gm) {
                                        $gmMeta = is_array($gm['meta_payload'] ?? null) ? $gm['meta_payload'] : [];
                                        $gmAtts = is_array($gmMeta['attachments'] ?? null) ? $gmMeta['attachments'] : [];
                                        $gmMetaJson = json_encode($gmMeta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}';
                                        $gmTime = (string) ($gm['time_full'] ?? ($gm['time_hm'] ?? ''));
                                        $gmId = $gm['id'] ?? '';
                                        $gmProxyBase = ($gmId !== '' && $gmId !== null) ? str_replace('__MSG_ID__', rawurlencode((string) $gmId), $mediaProxyTpl) : '';
                                        $pushed = false;
                                        foreach ($gmAtts as $gIdx => $ga) {
                                            if (is_array($ga) && strtolower((string) ($ga['kind'] ?? '')) === 'image' && !empty($ga['url'])) {
                                                $gUrl = (string) $ga['url'];
                                                $albumTiles[] = [
                                                    'msg_id' => $gmId,
                                                    'att_idx' => (int) $gIdx,
                                                    'url' => $gUrl,
                                                    'stream_url' => $gmProxyBase !== '' ? ($gmProxyBase . '?idx=' . (int) $gIdx) : $gUrl,
                                                    'file_name' => (string) ($ga['file_name'] ?? 'รูปภาพจากแชท'),
                                                    'ext' => (string) ($ga['ext'] ?? 'JPG'),
                                                    'size_label' => (string) ($ga['size_label'] ?? ($gmMeta['size_label'] ?? '')),
                                                    'mime_type' => (string) ($ga['mime_type'] ?? 'image/jpeg'),
                                                    'time_full' => $gmTime,
                                                    'meta_json' => $gmMetaJson,
                                                ];
                                                $pushed = true;
                                            }
                                        }
                                        if (!$pushed && !empty($gm['image_url'])) {
                                            $gUrl = (string) $gm['image_url'];
                                            $albumTiles[] = [
                                                'msg_id' => $gmId,
                                                'att_idx' => 0,
                                                'url' => $gUrl,
                                                'stream_url' => $gmProxyBase !== '' ? ($gmProxyBase . '?idx=0') : $gUrl,
                                                'file_name' => (string) ($gmMeta['file_name'] ?? 'รูปภาพจากแชท'),
                                                'ext' => (string) ($gmMeta['ext'] ?? 'JPG'),
                                                'size_label' => (string) ($gmMeta['size_label'] ?? ''),
                                                'mime_type' => 'image/jpeg',
                                                'time_full' => $gmTime,
                                                'meta_json' => $gmMetaJson,
                                            ];
                                        }
                                    }
                                @endphp
                                <div class="omni-msg-item omni-album-group flex {{ $gSender === 'shop' ? 'flex-col items-end' : 'items-end gap-2' }} group"
                                     data-msg-id="{{ $lastM['id'] ?? '' }}"
                                     data-msg-type="album"
                                     data-msg-sender="{{ $gSender }}"
                                     data-msg-name="{{ $gSenderDisplay }}"
                                     data-msg-text=""
                                     data-msg-image="{{ $albumTiles[0]['url'] ?? '' }}"
                                     data-msg-meta="{}"
                                     data-msg-time-hm="{{ $lastM['time_hm'] ?? '' }}"
                                     data-msg-time-full="{{ $gTimeFull }}">
                                    @if($gSender !== 'shop')
                                        <div class="shrink-0 mb-3 flex items-center">
                                            {!! $renderCustomerAvatar($gCustAvatar, $gSenderDisplay ?: 'ลูกค้า', 'w-6 h-6 text-[9.5px]', $activeThread['thread_key'] ?? '') !!}
                                        </div>
                                        <div class="flex flex-col items-start max-w-[75%] min-w-0">
                                    @endif
                                    <div onclick="handleMsgBubbleClick(this.closest('.omni-msg-item'), event)"
                                         title="คลิก 1 ครั้งดูเวลา · คลิกที่รูปเพื่อดูขนาดเต็ม · ดับเบิลคลิกที่รูปเพื่อจัดการ"
                                         class="omni-msg-bubble bg-transparent p-0 cursor-pointer transition">
                                        <div class="grid grid-cols-2 gap-0.5 w-[228px] max-w-full rounded-xl overflow-hidden bg-white">
                                            @foreach($albumTiles as $t)
                                                <button type="button"
                                                    class="omni-album-tile aspect-square w-full overflow-hidden bg-slate-100 block cursor-zoom-in relative group/img"
                                                    data-msg-id="{{ $t['msg_id'] }}"
                                                    data-att-idx="{{ $t['att_idx'] }}"
                                                    data-url="{{ $t['url'] }}"
                                                    data-title="{{ $t['file_name'] }}"
                                                    data-ext="{{ $t['ext'] }}"
                                                    data-size-label="{{ $t['size_label'] }}"
                                                    data-mime="{{ $t['mime_type'] }}"
                                                    data-time-full="{{ $t['time_full'] }}"
                                                    data-meta="{{ $t['meta_json'] }}"
                                                    onclick="openAlbumTileViewer(this, event)"
                                                    ondblclick="openTileMessageActionModal(this, event)">
                                                    <img src="{{ $t['url'] }}" data-proxy-src="{{ $t['stream_url'] ?? $t['url'] }}" referrerpolicy="no-referrer" onerror="omniHandleImgFallback(this, false)" alt="img" class="w-full h-full object-cover group-hover/img:scale-105 transition duration-200">
                                                </button>
                                            @endforeach
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-1 text-[9px] text-slate-400 mt-0.5 px-1">
                                        <span>{{ $gSender === 'shop' ? 'ส่งโดย ' . $gSenderDisplay : $gSenderDisplay }} · {{ count($albumTiles) }} รูป</span>
                                        <span class="omni-msg-time hidden text-slate-600 font-semibold">· {{ $gTimeFull }}</span>
                                    </div>
                                    @if($gSender !== 'shop')
                                        </div>
                                    @endif
                                </div>
                            @else
                            @php
                                $mArr = $grp['items'][0];
                                $mId = $mArr['id'] ?? '';
                                $mSender = $mArr['sender'] ?? 'customer';
                                $mSenderDisplay = $mArr['sender_display'] ?? ($mSender === 'shop' ? ($activeThread['page_name'] ?? 'แอดมินร้าน') : 'ลูกค้า');
                                $mText = (string) ($mArr['message'] ?? '');
                                $mImg = (string) ($mArr['image_url'] ?? '');
                                $mType = (string) ($mArr['message_type'] ?? 'text');
                                $mMeta = is_array($mArr['meta_payload'] ?? null) ? $mArr['meta_payload'] : [];
                                $mCustAvatar = (string) ($mArr['customer_avatar'] ?? ($activeThread['customer_avatar'] ?? ''));
                                $mTimeHm = (string) ($mArr['time_hm'] ?? '');
                                $mTimeFull = (string) ($mArr['time_full'] ?? $mTimeHm);
                                $mMetaJson = json_encode($mMeta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}';
                            @endphp

                            @if($mType === 'system')
                                <div class="omni-msg-item flex flex-col items-center py-1 group"
                                     data-msg-id="{{ $mId }}"
                                     data-msg-type="system"
                                     data-msg-sender="{{ $mSender }}"
                                     data-msg-name="แจ้งเตือนระบบ Meta"
                                     data-msg-text="{{ $mText }}"
                                     data-msg-image=""
                                     data-msg-meta="{{ $mMetaJson }}"
                                     data-msg-time-hm="{{ $mTimeHm }}"
                                     data-msg-time-full="{{ $mTimeFull }}">
                                    <div onclick="handleMsgBubbleClick(this.closest('.omni-msg-item'), event)"
                                         ondblclick="openMessageActionModal(this.closest('.omni-msg-item'), event)"
                                         title="คลิก 1 ครั้งดูเวลา · คลิก 2 ครั้งตั้งค่าข้อความ"
                                         class="omni-msg-bubble max-w-[85%] min-w-0 break-words [overflow-wrap:anywhere] rounded-xl px-2.5 py-1 text-center bg-slate-100/90 hover:bg-slate-200/80 border border-slate-200/80 text-[10px] text-slate-600 cursor-pointer transition select-text">
                                        <div>{{ $mText }}</div>
                                        @if(!empty($mMeta['sub_text']))
                                            <div class="text-[8.5px] text-slate-400 mt-0.5">{{ $mMeta['sub_text'] }}</div>
                                        @endif
                                    </div>
                                    <span class="omni-msg-time hidden text-[8.5px] text-slate-500 font-semibold mt-0.5">{{ $mTimeFull ?: $mTimeHm }}</span>
                                </div>
                            @elseif($mType === 'slip_card')
                                @php
                                    $slipPreviewImg = (string) ($mMeta['slip_image'] ?? $mImg);
                                    $slipAmt = trim((string) ($mMeta['amount'] ?? ($mMeta['slip_details']['amount'] ?? '')));
                                    $slipPayer = trim((string) ($mMeta['payer'] ?? ($mMeta['slip_details']['sender_name'] ?? $mSenderDisplay)));
                                    $slipDetails = is_array($mMeta['slip_details'] ?? null) ? $mMeta['slip_details'] : [];
                                @endphp
                                <div class="omni-msg-item flex {{ $mSender === 'shop' ? 'flex-col items-end' : 'items-end gap-1.5' }} group"
                                     data-msg-id="{{ $mId }}"
                                     data-msg-type="slip_card"
                                     data-msg-sender="{{ $mSender }}"
                                     data-msg-name="{{ $mSenderDisplay }}"
                                     data-msg-text="{{ $mText }}"
                                     data-msg-image="{{ $slipPreviewImg }}"
                                     data-msg-meta="{{ $mMetaJson }}"
                                     data-msg-time-hm="{{ $mTimeHm }}"
                                     data-msg-time-full="{{ $mTimeFull }}">
                                    @if($mSender !== 'shop')
                                        <div class="shrink-0 mb-3 flex items-center">
                                            {!! $renderCustomerAvatar($mCustAvatar, $mSenderDisplay ?: 'ลูกค้า', 'w-6 h-6 text-[9.5px]', $activeThread['thread_key'] ?? '') !!}
                                        </div>
                                        <div class="flex flex-col items-start max-w-[82%]">
                                    @endif
                                    <div onclick="handleMsgBubbleClick(this.closest('.omni-msg-item'), event)"
                                         ondblclick="openMessageActionModal(this.closest('.omni-msg-item'), event)"
                                         title="คลิก 1 ครั้งดูเวลา · คลิก 2 ครั้งตั้งค่าข้อความ"
                                         class="omni-msg-bubble w-[244px] max-w-full bg-[#F0F2F5] hover:bg-slate-200/80 border border-slate-200/90 text-slate-900 rounded-xl overflow-hidden cursor-pointer transition select-text">
                                        @if($slipPreviewImg !== '')
                                            @php $slipProxyUrl = ($mId !== '' && $mId !== null) ? (str_replace('__MSG_ID__', rawurlencode((string) $mId), $mediaProxyTpl) . '?idx=0') : ''; @endphp
                                            <img src="{{ $slipPreviewImg }}" @if($slipProxyUrl !== '') data-proxy-src="{{ $slipProxyUrl }}" @endif referrerpolicy="no-referrer" onerror="omniHandleImgFallback(this, false)" alt="สลิปโอนเงิน" class="w-full max-h-48 object-cover border-b border-slate-200/80 bg-white">
                                        @endif
                                        <div class="p-2.5">
                                            <div class="flex items-start gap-2">
                                                <div class="w-7 h-7 rounded-full bg-[#10B981] text-white font-black text-xs flex items-center justify-center shrink-0">฿</div>
                                                <div class="min-w-0">
                                                    <div class="text-[11px] font-bold text-slate-900 leading-snug">{{ $mMeta['title'] ?? 'ตรวจสอบยืนยันสลิปธนาคารแล้ว' }}</div>
                                                    <div class="text-[10px] text-slate-600 leading-snug mt-0.5">
                                                        {{ $slipPayer !== '' ? $slipPayer . ' ' : '' }}โอนเงินจำนวน {{ $slipAmt !== '' ? '฿' . $slipAmt : '' }} ให้แก่คุณ
                                                    </div>
                                                    @if(!empty($mMeta['bank_name']) || !empty($slipDetails['bank_name']) || !empty($mMeta['ref_no']) || !empty($slipDetails['ref_no']))
                                                        <div class="text-[9px] font-semibold text-slate-700 mt-0.5">
                                                            {{ $slipDetails['bank_name'] ?? ($mMeta['bank_name'] ?? 'ธนาคาร') }}
                                                            @if(!empty($slipDetails['ref_no']) || !empty($mMeta['ref_no']))
                                                                · Ref: {{ $slipDetails['ref_no'] ?? $mMeta['ref_no'] }}
                                                            @endif
                                                        </div>
                                                    @elseif($slipPreviewImg === '' && !empty($mMeta['note']))
                                                        <div class="text-[9px] text-slate-500 mt-0.5 leading-snug">{{ $mMeta['note'] }}</div>
                                                    @endif
                                                </div>
                                            </div>
                                            <button type="button" onclick="openSlipDetailModal(this.closest('.omni-msg-item'), event)"
                                                    class="w-full mt-2 py-1.5 rounded-lg bg-slate-200/85 hover:bg-slate-300/80 text-slate-900 text-[10px] font-bold text-center cursor-pointer transition">
                                                ดูรายละเอียด
                                            </button>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-1 text-[9px] text-slate-400 mt-0.5 px-1">
                                        <span>{{ $mSender === 'shop' ? 'ส่งโดย ' . $mSenderDisplay : $mSenderDisplay }}</span>
                                        <span class="omni-msg-time hidden text-slate-600 font-semibold">· {{ $mTimeFull ?: $mTimeHm }}</span>
                                    </div>
                                    @if($mSender !== 'shop')
                                        </div>
                                    @endif
                                </div>
                            @elseif($mType === 'transfer_card')
                                <div class="omni-msg-item flex {{ $mSender === 'shop' ? 'flex-col items-end' : 'items-end gap-1.5' }} group"
                                     data-msg-id="{{ $mId }}"
                                     data-msg-type="transfer_card"
                                     data-msg-sender="{{ $mSender }}"
                                     data-msg-name="{{ $mSenderDisplay }}"
                                     data-msg-text="{{ $mText }}"
                                     data-msg-image="{{ $mImg }}"
                                     data-msg-meta="{{ $mMetaJson }}"
                                     data-msg-time-hm="{{ $mTimeHm }}"
                                     data-msg-time-full="{{ $mTimeFull }}">
                                    @if($mSender !== 'shop')
                                        <div class="shrink-0 mb-3 flex items-center">
                                            {!! $renderCustomerAvatar($mCustAvatar, $mSenderDisplay ?: 'ลูกค้า', 'w-6 h-6 text-[9.5px]', $activeThread['thread_key'] ?? '') !!}
                                        </div>
                                        <div class="flex flex-col items-start max-w-[75%]">
                                    @endif
                                    <div onclick="handleMsgBubbleClick(this.closest('.omni-msg-item'), event)"
                                         ondblclick="openMessageActionModal(this.closest('.omni-msg-item'), event)"
                                         title="คลิก 1 ครั้งดูเวลา · คลิก 2 ครั้งตั้งค่าข้อความ"
                                         class="omni-msg-bubble w-[238px] max-w-full bg-[#F0F2F5] hover:bg-slate-200/80 border border-slate-200/90 text-slate-900 rounded-xl p-2.5 cursor-pointer transition select-text">
                                        <div class="flex items-start gap-2">
                                            <div class="w-7 h-7 rounded-full bg-white border border-slate-200 text-slate-900 font-black text-xs flex items-center justify-center shrink-0">฿</div>
                                            <div class="min-w-0">
                                                <div class="text-[11px] font-bold text-slate-900 leading-snug">{{ $mMeta['title'] ?? 'ส่งคำขอให้โอนแล้ว' }}</div>
                                                <div class="text-[10px] text-slate-600">{{ $mMeta['method'] ?? 'PromptPay' }}</div>
                                                @if(!empty($mMeta['account_number']))
                                                    <div class="text-[10px] font-bold text-slate-900 mt-0.5">เลขบัญชี {{ $mMeta['account_number'] }}</div>
                                                @endif
                                                @if(!empty($mMeta['amount']))
                                                    <div class="text-[10px] font-bold text-slate-900 mt-0.5">ยอดโอน ฿{{ $mMeta['amount'] }}</div>
                                                @endif
                                            </div>
                                        </div>
                                        @if(empty($mMeta['account_number']) && !empty($mMeta['note']))
                                            <div class="mt-1.5 text-[9px] text-slate-500 leading-snug">{{ $mMeta['note'] }}</div>
                                        @endif
                                        <div class="mt-2 pt-1.5 border-t border-slate-200/90 flex items-center justify-between text-[9.5px] font-semibold text-slate-500">
                                            <span>คำขอโอนเงิน Messenger</span>
                                            <span class="text-slate-900 font-bold">{{ $mMeta['method'] ?? 'PromptPay' }}</span>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-1 text-[9px] text-slate-400 mt-0.5 px-1">
                                        <span>{{ $mSender === 'shop' ? 'ส่งโดย ' . $mSenderDisplay : $mSenderDisplay }}</span>
                                        <span class="omni-msg-time hidden text-slate-600 font-semibold">· {{ $mTimeFull ?: $mTimeHm }}</span>
                                    </div>
                                    @if($mSender !== 'shop')
                                        </div>
                                    @endif
                                </div>
                            @elseif($mSender === 'shop')
                                <div class="omni-msg-item flex flex-col items-end group"
                                     data-msg-id="{{ $mId }}"
                                     data-msg-type="{{ $mType }}"
                                     data-msg-sender="shop"
                                     data-msg-name="{{ $mSenderDisplay }}"
                                     data-msg-text="{{ $mText }}"
                                     data-msg-image="{{ $mImg }}"
                                     data-msg-meta="{{ $mMetaJson }}"
                                     data-msg-time-hm="{{ $mTimeHm }}"
                                     data-msg-time-full="{{ $mTimeFull }}">
                                    @php
                                        $shopIsLight = $mType === 'attachment';
                                        $shopAttData = $renderBubbleAttachments($mMeta, $mType, $mId, $mImg, $shopIsLight);
                                        $shopHasPhotos = $shopAttData['has_multi_images'] || $shopAttData['single_img_url'] !== '';
                                        $shopPurePhoto = ($mText === '') && !$shopAttData['has_non_image'] && $shopHasPhotos;
                                        $shopSplitPhoto = ($mText !== '') && !$shopAttData['has_non_image'] && $shopHasPhotos;
                                        $shopPillCls = $shopIsLight
                                            ? 'bg-[#F0F2F5] hover:bg-slate-200/80 border border-slate-200/90 text-slate-900'
                                            : 'bg-[#0084FF] hover:brightness-95 text-white shadow-2xs';
                                    @endphp
                                    <div onclick="handleMsgBubbleClick(this.closest('.omni-msg-item'), event)"
                                         ondblclick="openMessageActionModal(this.closest('.omni-msg-item'), event)"
                                         title="คลิก 1 ครั้งดูเวลา · คลิก 2 ครั้งตั้งค่าข้อความ"
                                         class="omni-msg-bubble max-w-[75%] min-w-0 {{ ($shopPurePhoto || $shopSplitPhoto) ? 'bg-transparent p-0 flex flex-col items-end gap-1' : $shopPillCls . ' rounded-xl px-3 py-1.5' }} text-[11px] leading-snug cursor-pointer transition select-text">
                                        @if($mText !== '')
                                            <div class="{{ $shopSplitPhoto ? $shopPillCls . ' rounded-xl px-3 py-1.5 max-w-full ' : '' }}whitespace-pre-line break-words [overflow-wrap:anywhere]">{!! $formatBubbleTextHtml($mText, $shopIsLight) !!}</div>
                                        @endif
                                        {!! $shopAttData['html'] !!}
                                        @if(!$shopAttData['has_multi_images'] && $shopAttData['single_img_url'] !== '')
                                            <img src="{{ $shopAttData['single_img_url'] }}" data-proxy-src="{{ $shopAttData['single_img_stream_url'] ?? $shopAttData['single_img_url'] }}" referrerpolicy="no-referrer" onerror="omniHandleImgFallback(this, false)" alt="img" onclick="openMediaViewerModal(this.closest('.omni-msg-item'), {{ $shopAttData['single_img_idx'] }}, event)" class="{{ ($shopPurePhoto || $shopSplitPhoto) ? 'rounded-xl shadow-2xs' : 'mt-1.5 rounded-lg' }} max-h-48 max-w-full object-cover cursor-zoom-in hover:brightness-95 transition">
                                        @endif
                                    </div>
                                    <div class="flex items-center gap-1 text-[9px] text-slate-400 mt-0.5 px-1">
                                        <span>ส่งโดย {{ $mSenderDisplay }}</span>
                                        <span class="omni-msg-time hidden text-slate-600 font-semibold">· {{ $mTimeFull ?: $mTimeHm }}</span>
                                    </div>
                                </div>
                            @else
                                <div class="omni-msg-item flex items-end gap-1.5 group"
                                     data-msg-id="{{ $mId }}"
                                     data-msg-type="{{ $mType }}"
                                     data-msg-sender="customer"
                                     data-msg-name="{{ $mSenderDisplay }}"
                                     data-msg-text="{{ $mText }}"
                                     data-msg-image="{{ $mImg }}"
                                     data-msg-meta="{{ $mMetaJson }}"
                                     data-msg-time-hm="{{ $mTimeHm }}"
                                     data-msg-time-full="{{ $mTimeFull }}">
                                    <div class="shrink-0 mb-3 flex items-center">
                                        {!! $renderCustomerAvatar($mCustAvatar, $mSenderDisplay ?: 'ลูกค้า', 'w-6 h-6 text-[9.5px]', $activeThread['thread_key'] ?? '') !!}
                                    </div>
                                    @php
                                        $custAttData = $renderBubbleAttachments($mMeta, $mType, $mId, $mImg, true);
                                        $custHasPhotos = $custAttData['has_multi_images'] || $custAttData['single_img_url'] !== '';
                                        $custPurePhoto = ($mText === '') && !$custAttData['has_non_image'] && $custHasPhotos;
                                        $custSplitPhoto = ($mText !== '') && !$custAttData['has_non_image'] && $custHasPhotos;
                                        $custPillCls = 'bg-[#F0F2F5] hover:bg-slate-200/80 text-slate-900';
                                    @endphp
                                    <div class="flex flex-col items-start max-w-[75%] min-w-0">
                                        <div onclick="handleMsgBubbleClick(this.closest('.omni-msg-item'), event)"
                                             ondblclick="openMessageActionModal(this.closest('.omni-msg-item'), event)"
                                             title="คลิก 1 ครั้งดูเวลา · คลิก 2 ครั้งตั้งค่าข้อความ"
                                             class="omni-msg-bubble max-w-full min-w-0 {{ ($custPurePhoto || $custSplitPhoto) ? 'bg-transparent p-0 flex flex-col items-start gap-1' : $custPillCls . ' rounded-xl px-3 py-1.5' }} text-[11px] leading-snug cursor-pointer transition select-text">
                                            @if($mText !== '')
                                                <div class="{{ $custSplitPhoto ? $custPillCls . ' rounded-xl px-3 py-1.5 max-w-full ' : '' }}whitespace-pre-line break-words [overflow-wrap:anywhere]">{!! $formatBubbleTextHtml($mText, true) !!}</div>
                                            @endif
                                            {!! $custAttData['html'] !!}
                                            @if(!$custAttData['has_multi_images'] && $custAttData['single_img_url'] !== '')
                                                <img src="{{ $custAttData['single_img_url'] }}" data-proxy-src="{{ $custAttData['single_img_stream_url'] ?? $custAttData['single_img_url'] }}" referrerpolicy="no-referrer" onerror="omniHandleImgFallback(this, false)" alt="img" onclick="openMediaViewerModal(this.closest('.omni-msg-item'), {{ $custAttData['single_img_idx'] }}, event)" class="{{ ($custPurePhoto || $custSplitPhoto) ? 'rounded-xl shadow-2xs' : 'mt-1.5 rounded-lg' }} max-h-48 max-w-full object-cover cursor-zoom-in hover:brightness-95 transition">
                                                @if(!empty($mMeta['slip_details']['amount']) || !empty($mMeta['slip_details']['ref_no']))
                                                    <button type="button" onclick="openSlipDetailModal(this.closest('.omni-msg-item'), event)"
                                                            class="w-full {{ ($custPurePhoto || $custSplitPhoto) ? '' : 'mt-1.5 ' }}py-1 px-2 rounded-lg bg-[#F0F2F5] hover:bg-slate-200/80 border border-slate-200/90 text-left flex items-center justify-between gap-1.5 text-[9.5px] font-bold text-slate-800 cursor-pointer transition">
                                                        <span>฿ {{ !empty($mMeta['slip_details']['amount']) ? 'สลิป ฿' . $mMeta['slip_details']['amount'] : 'รายละเอียดสลิป' }}</span>
                                                        <span class="text-[#0A66C2]">ดูรายละเอียด ↗</span>
                                                    </button>
                                                @else
                                                    <button type="button" onclick="openSlipDetailModal(this.closest('.omni-msg-item'), event)"
                                                            class="w-full {{ ($custPurePhoto || $custSplitPhoto) ? '' : 'mt-1.5 ' }}py-1 px-2 rounded-lg bg-[#F0F2F5] hover:bg-slate-200/80 border border-slate-200/90 text-[9.5px] font-bold text-slate-700 text-center cursor-pointer transition">
                                                        ดูรายละเอียด / ตรวจสลิป
                                                    </button>
                                                @endif
                                            @endif
                                        </div>
                                        <div class="flex items-center gap-1 text-[9px] text-slate-400 mt-0.5 px-1">
                                            <span>{{ $mSenderDisplay }}</span>
                                            <span class="omni-msg-time hidden text-slate-600 font-semibold">· {{ $mTimeFull ?: $mTimeHm }}</span>
                                        </div>
                                    </div>
                                </div>
                            @endif
                            @endif
                        @endforeach
                    </div>

                    <!-- Suggested Reply & Composer Box (Meta Business Suite Bottom Style) -->
                    <div class="bg-white border-t border-slate-200 px-3 pt-1.5 pb-2 space-y-1.5 shrink-0">
                        <!-- Reply Quote Banner (Shown when user chooses ตอบกลับ from message modal) -->
                        <div id="omni-reply-quote-bar" class="hidden items-center justify-between gap-1.5 px-2.5 py-1 rounded-lg bg-slate-100 border border-slate-200 text-[10px]">
                            <div class="min-w-0 flex items-center gap-1.5">
                                <span class="w-1 h-5 rounded-full bg-slate-900 shrink-0"></span>
                                <div class="min-w-0 leading-tight">
                                    <div id="omni-reply-quote-who" class="font-bold text-slate-900 text-[9.5px] truncate">ตอบกลับข้อความ</div>
                                    <div id="omni-reply-quote-text" class="text-slate-600 truncate"></div>
                                </div>
                            </div>
                            <button type="button" onclick="clearReplyQuote()" class="w-5 h-5 rounded hover:bg-slate-200 text-slate-500 flex items-center justify-center cursor-pointer shrink-0">✕</button>
                        </div>

                        <div class="flex items-center justify-between gap-2 flex-wrap">
                            <span class="text-[9.5px] font-semibold text-slate-500">ข้อความตอบกลับที่แนะนำ · กดข้อความ 1 ครั้งดูเวลา / 2 ครั้งตั้งค่า</span>
                            <button type="button" onclick="suggestAiDraftForActive()" id="btn-omni-ai-draft"
                                class="px-2 py-0.5 rounded-md bg-[#EBF5FF] hover:bg-[#DCEEFF] text-[#0A66C2] text-[9.5px] font-bold inline-flex items-center gap-1 cursor-pointer transition-colors">
                                <svg class="w-3 h-3 stroke-current" fill="none" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 3l1.8 4.2L18 9l-4.2 1.8L12 15l-1.8-4.2L6 9l4.2-1.8L12 3z"/>
                                </svg>
                                <span>ให้ AI ช่วยร่างคำตอบ</span>
                            </button>
                        </div>

                        <div id="omni-quick-replies-bar" class="flex items-center gap-1 overflow-x-auto no-scrollbar">
                            <button type="button" onclick="fillReplyPreset('สวัสดีครับ ทางร้านกำลังย่างให้ใหม่อยู่นะครับ')"
                                class="shrink-0 px-2 py-0.5 rounded-md bg-[#F0F2F5] hover:bg-slate-200 text-slate-700 text-[10px] font-medium cursor-pointer transition-colors">
                                กำลังย่างให้ครับ
                            </button>
                            <button type="button" onclick="fillReplyPreset('ทำเสร็จพร้อมรับ / รอไรเดอร์มารับแล้วครับ')"
                                class="shrink-0 px-2 py-0.5 rounded-md bg-[#F0F2F5] hover:bg-slate-200 text-slate-700 text-[10px] font-medium cursor-pointer transition-colors">
                                เสร็จพร้อมรับแล้ว
                            </button>
                            <button type="button" onclick="fillReplyPreset('สวัสดีครับ รับออเดอร์เรียบร้อยแล้วครับ')"
                                class="shrink-0 px-2 py-0.5 rounded-md bg-[#F0F2F5] hover:bg-slate-200 text-slate-700 text-[10px] font-medium cursor-pointer transition-colors">
                                รับออเดอร์เรียบร้อยครับ
                            </button>
                        </div>

                        <form id="omni-reply-form" onsubmit="submitOmniReply(event)" class="rounded-xl border border-slate-300 bg-white px-2.5 py-1 flex items-end gap-1.5 focus-within:border-[#0A66C2] focus-within:ring-2 focus-within:ring-[#0A66C2]/15 transition">
                            <div class="w-6 h-6 mb-0.5 rounded-full bg-slate-900 text-white text-[9px] font-black flex items-center justify-center shrink-0">MS</div>
                            <textarea id="omni-reply-input" rows="1"
                                placeholder="ตอบกลับข้อความใน {{ $actMeta['label'] }}... (Enter ส่ง · Shift+Enter ขึ้นบรรทัดใหม่)"
                                oninput="autoResizeReplyInput()"
                                onkeydown="handleReplyInputKeydown(event)"
                                class="flex-1 min-w-0 py-1 bg-transparent text-[11px] leading-4 font-medium text-slate-900 placeholder-slate-400 focus:outline-none resize-none overflow-y-auto max-h-[120px] min-h-[26px] break-words"></textarea>
                            <button type="submit" id="btn-omni-send"
                                class="mb-0.5 px-2.5 py-1 rounded-lg bg-[#0084FF] hover:bg-[#0073E6] text-white text-[10px] font-bold inline-flex items-center gap-1 cursor-pointer transition-colors shrink-0">
                                <span>ส่งข้อความ</span>
                                <svg class="w-3 h-3 fill-current" viewBox="0 0 24 24">
                                    <path d="M2.01 21L23 12 2.01 3 2 10l15 2-15 2z"/>
                                </svg>
                            </button>
                        </form>
                    </div>
                </main>

                <!-- COLUMN 3: PANCAKE-STYLE SLIDEABLE 2-TAB ORDER CREATION & CUSTOMER INFO PANEL -->
                <aside id="omni-right-panel" data-collapsed="false"
                    class="fixed inset-y-0 right-0 z-40 lg:static w-[276px] xl:w-[298px] bg-white border-l border-slate-200 flex flex-col min-h-0 shrink-0 overflow-hidden shadow-2xl lg:shadow-none">
                    <div class="w-[276px] xl:w-[298px] h-full flex flex-col min-h-0 shrink-0 bg-white">
                    <!-- Top 2 Tabs: ข้อมูล | สร้างคำสั่งซื้อ + Collapse Slide Button -->
                    <div class="flex items-stretch border-b border-slate-200 bg-white shrink-0">
                        <div class="grid grid-cols-2 flex-1 min-w-0">
                            <button type="button" id="omni-rtab-info" onclick="switchRightPanelTab('info')"
                                class="py-1.5 text-[10.5px] font-bold text-slate-500 hover:text-slate-800 border-b-2 border-transparent transition cursor-pointer">
                                ข้อมูล
                            </button>
                            <button type="button" id="omni-rtab-order" onclick="switchRightPanelTab('order')"
                                class="py-1.5 text-[10.5px] font-bold text-[#0A66C2] border-b-2 border-[#0A66C2] transition cursor-pointer">
                                สร้างคำสั่งซื้อ
                            </button>
                        </div>
                        <button type="button" id="btn-collapse-omni-right" onclick="toggleOmniRightPanel(false)" title="สไลด์ปิดแถบขวา" aria-label="สไลด์ปิดแถบขวา"
                            class="px-2 text-slate-400 hover:text-slate-700 hover:bg-slate-100 border-l border-slate-200/80 flex items-center justify-center cursor-pointer transition-colors shrink-0">
                            <svg class="w-3.5 h-3.5 stroke-current" fill="none" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13 5l7 7-7 7M5 5l7 7-7 7"/>
                            </svg>
                        </button>
                    </div>

                    <!-- TAB 1: ข้อมูล (Customer Profile & Active Order Card) -->
                    <div id="omni-rpnl-info" class="hidden flex-col flex-1 overflow-y-auto divide-y divide-slate-200/80">
                        <div class="p-2.5 flex items-center gap-2">
                            <div class="shrink-0 flex items-center" id="omni-right-avatar-wrap">
                                {!! $renderCustomerAvatar($activeThread['customer_avatar'] ?? null, $activeThread['customer_name'] ?? 'ลูกค้า', 'w-9 h-9 text-xs', $activeThread['thread_key'] ?? '') !!}
                            </div>
                            <div class="min-w-0">
                                <h3 id="omni-right-customer-name" class="text-xs font-bold text-slate-900 truncate">
                                    {{ $activeThread['customer_name'] ?? 'เลือกลูกค้า' }}
                                </h3>
                                <div id="omni-right-channel-label" class="text-[9.5px] text-slate-500 truncate">
                                    มาจาก {{ $actMeta['label'] }}
                                </div>
                            </div>
                        </div>

                        <div class="p-2.5 space-y-1.5 text-[10px]">
                            <h4 class="text-[11px] font-bold text-slate-900">เกี่ยวกับ</h4>
                            <div class="flex items-center gap-1.5 text-slate-600">
                                {!! $channelIconSvg($activeThread['channel'] ?? 'web', 'w-3.5 h-3.5 text-slate-500') !!}
                                <span>ช่องทาง: <strong id="omni-about-channel" class="text-slate-800">{{ $actMeta['label'] }}</strong></span>
                            </div>
                            <div class="flex items-center gap-1.5 text-slate-600">
                                <svg class="w-3.5 h-3.5 text-slate-500 stroke-current shrink-0" fill="none" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                                </svg>
                                <span id="omni-about-phone" class="truncate">{{ $activeThread['customer_phone'] ?? ($activeThread['ip_address'] ?? 'ไม่ได้ระบุเบอร์/IP') }}</span>
                            </div>
                        </div>

                        <div class="p-2.5 space-y-2">
                            <h4 class="text-[11px] font-bold text-slate-900">สถานะคำสั่งซื้อ</h4>
                            <div id="omni-order-card" class="p-2 rounded-lg bg-[#F8FAFC] border border-slate-200 text-[10px] space-y-1.5">
                                @if($activeOrder)
                                    <div class="flex items-center justify-between">
                                        <span class="px-1.5 py-0.5 rounded bg-slate-900 text-white font-bold">คิว {{ $activeOrder->queue_number }}</span>
                                        <span class="font-bold text-[#0A66C2]">฿{{ number_format($activeOrder->total_amount, 2) }}</span>
                                    </div>
                                    <div class="text-[9.5px] text-slate-600">สถานะ: <strong>{{ $activeOrder->status }}</strong></div>
                                    <div class="space-y-0.5 pt-1 border-t border-slate-200">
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
                            <div class="p-2.5 space-y-1.5">
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center gap-1 text-[10.5px] font-bold text-slate-900">
                                        <svg class="w-3.5 h-3.5 text-slate-700 stroke-current" fill="none" stroke-width="1.8" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                        </svg>
                                        <span>ลูกค้า</span>
                                    </div>
                                    <span id="ord-channel-pill" class="text-[9px] font-bold text-[#0A66C2] bg-[#EBF5FF] px-1.5 py-0.5 rounded">{{ $actMeta['label'] }}</span>
                                </div>

                                <div class="grid grid-cols-2 gap-1">
                                    <input type="text" id="ord-cust-name" value="{{ $activeThread['customer_name'] ?? '' }}" placeholder="ชื่อลูกค้า"
                                        class="w-full px-2 py-1 rounded-md bg-[#F0F2F5] focus:bg-white border border-transparent focus:border-[#0A66C2] text-[10.5px] font-semibold text-slate-900 focus:outline-none">
                                    <input type="text" id="ord-cust-phone" value="{{ $activeThread['customer_phone'] ?? '' }}" placeholder="เบอร์โทร"
                                        class="w-full px-2 py-1 rounded-md bg-[#F0F2F5] focus:bg-white border border-transparent focus:border-[#0A66C2] text-[10.5px] font-semibold text-slate-900 focus:outline-none">
                                </div>
                                <input type="text" id="ord-cust-address" placeholder="ที่อยู่จัดส่ง / เลขโต๊ะ / หมายเหตุเพิ่มเติม..."
                                    class="w-full px-2 py-1 rounded-md bg-[#F0F2F5] focus:bg-white border border-transparent focus:border-[#0A66C2] text-[10.5px] text-slate-800 focus:outline-none">
                            </div>

                            <!-- 2. สินค้า -->
                            <div class="p-2.5 space-y-1.5">
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center gap-1 text-[10.5px] font-bold text-slate-900">
                                        <svg class="w-3.5 h-3.5 text-slate-700 stroke-current" fill="none" stroke-width="1.8" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/>
                                        </svg>
                                        <span>สินค้า</span>
                                    </div>
                                    <span class="text-[9.5px] font-bold text-[#0A66C2]">คลังหน้าร้าน &rsaquo;</span>
                                </div>

                                <!-- Table Header + Rows -->
                                <div class="border border-slate-200 rounded-lg overflow-hidden bg-white">
                                    <div class="grid grid-cols-12 bg-[#F8FAFC] border-b border-slate-200 px-2 py-1 text-[9px] font-bold text-slate-600">
                                        <span class="col-span-5">สินค้า</span>
                                        <span class="col-span-2 text-center">จำนวน :<span id="ord-total-qty">0</span></span>
                                        <span class="col-span-2 text-right">ราคา</span>
                                        <span class="col-span-3 text-right">ราคาทั้งหมด</span>
                                    </div>
                                    <div id="omni-chat-cart" class="divide-y divide-slate-100 text-[10px]">
                                        <div class="p-2 text-center text-[9.5px] text-slate-400">ยังไม่มีสินค้า — ค้นหาหรือเลือกเมนูด้านล่าง</div>
                                    </div>
                                </div>

                                <!-- Search Product + 2/3 Column Toggle + Quick Add Button -->
                                <div class="flex items-center gap-1">
                                    <div class="relative flex-1 min-w-0">
                                        <svg class="w-3 h-3 text-slate-400 stroke-current absolute left-2 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke-width="2" viewBox="0 0 24 24">
                                            <circle cx="11" cy="11" r="7"/>
                                            <path stroke-linecap="round" d="M20 20l-3.5-3.5"/>
                                        </svg>
                                        <input type="text" id="ord-prod-search" oninput="filterOrderProductPicker(this.value)" placeholder="ค้นหาสินค้า..."
                                            class="w-full pl-6.5 pr-2 py-1 rounded-md bg-[#F0F2F5] focus:bg-white border border-transparent focus:border-[#0A66C2] text-[10.5px] text-slate-800 focus:outline-none">
                                    </div>

                                    <!-- 2 / 3 Columns Toggle Pill (Matches Image 4) -->
                                    <div class="inline-flex items-center bg-slate-100 rounded-full p-0.5 border border-slate-200/90 shrink-0">
                                        <button type="button" id="btn-ord-cols-2" onclick="setOrderPickerCols(2)" title="แสดง 2 รายการต่อแถว"
                                            class="px-1.5 py-0.5 rounded-full text-[9px] font-extrabold flex items-center gap-0.5 transition-all bg-[#E50914] text-white shadow-2xs cursor-pointer">
                                            <svg class="w-2.5 h-2.5 fill-current" viewBox="0 0 16 16">
                                                <rect x="2" y="4" width="4.5" height="8" rx="1"/>
                                                <rect x="9.5" y="4" width="4.5" height="8" rx="1"/>
                                            </svg>
                                            <span>2</span>
                                        </button>
                                        <button type="button" id="btn-ord-cols-3" onclick="setOrderPickerCols(3)" title="แสดง 3 รายการต่อแถว"
                                            class="px-1.5 py-0.5 rounded-full text-[9px] font-extrabold flex items-center gap-0.5 transition-all text-slate-500 hover:text-slate-800 cursor-pointer">
                                            <svg class="w-2.5 h-2.5 fill-current" viewBox="0 0 18 16">
                                                <rect x="1.5" y="4" width="3.5" height="8" rx="1"/>
                                                <rect x="7.2" y="4" width="3.5" height="8" rx="1"/>
                                                <rect x="12.9" y="4" width="3.5" height="8" rx="1"/>
                                            </svg>
                                            <span>3</span>
                                        </button>
                                    </div>

                                    <button type="button" onclick="document.getElementById('ord-prod-picker')?.classList.toggle('hidden')" title="แสดง/ซ่อนรายการสินค้า"
                                        class="w-6 h-6 rounded-md bg-[#0A66C2] hover:bg-[#0052A3] text-white font-bold text-xs flex items-center justify-center shrink-0 cursor-pointer transition-colors">
                                        +
                                    </button>
                                </div>

                                <!-- Product Pills Grid (Matches Image 2 Rounded Image Pills, Products Only) -->
                                <div id="ord-prod-picker" class="grid grid-cols-2 gap-1 max-h-36 overflow-y-auto pt-0.5 pr-0.5">
                                    @foreach(($activeProducts ?? collect()) as $prod)
                                        <button type="button" data-pname="{{ mb_strtolower($prod->name, 'UTF-8') }}"
                                            onclick="addChatOrderItem({{ $prod->id }}, '{{ addslashes($prod->name) }}', {{ (float) $prod->price_per_stick }})"
                                            class="ord-pick-btn w-full min-w-0 px-1.5 py-1 rounded-full bg-white hover:bg-[#EBF5FF] border border-slate-200/90 shadow-2xs flex items-center gap-1 text-left cursor-pointer transition-all group">
                                            @if(!empty($prod->image_url))
                                                <img src="{{ $prod->image_url }}" alt="{{ $prod->name }}" class="w-5 h-5 rounded-full object-cover bg-slate-100 shrink-0 border border-slate-200/60">
                                            @else
                                                <span class="w-5 h-5 rounded-full bg-slate-100 text-slate-500 flex items-center justify-center shrink-0">
                                                    <svg class="w-3 h-3 stroke-current" fill="none" stroke-width="1.8" viewBox="0 0 24 24">
                                                        <circle cx="12" cy="12" r="7"/>
                                                        <path stroke-linecap="round" d="M12 9v6M9 12h6"/>
                                                    </svg>
                                                </span>
                                            @endif
                                            <span class="text-[9.5px] font-bold text-slate-900 group-hover:text-[#0A66C2] truncate flex-1">{{ $prod->name }}</span>
                                        </button>
                                    @endforeach
                                </div>
                            </div>

                            <!-- 3. การชำระเงิน -->
                            <div class="p-2.5 space-y-1.5 text-[10px]">
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center gap-1 text-[10.5px] font-bold text-slate-900">
                                        <svg class="w-3.5 h-3.5 text-slate-700 stroke-current" fill="none" stroke-width="1.8" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 7a2 2 0 012-2h14a2 2 0 012 2v10a2 2 0 01-2 2H5a2 2 0 01-2-2V7z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 12h4"/>
                                        </svg>
                                        <span>การชำระเงิน</span>
                                    </div>
                                    <span class="text-[9.5px] font-bold text-[#0A66C2]">เงินสด / โอน &rsaquo;</span>
                                </div>

                                <div class="flex items-center gap-3 text-[10px] font-semibold text-slate-700">
                                    <label class="inline-flex items-center gap-1 cursor-pointer">
                                        <input type="checkbox" id="ord-free-ship" onchange="recalcChatOrderSummary()" class="rounded border-slate-300 text-[#0A66C2]">
                                        <span>ฟรีค่าจัดส่ง</span>
                                    </label>
                                    <label class="inline-flex items-center gap-1 cursor-pointer">
                                        <input type="checkbox" id="ord-is-transfer" class="rounded border-slate-300 text-[#0A66C2]">
                                        <span>โอนเงิน</span>
                                    </label>
                                </div>

                                <div class="space-y-1 text-[10px]">
                                    <div class="flex items-center justify-between text-slate-700">
                                        <span>ราคารวมการสั่งซื้อ</span>
                                        <span id="ord-subtotal" class="font-bold text-slate-900 tabular-nums">0 ฿</span>
                                    </div>
                                    <div class="flex items-center justify-between text-slate-700">
                                        <span>ค่าขนส่ง</span>
                                        <div class="flex items-center gap-1">
                                            <input type="number" id="ord-shipping" value="0" min="0" oninput="recalcChatOrderSummary()"
                                                class="w-16 px-1.5 py-0.5 rounded bg-[#F0F2F5] text-right font-semibold text-slate-900 focus:outline-none">
                                            <span>฿</span>
                                        </div>
                                    </div>
                                    <div class="flex items-center justify-between text-slate-700">
                                        <span>ส่วนลด</span>
                                        <div class="flex items-center gap-1">
                                            <input type="number" id="ord-discount" value="0" min="0" oninput="recalcChatOrderSummary()"
                                                class="w-16 px-1.5 py-0.5 rounded bg-[#F0F2F5] text-right font-semibold text-slate-900 focus:outline-none">
                                            <span>฿</span>
                                        </div>
                                    </div>
                                </div>

                                <div id="ord-grand-total" class="text-right text-sm font-black text-[#16A34A] tabular-nums pt-0.5">
                                    0.00 ฿
                                </div>
                            </div>
                        </div>

                        <!-- Bottom Sticky Action Buttons: รีเซ็ต | สร้างคำสั่งซื้อ -->
                        <div class="p-2 border-t border-slate-200 bg-white grid grid-cols-2 gap-1.5 shrink-0">
                            <button type="button" onclick="resetChatOrderForm()"
                                class="py-1.5 rounded-md bg-[#F0F2F5] hover:bg-slate-200 text-slate-700 text-[10.5px] font-bold cursor-pointer transition-colors">
                                รีเซ็ต
                            </button>
                            <button type="button" onclick="submitCreateOrderFromChat()"
                                class="py-1.5 rounded-md bg-[#0A66C2] hover:bg-[#0052A3] text-white text-[10.5px] font-bold cursor-pointer transition-colors">
                                สร้างคำสั่งซื้อ
                            </button>
                        </div>
                    </div>
                    </div>
                </aside>
                <button type="button" id="omni-right-reopen-tab" onclick="toggleOmniRightPanel(true)"
                    title="สไลด์เปิดแถบข้อมูลและสร้างคำสั่งซื้อ" aria-label="สไลด์เปิดแถบขวา"
                    class="hidden absolute right-0 top-1/2 -translate-y-1/2 z-30 w-5 h-12 rounded-l-lg bg-white/95 hover:bg-slate-100 border border-r-0 border-slate-300 shadow-md text-slate-600 hover:text-slate-900 items-center justify-center cursor-pointer transition">
                    <svg class="w-3.5 h-3.5 stroke-current" fill="none" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M11 19l-7-7 7-7M19 19l-7-7 7-7"/>
                    </svg>
                </button>
                <script>
                    try {
                        const savedRight = localStorage.getItem('omni_right_panel_open');
                        if (savedRight === '0' || (savedRight === null && window.innerWidth < 1024)) {
                            document.getElementById('omni-right-panel')?.setAttribute('data-collapsed', 'true');
                        }
                    } catch (e) {}
                </script>
            </div>
        </div>
    </div>

    <!-- MESSAGE SETTINGS / ACTION MODAL (Opened on Double-Click / Double-Tap) -->
    <div id="omni-msg-action-modal"
         class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/55 backdrop-blur-xs p-3"
         onclick="if(event.target === this) closeMessageActionModal()">
        <div class="bg-white rounded-xl max-w-sm w-full shadow-2xl border border-slate-200 overflow-hidden text-[10.5px]">
            <div class="px-3 py-2.5 border-b border-slate-200 flex items-center justify-between gap-2">
                <div class="min-w-0">
                    <h3 class="text-xs font-bold text-slate-900">จัดการข้อความแชท</h3>
                    <p id="msg-act-meta" class="text-[9.5px] font-normal text-slate-500 truncate mt-0.5">-</p>
                </div>
                <button type="button" onclick="closeMessageActionModal()" aria-label="ปิด"
                        class="w-6 h-6 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-600 flex items-center justify-center cursor-pointer shrink-0">
                    <svg class="w-3.5 h-3.5 stroke-current" fill="none" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <div class="p-3 space-y-2">
                <!-- Message Preview -->
                <div class="p-2 rounded-lg bg-slate-50 border border-slate-200/80 space-y-1.5">
                    <div id="msg-act-preview" class="text-[10.5px] font-normal text-slate-800 whitespace-pre-line break-words [overflow-wrap:anywhere] max-h-24 overflow-y-auto">-</div>
                    <img id="msg-act-img" src="" alt="" class="hidden max-h-28 rounded-md object-cover border border-slate-200">
                </div>

                <!-- Action Buttons Grid (Monochrome Single-Color Icons) -->
                <div class="space-y-1">
                    <button type="button" onclick="actionReplyToSelectedMsg()"
                            class="w-full px-2.5 py-1.5 rounded-lg bg-white hover:bg-slate-50 border border-slate-200 text-left flex items-center gap-2 cursor-pointer transition">
                        <svg class="w-3.5 h-3.5 stroke-current text-slate-700 shrink-0" fill="none" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h10a6 6 0 016 6v2M3 10l5-5m-5 5l5 5"/></svg>
                        <div class="min-w-0">
                            <div class="font-semibold text-slate-900 text-[10.5px]">ตอบกลับ / อ้างอิงข้อความนี้</div>
                            <div class="text-[9px] font-normal text-slate-500">แนบข้อความนี้เหนือช่องพิมพ์เพื่อตอบเจาะจง</div>
                        </div>
                    </button>

                    <button type="button" onclick="actionCopySelectedMsg()"
                            class="w-full px-2.5 py-1.5 rounded-lg bg-white hover:bg-slate-50 border border-slate-200 text-left flex items-center gap-2 cursor-pointer transition">
                        <svg class="w-3.5 h-3.5 stroke-current text-slate-700 shrink-0" fill="none" stroke-width="1.9" viewBox="0 0 24 24"><rect x="9" y="9" width="11" height="11" rx="2"/><path stroke-linecap="round" stroke-linejoin="round" d="M5 15H4a2 2 0 01-2-2V4a2 2 0 012-2h9a2 2 0 012 2v1"/></svg>
                        <div class="min-w-0">
                            <div class="font-semibold text-slate-900 text-[10.5px]">คัดลอกข้อความ</div>
                            <div class="text-[9px] font-normal text-slate-500">คัดลอกเนื้อหาข้อความลงคลิปบอร์ด</div>
                        </div>
                    </button>

                    <button type="button" onclick="actionUseMsgAsOrderNote()"
                            class="w-full px-2.5 py-1.5 rounded-lg bg-white hover:bg-slate-50 border border-slate-200 text-left flex items-center gap-2 cursor-pointer transition">
                        <svg class="w-3.5 h-3.5 stroke-current text-slate-700 shrink-0" fill="none" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                        <div class="min-w-0">
                            <div class="font-semibold text-slate-900 text-[10.5px]">ส่งต่อไปใส่หมายเหตุ / ที่อยู่ออเดอร์</div>
                            <div class="text-[9px] font-normal text-slate-500">คัดลอกไปใส่แท็บสร้างคำสั่งซื้อด้านขวาอัตโนมัติ</div>
                        </div>
                    </button>

                    <button type="button" onclick="actionAiSuggestFromMsg()"
                            class="w-full px-2.5 py-1.5 rounded-lg bg-white hover:bg-slate-50 border border-slate-200 text-left flex items-center gap-2 cursor-pointer transition">
                        <svg class="w-3.5 h-3.5 stroke-current text-slate-700 shrink-0" fill="none" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3l1.8 4.2L18 9l-4.2 1.8L12 15l-1.8-4.2L6 9l4.2-1.8L12 3z"/></svg>
                        <div class="min-w-0">
                            <div class="font-semibold text-slate-900 text-[10.5px]">ให้ AI ช่วยร่างคำตอบให้ข้อความนี้</div>
                            <div class="text-[9px] font-normal text-slate-500">วิเคราะห์คำถามนี้แล้วร่างคำตอบลงช่องพิมพ์ทันที</div>
                        </div>
                    </button>

                    <button type="button" onclick="actionSaveMsgAsQuickReply()"
                            class="w-full px-2.5 py-1.5 rounded-lg bg-white hover:bg-slate-50 border border-slate-200 text-left flex items-center gap-2 cursor-pointer transition">
                        <svg class="w-3.5 h-3.5 stroke-current text-slate-700 shrink-0" fill="none" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 5a2 2 0 012-2h10a2 2 0 012 2v16l-7-3.5L5 21V5z"/></svg>
                        <div class="min-w-0">
                            <div class="font-semibold text-slate-900 text-[10.5px]">บันทึกเป็นข้อความตอบด่วน</div>
                            <div class="text-[9px] font-normal text-slate-500">เพิ่มปุ่มลัดไว้เหนือช่องพิมพ์เพื่อใช้ส่งซ้ำได้ตลอด</div>
                        </div>
                    </button>

                    <button type="button" id="btn-msg-act-slip" onclick="openSlipDetailFromActionModal()"
                            class="hidden w-full px-2.5 py-1.5 rounded-lg bg-white hover:bg-slate-50 border border-slate-200 text-left flex items-center gap-2 cursor-pointer transition">
                        <span class="w-3.5 h-3.5 rounded-full bg-slate-900 text-white text-[9px] font-black flex items-center justify-center shrink-0">฿</span>
                        <div class="min-w-0">
                            <div class="font-semibold text-slate-900 text-[10.5px]">ดูรายละเอียดสลิป / ตรวจด้วย AI</div>
                            <div class="text-[9px] font-normal text-slate-500">ดูยอดโอน ชื่อบัญชี เลขที่รายการ และสแกนภาพสลิป</div>
                        </div>
                    </button>

                    <button type="button" id="btn-msg-act-delete" onclick="actionDeleteSelectedMsg()"
                            class="w-full px-2.5 py-1.5 rounded-lg bg-white hover:bg-rose-50 border border-slate-200 hover:border-rose-200 text-left flex items-center gap-2 cursor-pointer transition">
                        <svg class="w-3.5 h-3.5 stroke-current text-rose-600 shrink-0" fill="none" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6M9 7V4a1 1 0 011-1h4a1 1 0 011 1v3m-9 0h10"/></svg>
                        <div class="min-w-0">
                            <div class="font-semibold text-rose-700 text-[10.5px]">ลบข้อความนี้</div>
                            <div class="text-[9px] font-normal text-rose-500">ลบออกจากประวัติห้องแชทในระบบ MalaStreet</div>
                        </div>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- BANK SLIP & PAYMENT DETAIL MODAL ("ดูรายละเอียด" Matching Meta Business Suite) -->
    <div id="omni-slip-detail-modal"
         class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/55 backdrop-blur-xs p-3"
         onclick="if(event.target === this) closeSlipDetailModal()">
        <div class="bg-white rounded-xl max-w-md w-full shadow-2xl border border-slate-200 overflow-hidden text-[10.5px]">
            <div class="px-3.5 py-2.5 border-b border-slate-200 flex items-center justify-between gap-2">
                <div class="flex items-center gap-2 min-w-0">
                    <div class="w-7 h-7 rounded-full bg-[#10B981] text-white font-black text-xs flex items-center justify-center shrink-0">฿</div>
                    <div class="min-w-0">
                        <h3 id="slip-det-title" class="text-xs font-bold text-slate-900 truncate">รายละเอียดสลิปโอนเงิน</h3>
                        <p id="slip-det-subtitle" class="text-[9.5px] font-normal text-slate-500 truncate mt-0.5">-</p>
                    </div>
                </div>
                <button type="button" onclick="closeSlipDetailModal()" aria-label="ปิด"
                        class="w-6 h-6 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-600 flex items-center justify-center cursor-pointer shrink-0">
                    <svg class="w-3.5 h-3.5 stroke-current" fill="none" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <div class="p-3.5 space-y-2.5 max-h-[75vh] overflow-y-auto">
                <div id="slip-det-img-wrap" class="hidden rounded-lg overflow-hidden border border-slate-200 bg-slate-50">
                    <img id="slip-det-img" src="" alt="ภาพสลิปโอนเงิน" class="w-full max-h-60 object-contain bg-slate-50">
                </div>

                <div class="rounded-lg bg-slate-50 border border-slate-200/80 p-2.5 space-y-1.5 text-[10px]">
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-500">สถานะ</span>
                        <span id="slip-det-status" class="font-bold text-emerald-700">ตรวจสอบยืนยันสลิปธนาคารแล้ว</span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-500">ยอดโอน</span>
                        <span id="slip-det-amount" class="font-extrabold text-slate-900">-</span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-500">ผู้โอน / ลูกค้า</span>
                        <span id="slip-det-payer" class="font-semibold text-slate-800 text-right">-</span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-500">ธนาคาร / ผู้รับ</span>
                        <span id="slip-det-bank" class="font-semibold text-slate-800 text-right">-</span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-500">เลขที่รายการ (Ref)</span>
                        <span id="slip-det-ref" class="font-mono font-semibold text-slate-800 text-right">-</span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-500">เวลาทำรายการ / ส่ง</span>
                        <span id="slip-det-time" class="font-semibold text-slate-800 text-right">-</span>
                    </div>
                </div>

                <p id="slip-det-note" class="text-[9.5px] font-normal text-slate-500 leading-relaxed hidden"></p>

                <div class="flex flex-wrap items-center gap-1.5 pt-0.5">
                    <button type="button" id="btn-slip-ai-inspect" onclick="inspectSlipWithAi()"
                            class="flex-1 px-2.5 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-[10.5px] font-bold inline-flex items-center justify-center gap-1 cursor-pointer transition">
                        <svg class="w-3 h-3 stroke-current" fill="none" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3l1.8 4.2L18 9l-4.2 1.8L12 15l-1.8-4.2L6 9l4.2-1.8L12 3z"/></svg>
                        <span>ให้ AI อ่านรายละเอียดจากภาพสลิป</span>
                    </button>
                    <button type="button" onclick="applySlipToOrderNote()"
                            class="px-2.5 py-1.5 rounded-lg bg-[#F0F2F5] hover:bg-slate-200 text-slate-900 text-[10.5px] font-bold cursor-pointer transition">
                        ส่งยอดเข้าหมายเหตุออเดอร์
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal: Universal Media & Document Reader (PDF, JPG, PNG, MP4, MP3, Office Files + AI Summary) -->
    <div id="omni-media-viewer-modal" onclick="if(event.target === this) closeMediaViewerModal()"
         class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/55 backdrop-blur-xs p-3">
        <div class="w-full max-w-2xl bg-white rounded-xl shadow-2xl border border-slate-200 overflow-hidden">
            <div class="px-3.5 py-2.5 border-b border-slate-200 flex items-center justify-between gap-2">
                <div class="flex items-center gap-2 min-w-0">
                    <div id="media-viewer-badge" class="w-7 h-7 rounded-full bg-slate-900 text-white font-extrabold text-[9px] flex items-center justify-center shrink-0">FILE</div>
                    <div class="min-w-0">
                        <h3 id="media-viewer-title" class="text-xs font-bold text-slate-900 truncate">ไฟล์แนบ</h3>
                        <p id="media-viewer-subtitle" class="text-[9.5px] font-normal text-slate-500 truncate mt-0.5">-</p>
                    </div>
                </div>
                <div class="flex items-center gap-1.5 shrink-0">
                    <a id="media-viewer-download" href="#" target="_blank" rel="noopener"
                       class="px-2 py-1 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-800 text-[10px] font-bold inline-flex items-center gap-1 transition">
                        <span>↓ ดาวน์โหลด</span>
                    </a>
                    <button type="button" onclick="closeMediaViewerModal()" aria-label="ปิด"
                            class="w-6 h-6 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-600 flex items-center justify-center cursor-pointer">
                        <svg class="w-3.5 h-3.5 stroke-current" fill="none" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
            </div>

            <div class="p-3 space-y-2 max-h-[85vh] overflow-y-auto">
                <div class="relative rounded-lg border border-slate-200 bg-slate-100/80 overflow-hidden flex items-center justify-center min-h-[190px]">
                    <div id="media-viewer-stage" class="w-full flex items-center justify-center"></div>
                    <button type="button" id="btn-media-prev" onclick="navigateMediaViewer(-1, event)" aria-label="รูปก่อนหน้า"
                            class="hidden absolute left-2 top-1/2 -translate-y-1/2 w-7 h-7 rounded-full bg-slate-900/75 hover:bg-slate-900 text-white shadow-lg items-center justify-center cursor-pointer transition">
                        <svg class="w-4 h-4 stroke-current" fill="none" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                    </button>
                    <button type="button" id="btn-media-next" onclick="navigateMediaViewer(1, event)" aria-label="รูปถัดไป"
                            class="hidden absolute right-2 top-1/2 -translate-y-1/2 w-7 h-7 rounded-full bg-slate-900/75 hover:bg-slate-900 text-white shadow-lg items-center justify-center cursor-pointer transition">
                        <svg class="w-4 h-4 stroke-current" fill="none" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                    </button>
                </div>

                <div id="media-viewer-ai-box" class="hidden rounded-lg border border-slate-200 bg-slate-50/90 p-2.5 space-y-1.5 text-[10px]">
                    <div id="media-viewer-ai-warning" class="hidden rounded-md bg-rose-50 border border-rose-200 px-2.5 py-1.5 text-[10px] font-bold text-rose-700"></div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[9.5px] font-bold text-slate-500">สรุปโดย AI</span>
                        <span id="media-viewer-ai-type" class="px-1.5 py-0.5 rounded bg-white border border-slate-200 text-[9px] font-bold text-slate-800">-</span>
                    </div>
                    <div id="media-viewer-ai-summary" class="text-[10.5px] text-slate-800 whitespace-pre-line leading-relaxed">-</div>
                </div>

                <p id="media-viewer-note" class="text-[9.5px] text-slate-500 leading-relaxed hidden"></p>

                <div class="flex flex-wrap items-center gap-1.5 pt-0.5">
                    <button type="button" id="btn-media-ai-inspect" onclick="inspectFileWithAi()"
                            class="flex-1 px-2.5 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-[10.5px] font-bold inline-flex items-center justify-center gap-1 cursor-pointer transition">
                        <svg class="w-3 h-3 stroke-current" fill="none" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3l1.8 4.2L18 9l-4.2 1.8L12 15l-1.8-4.2L6 9l4.2-1.8L12 3z"/></svg>
                        <span>ให้ AI อ่าน / สรุปเนื้อหาไฟล์</span>
                    </button>
                    <a id="media-viewer-open-raw" href="#" target="_blank" rel="noopener"
                       class="px-2.5 py-1.5 rounded-lg bg-[#F0F2F5] hover:bg-slate-200 text-slate-900 text-[10.5px] font-bold transition">
                        เปิดเต็มหน้าจอ ↗
                    </a>
                </div>
            </div>
        </div>
    </div>

    @include('pos.partials.omnichannel_connect_modal', [
        'integrationStatus' => $integrationStatus ?? [],
        'oauthReturnTo' => 'omnichannel',
        'compactModal' => true,
    ])

    <script>
        const OMNI_CSRF = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        const OMNI_THREAD_AVATAR_URL = @json(route('pos.omnichannel.threads.avatar'));
        const OMNI_MEDIA_URL_TPL = @json(route('pos.omnichannel.messages.media', ['message' => '__MSG_ID__']));
        const OMNI_INSPECT_FILE_URL_TPL = @json(route('pos.omnichannel.messages.inspect_file', ['message' => '__MSG_ID__']));
        let currentOmniThreadKey = @json($activeThread['thread_key'] ?? '');
        let currentOmniChannel = @json($activeThread['channel'] ?? 'web');
        let currentOmniOrderNo = @json($activeThread['order_no'] ?? '');
        let currentOmniTabFilter = @json($selectedChannel ?? 'all');
        let currentOmniQuickFilter = 'all';
        let chatOrderCart = [];
        let lastMessagesDigest = @json(collect($presentedMessages ?? [])->map(fn ($m) => ($m['id'] ?? '') . ':' . ($m['message_type'] ?? 'text') . ':' . mb_strlen((string) ($m['message'] ?? ''), 'UTF-8') . ':' . ($m['time_full'] ?? '') . ':' . (!empty($m['meta_payload']['slip_details']) ? '1' : '0') . ':' . (!empty($m['meta_payload']['file_summary']) ? '1' : '0') . ':' . (!empty($m['customer_avatar']) ? '1' : '0'))->implode('|'));
        let lastThreadsDigest = @json(collect($threads ?? [])->map(fn ($t) => ($t['thread_key'] ?? '') . ':' . ($t['unread_count'] ?? 0) . ':' . ($t['sort_ts'] ?? 0) . ':' . ($t['last_message_sender'] ?? '') . ':' . ($t['time_hm'] ?? '') . ':' . ($t['last_message'] ?? '') . ':' . ($t['customer_avatar'] ?? ''))->implode('|'));
        let currentOmniCustomerAvatar = @json($activeThread['customer_avatar'] ?? '');
        let isLivePollingBusy = false;
        let isMetaBgSyncBusy = false;
        const OMNI_META_CONNECTED = @json(!empty($integrationStatus['fb_configured']) || !empty($integrationStatus['ig_configured']));

        function omniHandleImgFallback(imgEl, isAvatar = false) {
            if (!imgEl) return;
            const proxySrc = (imgEl.dataset.proxySrc || '').trim();
            if (proxySrc && imgEl.dataset.proxyTried !== '1') {
                imgEl.dataset.proxyTried = '1';
                imgEl.src = proxySrc;
                return;
            }
            imgEl.style.display = 'none';
            if (isAvatar && imgEl.nextElementSibling) {
                imgEl.nextElementSibling.style.display = 'flex';
            }
        }

        function updateMetaAvatarDiagUi(diagMsg) {
            const banner = document.getElementById('omni-avatar-diag-banner');
            const textEl = document.getElementById('omni-avatar-diag-text');
            if (!banner || !textEl) return;
            const clean = String(diagMsg || '').trim();
            textEl.textContent = clean;
            banner.classList.toggle('hidden', clean === '');
        }

        function setOmniSyncPillUi(mode, labelText) {
            const pill = document.getElementById('omni-live-sync-pill');
            const dot = document.getElementById('omni-live-sync-dot');
            const label = document.getElementById('omni-live-sync-label');
            if (label && labelText) label.textContent = labelText;
            if (!pill || !dot) return;
            if (mode === 'warn') {
                pill.className = 'px-2 py-1 rounded-md bg-amber-50 text-amber-800 border border-amber-300 text-[9.5px] font-bold inline-flex items-center gap-1 whitespace-nowrap';
                dot.className = 'w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse';
            } else {
                pill.className = 'px-2 py-1 rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200 text-[9.5px] font-bold inline-flex items-center gap-1 whitespace-nowrap';
                dot.className = 'w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse';
            }
        }

        const CHANNEL_BRAND_BG = {
            tiktok: 'bg-[#111827] text-white',
            instagram: 'bg-gradient-to-tr from-[#F58529] via-[#DD2A7B] to-[#8134AF] text-white',
            facebook: 'bg-[#1877F2] text-white',
            line: 'bg-[#06C755] text-white',
            grabfood: 'bg-[#00B14F] text-white',
            shopeefood: 'bg-[#EE4D2D] text-white',
            lineman: 'bg-[#00B900] text-white',
            web: 'bg-[#E50914] text-white',
        };

        const CHANNEL_ICON_MAP = {
            web: '<svg class="w-3 h-3 stroke-current shrink-0" fill="none" stroke-width="1.9" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" stroke-linejoin="round" d="M3 12h18M12 3a14.5 14.5 0 014 9 14.5 14.5 0 01-4 9 14.5 14.5 0 01-4-9 14.5 14.5 0 014-9z"/></svg>',
            line: '<svg class="w-3 h-3 stroke-current shrink-0" fill="none" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 11.5c0 4.142-4.03 7.5-9 7.5a10.4 10.4 0 01-3.385-.556L4 20l1.19-3.168C4.434 15.656 4 14.132 4 12.5 4 8.358 8.03 5 13 5s8 3.358 8 6.5z"/></svg>',
            facebook: '<svg class="w-3 h-3 stroke-current shrink-0" fill="none" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3a9 9 0 00-9 9c0 2.55 1.06 4.85 2.76 6.49V21l2.7-1.48c1.1.3 2.29.48 3.54.48a9 9 0 100-18z"/></svg>',
            instagram: '<svg class="w-3 h-3 stroke-current shrink-0" fill="none" stroke-width="1.9" viewBox="0 0 24 24"><rect x="3.5" y="3.5" width="17" height="17" rx="5"/><circle cx="12" cy="12" r="3.75"/></svg>',
            tiktok: '<svg class="w-3 h-3 stroke-current shrink-0" fill="none" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14 4v11.5a3.5 3.5 0 11-3.5-3.5c.35 0 .7.05 1 .15V4h2.5c.7 2.4 2.3 3.9 4.5 4.3V11"/></svg>',
            grabfood: '<svg class="w-3 h-3 stroke-current shrink-0" fill="none" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 7h12l1 12H5L6 7z"/><path stroke-linecap="round" stroke-linejoin="round" d="M9 7V6a3 3 0 016 0v1"/></svg>',
            shopeefood: '<svg class="w-3 h-3 stroke-current shrink-0" fill="none" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 7h12l1 12H5L6 7z"/><path stroke-linecap="round" stroke-linejoin="round" d="M9 7V6a3 3 0 016 0v1"/></svg>',
            lineman: '<svg class="w-3 h-3 stroke-current shrink-0" fill="none" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 7h12l1 12H5L6 7z"/><path stroke-linecap="round" stroke-linejoin="round" d="M9 7V6a3 3 0 016 0v1"/></svg>',
        };

        const OMNI_TAB_ACTIVE_CLS = {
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

        const OMNI_ALL_CYCLE_MODES = ['all', 'social', 'delivery'];
        const OMNI_ALL_CYCLE_META = {
            all: { label: 'ข้อความทั้งหมด', bg: OMNI_TAB_ACTIVE_CLS.all },
            social: { label: 'โซเชียลทั้งหมด', bg: OMNI_TAB_ACTIVE_CLS.social },
            delivery: { label: 'เดลิเวอรี่ทั้งหมด', bg: OMNI_TAB_ACTIVE_CLS.delivery },
        };
        let omniAllCountsCache = {
            all: {{ (int) ($channelCounts['all'] ?? 0) }},
            social: {{ (int) ($channelCounts['social'] ?? 0) }},
            delivery: {{ (int) ($channelCounts['delivery'] ?? 0) }},
        };
        let currentAllCycleMode = OMNI_ALL_CYCLE_MODES.includes(currentOmniTabFilter) ? currentOmniTabFilter : 'all';

        function scrollOmniTabToCenter(containerEl, btnEl, instant = false) {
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

        function renderAllSwitchButtonUi() {
            const btn = document.getElementById('omni-all-cycle-btn');
            if (!btn) return;
            const isActiveGroup = OMNI_ALL_CYCLE_MODES.includes(currentOmniTabFilter);
            const mode = OMNI_ALL_CYCLE_MODES.includes(currentAllCycleMode) ? currentAllCycleMode : 'all';
            const meta = OMNI_ALL_CYCLE_META[mode] || OMNI_ALL_CYCLE_META.all;

            btn.dataset.cycleMode = mode;
            btn.className = isActiveGroup
                ? `omni-plat-tab pill-push-btn pill-push-active shrink-0 px-2.5 py-1 rounded-lg text-[10px] font-bold cursor-pointer inline-flex items-center gap-1 whitespace-nowrap ${meta.bg}`
                : 'omni-plat-tab pill-push-btn pill-push-idle shrink-0 px-2.5 py-1 rounded-lg text-[10px] font-bold cursor-pointer inline-flex items-center gap-1 whitespace-nowrap bg-white text-slate-700 border border-slate-200/80 hover:bg-slate-50';

            const lbl = document.getElementById('omni-all-cycle-label');
            if (lbl) lbl.textContent = meta.label;

            const cntEl = document.getElementById('omni-all-cycle-count');
            if (cntEl) {
                cntEl.textContent = String(Number(omniAllCountsCache[mode] || 0));
                cntEl.className = isActiveGroup
                    ? 'omni-plat-count px-1 py-0.2 rounded-full text-[9px] font-semibold bg-white/25 text-white'
                    : 'omni-plat-count px-1 py-0.2 rounded-full text-[9px] font-semibold bg-slate-100 text-slate-500';
            }

            const track = document.getElementById('omni-all-switch-pips');
            if (track) {
                track.className = isActiveGroup
                    ? 'ml-0.5 inline-flex items-center gap-0.5 px-1 py-0.5 rounded-full bg-black/20'
                    : 'ml-0.5 inline-flex items-center gap-0.5 px-1 py-0.5 rounded-full bg-slate-200/80';
                track.querySelectorAll('.omni-switch-pip').forEach((pip) => {
                    const isOn = pip.dataset.switchMode === mode;
                    pip.className = isActiveGroup
                        ? (isOn ? 'omni-switch-pip transition-all w-2.5 h-1 rounded-full bg-white shadow-2xs' : 'omni-switch-pip transition-all w-1 h-1 rounded-full bg-white/40')
                        : (isOn ? 'omni-switch-pip transition-all w-2.5 h-1 rounded-full bg-slate-700' : 'omni-switch-pip transition-all w-1 h-1 rounded-full bg-slate-400/70');
                });
            }

            // Sync top platform tabs visibility to match the active 3-way switch (All / Social / Delivery)
            document.querySelectorAll('#omni-platform-tabs .omni-plat-tab[data-plat]').forEach((tabBtn) => {
                if (tabBtn.id === 'omni-all-cycle-btn') return;
                const grp = tabBtn.dataset.platGroup || 'web';
                const showTab = (mode === 'all') || (grp === mode);
                tabBtn.classList.toggle('hidden', !showTab);
                tabBtn.classList.toggle('inline-flex', showTab);
            });
        }

        function cycleOmniAllSwitch() {
            const wasActiveGroup = OMNI_ALL_CYCLE_MODES.includes(currentOmniTabFilter);
            if (!wasActiveGroup) {
                selectOmniPlatformTab(currentAllCycleMode || 'all');
                return;
            }
            const curIdx = OMNI_ALL_CYCLE_MODES.indexOf(currentAllCycleMode);
            const nextMode = OMNI_ALL_CYCLE_MODES[(curIdx + 1) % OMNI_ALL_CYCLE_MODES.length];
            selectOmniPlatformTab(nextMode);
        }

        function selectOmniPlatformTab(key, instantScroll = false) {
            currentOmniTabFilter = key || 'all';
            if (OMNI_ALL_CYCLE_MODES.includes(currentOmniTabFilter)) {
                currentAllCycleMode = currentOmniTabFilter;
            }
            document.querySelectorAll('.omni-plat-tab').forEach((btn) => {
                if (btn.id === 'omni-all-cycle-btn') return;
                const plat = btn.dataset.plat || 'all';
                const act = plat === currentOmniTabFilter;
                const activeBg = OMNI_TAB_ACTIVE_CLS[plat] || OMNI_TAB_ACTIVE_CLS.all;
                btn.className = act
                    ? `omni-plat-tab pill-push-btn pill-push-active shrink-0 px-2.5 py-1 rounded-lg text-[10px] font-bold cursor-pointer inline-flex items-center gap-1 whitespace-nowrap ${activeBg}`
                    : 'omni-plat-tab pill-push-btn pill-push-idle shrink-0 px-2.5 py-1 rounded-lg text-[10px] font-bold cursor-pointer inline-flex items-center gap-1 whitespace-nowrap bg-white text-slate-700 border border-slate-200/80 hover:bg-slate-50';
                const cntBadge = btn.querySelector('.omni-plat-count');
                if (cntBadge) {
                    cntBadge.className = act
                        ? 'omni-plat-count px-1 py-0.2 rounded-full text-[9px] font-semibold bg-white/25 text-white'
                        : 'omni-plat-count px-1 py-0.2 rounded-full text-[9px] font-semibold bg-slate-100 text-slate-500';
                }
            });
            renderAllSwitchButtonUi();
            filterOmniThreads();

            const targetBtn = OMNI_ALL_CYCLE_MODES.includes(currentOmniTabFilter)
                ? document.getElementById('omni-all-cycle-btn')
                : document.querySelector(`#omni-platform-tabs .omni-plat-tab[data-plat="${CSS.escape(currentOmniTabFilter)}"]`);
            scrollOmniTabToCenter(document.getElementById('omni-platform-tabs'), targetBtn, instantScroll);
        }

        function setOmniQuickFilter(mode) {
            currentOmniQuickFilter = mode || 'all';
            let activeBtn = null;
            document.querySelectorAll('.omni-qfilter').forEach((btn) => {
                const act = btn.dataset.qfilter === currentOmniQuickFilter;
                if (act) activeBtn = btn;
                btn.className = act
                    ? 'omni-qfilter pill-push-btn pill-push-active shrink-0 px-2 py-0.5 rounded-full text-[9.5px] font-semibold cursor-pointer bg-[#EBF5FF] text-[#0A66C2] border border-sky-200/80'
                    : 'omni-qfilter pill-push-btn pill-push-idle shrink-0 px-2 py-0.5 rounded-full text-[9.5px] font-semibold cursor-pointer bg-white text-slate-700 hover:bg-slate-100 border border-slate-200/80';
            });
            filterOmniThreads();
            scrollOmniTabToCenter(document.getElementById('omni-quick-filters'), activeBtn, false);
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
                    || (currentOmniTabFilter === 'social'
                        ? ['line', 'facebook', 'instagram', 'tiktok'].includes(ch)
                        : (currentOmniTabFilter === 'delivery'
                            ? ['grabfood', 'shopeefood', 'lineman'].includes(ch)
                            : ch === currentOmniTabFilter));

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

        async function loadOmniThread(threadKey, silent = false) {
            if (!threadKey) return;
            const threadChanged = currentOmniThreadKey !== threadKey;
            currentOmniThreadKey = threadKey;
            try {
                const res = await fetch(`{{ route('pos.omnichannel.messages') }}?thread_key=${encodeURIComponent(threadKey)}${silent ? '&silent=1' : ''}`, {
                    cache: 'no-store',
                    headers: { 'Accept': 'application/json' }
                });
                const data = await res.json();
                if (!data.success) return;

                currentOmniChannel = data.channel || 'web';
                currentOmniOrderNo = data.order?.order_no || '';
                currentOmniPageName = data.page_name || '';
                currentOmniCustomerAvatar = data.customer_avatar || '';
                const chLabel = data.channel_meta?.label || 'เว็บร้านค้า';
                const iconSvg = CHANNEL_ICON_MAP[currentOmniChannel] || CHANNEL_ICON_MAP.web;

                const badgeEl = document.getElementById('omni-active-source-badge');
                if (badgeEl && data.channel_meta) {
                    badgeEl.className = 'inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[9.5px] font-bold bg-[#F0F2F5] text-slate-700 border border-slate-200/80 shrink-0';
                    if (data.page_name) {
                        const pageImg = data.page_avatar
                            ? `<img src="${escHtml(data.page_avatar)}" alt="" class="w-3.5 h-3.5 rounded-full object-cover shrink-0">`
                            : iconSvg;
                        badgeEl.innerHTML = `${pageImg}<span>${escHtml(data.page_name)}</span>`;
                    } else {
                        badgeEl.innerHTML = `${iconSvg}<span>มาจาก: ${escHtml(chLabel)}</span>`;
                    }
                }

                const replyInput = document.getElementById('omni-reply-input');
                if (replyInput) replyInput.placeholder = `ตอบกลับข้อความใน ${chLabel}... (Enter ส่ง · Shift+Enter ขึ้นบรรทัดใหม่)`;

                const orderCard = document.getElementById('omni-order-card');
                if (orderCard) {
                    if (data.order) {
                        const ordItemsHtml = (data.order.items || []).map((it) => `<div class="flex justify-between"><span>${escHtml(it.product_name || '')}</span><span class="font-bold">x${Number(it.quantity_sticks || it.quantity || 1)}</span></div>`).join('');
                        orderCard.innerHTML = `<div class="flex items-center justify-between">
                            <span class="px-1.5 py-0.5 rounded bg-slate-900 text-white font-bold">คิว ${escHtml(data.order.queue_number || '-')}</span>
                            <span class="font-bold text-[#0A66C2]">฿${Number(data.order.total_amount || 0).toFixed(2)}</span>
                        </div>
                        <div class="text-[9.5px] text-slate-600">สถานะ: <strong>${escHtml(data.order.status || '')}</strong></div>
                        <div class="space-y-0.5 pt-1 border-t border-slate-200">${ordItemsHtml}</div>`;
                    } else {
                        orderCard.innerHTML = '<div class="text-slate-500">แชทนี้ยังไม่ได้ผูกออเดอร์ สามารถสร้างคำสั่งซื้อส่งเข้าจอครัวจากด้านล่างได้เลย</div>';
                    }
                }
                const aboutPhoneEl = document.getElementById('omni-about-phone');
                if (aboutPhoneEl) {
                    aboutPhoneEl.textContent = data.order?.customer_phone || data.order?.ip_address || 'ไม่ได้ระบุเบอร์/IP';
                }

                const msgs = data.messages || [];
                const nextDigest = msgs.map((m) => `${m.id || ''}:${m.message_type || 'text'}:${Array.from(String(m.message || '')).length}:${m.time_full || ''}:${m.meta_payload?.slip_details ? '1' : '0'}:${m.meta_payload?.file_summary ? '1' : '0'}:${m.customer_avatar ? '1' : '0'}`).join('|');
                const stream = document.getElementById('omni-messages-stream');
                if (stream && (!silent || threadChanged || nextDigest !== lastMessagesDigest)) {
                    const wasNearBottom = (stream.scrollHeight - stream.scrollTop - stream.clientHeight) < 90;
                    const prevScrollTop = stream.scrollTop;
                    stream.innerHTML = buildMessagesStreamHtml(msgs);
                    lastMessagesDigest = nextDigest;
                    if (!silent || threadChanged || wasNearBottom) {
                        stream.scrollTop = stream.scrollHeight;
                    } else {
                        stream.scrollTop = prevScrollTop;
                    }
                }

                const activeName = data.customer_name || document.querySelector(`.omni-thread-row[data-thread-key="${CSS.escape(threadKey)}"] .omni-row-name`)?.textContent || 'ลูกค้า';
                ['omni-active-customer-name', 'omni-right-customer-name'].forEach((id) => {
                    const el = document.getElementById(id);
                    if (el) el.textContent = activeName;
                });
                const activeAvaWrap = document.getElementById('omni-active-avatar-wrap');
                if (activeAvaWrap) activeAvaWrap.innerHTML = buildCustomerAvatarHtml(currentOmniCustomerAvatar, activeName, 'w-7 h-7 text-[10px]', threadKey);
                const rightAvaWrap = document.getElementById('omni-right-avatar-wrap');
                if (rightAvaWrap) rightAvaWrap.innerHTML = buildCustomerAvatarHtml(currentOmniCustomerAvatar, activeName, 'w-9 h-9 text-xs', threadKey);
                const subEl = document.getElementById('omni-active-sub');
                if (subEl) subEl.textContent = currentOmniOrderNo || threadKey;
                const rightCh = document.getElementById('omni-right-channel-label');
                if (rightCh) rightCh.textContent = `มาจาก ${chLabel}`;
                const aboutCh = document.getElementById('omni-about-channel');
                if (aboutCh) aboutCh.textContent = chLabel;

                document.querySelectorAll('.omni-thread-row').forEach((r) => {
                    const isSel = r.dataset.threadKey === threadKey;
                    r.classList.toggle('bg-[#EBF5FF]/70', isSel);
                    r.classList.toggle('border-r-[3px]', isSel);
                    r.classList.toggle('border-r-[#0A66C2]', isSel);
                    if (isSel && currentOmniCustomerAvatar) {
                        const rowCustWrap = r.querySelector('.omni-row-cust-avatar');
                        if (rowCustWrap && !rowCustWrap.querySelector('img')) {
                            rowCustWrap.innerHTML = buildCustomerAvatarHtml(currentOmniCustomerAvatar, activeName, 'w-8 h-8 text-xs', threadKey);
                        }
                    }
                });
            } catch (e) {}
        }

        function buildCustomerAvatarHtml(avatarUrl, name, sizeCls = 'w-8 h-8 text-xs', threadKey = '') {
            const cleanName = String(name || 'ลูกค้า').trim() || 'ลูกค้า';
            const initial = escHtml(cleanName.slice(0, 1));
            const url = String(avatarUrl || '').trim();
            const cleanKey = String(threadKey || '').trim();
            const proxyUrl = cleanKey ? `${OMNI_THREAD_AVATAR_URL}?thread_key=${encodeURIComponent(cleanKey)}` : '';
            const fallback = `<div style="${url ? 'display:none' : ''}" class="${sizeCls} rounded-full bg-slate-200 text-slate-700 font-bold flex items-center justify-center shrink-0">${initial}</div>`;
            if (url) {
                const proxyAttr = proxyUrl ? ` data-proxy-src="${escHtml(proxyUrl)}"` : '';
                return `<img src="${escHtml(url)}" alt="${escHtml(cleanName)}"${proxyAttr} referrerpolicy="no-referrer" onerror="omniHandleImgFallback(this, true)" class="${sizeCls} rounded-full object-cover border border-slate-200/80 shrink-0 bg-slate-100">${fallback}`;
            }
            return fallback;
        }

        function buildBrandTileHtml(channel, boxCls = 'w-[15px] h-[15px] rounded-[4px]', iconCls = 'w-2.5 h-2.5') {
            const ch = (channel || 'web').toLowerCase();
            const bg = CHANNEL_BRAND_BG[ch] || CHANNEL_BRAND_BG.web;
            const icon = ch === 'facebook'
                ? `<svg class="${iconCls} fill-current shrink-0" viewBox="0 0 24 24"><path d="M12 2a10 10 0 00-1.56 19.88v-6.96H7.9v-2.9h2.54V9.8c0-2.5 1.49-3.89 3.78-3.89 1.1 0 2.24.2 2.24.2v2.46H15.2c-1.24 0-1.63.77-1.63 1.56v1.89h2.78l-.44 2.9h-2.34v6.96A10 10 0 0012 2z"/></svg>`
                : (CHANNEL_ICON_MAP[ch] || CHANNEL_ICON_MAP.web).replace('w-3 h-3', iconCls);
            return `<span class="inline-flex items-center justify-center shrink-0 ${boxCls} ${bg} shadow-2xs">${icon}</span>`;
        }

        function buildOmniThreadRowHtml(th) {
            const ch = th.channel || 'web';
            const cMeta = th.channel_meta || { label: ch };
            const isSelected = th.thread_key === currentOmniThreadKey;
            const hasUnread = Number(th.unread_count || 0) > 0;
            const hasOrder = !!th.order_no;
            const custName = th.customer_name || 'ลูกค้า';
            const custInitial = custName.slice(0, 1) || 'ล';
            const hay = `${custName} ${th.queue_number || ''} ${th.external_order_id || ''} ${cMeta.label || ''} ${th.last_message || ''}`.toLowerCase();

            let originBadge = '';
            if (th.page_name) {
                const avatarHtml = th.page_avatar
                    ? `<img src="${escHtml(th.page_avatar)}" alt="${escHtml(th.page_name)}" onerror="this.style.display='none'; this.nextElementSibling.style.display='inline-flex';" class="w-3.5 h-3.5 rounded-full object-cover border border-white shrink-0"><span style="display:none">${buildBrandTileHtml(ch, 'w-3.5 h-3.5 rounded-full', 'w-2 h-2')}</span>`
                    : buildBrandTileHtml(ch, 'w-3.5 h-3.5 rounded-full', 'w-2 h-2');
                originBadge = `<span class="inline-flex items-center gap-1 pl-0.5 pr-2 py-0.5 rounded-full bg-[#F0F2F5] text-slate-800 text-[9px] font-bold max-w-full">${avatarHtml}<span class="truncate">${escHtml(th.page_name)}</span></span>`;
            } else {
                originBadge = `<span class="inline-flex items-center gap-1 pl-1 pr-1.5 py-0.5 rounded bg-[#F0F2F5] text-slate-800 text-[9px] font-bold max-w-full">${buildBrandTileHtml(ch, 'w-3.5 h-3.5 rounded-[3px]', 'w-2 h-2')}<span class="truncate">มาจาก ${escHtml(cMeta.label)}</span></span>`;
            }

            return `<button type="button" onclick="loadOmniThread('${escHtml(th.thread_key)}')"
                data-thread-key="${escHtml(th.thread_key)}"
                data-channel="${escHtml(ch)}"
                data-unread="${hasUnread ? '1' : '0'}"
                data-has-order="${hasOrder ? '1' : '0'}"
                data-search="${escHtml(hay)}"
                class="omni-thread-row w-full text-left px-2.5 py-2 hover:bg-slate-50 transition-all flex items-start gap-2 cursor-pointer ${isSelected ? 'bg-[#EBF5FF]/70 border-r-[3px] border-r-[#0A66C2]' : ''}">
                <div class="relative shrink-0 mt-0.5">
                    <span class="omni-row-cust-avatar inline-flex">${buildCustomerAvatarHtml(th.customer_avatar, custName, 'w-8 h-8 text-xs', th.thread_key || '')}</span>
                    <span class="absolute -bottom-0.5 -right-0.5 ring-[1.5px] ring-white rounded-[4px]" title="มาจาก ${escHtml(cMeta.label)}">${buildBrandTileHtml(ch, 'w-[15px] h-[15px] rounded-[4px]', 'w-2.5 h-2.5')}</span>
                </div>
                <div class="flex-1 min-w-0">
                    <div class="flex items-center justify-between gap-1.5">
                        <span class="omni-row-name text-[11px] font-bold text-slate-900 truncate">${escHtml(custName)}</span>
                        <span class="text-[9.5px] text-slate-400 font-medium tabular-nums shrink-0">${escHtml(th.time_hm || '')}</span>
                    </div>
                    <div class="flex items-center justify-between gap-1.5 mt-0.5">
                        <p class="text-[10px] ${hasUnread ? 'font-bold text-slate-900' : 'text-slate-600'} truncate">
                            ${th.last_message_sender === 'shop' ? '<span class="text-slate-500 font-medium">คุณ: </span>' : ''}<span>${escHtml(th.last_message || '')}</span>
                        </p>
                        ${hasUnread ? `<span class="px-1 py-0.2 rounded-full bg-[#0A66C2] text-white text-[8.5px] font-bold shrink-0">${Number(th.unread_count)}</span>` : ''}
                    </div>
                    <div class="flex items-center flex-wrap gap-1 mt-1">
                        ${originBadge}
                        ${th.queue_number ? `<span class="px-1 py-0.2 rounded bg-slate-800 text-white text-[8.5px] font-bold">คิว ${escHtml(th.queue_number)}</span>` : ''}
                        ${th.external_order_id ? `<span class="px-1 py-0.2 rounded bg-slate-100 border border-slate-200 text-slate-700 text-[8.5px] font-bold">#${escHtml(th.external_order_id)}</span>` : ''}
                    </div>
                </div>
            </button>`;
        }

        function updatePlatformTabsCounts(counts, unread) {
            if (!counts) return;
            omniAllCountsCache = {
                all: Number(counts.all || 0),
                social: Number(counts.social || 0),
                delivery: Number(counts.delivery || 0),
            };
            renderAllSwitchButtonUi();
            document.querySelectorAll('.omni-plat-tab').forEach((btn) => {
                if (btn.id === 'omni-all-cycle-btn') return;
                const key = btn.dataset.plat || 'all';
                const cnt = Number(counts[key] || 0);
                const unr = Number((unread && unread[key]) || 0);
                let badgeEl = btn.querySelector('.omni-plat-unread, .omni-plat-count');
                if (!badgeEl) return;
                if (unr > 0) {
                    badgeEl.className = 'omni-plat-unread px-1 py-0.2 rounded-full bg-[#B91C1C] text-white text-[8.5px] font-extrabold leading-tight';
                    badgeEl.textContent = unr > 9 ? '9+' : String(unr);
                } else {
                    const act = key === currentOmniTabFilter;
                    badgeEl.className = `omni-plat-count px-1 py-0.2 rounded-full text-[9px] font-semibold ${act ? 'bg-white/25 text-white' : 'bg-slate-100 text-slate-500'}`;
                    badgeEl.textContent = String(cnt);
                }
            });
        }

        async function refreshThreadsListSilently() {
            try {
                const res = await fetch(`{{ route('pos.omnichannel.threads') }}`, {
                    cache: 'no-store',
                    headers: { 'Accept': 'application/json' }
                });
                const data = await res.json();
                if (!data.success) return;

                updatePlatformTabsCounts(data.counts, data.unread);
                const threads = data.threads || [];
                const nextThreadsDigest = threads.map((t) => `${t.thread_key || ''}:${t.unread_count || 0}:${t.sort_ts || 0}:${t.last_message_sender || ''}:${t.time_hm || ''}:${t.last_message || ''}:${t.customer_avatar || ''}`).join('|');
                const listEl = document.getElementById('omni-threads-list');
                if (listEl && nextThreadsDigest !== lastThreadsDigest) {
                    lastThreadsDigest = nextThreadsDigest;
                    if (threads.length > 0) {
                        listEl.innerHTML = threads.map((th) => buildOmniThreadRowHtml(th)).join('');
                        if (!currentOmniThreadKey) {
                            currentOmniThreadKey = threads[0].thread_key;
                        }
                        filterOmniThreads();
                    }
                }
            } catch (e) {}
        }

        async function refreshOmnichannelLive(forceScroll = false) {
            if (isLivePollingBusy) return;
            isLivePollingBusy = true;
            try {
                await refreshThreadsListSilently();
                if (currentOmniThreadKey) {
                    await loadOmniThread(currentOmniThreadKey, !forceScroll);
                }
            } finally {
                isLivePollingBusy = false;
            }
        }

        async function runSilentMetaBackgroundSync() {
            if (isMetaBgSyncBusy || document.hidden || !OMNI_META_CONNECTED) return;
            isMetaBgSyncBusy = true;
            try {
                const res = await fetch("{{ route('pos.omnichannel.oauth.meta.sync') }}", {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': OMNI_CSRF, 'Accept': 'application/json' },
                    body: JSON.stringify({ light: true }),
                });
                const data = await res.json();
                const syncErrs = Array.isArray(data.sync?.errors) ? data.sync.errors : [];
                if (res.ok && data.success) {
                    if (data.throttled) {
                        return;
                    }
                    const hm = new Intl.DateTimeFormat('en-GB', { timeZone: 'Asia/Bangkok', hour: '2-digit', minute: '2-digit', hour12: false }).format(new Date());
                    if (syncErrs.length > 0) {
                        setOmniSyncPillUi('warn', `ซิงค์บางเพจพลาด ${hm} น.`);
                        updateMetaAvatarDiagUi(`ซิงค์ไม่ครบ: ${syncErrs[0]}`);
                    } else {
                        const newCnt = Number(data.sync?.messages || 0);
                        setOmniSyncPillUi('ok', newCnt > 0 ? `อัปเดต ${hm} น. (+${newCnt})` : `อัปเดต ${hm} น.`);
                        if (typeof data.avatar_diag === 'string') {
                            updateMetaAvatarDiagUi(data.avatar_diag);
                        }
                    }
                    if ((data.sync?.messages || 0) > 0 || (data.sync?.updated_messages || 0) > 0 || (data.sync?.avatars_fetched || 0) > 0) {
                        await refreshOmnichannelLive(false);
                    } else if ((data.sync?.conversations || 0) > 0) {
                        await refreshThreadsListSilently();
                    }
                } else if (syncErrs.length > 0 || data.message) {
                    setOmniSyncPillUi('warn', 'ซิงค์ Meta ไม่สำเร็จ');
                    updateMetaAvatarDiagUi(syncErrs[0] || data.message || '');
                }
            } catch (e) {
            } finally {
                isMetaBgSyncBusy = false;
            }
        }

        let currentOmniPageName = @json($activeThread['page_name'] ?? '');
        let activeModalMsg = null;
        let activeReplyQuote = null;
        let lastMsgTapAt = 0;
        let lastMsgTapId = null;

        function formatBkkMsgTime(isoStr) {
            if (!isoStr) return { hm: '', full: '' };
            try {
                const d = new Date(isoStr);
                if (isNaN(d.getTime())) return { hm: '', full: '' };
                const hm = new Intl.DateTimeFormat('en-GB', { timeZone: 'Asia/Bangkok', hour: '2-digit', minute: '2-digit', hour12: false }).format(d) + ' น.';
                const datePart = new Intl.DateTimeFormat('en-GB', { timeZone: 'Asia/Bangkok', day: '2-digit', month: '2-digit', year: 'numeric' }).format(d);
                return { hm, full: `${datePart} ${hm}` };
            } catch (e) {
                return { hm: '', full: '' };
            }
        }

        function formatBubbleTextHtml(text, isLightBubble = true) {
            const raw = String(text || '');
            if (!raw) return '';
            const linkCls = isLightBubble
                ? 'underline text-[#0A66C2] hover:text-[#084d94] break-all [overflow-wrap:anywhere] whitespace-normal font-medium'
                : 'underline text-white hover:text-slate-100 break-all [overflow-wrap:anywhere] whitespace-normal font-medium';
            const urlRe = /https?:\/\/[^\s<>"']+/gi;
            let out = '';
            let lastIdx = 0;
            let match;
            while ((match = urlRe.exec(raw)) !== null) {
                if (match.index > lastIdx) {
                    out += escHtml(raw.slice(lastIdx, match.index));
                }
                const safeUrl = escHtml(match[0]);
                out += `<a href="${safeUrl}" target="_blank" rel="noopener" onclick="event.stopPropagation()" class="${linkCls}">${safeUrl}</a>`;
                lastIdx = urlRe.lastIndex;
            }
            if (lastIdx < raw.length) {
                out += escHtml(raw.slice(lastIdx));
            }
            return out;
        }

        function buildMetaExtrasHtml(meta, mType, msgId = '', primaryImg = '', isLightBubble = true) {
            if (!meta || typeof meta !== 'object') {
                return {
                    html: '',
                    hasNonImage: false,
                    hasMultiImages: false,
                    singleImgUrl: primaryImg || '',
                    singleImgIdx: 0,
                };
            }
            let atts = Array.isArray(meta.attachments) ? meta.attachments : [];
            if (!atts.length) {
                const singleUrl = String(meta.file_url || meta.video_url || meta.audio_url || '').trim();
                if (singleUrl) {
                    const fName = String(meta.file_name || 'ไฟล์แนบ').trim();
                    const extFromPath = (singleUrl.split('?')[0].split('.').pop() || fName.split('.').pop() || '').toUpperCase();
                    const kind = meta.video_url ? 'video' : (meta.audio_url ? 'audio' : 'file');
                    atts = [{ kind, url: singleUrl, file_name: fName, ext: meta.ext || extFromPath || kind.toUpperCase(), size_label: meta.size_label || '' }];
                }
            }

            const hasId = msgId !== '' && msgId !== null && msgId !== undefined;
            const proxyBase = hasId ? OMNI_MEDIA_URL_TPL.replace('__MSG_ID__', encodeURIComponent(msgId)) : '';
            const hasAiSummary = Boolean(meta.file_summary && typeof meta.file_summary === 'object');
            const imageEntries = [];
            let seenPrimary = false;
            let hasNonImage = Boolean(meta.link || meta.note || meta.is_sticker);
            let out = '';

            atts.forEach((att, idx) => {
                if (!att || typeof att !== 'object') return;
                const kind = String(att.kind || 'file').toLowerCase();
                const rawUrl = String(att.url || '').trim();
                if (!rawUrl) return;
                if (kind !== 'image') hasNonImage = true;

                const streamUrl = hasId ? `${proxyBase}?idx=${idx}` : rawUrl;
                const dlUrl = hasId ? `${proxyBase}?idx=${idx}&download=1` : rawUrl;
                const fName = String(att.file_name || 'ไฟล์แนบ').trim() || 'ไฟล์แนบ';
                const extGuess = String(att.ext || rawUrl.split('?')[0].split('.').pop() || (fName.includes('.') ? fName.split('.').pop() : '') || (kind === 'file' ? 'FILE' : kind)).toUpperCase();
                const sizeLbl = String(att.size_label || meta.size_label || '').trim();
                const metaLine = [sizeLbl, extGuess].filter(Boolean).join(' · ');

                if (kind === 'image') {
                    if (primaryImg && rawUrl === primaryImg) seenPrimary = true;
                    imageEntries.push({
                        idx,
                        url: rawUrl,
                        streamUrl,
                        file_name: fName || 'รูปภาพจากแชท',
                        ext: extGuess || 'JPG',
                        size_label: sizeLbl,
                        mime_type: String(att.mime_type || 'image/jpeg'),
                    });
                } else if (kind === 'video') {
                    out += `<div onclick="event.stopPropagation()" class="mt-1.5 rounded-lg overflow-hidden border border-slate-200/90 bg-slate-950 text-white">
                        <video controls playsinline preload="metadata" src="${escHtml(streamUrl)}" class="max-h-44 w-full bg-black"></video>
                        <div class="px-2 py-1 bg-slate-900 flex items-center justify-between gap-2 text-[9.5px]">
                            <span class="truncate text-slate-200">${escHtml(fName)}${sizeLbl ? ' · ' + escHtml(sizeLbl) : ''}</span>
                            <button type="button" onclick="openMediaViewerModal(this.closest('.omni-msg-item'), ${idx}, event)" class="shrink-0 font-bold text-white hover:underline cursor-pointer">ขยาย ↗</button>
                        </div>
                    </div>`;
                } else if (kind === 'audio') {
                    out += `<div onclick="event.stopPropagation()" class="mt-1.5 rounded-lg bg-white border border-slate-200/90 p-2 text-slate-900 min-w-[200px]">
                        <div class="flex items-center justify-between gap-2 text-[9.5px] font-bold text-slate-700 mb-1">
                            <span class="truncate">🔊 ${escHtml(fName)}</span>
                            <span class="text-slate-400 shrink-0">${escHtml(metaLine)}</span>
                        </div>
                        <audio controls preload="metadata" src="${escHtml(streamUrl)}" class="w-full h-7"></audio>
                    </div>`;
                } else {
                    const aiBadge = hasAiSummary ? `<span class="inline-flex items-center px-1 py-0.2 rounded bg-emerald-50 text-emerald-700 border border-emerald-200 text-[8.5px] font-bold">✓ AI อ่านแล้ว</span>` : '';
                    out += `<div onclick="event.stopPropagation()" class="mt-1.5 rounded-lg bg-white hover:bg-slate-50 border border-slate-200/90 p-2 flex items-center gap-2 text-slate-900 w-full max-w-full min-w-0 shadow-2xs">
                        <div class="w-7 h-7 rounded-full bg-slate-100 border border-slate-200 flex items-center justify-center shrink-0 font-extrabold text-[9px] text-slate-800">${escHtml(extGuess.slice(0, 4))}</div>
                        <div class="min-w-0 flex-1">
                            <div class="text-[10.5px] font-bold text-slate-900 break-words [overflow-wrap:anywhere] leading-snug">${escHtml(fName)}</div>
                            <div class="flex items-center gap-1 flex-wrap text-[9.5px] text-slate-500 mt-0.5"><span>${escHtml(metaLine)}</span>${aiBadge}</div>
                        </div>
                        <div class="flex items-center gap-1 shrink-0">
                            <button type="button" onclick="openMediaViewerModal(this.closest('.omni-msg-item'), ${idx}, event)" class="px-1.5 py-0.5 rounded-md bg-slate-900 hover:bg-slate-800 text-white text-[9px] font-bold cursor-pointer transition">เปิดอ่าน</button>
                            <a href="${escHtml(dlUrl)}" target="_blank" rel="noopener" title="ดาวน์โหลดไฟล์" class="w-6 h-6 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-700 flex items-center justify-center text-[10px] font-bold">↓</a>
                        </div>
                    </div>`;
                }
            });

            if (primaryImg && !seenPrimary) {
                imageEntries.unshift({
                    idx: 0,
                    url: primaryImg,
                    streamUrl: hasId ? `${proxyBase}?idx=0` : primaryImg,
                    file_name: String(meta.file_name || 'รูปภาพจากแชท'),
                    ext: String(meta.ext || 'JPG'),
                    size_label: String(meta.size_label || ''),
                    mime_type: 'image/jpeg',
                });
            }

            if (imageEntries.length >= 2) {
                const gridMargin = out !== '' ? 'mt-1.5 ' : '';
                let gridHtml = `<div class="grid grid-cols-2 gap-0.5 ${gridMargin}w-[228px] max-w-full rounded-xl overflow-hidden bg-white">`;
                imageEntries.forEach((ie) => {
                    gridHtml += `<button type="button" class="omni-album-tile aspect-square w-full overflow-hidden bg-slate-100 block cursor-zoom-in relative group/img"
                        data-msg-id="${escHtml(msgId)}" data-att-idx="${ie.idx}" data-url="${escHtml(ie.url)}"
                        data-title="${escHtml(ie.file_name)}" data-ext="${escHtml(ie.ext)}" data-size-label="${escHtml(ie.size_label)}" data-mime="${escHtml(ie.mime_type)}"
                        onclick="openAlbumTileViewer(this, event)">
                        <img src="${escHtml(ie.url)}" data-proxy-src="${escHtml(ie.streamUrl || ie.url)}" referrerpolicy="no-referrer" onerror="omniHandleImgFallback(this, false)" alt="img" class="w-full h-full object-cover group-hover/img:scale-105 transition duration-200">
                    </button>`;
                });
                gridHtml += '</div>';
                out += gridHtml;
            }

            if (meta.link) {
                const linkColor = isLightBubble ? 'text-[#0A66C2] hover:text-[#084d94]' : 'text-white hover:text-slate-100';
                out += `<a href="${escHtml(meta.link)}" target="_blank" rel="noopener" onclick="event.stopPropagation()" class="mt-1 block text-[10px] font-bold underline ${linkColor} break-all [overflow-wrap:anywhere] whitespace-normal leading-snug">${escHtml(meta.link)} ↗</a>`;
            }
            if (meta.note && mType === 'attachment') {
                out += `<div class="mt-1 text-[9px] text-slate-500 break-words [overflow-wrap:anywhere]">${escHtml(meta.note)}</div>`;
            }

            return {
                html: out,
                hasNonImage,
                hasMultiImages: imageEntries.length >= 2,
                singleImgUrl: imageEntries.length === 1 ? imageEntries[0].url : '',
                singleImgStreamUrl: imageEntries.length === 1 ? (imageEntries[0].streamUrl || imageEntries[0].url) : '',
                singleImgIdx: imageEntries.length === 1 ? imageEntries[0].idx : 0,
            };
        }

        function isPurePhotoMsg(m) {
            if (!m || typeof m !== 'object') return false;
            const mType = m.message_type || 'text';
            if (mType !== 'text' && mType !== 'attachment') return false;
            if (String(m.message || '').trim() !== '') return false;
            if (!String(m.image_url || '').trim()) return false;
            const meta = (m.meta_payload && typeof m.meta_payload === 'object') ? m.meta_payload : {};
            if (meta.is_sticker || meta.file_url || meta.video_url || meta.audio_url || meta.link || meta.slip_details) return false;
            const atts = Array.isArray(meta.attachments) ? meta.attachments : [];
            if (atts.some((a) => a && String(a.kind || 'file').toLowerCase() !== 'image')) return false;
            return true;
        }

        function msgTimestampSec(m) {
            const iso = m?.iso_at || m?.created_at || '';
            if (!iso) return 0;
            const t = Date.parse(iso);
            return isNaN(t) ? 0 : Math.floor(t / 1000);
        }

        function buildMessagesStreamHtml(msgs) {
            const list = Array.isArray(msgs) ? msgs : [];
            const groups = [];
            list.forEach((m) => {
                const purePhoto = isPurePhotoMsg(m);
                const ts = msgTimestampSec(m);
                const last = groups[groups.length - 1];
                if (purePhoto && last && last.kind === 'photo_run') {
                    const prev = last.items[last.items.length - 1];
                    const prevTs = msgTimestampSec(prev);
                    if ((prev.sender || 'customer') === (m.sender || 'customer') && Math.abs(ts - prevTs) <= 120) {
                        last.items.push(m);
                        return;
                    }
                }
                groups.push({ kind: purePhoto ? 'photo_run' : 'single', items: [m] });
            });

            return groups.map((grp) => {
                if (grp.kind === 'photo_run' && grp.items.length >= 2) {
                    const firstM = grp.items[0];
                    const lastM = grp.items[grp.items.length - 1];
                    const gSender = firstM.sender || 'customer';
                    const senderDisplay = firstM.sender_display || (gSender === 'shop' ? (firstM.sender_name || currentOmniPageName || 'แอดมินร้าน') : (firstM.customer_name || 'ลูกค้า'));
                    const lastFormatted = (!lastM.time_full && (lastM.iso_at || lastM.created_at)) ? formatBkkMsgTime(lastM.iso_at || lastM.created_at) : { hm: lastM.time_hm || '', full: lastM.time_full || '' };
                    const gTimeFull = lastFormatted.full || lastFormatted.hm || '';
                    const tiles = [];

                    grp.items.forEach((gm) => {
                        const gmMeta = (gm.meta_payload && typeof gm.meta_payload === 'object') ? gm.meta_payload : {};
                        const gmMetaJson = JSON.stringify(gmMeta);
                        const gmFormatted = (!gm.time_full && (gm.iso_at || gm.created_at)) ? formatBkkMsgTime(gm.iso_at || gm.created_at) : { hm: gm.time_hm || '', full: gm.time_full || '' };
                        const gmTime = gmFormatted.full || gmFormatted.hm || '';
                        const gmAtts = Array.isArray(gmMeta.attachments) ? gmMeta.attachments : [];
                        const gmId = gm.id || '';
                        const gmProxyBase = (gmId !== '' && gmId !== null) ? OMNI_MEDIA_URL_TPL.replace('__MSG_ID__', encodeURIComponent(gmId)) : '';
                        let pushed = false;
                        gmAtts.forEach((ga, gIdx) => {
                            if (ga && String(ga.kind || '').toLowerCase() === 'image' && ga.url) {
                                tiles.push({
                                    msgId: gmId,
                                    attIdx: gIdx,
                                    url: ga.url,
                                    streamUrl: gmProxyBase ? `${gmProxyBase}?idx=${gIdx}` : ga.url,
                                    fileName: ga.file_name || 'รูปภาพจากแชท',
                                    ext: ga.ext || 'JPG',
                                    sizeLabel: ga.size_label || gmMeta.size_label || '',
                                    mimeType: ga.mime_type || 'image/jpeg',
                                    timeFull: gmTime,
                                    metaJson: gmMetaJson,
                                });
                                pushed = true;
                            }
                        });
                        if (!pushed && gm.image_url) {
                            tiles.push({
                                msgId: gmId,
                                attIdx: 0,
                                url: gm.image_url,
                                streamUrl: gmProxyBase ? `${gmProxyBase}?idx=0` : gm.image_url,
                                fileName: gmMeta.file_name || 'รูปภาพจากแชท',
                                ext: gmMeta.ext || 'JPG',
                                sizeLabel: gmMeta.size_label || '',
                                mimeType: 'image/jpeg',
                                timeFull: gmTime,
                                metaJson: gmMetaJson,
                            });
                        }
                    });

                    const gridTilesHtml = tiles.map((t) => `<button type="button"
                        class="omni-album-tile aspect-square w-full overflow-hidden bg-slate-100 block cursor-zoom-in relative group/img"
                        data-msg-id="${escHtml(t.msgId)}" data-att-idx="${t.attIdx}" data-url="${escHtml(t.url)}"
                        data-title="${escHtml(t.fileName)}" data-ext="${escHtml(t.ext)}" data-size-label="${escHtml(t.sizeLabel)}"
                        data-mime="${escHtml(t.mimeType)}" data-time-full="${escHtml(t.timeFull)}" data-meta="${escHtml(t.metaJson)}"
                        onclick="openAlbumTileViewer(this, event)" ondblclick="openTileMessageActionModal(this, event)">
                        <img src="${escHtml(t.url)}" data-proxy-src="${escHtml(t.streamUrl || t.url)}" referrerpolicy="no-referrer" onerror="omniHandleImgFallback(this, false)" alt="img" class="w-full h-full object-cover group-hover/img:scale-105 transition duration-200">
                    </button>`).join('');

                    const bubbleHtml = `<div onclick="handleMsgBubbleClick(this.closest('.omni-msg-item'), event)" title="คลิก 1 ครั้งดูเวลา · คลิกที่รูปเพื่อดูขนาดเต็ม · ดับเบิลคลิกที่รูปเพื่อจัดการ" class="omni-msg-bubble bg-transparent p-0 cursor-pointer transition"><div class="grid grid-cols-2 gap-0.5 w-[228px] max-w-full rounded-xl overflow-hidden bg-white">${gridTilesHtml}</div></div>`;
                    const footerHtml = `<div class="flex items-center gap-1 text-[9px] text-slate-400 mt-0.5 px-1"><span>${escHtml(gSender === 'shop' ? 'ส่งโดย ' + senderDisplay : senderDisplay)} · ${tiles.length} รูป</span><span class="omni-msg-time hidden text-slate-600 font-semibold">· ${escHtml(gTimeFull)}</span></div>`;
                    const grpAttrs = `data-msg-id="${escHtml(lastM.id || '')}" data-msg-type="album" data-msg-sender="${escHtml(gSender)}" data-msg-name="${escHtml(senderDisplay)}" data-msg-text="" data-msg-image="${escHtml(tiles[0]?.url || '')}" data-msg-meta="{}" data-msg-time-hm="${escHtml(lastFormatted.hm || '')}" data-msg-time-full="${escHtml(gTimeFull)}"`;

                    if (gSender === 'shop') {
                        return `<div class="omni-msg-item omni-album-group flex flex-col items-end group" ${grpAttrs}>${bubbleHtml}${footerHtml}</div>`;
                    }
                    const custAvatarUrl = firstM.customer_avatar || currentOmniCustomerAvatar || '';
                    return `<div class="omni-msg-item omni-album-group flex items-end gap-1.5 group" ${grpAttrs}><div class="shrink-0 mb-3 flex items-center">${buildCustomerAvatarHtml(custAvatarUrl, senderDisplay, 'w-6 h-6 text-[9.5px]', currentOmniThreadKey)}</div><div class="flex flex-col items-start max-w-[75%] min-w-0">${bubbleHtml}${footerHtml}</div></div>`;
                }
                return buildOmniMessageHtml(grp.items[0]);
            }).join('');
        }

        function buildOmniMessageHtml(m) {
            const formatted = (!m.time_full && (m.iso_at || m.created_at)) ? formatBkkMsgTime(m.iso_at || m.created_at) : { hm: m.time_hm || '', full: m.time_full || '' };
            const timeHm = formatted.hm || '';
            const timeFull = formatted.full || timeHm;
            const mType = m.message_type || 'text';
            const meta = (m.meta_payload && typeof m.meta_payload === 'object') ? m.meta_payload : {};
            const metaJsonStr = JSON.stringify(meta);
            const slipPreviewImg = meta.slip_image || m.image_url || '';
            const senderDisplay = m.sender_display || (m.sender === 'shop' ? (m.sender_name || currentOmniPageName || (currentOmniChannel === 'web' ? 'ร้านหม่าล่าสตรีท' : 'แอดมินร้าน')) : (m.customer_name || 'ลูกค้า'));
            const dataAttrs = `data-msg-id="${escHtml(m.id || '')}" data-msg-type="${escHtml(mType)}" data-msg-sender="${escHtml(m.sender || 'customer')}" data-msg-name="${escHtml(mType === 'system' ? 'แจ้งเตือนระบบ Meta' : senderDisplay)}" data-msg-text="${escHtml(m.message || '')}" data-msg-image="${escHtml(slipPreviewImg || m.image_url || '')}" data-msg-meta="${escHtml(metaJsonStr)}" data-msg-time-hm="${escHtml(timeHm)}" data-msg-time-full="${escHtml(timeFull)}"`;

            if (mType === 'system') {
                const subHtml = meta.sub_text ? `<div class="text-[8.5px] text-slate-400 mt-0.5">${escHtml(meta.sub_text)}</div>` : '';
                return `<div class="omni-msg-item flex flex-col items-center py-0.5 group" ${dataAttrs}>
                    <div onclick="handleMsgBubbleClick(this.closest('.omni-msg-item'), event)" ondblclick="openMessageActionModal(this.closest('.omni-msg-item'), event)" title="คลิก 1 ครั้งดูเวลา · คลิก 2 ครั้งตั้งค่าข้อความ"
                         class="omni-msg-bubble max-w-[85%] min-w-0 break-words [overflow-wrap:anywhere] rounded-xl px-2.5 py-1 text-center bg-slate-100/90 hover:bg-slate-200/80 border border-slate-200/80 text-[10px] text-slate-600 cursor-pointer transition select-text">
                        <div>${escHtml(m.message || '')}</div>${subHtml}
                    </div>
                    <span class="omni-msg-time hidden text-[8.5px] text-slate-500 font-semibold mt-0.5">${escHtml(timeFull)}</span>
                </div>`;
            }

            if (mType === 'slip_card') {
                const isShop = m.sender === 'shop';
                const details = (meta.slip_details && typeof meta.slip_details === 'object') ? meta.slip_details : {};
                const slipTitle = meta.title || 'ตรวจสอบยืนยันสลิปธนาคารแล้ว';
                const slipAmt = meta.amount || details.amount || '';
                const slipPayer = meta.payer || details.sender_name || senderDisplay || '';
                const slipBank = details.bank_name || meta.bank_name || '';
                const slipRef = details.ref_no || meta.ref_no || '';
                const slipProxyUrl = (m.id !== '' && m.id !== null && m.id !== undefined) ? `${OMNI_MEDIA_URL_TPL.replace('__MSG_ID__', encodeURIComponent(m.id))}?idx=0` : '';
                const previewHtml = slipPreviewImg ? `<img src="${escHtml(slipPreviewImg)}"${slipProxyUrl ? ` data-proxy-src="${escHtml(slipProxyUrl)}"` : ''} referrerpolicy="no-referrer" onerror="omniHandleImgFallback(this, false)" alt="สลิปโอนเงิน" class="w-full max-h-48 object-cover border-b border-slate-200/80 bg-white">` : '';
                const extraMetaHtml = (slipBank || slipRef)
                    ? `<div class="text-[9px] font-semibold text-slate-700 mt-0.5">${escHtml(slipBank || 'ธนาคาร')}${slipRef ? ' · Ref: ' + escHtml(slipRef) : ''}</div>`
                    : ((!slipPreviewImg && meta.note) ? `<div class="text-[9px] text-slate-500 mt-0.5 leading-snug">${escHtml(meta.note)}</div>` : '');
                const cardHtml = `<div onclick="handleMsgBubbleClick(this.closest('.omni-msg-item'), event)" ondblclick="openMessageActionModal(this.closest('.omni-msg-item'), event)" title="คลิก 1 ครั้งดูเวลา · คลิก 2 ครั้งตั้งค่าข้อความ"
                    class="omni-msg-bubble w-[244px] max-w-full bg-[#F0F2F5] hover:bg-slate-200/80 border border-slate-200/90 text-slate-900 rounded-xl overflow-hidden cursor-pointer transition select-text">
                    ${previewHtml}
                    <div class="p-2.5">
                        <div class="flex items-start gap-2">
                            <div class="w-7 h-7 rounded-full bg-[#10B981] text-white font-black text-xs flex items-center justify-center shrink-0">฿</div>
                            <div class="min-w-0">
                                <div class="text-[11px] font-bold text-slate-900 leading-snug">${escHtml(slipTitle)}</div>
                                <div class="text-[10px] text-slate-600 leading-snug mt-0.5">${slipPayer ? escHtml(slipPayer) + ' ' : ''}โอนเงินจำนวน ${slipAmt ? '฿' + escHtml(slipAmt) : ''} ให้แก่คุณ</div>
                                ${extraMetaHtml}
                            </div>
                        </div>
                        <button type="button" onclick="openSlipDetailModal(this.closest('.omni-msg-item'), event)"
                                class="w-full mt-2 py-1.5 rounded-lg bg-slate-200/85 hover:bg-slate-300/80 text-slate-900 text-[10px] font-bold text-center cursor-pointer transition">ดูรายละเอียด</button>
                    </div>
                </div>`;
                const footerHtml = `<div class="flex items-center gap-1 text-[9px] text-slate-400 mt-0.5 px-1">
                    <span>${escHtml(isShop ? 'ส่งโดย ' + senderDisplay : senderDisplay)}</span>
                    <span class="omni-msg-time hidden text-slate-600 font-semibold">· ${escHtml(timeFull)}</span>
                </div>`;
                if (isShop) {
                    return `<div class="omni-msg-item flex flex-col items-end group" ${dataAttrs}>${cardHtml}${footerHtml}</div>`;
                }
                const custAvatarUrl = m.customer_avatar || currentOmniCustomerAvatar || '';
                return `<div class="omni-msg-item flex items-end gap-1.5 group" ${dataAttrs}>
                    <div class="shrink-0 mb-3 flex items-center">${buildCustomerAvatarHtml(custAvatarUrl, senderDisplay, 'w-6 h-6 text-[9.5px]', currentOmniThreadKey)}</div>
                    <div class="flex flex-col items-start max-w-[82%]">${cardHtml}${footerHtml}</div>
                </div>`;
            }

            if (mType === 'transfer_card') {
                const isShop = m.sender === 'shop';
                const cardTitle = meta.title || 'ส่งคำขอให้โอนแล้ว';
                const cardMethod = meta.method || 'PromptPay';
                const acctHtml = meta.account_number ? `<div class="text-[10px] font-bold text-slate-900 mt-0.5">เลขบัญชี ${escHtml(meta.account_number)}</div>` : '';
                const amtHtml = meta.amount ? `<div class="text-[10px] font-bold text-slate-900 mt-0.5">ยอดโอน ฿${escHtml(meta.amount)}</div>` : '';
                const noteHtml = (!meta.account_number && meta.note) ? `<div class="mt-1.5 text-[9px] text-slate-500 leading-snug">${escHtml(meta.note)}</div>` : '';
                const cardHtml = `<div onclick="handleMsgBubbleClick(this.closest('.omni-msg-item'), event)" ondblclick="openMessageActionModal(this.closest('.omni-msg-item'), event)" title="คลิก 1 ครั้งดูเวลา · คลิก 2 ครั้งตั้งค่าข้อความ"
                    class="omni-msg-bubble w-[238px] max-w-full bg-[#F0F2F5] hover:bg-slate-200/80 border border-slate-200/90 text-slate-900 rounded-xl p-2.5 cursor-pointer transition select-text">
                    <div class="flex items-start gap-2">
                        <div class="w-7 h-7 rounded-full bg-white border border-slate-200 text-slate-900 font-black text-xs flex items-center justify-center shrink-0">฿</div>
                        <div class="min-w-0">
                            <div class="text-[11px] font-bold text-slate-900 leading-snug">${escHtml(cardTitle)}</div>
                            <div class="text-[10px] text-slate-600">${escHtml(cardMethod)}</div>
                            ${acctHtml}${amtHtml}
                        </div>
                    </div>
                    ${noteHtml}
                    <div class="mt-2 pt-1.5 border-t border-slate-200/90 flex items-center justify-between text-[9.5px] font-semibold text-slate-500">
                        <span>คำขอโอนเงิน Messenger</span>
                        <span class="text-slate-900 font-bold">${escHtml(cardMethod)}</span>
                    </div>
                </div>`;
                const footerHtml = `<div class="flex items-center gap-1 text-[9px] text-slate-400 mt-0.5 px-1">
                    <span>${escHtml(isShop ? 'ส่งโดย ' + senderDisplay : senderDisplay)}</span>
                    <span class="omni-msg-time hidden text-slate-600 font-semibold">· ${escHtml(timeFull)}</span>
                </div>`;
                if (isShop) {
                    return `<div class="omni-msg-item flex flex-col items-end group" ${dataAttrs}>${cardHtml}${footerHtml}</div>`;
                }
                const custAvatarUrl = m.customer_avatar || currentOmniCustomerAvatar || '';
                return `<div class="omni-msg-item flex items-end gap-1.5 group" ${dataAttrs}>
                    <div class="shrink-0 mb-3 flex items-center">${buildCustomerAvatarHtml(custAvatarUrl, senderDisplay, 'w-6 h-6 text-[9.5px]', currentOmniThreadKey)}</div>
                    <div class="flex flex-col items-start max-w-[75%]">${cardHtml}${footerHtml}</div>
                </div>`;
            }

            const isLightBubble = (m.sender !== 'shop') || (mType === 'attachment');
            const attData = buildMetaExtrasHtml(meta, mType, m.id || '', m.image_url || '', isLightBubble);
            const hasText = (m.message || '') !== '';
            const hasPhotos = attData.hasMultiImages || Boolean(attData.singleImgUrl);
            const isPurePhoto = !hasText && !attData.hasNonImage && hasPhotos;
            const isSplitPhoto = hasText && !attData.hasNonImage && hasPhotos;
            const imgBtnHtml = m.image_url ? (
                (meta.slip_details && (meta.slip_details.amount || meta.slip_details.ref_no))
                    ? `<button type="button" onclick="openSlipDetailModal(this.closest('.omni-msg-item'), event)" class="w-full ${(isPurePhoto || isSplitPhoto) ? '' : 'mt-1.5 '}py-1 px-2 rounded-lg bg-[#F0F2F5] hover:bg-slate-200/80 border border-slate-200/90 text-left flex items-center justify-between gap-1.5 text-[9.5px] font-bold text-slate-800 cursor-pointer transition"><span>฿ ${meta.slip_details.amount ? 'สลิป ฿' + escHtml(meta.slip_details.amount) : 'รายละเอียดสลิป'}</span><span class="text-[#0A66C2]">ดูรายละเอียด ↗</span></button>`
                    : `<button type="button" onclick="openSlipDetailModal(this.closest('.omni-msg-item'), event)" class="w-full ${(isPurePhoto || isSplitPhoto) ? '' : 'mt-1.5 '}py-1 px-2 rounded-lg bg-[#F0F2F5] hover:bg-slate-200/80 border border-slate-200/90 text-[9.5px] font-bold text-slate-700 text-center cursor-pointer transition">ดูรายละเอียด / ตรวจสลิป</button>`
            ) : '';
            const singleImgHtml = (!attData.hasMultiImages && attData.singleImgUrl)
                ? `<img src="${escHtml(attData.singleImgUrl)}" data-proxy-src="${escHtml(attData.singleImgStreamUrl || attData.singleImgUrl)}" referrerpolicy="no-referrer" onerror="omniHandleImgFallback(this, false)" alt="img" onclick="openMediaViewerModal(this.closest('.omni-msg-item'), ${attData.singleImgIdx}, event)" class="${(isPurePhoto || isSplitPhoto) ? 'rounded-xl shadow-2xs' : 'mt-1.5 rounded-lg'} max-h-48 max-w-full object-cover cursor-zoom-in hover:brightness-95 transition">${m.sender !== 'shop' ? imgBtnHtml : ''}`
                : '';

            if (m.sender === 'shop') {
                const pillCls = mType === 'attachment'
                    ? 'bg-[#F0F2F5] hover:bg-slate-200/80 border border-slate-200/90 text-slate-900'
                    : 'bg-[#0084FF] hover:brightness-95 text-white shadow-2xs';
                const bubbleCls = (isPurePhoto || isSplitPhoto)
                    ? 'bg-transparent p-0 flex flex-col items-end gap-1'
                    : `${pillCls} rounded-xl px-3 py-1.5`;
                const msgTextHtml = hasText
                    ? `<div class="${isSplitPhoto ? `${pillCls} rounded-xl px-3 py-1.5 max-w-full ` : ''}whitespace-pre-line break-words [overflow-wrap:anywhere]">${formatBubbleTextHtml(m.message || '', isLightBubble)}</div>`
                    : '';
                return `<div class="omni-msg-item flex flex-col items-end group" ${dataAttrs}>
                    <div onclick="handleMsgBubbleClick(this.closest('.omni-msg-item'), event)" ondblclick="openMessageActionModal(this.closest('.omni-msg-item'), event)" title="คลิก 1 ครั้งดูเวลา · คลิก 2 ครั้งตั้งค่าข้อความ"
                         class="omni-msg-bubble max-w-[75%] min-w-0 ${bubbleCls} text-[11px] leading-snug cursor-pointer transition select-text">
                        ${msgTextHtml}${attData.html}${singleImgHtml}
                    </div>
                    <div class="flex items-center gap-1 text-[9px] text-slate-400 mt-0.5 px-1">
                        <span>ส่งโดย ${escHtml(senderDisplay)}</span>
                        <span class="omni-msg-time hidden text-slate-600 font-semibold">· ${escHtml(timeFull)}</span>
                    </div>
                </div>`;
            }

            const custPillCls = 'bg-[#F0F2F5] hover:bg-slate-200/80 text-slate-900';
            const custBubbleCls = (isPurePhoto || isSplitPhoto)
                ? 'bg-transparent p-0 flex flex-col items-start gap-1'
                : `${custPillCls} rounded-xl px-3 py-1.5`;
            const custTextHtml = hasText
                ? `<div class="${isSplitPhoto ? `${custPillCls} rounded-xl px-3 py-1.5 max-w-full ` : ''}whitespace-pre-line break-words [overflow-wrap:anywhere]">${formatBubbleTextHtml(m.message || '', isLightBubble)}</div>`
                : '';
            const custAvatarUrl = m.customer_avatar || currentOmniCustomerAvatar || '';
            return `<div class="omni-msg-item flex items-end gap-1.5 group" ${dataAttrs}>
                <div class="shrink-0 mb-3 flex items-center">${buildCustomerAvatarHtml(custAvatarUrl, senderDisplay, 'w-6 h-6 text-[9.5px]', currentOmniThreadKey)}</div>
                <div class="flex flex-col items-start max-w-[75%] min-w-0">
                    <div onclick="handleMsgBubbleClick(this.closest('.omni-msg-item'), event)" ondblclick="openMessageActionModal(this.closest('.omni-msg-item'), event)" title="คลิก 1 ครั้งดูเวลา · คลิก 2 ครั้งตั้งค่าข้อความ"
                         class="omni-msg-bubble max-w-full min-w-0 ${custBubbleCls} text-[11px] leading-snug cursor-pointer transition select-text">
                        ${custTextHtml}${attData.html}${singleImgHtml}
                    </div>
                    <div class="flex items-center gap-1 text-[9px] text-slate-400 mt-0.5 px-1">
                        <span>${escHtml(senderDisplay)}</span>
                        <span class="omni-msg-time hidden text-slate-600 font-semibold">· ${escHtml(timeFull)}</span>
                    </div>
                </div>
            </div>`;
        }

        function handleMsgBubbleClick(itemEl, evt) {
            if (!itemEl) return;
            const now = Date.now();
            const msgId = itemEl.dataset.msgId || '';
            const timeEl = itemEl.querySelector('.omni-msg-time');

            // Detect double-click / fast double-tap reliably on both desktop and touchscreens
            if (lastMsgTapId === msgId && (now - lastMsgTapAt) < 330) {
                lastMsgTapAt = 0;
                lastMsgTapId = null;
                if (timeEl) timeEl.classList.remove('hidden');
                openMessageActionModal(itemEl, evt);
                return;
            }
            lastMsgTapAt = now;
            lastMsgTapId = msgId;

            if (timeEl) {
                timeEl.classList.toggle('hidden');
            }
        }

        let activeSlipItemEl = null;

        function parseItemMeta(itemEl) {
            try {
                const raw = itemEl?.dataset?.msgMeta || '{}';
                const parsed = JSON.parse(raw);
                return (parsed && typeof parsed === 'object') ? parsed : {};
            } catch (e) {
                return {};
            }
        }

        function openMessageActionModal(itemEl, evt) {
            if (evt) evt.stopPropagation();
            if (!itemEl) return;
            const timeEl = itemEl.querySelector('.omni-msg-time');
            if (timeEl) timeEl.classList.remove('hidden');

            const itemMeta = parseItemMeta(itemEl);
            activeModalMsg = {
                id: itemEl.dataset.msgId || '',
                type: itemEl.dataset.msgType || 'text',
                sender: itemEl.dataset.msgSender || 'customer',
                name: itemEl.dataset.msgName || 'ลูกค้า',
                text: itemEl.dataset.msgText || '',
                image: itemEl.dataset.msgImage || '',
                meta: itemMeta,
                timeFull: itemEl.dataset.msgTimeFull || itemEl.dataset.msgTimeHm || '-',
                el: itemEl,
            };

            const metaEl = document.getElementById('msg-act-meta');
            const prevEl = document.getElementById('msg-act-preview');
            const imgEl = document.getElementById('msg-act-img');
            const delBtn = document.getElementById('btn-msg-act-delete');
            const slipBtn = document.getElementById('btn-msg-act-slip');

            if (metaEl) metaEl.textContent = `${activeModalMsg.name} · ${activeModalMsg.timeFull}`;
            if (prevEl) prevEl.textContent = activeModalMsg.text || (activeModalMsg.image ? '[รูปภาพแนบ]' : '[ข้อความ]');
            if (imgEl) {
                if (activeModalMsg.image) {
                    imgEl.src = activeModalMsg.image;
                    imgEl.classList.remove('hidden');
                } else {
                    imgEl.classList.add('hidden');
                    imgEl.src = '';
                }
            }
            if (delBtn) delBtn.classList.toggle('hidden', !activeModalMsg.id);
            if (slipBtn) {
                const showSlipBtn = activeModalMsg.type === 'slip_card' || !!activeModalMsg.image;
                slipBtn.classList.toggle('hidden', !showSlipBtn);
            }

            const modal = document.getElementById('omni-msg-action-modal');
            if (modal) {
                modal.classList.remove('hidden');
                modal.classList.add('flex');
            }
        }

        function openSlipDetailFromActionModal() {
            const el = activeModalMsg?.el;
            closeMessageActionModal();
            if (el) openSlipDetailModal(el);
        }

        function populateSlipModalFields(meta, itemEl) {
            const details = (meta.slip_details && typeof meta.slip_details === 'object') ? meta.slip_details : {};
            const payer = meta.payer || details.sender_name || itemEl?.dataset?.msgName || 'ลูกค้า';
            const amt = meta.amount || details.amount || '';
            const bank = [details.bank_name || meta.bank_name, details.receiver_name ? `→ ${details.receiver_name}` : ''].filter(Boolean).join(' ');
            const ref = details.ref_no || meta.ref_no || '-';
            const timeText = details.paid_at || itemEl?.dataset?.msgTimeFull || itemEl?.dataset?.msgTimeHm || '-';
            const slipImg = meta.slip_image || itemEl?.dataset?.msgImage || '';

            document.getElementById('slip-det-title').textContent = meta.title || 'รายละเอียดสลิปโอนเงิน';
            document.getElementById('slip-det-subtitle').textContent = amt ? `${payer} · ฿${amt}` : payer;
            document.getElementById('slip-det-status').textContent = (itemEl?.dataset?.msgType === 'slip_card' || details.is_slip)
                ? 'ตรวจสอบยืนยันสลิปธนาคารแล้ว'
                : 'ภาพแนบสลิปจากแชท (พร้อมตรวจสอบ)';
            document.getElementById('slip-det-amount').textContent = amt ? `฿${amt}` : 'รออ่านจากภาพสลิป';
            document.getElementById('slip-det-payer').textContent = payer || '-';
            document.getElementById('slip-det-bank').textContent = bank || (meta.method || '-');
            document.getElementById('slip-det-ref').textContent = ref;
            document.getElementById('slip-det-time').textContent = timeText;

            const imgWrap = document.getElementById('slip-det-img-wrap');
            const imgEl = document.getElementById('slip-det-img');
            if (slipImg && imgEl && imgWrap) {
                imgEl.src = slipImg;
                imgWrap.classList.remove('hidden');
            } else if (imgWrap && imgEl) {
                imgEl.src = '';
                imgWrap.classList.add('hidden');
            }

            const noteEl = document.getElementById('slip-det-note');
            if (noteEl) {
                const noteTxt = details.summary || meta.note || '';
                noteEl.textContent = noteTxt;
                noteEl.classList.toggle('hidden', !noteTxt);
            }

            const aiBtn = document.getElementById('btn-slip-ai-inspect');
            if (aiBtn) {
                aiBtn.classList.toggle('hidden', !slipImg);
            }
        }

        function openSlipDetailModal(itemEl, evt) {
            if (evt) evt.stopPropagation();
            if (!itemEl) return;
            activeSlipItemEl = itemEl;
            const meta = parseItemMeta(itemEl);
            populateSlipModalFields(meta, itemEl);

            const modal = document.getElementById('omni-slip-detail-modal');
            if (modal) {
                modal.classList.remove('hidden');
                modal.classList.add('flex');
            }
        }

        function closeSlipDetailModal() {
            const modal = document.getElementById('omni-slip-detail-modal');
            if (modal) {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            }
        }

        async function inspectSlipWithAi() {
            if (!activeSlipItemEl) return;
            const msgId = activeSlipItemEl.dataset.msgId;
            if (!msgId) return;
            const btn = document.getElementById('btn-slip-ai-inspect');
            const span = btn?.querySelector('span');
            if (btn) btn.disabled = true;
            if (span) span.textContent = 'กำลังอ่านข้อมูลสลิปด้วย AI...';

            try {
                const meta = parseItemMeta(activeSlipItemEl);
                const url = "{{ route('pos.omnichannel.messages.inspect_slip', ['message' => '__MSG_ID__']) }}".replace('__MSG_ID__', encodeURIComponent(msgId));
                const res = await fetch(url, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': OMNI_CSRF, 'Accept': 'application/json' },
                    body: JSON.stringify({ slip_image: meta.slip_image || activeSlipItemEl.dataset.msgImage || '' }),
                });
                const data = await res.json();
                if (data.success) {
                    const updatedMeta = data.meta_payload || meta;
                    activeSlipItemEl.dataset.msgMeta = JSON.stringify(updatedMeta);
                    populateSlipModalFields(updatedMeta, activeSlipItemEl);
                    const noteEl = document.getElementById('slip-det-note');
                    if (noteEl && data.message) {
                        noteEl.textContent = data.message;
                        noteEl.classList.remove('hidden');
                    }
                    if (data.ai_scanned && currentOmniThreadKey) {
                        await loadOmniThread(currentOmniThreadKey);
                    }
                }
            } catch (e) {
                const noteEl = document.getElementById('slip-det-note');
                if (noteEl) {
                    noteEl.textContent = 'เกิดข้อผิดพลาดระหว่างอ่านรายละเอียดสลิป';
                    noteEl.classList.remove('hidden');
                }
            } finally {
                if (btn) btn.disabled = false;
                if (span) span.textContent = 'ให้ AI อ่านรายละเอียดจากภาพสลิป';
            }
        }

        function applySlipToOrderNote() {
            if (!activeSlipItemEl) return;
            const meta = parseItemMeta(activeSlipItemEl);
            const details = (meta.slip_details && typeof meta.slip_details === 'object') ? meta.slip_details : {};
            const amt = meta.amount || details.amount || '';
            const payer = meta.payer || details.sender_name || activeSlipItemEl.dataset.msgName || '';
            const ref = details.ref_no || meta.ref_no || '';
            const summary = ['โอนสลิปแล้ว', payer ? `โดย ${payer}` : '', amt ? `฿${amt}` : '', ref ? `Ref:${ref}` : ''].filter(Boolean).join(' · ');

            const addrEl = document.getElementById('ord-cust-address');
            if (addrEl) {
                const prev = addrEl.value.trim();
                addrEl.value = prev ? `${prev} · ${summary}` : summary;
            }
            switchRightPanelTab('order');
            closeSlipDetailModal();
            addrEl?.focus();
        }

        let activeMediaViewerCtx = null;
        let activeMediaGallery = [];
        let activeMediaGalleryIdx = 0;

        function resolveAttachmentForViewer(itemEl, idx) {
            const meta = parseItemMeta(itemEl);
            const atts = Array.isArray(meta.attachments) ? meta.attachments : [];
            const rawImg = itemEl?.dataset?.msgImage || '';
            if (atts[idx] && typeof atts[idx] === 'object') {
                return { meta, att: atts[idx], idx };
            }
            const fallbackUrl = String(meta.file_url || meta.video_url || meta.audio_url || rawImg || '').trim();
            if (!fallbackUrl) return null;
            const fName = String(meta.file_name || (rawImg ? 'รูปภาพจากแชท' : 'ไฟล์แนบ'));
            const ext = String(meta.ext || fallbackUrl.split('?')[0].split('.').pop() || (rawImg ? 'JPG' : 'FILE')).toUpperCase();
            const kind = meta.video_url ? 'video' : (meta.audio_url ? 'audio' : (rawImg && !meta.file_url ? 'image' : 'file'));
            return { meta, att: { kind, url: fallbackUrl, file_name: fName, ext, size_label: meta.size_label || '' }, idx: 0 };
        }

        function buildGalleryItemFromTile(tileEl, parentItemEl) {
            let meta = {};
            try {
                meta = JSON.parse(tileEl.dataset.meta || '{}') || parseItemMeta(parentItemEl);
            } catch (e) {
                meta = parseItemMeta(parentItemEl);
            }
            const url = String(tileEl.dataset.url || '').trim();
            return {
                itemEl: parentItemEl,
                tileEl,
                msgId: tileEl.dataset.msgId || parentItemEl?.dataset?.msgId || '',
                idx: Number(tileEl.dataset.attIdx || 0) || 0,
                timeFull: tileEl.dataset.timeFull || parentItemEl?.dataset?.msgTimeFull || '',
                meta,
                att: {
                    kind: 'image',
                    url,
                    file_name: tileEl.dataset.title || 'รูปภาพจากแชท',
                    ext: tileEl.dataset.ext || 'JPG',
                    size_label: tileEl.dataset.sizeLabel || '',
                    mime_type: tileEl.dataset.mime || 'image/jpeg',
                },
            };
        }

        function openTileMessageActionModal(tileEl, evt) {
            if (evt) evt.stopPropagation();
            if (!tileEl) return;
            const parentItem = tileEl.closest('.omni-msg-item');
            const virtualEl = document.createElement('div');
            virtualEl.dataset.msgId = tileEl.dataset.msgId || '';
            virtualEl.dataset.msgType = 'text';
            virtualEl.dataset.msgSender = parentItem?.dataset?.msgSender || 'customer';
            virtualEl.dataset.msgName = parentItem?.dataset?.msgName || 'ลูกค้า';
            virtualEl.dataset.msgText = '';
            virtualEl.dataset.msgImage = tileEl.dataset.url || '';
            virtualEl.dataset.msgMeta = tileEl.dataset.meta || '{}';
            virtualEl.dataset.msgTimeHm = '';
            virtualEl.dataset.msgTimeFull = tileEl.dataset.timeFull || '';
            openMessageActionModal(virtualEl, evt);
        }

        function renderMediaViewerAiBox(summaryObj) {
            const box = document.getElementById('media-viewer-ai-box');
            const warnEl = document.getElementById('media-viewer-ai-warning');
            const typeEl = document.getElementById('media-viewer-ai-type');
            const txtEl = document.getElementById('media-viewer-ai-summary');
            if (!box) return;
            if (!summaryObj || typeof summaryObj !== 'object' || (!summaryObj.summary && !summaryObj.warning)) {
                box.classList.add('hidden');
                return;
            }
            box.classList.remove('hidden');
            if (typeEl) typeEl.textContent = summaryObj.document_type || 'เอกสาร / ไฟล์แนบ';
            if (txtEl) txtEl.textContent = summaryObj.summary || '-';
            if (warnEl) {
                if (summaryObj.warning) {
                    warnEl.textContent = '⚠ คำเตือนความปลอดภัย: ' + summaryObj.warning;
                    warnEl.classList.remove('hidden');
                } else {
                    warnEl.classList.add('hidden');
                }
            }
        }

        function renderActiveGalleryItem() {
            const entry = activeMediaGallery[activeMediaGalleryIdx];
            if (!entry) return;

            const { itemEl, msgId, idx, meta, att, timeFull } = entry;
            const rawUrl = String(att.url || '').trim();
            const hasId = msgId !== '' && msgId !== null && msgId !== undefined;
            const proxyBase = hasId ? OMNI_MEDIA_URL_TPL.replace('__MSG_ID__', encodeURIComponent(msgId)) : '';
            const streamUrl = hasId ? `${proxyBase}?idx=${idx}` : rawUrl;
            const dlUrl = hasId ? `${proxyBase}?idx=${idx}&download=1` : rawUrl;
            const kind = String(att.kind || 'file').toLowerCase();
            const ext = String(att.ext || rawUrl.split('?')[0].split('.').pop() || 'FILE').toUpperCase();
            const isImage = kind === 'image' || ['JPG', 'JPEG', 'PNG', 'GIF', 'WEBP'].includes(ext);
            const title = String(att.file_name || 'ไฟล์แนบ');
            const countLabel = activeMediaGallery.length > 1 ? `รูปที่ ${activeMediaGalleryIdx + 1}/${activeMediaGallery.length}` : '';
            const sub = [countLabel, att.size_label || meta.size_label || '', ext, timeFull || itemEl?.dataset?.msgTimeFull || ''].filter(Boolean).join(' · ');

            activeMediaViewerCtx = { itemEl, tileEl: entry.tileEl || null, msgId, idx, att, rawUrl };

            const badge = document.getElementById('media-viewer-badge');
            const titleEl = document.getElementById('media-viewer-title');
            const subEl = document.getElementById('media-viewer-subtitle');
            const dlEl = document.getElementById('media-viewer-download');
            const rawEl = document.getElementById('media-viewer-open-raw');
            const stage = document.getElementById('media-viewer-stage');
            const noteEl = document.getElementById('media-viewer-note');
            const aiBtn = document.getElementById('btn-media-ai-inspect');
            const prevBtn = document.getElementById('btn-media-prev');
            const nextBtn = document.getElementById('btn-media-next');

            if (badge) badge.textContent = ext.slice(0, 4);
            if (titleEl) titleEl.textContent = title;
            if (subEl) subEl.textContent = sub || '-';
            if (dlEl) dlEl.href = dlUrl || rawUrl;
            if (rawEl) rawEl.href = isImage ? (rawUrl || streamUrl) : (streamUrl || rawUrl);
            if (noteEl) {
                noteEl.textContent = '';
                noteEl.classList.add('hidden');
            }

            const hasGalleryNav = activeMediaGallery.length > 1;
            [prevBtn, nextBtn].forEach((b) => {
                if (!b) return;
                b.classList.toggle('hidden', !hasGalleryNav);
                b.classList.toggle('flex', hasGalleryNav);
            });

            if (stage) {
                stage.innerHTML = '';
                if (isImage) {
                    const img = document.createElement('img');
                    img.alt = title;
                    img.referrerPolicy = 'no-referrer';
                    img.className = 'block opacity-100 w-auto max-w-full max-h-[68vh] object-contain mx-auto rounded-lg select-none';
                    let triedProxy = false;
                    img.onerror = () => {
                        if (!triedProxy && hasId && streamUrl !== rawUrl && img.src !== streamUrl) {
                            triedProxy = true;
                            img.src = streamUrl;
                            return;
                        }
                        stage.innerHTML = `<div class="p-5 text-center space-y-1.5">
                            <div class="text-xs font-bold text-slate-800">ไม่สามารถแสดงรูปภาพนี้ได้</div>
                            <div class="text-[10px] text-slate-500">ลิงก์ CDN จาก Meta อาจหมดอายุ กดปุ่ม "ซิงค์แชทล่าสุด" ด้านบน หรือกด "เปิดเต็มหน้าจอ ↗"</div>
                        </div>`;
                    };
                    img.src = rawUrl || streamUrl;
                    stage.appendChild(img);
                } else if (kind === 'video' || ['MP4', 'MOV', 'WEBM', 'M4V'].includes(ext)) {
                    stage.innerHTML = `<video controls playsinline autoplay src="${escHtml(streamUrl)}" class="w-full max-h-[68vh] bg-black"></video>`;
                } else if (kind === 'audio' || ['MP3', 'M4A', 'OGG', 'WAV', 'AAC'].includes(ext)) {
                    stage.innerHTML = `<div class="p-4 w-full"><audio controls src="${escHtml(streamUrl)}" class="w-full"></audio></div>`;
                } else if (ext === 'PDF' || ext === 'TXT' || ext === 'CSV' || String(att.mime_type || '').includes('pdf') || String(att.mime_type || '').startsWith('text/')) {
                    stage.innerHTML = `<iframe src="${escHtml(streamUrl)}" title="${escHtml(title)}" class="w-full h-[60vh] bg-white border-0"></iframe>`;
                } else {
                    stage.innerHTML = `<div class="p-5 text-center space-y-1.5">
                        <div class="w-9 h-9 rounded-xl bg-white border border-slate-200 mx-auto flex items-center justify-center font-black text-[10px] text-slate-800">${escHtml(ext.slice(0, 4))}</div>
                        <div class="text-xs font-bold text-slate-900">${escHtml(title)}</div>
                        <div class="text-[10px] text-slate-500">เบราว์เซอร์ไม่รองรับพรีวิวไฟล์ ${escHtml(ext)} โดยตรง กด "ดาวน์โหลด" เพื่อเปิดด้วยแอปในเครื่องได้เลย</div>
                    </div>`;
                }
            }

            const existingSummary = (meta.file_summary && (!meta.file_summary.url || meta.file_summary.url === rawUrl))
                ? meta.file_summary
                : null;
            renderMediaViewerAiBox(existingSummary);

            if (aiBtn) {
                const canAiRead = ['PDF', 'JPG', 'JPEG', 'PNG', 'GIF', 'WEBP', 'TXT', 'CSV'].includes(ext)
                    || isImage
                    || String(att.mime_type || '').includes('pdf')
                    || String(att.mime_type || '').startsWith('text/');
                aiBtn.classList.toggle('hidden', !hasId || !canAiRead);
            }
        }

        function openAlbumTileViewer(tileEl, evt = null) {
            if (evt) evt.stopPropagation();
            if (!tileEl) return;
            const parentItem = tileEl.closest('.omni-msg-item');
            const tiles = parentItem ? Array.from(parentItem.querySelectorAll('.omni-album-tile')) : [tileEl];
            activeMediaGallery = tiles.map((t) => buildGalleryItemFromTile(t, parentItem));
            activeMediaGalleryIdx = Math.max(0, tiles.indexOf(tileEl));
            renderActiveGalleryItem();

            const modal = document.getElementById('omni-media-viewer-modal');
            if (modal) {
                modal.classList.remove('hidden');
                modal.classList.add('flex');
            }
        }

        function openMediaViewerModal(itemEl, idx = 0, evt = null) {
            if (evt) evt.stopPropagation();
            if (!itemEl) return;
            const tiles = Array.from(itemEl.querySelectorAll('.omni-album-tile'));
            if (tiles.length > 0) {
                const match = tiles.find((t) => Number(t.dataset.attIdx || 0) === Number(idx)) || tiles[0];
                openAlbumTileViewer(match, evt);
                return;
            }
            const resolved = resolveAttachmentForViewer(itemEl, Number(idx) || 0);
            if (!resolved) return;

            activeMediaGallery = [{
                itemEl,
                msgId: itemEl.dataset.msgId || '',
                idx: resolved.idx,
                timeFull: itemEl.dataset.msgTimeFull || '',
                meta: resolved.meta,
                att: resolved.att,
            }];
            activeMediaGalleryIdx = 0;
            renderActiveGalleryItem();

            const modal = document.getElementById('omni-media-viewer-modal');
            if (modal) {
                modal.classList.remove('hidden');
                modal.classList.add('flex');
            }
        }

        function navigateMediaViewer(delta, evt = null) {
            if (evt) evt.stopPropagation();
            if (activeMediaGallery.length <= 1) return;
            const total = activeMediaGallery.length;
            activeMediaGalleryIdx = (activeMediaGalleryIdx + delta + total) % total;
            renderActiveGalleryItem();
        }

        function closeMediaViewerModal() {
            const modal = document.getElementById('omni-media-viewer-modal');
            const stage = document.getElementById('media-viewer-stage');
            if (stage) stage.innerHTML = '';
            activeMediaGallery = [];
            if (modal) {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            }
        }

        document.addEventListener('keydown', (e) => {
            const modal = document.getElementById('omni-media-viewer-modal');
            if (!modal || modal.classList.contains('hidden')) return;
            if (e.key === 'Escape') closeMediaViewerModal();
            else if (e.key === 'ArrowLeft') navigateMediaViewer(-1);
            else if (e.key === 'ArrowRight') navigateMediaViewer(1);
        });

        async function inspectFileWithAi() {
            if (!activeMediaViewerCtx || !activeMediaViewerCtx.msgId) return;
            const btn = document.getElementById('btn-media-ai-inspect');
            const span = btn?.querySelector('span');
            const noteEl = document.getElementById('media-viewer-note');
            if (btn) btn.disabled = true;
            if (span) span.textContent = 'กำลังให้ AI อ่านและสรุปไฟล์...';

            try {
                const url = OMNI_INSPECT_FILE_URL_TPL.replace('__MSG_ID__', encodeURIComponent(activeMediaViewerCtx.msgId));
                const res = await fetch(url, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': OMNI_CSRF, 'Accept': 'application/json' },
                    body: JSON.stringify({ attachment_index: activeMediaViewerCtx.idx || 0 }),
                });
                const data = await res.json();
                if (data.success) {
                    const updatedMeta = data.meta_payload || {};
                    if (activeMediaGallery[activeMediaGalleryIdx]) {
                        activeMediaGallery[activeMediaGalleryIdx].meta = updatedMeta;
                    }
                    if (activeMediaViewerCtx.tileEl) {
                        activeMediaViewerCtx.tileEl.dataset.meta = JSON.stringify(updatedMeta);
                    }
                    if (activeMediaViewerCtx.itemEl && activeMediaViewerCtx.itemEl.dataset.msgType !== 'album') {
                        activeMediaViewerCtx.itemEl.dataset.msgMeta = JSON.stringify(updatedMeta);
                    }
                    if (data.file_summary) {
                        renderMediaViewerAiBox(data.file_summary);
                    }
                    if (noteEl && data.message) {
                        noteEl.textContent = data.message;
                        noteEl.classList.remove('hidden');
                    }
                    if (data.ai_scanned && currentOmniThreadKey) {
                        await loadOmniThread(currentOmniThreadKey);
                    }
                }
            } catch (e) {
                if (noteEl) {
                    noteEl.textContent = 'เกิดข้อผิดพลาดระหว่างอ่านไฟล์ด้วย AI กรุณากดเปิดหรือดาวน์โหลดไฟล์โดยตรง';
                    noteEl.classList.remove('hidden');
                }
            } finally {
                if (btn) btn.disabled = false;
                if (span) span.textContent = 'ให้ AI อ่าน / สรุปเนื้อหาไฟล์';
            }
        }

        function closeMessageActionModal() {
            const modal = document.getElementById('omni-msg-action-modal');
            if (modal) {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            }
        }

        function actionReplyToSelectedMsg() {
            if (!activeModalMsg) return;
            activeReplyQuote = {
                name: activeModalMsg.name,
                text: activeModalMsg.text || '[รูปภาพ]',
            };
            const bar = document.getElementById('omni-reply-quote-bar');
            const whoEl = document.getElementById('omni-reply-quote-who');
            const txtEl = document.getElementById('omni-reply-quote-text');
            if (whoEl) whoEl.textContent = `ตอบกลับ ${activeReplyQuote.name}`;
            if (txtEl) txtEl.textContent = activeReplyQuote.text;
            if (bar) {
                bar.classList.remove('hidden');
                bar.classList.add('flex');
            }
            closeMessageActionModal();
            document.getElementById('omni-reply-input')?.focus();
        }

        function clearReplyQuote() {
            activeReplyQuote = null;
            const bar = document.getElementById('omni-reply-quote-bar');
            if (bar) {
                bar.classList.add('hidden');
                bar.classList.remove('flex');
            }
        }

        async function actionCopySelectedMsg() {
            if (!activeModalMsg) return;
            const txt = activeModalMsg.text || activeModalMsg.image || '';
            try {
                await navigator.clipboard.writeText(txt);
            } catch (e) {
                const ta = document.createElement('textarea');
                ta.value = txt;
                document.body.appendChild(ta);
                ta.select();
                document.execCommand('copy');
                document.body.removeChild(ta);
            }
            const stEl = document.getElementById('omni-dispatch-status');
            if (stEl) stEl.textContent = 'คัดลอกข้อความแล้ว';
            closeMessageActionModal();
        }

        function actionUseMsgAsOrderNote() {
            if (!activeModalMsg) return;
            const addrEl = document.getElementById('ord-cust-address');
            if (addrEl) {
                const prev = addrEl.value.trim();
                addrEl.value = prev ? `${prev} · ${activeModalMsg.text}` : activeModalMsg.text;
            }
            switchRightPanelTab('order');
            closeMessageActionModal();
            addrEl?.focus();
        }

        async function actionAiSuggestFromMsg() {
            if (!activeModalMsg) return;
            const focusMsg = activeModalMsg.text || '';
            closeMessageActionModal();
            await suggestAiDraftForActive(focusMsg);
        }

        function loadCustomQuickReplies() {
            const bar = document.getElementById('omni-quick-replies-bar');
            if (!bar) return;
            try {
                const saved = JSON.parse(localStorage.getItem('omni_custom_quick_replies') || '[]');
                if (!Array.isArray(saved)) return;
                bar.querySelectorAll('.omni-custom-qreply').forEach((el) => el.remove());
                saved.forEach((txt) => {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'omni-custom-qreply shrink-0 px-2 py-0.5 rounded-md bg-slate-900/5 border border-slate-200 hover:bg-slate-200 text-slate-800 text-[10px] font-medium cursor-pointer transition-colors';
                    btn.textContent = txt.length > 28 ? txt.slice(0, 28) + '...' : txt;
                    btn.onclick = () => fillReplyPreset(txt);
                    bar.appendChild(btn);
                });
            } catch (e) {}
        }

        function actionSaveMsgAsQuickReply() {
            if (!activeModalMsg || !activeModalMsg.text) return;
            try {
                const saved = JSON.parse(localStorage.getItem('omni_custom_quick_replies') || '[]');
                const arr = Array.isArray(saved) ? saved : [];
                if (!arr.includes(activeModalMsg.text)) {
                    arr.unshift(activeModalMsg.text);
                    localStorage.setItem('omni_custom_quick_replies', JSON.stringify(arr.slice(0, 10)));
                }
                loadCustomQuickReplies();
                const stEl = document.getElementById('omni-dispatch-status');
                if (stEl) stEl.textContent = 'บันทึกเป็นข้อความตอบด่วนแล้ว';
            } catch (e) {}
            closeMessageActionModal();
        }

        async function actionDeleteSelectedMsg() {
            if (!activeModalMsg || !activeModalMsg.id) return;
            if (!confirm('ยืนยันลบข้อความนี้ออกจากประวัติห้องแชทในระบบใช่ไหม?')) return;
            const targetId = activeModalMsg.id;
            const delBtn = document.getElementById('btn-msg-act-delete');
            if (delBtn) delBtn.style.opacity = '0.5';

            try {
                const res = await fetch(`{{ url('/pos/omnichannel-chat/messages') }}/${encodeURIComponent(targetId)}`, {
                    method: 'DELETE',
                    headers: { 'X-CSRF-TOKEN': OMNI_CSRF, 'Accept': 'application/json' },
                });
                const data = await res.json();
                if (res.ok && data.success) {
                    activeModalMsg.el?.remove();
                    const stEl = document.getElementById('omni-dispatch-status');
                    if (stEl) stEl.textContent = 'ลบข้อความเรียบร้อยแล้ว';
                    closeMessageActionModal();
                    await loadOmniThread(currentOmniThreadKey);
                } else {
                    alert(data.message || 'ลบข้อความไม่สำเร็จ');
                }
            } catch (e) {
                alert('เกิดข้อผิดพลาดระหว่างลบข้อความ');
            } finally {
                if (delBtn) delBtn.style.opacity = '1';
            }
        }

        document.addEventListener('DOMContentLoaded', () => {
            syncOmniRightPanelUi();
            loadCustomQuickReplies();
            autoResizeReplyInput();
            const omniTabsBar = document.getElementById('omni-platform-tabs');
            if (omniTabsBar) {
                omniTabsBar.addEventListener('wheel', (e) => {
                    if (Math.abs(e.deltaY) > Math.abs(e.deltaX)) {
                        omniTabsBar.scrollLeft += e.deltaY;
                        e.preventDefault();
                    }
                }, { passive: false });
                const initOmniBtn = OMNI_ALL_CYCLE_MODES.includes(currentOmniTabFilter)
                    ? document.getElementById('omni-all-cycle-btn')
                    : document.querySelector(`#omni-platform-tabs .omni-plat-tab[data-plat="${CSS.escape(currentOmniTabFilter)}"]`);
                scrollOmniTabToCenter(omniTabsBar, initOmniBtn, true);
            }
            setTimeout(() => runSilentMetaBackgroundSync(), 1800);
            setInterval(() => {
                if (!document.hidden) refreshOmnichannelLive(false);
            }, 5000);
            setInterval(() => {
                if (!document.hidden) runSilentMetaBackgroundSync();
            }, 15000);
            document.addEventListener('visibilitychange', () => {
                if (!document.hidden) {
                    refreshOmnichannelLive(false);
                    runSilentMetaBackgroundSync();
                }
            });
        });

        function autoResizeReplyInput() {
            const inp = document.getElementById('omni-reply-input');
            if (!inp) return;
            const cs = window.getComputedStyle(inp);
            const lineH = parseFloat(cs.lineHeight) || 20;
            const padY = (parseFloat(cs.paddingTop) || 0) + (parseFloat(cs.paddingBottom) || 0);
            const maxH = Math.round((lineH * 7) + padY);
            inp.style.height = 'auto';
            const nextH = Math.min(inp.scrollHeight, maxH);
            inp.style.height = `${nextH}px`;
            inp.style.overflowY = inp.scrollHeight > maxH ? 'auto' : 'hidden';
        }

        function handleReplyInputKeydown(e) {
            if (e.key === 'Enter' && !e.shiftKey && !e.isComposing) {
                e.preventDefault();
                const form = document.getElementById('omni-reply-form');
                if (form && typeof form.requestSubmit === 'function') {
                    form.requestSubmit();
                } else {
                    submitOmniReply(e);
                }
            }
        }

        function fillReplyPreset(text) {
            const inp = document.getElementById('omni-reply-input');
            if (inp) {
                inp.value = text;
                autoResizeReplyInput();
                inp.focus();
            }
        }

        async function suggestAiDraftForActive(focusMessage = '') {
            const btn = document.getElementById('btn-omni-ai-draft');
            if (btn) { btn.disabled = true; btn.querySelector('span')?.textContent && (btn.querySelector('span').textContent = 'กำลังคิดคำตอบ...'); }
            try {
                const payload = { thread_key: currentOmniThreadKey, order_no: currentOmniOrderNo };
                if (focusMessage) payload.focus_message = focusMessage;
                const res = await fetch("{{ route('pos.omnichannel.ai_suggest') }}", {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': OMNI_CSRF, 'Accept': 'application/json' },
                    body: JSON.stringify(payload),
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
            const rawText = (inp?.value || '').trim();
            if (!rawText || !currentOmniThreadKey) return;
            const text = activeReplyQuote
                ? `↩ "${activeReplyQuote.text.slice(0, 80)}"\n${rawText}`
                : rawText;
            inp.value = '';
            autoResizeReplyInput();
            clearReplyQuote();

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
                await refreshOmnichannelLive(true);
            }
        }

        function syncOmniRightPanelUi() {
            const panel = document.getElementById('omni-right-panel');
            if (!panel) return;
            const isCollapsed = panel.getAttribute('data-collapsed') === 'true';
            panel.setAttribute('aria-hidden', isCollapsed ? 'true' : 'false');

            const reopenTab = document.getElementById('omni-right-reopen-tab');
            if (reopenTab) {
                reopenTab.classList.toggle('hidden', !isCollapsed);
                reopenTab.classList.toggle('flex', isCollapsed);
            }

            const btn = document.getElementById('btn-toggle-omni-right-panel');
            const lbl = document.getElementById('btn-toggle-omni-right-label');
            if (btn) {
                btn.className = isCollapsed
                    ? 'h-7 px-2 rounded-md bg-white hover:bg-slate-100 border border-slate-200 text-slate-700 inline-flex items-center gap-1 text-[9.5px] font-bold cursor-pointer transition-colors'
                    : 'h-7 px-2 rounded-md bg-slate-100 hover:bg-slate-200/80 text-slate-800 inline-flex items-center gap-1 text-[9.5px] font-bold cursor-pointer transition-colors';
            }
            if (lbl) {
                lbl.textContent = isCollapsed ? 'เปิดแถบขวา' : 'พับแถบขวา';
            }
        }

        function setOmniRightPanelOpen(open, persist = true) {
            const panel = document.getElementById('omni-right-panel');
            if (!panel) return;
            panel.setAttribute('data-collapsed', open ? 'false' : 'true');
            syncOmniRightPanelUi();
            if (persist) {
                try {
                    localStorage.setItem('omni_right_panel_open', open ? '1' : '0');
                } catch (e) {}
            }
        }

        function toggleOmniRightPanel(forceOpen = null) {
            const panel = document.getElementById('omni-right-panel');
            if (!panel) return;
            const isCollapsed = panel.getAttribute('data-collapsed') === 'true';
            const nextOpen = forceOpen === null ? isCollapsed : Boolean(forceOpen);
            setOmniRightPanelOpen(nextOpen, true);
        }

        function switchRightPanelTab(tab) {
            setOmniRightPanelOpen(true, false);
            const isOrder = tab === 'order';
            document.getElementById('omni-rpnl-info')?.classList.toggle('hidden', isOrder);
            document.getElementById('omni-rpnl-info')?.classList.toggle('flex', !isOrder);
            document.getElementById('omni-rpnl-order')?.classList.toggle('hidden', !isOrder);
            document.getElementById('omni-rpnl-order')?.classList.toggle('flex', isOrder);

            const tInfo = document.getElementById('omni-rtab-info');
            const tOrder = document.getElementById('omni-rtab-order');
            if (tInfo) {
                tInfo.className = !isOrder
                    ? 'py-1.5 text-[10.5px] font-bold text-[#0A66C2] border-b-2 border-[#0A66C2] transition cursor-pointer'
                    : 'py-1.5 text-[10.5px] font-bold text-slate-500 hover:text-slate-800 border-b-2 border-transparent transition cursor-pointer';
            }
            if (tOrder) {
                tOrder.className = isOrder
                    ? 'py-1.5 text-[10.5px] font-bold text-[#0A66C2] border-b-2 border-[#0A66C2] transition cursor-pointer'
                    : 'py-1.5 text-[10.5px] font-bold text-slate-500 hover:text-slate-800 border-b-2 border-transparent transition cursor-pointer';
            }
        }

        function setOrderPickerCols(cols) {
            const c = cols === 3 ? 3 : 2;
            const picker = document.getElementById('ord-prod-picker');
            if (picker) {
                picker.className = c === 3
                    ? 'grid grid-cols-3 gap-1 max-h-36 overflow-y-auto pt-0.5 pr-0.5'
                    : 'grid grid-cols-2 gap-1 max-h-36 overflow-y-auto pt-0.5 pr-0.5';
            }
            const b2 = document.getElementById('btn-ord-cols-2');
            const b3 = document.getElementById('btn-ord-cols-3');
            const actCls = 'px-1.5 py-0.5 rounded-full text-[9px] font-extrabold flex items-center gap-0.5 transition-all bg-[#E50914] text-white shadow-2xs cursor-pointer';
            const inactCls = 'px-1.5 py-0.5 rounded-full text-[9px] font-extrabold flex items-center gap-0.5 transition-all text-slate-500 hover:text-slate-800 cursor-pointer';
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
                wrap.innerHTML = '<div class="p-2 text-center text-[9.5px] text-slate-400">ยังไม่มีสินค้า — ค้นหาหรือเลือกเมนูด้านล่าง</div>';
            } else {
                wrap.innerHTML = chatOrderCart.map((it, idx) => {
                    const lineTotal = (Number(it.quantity_sticks || 1) * Number(it.unit_price || 0)).toLocaleString('en-US', { minimumFractionDigits: 0, maximumFractionDigits: 2 });
                    return `<div class="grid grid-cols-12 items-center gap-1 px-2 py-1.5 text-[10px]">
                        <div class="col-span-5 min-w-0 flex items-center gap-1">
                            <button type="button" onclick="chatOrderCart.splice(${idx}, 1); renderChatOrderCart();" class="text-slate-400 hover:text-rose-600 font-bold cursor-pointer shrink-0">✕</button>
                            <span class="truncate font-semibold text-slate-800">${escHtml(it.product_name)}</span>
                        </div>
                        <div class="col-span-2 flex justify-center">
                            <input type="number" min="1" value="${it.quantity_sticks}" onchange="updateCartItemQty(${idx}, this.value)"
                                class="w-9 px-1 py-0.5 rounded bg-[#F0F2F5] text-center font-bold text-slate-900 focus:outline-none">
                        </div>
                        <div class="col-span-2 flex justify-end">
                            <input type="number" min="0" value="${it.unit_price}" onchange="updateCartItemPrice(${idx}, this.value)"
                                class="w-10 px-1 py-0.5 rounded bg-[#F0F2F5] text-right font-semibold text-slate-900 focus:outline-none">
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
                        ? 'px-2.5 py-1 rounded-md text-[10px] font-bold border shadow-2xs inline-flex items-center gap-1 cursor-pointer transition-colors whitespace-nowrap bg-[#EBF5FF] text-[#0A66C2] border-[#BDDDFC]'
                        : 'px-2.5 py-1 rounded-md text-[10px] font-bold border shadow-2xs inline-flex items-center gap-1 cursor-pointer transition-colors whitespace-nowrap bg-white text-slate-600 border-slate-200';
                }
            }
        }

        async function syncRealMetaConversations(btn) {
            const targetBtn = btn || document.getElementById('btn-sync-meta-chats');
            const origHtml = targetBtn ? targetBtn.innerHTML : '';
            if (targetBtn) {
                targetBtn.disabled = true;
                targetBtn.innerHTML = '<span>⏳ กำลังดึงแชทจริง...</span>';
            }
            try {
                const res = await fetch("{{ route('pos.omnichannel.oauth.meta.sync') }}", {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': OMNI_CSRF, 'Accept': 'application/json' },
                    body: JSON.stringify({ light: false }),
                });
                const data = await res.json();
                const syncErrs = Array.isArray(data.sync?.errors) ? data.sync.errors : [];
                if (res.ok && data.success) {
                    const hm = new Intl.DateTimeFormat('en-GB', { timeZone: 'Asia/Bangkok', hour: '2-digit', minute: '2-digit', hour12: false }).format(new Date());
                    if (syncErrs.length > 0) {
                        setOmniSyncPillUi('warn', `ซิงค์บางเพจพลาด ${hm} น.`);
                        updateMetaAvatarDiagUi(`ซิงค์ไม่ครบ: ${syncErrs[0]}`);
                    } else {
                        setOmniSyncPillUi('ok', `ซิงค์ล่าสุด ${hm} น.`);
                        if (typeof data.avatar_diag === 'string') {
                            updateMetaAvatarDiagUi(data.avatar_diag);
                        } else if (data.sync?.avatar_error) {
                            updateMetaAvatarDiagUi(data.sync.avatar_error);
                        } else {
                            updateMetaAvatarDiagUi('');
                        }
                    }
                    const stEl = document.getElementById('omni-dispatch-status');
                    if (stEl) stEl.textContent = data.message || 'ซิงค์เรียบร้อย';
                    await refreshOmnichannelLive(true);
                } else {
                    setOmniSyncPillUi('warn', 'ซิงค์ Meta ไม่สำเร็จ');
                    updateMetaAvatarDiagUi(syncErrs[0] || data.message || '');
                    alert(data.message || 'ซิงค์แชทไม่สำเร็จ');
                }
            } catch (e) {
                setOmniSyncPillUi('warn', 'ซิงค์หมดเวลา/เชื่อมต่อไม่ได้');
                alert('เกิดข้อผิดพลาดระหว่างเชื่อมต่อ Facebook Graph API');
            } finally {
                if (targetBtn && origHtml) {
                    targetBtn.disabled = false;
                    targetBtn.innerHTML = origHtml;
                }
            }
        }

        function escHtml(s) {
            return String(s || '').replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[m]));
        }
    </script>
</body>
</html>
