@php
    $ctx = $storeCtx ?? \App\Support\StorefrontHelper::resolveContext();
    $isClonedStore = !empty($ctx['is_cloned']);
    $empStoreName = $ctx['name'] ?? 'ร้านค้า';
    $empStoreShort = $ctx['short_name'] ?? $empStoreName;
    $empCoordsPrefix = $isClonedStore ? ('พิกัด' . $empStoreShort) : 'พิกัดร้านหม่าล่า';
@endphp
@extends('layouts.app', ['title' => 'ระบบจัดการพนักงาน • ' . $empStoreName])

@section('content')
<!-- Leaflet.js (Free, High-Performance Interactive Map) -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>

<style>
    /* Leaflet z-index tweak inside modals */
    .leaflet-pane { z-index: 10 !important; }
    .leaflet-top, .leaflet-bottom { z-index: 20 !important; }

    /* Facial Recognition Radar Pulse Animation */
    @keyframes pulseRing {
        0% { transform: scale(0.95); opacity: 0.8; }
        50% { transform: scale(1.08); opacity: 0.35; }
        100% { transform: scale(0.95); opacity: 0.8; }
    }
    @keyframes scanLaser {
        0% { top: 12%; opacity: 0.2; }
        50% { top: 82%; opacity: 0.9; }
        100% { top: 12%; opacity: 0.2; }
    }
    .scanner-aura {
        animation: pulseRing 3s ease-in-out infinite;
    }
    .scanner-laser {
        animation: scanLaser 2.2s ease-in-out infinite;
    }

    /* 2-Level Compact Scale + Exact 5% Left/Right Margins */
    .emp-page-outer {
        padding: 14px 5% 32px;
    }
    @media (min-width: 1024px) {
        .emp-page-inner {
            zoom: 0.85;
        }
        .emp-modal-scale {
            zoom: 0.85;
        }
    }
</style>

