@extends('layouts.app')

@section('title', 'MyStore - ระบบสร้างและโคลน POS แยกร้าน')

@section('content')
@php
    $iconPaths = [
        'storefront' => 'M3 9l1.5-4.5A2 2 0 016.4 3h11.2a2 2 0 011.9 1.5L21 9M3 9v1a2 2 0 002 2 2 2 0 002-2 2 2 0 002 2 2 2 0 002-2 2 2 0 002 2 2 2 0 002-2 2 2 0 002 2 2 2 0 002-2V9m-1 3v7a2 2 0 01-2 2H6a2 2 0 01-2-2v-7m5 7v-5a1 1 0 011-1h4a1 1 0 011 1v5',
        'flame' => 'M12 3c.5 3.5-2 5.5-2 8.5a3 3 0 006 0c0-1.5-.8-3-1.5-4.5 2.5 1.5 4.5 4.2 4.5 7.5a7 7 0 11-14 0c0-4.2 2.8-8.2 7-11.5z',
        'utensils' => 'M7 3v7a3 3 0 003 3v8M7 3h0M10 3v7M17 3v18m0-18c2 0 3 2 3 4.5S19 12 17 12',
        'coffee' => 'M4 8h12v6a5 5 0 01-5 5H9a5 5 0 01-5-5V8zm12 1h2a2 2 0 010 4h-2M7 4v2m4-2v2m4-2v2',
        'camera' => 'M4 8h3l2-3h6l2 3h3a2 2 0 012 2v8a2 2 0 01-2 2H4a2 2 0 01-2-2v-8a2 2 0 012-2zm8 8a3.5 3.5 0 100-7 3.5 3.5 0 000 7z',
        'sparkles' => 'M12 3l1.8 4.2L18 9l-4.2 1.8L12 15l-1.8-4.2L6 9l4.2-1.8L12 3zm6 12l.9 2.1L21 18l-2.1.9L18 21l-.9-2.1L15 18l2.1-.9L18 15z',
        'shopping-bag' => 'M6 7h12l1 13H5L6 7zm3 0V5a3 3 0 016 0v2',
        'cpu' => 'M9 3v2m6-2v2M9 19v2m6-2v2M3 9h2m-2 6h2m14-6h2m-2 6h2M7 7h10v10H7V7zm3 3h4v4h-4v-4z',
    ];
    $iconLabels = [
        'storefront' => 'หน้าร้านมาตรฐาน',
        'flame' => 'หม่าล่า / ปิ้งย่าง',
        'utensils' => 'ร้านอาหาร / ครัว',
        'coffee' => 'คาเฟ่ / เครื่องดื่ม',
        'camera' => 'สตูดิโอ / ให้เช่า',
        'sparkles' => 'บิวตี้ / คลินิก',
        'shopping-bag' => 'รีเทล / ค้าปลีก',
        'cpu' => 'ดิจิทัล / POS คลาวด์',
    ];
    $colorSwatches = ['#D97706', '#E50914', '#2563EB', '#059669', '#7C3AED', '#0F172A', '#DB2777', '#0891B2'];
@endphp

<style>
    #mystore-page-viewport {
        width: 100%;
        padding-left: 5%;
        padding-right: 5%;
    }
    .mystore-compact-2 {
        zoom: 0.84;
    }
    .mystore-modal-backdrop {
        padding-left: 5%;
        padding-right: 5%;
    }
    .mystore-modal-card {
        zoom: 0.82;
        max-height: calc(88vh / 0.82);
    }
    .ms-label {
        display: block;
        font-size: 11px;
        color: #475569;
        margin-bottom: 5px;
        font-weight: 500;
    }
    .ms-input {
        width: 100%;
        padding: 8px 12px;
        border-radius: 10px;
        border: 1px solid #e2e8f0;
        background-color: #f8fafc;
        font-size: 12px;
        color: #0f172a;
        outline: none;
        transition: border-color 0.15s ease, background-color 0.15s ease, box-shadow 0.15s ease;
    }
    .ms-input:focus {
        background-color: #ffffff;
        border-color: #d97706;
        box-shadow: 0 0 0 3px rgba(217, 119, 6, 0.10);
    }
    .ms-card-section {
        background-color: #ffffff;
        border-radius: 18px;
        border: 1px solid #e2e8f0;
        padding: 20px 22px;
    }
</style>

<div id="mystore-page-viewport">
<div class="space-y-4 pb-10 mystore-compact-2">
    {{-- Control Center Header --}}
    <div class="bg-white rounded-3xl border border-slate-200/90 shadow-sm p-5 sm:p-6">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div class="flex items-start gap-4">
                <div class="w-12 h-12 rounded-2xl bg-slate-900 border border-[#FFD700]/50 flex items-center justify-center shrink-0 shadow-sm">
                    <svg class="w-6 h-6 text-[#FFD700]" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $iconPaths['storefront'] }}" />
                    </svg>
                </div>
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="text-xl sm:text-2xl text-slate-900 mala-font-max-bold tracking-tight">MyStore</h1>
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] bg-amber-50 text-amber-800 border border-amber-200 mala-font-mid-bold">
                            <svg class="w-3.5 h-3.5 text-amber-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7 4v5c0 4.5-3 8.3-7 9.5-4-1.2-7-5-7-9.5V7l7-4z" />
                            </svg>
                            Super Admin Console
                        </span>
                    </div>
                    <p class="text-xs sm:text-sm text-slate-500 mala-font-thin mt-1 leading-relaxed">
                        ศูนย์กลางสร้างและโคลนระบบ POS แยกร้านแบบอิสระ 100% — แยกหน้าเข้าสู่ระบบ ข้อมูลซิงค์ พนักงาน ฐานข้อมูล และดีพลอยแต่ละร้านไม่กระทบกัน
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                @if(!empty($isRootSuperAdmin))
                    <button type="button" onclick="openSuperAdminModal()" id="btn-open-superadmin-modal"
                            class="inline-flex items-center gap-2 px-4 py-2.5 rounded-2xl border border-slate-200 bg-slate-50 hover:bg-slate-100 text-slate-700 text-xs sm:text-sm mala-font-mid-bold transition cursor-pointer">
                        <svg class="w-4 h-4 text-slate-600" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7 4v5c0 4.5-3 8.3-7 9.5-4-1.2-7-5-7-9.5V7l7-4zm-2 9l1.5 1.5L15 10" />
                        </svg>
                        <span>สิทธิ์ Super Admin</span>
                    </button>
                @endif

                <button type="button" onclick="openCreateStoreModal({{ $primaryStore->id }})" id="btn-open-create-mystore"
                        class="inline-flex items-center gap-2 px-5 py-2.5 rounded-2xl bg-slate-900 hover:bg-slate-800 text-[#FFD700] border border-[#FFD700]/40 text-xs sm:text-sm mala-font-mid-bold shadow-md transition cursor-pointer">
                    <svg class="w-4 h-4 text-[#FFD700]" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                    </svg>
                    <span>สร้างระบบ POS ร้านใหม่</span>
                </button>
            </div>
        </div>

        {{-- KPI Cards --}}
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3 mt-5 pt-5 border-t border-slate-100">
            <div class="rounded-2xl border border-slate-200/80 bg-slate-50/70 p-3.5">
                <div class="flex items-center justify-between text-slate-500">
                    <span class="text-xs mala-font-bold">ร้านค้าทั้งหมดในระบบ</span>
                    <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $iconPaths['storefront'] }}" />
                    </svg>
                </div>
                <div class="text-2xl text-slate-900 mala-font-max-bold mt-1">{{ number_format($stats['total_stores']) }}</div>
                <div class="text-[11px] text-slate-500 mala-font-thin mt-0.5">รวมต้นแบบหลักและร้านโคลน</div>
            </div>

            <div class="rounded-2xl border border-slate-200/80 bg-slate-50/70 p-3.5">
                <div class="flex items-center justify-between text-slate-500">
                    <span class="text-xs mala-font-bold">ร้านที่เปิดใช้งาน (Active)</span>
                    <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <div class="text-2xl text-emerald-700 mala-font-max-bold mt-1">{{ number_format($stats['active_stores']) }}</div>
                <div class="text-[11px] text-slate-500 mala-font-thin mt-0.5">พร้อมล็อกอินและซิงค์แยก</div>
            </div>

            <div class="rounded-2xl border border-slate-200/80 bg-slate-50/70 p-3.5">
                <div class="flex items-center justify-between text-slate-500">
                    <span class="text-xs mala-font-bold">ระบบร้านที่โคลนแยก</span>
                    <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 7h10a2 2 0 012 2v10a2 2 0 01-2 2H8a2 2 0 01-2-2V9a2 2 0 012-2zm-4 9V5a2 2 0 012-2h10" />
                    </svg>
                </div>
                <div class="text-2xl text-slate-900 mala-font-max-bold mt-1">{{ number_format($stats['cloned_stores']) }}</div>
                <div class="text-[11px] text-slate-500 mala-font-thin mt-0.5">แยกฐานข้อมูล & Deploy เฉพาะร้าน</div>
            </div>

            <div class="rounded-2xl border border-slate-200/80 bg-slate-50/70 p-3.5">
                <div class="flex items-center justify-between text-slate-500">
                    <span class="text-xs mala-font-bold">พนักงานในระบบทั้งหมด</span>
                    <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a4 4 0 00-4-4h-1m-4 6H2v-2a4 4 0 014-4h3m4-4a3.5 3.5 0 11-7 0 3.5 3.5 0 017 0zm7 1a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                </div>
                <div class="text-2xl text-slate-900 mala-font-max-bold mt-1">{{ number_format($stats['isolated_employees']) }}</div>
                <div class="text-[11px] text-slate-500 mala-font-thin mt-0.5">รวมพนักงานทุก Store Workspace</div>
            </div>

            <div class="rounded-2xl border border-amber-200 bg-amber-50/50 p-3.5 col-span-2 sm:col-span-1">
                <div class="flex items-center justify-between text-amber-900">
                    <span class="text-xs mala-font-bold">สิทธิ์ Super Admin</span>
                    <svg class="w-4 h-4 text-amber-600" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7 4v5c0 4.5-3 8.3-7 9.5-4-1.2-7-5-7-9.5V7l7-4z" />
                    </svg>
                </div>
                <div class="text-2xl text-amber-900 mala-font-max-bold mt-1">{{ 1 + $stats['appointed_super_admins'] }}</div>
                <div class="text-[11px] text-amber-800/80 mala-font-thin mt-0.5">Root 1 + แต่งตั้ง {{ $stats['appointed_super_admins'] }} บัญชี</div>
            </div>
        </div>
    </div>

    {{-- Search & Filter Toolbar --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 bg-white rounded-2xl border border-slate-200/90 px-4 py-3 shadow-sm">
        <div class="relative flex-1 max-w-md">
            <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z" />
            </svg>
            <input type="text" id="mystore-search-input" oninput="filterStoreCards()"
                   placeholder="ค้นหาชื่อร้าน, รหัสร้าน, slug หรือ Render Service..."
                   class="w-full pl-10 pr-4 py-2 text-xs sm:text-sm rounded-xl border border-slate-200 focus:border-amber-500 focus:ring-2 focus:ring-amber-500/20 outline-none mala-font-thin">
        </div>

        <div class="flex flex-wrap items-center gap-1.5" id="mystore-filter-pills">
            <button type="button" data-filter="all" onclick="setStoreFilter('all')" class="filter-pill px-3 py-1.5 rounded-xl text-xs mala-font-mid-bold bg-slate-900 text-white cursor-pointer">ทั้งหมด ({{ $stores->count() }})</button>
            <button type="button" data-filter="primary" onclick="setStoreFilter('primary')" class="filter-pill px-3 py-1.5 rounded-xl text-xs mala-font-bold bg-slate-100 text-slate-600 hover:bg-slate-200 cursor-pointer">ต้นแบบหลัก</button>
            <button type="button" data-filter="cloned" onclick="setStoreFilter('cloned')" class="filter-pill px-3 py-1.5 rounded-xl text-xs mala-font-bold bg-slate-100 text-slate-600 hover:bg-slate-200 cursor-pointer">ร้านที่โคลน</button>
            <button type="button" data-filter="ACTIVE" onclick="setStoreFilter('ACTIVE')" class="filter-pill px-3 py-1.5 rounded-xl text-xs mala-font-bold bg-slate-100 text-slate-600 hover:bg-slate-200 cursor-pointer">เปิดใช้งาน</button>
            <button type="button" data-filter="SUSPENDED" onclick="setStoreFilter('SUSPENDED')" class="filter-pill px-3 py-1.5 rounded-xl text-xs mala-font-bold bg-slate-100 text-slate-600 hover:bg-slate-200 cursor-pointer">ระงับชั่วคราว</button>
        </div>
    </div>

    {{-- Store Cards Grid --}}
    <div id="mystore-cards-grid" class="grid grid-cols-1 lg:grid-cols-2 xl:grid-cols-3 gap-5">
        @foreach($stores as $store)
            @php
                $iconKey = array_key_exists($store->logo_icon, $iconPaths) ? $store->logo_icon : 'storefront';
                $themeHex = $store->theme_color ?: '#D97706';
                $statusBadgeClass = match($store->status) {
                    'ACTIVE' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                    'MAINTENANCE' => 'bg-amber-50 text-amber-700 border-amber-200',
                    default => 'bg-rose-50 text-rose-700 border-rose-200',
                };
                $statusText = match($store->status) {
                    'ACTIVE' => 'เปิดใช้งาน',
                    'MAINTENANCE' => 'ปิดปรับปรุง',
                    default => 'ระงับชั่วคราว',
                };
            @endphp
            <div class="mystore-card bg-white rounded-3xl border border-slate-200/90 shadow-sm hover:shadow-md transition-all flex flex-col overflow-hidden relative"
                 data-store-id="{{ $store->id }}"
                 data-is-primary="{{ $store->is_primary ? '1' : '0' }}"
                 data-status="{{ $store->status }}"
                 data-search="{{ strtolower($store->name . ' ' . $store->short_name . ' ' . $store->code . ' ' . $store->slug . ' ' . ($store->render_service_id ?? '') . ' ' . ($store->store_admin_email ?? '')) }}">
                {{-- Top Color Stripe --}}
                <div class="h-1.5 w-full relative z-10" style="background-color: {{ $themeHex }};"></div>

                {{-- Optional 1:2.5 Store Cover Banner --}}
                @if(!empty($store->cover_image_url))
                    <div class="relative w-full aspect-[5/2] overflow-hidden bg-slate-100 border-b border-slate-100 shrink-0">
                        <img src="{{ $store->cover_image_url }}" alt="{{ $store->name }}" class="w-full h-full object-cover">
                        <div class="absolute inset-0 bg-gradient-to-t from-slate-950/35 via-transparent to-transparent pointer-events-none"></div>
                    </div>
                @endif

                <div class="p-5 flex-1 flex flex-col justify-between space-y-4 relative overflow-hidden">
                    {{-- Optional Watermark Logo Background --}}
                    @if(!empty($store->watermark_logo_url))
                        <img src="{{ $store->watermark_logo_url }}" alt="" aria-hidden="true"
                             class="pointer-events-none select-none absolute -right-4 -bottom-4 w-36 h-36 object-contain opacity-[0.07]">
                    @endif

                    {{-- Header --}}
                    <div class="relative z-10">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-start gap-3 min-w-0">
                                <div class="w-11 h-11 rounded-2xl flex items-center justify-center shrink-0 border overflow-hidden"
                                     style="background-color: {{ $themeHex }}15; border-color: {{ $themeHex }}35; color: {{ $themeHex }};">
                                    @if(!empty($store->logo_url))
                                        <img src="{{ $store->logo_url }}" alt="{{ $store->name }}" class="w-full h-full {{ !$store->is_primary ? 'object-contain bg-black p-0.5' : 'object-cover' }}">
                                    @else
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $iconPaths[$iconKey] }}" />
                                        </svg>
                                    @endif
                                </div>
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        @php
                                            $cardSourceIds = $store->source_store_ids;
                                            $cardEnabledTabsCount = count($store->getEnabledTabKeys());
                                        @endphp
                                        <span class="px-2 py-0.5 rounded-lg text-[10px] bg-slate-100 text-slate-700 mala-font-mid-bold">{{ $store->code }}</span>
                                        @if($store->is_primary)
                                            <span class="px-2 py-0.5 rounded-lg text-[10px] bg-amber-100 text-amber-900 border border-amber-200 mala-font-mid-bold">ร้านต้นแบบหลัก</span>
                                        @elseif(count($cardSourceIds) > 1)
                                            <span class="px-2 py-0.5 rounded-lg text-[10px] bg-indigo-50 text-indigo-700 border border-indigo-200 mala-font-mid-bold">โคลนผสม {{ count($cardSourceIds) }} ร้าน</span>
                                        @elseif($store->parentStore)
                                            <span class="px-2 py-0.5 rounded-lg text-[10px] bg-blue-50 text-blue-700 border border-blue-200 mala-font-bold">โคลนจาก {{ $store->parentStore->code }}</span>
                                        @else
                                            <span class="px-2 py-0.5 rounded-lg text-[10px] bg-slate-100 text-slate-700 mala-font-bold">สร้างใหม่แยกส่วน</span>
                                        @endif
                                        <span class="px-2 py-0.5 rounded-lg text-[10px] bg-emerald-50 text-emerald-700 border border-emerald-200/80 mala-font-bold">{{ $cardEnabledTabsCount }}/9 แท็บ</span>
                                    </div>
                                    <h2 class="text-base sm:text-lg text-slate-900 mala-font-max-bold mt-1 truncate" title="{{ $store->name }}">{{ $store->name }}</h2>
                                    <p class="text-xs text-slate-500 mala-font-thin truncate">{{ $store->tagline ?: $store->business_type }}</p>
                                </div>
                            </div>

                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] border shrink-0 mala-font-mid-bold {{ $statusBadgeClass }}">
                                <span class="w-1.5 h-1.5 rounded-full bg-current"></span>
                                {{ $statusText }}
                            </span>
                        </div>

                        {{-- 6-Metric Snapshot Grid --}}
                        <div class="grid grid-cols-3 gap-2 mt-4">
                            <div class="rounded-xl bg-slate-50 border border-slate-100 px-3 py-2">
                                <div class="text-[11px] text-slate-500 mala-font-thin">หมวด / เมนู</div>
                                <div class="text-sm text-slate-900 mala-font-max-bold">{{ $store->categories_count }} / {{ $store->products_count }}</div>
                            </div>
                            <div class="rounded-xl bg-slate-50 border border-slate-100 px-3 py-2">
                                <div class="text-[11px] text-slate-500 mala-font-thin">วัตถุดิบ</div>
                                <div class="text-sm text-slate-900 mala-font-max-bold">{{ $store->materials_count }}</div>
                            </div>
                            <div class="rounded-xl bg-slate-50 border border-slate-100 px-3 py-2">
                                <div class="text-[11px] text-slate-500 mala-font-thin">พนักงานร้านนี้</div>
                                <div class="text-sm text-slate-900 mala-font-max-bold">{{ $store->employees_count }} คน</div>
                            </div>
                        </div>

                        {{-- Isolation Metadata --}}
                        <div class="mt-3 rounded-2xl border border-slate-200/80 bg-slate-50/60 p-3 space-y-1.5 text-xs">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-slate-500 mala-font-bold flex items-center gap-1.5 shrink-0">
                                    <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                    </svg>
                                    ล็อกอินร้าน:
                                </span>
                                <span class="text-slate-800 mala-font-thin truncate">/s/{{ $store->slug }}/login</span>
                            </div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-slate-500 mala-font-bold flex items-center gap-1.5 shrink-0">
                                    <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.74 5.74L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.59a1 1 0 01.29-.7l5.96-5.97A6 6 0 1121 9z" />
                                    </svg>
                                    Sync Key:
                                </span>
                                <span class="text-slate-600 mala-font-thin font-mono text-[11px] truncate">{{ $store->sync_isolation_key }}</span>
                            </div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-slate-500 mala-font-bold flex items-center gap-1.5 shrink-0">
                                    <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 7v10c0 2.21 3.58 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.58 4 8 4s8-1.79 8-4M4 7c0-2.21 3.58-4 8-4s8 1.79 8 4" />
                                    </svg>
                                    ฐานข้อมูล / เวอร์ชัน:
                                </span>
                                <span class="text-slate-700 mala-font-thin truncate">
                                    {{ $store->db_name ?: 'isolated' }} · {{ $store->app_version }}
                                </span>
                            </div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-slate-500 mala-font-bold flex items-center gap-1.5 shrink-0">
                                    <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    ประวัติเก่าที่ดึง:
                                </span>
                                <span class="text-slate-700 mala-font-thin">
                                    บิล {{ $store->orders_history_count }} · เข้างาน {{ $store->attendance_history_count }}
                                </span>
                            </div>
                        </div>
                    </div>

                    {{-- Action Buttons --}}
                    @php
                        $storeDedicatedLoginUrl = $store->is_primary
                            ? route('login')
                            : route('mystore.store.login', $store->slug);
                    @endphp
                    <div class="pt-3 border-t border-slate-100 space-y-2">
                        <div class="grid grid-cols-2 gap-2">
                            <a href="{{ route('mystore.store.enter', $store->slug) }}" id="btn-enter-store-{{ $store->id }}"
                               class="inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs mala-font-mid-bold transition">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                </svg>
                                <span>เข้าพื้นที่ร้าน</span>
                            </a>
                            <a href="{{ $storeDedicatedLoginUrl }}" target="_blank"
                               class="inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs mala-font-mid-bold transition">
                                <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1" />
                                </svg>
                                <span>หน้าล็อกอินแยก</span>
                            </a>
                        </div>

                        <div class="grid grid-cols-3 gap-2">
                            <button type="button" onclick="openCreateStoreModal({{ $store->id }})"
                                    class="inline-flex items-center justify-center gap-1 px-2.5 py-2 rounded-xl border border-amber-200 bg-amber-50/70 hover:bg-amber-100 text-amber-900 text-xs mala-font-mid-bold transition cursor-pointer">
                                <svg class="w-3.5 h-3.5 text-amber-700" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 7h10a2 2 0 012 2v10a2 2 0 01-2 2H8a2 2 0 01-2-2V9a2 2 0 012-2zm-4 9V5a2 2 0 012-2h10" />
                                </svg>
                                <span>โคลนร้านนี้</span>
                            </button>

                            <button type="button" onclick="openEditStoreModal({{ $store->id }})"
                                    class="inline-flex items-center justify-center gap-1 px-2.5 py-2 rounded-xl border border-slate-200 bg-slate-50 hover:bg-slate-100 text-slate-700 text-xs mala-font-mid-bold transition cursor-pointer">
                                <svg class="w-3.5 h-3.5 text-slate-600" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                </svg>
                                <span>แก้ไขข้อมูล</span>
                            </button>

                            <button type="button" onclick="openDeployModal({{ $store->id }})"
                                    class="inline-flex items-center justify-center gap-1 px-2.5 py-2 rounded-xl border border-slate-200 bg-slate-50 hover:bg-slate-100 text-slate-700 text-xs mala-font-mid-bold transition cursor-pointer">
                                <svg class="w-3.5 h-3.5 text-slate-600" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 19V5m0 0l-5 5m5-5l5 5M5 19h14" />
                                </svg>
                                <span>ดีพลอยแยก</span>
                            </button>
                        </div>

                        <div class="grid {{ $store->is_primary ? 'grid-cols-1' : 'grid-cols-2' }} gap-2">
                            <button type="button" id="btn-share-store-{{ $store->id }}"
                                    onclick="openShareStoreModal({{ \Illuminate\Support\Js::from([
                                        'id' => $store->id,
                                        'name' => $store->name,
                                        'code' => $store->code,
                                        'slug' => $store->slug,
                                        'is_primary' => (bool) $store->is_primary,
                                        'login_url' => $storeDedicatedLoginUrl,
                                    ]) }})"
                                    class="w-full inline-flex items-center justify-center gap-1.5 px-3 py-1.5 rounded-xl border border-slate-300/90 bg-white hover:bg-slate-900 hover:text-white hover:border-slate-900 text-slate-800 text-[11px] mala-font-mid-bold transition cursor-pointer">
                                <svg class="w-3.5 h-3.5 stroke-current shrink-0" fill="none" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                                    <circle cx="18" cy="5" r="3" />
                                    <circle cx="6" cy="12" r="3" />
                                    <circle cx="18" cy="19" r="3" />
                                    <line x1="8.59" y1="13.51" x2="15.42" y2="17.49" />
                                    <line x1="15.41" y1="6.51" x2="8.59" y2="10.49" />
                                </svg>
                                <span>แชร์เว็บ</span>
                            </button>

                            @if(!$store->is_primary)
                                <button type="button" id="btn-delete-store-{{ $store->id }}"
                                        onclick="openDeleteStoreModal({{ $store->id }}, {{ \Illuminate\Support\Js::from($store->name) }}, {{ \Illuminate\Support\Js::from($store->code) }}, {{ \Illuminate\Support\Js::from($store->slug) }}, {{ (int) $store->employees_count }})"
                                        class="w-full inline-flex items-center justify-center gap-1.5 px-3 py-1.5 rounded-xl border border-rose-200/80 bg-rose-50/50 hover:bg-rose-100 text-rose-700 text-[11px] mala-font-mid-bold transition cursor-pointer">
                                    <svg class="w-3.5 h-3.5 stroke-current shrink-0" fill="none" stroke-width="1.9" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                    </svg>
                                    <span>ลบร้านนี้</span>
                                </button>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</div>
