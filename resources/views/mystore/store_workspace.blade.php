<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $store->name }} ({{ $store->code }}) - Isolated POS Workspace</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body { font-family: 'Prompt', sans-serif; background-color: #f8fafc; }
    </style>
</head>
<body class="min-h-screen flex flex-col text-slate-900">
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
    $iconPath = $iconPaths[$store->logo_icon] ?? $iconPaths['storefront'];
    $themeHex = $store->theme_color ?: '#D97706';

    $categories = $catalog['categories'] ?? [];
    $products = $catalog['products'] ?? [];
    $materials = $catalog['raw_materials'] ?? [];
    $ordersList = $historyOrders['orders'] ?? [];
    $expensesList = $historyFinance['expenses'] ?? [];
    $receiptsList = $historyFinance['receipts'] ?? [];
    $conversationsList = $historyOmnichannel['conversations'] ?? [];
@endphp

    {{-- Top Isolated Store Navbar --}}
    <header class="bg-slate-900 text-white border-b border-slate-800 sticky top-0 z-40">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 border overflow-hidden"
                     style="background-color: {{ $themeHex }}22; border-color: {{ $themeHex }}66; color: {{ $themeHex }};">
                    @if(!empty($store->logo_url))
                        <img src="{{ $store->logo_url }}" alt="{{ $store->name }}" class="w-full h-full {{ !$store->is_primary ? 'object-contain bg-black p-0.5' : 'object-cover' }}">
                    @else
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $iconPath }}" />
                        </svg>
                    @endif
                </div>
                <div class="min-w-0">
                    <div class="flex items-center gap-2">
                        <h1 class="text-sm sm:text-base text-white mala-font-max-bold truncate">{{ $store->name }}</h1>
                        <span class="px-2 py-0.5 rounded-md text-[10px] bg-white/10 text-slate-200 mala-font-mid-bold">{{ $store->code }}</span>
                    </div>
                    <div class="text-[11px] text-slate-400 mala-font-thin truncate">
                        Sync Isolation: <span class="font-mono text-amber-300">{{ $store->sync_isolation_key }}</span> · {{ $store->app_version }}
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-2.5 shrink-0">
                <div class="hidden sm:block text-right">
                    <div class="text-xs text-white mala-font-mid-bold">{{ $storeSession['name'] ?? '-' }}</div>
                    <div class="text-[11px] text-slate-400 mala-font-thin">{{ $storeSession['role_label'] ?? $storeSession['email'] }}</div>
                </div>

                @php
                    $wsDirectParams = empty($storeSession['via_mystore']) ? ['direct' => 1] : [];
                @endphp
                <a href="{{ route('mystore.store.enter', array_merge(['slug' => $store->slug], $wsDirectParams)) }}" id="btn-open-live-store-runtime"
                   class="px-3.5 py-1.5 rounded-xl bg-white hover:bg-slate-100 text-slate-900 text-xs mala-font-max-bold transition shadow-xs">
                    เปิดระบบ POS เต็มหน้าจอ
                </a>

                @if(!empty($storeSession['via_mystore']) && !empty($isGlobalSuperAdmin))
                    <a href="{{ route('mystore.index') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-[#FFD700]/15 border border-[#FFD700]/50 text-xs text-[#FFD700] mala-font-mid-bold hover:bg-[#FFD700]/25 transition">
                        <span>MyStore</span>
                    </a>
                @endif

                <form method="POST" action="{{ route('mystore.store.logout', $store->slug) }}">
                    @csrf
                    <button type="submit" class="px-3 py-1.5 rounded-xl bg-rose-600/90 hover:bg-rose-600 text-xs text-white mala-font-mid-bold cursor-pointer transition">ออกจากร้านนี้</button>
                </form>
            </div>
        </div>

        {{-- Full POS Live Module Tabs Strip (Click any tab to enter this store's isolated live system!) --}}
        @php $enabledTabs = $store->getEnabledTabKeys(); @endphp
        <div class="bg-slate-950 border-t border-slate-800">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-2 flex items-center gap-1.5 overflow-x-auto">
                @foreach(\App\Models\MyStore::SYSTEM_TABS as $tabKey => $tabMeta)
                    @if(in_array($tabKey, $enabledTabs, true))
                        <a href="{{ route('mystore.store.enter', array_merge(['slug' => $store->slug, 'tab' => $tabKey], $wsDirectParams)) }}"
                           class="shrink-0 px-3 py-1.5 rounded-xl text-[11px] mala-font-mid-bold {{ $tabKey === 'customer_hub' ? 'bg-white text-slate-950 hover:bg-slate-100' : 'bg-slate-900 text-slate-200 hover:bg-rose-600 hover:text-white border border-slate-800' }} transition">
                            {{ $tabMeta['label'] }}
                        </a>
                    @endif
                @endforeach
            </div>
        </div>
    </header>

    @if(!empty($store->watermark_logo_url))
        <img src="{{ $store->watermark_logo_url }}" alt="" aria-hidden="true"
             class="pointer-events-none select-none fixed right-6 bottom-6 w-48 h-48 object-contain opacity-[0.06] z-0">
    @endif

    <main class="max-w-7xl mx-auto w-full px-4 sm:px-6 lg:px-8 py-6 space-y-6 flex-1 relative z-10">
        @if(!empty($store->cover_image_url))
            <div class="relative w-full aspect-[5/2] max-h-60 rounded-3xl overflow-hidden border border-slate-200 shadow-sm bg-slate-900">
                <img src="{{ $store->cover_image_url }}" alt="{{ $store->name }}" class="w-full h-full object-cover">
                <div class="absolute inset-0 bg-gradient-to-t from-slate-950/70 via-slate-950/15 to-transparent flex items-end p-5">
                    <div class="flex items-center gap-3 text-white">
                        @if(!empty($store->logo_url))
                            <img src="{{ $store->logo_url }}" alt="{{ $store->name }}" class="w-11 h-11 rounded-2xl {{ !$store->is_primary ? 'object-contain bg-black p-0.5' : 'object-cover bg-white/10' }} border border-white/30">
                        @endif
                        <div>
                            <div class="text-base sm:text-lg mala-font-max-bold leading-tight">{{ $store->name }}</div>
                            <div class="text-xs text-slate-200 mala-font-thin">{{ $store->tagline ?: $store->business_type }}</div>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        {{-- Summary KPIs --}}
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
            <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
                <div class="text-xs text-slate-500 mala-font-bold">หมวดหมู่ / เมนูในร้าน</div>
                <div class="text-xl text-slate-900 mala-font-max-bold mt-1">{{ $store->categories_count }} / {{ $store->products_count }}</div>
                <div class="text-[11px] text-slate-500 mala-font-thin mt-0.5">แยกอิสระจากร้านต้นแบบ</div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
                <div class="text-xs text-slate-500 mala-font-bold">วัตถุดิบ / สต๊อกตั้งต้น</div>
                <div class="text-xl text-slate-900 mala-font-max-bold mt-1">{{ $store->materials_count }}</div>
                <div class="text-[11px] text-slate-500 mala-font-thin mt-0.5">ปรับปรุงแยกเฉพาะร้านนี้</div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
                <div class="text-xs text-slate-500 mala-font-bold">พนักงานในระบบร้าน</div>
                <div class="text-xl text-slate-900 mala-font-max-bold mt-1">{{ $employees->count() }} คน</div>
                <div class="text-[11px] text-slate-500 mala-font-thin mt-0.5">พร้อมสิทธิ์และกะงานเฉพาะร้าน</div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
                <div class="text-xs text-slate-500 mala-font-bold">ประวัติที่โคลนติดมา</div>
                <div class="text-xl text-slate-900 mala-font-max-bold mt-1">{{ $store->orders_history_count }} บิล</div>
                <div class="text-[11px] text-slate-500 mala-font-thin mt-0.5">เข้างาน {{ $store->attendance_history_count }} รายการ</div>
            </div>
        </div>

        {{-- Workspace Navigation Tabs --}}
        <div class="flex flex-wrap gap-2 bg-white rounded-2xl border border-slate-200 p-2 shadow-sm">
            <button type="button" onclick="switchWsTab('overview')" data-tab="overview" class="ws-tab px-4 py-2 rounded-xl text-xs sm:text-sm mala-font-mid-bold bg-slate-900 text-white cursor-pointer">ภาพรวม & การแยกส่วน</button>
            <button type="button" onclick="switchWsTab('catalog')" data-tab="catalog" class="ws-tab px-4 py-2 rounded-xl text-xs sm:text-sm mala-font-bold text-slate-600 hover:bg-slate-100 cursor-pointer">เมนูอาหาร & วัตถุดิบ</button>
            <button type="button" onclick="switchWsTab('employees')" data-tab="employees" class="ws-tab px-4 py-2 rounded-xl text-xs sm:text-sm mala-font-bold text-slate-600 hover:bg-slate-100 cursor-pointer">พนักงาน เงินเดือน & เข้างาน ({{ $employees->count() }})</button>
            <button type="button" onclick="switchWsTab('history')" data-tab="history" class="ws-tab px-4 py-2 rounded-xl text-xs sm:text-sm mala-font-bold text-slate-600 hover:bg-slate-100 cursor-pointer">ประวัติบิล การเงิน & ซิงค์</button>
        </div>

        {{-- Tab 1: Overview & Isolation --}}
        <section id="ws-panel-overview" class="ws-panel grid grid-cols-1 lg:grid-cols-2 gap-5">
            <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-3 shadow-sm">
                <h2 class="text-base text-slate-900 mala-font-max-bold">ข้อมูลร้านและหน้าล็อกอินประจำร้าน</h2>
                <dl class="space-y-2 text-xs">
                    <div class="flex justify-between py-1.5 border-b border-slate-100"><dt class="text-slate-500 mala-font-bold">ชื่อร้าน</dt><dd class="text-slate-900 mala-font-mid-bold">{{ $store->name }}</dd></div>
                    <div class="flex justify-between py-1.5 border-b border-slate-100"><dt class="text-slate-500 mala-font-bold">รหัส / Slug</dt><dd class="text-slate-800 mala-font-thin font-mono">{{ $store->code }} · /s/{{ $store->slug }}</dd></div>
                    <div class="flex justify-between py-1.5 border-b border-slate-100"><dt class="text-slate-500 mala-font-bold">ประเภทธุรกิจ</dt><dd class="text-slate-800 mala-font-thin">{{ $store->business_type }}</dd></div>
                    <div class="flex justify-between py-1.5 border-b border-slate-100"><dt class="text-slate-500 mala-font-bold">เบอร์โทร / ภาษี</dt><dd class="text-slate-800 mala-font-thin">{{ $store->phone ?: '-' }} / {{ $store->tax_id ?: '-' }}</dd></div>
                    <div class="flex justify-between py-1.5 border-b border-slate-100"><dt class="text-slate-500 mala-font-bold">ที่อยู่</dt><dd class="text-slate-800 mala-font-thin text-right">{{ $store->address ?: '-' }}</dd></div>
                    <div class="flex justify-between py-1.5"><dt class="text-slate-500 mala-font-bold">ผู้ดูแลร้านหลัก</dt><dd class="text-slate-800 mala-font-mid-bold">{{ $store->store_admin_email ?: '-' }}</dd></div>
                </dl>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-3 shadow-sm">
                <h2 class="text-base text-slate-900 mala-font-max-bold">สถานะการแยกฐานข้อมูลและ Deploy</h2>
                <dl class="space-y-2 text-xs">
                    <div class="flex justify-between py-1.5 border-b border-slate-100"><dt class="text-slate-500 mala-font-bold">โหมดการทำงาน</dt><dd class="text-slate-900 mala-font-mid-bold">{{ $store->deployment_mode }}</dd></div>
                    <div class="flex justify-between py-1.5 border-b border-slate-100"><dt class="text-slate-500 mala-font-bold">App Version / Branch</dt><dd class="text-slate-800 mala-font-thin">{{ $store->app_version }} · {{ $store->git_branch ?: 'main' }}</dd></div>
                    <div class="flex justify-between py-1.5 border-b border-slate-100"><dt class="text-slate-500 mala-font-bold">Render Service ID</dt><dd class="text-slate-800 mala-font-thin font-mono">{{ $store->render_service_id ?: '-' }}</dd></div>
                    <div class="flex justify-between py-1.5 border-b border-slate-100"><dt class="text-slate-500 mala-font-bold">Database Type / Name</dt><dd class="text-slate-800 mala-font-thin">{{ $store->db_connection_type }} · {{ $store->db_name ?: '-' }}</dd></div>
                    <div class="flex justify-between py-1.5 border-b border-slate-100"><dt class="text-slate-500 mala-font-bold">Sync Isolation Key</dt><dd class="text-amber-800 mala-font-mid-bold font-mono">{{ $store->sync_isolation_key }}</dd></div>
                    <div class="flex justify-between py-1.5"><dt class="text-slate-500 mala-font-bold">หมายเหตุล่าสุด</dt><dd class="text-slate-700 mala-font-thin text-right">{{ $store->last_deploy_note ?: '-' }}</dd></div>
                </dl>
            </div>
        </section>

        {{-- Tab 2: Catalog & Raw Materials --}}
        <section id="ws-panel-catalog" class="ws-panel hidden space-y-5">
            @if($store->is_primary)
                <div class="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-xs text-amber-900 mala-font-bold">
                    ร้านต้นแบบหลักใช้เมนูและวัตถุดิบแบบ Live บนระบบ POS หลัก — สามารถสลับไปจัดการได้ที่ <a href="{{ route('pos.index') }}" class="underline">หน้า POS</a> หรือ <a href="{{ route('admin.receipts.price_tracker') }}" class="underline">สต๊อกสินค้า</a>
                </div>
            @endif

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
                <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-3">
                    <h3 class="text-sm sm:text-base text-slate-900 mala-font-max-bold">เมนูอาหารในร้าน ({{ count($products) }} รายการ · {{ count($categories) }} หมวด)</h3>
                    <div class="max-h-96 overflow-y-auto divide-y divide-slate-100 text-xs">
                        @forelse($products as $prod)
                            <div class="py-2.5 flex items-center justify-between gap-2">
                                <div>
                                    <div class="text-slate-900 mala-font-mid-bold">{{ $prod['name'] ?? '-' }}</div>
                                    <div class="text-[11px] text-slate-500 mala-font-thin">รหัส/ID: {{ $prod['id'] ?? '-' }}</div>
                                </div>
                                <div class="text-slate-900 mala-font-max-bold">{{ number_format((float) ($prod['price_per_stick'] ?? $prod['price'] ?? 0), 2) }} บ.</div>
                            </div>
                        @empty
                            <div class="py-6 text-center text-slate-400 mala-font-thin">ไม่มีข้อมูลเมนูอาหารที่โคลนมา (สามารถสร้างร้านแบบเริ่มเปล่าได้)</div>
                        @endforelse
                    </div>
                </div>

                <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-3">
                    <h3 class="text-sm sm:text-base text-slate-900 mala-font-max-bold">วัตถุดิบและสต๊อกตั้งต้น ({{ count($materials) }} รายการ)</h3>
                    <div class="max-h-96 overflow-y-auto divide-y divide-slate-100 text-xs">
                        @forelse($materials as $mat)
                            <div class="py-2.5 flex items-center justify-between gap-2">
                                <div>
                                    <div class="text-slate-900 mala-font-mid-bold">{{ $mat['name'] ?? '-' }}</div>
                                    <div class="text-[11px] text-slate-500 mala-font-thin">หน่วย: {{ $mat['purchase_unit'] ?? $mat['unit'] ?? '-' }}</div>
                                </div>
                                <div class="text-right">
                                    <div class="text-slate-900 mala-font-bold">คงเหลือ {{ $mat['current_stock_sticks'] ?? $mat['current_stock'] ?? $mat['stock'] ?? 0 }} ไม้</div>
                                    <div class="text-[11px] text-slate-500 mala-font-thin">ราคาซื้อ {{ number_format((float) ($mat['latest_cost_price'] ?? $mat['latest_price'] ?? $mat['price'] ?? 0), 2) }} บ.</div>
                                </div>
                            </div>
                        @empty
                            <div class="py-6 text-center text-slate-400 mala-font-thin">ไม่มีข้อมูลวัตถุดิบในร้านนี้</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </section>

        {{-- Tab 3: Employees, Payroll, Schedules, Attendance History --}}
        <section id="ws-panel-employees" class="ws-panel hidden space-y-4">
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 class="text-base text-slate-900 mala-font-max-bold">รายชื่อพนักงานในระบบร้าน {{ $store->name }}</h3>
                        <p class="text-xs text-slate-500 mala-font-thin">แสดงข้อมูลโปรไฟล์ สิทธิ์ เงินเดือน ตารางทำงาน และประวัติเข้างานที่ติดมากับพนักงาน</p>
                    </div>
                </div>

                <div class="space-y-3">
                    @forelse($employees as $emp)
                        @php
                            $perms = $emp->decodeJsonColumn('permissions_json', []);
                            $schedule = $emp->decodeJsonColumn('schedule_json', []);
                            $payroll = $emp->decodeJsonColumn('payroll_json', []);
                            $wageKpi = $emp->decodeJsonColumn('wage_kpi_json', []);
                            $attRaw = $emp->decodeJsonColumn('attendance_logs_json', []);
                            $attDays = collect($attRaw)->filter(fn ($v, $k) => is_numeric($k) && is_array($v))->values();
                            $modeLabel = match($emp->transfer_mode) {
                                'transfer' => 'ย้ายขาดจากต้นแบบ',
                                'copy' => 'คัดลอก (อยู่ทั้ง 2 ร้าน)',
                                default => 'สร้างเฉพาะร้านนี้',
                            };
                        @endphp
                        <div class="rounded-2xl border border-slate-200 p-4 space-y-3 hover:border-slate-300 transition">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="text-sm text-slate-900 mala-font-max-bold">{{ $emp->name }}</span>
                                        <span class="px-2 py-0.5 rounded-lg text-[10px] bg-slate-100 text-slate-700 mala-font-mid-bold">{{ $emp->role_label ?: $emp->role }}</span>
                                        <span class="px-2 py-0.5 rounded-lg text-[10px] {{ $emp->transfer_mode === 'transfer' ? 'bg-amber-50 text-amber-800 border border-amber-200' : 'bg-blue-50 text-blue-700 border border-blue-200' }} mala-font-bold">{{ $modeLabel }}</span>
                                    </div>
                                    <div class="text-xs text-slate-500 mala-font-thin mt-0.5">{{ $emp->email }} · สาขา {{ $emp->branch ?: $store->name }} · สิทธิ์ {{ count($perms) }}/{{ $allPermKeysCount }}</div>
                                </div>
                                <span class="px-2.5 py-1 rounded-full text-[11px] {{ $emp->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }} mala-font-mid-bold">
                                    {{ $emp->is_active ? 'พร้อมปฏิบัติงาน' : 'ระงับสิทธิ์' }}
                                </span>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-3 gap-3 text-xs pt-2 border-t border-slate-100">
                                <div class="rounded-xl bg-slate-50 p-3">
                                    <div class="text-slate-500 mala-font-bold mb-1">ตารางวันทำงาน & กะเวลา</div>
                                    <div class="text-slate-900 mala-font-mid-bold">{{ $schedule['start_time'] ?? '09:00' }} - {{ $schedule['end_time'] ?? '19:00' }} น.</div>
                                    <div class="text-[11px] text-slate-500 mala-font-thin mt-0.5">{{ implode(', ', is_array($schedule['days'] ?? null) ? $schedule['days'] : []) ?: '-' }}</div>
                                </div>

                                @if($canViewPayroll)
                                <div class="rounded-xl bg-slate-50 p-3">
                                    <div class="text-slate-500 mala-font-bold mb-1">เงินเดือน & ค่าแรง</div>
                                    <div class="text-slate-900 mala-font-mid-bold">
                                        ฐาน {{ number_format((float) ($payroll['base_salary'] ?? 0)) }} บ. / วันละ {{ number_format((float) ($wageKpi['daily_wage'] ?? 0)) }} บ.
                                    </div>
                                    <div class="text-[11px] text-slate-500 mala-font-thin mt-0.5">
                                        OT {{ number_format((float) ($payroll['ot_rate'] ?? $wageKpi['regular_ot_rate'] ?? 0)) }} บ./ชม. · เบี้ยเลี้ยง {{ number_format((float) ($payroll['allowance'] ?? 0)) }} บ.
                                    </div>
                                </div>
                                @endif

                                <div class="rounded-xl bg-slate-50 p-3">
                                    <div class="text-slate-500 mala-font-bold mb-1">ประวัติเข้างานที่โคลนติดมา</div>
                                    <div class="text-slate-900 mala-font-mid-bold">{{ $attDays->count() }} วัน</div>
                                    <div class="text-[11px] text-slate-500 mala-font-thin mt-0.5">
                                        @if($attDays->count() > 0)
                                            ล่าสุดวันที่ {{ $attDays->first()['date_key'] ?? '-' }}
                                        @else
                                            เริ่มประวัติเข้างานใหม่ตั้งแต่ศูนย์
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="py-8 text-center text-xs text-slate-400 mala-font-thin">ยังไม่มีข้อมูลพนักงานในร้านนี้</div>
                    @endforelse
                </div>
            </div>
        </section>

        {{-- Tab 4: History & Sync Isolation --}}
        <section id="ws-panel-history" class="ws-panel hidden grid grid-cols-1 md:grid-cols-2 gap-5">
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-2.5 text-xs">
                <h3 class="text-base text-slate-900 mala-font-max-bold">ประวัติเก่าที่คัดลอกเข้าร้านนี้</h3>
                <div class="flex justify-between py-2 border-b border-slate-100"><span class="text-slate-600 mala-font-bold">ออเดอร์ / บิลย้อนหลัง</span><span class="mala-font-max-bold">{{ count($ordersList) }} รายการ</span></div>
                <div class="flex justify-between py-2 border-b border-slate-100"><span class="text-slate-600 mala-font-bold">รายการรายรับ-รายจ่ายย้อนหลัง</span><span class="mala-font-max-bold">{{ count($expensesList) }} รายการ</span></div>
                <div class="flex justify-between py-2 border-b border-slate-100"><span class="text-slate-600 mala-font-bold">ใบเสร็จ / รับของย้อนหลัง</span><span class="mala-font-max-bold">{{ count($receiptsList) }} รายการ</span></div>
                <div class="flex justify-between py-2"><span class="text-slate-600 mala-font-bold">ห้องแชท Omnichannel ย้อนหลัง</span><span class="mala-font-max-bold">{{ count($conversationsList) }} ห้อง</span></div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-2.5 text-xs">
                <h3 class="text-base text-slate-900 mala-font-max-bold">การตั้งค่าการซิงค์ & Credential Isolation</h3>
                <p class="text-slate-500 mala-font-thin">แต่ละร้านใช้รหัส Sync แยกอิสระ และจะไม่ดึง Token/Webhook/PromptPay QR จากร้านอื่นเว้นแต่ผู้สร้างติ๊กเลือกเอง</p>
                <div class="rounded-xl bg-slate-50 border border-slate-200 p-3 space-y-1">
                    <div class="text-slate-700 mala-font-bold">จำนวนคีย์ Sync Credentials ที่ถูกคัดลอก: <span class="mala-font-max-bold">{{ count($syncSettings) }}</span></div>
                    <div class="text-slate-500 mala-font-thin">Sync Key เฉพาะร้าน: <span class="font-mono text-slate-800">{{ $store->sync_isolation_key }}</span></div>
                </div>
            </div>
        </section>
    </main>

<script>
function switchWsTab(tab) {
    document.querySelectorAll('.ws-panel').forEach(p => p.classList.add('hidden'));
    document.getElementById('ws-panel-' + tab)?.classList.remove('hidden');

    document.querySelectorAll('.ws-tab').forEach(b => {
        const active = b.dataset.tab === tab;
        b.className = active
            ? 'ws-tab px-4 py-2 rounded-xl text-xs sm:text-sm mala-font-mid-bold bg-slate-900 text-white cursor-pointer'
            : 'ws-tab px-4 py-2 rounded-xl text-xs sm:text-sm mala-font-bold text-slate-600 hover:bg-slate-100 cursor-pointer';
    });
}
</script>
</body>
</html>
