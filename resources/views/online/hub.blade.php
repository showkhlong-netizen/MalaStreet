@extends('layouts.app', ['title' => 'หน้าลูกค้า 3 in 1 - ' . ($activeStoreBranding['name'] ?? 'ร้านหม่าล่าสตรีท')])

@section('content')
@php
    $hubStoreParams = (!empty($activeMyStore) && !$activeMyStore->is_primary)
        ? ['store' => $activeMyStore->slug]
        : [];
@endphp
<style>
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
</style>

<div class="flex-1 bg-[#F4F6F8] text-slate-800 antialiased select-none py-3 sm:py-4">
    <!-- 3-PANELS SIDE-BY-SIDE GRID (เรียง 3 แถบพร้อมกันใต้แถบเมนูหลักปกติ) -->
    <div class="max-w-[1320px] w-full mx-auto px-3 sm:px-4 flex flex-col justify-center">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 sm:gap-6 flex-1 items-start justify-items-center">

            <!-- PANEL 1: สั่งออนไลน์ -->
            <div class="w-full max-w-[387px] flex flex-col items-center">
                <h2 class="text-xl sm:text-2xl font-black text-black tracking-tight leading-none mb-2.5 text-center select-none">
                    1. สั่งออนไลน์
                </h2>
                <div class="w-full h-[700px] lg:h-[calc((100vh-var(--app-header-h,74px)-4.5rem)*0.94)] min-h-[600px] flex flex-col bg-slate-950 rounded-[30px] border-[3px] border-slate-800 shadow-2xl overflow-hidden ring-1 ring-slate-700/60">
                    <iframe id="frame-order" src="{{ route('online.index', array_merge(['admin' => 1, 'hub' => 1], $hubStoreParams)) }}" class="w-full h-full border-0 flex-1 bg-white" loading="lazy" title="หน้าสั่งอาหารของลูกค้า"></iframe>
                </div>
            </div>

            <!-- PANEL 2: แชทลูกค้า -->
            <div class="w-full max-w-[387px] flex flex-col items-center">
                <h2 class="text-xl sm:text-2xl font-black text-black tracking-tight leading-none mb-2.5 text-center select-none">
                    2. แชทลูกค้า
                </h2>
                <div class="w-full h-[700px] lg:h-[calc((100vh-var(--app-header-h,74px)-4.5rem)*0.94)] min-h-[600px] flex flex-col bg-slate-950 rounded-[30px] border-[3px] border-slate-800 shadow-2xl overflow-hidden ring-1 ring-slate-700/60">
                    <iframe id="frame-chat" src="{{ route('online.chat', array_merge(['hub' => 1], $hubStoreParams)) }}" class="w-full h-full border-0 flex-1 bg-white" loading="lazy" title="หน้าระบบแชทสดลูกค้า"></iframe>
                </div>
            </div>

            <!-- PANEL 3: แต้มสะสม -->
            <div class="w-full max-w-[387px] flex flex-col items-center">
                <h2 class="text-xl sm:text-2xl font-black text-black tracking-tight leading-none mb-2.5 text-center select-none">
                    3. แต้มสะสม
                </h2>
                <div class="w-full h-[700px] lg:h-[calc((100vh-var(--app-header-h,74px)-4.5rem)*0.94)] min-h-[600px] flex flex-col bg-slate-950 rounded-[30px] border-[3px] border-slate-800 shadow-2xl overflow-hidden ring-1 ring-slate-700/60">
                    <iframe id="frame-rewards" src="{{ route('online.rewards', array_merge(['hub' => 1], $hubStoreParams)) }}" class="w-full h-full border-0 flex-1 bg-white" loading="lazy" title="หน้าระบบสะสมแต้ม"></iframe>
                </div>
            </div>

        </div>
    </div>
</div>

<script>
    window.addEventListener('message', function (ev) {
        if (!ev || !ev.data || typeof ev.data !== 'object') return;
        const orderFrame = document.getElementById('frame-order');
        const rewardsFrame = document.getElementById('frame-rewards');
        const chatFrame = document.getElementById('frame-chat');

        if (ev.data.type === 'apply_coupon_code' && orderFrame && orderFrame.contentWindow) {
            orderFrame.contentWindow.postMessage(ev.data, '*');
        } else if (ev.data.type === 'customer_profile_updated') {
            [orderFrame, rewardsFrame, chatFrame].forEach((f) => {
                if (f && f.contentWindow && ev.source !== f.contentWindow) {
                    f.contentWindow.postMessage(ev.data, '*');
                }
            });
        } else if (ev.data.type === 'online_order_created') {
            [chatFrame, rewardsFrame].forEach((f) => {
                if (f && f.contentWindow && ev.source !== f.contentWindow) {
                    f.contentWindow.postMessage(ev.data, '*');
                }
            });
        } else if (ev.data.type === 'online_state_updated') {
            [orderFrame, rewardsFrame, chatFrame].forEach((f) => {
                if (f && f.contentWindow && ev.source !== f.contentWindow) {
                    f.contentWindow.postMessage({ type: 'online_state_updated', silent: true }, '*');
                }
            });
        } else if (ev.data.type === 'customer_avatar_updated') {
            [orderFrame, rewardsFrame, chatFrame].forEach((f) => {
                if (f && f.contentWindow && ev.source !== f.contentWindow) {
                    f.contentWindow.postMessage(ev.data, '*');
                }
            });
        }
    });
</script>
@endsection