</div>

{{-- ======================================================================= --}}
{{-- MODAL 1: CREATE / CLONE NEW POS STORE (Airy Tabbed Wizard)              --}}
{{-- ======================================================================= --}}
<div id="mystore-create-modal" class="hidden fixed inset-0 z-[80] bg-slate-950/65 backdrop-blur-sm flex items-center justify-center py-6 mystore-modal-backdrop">
    <div class="bg-white rounded-3xl shadow-2xl border border-slate-200 w-full max-w-4xl flex flex-col overflow-hidden mystore-modal-card">
        {{-- Slim Sticky Modal Header --}}
        <div class="px-5 py-3.5 bg-slate-900 text-white flex items-center justify-between gap-4 shrink-0">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-[#FFD700]/15 border border-[#FFD700]/40 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4 text-[#FFD700]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $iconPaths['storefront'] }}" />
                    </svg>
                </div>
                <div>
                    <h3 class="text-sm sm:text-base text-white mala-font-max-bold">สร้างระบบ POS สำหรับร้านใหม่ / โคลน 100%</h3>
                    <p class="text-[11px] text-slate-300 mala-font-thin">แบ่งหัวข้อเป็นขั้นตอน สบายตา อ่านง่าย หรือกด "แสดงทั้งหมด" เพื่อดูรวดเดียว</p>
                </div>
            </div>
            <button type="button" onclick="closeModal('mystore-create-modal')" class="p-1.5 rounded-xl text-slate-400 hover:text-white hover:bg-white/10 transition cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        {{-- Numbered Horizontal Stepper (Thin lines + Circle Numbers) --}}
        <div class="px-5 py-3 bg-slate-50 border-b border-slate-200 flex items-center justify-between gap-3 shrink-0" id="create-modal-tabs">
            <div class="flex items-center flex-1 min-w-0 overflow-x-auto py-0.5">
                <button type="button" data-create-tab="1" onclick="switchCreateModalTab(1)" class="create-tab-btn inline-flex items-center gap-1.5 px-1.5 py-1 rounded-xl shrink-0 cursor-pointer transition">
                    <span class="step-circle w-6 h-6 rounded-full border flex items-center justify-center text-[11px] shrink-0 transition">1</span>
                    <span class="step-label text-[11px] whitespace-nowrap transition">ต้นแบบ & ข้อมูลร้าน</span>
                </button>
                <span class="create-step-line h-px flex-1 min-w-[12px] bg-slate-200 mx-1 transition" data-after-step="1"></span>
                <button type="button" data-create-tab="2" onclick="switchCreateModalTab(2)" class="create-tab-btn inline-flex items-center gap-1.5 px-1.5 py-1 rounded-xl shrink-0 cursor-pointer transition">
                    <span class="step-circle w-6 h-6 rounded-full border flex items-center justify-center text-[11px] shrink-0 transition">2</span>
                    <span class="step-label text-[11px] whitespace-nowrap transition">หน้า Login & แอดมิน</span>
                </button>
                <span class="create-step-line h-px flex-1 min-w-[12px] bg-slate-200 mx-1 transition" data-after-step="2"></span>
                <button type="button" data-create-tab="3" onclick="switchCreateModalTab(3)" class="create-tab-btn inline-flex items-center gap-1.5 px-1.5 py-1 rounded-xl shrink-0 cursor-pointer transition">
                    <span class="step-circle w-6 h-6 rounded-full border flex items-center justify-center text-[11px] shrink-0 transition">3</span>
                    <span class="step-label text-[11px] whitespace-nowrap transition">โมดูล & ประวัติโคลน</span>
                </button>
                <span class="create-step-line h-px flex-1 min-w-[12px] bg-slate-200 mx-1 transition" data-after-step="3"></span>
                <button type="button" data-create-tab="4" onclick="switchCreateModalTab(4)" class="create-tab-btn inline-flex items-center gap-1.5 px-1.5 py-1 rounded-xl shrink-0 cursor-pointer transition">
                    <span class="step-circle w-6 h-6 rounded-full border flex items-center justify-center text-[11px] shrink-0 transition">4</span>
                    <span class="step-label text-[11px] whitespace-nowrap transition">พนักงาน & กะ</span>
                </button>
                <span class="create-step-line h-px flex-1 min-w-[12px] bg-slate-200 mx-1 transition" data-after-step="4"></span>
                <button type="button" data-create-tab="5" onclick="switchCreateModalTab(5)" class="create-tab-btn inline-flex items-center gap-1.5 px-1.5 py-1 rounded-xl shrink-0 cursor-pointer transition">
                    <span class="step-circle w-6 h-6 rounded-full border flex items-center justify-center text-[11px] shrink-0 transition">5</span>
                    <span class="step-label text-[11px] whitespace-nowrap transition">ดีพลอย & DB แยก</span>
                </button>
            </div>
            <button type="button" id="btn-create-show-all" onclick="toggleCreateAllSections()" class="shrink-0 px-2.5 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-100 text-[11px] text-slate-600 mala-font-thin cursor-pointer transition">
                แสดงทั้งหมด
            </button>
        </div>

        {{-- Scrollable Airy Form Body --}}
        <form id="mystore-create-form" novalidate onsubmit="submitCreateStore(event)" class="flex-1 overflow-y-auto p-5 sm:p-6 space-y-5 bg-slate-50/50">

            {{-- TAB 1: Source Clone Template + Store Identity + Theme/Icon --}}
            <div class="create-tab-panel space-y-5" data-create-panel="1">
                <div class="ms-card-section space-y-4">
                    <div class="flex items-center justify-between gap-3 border-b border-slate-100 pb-3">
                        <div class="flex items-center gap-2.5">
                            <span class="w-7 h-7 rounded-lg bg-slate-900 text-[#FFD700] flex items-center justify-center shrink-0">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 7h10a2 2 0 012 2v10a2 2 0 01-2 2H8a2 2 0 01-2-2V9a2 2 0 012-2zm-4 9V5a2 2 0 012-2h10" />
                                </svg>
                            </span>
                            <div>
                                <h4 class="text-sm text-slate-900 mala-font-max-bold">1. เลือกร้านต้นแบบที่จะโคลน (เลือกได้มากกว่า 1 ร้าน)</h4>
                                <p class="text-[11px] text-slate-500 mala-font-thin">เลือก 1 ร้านเพื่อโคลนทั้งระบบ 100% หรือเลือกหลายร้านเพื่อหยิบแต่ละแท็บหน้าต่างมารวมเป็นร้านใหม่</p>
                            </div>
                        </div>
                        <button type="button" onclick="clearCreateSourceStores()" class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-[10.5px] text-slate-600 mala-font-bold cursor-pointer shrink-0">
                            เริ่มร้านเปล่า
                        </button>
                    </div>

                    <input type="hidden" id="create-source-store-id" name="source_store_id" value="{{ $primaryStore->id }}">

                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 items-start">
                        <div class="space-y-2">
                            <label class="ms-label mala-font-bold">เลือกร้านต้นแบบ (ติ๊กเลือกได้หลายร้านพร้อมกัน)</label>
                            <div id="create-source-stores-picker" class="flex flex-wrap gap-2">
                                @foreach($stores as $st)
                                    <label class="inline-flex items-center gap-2 px-3 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs cursor-pointer transition">
                                        <input type="checkbox" class="create-source-store-cb rounded border-slate-300 text-slate-900"
                                               value="{{ $st->id }}" {{ $st->id === $primaryStore->id ? 'checked' : '' }}
                                               onchange="handleCreateMultiSourceChange()">
                                        <span class="text-slate-900 mala-font-mid-bold">{{ $st->name }}</span>
                                        <span class="text-[10px] text-slate-500 mala-font-thin">({{ $st->code }})</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>

                        <div id="create-source-preview-box" class="rounded-xl border border-amber-200/80 bg-amber-50/50 px-4 py-3">
                            <div class="text-[11px] text-amber-900 mala-font-mid-bold mb-0.5">สรุปต้นแบบที่เลือกโคลน</div>
                            <div id="create-source-preview-text" class="text-[11px] text-slate-600 mala-font-thin leading-relaxed">
                                กำลังโหลดสรุปข้อมูล...
                            </div>
                        </div>
                    </div>

                    {{-- Per-Tab Mix-and-Match 9-Tab Selector Matrix inside Create Step 1 --}}
                    <div id="create-clone-systems-bar" class="pt-3.5 border-t border-slate-100 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <div class="text-xs text-slate-900 mala-font-mid-bold">เลือกแท็บหน้าต่างทั้งหน้าที่จะโคลนเข้าสู่ร้านใหม่ (สลับร้านต้นทางได้ทีละแท็บ)</div>
                                <p class="text-[10.5px] text-slate-500 mala-font-thin">เช่น ดึงแท็บ Chat จากร้านหม่าล่า และดึงแท็บ POS คิดเงินจากร้านคาเฟ่ — กดเข้าพื้นที่ร้านแล้วเปิดใช้งานทุกแท็บที่เลือกได้ทันที 100%</p>
                            </div>
                            <div class="flex flex-wrap items-center gap-1.5">
                                <button type="button" onclick="applyCreateModulePreset('core')" class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-[10.5px] text-slate-700 mala-font-bold cursor-pointer">เฉพาะส่วนสำคัญก่อน</button>
                                <button type="button" onclick="applyCreateModulePreset('full')" class="px-2.5 py-1 rounded-lg bg-slate-900 hover:bg-slate-800 text-[#FFD700] text-[10.5px] mala-font-mid-bold cursor-pointer">เลือกครบทั้ง 9 แท็บ 100%</button>
                            </div>
                        </div>

                        {{-- Hidden module_* mirrors kept cleanly synced with the 9-tab matrix --}}
                        <div class="hidden">
                            <input type="checkbox" name="module_pos_cashier" id="create-mod-pos" value="1" checked>
                            <input type="checkbox" name="module_inventory_materials" id="create-mod-materials" value="1" checked>
                            <input type="checkbox" name="module_store_settings" id="create-mod-settings" value="1" checked>
                            <input type="checkbox" name="module_employees_hr" id="create-mod-employees" value="1" checked>
                            <input type="checkbox" name="module_kitchen_kds" id="create-mod-kitchen" value="1" checked>
                            <input type="checkbox" name="module_online_qr" id="create-mod-online" value="1" checked>
                            <input type="checkbox" name="module_omnichannel_chat" id="create-mod-omnichannel" value="1" checked>
                            <input type="checkbox" name="module_finance_accounting" id="create-mod-finance" value="1" checked>
                        </div>

                        <div id="create-tab-blueprint-matrix" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5">
                            @foreach($systemTabs as $tabKey => $tabMeta)
                                <div class="rounded-xl border border-slate-200 bg-white p-2.5 space-y-2 hover:border-slate-300 transition">
                                    <label class="flex items-start justify-between gap-2 cursor-pointer">
                                        <span class="flex items-start gap-2 min-w-0">
                                            <input type="checkbox" class="create-tab-enable-cb mt-0.5 rounded border-slate-300 text-slate-900"
                                                   data-tab-key="{{ $tabKey }}" checked
                                                   onchange="syncCreateTabsToModules()">
                                            <span class="min-w-0">
                                                <span class="block text-[11.5px] text-slate-900 mala-font-max-bold leading-tight">{{ $tabMeta['label'] }}</span>
                                                <span class="block text-[10px] text-slate-500 mala-font-thin truncate" title="{{ $tabMeta['desc'] }}">{{ $tabMeta['desc'] }}</span>
                                            </span>
                                        </span>
                                        <span class="px-1.5 py-0.5 rounded text-[9px] shrink-0 {{ $tabMeta['tier'] === 'core' ? 'bg-slate-100 text-slate-700' : 'bg-amber-50 text-amber-800' }} mala-font-bold">
                                            {{ $tabMeta['tier'] === 'core' ? 'สำคัญ' : 'เสริม' }}
                                        </span>
                                    </label>
                                    <select class="create-tab-source-sel w-full px-2 py-1 rounded-lg border border-slate-200 bg-slate-50/80 text-[10.5px] text-slate-700 mala-font-mid-bold outline-none focus:border-slate-900"
                                            data-tab-key="{{ $tabKey }}" onchange="syncCreateSourceCheckboxesFromTabSelect(this)">
                                        @foreach($stores as $st)
                                            <option value="{{ $st->id }}" {{ $st->id === $primaryStore->id ? 'selected' : '' }}>
                                                ดึงจาก: {{ $st->name }} ({{ $st->code }})
                                            </option>
                                        @endforeach
                                        <option value="">ไม่ดึงข้อมูล (เริ่มแท็บใหม่เปล่า)</option>
                                    </select>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="ms-card-section space-y-4">
                    <div class="flex items-center gap-2.5 border-b border-slate-100 pb-3">
                        <span class="w-7 h-7 rounded-lg bg-slate-900 text-[#FFD700] flex items-center justify-center shrink-0">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="{{ $iconPaths['storefront'] }}" />
                            </svg>
                        </span>
                        <div>
                            <h4 class="text-sm text-slate-900 mala-font-max-bold">ข้อมูลตัวตนร้านใหม่ ธีมสี และไอคอน</h4>
                            <p class="text-[11px] text-slate-500 mala-font-thin">กำหนดชื่อ ลิงก์ Slug และอัตลักษณ์ของร้านใหม่เพื่อแยกออกจากร้านต้นแบบ</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-x-5 gap-y-3.5">
                        <div>
                            <label class="ms-label mala-font-bold">ชื่อร้านใหม่ * <span class="text-rose-500">(จำเป็น)</span></label>
                            <input type="text" name="name" id="create-store-name" required oninput="autoSuggestStoreSlug(this.value)"
                                   placeholder="เช่น หม่าล่าสตรีท สาขายะลา"
                                   class="ms-input mala-font-mid-bold">
                        </div>
                        <div>
                            <label class="ms-label mala-font-bold">ชื่อย่อร้าน (Short Name)</label>
                            <input type="text" name="short_name" id="create-store-short-name" placeholder="เช่น Mala Yala"
                                   class="ms-input mala-font-thin">
                        </div>
                        <div>
                            <label class="ms-label mala-font-bold">รหัสร้าน (เว้นว่างให้สร้างอัตโนมัติ)</label>
                            <input type="text" name="code" placeholder="เช่น MS-002"
                                   class="ms-input mala-font-thin uppercase">
                        </div>

                        <div>
                            <label class="ms-label mala-font-bold">Slug URL เข้าร้าน (/s/.../login)</label>
                            <input type="text" name="slug" id="create-store-slug" placeholder="mala-yala"
                                   class="ms-input font-mono mala-font-thin">
                        </div>
                        <div>
                            <label class="ms-label mala-font-bold">ประเภทธุรกิจ</label>
                            <input type="text" name="business_type" value="ร้านอาหาร / หม่าล่า POS"
                                   class="ms-input mala-font-thin">
                        </div>
                        <div>
                            <label class="ms-label mala-font-bold">เบอร์โทรติดต่อร้าน</label>
                            <input type="text" name="phone" placeholder="08x-xxx-xxxx"
                                   class="ms-input mala-font-thin">
                        </div>

                        <div class="sm:col-span-2">
                            <label class="ms-label mala-font-bold">สโลแกน / คำอธิบายร้าน</label>
                            <input type="text" name="tagline" placeholder="ระบบขายหน้าร้าน ครัว และสต๊อกแยกสาขาสมบูรณ์"
                                   class="ms-input mala-font-thin">
                        </div>
                        <div>
                            <label class="ms-label mala-font-bold">เลขประจำตัวผู้เสียภาษี (ถ้ามี)</label>
                            <input type="text" name="tax_id" placeholder="0-0000-00000-00-0"
                                   class="ms-input mala-font-thin">
                        </div>

                        <div class="sm:col-span-2 lg:col-span-3">
                            <label class="ms-label mala-font-bold">ที่อยู่ร้านใหม่ (สำหรับแสดงบนบิล / ใบเสร็จ / หน้าล็อกอิน)</label>
                            <input type="text" name="address" placeholder="เลขที่ ถนน ตำบล อำเภอ จังหวัด..."
                                   class="ms-input mala-font-thin">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5 pt-3 border-t border-slate-100">
                        <div>
                            <label class="ms-label mala-font-bold mb-2">ไอคอนสีเดียวประจำร้าน (Monochrome Icon)</label>
                            <input type="hidden" name="logo_icon" id="create-logo-icon" value="storefront">
                            <div class="grid grid-cols-4 gap-2" id="create-icon-picker">
                                @foreach($iconPaths as $key => $path)
                                    <button type="button" data-icon="{{ $key }}" onclick="selectCreateIcon('{{ $key }}')"
                                            class="icon-opt flex flex-col items-center gap-1 p-2 rounded-xl border text-[10px] mala-font-thin transition cursor-pointer {{ $key === 'storefront' ? 'border-slate-900 bg-slate-900 text-[#FFD700]' : 'border-slate-200 bg-slate-50 text-slate-600 hover:bg-slate-100' }}">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $path }}" />
                                        </svg>
                                        <span class="truncate w-full text-center">{{ $iconLabels[$key] }}</span>
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        <div class="flex flex-col justify-between">
                            <div>
                                <label class="ms-label mala-font-bold mb-2">สีธีมประจำร้าน (Theme Accent)</label>
                                <div class="flex flex-wrap items-center gap-2.5">
                                    @foreach($colorSwatches as $hex)
                                        <button type="button" onclick="selectCreateColor('{{ $hex }}')"
                                                class="w-7 h-7 rounded-xl border-2 border-white shadow ring-1 ring-slate-200 transition hover:scale-110 cursor-pointer"
                                                style="background-color: {{ $hex }};" title="{{ $hex }}"></button>
                                    @endforeach
                                    <input type="color" name="theme_color" id="create-theme-color" value="#D97706"
                                           class="w-9 h-8 rounded-xl border border-slate-200 cursor-pointer bg-white p-0.5">
                                </div>
                            </div>
                            <div class="rounded-xl bg-slate-50 border border-slate-200/80 px-3.5 py-2.5 text-[11px] text-slate-500 mala-font-thin mt-3">
                                ขั้นถัดไป: กำหนดหน้า Login แยกของร้านใหม่ และบัญชีผู้ดูแลร้าน
                            </div>
                        </div>
                    </div>

                    {{-- Optional Store Logo (Solid & Watermark) & 1:2.5 Cover Image --}}
                    <div class="pt-4 border-t border-slate-100 space-y-3">
                        <div class="flex items-center justify-between">
                            <div>
                                <div class="text-xs text-slate-800 mala-font-mid-bold">ภาพโลโก้ร้าน & ภาพปกร้าน (ไม่บังคับ — จะใส่หรือไม่ก็ได้)</div>
                                <div class="text-[11px] text-slate-500 mala-font-thin">หากใส่ไว้จะแสดงในการ์ดร้าน หน้า Login และพื้นที่ทำงานร้านโดยอัตโนมัติ</div>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
                            {{-- 1. Solid Logo --}}
                            <div class="rounded-2xl border border-slate-200 bg-slate-50/50 p-3 space-y-2">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-[11px] text-slate-700 mala-font-bold">โลโก้ร้าน (แบบปกติ)</span>
                                    <button type="button" onclick="clearMyStoreImage('create', 'logo')" class="text-[10px] text-rose-600 hover:underline mala-font-bold cursor-pointer">ล้างรูป</button>
                                </div>
                                <div class="w-16 h-16 mx-auto rounded-2xl border border-dashed border-slate-300 bg-white flex items-center justify-center overflow-hidden">
                                    <img id="create-logo-preview" src="" alt="" class="hidden w-full h-full object-cover">
                                    <span id="create-logo-placeholder" class="text-[10px] text-slate-400 mala-font-thin text-center px-1">ไม่มีรูป</span>
                                </div>
                                <input type="file" id="create-logo-file" accept="image/*" onchange="handleMyStoreImageUpload(this, 'create', 'logo')" class="hidden">
                                <input type="hidden" name="logo_base64" id="create-logo-base64">
                                <input type="hidden" name="clear_logo" id="create-logo-clear" value="0">
                                <div class="flex items-center gap-1.5">
                                    <label for="create-logo-file" class="flex-1 text-center py-1.5 px-2 rounded-lg border border-slate-200 bg-white hover:bg-slate-100 text-[10.5px] text-slate-700 mala-font-mid-bold cursor-pointer">อัปโหลดโลโก้</label>
                                </div>
                                <input type="text" name="logo_url" id="create-logo-url" oninput="setMyStoreMediaPreviewFromUrl('create', 'logo', this.value)" placeholder="หรือวาง URL รูปภาพ..." class="ms-input text-[10.5px] py-1">
                            </div>

                            {{-- 2. Watermark Logo --}}
                            <div class="rounded-2xl border border-slate-200 bg-slate-50/50 p-3 space-y-2">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-[11px] text-slate-700 mala-font-bold">โลโก้ร้าน (แบบลายน้ำ)</span>
                                    <button type="button" onclick="clearMyStoreImage('create', 'watermark')" class="text-[10px] text-rose-600 hover:underline mala-font-bold cursor-pointer">ล้างรูป</button>
                                </div>
                                <div class="w-16 h-16 mx-auto rounded-2xl border border-dashed border-slate-300 bg-white flex items-center justify-center overflow-hidden">
                                    <img id="create-watermark-preview" src="" alt="" class="hidden w-full h-full object-contain opacity-60">
                                    <span id="create-watermark-placeholder" class="text-[10px] text-slate-400 mala-font-thin text-center px-1">PNG โปร่งใส</span>
                                </div>
                                <input type="file" id="create-watermark-file" accept="image/*" onchange="handleMyStoreImageUpload(this, 'create', 'watermark')" class="hidden">
                                <input type="hidden" name="watermark_logo_base64" id="create-watermark-base64">
                                <input type="hidden" name="clear_watermark_logo" id="create-watermark-clear" value="0">
                                <div class="flex items-center gap-1.5">
                                    <label for="create-watermark-file" class="flex-1 text-center py-1.5 px-2 rounded-lg border border-slate-200 bg-white hover:bg-slate-100 text-[10.5px] text-slate-700 mala-font-mid-bold cursor-pointer">อัปโหลดลายน้ำ</label>
                                </div>
                                <input type="text" name="watermark_logo_url" id="create-watermark-url" oninput="setMyStoreMediaPreviewFromUrl('create', 'watermark', this.value)" placeholder="หรือวาง URL ลายน้ำ..." class="ms-input text-[10.5px] py-1">
                            </div>

                            {{-- 3. 1:2.5 Horizontal Cover --}}
                            <div class="rounded-2xl border border-slate-200 bg-slate-50/50 p-3 space-y-2">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-[11px] text-slate-700 mala-font-bold">ภาพปกร้าน (1:2.5 แนวนอน)</span>
                                    <button type="button" onclick="clearMyStoreImage('create', 'cover')" class="text-[10px] text-rose-600 hover:underline mala-font-bold cursor-pointer">ล้างรูป</button>
                                </div>
                                <div class="w-full aspect-[5/2] rounded-xl border border-dashed border-slate-300 bg-white flex items-center justify-center overflow-hidden">
                                    <img id="create-cover-preview" src="" alt="" class="hidden w-full h-full object-cover">
                                    <span id="create-cover-placeholder" class="text-[10px] text-slate-400 mala-font-thin text-center px-2">แนวนอน 1:2.5 (1000×400)</span>
                                </div>
                                <input type="file" id="create-cover-file" accept="image/*" onchange="handleMyStoreImageUpload(this, 'create', 'cover')" class="hidden">
                                <input type="hidden" name="cover_image_base64" id="create-cover-base64">
                                <input type="hidden" name="clear_cover_image" id="create-cover-clear" value="0">
                                <div class="flex items-center gap-1.5">
                                    <label for="create-cover-file" class="flex-1 text-center py-1.5 px-2 rounded-lg border border-slate-200 bg-white hover:bg-slate-100 text-[10.5px] text-slate-700 mala-font-mid-bold cursor-pointer">อัปโหลดภาพปก</label>
                                </div>
                                <input type="text" name="cover_image_url" id="create-cover-url" oninput="setMyStoreMediaPreviewFromUrl('create', 'cover', this.value)" placeholder="หรือวาง URL ภาพปก..." class="ms-input text-[10.5px] py-1">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- TAB 2: Dedicated Store Login & Store Admin Account --}}
            <div class="create-tab-panel hidden ms-card-section space-y-5" data-create-panel="2">
                <div class="flex items-center gap-2.5 border-b border-slate-100 pb-3">
                    <span class="w-7 h-7 rounded-lg bg-slate-900 text-[#FFD700] flex items-center justify-center shrink-0">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                        </svg>
                    </span>
                    <div>
                        <h4 class="text-sm text-slate-900 mala-font-max-bold">2. หน้าเข้าสู่ระบบแยก & บัญชีผู้ดูแลร้านใหม่</h4>
                        <p class="text-[11px] text-slate-500 mala-font-thin">หน้าล็อกอิน `/s/slug/login` และรหัสผ่านผู้ดูแลจะแยกจากร้านเดิมอย่างสมบูรณ์</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-x-5 gap-y-4">
                    <div class="sm:col-span-2 lg:col-span-2">
                        <label class="ms-label mala-font-bold">ชื่อหัวข้อหน้า Login</label>
                        <input type="text" name="login_title" id="create-login-title" placeholder="เข้าสู่ระบบ - ชื่อร้านใหม่"
                               class="ms-input mala-font-mid-bold">
                    </div>
                    <div>
                        <label class="ms-label mala-font-bold">ป้ายหัวหน้า Login (Badge)</label>
                        <input type="text" name="login_badge" placeholder="เช่น NEW BRANCH POS"
                               class="ms-input mala-font-thin">
                    </div>
                    <div class="sm:col-span-2 lg:col-span-3">
                        <label class="ms-label mala-font-bold">คำบรรยายใต้หัวข้อหน้า Login</label>
                        <input type="text" name="login_subtitle" value="ระบบจัดการขายหน้าร้าน ครัว และพนักงานแยกส่วน"
                               class="ms-input mala-font-thin">
                    </div>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4 space-y-3.5">
                    <div class="text-xs text-slate-900 mala-font-mid-bold">บัญชีเจ้าของ / แอดมินร้านใหม่ (Store Admin Credentials)</div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-x-5 gap-y-3.5">
                        <div>
                            <label class="ms-label mala-font-bold">ชื่อผู้ดูแลร้านใหม่</label>
                            <input type="text" name="store_admin_name" placeholder="เช่น ผู้จัดการร้านใหม่"
                                   class="ms-input bg-white mala-font-thin">
                        </div>
                        <div>
                            <label class="ms-label mala-font-bold">อีเมลล็อกอินร้านใหม่ * <span class="text-rose-500">(จำเป็น)</span></label>
                            <input type="email" name="store_admin_email" id="create-store-admin-email" required placeholder="admin@newstore.com"
                                   class="ms-input bg-white mala-font-mid-bold">
                        </div>
                        <div>
                            <label class="ms-label mala-font-bold">รหัสผ่านร้านใหม่ * <span class="text-rose-500">(ขั้นต่ำ 6 ตัว)</span></label>
                            <input type="password" name="store_admin_password" id="create-store-admin-password" required minlength="6" placeholder="กำหนดรหัสผ่านใหม่"
                                   class="ms-input bg-white mala-font-mid-bold">
                        </div>
                    </div>
                </div>
            </div>

            {{-- TAB 3: Granular Clone Data & Historical Options --}}
            <div class="create-tab-panel hidden ms-card-section space-y-4" data-create-panel="3">
                <div class="flex items-center gap-2.5 border-b border-slate-100 pb-3">
                    <span class="w-7 h-7 rounded-lg bg-slate-900 text-[#FFD700] flex items-center justify-center shrink-0">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                        </svg>
                    </span>
                    <div>
                        <h4 class="text-sm text-slate-900 mala-font-max-bold">3. เลือกโมดูลข้อมูลที่จะโคลนและประวัติย้อนหลัง</h4>
                        <p class="text-[11px] text-slate-500 mala-font-thin">เลือกอย่างละเอียดว่าส่วนไหนจะดึงจากร้านต้นแบบ และส่วนไหนจะเริ่มใหม่</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div class="rounded-2xl border border-slate-200 p-4 space-y-3">
                        <div class="text-xs text-slate-900 mala-font-mid-bold">ข้อมูลโครงสร้างหลัก (แนะนำให้โคลน 100%)</div>
                        <label class="flex items-start gap-2.5 text-xs cursor-pointer">
                            <input type="checkbox" name="include_catalog_menu" value="1" checked onchange="syncCreateModuleMirror('include_catalog_menu', 'module_pos_cashier')" class="mt-0.5 rounded border-slate-300 text-slate-900">
                            <span>
                                <span class="block text-slate-800 mala-font-bold">หมวดหมู่ เมนูอาหาร ราคา และตัวเลือกสินค้า</span>
                                <span class="text-[11px] text-slate-500 mala-font-thin">โคลนโครงสร้างเมนูหน้าร้าน POS ไปเปิดขายได้ทันที</span>
                            </span>
                        </label>
                        <label class="flex items-start gap-2.5 text-xs cursor-pointer">
                            <input type="checkbox" name="include_raw_materials" value="1" checked onchange="syncCreateModuleMirror('include_raw_materials', 'module_inventory_materials')" class="mt-0.5 rounded border-slate-300 text-slate-900">
                            <span>
                                <span class="block text-slate-800 mala-font-bold">รายการวัตถุดิบ สต๊อกตั้งต้น และราคาวัตถุดิบ</span>
                                <span class="text-[11px] text-slate-500 mala-font-thin">แยกหน่วยนับและฐานข้อมูลสต๊อกของร้านใหม่อิสระ</span>
                            </span>
                        </label>
                        <label class="flex items-start gap-2.5 text-xs cursor-pointer">
                            <input type="checkbox" name="include_store_settings" value="1" checked onchange="syncCreateModuleMirror('include_store_settings', 'module_store_settings')" class="mt-0.5 rounded border-slate-300 text-slate-900">
                            <span>
                                <span class="block text-slate-800 mala-font-bold">การตั้งค่าระบบร้านทั่วไป & กฎความปลอดภัย</span>
                                <span class="text-[11px] text-slate-500 mala-font-thin">ยกเว้นชื่อร้านเดิมและ Sync Credentials ที่ตั้งแยกไว้</span>
                            </span>
                        </label>
                    </div>

                    <div class="rounded-2xl border border-slate-200 p-4 space-y-3 bg-slate-50/50">
                        <div class="text-xs text-slate-900 mala-font-mid-bold">ประวัติเก่าและ Token ซิงค์ (ติ๊กเฉพาะเมื่อต้องการนำไปด้วย)</div>
                        <label class="flex items-start gap-2.5 text-xs cursor-pointer">
                            <input type="checkbox" name="include_history_orders" value="1" class="mt-0.5 rounded border-slate-300 text-slate-900">
                            <span>
                                <span class="block text-slate-800 mala-font-bold">ดึงประวัติออเดอร์ / บิลขายย้อนหลัง</span>
                                <span class="text-[11px] text-slate-500 mala-font-thin">ปกติไม่ติ๊ก เพื่อให้ร้านใหม่เริ่มเลขบิล 001 สะอาด</span>
                            </span>
                        </label>
                        <label class="flex items-start gap-2.5 text-xs cursor-pointer">
                            <input type="checkbox" name="include_history_finance_inventory" value="1" class="mt-0.5 rounded border-slate-300 text-slate-900">
                            <span>
                                <span class="block text-slate-800 mala-font-bold">ดึงประวัติรายรับ-รายจ่าย สต๊อกรายวัน และใบเสร็จ</span>
                                <span class="text-[11px] text-slate-500 mala-font-thin">ดึงรายงานการเงินเก่าเพื่อใช้อ้างอิงในร้านใหม่</span>
                            </span>
                        </label>
                        <label class="flex items-start gap-2.5 text-xs cursor-pointer">
                            <input type="checkbox" name="include_history_omnichannel_chat" value="1" class="mt-0.5 rounded border-slate-300 text-slate-900">
                            <span>
                                <span class="block text-slate-800 mala-font-bold">ดึงประวัติแชทลูกค้า Omnichannel ย้อนหลัง</span>
                                <span class="text-[11px] text-slate-500 mala-font-thin">คัดลอกบทสนทนาเดิมเข้าพื้นที่ร้านใหม่ (ไม่ซิงค์ทับร้านเดิม)</span>
                            </span>
                        </label>
                        <label class="flex items-start gap-2.5 text-xs cursor-pointer">
                            <input type="checkbox" name="include_sync_credentials" value="1" class="mt-0.5 rounded border-slate-300 text-slate-900">
                            <span>
                                <span class="block text-slate-800 mala-font-bold">คัดลอก Webhook / Meta Token / PromptPay QR เดิม</span>
                                <span class="text-[11px] text-slate-500 mala-font-thin">แนะนำให้ "ไม่ติ๊ก" เพื่อให้แต่ละร้านใช้ช่องทางรับเงินและแชทแยกกัน</span>
                            </span>
                        </label>
                    </div>
                </div>
            </div>

            {{-- TAB 4: Employee Pull & Copy vs Transfer --}}
            <div class="create-tab-panel hidden ms-card-section space-y-4" data-create-panel="4">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-b border-slate-100 pb-3">
                    <div class="flex items-center gap-2.5">
                        <span class="w-7 h-7 rounded-lg bg-slate-900 text-[#FFD700] flex items-center justify-center shrink-0">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a4 4 0 00-4-4h-1m-4 6H2v-2a4 4 0 014-4h3m4-4a3.5 3.5 0 11-7 0 3.5 3.5 0 017 0zm7 1a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                        </span>
                        <div>
                            <h4 class="text-sm text-slate-900 mala-font-max-bold">4. ดึงพนักงาน & เลือกข้อมูลพนักงานที่ติดตัวไป</h4>
                            <p class="text-[11px] text-slate-500 mala-font-thin">เลือกรายคนว่าจะ "คัดลอก" (อยู่ทั้ง 2 ร้าน) หรือ "ย้ายขาด" พร้อมติ๊กประวัติที่ต้องการ</p>
                        </div>
                    </div>

                    <label class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-slate-100 text-[11px] text-slate-800 mala-font-mid-bold cursor-pointer">
                        <input type="checkbox" name="include_employees" id="create-include-employees" value="1" checked onchange="syncCreateModuleMirror('include_employees', 'module_employees_hr'); toggleEmployeePanel()" class="rounded border-slate-300 text-slate-900">
                        <span>ดึงพนักงานเข้าสู่ระบบร้านใหม่ด้วย</span>
                    </label>
                </div>

                <div id="create-employees-panel" class="space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 rounded-2xl bg-slate-50 border border-slate-200 p-3.5">
                        <label class="flex items-start gap-2 text-xs cursor-pointer">
                            <input type="checkbox" name="emp_include_profile_permissions" value="1" checked class="mt-0.5 rounded border-slate-300">
                            <span>
                                <span class="block text-slate-800 mala-font-bold">ข้อมูลโปรไฟล์ & สิทธิ์ใช้งาน</span>
                                <span class="text-[11px] text-slate-500 mala-font-thin">ตำแหน่ง สาขา และสิทธิ์ RBAC</span>
                            </span>
                        </label>
                        <label class="flex items-start gap-2 text-xs cursor-pointer">
                            <input type="checkbox" name="emp_include_salary_payroll" value="1" checked class="mt-0.5 rounded border-slate-300">
                            <span>
                                <span class="block text-slate-800 mala-font-bold">เงินเดือน ค่าแรง OT และ KPI</span>
                                <span class="text-[11px] text-slate-500 mala-font-thin">ฐานเงินเดือน เรตวัน/ชั่วโมง</span>
                            </span>
                        </label>
                        <label class="flex items-start gap-2 text-xs cursor-pointer">
                            <input type="checkbox" name="emp_include_schedule_times" value="1" checked class="mt-0.5 rounded border-slate-300">
                            <span>
                                <span class="block text-slate-800 mala-font-bold">ตารางทำงาน & เวลาเข้า-ออก</span>
                                <span class="text-[11px] text-slate-500 mala-font-thin">วันทำงานประจำและช่วงกะ</span>
                            </span>
                        </label>
                        <label class="flex items-start gap-2 text-xs cursor-pointer">
                            <input type="checkbox" name="emp_include_attendance_history" value="1" class="mt-0.5 rounded border-slate-300">
                            <span>
                                <span class="block text-slate-800 mala-font-bold">ประวัติเข้างานเก่า & รูปสแกน</span>
                                <span class="text-[11px] text-slate-500 mala-font-thin">ปกติไม่ติ๊ก เพื่อเริ่มเก็บสถิติใหม่</span>
                            </span>
                        </label>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <input type="text" id="create-emp-search" oninput="filterCreateEmployees()" placeholder="ค้นหาชื่อหรืออีเมลพนักงาน..."
                               class="ms-input sm:w-64">
                        <div class="flex items-center gap-2">
                            <button type="button" onclick="selectAllCreateEmployees(true, 'copy')" class="px-3 py-1.5 rounded-xl border border-slate-200 bg-slate-50 hover:bg-slate-100 text-[11px] text-slate-700 mala-font-bold cursor-pointer">เลือกทั้งหมด (คัดลอก)</button>
                            <button type="button" onclick="selectAllCreateEmployees(false)" class="px-3 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-[11px] text-slate-600 mala-font-thin cursor-pointer">ล้างการเลือก</button>
                        </div>
                    </div>

                    <div class="border border-slate-200 rounded-2xl overflow-hidden max-h-60 overflow-y-auto">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-slate-100 text-slate-600 mala-font-bold sticky top-0">
                                <tr>
                                    <th class="px-3 py-2 w-10 text-center">เลือก</th>
                                    <th class="px-3 py-2">พนักงาน</th>
                                    <th class="px-3 py-2">เงินเดือน / กะงาน</th>
                                    <th class="px-3 py-2 text-center">ประวัติเข้างาน</th>
                                    <th class="px-3 py-2 w-44">รูปแบบการดึง</th>
                                </tr>
                            </thead>
                            <tbody id="create-employees-tbody" class="divide-y divide-slate-100 bg-white">
                                <tr>
                                    <td colspan="5" class="px-4 py-6 text-center text-slate-400 mala-font-thin">กำลังโหลดรายชื่อพนักงานจากร้านต้นแบบ...</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- TAB 5: Independent Deployment, Git, Render & Database --}}
            <div class="create-tab-panel hidden ms-card-section space-y-4" data-create-panel="5">
                <div class="flex items-center gap-2.5 border-b border-slate-100 pb-3">
                    <span class="w-7 h-7 rounded-lg bg-slate-900 text-[#FFD700] flex items-center justify-center shrink-0">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 19V5m0 0l-5 5m5-5l5 5M5 19h14" />
                        </svg>
                    </span>
                    <div>
                        <h4 class="text-sm text-slate-900 mala-font-max-bold">5. การแยกเซิร์ฟเวอร์ ดีพลอย Git / Render และฐานข้อมูลอิสระ</h4>
                        <p class="text-[11px] text-slate-500 mala-font-thin">ระบุข้อมูลอัปเดตแยกส่วนเพื่อให้แต่ละร้านดีพลอยและอัปเกรดได้เองโดยไม่กระทบกัน (แก้ไขเพิ่มทีหลังได้)</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <label class="flex items-start gap-2.5 p-3.5 rounded-2xl border border-slate-200 bg-slate-50/70 cursor-pointer">
                        <input type="radio" name="deployment_mode" value="integrated_isolated" checked class="mt-0.5 text-slate-900">
                        <span class="text-xs">
                            <span class="block text-slate-900 mala-font-mid-bold">ใช้งานได้ทันทีบนระบบแยกส่วน (แนะนำ)</span>
                            <span class="text-[11px] text-slate-500 mala-font-thin">สร้างหน้าล็อกอิน `/s/slug/login`, Sync Key และข้อมูล Snapshot แยกทันที</span>
                        </span>
                    </label>
                    <label class="flex items-start gap-2.5 p-3.5 rounded-2xl border border-slate-200 bg-slate-50/70 cursor-pointer">
                        <input type="radio" name="deployment_mode" value="dedicated_cloud" class="mt-0.5 text-slate-900">
                        <span class="text-xs">
                            <span class="block text-slate-900 mala-font-mid-bold">เชื่อมต่อ Cloud / Render / DB แยกเต็มรูปแบบ</span>
                            <span class="text-[11px] text-slate-500 mala-font-thin">ผูก Git Branch + Render Deploy Hook + Neon Postgres แยกเครื่อง</span>
                        </span>
                    </label>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-x-5 gap-y-3.5">
                    <div>
                        <label class="ms-label mala-font-bold">App Version เริ่มต้น</label>
                        <input type="text" name="app_version" value="v1.0.0" class="ms-input mala-font-mid-bold">
                    </div>
                    <div>
                        <label class="ms-label mala-font-bold">URL เว็บไซต์ร้าน (ถ้ามีโดเมนแยก)</label>
                        <input type="text" name="app_url" placeholder="เว้นว่างเพื่อใช้ /s/slug/login" class="ms-input mala-font-thin">
                    </div>
                    <div>
                        <label class="ms-label mala-font-bold">ประเภทฐานข้อมูล (DB Isolation)</label>
                        <select name="db_connection_type" class="ms-input bg-white mala-font-thin">
                            <option value="isolated_snapshot">Isolated Schema / Snapshot (พร้อมใช้ทันที)</option>
                            <option value="dedicated_postgres">Dedicated PostgreSQL / Neon (แยก DB เฉพาะร้าน)</option>
                        </select>
                    </div>
                    <div>
                        <label class="ms-label mala-font-bold">Git Repository URL</label>
                        <input type="text" name="git_repo_url" placeholder="https://github.com/..." class="ms-input mala-font-thin">
                    </div>
                    <div>
                        <label class="ms-label mala-font-bold">Git Branch</label>
                        <input type="text" name="git_branch" value="main" class="ms-input mala-font-thin">
                    </div>
                    <div>
                        <label class="ms-label mala-font-bold">Render Service ID / ชื่อบริการ</label>
                        <input type="text" name="render_service_id" placeholder="เช่น pos-branch-yala" class="ms-input mala-font-thin">
                    </div>
                    <div class="sm:col-span-2 lg:col-span-3">
                        <label class="ms-label mala-font-bold">Render Deploy Hook URL (สำหรับสั่งดีพลอยร้านนี้โดยเฉพาะ)</label>
                        <input type="url" name="render_deploy_hook_url" placeholder="https://api.render.com/deploy/srv-xxxx?key=xxxx" class="ms-input font-mono mala-font-thin">
                    </div>
                    <div>
                        <label class="ms-label mala-font-bold">Database Host</label>
                        <input type="text" name="db_host" placeholder="ep-xxxx.aws.neon.tech" class="ms-input mala-font-thin">
                    </div>
                    <div>
                        <label class="ms-label mala-font-bold">Database Name</label>
                        <input type="text" name="db_name" placeholder="pos_new_store" class="ms-input mala-font-thin">
                    </div>
                    <div>
                        <label class="ms-label mala-font-bold">Database URL (เข้ารหัสเก็บปลอดภัย)</label>
                        <input type="password" name="db_url" placeholder="postgresql://user:pass@host/db" class="ms-input mala-font-thin">
                    </div>
                </div>
            </div>

            <div id="mystore-create-error" class="hidden rounded-2xl border border-rose-200 bg-rose-50 text-rose-800 px-4 py-3 text-xs mala-font-bold"></div>
        </form>

        {{-- Slim Sticky Footer --}}
        <div class="px-5 py-3 bg-white border-t border-slate-200 flex flex-wrap items-center justify-between gap-3 shrink-0">
            <span class="text-[11px] text-slate-500 mala-font-thin">ระบบจะสร้าง Sync Key, หน้า Login และข้อมูลแยกให้ทันทีโดยไม่กระทบร้านอื่น</span>
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" id="btn-create-prev" onclick="stepCreateModalTab(-1)" class="hidden px-3.5 py-2 rounded-xl border border-slate-200 text-xs text-slate-700 mala-font-bold hover:bg-slate-50 cursor-pointer">← ย้อนกลับ</button>
                <button type="button" id="btn-create-next" onclick="stepCreateModalTab(1)" class="px-3.5 py-2 rounded-xl border border-slate-200 bg-slate-50 text-xs text-slate-800 mala-font-mid-bold hover:bg-slate-100 cursor-pointer">ถัดไป →</button>
                <button type="button" onclick="closeModal('mystore-create-modal')" class="px-3.5 py-2 rounded-xl border border-slate-200 text-xs text-slate-600 mala-font-bold hover:bg-slate-50 cursor-pointer">ยกเลิก</button>
                <button type="submit" form="mystore-create-form" id="btn-submit-create-store"
                        class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-[#FFD700] text-xs mala-font-mid-bold shadow-sm transition cursor-pointer">
                    ยืนยันสร้างระบบ POS ร้านใหม่
                </button>
            </div>
        </div>
    </div>
</div>

{{-- ======================================================================= --}}
{{-- MODAL 2: EDIT STORE + PULL ADDITIONAL STAFF LATER (Calm Tabs)           --}}
{{-- ======================================================================= --}}
<div id="mystore-edit-modal" class="hidden fixed inset-0 z-[80] bg-slate-950/65 backdrop-blur-sm flex items-center justify-center py-6 mystore-modal-backdrop">
    <div class="bg-white rounded-3xl shadow-2xl border border-slate-200 w-full max-w-4xl flex flex-col overflow-hidden mystore-modal-card">
        <div class="px-5 py-3.5 bg-slate-900 text-white flex items-center justify-between shrink-0">
            <div>
                <h3 class="text-sm sm:text-base text-white mala-font-max-bold" id="edit-modal-title">แก้ไขและเพิ่มข้อมูลร้าน</h3>
                <p class="text-[11px] text-slate-300 mala-font-thin" id="edit-modal-subtitle">ปรับปรุงข้อมูลตัวตน หน้าล็อกอิน ระบบแยก DB/Deploy และดึงพนักงานเพิ่ม</p>
            </div>
            <button type="button" onclick="closeModal('mystore-edit-modal')" class="p-1.5 rounded-xl text-slate-400 hover:text-white hover:bg-white/10 cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        {{-- Numbered Horizontal Stepper (Thin lines + Circle Numbers) --}}
        <div class="px-5 py-3 bg-slate-50 border-b border-slate-200 flex items-center justify-between gap-3 shrink-0" id="edit-modal-tabs">
            <div class="flex items-center flex-1 min-w-0 overflow-x-auto py-0.5">
                <button type="button" data-edit-tab="1" onclick="switchEditModalTab(1)" class="edit-tab-btn inline-flex items-center gap-1.5 px-1.5 py-1 rounded-xl shrink-0 cursor-pointer transition">
                    <span class="step-circle w-6 h-6 rounded-full border flex items-center justify-center text-[11px] shrink-0 transition">1</span>
                    <span class="step-label text-[11px] whitespace-nowrap transition">ข้อมูลร้าน &amp; หน้าล็อกอิน</span>
                </button>
                <span class="edit-step-line h-px flex-1 min-w-[14px] bg-slate-200 mx-1 transition" data-after-step="1"></span>
                <button type="button" id="btn-edit-tab-clone" data-edit-tab="2" onclick="switchEditModalTab(2)" class="edit-tab-btn inline-flex items-center gap-1.5 px-1.5 py-1 rounded-xl shrink-0 cursor-pointer transition">
                    <span class="step-circle w-6 h-6 rounded-full border flex items-center justify-center text-[11px] shrink-0 transition">2</span>
                    <span class="step-label text-[11px] whitespace-nowrap transition">โคลนระบบ &amp; ซิงค์ข้อมูล</span>
                </button>
                <span class="edit-step-line h-px flex-1 min-w-[14px] bg-slate-200 mx-1 transition" data-after-step="2"></span>
                <button type="button" data-edit-tab="3" onclick="switchEditModalTab(3)" class="edit-tab-btn inline-flex items-center gap-1.5 px-1.5 py-1 rounded-xl shrink-0 cursor-pointer transition">
                    <span class="step-circle w-6 h-6 rounded-full border flex items-center justify-center text-[11px] shrink-0 transition">3</span>
                    <span class="step-label text-[11px] whitespace-nowrap transition">Cloud / DB &amp; Sync</span>
                </button>
                <span class="edit-step-line h-px flex-1 min-w-[14px] bg-slate-200 mx-1 transition" data-after-step="3"></span>
                <button type="button" id="btn-edit-tab-staff" data-edit-tab="4" onclick="switchEditModalTab(4)" class="edit-tab-btn inline-flex items-center gap-1.5 px-1.5 py-1 rounded-xl shrink-0 cursor-pointer transition">
                    <span class="step-circle w-6 h-6 rounded-full border flex items-center justify-center text-[11px] shrink-0 transition">4</span>
                    <span class="step-label text-[11px] whitespace-nowrap transition">ดึงพนักงานเพิ่ม</span>
                </button>
            </div>
            <button type="button" id="btn-edit-show-all" onclick="toggleEditAllSections()" class="shrink-0 px-2.5 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-100 text-[11px] text-slate-600 mala-font-thin cursor-pointer transition">
                แสดงทั้งหมด
            </button>
        </div>

        <form id="mystore-edit-form" novalidate onsubmit="submitEditStore(event)" class="flex-1 overflow-y-auto p-5 sm:p-6 space-y-5 bg-slate-50/50">
            <input type="hidden" id="edit-store-id">

            {{-- EDIT TAB 1: Identity & Login --}}
            <div class="edit-tab-panel space-y-5" data-edit-panel="1">
                <div class="ms-card-section space-y-4">
                    <h4 class="text-sm text-slate-900 mala-font-max-bold border-b border-slate-100 pb-2.5">ข้อมูลตัวตน & สถานะร้าน</h4>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-x-5 gap-y-3.5">
                        <div>
                            <label class="ms-label mala-font-bold">ชื่อร้าน</label>
                            <input type="text" name="name" id="edit-name" required class="ms-input mala-font-mid-bold">
                        </div>
                        <div>
                            <label class="ms-label mala-font-bold">ชื่อย่อร้าน</label>
                            <input type="text" name="short_name" id="edit-short-name" class="ms-input mala-font-thin">
                        </div>
                        <div>
                            <label class="ms-label mala-font-bold">สถานะการทำงาน</label>
                            <select name="status" id="edit-status" class="ms-input bg-white mala-font-mid-bold">
                                <option value="ACTIVE">เปิดใช้งาน (ACTIVE)</option>
                                <option value="MAINTENANCE">ปิดปรับปรุง (MAINTENANCE)</option>
                                <option value="SUSPENDED">ระงับชั่วคราว (SUSPENDED)</option>
                            </select>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="ms-label mala-font-bold">คำอธิบาย / สโลแกน</label>
                            <input type="text" name="tagline" id="edit-tagline" class="ms-input mala-font-thin">
                        </div>
                        <div>
                            <label class="ms-label mala-font-bold">สีธีมร้าน & ไอคอน</label>
                            <div class="flex items-center gap-2">
                                <input type="color" name="theme_color" id="edit-theme-color" class="w-9 h-8 rounded-lg border border-slate-200 cursor-pointer p-0.5 bg-white">
                                <select name="logo_icon" id="edit-logo-icon" class="ms-input bg-white mala-font-thin flex-1">
                                    @foreach($iconLabels as $k => $lbl)
                                        <option value="{{ $k }}">{{ $lbl }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div>
                            <label class="ms-label mala-font-bold">เบอร์โทรศัพท์</label>
                            <input type="text" name="phone" id="edit-phone" class="ms-input mala-font-thin">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="ms-label mala-font-bold">ที่อยู่ร้าน</label>
                            <input type="text" name="address" id="edit-address" class="ms-input mala-font-thin">
                        </div>
                    </div>

                    {{-- Edit Optional Branding Media --}}
                    <div class="pt-3 border-t border-slate-100 space-y-2.5">
                        <div class="text-[11px] text-slate-700 mala-font-mid-bold">ภาพโลโก้ ลายน้ำ และภาพปกร้าน (1:2.5 แนวนอน — ไม่บังคับ)</div>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div class="rounded-xl border border-slate-200 bg-slate-50/50 p-2.5 space-y-1.5">
                                <div class="flex items-center justify-between">
                                    <span class="text-[11px] text-slate-700 mala-font-bold">โลโก้ร้าน (ปกติ)</span>
                                    <button type="button" onclick="clearMyStoreImage('edit', 'logo')" class="text-[10px] text-rose-600 hover:underline mala-font-bold cursor-pointer">ล้าง</button>
                                </div>
                                <div class="w-14 h-14 mx-auto rounded-xl border border-dashed border-slate-300 bg-white flex items-center justify-center overflow-hidden">
                                    <img id="edit-logo-preview" src="" alt="" class="hidden w-full h-full object-cover">
                                    <span id="edit-logo-placeholder" class="text-[10px] text-slate-400 mala-font-thin">ไม่มีรูป</span>
                                </div>
                                <input type="file" id="edit-logo-file" accept="image/*" onchange="handleMyStoreImageUpload(this, 'edit', 'logo')" class="hidden">
                                <input type="hidden" id="edit-logo-base64">
                                <input type="hidden" id="edit-logo-clear" value="0">
                                <label for="edit-logo-file" class="block w-full text-center py-1 px-2 rounded-lg border border-slate-200 bg-white hover:bg-slate-100 text-[10px] text-slate-700 mala-font-mid-bold cursor-pointer">เลือกรูปโลโก้</label>
                                <input type="text" id="edit-logo-url" oninput="setMyStoreMediaPreviewFromUrl('edit', 'logo', this.value)" placeholder="หรือ URL โลโก้..." class="ms-input text-[10px] py-1">
                            </div>

                            <div class="rounded-xl border border-slate-200 bg-slate-50/50 p-2.5 space-y-1.5">
                                <div class="flex items-center justify-between">
                                    <span class="text-[11px] text-slate-700 mala-font-bold">โลโก้ (ลายน้ำ)</span>
                                    <button type="button" onclick="clearMyStoreImage('edit', 'watermark')" class="text-[10px] text-rose-600 hover:underline mala-font-bold cursor-pointer">ล้าง</button>
                                </div>
                                <div class="w-14 h-14 mx-auto rounded-xl border border-dashed border-slate-300 bg-white flex items-center justify-center overflow-hidden">
                                    <img id="edit-watermark-preview" src="" alt="" class="hidden w-full h-full object-contain opacity-60">
                                    <span id="edit-watermark-placeholder" class="text-[10px] text-slate-400 mala-font-thin">ลายน้ำ</span>
                                </div>
                                <input type="file" id="edit-watermark-file" accept="image/*" onchange="handleMyStoreImageUpload(this, 'edit', 'watermark')" class="hidden">
                                <input type="hidden" id="edit-watermark-base64">
                                <input type="hidden" id="edit-watermark-clear" value="0">
                                <label for="edit-watermark-file" class="block w-full text-center py-1 px-2 rounded-lg border border-slate-200 bg-white hover:bg-slate-100 text-[10px] text-slate-700 mala-font-mid-bold cursor-pointer">เลือกรูปลายน้ำ</label>
                                <input type="text" id="edit-watermark-url" oninput="setMyStoreMediaPreviewFromUrl('edit', 'watermark', this.value)" placeholder="หรือ URL ลายน้ำ..." class="ms-input text-[10px] py-1">
                            </div>

                            <div class="rounded-xl border border-slate-200 bg-slate-50/50 p-2.5 space-y-1.5">
                                <div class="flex items-center justify-between">
                                    <span class="text-[11px] text-slate-700 mala-font-bold">ภาพปก (1:2.5)</span>
                                    <button type="button" onclick="clearMyStoreImage('edit', 'cover')" class="text-[10px] text-rose-600 hover:underline mala-font-bold cursor-pointer">ล้าง</button>
                                </div>
                                <div class="w-full aspect-[5/2] rounded-lg border border-dashed border-slate-300 bg-white flex items-center justify-center overflow-hidden">
                                    <img id="edit-cover-preview" src="" alt="" class="hidden w-full h-full object-cover">
                                    <span id="edit-cover-placeholder" class="text-[10px] text-slate-400 mala-font-thin">1:2.5 แนวนอน</span>
                                </div>
                                <input type="file" id="edit-cover-file" accept="image/*" onchange="handleMyStoreImageUpload(this, 'edit', 'cover')" class="hidden">
                                <input type="hidden" id="edit-cover-base64">
                                <input type="hidden" id="edit-cover-clear" value="0">
                                <label for="edit-cover-file" class="block w-full text-center py-1 px-2 rounded-lg border border-slate-200 bg-white hover:bg-slate-100 text-[10px] text-slate-700 mala-font-mid-bold cursor-pointer">เลือกภาพปกร้าน</label>
                                <input type="text" id="edit-cover-url" oninput="setMyStoreMediaPreviewFromUrl('edit', 'cover', this.value)" placeholder="หรือ URL ภาพปก..." class="ms-input text-[10px] py-1">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="ms-card-section space-y-4">
                    <h4 class="text-sm text-slate-900 mala-font-max-bold border-b border-slate-100 pb-2.5">หน้าล็อกอินร้าน & รหัสผ่านแอดมินร้าน</h4>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-x-4 gap-y-3.5">
                        <div>
                            <label class="ms-label mala-font-bold">หัวข้อหน้า Login</label>
                            <input type="text" name="login_title" id="edit-login-title" class="ms-input mala-font-thin">
                        </div>
                        <div>
                            <label class="ms-label mala-font-bold">ป้าย Login Badge</label>
                            <input type="text" name="login_badge" id="edit-login-badge" class="ms-input mala-font-thin">
                        </div>
                        <div>
                            <label class="ms-label mala-font-bold">อีเมลแอดมินร้าน</label>
                            <input type="email" name="store_admin_email" id="edit-store-admin-email" class="ms-input mala-font-mid-bold">
                        </div>
                        <div>
                            <label class="ms-label mala-font-bold">ตั้งรหัสผ่านใหม่ (เว้นว่างได้)</label>
                            <input type="password" name="store_admin_password" id="edit-store-admin-password" minlength="6" placeholder="••••••" class="ms-input mala-font-thin">
                        </div>
                    </div>
                </div>
            </div>

            {{-- EDIT TAB 2: Modular Clone Selector & Two-Tier Sync --}}
            <div class="edit-tab-panel hidden ms-card-section space-y-4" data-edit-panel="2" id="edit-clone-sync-section">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-b border-slate-100 pb-3">
                    <div>
                        <h4 class="text-sm text-slate-900 mala-font-max-bold">เลือกโคลนเฉพาะระบบ &amp; ซิงค์ข้อมูลสองจังหวะ</h4>
                        <p class="text-[11px] text-slate-500 mala-font-thin">เลือกได้ว่าจะโคลน/อัปเดตเฉพาะระบบใด โดยระบบจะซิงค์ส่วนสำคัญก่อน แล้วค่อยซิงค์เต็มระบบได้โดยไม่ทับหน้าล็อกอินและ Sync Key เดิม</p>
                    </div>
                    <div id="edit-clone-preset-btns" class="flex items-center gap-1.5 shrink-0">
                        <button type="button" onclick="selectEditClonePreset('core')" class="px-2.5 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-[11px] text-slate-700 mala-font-bold cursor-pointer">เลือกส่วนสำคัญก่อน</button>
                        <button type="button" onclick="selectEditClonePreset('full')" class="px-2.5 py-1.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-[#FFD700] text-[11px] mala-font-mid-bold cursor-pointer">เลือกครบทุกระบบ</button>
                    </div>
                </div>

                <div id="edit-clone-primary-notice" class="hidden rounded-2xl border border-amber-200 bg-amber-50/70 px-4 py-3 text-xs text-amber-900 mala-font-mid-bold">
                    ร้านต้นแบบหลักใช้ฐานข้อมูลจริงของระบบโดยตรง จึงไม่จำเป็นต้องโคลนเข้าหาตัวเอง — ใช้เป็นร้านต้นทางสำหรับส่งระบบไปร้านสาขาอื่นได้เลย
                </div>

                <div id="edit-clone-non-primary-box" class="space-y-4">
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-3.5 items-start">
                        <div class="space-y-1.5">
                            <label class="ms-label mala-font-bold">เลือกร้านต้นทางสำหรับโคลน / ซิงค์ (เลือกได้มากกว่า 1 ร้าน)</label>
                            <div id="edit-source-stores-picker" class="flex flex-wrap gap-1.5">
                                @foreach($stores as $st)
                                    <label class="edit-source-store-chip inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-[11px] cursor-pointer transition" data-store-id="{{ $st->id }}">
                                        <input type="checkbox" class="edit-source-store-cb rounded border-slate-300 text-slate-900"
                                               value="{{ $st->id }}" onchange="handleEditMultiSourceChange()">
                                        <span class="text-slate-900 mala-font-mid-bold">{{ $st->name }}</span>
                                        <span class="text-[10px] text-slate-500 mala-font-thin">({{ $st->code }})</span>
                                    </label>
                                @endforeach
                            </div>
                            <input type="hidden" id="edit-clone-source-store-id" value="{{ $primaryStore->id }}">
                        </div>
                        <div class="rounded-xl border border-slate-200 bg-slate-50/80 px-3.5 py-2.5 space-y-1.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[10.5px] text-slate-500 mala-font-bold">ความคืบหน้าการซิงค์ (ส่วนสำคัญ → เต็มระบบ)</span>
                                <div class="flex items-center gap-1">
                                    <span id="edit-sync-stage-1-pill" class="px-2 py-0.5 rounded-full text-[9.5px] border border-slate-200 bg-white text-slate-600 mala-font-bold">ขั้น 1: รอ</span>
                                    <span id="edit-sync-stage-2-pill" class="px-2 py-0.5 rounded-full text-[9.5px] border border-slate-200 bg-white text-slate-600 mala-font-bold">ขั้น 2: รอ</span>
                                </div>
                            </div>
                            <div id="edit-clone-source-preview" class="text-[11px] text-slate-700 mala-font-thin">พร้อมโคลนและซิงค์แบบผสมร้านทีละแท็บ</div>
                        </div>
                    </div>

                    {{-- Per-Tab 9-Tab Mix-and-Match Matrix for Existing Store --}}
                    <div id="edit-tab-blueprint-matrix" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5">
                        @foreach($systemTabs as $tabKey => $tabMeta)
                            <div class="rounded-xl border border-slate-200 bg-white p-2.5 space-y-2 hover:border-slate-300 transition">
                                <label class="flex items-start justify-between gap-2 cursor-pointer">
                                    <span class="flex items-start gap-2 min-w-0">
                                        <input type="checkbox" class="edit-tab-enable-cb mt-0.5 rounded border-slate-300 text-slate-900"
                                               data-tab-key="{{ $tabKey }}" checked>
                                        <span class="min-w-0">
                                            <span class="block text-[11.5px] text-slate-900 mala-font-max-bold leading-tight">{{ $tabMeta['label'] }}</span>
                                            <span class="block text-[10px] text-slate-500 mala-font-thin truncate" title="{{ $tabMeta['desc'] }}">{{ $tabMeta['desc'] }}</span>
                                        </span>
                                    </span>
                                    <span class="px-1.5 py-0.5 rounded text-[9px] shrink-0 {{ $tabMeta['tier'] === 'core' ? 'bg-slate-100 text-slate-700' : 'bg-amber-50 text-amber-800' }} mala-font-bold">
                                        {{ $tabMeta['tier'] === 'core' ? 'ขั้น 1' : 'ขั้น 2' }}
                                    </span>
                                </label>
                                <select class="edit-tab-source-sel w-full px-2 py-1 rounded-lg border border-slate-200 bg-slate-50/80 text-[10.5px] text-slate-700 mala-font-mid-bold outline-none focus:border-slate-900"
                                        data-tab-key="{{ $tabKey }}" onchange="syncEditSourceCheckboxesFromTabSelect(this)">
                                    @foreach($stores as $st)
                                        <option value="{{ $st->id }}">ดึงจาก: {{ $st->name }} ({{ $st->code }})</option>
                                    @endforeach
                                </select>
                            </div>
                        @endforeach
                    </div>

                    {{-- Optional Historical Data & Sync Credentials Strip --}}
                    <div class="rounded-2xl border border-slate-200 bg-slate-50/60 p-3 flex flex-wrap gap-x-4 gap-y-2 text-[11px]">
                        <label class="inline-flex items-center gap-1.5 text-slate-700 cursor-pointer mala-font-bold">
                            <input type="checkbox" id="edit-hist-orders" class="rounded border-slate-300 text-slate-900">
                            <span>ดึงประวัติบิลออเดอร์เก่า (KDS)</span>
                        </label>
                        <label class="inline-flex items-center gap-1.5 text-slate-700 cursor-pointer mala-font-bold">
                            <input type="checkbox" id="edit-hist-omnichannel" class="rounded border-slate-300 text-slate-900">
                            <span>ดึงประวัติแชทลูกค้าย้อนหลัง (Chat)</span>
                        </label>
                        <label class="inline-flex items-center gap-1.5 text-slate-700 cursor-pointer mala-font-bold">
                            <input type="checkbox" id="edit-hist-finance" class="rounded border-slate-300 text-slate-900">
                            <span>ดึงรายรับ-รายจ่าย &amp; ใบเสร็จเก่า</span>
                        </label>
                        <label class="inline-flex items-center gap-1.5 text-amber-800 cursor-pointer mala-font-thin">
                            <input type="checkbox" id="edit-mod-sync-creds" class="rounded border-slate-300 text-amber-700">
                            <span>คัดลอก Webhook / Meta Token เดิม</span>
                        </label>
                    </div>

                    <div id="edit-sync-result-banner" class="hidden rounded-xl border px-3.5 py-2.5 text-xs mala-font-bold"></div>

                    <div class="flex flex-wrap items-center justify-between gap-2.5 pt-2 border-t border-slate-100">
                        <span class="text-[10.5px] text-slate-500 mala-font-thin">กดปุ่มด้านขวาเพื่อซิงค์ลงพื้นที่ร้านจริงทันที หรือกด "บันทึกการแก้ไข" เพื่อเก็บโครงสร้างแท็บ</span>
                        <div class="flex flex-wrap items-center gap-2">
                            <button type="button" id="btn-edit-sync-core" onclick="syncEditStoreModules('core')"
                                    class="px-3.5 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-xs text-slate-800 mala-font-mid-bold cursor-pointer transition">
                                1. ซิงค์ส่วนสำคัญก่อน
                            </button>
                            <button type="button" id="btn-edit-sync-full" onclick="syncEditStoreModules('staged_all')"
                                    class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-[#FFD700] text-xs mala-font-mid-bold cursor-pointer transition">
                                2. ซิงค์ส่วนสำคัญ + เต็มระบบ
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            {{-- EDIT TAB 3: Independent Cloud / DB / Sync Key --}}
            <div class="edit-tab-panel hidden ms-card-section space-y-4" data-edit-panel="3">
                <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
                    <h4 class="text-sm text-slate-900 mala-font-max-bold">การแยกส่วน Cloud / Render / DB / Sync Key</h4>
                    <label class="inline-flex items-center gap-1.5 text-xs text-amber-800 mala-font-bold cursor-pointer">
                        <input type="checkbox" name="regenerate_sync_key" id="edit-regen-sync-key" value="1" class="rounded border-slate-300">
                        <span>สร้าง Sync Key ใหม่</span>
                    </label>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-x-5 gap-y-3.5">
                    <div>
                        <label class="ms-label mala-font-bold">App Version</label>
                        <input type="text" name="app_version" id="edit-app-version" class="ms-input mala-font-mid-bold">
                    </div>
                    <div>
                        <label class="ms-label mala-font-bold">Git Branch</label>
                        <input type="text" name="git_branch" id="edit-git-branch" class="ms-input mala-font-thin">
                    </div>
                    <div>
                        <label class="ms-label mala-font-bold">Render Service ID</label>
                        <input type="text" name="render_service_id" id="edit-render-service-id" class="ms-input mala-font-thin">
                    </div>
                    <div class="sm:col-span-3">
                        <label class="ms-label mala-font-bold">Render Deploy Hook URL</label>
                        <input type="url" name="render_deploy_hook_url" id="edit-render-deploy-hook-url" class="ms-input font-mono mala-font-thin">
                    </div>
                    <div>
                        <label class="ms-label mala-font-bold">Database Host</label>
                        <input type="text" name="db_host" id="edit-db-host" class="ms-input mala-font-thin">
                    </div>
                    <div>
                        <label class="ms-label mala-font-bold">Database Name</label>
                        <input type="text" name="db_name" id="edit-db-name" class="ms-input mala-font-thin">
                    </div>
                    <div>
                        <label class="ms-label mala-font-bold">อัปเดต Database URL (<span id="edit-db-masked-label" class="mala-font-thin text-slate-500">-</span>)</label>
                        <input type="password" name="db_url" id="edit-db-url" placeholder="ใส่ใหม่เมื่อต้องการเปลี่ยน" class="ms-input mala-font-thin">
                    </div>
                </div>
            </div>

            {{-- EDIT TAB 4: Optional Pull Additional Staff Later --}}
            <div class="edit-tab-panel hidden ms-card-section space-y-4" data-edit-panel="4" id="edit-pull-staff-section">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 border-b border-slate-100 pb-2.5">
                    <div>
                        <h4 class="text-sm text-slate-900 mala-font-max-bold">ดึงพนักงานเพิ่มย้อนหลังเข้าร้านนี้</h4>
                        <p class="text-[11px] text-slate-500 mala-font-thin">เลือกพนักงานจากร้านต้นแบบเพื่อคัดลอกหรือย้ายขาดเข้ามาเพิ่มเติมได้ทุกเมื่อ</p>
                    </div>
                    <select id="edit-pull-source-id" onchange="loadEditPullEmployees()" class="ms-input sm:w-64 bg-white mala-font-bold">
                        @foreach($stores as $st)
                            <option value="{{ $st->id }}">ดึงจาก: {{ $st->name }} ({{ $st->code }})</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex flex-wrap gap-4 text-xs">
                    <label class="inline-flex items-center gap-1.5 cursor-pointer"><input type="checkbox" id="edit-emp-profile" checked class="rounded border-slate-300"> โปรไฟล์ & สิทธิ์</label>
                    <label class="inline-flex items-center gap-1.5 cursor-pointer"><input type="checkbox" id="edit-emp-salary" checked class="rounded border-slate-300"> เงินเดือน & OT</label>
                    <label class="inline-flex items-center gap-1.5 cursor-pointer"><input type="checkbox" id="edit-emp-schedule" checked class="rounded border-slate-300"> ตารางงาน</label>
                    <label class="inline-flex items-center gap-1.5 cursor-pointer"><input type="checkbox" id="edit-emp-attendance" class="rounded border-slate-300"> ประวัติเข้างานย้อนหลัง</label>
                </div>

                <div class="border border-slate-200 rounded-xl overflow-hidden max-h-52 overflow-y-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-100 text-slate-600 mala-font-bold sticky top-0">
                            <tr>
                                <th class="px-3 py-2 w-10 text-center">ดึง</th>
                                <th class="px-3 py-2">พนักงาน</th>
                                <th class="px-3 py-2 w-40">รูปแบบ</th>
                            </tr>
                        </thead>
                        <tbody id="edit-pull-employees-tbody" class="divide-y divide-slate-100 bg-white"></tbody>
                    </table>
                </div>
            </div>

            <div id="mystore-edit-error" class="hidden rounded-2xl border border-rose-200 bg-rose-50 text-rose-800 px-4 py-3 text-xs mala-font-bold"></div>
        </form>

        <div class="px-5 py-3 bg-white border-t border-slate-200 flex items-center justify-end gap-2.5 shrink-0">
            <button type="button" onclick="closeModal('mystore-edit-modal')" class="px-4 py-2 rounded-xl border border-slate-200 text-xs text-slate-700 mala-font-bold cursor-pointer">ปิด</button>
            <button type="submit" form="mystore-edit-form" id="btn-submit-edit-store" class="px-5 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-[#FFD700] text-xs mala-font-mid-bold cursor-pointer">บันทึกการแก้ไข</button>
        </div>
    </div>
</div>

{{-- ======================================================================= --}}
{{-- MODAL 3: INDEPENDENT DEPLOY & BLUEPRINT EXPORTER (Clean Tabs)           --}}
{{-- ======================================================================= --}}
<div id="mystore-deploy-modal" class="hidden fixed inset-0 z-[80] bg-slate-950/65 backdrop-blur-sm flex items-center justify-center py-6 mystore-modal-backdrop">
    <div class="bg-white rounded-3xl shadow-2xl border border-slate-200 w-full max-w-3xl flex flex-col overflow-hidden mystore-modal-card">
        <div class="px-5 py-3.5 bg-slate-900 text-white flex items-center justify-between shrink-0">
            <div>
                <h3 class="text-sm sm:text-base text-white mala-font-max-bold" id="deploy-modal-title">ดีพลอยแยกส่วนเฉพาะร้าน</h3>
                <p class="text-[11px] text-slate-300 mala-font-thin">อัปเดตเวอร์ชันหรือยิง Render Deploy Hook ของร้านนี้โดยไม่กระทบร้านอื่น</p>
            </div>
            <button type="button" onclick="closeModal('mystore-deploy-modal')" class="p-1.5 rounded-xl text-slate-400 hover:text-white hover:bg-white/10 cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <div class="flex-1 overflow-y-auto p-5 sm:p-6 space-y-5 bg-slate-50/50">
            <input type="hidden" id="deploy-store-id">

            <div class="ms-card-section space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-5 gap-y-3.5">
                    <div>
                        <label class="ms-label mala-font-bold">App Version</label>
                        <input type="text" id="deploy-app-version" class="ms-input mala-font-mid-bold">
                    </div>
                    <div>
                        <label class="ms-label mala-font-bold">Git Branch</label>
                        <input type="text" id="deploy-git-branch" class="ms-input mala-font-thin">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="ms-label mala-font-bold">Render Deploy Hook URL</label>
                        <input type="url" id="deploy-hook-url" placeholder="https://api.render.com/deploy/..." class="ms-input font-mono mala-font-thin">
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-slate-100">
                    <div class="text-[11px] text-slate-500 mala-font-thin" id="deploy-last-status-note">-</div>
                    <button type="button" onclick="triggerDeployNow()" id="btn-trigger-deploy-now"
                            class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-[#FFD700] text-xs mala-font-mid-bold cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 19V5m0 0l-5 5m5-5l5 5M5 19h14" />
                        </svg>
                        <span>สั่ง Deploy / Sync แยกส่วนทันที</span>
                    </button>
                </div>

                <div id="deploy-result-banner" class="hidden rounded-xl px-4 py-2.5 text-xs mala-font-bold"></div>
            </div>

            <div class="ms-card-section space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-2.5">
                    <div class="flex items-center gap-1.5">
                        <button type="button" id="deploy-bp-btn-yaml" onclick="switchDeployBlueprintTab('yaml')" class="px-3 py-1.5 rounded-xl text-[11px] mala-font-mid-bold bg-slate-900 text-white cursor-pointer">render.yaml Blueprint</button>
                        <button type="button" id="deploy-bp-btn-env" onclick="switchDeployBlueprintTab('env')" class="px-3 py-1.5 rounded-xl text-[11px] mala-font-bold bg-slate-100 text-slate-600 hover:bg-slate-200 cursor-pointer">.env Template</button>
                    </div>
                    <button type="button" id="btn-copy-active-blueprint" onclick="copyActiveBlueprint()" class="px-3 py-1.5 rounded-xl border border-slate-200 bg-slate-50 hover:bg-slate-100 text-[11px] text-slate-700 mala-font-bold cursor-pointer">คัดลอกโค้ดนี้</button>
                </div>
                <pre id="deploy-render-yaml" class="rounded-xl bg-slate-950 text-amber-300 p-4 text-[11px] font-mono overflow-x-auto leading-relaxed max-h-56"></pre>
                <pre id="deploy-env-template" class="hidden rounded-xl bg-slate-900 text-emerald-300 p-4 text-[11px] font-mono overflow-x-auto leading-relaxed max-h-56"></pre>
            </div>
        </div>
    </div>
</div>

{{-- ======================================================================= --}}
{{-- MODAL 4: ROOT-ONLY SUPER ADMIN GOVERNANCE (salaemaemunib@gmail.com)     --}}
{{-- ======================================================================= --}}
@if(!empty($isRootSuperAdmin))
<div id="mystore-superadmin-modal" class="hidden fixed inset-0 z-[80] bg-slate-950/65 backdrop-blur-sm flex items-center justify-center py-6 mystore-modal-backdrop">
    <div class="bg-white rounded-3xl shadow-2xl border border-slate-200 w-full max-w-xl flex flex-col overflow-hidden mystore-modal-card">
        <div class="px-5 py-3.5 bg-slate-900 text-white flex items-center justify-between shrink-0">
            <div>
                <h3 class="text-sm sm:text-base text-[#FFD700] mala-font-max-bold">จัดการสิทธิ์ Super Admin (Root Authority Only)</h3>
                <p class="text-[11px] text-slate-300 mala-font-thin">เฉพาะ {{ $rootSuperAdminEmail }} เท่านั้นที่สามารถอนุญาตหรือถอดถอนสิทธิ์เห็นปุ่ม MyStore</p>
            </div>
            <button type="button" onclick="closeModal('mystore-superadmin-modal')" class="p-1.5 rounded-xl text-slate-400 hover:text-white hover:bg-white/10 cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <form onsubmit="submitSuperAdmins(event)" class="flex-1 overflow-y-auto p-5 sm:p-6 space-y-4">
            <div class="rounded-2xl border border-amber-200 bg-amber-50/70 px-4 py-3 flex items-center justify-between">
                <div>
                    <div class="text-xs text-amber-900 mala-font-max-bold">Root Super Admin (หลักถาวร — ถอดถอนไม่ได้)</div>
                    <div class="text-[11px] text-amber-800 mala-font-thin mt-0.5">Munib Salaemae · {{ $rootSuperAdminEmail }}</div>
                </div>
                <span class="px-2.5 py-1 rounded-full bg-amber-200/80 text-amber-950 text-[10px] mala-font-mid-bold">ROOT OWNER</span>
            </div>

            <div>
                <label class="ms-label mala-font-bold mb-1.5">เลือกบัญชีที่ได้รับสิทธิ์เห็นปุ่ม MyStore (Super Admin รอง)</label>
                <div class="border border-slate-200 rounded-2xl divide-y divide-slate-100 max-h-56 overflow-y-auto">
                    @foreach($systemUsers as $su)
                        @php
                            $em = strtolower(trim((string) ($su['email'] ?? '')));
                            $isRootRow = $em === strtolower($rootSuperAdminEmail);
                            $checked = !$isRootRow && in_array($em, $appointedSuperAdmins, true);
                        @endphp
                        @if($em !== '' && !$isRootRow)
                            <label class="flex items-center justify-between px-4 py-2.5 hover:bg-slate-50 cursor-pointer">
                                <div>
                                    <div class="text-xs text-slate-900 mala-font-mid-bold">{{ $su['name'] ?? $em }}</div>
                                    <div class="text-[11px] text-slate-500 mala-font-thin">{{ $em }} · {{ $su['role_label'] ?? ($su['role'] ?? 'Admin') }}</div>
                                </div>
                                <input type="checkbox" class="superadmin-email-cb rounded border-slate-300 text-amber-600" value="{{ $em }}" {{ $checked ? 'checked' : '' }}>
                            </label>
                        @endif
                    @endforeach
                </div>
            </div>

            <div>
                <label class="ms-label mala-font-bold">หรือเพิ่มอีเมลเพิ่มเติม (คั่นด้วยลูกน้ำ)</label>
                <input type="text" id="superadmin-extra-emails" placeholder="partner@malastreet.com" class="ms-input mala-font-thin">
            </div>

            <div id="superadmin-modal-status" class="hidden rounded-xl px-4 py-2.5 text-xs mala-font-bold"></div>

            <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="closeModal('mystore-superadmin-modal')" class="px-4 py-2 rounded-xl border border-slate-200 text-xs text-slate-700 mala-font-bold cursor-pointer">ปิด</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-slate-900 text-[#FFD700] text-xs mala-font-mid-bold cursor-pointer">บันทึกสิทธิ์ Super Admin</button>
            </div>
        </form>
    </div>
</div>
@endif

{{-- ======================================================================= --}}
{{-- MODAL 5: DELETE STORE (2-Step Confirmation + Super Admin Password)      --}}
{{-- ======================================================================= --}}
<div id="mystore-delete-modal" class="hidden fixed inset-0 z-[85] bg-slate-950/70 backdrop-blur-sm flex items-center justify-center py-6 mystore-modal-backdrop">
    <div class="bg-white rounded-3xl shadow-2xl border border-rose-200 w-full max-w-lg flex flex-col overflow-hidden mystore-modal-card">
        <div class="px-5 py-3.5 bg-rose-950 text-white flex items-center justify-between gap-3 shrink-0">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-xl bg-rose-500/20 border border-rose-400/40 flex items-center justify-center shrink-0 text-rose-200">
                    <svg class="w-4 h-4 stroke-current" fill="none" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                    </svg>
                </div>
                <div>
                    <h3 class="text-sm sm:text-base text-white mala-font-max-bold">ยืนยันการลบร้านออกจากระบบ</h3>
                    <p class="text-[11px] text-rose-200/80 mala-font-thin">ป้องกันการลบผิดพลาดด้วยระบบยืนยัน 2 ขั้นตอน</p>
                </div>
            </div>
            <button type="button" onclick="closeModal('mystore-delete-modal')" class="p-1.5 rounded-xl text-rose-200/70 hover:text-white hover:bg-white/10 cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <form id="mystore-delete-form" novalidate onsubmit="submitDeleteStore(event)" class="p-5 sm:p-6 space-y-4">
            <input type="hidden" id="delete-store-id">

            {{-- Target Store Summary --}}
            <div class="rounded-2xl border border-rose-200 bg-rose-50/70 p-4 space-y-1.5">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-sm text-rose-950 mala-font-max-bold" id="delete-store-name">-</span>
                    <span class="px-2 py-0.5 rounded-lg bg-rose-200/70 text-rose-900 text-[10px] mala-font-mid-bold" id="delete-store-code">-</span>
                </div>
                <div class="text-[11px] text-rose-800/90 mala-font-thin" id="delete-store-meta">-</div>
            </div>

            {{-- Step 1: Explicit Confirmation --}}
            <div id="delete-step-1" class="space-y-4">
                <div class="rounded-xl bg-slate-50 border border-slate-200 p-3.5 text-xs text-slate-600 mala-font-thin leading-relaxed space-y-1">
                    <div class="text-slate-900 mala-font-bold">คำเตือนก่อนดำเนินการ:</div>
                    <p>• ข้อมูล Snapshot เมนู วัตถุดิบ บัญชีพนักงานแยก และรูปภาพประจำร้านของร้านนี้จะถูกลบถาวร</p>
                    <p>• ร้านต้นแบบหลัก (<span class="mala-font-bold">MS-001</span>) และร้านสาขาอื่นๆ ใน MyStore จะไม่ได้รับผลกระทบ</p>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                    <button type="button" onclick="closeModal('mystore-delete-modal')" class="px-4 py-2 rounded-xl border border-slate-200 text-xs text-slate-700 mala-font-bold hover:bg-slate-50 cursor-pointer">ยกเลิก</button>
                    <button type="button" id="btn-delete-confirm-step1" onclick="advanceDeleteStep2()"
                            class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs mala-font-mid-bold shadow-sm transition cursor-pointer">
                        ยืนยันต้องการลบร้านนี้ →
                    </button>
                </div>
            </div>

            {{-- Step 2: Super Admin Password Verification --}}
            <div id="delete-step-2" class="hidden space-y-4">
                <div class="rounded-xl bg-amber-50/70 border border-amber-200 px-3.5 py-2.5 text-[11px] text-amber-950 mala-font-thin">
                    บัญชี Super Admin ที่ยืนยัน: <span class="mala-font-mid-bold text-slate-900">{{ auth()->user()?->email }}</span>
                </div>

                <div>
                    <label for="delete-superadmin-password" class="ms-label mala-font-bold">กรอกรหัสผ่านของ Super Admin เพื่อยืนยันการลบ *</label>
                    <div class="relative">
                        <input type="password" id="delete-superadmin-password" autocomplete="current-password"
                               placeholder="ใส่รหัสผ่าน Super Admin..."
                               class="ms-input pr-10 mala-font-mid-bold">
                        <button type="button" onclick="toggleDeletePasswordVisibility()"
                                class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-700 p-1 cursor-pointer" title="แสดง/ซ่อนรหัสผ่าน">
                            <svg class="w-4 h-4 stroke-current" fill="none" stroke-width="1.9" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                            </svg>
                        </button>
                    </div>
                </div>

                <div id="mystore-delete-error" class="hidden rounded-xl border border-rose-200 bg-rose-50 text-rose-800 px-3.5 py-2.5 text-xs mala-font-bold"></div>

                <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-slate-100">
                    <button type="button" onclick="backToDeleteStep1()" class="px-3.5 py-2 rounded-xl border border-slate-200 text-xs text-slate-700 mala-font-bold hover:bg-slate-50 cursor-pointer">← ย้อนกลับ</button>
                    <div class="flex items-center gap-2">
                        <button type="button" onclick="closeModal('mystore-delete-modal')" class="px-3.5 py-2 rounded-xl border border-slate-200 text-xs text-slate-600 mala-font-bold hover:bg-slate-50 cursor-pointer">ยกเลิก</button>
                        <button type="submit" id="btn-submit-delete-store"
                                class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs mala-font-mid-bold shadow-sm transition cursor-pointer">
                            ยืนยันรหัสผ่านและลบร้านถาวร
                        </button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

{{-- ======================================================================= --}}
{{-- MODAL 6: SHARE STORE WEB LOGIN (QR Code OR Link Strictly Per Store)     --}}
{{-- ======================================================================= --}}
<div id="mystore-share-modal" class="hidden fixed inset-0 z-[92] bg-slate-950/65 backdrop-blur-sm flex items-center justify-center py-6 mystore-modal-backdrop"
     onclick="if (event.target === this) closeModal('mystore-share-modal')">
    <div class="bg-white rounded-3xl shadow-2xl border border-slate-200 w-full max-w-md overflow-hidden mystore-modal-card">
        <div class="px-5 py-3.5 bg-slate-900 text-white flex items-center justify-between gap-3">
            <div class="flex items-center gap-2.5 min-w-0">
                <span class="w-8 h-8 rounded-xl bg-white/10 border border-white/20 flex items-center justify-center shrink-0 text-white">
                    <svg class="w-4 h-4 stroke-current" fill="none" stroke-width="2" viewBox="0 0 24 24">
                        <circle cx="18" cy="5" r="3" />
                        <circle cx="6" cy="12" r="3" />
                        <circle cx="18" cy="19" r="3" />
                        <line x1="8.59" y1="13.51" x2="15.42" y2="17.49" />
                        <line x1="15.41" y1="6.51" x2="8.59" y2="10.49" />
                    </svg>
                </span>
                <div class="min-w-0">
                    <h3 id="share-modal-title" class="text-sm sm:text-base text-white mala-font-max-bold truncate">แชร์เว็บเข้าสู่ระบบร้าน</h3>
                    <p id="share-modal-subtitle" class="text-[11px] text-slate-300 mala-font-thin truncate">เฉพาะหน้าล็อกอินของร้านนี้เท่านั้น</p>
                </div>
            </div>
            <button type="button" onclick="closeModal('mystore-share-modal')" class="p-1.5 rounded-xl text-slate-400 hover:text-white hover:bg-white/10 cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <div class="p-5 space-y-4">
            <div class="rounded-xl bg-emerald-50/70 border border-emerald-200 px-3.5 py-2.5 text-[11px] text-emerald-900 mala-font-thin leading-relaxed">
                <span class="mala-font-bold text-emerald-950">แยกสิทธิ์ล็อกอินเฉพาะร้าน:</span> ลิงก์และ QR Code นี้เปิดตรงสู่หน้าล็อกอินของร้าน <strong id="share-modal-store-badge" class="mala-font-bold"></strong> เท่านั้น ไม่สามารถนำไปเข้าสู่ระบบของร้านอื่นได้
            </div>

            {{-- Mode Selector: QR Code vs Share Link --}}
            <div class="grid grid-cols-2 gap-2" role="tablist" aria-label="เลือกรูปแบบการแชร์">
                <button type="button" id="share-mode-btn-qr" onclick="switchShareStoreMode('qr')"
                        class="py-2.5 px-3 rounded-2xl border-2 border-slate-900 bg-slate-900 text-white text-xs mala-font-mid-bold flex items-center justify-center gap-2 cursor-pointer transition shadow-xs">
                    <svg class="w-4 h-4 stroke-current shrink-0" fill="none" stroke-width="2" viewBox="0 0 24 24">
                        <rect x="3" y="3" width="7" height="7" rx="1" />
                        <rect x="14" y="3" width="7" height="7" rx="1" />
                        <rect x="3" y="14" width="7" height="7" rx="1" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M14 14h3v3h-3zM17 17h4v4h-4zM14 20h1M20 14h1" />
                    </svg>
                    <span>QR Code</span>
                </button>
                <button type="button" id="share-mode-btn-link" onclick="switchShareStoreMode('link')"
                        class="py-2.5 px-3 rounded-2xl border-2 border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs mala-font-mid-bold flex items-center justify-center gap-2 cursor-pointer transition">
                    <svg class="w-4 h-4 stroke-current shrink-0" fill="none" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1" />
                    </svg>
                    <span>แชร์เป็นลิงก์</span>
                </button>
            </div>

            {{-- Panel 1: QR Code --}}
            <div id="share-panel-qr" class="space-y-3 text-center">
                <div class="inline-flex flex-col items-center p-4 rounded-2xl bg-slate-50 border border-slate-200 shadow-2xs">
                    <img id="share-qr-image"
                         src=""
                         alt="QR Code เข้าสู่ระบบร้าน"
                         class="w-48 h-48 rounded-xl bg-white p-2 border border-slate-200 object-contain">
                    <div id="share-qr-caption" class="mt-2.5 text-[11px] text-slate-500 font-mono break-all max-w-[260px]"></div>
                </div>
                <div class="grid grid-cols-2 gap-2 pt-1">
                    <button type="button" id="btn-download-share-qr" onclick="downloadShareStoreQr()"
                            class="px-3 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs mala-font-mid-bold inline-flex items-center justify-center gap-1.5 cursor-pointer transition">
                        <svg class="w-3.5 h-3.5 stroke-current" fill="none" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                        </svg>
                        <span>ดาวน์โหลด QR</span>
                    </button>
                    <a id="share-open-login-qr-link" href="#" target="_blank"
                       class="px-3 py-2.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs mala-font-mid-bold inline-flex items-center justify-center gap-1.5 transition">
                        <span>เปิดหน้าล็อกอิน</span>
                    </a>
                </div>
            </div>

            {{-- Panel 2: Share Link --}}
            <div id="share-panel-link" class="hidden space-y-3">
                <div>
                    <label for="share-store-url-input" class="ms-label mala-font-bold">ลิงก์หน้าล็อกอินเฉพาะร้านนี้เท่านั้น</label>
                    <input id="share-store-url-input" type="text" readonly
                           onclick="this.select()"
                           class="ms-input font-mono text-xs text-slate-900 bg-slate-50 select-all">
                </div>
                <div id="share-copy-feedback" class="hidden rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 px-3 py-2 text-xs mala-font-bold text-center">
                    คัดลอกลิงก์หน้าล็อกอินเฉพาะร้านเรียบร้อยแล้ว ✓
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <button type="button" id="btn-copy-share-link" onclick="copyShareStoreLink()"
                            class="px-3 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs mala-font-mid-bold inline-flex items-center justify-center gap-1.5 cursor-pointer transition">
                        <svg class="w-3.5 h-3.5 stroke-current" fill="none" stroke-width="2" viewBox="0 0 24 24">
                            <rect x="9" y="9" width="13" height="13" rx="2" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 15H4a2 2 0 01-2-2V4a2 2 0 012-2h9a2 2 0 012 2v1" />
                        </svg>
                        <span>คัดลอกลิงก์</span>
                    </button>
                    <button type="button" id="btn-native-share-link" onclick="nativeShareStoreLink()"
                            class="px-3 py-2.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-800 text-xs mala-font-mid-bold inline-flex items-center justify-center gap-1.5 cursor-pointer transition">
                        <svg class="w-3.5 h-3.5 stroke-current" fill="none" stroke-width="2" viewBox="0 0 24 24">
                            <circle cx="18" cy="5" r="3" />
                            <circle cx="6" cy="12" r="3" />
                            <circle cx="18" cy="19" r="3" />
                            <line x1="8.59" y1="13.51" x2="15.42" y2="17.49" />
                            <line x1="15.41" y1="6.51" x2="8.59" y2="10.49" />
                        </svg>
                        <span>ส่งต่อ / แชร์เลย</span>
                    </button>
                </div>
                <a id="share-open-login-link-btn" href="#" target="_blank"
                   class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 hover:bg-slate-100 text-slate-700 text-xs mala-font-mid-bold inline-flex items-center justify-center gap-1.5 transition">
                    <span>เปิดดูหน้าล็อกอินร้านนี้</span>
                </a>
            </div>
        </div>
    </div>
</div>

<script>
const MYSTORE_CSRF = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
const STORE_EMPLOYEES_MAP = @json($storeEmployeesMap);
const STORES_META_MAP = @json($storesMetaMap);
const PRIMARY_STORE_ID = {{ (int) $primaryStore->id }};
let currentFilterMode = 'all';

function closeModal(id) {
    document.getElementById(id)?.classList.add('hidden');
}

function setStoreFilter(mode) {
    currentFilterMode = mode;
    document.querySelectorAll('#mystore-filter-pills .filter-pill').forEach(btn => {
        const active = btn.dataset.filter === mode;
        btn.className = active
            ? 'filter-pill px-3 py-1.5 rounded-xl text-xs mala-font-mid-bold bg-slate-900 text-white cursor-pointer'
            : 'filter-pill px-3 py-1.5 rounded-xl text-xs mala-font-bold bg-slate-100 text-slate-600 hover:bg-slate-200 cursor-pointer';
    });
    filterStoreCards();
}

function filterStoreCards() {
    const q = (document.getElementById('mystore-search-input')?.value || '').trim().toLowerCase();
    document.querySelectorAll('.mystore-card').forEach(card => {
        const searchBlob = card.dataset.search || '';
        const isPrimary = card.dataset.isPrimary === '1';
        const status = card.dataset.status || '';

        let matchFilter = true;
        if (currentFilterMode === 'primary') matchFilter = isPrimary;
        else if (currentFilterMode === 'cloned') matchFilter = !isPrimary;
        else if (currentFilterMode === 'ACTIVE' || currentFilterMode === 'SUSPENDED') matchFilter = status === currentFilterMode;

        const matchText = !q || searchBlob.includes(q);
        card.style.display = (matchFilter && matchText) ? '' : 'none';
    });
}

function autoSuggestStoreSlug(name) {
    const slugEl = document.getElementById('create-store-slug');
    const loginTitleEl = document.getElementById('create-login-title');
    if (slugEl && !slugEl.dataset.touched) {
        const ascii = name.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');
        slugEl.value = ascii || '';
    }
    if (loginTitleEl && !loginTitleEl.dataset.touched) {
        loginTitleEl.value = name.trim() ? ('เข้าสู่ระบบ - ' + name.trim()) : '';
    }
}

document.getElementById('create-store-slug')?.addEventListener('input', function () {
    this.dataset.touched = '1';
});
document.getElementById('create-login-title')?.addEventListener('input', function () {
    this.dataset.touched = '1';
});

function selectCreateIcon(iconKey) {
    document.getElementById('create-logo-icon').value = iconKey;
    document.querySelectorAll('#create-icon-picker .icon-opt').forEach(btn => {
        const isSelected = btn.dataset.icon === iconKey;
        btn.className = isSelected
            ? 'icon-opt flex flex-col items-center gap-1 p-2.5 rounded-xl border text-[11px] mala-font-mid-bold transition cursor-pointer border-slate-900 bg-slate-900 text-[#FFD700]'
            : 'icon-opt flex flex-col items-center gap-1 p-2.5 rounded-xl border text-[11px] mala-font-thin transition cursor-pointer border-slate-200 bg-slate-50 text-slate-600 hover:bg-slate-100';
    });
}

function selectCreateColor(hex) {
    const el = document.getElementById('create-theme-color');
    if (el) el.value = hex;
}

function toggleEmployeePanel() {
    const enabled = document.getElementById('create-include-employees')?.checked;
    const panel = document.getElementById('create-employees-panel');
    if (panel) panel.style.display = enabled ? '' : 'none';
}

let currentCreateTab = 1;
let createShowAll = false;
let currentEditTab = 1;
let editShowAll = false;
let currentDeployBpTab = 'yaml';

function switchCreateModalTab(tabNum) {
    currentCreateTab = tabNum;
    createShowAll = false;
    updateCreateModalTabUI();
}

function toggleCreateAllSections() {
    createShowAll = !createShowAll;
    updateCreateModalTabUI();
}

function stepCreateModalTab(delta) {
    if (createShowAll) {
        switchCreateModalTab(1);
        return;
    }
    const next = Math.max(1, Math.min(5, currentCreateTab + delta));
    switchCreateModalTab(next);
}

function renderNumberedStepper({ tabSelector, lineSelector, allBtnSelector, currentTab, showAll, hiddenTabs = [], singleModeLabel = 'แสดงทีละขั้น' }) {
    document.querySelectorAll(tabSelector).forEach(btn => {
        const num = Number(btn.dataset.createTab || btn.dataset.editTab);
        if (hiddenTabs.includes(num)) return;

        const circle = btn.querySelector('.step-circle');
        const label = btn.querySelector('.step-label');
        const isActive = !showAll && num === currentTab;
        const isPassed = !showAll && num < currentTab;

        if (isActive) {
            btn.className = btn.classList.contains('create-tab-btn')
                ? 'create-tab-btn inline-flex items-center gap-1.5 px-2 py-1 rounded-xl bg-white shadow-xs shrink-0 cursor-pointer transition'
                : 'edit-tab-btn inline-flex items-center gap-1.5 px-2 py-1 rounded-xl bg-white shadow-xs shrink-0 cursor-pointer transition';
            if (circle) circle.className = 'step-circle w-6 h-6 rounded-full border border-slate-900 bg-slate-900 text-[#FFD700] flex items-center justify-center text-[11px] mala-font-max-bold shrink-0 transition';
            if (label) label.className = 'step-label text-[11px] whitespace-nowrap text-slate-900 mala-font-max-bold transition';
        } else if (showAll) {
            btn.className = btn.classList.contains('create-tab-btn')
                ? 'create-tab-btn inline-flex items-center gap-1.5 px-1.5 py-1 rounded-xl hover:bg-white/80 shrink-0 cursor-pointer transition'
                : 'edit-tab-btn inline-flex items-center gap-1.5 px-1.5 py-1 rounded-xl hover:bg-white/80 shrink-0 cursor-pointer transition';
            if (circle) circle.className = 'step-circle w-6 h-6 rounded-full border border-slate-800 bg-slate-800 text-[#FFD700] flex items-center justify-center text-[11px] mala-font-mid-bold shrink-0 transition';
            if (label) label.className = 'step-label text-[11px] whitespace-nowrap text-slate-800 mala-font-mid-bold transition';
        } else if (isPassed) {
            btn.className = btn.classList.contains('create-tab-btn')
                ? 'create-tab-btn inline-flex items-center gap-1.5 px-1.5 py-1 rounded-xl hover:bg-white/80 shrink-0 cursor-pointer transition'
                : 'edit-tab-btn inline-flex items-center gap-1.5 px-1.5 py-1 rounded-xl hover:bg-white/80 shrink-0 cursor-pointer transition';
            if (circle) circle.className = 'step-circle w-6 h-6 rounded-full border border-emerald-400 bg-emerald-50 text-emerald-700 flex items-center justify-center text-[11px] mala-font-thin shrink-0 transition';
            if (label) label.className = 'step-label text-[11px] whitespace-nowrap text-slate-600 mala-font-thin transition';
        } else {
            btn.className = btn.classList.contains('create-tab-btn')
                ? 'create-tab-btn inline-flex items-center gap-1.5 px-1.5 py-1 rounded-xl hover:bg-white/80 shrink-0 cursor-pointer transition'
                : 'edit-tab-btn inline-flex items-center gap-1.5 px-1.5 py-1 rounded-xl hover:bg-white/80 shrink-0 cursor-pointer transition';
            if (circle) circle.className = 'step-circle w-6 h-6 rounded-full border border-slate-300 bg-white text-slate-400 flex items-center justify-center text-[11px] mala-font-thin shrink-0 transition';
            if (label) label.className = 'step-label text-[11px] whitespace-nowrap text-slate-400 mala-font-thin transition';
        }
    });

    document.querySelectorAll(lineSelector).forEach(line => {
        const afterStep = Number(line.dataset.afterStep);
        const hideForHiddenNext = hiddenTabs.includes(afterStep + 1);
        line.classList.toggle('hidden', hideForHiddenNext);
        const passed = showAll || afterStep < currentTab;
        line.className = (hideForHiddenNext ? 'hidden ' : '')
            + (line.classList.contains('create-step-line') ? 'create-step-line ' : 'edit-step-line ')
            + 'h-px flex-1 min-w-[12px] mx-1 transition '
            + (passed ? 'bg-emerald-400/75' : 'bg-slate-200');
    });

    const allBtn = document.querySelector(allBtnSelector);
    if (allBtn) {
        allBtn.className = showAll
            ? 'shrink-0 px-2.5 py-1.5 rounded-xl border border-slate-900 bg-slate-900 text-white text-[11px] mala-font-mid-bold cursor-pointer transition'
            : 'shrink-0 px-2.5 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-100 text-[11px] text-slate-600 mala-font-thin cursor-pointer transition';
        allBtn.textContent = showAll ? singleModeLabel : 'แสดงทั้งหมด';
    }
}

function updateCreateModalTabUI() {
    document.querySelectorAll('.create-tab-panel').forEach(panel => {
        const num = Number(panel.dataset.createPanel);
        panel.classList.toggle('hidden', !createShowAll && num !== currentCreateTab);
    });
    renderNumberedStepper({
        tabSelector: '#create-modal-tabs .create-tab-btn',
        lineSelector: '#create-modal-tabs .create-step-line',
        allBtnSelector: '#btn-create-show-all',
        currentTab: currentCreateTab,
        showAll: createShowAll,
        singleModeLabel: 'แสดงทีละขั้น'
    });
    const prevBtn = document.getElementById('btn-create-prev');
    const nextBtn = document.getElementById('btn-create-next');
    if (prevBtn) prevBtn.classList.toggle('hidden', createShowAll || currentCreateTab <= 1);
    if (nextBtn) nextBtn.classList.toggle('hidden', createShowAll || currentCreateTab >= 5);
}

function switchEditModalTab(tabNum) {
    currentEditTab = tabNum;
    editShowAll = false;
    updateEditModalTabUI();
}

function toggleEditAllSections() {
    editShowAll = !editShowAll;
    updateEditModalTabUI();
}

function updateEditModalTabUI() {
    const isStaffHidden = document.getElementById('btn-edit-tab-staff')?.classList.contains('hidden');
    const hiddenTabs = isStaffHidden ? [4] : [];
    document.querySelectorAll('.edit-tab-panel').forEach(panel => {
        const num = Number(panel.dataset.editPanel);
        if (hiddenTabs.includes(num)) {
            panel.classList.add('hidden');
            return;
        }
        panel.classList.toggle('hidden', !editShowAll && num !== currentEditTab);
    });
    renderNumberedStepper({
        tabSelector: '#edit-modal-tabs .edit-tab-btn',
        lineSelector: '#edit-modal-tabs .edit-step-line',
        allBtnSelector: '#btn-edit-show-all',
        currentTab: currentEditTab,
        showAll: editShowAll,
        hiddenTabs,
        singleModeLabel: 'แสดงทีละข้อ'
    });
}

function syncCreateModuleMirror(changedName, mirrorName) {
    const form = document.getElementById('mystore-create-form');
    if (!form) return;
    const srcEl = form.querySelector(`[name="${changedName}"]`);
    const dstEl = form.querySelector(`[name="${mirrorName}"]`);
    if (srcEl && dstEl) {
        dstEl.checked = srcEl.checked;
    }
    const tabMap = {
        include_catalog_menu: ['pos', 'pos2'],
        include_raw_materials: ['inventory'],
        include_store_settings: ['access'],
        include_employees: ['employees'],
    };
    if (srcEl && tabMap[changedName]) {
        tabMap[changedName].forEach(k => {
            const cb = document.querySelector(`.create-tab-enable-cb[data-tab-key="${k}"]`);
            if (cb) cb.checked = srcEl.checked;
        });
    }
    if (mirrorName === 'include_employees' || changedName === 'include_employees') {
        toggleEmployeePanel();
    }
}

function syncCreateTabsToModules() {
    const form = document.getElementById('mystore-create-form');
    if (!form) return;
    const isTabOn = key => !!document.querySelector(`.create-tab-enable-cb[data-tab-key="${key}"]`)?.checked;
    const setCheck = (name, val) => {
        const el = form.querySelector(`[name="${name}"]`);
        if (el) el.checked = val;
    };
    const posOn = isTabOn('pos') || isTabOn('pos2');
    setCheck('module_pos_cashier', posOn);
    setCheck('include_catalog_menu', posOn);
    setCheck('module_inventory_materials', isTabOn('inventory'));
    setCheck('include_raw_materials', isTabOn('inventory'));
    setCheck('module_store_settings', isTabOn('access'));
    setCheck('include_store_settings', isTabOn('access'));
    setCheck('module_employees_hr', isTabOn('employees'));
    setCheck('include_employees', isTabOn('employees'));
    setCheck('module_kitchen_kds', isTabOn('kitchen'));
    setCheck('module_online_qr', isTabOn('customer_hub'));
    setCheck('module_omnichannel_chat', isTabOn('chat'));
    setCheck('module_finance_accounting', isTabOn('dashboard'));
    toggleEmployeePanel();
}

function applyCreateModulePreset(mode) {
    const isFull = mode === 'full';
    const coreKeys = ['pos', 'pos2', 'inventory', 'customer_hub', 'employees', 'access'];
    document.querySelectorAll('.create-tab-enable-cb').forEach(cb => {
        const k = cb.dataset.tabKey;
        cb.checked = isFull ? true : coreKeys.includes(k);
    });
    syncCreateTabsToModules();
}

function getCheckedCreateSourceIds() {
    return Array.from(document.querySelectorAll('.create-source-store-cb:checked'))
        .map(cb => Number(cb.value))
        .filter(n => n > 0);
}

function clearCreateSourceStores() {
    document.querySelectorAll('.create-source-store-cb').forEach(cb => { cb.checked = false; });
    document.querySelectorAll('.create-tab-source-sel').forEach(sel => { sel.value = ''; });
    handleCreateMultiSourceChange();
}

function syncCreateSourceCheckboxesFromTabSelect(sel) {
    const val = Number(sel?.value || 0);
    if (val > 0) {
        const cb = document.querySelector(`.create-source-store-cb[value="${val}"]`);
        if (cb && !cb.checked) cb.checked = true;
    }
    refreshCreateMultiSourceSummaryAndEmployees();
}

function handleCreateMultiSourceChange() {
    const checkedIds = getCheckedCreateSourceIds();
    const firstId = checkedIds[0] || '';
    const hiddenEl = document.getElementById('create-source-store-id');
    if (hiddenEl) hiddenEl.value = firstId ? String(firstId) : '';

    document.querySelectorAll('.create-tab-source-sel').forEach(sel => {
        const cur = Number(sel.value || 0);
        if (checkedIds.length === 0) {
            sel.value = '';
        } else if (!cur || !checkedIds.includes(cur)) {
            sel.value = String(firstId);
        }
    });

    refreshCreateMultiSourceSummaryAndEmployees();
}

function refreshCreateMultiSourceSummaryAndEmployees() {
    const checkedIds = getCheckedCreateSourceIds();
    const previewEl = document.getElementById('create-source-preview-text');
    const hiddenEl = document.getElementById('create-source-store-id');
    if (hiddenEl) hiddenEl.value = checkedIds[0] ? String(checkedIds[0]) : '';

    if (checkedIds.length === 0) {
        if (previewEl) previewEl.textContent = 'สร้างร้านใหม่แบบสะอาด ไม่ดึงเมนูหรือพนักงานจากร้านเดิม';
        renderCreateEmployeesTable([]);
        return;
    }

    const parts = checkedIds.map(id => {
        const m = STORES_META_MAP[id];
        return m ? `${m.name} (${m.code}: เมนู ${m.products} · วัตถุดิบ ${m.materials} · พนง. ${m.employees})` : `ร้าน #${id}`;
    });
    if (previewEl) {
        previewEl.textContent = (checkedIds.length > 1 ? `โคลนผสม ${checkedIds.length} ร้าน: ` : '') + parts.join(' | ');
    }

    const combined = [];
    const seenEmails = new Set();
    checkedIds.forEach(id => {
        const storeMeta = STORES_META_MAP[id];
        const emps = STORE_EMPLOYEES_MAP[id] || [];
        emps.forEach(emp => {
            const em = String(emp.email || '').toLowerCase();
            if (em && seenEmails.has(em)) return;
            if (em) seenEmails.add(em);
            combined.push({
                ...emp,
                _source_store_id: id,
                _source_store_code: storeMeta ? storeMeta.code : ('#' + id),
            });
        });
    });
    renderCreateEmployeesTable(combined);
}

function switchDeployBlueprintTab(tab) {
    currentDeployBpTab = tab;
    document.getElementById('deploy-render-yaml')?.classList.toggle('hidden', tab !== 'yaml');
    document.getElementById('deploy-env-template')?.classList.toggle('hidden', tab !== 'env');
    const yBtn = document.getElementById('deploy-bp-btn-yaml');
    const eBtn = document.getElementById('deploy-bp-btn-env');
    if (yBtn) yBtn.className = tab === 'yaml'
        ? 'px-3 py-1.5 rounded-xl text-[11px] mala-font-mid-bold bg-slate-900 text-white cursor-pointer'
        : 'px-3 py-1.5 rounded-xl text-[11px] mala-font-bold bg-slate-100 text-slate-600 hover:bg-slate-200 cursor-pointer';
    if (eBtn) eBtn.className = tab === 'env'
        ? 'px-3 py-1.5 rounded-xl text-[11px] mala-font-mid-bold bg-slate-900 text-white cursor-pointer'
        : 'px-3 py-1.5 rounded-xl text-[11px] mala-font-bold bg-slate-100 text-slate-600 hover:bg-slate-200 cursor-pointer';
}

function copyActiveBlueprint() {
    copyTextFromId(currentDeployBpTab === 'env' ? 'deploy-env-template' : 'deploy-render-yaml');
}

function setMyStoreMediaPreview(prefix, kind, src) {
    const img = document.getElementById(`${prefix}-${kind}-preview`);
    const placeholder = document.getElementById(`${prefix}-${kind}-placeholder`);
    const hasImg = !!(src && String(src).trim() !== '');
    if (img) {
        img.src = hasImg ? src : '';
        img.classList.toggle('hidden', !hasImg);
    }
    if (placeholder) {
        placeholder.classList.toggle('hidden', hasImg);
    }
}

function setMyStoreMediaPreviewFromUrl(prefix, kind, val) {
    const clearEl = document.getElementById(`${prefix}-${kind}-clear`);
    const b64El = document.getElementById(`${prefix}-${kind}-base64`);
    if (val && val.trim() !== '') {
        if (clearEl) clearEl.value = '0';
        if (b64El) b64El.value = '';
    }
    setMyStoreMediaPreview(prefix, kind, val);
}

function clearMyStoreImage(prefix, kind) {
    const fileEl = document.getElementById(`${prefix}-${kind}-file`);
    const b64El = document.getElementById(`${prefix}-${kind}-base64`);
    const urlEl = document.getElementById(`${prefix}-${kind}-url`);
    const clearEl = document.getElementById(`${prefix}-${kind}-clear`);
    if (fileEl) fileEl.value = '';
    if (b64El) b64El.value = '';
    if (urlEl) urlEl.value = '';
    if (clearEl) clearEl.value = '1';
    setMyStoreMediaPreview(prefix, kind, '');
}

function handleMyStoreImageUpload(input, prefix, kind) {
    const file = input?.files?.[0];
    if (!file) return;

    const reader = new FileReader();
    reader.onload = function (ev) {
        const img = new Image();
        img.onload = function () {
            const canvas = document.createElement('canvas');
            const ctx = canvas.getContext('2d');

            if (kind === 'cover') {
                // Target exact 1:2.5 landscape ratio (1000 x 400 px) center-crop
                const targetW = 1000;
                const targetH = 400;
                const targetRatio = targetW / targetH;
                const srcRatio = img.width / img.height;
                let sx = 0, sy = 0, sw = img.width, sh = img.height;
                if (srcRatio > targetRatio) {
                    sw = img.height * targetRatio;
                    sx = (img.width - sw) / 2;
                } else if (srcRatio < targetRatio) {
                    sh = img.width / targetRatio;
                    sy = (img.height - sh) / 2;
                }
                canvas.width = targetW;
                canvas.height = targetH;
                ctx.drawImage(img, sx, sy, sw, sh, 0, 0, targetW, targetH);
            } else {
                // Keep transparent aspect ratio for logos/watermarks up to 512px max
                const maxDim = 512;
                let w = img.width;
                let h = img.height;
                if (w > maxDim || h > maxDim) {
                    if (w >= h) { h = Math.round((h * maxDim) / w); w = maxDim; }
                    else { w = Math.round((w * maxDim) / h); h = maxDim; }
                }
                canvas.width = w;
                canvas.height = h;
                ctx.drawImage(img, 0, 0, w, h);
            }

            // Use PNG to preserve transparency for logo & watermark; JPEG for cover banner
            const mime = (kind === 'cover') ? 'image/jpeg' : 'image/png';
            const dataUrl = (kind === 'cover') ? canvas.toDataURL(mime, 0.86) : canvas.toDataURL(mime);

            const b64El = document.getElementById(`${prefix}-${kind}-base64`);
            const urlEl = document.getElementById(`${prefix}-${kind}-url`);
            const clearEl = document.getElementById(`${prefix}-${kind}-clear`);
            if (b64El) b64El.value = dataUrl;
            if (urlEl) urlEl.value = '';
            if (clearEl) clearEl.value = '0';
            setMyStoreMediaPreview(prefix, kind, dataUrl);
        };
        img.src = ev.target.result;
    };
    reader.readAsDataURL(file);
}

function openCreateStoreModal(sourceStoreId) {
    const form = document.getElementById('mystore-create-form');
    form?.reset();
    document.getElementById('create-store-slug')?.removeAttribute('data-touched');
    document.getElementById('create-login-title')?.removeAttribute('data-touched');
    document.getElementById('mystore-create-error')?.classList.add('hidden');
    clearMyStoreImage('create', 'logo');
    clearMyStoreImage('create', 'watermark');
    clearMyStoreImage('create', 'cover');
    ['logo', 'watermark', 'cover'].forEach(k => {
        const cl = document.getElementById(`create-${k}-clear`);
        if (cl) cl.value = '0';
    });
    selectCreateIcon('storefront');
    selectCreateColor('#D97706');

    const initialSrc = sourceStoreId ? Number(sourceStoreId) : PRIMARY_STORE_ID;
    document.querySelectorAll('.create-source-store-cb').forEach(cb => {
        cb.checked = Number(cb.value) === initialSrc;
    });
    document.querySelectorAll('.create-tab-enable-cb').forEach(cb => {
        cb.checked = true;
    });
    document.querySelectorAll('.create-tab-source-sel').forEach(sel => {
        sel.value = initialSrc ? String(initialSrc) : '';
    });
    syncCreateTabsToModules();
    switchCreateModalTab(1);
    toggleEmployeePanel();
    handleCreateMultiSourceChange();
    document.getElementById('mystore-create-modal')?.classList.remove('hidden');
}

function renderCreateEmployeesTable(employees) {
    const tbody = document.getElementById('create-employees-tbody');
    if (!tbody) return;

    if (!employees || employees.length === 0) {
        tbody.innerHTML = '<tr><td colspan="5" class="px-4 py-6 text-center text-slate-400 mala-font-thin">ไม่มีรายชื่อพนักงานในร้านต้นแบบนี้ (สามารถเพิ่มแอดมินร้านใหม่ด้านบนได้ทันที)</td></tr>';
        return;
    }

    tbody.innerHTML = employees.map(emp => {
        const salaryTxt = Number(emp.base_salary || 0) > 0
            ? `ฐาน ${Number(emp.base_salary).toLocaleString()} บ.`
            : (Number(emp.daily_wage || 0) > 0 ? `วันละ ${Number(emp.daily_wage).toLocaleString()} บ.` : 'ไม่ระบุเรต');
        const shiftTxt = `${emp.start_time || '09:00'}-${emp.end_time || '19:00'}`;
        const canTransfer = emp.can_transfer !== false;
        const srcCodeBadge = emp._source_store_code ? ` · ${escapeHtml(emp._source_store_code)}` : '';

        return `
            <tr class="create-emp-row hover:bg-slate-50" data-source-store-id="${escapeHtml(emp._source_store_id || '')}" data-search="${escapeHtml((emp.name + ' ' + emp.email + ' ' + emp.role_label).toLowerCase())}">
                <td class="px-3 py-2.5 text-center">
                    <input type="checkbox" class="create-emp-cb rounded border-slate-300 text-slate-900" value="${escapeHtml(emp.key)}" checked>
                </td>
                <td class="px-3 py-2.5">
                    <div class="text-slate-900 mala-font-mid-bold">${escapeHtml(emp.name)}</div>
                    <div class="text-[11px] text-slate-500 mala-font-thin">${escapeHtml(emp.email)} · ${escapeHtml(emp.role_label || emp.role)}${srcCodeBadge}</div>
                </td>
                <td class="px-3 py-2.5">
                    <div class="text-slate-800 mala-font-bold">${salaryTxt}</div>
                    <div class="text-[11px] text-slate-500 mala-font-thin">กะ ${escapeHtml(shiftTxt)}</div>
                </td>
                <td class="px-3 py-2.5 text-center text-slate-700 mala-font-thin">${Number(emp.attendance_count || 0)} วัน</td>
                <td class="px-3 py-2.5">
                    <select class="create-emp-mode w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white text-[11px] mala-font-bold outline-none" data-key="${escapeHtml(emp.key)}">
                        <option value="copy">คัดลอก (อยู่ทั้ง 2 ร้าน)</option>
                        ${canTransfer ? '<option value="transfer">ย้ายขาด (ย้ายจากร้านเดิม)</option>' : ''}
                    </select>
                </td>
            </tr>
        `;
    }).join('');
}

function filterCreateEmployees() {
    const q = (document.getElementById('create-emp-search')?.value || '').trim().toLowerCase();
    document.querySelectorAll('.create-emp-row').forEach(tr => {
        tr.style.display = (!q || (tr.dataset.search || '').includes(q)) ? '' : 'none';
    });
}

function selectAllCreateEmployees(checked, mode) {
    document.querySelectorAll('.create-emp-cb').forEach(cb => {
        cb.checked = checked;
    });
    if (mode) {
        document.querySelectorAll('.create-emp-mode').forEach(sel => {
            sel.value = mode;
        });
    }
}

async function submitCreateStore(e) {
    e.preventDefault();
    const form = e.target;
    const errBox = document.getElementById('mystore-create-error');
    const btn = document.getElementById('btn-submit-create-store');
    errBox?.classList.add('hidden');

    const storeNameEl = document.getElementById('create-store-name');
    const adminEmailEl = document.getElementById('create-store-admin-email');
    const adminPwdEl = document.getElementById('create-store-admin-password');
    if (!storeNameEl?.value.trim()) {
        switchCreateModalTab(1);
        errBox.textContent = 'กรุณาระบุชื่อร้านใหม่ในแท็บที่ 1';
        errBox.classList.remove('hidden');
        storeNameEl?.focus();
        return;
    }
    if (!adminEmailEl?.value.trim() || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(adminEmailEl.value.trim())) {
        switchCreateModalTab(2);
        errBox.textContent = 'กรุณาระบุอีเมลผู้ดูแลร้านใหม่ให้ถูกต้องในแท็บที่ 2';
        errBox.classList.remove('hidden');
        adminEmailEl?.focus();
        return;
    }
    if (!adminPwdEl?.value || adminPwdEl.value.length < 6) {
        switchCreateModalTab(2);
        errBox.textContent = 'กรุณากำหนดรหัสผ่านสำหรับเข้าสู่ระบบร้านใหม่อย่างน้อย 6 ตัวอักษรในแท็บที่ 2';
        errBox.classList.remove('hidden');
        adminPwdEl?.focus();
        return;
    }

    const fd = new FormData(form);
    const payload = {};
    const boolKeys = [
        'module_pos_cashier', 'module_inventory_materials', 'module_store_settings', 'module_employees_hr',
        'module_kitchen_kds', 'module_online_qr', 'module_omnichannel_chat', 'module_finance_accounting',
        'include_catalog_menu', 'include_raw_materials', 'include_store_settings',
        'include_employees', 'emp_include_profile_permissions', 'emp_include_salary_payroll',
        'emp_include_schedule_times', 'emp_include_attendance_history',
        'include_history_orders', 'include_history_finance_inventory',
        'include_history_omnichannel_chat', 'include_sync_credentials'
    ];
    for (const [k, v] of fd.entries()) {
        if (!boolKeys.includes(k)) payload[k] = v;
    }
    syncCreateTabsToModules();
    boolKeys.forEach(k => {
        const el = form.querySelector(`[name="${k}"]`);
        payload[k] = !!(el && el.checked);
    });

    const tabBlueprint = {};
    const sourceIdsSet = new Set(getCheckedCreateSourceIds());
    document.querySelectorAll('.create-tab-enable-cb').forEach(cb => {
        const key = cb.dataset.tabKey;
        const sel = document.querySelector(`.create-tab-source-sel[data-tab-key="${key}"]`);
        const srcVal = sel && sel.value ? Number(sel.value) : null;
        tabBlueprint[key] = { enabled: !!cb.checked, source_store_id: srcVal };
        if (cb.checked && srcVal) sourceIdsSet.add(srcVal);
    });
    payload.tab_blueprint = tabBlueprint;
    payload.source_store_ids = Array.from(sourceIdsSet);
    payload.source_store_id = payload.source_store_ids[0] || null;

    const selectedEmployees = [];
    if (payload.include_employees) {
        document.querySelectorAll('#create-employees-tbody tr.create-emp-row').forEach(tr => {
            const cb = tr.querySelector('.create-emp-cb');
            const modeSel = tr.querySelector('.create-emp-mode');
            const srcStoreAttr = tr.dataset.sourceStoreId ? Number(tr.dataset.sourceStoreId) : null;
            if (cb && cb.checked) {
                selectedEmployees.push({
                    key: cb.value,
                    mode: modeSel ? modeSel.value : 'copy',
                    source_store_id: srcStoreAttr || payload.source_store_id
                });
            }
        });
    }
    payload.selected_employees = selectedEmployees;

    const origText = btn.textContent;
    btn.disabled = true;
    btn.textContent = 'กำลังโคลนและสร้างระบบร้าน...';

    try {
        const res = await fetch(`{{ route('mystore.stores.store') }}`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': MYSTORE_CSRF
            },
            body: JSON.stringify(payload)
        });
        const data = await res.json();
        if (!res.ok || !data.success) {
            const firstErr = data.errors ? Object.values(data.errors).flat()[0] : (data.message || 'ไม่สามารถสร้างร้านได้');
            errBox.textContent = firstErr;
            errBox.classList.remove('hidden');
            return;
        }
        window.location.reload();
    } catch (err) {
        errBox.textContent = 'เกิดข้อผิดพลาดในการเชื่อมต่อเซิร์ฟเวอร์: ' + err.message;
        errBox.classList.remove('hidden');
    } finally {
        btn.disabled = false;
        btn.textContent = origText;
    }
}

async function openEditStoreModal(storeId) {
    document.getElementById('mystore-edit-error')?.classList.add('hidden');
    document.getElementById('edit-store-id').value = storeId;
    document.getElementById('edit-store-admin-password').value = '';
    document.getElementById('edit-db-url').value = '';
    document.getElementById('edit-regen-sync-key').checked = false;

    const res = await fetch(`/mystore/stores/${storeId}`, { headers: { 'Accept': 'application/json' } });
    const data = await res.json();
    if (!data.success || !data.store) return;

    const st = data.store;
    document.getElementById('edit-modal-title').textContent = `แก้ไขร้าน: ${st.name} (${st.code})`;
    document.getElementById('edit-name').value = st.name || '';
    document.getElementById('edit-short-name').value = st.short_name || '';
    document.getElementById('edit-status').value = st.status || 'ACTIVE';
    document.getElementById('edit-tagline').value = st.tagline || '';
    document.getElementById('edit-theme-color').value = st.theme_color || '#D97706';
    document.getElementById('edit-logo-icon').value = st.logo_icon || 'storefront';
    document.getElementById('edit-phone').value = st.phone || '';
    document.getElementById('edit-address').value = st.address || '';
    document.getElementById('edit-login-title').value = st.login_title || '';
    document.getElementById('edit-login-badge').value = st.login_badge || '';
    document.getElementById('edit-store-admin-email').value = st.store_admin_email || '';
    document.getElementById('edit-app-version').value = st.app_version || 'v1.0.0';
    document.getElementById('edit-git-branch').value = st.git_branch || 'main';
    document.getElementById('edit-render-service-id').value = st.render_service_id || '';
    document.getElementById('edit-render-deploy-hook-url').value = st.render_deploy_hook_url || '';
    document.getElementById('edit-db-host').value = st.db_host || '';
    document.getElementById('edit-db-name').value = st.db_name || '';
    document.getElementById('edit-db-masked-label').textContent = st.db_url_masked || 'ยังไม่เชื่อมต่อภายนอก';

    ['logo', 'watermark', 'cover'].forEach(kind => {
        const b64El = document.getElementById(`edit-${kind}-base64`);
        const fileEl = document.getElementById(`edit-${kind}-file`);
        const clearEl = document.getElementById(`edit-${kind}-clear`);
        if (b64El) b64El.value = '';
        if (fileEl) fileEl.value = '';
        if (clearEl) clearEl.value = '0';
    });
    document.getElementById('edit-logo-url').value = st.logo_url || '';
    setMyStoreMediaPreview('edit', 'logo', st.logo_url || '');
    document.getElementById('edit-watermark-url').value = st.watermark_logo_url || '';
    setMyStoreMediaPreview('edit', 'watermark', st.watermark_logo_url || '');
    document.getElementById('edit-cover-url').value = st.cover_image_url || '';
    setMyStoreMediaPreview('edit', 'cover', st.cover_image_url || '');

    const staffTabBtn = document.getElementById('btn-edit-tab-staff');
    if (staffTabBtn) {
        staffTabBtn.classList.toggle('hidden', !!st.is_primary);
    }
    const clonePrimaryNotice = document.getElementById('edit-clone-primary-notice');
    const cloneNonPrimaryBox = document.getElementById('edit-clone-non-primary-box');
    const clonePresetBtns = document.getElementById('edit-clone-preset-btns');
    if (clonePrimaryNotice) clonePrimaryNotice.classList.toggle('hidden', !st.is_primary);
    if (cloneNonPrimaryBox) cloneNonPrimaryBox.classList.toggle('hidden', !!st.is_primary);
    if (clonePresetBtns) clonePresetBtns.classList.toggle('hidden', !!st.is_primary);

    const syncBanner = document.getElementById('edit-sync-result-banner');
    if (syncBanner) syncBanner.classList.add('hidden');

    if (!st.is_primary) {
        const selfId = Number(st.id);
        const preferredSrc = (st.cloned_from_store_id && Number(st.cloned_from_store_id) !== selfId)
            ? Number(st.cloned_from_store_id)
            : PRIMARY_STORE_ID;
        const srcIds = Array.isArray(st.source_store_ids) && st.source_store_ids.length > 0
            ? st.source_store_ids.map(Number).filter(id => id !== selfId)
            : [preferredSrc];

        document.querySelectorAll('.edit-source-store-chip').forEach(chip => {
            const chipStoreId = Number(chip.dataset.storeId);
            const isSelf = chipStoreId === selfId;
            chip.classList.toggle('hidden', isSelf);
            const cb = chip.querySelector('.edit-source-store-cb');
            if (cb) {
                cb.disabled = isSelf;
                cb.checked = !isSelf && srcIds.includes(chipStoreId);
            }
        });

        const bp = st.tab_blueprint || {};
        document.querySelectorAll('.edit-tab-enable-cb').forEach(cb => {
            const key = cb.dataset.tabKey;
            const cfg = bp[key] || {};
            cb.checked = cfg.enabled !== undefined ? !!cfg.enabled : true;
        });
        document.querySelectorAll('.edit-tab-source-sel').forEach(sel => {
            const key = sel.dataset.tabKey;
            const cfg = bp[key] || {};
            Array.from(sel.options).forEach(opt => {
                opt.disabled = Number(opt.value) === selfId;
            });
            const tabSrc = (cfg.source_store_id && Number(cfg.source_store_id) !== selfId)
                ? Number(cfg.source_store_id)
                : (srcIds[0] || PRIMARY_STORE_ID);
            sel.value = String(tabSrc);
        });

        const opts = st.clone_options || {};
        const setChecked = (id, val) => {
            const el = document.getElementById(id);
            if (el) el.checked = !!val;
        };
        setChecked('edit-hist-orders', opts.include_history_orders ?? false);
        setChecked('edit-hist-omnichannel', opts.include_history_omnichannel_chat ?? false);
        setChecked('edit-hist-finance', opts.include_history_finance_inventory ?? false);
        setChecked('edit-mod-sync-creds', opts.include_sync_credentials ?? false);

        updateEditSyncStageBadges(st.last_deploy_status || '');
        refreshEditMultiSourceSummary();
        loadEditPullEmployees();
    }
    switchEditModalTab(1);

    document.getElementById('mystore-edit-modal')?.classList.remove('hidden');
}

function getCheckedEditSourceIds() {
    return Array.from(document.querySelectorAll('.edit-source-store-cb:checked:not(:disabled)'))
        .map(cb => Number(cb.value))
        .filter(n => n > 0);
}

function handleEditMultiSourceChange() {
    const checkedIds = getCheckedEditSourceIds();
    const firstId = checkedIds[0] || PRIMARY_STORE_ID;
    const hiddenEl = document.getElementById('edit-clone-source-store-id');
    if (hiddenEl) hiddenEl.value = String(firstId);

    if (checkedIds.length > 0) {
        document.querySelectorAll('.edit-tab-source-sel').forEach(sel => {
            const cur = Number(sel.value || 0);
            if (!cur || !checkedIds.includes(cur)) {
                sel.value = String(firstId);
            }
        });
    }
    refreshEditMultiSourceSummary();
}

function syncEditSourceCheckboxesFromTabSelect(sel) {
    const val = Number(sel?.value || 0);
    if (val > 0) {
        const cb = document.querySelector(`.edit-source-store-cb[value="${val}"]`);
        if (cb && !cb.disabled && !cb.checked) cb.checked = true;
    }
    refreshEditMultiSourceSummary();
}

function refreshEditMultiSourceSummary() {
    const checkedIds = getCheckedEditSourceIds();
    const hiddenEl = document.getElementById('edit-clone-source-store-id');
    if (hiddenEl && checkedIds[0]) hiddenEl.value = String(checkedIds[0]);

    const previewEl = document.getElementById('edit-clone-source-preview');
    if (!previewEl) return;
    if (checkedIds.length === 0) {
        previewEl.textContent = 'เลือกร้านต้นทางอย่างน้อย 1 ร้านเพื่อโคลน/ซิงค์แท็บ';
        return;
    }
    const parts = checkedIds.map(id => {
        const m = STORES_META_MAP[id];
        return m ? `${m.name} (${m.code}: เมนู ${m.products} · วัตถุดิบ ${m.materials} · บิล ${m.orders})` : `ร้าน #${id}`;
    });
    previewEl.textContent = (checkedIds.length > 1 ? `โคลนผสม ${checkedIds.length} ร้าน: ` : 'ต้นทาง: ') + parts.join(' | ');
}

function updateEditSyncStageBadges(status) {
    const p1 = document.getElementById('edit-sync-stage-1-pill');
    const p2 = document.getElementById('edit-sync-stage-2-pill');
    if (p1) {
        const done1 = status === 'core_synced' || status === 'full_synced' || status === 'provisioned_ready';
        p1.className = done1
            ? 'px-2 py-0.5 rounded-full text-[9.5px] border border-emerald-200 bg-emerald-50 text-emerald-700 mala-font-mid-bold'
            : 'px-2 py-0.5 rounded-full text-[9.5px] border border-slate-200 bg-white text-slate-600 mala-font-bold';
        p1.textContent = done1 ? 'ขั้น 1: ซิงค์แล้ว' : 'ขั้น 1: รอ';
    }
    if (p2) {
        const done2 = status === 'full_synced';
        p2.className = done2
            ? 'px-2 py-0.5 rounded-full text-[9.5px] border border-emerald-200 bg-emerald-50 text-emerald-700 mala-font-mid-bold'
            : 'px-2 py-0.5 rounded-full text-[9.5px] border border-slate-200 bg-white text-slate-600 mala-font-bold';
        p2.textContent = done2 ? 'ขั้น 2: เต็มระบบ' : 'ขั้น 2: รอ';
    }
}

function collectEditCloneModulesPayload() {
    const isOn = id => !!document.getElementById(id)?.checked;
    const tabBlueprint = {};
    const sourceIdsSet = new Set(getCheckedEditSourceIds());
    document.querySelectorAll('.edit-tab-enable-cb').forEach(cb => {
        const key = cb.dataset.tabKey;
        const sel = document.querySelector(`.edit-tab-source-sel[data-tab-key="${key}"]`);
        const srcVal = sel && sel.value ? Number(sel.value) : null;
        tabBlueprint[key] = { enabled: !!cb.checked, source_store_id: srcVal };
        if (cb.checked && srcVal) sourceIdsSet.add(srcVal);
    });
    const sourceIds = Array.from(sourceIdsSet);
    const posOn = !!(tabBlueprint.pos?.enabled || tabBlueprint.pos2?.enabled);
    const invOn = !!tabBlueprint.inventory?.enabled;
    const accOn = !!tabBlueprint.access?.enabled;
    const empOn = !!tabBlueprint.employees?.enabled;
    const kitOn = !!tabBlueprint.kitchen?.enabled;
    const onlOn = !!tabBlueprint.customer_hub?.enabled;
    const chatOn = !!tabBlueprint.chat?.enabled;
    const dashOn = !!tabBlueprint.dashboard?.enabled;

    return {
        source_store_ids: sourceIds,
        tab_blueprint: tabBlueprint,
        module_pos_cashier: posOn,
        module_inventory_materials: invOn,
        module_store_settings: accOn,
        module_online_qr: onlOn,
        module_kitchen_kds: kitOn,
        module_omnichannel_chat: chatOn,
        module_finance_accounting: dashOn,
        module_employees_hr: empOn,
        include_catalog_menu: posOn,
        include_raw_materials: invOn,
        include_store_settings: accOn,
        include_employees: empOn,
        include_history_orders: isOn('edit-hist-orders'),
        include_history_omnichannel_chat: isOn('edit-hist-omnichannel'),
        include_history_finance_inventory: isOn('edit-hist-finance'),
        include_sync_credentials: isOn('edit-mod-sync-creds'),
    };
}

function selectEditClonePreset(mode) {
    const isFull = mode === 'full';
    const coreKeys = ['pos', 'pos2', 'inventory', 'customer_hub', 'employees', 'access'];
    document.querySelectorAll('.edit-tab-enable-cb').forEach(cb => {
        cb.checked = isFull ? true : coreKeys.includes(cb.dataset.tabKey);
    });
    const set = (id, v) => {
        const el = document.getElementById(id);
        if (el) el.checked = v;
    };
    set('edit-hist-orders', isFull);
    set('edit-hist-omnichannel', isFull);
    set('edit-hist-finance', isFull);
    if (!isFull) {
        set('edit-mod-sync-creds', false);
    }
}

async function syncEditStoreModules(syncPhase) {
    const storeId = document.getElementById('edit-store-id')?.value;
    const banner = document.getElementById('edit-sync-result-banner');
    const btnCore = document.getElementById('btn-edit-sync-core');
    const btnFull = document.getElementById('btn-edit-sync-full');
    if (!storeId) return;

    const modulePayload = collectEditCloneModulesPayload();
    const sourceId = modulePayload.source_store_ids[0] || Number(document.getElementById('edit-clone-source-store-id')?.value || PRIMARY_STORE_ID);
    const payload = {
        source_store_id: Number(sourceId),
        sync_phase: syncPhase,
        ...modulePayload,
    };

    if (btnCore) btnCore.disabled = true;
    if (btnFull) btnFull.disabled = true;
    if (banner) {
        banner.className = 'rounded-xl border border-slate-200 bg-slate-50 text-slate-700 px-3.5 py-2.5 text-xs mala-font-mid-bold';
        banner.textContent = syncPhase === 'core'
            ? 'กำลังซิงค์ส่วนสำคัญหลักเข้าสู่ร้านนี้...'
            : 'กำลังซิงค์ส่วนสำคัญขั้นที่ 1 และต่อด้วยเต็มระบบขั้นที่ 2...';
        banner.classList.remove('hidden');
    }

    try {
        const res = await fetch(`/mystore/stores/${storeId}/sync-modules`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': MYSTORE_CSRF
            },
            body: JSON.stringify(payload)
        });
        const data = await res.json();
        if (!res.ok || !data.success) {
            if (banner) {
                banner.className = 'rounded-xl border border-rose-200 bg-rose-50 text-rose-800 px-3.5 py-2.5 text-xs mala-font-bold';
                banner.textContent = data.message || 'ไม่สามารถซิงค์ระบบได้';
            }
            return;
        }
        updateEditSyncStageBadges(data.deploy_status || (syncPhase === 'core' ? 'core_synced' : 'full_synced'));
        const phaseSummary = (data.phase_results || [])
            .map(p => `${p.label}: ${(p.items || []).join(', ') || 'พร้อมใช้'}`)
            .join(' | ');
        if (banner) {
            banner.className = 'rounded-xl border border-emerald-200 bg-emerald-50 text-emerald-800 px-3.5 py-2.5 text-xs mala-font-mid-bold';
            banner.textContent = phaseSummary || data.message || 'ซิงค์ระบบสำเร็จแล้ว';
        }
    } catch (err) {
        if (banner) {
            banner.className = 'rounded-xl border border-rose-200 bg-rose-50 text-rose-800 px-3.5 py-2.5 text-xs mala-font-bold';
            banner.textContent = 'เกิดข้อผิดพลาดระหว่างซิงค์: ' + err.message;
        }
    } finally {
        if (btnCore) btnCore.disabled = false;
        if (btnFull) btnFull.disabled = false;
    }
}

function loadEditPullEmployees() {
    const srcId = document.getElementById('edit-pull-source-id')?.value;
    const targetId = document.getElementById('edit-store-id')?.value;
    const tbody = document.getElementById('edit-pull-employees-tbody');
    if (!tbody) return;

    const list = (srcId && srcId !== targetId) ? (STORE_EMPLOYEES_MAP[srcId] || []) : [];
    if (list.length === 0) {
        tbody.innerHTML = '<tr><td colspan="3" class="px-3 py-4 text-center text-slate-400 mala-font-thin">เลือกแหล่งข้อมูลอื่นเพื่อดึงพนักงานเพิ่มเติม</td></tr>';
        return;
    }

    tbody.innerHTML = list.map(emp => `
        <tr class="edit-pull-row">
            <td class="px-3 py-2 text-center"><input type="checkbox" class="edit-pull-cb rounded border-slate-300" value="${escapeHtml(emp.key)}"></td>
            <td class="px-3 py-2"><span class="mala-font-mid-bold text-slate-900">${escapeHtml(emp.name)}</span> <span class="text-slate-500 mala-font-thin">(${escapeHtml(emp.email)})</span></td>
            <td class="px-3 py-2">
                <select class="edit-pull-mode w-full px-2 py-1 rounded-lg border border-slate-300 text-[11px] bg-white">
                    <option value="copy">คัดลอก</option>
                    ${emp.can_transfer !== false ? '<option value="transfer">ย้ายขาด</option>' : ''}
                </select>
            </td>
        </tr>
    `).join('');
}

async function submitEditStore(e) {
    e.preventDefault();
    const storeId = document.getElementById('edit-store-id').value;
    const errBox = document.getElementById('mystore-edit-error');
    errBox?.classList.add('hidden');

    const editNameEl = document.getElementById('edit-name');
    if (!editNameEl?.value.trim()) {
        switchEditModalTab(1);
        errBox.textContent = 'กรุณาระบุชื่อร้าน';
        errBox.classList.remove('hidden');
        editNameEl?.focus();
        return;
    }

    const payload = {
        name: document.getElementById('edit-name').value,
        short_name: document.getElementById('edit-short-name').value,
        status: document.getElementById('edit-status').value,
        tagline: document.getElementById('edit-tagline').value,
        theme_color: document.getElementById('edit-theme-color').value,
        logo_icon: document.getElementById('edit-logo-icon').value,
        phone: document.getElementById('edit-phone').value,
        address: document.getElementById('edit-address').value,
        login_title: document.getElementById('edit-login-title').value,
        login_badge: document.getElementById('edit-login-badge').value,
        store_admin_email: document.getElementById('edit-store-admin-email').value,
        app_version: document.getElementById('edit-app-version').value,
        git_branch: document.getElementById('edit-git-branch').value,
        render_service_id: document.getElementById('edit-render-service-id').value,
        render_deploy_hook_url: document.getElementById('edit-render-deploy-hook-url').value || null,
        db_host: document.getElementById('edit-db-host').value,
        db_name: document.getElementById('edit-db-name').value,
        regenerate_sync_key: document.getElementById('edit-regen-sync-key').checked,
    };

    const newPwd = document.getElementById('edit-store-admin-password').value;
    if (newPwd) payload.store_admin_password = newPwd;
    const newDbUrl = document.getElementById('edit-db-url').value;
    if (newDbUrl) payload.db_url = newDbUrl;

    payload.logo_url = document.getElementById('edit-logo-url')?.value || '';
    payload.logo_base64 = document.getElementById('edit-logo-base64')?.value || '';
    payload.clear_logo = document.getElementById('edit-logo-clear')?.value === '1';

    payload.watermark_logo_url = document.getElementById('edit-watermark-url')?.value || '';
    payload.watermark_logo_base64 = document.getElementById('edit-watermark-base64')?.value || '';
    payload.clear_watermark_logo = document.getElementById('edit-watermark-clear')?.value === '1';

    payload.cover_image_url = document.getElementById('edit-cover-url')?.value || '';
    payload.cover_image_base64 = document.getElementById('edit-cover-base64')?.value || '';
    payload.clear_cover_image = document.getElementById('edit-cover-clear')?.value === '1';

    Object.assign(payload, collectEditCloneModulesPayload());

    const pullEmployees = [];
    document.querySelectorAll('#edit-pull-employees-tbody tr.edit-pull-row').forEach(tr => {
        const cb = tr.querySelector('.edit-pull-cb');
        const mode = tr.querySelector('.edit-pull-mode');
        if (cb && cb.checked) {
            pullEmployees.push({ key: cb.value, mode: mode ? mode.value : 'copy' });
        }
    });
    if (pullEmployees.length > 0) {
        payload.pull_source_store_id = document.getElementById('edit-pull-source-id').value;
        payload.pull_employees = pullEmployees;
        payload.emp_include_profile_permissions = document.getElementById('edit-emp-profile').checked;
        payload.emp_include_salary_payroll = document.getElementById('edit-emp-salary').checked;
        payload.emp_include_schedule_times = document.getElementById('edit-emp-schedule').checked;
        payload.emp_include_attendance_history = document.getElementById('edit-emp-attendance').checked;
    }

    const res = await fetch(`/mystore/stores/${storeId}`, {
        method: 'PUT',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': MYSTORE_CSRF
        },
        body: JSON.stringify(payload)
    });
    const data = await res.json();
    if (!res.ok || !data.success) {
        const firstErr = data.errors ? Object.values(data.errors).flat()[0] : (data.message || 'ไม่สามารถบันทึกได้');
        errBox.textContent = firstErr;
        errBox.classList.remove('hidden');
        return;
    }
    window.location.reload();
}

