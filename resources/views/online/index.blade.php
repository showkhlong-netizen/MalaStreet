@php
    $ctx = $storeCtx ?? \App\Support\StorefrontHelper::resolveContext();
    $loy = $loyaltyConfig ?? \App\Support\StorefrontHelper::getLoyaltyConfig();
    $storeParams = \App\Support\StorefrontHelper::storeQueryParams($ctx);
    $themePrimary = $ctx['theme']['primary'];
    $themePrimaryHover = $ctx['theme']['primary_hover'];
    $isClonedStore = !empty($ctx['is_cloned']);
    $btnBrandGrad = $isClonedStore
        ? 'bg-gradient-to-r from-[#0F172A] to-[#1E293B] hover:from-[#020617] hover:to-[#0F172A]'
        : 'bg-gradient-to-r from-[#D90012] to-[#B8000F] hover:from-[#B8000F] hover:to-[#99000C]';
    $btnBrandSolid = $isClonedStore
        ? 'bg-[#0F172A] hover:bg-black'
        : 'bg-[#D90012] hover:bg-[#B8000F]';
    $accentPriceCls = $isClonedStore ? 'text-[#0F172A]' : 'text-[#D90012]';
    $softBoxCls = $isClonedStore ? 'bg-[#FFFBEB] border-[#FDE68A]' : 'bg-[#FFF0F1] border-[#FAD4D8]';
    $pointValueBaht = (float) ($loy['point_value_baht'] ?? 5);
@endphp
<!DOCTYPE html>
<html lang="th" class="h-full bg-[#111317]">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $ctx['name'] }} - สั่งอาหารและเครื่องดื่มออนไลน์ Takeaway & Delivery</title>

    <!-- Google Fonts: Prompt -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('fonts/mala-street-font.css') }}">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        body {
            font-family: 'Prompt', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            -webkit-tap-highlight-color: transparent;
        }
        /* ซ่อนแถบเลื่อนขึ้นลงข้างๆ ออกทั้งหมด แต่ยังเลื่อนได้ปกติ (Hide scrollbars while preserving scroll) */
        html, body {
            -ms-overflow-style: none !important;
            scrollbar-width: none !important;
        }
        html::-webkit-scrollbar,
        body::-webkit-scrollbar,
        *::-webkit-scrollbar {
            display: none !important;
            width: 0 !important;
            height: 0 !important;
            background: transparent !important;
        }
        .scrollbar-none::-webkit-scrollbar {
            display: none;
        }
        .scrollbar-none {
            -ms-overflow-style: none;
            scrollbar-width: none;
        }
        @keyframes soft-dim-glow {
            0%, 100% {
                box-shadow: 0 0 8px rgba(251, 191, 36, 0.16), 0 2px 6px rgba(0, 0, 0, 0.03);
            }
            50% {
                box-shadow: 0 0 16px rgba(251, 191, 36, 0.28), 0 0 8px rgba(255, 255, 255, 0.6), 0 2px 8px rgba(0, 0, 0, 0.05);
            }
        }
        .animate-soft-dim-glow {
            animation: soft-dim-glow 3s ease-in-out infinite;
        }
        /* Custom Chat Button Styles: ปกติสีดำ, วางเมาส์หรือกดเป็นสีเขียวอ่อนสดใส */
        .btn-chat-custom {
            background-color: #101114 !important;
            color: #ffffff !important;
            border: 1px solid #2d3748 !important;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.2) !important;
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1) !important;
            cursor: pointer !important;
        }
        .btn-chat-custom svg {
            color: #ffffff !important;
            stroke: #ffffff !important;
            transition: transform 0.2s ease, stroke 0.2s ease !important;
        }
        .btn-chat-custom .chat-dot {
            background-color: #34d399 !important;
            transition: background-color 0.2s ease !important;
        }
        /* Hover (วางเมาส์/ลากเมาส์ไปชี้) เป็นสีเขียวอ่อนสดใส */
        .btn-chat-custom:hover {
            background-color: #10B981 !important; /* เขียวสดใส */
            border-color: #059669 !important;
            color: #ffffff !important;
            box-shadow: 0 4px 14px rgba(16, 185, 129, 0.45) !important;
            transform: translateY(-1px) scale(1.02);
        }
        .btn-chat-custom:hover svg {
            transform: scale(1.1);
        }
        .btn-chat-custom:hover .chat-dot {
            background-color: #ffffff !important;
        }
        /* Active / Click (เมื่อทำการกด) เป็นสีเขียวอ่อนสดใส */
        .btn-chat-custom:active,
        .btn-chat-custom:focus {
            background-color: #34D399 !important; /* เขียวอ่อนสดใส */
            border-color: #10B981 !important;
            color: #022c22 !important;
            transform: scale(0.95) !important;
        }
        .btn-chat-custom:active svg,
        .btn-chat-custom:focus svg {
            stroke: #022c22 !important;
        }
        .btn-chat-custom:active .chat-dot,
        .btn-chat-custom:focus .chat-dot {
            background-color: #065f46 !important;
        }

        /* Loyalty Gift Box Icon Wiggle Animation */
        @keyframes gift-wiggle {
            0%, 100% {
                transform: rotate(0deg) scale(1);
            }
            15% {
                transform: rotate(-14deg) scale(1.12);
            }
            30% {
                transform: rotate(12deg) scale(1.12);
            }
            45% {
                transform: rotate(-8deg) scale(1.08);
            }
            60% {
                transform: rotate(6deg) scale(1.05);
            }
            75% {
                transform: rotate(0deg) scale(1);
            }
        }
        .animate-gift-wiggle {
            animation: gift-wiggle 1.8s ease-in-out infinite;
            transform-origin: center bottom;
            display: inline-block;
        }
        .group:hover .animate-gift-wiggle {
            animation-duration: 1.0s;
        }

        /* Soft Ambient Glow for Loyalty Banner */
        @keyframes banner-glow {
            0%, 100% {
                box-shadow: 0 0 10px rgba(251, 191, 36, 0.2), 0 2px 6px rgba(0, 0, 0, 0.04);
            }
            50% {
                box-shadow: 0 0 22px rgba(251, 191, 36, 0.38), 0 0 10px rgba(255, 255, 255, 0.7), 0 2px 8px rgba(0, 0, 0, 0.06);
            }
        }
        .animate-soft-glow {
            animation: banner-glow 2.8s ease-in-out infinite;
        }

        /* Smooth Transition between Pastel Green and Light Gray for Chat Status Dot */
        @keyframes live-status-pulse {
            0%, 100% {
                background-color: #4ade80;
                box-shadow: 0 0 6px rgba(74, 222, 128, 0.65);
            }
            50% {
                background-color: #cbd5e1;
                box-shadow: 0 0 3px rgba(203, 213, 225, 0.45);
            }
        }
        .animate-status-switch {
            animation: live-status-pulse 2.8s ease-in-out infinite;
        }
    </style>
</head>
<body class="min-h-screen {{ request()->has('hub') ? 'bg-[#F6F7F9]' : 'bg-[#111317]' }} flex justify-center items-start selection:bg-[#E60018] selection:text-white font-prompt text-[#101114] antialiased">

@php
    $categoryImageMap = [
        'beef' => 'assets/categories/beef.png',
        'pork-chicken' => 'assets/categories/pork-chicken.png',
        'meatball-sausage' => 'assets/categories/meatballs.png',
        'vegetables' => 'assets/categories/vegetables.png',
        'tofu-noodles' => 'assets/categories/tofu.png',
        'snacks' => 'assets/categories/snacks.png',
        'beverages' => 'assets/categories/drinks.png',
    ];

    $CategoryShortNames = [
        'beef' => 'เนื้อโคขุน',
        'pork-chicken' => 'หมู & ไก่',
        'meatball-sausage' => 'ลูกชิ้น',
        'vegetables' => 'ผัก',
        'tofu-noodles' => 'เต้าหู้ & เส้น',
        'snacks' => 'ของทานเล่น',
        'beverages' => 'เครื่องดื่ม',
    ];

    $allProducts = $categories->flatMap(fn($c) => $c->products)->sortBy('sort_order')->values();
    $totalCount = $allProducts->count();
    $recommendedList = $recommendedProducts ?? collect();
@endphp

    <!-- ========================================================================= -->
    <!-- STANDALONE MOBILE STOREFRONT CONTAINER                                    -->
    <!-- ========================================================================= -->
    <div class="w-full {{ request()->has('hub') ? 'max-w-none shadow-none' : 'max-w-[430px] shadow-[0_0_60px_rgba(0,0,0,0.6)]' }} min-h-screen bg-[#F6F7F9] relative pb-28 overflow-x-hidden select-none">

        <!-- ===================================================================== -->
        <!-- 1. HERO RESTAURANT BANNER & FLOATING ACTION BUTTONS                   -->
        <!-- ===================================================================== -->
        <section class="relative z-0 w-full overflow-hidden {{ $isClonedStore ? 'bg-[#0F172A]' : 'bg-[#400306]' }} {{ !empty($hasCustomStoreCover) ? 'aspect-[5/2]' : 'aspect-[592/195]' }}" style="aspect-ratio: {{ !empty($hasCustomStoreCover) ? '5/2' : '592/195' }};">
            <!-- Hero Image Wrapper (Clips the banner image cleanly) -->
            <div class="absolute inset-0 overflow-hidden">
                <img id="online-hero-banner-img"
                     src="{{ $heroBannerImage ?? asset('assets/online/hero-banner-ref.png') }}"
                     alt="{{ $ctx['name'] }} • {{ $ctx['tagline'] }}"
                     class="w-full h-full block object-cover select-none pointer-events-none transition-all duration-150"
                     style="object-position: {{ $heroBannerPosition['x'] ?? 50 }}% {{ $heroBannerPosition['y'] ?? 50 }}%; transform: scale({{ $heroBannerPosition['scale'] ?? 1 }});">
            </div>

            <!-- Stable Floating Action Buttons Over Banner (Overflows freely over the cards below!) -->
            <div class="absolute top-3.5 inset-x-3.5 flex items-center justify-between z-20 pointer-events-auto">
                <!-- Top-Left: Back Button -->
                <button type="button"
                        onclick="window.history.length > 1 ? window.history.back() : window.location.href='{{ route('pos.index') }}'"
                        class="w-9 h-9 rounded-full bg-white/90 hover:bg-white active:scale-95 text-slate-800 shadow-md backdrop-blur-xs flex items-center justify-center transition-all cursor-pointer border border-white/60"
                        title="ย้อนกลับ"
                        aria-label="ย้อนกลับ">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                    </svg>
                </button>

                <!-- Top-Right Group: Search, Favorite, Share, Master Settings (Admin) -->
                <div class="flex items-center gap-2">
                    <!-- Search Button -->
                    <button type="button"
                            onclick="toggleSearchBar()"
                            class="w-9 h-9 rounded-full bg-white/90 hover:bg-white active:scale-95 text-slate-800 shadow-md backdrop-blur-xs flex items-center justify-center transition-all cursor-pointer border border-white/60"
                            title="ค้นหาเมนูอาหาร"
                            aria-label="ค้นหาเมนูอาหาร">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <circle cx="11" cy="11" r="7"></circle>
                            <path stroke-linecap="round" d="m21 21-4.35-4.35"></path>
                        </svg>
                    </button>

                    <!-- Heart / Favorite Button -->
                    <button type="button"
                            onclick="toggleOnlineFavorite()"
                            class="w-9 h-9 rounded-full bg-white/90 hover:bg-white active:scale-95 text-[#E60018] shadow-md backdrop-blur-xs flex items-center justify-center transition-all cursor-pointer border border-white/60"
                            title="บันทึกร้านโปรด"
                            aria-label="บันทึกร้านโปรด">
                        <svg id="card-fav-heart" class="w-4 h-4 fill-none stroke-current" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" />
                        </svg>
                    </button>

                    <!-- Share Button -->
                    <button type="button"
                            onclick="shareOnlineStore()"
                            class="w-9 h-9 rounded-full bg-white/90 hover:bg-white active:scale-95 text-slate-800 shadow-md backdrop-blur-xs flex items-center justify-center transition-all cursor-pointer border border-white/60"
                            title="แชร์ร้านค้า"
                            aria-label="แชร์ร้านค้า">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8.684 13.342C8.886 12.938 9 12.482 9 12c0-.482-.114-.938-.316-1.342m0 2.684a3 3 0 110-2.684m0 2.684l6.632 3.316m-6.632-6l6.632-3.316m0 0a3 3 0 105.367-2.684 3 3 0 00-5.367 2.684zm0 9.316a3 3 0 105.368 2.684 3 3 0 00-5.368-2.684z" />
                        </svg>
                    </button>

                    <!-- Settings Button: 3 Vertical Dots (ขวาสุดถัดจากปุ่มแชร์ - แอดมินเท่านั้น) -->
                    @if(auth()->check() || request()->has('admin'))
                    <div class="relative shrink-0">
                        <button type="button"
                                id="btn-master-settings"
                                onclick="toggleMasterSettingsMenu(event)"
                                class="w-9 h-9 rounded-full bg-white/90 hover:bg-white active:scale-95 text-slate-800 shadow-md backdrop-blur-xs flex items-center justify-center transition-all cursor-pointer border border-white/60 shrink-0"
                                title="ตั้งค่าระบบหน้าร้าน (แอดมิน)"
                                aria-label="ตั้งค่าระบบหน้าร้าน">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor">
                                <circle cx="12" cy="5" r="1.8" />
                                <circle cx="12" cy="12" r="1.8" />
                                <circle cx="12" cy="19" r="1.8" />
                            </svg>
                        </button>

                        <!-- Master Settings Dropdown Menu (แผงเลือกตั้งค่าหน้าร้าน: ปก, โปรไฟล์, แถบโปรโมชั่น) -->
                        <div id="master-settings-menu"
                             class="hidden fixed w-72 bg-white/95 backdrop-blur-md rounded-2xl shadow-2xl border border-slate-200/90 p-2 z-[9999] text-slate-800 select-none">
                            <div class="px-3 py-2 border-b border-slate-100 flex items-center justify-between">
                                <span class="text-xs font-bold text-slate-900 flex items-center gap-1.5">
                                    <span class="w-2 h-2 rounded-full bg-[#E50914] animate-pulse"></span>
                                    <span>ตั้งค่าหน้าร้าน (แอดมิน)</span>
                                </span>
                                <span class="text-[10px] text-slate-400 font-mono">ADMIN</span>
                            </div>

                            <div class="py-1 space-y-1">
                                <!-- Option 1: แก้ไขภาพปกหน้าร้าน (Single-color Red SVG Icon) -->
                                <button type="button"
                                        onclick="closeMasterSettingsMenu(); openHeroBannerModal();"
                                        class="w-full px-3 py-2.5 rounded-xl hover:bg-rose-50/80 active:bg-rose-100/80 flex items-center gap-3 text-left transition cursor-pointer group">
                                    <div class="w-8 h-8 rounded-xl bg-rose-50 border border-rose-200/80 text-[#D90012] flex items-center justify-center shrink-0 group-hover:scale-105 transition-transform">
                                        <svg class="w-4 h-4 text-[#D90012]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                            <rect x="3" y="3" width="18" height="18" rx="3" />
                                            <circle cx="8.5" cy="8.5" r="1.8" fill="currentColor" stroke="none" />
                                            <path d="M21 15l-5-5L5 21" />
                                        </svg>
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <div class="text-xs font-bold text-slate-800 group-hover:text-[#E50914]">แก้ไขภาพปกหน้าร้าน</div>
                                        <div class="text-[10.5px] text-slate-500 truncate">ปรับตำแหน่ง ซูม และจัดการภาพปก</div>
                                    </div>
                                    <span class="text-slate-400 text-xs">›</span>
                                </button>

                                <!-- Option 2: แก้ไขรูปโปรไฟล์ / โลโก้ร้าน (Single-color Red SVG Icon) -->
                                <button type="button"
                                        onclick="closeMasterSettingsMenu(); openProfileLogoModal();"
                                        class="w-full px-3 py-2.5 rounded-xl hover:bg-rose-50/80 active:bg-rose-100/80 flex items-center gap-3 text-left transition cursor-pointer group">
                                    <div class="w-8 h-8 rounded-xl bg-rose-50 border border-rose-200/80 text-[#D90012] flex items-center justify-center shrink-0 group-hover:scale-105 transition-transform">
                                        <svg class="w-4 h-4 text-[#D90012]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" />
                                            <circle cx="12" cy="7" r="4" />
                                        </svg>
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <div class="text-xs font-bold text-slate-800 group-hover:text-[#E50914]">แก้ไขรูปโปรไฟล์ / โลโก้ร้าน</div>
                                        <div class="text-[10.5px] text-slate-500 truncate">เปลี่ยนโลโก้ร้าน จัดตำแหน่ง และประวัติภาพ</div>
                                    </div>
                                    <span class="text-slate-400 text-xs">›</span>
                                </button>

                                <!-- Option 2.5: ตั้งค่าร้าน พิกัด และค่าส่งตามระยะทาง (Single-color monochrome SVG Icon) -->
                                <button type="button"
                                        onclick="closeMasterSettingsMenu(); openStoreSettingsModal();"
                                        class="w-full px-3 py-2.5 rounded-xl hover:bg-slate-100 active:bg-slate-200/70 flex items-center gap-3 text-left transition cursor-pointer group">
                                    <div class="w-8 h-8 rounded-xl bg-slate-100 border border-slate-200 text-slate-900 flex items-center justify-center shrink-0 group-hover:scale-105 transition-transform">
                                        <svg class="w-4 h-4 text-slate-900" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M3 9l1.5-5h15L21 9" />
                                            <path d="M4 9v10a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9" />
                                            <path d="M9 21v-6a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v6" />
                                        </svg>
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <div class="text-xs font-bold text-slate-900">ตั้งค่าร้าน &amp; ค่าส่งระยะทาง</div>
                                        <div class="text-[10.5px] text-slate-500 truncate">ข้อมูลร้าน สาขา พิกัดแผนที่ และเรทค่าส่ง</div>
                                    </div>
                                    <span class="text-slate-400 text-xs">›</span>
                                </button>

                                <!-- Option 2.6: สร้างโปรโมชั่น (Monochrome Circle-Plus SVG Icon) -->
                                <button type="button"
                                        id="btn-menu-create-promo"
                                        onclick="closeMasterSettingsMenu(); openPromoManagerModal();"
                                        class="w-full px-3 py-2.5 rounded-xl hover:bg-slate-100 active:bg-slate-200/70 flex items-center gap-3 text-left transition cursor-pointer group">
                                    <div class="w-8 h-8 rounded-xl bg-slate-100 border border-slate-200 text-slate-900 flex items-center justify-center shrink-0 group-hover:scale-105 transition-transform">
                                        <svg class="w-4 h-4 text-slate-900" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <circle cx="12" cy="12" r="9" />
                                            <path d="M12 8v8M8 12h8" />
                                        </svg>
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <div class="text-xs font-bold text-slate-900">สร้างโปรโมชั่น</div>
                                        <div class="text-[10.5px] text-slate-500 truncate">ส่วนลด ฿/% เมนูที่ลด โปสเตอร์ และป๊อปอัป</div>
                                    </div>
                                    <span class="text-slate-400 text-xs">›</span>
                                </button>

                                @if(!empty($ctx['is_trust']))
                                <!-- Option 2.7: จัดการภาพไอคอนนิก / อวาตาร์ (TRUST. only) -->
                                <button type="button"
                                        id="btn-menu-avatar-library"
                                        onclick="closeMasterSettingsMenu(); window.AvatarSystem?.openAdminModal();"
                                        class="w-full px-3 py-2.5 rounded-xl hover:bg-slate-100 active:bg-slate-200/70 flex items-center gap-3 text-left transition cursor-pointer group">
                                    <div class="w-8 h-8 rounded-xl bg-slate-100 border border-slate-200 text-slate-900 flex items-center justify-center shrink-0 group-hover:scale-105 transition-transform">
                                        <svg class="w-4 h-4 text-slate-900" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <circle cx="12" cy="8" r="4" />
                                            <path d="M5 20a7 7 0 0 1 14 0" />
                                        </svg>
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <div class="text-xs font-bold text-slate-900">จัดการภาพไอคอนนิก / อวาตาร์</div>
                                        <div class="text-[10.5px] text-slate-500 truncate">อัปโหลดไม่จำกัด ≤ 300 KB • ระดับสมาชิก • สุ่ม 2 ครั้ง</div>
                                    </div>
                                    <span class="text-slate-400 text-xs">›</span>
                                </button>
                                @endif

                                <!-- Option 3: แถบโปรโมชั่น (Single-color Red SVG Icon) -->
                                <div class="px-3 py-2 rounded-xl bg-slate-50/90 border border-slate-200/60 flex items-center justify-between gap-2">
                                    <div class="flex items-center gap-2.5 min-w-0">
                                        <div class="w-8 h-8 rounded-xl bg-rose-50 border border-rose-200/80 text-[#D90012] flex items-center justify-center shrink-0">
                                            <svg class="w-4 h-2.5 text-[#D90012]" viewBox="0 0 100 60" fill="currentColor" fill-rule="evenodd">
                                                <path d="M 8 0 H 59 A 6 6 0 0 0 71 0 H 92 A 8 8 0 0 1 100 8 V 16 A 14 14 0 0 0 100 44 V 52 A 8 8 0 0 1 92 60 H 71 A 6 6 0 0 0 59 60 H 8 A 8 8 0 0 1 0 52 V 44 A 14 14 0 0 0 0 16 V 8 A 8 8 0 0 1 8 0 Z M 62 17 A 3 3 0 0 1 68 17 V 26 A 3 3 0 0 1 62 26 Z M 62 34 A 3 3 0 0 1 68 34 V 43 A 3 3 0 0 1 62 43 Z" />
                                            </svg>
                                        </div>
                                        <div class="min-w-0">
                                            <div class="text-xs font-bold text-slate-800">แสดงแถบโปรโมชั่น</div>
                                            <div class="text-[10px] text-slate-500" id="promo-switch-status-text">{{ ($showPromoBanner ?? true) ? 'กำลังแสดงแถบคูปอง' : 'ซ่อนแถบคูปองอยู่' }}</div>
                                        </div>
                                    </div>

                                    <!-- Switch Toggle -->
                                    <label class="relative inline-flex items-center cursor-pointer shrink-0">
                                        <input type="checkbox"
                                               id="promo-banner-switch"
                                               class="sr-only peer"
                                               {{ ($showPromoBanner ?? true) ? 'checked' : '' }}
                                               onchange="togglePromoBannerVisibility(this.checked)">
                                        <div class="w-11 h-6 bg-slate-300 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-emerald-500"></div>
                                    </label>
                                </div>

                                <!-- Toggle Loyalty Banner Switch -->
                                <div class="px-3 py-2 rounded-xl bg-slate-50/90 border border-slate-200/60 flex items-center justify-between gap-2">
                                    <div class="flex items-center gap-2.5 min-w-0">
                                        <div class="w-8 h-8 rounded-xl bg-amber-50 border border-amber-200/80 text-[#D90012] flex items-center justify-center shrink-0">
                                            <svg class="w-4 h-4 text-[#D90012]" viewBox="0 0 24 24" fill="currentColor">
                                                <path d="M20 7h-2.087A3.989 3.989 0 0 0 18 6a4 4 0 0 0-7.071-2.543A3.99 3.99 0 0 0 4.087 7H2a1 1 0 0 0-1 1v3a1 1 0 0 0 1 1h1v8a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-8h1a1 1 0 0 0 1-1V8a1 1 0 0 0-1-1zm-6-3a2 2 0 1 1 2 2h-2zm-6 2a2 2 0 1 1 2-2v2zm-5 4h8v2H3zm10 0h8v2h-8zm-8 4h6v7H5zm8 7v-7h6v7z"/>
                                            </svg>
                                        </div>
                                        <div class="min-w-0">
                                            <div class="text-xs font-bold text-slate-800">แสดงแถบสะสมแต้ม</div>
                                            <div class="text-[10px] text-slate-500" id="loyalty-switch-status-text">{{ ($showLoyaltyBanner ?? true) ? 'กำลังแสดงแถบสะสมแต้ม' : 'ซ่อนแถบสะสมแต้มอยู่' }}</div>
                                        </div>
                                    </div>

                                    <!-- Switch Toggle -->
                                    <label class="relative inline-flex items-center cursor-pointer shrink-0">
                                        <input type="checkbox"
                                               id="loyalty-banner-switch"
                                               class="sr-only peer"
                                               {{ ($showLoyaltyBanner ?? true) ? 'checked' : '' }}
                                               onchange="toggleLoyaltyBannerVisibility(this.checked)">
                                        <div class="w-11 h-6 bg-slate-300 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-emerald-500"></div>
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                    @endif
                </div>
            </div>
        </section>

        <!-- ===================================================================== -->
        <!-- 2. RESTAURANT INFORMATION CARD (Overlaps Banner by -24px)             -->
        <!-- ===================================================================== -->
        <section class="relative z-10 -mt-6 bg-white rounded-t-[28px] px-3.5 pt-3 pb-2.5 shadow-sm">
            @if(!empty($watermarkLogoImage))
                <div class="absolute inset-0 rounded-t-[28px] overflow-hidden pointer-events-none z-0">
                    <img src="{{ $watermarkLogoImage }}" alt="" aria-hidden="true"
                         class="select-none absolute -right-4 -bottom-4 w-32 h-32 object-contain opacity-[0.06]">
                </div>
            @endif
            <div class="flex items-start gap-3 relative z-10">
                <!-- Left: Rounded Logo Card with White Border -->
                <div class="relative z-20 w-[78px] h-[78px] rounded-[20px] border-[3px] border-white shadow-md overflow-hidden shrink-0 -mt-5 {{ $isClonedStore ? 'bg-black' : 'bg-[#900000]' }}">
                    <img id="online-profile-logo-img"
                         src="{{ $profileLogoImage ?? asset('assets/brand/logo-card.png') }}"
                         alt="โลโก้ {{ $ctx['name'] }}"
                         class="w-full h-full {{ $isClonedStore ? 'object-contain p-1' : 'object-cover' }} transition-all duration-150"
                         style="object-position: {{ $profileLogoPosition['x'] ?? 50 }}% {{ $profileLogoPosition['y'] ?? 50 }}%; transform: scale({{ $profileLogoPosition['scale'] ?? 1 }});">
                </div>

                <!-- Right: Status, Chat Button, Store Name & Tagline -->
                <div class="min-w-0 flex-1 pt-0.5">
                    <div class="flex items-center justify-between gap-2">
                        <!-- สถานะร้าน -->
                        <span class="inline-flex items-center gap-1.5 text-[10.5px] font-bold text-[#101114] whitespace-nowrap">
                            <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse shrink-0"></span>
                            <span>เปิดรับออร์เดอร์</span>
                        </span>

                        <!-- Chat Button -->
                        <a href="{{ route('online.chat', $storeParams) }}"
                           id="btn-chat-with-shop"
                           class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-gradient-to-r from-slate-100 via-[#FFFBEB] to-[#FFEDD5] border-2 border-white shadow-xs animate-soft-glow transition-all duration-200 cursor-pointer select-none group text-[#101114] hover:brightness-105 active:scale-95 shrink-0"
                           title="แชทสอบถามร้านค้า">
                            <svg class="w-3.5 h-3.5 text-[#101114] shrink-0 transition-transform group-hover:scale-110" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
                            </svg>
                            <span class="text-[11px] font-extrabold text-[#101114] tracking-tight whitespace-nowrap">แชทกับร้าน</span>
                            <span class="chat-dot w-2 h-2 rounded-full animate-status-switch shrink-0"></span>
                        </a>
                    </div>

                    <h1 class="text-[17px] font-extrabold text-[#101114] leading-snug tracking-tight mt-0.5 truncate">
                        {{ $ctx['name'] }}
                    </h1>
                    <p class="text-[11px] font-normal text-[#596272] leading-snug mt-0.5 truncate">
                        {{ $ctx['tagline'] }}
                    </p>
                </div>
            </div>

            <!-- Store Metrics Row (Centered Across Full Window Width) -->
            <div id="online-store-metrics-row"
                 class="relative z-10 w-full flex items-center justify-center flex-wrap gap-x-2 sm:gap-x-3 gap-y-1 text-[11px] text-[#374151] mt-2.5 pt-2 border-t border-slate-100 whitespace-nowrap">
                <button type="button" onclick="openReviewsModal()" class="inline-flex items-center gap-1 hover:{{ $accentPriceCls }} cursor-pointer whitespace-nowrap" title="รีวิวลูกค้า">
                    <svg class="w-3.5 h-3.5 text-[#F59E0B] fill-current shrink-0" viewBox="0 0 20 20">
                        <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.286 3.957a1 1 0 00.95.69h4.162c.969 0 1.371 1.24.588 1.81l-3.37 2.448a1 1 0 00-.364 1.118l1.287 3.957c.3.921-.755 1.688-1.54 1.118l-3.37-2.448a1 1 0 00-1.175 0l-3.37 2.448c-.784.57-1.838-.197-1.539-1.118l1.287-3.957a1 1 0 00-.364-1.118L2.063 9.384c-.783-.57-.38-1.81.588-1.81h4.162a1 1 0 00.95-.69l1.286-3.957z"/>
                    </svg>
                    <span class="font-extrabold {{ $isClonedStore ? 'text-amber-700' : 'text-[#D90012]' }}">4.9</span>
                    <span class="text-[#6B7280]">(รีวิวร้าน)</span>
                </button>
                <span class="text-slate-300">|</span>
                <span class="inline-flex items-center gap-1 text-[#101114] font-medium whitespace-nowrap">
                    <svg class="w-4 h-3.5 {{ $accentPriceCls }} shrink-0" viewBox="0 0 100 85" fill="currentColor">
                        <rect x="18" y="29" width="27" height="9" rx="4.5" />
                        <path d="M22 38 C14 39 6 46 6 57 C6 64 12 65 19 65 C20 62 21 59 23 57 C27 52 35 52 39 57 C41 59 42 62 43 65 L48 65 C55 65 60 55 60 52 L50 52 C45 52 43 45 44 41 C44 38 30 38 22 38 Z" />
                        <path d="M36 53 C37.5 56 37.5 58 36.5 61" stroke="white" stroke-width="2" stroke-linecap="round" fill="none" />
                        <path d="M51 16 H68 C71 16 73 18 73 21 C73 24 70 26 66 26 L63 26 L67 52 L61 54 L57 26 C54 26 51 23 51 19 Z" />
                        <path d="M64 45 C73 42 86 46 90 53 C85 58 74 61 64 56 Z" />
                        <circle cx="24" cy="63" r="11" />
                        <circle cx="24" cy="63" r="5" fill="white" />
                        <circle cx="78" cy="63" r="11" />
                        <circle cx="78" cy="63" r="5" fill="white" />
                    </svg>
                    <span>ส่งเร็ว ~15–20 นาที</span>
                </span>
                <span class="text-slate-300">|</span>
                <button type="button" onclick="openStoreInfoModal()" class="inline-flex items-center gap-1 text-[#101114] hover:{{ $accentPriceCls }} cursor-pointer whitespace-nowrap" title="ข้อมูลร้านและที่อยู่">
                    <svg class="w-3.5 h-3.5 {{ $accentPriceCls }} shrink-0" viewBox="0 0 24 28" fill="currentColor">
                        <path d="M12 1.5 C6.75 1.5 2.5 5.75 2.5 11 C2.5 17.2 11.1 25.8 11.5 26.2 C11.8 26.5 12.2 26.5 12.5 26.2 C12.9 25.8 21.5 17.2 21.5 11 C21.5 5.75 17.25 1.5 12 1.5 Z M12 15 C9.8 15 8 13.2 8 11 C8 8.8 9.8 7 12 7 C14.2 7 16 8.8 16 11 C16 13.2 14.2 15 12 15 Z" />
                    </svg>
                    <span>ข้อมูลร้าน</span>
                </button>
            </div>

            @if(!empty($qrTableContext['table_no']))
                @if(!empty($qrTableContext['valid']))
                    <div id="online-qr-table-banner" class="mt-2.5 px-3 py-2 rounded-2xl bg-emerald-50 border border-emerald-200 flex items-center justify-between gap-2 text-emerald-900">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="px-2 py-0.5 rounded-full bg-emerald-600 text-white text-[10.5px] font-extrabold shrink-0">โต๊ะ {{ $qrTableContext['table_no'] }}</span>
                            <span class="text-[11.5px] font-bold truncate">กำลังสั่งอาหารสำหรับโต๊ะ {{ $qrTableContext['table_no'] }}</span>
                        </div>
                        <span class="text-[10px] font-semibold text-emerald-700 shrink-0">QR ประจำโต๊ะ</span>
                    </div>
                @elseif(!empty($qrTableContext['expired']))
                    <div id="online-qr-table-expired-banner" class="mt-2.5 px-3 py-2 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-[11px] font-bold text-center">
                        QR Code สำหรับโต๊ะ {{ $qrTableContext['table_no'] }} ถูกรีเซ็ตแล้ว กรุณาสแกน QR ใหม่ที่โต๊ะหรือแจ้งพนักงาน
                    </div>
                @endif
            @endif

            <!-- ================================================================= -->
            <!-- 3. VOUCHER & DISCOUNT BOX (Clean 2 Columns with Fixed Layout)     -->
            <!-- ================================================================= -->
            <div id="online-promo-banner" class="mt-2.5 {{ $softBoxCls }} border rounded-[14px] p-2 flex items-center justify-between gap-2 {{ ($showPromoBanner ?? true) ? '' : 'hidden' }}">
                @php
                    $bannerPromos = array_slice(($promoConfig['active_promotions'] ?? []), 0, 2);
                @endphp
                @if(count($bannerPromos) > 0)
                    @foreach($bannerPromos as $bIdx => $bp)
                        @php
                            $bpVal = (float) ($bp['discount_value'] ?? 0);
                            $bpBadge = ($bp['discount_type'] ?? 'baht') === 'percent'
                                ? ('ลด ' . rtrim(rtrim(number_format($bpVal, 2, '.', ''), '0'), '.') . '%')
                                : ('ลด ฿' . number_format($bpVal, 0));
                            $bpMin = (float) ($bp['min_order_amount'] ?? 0);
                            $bpSub = $bpMin > 0 ? ('ขั้นต่ำ ฿' . number_format($bpMin, 0)) : (($bp['apply_scope'] ?? 'all') === 'selected' ? ('เฉพาะ ' . count($bp['product_ids'] ?? []) . ' เมนู') : 'ทุกเมนูในร้าน');
                            $bpCode = strtoupper((string) ($bp['code'] ?? ''));
                            $isRight = $bIdx === 1 || count($bannerPromos) === 1;
                        @endphp
                        <div class="flex-1 flex items-center justify-between gap-1.5 {{ $bIdx === 0 && count($bannerPromos) > 1 ? ('pr-2 border-r ' . ($isClonedStore ? 'border-amber-200' : 'border-[#F5C2C7]')) : 'pl-1' }} min-w-0">
                            <div class="flex items-center gap-1.5 min-w-0">
                                <div class="w-6 h-5 rounded-[5px] {{ $btnBrandSolid }} text-white flex items-center justify-center shrink-0 shadow-2xs">
                                    <svg class="w-4 h-2.5 shrink-0" viewBox="0 0 100 60" fill="white" fill-rule="evenodd">
                                        <path d="M 8 0 H 59 A 6 6 0 0 0 71 0 H 92 A 8 8 0 0 1 100 8 V 16 A 14 14 0 0 0 100 44 V 52 A 8 8 0 0 1 92 60 H 71 A 6 6 0 0 0 59 60 H 8 A 8 8 0 0 1 0 52 V 44 A 14 14 0 0 0 0 16 V 8 A 8 8 0 0 1 8 0 Z M 62 17 A 3 3 0 0 1 68 17 V 26 A 3 3 0 0 1 62 26 Z M 62 34 A 3 3 0 0 1 68 34 V 43 A 3 3 0 0 1 62 43 Z" />
                                    </svg>
                                </div>
                                <div class="min-w-0 leading-tight">
                                    <div class="text-[11.5px] font-extrabold text-[#101114] truncate">{{ $bpBadge }}</div>
                                    <div class="text-[9px] text-[#596272] truncate">{{ $bpSub }}</div>
                                </div>
                            </div>
                            <div class="flex items-center gap-1 shrink-0">
                                <button type="button"
                                        id="coupon-btn-{{ $bpCode }}"
                                        onclick="claimAndApplyCoupon('{{ $bpCode }}')"
                                        class="{{ $btnBrandSolid }} active:scale-95 text-white text-[9.5px] font-bold px-2 py-1 rounded-full shrink-0 shadow-2xs transition-all cursor-pointer">
                                    <span id="coupon-text-{{ $bpCode }}">เก็บคูปอง</span>
                                </button>
                                @if($isRight)
                                    <button type="button" onclick="openPromotionsModal()" class="{{ $accentPriceCls }} font-bold text-xs p-0.5 cursor-pointer" title="ดูโปรทั้งหมด">&gt;</button>
                                @endif
                            </div>
                        </div>
                    @endforeach
                @else
                    <div class="flex-1 text-[10.5px] text-slate-500 px-1 truncate">ยังไม่มีคูปองโปรโมชั่นที่เปิดใช้งาน</div>
                    <button type="button" onclick="openPromotionsModal()" class="{{ $accentPriceCls }} font-bold text-[10.5px] px-2 cursor-pointer shrink-0">ดูโปรโมชั่น ›</button>
                @endif
            </div>

            <!-- ================================================================= -->
            <!-- 3.1 LOYALTY CARD & STAMP PROMPT BANNER                             -->
            <!-- ================================================================= -->
            <a id="online-loyalty-banner" href="{{ route('online.rewards', $storeParams) }}" class="mt-2 {{ (($showLoyaltyBanner ?? true) && !empty($loy['enabled'])) ? 'block' : 'hidden' }} bg-gradient-to-r from-slate-100 via-[#FFFBEB] to-[#FFEDD5] border-2 border-white rounded-[16px] p-2 transition-all animate-soft-glow group select-none shadow-xs">
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2 min-w-0">
                        <div class="w-7 h-7 rounded-full bg-white border border-slate-100 shadow-xs flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4 {{ $isClonedStore ? 'text-[#0F172A]' : 'text-[#D90012]' }} shrink-0 animate-gift-wiggle" viewBox="0 0 24 24" fill="currentColor">
                                <path d="M20 7h-2.087A3.989 3.989 0 0 0 18 6a4 4 0 0 0-7.071-2.543A3.99 3.99 0 0 0 4.087 7H2a1 1 0 0 0-1 1v3a1 1 0 0 0 1 1h1v8a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-8h1a1 1 0 0 0 1-1V8a1 1 0 0 0-1-1zm-6-3a2 2 0 1 1 2 2h-2zm-6 2a2 2 0 1 1 2-2v2zm-5 4h8v2H3zm10 0h8v2h-8zm-8 4h6v7H5zm8 7v-7h6v7z"/>
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <div class="text-[11.5px] font-extrabold text-amber-950 truncate flex items-center gap-1.5">
                                <span>สะสมแต้ม: ซื้อ 1 ครั้ง = +{{ (int) ($loy['points_per_order'] ?? 1) }} แต้ม (1 แต้ม = ฿{{ number_format($pointValueBaht, 0) }})</span>
                                <span class="text-[8.5px] {{ $isClonedStore ? 'bg-slate-900' : 'bg-rose-600' }} text-white font-black px-1 rounded-sm">ไม่จำกัด</span>
                            </div>
                            <div class="text-[9.5px] text-amber-800/90 truncate">
                                {{ (!empty($loy['review_bonus_enabled']) && ($loy['review_bonus_points'] ?? 1) > 0) ? "เขียนรีวิวรับเพิ่ม +" . (int) $loy['review_bonus_points'] . " แต้ม • " : '' }}ใช้ลดได้ตั้งแต่ {{ (int) ($loy['min_points_to_redeem'] ?? 1) }} แต้มขึ้นไป
                            </div>
                        </div>
                    </div>
                    <span class="text-[10px] font-extrabold text-amber-900 bg-white/95 border border-amber-300/80 px-2 py-0.5 rounded-full shrink-0 group-hover:bg-amber-100 transition-colors shadow-2xs">
                        เช็คแต้ม →
                    </span>
                </div>
            </a>

            <!-- ================================================================= -->
            <!-- 4. RESTAURANT NAVIGATION TABS (4 Clean Tabs)                      -->
            <!-- ================================================================= -->
            <div class="mt-2.5 border-b border-[#ECEEF2] grid grid-cols-4 text-[12px] text-center">
                <button type="button"
                        class="pb-2 px-1 border-b-[2.5px] {{ $isClonedStore ? 'border-[#0F172A] text-[#0F172A]' : 'border-[#D90012] text-[#D90012]' }} font-bold flex items-center justify-center gap-1 cursor-pointer">
                    <svg class="w-3.5 h-3.5 fill-current" viewBox="0 0 24 24">
                        <path d="M11 9H9V2H7v7H5V2H3v7c0 2.12 1.66 3.84 3.75 3.97V22h2.5v-9.03C11.34 12.84 13 11.12 13 9V2h-2v7zm5-3v8h2.5v8H21V2c-2.76 0-5 2.24-5 4z"/>
                    </svg>
                    <span>{{ $isClonedStore ? 'สั่งเมนู' : 'สั่งอาหาร' }}</span>
                </button>

                <button type="button"
                        onclick="openReviewsModal()"
                        class="pb-2 px-1 border-b-[2.5px] border-transparent text-[#4B5563] hover:text-[#101114] font-medium flex items-center justify-center gap-1 cursor-pointer">
                    <svg class="w-3.5 h-3.5 fill-none stroke-current" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/>
                    </svg>
                    <span>รีวิว (500+)</span>
                </button>

                <button type="button"
                        onclick="openStoreInfoModal()"
                        class="pb-2 px-1 border-b-[2.5px] border-transparent text-[#4B5563] hover:text-[#101114] font-medium flex items-center justify-center gap-1 cursor-pointer">
                    <svg class="w-3.5 h-3.5 fill-none stroke-current" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span>ข้อมูลร้าน</span>
                </button>

                <button type="button"
                        onclick="openPromotionsModal()"
                        class="pb-2 px-1 border-b-[2.5px] border-transparent text-[#4B5563] hover:text-[#101114] font-medium flex items-center justify-center gap-1 cursor-pointer">
                    <svg class="w-3.5 h-3.5 fill-none stroke-current" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/>
                    </svg>
                    <span>โปรโมชั่น</span>
                </button>
            </div>

            <!-- ================================================================= -->
            <!-- 5. ORDERING METHOD SELECTION (3 Cards Side-by-Side)               -->
            <!-- ================================================================= -->
            <div class="mt-2.5 grid grid-cols-3 gap-1.5 sm:gap-2">
                <!-- Method 1: สั่งเดลิเวอรี่ -->
                <button type="button"
                        id="btn-method-delivery"
                        onclick="setOrderingMethod('delivery')"
                        class="rounded-[14px] px-2 py-2 sm:px-2.5 sm:py-2.5 {{ $isClonedStore ? 'bg-gradient-to-r from-[#0F172A] to-[#1E293B] border-[#0F172A]' : 'bg-gradient-to-r from-[#D91A1E] via-[#CB1318] to-[#B80F13] border-[#E6282C]' }} text-white shadow-md flex items-center gap-1.5 sm:gap-2 text-left transition-all cursor-pointer border">
                    <!-- Solid Vespa Scooter Silhouette Matching Image 1 in White -->
                    <svg class="method-icon w-5 sm:w-5.5 h-auto text-white shrink-0 drop-shadow-xs" viewBox="0 0 100 85" fill="currentColor">
                        <rect x="18" y="29" width="27" height="9" rx="4.5" />
                        <path d="M22 38 C14 39 6 46 6 57 C6 64 12 65 19 65 C20 62 21 59 23 57 C27 52 35 52 39 57 C41 59 42 62 43 65 L48 65 C55 65 60 55 60 52 L50 52 C45 52 43 45 44 41 C44 38 30 38 22 38 Z" />
                        <path d="M36 53 C37.5 56 37.5 58 36.5 61" stroke="currentColor" stroke-width="2" stroke-linecap="round" fill="none" class="opacity-80" />
                        <path d="M51 16 H68 C71 16 73 18 73 21 C73 24 70 26 66 26 L63 26 L67 52 L61 54 L57 26 C54 26 51 23 51 19 Z" />
                        <path d="M64 45 C73 42 86 46 90 53 C85 58 74 61 64 56 Z" />
                        <circle cx="24" cy="63" r="11" />
                        <circle cx="24" cy="63" r="5" fill="{{ $themePrimary }}" class="scooter-hub transition-colors" />
                        <circle cx="78" cy="63" r="11" />
                        <circle cx="78" cy="63" r="5" fill="{{ $themePrimary }}" class="scooter-hub transition-colors" />
                    </svg>
                    <div class="min-w-0">
                        <div class="method-title text-[11px] sm:text-[12px] font-bold leading-tight truncate text-white">สั่งเดลิเวอรี่</div>
                        <div class="method-sub text-[8.5px] sm:text-[9.5px] text-white/95 leading-tight truncate mt-0.5 font-normal tracking-tight">ส่งถึงที่ ~15–20 นาที</div>
                    </div>
                </button>

                <!-- Method 2: รับที่ร้าน -->
                <button type="button"
                        id="btn-method-pickup"
                        onclick="setOrderingMethod('pickup')"
                        class="rounded-[14px] px-2 py-2 sm:px-2.5 sm:py-2.5 bg-white text-[#101114] border border-[#E5E7EB] shadow-[0_2px_8px_rgba(0,0,0,0.02)] flex items-center gap-1.5 sm:gap-2 text-left transition-all cursor-pointer">
                    <svg class="method-icon w-4 h-4 sm:w-4.5 sm:h-4.5 shrink-0 transition-colors text-[#101114]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="4" y="8" width="16" height="13" rx="2.5" />
                        <path d="M8 11V6a4 4 0 0 1 8 0v5" />
                    </svg>
                    <div class="min-w-0">
                        <div class="method-title text-[11px] sm:text-[12px] font-bold leading-tight truncate text-[#101114]">รับที่ร้าน</div>
                        <div class="method-sub text-[8.5px] sm:text-[9.5px] text-[#596272] leading-tight truncate mt-0.5 font-normal tracking-tight">สั่งล่วงหน้า ไม่ต้องรอ</div>
                    </div>
                </button>

                <!-- Method 3: สั่งหน้าร้าน -->
                <button type="button"
                        id="btn-method-booking"
                        onclick="setOrderingMethod('booking')"
                        class="rounded-[14px] px-2 py-2 sm:px-2.5 sm:py-2.5 bg-white text-[#101114] border border-[#E5E7EB] shadow-[0_2px_8px_rgba(0,0,0,0.02)] flex items-center gap-1.5 sm:gap-2 text-left transition-all cursor-pointer">
                    <svg class="method-icon w-4 h-4 sm:w-4.5 sm:h-4.5 shrink-0 transition-colors text-[#101114]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3.5" y="5" width="17" height="16" rx="3" />
                        <line x1="8" y1="2.5" x2="8" y2="6.5" />
                        <line x1="16" y1="2.5" x2="16" y2="6.5" />
                        <line x1="3.5" y1="10" x2="20.5" y2="10" />
                        <circle cx="8" cy="14" r="0.9" fill="currentColor" stroke="none" />
                        <circle cx="12" cy="14" r="0.9" fill="currentColor" stroke="none" />
                        <circle cx="16" cy="14" r="0.9" fill="currentColor" stroke="none" />
                        <circle cx="8" cy="17.5" r="0.9" fill="currentColor" stroke="none" />
                    </svg>
                    <div class="min-w-0">
                        <div class="method-title text-[11px] sm:text-[12px] font-bold leading-tight truncate text-[#101114]">สั่งหน้าร้าน</div>
                        <div class="method-sub text-[8.5px] sm:text-[9.5px] text-[#596272] leading-tight truncate mt-0.5 font-normal tracking-tight">ส่งเข้าบิลร่าง</div>
                    </div>
                </button>
            </div>

            <!-- Delivery Pinned Location Strip (opens Leaflet Map Modal) -->
            <div id="storefront-delivery-pin-bar" class="mt-2 px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between gap-2 text-[11px]">
                <div class="flex items-center gap-2 min-w-0">
                    <svg class="w-4 h-4 text-slate-900 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                        <circle cx="12" cy="11" r="3" />
                    </svg>
                    <div class="min-w-0">
                        <div id="storefront-pin-title" class="font-bold text-slate-900 truncate">ยังไม่ได้ปักหมุดตำแหน่งจัดส่ง</div>
                        <div id="storefront-pin-coords" class="text-[9.5px] text-slate-500 font-mono truncate">กด "ปักหมุด" เพื่อระบุละติจูด / ลองจิจูด</div>
                    </div>
                </div>
                <button type="button" onclick="openDeliveryPinModal()"
                        class="shrink-0 px-2.5 py-1 rounded-full bg-slate-950 hover:bg-slate-800 text-white text-[10px] font-bold cursor-pointer">
                    ปักหมุด
                </button>
            </div>

            <!-- ================================================================= -->
            <!-- 6. FOOD CATEGORY NAVIGATION PILLS (Smooth Horizontal Scroll)      -->
            <!-- ================================================================= -->
            <div class="mt-3 flex items-center gap-2 overflow-x-auto scrollbar-none pb-1">
                <!-- Item 1: ทั้งหมด (Active Pill with 4 Dots Icon) -->
                <button type="button"
                        onclick="filterOnlineCategory('all', this)"
                        class="online-cat-pill active shrink-0 h-[38px] px-3.5 rounded-full border {{ $isClonedStore ? 'border-[#0F172A] bg-[#0F172A]' : 'border-[#E60018] bg-[#E60018]' }} text-white flex items-center gap-2 cursor-pointer transition-all shadow-xs">
                    <div class="grid grid-cols-2 gap-0.5">
                        <span class="cat-dot w-1 h-1 rounded-full bg-white block"></span>
                        <span class="cat-dot w-1 h-1 rounded-full bg-white block"></span>
                        <span class="cat-dot w-1 h-1 rounded-full bg-white block"></span>
                        <span class="cat-dot w-1 h-1 rounded-full bg-white block"></span>
                    </div>
                    <span class="cat-label text-[12px] font-bold leading-none">ทั้งหมด</span>
                </button>

                <!-- Items 2–8: Category Pills with Circular Icon + Name -->
                @foreach($categories as $category)
                    @php
                        // ใช้ชื่อและไอคอนจากฐานข้อมูล (ซิงค์กับหน้าสต๊อกสินค้า) ถ้าไม่มีค่อยใช้ค่าเริ่มต้น
                        $catImg = !empty($category->icon) && !in_array($category->icon, ['🥩', '🍗', '🍢', '🥬', '🍥', '🥤', '🍟'])
                            ? (str_starts_with($category->icon, 'http') ? $category->icon : asset($category->icon))
                            : asset($categoryImageMap[$category->slug] ?? 'assets/categories/beef.png');
                        $shortName = $category->name ?: ($CategoryShortNames[$category->slug] ?? '');
                    @endphp
                    <button type="button"
                            data-cat="{{ $category->slug }}"
                            onclick="filterOnlineCategory('{{ $category->slug }}', this)"
                            class="online-cat-pill shrink-0 h-[38px] px-3 rounded-full border border-slate-200/90 bg-white text-[#101114] flex items-center gap-2 cursor-pointer transition-all shadow-2xs hover:border-[#E60018]">
                        <div class="cat-circle w-6 h-6 rounded-full overflow-hidden shrink-0 border border-slate-100">
                            <img src="{{ $catImg }}"
                                 alt="{{ $shortName }}"
                                 class="w-full h-full object-cover">
                        </div>
                        <span class="cat-label text-[11.5px] font-semibold text-[#101114] whitespace-nowrap leading-none">
                            {{ $shortName }}
                        </span>
                    </button>
                @endforeach
            </div>
        </section>

        <!-- ===================================================================== -->
        <!-- 7. RECOMMENDED PRODUCTS SECTION (เมนูแนะนำ 🔥 ซิงค์จากหน้าสต๊อกสินค้า)     -->
        <!-- ===================================================================== -->
        <section class="px-3.5 pt-3 {{ $recommendedList->isEmpty() ? 'hidden' : '' }}" id="recommended-section">
            <div class="flex items-center mb-2">
                <h2 class="text-[14.5px] font-extrabold text-[#101114] tracking-tight">เมนูแนะนำ 🔥</h2>
            </div>

            <div class="grid grid-cols-3 gap-2" id="recommended-grid">
                @foreach($recommendedList as $prod)
                    @php
                        $prodId = $prod->id;
                        $displayName = $prod->display_name ?: $prod->name;
                        $displayPrice = (float) $prod->price_per_stick;
                        $displayImg = $prod->display_image;
                    @endphp
                    <div class="bg-white rounded-[14px] p-1.5 border border-[#ECEEF2] shadow-[0_2px_6px_rgba(0,0,0,0.04)] flex flex-col justify-between" data-rec-product-id="{{ $prodId }}">
                        <div onclick="openCustomizationModal({{ $prodId }})" class="relative w-full aspect-[16/10] rounded-[10px] overflow-hidden bg-slate-900 cursor-pointer">
                            <img src="{{ $displayImg }}"
                                 alt="{{ $displayName }}"
                                 class="w-full h-full object-cover">
                        </div>

                        <div class="pt-1.5 px-0.5">
                            <h3 onclick="openCustomizationModal({{ $prodId }})" class="text-[11px] font-bold text-[#101114] leading-tight truncate cursor-pointer">
                                {{ $displayName }}
                            </h3>
                            <div class="flex items-center justify-between mt-1">
                                <div class="text-[12px] font-extrabold {{ $accentPriceCls }} leading-none">
                                    ฿{{ number_format($displayPrice, 0) }}
                                    <span class="text-[9px] text-[#596272] font-normal">/{{ $ctx['unit'] }}</span>
                                </div>
                                <button type="button"
                                        onclick="quickAddStick({{ $prodId }})"
                                        class="w-[22px] h-[22px] rounded-full {{ $btnBrandSolid }} text-white flex items-center justify-center text-sm font-bold leading-none shadow-2xs active:scale-90 transition-transform cursor-pointer"
                                        title="เพิ่มลงตะกร้า">
                                    +
                                </button>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        <!-- ===================================================================== -->
        <!-- 8. ALL MENU SECTION (เมนูทั้งหมด + Horizontal Product Cards)            -->
        <!-- ===================================================================== -->
        <section class="px-3.5 pt-3.5">
            <!-- Header + Sort Dropdown -->
            <div class="flex items-center justify-between gap-2">
                <div class="flex items-center gap-1.5">
                    <h2 class="text-[14.5px] font-extrabold text-[#101114] tracking-tight">เมนูทั้งหมด</h2>
                    <span class="text-[11px] text-[#596272]">(<span id="all-menu-count">{{ $totalCount }}</span> รายการ)</span>
                </div>

                <!-- Sort Pill Dropdown -->
                <div class="relative">
                    <select id="sort-select" onchange="handleMenuSort()"
                            class="appearance-none bg-white border border-[#E2E5EC] rounded-full pl-3 pr-6 py-1 text-[11px] font-medium text-[#374151] shadow-2xs focus:outline-none focus:border-[#D90012] cursor-pointer">
                        <option value="featured">เรียงตาม : แนะนำ</option>
                        <option value="price_asc">ราคา : ต่ำ → สูง</option>
                        <option value="price_desc">ราคา : สูง → ต่ำ</option>
                        <option value="stock">จำนวนคงเหลือ</option>
                    </select>
                    <span class="pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 text-[10px] text-slate-500">⌄</span>
                </div>
            </div>

            <!-- Collapsible Quick Search Bar -->
            <div id="search-bar-wrapper" class="hidden mt-2">
                <div class="relative">
                    <input type="text" id="search-input" oninput="handleMenuSearch()"
                           placeholder="{{ $ctx['copy']['search_placeholder'] }}"
                           class="w-full pl-8 pr-8 py-1.5 bg-white border border-[#E2E5EC] rounded-full text-xs text-[#101114] placeholder:text-slate-400 focus:outline-none focus:border-[#0F172A] shadow-2xs">
                    <span class="absolute left-3 top-1/2 -translate-y-1/2 text-xs text-slate-400">🔍</span>
                    <button type="button" onclick="clearSearchBar()" class="absolute right-3 top-1/2 -translate-y-1/2 text-xs text-slate-400 hover:text-slate-600">✕</button>
                </div>
            </div>

            <!-- Vertical Stack of Horizontal Product Cards -->
            <div id="product-list-container" class="mt-2.5 space-y-2">
                @foreach($allProducts as $idx => $product)
                    @php
                        $catSlug = $product->category->slug ?? 'all';
                        $productImg = $product->display_image;
                        $productName = $product->display_name ?: $product->name;
                        $productPrice = (float) $product->price_per_stick;
                    @endphp
                    <div class="product-item bg-white rounded-[15px] p-2 border border-[#ECEEF2] shadow-[0_2px_6px_rgba(0,0,0,0.03)] flex items-center justify-between gap-2.5 transition-all"
                         data-id="{{ $product->id }}"
                         data-raw-id="{{ $product->raw_material_id }}"
                         data-name="{{ $productName }}"
                         data-price="{{ $productPrice }}"
                         data-category="{{ $catSlug }}"
                         data-stock="{{ (int) $product->stock_sticks }}">

                        <!-- Left: Food Image -->
                        <div onclick="openCustomizationModal({{ $product->id }})"
                             class="relative w-[84px] h-[62px] rounded-[11px] overflow-hidden bg-slate-900 shrink-0 cursor-pointer">
                            <img src="{{ $productImg }}"
                                 alt="{{ $productName }}"
                                 class="w-full h-full object-cover"
                                 onerror="this.src='{{ asset('assets/menu/food-fallback.svg') }}'">
                            @if($product->stock_sticks <= 0)
                                <div class="absolute inset-0 bg-black/65 flex items-center justify-center text-white text-[10px] font-bold">
                                    สินค้าหมด
                                </div>
                            @endif
                        </div>

                        <!-- Center: Title, Description, Price & Stock Badge -->
                        <div onclick="openCustomizationModal({{ $product->id }})" class="min-w-0 flex-1 cursor-pointer">
                            <h3 class="text-[13px] font-bold text-[#101114] leading-snug truncate">
                                {{ $productName }}
                            </h3>
                            <p class="text-[10px] text-[#596272] line-clamp-1 mt-0.5">
                                {{ $product->description ?: $ctx['copy']['default_item_desc'] }}
                            </p>
                            <div class="flex items-center gap-2 mt-1">
                                <div class="text-[13px] font-extrabold {{ $accentPriceCls }} leading-none">
                                    ฿{{ number_format($productPrice, 0) }}
                                    <span class="text-[9.5px] text-[#596272] font-normal">/{{ $ctx['unit'] }}</span>
                                </div>
                                @if($product->stock_sticks > 0)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-[#E3FCEF] text-[#057A55] text-[9px] font-bold leading-none">
                                        เหลือ {{ $product->stock_sticks }} {{ $ctx['unit'] }}
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-rose-50 text-rose-600 text-[9px] font-bold leading-none">
                                        หมด
                                    </span>
                                @endif
                            </div>
                        </div>

                        <!-- Right: Action Button or Stepper -->
                        <div class="w-[76px] shrink-0 flex items-center justify-end" id="row-action-{{ $product->id }}">
                            @if($product->stock_sticks > 0)
                                <button type="button"
                                        onclick="quickAddStick({{ $product->id }})"
                                        class="w-[28px] h-[28px] rounded-full {{ $btnBrandSolid }} text-white flex items-center justify-center text-base font-bold leading-none shadow-xs active:scale-90 transition-transform cursor-pointer">
                                    +
                                </button>
                            @else
                                <button type="button" disabled
                                        class="w-[28px] h-[28px] rounded-full bg-slate-200 text-slate-400 flex items-center justify-center text-xs cursor-not-allowed">
                                    ✕
                                </button>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- Empty State -->
            <div id="empty-product-state" class="hidden bg-white rounded-[16px] p-8 text-center border border-[#ECEEF2] my-3">
                <div class="text-3xl mb-1.5">{{ $isClonedStore ? '☕' : '🍢' }}</div>
                <div class="text-sm font-bold text-[#101114]">ไม่พบรายการเมนูที่ค้นหา</div>
                <p class="text-[11px] text-[#596272] mt-0.5">ลองเลือกหมวดหมู่อื่นหรือค้นหาใหม่อีกครั้ง</p>
            </div>
        </section>

        <!-- ===================================================================== -->
        <!-- 9. STICKY BOTTOM CART SUMMARY                                         -->
        <!-- ===================================================================== -->
        <div id="sticky-cart-bar"
             class="fixed bottom-0 {{ request()->has('hub') ? 'left-0 right-0 w-full' : 'left-1/2 -translate-x-1/2 w-full max-w-[430px]' }} z-40 bg-white rounded-t-[22px] shadow-[0_-6px_24px_rgba(0,0,0,0.14)] border-t border-slate-100 px-4 py-2.5 flex items-center justify-between">
            <button type="button" onclick="openCheckoutModal()" class="flex items-center gap-3 text-left cursor-pointer group">
                <div class="relative w-[42px] h-[42px] rounded-full {{ $btnBrandGrad }} text-white flex items-center justify-center shadow-md group-hover:scale-105 transition-transform">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" />
                    </svg>
                    <span id="cart-item-badge"
                          class="absolute -top-1 -right-1 {{ $isClonedStore ? 'bg-amber-500 text-slate-950' : 'bg-[#FF5500] text-white' }} text-[10px] font-extrabold w-[18px] h-[18px] rounded-full flex items-center justify-center border-[1.5px] border-white shadow-2xs">
                        0
                    </span>
                </div>
                <div>
                    <div class="text-[18px] font-extrabold text-[#101114] leading-none" id="cart-total-price">฿0</div>
                    <div class="text-[11px] text-[#596272] mt-0.5" id="cart-count-label">0 {{ $ctx['unit'] }}</div>
                </div>
            </button>

            <div class="flex items-center gap-3">
                <span class="h-8 w-px bg-slate-200 block"></span>
                <button type="button"
                        onclick="openCheckoutModal()"
                        class="{{ $btnBrandGrad }} text-white font-bold text-[14.5px] px-8 py-2.5 rounded-full shadow-md active:scale-95 transition-all cursor-pointer">
                    {{ $isClonedStore ? 'สั่งเลย' : 'สั่งอาหาร' }}
                </button>
            </div>
        </div>

    </div>

    <!-- ========================================================================= -->
    <!-- 10. PRODUCT DETAIL & CUSTOMIZATION MODAL                                  -->
    <!-- ========================================================================= -->
    <div id="custom-modal" class="hidden fixed inset-0 z-50 bg-black/60 backdrop-blur-2xs flex items-end sm:items-center justify-center p-0 sm:p-4">
        <div class="bg-white w-full max-w-[430px] rounded-t-[26px] sm:rounded-[26px] overflow-hidden shadow-2xl border border-slate-100 max-h-[88vh] flex flex-col">
            <div class="relative h-40 bg-slate-900 shrink-0">
                <img id="modal-product-img" src="" alt="" class="w-full h-full object-cover opacity-90">
                <button type="button" onclick="closeCustomizationModal()"
                        class="absolute top-3 right-3 w-8 h-8 rounded-full bg-black/60 text-white flex items-center justify-center hover:bg-black/80 cursor-pointer">
                    ✕
                </button>
                <div class="absolute bottom-0 inset-x-0 p-3.5 bg-gradient-to-t from-black/85 via-black/40 to-transparent text-white">
                    <h3 class="text-base font-bold" id="modal-product-name">ชื่อเมนู</h3>
                    <p class="text-xs text-white/85" id="modal-product-price">฿0 /{{ $ctx['unit'] }}</p>
                </div>
            </div>

            <div class="p-4 overflow-y-auto space-y-3.5 flex-1 text-xs">
                <!-- Dynamic Trust / Per-Product POS Option Groups -->
                <div id="trust-dynamic-options-sections" class="hidden space-y-3.5"></div>

                @if(!$isClonedStore)
                <!-- Classic Mala Options Container -->
                <div id="mala-options-sections" class="space-y-3.5">
                <!-- 1. Cooking Style (รูปแบบการปรุงอาหาร) -->
                <div>
                    <label class="font-bold text-[#101114] block mb-2 flex items-center justify-between">
                        <span class="flex items-center gap-1">
                            <span>รูปแบบการปรุงอาหาร</span>
                            <span class="text-[#D90012]">*</span>
                        </span>
                        <span class="text-[10px] text-slate-400 font-normal">เลือกอย่างใดอย่างหนึ่ง</span>
                    </label>
                    <div class="grid grid-cols-2 gap-2.5">
                        <!-- Option 1: หม่าล่าย่าง -->
                        <label class="flex items-center gap-2.5 p-3 rounded-2xl border-2 border-slate-200 cursor-pointer transition-all has-checked:border-[#D90012] has-checked:bg-[#FFF0F1] has-checked:shadow-xs group">
                            <input type="radio" name="opt_cooking_type" value="grill" checked onchange="onCookingTypeChange('grill')" class="text-[#D90012] focus:ring-0">
                            <!-- Large Standout Single-Color Red Skewer Grill Icon Matching Image 3 -->
                            <div class="w-8 h-8 rounded-xl bg-white border border-rose-100 flex items-center justify-center shrink-0 shadow-2xs group-hover:scale-105 transition-transform">
                                <svg class="w-5 h-5 text-[#D90012] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M5 19L19 5" stroke-width="2.6" />
                                    <path d="M8 14l2 4" />
                                    <path d="M11 11l2 4" />
                                    <path d="M14 8l2 4" />
                                </svg>
                            </div>
                            <div class="min-w-0">
                                <div class="font-extrabold text-[#101114] text-[12.5px] leading-tight group-hover:text-[#D90012]">หม่าล่าย่าง</div>
                                <div class="text-[10px] text-[#596272] truncate mt-0.5">ทาซอสหม่าล่าต้นตำรับ</div>
                            </div>
                        </label>

                        <!-- Option 2: น้ำซุป -->
                        <label class="flex items-center gap-2.5 p-3 rounded-2xl border-2 border-slate-200 cursor-pointer transition-all has-checked:border-[#D90012] has-checked:bg-[#FFF0F1] has-checked:shadow-xs group">
                            <input type="radio" name="opt_cooking_type" value="soup" onchange="onCookingTypeChange('soup')" class="text-[#D90012] focus:ring-0">
                            <!-- Large Standout Single-Color Red Hotpot Soup Icon Matching Image 3 -->
                            <div class="w-8 h-8 rounded-xl bg-white border border-rose-100 flex items-center justify-center shrink-0 shadow-2xs group-hover:scale-105 transition-transform">
                                <svg class="w-5 h-5 text-[#D90012] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M4 11h16a1 1 0 0 1 1 1c0 5-3.5 8-9 8s-9-3-9-8a1 1 0 0 1 1-1z" />
                                    <path d="M2 13h2M20 13h2" />
                                    <path d="M4 11h16" />
                                    <path d="M9 7c.5-1 1.5-1.5 2-1.5s1.5.5 2 1.5" />
                                </svg>
                            </div>
                            <div class="min-w-0">
                                <div class="font-extrabold text-[#101114] text-[12.5px] leading-tight group-hover:text-[#D90012]">น้ำซุป</div>
                                <div class="text-[10px] text-[#596272] truncate mt-0.5">เลือกประเภทน้ำซุป</div>
                            </div>
                        </label>
                    </div>
                </div>

                <!-- 2.1 Spiciness Levels (เมื่อเลือก หม่าล่าย่าง) -->
                <div id="section-spiciness">
                    <label class="font-bold text-[#101114] block mb-2 flex items-center justify-between">
                        <span class="flex items-center gap-1">
                            <span>ระดับความเผ็ด</span>
                            <span class="text-[#D90012]">*</span>
                        </span>
                        <span class="text-[10px] text-slate-400 font-normal">รสชาติหม่าล่า</span>
                    </label>
                    <div class="grid grid-cols-3 gap-2">
                        <!-- เผ็ดน้อย -->
                        <label class="flex flex-col items-center justify-center p-2.5 rounded-2xl border-2 border-slate-200 text-center cursor-pointer transition-all has-checked:border-[#D90012] has-checked:bg-[#FFF0F1] has-checked:shadow-xs group">
                            <input type="radio" name="opt_spice_level" value="mild" class="text-[#D90012] mb-1.5 focus:ring-0">
                            <div class="h-6 flex items-center justify-center mb-1 group-hover:scale-110 transition-transform">
                                <img src="{{ asset('assets/online/spicy-chili-flame.png') }}" class="h-5.5 w-auto object-contain shrink-0" alt="เผ็ดน้อย">
                            </div>
                            <span class="font-extrabold text-[#101114] text-[11.5px]">เผ็ดน้อย</span>
                        </label>

                        <!-- เผ็ดกลาง -->
                        <label class="flex flex-col items-center justify-center p-2.5 rounded-2xl border-2 border-slate-200 text-center cursor-pointer transition-all has-checked:border-[#D90012] has-checked:bg-[#FFF0F1] has-checked:shadow-xs group">
                            <input type="radio" name="opt_spice_level" value="medium" checked class="text-[#D90012] mb-1.5 focus:ring-0">
                            <div class="h-6 flex items-center justify-center gap-1.5 mb-1 group-hover:scale-110 transition-transform">
                                <img src="{{ asset('assets/online/spicy-chili-flame.png') }}" class="h-5 w-auto object-contain shrink-0" alt="เผ็ดกลาง">
                                <img src="{{ asset('assets/online/spicy-chili-flame.png') }}" class="h-5 w-auto object-contain shrink-0" alt="เผ็ดกลาง">
                            </div>
                            <span class="font-extrabold text-[#101114] text-[11.5px]">เผ็ดกลาง</span>
                        </label>

                        <!-- เผ็ดมาก -->
                        <label class="flex flex-col items-center justify-center p-2.5 rounded-2xl border-2 border-slate-200 text-center cursor-pointer transition-all has-checked:border-[#D90012] has-checked:bg-[#FFF0F1] has-checked:shadow-xs group">
                            <input type="radio" name="opt_spice_level" value="hot" class="text-[#D90012] mb-1.5 focus:ring-0">
                            <div class="h-6 flex items-center justify-center gap-1 mb-1 group-hover:scale-110 transition-transform">
                                <img src="{{ asset('assets/online/spicy-chili-flame.png') }}" class="h-4.5 w-auto object-contain shrink-0" alt="เผ็ดมาก">
                                <img src="{{ asset('assets/online/spicy-chili-flame.png') }}" class="h-4.5 w-auto object-contain shrink-0" alt="เผ็ดมาก">
                                <img src="{{ asset('assets/online/spicy-chili-flame.png') }}" class="h-4.5 w-auto object-contain shrink-0" alt="เผ็ดมาก">
                            </div>
                            <span class="font-extrabold text-[#101114] text-[11.5px]">เผ็ดมาก</span>
                        </label>
                    </div>
                </div>

                <!-- 2.2 Soup Options (เมื่อเลือก น้ำซุป) -->
                <div id="section-soup-choice" class="hidden">
                    <label class="font-bold text-[#101114] block mb-2 flex items-center justify-between">
                        <span class="flex items-center gap-1">
                            <span>เลือกประเภทน้ำซุป</span>
                            <span class="text-[#D90012]">*</span>
                        </span>
                        <span class="text-[10px] text-slate-400 font-normal">รสชาติน้ำซุป</span>
                    </label>
                    <div class="grid grid-cols-3 gap-2">
                        <!-- ซุปน้ำดำ -->
                        <label class="flex flex-col items-center justify-center p-2.5 rounded-2xl border-2 border-slate-200 text-center cursor-pointer transition-all has-checked:border-[#D90012] has-checked:bg-[#FFF0F1] has-checked:shadow-xs group">
                            <input type="radio" name="opt_soup_style" value="black_soup" class="text-[#D90012] mb-1.5 focus:ring-0">
                            <div class="h-6 flex items-center justify-center mb-1 group-hover:scale-110 transition-transform">
                                <svg class="w-5.5 h-5.5 text-[#D90012] shrink-0" viewBox="0 0 24 24" fill="currentColor">
                                    <path d="M21 11H3a1 1 0 0 0-1 1c0 5 3.5 9 8.5 9.8V23h3v-1.2c5-.8 8.5-4.8 8.5-9.8a1 1 0 0 0-1-1zm-9 8.8C7.5 19.8 4.5 16.5 4.1 13h15.8c-.4 3.5-3.4 6.8-7.9 6.8zM6.5 8a1 1 0 0 1 1-1c1 0 1-1 1-1s0-1 1-1a1 1 0 0 1 2 0c0 1 1 2 2 2s1-1 1-1 0-1 1-1a1 1 0 0 1 2 0c0 1 1 2 2 2a1 1 0 1 1 0 2c-1.5 0-2.5-1-2.9-1.6-.4.6-1.4 1.6-2.9 1.6s-2.5-1-2.9-1.6c-.4.6-1.4 1.6-2.9 1.6a1 1 0 0 1-1-1z" />
                                </svg>
                            </div>
                            <span class="font-extrabold text-[#101114] text-[11px] leading-tight">ซุปน้ำดำ</span>
                        </label>

                        <!-- ซุปต้มยำ-น้ำข้น -->
                        <label class="flex flex-col items-center justify-center p-2.5 rounded-2xl border-2 border-slate-200 text-center cursor-pointer transition-all has-checked:border-[#D90012] has-checked:bg-[#FFF0F1] has-checked:shadow-xs group">
                            <input type="radio" name="opt_soup_style" value="tomyum_rich" class="text-[#D90012] mb-1.5 focus:ring-0">
                            <div class="h-6 flex items-center justify-center mb-1 group-hover:scale-110 transition-transform">
                                <svg class="w-5.5 h-5.5 text-[#D90012] shrink-0" viewBox="0 0 24 24" fill="currentColor">
                                    <path d="M12 2c-1.5 2.5-4 4.5-4 7a4 4 0 0 0 8 0c0-2.5-2.5-4.5-4-7zm0 9c-1.1 0-2-.9-2-2 0-1 .9-2 2-3.3 1.1 1.3 2 2.3 2 3.3 0 1.1-.9 2-2 2zM2 13h20c0 5-4.5 9-10 9S2 18 2 13z"/>
                                </svg>
                            </div>
                            <span class="font-extrabold text-[#101114] text-[11px] leading-tight">ซุปต้มยำ-น้ำข้น</span>
                        </label>

                        <!-- ซุปหม่าล่า-น้ำข้น -->
                        <label class="flex flex-col items-center justify-center p-2.5 rounded-2xl border-2 border-slate-200 text-center cursor-pointer transition-all has-checked:border-[#D90012] has-checked:bg-[#FFF0F1] has-checked:shadow-xs group">
                            <input type="radio" name="opt_soup_style" value="mala_rich" checked class="text-[#D90012] mb-1.5 focus:ring-0">
                            <div class="h-6 flex items-center justify-center mb-1 group-hover:scale-110 transition-transform">
                                <svg class="w-5.5 h-5.5 text-[#D90012] shrink-0" viewBox="0 0 24 24" fill="currentColor">
                                    <path d="M12 1a3 3 0 0 0-3 3c0 2 2 3 3 5 1-2 3-3 3-5a3 3 0 0 0-3-3zm-6 4a2 2 0 0 0-2 2c0 1.5 1.5 2.5 2 4 .5-1.5 2-2.5 2-4a2 2 0 0 0-2-2zm12 0a2 2 0 0 0-2 2c0 1.5 1.5 2.5 2 4 .5-1.5 2-2.5 2-4a2 2 0 0 0-2-2zM2 13h20c0 5-4.5 9-10 9S2 18 2 13z"/>
                                </svg>
                            </div>
                            <span class="font-extrabold text-[#101114] text-[11px] leading-tight">ซุปหม่าล่า-น้ำข้น</span>
                        </label>
                    </div>
                </div>
                </div><!-- /#mala-options-sections -->
                @endif

                <!-- 3. Notes -->
                <div>
                    <label class="font-bold text-[#101114] block mb-1.5">คำขอพิเศษเพิ่มเติม</label>
                    <div class="relative">
                        <input type="text" id="modal-special-notes" placeholder="{{ $isClonedStore ? 'เช่น แยกน้ำแข็ง, ไม่ใส่วิปครีม...' : 'เช่น แยกพริก, ไม่โรยงา...' }}"
                               class="w-full pl-9 pr-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#0F172A] focus:bg-white text-xs transition-all">
                        <div class="absolute left-3 top-1/2 -translate-y-1/2 {{ $accentPriceCls }} pointer-events-none">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                                <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                            </svg>
                        </div>
                    </div>
                </div>

                <!-- 4. Stepper -->
                <div class="flex items-center justify-between pt-2.5 border-t border-slate-100">
                    <span class="font-bold text-[#101114] text-sm">จำนวน{{ $ctx['unit'] }}</span>
                    <div class="flex items-center gap-3">
                        <button type="button" onclick="adjustModalQty(-1)" class="w-8 h-8 rounded-full bg-slate-100 border border-slate-200 {{ $accentPriceCls }} hover:bg-slate-200 font-extrabold text-base flex items-center justify-center cursor-pointer transition active:scale-95 shadow-2xs">−</button>
                        <span id="modal-qty" class="font-black text-base text-[#101114] min-w-6 text-center">1</span>
                        <button type="button" onclick="adjustModalQty(1)" class="w-8 h-8 rounded-full {{ $btnBrandSolid }} text-white font-extrabold text-base flex items-center justify-center cursor-pointer transition active:scale-95 shadow-2xs">+</button>
                    </div>
                </div>
            </div>

            <div class="p-3.5 bg-slate-50 border-t border-slate-100 shrink-0">
                <button type="button" onclick="confirmAddToCart()"
                        class="w-full py-2.5 rounded-full {{ $btnBrandGrad }} text-white font-bold text-sm shadow-md cursor-pointer">
                    เพิ่มลงตะกร้า • <span id="modal-item-total">฿0</span>
                </button>
            </div>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- 11. CART DETAIL & CHECKOUT MODAL                                          -->
    <!-- ========================================================================= -->
    <div id="checkout-modal" class="hidden fixed inset-0 z-50 bg-black/60 backdrop-blur-2xs flex items-end sm:items-center justify-center p-0 sm:p-4">
        <div class="bg-white w-full max-w-[430px] rounded-t-[26px] sm:rounded-[26px] overflow-hidden shadow-2xl border border-slate-100 max-h-[92vh] flex flex-col">
            <div class="px-4 py-3 {{ $isClonedStore ? 'bg-gradient-to-r from-[#0F172A] to-[#1E293B]' : 'bg-gradient-to-r from-[#4A0408] to-[#800810]' }} text-white flex items-center justify-between shrink-0">
                <div class="flex items-center gap-2">
                    <span class="text-lg">🛒</span>
                    <div>
                        <h3 class="font-bold text-sm leading-tight">สรุปรายการสั่งซื้อ</h3>
                        <p class="text-[10px] text-amber-200">{{ $ctx['name'] }}</p>
                    </div>
                </div>
                <button type="button" onclick="closeCheckoutModal()" class="w-7 h-7 rounded-full bg-white/20 text-white flex items-center justify-center cursor-pointer">✕</button>
            </div>

            <div class="p-4 overflow-y-auto space-y-3.5 flex-1 text-xs">
                <!-- Cart Items -->
                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <span class="font-bold text-[#101114]">รายการอาหารที่เลือก</span>
                        <button type="button" onclick="clearCart()" class="text-[#D90012] hover:underline text-[11px] cursor-pointer">ล้างตะกร้า</button>
                    </div>
                    <div id="checkout-items-list" class="space-y-2 max-h-44 overflow-y-auto pr-1"></div>
                </div>

                <!-- Customer Info -->
                <div class="bg-gradient-to-r from-slate-100 via-[#FFFBEB] to-[#FFEDD5] border-2 border-white rounded-[18px] p-3 animate-soft-dim-glow shadow-xs space-y-2 transition-all">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-base sm:text-lg font-black text-slate-900 tracking-tight leading-snug block">ข้อมูลผู้สั่งอาหาร</span>
                        <span id="cust-profile-save-badge" class="text-[10px] font-semibold text-emerald-600 {{ (!empty($savedCustomerProfile['customer_name']) || !empty($savedCustomerProfile['customer_phone'])) ? '' : 'hidden' }}">จำข้อมูลตาม IP แล้ว ✓</span>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="text-[10.5px] text-[#596272] block mb-0.5">ชื่อผู้สั่ง <span class="text-[#D90012]">*</span></label>
                            <input type="text" id="cust-name" placeholder="ชื่อของคุณ"
                                   value="{{ $savedCustomerProfile['customer_name'] ?? '' }}"
                                   class="w-full px-2.5 py-1.5 bg-white border border-slate-200 rounded-xl focus:border-[#D90012] focus:outline-none">
                        </div>
                        <div>
                            <label class="text-[10.5px] text-[#596272] block mb-0.5">เบอร์โทรศัพท์ <span class="text-[#D90012]">*</span></label>
                            <input type="tel" id="cust-phone" placeholder="08X-XXX-XXXX"
                                   value="{{ $savedCustomerProfile['customer_phone'] ?? '' }}"
                                   class="w-full px-2.5 py-1.5 bg-white border border-slate-200 rounded-xl focus:border-[#D90012] focus:outline-none">
                        </div>
                    </div>

                    <div class="pt-1 space-y-2">
                        <!-- Ordering Method Grid matching Image 2 (synced with storefront) -->
                        <div class="grid grid-cols-3 gap-1.5">
                            <button type="button" id="co-btn-method-delivery" onclick="setOrderingMethod('delivery', true)"
                                    class="rounded-[14px] px-2 py-2 {{ $isClonedStore ? 'bg-gradient-to-r from-[#0F172A] to-[#1E293B] border-[#0F172A]' : 'bg-gradient-to-r from-[#D91A1E] via-[#CB1318] to-[#B80F13] border-[#E6282C]' }} text-white shadow-sm flex items-center gap-1.5 text-left transition-all cursor-pointer border">
                                <svg class="method-icon w-4.5 h-auto text-white shrink-0" viewBox="0 0 100 85" fill="currentColor">
                                    <rect x="18" y="29" width="27" height="9" rx="4.5" />
                                    <path d="M22 38 C14 39 6 46 6 57 C6 64 12 65 19 65 C20 62 21 59 23 57 C27 52 35 52 39 57 C41 59 42 62 43 65 L48 65 C55 65 60 55 60 52 L50 52 C45 52 43 45 44 41 C44 38 30 38 22 38 Z" />
                                    <path d="M51 16 H68 C71 16 73 18 73 21 C73 24 70 26 66 26 L63 26 L67 52 L61 54 L57 26 C54 26 51 23 51 19 Z" />
                                    <path d="M64 45 C73 42 86 46 90 53 C85 58 74 61 64 56 Z" />
                                    <circle cx="24" cy="63" r="11" />
                                    <circle cx="24" cy="63" r="5" fill="{{ $themePrimary }}" class="scooter-hub" />
                                    <circle cx="78" cy="63" r="11" />
                                    <circle cx="78" cy="63" r="5" fill="{{ $themePrimary }}" class="scooter-hub" />
                                </svg>
                                <div class="min-w-0">
                                    <div class="method-title text-[10.5px] font-bold leading-tight truncate text-white">สั่งเดลิเวอรี่</div>
                                    <div class="method-sub text-[8px] text-white/90 leading-tight truncate mt-0.5">ส่งถึงที่ ~15–20 น.</div>
                                </div>
                            </button>
                            <button type="button" id="co-btn-method-pickup" onclick="setOrderingMethod('pickup', false)"
                                    class="rounded-[14px] px-2 py-2 bg-white text-[#101114] border border-[#E5E7EB] flex items-center gap-1.5 text-left transition-all cursor-pointer">
                                <svg class="method-icon w-4 h-4 shrink-0 text-[#101114]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="4" y="8" width="16" height="13" rx="2.5" />
                                    <path d="M8 11V6a4 4 0 0 1 8 0v5" />
                                </svg>
                                <div class="min-w-0">
                                    <div class="method-title text-[10.5px] font-bold leading-tight truncate text-[#101114]">รับที่ร้าน</div>
                                    <div class="method-sub text-[8px] text-[#596272] leading-tight truncate mt-0.5">สั่งล่วงหน้า</div>
                                </div>
                            </button>
                            <button type="button" id="co-btn-method-booking" onclick="setOrderingMethod('booking', false)"
                                    class="rounded-[14px] px-2 py-2 bg-white text-[#101114] border border-[#E5E7EB] flex items-center gap-1.5 text-left transition-all cursor-pointer">
                                <svg class="method-icon w-4 h-4 shrink-0 text-[#101114]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="3.5" y="5" width="17" height="16" rx="3" />
                                    <line x1="8" y1="2.5" x2="8" y2="6.5" />
                                    <line x1="16" y1="2.5" x2="16" y2="6.5" />
                                    <line x1="3.5" y1="10" x2="20.5" y2="10" />
                                </svg>
                                <div class="min-w-0">
                                    <div class="method-title text-[10.5px] font-bold leading-tight truncate text-[#101114]">สั่งหน้าร้าน</div>
                                    <div class="method-sub text-[8px] text-[#596272] leading-tight truncate mt-0.5">ส่งเข้าบิลร่าง</div>
                                </div>
                            </button>
                        </div>

                        <div id="delivery-address-group" class="space-y-2">
                            <!-- Map Pin Pill Bar matching Image 3 -->
                            <div id="checkout-delivery-pin-bar" class="px-3 py-2 rounded-2xl bg-white border border-slate-200 shadow-2xs flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2 min-w-0">
                                    <svg class="w-4.5 h-4.5 text-slate-900 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                        <circle cx="12" cy="11" r="3" />
                                    </svg>
                                    <div class="min-w-0">
                                        <div id="checkout-pin-title" class="text-[11px] font-bold text-slate-950 truncate">ยังไม่ได้ปักหมุดตำแหน่งจัดส่ง</div>
                                        <div id="checkout-pin-coords" class="text-[9.5px] text-slate-500 font-mono truncate">กด "ปักหมุด" เพื่อระบุละติจูด / ลองจิจูด</div>
                                    </div>
                                </div>
                                <div class="flex items-center gap-1 shrink-0">
                                    <button type="button" id="btn-clear-checkout-pin" onclick="clearCustomerGpsPin()" class="hidden px-2 py-1 rounded-full bg-rose-50 hover:bg-rose-100 text-rose-600 text-[9.5px] font-bold cursor-pointer">ลบ</button>
                                    <button type="button" id="btn-pin-customer-gps" onclick="openDeliveryPinModal()"
                                            class="px-3 py-1.5 rounded-full bg-slate-950 hover:bg-slate-800 text-white text-[10px] font-bold cursor-pointer">
                                        ปักหมุด
                                    </button>
                                </div>
                            </div>

                            <!-- Separate customer extra directions input (NOT overwritten by map geocoder) -->
                            <div>
                                <label for="cust-address" class="text-[10.5px] text-[#596272] block mb-0.5 font-semibold">รายละเอียดเพิ่มเติมสำหรับไรเดอร์ (ไม่บังคับ)</label>
                                <textarea id="cust-address" rows="2" placeholder="ระบุจุดสังเกต เช่น หอพักไหน ชั้นไหน ห้องอะไร ซอยอะไร สีรั้ว..."
                                          class="w-full px-2.5 py-1.5 bg-white border border-slate-200 rounded-xl focus:border-slate-900 focus:outline-none text-[11.5px]">{{ $savedCustomerProfile['customer_address'] ?? '' }}</textarea>
                            </div>
                            <input type="hidden" id="cust-lat" value="">
                            <input type="hidden" id="cust-lng" value="">
                            <input type="hidden" id="cust-map-address" value="">
                        </div>
                    </div>

                    <!-- Preorder Pickup Panel (shown only when orderingMethod === 'pickup') -->
                    <div id="preorder-pickup-panel" class="hidden rounded-2xl bg-white border border-slate-200 p-3 space-y-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-1.5 text-[11px] font-extrabold text-slate-950">
                                <svg class="w-3.5 h-3.5 text-slate-900 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                                <span>รายละเอียดสั่งล่วงหน้า (รับที่ร้าน)</span>
                            </div>
                        </div>

                        <!-- 1. Arrival Time -->
                        <div class="space-y-1.5">
                            <label class="text-[10.5px] font-semibold text-slate-600 block">เวลาที่จะมาที่ร้าน</label>
                            <div class="grid grid-cols-2 gap-1.5">
                                <button type="button" id="btn-preorder-now" onclick="setPreorderTimeMode('now')"
                                        class="py-2 px-2 rounded-xl border border-slate-950 bg-slate-950 text-white text-[10.5px] font-bold transition cursor-pointer">
                                    รับทันที (~15–20 นาที)
                                </button>
                                <button type="button" id="btn-preorder-custom" onclick="setPreorderTimeMode('custom')"
                                        class="py-2 px-2 rounded-xl border border-slate-200 bg-slate-50 hover:bg-slate-100 text-slate-700 text-[10.5px] font-bold transition cursor-pointer">
                                    ระบุเวลาที่จะมา
                                </button>
                            </div>
                            <div id="preorder-custom-time-wrap" class="hidden space-y-1.5 pt-0.5">
                                <input type="time" id="preorder-arrival-time"
                                       class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-950 focus:border-slate-950 focus:outline-none">
                                <div class="flex items-center gap-1.5">
                                    <button type="button" onclick="applyPreorderQuickOffset(30)" class="flex-1 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-800 text-[10px] font-bold cursor-pointer">+30 นาที</button>
                                    <button type="button" onclick="applyPreorderQuickOffset(60)" class="flex-1 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-800 text-[10px] font-bold cursor-pointer">+1 ชม.</button>
                                    <button type="button" onclick="applyPreorderQuickOffset(120)" class="flex-1 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-800 text-[10px] font-bold cursor-pointer">+2 ชม.</button>
                                </div>
                            </div>
                        </div>

                        <!-- 2. Optional Table Picker (synced with POS tables) -->
                        <div class="space-y-1.5 pt-1 border-t border-slate-100">
                            <div class="flex items-center justify-between gap-2">
                                <label class="text-[10.5px] font-semibold text-slate-600">เลือกโต๊ะ (ไม่บังคับ)</label>
                                <span id="preorder-selected-table-label" class="text-[10px] font-bold text-slate-500">ไม่เลือกโต๊ะ (รับกลับบ้าน)</span>
                            </div>
                            <button type="button" id="btn-toggle-preorder-table-grid" onclick="togglePreorderTableGrid()"
                                    class="w-full px-3 py-2 rounded-xl bg-slate-50 hover:bg-slate-100 border border-slate-200 flex items-center justify-between gap-2 text-left cursor-pointer">
                                <span class="flex items-center gap-2 text-[11px] font-bold text-slate-900">
                                    <svg class="w-4 h-4 text-slate-700 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 10h16M6 10v8M18 10v8M8 6h8"/></svg>
                                    <span id="preorder-table-btn-text">แตะเพื่อเลือกโต๊ะว่าง</span>
                                </span>
                                <span id="preorder-table-chevron" class="text-[10px] font-bold text-slate-500">เลือกโต๊ะ ▾</span>
                            </button>
                            <div id="preorder-table-grid-wrap" class="hidden rounded-xl bg-slate-50 border border-slate-200 p-2.5 space-y-2">
                                <div class="flex items-center justify-between gap-2 flex-wrap">
                                    <button type="button" id="btn-preorder-no-table" onclick="selectPreorderTable('')"
                                            class="px-2.5 py-1 rounded-lg border border-slate-950 bg-slate-950 text-white text-[10px] font-bold cursor-pointer">
                                        ไม่เลือกโต๊ะ (รับกลับบ้าน)
                                    </button>
                                    <div class="flex items-center gap-2 text-[9px] font-semibold text-slate-500">
                                        <span class="inline-flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-white border border-slate-300"></span>ว่าง</span>
                                        <span class="inline-flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-emerald-400"></span>มีคน</span>
                                        <span class="inline-flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-rose-400"></span>จอง</span>
                                    </div>
                                </div>
                                <div id="preorder-table-grid" class="grid grid-cols-5 gap-1.5"></div>
                            </div>
                        </div>

                        <!-- 3. Preorder Explanation / Note Box -->
                        <div class="space-y-1 pt-1 border-t border-slate-100">
                            <label for="preorder-note" class="text-[10.5px] font-semibold text-slate-600 block">ข้อความอธิบาย / ฝากถึงร้าน (ไม่บังคับ)</label>
                            <textarea id="preorder-note" rows="2" maxlength="200"
                                      placeholder="เช่น มาถึงแล้วค่อยชง / ขอหลอดเพิ่ม / แยกน้ำแข็ง / นั่งรอโซนด้านใน..."
                                      class="w-full px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-xl text-[11.5px] text-slate-900 focus:border-slate-950 focus:outline-none"></textarea>
                        </div>
                    </div>

                    <!-- In-store Order Panel (shown only when orderingMethod === 'booking') -->
                    <div id="booking-time-group" class="hidden rounded-2xl bg-white border border-slate-200 p-3 space-y-2">
                        <div class="flex items-center gap-1.5 text-[11px] font-extrabold text-slate-950">
                            <svg class="w-3.5 h-3.5 text-slate-900 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                            <span>สั่งหน้าร้าน (ส่งเข้าบิลร่างก่อนรออนุมัติ)</span>
                        </div>
                        <label for="booking-arrival-time" class="text-[10.5px] font-semibold text-slate-600 block">เวลารับ / มานั่งทาน (ไม่บังคับ)</label>
                        <input type="time" id="booking-arrival-time"
                               class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-950 focus:border-slate-950 focus:outline-none">
                        <input type="text" id="booking-note" maxlength="200" placeholder="รายละเอียดเพิ่มเติม / ฝากถึงร้าน (ไม่บังคับ)"
                               class="w-full px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-xl text-[11.5px] text-slate-900 focus:border-slate-950 focus:outline-none">
                    </div>
                </div>

                <!-- Coupon Input + Redeemed Loyalty Vouchers -->
                <div class="{{ $softBoxCls }} p-2.5 rounded-2xl border space-y-2">
                    @if(!empty($activeVouchers) && $activeVouchers->isNotEmpty())
                        <div class="flex items-center gap-1.5 overflow-x-auto scrollbar-none pb-0.5">
                            <span class="text-[10px] font-bold text-amber-900 shrink-0">คูปองแต้มของคุณ:</span>
                            @foreach($activeVouchers as $av)
                                @php $avDisc = \App\Support\StorefrontHelper::computeVoucherDiscountBaht($av, $loy); @endphp
                                <button type="button"
                                        onclick="claimAndApplyCoupon('{{ $av->voucher_code }}')"
                                        class="px-2 py-0.5 rounded-full bg-white hover:bg-amber-100 border border-amber-300 text-amber-950 font-bold text-[10px] shrink-0 cursor-pointer">
                                    🎟️ {{ $av->voucher_code }} (-฿{{ number_format($avDisc, 0) }})
                                </button>
                            @endforeach
                        </div>
                    @endif
                    <div class="flex items-center justify-between gap-2">
                        <input type="text" id="cart-coupon-input" placeholder="โค้ดส่วนลด / คูปองแต้ม (DISC10, PTS-...)"
                               class="bg-white px-2.5 py-1 rounded-xl border border-slate-200 text-xs uppercase flex-1 focus:outline-none">
                        <button type="button" onclick="applyCustomCoupon()"
                                class="px-3 py-1 rounded-xl {{ $btnBrandSolid }} text-white text-xs font-bold cursor-pointer">
                            ใช้โค้ด
                        </button>
                    </div>
                </div>

                <!-- Payment Method -->
                <div>
                    <label class="font-bold text-[#101114] block mb-1.5">วิธีชำระเงิน</label>
                    <div class="grid grid-cols-2 gap-2.5">
                        <label class="group flex items-center justify-center gap-2.5 py-3 px-3 rounded-2xl border-2 border-slate-200 bg-white text-slate-900 cursor-pointer has-checked:border-slate-950 has-checked:bg-slate-950 has-checked:text-white transition-all shadow-2xs">
                            <input type="radio" name="payment_method" value="promptpay" checked onchange="onPaymentMethodChange()" class="sr-only">
                            <svg class="w-5.5 h-5.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M4 8V6a2 2 0 0 1 2-2h2" />
                                <path d="M20 8V6a2 2 0 0 0-2-2h-2" />
                                <path d="M4 16v2a2 2 0 0 0 2 2h2" />
                                <path d="M20 16v2a2 2 0 0 1-2 2h-2" />
                                <rect x="7.5" y="7.5" width="3.5" height="3.5" rx="0.6" />
                                <rect x="13" y="7.5" width="3.5" height="3.5" rx="0.6" />
                                <rect x="7.5" y="13" width="3.5" height="3.5" rx="0.6" />
                                <path d="M13 13h1.5v1.5H13zM15.5 15.5h1v1h-1zM16.5 13v.01" />
                            </svg>
                            <span class="font-bold text-xs tracking-tight whitespace-nowrap">พร้อมเพย์</span>
                        </label>
                        <label class="group flex items-center justify-center gap-2.5 py-3 px-3 rounded-2xl border-2 border-slate-200 bg-white text-slate-900 cursor-pointer has-checked:border-slate-950 has-checked:bg-slate-950 has-checked:text-white transition-all shadow-2xs">
                            <input type="radio" name="payment_method" value="cod" onchange="onPaymentMethodChange()" class="sr-only">
                            <svg class="w-5.5 h-5.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="2.5" y="5" width="19" height="11" rx="2" />
                                <circle cx="12" cy="10.5" r="2.2" />
                                <path d="M6.2 10.5h.01M17.8 10.5h.01" />
                                <path d="M3 19.2h7.5a2.5 2.5 0 0 0 1.6-.6l1.3-1.1a1.5 1.5 0 0 1 2 .2c.4.5.3 1.2-.2 1.6l-1.9 1.6a3 3 0 0 1-1.9.7H3" />
                            </svg>
                            <span class="font-bold text-xs tracking-tight whitespace-nowrap">เก็บปลายทาง</span>
                        </label>
                    </div>
                </div>

                <!-- Price Breakdown -->
                <div class="border-t border-slate-200 pt-2.5 space-y-1 text-xs text-[#596272]">
                    <div class="flex justify-between items-center pb-1 mb-1 border-b border-dashed border-slate-200">
                        <span class="font-bold text-slate-600">เลขออเดอร์</span>
                        <span id="checkout-order-no-badge" class="font-mono font-extrabold text-[11px] px-2 py-0.5 rounded-md bg-slate-100 text-slate-700">ออกเลขใหม่อัตโนมัติเมื่อยืนยัน</span>
                    </div>
                    <div class="flex justify-between">
                        <span>รายการที่เลือก (<span id="summary-total-sticks">0</span> {{ $ctx['unit'] }})</span>
                        <span class="font-bold text-[#101114]" id="summary-subtotal">฿0</span>
                    </div>
                    <div class="flex justify-between {{ $accentPriceCls }}">
                        <span>ส่วนลดคูปอง</span>
                        <span class="font-bold" id="summary-discount">-฿0</span>
                    </div>
                    <div class="flex justify-between">
                        <span>ค่าจัดส่ง (<span id="summary-method-name">สั่งเดลิเวอรี่</span>)</span>
                        <span class="font-bold text-[#101114]" id="summary-shipping">฿0</span>
                    </div>
                    <div class="flex justify-between text-sm font-extrabold text-[#101114] pt-1.5 border-t border-slate-100">
                        <span>ยอดชำระสุทธิ</span>
                        <span class="text-base {{ $accentPriceCls }}" id="summary-grand-total">฿0</span>
                    </div>
                </div>
            </div>

            <div class="p-3.5 bg-slate-50 border-t border-slate-100 shrink-0">
                <button type="button" id="btn-submit-order" onclick="submitOnlineOrder()"
                        class="w-full py-3 rounded-full {{ $btnBrandGrad }} text-white font-bold text-sm shadow-md flex items-center justify-center gap-2 cursor-pointer">
                    <span id="submit-btn-text">ยืนยันสั่งซื้อ • <span id="btn-final-amount">฿0</span></span>
                    <span id="submit-btn-spinner" class="hidden animate-spin">⏳</span>
                </button>
            </div>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- 11.2 DELIVERY MAP PIN PICKER MODAL (Leaflet.js 1.9.4 + OSM / Satellite)   -->
    <!-- ========================================================================= -->
    <div id="delivery-pin-modal" class="hidden fixed inset-0 z-[70] bg-slate-950/75 backdrop-blur-xs flex items-end sm:items-center justify-center p-0 sm:p-3">
        <div class="w-full max-w-[430px] bg-white rounded-t-3xl sm:rounded-3xl shadow-2xl overflow-hidden flex flex-col max-h-[92vh]">
            <div class="bg-slate-950 text-white px-4 py-3 flex items-center justify-between shrink-0">
                <div class="flex items-center gap-2">
                    <svg class="w-4 h-4 text-white shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                        <circle cx="12" cy="11" r="3" />
                    </svg>
                    <div>
                        <div class="text-xs font-bold leading-tight">ปักหมุดตำแหน่งจัดส่ง</div>
                        <div class="text-[9.5px] text-slate-300">เลื่อนแผนที่ให้หมุดตรงหน้าบ้าน (เชื่อม Google / Apple Maps)</div>
                    </div>
                </div>
                <button type="button" onclick="closeDeliveryPinModal()" class="w-7 h-7 rounded-full bg-white/15 hover:bg-white/25 flex items-center justify-center cursor-pointer text-white text-sm">×</button>
            </div>

            <!-- Search Bar + Layer Switcher -->
            <div class="p-2.5 bg-slate-50 border-b border-slate-200 space-y-2 shrink-0">
                <div class="flex items-center gap-1.5">
                    <input id="pin-search-input" type="text" placeholder="ค้นหาสถานที่ ถนน หรือตำบล..."
                           onkeydown="if(event.key==='Enter'){event.preventDefault();searchPinAddress();}"
                           class="flex-1 min-w-0 px-3 py-1.5 rounded-xl bg-white border border-slate-300 text-xs focus:outline-none focus:border-slate-950">
                    <button type="button" onclick="searchPinAddress()"
                            class="px-3 py-1.5 rounded-xl bg-slate-950 text-white text-[11px] font-bold shrink-0 cursor-pointer">
                        ค้นหา
                    </button>
                </div>
                <div class="flex items-center justify-between gap-2">
                    <div class="inline-flex rounded-lg bg-slate-200 p-0.5 text-[10px] font-bold">
                        <button type="button" id="pin-layer-street" onclick="setPinMapLayer('street')" class="px-2.5 py-1 rounded-md bg-slate-950 text-white cursor-pointer">แผนที่ถนน</button>
                        <button type="button" id="pin-layer-sat" onclick="setPinMapLayer('satellite')" class="px-2.5 py-1 rounded-md text-slate-700 cursor-pointer">ดาวเทียม</button>
                    </div>
                    <button type="button" id="btn-pin-use-gps" onclick="locateUserOnPinMap()"
                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-white border border-slate-300 hover:bg-slate-100 text-slate-900 text-[10px] font-bold cursor-pointer">
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <circle cx="12" cy="12" r="3" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 2v3m0 14v3M2 12h3m14 0h3" />
                        </svg>
                        <span>ตำแหน่งฉัน</span>
                    </button>
                </div>
            </div>

            <!-- Interactive Map with Fixed Center Pin -->
            <div class="relative w-full h-[270px] bg-slate-200 shrink-0">
                <div id="delivery-pin-leaflet-map" class="w-full h-full"></div>
                <!-- Fixed Center Crosshair Pin (Grab/LINE MAN style) -->
                <div class="pointer-events-none absolute inset-0 flex items-center justify-center z-[500]" style="padding-bottom: 28px;">
                    <div class="flex flex-col items-center">
                        <div class="w-9 h-9 rounded-full bg-slate-950 text-white border-2 border-white shadow-xl flex items-center justify-center">
                            <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                <circle cx="12" cy="11" r="2.5" />
                            </svg>
                        </div>
                        <div class="w-1 h-2 bg-slate-950 -mt-0.5 rounded-b-full"></div>
                        <div class="w-3 h-1 rounded-full bg-slate-950/35 blur-[1px]"></div>
                    </div>
                </div>
                <div id="pin-accuracy-badge" class="hidden absolute bottom-2 left-2 z-[500] px-2 py-0.5 rounded-full bg-slate-950/85 text-white text-[9.5px] font-bold"></div>
            </div>

            <!-- Lat/Lng Readout + Address Input + Preview Nav Links -->
            <div class="p-3.5 space-y-2.5 overflow-y-auto text-xs flex-1">
                <div class="rounded-xl bg-slate-100 border border-slate-200 px-3 py-2 space-y-1.5">
                    <div class="flex items-center justify-between gap-2">
                        <div class="min-w-0">
                            <div class="text-[9.5px] text-slate-500 font-semibold">พิกัดละติจูด / ลองจิจูด</div>
                            <div id="pin-map-place-name" class="text-[10.5px] font-bold text-slate-900 truncate">เลื่อนแผนที่เพื่อเลือกตำแหน่ง</div>
                            <div id="pin-coords-readout" class="text-[10.5px] font-semibold font-mono text-slate-600">{{ number_format((float) ($ctx['store_lat'] ?? 6.5986936), 6) }}, {{ number_format((float) ($ctx['store_lng'] ?? 101.3435207), 6) }}</div>
                        </div>
                        <div class="flex items-center gap-1 shrink-0">
                            <a id="pin-preview-google" href="https://www.google.com/maps/dir/?api=1&origin={{ $ctx['store_lat'] ?? 6.5986936 }},{{ $ctx['store_lng'] ?? 101.3435207 }}&destination={{ $ctx['store_lat'] ?? 6.5986936 }},{{ $ctx['store_lng'] ?? 101.3435207 }}" target="_blank"
                               class="px-2 py-1 rounded-lg bg-white border border-slate-300 text-[9.5px] font-bold text-slate-900">Google</a>
                            <a id="pin-preview-apple" href="https://maps.apple.com/?saddr={{ $ctx['store_lat'] ?? 6.5986936 }},{{ $ctx['store_lng'] ?? 101.3435207 }}&daddr={{ $ctx['store_lat'] ?? 6.5986936 }},{{ $ctx['store_lng'] ?? 101.3435207 }}&dirflg=d" target="_blank"
                               class="px-2 py-1 rounded-lg bg-white border border-slate-300 text-[9.5px] font-bold text-slate-900">Apple</a>
                        </div>
                    </div>
                    <div id="pin-distance-fee-preview" class="hidden pt-1.5 border-t border-slate-200 flex items-center justify-between text-[10.5px]">
                        <span class="text-slate-600 font-semibold">ระยะทางจากร้าน (เส้นตรง GPS)</span>
                        <span id="pin-distance-fee-text" class="font-bold text-slate-950">-</span>
                    </div>
                </div>

                <div id="pin-extra-note-wrap">
                    <label for="pin-address-input" class="text-[10.5px] font-bold text-slate-700 block mb-1">รายละเอียดเพิ่มเติมสำหรับไรเดอร์ (ไม่บังคับ)</label>
                    <textarea id="pin-address-input" rows="2" placeholder="ระบุจุดสังเกต เช่น หอพักไหน ชั้นไหน ห้องอะไร ซอยอะไร สีรั้ว..."
                              class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white text-xs focus:outline-none focus:border-slate-950"></textarea>
                </div>

                <button type="button" id="btn-confirm-pin-modal" onclick="confirmDeliveryPin()"
                        class="w-full py-3 rounded-2xl bg-slate-950 hover:bg-slate-800 text-white text-xs font-black tracking-wide cursor-pointer">
                    ยืนยันตำแหน่งจัดส่งนี้
                </button>
            </div>
        </div>
    </div>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>

    <!-- ========================================================================= -->
    <!-- 11.5 PROMPTPAY QR SCAN MODAL (LOCKED EXACT AMOUNT)                        -->
    <!-- ========================================================================= -->
    <div id="promptpay-scan-modal" class="hidden fixed inset-0 z-[60] bg-black/75 backdrop-blur-2xs overflow-y-auto p-3 sm:p-4 flex items-start sm:items-center justify-center">
        <div class="bg-white w-full max-w-[332px] my-auto max-h-[90dvh] flex flex-col rounded-[22px] overflow-hidden shadow-2xl border border-slate-100">
            <!-- Header -->
            <div class="shrink-0 bg-gradient-to-r from-[#0F2C59] to-[#1B498A] px-3.5 py-2.5 text-white flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <div class="w-7 h-7 rounded-lg bg-white/15 flex items-center justify-center">
                        <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 3h6v6H3V3zm12 0h6v6h-6V3zM3 15h6v6H3v-6zm12 0h2v2h-2v-2zm4 0h2v2h-2v-2zm-4 4h2v2h-2v-2zm4 0h2v2h-2v-2z" />
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-[13px] font-black tracking-tight leading-tight">สแกนจ่าย PromptPay</h3>
                        <p class="text-[10px] text-sky-100">ออเดอร์: <span id="qr-header-order-no" class="font-mono font-bold text-white">-</span></p>
                    </div>
                </div>
                <button type="button" onclick="closePromptPayScanModal()" class="w-6 h-6 rounded-full bg-white/15 hover:bg-white/25 text-white flex items-center justify-center text-[11px] cursor-pointer">✕</button>
            </div>

            <div class="flex-1 overflow-y-auto overscroll-contain p-3 space-y-2.5">
                <!-- แถบสรุปราคา (Price Summary Bar) -->
                <div class="bg-slate-50 border border-slate-200/80 rounded-[14px] p-2.5 space-y-1 text-[11px] text-[#596272]">
                    <div class="flex justify-between">
                        <span>รายการที่สั่ง (<span id="qr-summary-sticks">0</span> {{ $ctx['unit'] }})</span>
                        <span class="font-bold text-[#101114]" id="qr-summary-subtotal">฿0</span>
                    </div>
                    <div class="flex justify-between {{ $accentPriceCls }}">
                        <span>ส่วนลดคูปอง</span>
                        <span class="font-bold" id="qr-summary-discount">-฿0</span>
                    </div>
                    <div class="flex justify-between">
                        <span>ค่าจัดส่ง (<span id="qr-summary-method">สั่งเดลิเวอรี่</span>)</span>
                        <span class="font-bold text-[#101114]" id="qr-summary-shipping">ฟรี</span>
                    </div>
                    <div class="flex justify-between items-center pt-1 mt-1 border-t border-slate-200">
                        <span class="font-extrabold text-[#101114] text-xs">ยอดชำระสุทธิ</span>
                        <span class="text-lg font-black {{ $accentPriceCls }} font-mono" id="qr-summary-grand-total">฿0</span>
                    </div>
                </div>

                <!-- QR Code Box -->
                <div class="bg-white border-2 border-sky-100 rounded-[14px] p-2.5 text-center shadow-xs">
                    <div class="w-44 h-44 mx-auto bg-white p-1.5 rounded-xl border border-slate-200 flex items-center justify-center">
                        <img id="online-promptpay-qr-img" src="" alt="PromptPay QR Code" class="w-full h-full object-contain rounded-lg">
                    </div>
                    <div class="mt-2 text-[11px] text-slate-600">
                        <div id="qr-store-name" class="font-bold text-slate-800">{{ $promptPaySettings['store_name'] ?? $ctx['name'] }}</div>
                        บัญชี: <strong id="qr-account-no" class="text-slate-900 font-mono">{{ $promptPaySettings['account_no'] ?? '098-1-53225-2 (กสิกรไทย)' }}</strong>
                        <span class="block text-[10px] text-slate-500 mt-0.5">ชื่อบัญชี: <span id="qr-account-name">{{ $promptPaySettings['account_name'] ?? $ctx['short_name'] }}</span></span>
                    </div>
                    <p id="qr-receipt-note" class="text-[9.5px] text-slate-400 mt-0.5">{{ $promptPaySettings['receipt_note'] ?? 'สแกนได้ทุกแอปธนาคารไทย ยอดเงินจะขึ้นตรงอัตโนมัติ' }}</p>
                </div>

                <!-- Actions -->
                <div class="space-y-1.5 pt-0.5">
                    <button type="button" id="btn-qr-confirm-paid" onclick="confirmPromptPayAndSubmit()"
                            class="w-full py-2.5 rounded-full {{ $btnBrandGrad }} text-white font-bold text-[13px] shadow-md flex items-center justify-center gap-2 cursor-pointer active:scale-[0.99] transition-transform">
                        <span id="qr-confirm-btn-text">โอนเงินเรียบร้อย • ยืนยันออร์เดอร์</span>
                        <span id="qr-confirm-btn-spinner" class="hidden animate-spin">⏳</span>
                    </button>
                    <button type="button" onclick="closePromptPayScanModal()"
                            class="w-full py-1.5 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-[11px] cursor-pointer transition-colors">
                        กลับไปแก้ไขข้อมูล
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- 11.7 PAYMENT VERIFICATION MODAL (รอตรวจยอดเงิน -> ยืนยันยอดครบ)         -->
    <!-- ========================================================================= -->
    <div id="payment-verifying-modal" class="hidden fixed inset-0 z-[70] bg-black/75 backdrop-blur-2xs flex items-center justify-center p-4">
        <div class="bg-white w-full max-w-[380px] rounded-[26px] p-6 text-center shadow-2xl border border-slate-100 space-y-4">
            <!-- State 1: Verifying -->
            <div id="verify-state-waiting" class="space-y-3">
                <div class="w-16 h-16 rounded-full bg-amber-50 border-2 border-amber-200 text-amber-600 flex items-center justify-center mx-auto">
                    <svg class="w-8 h-8 animate-spin" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v3a5 5 0 00-5 5H4z"></path>
                    </svg>
                </div>
                <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-slate-100 text-slate-700 font-mono text-[11px] font-bold">
                    <span>ออเดอร์ <span id="verify-order-no">-</span></span>
                    <span>•</span>
                    <span>คิว <span id="verify-queue-no" class="text-[#D90012]">-</span></span>
                </div>
                <h3 class="text-base font-black text-slate-900">โปรดรอตรวจสอบเพื่อการชำระเงินของท่าน</h3>
                <p class="text-xs text-slate-500 leading-relaxed">
                    ระบบกำลังตรวจสอบยอดเงินเข้าจริงและความครบถ้วนของยอด
                    <strong id="verify-expected-amount" class="text-[#D90012] font-mono">฿0.00</strong>
                </p>
                <div class="pt-1">
                    <button type="button" onclick="reopenQrFromVerifying()"
                            class="w-full py-2.5 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs cursor-pointer transition-colors">
                        กลับไปหน้า QR สแกนจ่าย
                    </button>
                </div>
            </div>

            <!-- State 2: Verified Full Amount -->
            <div id="verify-state-success" class="hidden space-y-3">
                <div class="w-16 h-16 rounded-full bg-emerald-100 border-2 border-emerald-300 text-emerald-600 flex items-center justify-center mx-auto text-3xl font-black animate-bounce">
                    ✓
                </div>
                <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 font-mono text-[11px] font-bold">
                    <span>รับยอดสำเร็จ</span>
                    <span>•</span>
                    <span id="verified-order-no">-</span>
                </div>
                <h3 class="text-base font-black text-emerald-700 leading-snug">
                    เราได้รับยอดครบเต็มจำนวนแล้ว <span id="verified-paid-amount" class="font-mono underline decoration-2">0.00</span> บาท
                </h3>
                <p class="text-sm font-bold text-slate-800">
                    โปรดรอสักครู่ ทีมงานกำลังทำออเดอร์ของคุณ
                </p>
                <p class="text-[11px] text-slate-400">กำลังพาไปยังหน้าสรุปคิว...</p>
            </div>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- 12. ORDER CONFIRMATION MODAL                                              -->
    <!-- ========================================================================= -->
    <div id="success-modal" class="hidden fixed inset-0 z-50 bg-black/70 backdrop-blur-2xs flex items-center justify-center p-4 overflow-y-auto">
        <div class="bg-white w-full max-w-[380px] max-h-[92vh] overflow-y-auto rounded-[26px] p-5 text-center shadow-2xl my-auto">
            <div class="w-14 h-14 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center text-2xl mx-auto mb-2.5 font-bold">✓</div>
            <h3 class="text-lg font-extrabold text-[#101114]">ส่งคำสั่งซื้อสำเร็จแล้ว!</h3>
            <p class="text-xs text-[#596272] mt-0.5">{{ $ctx['copy']['kitchen_sent'] }}</p>

            <div class="my-3.5 p-3.5 rounded-2xl bg-[#F7F8FA] border border-slate-200 space-y-2">
                <div class="text-[11px] text-[#596272]">หมายเลขคิวของคุณ</div>
                <div class="text-3xl font-black {{ $accentPriceCls }}" id="success-queue-tag">G01</div>
                <div class="rounded-xl bg-white border border-slate-200 px-3 py-2 flex items-center justify-between gap-2 text-left">
                    <div>
                        <div class="text-[9.5px] font-bold text-slate-500 leading-none">คิวรายวัน</div>
                        <div id="success-daily-queue" class="text-lg font-black font-mono text-slate-950 leading-none mt-1">#01</div>
                    </div>
                    <div class="text-right border-l border-slate-200 pl-3">
                        <div id="success-order-date" class="text-[10.5px] font-semibold text-slate-600 leading-none">-</div>
                        <div id="success-order-time" class="text-lg font-black font-mono text-slate-950 leading-none mt-1">-</div>
                    </div>
                </div>
                <div class="text-[11px] text-[#374151]">เลขที่ออร์เดอร์: <span id="success-order-no" class="font-bold font-mono"></span></div>
            </div>

            <!-- Store Pickup Map Card (shown automatically after "รับที่ร้าน" orders) -->
            <div id="success-pickup-store-map-card" class="hidden my-3 text-left rounded-2xl border border-slate-200 bg-slate-50/90 p-3 space-y-2.5">
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-1.5 min-w-0">
                        <svg class="w-4 h-4 text-slate-900 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M3 9l1.5-5h15L21 9" />
                            <path d="M4 9v10a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9" />
                            <path d="M9 21v-6a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v6" />
                        </svg>
                        <span class="text-[11px] font-extrabold text-slate-950 truncate">แผนที่มารับที่ร้าน</span>
                    </div>
                    <span id="success-map-branch-badge" class="text-[9.5px] font-bold px-2 py-0.5 rounded-full bg-white border border-slate-200 text-slate-600 shrink-0">{{ $ctx['branch_count'] ?? 1 }} สาขา</span>
                </div>

                <!-- Pill Card matching Store Info design -->
                <div class="px-3 py-2.5 rounded-2xl bg-white border border-slate-200 shadow-2xs flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2 min-w-0">
                        <svg class="w-4.5 h-4.5 text-slate-900 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                            <circle cx="12" cy="11" r="3" />
                        </svg>
                        <div class="min-w-0">
                            <div id="success-map-address" class="text-[11px] font-bold text-slate-950 truncate">{{ $ctx['address'] }}</div>
                            <div id="success-map-coords" class="text-[9.5px] text-slate-500 font-mono truncate">{{ number_format((float) ($ctx['store_lat'] ?? 6.5986936), 6) }}, {{ number_format((float) ($ctx['store_lng'] ?? 101.3435207), 6) }}</div>
                        </div>
                    </div>
                    <button type="button" onclick="openStoreMapChooser()"
                            class="px-3 py-1.5 rounded-full bg-slate-950 hover:bg-slate-800 text-white text-[10px] font-bold cursor-pointer shrink-0">
                        เปิดแผนที่
                    </button>
                </div>

                <div class="text-[10px] text-slate-600 px-0.5 truncate" id="success-map-branch-name">{{ $ctx['branch_name'] ?? 'สาขาหลัก' }}</div>

                <!-- Save / Share / Copy Action Row (Monochrome Icons) -->
                <div class="grid grid-cols-3 gap-1.5">
                    <button type="button" onclick="saveStoreMapCard()"
                            class="py-2 px-1.5 rounded-xl bg-white hover:bg-slate-100 border border-slate-200 text-slate-900 text-[10px] font-bold flex flex-col items-center justify-center gap-1 cursor-pointer">
                        <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M12 3v12" />
                            <path d="M7 10l5 5 5-5" />
                            <path d="M5 21h14" />
                        </svg>
                        <span>บันทึกแมพ</span>
                    </button>
                    <button type="button" onclick="shareStoreMapLink()"
                            class="py-2 px-1.5 rounded-xl bg-white hover:bg-slate-100 border border-slate-200 text-slate-900 text-[10px] font-bold flex flex-col items-center justify-center gap-1 cursor-pointer">
                        <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M8.684 13.342C8.886 12.938 9 12.482 9 12c0-.482-.114-.938-.316-1.342m0 2.684a3 3 0 110-2.684m0 2.684l6.632 3.316m-6.632-6l6.632-3.316m0 0a3 3 0 105.367-2.684 3 3 0 00-5.367 2.684zm0 9.316a3 3 0 105.368 2.684 3 3 0 00-5.368-2.684z" />
                        </svg>
                        <span>แชร์แมพ</span>
                    </button>
                    <button type="button" onclick="copyStoreMapLink()"
                            class="py-2 px-1.5 rounded-xl bg-white hover:bg-slate-100 border border-slate-200 text-slate-900 text-[10px] font-bold flex flex-col items-center justify-center gap-1 cursor-pointer">
                        <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="9" y="9" width="11" height="11" rx="2" />
                            <path d="M5 15H4a2 2 0 01-2-2V4a2 2 0 012-2h9a2 2 0 012 2v1" />
                        </svg>
                        <span>คัดลอกลิงก์</span>
                    </button>
                </div>
            </div>

            <div class="space-y-2">
                <a id="success-track-link" href="#"
                   class="w-full block py-2.5 rounded-full {{ $btnBrandGrad }} text-white font-bold text-xs shadow-md">
                    ติดตามสถานะออเดอร์เรียลไทม์
                </a>
                <button type="button" onclick="resetAfterSuccess()"
                        class="w-full py-2 rounded-full bg-slate-100 text-[#374151] font-bold text-xs cursor-pointer">
                    กลับหน้าร้านค้า
                </button>
            </div>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- 13. REVIEWS, STORE INFO & PROMOTIONS MODALS                               -->
    <!-- ========================================================================= -->
    <div id="reviews-modal" class="hidden fixed inset-0 z-50 bg-black/60 flex items-center justify-center p-4">
        <div class="bg-white w-full max-w-[380px] rounded-[24px] p-4 shadow-2xl">
            <div class="flex items-center justify-between pb-2 border-b border-slate-100">
                <h3 class="text-sm font-bold text-[#101114]">รีวิวจากลูกค้า ({{ $ctx['short_name'] }})</h3>
                <button type="button" onclick="closeReviewsModal()" class="text-slate-400 cursor-pointer">✕</button>
            </div>
            <div class="py-3 text-center border-b border-slate-100">
                <div class="text-3xl font-black text-[#FFB800]">4.9 ★</div>
                <p class="text-[11px] text-[#596272] mt-0.5">{{ $ctx['copy']['reviews_subtitle'] }}</p>
            </div>
            <div class="py-2.5 space-y-2 text-xs">
                @foreach($ctx['copy']['sample_reviews'] as $sr)
                    <div class="p-2 rounded-xl bg-slate-50">
                        <div class="flex justify-between font-bold"><span>{{ $sr['name'] }}</span><span class="text-[#FFB800]">{{ $sr['stars'] }}</span></div>
                        <p class="text-[#596272] mt-0.5">{{ $sr['comment'] }}</p>
                    </div>
                @endforeach
            </div>
            <button type="button" onclick="closeReviewsModal()" class="w-full mt-2 py-2 rounded-xl bg-slate-100 text-xs font-bold cursor-pointer">ปิด</button>
        </div>
    </div>

    <div id="store-info-modal" class="hidden fixed inset-0 z-50 bg-black/60 backdrop-blur-[1px] flex items-center justify-center p-4" onclick="if(event.target===this) closeStoreInfoModal()">
        <div class="bg-white w-full max-w-[390px] rounded-[24px] p-4 shadow-2xl text-xs space-y-3">
            <!-- Header -->
            <div class="flex items-center justify-between gap-2 pb-2.5 border-b border-slate-100">
                <div class="flex items-center gap-2 min-w-0">
                    <div class="w-8 h-8 rounded-xl bg-slate-100 border border-slate-200 text-slate-900 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M3 9l1.5-5h15L21 9" />
                            <path d="M4 9v10a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9" />
                            <path d="M9 21v-6a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v6" />
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <h3 class="text-sm font-extrabold text-slate-950 truncate" id="info-modal-store-name">ข้อมูล {{ $ctx['name'] }}</h3>
                        <div class="text-[10px] font-semibold text-slate-500 flex items-center gap-1.5">
                            <span id="info-modal-branch-badge">{{ $ctx['branch_count'] ?? 1 }} สาขา</span>
                        </div>
                    </div>
                </div>
                <button type="button" onclick="closeStoreInfoModal()" class="w-7 h-7 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-600 flex items-center justify-center cursor-pointer shrink-0">✕</button>
            </div>

            <!-- Card 1: Branch Info -->
            <div class="rounded-2xl border border-slate-200 bg-slate-50/80 px-3 py-2.5 flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-xl bg-white border border-slate-200 text-slate-900 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M3 21h18" />
                        <path d="M5 21V7l7-4 7 4v14" />
                        <path d="M9 9h1m4 0h1m-6 4h1m4 0h1" />
                    </svg>
                </div>
                <div class="min-w-0 flex-1">
                    <div class="text-[10px] font-semibold text-slate-500">สาขาที่ให้บริการ (<span id="info-modal-branch-count-text">{{ $ctx['branch_count'] ?? 1 }}</span> สาขา)</div>
                    <div class="text-[11.5px] font-bold text-slate-950 truncate" id="info-modal-branch-name">{{ $ctx['branch_name'] ?? 'สาขาหลัก' }}</div>
                </div>
            </div>

            <!-- Card 2: Store Location Pill (Image 2 Style) -->
            <div class="px-3 py-2.5 rounded-2xl bg-white border border-slate-200 shadow-2xs flex items-center justify-between gap-2.5">
                <div class="flex items-center gap-2.5 min-w-0">
                    <svg class="w-4.5 h-4.5 text-slate-900 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                        <circle cx="12" cy="11" r="3" />
                    </svg>
                    <div class="min-w-0">
                        <div id="info-modal-address" class="text-[11px] font-bold text-slate-950 truncate">{{ $ctx['address'] }}</div>
                        <div id="info-modal-coords" class="text-[9.5px] text-slate-500 font-mono truncate">{{ number_format((float) ($ctx['store_lat'] ?? 6.5986936), 6) }}, {{ number_format((float) ($ctx['store_lng'] ?? 101.3435207), 6) }}</div>
                    </div>
                </div>
                <button type="button" onclick="openStoreMapChooser()"
                        class="px-3 py-1.5 rounded-full bg-slate-950 hover:bg-slate-800 text-white text-[10px] font-bold cursor-pointer shrink-0">
                    เปิดแผนที่
                </button>
            </div>

            <!-- Card 3: Operating Details (monochrome icons, cleanly divided) -->
            <div class="rounded-2xl border border-slate-200 bg-white divide-y divide-slate-100">
                <div class="px-3 py-2.5 flex items-center gap-2.5">
                    <svg class="w-4 h-4 text-slate-700 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="9" />
                        <path d="M12 7v5l3 2" />
                    </svg>
                    <div class="min-w-0 flex-1">
                        <div class="text-[10px] font-semibold text-slate-500">เวลาทำการ</div>
                        <div class="text-[11.5px] font-bold text-slate-900" id="info-modal-hours">{{ $ctx['hours'] }}</div>
                    </div>
                </div>

                <div class="px-3 py-2.5 flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <svg class="w-4 h-4 text-slate-700 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                        </svg>
                        <div class="min-w-0">
                            <div class="text-[10px] font-semibold text-slate-500">โทรติดต่อ</div>
                            <a id="info-modal-phone" href="tel:{{ preg_replace('/[^0-9+]/', '', $ctx['phone']) }}" class="text-[11.5px] font-bold text-slate-900 hover:underline">{{ $ctx['phone'] }}</a>
                        </div>
                    </div>
                    <a id="info-modal-phone-btn" href="tel:{{ preg_replace('/[^0-9+]/', '', $ctx['phone']) }}" class="px-2.5 py-1 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-800 text-[10px] font-bold shrink-0">โทรออก</a>
                </div>

                <div class="px-3 py-2.5 flex items-start gap-2.5">
                    <x-rider-icon class="w-6 h-6 rounded-full ring-1 ring-slate-200 shrink-0 mt-0.5" />
                    <div class="min-w-0 flex-1 space-y-1">
                        <div class="text-[10px] font-semibold text-slate-500">บริการจัดส่ง</div>
                        <div class="text-[11.5px] font-bold text-slate-900" id="info-modal-delivery-note">{{ $ctx['delivery_note'] ?? 'ส่งเร็วถึงที่ภายใน ~15–20 นาที' }}</div>
                        <div class="inline-flex items-center px-2 py-0.5 rounded-full bg-slate-100 border border-slate-200 text-[9.5px] font-semibold text-slate-700" id="info-modal-fee-summary">
                            {{ $ctx['delivery_fee_summary'] ?? 'ส่งฟรี 1 กม. แรก • เกิน กม.ละ ฿5' }}
                        </div>
                    </div>
                </div>
            </div>

            <!-- Footer Actions: Location Chooser + Close -->
            <div class="space-y-1.5 pt-0.5">
                <button type="button" onclick="openStoreMapChooser()"
                        class="w-full py-2.5 rounded-2xl bg-slate-950 hover:bg-slate-800 text-white text-xs font-extrabold flex items-center justify-center gap-1.5 cursor-pointer shadow-xs">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                        <circle cx="12" cy="11" r="3" />
                    </svg>
                    <span>โลเคชั่นร้าน / นำทาง</span>
                </button>
                <button type="button" onclick="closeStoreInfoModal()" class="w-full py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold cursor-pointer">ปิด</button>
            </div>
        </div>
    </div>

    <!-- Store Map App Chooser Popup (Google Maps vs Apple Maps) -->
    <div id="store-map-chooser-modal" class="hidden fixed inset-0 z-[75] bg-black/65 backdrop-blur-[1px] flex items-center justify-center p-4" onclick="if(event.target===this) closeStoreMapChooser()">
        <div class="bg-white w-full max-w-[330px] rounded-[24px] p-4 shadow-2xl space-y-3 text-xs">
            <div class="flex items-center justify-between pb-2 border-b border-slate-100">
                <div>
                    <h4 class="text-sm font-extrabold text-slate-950">เลือกแอปแผนที่</h4>
                    <p class="text-[10px] text-slate-500 font-mono" id="map-chooser-coords">{{ number_format((float) ($ctx['store_lat'] ?? 6.5986936), 6) }}, {{ number_format((float) ($ctx['store_lng'] ?? 101.3435207), 6) }}</p>
                </div>
                <button type="button" onclick="closeStoreMapChooser()" class="w-7 h-7 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-600 flex items-center justify-center cursor-pointer">✕</button>
            </div>
            <div class="space-y-2">
                <a id="map-chooser-google" href="{{ $ctx['map_url'] ?? 'https://www.google.com/maps' }}" target="_blank" rel="noopener noreferrer"
                   onclick="closeStoreMapChooser()"
                   class="w-full px-3.5 py-3 rounded-2xl border border-slate-200 hover:border-slate-900 bg-white hover:bg-slate-50 flex items-center justify-between gap-3 transition">
                    <div class="flex items-center gap-2.5">
                        <svg class="w-6 h-6 shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                            <path fill="#EA4335" d="M12 2C8.13 2 5 5.13 5 9c0 1.74.5 3.37 1.41 4.84L12 10l5.59-3.84C16.45 3.69 14.37 2 12 2z"/>
                            <path fill="#FBBC04" d="M5.41 13.84A7 7 0 0 0 5 9c0 2.9 1.65 5.36 4.02 7.82L12 10z"/>
                            <path fill="#34A853" d="M12 22s7-6.25 7-13c0-.99-.18-1.94-.5-2.82L9.02 16.82C10.58 18.42 12 20.1 12 22z"/>
                            <path fill="#4285F4" d="M12 6.5a2.5 2.5 0 1 1 0 5 2.5 2.5 0 0 1 0-5z"/>
                            <circle cx="12" cy="9" r="2.1" fill="#ffffff"/>
                        </svg>
                        <div>
                            <div class="font-extrabold text-slate-950 text-xs">Google Maps</div>
                            <div class="text-[10px] text-slate-500">เปิดลิงก์ร้าน / นำทางผ่าน Google Maps</div>
                        </div>
                    </div>
                    <span class="text-slate-400 text-sm">›</span>
                </a>
                <a id="map-chooser-apple" href="https://maps.apple.com/?ll={{ $ctx['store_lat'] ?? 6.5986936 }},{{ $ctx['store_lng'] ?? 101.3435207 }}&q={{ urlencode($ctx['name'] ?? 'TRUST.') }}" target="_blank" rel="noopener noreferrer"
                   onclick="closeStoreMapChooser()"
                   class="w-full px-3.5 py-3 rounded-2xl border border-slate-200 hover:border-slate-900 bg-white hover:bg-slate-50 flex items-center justify-between gap-3 transition">
                    <div class="flex items-center gap-2.5">
                        <svg class="w-6 h-6 shrink-0 rounded-[6px]" viewBox="0 0 24 24" aria-hidden="true">
                            <rect width="24" height="24" rx="5.5" fill="#F1F5F9"/>
                            <path d="M0 15h24v9H0z" fill="#86EFAC" opacity="0.75"/>
                            <path d="M0 6h24v4H0z" fill="#E2E8F0"/>
                            <path d="M10 0h4v24h-4z" fill="#FDE047"/>
                            <circle cx="12" cy="12" r="6" fill="#0A84FF" stroke="#ffffff" stroke-width="1.5"/>
                            <path d="M12 8.2l2.6 6.2L12 13.1l-2.6 1.3z" fill="#ffffff"/>
                        </svg>
                        <div>
                            <div class="font-extrabold text-slate-950 text-xs">Apple Maps</div>
                            <div class="text-[10px] text-slate-500">เปิดนำทางสำหรับ iPhone / iPad / Mac</div>
                        </div>
                    </div>
                    <span class="text-slate-400 text-sm">›</span>
                </a>
                <div class="grid grid-cols-3 gap-1.5 pt-1">
                    <button type="button" onclick="saveStoreMapCard()"
                            class="py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-900 text-[10.5px] font-bold cursor-pointer">
                        บันทึกแมพ
                    </button>
                    <button type="button" onclick="shareStoreMapLink()"
                            class="py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-900 text-[10.5px] font-bold cursor-pointer">
                        แชร์ลิงก์
                    </button>
                    <button type="button" onclick="copyStoreMapLink()"
                            class="py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-900 text-[10.5px] font-bold cursor-pointer">
                        คัดลอก
                    </button>
                </div>
                <button type="button" onclick="copyStoreMapCoords()"
                        class="w-full py-1.5 rounded-xl bg-slate-50 hover:bg-slate-100 border border-slate-200 text-slate-600 text-[10px] font-semibold cursor-pointer">
                    คัดลอกพิกัด (Lat, Lng)
                </button>
            </div>
            <button type="button" onclick="closeStoreMapChooser()" class="w-full py-2 rounded-xl border border-slate-200 text-slate-600 text-xs font-bold cursor-pointer">ยกเลิก</button>
        </div>
    </div>

    <!-- Saved Map Bill & QR Code Preview Modal -->
    <div id="saved-map-bill-preview-modal"
         class="hidden fixed inset-0 z-[120] bg-slate-950/80 backdrop-blur-[2px] flex items-center justify-center p-3 sm:p-4"
         onclick="if(event.target===this) closeSavedMapBillPreview()">
        <div class="bg-white w-full max-w-[430px] max-h-[92vh] rounded-[26px] shadow-2xl border border-slate-200 overflow-hidden flex flex-col">
            <div class="px-4 py-3 bg-slate-950 text-white flex items-center justify-between gap-2 shrink-0">
                <div class="flex items-center gap-2 min-w-0">
                    <svg class="w-4 h-4 text-white shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18M9 21V9"/></svg>
                    <h3 class="text-sm font-extrabold truncate">บิล &amp; QR Code แผนที่นำทาง</h3>
                </div>
                <button type="button" onclick="closeSavedMapBillPreview()"
                        class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center cursor-pointer shrink-0"
                        aria-label="ปิดตัวอย่าง">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M18 6L6 18M6 6l12 12"/></svg>
                </button>
            </div>
            <div class="flex-1 overflow-y-auto p-3 sm:p-4 bg-slate-100">
                <img id="saved-map-bill-preview-img"
                     src=""
                     alt="ตัวอย่างบิลและ QR Code แผนที่นำทาง"
                     class="w-full h-auto max-w-full object-contain rounded-2xl shadow-lg border border-slate-200 bg-white block mx-auto">
                <p class="text-[10.5px] text-slate-500 text-center mt-2">กดปุ่ม &ldquo;บันทึก&rdquo; ด้านล่างเพื่อดาวน์โหลดไฟล์ JPG หรือกดค้างที่ภาพเพื่อบันทึกบนมือถือ</p>
            </div>
            <div class="px-4 py-3 bg-white border-t border-slate-200 flex items-center gap-2 shrink-0">
                <button type="button" onclick="closeSavedMapBillPreview()"
                        class="px-4 py-2.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold cursor-pointer">
                    ปิด
                </button>
                <button type="button" id="btn-download-saved-map-bill" onclick="downloadSavedMapBillPng()"
                        class="flex-1 py-2.5 px-4 rounded-xl bg-slate-950 hover:bg-slate-800 text-white text-xs font-extrabold flex items-center justify-center gap-2 shadow-sm cursor-pointer">
                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v12m0 0l-4-4m4 4l4-4M4 17v2a2 2 0 002 2h12a2 2 0 002-2v-2"/></svg>
                    <span>บันทึก</span>
                </button>
            </div>
        </div>
    </div>

    <!-- Admin Store Settings & Distance-Based Delivery Fee Modal -->
    @if(auth()->check() || request()->has('admin'))
    <div id="store-settings-modal" class="hidden fixed inset-0 z-[65] bg-black/70 backdrop-blur-[1px] overflow-y-auto p-3 sm:p-4 flex items-start sm:items-center justify-center" onclick="if(event.target===this) closeStoreSettingsModal()">
        <div class="bg-slate-50 w-full max-w-[440px] rounded-[26px] overflow-hidden shadow-2xl text-xs my-auto border border-slate-200/80">
            <div class="px-4 py-3.5 bg-slate-950 text-white flex items-center justify-between gap-2">
                <div class="flex items-center gap-2.5 min-w-0">
                    <div class="w-8 h-8 rounded-xl bg-white/10 border border-white/15 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M3 9l1.5-5h15L21 9" />
                            <path d="M4 9v10a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9" />
                            <path d="M9 21v-6a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v6" />
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <h3 class="text-sm font-extrabold tracking-tight truncate">ตั้งค่าร้าน &amp; ค่าส่งตามระยะทาง</h3>
                        <p class="text-[10px] text-slate-300 truncate">ซิงค์หน้าร้าน, Checkout และ Rider Hub ทันที</p>
                    </div>
                </div>
                <button type="button" onclick="closeStoreSettingsModal()" class="w-7 h-7 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center cursor-pointer shrink-0">✕</button>
            </div>

            <div class="p-3.5 space-y-3 max-h-[75vh] overflow-y-auto">
                <!-- Card 1: Store & Branch -->
                <div class="bg-white rounded-2xl border border-slate-200/90 shadow-2xs p-3.5 space-y-2.5">
                    <div class="flex items-center gap-2 pb-2 border-b border-slate-100">
                        <div class="w-7 h-7 rounded-xl bg-slate-100 border border-slate-200 text-slate-900 flex items-center justify-center shrink-0">
                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M3 21h18" />
                                <path d="M5 21V7l7-4 7 4v14" />
                                <path d="M9 9h1m4 0h1m-6 4h1m4 0h1" />
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <div class="text-[11.5px] font-extrabold text-slate-950">ข้อมูลร้าน &amp; สาขา</div>
                            <div class="text-[9.5px] text-slate-500">แสดงในหน้าข้อมูลร้านและติดตามออร์เดอร์</div>
                        </div>
                    </div>
                    <div class="space-y-2">
                        <div>
                            <label class="text-[10px] font-bold text-slate-600 block mb-0.5">ชื่อร้าน</label>
                            <input type="text" id="ss-store-name" value="{{ $ctx['name'] }}" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white text-xs text-slate-900 focus:outline-none focus:border-slate-950 transition">
                        </div>
                        <div class="grid grid-cols-3 gap-2">
                            <div class="col-span-2">
                                <label class="text-[10px] font-bold text-slate-600 block mb-0.5">ชื่อสาขา</label>
                                <input type="text" id="ss-branch-name" value="{{ $ctx['branch_name'] ?? 'สาขาหลัก' }}" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white text-xs text-slate-900 focus:outline-none focus:border-slate-950 transition">
                            </div>
                            <div>
                                <label class="text-[10px] font-bold text-slate-600 block mb-0.5">จำนวนสาขา</label>
                                <input type="number" min="1" max="500" id="ss-branch-count" value="{{ $ctx['branch_count'] ?? 1 }}" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white text-xs font-bold text-slate-900 focus:outline-none focus:border-slate-950 transition">
                            </div>
                        </div>
                        <div>
                            <label class="text-[10px] font-bold text-slate-600 block mb-0.5">ที่ตั้งร้าน</label>
                            <textarea id="ss-address" rows="2" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white text-xs text-slate-900 focus:outline-none focus:border-slate-950 transition">{{ $ctx['address'] }}</textarea>
                        </div>
                    </div>
                </div>

                <!-- Card 2: Operating Hours & Contact -->
                <div class="bg-white rounded-2xl border border-slate-200/90 shadow-2xs p-3.5 space-y-2.5">
                    <div class="flex items-center gap-2 pb-2 border-b border-slate-100">
                        <div class="w-7 h-7 rounded-xl bg-slate-100 border border-slate-200 text-slate-900 flex items-center justify-center shrink-0">
                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="12" cy="12" r="9" />
                                <path d="M12 7v5l3 2" />
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <div class="text-[11.5px] font-extrabold text-slate-950">เวลาทำการ &amp; ติดต่อ</div>
                            <div class="text-[9.5px] text-slate-500">รายละเอียดการให้บริการสำหรับลูกค้า</div>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="text-[10px] font-bold text-slate-600 flex items-center gap-1 mb-0.5">
                                <svg class="w-3 h-3 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                                <span>เวลาทำการ</span>
                            </label>
                            <input type="text" id="ss-hours" value="{{ $ctx['hours'] }}" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white text-xs text-slate-900 focus:outline-none focus:border-slate-950 transition">
                        </div>
                        <div>
                            <label class="text-[10px] font-bold text-slate-600 flex items-center gap-1 mb-0.5">
                                <svg class="w-3 h-3 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                                <span>โทรติดต่อ</span>
                            </label>
                            <input type="text" id="ss-phone" value="{{ $ctx['phone'] }}" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white text-xs text-slate-900 focus:outline-none focus:border-slate-950 transition">
                        </div>
                    </div>
                    <div>
                        <label class="text-[10px] font-bold text-slate-600 flex items-center gap-1 mb-0.5">
                            <x-rider-icon class="w-4 h-4 rounded-full ring-1 ring-slate-200 shrink-0" />
                            <span>ข้อความบริการจัดส่ง</span>
                        </label>
                        <input type="text" id="ss-delivery-note" value="{{ $ctx['delivery_note'] ?? 'ส่งเร็วถึงที่ภายใน ~15–20 นาที' }}" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white text-xs text-slate-900 focus:outline-none focus:border-slate-950 transition">
                    </div>
                </div>

                <!-- Card 3: Store Pin Picker (Customer-style Pill Bar — No raw URL pasting!) -->
                <div class="bg-white rounded-2xl border border-slate-200/90 shadow-2xs p-3.5 space-y-2.5">
                    <div class="flex items-center gap-2 pb-2 border-b border-slate-100">
                        <div class="w-7 h-7 rounded-xl bg-slate-100 border border-slate-200 text-slate-900 flex items-center justify-center shrink-0">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                <circle cx="12" cy="11" r="3" />
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <div class="text-[11.5px] font-extrabold text-slate-950">พิกัดร้าน (จุดเริ่มต้นเดลิเวอรี่)</div>
                            <div class="text-[9.5px] text-slate-500">ปักหมุดบนแผนที่เพื่อคำนวณระยะทางและนำทางไรเดอร์</div>
                        </div>
                    </div>

                    <div id="ss-pin-bar" class="px-3 py-2.5 rounded-2xl bg-slate-50/80 border border-slate-200 flex items-center justify-between gap-2.5">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <div class="w-8 h-8 rounded-full bg-white border border-slate-200 text-slate-950 flex items-center justify-center shrink-0 shadow-2xs">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                    <circle cx="12" cy="11" r="3" />
                                </svg>
                            </div>
                            <div class="min-w-0">
                                <div id="ss-pin-title" class="text-[11px] font-bold text-slate-950 truncate">{{ $ctx['address'] }}</div>
                                <div id="ss-pin-coords" class="text-[10px] text-slate-500 font-mono truncate">{{ number_format((float) ($ctx['store_lat'] ?? 6.5986936), 6) }}, {{ number_format((float) ($ctx['store_lng'] ?? 101.3435207), 6) }}</div>
                            </div>
                        </div>
                        <button type="button" onclick="openStoreOriginPinPicker()"
                                class="px-3.5 py-1.5 rounded-full bg-slate-950 hover:bg-slate-800 text-white text-[10.5px] font-bold cursor-pointer shrink-0 shadow-2xs">
                            ปักหมุด
                        </button>
                    </div>

                    <input type="hidden" id="ss-map-url" value="{{ $ctx['map_url'] ?? '' }}">
                    <input type="hidden" id="ss-lat" value="{{ $ctx['store_lat'] ?? 6.5986936 }}">
                    <input type="hidden" id="ss-lng" value="{{ $ctx['store_lng'] ?? 101.3435207 }}">

                    <div class="grid grid-cols-2 gap-2">
                        <button type="button" onclick="useGpsForStoreOrigin()"
                                class="py-2 px-2.5 rounded-xl bg-white hover:bg-slate-100 border border-slate-200 text-slate-900 font-bold text-[10.5px] flex items-center justify-center gap-1.5 cursor-pointer">
                            <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="12" cy="12" r="3" />
                                <path d="M12 2v3m0 14v3M2 12h3m14 0h3" />
                            </svg>
                            <span>ใช้ GPS ปัจจุบัน</span>
                        </button>
                        <button type="button" onclick="previewStoreSettingsPin()"
                                class="py-2 px-2.5 rounded-xl bg-white hover:bg-slate-100 border border-slate-200 text-slate-900 font-bold text-[10.5px] flex items-center justify-center gap-1.5 cursor-pointer">
                            <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7" />
                            </svg>
                            <span>เปิดดูบนแผนที่</span>
                        </button>
                    </div>
                </div>

                <!-- Card 4: Distance Delivery Fee Rules -->
                <div class="bg-white rounded-2xl border border-slate-200/90 shadow-2xs p-3.5 space-y-2.5">
                    <div class="flex items-center justify-between gap-2 pb-2 border-b border-slate-100">
                        <div class="flex items-center gap-2 min-w-0">
                            <div class="w-7 h-7 rounded-full bg-slate-950 ring-1 ring-slate-200 flex items-center justify-center shrink-0 overflow-hidden">
                                <x-rider-icon class="w-full h-full" />
                            </div>
                            <div class="min-w-0">
                                <div class="text-[11.5px] font-extrabold text-slate-950">ค่าจัดส่งตามระยะทาง</div>
                                <div class="text-[9.5px] text-slate-500">คิดจากหมุดร้าน → หมุดลูกค้าอัตโนมัติ</div>
                            </div>
                        </div>
                        <label class="inline-flex items-center gap-1.5 cursor-pointer shrink-0">
                            <input type="checkbox" id="ss-deliv-enabled" class="sr-only peer" {{ !empty($ctx['delivery_config']['enabled']) ? 'checked' : '' }} onchange="previewStoreFeeCalc()">
                            <div class="w-10 h-5.5 bg-slate-300 rounded-full relative peer-checked:bg-emerald-500 after:content-[''] after:absolute after:top-[3px] after:left-[3px] after:bg-white after:w-4 after:h-4 after:rounded-full after:transition-all peer-checked:after:translate-x-[18px]"></div>
                        </label>
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="text-[10px] font-bold text-slate-600 block mb-0.5">ส่งฟรี (กม. แรก)</label>
                            <input type="number" min="0" step="0.1" id="ss-free-km" value="{{ $ctx['delivery_config']['free_km'] ?? 1 }}" oninput="previewStoreFeeCalc()" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white text-xs font-bold text-slate-900 focus:outline-none focus:border-slate-950 transition">
                        </div>
                        <div>
                            <label class="text-[10px] font-bold text-slate-600 block mb-0.5">ค่าส่ง กม.ละ (บาท)</label>
                            <input type="number" min="0" step="1" id="ss-rate-per-km" value="{{ $ctx['delivery_config']['rate_per_km'] ?? 5 }}" oninput="previewStoreFeeCalc()" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white text-xs font-bold text-slate-900 focus:outline-none focus:border-slate-950 transition">
                        </div>
                        <div>
                            <label class="text-[10px] font-bold text-slate-600 block mb-0.5">ค่าบริการเริ่มต้น (บาท)</label>
                            <input type="number" min="0" step="1" id="ss-base-fee" value="{{ $ctx['delivery_config']['base_fee'] ?? 0 }}" oninput="previewStoreFeeCalc()" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white text-xs font-bold text-slate-900 focus:outline-none focus:border-slate-950 transition">
                        </div>
                        <div>
                            <label class="text-[10px] font-bold text-slate-600 block mb-0.5">ระยะส่งสูงสุด (0 = ไม่จำกัด)</label>
                            <input type="number" min="0" step="0.5" id="ss-max-km" value="{{ $ctx['delivery_config']['max_km'] ?? 0 }}" oninput="previewStoreFeeCalc()" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white text-xs font-bold text-slate-900 focus:outline-none focus:border-slate-950 transition">
                        </div>
                    </div>

                    <div>
                        <label class="text-[10px] font-bold text-slate-600 block mb-0.5">วิธีปัดระยะทาง</label>
                        <select id="ss-rounding-mode" onchange="previewStoreFeeCalc()" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white text-xs text-slate-900 focus:outline-none focus:border-slate-950 transition">
                            <option value="ceil" {{ ($ctx['delivery_config']['rounding_mode'] ?? 'ceil') === 'ceil' ? 'selected' : '' }}>ปัดขึ้นเต็ม กม. (เช่น 1.3 กม. คิดเป็นเกิน 1 กม.)</option>
                            <option value="exact" {{ ($ctx['delivery_config']['rounding_mode'] ?? 'ceil') === 'exact' ? 'selected' : '' }}>คำนวณตามระยะจริง</option>
                        </select>
                    </div>

                    <!-- Dynamic Tiers (e.g. 1–3 km = 5 THB/km, >3 km = 10 THB/km) -->
                    <div class="rounded-2xl border border-slate-200 bg-slate-50/90 p-2.5 space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-1.5 min-w-0">
                                <svg class="w-3.5 h-3.5 text-slate-700 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M4 18h4v-4h4v-4h4V6h4" />
                                </svg>
                                <div class="min-w-0">
                                    <div class="text-[10.5px] font-bold text-slate-900">เรทขั้นบันได (เสริม)</div>
                                    <div class="text-[9.5px] text-slate-500 truncate">เช่น 1–3 กม. ฿5/กม. • &gt;3 กม. ฿10/กม.</div>
                                </div>
                            </div>
                            <button type="button" onclick="addDeliveryTierRow()" class="px-2.5 py-1 rounded-full bg-slate-950 hover:bg-slate-800 text-white text-[10px] font-bold cursor-pointer shrink-0">+ เพิ่มช่วง</button>
                        </div>
                        <div id="ss-tiers-list" class="space-y-1.5"></div>
                    </div>

                    <!-- Live Distance Fee Test Calculator -->
                    <div class="rounded-2xl bg-slate-950 text-white px-3.5 py-2.5 flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2 min-w-0">
                            <svg class="w-4 h-4 text-slate-300 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="4" y="2" width="16" height="20" rx="2" />
                                <line x1="8" y1="6" x2="16" y2="6" />
                                <path d="M8 10h.01M12 10h.01M16 10h.01M8 14h.01M12 14h.01M16 14h.01M8 18h.01M12 18h4" />
                            </svg>
                            <span class="text-[10.5px] font-bold text-slate-200 whitespace-nowrap">ทดลองระยะ</span>
                            <input type="number" min="0" step="0.1" id="ss-test-km" value="2.5" oninput="previewStoreFeeCalc()" class="w-16 px-2 py-1 rounded-lg bg-white text-slate-950 text-center font-extrabold text-xs">
                            <span class="text-[10.5px] text-slate-300">กม.</span>
                        </div>
                        <div class="text-right shrink-0">
                            <div class="text-[9.5px] text-slate-400">ค่าส่งที่ได้</div>
                            <div id="ss-test-fee-result" class="text-sm font-black text-white">฿10</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="px-4 py-3 bg-white border-t border-slate-200 flex items-center gap-2">
                <button type="button" onclick="closeStoreSettingsModal()" class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs cursor-pointer">ยกเลิก</button>
                <button type="button" id="btn-save-store-settings" onclick="saveStoreSettings()" class="flex-1 py-2.5 rounded-xl bg-slate-950 hover:bg-slate-800 text-white font-extrabold text-xs cursor-pointer shadow-xs">บันทึกการตั้งค่า</button>
            </div>
        </div>
    </div>
    @endif

    @if(auth()->check() || request()->has('admin'))
    <!-- Admin Promotion Manager Modal -->
    <div id="promo-manager-modal" class="hidden fixed inset-0 z-[72] bg-slate-950/75 backdrop-blur-[2px] flex items-center justify-center p-2.5 sm:p-4" onclick="if(event.target===this) closePromoManagerModal()">
        <div class="bg-slate-50 w-full max-w-[440px] rounded-[26px] shadow-2xl overflow-hidden text-xs border border-slate-200 flex flex-col max-h-[92vh]">
            <!-- Header -->
            <div class="px-4 py-3.5 bg-slate-950 text-white flex items-center justify-between gap-3 shrink-0">
                <div class="flex items-center gap-2.5 min-w-0">
                    <div class="w-8 h-8 rounded-xl bg-white/10 border border-white/15 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="9"/>
                            <path d="M12 8v8M8 12h8"/>
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <h3 class="text-[13.5px] font-extrabold leading-tight truncate">จัดการโปรโมชั่น &amp; ป๊อปอัป</h3>
                        <p class="text-[10px] text-slate-300 truncate">ส่วนลด ฿/% • เมนูที่ร่วมรายการ • โปสเตอร์ ≤ 1 MB</p>
                    </div>
                </div>
                <button type="button" onclick="closePromoManagerModal()" class="w-7 h-7 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center cursor-pointer shrink-0">✕</button>
            </div>

            <div class="p-3.5 space-y-3 overflow-y-auto flex-1">
                <!-- Card 1: Auto Popup Settings -->
                <div class="bg-white rounded-2xl border border-slate-200/90 shadow-2xs p-3.5 space-y-2.5">
                    <div class="flex items-center justify-between gap-2 pb-2 border-b border-slate-100">
                        <div class="flex items-center gap-2 min-w-0">
                            <div class="w-7 h-7 rounded-xl bg-slate-100 border border-slate-200 text-slate-900 flex items-center justify-center shrink-0">
                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/>
                                    <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
                                </svg>
                            </div>
                            <div class="min-w-0">
                                <div class="text-[11.5px] font-extrabold text-slate-950">ป๊อปอัปแจ้งเตือนลูกค้า</div>
                                <div class="text-[9.5px] text-slate-500">แสดงทุกหน้าลูกค้า (หน้าร้าน / แชท / แต้มสะสม)</div>
                            </div>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer shrink-0">
                            <input type="checkbox" id="pm-popup-enabled" class="sr-only peer" {{ !empty($promoConfig['popup_enabled']) ? 'checked' : '' }}>
                            <div class="w-10 h-5.5 bg-slate-300 rounded-full peer peer-checked:bg-slate-950 peer-checked:after:translate-x-[18px] after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-[18px] after:w-[18px] after:transition-all"></div>
                        </label>
                    </div>

                    <div class="space-y-2">
                        <!-- Switch 1: On App Open -->
                        <div class="px-2.5 py-2 rounded-xl bg-slate-50 border border-slate-200/80 flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <div class="text-[11px] font-bold text-slate-900">1. เด้งทันทีตอนเปิดแอพ</div>
                                <div class="text-[9.5px] text-slate-500">แสดงภาพโปสเตอร์พร้อมปุ่มปิดวงกลมด้านล่างสุด</div>
                            </div>
                            <label class="relative inline-flex items-center cursor-pointer shrink-0">
                                <input type="checkbox" id="pm-popup-on-open" class="sr-only peer" {{ !empty($promoConfig['popup_on_open']) ? 'checked' : '' }}>
                                <div class="w-9 h-5 bg-slate-300 rounded-full peer peer-checked:bg-emerald-500 peer-checked:after:translate-x-4 after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-4 after:w-4 after:transition-all"></div>
                            </label>
                        </div>

                        <!-- Switch 2: Repeat Interval -->
                        <div class="px-2.5 py-2 rounded-xl bg-slate-50 border border-slate-200/80 space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="text-[11px] font-bold text-slate-900">2. เด้งซ้ำตามเวลาที่ตั้ง</div>
                                    <div class="text-[9.5px] text-slate-500">เมื่อลูกค้าเปิดหน้าใดๆ ค้างอยู่จะแจ้งเตือนอัตโนมัติ</div>
                                </div>
                                <label class="relative inline-flex items-center cursor-pointer shrink-0">
                                    <input type="checkbox" id="pm-popup-interval-enabled" class="sr-only peer" {{ !empty($promoConfig['popup_interval_enabled']) ? 'checked' : '' }}>
                                    <div class="w-9 h-5 bg-slate-300 rounded-full peer peer-checked:bg-emerald-500 peer-checked:after:translate-x-4 after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-4 after:w-4 after:transition-all"></div>
                                </label>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="text-[10.5px] font-semibold text-slate-600 shrink-0">แสดงทุกๆ</span>
                                <input type="number" min="1" max="1440" id="pm-popup-interval-minutes" value="{{ (int) ($promoConfig['popup_interval_minutes'] ?? 5) }}" class="w-20 px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white text-xs font-extrabold text-center text-slate-950 focus:outline-none focus:border-slate-950">
                                <span class="text-[10.5px] font-semibold text-slate-600">นาที</span>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 pt-0.5">
                        <button type="button" onclick="savePromoPopupSettings()" id="btn-save-pm-popup" class="flex-1 py-2 rounded-xl bg-slate-950 hover:bg-slate-800 text-white text-[11px] font-extrabold cursor-pointer transition">
                            บันทึกตั้งค่าป๊อปอัป
                        </button>
                        <button type="button" onclick="previewPromoPopup()" class="px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 text-[11px] font-bold cursor-pointer transition shrink-0">
                            ดูตัวอย่าง
                        </button>
                    </div>
                </div>

                <!-- Card 2: Existing Promotions List -->
                <div class="bg-white rounded-2xl border border-slate-200/90 shadow-2xs p-3.5 space-y-2.5">
                    <div class="flex items-center justify-between gap-2 pb-2 border-b border-slate-100">
                        <div class="min-w-0">
                            <div class="text-[11.5px] font-extrabold text-slate-950">รายการโปรโมชั่นทั้งหมด</div>
                            <div class="text-[9.5px] text-slate-500">แตะเพื่อแก้ไข เปิด/ปิด หรือลบโปรโมชั่น</div>
                        </div>
                        <button type="button" onclick="startNewPromotionForm()" class="px-2.5 py-1.5 rounded-xl bg-slate-950 hover:bg-slate-800 text-white text-[10.5px] font-bold inline-flex items-center gap-1 cursor-pointer shrink-0">
                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 8v8M8 12h8"/></svg>
                            <span>สร้างใหม่</span>
                        </button>
                    </div>
                    <div id="pm-promo-list" class="space-y-2 max-h-[210px] overflow-y-auto pr-0.5"></div>
                </div>

                <!-- Card 3: Promotion Create / Edit Form -->
                <div id="pm-editor-card" class="bg-white rounded-2xl border border-slate-200/90 shadow-2xs p-3.5 space-y-3">
                    <div class="flex items-center justify-between gap-2 pb-2 border-b border-slate-100">
                        <div class="text-[11.5px] font-extrabold text-slate-950" id="pm-editor-title">สร้างโปรโมชั่นใหม่</div>
                        <button type="button" id="pm-btn-reset-editor" onclick="startNewPromotionForm()" class="text-[10px] font-bold text-slate-500 hover:text-slate-900 cursor-pointer">ล้างฟอร์ม</button>
                    </div>
                    <input type="hidden" id="pm-edit-id" value="">

                    <div class="space-y-2">
                        <div>
                            <label class="text-[10px] font-bold text-slate-600 block mb-0.5">ชื่อโปรโมชั่น *</label>
                            <input type="text" id="pm-title" maxlength="120" placeholder="เช่น โปรเปิดร้าน ลดแรง 20%" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white text-xs text-slate-900 focus:outline-none focus:border-slate-950">
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="text-[10px] font-bold text-slate-600 block mb-0.5">โค้ดส่วนลด (เว้นได้)</label>
                                <input type="text" id="pm-code" maxlength="40" placeholder="เช่น TRUST20" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white text-xs font-mono font-bold uppercase text-slate-900 focus:outline-none focus:border-slate-950">
                            </div>
                            <div>
                                <label class="text-[10px] font-bold text-slate-600 block mb-0.5">ยอดสั่งขั้นต่ำ (฿)</label>
                                <input type="number" min="0" step="1" id="pm-min-order" value="0" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white text-xs font-bold text-slate-900 focus:outline-none focus:border-slate-950">
                            </div>
                        </div>
                        <div>
                            <label class="text-[10px] font-bold text-slate-600 block mb-0.5">รายละเอียดสั้น</label>
                            <textarea id="pm-desc" rows="2" maxlength="400" placeholder="เงื่อนไขโปรโมชั่นที่ลูกค้าจะเห็นในป๊อปอัป" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white text-xs text-slate-900 focus:outline-none focus:border-slate-950"></textarea>
                        </div>
                    </div>

                    <!-- 1. Discount Type: Baht / Percent -->
                    <div class="space-y-2 pt-1 border-t border-slate-100">
                        <div class="text-[10.5px] font-extrabold text-slate-900">1. ประเภทส่วนลด</div>
                        <div class="grid grid-cols-2 gap-1.5 bg-slate-100 p-1 rounded-xl">
                            <button type="button" id="pm-type-baht" onclick="setPromoDiscountType('baht')" class="py-1.5 rounded-lg bg-slate-950 text-white text-[11px] font-bold cursor-pointer transition">ลดเป็นบาท (฿)</button>
                            <button type="button" id="pm-type-percent" onclick="setPromoDiscountType('percent')" class="py-1.5 rounded-lg text-slate-700 text-[11px] font-bold cursor-pointer transition">ลดเป็นเปอร์เซ็นต์ (%)</button>
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="text-[10px] font-bold text-slate-600 block mb-0.5" id="pm-discount-value-label">จำนวนเงินที่ลด (฿) *</label>
                                <input type="number" min="1" step="1" id="pm-discount-value" placeholder="เช่น 20" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white text-xs font-extrabold text-slate-900 focus:outline-none focus:border-slate-950">
                            </div>
                            <div id="pm-max-discount-wrap" class="hidden">
                                <label class="text-[10px] font-bold text-slate-600 block mb-0.5">ลดสูงสุดไม่เกิน (฿)</label>
                                <input type="number" min="0" step="1" id="pm-max-discount" placeholder="ไม่จำกัด" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white text-xs font-bold text-slate-900 focus:outline-none focus:border-slate-950">
                            </div>
                        </div>
                    </div>

                    <!-- 2. Eligible Menus -->
                    <div class="space-y-2 pt-1 border-t border-slate-100">
                        <div class="text-[10.5px] font-extrabold text-slate-900">2. เมนูที่ลดราคา</div>
                        <div class="grid grid-cols-2 gap-1.5 bg-slate-100 p-1 rounded-xl">
                            <button type="button" id="pm-scope-all" onclick="setPromoApplyScope('all')" class="py-1.5 rounded-lg bg-slate-950 text-white text-[11px] font-bold cursor-pointer transition">ทุกเมนูในร้าน</button>
                            <button type="button" id="pm-scope-selected" onclick="setPromoApplyScope('selected')" class="py-1.5 rounded-lg text-slate-700 text-[11px] font-bold cursor-pointer transition">เลือกเฉพาะเมนู</button>
                        </div>
                        <div id="pm-selected-menus-wrap" class="hidden space-y-2">
                            <div class="flex items-center gap-1.5">
                                <input type="text" id="pm-menu-search" oninput="renderPromoMenuChecklist()" placeholder="ค้นหาชื่อเมนู..." class="flex-1 px-2.5 py-1.5 rounded-lg border border-slate-200 bg-slate-50 text-[11px] focus:outline-none focus:border-slate-950">
                                <button type="button" onclick="toggleAllPromoMenus(true)" class="px-2 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-[10px] font-bold text-slate-700 cursor-pointer shrink-0">เลือกทั้งหมด</button>
                                <button type="button" onclick="toggleAllPromoMenus(false)" class="px-2 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-[10px] font-bold text-slate-500 cursor-pointer shrink-0">ล้าง</button>
                            </div>
                            <div class="text-[9.5px] text-slate-500" id="pm-selected-count-label">เลือกแล้ว 0 เมนู</div>
                            <div id="pm-menu-checklist" class="max-h-[160px] overflow-y-auto space-y-1 border border-slate-200 rounded-xl p-1.5 bg-slate-50/60"></div>
                        </div>
                    </div>

                    <!-- 3. Poster Upload (Any size -> auto-compressed <= 1 MB) -->
                    <div class="space-y-2 pt-1 border-t border-slate-100">
                        <div class="flex items-center justify-between gap-2">
                            <div class="text-[10.5px] font-extrabold text-slate-900">3. รูปโปสเตอร์โปรโมชั่น</div>
                            <span class="text-[9.5px] font-semibold text-slate-500">บีบอัดเหลือ ≤ 1 MB อัตโนมัติ</span>
                        </div>

                        <div class="flex items-center gap-2">
                            <label class="flex-1 py-2 px-3 rounded-xl border border-dashed border-slate-400 bg-slate-50 hover:bg-slate-100 text-slate-800 text-[11px] font-bold flex items-center justify-center gap-1.5 cursor-pointer transition">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                                <span>อัปโหลดรูปโปสเตอร์ (ไม่จำกัดขนาด)</span>
                                <input type="file" id="pm-poster-input" accept="image/*" class="hidden" onchange="handlePromoPosterSelected(this)">
                            </label>
                            <button type="button" id="pm-btn-remove-poster" onclick="removePromoPoster()" class="hidden px-2.5 py-2 rounded-xl bg-rose-50 border border-rose-200 text-rose-600 text-[10.5px] font-bold cursor-pointer shrink-0">ลบรูป</button>
                        </div>

                        <div id="pm-poster-status" class="hidden text-[10px] font-semibold text-emerald-700 bg-emerald-50 border border-emerald-200 px-2.5 py-1.5 rounded-lg"></div>
                        <div id="pm-poster-preview-wrap" class="hidden relative rounded-xl overflow-hidden border border-slate-200 bg-slate-950 cursor-zoom-in" onclick="previewEditorPosterFullscreen()">
                            <img id="pm-poster-preview-img" src="" alt="ตัวอย่างโปสเตอร์" class="w-full max-h-[200px] object-contain mx-auto">
                            <span class="absolute bottom-2 right-2 px-2 py-0.5 rounded-full bg-black/70 text-white text-[9.5px] font-semibold">แตะดูเต็มจอ / บันทึก</span>
                        </div>
                    </div>

                    <!-- Optional Date Window & Status Flags -->
                    <div class="space-y-2 pt-1 border-t border-slate-100">
                        <div class="text-[10.5px] font-extrabold text-slate-900">ระยะเวลา &amp; การแสดงผล</div>
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="text-[9.5px] font-bold text-slate-500 block mb-0.5">วันเริ่มต้น (เว้นได้)</label>
                                <input type="date" id="pm-start-date" class="w-full px-2.5 py-1.5 rounded-xl border border-slate-200 bg-slate-50 text-[11px] text-slate-900 focus:outline-none focus:border-slate-950">
                            </div>
                            <div>
                                <label class="text-[9.5px] font-bold text-slate-500 block mb-0.5">วันสิ้นสุด (เว้นได้)</label>
                                <input type="date" id="pm-end-date" class="w-full px-2.5 py-1.5 rounded-xl border border-slate-200 bg-slate-50 text-[11px] text-slate-900 focus:outline-none focus:border-slate-950">
                            </div>
                        </div>
                        <div class="flex items-center justify-between gap-2 px-2.5 py-1.5 rounded-xl bg-slate-50 border border-slate-200/80">
                            <span class="text-[10.5px] font-bold text-slate-800">เปิดใช้งานโปรโมชั่นนี้</span>
                            <label class="relative inline-flex items-center cursor-pointer shrink-0">
                                <input type="checkbox" id="pm-is-active" class="sr-only peer" checked>
                                <div class="w-9 h-5 bg-slate-300 rounded-full peer peer-checked:bg-emerald-500 peer-checked:after:translate-x-4 after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-4 after:w-4 after:transition-all"></div>
                            </label>
                        </div>
                        <div class="flex items-center justify-between gap-2 px-2.5 py-1.5 rounded-xl bg-slate-50 border border-slate-200/80">
                            <span class="text-[10.5px] font-bold text-slate-800">แสดงในป๊อปอัปแจ้งเตือนลูกค้า</span>
                            <label class="relative inline-flex items-center cursor-pointer shrink-0">
                                <input type="checkbox" id="pm-show-in-popup" class="sr-only peer" checked>
                                <div class="w-9 h-5 bg-slate-300 rounded-full peer peer-checked:bg-emerald-500 peer-checked:after:translate-x-4 after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-4 after:w-4 after:transition-all"></div>
                            </label>
                        </div>
                    </div>

                    <button type="button" id="btn-save-promo" onclick="savePromotionFromForm()" class="w-full py-2.5 rounded-xl bg-slate-950 hover:bg-slate-800 text-white text-xs font-extrabold cursor-pointer shadow-xs transition">
                        บันทึกโปรโมชั่น
                    </button>
                </div>
            </div>
        </div>
    </div>
    @endif

    <div id="promotions-modal" class="hidden fixed inset-0 z-50 bg-black/65 backdrop-blur-[1px] flex items-center justify-center p-3.5" onclick="if(event.target===this) closePromotionsModal()">
        <div class="bg-white w-full max-w-[400px] rounded-[24px] p-4 shadow-2xl text-xs flex flex-col max-h-[88vh]">
            <div class="flex items-center justify-between pb-2.5 border-b border-slate-100 shrink-0">
                <div class="min-w-0">
                    <h3 class="text-sm font-extrabold text-[#101114] truncate">คูปองและโปรโมชั่น ({{ $ctx['short_name'] }})</h3>
                    <div class="text-[10px] text-slate-500">แตะภาพโปสเตอร์เพื่อดูเต็มจอหรือบันทึกรูปได้</div>
                </div>
                <div class="flex items-center gap-1.5 shrink-0">
                    @if(auth()->check() || request()->has('admin'))
                        <button type="button" onclick="closePromotionsModal(); openPromoManagerModal();" class="px-2 py-1 rounded-full bg-slate-950 text-white text-[10px] font-bold inline-flex items-center gap-1 cursor-pointer">
                            <svg class="w-3 h-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><circle cx="12" cy="12" r="9"/><path d="M12 8v8M8 12h8"/></svg>
                            <span>จัดการ</span>
                        </button>
                    @endif
                    <button type="button" onclick="closePromotionsModal()" class="w-7 h-7 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-600 flex items-center justify-center cursor-pointer">✕</button>
                </div>
            </div>
            <div id="promotions-modal-list" class="py-3 space-y-2.5 overflow-y-auto flex-1"></div>
            <button type="button" onclick="closePromotionsModal()" class="w-full mt-2 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-xs font-bold cursor-pointer shrink-0">ปิด</button>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- HERO BANNER SETTINGS MODAL (MOBILE FIXED PREVIEW & ADJUSTMENTS)           -->
    <!-- ========================================================================= -->
    <div id="hero-banner-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/75 backdrop-blur-xs p-3 overflow-y-auto" onclick="if(event.target === this) closeHeroBannerModal()">
        <div class="bg-white rounded-[26px] max-w-[420px] w-full shadow-2xl border border-slate-100 overflow-hidden flex flex-col my-auto max-h-[92vh]">
            <!-- Modal Header -->
            <div class="p-4 bg-gradient-to-r from-[#4A0408] via-[#8B0912] to-[#4A0408] text-white flex items-center justify-between shrink-0">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-full bg-white/15 flex items-center justify-center text-base">
                        🖼️
                    </div>
                    <div>
                        <h3 class="text-sm font-bold leading-tight">ตั้งค่าภาพปกหน้าร้าน</h3>
                        <p class="text-[11px] text-rose-200/90 font-normal">ปรับตำแหน่ง ซูม และจัดการภาพปกสำหรับโมบาย</p>
                    </div>
                </div>
                <button type="button" onclick="closeHeroBannerModal()" class="w-7 h-7 rounded-full bg-white/15 hover:bg-white/25 flex items-center justify-center text-white cursor-pointer transition">
                    ✕
                </button>
            </div>

            <!-- Modal Body (Scrollable) -->
            <div class="p-4 space-y-4 overflow-y-auto">
                <!-- 1. Mobile Fixed Live Preview Frame -->
                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <span class="text-xs font-bold text-slate-800 flex items-center gap-1.5">
                            <span class="w-1.5 h-3.5 rounded-full bg-[#E50914]"></span>
                            <span>ตัวอย่างขนาดจริงบนโมบาย (Mobile 16:5.3)</span>
                        </span>
                        <span class="text-[10.5px] text-slate-500 font-medium">กดปุ่มปรับตำแหน่งสดได้ทันที</span>
                    </div>
                    
                    <div class="relative w-full rounded-2xl overflow-hidden border-2 border-slate-300/80 shadow-md bg-slate-900 select-none" style="aspect-ratio: 592/195;">
                        <img id="modal-hero-preview-img"
                             src="{{ $heroBannerImage ?? asset('assets/online/hero-banner-ref.png') }}"
                             alt="พรีวิวภาพปกโมบาย"
                             class="w-full h-full object-cover transition-all duration-75 pointer-events-none"
                             style="object-position: {{ $heroBannerPosition['x'] ?? 50 }}% {{ $heroBannerPosition['y'] ?? 50 }}%; transform: scale({{ $heroBannerPosition['scale'] ?? 1 }});">

                        <!-- Overlay Mock Top Floating Buttons (แสดงตำแหน่งจริงของปุ่มบนมือถือ) -->
                        <div class="absolute top-2 inset-x-2 flex items-center justify-between pointer-events-none opacity-85">
                            <div class="w-6 h-6 rounded-full bg-white/90 shadow text-slate-800 text-[10px] flex items-center justify-center font-bold">‹</div>
                            <div class="flex items-center gap-1">
                                <div class="w-6 h-6 rounded-full bg-white/90 shadow text-[9px] flex items-center justify-center">🔍</div>
                                <div class="w-6 h-6 rounded-full bg-white/90 shadow text-[9px] flex items-center justify-center text-rose-600">❤️</div>
                                <div class="w-6 h-6 rounded-full bg-white/90 shadow text-[9px] flex items-center justify-center">🔗</div>
                                <div class="w-6 h-6 rounded-full bg-white/90 shadow text-[9px] flex items-center justify-center font-bold">⋮</div>
                            </div>
                        </div>

                        <!-- Guide Label -->
                        <div class="absolute bottom-1.5 right-2 px-2 py-0.5 rounded-md bg-black/60 backdrop-blur-xs text-white text-[9.5px] font-medium pointer-events-none">
                            📱 สัดส่วนโมบาย
                        </div>
                    </div>
                </div>

                <!-- 2. Controls: D-Pad & Sliders (ปรับซ้าย ขวา บน ล่าง และ ซูม) -->
                <div class="bg-slate-50 border border-slate-200/80 rounded-2xl p-3 space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-slate-700">ปรับมุมมอง (ซ้าย ขวา บน ล่าง)</span>
                        <button type="button" onclick="resetHeroBannerPosition()" class="text-[11px] font-bold text-rose-600 hover:text-rose-700 cursor-pointer">
                            🔄 รีเซ็ตกึ่งกลาง
                        </button>
                    </div>

                    <!-- D-Pad Buttons + Zoom -->
                    <div class="flex items-center justify-around gap-2 pt-1">
                        <!-- Directional Cross -->
                        <div class="grid grid-cols-3 gap-1.5 w-32 shrink-0">
                            <div></div>
                            <button type="button" onclick="nudgeHeroPos(0, -5)" title="เลื่อนขึ้น" class="h-8 rounded-lg bg-white border border-slate-200 text-slate-700 hover:bg-rose-50 hover:text-[#E50914] shadow-2xs font-bold text-xs flex items-center justify-center cursor-pointer active:scale-95">
                                ⬆️
                            </button>
                            <div></div>

                            <button type="button" onclick="nudgeHeroPos(-5, 0)" title="เลื่อนซ้าย" class="h-8 rounded-lg bg-white border border-slate-200 text-slate-700 hover:bg-rose-50 hover:text-[#E50914] shadow-2xs font-bold text-xs flex items-center justify-center cursor-pointer active:scale-95">
                                ⬅️
                            </button>
                            <button type="button" onclick="resetHeroBannerPosition()" title="กึ่งกลาง" class="h-8 rounded-lg bg-white border border-slate-200 text-slate-500 hover:bg-rose-50 hover:text-[#E50914] shadow-2xs text-[10px] font-bold flex items-center justify-center cursor-pointer active:scale-95">
                                🎯
                            </button>
                            <button type="button" onclick="nudgeHeroPos(5, 0)" title="เลื่อนขวา" class="h-8 rounded-lg bg-white border border-slate-200 text-slate-700 hover:bg-rose-50 hover:text-[#E50914] shadow-2xs font-bold text-xs flex items-center justify-center cursor-pointer active:scale-95">
                                ➡️
                            </button>

                            <div></div>
                            <button type="button" onclick="nudgeHeroPos(0, 5)" title="เลื่อนลง" class="h-8 rounded-lg bg-white border border-slate-200 text-slate-700 hover:bg-rose-50 hover:text-[#E50914] shadow-2xs font-bold text-xs flex items-center justify-center cursor-pointer active:scale-95">
                                ⬇️
                            </button>
                            <div></div>
                        </div>

                        <!-- Zoom & Reset Quick Controls -->
                        <div class="flex flex-col gap-1.5 flex-1 max-w-[170px]">
                            <div class="flex items-center gap-1.5">
                                <button type="button" onclick="nudgeHeroZoom(-0.1)" title="ซูมออก" class="flex-1 py-1.5 px-2 rounded-xl bg-white border border-slate-200 text-slate-700 hover:bg-slate-100 text-xs font-bold shadow-2xs flex items-center justify-center gap-1 cursor-pointer active:scale-95">
                                    <span>➖</span> <span>ซูมออก</span>
                                </button>
                                <button type="button" onclick="nudgeHeroZoom(0.1)" title="ซูมเข้า" class="flex-1 py-1.5 px-2 rounded-xl bg-white border border-slate-200 text-slate-700 hover:bg-slate-100 text-xs font-bold shadow-2xs flex items-center justify-center gap-1 cursor-pointer active:scale-95">
                                    <span>➕</span> <span>ซูมเข้า</span>
                                </button>
                            </div>
                            <button type="button" onclick="restoreDefaultHeroImage()" class="w-full py-1.5 px-2 rounded-xl bg-white border border-rose-200 text-rose-700 hover:bg-rose-50 text-[11px] font-bold shadow-2xs flex items-center justify-center gap-1 cursor-pointer transition">
                                <span>↩️</span> <span>ใช้ภาพปกเริ่มต้นของร้าน</span>
                            </button>
                        </div>
                    </div>

                    <!-- Sliders with Live Values -->
                    <div class="space-y-1.5 pt-1 text-[11px]">
                        <div class="flex items-center justify-between text-slate-600 font-medium">
                            <span>แนวนอน (ซ้าย - ขวา):</span>
                            <span id="hero-val-x" class="font-bold text-slate-800">{{ $heroBannerPosition['x'] ?? 50 }}%</span>
                        </div>
                        <input type="range" id="hero-slider-x" min="0" max="100" value="{{ $heroBannerPosition['x'] ?? 50 }}" oninput="updateHeroSliderPos()" class="w-full accent-[#E50914] cursor-pointer">

                        <div class="flex items-center justify-between text-slate-600 font-medium pt-1">
                            <span>แนวตั้ง (บน - ล่าง):</span>
                            <span id="hero-val-y" class="font-bold text-slate-800">{{ $heroBannerPosition['y'] ?? 50 }}%</span>
                        </div>
                        <input type="range" id="hero-slider-y" min="0" max="100" value="{{ $heroBannerPosition['y'] ?? 50 }}" oninput="updateHeroSliderPos()" class="w-full accent-[#E50914] cursor-pointer">

                        <div class="flex items-center justify-between text-slate-600 font-medium pt-1">
                            <span>อัตราขยาย (Zoom):</span>
                            <span id="hero-val-scale" class="font-bold text-slate-800">{{ $heroBannerPosition['scale'] ?? 1 }}x</span>
                        </div>
                        <input type="range" id="hero-slider-scale" min="1" max="2.5" step="0.05" value="{{ $heroBannerPosition['scale'] ?? 1 }}" oninput="updateHeroSliderPos()" class="w-full accent-[#E50914] cursor-pointer">
                    </div>
                </div>

                <!-- 3. Upload New Image (Canvas Compress to URL) -->
                <div>
                    <label class="flex items-center justify-center gap-2 p-3 rounded-2xl border-2 border-dashed border-rose-300 hover:border-[#E50914] bg-rose-50/60 hover:bg-rose-50 text-[#E50914] text-xs font-bold cursor-pointer transition select-none">
                        <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                            <circle cx="8.5" cy="8.5" r="1.5"></circle>
                            <polyline points="21 15 16 10 5 21"></polyline>
                        </svg>
                        <span id="hero-upload-label">📷 เลือกรูปภาพใหม่จากเครื่อง (บีบอัดความละเอียดสูงอัตโนมัติ)</span>
                        <input type="file" id="hero-banner-file-input" accept="image/*" class="hidden" onchange="handleHeroBannerUpload(event)">
                    </label>
                    <canvas id="hero-compress-canvas" class="hidden"></canvas>
                </div>

                <!-- 4. History of Past Images (ภาพปกเก่าๆ + กากบาทมุมขวาบนไว้ลบ) -->
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-xs font-bold text-slate-800 flex items-center gap-1.5">
                            <span class="w-1.5 h-3.5 rounded-full bg-[#E50914]"></span>
                            <span>ประวัติภาพปกเก่า & ภาพที่บันทึกไว้</span>
                        </span>
                        <span class="text-[10px] text-slate-400">กด ✕ บนรูปเพื่อลบ</span>
                    </div>

                    <div id="hero-history-grid" class="grid grid-cols-4 gap-2.5 max-h-40 overflow-y-auto p-1 pr-1.5">
                        <!-- Rendered by JS -->
                    </div>
                </div>
            </div>

            <!-- Modal Footer -->
            <div class="p-4 bg-slate-50 border-t border-slate-100 flex items-center justify-between gap-2 shrink-0">
                <button type="button" onclick="closeHeroBannerModal()" class="py-2.5 px-4 rounded-xl bg-white border border-slate-200 hover:bg-slate-100 text-slate-700 text-xs font-bold cursor-pointer transition">
                    ยกเลิก
                </button>
                <button type="button" id="btn-save-hero-banner" onclick="saveHeroBannerSettings()" class="py-2.5 px-5 rounded-xl bg-[#E50914] hover:bg-[#C8102E] text-white text-xs font-bold shadow-sm inline-flex items-center gap-1.5 cursor-pointer transition active:scale-95">
                    <span>💾 บันทึกภาพปกนี้</span>
                </button>
            </div>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- PROFILE LOGO SETTINGS MODAL (MOBILE LOGO BADGE & ADJUSTMENTS)             -->
    <!-- ========================================================================= -->
    <div id="profile-logo-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/75 backdrop-blur-xs p-3 overflow-y-auto" onclick="if(event.target === this) closeProfileLogoModal()">
        <div class="bg-white rounded-[26px] max-w-[420px] w-full shadow-2xl border border-slate-100 overflow-hidden flex flex-col my-auto max-h-[92vh]">
            <!-- Modal Header -->
            <div class="p-4 bg-gradient-to-r from-[#500000] via-[#900000] to-[#500000] text-white flex items-center justify-between shrink-0">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-full bg-white/15 flex items-center justify-center text-base">
                        🔴
                    </div>
                    <div>
                        <h3 class="text-sm font-bold leading-tight">ตั้งค่ารูปโปรไฟล์ / โลโก้ร้าน</h3>
                        <p class="text-[11px] text-rose-200/90 font-normal">ปรับตำแหน่ง ซูม และจัดการรูปโปรไฟล์ร้าน</p>
                    </div>
                </div>
                <button type="button" onclick="closeProfileLogoModal()" class="w-7 h-7 rounded-full bg-white/15 hover:bg-white/25 flex items-center justify-center text-white cursor-pointer transition">
                    ✕
                </button>
            </div>

            <!-- Modal Body (Scrollable) -->
            <div class="p-4 space-y-4 overflow-y-auto">
                <!-- 1. Live Preview Frame (Square-Rounded badge matching mobile) -->
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-xs font-bold text-slate-800 flex items-center gap-1.5">
                            <span class="w-1.5 h-3.5 rounded-full bg-[#900000]"></span>
                            <span>ตัวอย่างรูปโปรไฟล์ / โลโก้ร้าน</span>
                        </span>
                        <span class="text-[10.5px] text-slate-500 font-medium">กดปุ่มปรับตำแหน่งสดได้ทันที</span>
                    </div>

                    <div class="p-4 bg-slate-100/80 rounded-2xl border border-slate-200/80 flex flex-col items-center justify-center">
                        <div class="relative w-32 h-32 rounded-[24px] border-[4px] border-white shadow-xl overflow-hidden {{ $isClonedStore ? 'bg-black' : 'bg-[#900000]' }} select-none">
                            <img id="modal-logo-preview-img"
                                 src="{{ $profileLogoImage ?? asset('assets/brand/logo-card.png') }}"
                                 alt="พรีวิวโลโก้ร้าน"
                                 class="w-full h-full {{ $isClonedStore ? 'object-contain p-1.5' : 'object-cover' }} transition-all duration-75 pointer-events-none"
                                 style="object-position: {{ $profileLogoPosition['x'] ?? 50 }}% {{ $profileLogoPosition['y'] ?? 50 }}%; transform: scale({{ $profileLogoPosition['scale'] ?? 1 }});">
                        </div>
                        <div class="mt-2 text-center text-[10.5px] font-bold text-slate-600">
                            {{ $ctx['name'] }}
                        </div>
                    </div>
                </div>

                <!-- 2. Controls: D-Pad & Sliders (ปรับซ้าย ขวา บน ล่าง และ ซูม) -->
                <div class="bg-slate-50 border border-slate-200/80 rounded-2xl p-3 space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-slate-700">ปรับมุมมอง (ซ้าย ขวา บน ล่าง)</span>
                        <button type="button" onclick="resetProfileLogoPosition()" class="text-[11px] font-bold text-rose-600 hover:text-rose-700 cursor-pointer">
                            🔄 รีเซ็ตกึ่งกลาง
                        </button>
                    </div>

                    <!-- D-Pad Buttons + Zoom -->
                    <div class="flex items-center justify-around gap-2 pt-1">
                        <!-- Directional Cross -->
                        <div class="grid grid-cols-3 gap-1.5 w-32 shrink-0">
                            <div></div>
                            <button type="button" onclick="nudgeLogoPos(0, -5)" title="เลื่อนขึ้น" class="h-8 rounded-lg bg-white border border-slate-200 text-slate-700 hover:bg-rose-50 hover:text-[#900000] shadow-2xs font-bold text-xs flex items-center justify-center cursor-pointer active:scale-95">
                                ⬆️
                            </button>
                            <div></div>

                            <button type="button" onclick="nudgeLogoPos(-5, 0)" title="เลื่อนซ้าย" class="h-8 rounded-lg bg-white border border-slate-200 text-slate-700 hover:bg-rose-50 hover:text-[#900000] shadow-2xs font-bold text-xs flex items-center justify-center cursor-pointer active:scale-95">
                                ⬅️
                            </button>
                            <button type="button" onclick="resetProfileLogoPosition()" title="กึ่งกลาง" class="h-8 rounded-lg bg-white border border-slate-200 text-slate-500 hover:bg-rose-50 hover:text-[#900000] shadow-2xs text-[10px] font-bold flex items-center justify-center cursor-pointer active:scale-95">
                                🎯
                            </button>
                            <button type="button" onclick="nudgeLogoPos(5, 0)" title="เลื่อนขวา" class="h-8 rounded-lg bg-white border border-slate-200 text-slate-700 hover:bg-rose-50 hover:text-[#900000] shadow-2xs font-bold text-xs flex items-center justify-center cursor-pointer active:scale-95">
                                ➡️
                            </button>

                            <div></div>
                            <button type="button" onclick="nudgeLogoPos(0, 5)" title="เลื่อนลง" class="h-8 rounded-lg bg-white border border-slate-200 text-slate-700 hover:bg-rose-50 hover:text-[#900000] shadow-2xs font-bold text-xs flex items-center justify-center cursor-pointer active:scale-95">
                                ⬇️
                            </button>
                            <div></div>
                        </div>

                        <!-- Zoom & Reset Quick Controls -->
                        <div class="flex flex-col gap-1.5 flex-1 max-w-[170px]">
                            <div class="flex items-center gap-1.5">
                                <button type="button" onclick="nudgeLogoZoom(-0.1)" title="ซูมออก" class="flex-1 py-1.5 px-2 rounded-xl bg-white border border-slate-200 text-slate-700 hover:bg-slate-100 text-xs font-bold shadow-2xs flex items-center justify-center gap-1 cursor-pointer active:scale-95">
                                    <span>➖</span> <span>ซูมออก</span>
                                </button>
                                <button type="button" onclick="nudgeLogoZoom(0.1)" title="ซูมเข้า" class="flex-1 py-1.5 px-2 rounded-xl bg-white border border-slate-200 text-slate-700 hover:bg-slate-100 text-xs font-bold shadow-2xs flex items-center justify-center gap-1 cursor-pointer active:scale-95">
                                    <span>➕</span> <span>ซูมเข้า</span>
                                </button>
                            </div>
                            <button type="button" onclick="restoreDefaultLogoImage()" class="w-full py-1.5 px-2 rounded-xl bg-white border border-rose-200 text-rose-700 hover:bg-rose-50 text-[11px] font-bold shadow-2xs flex items-center justify-center gap-1 cursor-pointer transition">
                                <span>↩️</span> <span>ใช้โลโก้เริ่มต้นของร้าน</span>
                            </button>
                        </div>
                    </div>

                    <!-- Sliders with Live Values -->
                    <div class="space-y-1.5 pt-1 text-[11px]">
                        <div class="flex items-center justify-between text-slate-600 font-medium">
                            <span>แนวนอน (ซ้าย - ขวา):</span>
                            <span id="logo-val-x" class="font-bold text-slate-800">{{ $profileLogoPosition['x'] ?? 50 }}%</span>
                        </div>
                        <input type="range" id="logo-slider-x" min="0" max="100" value="{{ $profileLogoPosition['x'] ?? 50 }}" oninput="updateLogoSliderPos()" class="w-full accent-[#900000] cursor-pointer">

                        <div class="flex items-center justify-between text-slate-600 font-medium pt-1">
                            <span>แนวตั้ง (บน - ล่าง):</span>
                            <span id="logo-val-y" class="font-bold text-slate-800">{{ $profileLogoPosition['y'] ?? 50 }}%</span>
                        </div>
                        <input type="range" id="logo-slider-y" min="0" max="100" value="{{ $profileLogoPosition['y'] ?? 50 }}" oninput="updateLogoSliderPos()" class="w-full accent-[#900000] cursor-pointer">

                        <div class="flex items-center justify-between text-slate-600 font-medium pt-1">
                            <span>อัตราขยาย (Zoom):</span>
                            <span id="logo-val-scale" class="font-bold text-slate-800">{{ $profileLogoPosition['scale'] ?? 1 }}x</span>
                        </div>
                        <input type="range" id="logo-slider-scale" min="1" max="2.5" step="0.05" value="{{ $profileLogoPosition['scale'] ?? 1 }}" oninput="updateLogoSliderPos()" class="w-full accent-[#900000] cursor-pointer">
                    </div>
                </div>

                <!-- 3. Upload New Image (Canvas Compress to URL) -->
                <div>
                    <label class="flex items-center justify-center gap-2 p-3 rounded-2xl border-2 border-dashed border-rose-300 hover:border-[#900000] bg-rose-50/60 hover:bg-rose-50 text-[#900000] text-xs font-bold cursor-pointer transition select-none">
                        <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                            <circle cx="8.5" cy="8.5" r="1.5"></circle>
                            <polyline points="21 15 16 10 5 21"></polyline>
                        </svg>
                        <span id="logo-upload-label">📷 เลือกรูปภาพใหม่จากเครื่อง (บีบอัดความละเอียดสูงอัตโนมัติ)</span>
                        <input type="file" id="profile-logo-file-input" accept="image/*" class="hidden" onchange="handleProfileLogoUpload(event)">
                    </label>
                    <canvas id="logo-compress-canvas" class="hidden"></canvas>
                </div>

                <!-- 4. History of Past Images (ภาพโปรไฟล์เก่าๆ + กากบาทมุมขวาบนไว้ลบ) -->
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-xs font-bold text-slate-800 flex items-center gap-1.5">
                            <span class="w-1.5 h-3.5 rounded-full bg-[#900000]"></span>
                            <span>ประวัติรูปโปรไฟล์เก่า & ภาพที่บันทึกไว้</span>
                        </span>
                        <span class="text-[10px] text-slate-400">กด ✕ บนรูปเพื่อลบ</span>
                    </div>

                    <div id="logo-history-grid" class="grid grid-cols-4 gap-2.5 max-h-40 overflow-y-auto p-1 pr-1.5">
                        <!-- Rendered by JS -->
                    </div>
                </div>
            </div>

            <!-- Modal Footer -->
            <div class="p-4 bg-slate-50 border-t border-slate-100 flex items-center justify-between gap-2 shrink-0">
                <button type="button" onclick="closeProfileLogoModal()" class="py-2.5 px-4 rounded-xl bg-white border border-slate-200 hover:bg-slate-100 text-slate-700 text-xs font-bold cursor-pointer transition">
                    ยกเลิก
                </button>
                <button type="button" id="btn-save-profile-logo" onclick="saveProfileLogoSettings()" class="py-2.5 px-5 rounded-xl bg-[#900000] hover:bg-[#700000] text-white text-xs font-bold shadow-sm inline-flex items-center gap-1.5 cursor-pointer transition active:scale-95">
                    <span>💾 บันทึกรูปโปรไฟล์นี้</span>
                </button>
            </div>
        </div>
    </div>

    <!-- Toast Notification -->
    <div id="toast-container" class="fixed top-5 left-1/2 -translate-x-1/2 z-50 space-y-1.5 pointer-events-none w-full max-w-[380px] px-4"></div>

    @php
        $jsProducts = $allProducts->map(function ($p) use ($isClonedStore, $ctx) {
            return [
                'id' => $p->id,
                'name' => $p->display_name ?: $p->name,
                'price_per_stick' => (float) $p->price_per_stick,
                'stock_sticks' => (int) $p->stock_sticks,
                'image_url' => $p->display_image,
                'category_slug' => $p->category->slug ?? 'all',
                'description' => $p->description,
                'supports_grill' => (bool) $p->supports_grill,
                'supports_soup' => (bool) $p->supports_soup,
                'options' => (!empty($ctx['is_trust']) || $isClonedStore || !empty($p->options_json))
                    ? $p->resolved_trust_options
                    : [],
            ];
        })->values();
        $storeMetaPayload = [
            'name' => $ctx['name'],
            'branch_name' => $ctx['branch_name'] ?? 'สาขาหลัก',
            'branch_count' => $ctx['branch_count'] ?? 1,
            'address' => $ctx['address'],
            'hours' => $ctx['hours'],
            'phone' => $ctx['phone'],
            'delivery_note' => $ctx['delivery_note'] ?? 'ส่งเร็วถึงที่ภายใน ~15–20 นาที',
            'map_url' => $ctx['map_url'] ?? '',
            'logo_url' => $ctx['logo_url'] ?? '',
            'store_lat' => (float) ($ctx['store_lat'] ?? 6.5986936),
            'store_lng' => (float) ($ctx['store_lng'] ?? 101.3435207),
            'delivery_config' => $ctx['delivery_config'] ?? [
                'enabled' => true,
                'free_km' => 1,
                'rate_per_km' => 5,
                'base_fee' => 0,
                'max_km' => 0,
                'rounding_mode' => 'ceil',
                'tiers' => [],
            ],
            'delivery_fee_summary' => $ctx['delivery_fee_summary'] ?? 'ฟรี 1 กม. แรก • เกิน กม.ละ ฿5',
        ];
        $promoConfigPayload = $promoConfig ?? \App\Support\StorefrontHelper::getPromotionsConfig();
    @endphp

    <!-- ========================================================================= -->
    <!-- JAVASCRIPT: STOREFRONT LOGIC (100% SELF-CONTAINED IN THIS TAB)            -->
    <!-- ========================================================================= -->
    <script>
        const STORE_UNIT = @json($ctx['unit'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
        const STORE_NAME = @json($ctx['name'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
        const STORE_IS_CLONED = @json($isClonedStore);
        const STORE_BTN_SOLID_CLS = @json($btnBrandSolid);
        const STORE_PRIMARY_HEX = @json($themePrimary);
        const STORE_CATEGORIES_LIVE_URL = @json(route('online.index', array_merge($storeParams, ['categories_json' => 1])));
        const STORE_CHAT_URL = @json(route('online.chat', $storeParams));
        const STORE_VALIDATE_COUPON_URL = @json(route('online.validate_coupon', $storeParams));
        const STORE_SUBMIT_ORDER_URL = @json(route('online.submit', $storeParams));
        const STORE_SETTINGS_SAVE_URL = @json(route('online.store_settings.save', $storeParams));
        const STORE_PROMO_LIST_URL = @json(route('online.promotions.list', $storeParams));
        const STORE_PROMO_SAVE_URL = @json(route('online.promotions.save', $storeParams));
        const STORE_PROMO_DELETE_URL_BASE = @json(url('/order/promotions'));
        const STORE_PROMO_POPUP_SETTINGS_URL = @json(route('online.promotions.popup_settings', $storeParams));
        const STORE_PROMO_STORE_QS = @json(!empty($storeParams['store']) ? ('?store=' . urlencode($storeParams['store'])) : '');
        let PROMO_CONFIG = @json($promoConfigPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
        let STORE_META = @json($storeMetaPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
        window.__QR_TABLE_CONTEXT__ = @json($qrTableContext ?? []);
        window.__POS_TABLES__ = @json($posTables ?? []);
        let preorderTimeMode = 'now';
        let preorderSelectedTable = '';
        let preorderTableSource = 'preorder';
        const rawProducts = @json($jsProducts, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
        const productMap = {};
        rawProducts.forEach(p => { productMap[p.id] = p; });

        let cart = [];
        let orderingMethod = 'delivery';
        let activeCoupon = null;
        let activeCouponCustomDiscount = null;
        let currentModalProductId = null;
        let currentModalQty = 1;

        function computeDefaultProductOptions(p) {
            const opts = Array.isArray(p?.options) ? p.options : [];
            if (opts.length === 0) return { hasOptions: false, label: '', delta: 0 };
            const pickedLabels = [];
            let delta = 0;
            opts.forEach(group => {
                const choices = Array.isArray(group.choices) ? group.choices : [];
                if (choices.length === 0) return;
                if (group.type === 'multi') {
                    const defs = choices.filter(c => c.is_default);
                    defs.forEach(c => {
                        pickedLabels.push(c.label);
                        delta += Number(c.price_delta || 0);
                    });
                } else {
                    const def = choices.find(c => c.is_default) || (group.required !== false ? choices[0] : null);
                    if (def) {
                        pickedLabels.push(def.label);
                        delta += Number(def.price_delta || 0);
                    }
                }
            });
            return {
                hasOptions: true,
                label: pickedLabels.join(' • ') || 'สูตรมาตรฐานทางร้าน',
                delta
            };
        }

        // Clean initial state: cart starts completely empty
        document.addEventListener('DOMContentLoaded', () => {
            updateCartUI();
            initAutoSaveCustomerProfileByIp();
            verifyCustomerProfileByIpOnLoad();
            try {
                const pendingCoupon = localStorage.getItem('trust_pending_coupon');
                if (pendingCoupon) {
                    claimAndApplyCoupon(pendingCoupon);
                    localStorage.removeItem('trust_pending_coupon');
                }
            } catch (e) {}
        });

        window.addEventListener('message', (ev) => {
            if (!ev || !ev.data || typeof ev.data !== 'object') return;
            if (ev.data.type === 'apply_coupon_code' && ev.data.code) {
                claimAndApplyCoupon(ev.data.code);
            } else if (ev.data.type === 'customer_profile_updated' && ev.data.profile) {
                applyCustomerProfileToFields(ev.data.profile);
                saveCustomerProfileBackupLocal(ev.data.profile);
            } else if (ev.data.type === 'online_state_updated') {
                refreshOnlineCategoriesLive();
            }
        });

        let customerProfileSaveTimer = null;
        let customerProfileDirty = false;
        const CUST_DEVICE_KEY_STORAGE = 'mala_customer_device_key';
        const CUST_PROFILE_BACKUP_STORAGE = 'mala_customer_profile_backup';

        function getOrCreateCustomerDeviceKey() {
            let key = '';
            try {
                key = localStorage.getItem(CUST_DEVICE_KEY_STORAGE) || '';
            } catch (e) {}
            if (!key) {
                const match = document.cookie.match(/(?:^|;\s*)mala_device_key=([^;]+)/);
                if (match && match[1]) key = decodeURIComponent(match[1]);
            }
            if (!key) {
                key = 'ms_' + Date.now().toString(36) + '_' + Math.random().toString(36).slice(2, 10);
            }
            try {
                localStorage.setItem(CUST_DEVICE_KEY_STORAGE, key);
            } catch (e) {}
            document.cookie = `mala_device_key=${encodeURIComponent(key)}; path=/; max-age=${60 * 60 * 24 * 180}; SameSite=Lax`;
            return key;
        }

        function saveCustomerProfileBackupLocal(profile) {
            if (!profile) return;
            try {
                if (profile.customer_name || profile.customer_phone || profile.customer_address) {
                    localStorage.setItem(CUST_PROFILE_BACKUP_STORAGE, JSON.stringify({
                        customer_name: profile.customer_name || '',
                        customer_phone: profile.customer_phone || '',
                        customer_address: profile.customer_address || '',
                    }));
                }
            } catch (e) {}
        }

        function loadCustomerProfileBackupLocal() {
            try {
                const raw = localStorage.getItem(CUST_PROFILE_BACKUP_STORAGE);
                if (!raw) return null;
                const parsed = JSON.parse(raw);
                if (parsed && (parsed.customer_name || parsed.customer_phone || parsed.customer_address)) {
                    return parsed;
                }
            } catch (e) {}
            return null;
        }

        function applyCustomerProfileToFields(profile) {
            if (!profile) return;
            const nameEl = document.getElementById('cust-name');
            const phoneEl = document.getElementById('cust-phone');
            const addrEl = document.getElementById('cust-address');
            const badge = document.getElementById('cust-profile-save-badge');

            if (nameEl && !customerProfileDirty && !nameEl.value.trim() && profile.customer_name) {
                nameEl.value = profile.customer_name;
            }
            if (phoneEl && !customerProfileDirty && !phoneEl.value.trim() && profile.customer_phone) {
                phoneEl.value = profile.customer_phone;
            }
            if (addrEl && !customerProfileDirty && !addrEl.value.trim() && profile.customer_address) {
                addrEl.value = profile.customer_address;
            }
            if (badge && ((nameEl && nameEl.value.trim()) || (phoneEl && phoneEl.value.trim()))) {
                badge.textContent = 'จำข้อมูลตาม IP แล้ว ✓';
                badge.classList.remove('hidden');
            }
        }

        async function verifyCustomerProfileByIpOnLoad() {
            const deviceKey = getOrCreateCustomerDeviceKey();
            try {
                const profileShowBase = @json(route('online.customer_profile.show', $storeParams));
                const url = profileShowBase + (profileShowBase.includes('?') ? '&' : '?') + 'device_key=' + encodeURIComponent(deviceKey);
                const res = await fetch(url, {
                    method: 'GET',
                    cache: 'no-store',
                    headers: {
                        'Accept': 'application/json',
                        'X-Device-Key': deviceKey,
                    },
                });
                if (!res.ok) return;
                const data = await res.json();
                if (data && data.success && data.profile && data.found) {
                    applyCustomerProfileToFields(data.profile);
                    saveCustomerProfileBackupLocal(data.profile);
                    return;
                }
            } catch (e) {}

            // Fallback: if current fields already have server-rendered values or local backup, sync up to Cloud DB for current IP
            const nameVal = document.getElementById('cust-name')?.value.trim() || '';
            const phoneVal = document.getElementById('cust-phone')?.value.trim() || '';
            const addrVal = document.getElementById('cust-address')?.value.trim() || '';
            if (nameVal || phoneVal || addrVal) {
                saveCustomerProfileBackupLocal({
                    customer_name: nameVal,
                    customer_phone: phoneVal,
                    customer_address: addrVal,
                });
                persistCustomerProfileNow();
                return;
            }

            const localBackup = loadCustomerProfileBackupLocal();
            if (localBackup) {
                applyCustomerProfileToFields(localBackup);
                persistCustomerProfileNow();
            }
        }

        function initAutoSaveCustomerProfileByIp() {
            const fields = ['cust-name', 'cust-phone', 'cust-address']
                .map(id => document.getElementById(id))
                .filter(Boolean);

            fields.forEach((el) => {
                el.addEventListener('input', () => {
                    customerProfileDirty = true;
                    clearTimeout(customerProfileSaveTimer);
                    customerProfileSaveTimer = setTimeout(persistCustomerProfileNow, 350);
                });
                el.addEventListener('change', () => {
                    customerProfileDirty = true;
                    clearTimeout(customerProfileSaveTimer);
                    persistCustomerProfileNow();
                });
                el.addEventListener('blur', () => {
                    clearTimeout(customerProfileSaveTimer);
                    persistCustomerProfileNow();
                });
            });
        }

        async function persistCustomerProfileNow() {
            const name = document.getElementById('cust-name')?.value.trim() || '';
            const phone = document.getElementById('cust-phone')?.value.trim() || '';
            const address = document.getElementById('cust-address')?.value.trim() || '';
            const badge = document.getElementById('cust-profile-save-badge');
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const deviceKey = getOrCreateCustomerDeviceKey();

            saveCustomerProfileBackupLocal({
                customer_name: name,
                customer_phone: phone,
                customer_address: address,
            });

            try {
                const res = await fetch(@json(route('online.customer_profile.save', $storeParams)), {
                    method: 'POST',
                    keepalive: true,
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Device-Key': deviceKey,
                    },
                    body: JSON.stringify({
                        customer_name: name,
                        customer_phone: phone,
                        customer_address: address,
                        device_key: deviceKey,
                    }),
                });
                if (res.ok && (name || phone)) {
                    try {
                        window.parent?.postMessage({ type: 'customer_profile_updated', profile: { customer_name: name, customer_phone: phone, customer_address: address } }, '*');
                    } catch (e) {}
                }
                if (res.ok && badge) {
                    if (name || phone || address) {
                        badge.textContent = 'จำข้อมูลตาม IP แล้ว ✓';
                        badge.classList.remove('hidden');
                    } else {
                        badge.classList.add('hidden');
                    }
                }
            } catch (e) {
                // Silent background save failure
            }
        }

        // Quick +/- directly on product cards
        function quickAddStick(productId) {
            const p = productMap[productId];
            if (!p) return;

            const totalForProduct = getProductQtyInCart(p.id);
            if (p.stock_sticks && totalForProduct >= p.stock_sticks) {
                showToast('สินค้าคงเหลือ ' + p.stock_sticks + ' ' + STORE_UNIT);
                return;
            }

            const defOpts = computeDefaultProductOptions(p);
            const cookType = defOpts.hasOptions ? 'custom' : 'grill';
            const spiceLevel = defOpts.hasOptions ? 'none' : 'medium';
            const optLabel = defOpts.hasOptions ? defOpts.label : @json($isClonedStore ? 'สูตรมาตรฐานทางร้าน' : 'เผ็ดกลาง');
            const unitPrice = parseFloat(p.price_per_stick) + (defOpts.delta || 0);

            const existing = cart.find(item =>
                item.product_id === p.id &&
                item.cooking_type === cookType &&
                item.spice_level === spiceLevel &&
                item.option_label === optLabel &&
                !item.notes
            );

            if (existing) {
                existing.quantity += 1;
            } else {
                cart.push({
                    product_id: p.id,
                    name: p.name,
                    unit_price: unitPrice,
                    quantity: 1,
                    cooking_type: cookType,
                    spice_level: spiceLevel,
                    soup_style: null,
                    option_label: optLabel,
                    notes: defOpts.hasOptions ? defOpts.label : ''
                });
            }
            updateCartUI();
        }

        function quickRemoveStick(productId) {
            for (let i = cart.length - 1; i >= 0; i--) {
                if (cart[i].product_id === productId) {
                    cart[i].quantity -= 1;
                    if (cart[i].quantity <= 0) {
                        cart.splice(i, 1);
                    }
                    break;
                }
            }
            updateCartUI();
        }

        function getProductQtyInCart(productId) {
            return cart.reduce((sum, item) => item.product_id === productId ? sum + item.quantity : sum, 0);
        }

        function renderRowActionButtons() {
            rawProducts.forEach(p => {
                const container = document.getElementById('row-action-' + p.id);
                if (!container) return;
                if (p.stock_sticks <= 0) return;

                const qty = getProductQtyInCart(p.id);
                if (qty > 0) {
                    container.innerHTML = `
                        <div class="flex items-center gap-1.5 ${STORE_IS_CLONED ? 'bg-slate-100 border-slate-200' : 'bg-rose-50 border-rose-200/60'} border rounded-full px-1.5 py-0.5">
                            <button type="button" onclick="quickRemoveStick(${p.id})"
                                    class="w-[22px] h-[22px] rounded-full bg-white ${STORE_IS_CLONED ? 'text-[#0F172A] border-slate-300' : 'text-[#D90012] border-rose-200'} shadow-2xs flex items-center justify-center text-sm font-bold leading-none active:scale-90 transition-transform cursor-pointer border">
                                −
                            </button>
                            <span class="text-[12px] font-extrabold text-[#101114] min-w-[14px] text-center">${qty}</span>
                            <button type="button" onclick="quickAddStick(${p.id})"
                                    class="w-[22px] h-[22px] rounded-full ${STORE_BTN_SOLID_CLS} text-white flex items-center justify-center text-sm font-bold leading-none shadow-2xs active:scale-90 transition-transform cursor-pointer">
                                +
                            </button>
                        </div>
                    `;
                } else {
                    container.innerHTML = `
                        <button type="button" onclick="quickAddStick(${p.id})"
                                class="w-[28px] h-[28px] rounded-full ${STORE_BTN_SOLID_CLS} text-white flex items-center justify-center text-base font-bold leading-none shadow-xs active:scale-90 transition-transform cursor-pointer">
                            +
                        </button>
                    `;
                }
            });
        }

        // Ordering Method Switcher
        function setOrderingMethod(method, openMap = true) {
            orderingMethod = method;
            ['delivery', 'pickup', 'booking'].forEach(m => {
                ['btn-method-', 'co-btn-method-'].forEach(prefix => {
                    const btn = document.getElementById(prefix + m);
                    if (!btn) return;
                    const title = btn.querySelector('.method-title');
                    const sub = btn.querySelector('.method-sub');
                    const icon = btn.querySelector('.method-icon');
                    const isCo = prefix === 'co-btn-method-';

                    if (m === method) {
                        btn.className = STORE_IS_CLONED
                            ? `rounded-[14px] px-2 py-2 ${isCo ? '' : 'sm:px-2.5 sm:py-2.5'} bg-gradient-to-r from-[#0F172A] to-[#1E293B] text-white shadow-md flex items-center gap-1.5 ${isCo ? '' : 'sm:gap-2'} text-left transition-all cursor-pointer border border-[#0F172A]`
                            : `rounded-[14px] px-2 py-2 ${isCo ? '' : 'sm:px-2.5 sm:py-2.5'} bg-gradient-to-r from-[#D91A1E] via-[#CB1318] to-[#B80F13] text-white shadow-[0_4px_14px_rgba(217,26,30,0.35)] flex items-center gap-1.5 ${isCo ? '' : 'sm:gap-2'} text-left transition-all cursor-pointer border border-[#E6282C]`;
                        if (title) title.className = `method-title ${isCo ? 'text-[10.5px]' : 'text-[11px] sm:text-[12px]'} font-bold leading-tight truncate text-white`;
                        if (sub) sub.className = `method-sub ${isCo ? 'text-[8px]' : 'text-[8.5px] sm:text-[9.5px]'} text-white/95 leading-tight truncate mt-0.5 font-normal tracking-tight`;
                        if (icon) {
                            icon.classList.remove('text-[#101114]');
                            icon.classList.add('text-white');
                        }
                        btn.querySelectorAll('.scooter-hub').forEach(h => h.setAttribute('fill', STORE_IS_CLONED ? '#0F172A' : '#D91A1E'));
                    } else {
                        btn.className = `rounded-[14px] px-2 py-2 ${isCo ? '' : 'sm:px-2.5 sm:py-2.5'} bg-white text-[#101114] border border-[#E5E7EB] shadow-[0_2px_8px_rgba(0,0,0,0.02)] flex items-center gap-1.5 ${isCo ? '' : 'sm:gap-2'} text-left transition-all cursor-pointer`;
                        if (title) title.className = `method-title ${isCo ? 'text-[10.5px]' : 'text-[11px] sm:text-[12px]'} font-bold leading-tight truncate text-[#101114]`;
                        if (sub) sub.className = `method-sub ${isCo ? 'text-[8px]' : 'text-[8.5px] sm:text-[9.5px]'} text-[#596272] leading-tight truncate mt-0.5 font-normal tracking-tight`;
                        if (icon) {
                            icon.classList.remove('text-white');
                            icon.classList.add('text-[#101114]');
                        }
                        btn.querySelectorAll('.scooter-hub').forEach(h => h.setAttribute('fill', '#ffffff'));
                    }
                });
            });

            const addrGroup = document.getElementById('delivery-address-group');
            const preorderPanel = document.getElementById('preorder-pickup-panel');
            const bookingGroup = document.getElementById('booking-time-group');
            const pinBar = document.getElementById('storefront-delivery-pin-bar');
            const methodSummaryName = document.getElementById('summary-method-name');
            if (method === 'delivery') {
                addrGroup?.classList.remove('hidden');
                pinBar?.classList.remove('hidden');
                preorderPanel?.classList.add('hidden');
                bookingGroup?.classList.add('hidden');
                if (methodSummaryName) methodSummaryName.innerText = 'สั่งเดลิเวอรี่';
                if (openMap) {
                    openDeliveryPinModal();
                }
            } else if (method === 'pickup') {
                addrGroup?.classList.add('hidden');
                pinBar?.classList.add('hidden');
                bookingGroup?.classList.add('hidden');
                preorderPanel?.classList.remove('hidden');
                ensureDefaultTimeInputValue('preorder-arrival-time', 30);
                if (!preorderSelectedTable && window.__QR_TABLE_CONTEXT__?.valid && window.__QR_TABLE_CONTEXT__?.table_no) {
                    preorderSelectedTable = String(window.__QR_TABLE_CONTEXT__.table_no);
                    preorderTableSource = 'qr';
                }
                renderPreorderTableGrid();
                updatePreorderTableLabels();
                if (methodSummaryName) methodSummaryName.innerText = 'รับที่ร้าน';
            } else {
                addrGroup?.classList.add('hidden');
                pinBar?.classList.add('hidden');
                preorderPanel?.classList.add('hidden');
                bookingGroup?.classList.remove('hidden');
                ensureDefaultTimeInputValue('booking-arrival-time', 30);
                if (methodSummaryName) methodSummaryName.innerText = 'สั่งหน้าร้าน';
            }

            updateCartUI();
            if (!(method === 'delivery' && openMap)) {
                showToast(method === 'delivery' ? 'เลือก: สั่งเดลิเวอรี่' : (method === 'pickup' ? 'เลือก: รับที่ร้าน (สั่งล่วงหน้า)' : 'เลือก: สั่งหน้าร้าน'));
            }
        }

        function formatTimeOffsetHHMM(addMinutes = 30) {
            const d = new Date(Date.now() + addMinutes * 60000);
            const roundedMins = Math.ceil(d.getMinutes() / 5) * 5;
            d.setMinutes(roundedMins, 0, 0);
            return String(d.getHours()).padStart(2, '0') + ':' + String(d.getMinutes()).padStart(2, '0');
        }

        function ensureDefaultTimeInputValue(inputId, offsetMinutes = 30) {
            const el = document.getElementById(inputId);
            if (el && !el.value) {
                el.value = formatTimeOffsetHHMM(offsetMinutes);
            }
        }

        function setPreorderTimeMode(mode) {
            preorderTimeMode = mode === 'custom' ? 'custom' : 'now';
            const btnNow = document.getElementById('btn-preorder-now');
            const btnCustom = document.getElementById('btn-preorder-custom');
            const wrap = document.getElementById('preorder-custom-time-wrap');
            if (preorderTimeMode === 'custom') {
                btnCustom?.classList.add('border-slate-950', 'bg-slate-950', 'text-white');
                btnCustom?.classList.remove('border-slate-200', 'bg-slate-50', 'text-slate-700');
                btnNow?.classList.remove('border-slate-950', 'bg-slate-950', 'text-white');
                btnNow?.classList.add('border-slate-200', 'bg-slate-50', 'text-slate-700');
                wrap?.classList.remove('hidden');
                ensureDefaultTimeInputValue('preorder-arrival-time', 30);
            } else {
                btnNow?.classList.add('border-slate-950', 'bg-slate-950', 'text-white');
                btnNow?.classList.remove('border-slate-200', 'bg-slate-50', 'text-slate-700');
                btnCustom?.classList.remove('border-slate-950', 'bg-slate-950', 'text-white');
                btnCustom?.classList.add('border-slate-200', 'bg-slate-50', 'text-slate-700');
                wrap?.classList.add('hidden');
            }
        }

        function applyPreorderQuickOffset(minutes) {
            setPreorderTimeMode('custom');
            const el = document.getElementById('preorder-arrival-time');
            if (el) el.value = formatTimeOffsetHHMM(minutes);
        }

        function togglePreorderTableGrid() {
            const wrap = document.getElementById('preorder-table-grid-wrap');
            const chev = document.getElementById('preorder-table-chevron');
            if (!wrap) return;
            const willOpen = wrap.classList.contains('hidden');
            if (willOpen) {
                renderPreorderTableGrid();
                wrap.classList.remove('hidden');
                if (chev) chev.textContent = 'ซ่อน ▴';
            } else {
                wrap.classList.add('hidden');
                if (chev) chev.textContent = 'เลือกโต๊ะ ▾';
            }
        }

        function selectPreorderTable(tableNo) {
            preorderSelectedTable = String(tableNo || '').trim();
            preorderTableSource = 'preorder';
            renderPreorderTableGrid();
            updatePreorderTableLabels();
            if (preorderSelectedTable) {
                const wrap = document.getElementById('preorder-table-grid-wrap');
                const chev = document.getElementById('preorder-table-chevron');
                wrap?.classList.add('hidden');
                if (chev) chev.textContent = 'เปลี่ยน ▾';
                showToast(`เลือกโต๊ะ ${preorderSelectedTable} แล้ว`);
            } else {
                showToast('ไม่เลือกโต๊ะ (รับกลับบ้าน)');
            }
        }

        function updatePreorderTableLabels() {
            const label = document.getElementById('preorder-selected-table-label');
            const btnText = document.getElementById('preorder-table-btn-text');
            const noBtn = document.getElementById('btn-preorder-no-table');
            if (preorderSelectedTable) {
                if (label) { label.textContent = `เลือกโต๊ะ ${preorderSelectedTable}`; label.className = 'text-[10px] font-extrabold text-slate-950'; }
                if (btnText) btnText.textContent = `โต๊ะ ${preorderSelectedTable}`;
                noBtn?.classList.remove('border-slate-950', 'bg-slate-950', 'text-white');
                noBtn?.classList.add('border-slate-200', 'bg-white', 'text-slate-700');
            } else {
                if (label) { label.textContent = 'ไม่เลือกโต๊ะ (รับกลับบ้าน)'; label.className = 'text-[10px] font-bold text-slate-500'; }
                if (btnText) btnText.textContent = 'แตะเพื่อเลือกโต๊ะว่าง';
                noBtn?.classList.add('border-slate-950', 'bg-slate-950', 'text-white');
                noBtn?.classList.remove('border-slate-200', 'bg-white', 'text-slate-700');
            }
        }

        function renderPreorderTableGrid() {
            const grid = document.getElementById('preorder-table-grid');
            if (!grid) return;
            const tables = Array.isArray(window.__POS_TABLES__) ? window.__POS_TABLES__ : [];
            if (!tables.length) {
                grid.innerHTML = '<div class="col-span-5 text-center text-[10px] text-slate-400 py-2">ยังไม่มีข้อมูลโต๊ะ</div>';
                return;
            }
            const qrValidNo = (window.__QR_TABLE_CONTEXT__?.valid && window.__QR_TABLE_CONTEXT__?.table_no)
                ? String(window.__QR_TABLE_CONTEXT__.table_no)
                : '';
            grid.innerHTML = tables.map((t) => {
                const no = String(t.no || '');
                const status = String(t.status || 'available');
                const isSelected = preorderSelectedTable === no;
                const isQrOwn = qrValidNo !== '' && qrValidNo === no;
                const disabled = !isQrOwn && (status === 'occupied' || status === 'reserved');
                let cls = 'bg-white border-slate-200 text-slate-900 hover:bg-slate-100';
                let sub = 'ว่าง';
                if (isSelected) {
                    cls = 'bg-slate-950 border-slate-950 text-white shadow-sm';
                    sub = 'เลือก';
                } else if (status === 'occupied') {
                    cls = 'bg-emerald-50 border-emerald-300 text-emerald-800 opacity-75';
                    sub = 'มีคน';
                } else if (status === 'reserved') {
                    cls = 'bg-rose-50 border-rose-300 text-rose-800 opacity-75';
                    sub = 'จอง';
                }
                const safeNo = no.replace(/[^0-9A-Za-z_-]/g, '');
                return `<button type="button" ${disabled ? 'disabled' : `onclick="selectPreorderTable('${safeNo}')"`}
                    class="py-1.5 px-1 rounded-xl border text-center transition ${disabled ? 'cursor-not-allowed' : 'cursor-pointer'} ${cls}">
                    <div class="text-[11px] font-extrabold leading-none">${safeNo}</div>
                    <div class="text-[8px] font-semibold mt-0.5 leading-none opacity-80">${sub}</div>
                </button>`;
            }).join('');
        }

        // Category Filter
        function filterOnlineCategory(slug, element) {
            const activePillBorder = STORE_IS_CLONED ? 'border-[#0F172A]' : 'border-[#E60018]';
            const activePillBg = STORE_IS_CLONED ? 'bg-[#0F172A]' : 'bg-[#E60018]';
            const dotInactiveBg = STORE_IS_CLONED ? 'bg-[#0F172A]' : 'bg-[#E60018]';

            document.querySelectorAll('.online-cat-pill').forEach(btn => {
                btn.classList.remove('active', activePillBorder, activePillBg, 'text-white');
                btn.classList.add('border-slate-200/90', 'bg-white', 'text-[#101114]');
                const dots = btn.querySelectorAll('.cat-dot');
                dots.forEach(d => { d.classList.remove('bg-white'); d.classList.add(dotInactiveBg); });
                const label = btn.querySelector('.cat-label');
                if (label) {
                    label.classList.remove('text-white', 'font-bold');
                    label.classList.add('text-[#101114]', 'font-semibold');
                }
            });

            if (element) {
                element.classList.add('active', activePillBorder, activePillBg, 'text-white');
                element.classList.remove('border-slate-200/90', 'bg-white', 'text-[#101114]');
                const dots = element.querySelectorAll('.cat-dot');
                dots.forEach(d => { d.classList.remove(dotInactiveBg); d.classList.add('bg-white'); });
                const label = element.querySelector('.cat-label');
                if (label) {
                    label.classList.remove('text-[#101114]', 'font-semibold');
                    label.classList.add('text-white', 'font-bold');
                }
            }

            const items = document.querySelectorAll('.product-item');
            let visibleCount = 0;
            items.forEach(item => {
                const itemCat = item.getAttribute('data-category');
                if (slug === 'all' || itemCat === slug) {
                    item.classList.remove('hidden');
                    visibleCount++;
                } else {
                    item.classList.add('hidden');
                }
            });

            document.getElementById('empty-product-state')?.classList.toggle('hidden', visibleCount > 0);
            const countSpan = document.getElementById('all-menu-count');
            if (countSpan) countSpan.innerText = visibleCount;
        }

        // Search & Sort
        function toggleSearchBar() {
            const wrapper = document.getElementById('search-bar-wrapper');
            if (!wrapper) return;
            wrapper.classList.toggle('hidden');
            if (!wrapper.classList.contains('hidden')) {
                document.getElementById('search-input')?.focus();
            }
        }

        function clearSearchBar() {
            const input = document.getElementById('search-input');
            if (input) input.value = '';
            handleMenuSearch();
            document.getElementById('search-bar-wrapper')?.classList.add('hidden');
        }

        function handleMenuSearch() {
            const query = (document.getElementById('search-input')?.value || '').toLowerCase().trim();
            const items = document.querySelectorAll('.product-item');
            let visibleCount = 0;
            items.forEach(item => {
                const name = (item.getAttribute('data-name') || '').toLowerCase();
                if (name.includes(query)) {
                    item.classList.remove('hidden');
                    visibleCount++;
                } else {
                    item.classList.add('hidden');
                }
            });
            document.getElementById('empty-product-state')?.classList.toggle('hidden', visibleCount > 0);
            const countSpan = document.getElementById('all-menu-count');
            if (countSpan) countSpan.innerText = visibleCount;
        }

        function handleMenuSort() {
            const sortVal = document.getElementById('sort-select')?.value;
            const container = document.getElementById('product-list-container');
            if (!container) return;
            const items = Array.from(container.children);
            items.sort((a, b) => {
                if (sortVal === 'price_asc') return parseFloat(a.dataset.price) - parseFloat(b.dataset.price);
                if (sortVal === 'price_desc') return parseFloat(b.dataset.price) - parseFloat(a.dataset.price);
                if (sortVal === 'stock') return parseInt(b.dataset.stock) - parseInt(a.dataset.stock);
                return parseInt(a.dataset.id) - parseInt(b.dataset.id);
            });
            items.forEach(item => container.appendChild(item));
        }

        // Customization Modal
        function onCookingTypeChange(type) {
            const secSpiciness = document.getElementById('section-spiciness');
            const secSoup = document.getElementById('section-soup-choice');
            if (!secSpiciness || !secSoup) return;
            if (type === 'grill') {
                secSpiciness.classList.remove('hidden');
                secSoup.classList.add('hidden');
            } else {
                secSpiciness.classList.add('hidden');
                secSoup.classList.remove('hidden');
            }
        }

        function escapeOptHtml(str) {
            return String(str ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
        }

        function renderDynamicProductOptions(p) {
            const dynWrap = document.getElementById('trust-dynamic-options-sections');
            const malaWrap = document.getElementById('mala-options-sections');
            if (!dynWrap) return;

            const opts = Array.isArray(p?.options) ? p.options : [];
            if (opts.length === 0) {
                dynWrap.innerHTML = '';
                dynWrap.classList.add('hidden');
                if (malaWrap) {
                    malaWrap.classList.remove('hidden');
                    const grillRadio = document.querySelector('input[name="opt_cooking_type"][value="grill"]');
                    if (grillRadio) { grillRadio.checked = true; onCookingTypeChange('grill'); }
                    const mediumRadio = document.querySelector('input[name="opt_spice_level"][value="medium"]');
                    if (mediumRadio) mediumRadio.checked = true;
                    const malaSoupRadio = document.querySelector('input[name="opt_soup_style"][value="mala_rich"]');
                    if (malaSoupRadio) malaSoupRadio.checked = true;
                }
                return;
            }

            if (malaWrap) malaWrap.classList.add('hidden');
            dynWrap.classList.remove('hidden');

            const checkedBorder = STORE_IS_CLONED ? 'has-checked:border-[#0F172A] has-checked:bg-amber-50/70' : 'has-checked:border-[#D90012] has-checked:bg-[#FFF0F1]';
            dynWrap.innerHTML = opts.map((group, gIdx) => {
                const choices = Array.isArray(group.choices) ? group.choices : [];
                const inputType = group.type === 'multi' ? 'checkbox' : 'radio';
                const colsCls = choices.length === 2 ? 'grid-cols-2' : (choices.length >= 3 ? 'grid-cols-3' : 'grid-cols-1');
                const reqBadge = group.required !== false ? `<span class="${STORE_IS_CLONED ? 'text-amber-600' : 'text-[#D90012]'}">*</span>` : '';
                let hasDefaultMarked = false;

                return `
                    <div>
                        <label class="font-bold text-[#101114] block mb-2 flex items-center justify-between">
                            <span class="flex items-center gap-1">
                                <span>${escapeOptHtml(group.label)}</span>
                                ${reqBadge}
                            </span>
                            <span class="text-[10px] text-slate-400 font-normal">${escapeOptHtml(group.subtitle || (inputType === 'checkbox' ? 'เลือกได้หลายรายการ' : 'เลือกอย่างใดอย่างหนึ่ง'))}</span>
                        </label>
                        <div class="grid ${colsCls} gap-2">
                            ${choices.map((ch, cIdx) => {
                                let isDef = Boolean(ch.is_default);
                                if (inputType === 'radio' && group.required !== false && !hasDefaultMarked && (isDef || cIdx === 0)) {
                                    const anyExplicit = choices.some(x => x.is_default);
                                    if (!anyExplicit || isDef) { isDef = true; hasDefaultMarked = true; }
                                }
                                const delta = Number(ch.price_delta || 0);
                                return `
                                    <label class="flex flex-col items-center justify-center p-2.5 rounded-2xl border-2 border-slate-200 text-center cursor-pointer transition-all ${checkedBorder} has-checked:shadow-xs">
                                        <input type="${inputType}"
                                               name="trust_opt_group_${gIdx}"
                                               value="${escapeOptHtml(ch.label)}"
                                               data-delta="${delta}"
                                               ${isDef ? 'checked' : ''}
                                               onchange="updateModalPrice()"
                                               class="mb-1 focus:ring-0">
                                        <span class="font-bold text-[#101114] text-[11px] leading-tight">${escapeOptHtml(ch.label)}</span>
                                        ${delta > 0 ? `<span class="text-[9.5px] font-bold text-amber-700 mt-0.5">+฿${delta.toFixed(0)}</span>` : ''}
                                    </label>
                                `;
                            }).join('')}
                        </div>
                    </div>
                `;
            }).join('');
        }

        function getSelectedDynamicModalOptions() {
            const p = productMap[currentModalProductId];
            const opts = Array.isArray(p?.options) ? p.options : [];
            if (opts.length === 0) return { hasOptions: false, label: '', delta: 0 };

            const picked = [];
            let deltaSum = 0;
            opts.forEach((group, gIdx) => {
                const inputs = document.querySelectorAll(`input[name="trust_opt_group_${gIdx}"]:checked`);
                inputs.forEach(inp => {
                    picked.push(inp.value);
                    deltaSum += Number(inp.getAttribute('data-delta') || 0);
                });
            });
            return {
                hasOptions: true,
                label: picked.join(' • ') || 'สูตรมาตรฐานทางร้าน',
                delta: deltaSum
            };
        }

        function openCustomizationModal(productId) {
            const p = productMap[productId];
            if (!p || p.stock_sticks <= 0) return;
            currentModalProductId = productId;
            currentModalQty = 1;

            document.getElementById('modal-product-img').src = p.image_url || '{{ asset("assets/menu/food-fallback.svg") }}';
            document.getElementById('modal-product-name').innerText = p.name;
            document.getElementById('modal-product-price').innerText = '฿' + parseFloat(p.price_per_stick).toFixed(0) + ' /' + STORE_UNIT;
            document.getElementById('modal-special-notes').value = '';
            document.getElementById('modal-qty').innerText = '1';

            renderDynamicProductOptions(p);
            updateModalPrice();
            document.getElementById('custom-modal').classList.remove('hidden');
        }

        function closeCustomizationModal() {
            document.getElementById('custom-modal').classList.add('hidden');
        }

        function adjustModalQty(delta) {
            currentModalQty = Math.max(1, currentModalQty + delta);
            const p = productMap[currentModalProductId];
            if (p && p.stock_sticks && currentModalQty > p.stock_sticks) {
                currentModalQty = p.stock_sticks;
            }
            document.getElementById('modal-qty').innerText = currentModalQty;
            updateModalPrice();
        }

        function updateModalPrice() {
            const p = productMap[currentModalProductId];
            if (!p) return;
            const dyn = getSelectedDynamicModalOptions();
            const unitTotal = parseFloat(p.price_per_stick) + (dyn.hasOptions ? dyn.delta : 0);
            const total = unitTotal * currentModalQty;
            document.getElementById('modal-item-total').innerText = '฿' + total.toFixed(0);
        }

        function confirmAddToCart() {
            const p = productMap[currentModalProductId];
            if (!p) return;

            const specialNotes = document.getElementById('modal-special-notes')?.value.trim() || '';
            const dyn = getSelectedDynamicModalOptions();

            let cookingType = 'grill';
            let spiceLevel = 'medium';
            let soupStyle = null;
            let optionLabel = '';
            let unitPrice = parseFloat(p.price_per_stick);
            let combinedNotes = specialNotes;

            if (dyn.hasOptions) {
                cookingType = 'custom';
                spiceLevel = 'none';
                optionLabel = dyn.label;
                unitPrice += dyn.delta;
                combinedNotes = specialNotes ? `${dyn.label} | ${specialNotes}` : dyn.label;
            } else {
                @if(!$isClonedStore)
                cookingType = document.querySelector('input[name="opt_cooking_type"]:checked')?.value || 'grill';
                if (cookingType === 'grill') {
                    spiceLevel = document.querySelector('input[name="opt_spice_level"]:checked')?.value || 'medium';
                    optionLabel = spiceLevel === 'mild' ? 'เผ็ดน้อย' : (spiceLevel === 'hot' ? 'เผ็ดมาก' : 'เผ็ดกลาง');
                } else {
                    soupStyle = document.querySelector('input[name="opt_soup_style"]:checked')?.value || 'mala_rich';
                    spiceLevel = (soupStyle === 'black_soup') ? 'none' : 'medium';
                    if (soupStyle === 'black_soup') optionLabel = 'ซุปน้ำดำ';
                    else if (soupStyle === 'tomyum_rich') optionLabel = 'ซุปต้มยำ-น้ำข้น';
                    else optionLabel = 'ซุปหม่าล่า-น้ำข้น';
                }
                @else
                cookingType = 'custom';
                spiceLevel = 'none';
                optionLabel = 'สูตรมาตรฐานทางร้าน';
                @endif
            }

            const existing = cart.find(item =>
                item.product_id === p.id &&
                item.cooking_type === cookingType &&
                item.spice_level === spiceLevel &&
                item.soup_style === soupStyle &&
                item.option_label === optionLabel &&
                item.notes === combinedNotes
            );

            if (existing) {
                existing.quantity += currentModalQty;
            } else {
                cart.push({
                    product_id: p.id,
                    name: p.name,
                    unit_price: unitPrice,
                    quantity: currentModalQty,
                    cooking_type: cookingType,
                    spice_level: spiceLevel,
                    soup_style: soupStyle,
                    option_label: optionLabel,
                    notes: combinedNotes
                });
            }

            closeCustomizationModal();
            updateCartUI();
            showToast('เพิ่ม ' + p.name + ' ลงตะกร้าแล้ว');
        }

        // Update Cart UI & Totals
        function updateCartUI() {
            let totalSticks = 0;
            let subtotal = 0;
            cart.forEach(item => {
                totalSticks += item.quantity;
                subtotal += item.unit_price * item.quantity;
            });

            const totals = getOnlineOrderTotals();
            const discount = totals.discount;
            const shipping = totals.shipping;
            const grandTotal = totals.grandTotal;

            const badge = document.getElementById('cart-item-badge');
            if (badge) badge.innerText = totalSticks;

            const totalDisplay = document.getElementById('cart-total-price');
            if (totalDisplay) totalDisplay.innerText = '฿' + grandTotal.toFixed(0);

            const countLabel = document.getElementById('cart-count-label');
            if (countLabel) countLabel.innerText = totalSticks + ' ' + STORE_UNIT;

            // Checkout modal summary
            const summarySticks = document.getElementById('summary-total-sticks');
            if (summarySticks) summarySticks.innerText = totalSticks;
            const summarySub = document.getElementById('summary-subtotal');
            if (summarySub) summarySub.innerText = '฿' + subtotal.toFixed(0);
            const summaryDisc = document.getElementById('summary-discount');
            if (summaryDisc) summaryDisc.innerText = '-฿' + discount.toFixed(0);
            const summaryShip = document.getElementById('summary-shipping');
            if (summaryShip) {
                const distLabel = totals.distanceKm !== null ? ` (${totals.distanceKm.toFixed(2)} กม.)` : '';
                summaryShip.innerText = (shipping === 0 ? 'ฟรี' : ('฿' + shipping.toFixed(0))) + distLabel;
            }
            const summaryGrand = document.getElementById('summary-grand-total');
            if (summaryGrand) summaryGrand.innerText = '฿' + grandTotal.toFixed(0);
            const btnFinal = document.getElementById('btn-final-amount');
            if (btnFinal) btnFinal.innerText = '฿' + grandTotal.toFixed(0);

            renderRowActionButtons();
            renderCheckoutItems();
        }

        function renderCheckoutItems() {
            const container = document.getElementById('checkout-items-list');
            if (!container) return;
            if (cart.length === 0) {
                container.innerHTML = '<div class="text-center py-4 text-slate-400">ยังไม่มีรายการอาหารในตะกร้า</div>';
                return;
            }
            container.innerHTML = cart.map((item, idx) => {
                const isCustom = item.cooking_type === 'custom';
                @if(!$isClonedStore)
                const spiceLabels = { mild: 'เผ็ดน้อย', hot: 'เผ็ดมาก', medium: 'เผ็ดกลาง' };
                const soupLabels = { black_soup: 'ซุปน้ำดำ', tomyum_rich: 'ซุปต้มยำ-น้ำข้น', mala_rich: 'ซุปหม่าล่า-น้ำข้น' };
                const cookingText = isCustom ? 'ตัวเลือกเมนู' : (item.cooking_type === 'grill' ? 'หม่าล่าย่าง' : 'น้ำซุป');
                @else
                const spiceLabels = {};
                const soupLabels = {};
                const cookingText = isCustom ? 'ตัวเลือกเมนู' : (item.cooking_type === 'grill' ? 'เมนูปกติ' : 'แบบร้อน/น้ำ');
                @endif
                const detailText = item.option_label || (isCustom ? 'สูตรมาตรฐาน' : (item.cooking_type === 'grill'
                    ? (spiceLabels[item.spice_level] || 'สูตรมาตรฐาน')
                    : (soupLabels[item.soup_style] || 'สูตรมาตรฐาน')
                ));
                const badgeCls = STORE_IS_CLONED ? 'bg-amber-50 text-amber-800 border border-amber-200' : 'bg-rose-50 text-[#D90012]';
                const priceCls = STORE_IS_CLONED ? 'text-[#0F172A]' : 'text-[#D90012]';
                const showExtraNotes = item.notes && item.notes !== detailText;
                return `
                <div class="p-2.5 rounded-xl bg-white border border-slate-200 flex items-center justify-between gap-2">
                    <div class="min-w-0 flex-1">
                        <div class="font-bold text-[#101114] truncate">${item.name}</div>
                        <div class="text-[10px] text-[#596272] flex items-center gap-1.5 flex-wrap mt-0.5">
                            <span class="inline-flex items-center px-1.5 py-0.5 rounded ${badgeCls} font-bold text-[10px]">
                                ${cookingText}
                            </span>
                            <span>•</span>
                            <span class="font-medium text-slate-700">${detailText}</span>
                            ${showExtraNotes ? `<span class="text-slate-400">(${item.notes})</span>` : ''}
                        </div>
                        <div class="text-[11px] font-bold ${priceCls} mt-0.5">฿${(item.unit_price * item.quantity).toFixed(0)}</div>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <button type="button" onclick="adjustCartItemQty(${idx}, -1)" class="w-6 h-6 rounded-full bg-slate-100 text-slate-700 font-bold flex items-center justify-center cursor-pointer">−</button>
                        <span class="w-4 text-center font-bold">${item.quantity}</span>
                        <button type="button" onclick="adjustCartItemQty(${idx}, 1)" class="w-6 h-6 rounded-full ${STORE_BTN_SOLID_CLS} text-white font-bold flex items-center justify-center cursor-pointer">+</button>
                    </div>
                </div>
            `;
            }).join('');
        }

        function adjustCartItemQty(index, delta) {
            if (!cart[index]) return;
            cart[index].quantity += delta;
            if (cart[index].quantity <= 0) cart.splice(index, 1);
            updateCartUI();
        }

        function clearCart() {
            cart = [];
            activeCoupon = null;
            activeCouponCustomDiscount = null;
            updateCartUI();
            showToast('ล้างตะกร้าเรียบร้อย');
        }

        function findActivePromoByCode(code) {
            const clean = String(code || '').trim().toUpperCase();
            if (!clean) return null;
            const list = Array.isArray(PROMO_CONFIG?.active_promotions) ? PROMO_CONFIG.active_promotions : [];
            return list.find(p => String(p.code || '').toUpperCase() === clean) || null;
        }

        function formatPromoDiscountText(p) {
            if (!p) return 'ส่วนลด';
            const val = Number(p.discount_value || 0);
            if (p.discount_type === 'percent') {
                const clean = Number.isInteger(val) ? val : val.toFixed(1).replace(/\.0$/, '');
                return `ลด ${clean}%`;
            }
            return `ลด ฿${Math.round(val)}`;
        }

        function computePromoDiscountFromCart(promo, subtotal) {
            if (!promo) return { eligibleSubtotal: 0, discount: 0, valid: false, reason: '' };
            let eligible = Math.max(0, Number(subtotal) || 0);
            if (promo.apply_scope === 'selected') {
                const allowed = new Set((promo.product_ids || []).map(Number));
                eligible = cart.reduce((sum, item) => {
                    if (!allowed.has(Number(item.product_id))) return sum;
                    return sum + (Number(item.unit_price) * Number(item.quantity));
                }, 0);
                if (eligible <= 0) {
                    return { eligibleSubtotal: 0, discount: 0, valid: false, reason: 'ตะกร้ายังไม่มีเมนูที่ร่วมรายการโปรโมชั่นนี้' };
                }
            }
            const minOrder = Number(promo.min_order_amount || 0);
            if (minOrder > 0 && eligible + 0.001 < minOrder) {
                return { eligibleSubtotal: eligible, discount: 0, valid: false, reason: `ขั้นต่ำ ฿${Math.round(minOrder)} สำหรับโปร ${promo.code}` };
            }
            const val = Number(promo.discount_value || 0);
            let disc = promo.discount_type === 'percent' ? (eligible * (Math.min(100, val) / 100)) : val;
            if (promo.discount_type === 'percent' && Number(promo.max_discount_baht || 0) > 0) {
                disc = Math.min(disc, Number(promo.max_discount_baht));
            }
            disc = Math.round(Math.min(disc, eligible) * 100) / 100;
            return { eligibleSubtotal: eligible, discount: disc, valid: disc > 0, reason: '' };
        }

        function computeCurrentDiscount(subtotal) {
            if (!activeCoupon) return 0;
            const matched = findActivePromoByCode(activeCoupon);
            if (matched) {
                return computePromoDiscountFromCart(matched, subtotal).discount;
            }
            if (activeCouponCustomDiscount !== null && activeCouponCustomDiscount > 0) {
                return Math.min(activeCouponCustomDiscount, subtotal);
            }
            if (!PROMO_CONFIG?.has_custom) {
                if (activeCoupon === 'DISC10' && subtotal >= 150) return 10;
                if (activeCoupon === 'DISC20' && subtotal >= 300) return 20;
            }
            return 0;
        }

        // Coupons & Point Vouchers
        async function claimAndApplyCoupon(code) {
            const cleanCode = String(code || '').trim().toUpperCase();
            if (!cleanCode) return;
            const inputEl = document.getElementById('cart-coupon-input');
            if (inputEl) inputEl.value = cleanCode;

            const matched = findActivePromoByCode(cleanCode);
            if (matched) {
                activeCoupon = cleanCode;
                activeCouponCustomDiscount = null;
                document.querySelectorAll('[id^="coupon-text-"]').forEach(el => {
                    const elCode = el.id.replace('coupon-text-', '').toUpperCase();
                    el.innerText = elCode === cleanCode ? 'เก็บแล้ว ✓' : 'เก็บคูปอง';
                });
                updateCartUI();
                const subtotal = cart.reduce((sum, item) => sum + (item.unit_price * item.quantity), 0);
                const calc = computePromoDiscountFromCart(matched, subtotal);
                if (cart.length > 0 && !calc.valid && calc.reason) {
                    showToast(`เก็บโค้ด ${cleanCode} แล้ว (${calc.reason})`);
                } else {
                    showToast(`เก็บคูปอง ${cleanCode} (${formatPromoDiscountText(matched)}) เรียบร้อยแล้ว`);
                }
                return;
            }

            if (!PROMO_CONFIG?.has_custom && (cleanCode === 'DISC10' || cleanCode === 'DISC20')) {
                activeCoupon = cleanCode;
                activeCouponCustomDiscount = null;
                const text10 = document.getElementById('coupon-text-DISC10');
                const text20 = document.getElementById('coupon-text-DISC20');
                if (text10) text10.innerText = cleanCode === 'DISC10' ? 'เก็บแล้ว ✓' : 'เก็บคูปอง';
                if (text20) text20.innerText = cleanCode === 'DISC20' ? 'เก็บแล้ว ✓' : 'เก็บคูปอง';
                updateCartUI();
                showToast('เก็บคูปอง ' + cleanCode + ' เรียบร้อยแล้ว');
                return;
            }

            await validateAndApplyServerCoupon(cleanCode);
        }

        async function validateAndApplyServerCoupon(cleanCode) {
            const subtotal = cart.reduce((sum, item) => sum + (item.unit_price * item.quantity), 0);
            const itemsPayload = cart.map(item => ({
                product_id: item.product_id,
                quantity: item.quantity,
                unit_price: item.unit_price,
            }));
            try {
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                const res = await fetch(STORE_VALIDATE_COUPON_URL, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify({ coupon_code: cleanCode, subtotal, items: itemsPayload })
                });
                const data = await res.json();
                if (res.ok && data.valid) {
                    activeCoupon = data.code || cleanCode;
                    activeCouponCustomDiscount = findActivePromoByCode(activeCoupon) ? null : Number(data.discount || 0);
                    updateCartUI();
                    showToast(data.message || ('ใช้คูปอง ' + activeCoupon + ' เรียบร้อยแล้ว'));
                } else {
                    showToast(data.message || 'ไม่พบโค้ดส่วนลดนี้');
                }
            } catch (e) {
                showToast('ไม่สามารถตรวจสอบโค้ดส่วนลดได้');
            }
        }

        async function applyCustomCoupon() {
            const val = (document.getElementById('cart-coupon-input')?.value || '').trim().toUpperCase();
            if (!val) {
                showToast('กรุณากรอกโค้ดส่วนลด');
                return;
            }
            if (findActivePromoByCode(val) || (!PROMO_CONFIG?.has_custom && (val === 'DISC10' || val === 'DISC20'))) {
                await claimAndApplyCoupon(val);
            } else {
                await validateAndApplyServerCoupon(val);
            }
        }

        // Checkout Modal & Real Order Submission
        function openCheckoutModal() {
            if (cart.length === 0) {
                showToast('กรุณาเลือกเมนูอาหารลงตะกร้าก่อนสั่งซื้อ');
                return;
            }
            updateCartUI();
            if (!document.getElementById('cust-name')?.value.trim() || !document.getElementById('cust-phone')?.value.trim()) {
                verifyCustomerProfileByIpOnLoad();
            }
            document.getElementById('checkout-modal').classList.remove('hidden');
        }

        function closeCheckoutModal() {
            document.getElementById('checkout-modal').classList.add('hidden');
        }

        let STORE_PROMPTPAY_PAYLOAD = @json($promptPaySettings['payload'] ?? '0891234567');

        function syncOnlinePromptPaySettings(pp) {
            if (!pp || !pp.payload) return;
            STORE_PROMPTPAY_PAYLOAD = pp.payload;
            const elStore = document.getElementById('qr-store-name');
            const elNo = document.getElementById('qr-account-no');
            const elName = document.getElementById('qr-account-name');
            const elNote = document.getElementById('qr-receipt-note');
            if (elStore && pp.store_name) elStore.textContent = pp.store_name;
            if (elNo && pp.account_no) elNo.textContent = pp.account_no;
            if (elName && pp.account_name) elName.textContent = pp.account_name;
            if (elNote && pp.receipt_note) elNote.textContent = pp.receipt_note;
        }

        function haversineDistanceKm(lat1, lng1, lat2, lng2) {
            const R = 6371.0;
            const toRad = d => (d * Math.PI) / 180;
            const dLat = toRad(lat2 - lat1);
            const dLng = toRad(lng2 - lng1);
            const a = Math.sin(dLat / 2) * Math.sin(dLat / 2)
                + Math.cos(toRad(lat1)) * Math.cos(toRad(lat2))
                * Math.sin(dLng / 2) * Math.sin(dLng / 2);
            const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(Math.max(0, 1 - a)));
            return Math.round(R * c * 100) / 100;
        }

        function calculateDeliveryFeeClient(distanceKm, cfgOverride = null) {
            const cfg = cfgOverride || STORE_META.delivery_config || {};
            const dist = Math.max(0, Number(distanceKm) || 0);
            const maxKm = Number(cfg.max_km || 0);
            const exceedsMax = maxKm > 0 && dist > maxKm;
            if (cfg.enabled === false) {
                return { distanceKm: dist, fee: 0, isFree: true, exceedsMax };
            }
            const freeKm = Math.max(0, Number(cfg.free_km || 0));
            if (dist <= freeKm) {
                return { distanceKm: dist, fee: 0, isFree: true, exceedsMax };
            }
            const excess = dist - freeKm;
            const billableExcess = cfg.rounding_mode === 'exact' ? excess : Math.ceil(excess - 1e-9);
            const effectiveEnd = freeKm + billableExcess;
            const rawTiers = Array.isArray(cfg.tiers) && cfg.tiers.length > 0
                ? [...cfg.tiers].sort((a, b) => {
                    const au = a.up_to_km === null || a.up_to_km === '' || a.up_to_km === undefined ? Infinity : Number(a.up_to_km);
                    const bu = b.up_to_km === null || b.up_to_km === '' || b.up_to_km === undefined ? Infinity : Number(b.up_to_km);
                    return au - bu;
                })
                : [{ up_to_km: null, rate_per_km: Number(cfg.rate_per_km || 0) }];

            let fee = Math.max(0, Number(cfg.base_fee || 0));
            let cursor = freeKm;
            let matchedAny = false;
            rawTiers.forEach(t => {
                if (cursor >= effectiveEnd) return;
                const upTo = t.up_to_km === null || t.up_to_km === '' || t.up_to_km === undefined ? Infinity : Number(t.up_to_km);
                const rate = Math.max(0, Number(t.rate_per_km || 0));
                const segEnd = Math.min(upTo, effectiveEnd);
                if (segEnd > cursor) {
                    fee += (segEnd - cursor) * rate;
                    cursor = segEnd;
                    matchedAny = true;
                }
            });
            if (!matchedAny || cursor < effectiveEnd) {
                fee += (effectiveEnd - cursor) * Math.max(0, Number(cfg.rate_per_km || 0));
            }
            const finalFee = Math.round(fee);
            return { distanceKm: dist, fee: finalFee, isFree: finalFee <= 0, exceedsMax };
        }

        function getOnlineOrderTotals() {
            const totalSticks = cart.reduce((sum, item) => sum + item.quantity, 0);
            const subtotal = cart.reduce((sum, item) => sum + (item.unit_price * item.quantity), 0);
            const discount = computeCurrentDiscount(subtotal);

            let shipping = 0;
            let distanceKm = null;
            let exceedsMax = false;
            if (orderingMethod === 'delivery') {
                const cLat = document.getElementById('cust-lat')?.value;
                const cLng = document.getElementById('cust-lng')?.value;
                if (cLat && cLng && STORE_META.store_lat && STORE_META.store_lng) {
                    distanceKm = haversineDistanceKm(Number(STORE_META.store_lat), Number(STORE_META.store_lng), Number(cLat), Number(cLng));
                    const calc = calculateDeliveryFeeClient(distanceKm);
                    shipping = calc.fee;
                    exceedsMax = calc.exceedsMax;
                }
            }
            const grandTotal = Math.max(0, subtotal - discount + shipping);
            return { totalSticks, subtotal, discount, shipping, distanceKm, exceedsMax, grandTotal };
        }

        function crc16Ccitt(payload) {
            let crc = 0xFFFF;
            for (let i = 0; i < payload.length; i++) {
                crc ^= (payload.charCodeAt(i) & 0xFF) << 8;
                for (let bit = 0; bit < 8; bit++) {
                    if ((crc & 0x8000) !== 0) {
                        crc = ((crc << 1) ^ 0x1021) & 0xFFFF;
                    } else {
                        crc = (crc << 1) & 0xFFFF;
                    }
                }
            }
            return crc.toString(16).toUpperCase().padStart(4, '0');
        }

        function emvTlv(tag, value) {
            const len = String(value.length).padStart(2, '0');
            return `${tag}${len}${value}`;
        }

        function parseEmvTlvTags(emv) {
            const tags = [];
            let i = 0;
            while (i + 4 <= emv.length) {
                const tag = emv.slice(i, i + 2);
                const len = parseInt(emv.slice(i + 2, i + 4), 10);
                if (Number.isNaN(len) || i + 4 + len > emv.length) break;
                const val = emv.slice(i + 4, i + 4 + len);
                tags.push({ tag, val });
                i += 4 + len;
            }
            return tags;
        }

        function generatePromptPayEmvPayload(basePayloadOrPhone, amount) {
            const raw = String(basePayloadOrPhone || '').trim();
            const numericAmount = Number(amount || 0);

            if (raw.startsWith('000201') && raw.length > 20) {
                const tags = parseEmvTlvTags(raw).filter(t => t.tag !== '54' && t.tag !== '63');
                let out = '';
                let insertedAmount = false;
                for (const t of tags) {
                    const val = (t.tag === '01') ? (numericAmount > 0 ? '12' : '11') : t.val;
                    out += emvTlv(t.tag, val);
                    if (t.tag === '53' && numericAmount > 0) {
                        out += emvTlv('54', numericAmount.toFixed(2));
                        insertedAmount = true;
                    }
                }
                if (!insertedAmount && numericAmount > 0) {
                    out += emvTlv('54', numericAmount.toFixed(2));
                }
                out += '6304';
                return out + crc16Ccitt(out);
            }

            const clean = raw.replace(/[^0-9]/g, '');
            const formattedTarget = clean.startsWith('0') ? ('0066' + clean.slice(1)) : clean;
            const merchantInfo = emvTlv('00', 'A000000677010111') + emvTlv('01', formattedTarget);

            let payload = '';
            payload += emvTlv('00', '01');
            payload += emvTlv('01', numericAmount > 0 ? '12' : '11');
            payload += emvTlv('29', merchantInfo);
            payload += emvTlv('53', '764');
            if (numericAmount > 0) {
                payload += emvTlv('54', numericAmount.toFixed(2));
            }
            payload += emvTlv('58', 'TH');
            payload += '6304';

            return payload + crc16Ccitt(payload);
        }

        let __pinMap = null;
        let __pinStreetLayer = null;
        let __pinSatLayer = null;
        let __pinStoreOriginMarker = null;
        let __pinRevTimer = null;
        let __pinMapPlaceName = '';
        let __pinModalTarget = 'customer';

        function updatePinReadout(lat, lng, fetchAddr = true) {
            const latStr = Number(lat).toFixed(6);
            const lngStr = Number(lng).toFixed(6);
            const readout = document.getElementById('pin-coords-readout');
            if (readout) readout.textContent = `${latStr}, ${lngStr}`;
            const gLink = document.getElementById('pin-preview-google');
            const aLink = document.getElementById('pin-preview-apple');
            const sLat = Number(STORE_META.store_lat || 6.5986936);
            const sLng = Number(STORE_META.store_lng || 101.3435207);
            if (__pinModalTarget === 'store') {
                if (gLink) gLink.href = `https://www.google.com/maps/search/?api=1&query=${latStr},${lngStr}`;
                if (aLink) aLink.href = `https://maps.apple.com/?ll=${latStr},${lngStr}&q=${encodeURIComponent(STORE_META.name || 'Store')}`;
                document.getElementById('pin-distance-fee-preview')?.classList.add('hidden');
            } else {
                if (gLink) gLink.href = `https://www.google.com/maps/dir/?api=1&origin=${sLat},${sLng}&destination=${latStr},${lngStr}`;
                if (aLink) aLink.href = `https://maps.apple.com/?saddr=${sLat},${sLng}&daddr=${latStr},${lngStr}&dirflg=d`;
                const dist = haversineDistanceKm(sLat, sLng, Number(lat), Number(lng));
                const feeRes = calculateDeliveryFeeClient(dist);
                const prevWrap = document.getElementById('pin-distance-fee-preview');
                const prevTxt = document.getElementById('pin-distance-fee-text');
                if (prevWrap && prevTxt) {
                    prevWrap.classList.remove('hidden');
                    prevTxt.textContent = feeRes.exceedsMax
                        ? `${dist.toFixed(2)} กม. · เกินระยะจัดส่งสูงสุด`
                        : `${dist.toFixed(2)} กม. · ${feeRes.fee === 0 ? 'ส่งฟรี' : 'ค่าส่ง ฿' + feeRes.fee}`;
                    prevTxt.className = feeRes.exceedsMax ? 'font-bold text-rose-600' : 'font-bold text-slate-950';
                }
            }

            if (fetchAddr) {
                clearTimeout(__pinRevTimer);
                __pinRevTimer = setTimeout(async () => {
                    try {
                        const r = await fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${latStr}&lon=${lngStr}&accept-language=th`);
                        const j = await r.json();
                        if (j && j.display_name) {
                            __pinMapPlaceName = j.display_name;
                            const placeEl = document.getElementById('pin-map-place-name');
                            if (placeEl) placeEl.textContent = j.display_name;
                        }
                    } catch (e) {}
                }, 550);
            }
        }

        function setPinMapLayer(mode) {
            if (!__pinMap || !__pinStreetLayer || !__pinSatLayer) return;
            const bStreet = document.getElementById('pin-layer-street');
            const bSat = document.getElementById('pin-layer-sat');
            if (mode === 'satellite') {
                __pinMap.removeLayer(__pinStreetLayer);
                __pinSatLayer.addTo(__pinMap);
                bSat.className = 'px-2.5 py-1 rounded-md bg-slate-950 text-white cursor-pointer';
                bStreet.className = 'px-2.5 py-1 rounded-md text-slate-700 cursor-pointer';
            } else {
                __pinMap.removeLayer(__pinSatLayer);
                __pinStreetLayer.addTo(__pinMap);
                bStreet.className = 'px-2.5 py-1 rounded-md bg-slate-950 text-white cursor-pointer';
                bSat.className = 'px-2.5 py-1 rounded-md text-slate-700 cursor-pointer';
            }
        }

        function openDeliveryPinModal(target = 'customer') {
            __pinModalTarget = target === 'store' ? 'store' : 'customer';
            const modal = document.getElementById('delivery-pin-modal');
            if (!modal) return;
            modal.classList.remove('hidden');

            const extraWrap = document.getElementById('pin-extra-note-wrap');
            const confirmBtn = document.getElementById('btn-confirm-pin-modal');
            if (extraWrap) extraWrap.classList.toggle('hidden', __pinModalTarget === 'store');
            if (confirmBtn) confirmBtn.textContent = __pinModalTarget === 'store' ? 'ยืนยันพิกัดร้านนี้' : 'ยืนยันตำแหน่งจัดส่งนี้';

            const addrInp = document.getElementById('pin-address-input');
            const existingExtraNote = document.getElementById('cust-address')?.value?.trim() || '';
            if (addrInp && __pinModalTarget === 'customer') {
                addrInp.value = existingExtraNote;
            }
            const existingMapPlace = __pinModalTarget === 'store'
                ? (document.getElementById('ss-address')?.value?.trim() || STORE_META.address || '')
                : (document.getElementById('cust-map-address')?.value?.trim() || '');
            __pinMapPlaceName = existingMapPlace;
            const placeEl = document.getElementById('pin-map-place-name');
            if (placeEl) placeEl.textContent = existingMapPlace || 'เลื่อนแผนที่เพื่อเลือกตำแหน่ง';

            const sLat = Number(document.getElementById('ss-lat')?.value || STORE_META.store_lat || 6.5986936);
            const sLng = Number(document.getElementById('ss-lng')?.value || STORE_META.store_lng || 101.3435207);
            const initLat = __pinModalTarget === 'store' ? sLat : Number(document.getElementById('cust-lat')?.value || STORE_META.store_lat || 6.5986936);
            const initLng = __pinModalTarget === 'store' ? sLng : Number(document.getElementById('cust-lng')?.value || STORE_META.store_lng || 101.3435207);

            setTimeout(() => {
                if (typeof L === 'undefined') {
                    showToast('กำลังโหลดแผนที่ กรุณาลองอีกครั้ง');
                    return;
                }
                if (!__pinMap) {
                    __pinMap = L.map('delivery-pin-leaflet-map', { zoomControl: true, attributionControl: false }).setView([initLat, initLng], 16);
                    __pinStreetLayer = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19 }).addTo(__pinMap);
                    __pinSatLayer = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', { maxZoom: 19 });
                    __pinMap.on('moveend', () => {
                        const c = __pinMap.getCenter();
                        updatePinReadout(c.lat, c.lng, true);
                    });
                } else {
                    __pinMap.setView([initLat, initLng], Math.max(__pinMap.getZoom(), 16));
                }
                // Show store origin marker when customer is picking a delivery pin
                if (__pinStoreOriginMarker) {
                    __pinMap.removeLayer(__pinStoreOriginMarker);
                    __pinStoreOriginMarker = null;
                }
                if (__pinModalTarget === 'customer' && STORE_META.store_lat && STORE_META.store_lng) {
                    const icon = L.divIcon({
                        className: '',
                        html: `<div style="padding:2px 7px;border-radius:999px;background:#020617;color:#fff;border:2px solid #fff;font-size:9.5px;font-weight:900;white-space:nowrap;box-shadow:0 2px 8px rgba(0,0,0,.35);">ร้าน</div>`,
                        iconSize: [38, 22], iconAnchor: [19, 11]
                    });
                    __pinStoreOriginMarker = L.marker([Number(STORE_META.store_lat), Number(STORE_META.store_lng)], { icon }).addTo(__pinMap);
                }
                __pinMap.invalidateSize();
                updatePinReadout(initLat, initLng, !existingMapPlace);
            }, 120);
        }

        function closeDeliveryPinModal() {
            document.getElementById('delivery-pin-modal')?.classList.add('hidden');
        }

        function locateUserOnPinMap() {
            if (!navigator.geolocation) {
                showToast('อุปกรณ์นี้ไม่รองรับ GPS');
                return;
            }
            const btn = document.getElementById('btn-pin-use-gps');
            if (btn) btn.disabled = true;
            navigator.geolocation.getCurrentPosition((pos) => {
                if (btn) btn.disabled = false;
                const lat = pos.coords.latitude;
                const lng = pos.coords.longitude;
                const acc = Math.round(pos.coords.accuracy || 0);
                if (__pinMap) __pinMap.setView([lat, lng], 18);
                const badge = document.getElementById('pin-accuracy-badge');
                if (badge) {
                    badge.textContent = acc ? `แม่นยำ ~${acc} ม.` : 'จับสัญญาณ GPS แล้ว';
                    badge.classList.remove('hidden');
                }
                updatePinReadout(lat, lng, true);
            }, () => {
                if (btn) btn.disabled = false;
                showToast('กรุณาอนุญาตการเข้าถึงตำแหน่ง (GPS)');
            }, { enableHighAccuracy: true, timeout: 10000 });
        }

        async function searchPinAddress() {
            const q = document.getElementById('pin-search-input')?.value?.trim();
            if (!q) return;
            try {
                const res = await fetch(`https://nominatim.openstreetmap.org/search?format=json&limit=1&countrycodes=th&accept-language=th&q=${encodeURIComponent(q)}`);
                const list = await res.json();
                if (Array.isArray(list) && list[0]) {
                    const lat = Number(list[0].lat);
                    const lng = Number(list[0].lon);
                    if (__pinMap) __pinMap.setView([lat, lng], 17);
                    __pinMapPlaceName = list[0].display_name || q;
                    const placeEl = document.getElementById('pin-map-place-name');
                    if (placeEl) placeEl.textContent = __pinMapPlaceName;
                    updatePinReadout(lat, lng, false);
                } else {
                    showToast('ไม่พบสถานที่ที่ค้นหา ลองเลื่อนแผนที่ด้วยมือ');
                }
            } catch (e) {
                showToast('ค้นหาสถานที่ไม่ได้ชั่วคราว');
            }
        }

        function confirmDeliveryPin() {
            const fallbackLat = Number(STORE_META.store_lat || 6.5986936);
            const fallbackLng = Number(STORE_META.store_lng || 101.3435207);
            const c = __pinMap ? __pinMap.getCenter() : { lat: Number(document.getElementById('cust-lat')?.value || fallbackLat), lng: Number(document.getElementById('cust-lng')?.value || fallbackLng) };
            const lat = Number(c.lat).toFixed(7);
            const lng = Number(c.lng).toFixed(7);

            if (__pinModalTarget === 'store') {
                const placeLabel = (__pinMapPlaceName || '').trim() || document.getElementById('ss-address')?.value?.trim() || 'ปักหมุดพิกัดร้านแล้ว';
                updateStorePinPillDisplay(lat, lng, placeLabel, true);
                closeDeliveryPinModal();
                showToast(`ปักหมุดร้านแล้ว (${Number(lat).toFixed(6)}, ${Number(lng).toFixed(6)}) กดบันทึกการตั้งค่าเพื่อใช้งาน`);
                return;
            }

            const mapAddr = (__pinMapPlaceName || '').trim();
            const extraNote = document.getElementById('pin-address-input')?.value?.trim() || '';
            const dist = haversineDistanceKm(fallbackLat, fallbackLng, Number(lat), Number(lng));
            const feeRes = calculateDeliveryFeeClient(dist);
            const feeText = feeRes.exceedsMax ? 'เกินระยะส่ง' : (feeRes.fee === 0 ? 'ส่งฟรี' : `ค่าส่ง ฿${feeRes.fee}`);
            const coordsShort = `${Number(lat).toFixed(6)}, ${Number(lng).toFixed(6)} · ${dist.toFixed(2)} กม. (${feeText})`;

            document.getElementById('cust-lat').value = lat;
            document.getElementById('cust-lng').value = lng;
            const mapAddrHidden = document.getElementById('cust-map-address');
            if (mapAddrHidden) mapAddrHidden.value = mapAddr;

            // Sync customer's own landmark/extra directions directly into #cust-address (never overwritten by map geocoder)
            if (document.getElementById('cust-address')) {
                document.getElementById('cust-address').value = extraNote;
            }

            // Update pinned map bars (storefront + checkout)
            const barTitle = document.getElementById('storefront-pin-title');
            const barCoords = document.getElementById('storefront-pin-coords');
            if (barTitle) barTitle.textContent = mapAddr ? mapAddr : 'ปักหมุดตำแหน่งจัดส่งแล้ว';
            if (barCoords) barCoords.textContent = coordsShort;

            const coTitle = document.getElementById('checkout-pin-title');
            const coCoords = document.getElementById('checkout-pin-coords');
            if (coTitle) coTitle.textContent = mapAddr ? mapAddr : 'ปักหมุดตำแหน่งจัดส่งแล้ว';
            if (coCoords) coCoords.textContent = coordsShort;
            document.getElementById('btn-clear-checkout-pin')?.classList.remove('hidden');

            updateCartUI();
            closeDeliveryPinModal();
            showToast(feeRes.exceedsMax ? `ห่างจากร้าน ${dist.toFixed(2)} กม. (เกินระยะจัดส่งสูงสุด)` : `บันทึกหมุดแล้ว · ห่างจากร้าน ${dist.toFixed(2)} กม. (${feeText})`);
        }

        function pinCustomerGpsLocation() {
            openDeliveryPinModal();
        }

        function clearCustomerGpsPin() {
            document.getElementById('cust-lat').value = '';
            document.getElementById('cust-lng').value = '';
            const mapAddrHidden = document.getElementById('cust-map-address');
            if (mapAddrHidden) mapAddrHidden.value = '';
            const barTitle = document.getElementById('storefront-pin-title');
            const barCoords = document.getElementById('storefront-pin-coords');
            if (barTitle) barTitle.textContent = 'ยังไม่ได้ปักหมุดตำแหน่งจัดส่ง';
            if (barCoords) barCoords.textContent = 'กด "ปักหมุด" เพื่อระบุละติจูด / ลองจิจูด';

            const coTitle = document.getElementById('checkout-pin-title');
            const coCoords = document.getElementById('checkout-pin-coords');
            if (coTitle) coTitle.textContent = 'ยังไม่ได้ปักหมุดตำแหน่งจัดส่ง';
            if (coCoords) coCoords.textContent = 'กด "ปักหมุด" เพื่อระบุละติจูด / ลองจิจูด';
            document.getElementById('btn-clear-checkout-pin')?.classList.add('hidden');
            updateCartUI();
        }

        function onPaymentMethodChange() {
            // Kept for event hook compatibility; checkout submit button handles PromptPay QR & COD automatically.
        }

        let pendingOnlineOrder = null;
        let onlinePaymentPollTimer = null;
        let verifyTransitionTimer = null;
        let isCheckingOnlinePayment = false;

        function getCurrentCartSignature() {
            return JSON.stringify({
                items: cart.map(i => [i.product_id, i.quantity, i.cooking_type, i.spice_level, i.soup_style, i.notes]),
                coupon: activeCoupon,
                method: orderingMethod,
            });
        }

        function resetPendingOrderIfCartChanged() {
            if (pendingOnlineOrder && pendingOnlineOrder.cartSignature !== getCurrentCartSignature()) {
                stopOnlinePaymentPolling();
                pendingOnlineOrder = null;
                const badge = document.getElementById('checkout-order-no-badge');
                if (badge) badge.textContent = 'ออกเลขใหม่อัตโนมัติเมื่อยืนยัน';
            }
        }

        function stopOnlinePaymentPolling() {
            if (onlinePaymentPollTimer) {
                clearInterval(onlinePaymentPollTimer);
                onlinePaymentPollTimer = null;
            }
        }

        async function checkOnlinePaymentOnce(orderNo, queueNumber, expectedAmount) {
            if (isCheckingOnlinePayment || !orderNo) return false;
            isCheckingOnlinePayment = true;
            const statusBaseUrl = '/order/payment-status';
            const storeQS = @json(!empty($storeParams['store']) ? ('?store=' . urlencode($storeParams['store'])) : '');
            try {
                const res = await fetch(`${statusBaseUrl}/${encodeURIComponent(orderNo)}${storeQS}`, {
                    headers: { 'Accept': 'application/json' },
                    cache: 'no-store'
                });
                if (!res.ok) return false;
                const data = await res.json();
                if (data && data.paid) {
                    stopOnlinePaymentPolling();
                    pendingOnlineOrder = null;
                    showVerifiedFullAmountThenSuccess(
                        data.order_no || orderNo,
                        data.queue_number || queueNumber,
                        data.total_amount ?? expectedAmount
                    );
                    return true;
                }
            } catch (e) {
                // Silent background poll
            } finally {
                isCheckingOnlinePayment = false;
            }
            return false;
        }

        function startOnlinePaymentPolling(orderNo, queueNumber, expectedAmount = null) {
            stopOnlinePaymentPolling();

            checkOnlinePaymentOnce(orderNo, queueNumber, expectedAmount);
            onlinePaymentPollTimer = setInterval(() => {
                checkOnlinePaymentOnce(orderNo, queueNumber, expectedAmount);
            }, 1000);
        }

        // Instant check when customer switches back from banking app
        document.addEventListener('visibilitychange', () => {
            if (document.visibilityState === 'visible' && pendingOnlineOrder?.order_no) {
                checkOnlinePaymentOnce(pendingOnlineOrder.order_no, pendingOnlineOrder.queue_number, pendingOnlineOrder.total_amount);
            }
        });
        window.addEventListener('focus', () => {
            if (pendingOnlineOrder?.order_no) {
                checkOnlinePaymentOnce(pendingOnlineOrder.order_no, pendingOnlineOrder.queue_number, pendingOnlineOrder.total_amount);
            }
        });

        function openPaymentVerifyingModal(orderNo, queueNumber, expectedAmount) {
            document.getElementById('promptpay-scan-modal')?.classList.add('hidden');
            document.getElementById('verify-order-no').innerText = orderNo || '-';
            document.getElementById('verify-queue-no').innerText = queueNumber || '-';
            document.getElementById('verify-expected-amount').innerText = '฿' + Number(expectedAmount || 0).toFixed(2);
            document.getElementById('verify-state-waiting')?.classList.remove('hidden');
            document.getElementById('verify-state-success')?.classList.add('hidden');
            document.getElementById('payment-verifying-modal')?.classList.remove('hidden');
        }

        function reopenQrFromVerifying() {
            document.getElementById('payment-verifying-modal')?.classList.add('hidden');
            if (pendingOnlineOrder) {
                openPromptPayScanModal(pendingOnlineOrder.total_amount);
            }
        }

        function showVerifiedFullAmountThenSuccess(orderNo, queueNumber, paidAmount) {
            clearTimeout(verifyTransitionTimer);
            document.getElementById('promptpay-scan-modal')?.classList.add('hidden');
            document.getElementById('verified-order-no').innerText = orderNo || '-';
            document.getElementById('verified-paid-amount').innerText = Number(paidAmount || 0).toFixed(2);
            document.getElementById('verify-state-waiting')?.classList.add('hidden');
            document.getElementById('verify-state-success')?.classList.remove('hidden');
            document.getElementById('payment-verifying-modal')?.classList.remove('hidden');

            cart = [];
            activeCoupon = null;
            activeCouponCustomDiscount = null;
            pendingOnlineOrder = null;
            updateCartUI();
            const badge = document.getElementById('checkout-order-no-badge');
            if (badge) badge.textContent = 'ออกเลขใหม่อัตโนมัติเมื่อยืนยัน';

            verifyTransitionTimer = setTimeout(() => {
                document.getElementById('payment-verifying-modal')?.classList.add('hidden');
                showOnlineOrderSuccess(orderNo, queueNumber);
            }, 2500);
        }

        let lastSubmittedOrderMethod = 'delivery';
        let lastSubmittedOrderMeta = null;
        let lastSubmittedOrderReceipt = null;

        function showOnlineOrderSuccess(orderNo, queueNumber, methodOverride = null, orderMeta = null) {
            stopOnlinePaymentPolling();
            pendingOnlineOrder = null;
            closePromptPayScanModal(false);
            document.getElementById('payment-verifying-modal')?.classList.add('hidden');
            closeCheckoutModal();
            cart = [];
            activeCoupon = null;
            activeCouponCustomDiscount = null;
            updateCartUI();
            const badge = document.getElementById('checkout-order-no-badge');
            if (badge) badge.textContent = 'ออกเลขใหม่อัตโนมัติเมื่อยืนยัน';

            const meta = orderMeta || lastSubmittedOrderMeta || {};
            const nowBkk = new Date();
            const fallbackDate = (() => {
                try {
                    const parts = new Intl.DateTimeFormat('en-GB', { timeZone: 'Asia/Bangkok', day: '2-digit', month: '2-digit', year: 'numeric' }).formatToParts(nowBkk);
                    const d = parts.find(p => p.type === 'day')?.value || '01';
                    const m = parts.find(p => p.type === 'month')?.value || '01';
                    const y = String(Number(parts.find(p => p.type === 'year')?.value || nowBkk.getFullYear()) + 543);
                    return `${d}/${m}/${y}`;
                } catch (e) { return ''; }
            })();
            const fallbackTime = (() => {
                try {
                    return new Intl.DateTimeFormat('en-GB', { timeZone: 'Asia/Bangkok', hour: '2-digit', minute: '2-digit', hour12: false }).format(nowBkk);
                } catch (e) { return ''; }
            })();
            const qDigits = (String(queueNumber || '').match(/(\d+)$/) || [])[1];
            const dailyNo = meta.daily_queue_number || (qDigits ? String(parseInt(qDigits, 10)).padStart(2, '0') : '01');

            document.getElementById('success-queue-tag').innerText = queueNumber || 'G01';
            document.getElementById('success-order-no').innerText = orderNo || '-';
            const dqEl = document.getElementById('success-daily-queue');
            const dtEl = document.getElementById('success-order-date');
            const tmEl = document.getElementById('success-order-time');
            if (dqEl) dqEl.textContent = '#' + dailyNo;
            if (dtEl) dtEl.textContent = meta.order_date_th || fallbackDate;
            if (tmEl) tmEl.innerHTML = `${meta.order_time_th || fallbackTime} <span class="text-[11px] font-extrabold text-slate-600">น.</span>`;

            // Show Store Map Card automatically when order method is "รับที่ร้าน" (pickup)
            const completedMethod = methodOverride || lastSubmittedOrderMethod || orderingMethod;
            const mapCard = document.getElementById('success-pickup-store-map-card');
            if (mapCard) {
                if (completedMethod === 'pickup') {
                    syncStoreInfoDom();
                    mapCard.classList.remove('hidden');
                } else {
                    mapCard.classList.add('hidden');
                }
            }

            const chatBaseUrl = STORE_CHAT_URL;
            const chatTrackSep = chatBaseUrl.includes('?') ? '&' : '?';
            const chatTrackParams = new URLSearchParams({ order_no: orderNo || '' });
            if (new URLSearchParams(window.location.search).has('hub')) {
                chatTrackParams.set('hub', '1');
            }
            document.getElementById('success-track-link').href = chatBaseUrl + chatTrackSep + chatTrackParams.toString();
            document.getElementById('success-modal').classList.remove('hidden');

            // Notify sibling frames (Chat & Rewards) silently via hub event bus — zero iframe reload!
            try {
                window.parent?.postMessage({
                    type: 'online_order_created',
                    order_no: orderNo || '',
                    queue_number: queueNumber || 'G01',
                    daily_queue_number: dailyNo,
                    order_date_th: meta.order_date_th || fallbackDate,
                    order_time_th: meta.order_time_th || fallbackTime,
                    customer_phone: document.getElementById('cust-phone')?.value?.trim() || '',
                    silent: true,
                }, '*');
            } catch (e) {}
        }

        function openPromptPayScanModal(lockedAmountOverride = null) {
            if (cart.length === 0) return;
            const { totalSticks, subtotal, discount, shipping, grandTotal } = getOnlineOrderTotals();
            const finalAmount = lockedAmountOverride !== null ? Number(lockedAmountOverride) : grandTotal;

            const orderNoText = pendingOnlineOrder?.order_no || '-';
            const elHeaderOrder = document.getElementById('qr-header-order-no');
            if (elHeaderOrder) elHeaderOrder.innerText = orderNoText;

            document.getElementById('qr-summary-sticks').innerText = totalSticks;
            document.getElementById('qr-summary-subtotal').innerText = '฿' + subtotal.toFixed(0);
            document.getElementById('qr-summary-discount').innerText = '-฿' + discount.toFixed(0);
            document.getElementById('qr-summary-method').innerText = orderingMethod === 'delivery' ? 'สั่งเดลิเวอรี่' : 'รับที่ร้าน';
            document.getElementById('qr-summary-shipping').innerText = (shipping === 0 ? 'ฟรี' : ('฿' + shipping.toFixed(0))) + (totalsOrDistLabel(getOnlineOrderTotals()));
            document.getElementById('qr-summary-grand-total').innerText = '฿' + finalAmount.toFixed(2);

            const emvPayload = generatePromptPayEmvPayload(STORE_PROMPTPAY_PAYLOAD, finalAmount);
            const qrImg = document.getElementById('online-promptpay-qr-img');
            if (qrImg) {
                qrImg.src = `https://api.qrserver.com/v1/create-qr-code/?size=280x280&margin=8&data=${encodeURIComponent(emvPayload)}`;
            }

            document.getElementById('promptpay-scan-modal')?.classList.remove('hidden');
        }

        function closePromptPayScanModal(stopPoll = true) {
            if (stopPoll) stopOnlinePaymentPolling();
            document.getElementById('promptpay-scan-modal')?.classList.add('hidden');
        }

        function validateOnlineOrderFields() {
            const name = document.getElementById('cust-name')?.value.trim();
            const phone = document.getElementById('cust-phone')?.value.trim();
            const extraNote = document.getElementById('cust-address')?.value.trim() || '';
            const hasPin = Boolean(document.getElementById('cust-lat')?.value && document.getElementById('cust-lng')?.value);

            if (!name) { showToast('กรุณาระบุชื่อผู้สั่งอาหาร'); document.getElementById('cust-name')?.focus(); return false; }
            if (!phone) { showToast('กรุณาระบุเบอร์โทรศัพท์'); document.getElementById('cust-phone')?.focus(); return false; }
            if (orderingMethod === 'delivery' && !hasPin && !extraNote) {
                showToast('กรุณาปักหมุดแผนที่ หรือระบุรายละเอียดจุดส่ง');
                openDeliveryPinModal();
                return false;
            }
            if (orderingMethod === 'pickup' && preorderTimeMode === 'custom') {
                const arrTime = document.getElementById('preorder-arrival-time')?.value?.trim();
                if (!arrTime) {
                    showToast('กรุณาเลือกเวลาที่จะมาที่ร้าน');
                    document.getElementById('preorder-arrival-time')?.focus();
                    return false;
                }
            }
            return true;
        }

        async function openOrCreatePromptPayOrder() {
            if (cart.length === 0) return;
            if (!validateOnlineOrderFields()) return;
            resetPendingOrderIfCartChanged();

            if (pendingOnlineOrder && pendingOnlineOrder.order_no) {
                openPromptPayScanModal(pendingOnlineOrder.total_amount);
                startOnlinePaymentPolling(pendingOnlineOrder.order_no, pendingOnlineOrder.queue_number, pendingOnlineOrder.total_amount);
                return;
            }
            await executeSubmitOnlineOrder(true);
        }

        async function submitOnlineOrder() {
            if (cart.length === 0) return;
            if (!validateOnlineOrderFields()) return;
            resetPendingOrderIfCartChanged();

            // สั่งหน้าร้าน -> ส่งไปที่บิลร่างใน POS ก่อนเสมอ รอพนักงานอนุมัติหรือแก้ไข
            if (orderingMethod === 'booking') {
                await executeSubmitOnlineOrder(false);
                return;
            }

            const paymentMethod = document.querySelector('input[name="payment_method"]:checked')?.value || 'promptpay';
            if (paymentMethod === 'promptpay') {
                if (pendingOnlineOrder && pendingOnlineOrder.order_no) {
                    openPromptPayScanModal(pendingOnlineOrder.total_amount);
                    startOnlinePaymentPolling(pendingOnlineOrder.order_no, pendingOnlineOrder.queue_number, pendingOnlineOrder.total_amount);
                    return;
                }
                await executeSubmitOnlineOrder(true);
                return;
            }

            await executeSubmitOnlineOrder(false);
        }

        async function confirmPromptPayAndSubmit() {
            if (pendingOnlineOrder && pendingOnlineOrder.order_no) {
                const { order_no, queue_number, total_amount } = pendingOnlineOrder;
                openPaymentVerifyingModal(order_no, queue_number, total_amount);
                startOnlinePaymentPolling(order_no, queue_number, total_amount);
                return;
            }
            if (!validateOnlineOrderFields()) {
                closePromptPayScanModal();
                return;
            }
            await executeSubmitOnlineOrder(true);
        }

        async function executeSubmitOnlineOrder(awaitingPayment = false) {
            if (cart.length === 0) return;
            const name = document.getElementById('cust-name')?.value.trim();
            const phone = document.getElementById('cust-phone')?.value.trim();
            const address = document.getElementById('cust-address')?.value.trim();
            const arrivalTimeVal = document.getElementById('preorder-arrival-time')?.value?.trim() || '';
            const preorderNoteVal = document.getElementById('preorder-note')?.value?.trim() || '';
            const bookingTimeVal = document.getElementById('booking-arrival-time')?.value?.trim() || '';
            const bookingNoteVal = document.getElementById('booking-note')?.value?.trim() || '';
            const validQrTableNo = (window.__QR_TABLE_CONTEXT__ && window.__QR_TABLE_CONTEXT__.valid && window.__QR_TABLE_CONTEXT__.table_no)
                ? String(window.__QR_TABLE_CONTEXT__.table_no)
                : '';
            const selectedTableNo = orderingMethod === 'pickup'
                ? (preorderSelectedTable || validQrTableNo)
                : validQrTableNo;
            const timePart = orderingMethod === 'pickup'
                ? (preorderTimeMode === 'custom' && arrivalTimeVal ? `สั่งล่วงหน้า ${arrivalTimeVal} น.` : 'รับทันที (~15-20 นาที)')
                : (orderingMethod === 'booking'
                    ? `สั่งหน้าร้าน (รออนุมัติ)${bookingTimeVal ? ` · ${bookingTimeVal} น.` : ''}`
                    : '');
            const pickupTime = orderingMethod === 'pickup'
                ? `${selectedTableNo ? `โต๊ะ ${selectedTableNo} · ` : ''}${timePart}`
                : (orderingMethod === 'booking'
                    ? `${validQrTableNo ? `โต๊ะ ${validQrTableNo} · ` : ''}${timePart}`
                    : 'ทันที (~15-20 นาที)');
            const paymentMethod = document.querySelector('input[name="payment_method"]:checked')?.value || 'promptpay';

            const btn = document.getElementById('btn-submit-order');
            const spinner = document.getElementById('submit-btn-spinner');
            const qrBtn = document.getElementById('btn-qr-confirm-paid');
            const qrSpinner = document.getElementById('qr-confirm-btn-spinner');
            if (btn) btn.disabled = true;
            if (spinner) spinner.classList.remove('hidden');
            if (qrBtn) qrBtn.disabled = true;
            if (qrSpinner) qrSpinner.classList.remove('hidden');

            const qrTablePrefix = validQrTableNo ? `โต๊ะ ${validQrTableNo} · ` : '';

            const custLatVal = document.getElementById('cust-lat')?.value;
            const custLngVal = document.getElementById('cust-lng')?.value;
            const mapAddrVal = document.getElementById('cust-map-address')?.value?.trim() || '';
            const combinedDeliveryAddr = [mapAddrVal, address].filter(Boolean).join(' · ') || (custLatVal ? `${Number(custLatVal).toFixed(6)}, ${Number(custLngVal).toFixed(6)}` : '');
            const orderTotalsNow = getOnlineOrderTotals();
            if (orderingMethod === 'delivery' && orderTotalsNow.exceedsMax) {
                showToast('ตำแหน่งจัดส่งเกินระยะสูงสุดของร้าน กรุณาเลือกจุดส่งใหม่');
                openDeliveryPinModal('customer');
                return;
            }
            const activeNote = orderingMethod === 'pickup' ? preorderNoteVal : (orderingMethod === 'booking' ? bookingNoteVal : '');
            const composedNotes = orderingMethod === 'delivery'
                ? ('จัดส่งที่: ' + combinedDeliveryAddr)
                : [
                    orderingMethod === 'pickup' ? 'รับที่ร้าน/สั่งล่วงหน้า' : 'สั่งหน้าร้าน',
                    timePart,
                    selectedTableNo ? `โต๊ะ ${selectedTableNo}` : '',
                    activeNote ? `หมายเหตุ: ${activeNote}` : '',
                ].filter(Boolean).join(' · ').slice(0, 250);
            const payload = {
                customer_name: name,
                customer_phone: phone,
                ordering_method: orderingMethod,
                customer_address: orderingMethod === 'delivery' ? (address || '') : '',
                delivery_address: orderingMethod === 'delivery' ? combinedDeliveryAddr : '',
                delivery_lat: (orderingMethod === 'delivery' && custLatVal) ? Number(custLatVal) : null,
                delivery_lng: (orderingMethod === 'delivery' && custLngVal) ? Number(custLngVal) : null,
                delivery_fee: orderingMethod === 'delivery' ? orderTotalsNow.shipping : 0,
                pickup_time: orderingMethod === 'delivery' ? (qrTablePrefix + 'เดลิเวอรี่: ' + combinedDeliveryAddr) : pickupTime,
                table_number: selectedTableNo || null,
                table_source: selectedTableNo ? (selectedTableNo === validQrTableNo && preorderTableSource === 'qr' ? 'qr' : 'preorder') : null,
                arrival_time: orderingMethod === 'pickup' ? (preorderTimeMode === 'custom' ? arrivalTimeVal : 'now') : (orderingMethod === 'booking' ? bookingTimeVal : null),
                preorder_note: activeNote || null,
                awaiting_payment: Boolean(awaitingPayment),
                is_cod: paymentMethod === 'cod',
                items: cart.map(item => ({
                    product_id: item.product_id,
                    quantity: item.quantity,
                    cooking_type: item.cooking_type,
                    grill_style: 'brush',
                    soup_style: item.soup_style || (item.cooking_type === 'soup' ? 'mala_rich' : null),
                    spiciness_level: item.spice_level || 'medium',
                    special_instructions: item.notes || null,
                })),
                coupon_code: activeCoupon,
                payment_method: paymentMethod,
                device_key: getOrCreateCustomerDeviceKey(),
                notes: composedNotes,
            };

            try {
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                const res = await fetch(STORE_SUBMIT_ORDER_URL, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: JSON.stringify(payload)
                });
                const result = await res.json();
                if (res.ok && result.success) {
                    if (result.promptpay_settings) {
                        syncOnlinePromptPaySettings(result.promptpay_settings);
                    }
                    lastSubmittedOrderMethod = orderingMethod;
                    lastSubmittedOrderMeta = {
                        daily_queue_number: result.daily_queue_number || null,
                        order_date_th: result.order_date_th || null,
                        order_time_th: result.order_time_th || null,
                    };
                    // Snapshot full order receipt BEFORE cart clears (used for downloadable Bill + QR Code Map PNG)
                    lastSubmittedOrderReceipt = {
                        order_no: result.order_no || '',
                        queue_number: result.queue_number || 'G01',
                        daily_queue_number: result.daily_queue_number || null,
                        order_date_th: result.order_date_th || null,
                        order_time_th: result.order_time_th || null,
                        customer_name: name || 'ลูกค้า',
                        customer_phone: phone || '',
                        pickup_time: pickupTime || 'รับที่ร้าน',
                        method: orderingMethod,
                        coupon_code: activeCoupon || '',
                        discount: Number(orderTotalsNow.discount || 0),
                        subtotal: Number(orderTotalsNow.subtotal || 0),
                        shipping: orderingMethod === 'delivery' ? Number(orderTotalsNow.shipping || 0) : 0,
                        total_amount: Number(result.total_amount ?? orderTotalsNow.grandTotal ?? 0),
                        payment_method: paymentMethod,
                        is_cod: paymentMethod === 'cod',
                        items: cart.map(item => ({
                            name: item.name || 'เมนู',
                            quantity: Number(item.quantity || 1),
                            option_label: item.option_label || item.notes || '',
                            subtotal: Number(item.unit_price || 0) * Number(item.quantity || 1),
                        })),
                    };
                    if (awaitingPayment && result.awaiting_payment) {
                        pendingOnlineOrder = {
                            order_no: result.order_no,
                            queue_number: result.queue_number || 'G01',
                            total_amount: result.total_amount,
                            method: orderingMethod,
                            cartSignature: getCurrentCartSignature(),
                        };
                        const badge = document.getElementById('checkout-order-no-badge');
                        if (badge) badge.textContent = result.order_no;
                        openPromptPayScanModal(result.total_amount);
                        startOnlinePaymentPolling(result.order_no, result.queue_number || 'G01', result.total_amount);
                    } else {
                        pendingOnlineOrder = null;
                        showOnlineOrderSuccess(result.order_no, result.queue_number || 'G01', orderingMethod, lastSubmittedOrderMeta);
                    }
                } else {
                    showToast(result.message || 'ไม่สามารถส่งออเดอร์ได้ กรุณาลองใหม่');
                }
            } catch (e) {
                showToast('เกิดข้อผิดพลาดในการเชื่อมต่อ');
            } finally {
                if (btn) btn.disabled = false;
                if (spinner) spinner.classList.add('hidden');
                if (qrBtn) qrBtn.disabled = false;
                if (qrSpinner) qrSpinner.classList.add('hidden');
            }
        }

        function resetAfterSuccess() {
            document.getElementById('success-modal').classList.add('hidden');
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        // Modals & Actions
        function openReviewsModal() { document.getElementById('reviews-modal')?.classList.remove('hidden'); }
        function closeReviewsModal() { document.getElementById('reviews-modal')?.classList.add('hidden'); }
        function totalsOrDistLabel(t) {
            return (t && t.distanceKm !== null) ? ` (${t.distanceKm.toFixed(2)} กม.)` : '';
        }

        function openStoreInfoModal() {
            syncStoreInfoDom();
            document.getElementById('store-info-modal')?.classList.remove('hidden');
        }
        function closeStoreInfoModal() { document.getElementById('store-info-modal')?.classList.add('hidden'); }

        function openStoreMapChooser(overrideCoords = null) {
            const lat = Number(overrideCoords?.lat ?? STORE_META.store_lat ?? 6.5986936);
            const lng = Number(overrideCoords?.lng ?? STORE_META.store_lng ?? 101.3435207);
            const gHref = (!overrideCoords && STORE_META.map_url && STORE_META.map_url.trim())
                ? STORE_META.map_url.trim()
                : `https://www.google.com/maps/search/?api=1&query=${lat},${lng}`;
            const aHref = `https://maps.apple.com/?ll=${lat},${lng}&q=${encodeURIComponent(STORE_META.name || 'TRUST.')}`;
            const coordsEl = document.getElementById('map-chooser-coords');
            const gEl = document.getElementById('map-chooser-google');
            const aEl = document.getElementById('map-chooser-apple');
            if (coordsEl) coordsEl.textContent = `${lat.toFixed(6)}, ${lng.toFixed(6)}`;
            if (gEl) gEl.href = gHref;
            if (aEl) aEl.href = aHref;
            document.getElementById('store-map-chooser-modal')?.classList.remove('hidden');
        }
        function previewStoreSettingsPin() {
            const lat = Number(document.getElementById('ss-lat')?.value || STORE_META.store_lat || 6.5986936);
            const lng = Number(document.getElementById('ss-lng')?.value || STORE_META.store_lng || 101.3435207);
            openStoreMapChooser({ lat, lng });
        }
        function updateStorePinPillDisplay(lat, lng, titleOverride = '', updateMapUrl = false) {
            const latNum = Number(lat);
            const lngNum = Number(lng);
            const latFixed = latNum.toFixed(7);
            const lngFixed = lngNum.toFixed(7);
            const ssLat = document.getElementById('ss-lat');
            const ssLng = document.getElementById('ss-lng');
            const ssUrl = document.getElementById('ss-map-url');
            const pinTitle = document.getElementById('ss-pin-title');
            const pinCoords = document.getElementById('ss-pin-coords');
            if (ssLat) ssLat.value = latFixed;
            if (ssLng) ssLng.value = lngFixed;
            if (updateMapUrl && ssUrl) {
                ssUrl.value = `https://www.google.com/maps/search/?api=1&query=${latFixed},${lngFixed}`;
            }
            if (pinTitle && titleOverride) pinTitle.textContent = titleOverride;
            if (pinCoords) pinCoords.textContent = `${latNum.toFixed(6)}, ${lngNum.toFixed(6)}`;
        }
        function closeStoreMapChooser() {
            document.getElementById('store-map-chooser-modal')?.classList.add('hidden');
        }
        function getCanonicalStoreMapUrl() {
            const lat = Number(STORE_META.store_lat || 6.5986936);
            const lng = Number(STORE_META.store_lng || 101.3435207);
            return (STORE_META.map_url && String(STORE_META.map_url).trim())
                ? String(STORE_META.map_url).trim()
                : `https://www.google.com/maps/search/?api=1&query=${lat},${lng}`;
        }

        async function copyTextWithFallback(text) {
            try {
                await navigator.clipboard.writeText(text);
                return true;
            } catch (e) {
                try {
                    const ta = document.createElement('textarea');
                    ta.value = text;
                    ta.style.position = 'fixed';
                    ta.style.opacity = '0';
                    document.body.appendChild(ta);
                    ta.select();
                    const ok = document.execCommand('copy');
                    ta.remove();
                    return ok;
                } catch (e2) {
                    return false;
                }
            }
        }

        async function copyStoreMapCoords() {
            const lat = Number(STORE_META.store_lat || 6.5986936).toFixed(7);
            const lng = Number(STORE_META.store_lng || 101.3435207).toFixed(7);
            const ok = await copyTextWithFallback(`${lat}, ${lng}`);
            showToast(ok ? `คัดลอกพิกัดร้านแล้ว (${lat}, ${lng})` : `พิกัดร้าน: ${lat}, ${lng}`);
        }

        async function copyStoreMapLink() {
            const url = getCanonicalStoreMapUrl();
            const ok = await copyTextWithFallback(url);
            showToast(ok ? 'คัดลอกลิงก์แผนที่ร้านแล้ว' : 'ไม่สามารถคัดลอกอัตโนมัติได้ กรุณาลองใหม่');
        }

        async function shareStoreMapLink() {
            const name = STORE_META.name || 'TRUST.';
            const branch = STORE_META.branch_name || 'สาขาหลัก';
            const addr = STORE_META.address || '';
            const lat = Number(STORE_META.store_lat || 6.5986936).toFixed(6);
            const lng = Number(STORE_META.store_lng || 101.3435207).toFixed(6);
            const url = getCanonicalStoreMapUrl();
            const shareText = `แผนที่ร้าน ${name} (${branch})\n${addr}\nพิกัด: ${lat}, ${lng}`;

            if (navigator.share) {
                try {
                    await navigator.share({ title: `แผนที่ร้าน ${name}`, text: shareText, url });
                    return;
                } catch (e) {
                    if (e && e.name === 'AbortError') return;
                }
            }
            const ok = await copyTextWithFallback(`${shareText}\n${url}`);
            showToast(ok ? 'คัดลอกลิงก์แผนที่ร้านไว้แล้ว ส่งต่อให้เพื่อนได้เลย!' : 'ไม่สามารถแชร์ได้ กรุณากดคัดลอกลิงก์');
        }

        function loadCanvasImageSafe(src, timeoutMs = 4500) {
            return new Promise((resolve) => {
                if (!src) return resolve(null);
                const img = new Image();
                img.crossOrigin = 'anonymous';
                const timer = setTimeout(() => resolve(null), timeoutMs);
                img.onload = () => { clearTimeout(timer); resolve(img); };
                img.onerror = () => { clearTimeout(timer); resolve(null); };
                img.src = src;
            });
        }

        function wrapCanvasText(ctx, text, maxWidth) {
            const words = String(text || '').split(/\s+/).filter(Boolean);
            if (!words.length) return [];
            const lines = [];
            let cur = '';
            for (const w of words) {
                const test = cur ? (cur + ' ' + w) : w;
                if (ctx.measureText(test).width <= maxWidth) {
                    cur = test;
                } else {
                    if (cur) lines.push(cur);
                    // Handle long Thai strings without spaces
                    if (ctx.measureText(w).width > maxWidth) {
                        let chunk = '';
                        for (const ch of w) {
                            if (ctx.measureText(chunk + ch).width > maxWidth && chunk) {
                                lines.push(chunk);
                                chunk = ch;
                            } else {
                                chunk += ch;
                            }
                        }
                        cur = chunk;
                    } else {
                        cur = w;
                    }
                }
            }
            if (cur) lines.push(cur);
            return lines;
        }

        async function saveStoreMapCard() {
            const m = STORE_META || {};
            const name = m.name || 'TRUST.';
            const branch = m.branch_name || 'สาขาหลัก';
            const branchCount = Number(m.branch_count || 1);
            const addr = m.address || '-';
            const hours = m.hours || '-';
            const phone = m.phone || '-';
            const lat = Number(m.store_lat || 6.5986936).toFixed(6);
            const lng = Number(m.store_lng || 101.3435207).toFixed(6);
            const url = getCanonicalStoreMapUrl();
            const r = lastSubmittedOrderReceipt;

            // Persist bookmark locally in browser storage
            try {
                localStorage.setItem('saved_store_map_' + name, JSON.stringify({ name, branch, addr, hours, phone, lat, lng, url, order_no: r?.order_no || null, savedAt: new Date().toISOString() }));
            } catch (e) {}

            showToast('กำลังสร้างบิล & QR Code แผนที่นำทาง...');

            try {
                const qrUrl = `https://api.qrserver.com/v1/create-qr-code/?size=460x460&margin=6&data=${encodeURIComponent(url)}`;
                const fontsPromise = (document.fonts && document.fonts.ready)
                    ? Promise.race([document.fonts.ready, new Promise((resolve) => setTimeout(resolve, 1500))])
                    : Promise.resolve();
                const [qrImg] = await Promise.all([
                    loadCanvasImageSafe(qrUrl, 5000),
                    fontsPromise,
                ]);

                const W = 860;
                const SCALE = 2;
                const padX = 48;
                const padTop = 44;
                const padBottom = 44;
                const innerW = W - padX * 2;
                const items = Array.isArray(r?.items) ? r.items : [];
                const fontFamily = '"Prompt", "Noto Sans Thai", system-ui, -apple-system, sans-serif';

                // Measure pass so nothing clips, truncates, or stretches
                const mCanvas = document.createElement('canvas');
                mCanvas.width = 1;
                mCanvas.height = 1;
                const mCtx = mCanvas.getContext('2d');

                const itemTextW = innerW - 56 - 140;
                const measuredItems = r ? items.map((it) => {
                    mCtx.font = `bold 20px ${fontFamily}`;
                    const nameLines = wrapCanvasText(mCtx, String(it.name || '-'), itemTextW);
                    mCtx.font = `500 16px ${fontFamily}`;
                    const optLines = it.option_label ? wrapCanvasText(mCtx, String(it.option_label), itemTextW) : [];
                    const rowH = Math.max(58, nameLines.length * 26 + (optLines.length ? 4 + optLines.length * 22 : 0) + 20);
                    return { it, nameLines, optLines, rowH };
                }) : [];

                mCtx.font = `bold 21px ${fontFamily}`;
                const storeTitleLines = wrapCanvasText(mCtx, `${name}  •  ${branch} (${branchCount} สาขา)`, innerW - 52);
                mCtx.font = `500 18px ${fontFamily}`;
                const addrLines = wrapCanvasText(mCtx, `ที่ตั้ง: ${addr}`, innerW - 52).slice(0, 3);
                mCtx.font = `600 18px ${fontFamily}`;
                const hoursLines = wrapCanvasText(mCtx, `เวลาทำการ: ${hours}`, innerW - 52).slice(0, 2);
                const contactLines = wrapCanvasText(mCtx, `โทรติดต่อ: ${phone}${r?.customer_name ? `   •   ผู้สั่ง: ${r.customer_name}` : ''}`, innerW - 52).slice(0, 2);
                const storeCardH = 30
                    + storeTitleLines.length * 28 + 8
                    + addrLines.length * 25 + 10
                    + 24 + 8
                    + hoursLines.length * 26 + 4
                    + contactLines.length * 26
                    + 24;

                const qrFrame = 232;
                const txOffset = 30 + qrFrame + 32;
                const tw = innerW - txOffset - 26;
                mCtx.font = `600 18px ${fontFamily}`;
                const descLines = wrapCanvasText(mCtx, `คิวอาร์โค้ดนี้สำหรับพาโลเคชั่นไปยัง ${name} (${branch}) เปิดด้วยกล้องมือถือได้ทันที`, tw).slice(0, 4);
                const qrRightH = 34 + 22 + 36 + 38 + 16 + descLines.length * 26 + 18 + 20;
                const qBoxH = Math.max(292, qrRightH + 64);

                // Compute exact total height matching the draw pass
                let H = padTop;
                if (r) {
                    const itemsTotalH = measuredItems.reduce((sum, mi) => sum + mi.rowH, 0);
                    H += 116 + 32 + 28 + 30; // queue card + order no + divider
                    H += 42 + 36 + 36 + 38 + 26 + itemsTotalH + 14; // totals + dashed + items
                }
                H += storeCardH + 28;
                H += qBoxH + padBottom;

                const canvas = document.createElement('canvas');
                canvas.width = Math.round(W * SCALE);
                canvas.height = Math.round(H * SCALE);
                const ctx = canvas.getContext('2d');
                ctx.scale(SCALE, SCALE);
                ctx.imageSmoothingEnabled = true;
                ctx.imageSmoothingQuality = 'high';

                // Solid pure white background (clean for JPG export, no header/skyline banner)
                ctx.fillStyle = '#FFFFFF';
                ctx.fillRect(0, 0, W, H);

                let y = padTop;

                // 1. Daily Queue + Date + Prominent Time Card (no skyline header, no stepper/status)
                if (r) {
                    const qDigits = (String(r.queue_number || '').match(/(\d+)$/) || [])[1];
                    const dailyNo = r.daily_queue_number || (qDigits ? String(parseInt(qDigits, 10)).padStart(2, '0') : '01');
                    const dText = r.order_date_th || document.getElementById('success-order-date')?.textContent || '-';
                    const tText = r.order_time_th || (document.getElementById('success-order-time')?.textContent || '').replace(/\s*น\.\s*/, '').trim() || '-';

                    ctx.fillStyle = '#F8FAFC';
                    ctx.strokeStyle = '#E2E8F0';
                    ctx.lineWidth = 2;
                    ctx.beginPath();
                    ctx.roundRect(padX, y, innerW, 116, 22);
                    ctx.fill();
                    ctx.stroke();

                    // Left: Daily queue
                    ctx.fillStyle = '#64748B';
                    ctx.font = `600 17px ${fontFamily}`;
                    ctx.fillText('คิวรายวัน', padX + 26, y + 36);
                    ctx.fillStyle = '#020617';
                    ctx.font = `bold 44px ${fontFamily}`;
                    ctx.fillText('#' + dailyNo, padX + 24, y + 90);
                    const dailyNumW = ctx.measureText('#' + dailyNo).width;

                    // Black Queue Pill positioned dynamically beside daily queue number
                    const pillText = `คิว ${r.queue_number || 'G01'}`;
                    ctx.font = `bold 18px ${fontFamily}`;
                    const pillW = Math.max(104, Math.ceil(ctx.measureText(pillText).width + 32));
                    const pillX = padX + 24 + dailyNumW + 18;
                    ctx.fillStyle = '#020617';
                    ctx.beginPath();
                    ctx.roundRect(pillX, y + 54, pillW, 36, 12);
                    ctx.fill();
                    ctx.fillStyle = '#FFFFFF';
                    ctx.textAlign = 'center';
                    ctx.fillText(pillText, pillX + pillW / 2, y + 78);
                    ctx.textAlign = 'left';

                    // Divider
                    ctx.strokeStyle = '#CBD5E1';
                    ctx.lineWidth = 1.5;
                    ctx.beginPath();
                    ctx.moveTo(W - padX - 246, y + 20);
                    ctx.lineTo(W - padX - 246, y + 96);
                    ctx.stroke();

                    // Right: Date & Prominent Time
                    ctx.textAlign = 'right';
                    ctx.fillStyle = '#475569';
                    ctx.font = `600 18px ${fontFamily}`;
                    ctx.fillText(dText, W - padX - 26, y + 36);
                    ctx.fillStyle = '#020617';
                    ctx.font = `bold 40px ${fontFamily}`;
                    ctx.fillText(`${tText} น.`, W - padX - 26, y + 89);
                    ctx.textAlign = 'left';

                    y += 116 + 32;
                    ctx.fillStyle = '#64748B';
                    ctx.font = `500 18px ${fontFamily}`;
                    ctx.fillText(`Order no. ${r.order_no || '-'}`, padX, y);
                    y += 28;

                    // Thin divider
                    ctx.strokeStyle = '#F1F5F9';
                    ctx.lineWidth = 2;
                    ctx.beginPath();
                    ctx.moveTo(padX, y);
                    ctx.lineTo(W - padX, y);
                    ctx.stroke();
                    y += 30;

                    // 2. Bill Totals & Itemized Lines
                    ctx.fillStyle = '#020617';
                    ctx.font = `bold 28px ${fontFamily}`;
                    ctx.fillText(name, padX, y);
                    y += 42;

                    const payBadgeText = r.payment_method === 'promptpay' ? 'พร้อมเพย์' : (r.is_cod ? 'COD' : 'เงินสด');
                    const payDesc = r.payment_method === 'promptpay' ? 'โอนชำระแล้ว' : (r.is_cod ? 'เก็บเงินปลายทาง' : 'ชำระหน้าร้าน');

                    ctx.font = `500 20px ${fontFamily}`;
                    ctx.fillStyle = '#475569';
                    ctx.fillText('ยอดรวมสุทธิ', padX, y);
                    ctx.textAlign = 'right';
                    ctx.fillStyle = '#020617';
                    ctx.font = `bold 26px ${fontFamily}`;
                    ctx.fillText(`฿${Number(r.total_amount || 0).toFixed(2)}`, W - padX, y);
                    ctx.textAlign = 'left';
                    y += 36;

                    ctx.font = `500 20px ${fontFamily}`;
                    ctx.fillStyle = '#475569';
                    ctx.fillText('คูปอง', padX, y);
                    ctx.textAlign = 'right';
                    ctx.fillStyle = r.discount > 0 ? '#059669' : '#334155';
                    ctx.font = r.discount > 0 ? `bold 20px ${fontFamily}` : `500 20px ${fontFamily}`;
                    ctx.fillText(r.discount > 0 ? `-฿${Number(r.discount).toFixed(2)}` : 'ไม่ได้ใช้คูปอง', W - padX, y);
                    ctx.textAlign = 'left';
                    y += 36;

                    ctx.font = `500 20px ${fontFamily}`;
                    ctx.fillStyle = '#475569';
                    ctx.fillText('วิธีชำระเงิน', padX, y);
                    ctx.textAlign = 'right';
                    ctx.fillStyle = '#0F172A';
                    ctx.font = `bold 20px ${fontFamily}`;
                    ctx.fillText(`[${payBadgeText}]  ${payDesc}`, W - padX, y);
                    ctx.textAlign = 'left';
                    y += 38;

                    ctx.strokeStyle = '#E2E8F0';
                    ctx.lineWidth = 1.5;
                    ctx.setLineDash([6, 6]);
                    ctx.beginPath();
                    ctx.moveTo(padX, y - 14);
                    ctx.lineTo(W - padX, y - 14);
                    ctx.stroke();
                    ctx.setLineDash([]);
                    y += 26;

                    measuredItems.forEach(({ it, nameLines, optLines, rowH }) => {
                        // Qty box
                        ctx.fillStyle = '#FFFFFF';
                        ctx.strokeStyle = '#CBD5E1';
                        ctx.lineWidth = 2;
                        ctx.beginPath();
                        ctx.roundRect(padX, y - 12, 38, 38, 9);
                        ctx.fill();
                        ctx.stroke();
                        ctx.fillStyle = '#020617';
                        ctx.font = `bold 19px ${fontFamily}`;
                        ctx.textAlign = 'center';
                        ctx.fillText(String(it.quantity || 1), padX + 19, y + 14);
                        ctx.textAlign = 'left';

                        // Item name & option wrapped naturally (no truncation)
                        let ly = y + 10;
                        ctx.fillStyle = '#020617';
                        ctx.font = `bold 20px ${fontFamily}`;
                        nameLines.forEach((ln) => {
                            ctx.fillText(ln, padX + 56, ly);
                            ly += 26;
                        });
                        if (optLines.length) {
                            ly += 2;
                            ctx.fillStyle = '#64748B';
                            ctx.font = `500 16px ${fontFamily}`;
                            optLines.forEach((ln) => {
                                ctx.fillText(ln, padX + 56, ly);
                                ly += 22;
                            });
                        }

                        ctx.textAlign = 'right';
                        ctx.fillStyle = '#334155';
                        ctx.font = `bold 20px ${fontFamily}`;
                        ctx.fillText(`฿${Number(it.subtotal || 0).toFixed(2)}`, W - padX, y + 11);
                        ctx.textAlign = 'left';
                        y += rowH;
                    });
                    y += 14;
                }

                // 3. Supporting Store Info Card
                ctx.fillStyle = '#F8FAFC';
                ctx.strokeStyle = '#E2E8F0';
                ctx.lineWidth = 2;
                ctx.beginPath();
                ctx.roundRect(padX, y, innerW, storeCardH, 22);
                ctx.fill();
                ctx.stroke();

                let sy = y + 42;
                ctx.fillStyle = '#020617';
                ctx.font = `bold 21px ${fontFamily}`;
                storeTitleLines.forEach((ln) => { ctx.fillText(ln, padX + 26, sy); sy += 28; });
                sy += 8;

                ctx.fillStyle = '#334155';
                ctx.font = `500 18px ${fontFamily}`;
                addrLines.forEach((ln) => { ctx.fillText(ln, padX + 26, sy); sy += 25; });
                sy += 10;

                ctx.fillStyle = '#64748B';
                ctx.font = `600 16px ${fontFamily}`;
                ctx.fillText(`GPS: ${lat}, ${lng}`, padX + 26, sy);
                sy += 32;

                ctx.fillStyle = '#0F172A';
                ctx.font = `600 18px ${fontFamily}`;
                hoursLines.forEach((ln) => { ctx.fillText(ln, padX + 26, sy); sy += 26; });
                sy += 4;
                contactLines.forEach((ln) => { ctx.fillText(ln, padX + 26, sy); sy += 26; });
                y += storeCardH + 28;

                // 4. HERO PROMINENT QR CODE MAP SECTION
                ctx.fillStyle = '#020617';
                ctx.beginPath();
                ctx.roundRect(padX, y, innerW, qBoxH, 26);
                ctx.fill();

                // Left large crisp white 1:1 square QR frame (centered vertically)
                const qx = padX + 30;
                const qy = y + Math.round((qBoxH - qrFrame) / 2);
                ctx.fillStyle = '#FFFFFF';
                ctx.beginPath();
                ctx.roundRect(qx, qy, qrFrame, qrFrame, 20);
                ctx.fill();
                if (qrImg) {
                    const maxQr = qrFrame - 24;
                    const nw = qrImg.naturalWidth || qrImg.width || 1;
                    const nh = qrImg.naturalHeight || qrImg.height || 1;
                    const ratio = Math.min(maxQr / nw, maxQr / nh);
                    const dw = Math.round(nw * ratio);
                    const dh = Math.round(nh * ratio);
                    ctx.drawImage(qrImg, qx + Math.round((qrFrame - dw) / 2), qy + Math.round((qrFrame - dh) / 2), dw, dh);
                } else {
                    ctx.fillStyle = '#020617';
                    ctx.font = `bold 16px ${fontFamily}`;
                    ctx.textAlign = 'center';
                    ctx.fillText('QR MAP', qx + qrFrame / 2, qy + qrFrame / 2 - 6);
                    ctx.font = `500 13px ${fontFamily}`;
                    ctx.fillText(`${lat}, ${lng}`, qx + qrFrame / 2, qy + qrFrame / 2 + 16);
                    ctx.textAlign = 'left';
                }

                // Right Prominent Title & Clear Explanation (vertically balanced)
                const tx = padX + txOffset;
                let ry = y + Math.round((qBoxH - qrRightH) / 2);

                // Pill Badge
                ctx.fillStyle = '#FFFFFF';
                ctx.beginPath();
                ctx.roundRect(tx, ry, 174, 34, 17);
                ctx.fill();
                ctx.fillStyle = '#020617';
                ctx.font = `bold 17px ${fontFamily}`;
                ctx.textAlign = 'center';
                ctx.fillText('QR CODE MAP', tx + 87, ry + 23);
                ctx.textAlign = 'left';
                ry += 34 + 22 + 24;

                ctx.fillStyle = '#FFFFFF';
                ctx.font = `bold 31px ${fontFamily}`;
                ctx.fillText('สแกนเพื่อเปิดแผนที่', tx, ry);
                ry += 38;
                ctx.fillText('นำทางไปร้าน', tx, ry);
                ry += 34;

                ctx.fillStyle = '#E2E8F0';
                ctx.font = `600 18px ${fontFamily}`;
                descLines.forEach((ln) => {
                    ctx.fillText(ln, tx, ry);
                    ry += 26;
                });

                ctx.fillStyle = '#94A3B8';
                ctx.font = `500 14px ${fontFamily}`;
                ctx.fillText(`${lat}, ${lng}`, tx, ry + 14);

                const fileTag = r?.order_no ? `bill-map-${r.order_no}` : `map-${name.replace(/[^a-zA-Z0-9_-]/g, '') || 'store'}`;
                const dataUrl = canvas.toDataURL('image/jpeg', 0.95);
                __pendingSavedMapBill = { dataUrl, filename: `${fileTag}.jpg` };
                const previewImg = document.getElementById('saved-map-bill-preview-img');
                const previewModal = document.getElementById('saved-map-bill-preview-modal');
                if (previewImg && previewModal) {
                    previewImg.src = dataUrl;
                    previewModal.classList.remove('hidden');
                } else {
                    downloadSavedMapBillPng();
                }
            } catch (e) {
                console.error(e);
                showToast(`ไม่สามารถสร้างภาพบิลได้ (${lat}, ${lng})`);
            }
        }

        let __pendingSavedMapBill = null;

        function closeSavedMapBillPreview() {
            const modal = document.getElementById('saved-map-bill-preview-modal');
            if (modal) modal.classList.add('hidden');
        }

        function downloadSavedMapBillPng() {
            if (!__pendingSavedMapBill || !__pendingSavedMapBill.dataUrl) return;
            const link = document.createElement('a');
            link.download = __pendingSavedMapBill.filename || 'bill-map.jpg';
            link.href = __pendingSavedMapBill.dataUrl;
            document.body.appendChild(link);
            link.click();
            link.remove();
            showToast('บันทึกภาพบิล & QR Code แผนที่ (.JPG) ลงเครื่องเรียบร้อยแล้ว');
        }

        function syncStoreInfoDom() {
            const m = STORE_META || {};
            const setTxt = (id, v) => { const el = document.getElementById(id); if (el) el.textContent = v; };
            setTxt('info-modal-store-name', `ข้อมูล ${m.name || ''}`);
            setTxt('info-modal-branch-badge', `${m.branch_count || 1} สาขา`);
            setTxt('info-modal-branch-count-text', String(m.branch_count || 1));
            setTxt('info-modal-branch-name', m.branch_name || 'สาขาหลัก');
            setTxt('info-modal-address', m.address || '-');
            setTxt('info-modal-coords', `${Number(m.store_lat || 0).toFixed(6)}, ${Number(m.store_lng || 0).toFixed(6)}`);
            setTxt('success-map-branch-badge', `${m.branch_count || 1} สาขา`);
            setTxt('success-map-branch-name', m.branch_name || 'สาขาหลัก');
            setTxt('success-map-address', m.address || '-');
            setTxt('success-map-coords', `${Number(m.store_lat || 0).toFixed(6)}, ${Number(m.store_lng || 0).toFixed(6)}`);
            setTxt('info-modal-hours', m.hours || '-');
            setTxt('info-modal-phone', m.phone || '-');
            const phoneTel = 'tel:' + String(m.phone || '').replace(/[^0-9+]/g, '');
            const pEl = document.getElementById('info-modal-phone');
            const pBtn = document.getElementById('info-modal-phone-btn');
            if (pEl) pEl.href = phoneTel;
            if (pBtn) pBtn.href = phoneTel;
            setTxt('info-modal-delivery-note', m.delivery_note || 'ส่งเร็วถึงที่ภายใน ~15–20 นาที');
            setTxt('info-modal-fee-summary', m.delivery_fee_summary || 'ฟรี 1 กม. แรก • เกิน กม.ละ ฿5');
        }

        let __editingDeliveryTiers = [];

        function extractLatLngFromUrlClient(url) {
            const u = String(url || '').trim();
            if (!u) return null;
            let m = u.match(/!3d(-?\d+\.\d+)!4d(-?\d+\.\d+)/);
            if (!m) m = u.match(/[?&](?:q|query|destination|ll|daddr)=(-?\d+\.\d+)(?:,|%2C)\s*(-?\d+\.\d+)/i);
            if (!m) m = u.match(/@(-?\d+\.\d+),(-?\d+\.\d+)/);
            if (!m) m = u.match(/^\s*(-?\d+\.\d+)\s*,\s*(-?\d+\.\d+)\s*$/);
            if (!m) return null;
            const lat = Number(m[1]), lng = Number(m[2]);
            if (Number.isNaN(lat) || Number.isNaN(lng) || lat < -90 || lat > 90 || lng < -180 || lng > 180) return null;
            return { lat: Number(lat.toFixed(7)), lng: Number(lng.toFixed(7)) };
        }

        function openStoreSettingsModal() {
            const modal = document.getElementById('store-settings-modal');
            if (!modal) return;
            const m = STORE_META || {};
            const cfg = m.delivery_config || {};
            document.getElementById('ss-store-name').value = m.name || '';
            document.getElementById('ss-branch-name').value = m.branch_name || 'สาขาหลัก';
            document.getElementById('ss-branch-count').value = m.branch_count || 1;
            document.getElementById('ss-address').value = m.address || '';
            document.getElementById('ss-hours').value = m.hours || '';
            document.getElementById('ss-phone').value = m.phone || '';
            document.getElementById('ss-delivery-note').value = m.delivery_note || '';
            document.getElementById('ss-map-url').value = m.map_url || '';
            updateStorePinPillDisplay(m.store_lat ?? 6.5986936, m.store_lng ?? 101.3435207, m.address || 'ปักหมุดตำแหน่งร้าน', false);
            document.getElementById('ss-deliv-enabled').checked = cfg.enabled !== false;
            document.getElementById('ss-free-km').value = cfg.free_km ?? 1;
            document.getElementById('ss-rate-per-km').value = cfg.rate_per_km ?? 5;
            document.getElementById('ss-base-fee').value = cfg.base_fee ?? 0;
            document.getElementById('ss-max-km').value = cfg.max_km ?? 0;
            document.getElementById('ss-rounding-mode').value = cfg.rounding_mode === 'exact' ? 'exact' : 'ceil';
            __editingDeliveryTiers = Array.isArray(cfg.tiers) ? cfg.tiers.map(t => ({ up_to_km: t.up_to_km ?? '', rate_per_km: t.rate_per_km ?? 5 })) : [];
            renderDeliveryTierRows();
            previewStoreFeeCalc();
            modal.classList.remove('hidden');
        }
        function closeStoreSettingsModal() {
            document.getElementById('store-settings-modal')?.classList.add('hidden');
        }
        function autoParseStoreMapUrl(showMsg = true) {
            const url = document.getElementById('ss-map-url')?.value || '';
            const coords = extractLatLngFromUrlClient(url);
            if (coords) {
                document.getElementById('ss-lat').value = coords.lat;
                document.getElementById('ss-lng').value = coords.lng;
                if (showMsg) showToast(`ดึงพิกัดสำเร็จ: ${coords.lat}, ${coords.lng}`);
            } else if (showMsg) {
                showToast('ไม่พบพิกัดในลิงก์ กรุณากด "ปักหมุดบนแผนที่" หรือกรอก Lat/Lng เอง');
            }
        }
        function openStoreOriginPinPicker() {
            openDeliveryPinModal('store');
        }
        function useGpsForStoreOrigin() {
            if (!navigator.geolocation) {
                showToast('อุปกรณ์นี้ไม่รองรับ GPS');
                return;
            }
            navigator.geolocation.getCurrentPosition((pos) => {
                updateStorePinPillDisplay(pos.coords.latitude, pos.coords.longitude, 'พิกัด GPS ปัจจุบันของร้าน', true);
                showToast('ดึงพิกัด GPS ปัจจุบันของร้านแล้ว (กดบันทึกเพื่อใช้งาน)');
            }, () => showToast('กรุณาอนุญาตการเข้าถึง GPS'));
        }
        function renderDeliveryTierRows() {
            const box = document.getElementById('ss-tiers-list');
            if (!box) return;
            if (!__editingDeliveryTiers.length) {
                box.innerHTML = `<div class="text-[10px] text-slate-400">ยังไม่ได้เพิ่มช่วง (ระบบจะใช้อัตราเดียวตามช่อง "ค่าส่ง กม.ละ")</div>`;
                return;
            }
            box.innerHTML = __editingDeliveryTiers.map((t, idx) => `
                <div class="flex items-center gap-1.5 bg-white border border-slate-200 rounded-xl px-2 py-1.5">
                    <span class="text-[10px] text-slate-500 shrink-0">ถึง</span>
                    <input type="number" min="0" step="0.5" placeholder="ไม่จำกัด" value="${t.up_to_km === null ? '' : t.up_to_km}"
                           oninput="updateDeliveryTier(${idx}, 'up_to_km', this.value)"
                           class="w-20 px-2 py-1 rounded-lg border border-slate-300 text-[11px] font-bold">
                    <span class="text-[10px] text-slate-500 shrink-0">กม. =</span>
                    <input type="number" min="0" step="1" value="${t.rate_per_km}"
                           oninput="updateDeliveryTier(${idx}, 'rate_per_km', this.value)"
                           class="w-16 px-2 py-1 rounded-lg border border-slate-300 text-[11px] font-bold">
                    <span class="text-[10px] text-slate-500 shrink-0">฿/กม.</span>
                    <button type="button" onclick="removeDeliveryTierRow(${idx})" class="ml-auto w-6 h-6 rounded-full bg-rose-50 hover:bg-rose-100 text-rose-600 text-xs font-bold cursor-pointer">×</button>
                </div>
            `).join('');
        }
        function addDeliveryTierRow() {
            const last = __editingDeliveryTiers[__editingDeliveryTiers.length - 1];
            const nextRate = last ? Math.max(10, Number(last.rate_per_km || 5) + 5) : 5;
            __editingDeliveryTiers.push({ up_to_km: last ? '' : 3, rate_per_km: nextRate });
            renderDeliveryTierRows();
            previewStoreFeeCalc();
        }
        function updateDeliveryTier(idx, key, val) {
            if (!__editingDeliveryTiers[idx]) return;
            __editingDeliveryTiers[idx][key] = val === '' ? (key === 'up_to_km' ? null : 0) : Number(val);
            previewStoreFeeCalc();
        }
        function removeDeliveryTierRow(idx) {
            __editingDeliveryTiers.splice(idx, 1);
            renderDeliveryTierRows();
            previewStoreFeeCalc();
        }
        function collectEditingDeliveryConfig() {
            return {
                enabled: Boolean(document.getElementById('ss-deliv-enabled')?.checked),
                free_km: Number(document.getElementById('ss-free-km')?.value || 0),
                rate_per_km: Number(document.getElementById('ss-rate-per-km')?.value || 0),
                base_fee: Number(document.getElementById('ss-base-fee')?.value || 0),
                max_km: Number(document.getElementById('ss-max-km')?.value || 0),
                rounding_mode: document.getElementById('ss-rounding-mode')?.value === 'exact' ? 'exact' : 'ceil',
                tiers: __editingDeliveryTiers.map(t => ({
                    up_to_km: t.up_to_km === '' || t.up_to_km === null ? null : Number(t.up_to_km),
                    rate_per_km: Number(t.rate_per_km || 0),
                })),
            };
        }
        function previewStoreFeeCalc() {
            const testKm = Number(document.getElementById('ss-test-km')?.value || 0);
            const cfg = collectEditingDeliveryConfig();
            const res = calculateDeliveryFeeClient(testKm, cfg);
            const out = document.getElementById('ss-test-fee-result');
            if (!out) return;
            out.textContent = res.exceedsMax ? 'เกินระยะส่ง' : (res.fee === 0 ? 'ฟรี' : `฿${res.fee}`);
            out.className = res.exceedsMax ? 'text-xs font-black text-rose-400' : 'text-sm font-black text-white';
        }
        async function saveStoreSettings() {
            const btn = document.getElementById('btn-save-store-settings');
            if (btn) btn.disabled = true;
            try {
                const deliv = collectEditingDeliveryConfig();
                const payload = {
                    store_name: document.getElementById('ss-store-name')?.value?.trim() || '',
                    branch_name: document.getElementById('ss-branch-name')?.value?.trim() || '',
                    branch_count: Number(document.getElementById('ss-branch-count')?.value || 1),
                    address: document.getElementById('ss-address')?.value?.trim() || '',
                    hours: document.getElementById('ss-hours')?.value?.trim() || '',
                    phone: document.getElementById('ss-phone')?.value?.trim() || '',
                    delivery_note: document.getElementById('ss-delivery-note')?.value?.trim() || '',
                    map_url: document.getElementById('ss-map-url')?.value?.trim() || '',
                    store_lat: document.getElementById('ss-lat')?.value !== '' ? Number(document.getElementById('ss-lat').value) : null,
                    store_lng: document.getElementById('ss-lng')?.value !== '' ? Number(document.getElementById('ss-lng').value) : null,
                    delivery_fee_enabled: deliv.enabled,
                    delivery_free_km: deliv.free_km,
                    delivery_rate_per_km: deliv.rate_per_km,
                    delivery_base_fee: deliv.base_fee,
                    delivery_max_km: deliv.max_km,
                    delivery_rounding_mode: deliv.rounding_mode,
                    delivery_fee_tiers: deliv.tiers,
                };
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                const res = await fetch(STORE_SETTINGS_SAVE_URL, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                    body: JSON.stringify(payload),
                });
                const json = await res.json();
                if (!res.ok || !json.success) {
                    showToast(json.message || 'บันทึกไม่สำเร็จ');
                    return;
                }
                if (json.store) {
                    STORE_META = json.store;
                    syncStoreInfoDom();
                    updateCartUI();
                }
                closeStoreSettingsModal();
                showToast('บันทึกการตั้งค่าร้าน & ค่าส่งระยะทางแล้ว');
            } catch (e) {
                showToast('ไม่สามารถบันทึกการตั้งค่าได้ กรุณาลองใหม่');
            } finally {
                if (btn) btn.disabled = false;
            }
        }
        function escapePromoHtml(str) {
            return String(str ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        function renderOnlinePromoBanner() {
            const wrap = document.getElementById('online-promo-banner');
            if (!wrap) return;
            const list = (Array.isArray(PROMO_CONFIG?.active_promotions) ? PROMO_CONFIG.active_promotions : []).slice(0, 2);
            if (list.length === 0) {
                wrap.innerHTML = `<div class="flex-1 text-[10.5px] text-slate-500 px-1 truncate">ยังไม่มีคูปองโปรโมชั่นที่เปิดใช้งาน</div>
                    <button type="button" onclick="openPromotionsModal()" class="text-slate-900 font-bold text-[10.5px] px-2 cursor-pointer shrink-0">ดูโปรโมชั่น ›</button>`;
                return;
            }
            const dividerCls = STORE_IS_CLONED ? 'border-amber-200' : 'border-[#F5C2C7]';
            wrap.innerHTML = list.map((bp, idx) => {
                const badge = formatPromoDiscountText(bp);
                const minAmt = Number(bp.min_order_amount || 0);
                const sub = minAmt > 0
                    ? `ขั้นต่ำ ฿${Math.round(minAmt)}`
                    : (bp.apply_scope === 'selected' ? `เฉพาะ ${(bp.product_ids || []).length} เมนู` : 'ทุกเมนูในร้าน');
                const code = String(bp.code || '').toUpperCase();
                const claimed = activeCoupon === code;
                const isRight = idx === 1 || list.length === 1;
                return `
                    <div class="flex-1 flex items-center justify-between gap-1.5 ${idx === 0 && list.length > 1 ? `pr-2 border-r ${dividerCls}` : 'pl-1'} min-w-0">
                        <div class="flex items-center gap-1.5 min-w-0">
                            <div class="w-6 h-5 rounded-[5px] ${STORE_BTN_SOLID_CLS} text-white flex items-center justify-center shrink-0 shadow-2xs">
                                <svg class="w-4 h-2.5 shrink-0" viewBox="0 0 100 60" fill="white" fill-rule="evenodd">
                                    <path d="M 8 0 H 59 A 6 6 0 0 0 71 0 H 92 A 8 8 0 0 1 100 8 V 16 A 14 14 0 0 0 100 44 V 52 A 8 8 0 0 1 92 60 H 71 A 6 6 0 0 0 59 60 H 8 A 8 8 0 0 1 0 52 V 44 A 14 14 0 0 0 0 16 V 8 A 8 8 0 0 1 8 0 Z M 62 17 A 3 3 0 0 1 68 17 V 26 A 3 3 0 0 1 62 26 Z M 62 34 A 3 3 0 0 1 68 34 V 43 A 3 3 0 0 1 62 43 Z" />
                                </svg>
                            </div>
                            <div class="min-w-0 leading-tight">
                                <div class="text-[11.5px] font-extrabold text-[#101114] truncate">${escapePromoHtml(badge)}</div>
                                <div class="text-[9px] text-[#596272] truncate">${escapePromoHtml(sub)}</div>
                            </div>
                        </div>
                        <div class="flex items-center gap-1 shrink-0">
                            <button type="button" id="coupon-btn-${escapePromoHtml(code)}" onclick="claimAndApplyCoupon('${escapePromoHtml(code)}')" class="${STORE_BTN_SOLID_CLS} active:scale-95 text-white text-[9.5px] font-bold px-2 py-1 rounded-full shrink-0 shadow-2xs transition-all cursor-pointer">
                                <span id="coupon-text-${escapePromoHtml(code)}">${claimed ? 'เก็บแล้ว ✓' : 'เก็บคูปอง'}</span>
                            </button>
                            ${isRight ? `<button type="button" onclick="openPromotionsModal()" class="text-slate-900 font-bold text-xs p-0.5 cursor-pointer" title="ดูโปรทั้งหมด">&gt;</button>` : ''}
                        </div>
                    </div>
                `;
            }).join('');
        }

        function renderPromotionsModalList() {
            const container = document.getElementById('promotions-modal-list');
            if (!container) return;
            const list = Array.isArray(PROMO_CONFIG?.active_promotions) ? PROMO_CONFIG.active_promotions : [];
            if (list.length === 0) {
                container.innerHTML = `<div class="py-10 text-center text-slate-400 text-xs">ยังไม่มีโปรโมชั่นที่เปิดใช้งานในขณะนี้</div>`;
                return;
            }
            container.innerHTML = list.map(p => {
                const badge = formatPromoDiscountText(p);
                const code = String(p.code || '').toUpperCase();
                const claimed = activeCoupon === code;
                const minText = Number(p.min_order_amount || 0) > 0 ? `ขั้นต่ำ ฿${Math.round(Number(p.min_order_amount))}` : 'ไม่มีขั้นต่ำ';
                const maxText = (p.discount_type === 'percent' && Number(p.max_discount_baht || 0) > 0) ? ` • สูงสุด ฿${Math.round(Number(p.max_discount_baht))}` : '';
                const menuNames = (p.apply_scope === 'selected' && Array.isArray(p.product_ids) && p.product_ids.length > 0)
                    ? p.product_ids.map(id => productMap[id]?.name).filter(Boolean)
                    : [];
                const scopeText = p.apply_scope === 'selected'
                    ? (menuNames.length > 0 ? `เฉพาะเมนู: ${menuNames.slice(0, 3).join(', ')}${menuNames.length > 3 ? ` +${menuNames.length - 3}` : ''}` : `เฉพาะ ${(p.product_ids || []).length} เมนู`)
                    : 'ใช้ได้ทุกเมนูในร้าน';
                const dateText = (p.start_date || p.end_date)
                    ? `ระยะเวลา: ${p.start_date || 'วันนี้'} – ${p.end_date || 'ไม่กำหนด'}`
                    : '';
                const posterHtml = p.poster_url
                    ? `<div class="relative bg-slate-950 cursor-zoom-in overflow-hidden border-b border-slate-100" onclick="window.PromoPopup?.openPoster('${escapePromoHtml(p.poster_url)}', '${escapePromoHtml(p.title || code)}')">
                            <img src="${escapePromoHtml(p.poster_url)}" alt="${escapePromoHtml(p.title)}" class="w-full max-h-[200px] object-contain mx-auto">
                            <span class="absolute bottom-2 right-2 px-2 py-0.5 rounded-full bg-black/70 text-white text-[9px] font-semibold">แตะดู/บันทึกภาพ</span>
                       </div>`
                    : '';
                return `
                    <div class="rounded-2xl border border-slate-200 bg-white overflow-hidden shadow-2xs">
                        ${posterHtml}
                        <div class="p-3 flex items-start justify-between gap-2.5">
                            <div class="min-w-0 flex-1 space-y-1">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <span class="px-2 py-0.5 rounded-md bg-slate-950 text-white text-[10px] font-black">${escapePromoHtml(badge)}</span>
                                    <span class="px-1.5 py-0.5 rounded bg-slate-100 border border-slate-200 font-mono text-[9.5px] font-bold text-slate-800">${escapePromoHtml(code)}</span>
                                </div>
                                <div class="font-extrabold text-[12.5px] text-slate-950 leading-snug">${escapePromoHtml(p.title || 'โปรโมชั่นพิเศษ')}</div>
                                ${p.description ? `<div class="text-[10.5px] text-slate-500 leading-relaxed">${escapePromoHtml(p.description)}</div>` : ''}
                                <div class="text-[9.5px] text-slate-500">${escapePromoHtml(minText + maxText)}</div>
                                <div class="text-[9.5px] text-slate-600 font-medium">${escapePromoHtml(scopeText)}</div>
                                ${dateText ? `<div class="text-[9px] text-slate-400">${escapePromoHtml(dateText)}</div>` : ''}
                            </div>
                            <button type="button" onclick="claimAndApplyCoupon('${escapePromoHtml(code)}'); closePromotionsModal();" class="px-3 py-1.5 rounded-full ${claimed ? 'bg-emerald-600' : 'bg-slate-950 hover:bg-slate-800'} text-white text-[10px] font-bold cursor-pointer shrink-0 transition">
                                ${claimed ? 'เก็บแล้ว ✓' : 'เก็บคูปอง'}
                            </button>
                        </div>
                    </div>
                `;
            }).join('');
        }

        function openPromotionsModal() {
            renderPromotionsModalList();
            document.getElementById('promotions-modal')?.classList.remove('hidden');
        }
        function closePromotionsModal() { document.getElementById('promotions-modal')?.classList.add('hidden'); }

        // ============================================================
        // ADMIN PROMOTION MANAGER (Baht/%, Selected Menus, Poster <= 1 MB)
        // ============================================================
        let pmDiscountType = 'baht';
        let pmApplyScope = 'all';
        let pmSelectedProductIds = new Set();
        let pmPendingPosterBase64 = null;
        let pmCurrentPosterUrl = null;
        let pmRemovePosterFlag = false;

        function broadcastPromoConfigUpdate(cfg) {
            if ('BroadcastChannel' in window) {
                try {
                    const ch = new BroadcastChannel('mala_promo_sync_channel');
                    ch.postMessage({ config: cfg });
                } catch (e) {}
            }
        }

        window.onPromoConfigUpdated = function (nextCfg) {
            if (!nextCfg || typeof nextCfg !== 'object') return;
            PROMO_CONFIG = nextCfg;
            renderOnlinePromoBanner();
            renderPromotionsModalList();
            renderPromoManagerList();
            updateCartUI();
        };

        function openPromoManagerModal() {
            const modal = document.getElementById('promo-manager-modal');
            if (!modal) return;
            syncPromoPopupFormFields();
            renderPromoManagerList();
            startNewPromotionForm();
            modal.classList.remove('hidden');
        }

        function closePromoManagerModal() {
            document.getElementById('promo-manager-modal')?.classList.add('hidden');
        }

        function syncPromoPopupFormFields() {
            const elEn = document.getElementById('pm-popup-enabled');
            const elOpen = document.getElementById('pm-popup-on-open');
            const elIntEn = document.getElementById('pm-popup-interval-enabled');
            const elIntMin = document.getElementById('pm-popup-interval-minutes');
            if (elEn) elEn.checked = Boolean(PROMO_CONFIG?.popup_enabled);
            if (elOpen) elOpen.checked = Boolean(PROMO_CONFIG?.popup_on_open);
            if (elIntEn) elIntEn.checked = Boolean(PROMO_CONFIG?.popup_interval_enabled);
            if (elIntMin) elIntMin.value = String(Math.max(1, Number(PROMO_CONFIG?.popup_interval_minutes || 5)));
        }

        async function savePromoPopupSettings() {
            const btn = document.getElementById('btn-save-pm-popup');
            if (btn) btn.disabled = true;
            try {
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                const res = await fetch(STORE_PROMO_POPUP_SETTINGS_URL, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                    body: JSON.stringify({
                        popup_enabled: Boolean(document.getElementById('pm-popup-enabled')?.checked),
                        popup_on_open: Boolean(document.getElementById('pm-popup-on-open')?.checked),
                        popup_interval_enabled: Boolean(document.getElementById('pm-popup-interval-enabled')?.checked),
                        popup_interval_minutes: Math.max(1, Math.min(1440, parseInt(document.getElementById('pm-popup-interval-minutes')?.value || '5', 10) || 5)),
                    })
                });
                const json = await res.json();
                if (!res.ok || !json.success) {
                    showToast(json.message || 'บันทึกตั้งค่าป๊อปอัปไม่สำเร็จ');
                    return;
                }
                PROMO_CONFIG = json.config;
                window.PromoPopup?.updateConfig(json.config);
                broadcastPromoConfigUpdate(json.config);
                showToast('บันทึกตั้งค่าป๊อปอัปเรียบร้อยแล้ว');
            } catch (e) {
                showToast('เกิดข้อผิดพลาดในการเชื่อมต่อเซิร์ฟเวอร์');
            } finally {
                if (btn) btn.disabled = false;
            }
        }

        function previewPromoPopup() {
            const list = Array.isArray(PROMO_CONFIG?.popup_promotions) ? PROMO_CONFIG.popup_promotions : [];
            if (list.length === 0) {
                showToast('ยังไม่มีโปรโมชั่นที่เปิด "แสดงในป๊อปอัป" กรุณาสร้างหรือเปิดสวิทก่อน');
                return;
            }
            closePromoManagerModal();
            setTimeout(() => window.PromoPopup?.openPopup(0), 120);
        }

        function renderPromoManagerList() {
            const container = document.getElementById('pm-promo-list');
            if (!container) return;
            const list = Array.isArray(PROMO_CONFIG?.promotions) ? PROMO_CONFIG.promotions : [];
            if (list.length === 0) {
                container.innerHTML = `<div class="py-5 text-center text-[11px] text-slate-400">ยังไม่มีรายการโปรโมชั่น กดปุ่ม "สร้างใหม่" เพื่อเริ่มต้น</div>`;
                return;
            }
            container.innerHTML = list.map(p => {
                const badge = formatPromoDiscountText(p);
                const scopeLabel = p.apply_scope === 'selected' ? `เฉพาะ ${(p.product_ids || []).length} เมนู` : 'ทุกเมนู';
                const thumb = p.poster_url
                    ? `<img src="${escapePromoHtml(p.poster_url)}" alt="" onclick="event.stopPropagation(); window.PromoPopup?.openPoster('${escapePromoHtml(p.poster_url)}', '${escapePromoHtml(p.title)}')" class="w-11 h-11 rounded-lg object-cover border border-slate-200 bg-slate-950 shrink-0 cursor-zoom-in">`
                    : `<div class="w-11 h-11 rounded-lg bg-slate-950 text-white text-[9.5px] font-black flex items-center justify-center shrink-0 text-center leading-tight px-1">${escapePromoHtml(badge)}</div>`;
                return `
                    <div class="p-2 rounded-xl border border-slate-200 bg-slate-50/70 flex items-center gap-2">
                        ${thumb}
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-1 flex-wrap">
                                <span class="text-[11px] font-extrabold text-slate-950 truncate">${escapePromoHtml(p.title)}</span>
                                <span class="px-1.5 py-0.2 rounded text-[9px] font-bold ${p.is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600'}">${p.is_active ? 'เปิด' : 'ปิด'}</span>
                                ${p.show_in_popup ? `<span class="px-1.5 py-0.2 rounded text-[9px] font-bold bg-slate-900 text-white">ป๊อปอัป</span>` : ''}
                            </div>
                            <div class="text-[9.5px] text-slate-500 truncate">${escapePromoHtml(badge)} • โค้ด <span class="font-mono font-bold text-slate-800">${escapePromoHtml(p.code)}</span> • ${escapePromoHtml(scopeLabel)}</div>
                        </div>
                        <div class="flex items-center gap-1 shrink-0">
                            <button type="button" onclick="editPromotionById('${escapePromoHtml(p.id)}')" class="px-2 py-1 rounded-lg bg-white border border-slate-200 hover:bg-slate-100 text-[10px] font-bold text-slate-800 cursor-pointer">แก้ไข</button>
                            <button type="button" onclick="deletePromotionById('${escapePromoHtml(p.id)}')" class="px-2 py-1 rounded-lg bg-rose-50 border border-rose-200 hover:bg-rose-100 text-[10px] font-bold text-rose-600 cursor-pointer">ลบ</button>
                        </div>
                    </div>
                `;
            }).join('');
        }

        function setPromoDiscountType(type) {
            pmDiscountType = type === 'percent' ? 'percent' : 'baht';
            const bBaht = document.getElementById('pm-type-baht');
            const bPct = document.getElementById('pm-type-percent');
            const label = document.getElementById('pm-discount-value-label');
            const maxWrap = document.getElementById('pm-max-discount-wrap');
            if (pmDiscountType === 'percent') {
                if (bPct) bPct.className = 'py-1.5 rounded-lg bg-slate-950 text-white text-[11px] font-bold cursor-pointer transition';
                if (bBaht) bBaht.className = 'py-1.5 rounded-lg text-slate-700 text-[11px] font-bold cursor-pointer transition';
                if (label) label.textContent = 'เปอร์เซ็นต์ที่ลด (%) *';
                if (maxWrap) maxWrap.classList.remove('hidden');
            } else {
                if (bBaht) bBaht.className = 'py-1.5 rounded-lg bg-slate-950 text-white text-[11px] font-bold cursor-pointer transition';
                if (bPct) bPct.className = 'py-1.5 rounded-lg text-slate-700 text-[11px] font-bold cursor-pointer transition';
                if (label) label.textContent = 'จำนวนเงินที่ลด (฿) *';
                if (maxWrap) maxWrap.classList.add('hidden');
            }
        }

        function setPromoApplyScope(scope) {
            pmApplyScope = scope === 'selected' ? 'selected' : 'all';
            const bAll = document.getElementById('pm-scope-all');
            const bSel = document.getElementById('pm-scope-selected');
            const wrap = document.getElementById('pm-selected-menus-wrap');
            if (pmApplyScope === 'selected') {
                if (bSel) bSel.className = 'py-1.5 rounded-lg bg-slate-950 text-white text-[11px] font-bold cursor-pointer transition';
                if (bAll) bAll.className = 'py-1.5 rounded-lg text-slate-700 text-[11px] font-bold cursor-pointer transition';
                if (wrap) wrap.classList.remove('hidden');
                renderPromoMenuChecklist();
            } else {
                if (bAll) bAll.className = 'py-1.5 rounded-lg bg-slate-950 text-white text-[11px] font-bold cursor-pointer transition';
                if (bSel) bSel.className = 'py-1.5 rounded-lg text-slate-700 text-[11px] font-bold cursor-pointer transition';
                if (wrap) wrap.classList.add('hidden');
            }
        }

        function renderPromoMenuChecklist() {
            const box = document.getElementById('pm-menu-checklist');
            const countLbl = document.getElementById('pm-selected-count-label');
            if (countLbl) countLbl.textContent = `เลือกแล้ว ${pmSelectedProductIds.size} เมนู`;
            if (!box) return;
            const kw = (document.getElementById('pm-menu-search')?.value || '').trim().toLowerCase();
            const filtered = rawProducts.filter(p => !kw || String(p.name || '').toLowerCase().includes(kw));
            if (filtered.length === 0) {
                box.innerHTML = `<div class="py-4 text-center text-[10.5px] text-slate-400">ไม่พบเมนูที่ค้นหา</div>`;
                return;
            }
            box.innerHTML = filtered.map(p => {
                const checked = pmSelectedProductIds.has(Number(p.id));
                return `
                    <label class="flex items-center gap-2 p-1.5 rounded-lg border ${checked ? 'border-slate-950 bg-white' : 'border-transparent hover:bg-white'} cursor-pointer transition">
                        <input type="checkbox" ${checked ? 'checked' : ''} onchange="togglePromoMenuSelection(${Number(p.id)}, this.checked)" class="accent-slate-950 w-3.5 h-3.5 shrink-0">
                        <img src="${escapePromoHtml(p.image_url || '')}" alt="" class="w-7 h-7 rounded-md object-cover bg-slate-200 shrink-0">
                        <div class="min-w-0 flex-1">
                            <div class="text-[11px] font-bold text-slate-900 truncate">${escapePromoHtml(p.name)}</div>
                            <div class="text-[9.5px] text-slate-500">฿${Number(p.price_per_stick || 0).toFixed(0)}</div>
                        </div>
                    </label>
                `;
            }).join('');
        }

        function togglePromoMenuSelection(productId, checked) {
            const id = Number(productId);
            if (checked) pmSelectedProductIds.add(id);
            else pmSelectedProductIds.delete(id);
            renderPromoMenuChecklist();
        }

        function toggleAllPromoMenus(selectAll) {
            const kw = (document.getElementById('pm-menu-search')?.value || '').trim().toLowerCase();
            const visible = rawProducts.filter(p => !kw || String(p.name || '').toLowerCase().includes(kw));
            if (selectAll) visible.forEach(p => pmSelectedProductIds.add(Number(p.id)));
            else pmSelectedProductIds.clear();
            renderPromoMenuChecklist();
        }

        function startNewPromotionForm() {
            document.getElementById('pm-editor-title').textContent = 'สร้างโปรโมชั่นใหม่';
            document.getElementById('pm-edit-id').value = '';
            document.getElementById('pm-title').value = '';
            document.getElementById('pm-code').value = '';
            document.getElementById('pm-desc').value = '';
            document.getElementById('pm-min-order').value = '0';
            document.getElementById('pm-discount-value').value = '';
            document.getElementById('pm-max-discount').value = '';
            document.getElementById('pm-start-date').value = '';
            document.getElementById('pm-end-date').value = '';
            document.getElementById('pm-is-active').checked = true;
            document.getElementById('pm-show-in-popup').checked = true;
            pmSelectedProductIds = new Set();
            pmPendingPosterBase64 = null;
            pmCurrentPosterUrl = null;
            pmRemovePosterFlag = false;
            const pInput = document.getElementById('pm-poster-input');
            if (pInput) pInput.value = '';
            document.getElementById('pm-poster-preview-wrap')?.classList.add('hidden');
            document.getElementById('pm-btn-remove-poster')?.classList.add('hidden');
            document.getElementById('pm-poster-status')?.classList.add('hidden');
            setPromoDiscountType('baht');
            setPromoApplyScope('all');
        }

        function editPromotionById(id) {
            const p = (PROMO_CONFIG?.promotions || []).find(x => x.id === id);
            if (!p) return;
            document.getElementById('pm-editor-title').textContent = 'แก้ไขโปรโมชั่น: ' + (p.code || p.title);
            document.getElementById('pm-edit-id').value = p.id || '';
            document.getElementById('pm-title').value = p.title || '';
            document.getElementById('pm-code').value = p.code || '';
            document.getElementById('pm-desc').value = p.description || '';
            document.getElementById('pm-min-order').value = String(p.min_order_amount || 0);
            document.getElementById('pm-discount-value').value = String(p.discount_value || '');
            document.getElementById('pm-max-discount').value = p.max_discount_baht ? String(p.max_discount_baht) : '';
            document.getElementById('pm-start-date').value = p.start_date || '';
            document.getElementById('pm-end-date').value = p.end_date || '';
            document.getElementById('pm-is-active').checked = Boolean(p.is_active);
            document.getElementById('pm-show-in-popup').checked = Boolean(p.show_in_popup);
            pmSelectedProductIds = new Set((p.product_ids || []).map(Number));
            pmPendingPosterBase64 = null;
            pmCurrentPosterUrl = p.poster_url || null;
            pmRemovePosterFlag = false;
            setPromoDiscountType(p.discount_type || 'baht');
            setPromoApplyScope(p.apply_scope || 'all');

            const prevWrap = document.getElementById('pm-poster-preview-wrap');
            const prevImg = document.getElementById('pm-poster-preview-img');
            const btnRm = document.getElementById('pm-btn-remove-poster');
            const status = document.getElementById('pm-poster-status');
            if (pmCurrentPosterUrl) {
                if (prevImg) prevImg.src = pmCurrentPosterUrl;
                prevWrap?.classList.remove('hidden');
                btnRm?.classList.remove('hidden');
                if (status) {
                    status.textContent = 'กำลังใช้รูปโปสเตอร์ปัจจุบัน (อัปโหลดใหม่เพื่อเปลี่ยน หรือแตะภาพเพื่อดู/บันทึก)';
                    status.classList.remove('hidden');
                }
            } else {
                prevWrap?.classList.add('hidden');
                btnRm?.classList.add('hidden');
                status?.classList.add('hidden');
            }
            document.getElementById('pm-editor-card')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }

        function base64DecodedBytes(dataUrl) {
            const idx = dataUrl.indexOf(',');
            const b64 = idx >= 0 ? dataUrl.slice(idx + 1) : dataUrl;
            const padding = b64.endsWith('==') ? 2 : (b64.endsWith('=') ? 1 : 0);
            return Math.max(0, Math.floor((b64.length * 3) / 4) - padding);
        }

        async function compressPosterUnder1MB(file) {
            const TARGET_MAX_BYTES = 980 * 1024; // strictly <= 1 MB
            const img = await new Promise((resolve, reject) => {
                const reader = new FileReader();
                reader.onload = () => {
                    const image = new Image();
                    image.onload = () => resolve(image);
                    image.onerror = () => reject(new Error('invalid_image'));
                    image.src = reader.result;
                };
                reader.onerror = () => reject(new Error('read_failed'));
                reader.readAsDataURL(file);
            });

            const maxEdges = [1600, 1400, 1200, 1000, 820, 640];
            const qualities = [0.88, 0.78, 0.68, 0.56, 0.45, 0.35];
            let bestDataUrl = '';
            let bestBytes = Infinity;

            for (const maxEdge of maxEdges) {
                const scale = Math.min(1, maxEdge / Math.max(img.width, img.height, 1));
                const w = Math.max(1, Math.round(img.width * scale));
                const h = Math.max(1, Math.round(img.height * scale));
                const canvas = document.createElement('canvas');
                canvas.width = w;
                canvas.height = h;
                const ctx = canvas.getContext('2d');
                ctx.fillStyle = '#FFFFFF';
                ctx.fillRect(0, 0, w, h);
                ctx.drawImage(img, 0, 0, w, h);

                for (const q of qualities) {
                    const url = canvas.toDataURL('image/jpeg', q);
                    const bytes = base64DecodedBytes(url);
                    if (bytes < bestBytes) {
                        bestDataUrl = url;
                        bestBytes = bytes;
                    }
                    if (bytes <= TARGET_MAX_BYTES) {
                        return { dataUrl: url, bytes };
                    }
                }
            }
            return { dataUrl: bestDataUrl, bytes: bestBytes };
        }

        async function handlePromoPosterSelected(input) {
            const file = input?.files?.[0];
            if (!file) return;
            const status = document.getElementById('pm-poster-status');
            if (status) {
                status.textContent = 'กำลังบีบอัดรูปโปสเตอร์ให้ไม่เกิน 1 MB...';
                status.className = 'text-[10px] font-semibold text-slate-700 bg-slate-100 border border-slate-200 px-2.5 py-1.5 rounded-lg';
            }
            try {
                const origKb = file.size / 1024;
                const compressed = await compressPosterUnder1MB(file);
                if (compressed.bytes > 1048576) {
                    if (status) {
                        status.textContent = 'ไม่สามารถบีบอัดรูปให้ต่ำกว่า 1 MB ได้ กรุณาเลือกรูปอื่น';
                        status.className = 'text-[10px] font-semibold text-rose-700 bg-rose-50 border border-rose-200 px-2.5 py-1.5 rounded-lg';
                    }
                    return;
                }
                pmPendingPosterBase64 = compressed.dataUrl;
                pmRemovePosterFlag = false;
                const prevImg = document.getElementById('pm-poster-preview-img');
                if (prevImg) prevImg.src = compressed.dataUrl;
                document.getElementById('pm-poster-preview-wrap')?.classList.remove('hidden');
                document.getElementById('pm-btn-remove-poster')?.classList.remove('hidden');
                const origText = origKb >= 1024 ? `${(origKb / 1024).toFixed(2)} MB` : `${Math.round(origKb)} KB`;
                const nextKb = Math.round(compressed.bytes / 1024);
                if (status) {
                    status.textContent = `บีบอัดพร้อมอัปโหลดแล้ว: ${origText} → ${nextKb} KB (≤ 1 MB)`;
                    status.className = 'text-[10px] font-semibold text-emerald-700 bg-emerald-50 border border-emerald-200 px-2.5 py-1.5 rounded-lg';
                }
            } catch (e) {
                if (status) {
                    status.textContent = 'ไฟล์รูปภาพไม่ถูกต้อง กรุณาเลือกไฟล์ JPG/PNG/WEBP';
                    status.className = 'text-[10px] font-semibold text-rose-700 bg-rose-50 border border-rose-200 px-2.5 py-1.5 rounded-lg';
                }
            }
        }

        function removePromoPoster() {
            pmPendingPosterBase64 = null;
            pmCurrentPosterUrl = null;
            pmRemovePosterFlag = true;
            const pInput = document.getElementById('pm-poster-input');
            if (pInput) pInput.value = '';
            document.getElementById('pm-poster-preview-wrap')?.classList.add('hidden');
            document.getElementById('pm-btn-remove-poster')?.classList.add('hidden');
            document.getElementById('pm-poster-status')?.classList.add('hidden');
        }

        function previewEditorPosterFullscreen() {
            const url = pmPendingPosterBase64 || pmCurrentPosterUrl;
            const title = document.getElementById('pm-title')?.value?.trim() || 'ตัวอย่างโปสเตอร์';
            if (url) window.PromoPopup?.openPoster(url, title);
        }

        async function savePromotionFromForm() {
            const title = document.getElementById('pm-title')?.value?.trim() || '';
            const discVal = parseFloat(document.getElementById('pm-discount-value')?.value || '');
            if (!title) {
                showToast('กรุณากรอกชื่อโปรโมชั่น');
                return;
            }
            if (!discVal || discVal <= 0) {
                showToast('กรุณากรอกมูลค่าส่วนลดมากกว่า 0');
                return;
            }
            if (pmDiscountType === 'percent' && discVal > 100) {
                showToast('ส่วนลดเปอร์เซ็นต์ต้องไม่เกิน 100%');
                return;
            }
            if (pmApplyScope === 'selected' && pmSelectedProductIds.size === 0) {
                showToast('กรุณาเลือกอย่างน้อย 1 เมนูที่ร่วมรายการ');
                return;
            }

            const btn = document.getElementById('btn-save-promo');
            if (btn) { btn.disabled = true; btn.textContent = 'กำลังบันทึก...'; }

            const maxDiscRaw = document.getElementById('pm-max-discount')?.value?.trim() || '';
            const payload = {
                id: document.getElementById('pm-edit-id')?.value || null,
                title,
                code: document.getElementById('pm-code')?.value?.trim() || '',
                description: document.getElementById('pm-desc')?.value?.trim() || '',
                discount_type: pmDiscountType,
                discount_value: discVal,
                min_order_amount: Math.max(0, parseFloat(document.getElementById('pm-min-order')?.value || '0') || 0),
                max_discount_baht: pmDiscountType === 'percent' && maxDiscRaw !== '' ? parseFloat(maxDiscRaw) : null,
                apply_scope: pmApplyScope,
                product_ids: pmApplyScope === 'selected' ? Array.from(pmSelectedProductIds) : [],
                start_date: document.getElementById('pm-start-date')?.value || null,
                end_date: document.getElementById('pm-end-date')?.value || null,
                is_active: Boolean(document.getElementById('pm-is-active')?.checked),
                show_in_popup: Boolean(document.getElementById('pm-show-in-popup')?.checked),
                remove_poster: pmRemovePosterFlag,
                poster_base64: pmPendingPosterBase64 || null,
            };

            try {
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                const res = await fetch(STORE_PROMO_SAVE_URL, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                    body: JSON.stringify(payload),
                });
                const json = await res.json();
                if (!res.ok || !json.success) {
                    showToast(json.message || 'บันทึกโปรโมชั่นไม่สำเร็จ');
                    return;
                }
                PROMO_CONFIG = json.config;
                window.PromoPopup?.updateConfig(json.config);
                broadcastPromoConfigUpdate(json.config);
                renderPromoManagerList();
                renderOnlinePromoBanner();
                renderPromotionsModalList();
                startNewPromotionForm();
                showToast(json.message || 'บันทึกโปรโมชั่นเรียบร้อยแล้ว');
            } catch (e) {
                showToast('เกิดข้อผิดพลาดในการเชื่อมต่อเซิร์ฟเวอร์');
            } finally {
                if (btn) { btn.disabled = false; btn.textContent = 'บันทึกโปรโมชั่น'; }
            }
        }

        async function deletePromotionById(id) {
            if (!confirm('ยืนยันการลบโปรโมชั่นนี้หรือไม่?')) return;
            try {
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                const res = await fetch(`${STORE_PROMO_DELETE_URL_BASE}/${encodeURIComponent(id)}${STORE_PROMO_STORE_QS}`, {
                    method: 'DELETE',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                });
                const json = await res.json();
                if (!res.ok || !json.success) {
                    showToast(json.message || 'ลบโปรโมชั่นไม่สำเร็จ');
                    return;
                }
                PROMO_CONFIG = json.config;
                window.PromoPopup?.updateConfig(json.config);
                broadcastPromoConfigUpdate(json.config);
                renderPromoManagerList();
                renderOnlinePromoBanner();
                renderPromotionsModalList();
                if (document.getElementById('pm-edit-id')?.value === id) startNewPromotionForm();
                showToast('ลบโปรโมชั่นเรียบร้อยแล้ว');
            } catch (e) {
                showToast('ไม่สามารถลบโปรโมชั่นได้');
            }
        }

        let isFav = false;
        function toggleOnlineFavorite() {
            isFav = !isFav;
            const heart = document.getElementById('card-fav-heart');
            if (heart) {
                heart.classList.toggle('fill-current', isFav);
                heart.classList.toggle('fill-none', !isFav);
            }
            showToast(isFav ? `บันทึก ${STORE_NAME} เป็นร้านโปรดแล้ว ❤️` : 'นำออกจากร้านโปรดแล้ว');
        }

        function shareOnlineStore() {
            if (navigator.share) {
                navigator.share({ title: STORE_NAME, url: window.location.href }).catch(() => {});
            } else {
                navigator.clipboard?.writeText(window.location.href);
                showToast('คัดลอกลิงก์หน้าร้านแล้ว 📋');
            }
        }

        function showToast(msg) {
            const container = document.getElementById('toast-container');
            if (!container) return;
            const el = document.createElement('div');
            el.className = 'bg-[#101114]/95 text-white px-3.5 py-2 rounded-full shadow-lg text-xs font-medium flex items-center justify-center gap-1.5 border border-white/10 transition-all duration-200';
            el.innerHTML = `<span>${STORE_IS_CLONED ? '✨' : '🔥'}</span><span>` + msg + '</span>';
            container.appendChild(el);
            setTimeout(() => el.remove(), 2200);
        }

        // 🔄 Real-time category sync with Stock / Price Tracker page (ชื่อหมวดหมู่, ไอคอน, การอนุมัติแสดงผล)
        function syncOnlineCategoryPills(categories) {
            if (!Array.isArray(categories)) return;
            const activeSlugs = new Set(categories.map(c => c.slug));
            categories.forEach(c => {
                const pill = document.querySelector(`.online-cat-pill[data-cat="${c.slug}"]`);
                if (!pill) return;
                const label = pill.querySelector('.cat-label');
                if (label && c.name && label.textContent.trim() !== c.name) {
                    label.textContent = c.name;
                }
                const img = pill.querySelector('img');
                if (img && c.icon && img.getAttribute('src') !== c.icon) {
                    img.src = c.icon;
                }
                if (img && c.name) {
                    img.alt = c.name;
                }
                pill.style.display = '';
            });
            if (activeSlugs.size > 0) {
                document.querySelectorAll('.online-cat-pill[data-cat]').forEach(pill => {
                    const slug = pill.getAttribute('data-cat');
                    if (slug && slug !== 'all' && !activeSlugs.has(slug)) {
                        pill.style.display = 'none';
                    }
                });
            }
        }

        function syncOnlineRecommendedProducts(recommendedProducts) {
            if (!Array.isArray(recommendedProducts)) return;
            const section = document.getElementById('recommended-section');
            const grid = document.getElementById('recommended-grid');
            if (!section || !grid) return;

            if (recommendedProducts.length === 0) {
                section.classList.add('hidden');
                grid.innerHTML = '';
                return;
            }

            recommendedProducts.forEach(p => {
                if (p && p.id) {
                    productMap[p.id] = p;
                }
            });

            grid.innerHTML = recommendedProducts.map(p => {
                const safeName = String(p.name || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
                const priceFormatted = Math.round(Number(p.price_per_stick || 0)).toLocaleString('en-US');
                return `
                    <div class="bg-white rounded-[14px] p-1.5 border border-[#ECEEF2] shadow-[0_2px_6px_rgba(0,0,0,0.04)] flex flex-col justify-between" data-rec-product-id="${p.id}">
                        <div onclick="openCustomizationModal(${p.id})" class="relative w-full aspect-[16/10] rounded-[10px] overflow-hidden bg-slate-900 cursor-pointer">
                            <img src="${p.image_url}"
                                 alt="${safeName}"
                                 class="w-full h-full object-cover">
                        </div>

                        <div class="pt-1.5 px-0.5">
                            <h3 onclick="openCustomizationModal(${p.id})" class="text-[11px] font-bold text-[#101114] leading-tight truncate cursor-pointer">
                                ${safeName}
                            </h3>
                            <div class="flex items-center justify-between mt-1">
                                <div class="text-[12px] font-extrabold ${STORE_IS_CLONED ? 'text-[#0F172A]' : 'text-[#D90012]'} leading-none">
                                    ฿${priceFormatted}
                                    <span class="text-[9px] text-[#596272] font-normal">/${STORE_UNIT}</span>
                                </div>
                                <button type="button"
                                        onclick="quickAddStick(${p.id})"
                                        class="w-[22px] h-[22px] rounded-full ${STORE_BTN_SOLID_CLS} text-white flex items-center justify-center text-sm font-bold leading-none shadow-2xs active:scale-90 transition-transform cursor-pointer"
                                        title="เพิ่มลงตะกร้า">
                                    +
                                </button>
                            </div>
                        </div>
                    </div>
                `;
            }).join('');

            section.classList.remove('hidden');
        }

        let __catLiveInFlight = false;
        let __catLiveBackoffUntil = 0;

        async function refreshOnlineCategoriesLive(force = false) {
            if (__catLiveInFlight) return;
            if (!force && Date.now() < __catLiveBackoffUntil) return;
            __catLiveInFlight = true;
            try {
                const res = await fetch(STORE_CATEGORIES_LIVE_URL, {
                    headers: { 'Accept': 'application/json' },
                    cache: 'no-store'
                });
                if (res.status === 502 || res.status === 503 || res.status === 504) {
                    __catLiveBackoffUntil = Date.now() + 15000;
                    return;
                }
                if (!res.ok) return;
                const data = await res.json();
                if (data && data.success) {
                    if (Array.isArray(data.categories)) {
                        syncOnlineCategoryPills(data.categories);
                    }
                    if (Array.isArray(data.products)) {
                        let catChanged = false;
                        data.products.forEach(p => {
                            if (p && p.id && typeof productMap === 'object' && productMap[p.id]) {
                                productMap[p.id] = { ...productMap[p.id], ...p };
                            }
                            const el = document.querySelector(`.product-item[data-id="${p.id}"]`);
                            if (!el) return;
                            if (p.name) {
                                el.setAttribute('data-name', p.name);
                                const h3 = el.querySelector('h3');
                                if (h3) h3.textContent = p.name;
                            }
                            if (p.image_url) {
                                const img = el.querySelector('img');
                                if (img) img.src = p.image_url;
                            }
                            if (p.category_slug && el.getAttribute('data-category') !== p.category_slug) {
                                el.setAttribute('data-category', p.category_slug);
                                catChanged = true;
                            }
                            if (typeof p.stock_sticks !== 'undefined') {
                                el.setAttribute('data-stock', String(p.stock_sticks));
                            }
                        });
                        if (catChanged) {
                            const activePill = document.querySelector('.online-cat-pill.active');
                            if (activePill) {
                                filterOnlineCategory(activePill.getAttribute('data-cat') || 'all', activePill);
                            }
                        }
                    }
                    if (Array.isArray(data.recommended_products)) {
                        syncOnlineRecommendedProducts(data.recommended_products);
                    }
                    if (data.hero_banner && data.hero_banner.image) {
                        const bannerImg = document.getElementById('online-hero-banner-img');
                        if (bannerImg) {
                            bannerImg.src = data.hero_banner.image;
                            const pos = data.hero_banner.position || { x: 50, y: 50, scale: 1 };
                            bannerImg.style.objectPosition = `${pos.x}% ${pos.y}%`;
                            bannerImg.style.transform = `scale(${pos.scale})`;
                        }
                    }
                    if (data.profile_logo && data.profile_logo.image) {
                        const logoImg = document.getElementById('online-profile-logo-img');
                        if (logoImg) {
                            logoImg.src = data.profile_logo.image;
                            const pos = data.profile_logo.position || { x: 50, y: 50, scale: 1 };
                            logoImg.style.objectPosition = `${pos.x}% ${pos.y}%`;
                            logoImg.style.transform = `scale(${pos.scale})`;
                        }
                    }
                    if (typeof data.show_promo_banner !== 'undefined') {
                        const promoBanner = document.getElementById('online-promo-banner');
                        const promoSwitch = document.getElementById('promo-banner-switch');
                        const statusText = document.getElementById('promo-switch-status-text');
                        if (promoBanner) {
                            if (data.show_promo_banner) {
                                promoBanner.classList.remove('hidden');
                            } else {
                                promoBanner.classList.add('hidden');
                            }
                        }
                        if (promoSwitch) promoSwitch.checked = Boolean(data.show_promo_banner);
                        if (statusText) statusText.textContent = data.show_promo_banner ? 'กำลังแสดงแถบคูปอง' : 'ซ่อนแถบคูปองอยู่';
                    }
                    if (typeof data.show_loyalty_banner !== 'undefined') {
                        const loyaltyBanner = document.getElementById('online-loyalty-banner');
                        const loyaltySwitch = document.getElementById('loyalty-banner-switch');
                        const loyaltyStatusText = document.getElementById('loyalty-switch-status-text');
                        if (loyaltyBanner) {
                            loyaltyBanner.classList.toggle('hidden', !data.show_loyalty_banner);
                            loyaltyBanner.classList.toggle('block', Boolean(data.show_loyalty_banner));
                        }
                        if (loyaltySwitch) loyaltySwitch.checked = Boolean(data.show_loyalty_banner);
                        if (loyaltyStatusText) loyaltyStatusText.textContent = data.show_loyalty_banner ? 'กำลังแสดงแถบสะสมแต้ม' : 'ซ่อนแถบสะสมแต้มอยู่';
                    }
                }
            } catch (e) {
                __catLiveBackoffUntil = Date.now() + 12000;
            } finally {
                __catLiveInFlight = false;
            }
        }

        function applyOnlineCategorySyncMessage(data) {
            if (!data || !data.action) return;
            if (data.action === 'material_updated' && data.material_id) {
                document.querySelectorAll(`.product-item[data-raw-id="${data.material_id}"]`).forEach(el => {
                    if (data.name) {
                        el.setAttribute('data-name', data.name);
                        const h3 = el.querySelector('h3');
                        if (h3) h3.textContent = data.name;
                    }
                    if (data.image_url) {
                        const img = el.querySelector('img');
                        if (img) img.src = data.image_url;
                    }
                    if (data.category_slug) {
                        el.setAttribute('data-category', data.category_slug);
                    }
                });
                const activePill = document.querySelector('.online-cat-pill.active');
                if (activePill) {
                    filterOnlineCategory(activePill.getAttribute('data-cat') || 'all', activePill);
                }
                refreshOnlineCategoriesLive();
                return;
            }
            if (data.action === 'hero_banner_updated' && data.hero) {
                const bannerImg = document.getElementById('online-hero-banner-img');
                if (bannerImg) {
                    bannerImg.src = data.hero.image;
                    bannerImg.style.objectPosition = `${data.hero.x}% ${data.hero.y}%`;
                    bannerImg.style.transform = `scale(${data.hero.scale})`;
                }
            }
            if (data.action === 'profile_logo_updated' && data.logo) {
                const logoImg = document.getElementById('online-profile-logo-img');
                if (logoImg) {
                    logoImg.src = data.logo.image;
                    logoImg.style.objectPosition = `${data.logo.x}% ${data.logo.y}%`;
                    logoImg.style.transform = `scale(${data.logo.scale})`;
                }
            }
            if (data.action === 'promo_banner_toggled') {
                const promoBanner = document.getElementById('online-promo-banner');
                const promoSwitch = document.getElementById('promo-banner-switch');
                const statusText = document.getElementById('promo-switch-status-text');
                if (promoBanner) {
                    if (data.show) {
                        promoBanner.classList.remove('hidden');
                    } else {
                        promoBanner.classList.add('hidden');
                    }
                }
                if (promoSwitch) promoSwitch.checked = Boolean(data.show);
                if (statusText) statusText.textContent = data.show ? 'กำลังแสดงแถบคูปอง' : 'ซ่อนแถบคูปองอยู่';
            }
            if (data.action === 'loyalty_banner_toggled') {
                const loyaltyBanner = document.getElementById('online-loyalty-banner');
                const loyaltySwitch = document.getElementById('loyalty-banner-switch');
                const loyaltyStatusText = document.getElementById('loyalty-switch-status-text');
                if (loyaltyBanner) {
                    loyaltyBanner.classList.toggle('hidden', !data.show);
                    loyaltyBanner.classList.toggle('block', Boolean(data.show));
                }
                if (loyaltySwitch) loyaltySwitch.checked = Boolean(data.show);
                if (loyaltyStatusText) loyaltyStatusText.textContent = data.show ? 'กำลังแสดงแถบสะสมแต้ม' : 'ซ่อนแถบสะสมแต้มอยู่';
            }
            const oldSlug = data.old_slug || data.slug;
            const pill = document.querySelector(`.online-cat-pill[data-cat="${oldSlug}"]`);
            if (data.action === 'category_deleted' || (data.action === 'category_updated' && data.is_active === false)) {
                if (pill) pill.style.display = 'none';
                return;
            }
            if (data.action === 'category_updated' && pill) {
                if (data.slug && data.slug !== oldSlug) {
                    pill.setAttribute('data-cat', data.slug);
                    pill.setAttribute('onclick', `filterOnlineCategory('${data.slug}', this)`);
                    document.querySelectorAll(`[data-category="${oldSlug}"]`).forEach(item => item.setAttribute('data-category', data.slug));
                }
                const label = pill.querySelector('.cat-label');
                if (label && data.name) label.textContent = data.name;
                const img = pill.querySelector('img');
                if (img && data.icon) img.src = data.icon;
                pill.style.display = '';
            }
            refreshOnlineCategoriesLive();
        }

        // =========================================================================
        // MASTER SETTINGS MENU (3-DOTS POPUP & PROMO BANNER TOGGLE)
        // =========================================================================
        function toggleMasterSettingsMenu(event) {
            if (event) {
                event.stopPropagation();
            }
            const menu = document.getElementById('master-settings-menu');
            const btn = document.getElementById('btn-master-settings');
            if (!menu) return;

            // Move to document.body so it floats cleanly above all containers without stacking context issues
            if (menu.parentElement !== document.body) {
                document.body.appendChild(menu);
            }

            const isHidden = menu.classList.contains('hidden');
            if (isHidden) {
                if (btn) {
                    const rect = btn.getBoundingClientRect();
                    menu.style.position = 'fixed';
                    menu.style.top = `${rect.bottom + 8}px`;
                    const rightOffset = Math.max(8, window.innerWidth - rect.right);
                    menu.style.right = `${rightOffset}px`;
                    menu.style.left = 'auto';
                    menu.style.zIndex = '9999';
                }
                menu.classList.remove('hidden');
                setTimeout(() => {
                    document.addEventListener('click', handleMasterMenuClickOutside, { once: true });
                    window.addEventListener('scroll', closeMasterSettingsMenu, { passive: true, once: true });
                }, 10);
            } else {
                menu.classList.add('hidden');
            }
        }

        function closeMasterSettingsMenu() {
            const menu = document.getElementById('master-settings-menu');
            if (menu) menu.classList.add('hidden');
            document.removeEventListener('click', handleMasterMenuClickOutside);
        }

        function handleMasterMenuClickOutside(event) {
            const menu = document.getElementById('master-settings-menu');
            const btn = document.getElementById('btn-master-settings');
            if (menu && !menu.contains(event.target) && (!btn || !btn.contains(event.target))) {
                menu.classList.add('hidden');
            }
        }

        async function togglePromoBannerVisibility(shouldShow) {
            const promoBanner = document.getElementById('online-promo-banner');
            const statusText = document.getElementById('promo-switch-status-text');

            if (promoBanner) {
                if (shouldShow) {
                    promoBanner.classList.remove('hidden');
                } else {
                    promoBanner.classList.add('hidden');
                }
            }
            if (statusText) {
                statusText.textContent = shouldShow ? 'กำลังแสดงแถบคูปอง' : 'ซ่อนแถบคูปองอยู่';
            }

            try {
                const res = await fetch(@json(route('online.toggle_promo_banner', $storeParams)), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({ show: shouldShow })
                });
                const data = await res.json();
                if (data && data.success) {
                    showToast(shouldShow ? 'เปิดแสดงแถบโปรโมชั่นแล้ว' : 'ปิดการแสดงแถบโปรโมชั่นแล้ว');
                    if ('BroadcastChannel' in window) {
                        try {
                            const catChannel = new BroadcastChannel('mala_category_sync_channel');
                            catChannel.postMessage({ action: 'promo_banner_toggled', show: shouldShow });
                        } catch (e) {}
                    }
                } else {
                    showToast(data.message || 'ตั้งค่าไม่สำเร็จ');
                }
            } catch (err) {
                showToast('เกิดข้อผิดพลาดในการเชื่อมต่อ');
            }
        }

        async function toggleLoyaltyBannerVisibility(shouldShow) {
            const loyaltyBanner = document.getElementById('online-loyalty-banner');
            const loyaltyStatusText = document.getElementById('loyalty-switch-status-text');
            if (loyaltyBanner) {
                loyaltyBanner.classList.toggle('hidden', !shouldShow);
                loyaltyBanner.classList.toggle('block', Boolean(shouldShow));
            }
            if (loyaltyStatusText) {
                loyaltyStatusText.textContent = shouldShow ? 'กำลังแสดงแถบสะสมแต้ม' : 'ซ่อนแถบสะสมแต้มอยู่';
            }

            try {
                const res = await fetch(@json(route('online.toggle_loyalty_banner', $storeParams)), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({ show: shouldShow })
                });
                const data = await res.json();
                if (data && data.success) {
                    showToast(shouldShow ? 'เปิดแสดงแถบสะสมแต้มแล้ว' : 'ปิดการแสดงแถบสะสมแต้มแล้ว');
                    if ('BroadcastChannel' in window) {
                        try {
                            const catChannel = new BroadcastChannel('mala_category_sync_channel');
                            catChannel.postMessage({ action: 'loyalty_banner_toggled', show: shouldShow });
                        } catch (e) {}
                    }
                } else {
                    showToast(data.message || 'ตั้งค่าไม่สำเร็จ');
                }
            } catch (err) {
                showToast('เกิดข้อผิดพลาดในการเชื่อมต่อ');
            }
        }

        // =========================================================================
        // HERO BANNER SETTINGS (MOBILE COVER BANNER ADMIN MODAL)
        // =========================================================================
        const defaultHeroImageUrl = '{{ asset("assets/online/hero-banner-ref.png") }}';
        let currentHeroBanner = {
            image: @json($heroBannerImage ?? asset('assets/online/hero-banner-ref.png')),
            x: {{ $heroBannerPosition['x'] ?? 50 }},
            y: {{ $heroBannerPosition['y'] ?? 50 }},
            scale: {{ $heroBannerPosition['scale'] ?? 1 }},
            history: @json($heroBannerHistory ?? [asset('assets/online/hero-banner-ref.png')])
        };

        function openHeroBannerModal() {
            const modal = document.getElementById('hero-banner-modal');
            if (!modal) return;
            renderHeroPreview();
            renderHeroHistoryGrid();
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeHeroBannerModal() {
            const modal = document.getElementById('hero-banner-modal');
            if (!modal) return;
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        function renderHeroPreview() {
            const previewImg = document.getElementById('modal-hero-preview-img');
            const sliderX = document.getElementById('hero-slider-x');
            const sliderY = document.getElementById('hero-slider-y');
            const sliderScale = document.getElementById('hero-slider-scale');
            const valX = document.getElementById('hero-val-x');
            const valY = document.getElementById('hero-val-y');
            const valScale = document.getElementById('hero-val-scale');

            if (previewImg) {
                previewImg.src = currentHeroBanner.image;
                previewImg.style.objectPosition = `${currentHeroBanner.x}% ${currentHeroBanner.y}%`;
                previewImg.style.transform = `scale(${currentHeroBanner.scale})`;
            }

            if (sliderX) sliderX.value = currentHeroBanner.x;
            if (sliderY) sliderY.value = currentHeroBanner.y;
            if (sliderScale) sliderScale.value = currentHeroBanner.scale;

            if (valX) valX.textContent = `${currentHeroBanner.x}%`;
            if (valY) valY.textContent = `${currentHeroBanner.y}%`;
            if (valScale) valScale.textContent = `${currentHeroBanner.scale}x`;
        }

        function renderHeroHistoryGrid() {
            const grid = document.getElementById('hero-history-grid');
            if (!grid) return;

            const list = Array.isArray(currentHeroBanner.history) ? currentHeroBanner.history : [];
            if (list.length === 0) {
                grid.innerHTML = '<div class="col-span-4 text-center text-xs text-slate-400 py-3">ยังไม่มีประวัติภาพปก</div>';
                return;
            }

            grid.innerHTML = list.map(url => {
                const isSelected = (url === currentHeroBanner.image);
                const isDefault = url.includes('hero-banner-ref.png');
                const safeUrl = String(url).replace(/'/g, "\\'");

                return `
                    <div class="relative group rounded-xl overflow-visible aspect-[16/8] border-2 ${isSelected ? 'border-[#E50914] ring-2 ring-rose-200' : 'border-slate-200 hover:border-slate-300'} bg-slate-900 cursor-pointer transition select-none" onclick="selectHeroHistoryImage('${safeUrl}')">
                        <img src="${url}" alt="ภาพปกประวัติ" class="w-full h-full object-cover rounded-[10px]">
                        ${isSelected ? '<span class="absolute bottom-1 left-1 px-1 py-0.2 rounded bg-[#E50914] text-white text-[8px] font-bold">เลือกอยู่</span>' : ''}
                        ${isDefault ? '' : `
                            <button type="button"
                                    onclick="deleteHeroHistoryImage(event, '${safeUrl}')"
                                    class="absolute -top-1.5 -right-1.5 w-5 h-5 rounded-full bg-rose-600 hover:bg-rose-700 text-white flex items-center justify-center text-[10px] font-bold shadow-md cursor-pointer z-20 active:scale-90 transition-transform"
                                    title="ลบภาพนี้">
                                ✕
                            </button>
                        `}
                    </div>
                `;
            }).join('');
        }

        function selectHeroHistoryImage(url) {
            currentHeroBanner.image = url;
            renderHeroPreview();
            renderHeroHistoryGrid();
            const bannerImg = document.getElementById('online-hero-banner-img');
            if (bannerImg) {
                bannerImg.src = url;
            }
        }

        function nudgeHeroPos(dx, dy) {
            currentHeroBanner.x = Math.max(0, Math.min(100, Math.round(currentHeroBanner.x + dx)));
            currentHeroBanner.y = Math.max(0, Math.min(100, Math.round(currentHeroBanner.y + dy)));
            renderHeroPreview();
        }

        function nudgeHeroZoom(dScale) {
            currentHeroBanner.scale = Math.max(1, Math.min(2.5, +(currentHeroBanner.scale + dScale).toFixed(2)));
            renderHeroPreview();
        }

        function updateHeroSliderPos() {
            const sliderX = document.getElementById('hero-slider-x');
            const sliderY = document.getElementById('hero-slider-y');
            const sliderScale = document.getElementById('hero-slider-scale');

            if (sliderX) currentHeroBanner.x = Number(sliderX.value);
            if (sliderY) currentHeroBanner.y = Number(sliderY.value);
            if (sliderScale) currentHeroBanner.scale = Number(sliderScale.value);

            renderHeroPreview();
        }

        function resetHeroBannerPosition() {
            currentHeroBanner.x = 50;
            currentHeroBanner.y = 50;
            currentHeroBanner.scale = 1;
            renderHeroPreview();
            showToast('รีเซ็ตตำแหน่งภาพปกเป็นกึ่งกลางแล้ว');
        }

        function restoreDefaultHeroImage() {
            currentHeroBanner.image = defaultHeroImageUrl;
            currentHeroBanner.x = 50;
            currentHeroBanner.y = 50;
            currentHeroBanner.scale = 1;
            renderHeroPreview();
            renderHeroHistoryGrid();
            showToast('คืนค่าภาพปกเริ่มต้นของร้านแล้ว');
        }

        async function handleHeroBannerUpload(event) {
            const file = event.target.files && event.target.files[0];
            if (!file) return;

            const label = document.getElementById('hero-upload-label');
            if (label) label.textContent = '⏳ กำลังประมวลผลและบีบอัดภาพความละเอียดสูง...';

            const reader = new FileReader();
            reader.onload = function(e) {
                const img = new Image();
                img.onload = async function() {
                    const canvas = document.getElementById('hero-compress-canvas');
                    if (!canvas) return;
                    const ctx = canvas.getContext('2d');

                    // Maximum dimension 1920 to keep crystal clear sharpness while avoiding upload timeouts
                    const maxDim = 1920;
                    let width = img.width;
                    let height = img.height;

                    if (width > maxDim || height > maxDim) {
                        if (width > height) {
                            height = Math.round((height * maxDim) / width);
                            width = maxDim;
                        } else {
                            width = Math.round((width * maxDim) / height);
                            height = maxDim;
                        }
                    }

                    canvas.width = width;
                    canvas.height = height;
                    ctx.drawImage(img, 0, 0, width, height);

                    // High quality JPEG (0.92)
                    const base64Data = canvas.toDataURL('image/jpeg', 0.92);

                    try {
                        const res = await fetch(@json(route('online.hero_banner.upload', $storeParams)), {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}'
                            },
                            body: JSON.stringify({ image_base64: base64Data })
                        });
                        const data = await res.json();
                        if (data && data.success && data.url) {
                            currentHeroBanner.image = data.url;
                            if (Array.isArray(data.history)) {
                                currentHeroBanner.history = data.history;
                            }
                            renderHeroPreview();
                            renderHeroHistoryGrid();
                            const bannerImg = document.getElementById('online-hero-banner-img');
                            if (bannerImg) {
                                bannerImg.src = data.url;
                            }
                            showToast('อัปโหลดและบันทึกภาพปกแล้ว 📷');
                        } else {
                            showToast(data.message || 'อัปโหลดล้มเหลว');
                        }
                    } catch (err) {
                        showToast('เกิดข้อผิดพลาดในการเชื่อมต่อเซิร์ฟเวอร์');
                    } finally {
                        if (label) label.textContent = '📷 เลือกรูปภาพใหม่จากเครื่อง (บีบอัดความละเอียดสูงอัตโนมัติ)';
                        event.target.value = '';
                    }
                };
                img.src = e.target.result;
            };
            reader.readAsDataURL(file);
        }

        async function deleteHeroHistoryImage(event, url) {
            if (event) event.stopPropagation();
            if (!confirm('ต้องการลบภาพปกนี้ออกจากประวัติหรือไม่?')) return;

            try {
                const res = await fetch(@json(route('online.hero_banner.delete_history', $storeParams)), {
                    method: 'DELETE',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({ image_url: url })
                });
                const data = await res.json();
                if (data && data.success) {
                    if (Array.isArray(data.history)) {
                        currentHeroBanner.history = data.history;
                    }
                    if (data.active_image) {
                        currentHeroBanner.image = data.active_image;
                    }
                    renderHeroPreview();
                    renderHeroHistoryGrid();
                    showToast('ลบภาพปกออกจากประวัติแล้ว');
                } else {
                    showToast(data.message || 'ไม่สามารถลบภาพได้');
                }
            } catch (err) {
                showToast('เกิดข้อผิดพลาดในการเชื่อมต่อเซิร์ฟเวอร์');
            }
        }

        async function saveHeroBannerSettings() {
            const btn = document.getElementById('btn-save-hero-banner');
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<span>⏳ กำลังบันทึก...</span>';
            }

            try {
                const res = await fetch(@json(route('online.hero_banner.update', $storeParams)), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        image_url: currentHeroBanner.image,
                        pos_x: currentHeroBanner.x,
                        pos_y: currentHeroBanner.y,
                        scale: currentHeroBanner.scale
                    })
                });
                const data = await res.json();
                if (data && data.success) {
                    // Update main page hero banner live
                    const bannerImg = document.getElementById('online-hero-banner-img');
                    if (bannerImg) {
                        bannerImg.src = currentHeroBanner.image;
                        bannerImg.style.objectPosition = `${currentHeroBanner.x}% ${currentHeroBanner.y}%`;
                        bannerImg.style.transform = `scale(${currentHeroBanner.scale})`;
                    }
                    if (Array.isArray(data.history)) {
                        currentHeroBanner.history = data.history;
                    }
                    closeHeroBannerModal();
                    showToast('บันทึกภาพปกหน้าร้านเรียบร้อยแล้ว 🔥');

                    if ('BroadcastChannel' in window) {
                        try {
                            const catChannel = new BroadcastChannel('mala_category_sync_channel');
                            catChannel.postMessage({ action: 'hero_banner_updated', hero: currentHeroBanner });
                        } catch (e) {}
                    }
                } else {
                    showToast(data.message || 'บันทึกภาพปล้มเหลว');
                }
            } catch (err) {
                showToast('เกิดข้อผิดพลาดในการเชื่อมต่อเซิร์ฟเวอร์');
            } finally {
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = '<span>💾 บันทึกภาพปกนี้</span>';
                }
            }
        }

        // =========================================================================
        // PROFILE LOGO SETTINGS (MOBILE LOGO BADGE ADMIN MODAL)
        // =========================================================================
        const defaultProfileLogoUrl = '{{ asset("assets/brand/logo-card.png") }}';
        let currentProfileLogo = {
            image: @json($profileLogoImage ?? asset('assets/brand/logo-card.png')),
            x: {{ $profileLogoPosition['x'] ?? 50 }},
            y: {{ $profileLogoPosition['y'] ?? 50 }},
            scale: {{ $profileLogoPosition['scale'] ?? 1 }},
            history: @json($profileLogoHistory ?? [asset('assets/brand/logo-card.png')])
        };

        function openProfileLogoModal() {
            const modal = document.getElementById('profile-logo-modal');
            if (!modal) return;
            renderProfileLogoPreview();
            renderProfileLogoHistoryGrid();
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeProfileLogoModal() {
            const modal = document.getElementById('profile-logo-modal');
            if (!modal) return;
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        function renderProfileLogoPreview() {
            const previewImg = document.getElementById('modal-logo-preview-img');
            const sliderX = document.getElementById('logo-slider-x');
            const sliderY = document.getElementById('logo-slider-y');
            const sliderScale = document.getElementById('logo-slider-scale');
            const valX = document.getElementById('logo-val-x');
            const valY = document.getElementById('logo-val-y');
            const valScale = document.getElementById('logo-val-scale');

            if (previewImg) {
                previewImg.src = currentProfileLogo.image;
                previewImg.style.objectPosition = `${currentProfileLogo.x}% ${currentProfileLogo.y}%`;
                previewImg.style.transform = `scale(${currentProfileLogo.scale})`;
            }

            if (sliderX) sliderX.value = currentProfileLogo.x;
            if (sliderY) sliderY.value = currentProfileLogo.y;
            if (sliderScale) sliderScale.value = currentProfileLogo.scale;

            if (valX) valX.textContent = `${currentProfileLogo.x}%`;
            if (valY) valY.textContent = `${currentProfileLogo.y}%`;
            if (valScale) valScale.textContent = `${currentProfileLogo.scale}x`;
        }

        function renderProfileLogoHistoryGrid() {
            const grid = document.getElementById('logo-history-grid');
            if (!grid) return;

            const list = Array.isArray(currentProfileLogo.history) ? currentProfileLogo.history : [];
            if (list.length === 0) {
                grid.innerHTML = '<div class="col-span-4 text-center text-xs text-slate-400 py-3">ยังไม่มีประวัติรูปโปรไฟล์</div>';
                return;
            }

            grid.innerHTML = list.map(url => {
                const isSelected = (url === currentProfileLogo.image);
                const isDefault = url.includes('logo-card.png');
                const safeUrl = String(url).replace(/'/g, "\\'");

                return `
                    <div class="relative group rounded-xl overflow-visible aspect-square border-2 ${isSelected ? (STORE_IS_CLONED ? 'border-slate-900 ring-2 ring-slate-300' : 'border-[#900000] ring-2 ring-rose-200') : 'border-slate-200 hover:border-slate-300'} ${STORE_IS_CLONED ? 'bg-black' : 'bg-[#900000]'} cursor-pointer transition select-none flex items-center justify-center p-0.5" onclick="selectProfileLogoHistoryImage('${safeUrl}')">
                        <img src="${url}" alt="ภาพโปรไฟล์ประวัติ" class="w-full h-full ${STORE_IS_CLONED ? 'object-contain p-1' : 'object-cover'} rounded-[10px]">
                        ${isSelected ? '<span class="absolute bottom-1 left-1 px-1 py-0.2 rounded bg-[#900000] text-white text-[8px] font-bold">เลือกอยู่</span>' : ''}
                        ${isDefault ? '' : `
                            <button type="button"
                                    onclick="deleteProfileLogoHistoryImage(event, '${safeUrl}')"
                                    class="absolute -top-1.5 -right-1.5 w-5 h-5 rounded-full bg-rose-600 hover:bg-rose-700 text-white flex items-center justify-center text-[10px] font-bold shadow-md cursor-pointer z-20 active:scale-90 transition-transform"
                                    title="ลบภาพนี้">
                                ✕
                            </button>
                        `}
                    </div>
                `;
            }).join('');
        }

        function selectProfileLogoHistoryImage(url) {
            currentProfileLogo.image = url;
            renderProfileLogoPreview();
            renderProfileLogoHistoryGrid();
            const logoImg = document.getElementById('online-profile-logo-img');
            if (logoImg) {
                logoImg.src = url;
            }
        }

        function nudgeLogoPos(dx, dy) {
            currentProfileLogo.x = Math.max(0, Math.min(100, Math.round(currentProfileLogo.x + dx)));
            currentProfileLogo.y = Math.max(0, Math.min(100, Math.round(currentProfileLogo.y + dy)));
            renderProfileLogoPreview();
        }

        function nudgeLogoZoom(dScale) {
            currentProfileLogo.scale = Math.max(1, Math.min(2.5, +(currentProfileLogo.scale + dScale).toFixed(2)));
            renderProfileLogoPreview();
        }

        function updateLogoSliderPos() {
            const sliderX = document.getElementById('logo-slider-x');
            const sliderY = document.getElementById('logo-slider-y');
            const sliderScale = document.getElementById('logo-slider-scale');

            if (sliderX) currentProfileLogo.x = Number(sliderX.value);
            if (sliderY) currentProfileLogo.y = Number(sliderY.value);
            if (sliderScale) currentProfileLogo.scale = Number(sliderScale.value);

            renderProfileLogoPreview();
        }

        function resetProfileLogoPosition() {
            currentProfileLogo.x = 50;
            currentProfileLogo.y = 50;
            currentProfileLogo.scale = 1;
            renderProfileLogoPreview();
            showToast('รีเซ็ตตำแหน่งรูปโปรไฟล์เป็นกึ่งกลางแล้ว');
        }

        function restoreDefaultLogoImage() {
            currentProfileLogo.image = defaultProfileLogoUrl;
            currentProfileLogo.x = 50;
            currentProfileLogo.y = 50;
            currentProfileLogo.scale = 1;
            renderProfileLogoPreview();
            renderProfileLogoHistoryGrid();
            showToast('คืนค่าโลโก้เริ่มต้นของร้านแล้ว');
        }

        async function handleProfileLogoUpload(event) {
            const file = event.target.files && event.target.files[0];
            if (!file) return;

            const label = document.getElementById('logo-upload-label');
            if (label) label.textContent = '⏳ กำลังประมวลผลและบีบอัดภาพความละเอียดสูง...';

            const reader = new FileReader();
            reader.onload = function(e) {
                const img = new Image();
                img.onload = async function() {
                    const canvas = document.getElementById('logo-compress-canvas');
                    if (!canvas) return;
                    const ctx = canvas.getContext('2d');

                    const maxDim = 1024;
                    let width = img.width;
                    let height = img.height;

                    if (width > maxDim || height > maxDim) {
                        if (width > height) {
                            height = Math.round((height * maxDim) / width);
                            width = maxDim;
                        } else {
                            width = Math.round((width * maxDim) / height);
                            height = maxDim;
                        }
                    }

                    canvas.width = width;
                    canvas.height = height;
                    ctx.drawImage(img, 0, 0, width, height);

                    const base64Data = canvas.toDataURL('image/png', 0.95);

                    try {
                        const res = await fetch(@json(route('online.profile_logo.upload', $storeParams)), {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}'
                            },
                            body: JSON.stringify({ image_base64: base64Data })
                        });
                        const data = await res.json();
                        if (data && data.success && data.url) {
                            currentProfileLogo.image = data.url;
                            if (Array.isArray(data.history)) {
                                currentProfileLogo.history = data.history;
                            }
                            renderProfileLogoPreview();
                            renderProfileLogoHistoryGrid();
                            const logoImg = document.getElementById('online-profile-logo-img');
                            if (logoImg) {
                                logoImg.src = data.url;
                            }
                            showToast('อัปโหลดและบันทึกรูปโปรไฟล์แล้ว 📷');
                        } else {
                            showToast(data.message || 'อัปโหลดล้มเหลว');
                        }
                    } catch (err) {
                        showToast('เกิดข้อผิดพลาดในการเชื่อมต่อเซิร์ฟเวอร์');
                    } finally {
                        if (label) label.textContent = '📷 เลือกรูปภาพใหม่จากเครื่อง (บีบอัดความละเอียดสูงอัตโนมัติ)';
                        event.target.value = '';
                    }
                };
                img.src = e.target.result;
            };
            reader.readAsDataURL(file);
        }

        async function deleteProfileLogoHistoryImage(event, url) {
            if (event) event.stopPropagation();
            if (!confirm('ต้องการลบรูปโปรไฟล์นี้ออกจากประวัติหรือไม่?')) return;

            try {
                const res = await fetch(@json(route('online.profile_logo.delete_history', $storeParams)), {
                    method: 'DELETE',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({ image_url: url })
                });
                const data = await res.json();
                if (data && data.success) {
                    if (Array.isArray(data.history)) {
                        currentProfileLogo.history = data.history;
                    }
                    if (data.active_image) {
                        currentProfileLogo.image = data.active_image;
                    }
                    renderProfileLogoPreview();
                    renderProfileLogoHistoryGrid();
                    showToast('ลบรูปโปรไฟล์ออกจากประวัติแล้ว');
                } else {
                    showToast(data.message || 'ไม่สามารถลบภาพได้');
                }
            } catch (err) {
                showToast('เกิดข้อผิดพลาดในการเชื่อมต่อเซิร์ฟเวอร์');
            }
        }

        async function saveProfileLogoSettings() {
            const btn = document.getElementById('btn-save-profile-logo');
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<span>⏳ กำลังบันทึก...</span>';
            }

            try {
                const res = await fetch(@json(route('online.profile_logo.update', $storeParams)), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        image_url: currentProfileLogo.image,
                        pos_x: currentProfileLogo.x,
                        pos_y: currentProfileLogo.y,
                        scale: currentProfileLogo.scale
                    })
                });
                const data = await res.json();
                if (data && data.success) {
                    const logoImg = document.getElementById('online-profile-logo-img');
                    if (logoImg) {
                        logoImg.src = currentProfileLogo.image;
                        logoImg.style.objectPosition = `${currentProfileLogo.x}% ${currentProfileLogo.y}%`;
                        logoImg.style.transform = `scale(${currentProfileLogo.scale})`;
                    }
                    if (Array.isArray(data.history)) {
                        currentProfileLogo.history = data.history;
                    }
                    closeProfileLogoModal();
                    showToast('บันทึกรูปโปรไฟล์ร้านเรียบร้อยแล้ว 🔥');

                    if ('BroadcastChannel' in window) {
                        try {
                            const catChannel = new BroadcastChannel('mala_category_sync_channel');
                            catChannel.postMessage({ action: 'profile_logo_updated', logo: currentProfileLogo });
                        } catch (e) {}
                    }
                } else {
                    showToast(data.message || 'บันทึกภาพล้มเหลว');
                }
            } catch (err) {
                showToast('เกิดข้อผิดพลาดในการเชื่อมต่อเซิร์ฟเวอร์');
            } finally {
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = '<span>💾 บันทึกรูปโปรไฟล์นี้</span>';
                }
            }
        }

        document.addEventListener('DOMContentLoaded', () => {
            if ('BroadcastChannel' in window) {
                try {
                    const catChannel = new BroadcastChannel('mala_category_sync_channel');
                    catChannel.onmessage = (ev) => applyOnlineCategorySyncMessage(ev.data);
                    const posChannel = new BroadcastChannel('mala_pos_sync_channel');
                    posChannel.onmessage = (ev) => applyOnlineCategorySyncMessage(ev.data);
                    const invChannel = new BroadcastChannel('mala_inventory_sync_channel');
                    invChannel.onmessage = () => refreshOnlineCategoriesLive();
                } catch (e) {}
            }
            setInterval(() => {
                if (!document.hidden) refreshOnlineCategoriesLive();
            }, 20000);
            document.addEventListener('visibilitychange', () => {
                if (document.visibilityState === 'visible') refreshOnlineCategoriesLive();
            });
        });
    </script>
    <x-promo-popup :storeCtx="$ctx" />
    <x-avatar-system :storeCtx="$ctx" />
</body>
</html>
