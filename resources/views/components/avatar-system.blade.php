@props(['storeCtx' => null])
@php
    $avCtx = $storeCtx ?? \App\Support\StorefrontHelper::resolveContext();
    $avEnabled = \App\Support\AvatarHelper::isEnabledForContext($avCtx);
    $avParams = \App\Support\StorefrontHelper::storeQueryParams($avCtx);
    $avIsAdmin = auth()->check() || request()->has('admin');
    $avSlug = !empty($avCtx['store_slug']) ? (string) $avCtx['store_slug'] : 'trust';
    $avPayload = [
        'enabled' => $avEnabled,
        'storeSlug' => $avSlug,
        'isAdmin' => $avIsAdmin,
        'stateUrl' => route('online.avatars.state', $avParams),
        'selectUrl' => route('online.avatars.select', $avParams),
        'shuffleUrl' => route('online.avatars.shuffle', $avParams),
        'adminUploadUrl' => route('online.avatars.admin.upload', $avParams),
        'adminUpdateBase' => url('/order/avatars/admin/update'),
        'adminDeleteBase' => url('/order/avatars/admin'),
        'adminSettingsUrl' => route('online.avatars.admin.settings', $avParams),
        'adminUseAsShopUrl' => route('online.avatars.admin.use_as_shop', $avParams),
        'adminModerationUrl' => route('online.avatars.admin.moderation', $avParams),
        'adminResetCustomerUrl' => route('online.avatars.admin.reset_customer', $avParams),
        'storeQs' => !empty($avParams['store']) ? ('?store=' . urlencode($avParams['store'])) : '',
    ];
@endphp

@if($avEnabled)
<!-- ========================================================================= -->
<!-- 1. CUSTOMER FIRST-VISIT / EDIT AVATAR PICKER MODAL (TRUST. ONLY)          -->
<!-- ========================================================================= -->
<div id="customer-avatar-picker-modal"
     class="hidden fixed inset-0 z-[115] bg-slate-950/80 backdrop-blur-[2px] flex items-center justify-center p-3">
    <div class="w-full max-w-[390px] max-h-[92vh] bg-white rounded-[28px] shadow-2xl overflow-hidden flex flex-col border border-slate-200">
        <!-- Header -->
        <div class="px-4 py-3.5 bg-slate-950 text-white flex items-center justify-between gap-2 shrink-0">
            <div class="min-w-0">
                <h3 class="text-[14px] font-extrabold leading-tight">เลือกภาพไอคอนนิกของคุณ</h3>
                <p class="text-[10px] text-slate-300 truncate">จำภาพโปรไฟล์ประจำเครื่องในแชทและรีวิวอัตโนมัติ</p>
            </div>
            <button type="button" onclick="window.AvatarSystem?.skipPicker()" aria-label="ข้ามไปก่อน"
                    class="px-2.5 py-1 rounded-full bg-white/15 hover:bg-white/25 text-white text-[10px] font-bold cursor-pointer shrink-0">
                ข้ามไปก่อน
            </button>
        </div>

        <!-- Body -->
        <div class="p-4 space-y-3.5 overflow-y-auto flex-1">
            <!-- Live Preview + Tier Ring + Tier Label below Name + Nickname -->
            <div class="rounded-2xl bg-slate-50 border border-slate-200 p-3 flex items-center gap-3">
                <div id="av-preview-ring" class="w-16 h-16 rounded-full bg-slate-950 overflow-hidden shrink-0 flex items-center justify-center ring-2 ring-amber-700/60 transition-all">
                    <img id="av-preview-img" src="" alt="ตัวอย่างอวาตาร์" class="w-full h-full object-cover hidden">
                    <svg id="av-preview-fallback" class="w-7 h-7 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                </div>
                <div class="min-w-0 flex-1 space-y-1">
                    <input type="text" id="av-nickname-input" maxlength="60" placeholder="ตั้งชื่อเล่นของคุณ (เช่น คุณบอส)"
                           class="w-full px-2.5 py-1.5 rounded-xl border border-slate-200 bg-white text-xs font-bold text-slate-950 focus:outline-none focus:border-slate-950">
                    <div class="flex items-center gap-1.5 flex-wrap">
                        <span id="av-tier-badge" class="inline-flex items-center px-2 py-0.5 rounded-full text-[9.5px] font-black bg-orange-50 text-amber-900 border border-amber-700/30">
                            Bronze
                        </span>
                        <span id="av-preview-label" class="text-[10px] text-slate-500 truncate">เลือกภาพที่ชอบด้านล่าง</span>
                    </div>
                </div>
            </div>

            <!-- Lucky Shuffle Bar (STRICTLY 2 SHUFFLES MAX!) -->
            <div class="flex items-center justify-between gap-2">
                <span class="text-[10.5px] font-bold text-slate-700">ภาพไอคอนนิกของร้าน</span>
                <button type="button" id="av-btn-shuffle" onclick="window.AvatarSystem?.shuffle()"
                        class="px-3 py-1.5 rounded-full bg-slate-950 hover:bg-slate-800 disabled:bg-slate-200 disabled:text-slate-500 text-white text-[10.5px] font-bold inline-flex items-center gap-1.5 cursor-pointer disabled:cursor-not-allowed transition">
                    <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <polyline points="16 3 21 3 21 8"/><line x1="4" y1="20" x2="21" y2="3"/>
                        <polyline points="21 16 21 21 16 21"/><line x1="15" y1="15" x2="21" y2="21"/>
                        <line x1="4" y1="4" x2="9" y2="9"/>
                    </svg>
                    <span id="av-shuffle-label">สุ่มให้ฉัน (เหลือ 2 ครั้ง)</span>
                </button>
            </div>

            <!-- Avatar Grid -->
            <div id="av-picker-grid" class="grid grid-cols-4 gap-2.5"></div>
            <input type="file" id="av-cust-upload-input" accept="image/*" class="hidden" onchange="window.AvatarSystem?.openCropperFromInput(this)">
        </div>

        <!-- Footer -->
        <div class="p-3.5 bg-slate-50 border-t border-slate-200 flex items-center gap-2 shrink-0">
            <button type="button" onclick="window.AvatarSystem?.skipPicker()"
                    class="px-4 py-2.5 rounded-xl bg-white hover:bg-slate-100 border border-slate-200 text-slate-700 text-xs font-bold cursor-pointer">
                ข้ามไปก่อน
            </button>
            <button type="button" id="av-btn-confirm" onclick="window.AvatarSystem?.confirmSelection()"
                    class="flex-1 py-2.5 rounded-xl bg-slate-950 hover:bg-slate-800 text-white text-xs font-extrabold cursor-pointer shadow-sm transition">
                ยืนยันใช้ภาพนี้
            </button>
        </div>
    </div>
