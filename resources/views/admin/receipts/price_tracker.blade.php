@extends('layouts.app', ['title' => 'ระบบตรวจจับราคาขึ้น-ลง & ร้านค้าอ้างอิง - หม่าล่าสตรีท'])

@section('content')
@php
    // Helper to format latest purchase price: If whole number (no fraction / .00), cut .00 off.
    // If it has decimals (e.g. .02, .030, .80), display the decimals.
    $formatLatestPrice = function ($price) {
        $num = (float) $price;
        if (fmod($num, 1.0) == 0.0) {
            return number_format($num, 0);
        }
        $str = (string) $price;
        $parts = explode('.', $str);
        $dec = isset($parts[1]) ? strlen($parts[1]) : 2;
        $dec = min(max(2, $dec), 4);
        return number_format($num, $dec);
    };

    $validCategorySlugs = $categories->pluck('slug')->all();
    $categoryNamesBySlug = $categories->pluck('name', 'slug')->all();

    // Helper to resolve accurate 1:1 ingredient photo + authoritative category slug for every RawMaterial
    // Matches ReceiptController::resolveEffectiveCategorySlug so Edit Modal (#edit-mat-category) and Category Filter Pills (#category-pills-bar) are 100% synced!
    $resolveMaterialMeta = function (\App\Models\RawMaterial $mat) use ($validCategorySlugs, $categoryNamesBySlug) {
        $name = $mat->name ?? '';
        $catSlug = $mat->resolved_category_slug
            ?? \App\Http\Controllers\ReceiptController::resolveEffectiveCategorySlug($mat, $validCategorySlugs);

        if (!empty($mat->image_url)) {
            $path = preg_replace('#^https?://(?:localhost|127\.0\.0\.1)(?::\d+)?/#', '/', $mat->image_url);
            $img = str_starts_with($path, 'http') ? $path : '/' . ltrim($path, '/');
        } elseif (str_contains($name, 'เอ็นไก่') || str_contains($name, 'ไก่ห่อ') || str_contains($name, 'ไก่ย่าง') || str_contains($name, 'เทอร์โบ')) {
            $img = '/assets/ingredients/chicken-tendon.png';
        } elseif (str_contains($name, 'ไส้กรอก') || str_contains($name, 'โบโลน่า') || str_contains($name, 'ค็อกเทล') || str_contains($name, 'ไก่ยอ')) {
            $img = '/assets/ingredients/sausage-smoked.png';
        } elseif (str_contains($name, 'ลูกชิ้น') || str_contains($name, 'ปูอัด') || str_contains($name, 'ปูไลน์') || str_contains($name, 'ทูนิมิ') || str_contains($name, 'เกี๊ยว')) {
            $img = '/assets/ingredients/fishball-phuket.png';
        } elseif (str_contains($name, 'หมู') || str_contains($name, 'สามชั้น') || str_contains($name, 'สันใน') || str_contains($name, 'เบาว์ราช')) {
            $img = '/assets/ingredients/pork-belly-sliced.png';
        } elseif (str_contains($name, 'เนื้อ') || str_contains($name, 'โคขุน')) {
            $img = '/assets/ingredients/beef-ribeye-sliced.png';
        } elseif (str_contains($name, 'เต้าหู้') || str_contains($name, 'ฟองเต้าหู้') || str_contains($name, 'ไข่')) {
            $img = '/assets/ingredients/tofu-fried-roll.png';
        } elseif (str_contains($name, 'เห็ด')) {
            $img = '/assets/ingredients/mushroom-fresh.png';
        } elseif (str_contains($name, 'ผัก')) {
            $img = '/assets/ingredients/vegetable-greens.png';
        } else {
            $catImgMap = [
                'beef' => '/assets/ingredients/beef-ribeye-sliced.png',
                'pork-chicken' => '/assets/ingredients/pork-belly-sliced.png',
                'meatball-sausage' => '/assets/ingredients/fishball-phuket.png',
                'vegetables' => '/assets/ingredients/vegetable-greens.png',
                'tofu-noodles' => '/assets/ingredients/tofu-fried-roll.png',
                'snacks' => '/assets/categories/snacks.png',
                'beverages' => '/assets/categories/drinks.png',
            ];
            $img = $catImgMap[$catSlug] ?? '/assets/ingredients/fishball-phuket.png';
        }

        return [
            'cat_slugs' => array_values(array_filter([$catSlug])),
            'primary_cat' => $catSlug,
            'primary_cat_name' => $categoryNamesBySlug[$catSlug] ?? null,
            'image_url' => $img,
        ];
    };

    $categoryIconMap = [
        'beef' => '/assets/categories/beef.png',
        'pork-chicken' => '/assets/categories/pork-chicken.png',
        'meatball-sausage' => '/assets/categories/meatballs.png',
        'vegetables' => '/assets/categories/vegetables.png',
        'tofu-noodles' => '/assets/categories/tofu.png',
        'snacks' => '/assets/categories/snacks.png',
        'beverages' => '/assets/categories/drinks.png',
    ];

    $presetIngredientImages = [
        ['label' => 'เอ็นไก่ / หมูพันเห็ด', 'url' => '/assets/ingredients/chicken-tendon.png'],
        ['label' => 'ไส้กรอก / ลูกชิ้นย่าง', 'url' => '/assets/ingredients/sausage-smoked.png'],
        ['label' => 'ลูกชิ้นปลาภูเก็ต', 'url' => '/assets/ingredients/fishball-phuket.png'],
        ['label' => 'หมูสามชั้นสไลซ์', 'url' => '/assets/ingredients/pork-belly-sliced.png'],
        ['label' => 'เนื้อใบพายโคขุน', 'url' => '/assets/ingredients/beef-ribeye-sliced.png'],
        ['label' => 'ฟองเต้าหู้ / เต้าหู้', 'url' => '/assets/ingredients/tofu-fried-roll.png'],
        ['label' => 'เห็ดสด', 'url' => '/assets/ingredients/mushroom-fresh.png'],
        ['label' => 'ผักกาด / ผักสด', 'url' => '/assets/ingredients/vegetable-greens.png'],
    ];

    try {
        if (\Illuminate\Support\Facades\Schema::hasTable('uploaded_media')) {
            $cloudCustomMedia = \App\Models\UploadedMedia::where('media_key', 'like', 'ingredients/%')
                ->latest('id')
                ->take(12)
                ->get(['media_key']);
            foreach ($cloudCustomMedia as $cm) {
                $presetIngredientImages[] = [
                    'label' => 'ภาพที่อัปโหลดบน Cloud',
                    'url' => '/media/' . ltrim($cm->media_key, '/'),
                ];
            }
        }
    } catch (\Throwable $e) {}

    $heroImage = !empty($heroSettings['hero_image'])
        ? (preg_replace('#^https?://(?:localhost|127\.0\.0\.1)(?::\d+)?/#', '/', $heroSettings['hero_image']))
        : '/assets/ingredients/hero-price-art-left.png';
    if (!str_starts_with($heroImage, 'http') && !str_starts_with($heroImage, '/')) {
        $heroImage = '/' . $heroImage;
    }
    $heroTitle = $heroSettings['hero_title'] ?? 'ระบบตรวจจับราคาขึ้น-ลง & ร้านค้าอ้างอิง';
    $heroSubtitle = $heroSettings['hero_subtitle'] ?? 'ติดตามความผันผวนของราคาวัตถุดิบสำคัญได้ ไม่ว่าจะขึ้นหรือลง เช่น เอ็นไก่, เนื้อวัว, ผักสด ฯลฯ เพื่อเลือกซื้อร้านที่ถูกที่สุด';
@endphp

<style>
    /* Sticky Category & Filter Bar locked beneath the top navbar */
    #price-sticky-bar {
        position: sticky;
        top: var(--app-header-h, 76px);
        z-index: 30;
        background: rgba(248, 249, 251, 0.96);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
        transition: box-shadow 0.2s ease, border-color 0.2s ease;
    }
    #price-sticky-bar.is-pinned {
        box-shadow: 0 10px 24px -12px rgba(15, 23, 42, 0.14);
        border-bottom: 1px solid rgba(226, 232, 240, 0.95);
    }

    /* Compact 2-level scaling for all tab content panes & modals while locking exact layout */
    .pt-tab-compact-2,
    #pt-tab-tracker-pane,
    #pt-tab-ledger-pane {
        zoom: 0.84;
    }
    .pt-tab-compact-2 .pt-wide-container,
    #pt-tab-tracker-pane .pt-wide-container,
    #pt-tab-ledger-pane {
        max-width: calc(1440px / 0.84) !important;
    }
    #pt-tab-tracker-pane #price-sticky-bar {
        top: calc(var(--app-header-h, 76px) / 0.84);
    }
    .pt-modal-compact-2 {
        zoom: 0.84;
        max-height: calc(90vh / 0.84);
    }

    /* Hide scrollbar for category pills */
    .no-scrollbar::-webkit-scrollbar {
        display: none;
    }
    .no-scrollbar {
        -ms-overflow-style: none;
        scrollbar-width: none;
    }

    /* Soft Ambient Glow matching Loyalty Banner in Image 2 */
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

    /* Edit Mode visibility for 3-line (☰) buttons on cards & hero banner */
    .edit-mode-trigger {
        display: none;
    }
    .mat-card:hover .edit-mode-trigger,
    body.price-edit-mode-active .edit-mode-trigger {
        display: inline-flex;
        animation: popInEditBtn 0.18s cubic-bezier(0.16, 1, 0.3, 1);
    }
    body.price-edit-mode-active .mat-card {
        border-color: rgba(229, 9, 20, 0.38);
        box-shadow: 0 4px 16px -4px rgba(229, 9, 20, 0.10);
    }
    body.price-edit-mode-active #hero-cover-container {
        outline: 2px dashed rgba(255, 255, 255, 0.75);
        outline-offset: 3px;
    }

    @keyframes popInEditBtn {
        from {
            opacity: 0;
            transform: scale(0.82);
        }
        to {
            opacity: 1;
            transform: scale(1);
        }
    }

    /* Multi-Select Delete Mode Styling */
    .delete-checkbox-wrapper {
        display: none;
    }
    body.price-delete-mode-active .delete-checkbox-wrapper {
        display: block !important;
        animation: popInEditBtn 0.16s ease-out;
    }
    body.price-delete-mode-active .mat-card {
        cursor: pointer;
        user-select: none;
    }
    body.price-delete-mode-active .mat-card.is-selected-for-delete {
        border-color: #E50914 !important;
        background-color: #FFF5F5 !important;
        box-shadow: 0 4px 16px -2px rgba(229, 9, 20, 0.22) !important;
        transform: translateY(-1px);
    }

    /* Responsive 3 / 4 / 5 Items-Per-Row Layout Modes on BOTH #materials-grid & #trust-store-menu-grid */
    #materials-grid .mat-avail-badge,
    #materials-grid [data-role="status-badge"] > span,
    #trust-store-menu-grid [data-role="menu-avail-badge"],
    #trust-store-menu-grid [data-role="menu-cat-badge"] {
        white-space: nowrap;
    }
    #materials-grid .mat-card,
    #trust-store-menu-grid .trust-menu-card {
        min-width: 0;
        overflow: hidden;
    }

    @media (min-width: 768px) {
        #materials-grid.grid-cols-3-mode,
        #trust-store-menu-grid.grid-cols-3-mode {
            grid-template-columns: repeat(3, minmax(0, 1fr)) !important;
            gap: 14px !important;
        }
        #trust-store-menu-grid.grid-cols-3-mode [data-role="menu-option-chips"] {
            flex-wrap: nowrap !important;
            overflow: hidden !important;
        }
        #trust-store-menu-grid.grid-cols-3-mode [data-role="menu-option-chips"] > span,
        #materials-grid.grid-cols-3-mode .mat-unit-row {
            white-space: nowrap;
        }
        #trust-store-menu-grid.grid-cols-3-mode [data-role="menu-option-chips"] > span {
            flex-shrink: 0;
        }

        /* 4 Columns Per Row */
        #materials-grid.grid-cols-4-mode,
        #trust-store-menu-grid.grid-cols-4-mode {
            grid-template-columns: repeat(4, minmax(0, 1fr)) !important;
            gap: 12px !important;
        }
        #materials-grid.grid-cols-4-mode .mat-card,
        #trust-store-menu-grid.grid-cols-4-mode .trust-menu-card {
            padding: 10px 11px !important;
            gap: 9px !important;
            border-radius: 16px !important;
        }
        #materials-grid.grid-cols-4-mode .mat-thumb,
        #trust-store-menu-grid.grid-cols-4-mode .trust-menu-thumb {
            width: 74px !important;
            height: 74px !important;
            border-radius: 12px !important;
        }
        #materials-grid.grid-cols-4-mode .mat-title,
        #trust-store-menu-grid.grid-cols-4-mode [data-role="menu-name"] {
            font-size: 13.5px !important;
            line-height: 1.25 !important;
        }
        #materials-grid.grid-cols-4-mode .mat-unit-row {
            font-size: 10.5px !important;
            flex-wrap: nowrap !important;
            overflow: hidden !important;
        }
        #materials-grid.grid-cols-4-mode [data-role="status-badge"] {
            gap: 3px !important;
        }
        #materials-grid.grid-cols-4-mode [data-role="status-badge"] > span,
        #trust-store-menu-grid.grid-cols-4-mode [data-role="menu-cat-badge"],
        #trust-store-menu-grid.grid-cols-4-mode [data-role="menu-avail-badge"] {
            font-size: 9.5px !important;
            padding: 1.5px 6px !important;
        }
        #materials-grid.grid-cols-4-mode .mat-price-box {
            padding: 5px 8px !important;
            margin: 5px 0 !important;
            gap: 6px !important;
            border-radius: 10px !important;
        }
        #materials-grid.grid-cols-4-mode .mat-price-val,
        #trust-store-menu-grid.grid-cols-4-mode [data-role="menu-price"] {
            font-size: 13px !important;
        }
        #materials-grid.grid-cols-4-mode [data-role="latest-unit-suffix"],
        #materials-grid.grid-cols-4-mode [data-role="yield-suffix"] {
            font-size: 9.5px !important;
        }
        #materials-grid.grid-cols-4-mode .mat-history-block {
            font-size: 10.5px !important;
            line-height: 1.3 !important;
        }
        #materials-grid.grid-cols-4-mode .mat-chevron-btn {
            width: 24px !important;
            height: 24px !important;
        }
        #trust-store-menu-grid.grid-cols-4-mode .trust-menu-edit-btn {
            width: 26px !important;
            height: 26px !important;
        }
        #trust-store-menu-grid.grid-cols-4-mode [data-role="menu-option-chips"] {
            flex-wrap: nowrap !important;
            overflow: hidden !important;
        }
        #trust-store-menu-grid.grid-cols-4-mode [data-role="menu-option-chips"] > span {
            font-size: 9px !important;
            padding: 1px 5px !important;
            white-space: nowrap !important;
            flex-shrink: 0 !important;
        }
        #trust-store-menu-grid.grid-cols-4-mode .trust-menu-linked-cost {
            display: none !important;
        }
        #trust-store-menu-grid.grid-cols-4-mode .trust-menu-footer {
            white-space: nowrap !important;
            font-size: 10.5px !important;
        }

        /* 5 Columns Per Row (Crisp Anti-Scatter Stacked Metadata Row + Full-Width Title) */
        #materials-grid.grid-cols-5-mode,
        #trust-store-menu-grid.grid-cols-5-mode {
            grid-template-columns: repeat(5, minmax(0, 1fr)) !important;
            gap: 10px !important;
        }
        #materials-grid.grid-cols-5-mode .mat-card,
        #trust-store-menu-grid.grid-cols-5-mode .trust-menu-card {
            position: relative !important;
            padding: 9px 10px !important;
            gap: 8px !important;
            border-radius: 14px !important;
            align-items: flex-start !important;
        }
        #materials-grid.grid-cols-5-mode .mat-thumb,
        #trust-store-menu-grid.grid-cols-5-mode .trust-menu-thumb {
            width: 54px !important;
            height: 54px !important;
            border-radius: 11px !important;
        }
        #materials-grid.grid-cols-5-mode .mat-action-col {
            position: absolute !important;
            top: 8px !important;
            right: 8px !important;
            flex-direction: row !important;
            gap: 4px !important;
            z-index: 10;
        }
        #materials-grid.grid-cols-5-mode .mat-chevron-btn {
            width: 22px !important;
            height: 22px !important;
        }
        #materials-grid.grid-cols-5-mode .mat-chevron-btn svg {
            width: 12px !important;
            height: 12px !important;
        }
        #materials-grid.grid-cols-5-mode .mat-top-row {
            flex-direction: column !important;
            align-items: stretch !important;
            gap: 3px !important;
            padding-right: 26px !important;
        }
        #materials-grid.grid-cols-5-mode .mat-title,
        #trust-store-menu-grid.grid-cols-5-mode [data-role="menu-name"] {
            font-size: 12.5px !important;
            line-height: 1.25 !important;
        }
        #materials-grid.grid-cols-5-mode .mat-unit-row {
            font-size: 10px !important;
            flex-wrap: nowrap !important;
            overflow: hidden !important;
        }
        #materials-grid.grid-cols-5-mode [data-role="status-badge"] {
            flex-direction: row !important;
            flex-wrap: nowrap !important;
            align-items: center !important;
            justify-content: flex-start !important;
            gap: 4px !important;
            overflow: hidden !important;
        }
        #materials-grid.grid-cols-5-mode [data-role="status-badge"] > span,
        #trust-store-menu-grid.grid-cols-5-mode [data-role="menu-cat-badge"],
        #trust-store-menu-grid.grid-cols-5-mode [data-role="menu-avail-badge"] {
            font-size: 9px !important;
            padding: 1.5px 5.5px !important;
            line-height: 1.2 !important;
        }
        #materials-grid.grid-cols-5-mode .mat-price-box {
            padding: 4px 7px !important;
            margin: 5px 0 !important;
            gap: 5px !important;
            border-radius: 9px !important;
        }
        #materials-grid.grid-cols-5-mode .mat-price-box > div:nth-child(2) {
            padding-left: 6px !important;
        }
        #materials-grid.grid-cols-5-mode .mat-price-label {
            font-size: 9px !important;
        }
        #materials-grid.grid-cols-5-mode .mat-price-val {
            font-size: 12px !important;
        }
        #trust-store-menu-grid.grid-cols-5-mode [data-role="menu-price"] {
            font-size: 12.5px !important;
            margin-left: 0 !important;
        }
        #materials-grid.grid-cols-5-mode [data-role="latest-unit-suffix"],
        #materials-grid.grid-cols-5-mode [data-role="yield-suffix"] {
            font-size: 8.5px !important;
        }
        #materials-grid.grid-cols-5-mode .mat-history-block {
            font-size: 9.5px !important;
            line-height: 1.3 !important;
        }
        #materials-grid.grid-cols-5-mode [data-role="vendor-label"],
        #materials-grid.grid-cols-5-mode [data-role="history-label"],
        #materials-grid.grid-cols-5-mode .mat-invoice-inline {
            display: none !important;
        }
        #trust-store-menu-grid.grid-cols-5-mode .trust-menu-header {
            display: grid !important;
            grid-template-columns: minmax(0, 1fr) auto !important;
            align-items: center !important;
            column-gap: 4px !important;
            row-gap: 3px !important;
            padding-right: 26px !important;
        }
        #trust-store-menu-grid.grid-cols-5-mode .trust-menu-title-col,
        #trust-store-menu-grid.grid-cols-5-mode .trust-menu-actions {
            display: contents !important;
        }
        #trust-store-menu-grid.grid-cols-5-mode [data-role="menu-name"] {
            grid-column: 1 / -1 !important;
            grid-row: 1 !important;
        }
        #trust-store-menu-grid.grid-cols-5-mode [data-role="menu-cat-badge"] {
            grid-column: 1 !important;
            grid-row: 2 !important;
            margin-top: 0 !important;
            justify-self: start !important;
            max-width: 100% !important;
            overflow: hidden !important;
            text-overflow: ellipsis !important;
        }
        #trust-store-menu-grid.grid-cols-5-mode [data-role="menu-avail-badge"] {
            grid-column: 2 !important;
            grid-row: 2 !important;
            justify-self: end !important;
        }
        #trust-store-menu-grid.grid-cols-5-mode .trust-menu-edit-btn {
            position: absolute !important;
            top: 8px !important;
            right: 8px !important;
            width: 22px !important;
            height: 22px !important;
        }
        #trust-store-menu-grid.grid-cols-5-mode .trust-menu-edit-btn svg {
            width: 12px !important;
            height: 12px !important;
        }
        #trust-store-menu-grid.grid-cols-5-mode [data-role="menu-option-chips"] {
            flex-wrap: nowrap !important;
            overflow: hidden !important;
        }
        #trust-store-menu-grid.grid-cols-5-mode [data-role="menu-option-chips"] > span {
            font-size: 8.5px !important;
            padding: 1px 4.5px !important;
            white-space: nowrap !important;
            flex-shrink: 0 !important;
        }
        #trust-store-menu-grid.grid-cols-5-mode .trust-menu-footer {
            white-space: nowrap !important;
            font-size: 10px !important;
            padding-top: 4px !important;
        }
        #trust-store-menu-grid.grid-cols-5-mode .trust-menu-price-label,
        #trust-store-menu-grid.grid-cols-5-mode .trust-menu-linked-cost {
            display: none !important;
        }
    }
</style>