async function openDeployModal(storeId) {
    document.getElementById('deploy-store-id').value = storeId;
    document.getElementById('deploy-result-banner')?.classList.add('hidden');

    const res = await fetch(`/mystore/stores/${storeId}`, { headers: { 'Accept': 'application/json' } });
    const data = await res.json();
    if (!data.success || !data.store) return;

    const st = data.store;
    document.getElementById('deploy-modal-title').textContent = `ดีพลอยแยกส่วน: ${st.name} (${st.code})`;
    document.getElementById('deploy-app-version').value = st.app_version || 'v1.0.0';
    document.getElementById('deploy-git-branch').value = st.git_branch || 'main';
    document.getElementById('deploy-hook-url').value = st.render_deploy_hook_url || '';
    document.getElementById('deploy-last-status-note').textContent = `สถานะล่าสุด: ${st.last_deploy_status || '-'} (${st.last_deploy_note || ''})`;
    document.getElementById('deploy-render-yaml').textContent = data.blueprint?.render_yaml || '';
    document.getElementById('deploy-env-template').textContent = data.blueprint?.env_template || '';
    switchDeployBlueprintTab('yaml');

    document.getElementById('mystore-deploy-modal')?.classList.remove('hidden');
}

async function triggerDeployNow() {
    const storeId = document.getElementById('deploy-store-id').value;
    const banner = document.getElementById('deploy-result-banner');
    const btn = document.getElementById('btn-trigger-deploy-now');
    btn.disabled = true;

    try {
        const res = await fetch(`/mystore/stores/${storeId}/deploy`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': MYSTORE_CSRF
            },
            body: JSON.stringify({
                app_version: document.getElementById('deploy-app-version').value,
                git_branch: document.getElementById('deploy-git-branch').value,
                render_deploy_hook_url: document.getElementById('deploy-hook-url').value || null,
            })
        });
        const data = await res.json();
        banner.classList.remove('hidden', 'bg-emerald-50', 'text-emerald-800', 'border-emerald-200', 'bg-rose-50', 'text-rose-800', 'border-rose-200');
        banner.classList.add('border', ...(data.success ? ['bg-emerald-50', 'text-emerald-800', 'border-emerald-200'] : ['bg-rose-50', 'text-rose-800', 'border-rose-200']));
        banner.textContent = data.message || 'ดำเนินการแล้ว';
    } finally {
        btn.disabled = false;
    }
}

