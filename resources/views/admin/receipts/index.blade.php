@extends('layouts.app', ['title' => 'ระบบสแกนใบเสร็จ & แปลงต้นทุนต่อไม้ - หม่าล่าสตรีท'])

@section('content')
@php
    $isEmbedMode = request()->boolean('embed');
@endphp

@if($isEmbedMode)
<style>
    .pt-embed-compact-2 {
        zoom: 0.84;
    }
    .pt-embed-compact-2 .mx-auto {
        max-width: calc(1440px / 0.84) !important;
    }
</style>
@endif

<div class="min-h-screen bg-[#F7F8FB] {{ $isEmbedMode ? 'pb-6 pt-embed-compact-2' : 'pb-14' }}">
    @if(!$isEmbedMode)
    <!-- 1. HERO BANNER — RECEIPT SCANNER & YIELD CONVERSION -->
    <section class="relative w-full overflow-hidden bg-gradient-to-r from-[#430000] via-[#790000] to-[#3B0000] border-b border-[#5A060C] pt-5 pb-11 sm:pt-6 sm:pb-12">
        <!-- Warm radial glow -->
        <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(circle_at_62%_50%,rgba(245,0,67,0.32),transparent_62%)]"></div>

        <!-- Sizzling Mala Skewers Bowl Artwork in Center-Right background -->
        <div class="pointer-events-none hidden lg:flex absolute inset-y-0 right-[26%] xl:right-[28%] items-center justify-center opacity-95 select-none">
            <div class="relative">
                <div class="absolute inset-y-0 left-0 w-20 bg-gradient-to-r from-[#5D0000] to-transparent z-10"></div>
                <div class="absolute inset-y-0 right-0 w-20 bg-gradient-to-l from-[#550000] to-transparent z-10"></div>
                <img
                    src="{{ asset('assets/brand/hero-mala-bowl-clean.png') }}"
                    alt="หม่าล่าสตรีท"
                    class="h-[165px] w-auto object-cover"
                    onerror="this.style.display='none'"
                >
            </div>
        </div>

        <div class="relative z-10 max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-5">
                <!-- Left: Icon + Title + Subtitle -->
                <div class="flex items-start sm:items-center gap-4 max-w-2xl">
                    <div class="w-14 h-14 sm:w-15 sm:h-15 rounded-[18px] bg-[#FFF0F2] text-[#E90032] border border-white/90 shadow-lg flex items-center justify-center shrink-0">
                        <svg class="w-7 h-7 stroke-current" fill="none" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                    </div>
                    <div>
                        <h1 class="text-[22px] sm:text-[27px] font-bold text-white tracking-tight leading-snug drop-shadow-xs">
                            ระบบสแกนใบเสร็จ & แปลงต้นทุนต่อไม้
                        </h1>
                        <p class="text-[12.5px] sm:text-[13.5px] text-rose-100/90 font-normal mt-0.5 leading-relaxed">
                            สแกนใบเสร็จด้วยกล้องมือถือ/อัปโหลด, ตรวจจับเลขออเดอร์, อัปเดตราคาต้นทุน, และล็อกสูตรแปลงแพ็กเป็นไม้
                        </p>
                    </div>
                </div>

                <!-- Right: Action Button -->
                <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                    <a
                        href="{{ route('admin.receipts.price_tracker') }}"
                        class="h-[46px] px-5 rounded-[16px] bg-white hover:bg-[#FFF0F2] text-[#101828] hover:text-[#E90032] text-[13.5px] font-semibold shadow-md inline-flex items-center justify-center gap-2 transition-all"
                    >
                        <svg class="w-4 h-4 text-[#E90032] stroke-current" fill="none" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" />
                        </svg>
                        <span>ตรวจจับราคาขึ้นลง</span>
                    </a>
                </div>
            </div>
        </div>
    </section>
    @endif

    @include('admin.receipts._workspace', ['embeddedInPriceTracker' => $isEmbedMode])
</div>
@endsection
