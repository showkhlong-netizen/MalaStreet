@props(['storeCtx' => null])
@php
    $ppCtx = $storeCtx ?? \App\Support\StorefrontHelper::resolveContext();
    $ppStoreParams = \App\Support\StorefrontHelper::storeQueryParams($ppCtx);
    $ppConfig = \App\Support\StorefrontHelper::getPromotionsConfig();
    $ppSlug = !empty($ppCtx['store_slug']) ? (string) $ppCtx['store_slug'] : 'main';
    $ppOrderUrl = route('online.index', $ppStoreParams);
    $ppListUrl = route('online.promotions.list', $ppStoreParams);
    $ppPayload = [
        'storeSlug' => $ppSlug,
        'orderUrl' => $ppOrderUrl,
        'listUrl' => $ppListUrl,
        'config' => $ppConfig,
    ];
@endphp

<!-- Auto Promo Popup Modal (Customer Pages) -->
<div id="promo-auto-popup-modal"
     class="hidden fixed inset-0 z-[105] bg-slate-950/75 backdrop-blur-[2px] flex flex-col items-center justify-center p-4"
     onclick="if (event.target === this) window.PromoPopup?.closePopup();">
    <div class="w-full max-w-[340px] sm:max-w-[370px] flex flex-col items-center gap-3.5">
        <div class="relative w-full rounded-[26px] bg-white shadow-2xl overflow-hidden border border-white/20">
            <!-- Poster Area (tap to view fullscreen & download) -->
            <div id="pp-poster-wrap"
                 onclick="window.PromoPopup?.openCurrentPoster();"
                 class="relative w-full bg-slate-950 cursor-zoom-in overflow-hidden flex items-center justify-center max-h-[56vh] min-h-[180px]">
                <img id="pp-poster-img"
                     src=""
                     alt="โปรโมชั่น"
                     class="w-full max-h-[56vh] object-contain select-none">
                <div id="pp-poster-fallback"
                     class="hidden w-full py-10 px-6 bg-gradient-to-br from-slate-950 via-slate-900 to-slate-800 text-white text-center flex-col items-center justify-center gap-2">
                    <div class="inline-flex items-center justify-center w-12 h-12 rounded-2xl bg-white/10 border border-white/15">
                        <svg class="w-6 h-6 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/>
                            <circle cx="7" cy="7" r="1.5" fill="currentColor" stroke="none"/>
                        </svg>
                    </div>
                    <div id="pp-fallback-badge" class="text-2xl font-black tracking-tight">ลดพิเศษ</div>
                </div>

                <!-- Discount Pill Overlay -->
                <span id="pp-discount-badge"
                      class="absolute top-3 left-3 px-2.5 py-1 rounded-full bg-slate-950/90 text-white text-[11px] font-black border border-white/25 shadow-md">
                    โปรโมชั่น
                </span>

                <!-- Zoom hint on poster -->
                <span id="pp-zoom-hint"
                      class="hidden absolute bottom-2.5 right-2.5 px-2 py-1 rounded-full bg-black/65 text-white text-[9.5px] font-semibold inline-flex items-center gap-1 backdrop-blur-xs">
                    <svg class="w-3 h-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="11" cy="11" r="7"/>
                        <path d="m21 21-4.35-4.35M11 8v6M8 11h6"/>
                    </svg>
                    <span>แตะดู/บันทึกภาพ</span>
                </span>

                <!-- Multi-promo prev/next -->
                <button type="button"
                        id="pp-btn-prev"
                        onclick="event.stopPropagation(); window.PromoPopup?.step(-1);"
                        aria-label="โปรโมชั่นก่อนหน้า"
                        class="hidden absolute left-2 top-1/2 -translate-y-1/2 w-8 h-8 rounded-full bg-black/55 hover:bg-black/75 text-white flex items-center justify-center cursor-pointer transition">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M15 18l-6-6 6-6"/></svg>
                </button>
                <button type="button"
                        id="pp-btn-next"
                        onclick="event.stopPropagation(); window.PromoPopup?.step(1);"
                        aria-label="โปรโมชั่นถัดไป"
                        class="hidden absolute right-2 top-1/2 -translate-y-1/2 w-8 h-8 rounded-full bg-black/55 hover:bg-black/75 text-white flex items-center justify-center cursor-pointer transition">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M9 18l6-6-6-6"/></svg>
                </button>
            </div>

            <!-- Text & Action Footer -->
            <div class="p-3.5 space-y-2.5 bg-white">
                <div class="min-w-0">
                    <div id="pp-title" class="text-[14px] font-extrabold text-slate-950 leading-snug">โปรโมชั่นพิเศษ</div>
                    <div id="pp-desc" class="text-[11px] text-slate-500 mt-0.5 line-clamp-2"></div>
                    <div class="mt-1.5 flex items-center gap-1.5 flex-wrap text-[10px] text-slate-600">
                        <span id="pp-code-chip" class="px-2 py-0.5 rounded-md bg-slate-100 border border-slate-200 font-mono font-bold text-slate-900">CODE</span>
                        <span id="pp-meta-chip" class="text-slate-500"></span>
                    </div>
                </div>

                <div id="pp-dots" class="hidden flex items-center justify-center gap-1.5"></div>

                <button type="button"
                        id="pp-claim-btn"
                        onclick="window.PromoPopup?.claimCurrent();"
                        class="w-full py-2.5 rounded-xl bg-slate-950 hover:bg-slate-800 active:scale-[0.99] text-white text-xs font-extrabold flex items-center justify-center gap-1.5 cursor-pointer transition shadow-sm">
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M20 12v7a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2v-7"/>
                        <path d="M2 7h20v5H2zM12 22V7"/>
                    </svg>
                    <span id="pp-claim-btn-label">เก็บคูปอง / ใช้เลย</span>
                </button>
            </div>
        </div>

        <!-- Prominent Bottom Circular Close Icon (Requested) -->
        <button type="button"
                id="pp-bottom-close-btn"
                onclick="window.PromoPopup?.closePopup();"
                aria-label="ปิดหน้าต่างโปรโมชั่น"
                class="w-11 h-11 rounded-full bg-white/15 hover:bg-white/25 active:scale-95 text-white border border-white/50 backdrop-blur-md flex items-center justify-center cursor-pointer shadow-xl transition">
            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M18 6L6 18M6 6l12 12"/>
            </svg>
        </button>
    </div>
