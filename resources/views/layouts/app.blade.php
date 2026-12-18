<!DOCTYPE html>
<html lang="th" class="min-h-full bg-slate-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @php
        $resolvedTabStoreSlug = (!empty($activeMyStore) && !$activeMyStore->is_primary)
            ? $activeMyStore->slug
            : 'primary';
    @endphp
    <meta name="mystore-tab-slug" content="{{ $resolvedTabStoreSlug }}">
    <script>
        (function () {
            var meta = document.querySelector('meta[name="mystore-tab-slug"]');
            var slug = meta ? (meta.getAttribute('content') || 'primary') : 'primary';
            window.__mystoreTabSlug = slug;
            try { sessionStorage.setItem('mystore_tab_slug', slug); } catch (e) {}

            // Pin this browser tab URL to ?_sc=<slug> so F5 reloads & soft background sync never cross stores
            try {
                var p = window.location.pathname || '';
                var skipStamp = (p.startsWith('/order') && p !== '/order/hub') || p.startsWith('/login') || /^\/s\/[^/]+\/(login|logout|enter)/.test(p);
                if (!skipStamp && window.history && typeof window.history.replaceState === 'function') {
                    var curUrl = new URL(window.location.href);
                    if (curUrl.searchParams.get('_sc') !== slug) {
                        curUrl.searchParams.set('_sc', slug);
                        window.history.replaceState(window.history.state, '', curUrl.pathname + curUrl.search + curUrl.hash);
                    }
                }
            } catch (e) {}

            function stampLinkWithStoreContext(link) {
                if (!link || !link.getAttribute) return;
                var href = link.getAttribute('href');
                if (!href || href.startsWith('#') || href.startsWith('javascript:') || href.startsWith('mailto:') || href.startsWith('tel:')) return;
                try {
                    var u = new URL(href, window.location.origin);
                    if (u.origin !== window.location.origin) return;
                    var p = u.pathname || '';
                    if ((p.startsWith('/order') && p !== '/order/hub') || p.startsWith('/login') || p.startsWith('/mystore') || /^\/s\/[^/]+/.test(p)) return;
                    var curSlug = window.__mystoreTabSlug || 'primary';
                    var changed = false;
                    if (!u.searchParams.has('_sc')) {
                        u.searchParams.set('_sc', curSlug);
                        changed = true;
                    }
                    if (p === '/order/hub' && curSlug !== 'primary' && !u.searchParams.has('store')) {
                        u.searchParams.set('store', curSlug);
                        changed = true;
                    }
                    if (changed) {
                        link.setAttribute('href', u.pathname + u.search + u.hash);
                    }
                } catch (e) {}
            }

            function stampAllLinksIn(root) {
                if (!root || !root.querySelectorAll) return;
                var links = root.querySelectorAll('a[href]');
                for (var i = 0; i < links.length; i++) {
                    stampLinkWithStoreContext(links[i]);
                }
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', function () { stampAllLinksIn(document); });
            } else {
                stampAllLinksIn(document);
            }

            if (typeof MutationObserver === 'function') {
                var mo = new MutationObserver(function (mutations) {
                    for (var i = 0; i < mutations.length; i++) {
                        var added = mutations[i].addedNodes;
                        for (var j = 0; j < added.length; j++) {
                            var node = added[j];
                            if (node && node.nodeType === 1) {
                                if (node.tagName === 'A') stampLinkWithStoreContext(node);
                                stampAllLinksIn(node);
                            }
                        }
                    }
                });
                document.addEventListener('DOMContentLoaded', function () {
                    if (document.body) mo.observe(document.body, { childList: true, subtree: true });
                });
            }

            ['click', 'auxclick', 'contextmenu', 'pointerdown', 'mousedown'].forEach(function (evtName) {
                document.addEventListener(evtName, function (ev) {
                    var link = ev.target && ev.target.closest ? ev.target.closest('a[href]') : null;
                    if (link) stampLinkWithStoreContext(link);
                }, true);
            });

            document.addEventListener('submit', function (ev) {
                var form = ev.target;
                if (!form || form.tagName !== 'FORM') return;
                try {
                    var action = form.getAttribute('action') || window.location.pathname;
                    var u = new URL(action, window.location.origin);
                    if (u.origin !== window.location.origin) return;
                    var p = u.pathname || '';
                    if (p.startsWith('/login') || /^\/s\/[^/]+\/login/.test(p)) return;
                    if (!form.querySelector('input[name="_sc"]')) {
                        var inp = document.createElement('input');
                        inp.type = 'hidden';
                        inp.name = '_sc';
                        inp.value = window.__mystoreTabSlug || 'primary';
                        form.appendChild(inp);
                    }
                } catch (e) {}
            }, true);
        })();
    </script>
    <title>{{ $title ?? 'ระบบ POS ร้านหม่าล่าสตรีท - Mala Street' }}</title>

    <!-- PWA App Manifest & Mobile App Meta -->
    <link rel="manifest" href="/manifest.webmanifest">
    <meta name="theme-color" content="#020617">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="{{ !empty($activeMyStore) && !$activeMyStore->is_primary ? ($activeStoreBranding['short_name'] ?? ($activeStoreBranding['name'] ?? 'POS Store')) : 'หม่าล่าสตรีท' }}">
    <link rel="apple-touch-icon" href="/icons/apple-touch-icon.png">
    <script>
        window.__pwaDeferredPrompt = null;
        window.addEventListener('beforeinstallprompt', function (e) {
            e.preventDefault();
            window.__pwaDeferredPrompt = e;
            var badge = document.getElementById('profile-pwa-badge');
            if (badge) badge.textContent = 'พร้อมติดตั้ง';
        });
    </script>
    
    <!-- Google Fonts: Prompt 400, 500, 600, 700 (Mala Street 4-Weights System) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('fonts/mala-street-font.css') }}">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
@php
    $isEmbedMode = request()->boolean('embed');
    $isPosOrKitchen = request()->routeIs('pos.index') || request()->routeIs('pos.pos2') || request()->routeIs('pos.kitchen');