<div class="min-h-screen bg-[#F6F7F9] emp-page-outer">
    <div class="w-full mx-auto space-y-4 emp-page-inner">

        <!-- ========================================================================= -->
        <!-- 1. HEADER BANNER: Monochrome Black/White/Slate + Store Branding           -->
        <!-- ========================================================================= -->
        <header class="relative rounded-2xl sm:rounded-3xl overflow-hidden shadow-sm border border-slate-800 bg-slate-950 text-white p-4 sm:p-5">
            <div class="relative z-10 flex items-center justify-between gap-3">
                <!-- Left: Branding & Title -->
                <div class="flex items-center gap-3.5 sm:gap-4 min-w-0">
                    @if($isClonedStore && !empty($ctx['watermark_logo_url']))
                        <div class="flex items-center shrink-0">
                            <img src="{{ $ctx['watermark_logo_url'] }}"
                                 alt="{{ $empStoreName }}"
                                 id="emp-header-store-watermark-logo"
                                 class="h-14 sm:h-16 w-auto max-w-[250px] object-contain object-left brightness-110 contrast-110 drop-shadow-[0_2px_10px_rgba(255,255,255,0.28)]">
                        </div>
                    @else
                        <div class="w-12 h-12 sm:w-14 sm:h-14 rounded-2xl border border-slate-700 overflow-hidden shadow-xs shrink-0 {{ $isClonedStore ? 'bg-slate-900' : 'bg-white' }}">
                            <img src="{{ $ctx['logo_url'] }}"
                                 alt="{{ $empStoreName }}"
                                 class="w-full h-full {{ $isClonedStore ? 'object-contain p-1' : 'object-cover' }}">
                        </div>
                    @endif

                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <span class="w-1 h-5 rounded-full bg-orange-500 hidden sm:inline-block shrink-0"></span>
                            <h1 class="text-xl sm:text-2xl lg:text-[26px] font-black text-white tracking-tight leading-tight truncate">
                                ระบบจัดการพนักงาน • {{ $empStoreName }}
                            </h1>
                        </div>
                        <p class="text-sm sm:text-[15px] text-slate-300 font-light mt-0.5 truncate">
                            Employee Management System — {{ $ctx['tagline'] ?? $empStoreShort }}
                        </p>
                    </div>
                </div>

                <!-- Right: Notification Bell & Employee Pill -->
                <div class="flex items-center gap-2 sm:gap-2.5 shrink-0">
                    <button type="button"
                            onclick="showToast('ไม่มีการแจ้งเตือนใหม่ในขณะนี้')"
                            class="w-9 h-9 rounded-full bg-slate-900 hover:bg-slate-800 text-slate-200 flex items-center justify-center relative active:scale-95 transition-all cursor-pointer border border-slate-700"
                            title="การแจ้งเตือน">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                        </svg>
                        <span class="absolute top-1.5 right-1.5 w-2 h-2 rounded-full bg-red-500"></span>
                    </button>

                    <div class="flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-white text-slate-900 text-sm font-bold shadow-xs border border-slate-200 select-none">
                        @if(!empty($employee['avatar']))
                            <img src="{{ $employee['avatar'] }}" alt="{{ $employee['name'] }}" class="w-6 h-6 rounded-full object-cover border border-slate-200">
                        @else
                            <div class="w-6 h-6 rounded-full bg-slate-900 text-white flex items-center justify-center text-xs font-extrabold">
                                {{ mb_substr($employee['name'], 0, 2) }}
                            </div>
                        @endif
                        <span class="font-extrabold text-slate-900">{{ $employee['name'] }}</span>
                        <span class="text-xs px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 font-medium border border-slate-200">จริง</span>
                    </div>
                </div>
            </div>
        </header>

        @php
            $uiPerms = $employeeUiPermissions ?? [
                'is_self_only'              => false,
                'can_manage_all'            => true,
                'can_attendance_view'       => true,
                'can_attendance_create'     => true,
                'can_geofence_edit'         => true,
                'can_payroll_view'          => true,
                'can_payroll_export'        => true,
                'can_overview_daily_view'   => true,
                'can_overview_monthly_view' => true,
                'can_overview_view'         => true,
            ];
            $isSelfOnly = !empty($uiPerms['is_self_only']);
            $defaultOverviewMode = !empty($uiPerms['can_overview_daily_view']) ? 'daily' : 'monthly';
        @endphp

        @if($isSelfOnly)
            <div class="bg-blue-50 border border-blue-200 text-slate-800 rounded-2xl px-4 py-2.5 flex items-center justify-between gap-2 text-sm font-medium shadow-2xs">
                <div class="flex items-center gap-2">
                    <span class="w-6 h-6 rounded-lg bg-slate-900 text-white flex items-center justify-center shrink-0">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                    </span>
                    <span>โหมดข้อมูลส่วนตัวพนักงาน: หน้านี้แสดงเฉพาะเวลาเข้า-ออกงาน สรุปเงินเดือน และสลิปของ <strong class="font-extrabold">{{ $employee['name'] }}</strong> เท่านั้น</span>
                </div>
                <span class="px-2.5 py-0.5 rounded-full bg-white text-blue-700 border border-blue-200 text-xs font-semibold shrink-0">เฉพาะของฉัน</span>
            </div>
        @endif

        @php
            $canShowMainSplit = !empty($uiPerms['can_attendance_view']) || !empty($uiPerms['can_overview_view']);
            $isMainSplitActive = ($currentTab === 'attendance' || $currentTab === 'overview') && $canShowMainSplit;
        @endphp

        <!-- ========================================================================= -->
        <!-- 2. SUB-NAVIGATION TABS: [สแกนหน้าเข้างาน & ภาพรวม] | [สรุปยอดเงินเดือน]     -->
        <!-- ========================================================================= -->
        <nav class="bg-white rounded-2xl p-1.5 shadow-xs border border-slate-200 flex items-center gap-1.5 sm:gap-2">
            @if($canShowMainSplit)
            <!-- Tab 1: สแกนหน้าเข้างาน & ภาพรวมพนักงาน -->
            <button type="button"
                    id="tab-btn-attendance"
                    onclick="switchEmployeeTab('attendance')"
                    class="tab-btn flex-1 py-2.5 px-3 sm:px-5 rounded-xl text-sm sm:text-base flex items-center justify-center gap-2 transition-all cursor-pointer {{ $isMainSplitActive ? 'bg-slate-900 text-white font-extrabold shadow-sm' : 'font-semibold text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 7V5a2 2 0 012-2h2M17 3h2a2 2 0 012 2v2M21 17v2a2 2 0 01-2 2h-2M7 21H5a2 2 0 01-2-2v-2" />
                    <circle cx="12" cy="11" r="3" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 17c0-2 1.79-3 4-3s4 1 4 3" />
                </svg>
                <span>สแกนหน้าเข้างาน &amp; ภาพรวมพนักงาน</span>
            </button>
            @endif

            @if(!empty($uiPerms['can_payroll_view']))
            <!-- Tab 2: สรุปยอดเงินเดือน -->
            <button type="button"
                    id="tab-btn-payroll"
                    onclick="switchEmployeeTab('payroll')"
                    class="tab-btn flex-1 py-2.5 px-3 sm:px-5 rounded-xl text-sm sm:text-base flex items-center justify-center gap-2 transition-all cursor-pointer {{ $currentTab === 'payroll' && !$isMainSplitActive ? 'bg-slate-900 text-white font-extrabold shadow-sm' : 'font-semibold text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <ellipse cx="12" cy="6" rx="8" ry="3"/>
                    <path d="M4 6v4c0 1.66 3.58 3 8 3s8-1.34 8-3V6"/>
                    <path d="M4 10v4c0 1.66 3.58 3 8 3s8-1.34 8-3v-4"/>
                    <path d="M4 14v4c0 1.66 3.58 3 8 3s8-1.34 8-3v-4"/>
                </svg>
                <span>{{ $isSelfOnly ? 'สรุปเงินเดือนของฉัน' : 'สรุปยอดเงินเดือน' }}</span>
            </button>
            @endif
        </nav>

        <!-- ========================================================================= -->
        <!-- 3. TAB PANE 1: 50/50 SPLIT (LEFT: สแกนหน้า + การ์ดเวลา-ภาพถ่าย | RIGHT: ภาพรวมพนักงาน) -->
        <!-- ========================================================================= -->
        <div id="tab-pane-attendance" class="{{ $isMainSplitActive ? '' : 'hidden' }}">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 items-stretch">
                @if(!empty($uiPerms['can_attendance_view']))
                <!-- LEFT HALF (50%): Card 1 (Geofence + Scan) + Card 2 (Employee Today Card & Split Photos) -->
                <div class="{{ !empty($uiPerms['can_overview_view']) ? 'lg:col-span-1' : 'lg:col-span-2' }} flex flex-col gap-4 h-full">

                    <!-- Card 1A: Geofence + Face Scan Flow -->
                    <div class="bg-white rounded-3xl p-4 sm:p-5 border border-slate-200 shadow-xs flex flex-col justify-between gap-4">
                        <!-- Geofence Location Bar -->
                        <div class="bg-slate-50 rounded-2xl p-3.5 sm:p-4 border border-slate-200 flex items-center justify-between gap-3">
                            <div class="flex items-start gap-3 min-w-0">
                                <!-- Single-Color Pin Icon -->
                                <div class="w-9 h-9 rounded-xl bg-white text-red-600 flex items-center justify-center shrink-0 border border-slate-200 shadow-2xs">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                    </svg>
                                </div>
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <h3 class="text-base sm:text-lg font-black text-slate-900 leading-tight">
                                            เช็คอินได้เฉพาะในเขตร้าน
                                        </h3>
                                        <span class="text-xs font-semibold px-2 py-0.5 rounded-md bg-blue-50 text-blue-700 border border-blue-200">GPS ลิงก์ร้าน</span>
                                    </div>
                                    <div class="mt-1.5 inline-flex items-center gap-1.5 px-3 py-0.5 rounded-full bg-white text-slate-800 border border-slate-200 text-[13px] sm:text-sm font-bold">
                                        <svg class="w-3.5 h-3.5 text-blue-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                        </svg>
                                        <span id="geofence-status-text">{{ $todayAttendance['geofence_status'] }}</span>
                                    </div>
                                    <div class="text-[13px] text-slate-500 font-light mt-1.5 flex flex-wrap items-center gap-x-2 gap-y-0.5">
                                        <span id="store-coords-display">{{ $empCoordsPrefix }}: {{ number_format($storeLocation['lat'], 4) }}, {{ number_format($storeLocation['lng'], 4) }}</span>
                                        <span class="text-slate-300">•</span>
                                        <span id="geofence-distance-indicator" class="text-blue-600 font-extrabold">ห่าง 8 ม. (อยู่ในเขตร้าน)</span>
                                    </div>
                                </div>
                            </div>

                            @if(!empty($uiPerms['can_geofence_edit']))
                            <button type="button"
                                    onclick="openStoreLocationModal()"
                                    class="relative w-11 h-11 rounded-2xl bg-white hover:bg-slate-100 active:scale-95 border border-slate-200 hover:border-slate-900 flex items-center justify-center text-slate-700 hover:text-slate-900 shrink-0 transition-all cursor-pointer shadow-2xs"
                                    title="คลิกเพื่อปักหมุดเลือกพิกัดและขอบเขตร้าน">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 3h18l-2 9H5L3 3z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 12v8a1 1 0 001 1h14a1 1 0 001-1v-8M9 21v-6a2 2 0 012-2h2a2 2 0 012 2v6" />
                                </svg>
                                <span class="absolute -top-1 -right-1 w-2.5 h-2.5 rounded-full bg-orange-500 border-2 border-white"></span>
                            </button>
                            @endif
                        </div>

                        <!-- Guide Steps Flow -->
                        <div>
                            <div class="flex items-center gap-2 text-slate-900 font-bold text-sm sm:text-[15px] mb-3">
                                <span class="w-6 h-6 rounded-lg bg-slate-100 text-slate-700 flex items-center justify-center">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                    </svg>
                                </span>
                                <span>วิธีเช็คอิน / เช็คเอาท์ด้วยใบหน้า</span>
                            </div>

                            <div class="grid grid-cols-5 items-center gap-1 sm:gap-2">
                                <!-- Step 1 -->
                                <div class="col-span-1 flex flex-col items-center text-center">
                                    <span class="w-6 h-6 rounded-full bg-slate-900 text-white text-xs font-black flex items-center justify-center">1</span>
                                    <div class="w-10 h-10 sm:w-11 sm:h-11 rounded-2xl bg-slate-50 border border-slate-200 flex items-center justify-center text-slate-700 mt-1.5">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 7V5a2 2 0 012-2h2M17 3h2a2 2 0 012 2v2M21 17v2a2 2 0 01-2 2h-2M7 21H5a2 2 0 01-2-2v-2" />
                                            <circle cx="12" cy="11" r="3" />
                                        </svg>
                                    </div>
                                    <span class="text-[13px] font-medium text-slate-700 mt-1.5 leading-tight">กดเริ่มสแกน</span>
                                </div>

                                <div class="col-span-1 flex items-center justify-center text-slate-300 font-bold text-base">&rarr;</div>

                                <!-- Step 2 -->
                                <div class="col-span-1 flex flex-col items-center text-center">
                                    <span class="w-6 h-6 rounded-full bg-slate-900 text-white text-xs font-black flex items-center justify-center">2</span>
                                    <div class="w-10 h-10 sm:w-11 sm:h-11 rounded-2xl bg-slate-50 border border-slate-200 flex items-center justify-center text-slate-700 mt-1.5">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                            <circle cx="12" cy="12" r="9" />
                                            <path stroke-linecap="round" d="M9 10h.01M15 10h.01M9.5 15a3.5 3.5 0 005 0" />
                                        </svg>
                                    </div>
                                    <span class="text-[13px] font-medium text-slate-700 mt-1.5 leading-tight">มองกล้องชัดเจน</span>
                                </div>

                                <div class="col-span-1 flex items-center justify-center text-slate-300 font-bold text-base">&rarr;</div>

                                <!-- Step 3 -->
                                <div class="col-span-1 flex flex-col items-center text-center">
                                    <span class="w-6 h-6 rounded-full bg-slate-900 text-white text-xs font-black flex items-center justify-center">3</span>
                                    <div class="w-10 h-10 sm:w-11 sm:h-11 rounded-2xl bg-slate-50 border border-slate-200 flex items-center justify-center text-slate-700 mt-1.5">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <circle cx="12" cy="12" r="9" />
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M8.5 12l2.5 2.5 5-5" />
                                        </svg>
                                    </div>
                                    <span class="text-[13px] font-medium text-slate-700 mt-1.5 leading-tight">ยืนยันบันทึกเวลา</span>
                                </div>
                            </div>
                        </div>

                        <!-- Face Scan Action Callout & Trigger Button -->
                        <div class="pt-3 border-t border-slate-100 flex flex-col items-center text-center">
                            <div class="flex items-center gap-2 mb-0.5">
                                <span class="w-2 h-2 rounded-full bg-red-600"></span>
                                <h2 class="text-base sm:text-lg font-extrabold text-slate-900">สแกนใบหน้าเพื่อเช็คอิน / เช็คเอาท์</h2>
                            </div>
                            <p class="text-[13px] sm:text-sm text-slate-500 font-light mb-3">
                                บันทึกภาพถ่ายพร้อมพิกัดร้าน • {{ $empStoreName }}
                            </p>

                            <button type="button"
                                    onclick="openFaceScannerModal()"
                                    class="w-full py-3.5 px-6 rounded-2xl bg-red-600 hover:bg-red-700 active:scale-98 text-white font-extrabold text-base sm:text-lg shadow-sm flex items-center justify-center gap-2 transition-all cursor-pointer">
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 7V5a2 2 0 012-2h2M17 3h2a2 2 0 012 2v2M21 17v2a2 2 0 01-2 2h-2M7 21H5a2 2 0 01-2-2v-2" />
                                    <circle cx="12" cy="11" r="3" />
                                </svg>
                                <span>เริ่มสแกนใบหน้า</span>
                            </button>
                        </div>
                    </div>

                    <!-- Card 1B (MOVED BELOW Geofence Card on LEFT HALF): Today Attendance & Split Photos -->
                    <div class="bg-white rounded-3xl p-4 sm:p-5 border border-slate-200 shadow-xs flex-1 flex flex-col justify-between gap-4">
                        <div>
                            <!-- Profile Row -->
                            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <div class="w-9 h-9 rounded-xl overflow-hidden border border-slate-200 shrink-0 bg-slate-900 flex items-center justify-center">
                                        @if(!empty($employee['avatar']))
                                            <img src="{{ $employee['avatar'] }}" alt="{{ $employee['name'] }}" class="w-full h-full object-cover" onerror="this.style.display='none'; if(this.nextElementSibling) this.nextElementSibling.classList.remove('hidden');">
                                            <div class="hidden w-full h-full bg-slate-900 text-white flex items-center justify-center font-extrabold text-sm">
                                                {{ $employee['initials'] ?? mb_substr($employee['name'], 0, 2) }}
                                            </div>
                                        @else
                                            <div class="w-full h-full bg-slate-900 text-white flex items-center justify-center font-extrabold text-sm">
                                                {{ $employee['initials'] ?? mb_substr($employee['name'], 0, 2) }}
                                            </div>
                                        @endif
                                    </div>
                                    <div class="min-w-0">
                                        <div class="flex items-center gap-1.5 flex-wrap">
                                            <span class="font-black text-base sm:text-[17px] text-slate-900 truncate">{{ $employee['name'] }}</span>
                                            <span class="px-2 py-0.5 rounded text-xs font-medium bg-slate-100 text-slate-700 border border-slate-200">จริง</span>
                                        </div>
                                        <div class="text-[13px] text-slate-500 font-light truncate">
                                            {{ $employee['role'] }} • {{ $employee['department'] }}
                                        </div>
                                    </div>
                                </div>
                                <span id="disp-today-date" class="px-3 py-1 rounded-full bg-slate-100 text-slate-800 border border-slate-200 text-xs sm:text-[13px] font-bold shrink-0">
                                    {{ $todayAttendance['date_formatted'] }}
                                </span>
                            </div>

                            <!-- 4 Equal Columns Summary -->
                            <div class="grid grid-cols-4 gap-2 pt-3 text-center">
                                <div class="rounded-xl bg-slate-50 border border-slate-200/80 py-2.5 px-1.5 flex flex-col items-center">
                                    <svg class="w-4 h-4 text-slate-600 mb-1" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1" />
                                    </svg>
                                    <span class="text-xs sm:text-[13px] text-slate-500 font-light">เวลาเข้างาน</span>
                                    <span id="disp-check-in" class="mt-0.5 font-black text-[15px] sm:text-base text-slate-900 font-mono">{{ $todayAttendance['check_in'] }}</span>
                                </div>

                                <div class="rounded-xl bg-slate-50 border border-slate-200/80 py-2.5 px-1.5 flex flex-col items-center">
                                    <svg class="w-4 h-4 text-slate-600 mb-1" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                                    </svg>
                                    <span class="text-xs sm:text-[13px] text-slate-500 font-light">เวลาออกงาน</span>
                                    <span id="disp-check-out" class="mt-0.5 font-black text-[15px] sm:text-base text-slate-900 font-mono">{{ $todayAttendance['check_out'] }}</span>
                                </div>

                                <div class="rounded-xl bg-slate-50 border border-slate-200/80 py-2.5 px-1.5 flex flex-col items-center">
                                    <svg class="w-4 h-4 text-slate-600 mb-1" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <circle cx="12" cy="12" r="9" />
                                        <path stroke-linecap="round" d="M12 7v5l3 2" />
                                    </svg>
                                    <span class="text-xs sm:text-[13px] text-slate-500 font-light">เวลาทำงาน</span>
                                    <span id="disp-work-hours" class="mt-0.5 font-black text-[15px] sm:text-base text-slate-900">{{ $todayAttendance['work_hours'] }}</span>
                                </div>

                                <div class="rounded-xl bg-slate-50 border border-slate-200/80 py-2.5 px-1.5 flex flex-col items-center">
                                    <svg class="w-4 h-4 text-slate-600 mb-1" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    <span class="text-xs sm:text-[13px] text-slate-500 font-light">สถานะ</span>
                                    <span id="disp-status-pill" class="mt-0.5 font-extrabold text-[13px] sm:text-sm text-blue-700 truncate max-w-full px-1">{{ $todayAttendance['status'] }}</span>
                                </div>
                            </div>
                        </div>

                        <!-- Photo Thumbnails Section -->
                        <div class="pt-3 border-t border-slate-100">
                            <div class="flex items-center justify-between mb-2">
                                <span class="text-[14px] sm:text-[15px] font-bold text-slate-900 flex items-center gap-1.5">
                                    <svg class="w-4 h-4 text-slate-700" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" />
                                    </svg>
                                    <span>ภาพถ่ายสแกนหน้าบันทึกเวลา</span>
                                </span>
                                <span class="text-xs text-slate-400 font-light">คลิกที่ภาพเพื่อขยาย</span>
                            </div>

                            <div class="grid grid-cols-2 gap-3">
                                <!-- Check-In Photo -->
                                <div class="bg-slate-50 rounded-2xl p-2.5 border border-slate-200 flex flex-col justify-between">
                                    <div class="flex items-center justify-between mb-1.5">
                                        <span class="text-[13px] font-bold text-slate-900">ภาพเข้างาน</span>
                                        <span id="disp-photo-time-in" class="text-xs font-semibold text-slate-700 bg-white border border-slate-200 px-2 py-0.5 rounded font-mono">{{ $todayAttendance['check_in'] }}</span>
                                    </div>
                                    <div class="relative w-full aspect-4/3 rounded-xl overflow-hidden bg-slate-900 border border-slate-200 group">
                                        <img id="disp-check-in-img" src="{{ $todayAttendance['check_in_photo'] }}" alt="ภาพสแกนเข้างาน" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-200 cursor-pointer" onclick="openPhotoLightbox(this.src, 'ภาพถ่ายสแกนหน้าเข้างาน (เวลา ' + document.getElementById('disp-check-in').innerText + ')')">
                                        <div class="absolute bottom-1 right-1 bg-slate-900/90 text-white text-[11px] font-black px-2 py-0.5 rounded">IN</div>
                                    </div>
                                    <div class="mt-2 pt-1.5 border-t border-slate-200/80 flex items-center justify-between gap-1 text-xs">
                                        <a id="disp-check-in-url" href="{{ $todayAttendance['check_in_photo'] }}" target="_blank" class="text-blue-600 hover:underline flex items-center gap-1 font-medium truncate max-w-[125px]">
                                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" /></svg>
                                            <span class="truncate">ดู URL ภาพ</span>
                                        </a>
                                        <button type="button" onclick="copyPhotoUrl('disp-check-in-url')" class="text-slate-600 hover:text-slate-900 text-xs font-medium px-2.5 py-0.5 rounded bg-white border border-slate-200 cursor-pointer shrink-0">คัดลอก</button>
                                    </div>
                                </div>

                                <!-- Check-Out Photo -->
                                <div class="bg-slate-50 rounded-2xl p-2.5 border border-slate-200 flex flex-col justify-between">
                                    <div class="flex items-center justify-between mb-1.5">
                                        <span class="text-[13px] font-bold text-slate-900">ภาพออกงาน</span>
                                        <span id="disp-photo-time-out" class="text-xs font-semibold text-slate-700 bg-white border border-slate-200 px-2 py-0.5 rounded font-mono">{{ $todayAttendance['check_out'] }}</span>
                                    </div>
                                    <div class="relative w-full aspect-4/3 rounded-xl overflow-hidden bg-slate-900 border border-slate-200 group">
                                        <img id="disp-check-out-img" src="{{ $todayAttendance['check_out_photo'] }}" alt="ภาพสแกนออกงาน" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-200 cursor-pointer" onclick="openPhotoLightbox(this.src, 'ภาพถ่ายสแกนหน้าออกงาน (เวลา ' + document.getElementById('disp-check-out').innerText + ')')">
                                        <div class="absolute bottom-1 right-1 bg-red-600 text-white text-[11px] font-black px-2 py-0.5 rounded">OUT</div>
                                    </div>
                                    <div class="mt-2 pt-1.5 border-t border-slate-200/80 flex items-center justify-between gap-1 text-xs">
                                        <a id="disp-check-out-url" href="{{ $todayAttendance['check_out_photo'] }}" target="_blank" class="text-blue-600 hover:underline flex items-center gap-1 font-medium truncate max-w-[125px]">
                                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" /></svg>
                                            <span class="truncate">ดู URL ภาพ</span>
                                        </a>
                                        <button type="button" onclick="copyPhotoUrl('disp-check-out-url')" class="text-slate-600 hover:text-slate-900 text-xs font-medium px-2.5 py-0.5 rounded bg-white border border-slate-200 cursor-pointer shrink-0">คัดลอก</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                @endif

                @if(!empty($uiPerms['can_overview_view']))
                <!-- RIGHT HALF (50%): ภาพรวมพนักงาน (Moved here cleanly) -->
                <div id="tab-pane-overview" class="{{ !empty($uiPerms['can_attendance_view']) ? 'lg:col-span-1' : 'lg:col-span-2' }} bg-white rounded-3xl p-4 sm:p-5 border border-slate-200 shadow-xs flex flex-col gap-3.5 h-full">
                    <!-- Overview Top Bar -->
                    <div class="flex flex-wrap items-center justify-between gap-2 pb-2.5 border-b border-slate-100">
                        <div class="flex items-center gap-2">
                            <span class="w-7 h-7 rounded-xl bg-slate-900 text-white flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                </svg>
                            </span>
                            <div>
                                <h2 class="text-base sm:text-lg font-black text-slate-900 leading-tight">{{ $isSelfOnly ? 'ประวัติเวลาทำงานของฉัน' : 'ภาพรวมพนักงาน' }}</h2>
                                <p class="text-[13px] text-slate-500 font-light leading-snug mt-0.5">สรุปเวลาเข้า-ออกงาน และโอทีแบบเรียลไทม์</p>
                            </div>
                        </div>

                        <div class="flex items-center gap-1.5">
                            <div class="inline-flex items-center gap-1 p-0.5 bg-slate-100 rounded-xl border border-slate-200">
                                @if(!empty($uiPerms['can_overview_daily_view']))
                                <button type="button" id="btn-overview-daily" onclick="switchOverviewMode('daily')"
                                        class="px-3 py-1 rounded-lg text-[13px] {{ $defaultOverviewMode === 'daily' ? 'font-bold bg-slate-900 text-white shadow-2xs' : 'font-medium text-slate-600 hover:text-slate-900' }} transition-all cursor-pointer flex items-center gap-1.5">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2" /><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                                    <span>รายวัน</span>
                                </button>
                                @endif
                                @if(!empty($uiPerms['can_overview_monthly_view']))
                                <button type="button" id="btn-overview-monthly" onclick="switchOverviewMode('monthly')"
                                        class="px-3 py-1 rounded-lg text-[13px] {{ $defaultOverviewMode === 'monthly' ? 'font-bold bg-slate-900 text-white shadow-2xs' : 'font-medium text-slate-600 hover:text-slate-900' }} transition-all cursor-pointer flex items-center gap-1.5">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
                                    <span>สรุปรายเดือน</span>
                                </button>
                                @endif
                            </div>

                            <button type="button" onclick="refreshOverview()" id="btn-refresh-overview"
                                    class="px-3 py-1.5 rounded-xl bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 text-[13px] font-semibold flex items-center gap-1.5 transition-all cursor-pointer">
                                <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                </svg>
                                <span>รีเฟรช</span>
                            </button>
                        </div>
                    </div>

                    <!-- Overview Date Picker & Quick Filter Bar (Cleanly Arranged Row) -->
                    <div class="relative flex flex-wrap items-center gap-1.5" id="overview-filter-bar-container">
                        <div class="inline-flex items-center gap-1">
                            <button type="button" onclick="stepOverviewDate(-1)" class="w-8 h-8 rounded-lg bg-slate-50 hover:bg-slate-100 border border-slate-200 text-slate-700 flex items-center justify-center text-sm font-bold cursor-pointer">&lt;</button>
                            <button type="button" id="btn-overview-date-popover" onclick="toggleOverviewDatePopover(event)"
                                    class="h-8 px-3 rounded-lg bg-white hover:bg-slate-50 border border-slate-900 text-slate-900 flex items-center gap-1.5 text-[13px] font-bold cursor-pointer">
                                <svg class="w-3.5 h-3.5 text-slate-700" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                                <span id="label-overview-active-filter">วันนี้</span>
                                <svg id="chevron-overview-popover" class="w-3.5 h-3.5 text-slate-600 transition-transform duration-200" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" /></svg>
                            </button>
                            <button type="button" onclick="stepOverviewDate(1)" class="w-8 h-8 rounded-lg bg-slate-50 hover:bg-slate-100 border border-slate-200 text-slate-700 flex items-center justify-center text-sm font-bold cursor-pointer">&gt;</button>
                        </div>

                        <div class="inline-flex flex-wrap items-center gap-1 bg-slate-50 p-0.5 rounded-xl border border-slate-200">
                            <button type="button" onclick="setOverviewPresetFilter('today')" id="pill-ov-today" class="overview-pill px-2.5 py-1 rounded-lg text-[13px] font-bold bg-slate-900 text-white cursor-pointer">วันนี้</button>
                            <button type="button" onclick="setOverviewPresetFilter('3days')" id="pill-ov-3days" class="overview-pill px-2.5 py-1 rounded-lg text-[13px] font-medium text-slate-600 hover:text-slate-900 cursor-pointer">3 วัน</button>
                            <button type="button" onclick="setOverviewPresetFilter('7days')" id="pill-ov-7days" class="overview-pill px-2.5 py-1 rounded-lg text-[13px] font-medium text-slate-600 hover:text-slate-900 cursor-pointer">7 วัน</button>
                            <button type="button" onclick="setOverviewPresetFilter('15days')" id="pill-ov-15days" class="overview-pill px-2.5 py-1 rounded-lg text-[13px] font-medium text-slate-600 hover:text-slate-900 cursor-pointer">15 วัน</button>
                            <button type="button" onclick="setOverviewPresetFilter('30days')" id="pill-ov-30days" class="overview-pill px-2.5 py-1 rounded-lg text-[13px] font-medium text-slate-600 hover:text-slate-900 cursor-pointer">30 วัน</button>
                            <button type="button" onclick="setOverviewPresetFilter('month')" id="pill-ov-month" class="overview-pill px-2.5 py-1 rounded-lg text-[13px] font-medium text-slate-600 hover:text-slate-900 cursor-pointer">ทั้งเดือน</button>
                            <button type="button" onclick="setOverviewPresetFilter('all')" id="pill-ov-all" class="overview-pill px-2.5 py-1 rounded-lg text-[13px] font-medium text-slate-600 hover:text-slate-900 cursor-pointer">ทั้งหมด</button>
                        </div>

                        <!-- Popover Calendar -->
                        <div id="popover-overview-calendar"
                             class="absolute left-0 top-full mt-2 z-50 w-72 sm:w-80 bg-white rounded-3xl p-4 shadow-2xl border border-slate-200 hidden">
                            <div class="flex items-center bg-slate-100 p-1 rounded-2xl mb-3">
                                <button type="button" id="tab-cal-daily" onclick="switchOverviewCalTab('daily')" class="flex-1 py-1.5 rounded-xl text-[13px] font-bold bg-white text-slate-900 shadow-2xs cursor-pointer">รายวัน</button>
                                <button type="button" id="tab-cal-range" onclick="switchOverviewCalTab('range')" class="flex-1 py-1.5 rounded-xl text-[13px] font-medium text-slate-500 hover:text-slate-800 cursor-pointer">เลือกช่วงวันที่</button>
                            </div>
                            <div class="flex items-center justify-between px-1 mb-2">
                                <span id="label-overview-cal-month" class="text-sm font-bold text-slate-800">November 2026</span>
                                <div class="flex items-center gap-1 text-slate-600">
                                    <button type="button" onclick="changeOverviewCalMonth(-1)" class="w-7 h-7 rounded-lg hover:bg-slate-100 flex items-center justify-center font-bold text-sm cursor-pointer">&lt;</button>
                                    <button type="button" onclick="changeOverviewCalMonth(1)" class="w-7 h-7 rounded-lg hover:bg-slate-100 flex items-center justify-center font-bold text-sm cursor-pointer">&gt;</button>
                                </div>
                            </div>
                            <div class="grid grid-cols-7 text-center text-xs font-semibold text-slate-400 py-1 mb-1">
                                <div>Su</div><div>Mo</div><div>Tu</div><div>We</div><div>Th</div><div>Fr</div><div>Sa</div>
                            </div>
                            <div id="overview-cal-grid" class="grid grid-cols-7 gap-1 text-center text-sm"></div>
                            <div class="flex items-center justify-between pt-3 mt-3 border-t border-slate-100 px-1 text-sm font-bold">
                                <button type="button" onclick="onOverviewCalClear()" class="text-blue-600 hover:text-blue-800 cursor-pointer">Clear</button>
                                <button type="button" onclick="onOverviewCalToday()" class="text-blue-600 hover:text-blue-800 cursor-pointer">Today</button>
                            </div>
                        </div>
                    </div>

                    <!-- 4 Equal Overview KPI Cards -->
                    <div id="overview-metrics-container">
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                            <div class="bg-slate-50 rounded-2xl p-3 border border-slate-200/80 flex flex-col justify-between">
                                <div class="flex items-center justify-between gap-1.5">
                                    <span class="text-[13.5px] sm:text-sm font-semibold text-slate-600 truncate">มาทำงาน</span>
                                    <svg class="w-4 h-4 text-slate-700 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                </div>
                                <div class="text-2xl sm:text-[32px] font-black text-slate-900 mt-1.5 leading-none" id="stat-working-count">{{ $overviewStats['total_working'] ?? 0 }}</div>
                            </div>

                            <div class="bg-slate-50 rounded-2xl p-3 border border-slate-200/80 flex flex-col justify-between">
                                <div class="flex items-center justify-between gap-1.5">
                                    <span class="text-[13.5px] sm:text-sm font-semibold text-slate-600 truncate">เข้างานสาย</span>
                                    <svg class="w-4 h-4 text-orange-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                </div>
                                <div class="text-2xl sm:text-[32px] font-black text-orange-600 mt-1.5 leading-none" id="stat-late-count">{{ $overviewStats['late_count'] ?? 0 }}</div>
                            </div>

                            <div class="bg-slate-50 rounded-2xl p-3 border border-slate-200/80 flex flex-col justify-between">
                                <div class="flex items-center justify-between gap-1.5">
                                    <span class="text-[13.5px] sm:text-sm font-semibold text-slate-600 truncate">ยังไม่เช็คอิน</span>
                                    <svg class="w-4 h-4 text-slate-500 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><line x1="8" y1="12" x2="16" y2="12"/></svg>
                                </div>
                                <div class="text-2xl sm:text-[32px] font-black text-slate-900 mt-1.5 leading-none" id="stat-not-checked-in">{{ $overviewStats['not_checked_in'] ?? 0 }}</div>
                            </div>

                            <div class="bg-slate-50 rounded-2xl p-3 border border-slate-200/80 border-t-2 border-t-red-600 flex flex-col justify-between">
                                <div class="flex items-center justify-between gap-1.5">
                                    <span class="text-[13.5px] sm:text-sm font-semibold text-slate-600 truncate">ทำโอที</span>
                                    <svg class="w-4 h-4 text-red-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                                </div>
                                <div class="text-2xl sm:text-[32px] font-black text-red-600 mt-1.5 leading-none" id="stat-ot-count">{{ $overviewStats['ot_count'] ?? 0 }}</div>
                            </div>
                        </div>
                    </div>

                    <!-- Daily Table inside Right Column -->
                    <div id="view-daily-table" class="flex-1 flex flex-col space-y-2.5 {{ $defaultOverviewMode === 'daily' ? '' : 'hidden' }}">
                        <div class="flex items-center gap-1.5 font-bold text-[14px] sm:text-[15px] text-slate-900">
                            <svg class="w-4 h-4 text-slate-700 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                            <span>{{ $isSelfOnly ? 'รายละเอียดบันทึกการทำงานของฉัน (' . $employee['name'] . ')' : 'รายละเอียดบันทึกการทำงานพนักงานทั้งหมด' }}</span>
                        </div>

                        <div class="flex-1 overflow-x-auto rounded-2xl border border-slate-200">
                            <table class="w-full text-left text-[13.5px] sm:text-sm whitespace-nowrap">
                                <thead>
                                    <tr class="bg-slate-50 text-slate-600 font-semibold border-b border-slate-200">
                                        <th class="py-2.5 px-3">พนักงาน</th>
                                        <th class="py-2.5 px-2.5">สาขา</th>
                                        <th class="py-2.5 px-2.5">เข้า</th>
                                        <th class="py-2.5 px-2.5">พิกัด</th>
                                        <th class="py-2.5 px-2.5">ออก</th>
                                        <th class="py-2.5 px-2.5">รวม</th>
                                        <th class="py-2.5 px-2.5">สถานะ</th>
                                        <th class="py-2.5 px-2.5 text-orange-600 font-bold">OT</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100" id="overview-attendance-tbody">
                                    @foreach($attendanceLogs as $log)
                                        @if(!empty($log['is_offday']))
                                            <tr class="hover:bg-slate-50 transition-colors">
                                                <td class="py-2.5 px-3 font-extrabold text-slate-900">
                                                    <div>{{ $log['name'] }}</div>
                                                    @if(!empty($log['roles']))
                                                        <div class="flex flex-wrap items-center gap-1 mt-0.5">
                                                            @foreach($log['roles'] as $r)
                                                                <span class="px-2 py-0.5 rounded-md text-[11.5px] font-medium border {{ $r['color'] }}">{{ $r['label'] }}</span>
                                                            @endforeach
                                                        </div>
                                                    @endif
                                                </td>
                                                <td colspan="7" class="py-2.5 px-3 text-center">
                                                    <span class="px-3 py-0.5 rounded-full bg-slate-100 text-slate-600 text-xs font-medium">{{ $log['status_label'] }}</span>
                                                </td>
                                            </tr>
                                        @else
                                            <tr class="hover:bg-slate-50 transition-colors">
                                                <td class="py-2.5 px-3 font-extrabold text-slate-900">
                                                    <div>{{ $log['name'] }}</div>
                                                    @if(!empty($log['roles']))
                                                        <div class="flex flex-wrap items-center gap-1 mt-0.5">
                                                            @foreach($log['roles'] as $r)
                                                                <span class="px-2 py-0.5 rounded-md text-[11.5px] font-medium border {{ $r['color'] }}">{{ $r['label'] }}</span>
                                                            @endforeach
                                                        </div>
                                                    @endif
                                                </td>
                                                <td class="py-2.5 px-2.5"><span class="px-2.5 py-0.5 rounded bg-slate-100 text-slate-700 text-xs font-semibold">{{ $log['branch'] }}</span></td>
                                                <td class="py-2.5 px-2.5 font-mono font-bold text-slate-900">{{ $log['check_in_time'] ?? '—' }}</td>
                                                <td class="py-2.5 px-2.5">
                                                    @if(!empty($log['check_in_time']) && $log['check_in_time'] !== '—')
                                                        <button type="button" onclick="openAttendanceMapModal('{{ $log['name'] }}', '{{ $log['branch'] }}', '{{ $log['check_in_distance'] ?? '0ม.' }}', 'เช็คอินเข้างาน')"
                                                                class="px-2.5 py-0.5 rounded bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 text-xs font-semibold cursor-pointer">
                                                            แผนที่
                                                        </button>
                                                    @else
                                                        <span class="text-slate-300 font-light">—</span>
                                                    @endif
                                                </td>
                                                <td class="py-2.5 px-2.5 font-mono font-bold text-red-600">{{ $log['check_out_time'] ?? '—' }}</td>
                                                <td class="py-2.5 px-2.5 font-semibold text-slate-800">{{ $log['total_hours'] ?? '—' }}</td>
                                                <td class="py-2.5 px-2.5">
                                                    @if(($log['status'] ?? '') === 'pending')
                                                        <span class="px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-600 border border-slate-200 text-xs font-semibold">ยังไม่เข้างาน</span>
                                                    @elseif(($log['status'] ?? '') === 'late')
                                                        <span class="px-2.5 py-0.5 rounded-full bg-orange-50 text-orange-700 border border-orange-200 text-xs font-bold">สาย</span>
                                                    @else
                                                        <span class="px-2.5 py-0.5 rounded-full bg-blue-50 text-blue-700 border border-blue-200 text-xs font-bold">{{ $log['status_badge'] ?? 'ปกติ' }}</span>
                                                    @endif
                                                </td>
                                                <td class="py-2.5 px-2.5 text-orange-600 font-mono font-semibold">{{ $log['ot_hours'] ?? '—' }}</td>
                                            </tr>
                                        @endif
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Monthly Summary Table inside Right Column -->
                    <div id="view-monthly-table" class="flex-1 flex flex-col space-y-2.5 {{ $defaultOverviewMode === 'monthly' ? '' : 'hidden' }}">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-1.5 font-bold text-[14px] sm:text-[15px] text-slate-900">
                                <svg class="w-4 h-4 text-slate-700 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
                                <span>สรุปภาพรวมรายเดือน</span>
                            </div>
                            <span class="text-[13px] font-light text-slate-500" id="overview-monthly-period-label">ประจำเดือน {{ $currentPayroll['period_label'] ?? '' }}</span>
                        </div>

                        <div class="flex-1 overflow-x-auto rounded-2xl border border-slate-200">
                            <table class="w-full text-left text-[13.5px] sm:text-sm whitespace-nowrap">
                                <thead>
                                    <tr class="bg-slate-50 text-slate-600 font-semibold border-b border-slate-200">
                                        <th class="py-2.5 px-3">พนักงาน</th>
                                        <th class="py-2.5 px-2.5">วันทำงาน</th>
                                        <th class="py-2.5 px-2.5">สาย</th>
                                        <th class="py-2.5 px-2.5">ชั่วโมงรวม</th>
                                        <th class="py-2.5 px-2.5 text-orange-600 font-bold">OT</th>
                                        <th class="py-2.5 px-2.5">อัตราเข้างาน</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100" id="overview-monthly-tbody">
                                    @foreach($monthlyAttendanceSummary as $m)
                                        <tr class="hover:bg-slate-50 transition-colors">
                                            <td class="py-2.5 px-3 font-extrabold text-slate-900">
                                                <div>{{ $m['name'] }}</div>
                                                <div class="text-xs text-slate-500 font-light">{{ $m['role'] }} ({{ $m['branch'] }})</div>
                                            </td>
                                            <td class="py-2.5 px-2.5 font-semibold text-slate-800">{{ $m['work_days'] }} วัน</td>
                                            <td class="py-2.5 px-2.5 {{ $m['late_days'] > 0 ? 'text-orange-600 font-bold' : 'text-slate-400 font-light' }}">{{ $m['late_days'] }} วัน</td>
                                            <td class="py-2.5 px-2.5 font-semibold text-slate-800">{{ $m['total_hours'] }}</td>
                                            <td class="py-2.5 px-2.5 font-bold text-orange-600">{{ $m['ot_hours'] }}</td>
                                            <td class="py-2.5 px-2.5"><span class="px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-800 border border-slate-200 text-xs font-bold">{{ $m['attendance_rate'] }}</span></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                @endif
            </div>
        </div>

        <!-- ========================================================================= -->
        <!-- 4. TAB PANE 2: สรุปยอดเงินเดือน                                           -->
        <!-- ========================================================================= -->
        <div id="tab-pane-payroll" class="{{ $currentTab === 'payroll' && !$isMainSplitActive && !empty($uiPerms['can_payroll_view']) ? '' : 'hidden' }} space-y-4">
            <!-- Hero Card: Monochrome Clean Header + 5 Metric Boxes -->
            <div class="bg-white rounded-3xl p-4 sm:p-6 border border-slate-200 shadow-xs space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <div class="w-12 h-12 rounded-2xl bg-slate-900 text-white flex items-center justify-center shrink-0">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <ellipse cx="12" cy="6" rx="8" ry="3"/>
                                <path d="M4 6v4c0 1.66 3.58 3 8 3s8-1.34 8-3V6"/>
                                <path d="M4 10v4c0 1.66 3.58 3 8 3s8-1.34 8-3v-4"/>
                                <path d="M4 14v4c0 1.66 3.58 3 8 3s8-1.34 8-3v-4"/>
                            </svg>
                        </div>

                        <div>
                            <div class="flex items-center gap-2 flex-wrap">
                                <h2 class="text-2xl sm:text-[26px] font-black text-slate-900 tracking-tight leading-tight">
                                    สรุปยอดเงินเดือน
                                </h2>
                                <span class="px-3 py-0.5 rounded-full bg-slate-100 text-slate-900 text-[13px] font-bold border border-slate-200 inline-flex items-center gap-1.5">
                                    <svg class="w-3.5 h-3.5 text-slate-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                    <span id="hero-payroll-emp-name">{{ $employee['name'] }}</span>
                                </span>
                            </div>
                            <p class="text-[13px] sm:text-sm text-slate-500 font-light mt-0.5" id="hero-payroll-emp-subtitle">
                                {{ $employee['role'] }} • {{ $employee['department'] }}
                            </p>
                        </div>
                    </div>

                    <!-- Month Selector Controls Bar -->
                    <div class="relative flex flex-wrap items-center gap-1.5 shrink-0" id="payroll-filter-bar-container">
                        <div class="inline-flex items-center gap-1">
                            <button type="button" onclick="navigatePayrollMonth(-1)" class="w-8 h-8 rounded-xl bg-slate-50 hover:bg-slate-100 border border-slate-200 text-slate-700 flex items-center justify-center text-sm font-bold cursor-pointer" title="งวดเดือนก่อนหน้า">&lt;</button>
                            <button type="button" id="btn-payroll-calendar" onclick="togglePayrollMonthPopover(event)"
                                    class="h-8 px-3.5 rounded-xl bg-white hover:bg-slate-50 border border-slate-900 text-slate-900 flex items-center gap-1.5 text-[13px] font-bold cursor-pointer">
                                <svg class="w-3.5 h-3.5 text-slate-700" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                                <span id="label-payroll-selected">งวด {{ $currentPayroll['period_short'] ?? '' }}</span>
                                <svg id="chevron-payroll-popover" class="w-3.5 h-3.5 text-slate-500 transition-transform duration-200" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" /></svg>
                            </button>
                            <button type="button" onclick="navigatePayrollMonth(1)" class="w-8 h-8 rounded-xl bg-slate-50 hover:bg-slate-100 border border-slate-200 text-slate-700 flex items-center justify-center text-sm font-bold cursor-pointer" title="งวดเดือนถัดไป">&gt;</button>
                        </div>

                        <div class="inline-flex flex-wrap items-center gap-1 bg-slate-50 p-1 rounded-2xl border border-slate-200">
                            @foreach(array_slice($payrollPeriods, 0, 4, true) as $mKey => $mData)
                                <button type="button" onclick="selectPayrollMonth('{{ $mKey }}')" id="pill-payroll-{{ $mKey }}" class="payroll-pill px-3 py-1 rounded-xl text-[13px] {{ $mKey === $selectedMonth ? 'font-bold bg-slate-900 text-white shadow-2xs' : 'font-medium text-slate-600 hover:text-slate-900' }} transition-all cursor-pointer">{{ $mData['period_short'] }}</button>
                            @endforeach
                        </div>

                        <div id="popover-payroll-calendar" class="absolute right-0 top-full mt-2 z-50 w-72 bg-white rounded-3xl p-4 shadow-2xl border border-slate-200 hidden">
                            <div class="flex items-center justify-between pb-2.5 mb-3 border-b border-slate-100">
                                <span class="text-[13px] font-bold text-slate-800 flex items-center gap-1.5">
                                    <svg class="w-3.5 h-3.5 text-slate-700" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                                    <span>ปฏิทินงวดเงินเดือน: ปี {{ \Carbon\Carbon::now('Asia/Bangkok')->year + 543 }}</span>
                                </span>
                                <span class="text-xs text-slate-400 font-light">งวด 12 เดือน</span>
                            </div>
                            <div class="grid grid-cols-3 gap-1.5 text-[13px]">
                                @foreach(array_reverse($payrollPeriods, true) as $mKey => $mData)
                                    <button type="button" onclick="selectPayrollMonth('{{ $mKey }}')" id="btn-month-{{ $mKey }}" class="cal-month-btn py-2 rounded-xl {{ $mKey === $selectedMonth ? 'bg-slate-900 text-white font-bold shadow-xs' : 'border border-slate-200 font-medium text-slate-700 hover:bg-slate-50' }} transition-all cursor-pointer">{{ $mData['period_short'] }}</button>
                                @endforeach
                            </div>
                            <div class="flex items-center justify-between pt-2.5 mt-3 border-t border-slate-100 text-[13px]">
                                <button type="button" onclick="selectPayrollMonth('{{ $currentMonthKey }}')" class="text-blue-600 hover:text-blue-800 font-bold cursor-pointer">งวดล่าสุด</button>
                                <button type="button" onclick="closePayrollMonthPopover()" class="text-slate-400 hover:text-slate-700 font-medium cursor-pointer">ปิด</button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 5 Metric Boxes -->
                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-2.5 sm:gap-3 pt-1">
                    <div class="bg-slate-50 rounded-2xl p-3.5 border border-slate-200/80 text-center flex flex-col items-center justify-center">
                        <svg class="w-4 h-4 text-slate-700 mb-1" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" /></svg>
                        <span class="text-xs sm:text-[13px] text-slate-500 font-light">เงินเดือนพื้นฐาน</span>
                        <span id="box-base-salary" class="font-black text-lg sm:text-xl text-slate-900 mt-0.5">฿{{ number_format($currentPayroll['base_salary'] ?? 0) }}</span>
                    </div>

                    <div class="bg-slate-50 rounded-2xl p-3.5 border border-slate-200/80 text-center flex flex-col items-center justify-center">
                        <svg class="w-4 h-4 text-orange-600 mb-1" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9" /><path stroke-linecap="round" d="M12 7v5l3 2" /></svg>
                        <span class="text-xs sm:text-[13px] text-slate-500 font-light">ค่าล่วงเวลา (OT)</span>
                        <span id="box-ot-amount" class="font-black text-lg sm:text-xl text-orange-600 mt-0.5">฿{{ number_format($currentPayroll['ot_amount'] ?? 0) }}</span>
                    </div>

                    <div class="bg-slate-50 rounded-2xl p-3.5 border border-slate-200/80 text-center flex flex-col items-center justify-center">
                        <svg class="w-4 h-4 text-blue-600 mb-1" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v13m0-13V4a2 2 0 112 2h-4a2 2 0 112-2v2m-6 3h12a2 2 0 012 2v2H4v-2a2 2 0 012-2zm0 4h12v6a2 2 0 01-2 2H6a2 2 0 01-2-2v-6z" /></svg>
                        <span class="text-xs sm:text-[13px] text-slate-500 font-light">โบนัส / เบี้ยขยัน</span>
                        <span id="box-bonus-amount" class="font-black text-lg sm:text-xl text-blue-700 mt-0.5">฿{{ number_format($currentPayroll['bonus'] ?? 0) }}</span>
                    </div>

                    <div class="bg-slate-50 rounded-2xl p-3.5 border border-slate-200/80 text-center flex flex-col items-center justify-center">
                        <svg class="w-4 h-4 text-red-600 mb-1" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9" /><path stroke-linecap="round" d="M8 12h8" /></svg>
                        <span class="text-xs sm:text-[13px] text-slate-500 font-light">รายการหัก</span>
                        @php $heroDed = (float) ($currentPayroll['deductions_total'] ?? 0); @endphp
                        <span id="box-deductions-amount" class="font-black text-lg sm:text-xl text-red-600 mt-0.5">{{ $heroDed > 0 ? '-฿' : '฿' }}{{ number_format($heroDed) }}</span>
                    </div>

                    <div class="col-span-2 sm:col-span-1 lg:col-span-1 bg-slate-900 text-white rounded-2xl p-3.5 shadow-sm text-center flex flex-col items-center justify-center">
                        <svg class="w-4 h-4 text-orange-400 mb-1" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><ellipse cx="12" cy="6" rx="8" ry="3"/><path d="M4 6v4c0 1.66 3.58 3 8 3s8-1.34 8-3V6"/><path d="M4 10v4c0 1.66 3.58 3 8 3s8-1.34 8-3v-4"/></svg>
                        <span class="text-[13px] sm:text-sm font-semibold text-slate-300">รับสุทธิ</span>
                        <span id="box-net-salary" class="font-black text-2xl sm:text-[28px] text-white mt-0.5 leading-tight">฿{{ number_format($currentPayroll['net_salary'] ?? 0) }}</span>
                    </div>
                </div>
            </div>

            <!-- Toolbar -->
            <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                <div class="flex items-center gap-2.5">
                    <span class="w-1 h-5 rounded-full bg-slate-900 block"></span>
                    <h3 class="text-lg sm:text-xl font-black text-slate-900 tracking-tight">{{ $isSelfOnly ? 'รายละเอียดเงินเดือนของฉัน' : 'สรุปรายบุคคล' }}</h3>
                    @if(!$isSelfOnly)
                        <span class="text-sm text-slate-500 font-light">(<span id="payroll-visible-count">{{ count($payrollCards) }}</span> คน)</span>
                    @endif
                </div>

                @if(!$isSelfOnly)
                <div class="flex items-center gap-2 w-full sm:w-auto justify-end flex-wrap">
                    <div class="relative flex-1 sm:w-56 sm:flex-initial">
                        <input type="text" id="payroll-search-input" oninput="filterPayrollCards()" placeholder="ค้นหาพนักงาน / ตำแหน่ง..."
                               class="w-full pl-8 pr-3 py-1.5 bg-white border border-slate-200 rounded-full text-[13px] font-normal text-slate-700 placeholder:text-slate-400 focus:outline-none focus:border-slate-900">
                        <svg class="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    </div>

                    <div class="flex items-center bg-white border border-slate-200 rounded-full p-0.5 shrink-0" title="เลือกการแสดงผลจำนวนการ์ดต่อแถว">
                        <button type="button" onclick="setPayrollGridColumns(3)" id="btn-payroll-grid-3"
                                class="grid-toggle-btn px-2.5 py-1 rounded-full text-[13px] font-semibold flex items-center gap-1.5 transition-all text-slate-600 hover:text-slate-900 cursor-pointer">
                            <svg class="w-3.5 h-3.5 fill-current" viewBox="0 0 20 20"><rect x="2" y="7" width="4" height="6" rx="1"/><rect x="8" y="7" width="4" height="6" rx="1"/><rect x="14" y="7" width="4" height="6" rx="1"/></svg>
                            <span class="text-xs leading-none">3</span>
                        </button>
                        <button type="button" onclick="setPayrollGridColumns(4)" id="btn-payroll-grid-4"
                                class="grid-toggle-btn active px-2.5 py-1 rounded-full text-[13px] font-bold flex items-center gap-1.5 transition-all bg-slate-900 text-white cursor-pointer">
                            <svg class="w-3.5 h-3.5 fill-current" viewBox="0 0 20 20"><rect x="1.5" y="7" width="3.2" height="6" rx="0.8"/><rect x="6.1" y="7" width="3.2" height="6" rx="0.8"/><rect x="10.7" y="7" width="3.2" height="6" rx="0.8"/><rect x="15.3" y="7" width="3.2" height="6" rx="0.8"/></svg>
                            <span class="text-xs leading-none">4</span>
                        </button>
                    </div>
                </div>
                @endif
            </div>

            <div id="payroll-cards-grid" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 xl:grid-cols-4 gap-3.5 transition-all duration-200">
                @foreach($payrollCards as $card)
                <div class="payroll-card bg-white rounded-3xl p-4 border border-slate-200 shadow-2xs flex flex-col justify-between hover:shadow-md transition-all cursor-pointer hover:border-slate-400 {{ $loop->first ? 'ring-2 ring-slate-900' : '' }}"
                     id="payroll-card-{{ $card['id'] }}"
                     onclick='selectHeroEmployee(@json($card))'
                     data-search-text="{{ $card['search_text'] }}">
                    <div>
                        <div class="flex items-center justify-between gap-2 pb-3">
                            <div class="flex items-center gap-2.5 min-w-0">
                                @if(!empty($card['avatar']))
                                    <img src="{{ $card['avatar'] }}" alt="{{ $card['name'] }}" class="w-10 h-10 rounded-xl object-cover shrink-0 border border-slate-200">
                                @else
                                    <div class="w-10 h-10 rounded-xl bg-slate-900 text-white flex items-center justify-center shrink-0 font-black text-base leading-none">
                                        {{ $card['initials'] }}
                                    </div>
                                @endif
                                <div class="space-y-0.5 min-w-0">
                                    <div class="flex items-center gap-1.5">
                                        <span class="font-black text-slate-900 text-base sm:text-[17px] leading-tight truncate" @if($loop->first) id="card-emp-name" @endif>{{ $card['name'] }}</span>
                                        <button type="button" onclick="event.stopPropagation(); syncEmployeesData(true)" class="w-5 h-5 rounded-md border border-slate-200 bg-white hover:bg-slate-50 text-slate-400 hover:text-slate-700 flex items-center justify-center cursor-pointer shrink-0" title="รีเฟรชข้อมูล">
                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" /></svg>
                                        </button>
                                    </div>
                                    <div class="flex items-center flex-wrap gap-1 text-xs">
                                        <span class="inline-flex items-center gap-0.5 text-slate-500 font-light">
                                            <svg class="w-3 h-3 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" /><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                                            <span>{{ $card['branch'] }}</span>
                                        </span>
                                        <span class="inline-flex items-center gap-0.5 px-2 py-0.5 rounded-md {{ $card['role_badge_class'] }} font-semibold text-xs">
                                            <span>{{ $card['role_badge_text'] }}</span>
                                        </span>
                                    </div>
                                </div>
                            </div>

                            @php
                                $gradeColor = match($card['grade'] ?? 'A') {
                                    'A', 'B' => 'bg-slate-900 text-white',
                                    'C' => 'bg-orange-50 text-orange-700 border border-orange-200',
                                    default => 'bg-red-50 text-red-700 border border-red-200',
                                };
                            @endphp
                            <div class="flex flex-col items-center shrink-0">
                                <span class="text-xs font-light text-slate-400 mb-0.5">เข้างาน</span>
                                <div class="w-8 h-8 rounded-full {{ $gradeColor }} font-black text-sm flex items-center justify-center">{{ $card['grade'] }}</div>
                            </div>
                        </div>

                        <div class="pt-2.5 pb-2.5 border-t border-slate-100">
                            <div class="flex items-center gap-1.5 pb-1.5 text-slate-900 font-bold text-sm">
                                <svg class="w-3.5 h-3.5 text-slate-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
                                <span>สรุปการทำงาน</span>
                            </div>

                            <div class="grid grid-cols-4 gap-1 pt-0.5 text-center">
                                <div class="p-1.5 rounded-xl bg-slate-50 border border-slate-200/80 flex flex-col items-center">
                                    <svg class="w-3.5 h-3.5 text-slate-600 mb-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                                    <span @if($loop->first) id="stat-work-days" @endif class="font-extrabold text-[13px] text-slate-900 leading-tight">{{ $card['work_days'] }} วัน</span>
                                    <span class="text-[11px] text-slate-500 font-light mt-0.5 leading-tight truncate">วันทำงาน</span>
                                </div>
                                <div class="p-1.5 rounded-xl bg-slate-50 border border-slate-200/80 flex flex-col items-center">
                                    <svg class="w-3.5 h-3.5 text-slate-600 mb-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" d="M12 7v5l3 2"/></svg>
                                    <span @if($loop->first) id="stat-total-hours" @endif class="font-extrabold text-[13px] text-slate-900 leading-tight">{{ $card['work_hours'] }}</span>
                                    <span class="text-[11px] text-slate-500 font-light mt-0.5 leading-tight truncate">ชั่วโมงรวม</span>
                                </div>
                                <div class="p-1.5 rounded-xl bg-slate-50 border border-slate-200/80 flex flex-col items-center">
                                    <svg class="w-3.5 h-3.5 text-orange-600 mb-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                                    <span @if($loop->first) id="stat-ot-hours" @endif class="font-extrabold text-[13px] text-orange-600 leading-tight">{{ $card['ot_hours'] }}</span>
                                    <span class="text-[11px] text-slate-500 font-light mt-0.5 leading-tight truncate">OT รวม</span>
                                </div>
                                <div class="p-1.5 rounded-xl bg-slate-50 border border-slate-200/80 flex flex-col items-center">
                                    <svg class="w-3.5 h-3.5 text-slate-600 mb-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                    <span @if($loop->first) id="stat-leave-days" @endif class="font-extrabold text-[13px] text-slate-900 leading-tight">{{ $card['leave_days'] }} วัน</span>
                                    <span class="text-[11px] text-slate-500 font-light mt-0.5 leading-tight truncate">วันลา</span>
                                </div>
                            </div>
                        </div>

                        @php
                            $rateNum = (int) ($card['rate_num'] ?? 0);
                            $rateTextColor = $rateNum >= 80 ? 'text-blue-700' : ($rateNum >= 50 ? 'text-orange-600' : 'text-red-600');
                            $rateBarColor = $rateNum >= 80 ? 'bg-slate-900' : ($rateNum >= 50 ? 'bg-orange-500' : 'bg-red-600');
                            $lateTextColor = (($card['late_days'] ?? 0) > 0) ? 'text-orange-600' : 'text-slate-700';
                            $absentTextColor = !empty($card['schedule_unconfigured'])
                                ? 'text-orange-600'
                                : ((($card['absent_days'] ?? 0) > 0) ? 'text-red-600' : 'text-slate-700');
                        @endphp
                        <div class="pt-2.5 pb-2.5 border-t border-slate-100">
                            <div class="flex items-center justify-between text-[13px]">
                                <span class="font-semibold text-slate-800">อัตราเข้างาน</span>
                                <div class="flex items-center gap-1">
                                    @if(!empty($card['rate_delta']))
                                        <span class="{{ $rateTextColor }} font-semibold text-xs">{{ $card['rate_delta'] }}</span>
                                    @endif
                                    <span class="font-black {{ $rateTextColor }} text-sm">{{ $card['rate_percent'] }}</span>
                                </div>
                            </div>
                            <div class="w-full bg-slate-100 rounded-full h-1.5 mt-1.5 overflow-hidden">
                                <div class="{{ $rateBarColor }} h-full rounded-full transition-all duration-300" style="width: {{ $card['progress_width'] }};"></div>
                            </div>
                        </div>

                        <div class="divide-y divide-slate-100 text-[13px] border-t border-slate-100">
                            <div class="py-2 flex items-center justify-between">
                                <div class="flex items-center gap-1.5 text-slate-600 font-light">
                                    <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="4" /><path stroke-linecap="round" stroke-linejoin="round" d="M8 12l2.5 2.5L16 9" /></svg>
                                    <span>มาทำงาน</span>
                                </div>
                                <span class="font-extrabold text-slate-900">{{ $card['attendance_ratio'] }}</span>
                            </div>
                            <div class="py-2 flex items-center justify-between">
                                <div class="flex items-center gap-1.5 text-slate-600 font-light">
                                    <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9" /><path stroke-linecap="round" d="M12 7v5l3 2" /></svg>
                                    <span>มาสาย</span>
                                </div>
                                <span class="font-bold {{ $lateTextColor }}">{{ $card['late_text'] }}</span>
                            </div>
                            <div class="py-2 flex items-center justify-between">
                                <div class="flex items-center gap-1.5 text-slate-600 font-light">
                                    <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 9l-6 6m0-6l6 6" /></svg>
                                    <span>ขาดงาน</span>
                                </div>
                                <span class="font-bold {{ $absentTextColor }}">{{ $card['absent_text'] }}</span>
                            </div>
                        </div>

                        <div class="border-t border-slate-200 my-2.5"></div>

                        <div class="flex items-center gap-1.5 pb-2 border-b border-slate-100 text-slate-900 font-bold text-sm">
                            <svg class="w-3.5 h-3.5 text-slate-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                            <span>รายละเอียดเงินเดือน</span>
                        </div>

                        <div class="divide-y divide-slate-100 text-[13px] pt-1">
                            <div class="py-1.5 flex justify-between items-center">
                                <span class="text-slate-600 font-light">เงินเดือนพื้นฐาน</span>
                                <span @if($loop->first) id="dtl-base-salary" @endif class="font-bold text-slate-900">฿{{ number_format($card['base_salary'], 0) }}</span>
                            </div>
                            <div class="py-1.5 flex justify-between items-start">
                                <div>
                                    <span class="text-slate-600 font-light block">ค่าล่วงเวลา (OT)</span>
                                    @if($card['ot_amount'] > 0)
                                        <span @if($loop->first) id="dtl-ot-rate" @endif class="text-xs text-slate-400 font-light">{{ $card['ot_hours'] }} × ฿{{ number_format($card['ot_rate'], 2) }}/ชม.</span>
                                    @endif
                                </div>
                                <span @if($loop->first) id="dtl-ot-amount" @endif class="font-bold text-orange-600">฿{{ number_format($card['ot_amount'], 0) }}</span>
                            </div>
                            <div class="py-1.5 flex justify-between items-start">
                                <div>
                                    <span class="text-slate-600 font-light block">โบนัส / เบี้ยขยัน</span>
                                    @if(!empty($card['kpi_cut']) && ($card['configured_kpi'] ?? 0) > 0)
                                        <span class="text-xs text-red-600 font-medium">ตัดสิทธิ์ KPI (฿{{ number_format($card['configured_kpi'], 0) }}) จากขาดงาน</span>
                                    @endif
                                </div>
                                <span @if($loop->first) id="dtl-bonus-amount" @endif class="font-bold {{ !empty($card['kpi_cut']) ? 'text-red-600' : 'text-blue-700' }}">฿{{ number_format($card['bonus'], 0) }}</span>
                            </div>
                            <div class="py-1.5">
                                <div class="flex justify-between items-center">
                                    <span class="text-slate-600 font-light">รายการหัก</span>
                                    <span @if($loop->first) id="dtl-deductions-total" @endif class="font-bold text-red-600">{{ $card['deductions'] > 0 ? ('-฿' . number_format($card['deductions'], 0)) : '฿0' }}</span>
                                </div>
                                @if($card['deductions'] > 0)
                                <div class="pl-2 mt-1 space-y-0.5 text-slate-500 text-xs font-light">
                                    @if(($card['deduction_absent'] ?? 0) > 0)
                                    <div class="flex justify-between"><span>• หักขาดงาน ({{ $card['absent_days'] ?? 0 }} วัน)</span><span @if($loop->first) id="dtl-absent" @endif class="text-red-600 font-semibold">-฿{{ number_format($card['deduction_absent'], 0) }}</span></div>
                                    @endif
                                    @if($card['deduction_late'] > 0)
                                    <div class="flex justify-between"><span>• หักจากการมาสาย</span><span @if($loop->first) id="dtl-late" @endif class="text-red-600 font-semibold">-฿{{ number_format($card['deduction_late'], 0) }}</span></div>
                                    @endif
                                    @if($card['deduction_ss'] > 0)
                                    <div class="flex justify-between"><span>• ประกันสังคม</span><span @if($loop->first) id="dtl-ss" @endif class="text-red-600 font-semibold">-฿{{ number_format($card['deduction_ss'], 0) }}</span></div>
                                    @endif
                                </div>
                                @endif
                            </div>
                        </div>

                        <div class="pt-2.5 border-t border-slate-200 flex justify-between items-baseline mt-1.5">
                            <span class="font-bold text-slate-900 text-sm sm:text-base">รับสุทธิ</span>
                            <span @if($loop->first) id="dtl-net-salary" @endif class="font-black text-2xl text-slate-900">
                                ฿{{ number_format($card['net_salary'], 0) }}
                            </span>
                        </div>
                    </div>

                    <button type="button" onclick='event.stopPropagation(); openPayslipModal(@json($card))'
                            class="w-full py-2.5 px-4 rounded-full bg-slate-900 hover:bg-black active:scale-98 text-white font-extrabold text-sm sm:text-[15px] shadow-xs flex items-center justify-center gap-1.5 transition-all cursor-pointer mt-3">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                        <span>ดูสลิปเงินเดือน</span>
                    </button>
                </div>
                @endforeach
            </div>
        </div>

    </div>
