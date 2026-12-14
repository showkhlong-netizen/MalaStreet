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

<div class="space-y-6 pb-12">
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
            <div class="mystore-card bg-white rounded-3xl border border-slate-200/90 shadow-sm hover:shadow-md transition-all flex flex-col overflow-hidden"
                 data-store-id="{{ $store->id }}"
                 data-is-primary="{{ $store->is_primary ? '1' : '0' }}"
                 data-status="{{ $store->status }}"
                 data-search="{{ strtolower($store->name . ' ' . $store->short_name . ' ' . $store->code . ' ' . $store->slug . ' ' . ($store->render_service_id ?? '') . ' ' . ($store->store_admin_email ?? '')) }}">
                {{-- Top Color Stripe --}}
                <div class="h-1.5 w-full" style="background-color: {{ $themeHex }};"></div>

                <div class="p-5 flex-1 flex flex-col justify-between space-y-4">
                    {{-- Header --}}
                    <div>
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-start gap-3 min-w-0">
                                <div class="w-11 h-11 rounded-2xl flex items-center justify-center shrink-0 border"
                                     style="background-color: {{ $themeHex }}15; border-color: {{ $themeHex }}35; color: {{ $themeHex }};">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $iconPaths[$iconKey] }}" />
                                    </svg>
                                </div>
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="px-2 py-0.5 rounded-lg text-[10px] bg-slate-100 text-slate-700 mala-font-mid-bold">{{ $store->code }}</span>
                                        @if($store->is_primary)
                                            <span class="px-2 py-0.5 rounded-lg text-[10px] bg-amber-100 text-amber-900 border border-amber-200 mala-font-mid-bold">ร้านต้นแบบหลัก</span>
                                        @elseif($store->parentStore)
                                            <span class="px-2 py-0.5 rounded-lg text-[10px] bg-blue-50 text-blue-700 border border-blue-200 mala-font-bold">โคลนจาก {{ $store->parentStore->code }}</span>
                                        @else
                                            <span class="px-2 py-0.5 rounded-lg text-[10px] bg-slate-100 text-slate-700 mala-font-bold">สร้างใหม่แยกส่วน</span>
                                        @endif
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
                    <div class="pt-3 border-t border-slate-100 space-y-2">
                        <div class="grid grid-cols-2 gap-2">
                            <a href="{{ route('mystore.store.workspace', $store->slug) }}"
                               class="inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs mala-font-mid-bold transition">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                </svg>
                                <span>เข้าพื้นที่ร้าน</span>
                            </a>
                            <a href="{{ route('mystore.store.login', $store->slug) }}" target="_blank"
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
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</div>