</div>

<!-- ========================================================================= -->
<!-- 2. MINI CIRCLE CROP & ZOOM MODAL (Outputs Square JPEG <= 300 KB)          -->
<!-- ========================================================================= -->
<div id="avatar-crop-modal"
     class="hidden fixed inset-0 z-[125] bg-black/90 flex items-center justify-center p-4">
    <div class="w-full max-w-[340px] bg-white rounded-[26px] p-4 space-y-3.5 shadow-2xl">
        <div class="flex items-center justify-between">
            <h4 class="text-xs font-extrabold text-slate-950">ครอป &amp; ซูมภาพโปรไฟล์ (≤ 300 KB)</h4>
            <button type="button" onclick="window.AvatarSystem?.closeCropper()" class="w-7 h-7 rounded-full bg-slate-100 text-slate-600 cursor-pointer">✕</button>
        </div>

        <div class="flex justify-center">
            <div class="relative w-52 h-52 rounded-full overflow-hidden border-4 border-slate-950 bg-slate-900 shadow-inner">
                <canvas id="av-crop-canvas" width="420" height="420" class="w-full h-full"></canvas>
            </div>
        </div>

        <div class="space-y-2 text-[10.5px]">
            <label class="block">
                <span class="font-bold text-slate-600">ซูมภาพ</span>
                <input type="range" id="av-crop-zoom" min="1" max="3" step="0.05" value="1" oninput="window.AvatarSystem?.renderCropPreview()" class="w-full accent-slate-950">
            </label>
            <div class="grid grid-cols-2 gap-2">
                <label class="block">
                    <span class="font-bold text-slate-600">ซ้าย–ขวา</span>
                    <input type="range" id="av-crop-x" min="-100" max="100" step="1" value="0" oninput="window.AvatarSystem?.renderCropPreview()" class="w-full accent-slate-950">
                </label>
                <label class="block">
                    <span class="font-bold text-slate-600">ขึ้น–ลง</span>
                    <input type="range" id="av-crop-y" min="-100" max="100" step="1" value="0" oninput="window.AvatarSystem?.renderCropPreview()" class="w-full accent-slate-950">
                </label>
            </div>
            <div id="av-crop-size-note" class="text-[10px] text-center text-slate-500">บีบอัดอัตโนมัติให้ไม่เกิน 300 KB</div>
        </div>

        <div class="flex items-center gap-2">
            <button type="button" onclick="window.AvatarSystem?.closeCropper()" class="px-4 py-2 rounded-xl bg-slate-100 text-xs font-bold text-slate-700 cursor-pointer">ยกเลิก</button>
            <button type="button" onclick="window.AvatarSystem?.applyCrop()" class="flex-1 py-2 rounded-xl bg-slate-950 text-white text-xs font-extrabold cursor-pointer">ใช้ภาพนี้</button>
        </div>
    </div>
</div>

