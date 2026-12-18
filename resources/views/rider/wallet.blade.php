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
    <title>กระเป๋าเงิน COD &amp; ประวัติส่ง - {{ $store->short_name ?: $store->name }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('fonts/mala-street-font.css') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body { font-family: 'Prompt', sans-serif; }
        .hide-scrollbar::-webkit-scrollbar { display: none; }
        .hide-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
    </style>
</head>
<body class="min-h-full bg-[#F4F6F8] text-slate-900 flex flex-col">

    <!-- Wallet Hero Card -->
    <header class="bg-gradient-to-br from-slate-950 via-slate-900 to-slate-800 text-white p-4 space-y-3 shrink-0 shadow-md">
        <div class="flex items-center justify-between">
            <div>
                <div class="text-[10px] text-slate-300 uppercase tracking-wider font-semibold">กระเป๋าเงินสดไรเดอร์ (COD)</div>
                <div id="w-held-cash" class="text-2xl font-black tracking-tight mt-0.5">฿0.00</div>
            </div>
            <div class="w-10 h-10 rounded-2xl bg-white/10 border border-white/15 flex items-center justify-center">
                <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-2m0-6h3a1 1 0 011 1v4a1 1 0 01-1 1h-3a2 2 0 01-2-2v-2a2 2 0 012-2z"/></svg>
            </div>
        </div>

        <!-- COD Limit Bar -->
        <div class="space-y-1">
            <div class="flex items-center justify-between text-[10px]">
                <span class="text-slate-300">ยอดค้างส่งคืนร้าน (<span id="w-unremitted-count">0</span> ออเดอร์)</span>
                <span id="w-limit-label" class="font-bold text-slate-200">เพดาน ฿2,000</span>
            </div>
            <div class="w-full h-2 rounded-full bg-white/15 overflow-hidden">
                <div id="w-limit-bar" class="h-full rounded-full bg-emerald-400 transition-all" style="width: 0%;"></div>
            </div>
        </div>

        <!-- Sub KPIs -->
        <div class="grid grid-cols-3 gap-2 pt-1">
            <div class="rounded-xl bg-white/10 p-2 text-center border border-white/10">
                <div class="text-[9px] text-slate-300">ส่งสำเร็จวันนี้</div>
                <div id="w-delivered-cnt" class="text-sm font-black">0</div>
            </div>
            <div class="rounded-xl bg-white/10 p-2 text-center border border-white/10">
                <div class="text-[9px] text-slate-300">เงินโอนวันนี้</div>
                <div id="w-transfer-today" class="text-sm font-black text-emerald-400">฿0</div>
            </div>
            <div class="rounded-xl bg-white/10 p-2 text-center border border-white/10">
                <div class="text-[9px] text-slate-300">คืนร้านแล้ว</div>
                <div id="w-remitted-today" class="text-sm font-black text-slate-100">฿0</div>
            </div>
        </div>

        <button type="button" id="btn-open-remit" onclick="openRemitModal()"
                class="w-full py-2.5 rounded-xl bg-white text-slate-950 hover:bg-slate-100 text-xs font-black tracking-wide cursor-pointer flex items-center justify-center gap-1.5">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
            <span>ปิดรอบส่งเงินสด COD คืนร้าน</span>
        </button>
    </header>

    <main class="flex-1 overflow-y-auto p-3 space-y-3 hide-scrollbar pb-8">
        <!-- Today's Delivered History -->
        <section class="bg-white rounded-2xl border border-slate-200 shadow-xs p-3 space-y-2">
            <div class="flex items-center justify-between">
                <h3 class="text-xs font-bold text-slate-900">ประวัติจัดส่งวันนี้</h3>
                <span id="w-hist-count" class="text-[10px] font-bold text-slate-500">0 รายการ</span>
            </div>
            <div id="w-history-list" class="space-y-2"></div>
        </section>

        <!-- Settlement History -->
        <section class="bg-white rounded-2xl border border-slate-200 shadow-xs p-3 space-y-2">
            <h3 class="text-xs font-bold text-slate-900">ประวัติปิดรอบส่งเงินคืนร้าน</h3>
            <div id="w-settlement-list" class="space-y-1.5"></div>
        </section>
    </main>

    <!-- Remit Modal -->
    <div id="remit-modal" class="hidden fixed inset-0 z-50 bg-slate-950/70 backdrop-blur-xs flex items-center justify-center p-3">
        <div class="w-full max-w-[350px] bg-white rounded-3xl shadow-2xl overflow-hidden">
            <div class="bg-slate-950 text-white px-4 py-3 flex items-center justify-between">
                <span class="text-xs font-bold">ยืนยันส่งเงินสด COD คืนร้าน</span>
                <button type="button" onclick="document.getElementById('remit-modal').classList.add('hidden')" class="w-7 h-7 rounded-full bg-white/15 flex items-center justify-center cursor-pointer">×</button>
            </div>
            <div class="p-4 space-y-3 text-xs">
                <div class="rounded-2xl bg-slate-100 p-3 flex items-center justify-between">
                    <span class="text-slate-600">ยอดเงินสดที่ต้องส่งคืน</span>
                    <span id="remit-total-text" class="text-base font-black text-slate-950">฿0.00</span>
                </div>
                <div>
                    <label class="text-[10.5px] font-bold text-slate-600 block mb-1">ชื่อผู้รับเงินฝั่งร้าน / แคชเชียร์</label>
                    <input id="remit-receiver" type="text" placeholder="เช่น แคชเชียร์กะเย็น" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs">
                </div>
                <div>
                    <label class="text-[10.5px] font-bold text-slate-600 block mb-1">หมายเหตุ</label>
                    <textarea id="remit-note" rows="2" placeholder="ส่งเงินสดครบตามรอบ..." class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs"></textarea>
                </div>
                <button type="button" onclick="confirmRemit()" class="w-full py-2.5 rounded-xl bg-slate-950 hover:bg-slate-800 text-white font-bold cursor-pointer">ยืนยันปิดรอบส่งเงินคืนร้าน</button>
            </div>
        </div>
    </div>

    <!-- Photo Lightbox -->
    <div id="pod-lightbox" onclick="this.classList.add('hidden')" class="hidden fixed inset-0 z-50 bg-slate-950/85 flex items-center justify-center p-4">
        <img id="pod-lightbox-img" src="" class="max-w-full max-h-[85vh] rounded-2xl shadow-2xl border border-white/20">
    </div>

    <div id="w-toast" class="hidden fixed bottom-4 left-1/2 -translate-x-1/2 z-[60] bg-slate-950 text-white text-[11px] font-bold px-4 py-2 rounded-full shadow-xl"></div>

    <script>
        const CSRF = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const URLS = {
            state: @json(route('rider.state', $scParam)),
            remit: @json(route('rider.cod.remit', $scParam)),
        };
        let riderState = @json($riderBoot);
        let lastHistSig = '';
        let lastSetSig = '';
        let walletRefreshInFlight = false;

        function fmt(n) { return Number(n || 0).toLocaleString('th-TH', { minimumFractionDigits: 0, maximumFractionDigits: 2 }); }
        function fmt2(n) { return Number(n || 0).toLocaleString('th-TH', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }
        function esc(s) { return String(s ?? '').replace(/[&<>"']/g, c => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[c])); }
        function toast(msg) {
            const el = document.getElementById('w-toast');
            el.textContent = msg; el.classList.remove('hidden');
            setTimeout(() => el.classList.add('hidden'), 2400);
        }

        function render() {
            const s = riderState.summary || {};
            const limit = Number(riderState.rider?.cod_limit || 2000);
            document.getElementById('w-held-cash').textContent = '฿' + fmt2(s.held_cash_total || 0);
            document.getElementById('w-unremitted-count').textContent = s.unremitted_count || 0;
            document.getElementById('w-limit-label').textContent = `เพดาน ฿${fmt(limit)}`;
            document.getElementById('w-delivered-cnt').textContent = s.delivered_today_count || 0;
            document.getElementById('w-transfer-today').textContent = '฿' + fmt(s.collected_transfer_today || 0);
            document.getElementById('w-remitted-today').textContent = '฿' + fmt(s.remitted_cash_today || 0);

            const bar = document.getElementById('w-limit-bar');
            bar.style.width = `${s.cod_ratio_pct || 0}%`;
            bar.className = s.cod_over_limit
                ? 'h-full rounded-full bg-rose-500 transition-all'
                : ((s.cod_ratio_pct || 0) >= 75 ? 'h-full rounded-full bg-amber-400 transition-all' : 'h-full rounded-full bg-emerald-400 transition-all');

            const btn = document.getElementById('btn-open-remit');
            btn.disabled = !(s.held_cash_total > 0);
            btn.classList.toggle('opacity-50', !(s.held_cash_total > 0));

            const delivered = (riderState.orders || []).filter(o => o.status === 'completed' && o.rider_status === 'delivered');
            document.getElementById('w-hist-count').textContent = `${delivered.length} รายการ`;
            const hList = document.getElementById('w-history-list');
            const histSig = JSON.stringify(delivered.map(o => [o.id, o.total_amount, o.is_unremitted_cash, o.cod_remitted_at, o.pod_photo_url]));
            if (histSig !== lastHistSig) {
                lastHistSig = histSig;
                if (!delivered.length) {
                    hList.innerHTML = `<div class="text-center py-4 text-[11px] text-slate-400">ยังไม่มีรายการส่งสำเร็จวันนี้</div>`;
                } else {
                    hList.innerHTML = delivered.map(o => `
                        <div class="rounded-xl bg-slate-50 border border-slate-100 p-2.5 flex items-center justify-between gap-2 text-[11px]">
                            <div class="min-w-0">
                                <div class="font-bold text-slate-900 flex items-center gap-1.5">
                                    <span class="px-1.5 py-0.5 rounded bg-slate-950 text-white text-[9.5px] font-black">${esc(o.queue_number || 'Q')}</span>
                                    <span class="truncate">${esc(o.customer_name)}</span>
                                </div>
                                <div class="text-[9.5px] text-slate-500 mt-0.5">
                                    ${esc(o.delivered_at || '')} น. · ${o.pod_mode === 'drop_door' ? 'วางหน้าประตู' : 'ส่งถึงมือ'}
                                    ${o.is_unremitted_cash ? '<span class="text-rose-600 font-bold">· รอคืนร้าน</span>' : (o.cod_remitted_at ? '<span class="text-emerald-700 font-bold">· คืนแล้ว</span>' : '')}
                                </div>
                            </div>
                            <div class="text-right shrink-0 space-y-1">
                                <div class="font-black text-slate-900">฿${fmt(o.total_amount)}</div>
                                ${o.pod_photo_url ? `<button type="button" onclick="openLightbox('${esc(o.pod_photo_url)}')" class="text-[9.5px] font-bold text-blue-700 underline cursor-pointer">ดูรูป POD</button>` : ''}
                            </div>
                        </div>`).join('');
                }
            }

            const sets = riderState.settlements || [];
            const sList = document.getElementById('w-settlement-list');
            const setSig = JSON.stringify(sets.map(st => [st.id, st.total_cash_amount]));
            if (setSig !== lastSetSig) {
                lastSetSig = setSig;
                if (!sets.length) {
                    sList.innerHTML = `<div class="text-center py-3 text-[11px] text-slate-400">ยังไม่มีรอบส่งเงินสดคืนร้าน</div>`;
                } else {
                    sList.innerHTML = sets.map(st => `
                        <div class="rounded-xl bg-slate-50 border border-slate-100 p-2 flex items-center justify-between text-[10.5px]">
                            <div class="min-w-0">
                                <div class="font-bold text-slate-900 font-mono truncate">${esc(st.settlement_no)}</div>
                                <div class="text-[9.5px] text-slate-500">${esc(st.remitted_at)} · รับโดย ${esc(st.received_by_name)} (${st.orders_count} บิล)</div>
                            </div>
                            <div class="font-black text-emerald-700 shrink-0">฿${fmt(st.total_cash_amount)}</div>
                        </div>`).join('');
                }
            }
        }

        function openLightbox(url) {
            document.getElementById('pod-lightbox-img').src = url;
            document.getElementById('pod-lightbox').classList.remove('hidden');
        }
        function openRemitModal() {
            document.getElementById('remit-total-text').textContent = '฿' + fmt2(riderState.summary?.held_cash_total || 0);
            document.getElementById('remit-modal').classList.remove('hidden');
        }
        async function confirmRemit() {
            const res = await fetch(URLS.remit, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
                body: JSON.stringify({
                    received_by_name: document.getElementById('remit-receiver').value,
                    note: document.getElementById('remit-note').value,
                }),
            });
            const json = await res.json();
            if (json.success) {
                riderState = json.state;
                document.getElementById('remit-modal').classList.add('hidden');
                render();
                try { window.parent?.postMessage({ type: 'rider_state_updated', state: json.state }, '*'); } catch (e) {}
                toast('ปิดรอบส่งเงินสดคืนร้านเรียบร้อยแล้ว');
            } else {
                toast(json.message || 'ไม่สามารถปิดรอบได้');
            }
        }
        async function refreshState() {
            if (walletRefreshInFlight) return;
            walletRefreshInFlight = true;
            try {
                const res = await fetch(URLS.state, { headers: { 'Accept': 'application/json' } });
                const json = await res.json();
                if (json.success) { riderState = json; render(); }
            } catch (e) {} finally {
                walletRefreshInFlight = false;
            }
        }
        window.addEventListener('message', (ev) => {
            if (ev?.data?.type === 'rider_state_updated') {
                if (ev.data.state && typeof ev.data.state === 'object') {
                    riderState = ev.data.state;
                    render();
                } else {
                    refreshState();
                }
            }
        });

        render();
        setInterval(refreshState, 6000);
    </script>
</body>
</html>