function openSuperAdminModal() {
    document.getElementById('superadmin-modal-status')?.classList.add('hidden');
    document.getElementById('mystore-superadmin-modal')?.classList.remove('hidden');
}

async function submitSuperAdmins(e) {
    e.preventDefault();
    const emails = [];
    document.querySelectorAll('.superadmin-email-cb:checked').forEach(cb => emails.push(cb.value));
    const extra = (document.getElementById('superadmin-extra-emails')?.value || '')
        .split(/[\s,;]+/).map(s => s.trim()).filter(Boolean);
    const all = [...emails, ...extra];

    const statusEl = document.getElementById('superadmin-modal-status');
    const res = await fetch(`{{ route('mystore.super_admins.update') }}`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': MYSTORE_CSRF
        },
        body: JSON.stringify({ emails: all })
    });
    const data = await res.json();
    statusEl.classList.remove('hidden');
    statusEl.className = 'rounded-xl px-4 py-2.5 text-xs mala-font-bold border ' + (data.success ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : 'bg-rose-50 text-rose-800 border-rose-200');
    statusEl.textContent = data.message || '';
    if (data.success) {
        setTimeout(() => window.location.reload(), 700);
    }
}

function copyTextFromId(id) {
    const text = document.getElementById(id)?.textContent || '';
    if (text && navigator.clipboard) {
        navigator.clipboard.writeText(text);
    }
}

