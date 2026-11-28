<!DOCTYPE html>
<html lang="th" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>ศูนย์รวมตอบแชททุกแพลตฟอร์ม (Omnichannel) - หม่าล่าสตรีท</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('fonts/mala-street-font.css') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-screen bg-[#F1F5F9] text-slate-900 flex flex-col overflow-hidden selection:bg-[#E50914] selection:text-white">

    <!-- TOP BAR -->
    <header class="bg-slate-950 text-white px-4 sm:px-6 py-3 border-b border-slate-800 flex items-center justify-between gap-3 shrink-0">
        <div class="flex items-center gap-3 min-w-0">
            <a href="{{ route('pos.kitchen') }}" class="px-3 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-xs font-bold inline-flex items-center gap-1.5 shrink-0">
                <span>← จอครัว KDS</span>
            </a>
            <div class="min-w-0">
                <h1 class="text-sm sm:text-base font-black tracking-tight truncate">ศูนย์รวมตอบแชททุกแพลตฟอร์ม (Omnichannel Inbox)</h1>
                <p class="text-[11px] text-slate-400 truncate">ตอบลูกค้าจาก เว็บ, LINE OA, Facebook, Instagram (ไอจี), TikTok, GrabFood, ShopeeFood, LINE MAN ในหน้าเดียว</p>
            </div>
        </div>

        <div class="flex items-center gap-2 shrink-0">
            <button type="button" onclick="openSimModal()"
                class="px-3 py-1.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-extrabold cursor-pointer transition-colors whitespace-nowrap">
                🧪 ทดสอบรับแชทโซเชียล / Delivery
            </button>
            <button type="button" onclick="toggleGlobalAiSwitch()" id="omni-ai-switch-btn"
                class="px-3 py-1.5 rounded-xl text-xs font-extrabold border cursor-pointer transition-colors {{ ($aiAutoReplyEnabled ?? true) ? 'bg-emerald-600 text-white border-emerald-500' : 'bg-slate-800 text-slate-300 border-slate-700' }}">
                <span id="omni-ai-switch-label">{{ ($aiAutoReplyEnabled ?? true) ? '🤖 AI ตอบอัตโนมัติ: เปิด' : '🤖 AI ตอบอัตโนมัติ: ปิด' }}</span>
            </button>
        </div>
    </header>

    <!-- 3-COLUMN WORKSPACE -->
    <div class="flex-1 min-h-0 flex overflow-hidden">

        <!-- COLUMN 1: PLATFORMS FILTER & CONVERSATION LIST -->
        <aside class="w-full md:w-[340px] lg:w-[360px] bg-white border-r border-slate-200 flex flex-col min-h-0 shrink-0">
            <!-- Platform Tabs -->
            <div class="p-3 border-b border-slate-200 space-y-2.5 bg-slate-50/70">
                <div class="flex items-center gap-1.5 overflow-x-auto pb-1" id="omni-platform-tabs">
                    @php
                        $platTabs = [
                            ['key' => 'all', 'label' => 'รวมทั้งหมด'],
                            ['key' => 'web', 'label' => '🌐 เว็บ'],
                            ['key' => 'line', 'label' => '💬 LINE'],
                            ['key' => 'facebook', 'label' => '📘 FB'],
                            ['key' => 'instagram', 'label' => '📸 ไอจี'],
                            ['key' => 'tiktok', 'label' => '🎵 TikTok'],
                            ['key' => 'delivery', 'label' => '🛵 Delivery'],
                        ];
                    @endphp
                    @foreach($platTabs as $pt)
                        @php $cnt = $channelCounts[$pt['key']] ?? 0; $unr = $channelUnread[$pt['key']] ?? 0; @endphp
                        <button type="button" data-plat="{{ $pt['key'] }}" onclick="selectOmniPlatformTab('{{ $pt['key'] }}')"
                            class="omni-plat-tab shrink-0 px-2.5 py-1.5 rounded-xl text-[11px] font-bold border transition-all cursor-pointer inline-flex items-center gap-1 whitespace-nowrap {{ ($selectedChannel ?? 'all') === $pt['key'] ? 'bg-[#E50914] text-white border-[#E50914] shadow-xs' : 'bg-white text-slate-700 border-slate-200 hover:bg-rose-50' }}">
                            <span>{{ $pt['label'] }}</span>
                            <span class="px-1.5 py-0.2 rounded-full text-[10px] {{ ($selectedChannel ?? 'all') === $pt['key'] ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600' }}">{{ $cnt }}</span>
                            @if($unr > 0)
                                <span class="w-2 h-2 rounded-full bg-amber-400"></span>
                            @endif
                        </button>
                    @endforeach
                </div>

                <input type="text" id="omni-search-input" oninput="filterOmniThreads()"
                    placeholder="🔍 ค้นหาชื่อลูกค้า, คิว, แพลตฟอร์ม, หรือเลขออเดอร์..."
                    class="w-full px-3 py-2 rounded-xl bg-white border border-slate-200 text-xs focus:outline-none focus:border-[#E50914]">
            </div>

            <!-- Threads List -->
            <div id="omni-threads-list" class="flex-1 overflow-y-auto divide-y divide-slate-100">
                @forelse($threads as $th)
                    @php
                        $cMeta = $th['channel_meta'];
                        $isSelected = ($activeThread['thread_key'] ?? '') === $th['thread_key'];
                    @endphp
                    <button type="button"
                        onclick="loadOmniThread('{{ $th['thread_key'] }}')"
                        data-thread-key="{{ $th['thread_key'] }}"
                        data-channel="{{ $th['channel'] }}"
                        data-search="{{ mb_strtolower(($th['customer_name'] ?? '') . ' ' . ($th['queue_number'] ?? '') . ' ' . ($th['external_order_id'] ?? '') . ' ' . ($cMeta['label'] ?? '') . ' ' . ($th['last_message'] ?? ''), 'UTF-8') }}"
                        class="omni-thread-row w-full text-left p-3.5 hover:bg-slate-50 transition-all flex items-start gap-3 cursor-pointer {{ $isSelected ? 'bg-rose-50/70 border-l-4 border-l-[#E50914]' : '' }}">
                        <div class="relative shrink-0">
                            <div class="w-11 h-11 rounded-2xl {{ $cMeta['badge_cls'] }} flex items-center justify-center font-black text-base shadow-xs">
                                {{ $cMeta['emoji'] }}
                            </div>
                            @if(($th['unread_count'] ?? 0) > 0)
                                <span class="absolute -top-1 -right-1 px-1.5 py-0.2 rounded-full bg-[#E50914] text-white text-[10px] font-black shadow-xs">{{ $th['unread_count'] }}</span>
                            @endif
                        </div>

                        <div class="flex-1 min-w-0">
                            <div class="flex items-center justify-between gap-1.5">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold border {{ $cMeta['pill_cls'] }} shrink-0">
                                    มาจาก {{ $cMeta['label'] }}
                                </span>
                                <span class="text-[10px] text-slate-400 font-mono shrink-0">{{ $th['time_hm'] }}</span>
                            </div>

                            <div class="flex items-center gap-1.5 mt-1">
                                @if(!empty($th['queue_number']))
                                    <span class="px-1.5 py-0.5 rounded bg-slate-900 text-white text-[10px] font-black shrink-0">คิว {{ $th['queue_number'] }}</span>
                                @endif
                                @if(!empty($th['external_order_id']))
                                    <span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-900 text-[10px] font-bold shrink-0">#{{ $th['external_order_id'] }}</span>
                                @endif
                                <span class="text-[13px] font-extrabold text-slate-900 truncate">{{ $th['customer_name'] }}</span>
                            </div>

                            <p class="text-[11.5px] text-slate-500 truncate mt-0.5">
                                @if(($th['last_message_sender'] ?? '') === 'shop')
                                    <span class="text-[#E50914] font-bold">คุณ: </span>
                                @endif
                                <span>{{ $th['last_message'] }}</span>
                            </p>
                        </div>
                    </button>
                @empty
                    <div class="p-10 text-center text-xs text-slate-400">ยังไม่มีแชทเข้ามา กดปุ่ม "🧪 ทดสอบรับแชทโซเชียล" ด้านบนเพื่อทดลองได้ทันที</div>
                @endforelse
            </div>
        </aside>

        <!-- COLUMN 2: CONVERSATION STREAM & COMPOSER -->
        <main class="flex-1 flex flex-col bg-[#F8FAFC] min-w-0">
            @php $actMeta = $activeThread ? $activeThread['channel_meta'] : \App\Models\SocialConversation::getChannelMeta('web'); @endphp
            <!-- Active Thread Banner Header -->
            <div class="bg-white px-5 py-3 border-b border-slate-200 flex items-center justify-between gap-3 shrink-0">
                <div class="flex items-center gap-3 min-w-0">
                    <span id="omni-active-source-badge" class="px-3 py-1 rounded-full text-xs font-extrabold {{ $actMeta['badge_cls'] }} shadow-xs shrink-0">
                        {{ $actMeta['emoji'] }} มาจาก: {{ $actMeta['label'] }}
                    </span>
                    <div class="min-w-0">
                        <h2 id="omni-active-customer-name" class="text-sm font-black text-slate-900 truncate">
                            {{ $activeThread['customer_name'] ?? 'เลือกห้องสนทนา' }}
                        </h2>
                        <div id="omni-active-sub" class="text-[11px] text-slate-500 font-mono truncate">
                            {{ $activeThread['order_no'] ?? $activeThread['thread_key'] ?? '' }}
                        </div>
                    </div>
                </div>
                <div id="omni-dispatch-status" class="text-[11px] font-semibold text-slate-500 hidden sm:block"></div>
            </div>

            <!-- Messages Stream -->
            <div id="omni-messages-stream" class="flex-1 overflow-y-auto p-5 space-y-3">
                @foreach($messages as $msg)
                    @if($msg->sender === 'shop')
                        <div class="flex justify-end">
                            <div class="max-w-[75%] bg-[#D90012] text-white rounded-2xl rounded-tr-xs px-4 py-2.5 shadow-xs text-xs leading-relaxed">
                                <div class="text-[10px] text-rose-200 font-bold mb-0.5">ร้านหม่าล่าสตรีท (แอดมิน / AI)</div>
                                <div class="whitespace-pre-line">{{ $msg->message }}</div>
                                @if($msg->image_url)
                                    <img src="{{ $msg->image_url }}" alt="img" class="mt-2 rounded-xl max-h-48 object-cover">
                                @endif
                            </div>
                        </div>
                    @else
                        <div class="flex justify-start">
                            <div class="max-w-[75%] bg-white border border-slate-200 text-slate-800 rounded-2xl rounded-tl-xs px-4 py-2.5 shadow-2xs text-xs leading-relaxed">
                                <div class="text-[10px] font-extrabold text-slate-500 mb-0.5">{{ $msg->customer_name ?: 'ลูกค้า' }}</div>
                                <div class="whitespace-pre-line">{{ $msg->message }}</div>
                                @if($msg->image_url)
                                    <img src="{{ $msg->image_url }}" alt="img" class="mt-2 rounded-xl max-h-48 object-cover">
                                @endif
                            </div>
                        </div>
                    @endif
                @endforeach
            </div>

            <!-- Bottom Reply Bar -->
            <div class="bg-white border-t border-slate-200 p-3.5 space-y-2.5 shrink-0">
                <div class="flex items-center gap-1.5 overflow-x-auto pb-0.5">
                    <button type="button" onclick="suggestAiDraftForActive()" id="btn-omni-ai-draft"
                        class="shrink-0 px-3 py-1 rounded-full bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 text-[11px] font-extrabold cursor-pointer">
                        ✨ ให้ AI ช่วยร่างคำตอบ
                    </button>
                    <button type="button" onclick="fillReplyPreset('สวัสดีครับ ทางร้านกำลังย่างให้ใหม่อยู่นะครับ 🔥')"
                        class="shrink-0 px-2.5 py-1 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-700 text-[11px] font-semibold cursor-pointer">
                        🔥 กำลังย่างให้ครับ
                    </button>
                    <button type="button" onclick="fillReplyPreset('ทำเสร็จพร้อมรับ / รอไรเดอร์มารับแล้วครับ ✅')"
                        class="shrink-0 px-2.5 py-1 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-700 text-[11px] font-semibold cursor-pointer">
                        ✅ เสร็จพร้อมรับแล้ว
                    </button>
                </div>

                <form onsubmit="submitOmniReply(event)" class="flex items-center gap-2">
                    <input type="text" id="omni-reply-input" placeholder="พิมพ์ข้อความตอบกลับไปยังลูกค้า..."
                        class="flex-1 px-4 py-2.5 rounded-2xl bg-slate-100 focus:bg-white border border-slate-200 text-xs font-medium focus:outline-none focus:border-[#E50914]">
                    <button type="submit" id="btn-omni-send"
                        class="px-5 py-2.5 rounded-2xl bg-[#E50914] hover:bg-[#C8102E] text-white text-xs font-extrabold shadow-sm cursor-pointer">
                        ส่งข้อความ
                    </button>
                </form>
            </div>
        </main>

        <!-- COLUMN 3: ORDER CONTEXT & CREATE KDS ORDER FROM SOCIAL CHAT -->
        <aside class="hidden lg:flex w-[320px] bg-white border-l border-slate-200 flex-col p-4 space-y-4 overflow-y-auto shrink-0">
            <div>
                <h3 class="text-xs font-black text-slate-900 uppercase tracking-wide mb-2">ข้อมูลแหล่งที่มา & ออเดอร์</h3>
                <div id="omni-order-card" class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200 text-xs space-y-2">
                    @if($activeOrder)
                        <div class="flex items-center justify-between">
                            <span class="px-2 py-0.5 rounded bg-slate-900 text-white font-black">คิว {{ $activeOrder->queue_number }}</span>
                            <span class="font-bold text-[#E50914]">฿{{ number_format($activeOrder->total_amount, 2) }}</span>
                        </div>
                        <div class="text-[11px] text-slate-600">สถานะ: <strong>{{ $activeOrder->status }}</strong></div>
                        <div class="space-y-1 pt-1 border-t border-slate-200">
                            @foreach($activeOrder->items as $it)
                                <div class="flex justify-between"><span>{{ $it->product_name }}</span><span class="font-bold">x{{ $it->quantity_sticks }}</span></div>
                            @endforeach
                        </div>
                    @else
                        <div class="text-slate-500">แชทนี้ยังไม่ได้ผูกออเดอร์ สามารถเปิดบิลส่งเข้าจอครัวจากด้านล่างได้เลย</div>
                    @endif
                </div>
            </div>

            <!-- Quick Create KDS Order directly from this Social Chat -->
            <div class="border-t border-slate-100 pt-3 space-y-2.5">
                <h3 class="text-xs font-black text-slate-900">+ เปิดบิลจากแชทนี้เข้าจอครัว</h3>
                <div class="flex flex-wrap gap-1 max-h-36 overflow-y-auto">
                    @foreach(($activeProducts ?? collect()) as $prod)
                        <button type="button" onclick="addChatOrderItem({{ $prod->id }}, '{{ addslashes($prod->name) }}', {{ (float) $prod->price_per_stick }})"
                            class="px-2 py-1 rounded-lg bg-slate-100 hover:bg-rose-50 hover:text-[#E50914] border border-slate-200 text-[10.5px] font-bold cursor-pointer">
                            + {{ $prod->name }}
                        </button>
                    @endforeach
                </div>
                <div id="omni-chat-cart" class="space-y-1.5 text-xs"></div>
                <button type="button" onclick="submitCreateOrderFromChat()"
                    class="w-full py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-extrabold cursor-pointer">
                    🍢 ส่งออเดอร์เข้าจอครัว KDS
                </button>
            </div>
        </aside>
    </div>

    <!-- SIMULATOR MODAL FOR TESTING MULTI-PLATFORM CHATS -->
    <div id="omni-sim-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/60 p-4"
         onclick="if(event.target === this) closeSimModal()">
        <div class="bg-white rounded-3xl max-w-md w-full p-5 shadow-2xl space-y-3 text-xs">
            <div class="flex items-center justify-between">
                <h3 class="text-sm font-black">🧪 ทดสอบรับข้อความเข้าจากแพลตฟอร์มต่างๆ</h3>
                <button type="button" onclick="closeSimModal()" class="text-slate-400 font-bold cursor-pointer">✕</button>
            </div>
            <div>
                <label class="font-bold text-slate-700 block mb-1">เลือกแพลตฟอร์มที่มา</label>
                <select id="sim-channel" class="w-full px-3 py-2 rounded-xl border border-slate-200 font-bold">
                    <option value="instagram">📸 Instagram (ไอจี)</option>
                    <option value="shopeefood">🟠 ShopeeFood</option>
                    <option value="grabfood">🟢 GrabFood</option>
                    <option value="lineman">🟩 LINE MAN</option>
                    <option value="line">💬 LINE OA</option>
                    <option value="facebook">📘 Facebook Page</option>
                    <option value="tiktok">🎵 TikTok DM</option>
                </select>
            </div>
            <div>
                <label class="font-bold text-slate-700 block mb-1">ชื่อลูกค้า / ผู้ทัก</label>
                <input type="text" id="sim-name" value="คุณพลอย (IG)" class="w-full px-3 py-2 rounded-xl border border-slate-200 font-semibold">
            </div>
            <div>
                <label class="font-bold text-slate-700 block mb-1">เลขออเดอร์ (ถ้ามี เช่น SF-8821)</label>
                <input type="text" id="sim-ext-id" placeholder="SF-8821 (ไม่บังคับ)" class="w-full px-3 py-2 rounded-xl border border-slate-200 font-mono">
            </div>
            <div>
                <label class="font-bold text-slate-700 block mb-1">ข้อความจากลูกค้า</label>
                <textarea id="sim-message" rows="2" class="w-full px-3 py-2 rounded-xl border border-slate-200">สอบถามครับ ร้านเปิดกี่โมง และมีหมูสามชั้นเหลือไหมครับ</textarea>
            </div>
            <div class="flex justify-end gap-2 pt-1">
                <button type="button" onclick="closeSimModal()" class="px-4 py-2 rounded-xl bg-slate-100 font-bold cursor-pointer">ยกเลิก</button>
                <button type="button" onclick="submitSimulatedChat()" class="px-4 py-2 rounded-xl bg-[#E50914] text-white font-bold cursor-pointer">ส่งจำลองข้อความเข้า</button>
            </div>
        </div>
    </div>

    <script>
        const OMNI_CSRF = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        let currentOmniThreadKey = @json($activeThread['thread_key'] ?? '');
        let currentOmniChannel = @json($activeThread['channel'] ?? 'web');
        let currentOmniOrderNo = @json($activeThread['order_no'] ?? '');
        let currentOmniTabFilter = @json($selectedChannel ?? 'all');
        let chatOrderCart = [];

        function selectOmniPlatformTab(key) {
            currentOmniTabFilter = key || 'all';
            document.querySelectorAll('.omni-plat-tab').forEach((btn) => {
                const act = btn.dataset.plat === currentOmniTabFilter;
                btn.className = act
                    ? 'omni-plat-tab shrink-0 px-2.5 py-1.5 rounded-xl text-[11px] font-bold border transition-all cursor-pointer inline-flex items-center gap-1 whitespace-nowrap bg-[#E50914] text-white border-[#E50914] shadow-xs'
                    : 'omni-plat-tab shrink-0 px-2.5 py-1.5 rounded-xl text-[11px] font-bold border transition-all cursor-pointer inline-flex items-center gap-1 whitespace-nowrap bg-white text-slate-700 border-slate-200 hover:bg-rose-50';
            });
            filterOmniThreads();
        }

        function filterOmniThreads() {
            const q = (document.getElementById('omni-search-input')?.value || '').trim().toLowerCase();
            document.querySelectorAll('.omni-thread-row').forEach((row) => {
                const ch = row.dataset.channel || 'web';
                const hay = row.dataset.search || '';
                const matchPlat = currentOmniTabFilter === 'all'
                    || (currentOmniTabFilter === 'delivery' ? ['grabfood', 'shopeefood', 'lineman'].includes(ch) : ch === currentOmniTabFilter);
                const matchQ = !q || hay.includes(q);
                row.classList.toggle('hidden', !(matchPlat && matchQ));
            });
        }

        async function loadOmniThread(threadKey) {
            currentOmniThreadKey = threadKey;
            try {
                const res = await fetch(`{{ route('pos.omnichannel.messages') }}?thread_key=${encodeURIComponent(threadKey)}`, {
                    headers: { 'Accept': 'application/json' }
                });
                const data = await res.json();
                if (!data.success) return;

                currentOmniChannel = data.channel || 'web';
                currentOmniOrderNo = data.order?.order_no || '';
                const badgeEl = document.getElementById('omni-active-source-badge');
                if (badgeEl && data.channel_meta) {
                    badgeEl.className = `px-3 py-1 rounded-full text-xs font-extrabold ${data.channel_meta.badge_cls} shadow-xs shrink-0`;
                    badgeEl.textContent = `${data.channel_meta.emoji} มาจาก: ${data.channel_meta.label}`;
                }

                const stream = document.getElementById('omni-messages-stream');
                if (stream) {
                    stream.innerHTML = (data.messages || []).map((m) => {
                        if (m.sender === 'shop') {
                            return `<div class="flex justify-end"><div class="max-w-[75%] bg-[#D90012] text-white rounded-2xl rounded-tr-xs px-4 py-2.5 shadow-xs text-xs"><div class="text-[10px] text-rose-200 font-bold mb-0.5">ร้านหม่าล่าสตรีท</div><div class="whitespace-pre-line">${escHtml(m.message || '')}</div></div></div>`;
                        }
                        return `<div class="flex justify-start"><div class="max-w-[75%] bg-white border border-slate-200 text-slate-800 rounded-2xl rounded-tl-xs px-4 py-2.5 shadow-2xs text-xs"><div class="text-[10px] font-extrabold text-slate-500 mb-0.5">${escHtml(m.customer_name || 'ลูกค้า')}</div><div class="whitespace-pre-line">${escHtml(m.message || '')}</div></div></div>`;
                    }).join('');
                    stream.scrollTop = stream.scrollHeight;
                }

                document.querySelectorAll('.omni-thread-row').forEach((r) => {
                    const isSel = r.dataset.threadKey === threadKey;
                    r.classList.toggle('bg-rose-50/70', isSel);
                    r.classList.toggle('border-l-4', isSel);
                    r.classList.toggle('border-l-[#E50914]', isSel);
                    if (isSel) {
                        const rowName = r.querySelector('.text-slate-900.truncate')?.textContent || 'ลูกค้า';
                        const nameEl = document.getElementById('omni-active-customer-name');
                        const subEl = document.getElementById('omni-active-sub');
                        if (nameEl) nameEl.textContent = rowName;
                        if (subEl) subEl.textContent = currentOmniOrderNo || threadKey;
                    }
                });
            } catch (e) {}
        }

        function fillReplyPreset(text) {
            const inp = document.getElementById('omni-reply-input');
            if (inp) { inp.value = text; inp.focus(); }
        }

        async function suggestAiDraftForActive() {
            const btn = document.getElementById('btn-omni-ai-draft');
            if (btn) { btn.disabled = true; btn.textContent = '⏳ กำลังคิดคำตอบ...'; }
            try {
                const res = await fetch("{{ route('pos.omnichannel.ai_suggest') }}", {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': OMNI_CSRF, 'Accept': 'application/json' },
                    body: JSON.stringify({ thread_key: currentOmniThreadKey, order_no: currentOmniOrderNo }),
                });
                const data = await res.json();
                if (data.success && data.suggestion) {
                    fillReplyPreset(data.suggestion);
                }
            } finally {
                if (btn) { btn.disabled = false; btn.textContent = '✨ ให้ AI ช่วยร่างคำตอบ'; }
            }
        }

        async function submitOmniReply(e) {
            e.preventDefault();
            const inp = document.getElementById('omni-reply-input');
            const text = (inp?.value || '').trim();
            if (!text || !currentOmniThreadKey) return;
            inp.value = '';

            const res = await fetch("{{ route('pos.omnichannel.send') }}", {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': OMNI_CSRF, 'Accept': 'application/json' },
                body: JSON.stringify({
                    thread_key: currentOmniThreadKey,
                    order_no: currentOmniOrderNo,
                    channel: currentOmniChannel,
                    message: text,
                }),
            });
            const data = await res.json();
            if (data.success) {
                const stEl = document.getElementById('omni-dispatch-status');
                if (stEl && data.dispatch) {
                    stEl.textContent = data.dispatch.dispatched
                        ? `ส่งออกไปที่ ${currentOmniChannel.toUpperCase()} สำเร็จ ✓`
                        : 'บันทึกข้อความในระบบเรียบร้อย';
                }
                await loadOmniThread(currentOmniThreadKey);
            }
        }

        function addChatOrderItem(id, name, price) {
            const ex = chatOrderCart.find((i) => i.product_id === id);
            if (ex) ex.quantity_sticks++;
            else chatOrderCart.push({ product_id: id, product_name: name, quantity_sticks: 1, unit_price: price, cooking_type: 'grill' });
            renderChatOrderCart();
        }

        function renderChatOrderCart() {
            const wrap = document.getElementById('omni-chat-cart');
            if (!wrap) return;
            wrap.innerHTML = chatOrderCart.map((it, idx) => `
                <div class="flex items-center justify-between gap-2 p-1.5 rounded-lg bg-slate-50 border border-slate-200">
                    <span class="truncate font-semibold">${it.product_name}</span>
                    <div class="flex items-center gap-1 shrink-0">
                        <span class="font-bold text-[#E50914]">x${it.quantity_sticks}</span>
                        <button type="button" onclick="chatOrderCart.splice(${idx}, 1); renderChatOrderCart();" class="text-rose-600 font-bold cursor-pointer">✕</button>
                    </div>
                </div>
            `).join('');
        }

        async function submitCreateOrderFromChat() {
            if (!currentOmniThreadKey || chatOrderCart.length === 0) {
                alert('กรุณาเลือกเมนูอย่างน้อย 1 รายการก่อนส่งเข้าจอครัว');
                return;
            }
            const res = await fetch("{{ route('pos.omnichannel.create_order') }}", {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': OMNI_CSRF, 'Accept': 'application/json' },
                body: JSON.stringify({
                    thread_key: currentOmniThreadKey,
                    channel: currentOmniChannel,
                    items: chatOrderCart,
                }),
            });
            const data = await res.json();
            if (res.ok && data.success) {
                chatOrderCart = [];
                renderChatOrderCart();
                alert(data.message || 'ส่งเข้าจอครัวสำเร็จ!');
                window.location.reload();
            } else {
                alert(data.message || 'ไม่สามารถสร้างออเดอร์ได้');
            }
        }

        async function toggleGlobalAiSwitch() {
            const res = await fetch("{{ route('kitchen.chat.toggle_ai') }}", {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': OMNI_CSRF, 'Accept': 'application/json' },
                body: JSON.stringify({}),
            });
            const data = await res.json();
            if (data.success) {
                const lbl = document.getElementById('omni-ai-switch-label');
                const btn = document.getElementById('omni-ai-switch-btn');
                if (lbl) lbl.textContent = data.enabled ? '🤖 AI ตอบอัตโนมัติ: เปิด' : '🤖 AI ตอบอัตโนมัติ: ปิด';
                if (btn) {
                    btn.className = data.enabled
                        ? 'px-3 py-1.5 rounded-xl text-xs font-extrabold border cursor-pointer transition-colors bg-emerald-600 text-white border-emerald-500'
                        : 'px-3 py-1.5 rounded-xl text-xs font-extrabold border cursor-pointer transition-colors bg-slate-800 text-slate-300 border-slate-700';
                }
            }
        }

        function openSimModal() {
            document.getElementById('omni-sim-modal').classList.remove('hidden');
            document.getElementById('omni-sim-modal').classList.add('flex');
        }
        function closeSimModal() {
            document.getElementById('omni-sim-modal').classList.add('hidden');
            document.getElementById('omni-sim-modal').classList.remove('flex');
        }
        async function submitSimulatedChat() {
            const res = await fetch("{{ route('pos.omnichannel.simulate') }}", {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': OMNI_CSRF, 'Accept': 'application/json' },
                body: JSON.stringify({
                    channel: document.getElementById('sim-channel').value,
                    customer_name: document.getElementById('sim-name').value,
                    external_order_id: document.getElementById('sim-ext-id').value,
                    message: document.getElementById('sim-message').value,
                }),
            });
            const data = await res.json();
            if (res.ok && data.success) {
                closeSimModal();
                window.location.href = `{{ route('kitchen.omnichannel_chat') }}?thread=${encodeURIComponent(data.thread_key)}`;
            }
        }

        function escHtml(s) {
            return String(s || '').replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[m]));
        }
    </script>
</body>
</html>
