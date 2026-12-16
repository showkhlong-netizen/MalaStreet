<!-- Recent Vouchers Card -->
<div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs p-5">
    <h2 class="text-sm font-black text-slate-900 mb-3">ประวัติการแลกแต้มเป็นส่วนลดล่าสุด</h2>
    <div class="space-y-2 max-h-[28rem] overflow-y-auto pr-1">
        @forelse($recentVouchers as $v)
            <div class="p-3 rounded-2xl border border-slate-200/80 bg-slate-50/60 flex items-center justify-between gap-3 text-xs">
                <div class="min-w-0">
                    <div class="font-bold text-slate-900 truncate">{{ $v->reward_title }}</div>
                    <div class="text-[10.5px] text-slate-500 mt-0.5 flex items-center gap-2 flex-wrap">
                        <span class="font-mono font-bold text-slate-800 bg-white px-1.5 py-0.5 rounded border border-slate-200">{{ $v->voucher_code }}</span>
                        <span>เบอร์: {{ $v->customer_phone }}</span>
                        <span>ใช้ {{ $v->points_spent }} แต้ม</span>
                    </div>
                </div>
                <span class="shrink-0 px-2 py-0.5 rounded-full text-[10px] font-extrabold {{ $v->status === 'active' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-600' }}">
                    {{ $v->status === 'active' ? 'พร้อมใช้งาน' : ($v->status === 'used' ? 'ใช้แล้ว' : $v->status) }}
                </span>
            </div>
        @empty
            <div class="text-center py-4 text-xs text-slate-400">ยังไม่มีรายการแลกแต้ม</div>
        @endforelse
    </div>
</div>
