@extends('layouts.app', ['title' => 'ไรเดอร์ - ' . ($activeStoreBranding['name'] ?? 'TRUST.')])

@section('content')
@php
    $riderStoreSlug = $store->slug;
    $dispatchUrl = route('rider.dispatch', ['_sc' => $riderStoreSlug]);
    $chatUrl = route('rider.chat', ['_sc' => $riderStoreSlug]);
    $walletUrl = route('rider.wallet', ['_sc' => $riderStoreSlug]);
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

<div class="flex-1 bg-[#F4F6F8] text-slate-900 antialiased py-3 sm:py-4">
    <div class="max-w-[1320px] w-full mx-auto px-3 sm:px-4 flex flex-col justify-center">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 sm:gap-6 flex-1 items-start justify-items-center">

            <!-- FRAME 1: ส่งออเดอร์ & แผนที่ -->
            <div class="w-full max-w-[387px] flex flex-col items-center">
                <h2 class="text-lg sm:text-xl font-black text-slate-950 tracking-tight leading-none mb-2.5 text-center flex items-center gap-2 select-none">
                    <svg class="w-5 h-5 text-slate-900 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <circle cx="5.5" cy="17.5" r="3" />
                        <circle cx="18.5" cy="17.5" r="3" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.5 17.5H15l-2.5-7H9l-1 4m4.5-4h3l2 4.5M10 7.5h3.5" />
                    </svg>
                    <span>1. ส่งออเดอร์ &amp; แผนที่</span>
                </h2>
                <div class="w-full h-[700px] lg:h-[calc((100vh-var(--app-header-h,74px)-4.5rem)*0.94)] min-h-[600px] flex flex-col bg-slate-950 rounded-[30px] border-[3px] border-slate-800 shadow-2xl overflow-hidden ring-1 ring-slate-700/60">
                    <iframe id="rider-frame-dispatch" src="{{ $dispatchUrl }}" class="w-full h-full border-0 flex-1 bg-white" title="หน้าไรเดอร์ส่งออเดอร์และแผนที่"></iframe>
                </div>
            </div>

            <!-- FRAME 2: แชทไรเดอร์ (เฉพาะ Admin เท่านั้น) -->
            <div class="w-full max-w-[387px] flex flex-col items-center">
                <h2 class="text-lg sm:text-xl font-black text-slate-950 tracking-tight leading-none mb-2.5 text-center flex items-center gap-2 select-none">
                    <svg class="w-5 h-5 text-slate-900 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M21 11.5c0 4.418-4.03 8-9 8a9.86 9.86 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.882 9 7.5z" />
                    </svg>
                    <span>2. แชทไรเดอร์</span>
                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-slate-950 text-white tracking-wide">Admin</span>
                </h2>
                <div class="w-full h-[700px] lg:h-[calc((100vh-var(--app-header-h,74px)-4.5rem)*0.94)] min-h-[600px] flex flex-col bg-slate-950 rounded-[30px] border-[3px] border-slate-800 shadow-2xl overflow-hidden ring-1 ring-slate-700/60">
                    @if($isAdmin)
                        <iframe id="rider-frame-chat" src="{{ $chatUrl }}" class="w-full h-full border-0 flex-1 bg-white" title="หน้าแชทไรเดอร์เฉพาะแอดมิน"></iframe>
                    @else
                        <div class="w-full h-full bg-slate-50 flex flex-col items-center justify-center p-6 text-center space-y-3">
                            <div class="w-14 h-14 rounded-2xl bg-slate-900 text-white flex items-center justify-center shadow-md">
                                <svg class="w-7 h-7" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                </svg>
                            </div>
                            <h3 class="text-base font-black text-slate-900">เฉพาะแอดมินเท่านั้น</h3>
                            <p class="text-xs text-slate-500 leading-relaxed max-w-[260px]">
                                หน้าต่างตอบแชทลูกค้าขณะออกส่งออเดอร์ถูกจำกัดสิทธิ์ไว้สำหรับผู้ดูแลระบบ (Admin) เท่านั้น
                            </p>
                        </div>
                    @endif
                </div>
            </div>

            <!-- FRAME 3: กระเป๋าเงิน COD & ประวัติส่งวันนี้ -->
            <div class="w-full max-w-[387px] flex flex-col items-center">
                <h2 class="text-lg sm:text-xl font-black text-slate-950 tracking-tight leading-none mb-2.5 text-center flex items-center gap-2 select-none">
                    <svg class="w-5 h-5 text-slate-900 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-2m0-6h3a1 1 0 011 1v4a1 1 0 01-1 1h-3a2 2 0 01-2-2v-2a2 2 0 012-2z" />
                    </svg>
                    <span>3. กระเป๋าเงิน COD &amp; ประวัติ</span>
                </h2>
                <div class="w-full h-[700px] lg:h-[calc((100vh-var(--app-header-h,74px)-4.5rem)*0.94)] min-h-[600px] flex flex-col bg-slate-950 rounded-[30px] border-[3px] border-slate-800 shadow-2xl overflow-hidden ring-1 ring-slate-700/60">
                    <iframe id="rider-frame-wallet" src="{{ $walletUrl }}" class="w-full h-full border-0 flex-1 bg-white" title="กระเป๋าเงิน COD และประวัติจัดส่งวันนี้"></iframe>
                </div>
            </div>

        </div>
    </div>
</div>

<script>
    window.addEventListener('message', function (ev) {
        if (!ev || !ev.data || typeof ev.data !== 'object') return;
        const dispatchFrame = document.getElementById('rider-frame-dispatch');
        const chatFrame = document.getElementById('rider-frame-chat');
        const walletFrame = document.getElementById('rider-frame-wallet');

        if (ev.data.type === 'rider_open_chat' && ev.data.order_no) {
            if (chatFrame && chatFrame.contentWindow) {
                chatFrame.contentWindow.postMessage(ev.data, '*');
            }
        } else if (ev.data.type === 'rider_state_updated') {
            [dispatchFrame, chatFrame, walletFrame].forEach((f) => {
                if (f && f.contentWindow && ev.source !== f.contentWindow) {
                    f.contentWindow.postMessage({ type: 'rider_state_updated', state: ev.data.state || null, silent: true }, '*');
                }
            });
        } else if (ev.data.type === 'rider_focus_order' && ev.data.order_no) {
            if (dispatchFrame && dispatchFrame.contentWindow) {
                dispatchFrame.contentWindow.postMessage(ev.data, '*');
            }
        }
    });
</script>
@endsection
