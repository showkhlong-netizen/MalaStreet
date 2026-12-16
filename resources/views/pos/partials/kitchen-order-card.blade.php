@php
    $inHistoryModal = $inHistoryModal ?? false;
    $idPrefix = $inHistoryModal ? 'history-' : '';
    $cardStoreCtx = $storeCtx ?? \App\Support\StorefrontHelper::resolveContext();
    $isClonedCardStore = !empty($cardStoreCtx['is_cloned']);
    $cardStoreTitle = $isClonedCardStore ? ($cardStoreCtx['name'] ?? 'TAWARUT') : 'หม่าล่าสตรีท (Mala Street)';
    $cardUnitLabel = $isClonedCardStore ? ($cardStoreCtx['unit'] ?? 'รายการ') : 'ไม้';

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
        ($order->pickup_time ?? '') . ' ' .
        ($order->notes ?? '') . ' ' .
        $order->items->pluck('product_name')->implode(' ')
    ), 'UTF-8');
    $isHistory = ($order->status === 'completed');
    $isPaidOrder = ($order->payment_status === 'paid');
    $queueTimeText = $order->created_at ? $order->created_at->timezone('Asia/Bangkok')->format('H:i') : '';
    $renderPlatLogo = $renderPlatformLogo ?? fn (string $k, string $w, string $i) => '';
@endphp

