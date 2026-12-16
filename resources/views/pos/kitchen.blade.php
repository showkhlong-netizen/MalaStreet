@extends('layouts.app', ['title' => 'จอครัว (KDS) - ร้านหม่าล่าสตรีท'])

@section('content')
<style>
    .no-scrollbar::-webkit-scrollbar { display: none; }
    .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
    #kitchen-main-orders-area {
        padding-left: 5%;
        padding-right: 0.75rem;
        padding-top: 0.65rem;
        padding-bottom: 1.5rem;
    }
    #kitchen-left-scale-wrap {
        zoom: 0.86;
    }
    #kitchen-orders-grid {
        overflow-anchor: none;
    }
    #kitchen-side-chat-panel {
        transition: width 280ms cubic-bezier(0.22, 1, 0.36, 1), transform 280ms cubic-bezier(0.22, 1, 0.36, 1), opacity 220ms ease;
        overflow-anchor: none;
    }
    @media (min-width: 1280px) {
        #kitchen-side-chat-panel {
            position: sticky;
            top: var(--app-header-h, 80px);
            height: calc(100vh - var(--app-header-h, 80px));
            align-self: flex-start;
        }
        #kitchen-side-chat-panel[data-collapsed="true"] {
            width: 0 !important;
            min-width: 0 !important;
            border-left-width: 0 !important;
            transform: translateX(100%) !important;
            opacity: 0 !important;
            pointer-events: none !important;
            box-shadow: none !important;
        }
    }
    @media (max-width: 1279px) {
        #kitchen-side-chat-panel[data-collapsed="true"] {
            display: none !important;
        }
    }
    #kitchen-orders-grid[data-cols="4"] .kitchen-card-banner,
    #kitchen-history-orders-grid[data-cols="4"] .kitchen-card-banner {
        height: 9rem;
    }
    #kitchen-orders-grid[data-cols="5"] .kitchen-card-banner,
    #kitchen-history-orders-grid[data-cols="5"] .kitchen-card-banner {
        height: 8rem;
    }
    #kitchen-orders-grid[data-cols="5"] .kitchen-card-mascot,
    #kitchen-history-orders-grid[data-cols="5"] .kitchen-card-mascot {
        width: 5rem;
        height: 5rem;
    }
    #kitchen-orders-grid[data-cols="4"] .kitchen-card-sheet,
    #kitchen-history-orders-grid[data-cols="4"] .kitchen-card-sheet {
        padding: 0.5rem 0.85rem 0.8rem;
    }
    #kitchen-orders-grid[data-cols="5"] .kitchen-card-sheet,
    #kitchen-history-orders-grid[data-cols="5"] .kitchen-card-sheet {
        padding: 0.45rem 0.65rem 0.7rem;
    }
    #kitchen-orders-grid[data-cols="4"] [data-tl-title],
    #kitchen-history-orders-grid[data-cols="4"] [data-tl-title] {
        font-size: 15px !important;
    }
    #kitchen-orders-grid[data-cols="5"] [data-tl-title],
    #kitchen-history-orders-grid[data-cols="5"] [data-tl-title] {
        font-size: 13.5px !important;
    }
    #kitchen-orders-grid[data-cols="5"] [data-tl-subtitle],
    #kitchen-history-orders-grid[data-cols="5"] [data-tl-subtitle] {
        font-size: 10px !important;
    }
    #kitchen-orders-grid[data-cols="5"] .kitchen-card-store-title,
    #kitchen-history-orders-grid[data-cols="5"] .kitchen-card-store-title {
        font-size: 12.5px !important;
        margin-bottom: 0.45rem !important;
    }
    #kitchen-orders-grid[data-cols="5"] .kitchen-card-totals,
    #kitchen-history-orders-grid[data-cols="5"] .kitchen-card-totals {
        font-size: 11px !important;
    }
    #kitchen-orders-grid[data-cols="5"] .kitchen-card-footer,
    #kitchen-history-orders-grid[data-cols="5"] .kitchen-card-footer {
        padding: 0.4rem !important;
        gap: 0.25rem !important;
    }
    #kitchen-orders-grid[data-cols="5"] .kitchen-card-btn,
    #kitchen-history-orders-grid[data-cols="5"] .kitchen-card-btn {
        padding-left: 0.35rem !important;
        padding-right: 0.35rem !important;
        font-size: 9.5px !important;
        height: 1.9rem !important;
    }
    #kitchen-orders-grid[data-cols="5"] .kitchen-card-icon-btn,
    #kitchen-history-orders-grid[data-cols="5"] .kitchen-card-icon-btn {
        width: 1.9rem !important;
        height: 1.9rem !important;
        padding: 0 !important;
    }

    /* Proportional 1:1.5 compact card silhouette + isolated row height (scaled down 1 level) */
    #kitchen-orders-grid .kitchen-order-card,
    #kitchen-history-orders-grid .kitchen-order-card {
        container-type: inline-size;
    }
    #kitchen-orders-grid .kitchen-order-card[data-expanded="false"],
    #kitchen-history-orders-grid .kitchen-order-card[data-expanded="false"] {
        aspect-ratio: 2 / 3;
    }
    #kitchen-orders-grid .kitchen-order-card[data-expanded="true"],
    #kitchen-history-orders-grid .kitchen-order-card[data-expanded="true"] {
        aspect-ratio: auto !important;
    }
    #kitchen-orders-grid .kitchen-order-card[data-expanded="true"] .kitchen-card-items-wrap,
    #kitchen-history-orders-grid .kitchen-order-card[data-expanded="true"] .kitchen-card-items-wrap {
        overflow: visible !important;
        flex: none !important;
    }
    #kitchen-orders-grid .kitchen-order-card[data-expanded="true"] .kitchen-card-fade-mask,
    #kitchen-history-orders-grid .kitchen-order-card[data-expanded="true"] .kitchen-card-fade-mask {
        display: none !important;
    }
    #kitchen-orders-grid .kitchen-order-card[data-expanded="false"] .kitchen-card-banner,
    #kitchen-history-orders-grid .kitchen-order-card[data-expanded="false"] .kitchen-card-banner {
        height: clamp(56px, 29.5cqw, 129px) !important;
    }
    #kitchen-orders-grid .kitchen-order-card[data-expanded="false"] .kitchen-card-banner-topbar,
    #kitchen-history-orders-grid .kitchen-order-card[data-expanded="false"] .kitchen-card-banner-topbar {
        padding-top: clamp(4.5px, 1.9cqw, 10px) !important;
        padding-left: clamp(5.5px, 2.3cqw, 9px) !important;
        padding-right: clamp(5.5px, 2.3cqw, 9px) !important;
    }
    #kitchen-orders-grid .kitchen-order-card[data-expanded="false"] .kitchen-card-banner-topbar > button,
    #kitchen-history-orders-grid .kitchen-order-card[data-expanded="false"] .kitchen-card-banner-topbar > button {
        width: clamp(21px, 7.2cqw, 28px) !important;
        height: clamp(21px, 7.2cqw, 28px) !important;
    }
    #kitchen-orders-grid .kitchen-order-card[data-expanded="false"] .kitchen-card-banner-topbar > div,
    #kitchen-orders-grid .kitchen-order-card[data-expanded="false"] .kitchen-card-banner-topbar > div span,
    #kitchen-history-orders-grid .kitchen-order-card[data-expanded="false"] .kitchen-card-banner-topbar > div,
    #kitchen-history-orders-grid .kitchen-order-card[data-expanded="false"] .kitchen-card-banner-topbar > div span {
        font-size: clamp(9px, 2.85cqw, 11.2px) !important;
    }
    #kitchen-orders-grid .kitchen-order-card[data-expanded="false"] .kitchen-card-mascot-wrap,
    #kitchen-history-orders-grid .kitchen-order-card[data-expanded="false"] .kitchen-card-mascot-wrap {
        margin-top: clamp(-13px, -3.1cqw, -5.5px) !important;
    }
    #kitchen-orders-grid .kitchen-order-card[data-expanded="false"] .kitchen-card-mascot,
    #kitchen-history-orders-grid .kitchen-order-card[data-expanded="false"] .kitchen-card-mascot {
        width: clamp(39px, 20.2cqw, 84px) !important;
        height: clamp(39px, 20.2cqw, 84px) !important;
    }
    #kitchen-orders-grid .kitchen-order-card[data-expanded="false"] [data-tl-step] svg,
    #kitchen-history-orders-grid .kitchen-order-card[data-expanded="false"] [data-tl-step] svg {
        width: clamp(14px, 4.9cqw, 20.5px) !important;
        height: clamp(14px, 4.9cqw, 20.5px) !important;
    }
    #kitchen-orders-grid .kitchen-order-card[data-expanded="false"] [data-tl-step="1"],
    #kitchen-history-orders-grid .kitchen-order-card[data-expanded="false"] [data-tl-step="1"] {
        width: clamp(15px, 5.3cqw, 22px) !important;
        height: clamp(15px, 5.3cqw, 22px) !important;
        font-size: clamp(8.8px, 2.65cqw, 10.5px) !important;
    }
    #kitchen-orders-grid .kitchen-order-card[data-expanded="false"] .kitchen-card-sheet,
    #kitchen-history-orders-grid .kitchen-order-card[data-expanded="false"] .kitchen-card-sheet {
        margin-top: clamp(-13px, -3.2cqw, -6.5px) !important;
        padding: clamp(4.5px, 1.75cqw, 9px) clamp(7.5px, 3.1cqw, 14.5px) 0 !important;
    }
    #kitchen-orders-grid .kitchen-order-card[data-expanded="false"] .kitchen-card-handle,
    #kitchen-history-orders-grid .kitchen-order-card[data-expanded="false"] .kitchen-card-handle {
        margin-bottom: clamp(2.5px, 1.3cqw, 7px) !important;
        width: clamp(22px, 9.5cqw, 37px);
    }
    #kitchen-orders-grid .kitchen-order-card[data-expanded="false"] [data-tl-title],
    #kitchen-history-orders-grid .kitchen-order-card[data-expanded="false"] [data-tl-title] {
        font-size: clamp(11px, 4.15cqw, 15px) !important;
        line-height: 1.15 !important;
    }
    #kitchen-orders-grid .kitchen-order-card[data-expanded="false"] [data-tl-subtitle],
    #kitchen-history-orders-grid .kitchen-order-card[data-expanded="false"] [data-tl-subtitle] {
        font-size: clamp(8.8px, 2.85cqw, 10.8px) !important;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    #kitchen-orders-grid .kitchen-order-card[data-expanded="false"] [data-order-timeline] > div:nth-child(3),
    #kitchen-history-orders-grid .kitchen-order-card[data-expanded="false"] [data-order-timeline] > div:nth-child(3) {
        margin-top: clamp(3px, 1.4cqw, 8px) !important;
        margin-bottom: clamp(3px, 1.3cqw, 7px) !important;
    }
    #kitchen-orders-grid .kitchen-order-card[data-expanded="false"] .kitchen-card-divider,
    #kitchen-history-orders-grid .kitchen-order-card[data-expanded="false"] .kitchen-card-divider {
        margin-top: clamp(3px, 1.3cqw, 7px) !important;
        margin-bottom: clamp(3px, 1.3cqw, 7px) !important;
    }
    #kitchen-orders-grid .kitchen-order-card[data-expanded="false"] .kitchen-card-store-title,
    #kitchen-history-orders-grid .kitchen-order-card[data-expanded="false"] .kitchen-card-store-title {
        font-size: clamp(10px, 3.4cqw, 12.8px) !important;
        margin-bottom: clamp(2px, 0.95cqw, 5.5px) !important;
    }
    #kitchen-orders-grid .kitchen-order-card[data-expanded="false"] .kitchen-card-totals,
    #kitchen-history-orders-grid .kitchen-order-card[data-expanded="false"] .kitchen-card-totals {
        font-size: clamp(9px, 2.95cqw, 11.2px) !important;
    }
    #kitchen-orders-grid .kitchen-order-card[data-expanded="false"] .kitchen-card-totals > * + *,
    #kitchen-history-orders-grid .kitchen-order-card[data-expanded="false"] .kitchen-card-totals > * + * {
        margin-top: clamp(2px, 0.75cqw, 3.8px) !important;
    }
    #kitchen-orders-grid .kitchen-order-card[data-expanded="false"] .kitchen-card-toggle-wrap,
    #kitchen-history-orders-grid .kitchen-order-card[data-expanded="false"] .kitchen-card-toggle-wrap {
        padding-top: clamp(2.5px, 1.1cqw, 5.5px) !important;
        padding-bottom: clamp(3.5px, 1.4cqw, 7px) !important;
    }
    #kitchen-orders-grid .kitchen-order-card[data-expanded="false"] .kitchen-card-more-btn,
    #kitchen-history-orders-grid .kitchen-order-card[data-expanded="false"] .kitchen-card-more-btn {
        padding-top: clamp(2.8px, 1.2cqw, 5.5px) !important;
        padding-bottom: clamp(2.8px, 1.2cqw, 5.5px) !important;
        font-size: clamp(9.5px, 2.95cqw, 11px) !important;
    }
    #kitchen-orders-grid .kitchen-order-card[data-expanded="false"] .kitchen-card-footer,
    #kitchen-history-orders-grid .kitchen-order-card[data-expanded="false"] .kitchen-card-footer {
        padding: clamp(4.5px, 1.75cqw, 9px) clamp(5.5px, 2.3cqw, 11px) !important;
    }
    #kitchen-orders-grid .kitchen-order-card[data-expanded="false"] .kitchen-card-btn,
    #kitchen-history-orders-grid .kitchen-order-card[data-expanded="false"] .kitchen-card-btn {
        height: clamp(26px, 8.3cqw, 33px) !important;
        font-size: clamp(9.5px, 2.85cqw, 11px) !important;
    }
    #kitchen-orders-grid .kitchen-order-card[data-expanded="false"] .kitchen-card-icon-btn,
    #kitchen-history-orders-grid .kitchen-order-card[data-expanded="false"] .kitchen-card-icon-btn {
        width: clamp(26px, 8.3cqw, 33px) !important;
        height: clamp(26px, 8.3cqw, 33px) !important;
    }
    .kitchen-push-btn {
        position: relative;
        overflow: hidden;
        user-select: none;
        -webkit-tap-highlight-color: transparent;
        transition: transform 150ms cubic-bezier(0.22, 1, 0.36, 1),
                    box-shadow 150ms cubic-bezier(0.22, 1, 0.36, 1),
                    background-color 160ms ease,
                    border-color 160ms ease,
                    opacity 160ms ease;
        will-change: transform, box-shadow;
    }
    .kitchen-push-btn-solid,
    .kitchen-push-btn-dark {
        box-shadow: 0 3px 0 rgba(15, 23, 42, 0.22), 0 4px 10px -2px rgba(15, 23, 42, 0.14);
    }
    .kitchen-push-btn-light {
        box-shadow: 0 2.5px 0 rgba(148, 163, 184, 0.42), 0 2px 6px rgba(15, 23, 42, 0.06);
    }
    @media (hover: hover) {
        .kitchen-push-btn:hover:not(:disabled) {
            transform: translateY(-1px);
        }
    }
    .kitchen-push-btn:active:not(:disabled),
    .kitchen-push-btn.is-pressed:not(:disabled) {
        transform: translateY(2px) scale(0.965) !important;
        box-shadow: 0 1px 0 rgba(15, 23, 42, 0.2), inset 0 2px 4px rgba(0, 0, 0, 0.16) !important;
    }
    .kitchen-push-btn::after {
        content: '';
        position: absolute;
        inset: 0;
        background: radial-gradient(circle at center, rgba(255, 255, 255, 0.36) 0%, rgba(255, 255, 255, 0) 68%);
        opacity: 0;
        transform: scale(0.45);
        transition: opacity 280ms ease, transform 280ms cubic-bezier(0.22, 1, 0.36, 1);
        pointer-events: none;
    }
    .kitchen-push-btn:active:not(:disabled)::after,
    .kitchen-push-btn.is-pressed:not(:disabled)::after {
        opacity: 1;
        transform: scale(1.35);
        transition: none;
    }
    .kitchen-card-footer-morph {
        animation: kitchenFooterSmoothIn 200ms cubic-bezier(0.22, 1, 0.36, 1);
    }
    @keyframes kitchenFooterSmoothIn {
        from { opacity: 0.65; transform: translateY(3px) scale(0.985); }
        to { opacity: 1; transform: translateY(0) scale(1); }
    }
    .kitchen-channel-tab {
        outline: none !important;
    }
    .kitchen-tab-active {
        box-shadow: 0 3px 0 rgba(15, 23, 42, 0.24), 0 4px 10px -2px rgba(15, 23, 42, 0.16);
    }
    .kitchen-tab-idle {
        box-shadow: 0 2px 0 rgba(148, 163, 184, 0.32), 0 1px 3px rgba(15, 23, 42, 0.05);
    }
    @keyframes kdsHistorySlideFromRight {
        from { opacity: 0.25; transform: translateX(34px); }
        to { opacity: 1; transform: translateX(0); }
    }
    @keyframes kdsHistorySlideFromLeft {
        from { opacity: 0.25; transform: translateX(-34px); }
        to { opacity: 1; transform: translateX(0); }
    }
    .kds-history-slide-next {
        animation: kdsHistorySlideFromRight 260ms cubic-bezier(0.22, 1, 0.36, 1);
    }
    .kds-history-slide-prev {
        animation: kdsHistorySlideFromLeft 260ms cubic-bezier(0.22, 1, 0.36, 1);
    }
