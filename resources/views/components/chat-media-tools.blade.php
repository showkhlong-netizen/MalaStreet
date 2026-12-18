<!-- Shared Chat Media Tools: Camera/Video Chooser, Compressed Video Recorder (<=25s ~650kbps), Gallery Video Compressor & Fullscreen Viewer + Download -->
<input type="file" id="cm-input-photo" accept="image/*" capture="environment" class="hidden">
<input type="file" id="cm-input-video-native" accept="video/*" capture="environment" class="hidden">
<input type="file" id="cm-input-gallery" accept="image/*,video/*" class="hidden">

<!-- 1. Compact Chooser Sheet (Photo / Record Video / Gallery) -->
<div id="cm-chooser-modal" class="hidden fixed inset-0 z-[90] bg-black/60 backdrop-blur-[1px] flex items-end sm:items-center justify-center p-3" onclick="if(event.target===this) ChatMedia.closeChooser()">
    <div class="bg-white w-full max-w-[330px] rounded-[24px] p-3.5 shadow-2xl space-y-2 text-xs">
        <div class="flex items-center justify-between px-1 pb-1.5 border-b border-slate-100">
            <div>
                <h4 class="text-sm font-extrabold text-slate-950">แนบรูปภาพ / วีดีโอ</h4>
                <p class="text-[10px] text-slate-500">บีบอัดอัตโนมัติให้ไฟล์เล็ก คมชัด ส่งไว</p>
            </div>
            <button type="button" onclick="ChatMedia.closeChooser()" class="w-7 h-7 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-600 flex items-center justify-center cursor-pointer">✕</button>
        </div>

        <button type="button" onclick="ChatMedia.pickPhotoCamera()"
                class="w-full px-3.5 py-2.5 rounded-2xl bg-slate-50 hover:bg-slate-100 border border-slate-200 flex items-center gap-3 text-left cursor-pointer">
            <div class="w-9 h-9 rounded-xl bg-slate-950 text-white flex items-center justify-center shrink-0">
                <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/><circle cx="12" cy="13" r="3"/></svg>
            </div>
            <div class="min-w-0">
                <div class="font-bold text-slate-950">ถ่ายรูป</div>
                <div class="text-[10px] text-slate-500">บีบอัดคมชัด ≤ 500 KB</div>
            </div>
        </button>

        <button type="button" onclick="ChatMedia.openVideoRecorder()"
                class="w-full px-3.5 py-2.5 rounded-2xl bg-slate-50 hover:bg-slate-100 border border-slate-200 flex items-center gap-3 text-left cursor-pointer">
            <div class="w-9 h-9 rounded-xl bg-slate-950 text-white flex items-center justify-center shrink-0">
                <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><rect x="2" y="6" width="14" height="12" rx="2"/><path stroke-linecap="round" stroke-linejoin="round" d="M22 8l-6 4 6 4V8z"/></svg>
            </div>
            <div class="min-w-0">
                <div class="font-bold text-slate-950">อัดวีดีโอ (บีบอัดในแอป)</div>
                <div class="text-[10px] text-slate-500">สูงสุด 25 วินาที • ไฟล์เล็กคมชัด</div>
            </div>
        </button>

        <button type="button" onclick="ChatMedia.pickFromGallery()"
                class="w-full px-3.5 py-2.5 rounded-2xl bg-slate-50 hover:bg-slate-100 border border-slate-200 flex items-center gap-3 text-left cursor-pointer">
            <div class="w-9 h-9 rounded-xl bg-white border border-slate-300 text-slate-900 flex items-center justify-center shrink-0">
                <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path stroke-linecap="round" stroke-linejoin="round" d="M21 15l-5-5L5 21"/></svg>
            </div>
            <div class="min-w-0">
                <div class="font-bold text-slate-950">เลือกรูป / คลิปจากเครื่อง</div>
                <div class="text-[10px] text-slate-500">รองรับภาพ &amp; วีดีโอ (ไม่เกิน 8 MB)</div>
            </div>
        </button>

        <button type="button" onclick="ChatMedia.closeChooser()" class="w-full py-2 rounded-xl border border-slate-200 text-slate-600 font-bold cursor-pointer">ยกเลิก</button>
    </div>
</div>