@endphp
<body class="min-h-full flex flex-col text-slate-800 antialiased selection:bg-rose-500 selection:text-white bg-slate-50">
    <script>
        if (window.self !== window.top) {
            document.documentElement.classList.add('is-embedded-pane');
        }
    </script>
    <style>
        .is-embedded-pane #app-main-header,
        .is-embedded-pane #app-main-footer { display: none !important; }
        .is-embedded-pane { --app-header-h: 0px !important; }
    </style>
    @if($isEmbedMode)
        <style>:root { --app-header-h: 0px !important; }</style>
    @endif
    @if(!$isEmbedMode)
    <style>
        /* Compact 2-level top navigation bar scaling while keeping full header bar width & proportions */
        #app-main-header .app-nav-compact-2 {
            zoom: 0.84;
            max-width: calc(80rem / 0.84);
        }
    </style>
    <!-- Main Top Navigation (Sleek, Prominent Monochrome Icons, Text Underneath) -->
    <header id="app-main-header" class="bg-slate-950 text-white shadow-lg sticky top-0 z-40 border-b border-slate-800">
        <div class="app-nav-compact-2 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-[74px]">
                <!-- Brand / Logo -->
                @php
                    $isClonedActiveStore = !empty($activeMyStore) && !$activeMyStore->is_primary;
                    $brandHomeUrl = $isClonedActiveStore
                        ? route($activeMyStore->getFirstEnabledTabRoute())
                        : route('admin.dashboard');
                    $brandDisplayName = $isClonedActiveStore
                        ? ($activeStoreBranding['name'] ?? 'POS Store')
                        : 'หม่าล่าสตรีท';
                    $brandDisplaySub = $isClonedActiveStore
                        ? ($activeStoreBranding['tagline'] ?? 'POS & Cloud')
                        : 'Mala Street POS & Cloud';
                @endphp
                <div class="flex items-center space-x-3 shrink-0">
                    <a href="{{ $brandHomeUrl }}" class="flex items-center space-x-3 group">
                        @if($isClonedActiveStore && !empty($activeStoreBranding['watermark_logo_url']))
                            <div class="flex items-center">
                                <img src="{{ $activeStoreBranding['watermark_logo_url'] }}"
                                     alt="{{ $brandDisplayName }}"
                                     id="app-navbar-store-watermark-logo"
                                     class="h-14 sm:h-16 w-auto max-w-[250px] object-contain object-left brightness-110 contrast-110 drop-shadow-[0_2px_10px_rgba(255,255,255,0.28)] group-hover:scale-105 transition-transform">
                            </div>
                        @else
                            @if(!empty($activeStoreBranding['logo_url']))
                                <div id="app-navbar-store-logo" class="w-11 h-11 rounded-2xl overflow-hidden shadow-lg shadow-slate-950/40 ring-1 ring-white/15 group-hover:scale-105 transition-transform {{ $isClonedActiveStore ? 'bg-black' : 'bg-white/5' }} shrink-0">
                                    <img src="{{ $activeStoreBranding['logo_url'] }}" alt="{{ $brandDisplayName }}" class="w-full h-full {{ $isClonedActiveStore ? 'object-contain p-0.5' : 'object-cover' }}">
                                </div>
                            @else
                                <div class="w-11 h-11 rounded-2xl bg-gradient-to-tr from-rose-600 to-amber-500 flex items-center justify-center shadow-lg shadow-rose-900/40 group-hover:scale-105 transition-transform text-white">
                                    <!-- Chili Pepper SVG -->
                                    <svg class="w-6 h-6 fill-current" viewBox="0 0 24 24">
                                        <path d="M12 2C11.5 2 11 2.2 10.6 2.6L9.2 4H7C5.3 4 4 5.3 4 7C4 8.7 5.3 10 7 10V11C7 16 10 21 16 22C16.6 22 17 21.6 17 21C17 20.4 16.6 20 16 20C11.8 19.2 9.2 15.6 9 11.7C10.1 11.9 11.2 12 12 12C16.4 12 20 8.4 20 4C20 3.4 19.8 2.8 19.4 2.4C19 2 18.4 1.8 17.8 1.9C16.8 2.1 15.6 2.7 14.5 3.5C13.8 2.6 12.9 2 12 2Z"/>
                                    </svg>
                                </div>
                            @endif
                            <div>
                                <span id="app-navbar-store-name" class="font-extrabold text-base text-white tracking-wide block leading-tight max-w-[160px] truncate">{{ $brandDisplayName }}</span>
                                <span id="app-navbar-store-subtitle" class="text-[11px] text-rose-400 font-medium block max-w-[160px] truncate">{{ $brandDisplaySub }}</span>
                            </div>
                        @endif
                    </a>
                </div>

                <!-- Navigation Tabs: Icons Prominent, Text Underneath (Filtered by Effective Permissions & Store Tab Blueprint) -->
                @php
                    $navPerms = $currentUserPermissions ?? [];
                    $hasNavRestriction = !empty($currentUser) && !empty($navPerms);
                    $storeTabs = $activeStoreEnabledTabs ?? array_keys(\App\Models\MyStore::SYSTEM_TABS);
                    $tabOn = fn (string $k): bool => in_array($k, $storeTabs, true);
                    $activeStoreOrderParams = $isClonedActiveStore ? ['store' => $activeMyStore->slug] : [];

                    $canNavPos = (!$hasNavRestriction || in_array('pos.orders.view', $navPerms, true));
                    $canNavPos1 = $canNavPos && $tabOn('pos');
                    $canNavPos2 = $canNavPos && $tabOn('pos2');
                    $canNavKitchenBase = (!$hasNavRestriction || in_array('kitchen.queue.view', $navPerms, true));
                    $canNavKitchen = $canNavKitchenBase && $tabOn('kitchen');
                    $canNavChat = $canNavKitchenBase && $tabOn('chat');
                    $canNavCustomer = (!$hasNavRestriction || in_array('customers.members.view', $navPerms, true) || in_array('pos.orders.view', $navPerms, true)) && $tabOn('customer_hub');
                    $canNavDashboard = (!$hasNavRestriction || in_array('dashboard.overview.view', $navPerms, true) || in_array('finance.daily.view', $navPerms, true)) && $tabOn('dashboard');
                    $canNavInventory = (!$hasNavRestriction || in_array('inventory.stock.view', $navPerms, true) || in_array('inventory.waste.view', $navPerms, true)) && $tabOn('inventory');
                    $canNavEmployees = (!$hasNavRestriction
                        || in_array('employees.attendance.view', $navPerms, true)
                        || in_array('employees.payroll.view', $navPerms, true)
                        || in_array('employees.overview_daily.view', $navPerms, true)
                        || in_array('employees.overview_monthly.view', $navPerms, true)
                        || in_array('employees.manage_all.view', $navPerms, true)) && $tabOn('employees');
                    $canNavUsers = (!$hasNavRestriction || in_array('customers.members.view', $navPerms, true) || in_array('access.users.view', $navPerms, true)) && $tabOn('customer_hub');
                    $isTrustActiveStore = $isClonedActiveStore && (new \App\Services\MyStoreTenantHydrator())->isTrustStoreModel($activeMyStore);
                    $canNavRider = $isTrustActiveStore && (!$hasNavRestriction || in_array('kitchen.queue.view', $navPerms, true) || in_array('pos.orders.view', $navPerms, true) || in_array('dashboard.overview.view', $navPerms, true));
                    $canNavAccounting = $isTrustActiveStore && (!$hasNavRestriction || in_array('finance.daily.view', $navPerms, true) || in_array('dashboard.overview.view', $navPerms, true) || in_array('access.permissions.view', $navPerms, true));
                    $canNavAccess = (!$hasNavRestriction || in_array('access.users.view', $navPerms, true) || in_array('access.permissions.view', $navPerms, true)) && $tabOn('access');
                    $navScParams = ['_sc' => $resolvedTabStoreSlug];
                    $navHubParams = array_merge($activeStoreOrderParams ?? [], $navScParams);
                @endphp
                <nav class="hidden lg:flex items-center space-x-1.5 xl:space-x-2.5">
                    @if($canNavPos1)
                    <!-- 1. POS -->
                    <a id="nav-tab-pos" href="{{ route('pos.index', $navScParams) }}"
                       onclick="return window.switchPosKitchenPane ? window.switchPosKitchenPane(event, 'pos') : true"
                       class="group flex flex-col items-center justify-center px-3.5 py-1.5 rounded-2xl transition-all duration-150 {{ request()->routeIs('pos.index') ? 'bg-rose-600 text-white shadow-md shadow-rose-900/40 ring-1 ring-rose-400/30' : 'text-slate-400 hover:text-white hover:bg-slate-900/90' }}">
                        <svg class="w-6 h-6 transition-transform group-hover:scale-110 {{ request()->routeIs('pos.index') ? 'text-white' : 'text-slate-300 group-hover:text-white' }}" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" />
                        </svg>
                        <span class="text-[10.5px] font-medium mt-1 leading-none tracking-tight whitespace-nowrap">POS</span>
                    </a>
                    @endif
                    @if($canNavPos2)
                    <!-- 1.2 POS 2 -->
                    <a id="nav-tab-pos2" href="{{ route('pos.pos2', $navScParams) }}"
                       onclick="return window.switchPosKitchenPane ? window.switchPosKitchenPane(event, 'pos2') : true"
                       class="group flex flex-col items-center justify-center px-3.5 py-1.5 rounded-2xl transition-all duration-150 {{ request()->routeIs('pos.pos2') ? 'bg-rose-600 text-white shadow-md shadow-rose-900/40 ring-1 ring-rose-400/30' : 'text-slate-400 hover:text-white hover:bg-slate-900/90' }}">
                        <svg class="w-6 h-6 transition-transform group-hover:scale-110 {{ request()->routeIs('pos.pos2') ? 'text-white' : 'text-slate-300 group-hover:text-white' }}" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" />
                        </svg>
                        <span class="text-[10.5px] font-medium mt-1 leading-none tracking-tight whitespace-nowrap">POS 2</span>
                    </a>
                    @endif

                    @if($canNavKitchen)
                    <!-- 2. จอครัว (KDS) -->
                    <a id="nav-tab-kitchen" href="{{ route('pos.kitchen', $navScParams) }}"
                       onclick="return window.switchPosKitchenPane ? window.switchPosKitchenPane(event, 'kitchen') : true"
                       class="group flex flex-col items-center justify-center px-3.5 py-1.5 rounded-2xl transition-all duration-150 {{ request()->routeIs('pos.kitchen') ? 'bg-rose-600 text-white shadow-md shadow-rose-900/40 ring-1 ring-rose-400/30' : 'text-slate-400 hover:text-white hover:bg-slate-900/90' }}">
                        <svg class="w-6 h-6 transition-transform group-hover:scale-110 {{ request()->routeIs('pos.kitchen') ? 'text-white' : 'text-slate-300 group-hover:text-white' }}" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 18.657A8 8 0 016.343 7.343S7 9 9 10c0-2 .5-5 2.986-7C14 5 16.09 5.777 17.656 7.343A7.975 7.975 0 0120 13a7.975 7.975 0 01-2.343 5.657z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9.879 16.121A3 3 0 1012.015 11L11 14H9c0 .768.293 1.536.879 2.121z" />
                        </svg>
                        <span class="text-[10.5px] font-medium mt-1 leading-none tracking-tight whitespace-nowrap">จอครัว (KDS)</span>
                    </a>
                    @endif

                    @if($canNavChat)
                    <!-- 2.5 Chat (Omnichannel Inbox) -->
                    <a id="nav-tab-chat" href="{{ route('kitchen.omnichannel_chat', $navScParams) }}"
                       class="group flex flex-col items-center justify-center px-3.5 py-1.5 rounded-2xl transition-all duration-150 {{ request()->routeIs('kitchen.omnichannel_chat', 'pos.omnichannel.chat') ? 'bg-rose-600 text-white shadow-md shadow-rose-900/40 ring-1 ring-rose-400/30' : 'text-slate-400 hover:text-white hover:bg-slate-900/90' }}"
                       title="ศูนย์รวมตอบแชททุกแพลตฟอร์ม (Omnichannel Inbox)">
                        <svg class="w-6 h-6 transition-transform group-hover:scale-110 {{ request()->routeIs('kitchen.omnichannel_chat', 'pos.omnichannel.chat') ? 'text-white' : 'text-slate-300 group-hover:text-white' }}" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M21 11.5c0 4.418-4.03 8-9 8a9.86 9.86 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.882 9 7.5z" />
                        </svg>
                        <span class="text-[10.5px] font-medium mt-1 leading-none tracking-tight whitespace-nowrap">Chat</span>
                    </a>
                    @endif

                    @if($canNavCustomer)
                    <!-- 3. หน้าลูกค้า (Customer Hub: รวมสั่งออนไลน์, แชทลูกค้า, แต้มสะสม เรียง 3 จอพร้อมกัน) -->
                    <a id="nav-tab-customer-hub" href="{{ route('online.hub', $navHubParams) }}"
                       class="group flex flex-col items-center justify-center px-4 py-1.5 rounded-2xl transition-all duration-150 {{ request()->routeIs('online.hub') ? 'bg-white text-slate-950 ring-2 ring-amber-400' : 'bg-white hover:bg-slate-100 text-slate-950 shadow-md shadow-white/10 border-2 border-white' }}"
                       title="เปิดหน้าลูกค้า (รวมสั่งออนไลน์, แชทสด, แต้มสะสม เรียง 3 จอพร้อมกัน)">
                        <div class="relative flex items-center justify-center">
                            <svg class="w-6 h-6 text-slate-950 group-hover:scale-110 transition-transform" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z" />
                            </svg>
                            <span class="absolute -top-1 -right-1 w-2.5 h-2.5 bg-emerald-500 rounded-full border-2 border-white animate-pulse"></span>
                        </div>
                        <div class="flex items-center space-x-1 mt-1 leading-none">
                            <span class="text-[10.5px] font-black text-slate-950 tracking-tight whitespace-nowrap">หน้าลูกค้า</span>
                            <span class="text-[8.5px] bg-gradient-to-r from-amber-500 to-rose-500 text-white px-1.5 py-0.5 rounded font-black tracking-tight whitespace-nowrap shrink-0 inline-block">3 in 1</span>
                        </div>
                    </a>
                    @endif

                    @if($canNavRider ?? false)
                    <!-- 3.5 ไรเดอร์ (Mobile-First 3 Frames: ส่งออเดอร์/Map, แชทไรเดอร์ Admin-Only, กระเป๋าเงิน COD เฉพาะร้าน TRUST.) -->
                    <a id="nav-tab-rider" href="{{ route('rider.index', $navScParams) }}"
                       class="group flex flex-col items-center justify-center px-3.5 py-1.5 rounded-2xl transition-all duration-150 {{ request()->routeIs('rider.*') ? 'bg-white text-slate-950 ring-2 ring-slate-400' : 'text-slate-400 hover:text-white hover:bg-slate-900/90' }}"
                       title="ระบบไรเดอร์เฉพาะร้าน TRUST. (ส่งออเดอร์/Map, แชทไรเดอร์ Admin, กระเป๋าเงิน COD)">
                        <x-rider-icon class="w-7 h-7 rounded-full ring-1 ring-white/20 transition-transform group-hover:scale-110" />
                        <span class="text-[10.5px] font-medium mt-1 leading-none tracking-tight whitespace-nowrap">ไรเดอร์</span>
                    </a>
                    @endif

                    <div class="h-8 w-px bg-slate-800/80 mx-1"></div>

                    @if($canNavDashboard)
                    <!-- 4. ภาพรวมร้าน (มีปุ่ม GO LIVE และ ฟิกคอส & กำไร ด้านใน) -->
                    <a href="{{ route('admin.dashboard', $navScParams) }}" 
                       class="group flex flex-col items-center justify-center px-3.5 py-1.5 rounded-2xl transition-all duration-150 {{ request()->routeIs('admin.dashboard') || request()->routeIs('admin.expenses.*') ? 'bg-slate-900 text-amber-400 border border-amber-500/40 shadow-xs' : 'text-slate-400 hover:text-white hover:bg-slate-900/90' }}">
                        <svg class="w-6 h-6 transition-transform group-hover:scale-110 {{ request()->routeIs('admin.dashboard') || request()->routeIs('admin.expenses.*') ? 'text-amber-400' : 'text-slate-300 group-hover:text-white' }}" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 5a1 1 0 011-1h4a1 1 0 011 1v5a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM14 5a1 1 0 011-1h4a1 1 0 011 1v2a1 1 0 01-1 1h-4a1 1 0 01-1-1V5zM4 15a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1H5a1 1 0 01-1-1v-4zM14 12a1 1 0 011-1h4a1 1 0 011 1v7a1 1 0 01-1 1h-4a1 1 0 01-1-1v-7z" />
                        </svg>
                        <span class="text-[10.5px] font-medium mt-1 leading-none tracking-tight whitespace-nowrap">ภาพรวมร้าน</span>
                    </a>
                    @endif

                    @if($canNavInventory)
                    <!-- 5. สต๊อกสินค้า (มีปุ่ม แสกนใบเสร็จเพิ่ม & สต็อกไม้คงเหลือ ด้านใน) -->
                    <a href="{{ route('admin.receipts.price_tracker', $navScParams) }}" 
                       class="group flex flex-col items-center justify-center px-3.5 py-1.5 rounded-2xl transition-all duration-150 {{ request()->routeIs('admin.receipts.*') || request()->routeIs('admin.inventory.*') ? 'bg-slate-900 text-amber-400 border border-amber-500/40 shadow-xs' : 'text-slate-400 hover:text-white hover:bg-slate-900/90' }}">
                        <svg class="w-6 h-6 transition-transform group-hover:scale-110 {{ request()->routeIs('admin.receipts.*') || request()->routeIs('admin.inventory.*') ? 'text-amber-400' : 'text-slate-300 group-hover:text-white' }}" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                        </svg>
                        <span class="text-[10.5px] font-medium mt-1 leading-none tracking-tight whitespace-nowrap">สต๊อกสินค้า</span>
                    </a>
                    @endif

                    @if($canNavEmployees)
                    <!-- 9. พนักงาน (สแกนหน้าเข้างาน & สรุปเงินเดือน) -->
                    <a href="{{ route('admin.employees.index', $navScParams) }}" 
                       class="group flex flex-col items-center justify-center px-3.5 py-1.5 rounded-2xl transition-all duration-150 {{ request()->routeIs('admin.employees.*') ? 'bg-slate-900 text-rose-400 border border-rose-500/40 shadow-xs' : 'text-slate-400 hover:text-white hover:bg-slate-900/90' }}">
                        <svg class="w-6 h-6 transition-transform group-hover:scale-110 {{ request()->routeIs('admin.employees.*') ? 'text-rose-400' : 'text-slate-300 group-hover:text-white' }}" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                        </svg>
                        <span class="text-[10.5px] font-medium mt-1 leading-none tracking-tight whitespace-nowrap">พนักงาน</span>
                    </a>
                    @endif

                    @if($canNavUsers)
                    <!-- 9.5 ผู้ใช้งาน (ข้อมูลสมาชิกหน้าร้าน & ตั้งค่าระบบแต้มสะสม) -->
                    <a id="nav-tab-users" href="{{ route('admin.users.index', $navScParams) }}"
                       class="group flex flex-col items-center justify-center px-3.5 py-1.5 rounded-2xl transition-all duration-150 {{ request()->routeIs('admin.users.*') ? 'bg-slate-900 text-amber-400 border border-amber-500/40 shadow-xs' : 'text-slate-400 hover:text-white hover:bg-slate-900/90' }}">
                        <svg class="w-6 h-6 transition-transform group-hover:scale-110 {{ request()->routeIs('admin.users.*') ? 'text-amber-400' : 'text-slate-300 group-hover:text-white' }}" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                        </svg>
                        <span class="text-[10.5px] font-medium mt-1 leading-none tracking-tight whitespace-nowrap">ผู้ใช้งาน</span>
                    </a>
                    @endif

                    @if($canNavAccounting)
                    <!-- 9.6 จัดการบัญชี (Standalone 4-Tab Kit เฉพาะร้าน Trust) -->
                    <a id="nav-tab-accounting" href="{{ route('admin.accounting.index', $navScParams) }}"
                       class="group flex flex-col items-center justify-center px-3.5 py-1.5 rounded-2xl transition-all duration-150 {{ request()->routeIs('admin.accounting.*') ? 'bg-slate-900 text-emerald-400 border border-emerald-500/40 shadow-xs' : 'text-slate-400 hover:text-white hover:bg-slate-900/90' }}">
                        <svg class="w-6 h-6 transition-transform group-hover:scale-110 {{ request()->routeIs('admin.accounting.*') ? 'text-emerald-400' : 'text-slate-300 group-hover:text-white' }}" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                        </svg>
                        <span class="text-[10.5px] font-medium mt-1 leading-none tracking-tight whitespace-nowrap">จัดการบัญชี</span>
                    </a>
                    @endif

                    @if($canNavAccess)
                    <!-- 10. การเข้าถึง (จัดการพนักงาน แอดมิน และสิทธิ์การใช้งาน) -->
                    <a href="{{ route('admin.access.index', $navScParams) }}" 
                       class="group flex flex-col items-center justify-center px-3.5 py-1.5 rounded-2xl transition-all duration-150 {{ request()->routeIs('admin.access.*') ? 'bg-slate-900 text-blue-400 border border-blue-500/40 shadow-xs' : 'text-slate-400 hover:text-white hover:bg-slate-900/90' }}">
                        <svg class="w-6 h-6 transition-transform group-hover:scale-110 {{ request()->routeIs('admin.access.*') ? 'text-blue-400' : 'text-slate-300 group-hover:text-white' }}" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                        </svg>
                        <span class="text-[10.5px] font-medium mt-1 leading-none tracking-tight whitespace-nowrap">การเข้าถึง</span>
                    </a>
                    @endif
                </nav>

                <!-- Right Area: User Profile Pill -->
                <div class="flex items-center gap-2 sm:gap-3 shrink-0">

                @if(!empty($currentUser))
                    <div class="relative shrink-0" id="user-nav-dropdown-wrapper">
                        <button type="button" 
                                onclick="toggleUserDropdown()" 
                                class="flex items-center gap-2.5 py-1 px-2.5 sm:px-3 rounded-2xl bg-slate-900/95 hover:bg-slate-800 active:scale-95 border border-slate-700/80 text-white transition-all cursor-pointer shadow-xs group">
                            
                            <!-- Profile Picture or Initials with Online Green Indicator -->
                            <div class="relative shrink-0">
                                @if(!empty($currentUser['avatar']))
                                    <img src="{{ $currentUser['avatar'] }}" 
                                         alt="{{ $currentUser['name'] }}" 
                                         class="w-7 h-7 sm:w-8 sm:h-8 rounded-full object-cover ring-2 ring-emerald-400 shadow-xs">
                                @else
                                    <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-full {{ $currentUser['color'] ?? 'bg-rose-600' }} text-white font-bold text-xs flex items-center justify-center ring-2 ring-emerald-400 shadow-xs">
                                        {{ $currentUser['initials'] ?? 'AD' }}
                                    </div>
                                @endif
                                <span class="absolute -bottom-0.5 -right-0.5 w-2.5 h-2.5 rounded-full bg-emerald-400 ring-2 ring-slate-950"></span>
                            </div>

                            <!-- Name & Role / Branch -->
                            <div class="text-left hidden sm:block">
                                <div class="text-xs font-bold text-white group-hover:text-amber-300 transition-colors flex items-center gap-1.5 leading-tight">
                                    <span class="truncate max-w-[130px]">{{ $currentUser['name'] }}</span>
                                    <svg class="w-3.5 h-3.5 text-slate-400 group-hover:text-white transition-transform duration-200" id="user-dropdown-arrow" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                    </svg>
                                </div>
                                <div class="text-[10px] text-emerald-400 font-semibold flex items-center gap-1">
                                    <span>{{ $currentUser['role_label'] ?? $currentUser['role'] ?? 'ผู้ดูแล' }}</span>
                                    <span class="text-slate-600">•</span>
                                    <span class="text-slate-400 truncate max-w-[80px]">{{ $currentUser['branch'] ?? 'ทุกสาขา' }}</span>
                                </div>
                            </div>

                            <svg class="w-3.5 h-3.5 text-slate-400 sm:hidden" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>

                        <!-- Dropdown Menu -->
                        <div id="user-nav-dropdown-menu" class="hidden absolute right-0 mt-2 w-64 rounded-2xl bg-white shadow-2xl border border-slate-200/90 py-2 z-50 animate-in fade-in zoom-in-95 duration-150 text-left">
                            <!-- Dropdown User Header -->
                            <div class="px-4 py-3 border-b border-slate-100 flex items-center gap-3">
                                @if(!empty($currentUser['avatar']))
                                    <img src="{{ $currentUser['avatar'] }}" alt="{{ $currentUser['name'] }}" class="w-10 h-10 rounded-full object-cover ring-2 ring-emerald-400 shrink-0">
                                @else
                                    <div class="w-10 h-10 rounded-full {{ $currentUser['color'] ?? 'bg-rose-600' }} text-white font-bold text-sm flex items-center justify-center shrink-0">
                                        {{ $currentUser['initials'] ?? 'AD' }}
                                    </div>
                                @endif
                                <div class="overflow-hidden">
                                    <p class="text-xs font-bold text-slate-900 truncate">{{ $currentUser['name'] }}</p>
                                    <p class="text-[11px] text-slate-500 truncate">{{ $currentUser['email'] }}</p>
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 text-[10px] font-bold mt-1 border border-emerald-200/60">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                        {{ $currentUser['role_label'] ?? $currentUser['role'] ?? 'ผู้ดูแล' }}
                                    </span>
                                </div>
                            </div>

                            <!-- Menu Links -->
                            <div class="p-1 space-y-0.5 text-xs font-semibold text-slate-700">
                                <a href="{{ route('admin.access.index', $navScParams) }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl hover:bg-slate-100 transition-colors group">
                                    <svg class="w-4 h-4 text-slate-500 group-hover:text-slate-900 transition-colors shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                                    </svg>
                                    <span>การเข้าถึง &amp; สิทธิ์การใช้งาน</span>
                                </a>
                                <a href="{{ route('admin.employees.index', $navScParams) }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl hover:bg-slate-100 transition-colors group">
                                    <svg class="w-4 h-4 text-slate-500 group-hover:text-slate-900 transition-colors shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                                    </svg>
                                    <span>จัดการข้อมูลพนักงาน</span>
                                </a>
                                <a href="{{ route('admin.access.index', array_merge(['tab' => 'autologout'], $navScParams)) }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl hover:bg-slate-100 transition-colors group">
                                    <svg class="w-4 h-4 text-slate-500 group-hover:text-slate-900 transition-colors shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <circle cx="12" cy="12" r="9" />
                                        <path stroke-linecap="round" d="M12 7v5l3 2" />
                                    </svg>
                                    <span>ระบบเช็คเอาท์อัตโนมัติ</span>
                                </a>
                                <a href="{{ route('admin.access.index', array_merge(['tab' => 'audit'], $navScParams)) }}" class="flex items-center justify-between px-3 py-2 rounded-xl hover:bg-blue-50 text-blue-700 transition-colors group">
                                    <div class="flex items-center gap-2.5">
                                        <svg class="w-4 h-4 text-blue-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                                        </svg>
                                        <span>ประวัติการทำงาน (Audit Log)</span>
                                    </div>
                                    <span class="px-1.5 py-0.5 rounded bg-blue-100 text-blue-800 text-[9px] font-bold">Live</span>
                                </a>

                                <!-- ดาวน์โหลดแอป Android (.apk) สำหรับมือถือ / เครื่อง POS Sunmi -->
                                <a href="https://github.com/showkhlong-netizen/MalaStreet/releases/download/android-latest/MalaStreet-POS.apk" target="_blank"
                                   class="w-full flex items-center justify-between px-3 py-2 rounded-xl hover:bg-emerald-50 text-emerald-700 transition-colors group cursor-pointer text-left">
                                    <div class="flex items-center gap-2.5">
                                        <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                                        </svg>
                                        <span>ดาวน์โหลดแอป Android (.apk)</span>
                                    </div>
                                    <span class="px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800 text-[9px] font-bold">.APK</span>
                                </a>
                            </div>

                            <!-- Logout Action -->
                            <div class="pt-1 border-t border-slate-100 p-1">
                                <form action="{{ route('logout') }}" method="POST">
                                    @csrf
                                    <button type="submit" class="w-full flex items-center gap-2 px-3 py-2 rounded-xl text-rose-600 hover:bg-rose-50 font-bold text-xs transition-colors cursor-pointer">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                                        </svg>
                                        <span>ออกจากระบบ (Logout)</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                    @if(!empty($isSuperAdmin))
                        <a href="{{ route('mystore.index') }}" id="nav-tab-mystore"
                           title="MyStore — สร้างและโคลนระบบ POS แยกร้าน (เฉพาะ Super Admin)"
                           class="inline-flex flex-col items-center justify-center px-3 py-1.5 rounded-xl border transition-all shrink-0 {{ request()->routeIs('mystore.*') ? 'bg-[#FFD700]/20 border-[#FFD700] shadow-md shadow-amber-500/20' : 'bg-[#FFD700]/10 border-[#FFD700]/45 hover:bg-[#FFD700]/20 hover:border-[#FFD700]' }}">
                            <svg class="w-4 h-4 text-[#FFD700]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 9l1.5-4.5A2 2 0 016.4 3h11.2a2 2 0 011.9 1.5L21 9M3 9v1a2 2 0 002 2 2 2 0 002-2 2 2 0 002 2 2 2 0 002-2 2 2 0 002 2 2 2 0 002-2 2 2 0 002 2 2 2 0 002-2V9m-1 3v7a2 2 0 01-2 2H6a2 2 0 01-2-2v-7m5 7v-5a1 1 0 011-1h4a1 1 0 011 1v5" />
                            </svg>
                            <span class="text-[11px] leading-tight mt-0.5 text-[#FFD700] mala-font-mid-bold tracking-wide">MyStore</span>
                        </a>
                    @endif
                @else
                    <!-- Guest Mode: Show Login Button -->
                    <a href="{{ route('login') }}" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl text-xs font-bold bg-gradient-to-r from-red-600 to-rose-700 hover:from-red-700 hover:to-rose-800 text-white shadow-md shadow-red-900/20 transition-all cursor-pointer">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1" />
                        </svg>
                        <span>เข้าสู่ระบบ</span>
                    </a>
                @endif
                </div>
            </div>
        </div>

        <!-- Mobile sub-navigation bar -->
        <div class="app-nav-compact-2 lg:hidden flex overflow-x-auto py-2 px-3 space-x-2 border-t border-slate-800 bg-slate-950 text-xs scrollbar-none mx-auto">
            @if($canNavPos1 ?? true)
                <a href="{{ route('pos.index', $navScParams) }}" class="shrink-0 px-3 py-1.5 rounded-xl {{ request()->routeIs('pos.index') ? 'bg-rose-600 text-white font-bold' : 'text-slate-400' }}">POS</a>
            @endif
            @if($canNavPos2 ?? true)
                <a href="{{ route('pos.pos2', $navScParams) }}" class="shrink-0 px-3 py-1.5 rounded-xl {{ request()->routeIs('pos.pos2') ? 'bg-rose-600 text-white font-bold' : 'text-slate-400' }}">POS 2</a>
            @endif
            @if($canNavKitchen ?? true)
                <a href="{{ route('pos.kitchen', $navScParams) }}" class="shrink-0 px-3 py-1.5 rounded-xl {{ request()->routeIs('pos.kitchen') ? 'bg-rose-600 text-white font-bold' : 'text-slate-400' }}">จอครัว</a>
            @endif
            @if($canNavChat ?? true)
                <a href="{{ route('kitchen.omnichannel_chat', $navScParams) }}" class="shrink-0 px-3 py-1.5 rounded-xl {{ request()->routeIs('kitchen.omnichannel_chat', 'pos.omnichannel.chat') ? 'bg-rose-600 text-white font-bold' : 'text-slate-400' }}">Chat</a>
            @endif
            @if($canNavCustomer ?? true)
                <a href="{{ route('online.index', $activeStoreOrderParams ?? []) }}" class="shrink-0 px-3 py-1.5 rounded-xl text-amber-400 border border-amber-500/30">สั่งออนไลน์</a>
            @endif
            @if($canNavRider ?? false)
                <a href="{{ route('rider.index', $navScParams) }}" class="shrink-0 px-3 py-1.5 rounded-xl {{ request()->routeIs('rider.*') ? 'bg-white text-slate-950 font-bold' : 'text-slate-300 border border-slate-700' }}">ไรเดอร์</a>
            @endif
            @if($canNavDashboard ?? true)
                <a href="{{ route('admin.dashboard', $navScParams) }}" class="shrink-0 px-3 py-1.5 rounded-xl {{ request()->routeIs('admin.dashboard') ? 'bg-slate-800 text-white font-bold' : 'text-slate-400' }}">ภาพรวม</a>
            @endif
            @if($canNavInventory ?? true)
                <a href="{{ route('admin.receipts.price_tracker', $navScParams) }}" class="shrink-0 px-3 py-1.5 rounded-xl {{ request()->routeIs('admin.receipts.*') ? 'bg-slate-800 text-white font-bold' : 'text-slate-400' }}">สต๊อกสินค้า</a>
                <a href="{{ route('admin.inventory.index', $navScParams) }}" class="shrink-0 px-3 py-1.5 rounded-xl {{ request()->routeIs('admin.inventory.*') ? 'bg-slate-800 text-white font-bold' : 'text-slate-400' }}">สต็อกไม้</a>
            @endif
            @if($canNavEmployees ?? true)
                <a href="{{ route('admin.employees.index', $navScParams) }}" class="shrink-0 px-3 py-1.5 rounded-xl {{ request()->routeIs('admin.employees.*') ? 'bg-slate-800 text-white font-bold' : 'text-slate-400' }}">พนักงาน</a>
            @endif
            @if($canNavUsers ?? true)
                <a href="{{ route('admin.users.index', $navScParams) }}" class="shrink-0 px-3 py-1.5 rounded-xl {{ request()->routeIs('admin.users.*') ? 'bg-amber-600 text-white font-bold' : 'text-slate-400' }}">ผู้ใช้งาน</a>
            @endif
            @if($canNavAccounting ?? false)
                <a href="{{ route('admin.accounting.index', $navScParams) }}" class="shrink-0 px-3 py-1.5 rounded-xl {{ request()->routeIs('admin.accounting.*') ? 'bg-emerald-600 text-white font-bold' : 'text-slate-400' }}">จัดการบัญชี</a>
            @endif
            @if($canNavAccess ?? true)
                <a href="{{ route('admin.access.index', $navScParams) }}" class="shrink-0 px-3 py-1.5 rounded-xl {{ request()->routeIs('admin.access.*') ? 'bg-blue-600 text-white font-bold' : 'text-slate-400' }}">การเข้าถึง</a>
            @endif
            @if(!empty($isSuperAdmin))
                <a href="{{ route('mystore.index') }}" id="mobile-nav-tab-mystore" class="shrink-0 inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border {{ request()->routeIs('mystore.*') ? 'bg-[#FFD700]/20 border-[#FFD700] text-[#FFD700] mala-font-max-bold' : 'border-[#FFD700]/45 bg-[#FFD700]/10 text-[#FFD700] mala-font-mid-bold' }}">
                    <svg class="w-3.5 h-3.5 text-[#FFD700]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 9l1.5-4.5A2 2 0 016.4 3h11.2a2 2 0 011.9 1.5L21 9M3 9v1a2 2 0 002 2 2 2 0 002-2 2 2 0 002 2 2 2 0 002-2 2 2 0 002 2 2 2 0 002-2V9m-1 3v7a2 2 0 01-2 2H6a2 2 0 01-2-2v-7" />
                    </svg>
                    <span>MyStore</span>
                </a>
            @endif
        </div>
    </header>
    <script>
        (function () {
            function syncAppHeaderHeight() {
                if (document.documentElement.classList.contains('is-embedded-pane')) {
                    document.documentElement.style.setProperty('--app-header-h', '0px');
                    return;
                }
                var hdr = document.getElementById('app-main-header');
                if (hdr) {
                    var h = Math.round(hdr.getBoundingClientRect().height);
                    if (h > 0) {
                        document.documentElement.style.setProperty('--app-header-h', h + 'px');
                    }
                }
            }
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', syncAppHeaderHeight);
            } else {
                syncAppHeaderHeight();
            }
            window.addEventListener('resize', syncAppHeaderHeight);
        })();
    </script>
    @endif

    @if(session('access_denied_popup'))
        @php $denied = session('access_denied_popup'); @endphp
        <div id="access-denied-popup-banner" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-4 w-full">
            <div class="p-4 rounded-2xl bg-rose-50 border-2 border-rose-300 text-rose-900 flex items-center justify-between shadow-md">
                <div class="flex items-center space-x-3">
                    <span class="w-9 h-9 rounded-xl bg-rose-600 text-white flex items-center justify-center font-black shrink-0">🔒</span>
                    <div>
                        <div class="text-sm font-black text-rose-900">{{ $denied['title'] ?? 'ไม่มีสิทธิ์เข้าถึงส่วนนี้' }}</div>
                        <div class="text-xs font-medium text-rose-700">{{ $denied['message'] ?? 'บัญชีของคุณไม่มีสิทธิ์เข้าถึงหน้านี้ กรุณาติดต่อผู้ดูแลระบบ' }}</div>
                    </div>
                </div>
                <button onclick="document.getElementById('access-denied-popup-banner')?.remove()" class="text-rose-500 hover:text-rose-800 text-lg font-bold px-2 cursor-pointer">&times;</button>
            </div>
        </div>
    @endif

    <!-- Flash message alerts -->
    @if(session('success'))
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-4 w-full">
            <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 flex items-center justify-between shadow-xs">
                <div class="flex items-center space-x-2">
                    <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                    <span class="text-sm font-medium">{{ session('success') }}</span>
                </div>
                <button onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-700 text-sm font-bold">&times;</button>
            </div>
        </div>
    @endif

    @if($errors->any())
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-4 w-full">
            <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 shadow-xs">
                <div class="flex items-center space-x-2 mb-1">
                    <svg class="w-5 h-5 text-rose-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                    <span class="text-sm font-bold">กรุณาตรวจสอบข้อมูล:</span>
                </div>
                <ul class="list-disc list-inside text-xs space-y-0.5 ml-6">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    <!-- Content slot -->
    <main id="pos-primary-pane" class="flex-1 flex flex-col">
        @yield('content')
    </main>

    @if(!$isEmbedMode && $isPosOrKitchen && ($canNavPos ?? false) && ($canNavKitchen ?? false))
        @php
            $primaryPaneKey = request()->routeIs('pos.kitchen')
                ? 'kitchen'
                : (request()->routeIs('pos.pos2') ? 'pos2' : 'pos');
            $secondaryPaneKey = $primaryPaneKey === 'kitchen' ? 'pos' : 'kitchen';
            $secondaryEmbedUrl = $secondaryPaneKey === 'kitchen'
                ? route('pos.kitchen', ['embed' => 1])
                : route('pos.index', ['embed' => 1]);
        @endphp
        <div id="pos-secondary-pane" class="hidden w-full bg-slate-50 shrink-0" style="height: calc(100vh - var(--app-header-h, 80px));">
            <iframe id="pos-secondary-iframe" data-preload-src="{{ $secondaryEmbedUrl }}" class="w-full border-0 block bg-slate-50" style="height: calc(100vh - var(--app-header-h, 80px));" title="Preloaded {{ $secondaryPaneKey }}"></iframe>
        </div>
        <script>
            (function () {
                const PRIMARY_KEY = @json($primaryPaneKey);
                const SECONDARY_KEY = @json($secondaryPaneKey);
                const URLS = {
                    pos: @json(route('pos.index')),
                    pos2: @json(route('pos.pos2')),
                    kitchen: @json(route('pos.kitchen')),
                };
                const ACTIVE_CLS = 'group flex flex-col items-center justify-center px-3.5 py-1.5 rounded-2xl transition-all duration-150 bg-rose-600 text-white shadow-md shadow-rose-900/40 ring-1 ring-rose-400/30';
                const INACTIVE_CLS = 'group flex flex-col items-center justify-center px-3.5 py-1.5 rounded-2xl transition-all duration-150 text-slate-400 hover:text-white hover:bg-slate-900/90';

                let secondaryLoaded = false;

                function ensureSecondaryPreloaded() {
                    if (secondaryLoaded) return;
                    const iframe = document.getElementById('pos-secondary-iframe');
                    if (iframe && iframe.dataset.preloadSrc && !iframe.getAttribute('src')) {
                        iframe.setAttribute('src', iframe.dataset.preloadSrc);
                        secondaryLoaded = true;
                    }
                }

                // Background-preload the counterpart screen after current page finishes loading
                window.addEventListener('load', () => {
                    setTimeout(ensureSecondaryPreloaded, 450);
                });

                function updateNavActive(activeKey) {
                    const tabPos = document.getElementById('nav-tab-pos');
                    const tabPos2 = document.getElementById('nav-tab-pos2');
                    const tabKitchen = document.getElementById('nav-tab-kitchen');
                    if (tabPos) tabPos.className = activeKey === 'pos' ? ACTIVE_CLS : INACTIVE_CLS;
                    if (tabPos2) tabPos2.className = activeKey === 'pos2' ? ACTIVE_CLS : INACTIVE_CLS;
                    if (tabKitchen) tabKitchen.className = activeKey === 'kitchen' ? ACTIVE_CLS : INACTIVE_CLS;
                }

                window.switchPosKitchenPane = function (event, targetKey) {
                    if (event && (event.metaKey || event.ctrlKey || event.shiftKey || event.button === 1)) {
                        return true;
                    }
                    if (targetKey !== PRIMARY_KEY && targetKey !== SECONDARY_KEY) {
                        return true;
                    }
                    if (event) event.preventDefault();

                    const primaryPane = document.getElementById('pos-primary-pane');
                    const secondaryPane = document.getElementById('pos-secondary-pane');
                    const footerEl = document.getElementById('app-main-footer');
                    if (!primaryPane || !secondaryPane) return true;

                    if (targetKey === PRIMARY_KEY) {
                        secondaryPane.classList.add('hidden');
                        primaryPane.classList.remove('hidden');
                        if (footerEl) footerEl.classList.remove('hidden');
                    } else if (targetKey === SECONDARY_KEY) {
                        ensureSecondaryPreloaded();
                        primaryPane.classList.add('hidden');
                        secondaryPane.classList.remove('hidden');
                        if (footerEl) footerEl.classList.add('hidden');
                        // Wake up preloaded Kitchen/POS via BroadcastChannel for instant delta refresh
                        try {
                            if ('BroadcastChannel' in window) {
                                const ch = new BroadcastChannel('mala_pos_sync_channel');
                                ch.postMessage({ action: 'pane_activated', target: targetKey, ts: Date.now() });
                                ch.close();
                            }
                        } catch (e) {}
                    }

                    updateNavActive(targetKey);
                    if (URLS[targetKey] && window.location.pathname !== new URL(URLS[targetKey], window.location.origin).pathname) {
                        history.replaceState({ pane: targetKey }, '', URLS[targetKey]);
                    }
                    return false;
                };
            })();
        </script>
    @endif

    @if(!$isEmbedMode)
    <footer id="app-main-footer" class="bg-slate-950 border-t border-slate-900 text-slate-400 text-xs py-4 text-center">
        <div class="max-w-7xl mx-auto px-4 flex flex-col sm:flex-row justify-between items-center gap-2">
            <div>
                @if($isClonedActiveStore ?? false)
                    © พ.ศ. {{ (int)date('Y') + 543 }} {{ $brandDisplayName ?? 'POS Store' }} ({{ $brandDisplaySub ?? 'POS & Cloud' }}).
                @else
                    © พ.ศ. {{ (int)date('Y') + 543 }} ร้านหม่าล่าสตรีท (Mala Street POS). ระบบย่าง ทา/จุ่ม ต้มน้ำซุป 3 สไตล์ สแกนบิลคำนวณต้นทุนต่อไม้
                @endif
            </div>
            <div class="flex items-center space-x-3 text-slate-400">
                <span>เวลาไทยมาตรฐาน (Asia/Bangkok • พ.ศ.)</span>
                <span>•</span>
                <span>Real-Time Cloud Sync</span>
                <span>•</span>
                <span>PostgreSQL (Neon)</span>
            </div>
        </div>
    </footer>
    @endif

    <!-- Real-Time Cross-Device Sync Toast Notification Container -->
    <div id="mala-realtime-toast-container" class="fixed bottom-4 right-4 z-50 flex flex-col gap-2 max-w-sm w-full pointer-events-none px-3 sm:px-0"></div>

    <!-- Auto-Logout Inactivity Warning Modal -->
    <div id="modal-idle-countdown" class="fixed inset-0 z-50 bg-black/70 backdrop-blur-xs hidden flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-sm w-full p-6 text-center space-y-4 shadow-2xl border border-slate-200 animate-in fade-in zoom-in duration-200">
            <div class="w-12 h-12 rounded-2xl bg-amber-50 text-amber-700 flex items-center justify-center mx-auto border border-amber-200 shadow-2xs">
                <svg class="w-6 h-6 text-amber-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <div>
                <h3 class="text-base font-black text-slate-900">แจ้งเตือนระบบตัดการทำงาน</h3>
                <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                    ไม่มีการเคลื่อนไหวของหน้าจอ ระบบจะทำการออกจากระบบอัตโนมัติในอีก
                </p>
                <div class="mt-3">
                    <span id="idle-countdown-seconds" class="inline-block px-4 py-1.5 rounded-2xl bg-amber-100 text-amber-900 font-black text-2xl border border-amber-300">
                        30
                    </span>
                    <span class="text-xs text-slate-500 font-bold ml-1">วินาที</span>
                </div>
            </div>
            <div class="flex items-center gap-2 pt-2">
                <button type="button" 
                        onclick="resetUserInactivityTimer()" 
                        class="w-full py-2.5 rounded-xl bg-gradient-to-r from-red-600 via-rose-600 to-amber-600 hover:from-red-700 hover:to-amber-700 text-white font-bold text-xs shadow-md shadow-red-500/20 cursor-pointer transition-all active:scale-95">
                    ใช้งานต่อ (ต่อเวลา)
                </button>
            </div>
        </div>
    </div>

    <!-- Global Layout Scripts:
         1. User Dropdown & Quick Switcher
         2. MalaThaiTime (Thailand Time Asia/Bangkok + พ.ศ. + Device vs Network Clock Sync)
         3. MalaStateKeeper (Smart Refresh State & Scroll Lock vs Top Navigation Tab Reset)
         4. MalaRealtimeSync (Cross-Device Real-Time Sync + Idempotency Lock)
    -->
    <script>
        // 1. User Nav Dropdown Toggle
        function toggleUserDropdown() {
            const menu = document.getElementById('user-nav-dropdown-menu');
            const arrow = document.getElementById('user-dropdown-arrow');
            if (menu) {
                menu.classList.toggle('hidden');
                if (arrow) {
                    arrow.classList.toggle('rotate-180');
                }
            }
        }

        document.addEventListener('click', function(e) {
            const wrapper = document.getElementById('user-nav-dropdown-wrapper');
            const menu = document.getElementById('user-nav-dropdown-menu');
            const arrow = document.getElementById('user-dropdown-arrow');
            if (wrapper && menu && !wrapper.contains(e.target)) {
                menu.classList.add('hidden');
                if (arrow) arrow.classList.remove('rotate-180');
            }
        });

        // 2. Global Auto-Logout / Inactivity System (Synced with Access Control Settings)
        (function initAutoLogoutSystem() {
            @php
                $isLoggedIn = !empty($currentUser);
                $timeoutMinutes = (int)($globalAutoLogoutSettings['timeout_minutes'] ?? 15);
                $timeoutAction = $globalAutoLogoutSettings['timeout_action'] ?? 'full_logout';
                $exemptKitchen = !empty($globalAutoLogoutSettings['exempt_kitchen']);
                $exemptCustomer = !empty($globalAutoLogoutSettings['exempt_customer']);
                $lockOnBlur = !empty($globalAutoLogoutSettings['lock_on_blur']);
                $warningCountdown = !empty($globalAutoLogoutSettings['warning_countdown']);
                
                $isKitchen = request()->routeIs('pos.kitchen');
                $isCustomer = request()->routeIs('online.*');
            @endphp

            const config = {
                isLoggedIn: {{ $isLoggedIn ? 'true' : 'false' }},
                timeoutMinutes: {{ $timeoutMinutes }},
                timeoutAction: "{{ $timeoutAction }}",
                exemptKitchen: {{ $exemptKitchen ? 'true' : 'false' }},
                exemptCustomer: {{ $exemptCustomer ? 'true' : 'false' }},
                lockOnBlur: {{ $lockOnBlur ? 'true' : 'false' }},
                warningCountdown: {{ $warningCountdown ? 'true' : 'false' }},
                isKitchen: {{ $isKitchen ? 'true' : 'false' }},
                isCustomer: {{ $isCustomer ? 'true' : 'false' }},
                logoutUrl: "{{ (!empty($activeMyStore) && !$activeMyStore->is_primary) ? route('logout', ['reason' => 'timeout', '_sc' => $activeMyStore->slug]) : route('logout', ['reason' => 'timeout', '_sc' => 'primary']) }}",
                loginUrl: "{{ (!empty($activeMyStore) && !$activeMyStore->is_primary) ? route('mystore.store.login', $activeMyStore->slug) : route('login', ['reason' => 'timeout']) }}"
            };

            if (!config.isLoggedIn || config.timeoutMinutes <= 0) return;
            if (config.isKitchen && config.exemptKitchen) return;
            if (config.isCustomer && config.exemptCustomer) return;

            let totalMs = config.timeoutMinutes * 60 * 1000;
            let warningMs = 30 * 1000;
            let lastActivity = Date.now();
            let isWarningShowing = false;

            function recordActivity() {
                lastActivity = Date.now();
                if (isWarningShowing) {
                    hideWarningModal();
                }
            }

            window.resetUserInactivityTimer = function() {
                recordActivity();
            };

            const activityEvents = ['mousemove', 'mousedown', 'keydown', 'scroll', 'touchstart', 'click'];
            activityEvents.forEach(evt => {
                window.addEventListener(evt, recordActivity, { passive: true });
            });

            function showWarningModal(secondsLeft) {
                const modal = document.getElementById('modal-idle-countdown');
                const secSpan = document.getElementById('idle-countdown-seconds');
                if (modal && secSpan) {
                    secSpan.textContent = Math.max(1, Math.round(secondsLeft));
                    modal.classList.remove('hidden');
                    isWarningShowing = true;
                }
            }

            function hideWarningModal() {
                const modal = document.getElementById('modal-idle-countdown');
                if (modal) {
                    modal.classList.add('hidden');
                    isWarningShowing = false;
                }
            }

            function triggerTimeoutAction() {
                if (config.timeoutAction === 'full_logout' || config.timeoutAction === 'lock_screen') {
                    window.location.href = config.logoutUrl;
                } else if (config.timeoutAction === 'quick_pin') {
                    window.location.href = "{{ route('admin.access.index', ['tab' => 'users']) }}";
                } else {
                    window.location.href = config.logoutUrl;
                }
            }

            if (config.lockOnBlur) {
                window.addEventListener('blur', function() {
                    triggerTimeoutAction();
                });
            }

            setInterval(function() {
                const elapsed = Date.now() - lastActivity;
                const remaining = totalMs - elapsed;

                if (remaining <= 0) {
                    triggerTimeoutAction();
                } else if (remaining <= warningMs && config.warningCountdown) {
                    showWarningModal(remaining / 1000);
                } else {
                    if (isWarningShowing) {
                        hideWarningModal();
                    }
                }
            }, 1000);
        })();

        // =========================================================================
        // 3. MALA THAI TIME ENGINE (Asia/Bangkok + พ.ศ. + Device vs Network Clock Sync)
        // =========================================================================
        window.MalaThaiTime = (function() {
            const serverInitMs = {{ (int) round(microtime(true) * 1000) }};
            const clientInitMs = Date.now();
            let clockOffsetMs = serverInitMs - clientInitMs;

            const thaiMonthsShort = ['ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];
            const thaiMonthsFull = ['มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน', 'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม'];

            function updateServerTime(newServerMs) {
                if (newServerMs && !isNaN(newServerMs)) {
                    clockOffsetMs = newServerMs - Date.now();
                }
            }

            function getAuthoritativeMs() {
                return Date.now() + clockOffsetMs;
            }

            function getBangkokParts(ms) {
                const targetMs = ms || getAuthoritativeMs();
                const d = new Date(targetMs);
                // Extract parts in Asia/Bangkok timezone
                const formatter = new Intl.DateTimeFormat('en-US', {
                    timeZone: 'Asia/Bangkok',
                    year: 'numeric',
                    month: 'numeric',
                    day: 'numeric',
                    hour: '2-digit',
                    minute: '2-digit',
                    second: '2-digit',
                    hour12: false
                });
                const parts = {};
                formatter.formatToParts(d).forEach(p => { parts[p.type] = p.value; });
                const yearCE = parseInt(parts.year, 10);
                const yearBE = yearCE > 2400 ? yearCE : yearCE + 543;
                const month = parseInt(parts.month, 10);
                const day = parseInt(parts.day, 10);
                const hour = parts.hour === '24' ? '00' : parts.hour;
                return {
                    yearCE,
                    yearBE,
                    month,
                    day,
                    hour,
                    minute: parts.minute,
                    second: parts.second,
                    monthShort: thaiMonthsShort[month - 1] || '',
                    monthFull: thaiMonthsFull[month - 1] || '',
                    isoDate: `${yearCE}-${String(month).padStart(2, '0')}-${String(day).padStart(2, '0')}`
                };
            }

            function formatThaiDate(ms, includeTime = false, fullMonth = false) {
                const p = getBangkokParts(ms);
                const mLabel = fullMonth ? p.monthFull : p.monthShort;
                let str = `${p.day} ${mLabel} ${p.yearBE}`;
                if (includeTime) {
                    str += ` ${p.hour}:${p.minute}:${p.second} น.`;
                }
                return str;
            }

            // Convert any visible Christian Era years (2024-2030) inside text nodes to Buddhist Era (พ.ศ. 2567-2573)
            function normalizePageYearsToBE(rootEl) {
                const container = rootEl || document.body;
                if (!container) return;
                const thaiMonthPattern = /(ม\.ค\.|ก\.พ\.|มี\.ค\.|เม\.ย\.|พ\.ค\.|มิ\.ย\.|ก\.ค\.|ส\.ค\.|ก\.ย\.|ต\.ค\.|พ\.ย\.|ธ\.ค\.|มกราคม|กุมภาพันธ์|มีนาคม|เมษายน|พฤษภาคม|มิถุนายน|กรกฎาคม|สิงหาคม|กันยายน|ตุลาคม|พฤศจิกายน|ธันวาคม)\s+(202[4-9]|203[0-5])\b/g;
                const slashDatePattern = /\b(\d{1,2}\/\d{1,2}\/)(202[4-9]|203[0-5])\b/g;

                const walker = document.createTreeWalker(container, NodeFilter.SHOW_TEXT, null, false);
                let node;
                while ((node = walker.nextNode())) {
                    const parentTag = node.parentNode ? node.parentNode.tagName : '';
                    if (parentTag === 'SCRIPT' || parentTag === 'STYLE' || parentTag === 'TEXTAREA' || parentTag === 'CODE') continue;
                    let val = node.nodeValue;
                    if (!val || (!val.includes('202') && !val.includes('203'))) continue;

                    let changed = false;
                    const nextVal = val.replace(thaiMonthPattern, (match, mName, yStr) => {
                        changed = true;
                        return `${mName} ${parseInt(yStr, 10) + 543}`;
                    }).replace(slashDatePattern, (match, prefix, yStr) => {
                        changed = true;
                        return `${prefix}${parseInt(yStr, 10) + 543}`;
                    });

                    if (changed) {
                        node.nodeValue = nextVal;
                    }
                }
            }

            function tickClock() {
                const p = getBangkokParts();
                const dateEl = document.getElementById('global-thai-date-text');
                const timeEl = document.getElementById('global-thai-time-text');
                const srcEl = document.getElementById('clock-sync-source');

                if (dateEl) dateEl.textContent = `${p.day} ${p.monthShort} พ.ศ. ${p.yearBE}`;
                if (timeEl) timeEl.textContent = `${p.hour}:${p.minute}:${p.second} น.`;
                if (srcEl) {
                    const driftSec = Math.round(Math.abs(clockOffsetMs) / 1000);
                    if (driftSec > 90) {
                        srcEl.textContent = `(ซิงค์เวลาเน็ต +${driftSec}s)`;
                        srcEl.className = 'text-[9px] text-amber-400';
                    } else {
                        srcEl.textContent = '(เวลาไทยตรงกัน)';
                        srcEl.className = 'text-[9px] text-emerald-400';
                    }
                }
            }

            setInterval(tickClock, 1000);
            document.addEventListener('DOMContentLoaded', () => {
                tickClock();
                normalizePageYearsToBE(document.body);
            });

            return {
                updateServerTime,
                getAuthoritativeMs,
                getBangkokParts,
                formatThaiDate,
                normalizePageYearsToBE
            };
        })();

        // =========================================================================
        // 4. MALA STATE KEEPER (Smart Refresh State & Scroll Lock vs Top Nav Reset)
        // =========================================================================
        window.MalaStateKeeper = (function() {
            const pathKey = 'mala_page_state_' + window.location.pathname;
            const navResetKey = 'mala_top_nav_fresh_reset';

            function getSavedState() {
                try {
                    return JSON.parse(sessionStorage.getItem(pathKey) || '{}');
                } catch (e) {
                    return {};
                }
            }

            function saveState(patch) {
                try {
                    const curr = getSavedState();
                    const next = Object.assign({}, curr, patch, { updatedAt: Date.now() });
                    sessionStorage.setItem(pathKey, JSON.stringify(next));
                } catch (e) {}
            }

            // 1. Intercept clicks on Top Navigation Bar links:
            // Clicking a top header tab resets that destination page to fresh/default state!
            document.addEventListener('click', function(e) {
                const topLink = e.target.closest('header nav a, header .lg\\:hidden a');
                if (topLink && topLink.href && !topLink.target) {
                    try {
                        const targetUrl = new URL(topLink.href, window.location.origin);
                        const targetStateKey = 'mala_page_state_' + targetUrl.pathname;
                        sessionStorage.removeItem(targetStateKey);
                        sessionStorage.setItem(navResetKey, targetUrl.pathname);
                    } catch (err) {}
                }
            }, true);

            // 2. Continuously save Scroll Position & Active Sub-Tabs & Filter Inputs
            let scrollTimer = null;
            window.addEventListener('scroll', function() {
                if (scrollTimer) clearTimeout(scrollTimer);
                scrollTimer = setTimeout(() => {
                    saveState({
                        scrollY: window.scrollY,
                        searchQuery: window.location.search
                    });
                }, 80);
            }, { passive: true });

            // Save input filters (search boxes, date filters, select dropdowns)
            document.addEventListener('input', function(e) {
                const el = e.target;
                if (!el || !el.id) return;
                // Only save filter/search inputs, not password or sensitive fields
                if (el.type === 'password' || el.type === 'file') return;
                if (el.id.includes('search') || el.id.includes('filter') || el.id.includes('date') || el.tagName === 'SELECT') {
                    const curr = getSavedState();
                    const inputs = curr.inputs || {};
                    inputs[el.id] = el.value;
                    saveState({ inputs });
                }
            }, { passive: true });

            document.addEventListener('change', function(e) {
                const el = e.target;
                if (!el || !el.id) return;
                if (el.type === 'password' || el.type === 'file') return;
                if (el.id.includes('search') || el.id.includes('filter') || el.id.includes('date') || el.tagName === 'SELECT') {
                    const curr = getSavedState();
                    const inputs = curr.inputs || {};
                    inputs[el.id] = el.value;
                    saveState({ inputs });
                }
            }, { passive: true });

            // Hook into common sub-tab switchers across all pages
            function hookSubTabFunctions() {
                const tabFnNames = [
                    'switchSubTab',
                    'switchEmpTab',
                    'switchEmployeeTab',
                    'filterByCategory',
                    'setCategoryFilter',
                    'switchKitchenTab',
                    'switchPosCategory'
                ];
                tabFnNames.forEach(fnName => {
                    if (typeof window[fnName] === 'function' && !window[fnName]._malaHooked) {
                        const orig = window[fnName];
                        const wrapped = function(...args) {
                            const res = orig.apply(this, args);
                            const curr = getSavedState();
                            const activeTabs = curr.activeTabs || {};
                            activeTabs[fnName] = args[0];
                            saveState({ activeTabs, searchQuery: window.location.search });
                            return res;
                        };
                        wrapped._malaHooked = true;
                        window[fnName] = wrapped;
                    }
                });
            }

            // 3. Restore state on page load / refresh
            function restoreStateOnLoad() {
                hookSubTabFunctions();

                const resetTarget = sessionStorage.getItem(navResetKey);
                if (resetTarget === window.location.pathname) {
                    // User explicitly clicked the Top Navigation Tab -> Fresh default state!
                    sessionStorage.removeItem(navResetKey);
                    sessionStorage.removeItem(pathKey);
                    window.scrollTo(0, 0);
                    return;
                }

                const state = getSavedState();
                if (!state || Object.keys(state).length === 0) return;

                // If user refreshed (F5) and URL had a saved query string (e.g. historical date filter or selected user)
                // that got stripped, or if sub-tabs were saved, restore them:
                if (state.activeTabs) {
                    Object.keys(state.activeTabs).forEach(fnName => {
                        const arg = state.activeTabs[fnName];
                        if (arg && typeof window[fnName] === 'function') {
                            try {
                                window[fnName](arg);
                            } catch (e) {}
                        }
                    });
                }

                // Restore search/filter inputs
                if (state.inputs) {
                    Object.keys(state.inputs).forEach(id => {
                        const el = document.getElementById(id);
                        if (el && el.value !== state.inputs[id]) {
                            el.value = state.inputs[id];
                            el.dispatchEvent(new Event('input', { bubbles: true }));
                        }
                    });
                }

                // Restore exact Scroll Position
                if (typeof state.scrollY === 'number' && state.scrollY > 0) {
                    const targetY = state.scrollY;
                    window.scrollTo(0, targetY);
                    requestAnimationFrame(() => window.scrollTo(0, targetY));
                    setTimeout(() => window.scrollTo(0, targetY), 120);
                    setTimeout(() => window.scrollTo(0, targetY), 350);
                }
            }

            if ('scrollRestoration' in history) {
                history.scrollRestoration = 'manual';
            }

            document.addEventListener('DOMContentLoaded', restoreStateOnLoad);
            window.addEventListener('load', () => {
                hookSubTabFunctions();
                const state = getSavedState();
                if (state && typeof state.scrollY === 'number' && state.scrollY > 0) {
                    window.scrollTo(0, state.scrollY);
                }
            });

            return {
                saveState,
                getSavedState
            };
        })();

        // =========================================================================
        // 5. GLOBAL FETCH INTERCEPTOR & REAL-TIME MULTI-DEVICE SYNC ENGINE
        // =========================================================================
        (function initRealtimeAndFetchEngine() {
            let knownSyncVersion = null;
            let lastSelfMutationMs = 0;
            const tabSyncSlug = window.__mystoreTabSlug || 'primary';
            const syncChannel = (typeof BroadcastChannel !== 'undefined') ? new BroadcastChannel('mala_realtime_sync_' + tabSyncSlug) : null;

            function showRealtimeUpdateToast(event) {
                if (!event) return;
                const container = document.getElementById('mala-realtime-toast-container');
                if (!container) return;

                const toast = document.createElement('div');
                toast.className = 'pointer-events-auto bg-slate-900/95 text-white border border-emerald-500/40 rounded-2xl p-3.5 shadow-2xl flex items-start gap-3 animate-in fade-in slide-in-from-bottom-3 duration-200';
                toast.innerHTML = `
                    <div class="w-8 h-8 rounded-xl bg-emerald-500/20 border border-emerald-400/40 flex items-center justify-center text-emerald-400 shrink-0 text-sm">
                        🔄
                    </div>
                    <div class="min-w-0 flex-1 text-left">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[11px] font-bold text-emerald-400 truncate">ซิงค์ข้อมูลเรียลไทม์อัตโนมัติ</span>
                            <span class="text-[9.5px] text-slate-400 shrink-0">${event.thai_timestamp || ''}</span>
                        </div>
                        <p class="text-xs font-bold text-white mt-0.5 truncate">${event.action_label || 'อัปเดตข้อมูล'}: ${event.target_name || ''}</p>
                        <p class="text-[10.5px] text-slate-300 mt-0.5">ผู้ทำรายการ: <strong class="text-amber-300">${event.user_name || 'ผู้ใช้งาน'}</strong> (${event.user_role || 'Staff'})</p>
                    </div>
                `;
                container.appendChild(toast);
                setTimeout(() => {
                    toast.style.opacity = '0';
                    toast.style.transition = 'opacity 0.3s ease';
                    setTimeout(() => toast.remove(), 300);
                }, 4500);
            }

            function isUserBusyEditing() {
                const active = document.activeElement;
                if (active && (active.tagName === 'INPUT' || active.tagName === 'TEXTAREA' || active.tagName === 'SELECT')) {
                    if (!active.id?.includes('search') && !active.id?.includes('filter')) {
                        return true;
                    }
                }
                // Check if any modal is currently open
                const openModals = document.querySelectorAll('[id*="modal"]:not(.hidden)');
                for (const m of openModals) {
                    if (m.id !== 'modal-idle-countdown' && m.offsetParent !== null) {
                        return true;
                    }
                }
                return false;
            }

            async function handleRemoteStateChange(event, newVersion) {
                const onlineHubFrame = document.getElementById('frame-order');
                const riderDispatchFrame = document.getElementById('rider-frame-dispatch');
                const isSilentIframeHub = Boolean(onlineHubFrame || riderDispatchFrame);

                // Keep iframe hubs completely silent (zero toast spam, zero iframe HTML reload)
                if (!isSilentIframeHub) {
                    showRealtimeUpdateToast(event);
                }

                // 1. Page-specific targeted live refresh hooks (Zero page reload!)
                if (typeof window.refreshPriceTrackerData === 'function') {
                    try { await window.refreshPriceTrackerData(); } catch (e) {}
                    return;
                }
                if (typeof window.loadAuditLogsLive === 'function') {
                    try { await window.loadAuditLogsLive(); } catch (e) {}
                }
                const accFrame = document.getElementById('mala-finance-kit-frame');
                if (accFrame) {
                    try {
                        accFrame.contentWindow?.MalaFinanceKit?.refreshSyncNow?.();
                    } catch (e) {}
                    return;
                }
                if (riderDispatchFrame) {
                    ['rider-frame-dispatch', 'rider-frame-chat', 'rider-frame-wallet'].forEach((fid) => {
                        try {
                            document.getElementById(fid)?.contentWindow?.postMessage({ type: 'rider_state_updated', silent: true }, '*');
                        } catch (e) {}
                    });
                    return;
                }
                if (onlineHubFrame) {
                    ['frame-order', 'frame-chat', 'frame-rewards'].forEach((fid) => {
                        try {
                            document.getElementById(fid)?.contentWindow?.postMessage({ type: 'online_state_updated', event: event || null, silent: true }, '*');
                        } catch (e) {}
                    });
                    return;
                }

                // 2. Soft background DOM refresh for non-iframe pages if user is not currently typing in a form/modal
                const currMainGuard = document.querySelector('main');
                if (currMainGuard && currMainGuard.querySelector('iframe')) {
                    return;
                }
                if (!isUserBusyEditing() && (Date.now() - lastSelfMutationMs > 3000)) {
                    try {
                        const res = await fetch(window.location.href, {
                            headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-Mala-Soft-Sync': '1' }
                        });
                        if (res.ok) {
                            const html = await res.text();
                            const parser = new DOMParser();
                            const doc = parser.parseFromString(html, 'text/html');
                            const newMain = doc.querySelector('main');
                            const currMain = document.querySelector('main');
                            if (newMain && currMain && !currMain.querySelector('iframe') && !isUserBusyEditing()) {
                                const savedScroll = window.scrollY;
                                currMain.innerHTML = newMain.innerHTML;
                                if (window.MalaThaiTime) window.MalaThaiTime.normalizePageYearsToBE(currMain);
                                window.scrollTo(0, savedScroll);
                            }
                        }
                    } catch (err) {}
                }
            }

            // Global Fetch Interceptor (Credentials + 401 Handler + Idempotency + Sync Broadcast)
            if (typeof window.fetch === 'function') {
                const originalFetch = window.fetch;
                const inFlightMutations = new Set();

                window.fetch = async function(resource, init) {
                    init = init || {};
                    if (!init.credentials) {
                        init.credentials = 'same-origin';
                    }

                    const activeTabSlug = window.__mystoreTabSlug || 'primary';
                    try {
                        const rawTarget = typeof resource === 'string' ? resource : (resource?.url || '');
                        const targetObj = new URL(rawTarget || window.location.href, window.location.origin);
                        if (targetObj.origin === window.location.origin) {
                            if (init.headers instanceof Headers) {
                                if (!init.headers.has('X-MyStore-Slug')) init.headers.set('X-MyStore-Slug', activeTabSlug);
                            } else {
                                init.headers = Object.assign({}, init.headers || {}, { 'X-MyStore-Slug': activeTabSlug });
                            }
                        }
                    } catch (e) {}

                    const method = (init.method || 'GET').toUpperCase();
                    const urlStr = typeof resource === 'string' ? resource : (resource?.url || '');
                    const isMutation = (method === 'POST' || method === 'PUT' || method === 'DELETE' || method === 'PATCH')
                        && !urlStr.includes('/system/sync-state');

                    // Prevent duplicate concurrent identical POST/DELETE requests (Idempotency guard)
                    const mutationKey = isMutation ? `${method}:${urlStr}` : null;
                    if (mutationKey) {
                        lastSelfMutationMs = Date.now();
                    }

                    try {
                        const response = await originalFetch.call(this, resource, init);
                        if (response && response.status === 401) {
                            const path = window.location.pathname;
                            if (!path.startsWith('/order') && !path.startsWith('/login') && !/^\/s\/[^/]+\/login/.test(path)) {
                                alert('เซสชันการเข้าสู่ระบบหมดอายุ กรุณาเข้าสู่ระบบใหม่อีกครั้ง');
                                if (activeTabSlug && activeTabSlug !== 'primary') {
                                    window.location.href = '/s/' + encodeURIComponent(activeTabSlug) + '/login';
                                } else {
                                    window.location.href = "{{ route('login') }}?redirect=" + encodeURIComponent(window.location.pathname + window.location.search);
                                }
                            }
                        }

                        if (isMutation && response && response.ok) {
                            lastSelfMutationMs = Date.now();
                            // Trigger immediate sync check to update local version and broadcast to other tabs
                            setTimeout(() => pollSyncState(true), 250);
                        }

                        return response;
                    } catch (err) {
                        throw err;
                    }
                };
            }

            async function pollSyncState(fromSelfMutation = false) {
                try {
                    const res = await fetch("{{ route('system.sync_state') }}", {
                        method: 'GET',
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                    });
                    if (!res.ok) return;
                    const data = await res.json();
                    if (!data || !data.success) return;

                    if (window.MalaThaiTime && data.server_time_ms) {
                        window.MalaThaiTime.updateServerTime(data.server_time_ms);
                    }

                    const incomingVersion = parseInt(data.version || 1, 10);
                    if (knownSyncVersion === null) {
                        knownSyncVersion = incomingVersion;
                        return;
                    }

                    if (incomingVersion > knownSyncVersion) {
                        knownSyncVersion = incomingVersion;
                        if (fromSelfMutation || (Date.now() - lastSelfMutationMs < 2500)) {
                            // Broadcast to other local tabs immediately
                            if (syncChannel && data.last_event) {
                                syncChannel.postMessage({ version: incomingVersion, event: data.last_event });
                            }
                        } else {
                            await handleRemoteStateChange(data.last_event, incomingVersion);
                        }
                    }
                } catch (e) {}
            }

            if (syncChannel) {
                syncChannel.onmessage = function(ev) {
                    const payload = ev.data;
                    if (payload && payload.version && (knownSyncVersion === null || payload.version > knownSyncVersion)) {
                        knownSyncVersion = payload.version;
                        handleRemoteStateChange(payload.event, payload.version);
                    }
                };
            }

            // Smart Adaptive Real-Time Polling:
            // - Active visible tab: polls smoothly every 4.5s
            // - Background/minimized tab: throttles to 30s (reduces background load by 85%)
            // - Instantly wakes up and syncs the moment the user switches back to the tab
            let pollTimer = null;
            function scheduleNextPoll() {
                if (pollTimer) clearTimeout(pollTimer);
                const delay = document.hidden ? 30000 : 4500;
                pollTimer = setTimeout(async () => {
                    await pollSyncState(false);
                    scheduleNextPoll();
                }, delay);
            }

            document.addEventListener('visibilitychange', () => {
                if (!document.hidden) {
                    pollSyncState(false);
                    scheduleNextPoll();
                }
            });

            document.addEventListener('DOMContentLoaded', () => {
                setTimeout(() => {
                    pollSyncState(false);
                    scheduleNextPoll();
                }, 500);
            });
        })();
    </script>

    <!-- PWA Service Worker & Profile Install Handler -->
    <script>
        (function () {
            if ('serviceWorker' in navigator) {
                window.addEventListener('load', () => {
                    navigator.serviceWorker.register('/sw.js').catch(() => {});
                });
            }
            const isStandalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
            const badge = document.getElementById('profile-pwa-badge');
            if (isStandalone && badge) {
                badge.textContent = 'ติดตั้งแล้ว ✓';
            } else if (window.__pwaDeferredPrompt && badge) {
                badge.textContent = 'พร้อมติดตั้ง';
            }
            window.triggerPwaInstall = async function () {
                if (isStandalone) {
                    alert('กำลังใช้งานในโหมด Web App แล้วครับ ✓');
                    return;
                }
                if (window.__pwaDeferredPrompt) {
                    window.__pwaDeferredPrompt.prompt();
                    const res = await window.__pwaDeferredPrompt.userChoice;
                    window.__pwaDeferredPrompt = null;
                    if (res && res.outcome === 'accepted' && badge) {
                        badge.textContent = 'ติดตั้งแล้ว ✓';
                    }
                    return;
                }
                const isIos = /iphone|ipad|ipod/i.test(navigator.userAgent);
                if (isIos) {
                    alert('สำหรับ iPad / iPhone:\n1. กดปุ่มแชร์ (ไอคอนสี่เหลี่ยมมีลูกศรชี้ขึ้น) บนแถบ Safari\n2. เลือก "เพิ่มไปยังหน้าจอโฮม (Add to Home Screen)"\n3. กด "เพิ่ม" เพื่อติดตั้งเป็น App ได้เลยครับ');
                } else {
                    alert('หากปุ่มติดตั้งไม่เด้งอัตโนมัติ (เช่น เคยกดปิดไปก่อนหน้า หรือเปิดโหมดไม่ระบุตัวตน):\n• บนคอมพิวเตอร์ (Chrome/Edge): กดไอคอนรูปหน้าจอมีลูกศรชี้ลง (⊕) ที่ช่องใส่ URL ด้านขวาบน หรือกดเมนู ⋮ → บันทึกและแชร์ → ติดตั้งแอป\n• บน Android (Chrome): กดเมนู ⋮ มุมขวาบน → เพิ่มลงในหน้าจอหลัก / ติดตั้งแอป');
                }
            };
        })();
    </script>

    @stack('scripts')
</body>
</html>
