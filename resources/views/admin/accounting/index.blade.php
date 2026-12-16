@extends('layouts.app', ['title' => 'จัดการบัญชี - ' . ($activeStoreBranding['name'] ?? 'TRUST.')])

@section('content')
<div class="w-full bg-[#f4f6fb]">
    <iframe
        id="mala-finance-kit-frame"
        src="{{ asset('vendor/mala-finance-kit/index.html') }}?v={{ @filemtime(public_path('vendor/mala-finance-kit/mala-finance.css')) ?: '2' }}"
        title="จัดการบัญชี"
        class="w-full border-0 block bg-[#f4f6fb]"
        style="height: calc(100vh - 68px); min-height: 760px;"
    ></iframe>
</div>

<script>
    (function () {
        const frame = document.getElementById('mala-finance-kit-frame');
        if (!frame) return;

        function syncFrameHeight() {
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

        frame.addEventListener('load', function () {
            syncFrameHeight();
            try {
                const doc = frame.contentDocument || frame.contentWindow?.document;
                if (doc && doc.body && typeof ResizeObserver !== 'undefined') {
                    new ResizeObserver(syncFrameHeight).observe(doc.body);
                }
            } catch (e) {}
        });

        window.addEventListener('resize', syncFrameHeight);
    })();
</script>
@endsection