<div class="kitchen-order-card bg-white rounded-2xl border border-slate-200/90 {{ $statusBorder }} shadow-sm hover:shadow-md transition-all flex flex-col justify-between overflow-hidden"
     id="{{ $idPrefix }}order-card-{{ $order->id }}"
     data-order-id="{{ $order->id }}"
     data-order-type="{{ $order->order_type ?? 'pos' }}"
     data-channel="{{ $orderChannel }}"
     data-external-platform="{{ $extPlatform }}"
     data-status="{{ $order->status }}"
     data-is-history="{{ $isHistory ? '1' : '0' }}"
     data-in-history-modal="{{ $inHistoryModal ? '1' : '0' }}"
     data-expanded="false"
     data-created-ts="{{ $order->created_at ? $order->created_at->timestamp : 0 }}"
     data-total-amount="{{ (float) $order->total_amount }}"
     data-search="{{ $searchText }}">

    <div class="kitchen-card-body flex-1 min-h-0 flex flex-col overflow-hidden">
        <!-- 1. Top Mascot Banner -->
        <div class="kitchen-card-banner relative h-44 {{ $isPaidOrder ? 'bg-white' : 'bg-gradient-to-b from-[#FFE4E6] via-[#FFF1F2] to-[#FECDD3]' }} overflow-hidden shrink-0">
            @if(!$isPaidOrder)
                <div class="absolute top-5 left-12 w-12 h-4 bg-white/80 rounded-full blur-[0.5px]"></div>
                <div class="absolute top-9 right-10 w-16 h-5 bg-white/80 rounded-full blur-[0.5px]"></div>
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
                        onclick="openOrderInSideChat('{{ $order->order_no }}'); if(typeof closeKitchenHistoryModal==='function') closeKitchenHistoryModal();"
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
                            {!! $renderPlatLogo($extPlatform, 'w-3.5 h-3.5 rounded-full ring-1 ring-white/40 shrink-0', 'w-2.5 h-2.5') !!}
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

            <!-- Centered Mascot Character SVG -->
            <div class="kitchen-card-mascot-wrap relative z-10 flex justify-center -mt-3">
                <svg class="kitchen-card-mascot w-24 h-24 sm:w-26 sm:h-26 drop-shadow-md" viewBox="0 0 120 120" fill="none">
                    <ellipse cx="60" cy="110" rx="26" ry="5" fill="#BE123C" fill-opacity="0.18"/>
                    <rect x="47" y="84" width="9" height="22" rx="4" fill="#1F2937"/>
                    <rect x="64" y="84" width="9" height="22" rx="4" fill="#1F2937"/>
                    <ellipse cx="50" cy="107" rx="7" ry="4" fill="#111827"/>
                    <ellipse cx="70" cy="107" rx="7" ry="4" fill="#111827"/>
                    <path d="M40 58C40 51 48 48 60 48C72 48 80 51 80 58L82 86C82 89 79 91 75 91H45C41 91 38 89 38 86L40 58Z" fill="#D90012"/>
                    <path d="M60 48V91" stroke="#B8000F" stroke-width="2"/>
                    <rect x="52" y="53" width="16" height="33" rx="4" fill="#FFFFFF"/>
                    <text x="60" y="73" text-anchor="middle" font-size="11" font-weight="900" fill="#D90012" font-family="sans-serif">{{ $isClonedCardStore ? 'T' : 'M' }}</text>
                    <path d="M40 56L26 70" stroke="#D90012" stroke-width="9" stroke-linecap="round"/>
                    <path d="M80 56L94 68" stroke="#D90012" stroke-width="9" stroke-linecap="round"/>
                    <circle cx="24" cy="72" r="5" fill="#FDE68A"/>
                    <circle cx="96" cy="69" r="5" fill="#FDE68A"/>
                    <line x1="96" y1="69" x2="106" y2="44" stroke="#92400E" stroke-width="2.5" stroke-linecap="round"/>
                    <circle cx="101" cy="57" r="4" fill="#EA580C"/>
                    <circle cx="104" cy="50" r="4" fill="#DC2626"/>
                    <circle cx="106" cy="43" r="3.5" fill="#F59E0B"/>
                    <circle cx="60" cy="34" r="19" fill="#FFFFFF" stroke="#1E293B" stroke-width="2"/>
                    <path d="M39 32C39 17 48 10 60 10C72 10 81 17 81 32H39Z" fill="#D90012"/>
                    <rect x="55" y="10" width="10" height="22" fill="#FFFFFF" fill-opacity="0.9"/>
                    <rect x="37" y="30" width="46" height="5" rx="2.5" fill="#991B1B"/>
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

            <!-- Synchronized Live Order Timeline -->
            <div class="shrink-0">
                @include('online.partials.order-timeline-stepper', ['variant' => 'sheet', 'order' => $order, 'channel' => $orderChannel])
            </div>

            <hr class="kitchen-card-divider border-slate-100 my-3 shrink-0">

            <!-- Store Name & Payment Summary -->
            <div class="shrink-0">
                <div class="kitchen-card-store-title text-[14.5px] font-bold text-slate-900 mb-2.5 truncate">{{ $cardStoreTitle }}</div>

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
                                @if($inHistoryModal)
                                    <span class="px-2.5 py-0.5 rounded-lg bg-slate-100 text-slate-700 border border-slate-200 text-[10.5px] font-bold whitespace-nowrap">ยังไม่ชำระ</span>
                                @else
                                    <button type="button"
                                            onclick="if(confirm('ยืนยันได้รับยอดชำระเงินสำหรับคิว {{ $order->queue_number }} แล้วใช่หรือไม่?')) updateStatus({{ $order->id }}, '{{ $orderChannel === 'pos' ? ($order->status === 'ready' ? 'ready' : 'cooking') : 'confirmed' }}', true)"
                                            title="คลิกเพื่อยืนยันรับเงินแล้ว"
                                            class="px-3 py-1 rounded-lg bg-[#C8102E] hover:bg-[#A80B24] active:scale-[0.98] text-white text-[11.5px] font-extrabold tracking-wide shadow-sm shadow-rose-700/20 whitespace-nowrap cursor-pointer transition-all shrink-0">
                                        ยังไม่ได้ชำระ
                                    </button>
                                @endif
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

            <!-- Order Items List -->
            <div class="kitchen-card-items-wrap flex-1 min-h-0 overflow-hidden relative space-y-2">
                @foreach($order->items as $idx => $item)
                    @php
                        if ($isClonedCardStore || ($item->cooking_type ?? '') === 'custom') {
                            $itemOptionLine = $item->special_instructions ?: 'สูตรมาตรฐานทางร้าน';
                        } else {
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
                            $itemOptionLine = $cookLabel . ' · ' . $spiceLabel;
                        }
                    @endphp
                    <div class="flex items-start gap-2 min-w-0">
                        <div class="w-5 h-5 rounded-[4px] border border-slate-300 text-[11px] font-bold text-slate-800 flex items-center justify-center shrink-0 mt-0.5">
                            {{ $item->quantity_sticks }}
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="text-[12px] font-semibold text-slate-900 leading-snug break-words">{{ $item->product_name }}</div>
                            <div class="text-[10px] text-slate-400 leading-snug mt-0.5">{{ $itemOptionLine }}</div>
                            @if(!$isClonedCardStore && ($item->cooking_type ?? '') !== 'custom' && !empty($item->special_instructions))
                                <div class="text-[10px] text-amber-700 font-medium leading-snug mt-0.5 break-words">หมายเหตุ: {{ $item->special_instructions }}</div>
                            @endif
                        </div>
                        <div class="text-[11px] font-semibold text-slate-700 shrink-0 tabular-nums whitespace-nowrap">
                            ฿{{ number_format((float) $item->subtotal, 2) }}
                        </div>
                    </div>
                @endforeach

                <!-- Expandable Order Breakdown -->
                <div id="{{ $idPrefix }}kitchen-order-extra-summary-{{ $order->id }}" class="hidden pt-2 mt-2 border-t border-slate-100 space-y-1.5 text-[11px] text-slate-500">
                    <div class="flex items-center justify-between gap-2 min-w-0">
                        <span class="shrink-0 whitespace-nowrap">จำนวนทั้งหมด</span>
                        <span class="font-bold text-slate-700 tabular-nums whitespace-nowrap">{{ $order->items->sum('quantity_sticks') }} {{ $cardUnitLabel }} ({{ $order->items->count() }} รายการ)</span>
                    </div>
                    @if(!$isClonedCardStore)
                    <div class="flex items-center justify-between gap-2 min-w-0">
                        <span class="truncate min-w-0">ค่าน้ำซุปหม่าล่า <span class="text-[10px] text-slate-400">(ฟรี ≥฿45)</span></span>
                        <span class="font-bold tabular-nums whitespace-nowrap shrink-0 {{ ($order->soup_extra ?? 0) > 0 ? 'text-[#E50914]' : 'text-slate-700' }}">฿{{ number_format((float) ($order->soup_extra ?? 0), 2) }}</span>
                    </div>
                    @endif
                    @if(!empty($order->pickup_time))
                        <div class="pt-1 text-slate-600">
                            <span class="font-bold text-slate-700">กำหนดรับ:</span> {{ $order->pickup_time }}
                        </div>
                    @endif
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
                        id="{{ $idPrefix }}toggle-kitchen-more-btn-{{ $order->id }}"
                        onclick="toggleKitchenCardMoreItems({{ $order->id }}, {{ $inHistoryModal ? 'true' : 'false' }})"
                        class="kitchen-card-more-btn w-full py-1.5 text-xs font-bold text-[#D90012] border border-slate-900 hover:bg-rose-50 rounded-xl flex items-center justify-center gap-1 transition-colors cursor-pointer">
                    <span id="{{ $idPrefix }}toggle-kitchen-more-label-{{ $order->id }}">ดูเพิ่มเติม</span>
                    <svg id="{{ $idPrefix }}toggle-kitchen-more-icon-{{ $order->id }}" class="w-3.5 h-3.5 transition-transform" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <!-- 3. Footer Action Buttons -->
    @if($inHistoryModal || $isHistory)
        <div class="kitchen-card-footer p-2.5 bg-slate-50 border-t border-slate-200 flex items-center justify-between gap-1.5">
            <button type="button" onclick="openOrderModal({{ $order->id }})"
                class="kitchen-card-icon-btn kitchen-push-btn kitchen-push-btn-light w-8 h-8 rounded-xl bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 text-[10.5px] font-bold flex items-center justify-center shrink-0 cursor-pointer" title="ดูรายละเอียดแบบขยาย">
                <svg class="w-3.5 h-3.5 stroke-current" fill="none" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                </svg>
            </button>
            @if($isHistory)
                <div class="kitchen-card-btn flex-1 min-w-0 h-8 px-2 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-[10px] font-extrabold flex items-center justify-center gap-1 whitespace-nowrap">
                    <svg class="w-3.5 h-3.5 stroke-current shrink-0" fill="none" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span class="truncate">สำเร็จแล้ว{{ $order->updated_at ? ' · ' . $order->updated_at->timezone('Asia/Bangkok')->format('H:i') : '' }}</span>
                </div>
            @else
                <div class="kitchen-card-btn flex-1 min-w-0 h-8 px-2 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-[10px] font-extrabold flex items-center justify-center gap-1 whitespace-nowrap">
                    <svg class="w-3.5 h-3.5 stroke-current shrink-0" fill="none" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span class="truncate">สั่งล่วงหน้า ({{ $order->status }})</span>
                </div>
            @endif
        </div>
    @elseif($orderChannel === 'delivery')
        @php
            $deliveryStep = (int) ($order->kitchen_step ?: ($order->status === 'ready' ? 3 : ($order->status === 'cooking' ? 2 : 1)));
            $cookingStartedTs = $order->cooking_started_at ? $order->cooking_started_at->timestamp : null;
        @endphp
        <div class="kitchen-card-footer p-2.5 bg-slate-50 border-t border-slate-200 flex items-center gap-1.5">
            @if($deliveryStep === 1)
                <button type="button" onclick="updateDeliveryStep({{ $order->id }}, 'accept')"
                    class="kitchen-card-btn kitchen-push-btn kitchen-push-btn-solid flex-1 min-w-0 h-8 px-2 rounded-xl bg-[#E50914] hover:bg-[#C8102E] text-white text-[10.5px] font-bold flex items-center justify-center gap-1 whitespace-nowrap cursor-pointer">
                    <svg class="w-3.5 h-3.5 stroke-current shrink-0" fill="none" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>
                    <span class="truncate">รับออร์เดอร์</span>
                </button>
                <button type="button" onclick="openDeliveryEditModal({{ $order->id }})"
                    class="kitchen-card-btn kitchen-push-btn kitchen-push-btn-light h-8 px-2 rounded-xl bg-white hover:bg-slate-100 text-slate-800 border border-slate-200 text-[10.5px] font-bold flex items-center justify-center gap-1 whitespace-nowrap shrink-0 cursor-pointer">
                    <svg class="w-3.5 h-3.5 stroke-current shrink-0" fill="none" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
                    <span>แก้ไข</span>
                </button>
                <button type="button" onclick="openPinCancelModal({{ $order->id }})"
                    class="kitchen-card-icon-btn kitchen-push-btn kitchen-push-btn-light w-8 h-8 rounded-full bg-white hover:bg-rose-50 text-slate-600 hover:text-rose-600 border border-slate-300 hover:border-rose-400 flex items-center justify-center shrink-0 cursor-pointer" title="ยกเลิกออร์เดอร์">
                    <svg class="w-3.5 h-3.5 stroke-current" fill="none" stroke-width="1.9" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9" /><path stroke-linecap="round" stroke-linejoin="round" d="M15 9l-6 6M9 9l6 6" /></svg>
                </button>
            @elseif($deliveryStep === 2)
                @if(!$cookingStartedTs)
                    <button type="button" onclick="updateDeliveryStep({{ $order->id }}, 'start_cooking')"
                        class="kitchen-card-btn kitchen-push-btn kitchen-push-btn-solid flex-1 min-w-0 h-8 px-2 rounded-xl bg-[#059669] hover:bg-[#047857] text-white text-[10.5px] font-bold flex items-center justify-center gap-1 whitespace-nowrap cursor-pointer">
                        <svg class="w-3.5 h-3.5 stroke-current shrink-0" fill="none" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 18.657A8 8 0 016.343 7.343S7 9 9 10c0-2 .5-5 2.986-7C14 5 16.09 5.777 17.656 7.343A7.975 7.975 0 0120 13a7.975 7.975 0 01-2.343 5.657z" /></svg>
                        <span class="truncate">เริ่มทำออร์เดอร์</span>
                    </button>
                @else
                    <div class="delivery-countdown-pill kitchen-card-btn flex-1 min-w-0 h-8 px-2 rounded-xl bg-emerald-50 border border-emerald-300 text-emerald-800 text-[10px] font-black flex items-center justify-center gap-1 whitespace-nowrap"
                         data-started-ts="{{ $cookingStartedTs }}" data-duration="600">
                        <svg class="w-3.5 h-3.5 stroke-current shrink-0" fill="none" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                        <span class="countdown-text font-mono">10:00</span>
                    </div>
                @endif
                <button type="button" onclick="updateDeliveryStep({{ $order->id }}, 'mark_ready')"
                    class="kitchen-card-btn kitchen-push-btn kitchen-push-btn-dark flex-1 min-w-0 h-8 px-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-[10.5px] font-bold flex items-center justify-center gap-1 whitespace-nowrap cursor-pointer">
                    <svg class="w-3.5 h-3.5 stroke-current shrink-0" fill="none" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0" /></svg>
                    <span class="truncate">พร้อมส่ง</span>
                </button>
                <button type="button" onclick="updateDeliveryStep({{ $order->id }}, 'back_to_step1')"
                    class="kitchen-card-icon-btn kitchen-push-btn kitchen-push-btn-light w-8 h-8 rounded-xl bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 flex items-center justify-center shrink-0 cursor-pointer" title="ย้อนกลับไปแก้ไขในสเต็ปที่ 1">
                    <svg class="w-3.5 h-3.5 stroke-current" fill="none" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 14l-4-4 4-4" /><path stroke-linecap="round" stroke-linejoin="round" d="M5 10h11a4 4 0 110 8h-1" /></svg>
                </button>
            @else
                <button type="button" onclick="openDeliveryLocation({{ $order->id }})"
                    class="kitchen-card-btn kitchen-push-btn kitchen-push-btn-light flex-1 min-w-0 h-8 px-2 rounded-xl bg-white hover:bg-slate-100 text-slate-800 border border-slate-200 text-[10.5px] font-bold flex items-center justify-center gap-1 whitespace-nowrap cursor-pointer">
                    <svg class="w-3.5 h-3.5 stroke-current shrink-0" fill="none" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" /><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                    <span class="truncate">ไปที่โลเคชั่น</span>
                </button>
                <button type="button" onclick="openDeliveryCompleteModal({{ $order->id }})"
                    class="kitchen-card-btn kitchen-push-btn kitchen-push-btn-solid flex-1 min-w-0 h-8 px-2 rounded-xl bg-[#059669] hover:bg-[#047857] text-white text-[10.5px] font-bold flex items-center justify-center gap-1 whitespace-nowrap cursor-pointer">
                    <svg class="w-3.5 h-3.5 stroke-current shrink-0" fill="none" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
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
            <button type="button" onclick="openOrderModal({{ $order->id }})"
                class="kitchen-card-icon-btn kitchen-push-btn kitchen-push-btn-light w-8 h-8 rounded-xl bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 text-[10.5px] font-bold flex items-center justify-center shrink-0 cursor-pointer" title="ดูรายละเอียดแบบขยาย">
                <svg class="w-3.5 h-3.5 stroke-current" fill="none" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
            </button>
            <div class="pos-countdown-pill kitchen-card-btn h-8 px-2 rounded-xl bg-emerald-50 border border-emerald-300 text-emerald-800 text-[10px] font-black flex items-center justify-center gap-1 whitespace-nowrap shrink-0"
                 data-started-ts="{{ $posStartedTs }}" data-duration="600" data-stopped="{{ $posIsStopped ? '1' : '0' }}" data-stopped-ts="{{ $posStoppedTs }}">
                <svg class="w-3.5 h-3.5 stroke-current shrink-0" fill="none" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                <span class="countdown-text font-mono text-[10px] leading-none">10:00</span>
            </div>
            @if($order->status !== 'ready')
                <button type="button" onclick="updateStatus({{ $order->id }}, 'ready')"
                    class="kitchen-card-btn kitchen-push-btn kitchen-push-btn-solid flex-1 min-w-0 h-8 px-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-[10px] font-bold flex items-center justify-center gap-1 whitespace-nowrap cursor-pointer">
                    <svg class="w-3.5 h-3.5 stroke-current shrink-0" fill="none" stroke-width="2.1" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" /></svg>
                    <span class="truncate">พร้อมรับแล้ว</span>
                </button>
            @else
                <button type="button" onclick="updateStatus({{ $order->id }}, 'completed')"
                    class="kitchen-card-btn kitchen-push-btn kitchen-push-btn-dark flex-1 min-w-0 h-8 px-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-[10px] font-bold flex items-center justify-center gap-1 whitespace-nowrap cursor-pointer">
                    <svg class="w-3.5 h-3.5 stroke-current shrink-0" fill="none" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>
                    <span class="truncate">ส่งมอบอาหารแล้ว</span>
                </button>
            @endif
        </div>
    @else
        <div class="kitchen-card-footer p-2.5 bg-slate-50 border-t border-slate-200 flex items-center gap-1.5">
            <button onclick="openOrderModal({{ $order->id }})"
                class="kitchen-card-icon-btn kitchen-push-btn kitchen-push-btn-light w-8 h-8 rounded-xl bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 text-[10.5px] font-bold flex items-center justify-center shrink-0 cursor-pointer" title="ดูรายละเอียดแบบขยาย">
                <svg class="w-3.5 h-3.5 stroke-current" fill="none" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
            </button>
            @if($order->status === 'pending' || $order->status === 'confirmed')
                <button onclick="updateStatus({{ $order->id }}, 'cooking')"
                    class="kitchen-card-btn kitchen-push-btn kitchen-push-btn-solid flex-1 min-w-0 h-8 px-2 rounded-xl bg-rose-600 hover:bg-rose-500 text-white text-[10.5px] font-bold flex items-center justify-center gap-1 whitespace-nowrap cursor-pointer">
                    <svg class="w-3.5 h-3.5 stroke-current shrink-0" fill="none" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 18.657A8 8 0 016.343 7.343S7 9 9 10c0-2 .5-5 2.986-7C14 5 16.09 5.777 17.656 7.343A7.975 7.975 0 0120 13a7.975 7.975 0 01-2.343 5.657z" /></svg>
                    <span class="truncate">{{ $isClonedCardStore ? 'เริ่มชง / ทำ' : 'เริ่มย่าง/ต้ม' }}</span>
                </button>
            @elseif($order->status === 'cooking')
                <button onclick="updateStatus({{ $order->id }}, 'ready')"
                    class="kitchen-card-btn kitchen-push-btn kitchen-push-btn-solid flex-1 min-w-0 h-8 px-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-[10.5px] font-bold flex items-center justify-center gap-1 whitespace-nowrap cursor-pointer">
                    <svg class="w-3.5 h-3.5 stroke-current shrink-0" fill="none" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" /></svg>
                    <span class="truncate">พร้อมรับแล้ว</span>
                </button>
            @elseif($order->status === 'ready')
                <button onclick="updateStatus({{ $order->id }}, 'completed')"
                    class="kitchen-card-btn kitchen-push-btn kitchen-push-btn-dark flex-1 min-w-0 h-8 px-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-[10.5px] font-bold flex items-center justify-center gap-1 whitespace-nowrap cursor-pointer">
                    <svg class="w-3.5 h-3.5 stroke-current shrink-0" fill="none" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>
                    <span class="truncate">{{ $isClonedCardStore ? 'ส่งมอบรายการแล้ว' : 'ส่งมอบอาหารแล้ว' }}</span>
                </button>
            @endif
        </div>
    @endif
</div>