</div>

<!-- Fullscreen Poster Viewer Modal (Tap Poster -> View & Save) -->
<div id="promo-poster-viewer-modal"
     class="hidden fixed inset-0 z-[130] bg-black/95 flex flex-col items-center justify-between p-4"
     onclick="if (event.target === this) window.PromoPopup?.closePoster();">
    <div class="w-full max-w-[480px] flex items-center justify-between gap-2 text-white">
        <div id="pp-viewer-title" class="text-xs font-bold truncate">โปสเตอร์โปรโมชั่น</div>
        <button type="button"
                onclick="window.PromoPopup?.closePoster();"
                aria-label="ปิดภาพโปสเตอร์"
                class="w-9 h-9 rounded-full bg-white/15 hover:bg-white/25 text-white flex items-center justify-center cursor-pointer shrink-0">
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6L6 18M6 6l12 12"/></svg>
        </button>
    </div>

    <div class="flex-1 w-full flex items-center justify-center py-3 overflow-hidden" onclick="if (event.target === this) window.PromoPopup?.closePoster();">
        <img id="pp-viewer-img"
             src=""
             alt="โปสเตอร์โปรโมชั่น"
             class="max-w-full max-h-[78vh] object-contain rounded-xl shadow-2xl select-none">
    </div>

    <div class="w-full max-w-[420px] flex items-center gap-2">
        <a id="pp-viewer-download"
           href="#"
           download="promo-poster.jpg"
           class="flex-1 py-2.5 rounded-xl bg-white hover:bg-slate-100 text-slate-950 text-xs font-extrabold inline-flex items-center justify-center gap-1.5 cursor-pointer shadow-lg transition">
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                <polyline points="7 10 12 15 17 10"/>
                <line x1="12" y1="15" x2="12" y2="3"/>
            </svg>
            <span>บันทึกรูปโปสเตอร์</span>
        </a>
        <button type="button"
                onclick="window.PromoPopup?.closePoster();"
                class="px-4 py-2.5 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold cursor-pointer">
            ปิด
        </button>
    </div>
</div>

