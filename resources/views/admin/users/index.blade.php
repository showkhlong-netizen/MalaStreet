@extends('layouts.app', ['title' => 'ผู้ใช้งาน & ระบบสะสมแต้ม - ' . ($storeCtx['name'] ?? 'ร้านหลัก')])

@section('content')
@php
    $pointVal = (float) ($loyaltyConfig['point_value_baht'] ?? 5);
    $totalPointsActive = $members->sum('points');
    $activeVoucherCount = $recentVouchers->where('status', 'active')->count();
    $page = $page ?? 'users';
    $isLoyaltyPage = $page === 'loyalty';
@endphp

<div class="min-h-screen bg-slate-50/90 py-5 px-4 sm:px-6 lg:px-8">
    <div class="max-w-7xl mx-auto space-y-5">

        <!-- Header Banner -->
        <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex items-center gap-3.5">
                <div class="w-12 h-12 rounded-2xl bg-slate-900 text-amber-400 flex items-center justify-center shrink-0 shadow-sm">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                    </svg>
                </div>
                <div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <h1 class="text-lg sm:text-xl font-black text-slate-900 tracking-tight">{{ $isLoyaltyPage ? 'ระบบสะสมแต้ม' : 'ผู้ใช้งาน' }}</h1>
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-900 border border-amber-200">
                            {{ $storeCtx['name'] ?? 'ร้านค้า' }}
                        </span>
                    </div>
                    <p class="text-xs text-slate-500 mt-0.5">
                        @if($isLoyaltyPage)
                            กำหนดมูลค่าแต้ม (เช่น 1 แต้ม = ฿{{ number_format($pointVal, 0) }}) ลิมิตการแลก สวิตช์โบนัสรีวิว และลงทะเบียนสมาชิกใหม่
                        @else
                            รายชื่อลูกค้า เบอร์โทร สถานะ IP ยอดซื้อ และแต้มคงเหลือของสมาชิกทุกคน
                        @endif
                    </p>
                </div>
            </div>

            <!-- Summary Metrics -->
            <div class="grid grid-cols-3 gap-2.5 shrink-0">
                <div class="px-3.5 py-2 rounded-2xl bg-slate-50 border border-slate-200/80 text-center">
                    <div class="text-[10.5px] font-semibold text-slate-500">สมาชิกทั้งหมด</div>
                    <div class="text-lg font-black text-slate-900 font-mono">{{ number_format($members->count()) }}</div>
                </div>
                <div class="px-3.5 py-2 rounded-2xl bg-amber-50 border border-amber-200/80 text-center">
                    <div class="text-[10.5px] font-semibold text-amber-800">แต้มพร้อมใช้รวม</div>
                    <div class="text-lg font-black text-amber-700 font-mono">{{ number_format($totalPointsActive) }}</div>
                </div>
                <div class="px-3.5 py-2 rounded-2xl bg-emerald-50 border border-emerald-200/80 text-center">
                    <div class="text-[10.5px] font-semibold text-emerald-800">คูปองรอใช้งาน</div>
                    <div class="text-lg font-black text-emerald-700 font-mono">{{ number_format($activeVoucherCount) }}</div>
                </div>
            </div>
        </div>

        <!-- Page Switcher -->
        <div class="flex items-center justify-between gap-3 flex-wrap">
            <div class="inline-flex p-1 rounded-2xl bg-white border border-slate-200/80 shadow-xs">
                <a href="{{ route('admin.users.index') }}"
                   class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-bold transition-all {{ !$isLoyaltyPage ? 'bg-slate-900 text-white shadow-sm' : 'text-slate-500 hover:text-slate-900' }}">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a4 4 0 00-5-3.87M9 20H4v-2a4 4 0 015-3.87m6-4.13a4 4 0 11-8 0 4 4 0 018 0zm6 2a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    ผู้ใช้งาน
                </a>
                <a href="{{ route('admin.users.loyalty') }}"
                   class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-bold transition-all {{ $isLoyaltyPage ? 'bg-slate-900 text-white shadow-sm' : 'text-slate-500 hover:text-slate-900' }}">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v13m0-13V6a2 2 0 112 2h-2zm0 0V5.5A2.5 2.5 0 109.5 8H12zm-7 4h14M5 12a2 2 0 110-4h14a2 2 0 110 4M5 12v7a2 2 0 002 2h10a2 2 0 002-2v-7"/></svg>
                    สะสมแต้ม
                </a>
            </div>
            @if($isLoyaltyPage)
                <button type="button" onclick="openRegisterMemberModal()"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-2xl bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold shadow-sm active:scale-[0.98] transition-all cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M18 9v6m3-3h-6M13 7a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/></svg>
                    ลงทะเบียนสมาชิกเพิ่ม
                </button>
            @endif
        </div>

        @if($errors->any())
            <div class="px-4 py-2.5 rounded-2xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-bold">{{ $errors->first() }}</div>
        @endif

        @if($isLoyaltyPage)
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">

            <!-- LEFT (5 Cols): Loyalty & Review Bonus Rules Form -->
            <div class="lg:col-span-5 bg-white rounded-3xl border border-slate-200/80 shadow-xs overflow-hidden">
                <div class="px-5 py-4 bg-slate-900 text-white flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <svg class="w-5 h-5 text-amber-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4" />
                        </svg>
                        <div>
                            <h2 class="text-sm font-black">ตั้งค่ากติกาแต้มสะสม & โบนัสรีวิว</h2>
                            <p class="text-[11px] text-slate-300">สะสมได้เรื่อยๆ ไม่จำกัดเพดาน • ยืดหยุ่นตามการตั้งค่าร้าน</p>
                        </div>
                    </div>
                </div>

                <form action="{{ route('admin.users.loyalty_settings') }}" method="POST" class="p-5 space-y-4">
                    @csrf

                    <!-- Toggle 1: Enable Loyalty Program -->
                    <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200 flex items-center justify-between gap-3">
                        <div>
                            <div class="text-xs font-extrabold text-slate-900">เปิดใช้งานระบบสะสม & แลกแต้ม</div>
                            <div class="text-[11px] text-slate-500">ลูกค้าจะสะสมแต้มจากทุกออร์เดอร์ และใช้แต้มแลกส่วนลดได้</div>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer shrink-0">
                            <input type="checkbox" name="points_enabled" value="1" class="sr-only peer"
                                   {{ !empty($loyaltyConfig['enabled']) ? 'checked' : '' }}>
                            <div class="w-11 h-6 bg-slate-300 rounded-full peer peer-checked:bg-emerald-500 after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:after:translate-x-full"></div>
                        </label>
                    </div>

                    <!-- Toggle 2: Enable Review Bonus Points -->
                    <div class="p-3.5 rounded-2xl bg-amber-50/60 border border-amber-200/80 flex items-center justify-between gap-3">
                        <div>
                            <div class="text-xs font-extrabold text-amber-950">สวิตช์เปิด-ปิดโบนัสแต้มเมื่อลูกค้าเขียนรีวิว</div>
                            <div class="text-[11px] text-amber-800/80">หากปิด ลูกค้ายังรีวิวได้ปกติแต่จะไม่ได้รับแต้มพิเศษ</div>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer shrink-0">
                            <input type="checkbox" name="review_bonus_enabled" value="1" class="sr-only peer"
                                   {{ !empty($loyaltyConfig['review_bonus_enabled']) ? 'checked' : '' }}>
                            <div class="w-11 h-6 bg-slate-300 rounded-full peer peer-checked:bg-amber-500 after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:after:translate-x-full"></div>
                        </label>
                    </div>

                    <!-- Rule Grid -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">มูลค่า 1 แต้ม = ส่วนลด (บาท)</label>
                            <input type="number" step="0.5" min="1" max="5000" name="point_value_baht"
                                   value="{{ old('point_value_baht', $loyaltyConfig['point_value_baht']) }}"
                                   class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white text-sm font-bold text-slate-900 focus:outline-none focus:border-amber-500">
                            <p class="text-[10px] text-slate-400 mt-1">ค่าเริ่มต้น: 1 แต้ม = ฿5</p>
                        </div>

                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">ขั้นต่ำในการใช้แลก (แต้ม)</label>
                            <input type="number" min="1" max="1000" name="min_points_to_redeem"
                                   value="{{ old('min_points_to_redeem', $loyaltyConfig['min_points_to_redeem']) }}"
                                   class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white text-sm font-bold text-slate-900 focus:outline-none focus:border-amber-500">
                            <p class="text-[10px] text-slate-400 mt-1">ค่าเริ่มต้น: 1 แต้มก็แลกได้เลย</p>
                        </div>

                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">จำกัดสูงสุดต่อครั้ง / Limit (แต้ม)</label>
                            <input type="number" min="0" max="10000" name="max_points_per_redeem"
                                   value="{{ old('max_points_per_redeem', $loyaltyConfig['max_points_per_redeem']) }}"
                                   class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white text-sm font-bold text-slate-900 focus:outline-none focus:border-amber-500">
                            <p class="text-[10px] text-slate-400 mt-1">ใส่ 0 = ไม่จำกัดลิมิตต่อครั้ง</p>
                        </div>

                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">แต้มที่ได้ต่อ 1 การสั่งซื้อ</label>
                            <input type="number" min="0" max="100" name="points_per_order"
                                   value="{{ old('points_per_order', $loyaltyConfig['points_per_order']) }}"
                                   class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white text-sm font-bold text-slate-900 focus:outline-none focus:border-amber-500">
                            <p class="text-[10px] text-slate-400 mt-1">สะสมได้ไม่จำกัดเพดาน</p>
                        </div>

                        <div class="sm:col-span-2">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">แต้มโบนัสต่อ 1 รีวิว (เมื่อเปิดสวิตช์รีวิว)</label>
                            <input type="number" min="0" max="100" name="review_bonus_points"
                                   value="{{ old('review_bonus_points', $loyaltyConfig['review_bonus_points']) }}"
                                   class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white text-sm font-bold text-slate-900 focus:outline-none focus:border-amber-500">
                        </div>
                    </div>

                    <button type="submit"
                            class="w-full py-2.5 px-4 rounded-2xl bg-slate-900 hover:bg-black text-white font-bold text-xs shadow-md active:scale-[0.99] transition-all cursor-pointer">
                        บันทึกการตั้งค่าผู้ใช้งาน & ระบบแต้ม
                    </button>
                </form>
            </div>

            <!-- RIGHT (7 Cols): Recent Vouchers -->
            <div class="lg:col-span-7 space-y-5">
                @include('admin.users.partials.vouchers')
            </div>
        </div>
        @else
            <div>
                <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                        <div>
                            <h2 class="text-sm font-black text-slate-900">รายชื่อผู้ใช้งาน & สมาชิกสะสมแต้ม</h2>
                            <p class="text-[11px] text-slate-500">แสดงชื่อลูกค้า เบอร์โทร สถานะ IP และแต้มสะสมแบบเรียลไทม์</p>
                        </div>
                        <input type="text" id="member-search-input" oninput="filterUserMembers()"
                               placeholder="ค้นหาชื่อ หรือ เบอร์โทร..."
                               class="px-3 py-1.5 rounded-xl border border-slate-200 text-xs bg-slate-50 focus:bg-white focus:outline-none focus:border-amber-500">
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-slate-50 text-slate-500 border-b border-slate-100">
                                <tr>
                                    <th class="py-2.5 px-4 font-bold">ชื่อผู้ใช้งาน / สมาชิก</th>
                                    <th class="py-2.5 px-3 font-bold">เบอร์โทร & IP</th>
                                    <th class="py-2.5 px-3 font-bold text-center">แต้มคงเหลือ</th>
                                    <th class="py-2.5 px-3 font-bold text-center">ยอดซื้อ</th>
                                    <th class="py-2.5 px-4 font-bold text-right">ปรับแต้ม</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse($members as $m)
                                    @php
                                        $cleanPhone = preg_replace('/[^0-9]/', '', (string) $m->customer_phone);
                                        $ipInfo = $ipProfilesByPhone[$cleanPhone] ?? null;
                                        $stats = $orderStatsByPhone[$cleanPhone] ?? ['count' => 0, 'total_spent' => 0];
                                        $worthBaht = (float) $m->points * $pointVal;
                                    @endphp
                                    <tr class="user-member-row hover:bg-slate-50/70 transition-colors"
                                        data-search="{{ mb_strtolower(($m->customer_name ?? '') . ' ' . $m->customer_phone, 'UTF-8') }}">
                                        <td class="py-3 px-4">
                                            <div class="font-bold text-slate-900">{{ $m->customer_name ?: 'สมาชิก' }}</div>
                                            <div class="text-[10.5px] text-slate-400">สะสมรวม {{ number_format($m->total_stamps) }} แต้ม • แลกแล้ว {{ number_format($m->free_skewers_redeemed) }} ครั้ง</div>
                                        </td>
                                        <td class="py-3 px-3">
                                            <div class="font-mono font-bold text-slate-800">{{ $m->customer_phone }}</div>
                                            @if($ipInfo)
                                                <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-200 text-[9.5px] font-bold mt-0.5">
                                                    IP: {{ $ipInfo['ip'] }} ✓
                                                </span>
                                            @else
                                                <span class="text-[9.5px] text-slate-400">บันทึกผ่านเบอร์สมาชิก</span>
                                            @endif
                                        </td>
                                        <td class="py-3 px-3 text-center">
                                            <span class="inline-flex items-center px-2.5 py-1 rounded-full bg-amber-100 text-amber-900 font-black font-mono">
                                                {{ number_format($m->points) }} แต้ม
                                            </span>
                                            <div class="text-[10px] text-emerald-700 font-bold mt-0.5">= ฿{{ number_format($worthBaht, 0) }}</div>
                                        </td>
                                        <td class="py-3 px-3 text-center text-[11px] text-slate-600">
                                            <div class="font-bold text-slate-900">{{ $stats['count'] }} บิล</div>
                                            <div class="text-[10px]">฿{{ number_format($stats['total_spent'], 0) }}</div>
                                        </td>
                                        <td class="py-3 px-4 text-right">
                                            <form action="{{ route('admin.users.adjust_points') }}" method="POST" class="inline-flex items-center gap-1">
                                                @csrf
                                                <input type="hidden" name="reward_id" value="{{ $m->id }}">
                                                <button type="submit" name="delta_points" value="-1"
                                                        class="w-6 h-6 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 font-black border border-rose-200 cursor-pointer"
                                                        title="ลด 1 แต้ม">−</button>
                                                <button type="submit" name="delta_points" value="1"
                                                        class="w-6 h-6 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 font-black border border-emerald-200 cursor-pointer"
                                                        title="เพิ่ม 1 แต้ม">+</button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="py-8 text-center text-slate-400 text-xs">
                                            ยังไม่มีรายชื่อผู้ใช้งานสะสมแต้มในร้านนี้
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>
        @endif
    </div>
