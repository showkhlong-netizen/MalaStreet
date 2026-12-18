<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $store->login_title ?: ('เข้าสู่ระบบ - ' . $store->name) }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body { font-family: 'Prompt', sans-serif; background-color: #0b0f19; }
    </style>
</head>
<body class="min-h-screen flex flex-col items-center justify-center px-4 py-8 text-slate-900 relative overflow-x-hidden">
@php
    $iconPaths = [
        'storefront' => 'M3 9l1.5-4.5A2 2 0 016.4 3h11.2a2 2 0 011.9 1.5L21 9M3 9v1a2 2 0 002 2 2 2 0 002-2 2 2 0 002 2 2 2 0 002-2 2 2 0 002 2 2 2 0 002-2 2 2 0 002 2 2 2 0 002-2V9m-1 3v7a2 2 0 01-2 2H6a2 2 0 01-2-2v-7m5 7v-5a1 1 0 011-1h4a1 1 0 011 1v5',
        'flame' => 'M12 3c.5 3.5-2 5.5-2 8.5a3 3 0 006 0c0-1.5-.8-3-1.5-4.5 2.5 1.5 4.5 4.2 4.5 7.5a7 7 0 11-14 0c0-4.2 2.8-8.2 7-11.5z',
        'utensils' => 'M7 3v7a3 3 0 003 3v8M7 3h0M10 3v7M17 3v18m0-18c2 0 3 2 3 4.5S19 12 17 12',
        'coffee' => 'M4 8h12v6a5 5 0 01-5 5H9a5 5 0 01-5-5V8zm12 1h2a2 2 0 010 4h-2M7 4v2m4-2v2m4-2v2',
        'camera' => 'M4 8h3l2-3h6l2 3h3a2 2 0 012 2v8a2 2 0 01-2 2H4a2 2 0 01-2-2v-8a2 2 0 012-2zm8 8a3.5 3.5 0 100-7 3.5 3.5 0 000 7z',
        'sparkles' => 'M12 3l1.8 4.2L18 9l-4.2 1.8L12 15l-1.8-4.2L6 9l4.2-1.8L12 3zm6 12l.9 2.1L21 18l-2.1.9L18 21l-.9-2.1L15 18l2.1-.9L18 15z',
        'shopping-bag' => 'M6 7h12l1 13H5L6 7zm3 0V5a3 3 0 016 0v2',
        'cpu' => 'M9 3v2m6-2v2M9 19v2m6-2v2M3 9h2m-2 6h2m14-6h2m-2 6h2M7 7h10v10H7V7zm3 3h4v4h-4v-4z',
    ];
    $iconPath = $iconPaths[$store->logo_icon] ?? $iconPaths['storefront'];
    $themeHex = $store->theme_color ?: '#D97706';
@endphp

    @if(!empty($store->watermark_logo_url))
        <div class="fixed inset-0 pointer-events-none select-none flex items-center justify-center overflow-hidden z-0" aria-hidden="true">
            <img src="{{ $store->watermark_logo_url }}" alt="" class="w-80 h-80 sm:w-[440px] sm:h-[440px] object-contain opacity-[0.07]">
        </div>
    @endif

    <div class="w-full max-w-md bg-white rounded-3xl shadow-2xl border border-slate-200 overflow-hidden relative z-10">
        <div class="h-2 w-full" style="background-color: {{ $themeHex }};"></div>

        @if(!empty($store->cover_image_url))
            <div class="w-full aspect-[5/2] overflow-hidden border-b border-slate-100 bg-slate-100">
                <img src="{{ $store->cover_image_url }}" alt="{{ $store->name }}" class="w-full h-full object-cover">
            </div>
        @endif

        <div class="p-6 sm:p-8 space-y-6 relative overflow-hidden">
            @if(!empty($store->watermark_logo_url))
                <img src="{{ $store->watermark_logo_url }}" alt="" aria-hidden="true"
                     class="pointer-events-none select-none absolute -right-6 -bottom-6 w-40 h-40 object-contain opacity-[0.06]">
            @endif

            {{-- Store Brand Header --}}
            <div class="text-center space-y-2.5 relative z-10">
                <div class="w-14 h-14 mx-auto rounded-2xl flex items-center justify-center border shadow-sm overflow-hidden"
                     style="background-color: {{ $themeHex }}15; border-color: {{ $themeHex }}40; color: {{ $themeHex }};">
                    @if(!empty($store->logo_url))
                        <img src="{{ $store->logo_url }}" alt="{{ $store->name }}" class="w-full h-full {{ !$store->is_primary ? 'object-contain bg-black p-1' : 'object-cover' }}">
                    @else
                        <svg class="w-7 h-7" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $iconPath }}" />
                        </svg>
                    @endif
                </div>

                <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] border mala-font-mid-bold"
                     style="background-color: {{ $themeHex }}12; border-color: {{ $themeHex }}35; color: {{ $themeHex }};">
                    <span>{{ $store->login_badge ?: $store->code }}</span>
                    <span>·</span>
                    <span>{{ $store->app_version }}</span>
                </div>

                <h1 class="text-xl sm:text-2xl text-slate-900 mala-font-max-bold tracking-tight">
                    {{ $store->login_title ?: ('เข้าสู่ระบบ - ' . $store->name) }}
                </h1>
                <p class="text-xs sm:text-sm text-slate-500 mala-font-thin">
                    {{ $store->login_subtitle ?: $store->tagline }}
                </p>
            </div>

            @if($store->status !== 'ACTIVE')
                <div class="rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-900 mala-font-bold flex items-center gap-2">
                    <svg class="w-4 h-4 shrink-0 text-amber-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86l-7.5 13A1 1 0 003.65 18h16.7a1 1 0 00.86-1.5l-7.5-13a1 1 0 00-1.72 0z" />
                    </svg>
                    <span>สถานะร้านปัจจุบัน: {{ $store->status }} (เฉพาะ Super Admin เท่านั้นที่เข้าตรวจสอบได้)</span>
                </div>
            @endif

            @if($errors->any())
                <div class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-800 mala-font-bold">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('mystore.store.login.submit', $store->slug) }}" class="space-y-4">
                @csrf

                <div>
                    <label for="store-login-email" class="block text-xs text-slate-700 mala-font-bold mb-1.5">อีเมลพนักงาน / ผู้ดูแลร้าน</label>
                    <input id="store-login-email" type="email" name="email" value="{{ old('email') }}" required autofocus
                           placeholder="user@store.com"
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm text-slate-900 mala-font-thin focus:border-slate-900 focus:ring-2 focus:ring-slate-900/15 outline-none">
                </div>

                <div>
                    <label for="store-login-password" class="block text-xs text-slate-700 mala-font-bold mb-1.5">รหัสผ่าน</label>
                    <input id="store-login-password" type="password" name="password" required
                           placeholder="••••••••"
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm text-slate-900 focus:border-slate-900 focus:ring-2 focus:ring-slate-900/15 outline-none">
                </div>

                <button type="submit"
                        class="w-full py-3 rounded-xl text-white text-sm mala-font-mid-bold shadow-lg transition hover:opacity-95 cursor-pointer"
                        style="background-color: {{ $themeHex }};">
                    เข้าสู่ระบบ {{ $store->short_name ?: $store->name }}
                </button>
            </form>

            <div class="pt-4 border-t border-slate-100 text-center space-y-2">
                @if(!$store->is_primary)
                    <div>
                        <a href="{{ route('login') }}"
                           class="inline-flex items-center gap-1.5 text-[11px] text-slate-600 hover:text-slate-900 mala-font-mid-bold transition-colors">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                            </svg>
                            <span>กลับหน้าร้านหลัก (หม่าล่าสตรีท / MyStore)</span>
                        </a>
                    </div>
                @endif
                <div class="text-[11px] text-slate-500 mala-font-thin">
                    {{ $store->address ?: 'ระบบร้านค้าแยกส่วนอิสระ' }}
                    @if($store->phone) · โทร {{ $store->phone }} @endif
                </div>
                <div class="text-[10px] text-slate-400 mala-font-thin font-mono">
                    Store ID: {{ $store->code }} · /s/{{ $store->slug }}
                </div>
            </div>
        </div>
    </div>

    <div class="mt-6 text-[11px] text-slate-500 mala-font-thin">
        © {{ date('Y') }} {{ $store->name }} · Powered by MyStore Isolated POS
    </div>
</body>
</html>