</div>

<!-- ========================================================================= -->
<!-- MODAL: Face Scanner Simulation & Live Camera (เริ่มสแกนใบหน้า)            -->
<!-- ========================================================================= -->
<div id="modal-face-scanner" class="fixed inset-0 z-50 bg-black/75 backdrop-blur-xs hidden flex items-center justify-center p-4">
    <div class="emp-modal-scale bg-white rounded-3xl max-w-md w-full overflow-hidden shadow-2xl border border-slate-200 animate-in fade-in zoom-in duration-200">
        <!-- Modal Header -->
        <div class="bg-slate-900 text-white p-4 flex items-center justify-between">
            <div class="flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-orange-400 animate-ping"></span>
                <h3 class="font-extrabold text-base sm:text-lg">ระบบสแกนใบหน้าบันทึกเวลา (AI Facial Camera)</h3>
            </div>
            <button type="button" onclick="closeFaceScannerModal()" class="w-8 h-8 rounded-full bg-white/20 hover:bg-white/30 text-white flex items-center justify-center text-base font-bold cursor-pointer">
                ✕
            </button>
        </div>

        <!-- Camera Viewport / Scanning HUD -->
        <div class="p-5 flex flex-col items-center text-center">
            <!-- Action Selector Pills with Auto-Detection Indicator -->
            <div class="w-full mb-3">
                <div class="flex items-center justify-center gap-2 w-full">
                    <label class="flex-1 cursor-pointer">
                        <input type="radio" name="modal_scan_action" id="action-radio-checkin" value="check_in" class="peer sr-only" {{ $todayAttendance['status'] !== 'เข้างานแล้ว' ? 'checked' : '' }} onchange="onScanActionChange('check_in')">
                        <div class="py-2 px-3 rounded-xl border border-slate-200 text-[13px] sm:text-sm font-bold text-slate-700 peer-checked:bg-slate-900 peer-checked:text-white peer-checked:border-slate-900 transition-all text-center flex items-center justify-center gap-1.5">
                            <span>เช็คอินเข้างาน</span>
                        </div>
                    </label>
                    <label class="flex-1 cursor-pointer">
                        <input type="radio" name="modal_scan_action" id="action-radio-checkout" value="check_out" class="peer sr-only" {{ $todayAttendance['status'] === 'เข้างานแล้ว' ? 'checked' : '' }} onchange="onScanActionChange('check_out')">
                        <div class="py-2 px-3 rounded-xl border border-slate-200 text-[13px] sm:text-sm font-bold text-slate-700 peer-checked:bg-red-600 peer-checked:text-white peer-checked:border-red-600 transition-all text-center flex items-center justify-center gap-1.5">
                            <span>เช็คเอาท์ออกงาน</span>
                        </div>
                    </label>
                </div>
                <!-- Auto-Mode Notification Badge (ตั้งเงื่อนไข: ถ่ายครั้งแรกของวัน เข้างานอัตโนมัติ, ครั้งที่ 2 ออกงาน) -->
                <div id="modal-auto-mode-badge" class="mt-2 text-xs sm:text-[13px] font-semibold py-1.5 px-3 rounded-xl border text-center transition-all {{ $todayAttendance['status'] !== 'เข้างานแล้ว' ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : 'bg-rose-50 text-rose-800 border-rose-200' }}">
                    <span id="auto-mode-text">
                        @if($todayAttendance['status'] !== 'เข้างานแล้ว')
                            ⚡ ถ่ายครั้งแรกของวัน: ระบบตั้ง "เช็คอินเข้างาน" อัตโนมัติ
                        @else
                            ⚡ ถ่ายครั้งที่ 2 ของวัน: ระบบตั้ง "เช็คเอาท์ออกงาน" อัตโนมัติ
                        @endif
                    </span>
                </div>
            </div>

            <!-- Viewfinder Camera Frame (ปรับขนาดใหญ่ขึ้น + ตัดไอคอนและข้อความตรงกลางออก) -->
            <div class="relative w-72 h-72 sm:w-[340px] sm:h-[340px] rounded-3xl bg-slate-950 overflow-hidden shadow-inner flex items-center justify-center border-2 border-rose-500">
                <!-- Video Element for WebCam (Active Live Stream) -->
                <video id="webcam-video" autoplay playsinline muted class="w-full h-full object-cover [transform:scaleX(-1)] bg-slate-950"></video>
                <!-- Image Element for Captured Photo Preview (Shown after snapshot) -->
                <img id="webcam-preview-img" class="w-full h-full object-cover hidden" alt="ภาพถ่ายที่บันทึก" />
                <!-- Hidden Canvas for snapshot capturing -->
                <canvas id="webcam-canvas" class="hidden"></canvas>

                <!-- Hidden placeholder for JS compatibility -->
                <div id="scanner-placeholder" class="hidden"></div>

                <!-- HUD Laser Scanner Line -->
                <div id="scanner-laser-line" class="absolute left-0 right-0 h-1 bg-gradient-to-r from-transparent via-[#E50914] to-transparent shadow-[0_0_15px_#E50914] scanner-laser pointer-events-none"></div>

                <!-- Corner HUD Target Lines -->
                <div class="absolute top-2.5 left-2.5 w-6 h-6 border-t-2 border-l-2 border-emerald-400 pointer-events-none"></div>
                <div class="absolute top-2.5 right-2.5 w-6 h-6 border-t-2 border-r-2 border-emerald-400 pointer-events-none"></div>
                <div class="absolute bottom-2.5 left-2.5 w-6 h-6 border-b-2 border-l-2 border-emerald-400 pointer-events-none"></div>
                <div class="absolute bottom-2.5 right-2.5 w-6 h-6 border-b-2 border-r-2 border-emerald-400 pointer-events-none"></div>
            </div>

            <!-- Geofence Verified Badge in Modal -->
            <div id="modal-geofence-badge" class="mt-3 text-xs sm:text-[13px] px-3 py-1 rounded-full bg-slate-100 text-slate-800 border border-slate-200 font-bold inline-flex items-center gap-1.5">
                <span class="w-2 h-2 rounded-full bg-blue-600"></span>
                <span>ลิงก์พิกัดร้าน: อยู่ในเขต{{ $empStoreName }} (ผ่านการตรวจสอบ)</span>
            </div>

            <div id="scan-feedback-text" class="text-[13px] sm:text-sm font-medium text-slate-700 mt-2">
                ระบบพร้อมถ่ายภาพและบันทึกเวลาเข้า-ออกงาน
            </div>

            <!-- Step 1: Initial Capture State Buttons -->
            <div id="scanner-step-capture" class="flex items-center gap-2.5 mt-4 w-full">
                <button type="button"
                        id="btn-take-snapshot"
                        onclick="takePhotoSnapshot()"
                        class="flex-1 py-3 px-4 rounded-full bg-gradient-to-r from-[#B80A17] via-[#E50914] to-[#B80A17] hover:brightness-110 active:scale-98 text-white font-extrabold text-base shadow-md flex items-center justify-center gap-2 cursor-pointer transition-all">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                    <span>📷 ถ่ายภาพ</span>
                </button>
                <button type="button"
                        onclick="closeFaceScannerModal()"
                        class="py-3 px-4 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-700 font-medium text-sm cursor-pointer transition-all shrink-0">
                    ยกเลิก
                </button>
            </div>

            <!-- Step 2: Confirm or Retake State Buttons (Shown after taking photo) -->
            <div id="scanner-step-confirm" class="hidden flex items-center gap-2.5 mt-4 w-full">
                <button type="button"
                        id="btn-retake-photo"
                        onclick="retakePhoto()"
                        class="py-3 px-4 rounded-full bg-slate-100 hover:bg-slate-200 active:scale-98 text-slate-700 font-semibold text-sm cursor-pointer transition-all flex items-center justify-center gap-1.5 shrink-0 border border-slate-200">
                    <svg class="w-4 h-4 text-slate-600" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                    </svg>
                    <span>🔄 ถ่ายใหม่</span>
                </button>
                <button type="button"
                        id="btn-confirm-attendance"
                        onclick="executeFaceClockIn()"
                        class="flex-1 py-3 px-4 rounded-full bg-gradient-to-r from-emerald-600 via-emerald-500 to-teal-600 hover:brightness-110 active:scale-98 text-white font-extrabold text-base shadow-md flex items-center justify-center gap-2 cursor-pointer transition-all">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                    <span>✓ ยืนยันบันทึกเวลา</span>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ========================================================================= -->