</style>
<div class="flex-1 bg-slate-100/70 text-slate-800 overflow-x-clip relative">
    <div id="kitchen-layout-shell" class="w-full flex flex-col xl:flex-row items-stretch xl:items-start">
        
        <!-- LEFT: KITCHEN DISPLAY (ขยายเต็มหน้าต่างเมื่อพับแถบแชทขวา พร้อมระยะห่างซ้าย 5% และสเกลกระชับ) -->
        <div class="flex-1 min-w-0 w-full transition-all duration-300" id="kitchen-main-orders-area">
            <div id="kitchen-left-scale-wrap" class="space-y-2.5">
        
        @php
            $renderPlatformLogo = function (?string $plat, string $boxCls = 'w-5 h-5 rounded-md', string $iconCls = 'w-3.5 h-3.5'): string {
                $k = strtolower(trim((string) $plat));
                return match ($k) {
                    'grabfood' => '<span class="inline-flex items-center justify-center shrink-0 '.$boxCls.' bg-[#00B14F] text-white shadow-2xs" title="GrabFood"><svg class="'.$iconCls.'" viewBox="0 0 24 24" fill="none"><path d="M7 8.5C7 6.015 9.015 4 11.5 4H17v3h-5.5C10.672 7 10 7.672 10 8.5V15.5C10 16.328 10.672 17 11.5 17H14v-3.5h-2.5v-3H17V17c0 1.657-1.343 3-3 3h-2.5C9.015 20 7 17.985 7 15.5v-7z" fill="currentColor"/></svg></span>',
                    'shopeefood' => '<span class="inline-flex items-center justify-center shrink-0 '.$boxCls.' bg-[#EE4D2D] text-white shadow-2xs" title="ShopeeFood"><svg class="'.$iconCls.'" viewBox="0 0 24 24" fill="none"><path d="M8.5 7V6a3.5 3.5 0 117 0v1h2.25a1 1 0 01.995.9l1 10.5A2 2 0 0117.754 20.5H6.246a2 2 0 01-1.991-2.1l1-10.5a1 1 0 01.995-.9H8.5zm2 0h3V6a1.5 1.5 0 10-3 0v1zm4.1 6.45c0-1.4-1.2-2.05-2.6-2.35-.95-.2-1.4-.45-1.4-.9 0-.45.45-.8 1.2-.8.65 0 1.3.2 1.85.55l.75-1.25c-.65-.45-1.5-.75-2.55-.75-1.65 0-2.8.9-2.8 2.25 0 1.35 1.15 2 2.55 2.3.95.2 1.45.45 1.45.95 0 .5-.5.85-1.35.85-.85 0-1.6-.3-2.25-.75l-.8 1.25c.75.55 1.8.95 3 .95 1.8 0 2.95-.95 2.95-2.35z" fill="currentColor"/></svg></span>',
                    'lineman' => '<span class="inline-flex items-center justify-center shrink-0 '.$boxCls.' bg-[#06C755] text-white shadow-2xs" title="LINE MAN"><svg class="'.$iconCls.'" viewBox="0 0 24 24" fill="none"><path d="M12 3.5C6.753 3.5 2.5 6.94 2.5 11.18c0 3.795 3.368 6.972 7.915 7.575.308.066.728.203.835.466.096.238.063.611.03.852l-.135.81c-.04.238-.19.932.816.508 1.006-.424 5.429-3.196 7.407-5.473C20.732 14.426 21.5 12.893 21.5 11.18 21.5 6.94 17.247 3.5 12 3.5z" fill="currentColor"/><path d="M7.4 9.5h1.2v3.3h1.8v1H7.4V9.5zm4.1 0h1.15l1.15 2.15 1.15-2.15h1.15v4.3H15v-2.4l-.95 1.75h-.5L12.6 11.4v2.4H11.5V9.5z" fill="#06C755"/></svg></span>',
                    'line' => '<span class="inline-flex items-center justify-center shrink-0 '.$boxCls.' bg-[#06C755] text-white shadow-2xs" title="LINE OA"><svg class="'.$iconCls.'" viewBox="0 0 24 24" fill="currentColor"><path d="M12 3.5C6.753 3.5 2.5 6.94 2.5 11.18c0 3.795 3.368 6.972 7.915 7.575.308.066.728.203.835.466.096.238.063.611.03.852l-.135.81c-.04.238-.19.932.816.508 1.006-.424 5.429-3.196 7.407-5.473C20.732 14.426 21.5 12.893 21.5 11.18 21.5 6.94 17.247 3.5 12 3.5z"/></svg></span>',
                    'facebook' => '<span class="inline-flex items-center justify-center shrink-0 '.$boxCls.' bg-[#1877F2] text-white shadow-2xs" title="Facebook"><svg class="'.$iconCls.'" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2a10 10 0 00-1.56 19.88v-6.96H7.9v-2.9h2.54V9.8c0-2.5 1.49-3.89 3.78-3.89 1.1 0 2.24.2 2.24.2v2.46H15.2c-1.24 0-1.63.77-1.63 1.56v1.89h2.78l-.44 2.9h-2.34v6.96A10 10 0 0012 2z"/></svg></span>',
                    'instagram' => '<span class="inline-flex items-center justify-center shrink-0 '.$boxCls.' bg-gradient-to-tr from-[#F58529] via-[#DD2A7B] to-[#8134AF] text-white shadow-2xs" title="Instagram"><svg class="'.$iconCls.'" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="3.5" y="3.5" width="17" height="17" rx="5"/><circle cx="12" cy="12" r="3.75"/><circle cx="17.2" cy="6.8" r="0.8" fill="currentColor" stroke="none"/></svg></span>',
                    'tiktok' => '<span class="inline-flex items-center justify-center shrink-0 '.$boxCls.' bg-[#111827] text-white shadow-2xs" title="TikTok"><svg class="'.$iconCls.'" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14 4v11.5a3.5 3.5 0 11-3.5-3.5c.35 0 .7.05 1 .15V4h2.5c.7 2.4 2.3 3.9 4.5 4.3V11c-1.8-.1-3.4-.8-4.5-2"/></svg></span>',
                    default => '<span class="inline-flex items-center justify-center shrink-0 '.$boxCls.' bg-[#E50914] text-white shadow-2xs" title="เว็บร้านค้า"><svg class="'.$iconCls.'" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" stroke-linejoin="round" d="M3 12h18M12 3a14.5 14.5 0 014 9 14.5 14.5 0 01-4 9 14.5 14.5 0 01-4-9 14.5 14.5 0 014-9z"/></svg></span>',
                };
            };
        @endphp

        <!-- 1. NEW DETAILED OMNICHANNEL & EXTERNAL DELIVERY HUB BAR (Replaces Old Redundant Top Banner) -->
        <div id="kitchen-external-hub-bar" class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-2.5 sm:p-3 space-y-2">
            <!-- Row 1: Hub Header + Primary Action Buttons -->
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-2">
                <div class="flex items-center gap-2 min-w-0">
                    <div class="w-8 h-8 rounded-xl bg-gradient-to-br from-[#E50914] to-rose-700 text-white flex items-center justify-center shadow-sm shrink-0">
                        <svg class="w-4 h-4 stroke-current" fill="none" stroke-width="2.1" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z" />
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <div class="flex items-center gap-1.5 flex-wrap">
                            <h1 class="text-[13px] sm:text-[14px] font-black text-slate-900 tracking-tight">ศูนย์รับออเดอร์ Delivery ภายนอก & รวมแชททุกแพลตฟอร์ม</h1>
                            <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-[9px] font-bold">
                                <span class="w-1 h-1 rounded-full bg-emerald-500 animate-pulse"></span>
                                <span>Live Sync KDS + สต็อก</span>
                            </span>
                        </div>
                        <p class="text-[9.5px] text-slate-500 font-medium mt-0.5 truncate">
                            รองรับออเดอร์จาก GrabFood, ShopeeFood, LINE MAN และดึงแชท LINE OA / Facebook / Instagram / TikTok เข้ามาตอบพร้อมกัน
                        </p>
                    </div>
                </div>

                <div class="flex items-stretch gap-1.5 ml-auto shrink-0 self-end lg:self-center">
                    <button type="button" onclick="openKitchenHistoryModal()" id="kitchen-history-open-btn"
                        class="kitchen-push-btn kitchen-push-btn-dark min-h-[52px] px-3.5 sm:px-4 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-[12px] sm:text-[12.5px] font-bold inline-flex items-center justify-center gap-2 whitespace-nowrap cursor-pointer shrink-0">
                        <svg class="w-4 h-4 stroke-current shrink-0" fill="none" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span>ประวัติทำรายการ</span>
                        <span id="tab-count-history" class="kitchen-tab-count px-2 py-0.5 rounded-full text-[13px] font-black leading-none tabular-nums bg-white/20 text-white">{{ $completedCount ?? $completedOrders->count() }}</span>
                    </button>

                    <div class="flex flex-col justify-between gap-1 w-[190px] sm:w-[206px]">
                        <button type="button" onclick="openExternalDeliveryModal('grabfood')"
                            class="w-full py-1 px-2.5 rounded-lg bg-[#E50914] hover:bg-[#C8102E] text-white text-[10px] font-extrabold shadow-sm shadow-[#E50914]/25 inline-flex items-center justify-center gap-1 transition-all cursor-pointer active:scale-95 whitespace-nowrap">
                            <span class="text-xs leading-none">+</span>
                            <span>รับบิล Grab / Shopee / LINE MAN</span>
                        </button>

                        <button type="button" onclick="openIntegrationHubModal()"
                            class="w-full py-1 px-2.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200 text-[10px] font-bold inline-flex items-center justify-center gap-1 transition-all cursor-pointer whitespace-nowrap">
                            <svg class="w-3 h-3 stroke-current shrink-0" fill="none" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                            <span>Webhook & Token</span>
                        </button>
                    </div>

                    <button type="button" onclick="syncKitchenOrdersSilently(true)" id="manual-refresh-btn"
                        class="w-8 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200 inline-flex items-center justify-center transition-all cursor-pointer active:scale-95 shrink-0"
                        title="รีเฟรชออเดอร์ล่าสุด">
                        <svg id="manual-refresh-icon" class="w-3.5 h-3.5 stroke-current transition-transform duration-500 shrink-0" fill="none" stroke-width="2.1" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                        </svg>
                    </button>
                </div>
            </div>

            @php
                $kitchenAllCountSSR = $activeOrders->count();
                $kitchenInhouseCountSSR = 0;
                $kitchenRiderCountSSR = 0;
                $kitchenChannelSSR = ['pos' => 0, 'online_pickup' => 0, 'delivery' => 0];
                foreach ($activeOrders as $ao) {
                    $aoExt = strtolower(trim((string) ($ao->external_platform ?? '')));
                    $aoOnline = ($ao->order_type === 'online');
                    $aoHaystack = mb_strtolower(trim(($ao->pickup_time ?? '') . ' ' . ($ao->notes ?? '')), 'UTF-8');
                    $aoDelivery = ($ao->order_type === 'delivery')
                        || in_array($aoExt, ['grabfood', 'shopeefood', 'lineman'], true)
                        || ($aoOnline && (
                            str_contains($aoHaystack, 'delivery')
                            || str_contains($aoHaystack, 'จัดส่ง')
                            || str_contains($aoHaystack, 'ส่งถึง')
                            || str_contains($aoHaystack, 'เดลิเวอรี่')
                        ));
                    $aoCh = $aoDelivery ? 'delivery' : ($aoOnline ? 'online_pickup' : 'pos');
                    if (isset($kitchenChannelSSR[$aoCh])) {
                        $kitchenChannelSSR[$aoCh]++;
                    }
                    if (in_array($aoExt, ['grabfood', 'shopeefood', 'lineman'], true)) {
                        $kitchenRiderCountSSR++;
                    } else {
                        $kitchenInhouseCountSSR++;
                    }
                }
                $kitchenTabIconSvg = function (string $key, string $cls = 'w-4 h-4'): string {
                    return match ($key) {
                        'all' => '<svg class="'.$cls.' stroke-current shrink-0" fill="none" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/></svg>',
                        'pos' => '<svg class="'.$cls.' stroke-current shrink-0" fill="none" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 7h18M5 7v11a1 1 0 001 1h12a1 1 0 001-1V7M4 7l1.2-3.2A1 1 0 016.14 3h11.72a1 1 0 01.94.8L20 7M9 12h6v7H9v-7z"/></svg>',
                        'online_pickup' => '<svg class="'.$cls.' stroke-current shrink-0" fill="none" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 11H4L5 9z"/></svg>',
                        'delivery' => '<svg class="'.$cls.' stroke-current shrink-0" fill="none" stroke-width="1.9" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" stroke-linejoin="round" d="M3 12h18M12 3a14.5 14.5 0 014 9 14.5 14.5 0 01-4 9 14.5 14.5 0 01-4-9 14.5 14.5 0 014-9z"/></svg>',
                        'grabfood', 'shopeefood', 'lineman' => '<svg class="'.$cls.' stroke-current shrink-0" fill="none" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 7h12l1 12H5L6 7z"/><path stroke-linecap="round" stroke-linejoin="round" d="M9 7V6a3 3 0 016 0v1"/></svg>',
                        'history' => '<svg class="'.$cls.' stroke-current shrink-0" fill="none" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>',
                        default => '<svg class="'.$cls.' stroke-current shrink-0" fill="none" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/></svg>',
                    };
                };
            @endphp

            <!-- Row 2: Compact Single-Row Channel Filter Bar with 3-Mode Switch (Matches Omnichannel Inbox Style) -->
            <div class="pt-1.5 border-t border-slate-100">
                <div id="kitchen-channel-tabs" class="flex items-center gap-1.5 sm:gap-2 overflow-x-auto no-scrollbar py-1.5">
                    <!-- 1. 3-Mode Cycle Switch: ทั้งหมด → ออร์เดอร์ร้านทั้งหมด → แอพไรเดอร์ทั้งหมด -->
                    <button type="button" id="kitchen-all-cycle-btn" data-channel-tab="all" data-cycle-mode="all" onclick="cycleKitchenAllSwitch()"
                            title="กดสลับโหมด 1: ทั้งหมด → 2: ออร์เดอร์ร้านทั้งหมด → 3: แอพไรเดอร์ทั้งหมด"
                            class="kitchen-channel-tab kitchen-push-btn kitchen-tab-active shrink-0 px-3.5 py-2 rounded-xl text-[12.5px] sm:text-[13px] font-bold cursor-pointer inline-flex items-center gap-1.5 whitespace-nowrap bg-[#0A66C2] text-white shadow-xs">
                        {!! $kitchenTabIconSvg('all', 'w-4 h-4') !!}
                        <span id="kitchen-all-cycle-label">ทั้งหมด</span>
                        <span id="tab-count-all" class="kitchen-tab-count px-2 py-0.5 rounded-full text-[13.5px] sm:text-[14px] font-black leading-none tabular-nums bg-white/25 text-white">{{ $kitchenAllCountSSR }}</span>
                        <span id="kitchen-all-switch-pips" class="ml-0.5 inline-flex items-center gap-1 px-1.5 py-1 rounded-full bg-black/20" aria-hidden="true">
                            <span data-switch-mode="all" class="kitchen-switch-pip transition-all w-3.5 h-1.5 rounded-full bg-white shadow-2xs"></span>
                            <span data-switch-mode="inhouse" class="kitchen-switch-pip transition-all w-1.5 h-1.5 rounded-full bg-white/40"></span>
                            <span data-switch-mode="rider" class="kitchen-switch-pip transition-all w-1.5 h-1.5 rounded-full bg-white/40"></span>
                        </span>
                    </button>

                    <!-- Mode 2 (In-house / Store Order Tabs): 1. ออร์เดอร์หน้าร้าน → 2. ออร์เดอร์ Online-รับหน้าร้าน → 3. จัดส่ง Delivery -->
                    <button type="button" data-channel-tab="pos" data-tab-group="inhouse" onclick="setKitchenChannelTab('pos')"
                            class="kitchen-channel-tab shrink-0 px-3.5 py-2 rounded-xl text-[12.5px] sm:text-[13px] font-bold transition-all cursor-pointer inline-flex items-center gap-1.5 whitespace-nowrap text-slate-700 hover:bg-slate-100">
                        {!! $kitchenTabIconSvg('pos', 'w-4 h-4') !!}
                        <span>ออร์เดอร์หน้าร้าน</span>
                        <span id="tab-count-pos" class="kitchen-tab-count px-2 py-0.5 rounded-full text-[13.5px] sm:text-[14px] font-black leading-none tabular-nums bg-slate-100 text-slate-900">{{ $kitchenChannelSSR['pos'] }}</span>
                    </button>

                    <button type="button" data-channel-tab="online_pickup" data-tab-group="inhouse" onclick="setKitchenChannelTab('online_pickup')"
                            class="kitchen-channel-tab shrink-0 px-3.5 py-2 rounded-xl text-[12.5px] sm:text-[13px] font-bold transition-all cursor-pointer inline-flex items-center gap-1.5 whitespace-nowrap text-slate-700 hover:bg-slate-100">
                        {!! $kitchenTabIconSvg('online_pickup', 'w-4 h-4') !!}
                        <span>ออร์เดอร์ Online-รับหน้าร้าน</span>
                        <span id="tab-count-online_pickup" class="kitchen-tab-count px-2 py-0.5 rounded-full text-[13.5px] sm:text-[14px] font-black leading-none tabular-nums bg-slate-100 text-slate-900">{{ $kitchenChannelSSR['online_pickup'] }}</span>
                    </button>

                    <button type="button" data-channel-tab="delivery" data-tab-group="inhouse" onclick="setKitchenChannelTab('delivery')"
                            class="kitchen-channel-tab shrink-0 px-3.5 py-2 rounded-xl text-[12.5px] sm:text-[13px] font-bold transition-all cursor-pointer inline-flex items-center gap-1.5 whitespace-nowrap text-slate-700 hover:bg-slate-100">
                        {!! $kitchenTabIconSvg('delivery', 'w-4 h-4') !!}
                        <span>จัดส่ง Delivery</span>
                        <span id="tab-count-delivery" class="kitchen-tab-count px-2 py-0.5 rounded-full text-[13.5px] sm:text-[14px] font-black leading-none tabular-nums bg-slate-100 text-slate-900">{{ $kitchenChannelSSR['delivery'] }}</span>
                    </button>

                    <!-- Mode 3 (Rider App Tabs): GrabFood → ShopeeFood → LINE MAN -->
                    <button type="button" data-channel-tab="grabfood" data-tab-group="rider" onclick="setKitchenChannelTab('grabfood')"
                            class="kitchen-channel-tab shrink-0 px-3.5 py-2 rounded-xl text-[12.5px] sm:text-[13px] font-bold transition-all cursor-pointer inline-flex items-center gap-1.5 whitespace-nowrap text-slate-700 hover:bg-slate-100">
                        {!! $kitchenTabIconSvg('grabfood', 'w-4 h-4') !!}
                        <span>GrabFood</span>
                        <span id="ext-count-grabfood" class="kitchen-tab-count px-2 py-0.5 rounded-full text-[13.5px] sm:text-[14px] font-black leading-none tabular-nums bg-slate-100 text-slate-900">{{ $externalDeliveryCounts['grabfood'] ?? 0 }}</span>
                    </button>

                    <button type="button" data-channel-tab="shopeefood" data-tab-group="rider" onclick="setKitchenChannelTab('shopeefood')"
                            class="kitchen-channel-tab shrink-0 px-3.5 py-2 rounded-xl text-[12.5px] sm:text-[13px] font-bold transition-all cursor-pointer inline-flex items-center gap-1.5 whitespace-nowrap text-slate-700 hover:bg-slate-100">
                        {!! $kitchenTabIconSvg('shopeefood', 'w-4 h-4') !!}
                        <span>ShopeeFood</span>
                        <span id="ext-count-shopeefood" class="kitchen-tab-count px-2 py-0.5 rounded-full text-[13.5px] sm:text-[14px] font-black leading-none tabular-nums bg-slate-100 text-slate-900">{{ $externalDeliveryCounts['shopeefood'] ?? 0 }}</span>
                    </button>

                    <button type="button" data-channel-tab="lineman" data-tab-group="rider" onclick="setKitchenChannelTab('lineman')"
                            class="kitchen-channel-tab shrink-0 px-3.5 py-2 rounded-xl text-[12.5px] sm:text-[13px] font-bold transition-all cursor-pointer inline-flex items-center gap-1.5 whitespace-nowrap text-slate-700 hover:bg-slate-100">
                        {!! $kitchenTabIconSvg('lineman', 'w-4 h-4') !!}
                        <span>LINE MAN</span>
                        <span id="ext-count-lineman" class="kitchen-tab-count px-2 py-0.5 rounded-full text-[13.5px] sm:text-[14px] font-black leading-none tabular-nums bg-slate-100 text-slate-900">{{ $externalDeliveryCounts['lineman'] ?? 0 }}</span>
                    </button>

                </div>
            </div>
        </div>

        <!-- 1.5 Kitchen Search, 3/4 Column Toggle & Sort/Filter Bar (Floating Sticky Card Flush to Black Top Navbar) -->
        <section id="kitchen-floating-toolbar" style="top: var(--app-header-h, 80px);" class="sticky z-30 bg-white/95 backdrop-blur-md rounded-xl border border-slate-200/90 shadow-sm px-3 py-2 flex flex-wrap items-center justify-between gap-2 transition-shadow">
            <div class="flex items-center gap-2 whitespace-nowrap shrink-0">
                <span class="w-1 h-4 rounded-full bg-[#E50914] block shrink-0"></span>
                <h2 class="text-[13.5px] font-black text-slate-900 tracking-tight whitespace-nowrap">รายการออเดอร์ในครัว</h2>
                <span class="text-[11px] font-medium text-slate-500 whitespace-nowrap">(<span id="kitchen-visible-count">{{ $activeOrders->count() }}</span> บิล)</span>
            </div>

            <div class="flex items-center gap-1.5 w-full sm:w-auto justify-end flex-nowrap overflow-x-auto no-scrollbar">
                <!-- Quick Search Input -->
                <div class="relative flex-1 sm:w-44 sm:flex-initial">
                    <input type="text" id="kitchen-search-input"
                           oninput="applyKitchenOrderFiltersAndLayout()"
                           placeholder="ค้นหาคิว ชื่อ เบอร์ หรือเมนู..."
                           class="w-full pl-7 pr-2.5 py-1 bg-white border border-slate-200/90 rounded-full text-[10.5px] font-medium text-slate-700 placeholder:text-slate-400 focus:outline-none focus:border-[#E50914] shadow-2xs">
                    <svg class="w-3 h-3 text-slate-400 absolute left-2.5 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </div>

                <!-- 3 / 4 / 5 Items per Row Toggle -->
                <div class="flex items-center bg-white border border-slate-200/90 rounded-full p-0.5 shadow-2xs shrink-0" title="เลือกการแสดงผลจำนวนรายการต่อแถว (3 / 4 / 5)">
                    <button type="button" onclick="setKitchenGridColumns(3)" id="btn-kitchen-grid-3"
                            class="kitchen-grid-toggle-btn px-2 py-0.5 rounded-full text-[10px] font-bold flex items-center gap-1 transition-all text-slate-500 hover:text-slate-800 hover:bg-slate-100 cursor-pointer"
                            title="แสดง 3 รายการต่อแถว">
                        <svg class="w-3 h-3 fill-current" viewBox="0 0 20 20">
                            <rect x="2" y="7" width="4" height="6" rx="1"/>
                            <rect x="8" y="7" width="4" height="6" rx="1"/>
                            <rect x="14" y="7" width="4" height="6" rx="1"/>
                        </svg>
                        <span class="text-[9.5px] leading-none">3</span>
                    </button>

                    <button type="button" onclick="setKitchenGridColumns(4)" id="btn-kitchen-grid-4"
                            class="kitchen-grid-toggle-btn px-2 py-0.5 rounded-full text-[10px] font-bold flex items-center gap-1 transition-all bg-[#E50914] text-white shadow-2xs cursor-pointer"
                            title="แสดง 4 รายการต่อแถว">
                        <svg class="w-3 h-3 fill-current" viewBox="0 0 20 20">
                            <rect x="1.5" y="7" width="3.2" height="6" rx="0.8"/>
                            <rect x="6.1" y="7" width="3.2" height="6" rx="0.8"/>
                            <rect x="10.7" y="7" width="3.2" height="6" rx="0.8"/>
                            <rect x="15.3" y="7" width="3.2" height="6" rx="0.8"/>
                        </svg>
                        <span class="text-[9.5px] leading-none">4</span>
                    </button>

                    <button type="button" onclick="setKitchenGridColumns(5)" id="btn-kitchen-grid-5"
                            class="kitchen-grid-toggle-btn px-2 py-0.5 rounded-full text-[10px] font-bold flex items-center gap-1 transition-all text-slate-500 hover:text-slate-800 hover:bg-slate-100 cursor-pointer"
                            title="แสดง 5 รายการต่อแถว">
                        <svg class="w-3.5 h-3 fill-current" viewBox="0 0 24 20">
                            <rect x="1" y="7" width="3" height="6" rx="0.8"/>
                            <rect x="5.75" y="7" width="3" height="6" rx="0.8"/>
                            <rect x="10.5" y="7" width="3" height="6" rx="0.8"/>
                            <rect x="15.25" y="7" width="3" height="6" rx="0.8"/>
                            <rect x="20" y="7" width="3" height="6" rx="0.8"/>
                        </svg>
                        <span class="text-[9.5px] leading-none">5</span>
                    </button>
                </div>

                <!-- Reopen Chat Button inside Toolbar (visible when side chat panel is collapsed) -->
                <button type="button" id="btn-kitchen-toolbar-open-chat" onclick="toggleKitchenRightPanel(true)"
                        title="สไลด์เปิดแถบแชทขวา"
                        class="hidden h-6 px-2 rounded-full bg-slate-100 hover:bg-slate-200/90 text-slate-800 border border-slate-200/90 items-center gap-1 text-[10px] font-bold cursor-pointer transition-colors shrink-0 shadow-2xs">
                    <svg class="w-3 h-3 stroke-current shrink-0" fill="none" stroke-width="1.9" viewBox="0 0 24 24">
                        <rect x="3" y="4" width="18" height="16" rx="2"/>
                        <path stroke-linecap="round" d="M15 4v16"/>
                    </svg>
                    <span>เปิดแถบขวา</span>
                </button>

                <!-- Sort & Filter Dropdown -->
                <div class="relative shrink-0">
                    <select id="kitchen-sort-select" onchange="onKitchenSortChange(this.value)"
                            class="appearance-none bg-white border border-slate-200/90 hover:border-slate-300 rounded-full pl-2.5 pr-6 py-1 text-[10.5px] font-bold text-slate-700 shadow-2xs focus:outline-none focus:border-[#E50914] cursor-pointer">
                        <option value="newest">เรียงตาม : ออเดอร์ล่าสุดก่อน</option>
                        <option value="oldest">เรียงตาม : คิวมาก่อน (FIFO)</option>
                        <option value="online_first">แสดง : ออนไลน์ขึ้นก่อน</option>
                        <option value="pos_first">แสดง : หน้าร้านขึ้นก่อน</option>
                        <option value="cooking_first">สถานะ : กำลังปรุงขึ้นก่อน</option>
                        <option value="ready_first">สถานะ : พร้อมรับขึ้นก่อน</option>
                        <option value="filter_online">กรองเฉพาะ : สั่งออนไลน์</option>
                        <option value="filter_pos">กรองเฉพาะ : หน้าร้าน</option>
                        <option value="filter_cooking">กรองเฉพาะ : กำลังปรุง</option>
                        <option value="filter_pending">กรองเฉพาะ : รอเริ่มทำ</option>
                    </select>
                    <svg class="w-3 h-3 text-slate-500 absolute right-2 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                    </svg>
                </div>
            </div>
        </section>

        <div id="kitchen-orders-sync-container">
        <!-- 2. Active Orders Grid (Light Theme, Luxury Modern Cards; Daily History Moved to Popup Modal) -->
        @php
            $allKitchenOrders = $activeOrders;
        @endphp
        @if($allKitchenOrders->isEmpty())
            <div class="bg-white border border-slate-200/90 rounded-2xl p-10 text-center text-slate-400 shadow-sm">
                <div class="w-11 h-11 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-3">
                    <svg class="w-6 h-6 stroke-current" fill="none" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <h3 class="text-sm font-black text-slate-800">ไม่มีออเดอร์ค้างในครัว</h3>
                <p class="text-[10.5px] text-slate-500 mt-1 max-w-sm mx-auto">ย่างเตาถ่านและต้มซุปเสร็จครบทุกรายการแล้ว ระบบจะตรวจจับและดึงออเดอร์ใหม่เข้ามาอัตโนมัติ</p>
            </div>
        @else
            <div id="kitchen-orders-grid" data-cols="4" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-3 items-start">
                @foreach($allKitchenOrders as $order)
                    @php
                        $extPlatform = strtolower(trim((string) ($order->external_platform ?? '')));
                        $extOrderId = trim((string) ($order->external_order_id ?? ''));
                        $extPlatformMeta = $extPlatform !== '' ? \App\Models\SocialConversation::getChannelMeta($extPlatform) : null;
                        $isOnline = $order->order_type === 'online';
                        $channelHaystack = mb_strtolower(trim(($order->pickup_time ?? '') . ' ' . ($order->notes ?? '')), 'UTF-8');
                        $isDelivery = ($order->order_type === 'delivery')
                            || in_array($extPlatform, ['grabfood', 'shopeefood', 'lineman'], true)
                            || ($isOnline && (
                                str_contains($channelHaystack, 'delivery')
                                || str_contains($channelHaystack, 'จัดส่ง')
                                || str_contains($channelHaystack, 'ส่งถึง')
                                || str_contains($channelHaystack, 'เดลิเวอรี่')
                            ));
                        $orderChannel = $isDelivery ? 'delivery' : ($isOnline ? 'online_pickup' : 'pos');
                        $statusBorder = match($order->status) {
                            'pending', 'confirmed' => 'border-t-4 border-t-amber-500',
                            'cooking' => 'border-t-4 border-t-rose-600 ring-2 ring-rose-500/10',
                            'ready' => 'border-t-4 border-t-emerald-500 ring-2 ring-emerald-500/10',
                            default => 'border-t-4 border-t-slate-400'
                        };
                        $searchText = mb_strtolower(trim(
                            ($order->queue_number ?? '') . ' ' .
                            ($order->order_no ?? '') . ' ' .
                            ($order->external_platform ?? '') . ' ' .
                            ($order->external_order_id ?? '') . ' ' .
                            ($order->customer_name ?? '') . ' ' .
                            ($order->customer_phone ?? '') . ' ' .
                            ($order->ip_address ?? '') . ' ' .
                            ($order->notes ?? '') . ' ' .
                            $order->items->pluck('product_name')->implode(' ')
                        ), 'UTF-8');
                        $isHistory = ($order->status === 'completed');
                    @endphp

                    <div class="kitchen-order-card bg-white rounded-2xl border border-slate-200/90 {{ $statusBorder }} shadow-sm hover:shadow-md transition-all flex flex-col justify-between overflow-hidden {{ $isHistory ? 'hidden' : '' }}" 
                         id="order-card-{{ $order->id }}"
                         data-order-id="{{ $order->id }}"
                         data-order-type="{{ $order->order_type ?? 'pos' }}"
                         data-channel="{{ $orderChannel }}"
                         data-external-platform="{{ $extPlatform }}"
                         data-status="{{ $order->status }}"
                         data-is-history="{{ $isHistory ? '1' : '0' }}"
                         data-expanded="false"
                         data-created-ts="{{ $order->created_at ? $order->created_at->timestamp : 0 }}"
                         data-search="{{ $searchText }}">
                        
                        @php
                            $isPaidOrder = ($order->payment_status === 'paid');
                            $queueTimeText = $order->created_at ? $order->created_at->timezone('Asia/Bangkok')->format('H:i') : '';
                        @endphp
                        <div class="kitchen-card-body flex-1 min-h-0 flex flex-col overflow-hidden">
                            <!-- 1. Top Mascot Banner (รายการที่ชำระแล้วพื้นหลังไม่มีสี / ยังไม่ชำระพื้นหลังชมพู) -->
                            <div class="kitchen-card-banner relative h-44 {{ $isPaidOrder ? 'bg-white' : 'bg-gradient-to-b from-[#FFE4E6] via-[#FFF1F2] to-[#FECDD3]' }} overflow-hidden shrink-0">
                                @if(!$isPaidOrder)
                                    <!-- Soft Clouds -->
                                    <div class="absolute top-5 left-12 w-12 h-4 bg-white/80 rounded-full blur-[0.5px]"></div>
                                    <div class="absolute top-9 right-10 w-16 h-5 bg-white/80 rounded-full blur-[0.5px]"></div>

                                    <!-- Stylized Rose City Skyline -->
                                    <svg class="absolute bottom-2 inset-x-0 w-full h-20 text-[#FDA4AF]/45" preserveAspectRatio="none" viewBox="0 0 400 80" fill="currentColor">
                                        <rect x="10" y="25" width="32" height="55" rx="2"/>
                                        <rect x="48" y="38" width="24" height="42" rx="2"/>
                                        <rect x="78" y="16" width="36" height="64" rx="2"/>
                                        <rect x="120" y="34" width="26" height="46" rx="2"/>
                                        <rect x="255" y="28" width="30" height="52" rx="2"/>
                                        <rect x="292" y="14" width="38" height="66" rx="2"/>
                                        <rect x="336" y="36" width="24" height="44" rx="2"/>
                                        <rect x="366" y="24" width="28" height="56" rx="2"/>
                                    </svg>
                                @endif

                                <!-- Top Bar Controls -->
                                <div class="kitchen-card-banner-topbar relative z-20 flex items-center justify-between gap-1.5 px-2.5 pt-3">
                                    <button type="button"
                                            onclick="openOrderInSideChat('{{ $order->order_no }}')"
                                            aria-label="เปิดแชทกับลูกค้า"
                                            title="เปิดแชทกับลูกค้ารายนี้ในหน้าต่างแชทขวามือสุด"
                                            class="w-7 h-7 sm:w-8 sm:h-8 rounded-full bg-white hover:bg-slate-50 text-slate-700 hover:text-[#D90012] shadow-md border border-slate-200/80 flex items-center justify-center transition-all cursor-pointer active:scale-95 shrink-0">
                                        <svg class="w-3.5 h-3.5 stroke-current" fill="none" stroke-width="2.1" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
                                        </svg>
                                    </button>

                                    <div class="inline-flex items-center gap-1 px-2 py-1 rounded-full bg-white shadow-md border border-rose-200 whitespace-nowrap min-w-0 max-w-[calc(100%-2.35rem)] overflow-hidden">
                                        @if($extPlatformMeta)
                                            @php
                                                $cardPlatCls = match($extPlatform) {
                                                    'grabfood' => 'bg-gradient-to-r from-[#00B14F] to-[#007D38] text-white',
                                                    'shopeefood' => 'bg-gradient-to-r from-[#EE4D2D] to-[#FF7337] text-white',
                                                    'lineman' => 'bg-gradient-to-r from-[#06C755] to-[#009944] text-white',
                                                    default => $extPlatformMeta['badge_cls'],
                                                };
                                            @endphp
                                            <span class="inline-flex items-center gap-1 pr-1.5 py-0.5 pl-0.5 rounded-full text-[10px] font-black {{ $cardPlatCls }} shadow-2xs min-w-0">
                                                {!! $renderPlatformLogo($extPlatform, 'w-3.5 h-3.5 rounded-full ring-1 ring-white/40 shrink-0', 'w-2.5 h-2.5') !!}
                                                <span class="truncate">{{ $extPlatformMeta['short'] }}{{ $extOrderId ? ' #' . $extOrderId : '' }}</span>
                                            </span>
                                        @endif
                                        @if($queueTimeText)
                                            <span class="text-[11.5px] sm:text-[12px] font-black text-slate-900 tracking-tight leading-none tabular-nums whitespace-nowrap shrink-0">
                                                {{ $queueTimeText }} น.
                                            </span>
                                            <span class="w-px h-3 bg-slate-300 shrink-0"></span>
                                        @endif
                                        <span class="text-[#D90012] font-black text-[11.5px] sm:text-[12px] leading-none whitespace-nowrap shrink-0">
                                            คิว {{ $order->queue_number }}
                                        </span>
                                    </div>
                                </div>

                                <!-- Centered Mala Street Red Mascot Character SVG -->
                                <div class="kitchen-card-mascot-wrap relative z-10 flex justify-center -mt-3">
                                    <svg class="kitchen-card-mascot w-24 h-24 sm:w-26 sm:h-26 drop-shadow-md" viewBox="0 0 120 120" fill="none">
                                        <!-- Ground shadow -->
                                        <ellipse cx="60" cy="110" rx="26" ry="5" fill="#BE123C" fill-opacity="0.18"/>
                                        <!-- Legs -->
                                        <rect x="47" y="84" width="9" height="22" rx="4" fill="#1F2937"/>
                                        <rect x="64" y="84" width="9" height="22" rx="4" fill="#1F2937"/>
                                        <ellipse cx="50" cy="107" rx="7" ry="4" fill="#111827"/>
                                        <ellipse cx="70" cy="107" rx="7" ry="4" fill="#111827"/>
                                        <!-- Jacket Body (Mala Street Red) -->
                                        <path d="M40 58C40 51 48 48 60 48C72 48 80 51 80 58L82 86C82 89 79 91 75 91H45C41 91 38 89 38 86L40 58Z" fill="#D90012"/>
                                        <path d="M60 48V91" stroke="#B8000F" stroke-width="2"/>
                                        <!-- White Apron / Center Stripe -->
                                        <rect x="52" y="53" width="16" height="33" rx="4" fill="#FFFFFF"/>
                                        <text x="60" y="73" text-anchor="middle" font-size="11" font-weight="900" fill="#D90012" font-family="sans-serif">M</text>
                                        <!-- Arms -->
                                        <path d="M40 56L26 70" stroke="#D90012" stroke-width="9" stroke-linecap="round"/>
                                        <path d="M80 56L94 68" stroke="#D90012" stroke-width="9" stroke-linecap="round"/>
                                        <circle cx="24" cy="72" r="5" fill="#FDE68A"/>
                                        <circle cx="96" cy="69" r="5" fill="#FDE68A"/>
                                        <!-- Mala Skewer in Hand -->
                                        <line x1="96" y1="69" x2="106" y2="44" stroke="#92400E" stroke-width="2.5" stroke-linecap="round"/>
                                        <circle cx="101" cy="57" r="4" fill="#EA580C"/>
                                        <circle cx="104" cy="50" r="4" fill="#DC2626"/>
                                        <circle cx="106" cy="43" r="3.5" fill="#F59E0B"/>
                                        <!-- Head / Face -->
                                        <circle cx="60" cy="34" r="19" fill="#FFFFFF" stroke="#1E293B" stroke-width="2"/>
                                        <!-- Red Delivery Helmet -->
                                        <path d="M39 32C39 17 48 10 60 10C72 10 81 17 81 32H39Z" fill="#D90012"/>
                                        <rect x="55" y="10" width="10" height="22" fill="#FFFFFF" fill-opacity="0.9"/>
                                        <rect x="37" y="30" width="46" height="5" rx="2.5" fill="#991B1B"/>
                                        <!-- Cute Determined Face -->
                                        <path d="M49 33L55 35" stroke="#1E293B" stroke-width="2" stroke-linecap="round"/>
                                        <path d="M71 33L65 35" stroke="#1E293B" stroke-width="2" stroke-linecap="round"/>
                                        <circle cx="53" cy="38" r="2.2" fill="#1E293B"/>
                                        <circle cx="67" cy="38" r="2.2" fill="#1E293B"/>
                                        <ellipse cx="47" cy="41" rx="3" ry="1.8" fill="#FDA4AF"/>
                                        <ellipse cx="73" cy="41" rx="3" ry="1.8" fill="#FDA4AF"/>
                                        <path d="M56 44C58 46.5 62 46.5 64 44" stroke="#D90012" stroke-width="2.2" stroke-linecap="round"/>
                                    </svg>
                                </div>
                            </div>

                            <!-- 2. White Sheet Container -->
                            <div class="kitchen-card-sheet -mt-4 rounded-t-[24px] bg-white relative z-20 px-4 pt-2.5 pb-0 flex-1 min-h-0 flex flex-col shadow-[0_-6px_24px_rgba(0,0,0,0.06)] min-w-0 overflow-hidden">
                                <div class="kitchen-card-handle w-10 h-1 rounded-full bg-slate-200 mx-auto mb-3 shrink-0"></div>

                                <!-- Synchronized Red-Themed Live Order Timeline -->
                                <div class="shrink-0">
                                    @include('online.partials.order-timeline-stepper', ['variant' => 'sheet', 'order' => $order, 'channel' => $orderChannel])
                                </div>

                                <hr class="kitchen-card-divider border-slate-100 my-3 shrink-0">

                                <!-- Store Name & Payment Summary -->
                                <div class="shrink-0">
                                    <div class="kitchen-card-store-title text-[14.5px] font-bold text-slate-900 mb-2.5 truncate">หม่าล่าสตรีท (Mala Street)</div>

                                    <div class="kitchen-card-totals space-y-2 text-[12.5px]">
                                    <div class="flex items-center justify-between gap-2 text-slate-600 min-w-0">
                                        <span class="shrink-0 whitespace-nowrap">ยอดรวม</span>
                                        <span class="font-bold text-slate-900 text-[13.5px] tabular-nums whitespace-nowrap">฿{{ number_format((float) $order->total_amount, 2) }}</span>
                                    </div>
                                    <div class="flex items-center justify-between gap-2 text-slate-600 min-w-0">
                                        <span class="shrink-0 whitespace-nowrap">คูปอง</span>
                                        <span class="truncate text-right min-w-0 {{ ($order->discount ?? 0) > 0 ? 'font-bold text-[#D90012] tabular-nums' : 'text-slate-700' }}">
                                            @if(($order->discount ?? 0) > 0)
                                                -฿{{ number_format((float) $order->discount, 2) }}
                                            @else
                                                ไม่ได้ใช้คูปอง
                                            @endif
                                        </span>
                                    </div>
                                    <div class="flex items-center justify-between gap-2 text-slate-600 min-w-0">
                                        <span class="shrink-0 whitespace-nowrap">วิธีชำระเงิน</span>
                                        <span class="flex items-center gap-1 font-medium text-slate-800 flex-nowrap justify-end min-w-0">
                                            @if($order->payment_status !== 'paid')
                                                <button type="button"
                                                        onclick="if(confirm('ยืนยันได้รับยอดชำระเงินสำหรับคิว {{ $order->queue_number }} แล้วใช่หรือไม่?')) updateStatus({{ $order->id }}, '{{ $orderChannel === 'pos' ? ($order->status === 'ready' ? 'ready' : 'cooking') : 'confirmed' }}', true)"
                                                        title="คลิกเพื่อยืนยันรับเงินแล้ว"
                                                        class="px-3 py-1 rounded-lg bg-[#C8102E] hover:bg-[#A80B24] active:scale-[0.98] text-white text-[11.5px] font-extrabold tracking-wide shadow-sm shadow-rose-700/20 whitespace-nowrap cursor-pointer transition-all shrink-0">
                                                    ยังไม่ได้ชำระ
                                                </button>
                                            @elseif(($order->payment_method ?? 'promptpay') === 'promptpay')
                                                <span class="px-1.5 py-0.5 rounded bg-rose-50 text-[#D90012] border border-rose-200 text-[10px] font-extrabold whitespace-nowrap shrink-0">PromptPay</span>
                                                <span class="truncate text-[11.5px]">โอน/QR</span>
                                            @else
                                                <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 border border-slate-200 text-[10px] font-extrabold whitespace-nowrap shrink-0">เงินสด</span>
                                                <span class="truncate text-[11.5px]">หน้าร้าน</span>
                                            @endif
                                        </span>
                                    </div>
                                    </div>
                                </div>

                                <hr class="kitchen-card-divider border-slate-100 my-3 shrink-0">

                                <!-- Order Items List (ย่อพอดีกรอบ 1:1.5 และกางขยายลงสุดได้เมื่อกดดูเพิ่มเติม) -->
                                <div class="kitchen-card-items-wrap flex-1 min-h-0 overflow-hidden relative space-y-2">
                                    @foreach($order->items as $idx => $item)
                                        @php
                                            $cookLabel = $item->cooking_type === 'grill'
                                                ? ($item->grill_style === 'brush' ? 'ปิ้งย่าง (ทาซอสหม่าล่า)' : 'ปิ้งย่าง (จุ่มซอสหม่าล่า)')
                                                : match($item->soup_style) {
                                                    'black_soup' => 'ต้มซุปน้ำดำ',
                                                    'tomyum_rich' => 'ต้มซุปต้มยำ-น้ำข้น',
                                                    default => 'ต้มซุปหม่าล่า',
                                                };
                                            $spiceLabel = match($item->spiciness_level) {
                                                'none' => 'ไม่เผ็ด',
                                                'mild' => 'เผ็ดน้อย',
                                                'medium' => 'เผ็ดกลาง',
                                                'hot' => 'เผ็ดมาก',
                                                default => $item->spiciness_level ?: 'เผ็ดกลาง',
                                            };
                                        @endphp
                                        <div class="flex items-start gap-2 min-w-0">
                                            <div class="w-5 h-5 rounded-[4px] border border-slate-300 text-[11px] font-bold text-slate-800 flex items-center justify-center shrink-0 mt-0.5">
                                                {{ $item->quantity_sticks }}
                                            </div>
                                            <div class="flex-1 min-w-0">
                                                <div class="text-[12px] font-semibold text-slate-900 leading-snug break-words">{{ $item->product_name }}</div>
                                                <div class="text-[10px] text-slate-400 leading-snug mt-0.5">{{ $cookLabel }} · {{ $spiceLabel }}</div>
                                                @if(!empty($item->special_instructions))
                                                    <div class="text-[10px] text-amber-700 font-medium leading-snug mt-0.5 break-words">หมายเหตุ: {{ $item->special_instructions }}</div>
                                                @endif
                                            </div>
                                            <div class="text-[11px] font-semibold text-slate-700 shrink-0 tabular-nums whitespace-nowrap">
                                                ฿{{ number_format((float) $item->subtotal, 2) }}
                                            </div>
                                        </div>
                                    @endforeach

                                    <!-- Expandable Order Breakdown -->
                                    <div id="kitchen-order-extra-summary-{{ $order->id }}" class="hidden pt-2 mt-2 border-t border-slate-100 space-y-1.5 text-[11px] text-slate-500">
                                        <div class="flex items-center justify-between gap-2 min-w-0">
                                            <span class="shrink-0 whitespace-nowrap">จำนวนทั้งหมด</span>
                                            <span class="font-bold text-slate-700 tabular-nums whitespace-nowrap">{{ $order->items->sum('quantity_sticks') }} ไม้ ({{ $order->items->count() }} รายการ)</span>
                                        </div>
                                        <div class="flex items-center justify-between gap-2 min-w-0">
                                            <span class="truncate min-w-0">ค่าน้ำซุปหม่าล่า <span class="text-[10px] text-slate-400">(ฟรี ≥฿45)</span></span>
                                            <span class="font-bold tabular-nums whitespace-nowrap shrink-0 {{ ($order->soup_extra ?? 0) > 0 ? 'text-[#E50914]' : 'text-slate-700' }}">฿{{ number_format((float) ($order->soup_extra ?? 0), 2) }}</span>
                                        </div>
                                        @if(!empty($order->notes))
                                            <div class="pt-1 text-slate-600">
                                                <span class="font-bold text-slate-700">หมายเหตุถึงครัว:</span> {{ $order->notes }}
                                            </div>
                                        @endif
                                    </div>

                                    <div class="kitchen-card-fade-mask pointer-events-none sticky bottom-0 inset-x-0 h-5 bg-gradient-to-t from-white via-white/85 to-transparent"></div>
                                </div>

                                <div class="kitchen-card-toggle-wrap shrink-0 bg-white pt-1.5 pb-2.5 relative z-20">
                                    <button type="button"
                                            id="toggle-kitchen-more-btn-{{ $order->id }}"
                                            onclick="toggleKitchenCardMoreItems({{ $order->id }})"
                                            class="kitchen-card-more-btn w-full py-1.5 text-xs font-bold text-[#D90012] border border-slate-900 hover:bg-rose-50 rounded-xl flex items-center justify-center gap-1 transition-colors cursor-pointer">
                                        <span id="toggle-kitchen-more-label-{{ $order->id }}">ดูเพิ่มเติม</span>
                                        <svg id="toggle-kitchen-more-icon-{{ $order->id }}" class="w-3.5 h-3.5 transition-transform" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                                        </svg>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- 3. Action Buttons & Details Modal Trigger -->
                        @if($isHistory)
                            <div class="kitchen-card-footer p-2.5 bg-slate-50 border-t border-slate-200 flex items-center justify-between gap-1.5">
                                <button type="button" onclick="openOrderModal({{ $order->id }})"
                                    class="kitchen-card-icon-btn kitchen-push-btn kitchen-push-btn-light w-8 h-8 rounded-xl bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 text-[10.5px] font-bold flex items-center justify-center shrink-0 cursor-pointer" title="ดูรายละเอียดแบบขยาย">
                                    <svg class="w-3.5 h-3.5 stroke-current" fill="none" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                    </svg>
                                </button>
                                <div class="kitchen-card-btn flex-1 min-w-0 h-8 px-2 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-[10px] font-extrabold flex items-center justify-center gap-1 whitespace-nowrap">
                                    <svg class="w-3.5 h-3.5 stroke-current shrink-0" fill="none" stroke-width="2.2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    <span class="truncate">สำเร็จแล้ว{{ $order->updated_at ? ' · ' . $order->updated_at->timezone('Asia/Bangkok')->format('H:i') : '' }}</span>
                                </div>
                            </div>
                        @elseif($orderChannel === 'delivery')
                            @php
                                $deliveryStep = (int) ($order->kitchen_step ?: ($order->status === 'ready' ? 3 : ($order->status === 'cooking' ? 2 : 1)));
                                $cookingStartedTs = $order->cooking_started_at ? $order->cooking_started_at->timestamp : null;
                            @endphp
                            <div class="kitchen-card-footer p-2.5 bg-slate-50 border-t border-slate-200 flex items-center gap-1.5">
                                @if($deliveryStep === 1)
                                    <!-- Step 1: 3 ปุ่ม -> 1.รับออร์เดอร์  2.แก้ไข  3.ยกเลิก -->
                                    <button type="button" onclick="updateDeliveryStep({{ $order->id }}, 'accept')"
                                        class="kitchen-card-btn kitchen-push-btn kitchen-push-btn-solid flex-1 min-w-0 h-8 px-2 rounded-xl bg-[#E50914] hover:bg-[#C8102E] text-white text-[10.5px] font-bold flex items-center justify-center gap-1 whitespace-nowrap cursor-pointer">
                                        <svg class="w-3.5 h-3.5 stroke-current shrink-0" fill="none" stroke-width="2.2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                        </svg>
                                        <span class="truncate">รับออร์เดอร์</span>
                                    </button>

                                    <button type="button" onclick="openDeliveryEditModal({{ $order->id }})"
                                        class="kitchen-card-btn kitchen-push-btn kitchen-push-btn-light h-8 px-2 rounded-xl bg-white hover:bg-slate-100 text-slate-800 border border-slate-200 text-[10.5px] font-bold flex items-center justify-center gap-1 whitespace-nowrap shrink-0 cursor-pointer">
                                        <svg class="w-3.5 h-3.5 stroke-current shrink-0" fill="none" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                        </svg>
                                        <span>แก้ไข</span>
                                    </button>

                                    <button type="button" onclick="openPinCancelModal({{ $order->id }})"
                                        class="kitchen-card-icon-btn kitchen-push-btn kitchen-push-btn-light w-8 h-8 rounded-full bg-white hover:bg-rose-50 text-slate-600 hover:text-rose-600 border border-slate-300 hover:border-rose-400 flex items-center justify-center shrink-0 cursor-pointer"
                                        title="ยกเลิกออร์เดอร์">
                                        <svg class="w-3.5 h-3.5 stroke-current" fill="none" stroke-width="1.9" viewBox="0 0 24 24">
                                            <circle cx="12" cy="12" r="9" />
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 9l-6 6M9 9l6 6" />
                                        </svg>
                                    </button>
                                @elseif($deliveryStep === 2)
                                    <!-- Step 2: 3 ปุ่ม -> 1.เริ่มทำออร์เดอร์ / นับถอยหลัง 10 นาที  2.พร้อมส่ง  3.ย้อนกลับสเต็ป 1 -->
                                    @if(!$cookingStartedTs)
                                        <button type="button" onclick="updateDeliveryStep({{ $order->id }}, 'start_cooking')"
                                            class="kitchen-card-btn kitchen-push-btn kitchen-push-btn-solid flex-1 min-w-0 h-8 px-2 rounded-xl bg-[#059669] hover:bg-[#047857] text-white text-[10.5px] font-bold flex items-center justify-center gap-1 whitespace-nowrap cursor-pointer">
                                            <svg class="w-3.5 h-3.5 stroke-current shrink-0" fill="none" stroke-width="2" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 18.657A8 8 0 016.343 7.343S7 9 9 10c0-2 .5-5 2.986-7C14 5 16.09 5.777 17.656 7.343A7.975 7.975 0 0120 13a7.975 7.975 0 01-2.343 5.657z" />
                                            </svg>
                                            <span class="truncate">เริ่มทำออร์เดอร์</span>
                                        </button>
                                    @else
                                        <div class="delivery-countdown-pill kitchen-card-btn flex-1 min-w-0 h-8 px-2 rounded-xl bg-emerald-50 border border-emerald-300 text-emerald-800 text-[10px] font-black flex items-center justify-center gap-1 whitespace-nowrap"
                                             data-started-ts="{{ $cookingStartedTs }}"
                                             data-duration="600">
                                            <svg class="w-3.5 h-3.5 stroke-current shrink-0" fill="none" stroke-width="2.2" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                            </svg>
                                            <span class="countdown-text font-mono">10:00</span>
                                        </div>
                                    @endif

                                    <button type="button" onclick="updateDeliveryStep({{ $order->id }}, 'mark_ready')"
                                        class="kitchen-card-btn kitchen-push-btn kitchen-push-btn-dark flex-1 min-w-0 h-8 px-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-[10.5px] font-bold flex items-center justify-center gap-1 whitespace-nowrap cursor-pointer">
                                        <svg class="w-3.5 h-3.5 stroke-current shrink-0" fill="none" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0" />
                                        </svg>
                                        <span class="truncate">พร้อมส่ง</span>
                                    </button>

                                    <button type="button" onclick="updateDeliveryStep({{ $order->id }}, 'back_to_step1')"
                                        class="kitchen-card-icon-btn kitchen-push-btn kitchen-push-btn-light w-8 h-8 rounded-xl bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 flex items-center justify-center shrink-0 cursor-pointer"
                                        title="ย้อนกลับไปแก้ไขในสเต็ปที่ 1">
                                        <svg class="w-3.5 h-3.5 stroke-current" fill="none" stroke-width="2.2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 14l-4-4 4-4" />
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 10h11a4 4 0 110 8h-1" />
                                        </svg>
                                    </button>
                                @else
                                    <!-- Step 3: 2 ปุ่ม -> 1.ไปที่โลเคชั่น  2.ส่งออร์เดอร์สำเร็จ -->
                                    <button type="button" onclick="openDeliveryLocation({{ $order->id }})"
                                        class="kitchen-card-btn kitchen-push-btn kitchen-push-btn-light flex-1 min-w-0 h-8 px-2 rounded-xl bg-white hover:bg-slate-100 text-slate-800 border border-slate-200 text-[10.5px] font-bold flex items-center justify-center gap-1 whitespace-nowrap cursor-pointer">
                                        <svg class="w-3.5 h-3.5 stroke-current shrink-0" fill="none" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                        </svg>
                                        <span class="truncate">ไปที่โลเคชั่น</span>
                                    </button>

                                    <button type="button" onclick="openDeliveryCompleteModal({{ $order->id }})"
                                        class="kitchen-card-btn kitchen-push-btn kitchen-push-btn-solid flex-1 min-w-0 h-8 px-2 rounded-xl bg-[#059669] hover:bg-[#047857] text-white text-[10.5px] font-bold flex items-center justify-center gap-1 whitespace-nowrap cursor-pointer">
                                        <svg class="w-3.5 h-3.5 stroke-current shrink-0" fill="none" stroke-width="2.2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                        <span class="truncate">ส่งออร์เดอร์สำเร็จ</span>
                                    </button>
                                @endif
                            </div>
                        @elseif($orderChannel === 'pos')
                            @php
                                $posStartedTs = ($order->cooking_started_at ?? $order->created_at)?->timestamp ?? time();
                                $posIsStopped = ($order->status === 'ready' || $order->status === 'completed');
                                $posStoppedTs = ($order->updated_at ?? $order->created_at)?->timestamp ?? time();
                            @endphp
                            <div class="kitchen-card-footer px-2 py-2 bg-slate-50 border-t border-slate-200 flex items-center gap-1.5">
                                <!-- ปุ่ม 1: ดูรายละเอียด -->
                                <button type="button" onclick="openOrderModal({{ $order->id }})"
                                    class="kitchen-card-icon-btn kitchen-push-btn kitchen-push-btn-light w-8 h-8 rounded-xl bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 text-[10.5px] font-bold flex items-center justify-center shrink-0 cursor-pointer" title="ดูรายละเอียดแบบขยาย">
                                    <svg class="w-3.5 h-3.5 stroke-current" fill="none" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                    </svg>
                                </button>

                                <!-- ปุ่ม 2: นับเวลา 10 นาที -->
                                <div class="pos-countdown-pill kitchen-card-btn h-8 px-2 rounded-xl bg-emerald-50 border border-emerald-300 text-emerald-800 text-[10px] font-black flex items-center justify-center gap-1 whitespace-nowrap shrink-0"
                                     data-started-ts="{{ $posStartedTs }}"
                                     data-duration="600"
                                     data-stopped="{{ $posIsStopped ? '1' : '0' }}"
                                     data-stopped-ts="{{ $posStoppedTs }}">
                                    <svg class="w-3.5 h-3.5 stroke-current shrink-0" fill="none" stroke-width="2.2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    <span class="countdown-text font-mono text-[10px] leading-none">10:00</span>
                                </div>

                                <!-- ปุ่ม 3: พร้อมรับแล้ว / ส่งมอบอาหารแล้ว -->
                                @if($order->status !== 'ready')
                                    <button type="button" onclick="updateStatus({{ $order->id }}, 'ready')"
                                        class="kitchen-card-btn kitchen-push-btn kitchen-push-btn-solid flex-1 min-w-0 h-8 px-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-[10px] font-bold flex items-center justify-center gap-1 whitespace-nowrap cursor-pointer">
                                        <svg class="w-3.5 h-3.5 stroke-current shrink-0" fill="none" stroke-width="2.1" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                                        </svg>
                                        <span class="truncate">พร้อมรับแล้ว</span>
                                    </button>
                                @else
                                    <button type="button" onclick="updateStatus({{ $order->id }}, 'completed')"
                                        class="kitchen-card-btn kitchen-push-btn kitchen-push-btn-dark flex-1 min-w-0 h-8 px-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-[10px] font-bold flex items-center justify-center gap-1 whitespace-nowrap cursor-pointer">
                                        <svg class="w-3.5 h-3.5 stroke-current shrink-0" fill="none" stroke-width="2.2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                        </svg>
                                        <span class="truncate">ส่งมอบอาหารแล้ว</span>
                                    </button>
                                @endif
                            </div>
                        @else
                            <div class="kitchen-card-footer p-2.5 bg-slate-50 border-t border-slate-200 flex items-center gap-1.5">
                                <button onclick="openOrderModal({{ $order->id }})" 
                                    class="kitchen-card-icon-btn kitchen-push-btn kitchen-push-btn-light w-8 h-8 rounded-xl bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 text-[10.5px] font-bold flex items-center justify-center shrink-0 cursor-pointer" title="ดูรายละเอียดแบบขยาย">
                                    <!-- Monochrome Eye / Expand SVG -->
                                    <svg class="w-3.5 h-3.5 stroke-current" fill="none" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                    </svg>
                                </button>

                                @if($order->status === 'pending' || $order->status === 'confirmed')
                                    <button onclick="updateStatus({{ $order->id }}, 'cooking')"
                                        class="kitchen-card-btn kitchen-push-btn kitchen-push-btn-solid flex-1 min-w-0 h-8 px-2 rounded-xl bg-rose-600 hover:bg-rose-500 text-white text-[10.5px] font-bold flex items-center justify-center gap-1 whitespace-nowrap cursor-pointer">
                                        <svg class="w-3.5 h-3.5 stroke-current shrink-0" fill="none" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 18.657A8 8 0 016.343 7.343S7 9 9 10c0-2 .5-5 2.986-7C14 5 16.09 5.777 17.656 7.343A7.975 7.975 0 0120 13a7.975 7.975 0 01-2.343 5.657z" />
                                        </svg>
                                        <span class="truncate">เริ่มย่าง/ต้ม</span>
                                    </button>
                                @elseif($order->status === 'cooking')
                                    <button onclick="updateStatus({{ $order->id }}, 'ready')"
                                        class="kitchen-card-btn kitchen-push-btn kitchen-push-btn-solid flex-1 min-w-0 h-8 px-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-[10.5px] font-bold flex items-center justify-center gap-1 whitespace-nowrap cursor-pointer">
                                        <svg class="w-3.5 h-3.5 stroke-current shrink-0" fill="none" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                                        </svg>
                                        <span class="truncate">พร้อมรับแล้ว</span>
                                    </button>
                                @elseif($order->status === 'ready')
                                    <button onclick="updateStatus({{ $order->id }}, 'completed')"
                                        class="kitchen-card-btn kitchen-push-btn kitchen-push-btn-dark flex-1 min-w-0 h-8 px-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-[10.5px] font-bold flex items-center justify-center gap-1 whitespace-nowrap cursor-pointer">
                                        <svg class="w-3.5 h-3.5 stroke-current shrink-0" fill="none" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                        </svg>
                                        <span class="truncate">ส่งมอบอาหารแล้ว</span>
                                    </button>
                                @endif
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
            <div id="kitchen-filter-empty" class="hidden bg-white border border-slate-200/90 rounded-2xl p-8 text-center text-slate-400 shadow-sm mt-2">
                <p class="text-xs font-black text-slate-700">ไม่พบออเดอร์ที่ตรงกับการค้นหาหรือตัวกรอง</p>
                <button type="button" onclick="resetKitchenFilters()" class="mt-2.5 px-3 py-1 rounded-full bg-rose-50 hover:bg-rose-100 text-[#E50914] text-[10.5px] font-bold transition-colors cursor-pointer">
                    ล้างตัวกรองทั้งหมด
                </button>
            </div>
        </div>
            </div> <!-- End of #kitchen-left-scale-wrap -->
        </div> <!-- End of LEFT: KITCHEN DISPLAY (จอคุมเตาย่าง & หม้อซุป) -->

        <!-- RIGHT: DOCKED SLIDEABLE ADMIN CHAT (Locked Flush Top & Right Edge Always) -->
        <aside id="kitchen-side-chat-panel" data-collapsed="false"
               class="w-full xl:w-[392px] 2xl:w-[408px] shrink-0 h-[560px] flex flex-col bg-white border-t xl:border-t-0 xl:border-l border-slate-200/95 shadow-xl overflow-hidden xl:rounded-none rounded-t-2xl">
            <div class="w-full xl:w-[392px] 2xl:w-[408px] h-full flex flex-col min-h-0 bg-white">
                <!-- Card Top Collapse Header (Single Clean พับแถบขวา Button Only) -->
                <div class="px-2.5 py-1.5 bg-white border-b border-slate-200/90 flex items-center justify-between gap-1.5 shrink-0">
                    <div class="flex items-center gap-1.5 min-w-0">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse shrink-0"></span>
                        <span class="text-[10.5px] font-extrabold text-slate-900 truncate">แชทลูกค้า (ทุกแพลตฟอร์ม)</span>
                    </div>
                    <div class="flex items-center shrink-0">
                        <button type="button" id="btn-toggle-kitchen-right-panel" onclick="toggleKitchenRightPanel(false)"
                                title="สไลด์พับแถบแชทขวาเพื่อให้การ์ดออเดอร์ขยายเต็มหน้าจอ"
                                class="kitchen-push-btn kitchen-push-btn-light h-6 px-2 rounded-md bg-slate-100 hover:bg-slate-200/80 text-slate-800 inline-flex items-center gap-1 text-[9.5px] font-bold cursor-pointer">
                            <svg class="w-3.5 h-3.5 stroke-current shrink-0" fill="none" stroke-width="1.9" viewBox="0 0 24 24">
                                <rect x="3" y="4" width="18" height="16" rx="2"/>
                                <path stroke-linecap="round" d="M15 4v16"/>
                            </svg>
                            <span>พับแถบขวา</span>
                        </button>
                    </div>
                </div>

                <iframe id="kitchen-side-chat-frame" 
                        src="{{ route('kitchen.chat', array_filter(['order_no' => request('chat_order') ?: request('order_no')])) }}" 
                        class="w-full h-full border-0 flex-1 bg-white"
                        title="แชทลูกค้า (ฝั่งแอดมิน / จอครัว) เปิดค้างตลอดเวลา">
                </iframe>
            </div>
        </aside>

        <!-- Floating Right-Edge Reopen Handle when Chat Panel is Collapsed (Single Sidebar Icon) -->
        <button type="button" id="kitchen-right-reopen-tab" onclick="toggleKitchenRightPanel(true)"
                title="สไลด์เปิดแถบแชทลูกค้าฝั่งขวา" aria-label="สไลด์เปิดแถบแชทขวา"
                class="hidden fixed right-0 top-1/2 -translate-y-1/2 z-40 w-7 h-8 rounded-l-xl bg-white/95 hover:bg-slate-100 active:scale-95 border border-r-0 border-slate-300 shadow-lg text-slate-800 hover:text-slate-950 items-center justify-center cursor-pointer transition">
            <svg class="w-3.5 h-3.5 stroke-current" fill="none" stroke-width="1.9" viewBox="0 0 24 24">
                <rect x="3" y="4" width="18" height="16" rx="2"/>
                <path stroke-linecap="round" d="M15 4v16"/>
            </svg>
        </button>
        <script>
            function syncKitchenHeaderOffset() {
                const headerEl = document.getElementById('app-main-header');
                const isEmbedded = document.documentElement.classList.contains('is-embedded-pane') || window.self !== window.top;
                const h = (!isEmbedded && headerEl && headerEl.offsetParent !== null)
                    ? Math.round(headerEl.getBoundingClientRect().height)
                    : 0;
                document.documentElement.style.setProperty('--app-header-h', h + 'px');
            }
            syncKitchenHeaderOffset();
            window.addEventListener('resize', syncKitchenHeaderOffset);
            try {
                if (localStorage.getItem('kitchen_side_chat_open') === '0') {
                    document.getElementById('kitchen-side-chat-panel')?.setAttribute('data-collapsed', 'true');
                }
            } catch (e) {}
        </script>

    </div>
