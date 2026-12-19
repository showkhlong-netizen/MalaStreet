{{-- =======================================================================
     แท็บ: ระบบรีเซ็ทข้อมูล & ถังสำรอง 30 วัน (สำหรับหม่าล่าสตรีท)
     ขั้นตอนใช้งาน 3 ขั้นตอน:
       1) เลือกสาขาที่จะลบ (ทุกสาขา หรือ เลือกเฉพาะบางสาขา รองรับสาขาใหม่ในอนาคตอัตโนมัติ)
       2) เลือกช่วงวันที่ต้องการลบ (เฉพาะวันนี้ / เลือกวันที่ / ลบทั้งหมดทุกวัน)
       3) กดปุ่มหมวดที่ต้องการลบ (สำรองข้อมูลไว้กู้คืนได้นาน 30 วันอัตโนมัติ)
     ======================================================================= --}}
<div id="malaResetHubRoot" class="space-y-4 px-0.5 sm:px-2 pb-4">

    {{-- Header Card (Finance / Cashier QR Style: Monochrome White / Black) --}}
    <div class="rounded-2xl bg-white border border-slate-200/90 shadow-xs px-4 py-3.5 sm:px-5 sm:py-4 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
        <div class="flex items-start sm:items-center gap-3 min-w-0">
            <div class="w-10 h-10 rounded-xl bg-slate-900 text-white flex items-center justify-center shrink-0 shadow-xs">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                </svg>
            </div>
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-sm sm:text-base font-extrabold tracking-tight text-slate-900">ระบบรีเซ็ทข้อมูลร้านหม่าล่าสตรีท</h2>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-slate-100 border border-slate-200 text-slate-700 text-[10px] font-bold">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                        สำรองข้อมูลอัตโนมัติ 30 วัน
                    </span>
                </div>
                <p class="text-[11px] text-slate-500 mt-0.5">
                    เลือกลบเฉพาะบางสาขาหรือทุกสาขาได้ง่าย ๆ ใน 3 ขั้นตอน หากกดลบผิดสามารถกู้คืนกลับมาได้ทันทีภายใน 30 วัน
                </p>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <a href="{{ route('access.reset.export-customers') }}"
               class="inline-flex items-center gap-1.5 bg-white hover:bg-slate-50 text-slate-800 border border-slate-300 font-bold px-3.5 py-2 rounded-xl text-[11px] transition whitespace-nowrap">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5 5-5M12 15V3"/></svg>
                <span>สำรองข้อมูลสมาชิก (.CSV)</span>
            </a>
            <button type="button" onclick="MalaResetHub.openRestoreAllModal()"
                    class="inline-flex items-center gap-1.5 bg-slate-900 hover:bg-black text-white font-extrabold px-4 py-2 rounded-xl text-[11px] shadow-xs transition cursor-pointer whitespace-nowrap">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6"/></svg>
                <span>กู้คืนข้อมูลทั้งหมดในคลิกเดียว</span>
            </button>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 items-stretch">
        {{-- ขั้นตอนที่ 1: เลือกสาขาที่ต้องการลบ --}}
        <section class="rounded-2xl bg-white border border-slate-200/90 shadow-xs overflow-hidden flex flex-col">
            <div class="px-4 py-3 sm:px-5 border-b border-slate-100 flex items-center gap-2.5 bg-slate-50/60">
                <span class="w-7 h-7 rounded-lg bg-slate-900 text-white font-black text-[11px] flex items-center justify-center shrink-0">01</span>
                <div class="min-w-0">
                    <h3 class="text-xs sm:text-[13px] font-extrabold text-slate-900 truncate">เลือกสาขาที่ต้องการรีเซ็ทข้อมูล</h3>
                    <p class="text-[10.5px] text-slate-500 truncate">เลือก "ทุกสาขา" หรือเลือกเฉพาะบางสาขาที่ต้องการลบ</p>
                </div>
            </div>

            <div class="p-4 sm:p-5 flex-1 flex flex-col justify-between gap-3">
                <div class="flex flex-wrap gap-2" id="malaResetBranchPills">
                    <button type="button"
                            data-branch-id="ALL"
                            onclick="MalaResetHub.toggleBranch('ALL')"
                            class="mala-branch-pill active px-3 py-1.5 rounded-xl font-bold text-xs border border-slate-900 bg-slate-900 text-white shadow-2xs transition cursor-pointer">
                        ทุกสาขารวมกัน
                    </button>
                    @foreach(($resetBranches ?? []) as $b)
                        <button type="button"
                                data-branch-id="{{ $b->id }}"
                                data-branch-name="{{ $b->name }}"
                                onclick="MalaResetHub.toggleBranch({{ $b->id }})"
                                class="mala-branch-pill px-3 py-1.5 rounded-xl font-bold text-xs border border-slate-200 bg-slate-50 text-slate-700 hover:border-slate-900 transition cursor-pointer">
                            {{ $b->name }}
                            @if(($b->status ?? 'ACTIVE') !== 'ACTIVE')
                                <span class="text-[10px] text-slate-400">(ปิดชั่วคราว)</span>
                            @endif
                        </button>
                    @endforeach
                </div>
                <div class="px-3 py-2 rounded-xl bg-slate-50 border border-slate-200/80 text-[11px] font-bold text-slate-700" id="malaSelectedBranchSummary">
                    กำลังเลือก: ทุกสาขารวมกัน
                </div>
            </div>
        </section>

        {{-- ขั้นตอนที่ 2: เลือกช่วงวันที่ต้องการลบ --}}
        <section class="rounded-2xl bg-white border border-slate-200/90 shadow-xs overflow-hidden flex flex-col">
            <div class="px-4 py-3 sm:px-5 border-b border-slate-100 flex items-center gap-2.5 bg-slate-50/60">
                <span class="w-7 h-7 rounded-lg bg-slate-900 text-white font-black text-[11px] flex items-center justify-center shrink-0">02</span>
                <div class="min-w-0">
                    <h3 class="text-xs sm:text-[13px] font-extrabold text-slate-900 truncate">เลือกช่วงเวลาของข้อมูลที่จะลบ</h3>
                    <p class="text-[10.5px] text-slate-500 truncate">เลือกลบเฉพาะวันนี้ เลือกวันที่ต้องการ หรือลบทั้งหมดทุกวัน</p>
                </div>
            </div>

            <div class="p-4 sm:p-5 flex-1 flex items-center">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-2.5 w-full">
                    <button type="button" data-date-mode="TODAY" onclick="MalaResetHub.setDateMode('TODAY')"
                            class="mala-date-pill active p-3 rounded-xl border border-slate-900 bg-slate-50 ring-1 ring-slate-900/10 text-left transition cursor-pointer">
                        <div class="text-xs font-extrabold text-slate-900">ลบเฉพาะ "วันนี้"</div>
                        <div class="text-[10px] text-slate-500 mt-1 leading-snug">ลบเฉพาะรายการวันนี้ วันก่อนหน้าปลอดภัย</div>
                    </button>

                    <button type="button" data-date-mode="CUSTOM" onclick="MalaResetHub.setDateMode('CUSTOM')"
                            class="mala-date-pill p-3 rounded-xl border border-slate-200 bg-white hover:border-slate-400 text-left transition cursor-pointer">
                        <div class="text-xs font-extrabold text-slate-900">เลือกวันที่เอง</div>
                        <div class="mt-1.5">
                            <input type="date" id="malaResetCustomDate" value="{{ now()->toDateString() }}"
                                   onchange="MalaResetHub.setDateMode('CUSTOM')"
                                   class="w-full rounded-lg border border-slate-200 bg-slate-50 px-2 py-1 text-[11px] font-bold text-slate-800 focus:border-slate-900 focus:outline-none">
                        </div>
                    </button>

                    <button type="button" data-date-mode="ALL" onclick="MalaResetHub.setDateMode('ALL')"
                            class="mala-date-pill p-3 rounded-xl border border-slate-200 bg-white hover:border-slate-400 text-left transition cursor-pointer">
                        <div class="text-xs font-extrabold text-rose-600">ลบทั้งหมดทุกวัน</div>
                        <div class="text-[10px] text-slate-500 mt-1 leading-snug">ล้างข้อมูลสะสมทั้งหมดของสาขาที่เลือก</div>
                    </button>
                </div>
            </div>
        </section>
    </div>

    {{-- ขั้นตอนที่ 3: เลือกหมวดข้อมูลที่ต้องการรีเซ็ท --}}
    <section class="rounded-2xl bg-white border border-slate-200/90 shadow-xs overflow-hidden">
        <div class="px-4 py-3 sm:px-5 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-slate-50/60">
            <div class="flex items-center gap-2.5 min-w-0">
                <span class="w-7 h-7 rounded-lg bg-slate-900 text-white font-black text-[11px] flex items-center justify-center shrink-0">03</span>
                <div class="min-w-0">
                    <h3 class="text-xs sm:text-[13px] font-extrabold text-slate-900 truncate">กดปุ่มหมวดข้อมูลที่ต้องการลบ</h3>
                    <p class="text-[10.5px] text-slate-500 truncate">ตัวเลขในแต่ละการ์ดแสดงจำนวนรายการจริงของสาขาที่เลือกในขั้นตอนที่ 01</p>
                </div>
            </div>
            <button type="button" onclick="MalaResetHub.loadStats()"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white hover:bg-slate-100 text-slate-800 border border-slate-300 font-bold text-[11px] cursor-pointer self-end sm:self-center shrink-0 transition">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h5M20 20v-5h-5M5.64 18.36A9 9 0 0018.36 5.64L20 7M4 17l1.64 1.36"/></svg>
                <span>รีเฟรชยอดล่าสุด</span>
            </button>
        </div>

        <div class="p-4 sm:p-5">
            <div id="malaScopeCardsGrid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
                {{-- การ์ดหมวดหมู่จะถูกสร้างอัตโนมัติด้วย JS จาก /access/reset/stats --}}
            </div>
        </div>
    </section>

    {{-- ส่วนที่ 4: ถังสำรองฉุกเฉิน 30 วัน (กู้คืน หรือ ลบถาวร) --}}
    <section class="rounded-2xl bg-white border border-slate-200/90 shadow-xs overflow-hidden">
        <div class="px-4 py-3 sm:px-5 border-b border-slate-100 flex items-center gap-2.5 bg-slate-50/60">
            <div class="w-7 h-7 rounded-lg bg-white border border-slate-200 text-slate-900 flex items-center justify-center shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
            </div>
            <div class="min-w-0">
                <h3 class="text-xs sm:text-[13px] font-extrabold text-slate-900 truncate">ถังสำรองข้อมูล 30 วัน (กดกู้คืนได้ตลอดเวลา)</h3>
                <p class="text-[10.5px] text-slate-500 truncate">รายการที่ถูกรีเซ็ทจะถูกเก็บแยกไว้ที่นี่นาน 30 วัน ไม่ปะปนกับหน้าขายหน้าร้าน</p>
            </div>
        </div>

        <div class="p-4 sm:p-5">
            <div id="malaSnapshotsList" class="space-y-2.5">
                {{-- รายการถังสำรองจะถูกเติมด้วย JS --}}
            </div>
        </div>
    </section>