<script>
(() => {
    const INIT = @json($ppPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
    const SESSION_KEY = 'promo_popup_opened_' + (INIT.storeSlug || 'main');
    const LAST_SHOWN_KEY = 'promo_popup_last_shown_' + (INIT.storeSlug || 'main');

    let config = INIT.config || {};
    let currentIndex = 0;
    let intervalTimer = null;

    function getPopupList() {
        const list = Array.isArray(config.popup_promotions) ? config.popup_promotions : [];
        return list;
    }

    function formatDiscountBadge(p) {
        if (!p) return 'โปรโมชั่น';
        const val = Number(p.discount_value || 0);
        if (p.discount_type === 'percent') {
            const clean = Number.isInteger(val) ? val : val.toFixed(1).replace(/\.0$/, '');
            return `ลด ${clean}%`;
        }
        return `ลด ฿${Math.round(val)}`;
    }

    function renderSlide() {
        const list = getPopupList();
        if (list.length === 0) return false;
        currentIndex = ((currentIndex % list.length) + list.length) % list.length;
        const p = list[currentIndex];

        const img = document.getElementById('pp-poster-img');
        const fallback = document.getElementById('pp-poster-fallback');
        const fallbackBadge = document.getElementById('pp-fallback-badge');
        const zoomHint = document.getElementById('pp-zoom-hint');
        const badge = document.getElementById('pp-discount-badge');
        const title = document.getElementById('pp-title');
        const desc = document.getElementById('pp-desc');
        const codeChip = document.getElementById('pp-code-chip');
        const metaChip = document.getElementById('pp-meta-chip');
        const btnPrev = document.getElementById('pp-btn-prev');
        const btnNext = document.getElementById('pp-btn-next');
        const dots = document.getElementById('pp-dots');

        const badgeText = formatDiscountBadge(p);
        if (badge) badge.textContent = badgeText;
        if (fallbackBadge) fallbackBadge.textContent = badgeText;

        if (p.poster_url) {
            if (img) {
                img.src = p.poster_url;
                img.classList.remove('hidden');
            }
            if (fallback) {
                fallback.classList.add('hidden');
                fallback.classList.remove('flex');
            }
            if (zoomHint) zoomHint.classList.remove('hidden');
        } else {
            if (img) {
                img.removeAttribute('src');
                img.classList.add('hidden');
            }
            if (fallback) {
                fallback.classList.remove('hidden');
                fallback.classList.add('flex');
            }
            if (zoomHint) zoomHint.classList.add('hidden');
        }

        if (title) title.textContent = p.title || 'โปรโมชั่นพิเศษ';
        if (desc) desc.textContent = p.description || '';
        if (codeChip) codeChip.textContent = p.code || '-';

        const metaParts = [];
        if (Number(p.min_order_amount || 0) > 0) {
            metaParts.push('ขั้นต่ำ ฿' + Math.round(Number(p.min_order_amount)));
        }
        if (p.discount_type === 'percent' && Number(p.max_discount_baht || 0) > 0) {
            metaParts.push('สูงสุด ฿' + Math.round(Number(p.max_discount_baht)));
        }
        if (p.apply_scope === 'selected' && Array.isArray(p.product_ids) && p.product_ids.length > 0) {
            metaParts.push(`เฉพาะ ${p.product_ids.length} เมนู`);
        }
        if (p.end_date) {
            metaParts.push('ถึง ' + p.end_date);
        }
        if (metaChip) metaChip.textContent = metaParts.join(' • ');

        const multi = list.length > 1;
        if (btnPrev) btnPrev.classList.toggle('hidden', !multi);
        if (btnNext) btnNext.classList.toggle('hidden', !multi);
        if (dots) {
            dots.classList.toggle('hidden', !multi);
            dots.innerHTML = multi
                ? list.map((_, idx) => `<button type="button" onclick="window.PromoPopup.goTo(${idx})" class="h-1.5 rounded-full transition-all cursor-pointer ${idx === currentIndex ? 'w-5 bg-slate-950' : 'w-1.5 bg-slate-300'}"></button>`).join('')
                : '';
        }
        return true;
    }

    function markShownNow() {
        try {
            sessionStorage.setItem(SESSION_KEY, '1');
            localStorage.setItem(LAST_SHOWN_KEY, String(Date.now()));
        } catch (e) {}
    }

    function isManagerOpen() {
        const mgr = document.getElementById('promo-manager-modal');
        return mgr && !mgr.classList.contains('hidden');
    }

    function openPopup(startIdx = 0) {
        if (isManagerOpen()) return false;
        const list = getPopupList();
        if (list.length === 0) return false;
        currentIndex = startIdx;
        if (!renderSlide()) return false;
        const modal = document.getElementById('promo-auto-popup-modal');
        if (!modal) return false;
        modal.classList.remove('hidden');
        markShownNow();
        return true;
    }

    function closePopup() {
        document.getElementById('promo-auto-popup-modal')?.classList.add('hidden');
        try { localStorage.setItem(LAST_SHOWN_KEY, String(Date.now())); } catch (e) {}
    }

    function step(delta) {
        currentIndex += delta;
        renderSlide();
    }

    function goTo(idx) {
        currentIndex = idx;
        renderSlide();
    }

    function openPoster(url, titleText = 'โปสเตอร์โปรโมชั่น') {
        if (!url) return;
        const modal = document.getElementById('promo-poster-viewer-modal');
        const img = document.getElementById('pp-viewer-img');
        const titleEl = document.getElementById('pp-viewer-title');
        const dl = document.getElementById('pp-viewer-download');
        if (!modal || !img) return;
        img.src = url;
        if (titleEl) titleEl.textContent = titleText || 'โปสเตอร์โปรโมชั่น';
        if (dl) {
            if (url.startsWith('data:')) {
                dl.href = url;
            } else {
                const sep = url.includes('?') ? '&' : '?';
                dl.href = url + sep + 'download=1';
            }
            const safeName = (String(titleText || 'promo-poster').replace(/[^a-zA-Z0-9ก-๙_-]+/g, '_').slice(0, 40) || 'promo-poster') + '.jpg';
            dl.setAttribute('download', safeName);
        }
        modal.classList.remove('hidden');
    }

    function openCurrentPoster() {
        const list = getPopupList();
        const p = list[currentIndex];
        if (p && p.poster_url) {
            openPoster(p.poster_url, p.title || p.code || 'โปสเตอร์โปรโมชั่น');
        }
    }

    function closePoster() {
        document.getElementById('promo-poster-viewer-modal')?.classList.add('hidden');
    }

    function claimCurrent() {
        const list = getPopupList();
        const p = list[currentIndex];
        if (!p || !p.code) {
            closePopup();
            return;
        }
        const code = String(p.code).toUpperCase();
        try {
            localStorage.setItem('trust_pending_coupon', code);
        } catch (e) {}
        closePopup();
        if (typeof window.claimAndApplyCoupon === 'function') {
            window.claimAndApplyCoupon(code);
        } else {
            window.location.href = INIT.orderUrl;
        }
    }

    function isPopupVisible() {
        const m = document.getElementById('promo-auto-popup-modal');
        return m && !m.classList.contains('hidden');
    }

    function maybeAutoTriggerOnLoad() {
        if (window.__AVATAR_PICKER_ACTIVE__) return;
        if (!config.popup_enabled) return;
        if (getPopupList().length === 0) return;

        let alreadyOpened = false;
        let lastShown = 0;
        try {
            alreadyOpened = sessionStorage.getItem(SESSION_KEY) === '1';
            lastShown = Number(localStorage.getItem(LAST_SHOWN_KEY) || 0);
        } catch (e) {}

        const intervalMs = Math.max(1, Number(config.popup_interval_minutes || 5)) * 60000;
        const shouldOpenNow = (config.popup_on_open && !alreadyOpened)
            || (config.popup_interval_enabled && lastShown > 0 && (Date.now() - lastShown) >= intervalMs);

        if (shouldOpenNow) {
            setTimeout(() => {
                if (!isPopupVisible() && !isManagerOpen()) openPopup(0);
            }, 450);
        }
    }

    function restartIntervalWatcher() {
        if (intervalTimer) {
            clearInterval(intervalTimer);
            intervalTimer = null;
        }
        if (!config.popup_enabled || !config.popup_interval_enabled) return;
        intervalTimer = setInterval(() => {
            if (window.__AVATAR_PICKER_ACTIVE__) return;
            if (document.hidden || isPopupVisible() || isManagerOpen()) return;
            if (getPopupList().length === 0) return;
            const intervalMs = Math.max(1, Number(config.popup_interval_minutes || 5)) * 60000;
            let lastShown = 0;
            try {
                lastShown = Number(localStorage.getItem(LAST_SHOWN_KEY) || 0);
            } catch (e) {}
            if (lastShown === 0) {
                try { localStorage.setItem(LAST_SHOWN_KEY, String(Date.now())); } catch (e) {}
                return;
            }
            if ((Date.now() - lastShown) >= intervalMs) {
                openPopup(0);
            }
        }, 15000);
    }

    function updateConfig(nextConfig) {
        if (!nextConfig || typeof nextConfig !== 'object') return;
        config = nextConfig;
        restartIntervalWatcher();
        if (typeof window.onPromoConfigUpdated === 'function') {
            window.onPromoConfigUpdated(config);
        }
    }

    async function refreshFromServer() {
        try {
            const res = await fetch(INIT.listUrl, { headers: { 'Accept': 'application/json' } });
            if (!res.ok) return;
            const json = await res.json();
            if (json && json.success && json.config) {
                updateConfig(json.config);
            }
        } catch (e) {}
    }

    window.PromoPopup = {
        openPopup,
        closePopup,
        openPoster,
        openCurrentPoster,
        closePoster,
        claimCurrent,
        step,
        goTo,
        updateConfig,
        refreshFromServer,
        getConfig: () => config,
    };

    document.addEventListener('DOMContentLoaded', () => {
        maybeAutoTriggerOnLoad();
        restartIntervalWatcher();
        if ('BroadcastChannel' in window) {
            try {
                const ch = new BroadcastChannel('mala_promo_sync_channel');
                ch.onmessage = (ev) => {
                    if (ev?.data?.config) updateConfig(ev.data.config);
                    else refreshFromServer();
                };
            } catch (e) {}
        }
    });
})();
</script>
