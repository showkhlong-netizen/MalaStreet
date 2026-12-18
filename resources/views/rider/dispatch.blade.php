@php
    $storeSlug = $store->slug;
    $scParam = ['_sc' => $storeSlug];
@endphp
<!DOCTYPE html>
<html lang="th" class="h-full bg-slate-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="mystore-tab-slug" content="{{ $storeSlug }}">
    <title>ไรเดอร์ส่งออเดอร์ - {{ $store->short_name ?: $store->name }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('fonts/mala-street-font.css') }}">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body { font-family: 'Prompt', sans-serif; }
        .hide-scrollbar::-webkit-scrollbar { display: none; }
        .hide-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
        .leaflet-container { font-family: 'Prompt', sans-serif; z-index: 1; }
    </style>
</head>
<body class="min-h-full bg-[#F4F6F8] text-slate-900 flex flex-col">

    <!-- Top Rider Bar (Monochrome TRUST Theme) -->
    <header class="sticky top-0 z-30 bg-slate-950 text-white px-3.5 py-2.5 shadow-md">
        <div class="flex items-center justify-between gap-2">
            <div class="flex items-center gap-2 min-w-0">
                <div class="w-9 h-9 rounded-full bg-slate-950 ring-1 ring-white/20 flex items-center justify-center shrink-0 overflow-hidden shadow-xs">
                    <x-rider-icon class="w-full h-full" />
                </div>
                <div class="min-w-0">
                    <div class="text-[12px] font-bold leading-tight truncate flex items-center gap-1.5">
                        <span>{{ $riderBoot['store']['short_name'] ?? 'TRUST.' }}</span>
                        <span class="text-[9.5px] font-semibold px-1.5 py-0.5 rounded bg-white/15 text-slate-200">RIDER</span>
                    </div>
                    <div id="rider-online-subtitle" class="text-[10px] text-emerald-400 flex items-center gap-1 mt-0.5">
                        <span id="rider-online-dot" class="w-1.5 h-1.5 rounded-full bg-emerald-400 inline-block"></span>
                        <span id="rider-online-text">{{ !empty($riderBoot['rider']['is_online']) ? 'พร้อมรับงาน' : 'พักรับงาน' }}</span>
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-1.5 shrink-0">
                <!-- Online/Offline Switch -->
                <button type="button" id="btn-toggle-online" onclick="toggleRiderOnline()"
                        class="px-2.5 py-1 rounded-full text-[10px] font-bold transition-all cursor-pointer flex items-center gap-1.5 {{ !empty($riderBoot['rider']['is_online']) ? 'bg-emerald-500 text-slate-950' : 'bg-slate-700 text-slate-200' }}">
                    <span class="w-1.5 h-1.5 rounded-full {{ !empty($riderBoot['rider']['is_online']) ? 'bg-slate-950' : 'bg-slate-400' }}"></span>
                    <span id="toggle-online-label">{{ !empty($riderBoot['rider']['is_online']) ? 'ออนไลน์' : 'ออฟไลน์' }}</span>
                </button>
                <!-- Store Pin / COD Limit Settings -->
                <button type="button" onclick="openRiderSettingsModal()" title="ตั้งค่าพิกัดร้านและเพดาน COD"
                        class="w-7 h-7 rounded-full bg-white/10 hover:bg-white/20 flex items-center justify-center cursor-pointer">
                    <svg class="w-3.5 h-3.5 text-white" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4" />
                    </svg>
                </button>
            </div>
        </div>

        <!-- Compact KPI Strip -->
        <div class="grid grid-cols-3 gap-1.5 mt-2.5">
            <div class="rounded-xl bg-white/10 px-2 py-1.5 text-center border border-white/10">
                <div class="text-[9px] text-slate-300">รอรับส่ง</div>
                <div id="kpi-waiting" class="text-sm font-black text-white leading-tight">0</div>
            </div>
            <div class="rounded-xl bg-white/10 px-2 py-1.5 text-center border border-white/10">
                <div class="text-[9px] text-slate-300">กำลังส่ง</div>
                <div id="kpi-active" class="text-sm font-black text-emerald-400 leading-tight">0</div>
            </div>
            <div id="kpi-cod-box" class="rounded-xl bg-white/10 px-2 py-1.5 text-center border border-white/10">
                <div class="text-[9px] text-slate-300">COD ถืออยู่</div>
                <div id="kpi-cod" class="text-sm font-black text-amber-400 leading-tight">฿0</div>
            </div>
        </div>
    </header>

    <!-- Main Scroll Content -->
    <main class="flex-1 overflow-y-auto p-3 space-y-3 hide-scrollbar pb-10">

        <!-- Interactive Map Card -->
        <section class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
            <div class="px-3 py-2 flex items-center justify-between border-b border-slate-100">
                <div class="flex items-center gap-1.5">
                    <svg class="w-4 h-4 text-slate-900" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                    <span class="text-[11.5px] font-bold text-slate-900">แผนที่เส้นทางจัดส่ง</span>
                </div>
                <div class="flex items-center gap-1">
                    <button type="button" id="rider-layer-btn" onclick="toggleRiderMapLayer()"
                            class="px-2 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-900 text-[10px] font-bold cursor-pointer">
                        ดาวเทียม
                    </button>
                    <button type="button" onclick="shareCurrentGps()"
                            class="px-2 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-900 text-[10px] font-bold flex items-center gap-1 cursor-pointer">
                        <svg class="w-3 h-3 text-slate-900" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <circle cx="12" cy="12" r="3" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 2v3m0 14v3M2 12h3m14 0h3" />
                        </svg>
                        <span>GPS</span>
                    </button>
                    <button type="button" onclick="toggleMapCollapse()" id="btn-map-collapse"
                            class="w-6 h-6 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 flex items-center justify-center cursor-pointer" title="ย่อ/ขยายแผนที่">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>
                </div>
            </div>
            <div id="rider-map-wrap">
                <div id="rider-map" class="w-full h-[180px] bg-slate-100"></div>
                <div class="px-3 py-1.5 bg-slate-50 border-t border-slate-100 flex items-center justify-between text-[10px] text-slate-500">
                    <span id="map-status-text">หมุดร้าน + จุดส่งลูกค้าเรียลไทม์</span>
                    <button type="button" onclick="fitMapBounds()" class="font-bold text-slate-900 hover:underline cursor-pointer">ดูทั้งหมด</button>
                </div>
            </div>
        </section>

        <!-- COD Limit Warning Banner -->
        <div id="cod-limit-alert" class="hidden rounded-2xl border border-rose-300 bg-rose-50 px-3 py-2 flex items-center gap-2 text-rose-900">
            <svg class="w-4 h-4 text-rose-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86l-7.5 13A1 1 0 003.65 18h16.7a1 1 0 00.86-1.5l-7.5-13a1 1 0 00-1.72 0z" />
            </svg>
            <div class="text-[10.5px] leading-snug">
                <span class="font-bold">เงินสด COD ถึงเพดานเตือนแล้ว</span>
                <span> — กรุณาส่งคืนร้านในหน้า 3 กระเป๋าเงิน COD</span>
            </div>
        </div>

        <!-- Filter Pills -->
        <div class="flex items-center gap-1.5 overflow-x-auto hide-scrollbar pb-0.5">
            <button type="button" data-filter="waiting" onclick="setFilter('waiting')" class="rider-filter-pill shrink-0 px-3 py-1.5 rounded-full text-[11px] font-bold bg-slate-950 text-white cursor-pointer">รอรับส่ง (<span id="cnt-waiting">0</span>)</button>
            <button type="button" data-filter="active" onclick="setFilter('active')" class="rider-filter-pill shrink-0 px-3 py-1.5 rounded-full text-[11px] font-bold bg-white text-slate-700 border border-slate-200 cursor-pointer">กำลังส่ง (<span id="cnt-active">0</span>)</button>
            <button type="button" data-filter="cod" onclick="setFilter('cod')" class="rider-filter-pill shrink-0 px-3 py-1.5 rounded-full text-[11px] font-bold bg-white text-slate-700 border border-slate-200 cursor-pointer">COD (<span id="cnt-cod">0</span>)</button>
            <button type="button" data-filter="delivered" onclick="setFilter('delivered')" class="rider-filter-pill shrink-0 px-3 py-1.5 rounded-full text-[11px] font-bold bg-white text-slate-700 border border-slate-200 cursor-pointer">เสร็จวันนี้ (<span id="cnt-delivered">0</span>)</button>
        </div>

        <!-- Orders List -->
        <div id="rider-orders-list" class="space-y-2.5"></div>
    </main>

    <!-- COD + Proof of Delivery Modal -->
    <div id="deliver-modal" class="hidden fixed inset-0 z-50 bg-slate-950/70 backdrop-blur-xs flex items-end justify-center p-2">
        <div class="w-full max-w-[400px] bg-white rounded-3xl shadow-2xl overflow-hidden max-h-[92vh] flex flex-col">
            <div class="bg-slate-950 text-white px-4 py-3 flex items-center justify-between">
                <div>
                    <div class="text-xs font-bold" id="deliver-modal-title">ปิดงานส่งออเดอร์</div>
                    <div class="text-[10px] text-slate-300" id="deliver-modal-sub">-</div>
                </div>
                <button type="button" onclick="closeDeliverModal()" class="w-7 h-7 rounded-full bg-white/15 flex items-center justify-center cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <div class="p-4 overflow-y-auto space-y-3 text-xs flex-1">
                <!-- Total Due -->
                <div class="rounded-2xl bg-slate-900 text-white p-3 flex items-center justify-between">
                    <span class="text-[11px] text-slate-300">ยอดออเดอร์สุทธิ</span>
                    <span id="deliver-order-total" class="text-lg font-black">฿0.00</span>
                </div>

                <!-- Payment Settlement Mode (3 Clean Buttons matching POS) -->
                <div id="deliver-payment-section" class="space-y-2.5">
                    <label class="text-[11px] font-bold text-slate-800 block">วิธีรับชำระจากลูกค้า</label>
                    <div class="grid grid-cols-3 gap-1.5" id="deliver-mode-buttons">
                        <button type="button" data-pm="transfer" onclick="selectPayMode('transfer')" class="pm-btn py-2 px-2 rounded-xl border border-slate-200 text-[11px] font-bold cursor-pointer">โอนพร้อมเพย์</button>
                        <button type="button" data-pm="cod_cash" onclick="selectPayMode('cod_cash')" class="pm-btn py-2 px-2 rounded-xl border border-slate-200 text-[11px] font-bold cursor-pointer">เงินสด COD</button>
                        <button type="button" data-pm="split" onclick="selectPayMode('split')" class="pm-btn py-2 px-2 rounded-xl border border-slate-200 text-[11px] font-bold cursor-pointer">แบ่งจ่าย</button>
                    </div>

                    <!-- Unified Cash & Transfer Card (Single Card, Fast Keypad) -->
                    <div id="deliver-amount-card" class="rounded-2xl bg-slate-50 border border-slate-200 p-3 space-y-2.5">
                        <!-- Cash Section -->
                        <div id="deliver-cash-section" class="hidden space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[11px] font-bold text-slate-800">รับเงินสด (บาท)</span>
                                <div class="flex gap-1 shrink-0">
                                    <button type="button" onclick="setQuickCash('exact')" class="px-2 py-0.5 rounded-lg bg-slate-950 text-white text-[9.5px] font-bold cursor-pointer">พอดี</button>
                                    <button type="button" onclick="setQuickCash(100)" class="px-2 py-0.5 rounded-lg bg-white border border-slate-300 text-slate-800 text-[9.5px] font-bold cursor-pointer">฿100</button>
                                    <button type="button" onclick="setQuickCash(500)" class="px-2 py-0.5 rounded-lg bg-white border border-slate-300 text-slate-800 text-[9.5px] font-bold cursor-pointer">฿500</button>
                                    <button type="button" onclick="setQuickCash(1000)" class="px-2 py-0.5 rounded-lg bg-white border border-slate-300 text-slate-800 text-[9.5px] font-bold cursor-pointer">฿1,000</button>
                                </div>
                            </div>
                            <input type="text" readonly inputmode="none" id="deliver-cash-input"
                                   onclick="openDeliverKeypad('cash')"
                                   placeholder="0"
                                   class="w-full px-3.5 py-2.5 rounded-xl border-2 border-slate-300 bg-white text-base font-black text-slate-950 cursor-pointer focus:outline-none transition">
                        </div>

                        <div id="deliver-split-divider" class="hidden border-t border-dashed border-slate-300"></div>

                        <!-- Transfer Section -->
                        <div id="deliver-transfer-section" class="hidden space-y-1.5">
                            <label class="text-[11px] font-bold text-slate-800 block">ยอดเงินโอน (บาท)</label>
                            <input type="text" readonly inputmode="none" id="deliver-transfer-input"
                                   onclick="openDeliverKeypad('transfer')"
                                   placeholder="0.00"
                                   class="w-full px-3.5 py-2.5 rounded-xl border-2 border-slate-300 bg-white text-base font-black text-slate-950 cursor-pointer focus:outline-none transition">
                        </div>

                        <!-- Change Summary Row -->
                        <div id="deliver-change-row" class="hidden flex items-center justify-between pt-2 border-t border-slate-200/80 text-[11.5px]">
                            <span class="font-semibold text-slate-600">เงินทอน:</span>
                            <span id="deliver-change-out" class="font-black text-emerald-600 text-base font-mono">฿0.00</span>
                        </div>
                    </div>

                    <!-- Fast Touch Numeric Keypad (Image 5 Style) -->
                    <div id="deliver-keypad-panel" class="hidden rounded-2xl bg-slate-100/90 border border-slate-200 p-2.5 space-y-2">
                        <div class="flex items-center justify-between px-1">
                            <span id="deliver-keypad-title" class="text-[11px] font-extrabold text-slate-800">พิมพ์ยอดรับเงินสด (บาท)</span>
                            <button type="button" onclick="closeDeliverKeypad()" class="px-2.5 py-1 rounded-full bg-white border border-slate-200 hover:bg-slate-50 text-[10px] font-bold text-slate-700 cursor-pointer">
                                ซ่อนแป้นพิมพ์
                            </button>
                        </div>
                        <div class="grid grid-cols-3 gap-1.5">
                            <button type="button" onclick="deliverKeypadPress('1')" class="h-11 rounded-xl bg-white hover:bg-slate-50 active:scale-95 border border-slate-200/80 text-base font-black text-slate-950 shadow-2xs cursor-pointer transition">1</button>
                            <button type="button" onclick="deliverKeypadPress('2')" class="h-11 rounded-xl bg-white hover:bg-slate-50 active:scale-95 border border-slate-200/80 text-base font-black text-slate-950 shadow-2xs cursor-pointer transition">2</button>
                            <button type="button" onclick="deliverKeypadPress('3')" class="h-11 rounded-xl bg-white hover:bg-slate-50 active:scale-95 border border-slate-200/80 text-base font-black text-slate-950 shadow-2xs cursor-pointer transition">3</button>
                            <button type="button" onclick="deliverKeypadPress('4')" class="h-11 rounded-xl bg-white hover:bg-slate-50 active:scale-95 border border-slate-200/80 text-base font-black text-slate-950 shadow-2xs cursor-pointer transition">4</button>
                            <button type="button" onclick="deliverKeypadPress('5')" class="h-11 rounded-xl bg-white hover:bg-slate-50 active:scale-95 border border-slate-200/80 text-base font-black text-slate-950 shadow-2xs cursor-pointer transition">5</button>
                            <button type="button" onclick="deliverKeypadPress('6')" class="h-11 rounded-xl bg-white hover:bg-slate-50 active:scale-95 border border-slate-200/80 text-base font-black text-slate-950 shadow-2xs cursor-pointer transition">6</button>
                            <button type="button" onclick="deliverKeypadPress('7')" class="h-11 rounded-xl bg-white hover:bg-slate-50 active:scale-95 border border-slate-200/80 text-base font-black text-slate-950 shadow-2xs cursor-pointer transition">7</button>
                            <button type="button" onclick="deliverKeypadPress('8')" class="h-11 rounded-xl bg-white hover:bg-slate-50 active:scale-95 border border-slate-200/80 text-base font-black text-slate-950 shadow-2xs cursor-pointer transition">8</button>
                            <button type="button" onclick="deliverKeypadPress('9')" class="h-11 rounded-xl bg-white hover:bg-slate-50 active:scale-95 border border-slate-200/80 text-base font-black text-slate-950 shadow-2xs cursor-pointer transition">9</button>
                            <button type="button" onclick="deliverKeypadPress('.')" class="h-11 rounded-xl bg-white hover:bg-slate-50 active:scale-95 border border-slate-200/80 text-base font-black text-slate-950 shadow-2xs cursor-pointer transition">.</button>
                            <button type="button" onclick="deliverKeypadPress('0')" class="h-11 rounded-xl bg-white hover:bg-slate-50 active:scale-95 border border-slate-200/80 text-base font-black text-slate-950 shadow-2xs cursor-pointer transition">0</button>
                            <button type="button" onclick="deliverKeypadBackspace()" class="h-11 rounded-xl bg-rose-50 hover:bg-rose-100 active:scale-95 border border-rose-200 text-xs font-extrabold text-rose-600 inline-flex items-center justify-center gap-1 cursor-pointer transition">
                                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M21 4H8l-7 8 7 8h13a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2z"/>
                                    <line x1="18" y1="9" x2="12" y2="15"/>
                                    <line x1="12" y1="9" x2="18" y2="15"/>
                                </svg>
                                <span>ลบ</span>
                            </button>
                        </div>
                        <div class="grid grid-cols-2 gap-1.5">
                            <button type="button" onclick="deliverKeypadClear()" class="py-2 rounded-xl bg-white hover:bg-slate-50 active:scale-95 border border-slate-200 text-xs font-bold text-slate-800 cursor-pointer transition">ล้างค่า (C)</button>
                            <button type="button" onclick="closeDeliverKeypad()" class="py-2 rounded-xl bg-slate-950 hover:bg-slate-800 active:scale-95 text-xs font-extrabold text-white cursor-pointer transition">✓ เสร็จสิ้น</button>
                        </div>
                    </div>
                </div>

                <!-- Proof of Delivery -->
                <div class="space-y-2 pt-2 border-t border-slate-100">
                    <label class="text-[11px] font-bold text-slate-800 block">หลักฐานการส่งมอบ (POD) <span class="text-rose-600">*บังคับถ่ายรูป</span></label>
                    <div class="grid grid-cols-2 gap-2.5">
                        <button type="button" data-pod="handover" onclick="selectPodMode('handover')" class="pod-btn aspect-square p-3 rounded-2xl border-2 border-slate-950 bg-slate-950 text-white text-[11.5px] font-bold flex flex-col items-center justify-center gap-2 cursor-pointer transition">
                            <svg class="w-10 h-10 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                                <circle cx="9" cy="7" r="4"/>
                                <polyline points="16 11 18 13 22 9"/>
                            </svg>
                            <span class="leading-tight text-center">ส่งถึงมือลูกค้า</span>
                        </button>
                        <button type="button" data-pod="drop_door" onclick="selectPodMode('drop_door')" class="pod-btn aspect-square p-3 rounded-2xl border border-slate-200 bg-white text-slate-800 text-[11.5px] font-bold flex flex-col items-center justify-center gap-2 cursor-pointer transition">
                            <svg class="w-10 h-10 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M13 4h3a2 2 0 0 1 2 2v14"/>
                                <path d="M2 20h20"/>
                                <path d="M13 20V4a1 1 0 0 0-1-1L5.8 4.2A2 2 0 0 0 4 6.2V20"/>
                                <circle cx="10" cy="12" r="0.8" fill="currentColor" stroke="none"/>
                                <rect x="16" y="14" width="5" height="6" rx="1"/>
                            </svg>
                            <span class="leading-tight text-center">วางหน้าประตู/จุดนัด</span>
                        </button>
                    </div>
                    <label id="pod-camera-label" class="flex items-center justify-center gap-2 py-2.5 rounded-xl border-2 border-dashed border-slate-300 hover:border-slate-900 bg-slate-50 cursor-pointer text-[11px] font-bold text-slate-800">
                        <svg class="w-4 h-4 text-slate-900" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                            <circle cx="12" cy="13" r="3" />
                        </svg>
                        <span id="pod-camera-label-text">ถ่ายรูปหลักฐานส่งของ (บีบอัด ≤ 500 KB)</span>
                        <input id="pod-photo-input" type="file" accept="image/*" capture="environment" class="hidden" onchange="handlePodPhoto(this)">
                    </label>
                    <div id="pod-preview-wrap" class="hidden relative rounded-xl overflow-hidden border border-slate-200 bg-slate-950/5">
                        <img id="pod-preview-img" src="" alt="POD preview" class="w-full max-h-40 object-cover">
                        <div class="absolute bottom-1.5 left-1.5 px-2 py-0.5 rounded-full bg-slate-950/85 text-white text-[9.5px] font-bold" id="pod-size-badge">-</div>
                        <button type="button" onclick="retakePodPhoto()" class="absolute top-1.5 right-1.5 px-2.5 py-1 rounded-full bg-slate-950/85 hover:bg-slate-950 text-white text-[10px] font-bold cursor-pointer">ถ่ายใหม่</button>
                    </div>
                    <textarea id="deliver-pod-note" rows="2" placeholder="หมายเหตุส่งมอบ (เช่น วางไว้โต๊ะหน้าบ้าน)"
                              class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 text-[11.5px] focus:outline-none focus:bg-white focus:border-slate-900"></textarea>
                </div>
            </div>
            <div class="p-3 bg-slate-50 border-t border-slate-100">
                <button type="button" id="btn-confirm-deliver" onclick="confirmDeliverOrder()"
                        class="w-full py-3 rounded-2xl bg-slate-950 hover:bg-slate-800 text-white text-xs font-black tracking-wide cursor-pointer flex items-center justify-center gap-2">
                    <svg class="w-4 h-4 text-emerald-400" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                    <span>ยืนยันส่งมอบสำเร็จ &amp; ซิงค์บัญชีทันที</span>
                </button>
            </div>
        </div>
    </div>

    <!-- Smart Camera Photo Capture Modal (Pickup & Delivery, auto-compressed <= 500KB + Retake + Auto-Send to Customer Chat) -->
    <div id="photo-capture-modal" class="hidden fixed inset-0 z-[55] bg-slate-950/75 backdrop-blur-xs flex items-center justify-center p-3">
        <div class="w-full max-w-[360px] bg-white rounded-3xl shadow-2xl overflow-hidden">
            <div class="bg-slate-950 text-white px-4 py-3 flex items-center justify-between">
                <div>
                    <div id="photo-modal-title" class="text-xs font-bold">ถ่ายรูปยืนยันขั้นตอน</div>
                    <div id="photo-modal-sub" class="text-[9.5px] text-slate-300">บีบอัดอัตโนมัติคมชัด ≤ 500 KB และส่งเข้าแชทลูกค้า</div>
                </div>
                <button type="button" onclick="closePhotoCaptureModal()" class="w-7 h-7 rounded-full bg-white/15 flex items-center justify-center cursor-pointer text-white">×</button>
            </div>
            <div class="p-4 space-y-3 text-xs">
                <div id="photo-capture-dropzone">
                    <label class="flex flex-col items-center justify-center gap-2 py-7 rounded-2xl border-2 border-dashed border-slate-300 hover:border-slate-950 bg-slate-50 cursor-pointer text-center">
                        <div class="w-12 h-12 rounded-2xl bg-slate-950 text-white flex items-center justify-center">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/><circle cx="12" cy="13" r="3"/></svg>
                        </div>
                        <span class="font-bold text-slate-900">กดเพื่อเปิดกล้อง / เลือกรูปภาพ</span>
                        <span class="text-[10px] text-slate-500">ระบบจะลดขนาดไฟล์ให้ต่ำกว่า 500 KB โดยอัตโนมัติ</span>
                        <input id="step-photo-input" type="file" accept="image/*" capture="environment" class="hidden" onchange="handleStepPhotoPicked(this)">
                    </label>
                </div>

                <div id="photo-capture-preview-box" class="hidden space-y-2">
                    <div class="relative rounded-2xl overflow-hidden border border-slate-200 bg-slate-100">
                        <img id="step-photo-preview-img" src="" alt="Preview" class="w-full max-h-56 object-cover">
                        <div id="step-photo-size-badge" class="absolute bottom-2 left-2 px-2.5 py-0.5 rounded-full bg-slate-950/85 text-emerald-300 text-[10px] font-bold">-</div>
                    </div>
                    <button type="button" onclick="retakeStepPhoto()"
                            class="w-full py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-900 font-bold text-[11px] flex items-center justify-center gap-1.5 cursor-pointer">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                        <span>ถ่ายใหม่ (หากยังไม่ชอบรูปนี้)</span>
                    </button>
                </div>

                <input id="step-photo-note" type="text" placeholder="หมายเหตุเพิ่มเติมถึงลูกค้า (ไม่บังคับ)"
                       class="w-full px-3 py-2 rounded-xl border border-slate-300 text-[11.5px] focus:outline-none focus:border-slate-950">

                <button type="button" id="btn-submit-step-photo" onclick="submitStepPhoto()"
                        class="w-full py-2.5 rounded-xl bg-slate-950 hover:bg-slate-800 text-white font-bold text-xs cursor-pointer">
                    บันทึกรูป &amp; ส่งเข้าแชทลูกค้าทันที
                </button>
            </div>
        </div>
    </div>

    <!-- Settings Modal (Store GPS Pin & COD Limit) -->
    <div id="settings-modal" class="hidden fixed inset-0 z-50 bg-slate-950/70 backdrop-blur-xs flex items-center justify-center p-3">
        <div class="w-full max-w-[360px] bg-white rounded-3xl shadow-2xl overflow-hidden">
            <div class="bg-slate-950 text-white px-4 py-3 flex items-center justify-between">
                <span class="text-xs font-bold">ตั้งค่าร้าน &amp; เพดานเงินสด COD</span>
                <button type="button" onclick="document.getElementById('settings-modal').classList.add('hidden')" class="w-7 h-7 rounded-full bg-white/15 flex items-center justify-center cursor-pointer">×</button>
            </div>
            <div class="p-4 space-y-3 text-xs">
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="text-[10.5px] font-bold text-slate-600 block mb-1">ละติจูดร้าน (Lat)</label>
                        <input id="set-store-lat" type="number" step="0.0000001" class="w-full px-2.5 py-2 rounded-xl border border-slate-300 text-xs">
                    </div>
                    <div>
                        <label class="text-[10.5px] font-bold text-slate-600 block mb-1">ลองจิจูดร้าน (Lng)</label>
                        <input id="set-store-lng" type="number" step="0.0000001" class="w-full px-2.5 py-2 rounded-xl border border-slate-300 text-xs">
                    </div>
                </div>
                <button type="button" onclick="useDeviceGpsForStore()" class="w-full py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-900 font-bold text-[11px] cursor-pointer">
                    ใช้พิกัด GPS ปัจจุบันเป็นจุดร้าน
                </button>
                <div>
                    <label class="text-[10.5px] font-bold text-slate-600 block mb-1">เพดานเตือนเงินสด COD (บาท)</label>
                    <input id="set-cod-limit" type="number" step="100" class="w-full px-2.5 py-2 rounded-xl border border-slate-300 text-xs font-bold">
                </div>
                <button type="button" onclick="saveRiderSettings()" class="w-full py-2.5 rounded-xl bg-slate-950 text-white font-bold text-xs cursor-pointer">บันทึกการตั้งค่า</button>
            </div>
        </div>
    </div>

    <!-- Issue Report Modal -->
    <div id="issue-modal" class="hidden fixed inset-0 z-50 bg-slate-950/70 backdrop-blur-xs flex items-center justify-center p-3">
        <div class="w-full max-w-[340px] bg-white rounded-3xl shadow-2xl overflow-hidden">
            <div class="bg-slate-950 text-white px-4 py-3 flex items-center justify-between">
                <span class="text-xs font-bold">แจ้งปัญหาการจัดส่ง</span>
                <button type="button" onclick="document.getElementById('issue-modal').classList.add('hidden')" class="w-7 h-7 rounded-full bg-white/15 flex items-center justify-center cursor-pointer">×</button>
            </div>
            <div class="p-4 space-y-2 text-xs">
                <select id="issue-type" class="w-full px-3 py-2 rounded-xl border border-slate-300 font-bold">
                    <option value="unreachable">ติดต่อลูกค้าไม่ได้</option>
                    <option value="wait_over_10">รอลูกค้าเกิน 10 นาที</option>
                    <option value="wrong_address">ที่อยู่ / หมุดไม่ตรง</option>
                    <option value="damaged">สินค้า/บรรจุภัณฑ์เสียหาย</option>
                    <option value="other">อื่น ๆ</option>
                </select>
                <textarea id="issue-note" rows="2" placeholder="รายละเอียดเพิ่มเติม..." class="w-full px-3 py-2 rounded-xl border border-slate-300"></textarea>
                <button type="button" onclick="submitIssueReport()" class="w-full py-2.5 rounded-xl bg-rose-600 text-white font-bold cursor-pointer">ส่งแจ้งปัญหาเข้าแชท/บันทึก</button>
                <div class="pt-2 border-t border-slate-100">
                    <button type="button" id="btn-open-rider-cancel-modal" onclick="openCancelOrderConfirmModal()"
                            class="w-full py-2 rounded-xl bg-white hover:bg-slate-50 border border-slate-300 text-slate-900 font-bold flex items-center justify-center gap-1.5 cursor-pointer transition">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" d="M15 9l-6 6M9 9l6 6"/></svg>
                        <span>ยกเลิกออเดอร์</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Cancel Order Confirm Modal (2-step with selectable reason) -->
    <div id="cancel-order-modal" class="hidden fixed inset-0 z-[55] bg-slate-950/75 backdrop-blur-xs flex items-center justify-center p-3" onclick="if(event.target===this) closeCancelOrderConfirmModal()">
        <div class="w-full max-w-[340px] bg-white rounded-3xl shadow-2xl overflow-hidden border border-slate-200">
            <div class="bg-slate-950 text-white px-4 py-3 flex items-center justify-between gap-2">
                <span class="text-xs font-extrabold">ยืนยันยกเลิกออเดอร์</span>
                <button type="button" onclick="closeCancelOrderConfirmModal()" class="w-7 h-7 rounded-full bg-white/15 flex items-center justify-center cursor-pointer">×</button>
            </div>
            <div class="p-4 space-y-2.5 text-xs">
                <div id="cancel-order-summary" class="px-3 py-2 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 font-bold text-[11px]">
                    กรุณาเลือกสาเหตุที่ต้องยกเลิกออเดอร์นี้
                </div>
                <div class="text-[11px] font-bold text-slate-700">เลือกสาเหตุการยกเลิก</div>
                <div id="cancel-reason-options" class="grid grid-cols-1 gap-1.5 max-h-[190px] overflow-y-auto pr-0.5">
                    <button type="button" data-reason="customer_cancelled" onclick="selectCancelReason('customer_cancelled')" class="cancel-reason-btn w-full px-3 py-2 rounded-xl border border-slate-950 bg-slate-950 text-white text-left text-[11px] font-bold cursor-pointer">ลูกค้าขอยกเลิกออเดอร์</button>
                    <button type="button" data-reason="unreachable" onclick="selectCancelReason('unreachable')" class="cancel-reason-btn w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 text-slate-800 text-left text-[11px] font-semibold cursor-pointer">ติดต่อลูกค้าไม่ได้</button>
                    <button type="button" data-reason="wait_over_10" onclick="selectCancelReason('wait_over_10')" class="cancel-reason-btn w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 text-slate-800 text-left text-[11px] font-semibold cursor-pointer">รอลูกค้าเกิน 10 นาที / ไม่มีผู้รับ</button>
                    <button type="button" data-reason="wrong_address" onclick="selectCancelReason('wrong_address')" class="cancel-reason-btn w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 text-slate-800 text-left text-[11px] font-semibold cursor-pointer">ที่อยู่นอกพื้นที่ / หมุดผิด</button>
                    <button type="button" data-reason="out_of_stock" onclick="selectCancelReason('out_of_stock')" class="cancel-reason-btn w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 text-slate-800 text-left text-[11px] font-semibold cursor-pointer">สินค้าหมด / ทำรายการไม่ทัน</button>
                    <button type="button" data-reason="damaged" onclick="selectCancelReason('damaged')" class="cancel-reason-btn w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 text-slate-800 text-left text-[11px] font-semibold cursor-pointer">สินค้าเสียหายระหว่างจัดส่ง</button>
                    <button type="button" data-reason="other" onclick="selectCancelReason('other')" class="cancel-reason-btn w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 text-slate-800 text-left text-[11px] font-semibold cursor-pointer">สาเหตุอื่น ๆ</button>
                </div>
                <textarea id="cancel-order-note" rows="2" maxlength="500" placeholder="รายละเอียดเพิ่มเติม (ถ้ามี)..." class="w-full px-3 py-2 rounded-xl border border-slate-300 text-[11.5px]"></textarea>
                <div class="flex items-center gap-2 pt-1">
                    <button type="button" onclick="closeCancelOrderConfirmModal()" class="px-4 py-2.5 rounded-xl border border-slate-300 bg-white text-slate-700 font-bold cursor-pointer">กลับ</button>
                    <button type="button" id="btn-confirm-rider-cancel" onclick="submitRiderCancelOrder()" class="flex-1 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-extrabold cursor-pointer">ยืนยันยกเลิกออเดอร์</button>
                </div>
            </div>
        </div>
    </div>

    <div id="rider-toast" class="hidden fixed bottom-4 left-1/2 -translate-x-1/2 z-[60] bg-slate-950 text-white text-[11px] font-bold px-4 py-2 rounded-full shadow-xl whitespace-nowrap"></div>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
    <script>
        const CSRF = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const SC = @json($storeSlug);
        const IS_ADMIN = @json((bool) $isAdmin);
        const URLS = {
            state: @json(route('rider.state', $scParam)),
            toggleOnline: @json(route('rider.toggle_online', $scParam)),
            storePin: @json(route('rider.store_pin', $scParam)),
            stepBase: @json(url('/rider/orders')),
            remit: @json(route('rider.cod.remit', $scParam)),
        };

        let riderState = @json($riderBoot);
        let activeFilter = 'waiting';
        let deliveringOrder = null;
        let issueOrderId = null;
        let selectedPayMode = 'cod_cash';
        let selectedPodMode = 'handover';
        let podPhotoBase64 = '';
        let riderMap = null;
        let riderStreetLayer = null;
        let riderSatLayer = null;
        let riderMapMode = 'street';
        let mapMarkersLayer = null;
        let lastMapSig = '';
        let lastListKey = '';
        let latestGps = null;
        let refreshInFlight = false;

        function fmt(n) {
            return Number(n || 0).toLocaleString('th-TH', { minimumFractionDigits: 0, maximumFractionDigits: 2 });
        }
        function fmt2(n) {
            return Number(n || 0).toLocaleString('th-TH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }
        function esc(s) {
            return String(s ?? '').replace(/[&<>"']/g, c => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[c]));
        }
        function toast(msg) {
            const el = document.getElementById('rider-toast');
            if (!el) return;
            el.textContent = msg;
            el.classList.remove('hidden');
            clearTimeout(window.__rtTimer);
            window.__rtTimer = setTimeout(() => el.classList.add('hidden'), 2400);
        }
        function notifyParent(type, extra = {}) {
            try { window.parent?.postMessage({ type, ...extra }, '*'); } catch (e) {}
        }

        function initMap() {
            const el = document.getElementById('rider-map');
            if (!el || typeof L === 'undefined' || riderMap) return;
            const sLat = Number(riderState.store?.lat || 6.5986936);
            const sLng = Number(riderState.store?.lng || 101.3435207);
            riderMap = L.map(el, { zoomControl: false, attributionControl: false }).setView([sLat, sLng], 14);
            riderStreetLayer = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19 }).addTo(riderMap);
            riderSatLayer = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', { maxZoom: 19 });
            mapMarkersLayer = L.layerGroup().addTo(riderMap);
            renderMapMarkers(true);
        }

        function toggleRiderMapLayer() {
            if (!riderMap || !riderStreetLayer || !riderSatLayer) return;
            const btn = document.getElementById('rider-layer-btn');
            if (riderMapMode === 'street') {
                riderMap.removeLayer(riderStreetLayer);
                riderSatLayer.addTo(riderMap);
                riderMapMode = 'satellite';
                if (btn) btn.textContent = 'ถนน';
            } else {
                riderMap.removeLayer(riderSatLayer);
                riderStreetLayer.addTo(riderMap);
                riderMapMode = 'street';
                if (btn) btn.textContent = 'ดาวเทียม';
            }
        }

        function renderMapMarkers(force = false) {
            if (!riderMap || !mapMarkersLayer || typeof L === 'undefined') return;
            const sLat = Number(riderState.store?.lat || 6.5986936);
            const sLng = Number(riderState.store?.lng || 101.3435207);
            const activeOrders = (riderState.orders || []).filter(o => o.status !== 'completed' && o.status !== 'cancelled' && o.delivery_lat && o.delivery_lng);
            const mapSig = JSON.stringify({
                sLat, sLng,
                gps: latestGps ? [latestGps.lat.toFixed(5), latestGps.lng.toFixed(5)] : null,
                pts: activeOrders.map(o => [o.id, o.delivery_lat, o.delivery_lng, o.is_cod, o.queue_number]),
            });
            if (!force && mapSig === lastMapSig) return;
            lastMapSig = mapSig;

            mapMarkersLayer.clearLayers();

            const storeIcon = L.divIcon({
                className: '',
                html: `<div style="width:26px;height:26px;border-radius:999px;background:#020617;color:#fff;border:2px solid #fff;display:flex;align-items:center;justify-content:center;font-weight:900;font-size:11px;box-shadow:0 3px 10px rgba(0,0,0,.35);">T</div>`,
                iconSize: [26, 26], iconAnchor: [13, 13]
            });
            L.marker([sLat, sLng], { icon: storeIcon }).addTo(mapMarkersLayer).bindPopup(`<b>${esc(riderState.store?.short_name || 'ร้าน')}</b>`);

            if (latestGps) {
                const riderIcon = L.divIcon({
                    className: '',
                    html: `<div style="width:16px;height:16px;border-radius:999px;background:#2563eb;border:3px solid #fff;box-shadow:0 0 0 6px rgba(37,99,235,.2);"></div>`,
                    iconSize: [16, 16], iconAnchor: [8, 8]
                });
                L.marker([latestGps.lat, latestGps.lng], { icon: riderIcon }).addTo(mapMarkersLayer).bindPopup('ตำแหน่งไรเดอร์');
            }

            activeOrders.forEach(o => {
                const color = o.is_cod ? '#dc2626' : '#059669';
                const pin = L.divIcon({
                    className: '',
                    html: `<div style="padding:2px 6px;border-radius:999px;background:${color};color:#fff;border:2px solid #fff;font-size:10px;font-weight:800;white-space:nowrap;box-shadow:0 2px 8px rgba(0,0,0,.25);">${esc(o.queue_number || '#')}</div>`,
                    iconSize: [34, 22], iconAnchor: [17, 11]
                });
                L.marker([o.delivery_lat, o.delivery_lng], { icon: pin }).addTo(mapMarkersLayer)
                    .bindPopup(`<b>${esc(o.queue_number)} · ${esc(o.customer_name)}</b>${o.distance_km !== null && o.distance_km !== undefined ? ` (${Number(o.distance_km).toFixed(2)} กม.)` : ''}<br>${esc(o.address)}<br><a href="https://www.google.com/maps/dir/?api=1&origin=${sLat},${sLng}&destination=${o.delivery_lat},${o.delivery_lng}" target="_blank">Google Maps</a> · <a href="https://maps.apple.com/?saddr=${sLat},${sLng}&daddr=${o.delivery_lat},${o.delivery_lng}&dirflg=d" target="_blank">Apple Maps</a>`);
                L.polyline([[sLat, sLng], [o.delivery_lat, o.delivery_lng]], { color, weight: 2, dashArray: '4,6', opacity: 0.7 }).addTo(mapMarkersLayer);
            });
        }

        function fitMapBounds() {
            if (!riderMap || !mapMarkersLayer) return;
            const layers = mapMarkersLayer.getLayers().filter(l => typeof l.getLatLng === 'function');
            if (layers.length > 1) {
                riderMap.fitBounds(L.featureGroup(layers).getBounds().pad(0.25));
            } else {
                riderMap.setView([Number(riderState.store?.lat || 6.5986936), Number(riderState.store?.lng || 101.3435207)], 14);
            }
        }

        function toggleMapCollapse() {
            const wrap = document.getElementById('rider-map-wrap');
            wrap?.classList.toggle('hidden');
            if (!wrap?.classList.contains('hidden') && riderMap) {
                setTimeout(() => riderMap.invalidateSize(), 150);
            }
        }

        function shareCurrentGps() {
            if (!navigator.geolocation) {
                toast('อุปกรณ์นี้ไม่รองรับ GPS');
                return;
            }
            navigator.geolocation.getCurrentPosition(async (pos) => {
                latestGps = { lat: pos.coords.latitude, lng: pos.coords.longitude };
                renderMapMarkers();
                fitMapBounds();
                const statusEl = document.getElementById('map-status-text');
                if (statusEl) statusEl.textContent = `GPS อัปเดต: ${latestGps.lat.toFixed(4)}, ${latestGps.lng.toFixed(4)}`;

                const actives = (riderState.orders || []).filter(o => o.status !== 'completed' && ['assigned','picked_up','arrived'].includes(o.rider_status));
                for (const o of actives) {
                    await fetch(`${URLS.stepBase}/${o.id}/location?_sc=${encodeURIComponent(SC)}`, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
                        body: JSON.stringify(latestGps),
                    }).catch(() => {});
                }
                toast('อัปเดตพิกัด GPS ไรเดอร์เรียบร้อย');
            }, () => toast('ไม่สามารถอ่านพิกัด GPS ได้'), { enableHighAccuracy: true, timeout: 8000 });
        }

        function setFilter(f) {
            activeFilter = f;
            document.querySelectorAll('.rider-filter-pill').forEach(btn => {
                const on = btn.dataset.filter === f;
                btn.className = on
                    ? 'rider-filter-pill shrink-0 px-3 py-1.5 rounded-full text-[11px] font-bold bg-slate-950 text-white cursor-pointer'
                    : 'rider-filter-pill shrink-0 px-3 py-1.5 rounded-full text-[11px] font-bold bg-white text-slate-700 border border-slate-200 cursor-pointer';
            });
            renderAll();
        }

        function renderAll() {
            const sum = riderState.summary || {};
            const orders = riderState.orders || [];
            const isOnline = Boolean(riderState.rider?.is_online);

            document.getElementById('kpi-waiting').textContent = sum.waiting_count ?? 0;
            document.getElementById('kpi-active').textContent = sum.active_count ?? 0;
            document.getElementById('kpi-cod').textContent = '฿' + fmt(sum.held_cash_total ?? 0);

            const codAlert = document.getElementById('cod-limit-alert');
            codAlert?.classList.toggle('hidden', !sum.cod_over_limit);
            document.getElementById('kpi-cod-box').className = sum.cod_over_limit
                ? 'rounded-xl bg-rose-600/90 px-2 py-1.5 text-center border border-rose-400'
                : 'rounded-xl bg-white/10 px-2 py-1.5 text-center border border-white/10';

            const btnOn = document.getElementById('btn-toggle-online');
            const dotOn = document.getElementById('rider-online-dot');
            const txtOn = document.getElementById('rider-online-text');
            const lblOn = document.getElementById('toggle-online-label');
            const subOn = document.getElementById('rider-online-subtitle');
            if (isOnline) {
                btnOn.className = 'px-2.5 py-1 rounded-full text-[10px] font-bold transition-all cursor-pointer flex items-center gap-1.5 bg-emerald-500 text-slate-950';
                dotOn.className = 'w-1.5 h-1.5 rounded-full bg-emerald-400 inline-block';
                subOn.className = 'text-[10px] text-emerald-400 flex items-center gap-1 mt-0.5';
                txtOn.textContent = 'พร้อมรับงาน';
                lblOn.textContent = 'ออนไลน์';
            } else {
                btnOn.className = 'px-2.5 py-1 rounded-full text-[10px] font-bold transition-all cursor-pointer flex items-center gap-1.5 bg-slate-700 text-slate-200';
                dotOn.className = 'w-1.5 h-1.5 rounded-full bg-slate-400 inline-block';
                subOn.className = 'text-[10px] text-slate-400 flex items-center gap-1 mt-0.5';
                txtOn.textContent = 'พักรับงาน';
                lblOn.textContent = 'ออฟไลน์';
            }

            const waitingList = orders.filter(o => o.status !== 'completed' && o.status !== 'cancelled' && o.rider_status === 'waiting');
            const activeList = orders.filter(o => o.status !== 'completed' && o.status !== 'cancelled' && ['assigned','picked_up','arrived'].includes(o.rider_status));
            const codList = orders.filter(o => o.status !== 'completed' && o.status !== 'cancelled' && o.is_cod);
            const deliveredList = orders.filter(o => o.status === 'completed' && o.rider_status === 'delivered');

            document.getElementById('cnt-waiting').textContent = waitingList.length;
            document.getElementById('cnt-active').textContent = activeList.length;
            document.getElementById('cnt-cod').textContent = codList.length;
            document.getElementById('cnt-delivered').textContent = deliveredList.length;

            let filtered = waitingList;
            if (activeFilter === 'active') filtered = activeList;
            else if (activeFilter === 'cod') filtered = codList;
            else if (activeFilter === 'delivered') filtered = deliveredList;

            const container = document.getElementById('rider-orders-list');
            const filterChanged = lastListKey !== activeFilter;
            lastListKey = activeFilter;
            if (!filtered.length) {
                const emptySig = 'empty_' + activeFilter;
                if (container.dataset.listSig !== emptySig) {
                    container.dataset.listSig = emptySig;
                    container.innerHTML = `
                        <div class="bg-white rounded-2xl border border-dashed border-slate-300 p-6 text-center text-xs text-slate-400 space-y-1">
                            <svg class="w-8 h-8 mx-auto text-slate-300" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10"/></svg>
                            <div class="font-bold text-slate-600">ยังไม่มีรายการในหมวดนี้</div>
                            <div class="text-[10.5px]">ออเดอร์เดลิเวอรี่ใหม่จะซิงค์ขึ้นอัตโนมัติ</div>
                        </div>`;
                }
            } else {
                const desiredIds = new Set(filtered.map(o => String(o.id)));
                if (filterChanged || String(container.dataset.listSig || '').startsWith('empty_')) {
                    container.innerHTML = '';
                }
                container.dataset.listSig = 'list_' + activeFilter;
                // Remove stale cards no longer in filtered list
                Array.from(container.children).forEach(node => {
                    if (node.dataset?.orderId && !desiredIds.has(node.dataset.orderId)) {
                        node.remove();
                    }
                });
                // Patch only changed cards & preserve <details open> state
                filtered.forEach(o => {
                    const oid = String(o.id);
                    const sig = JSON.stringify([
                        o.status, o.rider_status, o.is_paid, o.is_cod, o.total_amount,
                        o.unread_chat, o.delivery_lat, o.delivery_lng, o.distance_km, o.delivery_fee, o.address, o.items_count,
                        o.pickup_photo_url, o.pod_photo_url, riderState.store?.lat, riderState.store?.lng
                    ]);
                    const existing = container.querySelector(`article[data-order-id="${oid}"]`);
                    if (existing && existing.dataset.cardSig === sig) {
                        container.appendChild(existing);
                        return;
                    }
                    const wasOpen = existing?.querySelector('details')?.open || false;
                    const temp = document.createElement('div');
                    temp.innerHTML = renderOrderCard(o).trim();
                    const fresh = temp.firstElementChild;
                    fresh.dataset.orderId = oid;
                    fresh.dataset.cardSig = sig;
                    if (wasOpen) {
                        const det = fresh.querySelector('details');
                        if (det) det.open = true;
                    }
                    if (existing) {
                        container.replaceChild(fresh, existing);
                    } else {
                        container.appendChild(fresh);
                    }
                });
            }
            renderMapMarkers();
        }

        function renderOrderCard(o) {
            const payBadge = o.is_paid
                ? `<span class="px-2 py-0.5 rounded-full text-[9.5px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">โอนแล้ว</span>`
                : (o.is_cod
                    ? `<span class="px-2 py-0.5 rounded-full text-[9.5px] font-bold bg-rose-50 text-rose-700 border border-rose-200">COD ฿${fmt(o.cod_expected_amount || o.total_amount)}</span>`
                    : `<span class="px-2 py-0.5 rounded-full text-[9.5px] font-bold bg-amber-50 text-amber-800 border border-amber-200">รอชำระ ฿${fmt(o.total_amount)}</span>`);

            const stepMap = { waiting: 1, assigned: 2, picked_up: 3, arrived: 4, delivered: 5 };
            const stepNum = stepMap[o.rider_status] || 1;
            const sLat = Number(riderState.store?.lat || 6.5986936);
            const sLng = Number(riderState.store?.lng || 101.3435207);
            const mapHref = (o.delivery_lat && o.delivery_lng)
                ? `https://www.google.com/maps/dir/?api=1&origin=${sLat},${sLng}&destination=${o.delivery_lat},${o.delivery_lng}`
                : `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(o.address || '')}`;
            const appleMapHref = (o.delivery_lat && o.delivery_lng)
                ? `https://maps.apple.com/?saddr=${sLat},${sLng}&daddr=${o.delivery_lat},${o.delivery_lng}&dirflg=d`
                : `https://maps.apple.com/?q=${encodeURIComponent(o.address || '')}`;

            const itemsHtml = (o.items || []).map(i => `<div class="flex justify-between text-[10.5px] text-slate-600"><span>${i.qty}x ${esc(i.name)}</span><span class="font-semibold">฿${fmt(i.subtotal)}</span></div>`).join('');

            let primaryBtn = '';
            if (o.status !== 'completed' && o.status !== 'cancelled') {
                if (o.rider_status === 'waiting') {
                    primaryBtn = `<button type="button" onclick="sendStep(${o.id}, 'accept')" class="flex-1 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white text-[11.5px] font-bold shadow-xs cursor-pointer transition">รับงานส่ง</button>`;
                } else if (o.rider_status === 'assigned') {
                    primaryBtn = `<button type="button" onclick="sendStep(${o.id}, 'pickup')" class="flex-1 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-[11.5px] font-bold shadow-xs cursor-pointer transition">รับอาหารแล้ว / ออกส่ง</button>`;
                } else if (o.rider_status === 'picked_up') {
                    primaryBtn = `<button type="button" onclick="sendStep(${o.id}, 'arrived')" class="flex-1 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-[11.5px] font-bold cursor-pointer">ถึงจุดส่งแล้ว</button>`;
                } else if (o.rider_status === 'arrived') {
                    primaryBtn = `<button type="button" onclick="openDeliverModal(${o.id})" class="flex-1 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-[11.5px] font-bold cursor-pointer">ปิดงาน / เก็บ COD &amp; POD</button>`;
                }
            }

            const googleMapsIconSvg = `<svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                <path fill="#EA4335" d="M12 2C8.13 2 5 5.13 5 9c0 1.74.5 3.37 1.41 4.84L12 10l5.59-3.84C16.45 3.69 14.37 2 12 2z"/>
                <path fill="#FBBC04" d="M5.41 13.84A7 7 0 0 0 5 9c0 2.9 1.65 5.36 4.02 7.82L12 10z"/>
                <path fill="#34A853" d="M12 22s7-6.25 7-13c0-.99-.18-1.94-.5-2.82L9.02 16.82C10.58 18.42 12 20.1 12 22z"/>
                <path fill="#4285F4" d="M12 6.5a2.5 2.5 0 1 1 0 5 2.5 2.5 0 0 1 0-5z"/>
                <circle cx="12" cy="9" r="2.1" fill="#ffffff"/>
            </svg>`;
            const appleMapsIconSvg = `<svg class="w-4 h-4 shrink-0 rounded-[4px]" viewBox="0 0 24 24" aria-hidden="true">
                <rect width="24" height="24" rx="5.5" fill="#F1F5F9"/>
                <path d="M0 15h24v9H0z" fill="#86EFAC" opacity="0.75"/>
                <path d="M0 6h24v4H0z" fill="#E2E8F0"/>
                <path d="M10 0h4v24h-4z" fill="#FDE047"/>
                <circle cx="12" cy="12" r="6" fill="#0A84FF" stroke="#ffffff" stroke-width="1.5"/>
                <path d="M12 8.2l2.6 6.2L12 13.1l-2.6 1.3z" fill="#ffffff"/>
            </svg>`;

            const isPickupStage = !['picked_up', 'arrived', 'delivered'].includes(o.rider_status);
            const photoStage = isPickupStage ? 'pickup' : 'delivery';
            const hasStagePhoto = isPickupStage ? Boolean(o.pickup_photo_url) : Boolean(o.pod_photo_url);
            const photoBtnLabel = hasStagePhoto
                ? (isPickupStage ? 'รูปรับของแล้ว ✓ (ถ่ายใหม่)' : 'รูปส่งของแล้ว ✓ (ถ่ายใหม่)')
                : (isPickupStage ? 'ถ่ายรูปรับของ' : 'ถ่ายรูปส่งของ');
            const photoBtnCls = hasStagePhoto
                ? 'bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 text-emerald-800'
                : 'bg-slate-950 hover:bg-slate-800 border border-slate-950 text-white';

            const cameraBtn = o.status !== 'completed'
                ? `<button type="button" onclick="openPhotoCaptureModal(${o.id}, '${photoStage}', false)"
                    class="${IS_ADMIN ? 'w-[65%]' : 'w-full'} py-2 px-3 rounded-xl text-[10.5px] font-bold flex items-center justify-center gap-1.5 cursor-pointer transition-colors ${photoBtnCls}">
                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/><circle cx="12" cy="13" r="3"/></svg>
                    <span class="truncate">${photoBtnLabel}</span>
                  </button>`
                : (o.pod_photo_url ? `<a href="${esc(o.pod_photo_url)}" target="_blank" class="${IS_ADMIN ? 'w-[65%]' : 'w-full'} py-2 px-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-[10.5px] font-bold flex items-center justify-center gap-1.5">ดูรูปหลักฐานส่งของ</a>` : '');

            const chatBtn = IS_ADMIN
                ? `<button type="button" onclick="notifyParent('rider_open_chat', { order_no: '${esc(o.order_no)}' })"
                    class="${(o.status !== 'completed' || o.pod_photo_url) ? 'w-[35%]' : 'w-full'} py-2 px-2 rounded-xl bg-slate-100 hover:bg-slate-200 border border-slate-200 text-slate-900 text-[10.5px] font-bold flex items-center justify-center gap-1 relative cursor-pointer">
                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M21 11.5c0 4.418-4.03 8-9 8a9.86 9.86 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.882 9 7.5z"/></svg>
                    <span>แชท</span>
                    ${o.unread_chat > 0 ? `<span class="absolute -top-1 -right-1 w-4 h-4 rounded-full bg-rose-600 text-white text-[9px] flex items-center justify-center font-black">${o.unread_chat}</span>` : ''}
                  </button>`
                : '';

            return `
                <article class="bg-white rounded-2xl border border-slate-200 shadow-xs p-3 space-y-2.5">
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="px-2.5 py-1 rounded-xl bg-slate-950 text-white text-xs font-black shrink-0">${esc(o.queue_number || 'Q')}</span>
                            <div class="min-w-0">
                                <div class="text-[11.5px] font-bold text-slate-900 truncate">${esc(o.customer_name)}</div>
                                <div class="text-[9.5px] text-slate-400 font-mono truncate">${esc(o.order_no)} · ${esc(o.created_time)} น.</div>
                            </div>
                        </div>
                        <div class="text-right shrink-0 space-y-1">
                            ${payBadge}
                            <div class="text-xs font-black text-slate-900">฿${fmt2(o.total_amount)}</div>
                        </div>
                    </div>

                    <div class="rounded-xl bg-slate-50 border border-slate-100 p-2 flex items-start gap-2 text-[10.5px] text-slate-700">
                        <svg class="w-3.5 h-3.5 text-slate-500 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><circle cx="12" cy="11" r="3"/></svg>
                        <div class="flex-1 min-w-0 leading-snug">${esc(o.address)}${Number(o.delivery_fee || 0) > 0 ? `<div class="text-[9.5px] font-bold text-slate-500 mt-0.5">ค่าส่งตามระยะทาง ฿${fmt(o.delivery_fee)}</div>` : ''}</div>
                        <div class="flex flex-col items-end gap-1 shrink-0">
                            ${o.distance_km !== null && o.distance_km !== undefined ? `<span class="text-[9px] font-bold px-1.5 py-0.5 rounded bg-slate-950 text-white">${Number(o.distance_km).toFixed(2)} กม.</span>` : ''}
                            ${o.delivery_lat ? `<span class="text-[9px] font-bold px-1.5 py-0.5 rounded bg-blue-50 text-blue-700 border border-blue-200">GPS</span>` : ''}
                        </div>
                    </div>

                    <!-- 4-step Rider Progress -->
                    <div class="grid grid-cols-4 gap-1 text-[9px] text-center font-semibold">
                        ${['รับงาน','รับของ','ถึงจุดส่ง','ส่งสำเร็จ'].map((lbl, idx) => {
                            const done = stepNum > idx + 1;
                            const cur = stepNum === idx + 1;
                            const cls = done ? 'bg-slate-950 text-white' : (cur ? 'bg-slate-200 text-slate-950 font-bold' : 'bg-slate-100 text-slate-400');
                            return `<div class="py-1 rounded-lg ${cls}">${lbl}</div>`;
                        }).join('')}
                    </div>

                    <details class="text-[10.5px]">
                        <summary class="cursor-pointer text-slate-500 font-semibold select-none">ดูรายการ (${o.items_count} ชิ้น)</summary>
                        <div class="mt-1.5 pt-1.5 border-t border-slate-100 space-y-1">${itemsHtml || '<div class="text-slate-400">ไม่มีรายละเอียดสินค้า</div>'}</div>
                    </details>

                    <div class="space-y-1.5 pt-1">
                        <!-- Row 1: Primary step + Call + Real Google Maps + Real Apple Maps + Issue -->
                        <div class="flex items-center gap-1.5">
                            ${primaryBtn}
                            ${o.customer_phone ? `<a href="tel:${esc(o.customer_phone.replace(/[^0-9+]/g,''))}" class="w-9 h-9 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-900 flex items-center justify-center shrink-0" title="โทรหาลูกค้า"><svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg></a>` : ''}
                            <a href="${mapHref}" target="_blank" class="w-9 h-9 rounded-xl bg-white hover:bg-slate-100 border border-slate-200 flex items-center justify-center shrink-0 shadow-2xs" title="นำทาง Google Maps">
                                ${googleMapsIconSvg}
                            </a>
                            <a href="${appleMapHref}" target="_blank" class="w-9 h-9 rounded-xl bg-white hover:bg-slate-100 border border-slate-200 flex items-center justify-center shrink-0 shadow-2xs" title="นำทาง Apple Maps">
                                ${appleMapsIconSvg}
                            </a>
                            ${o.status !== 'completed' ? `<button type="button" onclick="openIssueModal(${o.id})" class="w-9 h-9 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 flex items-center justify-center shrink-0 cursor-pointer" title="แจ้งปัญหา"><svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86l-7.5 13A1 1 0 003.65 18h16.7a1 1 0 00.86-1.5l-7.5-13a1 1 0 00-1.72 0z"/></svg></button>` : ''}
                        </div>
                        <!-- Row 2: 65% Camera Photo + 35% Chat Box -->
                        <div class="flex items-center gap-1.5">
                            ${cameraBtn}
                            ${chatBtn}
                        </div>
                    </div>
                </article>`;
        }

        async function refreshState() {
            if (refreshInFlight) return;
            refreshInFlight = true;
            try {
                const res = await fetch(URLS.state, { headers: { 'Accept': 'application/json' } });
                const json = await res.json();
                if (json.success) {
                    riderState = json;
                    renderAll();
                }
            } catch (e) {} finally {
                refreshInFlight = false;
            }
        }

        async function toggleRiderOnline() {
            const nextOnline = !riderState.rider?.is_online;
            const res = await fetch(URLS.toggleOnline, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
                body: JSON.stringify({ online: nextOnline }),
            });
            const json = await res.json();
            if (json.success) {
                riderState = json.state;
                renderAll();
                notifyParent('rider_state_updated', { state: json.state });
                toast(nextOnline ? 'เปิดโหมดพร้อมรับงานแล้ว' : 'พักรับงานชั่วคราวแล้ว');
            }
        }

        // Smart JPEG compressor: guarantees crisp photo strictly <= 500 KB (target <= 480 KB binary)
        async function compressImageUnder500KB(file) {
            return new Promise((resolve, reject) => {
                const reader = new FileReader();
                reader.onerror = () => reject(new Error('อ่านไฟล์ภาพไม่ได้'));
                reader.onload = (ev) => {
                    const img = new Image();
                    img.onerror = () => reject(new Error('ไฟล์ไม่ใช่รูปภาพที่ถูกต้อง'));
                    img.onload = () => {
                        const MAX_BYTES = 490 * 1024;
                        let maxDim = 1280;
                        let quality = 0.86;
                        let dataUrl = '';
                        let byteLen = 0;

                        for (let attempt = 0; attempt < 12; attempt++) {
                            let w = img.width, h = img.height;
                            if (w > maxDim || h > maxDim) {
                                if (w > h) { h = Math.round(h * maxDim / w); w = maxDim; }
                                else { w = Math.round(w * maxDim / h); h = maxDim; }
                            }
                            const canvas = document.createElement('canvas');
                            canvas.width = w; canvas.height = h;
                            const ctx = canvas.getContext('2d');
                            ctx.imageSmoothingEnabled = true;
                            ctx.imageSmoothingQuality = 'high';
                            ctx.drawImage(img, 0, 0, w, h);
                            dataUrl = canvas.toDataURL('image/jpeg', quality);
                            const b64 = dataUrl.split(',')[1] || '';
                            byteLen = Math.floor((b64.length * 3) / 4);
                            if (byteLen <= MAX_BYTES) break;
                            if (quality > 0.56) {
                                quality -= 0.08;
                            } else {
                                maxDim = Math.round(maxDim * 0.8);
                                quality = 0.72;
                            }
                        }
                        resolve({ dataUrl, kb: Math.max(1, Math.round(byteLen / 1024)) });
                    };
                    img.src = ev.target.result;
                };
                reader.readAsDataURL(file);
            });
        }

        let photoModalCtx = { orderId: null, stage: 'pickup', advancePickup: false, base64: '', kb: 0 };

        function openPhotoCaptureModal(orderId, stage = 'pickup', advancePickup = false) {
            const ord = (riderState.orders || []).find(o => o.id === orderId);
            if (!ord) return;
            photoModalCtx = { orderId, stage, advancePickup, base64: '', kb: 0 };
            document.getElementById('photo-modal-title').textContent = stage === 'pickup'
                ? `ถ่ายรูปยืนยันรับของ · คิว ${ord.queue_number}`
                : `ถ่ายรูปยืนยันส่งของ · คิว ${ord.queue_number}`;
            document.getElementById('photo-modal-sub').textContent = advancePickup
                ? 'จำเป็นต้องถ่ายรูปยืนยันรับของก่อนออกส่ง (≤ 500 KB)'
                : 'บีบอัดอัตโนมัติ ≤ 500 KB และส่งเข้าแชทลูกค้าอัตโนมัติ';
            document.getElementById('step-photo-note').value = '';
            document.getElementById('step-photo-input').value = '';
            document.getElementById('photo-capture-dropzone').classList.remove('hidden');
            document.getElementById('photo-capture-preview-box').classList.add('hidden');
            document.getElementById('btn-submit-step-photo').textContent = advancePickup
                ? 'บันทึกรูป ส่งเข้าแชท & ออกส่งทันที'
                : 'บันทึกรูป & ส่งเข้าแชทลูกค้าทันที';
            document.getElementById('photo-capture-modal').classList.remove('hidden');
        }

        function closePhotoCaptureModal() {
            document.getElementById('photo-capture-modal').classList.add('hidden');
        }

        async function handleStepPhotoPicked(input) {
            const file = input.files?.[0];
            if (!file) return;
            try {
                const { dataUrl, kb } = await compressImageUnder500KB(file);
                photoModalCtx.base64 = dataUrl;
                photoModalCtx.kb = kb;
                document.getElementById('step-photo-preview-img').src = dataUrl;
                document.getElementById('step-photo-size-badge').textContent = `${kb} KB · ≤ 500 KB ✓`;
                document.getElementById('photo-capture-dropzone').classList.add('hidden');
                document.getElementById('photo-capture-preview-box').classList.remove('hidden');
            } catch (e) {
                toast('ไม่สามารถประมวลผลรูปภาพได้');
            }
        }

        function retakeStepPhoto() {
            photoModalCtx.base64 = '';
            photoModalCtx.kb = 0;
            const inp = document.getElementById('step-photo-input');
            if (inp) { inp.value = ''; inp.click(); }
            document.getElementById('photo-capture-dropzone').classList.remove('hidden');
            document.getElementById('photo-capture-preview-box').classList.add('hidden');
        }

        async function submitStepPhoto() {
            if (!photoModalCtx.base64) {
                toast(photoModalCtx.stage === 'pickup' ? 'กรุณาถ่ายรูปยืนยันรับของก่อน' : 'กรุณาถ่ายรูปยืนยันส่งของก่อน');
                return;
            }
            const btn = document.getElementById('btn-submit-step-photo');
            btn.disabled = true;
            try {
                if (photoModalCtx.advancePickup) {
                    const res = await fetch(`${URLS.stepBase}/${photoModalCtx.orderId}/step?_sc=${encodeURIComponent(SC)}`, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
                        body: JSON.stringify({
                            action: 'pickup',
                            pickup_photo_base64: photoModalCtx.base64,
                            ...(latestGps || {}),
                        }),
                    });
                    const json = await res.json();
                    if (json.success) {
                        riderState = json.state;
                        closePhotoCaptureModal();
                        setFilter('active');
                        notifyParent('rider_state_updated', { state: json.state });
                        toast('ถ่ายรูปรับของ & ส่งเข้าแชทลูกค้าแล้ว');
                    } else {
                        toast(json.message || 'ไม่สามารถบันทึกได้');
                    }
                } else {
                    const res = await fetch(`${URLS.stepBase}/${photoModalCtx.orderId}/photo?_sc=${encodeURIComponent(SC)}`, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
                        body: JSON.stringify({
                            stage: photoModalCtx.stage,
                            photo_base64: photoModalCtx.base64,
                            note: document.getElementById('step-photo-note').value || null,
                            send_chat: true,
                        }),
                    });
                    const json = await res.json();
                    if (json.success) {
                        riderState = json.state;
                        closePhotoCaptureModal();
                        renderAll();
                        notifyParent('rider_state_updated', { state: json.state });
                        toast('บันทึกรูป (≤ 500 KB) & ส่งเข้าแชทลูกค้าแล้ว');
                    } else {
                        toast(json.message || 'อัปโหลดรูปไม่สำเร็จ');
                    }
                }
            } finally {
                btn.disabled = false;
            }
        }

        async function sendStep(orderId, action) {
            const ord = (riderState.orders || []).find(o => o.id === orderId);
            if (action === 'pickup' && ord && !ord.pickup_photo_url) {
                toast('กรุณาถ่ายรูปยืนยันตอนรับของก่อนออกส่ง');
                openPhotoCaptureModal(orderId, 'pickup', true);
                return;
            }
            const payload = { action, ...(latestGps || {}) };
            const res = await fetch(`${URLS.stepBase}/${orderId}/step?_sc=${encodeURIComponent(SC)}`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
                body: JSON.stringify(payload),
            });
            const json = await res.json();
            if (json.success) {
                riderState = json.state;
                if (action === 'accept' || action === 'pickup' || action === 'arrived') {
                    setFilter('active');
                } else {
                    renderAll();
                }
                notifyParent('rider_state_updated', { state: json.state });
                toast('อัปเดตสถานะจัดส่งเรียบร้อย');
            } else if (json.require_photo === 'pickup') {
                toast(json.message);
                openPhotoCaptureModal(orderId, 'pickup', true);
            } else {
                toast(json.message || 'อัปเดตสถานะไม่สำเร็จ');
            }
        }

        function openDeliverModal(orderId) {
            deliveringOrder = (riderState.orders || []).find(o => o.id === orderId);
            if (!deliveringOrder) return;
            podPhotoBase64 = '';
            const previewWrap = document.getElementById('pod-preview-wrap');
            const previewImg = document.getElementById('pod-preview-img');
            const sizeBadge = document.getElementById('pod-size-badge');
            const camLbl = document.getElementById('pod-camera-label');
            if (camLbl) camLbl.classList.remove('border-rose-500', 'bg-rose-50');
            if (deliveringOrder.pod_photo_url) {
                previewImg.src = deliveringOrder.pod_photo_url;
                sizeBadge.textContent = 'มีรูปส่งของแล้ว ✓';
                previewWrap.classList.remove('hidden');
            } else {
                previewWrap.classList.add('hidden');
            }
            document.getElementById('deliver-pod-note').value = '';
            document.getElementById('deliver-modal-title').textContent = `ปิดงานคิว ${deliveringOrder.queue_number}`;
            document.getElementById('deliver-modal-sub').textContent = `${deliveringOrder.customer_name} · ${deliveringOrder.order_no}`;
            document.getElementById('deliver-order-total').textContent = '฿' + fmt2(deliveringOrder.total_amount);
            document.getElementById('deliver-cash-input').value = String(deliveringOrder.total_amount);
            document.getElementById('deliver-transfer-input').value = Number(deliveringOrder.total_amount).toFixed(2);
            closeDeliverKeypad();
            selectPodMode('handover');
            selectPayMode(deliveringOrder.is_cod ? 'cod_cash' : 'transfer');
            document.getElementById('deliver-modal').classList.remove('hidden');
        }
        function closeDeliverModal() {
            closeDeliverKeypad();
            document.getElementById('deliver-modal').classList.add('hidden');
            deliveringOrder = null;
        }
        let deliverKeypadTarget = 'cash';
        let deliverKeypadFresh = true;

        function highlightActiveDeliverInput() {
            const cEl = document.getElementById('deliver-cash-input');
            const tEl = document.getElementById('deliver-transfer-input');
            const kpOpen = !document.getElementById('deliver-keypad-panel')?.classList.contains('hidden');
            const activeCls = 'w-full px-3.5 py-2.5 rounded-xl border-2 border-rose-500 ring-2 ring-rose-100 bg-white text-base font-black text-slate-950 cursor-pointer focus:outline-none transition';
            const idleCls = 'w-full px-3.5 py-2.5 rounded-xl border-2 border-slate-300 bg-white text-base font-black text-slate-950 cursor-pointer focus:outline-none transition';
            if (cEl) cEl.className = (kpOpen && deliverKeypadTarget === 'cash') ? activeCls : idleCls;
            if (tEl) tEl.className = (kpOpen && deliverKeypadTarget === 'transfer') ? activeCls : idleCls;
        }

        function openDeliverKeypad(target) {
            deliverKeypadTarget = target === 'transfer' ? 'transfer' : 'cash';
            deliverKeypadFresh = true;
            const titleEl = document.getElementById('deliver-keypad-title');
            if (titleEl) {
                titleEl.textContent = deliverKeypadTarget === 'transfer'
                    ? 'พิมพ์ยอดเงินโอน (บาท)'
                    : 'พิมพ์ยอดรับเงินสด (บาท)';
            }
            const panel = document.getElementById('deliver-keypad-panel');
            if (panel) {
                panel.classList.remove('hidden');
                panel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }
            highlightActiveDeliverInput();
        }

        function closeDeliverKeypad() {
            document.getElementById('deliver-keypad-panel')?.classList.add('hidden');
            highlightActiveDeliverInput();
        }

        function syncDeliverInputAfterKeypad(valStr) {
            if (!deliveringOrder) return;
            const total = Number(deliveringOrder.total_amount || 0);
            const cEl = document.getElementById('deliver-cash-input');
            const tEl = document.getElementById('deliver-transfer-input');
            if (deliverKeypadTarget === 'cash') {
                if (cEl) cEl.value = valStr;
                if (selectedPayMode === 'split' && tEl) {
                    const numCash = Number(valStr || 0);
                    tEl.value = Math.max(0, total - numCash).toFixed(2);
                }
            } else {
                if (tEl) tEl.value = valStr;
                if (selectedPayMode === 'split' && cEl) {
                    const numTr = Number(valStr || 0);
                    const rem = Math.max(0, total - numTr);
                    cEl.value = Number.isInteger(rem) ? String(rem) : rem.toFixed(2);
                }
            }
            recalcDeliverChange();
        }

        function deliverKeypadPress(ch) {
            const el = document.getElementById(deliverKeypadTarget === 'transfer' ? 'deliver-transfer-input' : 'deliver-cash-input');
            if (!el) return;
            let cur = deliverKeypadFresh ? '' : String(el.value || '');
            deliverKeypadFresh = false;
            if (ch === '.') {
                if (cur.includes('.')) return;
                cur = cur === '' ? '0.' : (cur + '.');
            } else {
                if (cur === '0') cur = ch;
                else cur += ch;
                const dotIdx = cur.indexOf('.');
                if (dotIdx >= 0 && cur.length - dotIdx - 1 > 2) return;
            }
            if (cur.length > 10) return;
            syncDeliverInputAfterKeypad(cur);
        }

        function deliverKeypadBackspace() {
            const el = document.getElementById(deliverKeypadTarget === 'transfer' ? 'deliver-transfer-input' : 'deliver-cash-input');
            if (!el) return;
            deliverKeypadFresh = false;
            const cur = String(el.value || '').slice(0, -1);
            syncDeliverInputAfterKeypad(cur);
        }

        function deliverKeypadClear() {
            deliverKeypadFresh = false;
            syncDeliverInputAfterKeypad('');
        }

        function selectPayMode(mode) {
            selectedPayMode = mode;
            document.querySelectorAll('.pm-btn').forEach(b => {
                const on = b.dataset.pm === mode;
                b.className = on
                    ? 'pm-btn py-2 px-2 rounded-xl border-2 border-slate-950 bg-slate-950 text-white text-[11px] font-bold cursor-pointer'
                    : 'pm-btn py-2 px-2 rounded-xl border border-slate-200 bg-white text-slate-700 text-[11px] font-bold cursor-pointer';
            });
            const showCash = ['cod_cash', 'split'].includes(mode);
            const showTransfer = ['transfer', 'split'].includes(mode);
            document.getElementById('deliver-cash-section').classList.toggle('hidden', !showCash);
            document.getElementById('deliver-transfer-section').classList.toggle('hidden', !showTransfer);
            document.getElementById('deliver-split-divider').classList.toggle('hidden', mode !== 'split');
            document.getElementById('deliver-change-row').classList.toggle('hidden', !showCash);
            if (mode === 'split' && deliveringOrder) {
                const halfCash = Math.round(deliveringOrder.total_amount / 2);
                document.getElementById('deliver-cash-input').value = String(halfCash);
                document.getElementById('deliver-transfer-input').value = (deliveringOrder.total_amount - halfCash).toFixed(2);
            } else if (mode === 'transfer' && deliveringOrder) {
                document.getElementById('deliver-transfer-input').value = Number(deliveringOrder.total_amount).toFixed(2);
            } else if (mode === 'cod_cash' && deliveringOrder) {
                document.getElementById('deliver-cash-input').value = String(deliveringOrder.total_amount);
            }
            if ((deliverKeypadTarget === 'cash' && !showCash) || (deliverKeypadTarget === 'transfer' && !showTransfer)) {
                deliverKeypadTarget = showCash ? 'cash' : 'transfer';
            }
            highlightActiveDeliverInput();
            recalcDeliverChange();
        }
        function setQuickCash(val) {
            if (!deliveringOrder) return;
            const amt = val === 'exact' ? deliveringOrder.total_amount : val;
            document.getElementById('deliver-cash-input').value = String(amt);
            if (selectedPayMode === 'split') {
                document.getElementById('deliver-transfer-input').value = Math.max(0, Number(deliveringOrder.total_amount) - Number(amt)).toFixed(2);
            }
            deliverKeypadFresh = true;
            recalcDeliverChange();
        }
        function recalcDeliverChange() {
            if (!deliveringOrder) return;
            const total = Number(deliveringOrder.total_amount || 0);
            const cash = Number(document.getElementById('deliver-cash-input').value || 0);
            const transfer = selectedPayMode === 'split' ? Number(document.getElementById('deliver-transfer-input').value || 0) : 0;
            const dueCash = Math.max(0, total - transfer);
            const change = Math.max(0, cash - dueCash);
            document.getElementById('deliver-change-out').textContent = '฿' + fmt2(change);
        }
        function selectPodMode(mode) {
            selectedPodMode = mode;
            document.querySelectorAll('.pod-btn').forEach(b => {
                const on = b.dataset.pod === mode;
                b.className = on
                    ? 'pod-btn aspect-square p-3 rounded-2xl border-2 border-slate-950 bg-slate-950 text-white text-[11.5px] font-bold flex flex-col items-center justify-center gap-2 cursor-pointer transition shadow-sm'
                    : 'pod-btn aspect-square p-3 rounded-2xl border border-slate-200 bg-white text-slate-800 hover:bg-slate-50 text-[11.5px] font-bold flex flex-col items-center justify-center gap-2 cursor-pointer transition';
            });
        }
        async function handlePodPhoto(input) {
            const file = input.files?.[0];
            if (!file) return;
            try {
                const { dataUrl, kb } = await compressImageUnder500KB(file);
                podPhotoBase64 = dataUrl;
                document.getElementById('pod-preview-img').src = podPhotoBase64;
                document.getElementById('pod-size-badge').textContent = `${kb} KB · ≤ 500 KB ✓`;
                document.getElementById('pod-preview-wrap').classList.remove('hidden');
                document.getElementById('pod-camera-label')?.classList.remove('border-rose-500', 'bg-rose-50');
            } catch (e) {
                toast('ประมวลผลรูปภาพไม่สำเร็จ');
            }
        }
        function retakePodPhoto() {
            podPhotoBase64 = '';
            const inp = document.getElementById('pod-photo-input');
            if (inp) { inp.value = ''; inp.click(); }
        }
        function clearPodPhoto() {
            podPhotoBase64 = '';
            document.getElementById('pod-preview-wrap').classList.add('hidden');
        }
        async function confirmDeliverOrder() {
            if (!deliveringOrder) return;
            if (!podPhotoBase64 && !deliveringOrder.pod_photo_url) {
                toast('กรุณาถ่ายรูปหลักฐานการส่งของก่อนปิดงาน');
                const camLbl = document.getElementById('pod-camera-label');
                if (camLbl) camLbl.classList.add('border-rose-500', 'bg-rose-50');
                return;
            }
            const btn = document.getElementById('btn-confirm-deliver');
            btn.disabled = true;
            try {
                const res = await fetch(`${URLS.stepBase}/${deliveringOrder.id}/deliver?_sc=${encodeURIComponent(SC)}`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
                    body: JSON.stringify({
                        payment_mode: selectedPayMode,
                        cash_received: Number(document.getElementById('deliver-cash-input').value || 0),
                        transfer_amount: Number(document.getElementById('deliver-transfer-input').value || 0),
                        pod_mode: selectedPodMode,
                        pod_photo_base64: podPhotoBase64 || null,
                        pod_note: document.getElementById('deliver-pod-note').value || null,
                        ...(latestGps || {}),
                    }),
                });
                const json = await res.json();
                if (json.success) {
                    riderState = json.state;
                    closeDeliverModal();
                    setFilter('delivered');
                    notifyParent('rider_state_updated', { state: json.state });
                    toast('ส่งมอบสำเร็จ — ซิงค์บัญชี & กระเป๋า COD แล้ว');
                } else {
                    toast(json.message || 'ปิดงานไม่สำเร็จ');
                }
            } finally {
                btn.disabled = false;
            }
        }

        function openRiderSettingsModal() {
            document.getElementById('set-store-lat').value = riderState.store?.lat ?? 6.5411;
            document.getElementById('set-store-lng').value = riderState.store?.lng ?? 101.2804;
            document.getElementById('set-cod-limit').value = riderState.rider?.cod_limit ?? 2000;
            document.getElementById('settings-modal').classList.remove('hidden');
        }
        function useDeviceGpsForStore() {
            navigator.geolocation?.getCurrentPosition(pos => {
                document.getElementById('set-store-lat').value = pos.coords.latitude.toFixed(7);
                document.getElementById('set-store-lng').value = pos.coords.longitude.toFixed(7);
            }, () => toast('อ่านพิกัด GPS ไม่สำเร็จ'));
        }
        async function saveRiderSettings() {
            const res = await fetch(URLS.storePin, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
                body: JSON.stringify({
                    lat: Number(document.getElementById('set-store-lat').value),
                    lng: Number(document.getElementById('set-store-lng').value),
                    cod_limit: Number(document.getElementById('set-cod-limit').value),
                }),
            });
            const json = await res.json();
            if (json.success) {
                riderState = json.state;
                document.getElementById('settings-modal').classList.add('hidden');
                renderAll();
                fitMapBounds();
                notifyParent('rider_state_updated', { state: json.state });
                toast('บันทึกพิกัดร้านและเพดาน COD แล้ว');
            }
        }

        function openIssueModal(orderId) {
            issueOrderId = orderId;
            document.getElementById('issue-note').value = '';
            document.getElementById('issue-modal').classList.remove('hidden');
        }
        async function submitIssueReport() {
            if (!issueOrderId) return;
            const res = await fetch(`${URLS.stepBase}/${issueOrderId}/issue?_sc=${encodeURIComponent(SC)}`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
                body: JSON.stringify({
                    issue_type: document.getElementById('issue-type').value,
                    note: document.getElementById('issue-note').value,
                }),
            });
            const json = await res.json();
            if (json.success) {
                riderState = json.state;
                document.getElementById('issue-modal').classList.add('hidden');
                notifyParent('rider_state_updated', { state: json.state });
                toast('แจ้งปัญหาและส่งเข้าแชทลูกค้าแล้ว');
            }
        }

        let selectedCancelReason = 'customer_cancelled';

        function selectCancelReason(reason) {
            selectedCancelReason = reason || 'customer_cancelled';
            document.querySelectorAll('.cancel-reason-btn').forEach((btn) => {
                const active = btn.getAttribute('data-reason') === selectedCancelReason;
                btn.className = active
                    ? 'cancel-reason-btn w-full px-3 py-2 rounded-xl border border-slate-950 bg-slate-950 text-white text-left text-[11px] font-bold cursor-pointer'
                    : 'cancel-reason-btn w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 text-slate-800 text-left text-[11px] font-semibold cursor-pointer';
            });
        }

        function openCancelOrderConfirmModal() {
            if (!issueOrderId) return;
            const order = (riderState?.orders || []).find(o => Number(o.id) === Number(issueOrderId));
            const sumEl = document.getElementById('cancel-order-summary');
            if (sumEl) {
                sumEl.textContent = order
                    ? `ต้องการยกเลิกออเดอร์คิว ${order.queue_number || '-'} (${order.order_no || '-'}) ใช่หรือไม่? ระบบจะส่งเหตุผลเข้าแชทลูกค้าทันที`
                    : 'ยืนยันการยกเลิกออเดอร์นี้และเลือกสาเหตุด้านล่าง';
            }
            const noteEl = document.getElementById('cancel-order-note');
            if (noteEl) noteEl.value = document.getElementById('issue-note')?.value || '';
            selectCancelReason('customer_cancelled');
            document.getElementById('cancel-order-modal')?.classList.remove('hidden');
        }

        function closeCancelOrderConfirmModal() {
            document.getElementById('cancel-order-modal')?.classList.add('hidden');
        }

        async function submitRiderCancelOrder() {
            if (!issueOrderId) return;
            const btn = document.getElementById('btn-confirm-rider-cancel');
            if (btn) btn.disabled = true;
            try {
                const res = await fetch(`${URLS.stepBase}/${issueOrderId}/cancel?_sc=${encodeURIComponent(SC)}`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
                    body: JSON.stringify({
                        cancel_reason: selectedCancelReason,
                        note: document.getElementById('cancel-order-note')?.value || '',
                    }),
                });
                const json = await res.json();
                if (!res.ok || !json.success) {
                    toast(json.message || 'ไม่สามารถยกเลิกออเดอร์ได้');
                    return;
                }
                riderState = json.state;
                document.getElementById('cancel-order-modal')?.classList.add('hidden');
                document.getElementById('issue-modal')?.classList.add('hidden');
                renderAll();
                notifyParent('rider_state_updated', { state: json.state });
                toast(json.message || 'ยกเลิกออเดอร์เรียบร้อยแล้ว');
            } catch (err) {
                toast('เกิดข้อผิดพลาดในการยกเลิกออเดอร์');
            } finally {
                if (btn) btn.disabled = false;
            }
        }

        window.addEventListener('message', (ev) => {
            if (ev?.data?.type === 'rider_state_updated') {
                if (ev.data.state && typeof ev.data.state === 'object') {
                    riderState = ev.data.state;
                    renderAll();
                } else {
                    refreshState();
                }
            }
            if (ev?.data?.type === 'rider_focus_order') {
                setFilter('active');
                refreshState();
            }
        });

        renderAll();
        initMap();
        setInterval(refreshState, 6000);
    </script>
</body>
</html>