</div>

{{-- Modal ยืนยัน 2 ชั้น (ใช้ร่วมกันทั้ง รีเซ็ท / กู้คืน / ลบถาวร) --}}
<div id="malaResetConfirmModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/70 backdrop-blur-xs p-3">
    <div class="bg-white rounded-3xl max-w-md w-full overflow-hidden shadow-2xl border border-slate-200">
        <div class="px-5 py-3.5 bg-slate-900 text-white">
            <h4 id="malaModalTitle" class="text-sm sm:text-base font-extrabold">ยืนยันการทำรายการ</h4>
            <p id="malaModalSubtitle" class="text-[11px] text-slate-300 mt-0.5"></p>
        </div>

        <div class="p-4 sm:p-5 space-y-2.5">
            <div class="flex gap-1.5 p-1 rounded-xl bg-slate-100 border border-slate-200">
                <button type="button" id="malaModeCodeBtn" onclick="MalaResetHub.setConfirmMode('code')"
                        class="flex-1 py-1.5 rounded-lg font-bold text-xs bg-slate-900 text-white cursor-pointer transition">
                    พิมพ์คำว่า RESET
                </button>
                <button type="button" id="malaModePassBtn" onclick="MalaResetHub.setConfirmMode('password')"
                        class="flex-1 py-1.5 rounded-lg font-bold text-xs text-slate-600 hover:text-slate-900 cursor-pointer transition">
                    ใช้รหัสผ่าน Admin
                </button>
            </div>

            <input type="text" id="malaConfirmInput" placeholder="พิมพ์คำว่า RESET ที่นี่..."
                   class="w-full rounded-xl border border-slate-300 bg-slate-50 focus:bg-white px-3 py-2 text-xs font-extrabold text-center focus:border-slate-900 focus:outline-none">

            <input type="text" id="malaReasonInput" placeholder="หมายเหตุเพิ่มเติม (ไม่บังคับ)"
                   class="w-full rounded-xl border border-slate-200 bg-slate-50 focus:bg-white px-3 py-2 text-xs focus:border-slate-900 focus:outline-none">

            <div class="pt-2 flex items-center justify-end gap-2">
                <button type="button" onclick="MalaResetHub.closeModal()"
                        class="px-4 py-2 rounded-xl bg-white hover:bg-slate-50 border border-slate-300 text-slate-700 font-bold text-xs cursor-pointer">
                    ยกเลิก
                </button>
                <button type="button" id="malaModalSubmitBtn" onclick="MalaResetHub.submitModal()"
                        class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-extrabold text-xs shadow-xs cursor-pointer">
                    ยืนยันทำรายการ
                </button>
            </div>
        </div>
    </div>
