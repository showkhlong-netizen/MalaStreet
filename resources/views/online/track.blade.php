@php
    $ctx = $storeCtx ?? \App\Support\StorefrontHelper::resolveContext();
    $storeParams = \App\Support\StorefrontHelper::storeQueryParams($ctx);
@endphp
<!DOCTYPE html>
<html lang="th" class="h-full bg-slate-100">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>สถานะออร์เดอร์ {{ $order->queue_number }} - {{ $ctx['name'] }}</title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('fonts/mala-street-font.css') }}">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full flex justify-center bg-slate-900 selection:bg-emerald-500 selection:text-white">
    <div class="w-full max-w-md bg-white min-h-screen flex flex-col shadow-2xl relative">
        <!-- Grab Top Bar -->
        <header class="bg-slate-900 text-white px-4 py-3 flex items-center justify-between">
            <a href="{{ route('online.index', $storeParams) }}" class="text-xs text-slate-300 hover:text-white flex items-center space-x-1">
                <span>← สั่งเพิ่ม</span>
            </a>
            <span class="text-xs font-bold text-emerald-400">{{ $ctx['short_name'] }} Live Tracker</span>
            <span class="w-5"></span>
        </header>

        <div class="p-5 flex-1 space-y-6">
            <!-- Queue Banner -->
            <div class="p-6 bg-gradient-to-tr from-emerald-600 to-teal-700 rounded-3xl text-white text-center shadow-xl shadow-emerald-700/30 relative overflow-hidden">
                <div class="text-xs font-bold text-emerald-100 uppercase tracking-widest">หมายเลขคิวรับอาหารของคุณ</div>
                <div class="text-6xl font-black my-2 tracking-tight" id="live-queue-tag">{{ $order->queue_number }}</div>
                <div class="my-2.5 mx-auto max-w-[280px] rounded-2xl bg-black/20 border border-white/25 backdrop-blur-xs px-3.5 py-2 flex items-center justify-between gap-2 text-left">
                    <div>
                        <div class="text-[9.5px] text-emerald-100 font-semibold leading-none">คิวรายวัน</div>
                        <div class="text-xl font-black font-mono text-white leading-none mt-1">#{{ $order->daily_queue_number }}</div>
                    </div>
                    <div class="text-right border-l border-white/20 pl-3">
                        <div class="text-[10.5px] text-emerald-100 font-semibold leading-none">{{ $order->thai_order_date }}</div>
                        <div class="text-xl font-black font-mono text-white leading-none mt-1">{{ $order->thai_order_time }} <span class="text-[11px] font-bold text-emerald-100">น.</span></div>
                    </div>
                </div>
                <div class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-white/20 backdrop-blur-xs">
                    <span class="w-2 h-2 mr-1.5 bg-emerald-200 rounded-full animate-ping"></span>
                    <span id="live-status-text">
                        {{ match($order->status) {
                            'pending' => 'รอร้านค้ายืนยันคำสั่งซื้อ',
                            'confirmed' => 'ร้านค้ารับออเดอร์แล้ว',
                            'cooking' => $ctx['is_cloned'] ? '☕ กำลังชง/เตรียมเมนู' : '🔥 กำลังย่าง/ต้มในครัว',
                            'ready' => !empty($ctx['is_cloned']) ? '🎉 พร้อมเสิร์ฟ/พร้อมรับที่หน้าร้าน!' : '🎉 อาหารเสร็จแล้ว พร้อมรับที่หน้าร้าน!',
                            'completed' => '✅ ส่งมอบเรียบร้อยแล้ว',
                            default => $order->status
                        } }}
                    </span>
                </div>
                <div class="text-xs text-emerald-100 mt-2">
                    ผู้สั่ง: <strong>{{ $order->customer_name }}</strong> • เวลานัดรับ: <strong>{{ $order->pickup_time }}</strong>
                </div>
            </div>

            <!-- Grab Step Progress Bar -->
            <div class="bg-slate-50 p-5 rounded-3xl border border-slate-200 space-y-4">
                <h4 class="text-xs font-bold text-slate-700 uppercase tracking-wider">ขั้นตอนการจัดเตรียมอาหาร:</h4>
                
                <div class="space-y-4">
                    <!-- Step 1 -->
                    <div class="flex items-center space-x-3 text-xs" id="step-1">
                        <div class="w-8 h-8 rounded-full bg-emerald-600 text-white font-bold flex items-center justify-center shrink-0">✓</div>
                        <div>
                            <span class="font-bold text-slate-800 block">1. ได้รับคำสั่งซื้อแล้ว</span>
                            <span class="text-[11px] text-slate-400">ชำระเงินผ่าน PromptPay เรียบร้อย</span>
                        </div>
                    </div>

                    <!-- Step 2 -->
                    @php
                        $isCooking = in_array($order->status, ['confirmed', 'cooking', 'ready', 'completed']);
                    @endphp
                    <div class="flex items-center space-x-3 text-xs" id="step-2">
                        <div class="w-8 h-8 rounded-full {{ $isCooking ? 'bg-emerald-600 text-white' : 'bg-slate-200 text-slate-400' }} font-bold flex items-center justify-center shrink-0">
                            {{ $isCooking ? '✓' : '2' }}
                        </div>
                        <div>
                            <span class="font-bold text-slate-800 block">2. ร้านค้ากำลังเตรียมรายการ</span>
                            <span class="text-[11px] text-slate-400">{{ $ctx['copy']['kitchen_cooking_step'] }}</span>
                        </div>
                    </div>

                    <!-- Step 3 -->
                    @php
                        $isReady = in_array($order->status, ['ready', 'completed']);
                    @endphp
                    <div class="flex items-center space-x-3 text-xs" id="step-3">
                        <div class="w-8 h-8 rounded-full {{ $isReady ? 'bg-emerald-600 text-white animate-bounce' : 'bg-slate-200 text-slate-400' }} font-bold flex items-center justify-center shrink-0">
                            {{ $isReady ? '🔔' : '3' }}
                        </div>
                        <div>
                            <span class="font-bold text-slate-800 block">3. อาหารเสร็จแล้ว (พร้อมรับ)</span>
                            <span class="text-[11px] text-slate-400">แจ้งหมายเลขคิว {{ $order->queue_number }} ที่หน้าร้านเพื่อรับอาหาร</span>
                        </div>
                    </div>

                    <!-- Step 4 -->
                    @php
                        $isCompleted = $order->status === 'completed';
                    @endphp
                    <div class="flex items-center space-x-3 text-xs" id="step-4">
                        <div class="w-8 h-8 rounded-full {{ $isCompleted ? 'bg-emerald-600 text-white' : 'bg-slate-200 text-slate-400' }} font-bold flex items-center justify-center shrink-0">
                            {{ $isCompleted ? '✓' : '4' }}
                        </div>
                        <div>
                            <span class="font-bold text-slate-800 block">4. ส่งมอบเรียบร้อย</span>
                            <span class="text-[11px] text-slate-400">{{ $ctx['copy']['thank_you'] }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Rider Live Delivery & POD Card -->
            @if(!empty($order->rider_status) || !empty($order->delivery_address) || !empty($order->pod_photo_url))
                <div class="p-4 bg-slate-950 text-white rounded-2xl space-y-2.5 text-xs shadow-md" id="rider-live-card">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <x-rider-icon class="w-7 h-7 rounded-full ring-1 ring-white/15 shrink-0" />
                            <span class="font-bold" id="rider-live-status">
                                {{ match($order->rider_status ?? 'waiting') {
                                    'assigned' => 'ไรเดอร์รับงานแล้ว กำลังไปรับที่ร้าน',
                                    'picked_up' => 'ไรเดอร์กำลังนำส่งถึงคุณ',
                                    'arrived' => 'ไรเดอร์ถึงจุดส่งแล้ว!',
                                    'delivered' => 'จัดส่งสำเร็จแล้ว',
                                    default => 'รอจัดเตรียมส่งไรเดอร์'
                                } }}
                            </span>
                        </div>
                        @if(!empty($order->is_cod))
                            <span class="px-2 py-0.5 rounded-full bg-rose-500/20 border border-rose-400/40 text-rose-200 text-[10px] font-bold">COD ฿{{ number_format($order->total_amount, 0) }}</span>
                        @endif
                    </div>
                    @if(!empty($order->rider_name))
                        <div class="text-[11px] text-slate-300">ผู้จัดส่ง: <strong class="text-white">{{ $order->rider_name }}</strong></div>
                    @endif
                    @if($order->rider_lat !== null && $order->rider_lng !== null)
                        <a id="rider-map-live-link" href="https://maps.google.com/?q={{ $order->rider_lat }},{{ $order->rider_lng }}" target="_blank"
                           class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white text-slate-950 font-bold text-[11px]">
                            <span>ดูตำแหน่งไรเดอร์บน Google Maps</span>
                        </a>
                    @endif
                    @if(!empty($order->pod_photo_url))
                        <div class="pt-2 border-t border-white/15 space-y-1.5">
                            <div class="text-[10.5px] text-emerald-300 font-bold">
                                หลักฐานการส่งมอบ ({{ $order->pod_mode === 'drop_door' ? 'วางไว้หน้าประตู/จุดนัดพบ' : 'ส่งถึงมือลูกค้า' }})
                            </div>
                            <img src="{{ $order->pod_photo_url }}" alt="หลักฐานการส่งมอบ" class="w-full max-h-48 object-cover rounded-xl border border-white/20">
                        </div>
                    @endif
                </div>
            @endif

            <!-- Store Location & Contact -->
            <div class="p-4 bg-slate-50 rounded-2xl border border-slate-200 space-y-2.5 text-xs">
                <div class="flex items-center justify-between gap-2">
                    <span class="font-bold text-slate-800 flex items-center gap-1.5">
                        <svg class="w-4 h-4 text-slate-800 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M3 9l1.5-5h15L21 9" />
                            <path d="M4 9v10a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9" />
                        </svg>
                        <span>จุดรับรายการหน้าร้าน</span>
                    </span>
                    <span class="{{ !empty($ctx['is_cloned']) ? 'text-slate-900' : 'text-rose-600' }} font-bold">{{ $ctx['name'] }}</span>
                </div>
                <p class="text-[11px] text-slate-600">{{ $ctx['pickup_note'] }}</p>
                <div class="flex items-center justify-between gap-2 pt-1.5 border-t border-slate-200 text-[10.5px]">
                    <span class="text-slate-500 font-semibold">{{ $ctx['branch_name'] ?? 'สาขาหลัก' }} ({{ $ctx['branch_count'] ?? 1 }} สาขา)</span>
                    <div class="flex items-center gap-1.5">
                        <a href="{{ $ctx['map_url'] ?? ('https://www.google.com/maps/search/?api=1&query=' . ($ctx['store_lat'] ?? 6.5986936) . ',' . ($ctx['store_lng'] ?? 101.3435207)) }}" target="_blank" class="px-2 py-1 rounded-lg bg-white border border-slate-300 text-slate-900 font-bold">Google Maps</a>
                        <a href="https://maps.apple.com/?ll={{ $ctx['store_lat'] ?? 6.5986936 }},{{ $ctx['store_lng'] ?? 101.3435207 }}&q={{ urlencode($ctx['name'] ?? 'Store') }}" target="_blank" class="px-2 py-1 rounded-lg bg-white border border-slate-300 text-slate-900 font-bold">Apple Maps</a>
                    </div>
                </div>
                <div class="pt-2 border-t border-slate-200 flex justify-between items-center text-xs">
                    <span class="text-slate-600">เบอร์โทรติดต่อร้าน:</span>
                    <a href="tel:{{ preg_replace('/[^0-9]/', '', $ctx['phone']) }}" class="font-bold text-slate-900">{{ $ctx['phone'] }}</a>
                </div>
            </div>

            <!-- Order Details -->
            <div class="p-4 bg-white rounded-2xl border border-slate-200 space-y-2 text-xs">
                <div class="flex justify-between items-center font-bold text-slate-800 border-b border-slate-100 pb-2">
                    <span>รายการที่สั่ง ({{ $order->items->sum('quantity_sticks') }} {{ $ctx['unit'] }})</span>
                    <span class="{{ !empty($ctx['is_cloned']) ? 'text-slate-900' : 'text-rose-600' }} text-sm">฿{{ number_format($order->total_amount, 2) }}</span>
                </div>

                <div class="space-y-1.5 pt-1">
                    @foreach($order->items as $item)
                        <div class="flex justify-between text-slate-600 text-xs">
                            <div>
                                <span class="font-bold text-slate-800">{{ $item->quantity_sticks }}x</span> {{ $item->product_name }}
                                <div class="text-[10px] text-slate-400">
                                    @if(!empty($ctx['is_cloned']))
                                        {{ $item->special_instructions ?: 'สูตรมาตรฐานทางร้าน' }}
                                    @else
                                        {{ $item->cooking_type === 'grill' ? ($item->grill_style === 'brush' ? 'ย่างทา' : 'ย่างจุ่ม') : 'ต้มซุป' }} •
                                        {{ match($item->spiciness_level) { 'mild'=>'เผ็ดน้อย', 'medium'=>'เผ็ดกลาง', 'hot'=>'เผ็ดมาก', default=>'ไม่เผ็ด' } }}
                                    @endif
                                </div>
                            </div>
                            <span class="font-bold">฿{{ number_format($item->subtotal, 2) }}</span>
                        </div>
                    @endforeach
                    @if($order->delivery_distance_km !== null || (float) ($order->delivery_fee ?? 0) > 0)
                        <div class="flex justify-between text-slate-600 text-xs pt-2 border-t border-slate-100">
                            <span>ค่าจัดส่ง{{ $order->delivery_distance_km !== null ? ' (' . number_format((float) $order->delivery_distance_km, 2) . ' กม. จากร้าน)' : '' }}</span>
                            <span class="font-bold text-slate-900">{{ (float) ($order->delivery_fee ?? 0) <= 0 ? 'ฟรี' : '฿' . number_format((float) $order->delivery_fee, 2) }}</span>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        // Real-time polling to update status
        setInterval(async () => {
            try {
                const res = await fetch("{{ route('online.status', ['order_no' => $order->order_no]) }}");
                const data = await res.json();
                
                if (data.status) {
                    let text = data.status;
                    if (data.status === 'cooking') text = @json(!empty($ctx['is_cloned']) ? '☕ กำลังชง/เตรียมเมนู' : '🔥 กำลังย่าง/ต้มในครัว');
                    if (data.status === 'ready') text = @json(!empty($ctx['is_cloned']) ? '🎉 พร้อมเสิร์ฟ/พร้อมรับที่หน้าร้าน!' : '🎉 อาหารเสร็จแล้ว พร้อมรับที่หน้าร้าน!');
                    if (data.status === 'completed') text = '✅ ส่งมอบเรียบร้อยแล้ว';
                    
                    document.getElementById('live-status-text').innerText = text;
                    
                    if (data.status === 'ready' || data.status === 'completed') {
                        // Refresh page to update progress steps
                        window.location.reload();
                    }
                }
                const rEl = document.getElementById('rider-live-status');
                if (rEl && data.rider_status) {
                    const rMap = {
                        waiting: 'รอจัดเตรียมส่งไรเดอร์',
                        assigned: 'ไรเดอร์รับงานแล้ว กำลังไปรับที่ร้าน',
                        picked_up: 'ไรเดอร์กำลังนำส่งถึงคุณ',
                        arrived: 'ไรเดอร์ถึงจุดส่งแล้ว!',
                        delivered: 'จัดส่งสำเร็จแล้ว',
                    };
                    if (rMap[data.rider_status]) rEl.innerText = rMap[data.rider_status];
                }
            } catch (e) {
                console.error(e);
            }
        }, 5000);
    </script>
    @endpush
</body>
</html>