</div>

<!-- 4. Order Details Modal (ป๊อปอัปเรียบหรู พรีเมียม อ่านง่าย โทนสว่าง สะอาดตา พร้อมไอคอนสีเดียว) -->
<div id="order-detail-modal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs hidden flex items-center justify-center p-3">
    <div class="bg-white rounded-2xl max-w-md w-full shadow-2xl overflow-hidden border border-slate-200 flex flex-col max-h-[88vh] animate-in fade-in zoom-in-95 duration-150">
        <!-- Modal Top Header (Light Elegant White & Slate-50) -->
        <div class="p-3.5 bg-slate-50 border-b border-slate-200/90 flex justify-between items-center">
            <div class="flex items-center space-x-2.5">
                <div class="px-2.5 py-1 rounded-xl bg-rose-600 text-white font-black text-base tracking-tight shadow-sm shadow-rose-900/20" id="modal-queue-tag">
                    A01
                </div>
                <div>
                    <div class="flex items-center space-x-1.5">
                        <h3 class="font-black text-xs sm:text-sm text-slate-900" id="modal-order-no">MS-POS-001</h3>
                        <span id="modal-channel-badge" class="px-1.5 py-0.5 rounded-md text-[9px] font-bold border flex items-center space-x-1"></span>
                    </div>
                    <span class="text-[10.5px] text-slate-500 font-medium" id="modal-customer-info">ลูกค้าหน้าร้าน</span>
                </div>
            </div>
            <button onclick="closeOrderModal()" class="w-7 h-7 rounded-xl bg-white border border-slate-200 text-slate-400 hover:text-slate-800 hover:bg-slate-100 flex items-center justify-center transition-colors shadow-xs cursor-pointer">
                <svg class="w-4 h-4 stroke-current" fill="none" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <div class="p-3.5 overflow-y-auto space-y-2.5 text-[11px]">
            <!-- Pickup Info Box -->
            <div class="p-2.5 bg-amber-50/70 rounded-xl border border-amber-200/70 flex justify-between items-center">
                <div class="flex items-center space-x-1.5 text-amber-950 font-medium">
                    <svg class="w-3.5 h-3.5 text-amber-700 stroke-current shrink-0" fill="none" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span>เวลานัดรับสินค้า:</span>
                </div>
                <strong class="font-bold text-amber-900 text-xs" id="modal-pickup-time">ทันที</strong>
            </div>

            <div id="modal-notes-box" class="hidden p-2.5 bg-rose-50/70 rounded-xl border border-rose-100 text-[10.5px] text-rose-950 flex items-start space-x-1.5">
                <svg class="w-3.5 h-3.5 text-rose-600 stroke-current shrink-0 mt-0.5" fill="none" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z"/>
                </svg>
                <div>
                    <span class="font-bold text-rose-700">หมายเหตุจากลูกค้า:</span>
                    <span class="text-rose-900 ml-1" id="modal-notes-text"></span>
                </div>
            </div>

            <!-- Items Container -->
            <div>
                <span class="text-[9.5px] font-bold text-slate-400 uppercase tracking-wider block mb-2">รายการไม้หม่าล่าที่สั่งทั้งหมด:</span>
                <div class="space-y-2" id="modal-items-list">
                    <!-- Populated by JS -->
                </div>
            </div>
        </div>

        <!-- Modal Footer Actions -->
        <div class="p-3 bg-slate-50 border-t border-slate-200/90 flex items-center justify-between gap-2">
            <button onclick="closeOrderModal()" class="py-1.5 px-3 rounded-lg border border-slate-200 bg-white text-[11px] font-semibold text-slate-700 hover:bg-slate-100 shadow-xs cursor-pointer">
                ปิดหน้าต่าง
            </button>
            <div id="modal-action-slot" class="flex-1 max-w-xs">
                <!-- Populated by JS for quick status update inside modal -->
            </div>
        </div>
    </div>