<div id="price-tracker-page-shell" class="min-h-screen bg-[#F8F9FB] pb-12">
    @php
        $requestedTab = request()->query('tab');
        $initialWorkspaceTab = in_array($requestedTab, ['tracker', 'receipts', 'inventory', 'ledger'], true)
            ? $requestedTab
            : (request()->filled('page') ? 'ledger' : 'tracker');
    @endphp
    <!-- 1. PRICE MONITORING ACTION BAR PANEL (Single Row 5 Compact Buttons) -->
    <section id="pt-header-section" class="w-full pt-2 pb-1">
        <div class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8">
            <div class="relative w-full bg-white rounded-[16px] px-2.5 py-2 sm:px-3.5 sm:py-2.5 shadow-sm border border-slate-200/90">
                @php
                    $ptBaseBtnCls = 'pt-ws-tab-btn w-full min-h-[36px] py-1 sm:py-1.5 px-2.5 xl:px-3 rounded-[12px] border text-[13.5px] xl:text-[15px] font-extrabold flex items-center justify-center gap-1.5 transition-all active:scale-[0.99] cursor-pointer select-none whitespace-nowrap';
                    $ptActiveTabCls = $ptBaseBtnCls . ' bg-[#E50914] hover:bg-[#C8102E] text-white border-[#E50914] shadow-md shadow-[#E50914]/25';
                    $ptInactiveTabCls = $ptBaseBtnCls . ' bg-slate-100 hover:bg-rose-50 text-[#2E3440] hover:text-[#E50914] border-slate-200/80 shadow-xs';
                @endphp

                <!-- All 5 Buttons in One Single Row (Button height compact 2 levels, Text 1 level larger) -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-1.5 xl:gap-2 w-full">
                    <!-- 1. จัดการต้นทุนและสต๊อก (ซ้ายสุด) -->
                    <button
                        type="button"
                        id="pt-tab-btn-tracker"
                        onclick="switchPriceTrackerWorkspaceTab('tracker', false)"
                        class="{{ $initialWorkspaceTab === 'tracker' ? $ptActiveTabCls : $ptInactiveTabCls }}"
                    >
                        <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="22 7 13.5 15.5 8.5 10.5 2 17"></polyline>
                            <polyline points="16 7 22 7 22 13"></polyline>
                        </svg>
                        <span>จัดการต้นทุนและสต๊อก</span>
                    </button>

                    <!-- 2. แสกนใบเสร็จเพิ่ม -->
                    <button
                        type="button"
                        id="pt-tab-btn-receipts"
                        onclick="switchPriceTrackerWorkspaceTab('receipts', false)"
                        class="{{ $initialWorkspaceTab === 'receipts' ? $ptActiveTabCls : $ptInactiveTabCls }}"
                    >
                        <svg class="w-3.5 h-3.5 shrink-0 stroke-current" fill="none" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                        <span>แสกนใบเสร็จเพิ่ม</span>
                    </button>

                    <!-- 3. สต็อกไม้คงเหลือ -->
                    <button
                        type="button"
                        id="pt-tab-btn-inventory"
                        onclick="switchPriceTrackerWorkspaceTab('inventory', false)"
                        class="{{ $initialWorkspaceTab === 'inventory' ? $ptActiveTabCls : $ptInactiveTabCls }}"
                    >
                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                        </svg>
                        <span>สต็อกไม้คงเหลือ</span>
                    </button>

                    <!-- 4. ตารางประวัติทั้งหมด -->
                    <button
                        type="button"
                        id="pt-tab-btn-ledger"
                        onclick="switchPriceTrackerWorkspaceTab('ledger', false)"
                        class="{{ $initialWorkspaceTab === 'ledger' ? $ptActiveTabCls : $ptInactiveTabCls }}"
                    >
                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        <span>ตารางประวัติทั้งหมด</span>
                        <span id="pt-ledger-count-badge" class="px-1.5 xl:px-2 py-0.5 rounded-full bg-white text-[#E50914] font-bold text-[11px] xl:text-[12px] shadow-2xs shrink-0">{{ $priceHistories->total() }}</span>
                    </button>

                    <!-- 5. เพิ่มรายการ -->
                    <button
                        type="button"
                        id="pt-btn-create-material"
                        onclick="openCreateMaterialModal()"
                        class="w-full min-h-[36px] py-1 sm:py-1.5 px-2.5 xl:px-3 rounded-[12px] bg-gradient-to-r from-slate-100 via-[#FFFBEB] to-[#FFEDD5] border border-white text-amber-950 text-[13.5px] xl:text-[15px] font-extrabold flex items-center justify-center gap-1.5 shadow-xs transition-all animate-soft-glow cursor-pointer active:scale-[0.99] select-none hover:brightness-105 whitespace-nowrap"
                        title="เพิ่มรายการวัตถุดิบและข้อมูลสต็อกใหม่"
                    >
                        <span class="w-5 h-5 rounded-md bg-white border border-slate-100 shadow-xs flex items-center justify-center shrink-0">
                            <svg class="w-3.5 h-3.5 text-[#D90012]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M12 5v14M5 12h14"/>
                            </svg>
                        </span>
                        <span class="tracking-wide text-amber-950 font-extrabold">เพิ่มรายการ</span>
                    </button>
                </div>
            </div>
        </div>
    </section>

    <div id="pt-tab-tracker-pane" class="{{ $initialWorkspaceTab === 'tracker' ? '' : 'hidden' }}">
    <!-- 2. STICKY HORIZONTAL GROUP PILLS + CATEGORY PILLS + SECTION HEADER & CONTROLS BAR -->
    <div id="price-sticky-bar" class="w-full py-3">
        <div class="pt-wide-container max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8 space-y-2.5">
            @php
                $isTrustStoreView = !empty($isTrustStore);
                $storeProductsList = $storeProducts ?? collect();
                if ($isTrustStoreView) {
                    $trustMaterialsCount = 0;
                    $trustPackagingCount = 0;
                    foreach ($rawMaterials as $rmItem) {
                        $gKey = $rmItem->resolved_material_group ?? \App\Http\Controllers\ReceiptController::resolveMaterialGroup($rmItem);
                        if ($gKey === 'containers') {
                            $trustPackagingCount++;
                        } else {
                            $trustMaterialsCount++;
                        }
                    }
                    $materialGroupDefs = [
                        ['key' => 'store_menu', 'label' => '1. เมนูในร้าน', 'icon' => 'menu'],
                        ['key' => 'all_materials', 'label' => '2. วัตถุดิบรวม', 'icon' => 'materials'],
                        ['key' => 'packaging', 'label' => '3. บรรจุภัณฑ์', 'icon' => 'packaging'],
                    ];
                    $materialGroupCounts = [
                        'store_menu' => $storeProductsList->count(),
                        'all_materials' => $trustMaterialsCount,
                        'packaging' => $trustPackagingCount,
                    ];
                } else {
                    $materialGroupDefs = [
                        ['key' => 'ingredients', 'label' => '1. วัตถุดิบ'],
                        ['key' => 'homemade', 'label' => '2. วัตถุดิบโฮมเมท'],
                        ['key' => 'meatballs', 'label' => '3. ลูกชิ้น'],
                        ['key' => 'containers', 'label' => '4. พาชนะและทั่วไป'],
                    ];
                    $materialGroupCounts = [
                        'ingredients' => 0,
                        'homemade' => 0,
                        'meatballs' => 0,
                        'containers' => 0,
                    ];
                    foreach ($rawMaterials as $rmItem) {
                        $gKey = $rmItem->resolved_material_group ?? \App\Http\Controllers\ReceiptController::resolveMaterialGroup($rmItem);
                        if (isset($materialGroupCounts[$gKey])) {
                            $materialGroupCounts[$gKey]++;
                        }
                    }
                }
            @endphp

            <!-- Row 0: Material Group Filter Bar -->
            <div class="flex items-center gap-2 overflow-x-auto no-scrollbar pb-0.5" id="material-group-pills-bar">
                @foreach($materialGroupDefs as $grp)
                    <button
                        type="button"
                        data-group="{{ $grp['key'] }}"
                        onclick="filterMaterialsByGroup('{{ $grp['key'] }}')"
                        title="กรองตามกลุ่ม: {{ $grp['label'] }} (คลิกอีกครั้งเพื่อแสดงทั้งหมด)"
                        class="group-pill-btn shrink-0 whitespace-nowrap {{ $isTrustStoreView ? 'h-[44px] px-4 rounded-[14px]' : 'h-[40px] px-4 rounded-[13px]' }} bg-white hover:bg-rose-50/70 text-[#1F2430] hover:text-[#E50914] border border-slate-200/90 shadow-2xs flex items-center gap-2.5 transition-all cursor-pointer"
                    >
                        @if($isTrustStoreView)
                            <span data-role="group-icon" class="w-7 h-7 rounded-lg bg-slate-900 text-white flex items-center justify-center shrink-0 transition-colors shadow-2xs">
                                @if(($grp['icon'] ?? '') === 'menu')
                                    {{-- Prominent Monochrome Menu / Storebook Icon --}}
                                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20" />
                                        <path d="M8 7h8M8 11h6" />
                                    </svg>
                                @elseif(($grp['icon'] ?? '') === 'packaging')
                                    {{-- Prominent Monochrome Packaging Box Icon --}}
                                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z" />
                                        <path d="m3.3 7 8.7 5 8.7-5" />
                                        <path d="M12 22V12" />
                                    </svg>
                                @else
                                    {{-- Prominent Monochrome Unified Raw Materials Stack Icon --}}
                                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M12 2L2 7l10 5 10-5-10-5z" />
                                        <path d="M2 17l10 5 10-5" />
                                        <path d="M2 12l10 5 10-5" />
                                    </svg>
                                @endif
                            </span>
                        @endif
                        <span class="text-[13.5px] font-bold tracking-tight whitespace-nowrap">{{ $grp['label'] }}</span>
                        <span
                            data-role="group-count"
                            class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 font-bold text-[11px] shrink-0 transition-colors"
                        >{{ $materialGroupCounts[$grp['key']] ?? 0 }}</span>
                    </button>
                @endforeach
            </div>

            <!-- Row A: Horizontal Category Pills -->
            <div class="flex items-center gap-2.5 overflow-x-auto no-scrollbar pb-0.5" id="category-pills-bar">
                <!-- Active Pill: ทั้งหมด -->
                <button
                    type="button"
                    data-cat="all"
                    onclick="filterMaterialsByCategory('all')"
                    class="cat-pill-btn active-cat shrink-0 whitespace-nowrap h-[44px] px-4 rounded-[14px] bg-[#E50914] text-white border border-[#E50914] shadow-sm flex items-center gap-2.5 transition-all cursor-pointer"
                >
                    <span class="w-6 h-6 rounded-lg bg-white/15 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4 text-white" viewBox="0 0 20 20" fill="currentColor">
                            <circle cx="5.5" cy="5.5" r="2.3"></circle>
                            <circle cx="14.5" cy="5.5" r="2.3"></circle>
                            <circle cx="5.5" cy="14.5" r="2.3"></circle>
                            <circle cx="14.5" cy="14.5" r="2.3"></circle>
                        </svg>
                    </span>
                    <span class="text-[13.5px] font-semibold tracking-tight whitespace-nowrap">ทั้งหมด</span>
                </button>

                @foreach($categories as $cat)
                    @php
                        $catImg = !empty($cat->icon) && !in_array($cat->icon, ['🥩', '🍗', '🍢', '🥬', '🍥', '🥤', '🍟'])
                            ? (str_starts_with($cat->icon, 'http') ? $cat->icon : asset($cat->icon))
                            : ($categoryIconMap[$cat->slug] ?? asset('assets/categories/all.png'));
                    @endphp
                    <button
                        type="button"
                        data-cat="{{ $cat->slug }}"
                        data-active="{{ $cat->is_active ? '1' : '0' }}"
                        data-cat-name="{{ $cat->name }}"
                        onclick="filterMaterialsByCategory('{{ $cat->slug }}')"
                        class="cat-pill-btn shrink-0 whitespace-nowrap h-[44px] px-4 rounded-[14px] bg-white hover:bg-rose-50/50 text-[#1F2430] border border-slate-200/90 shadow-2xs flex items-center gap-2.5 transition-all cursor-pointer"
                    >
                        <img
                            src="{{ $catImg }}"
                            alt="{{ $cat->name }}"
                            class="w-7 h-7 rounded-full object-cover shrink-0 border border-slate-100"
                            onerror="this.onerror=null;this.src='{{ asset('assets/menu/food-fallback.svg') }}';"
                        >
                        <span class="text-[13.5px] font-semibold tracking-tight whitespace-nowrap">{{ $cat->name }}</span>
                        @if(!$cat->is_active)
                            <span class="w-2 h-2 rounded-full bg-amber-400 shrink-0" title="ยังไม่อนุมัติแสดงผล"></span>
                        @endif
                    </button>
                @endforeach

                <!-- Add New Category Blank Pill with '+' Button (แถบเปล่ามี + ข้างในสำหรับสร้างแถบเพิ่ม) -->
                <button
                    type="button"
                    onclick="openCreateCategoryModal()"
                    class="shrink-0 whitespace-nowrap h-[44px] px-3.5 rounded-[14px] border-2 border-dashed border-slate-300 hover:border-[#E50914] bg-white/90 hover:bg-rose-50/60 text-slate-400 hover:text-[#E50914] shadow-2xs flex items-center gap-2 transition-all cursor-pointer group"
                    title="สร้างแถบหมวดหมู่เพิ่ม"
                >
                    <span class="w-6 h-6 rounded-lg bg-slate-100 group-hover:bg-[#E50914]/10 flex items-center justify-center transition-colors shrink-0">
                        <svg class="w-4 h-4 text-slate-500 group-hover:text-[#E50914] transition-colors" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/>
                        </svg>
                    </span>
                    <span class="text-[13px] font-semibold text-slate-500 group-hover:text-[#E50914] transition-colors whitespace-nowrap">เพิ่มหมวดหมู่</span>
                </button>
            </div>

            <!-- Row B: Section Title ("▍ รายการวัตถุดิบทั้งหมด") + Right Controls Bar (Search + [3 | 4] + Sort Dropdown + [Today/All] + [☰] Master Edit Toggle Button at Far Right) -->
            <div class="flex items-center justify-between gap-3 pt-0.5 flex-nowrap overflow-x-auto no-scrollbar">
                <!-- Left: Section Title & Item Count -->
                <div class="flex items-center gap-2 shrink-0">
                    <span class="w-1.5 h-6 rounded-full bg-[#E50914] shrink-0"></span>
                    <h2 id="section-heading-text" class="text-[17px] sm:text-[18px] font-bold text-[#14171F] tracking-tight whitespace-nowrap">
                        รายการวัตถุดิบทั้งหมด
                    </h2>
                    <span class="text-[13px] text-[#687082] font-normal whitespace-nowrap">
                        (<span id="visible-mat-count">{{ $rawMaterials->count() }}</span> รายการ)
                    </span>
                    <!-- Category Approval Button when viewing a specific category tab -->
                    <button
                        type="button"
                        id="btn-cat-approval-toggle"
                        onclick="toggleActiveCategoryApproval()"
                        class="hidden shrink-0 h-8 px-3 rounded-full transition-all shadow-2xs items-center justify-center gap-1.5 text-[11.5px] font-bold whitespace-nowrap cursor-pointer ml-1 select-none"
                        title="อนุมัติทุกรายการในแถบนี้ (สั่งออนไลน์ & แคชเชียร์)"
                    >
                        <span>พร้อมขายทั้งหมวด</span>
                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2.6" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/>
                        </svg>
                    </button>

                    <!-- Active Category 3-Lines Settings Button (☰) -->
                    <div class="relative inline-flex items-center">
                        <button
                            type="button"
                            id="btn-cat-main-settings-trigger"
                            onclick="toggleMainCategorySettingsDropdown(event)"
                            class="hidden shrink-0 w-8 h-8 rounded-full border-2 border-slate-900 hover:border-[#E50914] bg-white hover:bg-rose-50 text-[#E50914] items-center justify-center cursor-pointer ml-1 shadow-2xs select-none transition-all"
                            title="ตัวเลือกจัดการหมวดหมู่นี้ (☰)"
                        >
                            <svg class="w-3.5 h-3.5 text-[#E50914]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round">
                                <line x1="4" y1="7" x2="20" y2="7"></line>
                                <line x1="4" y1="12" x2="20" y2="12"></line>
                                <line x1="4" y1="17" x2="20" y2="17"></line>
                            </svg>
                        </button>

                        <!-- Main Category Settings Dropdown (☰) styled exactly like Image 2 -->
                        <div
                            id="main-category-settings-dropdown"
                            class="hidden fixed w-64 bg-white rounded-2xl shadow-2xl border border-slate-200/90 py-1.5 animate-in fade-in zoom-in-95 duration-100 divide-y divide-slate-100"
                            style="z-index: 99999;"
                        >
                            <div class="px-3.5 py-1.5 text-[11px] font-bold text-slate-400 truncate">
                                ตัวเลือกจัดการรายการ (☰)
                            </div>

                            <button
                                type="button"
                                onclick="openEditMainCategoryFromDropdown()"
                                class="w-full px-3.5 py-2.5 text-left text-xs font-semibold text-slate-700 hover:bg-rose-50 hover:text-[#E50914] flex items-center gap-2.5 transition cursor-pointer"
                            >
                                <span class="w-7 h-7 rounded-lg bg-rose-50 text-[#E50914] flex items-center justify-center shrink-0">
                                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                                        <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                                    </svg>
                                </span>
                                <div>
                                    <span class="block font-bold">แก้ไขรายการ</span>
                                    <span class="block text-[10.5px] font-normal text-slate-400">แก้ไขข้อความและภาพปกหมวดหมู่นี้</span>
                                </div>
                            </button>

                            <button
                                type="button"
                                onclick="confirmDeleteMainCategoryFromDropdown()"
                                class="w-full px-3.5 py-2.5 text-left text-xs font-semibold text-rose-600 hover:bg-rose-50 hover:text-rose-700 flex items-center gap-2.5 transition cursor-pointer"
                            >
                                <span class="w-7 h-7 rounded-lg bg-rose-100 text-rose-600 flex items-center justify-center shrink-0">
                                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <polyline points="3 6 5 6 21 6"></polyline>
                                        <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                                        <line x1="10" y1="11" x2="10" y2="17"></line>
                                        <line x1="14" y1="11" x2="14" y2="17"></line>
                                    </svg>
                                </span>
                                <div>
                                    <span class="block font-bold">ลบรายการ</span>
                                    <span class="block text-[10.5px] font-normal text-slate-400">ลบหมวดหมู่นี้ออกจากระบบ</span>
                                </div>
                            </button>
                        </div>
                    </div>
                    <span id="live-sync-indicator" class="hidden 2xl:inline-flex items-center gap-1.5 ml-1 px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200/70 text-[11px] font-medium whitespace-nowrap">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                        <span>ซิงก์ราคาอัตโนมัติ</span>
                    </span>
                </div>

                <!-- Right Controls Bar (Guaranteed Single Line: Search + [3|4|5] + Sort + [Today/All] + [☰]) -->
                <div class="flex items-center gap-1.5 sm:gap-2 shrink-0 flex-nowrap">
                    <!-- 1. Search Input -->
                    <div class="relative shrink-0">
                        <svg class="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <circle cx="11" cy="11" r="8"></circle>
                            <path stroke-linecap="round" d="m21 21-4.3-4.3"></path>
                        </svg>
                        <input
                            type="text"
                            id="mat-search-input"
                            oninput="applyMaterialFilters()"
                            placeholder="ค้นหาวัตถุดิบ / ร้านค้า..."
                            class="w-32 sm:w-40 md:w-44 pl-8 pr-3 py-1.5 rounded-full bg-white border border-slate-200/90 text-[12px] font-normal text-slate-700 placeholder-slate-400 focus:outline-none focus:border-[#E50914] shadow-2xs"
                        >
                    </div>

                    <!-- 2. 3 vs 4 vs 5 Items-Per-Row Grid Switcher Pill (Default = 3 items per row) -->
                    <div class="inline-flex items-center bg-white border border-slate-200/90 rounded-full p-0.5 shadow-2xs select-none shrink-0" role="group" aria-label="จำนวนรายการต่อแถว">
                        <button
                            type="button"
                            id="btn-grid-3"
                            onclick="setPriceGridColumns(3)"
                            title="แสดง 3 รายการต่อ 1 แถว"
                            class="px-2.5 py-1 rounded-full text-[11.5px] font-semibold flex items-center gap-1.5 transition-all cursor-pointer bg-[#E50914] text-white shadow-2xs"
                        >
                            <span class="inline-flex items-center gap-[2px]" aria-hidden="true">
                                <span class="w-[4px] h-[4px] rounded-[1px] bg-current"></span>
                                <span class="w-[4px] h-[4px] rounded-[1px] bg-current"></span>
                                <span class="w-[4px] h-[4px] rounded-[1px] bg-current"></span>
                            </span>
                            <span>3</span>
                        </button>

                        <button
                            type="button"
                            id="btn-grid-4"
                            onclick="setPriceGridColumns(4)"
                            title="แสดง 4 รายการต่อ 1 แถว"
                            class="px-2.5 py-1 rounded-full text-[11.5px] font-semibold flex items-center gap-1.5 transition-all cursor-pointer text-slate-600 hover:text-slate-900"
                        >
                            <span class="inline-flex items-center gap-[2px]" aria-hidden="true">
                                <span class="w-[3.5px] h-[3.5px] rounded-[1px] bg-current"></span>
                                <span class="w-[3.5px] h-[3.5px] rounded-[1px] bg-current"></span>
                                <span class="w-[3.5px] h-[3.5px] rounded-[1px] bg-current"></span>
                                <span class="w-[3.5px] h-[3.5px] rounded-[1px] bg-current"></span>
                            </span>
                            <span>4</span>
                        </button>

                        <button
                            type="button"
                            id="btn-grid-5"
                            onclick="setPriceGridColumns(5)"
                            title="แสดง 5 รายการต่อ 1 แถว"
                            class="px-2.5 py-1 rounded-full text-[11.5px] font-semibold flex items-center gap-1.5 transition-all cursor-pointer text-slate-600 hover:text-slate-900"
                        >
                            <span class="inline-flex items-center gap-[1.5px]" aria-hidden="true">
                                <span class="w-[3px] h-[3px] rounded-[1px] bg-current"></span>
                                <span class="w-[3px] h-[3px] rounded-[1px] bg-current"></span>
                                <span class="w-[3px] h-[3px] rounded-[1px] bg-current"></span>
                                <span class="w-[3px] h-[3px] rounded-[1px] bg-current"></span>
                                <span class="w-[3px] h-[3px] rounded-[1px] bg-current"></span>
                            </span>
                            <span>5</span>
                        </button>
                    </div>

                    <!-- 3. Sort Dropdown -->
                    <div class="relative shrink-0">
                        <select
                            id="mat-sort-select"
                            onchange="applyMaterialFilters()"
                            aria-label="เรียงลำดับวัตถุดิบ"
                            class="appearance-none bg-white border border-slate-200/90 rounded-full pl-3 pr-7 py-1.5 text-[12px] font-medium text-slate-700 focus:outline-none focus:border-[#E50914] shadow-2xs cursor-pointer"
                        >
                            <option value="latest">เรียงตาม : อัปเดตล่าสุด</option>
                            <option value="change-desc">เรียงตาม : ราคาเปลี่ยนแปลงมากสุด</option>
                            <option value="price-desc">เรียงตาม : ราคาซื้อ (สูง - ต่ำ)</option>
                            <option value="price-asc">เรียงตาม : ราคาซื้อ (ต่ำ - สูง)</option>
                            <option value="stick-asc">เรียงตาม : ต้นทุนต่อไม้ (ต่ำ - สูง)</option>
                        </select>
                        <svg class="w-3.5 h-3.5 text-slate-500 absolute right-2.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m19 9-7 7-7-7"></path>
                        </svg>
                    </div>

                    <!-- 4. Add Store Menu (+ เพิ่มเมนู) & All Items Summary Pill -->
                    <button
                        type="button"
                        id="btn-add-store-menu"
                        onclick="openTrustMenuCreateModal(event)"
                        title="เพิ่มเมนูร้านใหม่และกำหนดประเภทตัวเลือก"
                        class="px-3 py-1 rounded-full bg-slate-900 hover:bg-[#E50914] text-white border border-slate-900 hover:border-[#E50914] text-[11.5px] sm:text-[12px] font-bold inline-flex items-center gap-1.5 shadow-2xs transition-all cursor-pointer active:scale-95 whitespace-nowrap shrink-0"
                    >
                        <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M12 5v14M5 12h14"/>
                        </svg>
                        <span>เพิ่มเมนู</span>
                    </button>

                    <button
                        type="button"
                        id="btn-filter-all"
                        onclick="resetMaterialFilters()"
                        title="แสดงรายการทั้งหมด"
                        class="px-2.5 sm:px-3 py-1 rounded-full text-[11.5px] sm:text-[12px] font-semibold inline-flex items-center gap-1.5 transition-all cursor-pointer bg-[#E50914] hover:bg-[#C8102E] text-white shadow-2xs whitespace-nowrap shrink-0"
                    >
                        <span>รายการทั้งหมด</span>
                        <span id="badge-count-all" class="px-1.5 py-0.2 rounded-full bg-white/20 text-[10px] font-bold text-white">{{ $rawMaterials->count() }}</span>
                    </button>

                    <!-- 5. Master Three-Lines (☰) Options Dropdown Trigger Button -->
                    <button
                        type="button"
                        id="btn-toggle-edit-mode"
                        onclick="toggleMasterOptionsMenu(event)"
                        title="ตัวเลือกจัดการรายการ (☰)"
                        aria-label="ตัวเลือกจัดการรายการ"
                        class="h-[33px] w-[33px] rounded-full bg-white hover:bg-rose-50 text-slate-700 hover:text-[#E50914] border border-slate-200/90 shadow-2xs inline-flex items-center justify-center shrink-0 transition-all cursor-pointer select-none"
                    >
                        <svg class="w-4 h-4 shrink-0 pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round">
                            <line x1="4" y1="6" x2="20" y2="6"></line>
                            <line x1="4" y1="12" x2="20" y2="12"></line>
                            <line x1="4" y1="18" x2="20" y2="18"></line>
                        </svg>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- 3. INGREDIENT PRICE MONITORING CARDS GRID (Default: 3 items per row on Desktop, switchable to 4) -->
    <div class="pt-wide-container max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8 pt-2 space-y-6">
        @if(!empty($isTrustStore))
            <div id="trust-store-menu-grid" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 grid-cols-3-mode gap-4 transition-all">
                @foreach($storeProductsList as $pIndex => $prod)
                    @php
                        $pCatSlug = $prod->category?->slug ?: 'all';
                        $pCatName = $prod->category?->name ?: 'เมนูร้าน';
                        $pImg = $prod->display_image ?: asset('assets/menu/food-fallback.svg');
                        $pLinkedCost = $prod->rawMaterial ? (float) $prod->rawMaterial->cost_per_stick : 0.0;
                        $pOptions = $prod->resolved_trust_options;
                        $pPayload = [
                            'id' => $prod->id,
                            'name' => $prod->display_name,
                            'description' => (string) ($prod->description ?? ''),
                            'price_per_stick' => (float) $prod->price_per_stick,
                            'category_id' => (int) $prod->category_id,
                            'category_slug' => $pCatSlug,
                            'category_name' => $pCatName,
                            'stock_sticks' => (int) $prod->stock_sticks,
                            'is_available' => (bool) $prod->is_available,
                            'image_url' => (string) ($prod->image_url ?? ''),
                            'display_image' => $pImg,
                            'linked_cost' => $pLinkedCost,
                            'options' => $pOptions,
                        ];
                    @endphp
                    <article
                        id="trust-menu-card-{{ $prod->id }}"
                        data-prod-id="{{ $prod->id }}"
                        data-name="{{ mb_strtolower($prod->display_name . ' ' . $pCatName) }}"
                        data-cats="{{ $pCatSlug }}"
                        data-price="{{ (float) $prod->price_per_stick }}"
                        data-order="{{ $pIndex }}"
                        onclick="openTrustMenuEditModal({{ $prod->id }}, event)"
                        class="trust-menu-card group bg-white rounded-[20px] p-3.5 sm:p-4 border {{ $prod->is_available ? 'border-slate-200/90 hover:border-slate-900/50' : 'border-slate-200/70 opacity-85' }} shadow-xs hover:shadow-md transition-all flex items-center gap-3.5 cursor-pointer"
                    >
                        <script type="application/json" id="trust-menu-json-{{ $prod->id }}">@json($pPayload)</script>
                        <div class="trust-menu-thumb w-[88px] h-[88px] sm:w-[96px] sm:h-[96px] rounded-[16px] overflow-hidden shrink-0 bg-slate-100 border border-slate-200/70">
                            <img data-role="menu-img" src="{{ $pImg }}" alt="{{ $prod->display_name }}" loading="lazy"
                                 class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
                                 onerror="this.onerror=null;this.src='{{ asset('assets/menu/food-fallback.svg') }}';">
                        </div>

                        <div class="trust-menu-body min-w-0 flex-1 space-y-1.5">
                            <div class="trust-menu-header flex items-start justify-between gap-2">
                                <div class="trust-menu-title-col min-w-0 flex-1">
                                    <h3 data-role="menu-name" class="font-bold text-[15px] text-[#14171F] leading-snug truncate" title="{{ $prod->display_name }}">{{ $prod->display_name }}</h3>
                                    <span data-role="menu-cat-badge" class="inline-block mt-0.5 px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 border border-slate-200/70 text-[10px] font-semibold whitespace-nowrap">{{ $pCatName }}</span>
                                </div>
                                <div class="trust-menu-actions flex items-center gap-1.5 shrink-0">
                                    <span data-role="menu-avail-badge" class="shrink-0 whitespace-nowrap px-2.5 py-0.5 rounded-full text-[10px] font-bold {{ $prod->is_available ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-500 border border-slate-200' }}">
                                        {{ $prod->is_available ? 'พร้อมขาย' : 'หมดชั่วคราว' }}
                                    </span>
                                    <button
                                        type="button"
                                        onclick="event.stopPropagation(); openTrustMenuEditModal({{ $prod->id }}, event)"
                                        class="trust-menu-edit-btn w-8 h-8 rounded-full border border-slate-300 hover:border-[#E50914] bg-white hover:bg-rose-50 text-slate-700 hover:text-[#E50914] flex items-center justify-center shrink-0 transition-all cursor-pointer shadow-2xs active:scale-95"
                                        title="แก้ไขเมนู ราคา รูปภาพ และประเภทตัวเลือก (☰)"
                                        aria-label="แก้ไขเมนู {{ $prod->display_name }}"
                                    >
                                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round">
                                            <line x1="4" y1="7" x2="20" y2="7"></line>
                                            <line x1="4" y1="12" x2="20" y2="12"></line>
                                            <line x1="4" y1="17" x2="20" y2="17"></line>
                                        </svg>
                                    </button>
                                </div>
                            </div>

                            <div data-role="menu-option-chips" class="flex flex-wrap items-center gap-1">
                                @foreach(array_slice($pOptions, 0, 3) as $optGroup)
                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded bg-slate-50 border border-slate-200/80 text-[9.5px] font-medium text-slate-600 whitespace-nowrap">
                                        {{ $optGroup['label'] }}
                                    </span>
                                @endforeach
                                @if(count($pOptions) > 3)
                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded bg-slate-100 text-[9.5px] font-semibold text-slate-600 whitespace-nowrap">+{{ count($pOptions) - 3 }}</span>
                                @endif
                            </div>

                            <div class="trust-menu-footer flex items-baseline justify-between gap-2 pt-1 border-t border-slate-100">
                                <div class="min-w-0 truncate">
                                    <span class="trust-menu-price-label text-[11px] text-slate-500">ราคาขาย</span>
                                    <span data-role="menu-price" class="text-base font-extrabold text-slate-900 ml-1">฿{{ number_format((float) $prod->price_per_stick, 2) }}</span>
                                </div>
                                <div class="text-right text-[11px] text-slate-500 shrink-0 whitespace-nowrap">
                                    @if($pLinkedCost > 0)
                                        <span class="trust-menu-linked-cost">ทุนวัตถุดิบ ฿{{ number_format($pLinkedCost, 2) }} · </span>
                                    @endif
                                    <span data-role="menu-stock" class="font-semibold text-slate-700">สต็อก {{ (int) $prod->stock_sticks }}</span>
                                </div>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
        <div id="materials-grid" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 grid-cols-3-mode gap-4 transition-all">
            @foreach($rawMaterials as $index => $mat)
                @php
                    $meta = $resolveMaterialMeta($mat);
                    $latestHistory = $mat->priceHistories->first();
                    $diffAmount = $latestHistory ? (float) $latestHistory->price_change_amount : 0.0;
                    $diffPercent = $latestHistory ? (float) $latestHistory->price_change_percent : 0.0;
                    $isPriceUp = $diffAmount > 0;
                    $isPriceDown = $diffAmount < 0;
                    $vendorName = $latestHistory ? $latestHistory->vendor_name : ($mat->default_vendor ?: 'ไม่ระบุ');
                    $invoiceNo = $latestHistory?->invoice_number;
                    $recordedDate = $latestHistory?->recorded_at ? $latestHistory->recorded_at->format('d/m/Y') : null;

                    // Normalize Scan Names & Store/Vendors (ฝั่งซ้าย: ชื่อสำหรับสแกน, ฝั่งขวา: ร้านที่สแกนตรงกัน)
                    $rawSns = is_array($mat->scan_names) ? $mat->scan_names : (json_decode($mat->scan_names ?? '[]', true) ?: []);
                    $normalizedScanNames = [];
                    $scanSearchTerms = [];
                    foreach ($rawSns as $snItem) {
                        if (is_array($snItem)) {
                            $snName = trim($snItem['name'] ?? '');
                            $snVendor = trim($snItem['vendor'] ?? '');
                        } else {
                            $snName = trim((string) $snItem);
                            $snVendor = '';
                        }
                        if ($snName !== '') {
                            $normalizedScanNames[] = ['name' => $snName, 'vendor' => $snVendor];
                            $scanSearchTerms[] = $snName . ($snVendor ? ' ' . $snVendor : '');
                        }
                    }

                    // Prepare JSON payload for Detail & Edit Modals
                    $resolvedGroup = $mat->resolved_material_group ?? \App\Http\Controllers\ReceiptController::resolveMaterialGroup($mat, $meta['primary_cat']);
                    $modalPayload = [
                        'id' => $mat->id,
                        'name' => $mat->name,
                        'scan_names' => $normalizedScanNames,
                        'image_url' => $meta['image_url'],
                        'category_slug' => $meta['primary_cat'],
                        'material_group' => $mat->material_group ?? '',
                        'resolved_material_group' => $resolvedGroup,
                        'purchase_unit' => $mat->purchase_unit,
                        'latest_cost_price' => (float) $mat->latest_cost_price,
                        'cost_per_stick' => (float) $mat->cost_per_stick,
                        'yield_sticks_per_unit' => (float) $mat->yield_sticks_per_unit,
                        'vendor_name' => $vendorName,
                        'invoice_number' => $invoiceNo,
                        'recorded_at' => $recordedDate,
                        'price_change_amount' => $diffAmount,
                        'price_change_percent' => $diffPercent,
                        'histories' => $mat->priceHistories->map(fn ($h) => [
                            'date' => $h->recorded_at->format('d/m/Y'),
                            'short_date' => $h->recorded_at->format('d/m'),
                            'vendor_name' => $h->vendor_name,
                            'invoice_number' => $h->invoice_number,
                            'purchase_unit_price' => (float) $h->purchase_unit_price,
                            'cost_per_stick' => (float) $h->cost_per_stick,
                            'previous_cost_price' => $h->previous_cost_price ? (float) $h->previous_cost_price : null,
                            'price_change_amount' => (float) $h->price_change_amount,
                            'price_change_percent' => (float) $h->price_change_percent,
                        ])->values()->all(),
                        'is_available_today' => (bool) $mat->is_available_today,
                        'is_bought_today' => (bool) $mat->is_bought_today,
                        'today_opening_sticks' => (int) $mat->today_opening_sticks,
                        'today_stock_sticks' => (int) $mat->today_stock_sticks,
                        'today_sold_sticks' => (int) $mat->today_sold_sticks,
                        'selling_price' => $mat->products->first() ? (float) $mat->products->first()->price_per_stick : null,
                        'is_approved_for_sale' => $mat->products->isNotEmpty() ? (bool) $mat->products->every(fn ($p) => $p->is_available) : false,
                        'is_recommended' => in_array((int) $mat->id, $recommendedMaterialIds ?? [], true),
                    ];
                @endphp

                <article
                    id="mat-card-{{ $mat->id }}"
                    data-mat-id="{{ $mat->id }}"
                    data-name="{{ mb_strtolower($mat->name . ' ' . $vendorName . ' ' . implode(' ', $scanSearchTerms)) }}"
                    data-cats="{{ implode(',', $meta['cat_slugs']) }}"
                    data-group="{{ $resolvedGroup }}"
                    data-price="{{ (float) $mat->latest_cost_price }}"
                    data-stick="{{ (float) $mat->cost_per_stick }}"
                    data-change="{{ abs($diffAmount) }}"
                    data-order="{{ $index }}"
                    data-available="{{ $mat->is_available_today ? '1' : '0' }}"
                    data-bought="{{ $mat->is_bought_today ? '1' : '0' }}"
                    data-opening="{{ (int) $mat->today_opening_sticks }}"
                    data-stock="{{ (int) $mat->today_stock_sticks }}"
                    data-modal='@json($modalPayload)'
                    onclick="handleMaterialCardClick(event, this)"
                    class="mat-card relative group bg-white rounded-[20px] p-3.5 sm:p-4 border {{ $mat->is_available_today ? 'border-slate-200/90 hover:border-lime-300' : 'border-slate-200/70 opacity-90' }} shadow-xs hover:shadow-md transition-all flex items-center gap-3.5 cursor-pointer"
                >
                    <!-- Multi-Select Delete Mode Checkbox (Pinned top-left) -->
                    <div class="delete-checkbox-wrapper absolute top-2.5 left-2.5 z-30">
                        <input
                            type="checkbox"
                            class="delete-item-checkbox w-6 h-6 rounded-lg text-[#E50914] bg-white border-2 border-slate-300 checked:bg-[#E50914] checked:border-[#E50914] focus:ring-0 shadow-md cursor-pointer transition"
                            data-id="{{ $mat->id }}"
                            data-name="{{ $mat->name }}"
                            data-img="{{ $meta['image_url'] }}"
                            onclick="handleDeleteCheckboxClick(event, this)"
                        >
                    </div>
                    <!-- A. Left Square 1:1 Ingredient Image -->
                    <div class="mat-thumb w-[96px] h-[96px] sm:w-[108px] sm:h-[108px] rounded-[16px] overflow-hidden shrink-0 bg-slate-100 border border-slate-200/70 shadow-2xs relative">
                        <img
                            src="{{ $meta['image_url'] }}"
                            alt="{{ $mat->name }}"
                            loading="lazy"
                            data-role="mat-img"
                            class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
                            onerror="this.onerror=null;this.src='{{ asset('assets/menu/food-fallback.svg') }}';"
                        >

                        <!-- Three-Lines (☰) Image Overlay Edit Trigger in Edit Mode -->
                        <button
                            type="button"
                            onclick="openMaterialEditModalByCard(event, this.closest('.mat-card'))"
                            title="แก้ไขรูปภาพและข้อมูล {{ $mat->name }}"
                            class="edit-mode-trigger absolute inset-0 bg-slate-900/55 hover:bg-slate-900/70 text-white flex-col items-center justify-center gap-1 transition-all cursor-pointer"
                        >
                            <span class="w-7 h-7 rounded-full bg-[#E50914] text-white flex items-center justify-center shadow-md border border-white/80">
                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round">
                                    <line x1="4" y1="6" x2="20" y2="6"></line>
                                    <line x1="4" y1="12" x2="20" y2="12"></line>
                                    <line x1="4" y1="18" x2="20" y2="18"></line>
                                </svg>
                            </span>
                            <span class="text-[10px] font-semibold tracking-tight">แก้ไขรูป/ข้อมูล</span>
                        </button>
                    </div>

                    <!-- B–G. Middle Information & Price Comparison Content -->
                    <div class="min-w-0 flex-1 flex flex-col justify-between">
                        <!-- Top Row: Ingredient Name + Unit & Status Badges Column -->
                        <div class="mat-top-row flex items-start justify-between gap-2">
                            <div class="min-w-0 flex-1">
                                <h3 class="mat-title font-bold text-[15px] sm:text-[15.5px] text-[#14171F] leading-snug truncate" data-role="mat-name" title="{{ $mat->name }}">
                                    {{ $mat->name }}
                                </h3>
                                <div class="mat-unit-row flex items-center gap-1.5 mt-0.5 min-w-0">
                                    <span class="text-[11.5px] text-[#687082] font-normal leading-tight truncate" data-role="mat-unit">
                                        หน่วยซื้อ: {{ $mat->purchase_unit }}
                                    </span>
                                    @if(!empty($meta['primary_cat_name']))
                                        <span class="shrink-0 whitespace-nowrap px-1.5 py-0.5 rounded-md bg-slate-100 text-slate-600 border border-slate-200/70 text-[10px] font-semibold leading-none" data-role="mat-category-badge">{{ $meta['primary_cat_name'] }}</span>
                                    @endif
                                </div>
                            </div>

                            <!-- D. Status Badges Column: Price Change Badge + Availability Badge (Stacked neatly on right) -->
                            <div class="shrink-0 flex flex-col items-end gap-1" data-role="status-badge">
                                @if($diffAmount != 0)
                                    <span class="px-2.5 py-0.5 rounded-full text-[10.5px] font-bold inline-flex items-center gap-1 {{ $isPriceUp ? 'bg-[#FDE8EA] text-[#E60023]' : 'bg-[#DDF8E8] text-[#15803D]' }}">
                                        <span>{{ $isPriceUp ? '▲ ขึ้น' : '▼ ลด' }}</span>
                                        <span>{{ rtrim(rtrim(number_format(abs($diffAmount), 2), '0'), '.') }} บ.</span>
                                        <span>({{ rtrim(rtrim(number_format(abs($diffPercent), 1), '0'), '.') }}%)</span>
                                    </span>
                                @else
                                    <span class="px-2.5 py-0.5 rounded-full text-[10.5px] font-semibold bg-[#F1EFF8] text-[#534B6E] inline-flex items-center gap-1">
                                        <span>▬ ราคาคงเดิม</span>
                                    </span>
                                @endif

                                <!-- Availability Status Badge (ซื้อวันนี้ vs สต็อกคงเหลือ vs ไม่พบรายการ) -->
                                @if($mat->is_bought_today)
                                    <span
                                        class="mat-avail-badge px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-[#D4F435] text-[#143D02] border border-[#BDEB18] shadow-2xs inline-flex items-center gap-1 select-none whitespace-nowrap"
                                        title="ซื้อวันนี้: มีรายการสั่งซื้อในใบเสร็จวันนี้"
                                    >
                                        <span class="w-1.5 h-1.5 rounded-full bg-[#15803D] animate-pulse"></span>
                                        <span>ซื้อวันนี้</span>
                                    </span>
                                @elseif($mat->is_available_today)
                                    <span
                                        class="mat-avail-badge px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200/90 shadow-2xs inline-flex items-center gap-1 select-none whitespace-nowrap"
                                        title="สต็อกพร้อมขาย: ซิงค์จากสต็อกไม้คงเหลือ (ยกมา {{ $mat->today_opening_sticks }} ไม้ • ปัจจุบัน {{ $mat->today_stock_sticks }} ไม้)"
                                    >
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                        <span>สต็อกพร้อมขาย</span>
                                    </span>
                                @else
                                    <span
                                        class="mat-avail-badge px-2 py-0.5 rounded-full text-[10px] font-medium bg-slate-100 text-slate-400 border border-slate-200/90 inline-flex items-center gap-1 select-none whitespace-nowrap"
                                        title="ไม่มีรายการวันนี้: ไม่พบการซื้อในวันนี้ และไม่มีสต็อกไม้คงเหลือ"
                                    >
                                        <span class="w-1.5 h-1.5 rounded-full bg-slate-300"></span>
                                        <span>ไม่พบรายการ</span>
                                    </span>
                                @endif
                            </div>
                        </div>

                        <!-- E. Two-Column Grey Price Comparison Box -->
                        <div class="mat-price-box grid grid-cols-2 gap-2 my-2 px-3 py-1.5 bg-[#F4F6F9] rounded-[12px] border border-slate-200/60">
                            <div class="min-w-0">
                                <span class="mat-price-label text-[10.5px] text-[#687082] font-medium block leading-tight">ราคาซื้อล่าสุด:</span>
                                <div class="truncate mt-0.5">
                                    <span class="mat-price-val text-[14.5px] font-bold text-[#14171F]" data-role="latest-price">฿{{ $formatLatestPrice($mat->latest_cost_price) }}</span>
                                    <span class="text-[10.5px] text-[#687082] font-normal" data-role="latest-unit-suffix">/{{ $mat->purchase_unit }}</span>
                                </div>
                            </div>
                            <div class="min-w-0 border-l border-slate-200/80 pl-2.5">
                                <span class="mat-price-label text-[10.5px] text-[#687082] font-medium block leading-tight">ต้นทุนต่อไม้:</span>
                                <div class="truncate mt-0.5">
                                    <span class="mat-price-val text-[14.5px] font-bold text-[#E60023]" data-role="stick-cost">฿{{ number_format($mat->cost_per_stick, 2) }}</span>
                                    <span class="text-[10.5px] text-[#687082] font-normal" data-role="yield-suffix">({{ number_format($mat->yield_sticks_per_unit, 2) }} ไม้/หน่วย)</span>
                                </div>
                            </div>
                        </div>

                        <!-- F & G. Reference Store + 5-Record Price History Summary -->
                        <div class="mat-history-block space-y-0.5 text-[11.5px] leading-snug">
                            <div class="flex items-center gap-1.5 text-[#525866] truncate">
                                <svg class="w-3.5 h-3.5 text-[#687082] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M3 9l1.5-5h15L21 9"></path>
                                    <path d="M3 9c0 1.7 1.3 3 3 3s3-1.3 3-3c0 1.7 1.3 3 3 3s3-1.3 3-3c0 1.7 1.3 3 3 3s3-1.3 3-3"></path>
                                    <path d="M5 12v8a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-8"></path>
                                </svg>
                                <span class="text-[#687082] shrink-0" data-role="vendor-label">ซื้อล่าสุดจาก:</span>
                                <strong class="font-bold text-[#14171F] truncate" data-role="vendor-name">{{ $vendorName }}</strong>
                                @if($invoiceNo)
                                    <span class="mat-invoice-inline text-[10.5px] text-slate-400 hidden sm:inline truncate">• อ้างอิงบิล: {{ $invoiceNo }} ({{ $recordedDate }})</span>
                                @endif
                            </div>

                            <div class="flex items-center gap-1.5 text-[#525866] truncate" data-role="history-summary">
                                <svg class="w-3.5 h-3.5 text-[#687082] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <polyline points="22 12 18 12 15 21 9 3 6 12 2 12"></polyline>
                                </svg>
                                <span class="text-[#687082] shrink-0" data-role="history-label">ประวัติราคา 5 ครั้งล่าสุด:</span>
                                @if($latestHistory)
                                    <span class="truncate text-[#2E3440]">
                                        {{ $latestHistory->recorded_at->format('d/m/Y') }} • {{ Str::limit($latestHistory->vendor_name, 14) }}
                                        <strong class="font-bold text-[#14171F]">
                                            ฿{{ number_format($latestHistory->purchase_unit_price, 2) }}
                                            @if($latestHistory->previous_cost_price)
                                                (เดิม ฿{{ number_format($latestHistory->previous_cost_price, 2) }})
                                            @else
                                                (ไม้ละ ฿{{ number_format($latestHistory->cost_per_stick, 2) }})
                                            @endif
                                        </strong>
                                    </span>
                                @else
                                    <span class="text-[#8A92A6] truncate">ยังไม่มีประวัติราคา รอสแกนบิลใหม่</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    <!-- H. Right Action Column: Normal (>) Detail Button + Edit Mode Three-Lines (☰) Button -->
                    <div class="mat-action-col flex flex-col items-center gap-1.5 shrink-0">
                        <!-- Three-Lines (☰) Edit & Delete Options Button for this Item -->
                        <button
                            type="button"
                            onclick="openCardActionMenu(event, this.closest('.mat-card'))"
                            title="ตัวเลือกแก้ไข/ลบรายการ {{ $mat->name }} (☰)"
                            aria-label="ตัวเลือกแก้ไข/ลบรายการ {{ $mat->name }}"
                            class="edit-mode-trigger w-8 h-8 rounded-full bg-[#E50914] hover:bg-[#C8102E] text-white items-center justify-center shrink-0 shadow-md border border-white cursor-pointer transition-transform hover:scale-105"
                        >
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round">
                                <line x1="4" y1="6" x2="20" y2="6"></line>
                                <line x1="4" y1="12" x2="20" y2="12"></line>
                                <line x1="4" y1="18" x2="20" y2="18"></line>
                            </svg>
                        </button>

                        <!-- Standard Detail Chevron (>) Button -->
                        <button
                            type="button"
                            aria-label="ดูรายละเอียด {{ $mat->name }}"
                            class="mat-chevron-btn w-7 h-7 sm:w-8 sm:h-8 rounded-full bg-[#FDE8EA] group-hover:bg-[#E50914] text-[#E50914] group-hover:text-white flex items-center justify-center shrink-0 transition-colors shadow-2xs"
                        >
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                <path d="m9 18 6-6-6-6"></path>
                            </svg>
                        </button>
                    </div>
                </article>
            @endforeach
        </div>

        <!-- Empty Filter State -->
        <div id="materials-empty-state" class="hidden bg-white rounded-3xl border border-slate-200/80 p-10 text-center">
            <div class="w-14 h-14 rounded-2xl bg-rose-50 text-[#E50914] flex items-center justify-center mx-auto mb-3">
                <svg class="w-7 h-7" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <circle cx="11" cy="11" r="8"></circle>
                    <path stroke-linecap="round" d="m21 21-4.3-4.3"></path>
                </svg>
            </div>
            <p class="text-[15px] font-bold text-slate-800">ไม่พบรายการวัตถุดิบที่ตรงกับการค้นหา</p>
            <p class="text-[12.5px] text-slate-500 mt-1">ลองเลือกหมวดหมู่ "ทั้งหมด" หรือล้างคำค้นหาเพื่อดูรายการทั้งหมด</p>
            <button
                type="button"
                onclick="resetMaterialFilters()"
                class="mt-4 px-4 py-2 rounded-xl bg-[#E50914] text-white text-xs font-semibold hover:bg-[#C8102E] transition-all cursor-pointer"
            >
                แสดงวัตถุดิบทั้งหมด
            </button>
        </div>
    </div>
    </div> <!-- /#pt-tab-tracker-pane -->

    <!-- TAB PANE: LEDGER TABLE (ตารางประวัติทั้งหมด) -->
    <div id="pt-tab-ledger-pane" class="{{ $initialWorkspaceTab === 'ledger' ? '' : 'hidden' }} max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8 pt-2">
        <!-- 4. COMPLETE PRICE FLUCTUATIONS LEDGER TABLE -->
        <section id="price-ledger-section" class="bg-white rounded-[22px] border border-slate-200/90 shadow-xs overflow-hidden">
            <div class="p-5 border-b border-slate-100 flex flex-col sm:flex-row sm:justify-between sm:items-center gap-2">
                <div class="flex items-center gap-2.5">
                    <span class="w-1.5 h-5 rounded-full bg-[#E50914]"></span>
                    <h3 class="font-bold text-[15px] text-[#14171F]">ตารางบันทึกความเปลี่ยนแปลงของราคาต้นทุนและร้านค้าอ้างอิง</h3>
                </div>
                <span class="text-xs text-slate-400">ตรวจจับอัตโนมัติจากการสแกนบิลใบเสร็จ</span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-slate-50 text-slate-500 uppercase border-b border-slate-100 font-semibold">
                        <tr>
                            <th class="py-3 px-4">วันที่บันทึก</th>
                            <th class="py-3 px-4">ชื่อวัตถุดิบ</th>
                            <th class="py-3 px-4">ร้านค้า / ซัพพลายเออร์</th>
                            <th class="py-3 px-4">เลขที่ใบเสร็จ</th>
                            <th class="py-3 px-4">ราคาซื้อต่อหน่วย</th>
                            <th class="py-3 px-4">แปลงเป็นไม้ (Yield)</th>
                            <th class="py-3 px-4">ต้นทุนต่อไม้</th>
                            <th class="py-3 px-4 text-right">ส่วนต่างราคา</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($priceHistories as $ph)
                            @php
                                $diff = $ph->price_change_amount;
                                $pct = $ph->price_change_percent;
                            @endphp
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="py-3 px-4 text-slate-500">
                                    {{ $ph->recorded_at->format('d/m/Y') }}
                                </td>
                                <td class="py-3 px-4 font-bold text-slate-800">
                                    {{ $ph->rawMaterial->name }}
                                </td>
                                <td class="py-3 px-4 font-medium text-slate-700">
                                    🏬 {{ $ph->vendor_name }}
                                </td>
                                <td class="py-3 px-4 text-slate-500">
                                    {{ $ph->invoice_number ?: '-' }}
                                </td>
                                <td class="py-3 px-4 font-bold text-slate-900">
                                    ฿{{ number_format($ph->purchase_unit_price, 2) }}
                                    <span class="text-[10px] text-slate-400 font-normal">/{{ $ph->purchase_unit }}</span>
                                </td>
                                <td class="py-3 px-4 text-slate-600">
                                    {{ $ph->yield_sticks_per_unit }} ไม้/{{ $ph->purchase_unit }}
                                </td>
                                <td class="py-3 px-4 font-bold text-[#E60023]">
                                    ฿{{ number_format($ph->cost_per_stick, 2) }}
                                </td>
                                <td class="py-3 px-4 text-right">
                                    @if($diff != 0)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded font-bold text-[11px] {{ $diff > 0 ? 'bg-rose-100 text-rose-700' : 'bg-emerald-100 text-emerald-700' }}">
                                            {{ $diff > 0 ? '+' : '' }}{{ number_format($diff, 2) }} บ. ({{ $diff > 0 ? '+' : '' }}{{ number_format($pct, 1) }}%)
                                        </span>
                                    @else
                                        <span class="text-slate-400">คงเดิม</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="py-8 text-center text-slate-400">ยังไม่มีบันทึกประวัติราคา</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="p-4 border-t border-slate-100">
                {{ $priceHistories->appends(['tab' => 'ledger'])->links() }}
            </div>
        </section>
    </div> <!-- /#pt-tab-ledger-pane -->

    <!-- TAB PANE: RECEIPTS SCANNER WORKSPACE (แสกนใบเสร็จเพิ่ม) -->
    <div id="pt-tab-receipts-pane" class="{{ $initialWorkspaceTab === 'receipts' ? '' : 'hidden' }} w-full bg-[#F7F8FB]">
        <iframe
            id="pt-iframe-receipts"
            @if($initialWorkspaceTab === 'receipts') src="{{ route('admin.receipts.index', ['embed' => 1]) }}" @endif
            data-src="{{ route('admin.receipts.index', ['embed' => 1]) }}"
            class="w-full border-0 block bg-[#F7F8FB]"
            style="height: calc(100vh - 230px); min-height: 640px;"
            title="ระบบสแกนใบเสร็จ & แปลงต้นทุนต่อไม้"
        ></iframe>
    </div>

    <!-- TAB PANE: INVENTORY WORKSPACE (สต็อกไม้คงเหลือ) -->
    <div id="pt-tab-inventory-pane" class="{{ $initialWorkspaceTab === 'inventory' ? '' : 'hidden' }} w-full bg-[#F7F9FC]">
        <iframe
            id="pt-iframe-inventory"
            @if($initialWorkspaceTab === 'inventory') src="{{ route('admin.inventory.index', ['embed' => 1]) }}" @endif
            data-src="{{ route('admin.inventory.index', ['embed' => 1]) }}"
            class="w-full border-0 block bg-[#F7F9FC]"
            style="height: calc(100vh - 230px); min-height: 640px;"
            title="ระบบสรุปยอดไม้คงเหลือของทุกรายการ"
        ></iframe>
    </div>
