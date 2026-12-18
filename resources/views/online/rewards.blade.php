@php
    $ctx = $storeCtx ?? \App\Support\StorefrontHelper::resolveContext();
    $loy = $loyaltyConfig ?? \App\Support\StorefrontHelper::getLoyaltyConfig();
    $storeParams = \App\Support\StorefrontHelper::storeQueryParams($ctx);
    $pointValue = (float) ($loy['point_value_baht'] ?? 5);
    $minRedeem = max(1, (int) ($loy['min_points_to_redeem'] ?? 1));
    $maxLimit = max(0, (int) ($loy['max_points_per_redeem'] ?? 0));
    $maxSelectable = $maxLimit > 0 ? min((int) $reward->points, $maxLimit) : (int) $reward->points;
    $reviewBonusOn = !empty($loy['enabled']) && !empty($loy['review_bonus_enabled']) && ((int) ($loy['review_bonus_points'] ?? 0) > 0);
    $reviewBonusPts = (int) ($loy['review_bonus_points'] ?? 1);
    $worthBaht = (float) $reward->points * $pointValue;
    $accentBgCls = !empty($ctx['is_cloned']) ? 'bg-slate-900 hover:bg-black' : 'bg-[#D90012] hover:bg-[#B8000F]';
    $accentTextCls = !empty($ctx['is_cloned']) ? 'text-amber-700' : 'text-[#D90012]';
@endphp
<!DOCTYPE html>
<html lang="th" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>สะสมแต้ม & รีวิว - {{ $ctx['name'] }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('fonts/mala-street-font.css') }}">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <!-- Confetti JS for Reward Redemption & Review Celebration -->
    <script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.6.0/dist/confetti.browser.min.js"></script>

    <style>
        body { font-family: 'Prompt', sans-serif; }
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
        .hide-scrollbar::-webkit-scrollbar { display: none; }
        .hide-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }

        /* Dimmer soft glow for member phone bar (softer than banner-glow) */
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
    </style>