</div>

<!-- 5. Daily & Advance Order History Popup Modal (Slides Left/Right across Dates, 3/4/5 Cols) -->
@php
    $kdsTodayBangkok = \Carbon\Carbon::today('Asia/Bangkok');
    $kdsTodayKey = $kdsTodayBangkok->format('Y-m-d');
    $kdsYesterdayKey = $kdsTodayBangkok->copy()->subDay()->format('Y-m-d');
    $kdsTomorrowKey = $kdsTodayBangkok->copy()->addDay()->format('Y-m-d');
    $kdsThaiMonths = [
        1 => 'ม.ค.', 2 => 'ก.พ.', 3 => 'มี.ค.', 4 => 'เม.ย.',
        5 => 'พ.ค.', 6 => 'มิ.ย.', 7 => 'ก.ค.', 8 => 'ส.ค.',
        9 => 'ก.ย.', 10 => 'ต.ค.', 11 => 'พ.ย.', 12 => 'ธ.ค.',
    ];
    $kdsTodayDisplay = $kdsTodayBangkok->day . ' ' . ($kdsThaiMonths[$kdsTodayBangkok->month] ?? '') . ' ' . ($kdsTodayBangkok->year + 543);
@endphp
<div id="modal-kitchen-history"
     onclick="if (event.target === this) closeKitchenHistoryModal()"
     class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs hidden flex items-center justify-center p-2.5 sm:p-4 lg:p-6">
    <div class="bg-slate-50 rounded-2xl max-w-[1320px] w-full max-h-[91vh] shadow-2xl border border-slate-200 flex flex-col overflow-hidden">
        <!-- Modal Top Header & Daily Date Slide Navigator -->
        <div class="px-3.5 py-2.5 sm:px-4 sm:py-3 bg-white border-b border-slate-200 flex flex-wrap items-center justify-between gap-2.5 shrink-0">
            <div class="flex items-center gap-2.5 min-w-0">
                <div class="w-9 h-9 rounded-xl bg-slate-900 text-white flex items-center justify-center shrink-0 shadow-xs">
                    <svg class="w-4.5 h-4.5 stroke-current" fill="none" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                <div class="min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <h3 class="text-sm sm:text-[15px] font-black text-slate-900 tracking-tight whitespace-nowrap">ประวัติทำรายการ</h3>
                        <span class="px-2 py-0.5 rounded-full bg-slate-900 text-white text-[11px] font-black tabular-nums leading-none">
                            <span id="history-modal-count-badge">{{ $completedCount ?? $completedOrders->count() }}</span> บิล
                        </span>
                        <span id="history-modal-relative-badge" class="px-2 py-0.5 rounded-full bg-slate-100 border border-slate-200 text-slate-700 text-[10px] font-bold whitespace-nowrap">วันนี้</span>
                    </div>
                    <p class="text-[10px] text-slate-500 font-medium mt-0.5">
                        อัปเดตประวัติเฉพาะรายวัน (รีเซ็ตอัตโนมัติขึ้นวันใหม่ 00:00 น.) · สไลด์ซ้าย-ขวาเพื่อดูเมื่อวานหรือออเดอร์สั่งล่วงหน้า
                    </p>
                </div>
            </div>

            <!-- Date Picker (วัน เดือน ปี) + Left/Right Slide Arrows + Quick Day Pills -->
            <div class="flex items-center gap-1.5 flex-wrap ml-auto">
                <div class="inline-flex items-center bg-slate-100 border border-slate-200 rounded-xl p-0.5 gap-0.5 shadow-2xs">
                    <button type="button" id="btn-history-prev-day" onclick="slideKitchenHistoryDate(-1)"
                            class="kitchen-push-btn w-8 h-8 rounded-lg bg-white hover:bg-slate-50 text-slate-700 border border-slate-200/80 flex items-center justify-center cursor-pointer transition-all"
                            title="สไลด์ดูวันก่อนหน้า">
                        <svg class="w-4 h-4 stroke-current" fill="none" stroke-width="2.4" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
                        </svg>
                    </button>

                    <label for="history-date-picker" id="history-date-picker-trigger"
                           class="relative h-8 px-3 rounded-lg bg-white hover:bg-slate-50 border border-slate-200/80 inline-flex items-center gap-1.5 cursor-pointer select-none transition-colors"
                           title="เลือกวัน เดือน ปี">
                        <svg class="w-3.5 h-3.5 text-slate-700 stroke-current shrink-0" fill="none" stroke-width="2" viewBox="0 0 24 24">
                            <rect x="3" y="4" width="18" height="18" rx="2"/>
                            <path stroke-linecap="round" d="M16 2v4M8 2v4M3 10h18"/>
                        </svg>
                        <span id="history-date-display-text" class="text-[11.5px] sm:text-xs font-black text-slate-900 tabular-nums whitespace-nowrap">{{ $kdsTodayDisplay }}</span>
                        <input type="date" id="history-date-picker" value="{{ $kdsTodayKey }}"
                               onchange="jumpKitchenHistoryToDate(this.value)"
                               class="absolute inset-0 w-full h-full opacity-0 cursor-pointer">
                    </label>

                    <button type="button" id="btn-history-next-day" onclick="slideKitchenHistoryDate(1)"
                            class="kitchen-push-btn w-8 h-8 rounded-lg bg-white hover:bg-slate-50 text-slate-700 border border-slate-200/80 flex items-center justify-center cursor-pointer transition-all"
                            title="สไลด์ดูวันถัดไป (สั่งล่วงหน้า)">
                        <svg class="w-4 h-4 stroke-current" fill="none" stroke-width="2.4" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                        </svg>
                    </button>
                </div>

                <div class="hidden md:inline-flex items-center bg-white border border-slate-200 rounded-xl p-0.5 gap-0.5 text-[10.5px] font-bold">
                    <button type="button" id="btn-history-jump-yesterday" data-target-date="{{ $kdsYesterdayKey }}"
                            onclick="jumpKitchenHistoryToDate('{{ $kdsYesterdayKey }}')"
                            class="px-2.5 py-1.5 rounded-lg text-slate-600 hover:bg-slate-100 cursor-pointer transition-colors">เมื่อวาน</button>
                    <button type="button" id="btn-history-jump-today" data-target-date="{{ $kdsTodayKey }}"
                            onclick="jumpKitchenHistoryToDate('{{ $kdsTodayKey }}')"
                            class="px-2.5 py-1.5 rounded-lg bg-slate-900 text-white cursor-pointer transition-colors">วันนี้</button>
                    <button type="button" id="btn-history-jump-tomorrow" data-target-date="{{ $kdsTomorrowKey }}"
                            onclick="jumpKitchenHistoryToDate('{{ $kdsTomorrowKey }}')"
                            class="px-2.5 py-1.5 rounded-lg text-slate-600 hover:bg-slate-100 cursor-pointer transition-colors">พรุ่งนี้</button>
                </div>

                <button type="button" onclick="closeKitchenHistoryModal()"
                        class="w-8 h-8 rounded-xl bg-white border border-slate-200 text-slate-500 hover:text-slate-900 hover:bg-slate-100 flex items-center justify-center transition-colors cursor-pointer shrink-0"
                        title="ปิดหน้าต่างประวัติ">
                    <svg class="w-4 h-4 stroke-current" fill="none" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
        </div>

        <!-- Popup Inner Toolbar matching Image 3 Style (Title + Search + 3/4/5 Row Toggle + Sort) -->
        <div class="px-3.5 pt-3 pb-2 shrink-0">
            <div id="history-modal-toolbar" class="bg-white rounded-xl border border-slate-200/90 shadow-xs px-3 py-2 flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2 whitespace-nowrap shrink-0">
                    <span class="w-1 h-4 rounded-full bg-[#E50914] block shrink-0"></span>
                    <h4 class="text-[13.5px] font-black text-slate-900 tracking-tight whitespace-nowrap">รายการประวัติทำรายการ</h4>
                    <span class="text-[11px] font-medium text-slate-500 whitespace-nowrap">(<span id="history-visible-count">{{ $completedOrders->count() }}</span> บิล)</span>
                </div>

                <div class="flex items-center gap-1.5 w-full sm:w-auto justify-end flex-nowrap overflow-x-auto no-scrollbar">
                    <!-- Quick Search Input -->
                    <div class="relative flex-1 sm:w-48 sm:flex-initial">
                        <input type="text" id="history-search-input"
                               oninput="applyHistoryModalFiltersAndLayout()"
                               placeholder="ค้นหาคิว ชื่อ เบอร์ หรือเมนู..."
                               class="w-full pl-7 pr-2.5 py-1 bg-white border border-slate-200/90 rounded-full text-[10.5px] font-medium text-slate-700 placeholder:text-slate-400 focus:outline-none focus:border-[#E50914] shadow-2xs">
                        <svg class="w-3 h-3 text-slate-400 absolute left-2.5 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </div>

                    <!-- 3 / 4 / 5 Items per Row Toggle -->
                    <div class="flex items-center bg-white border border-slate-200/90 rounded-full p-0.5 shadow-2xs shrink-0" title="เลือกการแสดงผลจำนวนรายการต่อแถว (3 / 4 / 5)">
                        <button type="button" onclick="setHistoryGridColumns(3)" id="btn-history-grid-3"
                                class="history-grid-toggle-btn px-2 py-0.5 rounded-full text-[10px] font-bold flex items-center gap-1 transition-all text-slate-500 hover:text-slate-800 hover:bg-slate-100 cursor-pointer"
                                title="แสดง 3 รายการต่อแถว">
                            <svg class="w-3 h-3 fill-current" viewBox="0 0 20 20">
                                <rect x="2" y="7" width="4" height="6" rx="1"/>
                                <rect x="8" y="7" width="4" height="6" rx="1"/>
                                <rect x="14" y="7" width="4" height="6" rx="1"/>
                            </svg>
                            <span class="text-[9.5px] leading-none">3</span>
                        </button>

                        <button type="button" onclick="setHistoryGridColumns(4)" id="btn-history-grid-4"
                                class="history-grid-toggle-btn px-2 py-0.5 rounded-full text-[10px] font-bold flex items-center gap-1 transition-all bg-[#E50914] text-white shadow-2xs cursor-pointer"
                                title="แสดง 4 รายการต่อแถว">
                            <svg class="w-3 h-3 fill-current" viewBox="0 0 20 20">
                                <rect x="1.5" y="7" width="3.2" height="6" rx="0.8"/>
                                <rect x="6.1" y="7" width="3.2" height="6" rx="0.8"/>
                                <rect x="10.7" y="7" width="3.2" height="6" rx="0.8"/>
                                <rect x="15.3" y="7" width="3.2" height="6" rx="0.8"/>
                            </svg>
                            <span class="text-[9.5px] leading-none">4</span>
                        </button>

                        <button type="button" onclick="setHistoryGridColumns(5)" id="btn-history-grid-5"
                                class="history-grid-toggle-btn px-2 py-0.5 rounded-full text-[10px] font-bold flex items-center gap-1 transition-all text-slate-500 hover:text-slate-800 hover:bg-slate-100 cursor-pointer"
                                title="แสดง 5 รายการต่อแถว">
                            <svg class="w-3.5 h-3 fill-current" viewBox="0 0 24 20">
                                <rect x="1" y="7" width="3" height="6" rx="0.8"/>
                                <rect x="5.75" y="7" width="3" height="6" rx="0.8"/>
                                <rect x="10.5" y="7" width="3" height="6" rx="0.8"/>
                                <rect x="15.25" y="7" width="3" height="6" rx="0.8"/>
                                <rect x="20" y="7" width="3" height="6" rx="0.8"/>
                            </svg>
                            <span class="text-[9.5px] leading-none">5</span>
                        </button>
                    </div>

                    <!-- Sort Dropdown -->
                    <div class="relative shrink-0">
                        <select id="history-sort-select" onchange="applyHistoryModalFiltersAndLayout()"
                                class="appearance-none bg-white border border-slate-200/90 hover:border-slate-300 rounded-full pl-2.5 pr-6 py-1 text-[10.5px] font-bold text-slate-700 shadow-2xs focus:outline-none focus:border-[#E50914] cursor-pointer">
                            <option value="newest">เรียงตาม : ล่าสุดก่อน</option>
                            <option value="oldest">เรียงตาม : คิวมาก่อน (FIFO)</option>
                            <option value="highest_total">ยอดรวม : สูงสุดก่อน</option>
                        </select>
                        <svg class="w-3 h-3 text-slate-500 absolute right-2 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </div>
                </div>
            </div>
        </div>

        <!-- Scrollable Slide Viewport -->
        <div id="kitchen-history-slide-stage" class="flex-1 min-h-0 overflow-y-auto overflow-x-hidden px-3.5 pb-4 pt-1">
            <div id="kitchen-history-loading" class="hidden mb-2 px-3 py-1.5 rounded-xl bg-white border border-slate-200 text-[11px] font-bold text-slate-600 flex items-center justify-center gap-2">
                <svg class="w-3.5 h-3.5 animate-spin stroke-current" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                </svg>
                <span>กำลังสไลด์โหลดรายการ...</span>
            </div>

            <div id="kitchen-history-orders-grid" data-cols="4" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-3 items-start">
                @include('pos.partials.kitchen-history-cards', [
                    'orders' => $completedOrders,
                    'storeCtx' => $storeCtx ?? null,
                    'targetDate' => $kdsTodayKey,
                    'todayDate' => $kdsTodayKey,
                    'isFutureDate' => false,
                ])
            </div>

            <div id="kitchen-history-filter-empty" class="hidden bg-white border border-slate-200/90 rounded-2xl p-8 text-center text-slate-400 shadow-2xs mt-2">
                <p class="text-xs font-black text-slate-700">ไม่พบประวัติออเดอร์ที่ตรงกับคำค้นหาในวันนี้</p>
            </div>
        </div>
    </div>
</div>

@push('scripts')
@php
    $allKitchenOrdersMap = $activeOrders->concat($completedOrders ?? collect())->keyBy('id');
