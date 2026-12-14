@php
    $iStat = $integrationStatus ?? \App\Http\Controllers\OmnichannelController::getIntegrationStatusSummary();
    $oauthReturnTarget = $oauthReturnTo ?? 'kitchen';
    $oauthSuccessMsg = session('oauth_success');
    $oauthErrorMsg = session('oauth_error');
    $shouldAutoOpenModal = request()->boolean('open_integrations') || !empty($oauthSuccessMsg) || !empty($oauthErrorMsg);
    $isCompactModal = !empty($compactModal);

    // Compact (2-level smaller) tokens when opened from Omnichannel Inbox
    $mBackdropPad = $isCompactModal ? 'p-2 sm:p-3' : 'p-3 sm:p-5';
    $mShellCls = $isCompactModal ? 'bg-white rounded-xl max-w-4xl xl:max-w-5xl w-full shadow-2xl border border-slate-200 overflow-hidden my-auto' : 'bg-white rounded-2xl max-w-5xl xl:max-w-6xl w-full shadow-2xl border border-slate-200 overflow-hidden my-auto';
    $mHeaderCls = $isCompactModal ? 'px-4 py-2.5 bg-white border-b border-slate-200 flex items-center justify-between gap-3' : 'px-5 sm:px-6 py-4 bg-white border-b border-slate-200 flex items-center justify-between gap-4';
    $mHdrIconBox = $isCompactModal ? 'w-8 h-8 rounded-lg' : 'w-10 h-10 rounded-xl';
    $mHdrIconSvg = $isCompactModal ? 'w-4 h-4' : 'w-5 h-5';
    $mTitleCls = $isCompactModal ? 'text-xs sm:text-[13px] font-bold text-slate-900 tracking-tight' : 'text-base sm:text-[17px] font-bold text-slate-900 tracking-tight';
    $mSubCls = $isCompactModal ? 'text-[10px] font-normal text-slate-500 mt-0.5 truncate' : 'text-xs font-normal text-slate-500 mt-0.5 truncate';
    $mCloseCls = $isCompactModal ? 'w-6 h-6 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-600 flex items-center justify-center cursor-pointer shrink-0 transition' : 'w-8 h-8 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 flex items-center justify-center cursor-pointer shrink-0 transition';
    $mCloseSvg = $isCompactModal ? 'w-3.5 h-3.5' : 'w-4 h-4';
    $mFormCls = $isCompactModal ? 'p-3 sm:p-4 space-y-2.5 max-h-[82vh] overflow-y-auto text-[10px] bg-slate-50/70' : 'p-4 sm:p-6 space-y-4 max-h-[82vh] overflow-y-auto text-xs bg-slate-50/70';
    $mGridGap = $isCompactModal ? 'gap-2.5' : 'gap-4';
    $mCardCls = $isCompactModal ? 'bg-white rounded-xl border border-slate-200 p-3 sm:p-3.5 flex flex-col justify-between gap-2 shadow-2xs' : 'bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 flex flex-col justify-between gap-3.5 shadow-2xs';
    $mCardSpace = $isCompactModal ? 'space-y-2' : 'space-y-3.5';
    $mPlatBox = $isCompactModal ? 'w-8 h-8 rounded-xl' : 'w-11 h-11 rounded-2xl';
    $mPlatSvg = $isCompactModal ? 'w-4 h-4' : 'w-5.5 h-5.5';
    $mCardTitle = $isCompactModal ? 'text-xs font-bold text-slate-900 whitespace-nowrap' : 'text-[15px] font-bold text-slate-900 whitespace-nowrap';
    $mCardDesc = $isCompactModal ? 'text-[9.5px] font-normal text-slate-500 mt-0.5 leading-snug line-clamp-2' : 'text-[11.5px] font-normal text-slate-500 mt-1 leading-relaxed line-clamp-2';
    $mStatusPill = $isCompactModal ? 'px-2 py-0.5 rounded-full border text-[9px] whitespace-nowrap' : 'px-2.5 py-0.5 rounded-full border text-[10.5px] whitespace-nowrap';
    $mBtnPriCls = $isCompactModal ? 'px-2.5 py-1.5 rounded-lg text-[10px] font-semibold inline-flex items-center gap-1 transition cursor-pointer whitespace-nowrap shadow-2xs' : 'px-3.5 py-2 rounded-xl text-xs font-semibold inline-flex items-center gap-1.5 transition cursor-pointer whitespace-nowrap shadow-2xs';
    $mBtnSecCls = $isCompactModal ? 'px-2.5 py-1.5 rounded-lg text-[10px] font-semibold inline-flex items-center gap-1 transition cursor-pointer whitespace-nowrap' : 'px-3 py-2 rounded-xl text-xs font-semibold inline-flex items-center gap-1.5 transition cursor-pointer whitespace-nowrap';
    $mPillCls = $isCompactModal ? 'flex items-center justify-between gap-1.5 p-2 rounded-lg border text-left cursor-pointer transition' : 'flex items-center justify-between gap-2 p-2.5 rounded-xl border text-left cursor-pointer transition';
    $mPillAva = $isCompactModal ? 'w-6 h-6 rounded-full' : 'w-8 h-8 rounded-full';
    $mPillMark = $isCompactModal ? 'w-4 h-4 rounded-full' : 'w-5 h-5 rounded-full';
    $mInputCls = $isCompactModal ? 'w-full px-2 py-1 rounded-md bg-white border border-slate-200 font-mono text-[10px] font-normal' : 'w-full px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 font-mono text-xs font-normal';
    $mRoInputCls = $isCompactModal ? 'w-full px-2 py-1 rounded-md bg-white border border-slate-200 font-mono text-[9px] text-slate-800' : 'w-full px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 font-mono text-[10.5px] text-slate-800';
    $mLabelCls = $isCompactModal ? 'text-[9px] font-semibold text-slate-700 block mb-0.5' : 'text-[10.5px] font-semibold text-slate-700 block mb-1';
    $mSubBoxCls = $isCompactModal ? 'mt-2 space-y-1.5 bg-slate-50 p-2.5 rounded-lg border border-slate-200/80' : 'mt-2.5 space-y-2.5 bg-slate-50 p-3 rounded-xl border border-slate-200/80';
@endphp

