@php
    $pp = $promptPaySettings ?? \App\Http\Controllers\PosController::getStorePromptPaySettings();
    $wh = $webhookConfig ?? \App\Http\Controllers\PaymentWebhookController::getWebhookConfig();
    $gm = $gmailConfig ?? \App\Services\GmailPushService::getPublicConfig();
    $historyCount = count($pp['history'] ?? []);
    $gmailFlashError = (string) request()->query('gmail_error', '');
    $gmailFlashOk = request()->boolean('gmail_ok', false);
@endphp

<div class="space-y-4 px-0.5 sm:px-2 pb-4">
    <!-- Header Card (Finance Style: Monochrome White / Black) -->
    <div class="rounded-2xl bg-white border border-slate-200/90 shadow-xs px-4 py-3.5 sm:px-5 sm:py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex items-start sm:items-center gap-3 min-w-0">
            <div class="w-10 h-10 rounded-xl bg-slate-900 text-white flex items-center justify-center shrink-0 shadow-xs">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 3h6v6H3V3zm12 0h6v6h-6V3zM3 15h6v6H3v-6zm12 0h2v2h-2v-2zm4 0h2v2h-2v-2zm-4 4h2v2h-2v-2zm4 0h2v2h-2v-2z" />
                </svg>
            </div>
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-sm sm:text-base font-extrabold text-slate-900 tracking-tight">จัดการแคชเชียร์ &amp; QR พร้อมเพย์</h2>
                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-slate-100 border border-slate-200 text-slate-700 text-[10px] font-bold">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                        ซิงค์ POS • สั่งออนไลน์
                    </span>
                </div>
                <p class="text-[11px] text-slate-500 mt-0.5">
                    จัดการภาพ QR พร้อมเพย์ ข้อมูลบัญชี คลัง QR สำรอง และระบบตรวจจับยอดโอนอัตโนมัติในหน้าเดียว
                </p>
            </div>
        </div>
        <a href="{{ route('pos.index') }}" target="_blank"
           class="inline-flex items-center justify-center gap-2 px-4 py-2 rounded-xl bg-slate-900 hover:bg-black text-white text-xs font-bold shadow-xs transition-all shrink-0 self-start sm:self-center">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="14" rx="2"/><path stroke-linecap="round" d="M8 21h8M12 18v3"/></svg>
            <span>เปิดหน้าแคชเชียร์ (POS)</span>
            <svg class="w-3.5 h-3.5 opacity-80" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
        </a>
    </div>

    <!-- KPI Summary Strip (Matching Finance Record Page: Black / Gray / White) -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
        <!-- KPI 1: Dark Hero Card -->
        <div class="rounded-2xl bg-gradient-to-br from-slate-950 via-slate-900 to-slate-800 text-white p-4 shadow-xs border border-slate-800 flex items-center justify-between gap-3">
            <div class="min-w-0">
                <div class="text-[11px] font-medium text-slate-300">QR พร้อมเพย์ที่ใช้งานอยู่</div>
                <div id="cashier-kpi-active-acc" class="text-sm sm:text-[15px] font-extrabold tracking-tight truncate mt-1 font-mono">{{ $pp['account_no'] ?: 'ยังไม่ระบุเลขบัญชี' }}</div>
                <div id="cashier-kpi-active-name" class="text-[10.5px] text-slate-400 truncate mt-0.5">{{ $pp['store_name'] ?? '' }}</div>
            </div>
            <div class="w-10 h-10 rounded-xl bg-white/10 border border-white/15 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
            </div>
        </div>

        <!-- KPI 2: White Card -->
        <div class="rounded-2xl bg-white border border-slate-200/90 p-4 shadow-xs flex items-center justify-between gap-3">
            <div class="min-w-0">
                <div class="text-[11px] font-semibold text-slate-500">คลังภาพ QR ที่บันทึก</div>
                <div class="flex items-baseline gap-1.5 mt-1">
                    <span id="cashier-kpi-history-count" class="text-2xl font-black text-slate-900 tabular-nums leading-none">{{ $historyCount }}</span>
                    <span class="text-xs font-semibold text-slate-500">รายการ</span>
                </div>
                <div class="text-[10.5px] text-slate-400 mt-1">สลับใช้งานได้ทันทีตลอดเวลา</div>
            </div>
            <div class="w-10 h-10 rounded-xl bg-slate-100 border border-slate-200 text-slate-800 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
            </div>
        </div>

        <!-- KPI 3: Soft Gray Card -->
        <div class="rounded-2xl bg-slate-50 border border-slate-200/90 p-4 shadow-xs flex items-center justify-between gap-3">
            <div class="min-w-0">
                <div class="text-[11px] font-semibold text-slate-500">บิลรอตรวจยอดโอนขณะนี้</div>
                <div class="flex items-baseline gap-1.5 mt-1">
                    <span id="cashier-kpi-pending-count" class="text-2xl font-black text-slate-900 tabular-nums leading-none">0</span>
                    <span class="text-xs font-semibold text-slate-500">บิล</span>
                </div>
                <div class="text-[10.5px] text-slate-400 mt-1">อัปเดตสถานะอัตโนมัติแบบเรียลไทม์</div>
            </div>
            <div class="w-10 h-10 rounded-xl bg-white border border-slate-200 text-slate-800 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" stroke-linejoin="round" d="M12 7v5l3 2"/></svg>
            </div>
        </div>
    </div>

    <!-- Main 2-Column Workspace -->
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-4 items-start">
        <!-- Left Column: Upload & Account Form -->
        <div class="xl:col-span-7 space-y-4">
            <!-- Card 1: Upload QR Image -->
            <section class="rounded-2xl bg-white border border-slate-200/90 shadow-xs overflow-hidden">
                <div class="px-4 py-3 sm:px-5 border-b border-slate-100 flex items-center justify-between gap-2 bg-slate-50/60">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <span class="w-7 h-7 rounded-lg bg-slate-900 text-white text-[11px] font-black flex items-center justify-center shrink-0">01</span>
                        <div class="min-w-0">
                            <h3 class="text-xs sm:text-[13px] font-extrabold text-slate-900 truncate">อัปโหลดภาพ QR พร้อมเพย์</h3>
                            <p class="text-[10.5px] text-slate-500 truncate">เก็บภาพต้นฉบับขึ้นฐานข้อมูลถาวรและถอดรหัส EMVCo อัตโนมัติ</p>
                        </div>
                    </div>
                    <span class="px-2.5 py-0.5 rounded-full bg-white border border-slate-200 text-slate-700 text-[10px] font-bold shrink-0">PNG / JPG</span>
                </div>
                <div class="p-4 sm:p-5 space-y-2.5">
                    <label class="group flex flex-col sm:flex-row items-center justify-center gap-3 p-4 rounded-2xl bg-slate-50 hover:bg-slate-100/80 border border-dashed border-slate-300 hover:border-slate-900 cursor-pointer transition-all">
                        <div class="w-11 h-11 rounded-xl bg-white border border-slate-200 group-hover:bg-slate-900 group-hover:border-slate-900 text-slate-700 group-hover:text-white flex items-center justify-center shrink-0 shadow-2xs transition-colors">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                            </svg>
                        </div>
                        <div class="text-center sm:text-left">
                            <div class="text-xs font-extrabold text-slate-900">คลิกเพื่อเลือกภาพ QR Code จากเครื่อง</div>
                            <div class="text-[11px] text-slate-500 mt-0.5">ระบบจะอ่านรหัสพร้อมเพย์และเก็บภาพเข้าคลังให้อัตโนมัติ แม้เปลี่ยน QR ใหม่ภาพเดิมก็ไม่หาย</div>
                        </div>
                        <input type="file" id="cashier-qr-file-input" accept="image/*" class="hidden" onchange="handleCashierQrUpload(this)">
                    </label>
                    <div id="cashier-qr-decode-status" class="text-[11px] font-bold hidden px-3 py-2 rounded-xl border"></div>
                </div>
            </section>

            <!-- Card 2: Store & Account Info Form -->
            <section class="rounded-2xl bg-white border border-slate-200/90 shadow-xs overflow-hidden">
                <div class="px-4 py-3 sm:px-5 border-b border-slate-100 flex items-center gap-2.5 bg-slate-50/60">
                    <span class="w-7 h-7 rounded-lg bg-slate-900 text-white text-[11px] font-black flex items-center justify-center shrink-0">02</span>
                    <div class="min-w-0">
                        <h3 class="text-xs sm:text-[13px] font-extrabold text-slate-900 truncate">ข้อมูลร้านค้า &amp; รายละเอียดบัญชี</h3>
                        <p class="text-[10.5px] text-slate-500 truncate">แก้ไขข้อความแสดงผลใต้ QR และข้อมูลบัญชีได้อิสระทุกช่อง</p>
                    </div>
                </div>

                <div class="p-4 sm:p-5 space-y-4">
                    <!-- Group: Store Identity -->
                    <div class="space-y-2.5">
                        <div class="flex items-center gap-1.5 text-[11px] font-bold text-slate-500 uppercase tracking-wide">
                            <svg class="w-3.5 h-3.5 text-slate-700" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10l1-5h16l1 5M5 10v9a1 1 0 001 1h12a1 1 0 001-1v-9M9 20v-5h6v5"/></svg>
                            <span>ข้อมูลร้านและป้ายกำกับ</span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label for="cashier-qr-label" class="block text-[11px] font-bold text-slate-700 mb-1">ชื่อเรียก QR นี้ (ในคลัง)</label>
                                <input type="text" id="cashier-qr-label" value="{{ $pp['account_no'] ?? '' }}"
                                       placeholder="เช่น กสิกรไทย สาขายะลา / บัญชีหลัก"
                                       class="w-full px-3 py-2 rounded-xl bg-slate-50/70 focus:bg-white border border-slate-200 focus:border-slate-900 text-xs text-slate-900 focus:outline-none transition-colors">
                            </div>
                            <div>
                                <label for="cashier-store-name" class="block text-[11px] font-bold text-slate-700 mb-1">ชื่อร้านที่แสดง</label>
                                <input type="text" id="cashier-store-name" value="{{ $pp['store_name'] ?? 'ร้านหม่าล่าสตรีท (Mala Street)' }}"
                                       placeholder="เช่น ร้านหม่าล่าสตรีท"
                                       class="w-full px-3 py-2 rounded-xl bg-slate-50/70 focus:bg-white border border-slate-200 focus:border-slate-900 text-xs text-slate-900 focus:outline-none transition-colors">
                            </div>
                            <div>
                                <label for="cashier-store-phone" class="block text-[11px] font-bold text-slate-700 mb-1">เบอร์โทรติดต่อร้าน</label>
                                <input type="text" id="cashier-store-phone" value="{{ $pp['store_phone'] ?? '089-123-4567' }}"
                                       placeholder="เช่น 089-123-4567"
                                       class="w-full px-3 py-2 rounded-xl bg-slate-50/70 focus:bg-white border border-slate-200 focus:border-slate-900 text-xs text-slate-900 focus:outline-none transition-colors">
                            </div>
                            <div>
                                <label for="cashier-receipt-note" class="block text-[11px] font-bold text-slate-700 mb-1">ข้อความหมายเหตุใต้ QR</label>
                                <input type="text" id="cashier-receipt-note" value="{{ $pp['receipt_note'] ?? '' }}"
                                       placeholder="สแกนได้ทุกแอปธนาคารไทย ยอดเงินจะขึ้นตรงอัตโนมัติ"
                                       class="w-full px-3 py-2 rounded-xl bg-slate-50/70 focus:bg-white border border-slate-200 focus:border-slate-900 text-xs text-slate-900 focus:outline-none transition-colors">
                            </div>
                        </div>
                    </div>

                    <!-- Group: Bank Account & Payload -->
                    <div class="pt-3.5 border-t border-slate-100 space-y-2.5">
                        <div class="flex items-center gap-1.5 text-[11px] font-bold text-slate-500 uppercase tracking-wide">
                            <svg class="w-3.5 h-3.5 text-slate-700" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="2" y="5" width="20" height="14" rx="2"/><path stroke-linecap="round" d="M2 10h20"/></svg>
                            <span>บัญชีรับเงิน &amp; รหัสพร้อมเพย์</span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label for="cashier-account-no" class="block text-[11px] font-bold text-slate-700 mb-1">เลขบัญชี / ธนาคารที่แสดง</label>
                                <input type="text" id="cashier-account-no" value="{{ $pp['account_no'] ?? '' }}"
                                       placeholder="เช่น 098-1-53225-2 (กสิกรไทย)"
                                       class="w-full px-3 py-2 rounded-xl bg-slate-50/70 focus:bg-white border border-slate-200 focus:border-slate-900 text-xs font-mono text-slate-900 focus:outline-none transition-colors">
                            </div>
                            <div>
                                <label for="cashier-account-name" class="block text-[11px] font-bold text-slate-700 mb-1">ชื่อบัญชีที่แสดง</label>
                                <input type="text" id="cashier-account-name" value="{{ $pp['account_name'] ?? '' }}"
                                       placeholder="เช่น มูนีบ สและแม"
                                       class="w-full px-3 py-2 rounded-xl bg-slate-50/70 focus:bg-white border border-slate-200 focus:border-slate-900 text-xs text-slate-900 focus:outline-none transition-colors">
                            </div>
                        </div>

                        <div>
                            <label for="cashier-qr-payload" class="block text-[11px] font-bold text-slate-700 mb-1">รหัส QR (EMVCo Payload) หรือเบอร์พร้อมเพย์</label>
                            <textarea id="cashier-qr-payload" rows="3" oninput="refreshCashierLiveQrPreview()"
                                      class="w-full px-3 py-2 rounded-xl bg-slate-50/70 focus:bg-white border border-slate-200 focus:border-slate-900 font-mono text-[10.5px] leading-relaxed text-slate-700 focus:outline-none transition-colors">{{ $pp['payload'] ?? '' }}</textarea>
                        </div>
                    </div>

                    <!-- Actions -->
                    <div class="pt-2 flex flex-wrap items-center gap-2 border-t border-slate-100">
                        <button type="button" id="btn-cashier-save-qr" onclick="saveCashierQrSettings()"
                                class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-black text-white text-xs font-extrabold shadow-xs cursor-pointer transition-all inline-flex items-center gap-1.5 disabled:opacity-50">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                            <span>บันทึก &amp; เก็บภาพ QR เข้าระบบ</span>
                        </button>
                        <button type="button" onclick="refreshCashierLiveQrPreview()"
                                class="px-4 py-2 rounded-xl bg-white hover:bg-slate-50 text-slate-800 border border-slate-300 text-xs font-bold cursor-pointer transition-all inline-flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h5M20 20v-5h-5M5.64 18.36A9 9 0 0018.36 5.64L20 7M4 17l1.64 1.36"/></svg>
                            <span>อัปเดตตัวอย่าง QR</span>
                        </button>
                    </div>
                </div>
            </section>
        </div>

        <!-- Right Column: Separate Clean Cards (Preview / Webhook / Pending Transfers) -->
        <div class="xl:col-span-5 space-y-4">
            <!-- Card 3: Live Locked-Amount QR Preview -->
            <section class="rounded-2xl bg-white border border-slate-200/90 shadow-xs overflow-hidden">
                <div class="px-4 py-3 sm:px-5 border-b border-slate-100 flex items-center justify-between gap-2 bg-slate-50/60">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div class="w-7 h-7 rounded-lg bg-white border border-slate-200 text-slate-900 flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                        </div>
                        <h3 class="text-xs sm:text-[13px] font-extrabold text-slate-900 truncate">ตัวอย่าง QR ล็อคยอดเงิน</h3>
                    </div>
                    <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-xl bg-white border border-slate-200 text-[11px] shrink-0">
                        <span class="text-slate-500 font-bold">ทดสอบ ฿</span>
                        <input type="number" id="cashier-preview-amount" value="35" min="1" step="0.01" oninput="refreshCashierLiveQrPreview()"
                               class="w-16 text-right font-mono font-extrabold text-slate-900 focus:outline-none bg-transparent">
                    </div>
                </div>

                <div class="p-4 sm:p-5 text-center space-y-3">
                    <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80 inline-flex flex-col items-center max-w-full">
                        <div class="bg-white p-2 rounded-2xl border border-slate-200 shadow-2xs">
                            <img id="cashier-live-qr-img" src="" alt="QR Preview" class="w-40 h-40 object-contain rounded-lg">
                        </div>
                        <div class="mt-2.5 text-xs font-extrabold text-slate-900" id="cashier-preview-store-name">{{ $pp['store_name'] }}</div>
                        <div class="text-[11px] font-mono font-bold text-slate-700 mt-0.5" id="cashier-preview-account-no">{{ $pp['account_no'] }}</div>
                        <div class="text-[10.5px] text-slate-500 mt-0.5" id="cashier-preview-account-name">ชื่อบัญชี: {{ $pp['account_name'] }}</div>
                    </div>

                    <div id="cashier-uploaded-thumb-wrap" class="{{ empty($pp['active_image']) ? 'hidden' : '' }} pt-3 border-t border-slate-100">
                        <div class="text-[10.5px] font-semibold text-slate-500 mb-1.5">ภาพต้นฉบับที่อัปโหลดไว้ในระบบ</div>
                        <img id="cashier-uploaded-thumb" src="{{ $pp['active_image'] ?? '' }}" alt="Uploaded QR" class="h-16 mx-auto rounded-xl border border-slate-200 object-contain bg-slate-50 p-1">
                    </div>
                </div>
            </section>

            <!-- Card 4: Auto-Confirm Payment Channels (Android MacroDroid + iPhone Gmail Push Pub/Sub) -->
            <section class="rounded-2xl bg-white border border-slate-200/90 shadow-xs overflow-hidden">
                <div class="px-4 py-3 sm:px-5 border-b border-slate-100 flex flex-col gap-2.5 bg-slate-50/60">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <div class="w-7 h-7 rounded-lg bg-white border border-slate-200 text-slate-900 flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                            </div>
                            <div class="min-w-0">
                                <h3 class="text-xs sm:text-[13px] font-extrabold text-slate-900 truncate">ยืนยันยอดโอนอัตโนมัติ (เรียลไทม์)</h3>
                                <p class="text-[10px] text-slate-500 truncate">รองรับทั้ง Android (MacroDroid) และ iPhone / Gmail Push (Pub/Sub)</p>
                            </div>
                        </div>
                        <button type="button" id="btn-wh-test-active" onclick="testCashierWebhook()"
                                class="px-3 py-1 rounded-xl bg-slate-900 hover:bg-black text-white text-[11px] font-bold cursor-pointer transition shrink-0 inline-flex items-center gap-1">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                            ทดสอบ
                        </button>
                    </div>

                    <!-- Channel Switcher -->
                    <div class="inline-flex p-1 rounded-xl bg-slate-100 border border-slate-200 gap-1 w-full">
                        <button type="button" id="wh-mode-btn-android" onclick="switchCashierWebhookMode('android')"
                                class="flex-1 py-1.5 px-2 rounded-lg text-[10.5px] font-extrabold transition cursor-pointer {{ ($gmailFlashOk || $gmailFlashError !== '') ? 'text-slate-600 hover:text-slate-900' : 'bg-slate-900 text-white shadow-2xs' }}">
                            Android (MacroDroid)
                        </button>
                        <button type="button" id="wh-mode-btn-gmail" onclick="switchCashierWebhookMode('gmail')"
                                class="flex-1 py-1.5 px-2 rounded-lg text-[10.5px] font-extrabold transition cursor-pointer inline-flex items-center justify-center gap-1.5 {{ ($gmailFlashOk || $gmailFlashError !== '') ? 'bg-slate-900 text-white shadow-2xs' : 'text-slate-600 hover:text-slate-900' }}">
                            <span>iPhone / Gmail Push</span>
                            <span id="cashier-gm-tab-dot" class="w-1.5 h-1.5 rounded-full {{ ($gm['status'] ?? '') === 'connected' ? 'bg-emerald-500' : 'bg-slate-300' }}"></span>
                        </button>
                    </div>
                </div>

                @if($gmailFlashOk)
                    <div class="mx-4 mt-3 px-3 py-2 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-[11px] font-bold">
                        เชื่อมต่อบัญชี Gmail Push สำเร็จแล้ว ระบบพร้อมตรวจยอดโอนอัตโนมัติแบบเรียลไทม์
                    </div>
                @elseif($gmailFlashError !== '')
                    <div class="mx-4 mt-3 px-3 py-2 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-[11px] font-bold">
                        {{ $gmailFlashError }}
                    </div>
                @endif

                <!-- Panel 1: Android (MacroDroid) -->
                <div id="wh-panel-android" class="p-4 sm:p-5 space-y-2.5 text-[11px] {{ ($gmailFlashOk || $gmailFlashError !== '') ? 'hidden' : '' }}">
                    <div>
                        <label for="cashier-wh-url" class="block text-[10.5px] font-bold text-slate-600 mb-1">Webhook URL</label>
                        <div class="flex items-center gap-1.5">
                            <input type="text" id="cashier-wh-url" readonly value="{{ $wh['webhook_url'] }}"
                                   class="flex-1 min-w-0 px-2.5 py-1.5 rounded-xl bg-slate-50 border border-slate-200 font-mono text-[10px] text-slate-700">
                            <button type="button" onclick="copyCashierText('cashier-wh-url')"
                                    class="px-2.5 py-1.5 rounded-xl bg-white hover:bg-slate-100 border border-slate-300 text-slate-800 font-bold text-[10px] cursor-pointer shrink-0 transition">คัดลอก</button>
                        </div>
                    </div>

                    <div>
                        <label for="cashier-wh-secret" class="block text-[10.5px] font-bold text-slate-600 mb-1">Secret Key</label>
                        <div class="flex items-center gap-1.5">
                            <input type="text" id="cashier-wh-secret" readonly value="{{ $wh['secret'] }}"
                                   class="flex-1 min-w-0 px-2.5 py-1.5 rounded-xl bg-slate-50 border border-slate-200 font-mono text-[10px] text-slate-700">
                            <button type="button" onclick="copyCashierText('cashier-wh-secret')"
                                    class="px-2.5 py-1.5 rounded-xl bg-white hover:bg-slate-100 border border-slate-300 text-slate-800 font-bold text-[10px] cursor-pointer shrink-0 transition">คัดลอก</button>
                        </div>
                    </div>

                    <div>
                        <label for="cashier-wh-macrodroid-body" class="block text-[10.5px] font-bold text-slate-600 mb-1">JSON Body (MacroDroid)</label>
                        <div class="flex items-center gap-1.5">
                            <input type="text" id="cashier-wh-macrodroid-body" readonly value='{"secret":"{{ $wh['secret'] }}","message":"[not_title] [notification]"}'
                                   class="flex-1 min-w-0 px-2.5 py-1.5 rounded-xl bg-slate-50 border border-slate-200 font-mono text-[10px] text-slate-700">
                            <button type="button" onclick="copyCashierText('cashier-wh-macrodroid-body')"
                                    class="px-2.5 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-[10px] cursor-pointer whitespace-nowrap shrink-0 transition">คัดลอกวางเลย</button>
                        </div>
                    </div>

                    <div id="cashier-wh-status" class="rounded-xl bg-slate-50 border border-slate-200/80 px-3 py-2 text-[10.5px] text-slate-700 font-medium leading-relaxed">
                        @if(!empty($wh['last_received_at']))
                            <span class="font-bold text-slate-900">ล่าสุด:</span> {{ $wh['last_received_at'] }} (฿{{ $wh['last_amount'] ?: '-' }})
                            @if(!empty($wh['last_matched_order_no'])) • จับคู่บิล {{ $wh['last_matched_order_no'] }} @endif
                            @if(!empty($wh['last_result']))
                                <span class="block font-bold mt-0.5 {{ str_contains($wh['last_result'], '✅') ? 'text-emerald-700' : 'text-amber-700' }}">{{ $wh['last_result'] }}</span>
                            @endif
                            @if(!empty($wh['last_message']))
                                <span class="block text-[10px] text-slate-500 truncate mt-0.5">ข้อความ: {{ $wh['last_message'] }}</span>
                            @endif
                        @else
                            <span class="inline-flex items-center gap-1.5 text-slate-600">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                พร้อมรับแจ้งเตือนจาก K PLUS / LINE / NEXT บนมือถือ Android
                            </span>
                        @endif
                    </div>
                </div>

                <!-- Panel 2: iPhone / Gmail Push -> Google Cloud Pub/Sub -> Laravel Webhook -->
                <div id="wh-panel-gmail" class="p-4 sm:p-5 space-y-3 text-[11px] {{ ($gmailFlashOk || $gmailFlashError !== '') ? '' : 'hidden' }}">
                    <div class="flex items-center justify-between gap-2 flex-wrap">
                        <span id="cashier-gm-status-pill"
                              class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-bold border {{ ($gm['status'] ?? '') === 'connected' ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-slate-100 border-slate-200 text-slate-700' }}">
                            <span class="w-1.5 h-1.5 rounded-full {{ ($gm['status'] ?? '') === 'connected' ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                            <span id="cashier-gm-status-pill-text">{{ $gm['status_label'] ?? 'ยังไม่ตั้งค่า Google Cloud' }}</span>
                        </span>
                        <label class="inline-flex items-center gap-1.5 text-[10.5px] font-bold text-slate-700 cursor-pointer select-none">
                            <input type="checkbox" id="cashier-gm-enabled" class="w-3.5 h-3.5 accent-slate-900 rounded" {{ !empty($gm['enabled']) ? 'checked' : '' }}>
                            <span>เปิดใช้งาน</span>
                        </label>
                    </div>

                    <div class="space-y-2 rounded-xl bg-slate-50 border border-slate-200/80 p-3">
                        <div>
                            <label for="cashier-gm-push-url" class="block text-[10px] font-bold text-slate-600 mb-1">Pub/Sub Push URL (วางใน Google Cloud Subscription)</label>
                            <div class="flex items-center gap-1.5">
                                <input type="text" id="cashier-gm-push-url" readonly value="{{ $gm['push_webhook_url'] ?? '' }}"
                                       class="flex-1 min-w-0 px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 font-mono text-[9.5px] text-slate-700">
                                <button type="button" onclick="copyCashierText('cashier-gm-push-url')"
                                        class="px-2.5 py-1.5 rounded-lg bg-white hover:bg-slate-100 border border-slate-300 text-slate-800 font-bold text-[10px] cursor-pointer shrink-0">คัดลอก</button>
                            </div>
                        </div>
                        <div>
                            <label for="cashier-gm-redirect-uri" class="block text-[10px] font-bold text-slate-600 mb-1">OAuth Redirect URI (วางใน Google OAuth Client)</label>
                            <div class="flex items-center gap-1.5">
                                <input type="text" id="cashier-gm-redirect-uri" readonly value="{{ $gm['oauth_redirect_uri'] ?? '' }}"
                                       class="flex-1 min-w-0 px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 font-mono text-[9.5px] text-slate-700">
                                <button type="button" onclick="copyCashierText('cashier-gm-redirect-uri')"
                                        class="px-2.5 py-1.5 rounded-lg bg-white hover:bg-slate-100 border border-slate-300 text-slate-800 font-bold text-[10px] cursor-pointer shrink-0">คัดลอก</button>
                            </div>
                        </div>
                    </div>

                    <div class="space-y-2">
                        <div>
                            <label for="cashier-gm-client-id" class="block text-[10.5px] font-bold text-slate-700 mb-0.5">Google Cloud Client ID</label>
                            <input type="text" id="cashier-gm-client-id" value="{{ $gm['client_id'] ?? '' }}"
                                   placeholder="123456789-xxxx.apps.googleusercontent.com"
                                   class="w-full px-2.5 py-1.5 rounded-xl bg-slate-50/70 focus:bg-white border border-slate-200 focus:border-slate-900 font-mono text-[10px] text-slate-900 focus:outline-none">
                        </div>
                        <div>
                            <label for="cashier-gm-client-secret" class="block text-[10.5px] font-bold text-slate-700 mb-0.5">
                                Google Cloud Client Secret
                                @if(!empty($gm['has_client_secret']))
                                    <span class="text-emerald-700 font-bold ml-1">(บันทึกแล้ว)</span>
                                @endif
                            </label>
                            <input type="password" id="cashier-gm-client-secret" value="" autocomplete="new-password"
                                   placeholder="{{ !empty($gm['has_client_secret']) ? 'เว้นว่างไว้หากไม่ต้องการเปลี่ยน Secret เดิม' : 'GOCSPX-...' }}"
                                   class="w-full px-2.5 py-1.5 rounded-xl bg-slate-50/70 focus:bg-white border border-slate-200 focus:border-slate-900 font-mono text-[10px] text-slate-900 focus:outline-none">
                        </div>
                        <div>
                            <label for="cashier-gm-topic" class="block text-[10.5px] font-bold text-slate-700 mb-0.5">Pub/Sub Topic Name</label>
                            <input type="text" id="cashier-gm-topic" value="{{ $gm['pubsub_topic'] ?? '' }}"
                                   placeholder="projects/your-project-id/topics/gmail-bank-push"
                                   class="w-full px-2.5 py-1.5 rounded-xl bg-slate-50/70 focus:bg-white border border-slate-200 focus:border-slate-900 font-mono text-[10px] text-slate-900 focus:outline-none">
                        </div>
                        <div>
                            <label for="cashier-gm-filter" class="block text-[10.5px] font-bold text-slate-700 mb-0.5">ตัวกรองอีเมลธนาคาร (คั่นด้วย ,)</label>
                            <input type="text" id="cashier-gm-filter" value="{{ $gm['sender_filter'] ?? '' }}"
                                   class="w-full px-2.5 py-1.5 rounded-xl bg-slate-50/70 focus:bg-white border border-slate-200 focus:border-slate-900 text-[10px] text-slate-800 focus:outline-none">
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-1.5 pt-1">
                        <button type="button" id="btn-gm-save" onclick="saveCashierGmailConfig()"
                                class="px-3 py-1.5 rounded-xl bg-slate-900 hover:bg-black text-white text-[10.5px] font-extrabold cursor-pointer transition">
                            บันทึกตั้งค่า
                        </button>
                        <button type="button" onclick="startCashierGmailOAuth()"
                                class="px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-[10.5px] font-extrabold cursor-pointer transition">
                            เชื่อมต่อ Gmail
                        </button>
                        <button type="button" onclick="renewCashierGmailWatch()"
                                class="px-2.5 py-1.5 rounded-xl bg-white hover:bg-slate-100 border border-slate-300 text-slate-800 text-[10.5px] font-bold cursor-pointer transition">
                            ต่ออายุ Watch
                        </button>
                        <button type="button" onclick="testCashierGmailPush()"
                                class="px-2.5 py-1.5 rounded-xl bg-white hover:bg-slate-100 border border-slate-300 text-slate-800 text-[10.5px] font-bold cursor-pointer transition">
                            ทดสอบอีเมล
                        </button>
                        <button type="button" onclick="disconnectCashierGmail()"
                                class="px-2.5 py-1.5 rounded-xl bg-white hover:bg-rose-50 border border-slate-200 hover:border-rose-200 text-rose-600 text-[10.5px] font-bold cursor-pointer transition">
                            ยกเลิกเชื่อมต่อ
                        </button>
                    </div>

                    <div id="cashier-gm-status" class="rounded-xl bg-slate-50 border border-slate-200/80 px-3 py-2 text-[10px] text-slate-700 space-y-0.5 leading-relaxed">
                        <div><span class="font-bold text-slate-900">บัญชี Gmail:</span> <span id="cashier-gm-email-text">{{ $gm['email'] ?: 'ยังไม่เชื่อมต่อ' }}</span></div>
                        <div><span class="font-bold text-slate-900">Watch หมดอายุ:</span> <span id="cashier-gm-watch-exp">{{ $gm['watch_expires_at'] ?: '-' }}</span> <span class="text-slate-400">(ระบบต่ออายุอัตโนมัติก่อนหมดอายุ)</span></div>
                        <div><span class="font-bold text-slate-900">Push ล่าสุด:</span> <span id="cashier-gm-last-push">{{ $gm['last_push_at'] ?: '-' }}</span></div>
                        <div id="cashier-gm-last-result" class="text-slate-600 font-medium">{{ $gm['last_result'] ?: 'พร้อมเชื่อม Gmail Push → Pub/Sub สำหรับร้านที่ใช้ iPhone (ฟรี, ความเร็ว ~1–3 วิ)' }}</div>
                    </div>

                    <details class="rounded-xl border border-slate-200 bg-white overflow-hidden">
                        <summary class="px-3 py-2 text-[10.5px] font-extrabold text-slate-800 cursor-pointer select-none hover:bg-slate-50">
                            คู่มือตั้งค่า Google Cloud (ฟรี • 5 ขั้นตอน)
                        </summary>
                        <ol class="px-4 pb-3 pt-1 list-decimal list-inside space-y-1 text-[10px] text-slate-600 leading-relaxed border-t border-slate-100">
                            <li>สร้างโปรเจกต์ฟรีที่ Google Cloud Console แล้วเปิดใช้ <b>Gmail API</b> และ <b>Cloud Pub/Sub API</b></li>
                            <li>สร้าง Pub/Sub Topic + Push Subscription โดยวาง <b>Pub/Sub Push URL</b> ด้านบน</li>
                            <li>ในแท็บ Permissions ของ Topic ให้สิทธิ์ <code class="px-1 bg-slate-100 rounded">gmail-api-push@system.gserviceaccount.com</code> เป็น <b>Pub/Sub Publisher</b></li>
                            <li>หน้า OAuth Consent Screen กด <b>Publish App → In production</b> (เพื่อให้ Refresh Token ไม่หมดอายุทุก 7 วัน)</li>
                            <li>สร้าง OAuth Client (Web application) ใส่ <b>OAuth Redirect URI</b> ด้านบน → กรอก Client ID/Secret/Topic → กด <b>บันทึกตั้งค่า</b> แล้วกด <b>เชื่อมต่อ Gmail</b></li>
                        </ol>
                    </details>
                </div>
            </section>

            <!-- Card 5: Pending Bank Transfers (Own Dedicated Card) -->
            <section id="cashier-pending-orders-wrap" class="rounded-2xl bg-white border border-slate-200/90 shadow-xs overflow-hidden">
                <div class="px-4 py-3 sm:px-5 border-b border-slate-100 flex items-center justify-between gap-2 bg-slate-50/60">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div class="w-7 h-7 rounded-lg bg-white border border-slate-200 text-slate-900 flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" stroke-linejoin="round" d="M12 7v5l3 2"/></svg>
                        </div>
                        <h3 class="text-xs sm:text-[13px] font-extrabold text-slate-900 truncate">บิลรอตรวจยอดโอนขณะนี้</h3>
                    </div>
                    <span id="cashier-pending-count" class="px-2.5 py-0.5 rounded-full bg-amber-50 border border-amber-200 text-amber-800 text-[10px] font-bold shrink-0">0 บิล</span>
                </div>
                <div class="p-4 sm:p-5">
                    <div id="cashier-pending-orders-list" class="space-y-2 text-[11px] text-slate-600">
                        <div class="text-center py-4 text-slate-400">กำลังซิงค์รายการรอโอน...</div>
                    </div>
                </div>
            </section>
        </div>
    </div>

    <!-- Bottom Card: Saved QR History Gallery -->
    <section class="rounded-2xl bg-white border border-slate-200/90 shadow-xs overflow-hidden">
        <div class="px-4 py-3.5 sm:px-5 border-b border-slate-100 flex items-center justify-between gap-2 bg-slate-50/60">
            <div class="flex items-center gap-2.5 min-w-0">
                <div class="w-8 h-8 rounded-xl bg-slate-900 text-white flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/></svg>
                </div>
                <div class="min-w-0">
                    <h3 class="text-xs sm:text-sm font-extrabold text-slate-900 truncate">คลังภาพ QR พร้อมเพย์ที่บันทึกไว้ทั้งหมด</h3>
                    <p class="text-[10.5px] text-slate-500 truncate">ทุกภาพและรหัส QR ที่เคยอัปโหลดจะถูกเก็บไว้ที่นี่ สามารถกดสลับกลับมาใช้งานหรือเจน QR ใหม่ได้ตลอดเวลา</p>
                </div>
            </div>
            <span id="cashier-history-count" class="px-2.5 py-1 rounded-full bg-white border border-slate-200 text-slate-800 text-[10.5px] font-bold shrink-0">
                {{ $historyCount }} รายการ
            </span>
        </div>

        <div class="p-4 sm:p-5">
            <div id="cashier-qr-history-grid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                <!-- Rendered by JS from CASHIER_QR_SETTINGS -->
            </div>
        </div>
    </section>
</div>
<script src="{{ asset('js/jsQR.js') }}"></script>