@endphp
<script id="kitchen-data-script" type="application/json">
@json($allKitchenOrdersMap)
</script>
<script>
    // All active & completed orders data for modal preview (+ date-slided history lookup)
    let activeOrdersMap = @json($allKitchenOrdersMap);
    let historyOrdersMap = {};
    let kitchenDailyHistoryCount = {{ (int) ($completedCount ?? $completedOrders->count()) }};

    function setKitchenHistoryBadgeCount(count) {
        const safeCount = Math.max(0, Number(count) || 0);
        kitchenDailyHistoryCount = safeCount;
        const tabBadge = document.getElementById('tab-count-history');
        if (tabBadge) tabBadge.textContent = String(safeCount);
    }

    function openOrderModal(orderId) {
        const order = activeOrdersMap[orderId] || historyOrdersMap[orderId];
        if (!order) return;

        document.getElementById('modal-queue-tag').innerText = order.queue_number;
        document.getElementById('modal-order-no').innerText = order.order_no;
        document.getElementById('modal-customer-info').innerText = `${order.customer_name} ${order.customer_phone ? '(' + order.customer_phone + ')' : ''}`;
        document.getElementById('modal-pickup-time').innerText = order.pickup_time || 'หน้าร้าน (ปรุงและส่งมอบทันที)';

        const channelBadge = document.getElementById('modal-channel-badge');
        if (order.order_type === 'online') {
            channelBadge.className = 'px-2 py-0.5 rounded-lg text-[10px] font-bold border flex items-center space-x-1 bg-emerald-50 text-emerald-800 border-emerald-200';
            channelBadge.innerHTML = `
                <svg class="w-3 h-3 stroke-current" fill="none" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z" /></svg>
                <span>ออนไลน์ (รับเอง)</span>
            `;
        } else {
            channelBadge.className = 'px-2 py-0.5 rounded-lg text-[10px] font-bold border flex items-center space-x-1 bg-slate-100 text-slate-700 border-slate-200';
            channelBadge.innerHTML = `
                <svg class="w-3 h-3 stroke-current" fill="none" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" /></svg>
                <span>หน้าร้าน</span>
            `;
        }

        const notesBox = document.getElementById('modal-notes-box');
        const notesText = document.getElementById('modal-notes-text');
        if (order.notes) {
            notesText.innerText = order.notes;
            notesBox.classList.remove('hidden');
        } else {
            notesBox.classList.add('hidden');
        }

        const listContainer = document.getElementById('modal-items-list');
        let html = '';
        order.items.forEach(item => {
            let cookingBadge = '';
            if (item.cooking_type === 'grill') {
                if (item.grill_style === 'brush') {
                    cookingBadge = `
                        <span class="inline-flex items-center space-x-1 px-2 py-0.5 rounded-lg text-[11px] font-bold bg-amber-50 text-amber-900 border border-amber-200">
                            <svg class="w-3 h-3 stroke-current" fill="none" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                            <span>ย่างทาซอส</span>
                        </span>
                    `;
                } else {
                    cookingBadge = `
                        <span class="inline-flex items-center space-x-1 px-2 py-0.5 rounded-lg text-[11px] font-bold bg-rose-50 text-rose-900 border border-rose-200">
                            <svg class="w-3 h-3 stroke-current" fill="none" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a7 7 0 01-7 7m7-7a7 7 0 00-7-7m-7 7a7 7 0 007 7m-7-7a7 7 0 017-7"/></svg>
                            <span>ย่างจุ่มซอส</span>
                        </span>
                    `;
                }
            } else {
                const soupTitle = item.soup_style === 'mala_rich' ? 'ซุปหม่าล่าน้ำข้น' : (item.soup_style === 'tomyum_rich' ? 'ซุปต้มยำน้ำข้น' : 'ซุปน้ำดำญี่ปุ่น');
                cookingBadge = `
                    <span class="inline-flex items-center space-x-1 px-2 py-0.5 rounded-lg text-[11px] font-bold bg-red-50 text-red-900 border border-red-200">
                        <svg class="w-3 h-3 stroke-current" fill="none" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21a9 9 0 009-9H3a9 9 0 009 9z"/><path stroke-linecap="round" stroke-linejoin="round" d="M8 7v2m4-3v3m4-2v2"/></svg>
                        <span>${soupTitle}</span>
                    </span>
                `;
            }

            let spiceBadge = '';
            if (item.spiciness_level === 'hot') {
                spiceBadge = `
                    <span class="inline-flex items-center space-x-1 px-2 py-0.5 rounded-lg text-[11px] font-extrabold bg-rose-50 text-rose-700 border border-rose-200">
                        <svg class="w-3 h-3 fill-rose-600 stroke-rose-600" viewBox="0 0 24 24"><path d="M12 2C11.5 2 11 2.2 10.6 2.6L9.2 4H7C5.3 4 4 5.3 4 7C4 8.7 5.3 10 7 10V11C7 16 10 21 16 22C16.6 22 17 21.6 17 21C17 20.4 16.6 20 16 20C11.8 19.2 9.2 15.6 9 11.7C10.1 11.9 11.2 12 12 12C16.4 12 20 8.4 20 4C20 3.4 19.8 2.8 19.4 2.4C19 2 18.4 1.8 17.8 1.9C16.8 2.1 15.6 2.7 14.5 3.5C13.8 2.6 12.9 2 12 2Z"/></svg>
                        <span>เผ็ดมาก</span>
                    </span>
                `;
            } else if (item.spiciness_level === 'medium') {
                spiceBadge = `
                    <span class="inline-flex items-center space-x-1 px-2 py-0.5 rounded-lg text-[11px] font-bold bg-amber-50 text-amber-800 border border-amber-200">
                        <svg class="w-3 h-3 fill-amber-500 stroke-amber-500" viewBox="0 0 24 24"><path d="M12 2C11.5 2 11 2.2 10.6 2.6L9.2 4H7C5.3 4 4 5.3 4 7C4 8.7 5.3 10 7 10V11C7 16 10 21 16 22C16.6 22 17 21.6 17 21C17 20.4 16.6 20 16 20C11.8 19.2 9.2 15.6 9 11.7C10.1 11.9 11.2 12 12 12C16.4 12 20 8.4 20 4C20 3.4 19.8 2.8 19.4 2.4C19 2 18.4 1.8 17.8 1.9C16.8 2.1 15.6 2.7 14.5 3.5C13.8 2.6 12.9 2 12 2Z"/></svg>
                        <span>เผ็ดกลาง</span>
                    </span>
                `;
            } else if (item.spiciness_level === 'mild') {
                spiceBadge = `
                    <span class="inline-flex items-center space-x-1 px-2 py-0.5 rounded-lg text-[11px] font-medium bg-slate-50 text-slate-700 border border-slate-200">
                        <svg class="w-3 h-3 stroke-slate-500" fill="none" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 18.657A8 8 0 016.343 7.343S7 9 9 10c0-2 .5-5 2.986-7C14 5 16.09 5.777 17.656 7.343A7.975 7.975 0 0120 13a7.975 7.975 0 01-2.343 5.657z" /></svg>
                        <span>เผ็ดน้อย</span>
                    </span>
                `;
            } else {
                spiceBadge = `
                    <span class="inline-flex items-center space-x-1 px-2 py-0.5 rounded-lg text-[11px] font-normal bg-slate-50 text-slate-400 border border-slate-200">
                        <svg class="w-3 h-3 stroke-slate-400" fill="none" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M18 12H6"/></svg>
                        <span>ไม่เผ็ด</span>
                    </span>
                `;
            }

            html += `
                <div class="p-2.5 bg-slate-50/80 rounded-xl border border-slate-200/80 flex justify-between items-start text-[10.5px]">
                    <div class="space-y-1 flex-1 pr-2">
                        <div class="flex items-center font-bold text-slate-900 text-xs">
                            <span class="text-rose-600 font-black mr-1.5">${item.quantity_sticks}x</span>
                            <span>${item.product_name}</span>
                        </div>
                        <div class="flex flex-wrap gap-1 pt-0.5">
                            ${cookingBadge}
                            ${spiceBadge}
                        </div>
                        ${item.special_instructions ? `
                            <div class="text-[9.5px] text-amber-950 bg-amber-50 px-1.5 py-0.5 rounded-md border border-amber-200/50 mt-1 flex items-center space-x-1">
                                <svg class="w-2.5 h-2.5 text-amber-700 stroke-current shrink-0" fill="none" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z"/></svg>
                                <span>${item.special_instructions}</span>
                            </div>
                        ` : ''}
                    </div>
                    <div class="px-2 py-0.5 rounded-lg bg-white border border-slate-200 font-black text-slate-700 text-[10.5px] shrink-0 shadow-xs">
                        ${item.quantity_sticks} ไม้
                    </div>
                </div>
            `;
        });
        listContainer.innerHTML = html;

        // Populate action slot in modal
        const actionSlot = document.getElementById('modal-action-slot');
        if (order.status === 'pending' || order.status === 'confirmed') {
            actionSlot.innerHTML = `
                <button onclick="updateStatus(${order.id}, 'cooking')" class="w-full py-2 px-3 rounded-lg bg-rose-600 hover:bg-rose-500 text-white text-[11px] font-bold shadow-md shadow-rose-600/20 transition-all flex items-center justify-center space-x-1.5 cursor-pointer">
                    <svg class="w-3.5 h-3.5 stroke-current" fill="none" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 18.657A8 8 0 016.343 7.343S7 9 9 10c0-2 .5-5 2.986-7C14 5 16.09 5.777 17.656 7.343A7.975 7.975 0 0120 13a7.975 7.975 0 01-2.343 5.657z" /></svg>
                    <span>เริ่มย่าง/ต้ม</span>
                </button>
            `;
        } else if (order.status === 'cooking') {
            actionSlot.innerHTML = `
                <button onclick="updateStatus(${order.id}, 'ready')" class="w-full py-2 px-3 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white text-[11px] font-bold shadow-md shadow-emerald-600/20 transition-all flex items-center justify-center space-x-1.5 cursor-pointer">
                    <svg class="w-3.5 h-3.5 stroke-current" fill="none" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" /></svg>
                    <span>พร้อมรับแล้ว</span>
                </button>
            `;
        } else if (order.status === 'ready') {
            actionSlot.innerHTML = `
                <button onclick="updateStatus(${order.id}, 'completed')" class="w-full py-2 px-3 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-[11px] font-bold shadow-xs transition-all flex items-center justify-center space-x-1.5 cursor-pointer">
                    <svg class="w-3.5 h-3.5 stroke-current" fill="none" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>
                    <span>ส่งมอบอาหารแล้ว</span>
                </button>
            `;
        } else {
            actionSlot.innerHTML = '';
        }

        document.getElementById('order-detail-modal').classList.remove('hidden');
    }

    function closeOrderModal() {
        document.getElementById('order-detail-modal').classList.add('hidden');
    }

    // Tactile press feel & fast optimistic per-card state transitions
    const kitchenOrderBusySet = new Set();
    let kitchenMutationEpoch = 0;
    let pendingForceKitchenSync = false;
    let quietPostMutationTimer = null;

    document.addEventListener('pointerdown', (e) => {
        const btn = e.target?.closest?.('.kitchen-push-btn');
        if (!btn || btn.disabled) return;
        btn.classList.add('is-pressed');
        const release = () => btn.classList.remove('is-pressed');
        btn.addEventListener('pointerup', release, { once: true });
        btn.addEventListener('pointerleave', release, { once: true });
        btn.addEventListener('pointercancel', release, { once: true });
        setTimeout(release, 220);
    });

    function scheduleQuietKitchenPostMutationSync() {
        window.__kitchenSyncVersion = '';
        if (quietPostMutationTimer) clearTimeout(quietPostMutationTimer);
        quietPostMutationTimer = setTimeout(() => {
            syncKitchenOrdersSilently(true);
        }, 420);
    }

    function updateKitchenCardBorderAndStepper(card, order, channel) {
        if (!card || !order) return;
        const st = order.status || 'confirmed';
        const isHistory = (st === 'completed');

        const baseBorder = 'kitchen-order-card bg-white rounded-2xl border border-slate-200/90 shadow-sm hover:shadow-md transition-all flex flex-col justify-between overflow-hidden ';
        const borderStatusCls = st === 'cooking'
            ? 'border-t-4 border-t-rose-600 ring-2 ring-rose-500/10'
            : (st === 'ready'
                ? 'border-t-4 border-t-emerald-500 ring-2 ring-emerald-500/10'
                : ((st === 'pending' || st === 'confirmed') ? 'border-t-4 border-t-amber-500' : 'border-t-4 border-t-slate-400'));
        const hiddenCls = card.classList.contains('hidden') ? ' hidden' : '';
        card.className = baseBorder + borderStatusCls + hiddenCls;

        card.dataset.status = st;
        card.dataset.isHistory = isHistory ? '1' : '0';

        const tl = card.querySelector('[data-order-timeline]');
        if (!tl) return;

        let stage = 1;
        if (channel === 'pos') {
            stage = st === 'completed' ? 2 : (st === 'cancelled' ? 0 : 1);
        } else if (channel === 'online_pickup') {
            stage = { pending: 1, confirmed: 2, cooking: 3, ready: 3, completed: 4, cancelled: 0 }[st] ?? 1;
        } else {
            stage = { pending: 1, confirmed: 1, cooking: 2, ready: 3, completed: 4, cancelled: 0 }[st] ?? 1;
        }

        const titleMap = {
            pending: 'รอร้านค้ายืนยันออเดอร์',
            confirmed: 'ร้านรับออเดอร์แล้ว',
            cooking: 'กำลังปิ้งย่างในครัว',
            ready: 'อาหารเสร็จแล้ว พร้อมรับ!',
            completed: 'ส่งมอบอาหารเรียบร้อย',
            cancelled: 'ยกเลิกออเดอร์แล้ว',
        };
        const subMap = {
            pending: 'กำลังดำเนินการ...',
            confirmed: 'กำลังเตรียมวัตถุดิบและคิวเตาย่าง...',
            cooking: 'กำลังย่างเตาถ่านและปรุงตามสั่ง...',
            ready: `แจ้งคิว ${order.queue_number || ''} รับอาหารที่หน้าร้านได้เลย`,
            completed: 'ขอบพระคุณที่อุดหนุนหม่าล่าสตรีท',
            cancelled: 'กรุณาสอบถามแอดมินในแชท',
        };

        const titleEl = tl.querySelector('[data-tl-title]');
        const subEl = tl.querySelector('[data-tl-subtitle]');
        if (titleEl) {
            titleEl.textContent = titleMap[st] || 'กำลังดำเนินการ';
            titleEl.className = `text-[17.5px] font-extrabold leading-tight ${st === 'cancelled' ? 'text-slate-500' : 'text-[#D90012]'}`;
        }
        if (subEl) subEl.textContent = subMap[st] || 'กำลังดำเนินการ...';

        tl.querySelectorAll('[data-tl-step]').forEach((stepEl) => {
            const num = Number(stepEl.dataset.tlStep || 0);
            const active = stage >= num;
            if (num === 1 && channel !== 'pos') {
                stepEl.className = 'w-6 h-6 text-[11px] rounded-[5px] flex items-center justify-center font-black shrink-0 transition-colors ' +
                    (active ? 'bg-[#D90012] text-white shadow-xs shadow-rose-500/30' : 'bg-slate-200 text-slate-400');
            } else {
                stepEl.className = 'shrink-0 transition-colors ' + (active ? 'text-[#D90012]' : 'text-slate-300');
            }
        });
        tl.querySelectorAll('[data-tl-line]').forEach((lineEl) => {
            const num = Number(lineEl.dataset.tlLine || 0);
            const active = stage >= num;
            lineEl.className = 'flex-1 h-[2.5px] rounded-full mx-1.5 transition-colors ' + (active ? 'bg-[#D90012]' : 'bg-slate-200');
        });
    }

    function buildKitchenCardFooterInnerHtml(order, channel) {
        const oid = Number(order.id);
        const st = order.status || 'confirmed';

        const eyeBtn = `<button type="button" onclick="openOrderModal(${oid})" class="kitchen-card-icon-btn kitchen-push-btn kitchen-push-btn-light w-8 h-8 rounded-xl bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 text-[10.5px] font-bold flex items-center justify-center shrink-0 cursor-pointer" title="ดูรายละเอียดแบบขยาย"><svg class="w-3.5 h-3.5 stroke-current" fill="none" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg></button>`;

        if (st === 'completed') {
            return {
                wrapperCls: 'kitchen-card-footer kitchen-card-footer-morph p-2.5 bg-slate-50 border-t border-slate-200 flex items-center justify-between gap-1.5',
                html: `${eyeBtn}<div class="kitchen-card-btn flex-1 min-w-0 h-8 px-2 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-[10px] font-extrabold flex items-center justify-center gap-1 whitespace-nowrap"><svg class="w-3.5 h-3.5 stroke-current shrink-0" fill="none" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg><span class="truncate">สำเร็จแล้ว</span></div>`,
            };
        }

        if (channel === 'delivery') {
            const step = Number(order.kitchen_step || (st === 'ready' ? 3 : (st === 'cooking' ? 2 : 1)));
            const startedTs = order.cooking_started_at ? Math.floor(new Date(order.cooking_started_at).getTime() / 1000) : null;

            if (step === 1) {
                return {
                    wrapperCls: 'kitchen-card-footer kitchen-card-footer-morph p-2.5 bg-slate-50 border-t border-slate-200 flex items-center gap-1.5',
                    html: `
                        <button type="button" onclick="updateDeliveryStep(${oid}, 'accept')" class="kitchen-card-btn kitchen-push-btn kitchen-push-btn-solid flex-1 min-w-0 h-8 px-2 rounded-xl bg-[#E50914] hover:bg-[#C8102E] text-white text-[10.5px] font-bold flex items-center justify-center gap-1 whitespace-nowrap cursor-pointer">
                            <svg class="w-3.5 h-3.5 stroke-current shrink-0" fill="none" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>
                            <span class="truncate">รับออร์เดอร์</span>
                        </button>
                        <button type="button" onclick="openDeliveryEditModal(${oid})" class="kitchen-card-btn kitchen-push-btn kitchen-push-btn-light h-8 px-2 rounded-xl bg-white hover:bg-slate-100 text-slate-800 border border-slate-200 text-[10.5px] font-bold flex items-center justify-center gap-1 whitespace-nowrap shrink-0 cursor-pointer">
                            <svg class="w-3.5 h-3.5 stroke-current shrink-0" fill="none" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
                            <span>แก้ไข</span>
                        </button>
                        <button type="button" onclick="openPinCancelModal(${oid})" class="kitchen-card-icon-btn kitchen-push-btn kitchen-push-btn-light w-8 h-8 rounded-full bg-white hover:bg-rose-50 text-slate-600 hover:text-rose-600 border border-slate-300 hover:border-rose-400 flex items-center justify-center shrink-0 cursor-pointer" title="ยกเลิกออร์เดอร์">
                            <svg class="w-3.5 h-3.5 stroke-current" fill="none" stroke-width="1.9" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9" /><path stroke-linecap="round" stroke-linejoin="round" d="M15 9l-6 6M9 9l6 6" /></svg>
                        </button>`,
                };
            }

            if (step === 2) {
                const timerOrStart = !startedTs
                    ? `<button type="button" onclick="updateDeliveryStep(${oid}, 'start_cooking')" class="kitchen-card-btn kitchen-push-btn kitchen-push-btn-solid flex-1 min-w-0 h-8 px-2 rounded-xl bg-[#059669] hover:bg-[#047857] text-white text-[10.5px] font-bold flex items-center justify-center gap-1 whitespace-nowrap cursor-pointer"><svg class="w-3.5 h-3.5 stroke-current shrink-0" fill="none" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 18.657A8 8 0 016.343 7.343S7 9 9 10c0-2 .5-5 2.986-7C14 5 16.09 5.777 17.656 7.343A7.975 7.975 0 0120 13a7.975 7.975 0 01-2.343 5.657z" /></svg><span class="truncate">เริ่มทำออร์เดอร์</span></button>`
                    : `<div class="delivery-countdown-pill kitchen-card-btn flex-1 min-w-0 h-8 px-2 rounded-xl bg-emerald-50 border border-emerald-300 text-emerald-800 text-[10px] font-black flex items-center justify-center gap-1 whitespace-nowrap" data-started-ts="${startedTs}" data-duration="600"><svg class="w-3.5 h-3.5 stroke-current shrink-0" fill="none" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg><span class="countdown-text font-mono">10:00</span></div>`;

                return {
                    wrapperCls: 'kitchen-card-footer kitchen-card-footer-morph p-2.5 bg-slate-50 border-t border-slate-200 flex items-center gap-1.5',
                    html: `
                        ${timerOrStart}
                        <button type="button" onclick="updateDeliveryStep(${oid}, 'mark_ready')" class="kitchen-card-btn kitchen-push-btn kitchen-push-btn-dark flex-1 min-w-0 h-8 px-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-[10.5px] font-bold flex items-center justify-center gap-1 whitespace-nowrap cursor-pointer">
                            <svg class="w-3.5 h-3.5 stroke-current shrink-0" fill="none" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0" /></svg>
                            <span class="truncate">พร้อมส่ง</span>
                        </button>
                        <button type="button" onclick="updateDeliveryStep(${oid}, 'back_to_step1')" class="kitchen-card-icon-btn kitchen-push-btn kitchen-push-btn-light w-8 h-8 rounded-xl bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 flex items-center justify-center shrink-0 cursor-pointer" title="ย้อนกลับไปแก้ไขในสเต็ปที่ 1">
                            <svg class="w-3.5 h-3.5 stroke-current" fill="none" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 14l-4-4 4-4" /><path stroke-linecap="round" stroke-linejoin="round" d="M5 10h11a4 4 0 110 8h-1" /></svg>
                        </button>`,
                };
            }

            return {
                wrapperCls: 'kitchen-card-footer kitchen-card-footer-morph p-2.5 bg-slate-50 border-t border-slate-200 flex items-center gap-1.5',
                html: `
                    <button type="button" onclick="openDeliveryLocation(${oid})" class="kitchen-card-btn kitchen-push-btn kitchen-push-btn-light flex-1 min-w-0 h-8 px-2 rounded-xl bg-white hover:bg-slate-100 text-slate-800 border border-slate-200 text-[10.5px] font-bold flex items-center justify-center gap-1 whitespace-nowrap cursor-pointer">
                        <svg class="w-3.5 h-3.5 stroke-current shrink-0" fill="none" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" /><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                        <span class="truncate">ไปที่โลเคชั่น</span>
                    </button>
                    <button type="button" onclick="openDeliveryCompleteModal(${oid})" class="kitchen-card-btn kitchen-push-btn kitchen-push-btn-solid flex-1 min-w-0 h-8 px-2 rounded-xl bg-[#059669] hover:bg-[#047857] text-white text-[10.5px] font-bold flex items-center justify-center gap-1 whitespace-nowrap cursor-pointer">
                        <svg class="w-3.5 h-3.5 stroke-current shrink-0" fill="none" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                        <span class="truncate">ส่งออร์เดอร์สำเร็จ</span>
                    </button>`,
            };
        }

        if (channel === 'pos') {
            const startedSrc = order.cooking_started_at || order.created_at;
            const posStartedTs = startedSrc ? Math.floor(new Date(startedSrc).getTime() / 1000) : Math.floor(Date.now() / 1000);
            const posIsStopped = (st === 'ready' || st === 'completed');
            const stoppedSrc = order.updated_at || order.created_at;
            const posStoppedTs = posIsStopped ? (stoppedSrc ? Math.floor(new Date(stoppedSrc).getTime() / 1000) : Math.floor(Date.now() / 1000)) : Math.floor(Date.now() / 1000);

            const posActionBtn = st !== 'ready'
                ? `<button type="button" onclick="updateStatus(${oid}, 'ready')" class="kitchen-card-btn kitchen-push-btn kitchen-push-btn-solid flex-1 min-w-0 h-8 px-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-[10px] font-bold flex items-center justify-center gap-1 whitespace-nowrap cursor-pointer"><svg class="w-3.5 h-3.5 stroke-current shrink-0" fill="none" stroke-width="2.1" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" /></svg><span class="truncate">พร้อมรับแล้ว</span></button>`
                : `<button type="button" onclick="updateStatus(${oid}, 'completed')" class="kitchen-card-btn kitchen-push-btn kitchen-push-btn-dark flex-1 min-w-0 h-8 px-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-[10px] font-bold flex items-center justify-center gap-1 whitespace-nowrap cursor-pointer"><svg class="w-3.5 h-3.5 stroke-current shrink-0" fill="none" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg><span class="truncate">ส่งมอบอาหารแล้ว</span></button>`;

            return {
                wrapperCls: 'kitchen-card-footer kitchen-card-footer-morph px-2 py-2 bg-slate-50 border-t border-slate-200 flex items-center gap-1.5',
                html: `
                    ${eyeBtn}
                    <div class="pos-countdown-pill kitchen-card-btn h-8 px-2 rounded-xl bg-emerald-50 border border-emerald-300 text-emerald-800 text-[10px] font-black flex items-center justify-center gap-1 whitespace-nowrap shrink-0" data-started-ts="${posStartedTs}" data-duration="600" data-stopped="${posIsStopped ? '1' : '0'}" data-stopped-ts="${posStoppedTs}">
                        <svg class="w-3.5 h-3.5 stroke-current shrink-0" fill="none" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                        <span class="countdown-text font-mono text-[10px] leading-none">10:00</span>
                    </div>
                    ${posActionBtn}`,
            };
        }

        let onlineBtn = '';
        if (st === 'pending' || st === 'confirmed') {
            onlineBtn = `<button onclick="updateStatus(${oid}, 'cooking')" class="kitchen-card-btn kitchen-push-btn kitchen-push-btn-solid flex-1 min-w-0 h-8 px-2 rounded-xl bg-rose-600 hover:bg-rose-500 text-white text-[10.5px] font-bold flex items-center justify-center gap-1 whitespace-nowrap cursor-pointer"><svg class="w-3.5 h-3.5 stroke-current shrink-0" fill="none" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 18.657A8 8 0 016.343 7.343S7 9 9 10c0-2 .5-5 2.986-7C14 5 16.09 5.777 17.656 7.343A7.975 7.975 0 0120 13a7.975 7.975 0 01-2.343 5.657z" /></svg><span class="truncate">เริ่มย่าง/ต้ม</span></button>`;
        } else if (st === 'cooking') {
            onlineBtn = `<button onclick="updateStatus(${oid}, 'ready')" class="kitchen-card-btn kitchen-push-btn kitchen-push-btn-solid flex-1 min-w-0 h-8 px-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-[10.5px] font-bold flex items-center justify-center gap-1 whitespace-nowrap cursor-pointer"><svg class="w-3.5 h-3.5 stroke-current shrink-0" fill="none" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" /></svg><span class="truncate">พร้อมรับแล้ว</span></button>`;
        } else {
            onlineBtn = `<button onclick="updateStatus(${oid}, 'completed')" class="kitchen-card-btn kitchen-push-btn kitchen-push-btn-dark flex-1 min-w-0 h-8 px-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-[10.5px] font-bold flex items-center justify-center gap-1 whitespace-nowrap cursor-pointer"><svg class="w-3.5 h-3.5 stroke-current shrink-0" fill="none" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg><span class="truncate">ส่งมอบอาหารแล้ว</span></button>`;
        }
        return {
            wrapperCls: 'kitchen-card-footer kitchen-card-footer-morph p-2.5 bg-slate-50 border-t border-slate-200 flex items-center gap-1.5',
            html: eyeBtn + onlineBtn,
        };
    }

    function applyOptimisticKitchenCardState(orderId, nextPatch, { morphFooter = true } = {}) {
        const order = activeOrdersMap[orderId] || {};
        Object.assign(order, nextPatch);
        activeOrdersMap[orderId] = order;

        const card = document.getElementById(`order-card-${orderId}`);
        if (!card) return;
        const channel = card.dataset.channel || 'pos';

        updateKitchenCardBorderAndStepper(card, order, channel);

        const footer = card.querySelector('.kitchen-card-footer');
        if (footer && morphFooter) {
            const built = buildKitchenCardFooterInnerHtml(order, channel);
            footer.className = built.wrapperCls;
            footer.innerHTML = built.html;
        }

        updateDeliveryCountdowns();

        const grid = document.getElementById('kitchen-orders-grid');
        if (grid) {
            updateKitchenChannelTabCounts(Array.from(grid.querySelectorAll('.kitchen-order-card')));
        }
    }

    async function updateStatus(orderId, nextStatus, markPaid = false) {
        if (kitchenOrderBusySet.has(orderId)) return;
        const order = activeOrdersMap[orderId];
        const card = document.getElementById(`order-card-${orderId}`);
        const snapshot = order ? {
            status: order.status,
            payment_status: order.payment_status,
            kitchen_step: order.kitchen_step,
            updated_at: order.updated_at,
        } : null;

        kitchenOrderBusySet.add(orderId);
        kitchenMutationEpoch++;

        const optimisticPatch = {
            status: nextStatus,
            updated_at: new Date().toISOString(),
        };
        if (markPaid) optimisticPatch.payment_status = 'paid';

        closeOrderModal();
        if (nextStatus === 'completed' && card) {
            if (snapshot?.status !== 'completed') {
                setKitchenHistoryBadgeCount(kitchenDailyHistoryCount + 1);
            }
            card.style.transition = 'opacity 180ms ease, transform 180ms ease';
            card.style.opacity = '0';
            card.style.transform = 'scale(0.96)';
            setTimeout(() => {
                card.style.opacity = '';
                card.style.transform = '';
                applyOptimisticKitchenCardState(orderId, optimisticPatch);
                applyKitchenOrderFiltersAndLayout();
            }, 180);
        } else {
            applyOptimisticKitchenCardState(orderId, optimisticPatch);
        }

        try {
            const res = await fetch(`/pos/orders/${orderId}/status`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfMetaToken(),
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ status: nextStatus, mark_paid: Boolean(markPaid) })
            });

            const data = await res.json();
            if (res.ok && data.success) {
                if (activeOrdersMap[orderId]) {
                    activeOrdersMap[orderId].status = data.status || nextStatus;
                }
                if (nextStatus === 'completed' && typeof refreshOpenKitchenHistoryToday === 'function') {
                    refreshOpenKitchenHistoryToday();
                }
                scheduleQuietKitchenPostMutationSync();
            } else {
                if (nextStatus === 'completed' && snapshot?.status !== 'completed') {
                    setKitchenHistoryBadgeCount(kitchenDailyHistoryCount - 1);
                }
                if (snapshot) {
                    applyOptimisticKitchenCardState(orderId, snapshot);
                    applyKitchenOrderFiltersAndLayout();
                }
                alert('เกิดข้อผิดพลาดในการอัปเดตสถานะ');
            }
        } catch (err) {
            console.error(err);
            if (nextStatus === 'completed' && snapshot?.status !== 'completed') {
                setKitchenHistoryBadgeCount(kitchenDailyHistoryCount - 1);
            }
            if (snapshot) {
                applyOptimisticKitchenCardState(orderId, snapshot);
                applyKitchenOrderFiltersAndLayout();
            }
            alert('ข้อผิดพลาดเครือข่าย');
        } finally {
            kitchenOrderBusySet.delete(orderId);
        }
    }

    // Slide open/collapse right chat panel cleanly + persist
    function syncKitchenRightPanelUi() {
        const panel = document.getElementById('kitchen-side-chat-panel');
        if (!panel) return;
        const isCollapsed = panel.getAttribute('data-collapsed') === 'true';
        panel.setAttribute('aria-hidden', isCollapsed ? 'true' : 'false');

        const reopenTab = document.getElementById('kitchen-right-reopen-tab');
        if (reopenTab) {
            reopenTab.classList.toggle('hidden', !isCollapsed);
            reopenTab.classList.toggle('flex', isCollapsed);
        }

        const toolbarOpenBtn = document.getElementById('btn-kitchen-toolbar-open-chat');
        if (toolbarOpenBtn) {
            toolbarOpenBtn.classList.toggle('hidden', !isCollapsed);
            toolbarOpenBtn.classList.toggle('inline-flex', isCollapsed);
        }
    }

    function setKitchenRightPanelOpen(open, persist = true) {
        const panel = document.getElementById('kitchen-side-chat-panel');
        if (!panel) return;
        panel.setAttribute('data-collapsed', open ? 'false' : 'true');
        syncKitchenRightPanelUi();
        if (persist) {
            try {
                localStorage.setItem('kitchen_side_chat_open', open ? '1' : '0');
            } catch (e) {}
        }
    }

    function toggleKitchenRightPanel(forceOpen = null) {
        const panel = document.getElementById('kitchen-side-chat-panel');
        if (!panel) return;
        const isCollapsed = panel.getAttribute('data-collapsed') === 'true';
        const nextOpen = forceOpen === null ? isCollapsed : Boolean(forceOpen);
        setKitchenRightPanelOpen(nextOpen, true);
    }

    // Smooth scrolling to chat panel on mobile/tablet or highlight on desktop
    function scrollToKitchenChat() {
        setKitchenRightPanelOpen(true, true);
        const chatPanel = document.getElementById('kitchen-side-chat-panel');
        if (chatPanel) {
            chatPanel.scrollIntoView({ behavior: 'smooth' });
            chatPanel.classList.add('ring-4', 'ring-rose-500/40');
            setTimeout(() => chatPanel.classList.remove('ring-4', 'ring-rose-500/40'), 1500);
        }
    }

    function scrollToKitchenOrders() {
        const ordersArea = document.getElementById('kitchen-main-orders-area');
        if (ordersArea) {
            ordersArea.scrollIntoView({ behavior: 'smooth' });
        }
    }

    // Switch embedded chat to specific order
    function openOrderInSideChat(orderNo) {
        const frame = document.getElementById('kitchen-side-chat-frame');
        if (frame) {
            frame.src = "{{ route('kitchen.chat') }}?order_no=" + encodeURIComponent(orderNo);
            localStorage.setItem('kitchen_active_chat_order', orderNo);
        }
        scrollToKitchenChat();
    }

    // SILENT REAL-TIME BACKGROUND SYNC (NO FULL PAGE RELOAD - 100% FLICKER-FREE)
    let isSyncing = false;

    async function syncKitchenOrdersSilently(isManual = false) {
        if (isSyncing) {
            if (isManual) pendingForceKitchenSync = true;
            return;
        }
        isSyncing = true;
        const pollEpoch = kitchenMutationEpoch;

        const refreshIcon = document.getElementById('manual-refresh-icon');
        if (isManual && refreshIcon) {
            refreshIcon.classList.add('rotate-180');
        }

        try {
            // Fast Delta Version Check (Approach 3): skip full HTML fetch & DOM parse if nothing changed
            if (!isManual) {
                const vUrl = `/pos/orders/live${window.__kitchenSyncVersion ? ('?version=' + encodeURIComponent(window.__kitchenSyncVersion)) : ''}`;
                const vRes = await fetch(vUrl, { cache: 'no-store', headers: { 'Accept': 'application/json' } });
                if (vRes.ok) {
                    const vData = await vRes.json();
                    if (vData.unchanged === true) {
                        return;
                    }
                    if (vData.version) {
                        window.__kitchenSyncVersion = vData.version;
                    }
                }
            }

            const res = await fetch(window.location.href, {
                cache: 'no-store',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            if (!res.ok) return;
            if (pollEpoch !== kitchenMutationEpoch || kitchenOrderBusySet.size > 0) {
                pendingForceKitchenSync = true;
                return;
            }

            const html = await res.text();
            const parser = new DOMParser();
            const doc = parser.parseFromString(html, 'text/html');

            // 1. Update Header Stats & Kitchen Orders Grid without touching search/filter bar
            const newStats = doc.getElementById('kitchen-header-stats');
            const curStats = document.getElementById('kitchen-header-stats');
            if (newStats && curStats && newStats.innerHTML !== curStats.innerHTML) {
                curStats.innerHTML = newStats.innerHTML;
            }

            const newOrders = doc.getElementById('kitchen-orders-sync-container');
            const curOrders = document.getElementById('kitchen-orders-sync-container');
            if (newOrders && curOrders && newOrders.innerHTML !== curOrders.innerHTML) {
                curOrders.innerHTML = newOrders.innerHTML;
                applyKitchenOrderFiltersAndLayout();
                updateDeliveryCountdowns();
                reapplyKitchenExpandedCards();
            }

            // 1.5 Sync daily History button badge count & open popup if showing today
            const newHistoryBadge = doc.getElementById('tab-count-history');
            if (newHistoryBadge) {
                const nextCount = Number(newHistoryBadge.textContent || 0);
                if (nextCount !== kitchenDailyHistoryCount) {
                    setKitchenHistoryBadgeCount(nextCount);
                    if (typeof refreshOpenKitchenHistoryToday === 'function') {
                        refreshOpenKitchenHistoryToday();
                    }
                }
            }

            // 2. Update activeOrdersMap JSON in memory
            const newScript = doc.getElementById('kitchen-data-script');
            if (newScript) {
                try {
                    activeOrdersMap = JSON.parse(newScript.textContent);
                } catch (e) {}
            }
        } catch (err) {
            // Silently ignore background polling network errors
        } finally {
            isSyncing = false;
            if (isManual && refreshIcon) {
                setTimeout(() => refreshIcon.classList.remove('rotate-180'), 500);
            }
            if (pendingForceKitchenSync) {
                pendingForceKitchenSync = false;
                setTimeout(() => syncKitchenOrdersSilently(true), 120);
            }
        }
    }

    // === Kitchen Grid Columns (3 / 4 / 5 per row), Channel Tabs, Live Search & Sort/Filter ===
    const savedGridCols = Number(localStorage.getItem('kitchen_grid_columns') || 4);
    let kitchenGridColumns = [3, 4, 5].includes(savedGridCols) ? savedGridCols : 4;
    let kitchenSortMode = localStorage.getItem('kitchen_sort_mode_v2') || 'newest';

    const KITCHEN_ALL_CYCLE_MODES = ['all', 'inhouse', 'rider'];
    const KITCHEN_ALL_CYCLE_META = {
        all: { label: 'ทั้งหมด', bg: 'bg-[#0A66C2] text-white shadow-xs' },
        inhouse: { label: 'ออร์เดอร์ร้านทั้งหมด', bg: 'bg-[#4F46E5] text-white shadow-xs' },
        rider: { label: 'แอพไรเดอร์ทั้งหมด', bg: 'bg-[#00B14F] text-white shadow-xs' },
    };
    const KITCHEN_TAB_ACTIVE_CLS = {
        all: 'bg-[#0A66C2] text-white shadow-xs',
        inhouse: 'bg-[#4F46E5] text-white shadow-xs',
        rider: 'bg-[#00B14F] text-white shadow-xs',
        pos: 'bg-[#E50914] text-white shadow-xs',
        online_pickup: 'bg-[#059669] text-white shadow-xs',
        delivery: 'bg-[#0284C7] text-white shadow-xs',
        grabfood: 'bg-[#00B14F] text-white shadow-xs',
        shopeefood: 'bg-[#EE4D2D] text-white shadow-xs',
        lineman: 'bg-[#00B900] text-white shadow-xs',
    };
    let kitchenAllCycleCountsCache = {
        all: {{ $kitchenAllCountSSR }},
        inhouse: {{ $kitchenInhouseCountSSR }},
        rider: {{ $kitchenRiderCountSSR }},
    };

    const rawSavedCycleMode = localStorage.getItem('kitchen_all_cycle_mode') || 'all';
    let kitchenAllCycleMode = KITCHEN_ALL_CYCLE_MODES.includes(rawSavedCycleMode) ? rawSavedCycleMode : 'all';

    const rawSavedTab = localStorage.getItem('kitchen_channel_tab') || kitchenAllCycleMode;
    let kitchenChannelTab = Object.prototype.hasOwnProperty.call(KITCHEN_TAB_ACTIVE_CLS, rawSavedTab) ? rawSavedTab : 'all';
    if (kitchenAllCycleMode === 'inhouse' && !['inhouse', 'pos', 'online_pickup', 'delivery'].includes(kitchenChannelTab)) {
        kitchenChannelTab = 'inhouse';
    } else if (kitchenAllCycleMode === 'rider' && !['rider', 'grabfood', 'shopeefood', 'lineman'].includes(kitchenChannelTab)) {
        kitchenChannelTab = 'rider';
    }

    function cycleKitchenAllSwitch() {
        const wasActiveGroup = KITCHEN_ALL_CYCLE_MODES.includes(kitchenChannelTab);
        if (!wasActiveGroup) {
            setKitchenChannelTab(kitchenAllCycleMode || 'all');
            return;
        }
        const curIdx = KITCHEN_ALL_CYCLE_MODES.indexOf(kitchenAllCycleMode);
        const nextMode = KITCHEN_ALL_CYCLE_MODES[(curIdx + 1) % KITCHEN_ALL_CYCLE_MODES.length];
        setKitchenChannelTab(nextMode);
    }

    function scrollKitchenTabToCenter(btnEl, instant = false) {
        const containerEl = document.getElementById('kitchen-channel-tabs');
        if (!containerEl || !btnEl || btnEl.classList.contains('hidden')) return;
        requestAnimationFrame(() => {
            const cWidth = containerEl.clientWidth;
            const maxScroll = Math.max(0, containerEl.scrollWidth - cWidth);
            if (maxScroll <= 0 || !cWidth) return;
            const cRect = containerEl.getBoundingClientRect();
            const bRect = btnEl.getBoundingClientRect();
            const btnCenter = containerEl.scrollLeft + (bRect.left - cRect.left) + (bRect.width / 2);
            const targetLeft = Math.max(0, Math.min(maxScroll, btnCenter - (cWidth / 2)));
            if (instant || Math.abs(targetLeft - containerEl.scrollLeft) < 1) {
                containerEl.scrollLeft = targetLeft;
                return;
            }
            const startLeft = containerEl.scrollLeft;
            const delta = targetLeft - startLeft;
            const startTime = performance.now();
            const duration = 260;
            if (containerEl.__scrollAnimId) cancelAnimationFrame(containerEl.__scrollAnimId);
            const step = (now) => {
                const t = Math.min(1, (now - startTime) / duration);
                const ease = 1 - Math.pow(1 - t, 3);
                containerEl.scrollLeft = startLeft + delta * ease;
                if (t < 1) {
                    containerEl.__scrollAnimId = requestAnimationFrame(step);
                } else {
                    containerEl.__scrollAnimId = null;
                }
            };
            containerEl.__scrollAnimId = requestAnimationFrame(step);
        });
    }

    function setKitchenChannelTab(channel, instantScroll = false) {
        const next = Object.prototype.hasOwnProperty.call(KITCHEN_TAB_ACTIVE_CLS, channel) ? channel : 'all';
        kitchenChannelTab = next;
        if (KITCHEN_ALL_CYCLE_MODES.includes(next)) {
            kitchenAllCycleMode = next;
            localStorage.setItem('kitchen_all_cycle_mode', kitchenAllCycleMode);
        }
        localStorage.setItem('kitchen_channel_tab', kitchenChannelTab);
        renderKitchenChannelTabsUI();
        applyKitchenOrderFiltersAndLayout();

        const targetBtn = KITCHEN_ALL_CYCLE_MODES.includes(kitchenChannelTab)
            ? document.getElementById('kitchen-all-cycle-btn')
            : document.querySelector(`#kitchen-channel-tabs .kitchen-channel-tab[data-channel-tab="${CSS.escape(kitchenChannelTab)}"]`);
        scrollKitchenTabToCenter(targetBtn, instantScroll);
    }

    function renderKitchenAllSwitchUI() {
        const btn = document.getElementById('kitchen-all-cycle-btn');
        if (!btn) return;
        const isActiveGroup = KITCHEN_ALL_CYCLE_MODES.includes(kitchenChannelTab);
        const mode = KITCHEN_ALL_CYCLE_MODES.includes(kitchenAllCycleMode) ? kitchenAllCycleMode : 'all';
        const meta = KITCHEN_ALL_CYCLE_META[mode] || KITCHEN_ALL_CYCLE_META.all;
        const baseCls = 'kitchen-channel-tab kitchen-push-btn shrink-0 px-3.5 py-2 rounded-xl text-[12.5px] sm:text-[13px] font-bold cursor-pointer inline-flex items-center gap-1.5 whitespace-nowrap ';

        btn.dataset.channelTab = mode;
        btn.dataset.cycleMode = mode;
        btn.className = baseCls + (isActiveGroup ? `kitchen-tab-active ${meta.bg}` : 'kitchen-tab-idle bg-white text-slate-700 border border-slate-200/80 hover:bg-slate-50');

        const lbl = document.getElementById('kitchen-all-cycle-label');
        if (lbl) lbl.textContent = meta.label;

        const cntEl = document.getElementById('tab-count-all');
        if (cntEl) {
            cntEl.textContent = String(Number(kitchenAllCycleCountsCache[mode] ?? 0));
            cntEl.className = 'kitchen-tab-count px-2 py-0.5 rounded-full text-[13.5px] sm:text-[14px] font-black leading-none tabular-nums ' +
                (isActiveGroup ? 'bg-white/25 text-white' : 'bg-slate-100 text-slate-900');
        }

        const track = document.getElementById('kitchen-all-switch-pips');
        if (track) {
            track.className = 'ml-0.5 inline-flex items-center gap-1 px-1.5 py-1 rounded-full ' +
                (isActiveGroup ? 'bg-black/20' : 'bg-slate-200/80');
            track.querySelectorAll('.kitchen-switch-pip').forEach((pip) => {
                const isOn = pip.dataset.switchMode === mode;
                pip.className = 'kitchen-switch-pip transition-all ' + (isActiveGroup
                    ? (isOn ? 'w-3.5 h-1.5 rounded-full bg-white shadow-2xs' : 'w-1.5 h-1.5 rounded-full bg-white/40')
                    : (isOn ? 'w-3.5 h-1.5 rounded-full bg-slate-700' : 'w-1.5 h-1.5 rounded-full bg-slate-400/70'));
            });
        }

        document.querySelectorAll('#kitchen-channel-tabs .kitchen-channel-tab[data-tab-group]').forEach((tabBtn) => {
            const grp = tabBtn.dataset.tabGroup || 'inhouse';
            const showTab = (mode === 'all') || (grp === mode);
            tabBtn.classList.toggle('hidden', !showTab);
            tabBtn.classList.toggle('inline-flex', showTab);
        });
    }

    function renderKitchenChannelTabsUI() {
        renderKitchenAllSwitchUI();
        document.querySelectorAll('#kitchen-channel-tabs .kitchen-channel-tab[data-tab-group]').forEach((btn) => {
            const tab = btn.dataset.channelTab || 'pos';
            const isActive = (tab === kitchenChannelTab);
            const activeBg = KITCHEN_TAB_ACTIVE_CLS[tab] || KITCHEN_TAB_ACTIVE_CLS.all;
            const visibilityCls = btn.classList.contains('hidden') ? 'hidden' : 'inline-flex';

            btn.className = `kitchen-channel-tab kitchen-push-btn shrink-0 px-3.5 py-2 rounded-xl text-[12.5px] sm:text-[13px] font-bold cursor-pointer ${visibilityCls} items-center gap-1.5 whitespace-nowrap ` +
                (isActive ? `kitchen-tab-active ${activeBg}` : 'kitchen-tab-idle bg-white text-slate-700 border border-slate-200/80 hover:bg-slate-50');

            const cntBadge = btn.querySelector('.kitchen-tab-count');
            if (cntBadge) {
                cntBadge.className = 'kitchen-tab-count px-2 py-0.5 rounded-full text-[13.5px] sm:text-[14px] font-black leading-none tabular-nums ' +
                    (isActive ? 'bg-white/25 text-white' : 'bg-slate-100 text-slate-900');
            }
        });
    }

    function applyGridColumnLayout(gridId, btnPrefix, activeBtnClass, cols) {
        const parsed = Number(cols);
        const normalized = [3, 4, 5].includes(parsed) ? parsed : 4;

        const activeCls = `${activeBtnClass} px-2 py-0.5 rounded-full text-[10px] font-bold flex items-center gap-1 transition-all bg-[#E50914] text-white shadow-2xs cursor-pointer`;
        const inactiveCls = `${activeBtnClass} px-2 py-0.5 rounded-full text-[10px] font-bold flex items-center gap-1 transition-all text-slate-500 hover:text-slate-800 hover:bg-slate-100 cursor-pointer`;

        [3, 4, 5].forEach((n) => {
            const btn = document.getElementById(`${btnPrefix}${n}`);
            if (btn) btn.className = normalized === n ? activeCls : inactiveCls;
        });

        const grid = document.getElementById(gridId);
        if (grid) {
            grid.dataset.cols = String(normalized);
            if (normalized === 5) {
                grid.className = 'grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5 gap-2.5 items-start';
            } else if (normalized === 4) {
                grid.className = 'grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-3 items-start';
            } else {
                grid.className = 'grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4 items-start';
            }
        }
        return normalized;
    }

    function setKitchenGridColumns(cols) {
        kitchenGridColumns = applyGridColumnLayout('kitchen-orders-grid', 'btn-kitchen-grid-', 'kitchen-grid-toggle-btn', cols);
        localStorage.setItem('kitchen_grid_columns', String(kitchenGridColumns));
    }

    function onKitchenSortChange(mode) {
        kitchenSortMode = mode || 'newest';
        localStorage.setItem('kitchen_sort_mode_v2', kitchenSortMode);
        applyKitchenOrderFiltersAndLayout();
    }

    function resetKitchenFilters() {
        const searchEl = document.getElementById('kitchen-search-input');
        const sortEl = document.getElementById('kitchen-sort-select');
        if (searchEl) searchEl.value = '';
        if (sortEl) sortEl.value = 'newest';
        kitchenSortMode = 'newest';
        kitchenAllCycleMode = 'all';
        kitchenChannelTab = 'all';
        localStorage.setItem('kitchen_sort_mode_v2', 'newest');
        localStorage.setItem('kitchen_all_cycle_mode', 'all');
        localStorage.setItem('kitchen_channel_tab', 'all');
        renderKitchenChannelTabsUI();
        applyKitchenOrderFiltersAndLayout();
    }

    function updateKitchenChannelTabCounts(cards) {
        const counts = { all: 0, inhouse: 0, rider: 0, online_pickup: 0, delivery: 0, pos: 0, history: 0 };
        const extCounts = { grabfood: 0, shopeefood: 0, lineman: 0 };
        cards.forEach((card) => {
            if (card.dataset.isHistory === '1') {
                counts.history++;
                return;
            }
            counts.all++;
            const ch = card.dataset.channel || 'pos';
            if (Object.prototype.hasOwnProperty.call(counts, ch)) {
                counts[ch]++;
            }
            const ext = card.dataset.externalPlatform || '';
            if (Object.prototype.hasOwnProperty.call(extCounts, ext)) {
                extCounts[ext]++;
            }
            if (['grabfood', 'shopeefood', 'lineman'].includes(ext)) {
                counts.rider++;
            } else {
                counts.inhouse++;
            }
        });

        kitchenAllCycleCountsCache = {
            all: counts.all,
            inhouse: counts.inhouse,
            rider: counts.rider,
        };

        ['online_pickup', 'delivery', 'pos'].forEach((key) => {
            const el = document.getElementById(`tab-count-${key}`);
            if (el) el.textContent = String(counts[key]);
        });
        const allEl = document.getElementById('tab-count-all');
        if (allEl) {
            const activeMode = KITCHEN_ALL_CYCLE_MODES.includes(kitchenAllCycleMode) ? kitchenAllCycleMode : 'all';
            allEl.textContent = String(kitchenAllCycleCountsCache[activeMode] ?? counts.all);
        }
        Object.entries(extCounts).forEach(([key, val]) => {
            const el = document.getElementById(`ext-count-${key}`);
            if (el) el.textContent = String(val);
        });
    }

    function applyKitchenOrderFiltersAndLayout() {
        setKitchenGridColumns(kitchenGridColumns);
        renderKitchenChannelTabsUI();

        const grid = document.getElementById('kitchen-orders-grid');
        const countEl = document.getElementById('kitchen-visible-count');
        const emptyEl = document.getElementById('kitchen-filter-empty');
        if (!grid) {
            updateKitchenChannelTabCounts([]);
            if (countEl) countEl.textContent = '0';
            if (emptyEl) emptyEl.classList.add('hidden');
            return;
        }

        const query = (document.getElementById('kitchen-search-input')?.value || '').trim().toLowerCase();
        const cards = Array.from(grid.querySelectorAll('.kitchen-order-card'));
        updateKitchenChannelTabCounts(cards);

        const statusPriorityCooking = { cooking: 0, confirmed: 1, pending: 1, ready: 2 };
        const statusPriorityReady = { ready: 0, cooking: 1, confirmed: 2, pending: 2 };

        cards.sort((a, b) => {
            const tsA = Number(a.dataset.createdTs || 0);
            const tsB = Number(b.dataset.createdTs || 0);
            const idA = Number(a.dataset.orderId || 0);
            const idB = Number(b.dataset.orderId || 0);
            const typeA = a.dataset.orderType || 'pos';
            const typeB = b.dataset.orderType || 'pos';
            const stA = a.dataset.status || '';
            const stB = b.dataset.status || '';

            switch (kitchenSortMode) {
                case 'oldest':
                    return (tsA - tsB) || (idA - idB);
                case 'online_first':
                    if (typeA !== typeB) return typeA === 'online' ? -1 : 1;
                    return (tsB - tsA) || (idB - idA);
                case 'pos_first':
                    if (typeA !== typeB) return typeA === 'pos' ? -1 : 1;
                    return (tsB - tsA) || (idB - idA);
                case 'cooking_first':
                    if ((statusPriorityCooking[stA] ?? 9) !== (statusPriorityCooking[stB] ?? 9)) {
                        return (statusPriorityCooking[stA] ?? 9) - (statusPriorityCooking[stB] ?? 9);
                    }
                    return (tsB - tsA) || (idB - idA);
                case 'ready_first':
                    if ((statusPriorityReady[stA] ?? 9) !== (statusPriorityReady[stB] ?? 9)) {
                        return (statusPriorityReady[stA] ?? 9) - (statusPriorityReady[stB] ?? 9);
                    }
                    return (tsB - tsA) || (idB - idA);
                case 'newest':
                default:
                    return (tsB - tsA) || (idB - idA);
            }
        });

        let visibleCount = 0;
        cards.forEach((card) => {
            grid.appendChild(card);

            const haystack = card.dataset.search || '';
            const type = card.dataset.orderType || 'pos';
            const channel = card.dataset.channel || 'pos';
            const extPlatform = card.dataset.externalPlatform || '';
            const status = card.dataset.status || '';
            const isHistory = (card.dataset.isHistory === '1');

            let show = false;
            const matchesQuery = !query || haystack.includes(query);

            if (!isHistory) {
                const isRiderOrder = ['grabfood', 'shopeefood', 'lineman'].includes(extPlatform);
                let matchesChannelTab = true;
                if (kitchenChannelTab === 'all') {
                    matchesChannelTab = true;
                } else if (kitchenChannelTab === 'inhouse') {
                    matchesChannelTab = !isRiderOrder;
                } else if (kitchenChannelTab === 'rider') {
                    matchesChannelTab = isRiderOrder;
                } else if (['grabfood', 'shopeefood', 'lineman'].includes(kitchenChannelTab)) {
                    matchesChannelTab = (extPlatform === kitchenChannelTab);
                } else {
                    matchesChannelTab = (channel === kitchenChannelTab);
                }
                let matchesFilter = true;
                if (kitchenSortMode === 'filter_online') matchesFilter = (type === 'online');
                else if (kitchenSortMode === 'filter_pos') matchesFilter = (type === 'pos');
                else if (kitchenSortMode === 'filter_cooking') matchesFilter = (status === 'cooking');
                else if (kitchenSortMode === 'filter_pending') matchesFilter = (status === 'pending' || status === 'confirmed');
                show = matchesChannelTab && matchesFilter && matchesQuery;
            }

            card.classList.toggle('hidden', !show);
            if (show) visibleCount++;
        });

        if (countEl) countEl.textContent = String(visibleCount);
        if (emptyEl) emptyEl.classList.toggle('hidden', visibleCount > 0);
    }

    const expandedKitchenCards = new Set();
    const expandedHistoryCards = new Set();

    function applyKitchenCardExpandState(orderId, expanded, inHistory = false) {
        const prefix = inHistory ? 'history-' : '';
        const card = document.getElementById(`${prefix}order-card-${orderId}`);
        const summary = document.getElementById(`${prefix}kitchen-order-extra-summary-${orderId}`);
        const label = document.getElementById(`${prefix}toggle-kitchen-more-label-${orderId}`);
        const icon = document.getElementById(`${prefix}toggle-kitchen-more-icon-${orderId}`);
        if (card) card.setAttribute('data-expanded', expanded ? 'true' : 'false');
        if (summary) summary.classList.toggle('hidden', !expanded);
        if (!label || !icon) return;

        if (expanded) {
            label.textContent = 'แสดงน้อยลง';
            icon.classList.add('rotate-180');
        } else {
            label.textContent = 'ดูเพิ่มเติม';
            icon.classList.remove('rotate-180');
        }
    }

    function toggleKitchenCardMoreItems(orderId, inHistory = false) {
        const targetSet = inHistory ? expandedHistoryCards : expandedKitchenCards;
        const isExpanded = targetSet.has(orderId);
        if (isExpanded) {
            targetSet.delete(orderId);
            applyKitchenCardExpandState(orderId, false, inHistory);
        } else {
            targetSet.add(orderId);
            applyKitchenCardExpandState(orderId, true, inHistory);
        }
    }

    function reapplyKitchenExpandedCards() {
        expandedKitchenCards.forEach((oid) => applyKitchenCardExpandState(oid, true, false));
        expandedHistoryCards.forEach((oid) => applyKitchenCardExpandState(oid, true, true));
    }

    // === Daily & Advance Order History Popup Modal + Slide Across Dates (3 / 4 / 5 Cols) ===
    const savedHistoryGridCols = Number(localStorage.getItem('kitchen_history_grid_columns') || kitchenGridColumns || 4);
    const kitchenHistoryState = {
        currentDate: '{{ $kdsTodayKey }}',
        todayKey: '{{ $kdsTodayKey }}',
        yesterdayKey: '{{ $kdsYesterdayKey }}',
        tomorrowKey: '{{ $kdsTomorrowKey }}',
        cols: [3, 4, 5].includes(savedHistoryGridCols) ? savedHistoryGridCols : 4,
        reqSeq: 0,
    };

    function shiftIsoDateKey(dateKey, deltaDays) {
        const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(String(dateKey || '').trim());
        const base = match
            ? new Date(Date.UTC(Number(match[1]), Number(match[2]) - 1, Number(match[3])))
            : new Date();
        base.setUTCDate(base.getUTCDate() + Number(deltaDays || 0));
        return base.toISOString().slice(0, 10);
    }

    function setHistoryGridColumns(cols) {
        kitchenHistoryState.cols = applyGridColumnLayout('kitchen-history-orders-grid', 'btn-history-grid-', 'history-grid-toggle-btn', cols);
        localStorage.setItem('kitchen_history_grid_columns', String(kitchenHistoryState.cols));
    }

    function updateHistoryQuickDayPills() {
        const map = [
            { id: 'btn-history-jump-yesterday', key: kitchenHistoryState.yesterdayKey },
            { id: 'btn-history-jump-today', key: kitchenHistoryState.todayKey },
            { id: 'btn-history-jump-tomorrow', key: kitchenHistoryState.tomorrowKey },
        ];
        map.forEach(({ id, key }) => {
            const btn = document.getElementById(id);
            if (!btn) return;
            const active = (kitchenHistoryState.currentDate === key);
            btn.className = active
                ? 'px-2.5 py-1.5 rounded-lg bg-slate-900 text-white cursor-pointer transition-colors'
                : 'px-2.5 py-1.5 rounded-lg text-slate-600 hover:bg-slate-100 cursor-pointer transition-colors';
        });
    }

    function triggerHistorySlideAnimation(slideDir) {
        const grid = document.getElementById('kitchen-history-orders-grid');
        if (!grid || !slideDir) return;
        grid.classList.remove('kds-history-slide-next', 'kds-history-slide-prev');
        void grid.offsetWidth;
        grid.classList.add(slideDir === 'next' ? 'kds-history-slide-next' : 'kds-history-slide-prev');
    }

    function applyHistoryModalFiltersAndLayout() {
        setHistoryGridColumns(kitchenHistoryState.cols);

        const grid = document.getElementById('kitchen-history-orders-grid');
        const countEl = document.getElementById('history-visible-count');
        const emptyEl = document.getElementById('kitchen-history-filter-empty');
        if (!grid) return;

        const cards = Array.from(grid.querySelectorAll('.kitchen-order-card'));
        const query = (document.getElementById('history-search-input')?.value || '').trim().toLowerCase();
        const sortMode = document.getElementById('history-sort-select')?.value || 'newest';

        cards.sort((a, b) => {
            const tsA = Number(a.dataset.createdTs || 0);
            const tsB = Number(b.dataset.createdTs || 0);
            const idA = Number(a.dataset.orderId || 0);
            const idB = Number(b.dataset.orderId || 0);
            if (sortMode === 'oldest') {
                return (tsA - tsB) || (idA - idB);
            }
            if (sortMode === 'highest_total') {
                const totA = Number(a.dataset.totalAmount || 0);
                const totB = Number(b.dataset.totalAmount || 0);
                if (totB !== totA) return totB - totA;
            }
            return (tsB - tsA) || (idB - idA);
        });

        let visibleCount = 0;
        cards.forEach((card) => {
            grid.appendChild(card);
            const haystack = card.dataset.search || '';
            const show = !query || haystack.includes(query);
            card.classList.toggle('hidden', !show);
            if (show) visibleCount++;
        });

        if (countEl) countEl.textContent = String(visibleCount);
        if (emptyEl) emptyEl.classList.toggle('hidden', cards.length === 0 || visibleCount > 0);
    }

    async function loadKitchenHistoryForDate(dateKey, slideDir = null, silent = false) {
        const cleanDate = /^\d{4}-\d{2}-\d{2}$/.test(String(dateKey || '').trim())
            ? String(dateKey).trim()
            : kitchenHistoryState.todayKey;

        const reqId = ++kitchenHistoryState.reqSeq;
        const loadingEl = document.getElementById('kitchen-history-loading');
        if (!silent && loadingEl) loadingEl.classList.remove('hidden');

        try {
            const res = await fetch(`/pos/kitchen/history?date=${encodeURIComponent(cleanDate)}`, {
                cache: 'no-store',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            if (!res.ok) return;
            const data = await res.json();
            if (!data || !data.success || reqId !== kitchenHistoryState.reqSeq) return;

            kitchenHistoryState.currentDate = data.date || cleanDate;
            const picker = document.getElementById('history-date-picker');
            if (picker) picker.value = kitchenHistoryState.currentDate;

            const displayEl = document.getElementById('history-date-display-text');
            if (displayEl && data.date_display) displayEl.textContent = data.date_display;

            const relBadge = document.getElementById('history-modal-relative-badge');
            if (relBadge && data.relative_label) {
                relBadge.textContent = data.relative_label;
                relBadge.className = data.is_future
                    ? 'px-2 py-0.5 rounded-full bg-amber-50 border border-amber-200 text-amber-800 text-[10px] font-bold whitespace-nowrap'
                    : 'px-2 py-0.5 rounded-full bg-slate-100 border border-slate-200 text-slate-700 text-[10px] font-bold whitespace-nowrap';
            }

            const badgeEl = document.getElementById('history-modal-count-badge');
            if (badgeEl) badgeEl.textContent = String(Number(data.count || 0));

            if (data.is_today) {
                kitchenHistoryState.todayKey = kitchenHistoryState.currentDate;
                setKitchenHistoryBadgeCount(Number(data.count || 0));
            }

            if (data.orders_map && typeof data.orders_map === 'object') {
                Object.assign(historyOrdersMap, data.orders_map);
            }

            const grid = document.getElementById('kitchen-history-orders-grid');
            if (grid && typeof data.html === 'string') {
                grid.innerHTML = data.html;
                triggerHistorySlideAnimation(slideDir);
                applyHistoryModalFiltersAndLayout();
                expandedHistoryCards.forEach((oid) => applyKitchenCardExpandState(oid, true, true));
            }
            updateHistoryQuickDayPills();
        } catch (err) {
            console.error(err);
        } finally {
            if (loadingEl && reqId === kitchenHistoryState.reqSeq) {
                loadingEl.classList.add('hidden');
            }
        }
    }

    function slideKitchenHistoryDate(deltaDays) {
        const target = shiftIsoDateKey(kitchenHistoryState.currentDate, deltaDays);
        loadKitchenHistoryForDate(target, deltaDays >= 0 ? 'next' : 'prev');
    }

    function jumpKitchenHistoryToDate(dateStr) {
        const clean = String(dateStr || '').trim();
        if (!/^\d{4}-\d{2}-\d{2}$/.test(clean)) return;
        const dir = clean === kitchenHistoryState.currentDate
            ? null
            : (clean > kitchenHistoryState.currentDate ? 'next' : 'prev');
        loadKitchenHistoryForDate(clean, dir);
    }

    function openKitchenHistoryModal() {
        const modal = document.getElementById('modal-kitchen-history');
        if (!modal) return;
        modal.classList.remove('hidden');
        updateHistoryQuickDayPills();
        applyHistoryModalFiltersAndLayout();
        loadKitchenHistoryForDate(kitchenHistoryState.currentDate || kitchenHistoryState.todayKey, null, true);
    }

    function closeKitchenHistoryModal() {
        document.getElementById('modal-kitchen-history')?.classList.add('hidden');
    }

    function refreshOpenKitchenHistoryToday() {
        const modal = document.getElementById('modal-kitchen-history');
        if (!modal || modal.classList.contains('hidden')) return;
        if (kitchenHistoryState.currentDate === kitchenHistoryState.todayKey) {
            loadKitchenHistoryForDate(kitchenHistoryState.todayKey, null, true);
        }
    }

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            closeKitchenHistoryModal();
        }
    });

    document.addEventListener('DOMContentLoaded', () => {
        syncKitchenRightPanelUi();
        const sortEl = document.getElementById('kitchen-sort-select');
        if (sortEl) sortEl.value = kitchenSortMode;
        const tabsBar = document.getElementById('kitchen-channel-tabs');
        if (tabsBar) {
            tabsBar.addEventListener('wheel', (e) => {
                if (Math.abs(e.deltaY) > Math.abs(e.deltaX)) {
                    e.preventDefault();
                    tabsBar.scrollLeft += e.deltaY;
                }
            }, { passive: false });
        }
        applyKitchenOrderFiltersAndLayout();
        const initTabBtn = KITCHEN_ALL_CYCLE_MODES.includes(kitchenChannelTab)
            ? document.getElementById('kitchen-all-cycle-btn')
            : document.querySelector(`#kitchen-channel-tabs .kitchen-channel-tab[data-channel-tab="${CSS.escape(kitchenChannelTab)}"]`);
        scrollKitchenTabToCenter(initTabBtn, true);
        updateDeliveryCountdowns();
    });

    // Update 10-minute cooking countdown bars every second
    function updateDeliveryCountdowns() {
        const nowSec = Math.floor(Date.now() / 1000);
        document.querySelectorAll('.delivery-countdown-pill').forEach((pill) => {
            const startedTs = Number(pill.dataset.startedTs || 0);
            const duration = Number(pill.dataset.duration || 600);
            const textEl = pill.querySelector('.countdown-text');
            if (!startedTs || !textEl) return;

            const remaining = (startedTs + duration) - nowSec;
            if (remaining >= 0) {
                const mins = Math.floor(remaining / 60);
                const secs = remaining % 60;
                textEl.textContent = `${String(mins).padStart(2, '0')}:${String(secs).padStart(2, '0')}`;
                pill.className = remaining <= 120
                    ? 'delivery-countdown-pill kitchen-card-btn flex-1 min-w-0 h-8 px-2 rounded-xl bg-amber-50 border border-amber-300 text-amber-800 text-[10px] font-black flex items-center justify-center gap-1 whitespace-nowrap'
                    : 'delivery-countdown-pill kitchen-card-btn flex-1 min-w-0 h-8 px-2 rounded-xl bg-emerald-50 border border-emerald-300 text-emerald-800 text-[10px] font-black flex items-center justify-center gap-1 whitespace-nowrap';
            } else {
                const over = Math.abs(remaining);
                const mins = Math.floor(over / 60);
                const secs = over % 60;
                textEl.textContent = `+${String(mins).padStart(2, '0')}:${String(secs).padStart(2, '0')}`;
                pill.className = 'delivery-countdown-pill kitchen-card-btn flex-1 min-w-0 h-8 px-2 rounded-xl bg-rose-50 border border-rose-300 text-rose-700 text-[10px] font-black flex items-center justify-center gap-1 whitespace-nowrap';
            }
        });

        document.querySelectorAll('.pos-countdown-pill').forEach((pill) => {
            const startedTs = Number(pill.dataset.startedTs || 0);
            const duration = Number(pill.dataset.duration || 600);
            const isStopped = pill.dataset.stopped === '1';
            const refSec = isStopped ? Number(pill.dataset.stoppedTs || nowSec) : nowSec;
            const textEl = pill.querySelector('.countdown-text');
            if (!startedTs || !textEl) return;

            const remaining = (startedTs + duration) - refSec;
            if (remaining >= 0) {
                const mins = Math.floor(remaining / 60);
                const secs = remaining % 60;
                textEl.textContent = `${String(mins).padStart(2, '0')}:${String(secs).padStart(2, '0')}`;
                pill.className = isStopped
                    ? 'pos-countdown-pill kitchen-card-btn h-8 px-2 rounded-xl bg-slate-100 border border-slate-300 text-slate-700 text-[10px] font-black flex items-center justify-center gap-1 whitespace-nowrap shrink-0'
                    : (remaining <= 120
                        ? 'pos-countdown-pill kitchen-card-btn h-8 px-2 rounded-xl bg-amber-50 border border-amber-300 text-amber-800 text-[10px] font-black flex items-center justify-center gap-1 whitespace-nowrap shrink-0'
                        : 'pos-countdown-pill kitchen-card-btn h-8 px-2 rounded-xl bg-emerald-50 border border-emerald-300 text-emerald-800 text-[10px] font-black flex items-center justify-center gap-1 whitespace-nowrap shrink-0');
            } else {
                const over = Math.abs(remaining);
                const mins = Math.floor(over / 60);
                const secs = over % 60;
                textEl.textContent = `-${String(mins).padStart(2, '0')}:${String(secs).padStart(2, '0')}`;
                pill.className = 'pos-countdown-pill kitchen-card-btn h-8 px-2 rounded-xl bg-[#E50914] border border-[#C8102E] text-white text-[10px] font-black shadow-sm flex items-center justify-center gap-1 whitespace-nowrap shrink-0';
            }
        });
    }
    setInterval(updateDeliveryCountdowns, 1000);

    // === DELIVERY STEP 1 / 2 / 3 WORKFLOW CONTROLLERS ===
    const kitchenActiveProducts = @json($activeProducts ?? []);
    const csrfMetaToken = () => document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    async function updateDeliveryStep(orderId, action) {
        if (kitchenOrderBusySet.has(orderId)) return;
        const order = activeOrdersMap[orderId];
        const snapshot = order ? {
            status: order.status,
            kitchen_step: order.kitchen_step,
            cooking_started_at: order.cooking_started_at,
        } : null;

        const nextPatch = {};
        if (action === 'accept') {
            nextPatch.kitchen_step = 2;
            nextPatch.cooking_started_at = null;
            if (!order || ['pending', 'ready'].includes(order.status)) {
                nextPatch.status = 'confirmed';
            }
        } else if (action === 'start_cooking') {
            nextPatch.kitchen_step = 2;
            nextPatch.cooking_started_at = (order && order.cooking_started_at) ? order.cooking_started_at : new Date().toISOString();
            nextPatch.status = 'cooking';
        } else if (action === 'mark_ready') {
            nextPatch.kitchen_step = 3;
            nextPatch.status = 'ready';
        } else if (action === 'back_to_step1') {
            nextPatch.kitchen_step = 1;
            nextPatch.cooking_started_at = null;
            if (!order || ['confirmed', 'cooking', 'ready'].includes(order.status)) {
                nextPatch.status = 'confirmed';
            }
        }

        kitchenOrderBusySet.add(orderId);
        kitchenMutationEpoch++;
        applyOptimisticKitchenCardState(orderId, nextPatch);

        try {
            const res = await fetch(`/pos/orders/${orderId}/kitchen-step`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfMetaToken(),
                    'Accept': 'application/json',
                },
                body: JSON.stringify({ action }),
            });
            const data = await res.json();
            if (res.ok && data.success) {
                if (activeOrdersMap[orderId]) {
                    activeOrdersMap[orderId].kitchen_step = data.kitchen_step;
                    activeOrdersMap[orderId].status = data.status;
                    activeOrdersMap[orderId].cooking_started_at = data.cooking_started_at || null;
                }
                const pill = document.querySelector(`#order-card-${orderId} .delivery-countdown-pill`);
                if (pill && data.cooking_started_at) {
                    pill.dataset.startedTs = String(Math.floor(new Date(data.cooking_started_at).getTime() / 1000));
                    updateDeliveryCountdowns();
                }
                scheduleQuietKitchenPostMutationSync();
            } else {
                if (snapshot) applyOptimisticKitchenCardState(orderId, snapshot);
                alert(data.message || 'ไม่สามารถอัปเดตขั้นตอนได้');
            }
        } catch (err) {
            console.error(err);
            if (snapshot) applyOptimisticKitchenCardState(orderId, snapshot);
            alert('เกิดข้อผิดพลาดในการเชื่อมต่อ');
        } finally {
            kitchenOrderBusySet.delete(orderId);
        }
    }

    // 1) STEP 1: Edit Delivery Order Items Modal
    let editingDeliveryOrderId = null;
    let editingDeliveryItems = [];
    let editingDeliveryOriginalTotal = 0;

    function openDeliveryEditModal(orderId) {
        const order = activeOrdersMap[orderId];
        if (!order) return;

        editingDeliveryOrderId = orderId;
        editingDeliveryOriginalTotal = Number(order.total_amount || 0);
        editingDeliveryItems = (order.items || []).map((it) => ({
            product_id: it.product_id || null,
            product_name: it.product_name,
            quantity_sticks: Number(it.quantity_sticks || 1),
            unit_price: Number(it.unit_price || 0),
            cooking_type: it.cooking_type || 'grill',
            grill_style: it.grill_style || 'brush',
            soup_style: it.soup_style || 'mala_rich',
            spiciness_level: it.spiciness_level || 'medium',
            special_instructions: it.special_instructions || '',
        }));

        document.getElementById('edit-deliv-queue-tag').textContent = order.queue_number || '-';
        document.getElementById('edit-deliv-order-no').textContent = order.order_no || '-';
        document.getElementById('edit-deliv-address').value = order.pickup_time || '';
        document.getElementById('edit-deliv-notes').value = order.notes || '';
        document.getElementById('edit-deliv-product-search').value = '';

        filterDeliveryEditProducts();
        renderDeliveryEditItems();

        const modal = document.getElementById('delivery-edit-modal');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeDeliveryEditModal() {
        const modal = document.getElementById('delivery-edit-modal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        editingDeliveryOrderId = null;
    }

    function filterDeliveryEditProducts() {
        const query = (document.getElementById('edit-deliv-product-search')?.value || '').trim().toLowerCase();
        const container = document.getElementById('edit-deliv-product-results');
        if (!container) return;

        const filtered = (kitchenActiveProducts || []).filter((p) =>
            !query || String(p.name || '').toLowerCase().includes(query)
        ).slice(0, 18);

        if (filtered.length === 0) {
            container.innerHTML = `<div class="col-span-full text-center text-xs text-slate-400 py-3">ไม่พบเมนูที่ค้นหา</div>`;
            return;
        }

        container.innerHTML = filtered.map((p) => `
            <button type="button" onclick="addProductToEditingOrder(${p.id})"
                class="flex items-center justify-between gap-1.5 px-2 py-1.5 rounded-lg bg-white hover:bg-rose-50/70 border border-slate-200 hover:border-rose-300 text-left transition cursor-pointer">
                <div class="min-w-0 flex-1">
                    <div class="text-[10.5px] font-bold text-slate-800 truncate">${String(p.name || '').replace(/</g, '&lt;')}</div>
                    <div class="text-[9.5px] text-slate-500 font-semibold">฿${Number(p.price_per_stick || 0).toFixed(0)}/ไม้</div>
                </div>
                <span class="w-5 h-5 rounded-md bg-slate-900 text-white flex items-center justify-center shrink-0">
                    <svg class="w-3 h-3 stroke-current" fill="none" stroke-width="2.4" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                    </svg>
                </span>
            </button>
        `).join('');
    }

    function addProductToEditingOrder(productId) {
        const prod = (kitchenActiveProducts || []).find((p) => Number(p.id) === Number(productId));
        if (!prod) return;

        const existingIdx = editingDeliveryItems.findIndex(
            (it) => Number(it.product_id) === Number(prod.id) && it.cooking_type === 'grill' && it.spiciness_level === 'medium'
        );
        if (existingIdx >= 0) {
            editingDeliveryItems[existingIdx].quantity_sticks += 1;
        } else {
            editingDeliveryItems.push({
                product_id: prod.id,
                product_name: prod.name,
                quantity_sticks: 1,
                unit_price: Number(prod.price_per_stick || 0),
                cooking_type: 'grill',
                grill_style: 'brush',
                soup_style: 'mala_rich',
                spiciness_level: 'medium',
                special_instructions: '',
            });
        }
        renderDeliveryEditItems();
    }

    function changeEditingItemQty(idx, delta) {
        if (!editingDeliveryItems[idx]) return;
        const nextQty = editingDeliveryItems[idx].quantity_sticks + delta;
        if (nextQty <= 0) {
            editingDeliveryItems.splice(idx, 1);
        } else {
            editingDeliveryItems[idx].quantity_sticks = nextQty;
        }
        renderDeliveryEditItems();
    }

    function removeEditingItem(idx) {
        editingDeliveryItems.splice(idx, 1);
        renderDeliveryEditItems();
    }

    function updateEditingItemField(idx, field, val) {
        if (!editingDeliveryItems[idx]) return;
        editingDeliveryItems[idx][field] = val;
        if (field === 'cooking_type') {
            renderDeliveryEditItems();
        }
    }

    function renderDeliveryEditItems() {
        const listEl = document.getElementById('edit-deliv-items-list');
        if (!listEl) return;

        if (editingDeliveryItems.length === 0) {
            listEl.innerHTML = `<div class="p-6 text-center text-xs text-slate-400 bg-slate-50 rounded-2xl border border-dashed border-slate-200">ยังไม่มีรายการอาหาร กรุณาค้นหาเมนูด้านบนเพื่อเพิ่ม</div>`;
        } else {
            listEl.innerHTML = editingDeliveryItems.map((it, idx) => {
                const lineTotal = Number(it.unit_price || 0) * Number(it.quantity_sticks || 0);
                return `
                    <div class="p-2 rounded-xl bg-slate-50 border border-slate-200/80 space-y-1.5">
                        <div class="flex items-center justify-between gap-1.5">
                            <div class="min-w-0 flex-1">
                                <div class="text-[11px] font-extrabold text-slate-900 truncate">${String(it.product_name || '').replace(/</g, '&lt;')}</div>
                                <div class="text-[9.5px] text-slate-500">฿${Number(it.unit_price || 0).toFixed(0)}/ไม้ • รวม <strong class="text-slate-900">฿${lineTotal.toFixed(2)}</strong></div>
                            </div>
                            <div class="flex items-center gap-1 shrink-0">
                                <button type="button" onclick="changeEditingItemQty(${idx}, -1)"
                                    class="w-6 h-6 rounded-md bg-white border border-slate-200 text-slate-700 hover:bg-slate-100 text-[11px] font-bold flex items-center justify-center cursor-pointer">-</button>
                                <span class="w-5 text-center text-[11px] font-black text-slate-900">${it.quantity_sticks}</span>
                                <button type="button" onclick="changeEditingItemQty(${idx}, 1)"
                                    class="w-6 h-6 rounded-md bg-slate-900 text-white hover:bg-slate-800 text-[11px] font-bold flex items-center justify-center cursor-pointer">+</button>
                                <button type="button" onclick="removeEditingItem(${idx})"
                                    class="w-6 h-6 rounded-md bg-white border border-slate-200 text-slate-400 hover:text-rose-600 hover:border-rose-300 flex items-center justify-center ml-0.5 cursor-pointer" title="ลบรายการนี้">
                                    <svg class="w-3 h-3 stroke-current" fill="none" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                    </svg>
                                </button>
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-1.5 text-[10px]">
                            <select onchange="updateEditingItemField(${idx}, 'cooking_type', this.value)"
                                class="px-1.5 py-0.5 rounded-md bg-white border border-slate-200 text-slate-700 font-semibold">
                                <option value="grill" ${it.cooking_type === 'grill' ? 'selected' : ''}>ปิ้งย่าง</option>
                                <option value="soup" ${it.cooking_type === 'soup' ? 'selected' : ''}>ต้มน้ำซุป</option>
                            </select>
                            <select onchange="updateEditingItemField(${idx}, 'spiciness_level', this.value)"
                                class="px-2 py-1 rounded-lg bg-white border border-slate-200 text-slate-700 font-semibold">
                                <option value="none" ${it.spiciness_level === 'none' ? 'selected' : ''}>ไม่เผ็ด</option>
                                <option value="mild" ${it.spiciness_level === 'mild' ? 'selected' : ''}>เผ็ดน้อย</option>
                                <option value="medium" ${it.spiciness_level === 'medium' ? 'selected' : ''}>เผ็ดกลาง</option>
                                <option value="hot" ${it.spiciness_level === 'hot' ? 'selected' : ''}>เผ็ดมาก</option>
                            </select>
                        </div>
                    </div>
                `;
            }).join('');
        }

        const totalSticks = editingDeliveryItems.reduce((acc, it) => acc + Number(it.quantity_sticks || 0), 0);
        const order = activeOrdersMap[editingDeliveryOrderId] || {};
        const subtotal = editingDeliveryItems.reduce((acc, it) => acc + (Number(it.unit_price || 0) * Number(it.quantity_sticks || 0)), 0);
        const newTotal = Math.max(0, subtotal + Number(order.soup_extra || 0) - Number(order.discount || 0));

        document.getElementById('edit-deliv-total-sticks').textContent = `${totalSticks} ไม้`;
        document.getElementById('edit-deliv-old-total').textContent = `฿${editingDeliveryOriginalTotal.toFixed(2)}`;
        document.getElementById('edit-deliv-new-total').textContent = `฿${newTotal.toFixed(2)}`;
    }

    async function saveDeliveryEditModal() {
        if (!editingDeliveryOrderId) return;
        if (editingDeliveryItems.length === 0) {
            alert('กรุณาเพิ่มรายการอาหารอย่างน้อย 1 รายการ');
            return;
        }
        const btn = document.getElementById('btn-save-delivery-edit');
        if (btn) btn.disabled = true;

        try {
            const res = await fetch(`/pos/orders/${editingDeliveryOrderId}/items`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfMetaToken(),
                    'Accept': 'application/json',
                },
                body: JSON.stringify({
                    items: editingDeliveryItems,
                    pickup_time: document.getElementById('edit-deliv-address')?.value || '',
                    notes: document.getElementById('edit-deliv-notes')?.value || '',
                }),
            });
            const data = await res.json();
            if (res.ok && data.success) {
                closeDeliveryEditModal();
                await syncKitchenOrdersSilently(true);
            } else {
                alert(data.message || 'ไม่สามารถบันทึกการแก้ไขออเดอร์ได้');
            }
        } catch (err) {
            console.error(err);
            alert('เกิดข้อผิดพลาดในการเชื่อมต่อ');
        } finally {
            if (btn) btn.disabled = false;
        }
    }

    // 2) STEP 1: Admin PIN (1122) Cancel Order Modal
    let pinCancelOrderId = null;

    function openPinCancelModal(orderId) {
        pinCancelOrderId = orderId;
        const input = document.getElementById('kitchen-cancel-pin-input');
        const err = document.getElementById('kitchen-cancel-pin-error');
        if (input) input.value = '';
        if (err) err.classList.add('hidden');
        const modal = document.getElementById('kitchen-pin-cancel-modal');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        setTimeout(() => input?.focus(), 60);
    }

    function closePinCancelModal() {
        const modal = document.getElementById('kitchen-pin-cancel-modal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        pinCancelOrderId = null;
    }

    async function submitPinCancelOrder() {
        if (!pinCancelOrderId) return;
        const input = document.getElementById('kitchen-cancel-pin-input');
        const err = document.getElementById('kitchen-cancel-pin-error');
        const pin = (input?.value || '').trim();

        if (pin !== '1122') {
            if (err) {
                err.textContent = 'รหัส PIN ไม่ถูกต้อง (กรุณากรอก 1122)';
                err.classList.remove('hidden');
            }
            input?.focus();
            return;
        }

        const btn = document.getElementById('btn-confirm-pin-cancel');
        if (btn) btn.disabled = true;

        try {
            const res = await fetch(`/pos/orders/${pinCancelOrderId}/cancel-with-pin`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfMetaToken(),
                    'Accept': 'application/json',
                },
                body: JSON.stringify({ pin }),
            });
            const data = await res.json();
            if (res.ok && data.success) {
                closePinCancelModal();
                await syncKitchenOrdersSilently(true);
            } else if (err) {
                err.textContent = data.message || 'ไม่สามารถยกเลิกออเดอร์ได้';
                err.classList.remove('hidden');
            }
        } catch (e) {
            alert('เกิดข้อผิดพลาดในการเชื่อมต่อ');
        } finally {
            if (btn) btn.disabled = false;
        }
    }

    // 3) STEP 3: Open Delivery Location in Google Maps + Complete Summary Modal
    function openDeliveryLocation(orderId) {
        const order = activeOrdersMap[orderId];
        if (!order) return;

        let rawAddress = String(order.pickup_time || '').replace(/^เดลิเวอรี่\s*:\s*/i, '').trim();
        if (!rawAddress || rawAddress === 'ทันที (~15-20 นาที)') {
            rawAddress = String(order.notes || '').trim();
        }
        if (!rawAddress) {
            alert('ไม่พบข้อมูลที่อยู่จัดส่งสำหรับออเดอร์นี้');
            return;
        }
        const mapsUrl = `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(rawAddress)}`;
        window.open(mapsUrl, '_blank', 'noopener');
    }

    let completeDeliveryOrderId = null;
    let completeDeliveryExpectedTotal = 0;

    function openDeliveryCompleteModal(orderId) {
        const order = activeOrdersMap[orderId];
        if (!order) return;

        completeDeliveryOrderId = orderId;
        completeDeliveryExpectedTotal = Number(order.total_amount || 0);

        document.getElementById('complete-deliv-queue-tag').textContent = order.queue_number || '-';
        document.getElementById('complete-deliv-customer').textContent = order.customer_name || '-';
        document.getElementById('complete-deliv-total').textContent = `฿${completeDeliveryExpectedTotal.toFixed(2)}`;
        document.getElementById('complete-deliv-note').value = order.delivery_note || '';

        const isCash = order.payment_method === 'cash';
        setCompletePaymentMode(isCash ? 'cash' : 'transfer');

        const modal = document.getElementById('delivery-complete-modal');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeDeliveryCompleteModal() {
        const modal = document.getElementById('delivery-complete-modal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        completeDeliveryOrderId = null;
    }

    function setCompletePaymentMode(mode) {
        const cashInput = document.getElementById('complete-deliv-cash');
        const transferInput = document.getElementById('complete-deliv-transfer');
        if (!cashInput || !transferInput) return;

        const total = completeDeliveryExpectedTotal;
        if (mode === 'cash') {
            cashInput.value = total.toFixed(2);
            transferInput.value = '0.00';
        } else if (mode === 'transfer') {
            cashInput.value = '0.00';
            transferInput.value = total.toFixed(2);
        } else {
            const halfCash = Math.floor(total / 2);
            cashInput.value = halfCash.toFixed(2);
            transferInput.value = Math.max(0, total - halfCash).toFixed(2);
        }

        document.querySelectorAll('.deliv-pay-mode-btn').forEach((btn) => {
            const active = btn.dataset.mode === mode;
            btn.className = active
                ? 'deliv-pay-mode-btn py-2 px-2.5 rounded-xl bg-slate-900 text-white text-xs font-bold border border-slate-900 transition cursor-pointer whitespace-nowrap'
                : 'deliv-pay-mode-btn py-2 px-2.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold border border-slate-200 transition cursor-pointer whitespace-nowrap';
        });

        recalcCompletePaymentSummary();
    }

    function onCompletePaymentInput(changedField) {
        const cashInput = document.getElementById('complete-deliv-cash');
        const transferInput = document.getElementById('complete-deliv-transfer');
        if (!cashInput || !transferInput) return;

        const total = completeDeliveryExpectedTotal;
        if (changedField === 'cash') {
            const c = Math.max(0, parseFloat(cashInput.value || '0'));
            if (c <= total) {
                transferInput.value = Math.max(0, total - c).toFixed(2);
            }
        }
        recalcCompletePaymentSummary();
    }

    function recalcCompletePaymentSummary() {
        const cashVal = Math.max(0, parseFloat(document.getElementById('complete-deliv-cash')?.value || '0'));
        const transferVal = Math.max(0, parseFloat(document.getElementById('complete-deliv-transfer')?.value || '0'));
        const sum = cashVal + transferVal;
        const diff = sum - completeDeliveryExpectedTotal;

        const sumEl = document.getElementById('complete-deliv-received-sum');
        const statusEl = document.getElementById('complete-deliv-match-status');
        if (sumEl) sumEl.textContent = `฿${sum.toFixed(2)}`;
        if (statusEl) {
            if (Math.abs(diff) < 0.01) {
                statusEl.textContent = 'ยอดตรงตามบิลครบถ้วน ✓';
                statusEl.className = 'text-[11px] font-bold text-emerald-700';
            } else if (diff > 0) {
                statusEl.textContent = `รับเกินบิล +฿${diff.toFixed(2)}`;
                statusEl.className = 'text-[11px] font-bold text-amber-700';
            } else {
                statusEl.textContent = `ยังขาดอีก ฿${Math.abs(diff).toFixed(2)}`;
                statusEl.className = 'text-[11px] font-bold text-rose-600';
            }
        }
    }

    async function confirmDeliveryCompleteModal() {
        if (!completeDeliveryOrderId) return;
        const cashAmount = Math.max(0, parseFloat(document.getElementById('complete-deliv-cash')?.value || '0'));
        const transferAmount = Math.max(0, parseFloat(document.getElementById('complete-deliv-transfer')?.value || '0'));
        const note = document.getElementById('complete-deliv-note')?.value || '';

        const btn = document.getElementById('btn-confirm-delivery-complete');
        if (btn) btn.disabled = true;

        try {
            const res = await fetch(`/pos/orders/${completeDeliveryOrderId}/complete-delivery`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfMetaToken(),
                    'Accept': 'application/json',
                },
                body: JSON.stringify({
                    cash_amount: cashAmount,
                    transfer_amount: transferAmount,
                    delivery_note: note,
                }),
            });
            const data = await res.json();
            if (res.ok && data.success) {
                closeDeliveryCompleteModal();
                await syncKitchenOrdersSilently(true);
            } else {
                alert(data.message || 'ไม่สามารถยืนยันปิดออเดอร์ได้');
            }
        } catch (err) {
            console.error(err);
            alert('เกิดข้อผิดพลาดในการเชื่อมต่อ');
        } finally {
            if (btn) btn.disabled = false;
        }
    }

    // Background silent sync every 4 seconds (uses fast Delta Version check)
    setInterval(() => syncKitchenOrdersSilently(false), 4000);

    // Instant wake-up when switching from POS pane or when POS creates a new order
    try {
        if ('BroadcastChannel' in window) {
            const kdsSyncCh = new BroadcastChannel('mala_pos_sync_channel');
            kdsSyncCh.onmessage = (e) => {
                if (e.data && (e.data.action === 'pane_activated' || e.data.action === 'order_created')) {
                    window.__kitchenSyncVersion = '';
                    syncKitchenOrdersSilently(false);
                }
            };
        }
    } catch (e) {}