<!-- MODAL: OMNICHANNEL OAUTH & WEBHOOK CONNECTION HUB (Wide Monochrome Layout) -->
<div id="integration-hub-modal"
     class="fixed inset-0 z-50 {{ $shouldAutoOpenModal ? 'flex' : 'hidden' }} items-center justify-center bg-slate-900/65 backdrop-blur-xs {{ $mBackdropPad }} overflow-y-auto"
     onclick="if(event.target === this) closeIntegrationHubModal()">
    <div class="{{ $mShellCls }}">

        <!-- Header (Clean Airy Header with Bright Accent Icon) -->
        <div class="{{ $mHeaderCls }}">
            <div class="flex items-center {{ $isCompactModal ? 'gap-2' : 'gap-3' }} min-w-0">
                <div class="{{ $mHdrIconBox }} bg-gradient-to-br from-[#0A66C2] to-[#4F46E5] text-white shadow-sm shadow-blue-500/20 flex items-center justify-center shrink-0">
                    <svg class="{{ $mHdrIconSvg }} stroke-current" fill="none" stroke-width="1.9" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1" />
                    </svg>
                </div>
                <div class="min-w-0">
                    <div class="flex items-center gap-1.5 flex-wrap">
                        <h3 class="{{ $mTitleCls }}">ตั้งค่าเชื่อมต่อแชทโซเชียลอัตโนมัติ</h3>
                        <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 border border-slate-200 {{ $isCompactModal ? 'text-[9px]' : 'text-[10.5px]' }} font-medium whitespace-nowrap">OAuth 1 คลิก</span>
                    </div>
                    <p class="{{ $mSubCls }}">
                        กดล็อกอินเพื่อเชื่อมเพจ Facebook, Instagram, TikTok เข้าสู่หน้าเว็บ หรือจัดการ Token & Webhook ของ LINE OA
                    </p>
                </div>
            </div>
            <button type="button" onclick="closeIntegrationHubModal()" aria-label="ปิดหน้าต่าง"
                    class="{{ $mCloseCls }}">
                <svg class="{{ $mCloseSvg }} stroke-current" fill="none" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <form onsubmit="saveIntegrationSettingsForm(event)" class="{{ $mFormCls }}">

            @if(!empty($oauthSuccessMsg))
                <div class="px-3 py-2 rounded-lg bg-slate-900 text-white {{ $isCompactModal ? 'text-[10px]' : 'text-xs' }} font-medium flex items-center gap-2">
                    <svg class="w-3.5 h-3.5 stroke-current shrink-0" fill="none" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                    <span>{{ $oauthSuccessMsg }}</span>
                </div>
            @endif
            @if(!empty($oauthErrorMsg))
                <div class="px-3 py-2 rounded-lg bg-rose-50 border border-rose-200 text-rose-900 {{ $isCompactModal ? 'text-[10px]' : 'text-xs' }} font-medium flex items-center gap-2">
                    <svg class="w-3.5 h-3.5 stroke-current shrink-0" fill="none" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
                    <span>{{ $oauthErrorMsg }}</span>
                </div>
            @endif
            <div id="oauth-modal-feedback" class="hidden px-3 py-2 rounded-lg {{ $isCompactModal ? 'text-[10px]' : 'text-xs' }} font-medium"></div>

            <!-- ======================================================================= -->
            <!-- ROW 1 (2-COLUMN BALANCED GRID): FACEBOOK (LEFT) + INSTAGRAM (RIGHT)     -->
            <!-- ======================================================================= -->
            @php
                $igStandaloneList = $iStat['ig_standalone_accounts'] ?? [];
                $igConnectedList = $iStat['ig_connected_ids'] ?? [];
                $hasStandaloneActive = count($igConnectedList) > 0 && count($igStandaloneList) > 0;
            @endphp
            <div class="grid grid-cols-1 lg:grid-cols-2 {{ $mGridGap }} items-stretch">

                <!-- 1A. FACEBOOK PAGE & LINKED IG -->
                <div class="{{ $mCardCls }}">
                    <div class="{{ $mCardSpace }}">
                        <!-- Header Row -->
                        <div class="flex items-start {{ $isCompactModal ? 'gap-2' : 'gap-3' }}">
                            <div class="{{ $mPlatBox }} bg-gradient-to-br from-[#1877F2] to-[#0B57D0] text-white shadow-sm shadow-blue-500/25 flex items-center justify-center shrink-0">
                                <svg class="{{ $mPlatSvg }} fill-current" viewBox="0 0 24 24"><path d="M12 2a10 10 0 00-1.56 19.88v-6.96H7.9v-2.9h2.54V9.8c0-2.5 1.49-3.89 3.78-3.89 1.1 0 2.24.2 2.24.2v2.46H15.2c-1.24 0-1.63.77-1.63 1.56v1.89h2.78l-.44 2.9h-2.34v6.96A10 10 0 0012 2z"/></svg>
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <h4 class="{{ $mCardTitle }}">Facebook Page</h4>
                                    <span id="meta-status-pill" class="{{ $mStatusPill }} {{ !empty($iStat['fb_configured']) ? 'bg-[#1877F2] text-white border-[#1877F2] font-semibold' : 'bg-slate-100 text-slate-500 border-slate-200 font-medium' }}">
                                        {{ !empty($iStat['fb_configured']) ? 'เชื่อมต่อแล้ว' : 'ยังไม่เชื่อมต่อ' }}
                                    </span>
                                    <span id="meta-webhook-pill" class="{{ !empty($iStat['meta_webhook_subscribed']) ? '' : 'hidden' }} {{ $mStatusPill }} bg-blue-50 text-[#1877F2] border-blue-200 font-semibold">
                                        Webhook ซิงค์อัตโนมัติ
                                    </span>
                                </div>
                                <p id="meta-connected-summary" class="{{ $mCardDesc }}">
                                    @if(!empty($iStat['fb_page_name']) || !empty($iStat['ig_username']))
                                        @if(!empty($iStat['fb_page_name']))
                                            กำลังเชื่อม: <strong class="font-semibold text-slate-800">{{ $iStat['fb_page_name'] }}</strong>
                                        @endif
                                        @if(!empty($iStat['ig_username']))
                                            <span class="ml-1.5 text-[#DD2A7B] font-semibold">· IG @{{ $iStat['ig_username'] }}</span>
                                        @endif
                                    @else
                                        กดล็อกอินครั้งเดียวเพื่อดึงเพจ Facebook, รูปโปรไฟล์เพจ และเปิดรับ Webhook อัตโนมัติ
                                    @endif
                                </p>
                            </div>
                        </div>

                        <!-- Dedicated Action Buttons Bar -->
                        <div class="flex items-center gap-1.5 flex-wrap {{ $isCompactModal ? 'pb-2' : 'pb-3' }} border-b border-slate-100">
                            <a href="{{ route('pos.omnichannel.oauth.meta.redirect', ['return_to' => $oauthReturnTarget, 'include_ig' => 1]) }}"
                               id="btn-oauth-connect-meta"
                               onclick="this.style.opacity='0.75'; this.querySelector('span').textContent='กำลังเชื่อมต่อไปยัง Meta...'"
                               class="{{ $mBtnPriCls }} bg-[#1877F2] hover:bg-[#1465D8] text-white">
                                <svg class="{{ $isCompactModal ? 'w-3 h-3' : 'w-3.5 h-3.5' }} fill-current shrink-0" viewBox="0 0 24 24"><path d="M12 2a10 10 0 00-1.56 19.88v-6.96H7.9v-2.9h2.54V9.8c0-2.5 1.49-3.89 3.78-3.89 1.1 0 2.24.2 2.24.2v2.46H15.2c-1.24 0-1.63.77-1.63 1.56v1.89h2.78l-.44 2.9h-2.34v6.96A10 10 0 0012 2z"/></svg>
                                <span>{{ !empty($iStat['fb_configured']) ? 'เชื่อมเพจใหม่ (OAuth)' : 'เชื่อมต่อด้วย Facebook / IG' }}</span>
                            </a>
                            <a href="{{ route('pos.omnichannel.oauth.meta.redirect', ['return_to' => $oauthReturnTarget, 'include_business' => 1, 'include_ig' => 1]) }}"
                               id="btn-oauth-connect-meta-business"
                               onclick="this.style.opacity='0.75'; this.querySelector('span').textContent='กำลังดึงพอร์ตโฟลิโอ...'"
                               class="{{ $mBtnSecCls }} bg-white hover:bg-slate-100 text-slate-800 border border-slate-300"
                               title="ดึงเพจที่อยู่ในพอร์ตโฟลิโอธุรกิจ (Business Portfolio)">
                                <svg class="{{ $isCompactModal ? 'w-3 h-3' : 'w-3.5 h-3.5' }} stroke-current shrink-0 text-[#1877F2]" fill="none" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 21h18M5 21V7l8-4v18m6 0V11l-6-4m-4 4h.01M9 14h.01M9 17h.01M15 14h.01M15 17h.01"/></svg>
                                <span>ดึงเพจพอร์ตโฟลิโอธุรกิจ</span>
                            </a>
                            <label class="inline-flex items-center gap-1 {{ $isCompactModal ? 'px-2 py-1.5 rounded-lg text-[9.5px]' : 'px-2.5 py-2 rounded-xl text-[11px]' }} bg-slate-50 border border-slate-200 font-medium text-slate-700 cursor-pointer select-none whitespace-nowrap">
                                <input type="checkbox" id="meta-include-ig-toggle" checked onchange="syncMetaOAuthIgHref()" class="rounded border-slate-300 text-[#1877F2] focus:ring-0">
                                <span>รวมสิทธิ์ IG ที่ผูกกับเพจ</span>
                            </label>
                            @if(!empty($iStat['fb_configured']) || !empty($iStat['ig_configured']))
                                <button type="button" onclick="syncMetaConversationsInModal(this)"
                                        class="{{ $mBtnSecCls }} bg-slate-100 hover:bg-slate-200 text-slate-800 border border-slate-200">
                                    <svg class="{{ $isCompactModal ? 'w-3 h-3' : 'w-3.5 h-3.5' }} stroke-current shrink-0 text-[#1877F2]" fill="none" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                    <span>ซิงค์แชทล่าสุด</span>
                                </button>
                                @if(!empty($iStat['fb_configured']))
                                    <button type="button" onclick="disconnectSocialOAuth('meta')"
                                            class="{{ $mBtnSecCls }} bg-white hover:bg-rose-50 text-slate-600 hover:text-rose-700 border border-slate-200 hover:border-rose-200 font-medium">
                                        ยกเลิกเชื่อมต่อ
                                    </button>
                                @endif
                            @endif
                        </div>

                        @if(!empty($iStat['meta_pages']) && count($iStat['meta_pages']) > 0)
                            @php $connectedPageIds = $iStat['fb_connected_page_ids'] ?? []; @endphp
                            <div class="space-y-2">
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1.5">
                                    <div class="flex items-center gap-1 flex-wrap">
                                        <span class="{{ $isCompactModal ? 'text-[10px]' : 'text-xs' }} font-bold text-slate-800">เพจในบัญชี ({{ count($iStat['meta_pages']) }})</span>
                                        <span class="{{ $isCompactModal ? 'text-[9.5px]' : 'text-[11px]' }} font-normal text-slate-500">· เลือกเปิดพร้อมกันได้หลายสาขา</span>
                                    </div>
                                    @if(count($iStat['meta_pages']) > 4)
                                        <div class="relative w-full sm:w-44">
                                            <svg class="w-3 h-3 text-slate-400 stroke-current absolute left-2 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path stroke-linecap="round" d="M20 20l-3.5-3.5"/></svg>
                                            <input type="text" id="meta-page-filter-input" oninput="filterMetaPagePills(this.value)"
                                                   placeholder="ค้นหาชื่อเพจ..."
                                                   class="w-full pl-6.5 pr-2 {{ $isCompactModal ? 'py-1 rounded-lg text-[10px]' : 'py-1.5 rounded-xl text-xs' }} bg-slate-50 border border-slate-200 font-normal text-slate-800 placeholder-slate-400 focus:bg-white focus:outline-none focus:border-[#1877F2]">
                                        </div>
                                    @endif
                                </div>

                                <!-- 2-Column Clean Page Grid for Balanced Card -->
                                <div id="meta-pages-pill-list" class="grid grid-cols-1 sm:grid-cols-2 {{ $isCompactModal ? 'gap-1.5 max-h-44' : 'gap-2 max-h-56' }} overflow-y-auto pr-1">
                                    @foreach($iStat['meta_pages'] as $mp)
                                        @php
                                            $isCurPage = in_array((string) ($mp['id'] ?? ''), $connectedPageIds, true) || (($iStat['fb_page_id'] ?? '') === ($mp['id'] ?? '') && empty($connectedPageIds));
                                            $pageAvatar = trim((string) ($mp['avatar'] ?? ''));
                                            $pageInitial = mb_substr(trim((string) ($mp['name'] ?? 'P')), 0, 1) ?: 'P';
                                            $subMeta = !empty($mp['ig_username'])
                                                ? '@' . $mp['ig_username']
                                                : (!empty($mp['portfolio']) ? $mp['portfolio'] : 'Facebook Page');
                                        @endphp
                                        <button type="button"
                                                data-page-id="{{ $mp['id'] }}"
                                                data-selected="{{ $isCurPage ? '1' : '0' }}"
                                                data-page-name="{{ mb_strtolower($mp['name'] . ' ' . ($mp['ig_username'] ?? '') . ' ' . ($mp['portfolio'] ?? ''), 'UTF-8') }}"
                                                onclick="toggleMetaOAuthPage('{{ $mp['id'] }}', this)"
                                                class="meta-page-pill {{ $mPillCls }} {{ $isCurPage ? 'bg-blue-50/70 border-[#1877F2] ring-1 ring-[#1877F2]/20' : 'bg-white border-slate-200 hover:bg-slate-50 hover:border-slate-300' }}">
                                            <div class="flex items-center gap-1.5 min-w-0">
                                                @if($pageAvatar !== '')
                                                    <img src="{{ $pageAvatar }}" alt="{{ $mp['name'] }}"
                                                         onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"
                                                         class="{{ $mPillAva }} object-cover border border-slate-200 shrink-0 bg-slate-100">
                                                    <span style="display:none" class="{{ $mPillAva }} bg-blue-100 text-[#1877F2] font-bold {{ $isCompactModal ? 'text-[10px]' : 'text-xs' }} items-center justify-center shrink-0">{{ $pageInitial }}</span>
                                                @else
                                                    <span class="{{ $mPillAva }} bg-blue-100 text-[#1877F2] font-bold {{ $isCompactModal ? 'text-[10px]' : 'text-xs' }} flex items-center justify-center shrink-0">{{ $pageInitial }}</span>
                                                @endif
                                                <div class="min-w-0 leading-tight">
                                                    <div class="{{ $isCompactModal ? 'text-[10px]' : 'text-xs' }} font-semibold text-slate-900 truncate">{{ $mp['name'] }}</div>
                                                    <div class="{{ $isCompactModal ? 'text-[9px]' : 'text-[10.5px]' }} font-normal text-slate-500 truncate mt-0.5">{{ $subMeta }}</div>
                                                </div>
                                            </div>
                                            <span class="meta-pill-mark {{ $mPillMark }} flex items-center justify-center shrink-0 transition {{ $isCurPage ? 'bg-[#1877F2] text-white' : 'bg-slate-100 text-slate-400 border border-slate-200' }}">
                                                @if($isCurPage)
                                                    <svg class="w-2.5 h-2.5 stroke-current" fill="none" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                                @else
                                                    <svg class="w-2.5 h-2.5 stroke-current" fill="none" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m-7-7h14"/></svg>
                                                @endif
                                            </span>
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>

                    <details class="mt-auto {{ $isCompactModal ? 'pt-2' : 'pt-2.5' }} border-t border-slate-100" {{ empty($iStat['meta_app_configured']) ? 'open' : '' }}>
                        <summary class="cursor-pointer {{ $isCompactModal ? 'text-[10px]' : 'text-xs' }} font-medium text-slate-600 hover:text-slate-900 select-none py-0.5 flex items-center justify-between gap-2">
                            <span>ตั้งค่า Meta App (App ID / Secret) & Webhook</span>
                            <span class="{{ $isCompactModal ? 'text-[9.5px]' : 'text-[11px]' }} font-normal text-slate-400 shrink-0">{{ !empty($iStat['meta_app_configured']) ? 'ตั้งค่าแล้ว · พร้อม OAuth' : 'กรอก 1 ครั้งก่อนล็อกอิน' }}</span>
                        </summary>
                        <div class="{{ $mSubBoxCls }}">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                <div>
                                    <label class="{{ $mLabelCls }}">Valid OAuth Redirect URI</label>
                                    <input type="text" readonly value="{{ $iStat['meta_redirect_uri'] }}" onclick="this.select()"
                                        class="{{ $mRoInputCls }}">
                                </div>
                                <div>
                                    <label class="{{ $mLabelCls }}">Meta Webhook Callback URL</label>
                                    <input type="text" readonly value="{{ $iStat['meta_webhook_url'] }}" onclick="this.select()"
                                        class="{{ $mRoInputCls }}">
                                </div>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                <div>
                                    <label class="{{ $mLabelCls }}">Meta App ID</label>
                                    <input type="text" id="cfg-meta-app-id" value="{{ $iStat['meta_app_id'] ?? '' }}" placeholder="เช่น 123456789012345"
                                        class="{{ $mInputCls }}">
                                </div>
                                <div>
                                    <label class="{{ $mLabelCls }}">Meta App Secret</label>
                                    <input type="password" id="cfg-meta-app-secret" placeholder="{{ !empty($iStat['meta_has_secret']) ? 'บันทึกไว้แล้ว (ใส่ใหม่เพื่อเปลี่ยน)' : 'วาง Meta App Secret' }}"
                                        class="{{ $mInputCls }}">
                                </div>
                                <div>
                                    <label class="{{ $mLabelCls }}">Meta Verify Token</label>
                                    <input type="text" id="cfg-meta-verify" value="{{ $iStat['meta_verify_token'] ?? '' }}"
                                        class="{{ $mInputCls }}">
                                </div>
                                <div>
                                    <label class="{{ $mLabelCls }}">Meta Login Config ID</label>
                                    <input type="text" id="cfg-meta-config-id" value="{{ $iStat['meta_config_id'] ?? '' }}" placeholder="ไม่บังคับ (รวม IG ใน OAuth)"
                                        class="{{ $mInputCls }}">
                                </div>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                <div>
                                    <label class="{{ $mLabelCls }}">Facebook Page Token (สำรอง)</label>
                                    <input type="password" id="cfg-fb-token" placeholder="ว่างไว้ได้ถ้าใช้ปุ่ม OAuth"
                                        class="{{ $mInputCls }}">
                                </div>
                                <div>
                                    <label class="{{ $mLabelCls }}">Instagram Token (สำรอง)</label>
                                    <input type="password" id="cfg-ig-token" placeholder="ว่างไว้ได้ถ้าใช้ร่วมกับเพจ"
                                        class="{{ $mInputCls }}">
                                </div>
                            </div>
                        </div>
                    </details>
                </div>

                <!-- 1B. INSTAGRAM BUSINESS (UNIFIED LOGIN / STANDALONE DIRECT) -->
                <div class="{{ $mCardCls }}">
                    <div class="{{ $mCardSpace }}">
                        <!-- Header Row -->
                        <div class="flex items-start {{ $isCompactModal ? 'gap-2' : 'gap-3' }}">
                            <div class="{{ $mPlatBox }} bg-gradient-to-tr from-[#F58529] via-[#DD2A7B] to-[#8134AF] text-white shadow-sm shadow-pink-500/25 flex items-center justify-center shrink-0">
                                <svg class="{{ $mPlatSvg }} stroke-current" fill="none" stroke-width="1.95" viewBox="0 0 24 24"><rect x="3.5" y="3.5" width="17" height="17" rx="5"/><circle cx="12" cy="12" r="3.75"/><circle cx="17.2" cy="6.8" r="0.9" fill="currentColor" stroke="none"/></svg>
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <h4 class="{{ $mCardTitle }}">Instagram Business</h4>
                                    <span id="ig-standalone-status-pill" class="{{ $mStatusPill }} {{ $hasStandaloneActive ? 'bg-gradient-to-r from-[#DD2A7B] to-[#8134AF] text-white border-transparent font-semibold' : 'bg-slate-100 text-slate-500 border-slate-200 font-medium' }}">
                                        {{ $hasStandaloneActive ? 'เชื่อมอยู่ ' . count($igConnectedList) . ' บัญชี' : 'ยังไม่เชื่อมแยก' }}
                                    </span>
                                </div>
                                <p class="{{ $mCardDesc }}">
                                    รองรับทั้ง Meta Unified Login (SUAT ไม่มีวันหมดอายุ) และ Instagram App แยกผู้ดูแลอิสระ
                                </p>
                            </div>
                        </div>

                        <!-- Dedicated Action Buttons Bar -->
                        <div class="flex items-center gap-1.5 flex-wrap {{ $isCompactModal ? 'pb-2' : 'pb-3' }} border-b border-slate-100">
                            <a href="{{ route('pos.omnichannel.oauth.meta.redirect', ['return_to' => $oauthReturnTarget, 'mode' => 'ig_unified']) }}"
                               id="btn-oauth-connect-ig-unified"
                               onclick="this.style.opacity='0.75'; this.querySelector('span').textContent='กำลังไปหน้า Unified Login...'"
                               class="{{ $mBtnPriCls }} bg-gradient-to-r from-[#F58529] via-[#DD2A7B] to-[#8134AF] hover:opacity-95 text-white">
                                <svg class="{{ $isCompactModal ? 'w-3 h-3' : 'w-3.5 h-3.5' }} stroke-current shrink-0" fill="none" stroke-width="2" viewBox="0 0 24 24"><rect x="3.5" y="3.5" width="17" height="17" rx="5"/><circle cx="12" cy="12" r="3.5"/></svg>
                                <span>เชื่อม IG (Unified Login)</span>
                            </a>
                            <a href="{{ route('pos.omnichannel.oauth.instagram.redirect', ['return_to' => $oauthReturnTarget]) }}"
                               id="btn-oauth-connect-ig-standalone"
                               onclick="this.style.opacity='0.75'; this.querySelector('span').textContent='กำลังไปหน้าล็อกอิน IG...'"
                               class="{{ $mBtnSecCls }} bg-white hover:bg-slate-100 text-slate-700 border border-slate-300 font-medium">
                                <svg class="{{ $isCompactModal ? 'w-3 h-3' : 'w-3.5 h-3.5' }} stroke-current shrink-0 text-[#DD2A7B]" fill="none" stroke-width="1.9" viewBox="0 0 24 24"><rect x="3.5" y="3.5" width="17" height="17" rx="5"/><circle cx="12" cy="12" r="3.5"/></svg>
                                <span>เชื่อมบัญชี IG แยก (Instagram Login)</span>
                            </a>
                            @if(count($igStandaloneList) > 0)
                                <button type="button" onclick="syncMetaConversationsInModal(this)"
                                        class="{{ $mBtnSecCls }} bg-slate-100 hover:bg-slate-200 text-slate-800 border border-slate-200">
                                    <svg class="{{ $isCompactModal ? 'w-3 h-3' : 'w-3.5 h-3.5' }} stroke-current shrink-0 text-[#DD2A7B]" fill="none" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                    <span>ซิงค์แชท IG</span>
                                </button>
                                <button type="button" onclick="disconnectSocialOAuth('instagram_standalone')"
                                        class="{{ $mBtnSecCls }} bg-white hover:bg-rose-50 text-slate-600 hover:text-rose-700 border border-slate-200 hover:border-rose-200 font-medium">
                                    ยกเลิก IG แยก
                                </button>
                            @endif
                        </div>

                        @if(count($igStandaloneList) > 0)
                            <div class="grid grid-cols-1 sm:grid-cols-2 {{ $isCompactModal ? 'gap-1.5 max-h-44' : 'gap-2 max-h-56' }} overflow-y-auto pr-1">
                                @foreach($igStandaloneList as $igAcc)
                                    @php
                                        $igAccId = (string) ($igAcc['id'] ?? '');
                                        $isIgOn = in_array($igAccId, $igConnectedList, true);
                                        $igInitial = mb_substr(ltrim((string) ($igAcc['username'] ?? 'IG'), '@'), 0, 1) ?: 'I';
                                        $igDays = $igAcc['expires_days_left'] ?? null;
                                        $isUnifiedAcc = (($igAcc['auth_mode'] ?? 'ig_direct') === 'meta_unified');
                                    @endphp
                                    <div class="ig-account-pill {{ $mPillCls }} {{ $isIgOn ? 'bg-pink-50/70 border-[#DD2A7B] ring-1 ring-[#DD2A7B]/20' : 'bg-white border-slate-200 hover:bg-slate-50' }}"
                                         data-ig-id="{{ $igAccId }}"
                                         data-selected="{{ $isIgOn ? '1' : '0' }}">
                                        <button type="button" onclick="toggleStandaloneIgAccount(this.closest('.ig-account-pill'))"
                                                class="flex items-center gap-1.5 min-w-0 flex-1 text-left cursor-pointer">
                                            @if(!empty($igAcc['avatar']))
                                                <img src="{{ $igAcc['avatar'] }}" alt="{{ $igAcc['username'] }}" referrerpolicy="no-referrer"
                                                     onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"
                                                     class="{{ $mPillAva }} object-cover border border-slate-200 shrink-0 bg-slate-100">
                                                <span style="display:none" class="{{ $mPillAva }} bg-pink-100 text-[#DD2A7B] font-bold {{ $isCompactModal ? 'text-[10px]' : 'text-xs' }} items-center justify-center shrink-0">{{ $igInitial }}</span>
                                            @else
                                                <span class="{{ $mPillAva }} bg-pink-100 text-[#DD2A7B] font-bold {{ $isCompactModal ? 'text-[10px]' : 'text-xs' }} flex items-center justify-center shrink-0">{{ $igInitial }}</span>
                                            @endif
                                            <div class="min-w-0 leading-tight">
                                                <div class="{{ $isCompactModal ? 'text-[10px]' : 'text-xs' }} font-semibold text-slate-900 truncate">{{ '@' . ltrim((string) ($igAcc['username'] ?? ''), '@') }}</div>
                                                <div class="{{ $isCompactModal ? 'text-[9px]' : 'text-[10.5px]' }} font-normal text-slate-500 truncate mt-0.5">
                                                    {{ $igAcc['name'] ?: 'Instagram' }}{{ $isUnifiedAcc ? ' · SUAT ไม่มีวันหมดอายุ' : ($igDays !== null ? " · เหลือ {$igDays} วัน" : '') }}
                                                </div>
                                            </div>
                                        </button>
                                        <div class="flex items-center gap-1 shrink-0">
                                            <button type="button" onclick="toggleStandaloneIgAccount(this.closest('.ig-account-pill'))"
                                                    title="เปิด/ปิดบัญชีนี้"
                                                    class="ig-pill-mark {{ $mPillMark }} flex items-center justify-center cursor-pointer transition {{ $isIgOn ? 'bg-[#DD2A7B] text-white' : 'bg-slate-100 text-slate-400 border border-slate-200' }}">
                                                @if($isIgOn)
                                                    <svg class="w-2.5 h-2.5 stroke-current" fill="none" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                                @else
                                                    <svg class="w-2.5 h-2.5 stroke-current" fill="none" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m-7-7h14"/></svg>
                                                @endif
                                            </button>
                                            <button type="button" onclick="disconnectSocialOAuth('instagram_standalone', '{{ $igAccId }}')"
                                                    title="ถอดบัญชีนี้ออก"
                                                    class="{{ $mPillMark }} text-slate-400 hover:text-rose-600 hover:bg-rose-50 flex items-center justify-center text-[10px] font-bold cursor-pointer">×</button>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="rounded-lg bg-gradient-to-br from-pink-50/80 via-purple-50/60 to-amber-50/70 border border-pink-100 {{ $isCompactModal ? 'p-2.5 text-[9.5px]' : 'p-3.5 text-[11.5px]' }} text-slate-600 space-y-1">
                                <div class="font-semibold text-slate-800">พร้อมเชื่อมบัญชี Instagram DM</div>
                                <p class="leading-relaxed">
                                    กดปุ่ม <strong class="font-semibold text-[#C13584]">เชื่อม IG (Unified Login)</strong> เพื่อเชื่อม Instagram ด้วย Config ID <span class="font-mono text-slate-800">{{ $iStat['ig_unified_config_id'] ?? '1882734516077603' }}</span> โดยไม่กระทบเพจ Facebook เดิมครับ
                                </p>
                            </div>
                        @endif
                    </div>

                    <details class="mt-auto {{ $isCompactModal ? 'pt-2' : 'pt-2.5' }} border-t border-slate-100">
                        <summary class="cursor-pointer {{ $isCompactModal ? 'text-[10px]' : 'text-xs' }} font-medium text-slate-600 hover:text-slate-900 select-none py-0.5 flex items-center justify-between gap-2">
                            <span>ตั้งค่า IG Unified Login & Instagram App (เชื่อมแยก)</span>
                            <span class="{{ $isCompactModal ? 'text-[9.5px]' : 'text-[11px]' }} font-normal text-slate-400 shrink-0">{{ !empty($iStat['ig_unified_config_id']) ? 'ID: ' . $iStat['ig_unified_config_id'] : (!empty($iStat['ig_app_configured']) ? 'ตั้งค่า App แล้ว' : 'พร้อมเชื่อม IG') }}</span>
                        </summary>
                        <div class="{{ $mSubBoxCls }}">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 pb-1.5 border-b border-slate-200/70">
                                <div>
                                    <label class="{{ $mLabelCls }}">IG Unified Login Config ID</label>
                                    <input type="text" id="cfg-ig-unified-config-id" value="{{ $iStat['ig_unified_config_id'] ?? '' }}" placeholder="เช่น 1882734516077603"
                                        class="{{ $mInputCls }}">
                                </div>
                                <div>
                                    <label class="{{ $mLabelCls }}">Unified OAuth Redirect URI</label>
                                    <input type="text" readonly value="{{ $iStat['meta_redirect_uri'] ?? '' }}" onclick="this.select()"
                                        class="{{ $mRoInputCls }}">
                                </div>
                            </div>
                            <div>
                                <label class="{{ $mLabelCls }}">Redirect URI (เฉพาะ Instagram App แยกเดิม)</label>
                                <input type="text" readonly value="{{ $iStat['ig_redirect_uri'] ?? '' }}" onclick="this.select()"
                                    class="{{ $mRoInputCls }}">
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                <div>
                                    <label class="{{ $mLabelCls }}">Instagram App ID</label>
                                    <input type="text" id="cfg-ig-app-id" value="{{ $iStat['ig_app_id'] ?? '' }}" placeholder="ดูในหน้า Instagram → API setup"
                                        class="{{ $mInputCls }}">
                                </div>
                                <div>
                                    <label class="{{ $mLabelCls }}">Instagram App Secret</label>
                                    <input type="password" id="cfg-ig-app-secret" placeholder="{{ !empty($iStat['ig_has_secret']) ? 'บันทึกไว้แล้ว (ใส่ใหม่เพื่อเปลี่ยน)' : 'วาง Instagram App Secret' }}"
                                        class="{{ $mInputCls }}">
                                </div>
                            </div>
                        </div>
                    </details>
                </div>
            </div>

            <!-- ======================================================================= -->
            <!-- ROW 2 (2-COLUMN BALANCED GRID): TIKTOK (LEFT) + LINE OA (RIGHT)         -->
            <!-- ======================================================================= -->
            <div class="grid grid-cols-1 lg:grid-cols-2 {{ $mGridGap }} items-stretch">

                <!-- 2A. TIKTOK BUSINESS DM -->
                <div class="{{ $mCardCls }}">
                    <div class="{{ $mCardSpace }}">
                        <div class="flex items-start justify-between gap-2">
                            <div class="flex items-start {{ $isCompactModal ? 'gap-2' : 'gap-3' }} min-w-0">
                                <div class="{{ $mPlatBox }} bg-[#111827] ring-1 ring-[#25F4EE]/50 shadow-sm shadow-rose-500/20 flex items-center justify-center shrink-0 relative overflow-hidden">
                                    <svg class="{{ $mPlatSvg }} shrink-0" viewBox="0 0 24 24" fill="none">
                                        <path d="M13.3 3.5v11.1a3.2 3.2 0 11-3.2-3.2c.32 0 .64.05.94.14V9.2a5.5 5.5 0 104.56 5.4V8.5c1.1.82 2.45 1.32 3.9 1.36V7.55a4.3 4.3 0 01-3.9-4.05H13.3z" fill="#25F4EE" transform="translate(-0.8,-0.5)"/>
                                        <path d="M13.3 3.5v11.1a3.2 3.2 0 11-3.2-3.2c.32 0 .64.05.94.14V9.2a5.5 5.5 0 104.56 5.4V8.5c1.1.82 2.45 1.32 3.9 1.36V7.55a4.3 4.3 0 01-3.9-4.05H13.3z" fill="#FE2C55" transform="translate(0.8,0.5)"/>
                                        <path d="M13.3 3.5v11.1a3.2 3.2 0 11-3.2-3.2c.32 0 .64.05.94.14V9.2a5.5 5.5 0 104.56 5.4V8.5c1.1.82 2.45 1.32 3.9 1.36V7.55a4.3 4.3 0 01-3.9-4.05H13.3z" fill="#FFFFFF"/>
                                    </svg>
                                </div>
                                <div class="min-w-0">
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <h4 class="{{ $mCardTitle }}">TikTok Business DM</h4>
                                        <span class="{{ $mStatusPill }} {{ !empty($iStat['tiktok_configured']) ? 'bg-[#FE2C55] text-white border-[#FE2C55] font-semibold' : 'bg-slate-100 text-slate-500 border-slate-200 font-medium' }}">
                                            {{ !empty($iStat['tiktok_configured']) ? 'เชื่อมต่อแล้ว' : 'ยังไม่เชื่อมต่อ' }}
                                        </span>
                                    </div>
                                    <p class="{{ $mCardDesc }}">
                                        @if(!empty($iStat['tiktok_display_name']))
                                            บัญชีที่เชื่อม: <strong class="font-semibold text-slate-800">{{ $iStat['tiktok_display_name'] }}</strong>
                                        @else
                                            ล็อกอินผ่าน TikTok OAuth เพื่อรับ-ตอบข้อความลูกค้าพร้อมต่ออายุ Token อัตโนมัติ
                                        @endif
                                    </p>
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center gap-1.5 flex-wrap">
                            <a href="{{ route('pos.omnichannel.oauth.tiktok.redirect', ['return_to' => $oauthReturnTarget]) }}"
                               id="btn-oauth-connect-tiktok"
                               class="{{ $mBtnPriCls }} bg-gradient-to-r from-[#FE2C55] to-[#E11D48] hover:opacity-95 text-white">
                                <svg class="{{ $isCompactModal ? 'w-3 h-3' : 'w-3.5 h-3.5' }} stroke-current shrink-0" fill="none" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14 4v11.5a3.5 3.5 0 11-3.5-3.5c.35 0 .7.05 1 .15V4h2.5c.7 2.4 2.3 3.9 4.5 4.3V11c-1.8-.1-3.4-.8-4.5-2"/></svg>
                                <span>เชื่อมต่อด้วย TikTok (OAuth)</span>
                            </a>
                            @if(!empty($iStat['tiktok_configured']))
                                <button type="button" onclick="disconnectSocialOAuth('tiktok')"
                                        class="{{ $mBtnSecCls }} bg-white hover:bg-rose-50 text-slate-600 hover:text-rose-700 border border-slate-200 hover:border-rose-200 font-medium">
                                    ยกเลิกเชื่อมต่อ
                                </button>
                            @endif
                        </div>

                        <div class="{{ $mSubBoxCls }}">
                            <div>
                                <label class="{{ $mLabelCls }}">TikTok OAuth Redirect URI (นำไปวางใน TikTok App)</label>
                                <input type="text" readonly value="{{ $iStat['tiktok_redirect_uri'] }}" onclick="this.select()"
                                    class="{{ $mRoInputCls }}">
                            </div>
                        </div>
                    </div>

                    <details class="mt-auto {{ $isCompactModal ? 'pt-2' : 'pt-2.5' }} border-t border-slate-100">
                        <summary class="cursor-pointer {{ $isCompactModal ? 'text-[10px]' : 'text-xs' }} font-medium text-slate-600 hover:text-slate-900 select-none py-0.5 flex items-center justify-between gap-2">
                            <span>ตั้งค่า TikTok App (Client Key / Secret) & Webhook</span>
                            <span class="{{ $isCompactModal ? 'text-[9.5px]' : 'text-[11px]' }} font-normal text-slate-400 shrink-0">{{ !empty($iStat['tiktok_app_configured']) ? 'ตั้งค่าแล้ว' : 'กรอก Key ก่อน OAuth' }}</span>
                        </summary>
                        <div class="{{ $mSubBoxCls }}">
                            <div>
                                <label class="{{ $mLabelCls }}">TikTok Business DM Webhook URL</label>
                                <input type="text" readonly value="{{ $iStat['tiktok_webhook_url'] }}" onclick="this.select()"
                                    class="{{ $mRoInputCls }}">
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                <div>
                                    <label class="{{ $mLabelCls }}">TikTok Client Key</label>
                                    <input type="text" id="cfg-tiktok-client-key" value="{{ $iStat['tiktok_client_key'] ?? '' }}" placeholder="วาง Client Key"
                                        class="{{ $mInputCls }}">
                                </div>
                                <div>
                                    <label class="{{ $mLabelCls }}">TikTok Client Secret</label>
                                    <input type="password" id="cfg-tiktok-client-secret" placeholder="วาง Client Secret"
                                        class="{{ $mInputCls }}">
                                </div>
                            </div>
                            <div>
                                <label class="{{ $mLabelCls }}">TikTok Token (กรอกเองสำรอง)</label>
                                <input type="password" id="cfg-tiktok-token" placeholder="ว่างไว้ได้ถ้าใช้ OAuth"
                                    class="{{ $mInputCls }}">
                            </div>
                        </div>
                    </details>
                </div>

                <!-- 2B. LINE OFFICIAL ACCOUNT (LINE OA) -->
                <div class="{{ $mCardCls }}">
                    <div class="{{ $mCardSpace }}">
                        <div class="flex items-start justify-between gap-2">
                            <div class="flex items-start {{ $isCompactModal ? 'gap-2' : 'gap-3' }} min-w-0">
                                <div class="{{ $mPlatBox }} bg-gradient-to-br from-[#06C755] to-[#00A344] text-white shadow-sm shadow-emerald-500/25 flex items-center justify-center shrink-0">
                                    <svg class="{{ $mPlatSvg }} stroke-current" fill="none" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 11.5c0 4.142-4.03 7.5-9 7.5a10.4 10.4 0 01-3.385-.556L4 20l1.19-3.168C4.434 15.656 4 14.132 4 12.5 4 8.358 8.03 5 13 5s8 3.358 8 6.5z"/><path stroke-linecap="round" stroke-linejoin="round" d="M9 11.5h.01M12 11.5h.01M15 11.5h.01"/></svg>
                                </div>
                                <div class="min-w-0">
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <h4 class="{{ $mCardTitle }}">LINE Official Account (LINE OA)</h4>
                                        <span class="{{ $mStatusPill }} {{ !empty($iStat['line_configured']) ? 'bg-[#06C755] text-white border-[#06C755] font-semibold' : 'bg-slate-100 text-slate-500 border-slate-200 font-medium' }}">
                                            {{ !empty($iStat['line_configured']) ? 'เชื่อมต่อแล้ว' : 'ยังไม่เชื่อมต่อ' }}
                                        </span>
                                    </div>
                                    <p class="{{ $mCardDesc }}">
                                        วาง Webhook URL ใน LINE Developers แล้วกรอก Channel ID + Secret เพื่อออก Token
                                    </p>
                                </div>
                            </div>
                            @if(!empty($iStat['line_configured']))
                                <button type="button" onclick="disconnectSocialOAuth('line')"
                                        class="{{ $isCompactModal ? 'px-2 py-1 rounded-lg text-[9.5px]' : 'px-2.5 py-1.5 rounded-xl text-[11px]' }} bg-white hover:bg-rose-50 text-slate-600 hover:text-rose-700 border border-slate-200 hover:border-rose-200 font-medium cursor-pointer shrink-0">
                                    ยกเลิก
                                </button>
                            @endif
                        </div>

                        <div class="{{ $mSubBoxCls }}">
                            <div>
                                <label class="{{ $mLabelCls }}">1) LINE OA Webhook URL (นำไปวางใน LINE Developers)</label>
                                <input type="text" readonly value="{{ $iStat['line_webhook_url'] }}" onclick="this.select()"
                                    class="{{ $mRoInputCls }}">
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                <div>
                                    <label class="{{ $mLabelCls }}">LINE Channel ID</label>
                                    <input type="text" id="cfg-line-channel-id" value="{{ $iStat['line_channel_id'] ?? '' }}" placeholder="เช่น 2001234567"
                                        class="{{ $mInputCls }}">
                                </div>
                                <div>
                                    <label class="{{ $mLabelCls }}">LINE Channel Secret</label>
                                    <input type="password" id="cfg-line-secret" placeholder="{{ !empty($iStat['line_has_secret']) ? 'บันทึกไว้แล้ว' : 'วาง Channel Secret' }}"
                                        class="{{ $mInputCls }}">
                                </div>
                            </div>
                            <div class="flex flex-col sm:flex-row sm:items-end gap-1.5">
                                <div class="flex-1 min-w-0">
                                    <label class="{{ $mLabelCls }}">หรือวาง LINE Channel Access Token โดยตรง</label>
                                    <input type="password" id="cfg-line-token" placeholder="{{ !empty($iStat['line_configured']) ? 'บันทึกไว้แล้ว (วางใหม่เพื่อเปลี่ยน)' : 'วาง Channel Access Token' }}"
                                        class="{{ $mInputCls }}">
                                </div>
                                <button type="button" onclick="issueLineTokenFromModal(this)"
                                        class="{{ $mBtnPriCls }} bg-[#06C755] hover:bg-[#05B34C] text-white justify-center shrink-0">
                                    <svg class="{{ $isCompactModal ? 'w-3 h-3' : 'w-3.5 h-3.5' }} stroke-current shrink-0" fill="none" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                                    <span>ออก LINE Token อัตโนมัติ</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 3. COLLAPSIBLE: DELIVERY ANDROID WEBHOOK -->
            <details class="bg-white {{ $isCompactModal ? 'rounded-xl px-3.5 py-2' : 'rounded-2xl px-4 sm:px-5 py-3' }} border border-slate-200 shadow-2xs">
                <summary class="cursor-pointer {{ $isCompactModal ? 'text-[10px]' : 'text-xs' }} font-semibold text-slate-700 select-none flex items-center gap-2">
                    <span class="{{ $isCompactModal ? 'w-5 h-5 rounded-md' : 'w-7 h-7 rounded-lg' }} bg-gradient-to-br from-[#00B14F] to-[#009140] text-white inline-flex items-center justify-center shrink-0">
                        <svg class="{{ $isCompactModal ? 'w-3 h-3' : 'w-4 h-4' }} stroke-current" fill="none" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 7h12l1 12H5L6 7z"/><path stroke-linecap="round" stroke-linejoin="round" d="M9 7V6a3 3 0 016 0v1"/></svg>
                    </span>
                    <span>Delivery Android Webhook (MacroDroid · GrabFood / ShopeeFood / LINE MAN)</span>
                </summary>
                <div class="mt-2 pt-2 border-t border-slate-100">
                    <label class="{{ $mLabelCls }}">Delivery Android Webhook URL (Secret: <span class="font-semibold text-slate-900">{{ $iStat['webhook_secret'] ?? '-' }}</span>)</label>
                    <input type="text" readonly value="{{ $iStat['delivery_webhook_url'] }}" onclick="this.select()"
                        class="w-full {{ $isCompactModal ? 'px-2 py-1 rounded-md text-[9.5px]' : 'px-3 py-1.5 rounded-lg text-[11px]' }} bg-slate-50 border border-slate-200 font-mono text-slate-800">
                </div>
            </details>

            <!-- Footer -->
            <div class="flex items-center justify-end gap-2 pt-1">
                <button type="button" onclick="closeIntegrationHubModal()" class="{{ $mBtnSecCls }} bg-white border border-slate-200 hover:bg-slate-100 text-slate-700 font-medium">ปิด</button>
                <button type="submit" id="btn-save-integration-cfg" class="{{ $mBtnPriCls }} bg-slate-900 hover:bg-slate-800 text-white">
                    <svg class="{{ $isCompactModal ? 'w-3 h-3' : 'w-3.5 h-3.5' }} stroke-current shrink-0" fill="none" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                    <span>บันทึกการตั้งค่า</span>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    const META_CHECK_SVG = '<svg class="w-2.5 h-2.5 stroke-current" fill="none" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>';
    const META_PLUS_SVG = '<svg class="w-2.5 h-2.5 stroke-current" fill="none" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m-7-7h14"/></svg>';
    const IS_COMPACT_MODAL = @json($isCompactModal);

    function openIntegrationHubModal() {
        const modal = document.getElementById('integration-hub-modal');
        if (modal) {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }
    }

    function closeIntegrationHubModal() {
        const modal = document.getElementById('integration-hub-modal');
        if (modal) {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
    }

    function showOAuthFeedback(msg, isError = false) {
        const box = document.getElementById('oauth-modal-feedback');
        if (!box) return;
        box.className = isError
            ? 'px-4 py-2.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-900 text-xs font-medium'
            : 'px-4 py-2.5 rounded-xl bg-slate-900 text-white text-xs font-medium';
        box.textContent = msg;
        box.classList.remove('hidden');
    }

    async function saveIntegrationSettingsForm(e) {
        e.preventDefault();
        const payload = {
            omnichannel_meta_verify_token: document.getElementById('cfg-meta-verify')?.value || '',
            omnichannel_meta_app_id: document.getElementById('cfg-meta-app-id')?.value?.trim() || '',
            omnichannel_meta_config_id: document.getElementById('cfg-meta-config-id')?.value?.trim() || '',
            omnichannel_ig_unified_config_id: document.getElementById('cfg-ig-unified-config-id')?.value?.trim() || '',
            omnichannel_ig_app_id: document.getElementById('cfg-ig-app-id')?.value?.trim() || '',
            omnichannel_tiktok_client_key: document.getElementById('cfg-tiktok-client-key')?.value?.trim() || '',
            omnichannel_line_channel_id: document.getElementById('cfg-line-channel-id')?.value?.trim() || '',
        };
        const secretMap = {
            'cfg-line-token': 'omnichannel_line_channel_token',
            'cfg-line-secret': 'omnichannel_line_channel_secret',
            'cfg-meta-app-secret': 'omnichannel_meta_app_secret',
            'cfg-ig-app-secret': 'omnichannel_ig_app_secret',
            'cfg-fb-token': 'omnichannel_fb_page_token',
            'cfg-ig-token': 'omnichannel_ig_access_token',
            'cfg-tiktok-client-secret': 'omnichannel_tiktok_client_secret',
            'cfg-tiktok-token': 'omnichannel_tiktok_access_token',
        };
        Object.entries(secretMap).forEach(([id, key]) => {
            const v = document.getElementById(id)?.value?.trim();
            if (v) payload[key] = v;
        });

        try {
            const res = await fetch("{{ route('pos.omnichannel.integrations.save') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    'Accept': 'application/json',
                },
                body: JSON.stringify(payload),
            });
            const data = await res.json();
            if (res.ok && data.success) {
                showOAuthFeedback(data.message || 'บันทึกการตั้งค่าเชื่อมต่อเรียบร้อยแล้ว');
            } else {
                showOAuthFeedback(data.message || 'บันทึกไม่สำเร็จ', true);
            }
        } catch (err) {
            showOAuthFeedback('เกิดข้อผิดพลาดในการเชื่อมต่อ', true);
        }
    }

    async function issueLineTokenFromModal(btn) {
        const channelId = document.getElementById('cfg-line-channel-id')?.value?.trim() || '';
        const channelSecret = document.getElementById('cfg-line-secret')?.value?.trim() || '';
        const spanEl = btn ? btn.querySelector('span') : null;
        if (btn) btn.disabled = true;
        if (spanEl) spanEl.textContent = 'กำลังขอ Token...';
        try {
            const res = await fetch("{{ route('pos.omnichannel.integrations.line_token') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    'Accept': 'application/json',
                },
                body: JSON.stringify({ channel_id: channelId, channel_secret: channelSecret }),
            });
            const data = await res.json();
            if (res.ok && data.success) {
                showOAuthFeedback(data.message || 'ออก LINE Token สำเร็จ');
                setTimeout(() => window.location.reload(), 900);
            } else {
                showOAuthFeedback(data.message || 'ออก LINE Token ไม่สำเร็จ', true);
            }
        } catch (err) {
            showOAuthFeedback('เกิดข้อผิดพลาดในการเชื่อมต่อ LINE API', true);
        } finally {
            if (btn) btn.disabled = false;
            if (spanEl) spanEl.textContent = 'ออก LINE Token อัตโนมัติ';
        }
    }

    function filterMetaPagePills(q) {
        const needle = (q || '').trim().toLowerCase();
        document.querySelectorAll('.meta-page-pill').forEach((btn) => {
            const hay = btn.dataset.pageName || '';
            const show = needle === '' || hay.includes(needle);
            btn.style.display = show ? 'flex' : 'none';
        });
    }

    let metaPageSyncSeq = 0;

    function applyMetaPillVisual(btn, selected) {
        btn.dataset.selected = selected ? '1' : '0';
        const mark = btn.querySelector('.meta-pill-mark');
        if (mark) {
            mark.innerHTML = selected ? META_CHECK_SVG : META_PLUS_SVG;
            mark.className = 'meta-pill-mark ' + (IS_COMPACT_MODAL ? 'w-4 h-4' : 'w-5 h-5') + ' rounded-full flex items-center justify-center shrink-0 transition ' +
                (selected ? 'bg-[#1877F2] text-white' : 'bg-slate-100 text-slate-400 border border-slate-200');
        }
        btn.className = 'meta-page-pill flex items-center justify-between ' +
            (IS_COMPACT_MODAL ? 'gap-1.5 p-2 rounded-lg border text-left cursor-pointer transition ' : 'gap-2 p-2.5 rounded-xl border text-left cursor-pointer transition ') +
            (selected ? 'bg-blue-50/70 border-[#1877F2] ring-1 ring-[#1877F2]/20' : 'bg-white border-slate-200 hover:bg-slate-50 hover:border-slate-300');
    }

    function updateMetaConnectedHeaderUI(status) {
        const pill = document.getElementById('meta-status-pill');
        const wh = document.getElementById('meta-webhook-pill');
        const summary = document.getElementById('meta-connected-summary');
        const fbOn = !!(status && status.fb_configured);

        if (pill) {
            pill.textContent = fbOn ? 'เชื่อมต่อแล้ว' : 'ยังไม่เชื่อมต่อ';
            pill.className = (IS_COMPACT_MODAL ? 'px-2 py-0.5 rounded-full border text-[9px] whitespace-nowrap ' : 'px-2.5 py-0.5 rounded-full border text-[10.5px] whitespace-nowrap ') +
                (fbOn ? 'bg-[#1877F2] text-white border-[#1877F2] font-semibold' : 'bg-slate-100 text-slate-500 border-slate-200 font-medium');
        }
        if (wh) {
            wh.classList.toggle('hidden', !(status && status.meta_webhook_subscribed));
        }
        if (summary) {
            if (status && (status.fb_page_name || status.ig_username)) {
                let html = '';
                if (status.fb_page_name) {
                    const esc = String(status.fb_page_name).replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[m]));
                    html += `กำลังเชื่อม: <strong class="font-semibold text-slate-800">${esc}</strong>`;
                }
                if (status.ig_username) {
                    const escIg = String(status.ig_username).replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[m]));
                    html += `<span class="ml-1.5 text-[#DD2A7B] font-semibold">· IG @${escIg}</span>`;
                }
                summary.innerHTML = html;
            } else {
                summary.textContent = 'กดล็อกอินครั้งเดียวเพื่อดึงเพจ Facebook, รูปโปรไฟล์เพจ และเปิดรับ Webhook อัตโนมัติ';
            }
        }
    }

    async function toggleMetaOAuthPage(pageId, btn) {
        if (btn) {
            const nextSel = btn.dataset.selected !== '1';
            applyMetaPillVisual(btn, nextSel);
        }

        const selectedIds = Array.from(document.querySelectorAll('.meta-page-pill[data-selected="1"]'))
            .map((el) => el.dataset.pageId)
            .filter(Boolean);

        const seq = ++metaPageSyncSeq;
        showOAuthFeedback(`กำลังบันทึกการเชื่อมต่อ ${selectedIds.length} เพจ...`);

        try {
            const res = await fetch("{{ route('pos.omnichannel.oauth.meta.toggle_page') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    'Accept': 'application/json',
                },
                body: JSON.stringify({ page_ids: selectedIds }),
            });
            const data = await res.json();
            if (seq !== metaPageSyncSeq) return;
            if (res.ok && data.success) {
                updateMetaConnectedHeaderUI(data.status || {});
                showOAuthFeedback(data.message || 'บันทึกเพจเรียบร้อยแล้ว');
            } else {
                showOAuthFeedback(data.message || 'อัปเดตเพจไม่สำเร็จ', true);
            }
        } catch (err) {
            if (seq === metaPageSyncSeq) {
                showOAuthFeedback('เกิดข้อผิดพลาดในการเชื่อมต่อเพจ', true);
            }
        }
    }

    async function syncMetaConversationsInModal(btn) {
        const spanEl = btn ? btn.querySelector('span') : null;
        const origText = spanEl ? spanEl.textContent : '';
        if (btn) btn.disabled = true;
        if (spanEl) spanEl.textContent = 'กำลังซิงค์...';
        try {
            const res = await fetch("{{ route('pos.omnichannel.oauth.meta.sync') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    'Accept': 'application/json',
                },
                body: JSON.stringify({}),
            });
            const data = await res.json();
            showOAuthFeedback(data.message || (res.ok ? 'ซิงค์เรียบร้อย' : 'ซิงค์ไม่สำเร็จ'), !(res.ok && data.success));
            if (res.ok && data.success && (data.sync?.conversations || 0) > 0 && window.location.pathname.includes('omnichannel-chat')) {
                if (typeof window.refreshOmnichannelLive === 'function') {
                    window.refreshOmnichannelLive(true);
                } else {
                    setTimeout(() => window.location.reload(), 1200);
                }
            }
        } catch (err) {
            showOAuthFeedback('เกิดข้อผิดพลาดในการซิงค์แชท', true);
        } finally {
            if (btn) btn.disabled = false;
            if (spanEl && origText) spanEl.textContent = origText;
        }
    }

    async function selectMetaOAuthPage(pageId) {
        try {
            const res = await fetch("{{ route('pos.omnichannel.oauth.meta.select_page') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    'Accept': 'application/json',
                },
                body: JSON.stringify({ page_id: pageId }),
            });
            const data = await res.json();
            if (res.ok && data.success) {
                const url = new URL(window.location.href);
                url.searchParams.set('open_integrations', '1');
                window.location.href = url.toString();
            } else {
                showOAuthFeedback(data.message || 'สลับเพจไม่สำเร็จ', true);
            }
        } catch (err) {
            showOAuthFeedback('เกิดข้อผิดพลาดในการสลับเพจ', true);
        }
    }

    function syncMetaOAuthIgHref() {
        const incIg = document.getElementById('meta-include-ig-toggle')?.checked ?? true;
        ['btn-oauth-connect-meta', 'btn-oauth-connect-meta-business'].forEach((id) => {
            const a = document.getElementById(id);
            if (!a) return;
            try {
                const u = new URL(a.href);
                if (incIg) u.searchParams.set('include_ig', '1');
                else u.searchParams.delete('include_ig');
                a.href = u.toString();
            } catch (e) {}
        });
    }

    let igAccountSyncSeq = 0;

    async function toggleStandaloneIgAccount(pillEl) {
        if (!pillEl) return;
        const nextSel = pillEl.dataset.selected !== '1';
        pillEl.dataset.selected = nextSel ? '1' : '0';
        const mark = pillEl.querySelector('.ig-pill-mark');
        if (mark) {
            mark.innerHTML = nextSel ? META_CHECK_SVG : META_PLUS_SVG;
            mark.className = 'ig-pill-mark ' + (IS_COMPACT_MODAL ? 'w-4 h-4' : 'w-5 h-5') + ' rounded-full flex items-center justify-center cursor-pointer transition ' +
                (nextSel ? 'bg-[#DD2A7B] text-white' : 'bg-slate-100 text-slate-400 border border-slate-200');
        }
        pillEl.className = 'ig-account-pill flex items-center justify-between ' +
            (IS_COMPACT_MODAL ? 'gap-1.5 p-2 rounded-lg border transition ' : 'gap-2 p-2.5 rounded-xl border transition ') +
            (nextSel ? 'bg-pink-50/70 border-[#DD2A7B] ring-1 ring-[#DD2A7B]/20' : 'bg-white border-slate-200 hover:bg-slate-50');

        const selectedIds = Array.from(document.querySelectorAll('.ig-account-pill[data-selected="1"]'))
            .map((el) => el.dataset.igId)
            .filter(Boolean);

        const seq = ++igAccountSyncSeq;
        showOAuthFeedback(`กำลังอัปเดตบัญชี Instagram (${selectedIds.length} บัญชี)...`);

        try {
            const res = await fetch("{{ route('pos.omnichannel.oauth.instagram.toggle_account') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    'Accept': 'application/json',
                },
                body: JSON.stringify({ account_ids: selectedIds }),
            });
            const data = await res.json();
            if (seq !== igAccountSyncSeq) return;
            if (res.ok && data.success) {
                updateMetaConnectedHeaderUI(data.status || {});
                const stPill = document.getElementById('ig-standalone-status-pill');
                if (stPill) {
                    stPill.textContent = selectedIds.length > 0 ? `เชื่อมอยู่ ${selectedIds.length} บัญชี` : 'ยังไม่เชื่อมแยก';
                    stPill.className = (IS_COMPACT_MODAL ? 'px-2 py-0.5 rounded-full border text-[9px] whitespace-nowrap ' : 'px-2.5 py-0.5 rounded-full border text-[10.5px] whitespace-nowrap ') +
                        (selectedIds.length > 0 ? 'bg-gradient-to-r from-[#DD2A7B] to-[#8134AF] text-white border-transparent font-semibold' : 'bg-slate-100 text-slate-500 border-slate-200 font-medium');
                }
                showOAuthFeedback(data.message || 'อัปเดตบัญชี IG สำเร็จ');
            } else {
                showOAuthFeedback(data.message || 'อัปเดตบัญชี IG ไม่สำเร็จ', true);
            }
        } catch (err) {
            if (seq === igAccountSyncSeq) showOAuthFeedback('เกิดข้อผิดพลาดในการเชื่อมต่อ Instagram', true);
        }
    }

    async function disconnectSocialOAuth(channel, accountId = null) {
        if (!confirm('ยืนยันยกเลิกการเชื่อมต่อช่องทางนี้ใช่ไหม?')) return;
        try {
            const bodyPayload = { channel };
            if (accountId) bodyPayload.account_id = accountId;
            const res = await fetch("{{ route('pos.omnichannel.oauth.disconnect') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    'Accept': 'application/json',
                },
                body: JSON.stringify(bodyPayload),
            });
            const data = await res.json();
            if (res.ok && data.success) {
                const url = new URL(window.location.href);
                url.searchParams.set('open_integrations', '1');
                window.location.href = url.toString();
            } else {
                showOAuthFeedback(data.message || 'ยกเลิกการเชื่อมต่อไม่สำเร็จ', true);
            }
        } catch (err) {
            showOAuthFeedback('เกิดข้อผิดพลาดในการเชื่อมต่อ', true);
        }
    }
</script>