</div>

<script>
window.MalaResetHub = {
    selectedBranches: 'ALL',
    dateMode: 'TODAY',
    confirmMode: 'code',
    pendingAction: null,

    init() {
        this.loadStats();
    },

    toggleBranch(branchId) {
        if (branchId === 'ALL') {
            this.selectedBranches = 'ALL';
        } else {
            if (this.selectedBranches === 'ALL') {
                this.selectedBranches = [branchId];
            } else {
                const idx = this.selectedBranches.indexOf(branchId);
                if (idx >= 0) {
                    this.selectedBranches.splice(idx, 1);
                } else {
                    this.selectedBranches.push(branchId);
                }
                if (this.selectedBranches.length === 0) {
                    this.selectedBranches = 'ALL';
                }
            }
        }
        this.renderBranchPills();
        this.loadStats();
    },

    renderBranchPills() {
        const pills = document.querySelectorAll('.mala-branch-pill');
        const names = [];
        pills.forEach(btn => {
            const bid = btn.getAttribute('data-branch-id');
            const isSelected = (this.selectedBranches === 'ALL' && bid === 'ALL')
                || (Array.isArray(this.selectedBranches) && this.selectedBranches.includes(Number(bid)));

            if (isSelected) {
                btn.className = 'mala-branch-pill active px-3 py-1.5 rounded-xl font-bold text-xs border border-slate-900 bg-slate-900 text-white shadow-2xs transition cursor-pointer';
                if (bid !== 'ALL') names.push(btn.getAttribute('data-branch-name'));
            } else {
                btn.className = 'mala-branch-pill px-3 py-1.5 rounded-xl font-bold text-xs border border-slate-200 bg-slate-50 text-slate-700 hover:border-slate-900 transition cursor-pointer';
            }
        });

        const summaryEl = document.getElementById('malaSelectedBranchSummary');
        if (summaryEl) {
            summaryEl.textContent = this.selectedBranches === 'ALL'
                ? 'กำลังเลือก: ทุกสาขารวมกัน'
                : 'กำลังเลือกเฉพาะสาขา: ' + names.join(', ');
        }
    },

    setDateMode(mode) {
        this.dateMode = mode;
        document.querySelectorAll('.mala-date-pill').forEach(btn => {
            const m = btn.getAttribute('data-date-mode');
            btn.className = (m === mode)
                ? 'mala-date-pill active p-3 rounded-xl border border-slate-900 bg-slate-50 ring-1 ring-slate-900/10 text-left transition cursor-pointer'
                : 'mala-date-pill p-3 rounded-xl border border-slate-200 bg-white hover:border-slate-400 text-left transition cursor-pointer';
        });
    },

    getDateFilterValue() {
        if (this.dateMode === 'TODAY') return 'TODAY';
        if (this.dateMode === 'CUSTOM') {
            return document.getElementById('malaResetCustomDate')?.value || 'TODAY';
        }
        return 'ALL';
    },

    async loadStats() {
        try {
            const params = new URLSearchParams();
            if (Array.isArray(this.selectedBranches) && this.selectedBranches.length > 0) {
                params.set('branch_ids', this.selectedBranches.join(','));
            } else {
                params.set('branch_id', 'ALL');
            }

            const res = await fetch(`{{ route('access.reset.stats') }}?` + params.toString(), {
                headers: { 'Accept': 'application/json' }
            });
            const data = await res.json();
            if (!data.success) return;

            this.renderScopeCards(data.stats || {});
            this.renderSnapshots(data.snapshots || []);
        } catch (err) {
            console.warn('MalaResetHub.loadStats error:', err);
        }
    },

    renderScopeCards(stats) {
        const grid = document.getElementById('malaScopeCardsGrid');
        if (!grid) return;

        grid.innerHTML = Object.values(stats).map(item => `
            <div class="rounded-2xl border border-slate-200 hover:border-slate-900 p-4 flex flex-col justify-between bg-slate-50/40 hover:bg-white shadow-2xs transition">
                <div>
                    <div class="flex items-center justify-between gap-2 mb-2">
                        <span class="px-2 py-0.5 rounded-full bg-white border border-slate-200 text-slate-700 font-bold text-[10px]">${item.badge}</span>
                        <span class="inline-flex items-center gap-1 text-[10px] font-bold text-slate-700 bg-white border border-slate-200 px-2 py-0.5 rounded-full">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                            วันนี้: ${Number(item.today_count || 0).toLocaleString()}
                        </span>
                    </div>
                    <h4 class="text-xs sm:text-[13px] font-extrabold text-slate-900">${item.label}</h4>
                    <p class="text-[10.5px] text-slate-500 mt-1 leading-snug">${item.description}</p>
                </div>
                <div class="mt-3 pt-2.5 border-t border-slate-200/70 flex items-center justify-between gap-2">
                    <div>
                        <div class="text-lg font-black text-slate-900 leading-tight tabular-nums">${Number(item.count || 0).toLocaleString()} <span class="text-[10px] font-bold text-slate-500">รายการ</span></div>
                        <div class="text-[10.5px] font-mono font-bold text-slate-500">฿${Number(item.total_amount || 0).toLocaleString(undefined, {minimumFractionDigits: 2})}</div>
                    </div>
                    <button type="button"
                            onclick="MalaResetHub.openResetModal('${item.key}', '${item.label}')"
                            class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl bg-white hover:bg-rose-600 text-rose-600 hover:text-white border border-rose-200 hover:border-rose-600 font-bold text-[11px] transition cursor-pointer shrink-0">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                        <span>ลบหมวดนี้</span>
                    </button>
                </div>
            </div>
        `).join('');
    },

    renderSnapshots(snapshots) {
        const container = document.getElementById('malaSnapshotsList');
        if (!container) return;

        if (!snapshots.length) {
            container.innerHTML = `<div class="p-6 text-center text-xs text-slate-400 font-bold rounded-2xl border border-dashed border-slate-200 bg-slate-50/50">ยังไม่มีประวัติการรีเซ็ทข้อมูลในถังสำรอง 30 วัน</div>`;
            return;
        }

        container.innerHTML = snapshots.map(s => `
            <div class="p-3.5 rounded-2xl border border-slate-200 bg-slate-50/60 flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="font-extrabold text-slate-900 text-xs sm:text-sm">${s.scope_label}</span>
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold border ${s.status === 'RESTORED' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-amber-50 text-amber-800 border-amber-200'}">
                            ${s.status === 'RESTORED' ? 'กู้คืนแล้ว' : `เหลือเวลากู้คืน ${s.days_left} วัน`}
                        </span>
                    </div>
                    <div class="text-[10.5px] text-slate-600 mt-1">
                        รหัส: <b class="font-mono">${s.batch_number}</b> • จำนวน <b>${Number(s.records_count).toLocaleString()} รายการ</b> (฿${Number(s.total_amount).toLocaleString()}) • ลบเมื่อ ${s.created_at_fmt}
                    </div>
                    <div class="text-[10px] text-slate-500 mt-0.5">${s.summary_notes || ''}</div>
                </div>
                <div class="flex items-center gap-1.5 shrink-0">
                    ${s.status !== 'RESTORED' ? `
                        <button type="button" onclick="MalaResetHub.openRestoreModal(${s.id}, '${s.scope_label}')"
                                class="px-3 py-1.5 rounded-xl bg-slate-900 hover:bg-black text-white font-bold text-[10.5px] cursor-pointer transition">
                            กู้คืนข้อมูลชุดนี้
                        </button>
                    ` : ''}
                    <button type="button" onclick="MalaResetHub.openPurgeModal(${s.id}, '${s.scope_label}')"
                            class="px-3 py-1.5 rounded-xl bg-white hover:bg-rose-50 text-rose-600 border border-slate-200 hover:border-rose-200 font-bold text-[10.5px] cursor-pointer transition">
                        ลบถาวร
                    </button>
                </div>
            </div>
        `).join('');
    },

    setConfirmMode(mode) {
        this.confirmMode = mode;
        const input = document.getElementById('malaConfirmInput');
        const codeBtn = document.getElementById('malaModeCodeBtn');
        const passBtn = document.getElementById('malaModePassBtn');
        if (mode === 'password') {
            input.type = 'password';
            input.placeholder = 'กรอกรหัสผ่าน Admin ที่นี่...';
            if (passBtn) passBtn.className = 'flex-1 py-1.5 rounded-lg font-bold text-xs bg-slate-900 text-white cursor-pointer transition';
            if (codeBtn) codeBtn.className = 'flex-1 py-1.5 rounded-lg font-bold text-xs text-slate-600 hover:text-slate-900 cursor-pointer transition';
        } else {
            input.type = 'text';
            input.placeholder = 'พิมพ์คำว่า RESET ที่นี่...';
            if (codeBtn) codeBtn.className = 'flex-1 py-1.5 rounded-lg font-bold text-xs bg-slate-900 text-white cursor-pointer transition';
            if (passBtn) passBtn.className = 'flex-1 py-1.5 rounded-lg font-bold text-xs text-slate-600 hover:text-slate-900 cursor-pointer transition';
        }
        input.value = '';
    },

    openResetModal(scopeKey, label) {
        this.pendingAction = { type: 'reset', scopeKey, label };
        document.getElementById('malaModalTitle').textContent = `ยืนยันการลบ: ${label}`;
        document.getElementById('malaModalSubtitle').textContent = 'ข้อมูลที่ลบจะถูกเก็บไว้ในถังสำรอง 30 วัน สามารถกดกู้คืนได้ตลอดเวลา';
        this.showModal();
    },

    openRestoreModal(snapshotId, label) {
        this.pendingAction = { type: 'restore', snapshotId, label };
        document.getElementById('malaModalTitle').textContent = `กู้คืนข้อมูล: ${label}`;
        document.getElementById('malaModalSubtitle').textContent = 'ข้อมูลทั้งหมดในชุดนี้จะถูกนำกลับเข้าสู่ระบบหน้าร้านทันที';
        this.showModal();
    },

    openRestoreAllModal() {
        this.pendingAction = { type: 'restore_all' };
        document.getElementById('malaModalTitle').textContent = 'กู้คืนข้อมูลทั้งหมดในถังสำรอง 30 วัน';
        document.getElementById('malaModalSubtitle').textContent = 'ระบบจะกู้คืนทุกรายการที่ยังไม่ได้กู้คืนกลับเข้าสู่หน้าร้านในคลิกเดียว';
        this.showModal();
    },

    openPurgeModal(snapshotId, label) {
        this.pendingAction = { type: 'purge', snapshotId, label };
        document.getElementById('malaModalTitle').textContent = `ลบถาวรจากถังสำรอง: ${label}`;
        document.getElementById('malaModalSubtitle').textContent = 'ลบเฉพาะไฟล์สำรองชุดนี้ออกจากถัง 30 วัน (ไม่กระทบข้อมูลที่ใช้งานอยู่หน้าร้าน)';
        this.showModal();
    },

    showModal() {
        this.setConfirmMode('code');
        const modal = document.getElementById('malaResetConfirmModal');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    },

    closeModal() {
        const modal = document.getElementById('malaResetConfirmModal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    },

    async submitModal() {
        if (!this.pendingAction) return;
        const confirmValue = document.getElementById('malaConfirmInput').value.trim();
        const reason = document.getElementById('malaReasonInput').value.trim();
        const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';

        let url = '';
        let method = 'POST';
        const body = {
            confirm_mode: this.confirmMode,
            confirm_value: confirmValue,
            reason: reason,
        };

        if (this.pendingAction.type === 'reset') {
            url = `{{ route('access.reset.execute') }}`;
            body.scope_key = this.pendingAction.scopeKey;
            body.date_filter = this.getDateFilterValue();
            if (Array.isArray(this.selectedBranches)) {
                body.branch_ids = this.selectedBranches;
            } else {
                body.branch_id = 'ALL';
            }
        } else if (this.pendingAction.type === 'restore') {
            url = `/access/reset/${this.pendingAction.snapshotId}/restore`;
        } else if (this.pendingAction.type === 'restore_all') {
            url = `{{ route('access.reset.restore-all') }}`;
        } else if (this.pendingAction.type === 'purge') {
            url = `/access/reset/${this.pendingAction.snapshotId}/purge`;
            method = 'DELETE';
        }

        const res = await fetch(url, {
            method,
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrf,
            },
            body: JSON.stringify(body),
        });

        const data = await res.json();
        if (!res.ok || !data.success) {
            alert(data.message || 'เกิดข้อผิดพลาด กรุณาตรวจสอบข้อมูลยืนยัน');
            return;
        }

        this.closeModal();
        alert(data.message);
        this.loadStats();
    }
};

document.addEventListener('DOMContentLoaded', () => MalaResetHub.init());
</script>