</script>

<!-- MODAL A: Delivery Step 1 - Edit Order Items Modal -->
<div id="delivery-edit-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/65 backdrop-blur-xs p-3"
     onclick="if(event.target === this) closeDeliveryEditModal()">
    <div class="bg-white rounded-2xl max-w-md w-full max-h-[88vh] flex flex-col shadow-2xl border border-slate-200 overflow-hidden">
        <!-- Header -->
        <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 flex items-center justify-between shrink-0">
            <div class="flex items-center gap-2.5">
                <span id="edit-deliv-queue-tag" class="px-2.5 py-0.5 rounded-lg bg-slate-900 text-white font-black text-sm">-</span>
                <div>
                    <h3 class="font-black text-xs text-slate-900">แก้ไขรายการออร์เดอร์ (Delivery)</h3>
                    <p class="text-[10px] text-slate-500">เลขบิล: <span id="edit-deliv-order-no" class="font-mono font-bold">-</span></p>
                </div>
            </div>
            <button type="button" onclick="closeDeliveryEditModal()" class="w-7 h-7 rounded-full bg-white border border-slate-200 text-slate-500 hover:text-slate-900 flex items-center justify-center cursor-pointer">
                <svg class="w-3.5 h-3.5 stroke-current" fill="none" stroke-width="2.2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <!-- Top Search Bar to Add More Menu Items -->
        <div class="px-4 pt-2.5 pb-2 border-b border-slate-100 bg-slate-50/50 space-y-2 shrink-0">
            <div class="relative">
                <input type="text" id="edit-deliv-product-search" oninput="filterDeliveryEditProducts()"
                    placeholder="ค้นหาเมนูอาหารเพื่อเพิ่มเข้าออร์เดอร์..."
                    class="w-full pl-8 pr-2.5 py-1.5 rounded-lg bg-white border border-slate-200 text-[11px] font-semibold text-slate-800 focus:outline-none focus:border-slate-900">
                <svg class="w-3.5 h-3.5 text-slate-400 stroke-current absolute left-2.5 top-1/2 -translate-y-1/2" fill="none" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
            </div>
            <div id="edit-deliv-product-results" class="grid grid-cols-2 sm:grid-cols-3 gap-1.5 max-h-28 overflow-y-auto pr-0.5"></div>
        </div>

        <!-- Middle Existing Order Items + Address/Notes -->
        <div class="p-3.5 overflow-y-auto flex-1 space-y-2">
            <div class="text-[9.5px] font-bold text-slate-500 uppercase tracking-wide">รายการในออร์เดอร์</div>
            <div id="edit-deliv-items-list" class="space-y-1.5"></div>

            <div class="pt-2 border-t border-slate-100 grid grid-cols-1 sm:grid-cols-2 gap-2 text-[10.5px]">
                <div>
                    <label class="text-[10px] font-bold text-slate-600 block mb-0.5">ที่อยู่จัดส่ง / นัดรับ</label>
                    <input type="text" id="edit-deliv-address" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white text-[11px] text-slate-800">
                </div>
                <div>
                    <label class="text-[10px] font-bold text-slate-600 block mb-0.5">หมายเหตุออร์เดอร์</label>
                    <input type="text" id="edit-deliv-notes" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white text-[11px] text-slate-800">
                </div>
            </div>
        </div>

        <!-- Bottom New Summary Bar -->
        <div class="px-4 py-2.5 bg-slate-50 border-t border-slate-200 space-y-2 shrink-0">
            <div class="flex items-center justify-between text-[10.5px]">
                <div class="flex items-center gap-2">
                    <span class="text-slate-500">รวม <strong id="edit-deliv-total-sticks" class="text-slate-900">0 ไม้</strong></span>
                    <span class="text-slate-400">ยอดเดิม: <span id="edit-deliv-old-total" class="line-through">฿0.00</span></span>
                </div>
                <div class="text-right">
                    <span class="text-slate-600 font-bold mr-1">ยอดใหม่สุทธิ:</span>
                    <span id="edit-deliv-new-total" class="text-sm font-black text-[#E50914] font-mono">฿0.00</span>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <button type="button" onclick="closeDeliveryEditModal()"
                    class="py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-100 text-slate-700 font-bold text-[11px] cursor-pointer">
                    ยกเลิก
                </button>
                <button type="button" id="btn-save-delivery-edit" onclick="saveDeliveryEditModal()"
                    class="py-2 rounded-xl bg-[#E50914] hover:bg-[#C8102E] text-white font-bold text-[11px] shadow-sm cursor-pointer">
                    บันทึกการแก้ไขออร์เดอร์
                </button>
            </div>
        </div>
    </div>