</div>

<!-- 5. INGREDIENT PRICE DETAIL MODAL (VIEW DETAILS) -->
<div
    id="mat-detail-modal"
    class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4"
    onclick="if(event.target === this) closeMaterialDetailModal()"
>
    <div class="pt-modal-compact-2 bg-white rounded-[24px] max-w-lg w-full shadow-2xl border border-slate-100 overflow-hidden">
        <!-- Modal Header -->
        <div class="p-5 bg-gradient-to-r from-[#4A0408] via-[#8B0912] to-[#4A0408] text-white flex items-center justify-between gap-3">
            <div class="flex items-center gap-3.5 min-w-0">
                <img
                    id="modal-mat-img"
                    src=""
                    alt=""
                    class="w-14 h-14 rounded-2xl object-cover border-2 border-white/80 shadow-md shrink-0 bg-white"
                >
                <div class="min-w-0">
                    <div class="flex items-center gap-1.5 flex-wrap mb-1">
                        <span id="modal-mat-badge" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-white/20 text-white"></span>
                        <span id="modal-mat-avail-badge" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold"></span>
                    </div>
                    <h3 id="modal-mat-name" class="text-[18px] font-bold leading-snug truncate"></h3>
                    <p id="modal-mat-unit" class="text-[12px] text-rose-100/90 font-normal"></p>
                </div>
            </div>
            <button
                type="button"
                onclick="closeMaterialDetailModal()"
                class="w-8 h-8 rounded-full bg-white/15 hover:bg-white/25 text-white flex items-center justify-center shrink-0 cursor-pointer transition"
            >
                <svg class="w-4 h-4 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
            </button>
        </div>

        <!-- Modal Body -->
        <div class="p-5 space-y-4">
            <div class="grid grid-cols-3 gap-2.5 bg-[#F4F6F9] p-3.5 rounded-2xl border border-slate-200/70">
                <div>
                    <span class="text-[11px] text-[#687082] block">ราคาซื้อล่าสุด</span>
                    <strong id="modal-mat-price" class="text-[16px] font-bold text-[#14171F]"></strong>
                </div>
                <div class="border-l border-slate-200 pl-3">
                    <span class="text-[11px] text-[#687082] block">ต้นทุนต่อไม้</span>
                    <strong id="modal-mat-stick" class="text-[16px] font-bold text-[#E60023]"></strong>
                </div>
                <div class="border-l border-slate-200 pl-3">
                    <span class="text-[11px] text-[#687082] block">จำนวนไม้ที่ได้</span>
                    <strong id="modal-mat-yield" class="text-[14px] font-bold text-[#14171F]"></strong>
                </div>
            </div>

            <div class="flex items-center justify-between text-[13px] bg-amber-50/60 border border-amber-200/70 rounded-xl px-4 py-2.5">
                <span class="text-slate-600 flex items-center gap-1.5">
                    <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                        <polyline points="9 22 9 12 15 12 15 22"></polyline>
                    </svg>
                    <span>ร้านค้าอ้างอิงล่าสุด:</span>
                </span>
                <strong id="modal-mat-vendor" class="font-bold text-slate-900"></strong>
            </div>

            <!-- Scan Aliases in Detail Modal (ชื่อสำหรับสแกน & ร้านค้าที่ตรงกัน) -->
            <div id="modal-mat-scan-names-wrap" class="hidden text-xs bg-slate-50 border border-slate-200/80 rounded-xl p-3">
                <span class="text-slate-600 font-semibold block mb-1.5 flex items-center gap-1.5">
                    <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"></path>
                        <line x1="7" y1="7" x2="7.01" y2="7"></line>
                    </svg>
                    <span class="font-bold text-slate-700">ชื่อสำหรับสแกน & ร้านค้าที่ตรวจพบ:</span>
                </span>
                <div id="modal-mat-scan-names-list" class="flex flex-wrap gap-1.5"></div>
            </div>

            <div>
                <h4 class="text-[12.5px] font-bold text-slate-700 mb-2 flex items-center justify-between">
                    <span class="flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5 text-slate-500 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="23 6 13.5 15.5 8.5 10.5 1 18"></polyline>
                            <polyline points="17 6 23 6 23 12"></polyline>
                        </svg>
                        <span>ประวัติราคา 5 ครั้งล่าสุด</span>
                    </span>
                    <span id="modal-mat-invoice" class="text-[11px] font-normal text-slate-400"></span>
                </h4>
                <div id="modal-mat-history-list" class="space-y-2 max-h-52 overflow-y-auto pr-1"></div>
            </div>
        </div>

        <!-- Modal Footer -->
        <div class="px-5 py-3.5 bg-slate-50 border-t border-slate-100 space-y-2.5">
            <!-- Row 1: Toggle Switches — อนุมัติขาย (ออนไลน์ & แคชเชียร์) + เมนูแนะนำ 🔥 -->
            <div class="flex items-center gap-2.5 flex-wrap pb-2.5 border-b border-slate-200/70">
                <button
                    type="button"
                    role="switch"
                    aria-checked="false"
                    id="btn-toggle-mat-approval"
                    onclick="toggleCurrentMaterialApproval()"
                    class="py-1.5 px-3 rounded-xl transition-all shadow-2xs cursor-pointer select-none inline-flex items-center gap-2.5 text-xs font-bold shrink-0 bg-white border border-slate-200 text-slate-700"
                    title="อนุมัติขาย (ออนไลน์ & แคชเชียร์)"
                >
                    <span id="btn-toggle-mat-approval-label">อนุมัติขาย (ออนไลน์ & แคชเชียร์)</span>
                    <span id="btn-toggle-mat-approval-track" class="relative inline-flex h-5 w-9 shrink-0 items-center rounded-full bg-slate-300 transition-colors duration-200">
                        <span id="btn-toggle-mat-approval-thumb" class="inline-block h-3.5 w-3.5 transform rounded-full bg-white shadow-xs transition-transform duration-200 translate-x-1"></span>
                    </span>
                </button>

                <button
                    type="button"
                    role="switch"
                    aria-checked="false"
                    id="btn-toggle-mat-recommended"
                    onclick="toggleCurrentMaterialRecommended()"
                    class="py-1.5 px-3 rounded-xl transition-all shadow-2xs cursor-pointer select-none inline-flex items-center gap-2.5 text-xs font-bold shrink-0 bg-white border border-slate-200 text-slate-700"
                    title="เปิด/ปิด เมนูแนะนำ (ซิงค์แสดงในส่วน เมนูแนะนำ 🔥 หน้าสั่งออนไลน์)"
                >
                    <span id="btn-toggle-mat-recommended-label">เมนูแนะนำ 🔥</span>
                    <span id="btn-toggle-mat-recommended-track" class="relative inline-flex h-5 w-9 shrink-0 items-center rounded-full bg-slate-300 transition-colors duration-200">
                        <span id="btn-toggle-mat-recommended-thumb" class="inline-block h-3.5 w-3.5 transform rounded-full bg-white shadow-xs transition-transform duration-200 translate-x-1"></span>
                    </span>
                </button>
            </div>

            <!-- Row 2: แก้ไขข้อมูล / ลบรายการ / ปิดหน้าต่าง -->
            <div class="flex items-center justify-between gap-2 flex-wrap sm:flex-nowrap">
                <div class="flex items-center gap-2 flex-wrap">
                    <button
                        type="button"
                        onclick="switchFromDetailToEditModal()"
                        class="py-2 px-3.5 rounded-xl bg-[#E50914] hover:bg-[#C8102E] text-white text-xs font-semibold inline-flex items-center gap-1.5 shadow-xs transition-all cursor-pointer"
                    >
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round">
                            <line x1="4" y1="6" x2="20" y2="6"></line>
                            <line x1="4" y1="12" x2="20" y2="12"></line>
                            <line x1="4" y1="18" x2="20" y2="18"></line>
                        </svg>
                        <span>แก้ไขข้อมูล / รูปภาพ</span>
                    </button>
                    <button
                        type="button"
                        onclick="openDeleteSingleMaterialConfirmFromDetail()"
                        class="py-2 px-3 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-600 hover:text-rose-700 text-xs font-semibold inline-flex items-center gap-1.5 transition-all cursor-pointer border border-rose-200/60"
                        title="ลบรายการวัตถุดิบนี้"
                    >
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="3 6 5 6 21 6"></polyline>
                            <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                        </svg>
                        <span>ลบรายการ</span>
                    </button>
                </div>
                <button
                    type="button"
                    onclick="closeMaterialDetailModal()"
                    class="py-2 px-4 rounded-xl bg-white border border-slate-200 hover:bg-slate-100 text-slate-700 text-xs font-semibold cursor-pointer shrink-0"
                >
                    ปิดหน้าต่าง
                </button>
            </div>
        </div>
    </div>
</div>

<!-- 6. POPUP 1: INGREDIENT ITEM & IMAGE EDIT MODAL (ป๊อปอัปแก้ไขชื่อ รายละเอียด และรูปภาพของรายการวัตถุดิบ) -->
<div
    id="mat-edit-modal"
    class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/65 backdrop-blur-xs p-4 overflow-y-auto"
    onclick="if(event.target === this) closeMaterialEditModal()"