</head>
<body class="min-h-screen {{ request()->has('hub') ? 'bg-[#F6F7F9]' : 'bg-[#111317]' }} flex justify-center items-start selection:bg-[#E60018] selection:text-white">

    <!-- MOBILE CONTAINER (400 - 430px Frame Layout) -->
    <div class="w-full {{ request()->has('hub') ? 'max-w-none shadow-none' : 'max-w-[430px] shadow-[0_0_60px_rgba(0,0,0,0.6)]' }} min-h-screen bg-[#F6F7F9] flex flex-col justify-between relative overflow-hidden pb-16">

        <!-- ================================================================= -->
        <!-- 1. TOP HEADER                                                     -->
        <!-- ================================================================= -->
        <header class="sticky top-0 z-30 bg-white/95 backdrop-blur-md border-b border-slate-200/80 px-3.5 py-2.5 shadow-xs flex items-center justify-between gap-2">
            <div class="flex items-center gap-2 min-w-0">
                <a href="{{ route('online.index', $storeParams) }}"
                   class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-700 flex items-center justify-center transition-all shrink-0 active:scale-95"
                   title="กลับหน้าร้านค้า">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                    </svg>
                </a>
                <div class="min-w-0 leading-tight">
                    <h1 class="text-sm font-extrabold text-slate-900 truncate">แต้มสะสม & รีวิว • {{ $ctx['short_name'] }}</h1>
                    <p class="text-[10px] text-amber-700 font-medium">
                        1 แต้ม = ส่วนลด ฿{{ number_format($pointValue, 0) }} • ใช้ลดได้ตั้งแต่ {{ $minRedeem }} แต้มขึ้นไป
                    </p>
                </div>
            </div>

            <!-- Chat Button Quick Link -->
            <a href="{{ route('online.chat', $storeParams) }}"
               class="w-8 h-8 rounded-full bg-slate-900 hover:bg-black text-white flex items-center justify-center transition-all shrink-0 active:scale-95 shadow-xs"
               title="แชทกับร้านค้า">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
                </svg>
            </a>
        </header>

        <!-- MAIN SCROLLABLE CONTENT -->
        <main class="flex-1 overflow-y-auto px-3.5 py-3 space-y-3.5 hide-scrollbar">

            <!-- ============================================================= -->
            <!-- 2. CUSTOMER MEMBER BAR (SHOWS REAL CUSTOMER NAME & PHONE)     -->
            <!-- ============================================================= -->
            <div class="space-y-1.5">
                <div class="px-1 flex items-center justify-between gap-2">
                    <span class="text-sm sm:text-base font-black text-slate-900 tracking-tight leading-snug truncate">
                        สมาชิก: <span id="display-member-name" class="text-amber-700">{{ $reward->customer_name ?: 'ลูกค้าสมาชิก' }}</span>
                    </span>
                    <span id="rewards-ip-save-badge" class="text-[10px] font-semibold text-emerald-600 shrink-0 {{ !empty($hasIpSavedPhone) ? '' : 'hidden' }}">จำข้อมูลตาม IP แล้ว ✓</span>
                </div>

                <div class="bg-gradient-to-r from-slate-100 via-[#FFFBEB] to-[#FFEDD5] border-2 border-white rounded-[18px] p-2.5 sm:p-3 animate-soft-dim-glow shadow-xs flex items-center justify-between gap-2.5 transition-all">
                    <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
                        <div class="w-10 h-10 sm:w-11 sm:h-11 rounded-full bg-white border border-slate-100 shadow-xs flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5 sm:w-5.5 sm:h-5.5 {{ $accentTextCls }} shrink-0" viewBox="0 0 24 24" fill="currentColor">
                                <path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/>
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <div class="text-[11px] sm:text-xs text-amber-950/85 font-bold leading-tight truncate">
                                เบอร์สมาชิก (<span id="display-member-name-sub">{{ $reward->customer_name ?: 'ระบุชื่อ-เบอร์' }}</span>)
                            </div>
                            <div id="display-phone" class="text-base sm:text-lg font-black text-slate-900 truncate font-mono tracking-tight leading-snug">
                                {{ $reward->customer_phone }}
                            </div>
                        </div>
                    </div>

                    <button type="button"
                            onclick="openPhoneLookupModal()"
                            class="text-[11.5px] sm:text-xs font-extrabold text-amber-900 bg-white/95 hover:bg-amber-100 border border-amber-300/90 px-3 py-1.5 rounded-full shrink-0 transition-all shadow-2xs cursor-pointer active:scale-95">
                        แก้ไขชื่อ / เบอร์
                    </button>
                </div>
            </div>

            <!-- ============================================================= -->
            <!-- 3. TWO-CARD MEMBERSHIP LAYOUT (Card 1: Virtual Card, Card 2: Points & Redeem) -->
            <!-- ============================================================= -->
            @php
                $cardPrefix = !empty($ctx['is_cloned'])
                    ? (strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', (string) ($ctx['short_name'] ?? 'MB')), 0, 2)) ?: 'MB')
                    : 'MS';
                $cardSeq = str_pad((string) ($reward->id ?? 1), 4, '0', STR_PAD_LEFT);
                $cleanCardPhone = preg_replace('/[^0-9]/', '', (string) $reward->customer_phone);
                $cardLast4 = $cleanCardPhone !== '' ? str_pad(substr($cleanCardPhone, -4), 4, '0', STR_PAD_LEFT) : '0000';
                $onlineCardNumber = $cardPrefix . '-' . $cardSeq . '-' . $cardLast4;
                $isTrustCard = !empty($ctx['is_cloned']);
            @endphp

            <!-- CARD 1: Sleek Virtual Membership Card (Image 2 style: White text "TRUST." on shaded Black & Gold wave background) -->
            <section class="relative rounded-[24px] overflow-hidden p-5 text-white shadow-2xl min-h-[196px] flex flex-col justify-between {{ $isTrustCard ? 'border border-amber-400/25' : ('bg-gradient-to-br ' . $ctx['theme']['card_gradient'] . ' border ' . $ctx['theme']['card_border']) }}"
                     @if($isTrustCard) style="background: linear-gradient(135deg, #09090B 0%, #14120F 44%, #3D2B08 78%, #C49330 100%);" @endif>
                <!-- Smooth Flowing Gold Wave Ribbons (Image 2 aesthetic) -->
                <svg class="absolute inset-0 w-full h-full pointer-events-none" viewBox="0 0 400 240" preserveAspectRatio="none" aria-hidden="true">
                    <defs>
                        <linearGradient id="trustGoldWave1" x1="0%" y1="0%" x2="100%" y2="100%">
                            <stop offset="0%" stop-color="#FDE68A" stop-opacity="0.0" />
                            <stop offset="55%" stop-color="#D4A017" stop-opacity="0.22" />
                            <stop offset="100%" stop-color="#F59E0B" stop-opacity="0.38" />
                        </linearGradient>
                        <linearGradient id="trustGoldWave2" x1="0%" y1="100%" x2="100%" y2="0%">
                            <stop offset="0%" stop-color="#000000" stop-opacity="0.35" />
                            <stop offset="60%" stop-color="#B48327" stop-opacity="0.16" />
                            <stop offset="100%" stop-color="#FEF3C7" stop-opacity="0.28" />
                        </linearGradient>
                    </defs>
                    <path d="M-20 190 C90 120, 210 215, 420 55 L420 260 L-20 260 Z" fill="url(#trustGoldWave1)" />
                    <path d="M-10 220 C130 135, 250 185, 420 10 L420 135 C270 215, 130 185, -10 250 Z" fill="url(#trustGoldWave2)" />
                    <path d="M120 -10 C220 95, 310 20, 420 115 L420 0 Z" fill="#FBBF24" opacity="0.06" />
                </svg>
                <div class="absolute -right-12 -top-12 w-44 h-44 bg-amber-300/15 rounded-full blur-3xl pointer-events-none"></div>

                <!-- Top Row: White Brand Text + Minimal Chip -->
                <div class="relative flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <div class="text-2xl font-black tracking-tight text-white leading-none truncate">{{ $ctx['name'] }}</div>
                        <div class="text-[11px] font-medium text-white/80 mt-1.5 tracking-wide">บัตรสมาชิกออนไลน์ • {{ $ctx['short_name'] }}</div>
                    </div>
                    <span class="inline-flex items-center justify-center w-9 h-6 rounded-md border border-amber-200/45 bg-gradient-to-br from-amber-200/30 via-amber-400/20 to-black/30 backdrop-blur-xs shrink-0" aria-hidden="true">
                        <span class="w-5 h-3.5 border border-amber-200/50 rounded-[3px] grid grid-cols-2">
                            <span class="border-r border-amber-200/40"></span>
                            <span></span>
                        </span>
                    </span>
                </div>

                <!-- Middle Row: Prominent Card Number -->
                <div class="relative my-5">
                    <div class="text-[9px] uppercase tracking-[0.2em] text-white/60 font-semibold mb-1">เลขบัตรสมาชิก</div>
                    <div id="loyalty-card-number" class="text-[17px] sm:text-[19px] font-black font-mono tracking-[0.16em] text-white select-all drop-shadow-xs">
                        {{ $onlineCardNumber }}
                    </div>
                </div>

                <!-- Bottom Row: Cardholder Name + Overlapping Dual-Circle Mark -->
                <div class="relative flex items-end justify-between gap-3">
                    <div class="min-w-0">
                        <div class="text-[9px] uppercase tracking-wider text-white/65 font-semibold">ชื่อผู้รับแต้ม</div>
                        <div class="text-sm font-bold text-white truncate mt-0.5">{{ $reward->customer_name ?: 'ลูกค้าสมาชิก' }}</div>
                        <div class="text-[9.5px] text-white/65 mt-0.5">Virtual Member Card</div>
                    </div>
                    <div class="flex items-center shrink-0" aria-hidden="true">
                        <span class="w-7 h-7 rounded-full bg-white/90 border border-white/40 shadow-sm"></span>
                        <span class="w-7 h-7 rounded-full bg-amber-400/90 -ml-3 border border-amber-200/60 shadow-sm"></span>
                    </div>
                </div>
            </section>

            <!-- CARD 2: Separate Points Summary & Online-Only Redeem Card (Row 2) -->
            <section class="bg-white rounded-[24px] border border-slate-200/90 shadow-sm p-4 space-y-3.5 text-slate-900">
                <!-- Header: Section Title + Online-Only Badge + Live Points -->
                <div class="flex items-start justify-between gap-3 pb-3 border-b border-slate-100">
                    <div class="min-w-0 space-y-1">
                        <h3 class="text-sm font-extrabold text-slate-950 tracking-tight">ข้อมูลสะสมแต้ม</h3>
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-slate-100 border border-slate-200 text-[9.5px] font-bold text-slate-700">
                            <svg class="w-3 h-3 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="3" y="4" width="18" height="14" rx="2" />
                                <path d="M8 21h8m-4-3v3" />
                            </svg>
                            <span>แลกแต้มได้เฉพาะสั่งออนไลน์เท่านั้น</span>
                        </span>
                    </div>
                    <div class="text-right shrink-0 rounded-2xl bg-slate-950 text-white px-3 py-1.5 min-w-[82px]">
                        <div class="text-[9px] text-slate-300 font-semibold">แต้มพร้อมใช้</div>
                        <div id="live-points-count" class="text-2xl font-black text-amber-300 font-mono leading-tight">
                            {{ $reward->points }}
                        </div>
                        <div class="text-[9.5px] text-emerald-300 font-bold">
                            = ส่วนลด ฿{{ number_format($worthBaht, 0) }}
                        </div>
                    </div>
                </div>

                <!-- Rules Strip (Full readable text, no clipping) -->
                <div class="rounded-2xl bg-slate-50 border border-slate-200/80 px-3 py-2 flex flex-wrap items-center justify-between gap-1.5 text-[10.5px]">
                    <span class="font-bold text-slate-800">
                        สะสมได้เรื่อยๆ ไม่จำกัดเพดาน • 1 แต้ม = ฿{{ number_format($pointValue, 0) }}
                    </span>
                    <span class="px-2 py-0.5 rounded-full bg-white border border-slate-200 text-[9.5px] font-bold text-slate-700 shrink-0">
                        @if($maxLimit > 0)
                            สูงสุด {{ $maxLimit }} แต้ม/ครั้ง
                        @else
                            แลกตั้งแต่ {{ $minRedeem }} แต้มขึ้นไป
                        @endif
                    </span>
                </div>

                <!-- 3-Column Stats Grid -->
                <div class="grid grid-cols-3 divide-x divide-slate-200/80 rounded-2xl border border-slate-200/80 bg-white py-2.5 text-center">
                    <div class="px-1.5">
                        <div class="text-[9.5px] font-semibold text-slate-500">ได้รับต่อบิล</div>
                        <div class="text-xs font-black text-slate-950 mt-0.5">+{{ (int) ($loy['points_per_order'] ?? 1) }} แต้ม</div>
                    </div>
                    <div class="px-1.5">
                        <div class="text-[9.5px] font-semibold text-slate-500">สะสมตลอดกาล</div>
                        <div class="text-xs font-black text-amber-600 mt-0.5">{{ number_format($reward->total_stamps) }} แต้ม</div>
                    </div>
                    <div class="px-1.5">
                        <div class="text-[9.5px] font-semibold text-slate-500">แลกสิทธิ์แล้ว</div>
                        <div class="text-xs font-black text-emerald-600 mt-0.5">{{ number_format($reward->free_skewers_redeemed) }} ครั้ง</div>
                    </div>
                </div>

                <!-- Flexible Stepper & Online-Only Redeem Action -->
                <div>
                    @if(empty($loy['enabled']))
                        <div class="w-full py-2.5 px-4 rounded-2xl bg-slate-100 text-slate-500 font-bold text-xs text-center border border-slate-200">
                            ขณะนี้ระบบแลกแต้มปิดใช้งานชั่วคราว
                        </div>
                    @elseif($reward->points >= $minRedeem)
                        <div class="p-3 rounded-2xl bg-slate-50 border border-slate-200 space-y-2.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[11px] font-bold text-slate-800">เลือกจำนวนแต้มที่จะแลก:</span>
                                <div class="flex items-center gap-1.5">
                                    <button type="button" onclick="adjustRedeemPoints(-1)"
                                            class="w-7 h-7 rounded-xl bg-white hover:bg-slate-200 border border-slate-300 text-slate-900 font-black text-sm flex items-center justify-center cursor-pointer active:scale-90">−</button>
                                    <span id="redeem-points-selected" class="min-w-[28px] text-center font-mono font-black text-base text-slate-950">{{ $minRedeem }}</span>
                                    <button type="button" onclick="adjustRedeemPoints(1)"
                                            class="w-7 h-7 rounded-xl bg-white hover:bg-slate-200 border border-slate-300 text-slate-900 font-black text-sm flex items-center justify-center cursor-pointer active:scale-90">+</button>
                                    @if($maxSelectable > $minRedeem)
                                        <button type="button" onclick="setRedeemPointsMax()"
                                                class="px-2 py-1 rounded-lg bg-slate-950 hover:bg-slate-800 text-amber-300 text-[10px] font-bold cursor-pointer">
                                            ทั้งหมด ({{ $maxSelectable }})
                                        </button>
                                    @endif
                                </div>
                            </div>

                            <button type="button"
                                    id="btn-redeem-reward"
                                    onclick="redeemFlexiblePoints()"
                                    class="w-full py-2.5 px-4 rounded-2xl bg-slate-950 hover:bg-slate-800 text-white font-black text-xs shadow-md active:scale-95 transition-all flex items-center justify-center gap-1.5 cursor-pointer border border-amber-400/30">
                                <svg class="w-4 h-4 text-amber-300 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <rect x="3" y="8" width="18" height="4" rx="1" />
                                    <path d="M12 8v13M19 12v7a2 2 0 01-2 2H7a2 2 0 01-2-2v-7" />
                                    <path d="M7.5 8a2.5 2.5 0 010-5C10 3 12 8 12 8s2-5 4.5-5a2.5 2.5 0 010 5" />
                                </svg>
                                <span id="redeem-btn-label">แลกส่วนลด ฿{{ number_format($minRedeem * $pointValue, 0) }} (ใช้ {{ $minRedeem }} แต้ม)</span>
                            </button>
                            <p class="text-[9.5px] text-slate-500 text-center font-medium">
                                ใช้แลกส่วนลดได้ต่อเมื่อ<strong class="text-slate-800">สั่งออนไลน์เท่านั้น</strong> • คูปองจะส่งเข้าหน้าสั่งซื้ออัตโนมัติ
                            </p>
                        </div>
                    @else
                        <button type="button"
                                disabled
                                class="w-full py-2.5 px-4 rounded-2xl bg-slate-100 text-slate-500 font-bold text-xs cursor-not-allowed flex items-center justify-center gap-1.5 border border-slate-200">
                            <span>ต้องการอีก {{ max(0, $minRedeem - $reward->points) }} แต้มเพื่อแลกส่วนลดเริ่มต้น ฿{{ number_format($minRedeem * $pointValue, 0) }}</span>
                        </button>
                    @endif
                </div>
            </section>

            <!-- ============================================================= -->
            <!-- 4. ACTIVE REDEEMED VOUCHERS (คูปองส่วนลดที่แลกไว้)            -->
            <!-- ============================================================= -->
            <section id="vouchers-section" class="{{ $vouchers->isEmpty() ? 'hidden' : 'block' }} space-y-2">
                <div class="flex items-center justify-between">
                    <h3 class="text-xs font-extrabold text-slate-900 flex items-center gap-1">
                        <span>🎟️</span>
                        <span>คูปองส่วนลดจากแต้มสะสม</span>
                    </h3>
                    <span id="voucher-count-badge" class="text-[9.5px] bg-emerald-100 text-emerald-800 font-extrabold px-1.5 py-0.2 rounded-full">
                        {{ $vouchers->where('status', 'active')->count() }} ใบพร้อมใช้
                    </span>
                </div>

                <div id="vouchers-list" class="space-y-2">
                    @foreach($vouchers as $v)
                        @php $isUsedVoucher = $v->status !== 'active'; @endphp
                        <div class="rounded-2xl p-3 flex items-center justify-between gap-2 shadow-2xs border {{ $isUsedVoucher ? 'bg-slate-100 border-slate-200 opacity-70' : 'bg-gradient-to-r from-emerald-50 to-teal-50 border-emerald-200/90' }}">
                            <div class="min-w-0">
                                <div class="text-[11.5px] font-extrabold {{ $isUsedVoucher ? 'text-slate-600 line-through' : 'text-emerald-950' }} truncate">
                                    {{ $v->reward_title }}
                                </div>
                                <div class="text-[10px] {{ $isUsedVoucher ? 'text-slate-500' : 'text-emerald-700' }} flex items-center gap-1.5 mt-0.5">
                                    <span>รหัส:</span>
                                    <strong class="font-mono bg-white px-1.5 py-0.2 rounded border border-emerald-300 font-bold tracking-wider select-all">{{ $v->voucher_code }}</strong>
                                    @if($isUsedVoucher)
                                        <span class="px-1.5 py-0.2 rounded bg-slate-200 text-slate-600 text-[9px] font-bold">ใช้แล้ว</span>
                                    @endif
                                </div>
                                <div class="text-[9px] text-slate-400 mt-1">
                                    ใช้ได้ถึง: {{ $v->expires_at ? $v->expires_at->format('d/m/Y') : 'ไม่มีวันหมดอายุ' }}
                                </div>
                            </div>
                            @if(!$isUsedVoucher)
                                <div class="flex flex-col gap-1 shrink-0">
                                    <button type="button"
                                            onclick="applyVoucherInStorefront('{{ $v->voucher_code }}')"
                                            class="bg-slate-900 hover:bg-black text-white font-bold text-[10px] px-2.5 py-1 rounded-xl shadow-xs active:scale-95 transition-all cursor-pointer">
                                        ใช้ลดทันที
                                    </button>
                                    <button type="button"
                                            onclick="copyVoucherCode('{{ $v->voucher_code }}')"
                                            class="bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-[10px] px-2.5 py-1 rounded-xl shadow-xs active:scale-95 transition-all cursor-pointer">
                                        คัดลอกรหัส
                                    </button>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </section>

            <!-- ============================================================= -->
            <!-- 5. REVIEW FORM                                                -->
            <!-- ============================================================= -->
            <section class="bg-white rounded-3xl p-4 border {{ !empty($ctx['is_cloned']) ? 'border-slate-200' : 'border-rose-200/80' }} shadow-sm relative overflow-hidden">
                <div class="flex items-center justify-between gap-1">
                    <div class="flex items-center gap-1.5">
                        <div class="w-7 h-7 rounded-full {{ !empty($ctx['is_cloned']) ? 'bg-slate-900 text-amber-400' : 'bg-gradient-to-tr from-amber-400 to-rose-500 text-white' }} flex items-center justify-center font-black text-xs shrink-0">
                            ★
                        </div>
                        <div>
                            <h3 class="text-xs font-black text-slate-900 leading-tight">เขียนรีวิว & ให้คะแนนร้าน</h3>
                            <p class="text-[9.5px] text-slate-500 leading-tight">แชร์ความประทับใจให้เพื่อนๆ ทราบ</p>
                        </div>
                    </div>
                    @if($reviewBonusOn)
                        <span class="bg-gradient-to-r from-rose-600 to-amber-600 text-white text-[9.5px] font-black px-2 py-0.5 rounded-full shadow-2xs animate-pulse">
                            รับทันที +{{ $reviewBonusPts }} แต้ม 🎁
                        </span>
                    @else
                        <span class="bg-slate-100 text-slate-600 text-[9.5px] font-bold px-2 py-0.5 rounded-full border border-slate-200">
                            รีวิวร้านค้า ✨
                        </span>
                    @endif
                </div>

                <form id="review-form" onsubmit="handleReviewSubmit(event)" class="mt-3 space-y-2.5">
                    <!-- Rating Stars -->
                    <div>
                        <label class="block text-[10.5px] font-bold text-slate-700 mb-1">ให้คะแนนความพึงพอใจ:</label>
                        <div class="flex items-center gap-2">
                            <div class="flex items-center gap-1" id="star-rating-group">
                                @for($s = 1; $s <= 5; $s++)
                                    <button type="button" onclick="setReviewRating({{ $s }})" class="star-btn text-2xl text-amber-400 transition-transform hover:scale-125 focus:outline-none" data-rating="{{ $s }}">
                                        ★
                                    </button>
                                @endfor
                            </div>
                            <span id="rating-label" class="text-xs font-bold text-amber-600 ml-1">5 ดาว (ประทับใจมาก)</span>
                            <input type="hidden" id="review-rating-input" value="5">
                        </div>
                    </div>

                    <!-- Customer Name & Phone -->
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-[10px] font-bold text-slate-600 mb-0.5">ชื่อของคุณ *</label>
                            <input type="text" id="review-name-input" required placeholder="เช่น คุณเอ" value="{{ $reward->customer_name ?: 'ลูกค้า' }}" class="w-full bg-slate-50 text-slate-900 text-xs px-2.5 py-1.5 rounded-xl border border-slate-200 focus:border-rose-500 focus:bg-white outline-none">
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-slate-600 mb-0.5">เบอร์โทรศัพท์ (รับแต้ม) *</label>
                            <input type="tel" id="review-phone-input" required placeholder="08x-xxx-xxxx" value="{{ $reward->customer_phone }}" class="w-full bg-slate-50 text-slate-900 text-xs px-2.5 py-1.5 rounded-xl border border-slate-200 focus:border-rose-500 focus:bg-white outline-none font-mono">
                        </div>
                    </div>

                    <!-- Favorite Dishes Quick Selector -->
                    <div>
                        <label class="block text-[10px] font-bold text-slate-600 mb-1">เมนูโปรดที่คุณแนะนำ (แตะเลือกได้):</label>
                        <div class="flex flex-wrap gap-1" id="fav-dishes-chips">
                            @foreach($ctx['copy']['favorite_chips'] as $dish)
                                <button type="button" onclick="toggleDishChip(this, '{{ $dish }}')" class="dish-chip text-[9.5px] bg-slate-100 hover:bg-amber-50 text-slate-700 px-2 py-0.5 rounded-lg border border-slate-200 transition-all cursor-pointer">
                                    + {{ $dish }}
                                </button>
                            @endforeach
                        </div>
                        <input type="hidden" id="fav-dishes-input" value="">
                    </div>

                    <!-- Review Comment Textarea -->
                    <div>
                        <label class="block text-[10px] font-bold text-slate-600 mb-0.5">ความคิดเห็นของคุณ *</label>
                        <textarea id="review-comment-input" rows="2" required placeholder="{{ $ctx['copy']['review_placeholder'] }}" class="w-full bg-slate-50 text-slate-900 text-xs p-2.5 rounded-xl border border-slate-200 focus:border-amber-500 focus:bg-white outline-none resize-none"></textarea>
                    </div>

                    <!-- Photo Upload with Client-Side Canvas Compression & URL Conversion -->
                    <div>
                        <label class="block text-[10px] font-bold text-slate-600 mb-1">{{ $ctx['copy']['photo_label'] }}</label>
                        <input type="file" id="review-file-input" accept="image/*" class="hidden" onchange="handleReviewImageSelection(event)">

                        <div class="flex items-center gap-2">
                            <button type="button" onclick="document.getElementById('review-file-input').click()" class="bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold px-3 py-1.5 rounded-xl border border-slate-200 flex items-center gap-1.5 transition-all cursor-pointer active:scale-95">
                                <span>📷</span>
                                <span>{{ $ctx['copy']['photo_btn'] }}</span>
                            </button>
                            <span id="review-img-status" class="text-[9.5px] text-slate-400 truncate max-w-[200px]">ยังไม่ได้เลือกรูป</span>
                        </div>

                        <!-- Preview Thumbnail -->
                        <div id="review-img-preview-box" class="hidden mt-2 relative w-16 h-16 rounded-xl overflow-hidden border border-slate-200 shadow-2xs">
                            <img id="review-img-preview" src="" alt="รีวิวพรีวิว" class="w-full h-full object-cover">
                            <button type="button" onclick="clearReviewImage()" class="absolute top-0 right-0 bg-black/60 text-white w-4 h-4 text-[9px] flex items-center justify-center">✕</button>
                        </div>
                        <input type="hidden" id="review-image-url-input" value="">
                    </div>

                    <!-- Submit Review Button -->
                    <button type="submit" id="btn-submit-review" class="w-full py-2.5 rounded-2xl {{ $accentBgCls }} active:scale-95 text-white font-black text-xs shadow-md transition-all flex items-center justify-center gap-1.5 cursor-pointer">
                        <span>🚀</span>
                        <span>{{ $reviewBonusOn ? "ส่งรีวิวเพื่อรับ +{$reviewBonusPts} แต้มทันที" : 'ส่งรีวิวให้คะแนนร้านค้า' }}</span>
                    </button>
                </form>
            </section>

            <!-- ============================================================= -->
            <!-- 6. COMMUNITY REVIEWS FEED                                     -->
            <!-- ============================================================= -->
            <section class="space-y-2.5">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-xs font-extrabold text-slate-900">รีวิวจากลูกค้าตัวจริง</h3>
                        <p class="text-[9.5px] text-slate-500">คะแนนเฉลี่ย 4.9 ★ จากลูกค้ากว่า 500+ ท่าน</p>
                    </div>
                    <span class="text-xs font-black text-amber-500 bg-amber-50 px-2 py-0.5 rounded-full border border-amber-200">
                        ★ 4.9 / 5.0
                    </span>
                </div>

                <div id="reviews-feed" class="space-y-2">
                    @foreach($reviews as $rev)
                        <div class="bg-white rounded-2xl p-3 border border-slate-200/80 shadow-2xs space-y-1.5">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-1.5">
                                    <div class="w-6 h-6 rounded-full bg-rose-100 text-rose-700 flex items-center justify-center text-[10px] font-black">
                                        {{ mb_substr($rev->customer_name, 0, 1) }}
                                    </div>
                                    <div>
                                        <div class="text-[11px] font-bold text-slate-800 leading-tight">
                                            {{ $rev->customer_name }}
                                        </div>
                                        <div class="text-[9px] text-slate-400">
                                            {{ $rev->created_at ? $rev->created_at->format('d/m/Y') : 'ล่าสุด' }} • <span class="text-emerald-600 font-bold">✓ สั่งซื้อจริง</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="text-amber-400 text-xs">
                                    {{ str_repeat('★', $rev->rating) }}
                                </div>
                            </div>

                            @if($rev->favorite_dishes)
                                <div class="text-[9.5px] text-rose-700 bg-rose-50 px-2 py-0.5 rounded-md inline-block font-medium">
                                    เมนูโปรด: {{ $rev->favorite_dishes }}
                                </div>
                            @endif

                            <p class="text-xs text-slate-700 leading-relaxed">
                                {{ $rev->comment }}
                            </p>

                            @if($rev->image_url)
                                <div class="mt-1.5 rounded-xl overflow-hidden border border-slate-200 max-w-[200px]">
                                    <img src="{{ $rev->image_url }}" alt="รีวิวรูปภาพ" class="w-full h-28 object-cover cursor-pointer hover:opacity-95" onclick="viewFullImage('{{ $rev->image_url }}')">
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </section>

        </main>

        <!-- ================================================================= -->
        <!-- 7. BOTTOM MOBILE NAVIGATION BAR (3 Clean Tabs)                    -->
        <!-- ================================================================= -->
        <nav class="fixed bottom-0 z-30 w-full {{ request()->has('hub') ? 'max-w-none' : 'max-w-[430px]' }} bg-white/95 backdrop-blur-md border-t border-slate-200 grid grid-cols-3 py-1.5 shadow-lg">
            <a href="{{ route('online.index', $storeParams) }}" class="flex flex-col items-center justify-center text-slate-500 hover:text-slate-900">
                <span class="text-base">{{ !empty($ctx['is_cloned']) ? '☕' : '🍢' }}</span>
                <span class="text-[9.5px] font-medium mt-0.5">{{ !empty($ctx['is_cloned']) ? 'สั่งเมนู' : 'สั่งอาหาร' }}</span>
            </a>
            <a href="{{ route('online.chat', $storeParams) }}" class="flex flex-col items-center justify-center text-slate-500 hover:text-slate-900">
                <span class="text-base">💬</span>
                <span class="text-[9.5px] font-medium mt-0.5">แชทกับร้าน</span>
            </a>
            <a href="{{ route('online.rewards', $storeParams) }}" class="flex flex-col items-center justify-center {{ $accentTextCls }} font-bold">
                <span class="text-base">🎁</span>
                <span class="text-[9.5px] mt-0.5">สะสมแต้ม</span>
            </a>
        </nav>

    </div>

    <!-- ===================================================================== -->
    <!-- MODAL 1: NAME & PHONE LOOKUP MODAL                                    -->
    <!-- ===================================================================== -->
    <div id="phone-modal" class="fixed inset-0 z-50 bg-black/60 backdrop-blur-xs hidden items-center justify-center p-4">
        <div class="bg-white rounded-3xl p-5 max-w-xs w-full shadow-2xl relative animate-in fade-in zoom-in-95 duration-150">
            <button type="button" onclick="closePhoneLookupModal()" class="absolute top-3.5 right-3.5 text-slate-400 hover:text-slate-600 text-sm cursor-pointer">✕</button>

            <h3 class="text-sm font-extrabold text-slate-900 mb-1">ข้อมูลสมาชิก & ตรวจสอบแต้ม</h3>
            <p class="text-xs text-slate-500 mb-3">ระบุชื่อและเบอร์โทรศัพท์ของคุณเพื่อบันทึกข้อมูลอัตโนมัติตาม IP</p>

            <form onsubmit="handlePhoneLookup(event)" class="space-y-2.5">
                <div>
                    <label class="block text-[10.5px] font-bold text-slate-600 mb-0.5">ชื่อสมาชิก</label>
                    <input type="text" id="lookup-name-input" placeholder="เช่น คุณบอส" value="{{ $reward->customer_name }}" class="w-full bg-slate-50 text-slate-900 text-xs px-3 py-2 rounded-2xl border border-slate-200 focus:border-amber-500 outline-none">
                </div>
                <div>
                    <label class="block text-[10.5px] font-bold text-slate-600 mb-0.5">เบอร์โทรศัพท์</label>
                    <input type="tel" id="lookup-phone-input" required placeholder="08x-xxx-xxxx" value="{{ $reward->customer_phone !== '089-123-4567' ? $reward->customer_phone : '' }}" class="w-full bg-slate-50 text-slate-900 text-sm px-3.5 py-2 rounded-2xl border border-slate-200 focus:border-amber-500 font-mono outline-none">
                </div>
                <button type="submit" class="w-full py-2.5 rounded-2xl bg-slate-900 hover:bg-black text-white font-bold text-xs shadow-md cursor-pointer">
                    บันทึกชื่อ & เช็คแต้มของฉัน
                </button>
            </form>
        </div>
    </div>

    <!-- ===================================================================== -->
    <!-- MODAL 2: FULLSCREEN IMAGE VIEWER                                      -->
    <!-- ===================================================================== -->
    <div id="image-viewer-modal" class="fixed inset-0 z-50 bg-black/90 hidden items-center justify-center p-4" onclick="closeImageViewer()">
        <img id="image-viewer-img" src="" alt="รูปภาพขนาดเต็ม" class="max-w-full max-h-[85vh] rounded-2xl object-contain shadow-2xl">
        <button type="button" class="absolute top-4 right-4 text-white text-2xl font-bold bg-black/50 w-10 h-10 rounded-full flex items-center justify-center">✕</button>
    </div>

    <!-- JAVASCRIPT LOGIC -->
    <script>
        const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        const REWARDS_INDEX_URL = @json(route('online.rewards', $storeParams));
        const REWARDS_LOOKUP_URL = @json(route('online.rewards.lookup', $storeParams));
        const REWARDS_REVIEW_URL = @json(route('online.rewards.review', $storeParams));
        const REWARDS_REDEEM_URL = @json(route('online.rewards.redeem', $storeParams));
        const CHAT_UPLOAD_URL = @json(route('online.chat.upload_image', $storeParams));
        const POINT_VALUE_BAHT = {{ $pointValue }};
        const MIN_REDEEM_POINTS = {{ $minRedeem }};
        const MAX_REDEEM_SELECTABLE = {{ max(1, $maxSelectable) }};
        const HAS_REVIEW_BONUS = @json($reviewBonusOn);
        const REVIEW_BONUS_PTS = {{ $reviewBonusPts }};
        const CUSTOMER_AVAILABLE_POINTS = {{ (int) $reward->points }};
        let currentPhone = @json($reward->customer_phone);
        let selectedRedeemPoints = Math.min(Math.max(MIN_REDEEM_POINTS, 1), Math.max(1, MAX_REDEEM_SELECTABLE));
        let selectedDishes = [];

        function getCustomerDeviceKey() {
            let key = '';
            try { key = localStorage.getItem('mala_customer_device_key') || ''; } catch (e) {}
            if (!key) {
                const match = document.cookie.match(/(?:^|;\s*)mala_device_key=([^;]+)/);
                if (match && match[1]) key = decodeURIComponent(match[1]);
            }
            if (!key) {
                key = 'mala_dev_' + Math.random().toString(36).slice(2, 10) + Date.now().toString(36);
            }
            try { localStorage.setItem('mala_customer_device_key', key); } catch (e) {}
            try { document.cookie = 'mala_device_key=' + encodeURIComponent(key) + '; path=/; max-age=' + (60 * 60 * 24 * 180) + '; SameSite=Lax'; } catch (e) {}
            return key;
        }

        document.addEventListener('DOMContentLoaded', () => {
            getCustomerDeviceKey();
        });

        function adjustRedeemPoints(delta) {
            const maxCap = Math.max(MIN_REDEEM_POINTS, MAX_REDEEM_SELECTABLE);
            selectedRedeemPoints = Math.min(maxCap, Math.max(MIN_REDEEM_POINTS, selectedRedeemPoints + delta));
            syncRedeemPreviewUI();
        }

        function setRedeemPointsMax() {
            selectedRedeemPoints = Math.max(MIN_REDEEM_POINTS, MAX_REDEEM_SELECTABLE);
            syncRedeemPreviewUI();
        }

        function syncRedeemPreviewUI() {
            const qtyEl = document.getElementById('redeem-points-selected');
            const lblEl = document.getElementById('redeem-btn-label');
            const baht = Math.round(selectedRedeemPoints * POINT_VALUE_BAHT);
            if (qtyEl) qtyEl.innerText = String(selectedRedeemPoints);
            if (lblEl) lblEl.innerText = `แลกส่วนลด ฿${baht.toLocaleString('en-US')} (ใช้ ${selectedRedeemPoints} แต้ม)`;
        }

        // 1. Interactive Star Rating Selector
        function setReviewRating(star) {
            document.getElementById('review-rating-input').value = star;
            const labels = {
                1: '1 ดาว (ต้องปรับปรุง)',
                2: '2 ดาว (พอใช้)',
                3: '3 ดาว (ปานกลาง)',
                4: '4 ดาว (อร่อยดี)',
                5: '5 ดาว (ประทับใจมาก)'
            };
            document.getElementById('rating-label').innerText = labels[star];

            document.querySelectorAll('.star-btn').forEach(btn => {
                const s = parseInt(btn.getAttribute('data-rating'));
                if (s <= star) {
                    btn.classList.add('text-amber-400');
                    btn.classList.remove('text-slate-300');
                } else {
                    btn.classList.remove('text-amber-400');
                    btn.classList.add('text-slate-300');
                }
            });
        }

        // 2. Favorite Dish Chip Toggle
        function toggleDishChip(btn, dish) {
            if (selectedDishes.includes(dish)) {
                selectedDishes = selectedDishes.filter(d => d !== dish);
                btn.classList.remove('bg-rose-600', 'text-white', 'border-rose-600');
                btn.classList.add('bg-slate-100', 'text-slate-700', 'border-slate-200');
                btn.innerText = '+ ' + dish;
            } else {
                selectedDishes.push(dish);
                btn.classList.add('bg-rose-600', 'text-white', 'border-rose-600');
                btn.classList.remove('bg-slate-100', 'text-slate-700', 'border-slate-200');
                btn.innerText = '✓ ' + dish;
            }
            document.getElementById('fav-dishes-input').value = selectedDishes.join(', ');
        }

        // 3. Compress Review Image using HTML5 Canvas & Upload to URL
        async function handleReviewImageSelection(event) {
            const file = event.target.files[0];
            if (!file) return;

            const status = document.getElementById('review-img-status');
            const previewBox = document.getElementById('review-img-preview-box');
            const previewImg = document.getElementById('review-img-preview');

            status.innerText = 'กำลังบีบอัดรูปภาพ...';

            try {
                const compressedBase64 = await compressImageFile(file, 1200, 1200, 0.82);
                previewImg.src = compressedBase64;
                previewBox.classList.remove('hidden');
                status.innerText = 'กำลังแปลงเป็น URL...';

                const response = await fetch(CHAT_UPLOAD_URL, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': CSRF_TOKEN,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        image_base64: compressedBase64
                    })
                });

                const data = await response.json();
                if (data.success && data.url) {
                    document.getElementById('review-image-url-input').value = data.url;
                    status.innerText = 'แปลงเป็น URL สำเร็จ ✓';
                } else {
                    alert('อัปโหลดรูปไม่สำเร็จ: ' + (data.message || ''));
                    clearReviewImage();
                }
            } catch (err) {
                console.error(err);
                alert('เกิดข้อผิดพลาดในการบีบอัดรูป: ' + err.message);
                clearReviewImage();
            }
        }

        function compressImageFile(file, maxWidth, maxHeight, quality) {
            return new Promise((resolve, reject) => {
                const reader = new FileReader();
                reader.readAsDataURL(file);
                reader.onload = function (e) {
                    const img = new Image();
                    img.src = e.target.result;
                    img.onload = function () {
                        let w = img.width;
                        let h = img.height;
                        if (w > h) {
                            if (w > maxWidth) {
                                h = Math.round((h * maxWidth) / w);
                                w = maxWidth;
                            }
                        } else {
                            if (h > maxHeight) {
                                w = Math.round((w * maxHeight) / h);
                                h = maxHeight;
                            }
                        }
                        const canvas = document.createElement('canvas');
                        canvas.width = w;
                        canvas.height = h;
                        const ctx = canvas.getContext('2d');
                        ctx.drawImage(img, 0, 0, w, h);
                        resolve(canvas.toDataURL('image/jpeg', quality));
                    };
                    img.onerror = reject;
                };
                reader.onerror = reject;
            });
        }

        function clearReviewImage() {
            document.getElementById('review-file-input').value = '';
            document.getElementById('review-image-url-input').value = '';
            document.getElementById('review-img-status').innerText = 'ยังไม่ได้เลือกรูป';
            document.getElementById('review-img-preview-box').classList.add('hidden');
        }

        // 4. Submit Review
        async function handleReviewSubmit(event) {
            event.preventDefault();
            const btn = document.getElementById('btn-submit-review');
            btn.disabled = true;
            btn.innerText = 'กำลังบันทึกรีวิว...';

            const payload = {
                customer_name: document.getElementById('review-name-input').value.trim(),
                customer_phone: document.getElementById('review-phone-input').value.trim(),
                rating: parseInt(document.getElementById('review-rating-input').value),
                comment: document.getElementById('review-comment-input').value.trim(),
                favorite_dishes: document.getElementById('fav-dishes-input').value.trim(),
                image_url: document.getElementById('review-image-url-input').value.trim(),
                device_key: getCustomerDeviceKey()
            };

            try {
                const response = await fetch(REWARDS_REVIEW_URL, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': CSRF_TOKEN,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify(payload)
                });

                const data = await response.json();
                if (data.success) {
                    if (typeof confetti === 'function') {
                        confetti({ particleCount: 80, spread: 60, origin: { y: 0.6 } });
                    }
                    try {
                        localStorage.setItem('mala_customer_profile_backup', JSON.stringify({
                            customer_name: payload.customer_name,
                            customer_phone: payload.customer_phone
                        }));
                        window.parent?.postMessage({ type: 'customer_profile_updated', profile: { customer_name: payload.customer_name, customer_phone: payload.customer_phone } }, '*');
                    } catch (e) {}

                    alert('🎉 ' + data.message + ' (แต้มของคุณ: ' + data.points + ' แต้ม)');
                    const sep = REWARDS_INDEX_URL.includes('?') ? '&' : '?';
                    window.location.href = REWARDS_INDEX_URL + sep + 'phone=' + encodeURIComponent(payload.customer_phone);
                } else {
                    alert('เกิดข้อผิดพลาด: ' + (data.message || ''));
                }
            } catch (err) {
                console.error(err);
                alert('เกิดข้อผิดพลาดในการส่งรีวิว: ' + err.message);
            } finally {
                btn.disabled = false;
                btn.innerText = HAS_REVIEW_BONUS ? `🚀 ส่งรีวิวเพื่อรับ +${REVIEW_BONUS_PTS} แต้มทันที` : '🚀 ส่งรีวิวให้คะแนนร้านค้า';
            }
        }

        // 5. Redeem Flexible Points into Discount Voucher
        async function redeemFlexiblePoints() {
            const bahtVal = Math.round(selectedRedeemPoints * POINT_VALUE_BAHT);
            if (!confirm(`ยืนยันการใช้ ${selectedRedeemPoints} แต้ม เพื่อแลกรับคูปองส่วนลด ฿${bahtVal} ?`)) {
                return;
            }

            const btn = document.getElementById('btn-redeem-reward');
            btn.disabled = true;
            btn.innerText = 'กำลังออกคูปองส่วนลด...';

            try {
                const response = await fetch(REWARDS_REDEEM_URL, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': CSRF_TOKEN,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        phone: currentPhone,
                        points_to_redeem: selectedRedeemPoints
                    })
                });

                const data = await response.json();
                if (data.success) {
                    if (typeof confetti === 'function') {
                        confetti({ particleCount: 120, spread: 80, origin: { y: 0.5 } });
                    }
                    if (data.voucher?.voucher_code) {
                        try {
                            localStorage.setItem('trust_pending_coupon', data.voucher.voucher_code);
                            window.parent?.postMessage({ type: 'apply_coupon_code', code: data.voucher.voucher_code }, '*');
                        } catch (e) {}
                    }
                    alert('🎉 ' + data.message + '\nสามารถกดปุ่ม "ใช้ลดทันที" หรือนำรหัสไปกรอกในหน้าตะกร้าสั่งซื้อได้ทันที!');
                    window.location.reload();
                } else {
                    alert(data.message || 'ไม่สามารถแลกรับสิทธิ์ได้');
                }
            } catch (err) {
                console.error(err);
                alert('เกิดข้อผิดพลาด: ' + err.message);
            } finally {
                btn.disabled = false;
                syncRedeemPreviewUI();
            }
        }

        function applyVoucherInStorefront(code) {
            try {
                localStorage.setItem('trust_pending_coupon', code);
                window.parent?.postMessage({ type: 'apply_coupon_code', code }, '*');
            } catch (e) {}
            navigator.clipboard?.writeText(code).catch(() => {});
            alert('ส่งคูปอง ' + code + ' ไปยังตะกร้าสั่งซื้อเรียบร้อยแล้ว (หรือคัดลอกวางในหน้าตะกร้าได้ทันที)!');
        }

        function copyVoucherCode(code) {
            navigator.clipboard.writeText(code).then(() => {
                alert('คัดลอกรหัสคูปอง ' + code + ' เรียบร้อยแล้ว!');
            }).catch(() => {
                prompt('คัดลอกรหัสคูปอง:', code);
            });
        }

        function openPhoneLookupModal() {
            const modal = document.getElementById('phone-modal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.getElementById('lookup-phone-input').focus();
        }

        function closePhoneLookupModal() {
            const modal = document.getElementById('phone-modal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        async function handlePhoneLookup(event) {
            event.preventDefault();
            const phone = document.getElementById('lookup-phone-input').value.trim();
            const customerName = document.getElementById('lookup-name-input')?.value.trim() || '';
            if (!phone) return;

            try {
                const res = await fetch(REWARDS_LOOKUP_URL, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': CSRF_TOKEN,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        phone,
                        customer_name: customerName,
                        device_key: getCustomerDeviceKey()
                    })
                });
                const data = await res.json();
                if (data.success) {
                    try {
                        localStorage.setItem('mala_customer_profile_backup', JSON.stringify({
                            customer_name: data.reward?.customer_name || customerName,
                            customer_phone: phone
                        }));
                        window.parent?.postMessage({
                            type: 'customer_profile_updated',
                            profile: {
                                customer_name: data.reward?.customer_name || customerName,
                                customer_phone: phone
                            }
                        }, '*');
                    } catch (e) {}
                }
            } catch (e) {}

            const sep = REWARDS_INDEX_URL.includes('?') ? '&' : '?';
            window.location.href = REWARDS_INDEX_URL + sep + 'phone=' + encodeURIComponent(phone);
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
    </script>
    <x-promo-popup :storeCtx="$ctx" />
</body>
</html>