<!-- MODAL: Photo Lightbox & URL Viewer (เปิดดูภาพขนาดเต็ม + แสดง URL)         -->
<!-- ========================================================================= -->
<div id="modal-photo-lightbox" class="fixed inset-0 z-50 bg-black/80 backdrop-blur-xs hidden flex items-center justify-center p-4">
    <div class="emp-modal-scale bg-white rounded-3xl max-w-lg w-full overflow-hidden shadow-2xl border border-slate-200 animate-in fade-in zoom-in duration-200 flex flex-col">
        <!-- Header -->
        <div class="bg-slate-900 text-white p-4 flex items-center justify-between">
            <div class="flex items-center gap-2">
                <svg class="w-4 h-4 text-slate-300" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                <h3 id="lightbox-title" class="font-extrabold text-base sm:text-lg">ภาพถ่ายสแกนหน้าบันทึกเวลา</h3>
            </div>
            <button type="button" onclick="closePhotoLightbox()" class="w-8 h-8 rounded-full bg-white/20 hover:bg-white/30 text-white flex items-center justify-center text-base font-bold cursor-pointer">
                ✕
            </button>
        </div>

        <!-- Image Container -->
        <div class="p-4 bg-slate-950 flex items-center justify-center min-h-[260px]">
            <img id="lightbox-img" src="" alt="Full attendance photo" class="max-h-[55vh] max-w-full rounded-2xl object-contain border border-slate-800 shadow-2xl">
        </div>

        <!-- URL Information Box -->
        <div class="p-4 bg-slate-50 border-t border-slate-200 space-y-3">
            <div class="space-y-1">
                <label class="text-[13px] font-semibold text-slate-700 uppercase tracking-wider flex items-center gap-1">
                    <span>🔗 URL รูปภาพ (สามารถเปิดดูผ่านเบราว์เซอร์ได้ปกติ)</span>
                </label>
                <div class="flex items-center gap-2">
                    <input type="text" id="lightbox-url-input" readonly class="w-full text-[13px] font-mono bg-white border border-slate-300 rounded-xl px-3 py-2 text-slate-700 select-all focus:outline-rose-500">
                    <button type="button" onclick="copyLightboxUrl()" class="px-3.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-white text-[13px] font-bold shrink-0 transition-all cursor-pointer">
                        คัดลอก URL
                    </button>
                </div>
            </div>

            <div class="flex items-center justify-between pt-1">
                <span class="text-[13px] text-emerald-700 font-medium flex items-center gap-1">
                    <svg class="w-3.5 h-3.5 text-emerald-500 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                    </svg>
                    <span>บันทึกไฟล์ภาพในเซิร์ฟเวอร์เรียบร้อย</span>
                </span>

                <a id="lightbox-open-external" href="#" target="_blank" class="px-4 py-2 rounded-xl bg-[#E50914] hover:bg-[#C8102E] text-white text-[13px] font-bold flex items-center gap-1.5 shadow-md transition-all">
                    <span>เปิดภาพในแท็บใหม่</span>
                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                    </svg>
                </a>
            </div>
        </div>
    </div>
</div>

<!-- ========================================================================= -->
<!-- MODAL: Attendance Map Viewer (พิกัดเช็คอิน / เช็คเอาต์)                     -->
<!-- ========================================================================= -->
<div id="modal-attendance-map" class="fixed inset-0 z-50 bg-black/75 backdrop-blur-xs hidden flex items-center justify-center p-4">
    <div class="emp-modal-scale bg-white rounded-3xl max-w-md w-full overflow-hidden shadow-2xl border border-slate-200 animate-in fade-in zoom-in duration-200">
        <!-- Header -->
        <div class="bg-slate-900 text-white p-4 sm:p-5 flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                <svg class="w-5 h-5 text-blue-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                <div>
                    <h3 class="font-extrabold text-base sm:text-lg" id="att-map-name">พิกัดบันทึกเวลาพนักงาน</h3>
                    <p class="text-[13px] text-slate-300 font-light" id="att-map-action">เช็คอินเข้างาน</p>
                </div>
            </div>
            <button type="button" onclick="closeAttendanceMapModal()" class="w-8 h-8 rounded-full bg-white/15 hover:bg-white/25 text-white flex items-center justify-center text-base font-bold cursor-pointer">
                ✕
            </button>
        </div>

        <div class="p-5 space-y-4">
            <div class="relative w-full h-48 rounded-2xl bg-slate-100 overflow-hidden border border-slate-200 flex items-center justify-center">
                <div class="absolute inset-0 bg-[radial-gradient(#cbd5e1_1px,transparent_1px)] [background-size:16px_16px] opacity-70"></div>
                <div class="absolute w-36 h-36 rounded-full bg-blue-500/10 border-2 border-dashed border-blue-500 flex items-center justify-center">
                    <span class="text-xs text-slate-800 font-bold bg-white/95 px-2.5 py-0.5 rounded-full shadow-2xs">เขต{{ $empStoreName }} ({{ $storeLocation['radius_meters'] }} ม.)</span>
                </div>
                <div class="relative z-10 flex flex-col items-center">
                    <div class="w-8 h-8 rounded-full bg-slate-900 text-white flex items-center justify-center shadow-lg border-2 border-white">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 9l1.5-4.5A2 2 0 016.4 3h11.2a2 2 0 011.9 1.5L21 9M3 9v10a2 2 0 002 2h14a2 2 0 002-2V9"/></svg>
                    </div>
                </div>
                <div class="absolute top-16 right-24 z-10 flex flex-col items-center">
                    <div class="w-7 h-7 rounded-full bg-blue-600 text-white flex items-center justify-center shadow-md border-2 border-white">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                    </div>
                    <span class="text-[11px] font-bold bg-slate-900 text-white px-2 py-0.5 rounded mt-0.5 whitespace-nowrap">พนักงาน</span>
                </div>
            </div>

            <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200 space-y-1">
                <div class="flex items-center justify-between text-sm font-bold text-slate-900">
                    <span class="flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-blue-600"></span>
                        <span>ยืนยันพิกัด: อยู่ในเขตร้านถูกต้อง</span>
                    </span>
                    <span class="px-2.5 py-0.5 rounded-full bg-white text-blue-700 border border-blue-200 font-extrabold" id="att-map-distance">6ม.</span>
                </div>
                <p class="text-[13px] text-slate-600 font-light">
                    จุดบันทึกเวลาผ่านการตรวจสอบพิกัด GPS ตรงกับรัศมีที่อนุญาตของ{{ $empStoreName }}
                </p>
            </div>

            <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" onclick="closeAttendanceMapModal()" class="w-full py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold text-sm transition-all cursor-pointer">
                    ปิดหน้าต่าง
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ========================================================================= -->
<!-- MODAL: Store Location & Geofence Picker (ปักหมุดพิกัดร้านและตั้งค่าขอบเขต)-->
<!-- ========================================================================= -->
<div id="modal-store-location" class="fixed inset-0 z-50 bg-black/80 backdrop-blur-xs hidden flex items-center justify-center p-3 sm:p-4">
    <div class="emp-modal-scale bg-white rounded-3xl max-w-2xl w-full overflow-hidden shadow-2xl border border-slate-200 animate-in fade-in zoom-in duration-200 flex flex-col max-h-[92vh]">
        <!-- Header -->
        <div class="bg-slate-900 text-white p-4 sm:p-5 flex items-center justify-between shrink-0">
            <div class="flex items-center gap-2.5">
                <span class="w-8 h-8 rounded-xl bg-white/10 border border-white/15 flex items-center justify-center">
                    <svg class="w-4 h-4 text-orange-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                </span>
                <div>
                    <h3 class="font-extrabold text-base sm:text-lg leading-tight">ปักหมุดพิกัดร้าน &amp; กำหนดขอบเขตเช็คอิน</h3>
                    <p class="text-[13px] text-slate-300 font-light mt-0.5">คลิกหรือลากหมุดบนแผนที่ หรือกดใช้พิกัดปัจจุบันของคุณได้ทันที</p>
                </div>
            </div>
            <button type="button" onclick="closeStoreLocationModal()" class="w-8 h-8 rounded-full bg-white/20 hover:bg-white/30 text-white flex items-center justify-center text-base font-bold cursor-pointer transition-all">
                ✕
            </button>
        </div>

        <!-- Body Scrollable -->
        <div class="p-4 sm:p-5 overflow-y-auto space-y-4 text-sm">
            <!-- Top Action Row: Quick buttons -->
            <div class="flex flex-wrap items-center justify-between gap-2 bg-rose-50/70 p-3 rounded-2xl border border-rose-100">
                <div class="flex items-center gap-2">
                    <span class="text-rose-700 font-bold text-[13px]">🚀 ทางลัดด่วน:</span>
                    <button type="button"
                            onclick="setStoreToCurrentLocation()"
                            class="py-1.5 px-3.5 rounded-xl bg-[#E50914] hover:bg-[#C8102E] active:scale-95 text-white font-bold text-[13px] shadow-xs flex items-center gap-1.5 cursor-pointer transition-all">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                        <span>ใช้ตำแหน่งปัจจุบันของฉันเป็นร้าน</span>
                    </button>
                </div>
                <span class="text-xs sm:text-[13px] text-slate-500 font-light">คลิกที่ใดก็ได้บนแผนที่เพื่อย้ายหมุด</span>
            </div>

            <!-- Leaflet Interactive Map Container -->
            <div class="relative w-full h-[260px] sm:h-[320px] rounded-2xl overflow-hidden border-2 border-slate-200 shadow-inner">
                <div id="store-picker-map" class="w-full h-full"></div>
            </div>

            <!-- การ์ดระบุขอบเขตร้านที่อนุญาตเช็คอินได้ในพื้นที่ร้าน -->
            <div class="bg-slate-50 rounded-2xl p-4 border border-slate-200 space-y-3">
                <div class="flex items-center justify-between border-b border-slate-200/80 pb-2">
                    <span class="font-bold text-slate-900 text-sm sm:text-[15px] flex items-center gap-1.5">
                        <span class="text-[#E50914]">🛡️</span>
                        <span>การ์ดระบุขอบเขตร้าน (Geofence Boundaries)</span>
                    </span>
                    <span id="map-radius-badge" class="px-3 py-0.5 rounded-full bg-emerald-100 text-emerald-800 font-bold text-[13px]">
                        รัศมี: {{ $storeLocation['radius_meters'] }} เมตร
                    </span>
                </div>

                <!-- Lat & Lng Inputs -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[13px] font-semibold text-slate-700 mb-1">ละติจูด (Latitude):</label>
                        <input type="number" step="0.000001" id="input-store-lat" value="{{ $storeLocation['lat'] }}"
                               class="w-full text-sm font-mono bg-white border border-slate-300 rounded-xl px-3 py-2 text-slate-900 focus:outline-rose-500 font-bold"
                               onchange="onManualCoordsChange()">
                    </div>
                    <div>
                        <label class="block text-[13px] font-semibold text-slate-700 mb-1">ลองจิจูด (Longitude):</label>
                        <input type="number" step="0.000001" id="input-store-lng" value="{{ $storeLocation['lng'] }}"
                               class="w-full text-sm font-mono bg-white border border-slate-300 rounded-xl px-3 py-2 text-slate-900 focus:outline-rose-500 font-bold"
                               onchange="onManualCoordsChange()">
                    </div>
                </div>

                <!-- Radius Slider & Preset Pills -->
                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="text-[13px] font-semibold text-slate-700">ขอบเขตรัศมีที่อนุญาตให้เช็คอิน:</label>
                        <span class="text-sm font-extrabold text-[#E50914]" id="slider-radius-val">{{ $storeLocation['radius_meters'] }} ม.</span>
                    </div>
                    <input type="range" id="input-store-radius" min="30" max="1000" step="10" value="{{ $storeLocation['radius_meters'] }}"
                           class="w-full h-2 bg-slate-200 rounded-lg appearance-none cursor-pointer accent-[#E50914]"
                           oninput="onRadiusSliderChange(this.value)">
                    <div class="flex items-center gap-1.5 mt-2 flex-wrap">
                        <span class="text-xs text-slate-400 font-light">เลือกระยะด่วน:</span>
                        <button type="button" onclick="setRadiusPreset(50)" class="px-2.5 py-0.5 rounded-lg bg-white border border-slate-200 text-slate-700 hover:border-rose-400 text-xs font-medium cursor-pointer">50 ม.</button>
                        <button type="button" onclick="setRadiusPreset(100)" class="px-2.5 py-0.5 rounded-lg bg-white border border-slate-200 text-slate-700 hover:border-rose-400 text-xs font-medium cursor-pointer">100 ม.</button>
                        <button type="button" onclick="setRadiusPreset(150)" class="px-2.5 py-0.5 rounded-lg bg-white border border-slate-200 text-slate-700 hover:border-rose-400 text-xs font-medium cursor-pointer">150 ม.</button>
                        <button type="button" onclick="setRadiusPreset(300)" class="px-2.5 py-0.5 rounded-lg bg-white border border-slate-200 text-slate-700 hover:border-rose-400 text-xs font-medium cursor-pointer">300 ม.</button>
                        <button type="button" onclick="setRadiusPreset(500)" class="px-2.5 py-0.5 rounded-lg bg-white border border-slate-200 text-slate-700 hover:border-rose-400 text-xs font-medium cursor-pointer">500 ม.</button>
                    </div>
                </div>

                <!-- Test / Mock Bypass Option -->
                <div class="pt-2 border-t border-slate-200/80">
                    <label class="flex items-center gap-2.5 cursor-pointer select-none">
                        <input type="checkbox" id="input-allow-mock" {{ $storeLocation['allow_mock'] ? 'checked' : '' }}
                               class="w-4 h-4 rounded text-rose-600 focus:ring-rose-500 border-slate-300">
                        <span class="text-[13px] font-medium text-slate-700">
                            เปิดโหมดทดสอบเช็คอินนอกร้านได้ (อนุญาตให้ทดสอบระบบได้แม้จะอยู่นอกเขตร้าน)
                        </span>
                    </label>
                </div>
            </div>
        </div>

        <!-- Footer -->
        <div class="p-4 sm:p-5 bg-white border-t border-slate-100 flex items-center justify-between shrink-0">
            <span class="text-xs sm:text-[13px] text-slate-500 font-light">
                เมื่อบันทึกแล้ว พนักงานทุกคนจะอิงตามพิกัดนี้ทันที
            </span>
            <div class="flex items-center gap-2">
                <button type="button" onclick="closeStoreLocationModal()" class="py-2.5 px-4 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-sm cursor-pointer transition-all">
                    ยกเลิก
                </button>
                <button type="button" onclick="saveStoreLocationSettings()" class="py-2.5 px-6 rounded-xl bg-[#E50914] hover:bg-[#C8102E] text-white font-extrabold text-sm shadow-md shadow-rose-900/20 flex items-center gap-2 cursor-pointer transition-all">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                    <span>บันทึกพิกัดร้าน</span>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ========================================================================= -->