<!-- 2. In-App Smart Compressed Video Recorder Modal -->
<div id="cm-recorder-modal" class="hidden fixed inset-0 z-[95] bg-black flex flex-col justify-between">
    <div class="px-4 py-3 flex items-center justify-between text-white bg-black/70 z-10">
        <div class="flex items-center gap-2">
            <span id="cm-rec-dot" class="hidden w-2.5 h-2.5 rounded-full bg-rose-500 animate-pulse"></span>
            <span id="cm-rec-timer" class="text-xs font-mono font-bold">00:00 / 00:25</span>
        </div>
        <div class="flex items-center gap-2">
            <button type="button" id="cm-switch-cam-btn" onclick="ChatMedia.switchCamera()" class="px-2.5 py-1 rounded-full bg-white/15 hover:bg-white/25 text-[11px] font-bold cursor-pointer">สลับกล้อง</button>
            <button type="button" onclick="ChatMedia.closeRecorder()" class="w-8 h-8 rounded-full bg-white/15 hover:bg-white/25 text-white flex items-center justify-center cursor-pointer">✕</button>
        </div>
    </div>

    <div class="relative flex-1 flex items-center justify-center bg-black overflow-hidden">
        <video id="cm-rec-live-video" autoplay muted playsinline class="w-full h-full object-contain"></video>
        <video id="cm-rec-preview-video" controls playsinline class="hidden w-full h-full object-contain"></video>
        <div id="cm-rec-status" class="hidden absolute bottom-3 left-1/2 -translate-x-1/2 px-3 py-1 rounded-full bg-black/75 text-white text-[10.5px] font-bold"></div>
    </div>

    <div class="px-4 py-4 bg-black/85 flex items-center justify-center gap-3">
        <button type="button" id="cm-rec-start-btn" onclick="ChatMedia.startRecording()"
                class="px-5 py-2.5 rounded-full bg-rose-600 hover:bg-rose-500 text-white text-xs font-extrabold cursor-pointer flex items-center gap-2">
            <span class="w-2.5 h-2.5 rounded-full bg-white"></span>
            <span>เริ่มอัดวีดีโอ</span>
        </button>
        <button type="button" id="cm-rec-stop-btn" onclick="ChatMedia.stopRecording()"
                class="hidden px-5 py-2.5 rounded-full bg-white text-slate-950 text-xs font-extrabold cursor-pointer flex items-center gap-2">
            <span class="w-2.5 h-2.5 rounded-xs bg-rose-600"></span>
            <span>หยุดอัด</span>
        </button>
        <button type="button" id="cm-rec-retake-btn" onclick="ChatMedia.retakeVideo()"
                class="hidden px-4 py-2.5 rounded-full bg-white/15 hover:bg-white/25 text-white text-xs font-bold cursor-pointer">
            อัดใหม่
        </button>
        <button type="button" id="cm-rec-send-btn" onclick="ChatMedia.confirmRecordedVideo()"
                class="hidden px-5 py-2.5 rounded-full bg-emerald-500 hover:bg-emerald-400 text-slate-950 text-xs font-extrabold cursor-pointer">
            ส่งคลิปนี้
        </button>
    </div>
</div>

<!-- 3. Progress Toast Overlay during video compression / upload -->
<div id="cm-progress-pill" class="hidden fixed top-14 left-1/2 -translate-x-1/2 z-[98] px-3.5 py-1.5 rounded-full bg-slate-950/95 text-white text-[11px] font-bold shadow-xl border border-white/15"></div>

<!-- 4. Fullscreen Media Viewer Lightbox (Images & Videos + Save/Download Button) -->
<div id="cm-viewer-modal" class="hidden fixed inset-0 z-[99] bg-black/95 flex flex-col">
    <div class="px-4 py-3 flex items-center justify-between gap-2 text-white shrink-0">
        <span id="cm-viewer-label" class="text-xs font-bold text-slate-200">ดูรูปภาพ</span>
        <div class="flex items-center gap-2">
            <a id="cm-viewer-download" href="#" download
               class="px-3.5 py-1.5 rounded-full bg-white hover:bg-slate-200 text-slate-950 text-[11px] font-extrabold inline-flex items-center gap-1.5">
                <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M12 3v12" />
                    <path d="M7 10l5 5 5-5" />
                    <path d="M5 21h14" />
                </svg>
                <span id="cm-viewer-dl-text">บันทึกรูป</span>
            </a>
            <button type="button" onclick="ChatMedia.closeViewer()" class="w-8 h-8 rounded-full bg-white/15 hover:bg-white/25 text-white text-sm font-bold flex items-center justify-center cursor-pointer">✕</button>
        </div>
    </div>
    <div class="flex-1 flex items-center justify-center p-3 overflow-hidden" onclick="if(event.target===this) ChatMedia.closeViewer()">
        <img id="cm-viewer-img" src="" alt="รูปภาพขนาดเต็ม" class="hidden max-w-full max-h-full rounded-xl object-contain shadow-2xl">
        <video id="cm-viewer-video" controls playsinline class="hidden max-w-full max-h-full rounded-xl shadow-2xl bg-black"></video>
    </div>
