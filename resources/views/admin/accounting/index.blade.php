@extends('layouts.app', ['title' => 'จัดการบัญชี - ' . ($activeStoreBranding['name'] ?? 'TRUST.')])

@section('content')
<div class="w-full bg-[#f4f6fb]">
    <iframe
        id="mala-finance-kit-frame"
        src="{{ asset('vendor/mala-finance-kit/index.html') }}"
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
                const h = Math.max(
                    doc.documentElement?.scrollHeight || 0,
                    doc.body?.scrollHeight || 0,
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