function escapeHtml(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

function openDeleteStoreModal(storeId, name, code, slug, employeesCount) {
    document.getElementById('delete-store-id').value = storeId;
    document.getElementById('delete-store-name').textContent = name || '-';
    document.getElementById('delete-store-code').textContent = code || '-';
    document.getElementById('delete-store-meta').textContent = `URL: /s/${slug}/login · พนักงานในร้าน ${employeesCount || 0} คน`;

    const pwdEl = document.getElementById('delete-superadmin-password');
    if (pwdEl) {
        pwdEl.value = '';
        pwdEl.type = 'password';
    }
    document.getElementById('mystore-delete-error')?.classList.add('hidden');
    backToDeleteStep1();
    document.getElementById('mystore-delete-modal')?.classList.remove('hidden');
}

function advanceDeleteStep2() {
    document.getElementById('delete-step-1')?.classList.add('hidden');
    document.getElementById('delete-step-2')?.classList.remove('hidden');
    document.getElementById('mystore-delete-error')?.classList.add('hidden');
    setTimeout(() => document.getElementById('delete-superadmin-password')?.focus(), 50);
}

function backToDeleteStep1() {
    document.getElementById('delete-step-2')?.classList.add('hidden');
    document.getElementById('delete-step-1')?.classList.remove('hidden');
}

function toggleDeletePasswordVisibility() {
    const pwdEl = document.getElementById('delete-superadmin-password');
    if (pwdEl) {
        pwdEl.type = pwdEl.type === 'password' ? 'text' : 'password';
    }
}

async function submitDeleteStore(e) {
    e.preventDefault();
    const storeId = document.getElementById('delete-store-id')?.value;
    const pwdEl = document.getElementById('delete-superadmin-password');
    const errBox = document.getElementById('mystore-delete-error');
    const btn = document.getElementById('btn-submit-delete-store');
    if (!storeId) return;

    errBox?.classList.add('hidden');
    const pwd = pwdEl?.value || '';
    if (!pwd) {
        errBox.textContent = 'กรุณากรอกรหัสผ่านของ Super Admin ก่อนยืนยันการลบ';
        errBox.classList.remove('hidden');
        pwdEl?.focus();
        return;
    }

    const origText = btn.textContent;
    btn.disabled = true;
    btn.textContent = 'กำลังตรวจสอบและลบร้าน...';

    try {
        const res = await fetch(`/mystore/stores/${storeId}`, {
            method: 'DELETE',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': MYSTORE_CSRF
            },
            body: JSON.stringify({
                confirm_delete: true,
                super_admin_password: pwd
            })
        });
        const data = await res.json();
        if (!res.ok || !data.success) {
            const firstErr = data.errors ? Object.values(data.errors).flat()[0] : (data.message || 'ไม่สามารถลบร้านได้');
            errBox.textContent = firstErr;
            errBox.classList.remove('hidden');
            pwdEl?.focus();
            return;
        }
        window.location.reload();
    } catch (err) {
        errBox.textContent = 'เกิดข้อผิดพลาดในการเชื่อมต่อเซิร์ฟเวอร์: ' + err.message;
        errBox.classList.remove('hidden');
    } finally {
        btn.disabled = false;
        btn.textContent = origText;
    }
}

