@extends('layouts.app', ['title' => 'จัดการบัญชี - ' . ($activeStoreBranding['name'] ?? 'TRUST.')])

@section('content')
@php
    $kitAssetVersion = max(
        (int) @filemtime(public_path('vendor/mala-finance-kit/index.html')),
        (int) @filemtime(public_path('vendor/mala-finance-kit/mala-finance.css')),
        (int) @filemtime(public_path('vendor/mala-finance-kit/mala-finance-data.js')),
        (int) @filemtime(public_path('vendor/mala-finance-kit/mala-pos-finance.js')),
        (int) @filemtime(public_path('vendor/mala-finance-kit/mala-accounting.js')),
        (int) @filemtime(public_path('vendor/mala-finance-kit/mala-overview.js'))
    ) ?: '5';
@endphp
<div class="w-full bg-[#f4f6fb]">
    <iframe
        id="mala-finance-kit-frame"
        src="{{ asset('vendor/mala-finance-kit/index.html') }}?v={{ $kitAssetVersion }}"
        title="จัดการบัญชี"
        class="w-full border-0 block bg-[#f4f6fb]"
        style="height: calc(100vh - 68px); min-height: 760px;"
    ></iframe>
</div>

<script>
    window.__MALA_TRUST_KIT_BOOT__ = @json($accountingBoot ?? [], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);

    (function () {
        const frame = document.getElementById('mala-finance-kit-frame');
        if (!frame) return;

        function pushTrustBoot() {
            const payload = window.__MALA_TRUST_KIT_BOOT__;
            if (!payload || typeof payload !== 'object') return;
            try {
                const win = frame.contentWindow;
                if (!win) return;
                if (win.MalaFinanceKit && typeof win.MalaFinanceKit.setTrustBoot === 'function') {
                    win.MalaFinanceKit.setTrustBoot(payload);
                }
                win.postMessage({ type: 'MALA_TRUST_KIT_BOOT', payload }, '*');
            } catch (e) {}
        }

        function syncFrameHeight() {
            if (frame.style.position === 'fixed') return;
            try {
                const doc = frame.contentDocument || frame.contentWindow?.document;
                if (!doc) return;
                const bodyRectH = doc.body ? Math.ceil(doc.body.getBoundingClientRect().height) : 0;
                const h = Math.max(
                    bodyRectH + 12,
                    window.innerHeight - 68
                );
                if (h > 0) {
                    frame.style.height = h + 'px';
                }
            } catch (e) {}
        }

        function setCaptureFullscreen(isOpen) {
            if (isOpen) {
                frame.dataset.prevStyle = frame.getAttribute('style') || 'height: calc(100vh - 68px); min-height: 760px;';
                frame.style.position = 'fixed';
                frame.style.inset = '0';
                frame.style.width = '100vw';
                frame.style.height = '100vh';
                frame.style.minHeight = '100vh';
                frame.style.zIndex = '999999';
                frame.style.background = '#09090b';
                document.documentElement.style.overflow = 'hidden';
                if (document.body) document.body.style.overflow = 'hidden';
            } else {
                frame.style.position = '';
                frame.style.inset = '';
                frame.style.width = '';
                frame.style.zIndex = '';
                frame.style.background = '';
                if (frame.dataset.prevStyle) {
                    frame.setAttribute('style', frame.dataset.prevStyle);
                } else {
                    frame.style.height = 'calc(100vh - 68px)';
                    frame.style.minHeight = '760px';
                }
                document.documentElement.style.overflow = '';
                if (document.body) document.body.style.overflow = '';
                syncFrameHeight();
            }
        }

        window.addEventListener('message', function (ev) {
            try {
                if (ev && ev.data && ev.data.type === 'MALA_TRUST_CAPTURE_FULLSCREEN') {
                    setCaptureFullscreen(Boolean(ev.data.open));
                }
            } catch (e) {}
        });

        frame.addEventListener('load', function () {
            pushTrustBoot();
            syncFrameHeight();
            try {
                const doc = frame.contentDocument || frame.contentWindow?.document;
                if (doc && doc.body && typeof ResizeObserver !== 'undefined') {
                    new ResizeObserver(syncFrameHeight).observe(doc.body);
                }
            } catch (e) {}
        });

        try {
            const doc = frame.contentDocument || frame.contentWindow?.document;
            if (doc && doc.readyState === 'complete' && doc.getElementById('pos-root')) {
                pushTrustBoot();
                syncFrameHeight();
            }
        } catch (e) {}

        window.addEventListener('resize', function () {
            if (frame.style.position !== 'fixed') syncFrameHeight();
        });
    })();
</script>
@endsection