</div>

<!-- MODAL B: Delivery Step 1 - Admin PIN Cancel Modal (ตรงตามภาพที่ 2 เป๊ะ) -->
<div id="kitchen-pin-cancel-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/60 backdrop-blur-xs p-3"
     onclick="if(event.target === this) closePinCancelModal()">
    <div class="bg-white rounded-2xl max-w-xs w-full p-4 sm:p-5 shadow-2xl border border-slate-100 text-center">
        <div class="w-9 h-9 rounded-xl bg-slate-50 border border-slate-200/80 flex items-center justify-center mx-auto mb-2 text-slate-800">
            <svg class="w-4.5 h-4.5 stroke-current" fill="none" stroke-width="1.9" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7 3v5c0 4.97-3.05 9.15-7 10-3.95-.85-7-5.03-7-10V6l7-3z" />
                <circle cx="12" cy="11" r="1.3" fill="currentColor" stroke="none" />
                <path stroke-linecap="round" d="M12 12.3v2.4" />
            </svg>
        </div>
        <h3 class="text-sm font-black text-slate-900 tracking-tight">รหัส PIN ผู้ดูแลระบบ</h3>
        <p class="text-[10.5px] text-slate-500 mt-0.5">กรอกรหัส PIN (1122) เพื่อยืนยันการลบและยกเลิกออร์เดอร์</p>

        <input type="password"
               id="kitchen-cancel-pin-input"
               maxlength="10"
               inputmode="numeric"
               autocomplete="off"
               placeholder="••••"
               onkeydown="if(event.key === 'Enter'){ event.preventDefault(); submitPinCancelOrder(); }"
               class="mt-3 w-full px-3 py-2 rounded-xl border border-slate-300 text-center text-base font-bold tracking-[0.45em] text-slate-900 focus:outline-none focus:border-slate-900">

        <p id="kitchen-cancel-pin-error" class="hidden text-[10.5px] font-bold text-rose-600 mt-1.5"></p>

        <div class="grid grid-cols-2 gap-2 mt-3">
            <button type="button" onclick="closePinCancelModal()"
                class="py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-bold text-xs cursor-pointer">
                ยกเลิก
            </button>
            <button type="button" id="btn-confirm-pin-cancel" onclick="submitPinCancelOrder()"
                class="py-2 rounded-xl bg-[#0F172A] hover:bg-slate-800 text-white font-bold text-xs shadow-md cursor-pointer">
                ยืนยัน
            </button>
        </div>
    </div>