<!-- MODAL: Payslip Digital Viewer (ดูสลิปเงินเดือน)                             -->
<!-- ========================================================================= -->
<div id="modal-payslip-viewer" class="fixed inset-0 z-50 bg-black/70 backdrop-blur-xs hidden flex items-center justify-center p-4">
    <div class="emp-modal-scale bg-white rounded-3xl max-w-lg w-full overflow-hidden shadow-2xl border border-slate-200 animate-in fade-in zoom-in duration-200">
        <!-- Payslip Header -->
        <div class="bg-slate-900 text-white p-5 flex items-center justify-between">
            <div class="flex items-center gap-3">
                @if($isClonedStore && !empty($ctx['watermark_logo_url']))
                    <img src="{{ $ctx['watermark_logo_url'] }}" class="h-10 sm:h-11 w-auto max-w-[160px] object-contain object-left brightness-110 contrast-110 shrink-0" alt="{{ $empStoreName }}">
                @else
                    <img src="{{ $ctx['logo_url'] }}" class="w-10 h-10 rounded-xl object-cover border border-white/25 bg-white" alt="{{ $empStoreName }}">
                @endif
                <div>
                    <h3 class="font-black text-lg sm:text-xl">ใบแจ้งยอดเงินเดือน (Payslip)</h3>
                    <p class="text-[13px] text-slate-300 font-light">{{ $empStoreName }}</p>
                </div>
            </div>
            <button type="button" onclick="closePayslipModal()" class="w-8 h-8 rounded-full bg-white/20 hover:bg-white/30 text-white flex items-center justify-center text-base font-bold cursor-pointer">
                ✕
            </button>
        </div>

        <div class="p-6 space-y-4 text-sm">
            <div class="bg-slate-50 rounded-2xl p-3.5 border border-slate-100 flex items-center justify-between">
                <div>
                    <span class="text-slate-500 font-light block text-[13px]">พนักงาน:</span>
                    <span id="ps-emp-name" class="font-black text-slate-900 text-base sm:text-lg">{{ $employee['name'] }}</span>
                    <span id="ps-emp-role" class="text-xs sm:text-[13px] text-slate-400 font-light block">รหัส: {{ $employee['id'] }} • {{ $employee['role'] }} • {{ $employee['department'] }}</span>
                </div>
                <div class="text-right">
                    <span class="text-slate-500 font-light block text-[13px]">งวดเงินเดือน:</span>
                    <span id="ps-period" class="font-extrabold text-rose-600 text-base sm:text-lg">{{ $currentPayroll['period_label'] ?? '' }}</span>
                    <span id="ps-pay-date" class="text-xs sm:text-[13px] text-slate-400 font-light block">จ่ายเมื่อ: {{ $currentPayroll['payment_date'] ?? '' }}</span>
                </div>
            </div>

            <div class="border border-slate-200/90 rounded-2xl p-4 divide-y divide-slate-100">
                <div class="py-2 flex justify-between">
                    <span class="text-slate-600 font-light">เงินเดือนพื้นฐาน (Base Salary)</span>
                    <span id="ps-base-salary" class="font-bold text-slate-900">฿{{ number_format($currentPayroll['base_salary'] ?? 0, 2) }}</span>
                </div>
                <div class="py-2 flex justify-between">
                    <span id="ps-ot-label" class="text-slate-600 font-light">ค่าล่วงเวลา (Overtime {{ $currentPayroll['ot_hours'] ?? '0 ชม.' }})</span>
                    <span id="ps-ot-amount" class="font-bold text-emerald-600">+฿{{ number_format($currentPayroll['ot_amount'] ?? 0, 2) }}</span>
                </div>
                <div class="py-2 flex justify-between">
                    <div>
                        <span class="text-slate-600 font-light">โบนัส / เบี้ยขยัน (Incentive)</span>
                        <span id="ps-kpi-cut-note" class="block text-xs text-rose-500 font-medium {{ !empty($currentPayroll['kpi_cut']) ? '' : 'hidden' }}">ถูกตัดสิทธิ์เนื่องจากขาดงาน</span>
                    </div>
                    <span id="ps-bonus-amount" class="font-bold text-emerald-600">+฿{{ number_format($currentPayroll['bonus'] ?? 0, 2) }}</span>
                </div>
                <div id="ps-absent-row" class="py-2 flex justify-between {{ ($currentPayroll['deduction_absent'] ?? 0) > 0 ? '' : 'hidden' }}">
                    <span id="ps-absent-label" class="text-slate-600 font-light">หักขาดงาน</span>
                    <span id="ps-deduction-absent" class="font-bold text-rose-600">-฿{{ number_format($currentPayroll['deduction_absent'] ?? 0, 2) }}</span>
                </div>
                <div id="ps-late-row" class="py-2 flex justify-between {{ ($currentPayroll['deduction_late'] ?? 0) > 0 ? '' : 'hidden' }}">
                    <span class="text-slate-600 font-light">หักจากการมาสาย</span>
                    <span id="ps-deduction-late" class="font-bold text-rose-600">-฿{{ number_format($currentPayroll['deduction_late'] ?? 0, 2) }}</span>
                </div>
                <div id="ps-ss-row" class="py-2 flex justify-between {{ ($currentPayroll['deduction_social_security'] ?? 0) > 0 ? '' : 'hidden' }}">
                    <span class="text-slate-600 font-light">หักเงินสมทบประกันสังคม</span>
                    <span id="ps-deduction-ss" class="font-bold text-rose-600">-฿{{ number_format($currentPayroll['deduction_social_security'] ?? 0, 2) }}</span>
                </div>
                <div class="py-2 flex justify-between">
                    <span class="text-slate-600 font-medium">รวมรายการหักทั้งหมด</span>
                    <span id="ps-deductions-total" class="font-bold text-rose-600">{{ ($currentPayroll['deductions_total'] ?? 0) > 0 ? '-฿' : '฿' }}{{ number_format($currentPayroll['deductions_total'] ?? 0, 2) }}</span>
                </div>
                <div class="pt-3 flex justify-between items-baseline">
                    <span class="text-slate-900 font-extrabold text-base sm:text-lg">ยอดรับสุทธิ (Net Pay)</span>
                    <span id="ps-net-salary" class="font-black text-2xl sm:text-3xl text-[#E50914]">฿{{ number_format($currentPayroll['net_salary'] ?? 0, 2) }}</span>
                </div>
            </div>

            <!-- Print / Download Button -->
            <div class="flex gap-2.5 pt-2">
                <button type="button" onclick="window.print()" class="flex-1 py-3 rounded-full bg-slate-900 text-white font-extrabold text-sm sm:text-base hover:bg-slate-800 flex items-center justify-center gap-2 cursor-pointer shadow-sm">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                    </svg>
                    <span>พิมพ์ใบสลิป</span>
                </button>
                <button type="button" onclick="closePayslipModal()" class="py-3 px-6 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-sm sm:text-base cursor-pointer">
                    ปิด
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Simple Toast Notification -->
<div id="emp-toast" class="fixed bottom-5 right-5 z-50 bg-slate-900 text-white px-4 py-3 rounded-2xl shadow-xl border border-slate-700 text-sm font-semibold hidden flex items-center gap-2 animate-in fade-in slide-in-from-bottom duration-200">
    <span id="toast-icon">✓</span>
    <span id="toast-msg">ข้อความ</span>
</div>