>
    <div class="pt-modal-compact-2 bg-white rounded-[24px] max-w-2xl w-full shadow-2xl border border-slate-100 overflow-hidden my-auto">
        <!-- Modal Header -->
        <div class="px-6 py-4 bg-gradient-to-r from-[#3E0206] via-[#8B0912] to-[#3E0206] text-white flex items-center justify-between gap-3">
            <div class="flex items-center gap-2.5">
                <span class="w-9 h-9 rounded-xl bg-white/15 flex items-center justify-center">
                    <svg class="w-4.5 h-4.5 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                        <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                    </svg>
                </span>
                <div>
                    <h3 id="mat-edit-modal-title" class="text-[17px] font-bold leading-snug">แก้ไขข้อมูลและรูปภาพวัตถุดิบ</h3>
                    <p id="mat-edit-modal-subtitle" class="text-[11.5px] text-rose-100/85 font-normal">ปรับแก้ชื่อ หน่วยซื้อ ราคา ต้นทุนต่อไม้ ร้านค้าอ้างอิง และรูปภาพได้ทันที</p>
                </div>
            </div>
            <button
                type="button"
                onclick="closeMaterialEditModal()"
                class="w-8 h-8 rounded-full bg-white/15 hover:bg-white/25 text-white flex items-center justify-center shrink-0 cursor-pointer transition"
            >
                <svg class="w-4 h-4 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
            </button>
        </div>

        <!-- Edit Form -->
        <form id="mat-edit-form" onsubmit="submitMaterialEditForm(event)" class="p-6 space-y-4">
            <input type="hidden" id="edit-mat-id" name="id">

            <!-- Image Preview & Upload Row -->
            <div class="flex flex-col sm:flex-row items-center gap-4 p-4 rounded-2xl bg-[#F8F9FB] border border-slate-200/80">
                <div class="w-24 h-24 rounded-2xl overflow-hidden bg-white border-2 border-slate-200 shadow-xs shrink-0 relative">
                    <img
                        id="edit-mat-preview-img"
                        src="{{ asset('assets/ingredients/fishball-phuket.png') }}"
                        alt="Preview"
                        class="w-full h-full object-cover"
                    >
                </div>

                <div class="flex-1 w-full space-y-2">
                    <label class="text-xs font-bold text-slate-700 block">รูปภาพวัตถุดิบ (1:1)</label>
                    <div class="flex flex-wrap items-center gap-2">
                        <label class="px-3.5 py-1.5 rounded-xl bg-[#E50914] hover:bg-[#C8102E] text-white text-xs font-semibold cursor-pointer inline-flex items-center gap-1.5 shadow-2xs transition-all">
                            <svg class="w-3.5 h-3.5 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"></path>
                                <circle cx="12" cy="13" r="4"></circle>
                            </svg>
                            <span>อัปโหลดรูปใหม่</span>
                            <input
                                type="file"
                                id="edit-mat-file-input"
                                name="image_file"
                                accept="image/*"
                                onchange="previewMaterialUploadFile(this)"
                                class="hidden"
                            >
                        </label>
                        <input
                            type="text"
                            id="edit-mat-image-url"
                            name="image_url"
                            oninput="document.getElementById('edit-mat-preview-img').src = this.value"
                            placeholder="หรือวางลิงก์รูปภาพ (URL)..."
                            class="flex-1 min-w-[160px] px-3 py-1.5 rounded-xl bg-white border border-slate-200 text-xs text-slate-700 focus:outline-none focus:border-[#E50914]"
                        >
                    </div>

                    <!-- Quick Preset Image Picker -->
                    <div>
                        <span class="text-[11px] text-slate-400 block mb-1">หรือเลือกรูปวัตถุดิบมาตรฐาน &amp; ภาพที่บันทึกบน Cloud:</span>
                        <div id="preset-ingredient-picker" class="flex items-center gap-1.5 overflow-x-auto no-scrollbar py-0.5">
                            @foreach($presetIngredientImages as $preset)
                                <button
                                    type="button"
                                    onclick="selectPresetMaterialImage('{{ $preset['url'] }}')"
                                    title="{{ $preset['label'] }}"
                                    class="w-9 h-9 rounded-lg overflow-hidden border border-slate-200 hover:border-[#E50914] shrink-0 transition-all cursor-pointer"
                                >
                                    <img src="{{ $preset['url'] }}" alt="{{ $preset['label'] }}" class="w-full h-full object-cover">
                                </button>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            <!-- Name & Category Row -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div class="sm:col-span-2">
                    <label class="text-xs font-bold text-slate-700 block mb-1">ชื่อวัตถุดิบ <span class="text-[#E50914]">*</span></label>
                    <input
                        type="text"
                        id="edit-mat-name"
                        name="name"
                        required
                        class="w-full px-3.5 py-2 rounded-xl bg-white border border-slate-200 text-sm font-semibold text-slate-800 focus:outline-none focus:border-[#E50914]"
                    >
                </div>

                <div>
                    <label class="text-xs font-bold text-slate-700 block mb-1">หมวดหมู่</label>
                    <select
                        id="edit-mat-category"
                        name="category_slug"
                        class="hidden"
                    >
                        @foreach($categories as $cat)
                            <option value="{{ $cat->slug }}">{{ $cat->name }}</option>
                        @endforeach
                    </select>

                    <!-- Interactive Category Dropdown (Type-to-add, [×] Delete with Confirm, [⋮] Edit) -->
                    <div id="cat-dropdown-wrapper" class="relative">
                        <button
                            type="button"
                            id="cat-dropdown-trigger"
                            onclick="toggleCustomCategoryDropdown(event)"
                            class="w-full px-3 py-2 rounded-xl bg-white border border-slate-200 hover:border-[#E50914] text-sm font-medium text-slate-700 flex items-center justify-between gap-2 focus:outline-none focus:border-[#E50914] transition-colors cursor-pointer"
                        >
                            <span id="cat-dropdown-selected-label" class="truncate text-left">
                                {{ $categories->first()?->name ?? 'เลือกหมวดหมู่' }}
                            </span>
                            <svg class="w-4 h-4 text-slate-500 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                <polyline points="6 9 12 15 18 9"></polyline>
                            </svg>
                        </button>

                        <div
                            id="cat-dropdown-panel"
                            class="hidden absolute right-0 left-0 sm:left-auto mt-1.5 z-50 bg-white rounded-2xl border border-slate-200 shadow-2xl overflow-hidden w-full sm:w-[300px] max-w-[calc(100vw-3rem)]"
                        >
                            <!-- Quick Add New Category Input -->
                            <div class="p-2 bg-slate-50 border-b border-slate-200/90 flex items-center gap-1.5" onclick="event.stopPropagation()">
                                <input
                                    type="text"
                                    id="cat-dropdown-new-input"
                                    placeholder="พิมพ์เพิ่มหมวดหมู่ใหม่..."
                                    onkeydown="if (event.key === 'Enter') { event.preventDefault(); createCategoryFromInlineDropdown(); }"
                                    class="flex-1 min-w-0 px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 text-xs font-medium text-slate-800 focus:outline-none focus:border-[#E50914]"
                                >
                                <button
                                    type="button"
                                    id="cat-dropdown-add-btn"
                                    onclick="createCategoryFromInlineDropdown()"
                                    class="px-2.5 py-1.5 rounded-lg bg-[#E50914] hover:bg-[#C8102E] text-white text-xs font-bold shrink-0 cursor-pointer transition-colors whitespace-nowrap"
                                >
                                    + เพิ่ม
                                </button>
                            </div>

                            <!-- Category Options List -->
                            <div id="cat-dropdown-list" class="max-h-56 overflow-y-auto divide-y divide-slate-100">
                                <!-- Populated dynamically by renderCustomCategoryDropdownList() -->
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Material Group Selector Row -->
            <div>
                <label class="text-xs font-bold text-slate-700 block mb-1">กลุ่มรายการหลัก (แถบกรองด้านบน)</label>
                <select
                    id="edit-mat-group"
                    name="material_group"
                    class="w-full px-3 py-2 rounded-xl bg-white border border-slate-200 text-sm font-medium text-slate-700 focus:outline-none focus:border-[#E50914]"
                >
                    @if(!empty($isTrustStore))
                        <option value="">อัตโนมัติ (จัดเข้า 2. วัตถุดิบรวม หรือ 3. บรรจุภัณฑ์ตามชื่อ)</option>
                        <option value="ingredients">2. วัตถุดิบรวม</option>
                        <option value="containers">3. บรรจุภัณฑ์</option>
                    @else
                        <option value="">อัตโนมัติ (จัดกลุ่มตามชื่อและหมวดหมู่)</option>
                        <option value="ingredients">1. วัตถุดิบ</option>
                        <option value="homemade">2. วัตถุดิบโฮมเมท</option>
                        <option value="meatballs">3. ลูกชิ้น</option>
                        <option value="containers">4. พาชนะและทั่วไป</option>
                    @endif
                </select>
            </div>

            <!-- Scan Aliases Section: ฝั่งซ้าย: ชื่อสำหรับสแกน • ฝั่งขวา: แสดงชื่อร้านที่สแกนตรงกัน -->
            <div class="p-3.5 rounded-2xl bg-[#F8FAFC] border border-slate-200/90 space-y-2.5">
                <div class="flex items-center justify-between gap-2">
                    <div class="min-w-0">
                        <label class="text-xs font-bold text-slate-800 flex items-center gap-1.5">
                            <span class="w-5 h-5 rounded-md bg-slate-100 text-slate-600 border border-slate-200/80 flex items-center justify-center shrink-0">
                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"></path>
                                    <line x1="7" y1="7" x2="7.01" y2="7"></line>
                                </svg>
                            </span>
                            <span class="text-[13px] font-bold text-slate-900">ชื่อสำหรับสแกน & ร้านค้าที่ตรงกัน</span>
                            <span class="text-[10px] font-semibold text-slate-400">(ใช้จับคู่บิล / ใบเสร็จ)</span>
                        </label>
                        <p class="text-[11px] text-slate-500 font-normal leading-tight mt-0.5">
                            แบ่ง 2 ฝั่ง — <strong>ฝั่งซ้าย:</strong> ชื่อสำหรับสแกนบนใบเสร็จ • <strong>ฝั่งขวา:</strong> แสดงชื่อร้านที่สแกนตรงกับชื่อไหนจะแสดงชื่อร้านนั้น เพื่อจับคู่ตรงเป๊ะ
                        </p>
                    </div>
                    <button
                        type="button"
                        onclick="addScanNameInputRow('', '')"
                        class="px-2.5 py-1.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 hover:text-slate-900 border border-slate-200 text-xs font-semibold inline-flex items-center gap-1.5 shadow-2xs transition-all cursor-pointer shrink-0"
                    >
                        <svg class="w-3.5 h-3.5 text-slate-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="12" y1="5" x2="12" y2="19"></line>
                            <line x1="5" y1="12" x2="19" y2="12"></line>
                        </svg>
                        <span>เพิ่มชื่อ</span>
                    </button>
                </div>

                <!-- Sub-labels for the 2 columns -->
                <div class="flex items-center gap-2 px-1 text-[11px] font-semibold text-slate-400">
                    <div class="flex-1 flex items-center gap-1">
                        <svg class="w-3 h-3 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="11" cy="11" r="8"></circle>
                            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                        </svg>
                        <span>ฝั่งซ้าย: ชื่อสำหรับสแกนบนใบเสร็จ</span>
                    </div>
                    <div class="w-44 sm:w-52 flex items-center gap-1">
                        <svg class="w-3 h-3 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                            <polyline points="9 22 9 12 15 12 15 22"></polyline>
                        </svg>
                        <span>ฝั่งขวา: ร้านที่สแกนตรงกัน</span>
                    </div>
                    <div class="w-7 text-center"></div>
                </div>

                <!-- Dynamic Container for Scan Name & Vendor input rows -->
                <div id="edit-mat-scan-names-container" class="space-y-1.5 pt-0.5">
                    <!-- Dynamic input rows with delete [✕] buttons inserted here -->
                </div>
            </div>

            <!-- Datalist for Vendors from Past Scanned Receipts Only -->
            <datalist id="vendor-presets-datalist">
                @foreach(($scannedVendorNames ?? collect()) as $svName)
                    <option value="{{ $svName }}">
                @endforeach
            </datalist>

            <!-- Unit & Reference Vendor Row -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="text-xs font-bold text-slate-700 block mb-1">หน่วยซื้อ <span class="text-[#E50914]">*</span></label>
                    <input
                        type="text"
                        id="edit-mat-unit"
                        name="purchase_unit"
                        required
                        placeholder="เช่น แพ็ก (500g), กิโลกรัม, ถุง"
                        class="w-full px-3.5 py-2 rounded-xl bg-white border border-slate-200 text-sm text-slate-800 focus:outline-none focus:border-[#E50914]"
                    >
                </div>

                <div>
                    <label class="text-xs font-bold text-slate-700 block mb-1">ร้านค้าอ้างอิง / ซัพพลายเออร์</label>
                    <input
                        type="text"
                        id="edit-mat-vendor"
                        name="default_vendor"
                        placeholder="เช่น สยามแม็คโคร, โลตัส, มายด์ฟู้ด"
                        class="w-full px-3.5 py-2 rounded-xl bg-white border border-slate-200 text-sm text-slate-800 focus:outline-none focus:border-[#E50914]"
                    >
                </div>
            </div>

            <!-- Price, Yield, Stick Cost Row -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 p-3.5 rounded-2xl bg-[#F4F6F9] border border-slate-200/80">
                <div>
                    <label class="text-[11.5px] font-bold text-slate-700 block mb-1">ราคาซื้อล่าสุด (฿)</label>
                    <input
                        type="number"
                        step="0.01"
                        min="0"
                        id="edit-mat-price"
                        name="latest_cost_price"
                        required
                        oninput="recalculateModalStickCost()"
                        class="w-full px-3 py-2 rounded-xl bg-white border border-slate-200 text-sm font-bold text-slate-900 focus:outline-none focus:border-[#E50914]"
                    >
                </div>

                <div>
                    <label class="text-[11.5px] font-bold text-slate-700 block mb-1">จำนวนไม้ที่ได้ / หน่วย</label>
                    <input
                        type="number"
                        step="0.01"
                        min="0.01"
                        id="edit-mat-yield"
                        name="yield_sticks_per_unit"
                        required
                        oninput="recalculateModalStickCost()"
                        class="w-full px-3 py-2 rounded-xl bg-white border border-slate-200 text-sm font-bold text-slate-900 focus:outline-none focus:border-[#E50914]"
                    >
                </div>

                <div>
                    <label class="text-[11.5px] font-bold text-[#E60023] block mb-1">ต้นทุนต่อไม้ (฿/ไม้)</label>
                    <input
                        type="number"
                        step="0.01"
                        min="0"
                        id="edit-mat-stick"
                        name="cost_per_stick"
                        required
                        oninput="recalculateModalProfit()"
                        class="w-full px-3 py-2 rounded-xl bg-white border border-rose-200 text-sm font-bold text-[#E60023] focus:outline-none focus:border-[#E50914]"
                    >
                </div>
            </div>

            <!-- Purchase Packs, Daily Sellable Stock & Expected Profit Row -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 p-3.5 rounded-2xl bg-[#F4F6F9] border border-slate-200/80">
                <div>
                    <label class="text-[11.5px] font-bold text-slate-700 block mb-1">จำนวนแพ็กที่สั่งซื้อ / วัน</label>
                    <input
                        type="number"
                        step="0.5"
                        min="0"
                        id="edit-mat-packs"
                        name="purchase_packs"
                        placeholder="เช่น 1, 2"
                        oninput="onModalPacksChanged()"
                        class="w-full px-3 py-2 rounded-xl bg-white border border-slate-200 text-sm font-bold text-slate-900 focus:outline-none focus:border-[#E50914]"
                    >
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="text-[11px] font-bold text-slate-700 block mb-1 truncate">สต๊อกไม้มีขาย</label>
                        <input
                            type="number"
                            step="1"
                            min="0"
                            id="edit-mat-sellable-sticks"
                            name="sellable_sticks"
                            placeholder="อัตโนมัติ"
                            oninput="recalculateModalProfit()"
                            class="w-full px-2.5 py-2 rounded-xl bg-white border border-slate-200 text-sm font-bold text-slate-900 focus:outline-none focus:border-[#E50914]"
                        >
                    </div>
                    <div>
                        <label class="text-[11px] font-bold text-sky-700 block mb-1 truncate">ขายได้/วัน</label>
                        <input
                            type="text"
                            id="edit-mat-sold-today"
                            readonly
                            value="0"
                            class="w-full px-2.5 py-2 rounded-xl bg-sky-50/70 border border-sky-200 text-sm font-bold text-sky-800 focus:outline-none cursor-default"
                        >
                    </div>
                </div>

                <div>
                    <label class="text-[11.5px] font-bold text-emerald-700 block mb-1">กำไรรวมที่คาดการณ์ (฿)</label>
                    <input
                        type="text"
                        id="edit-mat-expected-profit"
                        readonly
                        value="0.00"
                        class="w-full px-3 py-2 rounded-xl bg-emerald-50/70 border border-emerald-200 text-sm font-bold text-emerald-700 focus:outline-none cursor-default"
                    >
                </div>
            </div>

            <!-- Selling Price Row (ต่อด้านล่าง ตรงตามภาพที่ 2 เป๊ะๆ) -->
            <div class="w-full sm:max-w-[210px]">
                <label class="text-[11.5px] font-bold text-[#101114] block mb-1">ราคาขายต่อไม้ (฿/ไม้)</label>
                <input
                    type="number"
                    step="1"
                    min="0"
                    id="edit-mat-selling-price"
                    name="selling_price"
                    placeholder="เช่น 15, 20"
                    oninput="recalculateModalProfit()"
                    class="w-full px-3 py-2 rounded-xl bg-white border border-slate-300 text-sm font-bold text-[#101114] focus:outline-none focus:border-[#E50914]"
                >
            </div>

            <!-- Record Price Change Checkbox -->
            <label class="flex items-center gap-2.5 text-xs text-slate-600 cursor-pointer select-none pt-1">
                <input
                    type="checkbox"
                    id="edit-mat-record-history"
                    name="record_history"
                    value="1"
                    checked
                    class="w-4 h-4 rounded text-[#E50914] focus:ring-[#E50914]"
                >
                <span>หากมีการเปลี่ยนราคาซื้อ ให้บันทึกเป็นประวัติราคาใหม่และคำนวณป้าย <strong>▲ ขึ้น / ▼ ลด</strong> อัตโนมัติ</span>
            </label>

            <!-- Footer Actions -->
            <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2.5">
                <button
                    type="button"
                    onclick="closeMaterialEditModal()"
                    class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold cursor-pointer"
                >
                    ยกเลิก
                </button>
                <button
                    type="submit"
                    id="edit-mat-submit-btn"
                    class="px-5 py-2.5 rounded-xl bg-[#E50914] hover:bg-[#C8102E] text-white text-xs font-bold shadow-md shadow-[#E50914]/25 inline-flex items-center gap-2 cursor-pointer transition-all"
                >
                    <svg class="w-3.5 h-3.5 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path>
                        <polyline points="17 21 17 13 7 13 7 21"></polyline>
                        <polyline points="7 3 7 8 15 8"></polyline>
                    </svg>
                    <span>บันทึกการแก้ไขรายการ</span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- 7. POPUP 2: HERO COVER IMAGE & BANNER INFO EDIT MODAL (ป๊อปอัปแก้ไขภาพปกส่วนหัวตามภาพตัวอย่างที่ 2) -->
<div
    id="hero-edit-modal"
    class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/65 backdrop-blur-xs p-4 overflow-y-auto"
    onclick="if(event.target === this) closeHeroEditModal()"
>
    <div class="pt-modal-compact-2 bg-white rounded-[24px] max-w-xl w-full shadow-2xl border border-slate-100 overflow-hidden my-auto">
        <!-- Modal Header -->
        <div class="px-6 py-4 bg-gradient-to-r from-[#3E0206] via-[#8B0912] to-[#3E0206] text-white flex items-center justify-between gap-3">
            <div class="flex items-center gap-2.5">
                <span class="w-9 h-9 rounded-xl bg-white/15 flex items-center justify-center">
                    <svg class="w-5 h-5 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round">
                        <line x1="4" y1="6" x2="20" y2="6"></line>
                        <line x1="4" y1="12" x2="20" y2="12"></line>
                        <line x1="4" y1="18" x2="20" y2="18"></line>
                    </svg>
                </span>
                <div>
                    <h3 class="text-[17px] font-bold leading-snug">แก้ไขภาพปกและแบนเนอร์ส่วนหัว</h3>
                    <p class="text-[11.5px] text-rose-100/85 font-normal">เปลี่ยนภาพปกหม่าล่าสตรีทด้านบนสุด และแก้ไขข้อความกล่องข้อมูลด้านขวา</p>
                </div>
            </div>
            <button
                type="button"
                onclick="closeHeroEditModal()"
                class="w-8 h-8 rounded-full bg-white/15 hover:bg-white/25 text-white flex items-center justify-center shrink-0 cursor-pointer"
            >
                ✕
            </button>
        </div>

        <!-- Hero Edit Form -->
        <form id="hero-edit-form" onsubmit="submitHeroEditForm(event)" class="p-6 space-y-4">
            <!-- Cover Preview -->
            <div class="space-y-2">
                <label class="text-xs font-bold text-slate-700 block">ตัวอย่างภาพปกปัจจุบัน</label>
                <div class="w-full h-[145px] rounded-2xl overflow-hidden bg-gradient-to-r from-[#3E0206] via-[#8B0912] to-[#3E0206] border border-slate-200 shadow-inner flex items-center justify-center">
                    <img
                        id="edit-hero-preview-img"
                        src="{{ $heroImage }}"
                        alt="Hero Cover Preview"
                        class="w-full h-full object-cover object-left"
                    >
                </div>
            </div>

            <!-- Upload or URL -->
            <div class="p-4 rounded-2xl bg-[#F8F9FB] border border-slate-200/80 space-y-3">
                <div class="flex flex-wrap items-center gap-2">
                    <label class="px-4 py-2 rounded-xl bg-[#E50914] hover:bg-[#C8102E] text-white text-xs font-semibold cursor-pointer inline-flex items-center gap-1.5 shadow-2xs transition-all">
                        <span>🖼️ อัปโหลดภาพปกใหม่จากเครื่อง</span>
                        <input
                            type="file"
                            id="edit-hero-file-input"
                            name="hero_image_file"
                            accept="image/*"
                            onchange="previewHeroUploadFile(this)"
                            class="hidden"
                        >
                    </label>

                    <button
                        type="button"
                        onclick="selectPresetHeroImage('{{ asset('assets/ingredients/hero-price-art-left.png') }}')"
                        class="px-3 py-2 rounded-xl bg-white border border-slate-200 hover:border-[#E50914] text-slate-700 text-xs font-medium cursor-pointer transition-all"
                    >
                        ใช้ภาพปกต้นฉบับ
                    </button>

                    <button
                        type="button"
                        onclick="selectPresetHeroImage('{{ asset('assets/brand/hero-mala.png') }}')"
                        class="px-3 py-2 rounded-xl bg-white border border-slate-200 hover:border-[#E50914] text-slate-700 text-xs font-medium cursor-pointer transition-all"
                    >
                        ใช้ภาพปกหม่าล่าเสียบไม้
                    </button>
                </div>

                <div>
                    <label class="text-[11px] font-medium text-slate-500 block mb-1">หรือระบุลิงก์ภาพปก (Image URL):</label>
                    <input
                        type="text"
                        id="edit-hero-image-url"
                        name="hero_image_url"
                        value="{{ $heroImage }}"
                        oninput="document.getElementById('edit-hero-preview-img').src = this.value"
                        class="w-full px-3.5 py-2 rounded-xl bg-white border border-slate-200 text-xs text-slate-700 focus:outline-none focus:border-[#E50914]"
                    >
                </div>
            </div>

            <!-- Right Info Card Title & Subtitle -->
            <div class="space-y-3">
                <div>
                    <label class="text-xs font-bold text-slate-700 block mb-1">หัวข้อกล่องข้อมูลด้านขวา</label>
                    <input
                        type="text"
                        id="edit-hero-title"
                        name="hero_title"
                        value="{{ $heroTitle }}"
                        class="w-full px-3.5 py-2 rounded-xl bg-white border border-slate-200 text-sm font-semibold text-slate-800 focus:outline-none focus:border-[#E50914]"
                    >
                </div>

                <div>
                    <label class="text-xs font-bold text-slate-700 block mb-1">คำอธิบายย่อย</label>
                    <textarea
                        id="edit-hero-subtitle"
                        name="hero_subtitle"
                        rows="2"
                        class="w-full px-3.5 py-2 rounded-xl bg-white border border-slate-200 text-xs text-slate-700 focus:outline-none focus:border-[#E50914]"
                    >{{ $heroSubtitle }}</textarea>
                </div>
            </div>

            <!-- Footer Actions -->
            <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2.5">
                <button
                    type="button"
                    onclick="closeHeroEditModal()"
                    class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold cursor-pointer"
                >
                    ยกเลิก
                </button>
                <button
                    type="submit"
                    id="edit-hero-submit-btn"
                    class="px-5 py-2.5 rounded-xl bg-[#E50914] hover:bg-[#C8102E] text-white text-xs font-bold shadow-md shadow-[#E50914]/25 inline-flex items-center gap-2 cursor-pointer transition-all"
                >
                    <span>💾 บันทึกภาพปกและข้อมูล</span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- 8. POPUP 3: CREATE NEW CATEGORY MODAL (ป๊อปอัปสร้างแถบหมวดหมู่ใหม่และใส่รูปภาพ) -->
<div
    id="category-create-modal"
    class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/65 backdrop-blur-xs p-4 overflow-y-auto"
    onclick="if(event.target === this) closeCreateCategoryModal()"
>
    <div class="pt-modal-compact-2 bg-white rounded-[24px] max-w-lg w-full shadow-2xl border border-slate-100 overflow-hidden my-auto animate-in fade-in zoom-in-95 duration-150">
        <!-- Header -->
        <div class="px-6 py-4 bg-gradient-to-r from-[#8B0912] via-[#B91C1C] to-[#E50914] text-white flex items-center justify-between gap-3">
            <div class="flex items-center gap-2.5">
                <span class="w-9 h-9 rounded-xl bg-white/15 flex items-center justify-center">
                    <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/>
                    </svg>
                </span>
                <div>
                    <h3 class="text-[17px] font-bold leading-snug">สร้างแถบหมวดหมู่ใหม่</h3>
                    <p class="text-[11.5px] text-rose-100/90 font-normal">เพิ่มแถบหมวดหมู่สำหรับจัดกลุ่มวัตถุดิบและเมนูในร้าน</p>
                </div>
            </div>
            <button
                type="button"
                onclick="closeCreateCategoryModal()"
                class="w-8 h-8 rounded-full bg-white/15 hover:bg-white/25 text-white flex items-center justify-center shrink-0 cursor-pointer transition"
            >
                ✕
            </button>
        </div>

        <!-- Form -->
        <form id="category-create-form" onsubmit="submitCreateCategoryForm(event)" class="p-6 space-y-4">
            @csrf

            <!-- Category Image Preview & Upload -->
            <div class="p-4 rounded-2xl bg-[#F8F9FB] border border-slate-200/80 space-y-3">
                <div class="flex items-center gap-3.5">
                    <div class="w-16 h-16 rounded-full overflow-hidden bg-white border-2 border-slate-200 shadow-xs shrink-0 relative flex items-center justify-center">
                        <img
                            id="create-cat-preview-img"
                            src="{{ asset('assets/categories/all.png') }}"
                            alt="Category Preview"
                            class="w-full h-full object-cover"
                        >
                    </div>
                    <div class="flex-1 min-w-0 space-y-1.5">
                        <label class="text-xs font-bold text-slate-700 block">รูปภาพไอคอนหมวดหมู่ (1:1)</label>
                        <div class="flex flex-wrap items-center gap-2">
                            <label class="px-3 py-1.5 rounded-xl bg-[#E50914] hover:bg-[#C8102E] text-white text-xs font-semibold cursor-pointer inline-flex items-center gap-1.5 shadow-2xs transition-all">
                                <span>📷 เลือกภาพจากเครื่อง</span>
                                <input
                                    type="file"
                                    id="create-cat-file-input"
                                    name="category_image"
                                    accept="image/*"
                                    onchange="previewCategoryUploadFile(this)"
                                    class="hidden"
                                >
                            </label>
                            <input
                                type="text"
                                id="create-cat-image-url"
                                name="category_image_url"
                                oninput="updateCategoryPreviewFromUrl(this.value)"
                                placeholder="หรือวางลิงก์รูปภาพ (URL)..."
                                class="flex-1 min-w-[150px] px-3 py-1.5 rounded-xl bg-white border border-slate-200 text-xs text-slate-700 focus:outline-none focus:border-[#E50914]"
                            >
                        </div>
                    </div>
                </div>

                <!-- Preset Category Icons Quick Picker -->
                <div>
                    <span class="text-[11px] text-slate-400 block mb-1.5">หรือเลือกรูปหมวดหมู่ตัวอย่าง:</span>
                    <div class="flex items-center gap-2 overflow-x-auto no-scrollbar py-1">
                        @php
                            $catPresets = [
                                ['url' => asset('assets/categories/beef.png'), 'label' => 'เนื้อโคขุน'],
                                ['url' => asset('assets/categories/pork-chicken.png'), 'label' => 'หมู & ไก่'],
                                ['url' => asset('assets/categories/meatballs.png'), 'label' => 'ลูกชิ้น'],
                                ['url' => asset('assets/categories/vegetables.png'), 'label' => 'ผักสด'],
                                ['url' => asset('assets/categories/tofu.png'), 'label' => 'เต้าหู้'],
                                ['url' => asset('assets/categories/snacks.png'), 'label' => 'ของทานเล่น'],
                                ['url' => asset('assets/categories/drinks.png'), 'label' => 'เครื่องดื่ม'],
                                ['url' => asset('assets/categories/all.png'), 'label' => 'รวม'],
                            ];
                        @endphp
                        @foreach($catPresets as $preset)
                            <button
                                type="button"
                                onclick="selectPresetCategoryImage('{{ $preset['url'] }}')"
                                title="{{ $preset['label'] }}"
                                class="w-10 h-10 rounded-full overflow-hidden border-2 border-slate-200 hover:border-[#E50914] shrink-0 transition-all cursor-pointer hover:scale-105 shadow-2xs"
                            >
                                <img src="{{ $preset['url'] }}" alt="{{ $preset['label'] }}" class="w-full h-full object-cover">
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- Category Name -->
            <div>
                <label class="text-xs font-bold text-slate-700 block mb-1">ชื่อแถบหมวดหมู่ <span class="text-[#E50914]">*</span></label>
                <input
                    type="text"
                    id="create-cat-name"
                    name="name"
                    required
                    placeholder="เช่น ซีฟู้ด & อาหารทะเล, น้ำซุป, เส้นและวุ้นเส้น..."
                    oninput="autoGenerateCategorySlug(this.value)"
                    class="w-full px-3.5 py-2.5 rounded-xl bg-white border border-slate-200 text-sm font-semibold text-slate-800 focus:outline-none focus:border-[#E50914] shadow-2xs"
                >
            </div>

            <!-- Category Slug (English identifier) -->
            <div>
                <label class="text-xs font-bold text-slate-700 block mb-1">รหัสหมวดหมู่ (Slug / ภาษาอังกฤษ)</label>
                <input
                    type="text"
                    id="create-cat-slug"
                    name="slug"
                    placeholder="เช่น seafood, soup, noodles..."
                    class="w-full px-3.5 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs font-mono text-slate-600 focus:outline-none focus:border-[#E50914]"
                >
                <p class="text-[11px] text-slate-400 mt-0.5">ใช้สำหรับอ้างอิงรหัสหมวดหมู่ (ระบบจะสร้างให้อัตโนมัติหากเว้นว่าง)</p>
            </div>

            <!-- Approval Checkbox Toggle (ปุ่มติ๊กถูกอนุมัติแสดงผล: สั่งออนไลน์ & แคชเชียร์) -->
            <div class="p-3.5 rounded-2xl bg-emerald-50/90 border border-emerald-200/90 flex items-center justify-between gap-3 shadow-2xs">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="w-9 h-9 rounded-xl bg-emerald-600 text-white flex items-center justify-center shrink-0 shadow-xs">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/>
                        </svg>
                    </span>
                    <div>
                        <div class="text-[13px] font-bold text-emerald-950 flex items-center gap-1.5">
                            <span>อนุมัติแสดงผล (สั่งออนไลน์ & แคชเชียร์)</span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-200/70 text-emerald-900">แนะนำ</span>
                        </div>
                        <div class="text-[11.5px] text-emerald-800 leading-tight mt-0.5">
                            เมื่อติ๊กถูก ทุกรายการในแถบหมวดหมู่นี้จะแสดงในหน้าสั่งออนไลน์และหน้าแคชเชียร์ทันที
                        </div>
                    </div>
                </div>
                <label class="relative inline-flex items-center cursor-pointer shrink-0">
                    <input type="checkbox" id="create-cat-is-active" name="is_active" value="1" checked class="sr-only peer">
                    <div class="w-12 h-6.5 bg-slate-300 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2.5px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5.5 after:w-5.5 after:transition-all peer-checked:bg-emerald-600 shadow-inner"></div>
                </label>
            </div>

            <!-- Action Buttons -->
            <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-slate-100">
                <button
                    type="button"
                    onclick="closeCreateCategoryModal()"
                    class="px-4 py-2.5 rounded-xl border border-slate-200 hover:bg-slate-100 text-slate-700 text-xs font-semibold cursor-pointer transition"
                >
                    ยกเลิก
                </button>
                <button
                    type="submit"
                    id="btn-save-category"
                    class="px-5 py-2.5 rounded-xl bg-[#E50914] hover:bg-[#C8102E] text-white text-xs font-bold cursor-pointer transition shadow-xs flex items-center gap-1.5"
                >
                    <span>💾 บันทึกแถบหมวดหมู่</span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- 9.5. INLINE CATEGORY DELETE CONFIRMATION MODAL -->
<div
    id="cat-delete-confirm-modal"
    class="fixed inset-0 z-[70] hidden items-center justify-center bg-slate-900/65 backdrop-blur-xs p-4"
    onclick="if(event.target === this) closeCategoryDeleteConfirmModal()"
>
    <div class="pt-modal-compact-2 bg-white rounded-[22px] max-w-sm w-full shadow-2xl border border-slate-100 overflow-hidden p-5 space-y-4">
        <div class="flex items-start gap-3">
            <div class="w-10 h-10 rounded-xl bg-rose-100 text-[#E50914] flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                </svg>
            </div>
            <div class="min-w-0 flex-1">
                <h4 class="text-[15px] font-bold text-slate-900">ยืนยันลบประเภทนี้ใช่หรือไม่?</h4>
                <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                    คุณกำลังจะลบประเภท <strong id="cat-delete-confirm-name" class="text-[#E50914]"></strong> ออกจากระบบ (รายการวัตถุดิบในประเภทนี้จะถูกย้ายไปยังประเภทอื่นอัตโนมัติ)
                </p>
            </div>
        </div>
        <div class="flex items-center justify-end gap-2 pt-1">
            <button
                type="button"
                onclick="closeCategoryDeleteConfirmModal()"
                class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold cursor-pointer transition-colors"
            >
                ยกเลิก
            </button>
            <button
                type="button"
                id="btn-confirm-delete-category-inline"
                onclick="confirmInlineCategoryDelete()"
                class="px-4 py-2 rounded-xl bg-[#E50914] hover:bg-[#C8102E] text-white text-xs font-bold shadow-sm cursor-pointer transition-colors"
            >
                ยืนยันลบประเภทนี้
            </button>
        </div>
    </div>
</div>

<!-- 9. POPUP 4: EDIT CATEGORY MODAL (ป๊อปอัปแก้ไขแถบหมวดหมู่: แก้ไขข้อความ รูปภาพ และอนุมัติแสดงผล) -->
<div
    id="category-edit-modal"
    class="fixed inset-0 z-[60] hidden items-center justify-center bg-slate-900/65 backdrop-blur-xs p-4 overflow-y-auto"
    onclick="if(event.target === this) closeEditCategoryModal()"
>
    <div class="pt-modal-compact-2 bg-white rounded-[24px] max-w-lg w-full shadow-2xl border border-slate-100 overflow-hidden my-auto animate-in fade-in zoom-in-95 duration-150">
        <!-- Header -->
        <div class="px-6 py-4 bg-gradient-to-r from-[#8B0912] via-[#B91C1C] to-[#E50914] text-white flex items-center justify-between gap-3">
            <div class="flex items-center gap-2.5">
                <span class="w-9 h-9 rounded-xl bg-white/15 flex items-center justify-center">
                    <svg class="w-5 h-5 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                        <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                    </svg>
                </span>
                <div>
                    <h3 class="text-[17px] font-bold leading-snug">แก้ไขแถบหมวดหมู่</h3>
                    <p class="text-[11.5px] text-rose-100/90 font-normal">แก้ไขข้อความชื่อหมวดหมู่ รหัส รูปภาพไอคอน และการแสดงผล</p>
                </div>
            </div>
            <button
                type="button"
                onclick="closeEditCategoryModal()"
                class="w-8 h-8 rounded-full bg-white/15 hover:bg-white/25 text-white flex items-center justify-center shrink-0 cursor-pointer transition"
            >
                ✕
            </button>
        </div>

        <!-- Form -->
        <form id="category-edit-form" onsubmit="submitEditCategoryForm(event)" class="p-6 space-y-4">
            @csrf
            <input type="hidden" id="edit-cat-target-slug" name="target_slug">

            <!-- Category Image Preview & Upload -->
            <div class="p-4 rounded-2xl bg-[#F8F9FB] border border-slate-200/80 space-y-3">
                <div class="flex items-center gap-3.5">
                    <div class="w-16 h-16 rounded-full overflow-hidden bg-white border-2 border-slate-200 shadow-xs shrink-0 relative flex items-center justify-center">
                        <img
                            id="edit-cat-preview-img"
                            src="{{ asset('assets/categories/all.png') }}"
                            alt="Category Preview"
                            class="w-full h-full object-cover"
                        >
                    </div>
                    <div class="flex-1 min-w-0 space-y-1.5">
                        <label class="text-xs font-bold text-slate-700 block">รูปภาพไอคอนหมวดหมู่ (1:1)</label>
                        <div class="flex flex-wrap items-center gap-2">
                            <label class="px-3 py-1.5 rounded-xl bg-[#E50914] hover:bg-[#C8102E] text-white text-xs font-semibold cursor-pointer inline-flex items-center gap-1.5 shadow-2xs transition-all">
                                <span>📷 เลือกภาพจากเครื่อง</span>
                                <input
                                    type="file"
                                    id="edit-cat-file-input"
                                    name="category_image"
                                    accept="image/*"
                                    onchange="previewEditCategoryUploadFile(this)"
                                    class="hidden"
                                >
                            </label>
                            <input
                                type="text"
                                id="edit-cat-image-url"
                                name="category_image_url"
                                oninput="updateEditCategoryPreviewFromUrl(this.value)"
                                placeholder="หรือวางลิงก์รูปภาพ (URL)..."
                                class="flex-1 min-w-[150px] px-3 py-1.5 rounded-xl bg-white border border-slate-200 text-xs text-slate-700 focus:outline-none focus:border-[#E50914]"
                            >
                        </div>
                    </div>
                </div>

                <!-- Preset Category Icons Quick Picker -->
                <div>
                    <span class="text-[11px] text-slate-400 block mb-1.5">หรือเลือกรูปหมวดหมู่ตัวอย่าง:</span>
                    <div class="flex items-center gap-2 overflow-x-auto no-scrollbar py-1">
                        @foreach($catPresets as $preset)
                            <button
                                type="button"
                                onclick="selectEditPresetCategoryImage('{{ $preset['url'] }}')"
                                title="{{ $preset['label'] }}"
                                class="w-10 h-10 rounded-full overflow-hidden border-2 border-slate-200 hover:border-[#E50914] shrink-0 transition-all cursor-pointer hover:scale-105 shadow-2xs"
                            >
                                <img src="{{ $preset['url'] }}" alt="{{ $preset['label'] }}" class="w-full h-full object-cover">
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- Category Name -->
            <div>
                <label class="text-xs font-bold text-slate-700 block mb-1">ชื่อแถบหมวดหมู่ <span class="text-[#E50914]">*</span></label>
                <input
                    type="text"
                    id="edit-cat-name"
                    name="name"
                    required
                    placeholder="เช่น ซีฟู้ด & อาหารทะเล, น้ำซุป, เส้นและวุ้นเส้น..."
                    class="w-full px-3.5 py-2.5 rounded-xl bg-white border border-slate-200 text-sm font-semibold text-slate-800 focus:outline-none focus:border-[#E50914] shadow-2xs"
                >
            </div>

            <!-- Category Slug (English identifier) -->
            <div>
                <label class="text-xs font-bold text-slate-700 block mb-1">รหัสหมวดหมู่ (Slug / ภาษาอังกฤษ)</label>
                <input
                    type="text"
                    id="edit-cat-slug"
                    name="slug"
                    placeholder="เช่น seafood, soup, noodles..."
                    class="w-full px-3.5 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs font-mono text-slate-600 focus:outline-none focus:border-[#E50914]"
                >
                <p class="text-[11px] text-slate-400 mt-0.5">ใช้สำหรับอ้างอิงรหัสหมวดหมู่</p>
            </div>

            <!-- Approval Checkbox Toggle (ปุ่มติ๊กถูกอนุมัติแสดงผล: สั่งออนไลน์ & แคชเชียร์) -->
            <div class="p-3.5 rounded-2xl bg-emerald-50/90 border border-emerald-200/90 flex items-center justify-between gap-3 shadow-2xs">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="w-9 h-9 rounded-xl bg-emerald-600 text-white flex items-center justify-center shrink-0 shadow-xs">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/>
                        </svg>
                    </span>
                    <div>
                        <div class="text-[13px] font-bold text-emerald-950 flex items-center gap-1.5">
                            <span>อนุมัติแสดงผล (สั่งออนไลน์ & แคชเชียร์)</span>
                        </div>
                        <div class="text-[11.5px] text-emerald-800 leading-tight mt-0.5">
                            เมื่อติ๊กถูก ทุกรายการในแถบหมวดหมู่นี้จะแสดงในหน้าสั่งออนไลน์และหน้าแคชเชียร์
                        </div>
                    </div>
                </div>
                <label class="relative inline-flex items-center cursor-pointer shrink-0">
                    <input type="checkbox" id="edit-cat-is-active" name="is_active" value="1" class="sr-only peer">
                    <div class="w-12 h-6.5 bg-slate-300 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2.5px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5.5 after:w-5.5 after:transition-all peer-checked:bg-emerald-600 shadow-inner"></div>
                </label>
            </div>

            <!-- Action Buttons -->
            <div class="flex items-center justify-between gap-2.5 pt-3 border-t border-slate-100">
                <button
                    type="button"
                    onclick="confirmDeleteCurrentEditCategory()"
                    class="px-3.5 py-2.5 rounded-xl border border-rose-200 hover:bg-rose-50 text-rose-600 text-xs font-semibold cursor-pointer transition flex items-center gap-1.5"
                >
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="3 6 5 6 21 6"></polyline>
                        <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                    </svg>
                    <span>ลบหมวดหมู่นี้</span>
                </button>

                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        onclick="closeEditCategoryModal()"
                        class="px-4 py-2.5 rounded-xl border border-slate-200 hover:bg-slate-100 text-slate-700 text-xs font-semibold cursor-pointer transition"
                    >
                        ยกเลิก
                    </button>
                    <button
                        type="submit"
                        id="btn-update-category"
                        class="px-5 py-2.5 rounded-xl bg-[#E50914] hover:bg-[#C8102E] text-white text-xs font-bold cursor-pointer transition shadow-xs flex items-center gap-1.5"
                    >
                        <span>💾 บันทึกการแก้ไข</span>
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Master Options Dropdown Menu for Sticky Bar ☰ Button (Fixed positioned, avoids overflow clipping) -->
<div
    id="master-options-dropdown"
    class="hidden fixed w-60 rounded-2xl bg-white shadow-2xl border border-slate-200/90 py-1.5 animate-in fade-in zoom-in-95 duration-100"
    style="z-index: 99999;"
>
    <div class="px-3.5 py-1.5 text-[11px] font-bold text-slate-400 border-b border-slate-100 truncate">
        ตัวเลือกจัดการรายการ (☰)
    </div>
    <button
        type="button"
        onclick="chooseMasterOption('edit')"
        class="w-full px-3.5 py-2.5 text-left text-xs font-semibold text-slate-700 hover:bg-rose-50 hover:text-[#E50914] flex items-center gap-2.5 transition cursor-pointer"
    >
        <span class="w-7 h-7 rounded-lg bg-rose-50 text-[#E50914] flex items-center justify-center shrink-0">
            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
            </svg>
        </span>
        <div>
            <span class="block font-bold">แก้ไขรายการ</span>
            <span class="block text-[10.5px] font-normal text-slate-400">เปิดโหมดแก้ไขข้อมูลและภาพปก</span>
        </div>
    </button>

    <button
        type="button"
        onclick="chooseMasterOption('delete')"
        class="w-full px-3.5 py-2.5 text-left text-xs font-semibold text-rose-600 hover:bg-rose-50 hover:text-rose-700 flex items-center gap-2.5 transition cursor-pointer border-t border-slate-100"
    >
        <span class="w-7 h-7 rounded-lg bg-rose-100 text-rose-600 flex items-center justify-center shrink-0">
            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="3 6 5 6 21 6"></polyline>
                <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                <line x1="10" y1="11" x2="10" y2="17"></line>
                <line x1="14" y1="11" x2="14" y2="17"></line>
            </svg>
        </span>
        <div>
            <span class="block font-bold">ลบรายการ</span>
            <span class="block text-[10.5px] font-normal text-slate-400">เลือกหลายรายการแล้วลบพร้อมกัน</span>
        </div>
    </button>
</div>

<!-- Contextual Dropdown Menu for Individual Card ☰ Button -->
<div
    id="card-options-dropdown"
    class="hidden fixed z-50 w-52 rounded-2xl bg-white shadow-2xl border border-slate-200/90 py-1.5 animate-in fade-in zoom-in-95 duration-100"
>
    <div class="px-3.5 py-1.5 text-[11px] font-bold text-slate-400 border-b border-slate-100 truncate" id="card-dropdown-title">
        จัดการรายการ
    </div>
    <button
        type="button"
        id="card-dropdown-edit-btn"
        class="w-full px-3.5 py-2 text-left text-xs font-semibold text-slate-700 hover:bg-rose-50 hover:text-[#E50914] flex items-center gap-2.5 transition cursor-pointer"
    >
        <span class="w-6 h-6 rounded-lg bg-rose-50 text-[#E50914] flex items-center justify-center shrink-0">
            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
            </svg>
        </span>
        <span>แก้ไขรายการนี้</span>
    </button>
    <button
        type="button"
        id="card-dropdown-delete-btn"
        class="w-full px-3.5 py-2 text-left text-xs font-semibold text-rose-600 hover:bg-rose-50 hover:text-rose-700 flex items-center gap-2.5 transition cursor-pointer border-t border-slate-100"
    >
        <span class="w-6 h-6 rounded-lg bg-rose-100 text-rose-600 flex items-center justify-center shrink-0">
            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="3 6 5 6 21 6"></polyline>
                <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
            </svg>
        </span>
        <span>ลบรายการนี้</span>
    </button>
    <button
        type="button"
        id="card-dropdown-multidel-btn"
        class="w-full px-3.5 py-2 text-left text-xs font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-900 flex items-center gap-2.5 transition cursor-pointer border-t border-slate-100"
    >
        <span class="w-6 h-6 rounded-lg bg-slate-100 text-slate-600 flex items-center justify-center shrink-0">
            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="9 11 12 14 22 4"></polyline>
                <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path>
            </svg>
        </span>
        <span>เลือกหลายรายการเพื่อลบ</span>
    </button>
</div>

<!-- 9. FLOATING ACTION TOOLBAR FOR BATCH DELETE MODE -->
<div
    id="delete-mode-bar"
    class="hidden fixed bottom-6 left-1/2 -translate-x-1/2 z-40 bg-white/95 backdrop-blur-md border border-slate-300 shadow-2xl rounded-2xl px-4 sm:px-6 py-3 flex items-center gap-3 sm:gap-4 max-w-[95vw] animate-in slide-in-from-bottom-6 duration-200"
>
    <!-- Selected Count Badge -->
    <div class="flex items-center gap-2">
        <span class="w-7 h-7 sm:w-8 sm:h-8 rounded-xl bg-rose-100 text-[#E50914] flex items-center justify-center font-extrabold text-xs sm:text-sm">
            <span id="delete-selected-count">0</span>
        </span>
        <span class="text-xs sm:text-sm font-bold text-slate-800 whitespace-nowrap">
            รายการที่เลือก
        </span>
    </div>

    <div class="h-6 w-px bg-slate-200"></div>

    <!-- Select All / Deselect All Button -->
    <button
        type="button"
        id="btn-toggle-select-all"
        onclick="toggleSelectAllDeleteItems()"
        class="text-xs font-semibold text-slate-700 hover:text-slate-900 px-2.5 sm:px-3 py-1.5 rounded-xl hover:bg-slate-100 transition whitespace-nowrap cursor-pointer flex items-center gap-1.5"
    >
        <svg class="w-3.5 h-3.5 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <polyline points="9 11 12 14 22 4"></polyline>
            <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path>
        </svg>
        <span id="btn-toggle-select-all-text">เลือกทั้งหมด</span>
    </button>

    <!-- Confirm Delete Button -->
    <button
        type="button"
        id="btn-execute-delete"
        onclick="openDeleteConfirmModal()"
        disabled
        class="px-4 sm:px-5 py-2 rounded-xl bg-[#E50914] hover:bg-[#C8102E] disabled:bg-slate-200 disabled:text-slate-400 text-white text-xs font-bold shadow-md shadow-[#E50914]/25 inline-flex items-center gap-1.5 sm:gap-2 transition cursor-pointer disabled:cursor-not-allowed whitespace-nowrap"
    >
        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
            <polyline points="3 6 5 6 21 6"></polyline>
            <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
        </svg>
        <span>ลบรายการที่เลือก (<span id="btn-delete-count-inline">0</span>)</span>
    </button>

    <!-- Cancel / Back Button -->
    <button
        type="button"
        onclick="exitDeleteMode()"
        class="px-3 sm:px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition cursor-pointer whitespace-nowrap"
    >
        ยกเลิก / กลับ
    </button>
</div>

<!-- 10. POPUP 4: DELETE CONFIRMATION MODAL (ป๊อปอัปแจ้งเตือนให้ยืนยันการลบอีกครั้ง และกดกลับก็ได้) -->
<div
    id="mat-delete-confirm-modal"
    class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/65 backdrop-blur-xs p-4 overflow-y-auto"
    onclick="if(event.target === this) closeDeleteConfirmModal()"
>
    <div class="pt-modal-compact-2 bg-white rounded-[24px] max-w-md w-full shadow-2xl border border-slate-100 overflow-hidden my-auto animate-in fade-in zoom-in-95 duration-150">
        <!-- Header -->
        <div class="px-6 py-4 bg-gradient-to-r from-[#5A060C] via-[#8B0912] to-[#5A060C] text-white flex items-center justify-between gap-3">
            <div class="flex items-center gap-2.5">
                <span class="w-9 h-9 rounded-xl bg-white/15 flex items-center justify-center">
                    <svg class="w-5 h-5 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="3 6 5 6 21 6"></polyline>
                        <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                        <line x1="10" y1="11" x2="10" y2="17"></line>
                        <line x1="14" y1="11" x2="14" y2="17"></line>
                    </svg>
                </span>
                <div>
                    <h3 class="text-[17px] font-bold leading-snug">ยืนยันการลบรายการวัตถุดิบ</h3>
                    <p class="text-[11.5px] text-rose-100/85 font-normal">ตรวจสอบรายการก่อนยืนยัน หรือกดกลับได้</p>
                </div>
            </div>
            <button
                type="button"
                onclick="closeDeleteConfirmModal()"
                class="w-8 h-8 rounded-full bg-white/15 hover:bg-white/25 text-white flex items-center justify-center shrink-0 cursor-pointer transition"
            >
                ✕
            </button>
        </div>

        <!-- Body -->
        <div class="p-6 space-y-4">
            <div class="p-3.5 rounded-2xl bg-rose-50 border border-rose-100 space-y-1.5">
                <p class="text-xs font-bold text-slate-800">
                    คุณต้องการลบวัตถุดิบจำนวน <span id="confirm-delete-count" class="text-[#E50914] text-sm font-extrabold">0</span> รายการ ใช่หรือไม่?
                </p>
                <p class="text-[11px] text-slate-500 leading-relaxed">
                    ⚠️ ข้อมูลวัตถุดิบ ประวัติราคา และรายการสต็อกที่เกี่ยวข้องจะถูกนำออกจากระบบทันที
                </p>
            </div>

            <!-- Scrollable Item List -->
            <div>
                <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider block mb-1.5">รายการที่จะถูกลบ:</span>
                <div id="confirm-delete-items-list" class="max-h-52 overflow-y-auto space-y-2 pr-1 divide-y divide-slate-100">
                    <!-- Dynamically inserted by JS -->
                </div>
            </div>
        </div>

        <!-- Footer (กดกลับ หรือ ยืนยัน) -->
        <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 flex items-center justify-end gap-2.5">
            <button
                type="button"
                onclick="closeDeleteConfirmModal()"
                class="px-4 py-2.5 rounded-xl bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 text-xs font-semibold cursor-pointer transition"
            >
                ยกเลิก / กลับ
            </button>
            <button
                type="button"
                id="btn-confirm-delete-submit"
                onclick="submitDeleteMaterials()"
                class="px-5 py-2.5 rounded-xl bg-[#E50914] hover:bg-[#C8102E] text-white text-xs font-bold shadow-md shadow-[#E50914]/25 inline-flex items-center gap-2 cursor-pointer transition-all"
            >
                <svg class="w-3.5 h-3.5 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="3 6 5 6 21 6"></polyline>
                    <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                </svg>
                <span>ยืนยันลบรายการ</span>
            </button>
        </div>
    </div>
</div>

<!-- Trust Store Menu Edit Modal (☰) -->
<div
    id="trust-menu-edit-modal"
    class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/60 backdrop-blur-xs p-3 sm:p-5 overflow-y-auto"
    onclick="if(event.target === this) closeTrustMenuEditModal()"
>
    <div class="pt-modal-compact-2 bg-white rounded-[24px] max-w-2xl w-full shadow-2xl border border-slate-200 overflow-hidden my-auto">
        <!-- Dark Slate Header -->
        <div class="bg-slate-900 px-5 py-4 text-white flex items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-10 h-10 rounded-xl bg-white/10 border border-white/15 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M4 6h16M4 12h16M4 18h10"/>
                        <circle cx="18" cy="18" r="2"/>
                    </svg>
                </div>
                <div class="min-w-0">
                    <h3 id="trust-menu-edit-modal-title" class="text-[16px] font-bold leading-snug truncate">แก้ไขรายละเอียดเมนู & ประเภทตัวเลือก</h3>
                    <p class="text-[11.5px] text-slate-300 font-normal truncate">ปรับชื่อเมนู ราคา สต็อก รูปภาพ และตัวเลือกประจำเมนู (เช่น ความหวาน / ชนิดนม / รูปแบบ)</p>
                </div>
            </div>
            <button
                type="button"
                onclick="closeTrustMenuEditModal()"
                class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center cursor-pointer shrink-0 transition"
                aria-label="ปิดหน้าต่างแก้ไขเมนู"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <form id="trust-menu-edit-form" onsubmit="submitTrustMenuEditForm(event)" class="p-5 space-y-5 max-h-[82vh] overflow-y-auto">
            <input type="hidden" id="trust-menu-edit-id" value="">

            <!-- 1. Image + Core Fields -->
            <div class="grid grid-cols-1 sm:grid-cols-12 gap-4 items-start">
                <!-- Left: Photo & Upload -->
                <div class="sm:col-span-4 space-y-2">
                    <div class="relative aspect-square w-full max-w-[168px] mx-auto rounded-2xl overflow-hidden bg-slate-100 border border-slate-200 shadow-2xs">
                        <img
                            id="trust-menu-edit-img-preview"
                            src="{{ asset('assets/menu/food-fallback.svg') }}"
                            alt="ตัวอย่างรูปเมนู"
                            class="w-full h-full object-cover"
                            onerror="this.onerror=null;this.src='{{ asset('assets/menu/food-fallback.svg') }}';"
                        >
                    </div>
                    <label class="w-full flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl border border-slate-300 hover:border-slate-900 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 cursor-pointer transition">
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                            <polyline points="17 8 12 3 7 8"/>
                            <line x1="12" y1="3" x2="12" y2="15"/>
                        </svg>
                        <span>อัปโหลดรูปภาพใหม่</span>
                        <input type="file" id="trust-menu-edit-img-file" accept="image/*" class="hidden" onchange="handleTrustMenuImageFileSelect(this)">
                    </label>
                    <input
                        type="text"
                        id="trust-menu-edit-img-url"
                        placeholder="หรือวาง URL รูปภาพ..."
                        oninput="onTrustMenuImageUrlInput(this.value)"
                        class="w-full px-3 py-1.5 rounded-xl border border-slate-200 text-[11px] font-normal text-slate-700 focus:outline-none focus:border-slate-900"
                    >
                </div>

                <!-- Right: Main Menu Info -->
                <div class="sm:col-span-8 space-y-3">
                    <div>
                        <label for="trust-menu-edit-name" class="block text-xs font-semibold text-slate-700 mb-1">
                            ชื่อเมนู <span class="text-[#E50914]">*</span>
                        </label>
                        <input
                            type="text"
                            id="trust-menu-edit-name"
                            required
                            placeholder="ระบุชื่อเมนู..."
                            class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-sm font-semibold text-slate-900 focus:outline-none focus:border-slate-900"
                        >
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="trust-menu-edit-price" class="block text-xs font-semibold text-slate-700 mb-1">
                                ราคาขาย (บาท) <span class="text-[#E50914]">*</span>
                            </label>
                            <input
                                type="number"
                                step="0.01"
                                min="0"
                                id="trust-menu-edit-price"
                                required
                                class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-sm font-bold text-slate-900 focus:outline-none focus:border-slate-900"
                            >
                        </div>
                        <div>
                            <label for="trust-menu-edit-stock" class="block text-xs font-semibold text-slate-700 mb-1">
                                สต็อกคงเหลือ
                            </label>
                            <input
                                type="number"
                                min="0"
                                id="trust-menu-edit-stock"
                                class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-sm font-semibold text-slate-900 focus:outline-none focus:border-slate-900"
                            >
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 items-end">
                        <div>
                            <label for="trust-menu-edit-category" class="block text-xs font-semibold text-slate-700 mb-1">
                                หมวดหมู่เมนู <span class="text-[#E50914]">*</span>
                            </label>
                            <select
                                id="trust-menu-edit-category"
                                required
                                class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-800 bg-white focus:outline-none focus:border-slate-900"
                            >
                                @foreach($categories as $cOpt)
                                    <option value="{{ $cOpt->id }}">{{ $cOpt->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <label for="trust-menu-edit-available" class="flex items-center justify-between gap-3 px-3.5 py-2 rounded-xl border border-slate-200 bg-slate-50 hover:border-slate-300 cursor-pointer select-none transition">
                            <span class="text-xs font-semibold text-slate-800 flex items-center gap-1.5">
                                <span id="trust-menu-edit-avail-dot" class="w-2 h-2 rounded-full bg-emerald-500 transition-colors"></span>
                                <span>พร้อมขาย</span>
                            </span>
                            <span class="relative inline-flex items-center shrink-0">
                                <input type="checkbox" id="trust-menu-edit-available" checked onchange="syncTrustMenuAvailableSwitchUi()" class="sr-only peer">
                                <span class="w-[40px] h-[22px] bg-slate-300 peer-focus:outline-none rounded-full peer peer-checked:bg-emerald-500 transition-colors duration-200 after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-[18px] after:w-[18px] after:shadow-xs after:transition-transform after:duration-200 peer-checked:after:translate-x-[18px]"></span>
                            </span>
                        </label>
                    </div>

                    <div>
                        <label for="trust-menu-edit-description" class="block text-xs font-semibold text-slate-700 mb-1">
                            รายละเอียด / คำอธิบายเมนู
                        </label>
                        <textarea
                            id="trust-menu-edit-description"
                            rows="2"
                            placeholder="คำอธิบายสั้นๆ ของเมนู..."
                            class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-xs font-normal text-slate-800 focus:outline-none focus:border-slate-900"
                        ></textarea>
                    </div>
                </div>
            </div>

            <!-- 2. Dynamic Custom Option Groups Section -->
            <div class="pt-3 border-t border-slate-200 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h4 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                            <svg class="w-4 h-4 text-slate-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="3"/>
                                <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09a1.65 1.65 0 0 0-1-1.51 1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09a1.65 1.65 0 0 0 1.51-1 1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33h.09a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82v.09a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/>
                            </svg>
                            <span>ประเภทตัวเลือกประจำเมนู (แสดงป๊อปอัปเมื่อกดรายการใน POS)</span>
                        </h4>
                        <p class="text-[11px] text-slate-500 font-normal">แก้ไข เพิ่ม หรือลบหัวข้อตัวเลือกได้อิสระ เช่น ระดับความหวาน รูปแบบเครื่องดื่ม ชนิดนม ท็อปปิ้ง</p>
                    </div>
                    <button
                        type="button"
                        onclick="addTrustMenuOptionGroup()"
                        class="px-3 py-1.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold flex items-center gap-1.5 cursor-pointer transition shrink-0 shadow-2xs"
                    >
                        <span>+ เพิ่มประเภทตัวเลือกใหม่</span>
                    </button>
                </div>

                <!-- Quick Presets -->
                <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
                    <span class="text-slate-400 font-medium mr-1">เพิ่มเร็ว:</span>
                    <button type="button" onclick="addTrustPresetOptionGroup('sweetness')" class="px-2.5 py-1 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold cursor-pointer transition">+ ระดับความหวาน</button>
                    <button type="button" onclick="addTrustPresetOptionGroup('milk')" class="px-2.5 py-1 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold cursor-pointer transition">+ ชนิดนม</button>
                    <button type="button" onclick="addTrustPresetOptionGroup('toppings')" class="px-2.5 py-1 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold cursor-pointer transition">+ ท็อปปิ้ง / ช็อต</button>
                    <button type="button" onclick="addTrustPresetOptionGroup('size')" class="px-2.5 py-1 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold cursor-pointer transition">+ ขนาดแก้ว</button>
                </div>

                <div id="trust-menu-options-container" class="space-y-3"></div>
            </div>

            <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2.5">
                <button
                    type="button"
                    onclick="closeTrustMenuEditModal()"
                    class="px-4 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 cursor-pointer transition"
                >ยกเลิก</button>
                <button
                    type="submit"
                    id="trust-menu-edit-submit-btn"
                    class="px-5 py-2 rounded-xl bg-[#E50914] hover:bg-[#C8102E] text-white text-xs font-bold shadow-sm cursor-pointer transition"
                >บันทึกการแก้ไขเมนู</button>
            </div>
        </form>
    </div>
</div>

<!-- Toast Notification -->
<div
    id="price-toast"
    class="fixed bottom-5 right-5 z-50 hidden items-center gap-2.5 px-4 py-3 rounded-2xl bg-slate-900 text-white text-xs font-semibold shadow-xl border border-slate-700"
>
    <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
    <span id="price-toast-text">บันทึกข้อมูลเรียบร้อยแล้ว</span>
</div>

<script>
    let currentMatCategory = 'all';
    let currentPriceGridCols = 3;
    let isPriceEditMode = false;
    let activeDetailCardEl = null;
    let isDeleteMode = false;
    let selectedDeleteIds = new Set();
    let pendingDeleteIds = [];
    let cardActionTargetEl = null;

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';

    function showPriceToast(message) {
        const toast = document.getElementById('price-toast');
        const textEl = document.getElementById('price-toast-text');
        if (!toast || !textEl) return;
        textEl.textContent = message;
        toast.classList.remove('hidden');
        toast.classList.add('flex');
        clearTimeout(window.__priceToastTimer);
        window.__priceToastTimer = setTimeout(() => {
            toast.classList.add('hidden');
            toast.classList.remove('flex');
        }, 3200);
    }

    // Helper format ราคาซื้อล่าสุด: ถ้าไม่มีเศษ (.00) ให้ตัด .00 ออก ถ้ามีเศษ (.02, .030, .80) ให้แสดงตามจริง
    function formatLatestPrice(price) {
        const num = Number(price || 0);
        if (num % 1 === 0) {
            return num.toLocaleString('en-US');
        }
        const str = String(price);
        const parts = str.split('.');
        const dec = parts.length > 1 ? parts[1].length : 2;
        const decimals = Math.min(Math.max(2, dec), 4);
        return num.toLocaleString('en-US', { minimumFractionDigits: decimals, maximumFractionDigits: decimals });
    }

    // 1. Sticky bar shadow when scrolling
    window.addEventListener('scroll', () => {
        const bar = document.getElementById('price-sticky-bar');
        if (!bar) return;
        if (window.scrollY > 140) {
            bar.classList.add('is-pinned');
        } else {
            bar.classList.remove('is-pinned');
        }
    }, { passive: true });

    // Toggle Master Three-Lines (☰) Options Dropdown
    function toggleMasterOptionsMenu(event) {
        if (event) {
            event.stopPropagation();
            event.preventDefault();
        }
        const dropdown = document.getElementById('master-options-dropdown');
        const btn = document.getElementById('btn-toggle-edit-mode');
        if (!dropdown || !btn) return;

        if (!dropdown.classList.contains('hidden')) {
            dropdown.classList.add('hidden');
            return;
        }

        // Close card options dropdown if open
        const cardDropdown = document.getElementById('card-options-dropdown');
        if (cardDropdown) cardDropdown.classList.add('hidden');

        // Calculate fixed position below the ☰ button so it is NEVER clipped by overflow containers
        const rect = btn.getBoundingClientRect();
        dropdown.style.position = 'fixed';
        dropdown.style.top = `${rect.bottom + 6}px`;
        dropdown.style.left = `${Math.max(12, Math.min(window.innerWidth - 265, rect.right - 240))}px`;
        dropdown.style.zIndex = '99999';
        dropdown.classList.remove('hidden');
    }

    function chooseMasterOption(type) {
        const dropdown = document.getElementById('master-options-dropdown');
        if (dropdown) dropdown.classList.add('hidden');

        if (type === 'edit') {
            if (isDeleteMode) exitDeleteMode();
            togglePriceEditMode();
        } else if (type === 'delete') {
            if (isPriceEditMode) togglePriceEditMode();
            enterDeleteMode();
        }
    }

    // 2. Toggle Master Three-Lines (☰) Edit Mode
    function togglePriceEditMode() {
        isPriceEditMode = !isPriceEditMode;
        document.body.classList.toggle('price-edit-mode-active', isPriceEditMode);

        const btn = document.getElementById('btn-toggle-edit-mode');

        if (btn) {
            if (isPriceEditMode) {
                btn.className = 'h-[34px] px-3 rounded-full bg-[#E50914] text-white border border-[#E50914] shadow-sm ring-2 ring-rose-200 inline-flex items-center justify-center gap-1.5 transition-all cursor-pointer select-none';
            } else {
                btn.className = 'h-[34px] w-[33px] rounded-full bg-white hover:bg-rose-50 text-slate-700 hover:text-[#E50914] border border-slate-200/90 shadow-2xs inline-flex items-center justify-center shrink-0 transition-all cursor-pointer select-none';
            }
        }

        if (isPriceEditMode) {
            showPriceToast('เปิดโหมดแก้ไขแล้ว: กดปุ่ม ☰ บนภาพปกหรือการ์ดรายการเพื่อแก้ไข');
        }
    }

    // 2.1 Multi-Select Delete Mode
    function enterDeleteMode() {
        isDeleteMode = true;
        document.body.classList.add('price-delete-mode-active');
        const bar = document.getElementById('delete-mode-bar');
        if (bar) {
            bar.classList.remove('hidden');
            bar.classList.add('flex');
        }
        selectedDeleteIds.clear();
        document.querySelectorAll('.delete-item-checkbox').forEach(cb => cb.checked = false);
        document.querySelectorAll('.mat-card.is-selected-for-delete').forEach(c => c.classList.remove('is-selected-for-delete'));
        updateDeleteModeUI();
        showPriceToast('เข้าสู่โหมดลบรายการ: สามารถเลือกหลายรายการแล้วกดลบพร้อมกันได้');
    }

    function exitDeleteMode() {
        isDeleteMode = false;
        document.body.classList.remove('price-delete-mode-active');
        const bar = document.getElementById('delete-mode-bar');
        if (bar) {
            bar.classList.add('hidden');
            bar.classList.remove('flex');
        }
        selectedDeleteIds.clear();
        document.querySelectorAll('.delete-item-checkbox').forEach(cb => cb.checked = false);
        document.querySelectorAll('.mat-card.is-selected-for-delete').forEach(c => c.classList.remove('is-selected-for-delete'));
        updateDeleteModeUI();
    }

    function updateDeleteModeUI() {
        const count = selectedDeleteIds.size;
        const countBadge = document.getElementById('delete-selected-count');
        const countInline = document.getElementById('btn-delete-count-inline');
        const execBtn = document.getElementById('btn-execute-delete');
        const selectAllText = document.getElementById('btn-toggle-select-all-text');

        if (countBadge) countBadge.textContent = count;
        if (countInline) countInline.textContent = count;
        if (execBtn) execBtn.disabled = count === 0;

        // Check if all visible cards are selected
        const visibleCheckboxes = Array.from(document.querySelectorAll('.mat-card:not(.hidden) .delete-item-checkbox'));
        const allVisibleSelected = visibleCheckboxes.length > 0 && visibleCheckboxes.every(cb => selectedDeleteIds.has(Number(cb.dataset.id)));
        if (selectAllText) {
            selectAllText.textContent = allVisibleSelected ? 'ยกเลิกการเลือก' : `เลือกทั้งหมด (${visibleCheckboxes.length})`;
        }
    }

    function toggleSelectAllDeleteItems() {
        const visibleCheckboxes = Array.from(document.querySelectorAll('.mat-card:not(.hidden) .delete-item-checkbox'));
        const allVisibleSelected = visibleCheckboxes.length > 0 && visibleCheckboxes.every(cb => selectedDeleteIds.has(Number(cb.dataset.id)));

        visibleCheckboxes.forEach(cb => {
            const id = Number(cb.dataset.id);
            const card = cb.closest('.mat-card');
            if (allVisibleSelected) {
                selectedDeleteIds.delete(id);
                cb.checked = false;
                if (card) card.classList.remove('is-selected-for-delete');
            } else {
                selectedDeleteIds.add(id);
                cb.checked = true;
                if (card) card.classList.add('is-selected-for-delete');
            }
        });

        updateDeleteModeUI();
    }

    function handleDeleteCheckboxClick(event, checkboxEl) {
        if (event) event.stopPropagation();
        const id = Number(checkboxEl.dataset.id);
        const card = checkboxEl.closest('.mat-card');

        if (checkboxEl.checked) {
            selectedDeleteIds.add(id);
            if (card) card.classList.add('is-selected-for-delete');
        } else {
            selectedDeleteIds.delete(id);
            if (card) card.classList.remove('is-selected-for-delete');
        }

        updateDeleteModeUI();
    }

    // Card-Level Options Dropdown Handler
    function openCardActionMenu(event, cardEl) {
        if (event) {
            event.stopPropagation();
            event.preventDefault();
        }
        cardActionTargetEl = cardEl;
        const dropdown = document.getElementById('card-options-dropdown');
        if (!dropdown || !cardEl) return;

        const rawJson = cardEl.getAttribute('data-modal');
        let data = {};
        try { data = JSON.parse(rawJson || '{}'); } catch(e) {}

        const titleEl = document.getElementById('card-dropdown-title');
        if (titleEl) titleEl.textContent = data.name || 'จัดการรายการ';

        const editBtn = document.getElementById('card-dropdown-edit-btn');
        const deleteBtn = document.getElementById('card-dropdown-delete-btn');
        const multiDelBtn = document.getElementById('card-dropdown-multidel-btn');

        if (editBtn) {
            editBtn.onclick = (e) => {
                dropdown.classList.add('hidden');
                openMaterialEditModalByCard(e, cardEl);
            };
        }
        if (deleteBtn) {
            deleteBtn.onclick = (e) => {
                dropdown.classList.add('hidden');
                openDeleteSingleMaterialConfirm(e, cardEl);
            };
        }
        if (multiDelBtn) {
            multiDelBtn.onclick = (e) => {
                dropdown.classList.add('hidden');
                if (isPriceEditMode) togglePriceEditMode();
                enterDeleteMode();
                const cb = cardEl.querySelector('.delete-item-checkbox');
                if (cb) {
                    cb.checked = true;
                    selectedDeleteIds.add(Number(cb.dataset.id));
                    cardEl.classList.add('is-selected-for-delete');
                    updateDeleteModeUI();
                }
            };
        }

        // Position dropdown fixed relative to viewport
        const btn = event.currentTarget || event.target;
        const rect = btn.getBoundingClientRect();
        dropdown.style.position = 'fixed';
        dropdown.style.zIndex = '99999';
        dropdown.style.top = `${Math.min(window.innerHeight - 180, rect.bottom + 6)}px`;
        dropdown.style.left = `${Math.max(10, Math.min(window.innerWidth - 220, rect.right - 200))}px`;
        dropdown.classList.remove('hidden');
    }

    // Global click listener to close dropdowns when clicking outside
    document.addEventListener('click', (e) => {
        const masterDropdown = document.getElementById('master-options-dropdown');
        const masterBtn = document.getElementById('btn-toggle-edit-mode');
        if (masterDropdown && !masterDropdown.classList.contains('hidden')) {
            if (!masterDropdown.contains(e.target) && masterBtn && !masterBtn.contains(e.target)) {
                masterDropdown.classList.add('hidden');
            }
        }

        const cardDropdown = document.getElementById('card-options-dropdown');
        if (cardDropdown && !cardDropdown.classList.contains('hidden')) {
            if (!cardDropdown.contains(e.target) && !e.target.closest('.edit-mode-trigger')) {
                cardDropdown.classList.add('hidden');
            }
        }

        const catDropdown = document.getElementById('category-settings-dropdown');
        const catBtn = document.getElementById('btn-cat-settings-trigger');
        if (catDropdown && !catDropdown.classList.contains('hidden')) {
            if (!catDropdown.contains(e.target) && catBtn && !catBtn.contains(e.target)) {
                catDropdown.classList.add('hidden');
            }
        }

        const mainCatDropdown = document.getElementById('main-category-settings-dropdown');
        const mainCatBtn = document.getElementById('btn-cat-main-settings-trigger');
        if (mainCatDropdown && !mainCatDropdown.classList.contains('hidden')) {
            if (!mainCatDropdown.contains(e.target) && mainCatBtn && !mainCatBtn.contains(e.target)) {
                mainCatDropdown.classList.add('hidden');
            }
        }
    });

    // Open confirmation modal for a single item
    function openDeleteSingleMaterialConfirm(event, cardEl) {
        if (event) {
            event.stopPropagation();
            event.preventDefault();
        }
        if (!cardEl) return;
        const matId = Number(cardEl.dataset.matId);
        pendingDeleteIds = [matId];

        const rawJson = cardEl.getAttribute('data-modal');
        let data = {};
        try { data = JSON.parse(rawJson || '{}'); } catch(e) {}

        renderConfirmDeleteList([{
            id: matId,
            name: data.name || cardEl.querySelector('.mat-title')?.textContent?.trim() || 'วัตถุดิบ',
            img: data.image_url || cardEl.querySelector('[data-role="mat-img"]')?.src || '',
            unit: data.purchase_unit || '',
            price: data.latest_cost_price || 0
        }]);

        showDeleteConfirmModal(1);
    }

    function openDeleteSingleMaterialConfirmFromDetail() {
        if (!activeDetailCardEl) return;
        const cardEl = activeDetailCardEl;
        closeMaterialDetailModal();
        openDeleteSingleMaterialConfirm(null, cardEl);
    }

    // Open confirmation modal for all checked items in Multi-Select Delete Mode
    function openDeleteConfirmModal() {
        if (selectedDeleteIds.size === 0) {
            alert('กรุณาเลือกรายการที่ต้องการลบอย่างน้อย 1 รายการ');
            return;
        }

        pendingDeleteIds = Array.from(selectedDeleteIds);
        const items = [];
        pendingDeleteIds.forEach(id => {
            const card = document.getElementById(`mat-card-${id}`);
            if (card) {
                const rawJson = card.getAttribute('data-modal');
                let data = {};
                try { data = JSON.parse(rawJson || '{}'); } catch(e) {}
                items.push({
                    id: id,
                    name: data.name || card.querySelector('.mat-title')?.textContent?.trim() || `วัตถุดิบ #${id}`,
                    img: data.image_url || card.querySelector('[data-role="mat-img"]')?.src || '',
                    unit: data.purchase_unit || '',
                    price: data.latest_cost_price || 0
                });
            }
        });

        renderConfirmDeleteList(items);
        showDeleteConfirmModal(items.length);
    }

    function renderConfirmDeleteList(items) {
        const listEl = document.getElementById('confirm-delete-items-list');
        if (!listEl) return;
        listEl.innerHTML = '';

        items.forEach(item => {
            const row = document.createElement('div');
            row.className = 'flex items-center gap-2.5 py-1.5';
            row.innerHTML = `
                <img src="${item.img}" alt="${item.name}" class="w-9 h-9 rounded-xl object-cover bg-slate-100 border border-slate-200 shrink-0" onerror="this.onerror=null;this.src='{{ asset('assets/menu/food-fallback.svg') }}'">
                <div class="min-w-0 flex-1">
                    <p class="text-xs font-bold text-slate-800 truncate">${item.name}</p>
                    <p class="text-[11px] text-slate-400 truncate">หน่วยซื้อ: ${item.unit || '-'} • ฿${Number(item.price).toFixed(2)}</p>
                </div>
            `;
            listEl.appendChild(row);
        });
    }

    function showDeleteConfirmModal(count) {
        const countEl = document.getElementById('confirm-delete-count');
        if (countEl) countEl.textContent = count;

        const modal = document.getElementById('mat-delete-confirm-modal');
        if (modal) {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }
    }

    function closeDeleteConfirmModal() {
        const modal = document.getElementById('mat-delete-confirm-modal');
        if (modal) {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
    }

    async function submitDeleteMaterials() {
        if (!pendingDeleteIds || pendingDeleteIds.length === 0) return;

        const submitBtn = document.getElementById('btn-confirm-delete-submit');
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.innerHTML = `
                <svg class="w-3.5 h-3.5 animate-spin" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                    <circle cx="12" cy="12" r="10" stroke-width="4" class="opacity-25"></circle>
                    <path fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z" class="opacity-75"></path>
                </svg>
                <span>กำลังลบ...</span>
            `;
        }

        try {
            const res = await fetch("{{ route('admin.receipts.price_tracker.batch_delete') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({ ids: pendingDeleteIds }),
            });

            const result = await res.json();
            if (!res.ok || !result.success) {
                alert(result.message || 'เกิดข้อผิดพลาดในการลบรายการ');
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = `
                        <svg class="w-3.5 h-3.5 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="3 6 5 6 21 6"></polyline>
                            <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                        </svg>
                        <span>ยืนยันลบรายการ</span>
                    `;
                }
                return;
            }

            closeDeleteConfirmModal();
            showPriceToast(result.message || 'ลบรายการวัตถุดิบเรียบร้อยแล้ว');

            // Remove deleted cards from DOM
            pendingDeleteIds.forEach(id => {
                const card = document.getElementById(`mat-card-${id}`);
                if (card) {
                    card.style.transition = 'all 0.3s ease';
                    card.style.opacity = '0';
                    card.style.transform = 'scale(0.85)';
                    setTimeout(() => card.remove(), 250);
                }
            });

            // Update badge counts
            const badgeCountAll = document.getElementById('badge-count-all');
            if (badgeCountAll) {
                const cur = parseInt(badgeCountAll.textContent || '0');
                badgeCountAll.textContent = Math.max(0, cur - pendingDeleteIds.length);
            }

            if (isDeleteMode) {
                exitDeleteMode();
            }

            // Reload page smoothly after 450ms
            setTimeout(() => window.location.reload(), 450);

        } catch (err) {
            console.error('Delete failed:', err);
            alert('ไม่สามารถลบรายการได้ กรุณาลองใหม่อีกครั้ง');
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.innerHTML = `
                    <svg class="w-3.5 h-3.5 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="3 6 5 6 21 6"></polyline>
                        <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                    </svg>
                    <span>ยืนยันลบรายการ</span>
                `;
            }
        }
    }

    // 3. 3 vs 4 vs 5 Columns Switcher (Applies uniformly to BOTH #materials-grid & #trust-store-menu-grid)
    function setPriceGridColumns(cols) {
        const parsed = Number(cols);
        currentPriceGridCols = [3, 4, 5].includes(parsed) ? parsed : 3;

        const targetGrids = [
            document.getElementById('materials-grid'),
            document.getElementById('trust-store-menu-grid'),
        ].filter(Boolean);

        const activeBtnCls = 'px-2.5 py-1 rounded-full text-[11.5px] font-semibold flex items-center gap-1.5 transition-all cursor-pointer bg-[#E50914] text-white shadow-2xs';
        const inactiveBtnCls = 'px-2.5 py-1 rounded-full text-[11.5px] font-semibold flex items-center gap-1.5 transition-all cursor-pointer text-slate-600 hover:text-slate-900';

        [3, 4, 5].forEach(n => {
            const btn = document.getElementById(`btn-grid-${n}`);
            if (!btn) return;
            btn.className = currentPriceGridCols === n ? activeBtnCls : inactiveBtnCls;
            btn.setAttribute('aria-pressed', currentPriceGridCols === n ? 'true' : 'false');
        });

        targetGrids.forEach(grid => {
            grid.classList.remove('grid-cols-3-mode', 'grid-cols-4-mode', 'grid-cols-5-mode', 'xl:grid-cols-3', 'xl:grid-cols-4', 'xl:grid-cols-5', 'md:grid-cols-2', 'md:grid-cols-3');
            grid.classList.add(`grid-cols-${currentPriceGridCols}-mode`, `md:grid-cols-${currentPriceGridCols}`);
            grid.setAttribute('data-grid-cols', String(currentPriceGridCols));
        });

        try {
            localStorage.setItem('mala_price_tracker_grid_cols', String(currentPriceGridCols));
        } catch (e) {}
    }

    const IS_TRUST_STORE = @json(!empty($isTrustStore));
    let currentMatGroup = 'all';

    function refreshMaterialGroupCounts() {
        if (IS_TRUST_STORE) {
            let matCount = 0;
            let packCount = 0;
            document.querySelectorAll('#materials-grid .mat-card').forEach(card => {
                const g = card.getAttribute('data-group') || 'ingredients';
                if (g === 'containers') packCount++;
                else matCount++;
            });
            const counts = {
                store_menu: document.querySelectorAll('#trust-store-menu-grid .trust-menu-card').length,
                all_materials: matCount,
                packaging: packCount,
            };
            document.querySelectorAll('#material-group-pills-bar .group-pill-btn').forEach(btn => {
                const key = btn.getAttribute('data-group');
                const badge = btn.querySelector('[data-role="group-count"]');
                if (badge && key && Object.prototype.hasOwnProperty.call(counts, key)) {
                    badge.textContent = String(counts[key]);
                }
            });
            return;
        }

        const counts = { ingredients: 0, homemade: 0, meatballs: 0, containers: 0 };
        document.querySelectorAll('#materials-grid .mat-card').forEach(card => {
            const g = card.getAttribute('data-group') || 'ingredients';
            if (Object.prototype.hasOwnProperty.call(counts, g)) {
                counts[g]++;
            }
        });
        document.querySelectorAll('#material-group-pills-bar .group-pill-btn').forEach(btn => {
            const key = btn.getAttribute('data-group');
            const badge = btn.querySelector('[data-role="group-count"]');
            if (badge && key && Object.prototype.hasOwnProperty.call(counts, key)) {
                badge.textContent = String(counts[key]);
            }
        });
    }

    function filterMaterialsByGroup(groupKey) {
        if (groupKey === currentMatGroup && groupKey !== 'all') {
            currentMatGroup = 'all';
        } else {
            currentMatGroup = groupKey || 'all';
        }

        document.querySelectorAll('#material-group-pills-bar .group-pill-btn').forEach(btn => {
            const isMatch = btn.getAttribute('data-group') === currentMatGroup;
            const badge = btn.querySelector('[data-role="group-count"]');
            const iconBox = btn.querySelector('[data-role="group-icon"]');
            if (isMatch) {
                btn.classList.remove('bg-white', 'hover:bg-rose-50/70', 'text-[#1F2430]', 'hover:text-[#E50914]', 'border-slate-200/90');
                btn.classList.add('bg-[#E50914]', 'text-white', 'border-[#E50914]', 'shadow-sm');
                if (iconBox) {
                    iconBox.classList.remove('bg-slate-900', 'text-white');
                    iconBox.classList.add('bg-white/20', 'text-white');
                }
                if (badge) {
                    badge.classList.remove('bg-slate-100', 'text-slate-600', 'text-slate-700');
                    badge.classList.add('bg-white/20', 'text-white');
                }
            } else {
                btn.classList.remove('bg-[#E50914]', 'text-white', 'border-[#E50914]', 'shadow-sm');
                btn.classList.add('bg-white', 'hover:bg-rose-50/70', 'text-[#1F2430]', 'hover:text-[#E50914]', 'border-slate-200/90');
                if (iconBox) {
                    iconBox.classList.remove('bg-white/20');
                    iconBox.classList.add('bg-slate-900', 'text-white');
                }
                if (badge) {
                    badge.classList.remove('bg-white/20', 'text-white');
                    badge.classList.add('bg-slate-100', 'text-slate-700');
                }
            }
        });

        applyMaterialFilters();
    }

    // 4. Category Filter Pills
    function filterMaterialsByCategory(catSlug) {
        currentMatCategory = catSlug || 'all';
        const buttons = document.querySelectorAll('.cat-pill-btn');
        let activeLabel = 'รายการวัตถุดิบทั้งหมด';

        buttons.forEach(btn => {
            const isMatch = btn.getAttribute('data-cat') === currentMatCategory;
            if (isMatch) {
                btn.classList.remove('bg-white', 'text-[#1F2430]', 'border-slate-200/90');
                btn.classList.add('bg-[#E50914]', 'text-white', 'border-[#E50914]', 'shadow-sm');
                const labelText = btn.textContent.trim();
                activeLabel = currentMatCategory === 'all' ? 'รายการวัตถุดิบทั้งหมด' : `หมวดหมู่: ${labelText}`;
            } else {
                btn.classList.remove('bg-[#E50914]', 'text-white', 'border-[#E50914]', 'shadow-sm');
                btn.classList.add('bg-white', 'text-[#1F2430]', 'border-slate-200/90');
            }
        });

        const headingEl = document.getElementById('section-heading-text');
        if (headingEl) headingEl.textContent = activeLabel;

        const catApproveBtn = document.getElementById('btn-cat-approval-toggle');
        const catSettingsBtn = document.getElementById('btn-cat-main-settings-trigger');
        if (catApproveBtn) {
            if (currentMatCategory === 'all') {
                catApproveBtn.classList.add('hidden');
                catApproveBtn.classList.remove('inline-flex');
            } else {
                catApproveBtn.classList.remove('hidden');
                catApproveBtn.classList.add('inline-flex');
                const activeBtn = document.querySelector(`.cat-pill-btn[data-cat="${currentMatCategory}"]`);
                const isActive = activeBtn ? activeBtn.getAttribute('data-active') === '1' : true;
                updateCategoryApprovalButtonUI(isActive);
            }
        }
        if (catSettingsBtn) {
            if (currentMatCategory === 'all') {
                catSettingsBtn.classList.add('hidden');
                catSettingsBtn.classList.remove('inline-flex');
            } else {
                catSettingsBtn.classList.remove('hidden');
                catSettingsBtn.classList.add('inline-flex');
            }
        }

        applyMaterialFilters();
    }

    function updateCategoryApprovalButtonUI(isActive) {
        const btn = document.getElementById('btn-cat-approval-toggle');
        if (!btn) return;
        const baseCls = 'shrink-0 h-8 px-3 rounded-full transition-all shadow-2xs inline-flex items-center justify-center gap-1.5 text-[11.5px] font-bold whitespace-nowrap cursor-pointer ml-1 select-none active:scale-95';
        if (isActive) {
            btn.className = `${baseCls} bg-emerald-600 hover:bg-emerald-700 text-white`;
            btn.title = 'อนุมัติทุกรายการในแถบนี้แล้ว (คลิกเพื่อปิดการแสดงผลในหน้าสั่งออนไลน์และแคชเชียร์)';
        } else {
            btn.className = `${baseCls} bg-white hover:bg-emerald-50 text-emerald-700 border border-emerald-400 hover:border-emerald-600`;
            btn.title = 'คลิกเพื่ออนุมัติทุกรายการในแถบนี้ (สั่งออนไลน์ & แคชเชียร์)';
        }
    }

    async function toggleActiveCategoryApproval() {
        if (!currentMatCategory || currentMatCategory === 'all') return;

        const btn = document.getElementById('btn-cat-approval-toggle');
        if (btn) {
            btn.disabled = true;
            btn.classList.add('opacity-75');
        }

        const catBtn = document.querySelector(`.cat-pill-btn[data-cat="${currentMatCategory}"]`);
        const currentActive = catBtn ? catBtn.getAttribute('data-active') === '1' : true;
        const targetActive = !currentActive;

        try {
            const url = `/admin/categories/${encodeURIComponent(currentMatCategory)}/toggle-approval`;
            const res = await fetch(url, {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    is_active: targetActive
                })
            });

            const resData = await res.json();
            if (res.ok && resData.success) {
                if (catBtn) {
                    catBtn.setAttribute('data-active', resData.is_active ? '1' : '0');
                }
                updateCategoryApprovalButtonUI(resData.is_active);
                broadcastCategorySync({
                    action: 'category_updated',
                    slug: currentMatCategory,
                    old_slug: currentMatCategory,
                    is_active: !!resData.is_active
                });
                showPriceToast(resData.message);

                // Update all cards belonging to this category in memory
                document.querySelectorAll('.mat-card').forEach(card => {
                    const catsAttr = card.getAttribute('data-cats') || '';
                    const cats = catsAttr.split(',').map(s => s.trim());
                    if (cats.includes(currentMatCategory)) {
                        const rawJson = card.getAttribute('data-modal');
                        if (rawJson) {
                            try {
                                const d = JSON.parse(rawJson);
                                d.is_approved_for_sale = resData.is_active;
                                card.setAttribute('data-modal', JSON.stringify(d));
                            } catch (e) {}
                        }
                    }
                });

                if ('BroadcastChannel' in window) {
                    try {
                        const channel = new BroadcastChannel('mala_inventory_sync_channel');
                        channel.postMessage({ type: 'category_approval_toggled', slug: currentMatCategory, is_active: resData.is_active });
                    } catch (e) {}
                }
            } else {
                alert(resData.message || 'เกิดข้อผิดพลาดในการเปลี่ยนสถานะหมวดหมู่');
            }
        } catch (err) {
            console.error('Toggle category approval error:', err);
            alert('เกิดข้อผิดพลาดในการเชื่อมต่อเซิร์ฟเวอร์');
        } finally {
            if (btn) {
                btn.disabled = false;
                btn.classList.remove('opacity-75');
            }
        }
    }

    // 5. Combined Search + Category Filter + Sort
    function applyMaterialFilters() {
        const searchInput = document.getElementById('mat-search-input');
        const sortSelect = document.getElementById('mat-sort-select');
        const grid = document.getElementById('materials-grid');
        const emptyState = document.getElementById('materials-empty-state');
        const countEl = document.getElementById('visible-mat-count');
        if (!grid) return;

        const query = (searchInput ? searchInput.value : '').trim().toLowerCase();
        const sortBy = sortSelect ? sortSelect.value : 'latest';
        const cards = Array.from(grid.querySelectorAll('.mat-card'));

        let visibleCards = [];

        const showMenuGrid = IS_TRUST_STORE && (currentMatGroup === 'all' || currentMatGroup === 'store_menu');
        const showMaterialsGrid = !IS_TRUST_STORE || (currentMatGroup === 'all' || currentMatGroup === 'all_materials' || currentMatGroup === 'packaging');

        const menuGrid = document.getElementById('trust-store-menu-grid');
        let visibleMenuCount = 0;
        if (menuGrid) {
            menuGrid.classList.toggle('hidden', !showMenuGrid);
            const menuCards = Array.from(menuGrid.querySelectorAll('.trust-menu-card'));
            menuCards.forEach(card => {
                const name = card.getAttribute('data-name') || '';
                const cats = (card.getAttribute('data-cats') || '').split(',');
                const matchCat = currentMatCategory === 'all' || cats.includes(currentMatCategory);
                const matchQuery = !query || name.includes(query);
                if (showMenuGrid && matchCat && matchQuery) {
                    card.style.display = 'flex';
                    card.classList.remove('hidden');
                    visibleMenuCount++;
                } else {
                    card.style.display = 'none';
                    card.classList.add('hidden');
                }
            });
        }

        grid.classList.toggle('hidden', !showMaterialsGrid);
        cards.forEach(card => {
            const name = card.getAttribute('data-name') || '';
            const cats = (card.getAttribute('data-cats') || '').split(',');
            const group = card.getAttribute('data-group') || 'ingredients';
            const matchGroup = IS_TRUST_STORE
                ? (
                    currentMatGroup === 'packaging'
                        ? group === 'containers'
                        : (currentMatGroup === 'all_materials' ? group !== 'containers' : showMaterialsGrid)
                )
                : (currentMatGroup === 'all' || group === currentMatGroup);
            const matchCat = currentMatCategory === 'all' || cats.includes(currentMatCategory);
            const matchQuery = !query || name.includes(query);
            
            if (matchGroup && matchCat && matchQuery) {
                card.style.display = 'flex';
                card.classList.remove('hidden');
                visibleCards.push(card);
            } else {
                card.style.display = 'none';
                card.classList.add('hidden');
            }
        });

        visibleCards.sort((a, b) => {
            if (sortBy === 'change-desc') {
                return parseFloat(b.dataset.change || '0') - parseFloat(a.dataset.change || '0');
            }
            if (sortBy === 'price-desc') {
                return parseFloat(b.dataset.price || '0') - parseFloat(a.dataset.price || '0');
            }
            if (sortBy === 'price-asc') {
                return parseFloat(a.dataset.price || '0') - parseFloat(b.dataset.price || '0');
            }
            if (sortBy === 'stick-asc') {
                return parseFloat(a.dataset.stick || '0') - parseFloat(b.dataset.stick || '0');
            }
            return parseInt(a.dataset.order || '0', 10) - parseInt(b.dataset.order || '0', 10);
        });

        visibleCards.forEach(card => grid.appendChild(card));

        const totalVisible = visibleMenuCount + visibleCards.length;
        if (countEl) countEl.textContent = String(totalVisible);
        if (emptyState) {
            emptyState.classList.toggle('hidden', totalVisible > 0);
        }
    }

    function resetMaterialFilters() {
        const searchInput = document.getElementById('mat-search-input');
        const sortSelect = document.getElementById('mat-sort-select');
        if (searchInput) searchInput.value = '';
        if (sortSelect) sortSelect.value = 'latest';
        filterMaterialsByGroup('all');
        filterMaterialsByCategory('all');
    }

    // 6. Card Click Handler (Selects for delete in Delete Mode, Opens Edit Modal if in Edit Mode, or Detail Modal normally)
    function handleMaterialCardClick(event, cardEl) {
        if (isDeleteMode) {
            const cb = cardEl.querySelector('.delete-item-checkbox');
            if (cb) {
                cb.checked = !cb.checked;
                handleDeleteCheckboxClick(null, cb);
            }
            return;
        }
        if (isPriceEditMode) {
            openMaterialEditModalByCard(event, cardEl);
            return;
        }
        openMaterialDetailModal(cardEl);
    }

    // 7. Ingredient Detail Modal
    function openMaterialDetailModal(cardEl) {
        activeDetailCardEl = cardEl;
        const rawJson = cardEl.getAttribute('data-modal');
        if (!rawJson) return;
        let data;
        try {
            data = JSON.parse(rawJson);
        } catch (e) {
            return;
        }

        const modal = document.getElementById('mat-detail-modal');
        if (!modal) return;

        document.getElementById('modal-mat-img').src = data.image_url;
        document.getElementById('modal-mat-img').alt = data.name;
        document.getElementById('modal-mat-name').textContent = data.name;
        document.getElementById('modal-mat-unit').textContent = `หน่วยซื้อ: ${data.purchase_unit}`;
        document.getElementById('modal-mat-price').textContent = `฿${formatLatestPrice(data.latest_cost_price)} /${data.purchase_unit}`;
        document.getElementById('modal-mat-stick').textContent = `฿${Number(data.cost_per_stick).toFixed(2)} /ไม้`;
        document.getElementById('modal-mat-yield').textContent = `${Number(data.yield_sticks_per_unit).toFixed(2)} ไม้/หน่วย`;
        document.getElementById('modal-mat-vendor').textContent = data.vendor_name || 'ไม่ระบุ';
        document.getElementById('modal-mat-invoice').textContent = data.invoice_number ? `บิลล่าสุด: ${data.invoice_number}` : '';

        const badgeEl = document.getElementById('modal-mat-badge');
        const diff = Number(data.price_change_amount || 0);
        const pct = Number(data.price_change_percent || 0);
        if (diff > 0) {
            badgeEl.className = 'inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#FDE8EA] text-[#E60023]';
            badgeEl.textContent = `▲ ราคาขึ้น ${Math.abs(diff)} บ. (${Math.abs(pct)}%)`;
        } else if (diff < 0) {
            badgeEl.className = 'inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#DDF8E8] text-[#15803D]';
            badgeEl.textContent = `▼ ราคาลด ${Math.abs(diff)} บ. (${Math.abs(pct)}%)`;
        } else {
            badgeEl.className = 'inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-white/20 text-white';
            badgeEl.textContent = '▬ ราคาคงเดิม';
        }

        const availBadgeEl = document.getElementById('modal-mat-avail-badge');
        if (availBadgeEl) {
            if (data.is_available_today) {
                availBadgeEl.className = 'inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#D4F435] text-[#143D02] border border-[#BDEB18] shadow-2xs gap-1';
                let reason = 'มีรายการพร้อมขาย';
                if (data.today_opening_sticks > 0 || data.today_stock_sticks > 0) {
                    reason += ` (ยกมา ${data.today_opening_sticks} • สต็อก ${data.today_stock_sticks} ไม้)`;
                }
                availBadgeEl.innerHTML = `<span class="w-1.5 h-1.5 rounded-full bg-[#15803D] animate-pulse"></span><span>${reason}</span>`;
            } else {
                availBadgeEl.className = 'inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-medium bg-white/15 text-rose-100 border border-white/20 gap-1';
                availBadgeEl.innerHTML = `<span class="w-1.5 h-1.5 rounded-full bg-white/40"></span><span>ไม่พบรายการ</span>`;
            }
        }

        const listEl = document.getElementById('modal-mat-history-list');
        if (Array.isArray(data.histories) && data.histories.length > 0) {
            listEl.innerHTML = data.histories.map(h => `
                <div class="flex items-center justify-between p-2.5 rounded-xl bg-slate-50 border border-slate-200/70 text-xs">
                    <div>
                        <span class="font-bold text-slate-800">${h.date}</span>
                        <span class="text-slate-500"> • ${h.vendor_name}</span>
                        ${h.invoice_number ? `<span class="text-[10.5px] text-slate-400 block">บิล: ${h.invoice_number}</span>` : ''}
                    </div>
                    <div class="text-right">
                        <strong class="text-slate-900 font-bold">฿${Number(h.purchase_unit_price).toFixed(2)}</strong>
                        <span class="text-[11px] text-[#E60023] font-semibold block">ไม้ละ ฿${Number(h.cost_per_stick).toFixed(2)}</span>
                    </div>
                </div>
            `).join('');
        } else {
            listEl.innerHTML = `<div class="p-4 rounded-xl bg-slate-50 text-center text-xs text-slate-400">ยังไม่มีประวัติราคา รอสแกนบิลใหม่</div>`;
        }

        // Render Scan Aliases in Detail Modal (ชื่อสำหรับสแกน & ร้านค้าที่ตรงกัน)
        const scanWrap = document.getElementById('modal-mat-scan-names-wrap');
        const scanList = document.getElementById('modal-mat-scan-names-list');
        if (scanWrap && scanList) {
            scanList.innerHTML = '';
            const scanNames = Array.isArray(data.scan_names) ? data.scan_names : [];
            const validScanNames = scanNames.filter(sn => {
                if (typeof sn === 'object' && sn !== null) return Boolean(sn.name && String(sn.name).trim() !== '');
                return Boolean(sn && String(sn).trim() !== '');
            });
            if (validScanNames.length > 0) {
                validScanNames.forEach(sn => {
                    const name = typeof sn === 'object' && sn !== null ? sn.name : String(sn);
                    const vendor = typeof sn === 'object' && sn !== null ? (sn.vendor || '') : '';
                    const badge = document.createElement('span');
                    badge.className = 'px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-slate-800 text-[11px] font-semibold shadow-2xs inline-flex items-center gap-1.5';
                    if (vendor) {
                        badge.innerHTML = `<span class="text-slate-400 font-normal">#</span> <span>${escapeHtml(String(name).trim())}</span> <span class="px-1.5 py-0.5 rounded-md bg-slate-100 text-slate-600 text-[10px] font-medium border border-slate-200/60">${escapeHtml(String(vendor).trim())}</span>`;
                    } else {
                        badge.innerHTML = `<span class="text-slate-400 font-normal">#</span> <span>${escapeHtml(String(name).trim())}</span>`;
                    }
                    scanList.appendChild(badge);
                });
                scanWrap.classList.remove('hidden');
            } else {
                scanWrap.classList.add('hidden');
            }
        }

        updateMaterialApprovalModalUI(Boolean(data.is_approved_for_sale));
        updateMaterialRecommendedModalUI(Boolean(data.is_recommended));

        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeMaterialDetailModal() {
        const modal = document.getElementById('mat-detail-modal');
        if (!modal) return;
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    function switchFromDetailToEditModal() {
        closeMaterialDetailModal();
        if (activeDetailCardEl) {
            openMaterialEditModalByCard(null, activeDetailCardEl);
        }
    }

    function updateSwitchVisualState(prefixId, isOn, onTitle, offTitle) {
        const btn = document.getElementById(prefixId);
        const track = document.getElementById(`${prefixId}-track`);
        const thumb = document.getElementById(`${prefixId}-thumb`);
        if (!btn) return;
        btn.setAttribute('aria-checked', isOn ? 'true' : 'false');
        btn.title = isOn ? onTitle : offTitle;
        btn.className = isOn
            ? 'py-1.5 px-3 rounded-xl transition-all shadow-2xs cursor-pointer select-none inline-flex items-center gap-2.5 text-xs font-bold shrink-0 bg-emerald-50 hover:bg-emerald-100/80 text-emerald-900 border border-emerald-300'
            : 'py-1.5 px-3 rounded-xl transition-all shadow-2xs cursor-pointer select-none inline-flex items-center gap-2.5 text-xs font-bold shrink-0 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 hover:border-slate-300';
        if (track) {
            track.className = `relative inline-flex h-5 w-9 shrink-0 items-center rounded-full transition-colors duration-200 ${isOn ? 'bg-emerald-500' : 'bg-slate-300'}`;
        }
        if (thumb) {
            thumb.className = `inline-block h-3.5 w-3.5 transform rounded-full bg-white shadow-xs transition-transform duration-200 ${isOn ? 'translate-x-4.5' : 'translate-x-1'}`;
        }
    }

    function updateMaterialApprovalModalUI(isApproved) {
        updateSwitchVisualState(
            'btn-toggle-mat-approval',
            Boolean(isApproved),
            'อนุมัติขายแล้ว (คลิกเพื่อปิดการแสดงผลในหน้าสั่งออนไลน์และแคชเชียร์)',
            'คลิกเพื่ออนุมัติขายให้แสดงในหน้าสั่งออนไลน์และแคชเชียร์ทันที'
        );
    }

    function updateMaterialRecommendedModalUI(isRecommended) {
        updateSwitchVisualState(
            'btn-toggle-mat-recommended',
            Boolean(isRecommended),
            'ติดเมนูแนะนำแล้ว (คลิกเพื่อนำออกจากเมนูแนะนำ 🔥 หน้าสั่งออนไลน์)',
            'คลิกเพื่อเปิดเป็นเมนูแนะนำ 🔥 ในหน้าสั่งออนไลน์'
        );
    }

    async function toggleCurrentMaterialRecommended() {
        if (!activeDetailCardEl) return;
        const rawJson = activeDetailCardEl.getAttribute('data-modal');
        if (!rawJson) return;
        let data;
        try {
            data = JSON.parse(rawJson);
        } catch (e) {
            return;
        }

        const btn = document.getElementById('btn-toggle-mat-recommended');
        if (btn) {
            btn.disabled = true;
            btn.classList.add('opacity-75');
        }

        try {
            const url = `/admin/price-tracker/materials/${data.id}/toggle-recommended`;
            const res = await fetch(url, {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    is_recommended: !data.is_recommended
                })
            });

            const resData = await res.json();
            if (res.ok && resData.success) {
                data.is_recommended = Boolean(resData.is_recommended);
                if (resData.is_available !== undefined) {
                    data.is_approved_for_sale = Boolean(resData.is_available);
                    updateMaterialApprovalModalUI(data.is_approved_for_sale);
                }
                activeDetailCardEl.setAttribute('data-modal', JSON.stringify(data));
                updateMaterialRecommendedModalUI(data.is_recommended);
                showPriceToast(resData.message);

                if ('BroadcastChannel' in window) {
                    try {
                        const invChannel = new BroadcastChannel('mala_inventory_sync_channel');
                        invChannel.postMessage({ type: 'product_recommended_toggled', id: data.id, is_recommended: data.is_recommended });
                        const catChannel = new BroadcastChannel('mala_category_sync_channel');
                        catChannel.postMessage({ action: 'recommended_updated', id: data.id, is_recommended: data.is_recommended });
                    } catch (e) {}
                }
            } else {
                alert(resData.message || 'เกิดข้อผิดพลาดในการบันทึกเมนูแนะนำ');
            }
        } catch (err) {
            console.error('Toggle material recommended error:', err);
            alert('เกิดข้อผิดพลาดในการเชื่อมต่อเซิร์ฟเวอร์');
        } finally {
            if (btn) {
                btn.disabled = false;
                btn.classList.remove('opacity-75');
            }
        }
    }

    async function toggleCurrentMaterialApproval() {
        if (!activeDetailCardEl) return;
        const rawJson = activeDetailCardEl.getAttribute('data-modal');
        if (!rawJson) return;
        let data;
        try {
            data = JSON.parse(rawJson);
        } catch (e) {
            return;
        }

        const btn = document.getElementById('btn-toggle-mat-approval');
        if (btn) {
            btn.disabled = true;
            btn.classList.add('opacity-75');
        }

        try {
            const url = `/admin/price-tracker/materials/${data.id}/toggle-approval`;
            const res = await fetch(url, {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    is_available: !data.is_approved_for_sale
                })
            });

            const resData = await res.json();
            if (res.ok && resData.success) {
                data.is_approved_for_sale = resData.is_available;
                activeDetailCardEl.setAttribute('data-modal', JSON.stringify(data));
                updateMaterialApprovalModalUI(Boolean(resData.is_available));
                showPriceToast(resData.message);

                if ('BroadcastChannel' in window) {
                    try {
                        const channel = new BroadcastChannel('mala_inventory_sync_channel');
                        channel.postMessage({ type: 'product_approval_toggled', id: data.id, is_available: resData.is_available });
                    } catch (e) {}
                }
            } else {
                alert(resData.message || 'เกิดข้อผิดพลาดในการบันทึกสถานะอนุมัติ');
            }
        } catch (err) {
            console.error('Toggle material approval error:', err);
            alert('เกิดข้อผิดพลาดในการเชื่อมต่อเซิร์ฟเวอร์');
        } finally {
            if (btn) {
                btn.disabled = false;
                btn.classList.remove('opacity-75');
            }
        }
    }

    // Dynamic Row Helpers for Scan Names (ชื่อสำหรับสแกน)
    function escapeHtml(str) {
        if (!str) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;');
    }

    function addScanNameInputRow(nameVal = '', vendorVal = '') {
        const container = document.getElementById('edit-mat-scan-names-container');
        if (!container) return;
        const row = document.createElement('div');
        row.className = 'flex items-center gap-2 p-1.5 rounded-xl bg-white border border-slate-200/90 shadow-2xs hover:border-slate-300 transition-all scan-name-row';
        row.innerHTML = `
            <!-- ฝั่งซ้าย: ชื่อสำหรับสแกนบนใบเสร็จ -->
            <div class="relative flex-1 min-w-0">
                <span class="absolute left-2.5 top-2 text-slate-400 pointer-events-none">
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="11" cy="11" r="8"></circle>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    </svg>
                </span>
                <input
                    type="text"
                    name="scan_names[]"
                    value="${escapeHtml(nameVal)}"
                    placeholder="ชื่อสำหรับสแกน (เช่น สภ.ไก่, ไส้กรอกไก่ CP)"
                    class="w-full pl-8 pr-2 py-1 rounded-lg bg-transparent border-0 text-xs font-semibold text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-1 focus:ring-slate-300"
                >
            </div>

            <!-- เส้นคั่นแบ่ง 2 ฝั่ง -->
            <div class="h-5 w-px bg-slate-200 shrink-0"></div>

            <!-- ฝั่งขวา: แสดงชื่อร้านที่สแกนตรงกับชื่อไหนจะแสดงชื่อร้านนั้น -->
            <div class="relative w-44 sm:w-52 shrink-0">
                <span class="absolute left-2.5 top-2 text-slate-400 pointer-events-none">
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                        <polyline points="9 22 9 12 15 12 15 22"></polyline>
                    </svg>
                </span>
                <input
                    type="text"
                    name="scan_vendors[]"
                    value="${escapeHtml(vendorVal)}"
                    placeholder="ชื่อร้าน (เช่น โลตัส, แม็คโคร)"
                    list="vendor-presets-datalist"
                    class="w-full pl-7 pr-2 py-1 rounded-lg bg-transparent border-0 text-xs font-medium text-slate-700 placeholder-slate-400 focus:outline-none focus:ring-1 focus:ring-slate-300"
                >
            </div>

            <!-- ปุ่มลบแถว (ไอคอนสีเดียว เรียบหรู) -->
            <button
                type="button"
                onclick="removeScanNameInputRow(this)"
                title="ลบแถวนี้"
                class="w-7 h-7 rounded-lg bg-slate-50 hover:bg-rose-50 text-slate-400 hover:text-rose-600 border border-slate-200/80 hover:border-rose-200 flex items-center justify-center transition-all cursor-pointer shrink-0"
            >
                <svg class="w-3 h-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
            </button>
        `;
        container.appendChild(row);
    }

    function removeScanNameInputRow(btn) {
        const row = btn.closest('.scan-name-row');
        if (row) row.remove();
        const container = document.getElementById('edit-mat-scan-names-container');
        if (container && container.children.length === 0) {
            addScanNameInputRow('', '');
        }
    }

    // 8. POPUP 1: Open & Submit Material Create & Edit Modal
    function openCreateMaterialModal() {
        const form = document.getElementById('mat-edit-form');
        if (form) form.reset();

        document.getElementById('edit-mat-id').value = '';

        const titleEl = document.getElementById('mat-edit-modal-title');
        const subtitleEl = document.getElementById('mat-edit-modal-subtitle');
        const submitBtn = document.getElementById('edit-mat-submit-btn');
        if (titleEl) titleEl.textContent = 'แก้ไขข้อมูลและรูปภาพวัตถุดิบ';
        if (subtitleEl) subtitleEl.textContent = 'ปรับแก้ชื่อ หน่วยซื้อ ราคา ต้นทุนต่อไม้ ร้านค้าอ้างอิง และรูปภาพได้ทันที';
        if (submitBtn) {
            submitBtn.innerHTML = `
                <svg class="w-3.5 h-3.5 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path>
                    <polyline points="17 21 17 13 7 13 7 21"></polyline>
                    <polyline points="7 3 7 8 15 8"></polyline>
                </svg>
                <span>บันทึกการแก้ไขรายการ</span>
            `;
        }

        const defaultImg = "{{ asset('assets/ingredients/chicken-tendon.png') }}";
        const previewImg = document.getElementById('edit-mat-preview-img');
        const urlInput = document.getElementById('edit-mat-image-url');
        if (previewImg) previewImg.src = defaultImg;
        if (urlInput) urlInput.value = defaultImg;

        // Populate 1 empty row for scan names & store as shown in Image 2
        const scanNamesContainer = document.getElementById('edit-mat-scan-names-container');
        if (scanNamesContainer) {
            scanNamesContainer.innerHTML = '';
            addScanNameInputRow('', '');
        }

        document.getElementById('edit-mat-name').value = '';
        document.getElementById('edit-mat-unit').value = 'ชิ้น';
        document.getElementById('edit-mat-vendor').value = '';
        document.getElementById('edit-mat-price').value = '';
        document.getElementById('edit-mat-yield').value = '10.00';
        document.getElementById('edit-mat-stick').value = '';
        const packsInput = document.getElementById('edit-mat-packs');
        if (packsInput) packsInput.value = '1';
        const sellableInput = document.getElementById('edit-mat-sellable-sticks');
        if (sellableInput) sellableInput.value = '10';
        const soldTodayInput = document.getElementById('edit-mat-sold-today');
        if (soldTodayInput) soldTodayInput.value = '0';
        const sellingPriceInput = document.getElementById('edit-mat-selling-price');
        if (sellingPriceInput) sellingPriceInput.value = '';
        recalculateModalProfit();

        const catSelect = document.getElementById('edit-mat-category');
        if (catSelect && catSelect.options.length > 0) {
            const hasActiveOpt = currentMatCategory && currentMatCategory !== 'all'
                && Array.from(catSelect.options).some(opt => opt.value === currentMatCategory);
            if (hasActiveOpt) {
                catSelect.value = currentMatCategory;
            } else {
                catSelect.selectedIndex = 0;
            }
        }

        const groupSelect = document.getElementById('edit-mat-group');
        if (groupSelect) {
            groupSelect.value = (currentMatGroup && currentMatGroup !== 'all') ? currentMatGroup : '';
        }

        renderCustomCategoryDropdownList();
        syncCustomCategoryDropdownLabel();
        closeCustomCategoryDropdown();

        const modal = document.getElementById('mat-edit-modal');
        if (modal) {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        setTimeout(() => document.getElementById('edit-mat-name')?.focus(), 60);
    }

    function openMaterialEditModalByCard(event, cardEl) {
        if (event) {
            event.stopPropagation();
            event.preventDefault();
        }
        if (!cardEl) return;

        const rawJson = cardEl.getAttribute('data-modal');
        if (!rawJson) return;
        let data;
        try {
            data = JSON.parse(rawJson);
        } catch (e) {
            return;
        }

        const titleEl = document.getElementById('mat-edit-modal-title');
        const subtitleEl = document.getElementById('mat-edit-modal-subtitle');
        const submitBtn = document.getElementById('edit-mat-submit-btn');
        if (titleEl) titleEl.textContent = 'แก้ไขข้อมูลและรูปภาพวัตถุดิบ';
        if (subtitleEl) subtitleEl.textContent = 'ปรับแก้ชื่อ หน่วยซื้อ ราคา ต้นทุนต่อไม้ ร้านค้าอ้างอิง และรูปภาพได้ทันที';
        if (submitBtn) {
            submitBtn.innerHTML = `
                <svg class="w-3.5 h-3.5 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path>
                    <polyline points="17 21 17 13 7 13 7 21"></polyline>
                    <polyline points="7 3 7 8 15 8"></polyline>
                </svg>
                <span>บันทึกการแก้ไขรายการ</span>
            `;
        }

        const fileInput = document.getElementById('edit-mat-file-input');
        if (fileInput) fileInput.value = '';

        document.getElementById('edit-mat-id').value = data.id;
        document.getElementById('edit-mat-preview-img').src = data.image_url;
        document.getElementById('edit-mat-image-url').value = data.image_url || '';
        document.getElementById('edit-mat-name').value = data.name || '';
        document.getElementById('edit-mat-unit').value = data.purchase_unit || '';
        document.getElementById('edit-mat-vendor').value = data.vendor_name && data.vendor_name !== 'ไม่ระบุ' ? data.vendor_name : '';
        document.getElementById('edit-mat-price').value = Number(data.latest_cost_price || 0).toFixed(2);
        document.getElementById('edit-mat-yield').value = Number(data.yield_sticks_per_unit || 10).toFixed(2);
        document.getElementById('edit-mat-stick').value = Number(data.cost_per_stick || 0).toFixed(2);
        const sellingPriceInput = document.getElementById('edit-mat-selling-price');
        if (sellingPriceInput) {
            sellingPriceInput.value = data.selling_price ? Number(data.selling_price).toFixed(0) : '';
        }
        const yieldNum = Number(data.yield_sticks_per_unit || 10);
        const stockNum = Number(data.today_stock_sticks ?? 0);
        const packsInput = document.getElementById('edit-mat-packs');
        const sellableInput = document.getElementById('edit-mat-sellable-sticks');
        const soldTodayInput = document.getElementById('edit-mat-sold-today');
        if (sellableInput) sellableInput.value = String(stockNum);
        if (soldTodayInput) soldTodayInput.value = String(Number(data.today_sold_sticks ?? 0));
        if (packsInput) {
            packsInput.value = (yieldNum > 0 && stockNum > 0)
                ? String(Number((stockNum / yieldNum).toFixed(2)))
                : '0';
        }
        recalculateModalProfit();

        const catSelect = document.getElementById('edit-mat-category');
        if (catSelect) {
            const hasOption = Boolean(data.category_slug)
                && Array.from(catSelect.options).some(opt => opt.value === data.category_slug);
            if (hasOption) {
                catSelect.value = data.category_slug;
            } else if (catSelect.options.length > 0) {
                catSelect.selectedIndex = 0;
            }
        }

        const groupSelect = document.getElementById('edit-mat-group');
        if (groupSelect) {
            groupSelect.value = data.material_group || '';
        }

        renderCustomCategoryDropdownList();
        syncCustomCategoryDropdownLabel();
        closeCustomCategoryDropdown();

        // Populate Scan Names & Store/Vendors (ฝั่งซ้าย: ชื่อสำหรับสแกน, ฝั่งขวา: ร้านที่สแกนตรงกัน)
        const scanNamesContainer = document.getElementById('edit-mat-scan-names-container');
        if (scanNamesContainer) {
            scanNamesContainer.innerHTML = '';
            const scanNames = Array.isArray(data.scan_names) ? data.scan_names : [];
            const validScanNames = scanNames.filter(sn => {
                if (typeof sn === 'object' && sn !== null) return Boolean(sn.name && String(sn.name).trim() !== '');
                return Boolean(sn && String(sn).trim() !== '');
            });
            if (validScanNames.length > 0) {
                validScanNames.forEach(sn => {
                    const name = typeof sn === 'object' && sn !== null ? sn.name : String(sn);
                    const vendor = typeof sn === 'object' && sn !== null ? (sn.vendor || '') : '';
                    addScanNameInputRow(String(name).trim(), String(vendor).trim());
                });
            } else {
                addScanNameInputRow('', '');
            }
        }

        const modal = document.getElementById('mat-edit-modal');
        if (modal) {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }
    }

    function closeMaterialEditModal() {
        const modal = document.getElementById('mat-edit-modal');
        if (!modal) return;
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    // Helper function to compress and resize image client-side for maximum clarity and fast upload
    function compressImageFile(file, maxWidth = 1200, quality = 0.92) {
        return new Promise((resolve) => {
            if (!file || !file.type || !file.type.startsWith('image/') || file.type === 'image/svg+xml') {
                return resolve({ file: file, base64: null });
            }
            const reader = new FileReader();
            reader.onload = e => {
                const base64Data = e.target.result;
                const img = new Image();
                img.onload = () => {
                    let w = img.width;
                    let h = img.height;
                    if (w > maxWidth || h > maxWidth) {
                        if (w > h) {
                            h = Math.round((h * maxWidth) / w);
                            w = maxWidth;
                        } else {
                            w = Math.round((w * maxWidth) / h);
                            h = maxWidth;
                        }
                    }
                    const canvas = document.createElement('canvas');
                    canvas.width = w;
                    canvas.height = h;
                    const ctx = canvas.getContext('2d');
                    ctx.imageSmoothingEnabled = true;
                    ctx.imageSmoothingQuality = 'high';
                    ctx.drawImage(img, 0, 0, w, h);

                    const mime = (file.type === 'image/png' && file.size < 600000) ? 'image/png' : 'image/jpeg';
                    const compressedBase64 = canvas.toDataURL(mime, quality);

                    canvas.toBlob(blob => {
                        if (blob) {
                            const ext = mime === 'image/png' ? '.png' : '.jpg';
                            const newFile = new File([blob], file.name.replace(/\.[^.]+$/, '') + ext, { type: mime });
                            resolve({ file: newFile, base64: compressedBase64 });
                        } else {
                            resolve({ file: file, base64: base64Data });
                        }
                    }, mime, quality);
                };
                img.onerror = () => resolve({ file: file, base64: base64Data });
                img.src = base64Data;
            };
            reader.onerror = () => resolve({ file: file, base64: null });
            reader.readAsDataURL(file);
        });
    }

    async function previewMaterialUploadFile(input) {
        if (!input.files || !input.files[0]) return;
        const originalFile = input.files[0];

        // 1. แสดงสถานะกำลังบีบอัดและแปลงรูปภาพ
        const urlInput = document.getElementById('edit-mat-image-url');
        const prevUrl = urlInput ? urlInput.value : '';
        if (urlInput) {
            urlInput.value = 'กำลังบีบอัดภาพและแปลงเป็น URL...';
            urlInput.classList.add('animate-pulse');
        }

        // 2. บีบอัดภาพให้คมชัดสูงสุด (1200px คุณภาพ 92%)
        const compressed = await compressImageFile(originalFile, 1200, 0.92);
        const fileToSend = compressed.file;
        const base64ToSend = compressed.base64;

        // แสดงตัวอย่างภาพทันที
        const previewImg = document.getElementById('edit-mat-preview-img');
        if (previewImg && base64ToSend) {
            previewImg.src = base64ToSend;
        }

        // 3. ส่งข้อมูลขึ้นเซิร์ฟเวอร์เพื่อแปลงเป็น URL ถาวร
        const formData = new FormData();
        if (base64ToSend) {
            formData.append('image_base64', base64ToSend);
        }
        if (fileToSend && fileToSend.size < 1900000) {
            formData.append('image_file', fileToSend);
        }
        formData.append('_token', csrfToken);

        try {
            const res = await fetch("{{ route('admin.receipts.price_tracker.upload_image') }}", {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: formData
            });
            const data = await res.json();
            if (data.success && data.url) {
                if (urlInput) {
                    urlInput.value = data.url;
                    urlInput.classList.remove('animate-pulse');
                }
                if (previewImg) previewImg.src = data.url;
                const picker = document.getElementById('preset-ingredient-picker');
                if (picker && !picker.querySelector(`button[data-url="${data.url}"]`)) {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.dataset.url = data.url;
                    btn.title = 'ภาพที่อัปโหลดบน Cloud';
                    btn.onclick = () => selectPresetMaterialImage(data.url);
                    btn.className = 'w-9 h-9 rounded-lg overflow-hidden border border-emerald-300 hover:border-[#E50914] shrink-0 transition-all cursor-pointer';
                    btn.innerHTML = `<img src="${data.url}" alt="Cloud" class="w-full h-full object-cover">`;
                    picker.appendChild(btn);
                }
                input.value = ''; // เคลียร์ไฟล์ต้นฉบับออกจาก input ป้องกันการส่งซ้ำตอนบันทึก
                showPriceToast('บีบอัดภาพ & บันทึกลง Cloud DB ถาวรสำเร็จ');
            } else {
                if (urlInput) {
                    urlInput.value = prevUrl;
                    urlInput.classList.remove('animate-pulse');
                }
                alert(data.message || 'เกิดข้อผิดพลาดในการแปลงรูปภาพเป็น URL');
            }
        } catch (err) {
            console.error('Upload failed:', err);
            if (urlInput) {
                urlInput.value = prevUrl;
                urlInput.classList.remove('animate-pulse');
            }
            alert('ไม่สามารถอัปโหลดได้ กรุณาลองใหม่อีกครั้ง');
        }
    }

    function selectPresetMaterialImage(url) {
        const fileInput = document.getElementById('edit-mat-file-input');
        if (fileInput) fileInput.value = '';
        document.getElementById('edit-mat-image-url').value = url;
        document.getElementById('edit-mat-preview-img').src = url;
    }

    function recalculateModalStickCost() {
        const price = parseFloat(document.getElementById('edit-mat-price')?.value || '0');
        const yieldSticks = parseFloat(document.getElementById('edit-mat-yield')?.value || '1');
        if (yieldSticks > 0) {
            const stickCost = price / yieldSticks;
            document.getElementById('edit-mat-stick').value = stickCost.toFixed(2);
        }
        onModalPacksChanged();
    }

    function onModalPacksChanged() {
        const packsEl = document.getElementById('edit-mat-packs');
        const yieldEl = document.getElementById('edit-mat-yield');
        const sellableEl = document.getElementById('edit-mat-sellable-sticks');
        if (packsEl && yieldEl && sellableEl) {
            const packs = parseFloat(packsEl.value || '0');
            const yieldSticks = parseFloat(yieldEl.value || '0');
            if (!Number.isNaN(packs) && !Number.isNaN(yieldSticks) && packs >= 0 && yieldSticks >= 0) {
                sellableEl.value = String(Math.round(packs * yieldSticks));
            }
        }
        recalculateModalProfit();
    }

    function recalculateModalProfit() {
        const sellingPrice = parseFloat(document.getElementById('edit-mat-selling-price')?.value || '0');
        const stickCost = parseFloat(document.getElementById('edit-mat-stick')?.value || '0');
        const sellableSticks = parseFloat(document.getElementById('edit-mat-sellable-sticks')?.value || '0');
        const profitEl = document.getElementById('edit-mat-expected-profit');
        if (!profitEl) return;

        if (sellingPrice > 0 && sellableSticks > 0) {
            const totalProfit = (sellingPrice - stickCost) * sellableSticks;
            profitEl.value = totalProfit.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            profitEl.className = totalProfit >= 0
                ? 'w-full px-3 py-2 rounded-xl bg-emerald-50/70 border border-emerald-200 text-sm font-bold text-emerald-700 focus:outline-none cursor-default'
                : 'w-full px-3 py-2 rounded-xl bg-rose-50/70 border border-rose-200 text-sm font-bold text-[#E60023] focus:outline-none cursor-default';
        } else {
            profitEl.value = '0.00';
            profitEl.className = 'w-full px-3 py-2 rounded-xl bg-emerald-50/70 border border-emerald-200 text-sm font-bold text-emerald-700 focus:outline-none cursor-default';
        }
    }

    async function submitMaterialEditForm(event) {
        event.preventDefault();
        const form = document.getElementById('mat-edit-form');
        const matId = document.getElementById('edit-mat-id').value;
        const submitBtn = document.getElementById('edit-mat-submit-btn');
        if (!form) return;

        const isCreate = !matId;
        const targetUrl = isCreate
            ? "{{ route('admin.receipts.price_tracker.store_material') }}"
            : `/admin/price-tracker/materials/${matId}`;

        const formData = new FormData(form);
        if (!document.getElementById('edit-mat-record-history').checked) {
            formData.set('record_history', '0');
        }

        // หากมี URL รูปภาพที่แปลงแล้ว ให้ใช้ URL นั้นเป็นหลัก และลบ image_file ดิบออก
        const currentImgUrl = document.getElementById('edit-mat-image-url')?.value;
        if (currentImgUrl && (currentImgUrl.startsWith('http') || currentImgUrl.startsWith('assets/') || currentImgUrl.startsWith('/'))) {
            formData.set('image_url', currentImgUrl);
            formData.delete('image_file');
        }

        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.textContent = 'กำลังบันทึก...';
        }

        try {
            const res = await fetch(targetUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: formData,
            });

            if (res.status === 401) {
                alert('เซสชันการเข้าสู่ระบบหมดอายุ กรุณาเข้าสู่ระบบใหม่อีกครั้ง');
                window.location.href = "{{ route('login') }}?redirect=" + encodeURIComponent(window.location.pathname);
                return;
            }

            const result = await res.json();
            if (!res.ok || !result.success) {
                alert(result.message || 'เกิดข้อผิดพลาดในการบันทึกข้อมูล');
                return;
            }

            if (isCreate) {
                closeMaterialEditModal();
                showPriceToast(result.message || 'เพิ่มรายการวัตถุดิบและข้อมูลสต็อกเรียบร้อยแล้ว');
                setTimeout(() => window.location.reload(), 300);
                return;
            }

            const item = result.material;
            const card = document.getElementById(`mat-card-${item.id}`);
            if (card) {
                let currentModal = {};
                try {
                    currentModal = JSON.parse(card.getAttribute('data-modal') || '{}');
                } catch (e) {}

                const resolvedImg = item.image_url || currentModal.image_url;
                const scanNamesList = Array.isArray(item.scan_names) ? item.scan_names : [];
                const updatedModal = {
                    ...currentModal,
                    name: item.name,
                    scan_names: scanNamesList,
                    purchase_unit: item.purchase_unit,
                    latest_cost_price: item.latest_cost_price,
                    yield_sticks_per_unit: item.yield_sticks_per_unit,
                    cost_per_stick: item.cost_per_stick,
                    vendor_name: item.vendor_name,
                    category_slug: item.category_slug || currentModal.category_slug,
                    image_url: resolvedImg,
                    price_change_amount: item.price_change_amount,
                    price_change_percent: item.price_change_percent,
                    today_stock_sticks: item.today_stock_sticks !== undefined ? item.today_stock_sticks : currentModal.today_stock_sticks,
                    selling_price: item.selling_price !== undefined ? item.selling_price : currentModal.selling_price,
                    material_group: item.material_group !== undefined ? (item.material_group || '') : (currentModal.material_group || ''),
                    resolved_material_group: item.resolved_material_group || currentModal.resolved_material_group || 'ingredients',
                };

                const scanNamesSearchStr = scanNamesList.map(sn => {
                    if (typeof sn === 'object' && sn !== null) {
                        return `${sn.name || ''} ${sn.vendor || ''}`.trim();
                    }
                    return String(sn || '').trim();
                }).filter(Boolean).join(' ');
                card.setAttribute('data-modal', JSON.stringify(updatedModal));
                card.setAttribute('data-group', updatedModal.resolved_material_group);
                refreshMaterialGroupCounts();
                card.setAttribute('data-name', `${item.name} ${item.vendor_name} ${scanNamesSearchStr}`.toLowerCase());
                card.setAttribute('data-price', String(item.latest_cost_price));
                card.setAttribute('data-stick', String(item.cost_per_stick));
                card.setAttribute('data-change', String(Math.abs(item.price_change_amount || 0)));
                if (item.today_stock_sticks !== undefined) {
                    card.setAttribute('data-stock', String(item.today_stock_sticks));
                }
                if (item.category_slug) {
                    card.setAttribute('data-cats', item.category_slug);
                    const catBadgeEl = card.querySelector('[data-role="mat-category-badge"]');
                    if (catBadgeEl) {
                        const catObj = typeof categoriesData !== 'undefined' ? categoriesData[item.category_slug] : null;
                        const optEl = document.querySelector(`#edit-mat-category option[value="${item.category_slug}"]`);
                        const catLabel = (catObj && catObj.name) ? catObj.name : (optEl ? optEl.textContent.trim() : '');
                        if (catLabel) catBadgeEl.textContent = catLabel;
                    }
                }

                const imgEl = card.querySelector('[data-role="mat-img"]');
                if (imgEl && resolvedImg) imgEl.src = resolvedImg;

                const nameEl = card.querySelector('[data-role="mat-name"]');
                if (nameEl) nameEl.textContent = item.name;

                const unitEl = card.querySelector('[data-role="mat-unit"]');
                if (unitEl) unitEl.textContent = `หน่วยซื้อ: ${item.purchase_unit}`;

                const priceEl = card.querySelector('[data-role="latest-price"]');
                if (priceEl) priceEl.textContent = `฿${formatLatestPrice(item.latest_cost_price)}`;

                const unitSuffixEl = card.querySelector('[data-role="latest-unit-suffix"]');
                if (unitSuffixEl) unitSuffixEl.textContent = `/${item.purchase_unit}`;

                const stickEl = card.querySelector('[data-role="stick-cost"]');
                if (stickEl) stickEl.textContent = `฿${Number(item.cost_per_stick).toFixed(2)}`;

                const yieldSuffixEl = card.querySelector('[data-role="yield-suffix"]');
                if (yieldSuffixEl) yieldSuffixEl.textContent = `(${Number(item.yield_sticks_per_unit).toFixed(2)} ไม้/หน่วย)`;

                const vendorEl = card.querySelector('[data-role="vendor-name"]');
                if (vendorEl) vendorEl.textContent = item.vendor_name;

                const badgeWrap = card.querySelector('[data-role="status-badge"]');
                if (badgeWrap) {
                    const diff = Number(item.price_change_amount || 0);
                    const pct = Number(item.price_change_percent || 0);
                    if (diff > 0) {
                        badgeWrap.innerHTML = `<span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold inline-flex items-center gap-1 bg-[#FDE8EA] text-[#E60023]"><span>▲ ขึ้น</span><span>${Math.abs(diff)} บ.</span><span>(${Math.abs(pct)}%)</span></span>`;
                    } else if (diff < 0) {
                        badgeWrap.innerHTML = `<span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold inline-flex items-center gap-1 bg-[#DDF8E8] text-[#15803D]"><span>▼ ลด</span><span>${Math.abs(diff)} บ.</span><span>(${Math.abs(pct)}%)</span></span>`;
                    } else {
                        badgeWrap.innerHTML = `<span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#F1EFF8] text-[#534B6E] inline-flex items-center gap-1"><span>▬ ราคาคงเดิม</span></span>`;
                    }
                }
            }

            closeMaterialEditModal();
            applyMaterialFilters();
            showPriceToast(result.message || 'บันทึกรายการเรียบร้อยแล้ว');

            // 🔄 Broadcast to POS Cashier & Online Order screens to synchronize category, image & name immediately!
            if ('BroadcastChannel' in window) {
                try {
                    const msgPayload = {
                        action: 'material_updated',
                        material_id: item.id,
                        name: item.name,
                        category_slug: item.category_slug || '',
                        image_url: resolvedImg,
                        stock_sticks: item.today_stock_sticks !== undefined ? item.today_stock_sticks : null,
                        selling_price: item.selling_price !== undefined ? item.selling_price : null,
                    };
                    const posChannel = new BroadcastChannel('mala_pos_sync_channel');
                    posChannel.postMessage(msgPayload);
                    const catSyncChannel = new BroadcastChannel('mala_category_sync_channel');
                    catSyncChannel.postMessage(msgPayload);
                } catch (e) {}
            }
        } catch (err) {
            alert('ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้ กรุณาลองใหม่อีกครั้ง');
        } finally {
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<span>💾 บันทึกการแก้ไขรายการ</span>';
            }
        }
    }

    // 9. POPUP 2: Open & Submit Hero Cover Image & Banner Modal
    function openHeroEditModal(event) {
        if (event) {
            event.stopPropagation();
            event.preventDefault();
        }
        const fileInput = document.getElementById('edit-hero-file-input');
        if (fileInput) fileInput.value = '';

        const currentHeroSrc = document.getElementById('hero-cover-img')?.src || '';
        document.getElementById('edit-hero-preview-img').src = currentHeroSrc;
        document.getElementById('edit-hero-image-url').value = currentHeroSrc;
        document.getElementById('edit-hero-title').value = document.getElementById('hero-info-title')?.textContent.trim() || '';
        document.getElementById('edit-hero-subtitle').value = document.getElementById('hero-info-subtitle')?.textContent.trim() || '';

        const modal = document.getElementById('hero-edit-modal');
        if (modal) {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }
    }

    function closeHeroEditModal() {
        const modal = document.getElementById('hero-edit-modal');
        if (!modal) return;
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    async function previewHeroUploadFile(input) {
        if (!input.files || !input.files[0]) return;
        const originalFile = input.files[0];

        const urlInput = document.getElementById('edit-hero-image-url');
        const prevUrl = urlInput ? urlInput.value : '';
        if (urlInput) {
            urlInput.value = 'กำลังแปลงรูปเป็น URL...';
            urlInput.classList.add('animate-pulse');
        }

        const compressed = await compressImageFile(originalFile, 1200, 0.88);
        const fileToSend = compressed.file || originalFile;
        const base64ToSend = compressed.base64;

        const previewImg = document.getElementById('edit-hero-preview-img');
        if (previewImg && base64ToSend) {
            previewImg.src = base64ToSend;
        }

        const formData = new FormData();
        if (base64ToSend) {
            formData.append('image_base64', base64ToSend);
        }
        if (fileToSend && fileToSend.size < 1900000) {
            formData.append('image_file', fileToSend);
        }
        formData.append('_token', csrfToken);

        try {
            const res = await fetch("{{ route('admin.receipts.price_tracker.upload_image') }}", {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: formData
            });
            const data = await res.json();
            if (data.success && data.url) {
                if (urlInput) {
                    urlInput.value = data.url;
                    urlInput.classList.remove('animate-pulse');
                }
                if (previewImg) previewImg.src = data.url;
                input.value = '';
                showPriceToast('แปลงรูปภาพปกเป็น URL เรียบร้อยแล้ว');
            } else {
                if (urlInput) {
                    urlInput.value = prevUrl;
                    urlInput.classList.remove('animate-pulse');
                }
            }
        } catch (err) {
            console.error('Hero upload failed:', err);
            if (urlInput) {
                urlInput.value = prevUrl;
                urlInput.classList.remove('animate-pulse');
            }
        }
    }

    function selectPresetHeroImage(url) {
        const fileInput = document.getElementById('edit-hero-file-input');
        if (fileInput) fileInput.value = '';
        document.getElementById('edit-hero-image-url').value = url;
        document.getElementById('edit-hero-preview-img').src = url;
    }

    async function submitHeroEditForm(event) {
        event.preventDefault();
        const form = document.getElementById('hero-edit-form');
        const submitBtn = document.getElementById('edit-hero-submit-btn');
        if (!form) return;

        const formData = new FormData(form);
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.textContent = 'กำลังบันทึก...';
        }

        try {
            const res = await fetch('{{ route('admin.receipts.price_tracker.update_hero') }}', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: formData,
            });
            const result = await res.json();
            if (!res.ok || !result.success) {
                alert(result.message || 'เกิดข้อผิดพลาดในการบันทึกภาพปก');
                return;
            }

            if (result.hero) {
                const heroImgEl = document.getElementById('hero-cover-img');
                if (heroImgEl && result.hero.hero_image) {
                    heroImgEl.src = result.hero.hero_image;
                }
                const titleEl = document.getElementById('hero-info-title');
                if (titleEl && result.hero.hero_title) {
                    titleEl.textContent = result.hero.hero_title;
                }
                const subEl = document.getElementById('hero-info-subtitle');
                if (subEl && result.hero.hero_subtitle) {
                    subEl.textContent = result.hero.hero_subtitle;
                }
            }

            closeHeroEditModal();
            showPriceToast(result.message || 'อัปเดตภาพปกเรียบร้อยแล้ว');
        } catch (err) {
            alert('ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้ กรุณาลองใหม่อีกครั้ง');
        } finally {
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<span>💾 บันทึกภาพปกและข้อมูล</span>';
            }
        }
    }

    // 10. Real-Time Multi-Tab Price & Inventory Stock Synchronization
    async function refreshPriceTrackerData() {
        try {
            const res = await fetch('{{ route('admin.receipts.price_tracker') }}?json=1', {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            if (!res.ok) return;
            const payload = await res.json();
            if (!payload || !Array.isArray(payload.materials)) return;

            if (payload.summary) {
                const bAll = document.getElementById('badge-count-all');
                if (bAll) bAll.textContent = String(payload.summary.total_materials || 0);
            }

            payload.materials.forEach(item => {
                const card = document.getElementById(`mat-card-${item.id}`);
                if (!card) return;

                card.dataset.price = String(item.latest_cost_price);
                card.dataset.stick = String(item.cost_per_stick);
                card.dataset.change = String(Math.abs(item.price_change_amount || 0));
                card.dataset.available = item.is_available_today ? '1' : '0';
                card.dataset.bought = item.is_bought_today ? '1' : '0';
                card.dataset.opening = String(item.today_opening_sticks || 0);
                card.dataset.stock = String(item.today_stock_sticks || 0);
                if (item.category_slug) {
                    card.setAttribute('data-cats', item.category_slug);
                    const catBadgeEl = card.querySelector('[data-role="mat-category-badge"]');
                    if (catBadgeEl) {
                        const catObj = typeof categoriesData !== 'undefined' ? categoriesData[item.category_slug] : null;
                        const optEl = document.querySelector(`#edit-mat-category option[value="${item.category_slug}"]`);
                        const catLabel = (catObj && catObj.name) ? catObj.name : (optEl ? optEl.textContent.trim() : '');
                        if (catLabel) catBadgeEl.textContent = catLabel;
                    }
                }

                const nameEl = card.querySelector('[data-role="mat-name"]');
                if (nameEl && item.name) nameEl.textContent = item.name;

                const imgEl = card.querySelector('[data-role="mat-img"]');
                if (imgEl && item.image_url) imgEl.src = item.image_url;

                const priceEl = card.querySelector('[data-role="latest-price"]');
                if (priceEl) priceEl.textContent = `฿${formatLatestPrice(item.latest_cost_price)}`;

                const stickEl = card.querySelector('[data-role="stick-cost"]');
                if (stickEl) stickEl.textContent = `฿${Number(item.cost_per_stick).toFixed(2)}`;

                const vendorEl = card.querySelector('[data-role="vendor-name"]');
                if (vendorEl) vendorEl.textContent = item.vendor_name;

                // Update Availability Badge on Card
                const availBadge = card.querySelector('.mat-avail-badge');
                if (availBadge) {
                    if (item.is_bought_today) {
                        availBadge.className = 'mat-avail-badge px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-[#D4F435] text-[#143D02] border border-[#BDEB18] shadow-2xs inline-flex items-center gap-1 select-none whitespace-nowrap';
                        availBadge.title = 'ซื้อวันนี้: มีรายการสั่งซื้อในใบเสร็จวันนี้';
                        availBadge.innerHTML = '<span class="w-1.5 h-1.5 rounded-full bg-[#15803D] animate-pulse"></span><span>ซื้อวันนี้</span>';
                    } else if (item.is_available_today) {
                        availBadge.className = 'mat-avail-badge px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200/90 shadow-2xs inline-flex items-center gap-1 select-none whitespace-nowrap';
                        availBadge.title = `สต็อกพร้อมขาย: (ยกมา ${item.today_opening_sticks || 0} ไม้ • ปัจจุบัน ${item.today_stock_sticks || 0} ไม้)`;
                        availBadge.innerHTML = '<span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span><span>สต็อกพร้อมขาย</span>';
                    } else {
                        availBadge.className = 'mat-avail-badge px-2 py-0.5 rounded-full text-[10px] font-medium bg-slate-100 text-slate-400 border border-slate-200/90 inline-flex items-center gap-1 select-none whitespace-nowrap';
                        availBadge.title = 'ไม่มีรายการวันนี้: ไม่พบการซื้อในวันนี้ และไม่มีสต็อกไม้คงเหลือ';
                        availBadge.innerHTML = '<span class="w-1.5 h-1.5 rounded-full bg-slate-300"></span><span>ไม่พบรายการ</span>';
                    }
                }

                const rawJson = card.getAttribute('data-modal');
                if (rawJson) {
                    try {
                        const d = JSON.parse(rawJson);
                        if (item.name) d.name = item.name;
                        if (item.category_slug) d.category_slug = item.category_slug;
                        if (item.image_url) d.image_url = item.image_url;
                        if (typeof item.is_approved_for_sale !== 'undefined') {
                            d.is_approved_for_sale = item.is_approved_for_sale;
                        }
                        card.setAttribute('data-modal', JSON.stringify(d));
                    } catch (e) {}
                }
            });

            applyMaterialFilters();
        } catch (err) {
            // Silent background poll
        }
    }

    // 10. POPUP 3: CREATE NEW CATEGORY
    function openCreateCategoryModal() {
        const modal = document.getElementById('category-create-modal');
        if (!modal) return;
        document.getElementById('category-create-form').reset();
        document.getElementById('create-cat-preview-img').src = "{{ asset('assets/categories/all.png') }}";
        const checkEl = document.getElementById('create-cat-is-active');
        if (checkEl) checkEl.checked = true;
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        setTimeout(() => document.getElementById('create-cat-name')?.focus(), 50);
    }

    function closeCreateCategoryModal() {
        const modal = document.getElementById('category-create-modal');
        if (!modal) return;
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    function autoGenerateCategorySlug(name) {
        const slugInput = document.getElementById('create-cat-slug');
        if (!slugInput) return;
        const clean = name.trim().toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');
        if (clean) {
            slugInput.value = clean;
        }
    }

    async function previewCategoryUploadFile(input) {
        if (!input.files || !input.files[0]) return;
        const originalFile = input.files[0];

        const urlInput = document.getElementById('create-cat-image-url');
        const prevUrl = urlInput ? urlInput.value : '';
        if (urlInput) {
            urlInput.value = 'กำลังแปลงรูปเป็น URL...';
            urlInput.classList.add('animate-pulse');
        }

        const compressed = await compressImageFile(originalFile, 800, 0.88);
        const fileToSend = compressed.file || originalFile;
        const base64ToSend = compressed.base64;

        const previewImg = document.getElementById('create-cat-preview-img');
        if (previewImg && base64ToSend) {
            previewImg.src = base64ToSend;
        }

        const formData = new FormData();
        if (base64ToSend) {
            formData.append('image_base64', base64ToSend);
        }
        if (fileToSend && fileToSend.size < 1900000) {
            formData.append('image_file', fileToSend);
        }
        formData.append('_token', csrfToken);

        try {
            const res = await fetch("{{ route('admin.receipts.price_tracker.upload_image') }}", {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: formData
            });
            const data = await res.json();
            if (data.success && data.url) {
                if (urlInput) {
                    urlInput.value = data.url;
                    urlInput.classList.remove('animate-pulse');
                }
                if (previewImg) previewImg.src = data.url;
                input.value = '';
                showPriceToast('แปลงรูปไอคอนเป็น URL เรียบร้อยแล้ว');
            } else {
                if (urlInput) {
                    urlInput.value = prevUrl;
                    urlInput.classList.remove('animate-pulse');
                }
            }
        } catch (err) {
            console.error('Category upload failed:', err);
            if (urlInput) {
                urlInput.value = prevUrl;
                urlInput.classList.remove('animate-pulse');
            }
        }
    }

    function updateCategoryPreviewFromUrl(url) {
        if (!url) return;
        document.getElementById('create-cat-preview-img').src = url;
    }

    function selectPresetCategoryImage(url) {
        document.getElementById('create-cat-preview-img').src = url;
        document.getElementById('create-cat-image-url').value = url;
        document.getElementById('create-cat-file-input').value = '';
    }

    async function submitCreateCategoryForm(e) {
        e.preventDefault();
        const form = document.getElementById('category-create-form');
        const submitBtn = document.getElementById('btn-save-category');
        const originalBtnHtml = submitBtn.innerHTML;

        submitBtn.disabled = true;
        submitBtn.innerHTML = '<span>⏳ กำลังบันทึก...</span>';

        const formData = new FormData(form);
        const isActiveCheck = document.getElementById('create-cat-is-active');
        if (isActiveCheck) {
            formData.set('is_active', isActiveCheck.checked ? '1' : '0');
        }

        try {
            const res = await fetch("{{ route('admin.categories.store') }}", {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    'Accept': 'application/json'
                },
                body: formData
            });

            const data = await res.json();
            if (res.ok && data.success) {
                if (data.category) {
                    broadcastCategorySync({
                        action: 'category_created',
                        slug: data.category.slug,
                        name: data.category.name,
                        icon: data.category.icon,
                        is_active: !!data.category.is_active
                    });
                }
                closeCreateCategoryModal();
                showPriceToast(data.message || 'สร้างแถบหมวดหมู่เรียบร้อยแล้ว');
                setTimeout(() => window.location.reload(), 600);
            } else {
                alert('เกิดข้อผิดพลาด: ' + (data.message || 'ไม่สามารถบันทึกหมวดหมู่ได้'));
            }
        } catch (err) {
            alert('เกิดข้อผิดพลาดในการเชื่อมต่อเซิร์ฟเวอร์');
        } finally {
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalBtnHtml;
        }
    }

    // 10.1 Category 3-Lines (☰) Settings Dropdowns & Edit/Delete
    let categoriesData = @json($categories->keyBy('slug'));

    // Move dropdown to <body> before positioning: parents with backdrop-filter (sticky bar / modal overlay)
    // become the containing block for position:fixed, which made the menu float away from the ☰ button.
    function positionCategoryDropdown(dropdown, btn) {
        if (dropdown.parentElement !== document.body) {
            document.body.appendChild(dropdown);
        }
        const rect = btn.getBoundingClientRect();
        dropdown.style.position = 'fixed';
        dropdown.style.top = `${rect.bottom + 6}px`;
        dropdown.style.left = `${Math.max(12, Math.min(window.innerWidth - 270, rect.right - 256))}px`;
        dropdown.style.zIndex = '999999';
        dropdown.classList.remove('hidden');
    }

    // Close category dropdowns on scroll/resize so they never drift away from the button
    ['scroll', 'resize'].forEach(evt => window.addEventListener(evt, () => {
        ['category-settings-dropdown', 'main-category-settings-dropdown'].forEach(id => {
            document.getElementById(id)?.classList.add('hidden');
        });
    }, { passive: true }));

    function toggleCategorySettingsDropdown(event) {
        if (event) {
            event.stopPropagation();
            event.preventDefault();
        }
        const dropdown = document.getElementById('category-settings-dropdown');
        const btn = document.getElementById('btn-cat-settings-trigger');
        if (!dropdown || !btn) return;

        if (!dropdown.classList.contains('hidden')) {
            dropdown.classList.add('hidden');
            return;
        }

        // Close other dropdowns if open
        const mainCatDropdown = document.getElementById('main-category-settings-dropdown');
        if (mainCatDropdown) mainCatDropdown.classList.add('hidden');
        const masterDropdown = document.getElementById('master-options-dropdown');
        if (masterDropdown) masterDropdown.classList.add('hidden');

        positionCategoryDropdown(dropdown, btn);
    }

    function toggleMainCategorySettingsDropdown(event) {
        if (event) {
            event.stopPropagation();
            event.preventDefault();
        }
        const dropdown = document.getElementById('main-category-settings-dropdown');
        const btn = document.getElementById('btn-cat-main-settings-trigger');
        if (!dropdown || !btn) return;

        if (!dropdown.classList.contains('hidden')) {
            dropdown.classList.add('hidden');
            return;
        }

        // Close other dropdowns if open
        const catDropdown = document.getElementById('category-settings-dropdown');
        if (catDropdown) catDropdown.classList.add('hidden');
        const masterDropdown = document.getElementById('master-options-dropdown');
        if (masterDropdown) masterDropdown.classList.add('hidden');

        positionCategoryDropdown(dropdown, btn);
    }

    function openEditCategoryFromDropdown() {
        const dropdown = document.getElementById('category-settings-dropdown');
        if (dropdown) dropdown.classList.add('hidden');

        const catSelect = document.getElementById('edit-mat-category');
        const slug = catSelect ? catSelect.value : '';
        if (slug) {
            openEditCategoryModal(slug);
        } else {
            alert('กรุณาเลือกหมวดหมู่ที่ต้องการแก้ไขก่อน');
        }
    }

    function openEditMainCategoryFromDropdown() {
        const dropdown = document.getElementById('main-category-settings-dropdown');
        if (dropdown) dropdown.classList.add('hidden');

        if (currentMatCategory && currentMatCategory !== 'all') {
            openEditCategoryModal(currentMatCategory);
        } else {
            alert('กรุณาเลือกหมวดหมู่ที่ต้องการแก้ไขก่อน');
        }
    }

    function openEditCategoryModal(slug) {
        const modal = document.getElementById('category-edit-modal');
        if (!modal) return;

        let cat = categoriesData[slug];
        if (!cat) {
            // Find from select options
            const opt = document.querySelector(`#edit-mat-category option[value="${slug}"]`);
            if (opt) {
                cat = {
                    name: opt.getAttribute('data-name') || opt.textContent.trim(),
                    slug: slug,
                    icon: opt.getAttribute('data-icon') || '',
                    is_active: opt.getAttribute('data-active') === '1'
                };
            }
        }

        if (!cat) {
            alert('ไม่พบข้อมูลหมวดหมู่นี้');
            return;
        }

        document.getElementById('edit-cat-target-slug').value = slug;
        document.getElementById('edit-cat-name').value = cat.name || '';
        document.getElementById('edit-cat-slug').value = cat.slug || slug;

        const resolvedIcon = cat.icon
            ? (cat.icon.startsWith('http') ? cat.icon : `/${cat.icon}`)
            : "{{ asset('assets/categories/all.png') }}";

        document.getElementById('edit-cat-preview-img').src = resolvedIcon;
        document.getElementById('edit-cat-image-url').value = cat.icon || '';
        document.getElementById('edit-cat-file-input').value = '';

        const checkEl = document.getElementById('edit-cat-is-active');
        if (checkEl) checkEl.checked = !!cat.is_active;

        modal.classList.remove('hidden');
        modal.classList.add('flex');
        setTimeout(() => document.getElementById('edit-cat-name')?.focus(), 60);
    }

    function closeEditCategoryModal() {
        const modal = document.getElementById('category-edit-modal');
        if (!modal) return;
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    function selectEditPresetCategoryImage(url) {
        document.getElementById('edit-cat-preview-img').src = url;
        document.getElementById('edit-cat-image-url').value = url;
        document.getElementById('edit-cat-file-input').value = '';
    }

    function updateEditCategoryPreviewFromUrl(url) {
        if (!url) return;
        document.getElementById('edit-cat-preview-img').src = url;
    }

    async function previewEditCategoryUploadFile(input) {
        if (!input.files || !input.files[0]) return;
        const originalFile = input.files[0];

        const urlInput = document.getElementById('edit-cat-image-url');
        const prevUrl = urlInput ? urlInput.value : '';
        if (urlInput) {
            urlInput.value = 'กำลังแปลงรูปเป็น URL...';
            urlInput.classList.add('animate-pulse');
        }

        const compressed = await compressImageFile(originalFile, 800, 0.88);
        const fileToSend = compressed.file || originalFile;
        const base64ToSend = compressed.base64;

        const previewImg = document.getElementById('edit-cat-preview-img');
        if (previewImg && base64ToSend) {
            previewImg.src = base64ToSend;
        }

        const formData = new FormData();
        if (base64ToSend) {
            formData.append('image_base64', base64ToSend);
        }
        if (fileToSend && fileToSend.size < 1900000) {
            formData.append('image_file', fileToSend);
        }
        formData.append('_token', csrfToken);

        try {
            const res = await fetch("{{ route('admin.receipts.price_tracker.upload_image') }}", {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: formData
            });
            const data = await res.json();
            if (data.success && data.url) {
                if (urlInput) {
                    urlInput.value = data.url;
                    urlInput.classList.remove('animate-pulse');
                }
                if (previewImg) previewImg.src = data.url;
                input.value = '';
                showPriceToast('แปลงรูปไอคอนเป็น URL เรียบร้อยแล้ว');
            } else {
                if (urlInput) {
                    urlInput.value = prevUrl;
                    urlInput.classList.remove('animate-pulse');
                }
            }
        } catch (err) {
            console.error('Category upload failed:', err);
            if (urlInput) {
                urlInput.value = prevUrl;
                urlInput.classList.remove('animate-pulse');
            }
        }
    }

    // Broadcast category change to Online Order (/order) and Cashier (/pos) tabs
    function broadcastCategorySync(payload) {
        if ('BroadcastChannel' in window) {
            try {
                const ch = new BroadcastChannel('mala_category_sync_channel');
                ch.postMessage(payload);
                ch.close();
            } catch (e) {}
        }
    }

    async function submitEditCategoryForm(e) {
        e.preventDefault();
        const form = document.getElementById('category-edit-form');
        const submitBtn = document.getElementById('btn-update-category');
        const targetSlug = document.getElementById('edit-cat-target-slug').value;
        if (!targetSlug) return;

        const originalBtnHtml = submitBtn.innerHTML;
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<span>⏳ กำลังบันทึก...</span>';

        const formData = new FormData(form);
        const isActiveCheck = document.getElementById('edit-cat-is-active');
        if (isActiveCheck) {
            formData.set('is_active', isActiveCheck.checked ? '1' : '0');
        }

        const updateUrl = `{{ url('/admin/categories') }}/${encodeURIComponent(targetSlug)}/update`;

        try {
            const res = await fetch(updateUrl, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                body: formData
            });

            const data = await res.json();
            if (res.ok && data.success && data.category) {
                const cat = data.category;
                const oldSlug = data.category.old_slug || targetSlug;
                const newSlug = cat.slug;

                // 1. Update categoriesData
                delete categoriesData[oldSlug];
                categoriesData[newSlug] = cat;

                // 2. Update select options in #edit-mat-category
                const opt = document.querySelector(`#edit-mat-category option[value="${oldSlug}"]`);
                if (opt) {
                    opt.value = newSlug;
                    opt.textContent = cat.name;
                    opt.setAttribute('data-name', cat.name);
                    opt.setAttribute('data-icon', cat.icon);
                    opt.setAttribute('data-active', cat.is_active ? '1' : '0');
                }

                // 3. Update category pill button
                const pillBtn = document.querySelector(`.cat-pill-btn[data-cat="${oldSlug}"]`);
                if (pillBtn) {
                    pillBtn.setAttribute('data-cat', newSlug);
                    pillBtn.setAttribute('data-cat-name', cat.name);
                    pillBtn.setAttribute('data-active', cat.is_active ? '1' : '0');
                    pillBtn.setAttribute('onclick', `filterMaterialsByCategory('${newSlug}')`);

                    const img = pillBtn.querySelector('img');
                    if (img && cat.icon) img.src = cat.icon;

                    const labelSpan = pillBtn.querySelector('span.tracking-tight');
                    if (labelSpan) labelSpan.textContent = cat.name;
                }

                // 4. Sync existing cards referencing oldSlug / category name
                document.querySelectorAll('.mat-card').forEach(card => {
                    const cats = (card.getAttribute('data-cats') || '').split(',').filter(Boolean);
                    if (cats.includes(oldSlug) || cats.includes(newSlug)) {
                        const updatedCats = cats.map(c => (c === oldSlug ? newSlug : c));
                        card.setAttribute('data-cats', Array.from(new Set(updatedCats)).join(','));
                        const badgeEl = card.querySelector('[data-role="mat-category-badge"]');
                        if (badgeEl) badgeEl.textContent = cat.name;
                        const rawJson = card.getAttribute('data-modal');
                        if (rawJson) {
                            try {
                                const d = JSON.parse(rawJson);
                                if (d.category_slug === oldSlug) d.category_slug = newSlug;
                                card.setAttribute('data-modal', JSON.stringify(d));
                            } catch (e) {}
                        }
                    }
                });

                // 5. If this category was currently active in view, update active slug & title
                if (currentMatCategory === oldSlug) {
                    currentMatCategory = newSlug;
                    const headingEl = document.getElementById('section-heading-text');
                    if (headingEl) {
                        headingEl.textContent = `หมวดหมู่: ${cat.name}`;
                    }
                    updateCategoryApprovalButtonUI(cat.is_active);
                }
                applyMaterialFilters();

                // 6. Broadcast live update to Online Order & POS Cashier tabs
                broadcastCategorySync({
                    action: 'category_updated',
                    slug: newSlug,
                    old_slug: oldSlug,
                    name: cat.name,
                    icon: cat.icon,
                    is_active: !!cat.is_active
                });

                closeEditCategoryModal();
                renderCustomCategoryDropdownList();
                syncCustomCategoryDropdownLabel();
                showPriceToast(data.message || 'บันทึกการแก้ไขหมวดหมู่สำเร็จแล้ว');
            } else {
                alert('เกิดข้อผิดพลาด: ' + (data.message || 'ไม่สามารถบันทึกการแก้ไขหมวดหมู่ได้'));
            }
        } catch (err) {
            console.error('Update category error:', err);
            alert('เกิดข้อผิดพลาดในการเชื่อมต่อเซิร์ฟเวอร์');
        } finally {
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalBtnHtml;
        }
    }

    function confirmDeleteCategoryFromDropdown() {
        const dropdown = document.getElementById('category-settings-dropdown');
        if (dropdown) dropdown.classList.add('hidden');

        const catSelect = document.getElementById('edit-mat-category');
        const slug = catSelect ? catSelect.value : '';
        if (slug) {
            executeDeleteCategory(slug);
        } else {
            alert('กรุณาเลือกหมวดหมู่ที่ต้องการลบก่อน');
        }
    }

    function confirmDeleteMainCategoryFromDropdown() {
        const dropdown = document.getElementById('main-category-settings-dropdown');
        if (dropdown) dropdown.classList.add('hidden');

        if (currentMatCategory && currentMatCategory !== 'all') {
            executeDeleteCategory(currentMatCategory);
        } else {
            alert('กรุณาเลือกหมวดหมู่ที่ต้องการลบก่อน');
        }
    }

    function confirmDeleteCurrentEditCategory() {
        const targetSlug = document.getElementById('edit-cat-target-slug')?.value;
        if (targetSlug) {
            executeDeleteCategory(targetSlug);
        }
    }

    async function executeDeleteCategory(slug, skipBrowserConfirm = false) {
        if (!slug || slug === 'all') {
            alert('ไม่สามารถลบหมวดหมู่หลักนี้ได้');
            return;
        }

        let catName = slug;
        if (categoriesData[slug] && categoriesData[slug].name) {
            catName = categoriesData[slug].name;
        } else {
            const opt = document.querySelector(`#edit-mat-category option[value="${slug}"]`);
            if (opt) catName = opt.textContent.trim();
        }

        if (!skipBrowserConfirm) {
            const confirmMsg = `คุณแน่ใจหรือไม่ว่าต้องการลบหมวดหมู่ "${catName}" ออกจากระบบ?\n(วัตถุดิบและสินค้าในหมวดนี้จะถูกย้ายไปยังหมวดอื่นโดยอัตโนมัติ เพื่อป้องกันข้อมูลสูญหาย)`;
            if (!confirm(confirmMsg)) return;
        }

        const deleteUrl = `{{ url('/admin/categories') }}/${encodeURIComponent(slug)}/delete`;

        try {
            const res = await fetch(deleteUrl, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            });

            const data = await res.json();
            if (res.ok && data.success) {
                // 1. Remove from categoriesData
                delete categoriesData[slug];

                // 2. Remove option from #edit-mat-category
                const opt = document.querySelector(`#edit-mat-category option[value="${slug}"]`);
                if (opt) opt.remove();

                // 3. Remove pill from category bar
                const pillBtn = document.querySelector(`.cat-pill-btn[data-cat="${slug}"]`);
                if (pillBtn) pillBtn.remove();

                // 4. Reassign existing cards in deleted category to fallback_slug
                const fallbackSlug = data.fallback_slug || '';
                const fallbackCatObj = fallbackSlug && typeof categoriesData !== 'undefined' ? categoriesData[fallbackSlug] : null;
                const fallbackOpt = fallbackSlug ? document.querySelector(`#edit-mat-category option[value="${fallbackSlug}"]`) : null;
                const fallbackName = (fallbackCatObj && fallbackCatObj.name) ? fallbackCatObj.name : (fallbackOpt ? fallbackOpt.textContent.trim() : '');
                if (fallbackSlug) {
                    document.querySelectorAll('.mat-card').forEach(card => {
                        const cats = (card.getAttribute('data-cats') || '').split(',').filter(Boolean);
                        if (cats.includes(slug)) {
                            card.setAttribute('data-cats', fallbackSlug);
                            const badgeEl = card.querySelector('[data-role="mat-category-badge"]');
                            if (badgeEl && fallbackName) badgeEl.textContent = fallbackName;
                            const rawJson = card.getAttribute('data-modal');
                            if (rawJson) {
                                try {
                                    const d = JSON.parse(rawJson);
                                    d.category_slug = fallbackSlug;
                                    card.setAttribute('data-modal', JSON.stringify(d));
                                } catch (e) {}
                            }
                        }
                    });
                }

                // 5. If current view was this category, switch back to 'all', else re-filter
                if (currentMatCategory === slug) {
                    filterMaterialsByCategory('all');
                } else {
                    applyMaterialFilters();
                }

                // 6. Broadcast deletion to Online Order & POS Cashier tabs
                broadcastCategorySync({
                    action: 'category_deleted',
                    slug: slug,
                    old_slug: slug
                });

                closeEditCategoryModal();
                const catSelectEl = document.getElementById('edit-mat-category');
                if (catSelectEl && (!catSelectEl.value || catSelectEl.value === slug) && catSelectEl.options.length > 0) {
                    catSelectEl.value = fallbackSlug || catSelectEl.options[0].value;
                }
                renderCustomCategoryDropdownList();
                syncCustomCategoryDropdownLabel();
                showPriceToast(data.message || `ลบหมวดหมู่ "${catName}" เรียบร้อยแล้ว`);
            } else {
                alert('เกิดข้อผิดพลาด: ' + (data.message || 'ไม่สามารถลบหมวดหมู่ได้'));
            }
        } catch (err) {
            console.error('Delete category error:', err);
            alert('เกิดข้อผิดพลาดในการเชื่อมต่อเซิร์ฟเวอร์');
        }
    }

    let pendingInlineDeleteCatSlug = null;

    function syncCustomCategoryDropdownLabel() {
        const selectEl = document.getElementById('edit-mat-category');
        const labelEl = document.getElementById('cat-dropdown-selected-label');
        if (!selectEl || !labelEl) return;
        const opt = selectEl.options[selectEl.selectedIndex];
        labelEl.textContent = opt ? opt.textContent.trim() : 'เลือกหมวดหมู่';
    }

    function renderCustomCategoryDropdownList() {
        const selectEl = document.getElementById('edit-mat-category');
        const listEl = document.getElementById('cat-dropdown-list');
        if (!selectEl || !listEl) return;

        const currentVal = selectEl.value;
        listEl.innerHTML = '';

        Array.from(selectEl.options).forEach(opt => {
            const slug = opt.value;
            const name = opt.textContent.trim();
            const isSelected = slug === currentVal;

            const row = document.createElement('div');
            row.className = `flex items-center justify-between gap-2 px-3 py-2 text-xs transition-colors ${isSelected ? 'bg-rose-50 text-[#E50914] font-bold' : 'bg-white hover:bg-slate-50 text-slate-700 font-medium'}`;

            const selectBtn = document.createElement('button');
            selectBtn.type = 'button';
            selectBtn.className = 'flex-1 text-left truncate py-0.5 cursor-pointer';
            selectBtn.textContent = name;
            selectBtn.onclick = () => {
                selectEl.value = slug;
                syncCustomCategoryDropdownLabel();
                closeCustomCategoryDropdown();
            };

            const actionsWrap = document.createElement('div');
            actionsWrap.className = 'flex items-center gap-1 shrink-0';

            // Left of 3-dot: Delete [×] button
            const delBtn = document.createElement('button');
            delBtn.type = 'button';
            delBtn.title = `ลบประเภท ${name}`;
            delBtn.className = 'w-6 h-6 rounded-md text-slate-400 hover:text-[#E50914] hover:bg-rose-100/80 flex items-center justify-center transition-colors cursor-pointer';
            delBtn.innerHTML = `<svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>`;
            delBtn.onclick = (ev) => {
                ev.stopPropagation();
                openCategoryDeleteConfirmModal(slug);
            };

            // Far right: 3-dot [⋮] Edit button
            const editBtn = document.createElement('button');
            editBtn.type = 'button';
            editBtn.title = `แก้ไขประเภท ${name}`;
            editBtn.className = 'w-6 h-6 rounded-md text-slate-400 hover:text-slate-800 hover:bg-slate-200/70 flex items-center justify-center transition-colors cursor-pointer';
            editBtn.innerHTML = `<svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="currentColor"><circle cx="12" cy="5" r="2"/><circle cx="12" cy="12" r="2"/><circle cx="12" cy="19" r="2"/></svg>`;
            editBtn.onclick = (ev) => {
                ev.stopPropagation();
                closeCustomCategoryDropdown();
                openEditCategoryModal(slug);
            };

            actionsWrap.appendChild(delBtn);
            actionsWrap.appendChild(editBtn);
            row.appendChild(selectBtn);
            row.appendChild(actionsWrap);
            listEl.appendChild(row);
        });
    }

    function toggleCustomCategoryDropdown(event) {
        if (event) event.stopPropagation();
        const panel = document.getElementById('cat-dropdown-panel');
        if (!panel) return;
        const willOpen = panel.classList.contains('hidden');
        if (willOpen) {
            renderCustomCategoryDropdownList();
            panel.classList.remove('hidden');
        } else {
            panel.classList.add('hidden');
        }
    }

    function closeCustomCategoryDropdown() {
        const panel = document.getElementById('cat-dropdown-panel');
        if (panel) panel.classList.add('hidden');
    }

    document.addEventListener('click', (event) => {
        const wrapper = document.getElementById('cat-dropdown-wrapper');
        if (wrapper && !wrapper.contains(event.target)) {
            closeCustomCategoryDropdown();
        }
    });

    function openCategoryDeleteConfirmModal(slug) {
        pendingInlineDeleteCatSlug = slug;
        const catName = (categoriesData[slug] && categoriesData[slug].name)
            ? categoriesData[slug].name
            : (document.querySelector(`#edit-mat-category option[value="${slug}"]`)?.textContent?.trim() || slug);
        const nameEl = document.getElementById('cat-delete-confirm-name');
        if (nameEl) nameEl.textContent = `"${catName}"`;
        const modal = document.getElementById('cat-delete-confirm-modal');
        if (modal) {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }
    }

    function closeCategoryDeleteConfirmModal() {
        pendingInlineDeleteCatSlug = null;
        const modal = document.getElementById('cat-delete-confirm-modal');
        if (modal) {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
    }

    async function confirmInlineCategoryDelete() {
        const slug = pendingInlineDeleteCatSlug;
        if (!slug) return;
        closeCategoryDeleteConfirmModal();
        await executeDeleteCategory(slug, true);
    }

    async function createCategoryFromInlineDropdown() {
        const input = document.getElementById('cat-dropdown-new-input');
        const addBtn = document.getElementById('cat-dropdown-add-btn');
        if (!input) return;
        const name = input.value.trim();
        if (!name) {
            input.focus();
            return;
        }

        if (addBtn) {
            addBtn.disabled = true;
            addBtn.textContent = '...';
        }

        try {
            const formData = new FormData();
            formData.append('name', name);
            formData.append('is_active', '1');

            const res = await fetch("{{ route('admin.categories.store') }}", {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: formData
            });
            const data = await res.json();
            if (res.ok && data.success && data.category) {
                const cat = data.category;
                categoriesData[cat.slug] = cat;

                const selectEl = document.getElementById('edit-mat-category');
                if (selectEl) {
                    const opt = document.createElement('option');
                    opt.value = cat.slug;
                    opt.textContent = cat.name;
                    selectEl.appendChild(opt);
                    selectEl.value = cat.slug;
                }

                // Append new pill to #category-pills-bar right before '+ เพิ่มหมวดหมู่'
                const pillsBar = document.getElementById('category-pills-bar');
                if (pillsBar) {
                    const addPillBtn = pillsBar.querySelector('button[onclick="openCreateCategoryModal()"]');
                    const newPill = document.createElement('button');
                    newPill.type = 'button';
                    newPill.setAttribute('data-cat', cat.slug);
                    newPill.setAttribute('data-active', cat.is_active ? '1' : '0');
                    newPill.setAttribute('data-cat-name', cat.name);
                    newPill.setAttribute('onclick', `filterMaterialsByCategory('${cat.slug}')`);
                    newPill.className = 'cat-pill-btn shrink-0 whitespace-nowrap h-[44px] px-4 rounded-[14px] bg-white hover:bg-rose-50/50 text-[#1F2430] border border-slate-200/90 shadow-2xs flex items-center gap-2.5 transition-all cursor-pointer';
                    const iconSrc = cat.icon && (cat.icon.startsWith('http') || cat.icon.startsWith('/'))
                        ? cat.icon
                        : `/${(cat.icon || 'assets/categories/all.png').replace(/^\/+/, '')}`;
                    newPill.innerHTML = `<img src="${escapeHtml(iconSrc)}" alt="${escapeHtml(cat.name)}" class="w-7 h-7 rounded-full object-cover shrink-0 border border-slate-100"><span class="text-[13.5px] font-semibold tracking-tight whitespace-nowrap">${escapeHtml(cat.name)}</span>`;
                    if (addPillBtn) {
                        pillsBar.insertBefore(newPill, addPillBtn);
                    } else {
                        pillsBar.appendChild(newPill);
                    }
                }

                broadcastCategorySync({
                    action: 'category_created',
                    slug: cat.slug,
                    name: cat.name,
                    icon: cat.icon,
                    is_active: !!cat.is_active
                });

                input.value = '';
                renderCustomCategoryDropdownList();
                syncCustomCategoryDropdownLabel();
                closeCustomCategoryDropdown();
                showPriceToast(data.message || `เพิ่มหมวดหมู่ "${cat.name}" เรียบร้อยแล้ว`);
            } else {
                alert('เกิดข้อผิดพลาด: ' + (data.message || 'ไม่สามารถเพิ่มหมวดหมู่ได้'));
            }
        } catch (err) {
            console.error('Inline create category error:', err);
            alert('ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้');
        } finally {
            if (addBtn) {
                addBtn.disabled = false;
                addBtn.textContent = '+ เพิ่ม';
            }
        }
    }

    let activeWorkspaceTab = @json($initialWorkspaceTab);
    let ledgerNeedsRefresh = false;

    function ensureWorkspaceIframeLoaded(tabKey) {
        const iframe = document.getElementById(`pt-iframe-${tabKey}`);
        if (iframe && iframe.dataset.src && !iframe.getAttribute('src')) {
            iframe.setAttribute('src', iframe.dataset.src);
        }
    }

    function syncPriceTrackerPaneHeight() {
        if (activeWorkspaceTab !== 'receipts' && activeWorkspaceTab !== 'inventory') return;
        const pane = document.getElementById(`pt-tab-${activeWorkspaceTab}-pane`);
        const iframe = document.getElementById(`pt-iframe-${activeWorkspaceTab}`);
        if (!pane || !iframe) return;
        const rect = pane.getBoundingClientRect();
        const avail = Math.max(600, window.innerHeight - Math.max(0, Math.round(rect.top)));
        iframe.style.height = `${avail}px`;
    }

    async function refreshPriceLedgerSection() {
        try {
            const res = await fetch(`{{ route('admin.receipts.price_tracker') }}?tab=ledger`, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            if (!res.ok) return;
            const html = await res.text();
            const doc = new DOMParser().parseFromString(html, 'text/html');
            const newLedger = doc.getElementById('price-ledger-section');
            const curLedger = document.getElementById('price-ledger-section');
            if (newLedger && curLedger) {
                curLedger.innerHTML = newLedger.innerHTML;
            }
            const newCount = doc.getElementById('pt-ledger-count-badge');
            const curCount = document.getElementById('pt-ledger-count-badge');
            if (newCount && curCount) {
                curCount.textContent = newCount.textContent;
            }
            ledgerNeedsRefresh = false;
        } catch (err) {}
    }

    function updateWorkspaceTabButtonStyles(tabKey) {
        const baseCls = @json($ptBaseBtnCls);
        const activeRedCls = `${baseCls} bg-[#E50914] hover:bg-[#C8102E] text-white border-[#E50914] shadow-md shadow-[#E50914]/25`;
        const inactiveSlateCls = `${baseCls} bg-slate-100 hover:bg-rose-50 text-[#2E3440] hover:text-[#E50914] border-slate-200/80 shadow-xs`;

        const tabsMap = {
            tracker: document.getElementById('pt-tab-btn-tracker'),
            receipts: document.getElementById('pt-tab-btn-receipts'),
            inventory: document.getElementById('pt-tab-btn-inventory'),
            ledger: document.getElementById('pt-tab-btn-ledger'),
        };

        Object.entries(tabsMap).forEach(([key, btn]) => {
            if (!btn) return;
            btn.className = key === tabKey ? activeRedCls : inactiveSlateCls;
        });
    }

    function switchPriceTrackerWorkspaceTab(targetTab, toggleIfSame = false) {
        if (!['tracker', 'receipts', 'inventory', 'ledger'].includes(targetTab)) {
            targetTab = 'tracker';
        }
        if (toggleIfSame && activeWorkspaceTab === targetTab && targetTab !== 'tracker') {
            targetTab = 'tracker';
        }

        activeWorkspaceTab = targetTab;

        const panes = {
            tracker: document.getElementById('pt-tab-tracker-pane'),
            ledger: document.getElementById('pt-tab-ledger-pane'),
            receipts: document.getElementById('pt-tab-receipts-pane'),
            inventory: document.getElementById('pt-tab-inventory-pane'),
        };

        Object.entries(panes).forEach(([key, el]) => {
            if (!el) return;
            if (key === targetTab) {
                el.classList.remove('hidden');
            } else {
                el.classList.add('hidden');
            }
        });

        const pageShell = document.getElementById('price-tracker-page-shell');
        const footerEl = document.getElementById('app-main-footer');
        const isIframeTab = targetTab === 'receipts' || targetTab === 'inventory';

        if (pageShell) {
            if (isIframeTab) {
                pageShell.classList.remove('pb-12');
            } else {
                pageShell.classList.add('pb-12');
            }
        }
        if (footerEl) {
            if (isIframeTab) {
                footerEl.classList.add('hidden');
            } else {
                footerEl.classList.remove('hidden');
            }
        }

        if (isIframeTab) {
            ensureWorkspaceIframeLoaded(targetTab);
            requestAnimationFrame(syncPriceTrackerPaneHeight);
        } else if (targetTab === 'ledger' && ledgerNeedsRefresh) {
            refreshPriceLedgerSection();
        } else if (targetTab === 'tracker') {
            refreshPriceTrackerData();
        }

        updateWorkspaceTabButtonStyles(targetTab);

        try {
            const url = new URL(window.location.href);
            if (targetTab === 'tracker') {
                url.searchParams.delete('tab');
            } else {
                url.searchParams.set('tab', targetTab);
            }
            history.replaceState({ tab: targetTab }, '', url.toString());
        } catch (e) {}
    }

    document.addEventListener('DOMContentLoaded', () => {
        let savedCols = 3;
        try {
            const raw = localStorage.getItem('mala_price_tracker_grid_cols');
            if (raw === '4' || raw === '5') savedCols = Number(raw);
        } catch (e) {}
        setPriceGridColumns(savedCols);
        applyMaterialFilters();
        switchPriceTrackerWorkspaceTab(activeWorkspaceTab, false);

        window.addEventListener('resize', syncPriceTrackerPaneHeight);
        window.addEventListener('load', () => {
            setTimeout(() => {
                ensureWorkspaceIframeLoaded('receipts');
                ensureWorkspaceIframeLoaded('inventory');
            }, 650);
        });

        // Listen for real-time inventory adjustments and receipt scans across tabs
        if ('BroadcastChannel' in window) {
            try {
                const invChannel = new BroadcastChannel('mala_inventory_sync_channel');
                invChannel.onmessage = () => refreshPriceTrackerData();

                const recChannel = new BroadcastChannel('mala_receipt_sync_channel');
                recChannel.onmessage = () => {
                    refreshPriceTrackerData();
                    ledgerNeedsRefresh = true;
                    if (activeWorkspaceTab === 'ledger') {
                        refreshPriceLedgerSection();
                    }
                };
            } catch (e) {}
        }

        setInterval(() => {
            if (!document.hidden) {
                refreshPriceTrackerData();
            }
        }, 25000);
        document.addEventListener('visibilitychange', () => {
            if (document.visibilityState === 'visible') {
                refreshPriceTrackerData();
            }
        });
    });

    // =========================================================================
    // TRUST STORE MENU EDIT MODAL (☰ Button & Card Click + Option Groups)
    // =========================================================================
    let trustMenuOptionGroupsDraft = [];
    let trustMenuPendingBase64 = '';

    function readTrustMenuPayload(prodId) {
        const scriptEl = document.getElementById(`trust-menu-json-${prodId}`);
        if (!scriptEl) return null;
        try {
            return JSON.parse(scriptEl.textContent || '{}');
        } catch (e) {
            return null;
        }
    }

    function openTrustMenuCreateModal(evt) {
        if (evt) {
            evt.stopPropagation();
        }
        trustMenuPendingBase64 = '';
        document.getElementById('trust-menu-edit-id').value = '';
        document.getElementById('trust-menu-edit-modal-title').textContent = 'เพิ่มเมนูร้านใหม่ & ประเภทตัวเลือก';
        const submitBtn = document.getElementById('trust-menu-edit-submit-btn');
        if (submitBtn) submitBtn.textContent = 'บันทึกเพิ่มเมนู';

        document.getElementById('trust-menu-edit-name').value = '';
        document.getElementById('trust-menu-edit-price').value = '';
        document.getElementById('trust-menu-edit-stock').value = '50';
        const catSelect = document.getElementById('trust-menu-edit-category');
        if (catSelect) {
            const matchedCatObj = currentMatCategory !== 'all' && typeof categoriesData !== 'undefined'
                ? categoriesData[currentMatCategory]
                : null;
            if (matchedCatObj?.id) {
                catSelect.value = String(matchedCatObj.id);
            } else if (catSelect.options.length > 0) {
                catSelect.selectedIndex = 0;
            }
        }
        document.getElementById('trust-menu-edit-available').checked = true;
        syncTrustMenuAvailableSwitchUi();
        document.getElementById('trust-menu-edit-description').value = '';
        document.getElementById('trust-menu-edit-img-url').value = '';
        document.getElementById('trust-menu-edit-img-preview').src = '{{ asset('assets/menu/food-fallback.svg') }}';
        const fileInput = document.getElementById('trust-menu-edit-img-file');
        if (fileInput) fileInput.value = '';

        trustMenuOptionGroupsDraft = [
            {
                key: 'drink_style',
                label: 'รูปแบบเครื่องดื่ม',
                type: 'single',
                required: true,
                choices: [
                    { key: 'iced', label: 'เย็น (Iced)', is_default: true, price_delta: 0 },
                    { key: 'hot', label: 'ร้อน (Hot)', is_default: false, price_delta: 0 },
                    { key: 'frappe', label: 'ปั่น (Frappe)', is_default: false, price_delta: 0 },
                ],
            },
            {
                key: 'sweetness',
                label: 'ระดับความหวาน',
                type: 'single',
                required: true,
                choices: [
                    { key: 'no_sugar', label: 'ไม่หวาน (0%)', is_default: false, price_delta: 0 },
                    { key: 'less_sweet', label: 'หวานน้อย (50%)', is_default: false, price_delta: 0 },
                    { key: 'normal_sweet', label: 'หวานปกติ (100%)', is_default: true, price_delta: 0 },
                    { key: 'extra_sweet', label: 'หวานมาก (125%)', is_default: false, price_delta: 0 },
                ],
            },
        ];
        renderTrustMenuOptionGroupsBuilder();

        const modal = document.getElementById('trust-menu-edit-modal');
        if (modal) {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }
    }

    function openTrustMenuEditModal(prodId, evt) {
        if (evt) {
            evt.stopPropagation();
        }
        const data = readTrustMenuPayload(prodId);
        if (!data) return;

        trustMenuPendingBase64 = '';
        document.getElementById('trust-menu-edit-id').value = String(data.id);
        document.getElementById('trust-menu-edit-modal-title').textContent = 'แก้ไขรายละเอียดเมนู & ประเภทตัวเลือก';
        const submitBtn = document.getElementById('trust-menu-edit-submit-btn');
        if (submitBtn) submitBtn.textContent = 'บันทึกการแก้ไขเมนู';
        document.getElementById('trust-menu-edit-name').value = data.name || '';
        document.getElementById('trust-menu-edit-price').value = Number(data.price_per_stick || 0).toFixed(2);
        document.getElementById('trust-menu-edit-stock').value = String(data.stock_sticks ?? 0);
        document.getElementById('trust-menu-edit-category').value = String(data.category_id || '');
        document.getElementById('trust-menu-edit-available').checked = Boolean(data.is_available);
        syncTrustMenuAvailableSwitchUi();
        document.getElementById('trust-menu-edit-description').value = data.description || '';
        document.getElementById('trust-menu-edit-img-url').value = data.image_url || '';
        document.getElementById('trust-menu-edit-img-preview').src = data.display_image || '{{ asset('assets/menu/food-fallback.svg') }}';
        const fileInput = document.getElementById('trust-menu-edit-img-file');
        if (fileInput) fileInput.value = '';

        trustMenuOptionGroupsDraft = Array.isArray(data.options)
            ? JSON.parse(JSON.stringify(data.options))
            : [];
        renderTrustMenuOptionGroupsBuilder();

        const modal = document.getElementById('trust-menu-edit-modal');
        if (modal) {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }
    }

    function syncTrustMenuAvailableSwitchUi() {
        const chk = document.getElementById('trust-menu-edit-available');
        const dot = document.getElementById('trust-menu-edit-avail-dot');
        if (!chk || !dot) return;
        dot.className = chk.checked
            ? 'w-2 h-2 rounded-full bg-emerald-500 transition-colors'
            : 'w-2 h-2 rounded-full bg-slate-400 transition-colors';
    }

    function closeTrustMenuEditModal() {
        const modal = document.getElementById('trust-menu-edit-modal');
        if (modal) {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
    }

    function handleTrustMenuImageFileSelect(input) {
        const file = input?.files?.[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = (e) => {
            const dataUrl = String(e.target?.result || '');
            if (!dataUrl) return;
            trustMenuPendingBase64 = dataUrl;
            const preview = document.getElementById('trust-menu-edit-img-preview');
            if (preview) preview.src = dataUrl;
        };
        reader.readAsDataURL(file);
    }

    function onTrustMenuImageUrlInput(val) {
        const url = String(val || '').trim();
        if (!url) return;
        trustMenuPendingBase64 = '';
        const preview = document.getElementById('trust-menu-edit-img-preview');
        if (preview) preview.src = url.startsWith('http') || url.startsWith('/') ? url : '/' + url.replace(/^\/+/, '');
    }

    function renderTrustMenuOptionGroupsBuilder() {
        const container = document.getElementById('trust-menu-options-container');
        if (!container) return;

        if (!trustMenuOptionGroupsDraft.length) {
            container.innerHTML = `
                <div class="rounded-2xl border border-dashed border-slate-300 bg-slate-50/70 p-4 text-center text-xs text-slate-500">
                    ยังไม่มีตัวเลือกเสริมสำหรับเมนูนี้ กดปุ่ม "+ เพิ่มประเภทตัวเลือกใหม่" ด้านบนเพื่อสร้างตัวเลือกสำหรับหน้า POS
                </div>
            `;
            return;
        }

        container.innerHTML = trustMenuOptionGroupsDraft.map((group, gIdx) => {
            const choicesHtml = (group.choices || []).map((ch, cIdx) => {
                const escapedLabel = String(ch.label || '').replace(/"/g, '&quot;');
                return `
                    <div class="flex items-center gap-2">
                        <label class="flex items-center gap-1 text-[11px] text-slate-600 shrink-0 cursor-pointer" title="ตั้งเป็นค่าเริ่มต้น">
                            <input
                                type="${group.type === 'multi' ? 'checkbox' : 'radio'}"
                                name="trust_opt_default_${gIdx}"
                                ${ch.is_default ? 'checked' : ''}
                                onchange="setTrustOptionChoiceDefault(${gIdx}, ${cIdx}, this.checked)"
                                class="w-3.5 h-3.5 accent-slate-900"
                            >
                            <span class="hidden sm:inline">เริ่มต้น</span>
                        </label>
                        <input
                            type="text"
                            value="${escapedLabel}"
                            oninput="updateTrustOptionChoiceLabel(${gIdx}, ${cIdx}, this.value)"
                            placeholder="ชื่อตัวเลือก เช่น หวานน้อย (50%)"
                            class="flex-1 px-2.5 py-1.5 rounded-lg border border-slate-200 text-xs font-medium text-slate-800 focus:outline-none focus:border-slate-900 bg-white"
                        >
                        <button
                            type="button"
                            onclick="removeTrustOptionChoice(${gIdx}, ${cIdx})"
                            class="w-7 h-7 rounded-lg bg-slate-100 hover:bg-rose-50 text-slate-500 hover:text-[#E50914] flex items-center justify-center text-sm font-bold cursor-pointer shrink-0 transition"
                            title="ลบตัวเลือกนี้"
                        >&times;</button>
                    </div>
                `;
            }).join('');

            const escapedGroupLabel = String(group.label || '').replace(/"/g, '&quot;');
            return `
                <div class="rounded-2xl border border-slate-200 bg-slate-50/60 p-3.5 space-y-2.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <input
                            type="text"
                            value="${escapedGroupLabel}"
                            oninput="updateTrustOptionGroupField(${gIdx}, 'label', this.value)"
                            placeholder="หัวข้อตัวเลือก เช่น ระดับความหวาน"
                            class="flex-1 min-w-[180px] px-3 py-1.5 rounded-xl border border-slate-300 bg-white text-xs font-bold text-slate-900 focus:outline-none focus:border-slate-900"
                        >
                        <select
                            onchange="updateTrustOptionGroupField(${gIdx}, 'type', this.value)"
                            class="px-2.5 py-1.5 rounded-xl border border-slate-200 bg-white text-[11px] font-semibold text-slate-700 focus:outline-none focus:border-slate-900"
                        >
                            <option value="single" ${group.type !== 'multi' ? 'selected' : ''}>เลือกได้ 1 อย่าง</option>
                            <option value="multi" ${group.type === 'multi' ? 'selected' : ''}>เลือกได้หลายอย่าง</option>
                        </select>
                        <button
                            type="button"
                            onclick="removeTrustOptionGroup(${gIdx})"
                            class="px-2.5 py-1.5 rounded-xl bg-white hover:bg-rose-50 border border-slate-200 hover:border-rose-200 text-[11px] font-semibold text-rose-600 cursor-pointer transition"
                        >ลบประเภท</button>
                    </div>
                    <div class="space-y-1.5 pl-1">
                        ${choicesHtml}
                    </div>
                    <div>
                        <button
                            type="button"
                            onclick="addTrustOptionChoice(${gIdx})"
                            class="px-2.5 py-1 rounded-lg border border-dashed border-slate-300 hover:border-slate-900 bg-white text-[11px] font-semibold text-slate-700 cursor-pointer transition"
                        >+ เพิ่มตัวเลือกย่อย</button>
                    </div>
                </div>
            `;
        }).join('');
    }

    function addTrustMenuOptionGroup() {
        trustMenuOptionGroupsDraft.push({
            key: `group_${Date.now()}`,
            label: 'ตัวเลือกเพิ่มเติม',
            type: 'single',
            required: false,
            choices: [
                { key: `c_${Date.now()}_1`, label: 'ตัวเลือกที่ 1', is_default: true, price_delta: 0 },
                { key: `c_${Date.now()}_2`, label: 'ตัวเลือกที่ 2', is_default: false, price_delta: 0 },
            ],
        });
        renderTrustMenuOptionGroupsBuilder();
    }

    function addTrustPresetOptionGroup(presetKey) {
        const presets = {
            sweetness: {
                key: 'sweetness',
                label: 'ระดับความหวาน',
                type: 'single',
                required: true,
                choices: [
                    { key: 'no_sugar', label: 'ไม่หวาน (0%)', is_default: false, price_delta: 0 },
                    { key: 'less_sweet', label: 'หวานน้อย (50%)', is_default: false, price_delta: 0 },
                    { key: 'normal_sweet', label: 'หวานปกติ (100%)', is_default: true, price_delta: 0 },
                    { key: 'extra_sweet', label: 'หวานมาก (125%)', is_default: false, price_delta: 0 },
                ],
            },
            milk: {
                key: 'milk_type',
                label: 'ชนิดนม',
                type: 'single',
                required: true,
                choices: [
                    { key: 'fresh_milk', label: 'นมสดปกติ', is_default: true, price_delta: 0 },
                    { key: 'oat_milk', label: 'นมโอ๊ต (Oat Milk)', is_default: false, price_delta: 0 },
                    { key: 'low_fat', label: 'นมไขมันต่ำ / ถั่วเหลือง', is_default: false, price_delta: 0 },
                ],
            },
            toppings: {
                key: 'toppings',
                label: 'ท็อปปิ้ง / เพิ่มช็อต',
                type: 'multi',
                required: false,
                choices: [
                    { key: 'extra_shot', label: 'เพิ่มช็อตกาแฟ', is_default: false, price_delta: 0 },
                    { key: 'whip_cream', label: 'วิปปิ้งครีม', is_default: false, price_delta: 0 },
                    { key: 'less_ice', label: 'น้ำแข็งน้อย', is_default: false, price_delta: 0 },
                ],
            },
            size: {
                key: 'cup_size',
                label: 'ขนาดแก้ว',
                type: 'single',
                required: true,
                choices: [
                    { key: 'regular_16', label: 'แก้วปกติ (16 oz)', is_default: true, price_delta: 0 },
                    { key: 'large_22', label: 'แก้วใหญ่ (22 oz)', is_default: false, price_delta: 0 },
                ],
            },
        };
        const template = presets[presetKey];
        if (!template) return;
        trustMenuOptionGroupsDraft.push(JSON.parse(JSON.stringify(template)));
        renderTrustMenuOptionGroupsBuilder();
    }

    function removeTrustOptionGroup(gIdx) {
        trustMenuOptionGroupsDraft.splice(gIdx, 1);
        renderTrustMenuOptionGroupsBuilder();
    }

    function updateTrustOptionGroupField(gIdx, field, val) {
        if (!trustMenuOptionGroupsDraft[gIdx]) return;
        trustMenuOptionGroupsDraft[gIdx][field] = val;
        if (field === 'type') {
            renderTrustMenuOptionGroupsBuilder();
        }
    }

    function addTrustOptionChoice(gIdx) {
        if (!trustMenuOptionGroupsDraft[gIdx]) return;
        if (!Array.isArray(trustMenuOptionGroupsDraft[gIdx].choices)) {
            trustMenuOptionGroupsDraft[gIdx].choices = [];
        }
        trustMenuOptionGroupsDraft[gIdx].choices.push({
            key: `choice_${Date.now()}`,
            label: 'ตัวเลือกใหม่',
            is_default: false,
            price_delta: 0,
        });
        renderTrustMenuOptionGroupsBuilder();
    }

    function removeTrustOptionChoice(gIdx, cIdx) {
        if (!trustMenuOptionGroupsDraft[gIdx]?.choices) return;
        trustMenuOptionGroupsDraft[gIdx].choices.splice(cIdx, 1);
        renderTrustMenuOptionGroupsBuilder();
    }

    function updateTrustOptionChoiceLabel(gIdx, cIdx, val) {
        if (!trustMenuOptionGroupsDraft[gIdx]?.choices?.[cIdx]) return;
        trustMenuOptionGroupsDraft[gIdx].choices[cIdx].label = val;
    }

    function setTrustOptionChoiceDefault(gIdx, cIdx, checked) {
        const group = trustMenuOptionGroupsDraft[gIdx];
        if (!group?.choices?.[cIdx]) return;
        if (group.type !== 'multi') {
            group.choices.forEach((c, idx) => {
                c.is_default = idx === cIdx;
            });
        } else {
            group.choices[cIdx].is_default = Boolean(checked);
        }
    }

    async function submitTrustMenuEditForm(evt) {
        evt.preventDefault();
        const prodId = document.getElementById('trust-menu-edit-id').value.trim();
        const isCreate = !prodId;

        const submitBtn = document.getElementById('trust-menu-edit-submit-btn');
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.textContent = 'กำลังบันทึก...';
        }

        const payload = {
            name: document.getElementById('trust-menu-edit-name').value.trim(),
            price_per_stick: Number(document.getElementById('trust-menu-edit-price').value || 0),
            category_id: Number(document.getElementById('trust-menu-edit-category').value),
            stock_sticks: Number(document.getElementById('trust-menu-edit-stock').value || 0),
            is_available: document.getElementById('trust-menu-edit-available').checked ? 1 : 0,
            description: document.getElementById('trust-menu-edit-description').value.trim(),
            image_url: document.getElementById('trust-menu-edit-img-url').value.trim(),
            options_json: trustMenuOptionGroupsDraft,
        };
        if (trustMenuPendingBase64) {
            payload.image_base64 = trustMenuPendingBase64;
        }

        try {
            const url = isCreate
                ? `{{ route('admin.receipts.store_menu.store') }}`
                : `{{ url('/admin/price-tracker/store-menu') }}/${prodId}`;
            const res = await fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify(payload),
            });
            const data = await res.json();
            if (!res.ok || !data.success) {
                throw new Error(data.message || 'ไม่สามารถบันทึกข้อมูลเมนูได้');
            }

            if (data.product) {
                upsertTrustMenuCardDom(data.product);
            }
            closeTrustMenuEditModal();
            showPriceToast(data.message || (isCreate ? 'เพิ่มเมนูร้านเรียบร้อยแล้ว' : 'บันทึกการแก้ไขเมนูและตัวเลือกเรียบร้อยแล้ว'));
        } catch (err) {
            alert(err?.message || 'เกิดข้อผิดพลาดในการบันทึกข้อมูล');
        } finally {
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.textContent = isCreate ? 'บันทึกเพิ่มเมนู' : 'บันทึกการแก้ไขเมนู';
            }
        }
    }

    function upsertTrustMenuCardDom(prod) {
        let card = document.getElementById(`trust-menu-card-${prod.id}`);
        if (!card) {
            const menuGrid = document.getElementById('trust-store-menu-grid');
            if (!menuGrid) return;
            const orderIdx = menuGrid.querySelectorAll('.trust-menu-card').length;
            card = document.createElement('article');
            card.id = `trust-menu-card-${prod.id}`;
            card.setAttribute('data-prod-id', String(prod.id));
            card.setAttribute('data-order', String(orderIdx));
            card.setAttribute('onclick', `openTrustMenuEditModal(${prod.id}, event)`);
            card.className = 'trust-menu-card group bg-white rounded-[20px] p-3.5 sm:p-4 border border-slate-200/90 hover:border-slate-900/50 shadow-xs hover:shadow-md transition-all flex items-center gap-3.5 cursor-pointer';
            card.innerHTML = `
                <script type="application/json" id="trust-menu-json-${prod.id}"><\/script>
                <div class="trust-menu-thumb w-[88px] h-[88px] sm:w-[96px] sm:h-[96px] rounded-[16px] overflow-hidden shrink-0 bg-slate-100 border border-slate-200/70">
                    <img data-role="menu-img" src="{{ asset('assets/menu/food-fallback.svg') }}" alt="" loading="lazy"
                         class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
                         onerror="this.onerror=null;this.src='{{ asset('assets/menu/food-fallback.svg') }}';">
                </div>
                <div class="trust-menu-body min-w-0 flex-1 space-y-1.5">
                    <div class="trust-menu-header flex items-start justify-between gap-2">
                        <div class="trust-menu-title-col min-w-0 flex-1">
                            <h3 data-role="menu-name" class="font-bold text-[15px] text-[#14171F] leading-snug truncate"></h3>
                            <span data-role="menu-cat-badge" class="inline-block mt-0.5 px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 border border-slate-200/70 text-[10px] font-semibold whitespace-nowrap"></span>
                        </div>
                        <div class="trust-menu-actions flex items-center gap-1.5 shrink-0">
                            <span data-role="menu-avail-badge" class="shrink-0 whitespace-nowrap px-2.5 py-0.5 rounded-full text-[10px] font-bold"></span>
                            <button type="button" onclick="event.stopPropagation(); openTrustMenuEditModal(${prod.id}, event)"
                                    class="trust-menu-edit-btn w-8 h-8 rounded-full border border-slate-300 hover:border-[#E50914] bg-white hover:bg-rose-50 text-slate-700 hover:text-[#E50914] flex items-center justify-center shrink-0 transition-all cursor-pointer shadow-2xs active:scale-95"
                                    title="แก้ไขเมนู ราคา รูปภาพ และประเภทตัวเลือก (☰)">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round">
                                    <line x1="4" y1="7" x2="20" y2="7"></line>
                                    <line x1="4" y1="12" x2="20" y2="12"></line>
                                    <line x1="4" y1="17" x2="20" y2="17"></line>
                                </svg>
                            </button>
                        </div>
                    </div>
                    <div data-role="menu-option-chips" class="flex flex-wrap items-center gap-1"></div>
                    <div class="trust-menu-footer flex items-baseline justify-between gap-2 pt-1 border-t border-slate-100">
                        <div class="min-w-0 truncate">
                            <span class="trust-menu-price-label text-[11px] text-slate-500">ราคาขาย</span>
                            <span data-role="menu-price" class="text-base font-extrabold text-slate-900 ml-1"></span>
                        </div>
                        <div class="text-right text-[11px] text-slate-500 shrink-0 whitespace-nowrap">
                            <span data-role="menu-stock" class="font-semibold text-slate-700"></span>
                        </div>
                    </div>
                </div>
            `;
            menuGrid.prepend(card);
            const storeMenuGroupCountEl = document.querySelector('.group-pill-btn[data-group="store_menu"] [data-role="group-count"]');
            if (storeMenuGroupCountEl) {
                storeMenuGroupCountEl.textContent = String(menuGrid.querySelectorAll('.trust-menu-card').length);
            }
        }
        syncTrustMenuCardDom(prod);
        applyMaterialFilters();
    }

    function syncTrustMenuCardDom(prod) {
        const card = document.getElementById(`trust-menu-card-${prod.id}`);
        if (!card) return;

        const scriptEl = document.getElementById(`trust-menu-json-${prod.id}`);
        if (scriptEl) {
            scriptEl.textContent = JSON.stringify(prod);
        }

        card.setAttribute('data-name', `${(prod.name || '').toLowerCase()} ${(prod.category_name || '').toLowerCase()}`);
        card.setAttribute('data-cats', prod.category_slug || 'all');
        card.setAttribute('data-price', String(prod.price_per_stick || 0));

        const nameEl = card.querySelector('[data-role="menu-name"]');
        if (nameEl) {
            nameEl.textContent = prod.name;
            nameEl.title = prod.name;
        }
        const catEl = card.querySelector('[data-role="menu-cat-badge"]');
        if (catEl) catEl.textContent = prod.category_name || 'เมนูร้าน';

        const priceEl = card.querySelector('[data-role="menu-price"]');
        if (priceEl) priceEl.textContent = `฿${Number(prod.price_per_stick || 0).toFixed(2)}`;

        const stockEl = card.querySelector('[data-role="menu-stock"]');
        if (stockEl) stockEl.textContent = `สต็อก ${Number(prod.stock_sticks || 0)}`;

        const availEl = card.querySelector('[data-role="menu-avail-badge"]');
        if (availEl) {
            availEl.textContent = prod.is_available ? 'พร้อมขาย' : 'หมดชั่วคราว';
            availEl.className = 'shrink-0 whitespace-nowrap px-2.5 py-0.5 rounded-full text-[10px] font-bold ' + (
                prod.is_available
                    ? 'bg-emerald-50 text-emerald-700 border border-emerald-200'
                    : 'bg-slate-100 text-slate-500 border border-slate-200'
            );
        }

        const imgEl = card.querySelector('[data-role="menu-img"]');
        if (imgEl && prod.display_image) imgEl.src = prod.display_image;

        const chipsEl = card.querySelector('[data-role="menu-option-chips"]');
        if (chipsEl) {
            const opts = Array.isArray(prod.options) ? prod.options : [];
            const sliced = opts.slice(0, 3).map(o =>
                `<span class="inline-flex items-center px-1.5 py-0.5 rounded bg-slate-50 border border-slate-200/80 text-[9.5px] font-medium text-slate-600 whitespace-nowrap">${o.label}</span>`
            ).join('');
            const more = opts.length > 3
                ? `<span class="inline-flex items-center px-1.5 py-0.5 rounded bg-slate-100 text-[9.5px] font-semibold text-slate-600 whitespace-nowrap">+${opts.length - 3}</span>`
                : '';
            chipsEl.innerHTML = sliced + more;
        }
    }
</script>
@endsection