@if($avIsAdmin)
<!-- ========================================================================= -->
<!-- 3. ADMIN AVATAR LIBRARY, SETTINGS & MODERATION MODAL                      -->
<!-- ========================================================================= -->
<div id="avatar-library-modal"
     class="hidden fixed inset-0 z-[118] bg-slate-950/75 backdrop-blur-[2px] flex items-center justify-center p-2.5 sm:p-4"
     onclick="if (event.target === this) window.AvatarSystem?.closeAdminModal()">
    <div class="w-full max-w-[440px] max-h-[92vh] bg-slate-50 rounded-[26px] shadow-2xl overflow-hidden flex flex-col border border-slate-200 text-xs">
        <!-- Header -->
        <div class="px-4 py-3.5 bg-slate-950 text-white flex items-center justify-between gap-2 shrink-0">
            <div class="min-w-0">
                <h3 class="text-[13.5px] font-extrabold leading-tight">จัดการภาพไอคอนนิก / อวาตาร์</h3>
                <p class="text-[10px] text-slate-300 truncate">อัปโหลดไม่จำกัด • บีบอัด ≤ 300 KB • เฉพาะร้าน TRUST.</p>
            </div>
            <button type="button" onclick="window.AvatarSystem?.closeAdminModal()" class="w-7 h-7 rounded-full bg-white/15 hover:bg-white/25 text-white flex items-center justify-center cursor-pointer shrink-0">✕</button>
        </div>

        <!-- Tabs -->
        <div class="grid grid-cols-3 gap-1 p-2 bg-white border-b border-slate-200 shrink-0">
            <button type="button" id="av-tab-library" onclick="window.AvatarSystem?.switchAdminTab('library')" class="py-1.5 rounded-xl bg-slate-950 text-white text-[10.5px] font-bold cursor-pointer">คลังไอคอนนิก</button>
            <button type="button" id="av-tab-settings" onclick="window.AvatarSystem?.switchAdminTab('settings')" class="py-1.5 rounded-xl text-slate-700 hover:bg-slate-100 text-[10.5px] font-bold cursor-pointer">ตั้งค่า</button>
            <button type="button" id="av-tab-mod" onclick="window.AvatarSystem?.switchAdminTab('mod')" class="py-1.5 rounded-xl text-slate-700 hover:bg-slate-100 text-[10.5px] font-bold cursor-pointer">ตรวจสอบรูปลูกค้า</button>
        </div>

        <div class="p-3.5 space-y-3 overflow-y-auto flex-1">
            <!-- TAB 1: LIBRARY -->
            <div id="av-pane-library" class="space-y-3">
                <div class="bg-white rounded-2xl border border-slate-200 p-3 space-y-2.5">
                    <div class="text-[11px] font-extrabold text-slate-950">อัปโหลดภาพไอคอนนิก (หลายภาพพร้อมกันได้ ไม่จำกัด)</div>
                    <div class="grid grid-cols-2 gap-2">
                        <input type="text" id="av-adm-label" placeholder="ชื่อ/ป้าย (เช่น Trust Cat)" class="px-2.5 py-1.5 rounded-xl border border-slate-200 bg-slate-50 text-[11px]">
                        <input type="text" id="av-adm-category" value="คาเฟ่" placeholder="หมวดหมู่" class="px-2.5 py-1.5 rounded-xl border border-slate-200 bg-slate-50 text-[11px]">
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <select id="av-adm-unlock-type" onchange="document.getElementById('av-adm-unlock-val').disabled = this.value==='free';" class="px-2.5 py-1.5 rounded-xl border border-slate-200 bg-slate-50 text-[11px] font-semibold">
                            <option value="free">เปิดให้ทุกคนเลือกฟรี</option>
                            <option value="points">ปลดล็อกด้วยแต้มสะสม</option>
                            <option value="orders">ปลดล็อกด้วยจำนวนออร์เดอร์</option>
                        </select>
                        <input type="number" id="av-adm-unlock-val" min="1" value="5" disabled placeholder="จำนวน" class="px-2.5 py-1.5 rounded-xl border border-slate-200 bg-slate-50 text-[11px] font-bold disabled:opacity-40">
                    </div>
                    <label class="w-full py-2.5 px-3 rounded-xl border-2 border-dashed border-slate-400 bg-slate-50 hover:bg-slate-100 text-slate-900 font-bold text-[11px] flex items-center justify-center gap-1.5 cursor-pointer">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                        <span>เลือกภาพอัปโหลด (บีบอัด ≤ 300 KB อัตโนมัติ)</span>
                        <input type="file" id="av-adm-batch-input" accept="image/*" multiple class="hidden" onchange="window.AvatarSystem?.handleAdminBatchUpload(this)">
                    </label>
                    <div id="av-adm-upload-status" class="hidden text-[10px] font-semibold text-emerald-700 bg-emerald-50 border border-emerald-200 px-2.5 py-1.5 rounded-lg"></div>
                </div>

                <div id="av-adm-list" class="space-y-2"></div>
            </div>

            <!-- TAB 2: SETTINGS -->
            <div id="av-pane-settings" class="hidden space-y-2.5">
                <div class="bg-white rounded-2xl border border-slate-200 p-3.5 space-y-2.5">
                    <div class="flex items-center justify-between gap-2 py-1 border-b border-slate-100">
                        <div>
                            <div class="text-[11px] font-bold text-slate-900">เด้งให้เลือกเมื่อเครื่องเข้าครั้งแรก</div>
                            <div class="text-[9.5px] text-slate-500">กด "ข้ามไปก่อน" ได้ แต่รีเฟรชจะเด้งกลับมาจนกว่าจะเลือก</div>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer shrink-0">
                            <input type="checkbox" id="av-set-first-visit" class="sr-only peer" checked>
                            <div class="w-10 h-5.5 bg-slate-300 rounded-full peer peer-checked:bg-slate-950 peer-checked:after:translate-x-[18px] after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-[18px] after:w-[18px] after:transition-all"></div>
                        </label>
                    </div>
                    <div class="flex items-center justify-between gap-2 py-1 border-b border-slate-100">
                        <div>
                            <div class="text-[11px] font-bold text-slate-900">อนุญาตให้ลูกค้าอัปโหลดรูปตัวเอง</div>
                            <div class="text-[9.5px] text-slate-500">มีหน้าครอป &amp; ซูมวงกลมและบีบอัด ≤ 300 KB</div>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer shrink-0">
                            <input type="checkbox" id="av-set-allow-upload" class="sr-only peer" checked>
                            <div class="w-10 h-5.5 bg-slate-300 rounded-full peer peer-checked:bg-slate-950 peer-checked:after:translate-x-[18px] after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-[18px] after:w-[18px] after:transition-all"></div>
                        </label>
                    </div>
                    <div class="flex items-center justify-between gap-2 py-1">
                        <div>
                            <div class="text-[11px] font-bold text-slate-900">อนุญาตให้เปลี่ยนอวาตาร์ภายหลัง</div>
                            <div class="text-[9.5px] text-slate-500">ปุ่ม "เปลี่ยนอวาตาร์" ในหน้าสมาชิก</div>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer shrink-0">
                            <input type="checkbox" id="av-set-allow-change" class="sr-only peer" checked>
                            <div class="w-10 h-5.5 bg-slate-300 rounded-full peer peer-checked:bg-slate-950 peer-checked:after:translate-x-[18px] after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-[18px] after:w-[18px] after:transition-all"></div>
                        </label>
                    </div>
                    <button type="button" onclick="window.AvatarSystem?.saveAdminSettings()" class="w-full py-2.5 rounded-xl bg-slate-950 hover:bg-slate-800 text-white text-xs font-extrabold cursor-pointer">
                        บันทึกตั้งค่าอวาตาร์
                    </button>
                </div>
            </div>

            <!-- TAB 3: MODERATION -->
            <div id="av-pane-mod" class="hidden space-y-2">
                <div class="text-[10.5px] text-slate-500 px-1">รายการรูปที่ลูกค้าอัปโหลดเอง — สามารถกดรีเซ็ตกลับเป็นอวาตาร์ร้านได้ทันที</div>
                <div id="av-mod-list" class="space-y-2"></div>
            </div>
        </div>
    </div>