</div>

<!-- MODAL C: Delivery Step 3 - Complete Delivery Summary & Payment Split Modal -->
<div id="delivery-complete-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/65 backdrop-blur-xs p-3"
     onclick="if(event.target === this) closeDeliveryCompleteModal()">
    <div class="bg-white rounded-2xl max-w-sm w-full p-4 shadow-2xl border border-slate-200 space-y-2.5">
        <div class="flex items-center justify-between border-b border-slate-100 pb-2">
            <div class="flex items-center gap-2">
                <span id="complete-deliv-queue-tag" class="px-2.5 py-0.5 rounded-lg bg-emerald-600 text-white font-black text-sm">-</span>
                <div>
                    <h3 class="text-xs font-black text-slate-900">สรุปยอดก่อนยืนยันส่งสำเร็จ</h3>
                    <p class="text-[10px] text-slate-500">ลูกค้า: <span id="complete-deliv-customer" class="font-bold text-slate-700">-</span></p>
                </div>
            </div>
            <div class="text-right">
                <span class="text-[9.5px] text-slate-400 block">ยอดตามบิล</span>
                <strong id="complete-deliv-total" class="text-sm font-black text-[#E50914] font-mono">฿0.00</strong>
            </div>
        </div>

        <!-- Quick Split Mode Selector -->
        <div class="grid grid-cols-3 gap-1.5">
            <button type="button" data-mode="transfer" onclick="setCompletePaymentMode('transfer')"
                class="deliv-pay-mode-btn py-1.5 px-2 rounded-lg text-[10.5px] font-bold border transition cursor-pointer whitespace-nowrap">
                เงินโอนทั้งหมด
            </button>
            <button type="button" data-mode="cash" onclick="setCompletePaymentMode('cash')"
                class="deliv-pay-mode-btn py-1.5 px-2 rounded-lg text-[10.5px] font-bold border transition cursor-pointer whitespace-nowrap">
                เงินสดทั้งหมด
            </button>
            <button type="button" data-mode="split" onclick="setCompletePaymentMode('split')"
                class="deliv-pay-mode-btn py-1.5 px-2 rounded-lg text-[10.5px] font-bold border transition cursor-pointer whitespace-nowrap">
                แบ่งจ่าย
            </button>
        </div>

        <!-- Cash & Transfer Inputs -->
        <div class="grid grid-cols-2 gap-2">
            <div>
                <label class="text-[10px] font-bold text-slate-700 block mb-0.5">เงินสด (บาท)</label>
                <input type="number" step="0.01" min="0" id="complete-deliv-cash" oninput="onCompletePaymentInput('cash')"
                    class="w-full px-2.5 py-1.5 rounded-lg border border-slate-200 text-xs font-mono font-bold text-slate-900 focus:outline-none focus:border-slate-900">
            </div>
            <div>
                <label class="text-[10px] font-bold text-slate-700 block mb-0.5">เงินโอน (บาท)</label>
                <input type="number" step="0.01" min="0" id="complete-deliv-transfer" oninput="recalcCompletePaymentSummary()"
                    class="w-full px-2.5 py-1.5 rounded-lg border border-slate-200 text-xs font-mono font-bold text-slate-900 focus:outline-none focus:border-slate-900">
            </div>
        </div>

        <div class="px-2.5 py-1.5 rounded-xl bg-slate-50 border border-slate-200/80 flex items-center justify-between">
            <span class="text-[10.5px] font-bold text-slate-600">ยอดรับรวม: <strong id="complete-deliv-received-sum" class="font-mono text-slate-900">฿0.00</strong></span>
            <span id="complete-deliv-match-status" class="text-[10px] font-bold text-emerald-700">ยอดตรงตามบิลครบถ้วน ✓</span>
        </div>

        <!-- Delivery Note Textbox -->
        <div>
            <label class="text-[10px] font-bold text-slate-700 block mb-0.5">หมายเหตุ</label>
            <textarea id="complete-deliv-note" rows="2" placeholder="ระบุหมายเหตุเพิ่มเติม (ถ้ามี)..."
                class="w-full px-2.5 py-1.5 rounded-lg border border-slate-200 text-[11px] text-slate-800 focus:outline-none focus:border-slate-900"></textarea>
        </div>

        <!-- 2 Bottom Buttons -->
        <div class="grid grid-cols-2 gap-2 pt-0.5">
            <button type="button" onclick="closeDeliveryCompleteModal()"
                class="py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-bold text-[10.5px] cursor-pointer whitespace-nowrap">
                กลับไปหน้าทำรายการ
            </button>
            <button type="button" id="btn-confirm-delivery-complete" onclick="confirmDeliveryCompleteModal()"
                class="py-2 rounded-xl bg-[#059669] hover:bg-[#047857] text-white font-bold text-[10.5px] shadow-sm cursor-pointer whitespace-nowrap">
                ยืนยันถูกต้องแล้ว
            </button>
        </div>
    </div>
</div>

<!-- MODAL D: EXTERNAL FOOD DELIVERY IMPORT (GrabFood / ShopeeFood / LINE MAN + Gemini AI Parser) -->
<div id="external-delivery-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/65 backdrop-blur-xs p-3 overflow-y-auto"
     onclick="if(event.target === this) closeExternalDeliveryModal()">
    <div class="bg-white rounded-2xl max-w-lg w-full shadow-2xl border border-slate-200 overflow-hidden my-auto">
        <div class="px-4 py-3 bg-gradient-to-r from-[#430000] via-[#790000] to-[#3B0000] text-white flex items-center justify-between gap-2">
            <div>
                <h3 class="text-sm font-black leading-tight">นำเข้าออเดอร์ Delivery ภายนอกเข้าจอครัว KDS</h3>
                <p class="text-[9.5px] text-rose-100/85 mt-0.5">แยกค่าย GrabFood / ShopeeFood / LINE MAN พร้อมตัดสต็อกไม้อัตโนมัติ</p>
            </div>
            <button type="button" onclick="closeExternalDeliveryModal()" class="w-7 h-7 rounded-full bg-white/15 hover:bg-white/25 text-white flex items-center justify-center text-xs cursor-pointer">✕</button>
        </div>

        <div class="p-3.5 space-y-2.5 max-h-[82vh] overflow-y-auto">
            <!-- Platform Selector -->
            <div class="grid grid-cols-3 gap-1.5">
                <button type="button" data-ext-plat="grabfood" onclick="selectExternalDeliveryPlatform('grabfood')"
                    class="ext-plat-btn py-1.5 px-2 rounded-lg border-2 text-[10.5px] font-extrabold flex items-center justify-center gap-1 cursor-pointer transition-all">
                    <span class="w-2 h-2 rounded-full bg-[#00B14F]"></span><span>GrabFood</span>
                </button>
                <button type="button" data-ext-plat="shopeefood" onclick="selectExternalDeliveryPlatform('shopeefood')"
                    class="ext-plat-btn py-1.5 px-2 rounded-lg border-2 text-[10.5px] font-extrabold flex items-center justify-center gap-1 cursor-pointer transition-all">
                    <span class="w-2 h-2 rounded-full bg-[#EE4D2D]"></span><span>ShopeeFood</span>
                </button>
                <button type="button" data-ext-plat="lineman" onclick="selectExternalDeliveryPlatform('lineman')"
                    class="ext-plat-btn py-1.5 px-2 rounded-lg border-2 text-[10.5px] font-extrabold flex items-center justify-center gap-1 cursor-pointer transition-all">
                    <span class="w-2 h-2 rounded-full bg-[#06C755]"></span><span>LINE MAN</span>
                </button>
            </div>

            <!-- AI Quick Parser Box -->
            <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[10.5px] font-extrabold text-slate-800">⚡ วางข้อความจากแอปไรเดอร์ หรืออัปโหลดสกรีนช็อตให้ AI แกะรายการ</span>
                    <label class="px-2 py-0.5 rounded-md bg-white hover:bg-rose-50 text-[#E50914] border border-rose-200 text-[9.5px] font-bold cursor-pointer shrink-0">
                        <span>📸 แนบภาพหน้าจอ</span>
                        <input type="file" id="ext-deliv-image-input" accept="image/*" class="hidden" onchange="onExternalDeliveryImageSelected(this)">
                    </label>
                </div>
                <textarea id="ext-deliv-raw-text" rows="2" placeholder="วางข้อความบิล เช่น #GF-8821 หมูสามชั้นพันเห็ด 3 ไม้ เนื้อโคขุน 2 ไม้ เผ็ดกลาง..."
                    class="w-full px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 text-[11px] text-slate-800 focus:outline-none focus:border-[#E50914]"></textarea>
                <div class="flex items-center justify-between gap-2">
                    <span id="ext-deliv-img-status" class="text-[10px] text-slate-500"></span>
                    <button type="button" id="btn-parse-ext-ai" onclick="parseExternalDeliveryWithAi()"
                        class="px-2.5 py-1 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-[10.5px] font-bold cursor-pointer">
                        🤖 ให้ AI แกะรายการอาหาร
                    </button>
                </div>
            </div>

            <!-- Order Metadata -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 text-[10.5px]">
                <div>
                    <label class="text-[10px] font-bold text-slate-700 block mb-0.5">เลขออเดอร์ในแอป</label>
                    <input type="text" id="ext-deliv-order-id" placeholder="เช่น GF-8821"
                        class="w-full px-2.5 py-1.5 rounded-lg border border-slate-200 text-[11px] font-mono font-bold text-slate-800">
                </div>
                <div>
                    <label class="text-[10px] font-bold text-slate-700 block mb-0.5">ชื่อลูกค้า / ไรเดอร์</label>
                    <input type="text" id="ext-deliv-customer" placeholder="ระบุชื่อ (ถ้ามี)"
                        class="w-full px-2.5 py-1.5 rounded-lg border border-slate-200 text-[11px] font-semibold text-slate-800">
                </div>
                <div>
                    <label class="text-[10px] font-bold text-slate-700 block mb-0.5">หมายเหตุครัว</label>
                    <input type="text" id="ext-deliv-notes" placeholder="แยกพริก / เผ็ดมาก"
                        class="w-full px-2.5 py-1.5 rounded-lg border border-slate-200 text-[11px] text-slate-800">
                </div>
            </div>

            <!-- Quick Product Picker -->
            <div class="space-y-1">
                <div class="text-[10px] font-bold text-slate-600">คลิกเพิ่มเมนูจากร้าน (หรือแก้ไขจำนวนด้านล่าง):</div>
                <div class="flex flex-wrap gap-1 max-h-24 overflow-y-auto">
                    @foreach(($activeProducts ?? collect()) as $prod)
                        <button type="button" onclick="addExternalItemRow({{ $prod->id }}, '{{ addslashes($prod->name) }}', {{ (float) $prod->price_per_stick }})"
                            class="px-2 py-0.5 rounded-md bg-slate-100 hover:bg-rose-50 hover:text-[#E50914] border border-slate-200 text-[10px] font-bold text-slate-700 cursor-pointer">
                            + {{ $prod->name }} (฿{{ number_format($prod->price_per_stick, 0) }})
                        </button>
                    @endforeach
                </div>
            </div>

            <!-- Selected Items List -->
            <div id="ext-deliv-items-list" class="space-y-1.5 max-h-32 overflow-y-auto"></div>

            <div class="flex items-center justify-end gap-2 pt-1.5 border-t border-slate-100">
                <button type="button" onclick="closeExternalDeliveryModal()" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-[11px] font-bold cursor-pointer">ยกเลิก</button>
                <button type="button" id="btn-submit-ext-deliv" onclick="submitExternalDeliveryOrder()"
                    class="px-3.5 py-1.5 rounded-lg bg-[#E50914] hover:bg-[#C8102E] text-white text-[11px] font-extrabold shadow-sm cursor-pointer">
                    ✓ ส่งเข้าคิวจอครัว KDS & ตัดสต็อก
                </button>
            </div>
        </div>
    </div>
</div>

<!-- MODAL E: INTEGRATION HUB & SOCIAL OAUTH (Shared Pancake-style Modal, Scaled Down 2 Levels) -->
@include('pos.partials.omnichannel_connect_modal', [
    'integrationStatus' => $integrationStatus ?? [],
    'oauthReturnTo' => 'kitchen',
    'compactModal' => true,
])

<script>
    let currentExtDelivPlatform = 'grabfood';
    let currentExtDelivImageB64 = null;
    let extDelivItems = [];

    function openExternalDeliveryModal(platform = 'grabfood') {
        selectExternalDeliveryPlatform(platform);
        extDelivItems = [];
        renderExtDelivItemsList();
        const modal = document.getElementById('external-delivery-modal');
        if (modal) {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }
    }

    function closeExternalDeliveryModal() {
        const modal = document.getElementById('external-delivery-modal');
        if (modal) {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
    }

    function selectExternalDeliveryPlatform(platform) {
        currentExtDelivPlatform = platform || 'grabfood';
        document.querySelectorAll('.ext-plat-btn').forEach((btn) => {
            const active = btn.dataset.extPlat === currentExtDelivPlatform;
            btn.className = active
                ? 'ext-plat-btn py-1.5 px-2 rounded-lg border-2 border-[#E50914] bg-rose-50 text-[#E50914] text-[10.5px] font-extrabold flex items-center justify-center gap-1 cursor-pointer transition-all'
                : 'ext-plat-btn py-1.5 px-2 rounded-lg border-2 border-slate-200 bg-white text-slate-700 text-[10.5px] font-bold flex items-center justify-center gap-1 cursor-pointer transition-all hover:bg-slate-50';
        });
    }

    function onExternalDeliveryImageSelected(input) {
        const file = input.files?.[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = (e) => {
            currentExtDelivImageB64 = e.target.result;
            const st = document.getElementById('ext-deliv-img-status');
            if (st) st.textContent = `แนบภาพ ${file.name} แล้ว ✓`;
        };
        reader.readAsDataURL(file);
    }

    function addExternalItemRow(productId, productName, unitPrice) {
        const existing = extDelivItems.find((i) => i.product_id === productId && i.product_name === productName);
        if (existing) {
            existing.quantity_sticks++;
        } else {
            extDelivItems.push({
                product_id: productId || null,
                product_name: productName,
                quantity_sticks: 1,
                unit_price: Number(unitPrice || 15),
                cooking_type: 'grill',
            });
        }
        renderExtDelivItemsList();
    }

    function renderExtDelivItemsList() {
        const wrap = document.getElementById('ext-deliv-items-list');
        if (!wrap) return;
        if (extDelivItems.length === 0) {
            wrap.innerHTML = '<div class="p-2 text-center text-[10px] text-slate-400 border border-dashed border-slate-200 rounded-lg">ยังไม่มีรายการ — กดเลือกเมนูด้านบน หรือใช้ปุ่ม AI แกะรายการอาหาร</div>';
            return;
        }
        wrap.innerHTML = extDelivItems.map((it, idx) => `
            <div class="flex items-center justify-between gap-1.5 p-1.5 rounded-lg bg-slate-50 border border-slate-200 text-[11px]">
                <span class="font-bold text-slate-800 truncate flex-1">${it.product_name}</span>
                <div class="flex items-center gap-1 shrink-0">
                    <input type="number" min="1" value="${it.quantity_sticks}" onchange="extDelivItems[${idx}].quantity_sticks = Math.max(1, parseInt(this.value || 1, 10))"
                        class="w-10 px-1 py-0.5 rounded-md border border-slate-300 text-center font-bold bg-white">
                    <span class="text-slate-500">ไม้</span>
                    <button type="button" onclick="extDelivItems.splice(${idx}, 1); renderExtDelivItemsList();" class="px-1.5 py-0.5 text-rose-600 font-bold cursor-pointer">✕</button>
                </div>
            </div>
        `).join('');
    }

    async function parseExternalDeliveryWithAi() {
        const rawText = (document.getElementById('ext-deliv-raw-text')?.value || '').trim();
        if (!rawText && !currentExtDelivImageB64) {
            alert('กรุณาวางข้อความบิล หรือแนบภาพหน้าจอจากแอปไรเดอร์ก่อนครับ');
            return;
        }
        const btn = document.getElementById('btn-parse-ext-ai');
        if (btn) { btn.disabled = true; btn.textContent = '⏳ AI กำลังแกะรายการ...'; }

        try {
            const res = await fetch("{{ route('pos.external_delivery.parse_ai') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    'Accept': 'application/json',
                },
                body: JSON.stringify({
                    platform: currentExtDelivPlatform,
                    raw_text: rawText,
                    image_base64: currentExtDelivImageB64,
                }),
            });
            const data = await res.json();
            if (res.ok && data.success && data.parsed) {
                if (data.parsed.external_order_id) document.getElementById('ext-deliv-order-id').value = data.parsed.external_order_id;
                if (data.parsed.customer_name) document.getElementById('ext-deliv-customer').value = data.parsed.customer_name;
                if (data.parsed.notes) document.getElementById('ext-deliv-notes').value = data.parsed.notes;
                if (Array.isArray(data.parsed.items) && data.parsed.items.length > 0) {
                    extDelivItems = data.parsed.items;
                    renderExtDelivItemsList();
                } else {
                    alert('ไม่พบชื่อเมนูตรงในบิล กรุณาคลิกเลือกเมนูด้านบนเพิ่มเติมครับ');
                }
            } else {
                alert(data.message || 'ไม่สามารถแกะรายการได้');
            }
        } catch (err) {
            alert('เกิดข้อผิดพลาดในการเชื่อมต่อ');
        } finally {
            if (btn) { btn.disabled = false; btn.textContent = '🤖 ให้ AI แกะรายการอาหาร'; }
        }
    }

    async function submitExternalDeliveryOrder() {
        if (extDelivItems.length === 0) {
            alert('กรุณาเพิ่มรายการอาหารอย่างน้อย 1 รายการก่อนส่งเข้าครัว');
            return;
        }
        const btn = document.getElementById('btn-submit-ext-deliv');
        if (btn) { btn.disabled = true; btn.textContent = '⏳ กำลังส่งเข้าคิว...'; }
        try {
            const res = await fetch("{{ route('pos.external_delivery.import') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    'Accept': 'application/json',
                },
                body: JSON.stringify({
                    platform: currentExtDelivPlatform,
                    external_order_id: document.getElementById('ext-deliv-order-id')?.value || '',
                    customer_name: document.getElementById('ext-deliv-customer')?.value || '',
                    notes: document.getElementById('ext-deliv-notes')?.value || '',
                    raw_text: document.getElementById('ext-deliv-raw-text')?.value || '',
                    items: extDelivItems,
                }),
            });
            const data = await res.json();
            if (res.ok && data.success) {
                closeExternalDeliveryModal();
                await syncKitchenOrdersSilently(true);
            } else {
                alert(data.message || 'ไม่สามารถนำเข้าออเดอร์ได้');
            }
        } catch (err) {
            alert('เกิดข้อผิดพลาดในการเชื่อมต่อ');
        } finally {
            if (btn) { btn.disabled = false; btn.textContent = '✓ ส่งเข้าคิวจอครัว KDS & ตัดสต็อก'; }
        }
    }
</script>
@endpush
@endsection