let activeShareStorePayload = null;

function openShareStoreModal(storeInfo) {
    if (!storeInfo || !storeInfo.login_url) return;
    activeShareStorePayload = storeInfo;

    const titleEl = document.getElementById('share-modal-title');
    const subEl = document.getElementById('share-modal-subtitle');
    const badgeEl = document.getElementById('share-modal-store-badge');
    const qrImg = document.getElementById('share-qr-image');
    const qrCaption = document.getElementById('share-qr-caption');
    const urlInput = document.getElementById('share-store-url-input');
    const openQrLink = document.getElementById('share-open-login-qr-link');
    const openLinkBtn = document.getElementById('share-open-login-link-btn');
    const copyFeedback = document.getElementById('share-copy-feedback');

    if (titleEl) titleEl.textContent = `แชร์เว็บเข้าสู่ระบบ: ${storeInfo.name}`;
    if (subEl) subEl.textContent = `เฉพาะหน้าล็อกอินของ ${storeInfo.name} (${storeInfo.code}) เท่านั้น`;
    if (badgeEl) badgeEl.textContent = `${storeInfo.name} (${storeInfo.code})`;

    const loginUrl = String(storeInfo.login_url);
    if (qrImg) {
        qrImg.src = `https://api.qrserver.com/v1/create-qr-code/?size=280x280&margin=10&data=${encodeURIComponent(loginUrl)}`;
    }
    if (qrCaption) qrCaption.textContent = loginUrl;
    if (urlInput) urlInput.value = loginUrl;
    if (openQrLink) openQrLink.href = loginUrl;
    if (openLinkBtn) openLinkBtn.href = loginUrl;
    if (copyFeedback) copyFeedback.classList.add('hidden');

    switchShareStoreMode('qr');
    document.getElementById('mystore-share-modal')?.classList.remove('hidden');
}