{{-- ======================================================================= --}}
{{-- MODAL 1: CREATE / CLONE NEW POS STORE                                   --}}
{{-- ======================================================================= --}}
<div id="mystore-create-modal" class="hidden fixed inset-0 z-[80] bg-slate-950/70 backdrop-blur-sm flex items-center justify-center p-3 sm:p-5">
    <div class="bg-white rounded-3xl shadow-2xl border border-slate-200 w-full max-w-5xl max-h-[92vh] flex flex-col overflow-hidden">
        {{-- Sticky Modal Header --}}
        <div class="px-6 py-4 bg-slate-900 text-white flex items-center justify-between gap-4 shrink-0">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-[#FFD700]/15 border border-[#FFD700]/40 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5 text-[#FFD700]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $iconPaths['storefront'] }}" />
                    </svg>
                </div>
                <div>
                    <h3 class="text-base sm:text-lg text-white mala-font-max-bold">สร้างระบบ POS สำหรับร้านใหม่ / โคลน 100%</h3>
                    <p class="text-xs text-slate-300 mala-font-thin">เลือกร้านต้นแบบ ตั้งค่าหน้าล็อกอิน โมดูลที่จะโคลน ดึงพนักงาน และกำหนดการดีพลอยแยกอิสระ</p>
                </div>
            </div>
            <button type="button" onclick="closeModal('mystore-create-modal')" class="p-2 rounded-xl text-slate-400 hover:text-white hover:bg-white/10 transition cursor-pointer">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        {{-- Scrollable Form Body --}}
        <form id="mystore-create-form" onsubmit="submitCreateStore(event)" class="flex-1 overflow-y-auto p-5 sm:p-6 space-y-6 bg-slate-50/70">
            {{-- Section 1: Source Store Template --}}
            <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-4">
                <div class="flex items-center gap-2.5 border-b border-slate-100 pb-3">
                    <span class="w-7 h-7 rounded-lg bg-slate-900 text-[#FFD700] flex items-center justify-center">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 7h10a2 2 0 012 2v10a2 2 0 01-2 2H8a2 2 0 01-2-2V9a2 2 0 012-2zm-4 9V5a2 2 0 012-2h10" />
                        </svg>
                    </span>
                    <div>
                        <h4 class="text-sm sm:text-base text-slate-900 mala-font-max-bold">1. เลือกร้านต้นแบบที่จะโคลนโครงสร้างและข้อมูล</h4>
                        <p class="text-xs text-slate-500 mala-font-thin">เลือกโคลน 100% จากร้านเดิมที่มีใน MyStore หรือเริ่มจากร้านเปล่า</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 items-center">
                    <div>
                        <label class="block text-xs text-slate-700 mala-font-bold mb-1.5">ร้านต้นแบบ (Clone Template)</label>
                        <select id="create-source-store-id" name="source_store_id" onchange="handleCreateSourceChange()"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white text-sm text-slate-800 mala-font-mid-bold focus:border-amber-500 focus:ring-2 focus:ring-amber-500/20 outline-none">
                            @foreach($stores as $st)
                                <option value="{{ $st->id }}">{{ $st->name }} ({{ $st->code }}) {{ $st->is_primary ? '— ต้นแบบหลัก' : '' }}</option>
                            @endforeach
                            <option value="">สร้างระบบร้านเปล่า (ไม่โคลนข้อมูลจากร้านใด)</option>
                        </select>
                    </div>

                    <div id="create-source-preview-box" class="rounded-2xl border border-amber-200 bg-amber-50/60 p-3.5">
                        <div class="text-[11px] text-amber-900 mala-font-mid-bold mb-1">ข้อมูลพร้อมโคลนจากร้านต้นแบบ</div>
                        <div id="create-source-preview-text" class="text-xs text-slate-700 mala-font-thin">
                            กำลังโหลดสรุปข้อมูล...
                        </div>
                    </div>
                </div>
            </div>

            {{-- Section 2: Store Identity, Theme, Monochrome Icon & Dedicated Login --}}
            <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-5">
                <div class="flex items-center gap-2.5 border-b border-slate-100 pb-3">
                    <span class="w-7 h-7 rounded-lg bg-slate-900 text-[#FFD700] flex items-center justify-center">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $iconPaths['storefront'] }}" />
                        </svg>
                    </span>
                    <div>
                        <h4 class="text-sm sm:text-base text-slate-900 mala-font-max-bold">2. ข้อมูลตัวตนร้านใหม่ & หน้า Login แยกประจำร้าน</h4>
                        <p class="text-xs text-slate-500 mala-font-thin">ส่วนสำคัญที่สร้างใหม่แยกขาดจากร้านเดิม เพื่อป้องกันชื่อ ลิงก์ และบัญชีพนักงานสับสน</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs text-slate-700 mala-font-bold mb-1">ชื่อร้านใหม่ * <span class="text-rose-500">(จำเป็น)</span></label>
                        <input type="text" name="name" id="create-store-name" required oninput="autoSuggestStoreSlug(this.value)"
                               placeholder="เช่น หม่าล่าสตรีท สาขายะลา"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm text-slate-900 mala-font-mid-bold focus:border-amber-500 outline-none">
                    </div>
                    <div>
                        <label class="block text-xs text-slate-700 mala-font-bold mb-1">ชื่อย่อร้าน (Short Name)</label>
                        <input type="text" name="short_name" id="create-store-short-name" placeholder="เช่น Mala Yala"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm text-slate-800 mala-font-thin focus:border-amber-500 outline-none">
                    </div>
                    <div>
                        <label class="block text-xs text-slate-700 mala-font-bold mb-1">รหัสร้าน (เว้นว่างให้ระบบสร้าง)</label>
                        <input type="text" name="code" placeholder="เช่น MS-002"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm text-slate-800 mala-font-thin uppercase focus:border-amber-500 outline-none">
                    </div>

                    <div>
                        <label class="block text-xs text-slate-700 mala-font-bold mb-1">Slug URL เข้าร้าน (/s/.../login)</label>
                        <input type="text" name="slug" id="create-store-slug" placeholder="mala-yala"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm text-slate-800 font-mono mala-font-thin focus:border-amber-500 outline-none">
                    </div>
                    <div>
                        <label class="block text-xs text-slate-700 mala-font-bold mb-1">ประเภทธุรกิจ</label>
                        <input type="text" name="business_type" value="ร้านอาหาร / หม่าล่า POS"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm text-slate-800 mala-font-thin focus:border-amber-500 outline-none">
                    </div>
                    <div>
                        <label class="block text-xs text-slate-700 mala-font-bold mb-1">เบอร์โทรติดต่อร้าน</label>
                        <input type="text" name="phone" placeholder="08x-xxx-xxxx"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm text-slate-800 mala-font-thin focus:border-amber-500 outline-none">
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-xs text-slate-700 mala-font-bold mb-1">สโลแกน / คำอธิบายร้าน</label>
                        <input type="text" name="tagline" placeholder="ระบบขายหน้าร้าน ครัว และสต๊อกแยกสาขาสมบูรณ์"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm text-slate-800 mala-font-thin focus:border-amber-500 outline-none">
                    </div>
                    <div>
                        <label class="block text-xs text-slate-700 mala-font-bold mb-1">เลขประจำตัวผู้เสียภาษี (ถ้ามี)</label>
                        <input type="text" name="tax_id" placeholder="0-0000-00000-00-0"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm text-slate-800 mala-font-thin focus:border-amber-500 outline-none">
                    </div>

                    <div class="sm:col-span-2 lg:col-span-3">
                        <label class="block text-xs text-slate-700 mala-font-bold mb-1">ที่อยู่ร้านใหม่ (สำหรับแสดงบนบิล/ใบเสร็จ/หน้าล็อกอิน)</label>
                        <input type="text" name="address" placeholder="เลขที่ ถนน ตำบล อำเภอ จังหวัด..."
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm text-slate-800 mala-font-thin focus:border-amber-500 outline-none">
                    </div>
                </div>

                {{-- Monochrome Icon & Theme Color Picker --}}
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 pt-2 border-t border-slate-100">
                    <div>
                        <label class="block text-xs text-slate-700 mala-font-bold mb-2">เลือกไอคอนสีเดียวประจำร้าน (Monochrome Icon)</label>
                        <input type="hidden" name="logo_icon" id="create-logo-icon" value="storefront">
                        <div class="grid grid-cols-4 gap-2" id="create-icon-picker">
                            @foreach($iconPaths as $key => $path)
                                <button type="button" data-icon="{{ $key }}" onclick="selectCreateIcon('{{ $key }}')"
                                        class="icon-opt flex flex-col items-center gap-1 p-2.5 rounded-xl border text-[11px] mala-font-thin transition cursor-pointer {{ $key === 'storefront' ? 'border-slate-900 bg-slate-900 text-[#FFD700]' : 'border-slate-200 bg-slate-50 text-slate-600 hover:bg-slate-100' }}">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $path }}" />
                                    </svg>
                                    <span class="truncate w-full text-center">{{ $iconLabels[$key] }}</span>
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs text-slate-700 mala-font-bold mb-2">สีธีมประจำร้าน (Theme Accent)</label>
                        <div class="flex flex-wrap items-center gap-2.5">
                            @foreach($colorSwatches as $hex)
                                <button type="button" onclick="selectCreateColor('{{ $hex }}')"
                                        class="w-8 h-8 rounded-xl border-2 border-white shadow ring-1 ring-slate-300 transition hover:scale-110 cursor-pointer"
                                        style="background-color: {{ $hex }};" title="{{ $hex }}"></button>
                            @endforeach
                            <input type="color" name="theme_color" id="create-theme-color" value="#D97706"
                                   class="w-10 h-9 rounded-xl border border-slate-300 cursor-pointer bg-white p-0.5">
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mt-4">
                            <div>
                                <label class="block text-xs text-slate-700 mala-font-bold mb-1">ป้ายหัวหน้า Login (Badge)</label>
                                <input type="text" name="login_badge" placeholder="เช่น NEW BRANCH POS"
                                       class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs text-slate-800 mala-font-thin outline-none">
                            </div>
                            <div>
                                <label class="block text-xs text-slate-700 mala-font-bold mb-1">คำบรรยายหน้า Login</label>
                                <input type="text" name="login_subtitle" value="ระบบจัดการขายหน้าร้าน ครัว และพนักงานแยกส่วน"
                                       class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs text-slate-800 mala-font-thin outline-none">
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Store Login Title & Dedicated Store Admin Credentials --}}
                <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4 space-y-3">
                    <div class="text-xs text-slate-900 mala-font-mid-bold flex items-center gap-2">
                        <svg class="w-4 h-4 text-slate-600" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                        </svg>
                        บัญชีผู้ดูแลร้านใหม่ & หัวข้อหน้าเข้าสู่ระบบแยก (Store Admin Login)
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                        <div>
                            <label class="block text-xs text-slate-700 mala-font-bold mb-1">ชื่อหัวข้อหน้า Login</label>
                            <input type="text" name="login_title" id="create-login-title" placeholder="เข้าสู่ระบบ - ชื่อร้านใหม่"
                                   class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white text-xs text-slate-800 mala-font-thin outline-none">
                        </div>
                        <div>
                            <label class="block text-xs text-slate-700 mala-font-bold mb-1">ชื่อผู้ดูแลร้านใหม่</label>
                            <input type="text" name="store_admin_name" placeholder="เช่น ผู้จัดการร้านใหม่"
                                   class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white text-xs text-slate-800 mala-font-thin outline-none">
                        </div>
                        <div>
                            <label class="block text-xs text-slate-700 mala-font-bold mb-1">อีเมลล็อกอินร้านใหม่ * <span class="text-rose-500">(จำเป็น)</span></label>
                            <input type="email" name="store_admin_email" required placeholder="admin@newstore.com"
                                   class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white text-xs text-slate-900 mala-font-mid-bold outline-none">
                        </div>
                        <div>
                            <label class="block text-xs text-slate-700 mala-font-bold mb-1">รหัสผ่านร้านใหม่ * <span class="text-rose-500">(ขั้นต่ำ 6 ตัว)</span></label>
                            <input type="password" name="store_admin_password" required minlength="6" placeholder="กำหนดรหัสผ่านใหม่"
                                   class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white text-xs text-slate-900 mala-font-mid-bold outline-none">
                        </div>
                    </div>
                </div>
            </div>

            {{-- Section 3: Granular Clone Data & Historical Options --}}
            <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-4">
                <div class="flex items-center gap-2.5 border-b border-slate-100 pb-3">
                    <span class="w-7 h-7 rounded-lg bg-slate-900 text-[#FFD700] flex items-center justify-center">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                        </svg>
                    </span>
                    <div>
                        <h4 class="text-sm sm:text-base text-slate-900 mala-font-max-bold">3. เลือกโมดูลข้อมูลที่จะโคลนและประวัติย้อนหลัง</h4>
                        <p class="text-xs text-slate-500 mala-font-thin">ติ๊กเลือกให้ละเอียดว่าส่วนไหนจะดึงจากร้านต้นแบบไปร้านใหม่ และส่วนไหนจะเริ่มประวัติใหม่หมด</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="rounded-2xl border border-slate-200 p-4 space-y-2.5">
                        <div class="text-xs text-slate-900 mala-font-mid-bold">ข้อมูลโครงสร้างหลัก (แนะนำให้โคลน 100%)</div>
                        <label class="flex items-start gap-2.5 text-xs cursor-pointer">
                            <input type="checkbox" name="include_catalog_menu" value="1" checked class="mt-0.5 rounded border-slate-300 text-slate-900">
                            <span>
                                <span class="block text-slate-800 mala-font-bold">หมวดหมู่ เมนูอาหาร ราคา และตัวเลือกสินค้า</span>
                                <span class="text-slate-500 mala-font-thin">โคลนโครงสร้างเมนูหน้าร้าน POS ไปเปิดขายได้ทันที</span>
                            </span>
                        </label>
                        <label class="flex items-start gap-2.5 text-xs cursor-pointer">
                            <input type="checkbox" name="include_raw_materials" value="1" checked class="mt-0.5 rounded border-slate-300 text-slate-900">
                            <span>
                                <span class="block text-slate-800 mala-font-bold">รายการวัตถุดิบ สต๊อกตั้งต้น และราคาวัตถุดิบ</span>
                                <span class="text-slate-500 mala-font-thin">แยกหน่วยนับและฐานข้อมูลสต๊อกของร้านใหม่อิสระ</span>
                            </span>
                        </label>
                        <label class="flex items-start gap-2.5 text-xs cursor-pointer">
                            <input type="checkbox" name="include_store_settings" value="1" checked class="mt-0.5 rounded border-slate-300 text-slate-900">
                            <span>
                                <span class="block text-slate-800 mala-font-bold">การตั้งค่าระบบร้านทั่วไป & กฎความปลอดภัย</span>
                                <span class="text-slate-500 mala-font-thin">ยกเว้นชื่อร้านเดิมและ Sync Credentials ที่ตั้งแยกไว้</span>
                            </span>
                        </label>
                    </div>

                    <div class="rounded-2xl border border-slate-200 p-4 space-y-2.5 bg-slate-50/50">
                        <div class="text-xs text-slate-900 mala-font-mid-bold">ประวัติเก่าและ Token ซิงค์ (ติ๊กเฉพาะเมื่อต้องการนำไปด้วย)</div>
                        <label class="flex items-start gap-2.5 text-xs cursor-pointer">
                            <input type="checkbox" name="include_history_orders" value="1" class="mt-0.5 rounded border-slate-300 text-slate-900">
                            <span>
                                <span class="block text-slate-800 mala-font-bold">ดึงประวัติออเดอร์ / บิลขายย้อนหลัง</span>
                                <span class="text-slate-500 mala-font-thin">ปกติไม่ติ๊ก เพื่อให้ร้านใหม่เริ่มเลขบิล 001 สะอาด</span>
                            </span>
                        </label>
                        <label class="flex items-start gap-2.5 text-xs cursor-pointer">
                            <input type="checkbox" name="include_history_finance_inventory" value="1" class="mt-0.5 rounded border-slate-300 text-slate-900">
                            <span>
                                <span class="block text-slate-800 mala-font-bold">ดึงประวัติรายรับ-รายจ่าย สต๊อกรายวัน และใบเสร็จ</span>
                                <span class="text-slate-500 mala-font-thin">ดึงรายงานการเงินเก่าเพื่อใช้อ้างอิงในร้านใหม่</span>
                            </span>
                        </label>
                        <label class="flex items-start gap-2.5 text-xs cursor-pointer">
                            <input type="checkbox" name="include_history_omnichannel_chat" value="1" class="mt-0.5 rounded border-slate-300 text-slate-900">
                            <span>
                                <span class="block text-slate-800 mala-font-bold">ดึงประวัติแชทลูกค้า Omnichannel ย้อนหลัง</span>
                                <span class="text-slate-500 mala-font-thin">คัดลอกบทสนทนาเดิมเข้าพื้นที่ร้านใหม่ (ไม่ซิงค์ทับร้านเดิม)</span>
                            </span>
                        </label>
                        <label class="flex items-start gap-2.5 text-xs cursor-pointer">
                            <input type="checkbox" name="include_sync_credentials" value="1" class="mt-0.5 rounded border-slate-300 text-slate-900">
                            <span>
                                <span class="block text-slate-800 mala-font-bold">คัดลอก Webhook / Meta Token / PromptPay QR เดิม</span>
                                <span class="text-slate-500 mala-font-thin">แนะนำให้ "ไม่ติ๊ก" เพื่อให้แต่ละร้านใช้ช่องทางรับเงินและแชทแยกกัน</span>
                            </span>
                        </label>
                    </div>
                </div>
            </div>

            {{-- Section 4: Employee Pull & Copy vs Transfer --}}
            <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-b border-slate-100 pb-3">
                    <div class="flex items-center gap-2.5">
                        <span class="w-7 h-7 rounded-lg bg-slate-900 text-[#FFD700] flex items-center justify-center">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a4 4 0 00-4-4h-1m-4 6H2v-2a4 4 0 014-4h3m4-4a3.5 3.5 0 11-7 0 3.5 3.5 0 017 0zm7 1a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                        </span>
                        <div>
                            <h4 class="text-sm sm:text-base text-slate-900 mala-font-max-bold">4. ดึงพนักงานเข้าสู่ร้านใหม่ & เลือกข้อมูลพนักงานที่ติดตัวไป</h4>
                            <p class="text-xs text-slate-500 mala-font-thin">เลือกรายคนว่าจะ "คัดลอก" (อยู่ทั้ง 2 ร้าน) หรือ "ย้ายขาด" (ย้ายออกจากร้านต้นแบบ) พร้อมติ๊กประวัติที่ต้องการ</p>
                        </div>
                    </div>

                    <label class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-slate-100 text-xs text-slate-800 mala-font-mid-bold cursor-pointer">
                        <input type="checkbox" name="include_employees" id="create-include-employees" value="1" checked onchange="toggleEmployeePanel()" class="rounded border-slate-300 text-slate-900">
                        <span>ดึงพนักงานเข้าสู่ระบบร้านใหม่ด้วย</span>
                    </label>
                </div>

                <div id="create-employees-panel" class="space-y-4">
                    {{-- Employee Sub-data Checkboxes --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5 rounded-2xl bg-slate-50 border border-slate-200 p-3.5">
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

                    {{-- Bulk & Search Controls --}}
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <input type="text" id="create-emp-search" oninput="filterCreateEmployees()" placeholder="ค้นหาชื่อหรืออีเมลพนักงาน..."
                               class="px-3 py-1.5 rounded-xl border border-slate-200 text-xs w-full sm:w-64 outline-none focus:border-amber-500 mala-font-thin">
                        <div class="flex items-center gap-2">
                            <button type="button" onclick="selectAllCreateEmployees(true, 'copy')" class="px-3 py-1.5 rounded-xl border border-slate-200 bg-slate-50 hover:bg-slate-100 text-xs text-slate-700 mala-font-bold cursor-pointer">เลือกทั้งหมด (คัดลอก)</button>
                            <button type="button" onclick="selectAllCreateEmployees(false)" class="px-3 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs text-slate-600 mala-font-thin cursor-pointer">ล้างการเลือก</button>
                        </div>
                    </div>

                    {{-- Employee Table --}}
                    <div class="border border-slate-200 rounded-2xl overflow-hidden max-h-64 overflow-y-auto">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-slate-100 text-slate-600 mala-font-bold sticky top-0">
                                <tr>
                                    <th class="px-3 py-2.5 w-10 text-center">เลือก</th>
                                    <th class="px-3 py-2.5">พนักงาน</th>
                                    <th class="px-3 py-2.5">เงินเดือน / กะงาน</th>
                                    <th class="px-3 py-2.5 text-center">ประวัติเข้างาน</th>
                                    <th class="px-3 py-2.5 w-44">รูปแบบการดึง</th>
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

            {{-- Section 5: Independent Deployment, Git, Render & Database --}}
            <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-4">
                <div class="flex items-center gap-2.5 border-b border-slate-100 pb-3">
                    <span class="w-7 h-7 rounded-lg bg-slate-900 text-[#FFD700] flex items-center justify-center">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 19V5m0 0l-5 5m5-5l5 5M5 19h14" />
                        </svg>
                    </span>
                    <div>
                        <h4 class="text-sm sm:text-base text-slate-900 mala-font-max-bold">5. การแยกเซิร์ฟเวอร์ ดีพลอย Git / Render และฐานข้อมูลอิสระ</h4>
                        <p class="text-xs text-slate-500 mala-font-thin">ระบุข้อมูลอัปเดตแยกส่วนเพื่อให้แต่ละร้านดีพลอยและอัปเกรดได้เองโดยไม่กระทบกัน (สามารถแก้ไขเพิ่มทีหลังได้)</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <label class="flex items-start gap-2.5 p-3.5 rounded-2xl border border-slate-200 bg-slate-50/70 cursor-pointer">
                        <input type="radio" name="deployment_mode" value="integrated_isolated" checked class="mt-0.5 text-slate-900">
                        <span class="text-xs">
                            <span class="block text-slate-900 mala-font-mid-bold">ใช้งานได้ทันทีบนระบบแยกส่วน (แนะนำ + เร็วที่สุด)</span>
                            <span class="text-slate-500 mala-font-thin">สร้างหน้าล็อกอิน `/s/slug/login`, Sync Key และข้อมูล Snapshot แยกทันที</span>
                        </span>
                    </label>
                    <label class="flex items-start gap-2.5 p-3.5 rounded-2xl border border-slate-200 bg-slate-50/70 cursor-pointer">
                        <input type="radio" name="deployment_mode" value="dedicated_cloud" class="mt-0.5 text-slate-900">
                        <span class="text-xs">
                            <span class="block text-slate-900 mala-font-mid-bold">เชื่อมต่อ Cloud / Render / DB แยกเต็มรูปแบบ</span>
                            <span class="text-slate-500 mala-font-thin">ผูก Git Branch + Render Deploy Hook + Neon Postgres แยกเครื่อง</span>
                        </span>
                    </label>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3.5">
                    <div>
                        <label class="block text-xs text-slate-700 mala-font-bold mb-1">App Version เริ่มต้น</label>
                        <input type="text" name="app_version" value="v1.0.0" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs text-slate-800 mala-font-mid-bold outline-none">
                    </div>
                    <div>
                        <label class="block text-xs text-slate-700 mala-font-bold mb-1">URL เว็บไซต์ร้าน (ถ้ามีโดเมนแยก)</label>
                        <input type="text" name="app_url" placeholder="เว้นว่างเพื่อใช้ /s/slug/login" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs text-slate-800 mala-font-thin outline-none">
                    </div>
                    <div>
                        <label class="block text-xs text-slate-700 mala-font-bold mb-1">ประเภทฐานข้อมูล (DB Isolation)</label>
                        <select name="db_connection_type" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white text-xs text-slate-800 mala-font-thin outline-none">
                            <option value="isolated_snapshot">Isolated Schema / Snapshot (พร้อมใช้งานทันที)</option>
                            <option value="dedicated_postgres">Dedicated PostgreSQL / Neon (แยก DB เฉพาะร้าน)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs text-slate-700 mala-font-bold mb-1">Git Repository URL</label>
                        <input type="text" name="git_repo_url" placeholder="https://github.com/..." class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs text-slate-800 mala-font-thin outline-none">
                    </div>
                    <div>
                        <label class="block text-xs text-slate-700 mala-font-bold mb-1">Git Branch</label>
                        <input type="text" name="git_branch" value="main" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs text-slate-800 mala-font-thin outline-none">
                    </div>
                    <div>
                        <label class="block text-xs text-slate-700 mala-font-bold mb-1">Render Service ID / ชื่อบริการ</label>
                        <input type="text" name="render_service_id" placeholder="เช่น pos-branch-yala" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs text-slate-800 mala-font-thin outline-none">
                    </div>
                    <div class="sm:col-span-2 lg:col-span-3">
                        <label class="block text-xs text-slate-700 mala-font-bold mb-1">Render Deploy Hook URL (สำหรับสั่งดีพลอยร้านนี้โดยเฉพาะ)</label>
                        <input type="url" name="render_deploy_hook_url" placeholder="https://api.render.com/deploy/srv-xxxx?key=xxxx" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs text-slate-800 font-mono mala-font-thin outline-none">
                    </div>
                    <div>
                        <label class="block text-xs text-slate-700 mala-font-bold mb-1">Database Host</label>
                        <input type="text" name="db_host" placeholder="ep-xxxx.aws.neon.tech" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs text-slate-800 mala-font-thin outline-none">
                    </div>
                    <div>
                        <label class="block text-xs text-slate-700 mala-font-bold mb-1">Database Name</label>
                        <input type="text" name="db_name" placeholder="pos_new_store" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs text-slate-800 mala-font-thin outline-none">
                    </div>
                    <div>
                        <label class="block text-xs text-slate-700 mala-font-bold mb-1">Database URL (เข้ารหัสเก็บปลอดภัย)</label>
                        <input type="password" name="db_url" placeholder="postgresql://user:pass@host/db" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs text-slate-800 mala-font-thin outline-none">
                    </div>
                </div>
            </div>

            <div id="mystore-create-error" class="hidden rounded-2xl border border-rose-200 bg-rose-50 text-rose-800 px-4 py-3 text-xs mala-font-bold"></div>
        </form>

        {{-- Sticky Footer --}}
        <div class="px-6 py-4 bg-white border-t border-slate-200 flex items-center justify-between gap-3 shrink-0">
            <span class="text-xs text-slate-500 mala-font-thin">ระบบจะสร้างรหัส Sync Key, หน้าล็อกอิน และข้อมูลแยกให้ทันทีโดยไม่กระทบร้านอื่น</span>
            <div class="flex items-center gap-2.5">
                <button type="button" onclick="closeModal('mystore-create-modal')" class="px-4 py-2.5 rounded-xl border border-slate-200 text-xs text-slate-700 mala-font-bold hover:bg-slate-50 cursor-pointer">ยกเลิก</button>
                <button type="submit" form="mystore-create-form" id="btn-submit-create-store"
                        class="px-5 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-[#FFD700] text-xs sm:text-sm mala-font-mid-bold shadow-md transition cursor-pointer">
                    ยืนยันสร้างระบบ POS ร้านใหม่
                </button>
            </div>
        </div>
    </div>
</div>

{{-- ======================================================================= --}}
{{-- MODAL 2: EDIT STORE + PULL ADDITIONAL STAFF LATER                       --}}
{{-- ======================================================================= --}}
<div id="mystore-edit-modal" class="hidden fixed inset-0 z-[80] bg-slate-950/70 backdrop-blur-sm flex items-center justify-center p-3 sm:p-5">
    <div class="bg-white rounded-3xl shadow-2xl border border-slate-200 w-full max-w-4xl max-h-[92vh] flex flex-col overflow-hidden">
        <div class="px-6 py-4 bg-slate-900 text-white flex items-center justify-between shrink-0">
            <div>
                <h3 class="text-base sm:text-lg text-white mala-font-max-bold" id="edit-modal-title">แก้ไขและเพิ่มข้อมูลร้าน</h3>
                <p class="text-xs text-slate-300 mala-font-thin" id="edit-modal-subtitle">ปรับปรุงข้อมูลตัวตน หน้าล็อกอิน ระบบแยก DB/Deploy และดึงพนักงานเพิ่ม</p>
            </div>
            <button type="button" onclick="closeModal('mystore-edit-modal')" class="p-2 rounded-xl text-slate-400 hover:text-white hover:bg-white/10 cursor-pointer">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <form id="mystore-edit-form" onsubmit="submitEditStore(event)" class="flex-1 overflow-y-auto p-5 sm:p-6 space-y-5 bg-slate-50/70">
            <input type="hidden" id="edit-store-id">

            <div class="bg-white rounded-2xl border border-slate-200 p-4 space-y-3">
                <h4 class="text-sm text-slate-900 mala-font-max-bold">ข้อมูลตัวตน & สถานะร้าน</h4>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs text-slate-700 mala-font-bold mb-1">ชื่อร้าน</label>
                        <input type="text" name="name" id="edit-name" required class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs mala-font-mid-bold outline-none">
                    </div>
                    <div>
                        <label class="block text-xs text-slate-700 mala-font-bold mb-1">ชื่อย่อร้าน</label>
                        <input type="text" name="short_name" id="edit-short-name" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs mala-font-thin outline-none">
                    </div>
                    <div>
                        <label class="block text-xs text-slate-700 mala-font-bold mb-1">สถานะการทำงาน</label>
                        <select name="status" id="edit-status" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white text-xs mala-font-mid-bold outline-none">
                            <option value="ACTIVE">เปิดใช้งาน (ACTIVE)</option>
                            <option value="MAINTENANCE">ปิดปรับปรุง (MAINTENANCE)</option>
                            <option value="SUSPENDED">ระงับชั่วคราว (SUSPENDED)</option>
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs text-slate-700 mala-font-bold mb-1">คำอธิบาย / สโลแกน</label>
                        <input type="text" name="tagline" id="edit-tagline" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs mala-font-thin outline-none">
                    </div>
                    <div>
                        <label class="block text-xs text-slate-700 mala-font-bold mb-1">สีธีมร้าน & ไอคอน</label>
                        <div class="flex items-center gap-2">
                            <input type="color" name="theme_color" id="edit-theme-color" class="w-10 h-9 rounded-lg border border-slate-300 cursor-pointer p-0.5">
                            <select name="logo_icon" id="edit-logo-icon" class="flex-1 px-2.5 py-2 rounded-xl border border-slate-300 bg-white text-xs mala-font-thin outline-none">
                                @foreach($iconLabels as $k => $lbl)
                                    <option value="{{ $k }}">{{ $lbl }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs text-slate-700 mala-font-bold mb-1">เบอร์โทรศัพท์</label>
                        <input type="text" name="phone" id="edit-phone" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs mala-font-thin outline-none">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs text-slate-700 mala-font-bold mb-1">ที่อยู่ร้าน</label>
                        <input type="text" name="address" id="edit-address" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs mala-font-thin outline-none">
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 p-4 space-y-3">
                <h4 class="text-sm text-slate-900 mala-font-max-bold">หน้าล็อกอินร้าน & รหัสผ่านแอดมินร้าน</h4>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                    <div>
                        <label class="block text-xs text-slate-700 mala-font-bold mb-1">หัวข้อหน้า Login</label>
                        <input type="text" name="login_title" id="edit-login-title" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs mala-font-thin outline-none">
                    </div>
                    <div>
                        <label class="block text-xs text-slate-700 mala-font-bold mb-1">ป้าย Login Badge</label>
                        <input type="text" name="login_badge" id="edit-login-badge" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs mala-font-thin outline-none">
                    </div>
                    <div>
                        <label class="block text-xs text-slate-700 mala-font-bold mb-1">อีเมลแอดมินร้าน</label>
                        <input type="email" name="store_admin_email" id="edit-store-admin-email" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs mala-font-mid-bold outline-none">
                    </div>
                    <div>
                        <label class="block text-xs text-slate-700 mala-font-bold mb-1">ตั้งรหัสผ่านใหม่ (เว้นว่างถ้าไม่เปลี่ยน)</label>
                        <input type="password" name="store_admin_password" id="edit-store-admin-password" minlength="6" placeholder="••••••" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs mala-font-thin outline-none">
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 p-4 space-y-3">
                <div class="flex items-center justify-between">
                    <h4 class="text-sm text-slate-900 mala-font-max-bold">การแยกส่วน Cloud / Render / DB / Sync Key</h4>
                    <label class="inline-flex items-center gap-1.5 text-xs text-amber-800 mala-font-bold cursor-pointer">
                        <input type="checkbox" name="regenerate_sync_key" id="edit-regen-sync-key" value="1" class="rounded border-slate-300">
                        <span>สร้าง Sync Key ใหม่</span>
                    </label>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs text-slate-700 mala-font-bold mb-1">App Version</label>
                        <input type="text" name="app_version" id="edit-app-version" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs mala-font-mid-bold outline-none">
                    </div>
                    <div>
                        <label class="block text-xs text-slate-700 mala-font-bold mb-1">Git Branch</label>
                        <input type="text" name="git_branch" id="edit-git-branch" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs mala-font-thin outline-none">
                    </div>
                    <div>
                        <label class="block text-xs text-slate-700 mala-font-bold mb-1">Render Service ID</label>
                        <input type="text" name="render_service_id" id="edit-render-service-id" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs mala-font-thin outline-none">
                    </div>
                    <div class="sm:col-span-3">
                        <label class="block text-xs text-slate-700 mala-font-bold mb-1">Render Deploy Hook URL</label>
                        <input type="url" name="render_deploy_hook_url" id="edit-render-deploy-hook-url" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs font-mono mala-font-thin outline-none">
                    </div>
                    <div>
                        <label class="block text-xs text-slate-700 mala-font-bold mb-1">Database Host</label>
                        <input type="text" name="db_host" id="edit-db-host" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs mala-font-thin outline-none">
                    </div>
                    <div>
                        <label class="block text-xs text-slate-700 mala-font-bold mb-1">Database Name</label>
                        <input type="text" name="db_name" id="edit-db-name" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs mala-font-thin outline-none">
                    </div>
                    <div>
                        <label class="block text-xs text-slate-700 mala-font-bold mb-1">อัปเดต Database URL (ปัจจุบัน: <span id="edit-db-masked-label" class="mala-font-thin text-slate-500">-</span>)</label>
                        <input type="password" name="db_url" id="edit-db-url" placeholder="ใส่ใหม่เมื่อต้องการเปลี่ยนเท่านั้น" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs mala-font-thin outline-none">
                    </div>
                </div>
            </div>

            {{-- Optional Pull Additional Staff Later --}}
            <div id="edit-pull-staff-section" class="bg-white rounded-2xl border border-slate-200 p-4 space-y-3">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                    <div>
                        <h4 class="text-sm text-slate-900 mala-font-max-bold">ดึงพนักงานเพิ่มย้อนหลังเข้าร้านนี้</h4>
                        <p class="text-[11px] text-slate-500 mala-font-thin">เลือกพนักงานจากร้านต้นแบบเพื่อคัดลอกหรือย้ายขาดเข้ามาเพิ่มเติมได้ทุกเมื่อ</p>
                    </div>
                    <select id="edit-pull-source-id" onchange="loadEditPullEmployees()" class="px-3 py-1.5 rounded-xl border border-slate-300 bg-white text-xs mala-font-bold outline-none">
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

                <div class="border border-slate-200 rounded-xl overflow-hidden max-h-44 overflow-y-auto">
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

        <div class="px-6 py-4 bg-white border-t border-slate-200 flex items-center justify-end gap-2.5 shrink-0">
            <button type="button" onclick="closeModal('mystore-edit-modal')" class="px-4 py-2 rounded-xl border border-slate-200 text-xs text-slate-700 mala-font-bold cursor-pointer">ปิด</button>
            <button type="submit" form="mystore-edit-form" id="btn-submit-edit-store" class="px-5 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-[#FFD700] text-xs sm:text-sm mala-font-mid-bold cursor-pointer">บันทึกการแก้ไข</button>
        </div>
    </div>
</div>

{{-- ======================================================================= --}}
{{-- MODAL 3: INDEPENDENT DEPLOY & BLUEPRINT EXPORTER                        --}}
{{-- ======================================================================= --}}
<div id="mystore-deploy-modal" class="hidden fixed inset-0 z-[80] bg-slate-950/70 backdrop-blur-sm flex items-center justify-center p-3 sm:p-5">
    <div class="bg-white rounded-3xl shadow-2xl border border-slate-200 w-full max-w-3xl max-h-[90vh] flex flex-col overflow-hidden">
        <div class="px-6 py-4 bg-slate-900 text-white flex items-center justify-between shrink-0">
            <div>
                <h3 class="text-base sm:text-lg text-white mala-font-max-bold" id="deploy-modal-title">ดีพลอยแยกส่วนเฉพาะร้าน</h3>
                <p class="text-xs text-slate-300 mala-font-thin">อัปเดตเวอร์ชันหรือยิง Render Deploy Hook ของร้านนี้โดยไม่กระทบร้านอื่น</p>
            </div>
            <button type="button" onclick="closeModal('mystore-deploy-modal')" class="p-2 rounded-xl text-slate-400 hover:text-white hover:bg-white/10 cursor-pointer">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <div class="flex-1 overflow-y-auto p-5 sm:p-6 space-y-5 bg-slate-50/70">
            <input type="hidden" id="deploy-store-id">

            <div class="bg-white rounded-2xl border border-slate-200 p-4 space-y-3">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs text-slate-700 mala-font-bold mb-1">App Version</label>
                        <input type="text" id="deploy-app-version" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs mala-font-mid-bold outline-none">
                    </div>
                    <div>
                        <label class="block text-xs text-slate-700 mala-font-bold mb-1">Git Branch</label>
                        <input type="text" id="deploy-git-branch" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs mala-font-thin outline-none">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs text-slate-700 mala-font-bold mb-1">Render Deploy Hook URL</label>
                        <input type="url" id="deploy-hook-url" placeholder="https://api.render.com/deploy/..." class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs font-mono mala-font-thin outline-none">
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 pt-2">
                    <div class="text-xs text-slate-500 mala-font-thin" id="deploy-last-status-note">-</div>
                    <button type="button" onclick="triggerDeployNow()" id="btn-trigger-deploy-now"
                            class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-[#FFD700] text-xs mala-font-mid-bold cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 19V5m0 0l-5 5m5-5l5 5M5 19h14" />
                        </svg>
                        <span>สั่ง Deploy / Sync แยกส่วนทันที</span>
                    </button>
                </div>

                <div id="deploy-result-banner" class="hidden rounded-xl px-4 py-2.5 text-xs mala-font-bold"></div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 p-4 space-y-3">
                <div class="flex items-center justify-between">
                    <h4 class="text-sm text-slate-900 mala-font-max-bold">Blueprint สำหรับแยกเซิร์ฟเวอร์อิสระ (render.yaml & .env)</h4>
                    <button type="button" onclick="copyTextFromId('deploy-render-yaml')" class="px-3 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-[11px] text-slate-700 mala-font-bold cursor-pointer">คัดลอก render.yaml</button>
                </div>
                <pre id="deploy-render-yaml" class="rounded-xl bg-slate-950 text-amber-300 p-3.5 text-[11px] font-mono overflow-x-auto leading-relaxed"></pre>

                <div class="flex items-center justify-between pt-2">
                    <span class="text-xs text-slate-700 mala-font-bold">ตัวแปรสภาพแวดล้อมแยก (.env Template)</span>
                    <button type="button" onclick="copyTextFromId('deploy-env-template')" class="px-3 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-[11px] text-slate-700 mala-font-bold cursor-pointer">คัดลอก .env</button>
                </div>
                <pre id="deploy-env-template" class="rounded-xl bg-slate-900 text-emerald-300 p-3.5 text-[11px] font-mono overflow-x-auto leading-relaxed"></pre>
            </div>
        </div>
    </div>
</div>

{{-- ======================================================================= --}}
{{-- MODAL 4: ROOT-ONLY SUPER ADMIN GOVERNANCE (salaemaemunib@gmail.com)     --}}
{{-- ======================================================================= --}}
@if(!empty($isRootSuperAdmin))
<div id="mystore-superadmin-modal" class="hidden fixed inset-0 z-[80] bg-slate-950/70 backdrop-blur-sm flex items-center justify-center p-3 sm:p-5">
    <div class="bg-white rounded-3xl shadow-2xl border border-slate-200 w-full max-w-2xl max-h-[88vh] flex flex-col overflow-hidden">
        <div class="px-6 py-4 bg-slate-900 text-white flex items-center justify-between shrink-0">
            <div>
                <h3 class="text-base sm:text-lg text-[#FFD700] mala-font-max-bold">จัดการสิทธิ์ Super Admin (Root Authority Only)</h3>
                <p class="text-xs text-slate-300 mala-font-thin">เฉพาะ {{ $rootSuperAdminEmail }} เท่านั้นที่สามารถอนุญาตหรือถอดถอนสิทธิ์เห็นปุ่ม MyStore ของบัญชีอื่นได้</p>
            </div>
            <button type="button" onclick="closeModal('mystore-superadmin-modal')" class="p-2 rounded-xl text-slate-400 hover:text-white hover:bg-white/10 cursor-pointer">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <form onsubmit="submitSuperAdmins(event)" class="flex-1 overflow-y-auto p-5 space-y-4">
            <div class="rounded-2xl border border-amber-200 bg-amber-50 p-3.5 flex items-center justify-between">
                <div>
                    <div class="text-xs text-amber-900 mala-font-max-bold">Root Super Admin (หลักถาวร — ถอดถอนไม่ได้)</div>
                    <div class="text-xs text-amber-800 mala-font-thin mt-0.5">Munib Salaemae · {{ $rootSuperAdminEmail }}</div>
                </div>
                <span class="px-2.5 py-1 rounded-full bg-amber-200 text-amber-950 text-[11px] mala-font-mid-bold">ROOT OWNER</span>
            </div>

            <div>
                <label class="block text-xs text-slate-700 mala-font-bold mb-2">เลือกบัญชีที่ได้รับสิทธิ์เห็นปุ่ม MyStore (Super Admin รอง)</label>
                <div class="border border-slate-200 rounded-2xl divide-y divide-slate-100 max-h-60 overflow-y-auto">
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
                <label class="block text-xs text-slate-700 mala-font-bold mb-1">หรือเพิ่มอีเมลเพิ่มเติม (คั่นด้วยลูกน้ำ)</label>
                <input type="text" id="superadmin-extra-emails" placeholder="partner@malastreet.com"
                       class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-xs mala-font-thin outline-none">
            </div>

            <div id="superadmin-modal-status" class="hidden rounded-xl px-4 py-2.5 text-xs mala-font-bold"></div>

            <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" onclick="closeModal('mystore-superadmin-modal')" class="px-4 py-2 rounded-xl border border-slate-200 text-xs text-slate-700 mala-font-bold cursor-pointer">ปิด</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-slate-900 text-[#FFD700] text-xs mala-font-mid-bold cursor-pointer">บันทึกสิทธิ์ Super Admin</button>
            </div>
        </form>
    </div>
</div>
@endif

<script>
const MYSTORE_CSRF = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
const STORE_EMPLOYEES_MAP = @json($storeEmployeesMap);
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

function openCreateStoreModal(sourceStoreId) {
    const form = document.getElementById('mystore-create-form');
    form?.reset();
    document.getElementById('create-store-slug')?.removeAttribute('data-touched');
    document.getElementById('create-login-title')?.removeAttribute('data-touched');
    document.getElementById('mystore-create-error')?.classList.add('hidden');
    selectCreateIcon('storefront');
    selectCreateColor('#D97706');

    const sel = document.getElementById('create-source-store-id');
    if (sel) {
        sel.value = sourceStoreId ? String(sourceStoreId) : String(PRIMARY_STORE_ID);
    }
    toggleEmployeePanel();
    handleCreateSourceChange();
    document.getElementById('mystore-create-modal')?.classList.remove('hidden');
}

async function handleCreateSourceChange() {
    const storeId = document.getElementById('create-source-store-id')?.value || '';
    const previewEl = document.getElementById('create-source-preview-text');
    const tbody = document.getElementById('create-employees-tbody');

    if (!storeId) {
        if (previewEl) previewEl.textContent = 'สร้างร้านใหม่แบบสะอาด ไม่ดึงเมนูหรือพนักงานจากร้านเดิม';
        renderCreateEmployeesTable([]);
        return;
    }

    if (STORE_EMPLOYEES_MAP[storeId]) {
        renderCreateEmployeesTable(STORE_EMPLOYEES_MAP[storeId]);
    }

    try {
        const res = await fetch(`{{ route('mystore.source_preview') }}?store_id=${encodeURIComponent(storeId)}`, {
            headers: { 'Accept': 'application/json' }
        });
        const data = await res.json();
        if (data.success && data.counts) {
            const c = data.counts;
            if (previewEl) {
                previewEl.textContent = `หมวดหมู่ ${c.categories} · เมนู ${c.products} · วัตถุดิบ ${c.materials} · พนักงาน ${c.employees} คน · ออเดอร์เก่า ${c.orders} · เข้างานเก่า ${c.attendance}`;
            }
            STORE_EMPLOYEES_MAP[storeId] = data.employees || [];
            renderCreateEmployeesTable(data.employees || []);
        }
    } catch (e) {
        if (previewEl) previewEl.textContent = 'พร้อมโคลนโครงสร้างจากร้านที่เลือก';
    }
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

        return `
            <tr class="create-emp-row hover:bg-slate-50" data-search="${escapeHtml((emp.name + ' ' + emp.email + ' ' + emp.role_label).toLowerCase())}">
                <td class="px-3 py-2.5 text-center">
                    <input type="checkbox" class="create-emp-cb rounded border-slate-300 text-slate-900" value="${escapeHtml(emp.key)}" checked>
                </td>
                <td class="px-3 py-2.5">
                    <div class="text-slate-900 mala-font-mid-bold">${escapeHtml(emp.name)}</div>
                    <div class="text-[11px] text-slate-500 mala-font-thin">${escapeHtml(emp.email)} · ${escapeHtml(emp.role_label || emp.role)}</div>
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

    const fd = new FormData(form);
    const payload = {};
    const boolKeys = [
        'include_catalog_menu', 'include_raw_materials', 'include_store_settings',
        'include_employees', 'emp_include_profile_permissions', 'emp_include_salary_payroll',
        'emp_include_schedule_times', 'emp_include_attendance_history',
        'include_history_orders', 'include_history_finance_inventory',
        'include_history_omnichannel_chat', 'include_sync_credentials'
    ];
    for (const [k, v] of fd.entries()) {
        if (!boolKeys.includes(k)) payload[k] = v;
    }
    boolKeys.forEach(k => {
        const el = form.querySelector(`[name="${k}"]`);
        payload[k] = !!(el && el.checked);
    });
    if (!payload.source_store_id) payload.source_store_id = null;

    const selectedEmployees = [];
    if (payload.include_employees) {
        document.querySelectorAll('#create-employees-tbody tr.create-emp-row').forEach(tr => {
            const cb = tr.querySelector('.create-emp-cb');
            const modeSel = tr.querySelector('.create-emp-mode');
            if (cb && cb.checked) {
                selectedEmployees.push({
                    key: cb.value,
                    mode: modeSel ? modeSel.value : 'copy'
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

    const pullSec = document.getElementById('edit-pull-staff-section');
    if (pullSec) {
        pullSec.style.display = st.is_primary ? 'none' : '';
    }
    if (!st.is_primary) {
        loadEditPullEmployees();
    }

    document.getElementById('mystore-edit-modal')?.classList.remove('hidden');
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
</script>
@endsection