</div>

@if($isLoyaltyPage)
<!-- Register Member Modal (same fields as mobile rewards page) -->
<div id="register-member-modal" class="{{ $errors->any() ? '' : 'hidden' }} fixed inset-0 z-[120] bg-slate-900/50 backdrop-blur-sm flex items-center justify-center p-4"
     onclick="if (event.target === this) closeRegisterMemberModal()">
    <div class="w-full max-w-md bg-white rounded-3xl shadow-2xl overflow-hidden">
        <div class="px-5 py-4 bg-slate-900 text-white flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                <svg class="w-5 h-5 text-amber-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M18 9v6m3-3h-6M13 7a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/></svg>
                <div>
                    <h3 class="text-sm font-black">ลงทะเบียนสมาชิกสะสมแต้ม</h3>
                    <p class="text-[11px] text-slate-300">กรอกชื่อและเบอร์โทร เหมือนหน้าสะสมแต้มบนมือถือ</p>
                </div>
            </div>
            <button type="button" onclick="closeRegisterMemberModal()" class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 flex items-center justify-center cursor-pointer">✕</button>
        </div>
        <form action="{{ route('admin.users.register_member') }}" method="POST" class="p-5 space-y-3.5">
            @csrf
            <div>
                <label class="block text-[11px] font-bold text-slate-700 mb-1">ชื่อสมาชิก <span class="text-rose-500">*</span></label>
                <input type="text" name="customer_name" required maxlength="100" placeholder="เช่น คุณบอส" value="{{ old('customer_name') }}"
                       class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-900 focus:bg-white focus:outline-none focus:border-amber-500">
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-700 mb-1">เบอร์โทรสมาชิก <span class="text-rose-500">*</span></label>
                <input type="tel" name="customer_phone" required maxlength="20" placeholder="08x-xxx-xxxx" value="{{ old('customer_phone') }}"
                       class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 text-sm font-mono text-slate-900 focus:bg-white focus:outline-none focus:border-amber-500">
                <p class="text-[10px] text-slate-400 mt-1">ใช้เบอร์นี้เช็คแต้มและสะสมแต้มทุกครั้งที่สั่ง</p>
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-700 mb-1">แต้มเริ่มต้น (ไม่บังคับ)</label>
                <input type="number" name="starting_points" min="0" max="10000" value="{{ old('starting_points', 0) }}"
                       class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 text-sm font-bold text-slate-900 focus:bg-white focus:outline-none focus:border-amber-500">
            </div>
            <div class="flex gap-2 pt-1">
                <button type="button" onclick="closeRegisterMemberModal()" class="flex-1 py-2.5 rounded-2xl border border-slate-200 text-slate-600 text-xs font-bold hover:bg-slate-50 cursor-pointer">ยกเลิก</button>
                <button type="submit" class="flex-1 py-2.5 rounded-2xl bg-slate-900 hover:bg-black text-white text-xs font-bold shadow-md active:scale-[0.99] cursor-pointer">ลงทะเบียนสมาชิก</button>
            </div>
        </form>
    </div>
</div>
@endif

<script>
    function openRegisterMemberModal() {
        document.getElementById('register-member-modal')?.classList.remove('hidden');
    }
    function closeRegisterMemberModal() {
        document.getElementById('register-member-modal')?.classList.add('hidden');
    }
    function filterUserMembers() {
        const q = (document.getElementById('member-search-input')?.value || '').trim().toLowerCase();
        document.querySelectorAll('.user-member-row').forEach((row) => {
            const hay = (row.getAttribute('data-search') || '').toLowerCase();
            row.classList.toggle('hidden', q !== '' && !hay.includes(q));
        });
    }
</script>
@endsection