</div>
@endif

<script>
(() => {
    const CFG = @json($avPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
    if (!CFG.enabled) return;

    const CSRF = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const SHUFFLE_KEY = 'trust_avatar_shuffle_used_' + (CFG.storeSlug || 'trust');

    let state = { config: {}, profile: {}, stats: {} };
    let selectedAvatarId = null;
    let pendingCustomBase64 = null;
    let cropImageObj = null;

    function esc(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function getDeviceKey() {
        let key = '';
        try { key = localStorage.getItem('mala_customer_device_key') || ''; } catch (e) {}
        if (!key) {
            const m = document.cookie.match(/(?:^|;\s*)mala_device_key=([^;]+)/);
            if (m && m[1]) key = decodeURIComponent(m[1]);
        }
        if (!key) {
            key = 'mala_dev_' + Math.random().toString(36).slice(2, 10) + Date.now().toString(36);
            try { localStorage.setItem('mala_customer_device_key', key); } catch (e) {}
        }
        return key;
    }

    function b64Bytes(dataUrl) {
        const idx = dataUrl.indexOf(',');
        const b64 = idx >= 0 ? dataUrl.slice(idx + 1) : dataUrl;
        const pad = b64.endsWith('==') ? 2 : (b64.endsWith('=') ? 1 : 0);
        return Math.max(0, Math.floor((b64.length * 3) / 4) - pad);
    }

    async function compressSquareUnder300KB(canvasOrImg, size = 420) {
        const TARGET = 290 * 1024; // strictly <= 300 KB
        const sizes = [size, 360, 300, 240];
        const qualities = [0.84, 0.72, 0.60, 0.48, 0.36];
        let bestUrl = '';
        let bestBytes = Infinity;
        for (const s of sizes) {
            const c = document.createElement('canvas');
            c.width = s; c.height = s;
            const ctx = c.getContext('2d');
            ctx.fillStyle = '#09090B';
            ctx.fillRect(0, 0, s, s);
            const srcW = canvasOrImg.width || canvasOrImg.naturalWidth || s;
            const srcH = canvasOrImg.height || canvasOrImg.naturalHeight || s;
            const side = Math.min(srcW, srcH);
            const sx = (srcW - side) / 2;
            const sy = (srcH - side) / 2;
            ctx.drawImage(canvasOrImg, sx, sy, side, side, 0, 0, s, s);
            for (const q of qualities) {
                const url = c.toDataURL('image/jpeg', q);
                const bytes = b64Bytes(url);
                if (bytes < bestBytes) { bestUrl = url; bestBytes = bytes; }
                if (bytes <= TARGET) return { dataUrl: url, bytes };
            }
        }
        return { dataUrl: bestUrl, bytes: bestBytes };
    }

    async function loadFileToImage(file) {
        return new Promise((resolve, reject) => {
            const r = new FileReader();
            r.onload = () => {
                const img = new Image();
                img.onload = () => resolve(img);
                img.onerror = reject;
                img.src = r.result;
            };
            r.onerror = reject;
            r.readAsDataURL(file);
        });
    }

    function updateShuffleButton() {
        const btn = document.getElementById('av-btn-shuffle');
        const lbl = document.getElementById('av-shuffle-label');
        const srvRemaining = typeof state.profile?.shuffle_remaining === 'number' ? state.profile.shuffle_remaining : 2;
        let localUsed = 0;
        try { localUsed = parseInt(localStorage.getItem(SHUFFLE_KEY) || '0', 10) || 0; } catch (e) {}
        const remaining = Math.max(0, Math.min(srvRemaining, 2 - localUsed));
        if (lbl) {
            lbl.textContent = remaining > 0 ? `สุ่มให้ฉัน (เหลือ ${remaining} ครั้ง)` : 'สุ่มครบ 2 ครั้งแล้ว';
        }
        if (btn) btn.disabled = remaining <= 0;
    }

    function applyPreview(url, labelText) {
        const img = document.getElementById('av-preview-img');
        const fb = document.getElementById('av-preview-fallback');
        const lbl = document.getElementById('av-preview-label');
        const ring = document.getElementById('av-preview-ring');
        const tierBadge = document.getElementById('av-tier-badge');
        const tier = state.stats?.tier || { label: 'Bronze', ring_class: 'ring-2 ring-amber-700/60', badge_class: 'bg-orange-50 text-amber-900 border border-amber-700/30' };
        if (url && img) {
            img.src = url; img.classList.remove('hidden'); fb?.classList.add('hidden');
        } else {
            img?.classList.add('hidden'); fb?.classList.remove('hidden');
        }
        if (lbl) lbl.textContent = labelText || 'เลือกภาพที่ชอบด้านล่าง';
        if (ring) ring.className = `w-16 h-16 rounded-full bg-slate-950 overflow-hidden shrink-0 flex items-center justify-center transition-all ${tier.ring_class || ''}`;
        if (tierBadge) {
            tierBadge.textContent = tier.label || 'Bronze';
            tierBadge.className = `inline-flex items-center px-2 py-0.5 rounded-full text-[9.5px] font-black ${tier.badge_class || ''}`;
        }
    }

    function renderPickerGrid() {
        const grid = document.getElementById('av-picker-grid');
        if (!grid) return;
        const list = Array.isArray(state.config?.visible_avatars) ? state.config.visible_avatars : [];
        const allowUpload = state.config?.allow_customer_upload !== false;

        let html = '';
        if (allowUpload) {
            html += `
                <button type="button" onclick="document.getElementById('av-cust-upload-input')?.click()"
                        class="flex flex-col items-center gap-1 group cursor-pointer">
                    <div class="w-15 h-15 rounded-full border-2 border-dashed border-slate-400 group-hover:border-slate-950 bg-slate-50 flex items-center justify-center text-slate-700 transition">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></svg>
                    </div>
                    <span class="text-[9.5px] font-bold text-slate-800 text-center leading-tight">รูปของคุณ</span>
                </button>
            `;
        }

        html += list.map(av => {
            const locked = av.unlocked === false;
            const active = !pendingCustomBase64 && selectedAvatarId === av.id;
            const reqText = av.unlock_type === 'points' ? `${av.unlock_value} แต้ม` : (av.unlock_type === 'orders' ? `${av.unlock_value} บิล` : '');
            return `
                <button type="button" onclick="window.AvatarSystem?.pickItem('${esc(av.id)}')"
                        class="flex flex-col items-center gap-1 cursor-pointer group ${locked ? 'opacity-65' : ''}">
                    <div class="relative w-15 h-15 rounded-full overflow-hidden bg-slate-950 ${active ? 'ring-3 ring-slate-950 ring-offset-2 scale-105' : 'ring-1 ring-slate-200 group-hover:ring-slate-900'} transition-all">
                        <img src="${esc(av.url)}" alt="${esc(av.label)}" class="w-full h-full object-cover ${locked ? 'grayscale opacity-50' : ''}">
                        ${locked ? `
                            <div class="absolute inset-0 bg-black/50 flex flex-col items-center justify-center text-white">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                                <span class="text-[8px] font-bold mt-0.5">${esc(reqText)}</span>
                            </div>
                        ` : ''}
                    </div>
                    <span class="text-[9.5px] font-semibold text-slate-700 truncate max-w-[66px]">${esc(av.label)}</span>
                </button>
            `;
        }).join('');
        grid.innerHTML = html;
    }

    function openPicker() {
        const m = document.getElementById('customer-avatar-picker-modal');
        if (!m) return;
        window.__AVATAR_PICKER_ACTIVE__ = true;
        const nick = document.getElementById('av-nickname-input');
        if (nick && state.profile?.customer_name) nick.value = state.profile.customer_name;
        const curUrl = pendingCustomBase64 || state.profile?.avatar_url || state.config?.default_avatar?.url || '';
        applyPreview(curUrl, pendingCustomBase64 ? 'รูปส่วนตัว (พร้อมบันทึก)' : (state.profile?.avatar_label || 'เลือกภาพที่ชอบด้านล่าง'));
        updateShuffleButton();
        renderPickerGrid();
        m.classList.remove('hidden');
    }

    // Pressing "ข้ามไปก่อน" closes ONLY for this view (NO permanent localStorage dismiss -> returns on refresh!)
    function skipPicker() {
        document.getElementById('customer-avatar-picker-modal')?.classList.add('hidden');
        window.__AVATAR_PICKER_ACTIVE__ = false;
    }

    function pickItem(id) {
        const av = (state.config?.visible_avatars || []).find(x => x.id === id);
        if (!av) return;
        if (av.unlocked === false) {
            const req = av.unlock_type === 'points' ? `ต้องมีอย่างน้อย ${av.unlock_value} แต้ม` : `ต้องสั่งอย่างน้อย ${av.unlock_value} ออร์เดอร์`;
            alert(`อวาตาร์ "${av.label}" ยังล็อกอยู่ (${req})`);
            return;
        }
        pendingCustomBase64 = null;
        selectedAvatarId = av.id;
        applyPreview(av.url, av.label);
        renderPickerGrid();
    }

    async function shuffle() {
        const curUrl = document.getElementById('av-preview-img')?.src || '';
        try {
            const res = await fetch(CFG.shuffleUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
                body: JSON.stringify({ current_url: curUrl, device_key: getDeviceKey() }),
            });
            const json = await res.json();
            if (!res.ok || !json.success) {
                state.profile.shuffle_remaining = 0;
                updateShuffleButton();
                alert(json.message || 'สุ่มครบ 2 ครั้งแล้ว');
                return;
            }
            try { localStorage.setItem(SHUFFLE_KEY, String(json.shuffle_count || 2)); } catch (e) {}
            state.profile.shuffle_remaining = json.shuffle_remaining;
            state.profile.avatar_shuffle_count = json.shuffle_count;
            pendingCustomBase64 = null;
            selectedAvatarId = json.picked.id;
            applyPreview(json.picked.url, `สุ่มได้: ${json.picked.label}`);
            renderPickerGrid();
            updateShuffleButton();
        } catch (e) {}
    }

    async function openCropperFromInput(input) {
        const file = input?.files?.[0];
        if (!file) return;
        try {
            cropImageObj = await loadFileToImage(file);
            document.getElementById('av-crop-zoom').value = '1';
            document.getElementById('av-crop-x').value = '0';
            document.getElementById('av-crop-y').value = '0';
            document.getElementById('avatar-crop-modal')?.classList.remove('hidden');
            renderCropPreview();
        } catch (e) {
            alert('ไฟล์รูปภาพไม่ถูกต้อง');
        }
        input.value = '';
    }

    function renderCropPreview() {
        const canvas = document.getElementById('av-crop-canvas');
        if (!canvas || !cropImageObj) return;
        const ctx = canvas.getContext('2d');
        const s = canvas.width;
        const zoom = parseFloat(document.getElementById('av-crop-zoom')?.value || '1');
        const offX = parseFloat(document.getElementById('av-crop-x')?.value || '0') / 100;
        const offY = parseFloat(document.getElementById('av-crop-y')?.value || '0') / 100;
        ctx.fillStyle = '#09090B';
        ctx.fillRect(0, 0, s, s);
        const iw = cropImageObj.naturalWidth || cropImageObj.width;
        const ih = cropImageObj.naturalHeight || cropImageObj.height;
        const baseScale = Math.max(s / iw, s / ih);
        const dw = iw * baseScale * zoom;
        const dh = ih * baseScale * zoom;
        const maxShiftX = (dw - s) / 2;
        const maxShiftY = (dh - s) / 2;
        const dx = (s - dw) / 2 + offX * Math.max(maxShiftX, s * 0.25);
        const dy = (s - dh) / 2 + offY * Math.max(maxShiftY, s * 0.25);
        ctx.drawImage(cropImageObj, dx, dy, dw, dh);
    }

    async function applyCrop() {
        const canvas = document.getElementById('av-crop-canvas');
        if (!canvas) return;
        const { dataUrl, bytes } = await compressSquareUnder300KB(canvas, 420);
        if (bytes > 307200) {
            alert('ไม่สามารถบีบอัดรูปให้ต่ำกว่า 300 KB ได้');
            return;
        }
        pendingCustomBase64 = dataUrl;
        selectedAvatarId = null;
        document.getElementById('av-crop-size-note').textContent = `ขนาดพร้อมส่ง ${Math.round(bytes / 1024)} KB (≤ 300 KB ✓)`;
        applyPreview(dataUrl, 'รูปส่วนตัว (ครอปแล้ว)');
        renderPickerGrid();
        closeCropper();
    }

    function closeCropper() {
        document.getElementById('avatar-crop-modal')?.classList.add('hidden');
    }

    async function confirmSelection() {
        const btn = document.getElementById('av-btn-confirm');
        if (!pendingCustomBase64 && !selectedAvatarId) {
            const def = state.config?.default_avatar;
            if (def) selectedAvatarId = def.id;
            else { alert('กรุณาเลือกภาพไอคอนนิกก่อน'); return; }
        }
        if (btn) btn.disabled = true;
        try {
            const res = await fetch(CFG.selectUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
                body: JSON.stringify({
                    avatar_id: selectedAvatarId || null,
                    custom_avatar_base64: pendingCustomBase64 || null,
                    customer_name: document.getElementById('av-nickname-input')?.value?.trim() || '',
                    device_key: getDeviceKey(),
                }),
            });
            const json = await res.json();
            if (!res.ok || !json.success) {
                alert(json.message || 'บันทึกภาพไม่สำเร็จ');
                return;
            }
            state.profile = json.profile;
            state.stats = json.stats;
            pendingCustomBase64 = null;
            applyCustomerAvatarBadgesToDom();
            if ('BroadcastChannel' in window) {
                try { new BroadcastChannel('mala_avatar_sync_channel').postMessage({ profile: state.profile, stats: state.stats }); } catch (e) {}
            }
            try {
                window.parent?.postMessage({ type: 'customer_avatar_updated', profile: state.profile, stats: state.stats }, '*');
                if (state.profile.customer_name || state.profile.customer_phone) {
                    window.parent?.postMessage({ type: 'customer_profile_updated', profile: state.profile }, '*');
                }
            } catch (e) {}
            skipPicker();
        } catch (e) {
            alert('ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้');
        } finally {
            if (btn) btn.disabled = false;
        }
    }

    function applyCustomerAvatarBadgesToDom() {
        const url = state.profile?.avatar_url || '';
        const tier = state.stats?.tier || null;
        document.querySelectorAll('[data-customer-avatar-img]').forEach(img => {
            if (url) { img.src = url; img.classList.remove('hidden'); }
        });
        document.querySelectorAll('[data-customer-avatar-fallback]').forEach(el => {
            if (url) el.classList.add('hidden');
        });
        if (tier) {
            document.querySelectorAll('[data-customer-tier-badge]').forEach(el => {
                el.textContent = tier.label;
                el.className = `inline-flex items-center px-2 py-0.5 rounded-full text-[9px] font-black ${tier.badge_class || ''}`;
            });
            document.querySelectorAll('[data-customer-tier-ring]').forEach(el => {
                el.className = el.className.replace(/ring-\S+|shadow-\[[^\]]+\]/g, '').trim() + ' ' + (tier.ring_class || '');
            });
        }
        window.__CUSTOMER_AVATAR_URL__ = url;
    }

    // ==================== ADMIN HANDLERS ====================
    function openAdminModal() {
        const m = document.getElementById('avatar-library-modal');
        if (!m) return;
        syncAdminSettingsUi();
        renderAdminLibraryList();
        m.classList.remove('hidden');
    }
    function closeAdminModal() {
        document.getElementById('avatar-library-modal')?.classList.add('hidden');
    }
    function switchAdminTab(tab) {
        ['library', 'settings', 'mod'].forEach(t => {
            document.getElementById('av-pane-' + t)?.classList.toggle('hidden', t !== tab);
            const btn = document.getElementById('av-tab-' + t);
            if (btn) {
                btn.className = t === tab
                    ? 'py-1.5 rounded-xl bg-slate-950 text-white text-[10.5px] font-bold cursor-pointer'
                    : 'py-1.5 rounded-xl text-slate-700 hover:bg-slate-100 text-[10.5px] font-bold cursor-pointer';
            }
        });
        if (tab === 'mod') loadModerationList();
    }
    function syncAdminSettingsUi() {
        const c = state.config || {};
        const s1 = document.getElementById('av-set-first-visit');
        const s2 = document.getElementById('av-set-allow-upload');
        const s3 = document.getElementById('av-set-allow-change');
        if (s1) s1.checked = c.picker_on_first_visit !== false;
        if (s2) s2.checked = c.allow_customer_upload !== false;
        if (s3) s3.checked = c.allow_customer_change !== false;
    }
    function renderAdminLibraryList() {
        const box = document.getElementById('av-adm-list');
        if (!box) return;
        const list = Array.isArray(state.config?.avatars) ? state.config.avatars : [];
        if (!list.length) {
            box.innerHTML = `<div class="py-6 text-center text-slate-400">ยังไม่มีภาพไอคอนนิก</div>`;
            return;
        }
        box.innerHTML = list.map(av => {
            const reqText = av.unlock_type === 'points'
                ? `ล็อก ≥ ${av.unlock_value} แต้ม`
                : (av.unlock_type === 'orders' ? `ล็อก ≥ ${av.unlock_value} บิล` : 'ฟรีทุกคน');
            return `
                <div class="bg-white rounded-2xl border border-slate-200 p-2.5 flex items-center gap-2.5">
                    <img src="${esc(av.url)}" alt="${esc(av.label)}" class="w-12 h-12 rounded-full object-cover bg-slate-950 shrink-0 ring-1 ring-slate-200">
                    <div class="min-w-0 flex-1 space-y-0.5">
                        <div class="flex items-center gap-1 flex-wrap">
                            <span class="text-[11px] font-extrabold text-slate-950 truncate">${esc(av.label)}</span>
                            ${av.is_default ? '<span class="px-1.5 py-0.2 rounded bg-slate-950 text-white text-[8.5px] font-bold">ค่าเริ่มต้น</span>' : ''}
                            ${av.is_pinned ? '<span class="px-1.5 py-0.2 rounded bg-amber-100 text-amber-900 text-[8.5px] font-bold">แนะนำ</span>' : ''}
                        </div>
                        <div class="text-[9.5px] text-slate-500">${esc(av.category)} • ${esc(reqText)}</div>
                        <div class="flex items-center gap-1 pt-1 flex-wrap">
                            <button type="button" onclick="window.AvatarSystem?.useAsShopLogo('${esc(av.url)}')" class="px-2 py-0.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-[9.5px] font-bold text-slate-800 cursor-pointer">ใช้เป็นรูปร้าน</button>
                            <button type="button" onclick="window.AvatarSystem?.toggleDefault('${esc(av.id)}')" class="px-2 py-0.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-[9.5px] font-bold text-slate-800 cursor-pointer">ตั้งเริ่มต้น</button>
                            <button type="button" onclick="window.AvatarSystem?.cycleUnlockRule('${esc(av.id)}')" class="px-2 py-0.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-[9.5px] font-bold text-slate-800 cursor-pointer">เงื่อนไขล็อก</button>
                            <button type="button" onclick="window.AvatarSystem?.deleteAdminAvatar('${esc(av.id)}')" class="px-2 py-0.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-[9.5px] font-bold text-rose-600 cursor-pointer">ลบ</button>
                        </div>
                    </div>
                </div>
            `;
        }).join('');
    }

    async function handleAdminBatchUpload(input) {
        const files = Array.from(input?.files || []);
        if (!files.length) return;
        const st = document.getElementById('av-adm-upload-status');
        if (st) { st.classList.remove('hidden'); st.textContent = `กำลังบีบอัดและอัปโหลด ${files.length} ภาพ...`; }
        const baseLabel = document.getElementById('av-adm-label')?.value?.trim() || '';
        const cat = document.getElementById('av-adm-category')?.value?.trim() || 'คาเฟ่';
        const unlockType = document.getElementById('av-adm-unlock-type')?.value || 'free';
        const unlockVal = parseInt(document.getElementById('av-adm-unlock-val')?.value || '0', 10) || 0;
        let done = 0;
        for (const f of files) {
            try {
                const img = await loadFileToImage(f);
                const comp = await compressSquareUnder300KB(img, 420);
                const res = await fetch(CFG.adminUploadUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
                    body: JSON.stringify({
                        image_base64: comp.dataUrl,
                        label: baseLabel || f.name.replace(/\.[^.]+$/, '').slice(0, 24) || 'Iconic',
                        category: cat,
                        unlock_type: unlockType,
                        unlock_value: unlockVal,
                    }),
                });
                const json = await res.json();
                if (res.ok && json.success) {
                    state.config = json.config;
                    done++;
                }
            } catch (e) {}
        }
        input.value = '';
        if (st) st.textContent = `อัปโหลดสำเร็จ ${done}/${files.length} ภาพ (บีบอัด ≤ 300 KB แล้ว)`;
        renderAdminLibraryList();
        renderPickerGrid();
    }

    async function toggleDefault(id) {
        const res = await fetch(`${CFG.adminUpdateBase}/${encodeURIComponent(id)}${CFG.storeQs}`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
            body: JSON.stringify({ is_default: true }),
        });
        const json = await res.json();
        if (res.ok && json.success) { state.config = json.config; renderAdminLibraryList(); }
    }

    async function cycleUnlockRule(id) {
        const av = (state.config?.avatars || []).find(x => x.id === id);
        if (!av) return;
        const nextType = av.unlock_type === 'free' ? 'points' : (av.unlock_type === 'points' ? 'orders' : 'free');
        const nextVal = nextType === 'free' ? 0 : (parseInt(prompt(nextType === 'points' ? 'ระบุจำนวนแต้มขั้นต่ำเพื่อปลดล็อก:' : 'ระบุจำนวนออร์เดอร์ขั้นต่ำเพื่อปลดล็อก:', String(av.unlock_value || 5)) || '5', 10) || 5);
        const res = await fetch(`${CFG.adminUpdateBase}/${encodeURIComponent(id)}${CFG.storeQs}`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
            body: JSON.stringify({ unlock_type: nextType, unlock_value: nextVal }),
        });
        const json = await res.json();
        if (res.ok && json.success) { state.config = json.config; renderAdminLibraryList(); }
    }

    async function deleteAdminAvatar(id) {
        if (!confirm('ลบภาพไอคอนนิกนี้หรือไม่?')) return;
        const res = await fetch(`${CFG.adminDeleteBase}/${encodeURIComponent(id)}${CFG.storeQs}`, {
            method: 'DELETE',
            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
        });
        const json = await res.json();
        if (res.ok && json.success) { state.config = json.config; renderAdminLibraryList(); }
    }

    async function useAsShopLogo(url) {
        const res = await fetch(CFG.adminUseAsShopUrl, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
            body: JSON.stringify({ url }),
        });
        const json = await res.json();
        if (res.ok && json.success) {
            const logoImg = document.getElementById('online-profile-logo-img');
            if (logoImg) logoImg.src = url;
            alert('ตั้งเป็นรูปโปรไฟล์ร้านเรียบร้อยแล้ว');
        }
    }

    async function saveAdminSettings() {
        const res = await fetch(CFG.adminSettingsUrl, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
            body: JSON.stringify({
                picker_on_first_visit: Boolean(document.getElementById('av-set-first-visit')?.checked),
                allow_customer_upload: Boolean(document.getElementById('av-set-allow-upload')?.checked),
                allow_customer_change: Boolean(document.getElementById('av-set-allow-change')?.checked),
            }),
        });
        const json = await res.json();
        if (res.ok && json.success) {
            state.config = json.config;
            alert('บันทึกตั้งค่าอวาตาร์แล้ว');
        }
    }

    async function loadModerationList() {
        const box = document.getElementById('av-mod-list');
        if (!box) return;
        const res = await fetch(CFG.adminModerationUrl, { headers: { 'Accept': 'application/json' } });
        const json = await res.json();
        const items = json.items || [];
        if (!items.length) {
            box.innerHTML = `<div class="py-6 text-center text-slate-400">ยังไม่มีรูปที่ลูกค้าอัปโหลดเอง</div>`;
            return;
        }
        box.innerHTML = items.map(it => `
            <div class="bg-white rounded-2xl border border-slate-200 p-2.5 flex items-center gap-2.5">
                <img src="${esc(it.avatar_url)}" alt="" class="w-11 h-11 rounded-full object-cover bg-slate-950 shrink-0">
                <div class="min-w-0 flex-1">
                    <div class="text-[11px] font-bold text-slate-950 truncate">${esc(it.customer_name || 'ลูกค้า')}</div>
                    <div class="text-[9.5px] text-slate-500 font-mono truncate">${esc(it.customer_phone || it.ip || '')}</div>
                </div>
                <button type="button" onclick="window.AvatarSystem?.resetCustomer('${esc(it.id)}','${esc(it.ip)}','${esc(it.device_key)}','${esc(it.customer_phone)}')" class="px-2.5 py-1 rounded-xl bg-rose-50 border border-rose-200 text-rose-600 text-[9.5px] font-bold cursor-pointer shrink-0">
                    รีเซ็ต
                </button>
            </div>
        `).join('');
    }

    async function resetCustomer(id, ip, dk, phone) {
        if (!confirm('รีเซ็ตภาพโปรไฟล์ลูกค้านี้กลับเป็นอวาตาร์ร้านหรือไม่?')) return;
        const res = await fetch(CFG.adminResetCustomerUrl, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
            body: JSON.stringify({ id, ip, device_key: dk, customer_phone: phone }),
        });
        if (res.ok) loadModerationList();
    }

    async function fetchAndBoot() {
        try {
            const sep = CFG.stateUrl.includes('?') ? '&' : '?';
            const res = await fetch(`${CFG.stateUrl}${sep}device_key=${encodeURIComponent(getDeviceKey())}`, {
                headers: { 'Accept': 'application/json' },
                cache: 'no-store',
            });
            if (!res.ok) return;
            const json = await res.json();
            if (!json.success || !json.enabled) return;
            state = json;
            applyCustomerAvatarBadgesToDom();

            // Show welcome picker automatically if customer has NOT chosen an avatar yet!
            // (On "ข้ามไปก่อน", nothing is persisted permanently, so refreshing brings it back!)
            if (!state.profile?.avatar_url && state.config?.picker_on_first_visit !== false) {
                openPicker();
            }
        } catch (e) {}
    }

    window.AvatarSystem = {
        openPicker, skipPicker, pickItem, shuffle,
        openCropperFromInput, renderCropPreview, applyCrop, closeCropper,
        confirmSelection,
        openAdminModal, closeAdminModal, switchAdminTab,
        handleAdminBatchUpload, toggleDefault, cycleUnlockRule,
        deleteAdminAvatar, useAsShopLogo, saveAdminSettings,
        resetCustomer,
        getState: () => state,
    };

    document.addEventListener('DOMContentLoaded', () => {
        fetchAndBoot();
        if ('BroadcastChannel' in window) {
            try {
                new BroadcastChannel('mala_avatar_sync_channel').onmessage = (ev) => {
                    if (ev?.data?.profile) {
                        state.profile = ev.data.profile;
                        if (ev.data.stats) state.stats = ev.data.stats;
                        applyCustomerAvatarBadgesToDom();
                    }
                };
            } catch (e) {}
        }
        window.addEventListener('message', (ev) => {
            if (ev?.data?.type === 'customer_avatar_updated' && ev.data.profile) {
                state.profile = ev.data.profile;
                if (ev.data.stats) state.stats = ev.data.stats;
                applyCustomerAvatarBadgesToDom();
            }
        });
    });
})();
</script>
@endif
