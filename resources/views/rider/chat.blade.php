@php
    $storeSlug = $store->slug;
    $scParam = ['_sc' => $storeSlug];
    $ctx = $storeCtx ?? \App\Support\StorefrontHelper::resolveContext();
    $ordersList = $riderBoot['orders'] ?? [];
@endphp
<!DOCTYPE html>
<html lang="th" class="h-full bg-slate-100">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="mystore-tab-slug" content="{{ $storeSlug }}">
    <title>แชทไรเดอร์ (Admin) - {{ $ctx['short_name'] }}</title>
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
<body class="h-full bg-slate-100 text-slate-900 flex flex-col overflow-hidden">

    <!-- Header matching Image 2 (2. แชทลูกค้า) -->
    <header class="bg-white border-b border-slate-200 shadow-2xs z-20 shrink-0">
        <div class="px-3 py-2.5 flex items-center justify-between gap-2">
            <div class="flex items-center gap-2 min-w-0">
                <div class="w-8 h-8 rounded-full bg-slate-950 text-white flex items-center justify-center shrink-0 border border-slate-200 text-[10px] font-black">
                    {{ mb_strtoupper(mb_substr((string) ($ctx['short_name'] ?? 'T'), 0, 1)) }}
                </div>
                <div class="min-w-0">
                    <div class="flex items-center gap-1.5">
                        <span class="text-xs font-black text-slate-950 truncate">{{ $ctx['short_name'] }}</span>
                        <span class="px-1.5 py-0.5 rounded bg-slate-950 text-white text-[9px] font-bold shrink-0">RIDER · ADMIN</span>
                    </div>
                    <div class="text-[10px] text-emerald-600 font-semibold flex items-center gap-1">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                        <span>ตอบแชทลูกค้าขณะออกส่ง</span>
                    </div>
                </div>
            </div>
            <div class="flex items-center gap-1.5 shrink-0">
                <a id="chat-call-btn" href="#" class="hidden w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-900 items-center justify-center" title="โทรหาลูกค้า">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                </a>
                <a id="chat-map-btn" href="#" target="_blank" class="hidden w-8 h-8 rounded-full bg-white hover:bg-slate-100 border border-slate-200 items-center justify-center shadow-2xs" title="เปิดนำทาง Google Maps">
                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                        <path fill="#EA4335" d="M12 2C8.13 2 5 5.13 5 9c0 1.74.5 3.37 1.41 4.84L12 10l5.59-3.84C16.45 3.69 14.37 2 12 2z"/>
                        <path fill="#FBBC04" d="M5.41 13.84A7 7 0 0 0 5 9c0 2.9 1.65 5.36 4.02 7.82L12 10z"/>
                        <path fill="#34A853" d="M12 22s7-6.25 7-13c0-.99-.18-1.94-.5-2.82L9.02 16.82C10.58 18.42 12 20.1 12 22z"/>
                        <path fill="#4285F4" d="M12 6.5a2.5 2.5 0 1 1 0 5 2.5 2.5 0 0 1 0-5z"/>
                        <circle cx="12" cy="9" r="2.1" fill="#ffffff"/>
                    </svg>
                </a>
                <a id="chat-apple-map-btn" href="#" target="_blank" class="hidden w-8 h-8 rounded-full bg-white hover:bg-slate-100 border border-slate-200 items-center justify-center shadow-2xs" title="เปิดนำทาง Apple Maps">
                    <svg class="w-4 h-4 shrink-0 rounded-[4px]" viewBox="0 0 24 24" aria-hidden="true">
                        <rect width="24" height="24" rx="5.5" fill="#F1F5F9"/>
                        <path d="M0 15h24v9H0z" fill="#86EFAC" opacity="0.75"/>
                        <path d="M0 6h24v4H0z" fill="#E2E8F0"/>
                        <path d="M10 0h4v24h-4z" fill="#FDE047"/>
                        <circle cx="12" cy="12" r="6" fill="#0A84FF" stroke="#ffffff" stroke-width="1.5"/>
                        <path d="M12 8.2l2.6 6.2L12 13.1l-2.6 1.3z" fill="#ffffff"/>
                    </svg>
                </a>
            </div>
        </div>

        <!-- Delivery Order Thread Switcher -->
        <div id="thread-switcher" class="px-3 pb-2 flex items-center gap-1.5 overflow-x-auto hide-scrollbar"></div>

        <!-- Active Order Strip + Stepper (like Image 2) -->
        <div id="active-order-card" class="hidden px-3 py-2 bg-slate-50 border-t border-slate-100 space-y-1.5">
            <div class="flex items-center justify-between gap-2">
                <div class="flex items-center gap-1.5 min-w-0">
                    <span id="ao-queue" class="px-2 py-0.5 rounded-lg bg-slate-950 text-white text-[10.5px] font-black shrink-0">G01</span>
                    <div class="min-w-0">
                        <div id="ao-order-no" class="text-[10.5px] font-bold text-slate-900 truncate font-mono">-</div>
                        <div id="ao-meta" class="text-[9.5px] text-slate-500 truncate">-</div>
                    </div>
                </div>
                <span id="ao-pay-badge" class="px-2 py-0.5 rounded-full text-[9.5px] font-bold shrink-0">-</span>
            </div>
            <div id="ao-stepper" class="grid grid-cols-4 gap-1 text-[8.5px] font-bold text-center"></div>
        </div>
    </header>

    <!-- Chat Feed -->
    <main id="chat-feed" class="flex-1 overflow-y-auto p-3 space-y-2.5 hide-scrollbar">
        <div class="text-center py-8 text-xs text-slate-400">เลือกออเดอร์เดลิเวอรี่ด้านบนเพื่อเริ่มตอบแชท</div>
    </main>

    <!-- Rider Quick Replies -->
    <div class="px-3 py-1.5 bg-white border-t border-slate-200 flex items-center gap-1.5 overflow-x-auto hide-scrollbar shrink-0">
        <span class="text-[9.5px] font-bold text-slate-400 shrink-0">ส่งด่วน:</span>
        <button type="button" onclick="sendQuick('รับอาหารออกจากร้านแล้ว กำลังไปส่งครับ')" class="shrink-0 px-2.5 py-1 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-800 text-[10px] font-semibold cursor-pointer">กำลังไปส่งครับ</button>
        <button type="button" onclick="sendQuick('ใกล้ถึงจุดส่งแล้ว ประมาณ 5 นาที รบกวนรับสายด้วยนะครับ')" class="shrink-0 px-2.5 py-1 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-800 text-[10px] font-semibold cursor-pointer">ใกล้ถึง (~5 นาที)</button>
        <button type="button" onclick="sendQuick('ถึงหน้าบ้าน / จุดนัดพบเรียบร้อยแล้วครับ')" class="shrink-0 px-2.5 py-1 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-800 text-[10px] font-semibold cursor-pointer">ถึงจุดส่งแล้ว</button>
        <button type="button" onclick="sendQuick('วางออเดอร์ไว้จุดที่แจ้งเรียบร้อยแล้วครับ')" class="shrink-0 px-2.5 py-1 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-800 text-[10px] font-semibold cursor-pointer">วางหน้าประตูแล้ว</button>
        <button type="button" onclick="sendCodQuick()" class="shrink-0 px-2.5 py-1 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-800 text-[10px] font-semibold cursor-pointer">แจ้งยอด COD</button>
    </div>

    <!-- Composer Bar -->
    <footer class="p-2.5 bg-white border-t border-slate-200 flex items-center gap-1.5 shrink-0">
        <button type="button" onclick="openRiderMediaChooser()" class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-800 flex items-center justify-center shrink-0 cursor-pointer" title="ถ่ายรูป / อัดวีดีโอ / แนบไฟล์">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/><circle cx="12" cy="13" r="3"/></svg>
        </button>
        <button type="button" onclick="sendGpsPin()" class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-800 flex items-center justify-center shrink-0 cursor-pointer" title="ส่งพิกัด GPS ไรเดอร์">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><circle cx="12" cy="11" r="3"/></svg>
        </button>
        <input id="chat-input" type="text" placeholder="พิมพ์ข้อความในฐานะไรเดอร์..." onkeydown="if(event.key==='Enter') sendTextMessage()"
               class="flex-1 min-w-0 px-3 py-2 rounded-full bg-slate-100 border border-slate-200 text-xs focus:outline-none focus:bg-white focus:border-slate-900">
        <button type="button" onclick="sendTextMessage()" class="w-8 h-8 rounded-full bg-slate-950 hover:bg-slate-800 text-white flex items-center justify-center shrink-0 cursor-pointer" title="ส่งข้อความ">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M13 5l7 7-7 7"/></svg>
        </button>
    </footer>

    <x-chat-media-tools />

    <script>
        const CSRF = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const SC = @json($storeSlug);
        const URLS = {
            state: @json(route('rider.state', $scParam)),
            messages: @json(route('rider.chat.messages', $scParam)),
            send: @json(route('rider.chat.send', $scParam)),
        };
        let riderState = @json($riderBoot);
        let activeOrderNo = @json($initialOrderNo);
        let activeOrder = null;
        let lastThreadSig = '';
        let lastOrderCardSig = '';
        let renderedOrderNo = '';
        let renderedMsgIds = new Set();
        let msgPollInFlight = false;
        let statePollInFlight = false;

        function esc(s) {
            return String(s ?? '').replace(/[&<>"']/g, c => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[c]));
        }
        function fmt(n) {
            return Number(n || 0).toLocaleString('th-TH', { minimumFractionDigits: 0, maximumFractionDigits: 2 });
        }
        function renderThreads() {
            const list = (riderState.orders || []).filter(o => o.status !== 'cancelled');
            if (!activeOrderNo && list.length > 0) {
                activeOrderNo = list[0].order_no;
            }
            const sig = JSON.stringify({ activeOrderNo, list: list.map(o => [o.order_no, o.queue_number, o.customer_name, o.unread_chat]) });
            if (sig === lastThreadSig) return;
            lastThreadSig = sig;
            const sw = document.getElementById('thread-switcher');
            if (!list.length) {
                sw.innerHTML = `<span class="text-[10px] text-slate-400">ยังไม่มีออเดอร์เดลิเวอรี่</span>`;
                return;
            }
            sw.innerHTML = list.map(o => {
                const on = o.order_no === activeOrderNo;
                return `<button type="button" onclick="selectOrder('${esc(o.order_no)}')"
                    class="shrink-0 px-2.5 py-1 rounded-full text-[10px] font-bold flex items-center gap-1 cursor-pointer ${on ? 'bg-slate-950 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'}">
                    <span>${esc(o.queue_number || 'Q')}</span>
                    <span class="max-w-[70px] truncate font-normal">${esc(o.customer_name)}</span>
                    ${o.unread_chat > 0 ? `<span class="px-1 rounded-full bg-rose-600 text-white text-[8.5px]">${o.unread_chat}</span>` : ''}
                </button>`;
            }).join('');
        }
        function selectOrder(orderNo) {
            if (activeOrderNo === orderNo) return;
            activeOrderNo = orderNo;
            renderedOrderNo = '';
            renderedMsgIds = new Set();
            lastOrderCardSig = '';
            renderThreads();
            loadMessages(true);
        }
        function buildMsgBubbleHtml(m) {
            const isCust = m.sender === 'customer';
            const isRider = m.sender_role === 'rider';
            const img = m.image_url ? ChatMedia.renderInline(m.image_url, m.meta_payload, esc, !isCust) : '';
            const mapLink = m.meta_payload?.map_url
                ? `<a href="${esc(m.meta_payload.map_url)}" target="_blank" class="mt-1.5 inline-flex items-center gap-1 px-2 py-1 rounded-lg bg-white/15 underline text-[10px] font-bold">เปิดดูพิกัดบน Google Maps</a>`
                : '';
            if (isCust) {
                return `<div data-msg-id="${esc(m.id)}" class="flex flex-col items-start max-w-[85%]">
                    <div class="bg-white border border-slate-200 text-slate-900 rounded-2xl rounded-tl-xs px-3 py-2 text-[11.5px] leading-relaxed shadow-2xs">
                        <div class="text-[9.5px] font-bold text-slate-500 mb-0.5">${esc(activeOrder?.customer_name || 'ลูกค้า')}</div>
                        <div class="whitespace-pre-line">${esc(m.message || '')}</div>
                        ${img}
                        <div class="text-[9px] text-slate-400 text-right mt-1 font-mono">${esc(m.time)}</div>
                    </div>
                </div>`;
            }
            if (isRider) {
                return `<div data-msg-id="${esc(m.id)}" class="flex flex-col items-end ml-auto max-w-[85%]">
                    <div class="bg-slate-950 text-white rounded-2xl rounded-tr-xs px-3 py-2 text-[11.5px] leading-relaxed shadow-2xs">
                        <div class="text-[9.5px] font-bold text-emerald-400 mb-0.5">ไรเดอร์ · ${esc((m.sender_name || 'กำลังส่ง').replace(/\s*\(ไรเดอร์\)\s*$/, ''))}</div>
                        <div class="whitespace-pre-line">${esc(m.message || '')}</div>
                        ${img}${mapLink}
                        <div class="text-[9px] text-slate-400 text-right mt-1 font-mono">${esc(m.time)}</div>
                    </div>
                </div>`;
            }
            return `<div data-msg-id="${esc(m.id)}" class="flex flex-col items-end ml-auto max-w-[85%]">
                <div class="bg-slate-700 text-white rounded-2xl rounded-tr-xs px-3 py-2 text-[11.5px] leading-relaxed">
                    <div class="text-[9.5px] font-bold text-slate-200 mb-0.5">ร้านค้า</div>
                    <div class="whitespace-pre-line">${esc(m.message || '')}</div>
                    ${img}
                    <div class="text-[9px] text-slate-300 text-right mt-1 font-mono">${esc(m.time)}</div>
                </div>
            </div>`;
        }
        async function loadMessages(forceScroll = false) {
            if (!activeOrderNo || msgPollInFlight) return;
            msgPollInFlight = true;
            try {
                const targetOrderNo = activeOrderNo;
                const sep = URLS.messages.includes('?') ? '&' : '?';
                const res = await fetch(`${URLS.messages}${sep}order_no=${encodeURIComponent(targetOrderNo)}`, { headers: { 'Accept': 'application/json' } });
                const json = await res.json();
                if (!json.success || targetOrderNo !== activeOrderNo) return;
                activeOrder = json.order;

                if (activeOrder) {
                    const cardSig = JSON.stringify([activeOrder.order_no, activeOrder.rider_status, activeOrder.is_cod, activeOrder.total_amount, activeOrder.items_count, activeOrder.delivery_lat, activeOrder.delivery_lng]);
                    if (cardSig !== lastOrderCardSig) {
                        lastOrderCardSig = cardSig;
                        document.getElementById('active-order-card').classList.remove('hidden');
                        document.getElementById('ao-queue').textContent = activeOrder.queue_number || 'Q';
                        document.getElementById('ao-order-no').textContent = activeOrder.order_no;
                        document.getElementById('ao-meta').textContent = `${activeOrder.customer_name} · ${activeOrder.items_count} ชิ้น · ฿${fmt(activeOrder.total_amount)}`;
                        const badge = document.getElementById('ao-pay-badge');
                        if (activeOrder.is_cod) {
                            badge.className = 'px-2 py-0.5 rounded-full text-[9.5px] font-bold bg-rose-50 text-rose-700 border border-rose-200 shrink-0';
                            badge.textContent = `COD ฿${fmt(activeOrder.total_amount)}`;
                        } else {
                            badge.className = 'px-2 py-0.5 rounded-full text-[9.5px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 shrink-0';
                            badge.textContent = 'โอนแล้ว';
                        }
                        const stepMap = { waiting: 1, assigned: 2, picked_up: 3, arrived: 4, delivered: 5 };
                        const s = stepMap[activeOrder.rider_status] || 1;
                        document.getElementById('ao-stepper').innerHTML = ['รอรับ','รับของ','ถึงจุดส่ง','เสร็จแล้ว'].map((lbl, idx) => {
                            const cls = s > idx + 1 ? 'bg-slate-950 text-white' : (s === idx + 1 ? 'bg-slate-200 text-slate-950' : 'bg-white text-slate-400 border border-slate-200');
                            return `<div class="py-0.5 rounded-md ${cls}">${lbl}</div>`;
                        }).join('');

                        const callBtn = document.getElementById('chat-call-btn');
                        if (activeOrder.customer_phone) {
                            callBtn.href = 'tel:' + activeOrder.customer_phone.replace(/[^0-9+]/g, '');
                            callBtn.classList.remove('hidden'); callBtn.classList.add('flex');
                        } else {
                            callBtn.classList.add('hidden');
                        }
                        const sLat = Number(json.store?.lat || activeOrder.store_lat || 6.5986936);
                        const sLng = Number(json.store?.lng || activeOrder.store_lng || 101.3435207);
                        const mapBtn = document.getElementById('chat-map-btn');
                        mapBtn.href = (activeOrder.delivery_lat && activeOrder.delivery_lng)
                            ? `https://www.google.com/maps/dir/?api=1&origin=${sLat},${sLng}&destination=${activeOrder.delivery_lat},${activeOrder.delivery_lng}`
                            : `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(activeOrder.address || '')}`;
                        mapBtn.classList.remove('hidden'); mapBtn.classList.add('flex');
                        const appleBtn = document.getElementById('chat-apple-map-btn');
                        if (appleBtn) {
                            appleBtn.href = (activeOrder.delivery_lat && activeOrder.delivery_lng)
                                ? `https://maps.apple.com/?saddr=${sLat},${sLng}&daddr=${activeOrder.delivery_lat},${activeOrder.delivery_lng}&dirflg=d`
                                : `https://maps.apple.com/?q=${encodeURIComponent(activeOrder.address || '')}`;
                            appleBtn.classList.remove('hidden'); appleBtn.classList.add('flex');
                        }
                    }
                }

                const feed = document.getElementById('chat-feed');
                const nearBottom = (feed.scrollHeight - feed.scrollTop - feed.clientHeight) < 80;
                const msgs = json.messages || [];

                if (renderedOrderNo !== targetOrderNo) {
                    renderedOrderNo = targetOrderNo;
                    renderedMsgIds = new Set();
                    if (!msgs.length) {
                        feed.innerHTML = `<div class="text-center py-8 text-[11px] text-slate-400">ยังไม่มีข้อความในออเดอร์นี้</div>`;
                        return;
                    }
                    feed.innerHTML = msgs.map(m => {
                        renderedMsgIds.add(String(m.id));
                        return buildMsgBubbleHtml(m);
                    }).join('');
                    feed.scrollTop = feed.scrollHeight;
                    return;
                }

                // Silent incremental append only for new messages (zero blink / image reload!)
                let added = false;
                msgs.forEach(m => {
                    const idKey = String(m.id);
                    if (!renderedMsgIds.has(idKey)) {
                        if (renderedMsgIds.size === 0) feed.innerHTML = '';
                        renderedMsgIds.add(idKey);
                        feed.insertAdjacentHTML('beforeend', buildMsgBubbleHtml(m));
                        added = true;
                    }
                });
                if (added && (nearBottom || forceScroll)) {
                    feed.scrollTop = feed.scrollHeight;
                }
            } finally {
                msgPollInFlight = false;
            }
        }

        async function sendPayload(body) {
            if (!activeOrderNo) return;
            const res = await fetch(URLS.send, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
                body: JSON.stringify({ order_no: activeOrderNo, ...body }),
            });
            const json = await res.json();
            if (json.success && json.message) {
                const feed = document.getElementById('chat-feed');
                const idKey = String(json.message.id);
                if (!renderedMsgIds.has(idKey)) {
                    if (renderedMsgIds.size === 0) feed.innerHTML = '';
                    renderedMsgIds.add(idKey);
                    feed.insertAdjacentHTML('beforeend', buildMsgBubbleHtml(json.message));
                    feed.scrollTop = feed.scrollHeight;
                }
                try { window.parent?.postMessage({ type: 'rider_state_updated', silent: true }, '*'); } catch (e) {}
            }
        }
        function sendTextMessage() {
            const inp = document.getElementById('chat-input');
            const text = inp.value.trim();
            if (!text) return;
            inp.value = '';
            sendPayload({ message: text });
        }
        function sendQuick(text) { sendPayload({ message: text }); }
        function sendCodQuick() {
            if (!activeOrder) return;
            sendPayload({ message: `ยอดเก็บเงินปลายทางออเดอร์คิว ${activeOrder.queue_number} จำนวน ฿${fmt(activeOrder.total_amount)} บาท รบกวนเตรียมเงินสดพอดีหรือสแกนจ่ายได้ครับ` });
        }
        function openRiderMediaChooser() {
            if (!activeOrderNo) {
                alert('กรุณาเลือกออเดอร์ก่อนส่งรูปหรือวีดีโอ');
                return;
            }
            ChatMedia.openChooser(async (picked) => {
                if (picked.type === 'video') {
                    ChatMedia.showProgress(`กำลังส่งวีดีโอ (${picked.sizeKb} KB)...`);
                    try {
                        const fd = new FormData();
                        fd.append('order_no', activeOrderNo);
                        fd.append('message', 'คลิปวีดีโออัปเดตการจัดส่งครับ');
                        fd.append('media_type', 'video');
                        fd.append('media_file', picked.file);
                        const res = await fetch(URLS.send, {
                            method: 'POST',
                            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
                            body: fd,
                        });
                        const json = await res.json();
                        if (json.success && json.message) {
                            const feed = document.getElementById('chat-feed');
                            const idKey = String(json.message.id);
                            if (!renderedMsgIds.has(idKey)) {
                                if (renderedMsgIds.size === 0) feed.innerHTML = '';
                                renderedMsgIds.add(idKey);
                                feed.insertAdjacentHTML('beforeend', buildMsgBubbleHtml(json.message));
                                feed.scrollTop = feed.scrollHeight;
                            }
                            try { window.parent?.postMessage({ type: 'rider_state_updated', silent: true }, '*'); } catch (e) {}
                        } else {
                            alert(json.message || 'ส่งคลิปไม่สำเร็จ');
                        }
                    } catch (e) {
                        alert('ส่งคลิปวีดีโอไม่สำเร็จ กรุณาลองใหม่');
                    } finally {
                        ChatMedia.showProgress('');
                    }
                } else if (picked.type === 'image') {
                    ChatMedia.showProgress(`กำลังส่งรูป (${picked.sizeKb} KB)...`);
                    try {
                        await sendPayload({
                            message: 'รูปอัปเดตการจัดส่งครับ',
                            media_type: 'image',
                            image_base64: picked.dataUrl,
                        });
                    } finally {
                        ChatMedia.showProgress('');
                    }
                }
            });
        }
        function sendPhotoMessage(input) {
            openRiderMediaChooser();
            if (input) input.value = '';
        }
        function sendGpsPin() {
            navigator.geolocation?.getCurrentPosition(pos => {
                sendPayload({ lat: pos.coords.latitude, lng: pos.coords.longitude, message: 'อัปเดตตำแหน่งปัจจุบันของไรเดอร์ครับ' });
            }, () => alert('ไม่สามารถอ่านพิกัด GPS ได้'));
        }
        async function refreshState() {
            if (statePollInFlight) return;
            statePollInFlight = true;
            try {
                const res = await fetch(URLS.state, { headers: { 'Accept': 'application/json' } });
                const json = await res.json();
                if (json.success) {
                    riderState = json;
                    renderThreads();
                    if (activeOrderNo) loadMessages(false);
                }
            } catch (e) {} finally {
                statePollInFlight = false;
            }
        }
        window.addEventListener('message', (ev) => {
            if (ev?.data?.type === 'rider_open_chat' && ev.data.order_no) {
                activeOrderNo = ev.data.order_no;
                renderedOrderNo = '';
                renderedMsgIds = new Set();
                lastOrderCardSig = '';
                renderThreads();
                loadMessages(true);
            } else if (ev?.data?.type === 'rider_state_updated') {
                if (ev.data.state && typeof ev.data.state === 'object') {
                    riderState = ev.data.state;
                    renderThreads();
                    if (activeOrderNo) loadMessages(false);
                } else {
                    refreshState();
                }
            }
        });

        renderThreads();
        if (activeOrderNo) loadMessages(true);
        setInterval(() => { if (activeOrderNo) loadMessages(false); }, 5000);
    </script>
</body>
</html>