</div>

<script>
window.ChatMedia = (function () {
    const MAX_IMAGE_BYTES = 490 * 1024;
    const MAX_VIDEO_BYTES = 8 * 1024 * 1024;
    const MAX_REC_SECONDS = 25;

    let _onMediaReady = null;
    let _stream = null;
    let _recorder = null;
    let _chunks = [];
    let _recBlob = null;
    let _recTimer = null;
    let _recSec = 0;
    let _facingMode = 'environment';
    let _inputsBound = false;

    function showProgress(msg) {
        const el = document.getElementById('cm-progress-pill');
        if (!el) return;
        if (!msg) {
            el.classList.add('hidden');
            el.textContent = '';
            return;
        }
        el.textContent = msg;
        el.classList.remove('hidden');
    }

    function isVideo(url, meta) {
        if (meta && meta.media_type === 'video') return true;
        return /\.(mp4|webm|mov|m4v|3gp|ogg)(\?|$)/i.test(String(url || ''));
    }

    function downloadHref(url) {
        const s = String(url || '');
        if (!s || s.startsWith('data:')) return s;
        return s + (s.includes('?') ? '&' : '?') + 'download=1';
    }

    function renderInline(url, meta, escFn, isDarkBubble = true) {
        if (!url) return '';
        const esc = escFn || (v => String(v ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;'));
        const safeUrl = esc(url);
        const borderCls = isDarkBubble ? 'border-white/20 bg-black/30' : 'border-slate-200 bg-slate-100';
        if (isVideo(url, meta)) {
            return `<div class="mt-2 relative rounded-xl overflow-hidden border ${borderCls} cursor-pointer group" onclick="ChatMedia.openViewer('${safeUrl}', 'video')">
                <video src="${safeUrl}#t=0.1" muted playsinline preload="metadata" class="w-full max-h-48 object-cover pointer-events-none"></video>
                <div class="absolute inset-0 bg-black/30 group-hover:bg-black/40 flex items-center justify-center transition">
                    <div class="w-11 h-11 rounded-full bg-white/90 text-slate-950 flex items-center justify-center shadow-lg">
                        <svg class="w-5 h-5 ml-0.5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg>
                    </div>
                </div>
                <span class="absolute top-2 left-2 px-2 py-0.5 rounded-full bg-black/75 text-white text-[9px] font-bold">คลิปวีดีโอ • แตะเพื่อดู/บันทึก</span>
            </div>`;
        }
        return `<div class="mt-2 relative rounded-xl overflow-hidden border ${borderCls} cursor-pointer group" onclick="ChatMedia.openViewer('${safeUrl}', 'image')">
            <img src="${safeUrl}" alt="รูปภาพแนบ" class="w-full max-h-48 object-cover">
            <span class="absolute bottom-1.5 right-1.5 px-2 py-0.5 rounded-full bg-black/65 text-white text-[8.5px] font-semibold opacity-90">แตะดู / บันทึก</span>
        </div>`;
    }

    function openViewer(url, typeOverride = null) {
        const modal = document.getElementById('cm-viewer-modal');
        const img = document.getElementById('cm-viewer-img');
        const vid = document.getElementById('cm-viewer-video');
        const label = document.getElementById('cm-viewer-label');
        const dl = document.getElementById('cm-viewer-download');
        const dlText = document.getElementById('cm-viewer-dl-text');
        if (!modal || !url) return;

        const vidMode = typeOverride === 'video' || (typeOverride !== 'image' && isVideo(url));
        const dlUrl = downloadHref(url);
        const fname = String(url).split('?')[0].split('/').pop() || (vidMode ? 'video.mp4' : 'image.jpg');

        if (dl) {
            dl.href = dlUrl;
            dl.setAttribute('download', fname);
        }
        if (dlText) dlText.textContent = vidMode ? 'บันทึกคลิป' : 'บันทึกรูป';
        if (label) label.textContent = vidMode ? 'ดูวีดีโอ' : 'ดูรูปภาพ';

        if (vidMode) {
            img.classList.add('hidden');
            img.src = '';
            vid.src = url;
            vid.classList.remove('hidden');
            vid.play().catch(() => {});
        } else {
            vid.pause();
            vid.classList.add('hidden');
            vid.removeAttribute('src');
            img.src = url;
            img.classList.remove('hidden');
        }
        modal.classList.remove('hidden');
    }

    function closeViewer() {
        const modal = document.getElementById('cm-viewer-modal');
        const img = document.getElementById('cm-viewer-img');
        const vid = document.getElementById('cm-viewer-video');
        if (vid) {
            vid.pause();
            vid.removeAttribute('src');
            vid.load();
            vid.classList.add('hidden');
        }
        if (img) {
            img.src = '';
            img.classList.add('hidden');
        }
        modal?.classList.add('hidden');
    }

    function compressImageUnder500KB(file) {
        return new Promise((resolve, reject) => {
            const reader = new FileReader();
            reader.onerror = () => reject(new Error('อ่านไฟล์ภาพไม่ได้'));
            reader.onload = ev => {
                const img = new Image();
                img.onerror = () => reject(new Error('ไฟล์รูปไม่ถูกต้อง'));
                img.onload = () => {
                    let maxDim = 1280;
                    let quality = 0.85;
                    let dataUrl = '';
                    let bytes = 0;
                    for (let i = 0; i < 12; i++) {
                        let w = img.width, h = img.height;
                        if (w > maxDim || h > maxDim) {
                            if (w > h) { h = Math.round(h * maxDim / w); w = maxDim; }
                            else { w = Math.round(w * maxDim / h); h = maxDim; }
                        }
                        const canvas = document.createElement('canvas');
                        canvas.width = w; canvas.height = h;
                        const ctx = canvas.getContext('2d');
                        ctx.imageSmoothingEnabled = true;
                        ctx.imageSmoothingQuality = 'high';
                        ctx.drawImage(img, 0, 0, w, h);
                        dataUrl = canvas.toDataURL('image/jpeg', quality);
                        const b64 = dataUrl.split(',')[1] || '';
                        bytes = Math.floor((b64.length * 3) / 4);
                        if (bytes <= MAX_IMAGE_BYTES) break;
                        if (quality > 0.56) quality -= 0.08;
                        else maxDim = Math.max(640, Math.round(maxDim * 0.82));
                    }
                    resolve({ type: 'image', dataUrl, sizeBytes: bytes, sizeKb: Math.max(1, Math.round(bytes / 1024)) });
                };
                img.src = ev.target.result;
            };
            reader.readAsDataURL(file);
        });
    }

    function pickBestRecorderMime() {
        const cands = [
            'video/webm;codecs=vp8,opus',
            'video/webm;codecs=vp9,opus',
            'video/mp4;codecs=avc1.42E01E,mp4a.40.2',
            'video/mp4',
            'video/webm',
        ];
        if (typeof MediaRecorder === 'undefined' || !MediaRecorder.isTypeSupported) return '';
        return cands.find(m => MediaRecorder.isTypeSupported(m)) || '';
    }

    async function compressVideoIfSupported(file) {
        // Keep small crisp clips untouched
        if (file.size <= 1.5 * 1024 * 1024) {
            return { file, sizeKb: Math.max(1, Math.round(file.size / 1024)), compressed: false };
        }
        const canStream = typeof MediaRecorder !== 'undefined'
            && HTMLCanvasElement.prototype.captureStream
            && typeof URL.createObjectURL === 'function';
        if (!canStream) {
            if (file.size > MAX_VIDEO_BYTES) {
                throw new Error('คลิปใหญ่เกิน 8 MB และเบราว์เซอร์นี้ไม่รองรับการบีบอัดอัตโนมัติ กรุณากด "อัดวีดีโอ (บีบอัดในแอป)" แทนครับ');
            }
            return { file, sizeKb: Math.max(1, Math.round(file.size / 1024)), compressed: false };
        }

        showProgress('กำลังบีบอัดวีดีโอให้ไฟล์เล็กและคมชัด...');
        return new Promise((resolve, reject) => {
            const vid = document.createElement('video');
            vid.muted = true;
            vid.playsInline = true;
            const objUrl = URL.createObjectURL(file);
            vid.src = objUrl;

            let stopped = false;
            const cleanup = () => { URL.revokeObjectURL(objUrl); vid.removeAttribute('src'); };

            vid.onerror = () => {
                cleanup();
                showProgress('');
                if (file.size <= MAX_VIDEO_BYTES) resolve({ file, sizeKb: Math.max(1, Math.round(file.size / 1024)), compressed: false });
                else reject(new Error('ไม่สามารถอ่านไฟล์วีดีโอนี้ได้ กรุณาลองอัดใหม่ผ่านปุ่มในแอป'));
            };
            vid.onloadedmetadata = async () => {
                try {
                    const maxEdge = 640;
                    let w = vid.videoWidth || 640;
                    let h = vid.videoHeight || 480;
                    if (w > maxEdge || h > maxEdge) {
                        if (w >= h) { h = Math.round(h * maxEdge / w); w = maxEdge; }
                        else { w = Math.round(w * maxEdge / h); h = maxEdge; }
                    }
                    w = w % 2 === 0 ? w : w - 1;
                    h = h % 2 === 0 ? h : h - 1;

                    const canvas = document.createElement('canvas');
                    canvas.width = w; canvas.height = h;
                    const ctx = canvas.getContext('2d');
                    const stream = canvas.captureStream(24);
                    // Preserve audio when browser allows captureStream on video element
                    try {
                        const vStream = vid.captureStream ? vid.captureStream() : (vid.mozCaptureStream ? vid.mozCaptureStream() : null);
                        if (vStream) vStream.getAudioTracks().forEach(t => stream.addTrack(t));
                    } catch (e) {}

                    const mime = pickBestRecorderMime();
                    const recOpts = { videoBitsPerSecond: 650000, audioBitsPerSecond: 48000 };
                    if (mime) recOpts.mimeType = mime;
                    const rec = new MediaRecorder(stream, recOpts);
                    const chunks = [];
                    rec.ondataavailable = e => { if (e.data && e.data.size > 0) chunks.push(e.data); };
                    rec.onstop = () => {
                        if (stopped) return;
                        stopped = true;
                        cleanup();
                        showProgress('');
                        const finalMime = rec.mimeType || mime || 'video/webm';
                        const blob = new Blob(chunks, { type: finalMime });
                        const ext = finalMime.includes('mp4') ? 'mp4' : 'webm';
                        const outFile = (blob.size > 0 && blob.size < file.size)
                            ? new File([blob], `clip_${Date.now()}.${ext}`, { type: finalMime })
                            : file;
                        if (outFile.size > MAX_VIDEO_BYTES) {
                            reject(new Error(`หลังบีบอัดแล้วยังมีขนาด ${(outFile.size / 1048576).toFixed(1)} MB (เกิน 8 MB) กรุณาอัดคลิปไม่เกิน 25 วินาทีครับ`));
                            return;
                        }
                        resolve({ file: outFile, sizeKb: Math.max(1, Math.round(outFile.size / 1024)), compressed: outFile !== file });
                    };

                    rec.start(250);
                    await vid.play();
                    const drawLoop = () => {
                        if (vid.paused || vid.ended || stopped) {
                            if (rec.state !== 'inactive') rec.stop();
                            return;
                        }
                        ctx.drawImage(vid, 0, 0, w, h);
                        requestAnimationFrame(drawLoop);
                    };
                    drawLoop();
                    // Hard cap at 28 seconds during re-encode
                    setTimeout(() => {
                        if (!vid.ended && rec.state !== 'inactive') {
                            vid.pause();
                            rec.stop();
                        }
                    }, 28000);
                    vid.onended = () => { if (rec.state !== 'inactive') rec.stop(); };
                } catch (err) {
                    cleanup();
                    showProgress('');
                    if (file.size <= MAX_VIDEO_BYTES) resolve({ file, sizeKb: Math.max(1, Math.round(file.size / 1024)), compressed: false });
                    else reject(new Error('บีบอัดวีดีโอไม่สำเร็จ และไฟล์เกิน 8 MB กรุณาอัดคลิปสั้นลงครับ'));
                }
            };
        });
    }

    async function handlePickedFile(file) {
        if (!file || !_onMediaReady) return;
        const isVid = String(file.type || '').startsWith('video/') || /\.(mp4|webm|mov|m4v|3gp|ogg)$/i.test(file.name || '');
        try {
            if (isVid) {
                const res = await compressVideoIfSupported(file);
                _onMediaReady({ type: 'video', file: res.file, sizeKb: res.sizeKb, compressed: res.compressed });
            } else {
                showProgress('กำลังบีบอัดรูปภาพ...');
                const imgRes = await compressImageUnder500KB(file);
                showProgress('');
                _onMediaReady(imgRes);
            }
        } catch (err) {
            showProgress('');
            alert(err?.message || 'ไม่สามารถประมวลผลไฟล์ได้');
        }
    }

    function bindInputsOnce() {
        if (_inputsBound) return;
        _inputsBound = true;
        ['cm-input-photo', 'cm-input-video-native', 'cm-input-gallery'].forEach(id => {
            const el = document.getElementById(id);
            if (!el) return;
            el.addEventListener('change', async () => {
                const f = el.files?.[0];
                el.value = '';
                if (f) await handlePickedFile(f);
            });
        });
    }

    function openChooser(onMediaReady) {
        bindInputsOnce();
        _onMediaReady = onMediaReady;
        document.getElementById('cm-chooser-modal')?.classList.remove('hidden');
    }

    function closeChooser() {
        document.getElementById('cm-chooser-modal')?.classList.add('hidden');
    }

    function pickPhotoCamera() {
        closeChooser();
        document.getElementById('cm-input-photo')?.click();
    }

    function pickFromGallery() {
        closeChooser();
        document.getElementById('cm-input-gallery')?.click();
    }

    function stopStream() {
        if (_stream) {
            _stream.getTracks().forEach(t => t.stop());
            _stream = null;
        }
    }

    function formatTimer(sec) {
        const s = String(sec % 60).padStart(2, '0');
        return `00:${s} / 00:${String(MAX_REC_SECONDS).padStart(2, '0')}`;
    }

    async function initCameraPreview() {
        stopStream();
        const live = document.getElementById('cm-rec-live-video');
        _stream = await navigator.mediaDevices.getUserMedia({
            video: { facingMode: _facingMode, width: { ideal: 640, max: 1280 }, height: { ideal: 480, max: 720 } },
            audio: true,
        });
        if (live) {
            live.srcObject = _stream;
            live.classList.remove('hidden');
            await live.play().catch(() => {});
        }
    }

    async function openVideoRecorder() {
        closeChooser();
        if (!navigator.mediaDevices?.getUserMedia || typeof MediaRecorder === 'undefined') {
            document.getElementById('cm-input-video-native')?.click();
            return;
        }
        try {
            _recBlob = null;
            _recSec = 0;
            document.getElementById('cm-rec-timer').textContent = formatTimer(0);
            document.getElementById('cm-rec-preview-video').classList.add('hidden');
            document.getElementById('cm-rec-status').classList.add('hidden');
            document.getElementById('cm-rec-start-btn').classList.remove('hidden');
            document.getElementById('cm-rec-stop-btn').classList.add('hidden');
            document.getElementById('cm-rec-retake-btn').classList.add('hidden');
            document.getElementById('cm-rec-send-btn').classList.add('hidden');
            document.getElementById('cm-rec-dot').classList.add('hidden');
            document.getElementById('cm-recorder-modal').classList.remove('hidden');
            await initCameraPreview();
        } catch (err) {
            closeRecorder();
            document.getElementById('cm-input-video-native')?.click();
        }
    }

    async function switchCamera() {
        _facingMode = _facingMode === 'environment' ? 'user' : 'environment';
        try { await initCameraPreview(); } catch (e) {}
    }

    function startRecording() {
        if (!_stream) return;
        _chunks = [];
        _recBlob = null;
        _recSec = 0;
        const mime = pickBestRecorderMime();
        const opts = { videoBitsPerSecond: 650000, audioBitsPerSecond: 48000 };
        if (mime) opts.mimeType = mime;
        _recorder = new MediaRecorder(_stream, opts);
        _recorder.ondataavailable = e => { if (e.data && e.data.size > 0) _chunks.push(e.data); };
        _recorder.onstop = () => {
            clearInterval(_recTimer);
            document.getElementById('cm-rec-dot').classList.add('hidden');
            const finalMime = _recorder.mimeType || mime || 'video/webm';
            _recBlob = new Blob(_chunks, { type: finalMime });
            const kb = Math.max(1, Math.round(_recBlob.size / 1024));
            const label = kb >= 1024 ? `${(kb / 1024).toFixed(2)} MB` : `${kb} KB`;
            const prev = document.getElementById('cm-rec-preview-video');
            const live = document.getElementById('cm-rec-live-video');
            live.classList.add('hidden');
            prev.src = URL.createObjectURL(_recBlob);
            prev.classList.remove('hidden');
            const status = document.getElementById('cm-rec-status');
            status.textContent = `บีบอัดแล้ว: ${label}`;
            status.classList.remove('hidden');
            document.getElementById('cm-rec-stop-btn').classList.add('hidden');
            document.getElementById('cm-rec-retake-btn').classList.remove('hidden');
            document.getElementById('cm-rec-send-btn').classList.remove('hidden');
        };
        _recorder.start(250);
        document.getElementById('cm-rec-start-btn').classList.add('hidden');
        document.getElementById('cm-rec-stop-btn').classList.remove('hidden');
        document.getElementById('cm-rec-dot').classList.remove('hidden');
        document.getElementById('cm-rec-timer').textContent = formatTimer(0);
        _recTimer = setInterval(() => {
            _recSec++;
            document.getElementById('cm-rec-timer').textContent = formatTimer(_recSec);
            if (_recSec >= MAX_REC_SECONDS) stopRecording();
        }, 1000);
    }

    function stopRecording() {
        clearInterval(_recTimer);
        if (_recorder && _recorder.state !== 'inactive') _recorder.stop();
    }

    async function retakeVideo() {
        _recBlob = null;
        document.getElementById('cm-rec-preview-video').pause();
        document.getElementById('cm-rec-preview-video').classList.add('hidden');
        document.getElementById('cm-rec-status').classList.add('hidden');
        document.getElementById('cm-rec-retake-btn').classList.add('hidden');
        document.getElementById('cm-rec-send-btn').classList.add('hidden');
        document.getElementById('cm-rec-start-btn').classList.remove('hidden');
        document.getElementById('cm-rec-timer').textContent = formatTimer(0);
        document.getElementById('cm-rec-live-video').classList.remove('hidden');
    }

    function confirmRecordedVideo() {
        if (!_recBlob || !_onMediaReady) return;
        const mime = _recBlob.type || 'video/webm';
        const ext = mime.includes('mp4') ? 'mp4' : 'webm';
        const file = new File([_recBlob], `clip_${Date.now()}.${ext}`, { type: mime });
        const sizeKb = Math.max(1, Math.round(file.size / 1024));
        const cb = _onMediaReady;
        closeRecorder();
        if (file.size > MAX_VIDEO_BYTES) {
            alert('ขนาดคลิปเกิน 8 MB กรุณาอัดคลิปให้สั้นลงครับ');
            return;
        }
        cb({ type: 'video', file, sizeKb, compressed: true });
    }

    function closeRecorder() {
        clearInterval(_recTimer);
        if (_recorder && _recorder.state !== 'inactive') {
            try { _recorder.stop(); } catch (e) {}
        }
        stopStream();
        const prev = document.getElementById('cm-rec-preview-video');
        if (prev) {
            prev.pause();
            if (prev.src) URL.revokeObjectURL(prev.src);
            prev.removeAttribute('src');
        }
        document.getElementById('cm-recorder-modal')?.classList.add('hidden');
    }

    return {
        isVideo,
        downloadHref,
        renderInline,
        openViewer,
        closeViewer,
        openChooser,
        closeChooser,
        pickPhotoCamera,
        pickFromGallery,
        openVideoRecorder,
        switchCamera,
        startRecording,
        stopRecording,
        retakeVideo,
        confirmRecordedVideo,
        closeRecorder,
        showProgress,
        compressImageUnder500KB,
    };
})();
</script>