function switchShareStoreMode(mode) {
    const isQr = mode !== 'link';
    const qrPanel = document.getElementById('share-panel-qr');
    const linkPanel = document.getElementById('share-panel-link');
    const qrBtn = document.getElementById('share-mode-btn-qr');
    const linkBtn = document.getElementById('share-mode-btn-link');

    const activeCls = 'py-2.5 px-3 rounded-2xl border-2 border-slate-900 bg-slate-900 text-white text-xs mala-font-mid-bold flex items-center justify-center gap-2 cursor-pointer transition shadow-xs';
    const inactiveCls = 'py-2.5 px-3 rounded-2xl border-2 border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs mala-font-mid-bold flex items-center justify-center gap-2 cursor-pointer transition';

    if (qrPanel) qrPanel.classList.toggle('hidden', !isQr);
    if (linkPanel) linkPanel.classList.toggle('hidden', isQr);
    if (qrBtn) qrBtn.className = isQr ? activeCls : inactiveCls;
    if (linkBtn) linkBtn.className = !isQr ? activeCls : inactiveCls;
}

async function copyShareStoreLink() {
    const urlInput = document.getElementById('share-store-url-input');
    const copyFeedback = document.getElementById('share-copy-feedback');
    const url = urlInput?.value || '';
    if (!url) return;

    try {
        if (navigator.clipboard && navigator.clipboard.writeText) {
            await navigator.clipboard.writeText(url);
        } else if (urlInput) {
            urlInput.select();
            document.execCommand('copy');
        }
        copyFeedback?.classList.remove('hidden');
    } catch (e) {
        if (urlInput) {
            urlInput.select();
            document.execCommand('copy');
        }
        copyFeedback?.classList.remove('hidden');
    }
}

async function nativeShareStoreLink() {
    if (!activeShareStorePayload?.login_url) return;
    if (navigator.share) {
        try {
            await navigator.share({
                title: `เข้าสู่ระบบ - ${activeShareStorePayload.name}`,
                text: `ลิงก์เข้าสู่ระบบเฉพาะร้าน ${activeShareStorePayload.name} (${activeShareStorePayload.code})`,
                url: activeShareStorePayload.login_url,
            });
            return;
        } catch (e) {}
    }
    await copyShareStoreLink();
}

async function downloadShareStoreQr() {
    const qrImg = document.getElementById('share-qr-image');
    if (!qrImg?.src || !activeShareStorePayload) return;
    const filename = `qr-login-${activeShareStorePayload.slug || 'store'}.png`;
    try {
        const res = await fetch(qrImg.src);
        const blob = await res.blob();
        const blobUrl = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = blobUrl;
        a.download = filename;
        document.body.appendChild(a);
        a.click();
        a.remove();
        URL.revokeObjectURL(blobUrl);
    } catch (e) {
        window.open(qrImg.src, '_blank');
    }
}
</script>
@endsection
