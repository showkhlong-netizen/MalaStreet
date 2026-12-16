@if($orders->isEmpty())
    <div class="col-span-full bg-white border border-slate-200/90 rounded-2xl p-10 text-center text-slate-400 shadow-2xs">
        <div class="w-11 h-11 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-3">
            <svg class="w-5 h-5 stroke-current" fill="none" stroke-width="1.9" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
        </div>
        <h3 class="text-sm font-black text-slate-800">
            {{ !empty($isFutureDate) ? 'ยังไม่มีออเดอร์สั่งล่วงหน้าสำหรับวันนี้' : 'ยังไม่มีประวัติทำรายการของวันที่เลือก' }}
        </h3>
        <p class="text-[11px] text-slate-500 mt-1">
            กดปุ่มลูกศรซ้าย-ขวา (&lt; &gt;) หรือเลือกวัน/เดือน/ปี ด้านบนเพื่อสไลด์ดูรายการเมื่อวาน วันนี้ หรือพรุ่งนี้ได้ทันที
        </p>
    </div>
@else
    @foreach($orders as $order)
        @include('pos.partials.kitchen-order-card', [
            'order' => $order,
            'inHistoryModal' => true,
            'storeCtx' => $storeCtx ?? null,
        ])
    @endforeach
@endif