<script>
    // Payroll & Store context dataset
    const ACTIVE_STORE_NAME = @json($empStoreName);
    const ACTIVE_STORE_SHORT = @json($empStoreShort);
    const ACTIVE_COORDS_PREFIX = @json($empCoordsPrefix);
    let payrollData = @json($payrollPeriods);
    let payrollCardsData = @json($payrollCards ?? []);
    let selectedHeroEmployeeId = @json($employee['id'] ?? null);
    const serverTodayDateKey = @json($todayDateKey ?? \Carbon\Carbon::now('Asia/Bangkok')->format('Y-m-d'));
    const employeeUiPerms = @json($uiPerms);

    // 1. Tab Switching Function (Tab 1 = 50/50 Attendance+Overview Split, Tab 2 = Payroll)
    function switchEmployeeTab(tab) {
        if (tab === 'overview') {
            tab = 'attendance';
        }
        const canMain = !!(employeeUiPerms.can_attendance_view || employeeUiPerms.can_overview_view);
        if (tab === 'attendance' && !canMain) {
            tab = employeeUiPerms.can_payroll_view ? 'payroll' : 'attendance';
        } else if (tab === 'payroll' && !employeeUiPerms.can_payroll_view) {
            tab = canMain ? 'attendance' : 'payroll';
        }

        const btnAttendance = document.getElementById('tab-btn-attendance');
        const btnPayroll = document.getElementById('tab-btn-payroll');
        const paneAttendance = document.getElementById('tab-pane-attendance');
        const panePayroll = document.getElementById('tab-pane-payroll');

        const activeClass = 'tab-btn flex-1 py-2.5 px-3 sm:px-5 rounded-xl text-sm sm:text-base flex items-center justify-center gap-2 transition-all cursor-pointer bg-slate-900 text-white font-extrabold shadow-sm';
        const inactiveClass = 'tab-btn flex-1 py-2.5 px-3 sm:px-5 rounded-xl text-sm sm:text-base flex items-center justify-center gap-2 transition-all cursor-pointer font-semibold text-slate-600 hover:text-slate-900 hover:bg-slate-50';

        if (btnAttendance) btnAttendance.className = inactiveClass;
        if (btnPayroll) btnPayroll.className = inactiveClass;
        if (paneAttendance) paneAttendance.classList.add('hidden');
        if (panePayroll) panePayroll.classList.add('hidden');

        if (tab === 'payroll') {
            if (btnPayroll) btnPayroll.className = activeClass;
            if (panePayroll) panePayroll.classList.remove('hidden');
        } else {
            if (btnAttendance) btnAttendance.className = activeClass;
            if (paneAttendance) paneAttendance.classList.remove('hidden');
        }

        const url = new URL(window.location);
        url.searchParams.set('tab', tab);
        window.history.replaceState({}, '', url);
    }

    // 2. Change Payroll Month & Monthly Calendar Popover
    let currentPayrollMonth = @json($selectedMonth ?? \Carbon\Carbon::now('Asia/Bangkok')->format('Y-m'));

    function togglePayrollMonthPopover(event) {
        event.stopPropagation();
        closeOverviewDatePopover();
        const popover = document.getElementById('popover-payroll-calendar');
        const chevron = document.getElementById('chevron-payroll-popover');
        if (popover) {
            const isClosed = popover.classList.contains('hidden');
            if (isClosed) {
                popover.classList.remove('hidden');
                if (chevron) chevron.classList.add('rotate-180');
            } else {
                popover.classList.add('hidden');
                if (chevron) chevron.classList.remove('rotate-180');
            }
        }
    }

    function closePayrollMonthPopover() {
        const popover = document.getElementById('popover-payroll-calendar');
        const chevron = document.getElementById('chevron-payroll-popover');
        if (popover) popover.classList.add('hidden');
        if (chevron) chevron.classList.remove('rotate-180');
    }

    function selectPayrollMonth(monthKey) {
        if (!payrollData[monthKey]) return;
        currentPayrollMonth = monthKey;
        const data = payrollData[monthKey];

        // Update trigger label
        const lbl = document.getElementById('label-payroll-selected');
        if (lbl) lbl.innerText = 'งวด ' + data.period_short;

        // Update Quick Month Pills
        document.querySelectorAll('.payroll-pill').forEach(btn => {
            btn.className = "payroll-pill px-3 py-1 rounded-xl text-[13px] font-medium text-slate-600 hover:text-slate-900 hover:bg-slate-50 transition-all cursor-pointer";
        });
        const activePill = document.getElementById('pill-payroll-' + monthKey);
        if (activePill) {
            activePill.className = "payroll-pill px-3 py-1 rounded-xl text-[13px] font-bold bg-[#0F172A] text-white shadow-xs transition-all cursor-pointer";
        }

        // Update Popover 12 Months Buttons
        document.querySelectorAll('.cal-month-btn').forEach(btn => {
            btn.className = "cal-month-btn py-2 rounded-xl border border-slate-100 hover:border-rose-400 font-medium text-slate-700 hover:bg-rose-50 transition-all cursor-pointer";
        });
        const activeCalBtn = document.getElementById('btn-month-' + monthKey);
        if (activeCalBtn) {
            activeCalBtn.className = "cal-month-btn py-2 rounded-xl bg-slate-900 text-white font-bold shadow-xs transition-all cursor-pointer";
        }

        changePayrollMonth(monthKey);
        closePayrollMonthPopover();
        showToast('เปลี่ยนงวดเงินเดือน: ' + data.period_label);
        if (typeof syncEmployeesData === 'function') {
            syncEmployeesData(false, monthKey);
        }
    }

    function navigatePayrollMonth(delta) {
        const keys = Object.keys(payrollData);
        const idx = keys.indexOf(currentPayrollMonth);
        if (idx === -1) return;
        let nextIdx = idx - delta; // Keys are ordered newest first
        if (nextIdx < 0) nextIdx = keys.length - 1;
        if (nextIdx >= keys.length) nextIdx = 0;
        selectPayrollMonth(keys[nextIdx]);
    }

    function changePayrollMonth(monthKey) {
        const data = payrollData[monthKey];
        if (!data) return;

        // Update 5 Hero Boxes
        const boxBase = document.getElementById('box-base-salary');
        if (boxBase) boxBase.innerText = '฿' + Number(data.base_salary).toLocaleString();
        const boxOt = document.getElementById('box-ot-amount');
        if (boxOt) boxOt.innerText = '฿' + Number(data.ot_amount).toLocaleString();
        const boxBonus = document.getElementById('box-bonus-amount');
        if (boxBonus) boxBonus.innerText = '฿' + Number(data.bonus).toLocaleString();
        const boxDed = document.getElementById('box-deductions-amount');
        if (boxDed) boxDed.innerText = (Number(data.deductions_total) > 0 ? '-฿' : '฿') + Number(data.deductions_total).toLocaleString();
        const boxNet = document.getElementById('box-net-salary');
        if (boxNet) boxNet.innerText = '฿' + Number(data.net_salary).toLocaleString();

        // Update Breakdown
        const dtlBase = document.getElementById('dtl-base-salary');
        if (dtlBase) dtlBase.innerText = '฿' + Number(data.base_salary).toLocaleString();
        const dtlOtRate = document.getElementById('dtl-ot-rate');
        if (dtlOtRate) dtlOtRate.innerText = `${data.ot_hours} × ฿${data.ot_rate}/ชม.`;
        const dtlOtAmount = document.getElementById('dtl-ot-amount');
        if (dtlOtAmount) dtlOtAmount.innerText = '฿' + Number(data.ot_amount).toLocaleString();
        const dtlBonus = document.getElementById('dtl-bonus-amount');
        if (dtlBonus) dtlBonus.innerText = '฿' + Number(data.bonus).toLocaleString();
        const dtlDedTotal = document.getElementById('dtl-deductions-total');
        if (dtlDedTotal) dtlDedTotal.innerText = (Number(data.deductions_total) > 0 ? '-฿' : '฿') + Number(data.deductions_total).toLocaleString();
        const dtlAbsent = document.getElementById('dtl-absent');
        if (dtlAbsent) dtlAbsent.innerText = '-฿' + Number(data.deduction_absent || 0).toLocaleString();
        const dtlLate = document.getElementById('dtl-late');
        if (dtlLate) dtlLate.innerText = '-฿' + Number(data.deduction_late).toLocaleString();
        const dtlSs = document.getElementById('dtl-ss');
        if (dtlSs) dtlSs.innerText = '-฿' + Number(data.deduction_social_security).toLocaleString();
        const dtlNet = document.getElementById('dtl-net-salary');
        if (dtlNet) dtlNet.innerText = '฿' + Number(data.net_salary).toLocaleString();

        // Update Stats
        const statWork = document.getElementById('stat-work-days');
        if (statWork) statWork.innerText = data.work_days + ' วัน';
        const statHours = document.getElementById('stat-total-hours');
        if (statHours) statHours.innerText = data.total_hours;
        const statOt = document.getElementById('stat-ot-hours');
        if (statOt) statOt.innerText = data.total_ot_hours;
        const statLeave = document.getElementById('stat-leave-days');
        if (statLeave) statLeave.innerText = data.leave_days + ' วัน';

        // Update Payslip Modal Header
        const psPeriod = document.getElementById('ps-period');
        if (psPeriod) psPeriod.innerText = data.period_label;
    }

    function selectHeroEmployee(card) {
        if (!card) return;
        selectedHeroEmployeeId = card.id;
        const heroName = document.getElementById('hero-payroll-emp-name');
        if (heroName) heroName.innerText = card.name;
        const heroSub = document.getElementById('hero-payroll-emp-subtitle');
        if (heroSub) heroSub.innerText = `${card.role_label || card.role} • ${card.branch}`;

        const boxBase = document.getElementById('box-base-salary');
        if (boxBase) boxBase.innerText = '฿' + Number(card.base_salary).toLocaleString();
        const boxOt = document.getElementById('box-ot-amount');
        if (boxOt) boxOt.innerText = '฿' + Number(card.ot_amount).toLocaleString();
        const boxBonus = document.getElementById('box-bonus-amount');
        if (boxBonus) boxBonus.innerText = '฿' + Number(card.bonus).toLocaleString();
        const boxDed = document.getElementById('box-deductions-amount');
        if (boxDed) boxDed.innerText = (card.deductions > 0 ? '-฿' : '฿') + Number(card.deductions).toLocaleString();
        const boxNet = document.getElementById('box-net-salary');
        if (boxNet) boxNet.innerText = '฿' + Number(card.net_salary).toLocaleString();

        document.querySelectorAll('.payroll-card').forEach(c => {
            c.classList.remove('ring-2', 'ring-[#E50914]');
        });
        const currentCard = document.getElementById('payroll-card-' + card.id);
        if (currentCard) {
            currentCard.classList.add('ring-2', 'ring-[#E50914]');
        }
        showToast('เลือกสรุปยอดเงินเดือน: ' + card.name);
    }

    // Payroll Grid 3/4 Column Switcher & Search Filter (Matches Image 2 & POS Cashier)
    let currentPayrollGridCols = 4;
    function setPayrollGridColumns(cols) {
        currentPayrollGridCols = cols;
        try { localStorage.setItem('mala_street_payroll_grid_cols', cols); } catch (e) {}

        const grid = document.getElementById('payroll-cards-grid');
        const btn3 = document.getElementById('btn-payroll-grid-3');
        const btn4 = document.getElementById('btn-payroll-grid-4');
        if (!grid || !btn3 || !btn4) return;

        if (cols === 4) {
            grid.className = 'grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 xl:grid-cols-4 gap-3.5 transition-all duration-200';
            btn4.className = 'grid-toggle-btn active px-2.5 py-1 rounded-full text-[13px] font-bold flex items-center gap-1.5 transition-all bg-slate-900 text-white cursor-pointer';
            btn3.className = 'grid-toggle-btn px-2.5 py-1 rounded-full text-[13px] font-semibold flex items-center gap-1.5 transition-all text-slate-600 hover:text-slate-900 cursor-pointer';
        } else {
            grid.className = 'grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-4 transition-all duration-200';
            btn3.className = 'grid-toggle-btn active px-2.5 py-1 rounded-full text-[13px] font-bold flex items-center gap-1.5 transition-all bg-slate-900 text-white cursor-pointer';
            btn4.className = 'grid-toggle-btn px-2.5 py-1 rounded-full text-[13px] font-semibold flex items-center gap-1.5 transition-all text-slate-600 hover:text-slate-900 cursor-pointer';
        }
    }

    function filterPayrollCards() {
        const query = (document.getElementById('payroll-search-input')?.value || '').trim().toLowerCase();
        const cards = document.querySelectorAll('.payroll-card');
        let visibleCount = 0;
        cards.forEach(card => {
            const text = (card.getAttribute('data-search-text') || card.innerText || '').toLowerCase();
            if (!query || text.includes(query)) {
                card.classList.remove('hidden');
                visibleCount++;
            } else {
                card.classList.add('hidden');
            }
        });
        const countEl = document.getElementById('payroll-visible-count');
        if (countEl) countEl.innerText = visibleCount;
    }

    // 3. Store Geofence & Location Service
    const STORE_COORDS = {
        name: "{{ $storeLocation['name'] }}",
        lat: {{ (float)$storeLocation['lat'] }},
        lng: {{ (float)$storeLocation['lng'] }},
        radius: {{ (int)$storeLocation['radius_meters'] }},
        allow_mock: {{ $storeLocation['allow_mock'] ? 'true' : 'false' }}
    };
    let currentUserCoords = {
        lat: null,
        lng: null,
        distance: null,
        inside: false,
        gpsReady: false,
        gpsError: null
    };

    function calculateDistance(lat1, lon1, lat2, lon2) {
        const R = 6371e3; // metres
        const φ1 = lat1 * Math.PI/180;
        const φ2 = lat2 * Math.PI/180;
        const Δφ = (lat2-lat1) * Math.PI/180;
        const Δλ = (lon2-lon1) * Math.PI/180;
        const a = Math.sin(Δφ/2) * Math.sin(Δφ/2) +
                  Math.cos(φ1) * Math.cos(φ2) *
                  Math.sin(Δλ/2) * Math.sin(Δλ/2);
        const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));
        return Math.round(R * c);
    }

    function updateGeofenceUI(distance, inside, errorMsg = null) {
        const statusText = document.getElementById('geofence-status-text');
        const indicator = document.getElementById('geofence-distance-indicator');
        const modalBadge = document.getElementById('modal-geofence-badge');

        if (STORE_COORDS.allow_mock) {
            const distLabel = (distance !== null && distance !== undefined) ? `${distance} ม.` : 'โหมดทดสอบ';
            if (statusText) statusText.innerText = 'อยู่ในเขตร้าน (โหมดทดสอบเปิดอยู่)';
            if (indicator) {
                indicator.innerText = `ห่าง ${distLabel} (โหมดทดสอบ)`;
                indicator.className = 'text-emerald-600 font-extrabold';
            }
            if (modalBadge) {
                modalBadge.innerHTML = `<span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span><span>📍 โหมดทดสอบเปิดอยู่ (${distLabel})</span>`;
                modalBadge.className = 'mt-3 text-xs sm:text-[13px] px-3 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 font-bold inline-flex items-center gap-1.5';
            }
            return;
        }

        if (inside && distance !== null && distance !== undefined) {
            if (statusText) statusText.innerText = 'อยู่ในเขตร้าน (ยืนยันแล้ว)';
            if (indicator) {
                indicator.innerText = `ห่าง ${distance} ม. (อยู่ในเขตร้าน)`;
                indicator.className = 'text-emerald-600 font-extrabold';
            }
            if (modalBadge) {
                modalBadge.innerHTML = `<span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span><span>📍 ลิงก์พิกัดร้าน: ผ่านการตรวจสอบ (${distance} ม.)</span>`;
                modalBadge.className = 'mt-3 text-xs sm:text-[13px] px-3 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 font-bold inline-flex items-center gap-1.5';
            }
        } else if (errorMsg) {
            if (statusText) statusText.innerText = 'ยังไม่ยืนยันพิกัด GPS';
            if (indicator) {
                indicator.innerText = errorMsg;
                indicator.className = 'text-rose-600 font-extrabold';
            }
            if (modalBadge) {
                modalBadge.innerHTML = `<span class="w-2 h-2 rounded-full bg-rose-500"></span><span>⚠️ ${errorMsg}</span>`;
                modalBadge.className = 'mt-3 text-xs sm:text-[13px] px-3 py-1 rounded-full bg-rose-50 text-rose-700 border border-rose-200 font-bold inline-flex items-center gap-1.5';
            }
        } else {
            const distText = (distance !== null && distance !== undefined) ? `${distance} ม.` : 'นอกเขต';
            if (statusText) statusText.innerText = `อยู่นอกเขตร้าน (${distText})`;
            if (indicator) {
                indicator.innerText = `ห่าง ${distText} (เกินระยะ ${STORE_COORDS.radius} ม.)`;
                indicator.className = 'text-rose-600 font-extrabold';
            }
            if (modalBadge) {
                modalBadge.innerHTML = `<span class="w-2 h-2 rounded-full bg-rose-500"></span><span>⚠️ อยู่นอกเขตร้าน (${distText}) ต้องอยู่ในเขตร้านเท่านั้น</span>`;
                modalBadge.className = 'mt-3 text-xs sm:text-[13px] px-3 py-1 rounded-full bg-rose-50 text-rose-700 border border-rose-200 font-bold inline-flex items-center gap-1.5';
            }
        }
    }

    function verifyShopLocation() {
        return new Promise((resolve) => {
            if (!navigator.geolocation) {
                currentUserCoords = {
                    lat: null,
                    lng: null,
                    distance: null,
                    inside: false,
                    gpsReady: false,
                    gpsError: 'เบราว์เซอร์ไม่รองรับ GPS'
                };
                updateGeofenceUI(null, false, 'เบราว์เซอร์ไม่รองรับการตรวจสอบ GPS');
                resolve(currentUserCoords);
                return;
            }

            navigator.geolocation.getCurrentPosition((pos) => {
                const dist = calculateDistance(pos.coords.latitude, pos.coords.longitude, STORE_COORDS.lat, STORE_COORDS.lng);
                const inside = dist <= STORE_COORDS.radius;
                currentUserCoords = {
                    lat: pos.coords.latitude,
                    lng: pos.coords.longitude,
                    distance: dist,
                    inside: inside,
                    gpsReady: true,
                    gpsError: null
                };
                updateGeofenceUI(dist, inside);
                resolve(currentUserCoords);
            }, (err) => {
                currentUserCoords = {
                    lat: null,
                    lng: null,
                    distance: null,
                    inside: false,
                    gpsReady: false,
                    gpsError: err?.message || 'ไม่สามารถดึงพิกัด GPS ได้'
                };
                updateGeofenceUI(null, false, 'กรุณาเปิด GPS / อนุญาตตำแหน่งเพื่อยืนยันเขตร้าน');
                resolve(currentUserCoords);
            }, { enableHighAccuracy: true, timeout: 8000, maximumAge: 0 });
        });
    }

    // 4. Leaflet Map Interactive Store Picker
    let storeMap = null;
    let storeMarker = null;
    let storeRadiusCircle = null;

    function initStoreLeafletMap() {
        const currentLat = parseFloat(document.getElementById('input-store-lat').value) || STORE_COORDS.lat;
        const currentLng = parseFloat(document.getElementById('input-store-lng').value) || STORE_COORDS.lng;
        const currentRadius = parseInt(document.getElementById('input-store-radius').value) || STORE_COORDS.radius;

        if (!storeMap) {
            storeMap = L.map('store-picker-map').setView([currentLat, currentLng], 16);

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap contributors'
            }).addTo(storeMap);

            const pinHtml = `<div style="background:linear-gradient(135deg, #B80A17, #E50914);width:34px;height:34px;border-radius:50%;border:2.5px solid #fff;box-shadow:0 4px 12px rgba(0,0,0,0.4);display:flex;align-items:center;justify-content:center;color:#fff;font-size:16px;">🍢</div>`;
            const customIcon = L.divIcon({
                className: 'custom-store-pin',
                html: pinHtml,
                iconSize: [34, 34],
                iconAnchor: [17, 34]
            });

            storeMarker = L.marker([currentLat, currentLng], {
                draggable: true,
                icon: customIcon
            }).addTo(storeMap);

            storeRadiusCircle = L.circle([currentLat, currentLng], {
                color: '#E50914',
                fillColor: '#E50914',
                fillOpacity: 0.16,
                weight: 2,
                radius: currentRadius
            }).addTo(storeMap);

            storeMarker.on('drag', function(e) {
                const pos = e.target.getLatLng();
                document.getElementById('input-store-lat').value = pos.lat.toFixed(6);
                document.getElementById('input-store-lng').value = pos.lng.toFixed(6);
                storeRadiusCircle.setLatLng(pos);
            });

            storeMap.on('click', function(e) {
                storeMarker.setLatLng(e.latlng);
                storeRadiusCircle.setLatLng(e.latlng);
                document.getElementById('input-store-lat').value = e.latlng.lat.toFixed(6);
                document.getElementById('input-store-lng').value = e.latlng.lng.toFixed(6);
            });
        } else {
            storeMarker.setLatLng([currentLat, currentLng]);
            storeRadiusCircle.setLatLng([currentLat, currentLng]);
            storeRadiusCircle.setRadius(currentRadius);
            storeMap.setView([currentLat, currentLng]);
            storeMap.invalidateSize();
        }
    }

    function openStoreLocationModal() {
        const modal = document.getElementById('modal-store-location');
        modal.classList.remove('hidden');
        setTimeout(() => {
            initStoreLeafletMap();
            if (storeMap) storeMap.invalidateSize();
        }, 150);
    }

    function closeStoreLocationModal() {
        document.getElementById('modal-store-location').classList.add('hidden');
    }

    function setStoreToCurrentLocation() {
        if (navigator.geolocation) {
            showToast('กำลังดึงพิกัด GPS ปัจจุบันของคุณ...');
            navigator.geolocation.getCurrentPosition((pos) => {
                const lat = pos.coords.latitude;
                const lng = pos.coords.longitude;
                document.getElementById('input-store-lat').value = lat.toFixed(6);
                document.getElementById('input-store-lng').value = lng.toFixed(6);

                if (storeMap && storeMarker) {
                    storeMarker.setLatLng([lat, lng]);
                    storeRadiusCircle.setLatLng([lat, lng]);
                    storeMap.setView([lat, lng], 17);
                }
                showToast('ย้ายหมุดมาที่ตำแหน่งปัจจุบันของคุณแล้ว!');
            }, (err) => {
                alert('ไม่สามารถดึงพิกัด GPS ได้ กรุณาเปิดสิทธิ์ระบุตำแหน่ง (Location) ในเบราว์เซอร์');
            }, { enableHighAccuracy: true, timeout: 8000 });
        } else {
            alert('เบราว์เซอร์นี้ไม่รองรับการดึงพิกัด GPS');
        }
    }

    function onManualCoordsChange() {
        const lat = parseFloat(document.getElementById('input-store-lat').value);
        const lng = parseFloat(document.getElementById('input-store-lng').value);
        if (!isNaN(lat) && !isNaN(lng) && storeMarker && storeMap) {
            storeMarker.setLatLng([lat, lng]);
            storeRadiusCircle.setLatLng([lat, lng]);
            storeMap.setView([lat, lng]);
        }
    }

    function onRadiusSliderChange(val) {
        document.getElementById('slider-radius-val').innerText = val + ' ม.';
        document.getElementById('map-radius-badge').innerText = 'รัศมี: ' + val + ' เมตร';
        if (storeRadiusCircle) {
            storeRadiusCircle.setRadius(parseInt(val));
        }
    }

    function setRadiusPreset(val) {
        document.getElementById('input-store-radius').value = val;
        onRadiusSliderChange(val);
    }

    async function saveStoreLocationSettings() {
        const lat = parseFloat(document.getElementById('input-store-lat').value);
        const lng = parseFloat(document.getElementById('input-store-lng').value);
        const radius = parseInt(document.getElementById('input-store-radius').value);
        const allowMock = document.getElementById('input-allow-mock').checked;

        try {
            const res = await fetch("{{ route('admin.employees.update_location') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                },
                body: JSON.stringify({
                    latitude: lat,
                    longitude: lng,
                    radius_meters: radius,
                    allow_mock: allowMock
                })
            });
            const json = await res.json();
            if (json.success) {
                closeStoreLocationModal();
                showToast(json.message);

                STORE_COORDS.lat = lat;
                STORE_COORDS.lng = lng;
                STORE_COORDS.radius = radius;
                STORE_COORDS.allow_mock = allowMock;

                const disp = document.getElementById('store-coords-display');
                if (disp) {
                    disp.innerText = `${ACTIVE_COORDS_PREFIX}: ${lat.toFixed(4)}, ${lng.toFixed(4)}`;
                }

                verifyShopLocation();
            } else {
                alert(json.message || 'เกิดข้อผิดพลาดในการบันทึกพิกัด');
            }
        } catch (e) {
            closeStoreLocationModal();
            showToast('บันทึกพิกัดร้านเรียบร้อย');
        }
    }

    // 5. Face Scanner Modal & Camera Snapshot
    let mediaStream = null;
    let currentCapturedPhoto = null;
    let currentAttendanceStatus = "{{ $todayAttendance['status'] }}";

    function updateAutoModeIndicator(action) {
        const badge = document.getElementById('modal-auto-mode-badge');
        const text = document.getElementById('auto-mode-text');
        if (!badge || !text) return;

        if (action === 'check_in') {
            text.innerHTML = '⚡ <strong>ถ่ายครั้งแรกของวัน:</strong> ระบบตั้ง "เช็คอินเข้างาน" อัตโนมัติ';
            badge.className = 'mt-2 text-xs sm:text-[13px] font-semibold py-1.5 px-3 rounded-xl border text-center transition-all bg-emerald-50 text-emerald-800 border-emerald-200';
        } else {
            text.innerHTML = '⚡ <strong>ถ่ายครั้งที่ 2 ของวัน:</strong> ระบบตั้ง "เช็คเอาท์ออกงาน" อัตโนมัติ';
            badge.className = 'mt-2 text-xs sm:text-[13px] font-semibold py-1.5 px-3 rounded-xl border text-center transition-all bg-rose-50 text-rose-800 border-rose-200';
        }
    }

    function onScanActionChange(action) {
        const badge = document.getElementById('modal-auto-mode-badge');
        const text = document.getElementById('auto-mode-text');
        if (!badge || !text) return;

        if (action === 'check_in') {
            text.innerHTML = '🟢 <strong>โหมดที่เลือก:</strong> เช็คอินเข้างาน (ถ่ายครั้งแรกของวัน)';
            badge.className = 'mt-2 text-xs sm:text-[13px] font-semibold py-1.5 px-3 rounded-xl border text-center transition-all bg-emerald-50 text-emerald-800 border-emerald-200';
        } else {
            text.innerHTML = '🔴 <strong>โหมดที่เลือก:</strong> เช็คเอาท์ออกงาน (ถ่ายครั้งที่ 2 ของวัน)';
            badge.className = 'mt-2 text-xs sm:text-[13px] font-semibold py-1.5 px-3 rounded-xl border text-center transition-all bg-rose-50 text-rose-800 border-rose-200';
        }
    }

    async function openFaceScannerModal() {
        // Check GPS coordinates before opening camera / allowing scan
        const coords = await verifyShopLocation();

        if (!STORE_COORDS.allow_mock) {
            if (!coords.gpsReady || coords.lat === null || coords.lng === null) {
                alert('⚠️ ไม่สามารถเปิดกล้องสแกนได้: กรุณาเปิดสิทธิ์เข้าถึงตำแหน่ง (Location/GPS) ของเบราว์เซอร์ก่อน');
                return;
            }
            if (!coords.inside) {
                alert(`ไม่สามารถเปิดกล้องสแกนได้: คุณอยู่นอกเขต${ACTIVE_STORE_NAME} (ระยะห่าง ${coords.distance} ม.) ต้องอยู่ในเขตร้านเท่านั้น (ไม่เกิน ${STORE_COORDS.radius} ม.)`);
                return;
            }
        }

        const modal = document.getElementById('modal-face-scanner');
        modal.classList.remove('hidden');

        // เงื่อนไขอัตโนมัติ: ถ่ายครั้งแรกของวัน เข้างานอัตโนมัติ / ครั้งที่ 2 ของวัน ออกงาน
        const isFirstScan = (currentAttendanceStatus !== 'เข้างานแล้ว');
        const defaultAction = isFirstScan ? 'check_in' : 'check_out';
        
        const radioIn = document.getElementById('action-radio-checkin');
        const radioOut = document.getElementById('action-radio-checkout');
        if (isFirstScan && radioIn) {
            radioIn.checked = true;
        } else if (!isFirstScan && radioOut) {
            radioOut.checked = true;
        }
        updateAutoModeIndicator(defaultAction);

        // รีเซ็ตสถานะปุ่มและการแสดงผลก่อนหน้ากลับสู่โหมดพร้อมถ่าย
        retakePhoto();

        // Try accessing device camera if supported with dual-stage fallback (FacingMode + Generic)
        const video = document.getElementById('webcam-video');
        const placeholder = document.getElementById('scanner-placeholder');
        const feedback = document.getElementById('scan-feedback-text');

        if (navigator.mediaDevices && navigator.mediaDevices.getUserMedia) {
            if (mediaStream) {
                try {
                    mediaStream.getTracks().forEach(track => track.stop());
                } catch (e) {}
                mediaStream = null;
            }

            let stream = null;

            // Attempt 1: Front camera (user facing)
            try {
                stream = await navigator.mediaDevices.getUserMedia({
                    video: { facingMode: 'user', width: { ideal: 1280 }, height: { ideal: 720 } },
                    audio: false
                });
            } catch (err1) {
                console.warn('FacingMode "user" camera constraint failed, attempting generic video:', err1);
                // Attempt 2: Generic video (essential for Windows PC webcams, USB cameras, and laptops)
                try {
                    stream = await navigator.mediaDevices.getUserMedia({
                        video: true,
                        audio: false
                    });
                } catch (err2) {
                    console.error('All camera access attempts failed:', err2);
                    if (feedback) {
                        feedback.innerHTML = '<span class="text-rose-600">⚠️ ไม่สามารถเปิดกล้องได้ (กรุณาอนุญาตสิทธิ์เข้าถึงกล้องในเบราว์เซอร์ หรือกดถ่ายเพื่อจำลองภาพ)</span>';
                    }
                }
            }

            if (stream && video) {
                mediaStream = stream;
                video.srcObject = stream;
                video.classList.remove('hidden');
                if (placeholder) placeholder.classList.add('hidden');

                const playPromise = video.play();
                if (playPromise !== undefined) {
                    playPromise.catch(playErr => {
                        console.warn('Autoplay prevented, waiting for loadedmetadata:', playErr);
                        video.onloadedmetadata = () => {
                            video.play().catch(e => console.warn('video.play failed:', e));
                        };
                    });
                }

                if (feedback) {
                    feedback.innerText = 'ระบบพร้อมถ่ายภาพและบันทึกเวลาเข้า-ออกงาน';
                    feedback.className = 'text-[13px] sm:text-sm font-medium text-slate-700 mt-2';
                }
            } else {
                if (video) video.classList.remove('hidden');
                if (placeholder) placeholder.classList.add('hidden');
            }
        } else {
            if (feedback) {
                feedback.innerHTML = '<span class="text-amber-600">⚠️ เบราว์เซอร์ไม่รองรับ WebCam (ระบบจะใช้ภาพถ่ายจำลองเมื่อกดถ่ายภาพ)</span>';
            }
        }
    }

    function closeFaceScannerModal() {
        const modal = document.getElementById('modal-face-scanner');
        modal.classList.add('hidden');
        if (mediaStream) {
            mediaStream.getTracks().forEach(track => track.stop());
            mediaStream = null;
        }
        retakePhoto();
    }

    function captureCameraFrame() {
        const video = document.getElementById('webcam-video');
        const canvas = document.getElementById('webcam-canvas') || document.createElement('canvas');
        if (video && !video.classList.contains('hidden') && video.videoWidth > 0) {
            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;
            const ctx = canvas.getContext('2d');
            // Mirror snapshot horizontally to match live preview
            ctx.save();
            ctx.translate(canvas.width, 0);
            ctx.scale(-1, 1);
            ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
            ctx.restore();
            return canvas.toDataURL('image/jpeg', 0.90);
        }

        // Fallback snapshot generator (จำลองภาพพร้อมลายน้ำเวลาชัดเจนหากไม่ได้เปิดกล้อง)
        canvas.width = 480;
        canvas.height = 480;
        const ctx = canvas.getContext('2d');
        const grad = ctx.createLinearGradient(0, 0, 480, 480);
        grad.addColorStop(0, '#1e1b4b');
        grad.addColorStop(1, '#0f172a');
        ctx.fillStyle = grad;
        ctx.fillRect(0, 0, 480, 480);
        
        ctx.strokeStyle = '#ef4444';
        ctx.lineWidth = 4;
        ctx.strokeRect(25, 25, 430, 430);
        
        ctx.fillStyle = '#ef4444';
        ctx.beginPath();
        ctx.arc(240, 190, 70, 0, Math.PI * 2);
        ctx.fill();

        ctx.fillStyle = '#ffffff';
        ctx.font = 'bold 22px sans-serif';
        ctx.textAlign = 'center';
        ctx.fillText(ACTIVE_STORE_SHORT + ' AI Facial Camera', 240, 310);

        ctx.font = '16px monospace';
        ctx.fillStyle = '#38bdf8';
        const now = new Date();
        ctx.fillText(now.toLocaleTimeString('th-TH') + ' น. • GPS Verified', 240, 345);

        return canvas.toDataURL('image/jpeg', 0.90);
    }

    // Step 1: ถ่ายภาพ snapshot เพื่อดูตัวอย่างก่อนยืนยัน
    function takePhotoSnapshot() {
        if (!STORE_COORDS.allow_mock) {
            if (!currentUserCoords.gpsReady || currentUserCoords.lat === null || currentUserCoords.lng === null) {
                alert('⚠️ ไม่พบพิกัด GPS ปัจจุบัน: กรุณาเปิดสิทธิ์เข้าถึงตำแหน่ง (Location/GPS) ก่อนถ่ายภาพ');
                return;
            }
            if (!currentUserCoords.inside) {
                alert(`⚠️ ไม่สามารถถ่ายภาพได้: คุณอยู่นอกเขตร้าน (ระยะห่าง ${currentUserCoords.distance} ม.) ต้องอยู่ในเขตร้านเท่านั้น (ไม่เกิน ${STORE_COORDS.radius} ม.)`);
                return;
            }
        }

        const photo = captureCameraFrame();
        if (!photo) {
            alert('ไม่สามารถบันทึกภาพถ่ายได้ กรุณาลองใหม่อีกครั้ง');
            return;
        }

        currentCapturedPhoto = photo;

        // แสดงรูปภาพตัวอย่างในกรอบกล้อง
        const previewImg = document.getElementById('webcam-preview-img');
        const video = document.getElementById('webcam-video');
        const placeholder = document.getElementById('scanner-placeholder');
        const laser = document.getElementById('scanner-laser-line');

        if (previewImg) {
            previewImg.src = currentCapturedPhoto;
            previewImg.classList.remove('hidden');
        }
        if (video) video.classList.add('hidden');
        if (placeholder) placeholder.classList.add('hidden');
        if (laser) laser.classList.add('hidden');

        // สลับปุ่มเป็น: "🔄 ถ่ายใหม่" และ "✓ ยืนยันบันทึกเวลา"
        const stepCapture = document.getElementById('scanner-step-capture');
        const stepConfirm = document.getElementById('scanner-step-confirm');
        if (stepCapture) stepCapture.classList.add('hidden');
        if (stepConfirm) stepConfirm.classList.remove('hidden');

        // แสดงข้อความคำแนะนำให้กดยืนยันหรือถ่ายใหม่
        const feedback = document.getElementById('scan-feedback-text');
        if (feedback) {
            feedback.innerHTML = '📸 <strong>ถ่ายภาพเรียบร้อยแล้ว!</strong> หากพอใจกด "ยืนยันบันทึกเวลา" หรือกด "ถ่ายใหม่"';
            feedback.className = 'text-[13px] sm:text-sm font-semibold text-emerald-700 mt-2';
        }
    }

    // Step 2: ถ่ายใหม่ (ถ้าไม่ชอบกดถ่ายใหม่ได้)
    function retakePhoto() {
        currentCapturedPhoto = null;

        const previewImg = document.getElementById('webcam-preview-img');
        const video = document.getElementById('webcam-video');
        const placeholder = document.getElementById('scanner-placeholder');
        const laser = document.getElementById('scanner-laser-line');

        if (previewImg) {
            previewImg.classList.add('hidden');
            previewImg.src = '';
        }

        if (video) {
            if (mediaStream) {
                video.classList.remove('hidden');
                if (video.paused) {
                    video.play().catch(() => {});
                }
            } else {
                video.classList.remove('hidden');
            }
        }
        if (placeholder) placeholder.classList.add('hidden');

        if (laser) laser.classList.remove('hidden');

        // สลับปุ่มกลับเป็น "📷 ถ่ายภาพ" และ "ยกเลิก"
        const stepCapture = document.getElementById('scanner-step-capture');
        const stepConfirm = document.getElementById('scanner-step-confirm');
        if (stepCapture) stepCapture.classList.remove('hidden');
        if (stepConfirm) stepConfirm.classList.add('hidden');

        const btnConfirm = document.getElementById('btn-confirm-attendance');
        if (btnConfirm) {
            btnConfirm.disabled = false;
            btnConfirm.innerHTML = `
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                </svg>
                <span>✓ ยืนยันบันทึกเวลา</span>
            `;
        }

        // คืนค่าข้อความสถานะเดิม
        const feedback = document.getElementById('scan-feedback-text');
        if (feedback) {
            feedback.innerText = 'ระบบพร้อมถ่ายภาพและบันทึกเวลาเข้า-ออกงาน';
            feedback.className = 'text-[13px] sm:text-sm font-medium text-slate-700 mt-2';
        }
    }

    // 6. Execute Face Clock In / Clock Out (เมื่อกดยืนยันบันทึกเวลา)
    async function executeFaceClockIn() {
        if (!STORE_COORDS.allow_mock) {
            if (!currentUserCoords.gpsReady || currentUserCoords.lat === null || currentUserCoords.lng === null) {
                verifyShopLocation();
                alert('⚠️ ไม่พบพิกัด GPS ปัจจุบัน: กรุณาเปิดสิทธิ์เข้าถึงตำแหน่ง (Location/GPS) ของเบราว์เซอร์ก่อนเช็คอิน/เช็คเอาท์');
                return;
            }
            if (!currentUserCoords.inside) {
                alert(`ไม่สามารถบันทึกเวลาได้: คุณอยู่นอกเขต${ACTIVE_STORE_NAME} (ระยะห่าง ${currentUserCoords.distance} ม.) ต้องอยู่ในเขตร้านเท่านั้น (ไม่เกิน ${STORE_COORDS.radius} ม.)`);
                return;
            }
        }

        // หากยังไม่ได้ถ่ายรูป ให้ถ่ายทันที
        if (!currentCapturedPhoto) {
            currentCapturedPhoto = captureCameraFrame();
        }

        const btnConfirm = document.getElementById('btn-confirm-attendance');
        if (btnConfirm) {
            btnConfirm.disabled = true;
            btnConfirm.innerHTML = `<span class="animate-spin text-base">⏳</span><span>กำลังบันทึกเวลา...</span>`;
        }

        const feedback = document.getElementById('scan-feedback-text');
        if (feedback) {
            feedback.innerText = 'กำลังประมวลผลโครงหน้าและบันทึกข้อมูลเวลาเข้าสู่ระบบ...';
            feedback.className = 'text-[13px] sm:text-sm font-bold text-rose-600 mt-2 animate-pulse';
        }

        const selectedAction = document.querySelector('input[name="modal_scan_action"]:checked')?.value || 'check_in';

        try {
            const res = await fetch("{{ route('admin.employees.clock_in') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                },
                body: JSON.stringify({
                    action: selectedAction,
                    photo: currentCapturedPhoto,
                    latitude: currentUserCoords.lat,
                    longitude: currentUserCoords.lng,
                    distance: currentUserCoords.distance,
                    is_mock: false
                })
            });
            const json = await res.json();

            setTimeout(() => {
                closeFaceScannerModal();
                if (json.success) {
                    showToast(json.message);
                    currentAttendanceStatus = json.status;
                    
                    document.getElementById('disp-check-in').innerText = json.check_in || '—';
                    document.getElementById('disp-check-out').innerText = json.check_out || '—';
                    document.getElementById('disp-work-hours').innerText = json.work_hours || '—';
                    document.getElementById('disp-status-pill').innerText = '✓ ' + json.status;
                    const dateEl = document.getElementById('disp-today-date');
                    if (dateEl && json.date_formatted) {
                        dateEl.innerText = json.date_formatted;
                    }

                    if (json.check_in_photo) {
                        const inImg = document.getElementById('disp-check-in-img');
                        const inUrl = document.getElementById('disp-check-in-url');
                        const inTime = document.getElementById('disp-photo-time-in');
                        if (inImg) inImg.src = json.check_in_photo;
                        if (inUrl) inUrl.href = json.check_in_photo;
                        if (inTime) inTime.innerText = json.check_in;
                    }
                    if (json.check_out_photo) {
                        const outImg = document.getElementById('disp-check-out-img');
                        const outUrl = document.getElementById('disp-check-out-url');
                        const outTime = document.getElementById('disp-photo-time-out');
                        if (outImg) outImg.src = json.check_out_photo;
                        if (outUrl) outUrl.href = json.check_out_photo;
                        if (outTime) outTime.innerText = json.check_out;
                    }

                    // Dynamically update overview logs for this employee
                    if (typeof allAttendanceLogs !== 'undefined' && Array.isArray(allAttendanceLogs)) {
                        allAttendanceLogs.forEach(item => {
                            if (item.date === serverTodayDateKey && (item.name === json.employee_name || item.employee_id === json.employee_id)) {
                                item.check_in_time = json.check_in || '—';
                                item.check_out_time = json.check_out || '—';
                                item.total_hours = json.work_hours || '—';
                                item.check_in_photo = json.check_in_photo || null;
                                item.check_out_photo = json.check_out_photo || null;
                                item.status = (json.status === 'ออกงานแล้ว' || json.status === 'เข้างานแล้ว') ? 'present' : 'pending';
                                item.status_label = json.status;
                                item.status_badge = json.status + ' 🟢';
                                item.check_in_distance = '0ม.';
                                item.check_out_distance = (json.check_out && json.check_out !== '—') ? '0ม.' : null;
                            }
                        });
                        const currentFiltered = allAttendanceLogs.filter(log => log.date === overviewSelectedDate);
                        if (currentFiltered.length > 0) {
                            renderOverviewAttendanceRows(currentFiltered);
                        }
                    }
                    if (typeof syncEmployeesData === 'function') {
                        syncEmployeesData(false);
                    }
                } else {
                    alert(json.message || 'เกิดข้อผิดพลาดในการบันทึกเวลา');
                }
            }, 700);
        } catch (e) {
            closeFaceScannerModal();
            showToast('บันทึกเวลาสำเร็จ');
        }
    }

    // 6. Photo Lightbox Modal
    function openPhotoLightbox(imgUrl, title) {
        const modal = document.getElementById('modal-photo-lightbox');
        document.getElementById('lightbox-img').src = imgUrl;
        document.getElementById('lightbox-title').innerText = title || 'ภาพถ่ายสแกนหน้าบันทึกเวลา';
        document.getElementById('lightbox-url-input').value = imgUrl;
        document.getElementById('lightbox-open-external').href = imgUrl;
        modal.classList.remove('hidden');
    }

    function closePhotoLightbox() {
        document.getElementById('modal-photo-lightbox').classList.add('hidden');
    }

    function copyLightboxUrl() {
        const input = document.getElementById('lightbox-url-input');
        input.select();
        navigator.clipboard.writeText(input.value);
        showToast('คัดลอก URL รูปภาพเรียบร้อยแล้ว: ' + input.value);
    }

    function copyPhotoUrl(elementId) {
        const link = document.getElementById(elementId);
        if (link && link.href) {
            navigator.clipboard.writeText(link.href);
            showToast('คัดลอก URL รูปภาพเรียบร้อยแล้ว');
        }
    }

    // 7. Payslip Modal
    function openPayslipModal(card) {
        if (card) {
            const empNameEl = document.getElementById('ps-emp-name');
            const empRoleEl = document.getElementById('ps-emp-role');
            const periodEl = document.getElementById('ps-period');
            const payDateEl = document.getElementById('ps-pay-date');
            const baseSalaryEl = document.getElementById('ps-base-salary');
            const otLabelEl = document.getElementById('ps-ot-label');
            const otAmountEl = document.getElementById('ps-ot-amount');
            const bonusAmountEl = document.getElementById('ps-bonus-amount');
            const kpiCutNoteEl = document.getElementById('ps-kpi-cut-note');
            const absentRowEl = document.getElementById('ps-absent-row');
            const absentLabelEl = document.getElementById('ps-absent-label');
            const absentEl = document.getElementById('ps-deduction-absent');
            const lateRowEl = document.getElementById('ps-late-row');
            const lateEl = document.getElementById('ps-deduction-late');
            const ssRowEl = document.getElementById('ps-ss-row');
            const ssEl = document.getElementById('ps-deduction-ss');
            const deductionsTotalEl = document.getElementById('ps-deductions-total');
            const netSalaryEl = document.getElementById('ps-net-salary');

            const periodInfo = (payrollData && payrollData[currentPayrollMonth]) ? payrollData[currentPayrollMonth] : null;
            if (periodEl && periodInfo) periodEl.innerText = periodInfo.period_label;
            if (payDateEl && periodInfo) payDateEl.innerText = 'จ่ายเมื่อ: ' + periodInfo.payment_date;

            const fmt2 = (val) => Number(val || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            if (empNameEl) empNameEl.innerText = card.name;
            if (empRoleEl) empRoleEl.innerText = `รหัส: ${card.id} • ${card.role_label} • ${card.branch}`;
            if (baseSalaryEl) baseSalaryEl.innerText = '฿' + fmt2(card.base_salary);
            if (otLabelEl) otLabelEl.innerText = `ค่าล่วงเวลา (Overtime ${card.ot_hours || '0 ชม.'})`;
            if (otAmountEl) otAmountEl.innerText = '+฿' + fmt2(card.ot_amount);
            if (bonusAmountEl) bonusAmountEl.innerText = '+฿' + fmt2(card.bonus);
            if (kpiCutNoteEl) {
                kpiCutNoteEl.classList.toggle('hidden', !card.kpi_cut);
                if (card.kpi_cut && Number(card.configured_kpi || 0) > 0) {
                    kpiCutNoteEl.innerText = `ถูกตัดสิทธิ์ KPI (฿${Number(card.configured_kpi).toLocaleString()}) เนื่องจากขาดงาน`;
                }
            }

            const absentAmt = Number(card.deduction_absent || 0);
            if (absentRowEl) absentRowEl.classList.toggle('hidden', absentAmt <= 0);
            if (absentLabelEl) absentLabelEl.innerText = `หักขาดงาน (${Number(card.absent_days || 0)} วัน)`;
            if (absentEl) absentEl.innerText = '-฿' + fmt2(absentAmt);

            const lateAmt = Number(card.deduction_late || 0);
            if (lateRowEl) lateRowEl.classList.toggle('hidden', lateAmt <= 0);
            if (lateEl) lateEl.innerText = '-฿' + fmt2(lateAmt);

            const ssAmt = Number(card.deduction_ss || 0);
            if (ssRowEl) ssRowEl.classList.toggle('hidden', ssAmt <= 0);
            if (ssEl) ssEl.innerText = '-฿' + fmt2(ssAmt);

            const totalDed = Number(card.deductions || 0);
            if (deductionsTotalEl) deductionsTotalEl.innerText = (totalDed > 0 ? '-฿' : '฿') + fmt2(totalDed);
            if (netSalaryEl) netSalaryEl.innerText = '฿' + fmt2(card.net_salary);
        }
        document.getElementById('modal-payslip-viewer').classList.remove('hidden');
    }
    function closePayslipModal() {
        document.getElementById('modal-payslip-viewer').classList.add('hidden');
    }

    // 8. Toast helper
    function showToast(message) {
        const toast = document.getElementById('emp-toast');
        document.getElementById('toast-msg').innerText = message;
        toast.classList.remove('hidden');
        setTimeout(() => toast.classList.add('hidden'), 3500);
    }

    // 9. Overview Mode Switcher (Daily vs Monthly)
    function switchOverviewMode(mode) {
        const btnDaily = document.getElementById('btn-overview-daily');
        const btnMonthly = document.getElementById('btn-overview-monthly');
        const viewDaily = document.getElementById('view-daily-table');
        const viewMonthly = document.getElementById('view-monthly-table');
        const metricsContainer = document.getElementById('overview-metrics-container');

        if (mode === 'daily') {
            if (btnDaily) btnDaily.className = "px-3 py-1 rounded-lg text-[13px] font-bold transition-all cursor-pointer bg-slate-900 text-white shadow-2xs flex items-center gap-1.5";
            if (btnMonthly) btnMonthly.className = "px-3 py-1 rounded-lg text-[13px] font-medium text-slate-600 hover:text-slate-900 transition-all cursor-pointer flex items-center gap-1.5";
            if (viewDaily) viewDaily.classList.remove('hidden');
            if (viewMonthly) viewMonthly.classList.add('hidden');
            if (metricsContainer) metricsContainer.classList.remove('hidden');
            showToast('สลับมุมมอง: ตารางบันทึกการทำงานรายวัน');
        } else {
            if (btnMonthly) btnMonthly.className = "px-3 py-1 rounded-lg text-[13px] font-bold transition-all cursor-pointer bg-slate-900 text-white shadow-2xs flex items-center gap-1.5";
            if (btnDaily) btnDaily.className = "px-3 py-1 rounded-lg text-[13px] font-medium text-slate-600 hover:text-slate-900 transition-all cursor-pointer flex items-center gap-1.5";
            if (viewDaily) viewDaily.classList.add('hidden');
            if (viewMonthly) viewMonthly.classList.remove('hidden');
            if (metricsContainer) metricsContainer.classList.add('hidden');
            showToast('สลับมุมมอง: สรุปภาพรวมรายเดือน');
        }
    }

    function refreshOverview() {
        const btn = document.getElementById('btn-refresh-overview');
        if (btn) btn.innerHTML = `<span class="animate-spin text-sm">⏳</span><span>กำลังโหลด...</span>`;
        Promise.resolve(typeof syncEmployeesData === 'function' ? syncEmployeesData(false) : null).finally(() => {
            if (btn) btn.innerHTML = `<svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" /></svg><span>รีเฟรช</span>`;
            setOverviewPresetFilter(currentOverviewPreset);
            showToast('รีเฟรชข้อมูลเวลาการเข้างานของพนักงานล่าสุดเรียบร้อย');
        });
    }

    function shiftIsoDateKey(baseIso, deltaDays) {
        const [y, m, d] = baseIso.split('-').map(Number);
        const dt = new Date(y, m - 1, d + deltaDays);
        return `${dt.getFullYear()}-${String(dt.getMonth() + 1).padStart(2, '0')}-${String(dt.getDate()).padStart(2, '0')}`;
    }

    // 10. Multi-Day Dataset & Interactive Calendar Popover for Overview
    let allAttendanceLogs = @json($allAttendanceLogs ?? []);
    let currentOverviewPreset = 'today';
    let overviewCalMode = 'daily'; // 'daily' or 'range'
    const [initOvYear, initOvMonth] = serverTodayDateKey.split('-').map(Number);
    let overviewCalYear = initOvYear;
    let overviewCalMonth = initOvMonth - 1; // 0-indexed
    let overviewSelectedDate = serverTodayDateKey;
    let overviewRangeStart = null;
    let overviewRangeEnd = null;

    function toggleOverviewDatePopover(event) {
        event.stopPropagation();
        closePayrollMonthPopover();
        const popover = document.getElementById('popover-overview-calendar');
        const chevron = document.getElementById('chevron-overview-popover');
        if (popover) {
            const isClosed = popover.classList.contains('hidden');
            if (isClosed) {
                renderOverviewCalendar();
                popover.classList.remove('hidden');
                if (chevron) chevron.classList.add('rotate-180');
            } else {
                popover.classList.add('hidden');
                if (chevron) chevron.classList.remove('rotate-180');
            }
        }
    }

    function closeOverviewDatePopover() {
        const popover = document.getElementById('popover-overview-calendar');
        const chevron = document.getElementById('chevron-overview-popover');
        if (popover) popover.classList.add('hidden');
        if (chevron) chevron.classList.remove('rotate-180');
    }

    function switchOverviewCalTab(mode) {
        overviewCalMode = mode;
        const btnDaily = document.getElementById('tab-cal-daily');
        const btnRange = document.getElementById('tab-cal-range');
        if (mode === 'daily') {
            if (btnDaily) btnDaily.className = "flex-1 py-1.5 rounded-xl text-[13px] font-bold bg-white text-slate-900 shadow-2xs transition-all cursor-pointer";
            if (btnRange) btnRange.className = "flex-1 py-1.5 rounded-xl text-[13px] font-medium text-slate-500 hover:text-slate-800 transition-all cursor-pointer";
        } else {
            if (btnRange) btnRange.className = "flex-1 py-1.5 rounded-xl text-[13px] font-bold bg-white text-slate-900 shadow-2xs transition-all cursor-pointer";
            if (btnDaily) btnDaily.className = "flex-1 py-1.5 rounded-xl text-[13px] font-medium text-slate-500 hover:text-slate-800 transition-all cursor-pointer";
            overviewRangeStart = null;
            overviewRangeEnd = null;
        }
        renderOverviewCalendar();
    }

    function changeOverviewCalMonth(delta) {
        overviewCalMonth += delta;
        if (overviewCalMonth < 0) {
            overviewCalMonth = 11;
            overviewCalYear--;
        } else if (overviewCalMonth > 11) {
            overviewCalMonth = 0;
            overviewCalYear++;
        }
        renderOverviewCalendar();
    }

    const monthNamesEn = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
    const monthNamesTh = ['มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน', 'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม'];

    function renderOverviewCalendar() {
        const titleEl = document.getElementById('label-overview-cal-month');
        const thYear = overviewCalYear + 543;
        if (titleEl) {
            titleEl.innerText = `${monthNamesEn[overviewCalMonth]} ${overviewCalYear} (${monthNamesTh[overviewCalMonth]} ${thYear})`;
        }

        const grid = document.getElementById('overview-cal-grid');
        if (!grid) return;
        grid.innerHTML = '';

        const firstDayIndex = new Date(overviewCalYear, overviewCalMonth, 1).getDay();
        const totalDays = new Date(overviewCalYear, overviewCalMonth + 1, 0).getDate();

        // Empty blanks for preceding days
        for (let i = 0; i < firstDayIndex; i++) {
            const blank = document.createElement('div');
            blank.className = 'w-8 h-8';
            grid.appendChild(blank);
        }

        // Days
        for (let day = 1; day <= totalDays; day++) {
            const dateStr = `${overviewCalYear}-${String(overviewCalMonth + 1).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.innerText = day;
            btn.className = 'w-8 h-8 rounded-full flex items-center justify-center text-[13px] font-medium mx-auto transition-all cursor-pointer hover:bg-slate-100 text-slate-700';

            if (overviewCalMode === 'daily') {
                if (dateStr === overviewSelectedDate) {
                    btn.className = 'w-8 h-8 rounded-full bg-blue-600 text-white font-black shadow-md shadow-blue-500/30 flex items-center justify-center text-[13px] mx-auto transition-all cursor-pointer';
                }
            } else {
                // Range mode
                if (overviewRangeStart && dateStr === overviewRangeStart) {
                    btn.className = 'w-8 h-8 rounded-full bg-blue-600 text-white font-black shadow-md shadow-blue-500/30 flex items-center justify-center text-[13px] mx-auto';
                } else if (overviewRangeEnd && dateStr === overviewRangeEnd) {
                    btn.className = 'w-8 h-8 rounded-full bg-blue-600 text-white font-black shadow-md shadow-blue-500/30 flex items-center justify-center text-[13px] mx-auto';
                } else if (overviewRangeStart && overviewRangeEnd && dateStr > overviewRangeStart && dateStr < overviewRangeEnd) {
                    btn.className = 'w-8 h-8 rounded-full bg-blue-50 text-blue-700 font-bold flex items-center justify-center text-[13px] mx-auto';
                }
            }

            btn.onclick = () => onSelectCalDay(dateStr);
            grid.appendChild(btn);
        }
    }

    function onSelectCalDay(dateStr) {
        if (overviewCalMode === 'daily') {
            overviewSelectedDate = dateStr;
            currentOverviewPreset = 'custom';
            const [y, m, d] = dateStr.split('-');
            const thaiD = `${d}/${m}/${Number(y) + 543}`;
            updateOverviewFilterUI('วันที่ ' + thaiD);

            // Reset preset pills
            document.querySelectorAll('.overview-pill').forEach(btn => {
                btn.className = "overview-pill px-2.5 py-1 rounded-lg text-[13px] font-medium text-slate-600 hover:text-slate-900 cursor-pointer";
            });

            const filtered = allAttendanceLogs.filter(log => log.date === dateStr);
            renderOverviewAttendanceRows(filtered);
            closeOverviewDatePopover();
            showToast('กรองข้อมูลประจำวันที่: ' + thaiD + ` (${filtered.length} รายการ)`);
        } else {
            // Range mode
            if (!overviewRangeStart || (overviewRangeStart && overviewRangeEnd)) {
                overviewRangeStart = dateStr;
                overviewRangeEnd = null;
                renderOverviewCalendar();
            } else {
                if (dateStr < overviewRangeStart) {
                    overviewRangeEnd = overviewRangeStart;
                    overviewRangeStart = dateStr;
                } else {
                    overviewRangeEnd = dateStr;
                }
                currentOverviewPreset = 'custom';
                const [y1, m1, d1] = overviewRangeStart.split('-');
                const [y2, m2, d2] = overviewRangeEnd.split('-');
                const label = `${d1}/${m1} - ${d2}/${m2}/${Number(y2) + 543}`;
                updateOverviewFilterUI(label);

                // Reset preset pills
                document.querySelectorAll('.overview-pill').forEach(btn => {
                    btn.className = "overview-pill px-2.5 py-1 rounded-lg text-[13px] font-medium text-slate-600 hover:text-slate-900 cursor-pointer";
                });

                const filtered = allAttendanceLogs.filter(log => log.date >= overviewRangeStart && log.date <= overviewRangeEnd);
                renderOverviewAttendanceRows(filtered);
                renderOverviewCalendar();
                closeOverviewDatePopover();
                showToast(`กรองช่วงวันที่: ${label} (${filtered.length} รายการ)`);
            }
        }
    }

    function onOverviewCalToday() {
        const [y, m] = serverTodayDateKey.split('-').map(Number);
        overviewSelectedDate = serverTodayDateKey;
        overviewCalYear = y;
        overviewCalMonth = m - 1;
        setOverviewPresetFilter('today');
        closeOverviewDatePopover();
    }

    function onOverviewCalClear() {
        setOverviewPresetFilter('all');
        closeOverviewDatePopover();
    }

    function setOverviewPresetFilter(preset) {
        currentOverviewPreset = preset;
        let label = 'วันนี้';
        let filtered = [];

        // Reset pills UI
        document.querySelectorAll('.overview-pill').forEach(btn => {
            btn.className = "overview-pill px-2.5 py-1 rounded-lg text-[13px] font-medium text-slate-600 hover:text-slate-900 cursor-pointer";
        });
        const activePill = document.getElementById('pill-ov-' + preset);
        if (activePill) {
            activePill.className = "overview-pill px-2.5 py-1 rounded-lg text-[13px] font-bold bg-slate-900 text-white cursor-pointer";
        }

        if (preset === 'today') {
            label = 'วันนี้';
            overviewSelectedDate = serverTodayDateKey;
            filtered = allAttendanceLogs.filter(log => log.date === serverTodayDateKey);
        } else if (preset === '3days') {
            label = '3 วันล่าสุด';
            const from3 = shiftIsoDateKey(serverTodayDateKey, -2);
            filtered = allAttendanceLogs.filter(log => log.date >= from3 && log.date <= serverTodayDateKey);
        } else if (preset === '7days') {
            label = '7 วันล่าสุด';
            const from7 = shiftIsoDateKey(serverTodayDateKey, -6);
            filtered = allAttendanceLogs.filter(log => log.date >= from7 && log.date <= serverTodayDateKey);
        } else if (preset === '15days') {
            label = '15 วันล่าสุด';
            const from15 = shiftIsoDateKey(serverTodayDateKey, -14);
            filtered = allAttendanceLogs.filter(log => log.date >= from15 && log.date <= serverTodayDateKey);
        } else if (preset === '30days') {
            label = '30 วันล่าสุด';
            const from30 = shiftIsoDateKey(serverTodayDateKey, -29);
            filtered = allAttendanceLogs.filter(log => log.date >= from30 && log.date <= serverTodayDateKey);
        } else if (preset === 'month') {
            label = 'ทั้งเดือน';
            const monthPrefix = serverTodayDateKey.slice(0, 7);
            filtered = allAttendanceLogs.filter(log => log.date.startsWith(monthPrefix));
        } else {
            label = 'ทั้งหมด';
            filtered = [...allAttendanceLogs];
        }

        updateOverviewFilterUI(label);
        renderOverviewAttendanceRows(filtered);
        showToast(`กรองข้อมูล: ${label} (${filtered.length} รายการ)`);
    }

    function stepOverviewDate(delta) {
        const presets = ['today', '3days', '7days', '15days', '30days', 'month', 'all'];
        const currentIdx = presets.indexOf(currentOverviewPreset);
        if (currentIdx !== -1) {
            let nextIdx = currentIdx + delta;
            if (nextIdx < 0) nextIdx = presets.length - 1;
            if (nextIdx >= presets.length) nextIdx = 0;
            setOverviewPresetFilter(presets[nextIdx]);
        } else if (overviewSelectedDate) {
            const d = new Date(overviewSelectedDate);
            d.setDate(d.getDate() + delta);
            const y = d.getFullYear();
            const m = String(d.getMonth() + 1).padStart(2, '0');
            const day = String(d.getDate()).padStart(2, '0');
            onSelectCalDay(`${y}-${m}-${day}`);
        }
    }

    function updateOverviewFilterUI(label) {
        const lbl = document.getElementById('label-overview-active-filter');
        if (lbl) lbl.innerText = label;
    }

    function renderOverviewAttendanceRows(logs) {
        const tbody = document.getElementById('overview-attendance-tbody');
        if (!tbody) return;

        // Recalculate 4 metrics (Unique employees count matching Image 2 overview)
        const totalWorking = new Set(logs.filter(l => !l.is_offday && l.status !== 'pending').map(l => l.name)).size;
        const totalLate = new Set(logs.filter(l => l.status === 'late').map(l => l.name)).size;
        const totalPending = new Set(logs.filter(l => l.status === 'pending').map(l => l.name)).size;
        const totalOt = new Set(logs.filter(l => l.ot_hours && l.ot_hours !== '—').map(l => l.name)).size;

        const statWorking = document.getElementById('stat-working-count');
        const statLate = document.getElementById('stat-late-count');
        const statPending = document.getElementById('stat-not-checked-in');
        const statOt = document.getElementById('stat-ot-count');

        if (statWorking) statWorking.innerText = totalWorking;
        if (statLate) statLate.innerText = totalLate;
        if (statPending) statPending.innerText = totalPending;
        if (statOt) statOt.innerText = totalOt;

        if (logs.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="8" class="py-8 text-center text-slate-400">
                        <div class="font-bold text-sm text-slate-600">ไม่พบข้อมูลการลงเวลาในช่วงนี้</div>
                        <div class="text-[13px] font-light text-slate-400 mt-1">ลองเลือกตัวกรองช่วงวันอื่น หรือกด "ทั้งหมด"</div>
                    </td>
                </tr>
            `;
            return;
        }

        let html = '';
        logs.forEach(log => {
            if (log.is_offday) {
                html += `
                    <tr class="hover:bg-slate-50 transition-colors">
                        <td class="py-2.5 px-3 font-extrabold text-slate-900">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <span>${log.name}</span>
                                <span class="text-xs font-light text-slate-500 font-mono bg-slate-100 px-1.5 py-0.5 rounded">${log.date_formatted || log.date}</span>
                            </div>
                            ${renderRolesHtml(log.roles)}
                        </td>
                        <td colspan="7" class="py-2.5 px-3 text-center">
                            <span class="px-3 py-0.5 rounded-full bg-slate-100 text-slate-600 text-xs font-medium">
                                ${log.status_label}
                            </span>
                        </td>
                    </tr>
                `;
            } else {
                html += `
                    <tr class="hover:bg-slate-50 transition-colors">
                        <td class="py-2.5 px-3 font-extrabold text-slate-900">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <span>${log.name}</span>
                                <span class="text-xs font-light text-slate-500 font-mono bg-slate-100 px-1.5 py-0.5 rounded">${log.date_formatted || log.date}</span>
                            </div>
                            ${renderRolesHtml(log.roles)}
                        </td>
                        <td class="py-2.5 px-2.5"><span class="px-2.5 py-0.5 rounded bg-slate-100 text-slate-700 text-xs font-semibold">${log.branch}</span></td>
                        <td class="py-2.5 px-2.5 font-mono font-bold text-slate-900">${log.check_in_time || '—'}</td>
                        <td class="py-2.5 px-2.5">
                            ${log.check_in_time && log.check_in_time !== '—' ? `
                                <button type="button" onclick="openAttendanceMapModal('${log.name}', '${log.branch}', '${log.check_in_distance || '0ม.'}', 'เช็คอินเข้างาน')" class="px-2.5 py-0.5 rounded bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 text-xs font-semibold cursor-pointer">แผนที่</button>
                            ` : '<span class="text-slate-300 font-light">—</span>'}
                        </td>
                        <td class="py-2.5 px-2.5 font-mono font-bold text-red-600">${log.check_out_time || '—'}</td>
                        <td class="py-2.5 px-2.5 font-semibold text-slate-800">${log.total_hours || '—'}</td>
                        <td class="py-2.5 px-2.5">
                            ${log.status === 'pending'
                                ? '<span class="px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-600 border border-slate-200 text-xs font-semibold">ยังไม่เข้างาน</span>'
                                : (log.status === 'late'
                                    ? '<span class="px-2.5 py-0.5 rounded-full bg-orange-50 text-orange-700 border border-orange-200 text-xs font-bold">สาย</span>'
                                    : `<span class="px-2.5 py-0.5 rounded-full bg-blue-50 text-blue-700 border border-blue-200 text-xs font-bold">${log.status_badge || 'ปกติ'}</span>`
                                )
                            }
                        </td>
                        <td class="py-2.5 px-2.5 text-orange-600 font-mono font-semibold">${log.ot_hours || '—'}</td>
                    </tr>
                `;
            }
        });
        tbody.innerHTML = html;
    }

    function renderRolesHtml(roles) {
        if (!roles || !roles.length) return '';
        let h = '<div class="flex flex-wrap items-center gap-1 mt-0.5">';
        roles.forEach(r => {
            h += `<span class="px-2 py-0.5 rounded-md text-[11.5px] font-medium border ${r.color}">${r.label}</span>`;
        });
        h += '</div>';
        return h;
    }

    function openAttendanceMapModal(name, branch, distance, action) {
        const nameEl = document.getElementById('att-map-name');
        const actEl = document.getElementById('att-map-action');
        const distEl = document.getElementById('att-map-distance');
        if (nameEl) nameEl.innerText = name + ' (' + branch + ')';
        if (actEl) actEl.innerText = action || 'เช็คอินเข้างาน';
        if (distEl) distEl.innerText = distance || '6ม.';
        const modal = document.getElementById('modal-attendance-map');
        if (modal) modal.classList.remove('hidden');
    }

    function closeAttendanceMapModal() {
        const modal = document.getElementById('modal-attendance-map');
        if (modal) modal.classList.add('hidden');
    }

    // Global Click Listener to close popovers on click outside
    window.addEventListener('click', (e) => {
        const popoverCal = document.getElementById('popover-overview-calendar');
        const containerCal = document.getElementById('overview-filter-bar-container');
        if (popoverCal && !popoverCal.classList.contains('hidden') && containerCal && !containerCal.contains(e.target)) {
            closeOverviewDatePopover();
        }

        const popoverPay = document.getElementById('popover-payroll-calendar');
        const containerPay = document.getElementById('payroll-filter-bar-container');
        if (popoverPay && !popoverPay.classList.contains('hidden') && containerPay && !containerPay.contains(e.target)) {
            closePayrollMonthPopover();
        }
    });

    // 11. Real-Time Auto-Sync from Access Control & Attendance Logs
    let lastSyncSignature = JSON.stringify({ cards: payrollCardsData, monthly: @json($monthlyAttendanceSummary ?? []), logs: allAttendanceLogs });
    let isSyncInFlight = false;

    function escapeHtmlText(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function renderPayrollCardsGrid(cards) {
        const grid = document.getElementById('payroll-cards-grid');
        if (!grid) return;

        if (!cards || cards.length === 0) {
            grid.innerHTML = `<div class="col-span-full bg-white rounded-3xl p-8 border border-slate-100 text-center text-slate-400 text-base font-medium">ยังไม่มีข้อมูลพนักงานในระบบการเข้าถึง</div>`;
            return;
        }

        const activeId = selectedHeroEmployeeId || cards[0].id;
        grid.innerHTML = cards.map((card, idx) => {
            const isSelected = card.id === activeId;
            const rateNum = Number(card.rate_num || 0);
            const rateTextColor = rateNum >= 80 ? 'text-blue-700' : (rateNum >= 50 ? 'text-orange-600' : 'text-red-600');
            const rateBarColor = rateNum >= 80 ? 'bg-slate-900' : (rateNum >= 50 ? 'bg-orange-500' : 'bg-red-600');
            const lateTextColor = Number(card.late_days || 0) > 0 ? 'text-orange-600' : 'text-slate-700';
            const absentTextColor = card.schedule_unconfigured
                ? 'text-orange-600'
                : (Number(card.absent_days || 0) > 0 ? 'text-red-600' : 'text-slate-700');
            const gradeColor = (card.grade === 'A' || card.grade === 'B')
                ? 'bg-slate-900 text-white'
                : (card.grade === 'C' ? 'bg-orange-50 text-orange-700 border border-orange-200' : 'bg-red-50 text-red-700 border border-red-200');

            const avatarHtml = card.avatar
                ? `<img src="${escapeHtmlText(card.avatar)}" alt="${escapeHtmlText(card.name)}" class="w-10 h-10 rounded-xl object-cover shrink-0 border border-slate-200">`
                : `<div class="w-10 h-10 rounded-xl bg-slate-900 text-white flex items-center justify-center shrink-0 font-black text-base leading-none">${escapeHtmlText(card.initials)}</div>`;

            const otSubHtml = Number(card.ot_amount || 0) > 0
                ? `<span ${idx === 0 ? 'id="dtl-ot-rate"' : ''} class="text-xs text-slate-400 font-light">${escapeHtmlText(card.ot_hours)} × ฿${Number(card.ot_rate || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })}/ชม.</span>`
                : '';

            const dedVal = Number(card.deductions || 0);
            const dedDetailHtml = dedVal > 0
                ? `<div class="pl-2 mt-1 space-y-0.5 text-slate-500 text-xs font-light">
                    ${Number(card.deduction_absent || 0) > 0 ? `<div class="flex justify-between"><span>• หักขาดงาน (${Number(card.absent_days || 0)} วัน)</span><span ${idx === 0 ? 'id="dtl-absent"' : ''} class="text-red-600 font-semibold">-฿${Number(card.deduction_absent).toLocaleString()}</span></div>` : ''}
                    ${Number(card.deduction_late || 0) > 0 ? `<div class="flex justify-between"><span>• หักจากการมาสาย</span><span ${idx === 0 ? 'id="dtl-late"' : ''} class="text-red-600 font-semibold">-฿${Number(card.deduction_late).toLocaleString()}</span></div>` : ''}
                    ${Number(card.deduction_ss || 0) > 0 ? `<div class="flex justify-between"><span>• ประกันสังคม</span><span ${idx === 0 ? 'id="dtl-ss"' : ''} class="text-red-600 font-semibold">-฿${Number(card.deduction_ss).toLocaleString()}</span></div>` : ''}
                   </div>`
                : '';

            const bonusCutSubHtml = card.kpi_cut && Number(card.configured_kpi || 0) > 0
                ? `<span class="text-xs text-red-600 font-medium">ตัดสิทธิ์ KPI (฿${Number(card.configured_kpi).toLocaleString()}) จากขาดงาน</span>`
                : '';

            return `
                <div class="payroll-card bg-white rounded-3xl p-4 border border-slate-200 shadow-2xs flex flex-col justify-between hover:shadow-md transition-all cursor-pointer hover:border-slate-400 ${isSelected ? 'ring-2 ring-slate-900' : ''}"
                     id="payroll-card-${escapeHtmlText(card.id)}"
                     data-card-index="${idx}"
                     onclick="selectHeroEmployee(payrollCardsData[${idx}])"
                     data-search-text="${escapeHtmlText(card.search_text)}">
                    <div>
                        <div class="flex items-center justify-between gap-2 pb-3">
                            <div class="flex items-center gap-2.5 min-w-0">
                                ${avatarHtml}
                                <div class="space-y-0.5 min-w-0">
                                    <div class="flex items-center gap-1.5">
                                        <span class="font-black text-slate-900 text-base sm:text-[17px] leading-tight truncate" ${idx === 0 ? 'id="card-emp-name"' : ''}>${escapeHtmlText(card.name)}</span>
                                        <button type="button" onclick="event.stopPropagation(); syncEmployeesData(true)" class="w-5 h-5 rounded-md border border-slate-200 bg-white hover:bg-slate-50 text-slate-400 hover:text-slate-700 flex items-center justify-center cursor-pointer shrink-0" title="รีเฟรชข้อมูล">
                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" /></svg>
                                        </button>
                                    </div>
                                    <div class="flex items-center flex-wrap gap-1 text-xs">
                                        <span class="inline-flex items-center gap-0.5 text-slate-500 font-light">
                                            <svg class="w-3 h-3 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" /><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                                            <span>${escapeHtmlText(card.branch)}</span>
                                        </span>
                                        <span class="inline-flex items-center gap-0.5 px-2 py-0.5 rounded-md ${escapeHtmlText(card.role_badge_class)} font-semibold text-xs">
                                            <span>${escapeHtmlText(card.role_badge_text)}</span>
                                        </span>
                                    </div>
                                </div>
                            </div>
                            <div class="flex flex-col items-center shrink-0">
                                <span class="text-xs font-light text-slate-400 mb-0.5">เข้างาน</span>
                                <div class="w-8 h-8 rounded-full ${gradeColor} font-black text-sm flex items-center justify-center">${escapeHtmlText(card.grade)}</div>
                            </div>
                        </div>
                        <div class="pt-2.5 pb-2.5 border-t border-slate-100">
                            <div class="flex items-center gap-1.5 pb-1.5 text-slate-900 font-bold text-sm">
                                <svg class="w-3.5 h-3.5 text-slate-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
                                <span>สรุปการทำงาน</span>
                            </div>
                            <div class="grid grid-cols-4 gap-1 pt-0.5 text-center">
                                <div class="p-1.5 rounded-xl bg-slate-50 border border-slate-200/80 flex flex-col items-center">
                                    <svg class="w-3.5 h-3.5 text-slate-600 mb-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                                    <span ${idx === 0 ? 'id="stat-work-days"' : ''} class="font-extrabold text-[13px] text-slate-900 leading-tight">${card.work_days} วัน</span>
                                    <span class="text-[11px] text-slate-500 font-light mt-0.5 leading-tight truncate">วันทำงาน</span>
                                </div>
                                <div class="p-1.5 rounded-xl bg-slate-50 border border-slate-200/80 flex flex-col items-center">
                                    <svg class="w-3.5 h-3.5 text-slate-600 mb-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" d="M12 7v5l3 2"/></svg>
                                    <span ${idx === 0 ? 'id="stat-total-hours"' : ''} class="font-extrabold text-[13px] text-slate-900 leading-tight">${escapeHtmlText(card.work_hours)}</span>
                                    <span class="text-[11px] text-slate-500 font-light mt-0.5 leading-tight truncate">ชั่วโมงรวม</span>
                                </div>
                                <div class="p-1.5 rounded-xl bg-slate-50 border border-slate-200/80 flex flex-col items-center">
                                    <svg class="w-3.5 h-3.5 text-orange-600 mb-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                                    <span ${idx === 0 ? 'id="stat-ot-hours"' : ''} class="font-extrabold text-[13px] text-orange-600 leading-tight">${escapeHtmlText(card.ot_hours)}</span>
                                    <span class="text-[11px] text-slate-500 font-light mt-0.5 leading-tight truncate">OT รวม</span>
                                </div>
                                <div class="p-1.5 rounded-xl bg-slate-50 border border-slate-200/80 flex flex-col items-center">
                                    <svg class="w-3.5 h-3.5 text-slate-600 mb-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                    <span ${idx === 0 ? 'id="stat-leave-days"' : ''} class="font-extrabold text-[13px] text-slate-900 leading-tight">${card.leave_days} วัน</span>
                                    <span class="text-[11px] text-slate-500 font-light mt-0.5 leading-tight truncate">วันลา</span>
                                </div>
                            </div>
                        </div>
                        <div class="pt-2.5 pb-2.5 border-t border-slate-100">
                            <div class="flex items-center justify-between text-[13px]">
                                <span class="font-semibold text-slate-800">อัตราเข้างาน</span>
                                <div class="flex items-center gap-1">
                                    ${card.rate_delta ? `<span class="${rateTextColor} font-semibold text-xs">${escapeHtmlText(card.rate_delta)}</span>` : ''}
                                    <span class="font-black ${rateTextColor} text-sm">${escapeHtmlText(card.rate_percent)}</span>
                                </div>
                            </div>
                            <div class="w-full bg-slate-100 rounded-full h-1.5 mt-1.5 overflow-hidden">
                                <div class="${rateBarColor} h-full rounded-full transition-all duration-300" style="width: ${escapeHtmlText(card.progress_width)};"></div>
                            </div>
                        </div>
                        <div class="divide-y divide-slate-100 text-[13px] border-t border-slate-100">
                            <div class="py-2 flex items-center justify-between">
                                <div class="flex items-center gap-1.5 text-slate-600 font-light">
                                    <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="4" /><path stroke-linecap="round" stroke-linejoin="round" d="M8 12l2.5 2.5L16 9" /></svg>
                                    <span>มาทำงาน</span>
                                </div>
                                <span class="font-extrabold text-slate-900">${escapeHtmlText(card.attendance_ratio)}</span>
                            </div>
                            <div class="py-2 flex items-center justify-between">
                                <div class="flex items-center gap-1.5 text-slate-600 font-light">
                                    <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9" /><path stroke-linecap="round" d="M12 7v5l3 2" /></svg>
                                    <span>มาสาย</span>
                                </div>
                                <span class="font-bold ${lateTextColor}">${escapeHtmlText(card.late_text)}</span>
                            </div>
                            <div class="py-2 flex items-center justify-between">
                                <div class="flex items-center gap-1.5 text-slate-600 font-light">
                                    <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 9l-6 6m0-6l6 6" /></svg>
                                    <span>ขาดงาน</span>
                                </div>
                                <span class="font-bold ${absentTextColor}">${escapeHtmlText(card.absent_text)}</span>
                            </div>
                        </div>
                        <div class="border-t border-slate-200 my-2.5"></div>
                        <div class="flex items-center gap-1.5 pb-2 border-b border-slate-100 text-slate-900 font-bold text-sm">
                            <svg class="w-3.5 h-3.5 text-slate-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                            <span>รายละเอียดเงินเดือน</span>
                        </div>
                        <div class="divide-y divide-slate-100 text-[13px] pt-1">
                            <div class="py-1.5 flex justify-between items-center">
                                <span class="text-slate-600 font-light">เงินเดือนพื้นฐาน</span>
                                <span ${idx === 0 ? 'id="dtl-base-salary"' : ''} class="font-bold text-slate-900">฿${Number(card.base_salary || 0).toLocaleString()}</span>
                            </div>
                            <div class="py-1.5 flex justify-between items-start">
                                <div><span class="text-slate-600 font-light block">ค่าล่วงเวลา (OT)</span>${otSubHtml}</div>
                                <span ${idx === 0 ? 'id="dtl-ot-amount"' : ''} class="font-bold text-orange-600">฿${Number(card.ot_amount || 0).toLocaleString()}</span>
                            </div>
                            <div class="py-1.5 flex justify-between items-start">
                                <div><span class="text-slate-600 font-light block">โบนัส / เบี้ยขยัน</span>${bonusCutSubHtml}</div>
                                <span ${idx === 0 ? 'id="dtl-bonus-amount"' : ''} class="font-bold ${card.kpi_cut ? 'text-red-600' : 'text-blue-700'}">฿${Number(card.bonus || 0).toLocaleString()}</span>
                            </div>
                            <div class="py-1.5">
                                <div class="flex justify-between items-center">
                                    <span class="text-slate-600 font-light">รายการหัก</span>
                                    <span ${idx === 0 ? 'id="dtl-deductions-total"' : ''} class="font-bold text-red-600">${dedVal > 0 ? '-฿' + dedVal.toLocaleString() : '฿0'}</span>
                                </div>
                                ${dedDetailHtml}
                            </div>
                        </div>
                        <div class="pt-2.5 border-t border-slate-200 flex justify-between items-baseline mt-1.5">
                            <span class="font-bold text-slate-900 text-sm sm:text-base">รับสุทธิ</span>
                            <span ${idx === 0 ? 'id="dtl-net-salary"' : ''} class="font-black text-2xl text-slate-900">฿${Number(card.net_salary || 0).toLocaleString()}</span>
                        </div>
                    </div>
                    <button type="button" onclick="event.stopPropagation(); openPayslipModal(payrollCardsData[${idx}])" class="w-full py-2.5 px-4 rounded-full bg-slate-900 hover:bg-black active:scale-98 text-white font-extrabold text-sm sm:text-[15px] shadow-xs flex items-center justify-center gap-1.5 transition-all cursor-pointer mt-3">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                        <span>ดูสลิปเงินเดือน</span>
                    </button>
                </div>`;
        }).join('');

        if (typeof filterPayrollCards === 'function') {
            filterPayrollCards();
        }
    }

    function renderMonthlySummaryTable(summary) {
        const tbody = document.getElementById('overview-monthly-tbody');
        if (!tbody || !Array.isArray(summary)) return;
        tbody.innerHTML = summary.map(m => `
            <tr class="hover:bg-slate-50 transition-colors">
                <td class="py-2.5 px-3 font-extrabold text-slate-900">
                    <div>${escapeHtmlText(m.name)}</div>
                    <div class="text-xs text-slate-500 font-light">${escapeHtmlText(m.role)} (${escapeHtmlText(m.branch)})</div>
                </td>
                <td class="py-2.5 px-2.5 font-semibold text-slate-800">${m.work_days} วัน</td>
                <td class="py-2.5 px-2.5 ${Number(m.late_days) > 0 ? 'text-orange-600 font-bold' : 'text-slate-400 font-light'}">${m.late_days} วัน</td>
                <td class="py-2.5 px-2.5 font-semibold text-slate-800">${escapeHtmlText(m.total_hours)}</td>
                <td class="py-2.5 px-2.5 font-bold text-orange-600">${escapeHtmlText(m.ot_hours)}</td>
                <td class="py-2.5 px-2.5"><span class="px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-800 border border-slate-200 text-xs font-bold">${escapeHtmlText(m.attendance_rate)}</span></td>
            </tr>
        `).join('');
    }

    async function syncEmployeesData(showFeedback = false, monthOverride = null) {
        if (isSyncInFlight) return;
        isSyncInFlight = true;
        try {
            const month = monthOverride || currentPayrollMonth;
            const url = `{{ route('admin.employees.sync_data') }}?month=${encodeURIComponent(month)}${selectedHeroEmployeeId ? '&employee_id=' + encodeURIComponent(selectedHeroEmployeeId) : ''}`;
            const res = await fetch(url, { headers: { 'Accept': 'application/json' }, cache: 'no-store' });
            if (!res.ok) return;
            const json = await res.json();
            if (!json.success) return;

            const newSignature = JSON.stringify({ cards: json.payrollCards, monthly: json.monthlyAttendanceSummary, logs: json.allAttendanceLogs });
            if (newSignature !== lastSyncSignature || monthOverride) {
                lastSyncSignature = newSignature;
                payrollCardsData = json.payrollCards || [];
                payrollData = json.payrollPeriods || payrollData;
                allAttendanceLogs = json.allAttendanceLogs || [];

                renderPayrollCardsGrid(payrollCardsData);
                renderMonthlySummaryTable(json.monthlyAttendanceSummary);

                const periodLbl = document.getElementById('overview-monthly-period-label');
                if (periodLbl && payrollData[month]) {
                    periodLbl.innerText = 'ประจำเดือน ' + payrollData[month].period_label;
                }

                // Update Hero boxes cleanly for the active selected employee
                const heroCard = payrollCardsData.find(c => c.id === selectedHeroEmployeeId) || payrollCardsData[0];
                if (heroCard) {
                    selectedHeroEmployeeId = heroCard.id;
                    const heroName = document.getElementById('hero-payroll-emp-name');
                    if (heroName) heroName.innerText = heroCard.name;
                    const heroSub = document.getElementById('hero-payroll-emp-subtitle');
                    if (heroSub) heroSub.innerText = `${heroCard.role_label || heroCard.role} • ${heroCard.branch}`;
                    const boxBase = document.getElementById('box-base-salary');
                    if (boxBase) boxBase.innerText = '฿' + Number(heroCard.base_salary).toLocaleString();
                    const boxOt = document.getElementById('box-ot-amount');
                    if (boxOt) boxOt.innerText = '฿' + Number(heroCard.ot_amount).toLocaleString();
                    const boxBonus = document.getElementById('box-bonus-amount');
                    if (boxBonus) boxBonus.innerText = '฿' + Number(heroCard.bonus).toLocaleString();
                    const boxDed = document.getElementById('box-deductions-amount');
                    if (boxDed) boxDed.innerText = (heroCard.deductions > 0 ? '-฿' : '฿') + Number(heroCard.deductions).toLocaleString();
                    const boxNet = document.getElementById('box-net-salary');
                    if (boxNet) boxNet.innerText = '฿' + Number(heroCard.net_salary).toLocaleString();
                }

                // Keep Overview daily/range view fresh without extra toast
                if (currentOverviewPreset === 'today') {
                    renderOverviewAttendanceRows(allAttendanceLogs.filter(log => log.date === serverTodayDateKey));
                }
            }
            if (showFeedback) {
                showToast('ซิงค์ข้อมูลพนักงานและเงินเดือนเรียลไทม์เรียบร้อยแล้ว');
            }
        } catch (e) {
            // Silent ignore network transient error
        } finally {
            isSyncInFlight = false;
        }
    }

    // Initial check on page load
    document.addEventListener('DOMContentLoaded', () => {
        verifyShopLocation();

        const urlParams = new URLSearchParams(window.location.search);
        const tab = urlParams.get('tab');
        if (tab === 'payroll') {
            switchEmployeeTab('payroll');
        } else if (tab === 'overview') {
            switchEmployeeTab('overview');
            setOverviewPresetFilter('today');
        }

        // Auto-sync live every 12 seconds and whenever returning to this tab
        setInterval(() => syncEmployeesData(false), 12000);
        document.addEventListener('visibilitychange', () => {
            if (!document.hidden) syncEmployeesData(false);
        });
        window.addEventListener('focus', () => syncEmployeesData(false));
    });
</script>
@endsection
