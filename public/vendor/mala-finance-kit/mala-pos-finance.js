/** @jsx React.createElement */
/** @jsxFrag React.Fragment */

(function () {
  const {
    useState,
    useEffect,
    useMemo,
    useCallback,
    useRef,
    useLayoutEffect
  } = React;

  function _posEnsureCE(dateStr) {
    if (!dateStr) return '';
    const s = String(dateStr);
    const cleanStr = s.includes('T') ? s.split('T')[0] : s.slice(0, 10);
    const parts = cleanStr.split('-');
    if (parts.length === 3) {
      let y = parseInt(parts[0], 10);
      if (!Number.isFinite(y)) return '';
      if (y > 2400) y -= 543;
      return `${y}-${parts[1].padStart(2, '0')}-${parts[2].padStart(2, '0')}`;
    }
    return cleanStr;
  }

  function _posBeToCeInput(beOrCeStr) {
    if (!beOrCeStr || typeof beOrCeStr !== 'string') return '';
    const parts = beOrCeStr.split('-');
    if (parts.length !== 3) return '';
    let y = parseInt(parts[0], 10);
    if (!Number.isFinite(y)) return '';
    if (y > 2400) y -= 543;
    return `${String(y).padStart(4, '0')}-${parts[1].padStart(2, '0')}-${parts[2].padStart(2, '0')}`;
  }

  function _posCeInputToBeStr(ceStr) {
    if (!ceStr || typeof ceStr !== 'string') return '';
    const parts = ceStr.split('-');
    if (parts.length !== 3) return '';
    const y = parseInt(parts[0], 10);
    if (!Number.isFinite(y)) return '';
    return `${(y > 2400 ? y : y + 543)}-${parts[1].padStart(2, '0')}-${parts[2].padStart(2, '0')}`;
  }

  const _posCleanedAdjIds = new Set();
  const _posAdjQueue = [];
  let _posAdjFlushTimer = null;
  function _posScheduleAdjCleanup(accId) {
    if (!accId || _posCleanedAdjIds.has(accId)) return;
    _posCleanedAdjIds.add(accId);
    _posAdjQueue.push(accId);
    if (!_posAdjFlushTimer) {
      _posAdjFlushTimer = setTimeout(() => {
        _posAdjFlushTimer = null;
        const batch = _posAdjQueue.splice(0, _posAdjQueue.length);
        if (typeof window.deleteAccountingEntry === 'function') {
          batch.forEach(id => { try { window.deleteAccountingEntry(id); } catch (e) { } });
        }
      }, 600);
    }
  }

  function _posSyncDailyCashFS(record, aggregatedList) {
    const fsAvail = typeof window.ckIsFirebaseAvailable === 'function' ? window.ckIsFirebaseAvailable() : Boolean(window.firestoreDB);
    if (!fsAvail || !window.firestoreDB) return;
    try {
      if (record && record.id) {
        const cleanRec = JSON.parse(JSON.stringify(record));
        window.firestoreDB.collection('daily_cash_records').doc(record.id)
          .set(cleanRec, { merge: true }).catch(e => {
            if (typeof window.ckIsFirebaseCutoffError === 'function' && window.ckIsFirebaseCutoffError(e)) window.ckTripFirebaseBreaker?.(e, 'pos.dailyCash');
            else console.warn('daily_cash_records save err:', e);
          });
      }
      if (Array.isArray(aggregatedList)) {
        const cleanList = JSON.parse(JSON.stringify(aggregatedList));
        window.firestoreDB.collection('chao-klong-pro').doc('daily_cash')
          .set({ records: cleanList, updatedAt: new Date().toISOString() }, { merge: true })
          .catch(e => {
            if (typeof window.ckIsFirebaseCutoffError === 'function' && window.ckIsFirebaseCutoffError(e)) window.ckTripFirebaseBreaker?.(e, 'pos.dailyCash');
            else console.warn('daily_cash doc save err:', e);
          });
      }
    } catch (e) { }
  }

  function _posDeleteDailyCashFS(recordId, updatedAggList) {
    const fsAvail = typeof window.ckIsFirebaseAvailable === 'function' ? window.ckIsFirebaseAvailable() : Boolean(window.firestoreDB);
    if (!fsAvail || !window.firestoreDB) return;
    try {
      if (recordId) {
        window.firestoreDB.collection('daily_cash_records').doc(recordId)
          .delete().catch(e => {
            if (typeof window.ckIsFirebaseCutoffError === 'function' && window.ckIsFirebaseCutoffError(e)) window.ckTripFirebaseBreaker?.(e, 'pos.dailyCash');
            else console.warn('daily_cash_records delete err:', e);
          });
      }
      if (Array.isArray(updatedAggList)) {
        const cleanList = JSON.parse(JSON.stringify(updatedAggList));
        window.firestoreDB.collection('chao-klong-pro').doc('daily_cash')
          .set({ records: cleanList, updatedAt: new Date().toISOString() }, { merge: true })
          .catch(e => {
            if (typeof window.ckIsFirebaseCutoffError === 'function' && window.ckIsFirebaseCutoffError(e)) window.ckTripFirebaseBreaker?.(e, 'pos.dailyCash');
            else console.warn('daily_cash doc update err:', e);
          });
      }
    } catch (e) { }
  }

  async function _posUpdateSNsByEquipment(items, mutateFn) {
    const byEq = new Map();
    (items || []).forEach(it => {
      if (!it || !it.equipmentId || !it.sn) return;
      if (!byEq.has(it.equipmentId)) byEq.set(it.equipmentId, new Set());
      byEq.get(it.equipmentId).add(it.sn);
    });
    const db = window.getDB ? window.getDB() : null;
    await Promise.all(Array.from(byEq.entries()).map(async ([eqId, snSet]) => {
      const result = await window.updateEquipmentSNsAtomic(eqId, serialNumbers => {
        (serialNumbers || []).forEach(s => { if (snSet.has(s.sn)) mutateFn(s); });
      });
      if (result && result.ok && db && db.equipment) {
        const eq = db.equipment.find(e => e.id === eqId);
        if (eq && eq.serialNumbers) {
          eq.serialNumbers.forEach(s => { if (snSet.has(s.sn)) mutateFn(s); });
        }
      }
    }));
  }

  /* ---------- palette ---------- */
  const PALETTE_LIGHT = {
    ink: "#111827",
    inkSoft: "#1F2937",
    paper: "#F8FAFC",
    panel: "#FFFFFF",
    line: "#E5E7EB",
    lineSoft: "#F3F4F6",
    brass: "#B45309",
    brassBg: "#FEF3C7",
    muted: "#6B7280",
    faint: "#9CA3AF",
    green: "#059669",
    greenBg: "#D1FAE5",
    red: "#EF4444",
    redBg: "#FEF2F2",
    blue: "#3B82F6",
    blueBg: "#EFF6FF"
  };
  const PALETTE_DARK = {
    ink: "#eaeaf2",
    inkSoft: "#c7c9db",
    paper: "#1a1a2e",
    panel: "#242444",
    line: "#34345a",
    lineSoft: "#2a2a4a",
    brass: "#f59e0b",
    brassBg: "rgba(245,158,11,0.16)",
    muted: "#9294ab",
    faint: "#6b6d85",
    green: "#34d399",
    greenBg: "rgba(52,211,153,0.16)",
    red: "#f87171",
    redBg: "rgba(248,113,113,0.16)",
    blue: "#60a5fa",
    blueBg: "rgba(96,165,250,0.16)"
  };
  // Read once at script-load time — toggling dark mode while on this page reloads
  // rather than live-swapping, since every sibling component below reads `c.xxx`
  // via closure rather than as a prop (see admin-theme-toggle in admin-loader.js).
  const c = localStorage.getItem('admin_theme') === 'dark' ? PALETTE_DARK : PALETTE_LIGHT;
  const PRIMARY = "linear-gradient(135deg,#DC2626 0%,#EF4444 100%)";
  const PRIMARY_SHADOW = "0 2px 8px rgba(220,38,38,0.28)";
  const FONT = "'Prompt', 'IBM Plex Sans Thai', 'Sarabun', system-ui, sans-serif";
  const baht = n => "฿" + ((Number(n) || 0) % 1 !== 0 ? (Number(n) || 0).toLocaleString("th-TH", { minimumFractionDigits: 2, maximumFractionDigits: 2 }) : Math.round(Number(n) || 0).toLocaleString("th-TH"));
  // `.toISOString()` formats in UTC, not local time — for any timezone ahead of UTC
  // (Thailand is UTC+7), that silently returns YESTERDAY's date for the first few hours of
  // every local day (e.g. 2am-7am Thai time is still "yesterday" in UTC). Use local getters
  // instead (same safe pattern already used in products.html's `localStr`) so "today" always
  // matches the actual local calendar day, regardless of time of day.
  const todayISO = () => {
    const d = new Date();
    return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
  };
  // js/data.js's daysBetween()/parseDateStr() assume the year is Buddhist Era and
  // subtract 543 before building a JS Date — calling it with these components' raw CE
  // (real Gregorian) date-input values silently computes against the wrong year,
  // producing a wrong day count (and wrong billed total) whenever the rental window
  // spans Feb 29 in a year where the CE and BE-shifted year disagree on leap-year-ness
  // (true for 3 of every 4 years, since 543 is not a multiple of 4). This is the
  // CE-native equivalent, inclusive of both endpoints, matching the date-range popup's
  // own already-correct `_daysBetween` at the bottom of this file.
  const ceDaysBetween = (a, b) => {
    if (!a || !b) return 0;
    return Math.floor((new Date(b + 'T00:00:00') - new Date(a + 'T00:00:00')) / 86400000) + 1;
  };
  // Adds (or subtracts, via a negative n) whole days to a CE 'YYYY-MM-DD' string.
  const addDaysISO = (dateStr, n) => {
    const d = new Date(dateStr + 'T00:00:00');
    d.setDate(d.getDate() + n);
    return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
  };
  // Cashier's cart/customer-info/dates are real in-progress work — if the browser
  // discards this (background) tab to save memory and reloads it later (very likely
  // with many other tabs open), React state is wiped instantly with zero warning.
  // Can't stop the browser from discarding a tab, but a reload becomes harmless if the
  // draft is saved as it's typed and restored on the next mount.
  // js/data.js's daysBetween()/parseDateStr() (and calculateRentalSchedule) assume BE
  // years — this converts the CE dates from <input type="date"> before calling them.
  // Single shared helper (was previously duplicated 3x across this file).
  const toBEStr = str => {
    if (!str) return '';
    const [y, m, d] = str.split('-');
    return `${parseInt(y) + 543}-${m}-${d}`;
  };
  // Pickup Type selector — same PICKUP_TYPE_DEFS registry (js/data.js) checkout.html
  // uses, so POS computes the identical pickup/return schedule as the customer website
  // for the same dates/branch/pickup-type instead of a separately hand-kept formula.
  const PICKUP_TYPE_ICONS = { evening_before: 'bi-moon-stars', same_day_morning: 'bi-brightness-high', custom: 'bi-sliders' };
  // Return Type selector — same RETURN_TYPE_DEFS registry (js/data.js), independent of
  // Pickup Type (a customer can pick up in the evening but need to return the morning
  // after, not the same evening).
  const RETURN_TYPE_ICONS = { same_day_evening: 'bi-moon-stars', next_day_morning: 'bi-brightness-high', custom: 'bi-sliders' };
  // Category icons mapping matching admin/inventory.html exactly
  const CAT_ICONS = {
    '': 'bi-grid-fill',
    'ทั้งหมด': 'bi-grid-fill',
    'ทุกหมวด': 'bi-grid-fill',
    'กล้อง': 'bi-camera-fill',
    'กล้อง Full Frame': 'bi-camera-fill',
    'กล้อง APS-C': 'bi-camera-fill',
    'กล้อง Action': 'bi-camera-video-fill',
    'กิมบอล': 'bi-arrows-move',
    'ขาตั้ง': 'bi-triangle-half',
    'ชุด Set': 'bi-box-seam-fill',
    'เลนส์': 'bi-disc-fill',
    'เลนส์ Full Frame': 'bi-disc-fill',
    'เลนส์ APS-C': 'bi-disc-fill',
    'แบตเตอรี่': 'bi-battery-charging',
    'แฟลช': 'bi-lightning-charge-fill',
    'ไฟ': 'bi-lightbulb-fill',
    'ไฟ LED': 'bi-lightbulb-fill',
    'ไฟ-Softbox': 'bi-brightness-high-fill',
    'ไมโครโฟน': 'bi-mic-fill',
    'อุปกรณ์สตรีม': 'bi-broadcast',
    'อุปกรณ์เสริม': 'bi-plug-fill',
    'อื่นๆ': 'bi-three-dots'
  };
  const getCatIcon = (catName, itemName = '') => {
    if (catName && CAT_ICONS[catName]) return CAT_ICONS[catName];
    const lower = ((catName || '') + ' ' + (itemName || '')).toLowerCase();
    if (lower.includes('กล้อง') && (lower.includes('action') || lower.includes('แอค'))) return 'bi-camera-video-fill';
    if (lower.includes('action cam') || lower.includes('gopro') || lower.includes('insta360') || lower.includes('osmo action') || lower.includes('pocket')) return 'bi-camera-video-fill';
    if (lower.includes('กล้อง')) return 'bi-camera-fill';
    if (lower.includes('เลนส์') || lower.includes('lens') || /\b(\d+-\d+|\d+mm)\b/.test(lower) || lower.includes(' f/')) return 'bi-disc-fill';
    if (lower.includes('ไมค์') || lower.includes('ไมโครโฟน') || lower.includes('mic')) return 'bi-mic-fill';
    if (lower.includes('กิมบอล') || lower.includes('กันสั่น') || lower.includes('gimbal')) return 'bi-arrows-move';
    if (lower.includes('ขาตั้ง') || lower.includes('tripod')) return 'bi-triangle-half';
    if (lower.includes('ไฟ-softbox') || lower.includes('softbox')) return 'bi-brightness-high-fill';
    if (lower.includes('ไฟ') || lower.includes('light')) return 'bi-lightbulb-fill';
    if (lower.includes('แบต') || lower.includes('battery')) return 'bi-battery-charging';
    if (lower.includes('แฟลช') || lower.includes('flash')) return 'bi-lightning-charge-fill';
    if (lower.includes('สตรีม') || lower.includes('stream')) return 'bi-broadcast';
    if (lower.includes('set') || lower.includes('ชุด') || lower.includes('เซ็ท')) return 'bi-box-seam-fill';
    return 'bi-tag-fill';
  };
  const POS_DEFAULT_SN_STATUSES = [
    { key: 'available', label: 'ว่าง', isDefault: true },
    { key: 'repair', label: 'ส่งซ่อม' },
    { key: 'broken', label: 'เสีย' },
    { key: 'unavailable', label: 'ไม่พร้อมใช้งาน' },
    { key: 'sold', label: 'ขายไปแล้ว' }
  ];
  const POS_SN_STATUS_REGISTRY_KEY = 'ck_inv_sn_status_registry_v1';
  const POS_CASHIER_STATUS_FILTERS_KEY = 'pos_cashier_status_filters_v1';
  const normalizePosSnStatusKey = raw => {
    const s = String(raw || '').trim();
    if (!s || s === 'available' || s === 'booked' || s === 'transferring' || s === 'ว่าง' || s === 'ถูกเช่า') return 'available';
    if (s === 'repair' || s === 'maintenance' || s === 'ส่งซ่อม' || s === 'ซ่อม') return 'repair';
    if (s === 'broken' || s === 'เสีย' || s === 'ชำรุด') return 'broken';
    if (s === 'unavailable' || s === 'ไม่พร้อมใช้งาน') return 'unavailable';
    if (s === 'sold' || s === 'ขายไปแล้ว') return 'sold';
    return s;
  };
  const getPosSnStatusLabel = key => {
    const found = POS_DEFAULT_SN_STATUSES.find(st => st.key === key);
    if (found) return found.label;
    return key || 'ว่าง';
  };
  const mapPosInventoryItemStatus = raw => {
    const rawStr = String(raw || 'available').trim() || 'available';
    const filterKey = normalizePosSnStatusKey(rawStr);
    let label = getPosSnStatusLabel(filterKey);
    if (rawStr === 'booked') label = 'กำลังให้บริการ';
    else if (rawStr === 'transferring') label = 'กำลังโอนย้าย';
    else if (filterKey === 'available') label = 'ว่าง';
    return { rawStatus: rawStr, statusFilterKey: filterKey, status: label };
  };
  const readLocalPosSnStatusRegistry = () => {
    try {
      const raw = localStorage.getItem(POS_SN_STATUS_REGISTRY_KEY);
      if (raw) {
        const parsed = JSON.parse(raw);
        return {
          added: Array.isArray(parsed?.added) ? parsed.added.filter(Boolean) : [],
          deleted: Array.isArray(parsed?.deleted) ? parsed.deleted.filter(k => k && k !== 'available') : []
        };
      }
    } catch (e) {}
    return { added: [], deleted: [] };
  };
  const loadPosStatusFilters = () => {
    try {
      const raw = localStorage.getItem(POS_CASHIER_STATUS_FILTERS_KEY);
      const parsed = raw ? JSON.parse(raw) : null;
      if (parsed && typeof parsed === 'object' && !Array.isArray(parsed)) {
        return { available: parsed.available !== false, ...parsed };
      }
    } catch (e) {}
    return { available: true };
  };
  const posDraftKey = branchId => 'pos_cashier_draft_' + branchId;
  const loadPosDraft = branchId => {
    try {
      const raw = localStorage.getItem(posDraftKey(branchId));
      return raw ? JSON.parse(raw) : null;
    } catch (e) { return null; }
  };
  const posSavedDraftsKey = branchId => 'pos_saved_drafts_v1_' + (branchId || 'trust');
  const posSavedDraftsUpdatedKey = branchId => 'pos_saved_drafts_v1_ts_' + (branchId || 'trust');
  const posSavedDraftsVpsKey = branchId => 'pos_saved_drafts_' + (branchId || 'trust');
  const loadPosSavedDrafts = branchId => {
    try {
      const raw = localStorage.getItem(posSavedDraftsKey(branchId));
      const parsed = raw ? JSON.parse(raw) : [];
      return Array.isArray(parsed) ? parsed : [];
    } catch (e) { return []; }
  };
  const persistPosSavedDrafts = (branchId, list, updatedAtOverride) => {
    const clean = Array.isArray(list) ? list.slice(0, 50) : [];
    const ts = updatedAtOverride || Date.now();
    try {
      localStorage.setItem(posSavedDraftsKey(branchId), JSON.stringify(clean));
      localStorage.setItem(posSavedDraftsUpdatedKey(branchId), String(ts));
    } catch (e) {}
    if (typeof window !== 'undefined' && typeof window.ckVpsSettingsSet === 'function') {
      try {
        Promise.resolve(window.ckVpsSettingsSet(posSavedDraftsVpsKey(branchId), { items: clean, updatedAt: ts })).catch(() => {});
      } catch (e) {}
    }
    return clean;
  };
  const classifyDraftEquipGroup = item => {
    const cat = String(item?.cat || item?.category || '').trim().toLowerCase();
    const name = String(item?.name || item?.fullName || '').trim().toLowerCase();
    const icon = getCatIcon(cat, name);
    if (cat.includes('กล้อง') || icon === 'bi-camera-fill' || icon === 'bi-camera-video-fill') return 'camera';
    if (cat.includes('เลนส์') || icon === 'bi-disc-fill') return 'lens';
    return 'other';
  };
  const buildSavedDraftSummary = draft => {
    if (!draft || typeof draft !== 'object') {
      return { title: 'รายการร่าง', itemsLabel: '', hasCustomer: false, cameraLensModels: [], otherModels: [] };
    }
    const cName = String(draft.customerName || '').trim();
    const cPhone = String(draft.customerPhone || '').trim();
    const hasCustomer = !!(cName || cPhone);
    const rawItems = Array.isArray(draft.items) ? draft.items : (Array.isArray(draft.cart) ? draft.cart : []);
    const primaryItems = rawItems.some(it => it && !it.addonGroup) ? rawItems.filter(it => it && !it.addonGroup) : rawItems.filter(Boolean);

    const groupCounts = { camera: new Map(), lens: new Map(), other: new Map() };
    primaryItems.forEach(it => {
      const grp = classifyDraftEquipGroup(it);
      const modelName = String(it.name || (it.fullName || '').replace(/\s*\([^)]*\)\s*$/, '') || it.equipmentName || it.id || 'อุปกรณ์').trim();
      if (!modelName) return;
      groupCounts[grp].set(modelName, (groupCounts[grp].get(modelName) || 0) + 1);
    });
    const fmtMap = m => Array.from(m.entries()).map(([name, qty]) => qty > 1 ? `${name} ×${qty}` : name);
    const cameraModels = fmtMap(groupCounts.camera);
    const lensModels = fmtMap(groupCounts.lens);
    const otherModels = fmtMap(groupCounts.other);
    const cameraLensModels = [...cameraModels, ...lensModels];
    const allModels = [...cameraLensModels, ...otherModels];

    let title = '';
    if (hasCustomer) {
      title = (cName && cPhone) ? `${cName} • ${cPhone}` : (cName || cPhone);
    } else if (cameraLensModels.length > 0) {
      title = cameraLensModels.join(' + ');
    } else if (otherModels.length > 0) {
      title = otherModels.join(' + ');
    } else {
      title = 'รายการร่าง (ยังไม่ระบุข้อมูล)';
    }

    return {
      title,
      itemsLabel: allModels.join(', '),
      hasCustomer,
      cameraLensModels,
      otherModels
    };
  };
  const monthOf = iso => (iso || "").slice(0, 7);
  const fmtDate = iso => {
    if (!iso) return "-";
    const d = new Date(iso + "T00:00:00");
    return d.toLocaleDateString("th-TH", {
      day: "numeric",
      month: "short",
      year: "2-digit"
    });
  };
  const daysBetween = (a, b) => Math.floor((new Date(b) - new Date(a)) / 86400000) + 1; // inclusive: 22-23 = 2 วัน
  const uid = () => Math.random().toString(36).slice(2, 9);
  const THAI_DAYS_PILL = ['วันอาทิตย์', 'วันจันทร์', 'วันอังคาร', 'วันพุธ', 'วันพฤหัสบดี', 'วันศุกร์', 'วันเสาร์'];
  const THAI_MONTHS_PILL = ['ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];
  const formatThaiDatePill = isoStr => {
    if (!isoStr) return "";
    const clean = isoStr.includes('T') ? isoStr.split('T')[0] : isoStr.slice(0, 10);
    const parts = clean.split('-');
    if (parts.length !== 3) return isoStr;
    let y = parseInt(parts[0], 10);
    const m = parseInt(parts[1], 10) - 1;
    const d = parseInt(parts[2], 10);
    if (y > 2400) y -= 543;
    const dateObj = new Date(y, m, d);
    const dayName = THAI_DAYS_PILL[dateObj.getDay()] || '';
    const monthName = THAI_MONTHS_PILL[m] || '';
    const yearBE = y + 543;
    return `${dayName} ${d} ${monthName} ${yearBE}`;
  };
  const CATEGORIES = [
    { name: "ยอดขายหน้าร้าน (POS)", dir: "in", group: "income", groupLabel: "รายรับร้านกาแฟ" },
    { name: "ยอดขายออนไลน์ (รับหน้าร้าน)", dir: "in", group: "income", groupLabel: "รายรับร้านกาแฟ" },
    { name: "ยอดขายเดลิเวอรี่ (Grab / Shopee / LINE MAN)", dir: "in", group: "income", groupLabel: "รายรับร้านกาแฟ" },
    { name: "ขายเครื่องดื่ม & เบเกอรี่", dir: "in", group: "income", groupLabel: "รายรับร้านกาแฟ" },
    { name: "ขายเมล็ดกาแฟ / สินค้าหน้าร้าน", dir: "in", group: "income", groupLabel: "รายรับร้านกาแฟ" },
    { name: "รับจัดเบรก / เหมาเครื่องดื่ม", dir: "in", group: "income", groupLabel: "รายรับร้านกาแฟ" },
    { name: "รายรับ-ทั่วไป", dir: "in", group: "income", groupLabel: "รายรับร้านกาแฟ" },
    { name: "เพิ่มทุน", dir: "in", group: "income", groupLabel: "รายรับร้านกาแฟ" },
    { name: "ดอกเบี้ยรับ / อื่นๆ", dir: "in", group: "income", groupLabel: "รายรับร้านกาแฟ" },
    { name: "ซื้อวัตถุดิบ (รวม)", dir: "out", group: "ingredients", groupLabel: "วัตถุดิบ" },
    { name: "เมล็ดกาแฟคั่ว", dir: "out", group: "ingredients", groupLabel: "วัตถุดิบ" },
    { name: "นมสด / นมข้น / วิปครีม", dir: "out", group: "ingredients", groupLabel: "วัตถุดิบ" },
    { name: "ผงชา / มัทฉะ / โกโก้", dir: "out", group: "ingredients", groupLabel: "วัตถุดิบ" },
    { name: "ไซรัป / น้ำเชื่อม / น้ำผึ้ง", dir: "out", group: "ingredients", groupLabel: "วัตถุดิบ" },
    { name: "วัตถุดิบเบเกอรี่ / โทสต์", dir: "out", group: "ingredients", groupLabel: "วัตถุดิบ" },
    { name: "น้ำแข็ง / น้ำดื่ม", dir: "out", group: "ingredients", groupLabel: "วัตถุดิบ" },
    { name: "วัตถุดิบอาหารสด", dir: "out", group: "ingredients", groupLabel: "วัตถุดิบ" },
    { name: "ซื้อพาชนะ / บรรจุภัณฑ์ (รวม)", dir: "out", group: "packaging", groupLabel: "พาชนะ / บรรจุภัณฑ์" },
    { name: "แก้วกาแฟ (ร้อน / เย็น)", dir: "out", group: "packaging", groupLabel: "พาชนะ / บรรจุภัณฑ์" },
    { name: "ฝาแก้ว / ปลอกสวมแก้ว", dir: "out", group: "packaging", groupLabel: "พาชนะ / บรรจุภัณฑ์" },
    { name: "หลอดดูด / ช้อนคน", dir: "out", group: "packaging", groupLabel: "พาชนะ / บรรจุภัณฑ์" },
    { name: "ถุงหิ้ว / ถุงกระดาษ / กล่องขนม", dir: "out", group: "packaging", groupLabel: "พาชนะ / บรรจุภัณฑ์" },
    { name: "กระดาษทิชชู่ / แพ็คเกจจิ้ง", dir: "out", group: "packaging", groupLabel: "พาชนะ / บรรจุภัณฑ์" },
    { name: "ค่าเช่าสถานที่", dir: "out", group: "fixed_cost", groupLabel: "ฟิกคอสทั่วไป" },
    { name: "ค่าไฟ", dir: "out", group: "fixed_cost", groupLabel: "ฟิกคอสทั่วไป" },
    { name: "ค่าน้ำ", dir: "out", group: "fixed_cost", groupLabel: "ฟิกคอสทั่วไป" },
    { name: "ค่าน้ำ-ไฟ (รวม)", dir: "out", group: "fixed_cost", groupLabel: "ฟิกคอสทั่วไป" },
    { name: "ค่าแก๊ส / เชื้อเพลิง", dir: "out", group: "fixed_cost", groupLabel: "ฟิกคอสทั่วไป" },
    { name: "ค่าอินเทอร์เน็ต / Wi-Fi", dir: "out", group: "fixed_cost", groupLabel: "ฟิกคอสทั่วไป" },
    { name: "ค่าโทรศัพท์", dir: "out", group: "fixed_cost", groupLabel: "ฟิกคอสทั่วไป" },
    { name: "เงินเดือนพนักงาน", dir: "out", group: "fixed_cost", groupLabel: "ฟิกคอสทั่วไป" },
    { name: "ค่าจ้างพาร์ทไทม์ / รายวัน", dir: "out", group: "fixed_cost", groupLabel: "ฟิกคอสทั่วไป" },
    { name: "OT", dir: "out", group: "fixed_cost", groupLabel: "ฟิกคอสทั่วไป" },
    { name: "โบนัส / ค่าคอมมิชชั่น", dir: "out", group: "fixed_cost", groupLabel: "ฟิกคอสทั่วไป" },
    { name: "ค่าสวัสดิการพนักงาน", dir: "out", group: "fixed_cost", groupLabel: "ฟิกคอสทั่วไป" },
    { name: "ค่าซ่อมบำรุงเครื่องชง / อุปกรณ์ร้าน", dir: "out", group: "fixed_cost", groupLabel: "ฟิกคอสทั่วไป" },
    { name: "ค่าวัสดุสิ้นเปลือง / ทำความสะอาด", dir: "out", group: "fixed_cost", groupLabel: "ฟิกคอสทั่วไป" },
    { name: "ค่าคอมมิชชั่นแอพเดลิเวอรี่ (GP)", dir: "out", group: "fixed_cost", groupLabel: "ฟิกคอสทั่วไป" },
    { name: "ค่าการตลาด / โปรโมท / ยิงแอด", dir: "out", group: "fixed_cost", groupLabel: "ฟิกคอสทั่วไป" },
    { name: "ค่าวัสดุสำนักงาน", dir: "out", group: "fixed_cost", groupLabel: "ฟิกคอสทั่วไป" },
    { name: "ภาษี / ค่าธรรมเนียม", dir: "out", group: "fixed_cost", groupLabel: "ฟิกคอสทั่วไป" },
    { name: "รายจ่าย-ทั่วไป", dir: "out", group: "fixed_cost", groupLabel: "ฟิกคอสทั่วไป" }
  ];
  const getActiveCategories = () => {
    if (typeof window !== 'undefined' && window.MalaFinanceKit && typeof window.MalaFinanceKit.getCategories === 'function') {
      const list = window.MalaFinanceKit.getCategories();
      if (Array.isArray(list) && list.length > 0) return list;
    }
    return CATEGORIES;
  };
  const catDir = name => {
    if (typeof window !== 'undefined' && window.MalaFinanceKit && typeof window.MalaFinanceKit.getCategoryDir === 'function') {
      return window.MalaFinanceKit.getCategoryDir(name);
    }
    const target = String(name || '').trim();
    const list = getActiveCategories();
    return (list.find(x => x.name === target) || list.find(x => x.name.toLowerCase() === target.toLowerCase()))?.dir || "out";
  };

  /* ---------- small UI atoms ---------- */
  function Badge({
    children,
    bg,
    color
  }) {
    return /*#__PURE__*/React.createElement("span", {
      className: "inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium",
      style: {
        background: bg,
        color
      }
    }, children);
  }
  function Panel({
    children,
    className = "",
    style = {},
    id,
    ...rest
  }) {
    return /*#__PURE__*/React.createElement("div", {
      ...rest,
      ...(id ? { id } : {}),
      className: "rounded-2xl " + className,
      style: {
        background: c.panel,
        border: `1px solid ${c.line}`,
        boxShadow: "0 1px 3px rgba(0,0,0,0.05),0 1px 2px rgba(0,0,0,0.04)",
        ...style
      }
    }, children);
  }
  function Btn({
    children,
    onClick,
    variant = "solid",
    icon,
    size = "md"
  }) {
    const base = "inline-flex items-center justify-center gap-1.5 rounded-xl font-medium transition active:scale-95";
    const pad = size === "sm" ? "px-2.5 py-1.5 text-xs" : "px-3.5 py-2 text-sm";
    const styles = variant === "solid" ? {
      background: PRIMARY,
      color: "#fff",
      boxShadow: PRIMARY_SHADOW
    } : variant === "brass" ? {
      background: c.brass,
      color: "#fff"
    } : variant === "danger" ? {
      background: c.redBg,
      color: c.red,
      border: `1px solid ${c.red}22`
    } : {
      background: "#fff",
      color: c.inkSoft,
      border: `1px solid ${c.line}`
    };
    return /*#__PURE__*/React.createElement("button", {
      onClick: onClick,
      className: base + " " + pad,
      style: styles
    }, icon && /*#__PURE__*/React.createElement("i", {
      className: icon,
      style: {
        fontSize: size === "sm" ? '14px' : '16px'
      }
    }), children);
  }
  function Input({
    value,
    onChange,
    placeholder,
    type = "text"
  }) {
    return /*#__PURE__*/React.createElement("input", {
      type: type,
      value: value,
      onChange: e => onChange(e.target.value),
      placeholder: placeholder,
      className: "w-full rounded-xl px-3 py-2 text-sm outline-none",
      style: {
        background: "#fff",
        border: `1px solid ${c.line}`,
        color: c.ink
      }
    });
  }
  function Label({
    children
  }) {
    return /*#__PURE__*/React.createElement("div", {
      className: "mb-1 text-xs font-medium",
      style: {
        color: c.muted
      }
    }, children);
  }
  function Empty({
    children
  }) {
    return /*#__PURE__*/React.createElement("div", {
      className: "flex flex-col items-center gap-1 py-10 text-center text-sm",
      style: {
        color: c.faint
      }
    }, children);
  }


  function useFirebase() {
    const [dbState, setDbState] = useState(null);
    const _getAllowedBranches = () => {
      if (window.CameraAccessGuard && typeof window.CameraAccessGuard.getAllowedBranches === 'function') {
        const list = window.CameraAccessGuard.getAllowedBranches();
        if (Array.isArray(list) && list.length > 0) return list;
      }
      return null;
    };
    const [activeId, _setActiveId] = useState(() => {
      const allowed = _getAllowedBranches();
      const firstBranchId = (typeof window !== 'undefined' && window.getDB && window.getDB()?.branches?.[0]?.id) || "trust";
      const saved = localStorage.getItem('pos-active-branch') || sessionStorage.getItem('pos-active-branch') || firstBranchId;
      if (allowed && !allowed.includes(saved)) return allowed[0];
      return saved;
    });
    const activeIdRef = useRef(activeId);
    activeIdRef.current = activeId;
    const setActiveId = id => {
      const allowed = _getAllowedBranches();
      if (allowed && !allowed.includes(id)) {
        if (window.CameraAccessGuard && typeof window.CameraAccessGuard.showDeniedModal === 'function') {
          window.CameraAccessGuard.showDeniedModal(null, 'สาขาที่เลือก (จำกัดสิทธิ์ตามบัญชี)');
        }
        return;
      }
      activeIdRef.current = id;
      _setActiveId(id);
      try {
        localStorage.setItem('pos-active-branch', id);
        sessionStorage.setItem('pos-active-branch', id);
      } catch (e) { }
    };

    const refresh = () => {
      const rawDB = window.getDB ? window.getDB() : null;
      if (!rawDB || !rawDB.branches || rawDB.branches.length === 0) return;

      const allowed = _getAllowedBranches();
      const visibleBranches = allowed
        ? rawDB.branches.filter(b => allowed.includes(b.id))
        : rawDB.branches;
      const effectiveBranches = visibleBranches.length > 0 ? visibleBranches : rawDB.branches;

      // Auto-select first allowed branch if activeId is restricted or missing
      let currentActiveId = activeIdRef.current;
      if (!effectiveBranches.some(b => b.id === currentActiveId)) {
        currentActiveId = effectiveBranches[0].id;
        setActiveId(currentActiveId);
      }

      // build POS state
      const state = {
        activeId: currentActiveId,
        branches: effectiveBranches.map(b => ({
          id: b.id,
          name: b.shortName || b.name
        })),
        data: {}
      };
      rawDB.branches.forEach(b => {
        state.data[b.id] = {
          settings: rawDB.siteSettings?.posSettings?.[b.id] || {
            finePerDay: 0,
            shares: {}
          },
          inventory: [],
          customers: [],
          rentals: [],
          tx: []
        };
      });

      // Inventory — an SN's home listing, plus (if it has an active, not yet completed/
      // cancelled transfer heading elsewhere) a second listing at that DESTINATION
      // branch too, marked `incomingSafeFrom`/`incomingSafeUntil` so the cashier there
      // can pre-book it for dates safely after it arrives, using the exact same
      // reachability window admin/transfers.html and the customer website use
      // (window.getBranchAvailabilityWindow, js/data.js) — one shared rule everywhere.
      const transferByEqSn = new Map();
      (rawDB.transferRequests || []).forEach(t => {
        if (!t || ['completed', 'cancelled'].includes(t.status) || !t.scheduledDate || !t.destinationBranch) return;
        (t.items || []).forEach(it => {
          if (it && it.equipmentId && it.sn) {
            const k = `${it.equipmentId}__${it.sn}`;
            if (!transferByEqSn.has(k)) transferByEqSn.set(k, t);
          }
        });
      });

      rawDB.equipment.forEach(eq => {
        const sensorFmt = window.detectSensorFormat ? window.detectSensorFormat(eq) : (eq.sensor || null);
        const isBundleEq = !!(eq.isBundle || eq.category === 'เซ็ทอุปกรณ์');
        (eq.serialNumbers || []).forEach(sn => {
          const curBranch = sn.currentBranchId || sn.branchId || eq.branchId;
          const mappedSt = mapPosInventoryItemStatus(sn.status);
          const targetBranches = (isBundleEq && curBranch === 'all')
            ? Object.keys(state.data)
            : (state.data[curBranch] ? [curBranch] : []);
          targetBranches.forEach(tbId => {
            state.data[tbId].inventory.push({
              id: sn.sn,
              equipmentId: eq.id,
              name: eq.name,
              fullName: `${eq.name} (${sn.sn})`,
              cat: eq.category,
              sensor: sensorFmt,
              branchId: tbId,
              status: mappedSt.status,
              rawStatus: mappedSt.rawStatus,
              statusFilterKey: mappedSt.statusFilterKey,
              isBundle: isBundleEq,
              bundleItems: isBundleEq ? eq.bundleItems : undefined,
              pricePerDay: eq.pricePerDay || 0,
              pricePerHour: eq.pricePerHour || 0,
              image: eq.image || '',
              compatCategories: Array.isArray(eq.compatCategories) ? [...eq.compatCategories] : [],
              compatItems: Array.isArray(eq.compatItems) ? [...eq.compatItems] : [],
              batteryBrand: eq.batteryBrand || '',
              batterySize: eq.batterySize || ''
            });
          });
          const incomingTransfer = transferByEqSn.get(`${eq.id}__${sn.sn}`);
          if (incomingTransfer && incomingTransfer.destinationBranch !== curBranch && state.data[incomingTransfer.destinationBranch]) {
            const w = window.getBranchAvailabilityWindow ? window.getBranchAvailabilityWindow(eq.id, sn.sn, incomingTransfer.destinationBranch) : null;
            state.data[incomingTransfer.destinationBranch].inventory.push({
              id: sn.sn,
              equipmentId: eq.id,
              name: eq.name,
              fullName: `${eq.name} (${sn.sn})`,
              cat: eq.category,
              sensor: sensorFmt,
              branchId: incomingTransfer.destinationBranch,
              originBranchId: curBranch,
              status: 'ว่าง',
              rawStatus: 'available',
              statusFilterKey: 'available',
              pricePerDay: eq.pricePerDay || 0,
              pricePerHour: eq.pricePerHour || 0,
              image: eq.image || '',
              compatCategories: Array.isArray(eq.compatCategories) ? [...eq.compatCategories] : [],
              compatItems: Array.isArray(eq.compatItems) ? [...eq.compatItems] : [],
              batteryBrand: eq.batteryBrand || '',
              batterySize: eq.batterySize || '',
              incomingSafeFrom: w ? w.safeFrom : null,
              incomingSafeUntil: w ? w.safeUntil : null
            });
          }
        });
      });
      const ensureCE = _posEnsureCE;
      const orderRevenue = o => window.computeOrderRevenue(o, rawDB.accounting);

      // Pre-index orders & tracked order payments once for O(1) lookups inside accounting/customer loops
      const ordersById = new Map();
      const ordersByBranch = new Map();
      (rawDB.orders || []).forEach(o => {
        if (!o || !o.id) return;
        ordersById.set(o.id, o);
        if (o.branchId) {
          let bList = ordersByBranch.get(o.branchId);
          if (!bList) { bList = []; ordersByBranch.set(o.branchId, bList); }
          bList.push(o);
        }
      });

      const trackedSumByOrder = new Map();
      if (rawDB.accounting) {
        const trackedPrefixes = ['TX-DEP-', 'TX-PKP-', 'TX-RTN-', 'TX-POS-CASH-', 'TX-POS-TRF-', 'TX-POS-BAL-', 'TX-POS-'];
        for (let i = 0; i < rawDB.accounting.length; i++) {
          const a = rawDB.accounting[i];
          if (!a || !a.id || a.id.startsWith('TX-ADJ-')) continue;
          let oid = null;
          if (a.id.startsWith('TX-DEBT-')) {
            const mD = a.id.match(/^TX-DEBT-(ORD-[A-Za-z0-9_-]+?)-\d+$/);
            if (mD) oid = mD[1];
          } else {
            for (let p = 0; p < trackedPrefixes.length; p++) {
              if (a.id.startsWith(trackedPrefixes[p])) {
                oid = a.id.slice(trackedPrefixes[p].length);
                break;
              }
            }
          }
          if (oid) {
            const delta = a.type === 'income' ? (a.amount || 0) : -(a.amount || 0);
            trackedSumByOrder.set(oid, (trackedSumByOrder.get(oid) || 0) + delta);
          }
        }
      }

      // Tx (Accounting) - Entries with full provenance
      if (rawDB.accounting) {
        rawDB.accounting.forEach(acc => {
          const targetBid = (acc && acc.branchId && state.data[acc.branchId]) ? acc.branchId : currentActiveId;
          if (!state.data[targetBid]) return;
          const rawDesc = acc.description || acc.desc || acc.category || '';

          // Detect order / DB linkage
          let orderId = acc.orderId || acc.order_id || null;
          let sourceType = acc.sourceType || 'manual';
          let sourceLabel = acc.sourceLabel || 'บันทึกมือ';
          let sourceBadgeCls = acc.sourceBadgeCls || 'bg-slate-50 text-slate-700 border-slate-200';
          let sourceIcon = acc.sourceIcon || 'bi-pencil-square';

          if (!acc.sourceLabel) {
            if (acc.id && (acc.id.startsWith('PAYROLL-') || acc.source === 'payroll' || ['ค่าจ้าง - พนง.', 'เงินเดือน', 'เงินเดือนพนักงาน', 'KPI', 'OT', 'โบนัส'].includes(acc.category))) {
              sourceType = 'payroll';
              sourceLabel = 'เงินเดือน & KPI';
              sourceBadgeCls = 'bg-slate-100 text-slate-800 border-slate-300';
              sourceIcon = 'bi-award';
            } else if (acc.id && acc.id.startsWith('TX-PKP-')) {
              orderId = orderId || acc.id.replace('TX-PKP-', '');
              sourceType = 'pickup_payment';
              sourceLabel = 'รับที่ร้าน';
              sourceBadgeCls = 'bg-slate-100 text-slate-800 border-slate-300';
              sourceIcon = 'bi-box-arrow-right';
            } else if (acc.id && acc.id.startsWith('TX-DEP-')) {
              orderId = orderId || acc.id.replace('TX-DEP-', '');
              sourceType = 'deposit_payment';
              sourceLabel = 'มัดจำออร์เดอร์';
              sourceBadgeCls = 'bg-blue-50 text-blue-700 border-blue-200';
              sourceIcon = 'bi-cash-coin';
            } else if (acc.id && acc.id.startsWith('TX-DEBT-')) {
              const mD = acc.id.match(/^TX-DEBT-(ORD-[A-Za-z0-9_-]+?)-\d+$/);
              orderId = orderId || (mD ? mD[1] : null);
              sourceType = 'settle_payment';
              sourceLabel = 'ชำระยอดค้าง';
              sourceBadgeCls = 'bg-slate-100 text-slate-800 border-slate-300';
              sourceIcon = 'bi-receipt-cutoff';
            } else if (acc.id && acc.id.startsWith('TX-POS-BAL-')) {
              orderId = orderId || acc.id.replace('TX-POS-BAL-', '');
              sourceType = 'settle_payment';
              sourceLabel = 'รับชำระยอด';
              sourceBadgeCls = 'bg-slate-100 text-slate-800 border-slate-300';
              sourceIcon = 'bi-receipt-cutoff';
            } else if (acc.id && acc.id.startsWith('TX-ADJ-')) {
              orderId = orderId || acc.id.replace('TX-ADJ-', '');
              const mOrder = ordersById.get(orderId);
              if (mOrder) {
                const realCollected = (typeof receivedAmountFor === 'function')
                  ? receivedAmountFor(mOrder)
                  : ((mOrder.deposit || 0) + (mOrder.amountPaid || 0));
                const otherTracked = trackedSumByOrder.get(orderId) || 0;
                if (Math.abs(realCollected - otherTracked) < 1) {
                  _posScheduleAdjCleanup(acc.id);
                  return;
                }
              }
              sourceType = 'price_adjustment';
              sourceLabel = 'ปรับยอด';
              sourceBadgeCls = 'bg-amber-50 text-amber-800 border-amber-300';
              sourceIcon = 'bi-arrow-left-right';
            } else if (acc.id && acc.id.startsWith('TX-ONL-')) {
              orderId = orderId || acc.id.slice(7);
              sourceType = 'online_order';
              sourceLabel = 'สั่งออนไลน์ (รับที่ร้าน)';
              sourceBadgeCls = 'bg-violet-50 text-violet-700 border-violet-200';
              sourceIcon = 'bi-phone';
            } else if (acc.id && acc.id.startsWith('TX-DLV-')) {
              orderId = orderId || acc.id.slice(7);
              sourceType = 'delivery_order';
              sourceLabel = 'เดลิเวอรี่';
              sourceBadgeCls = 'bg-emerald-50 text-emerald-700 border-emerald-200';
              sourceIcon = 'bi-bicycle';
            } else if (acc.id && (acc.id.startsWith('TX-POS-') || acc.id.startsWith('TX-TRUST-'))) {
              orderId = orderId || acc.order_id ||
                ((acc.docNo && (acc.docNo.startsWith('ORD-') || acc.docNo.startsWith('MS-'))) ? acc.docNo : null) ||
                ((acc.id.length > 7 && (acc.id.slice(7).startsWith('ORD-') || acc.id.slice(7).startsWith('MS-'))) ? acc.id.slice(7) : null) ||
                ((rawDesc.match(/(?:ORD|MS)-[A-Za-z0-9_-]+/) || [null])[0]);
              sourceType = 'pos_cashier';
              sourceLabel = 'ขายหน้าร้าน POS';
              sourceBadgeCls = 'bg-sky-50 text-sky-700 border-sky-200';
              sourceIcon = 'bi-shop';
            } else if (acc.id && acc.id.startsWith('EXP-')) {
              sourceType = 'expense_db';
              sourceLabel = 'รายจ่ายร้าน';
              sourceBadgeCls = 'bg-rose-50 text-rose-700 border-rose-200';
              sourceIcon = 'bi-receipt';
            } else if (acc.id && acc.id.startsWith('RCP-')) {
              sourceType = 'receipt_db';
              sourceLabel = 'ใบเสร็จวัตถุดิบ';
              sourceBadgeCls = 'bg-orange-50 text-orange-700 border-orange-200';
              sourceIcon = 'bi-file-earmark-text';
            } else {
              const m = (acc.docNo || rawDesc).match(/(?:ORD|MS)-[A-Za-z0-9_-]+/);
              if (m) {
                orderId = orderId || m[0];
                sourceType = 'order_linked';
                sourceLabel = 'ออร์เดอร์ร้าน';
                sourceBadgeCls = 'bg-blue-50 text-blue-700 border-blue-200';
                sourceIcon = 'bi-bag-check';
              }
            }
          }

          // Cross-check deleted dailyCash deposit IDs so orphaned tx_dep_* accounting rows never pollute cash or ledger
          const depDeletedTs = [];
          const _collectDepTs = (arr) => {
            if (!Array.isArray(arr)) return;
            arr.forEach(did => {
              const dm = String(did || '').match(/^dep_[^_]+_(\d+)(?:_|$)/);
              if (dm) depDeletedTs.push(Number(dm[1]));
            });
          };
          try { _collectDepTs(JSON.parse(localStorage.getItem('pos_deleted_cash_ids') || '[]')); } catch (_) {}
          try { _collectDepTs(window.__posDeletedCashIdArray || []); } catch (_) {}
          if (acc.id && /^tx_dep_(?:out|in|fee)_(\d+)/.test(String(acc.id))) {
            const txDepM = String(acc.id).match(/^tx_dep_(?:out|in|fee)_(\d+)/);
            if (txDepM && depDeletedTs.some(dts => Math.abs(Number(txDepM[1]) - dts) <= 10)) return;
          }

          const matchedOrder = orderId ? (ordersById.get(orderId) || null) : null;

          // ซิงค์ทุกสถานะออร์เดอร์ (ยังไม่จ่าย/จ่ายแล้ว/กำลังเตรียม/ส่งมอบ/ยกเลิก/คืนเงิน) โดยคัดกรองเฉพาะส่วนที่ exclude ออกจากการคำนวณยอดรับจริงเท่านั้น
          if (matchedOrder && acc.type === 'income') {
            if (matchedOrder.excludeFromAccounting && !acc.isUnpaidPending && !acc.isCancelledOrder) return;
            if (['rejected', 'cancelled_timeout', 'cancelled'].includes(matchedOrder.status) && !acc.isCancelledOrder) return;
            if (matchedOrder.status === 'cancelled_admin' && !matchedOrder.depositSeized && !(acc.id || '').startsWith('TX-CANCEL-') && !acc.isCancelledOrder) return;
          }

          const isDepEntry = Boolean(
            acc.isDeposit ||
            acc.isInternalTransfer ||
            acc.category === 'ขึ้นเงินโอน' ||
            (acc.id && (acc.id.startsWith('tx_dep_out_') || acc.id.startsWith('tx_dep_in_')))
          );

          state.data[targetBid].tx.push({
            id: acc.id,
            orderId: orderId,
            sourceType: sourceType,
            sourceLabel: isDepEntry ? 'ขึ้นเงินโอน' : sourceLabel,
            sourceBadgeCls: isDepEntry ? 'bg-sky-50 text-sky-700 border-sky-200' : sourceBadgeCls,
            sourceIcon: isDepEntry ? 'bi-arrow-left-right' : sourceIcon,
            date: ensureCE(acc.date || new Date(acc.timestamp).toISOString().slice(0, 10)),
            category: acc.category || (acc.type === 'income' ? 'ยอดขายหน้าร้าน (POS)' : 'รายจ่าย-ทั่วไป'),
            item: acc.item || acc.desc || acc.description || (acc.extra_data && (acc.extra_data.description || acc.extra_data.desc)) || rawDesc,
            qty: 1,
            amount: Number(acc.amount !== undefined && acc.amount !== null ? acc.amount : ((acc.extra_data && acc.extra_data.amount) || 0)),
            splitCash: Number(acc.splitCash !== undefined ? acc.splitCash : ((acc.extra_data && acc.extra_data.splitCash) || 0)),
            splitTransfer: Number(acc.splitTransfer !== undefined ? acc.splitTransfer : ((acc.extra_data && acc.extra_data.splitTransfer) || 0)),
            dir: (acc.id?.startsWith('INST-TX-') || acc.category === 'ค่างวดผ่อนชำระ' || (acc.id && acc.id.startsWith('PAYROLL-')) || ['ค่าจ้าง - พนง.', 'เงินเดือน', 'เงินเดือนพนักงาน', 'KPI', 'OT', 'โบนัส'].includes(acc.category)) ? 'out' : (acc.type === 'income' ? 'in' : 'out'),
            method: acc.method || acc.paymentMethod || acc.payment_method || (acc.extra_data && (acc.extra_data.method || acc.extra_data.paymentMethod)) || (((acc.splitCash || (acc.extra_data && acc.extra_data.splitCash) || 0) > 0 && !((acc.splitTransfer || (acc.extra_data && acc.extra_data.splitTransfer) || 0) > 0)) ? 'cash' : 'transfer'),
            readonly: acc.readonly !== undefined ? Boolean(acc.readonly) : !!(orderId && matchedOrder && !['rejected', 'cancelled_timeout', 'cancelled_admin', 'cancelled'].includes(matchedOrder.status)),
            createdBy: acc.createdBy || acc.employee || 'เจ้าหน้าที่',
            employee: acc.employee || acc.createdBy || 'เจ้าหน้าที่',
            customer: acc.customer || acc.customerName || '',
            customerName: acc.customer || acc.customerName || '',
            docNo: acc.docNo || (orderId || ''),
            note: acc.note || '',
            createdAt: acc.createdAt || (acc.timestamp ? new Date(acc.timestamp).toISOString() : ''),
            timestamp: acc.timestamp || (acc.createdAt ? new Date(acc.createdAt).getTime() : 0),
            priceAdjustment: matchedOrder?.lastPriceAdjustment || null,
            isEdited: !!matchedOrder?.itemsEditedAt,
            isDeposit: isDepEntry,
            isInternalTransfer: isDepEntry,
            isAuditLog: !!acc.isAuditLog,
            isUnpaidPending: !!acc.isUnpaidPending,
            isCancelledOrder: !!acc.isCancelledOrder,
            orderStatus: acc.orderStatus || matchedOrder?.orderStatus || matchedOrder?.status || '',
            orderStatusLabel: acc.orderStatusLabel || matchedOrder?.orderStatusLabel || '',
            paymentStatus: acc.paymentStatus || matchedOrder?.paymentStatus || '',
            paymentStatusLabel: acc.paymentStatusLabel || matchedOrder?.paymentStatusLabel || '',
            queueNumber: acc.queueNumber || matchedOrder?.queueNumber || '',
            trackUrl: acc.trackUrl || matchedOrder?.trackUrl || '',
            kitchenUrl: acc.kitchenUrl || matchedOrder?.kitchenUrl || '',
            isOnline: !!acc.isOnline,
            excludeFromTotals: !!acc.excludeFromTotals,
            actualPayDate: acc.actualPayDate || null,
            payrollBreakdown: acc.payrollBreakdown || null
          });
        });
      }




      // Orders (Automatic Income fallback if not already emitted in accounting[])
      if (rawDB.orders) {
        rawDB.orders.forEach(o => {
          const targetOrdBid = (o && o.branchId && state.data[o.branchId]) ? o.branchId : currentActiveId;
          if (!state.data[targetOrdBid]) return;
          const rev = orderRevenue(o, rawDB.accounting);
          if (rev > 0) {
            const oidStr = String(o.id || '');
            const isPos = oidStr.startsWith('ORD-POS-') || oidStr.startsWith('ORD-TRUST-') || oidStr.startsWith('MS-POS-') || o.source === 'pos' || o.source === 'store';
            const sourceType = isPos ? 'pos_order' : 'online_order';
            const sourceLabel = isPos ? 'หน้าร้าน POS' : 'สั่งออนไลน์ (รับที่ร้าน)';
            const sourceBadgeCls = isPos ? 'bg-sky-50 text-sky-700 border-sky-200' : 'bg-violet-50 text-violet-700 border-violet-200';
            const sourceIcon = isPos ? 'bi-shop' : 'bi-phone';

            state.data[targetOrdBid].tx.push({
              id: 'ord_' + o.id,
              orderId: o.id,
              sourceType: sourceType,
              sourceLabel: sourceLabel,
              sourceBadgeCls: sourceBadgeCls,
              sourceIcon: sourceIcon,
              date: ensureCE(o.createdAt || o.startDate || ''),
              category: o.status === 'cancelled_admin' ? 'รายจ่าย-ทั่วไป' : (isPos ? 'ยอดขายหน้าร้าน (POS)' : 'ยอดขายออนไลน์ (รับหน้าร้าน)'),
              item: o.status === 'cancelled_admin' ? `ยกเลิกบิล — ${o.customerName} (${o.id})` : `ยอดขาย — ${o.customerName} (${o.id})`,
              qty: 1,
              amount: rev,
              dir: 'in',
              method: o.payMethod || 'transfer',
              readonly: true,
              createdBy: isPos ? (o.createdBy || o.employee || 'เจ้าหน้าที่หน้าร้าน') : 'ลูกค้าทำรายการออนไลน์',
              employee: isPos ? (o.employee || o.createdBy || 'เจ้าหน้าที่หน้าร้าน') : 'ระบบสั่งออนไลน์',
              customer: o.customerName || 'ลูกค้าออนไลน์',
              customerName: o.customerName || 'ลูกค้าออนไลน์',
              docNo: o.id || '',
              note: o.note || '',
              createdAt: o.createdAt || (o.startDate ? new Date(o.startDate).toISOString() : ''),
              timestamp: o.createdAt ? new Date(o.createdAt).getTime() : 0,
              priceAdjustment: o.lastPriceAdjustment || null,
              isEdited: !!o.itemsEditedAt
            });
          }
        });
      }

      // Rentals (Orders)
      if (rawDB.orders) {
        rawDB.orders.filter(o => o.status !== 'rejected' && o.status !== 'cancelled' && o.status !== 'cancelled_admin').forEach(o => {
          if (!state.data[o.branchId]) return;
          let finePerDay = 50;
          let names = (o.items || []).map(it => {
            const name = it.equipmentName || it.name || 'เมนูเครื่องดื่ม';
            if (it.sn && !name.includes(it.sn)) {
              return `${name} (${it.sn})`;
            }
            return name;
          });
          let equipmentName = names.join(', ') || 'เมนูเครื่องดื่ม';
          let status = 'active';
          if (o.status === 'completed' || o.status === 'returned') status = 'returned';

          // POS rentDate & dueDate are from startDate / endDate (we convert format)
          // Firebase stores '2569-06-13'. POS uses '2026-06-13'
          const toCEStr = str => {
            if (!str) return '';
            const [y, m, d] = str.split('-');
            return `${parseInt(y) - 543}-${m}-${d}`;
          };
          // order.balance/order.paymentStatus are now kept up to date for every order
          // (online or walk-in) by daily-operations.html's edit-rental modal and its
          // pickup/return confirm modals — this used to independently recompute "total -
          // deposit" for online orders on the assumption those fields were never set for
          // them, which went stale the moment staff recorded any extra payment through
          // those other screens. Trust the stored fields whenever they exist; only fall
          // back to the old deposit-only estimate for orders no payment flow has ever
          // touched at all.
          const isOnline = !!(o.customerId && o.customerId !== 'walk-in');
          const outstanding = (o.balance != null)
            ? o.balance
            : (isOnline ? Math.max(0, (o.total || 0) - (o.deposit || 0)) : 0);
          const paymentStatus = (o.paymentStatus != null)
            ? o.paymentStatus
            : (outstanding <= 0 ? 'paid' : ((o.deposit || 0) > 0 ? 'partial' : 'unpaid'));
          state.data[o.branchId].rentals.push({
            id: o.id,
            customer: o.customerName,
            customerPhone: o.customerPhone || '',
            equipmentId: o.items[0]?.sn || '',
            equipmentName: equipmentName,
            rentAmount: o.total,
            deposit: o.deposit || 0,
            rentDate: toCEStr(o.startDate),
            dueDate: toCEStr(o.endDate),
            finePerDay: finePerDay,
            status: status,
            returnedDate: o.returnedAt ? toCEStr(o.returnedAt) : null,
            method: o.payMethod || 'transfer',
            amountPaid: o.amountPaid != null ? o.amountPaid : o.total,
            paymentStatus: paymentStatus,
            balance: o.balance != null ? o.balance : 0,
            outstanding: outstanding,
            _rawItems: o.items,
            _rawStartDate: o.startDate,
            _rawEndDate: o.endDate,
            tags: o.tags || [],
            note: o.note || '',
            posHidden: o.posHidden || false,
            mode: o.mode || 'daily',
            hours: o.hours || null,
            isOnline: isOnline,
            // Who opened this booking — staff/admin name for POS-created orders, the
            // customer's own name when they booked themselves on the public website
            // (js/data.js's createOrder() already defaults createdBy to customerName there).
            createdBy: o.createdBy || (isOnline ? (o.customerName || 'ลูกค้า (เว็บไซต์)') : 'พนักงาน')
          });
        });
      }

      // Customers (from users + distinct order names)
      rawDB.users.forEach(u => {
        if (u.role === 'customer' && state.data[u.branchId]) {
          state.data[u.branchId].customers.push({
            id: u.id,
            name: u.name,
            phone: u.phone
          });
        }
      });

      // Also add walk-in customers from past orders using pre-grouped per-branch list
      Object.keys(state.data).forEach(branchId => {
        const seen = new Set(state.data[branchId].customers.map(c => c.name?.toLowerCase()));
        const branchOrders = (ordersByBranch.get(branchId) || [])
          .filter(o => o.customerName && o.customerName !== 'walk-in')
          .sort((a, b) => (b.createdAt || '').localeCompare(a.createdAt || ''));
        for (let i = 0; i < branchOrders.length; i++) {
          const o = branchOrders[i];
          const key = o.customerName.toLowerCase();
          if (!seen.has(key)) {
            seen.add(key);
            state.data[branchId].customers.push({
              id: 'pos-' + o.id,
              name: o.customerName,
              phone: o.customerPhone || ''
            });
          }
        }
      });

      setDbState(state);
    };
    useEffect(() => {
      window.addEventListener('db-ready', refresh);
      window.addEventListener('orders-refreshed', refresh);
      window.addEventListener('accounting-updated', refresh);
      if (window.getDB && window.getDB()) refresh();
      return () => {
        window.removeEventListener('db-ready', refresh);
        window.removeEventListener('orders-refreshed', refresh);
        window.removeEventListener('accounting-updated', refresh);
      };
    }, []);
    useEffect(() => {
      setDbState(prev => (prev && prev.activeId !== activeId ? { ...prev, activeId } : prev));
    }, [activeId]);

    // Functions to write back
    const setBranchData = async (activeId, patch) => {
      const rawDB = window.getDB();
      if (!rawDB) return;

      if (patch.tx) {
        const patchManualTxs = patch.tx.filter(t => !t.readonly);
        const patchManualIds = new Set(patchManualTxs.map(t => t.id));
        const currentAcct = (rawDB.accounting || []).filter(a => a.branchId === activeId);
        const existingIds = new Set(currentAcct.map(a => a.id));

        const isOrderLinkedAccounting = a => {
          if (!a) return false;
          if (a.orderId) return true;
          const id = a.id || '';
          if (id.startsWith('TX-PKP-') || id.startsWith('TX-DEP-') || id.startsWith('TX-RTN-') ||
            id.startsWith('TX-POS-BAL-') || id.startsWith('TX-ADJ-') || id.startsWith('TX-POS-') ||
            id.startsWith('TX-ONL-') || id.startsWith('TX-DLV-') || id.startsWith('ord_')) {
            return true;
          }
          const rawDesc = a.description || a.desc || a.category || '';
          if (a.docNo?.startsWith('ORD-') || rawDesc.includes('ORD-') || rawDesc.includes('MS-')) return true;
          return false;
        };

        const isProtectedSystemAccounting = a => {
          if (!a) return true;
          if (a.readonly === true) return true;
          const id = String(a.id || '');
          if (id.startsWith('EXP-') || id.startsWith('RCP-') || a.sourceType === 'expense_db' || a.sourceType === 'receipt_db') {
            return true;
          }
          if (isOrderLinkedAccounting(a)) {
            return true;
          }
          return false;
        };

        // Delete ONLY true user-created manual entries removed by user — NEVER delete DB-synced orders, expenses, or receipts!
        const currentManualAcct = currentAcct.filter(a => !isProtectedSystemAccounting(a));
        const deletedManualIds = currentManualAcct
          .filter(a => !patchManualIds.has(a.id))
          .map(a => a.id);
        if (deletedManualIds.length > 0) {
          if (typeof window.deleteAccountingEntriesBatch === 'function') {
            window.deleteAccountingEntriesBatch(deletedManualIds);
          } else if (typeof window.deleteAccountingEntry === 'function') {
            deletedManualIds.forEach(did => window.deleteAccountingEntry(did));
          }
        }

        // Batch-add brand-new manual entries atomically so concurrent requests never overwrite each other
        const newMappedEntries = [];
        patchManualTxs.forEach(newTx => {
          if (!existingIds.has(newTx.id)) {
            newMappedEntries.push({
              id: newTx.id,
              orderId: newTx.orderId || undefined,
              date: newTx.date,
              type: newTx.dir === 'in' ? 'income' : 'expense',
              amount: newTx.amount,
              description: newTx.item,
              category: newTx.category,
              method: newTx.method,
              splitCash: newTx.splitCash || 0,
              splitTransfer: newTx.splitTransfer || 0,
              branchId: activeId,
              timestamp: newTx.timestamp || (newTx.createdAt ? new Date(newTx.createdAt).getTime() : Date.now()),
              createdAt: newTx.createdAt || new Date().toISOString(),
              createdBy: newTx.employee || newTx.createdBy || 'เจ้าหน้าที่',
              employee: newTx.employee || newTx.createdBy || 'เจ้าหน้าที่',
              customer: newTx.customer || newTx.customerName || '',
              customerName: newTx.customer || newTx.customerName || '',
              docNo: newTx.docNo || '',
              note: newTx.note || '',
              isDeposit: !!(newTx.isDeposit || newTx.category === 'ขึ้นเงินโอน'),
              isInternalTransfer: !!(newTx.isInternalTransfer || newTx.isDeposit || newTx.category === 'ขึ้นเงินโอน')
            });
          }
        });
        if (newMappedEntries.length > 0) {
          if (typeof window.saveAccountingEntriesBatch === 'function') {
            window.saveAccountingEntriesBatch(newMappedEntries);
          } else if (typeof window.saveAccountingEntry === 'function') {
            newMappedEntries.forEach(entry => window.saveAccountingEntry(entry));
          }
        }
      }

      if (patch.settings) {
        window.updateDB(db => {
          if (!db.siteSettings) db.siteSettings = {};
          if (!db.siteSettings.posSettings) db.siteSettings.posSettings = {};
          db.siteSettings.posSettings[activeId] = patch.settings;
        });
      }

      refresh();
    };
    return {
      state: dbState,
      setActiveId,
      setBranchData,
      refresh
    };
  }

  function CustomModal({
    config,
    onClose
  }) {
    const {
      type,
      title,
      message,
      modalType = 'info',
      onConfirm,
      onCancel
    } = config;
    let iconClass = "bi bi-info-circle-fill text-blue-500";
    let iconBg = "bg-blue-50";
    let confirmBtnBg = c.ink;
    if (type === 'confirm') {
      iconClass = "bi bi-question-circle-fill text-amber-500";
      iconBg = "bg-amber-50";
      confirmBtnBg = c.brass;
    } else if (modalType === 'success') {
      iconClass = "bi bi-check-circle-fill text-emerald-500";
      iconBg = "bg-emerald-50";
      confirmBtnBg = c.green;
    } else if (modalType === 'warning') {
      iconClass = "bi bi-exclamation-triangle-fill text-amber-500";
      iconBg = "bg-amber-50";
      confirmBtnBg = c.brass;
    } else if (modalType === 'error' || modalType === 'danger') {
      iconClass = "bi bi-exclamation-triangle-fill text-red-500";
      iconBg = "bg-red-50";
      confirmBtnBg = c.red;
    }
    return /*#__PURE__*/React.createElement("div", {
      className: "fixed inset-0 flex items-center justify-center p-4",
      style: { zIndex: 100001 }
    }, /*#__PURE__*/React.createElement("div", {
      className: "absolute inset-0 bg-slate-900/60 backdrop-blur-sm modal-overlay-animate",
      onClick: type === 'alert' ? onConfirm : undefined
    }), /*#__PURE__*/React.createElement("div", {
      className: "relative transform overflow-hidden rounded-2xl bg-white p-6 text-left shadow-2xl transition-all sm:my-8 sm:w-full sm:max-w-md modal-card-animate",
      style: {
        fontFamily: FONT,
        backgroundColor: '#ffffff'
      }
    }, /*#__PURE__*/React.createElement("div", {
      className: "flex items-start gap-4"
    }, /*#__PURE__*/React.createElement("div", {
      className: `flex h-12 w-12 shrink-0 items-center justify-center rounded-full ${iconBg}`
    }, /*#__PURE__*/React.createElement("i", {
      className: iconClass,
      style: {
        fontSize: '24px'
      }
    })), /*#__PURE__*/React.createElement("div", {
      className: "mt-0.5 flex-1"
    }, /*#__PURE__*/React.createElement("h3", {
      className: "text-base font-semibold text-slate-900"
    }, title), /*#__PURE__*/React.createElement("div", {
      className: "mt-2"
    }, /*#__PURE__*/React.createElement("p", {
      className: "text-sm text-slate-500 whitespace-pre-line leading-relaxed"
    }, message)))), /*#__PURE__*/React.createElement("div", {
      className: "mt-6 flex justify-end gap-2.5"
    }, type === 'confirm' && /*#__PURE__*/React.createElement("button", {
      onClick: onCancel || onClose,
      className: "inline-flex items-center justify-center rounded-xl px-4 py-2 text-sm font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 transition active:scale-95"
    }, "ยกเลิก"), /*#__PURE__*/React.createElement("button", {
      onClick: onConfirm,
      className: "inline-flex items-center justify-center rounded-xl px-5 py-2 text-sm font-semibold text-white transition hover:brightness-95 active:scale-95 shadow-sm",
      style: {
        background: confirmBtnBg
      }
    }, "ตกลง"))));
  }

  /* ---------- helpers ---------- */
  function overdueInfo(r) {
    if (r.status !== "active") return {
      over: 0,
      fine: 0
    };
    const over = Math.max(0, ceDaysBetween(r.dueDate, todayISO()) - 1);
    return {
      over,
      fine: over * (r.finePerDay || 0)
    };
  }
  const STATUS_STYLE = {
    "ว่าง": {
      bg: c.greenBg,
      color: c.green
    },
    "ถูกเช่า": {
      bg: c.blueBg,
      color: c.blue
    },
    "ส่งซ่อม": {
      bg: c.brassBg,
      color: c.brass
    },
    "เสีย": {
      bg: '#fee2e2',
      color: '#991b1b'
    },
    "ไม่พร้อมใช้งาน": {
      bg: '#f1f5f9',
      color: '#475569'
    },
    "ขายไปแล้ว": {
      bg: '#e2e8f0',
      color: '#334155'
    },
    "ยังไม่ถึง": {
      bg: c.brassBg,
      color: c.brass
    },
    "ไม่ว่าง": {
      bg: '#fee2e2',
      color: '#dc2626'
    },
    "ติดคิว": {
      bg: '#fee2e2',
      color: '#dc2626'
    }
  };

  /* ---------- TRANSACTIONS ---------- */

  function Transactions({
    branch,
    setBranch,
    alert,
    confirm,
    branches,
    activeId,
    setActiveId
  }) {
    const [catCatalog, setCatCatalog] = useState(() => getActiveCategories());
    useEffect(() => {
      const syncCats = () => setCatCatalog(getActiveCategories());
      syncCats();
      let unsub = null;
      if (window.MalaFinanceKit && typeof window.MalaFinanceKit.onCategoriesChange === 'function') {
        unsub = window.MalaFinanceKit.onCategoriesChange(list => {
          if (Array.isArray(list)) setCatCatalog(list);
        });
      }
      window.addEventListener('accounting-categories-updated', syncCats);
      return () => {
        if (typeof unsub === 'function') unsub();
        window.removeEventListener('accounting-categories-updated', syncCats);
      };
    }, []);

    const [catDropdownOpen, setCatDropdownOpen] = useState(false);
    const [catSearchQuery, setCatSearchQuery] = useState("");
    const [createCatModalOpen, setCreateCatModalOpen] = useState(false);
    const [newCatName, setNewCatName] = useState("");
    const [newCatDir, setNewCatDir] = useState("out");
    const [newCatGroup, setNewCatGroup] = useState("ingredients");
    const [deleteTargetCat, setDeleteTargetCat] = useState(null);
    const catPickerRef = useRef(null);

    useEffect(() => {
      if (!catDropdownOpen) return;
      const handleOutside = e => {
        if (catPickerRef.current && !catPickerRef.current.contains(e.target)) {
          setCatDropdownOpen(false);
        }
      };
      const handleEsc = e => {
        if (e.key === 'Escape') setCatDropdownOpen(false);
      };
      document.addEventListener('mousedown', handleOutside);
      document.addEventListener('keydown', handleEsc);
      return () => {
        document.removeEventListener('mousedown', handleOutside);
        document.removeEventListener('keydown', handleEsc);
      };
    }, [catDropdownOpen]);

    const [category, setCategory] = useState(() => {
      const list = getActiveCategories();
      return (list.find(x => x.dir === 'in') || list[0] || { name: 'ยอดขายหน้าร้าน (POS)' }).name;
    });
    const [item, setItem] = useState("");
    const [amount, setAmount] = useState("");
    const [splitCash, setSplitCash] = useState("");
    const [splitTransfer, setSplitTransfer] = useState("");
    const [dir, setDir] = useState("in");
    const [method, setMethod] = useState("cash");
    const [date, setDate] = useState(todayISO());
    const [customer, setCustomer] = useState("");
    const [docNo, setDocNo] = useState("");
    const [branchName, setBranchName] = useState(() => branch?.name || (branches && branches[0]?.name) || "TRUST.");
    const [employee, setEmployee] = useState((typeof getCurrentUser === 'function' && getCurrentUser()?.name) || "แอดมินร้าน");
    const [note, setNote] = useState("");
    const [listDateFilter, _setListDateFilter] = useState(() => {
      const saved = sessionStorage.getItem('pos_tx_date_filter');
      return saved !== null ? saved : todayISO();
    });
    const setListDateFilter = val => {
      _setListDateFilter(val);
      try { sessionStorage.setItem('pos_tx_date_filter', val); } catch (e) { }
    };
    const shiftListDate = (deltaDays) => {
      const base = listDateFilter || todayISO();
      const d = new Date(base + 'T00:00:00');
      d.setDate(d.getDate() + deltaDays);
      const yyyy = d.getFullYear();
      const mm = String(d.getMonth() + 1).padStart(2, '0');
      const dd = String(d.getDate()).padStart(2, '0');
      const newDate = `${yyyy}-${mm}-${dd}`;
      setListDateFilter(newDate);
      setSelectedCashDate(newDate);
    };
    useEffect(() => {
      if (listDateFilter && typeof window.fetchSingleDateAccounting === 'function') {
        window.fetchSingleDateAccounting(listDateFilter);
      }
    }, [listDateFilter]);
    const [searchTerm, setSearchTerm] = useState("");
    const [filterDir, _setFilterDir] = useState(() => sessionStorage.getItem('pos_tx_filter_dir') || "all");
    const setFilterDir = val => {
      _setFilterDir(val);
      try { sessionStorage.setItem('pos_tx_filter_dir', val); } catch (e) { }
    };
    const [filterCat, _setFilterCat] = useState(() => sessionStorage.getItem('pos_tx_filter_cat') || "all");
    const setFilterCat = val => {
      _setFilterCat(val);
      try { sessionStorage.setItem('pos_tx_filter_cat', val); } catch (e) { }
    };
    const [filterMethod, _setFilterMethod] = useState(() => sessionStorage.getItem('pos_tx_filter_method') || "all");
    const setFilterMethod = val => {
      _setFilterMethod(val);
      try { sessionStorage.setItem('pos_tx_filter_method', val); } catch (e) { }
    };
    const [showAll, setShowAll] = useState(false);
    const [isSaving, setIsSaving] = useState(false);
    const [saveSuccess, setSaveSuccess] = useState(false);
    const [selectedDetailTx, setSelectedDetailTx] = useState(null);
    const [selectedOrderDetail, setSelectedOrderDetail] = useState(null);
    const [orderDetailSyncing, setOrderDetailSyncing] = useState(false);
    const [duplicateModalGroup, setDuplicateModalGroup] = useState(null);
    const [dismissedDuplicateKeys, setDismissedDuplicateKeys] = useState(() => new Set());

    const resolveSyncedOrderRecord = (orderId, fallbackTx) => {
      const cleanId = String(orderId || '').trim();
      const liveOrders = (typeof window.getDB === 'function' ? (window.getDB()?.orders || []) : []) || [];
      const found = liveOrders.find(o => o && (o.id === cleanId || o.queueNumber === cleanId));
      if (found) return found;
      if (fallbackTx) {
        return {
          id: cleanId || fallbackTx.docNo || fallbackTx.id,
          queueNumber: fallbackTx.queueNumber || '',
          branchName: fallbackTx.branchName || 'TRUST.',
          customerName: fallbackTx.customerName || fallbackTx.customer || 'ลูกค้า',
          customerPhone: '',
          createdAt: fallbackTx.createdAt || '',
          createdTimeLabel: fallbackTx.createdAt ? new Date(fallbackTx.createdAt).toLocaleTimeString('th-TH', { hour: '2-digit', minute: '2-digit' }) + ' น.' : '',
          orderStatus: fallbackTx.orderStatus || (fallbackTx.isCancelledOrder ? 'cancelled' : (fallbackTx.isUnpaidPending ? 'pending' : 'completed')),
          orderStatusLabel: fallbackTx.orderStatusLabel || (fallbackTx.isCancelledOrder ? 'ยกเลิก / คืนเงิน' : (fallbackTx.isUnpaidPending ? 'รอชำระเงิน / รอดำเนินการ' : 'ส่งมอบเรียบร้อยแล้ว')),
          paymentStatus: fallbackTx.paymentStatus || (fallbackTx.isUnpaidPending ? 'unpaid' : 'paid'),
          paymentStatusLabel: fallbackTx.paymentStatusLabel || (fallbackTx.isUnpaidPending ? 'ยังไม่ชำระ' : 'ชำระเงินแล้ว'),
          payMethod: fallbackTx.method || 'transfer',
          total: fallbackTx.amount || 0,
          subtotal: fallbackTx.amount || 0,
          discount: 0,
          couponCode: '',
          sourceLabel: fallbackTx.sourceLabel || 'สั่งออนไลน์',
          pickupTime: fallbackTx.note || '',
          notes: fallbackTx.note || '',
          trackUrl: fallbackTx.trackUrl || '',
          kitchenUrl: fallbackTx.kitchenUrl || '',
          isUnpaidPending: !!fallbackTx.isUnpaidPending,
          isCancelled: !!fallbackTx.isCancelledOrder,
          items: [{
            name: fallbackTx.item || 'รายการออร์เดอร์',
            qty: fallbackTx.qty || 1,
            total: fallbackTx.amount || 0,
            options: ''
          }]
        };
      }
      return null;
    };

    const syncOrderDetailById = async (orderId, fallbackTx) => {
      if (!orderId) return;
      setOrderDetailSyncing(true);
      try {
        if (window.MalaFinanceKit && typeof window.MalaFinanceKit.refreshSyncNow === 'function') {
          await window.MalaFinanceKit.refreshSyncNow();
        }
        const refreshed = resolveSyncedOrderRecord(orderId, fallbackTx);
        if (refreshed) {
          setSelectedOrderDetail(refreshed);
        }
        setSelectedDetailTx(prev => {
          if (!prev || prev.orderId !== orderId || !refreshed) return prev;
          const isPaidNow = refreshed.paymentStatus === 'paid' && !refreshed.isCancelled && !refreshed.isRefunded;
          return {
            ...prev,
            isUnpaidPending: !isPaidNow && !refreshed.isCancelled && !refreshed.isRefunded,
            isCancelledOrder: Boolean(refreshed.isCancelled || refreshed.isRefunded),
            excludeFromTotals: !isPaidNow,
            orderStatus: refreshed.orderStatus || refreshed.status || prev.orderStatus,
            orderStatusLabel: refreshed.orderStatusLabel || prev.orderStatusLabel,
            paymentStatus: refreshed.paymentStatus || prev.paymentStatus,
            paymentStatusLabel: refreshed.paymentStatusLabel || prev.paymentStatusLabel,
            trackUrl: refreshed.trackUrl || prev.trackUrl,
            kitchenUrl: refreshed.kitchenUrl || prev.kitchenUrl
          };
        });
      } finally {
        setOrderDetailSyncing(false);
      }
    };

    useEffect(() => {
      window.__openCafeOrderDetailModal = (orderId, initialOrd, txHint) => {
        const rec = initialOrd || resolveSyncedOrderRecord(orderId, txHint);
        if (rec) {
          setSelectedOrderDetail(rec);
        }
        syncOrderDetailById(orderId, txHint);
      };
      return () => {
        if (window.__openCafeOrderDetailModal) {
          delete window.__openCafeOrderDetailModal;
        }
      };
    }, []);

    const branchTxList = branch?.tx || [];

    const resolveCatDir = name => {
      const target = String(name || '').trim();
      const found = catCatalog.find(x => x.name === target) || catCatalog.find(x => x.name.toLowerCase() === target.toLowerCase());
      return found ? found.dir : catDir(target);
    };

    const handleSetDir = (newDir) => {
      setDir(newDir);
      const currentCatDir = resolveCatDir(category);
      if (currentCatDir !== newDir) {
        const matchingCat = catCatalog.find(x => x.dir === newDir) || CATEGORIES.find(x => x.dir === newDir);
        if (matchingCat) setCategory(matchingCat.name);
      }
    };

    const handleSelectCategory = (catName) => {
      setCategory(catName);
      setDir(resolveCatDir(catName));
    };

    const handleSaveNewCategory = () => {
      const cleanName = newCatName.trim();
      if (!cleanName) {
        if (typeof alert === 'function') {
          alert('กรุณาระบุชื่อรายการ', 'โปรดกรอกชื่อหมวดหมู่หรือรายการที่ต้องการสร้าง');
        }
        return;
      }
      let added = null;
      if (window.MalaFinanceKit && typeof window.MalaFinanceKit.addCategory === 'function') {
        added = window.MalaFinanceKit.addCategory({
          name: cleanName,
          dir: newCatDir,
          group: newCatDir === 'in' ? 'income' : newCatGroup
        });
      }
      const nextName = added?.name || cleanName;
      setCreateCatModalOpen(false);
      setNewCatName("");
      setCatDropdownOpen(false);
      setCategory(nextName);
      setDir(newCatDir);
      if (typeof window.showToast === 'function') {
        window.showToast(`เพิ่มรายการ "${nextName}" เรียบร้อยแล้ว`, 'success');
      }
    };

    const handleConfirmDeleteCategory = () => {
      if (!deleteTargetCat || !deleteTargetCat.name) {
        setDeleteTargetCat(null);
        return;
      }
      const deletedName = deleteTargetCat.name;
      if (window.MalaFinanceKit && typeof window.MalaFinanceKit.deleteCategory === 'function') {
        window.MalaFinanceKit.deleteCategory(deletedName);
      }
      const remaining = getActiveCategories().filter(c => c.name.toLowerCase() !== deletedName.toLowerCase());
      if (category && category.toLowerCase() === deletedName.toLowerCase()) {
        const fallback = remaining.find(c => c.dir === dir) || remaining[0];
        if (fallback) {
          setCategory(fallback.name);
          setDir(fallback.dir);
        }
      }
      if (filterCat === deletedName) {
        setFilterCat('all');
      }
      setDeleteTargetCat(null);
      if (typeof window.showToast === 'function') {
        window.showToast(`ลบรายการ "${deletedName}" ออกจากตัวเลือกแล้ว`, 'info');
      }
    };

    const customerSuggestions = useMemo(() => {
      const set = new Set();
      branchTxList.forEach(t => {
        const name = (t.customer || t.customerName || '').trim();
        if (name) set.add(name);
      });
      if (typeof window !== 'undefined' && window.getDB) {
        const raw = window.getDB();
        (raw?.customers || []).forEach(c => {
          if (c && c.name) set.add(c.name.trim());
        });
        (raw?.orders || []).forEach(o => {
          if (o && o.customerName) set.add(o.customerName.trim());
        });
      }
      return Array.from(set).slice(0, 60);
    }, [branchTxList]);

    // ── Daily Cash Drawer State & Resilient Storage ──
    const mergeDailyCashRecords = (listA, listB) => {
      const map = new Map();
      (listA || []).forEach(r => { if (r && r.id) map.set(r.id, r); });
      (listB || []).forEach(r => {
        if (r && r.id) {
          const existing = map.get(r.id);
          if (!existing || (r.recordedAt && (!existing.recordedAt || r.recordedAt >= existing.recordedAt))) {
            map.set(r.id, { ...(existing || {}), ...r });
          }
        }
      });
      return Array.from(map.values()).sort((a, b) => (b.date || '').localeCompare(a.date || ''));
    };

    const getLocalDailyCash = () => {
      try {
        const primary = JSON.parse(localStorage.getItem('pos_daily_cash_records') || '[]');
        const backup = JSON.parse(localStorage.getItem('pos_daily_cash_backup') || '[]');
        return mergeDailyCashRecords(primary, backup);
      } catch (e) {
        try {
          return JSON.parse(localStorage.getItem('pos_daily_cash_backup') || '[]');
        } catch (err) {
          return [];
        }
      }
    };

    const setLocalDailyCash = (list) => {
      try {
        if (Array.isArray(list)) {
          localStorage.setItem('pos_daily_cash_records', JSON.stringify(list));
          localStorage.setItem('pos_daily_cash', JSON.stringify(list));
          if (list.length > 0) {
            localStorage.setItem('pos_daily_cash_backup', JSON.stringify(list));
          } else {
            localStorage.removeItem('pos_daily_cash_backup');
          }
          window.__posDailyCashSnapshot = list;
          window.__posDailyCashLoaded = true;
        }
      } catch (e) { }
    };

    const [dailyCashList, setDailyCashList] = useState(() => getLocalDailyCash());
    useEffect(() => {
      if (!window.MalaFinanceKit || typeof window.MalaFinanceKit.onChange !== 'function') return;
      return window.MalaFinanceKit.onChange((_dbNext, meta) => {
        if (meta && (meta.reason === 'live-sync' || meta.reason === 'trust-boot' || String(meta.reason || '').startsWith('settings:'))) {
          try { setDailyCashList(getLocalDailyCash()); } catch (_) {}
          try {
            const locDel = JSON.parse(localStorage.getItem('pos_deleted_cash_ids') || '[]');
            if (Array.isArray(locDel)) setDeletedCashIdSet(new Set(locDel.map(String)));
          } catch (_) {}
        }
      });
    }, []);
    const [showCashHistoryModal, setShowCashHistoryModal] = useState(false);
    const [historyBranchFilter, setHistoryBranchFilter] = useState('all');
    const [historyMonthFilter, setHistoryMonthFilter] = useState('');
    const [selectedCashDate, setSelectedCashDate] = useState(() => todayISO());
    const [actualCashInput, setActualCashInput] = useState('');
    const [actualCashNote, setActualCashNote] = useState('');
    const [isDirtyCash, setIsDirtyCash] = useState(false);
    const [isSavingCash, setIsSavingCash] = useState(false);
    const [saveSuccessTick, setSaveSuccessTick] = useState(false);

    // Cash Deposits ("บันทึกรายการขึ้นเงินสด")
    const getLocalDeposits = () => {
      try { return JSON.parse(localStorage.getItem('pos_cash_deposits') || '[]'); } catch (e) { return []; }
    };
    const setLocalDeposits = (list) => {
      try {
        const clean = Array.isArray(list) ? list : [];
        localStorage.setItem('pos_cash_deposits', JSON.stringify(clean));
        if (clean.length > 0) {
          localStorage.setItem('pos_cash_deposits_backup', JSON.stringify(clean));
        } else {
          localStorage.removeItem('pos_cash_deposits_backup');
        }
      } catch (e) { }
      try {
        window.__posDepositsSnapshot = Array.isArray(list) ? list : [];
        window.__posDepositsLoaded = true;
        setTimeout(() => {
          try { window.dispatchEvent(new CustomEvent('pos-deposits-changed', { detail: window.__posDepositsSnapshot })); } catch (e) { }
        }, 0);
      } catch (e) { }
    };
    const [depositsList, setDepositsList] = useState(() => {
      const init = getLocalDeposits();
      try { window.__posDepositsSnapshot = init; } catch (e) { }
      return init;
    });
    useEffect(() => {
      if (!window.MalaFinanceKit || typeof window.MalaFinanceKit.onChange !== 'function') return;
      return window.MalaFinanceKit.onChange((_dbNext, meta) => {
        if (meta && (meta.reason === 'live-sync' || meta.reason === 'trust-boot' || String(meta.reason || '').startsWith('settings:'))) {
          try {
            const nextDeps = getLocalDeposits();
            window.__posDepositsSnapshot = nextDeps;
            setDepositsList(nextDeps);
          } catch (_) {}
        }
      });
    }, []);
    const [depositCashInput, setDepositCashInput] = useState('');
    const [depositCashNote, setDepositCashNote] = useState('');
    const [isSavingDeposit, setIsSavingDeposit] = useState(false);
    const [depositSuccessTick, setDepositSuccessTick] = useState(false);
    const [showAllDepositHistory, setShowAllDepositHistory] = useState(false);
    const [deletedCashIdSet, setDeletedCashIdSet] = useState(() => {
      const s = new Set();
      try {
        const local = JSON.parse(localStorage.getItem('pos_deleted_cash_ids') || '[]');
        if (Array.isArray(local)) local.forEach(id => s.add(String(id)));
      } catch (_) {}
      return s;
    });
    const [showDepositModal, setShowDepositModal] = useState(false);
    const [depositModalStep, setDepositModalStep] = useState('confirm'); // 'confirm' | 'keypad'
    const [depositModalAmt, setDepositModalAmt] = useState('');
    const [depositModalNote, setDepositModalNote] = useState('');
    const [depositFeeInput, setDepositFeeInput] = useState('0');
    const [depositKeypadTarget, setDepositKeypadTarget] = useState('fee'); // 'fee' | 'amount'
    const [showDepositKeypad, setShowDepositKeypad] = useState(true);
    const [dailyCashSynced, setDailyCashSynced] = useState(false);
    const [cashReminderPopup, setCashReminderPopup] = useState(null);
    const ackOpenReminderKeyRef = useRef('');
    const lastCashSelectionRef = useRef('');

    // Sync deposits & daily cash from Laravel VPS (single-source/fallback) and Firestore (when available)
    const _normalizeVpsDailyCashRow = (raw) => {
      if (!raw || typeof raw !== 'object') return null;
      const ex = (raw.extra_data && typeof raw.extra_data === 'object') ? raw.extra_data : {};
      return {
        ...raw,
        ...ex,
        id: String(raw.id || ex.id || ''),
        date: ex.date || raw.date || '',
        branchId: ex.branchId || raw.branchId || raw.branch_id || '',
        type: ex.type || raw.type || '',
        status: ex.status || raw.status || '',
        deleted: Boolean(ex.deleted || raw.deleted || (ex.type || raw.type) === 'deleted' || (ex.status || raw.status) === 'deleted')
      };
    };

    const _getPosDeletedCashIds = async () => {
      const set = new Set();
      try {
        const local = JSON.parse(localStorage.getItem('pos_deleted_cash_ids') || '[]');
        if (Array.isArray(local)) local.forEach(id => set.add(String(id)));
      } catch (_) {}
      if (typeof window.ckVpsSettingsGet === 'function') {
        try {
          const remote = await window.ckVpsSettingsGet('pos_deleted_ids');
          const arr = remote && Array.isArray(remote.dailyCash) ? remote.dailyCash : [];
          arr.forEach(id => set.add(String(id)));
        } catch (_) {}
      }
      return set;
    };

    const _markPosCashDeletedId = async (recId) => {
      const idStr = String(recId || '');
      if (!idStr) return;
      let nextDeletedArr = [];
      setDeletedCashIdSet(prev => {
        const next = new Set(prev);
        next.add(idStr);
        nextDeletedArr = Array.from(next).slice(-1000);
        try { window.__posDeletedCashIdArray = nextDeletedArr; } catch (_) {}
        return next;
      });
      try {
        const local = JSON.parse(localStorage.getItem('pos_deleted_cash_ids') || '[]');
        const arr = Array.isArray(local) ? local.map(String) : [];
        if (!arr.includes(idStr)) arr.push(idStr);
        nextDeletedArr = arr.slice(-1000);
        localStorage.setItem('pos_deleted_cash_ids', JSON.stringify(nextDeletedArr));
      } catch (_) {}
      if (typeof window.ckVpsSettingsSet === 'function') {
        try {
          await window.ckVpsSettingsSet('pos_deleted_cash_ids', nextDeletedArr);
        } catch (_) {}
      }
    };

    useEffect(() => {
      let active = true;
      (async () => {
        try {
          const [serverShifts, serverDeposits, delSet] = await Promise.all([
            typeof window.ckVpsSettingsGet === 'function' ? window.ckVpsSettingsGet('pos_daily_cash_records').catch(() => null) : Promise.resolve(null),
            typeof window.ckVpsSettingsGet === 'function' ? window.ckVpsSettingsGet('pos_cash_deposits').catch(() => null) : Promise.resolve(null),
            _getPosDeletedCashIds()
          ]);
          if (!active) return;
          if (delSet && delSet.size > 0) {
            const arr = Array.from(delSet);
            try {
              localStorage.setItem('pos_deleted_cash_ids', JSON.stringify(arr.slice(-1000)));
              window.__posDeletedCashIdArray = arr;
            } catch (_) {}
            setDeletedCashIdSet(new Set(delSet));
          }
          if (Array.isArray(serverDeposits)) {
            const cleanDeps = serverDeposits.filter(r => r && r.id && !r.deleted && r.type !== 'deleted' && !delSet.has(String(r.id)))
              .sort((a, b) => (b.recordedAt || b.date || '').localeCompare(a.recordedAt || a.date || ''));
            setDepositsList(cleanDeps);
            setLocalDeposits(cleanDeps);
          }
          if (Array.isArray(serverShifts)) {
            const cleanShifts = serverShifts.filter(r => r && r.id && !r.deleted && r.type !== 'deleted' && !delSet.has(String(r.id)))
              .sort((a, b) => (b.date || '').localeCompare(a.date || ''));
            setDailyCashList(cleanShifts);
            setLocalDailyCash(cleanShifts);
          }
        } catch (e) {
          console.warn('Trust daily-cash init sync warning:', e && e.message);
        } finally {
          if (active) setDailyCashSynced(true);
        }
      })();
      return () => { active = false; };
    }, []);

    // Sync deposits from Firestore daily_cash_records where type == deposit_transfer
    useEffect(() => {
      const fbAvail = typeof window.ckIsFirebaseAvailable === 'function' ? window.ckIsFirebaseAvailable() : !!window.firestoreDB;
      if (fbAvail && window.firestoreDB) {
        try {
          const unsub = window.firestoreDB.collection('daily_cash_records')
            .where('type', '==', 'deposit_transfer')
            .onSnapshot(async snap => {
              if (snap) {
                const delSet = await _getPosDeletedCashIds();
                const recs = snap.docs.map(d => Object.assign({ id: d.id }, d.data()))
                  .filter(r => !r.deleted && r.type !== 'deleted' && !delSet.has(String(r.id)));
                setDepositsList(prev => {
                  const map = new Map();
                  (prev || []).forEach(r => r && r.id && !delSet.has(String(r.id)) && map.set(r.id, r));
                  recs.forEach(r => r && r.id && map.set(r.id, r));
                  const merged = Array.from(map.values()).sort((a, b) => (b.recordedAt || b.date || '').localeCompare(a.recordedAt || a.date || ''));
                  setLocalDeposits(merged);
                  return merged;
                });
              }
            }, err => {
              if (typeof window.ckIsFirebaseCutoffError === 'function' && window.ckIsFirebaseCutoffError(err)) {
                window.ckTripFirebaseBreaker?.(err, 'pos.deposits');
              }
              console.warn('Deposits listener warning:', err);
            });
          return () => unsub();
        } catch (e) { }
      }
    }, []);

    // Sync from Firestore chao-klong-pro/daily_cash & daily_cash_records collection
    useEffect(() => {
      const fbAvail = typeof window.ckIsFirebaseAvailable === 'function' ? window.ckIsFirebaseAvailable() : !!window.firestoreDB;
      if (fbAvail && window.firestoreDB) {
        const unsub = window.firestoreDB.collection('chao-klong-pro').doc('daily_cash').onSnapshot(async snap => {
          if (snap && snap.exists) {
            const data = snap.data();
            if (Array.isArray(data.records) && data.records.length > 0) {
              setDailyCashList(prev => {
                const merged = mergeDailyCashRecords(prev, data.records);
                setLocalDailyCash(merged);
                return merged;
              });
              return;
            }
          }
          // If aggregated doc is missing or empty, auto-recover from individual docs
          try {
            const colSnap = await window.firestoreDB.collection('daily_cash_records').get();
            if (colSnap && !colSnap.empty) {
              const delSet = await _getPosDeletedCashIds();
              const colRecords = colSnap.docs.map(d => d.data())
                .filter(r => r && !r.deleted && r.type !== 'deleted' && r.type !== 'deposit_transfer' && !delSet.has(String(r.id)));
              setDailyCashList(prev => {
                const merged = mergeDailyCashRecords(prev, colRecords);
                setLocalDailyCash(merged);
                return merged;
              });
            }
          } catch (e) { }
        }, err => {
          if (typeof window.ckIsFirebaseCutoffError === 'function' && window.ckIsFirebaseCutoffError(err)) {
            window.ckTripFirebaseBreaker?.(err, 'pos.daily_cash');
          }
          console.warn('daily_cash listener warning:', err);
        });
        return () => unsub();
      }
    }, []);

    const isSingleStore = !branches || branches.length <= 1;
    const singleStoreName = (branches && branches[0]?.name) || branch?.name || 'TRUST.';
    const curBranchId = activeId || branch?.id || (branches && branches[0]?.id) || 'trust';
    const branchObj = (branches || []).find(b => b.id === curBranchId);
    const curBranchLabel = branchObj?.name || branch?.name || singleStoreName;

    useEffect(() => {
      setBranchName(curBranchLabel);
    }, [activeId, curBranchLabel]);

    const deletedDepositTimestamps = useMemo(() => {
      const tsList = [];
      const collect = (id) => {
        const m = String(id || '').match(/^dep_[^_]+_(\d+)(?:_|$)/);
        if (m) tsList.push(Number(m[1]));
      };
      deletedCashIdSet.forEach(collect);
      (dailyCashList || []).forEach(r => { if (r && (r.deleted || r.type === 'deleted')) collect(r.id); });
      (depositsList || []).forEach(r => { if (r && (r.deleted || r.type === 'deleted')) collect(r.id); });
      return tsList;
    }, [deletedCashIdSet, dailyCashList, depositsList]);

    const _isOrphanDepositTx = (t) => {
      if (!t || !deletedDepositTimestamps.length) return false;
      const m = String(t.id || '').match(/^tx_dep_(?:out|in|fee)_(\d+)/);
      if (!m) return false;
      const txTs = Number(m[1]);
      return deletedDepositTimestamps.some(dts => Math.abs(txTs - dts) <= 10);
    };

    const _isInternalDepositTx = (t) => {
      if (!t) return false;
      const id = String(t.id || '');
      return Boolean(
        t.isDeposit ||
        t.isInternalTransfer ||
        t.category === 'ขึ้นเงินโอน' ||
        id.startsWith('tx_dep_out_') ||
        id.startsWith('tx_dep_in_')
      );
    };

    const activeBranchTxList = useMemo(
      () => branchTxList.filter(t => !_isOrphanDepositTx(t)),
      [branchTxList, deletedDepositTimestamps]
    );

    const targetDateStr = selectedCashDate || todayISO();
    const targetTx = useMemo(() => activeBranchTxList.filter(t => t.date === targetDateStr), [activeBranchTxList, targetDateStr]);

    // Helper to shift selectedCashDate by delta days (e.g. -1 for prev day, +1 for next day)
    const shiftCashDate = (deltaDays) => {
      try {
        const parts = (targetDateStr || todayISO()).split('-');
        const cur = new Date(Number(parts[0]), Number(parts[1]) - 1, Number(parts[2]));
        cur.setDate(cur.getDate() + deltaDays);
        const yyyy = cur.getFullYear();
        const mm = String(cur.getMonth() + 1).padStart(2, '0');
        const dd = String(cur.getDate()).padStart(2, '0');
        const newD = `${yyyy}-${mm}-${dd}`;
        setSelectedCashDate(newD);
        setListDateFilter(newD);
      } catch (e) { }
    };

    // Find previous latest record for this branch before targetDateStr (continuous carryover across months too)
    const pastBranchRecords = useMemo(() => {
      return (dailyCashList || [])
        .filter(r => !r.deleted && r.type !== 'deleted'
          && !deletedCashIdSet.has(String(r.id || ''))
          && (r.branchId === curBranchId || r.branchName === curBranchLabel || r.id?.includes(`_${curBranchId}`))
          && r.date && r.date < targetDateStr
        )
        .sort((a, b) => (b.date || '').localeCompare(a.date || ''));
    }, [dailyCashList, deletedCashIdSet, curBranchId, curBranchLabel, targetDateStr]);

    const _getTxCashOut = t => {
      if (!t || t.dir !== 'out') return 0;
      if (t.method === 'split') return Math.max(0, Number(t.splitCash) || 0);
      if (t.method === 'cash' || !t.method || ((t.splitCash || 0) > 0 && !((t.splitTransfer || 0) > 0))) {
        return Math.max(0, Number(t.splitCash || t.amount) || 0);
      }
      return 0;
    };

    const yesterdayRecord = pastBranchRecords[0] || null;

    // Continuous closing-cash carryover (includes any skipped gap days between prev saved record and targetDateStr)
    const yesterdayCash = useMemo(() => {
      const baseCash = yesterdayRecord ? Number(yesterdayRecord.actualCash || 0) : 0;
      const prevDate = yesterdayRecord ? (yesterdayRecord.date || '') : '';
      const gapTx = activeBranchTxList.filter(t =>
        !t.excludeFromTotals && !t.isAuditLog && t.date && t.date < targetDateStr && (!prevDate || t.date > prevDate)
      );
      const gapInAmt = gapTx
        .filter(t => t.dir === 'in' && !_isInternalDepositTx(t) && (t.method === 'cash' || (t.method === 'split' && (t.splitCash || 0) > 0) || ((t.splitCash || 0) > 0)))
        .reduce((sum, t) => sum + (t.method === 'split' ? (t.splitCash || 0) : (t.splitCash || t.amount)), 0);
      const gapOutNonDep = gapTx
        .filter(t => t.dir === 'out' && !_isInternalDepositTx(t))
        .reduce((sum, t) => sum + _getTxCashOut(t), 0);
      const gapOutDepTx = gapTx
        .filter(t => t.dir === 'out' && _isInternalDepositTx(t) && (t.method === 'cash' || !t.method))
        .reduce((sum, t) => sum + t.amount, 0);
      const _depNetTransferAmt = d => {
        if (!d) return 0;
        if (d.netTransferAmount != null) return Math.max(0, Number(d.netTransferAmount) || 0);
        return Math.max(0, (Number(d.amount) || 0) - (Number(d.feeAmount) || 0));
      };
      const gapDepList = (depositsList || [])
        .filter(d => !d.deleted && !deletedCashIdSet.has(String(d.id || ''))
          && (d.branchId === curBranchId || d.branchName === curBranchLabel || d.id?.includes(`_${curBranchId}`))
          && d.date && d.date < targetDateStr && (!prevDate || d.date > prevDate))
        .reduce((sum, d) => sum + _depNetTransferAmt(d), 0);
      return Math.max(0, baseCash + gapInAmt - gapOutNonDep - Math.max(gapDepList, gapOutDepTx));
    }, [yesterdayRecord, activeBranchTxList, depositsList, deletedCashIdSet, curBranchId, curBranchLabel, targetDateStr]);
    const yesterdayDateStr = yesterdayRecord ? yesterdayRecord.date : '';

    // Deposits for target date (active branch & active non-deleted)
    const activeDepositsList = useMemo(() => {
      return (depositsList || []).filter(d => d && d.id && !d.deleted && d.type !== 'deleted' && !deletedCashIdSet.has(String(d.id)));
    }, [depositsList, deletedCashIdSet]);

    const dayDeposits = useMemo(() => {
      return activeDepositsList.filter(d =>
        (d.branchId === curBranchId || d.branchName === curBranchLabel || d.id?.includes(`_${curBranchId}`)) &&
        d.date === targetDateStr
      ).sort((a, b) => (b.recordedAt || '').localeCompare(a.recordedAt || ''));
    }, [activeDepositsList, curBranchId, curBranchLabel, targetDateStr]);

    const _depNetVal = d => (d && d.netTransferAmount != null) ? Math.max(0, Number(d.netTransferAmount) || 0) : Math.max(0, (Number(d?.amount) || 0) - (Number(d?.feeAmount) || 0));
    const dayTotalDeposits = useMemo(() => dayDeposits.reduce((sum, d) => sum + (Number(d.amount) || 0), 0), [dayDeposits]);
    const dayTotalNetDeposits = useMemo(() => dayDeposits.reduce((sum, d) => sum + _depNetVal(d), 0), [dayDeposits]);
    const dayTotalFees = useMemo(() => dayDeposits.reduce((sum, d) => sum + Math.max(0, Number(d.feeAmount) || 0), 0), [dayDeposits]);

    // Calculate operating cash movements for selected date (excluding internal ขึ้นเงินโอน transfer entries)
    const targetInCashAmt = useMemo(() => targetTx.filter(t => !t.excludeFromTotals && !t.isAuditLog && !_isInternalDepositTx(t) && t.dir === 'in' && (t.method === 'cash' || (t.method === 'split' && (t.splitCash || 0) > 0) || ((t.splitCash || 0) > 0))).reduce((sum, t) => sum + (t.method === 'split' ? (t.splitCash || 0) : (t.splitCash || t.amount)), 0), [targetTx]);
    const targetOutCashItems = useMemo(() => {
      return targetTx
        .filter(t => !t.excludeFromTotals && !t.isAuditLog && !_isInternalDepositTx(t) && t.dir === 'out')
        .map(t => ({
          id: t.id,
          item: t.item || t.category || 'รายจ่ายเงินสด',
          category: t.category || '',
          cashOut: _getTxCashOut(t),
          isSplit: t.method === 'split',
          totalAmount: Number(t.amount) || 0
        }))
        .filter(x => x.cashOut > 0);
    }, [targetTx]);
    const targetOutCashAmt = useMemo(() => targetOutCashItems.reduce((sum, x) => sum + x.cashOut, 0), [targetOutCashItems]);

    const txOutDeposits = useMemo(() => targetTx.filter(t => t.dir === 'out' && (t.method === 'cash' || !t.method) && _isInternalDepositTx(t)).reduce((sum, t) => sum + t.amount, 0), [targetTx]);
    const effectiveDayNetDeposits = Math.max(dayTotalNetDeposits, txOutDeposits);
    const effectiveDayDeposits = Math.max(dayTotalDeposits, txOutDeposits);

    const systemEstimatedCash = Math.max(0, yesterdayCash + targetInCashAmt - targetOutCashAmt - effectiveDayNetDeposits);

    // Find selected date's saved record
    const todaySavedRecord = (dailyCashList || []).find(r =>
      !r.deleted && !deletedCashIdSet.has(String(r.id || '')) &&
      (r.branchId === curBranchId || r.branchName === curBranchLabel || r.id === `dcr_${targetDateStr}_${curBranchId}`) && r.date === targetDateStr
    );

    // Init or update input when branch changes or selected date's record updates (never overwrite unsaved cashier input on background sync)
    useEffect(() => {
      const selKey = `${curBranchId}|${targetDateStr}`;
      const selChanged = lastCashSelectionRef.current !== selKey;
      if (selChanged) {
        lastCashSelectionRef.current = selKey;
      } else if (isDirtyCash) {
        return;
      }
      if (todaySavedRecord) {
        setActualCashInput(String(todaySavedRecord.actualCash != null ? todaySavedRecord.actualCash : ''));
        setActualCashNote(todaySavedRecord.note || '');
        setIsDirtyCash(false);
      } else {
        setActualCashInput(systemEstimatedCash > 0 ? String(systemEstimatedCash) : '0');
        setActualCashNote('');
        setIsDirtyCash(false);
      }
    }, [todaySavedRecord?.actualCash, todaySavedRecord?.note, todaySavedRecord?.recordedAt, curBranchId, targetDateStr, systemEstimatedCash]);

    const isLastDayOfMonthISO = (isoStr) => {
      if (!isoStr || isoStr.length < 10) return false;
      const [yy, mm, dd] = isoStr.slice(0, 10).split('-').map(Number);
      if (!yy || !mm || !dd) return false;
      return dd === new Date(yy, mm, 0).getDate();
    };

    const enteredCashNum = parseFloat(actualCashInput) || 0;
    const cashDiff = enteredCashNum - systemEstimatedCash;
    const todayNetCash = targetInCashAmt - targetOutCashAmt;
    const totalAccumulatedCash = todaySavedRecord
      ? Number(todaySavedRecord.actualCash != null ? todaySavedRecord.actualCash : systemEstimatedCash)
      : (isDirtyCash && !isNaN(enteredCashNum) ? enteredCashNum : systemEstimatedCash);
    const currentDrawerCashRounded = Math.round(Math.max(systemEstimatedCash, totalAccumulatedCash));
    const isTargetEndOfMonth = isLastDayOfMonthISO(targetDateStr);
    const cashExceedsLimitNoDeposit = currentDrawerCashRounded > 3000 && effectiveDayDeposits <= 0;
    const endOfMonthNoDeposit = isTargetEndOfMonth && currentDrawerCashRounded > 0 && effectiveDayDeposits <= 0;
    const shouldAlertDeposit = cashExceedsLimitNoDeposit || endOfMonthNoDeposit;

    // Trigger 1: Auto-popup reminder when opening page / switching branch or date if cash > 3000 or end-of-month without deposit
    useEffect(() => {
      if (!dailyCashSynced || showDepositModal || !shouldAlertDeposit) return;
      const reasonKind = (cashExceedsLimitNoDeposit && endOfMonthNoDeposit)
        ? 'both'
        : (endOfMonthNoDeposit ? 'eom' : 'over3000');
      const remKey = `${curBranchId}|${targetDateStr}|${reasonKind}`;
      if (ackOpenReminderKeyRef.current === remKey) return;
      ackOpenReminderKeyRef.current = remKey;
      setCashReminderPopup({
        reason: reasonKind,
        amount: currentDrawerCashRounded,
        date: targetDateStr,
        branchLabel: curBranchLabel
      });
    }, [dailyCashSynced, showDepositModal, shouldAlertDeposit, cashExceedsLimitNoDeposit, endOfMonthNoDeposit, curBranchId, curBranchLabel, targetDateStr, currentDrawerCashRounded]);

    // Check user admin role
    const curUser = typeof getCurrentUser === 'function' ? getCurrentUser() : null;
    const isUserAdmin = Boolean(
      curUser && (
        curUser.role === 'admin' ||
        curUser.role === 'super_admin' ||
        curUser.role === 'superadmin' ||
        curUser.role === 'owner'
      )
    );

    // Step 1 trigger: open confirmation popup (commit happens ONLY after clicking green "เรียบร้อย" in Step 2)
    const handleOpenDepositModal = (overrideAmt) => {
      const rawVal = overrideAmt != null ? overrideAmt : (depositCashInput || (totalAccumulatedCash > 0 ? String(Math.round(totalAccumulatedCash)) : String(Math.round(systemEstimatedCash))));
      const depAmt = parseFloat(rawVal);
      if (isNaN(depAmt) || depAmt <= 0) {
        if (typeof alert === 'function') alert('กรุณาระบุจำนวนเงิน', 'กรุณากรอกยอดเงินที่นำไปขึ้นเงินโอนให้ถูกต้อง (มากกว่า 0 บาท)');
        else window.alert('กรุณากรอกยอดเงินที่นำไปขึ้นเงินโอนให้ถูกต้อง (มากกว่า 0 บาท)');
        return;
      }
      setDepositModalAmt(String(Math.round(depAmt * 100) / 100));
      setDepositModalNote((depositCashNote || '').trim());
      setDepositFeeInput('0');
      setDepositKeypadTarget('fee');
      setShowDepositKeypad(true);
      setDepositModalStep('confirm');
      setShowDepositModal(true);
    };

    // Final commit ONLY when clicking green "เรียบร้อย" in Step 2 keypad modal
    // User spec (A1): service fee is deducted from the bank transfer amount (e.g. cash out 3,000, fee 20 -> transfer 2,980)
    const handleCommitCashDeposit = async () => {
      const depAmt = parseFloat(depositModalAmt);
      const feeAmt = Math.max(0, parseFloat(depositFeeInput) || 0);
      if (isNaN(depAmt) || depAmt <= 0) {
        if (typeof alert === 'function') alert('ยอดไม่ถูกต้อง', 'กรุณาระบุจำนวนเงินขึ้นเงินโอนมากกว่า 0 บาท');
        else window.alert('กรุณาระบุจำนวนเงินขึ้นเงินโอนมากกว่า 0 บาท');
        return;
      }
      if (feeAmt >= depAmt) {
        if (typeof alert === 'function') alert('ค่าบริการไม่ถูกต้อง', 'ค่าบริการต้องน้อยกว่ายอดเงินสดที่นำขึ้นโอน');
        else window.alert('ค่าบริการต้องน้อยกว่ายอดเงินสดที่นำขึ้นโอน');
        return;
      }
      const netTransferAmt = Math.round((depAmt - feeAmt) * 100) / 100;
      setIsSavingDeposit(true);
      const now = new Date();
      const ts = now.getTime();
      const depId = `dep_${targetDateStr}_${ts}_${curBranchId}`;
      const staffName = (employee || '').trim() || (typeof getCurrentUser === 'function' && getCurrentUser()?.name) || 'เจ้าหน้าที่';
      const depNoteText = (depositModalNote || depositCashNote || '').trim();
      const cashOutTxId = `tx_dep_out_${ts}`;
      const transferInTxId = `tx_dep_in_${ts + 1}`;
      const feeTxId = feeAmt > 0 ? `tx_dep_fee_${ts}` : null;

      const newDepRecord = {
        id: depId,
        type: 'deposit_transfer',
        date: targetDateStr,
        branchId: curBranchId,
        branchName: curBranchLabel,
        amount: depAmt,
        feeAmount: feeAmt,
        netTransferAmount: netTransferAmt,
        totalCashDeducted: depAmt,
        note: depNoteText,
        cashOutTxId: cashOutTxId,
        transferInTxId: transferInTxId,
        feeTxId: feeTxId,
        recordedBy: staffName,
        recordedAt: now.toISOString()
      };

      // 1. Update local deposits list
      const updatedDeposits = [newDepRecord, ...depositsList];
      setDepositsList(updatedDeposits);
      setLocalDeposits(updatedDeposits);

      // 2. Create accounting entries in branch.tx:
      // A) Cash out (internal): net transfer portion (remaining fee portion is logged as feeTx below so total drawer cash deducted === depAmt)
      const cashOutTx = {
        id: cashOutTxId,
        date: targetDateStr,
        category: 'ขึ้นเงินโอน',
        item: `ขึ้นเงินโอน${depNoteText ? ' (' + depNoteText + ')' : ''}${feeAmt > 0 ? ' [ขึ้น ฿' + depAmt.toLocaleString() + ' − ค่าบริการ ฿' + feeAmt.toLocaleString() + ' → โอน ฿' + netTransferAmt.toLocaleString() + ']' : ''}`,
        qty: 1,
        amount: netTransferAmt,
        dir: 'out',
        method: 'cash',
        branchName: curBranchLabel,
        employee: staffName,
        createdBy: staffName,
        note: depNoteText,
        isDeposit: true,
        isInternalTransfer: true,
        timestamp: ts
      };

      // B) Transfer in (internal): net amount entering bank account (depAmt - feeAmt)
      const transferInTx = {
        id: transferInTxId,
        date: targetDateStr,
        category: 'ขึ้นเงินโอน',
        item: `ขึ้นเงินโอน (เข้าบัญชี ฿${netTransferAmt.toLocaleString()})${depNoteText ? ' (' + depNoteText + ')' : ''}`,
        qty: 1,
        amount: netTransferAmt,
        dir: 'in',
        method: 'transfer',
        branchName: curBranchLabel,
        employee: staffName,
        createdBy: staffName,
        note: depNoteText,
        isDeposit: true,
        isInternalTransfer: true,
        timestamp: ts + 1
      };

      const createdTxs = [cashOutTx, transferInTx];
      // C) Optional Service Fee (operating expense from cash drawer; combined with cashOutTx equals exact depAmt out of drawer)
      if (feeAmt > 0) {
        createdTxs.push({
          id: feeTxId,
          date: targetDateStr,
          category: 'อื่นๆ',
          item: `ค่าบริการขึ้นเงินสด${depNoteText ? ' (' + depNoteText + ')' : ''}`,
          qty: 1,
          amount: feeAmt,
          dir: 'out',
          method: 'cash',
          branchName: curBranchLabel,
          employee: staffName,
          createdBy: staffName,
          note: `หักค่าบริการจากยอดขึ้นเงิน ฿${depAmt.toLocaleString()} (เข้าโอนสุทธิ ฿${netTransferAmt.toLocaleString()})`,
          isDeposit: false,
          timestamp: ts
        });
      }

      setBranch({
        tx: [...createdTxs, ...branchTxList]
      });

      // 3. Clear inputs, close modal & show tick
      setDepositCashInput('');
      setDepositCashNote('');
      setDepositFeeInput('0');
      setShowDepositModal(false);
      setCashReminderPopup(null);
      setIsSavingDeposit(false);
      setDepositSuccessTick(true);
      setTimeout(() => setDepositSuccessTick(false), 3000);

      // 4. Sync to Trust Laravel DB for reload & cross-tab real-time consistency
      if (typeof window.ckVpsSettingsSet === 'function') {
        await window.ckVpsSettingsSet('pos_cash_deposits', updatedDeposits);
      }
      if (typeof window.showToast === 'function') {
        window.showToast(`บันทึกขึ้นเงินโอน ${netTransferAmt.toLocaleString('th-TH')} บาท เรียบร้อย`, 'success');
      }
    };

    const handleDeleteCashDeposit = async (depId) => {
      const targetDep = depositsList.find(d => d.id === depId) || null;
      const doDelete = async () => {
        const remaining = depositsList.filter(d => d.id !== depId);
        setDepositsList(remaining);
        setLocalDeposits(remaining);
        await _markPosCashDeletedId(depId);
        if (typeof window.ckVpsSettingsSet === 'function') {
          await window.ckVpsSettingsSet('pos_cash_deposits', remaining);
        }

        // Also delete linked tx_dep_out_* / tx_dep_in_* / tx_dep_fee_* accounting entries atomically so cash & ledger stay synced!
        const linkedIds = new Set();
        if (targetDep) {
          if (targetDep.cashOutTxId) linkedIds.add(targetDep.cashOutTxId);
          if (targetDep.transferInTxId) linkedIds.add(targetDep.transferInTxId);
          if (targetDep.feeTxId) linkedIds.add(targetDep.feeTxId);
        }
        const depTsMatch = String(depId || '').match(/^dep_[^_]+_(\d+)(?:_|$)/);
        const depTs = depTsMatch ? Number(depTsMatch[1]) : 0;
        branchTxList.forEach(t => {
          if (!t || !t.id) return;
          if (linkedIds.has(t.id)) return;
          const m = String(t.id).match(/^tx_dep_(?:out|in|fee)_(\d+)/);
          if (m && depTs && Math.abs(Number(m[1]) - depTs) <= 10) {
            linkedIds.add(t.id);
          } else if (targetDep && t.date === targetDep.date && (t.category === 'ขึ้นเงินโอน' || t.isDeposit) && Math.abs(Number(t.amount || 0) - Number(targetDep.amount || 0)) < 0.01 && (String(t.id).startsWith('tx_dep_'))) {
            linkedIds.add(t.id);
          }
        });
        if (linkedIds.size > 0) {
          const idArr = Array.from(linkedIds);
          if (typeof window.deleteAccountingEntriesBatch === 'function') {
            window.deleteAccountingEntriesBatch(idArr);
          } else if (typeof window.deleteAccountingEntry === 'function') {
            idArr.forEach(tid => {
              try { window.deleteAccountingEntry(tid); } catch (_) {}
            });
          }
          setBranch({
            tx: branchTxList.filter(t => !linkedIds.has(t.id))
          });
        }
        if (typeof window.showToast === 'function') {
          window.showToast('ลบรายการขึ้นเงินสดเรียบร้อยแล้ว', 'info');
        }
      };
      if (typeof confirm === 'function') {
        confirm('ยืนยันลบรายการ', 'คุณต้องการลบรายการขึ้นเงินสดนี้ (รวมถึงรายการโอนย้ายในบัญชีที่เชื่อมโยง) ใช่หรือไม่?', doDelete);
      } else {
        if (window.confirm('คุณต้องการลบรายการขึ้นเงินสดนี้ (รวมถึงรายการโอนย้ายในบัญชีที่เชื่อมโยง) ใช่หรือไม่?')) doDelete();
      }
    };

    const _commitSaveActualCash = async (cashVal) => {
      setIsSavingCash(true);
      try {
        const now = new Date();
        const recordId = `dcr_${targetDateStr}_${curBranchId}`;
        const newRecord = {
          id: recordId,
          date: targetDateStr,
          branchId: curBranchId,
          branchName: curBranchLabel,
          openingCash: yesterdayCash,
          actualCash: cashVal,
          systemCash: systemEstimatedCash,
          diff: cashVal - systemEstimatedCash,
          note: (actualCashNote || '').trim(),
          recordedBy: employee || (typeof getCurrentUser === 'function' && getCurrentUser()?.name) || 'พนักงาน',
          recordedAt: now.toISOString()
        };

        let remoteRecords = [];
        if (typeof window.ckVpsSettingsGet === 'function') {
          try {
            const srv = await window.ckVpsSettingsGet('pos_daily_cash_records');
            if (Array.isArray(srv)) remoteRecords = srv;
          } catch (_) {}
        }

        // Merge server + current state + local cache + new record
        const mergedList = mergeDailyCashRecords(remoteRecords, [newRecord, ...(dailyCashList || []), ...getLocalDailyCash()])
          .filter(r => r && r.id && !deletedCashIdSet.has(String(r.id)) && !r.deleted);

        setDailyCashList(mergedList);
        setLocalDailyCash(mergedList);
        setIsDirtyCash(false);
        setSaveSuccessTick(true);
        setTimeout(() => setSaveSuccessTick(false), 3500);

        if (typeof window.ckVpsSettingsSet === 'function') {
          await window.ckVpsSettingsSet('pos_daily_cash_records', mergedList);
        }
        if (typeof window.showToast === 'function') {
          window.showToast('บันทึกยอดเงินสดจริงเข้าฐานข้อมูลร้านเรียบร้อย', 'success');
        }
      } finally {
        setIsSavingCash(false);
      }
    };

    const handleSaveActualCash = async () => {
      const cashVal = parseFloat(actualCashInput);
      if (isNaN(cashVal) || cashVal < 0) {
        if (typeof alert === 'function') alert('กรุณากรอกตัวเลข', 'กรุณากรอกยอดเงินสดที่ถูกต้อง (ตัวเลข 0 หรือมากกว่า)');
        return;
      }
      await _commitSaveActualCash(cashVal);
      // Trigger 2b: After saving end-of-day cash count, remind immediately with รับทราบ / ทำรายการขึ้นเงินเลย
      const isOver = cashVal > 3000 && effectiveDayDeposits <= 0;
      const isEom = isLastDayOfMonthISO(targetDateStr) && cashVal > 0 && effectiveDayDeposits <= 0;
      if (isOver || isEom) {
        setCashReminderPopup({
          reason: (isOver && isEom) ? 'both' : (isEom ? 'eom' : 'over3000'),
          amount: Math.round(cashVal),
          date: targetDateStr,
          branchLabel: curBranchLabel
        });
      }
    };

    const handleDeleteHistoryRecord = (id) => {
      if (!isUserAdmin) {
        if (typeof alert === 'function') alert('ไม่มีสิทธิ์ดำเนินการ', 'เฉพาะผู้ดูแลระบบ (Admin) เท่านั้นที่สามารถลบประวัติการนับเงินสดได้');
        else window.alert('เฉพาะผู้ดูแลระบบ (Admin) เท่านั้นที่สามารถลบประวัติการนับเงินสดได้');
        return;
      }
      const doDelete = async () => {
        const updated = (dailyCashList || []).filter(r => r.id !== id);
        setDailyCashList(updated);
        setLocalDailyCash(updated);
        await _markPosCashDeletedId(id);
        if (typeof window.ckVpsSettingsSet === 'function') {
          await window.ckVpsSettingsSet('pos_daily_cash_records', updated);
        }
        if (typeof window.showToast === 'function') {
          window.showToast('ลบประวัติการนับเงินสดเรียบร้อยแล้ว', 'info');
        }
      };
      if (typeof confirm === 'function') {
        confirm('ยืนยันลบประวัติ', 'คุณต้องการลบรายการประวัติการนับเงินสดนี้ใช่หรือไม่?', doDelete);
      } else {
        if (window.confirm('คุณต้องการลบรายการประวัติการนับเงินสดนี้ใช่หรือไม่?')) doDelete();
      }
    };

    const formatCashDate = (isoDate) => {
      if (!isoDate) return '-';
      try {
        const [y, m, d] = isoDate.split('-');
        const months = ['ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];
        return `${parseInt(d)} ${months[parseInt(m) - 1]} ${parseInt(y) + 543}`;
      } catch (e) {
        return isoDate;
      }
    };
    const formatCashTime = (isoTime) => {
      if (!isoTime) return '';
      try {
        const dt = new Date(isoTime);
        return dt.toLocaleTimeString('th-TH', { hour: '2-digit', minute: '2-digit' }) + ' น.';
      } catch (e) {
        return '';
      }
    };
    useEffect(() => {
      setDir(resolveCatDir(category));
    }, [category, catCatalog]);
    const add = () => {
      let numAmount = Math.round(Number(amount) * 100) / 100;
      let sc = 0;
      let st = 0;
      if (method === 'split') {
        sc = Math.round((Number(splitCash) || 0) * 100) / 100;
        st = Math.round((Number(splitTransfer) || 0) * 100) / 100;
        numAmount = Math.round((sc + st) * 100) / 100;
        if (numAmount <= 0) {
          if (typeof alert === 'function') {
            alert('กรุณาระบุยอดแบ่งชำระ', 'กรุณากรอกยอดเงินสดหรือเงินโอนอย่างน้อย 1 ช่องทาง (มากกว่า 0 บาท)');
          } else {
            window.alert('กรุณากรอกยอดเงินสดหรือเงินโอนอย่างน้อย 1 ช่องทาง (มากกว่า 0 บาท)');
          }
          return;
        }
      } else {
        if (!amount || Number(amount) <= 0) {
          if (typeof alert === 'function') {
            alert('กรุณาระบุจำนวนเงิน', 'กรุณากรอกจำนวนเงินที่มากกว่า 0 ก่อนบันทึกรายการ');
          } else {
            window.alert('กรุณากรอกจำนวนเงินที่มากกว่า 0 ก่อนบันทึกรายการ');
          }
          return;
        }
      }
      setIsSaving(true);
      const txItem = (item || '').trim() || category;
      const staffName = (employee || '').trim() || 'เจ้าหน้าที่';
      const custName = (customer || '').trim();
      const documentNo = (docNo || '').trim();
      const noteText = (note || '').trim();
      const branchLabel = branchName || branch?.name || curBranchLabel;
      const isoNow = new Date().toISOString();

      const newTx = {
        id: uid(),
        date: date || todayISO(),
        category,
        item: txItem,
        qty: 1,
        amount: numAmount,
        dir,
        method,
        splitCash: method === 'split' ? sc : (method === 'cash' ? numAmount : 0),
        splitTransfer: method === 'split' ? st : (method === 'transfer' ? numAmount : 0),
        customer: custName,
        customerName: custName,
        docNo: documentNo,
        branchName: branchLabel,
        employee: staffName,
        createdBy: staffName,
        note: noteText,
        createdAt: isoNow,
        timestamp: Date.now()
      };

      const updatedTxs = [newTx, ...branchTxList];
      setBranch({
        tx: updatedTxs
      });

      // Trigger 2a: After saving ANY transaction in บันทึกรายการ, check if cash drawer > 3000 or end-of-month without deposit
      try {
        const txDateStr = newTx.date || todayISO();
        const txCashDelta = newTx.dir === 'in'
          ? (newTx.method === 'cash' ? newTx.amount : (newTx.method === 'split' ? (newTx.splitCash || 0) : 0))
          : -_getTxCashOut(newTx);
        const dateDeposits = activeDepositsList
          .filter(d => (d.branchId === curBranchId || d.branchName === curBranchLabel || d.id?.includes(`_${curBranchId}`)) && d.date === txDateStr)
          .reduce((s, d) => s + (Number(d.amount) || 0), 0);
        if (dateDeposits <= 0) {
          let projectedCash = 0;
          if (txDateStr === targetDateStr) {
            projectedCash = Math.round(Math.max(0, systemEstimatedCash + txCashDelta));
          } else {
            const dClean = updatedTxs.filter(t => !t.excludeFromTotals && !t.isAuditLog && !_isOrphanDepositTx(t) && t.date === txDateStr);
            const dIn = dClean.filter(t => !_isInternalDepositTx(t) && t.dir === 'in' && (t.method === 'cash' || (t.method === 'split' && (t.splitCash || 0) > 0) || ((t.splitCash || 0) > 0))).reduce((s, t) => s + (t.method === 'split' ? (t.splitCash || 0) : (t.splitCash || t.amount)), 0);
            const dOut = dClean.filter(t => !_isInternalDepositTx(t) && t.dir === 'out').reduce((s, t) => s + _getTxCashOut(t), 0);
            projectedCash = Math.round(Math.max(0, dIn - dOut));
          }
          const isOver = projectedCash > 3000;
          const isEom = isLastDayOfMonthISO(txDateStr) && projectedCash > 0;
          if ((isOver || isEom) && txCashDelta >= 0) {
            setCashReminderPopup({
              reason: (isOver && isEom) ? 'both' : (isEom ? 'eom' : 'over3000'),
              amount: projectedCash,
              date: txDateStr,
              branchLabel: curBranchLabel
            });
          }
        }
      } catch (_) {}

      setItem("");
      setAmount("");
      setSplitCash("");
      setSplitTransfer("");
      setCustomer("");
      setDocNo("");
      setNote("");
      setIsSaving(false);
      setSaveSuccess(true);
      setTimeout(() => setSaveSuccess(false), 2500);
    };
    const del = id => {
      confirm('ยืนยันลบรายการ', 'คุณต้องการลบรายการบัญชีนี้ใช่หรือไม่? การลบจะไม่สามารถกู้คืนข้อมูลได้', () => {
        if (typeof window.deleteAccountingEntry === 'function') {
          window.deleteAccountingEntry(id);
        }
        setBranch({
          tx: branchTxList.filter(t => t.id !== id)
        });
        setSelectedDetailTx(prev => (prev && prev.id === id ? null : prev));
        if (typeof window.showToast === 'function') {
          window.showToast('ลบรายการบัญชีเรียบร้อยแล้ว', 'info');
        }
      });
    };
    const activeViewDate = targetDateStr || listDateFilter || todayISO();
    const isViewingToday = activeViewDate === todayISO();
    const todayTx = useMemo(() => activeBranchTxList.filter(t => t.date === activeViewDate), [activeBranchTxList, activeViewDate]);
    const {
      todayInAmt,
      todayInCash,
      todayInTransfer,
      todayInCount,
      todayOutAmt,
      todayOutCount,
      todayBalance,
      todayTotalCount
    } = useMemo(() => {
      let inAmt = 0;
      let inCash = 0;
      let inCount = 0;
      let outAmt = 0;
      let outCount = 0;
      let operatingCount = 0;
      for (let i = 0; i < todayTx.length; i++) {
        const t = todayTx[i];
        if (t.excludeFromTotals || t.isAuditLog || _isInternalDepositTx(t)) continue;
        operatingCount++;
        if (t.dir === 'in') {
          inAmt += t.amount;
          inCount++;
          if (t.method === 'cash' || ((t.splitCash || 0) > 0 && !((t.splitTransfer || 0) > 0))) {
            inCash += (t.splitCash || t.amount);
          } else if (t.method === 'split' || ((t.splitCash || 0) > 0 && (t.splitTransfer || 0) > 0)) {
            inCash += (t.splitCash || 0);
          }
        } else if (t.dir === 'out') {
          outAmt += t.amount;
          outCount++;
        }
      }
      return {
        todayInAmt: inAmt,
        todayInCash: inCash,
        todayInTransfer: inAmt - inCash,
        todayInCount: inCount,
        todayOutAmt: outAmt,
        todayOutCount: outCount,
        todayBalance: inAmt - outAmt,
        todayTotalCount: operatingCount
      };
    }, [todayTx]);

    useEffect(() => {
      if (window.MalaFinanceKit && typeof window.MalaFinanceKit.reportTabLedgerTotals === 'function') {
        const dCe = _posEnsureCE(activeViewDate);
        window.MalaFinanceKit.reportTabLedgerTotals('tx', {
          startCE: dCe,
          endCE: dCe,
          totalIn: todayInAmt,
          totalOut: todayOutAmt,
          count: todayTotalCount
        });
      }
    }, [activeViewDate, todayInAmt, todayOutAmt, todayTotalCount]);

    const filteredList = useMemo(() => {
      const q = searchTerm.trim().toLowerCase();
      return activeBranchTxList.filter(t => {
        if (listDateFilter && t.date !== listDateFilter) return false;
        if (filterDir !== 'all' && t.dir !== filterDir) return false;
        if (filterCat !== 'all') {
          const catTarget = (t.category || '').toLowerCase();
          const itemTarget = (t.item || '').toLowerCase();
          const combined = `${catTarget} ${itemTarget}`;
          if (filterCat.startsWith('__group:')) {
            const grp = filterCat.slice(8);
            const matchedMeta = catCatalog.find(c => c.name.toLowerCase() === catTarget);
            if (!matchedMeta || matchedMeta.group !== grp) {
              if (grp === 'ingredients' && !/วัตถุดิบ|เมล็ดกาแฟ|นม|ผงชา|ไซรัป|เบเกอรี่|น้ำแข็ง/.test(combined)) return false;
              else if (grp === 'packaging' && !/พาชนะ|บรรจุภัณฑ์|แก้ว|ฝา|หลอด|ถุง|กล่อง|ทิชชู่/.test(combined)) return false;
              else if (grp === 'fixed_cost' && !/เช่า|ไฟ|น้ำ|อินเทอร์เน็ต|wi-fi|เงินเดือน|ot|โบนัส|ค่าจ้าง|ซ่อม|ตลาด|ภาษี|ค่าใช้จ่าย|รายจ่าย/.test(combined)) return false;
              else if (grp === 'income' && t.dir !== 'in') return false;
              else if (!['ingredients', 'packaging', 'fixed_cost', 'income'].includes(grp)) return false;
            }
          } else if (!combined.includes(filterCat.toLowerCase())) {
            return false;
          }
        }
        if (filterMethod !== 'all') {
          if (filterMethod === 'split') {
            if (t.method !== 'split') return false;
          } else if (filterMethod === 'cash') {
            if (t.method !== 'cash' && !(t.method === 'split' && (t.splitCash || 0) > 0)) return false;
          } else if (filterMethod === 'transfer') {
            if (t.method !== 'transfer' && !(t.method === 'split' && (t.splitTransfer || 0) > 0)) return false;
          } else if (t.method !== filterMethod) {
            return false;
          }
        }
        if (q) {
          const itemStr = (t.item || '').toLowerCase();
          const custStr = (t.customer || t.customerName || '').toLowerCase();
          const docStr = (t.docNo || '').toLowerCase();
          const catStr = (t.category || '').toLowerCase();
          const noteStr = (t.note || '').toLowerCase();
          const empStr = (t.employee || t.createdBy || '').toLowerCase();
          if (!itemStr.includes(q) && !custStr.includes(q) && !docStr.includes(q) && !catStr.includes(q) && !noteStr.includes(q) && !empStr.includes(q)) {
            return false;
          }
        }
        return true;
      });
    }, [branchTxList, listDateFilter, filterDir, filterCat, filterMethod, searchTerm]);

    const getBaseDupKey = (t) => {
      if (!t) return '';
      const ceDate = _posEnsureCE(t.date || '');
      const ordOrDoc = t.orderId || t.docNo || '';
      const method = t.method || t.paymentMethod || '';
      const branch = t.branchId || '';
      const itemNorm = (t.item || '').trim().replace(/\s+/g, ' ');
      return `${ceDate}_${branch}_${method}_${ordOrDoc}_${t.amount}_${itemNorm}`;
    };

    const duplicateClusterMap = useMemo(() => {
      const grouped = new Map();
      (branchTxList || []).forEach(t => {
        if (!t || t.readonly) return;
        const key = getBaseDupKey(t);
        if (!grouped.has(key)) grouped.set(key, []);
        grouped.get(key).push(t);
      });
      const clusters = new Map();
      grouped.forEach((arr, key) => {
        if (arr.length < 2) return;
        const dated = [];
        for (let i = 0; i < arr.length; i++) {
          const item = arr[i];
          const isBackfill = String(item.createdAt || '').startsWith('2026-11-08T15:43:4');
          const ts = !isBackfill && item.createdAt ? Date.parse(item.createdAt) : NaN;
          if (!isNaN(ts)) dated.push({ id: item.id, ts });
        }
        if (dated.length < 2) return;
        dated.sort((a, b) => a.ts - b.ts);
        const flaggedIds = new Set();
        for (let i = 0; i < dated.length - 1; i++) {
          if (dated[i + 1].ts - dated[i].ts <= 60000) {
            flaggedIds.add(dated[i].id);
            flaggedIds.add(dated[i + 1].id);
          }
        }
        if (flaggedIds.size > 1) clusters.set(key, flaggedIds);
      });
      return clusters;
    }, [branchTxList]);

    const duplicateKeyCounts = useMemo(() => {
      const counts = new Map();
      duplicateClusterMap.forEach((ids, key) => counts.set(key, ids.size));
      return counts;
    }, [duplicateClusterMap]);

    const sortedList = useMemo(() => {
      return [...filteredList].sort((a, b) => {
        const dateCompare = (b.date || '').localeCompare(a.date || '');
        if (dateCompare !== 0) return dateCompare;
        return (b.createdAt || b.id || '').localeCompare(a.createdAt || a.id || '');
      });
    }, [filteredList]);

    const recent = showAll ? sortedList : sortedList.slice(0, 30);
    return /*#__PURE__*/React.createElement("div", {
      className: "space-y-5 pb-10",
      style: {
        fontFamily: FONT
      }
    }, /*#__PURE__*/React.createElement("div", {
      className: "pos-tx-balanced-grid"
    }, /*#__PURE__*/React.createElement("div", {
      className: "flex flex-col gap-4",
      style: { minWidth: 0, width: '100%' }
    },
      /* ── แถบการ์ดสรุปยอดเงินวันนี้ (2×2 สมดุลเท่ากับฝั่งขวา & ขยายสัดส่วน 2 ระดับ) ── */
      /*#__PURE__*/React.createElement("div", {
      className: 'grid grid-cols-1 sm:grid-cols-2 gap-3'
    },
        /* Card 1: รายรับวันนี้ (สีเขียว ยอดเงินเข้า) */
        /*#__PURE__*/React.createElement("div", {
      style: {
        background: '#ffffff',
        border: '1.5px solid #cbd5e1',
        borderRadius: '16px',
        padding: '15px 17px',
        display: 'flex',
        alignItems: 'center',
        gap: '12px',
        boxShadow: '0 2px 10px rgba(15,23,42,0.03)',
        minWidth: 0
      }
    }, /*#__PURE__*/React.createElement("div", {
      style: {
        width: '44px',
        height: '44px',
        borderRadius: '12px',
        background: '#f0fdf4',
        border: '1px solid #bbf7d0',
        color: '#16a34a',
        display: 'flex',
        alignItems: 'center',
        justifyContent: 'center',
        flexShrink: 0
      }
    }, /*#__PURE__*/React.createElement("i", {
      className: "bi bi-graph-up-arrow",
      style: {
        fontSize: '20px'
      }
    })), /*#__PURE__*/React.createElement("div", { style: { minWidth: 0 } },
          /*#__PURE__*/React.createElement("div", {
      style: {
        fontSize: '12.5px',
        color: '#475569',
        fontWeight: '700',
        whiteSpace: 'nowrap',
        overflow: 'hidden',
        textOverflow: 'ellipsis'
      }
    }, isViewingToday ? "รายรับวันนี้" : `รายรับ (${formatCashDate(activeViewDate)})`),
          /*#__PURE__*/React.createElement("div", {
      style: {
        fontSize: '20px',
        fontWeight: '800',
        color: '#16a34a',
        lineHeight: '1.2'
      }
    }, baht(todayInAmt)),
          /*#__PURE__*/React.createElement("div", {
      style: {
        fontSize: '11.5px',
        color: '#64748b',
        fontWeight: '600'
      }
    }, todayInCount, " รายการ")
    )),

        /* Card 2: รายจ่ายวันนี้ (สีแดง ยอดเงินออก) */
        /*#__PURE__*/React.createElement("div", {
      style: {
        background: '#ffffff',
        border: '1.5px solid #cbd5e1',
        borderRadius: '16px',
        padding: '15px 17px',
        display: 'flex',
        alignItems: 'center',
        gap: '12px',
        boxShadow: '0 2px 10px rgba(15,23,42,0.03)',
        minWidth: 0
      }
    }, /*#__PURE__*/React.createElement("div", {
      style: {
        width: '44px',
        height: '44px',
        borderRadius: '12px',
        background: '#fef2f2',
        border: '1px solid #fecaca',
        color: '#dc2626',
        display: 'flex',
        alignItems: 'center',
        justifyContent: 'center',
        flexShrink: 0
      }
    }, /*#__PURE__*/React.createElement("i", {
      className: "bi bi-graph-down-arrow",
      style: {
        fontSize: '20px'
      }
    })), /*#__PURE__*/React.createElement("div", { style: { minWidth: 0 } },
          /*#__PURE__*/React.createElement("div", {
      style: {
        fontSize: '12.5px',
        color: '#475569',
        fontWeight: '700',
        whiteSpace: 'nowrap',
        overflow: 'hidden',
        textOverflow: 'ellipsis'
      }
    }, isViewingToday ? "รายจ่ายวันนี้" : `รายจ่าย (${formatCashDate(activeViewDate)})`),
          /*#__PURE__*/React.createElement("div", {
      style: {
        fontSize: '20px',
        fontWeight: '800',
        color: '#dc2626',
        lineHeight: '1.2'
      }
    }, baht(todayOutAmt)),
          /*#__PURE__*/React.createElement("div", {
      style: {
        fontSize: '11.5px',
        color: '#64748b',
        fontWeight: '600'
      }
    }, todayOutCount, " รายการ")
    )),

        /* Card 3: คงเหลือวันนี้ (ขาว/ดำ/เทาอ่อน) */
        /*#__PURE__*/React.createElement("div", {
      style: {
        background: '#ffffff',
        border: '1.5px solid #cbd5e1',
        borderRadius: '16px',
        padding: '15px 17px',
        display: 'flex',
        alignItems: 'center',
        gap: '12px',
        boxShadow: '0 2px 10px rgba(15,23,42,0.03)',
        minWidth: 0
      }
    }, /*#__PURE__*/React.createElement("div", {
      style: {
        width: '44px',
        height: '44px',
        borderRadius: '12px',
        background: '#f1f5f9',
        border: '1px solid #cbd5e1',
        color: '#0f172a',
        display: 'flex',
        alignItems: 'center',
        justifyContent: 'center',
        flexShrink: 0
      }
    }, /*#__PURE__*/React.createElement("i", {
      className: "bi bi-wallet2",
      style: {
        fontSize: '20px'
      }
    })), /*#__PURE__*/React.createElement("div", { style: { minWidth: 0 } },
          /*#__PURE__*/React.createElement("div", {
      style: {
        fontSize: '12.5px',
        color: '#475569',
        fontWeight: '700',
        whiteSpace: 'nowrap',
        overflow: 'hidden',
        textOverflow: 'ellipsis'
      }
    }, isViewingToday ? "คงเหลือวันนี้" : `คงเหลือ (${formatCashDate(activeViewDate)})`),
          /*#__PURE__*/React.createElement("div", {
      style: {
        fontSize: '20px',
        fontWeight: '800',
        color: todayBalance < 0 ? '#dc2626' : '#0f172a',
        lineHeight: '1.2'
      }
    }, baht(todayBalance)),
          /*#__PURE__*/React.createElement("div", {
      style: {
        fontSize: '11.5px',
        color: '#64748b',
        fontWeight: '600'
      }
    }, todayTotalCount, " รายการ")
    )),

        /* Card 4: เงินเข้า: สด vs โอน (ภาพที่ 4 — ขยายใหญ่ขึ้น 2 ระดับ + สีส้มเงินสด / สีน้ำเงินเงินโอน / พื้นขาวเทา) */
        /*#__PURE__*/React.createElement("div", {
      style: {
        background: '#ffffff',
        border: '1.5px solid #cbd5e1',
        borderRadius: '16px',
        padding: '15px 18px',
        display: 'flex',
        flexDirection: 'column',
        justifyContent: 'center',
        gap: '10px',
        boxShadow: '0 2px 10px rgba(15,23,42,0.03)',
        minWidth: 0
      }
    },
          /*#__PURE__*/React.createElement("div", { style: { fontSize: '15px', color: '#0f172a', fontWeight: '800', whiteSpace: 'nowrap', letterSpacing: '-0.01em' } }, "เงินเข้า: สด vs โอน"),
          /*#__PURE__*/React.createElement("div", null,
            /*#__PURE__*/React.createElement("div", { style: { display: 'flex', justifyContent: 'space-between', alignItems: 'baseline', fontSize: '14px', marginBottom: '5px', gap: '8px' } },
              /*#__PURE__*/React.createElement("span", { style: { color: '#ea580c', fontWeight: '800', display: 'inline-flex', alignItems: 'center', gap: '6px' } }, /*#__PURE__*/React.createElement("i", { className: 'bi bi-cash', style: { fontSize: '16px' } }), "สด"),
              /*#__PURE__*/React.createElement("span", { style: { fontWeight: '800', fontSize: '15px', color: '#0f172a' } }, "฿" + (todayInCash.toLocaleString()) + " ", /*#__PURE__*/React.createElement("span", { style: { color: '#64748b', fontWeight: '600', fontSize: '12.5px' } }, `(${todayInAmt ? Math.round(todayInCash / todayInAmt * 100) : 0}%)`))
    ),
            /*#__PURE__*/React.createElement("div", { style: { width: '100%', height: '10px', background: '#f1f5f9', borderRadius: '999px', overflow: 'hidden' } },
              /*#__PURE__*/React.createElement("div", { style: { width: `${todayInAmt ? Math.round(todayInCash / todayInAmt * 100) : 0}%`, height: '100%', background: '#f97316', borderRadius: '999px', transition: 'width 0.25s ease' } })
    )
    ),
          /*#__PURE__*/React.createElement("div", null,
            /*#__PURE__*/React.createElement("div", { style: { display: 'flex', justifyContent: 'space-between', alignItems: 'baseline', fontSize: '14px', marginBottom: '5px', gap: '8px' } },
              /*#__PURE__*/React.createElement("span", { style: { color: '#2563eb', fontWeight: '800', display: 'inline-flex', alignItems: 'center', gap: '6px' } }, /*#__PURE__*/React.createElement("i", { className: 'bi bi-arrow-left-right', style: { fontSize: '15px' } }), "โอน"),
              /*#__PURE__*/React.createElement("span", { style: { fontWeight: '800', fontSize: '15px', color: '#0f172a' } }, "฿" + (todayInTransfer.toLocaleString()) + " ", /*#__PURE__*/React.createElement("span", { style: { color: '#64748b', fontWeight: '600', fontSize: '12.5px' } }, `(${todayInAmt ? Math.round(todayInTransfer / todayInAmt * 100) : 0}%)`))
    ),
            /*#__PURE__*/React.createElement("div", { style: { width: '100%', height: '10px', background: '#f1f5f9', borderRadius: '999px', overflow: 'hidden' } },
              /*#__PURE__*/React.createElement("div", { style: { width: `${todayInAmt ? Math.round(todayInTransfer / todayInAmt * 100) : 0}%`, height: '100%', background: '#2563eb', borderRadius: '999px', transition: 'width 0.25s ease' } })
    ),
            effectiveDayDeposits > 0 && /*#__PURE__*/React.createElement("div", { style: { fontSize: '12px', color: '#0284c7', fontWeight: '700', marginTop: '5px' } },
              `+ ขึ้นเงินโอนเข้าบัญชี ฿${Math.round(effectiveDayNetDeposits).toLocaleString()} (โอนเข้ารวม ฿${Math.round(todayInTransfer + effectiveDayNetDeposits).toLocaleString()})`
            )
    )
    )
    ),

      /* ── ฟอร์มบันทึกรายการใหม่ ── */
      /*#__PURE__*/React.createElement("div", {
      className: "bg-white rounded-2xl border border-slate-200 p-6 shadow-sm"
    }, /*#__PURE__*/React.createElement("h2", {
      className: "text-lg font-bold mb-5",
      style: {
        color: c.ink
      }
    }, "บันทึกรายการใหม่"), /*#__PURE__*/React.createElement("div", {
      className: "flex gap-3 mb-6"
    }, /*#__PURE__*/React.createElement("button", {
      type: "button",
      onClick: () => handleSetDir('in'),
      className: "flex-1 rounded-xl py-3 text-base font-bold transition flex justify-center items-center gap-2",
      style: {
        background: dir === 'in' ? '#16a34a' : '#ffffff',
        color: dir === 'in' ? '#ffffff' : '#0f172a',
        border: `1.5px solid ${dir === 'in' ? '#16a34a' : '#cbd5e1'}`
      }
    }, /*#__PURE__*/React.createElement("i", {
      className: "bi bi-arrow-up-short",
      style: {
        color: dir === 'in' ? '#ffffff' : '#16a34a',
        fontSize: '18px'
      }
    }), " รายรับ"), /*#__PURE__*/React.createElement("button", {
      type: "button",
      onClick: () => handleSetDir('out'),
      className: "flex-1 rounded-xl py-3 text-base font-bold transition flex justify-center items-center gap-2",
      style: {
        background: dir === 'out' ? '#dc2626' : '#ffffff',
        color: dir === 'out' ? '#ffffff' : '#0f172a',
        border: `1.5px solid ${dir === 'out' ? '#dc2626' : '#cbd5e1'}`
      }
    }, /*#__PURE__*/React.createElement("i", {
      className: "bi bi-arrow-down-short",
      style: {
        color: dir === 'out' ? '#ffffff' : '#dc2626',
        fontSize: '18px'
      }
    }), " รายจ่าย")), /*#__PURE__*/React.createElement("div", {
      className: "grid grid-cols-1 md:grid-cols-2 gap-4 mb-4"
    }, /*#__PURE__*/React.createElement("div", {
      className: "group"
    }, /*#__PURE__*/React.createElement("label", {
      className: "block text-sm font-bold text-slate-700 mb-2 flex items-center justify-between"
    }, /*#__PURE__*/React.createElement("span", {
      className: "flex items-center gap-1.5"
    }, /*#__PURE__*/React.createElement("i", {
      className: "bi bi-grid-fill text-slate-900 text-base"
    }), "หมวดหมู่"), /*#__PURE__*/React.createElement("span", {
      className: "text-xs font-bold text-slate-800 bg-slate-100 px-2.5 py-0.5 rounded-full border border-slate-300"
    }, "ประเภทรายการ")), /*#__PURE__*/React.createElement("div", {
      ref: catPickerRef,
      style: {
        position: 'relative',
        zIndex: catDropdownOpen ? 60 : 2
      }
    }, /*#__PURE__*/React.createElement("button", {
      type: "button",
      id: "category-picker-trigger",
      onClick: () => setCatDropdownOpen(prev => {
        if (!prev) setCatSearchQuery("");
        return !prev;
      }),
      className: "w-full outline-none transition-all hover:border-slate-400 cursor-pointer",
      style: {
        width: '100%',
        height: '56px',
        boxSizing: 'border-box',
        border: catDropdownOpen ? '2px solid #0f172a' : '2px solid #e2e8f0',
        background: catDropdownOpen ? '#ffffff' : '#f8fafc',
        borderRadius: '14px',
        padding: '0 38px 0 54px',
        fontSize: '15px',
        fontWeight: '700',
        color: '#0f172a',
        letterSpacing: '0.2px',
        display: 'flex',
        alignItems: 'center',
        justifyContent: 'space-between',
        textAlign: 'left',
        position: 'relative',
        boxShadow: catDropdownOpen ? '0 0 0 3px rgba(15, 23, 42, 0.08)' : 'none'
      }
    },
      /*#__PURE__*/React.createElement("div", {
        style: {
          position: 'absolute',
          left: '10px',
          top: '50%',
          transform: 'translateY(-50%)',
          width: '36px',
          height: '36px',
          borderRadius: '10px',
          background: '#f1f5f9',
          border: '1px solid #cbd5e1',
          display: 'flex',
          alignItems: 'center',
          justifyContent: 'center',
          fontWeight: '900',
          fontSize: '18px',
          color: '#0f172a',
          boxShadow: '0 1px 2px rgba(15, 23, 42, 0.06)',
          pointerEvents: 'none'
        }
      }, /*#__PURE__*/React.createElement("i", {
        className: "bi bi-tag-fill",
        style: { fontSize: '16px' }
      })),
      /*#__PURE__*/React.createElement("span", {
        style: {
          flex: 1,
          minWidth: 0,
          overflow: 'hidden',
          textOverflow: 'ellipsis',
          whiteSpace: 'nowrap'
        }
      }, category || "เลือกรายการหมวดหมู่"),
      /*#__PURE__*/React.createElement("i", {
        className: "bi bi-chevron-down",
        style: {
          position: 'absolute',
          right: '14px',
          top: '50%',
          transform: `translateY(-50%) rotate(${catDropdownOpen ? '180deg' : '0deg'})`,
          transition: 'transform 0.16s ease',
          color: '#475569',
          fontSize: '14px',
          pointerEvents: 'none'
        }
      })
    ),
    catDropdownOpen && /*#__PURE__*/React.createElement("div", {
      "data-cat-dropdown-menu": "1",
      style: {
        position: 'absolute',
        top: 'calc(100% + 6px)',
        left: 0,
        right: 0,
        zIndex: 999,
        background: '#ffffff',
        border: '1.5px solid #cbd5e1',
        borderRadius: '14px',
        boxShadow: '0 20px 44px rgba(15, 23, 42, 0.18)',
        overflow: 'hidden',
        display: 'flex',
        flexDirection: 'column'
      }
    },
      /* Search Input */
      /*#__PURE__*/React.createElement("div", {
        style: {
          padding: '8px 10px',
          borderBottom: '1px solid #f1f5f9',
          background: '#f8fafc',
          display: 'flex',
          alignItems: 'center',
          gap: '6px'
        }
      },
        /*#__PURE__*/React.createElement("i", { className: "bi bi-search", style: { color: '#94a3b8', fontSize: '12.5px' } }),
        /*#__PURE__*/React.createElement("input", {
          type: "text",
          value: catSearchQuery,
          onChange: e => setCatSearchQuery(e.target.value),
          placeholder: "ค้นหารายการ (วัตถุดิบ, พาชนะ, ฟิกคอส, รายรับ...)",
          style: {
            flex: 1,
            border: 'none',
            background: 'transparent',
            outline: 'none',
            fontSize: '12.5px',
            fontWeight: '600',
            color: '#0f172a'
          }
        }),
        catSearchQuery && /*#__PURE__*/React.createElement("button", {
          type: "button",
          onClick: () => setCatSearchQuery(""),
          style: { border: 'none', background: 'transparent', color: '#94a3b8', cursor: 'pointer', fontSize: '13px', padding: '0 4px' }
        }, /*#__PURE__*/React.createElement("i", { className: "bi bi-x-circle-fill" }))
      ),
      /* Grouped Category Options */
      /*#__PURE__*/React.createElement("div", {
        style: {
          maxHeight: '295px',
          overflowY: 'auto',
          padding: '6px 0'
        }
      }, (() => {
        const q = catSearchQuery.trim().toLowerCase();
        const filteredCats = q
          ? catCatalog.filter(x => x.name.toLowerCase().includes(q) || (x.groupLabel || '').toLowerCase().includes(q))
          : catCatalog;

        const sections = dir === 'out'
          ? [
              { id: 'ingredients', label: '── รายจ่าย : วัตถุดิบ (Ingredients) ──', items: filteredCats.filter(x => x.dir === 'out' && x.group === 'ingredients') },
              { id: 'packaging', label: '── รายจ่าย : พาชนะ / บรรจุภัณฑ์ (Packaging) ──', items: filteredCats.filter(x => x.dir === 'out' && x.group === 'packaging') },
              { id: 'fixed_cost', label: '── รายจ่าย : ฟิกคอสทั่วไป & ค่าใช้จ่ายร้าน ──', items: filteredCats.filter(x => x.dir === 'out' && x.group !== 'ingredients' && x.group !== 'packaging') },
              { id: 'income', label: '── รายรับ (Income) ──', items: filteredCats.filter(x => x.dir === 'in') }
            ]
          : [
              { id: 'income', label: '── รายรับ (Income) ──', items: filteredCats.filter(x => x.dir === 'in') },
              { id: 'ingredients', label: '── รายจ่าย : วัตถุดิบ (Ingredients) ──', items: filteredCats.filter(x => x.dir === 'out' && x.group === 'ingredients') },
              { id: 'packaging', label: '── รายจ่าย : พาชนะ / บรรจุภัณฑ์ (Packaging) ──', items: filteredCats.filter(x => x.dir === 'out' && x.group === 'packaging') },
              { id: 'fixed_cost', label: '── รายจ่าย : ฟิกคอสทั่วไป & ค่าใช้จ่ายร้าน ──', items: filteredCats.filter(x => x.dir === 'out' && x.group !== 'ingredients' && x.group !== 'packaging') }
            ];

        const nonEmpty = sections.filter(s => s.items.length > 0);
        if (nonEmpty.length === 0) {
          return /*#__PURE__*/React.createElement("div", {
            style: { padding: '20px 14px', textAlign: 'center', fontSize: '12.5px', color: '#94a3b8', fontWeight: '600' }
          }, "ไม่พบรายการหมวดหมู่ที่ค้นหา — กดปุ่มสร้างด้านล่างเพื่อเพิ่มใหม่");
        }

        return nonEmpty.map(sec => /*#__PURE__*/React.createElement("div", { key: sec.id, style: { marginBottom: '4px' } },
          /*#__PURE__*/React.createElement("div", {
            style: {
              padding: '6px 14px 4px',
              fontSize: '11px',
              fontWeight: '800',
              color: '#475569',
              background: '#f8fafc',
              borderTop: '1px solid #f1f5f9',
              borderBottom: '1px solid #f1f5f9',
              letterSpacing: '0.2px'
            }
          }, sec.label),
          sec.items.map(x => {
            const isSelected = category === x.name;
            return /*#__PURE__*/React.createElement("div", {
              key: x.name,
              style: {
                display: 'flex',
                alignItems: 'center',
                justifyContent: 'space-between',
                gap: '6px',
                padding: '6px 8px 6px 14px',
                background: isSelected ? '#eff6ff' : 'transparent',
                borderBottom: '1px solid #f8fafc',
                transition: 'background 0.12s ease'
              },
              onMouseEnter: e => { if (!isSelected) e.currentTarget.style.background = '#f8fafc'; },
              onMouseLeave: e => { e.currentTarget.style.background = isSelected ? '#eff6ff' : 'transparent'; }
            },
              /* Select Row Action */
              /*#__PURE__*/React.createElement("button", {
                type: "button",
                onClick: () => {
                  handleSelectCategory(x.name);
                  setCatDropdownOpen(false);
                },
                style: {
                  flex: 1,
                  minWidth: 0,
                  border: 'none',
                  background: 'transparent',
                  padding: '2px 0',
                  cursor: 'pointer',
                  display: 'flex',
                  alignItems: 'center',
                  justifyContent: 'space-between',
                  gap: '8px',
                  textAlign: 'left'
                }
              },
                /*#__PURE__*/React.createElement("span", {
                  style: {
                    fontSize: '13.5px',
                    fontWeight: isSelected ? '800' : '600',
                    color: isSelected ? '#1d4ed8' : '#0f172a',
                    overflow: 'hidden',
                    textOverflow: 'ellipsis',
                    whiteSpace: 'nowrap'
                  }
                }, x.name),
                /*#__PURE__*/React.createElement("span", {
                  style: { display: 'inline-flex', alignItems: 'center', gap: '4px', flexShrink: 0 }
                },
                  x.source === 'stock' && /*#__PURE__*/React.createElement("span", {
                    style: { fontSize: '9.5px', fontWeight: '700', padding: '1px 6px', borderRadius: '999px', background: '#f1f5f9', color: '#475569', border: '1px solid #e2e8f0' }
                  }, "สต็อก"),
                  x.source === 'custom' && /*#__PURE__*/React.createElement("span", {
                    style: { fontSize: '9.5px', fontWeight: '700', padding: '1px 6px', borderRadius: '999px', background: '#fef3c7', color: '#92400e', border: '1px solid #fde68a' }
                  }, "เพิ่มเอง"),
                  isSelected && /*#__PURE__*/React.createElement("i", { className: "bi bi-check-lg", style: { color: '#2563eb', fontSize: '14px', fontWeight: '900' } })
                )
              ),
              /* Trailing 3 Vertical Dots Menu Button */
              /*#__PURE__*/React.createElement("button", {
                type: "button",
                "data-cat-dots": x.name,
                title: `จัดการ / ลบ "${x.name}"`,
                onClick: e => {
                  e.stopPropagation();
                  setDeleteTargetCat(x);
                },
                style: {
                  width: '28px',
                  height: '28px',
                  borderRadius: '8px',
                  border: '1px solid transparent',
                  background: 'transparent',
                  color: '#64748b',
                  display: 'inline-flex',
                  alignItems: 'center',
                  justifyContent: 'center',
                  cursor: 'pointer',
                  flexShrink: 0,
                  transition: 'all 0.14s ease'
                },
                onMouseEnter: e => {
                  e.currentTarget.style.background = '#fee2e2';
                  e.currentTarget.style.color = '#dc2626';
                  e.currentTarget.style.borderColor = '#fecaca';
                },
                onMouseLeave: e => {
                  e.currentTarget.style.background = 'transparent';
                  e.currentTarget.style.color = '#64748b';
                  e.currentTarget.style.borderColor = 'transparent';
                }
              }, /*#__PURE__*/React.createElement("i", { className: "bi bi-three-dots-vertical", style: { fontSize: '13.5px' } }))
            );
          })
        ));
      })()),
      /* Pinned Bottom Create Button */
      /*#__PURE__*/React.createElement("div", {
        style: {
          borderTop: '1.5px solid #e2e8f0',
          padding: '8px 10px',
          background: '#f8fafc',
          position: 'sticky',
          bottom: 0
        }
      }, /*#__PURE__*/React.createElement("button", {
        type: "button",
        "data-cat-create-trigger": "1",
        onClick: () => {
          setCatDropdownOpen(false);
          setNewCatName("");
          setNewCatDir(dir === 'in' ? 'in' : 'out');
          setNewCatGroup(dir === 'in' ? 'income' : 'ingredients');
          setCreateCatModalOpen(true);
        },
        style: {
          width: '100%',
          padding: '9px 12px',
          borderRadius: '10px',
          background: '#0f172a',
          color: '#ffffff',
          border: 'none',
          fontSize: '13px',
          fontWeight: '800',
          cursor: 'pointer',
          display: 'flex',
          alignItems: 'center',
          justifyContent: 'center',
          gap: '7px',
          boxShadow: '0 2px 8px rgba(15, 23, 42, 0.16)'
        }
      },
        /*#__PURE__*/React.createElement("i", { className: "bi bi-plus-circle-fill", style: { fontSize: '14px' } }),
        "สร้างเพื่อเพิ่มรายการ"
      ))
    ))), /*#__PURE__*/React.createElement("div", {
      className: "group"
    }, /*#__PURE__*/React.createElement("label", {
      className: "block text-sm font-bold text-slate-700 mb-2 flex items-center justify-between"
    }, /*#__PURE__*/React.createElement("span", {
      className: "flex items-center gap-1.5"
    }, /*#__PURE__*/React.createElement("i", {
      className: "bi bi-cash-coin text-slate-900 text-base"
    }), "จำนวนเงิน"), /*#__PURE__*/React.createElement("span", {
      className: "text-xs font-bold text-slate-800 bg-slate-100 px-2.5 py-0.5 rounded-full border border-slate-300"
    }, "THB (บาท)")), /*#__PURE__*/React.createElement("div", {
      style: {
        position: 'relative'
      }
    }, /*#__PURE__*/React.createElement("div", {
      style: {
        position: 'absolute',
        left: '10px',
        top: '50%',
        transform: 'translateY(-50%)',
        width: '36px',
        height: '36px',
        borderRadius: '10px',
        background: '#f1f5f9',
        border: '1px solid #cbd5e1',
        display: 'flex',
        alignItems: 'center',
        justifyContent: 'center',
        fontWeight: '900',
        fontSize: '18px',
        color: '#0f172a',
        boxShadow: '0 1px 2px rgba(15, 23, 42, 0.06)',
        pointerEvents: 'none',
        zIndex: 1
      }
    }, "฿"), /*#__PURE__*/React.createElement("input", {
      type: "number",
      step: "any",
      value: amount,
      onChange: e => setAmount(e.target.value),
      placeholder: "0.00",
      className: "w-full outline-none transition-all focus:bg-white focus:border-slate-900 hover:border-slate-400",
      style: {
        width: '100%',
        height: '56px',
        boxSizing: 'border-box',
        border: '2px solid #e2e8f0',
        background: '#f8fafc',
        borderRadius: '14px',
        padding: '0 16px 0 54px',
        fontSize: '20px',
        fontWeight: '800',
        color: '#0f172a',
        letterSpacing: '0.5px'
      }
    })))), /*#__PURE__*/React.createElement("div", {
      className: "mb-4"
    }, /*#__PURE__*/React.createElement(Label, null, "รายละเอียด"), /*#__PURE__*/React.createElement(Input, {
      value: item,
      onChange: setItem,
      placeholder: "ระบุรายละเอียดรายการ...",
      style: {
        padding: '12px 14px',
        fontSize: '14px',
        borderRadius: '12px'
      }
    })), /*#__PURE__*/React.createElement("div", {
      className: "grid grid-cols-1 md:grid-cols-2 gap-4 mb-5"
    }, /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement(Label, null, "ลูกค้า (ไม่บังคับ)"), /*#__PURE__*/React.createElement("div", {
      style: {
        position: 'relative'
      }
    }, /*#__PURE__*/React.createElement("i", {
      className: "bi bi-person-fill",
      style: {
        position: 'absolute',
        left: '14px',
        top: '50%',
        transform: 'translateY(-50%)',
        color: c.muted
      }
    }), /*#__PURE__*/React.createElement("input", {
      type: "text",
      value: customer,
      list: "tx-customer-list",
      onChange: e => setCustomer(e.target.value),
      placeholder: "ค้นหาลูกค้า หรือระบุชื่อ",
      style: {
        width: '100%',
        border: `1px solid ${c.line}`,
        borderRadius: '12px',
        padding: '10px 14px 10px 36px',
        fontSize: '13px',
        outline: 'none'
      }
    }), /*#__PURE__*/React.createElement("datalist", { id: "tx-customer-list" },
      customerSuggestions.map((name, i) => /*#__PURE__*/React.createElement("option", { key: i, value: name }))
    ))), /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement(Label, null, "เลขที่เอกสาร / ออเดอร์ (ไม่บังคับ)"), /*#__PURE__*/React.createElement(Input, {
      value: docNo,
      onChange: setDocNo,
      placeholder: "INV-YYYY-XXXX หรือ Order ID",
      style: {
        padding: '10px 14px',
        fontSize: '13px',
        borderRadius: '12px'
      }
    }))), /*#__PURE__*/React.createElement("div", {
      className: "mb-5"
    }, /*#__PURE__*/React.createElement("label", {
      className: "block text-sm font-bold text-slate-700 mb-2 flex items-center justify-between"
    }, /*#__PURE__*/React.createElement("span", {
      className: "flex items-center gap-1.5"
    }, /*#__PURE__*/React.createElement("i", {
      className: "bi bi-wallet2 text-slate-900 text-base"
    }), "ช่องทางรับเงิน"), /*#__PURE__*/React.createElement("span", {
      className: "text-xs font-medium text-slate-400"
    }, "เลือก 1 ช่องทาง")), /*#__PURE__*/React.createElement("div", {
      className: "grid grid-cols-2 sm:grid-cols-4 gap-2.5"
    }, [{
      v: 'cash',
      l: 'เงินสด',
      i: 'bi-cash-stack',
      color: '#ea580c',
      bgLight: '#fff7ed',
      borderLight: '#fdba74'
    }, {
      v: 'transfer',
      l: 'เงินโอน',
      i: 'bi-bank',
      color: '#2563eb',
      bgLight: '#eff6ff',
      borderLight: '#bfdbfe'
    }, {
      v: 'qr',
      l: 'QR Code',
      i: 'bi-qr-code-scan',
      color: '#0f172a',
      bgLight: '#f1f5f9',
      borderLight: '#cbd5e1'
    }, {
      v: 'split',
      l: 'แบ่งจ่าย',
      i: 'bi-layout-split',
      color: '#0f172a',
      bgLight: '#f1f5f9',
      borderLight: '#cbd5e1'
    }].map(o => {
      const isSelected = method === o.v;
      return /*#__PURE__*/React.createElement("button", {
        key: o.v,
        type: "button",
        onClick: () => {
          setMethod(o.v);
          if (o.v === 'split') {
            const cur = parseFloat(amount) || 0;
            if (cur > 0 && !splitCash && !splitTransfer) {
              const h = Math.round((cur / 2) * 100) / 100;
              setSplitCash(String(h));
              setSplitTransfer(String(Math.round((cur - h) * 100) / 100));
            }
          }
        },
        className: "relative rounded-2xl py-3 px-2 transition-all duration-200 flex flex-col justify-center items-center gap-2 cursor-pointer " + (isSelected ? "shadow-md -translate-y-0.5" : "hover:border-slate-300 hover:bg-slate-50/80 hover:-translate-y-0.5"),
        style: {
          background: isSelected ? `linear-gradient(135deg, ${o.bgLight} 0%, #ffffff 100%)` : '#ffffff',
          color: isSelected ? o.color : '#475569',
          border: isSelected ? `2px solid ${o.color}` : '1.5px solid #e2e8f0',
          boxShadow: isSelected ? `0 4px 14px ${o.color}25` : '0 1px 2px rgba(0,0,0,0.03)'
        }
      },
        isSelected ? /*#__PURE__*/React.createElement("div", {
          style: {
            position: 'absolute',
            top: '6px',
            right: '6px',
            width: '18px',
            height: '18px',
            borderRadius: '50%',
            background: o.color,
            color: '#ffffff',
            display: 'flex',
            alignItems: 'center',
            justifyContent: 'center',
            fontSize: '10px',
            fontWeight: 'bold',
            boxShadow: `0 2px 5px ${o.color}40`
          }
        }, "✓") : null,
      /* Icon Badge */
      /*#__PURE__*/React.createElement("div", {
          style: {
            width: '38px',
            height: '38px',
            borderRadius: '12px',
            background: isSelected ? o.bgLight : '#f1f5f9',
            border: isSelected ? `1px solid ${o.borderLight}` : '1px solid transparent',
            display: 'flex',
            alignItems: 'center',
            justifyContent: 'center',
            color: isSelected ? o.color : '#64748b',
            transition: 'all 0.2s ease'
          }
        }, /*#__PURE__*/React.createElement("i", {
          className: `bi ${o.i}`,
          style: {
            fontSize: '18px'
          }
        })),
      /* Label */
      /*#__PURE__*/React.createElement("span", {
          style: {
            fontSize: '13px',
            fontWeight: isSelected ? '800' : '600',
            letterSpacing: '-0.2px'
          }
        }, o.l));
    }))),

      /* ── กล่องกรอกยอดแบ่งชำระ (เมื่อเลือกแบ่งจ่าย) ── */
      method === 'split' && /*#__PURE__*/React.createElement("div", {
        style: {
          background: '#f8fafc',
          border: '1.5px solid #cbd5e1',
          borderRadius: '16px',
          padding: '14px 16px',
          marginBottom: '16px',
          boxShadow: '0 2px 10px rgba(15, 23, 42, 0.05)'
        }
      },
      /* Header */
      /*#__PURE__*/React.createElement("div", {
        style: { display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '10px' }
      },
        /*#__PURE__*/React.createElement("div", {
        style: { display: 'flex', alignItems: 'center', gap: '8px', fontSize: '13px', fontWeight: '800', color: '#0f172a' }
      },
          /*#__PURE__*/React.createElement("div", {
        style: { width: '26px', height: '26px', borderRadius: '8px', background: '#0f172a', color: '#fff', display: 'flex', alignItems: 'center', justifyContent: 'center', fontSize: '14px' }
      }, /*#__PURE__*/React.createElement("i", { className: "bi bi-layout-split" })),
        "ระบุยอดแบ่งชำระ (เงินสด + เงินโอน)"
      ),
        /*#__PURE__*/React.createElement("span", {
        style: { fontSize: '11px', fontWeight: '700', color: '#0f172a', background: '#e2e8f0', padding: '2px 8px', borderRadius: '99px' }
      }, "รวม: " + baht((parseFloat(splitCash) || 0) + (parseFloat(splitTransfer) || 0)))
      ),
      /* Inputs */
      /*#__PURE__*/React.createElement("div", {
        className: "grid grid-cols-1 sm:grid-cols-2 gap-3"
      },
        /* เงินสด (สีส้ม) */
        /*#__PURE__*/React.createElement("div", null,
          /*#__PURE__*/React.createElement("label", {
        className: "block text-xs font-bold mb-1.5 flex items-center gap-1",
        style: { color: '#ea580c' }
      },
            /*#__PURE__*/React.createElement("i", { className: "bi bi-cash-stack", style: { color: '#ea580c' } }),
        "ยอดเงินสด (บาท)"
      ),
          /*#__PURE__*/React.createElement("div", { style: { position: 'relative' } },
            /*#__PURE__*/React.createElement("span", {
        style: { position: 'absolute', left: '12px', top: '50%', transform: 'translateY(-50%)', fontWeight: '800', color: '#ea580c', fontSize: '14px' }
      }, "฿"),
            /*#__PURE__*/React.createElement("input", {
        type: "number",
        step: "any",
        placeholder: "0.00",
        value: splitCash,
        onChange: e => {
          const val = e.target.value;
          setSplitCash(val);
          const total = (parseFloat(val) || 0) + (parseFloat(splitTransfer) || 0);
          setAmount(total > 0 ? String(total) : "");
        },
        style: {
          width: '100%',
          height: '44px',
          border: '1.5px solid #fdba74',
          borderRadius: '12px',
          padding: '0 12px 0 32px',
          fontSize: '15px',
          fontWeight: '700',
          color: '#0f172a',
          background: '#ffffff',
          outline: 'none',
          boxSizing: 'border-box'
        }
      })
      )
      ),
        /* เงินโอน (สีน้ำเงิน) */
        /*#__PURE__*/React.createElement("div", null,
          /*#__PURE__*/React.createElement("label", {
        className: "block text-xs font-bold text-blue-800 mb-1.5 flex items-center gap-1"
      },
            /*#__PURE__*/React.createElement("i", { className: "bi bi-bank text-blue-600" }),
        "ยอดเงินโอน (บาท)"
      ),
          /*#__PURE__*/React.createElement("div", { style: { position: 'relative' } },
            /*#__PURE__*/React.createElement("span", {
        style: { position: 'absolute', left: '12px', top: '50%', transform: 'translateY(-50%)', fontWeight: '800', color: '#2563eb', fontSize: '14px' }
      }, "฿"),
            /*#__PURE__*/React.createElement("input", {
        type: "number",
        step: "any",
        placeholder: "0.00",
        value: splitTransfer,
        onChange: e => {
          const val = e.target.value;
          setSplitTransfer(val);
          const total = (parseFloat(splitCash) || 0) + (parseFloat(val) || 0);
          setAmount(total > 0 ? String(total) : "");
        },
        style: {
          width: '100%',
          height: '44px',
          border: '1.5px solid #bfdbfe',
          borderRadius: '12px',
          padding: '0 12px 0 32px',
          fontSize: '15px',
          fontWeight: '700',
          color: '#0f172a',
          background: '#ffffff',
          outline: 'none',
          boxSizing: 'border-box'
        }
      })
      )
      )
      ),
      /* Quick buttons */
      /*#__PURE__*/React.createElement("div", {
        style: { display: 'flex', gap: '8px', marginTop: '10px', flexWrap: 'wrap' }
      },
        /* สดหมด */
        /*#__PURE__*/React.createElement("button", {
        type: "button",
        onClick: () => {
          const cur = parseFloat(amount) || ((parseFloat(splitCash) || 0) + (parseFloat(splitTransfer) || 0));
          if (cur > 0) {
            setSplitCash(String(cur));
            setSplitTransfer("0");
            setAmount(String(cur));
          }
        },
        style: { padding: '4px 10px', borderRadius: '8px', border: '1px solid #fdba74', background: '#fff7ed', color: '#ea580c', fontSize: '11px', fontWeight: '700', cursor: 'pointer' }
      }, "สดทั้งหมด"),
        /* โอนหมด */
        /*#__PURE__*/React.createElement("button", {
        type: "button",
        onClick: () => {
          const cur = parseFloat(amount) || ((parseFloat(splitCash) || 0) + (parseFloat(splitTransfer) || 0));
          if (cur > 0) {
            setSplitCash("0");
            setSplitTransfer(String(cur));
            setAmount(String(cur));
          }
        },
        style: { padding: '4px 10px', borderRadius: '8px', border: '1px solid #bfdbfe', background: '#eff6ff', color: '#2563eb', fontSize: '11px', fontWeight: '700', cursor: 'pointer' }
      }, "โอนทั้งหมด"),
        /* แบ่งครึ่ง 50/50 */
        /*#__PURE__*/React.createElement("button", {
        type: "button",
        onClick: () => {
          const cur = parseFloat(amount) || ((parseFloat(splitCash) || 0) + (parseFloat(splitTransfer) || 0));
          if (cur > 0) {
            const h = Math.round((cur / 2) * 100) / 100;
            setSplitCash(String(h));
            setSplitTransfer(String(Math.round((cur - h) * 100) / 100));
            setAmount(String(cur));
          }
        },
        style: { padding: '4px 10px', borderRadius: '8px', border: '1px solid #cbd5e1', background: '#f1f5f9', color: '#0f172a', fontSize: '11px', fontWeight: '700', cursor: 'pointer' }
      }, "แบ่งครึ่ง 50/50")
      )
      ),

    /* Date & Branch Row (Same line) */
    /*#__PURE__*/React.createElement("div", {
        className: "grid grid-cols-2 gap-3 mb-4"
      },
      /* วันที่ */
      /*#__PURE__*/React.createElement("div", null,
        /*#__PURE__*/React.createElement(Label, null, "วันที่"),
        /*#__PURE__*/React.createElement("div", {
        style: { position: 'relative' }
      },
          /*#__PURE__*/React.createElement("i", {
        className: "bi bi-calendar-event",
        style: {
          position: 'absolute',
          left: '14px',
          top: '50%',
          transform: 'translateY(-50%)',
          color: c.muted,
          pointerEvents: 'none'
        }
      }),
          /*#__PURE__*/React.createElement("input", {
        type: "date",
        value: date,
        onChange: e => setDate(e.target.value),
        max: todayISO(),
        style: {
          width: '100%',
          height: '46px',
          border: `1.5px solid ${c.line}`,
          borderRadius: '12px',
          padding: '0 12px 0 38px',
          fontSize: '13.5px',
          fontWeight: '600',
          outline: 'none',
          color: c.ink,
          background: '#fff',
          boxSizing: 'border-box'
        }
      })
      )
      ),

      /* ร้าน / สาขา */
      /*#__PURE__*/React.createElement("div", null,
        /*#__PURE__*/React.createElement(Label, null, isSingleStore ? "ร้านค้า" : "สาขา"),
        /*#__PURE__*/React.createElement("div", {
        onClick: isSingleStore ? undefined : () => {
          const branchList = (branches && branches.length > 0)
            ? branches.map(b => b.name)
            : [singleStoreName];
          let curIdx = branchList.findIndex(b => b === branchName || (branchName && b.includes(branchName)) || (branchName && branchName.includes(b)));
          if (curIdx === -1) curIdx = 0;
          const nextBranch = branchList[(curIdx + 1) % branchList.length] || branchList[0];
          setBranchName(nextBranch);
        },
        title: isSingleStore ? singleStoreName : "คลิกเพื่อสลับสาขา",
        role: isSingleStore ? undefined : "button",
        tabIndex: isSingleStore ? undefined : 0,
        className: isSingleStore ? "select-none" : "transition-all hover:border-blue-400 active:scale-[0.99] select-none",
        style: {
          position: 'relative',
          cursor: isSingleStore ? 'default' : 'pointer',
          width: '100%',
          height: '46px',
          border: `1.5px solid ${c.line}`,
          borderRadius: '12px',
          padding: isSingleStore ? '0 14px 0 38px' : '0 34px 0 38px',
          fontSize: '13.5px',
          fontWeight: '700',
          color: c.ink,
          background: isSingleStore ? '#f8fafc' : '#fff',
          display: 'flex',
          alignItems: 'center',
          boxSizing: 'border-box'
        }
      },
          /* ไอคอนร้านค้าเดิมด้านซ้าย */
          /*#__PURE__*/React.createElement("i", {
        className: "bi bi-shop",
        style: {
          position: 'absolute',
          left: '14px',
          top: '50%',
          transform: 'translateY(-50%)',
          color: c.muted,
          pointerEvents: 'none'
        }
      }),
          /* ชื่อสาขา / ร้าน */
          /*#__PURE__*/React.createElement("span", {
        style: {
          whiteSpace: 'nowrap',
          overflow: 'hidden',
          textOverflow: 'ellipsis'
        }
      }, branchName),
          !isSingleStore && /*#__PURE__*/React.createElement("i", {
        className: "bi bi-chevron-down",
        style: {
          position: 'absolute',
          right: '14px',
          top: '50%',
          transform: 'translateY(-50%)',
          color: c.muted,
          fontSize: '11px',
          pointerEvents: 'none'
        }
      })
      )
      )
      ),

    /* หมายเหตุ (ไม่บังคับ) */
    /*#__PURE__*/React.createElement("div", {
        className: "mb-4"
      },
      /*#__PURE__*/React.createElement("label", {
        className: "block text-sm font-bold text-slate-700 mb-2 flex items-center justify-between"
      },
        /*#__PURE__*/React.createElement("span", {
        className: "flex items-center gap-1.5"
      },
          /*#__PURE__*/React.createElement("i", {
        className: "bi bi-pencil-square text-slate-500 text-base"
      }),
        "หมายเหตุ (ไม่บังคับ)"
      ),
        /*#__PURE__*/React.createElement("span", {
        className: "text-xs font-normal text-slate-400"
      }, "บันทึกข้อมูลเพิ่มเติม")
      ),
      /*#__PURE__*/React.createElement("div", {
        style: { position: 'relative' }
      },
        /*#__PURE__*/React.createElement("div", {
        style: {
          position: 'absolute',
          left: '10px',
          top: '50%',
          transform: 'translateY(-50%)',
          width: '34px',
          height: '34px',
          borderRadius: '10px',
          background: '#f1f5f9',
          border: '1px solid #e2e8f0',
          display: 'flex',
          alignItems: 'center',
          justifyContent: 'center',
          color: '#64748b',
          pointerEvents: 'none',
          zIndex: 1
        }
      }, /*#__PURE__*/React.createElement("i", {
        className: "bi bi-pen-fill",
        style: { fontSize: '15px' }
      })),
        /*#__PURE__*/React.createElement("input", {
        type: "text",
        value: note,
        onChange: e => setNote(e.target.value),
        placeholder: "ระบุหมายเหตุเพิ่มเติม (ถ้ามี)",
        className: "w-full outline-none transition-all focus:bg-white focus:border-slate-400 focus:ring-4 focus:ring-slate-200/50 hover:border-slate-300",
        style: {
          width: '100%',
          border: '2px solid #e2e8f0',
          background: '#f8fafc',
          borderRadius: '14px',
          padding: '12px 14px 12px 54px',
          fontSize: '14px',
          fontWeight: '500',
          color: '#1e293b',
          boxSizing: 'border-box'
        }
      })
      )
      ),

    /* ชื่อพนักงาน & ยืนยันบันทึกรายการ อยู่บรรทัดเดียวกัน โดยแถบบันทึกรายการเด่นกว่า */
    /*#__PURE__*/React.createElement("div", {
        style: {
          display: 'flex',
          gap: '12px',
          alignItems: 'flex-end',
          width: '100%'
        }
      },
      /* พนักงาน (ผู้บันทึก) 42% */
      /*#__PURE__*/React.createElement("div", {
        style: {
          flex: '0 0 42%',
          minWidth: 0
        }
      },
        /*#__PURE__*/React.createElement("label", {
        className: "block text-sm font-bold text-slate-700 mb-2 flex items-center gap-1.5"
      },
          /*#__PURE__*/React.createElement("i", {
        className: "bi bi-person-badge text-slate-900 text-base"
      }),
          /*#__PURE__*/React.createElement("span", {
        style: { whiteSpace: 'nowrap', overflow: 'hidden', textOverflow: 'ellipsis' }
      }, "พนักงาน")
      ),
        /*#__PURE__*/React.createElement("div", {
        style: { position: 'relative' }
      },
          /*#__PURE__*/React.createElement("div", {
        style: {
          position: 'absolute',
          left: '8px',
          top: '50%',
          transform: 'translateY(-50%)',
          width: '34px',
          height: '34px',
          borderRadius: '10px',
          background: '#f1f5f9',
          border: '1px solid #cbd5e1',
          display: 'flex',
          alignItems: 'center',
          justifyContent: 'center',
          color: '#0f172a',
          pointerEvents: 'none',
          zIndex: 1
        }
      }, /*#__PURE__*/React.createElement("i", {
        className: "bi bi-person-fill",
        style: { fontSize: '17px' }
      })),
          /*#__PURE__*/React.createElement("input", {
        type: "text",
        value: employee,
        list: "staff-list",
        onChange: e => setEmployee(e.target.value),
        placeholder: "ชื่อพนักงาน...",
        className: "w-full outline-none transition-all focus:bg-white focus:border-slate-900 hover:border-slate-400",
        style: {
          width: '100%',
          height: '52px',
          border: '2px solid #e2e8f0',
          background: '#f8fafc',
          borderRadius: '14px',
          padding: '0 10px 0 48px',
          fontSize: '14px',
          fontWeight: '700',
          color: '#0f172a',
          boxSizing: 'border-box'
        }
      }),
          /*#__PURE__*/React.createElement("datalist", { id: "staff-list" },
        (typeof window !== 'undefined' && window.getDB && window.getDB() && Array.isArray(window.getDB().users) ? window.getDB().users.filter(u => u && (u.role === 'admin' || u.role === 'staff')).map(u => /*#__PURE__*/React.createElement("option", { key: u.id || u.name, value: u.name || '' })) : [])
      )
      )
      ),

      /* ยืนยันบันทึกรายการ 58% (เด่นกว่า ชัดเจน สวยงาม) */
      /*#__PURE__*/React.createElement("div", {
        style: {
          flex: '1 1 58%',
          minWidth: 0
        }
      },
        /*#__PURE__*/React.createElement("button", {
        type: "button",
        onClick: add,
        disabled: isSaving,
        className: "w-full text-white font-bold transition-all duration-200 flex justify-center items-center gap-2 cursor-pointer hover:shadow-xl hover:-translate-y-0.5 active:translate-y-0 active:scale-[0.99] disabled:opacity-60 disabled:cursor-not-allowed disabled:transform-none",
        style: {
          height: '52px',
          background: saveSuccess ? '#16a34a' : '#0f172a',
          borderRadius: '14px',
          padding: '0 16px',
          fontSize: '15.5px',
          fontWeight: '800',
          letterSpacing: '0.3px',
          boxShadow: saveSuccess ? '0 8px 24px rgba(22, 163, 74, 0.32)' : '0 8px 20px rgba(15, 23, 42, 0.25)',
          border: 'none',
          boxSizing: 'border-box',
          whiteSpace: 'nowrap'
        }
      }, /*#__PURE__*/React.createElement("i", {
        className: saveSuccess ? "bi bi-check2-circle text-xl" : isSaving ? "bi bi-arrow-repeat animate-spin text-lg" : "bi bi-floppy2-fill text-lg"
      }), saveSuccess ? "✓ บันทึกเรียบร้อย!" : isSaving ? "กำลังบันทึก..." : "ยืนยันบันทึกรายการ")
      )
      ))), /*#__PURE__*/React.createElement("div", {
        className: "flex flex-col gap-4",
        style: { minWidth: 0, width: '100%' }
      },
      /* ── แถบการ์ดบันทึกยอดเงินสดจริงรายวัน (Daily Cash Drawer Balance - White Theme) ── */
      /*#__PURE__*/React.createElement("div", {
        style: {
          background: '#ffffff',
          borderRadius: '16px',
          padding: '16px',
          boxShadow: '0 2px 10px rgba(0,0,0,0.03)',
          border: `1.5px solid ${c.line}`
        }
      },
        /* Title & Actions (Date Selector + History Button) */
        /*#__PURE__*/React.createElement("div", {
        style: { display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '12px', flexWrap: 'wrap', gap: '8px' }
      },
          /*#__PURE__*/React.createElement("div", { style: { display: 'flex', alignItems: 'center', gap: '10px' } },
            /*#__PURE__*/React.createElement("div", {
        style: { width: '36px', height: '36px', borderRadius: '10px', background: '#f1f5f9', color: '#0f172a', display: 'flex', alignItems: 'center', justifyContent: 'center', fontSize: '18px', border: '1px solid #cbd5e1' }
      }, /*#__PURE__*/React.createElement("i", { className: "bi bi-cash-coin" })),
            /*#__PURE__*/React.createElement("div", null,
              /*#__PURE__*/React.createElement("div", { style: { fontSize: '14px', fontWeight: '800', display: 'flex', alignItems: 'center', gap: '6px', color: '#0f172a' } },
        "บันทึกยอดเงินสดจริงรายวัน",
                /*#__PURE__*/React.createElement("span", {
          style: { fontSize: '11px', fontWeight: '700', padding: '1px 8px', borderRadius: '999px', background: '#f1f5f9', color: '#0f172a', border: '1px solid #cbd5e1' }
        }, curBranchLabel)
      ),
              /*#__PURE__*/React.createElement("div", { style: { fontSize: '11px', color: '#64748b' } }, "ยอดเงินสดนับจริงในลิ้นชักก่อนปิดร้าน")
      )
      ),
          /* Action buttons: Date picker & History */
          /*#__PURE__*/React.createElement("div", { style: { display: 'flex', alignItems: 'center', gap: '8px', flexWrap: 'wrap' } },
            /* Date Selector Pill with Prev/Next buttons */
            /*#__PURE__*/React.createElement("div", {
        style: {
          display: 'inline-flex',
          alignItems: 'center',
          gap: '4px',
          background: '#f8fafc',
          padding: '3px 6px',
          borderRadius: '9px',
          border: '1.5px solid #cbd5e1'
        }
      },
              /* Previous Day Button */
              /*#__PURE__*/React.createElement("button", {
        type: "button",
        onClick: () => shiftCashDate(-1),
        title: "วันก่อนหน้า",
        style: {
          border: 'none',
          background: 'transparent',
          cursor: 'pointer',
          padding: '3px 6px',
          borderRadius: '6px',
          display: 'flex',
          alignItems: 'center',
          color: '#0f172a',
          fontSize: '13px',
          fontWeight: '800'
        }
      }, /*#__PURE__*/React.createElement("i", { className: "bi bi-chevron-left" })),
              /* Calendar Icon */
              /*#__PURE__*/React.createElement("i", { className: "bi bi-calendar3", style: { color: '#0f172a', fontSize: '12px' } }),
              /* Date Input */
              /*#__PURE__*/React.createElement("input", {
        type: "date",
        value: targetDateStr,
        onChange: e => {
          if (e.target.value) {
            setSelectedCashDate(e.target.value);
            setListDateFilter(e.target.value);
          }
        },
        title: "เลือกวันที่ต้องการบันทึกหรือดูยอดเงินสด",
        style: {
          border: 'none',
          background: 'transparent',
          outline: 'none',
          fontSize: '12.5px',
          fontWeight: '700',
          color: '#0f172a',
          cursor: 'pointer',
          fontFamily: 'inherit'
        }
      }),
              /* Next Day Button */
              /*#__PURE__*/React.createElement("button", {
        type: "button",
        onClick: () => shiftCashDate(1),
        title: "วันถัดไป",
        style: {
          border: 'none',
          background: 'transparent',
          cursor: 'pointer',
          padding: '3px 6px',
          borderRadius: '6px',
          display: 'flex',
          alignItems: 'center',
          color: '#0f172a',
          fontSize: '13px',
          fontWeight: '800'
        }
      }, /*#__PURE__*/React.createElement("i", { className: "bi bi-chevron-right" }))
      ),
            /* History Button */
            /*#__PURE__*/React.createElement("button", {
        type: "button",
        onClick: () => setShowCashHistoryModal(true),
        title: "ดูประวัติการบันทึกย้อนหลัง",
        style: {
          display: 'inline-flex',
          alignItems: 'center',
          gap: '5px',
          padding: '6px 12px',
          borderRadius: '9px',
          background: '#f8fafc',
          border: '1.5px solid #cbd5e1',
          color: '#0f172a',
          fontSize: '12px',
          fontWeight: '700',
          cursor: 'pointer',
          transition: 'all 0.15s'
        }
      },
              /*#__PURE__*/React.createElement("i", { className: "bi bi-clock-history", style: { color: '#0f172a' } }),
        "ประวัติย้อนหลัง"
      )
      )
      ),
        /* 3 Grids: 1. เงินสดวันนี้ | 2. เงินสดเมื่อวาน | 3. เงินสดรวม */
        /*#__PURE__*/React.createElement("div", {
        style: { display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(150px, 1fr))', gap: '10px', marginBottom: '12px' }
      },
          /* Grid 1: เงินสดวันนี้ */
          /*#__PURE__*/React.createElement("div", {
        style: { background: '#ffffff', borderRadius: '12px', padding: '12px 13px', border: '1.5px solid #0f172a', display: 'flex', flexDirection: 'column', justifyContent: 'space-between' }
      },
            /* Line 1: Bold Large Heading & Icon */
            /*#__PURE__*/React.createElement("div", {
        style: { fontSize: '15.5px', color: '#0f172a', fontWeight: '800', display: 'flex', alignItems: 'center', gap: '6px', whiteSpace: 'nowrap', marginBottom: '4px' }
      },
              /*#__PURE__*/React.createElement("i", { className: "bi bi-pencil-square", style: { fontSize: '17px', fontWeight: '800', color: '#0f172a', WebkitTextStroke: '0.35px #0f172a' } }),
              targetDateStr === todayISO() ? "เงินสดวันนี้" : `เงินสด (${formatCashDate(targetDateStr)})`
      ),
            /* Line 2: Status Badge ("คำนวณอัตโนมัติ" / "✓ บันทึกแล้ว") */
            /*#__PURE__*/React.createElement("div", { style: { marginBottom: '7px' } },
        todaySavedRecord ? /*#__PURE__*/React.createElement("span", {
          style: { display: 'inline-block', fontSize: '10.5px', background: '#0f172a', color: '#ffffff', padding: '2px 8px', borderRadius: '6px', fontWeight: '700', whiteSpace: 'nowrap' }
        }, "✓ บันทึกแล้ว") : /*#__PURE__*/React.createElement("span", {
          style: { display: 'inline-block', fontSize: '10.5px', background: '#f1f5f9', color: '#334155', border: '1px solid #cbd5e1', padding: '2px 8px', borderRadius: '6px', fontWeight: '700', whiteSpace: 'nowrap' }
        }, "คำนวณอัตโนมัติ")
      ),
            /*#__PURE__*/React.createElement("div", { style: { display: 'flex', alignItems: 'center', gap: '4px' } },
              /*#__PURE__*/React.createElement("span", { style: { fontSize: '17px', fontWeight: '800', color: '#ea580c' } }, "฿"),
              /*#__PURE__*/React.createElement("input", {
        type: "number",
        value: actualCashInput,
        onChange: e => {
          setActualCashInput(e.target.value);
          setIsDirtyCash(true);
        },
        placeholder: "0.00",
        style: {
          width: '100%',
          background: '#f8fafc',
          border: '1.5px solid #cbd5e1',
          borderRadius: '8px',
          color: '#0f172a',
          fontSize: '18px',
          fontWeight: '800',
          padding: '4px 8px',
          outline: 'none',
          fontFamily: 'monospace'
        }
      })
      ),
            /* Difference Indicator */
            /*#__PURE__*/React.createElement("div", { style: { fontSize: '11px', marginTop: '5px', fontWeight: '700' } },
        cashDiff === 0 ? (
                /*#__PURE__*/React.createElement("span", { style: { color: '#16a34a', display: 'flex', alignItems: 'center', gap: '3px' } },
                  /*#__PURE__*/React.createElement("i", { className: "bi bi-check-circle-fill", style: { fontSize: '11px' } }),
          `ตรงตามระบบ (฿${Math.round(systemEstimatedCash).toLocaleString()})`
        )
        ) : cashDiff > 0 ? (
                /*#__PURE__*/React.createElement("span", { style: { color: '#16a34a', display: 'flex', alignItems: 'center', gap: '3px' } },
                  /*#__PURE__*/React.createElement("i", { className: "bi bi-arrow-up-circle-fill", style: { fontSize: '11px' } }),
          `เงินเกิน +฿${Math.round(cashDiff).toLocaleString()} (ระบบ: ฿${Math.round(systemEstimatedCash).toLocaleString()})`
        )
        ) : (
                /*#__PURE__*/React.createElement("span", { style: { color: '#dc2626', display: 'flex', alignItems: 'center', gap: '3px' } },
                  /*#__PURE__*/React.createElement("i", { className: "bi bi-arrow-down-circle-fill", style: { fontSize: '11px' } }),
          `เงินขาด -฿${Math.round(Math.abs(cashDiff)).toLocaleString()} (ระบบ: ฿${Math.round(systemEstimatedCash).toLocaleString()})`
        )
        )
      )
      ),

          /* Grid 2: เงินสดเมื่อวาน */
          /*#__PURE__*/React.createElement("div", {
        style: { background: '#f8fafc', borderRadius: '12px', padding: '12px 13px', border: '1.5px solid #cbd5e1', display: 'flex', flexDirection: 'column', justifyContent: 'space-between' }
      },
            /*#__PURE__*/React.createElement("div", null,
              /* Line 1: Bold Large Heading & Icon */
              /*#__PURE__*/React.createElement("div", {
        style: { fontSize: '15.5px', color: '#0f172a', fontWeight: '800', display: 'flex', alignItems: 'center', gap: '6px', whiteSpace: 'nowrap', marginBottom: '4px' }
      },
                /*#__PURE__*/React.createElement("i", { className: "bi bi-arrow-counterclockwise", style: { fontSize: '17px', fontWeight: '800', color: '#0f172a', WebkitTextStroke: '0.45px #0f172a' } }),
        targetDateStr === todayISO() ? "เงินสดเมื่อวาน" : "เงินสดก่อนหน้า"
      ),
              /* Line 2: Secondary Badge */
              /*#__PURE__*/React.createElement("div", { style: { marginBottom: '7px' } },
                /*#__PURE__*/React.createElement("span", {
          style: { display: 'inline-block', fontSize: '10.5px', background: '#e2e8f0', color: '#334155', padding: '2px 8px', borderRadius: '6px', fontWeight: '700', whiteSpace: 'nowrap' }
        }, yesterdayDateStr ? `ของวันที่ ${formatCashDate(yesterdayDateStr)}` : "ยังไม่มีบันทึกก่อนหน้า")
      )
      ),
            /*#__PURE__*/React.createElement("div", { style: { fontSize: '20px', fontWeight: '800', color: '#ea580c', fontFamily: 'monospace', lineHeight: '1.2' } },
        baht(yesterdayCash)
      )
      ),

          /* Grid 3: เงินสดรวม */
          /*#__PURE__*/React.createElement("div", {
        onClick: () => {
          if (totalAccumulatedCash > 0 && typeof setDepositCashInput === 'function') {
            setDepositCashInput(String(Math.round(totalAccumulatedCash)));
          }
        },
        title: "คลิกเพื่อนำยอดนี้ไปใส่ในช่องขึ้นเงินสดด้านล่าง (สรุปยอดสะสมจนกว่าจะขึ้นเงิน)",
        style: {
          background: '#f8fafc',
          borderRadius: '12px',
          padding: '12px 13px',
          border: '1.5px solid #cbd5e1',
          cursor: totalAccumulatedCash > 0 ? 'pointer' : 'default',
          transition: 'all 0.15s ease',
          display: 'flex',
          flexDirection: 'column',
          justifyContent: 'space-between'
        }
      },
            /*#__PURE__*/React.createElement("div", null,
              /* Line 1: Bold Large Heading & Icon */
              /*#__PURE__*/React.createElement("div", {
        style: { fontSize: '15.5px', color: '#0f172a', fontWeight: '800', display: 'flex', alignItems: 'center', gap: '6px', whiteSpace: 'nowrap', marginBottom: '4px' }
      },
                /*#__PURE__*/React.createElement("i", { className: "bi bi-wallet2", style: { fontSize: '17px', fontWeight: '800', color: '#0f172a', WebkitTextStroke: '0.35px #0f172a' } }),
        "เงินสดรวม"
      ),
              /* Line 2: Badge ("สะสมรอขึ้นเงิน") */
              /*#__PURE__*/React.createElement("div", { style: { marginBottom: '7px' } },
                /*#__PURE__*/React.createElement("span", {
          style: { display: 'inline-block', fontSize: '10.5px', background: '#0f172a', color: '#ffffff', padding: '2px 8px', borderRadius: '6px', fontWeight: '700', whiteSpace: 'nowrap' }
        }, "สะสมรอขึ้นเงิน")
      )
      ),
            /*#__PURE__*/React.createElement("div", null,
              /*#__PURE__*/React.createElement("div", { style: { fontSize: '20px', fontWeight: '800', color: '#ea580c', fontFamily: 'monospace', lineHeight: '1.2' } },
        baht(totalAccumulatedCash)
      ),
              /*#__PURE__*/React.createElement("div", {
        style: { fontSize: '10.5px', color: '#64748b', marginTop: '4px', whiteSpace: 'nowrap', overflow: 'hidden', textOverflow: 'ellipsis' },
        title: effectiveDayDeposits > 0
          ? `ขึ้นเงินวันนี้แล้ว ฿${Math.round(effectiveDayDeposits).toLocaleString()} • คงเหลือรอขึ้นเงิน ฿${Math.round(totalAccumulatedCash).toLocaleString()}`
          : `สรุปยอดสะสมจนกว่าจะขึ้นเงิน (เมื่อวาน ฿${Math.round(yesterdayCash).toLocaleString()} + วันนี้ ${todayNetCash >= 0 ? '+' : ''}฿${Math.round(todayNetCash).toLocaleString()})`
      },
        effectiveDayDeposits > 0
          ? `(ขึ้นเงินแล้ว ฿${Math.round(effectiveDayDeposits).toLocaleString()})`
          : targetOutCashAmt > 0
            ? `(เมื่อวาน ${Math.round(yesterdayCash).toLocaleString()} + รับสด ${Math.round(targetInCashAmt).toLocaleString()} - จ่ายสด ${Math.round(targetOutCashAmt).toLocaleString()})`
            : yesterdayCash > 0
              ? `(เมื่อวาน ${Math.round(yesterdayCash).toLocaleString()} ${todayNetCash >= 0 ? '+' : ''}${Math.round(todayNetCash).toLocaleString()})`
              : '(สรุปสะสมจนกว่าจะขึ้นเงิน)'
      )
      )
      )
      ),
        /* Cash-out deduction breakdown (synced from รายจ่ายเงินสด / แบ่งจ่ายส่วนเงินสด) */
        targetOutCashItems.length > 0 && /*#__PURE__*/React.createElement("div", {
          style: {
            background: '#fff1f2',
            border: '1px solid #fecdd3',
            borderRadius: '10px',
            padding: '7px 10px',
            marginBottom: '10px',
            fontSize: '11px',
            color: '#9f1239'
          }
        },
          /*#__PURE__*/React.createElement("div", {
            style: { fontWeight: '800', display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: '3px' }
          },
            /*#__PURE__*/React.createElement("span", null, /*#__PURE__*/React.createElement("i", { className: "bi bi-arrow-up-right-circle-fill", style: { marginRight: '5px', color: '#e11d48' } }), `หักจ่ายเงินสดจากลิ้นชักวันนี้ (${targetOutCashItems.length} รายการ)`),
            /*#__PURE__*/React.createElement("span", { style: { fontFamily: 'monospace', fontWeight: '800' } }, `-฿${Math.round(targetOutCashAmt).toLocaleString()}`)
          ),
          /*#__PURE__*/React.createElement("div", { style: { display: 'flex', flexDirection: 'column', gap: '2px' } },
            targetOutCashItems.map((x, idx) => /*#__PURE__*/React.createElement("div", {
              key: x.id || idx,
              style: { display: 'flex', justifyContent: 'space-between', alignItems: 'center', gap: '8px', fontSize: '10.5px', color: '#881337' }
            },
              /*#__PURE__*/React.createElement("span", { style: { overflow: 'hidden', textOverflow: 'ellipsis', whiteSpace: 'nowrap' } },
                `• ${x.item}${x.isSplit ? ` (แบ่งจ่ายส่วนเงินสด จากรวม ${baht(x.totalAmount)})` : ''}`
              ),
              /*#__PURE__*/React.createElement("span", { style: { fontFamily: 'monospace', fontWeight: '700', whiteSpace: 'nowrap' } },
                `-฿${Math.round(x.cashOut).toLocaleString()}`
              )
            ))
          )
        ),
        /* Note & Save Button */
        /*#__PURE__*/React.createElement("div", { style: { display: 'flex', gap: '8px', alignItems: 'center' } },
          /*#__PURE__*/React.createElement("input", {
        type: "text",
        value: actualCashNote,
        onChange: e => {
          setActualCashNote(e.target.value);
          setIsDirtyCash(true);
        },
        placeholder: "หมายเหตุ (เช่น เงินทอนตั้งต้น 500, โอนเข้าบัญชีแล้ว...)",
        style: {
          flex: 1,
          background: '#f8fafc',
          border: '1.5px solid #e2e8f0',
          borderRadius: '8px',
          color: '#0f172a',
          fontSize: '11.5px',
          padding: '6px 10px',
          outline: 'none'
        }
      }),
          /*#__PURE__*/React.createElement("button", {
        type: "button",
        onClick: handleSaveActualCash,
        disabled: isSavingCash,
        style: {
          background: saveSuccessTick ? '#16a34a' : (todaySavedRecord && !isDirtyCash ? '#64748b' : '#0f172a'),
          color: '#fff',
          border: 'none',
          borderRadius: '8px',
          padding: '6px 14px',
          fontSize: '12px',
          fontWeight: '700',
          cursor: 'pointer',
          display: 'inline-flex',
          alignItems: 'center',
          gap: '4px',
          whiteSpace: 'nowrap',
          transition: 'all 0.2s',
          boxShadow: todaySavedRecord && !isDirtyCash ? 'none' : '0 2px 8px rgba(15,23,42,0.2)'
        }
      },
            /*#__PURE__*/React.createElement("i", { className: saveSuccessTick ? "bi bi-check-lg" : (todaySavedRecord && !isDirtyCash ? "bi bi-check2-circle" : "bi bi-floppy-fill") }),
        saveSuccessTick ? "บันทึกสำเร็จ!" : (todaySavedRecord && !isDirtyCash ? "บันทึกแล้ว" : "บันทึกยอด")
      )
      ),
        todaySavedRecord && todaySavedRecord.recordedAt && /*#__PURE__*/React.createElement("div", {
          style: { fontSize: '10px', color: '#94a3b8', marginTop: '6px', textAlign: 'right' }
        }, `บันทึกเมื่อ ${formatCashTime(todaySavedRecord.recordedAt)} โดย ${todaySavedRecord.recordedBy || 'พนักงาน'}`),

        /* ── Alert Condition: Cash > 3,000 THB and/or End-of-Month & not yet deposited ── */
        shouldAlertDeposit && /*#__PURE__*/React.createElement("div", {
          role: "alert",
          style: {
            marginTop: '12px',
            padding: '10px 14px',
            background: cashExceedsLimitNoDeposit ? 'linear-gradient(90deg, #fef2f2 0%, #fffbeb 100%)' : 'linear-gradient(90deg, #fffbeb 0%, #fef3c7 100%)',
            border: cashExceedsLimitNoDeposit ? '2px solid #ef4444' : '2px solid #f59e0b',
            borderRadius: '12px',
            display: 'flex',
            alignItems: 'center',
            justifyContent: 'space-between',
            flexWrap: 'wrap',
            gap: '10px',
            boxShadow: cashExceedsLimitNoDeposit ? '0 4px 14px rgba(239, 68, 68, 0.14)' : '0 4px 14px rgba(245, 158, 11, 0.14)'
          }
        },
          /*#__PURE__*/React.createElement("div", { style: { display: 'flex', alignItems: 'center', gap: '10px', flex: '1 1 240px' } },
            /*#__PURE__*/React.createElement("div", {
              style: { width: '32px', height: '32px', borderRadius: '9px', background: cashExceedsLimitNoDeposit ? '#ef4444' : '#d97706', color: '#ffffff', display: 'flex', alignItems: 'center', justifyContent: 'center', fontSize: '16px', flexShrink: 0 }
            }, /*#__PURE__*/React.createElement("i", { className: cashExceedsLimitNoDeposit ? "bi bi-exclamation-triangle-fill" : "bi bi-calendar2-check-fill" })),
            /*#__PURE__*/React.createElement("div", null,
              /*#__PURE__*/React.createElement("div", { style: { fontSize: '12.5px', fontWeight: '800', color: cashExceedsLimitNoDeposit ? '#991b1b' : '#92400e' } },
                cashExceedsLimitNoDeposit && endOfMonthNoDeposit
                  ? `แจ้งเตือนสิ้นเดือน + เงินสดเกิน ฿3,000 (คงเหลือ ฿${currentDrawerCashRounded.toLocaleString()})`
                  : (cashExceedsLimitNoDeposit
                      ? `แจ้งเตือน: ยอดเงินสดในลิ้นชักเกิน ฿3,000 (คงเหลือ ฿${currentDrawerCashRounded.toLocaleString()})`
                      : `แจ้งเตือนปิดสิ้นเดือน: ยังมียอดเงินสดคงเหลือ ฿${currentDrawerCashRounded.toLocaleString()} รอขึ้นเงิน`)
              ),
              /*#__PURE__*/React.createElement("div", { style: { fontSize: '11px', fontWeight: '600', color: '#b45309' } },
                endOfMonthNoDeposit
                  ? `วันสิ้นเดือน ${formatCashDate(targetDateStr)} — แนะนำขึ้นเงินสดปิดเดือน (หากยังไม่ขึ้นเงิน ระบบจะยกยอดไปเดือนถัดไปอัตโนมัติ โดยไม่กระทบยอดรายได้ประจำเดือน)`
                  : `ยังไม่ได้ทำรายการ "ขึ้นเงินสดเป็นเงินโอน" ประจำวันที่ ${formatCashDate(targetDateStr)} กรุณานำเงินสดขึ้นโอนเข้าบัญชี`
              )
            )
          ),
          /*#__PURE__*/React.createElement("button", {
            type: "button",
            onClick: () => handleOpenDepositModal(currentDrawerCashRounded),
            style: {
              background: cashExceedsLimitNoDeposit ? '#dc2626' : '#d97706',
              color: '#ffffff',
              border: 'none',
              borderRadius: '9px',
              padding: '7px 14px',
              fontSize: '12px',
              fontWeight: '800',
              cursor: 'pointer',
              display: 'inline-flex',
              alignItems: 'center',
              gap: '5px',
              whiteSpace: 'nowrap',
              boxShadow: '0 2px 8px rgba(220, 38, 38, 0.25)'
            }
          },
            /*#__PURE__*/React.createElement("i", { className: "bi bi-arrow-up-right-circle-fill" }),
            "ขึ้นเงินสดทันที"
          )
        ),

        /* ── แถบเฉพาะ: บันทึกรายการขึ้นเงินสด (โทนขาว-ดำ-เทาอ่อน + สีเงินสด/เงินโอน) ── */
        /*#__PURE__*/React.createElement("div", {
          style: {
            marginTop: '12px',
            padding: '12px 14px',
            background: '#f8fafc',
            borderRadius: '12px',
            border: '1.5px solid #cbd5e1',
            boxShadow: '0 2px 8px rgba(15, 23, 42, 0.04)'
          }
        },
          /* Panel Header */
          /*#__PURE__*/React.createElement("div", {
          style: { display: 'flex', alignItems: 'center', justifyContent: 'space-between', flexWrap: 'wrap', gap: '8px', marginBottom: '10px' }
        },
            /* Left Title */
            /*#__PURE__*/React.createElement("div", { style: { display: 'flex', alignItems: 'center', gap: '8px' } },
              /*#__PURE__*/React.createElement("div", {
          style: { width: '28px', height: '28px', borderRadius: '8px', background: '#0f172a', color: '#ffffff', display: 'flex', alignItems: 'center', justifyContent: 'center', fontSize: '14px' }
        }, /*#__PURE__*/React.createElement("i", { className: "bi bi-arrow-left-right" })),
              /*#__PURE__*/React.createElement("div", null,
                /*#__PURE__*/React.createElement("div", { style: { fontSize: '13px', fontWeight: '800', color: '#0f172a', display: 'flex', alignItems: 'center', gap: '6px' } },
          "บันทึกรายการขึ้นเงินสด",
                  /*#__PURE__*/React.createElement("span", {
            onClick: () => handleOpenDepositModal(),
            title: "เปิดหน้าต่างทำรายการขึ้นเงินสดเป็นเงินโอน",
            style: { fontSize: '10px', fontWeight: '700', padding: '1px 7px', borderRadius: '99px', background: '#2563eb', color: '#ffffff', cursor: 'pointer' }
          }, "ขึ้นเป็นเงินโอน")
        ),
                /*#__PURE__*/React.createElement("div", { style: { fontSize: '10.5px', color: '#64748b', fontWeight: '500' } },
          "นำเงินสดในลิ้นชักเข้าบัญชีเงินโอนร้าน (หักเงินสด เพิ่มเงินโอน)"
        )
        )
        ),
            /* Right Summary Badges */
            /*#__PURE__*/React.createElement("div", { style: { display: 'flex', alignItems: 'center', gap: '6px', flexWrap: 'wrap' } },
              /* Badges: Total deposited */
              /*#__PURE__*/React.createElement("div", {
          style: { padding: '3px 9px', borderRadius: '8px', background: '#ffffff', border: '1px solid #cbd5e1', fontSize: '11px', fontWeight: '700', color: '#0f172a' }
        }, dayTotalFees > 0
          ? `ขึ้นเงินวันนี้: ฿${Math.round(effectiveDayDeposits).toLocaleString()} (เข้าโอน ฿${Math.round(effectiveDayNetDeposits).toLocaleString()} · ค่าบริการ ฿${Math.round(dayTotalFees).toLocaleString()})`
          : `ขึ้นเงินวันนี้: ฿${Math.round(effectiveDayDeposits).toLocaleString()}`),
              /* Badge: Remaining cash */
              /*#__PURE__*/React.createElement("div", {
          style: { padding: '3px 9px', borderRadius: '8px', background: '#ffffff', border: '1px solid #cbd5e1', fontSize: '11px', fontWeight: '700', color: '#ea580c' }
        }, `เงินสดคงเหลือสุทธิ: ฿${Math.round(systemEstimatedCash).toLocaleString()}`)
        )
        ),

          /* Form Row */
          /*#__PURE__*/React.createElement("div", {
          style: { display: 'flex', gap: '8px', alignItems: 'center', flexWrap: 'wrap', marginBottom: '8px' }
        },
            /* Amount Input */
            /*#__PURE__*/React.createElement("div", { style: { display: 'flex', alignItems: 'center', gap: '4px', flex: '1 1 140px' } },
              /*#__PURE__*/React.createElement("span", { style: { fontSize: '14px', fontWeight: '800', color: '#0f172a' } }, "฿"),
              /*#__PURE__*/React.createElement("input", {
          type: "number",
          value: depositCashInput,
          onChange: e => setDepositCashInput(e.target.value),
          placeholder: "จำนวนเงินที่ขึ้นเงินโอน...",
          style: {
            width: '100%',
            background: '#ffffff',
            border: '1.5px solid #cbd5e1',
            borderRadius: '8px',
            color: '#0f172a',
            fontSize: '14px',
            fontWeight: '800',
            padding: '5px 8px',
            outline: 'none',
            fontFamily: 'monospace'
          }
        })
        ),
            /* Note Input */
            /*#__PURE__*/React.createElement("input", {
          type: "text",
          value: depositCashNote,
          onChange: e => setDepositCashNote(e.target.value),
          placeholder: "หมายเหตุ (เช่น นำฝากเข้าบัญชี ธ.กสิกรไทย, ฝากตู้ CDM...)",
          style: {
            flex: '2 1 200px',
            background: '#ffffff',
            border: '1.5px solid #cbd5e1',
            borderRadius: '8px',
            color: '#0f172a',
            fontSize: '11.5px',
            padding: '6px 10px',
            outline: 'none'
          }
        }),
            /* Save Button -> Launches 2-Step Confirmation & Image-3 Keypad Popup */
            /*#__PURE__*/React.createElement("button", {
          type: "button",
          onClick: () => handleOpenDepositModal(),
          disabled: isSavingDeposit,
          style: {
            background: depositSuccessTick ? '#16a34a' : '#0f172a',
            color: '#ffffff',
            border: 'none',
            borderRadius: '8px',
            padding: '6px 14px',
            fontSize: '12px',
            fontWeight: '700',
            cursor: 'pointer',
            display: 'inline-flex',
            alignItems: 'center',
            gap: '5px',
            whiteSpace: 'nowrap',
            transition: 'all 0.2s',
            boxShadow: '0 2px 8px rgba(15,23,42,0.18)'
          }
        },
              /*#__PURE__*/React.createElement("i", { className: depositSuccessTick ? "bi bi-check-lg" : "bi bi-arrow-up-right-circle-fill" }),
          depositSuccessTick ? "ขึ้นเงินสำเร็จ!" : "บันทึกขึ้นเงินสด"
        )
        ),

          /* Deposits History — Unified Single Store (or multi-branch only when branches.length > 1) */
          (() => {
            const scopedDeposits = showAllDepositHistory
              ? activeDepositsList
              : activeDepositsList.filter(d => d.date === targetDateStr);
            const sortedScoped = [...scopedDeposits].sort((a, b) => (b.recordedAt || b.date || '').localeCompare(a.recordedAt || a.date || ''));

            const renderBranchDepositCol = (title, list) => {
              const totalAmt = list.reduce((s, d) => s + (Number(d.amount) || 0), 0);
              return /*#__PURE__*/React.createElement("div", {
                style: {
                  background: '#ffffff',
                  borderRadius: '10px',
                  border: '1px solid #cbd5e1',
                  padding: '8px 10px',
                  display: 'flex',
                  flexDirection: 'column',
                  gap: '6px',
                  minWidth: 0
                }
              },
                /* Column Store Header */
                /*#__PURE__*/React.createElement("div", {
                  style: { display: 'flex', alignItems: 'center', justifyContent: 'space-between', paddingBottom: '5px', borderBottom: '1px solid #e2e8f0', gap: '6px' }
                },
                  /*#__PURE__*/React.createElement("span", { style: { fontSize: '11.5px', fontWeight: '800', color: '#0f172a', display: 'inline-flex', alignItems: 'center', gap: '5px' } },
                    /*#__PURE__*/React.createElement("i", { className: "bi bi-shop" }),
                    title
                  ),
                  /*#__PURE__*/React.createElement("span", {
                    style: { fontSize: '10.5px', fontWeight: '700', background: '#f1f5f9', color: '#0f172a', padding: '1px 7px', borderRadius: '99px', border: '1px solid #e2e8f0' }
                  }, `${list.length} รายการ · ${baht(totalAmt)}`)
                ),
                list.length > 0
                  ? /*#__PURE__*/React.createElement("div", { style: { display: 'flex', flexDirection: 'column', gap: '5px', maxHeight: showAllDepositHistory ? '340px' : 'none', overflowY: showAllDepositHistory ? 'auto' : 'visible' } },
                      list.map(dep => /*#__PURE__*/React.createElement("div", {
                        key: dep.id,
                        style: {
                          display: 'flex',
                          alignItems: 'center',
                          justifyContent: 'space-between',
                          padding: '5px 8px',
                          background: '#f8fafc',
                          borderRadius: '8px',
                          border: '1px solid #e2e8f0',
                          fontSize: '11px',
                          gap: '6px'
                        }
                      },
                        /*#__PURE__*/React.createElement("div", { style: { display: 'flex', alignItems: 'center', gap: '6px', flexWrap: 'wrap', minWidth: 0 } },
                          /*#__PURE__*/React.createElement("span", { style: { color: '#64748b', fontWeight: '600', fontSize: '10.5px' } },
                            showAllDepositHistory ? `${formatCashDate(dep.date)} ` : '',
                            dep.recordedAt ? formatCashTime(dep.recordedAt) : ''
                          ),
                          /*#__PURE__*/React.createElement("span", { style: { color: '#ea580c', fontWeight: '800', fontFamily: 'monospace', fontSize: '12px' } },
                            baht(dep.amount)
                          ),
                          Number(dep.feeAmount || 0) > 0 && /*#__PURE__*/React.createElement("span", {
                            style: { color: '#475569', background: '#f1f5f9', padding: '1px 5px', borderRadius: '4px', border: '1px solid #cbd5e1', fontSize: '10px', fontWeight: '700' }
                          }, `ค่าบริการ ฿${Math.round(Number(dep.feeAmount)).toLocaleString()}`),
                          Number(dep.feeAmount || 0) > 0 && /*#__PURE__*/React.createElement("span", {
                            style: { color: '#2563eb', background: '#eff6ff', padding: '1px 5px', borderRadius: '4px', border: '1px solid #bfdbfe', fontSize: '10px', fontWeight: '700' }
                          }, `เข้าโอน ฿${Math.round(Number(dep.netTransferAmount != null ? dep.netTransferAmount : (dep.amount - dep.feeAmount))).toLocaleString()}`),
                          dep.note && /*#__PURE__*/React.createElement("span", {
                            style: { color: '#475569', background: '#f1f5f9', padding: '1px 6px', borderRadius: '4px', border: '1px solid #e2e8f0', fontSize: '10.5px' }
                          }, dep.note),
                          dep.recordedBy && /*#__PURE__*/React.createElement("span", { style: { color: '#94a3b8', fontSize: '10px' } },
                            `👤 ${dep.recordedBy}`
                          )
                        ),
                        /*#__PURE__*/React.createElement("button", {
                          type: "button",
                          onClick: () => handleDeleteCashDeposit(dep.id),
                          title: "ลบรายการขึ้นเงินนี้",
                          style: { border: 'none', background: 'transparent', color: '#dc2626', cursor: 'pointer', padding: '2px 5px', fontSize: '11px', flexShrink: 0 }
                        }, /*#__PURE__*/React.createElement("i", { className: "bi bi-trash" }))
                      ))
                    )
                  : /*#__PURE__*/React.createElement("div", {
                      style: { fontSize: '10.5px', color: '#94a3b8', fontStyle: 'italic', padding: '4px 2px', textAlign: 'center' }
                    }, "ไม่มีรายการขึ้นเงินสด")
              );
            };

            return /*#__PURE__*/React.createElement("div", {
              style: { marginTop: '8px', paddingTop: '8px', borderTop: '1px dashed #cbd5e1' }
            },
              /* Header for history */
              /*#__PURE__*/React.createElement("div", {
                style: { display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: '8px', flexWrap: 'wrap', gap: '6px' }
              },
                /*#__PURE__*/React.createElement("span", { style: { fontSize: '11px', fontWeight: '700', color: '#0f172a', display: 'flex', alignItems: 'center', gap: '4px' } },
                  /*#__PURE__*/React.createElement("i", { className: "bi bi-clock-history" }),
                  isSingleStore
                    ? (showAllDepositHistory
                        ? `ประวัติการขึ้นเงินสดทั้งหมด (${activeDepositsList.length} รายการ)`
                        : `ประวัติการขึ้นเงินสด (${formatCashDate(targetDateStr)})`)
                    : (showAllDepositHistory
                        ? `ประวัติการขึ้นเงินสดทั้งหมด (${activeDepositsList.length} รายการ)`
                        : `ประวัติการขึ้นเงินสด (${formatCashDate(targetDateStr)})`)
                ),
                activeDepositsList.length > 0 && /*#__PURE__*/React.createElement("button", {
                  type: "button",
                  onClick: () => setShowAllDepositHistory(!showAllDepositHistory),
                  style: { border: 'none', background: 'transparent', color: '#0f172a', fontSize: '10.5px', fontWeight: '700', cursor: 'pointer', textDecoration: 'underline' }
                }, showAllDepositHistory ? "ซ่อนประวัติทั้งหมด" : `ดูประวัติขึ้นเงินทั้งหมด (${activeDepositsList.length} รายการ)`)
              ),
              isSingleStore
                ? renderBranchDepositCol(singleStoreName, sortedScoped)
                : /*#__PURE__*/React.createElement("div", {
                    style: { display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(175px, 1fr))', gap: '8px' }
                  },
                    (branches || []).map(b => renderBranchDepositCol(b.name, sortedScoped.filter(d => !d.branchId || d.branchId === b.id)))
                  )
            );
          })()
        )
      ),

      /* ── รายการล่าสุด ── */
      /*#__PURE__*/React.createElement("div", {
        className: "bg-white rounded-2xl border border-slate-200 p-6 shadow-sm flex flex-col",
        style: {
          minHeight: '500px'
        }
      },
      /*#__PURE__*/React.createElement("div", {
        className: "mb-4",
        style: { display: 'flex', alignItems: 'center', justifyContent: 'space-between', gap: '10px', flexWrap: 'wrap' }
      },
      /*#__PURE__*/React.createElement("h2", {
        className: "text-lg font-bold",
        style: { color: c.ink, margin: 0 }
      }, "รายการล่าสุด"),
        (!isSingleStore && branches && branches.length > 1 && setActiveId)
          ? /*#__PURE__*/React.createElement("div", {
              style: { display: 'flex', alignItems: 'center', gap: '6px', padding: '6px 12px 6px 10px', borderRadius: '10px', background: '#f8fafc', border: '1.5px solid #cbd5e1' }
            },
              /*#__PURE__*/React.createElement("i", { className: "bi bi-building-fill", style: { color: '#0f172a', fontSize: '14px' } }),
              /*#__PURE__*/React.createElement("select", {
                value: activeId,
                onChange: e => setActiveId(e.target.value),
                title: "เปลี่ยนสาขา",
                style: { border: 'none', background: 'transparent', outline: 'none', cursor: 'pointer', fontSize: '13.5px', fontWeight: '800', color: '#0f172a' }
              }, branches.map(b => /*#__PURE__*/React.createElement("option", { key: b.id, value: b.id }, b.name)))
            )
          : null
      ), /*#__PURE__*/React.createElement("div", {
        className: "space-y-3 mb-4"
      }, /*#__PURE__*/React.createElement("div", {
        style: {
          position: 'relative'
        }
      }, /*#__PURE__*/React.createElement("i", {
        className: "bi bi-search",
        style: {
          position: 'absolute',
          left: '14px',
          top: '50%',
          transform: 'translateY(-50%)',
          color: '#94a3b8'
        }
      }), /*#__PURE__*/React.createElement("input", {
        type: "text",
        value: searchTerm,
        onChange: e => setSearchTerm(e.target.value),
        placeholder: "ค้นหารายการ, ลูกค้า, ออเดอร์, หมายเหตุ...",
        style: {
          width: '100%',
          border: `1px solid ${c.line}`,
          borderRadius: '10px',
          padding: '9px 14px 9px 38px',
          fontSize: '13px',
          outline: 'none'
        }
      })), /*#__PURE__*/React.createElement("div", {
        className: "flex gap-2 items-center"
      },
      /* Date Switcher Pill (< [orange cal icon] วันพุธ 4 พ.ย. 2569 >) */
      /*#__PURE__*/React.createElement("div", {
        style: {
          display: 'flex',
          alignItems: 'center',
          justifyContent: 'space-between',
          flex: 1,
          minWidth: 0,
          background: '#ffffff',
          border: '1.5px solid #e2e8f0',
          borderRadius: '9999px',
          padding: '4px 10px',
          height: '38px',
          boxSizing: 'border-box',
          position: 'relative'
        }
      },
        /* Prev Day Button (<) */
        /*#__PURE__*/React.createElement("button", {
        type: "button",
        onClick: (e) => {
          e.stopPropagation();
          shiftListDate(-1);
        },
        title: "วันก่อนหน้า",
        style: {
          border: 'none',
          background: 'transparent',
          cursor: 'pointer',
          padding: '4px 8px',
          display: 'flex',
          alignItems: 'center',
          justifyContent: 'center',
          color: '#475569',
          fontSize: '14px',
          fontWeight: '800',
          zIndex: 3
        }
      }, /*#__PURE__*/React.createElement("i", { className: "bi bi-chevron-left" })),

        /* Center Date Area (Calendar Icon + Thai Formatted Date + Hidden Datepicker Input) */
        /*#__PURE__*/React.createElement("div", {
        style: {
          display: 'flex',
          alignItems: 'center',
          justifyContent: 'center',
          gap: '8px',
          flex: 1,
          minWidth: 0,
          position: 'relative',
          cursor: 'pointer',
          padding: '0 4px'
        },
        title: "คลิกเพื่อเลือกวันเฉพาะ"
      },
          /* Monochrome Calendar Icon */
          /*#__PURE__*/React.createElement("i", {
        className: "bi bi-calendar3",
        style: {
          color: '#0f172a',
          fontSize: '14px',
          flexShrink: 0
        }
      }),
          /* Thai Date Text */
          /*#__PURE__*/React.createElement("span", {
        style: {
          fontSize: '13.5px',
          fontWeight: '700',
          color: '#0f172a',
          whiteSpace: 'nowrap',
          overflow: 'hidden',
          textOverflow: 'ellipsis',
          letterSpacing: '0.1px'
        }
      }, formatThaiDatePill(listDateFilter || todayISO())),
          /* Hidden/Overlay Date Input for native/browser datepicker */
          /*#__PURE__*/React.createElement("input", {
        type: "date",
        value: listDateFilter || todayISO(),
        onChange: e => {
          if (e.target.value) {
            setListDateFilter(e.target.value);
            setSelectedCashDate(e.target.value);
          }
        },
        onClick: e => {
          try {
            if (typeof e.target.showPicker === 'function') e.target.showPicker();
          } catch (err) { }
        },
        style: {
          position: 'absolute',
          inset: 0,
          width: '100%',
          height: '100%',
          opacity: 0,
          cursor: 'pointer',
          zIndex: 2
        },
        title: "เลือกวันที่เฉพาะ"
      })
      ),

        /* Next Day Button (>) */
        /*#__PURE__*/React.createElement("button", {
        type: "button",
        onClick: (e) => {
          e.stopPropagation();
          shiftListDate(1);
        },
        title: "วันถัดไป",
        style: {
          border: 'none',
          background: 'transparent',
          cursor: 'pointer',
          padding: '4px 8px',
          display: 'flex',
          alignItems: 'center',
          justifyContent: 'center',
          color: '#475569',
          fontSize: '14px',
          fontWeight: '800',
          zIndex: 3
        }
      }, /*#__PURE__*/React.createElement("i", { className: "bi bi-chevron-right" }))
      ),

      /* วันนี้ button */
      /*#__PURE__*/React.createElement("button", {
        type: "button",
        onClick: () => {
          setListDateFilter(todayISO());
          setSelectedCashDate(todayISO());
        },
        title: "กรองเฉพาะวันนี้",
        style: {
          padding: '0 16px',
          height: '38px',
          borderRadius: '12px',
          fontSize: '13px',
          fontWeight: '700',
          background: listDateFilter === todayISO() ? '#0f172a' : '#ffffff',
          color: listDateFilter === todayISO() ? '#ffffff' : '#475569',
          border: `1.5px solid ${listDateFilter === todayISO() ? '#0f172a' : '#cbd5e1'}`,
          cursor: 'pointer',
          whiteSpace: 'nowrap',
          display: 'flex',
          alignItems: 'center',
          justifyContent: 'center',
          flexShrink: 0,
          transition: 'all 0.15s ease'
        }
      }, "วันนี้"),

      /* ทุกวัน button */
      /*#__PURE__*/React.createElement("button", {
        type: "button",
        onClick: () => setListDateFilter(''),
        title: "แสดงรายการทุกวัน",
        style: {
          padding: '0 16px',
          height: '38px',
          borderRadius: '12px',
          fontSize: '13px',
          fontWeight: '700',
          background: !listDateFilter ? '#0f172a' : '#ffffff',
          color: !listDateFilter ? '#ffffff' : '#475569',
          border: `1.5px solid ${!listDateFilter ? '#0f172a' : '#cbd5e1'}`,
          cursor: 'pointer',
          whiteSpace: 'nowrap',
          display: 'flex',
          alignItems: 'center',
          justifyContent: 'center',
          flexShrink: 0,
          transition: 'all 0.15s ease'
        }
      }, "ทุกวัน")), /*#__PURE__*/React.createElement("div", {
        style: { display: 'flex', flexWrap: 'wrap', gap: '8px', marginTop: '8px' }
      },
      /* ประเภทรายการ */
      /*#__PURE__*/React.createElement("select", {
        value: filterDir,
        onChange: e => setFilterDir(e.target.value),
        style: { flex: '1 1 110px', padding: '8px 10px', borderRadius: '10px', border: `1px solid ${c.line}`, fontSize: '12.5px', fontWeight: '600', background: '#fff', color: c.ink, outline: 'none', cursor: 'pointer' }
      },
        /*#__PURE__*/React.createElement("option", { value: "all" }, "ทุกประเภท"),
        /*#__PURE__*/React.createElement("option", { value: "in" }, "รายรับ (+)"),
        /*#__PURE__*/React.createElement("option", { value: "out" }, "รายจ่าย (-)")
      ),
      /* หมวดหมู่ */
      /*#__PURE__*/React.createElement("select", {
        value: filterCat,
        onChange: e => setFilterCat(e.target.value),
        style: { flex: '1 1 130px', padding: '8px 10px', borderRadius: '10px', border: `1px solid ${c.line}`, fontSize: '12.5px', fontWeight: '600', background: '#fff', color: c.ink, outline: 'none', cursor: 'pointer' }
      },
        /*#__PURE__*/React.createElement("option", { value: "all" }, "ทุกหมวดหมู่"),
        /*#__PURE__*/React.createElement("optgroup", { label: "── กรองตามกลุ่มหลัก ──" },
          /*#__PURE__*/React.createElement("option", { value: "__group:ingredients" }, "วัตถุดิบทั้งหมด"),
          /*#__PURE__*/React.createElement("option", { value: "__group:packaging" }, "พาชนะ / บรรจุภัณฑ์ทั้งหมด"),
          /*#__PURE__*/React.createElement("option", { value: "__group:fixed_cost" }, "ฟิกคอส & ค่าใช้จ่ายทั้งหมด"),
          /*#__PURE__*/React.createElement("option", { value: "__group:income" }, "รายรับทั้งหมด")
        ),
        /*#__PURE__*/React.createElement("optgroup", { label: "── รายการเฉพาะ ──" },
          catCatalog.map(x => /*#__PURE__*/React.createElement("option", { key: x.name, value: x.name }, x.name))
        )
      ),
      /* ช่องทางการชำระเงิน */
      /*#__PURE__*/React.createElement("select", {
        value: filterMethod,
        onChange: e => setFilterMethod(e.target.value),
        style: { flex: '1 1 130px', padding: '8px 10px', borderRadius: '10px', border: `1px solid ${c.line}`, fontSize: '12.5px', fontWeight: '600', background: '#fff', color: c.ink, outline: 'none', cursor: 'pointer' }
      },
        /*#__PURE__*/React.createElement("option", { value: "all" }, "ทุกช่องทาง"),
        /*#__PURE__*/React.createElement("option", { value: "cash" }, "เงินสด (Cash)"),
        /*#__PURE__*/React.createElement("option", { value: "transfer" }, "เงินโอน (Bank Transfer)"),
        /*#__PURE__*/React.createElement("option", { value: "qr" }, "QR Code"),
        /*#__PURE__*/React.createElement("option", { value: "split" }, "แบ่งจ่าย (Split)")
      )
      )), /*#__PURE__*/React.createElement("div", {
        className: "flex-1 overflow-y-auto",
        style: {
          margin: '0 -10px',
          padding: '0 10px'
        }
      }, recent.length === 0 ? (
        listDateFilter === todayISO() && branchTxList.length > 0 ? (
        /*#__PURE__*/React.createElement("div", {
          className: "text-center py-8 text-slate-500 text-sm flex flex-col items-center gap-2.5 bg-slate-50 rounded-2xl border border-slate-200 my-4 p-6"
        },
          /*#__PURE__*/React.createElement("div", {
          className: "w-12 h-12 rounded-full bg-slate-100 text-slate-900 flex items-center justify-center text-xl border border-slate-300"
        }, /*#__PURE__*/React.createElement("i", { className: "bi bi-calendar-event" })),
          /*#__PURE__*/React.createElement("div", {
          className: "font-bold text-slate-800 text-base"
        }, "ยังไม่มีรายการธุรกรรมในวันนี้ (" + (typeof formatDateThai === 'function' ? formatDateThai(todayISO()) : todayISO()) + ")"),
          /*#__PURE__*/React.createElement("div", {
          className: "text-xs text-slate-500 max-w-sm"
        }, `มีประวัติรายการในร้านนี้ทั้งหมด ${branchTxList.length} รายการ (บันทึกในวันอื่นๆ)`),
          /*#__PURE__*/React.createElement("button", {
          type: "button",
          onClick: () => setListDateFilter(''),
          className: "mt-2 inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-bold bg-slate-900 text-white hover:bg-slate-800 transition cursor-pointer shadow-sm"
        },
            /*#__PURE__*/React.createElement("i", { className: "bi bi-clock-history" }),
          `ดูประวัติรายการทั้งหมด (${branchTxList.length} รายการ)`
        )
        )
        ) : (
        /*#__PURE__*/React.createElement("div", {
          className: "text-center py-10 text-slate-400 text-sm"
        }, "ไม่พบรายการ")
        )
      ) : /*#__PURE__*/React.createElement("div", {
        className: "divide-y",
        style: {
          borderColor: '#f1f5f9'
        }
      }, recent.map(t => {
        const isIn = t.dir === 'in';
        const isUnpaidPending = Boolean(t.isUnpaidPending && t.excludeFromTotals);
        const isAudit = Boolean(!isUnpaidPending && (t.isAuditLog || t.excludeFromTotals));
        const hasTime = !!t.createdAt || !!t.timestamp;
        const tDate = t.createdAt ? new Date(t.createdAt) : (t.timestamp ? new Date(t.timestamp) : (t.date ? new Date(t.date + 'T00:00:00') : new Date()));
        const timeStr = hasTime ? (tDate.toLocaleTimeString('th-TH', {
          hour: '2-digit',
          minute: '2-digit'
        }) + ' น.') : '-';
        const displayDatePrefix = !listDateFilter && t.date ? `${t.date} ` : '';

        let methodLabel = t.method;
        if (t.method === 'cash') methodLabel = 'เงินสด';
        else if (t.method === 'transfer') methodLabel = 'เงินโอน';
        else if (t.method === 'qr') methodLabel = 'QR Code';
        else if (t.method === 'split') methodLabel = `แบ่งจ่าย: สด ${(t.splitCash || 0).toLocaleString()} + โอน ${(t.splitTransfer || 0).toLocaleString()}`;
        else if (t.method === 'credit') methodLabel = 'บัตรเครดิต';
        const staffDisplay = t.employee || t.createdBy || '';
        const custDisplay = t.customerName || t.customer || '';
        const dupKey = getBaseDupKey(t);
        const isDup = !t.readonly && !dismissedDuplicateKeys.has(dupKey) && Boolean(duplicateClusterMap.get(dupKey)?.has(t.id));

        const iconBg = isUnpaidPending ? '#fffbeb' : (isAudit ? '#f8fafc' : (isIn ? '#f0fdf4' : '#fef2f2'));
        const iconBorder = isUnpaidPending ? '#fde68a' : (isAudit ? '#cbd5e1' : (isIn ? '#bbf7d0' : '#fecaca'));
        const iconColor = isUnpaidPending ? '#d97706' : (isAudit ? '#94a3b8' : (isIn ? '#16a34a' : '#dc2626'));
        const iconClass = isUnpaidPending ? 'bi bi-hourglass-split' : (isAudit ? 'bi bi-clock-history' : (isIn ? 'bi bi-arrow-down-left' : 'bi bi-arrow-up-right'));
        const isDepBadge = t.sourceType === 'deposit_payment';
        const methodPillStyle = t.method === 'cash'
          ? { background: '#fff7ed', color: '#ea580c', borderColor: '#fdba74' }
          : (t.method === 'transfer'
            ? { background: '#eff6ff', color: '#2563eb', borderColor: '#bfdbfe' }
            : { background: '#f1f5f9', color: '#0f172a', borderColor: '#cbd5e1' });

        return /*#__PURE__*/React.createElement("div", {
          key: t.id,
          onClick: () => setSelectedDetailTx(t),
          className: "flex items-start gap-3 py-3 hover:bg-slate-50 transition -mx-2 px-2 rounded-lg cursor-pointer border-b border-slate-100 last:border-0"
        }, /*#__PURE__*/React.createElement("div", {
          className: "shrink-0 mt-0.5",
          style: { width: '34px', height: '34px', borderRadius: '10px', background: iconBg, border: `1px solid ${iconBorder}`, color: iconColor, display: 'flex', alignItems: 'center', justifyContent: 'center' }
        }, /*#__PURE__*/React.createElement("i", {
          className: iconClass,
          style: { fontSize: '16px', fontWeight: 'bold' }
        })), /*#__PURE__*/React.createElement("div", {
          className: "flex-1 min-w-0"
        }, /*#__PURE__*/React.createElement("div", {
          className: "truncate text-[15px] font-bold text-slate-800 flex items-center gap-2"
        },
        /*#__PURE__*/React.createElement("span", { className: "truncate" }, t.item),
          t.sourceLabel && /*#__PURE__*/React.createElement("span", {
            className: `inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[10px] font-bold border shrink-0 ${t.sourceBadgeCls || 'bg-slate-50 text-slate-700 border-slate-200'}`,
            style: isDepBadge ? { background: '#f0f9ff', color: '#0284c7', borderColor: '#7dd3fc' } : undefined
          }, /*#__PURE__*/React.createElement("i", { className: `bi ${t.sourceIcon || 'bi-tag'}`, style: { fontSize: '9px' } }), t.sourceLabel)
        ), /*#__PURE__*/React.createElement("div", {
          className: "flex flex-wrap items-center gap-x-2 gap-y-1.5 mt-1.5"
        }, /*#__PURE__*/React.createElement("span", {
          className: "inline-flex items-center gap-1.5 rounded-md px-2 py-0.5 text-[10.5px] font-semibold border",
          style: methodPillStyle
        }, /*#__PURE__*/React.createElement("i", { className: t.method === 'cash' ? 'bi bi-cash-stack' : (t.method === 'split' ? 'bi bi-pie-chart-fill' : (t.method === 'qr' ? 'bi bi-qr-code' : 'bi bi-bank')), style: { fontSize: '11px' } }), methodLabel),
          t.category && t.category !== t.item && /*#__PURE__*/React.createElement("span", { className: "text-[11px] text-slate-500 font-medium" }, t.category),
          staffDisplay && /*#__PURE__*/React.createElement("span", { className: "inline-flex items-center gap-1 text-[11px] text-slate-500 font-medium" }, /*#__PURE__*/React.createElement("i", { className: "bi bi-person-badge text-slate-400" }), " ", staffDisplay),
          custDisplay && t.sourceType !== 'payroll' && /*#__PURE__*/React.createElement("span", { className: "inline-flex items-center gap-1 text-[11px] text-slate-500" }, /*#__PURE__*/React.createElement("i", { className: "bi bi-person text-slate-400" }), " ลูกค้า: ", custDisplay),
          t.docNo && /*#__PURE__*/React.createElement("span", { className: "inline-flex items-center gap-1 text-[11px] text-slate-500 font-mono" }, /*#__PURE__*/React.createElement("i", { className: "bi bi-receipt text-slate-400" }), " ", t.docNo),
          t.note && /*#__PURE__*/React.createElement("span", { className: "inline-flex items-center gap-1 text-[11px] text-slate-500 truncate max-w-full" }, /*#__PURE__*/React.createElement("i", { className: "bi bi-chat-left-text text-slate-400" }), " ", t.note.replace(/^🎉\s*/, '')),
          t.priceAdjustment && t.sourceType === 'price_adjustment' && /*#__PURE__*/React.createElement("button", {
            type: "button",
            onClick: e => {
              e.stopPropagation();
              if (typeof window.showPriceChangeDetailModal === 'function') {
                window.showPriceChangeDetailModal(t.priceAdjustment);
              }
            },
            className: "inline-flex items-center gap-1 rounded-md px-1.5 py-0.5 text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-300 hover:bg-amber-100 transition cursor-pointer",
            title: "คลิกเพื่อดูสรุปการปรับยอด / รายการที่หักออก"
          }, /*#__PURE__*/React.createElement("i", { className: "bi bi-arrow-left-right text-amber-600", style: { fontSize: '9px' } }), "ปรับยอดหลังแก้ไข"),
          isUnpaidPending && /*#__PURE__*/React.createElement("span", {
            className: "inline-flex items-center gap-1 rounded-md px-2 py-0.5 text-[10.5px] font-bold bg-amber-50 text-amber-800 border border-amber-300 shadow-sm"
          }, /*#__PURE__*/React.createElement("i", { className: "bi bi-hourglass-split text-amber-600", style: { fontSize: '10px' } }), "ยังไม่ชำระ" + (t.orderStatusLabel ? ` · ${t.orderStatusLabel}` : '')),
          t.isCancelledOrder && /*#__PURE__*/React.createElement("span", {
            className: "inline-flex items-center gap-1 rounded-md px-2 py-0.5 text-[10.5px] font-bold bg-rose-50 text-rose-700 border border-rose-200 shadow-sm"
          }, /*#__PURE__*/React.createElement("i", { className: "bi bi-x-circle text-rose-600", style: { fontSize: '10px' } }), t.paymentStatus === 'refunded' ? 'คืนเงินแล้ว' : 'ยกเลิกออร์เดอร์'),
          (!isUnpaidPending && !t.isCancelledOrder && t.orderStatusLabel) && /*#__PURE__*/React.createElement("span", {
            className: "inline-flex items-center gap-1 rounded-md px-2 py-0.5 text-[10.5px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200"
          }, /*#__PURE__*/React.createElement("i", { className: "bi bi-check-circle-fill text-emerald-600", style: { fontSize: '10px' } }), t.orderStatusLabel),
          (!isUnpaidPending && !t.isCancelledOrder && (t.isAuditLog || t.excludeFromTotals)) && /*#__PURE__*/React.createElement("span", {
            className: "inline-flex items-center gap-1 rounded-md px-2 py-0.5 text-[10.5px] font-bold bg-slate-100 text-slate-600 border border-slate-300 shadow-sm"
          }, /*#__PURE__*/React.createElement("i", { className: "bi bi-clock-history text-slate-500", style: { fontSize: '10px' } }), "[บันทึกย้อนหลัง" + (() => {
            const dStr = t.actualPayDate ? (t.actualPayDate.slice(8, 10) + '/' + t.actualPayDate.slice(5, 7) + '/' + (Number(t.actualPayDate.slice(0, 4)) + 543)) : ((t.note || '').match(/วันจริง\s*([0-9\/]+)/) ? (t.note || '').match(/วันจริง\s*([0-9\/]+)/)[1] : '');
            return dStr ? (" (วันจริง " + dStr + ")") : "";
          })() + "]"),
          isDup && /*#__PURE__*/React.createElement("button", {
            type: "button",
            onClick: e => {
              e.stopPropagation();
              setDuplicateModalGroup(t);
            },
            className: "inline-flex items-center gap-1 rounded-md px-1.5 py-0.5 text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-300 hover:bg-amber-100 transition cursor-pointer",
            title: "คลิกเพื่อตรวจสอบรายการซ้ำและจัดการ"
          }, /*#__PURE__*/React.createElement("i", { className: "bi bi-exclamation-triangle-fill text-amber-600", style: { fontSize: '9px' } }), "อาจบันทึกซ้ำ")
        )), /*#__PURE__*/React.createElement("div", {
          className: "shrink-0 text-right flex flex-col justify-between items-end h-full"
        }, (isIn && t.method === 'split') ? /*#__PURE__*/React.createElement("div", {
          className: "text-[16px] font-extrabold tabular-nums tracking-tight flex items-center justify-end gap-2"
        },
        /*#__PURE__*/React.createElement("span", { title: "เงินสด", style: { color: '#ea580c' } }, `+${(t.splitCash || 0).toLocaleString()}`),
        /*#__PURE__*/React.createElement("span", { title: "เงินโอน", style: { color: '#2563eb' } }, `+${(t.splitTransfer || 0).toLocaleString()}`)
        ) : /*#__PURE__*/React.createElement("div", {
          className: "text-[16px] font-extrabold tabular-nums tracking-tight",
          style: { color: isUnpaidPending ? '#d97706' : (t.isCancelledOrder ? '#94a3b8' : ((t.isAuditLog || t.excludeFromTotals) ? '#94a3b8' : (isIn ? '#16a34a' : '#dc2626'))) }
        }, isUnpaidPending ? 'รอชำระ ' : (t.isCancelledOrder ? '' : ((t.isAuditLog || t.excludeFromTotals) ? '-' : (isIn ? '+' : '-'))), baht(t.amount)),
        (!isIn && t.method === 'split' && (t.splitCash || 0) > 0) && /*#__PURE__*/React.createElement("div", {
          className: "text-[10px] font-bold text-rose-600 mt-0.5"
        }, `ตัดลิ้นชัก -฿${Math.round(t.splitCash || 0).toLocaleString()}`), /*#__PURE__*/React.createElement("div", {
          className: "text-[11px] text-slate-400 mt-1 font-medium"
        }, displayDatePrefix + timeStr)),
          t.orderId && /*#__PURE__*/React.createElement("button", {
            type: "button",
            onClick: e => {
              e.stopPropagation();
              if (typeof window.openOrderDetailModal === 'function') {
                window.openOrderDetailModal(t.orderId, t);
              }
            },
            className: "shrink-0 p-1.5 ml-1 rounded-lg text-slate-400 hover:text-blue-600 hover:bg-blue-50 transition cursor-pointer",
            title: "เปิดดูออร์เดอร์"
          }, /*#__PURE__*/React.createElement("i", { className: "bi bi-box-arrow-up-right", style: { fontSize: '13px' } })),
          !t.readonly ? /*#__PURE__*/React.createElement("button", {
            type: "button",
            onClick: e => {
              e.stopPropagation();
              del(t.id);
            },
            className: "shrink-0 p-1.5 ml-0.5 rounded-lg text-slate-400 hover:text-red-500 hover:bg-red-50 transition cursor-pointer",
            title: "ลบรายการนี้ออกจากบัญชี"
          }, /*#__PURE__*/React.createElement("i", {
            className: "bi bi-trash3",
            style: {
              fontSize: '13.5px'
            }
          })) : /*#__PURE__*/React.createElement("span", {
            className: "shrink-0 p-1.5 ml-0.5 text-slate-300 hover:text-slate-500 transition",
            title: "รายการซิงค์อัตโนมัติจากหน้า POS / ออร์เดอร์ออนไลน์",
            style: { cursor: 'help' }
          }, /*#__PURE__*/React.createElement("i", {
            className: "bi bi-shield-lock",
            style: {
              fontSize: '13px'
            }
          })));
      }))), filteredList.length > 30 && /*#__PURE__*/React.createElement("button", {
        type: "button",
        onClick: () => setShowAll(prev => !prev),
        className: "w-full mt-4 rounded-xl py-3 text-sm font-bold transition flex justify-center items-center gap-2 hover:bg-slate-100 cursor-pointer",
        style: {
          background: '#f8fafc',
          border: '1px solid #e2e8f0',
          color: c.ink
        }
      }, showAll ? "แสดงย่อ (30 รายการล่าสุด)" : `ดูรายการทั้งหมด (${filteredList.length} รายการ) `, /*#__PURE__*/React.createElement("i", {
        className: showAll ? "bi bi-chevron-up" : "bi bi-arrow-right"
      }))))),

      /* ── History Modal ── */
      showCashHistoryModal && typeof ReactDOM !== 'undefined' && ReactDOM.createPortal(/*#__PURE__*/React.createElement("div", {
        style: {
          position: 'fixed',
          inset: 0,
          background: 'rgba(15,23,42,0.65)',
          backdropFilter: 'blur(4px)',
          zIndex: 99999,
          display: 'flex',
          alignItems: 'center',
          justifyContent: 'center',
          padding: '16px'
        },
        onClick: () => setShowCashHistoryModal(false)
      },
      /*#__PURE__*/React.createElement("div", {
        style: {
          background: '#fff',
          borderRadius: '20px',
          width: '100%',
          maxWidth: (isSingleStore || historyBranchFilter !== 'all') ? '680px' : '1080px',
          maxHeight: '88vh',
          display: 'flex',
          flexDirection: 'column',
          boxShadow: '0 20px 40px rgba(0,0,0,0.25)',
          overflow: 'hidden'
        },
        onClick: e => e.stopPropagation()
      },
        /* Modal Header */
        /*#__PURE__*/React.createElement("div", {
        style: {
          padding: '18px 22px',
          borderBottom: '1px solid #e2e8f0',
          display: 'flex',
          alignItems: 'center',
          justifyContent: 'space-between',
          background: '#f8fafc'
        }
      },
          /*#__PURE__*/React.createElement("div", { style: { display: 'flex', alignItems: 'center', gap: '10px' } },
            /*#__PURE__*/React.createElement("div", {
        style: { width: '36px', height: '36px', borderRadius: '10px', background: '#059669', color: '#fff', display: 'flex', alignItems: 'center', justifyContent: 'center', fontSize: '18px' }
      }, /*#__PURE__*/React.createElement("i", { className: "bi bi-clock-history" })),
            /*#__PURE__*/React.createElement("div", null,
              /*#__PURE__*/React.createElement("div", { style: { fontSize: '16px', fontWeight: '800', color: '#0f172a' } }, "ประวัติบันทึกยอดเงินสดจริง"),
              /*#__PURE__*/React.createElement("div", { style: { fontSize: '12px', color: '#64748b' } }, isSingleStore ? `ข้อมูลยอดเงินสดนับจริงก่อนปิดร้านย้อนหลัง (${singleStoreName})` : "ข้อมูลยอดเงินสดนับจริงก่อนปิดร้านย้อนหลัง")
      )
      ),
          /*#__PURE__*/React.createElement("button", {
        type: "button",
        onClick: () => setShowCashHistoryModal(false),
        style: { background: 'none', border: 'none', color: '#94a3b8', fontSize: '20px', cursor: 'pointer', padding: '4px' }
      }, /*#__PURE__*/React.createElement("i", { className: "bi bi-x-lg" }))
      ),

        /* Modal Filters */
        /*#__PURE__*/React.createElement("div", {
        style: { padding: '12px 22px', borderBottom: '1px solid #f1f5f9', display: 'flex', gap: '10px', flexWrap: 'wrap', background: '#fff', alignItems: 'center' }
      },
          (!isSingleStore && branches && branches.length > 1) && /*#__PURE__*/React.createElement("select", {
        value: historyBranchFilter,
        onChange: e => setHistoryBranchFilter(e.target.value),
        style: { padding: '6px 12px', borderRadius: '8px', border: '1px solid #cbd5e1', fontSize: '12.5px', fontWeight: '600', outline: 'none' }
      },
            /*#__PURE__*/React.createElement("option", { value: "all" }, "ทุกร้าน / ทุกสาขา"),
            branches.map(b => /*#__PURE__*/React.createElement("option", { key: b.id, value: b.id }, b.name))
      ),
          /*#__PURE__*/React.createElement("input", {
        type: "month",
        value: historyMonthFilter,
        onChange: e => setHistoryMonthFilter(e.target.value),
        style: { padding: '6px 10px', borderRadius: '8px', border: '1px solid #cbd5e1', fontSize: '12.5px', fontWeight: '600', outline: 'none' }
      }),
        (historyBranchFilter !== 'all' || historyMonthFilter) && /*#__PURE__*/React.createElement("button", {
          type: "button",
          onClick: () => { setHistoryBranchFilter('all'); setHistoryMonthFilter(''); },
          style: { background: '#f1f5f9', border: 'none', borderRadius: '8px', padding: '6px 10px', fontSize: '12px', color: '#64748b', cursor: 'pointer', fontWeight: '600' }
        }, "ล้างตัวกรอง")
      ),

        /* Modal Table Content */
        /*#__PURE__*/React.createElement("div", {
        style: { padding: '14px 22px', flex: 1, overflowY: 'auto' }
      },
        (() => {
          const filtered = (dailyCashList || []).filter(r => {
            if (!r || r.deleted || r.type === 'deleted' || deletedCashIdSet.has(String(r.id || ''))) return false;
            if (!isSingleStore && historyBranchFilter !== 'all') {
              if (r.branchId !== historyBranchFilter) return false;
            }
            if (historyMonthFilter && !r.date?.startsWith(historyMonthFilter)) return false;
            return true;
          }).sort((a, b) => (b.date || '').localeCompare(a.date || ''));

          const renderCashRecordCard = r => {
            const diffVal = Number(r.diff || 0);
            return /*#__PURE__*/React.createElement("div", {
              key: r.id,
              style: {
                border: '1px solid #e2e8f0',
                borderRadius: '12px',
                padding: '11px 13px',
                display: 'flex',
                alignItems: 'center',
                justifyContent: 'space-between',
                gap: '10px',
                background: '#fff'
              }
            },
              /* Left: Date, Store, Note, Recorded info */
              /*#__PURE__*/React.createElement("div", { style: { flex: 1, minWidth: 0 } },
                /*#__PURE__*/React.createElement("div", { style: { display: 'flex', alignItems: 'center', gap: '7px', flexWrap: 'wrap' } },
                  /*#__PURE__*/React.createElement("span", { style: { fontSize: '13.5px', fontWeight: '800', color: '#0f172a' } },
                    formatCashDate(r.date)
                  ),
                  /*#__PURE__*/React.createElement("span", {
                    style: { fontSize: '10.5px', fontWeight: '700', padding: '1px 8px', borderRadius: '999px', background: '#f1f5f9', color: '#0f172a', border: '1px solid #cbd5e1' }
                  }, isSingleStore ? singleStoreName : (r.branchName || singleStoreName))
                ),
                /*#__PURE__*/React.createElement("div", { style: { fontSize: '11px', color: '#64748b', marginTop: '3px', display: 'flex', alignItems: 'center', gap: '8px', flexWrap: 'wrap' } },
                  /*#__PURE__*/React.createElement("span", null, `ยอดเมื่อวาน: ${baht(r.openingCash || 0)}`),
                  r.systemCash != null && /*#__PURE__*/React.createElement("span", null, `ยอดระบบ: ${baht(r.systemCash)}`),
                  r.recordedBy && /*#__PURE__*/React.createElement("span", null, `👤 ${r.recordedBy}`),
                  r.recordedAt && /*#__PURE__*/React.createElement("span", null, `🕒 ${formatCashTime(r.recordedAt)}`)
                ),
                r.note && /*#__PURE__*/React.createElement("div", { style: { fontSize: '11px', color: '#475569', marginTop: '4px', fontStyle: 'italic', background: '#f8fafc', padding: '2px 8px', borderRadius: '6px', display: 'inline-block' } },
                  `📝 ${r.note}`
                )
              ),

              /* Right: Actual Cash Amount & Diff Badge & Delete Button */
              /*#__PURE__*/React.createElement("div", { style: { textAlign: 'right', flexShrink: 0, display: 'flex', alignItems: 'center', gap: '8px' } },
                /*#__PURE__*/React.createElement("div", null,
                  /*#__PURE__*/React.createElement("div", { style: { fontSize: '16px', fontWeight: '800', color: '#059669', fontFamily: 'monospace' } },
                    baht(r.actualCash)
                  ),
                  diffVal === 0 ? (
                    /*#__PURE__*/React.createElement("span", { style: { fontSize: '10.5px', color: '#059669', fontWeight: '700' } }, "✓ ตรงตามยอด")
                  ) : diffVal > 0 ? (
                    /*#__PURE__*/React.createElement("span", { style: { fontSize: '10.5px', color: '#2563eb', fontWeight: '700' } }, `+${baht(diffVal)} (เงินเกิน)`)
                  ) : (
                    /*#__PURE__*/React.createElement("span", { style: { fontSize: '10.5px', color: '#dc2626', fontWeight: '700' } }, `-${baht(Math.abs(diffVal))} (เงินขาด)`)
                  )
                ),
                isUserAdmin ? (
                  /*#__PURE__*/React.createElement("button", {
                    type: "button",
                    onClick: () => handleDeleteHistoryRecord(r.id),
                    title: "ลบประวัตินี้",
                    style: {
                      background: 'none',
                      border: 'none',
                      color: '#94a3b8',
                      cursor: 'pointer',
                      padding: '4px 6px',
                      fontSize: '14px',
                      borderRadius: '6px',
                      transition: 'all 0.15s'
                    },
                    onMouseEnter: e => {
                      e.currentTarget.style.color = '#ef4444';
                      e.currentTarget.style.background = '#fee2e2';
                    },
                    onMouseLeave: e => {
                      e.currentTarget.style.color = '#94a3b8';
                      e.currentTarget.style.background = 'none';
                    }
                  }, /*#__PURE__*/React.createElement("i", { className: "bi bi-trash3" }))
                ) : (
                  /*#__PURE__*/React.createElement("button", {
                    type: "button",
                    disabled: true,
                    title: "เฉพาะผู้ดูแลระบบ (Admin) เท่านั้นที่สามารถลบได้",
                    style: {
                      background: 'none',
                      border: 'none',
                      color: '#cbd5e1',
                      cursor: 'not-allowed',
                      padding: '4px 6px',
                      fontSize: '14px',
                      opacity: 0.4
                    }
                  }, /*#__PURE__*/React.createElement("i", { className: "bi bi-trash3" }))
                )
              )
            );
          };

          if (filtered.length === 0) {
            return /*#__PURE__*/React.createElement("div", {
              style: { textAlign: 'center', padding: '40px 20px', color: '#94a3b8', fontSize: '13px' }
            },
                /*#__PURE__*/React.createElement("i", { className: "bi bi-inbox", style: { fontSize: '32px', display: 'block', marginBottom: '8px', opacity: 0.5 } }),
              "ยังไม่มีประวัติการบันทึกยอดเงินสด"
            );
          }

          return /*#__PURE__*/React.createElement("div", { style: { display: 'flex', flexDirection: 'column', gap: '8px' } },
            filtered.map(renderCashRecordCard)
          );
        })()
      ),

        /* Modal Footer */
        /*#__PURE__*/React.createElement("div", {
        style: { padding: '12px 22px', borderTop: '1px solid #e2e8f0', background: '#f8fafc', display: 'flex', justifyContent: 'flex-end' }
      },
          /*#__PURE__*/React.createElement("button", {
        type: "button",
        onClick: () => setShowCashHistoryModal(false),
        style: { padding: '8px 18px', borderRadius: '10px', background: '#0f172a', color: '#fff', fontSize: '13px', fontWeight: '700', border: 'none', cursor: 'pointer' }
      }, "ปิดหน้าต่าง")
      )
      )
      ), document.body),

      /* ── Create New Category Modal (สร้างเพื่อเพิ่มรายการ) ── */
      createCatModalOpen && typeof ReactDOM !== 'undefined' && ReactDOM.createPortal(/*#__PURE__*/React.createElement("div", {
        "data-cat-create-modal": "1",
        style: {
          position: 'fixed',
          inset: 0,
          background: 'rgba(15, 23, 42, 0.65)',
          backdropFilter: 'blur(4px)',
          WebkitBackdropFilter: 'blur(4px)',
          zIndex: 100000,
          display: 'flex',
          alignItems: 'center',
          justifyContent: 'center',
          padding: '16px'
        },
        onClick: () => setCreateCatModalOpen(false)
      },
        /*#__PURE__*/React.createElement("div", {
          style: {
            background: '#ffffff',
            borderRadius: '20px',
            width: '100%',
            maxWidth: '440px',
            boxShadow: '0 24px 50px rgba(15, 23, 42, 0.28)',
            border: '1px solid #e2e8f0',
            overflow: 'hidden'
          },
          onClick: e => e.stopPropagation()
        },
          /*#__PURE__*/React.createElement("div", {
            style: {
              padding: '16px 20px',
              background: '#f8fafc',
              borderBottom: '1px solid #e2e8f0',
              display: 'flex',
              alignItems: 'center',
              justifyContent: 'space-between'
            }
          },
            /*#__PURE__*/React.createElement("div", { style: { display: 'flex', alignItems: 'center', gap: '10px' } },
              /*#__PURE__*/React.createElement("div", {
                style: { width: '36px', height: '36px', borderRadius: '10px', background: '#0f172a', color: '#ffffff', display: 'flex', alignItems: 'center', justifyContent: 'center', fontSize: '16px' }
              }, /*#__PURE__*/React.createElement("i", { className: "bi bi-plus-lg" })),
              /*#__PURE__*/React.createElement("div", null,
                /*#__PURE__*/React.createElement("div", { style: { fontSize: '15px', fontWeight: '800', color: '#0f172a' } }, "สร้างเพื่อเพิ่มรายการใหม่"),
                /*#__PURE__*/React.createElement("div", { style: { fontSize: '11.5px', color: '#64748b' } }, "เพิ่มตัวเลือกหมวดหมู่สำหรับบันทึกรายการในร้าน")
              )
            ),
            /*#__PURE__*/React.createElement("button", {
              type: "button",
              onClick: () => setCreateCatModalOpen(false),
              style: { background: 'none', border: 'none', color: '#94a3b8', fontSize: '18px', cursor: 'pointer', padding: '4px' }
            }, /*#__PURE__*/React.createElement("i", { className: "bi bi-x-lg" }))
          ),
          /*#__PURE__*/React.createElement("div", { style: { padding: '18px 20px', display: 'flex', flexDirection: 'column', gap: '14px' } },
            /* Name Input */
            /*#__PURE__*/React.createElement("div", null,
              /*#__PURE__*/React.createElement("label", { style: { display: 'block', fontSize: '12.5px', fontWeight: '700', color: '#334155', marginBottom: '6px' } }, "ชื่อรายการหมวดหมู่"),
              /*#__PURE__*/React.createElement("input", {
                type: "text",
                autoFocus: true,
                value: newCatName,
                onChange: e => setNewCatName(e.target.value),
                onKeyDown: e => { if (e.key === 'Enter') { e.preventDefault(); handleSaveNewCategory(); } },
                placeholder: "เช่น เมล็ดกาแฟเอธิโอเปีย, แก้ว 22 ออนซ์, ค่าเช่าเครื่องชง...",
                style: {
                  width: '100%',
                  boxSizing: 'border-box',
                  height: '44px',
                  border: '1.5px solid #cbd5e1',
                  borderRadius: '11px',
                  padding: '0 14px',
                  fontSize: '14px',
                  fontWeight: '700',
                  color: '#0f172a',
                  outline: 'none'
                }
              })
            ),
            /* Direction Toggle */
            /*#__PURE__*/React.createElement("div", null,
              /*#__PURE__*/React.createElement("label", { style: { display: 'block', fontSize: '12.5px', fontWeight: '700', color: '#334155', marginBottom: '6px' } }, "ประเภท"),
              /*#__PURE__*/React.createElement("div", { style: { display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '8px' } },
                /*#__PURE__*/React.createElement("button", {
                  type: "button",
                  onClick: () => { setNewCatDir('out'); if (newCatGroup === 'income') setNewCatGroup('ingredients'); },
                  style: {
                    padding: '9px 12px',
                    borderRadius: '10px',
                    border: `1.5px solid ${newCatDir === 'out' ? '#dc2626' : '#cbd5e1'}`,
                    background: newCatDir === 'out' ? '#dc2626' : '#ffffff',
                    color: newCatDir === 'out' ? '#ffffff' : '#0f172a',
                    fontSize: '13px',
                    fontWeight: '800',
                    cursor: 'pointer'
                  }
                }, "รายจ่าย (-)"),
                /*#__PURE__*/React.createElement("button", {
                  type: "button",
                  onClick: () => { setNewCatDir('in'); setNewCatGroup('income'); },
                  style: {
                    padding: '9px 12px',
                    borderRadius: '10px',
                    border: `1.5px solid ${newCatDir === 'in' ? '#16a34a' : '#cbd5e1'}`,
                    background: newCatDir === 'in' ? '#16a34a' : '#ffffff',
                    color: newCatDir === 'in' ? '#ffffff' : '#0f172a',
                    fontSize: '13px',
                    fontWeight: '800',
                    cursor: 'pointer'
                  }
                }, "รายรับ (+)")
              )
            ),
            /* Sub Group Selector */
            newCatDir === 'out' && /*#__PURE__*/React.createElement("div", null,
              /*#__PURE__*/React.createElement("label", { style: { display: 'block', fontSize: '12.5px', fontWeight: '700', color: '#334155', marginBottom: '6px' } }, "จัดหมวดกลุ่มย่อย"),
              /*#__PURE__*/React.createElement("div", { style: { display: 'grid', gridTemplateColumns: 'repeat(3, 1fr)', gap: '6px' } },
                [
                  { id: 'ingredients', label: 'วัตถุดิบ' },
                  { id: 'packaging', label: 'พาชนะ / บรรจุภัณฑ์' },
                  { id: 'fixed_cost', label: 'ฟิกคอสทั่วไป' }
                ].map(grp => /*#__PURE__*/React.createElement("button", {
                  key: grp.id,
                  type: "button",
                  onClick: () => setNewCatGroup(grp.id),
                  style: {
                    padding: '8px 6px',
                    borderRadius: '9px',
                    border: `1.5px solid ${newCatGroup === grp.id ? '#0f172a' : '#e2e8f0'}`,
                    background: newCatGroup === grp.id ? '#0f172a' : '#f8fafc',
                    color: newCatGroup === grp.id ? '#ffffff' : '#475569',
                    fontSize: '12px',
                    fontWeight: '700',
                    cursor: 'pointer'
                  }
                }, grp.label))
              )
            )
          ),
          /*#__PURE__*/React.createElement("div", {
            style: { padding: '12px 20px', background: '#f8fafc', borderTop: '1px solid #e2e8f0', display: 'flex', justifyContent: 'flex-end', gap: '8px' }
          },
            /*#__PURE__*/React.createElement("button", {
              type: "button",
              onClick: () => setCreateCatModalOpen(false),
              style: { padding: '8px 16px', borderRadius: '10px', border: '1px solid #cbd5e1', background: '#ffffff', color: '#475569', fontSize: '13px', fontWeight: '700', cursor: 'pointer' }
            }, "ยกเลิก"),
            /*#__PURE__*/React.createElement("button", {
              type: "button",
              "data-cat-confirm-create": "1",
              onClick: handleSaveNewCategory,
              style: { padding: '8px 18px', borderRadius: '10px', border: 'none', background: '#0f172a', color: '#ffffff', fontSize: '13px', fontWeight: '800', cursor: 'pointer' }
            }, "บันทึกเพิ่มรายการ")
          )
        )
      ), document.body),

      /* ── Delete Category Confirmation Popup Modal (from ⋮ button) ── */
      deleteTargetCat && typeof ReactDOM !== 'undefined' && ReactDOM.createPortal(/*#__PURE__*/React.createElement("div", {
        "data-cat-delete-modal": "1",
        style: {
          position: 'fixed',
          inset: 0,
          background: 'rgba(15, 23, 42, 0.65)',
          backdropFilter: 'blur(4px)',
          WebkitBackdropFilter: 'blur(4px)',
          zIndex: 100001,
          display: 'flex',
          alignItems: 'center',
          justifyContent: 'center',
          padding: '16px'
        },
        onClick: () => setDeleteTargetCat(null)
      },
        /*#__PURE__*/React.createElement("div", {
          style: {
            background: '#ffffff',
            borderRadius: '20px',
            width: '100%',
            maxWidth: '400px',
            boxShadow: '0 24px 50px rgba(15, 23, 42, 0.28)',
            border: '1px solid #e2e8f0',
            overflow: 'hidden'
          },
          onClick: e => e.stopPropagation()
        },
          /*#__PURE__*/React.createElement("div", {
            style: { padding: '20px 20px 14px', textAlign: 'center' }
          },
            /*#__PURE__*/React.createElement("div", {
              style: { width: '48px', height: '48px', borderRadius: '14px', background: '#fee2e2', color: '#dc2626', display: 'inline-flex', alignItems: 'center', justifyContent: 'center', fontSize: '20px', marginBottom: '12px' }
            }, /*#__PURE__*/React.createElement("i", { className: "bi bi-trash3-fill" })),
            /*#__PURE__*/React.createElement("div", { style: { fontSize: '16px', fontWeight: '800', color: '#0f172a', marginBottom: '6px' } }, "ลบรายการออกจากตัวเลือก"),
            /*#__PURE__*/React.createElement("div", {
              style: { display: 'inline-block', padding: '5px 12px', borderRadius: '10px', background: '#f8fafc', border: '1px solid #cbd5e1', fontSize: '13.5px', fontWeight: '800', color: '#0f172a', marginBottom: '10px' }
            }, deleteTargetCat.name),
            /*#__PURE__*/React.createElement("div", { style: { fontSize: '12.5px', color: '#64748b', lineHeight: '1.5' } },
              "คุณต้องการลบรายการนี้ (",
              deleteTargetCat.dir === 'in' ? 'รายรับ' : 'รายจ่าย',
              ") ออกจากรายการตัวเลือกหมวดหมู่ใช่หรือไม่?"
            )
          ),
          /*#__PURE__*/React.createElement("div", {
            style: { padding: '12px 20px', background: '#f8fafc', borderTop: '1px solid #e2e8f0', display: 'flex', gap: '8px', justifyContent: 'center' }
          },
            /*#__PURE__*/React.createElement("button", {
              type: "button",
              onClick: () => setDeleteTargetCat(null),
              style: { flex: 1, padding: '9px 14px', borderRadius: '10px', border: '1px solid #cbd5e1', background: '#ffffff', color: '#475569', fontSize: '13px', fontWeight: '700', cursor: 'pointer' }
            }, "ยกเลิก"),
            /*#__PURE__*/React.createElement("button", {
              type: "button",
              "data-cat-confirm-delete": "1",
              onClick: handleConfirmDeleteCategory,
              style: { flex: 1, padding: '9px 14px', borderRadius: '10px', border: 'none', background: '#dc2626', color: '#ffffff', fontSize: '13px', fontWeight: '800', cursor: 'pointer' }
            }, "ลบรายการนี้")
          )
        )
      ), document.body),

      /* ── Transaction Detail Modal ── */
      selectedDetailTx && /*#__PURE__*/React.createElement("div", {
        className: "modal-overlay-animate",
        style: {
          position: 'fixed',
          inset: 0,
          background: 'rgba(15,23,42,0.65)',
          backdropFilter: 'blur(5px)',
          WebkitBackdropFilter: 'blur(5px)',
          zIndex: 99999,
          display: 'flex',
          alignItems: 'center',
          justifyContent: 'center',
          padding: '16px'
        },
        onClick: () => setSelectedDetailTx(null)
      },
      /*#__PURE__*/React.createElement("div", {
        className: "modal-card-animate",
        style: {
          background: '#fff',
          borderRadius: '20px',
          width: '100%',
          maxWidth: '540px',
          maxHeight: '90vh',
          display: 'flex',
          flexDirection: 'column',
          boxShadow: '0 25px 50px -12px rgba(0,0,0,0.25)',
          overflow: 'hidden',
          border: '1px solid #e2e8f0'
        },
        onClick: e => e.stopPropagation()
      },
        /* Modal Header */
        /*#__PURE__*/React.createElement("div", {
        style: {
          padding: '16px 20px',
          borderBottom: '1px solid #f1f5f9',
          display: 'flex',
          alignItems: 'center',
          justifyContent: 'space-between',
          background: '#f8fafc'
        }
      },
          /* Left Header Info */
          /*#__PURE__*/React.createElement("div", {
        style: { display: 'flex', alignItems: 'center', gap: '10px' }
      },
            /* Icon */
            /*#__PURE__*/React.createElement("div", {
        style: {
          width: '36px',
          height: '36px',
          borderRadius: '10px',
          background: selectedDetailTx.dir === 'in' ? '#dcfce7' : '#fee2e2',
          border: `1px solid ${selectedDetailTx.dir === 'in' ? '#bbf7d0' : '#fecaca'}`,
          color: selectedDetailTx.dir === 'in' ? '#15803d' : '#b91c1c',
          display: 'flex',
          alignItems: 'center',
          justifyContent: 'center',
          fontSize: '18px'
        }
      }, /*#__PURE__*/React.createElement("i", {
        className: selectedDetailTx.dir === 'in' ? "bi bi-arrow-down-left" : "bi bi-arrow-up-right"
      })),
            /* Titles */
            /*#__PURE__*/React.createElement("div", null,
              /*#__PURE__*/React.createElement("div", {
        style: { fontSize: '15px', fontWeight: '800', color: '#0f172a', display: 'flex', alignItems: 'center', gap: '8px' }
      },
        "รายละเอียดรายการธุรกรรม",
        selectedDetailTx.sourceLabel && /*#__PURE__*/React.createElement("span", {
          className: `inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[10px] font-bold border shrink-0 ${selectedDetailTx.sourceBadgeCls || 'bg-slate-50 text-slate-700 border-slate-200'}`
        },
                  /*#__PURE__*/React.createElement("i", { className: `bi ${selectedDetailTx.sourceIcon || 'bi-tag'}`, style: { fontSize: '9px' } }),
          selectedDetailTx.sourceLabel
        )
      ),
              /*#__PURE__*/React.createElement("div", {
        style: { fontSize: '11.5px', color: '#64748b' }
      }, selectedDetailTx.dir === 'in' ? 'รายการรายรับ (Income)' : 'รายการรายจ่าย (Expense)')
      )
      ),
          /* Close Button */
          /*#__PURE__*/React.createElement("button", {
        type: "button",
        onClick: () => setSelectedDetailTx(null),
        style: {
          background: '#ffffff',
          border: '1px solid #e2e8f0',
          borderRadius: '50%',
          width: '32px',
          height: '32px',
          cursor: 'pointer',
          display: 'flex',
          alignItems: 'center',
          justifyContent: 'center',
          color: '#64748b'
        }
      }, /*#__PURE__*/React.createElement("i", { className: "bi bi-x-lg", style: { fontSize: '12px' } }))
      ),

        /* Modal Body */
        /*#__PURE__*/React.createElement("div", {
        style: { padding: '20px', overflowY: 'auto', flex: 1, display: 'flex', flexDirection: 'column', gap: '14px' }
      },
          /* Hero Amount Banner */
          (() => {
            const isTxUnpaid = Boolean(selectedDetailTx.isUnpaidPending);
            const isTxCancelled = Boolean(selectedDetailTx.isCancelledOrder);
            const isTxMutedAudit = !isTxUnpaid && !isTxCancelled && Boolean(selectedDetailTx.isAuditLog || selectedDetailTx.excludeFromTotals);
            const heroBg = isTxUnpaid
              ? 'linear-gradient(135deg, #fffbeb 0%, #fef3c7 100%)'
              : (isTxCancelled ? 'linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%)' : (selectedDetailTx.dir === 'in' ? 'linear-gradient(135deg, #f0fdf4 0%, #ecfdf5 100%)' : 'linear-gradient(135deg, #fff1f2 0%, #fef2f2 100%)'));
            const heroBorder = isTxUnpaid
              ? '#fde68a'
              : (isTxCancelled ? '#cbd5e1' : (selectedDetailTx.dir === 'in' ? '#bbf7d0' : '#fecdd3'));
            const heroTitleColor = isTxUnpaid
              ? '#b45309'
              : ((isTxCancelled || isTxMutedAudit) ? '#64748b' : (selectedDetailTx.dir === 'in' ? '#166534' : '#9f1239'));
            const heroLabelText = isTxUnpaid
              ? `ออร์เดอร์ยังไม่ชำระเงิน (${selectedDetailTx.orderStatusLabel || 'รอดำเนินการ'} — ยังไม่รวมในยอดรับจริง)`
              : (isTxCancelled ? `ออร์เดอร์ถูกยกเลิก / คืนเงิน (ไม่นำมาคำนวณในยอดรับจริง)` : (isTxMutedAudit ? 'รายการบันทึกอ้างอิง (ไม่นำมาคำนวณในยอดวันนี้)' : (selectedDetailTx.dir === 'in' ? 'ยอดเงินรับเข้า' : 'ยอดเงินจ่ายออก')));
            const heroValColor = isTxUnpaid ? '#d97706' : ((isTxCancelled || isTxMutedAudit) ? '#64748b' : (selectedDetailTx.dir === 'in' ? '#059669' : '#dc2626'));
            const heroPrefix = isTxUnpaid ? 'รอชำระ ' : ((isTxCancelled || isTxMutedAudit) ? '' : (selectedDetailTx.dir === 'in' ? '+' : '-'));
            return /*#__PURE__*/React.createElement("div", {
              style: {
                background: heroBg,
                borderRadius: '16px',
                padding: '16px',
                border: `1.5px solid ${heroBorder}`,
                display: 'flex',
                flexDirection: 'column',
                gap: '4px'
              }
            },
              /*#__PURE__*/React.createElement("div", {
                style: { fontSize: '12px', fontWeight: '700', color: heroTitleColor }
              }, heroLabelText),
              /*#__PURE__*/React.createElement("div", {
                style: {
                  fontSize: '26px',
                  fontWeight: '900',
                  fontFamily: 'monospace',
                  letterSpacing: '-0.5px',
                  color: heroValColor
                }
              },
                heroPrefix,
                baht(selectedDetailTx.amount)
              ),
              (selectedDetailTx.method === 'split' && (selectedDetailTx.splitCash || selectedDetailTx.splitTransfer)) && /*#__PURE__*/React.createElement("div", {
                style: {
                  fontSize: '12px',
                  color: '#6b21a8',
                  fontWeight: '700',
                  marginTop: '4px',
                  background: '#faf5ff',
                  padding: '4px 8px',
                  borderRadius: '6px',
                  display: 'inline-block',
                  width: 'fit-content'
                }
              }, `แบ่งจ่าย: เงินสด ${(selectedDetailTx.splitCash || 0).toLocaleString()} ฿ + เงินโอน ${(selectedDetailTx.splitTransfer || 0).toLocaleString()} ฿`),
              /*#__PURE__*/React.createElement("div", {
                style: { fontSize: '14px', fontWeight: '700', color: '#1e293b', marginTop: '6px' }
              }, selectedDetailTx.item)
            );
          })(),

        /* Price Adjustment banner if exists */
        selectedDetailTx.priceAdjustment && /*#__PURE__*/React.createElement("div", {
          style: {
            background: '#fffbeb',
            border: '1.5px solid #fde68a',
            borderRadius: '14px',
            padding: '12px 14px',
            display: 'flex',
            alignItems: 'center',
            justifyContent: 'space-between',
            gap: '10px'
          }
        },
            /*#__PURE__*/React.createElement("div", null,
              /*#__PURE__*/React.createElement("div", {
          style: { fontSize: '12.5px', fontWeight: '800', color: '#92400e', display: 'flex', alignItems: 'center', gap: '6px' }
        },
                /*#__PURE__*/React.createElement("i", { className: "bi bi-arrow-left-right" }),
          "มีการปรับยอดเงินหลังแก้ไขออร์เดอร์"
        ),
              /*#__PURE__*/React.createElement("div", {
          style: { fontSize: '11px', color: '#b45309', marginTop: '2px' }
        }, `ส่วนต่างยอด: ${selectedDetailTx.priceAdjustment.priceDiff < 0 ? '-' : '+'}${baht(Math.abs(selectedDetailTx.priceAdjustment.priceDiff || 0))}`)
        ),
            /*#__PURE__*/React.createElement("button", {
          type: "button",
          onClick: () => {
            if (typeof window.showPriceChangeDetailModal === 'function') {
              window.showPriceChangeDetailModal(selectedDetailTx.priceAdjustment);
            }
          },
          style: {
            background: '#d97706',
            color: '#fff',
            border: 'none',
            borderRadius: '8px',
            padding: '6px 12px',
            fontSize: '11.5px',
            fontWeight: '700',
            cursor: 'pointer',
            whiteSpace: 'nowrap'
          }
        }, "ดูรายละเอียดการปรับยอด")
        ),

        /* Linked Order banner if exists */
        selectedDetailTx.orderId && /*#__PURE__*/React.createElement("div", {
          style: {
            background: '#eff6ff',
            border: '1.5px solid #bfdbfe',
            borderRadius: '14px',
            padding: '12px 14px',
            display: 'flex',
            alignItems: 'center',
            justifyContent: 'space-between',
            gap: '10px'
          }
        },
            /*#__PURE__*/React.createElement("div", { style: { minWidth: 0, flex: 1 } },
              /*#__PURE__*/React.createElement("div", {
          style: { fontSize: '12.5px', fontWeight: '800', color: '#1e40af', display: 'flex', alignItems: 'center', gap: '6px', flexWrap: 'wrap' }
        },
                /*#__PURE__*/React.createElement("i", { className: "bi bi-cup-hot-fill" }),
          `เชื่อมโยงออร์เดอร์: ${selectedDetailTx.orderId}`,
          (selectedDetailTx.orderStatusLabel || selectedDetailTx.paymentStatusLabel) && /*#__PURE__*/React.createElement("span", {
            style: {
              fontSize: '10px',
              fontWeight: '800',
              padding: '2px 7px',
              borderRadius: '999px',
              background: selectedDetailTx.isUnpaidPending ? '#fef3c7' : (selectedDetailTx.isCancelledOrder ? '#fee2e2' : '#dcfce7'),
              color: selectedDetailTx.isUnpaidPending ? '#b45309' : (selectedDetailTx.isCancelledOrder ? '#b91c1c' : '#15803d'),
              border: `1px solid ${selectedDetailTx.isUnpaidPending ? '#fde68a' : (selectedDetailTx.isCancelledOrder ? '#fecaca' : '#bbf7d0')}`
            }
          }, [selectedDetailTx.orderStatusLabel, selectedDetailTx.paymentStatusLabel].filter(Boolean).join(' · '))
        ),
              /*#__PURE__*/React.createElement("div", {
          style: { fontSize: '11px', color: '#3b82f6', marginTop: '2px' }
        }, "คลิกเพื่อเปิดดูรายละเอียดออร์เดอร์และรายการเมนูร้านกาแฟ")
        ),
            /*#__PURE__*/React.createElement("button", {
          type: "button",
          onClick: () => {
            if (typeof window.openOrderDetailModal === 'function') {
              window.openOrderDetailModal(selectedDetailTx.orderId, selectedDetailTx);
            }
          },
          style: {
            background: '#2563eb',
            color: '#fff',
            border: 'none',
            borderRadius: '8px',
            padding: '7px 13px',
            fontSize: '11.5px',
            fontWeight: '700',
            cursor: 'pointer',
            whiteSpace: 'nowrap',
            display: 'inline-flex',
            alignItems: 'center',
            gap: '5px',
            flexShrink: 0
          }
        },
              /*#__PURE__*/React.createElement("i", { className: "bi bi-box-arrow-up-right", style: { fontSize: '11px' } }),
          "เปิดดูออร์เดอร์"
        )
        ),

        /* Payroll & KPI Breakdown Card if payroll transaction */
        (selectedDetailTx.sourceType === 'payroll' || selectedDetailTx.payrollBreakdown || (selectedDetailTx.id && selectedDetailTx.id.startsWith('PAYROLL-'))) && (() => {
          const pb = selectedDetailTx.payrollBreakdown || {};
          const noteText = selectedDetailTx.note || '';
          const mBase = noteText.match(/ค่าจ้าง ฿?([\d,]+)/) || noteText.match(/ฐาน ฿?([\d,]+)/);
          const mOT = noteText.match(/OT ฿?([\d,]+(?:\.\d+)?)/);
          const mKPI = noteText.match(/KPI ฿?([\d,]+(?:\.\d+)?)/);
          const mDed = noteText.match(/หัก ฿?(-?[\d,]+(?:\.\d+)?)/);

          const basePay = pb.basePay || (mBase ? parseFloat(mBase[1].replace(/,/g, '')) : 0);
          const otPay = pb.otPay || (mOT ? parseFloat(mOT[1].replace(/,/g, '')) : 0);
          const kpiPay = pb.kpiPay || (mKPI ? parseFloat(mKPI[1].replace(/,/g, '')) : 0);
          const dedAmt = pb.salaryDeductions || (pb.extrasTotal < 0 ? Math.abs(pb.extrasTotal) : (mDed ? Math.abs(parseFloat(mDed[1].replace(/,/g, ''))) : 0));
          const netSalary = pb.netSalaryPay || Math.max(0, basePay - dedAmt);
          const bonusPay = pb.bonusPay || 0;
          const welfarePay = pb.welfarePay || (pb.extrasTotal > 0 ? pb.extrasTotal : 0);
          const netTotal = pb.netTotal || selectedDetailTx.amount;

          return /*#__PURE__*/React.createElement("div", {
            style: {
              background: '#faf5ff',
              border: '1.5px solid #d8b4fe',
              borderRadius: '14px',
              padding: '14px 16px',
              display: 'flex',
              flexDirection: 'column',
              gap: '8px'
            }
          },
            /* Title */
            /*#__PURE__*/React.createElement("div", {
            style: {
              display: 'flex',
              alignItems: 'center',
              justifyContent: 'space-between',
              borderBottom: '1px solid #f3e8ff',
              paddingBottom: '8px'
            }
          },
              /*#__PURE__*/React.createElement("div", {
            style: { display: 'flex', alignItems: 'center', gap: '6px', fontSize: '13px', fontWeight: '800', color: '#7c3aed' }
          },
                /*#__PURE__*/React.createElement("i", { className: "bi bi-wallet2" }),
            "สรุปรายละเอียดเงินเดือน & KPI"
          ),
              /*#__PURE__*/React.createElement("span", {
            style: { fontSize: '11px', background: '#f3e8ff', color: '#6b21a8', padding: '2px 8px', borderRadius: '6px', fontWeight: '700' }
          }, pb.monthLabel || 'ประจำงวด')
          ),

            /* Rows */
            basePay > 0 && /*#__PURE__*/React.createElement("div", {
              style: { display: 'flex', justifyContent: 'space-between', fontSize: '12px' }
            },
              /*#__PURE__*/React.createElement("span", { style: { color: '#64748b' } }, "เงินเดือนพื้นฐาน:"),
              /*#__PURE__*/React.createElement("span", { style: { fontWeight: '700', color: '#1e293b' } }, `฿${basePay.toLocaleString()}`)
            ),

            dedAmt > 0 && /*#__PURE__*/React.createElement("div", {
              style: { display: 'flex', justifyContent: 'space-between', fontSize: '12px' }
            },
              /*#__PURE__*/React.createElement("span", { style: { color: '#dc2626' } }, "หัก (สาย/ขาด/ลา/อื่นๆ):"),
              /*#__PURE__*/React.createElement("span", { style: { fontWeight: '700', color: '#dc2626' } }, `-฿${dedAmt.toLocaleString()}`)
            ),

            (basePay > 0 && dedAmt > 0) && /*#__PURE__*/React.createElement("div", {
              style: { display: 'flex', justifyContent: 'space-between', fontSize: '12px' }
            },
              /*#__PURE__*/React.createElement("span", { style: { color: '#64748b' } }, "เงินเดือนคงเหลือ:"),
              /*#__PURE__*/React.createElement("span", { style: { fontWeight: '700', color: '#1e293b' } }, `฿${netSalary.toLocaleString()}`)
            ),

            otPay > 0 && /*#__PURE__*/React.createElement("div", {
              style: { display: 'flex', justifyContent: 'space-between', fontSize: '12px' }
            },
              /*#__PURE__*/React.createElement("span", { style: { color: '#0369a1' } }, "ค่าล่วงเวลา (OT):"),
              /*#__PURE__*/React.createElement("span", { style: { fontWeight: '700', color: '#0369a1' } }, `+฿${otPay.toLocaleString()}`)
            ),

            kpiPay > 0 && /*#__PURE__*/React.createElement("div", {
              style: { display: 'flex', justifyContent: 'space-between', fontSize: '12px' }
            },
              /*#__PURE__*/React.createElement("span", { style: { color: '#7c3aed' } }, "ค่าตอบแทน KPI:"),
              /*#__PURE__*/React.createElement("span", { style: { fontWeight: '700', color: '#7c3aed' } }, `+฿${((kpiPay % 1 !== 0) ? kpiPay.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 }) : kpiPay.toLocaleString())}`)
            ),

            bonusPay > 0 && /*#__PURE__*/React.createElement("div", {
              style: { display: 'flex', justifyContent: 'space-between', fontSize: '12px' }
            },
              /*#__PURE__*/React.createElement("span", { style: { color: '#15803d' } }, "เบี้ยขยัน / โบนัส:"),
              /*#__PURE__*/React.createElement("span", { style: { fontWeight: '700', color: '#15803d' } }, `+฿${bonusPay.toLocaleString()}`)
            ),

            welfarePay > 0 && /*#__PURE__*/React.createElement("div", {
              style: { display: 'flex', justifyContent: 'space-between', fontSize: '12px' }
            },
              /*#__PURE__*/React.createElement("span", { style: { color: '#b45309' } }, "สวัสดิการ / เงินเพิ่ม:"),
              /*#__PURE__*/React.createElement("span", { style: { fontWeight: '700', color: '#b45309' } }, `+฿${welfarePay.toLocaleString()}`)
            ),

            /* Divider & Net Total */
            /*#__PURE__*/React.createElement("div", {
              style: {
                borderTop: '1.5px solid #d8b4fe',
                paddingTop: '8px',
                marginTop: '4px',
                display: 'flex',
                justifyContent: 'space-between',
                alignItems: 'center'
              }
            },
              /*#__PURE__*/React.createElement("span", { style: { fontWeight: '800', color: '#581c87', fontSize: '13px' } }, "รวมรับสุทธิทั้งสิ้น:"),
              /*#__PURE__*/React.createElement("span", { style: { fontWeight: '900', color: '#6b21a8', fontSize: '15px', fontFamily: 'monospace' } },
              `฿${((netTotal % 1 !== 0) ? netTotal.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 }) : netTotal.toLocaleString())}`
            )
            )
          );
        })(),

          /* Details Grid / Table */
          /*#__PURE__*/React.createElement("div", {
          style: {
            background: '#f8fafc',
            borderRadius: '14px',
            padding: '12px 16px',
            border: '1px solid #e2e8f0',
            display: 'flex',
            flexDirection: 'column',
            gap: '10px'
          }
        },
            /* Row: Date */
            /*#__PURE__*/React.createElement("div", {
          style: { display: 'flex', justifyContent: 'space-between', fontSize: '12.5px', borderBottom: '1px dashed #e2e8f0', paddingBottom: '6px' }
        },
              /*#__PURE__*/React.createElement("span", { style: { color: '#64748b' } }, "วันที่ทำรายการ:"),
              /*#__PURE__*/React.createElement("span", { style: { fontWeight: '700', color: '#1e293b' } },
          (typeof formatDateThai === 'function' ? formatDateThai(selectedDetailTx.date) : selectedDetailTx.date),
          selectedDetailTx.createdAt ? ` (${new Date(selectedDetailTx.createdAt).toLocaleTimeString('th-TH', { hour: '2-digit', minute: '2-digit' })} น.)` : ''
        )
        ),
            /* Row: Category */
            /*#__PURE__*/React.createElement("div", {
          style: { display: 'flex', justifyContent: 'space-between', fontSize: '12.5px', borderBottom: '1px dashed #e2e8f0', paddingBottom: '6px' }
        },
              /*#__PURE__*/React.createElement("span", { style: { color: '#64748b' } }, "หมวดหมู่:"),
              /*#__PURE__*/React.createElement("span", { style: { fontWeight: '700', color: '#1e293b' } }, selectedDetailTx.category || '-')
        ),
            /* Row: Payment Method */
            /*#__PURE__*/React.createElement("div", {
          style: { display: 'flex', justifyContent: 'space-between', fontSize: '12.5px', borderBottom: '1px dashed #e2e8f0', paddingBottom: '6px' }
        },
              /*#__PURE__*/React.createElement("span", { style: { color: '#64748b' } }, "วิธีชำระเงิน:"),
              /*#__PURE__*/React.createElement("span", { style: { fontWeight: '700', color: '#1e293b' } },
          selectedDetailTx.method === 'cash' ? '💵 เงินสด' : (selectedDetailTx.method === 'transfer' ? '🏦 โอนเงิน' : (selectedDetailTx.method === 'qr' ? '📱 QR Code' : (selectedDetailTx.method === 'split' ? '⚖️ แบ่งจ่าย' : '💳 บัตรเครดิต')))
        )
        ),
            /* Row: Staff */
            /*#__PURE__*/React.createElement("div", {
          style: { display: 'flex', justifyContent: 'space-between', fontSize: '12.5px', borderBottom: '1px dashed #e2e8f0', paddingBottom: '6px' }
        },
              /*#__PURE__*/React.createElement("span", { style: { color: '#64748b' } }, "ผู้บันทึก:"),
              /*#__PURE__*/React.createElement("span", { style: { fontWeight: '700', color: '#1e293b' } }, selectedDetailTx.employee || selectedDetailTx.createdBy || 'เจ้าหน้าที่')
        ),
          /* Row: Customer */
          (selectedDetailTx.customerName || selectedDetailTx.customer) && /*#__PURE__*/React.createElement("div", {
            style: { display: 'flex', justifyContent: 'space-between', fontSize: '12.5px', borderBottom: '1px dashed #e2e8f0', paddingBottom: '6px' }
          },
              /*#__PURE__*/React.createElement("span", { style: { color: '#64748b' } }, "ลูกค้า:"),
              /*#__PURE__*/React.createElement("span", { style: { fontWeight: '700', color: '#1e293b' } }, selectedDetailTx.customerName || selectedDetailTx.customer)
          ),
          /* Row: Doc No */
          selectedDetailTx.docNo && /*#__PURE__*/React.createElement("div", {
            style: { display: 'flex', justifyContent: 'space-between', fontSize: '12.5px', borderBottom: '1px dashed #e2e8f0', paddingBottom: '6px' }
          },
              /*#__PURE__*/React.createElement("span", { style: { color: '#64748b' } }, "เลขที่เอกสาร / อ้างอิง:"),
              /*#__PURE__*/React.createElement("span", { style: { fontWeight: '700', color: '#1e293b', fontFamily: 'monospace' } }, selectedDetailTx.docNo)
          ),
          /* Row: Note */
          selectedDetailTx.note && /*#__PURE__*/React.createElement("div", {
            style: { display: 'flex', justifyContent: 'space-between', fontSize: '12.5px' }
          },
              /*#__PURE__*/React.createElement("span", { style: { color: '#64748b' } }, "หมายเหตุ:"),
              /*#__PURE__*/React.createElement("span", { style: { fontWeight: '600', color: '#475569' } }, selectedDetailTx.note)
          )
        )
      ),

        /* Modal Footer */
        /*#__PURE__*/React.createElement("div", {
        style: {
          padding: '14px 20px',
          borderTop: '1px solid #f1f5f9',
          background: '#f8fafc',
          display: 'flex',
          justifyContent: 'space-between',
          alignItems: 'center',
          gap: '10px'
        }
      },
        !selectedDetailTx.readonly ? /*#__PURE__*/React.createElement("button", {
          type: "button",
          onClick: () => {
            const idToDel = selectedDetailTx.id;
            del(idToDel);
          },
          style: {
            background: '#fee2e2',
            color: '#dc2626',
            border: '1px solid #fca5a5',
            borderRadius: '10px',
            padding: '8px 14px',
            fontSize: '12.5px',
            fontWeight: '700',
            cursor: 'pointer',
            display: 'inline-flex',
            alignItems: 'center',
            gap: '6px'
          }
        },
            /*#__PURE__*/React.createElement("i", { className: "bi bi-trash3" }),
          "ลบรายการนี้"
        ) : /*#__PURE__*/React.createElement("span", {
          style: { fontSize: '11px', color: '#94a3b8', display: 'flex', alignItems: 'center', gap: '4px' }
        },
            /*#__PURE__*/React.createElement("i", { className: "bi bi-shield-lock" }),
          "รายการอัตโนมัติจากระบบ (ไม่สามารถลบได้)"
        ),

          /*#__PURE__*/React.createElement("button", {
          type: "button",
          onClick: () => setSelectedDetailTx(null),
          style: {
            background: '#0f172a',
            color: '#fff',
            border: 'none',
            borderRadius: '10px',
            padding: '8px 18px',
            fontSize: '13px',
            fontWeight: '700',
            cursor: 'pointer'
          }
        }, "ปิดหน้าต่าง")
      )
      )
      ),

      /* ── Café Order Detail & Live Sync Modal (Triggered by เปิดดูออร์เดอร์ across ALL statuses) ── */
      selectedOrderDetail && typeof ReactDOM !== 'undefined' && ReactDOM.createPortal((() => {
        const ord = selectedOrderDetail;
        const st = String(ord.orderStatus || ord.status || 'pending').toLowerCase();
        const paySt = String(ord.paymentStatus || 'unpaid').toLowerCase();
        const isCancelled = Boolean(ord.isCancelled || ['cancelled', 'rejected', 'cancelled_admin', 'cancelled_timeout'].includes(st));
        const isPaid = paySt === 'paid' && !isCancelled;
        const isRefunded = paySt === 'refunded';
        const stepIdx = isCancelled ? -1 : (st === 'completed' ? 4 : (st === 'ready' ? 3 : ((st === 'cooking' || st === 'confirmed') ? 2 : 1)));
        const items = Array.isArray(ord.items) ? ord.items : [];
        const payPillBg = isRefunded ? '#ffe4e6' : (isPaid ? '#dcfce7' : '#f1f5f9');
        const payPillColor = isRefunded ? '#be123c' : (isPaid ? '#15803d' : '#334155');
        const payPillBorder = isRefunded ? '#fda4af' : (isPaid ? '#86efac' : '#cbd5e1');
        const payText = isRefunded ? 'คืนเงินแล้ว' : (isPaid ? 'ชำระเงินแล้ว' : 'ยังไม่ชำระ');
        const statusText = ord.orderStatusLabel || (st === 'completed' ? 'ส่งมอบเรียบร้อยแล้ว' : (st === 'ready' ? 'พร้อมเสิร์ฟ / พร้อมรับ' : (st === 'cooking' ? 'กำลังชง / เตรียมเมนู' : (st === 'confirmed' ? 'ร้านรับออร์เดอร์แล้ว' : (isCancelled ? 'ยกเลิกออร์เดอร์' : 'รอรับออร์เดอร์ / รอชำระ')))));

        return /*#__PURE__*/React.createElement("div", {
          id: "cafe-order-detail-modal",
          className: "modal-overlay-animate",
          style: {
            position: 'fixed',
            inset: 0,
            background: 'rgba(15,23,42,0.68)',
            backdropFilter: 'blur(5px)',
            WebkitBackdropFilter: 'blur(5px)',
            zIndex: 100002,
            display: 'flex',
            alignItems: 'center',
            justifyContent: 'center',
            padding: '16px'
          },
          onClick: () => setSelectedOrderDetail(null)
        },
        /*#__PURE__*/React.createElement("div", {
          className: "modal-card-animate",
          style: {
            background: '#ffffff',
            borderRadius: '22px',
            width: '100%',
            maxWidth: '480px',
            maxHeight: '90vh',
            display: 'flex',
            flexDirection: 'column',
            boxShadow: '0 25px 50px -12px rgba(0,0,0,0.3)',
            overflow: 'hidden',
            border: '1px solid #e2e8f0'
          },
          onClick: e => e.stopPropagation()
        },
          /* Header Bar */
          /*#__PURE__*/React.createElement("div", {
            style: {
              padding: '16px 20px',
              background: isCancelled ? 'linear-gradient(90deg, #450a0a 0%, #7f1d1d 100%)' : 'linear-gradient(90deg, #09090b 0%, #3f3f46 100%)',
              color: '#ffffff',
              display: 'flex',
              alignItems: 'center',
              justifyContent: 'space-between',
              gap: '10px'
            }
          },
            /*#__PURE__*/React.createElement("div", { style: { minWidth: 0 } },
              /*#__PURE__*/React.createElement("div", { style: { fontSize: '15px', fontWeight: '800', display: 'flex', alignItems: 'center', gap: '8px', flexWrap: 'wrap' } },
                /*#__PURE__*/React.createElement("i", { className: "bi bi-cup-hot-fill" }),
                statusText
              ),
              /*#__PURE__*/React.createElement("div", { style: { fontSize: '11.5px', color: '#d4d4d8', marginTop: '3px', display: 'flex', alignItems: 'center', gap: '8px' } },
                /*#__PURE__*/React.createElement("span", null, `${ord.branchName || 'TRUST.'} • ${ord.createdTimeLabel || '-'}`),
                ord.queueNumber && /*#__PURE__*/React.createElement("span", {
                  style: { background: '#ffffff', color: '#09090b', fontWeight: '800', fontSize: '10.5px', padding: '1px 8px', borderRadius: '999px' }
                }, `คิว ${ord.queueNumber}`)
              )
            ),
            /*#__PURE__*/React.createElement("button", {
              type: "button",
              onClick: () => setSelectedOrderDetail(null),
              style: { width: '32px', height: '32px', borderRadius: '50%', border: '1px solid rgba(255,255,255,0.25)', background: 'rgba(255,255,255,0.1)', color: '#ffffff', cursor: 'pointer', display: 'flex', alignItems: 'center', justifyContent: 'center', flexShrink: 0 }
            }, /*#__PURE__*/React.createElement("i", { className: "bi bi-x-lg", style: { fontSize: '12px' } }))
          ),

          /* Body */
          /*#__PURE__*/React.createElement("div", {
            style: { padding: '18px 20px', overflowY: 'auto', flex: 1, display: 'flex', flexDirection: 'column', gap: '14px' }
          },
            /* 4-Step Progress Stepper */
            !isCancelled && /*#__PURE__*/React.createElement("div", {
              style: { display: 'grid', gridTemplateColumns: 'repeat(4, minmax(0, 1fr))', gap: '6px', background: '#f8fafc', padding: '10px', borderRadius: '14px', border: '1px solid #e2e8f0' }
            }, [
              { num: 1, label: 'รับออร์เดอร์', icon: 'bi-receipt' },
              { num: 2, label: 'กำลังชง/ทำ', icon: 'bi-cup-hot' },
              { num: 3, label: 'พร้อมเสิร์ฟ', icon: 'bi-bell' },
              { num: 4, label: 'สำเร็จแล้ว', icon: 'bi-check-circle-fill' }
            ].map(s => {
              const active = stepIdx >= s.num;
              return /*#__PURE__*/React.createElement("div", {
                key: s.num,
                style: { display: 'flex', flexDirection: 'column', alignItems: 'center', textAlign: 'center', gap: '4px' }
              },
                /*#__PURE__*/React.createElement("div", {
                  style: {
                    width: '28px',
                    height: '28px',
                    borderRadius: '9px',
                    background: active ? '#0f172a' : '#e2e8f0',
                    color: active ? '#ffffff' : '#64748b',
                    display: 'flex',
                    alignItems: 'center',
                    justifyContent: 'center',
                    fontSize: '12px'
                  }
                }, /*#__PURE__*/React.createElement("i", { className: `bi ${s.icon}` })),
                /*#__PURE__*/React.createElement("span", {
                  style: { fontSize: '10px', fontWeight: active ? '800' : '500', color: active ? '#0f172a' : '#64748b' }
                }, s.label)
              );
            })),

            /* Order Metadata Summary */
            /*#__PURE__*/React.createElement("div", {
              style: { background: '#ffffff', borderRadius: '14px', border: '1px solid #e2e8f0', padding: '12px 14px', display: 'flex', flexDirection: 'column', gap: '8px' }
            },
              /*#__PURE__*/React.createElement("div", { style: { display: 'flex', justifyContent: 'space-between', alignItems: 'center', borderBottom: '1px dashed #e2e8f0', paddingBottom: '7px' } },
                /*#__PURE__*/React.createElement("span", { style: { fontSize: '12px', color: '#64748b', fontWeight: '600' } }, `Order no. ${ord.id}`),
                /*#__PURE__*/React.createElement("span", { style: { fontSize: '11px', fontWeight: '700', color: '#0f172a' } }, ord.sourceLabel || 'ออร์เดอร์ร้าน')
              ),
              /*#__PURE__*/React.createElement("div", { style: { display: 'flex', justifyContent: 'space-between', alignItems: 'center', fontSize: '13px' } },
                /*#__PURE__*/React.createElement("span", { style: { color: '#64748b' } }, "ลูกค้า:"),
                /*#__PURE__*/React.createElement("span", { style: { fontWeight: '800', color: '#0f172a' } }, (ord.customerName || 'ลูกค้า') + (ord.customerPhone ? ` (${ord.customerPhone})` : ''))
              ),
              /*#__PURE__*/React.createElement("div", { style: { display: 'flex', justifyContent: 'space-between', alignItems: 'center', fontSize: '13px' } },
                /*#__PURE__*/React.createElement("span", { style: { color: '#64748b' } }, "ยอดรวม:"),
                /*#__PURE__*/React.createElement("span", { style: { fontWeight: '900', fontSize: '17px', color: '#0f172a', fontFamily: 'monospace' } }, `฿${Number(ord.total || 0).toLocaleString('th-TH', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`)
              ),
              /*#__PURE__*/React.createElement("div", { style: { display: 'flex', justifyContent: 'space-between', alignItems: 'center', fontSize: '12.5px' } },
                /*#__PURE__*/React.createElement("span", { style: { color: '#64748b' } }, "คูปอง / ส่วนลด:"),
                /*#__PURE__*/React.createElement("span", { style: { fontWeight: '600', color: '#475569' } }, ord.couponCode ? `${ord.couponCode} (-฿${Number(ord.discount || 0).toLocaleString()})` : 'ไม่ได้ใช้คูปอง')
              ),
              /*#__PURE__*/React.createElement("div", { style: { display: 'flex', justifyContent: 'space-between', alignItems: 'center', fontSize: '12.5px' } },
                /*#__PURE__*/React.createElement("span", { style: { color: '#64748b' } }, "วิธีชำระเงิน / สถานะ:"),
                /*#__PURE__*/React.createElement("span", {
                  style: {
                    fontSize: '11.5px',
                    fontWeight: '800',
                    padding: '3px 10px',
                    borderRadius: '8px',
                    background: payPillBg,
                    color: payPillColor,
                    border: `1px solid ${payPillBorder}`
                  }
                }, payText)
              ),
              ord.pickupTime && /*#__PURE__*/React.createElement("div", { style: { display: 'flex', justifyContent: 'space-between', alignItems: 'center', fontSize: '12px' } },
                /*#__PURE__*/React.createElement("span", { style: { color: '#64748b' } }, "รูปแบบรับ / หมายเหตุ:"),
                /*#__PURE__*/React.createElement("span", { style: { fontWeight: '600', color: '#334155', textAlign: 'right' } }, ord.pickupTime)
              )
            ),

            /* Menu Items List */
            /*#__PURE__*/React.createElement("div", {
              style: { background: '#f8fafc', borderRadius: '14px', border: '1px solid #e2e8f0', padding: '12px 14px', display: 'flex', flexDirection: 'column', gap: '8px' }
            },
              /*#__PURE__*/React.createElement("div", { style: { fontSize: '12px', fontWeight: '800', color: '#0f172a', borderBottom: '1px solid #e2e8f0', paddingBottom: '6px' } }, `รายการเมนูในออร์เดอร์ (${items.length} รายการ)`),
              items.length > 0 ? items.map((it, idx) => /*#__PURE__*/React.createElement("div", {
                key: idx,
                style: { display: 'flex', justifyContent: 'space-between', alignItems: 'flex-start', gap: '10px', borderBottom: idx < items.length - 1 ? '1px dashed #e2e8f0' : 'none', paddingBottom: idx < items.length - 1 ? '6px' : 0 }
              },
                /*#__PURE__*/React.createElement("div", { style: { display: 'flex', alignItems: 'flex-start', gap: '8px', minWidth: 0, flex: 1 } },
                  /*#__PURE__*/React.createElement("span", {
                    style: { minWidth: '22px', height: '22px', borderRadius: '6px', background: '#ffffff', border: '1px solid #cbd5e1', fontSize: '11.5px', fontWeight: '800', color: '#0f172a', display: 'inline-flex', alignItems: 'center', justifyContent: 'center', flexShrink: 0 }
                  }, it.qty || 1),
                  /*#__PURE__*/React.createElement("div", { style: { minWidth: 0 } },
                    /*#__PURE__*/React.createElement("div", { style: { fontSize: '12.5px', fontWeight: '700', color: '#0f172a' } }, it.name || 'เมนูเครื่องดื่ม'),
                    it.options && /*#__PURE__*/React.createElement("div", { style: { fontSize: '11px', color: '#64748b', marginTop: '1px' } }, it.options)
                  )
                ),
                /*#__PURE__*/React.createElement("span", { style: { fontSize: '12.5px', fontWeight: '800', color: '#0f172a', fontFamily: 'monospace', whiteSpace: 'nowrap' } }, `฿${Number(it.total || ((it.unitPrice || it.price || 0) * (it.qty || 1))).toLocaleString('th-TH', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`)
              )) : /*#__PURE__*/React.createElement("div", { style: { fontSize: '12px', color: '#64748b' } }, "ไม่มีรายละเอียดเมนู")
            )
          ),

          /* Footer Buttons */
          /*#__PURE__*/React.createElement("div", {
            style: { padding: '12px 16px', background: '#f8fafc', borderTop: '1px solid #e2e8f0', display: 'flex', flexWrap: 'wrap', alignItems: 'center', justifyContent: 'space-between', gap: '8px' }
          },
            /*#__PURE__*/React.createElement("div", { style: { display: 'flex', flexWrap: 'wrap', gap: '6px' } },
              /*#__PURE__*/React.createElement("button", {
                type: "button",
                onClick: () => syncOrderDetailById(ord.id, ord),
                disabled: orderDetailSyncing,
                style: { background: '#ffffff', color: '#0f172a', border: '1px solid #cbd5e1', borderRadius: '9px', padding: '6px 10px', fontSize: '11.5px', fontWeight: '700', cursor: 'pointer', display: 'inline-flex', alignItems: 'center', gap: '4px' }
              }, /*#__PURE__*/React.createElement("i", { className: "bi bi-arrow-repeat" }), orderDetailSyncing ? 'กำลังซิงค์...' : 'ซิงค์สถานะล่าสุด'),
              ord.trackUrl && /*#__PURE__*/React.createElement("button", {
                type: "button",
                onClick: () => window.open(ord.trackUrl, '_blank', 'noopener'),
                style: { background: '#2563eb', color: '#ffffff', border: 'none', borderRadius: '9px', padding: '6px 11px', fontSize: '11.5px', fontWeight: '700', cursor: 'pointer', display: 'inline-flex', alignItems: 'center', gap: '4px' }
              }, /*#__PURE__*/React.createElement("i", { className: "bi bi-box-arrow-up-right" }), "หน้าติดตามออร์เดอร์"),
              ord.kitchenUrl && /*#__PURE__*/React.createElement("button", {
                type: "button",
                onClick: () => window.open(ord.kitchenUrl, '_blank', 'noopener'),
                style: { background: '#f1f5f9', color: '#0f172a', border: '1px solid #cbd5e1', borderRadius: '9px', padding: '6px 10px', fontSize: '11.5px', fontWeight: '700', cursor: 'pointer', display: 'inline-flex', alignItems: 'center', gap: '4px' }
              }, /*#__PURE__*/React.createElement("i", { className: "bi bi-display" }), "จอครัว KDS")
            ),
            /*#__PURE__*/React.createElement("button", {
              type: "button",
              onClick: () => setSelectedOrderDetail(null),
              style: { background: '#0f172a', color: '#ffffff', border: 'none', borderRadius: '9px', padding: '7px 14px', fontSize: '12px', fontWeight: '700', cursor: 'pointer' }
            }, "ปิดหน้าต่าง")
          )
        )
        );
      })(), document.body),

      /* ── Duplicate Resolution Modal ── */
      duplicateModalGroup && (() => {
        const currentDupKey = getBaseDupKey(duplicateModalGroup);
        const clusterIds = duplicateClusterMap.get(currentDupKey);
        const dupEntries = branchTxList.filter(t => !t.readonly && (clusterIds ? clusterIds.has(t.id) : getBaseDupKey(t) === currentDupKey));

        return /*#__PURE__*/React.createElement("div", {
          className: "modal-overlay-animate",
          style: {
            position: 'fixed',
            inset: 0,
            background: 'rgba(15,23,42,0.65)',
            backdropFilter: 'blur(5px)',
            WebkitBackdropFilter: 'blur(5px)',
            zIndex: 99999,
            display: 'flex',
            alignItems: 'center',
            justifyContent: 'center',
            padding: '16px'
          },
          onClick: () => setDuplicateModalGroup(null)
        },
        /*#__PURE__*/React.createElement("div", {
          className: "modal-card-animate",
          style: {
            background: '#fff',
            borderRadius: '20px',
            width: '100%',
            maxWidth: '560px',
            maxHeight: '90vh',
            display: 'flex',
            flexDirection: 'column',
            boxShadow: '0 25px 50px -12px rgba(0,0,0,0.25)',
            overflow: 'hidden',
            border: '1px solid #fed7aa'
          },
          onClick: e => e.stopPropagation()
        },
          /* Header */
          /*#__PURE__*/React.createElement("div", {
          style: {
            padding: '16px 20px',
            borderBottom: '1px solid #ffedd5',
            display: 'flex',
            alignItems: 'center',
            justifyContent: 'space-between',
            background: '#fff7ed'
          }
        },
            /*#__PURE__*/React.createElement("div", { style: { display: 'flex', alignItems: 'center', gap: '10px' } },
              /*#__PURE__*/React.createElement("div", {
          style: {
            width: '36px',
            height: '36px',
            borderRadius: '10px',
            background: '#fed7aa',
            color: '#c2410c',
            display: 'flex',
            alignItems: 'center',
            justifyContent: 'center',
            fontSize: '18px'
          }
        }, /*#__PURE__*/React.createElement("i", { className: "bi bi-exclamation-triangle-fill" })),
              /*#__PURE__*/React.createElement("div", null,
                /*#__PURE__*/React.createElement("div", { style: { fontSize: '15px', fontWeight: '800', color: '#9a3412' } },
          "ตรวจสอบรายการที่อาจบันทึกซ้ำ"
        ),
                /*#__PURE__*/React.createElement("div", { style: { fontSize: '11.5px', color: '#c2410c' } },
          `พบ ${dupEntries.length} รายการที่ชื่อ วันที่ และยอดเงินตรงกัน`
        )
        )
        ),
            /*#__PURE__*/React.createElement("button", {
          type: "button",
          onClick: () => setDuplicateModalGroup(null),
          style: {
            background: '#ffffff',
            border: '1px solid #fed7aa',
            borderRadius: '50%',
            width: '32px',
            height: '32px',
            cursor: 'pointer',
            display: 'flex',
            alignItems: 'center',
            justifyContent: 'center',
            color: '#c2410c'
          }
        }, /*#__PURE__*/React.createElement("i", { className: "bi bi-x-lg", style: { fontSize: '12px' } }))
        ),

          /* Body */
          /*#__PURE__*/React.createElement("div", {
          style: { padding: '18px 20px', overflowY: 'auto', flex: 1, display: 'flex', flexDirection: 'column', gap: '12px' }
        },
            /* Notice Banner */
            /*#__PURE__*/React.createElement("div", {
          style: {
            background: '#fefce8',
            border: '1px solid #fef08a',
            borderRadius: '12px',
            padding: '10px 14px',
            fontSize: '12px',
            color: '#854d0e',
            lineHeight: 1.5
          }
        },
          "ระบบพบรายการที่มียอดเงิน ",
              /*#__PURE__*/React.createElement("b", null, baht(duplicateModalGroup.amount)),
          " และชื่อรายการตรงกันในวันเดียวกัน หากเป็นการบันทึกซ้ำโดยไม่ได้ตั้งใจ สามารถกด ",
              /*#__PURE__*/React.createElement("span", { style: { color: '#dc2626', fontWeight: '700' } }, "ลบรายการ"),
          " ส่วนเกินออกได้ หากเป็นรายการที่เกิดขึ้นจริง ให้กด ",
              /*#__PURE__*/React.createElement("span", { style: { color: '#15803d', fontWeight: '700' } }, "ไม่ใช่รายการซ้ำ"),
          " เพื่อปิดการเตือนนี้"
        ),

          /* Entries List or Done Notice */
          dupEntries.length <= 1 ? (
              /*#__PURE__*/React.createElement("div", {
            style: { textAlign: 'center', padding: '24px 16px', color: '#16a34a' }
          },
                /*#__PURE__*/React.createElement("i", { className: "bi bi-check-circle-fill", style: { fontSize: '32px', display: 'block', marginBottom: '8px' } }),
                /*#__PURE__*/React.createElement("div", { style: { fontWeight: '800', fontSize: '15px', color: '#0f172a' } }, "จัดการรายการซ้ำเรียบร้อยแล้ว"),
                /*#__PURE__*/React.createElement("div", { style: { fontSize: '12px', color: '#64748b', marginTop: '4px' } }, "เหลือรายการเดียวในระบบแล้ว")
          )
          ) : (
            dupEntries.map((item, idx) => {
              const itemTime = item.createdAt ? new Date(item.createdAt).toLocaleTimeString('th-TH', { hour: '2-digit', minute: '2-digit' }) : '-';
              return /*#__PURE__*/React.createElement("div", {
                key: item.id || idx,
                style: {
                  background: '#f8fafc',
                  border: '1px solid #e2e8f0',
                  borderRadius: '14px',
                  padding: '12px 14px',
                  display: 'flex',
                  flexDirection: 'column',
                  gap: '6px'
                }
              },
                  /* Top Row: Index + Time + Delete button */
                  /*#__PURE__*/React.createElement("div", {
                style: { display: 'flex', justifyContent: 'space-between', alignItems: 'center' }
              },
                    /*#__PURE__*/React.createElement("div", {
                style: { display: 'flex', alignItems: 'center', gap: '8px' }
              },
                      /*#__PURE__*/React.createElement("span", {
                style: {
                  background: '#e2e8f0',
                  color: '#334155',
                  fontSize: '11px',
                  fontWeight: '800',
                  padding: '2px 8px',
                  borderRadius: '6px'
                }
              }, `#${idx + 1}`),
                      /*#__PURE__*/React.createElement("span", {
                style: { fontSize: '12px', fontWeight: '700', color: '#64748b' }
              }, `เวลา ${itemTime} น.`)
              ),
                    /* Delete Button */
                    /*#__PURE__*/React.createElement("button", {
                type: "button",
                onClick: () => del(item.id),
                style: {
                  background: '#fee2e2',
                  border: '1px solid #fecaca',
                  borderRadius: '8px',
                  padding: '4px 10px',
                  color: '#b91c1c',
                  fontSize: '11.5px',
                  fontWeight: '700',
                  cursor: 'pointer',
                  display: 'inline-flex',
                  alignItems: 'center',
                  gap: '4px'
                }
              },
                      /*#__PURE__*/React.createElement("i", { className: "bi bi-trash3", style: { fontSize: '11px' } }),
                "ลบรายการนี้"
              )
              ),

                  /* Details */
                  /*#__PURE__*/React.createElement("div", {
                style: { fontSize: '13.5px', fontWeight: '800', color: '#0f172a' }
              }, item.item),
                  /*#__PURE__*/React.createElement("div", {
                style: { display: 'flex', flexWrap: 'wrap', gap: '8px', fontSize: '11.5px', color: '#64748b' }
              },
                    /*#__PURE__*/React.createElement("span", null, `ผู้บันทึก: ${item.employee || item.createdBy || 'เจ้าหน้าที่'}`),
                item.customer && /*#__PURE__*/React.createElement("span", null, `· ลูกค้า: ${item.customer}`),
                    /*#__PURE__*/React.createElement("span", null, `· วิธีชำระ: ${item.method === 'cash' ? 'เงินสด' : (item.method === 'transfer' ? 'โอนเงิน' : (item.method === 'qr' ? 'QR Code' : (item.method === 'split' ? 'แบ่งจ่าย' : item.method)))}`),
                item.note && /*#__PURE__*/React.createElement("span", null, `· หมายเหตุ: ${item.note}`)
              )
              );
            })
          )
        ),

          /* Footer */
          /*#__PURE__*/React.createElement("div", {
          style: {
            padding: '14px 20px',
            borderTop: '1px solid #f1f5f9',
            background: '#f8fafc',
            display: 'flex',
            justifyContent: 'space-between',
            alignItems: 'center',
            gap: '10px'
          }
        },
            /* Dismiss Warning Button */
            /*#__PURE__*/React.createElement("button", {
          type: "button",
          onClick: () => {
            setDismissedDuplicateKeys(prev => {
              const next = new Set(prev);
              next.add(currentDupKey);
              return next;
            });
            setDuplicateModalGroup(null);
          },
          style: {
            background: '#ecfdf5',
            color: '#059669',
            border: '1px solid #a7f3d0',
            borderRadius: '10px',
            padding: '8px 14px',
            fontSize: '12px',
            fontWeight: '700',
            cursor: 'pointer',
            display: 'inline-flex',
            alignItems: 'center',
            gap: '6px'
          }
        },
              /*#__PURE__*/React.createElement("i", { className: "bi bi-check2-circle" }),
          "ไม่ใช่รายการซ้ำ (เป็นรายการจริง)"
        ),

            /* Close Button */
            /*#__PURE__*/React.createElement("button", {
          type: "button",
          onClick: () => setDuplicateModalGroup(null),
          style: {
            background: '#0f172a',
            color: '#fff',
            border: 'none',
            borderRadius: '10px',
            padding: '8px 18px',
            fontSize: '13px',
            fontWeight: '700',
            cursor: 'pointer'
          }
        }, "ปิด")
        )
        )
        );
      })(),

      /* ── 2-Step Cash Deposit Confirmation + Keypad Modal (Cloned from Image 3 Checkout UI) ── */
      showDepositModal && typeof ReactDOM !== 'undefined' && ReactDOM.createPortal((() => {
        const DEP_FONT = "'Noto Sans Thai', 'Inter', sans-serif";
        const depAmtNum = Math.max(0, parseFloat(depositModalAmt) || 0);
        const depFeeNum = Math.max(0, parseFloat(depositFeeInput) || 0);
        const netTransferAfterFee = Math.round((depAmtNum - depFeeNum) * 100) / 100;
        const remainDrawerCash = Math.round((systemEstimatedCash - depAmtNum) * 100) / 100;
        const fmtMoney2Dep = n => Number(n || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        const curKeypadStr = depositKeypadTarget === 'amount' ? String(depositModalAmt || '') : String(depositFeeInput || '');
        const setCurKeypadStr = (fn) => {
          if (depositKeypadTarget === 'amount') {
            setDepositModalAmt(prev => fn(String(prev || '')));
          } else {
            setDepositFeeInput(prev => fn(String(prev || '')));
          }
        };
        const appendDepKey = ch => {
          setCurKeypadStr(s => {
            if (ch === '.' && s.includes('.')) return s;
            if (s === '0' && ch !== '.') return ch;
            return s + ch;
          });
        };
        const backspaceDepKey = () => {
          setCurKeypadStr(s => (s.length <= 1 ? '0' : s.slice(0, -1)));
        };
        const clearDepKey = () => {
          setCurKeypadStr(() => '0');
        };
        const renderDepositModePills = () => React.createElement("div", {
          style: { display: 'grid', gridTemplateColumns: 'repeat(3, minmax(0, 1fr))', gap: '8px' }
        }, [
          {
            id: 'no_fee',
            label: 'ไม่มีค่าบริการ',
            icon: 'bi-check-circle',
            active: depositKeypadTarget === 'fee' && depFeeNum === 0,
            onClick: () => { setDepositKeypadTarget('fee'); setDepositFeeInput('0'); }
          },
          {
            id: 'with_fee',
            label: 'ค่าบริการ (หักโอน)',
            icon: 'bi-cash-stack',
            active: depositKeypadTarget === 'fee' && depFeeNum > 0,
            onClick: () => { setDepositKeypadTarget('fee'); setShowDepositKeypad(true); }
          },
          {
            id: 'edit_amt',
            label: 'แก้ยอดขึ้นเงิน',
            icon: 'bi-arrow-left-right',
            active: depositKeypadTarget === 'amount',
            onClick: () => { setDepositKeypadTarget('amount'); setShowDepositKeypad(true); }
          }
        ].map(m => React.createElement("button", {
          key: m.id,
          type: "button",
          onClick: m.onClick,
          style: {
            padding: '10px 6px',
            borderRadius: '14px',
            border: m.active ? '1.5px solid #0f172a' : '1px solid #cbd5e1',
            background: m.active ? '#0f172a' : '#ffffff',
            color: m.active ? '#ffffff' : '#0f172a',
            fontSize: '12.5px',
            fontWeight: '700',
            fontFamily: DEP_FONT,
            cursor: 'pointer',
            display: 'flex',
            alignItems: 'center',
            justifyContent: 'center',
            gap: '5px',
            transition: 'all .15s',
            whiteSpace: 'nowrap'
          }
        }, React.createElement("i", { className: `bi ${m.icon}`, style: { fontSize: '13.5px' } }), m.label)));

        return React.createElement("div", {
          style: {
            position: 'fixed',
            inset: 0,
            zIndex: 999999,
            background: 'rgba(15, 23, 42, 0.56)',
            backdropFilter: 'blur(4px)',
            WebkitBackdropFilter: 'blur(4px)',
            display: 'flex',
            alignItems: 'center',
            justifyContent: 'center',
            padding: '16px'
          },
          onClick: () => setShowDepositModal(false)
        }, React.createElement("div", {
          style: {
            width: '100%',
            maxWidth: '460px',
            background: '#ffffff',
            borderRadius: '24px',
            boxShadow: '0 25px 50px -12px rgba(0,0,0,0.3)',
            padding: '22px',
            fontFamily: DEP_FONT,
            color: '#0f172a',
            display: 'flex',
            flexDirection: 'column',
            gap: '14px',
            maxHeight: '94vh',
            overflowY: 'auto'
          },
          onClick: e => e.stopPropagation()
        },
          depositModalStep === 'confirm'
            ? React.createElement(React.Fragment, null,
                React.createElement("div", {
                  style: { display: 'flex', alignItems: 'center', justifyContent: 'space-between', gap: '12px', paddingBottom: '12px', borderBottom: '1px solid #f1f5f9' }
                },
                  React.createElement("div", { style: { minWidth: 0 } },
                    React.createElement("div", { style: { fontSize: '16.5px', fontWeight: '800', color: '#0f172a', lineHeight: '1.25' } }, "ยืนยันทำรายการขึ้นเงินสดเป็นเงินโอน"),
                    React.createElement("div", { style: { fontSize: '12.5px', color: '#64748b', marginTop: '3px' } },
                      `${curBranchLabel} · ${formatCashDate(targetDateStr)}`
                    )
                  ),
                  React.createElement("div", { style: { textAlign: 'right', flexShrink: 0 } },
                    React.createElement("div", { style: { fontSize: '11px', fontWeight: '600', color: '#94a3b8' } }, "ยอดขึ้นเงินโอน"),
                    React.createElement("div", { style: { fontSize: '22px', fontWeight: '800', color: '#0284c7', lineHeight: '1.15' } }, `฿${fmtMoney2Dep(depAmtNum)}`)
                  )
                ),
                React.createElement("div", { style: { background: '#f8fafc', border: '1px solid #e2e8f0', borderRadius: '14px', padding: '12px 14px', display: 'flex', flexDirection: 'column', gap: '8px', fontSize: '12.5px' } },
                  React.createElement("div", { style: { display: 'flex', justifyContent: 'space-between' } },
                    React.createElement("span", { style: { color: '#64748b' } }, "เงินสดในลิ้นชักปัจจุบัน (ระบบ):"),
                    React.createElement("span", { style: { fontWeight: '800', color: '#0f172a', fontFamily: 'monospace' } }, `฿${fmtMoney2Dep(systemEstimatedCash)}`)
                  ),
                  React.createElement("div", { style: { display: 'flex', justifyContent: 'space-between' } },
                    React.createElement("span", { style: { color: '#64748b' } }, "ยอดที่จะนำขึ้นเงินโอน:"),
                    React.createElement("span", { style: { fontWeight: '800', color: '#0284c7', fontFamily: 'monospace' } }, `฿${fmtMoney2Dep(depAmtNum)}`)
                  ),
                  React.createElement("div", { style: { display: 'flex', justifyContent: 'space-between', paddingTop: '6px', borderTop: '1px dashed #cbd5e1' } },
                    React.createElement("span", { style: { color: '#334155', fontWeight: '700' } }, "คงเหลือในลิ้นชัก (ก่อนค่าบริการ):"),
                    React.createElement("span", { style: { fontWeight: '800', color: systemEstimatedCash - depAmtNum >= 0 ? '#059669' : '#dc2626', fontFamily: 'monospace' } }, `฿${fmtMoney2Dep(systemEstimatedCash - depAmtNum)}`)
                  )
                ),
                React.createElement("div", null,
                  React.createElement("div", { style: { fontSize: '12px', fontWeight: '700', color: '#334155', marginBottom: '5px' } }, "ปรับยอดขึ้นเงิน / หมายเหตุ:"),
                  React.createElement("input", {
                    type: "number",
                    value: depositModalAmt,
                    onChange: e => setDepositModalAmt(e.target.value),
                    style: { width: '100%', boxSizing: 'border-box', padding: '9px 12px', borderRadius: '11px', border: '1.5px solid #38bdf8', fontSize: '17px', fontWeight: '800', color: '#0369a1', fontFamily: 'monospace', marginBottom: '8px', outline: 'none' }
                  }),
                  React.createElement("input", {
                    type: "text",
                    value: depositModalNote,
                    onChange: e => setDepositModalNote(e.target.value),
                    placeholder: "หมายเหตุ (เช่น ฝากเคาน์เตอร์ 7-11, ตู้ CDM กสิกรไทย...)",
                    style: { width: '100%', boxSizing: 'border-box', padding: '8px 12px', borderRadius: '10px', border: '1px solid #cbd5e1', fontSize: '12.5px', color: '#0f172a', outline: 'none' }
                  })
                ),
                React.createElement("div", { style: { background: '#eff6ff', border: '1px solid #bfdbfe', borderRadius: '12px', padding: '9px 12px', fontSize: '11.5px', color: '#1e40af', fontWeight: '600' } },
                  "กด \"ยืนยัน\" เพื่อเข้าสู่หน้าต่างระบุค่าบริการฝาก/ขึ้นเงิน (รายการจะบันทึกสมบูรณ์เมื่อกดปุ่ม \"เรียบร้อย\" เท่านั้น)"
                ),
                React.createElement("div", { style: { display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '10px' } },
                  React.createElement("button", {
                    type: "button",
                    onClick: () => setShowDepositModal(false),
                    style: { padding: '11px', borderRadius: '12px', border: '1px solid #cbd5e1', background: '#ffffff', color: '#0f172a', fontSize: '14px', fontWeight: '700', cursor: 'pointer', fontFamily: DEP_FONT }
                  }, "ยกเลิก"),
                  React.createElement("button", {
                    type: "button",
                    onClick: () => {
                      if (depAmtNum <= 0) {
                        if (typeof alert === 'function') alert('ยอดไม่ถูกต้อง', 'กรุณาระบุยอดขึ้นเงินสดมากกว่า 0 บาท');
                        return;
                      }
                      setDepositModalStep('keypad');
                    },
                    style: { padding: '11px', borderRadius: '12px', border: 'none', background: '#0284c7', color: '#ffffff', fontSize: '14px', fontWeight: '800', cursor: 'pointer', fontFamily: DEP_FONT, display: 'inline-flex', alignItems: 'center', justifyContent: 'center', gap: '6px' }
                  }, "ยืนยัน", React.createElement("i", { className: "bi bi-arrow-right" }))
                )
              )
            : React.createElement(React.Fragment, null,
                /* Top Header matching Image 3 */
                React.createElement("div", {
                  style: { display: 'flex', alignItems: 'center', justifyContent: 'space-between', gap: '12px', paddingBottom: '12px', borderBottom: '1px solid #f1f5f9' }
                },
                  React.createElement("div", { style: { minWidth: 0 } },
                    React.createElement("div", { style: { fontSize: '16px', fontWeight: '800', color: '#0f172a', lineHeight: '1.25' } }, "สรุปยอดขึ้นเงินสดก่อนยืนยัน"),
                    React.createElement("div", { style: { fontSize: '13px', color: '#64748b', marginTop: '3px', overflow: 'hidden', textOverflow: 'ellipsis', whiteSpace: 'nowrap' } },
                      isSingleStore ? "ร้าน: " : "สาขา: ",
                      React.createElement("strong", { style: { color: '#0f172a', fontWeight: '700' } }, curBranchLabel),
                      depositModalNote ? ` · ${depositModalNote}` : ''
                    )
                  ),
                  React.createElement("div", { style: { textAlign: 'right', flexShrink: 0 } },
                    React.createElement("div", { style: { fontSize: '11.5px', fontWeight: '600', color: '#94a3b8' } }, "ยอดขึ้นเงินโอน"),
                    React.createElement("div", { style: { fontSize: '22px', fontWeight: '800', color: '#ef4444', lineHeight: '1.15', marginTop: '1px' } }, `฿${fmtMoney2Dep(depAmtNum)}`)
                  )
                ),
                renderDepositModePills(),
                React.createElement("div", null,
                  React.createElement("div", { style: { fontSize: '13px', fontWeight: '700', color: '#0f172a', marginBottom: '6px' } },
                    depositKeypadTarget === 'amount' ? "ระบุยอดเงินสดที่จะขึ้นโอน (บาท):" : "ระบุค่าบริการขึ้นเงินสด (บาท):"
                  ),
                  React.createElement("input", {
                    type: "number",
                    value: curKeypadStr,
                    onChange: e => setCurKeypadStr(() => e.target.value),
                    placeholder: "0",
                    style: { width: '100%', boxSizing: 'border-box', padding: '12px 16px', borderRadius: '14px', border: '2px solid #ef4444', fontSize: '22px', fontWeight: '800', color: '#0f172a', background: '#ffffff', fontFamily: DEP_FONT, outline: 'none' }
                  }),
                  React.createElement("div", { style: { display: 'grid', gridTemplateColumns: 'repeat(4, minmax(0, 1fr))', gap: '8px', marginTop: '10px' } },
                    (depositKeypadTarget === 'amount'
                      ? [
                          { label: 'ทั้งหมด', val: Math.max(0, Math.round(systemEstimatedCash)) },
                          { label: '฿1,000', val: 1000 },
                          { label: '฿2,000', val: 2000 },
                          { label: '฿3,000', val: 3000 }
                        ]
                      : [
                          { label: 'ฟรี (฿0)', val: 0 },
                          { label: '฿15', val: 15 },
                          { label: '฿20', val: 20 },
                          { label: '฿30', val: 30 }
                        ]
                    ).map(pre => React.createElement("button", {
                      key: pre.label,
                      type: "button",
                      onClick: () => setCurKeypadStr(() => String(pre.val)),
                      style: {
                        padding: '8px 4px',
                        borderRadius: '10px',
                        border: Number(curKeypadStr) === Number(pre.val) ? '1.5px solid #0f172a' : 'none',
                        background: '#f1f5f9',
                        color: '#0f172a',
                        fontSize: '13px',
                        fontWeight: '700',
                        cursor: 'pointer',
                        fontFamily: DEP_FONT
                      }
                    }, pre.label))
                  )
                ),
                /* Gray summary box matching Image 3 (Fee deducted from bank transfer per user spec) */
                React.createElement("div", { style: { padding: '12px 14px', borderRadius: '12px', background: '#f1f5f9', display: 'flex', flexDirection: 'column', gap: '4px' } },
                  React.createElement("div", { style: { display: 'flex', alignItems: 'center', justifyContent: 'space-between' } },
                    React.createElement("span", { style: { fontSize: '13.5px', fontWeight: '700', color: '#1e293b' } }, "เข้าบัญชีเงินโอนสุทธิ:"),
                    React.createElement("span", { style: { fontSize: '20px', fontWeight: '800', color: netTransferAfterFee > 0 ? '#059669' : '#dc2626' } }, `฿${fmtMoney2Dep(netTransferAfterFee)}`)
                  ),
                  React.createElement("div", { style: { fontSize: '11px', color: '#64748b', display: 'flex', justifyContent: 'space-between', flexWrap: 'wrap', gap: '4px' } },
                    React.createElement("span", null, `ขึ้นเงิน ฿${fmtMoney2Dep(depAmtNum)}${depFeeNum > 0 ? ` − ค่าบริการ ฿${fmtMoney2Dep(depFeeNum)}` : ''}`),
                    React.createElement("span", { style: { fontWeight: '700', color: remainDrawerCash >= 0 ? '#334155' : '#dc2626' } }, `ลิ้นชักคงเหลือ ฿${fmtMoney2Dep(remainDrawerCash)}`)
                  )
                ),
                /* Keypad Section matching Image 3 */
                React.createElement("div", { style: { background: '#f8fafc', border: '1px solid #e2e8f0', borderRadius: '14px', padding: '10px' } },
                  React.createElement("div", { style: { display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: showDepositKeypad ? '8px' : '0' } },
                    React.createElement("span", { style: { fontSize: '12px', fontWeight: '700', color: '#475569' } },
                      depositKeypadTarget === 'amount' ? "พิมพ์ยอดขึ้นเงินสด (บาท)" : "พิมพ์ค่าบริการขึ้นเงินสด (บาท)"
                    ),
                    React.createElement("button", {
                      type: "button",
                      onClick: () => setShowDepositKeypad(k => !k),
                      style: { padding: '4px 10px', borderRadius: '8px', border: '1px solid #cbd5e1', background: '#ffffff', color: '#334155', fontSize: '11.5px', fontWeight: '700', cursor: 'pointer', fontFamily: DEP_FONT }
                    }, showDepositKeypad ? 'ซ่อนแป้นพิมพ์' : 'แสดงแป้นพิมพ์')
                  ),
                  showDepositKeypad && React.createElement(React.Fragment, null,
                    React.createElement("div", { style: { display: 'grid', gridTemplateColumns: 'repeat(3, minmax(0, 1fr))', gap: '8px', marginBottom: '8px' } },
                      ['1', '2', '3', '4', '5', '6', '7', '8', '9', '.', '0'].map(k =>
                        React.createElement("button", {
                          key: k,
                          type: "button",
                          onClick: () => appendDepKey(k),
                          style: { padding: '10px 6px', borderRadius: '10px', border: '1px solid #e2e8f0', background: '#ffffff', color: '#0f172a', fontSize: '17px', fontWeight: '700', cursor: 'pointer', fontFamily: DEP_FONT }
                        }, k)
                      ),
                      React.createElement("button", {
                        type: "button",
                        onClick: backspaceDepKey,
                        style: { padding: '10px 6px', borderRadius: '10px', border: '1px solid #fecaca', background: '#fef2f2', color: '#dc2626', fontSize: '14px', fontWeight: '700', cursor: 'pointer', fontFamily: DEP_FONT, display: 'inline-flex', alignItems: 'center', justifyContent: 'center', gap: '5px' }
                      }, React.createElement("i", { className: "bi bi-backspace" }), "ลบ")
                    ),
                    React.createElement("div", { style: { display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '8px' } },
                      React.createElement("button", {
                        type: "button",
                        onClick: clearDepKey,
                        style: { padding: '9px', borderRadius: '10px', border: '1px solid #cbd5e1', background: '#ffffff', color: '#0f172a', fontSize: '13.5px', fontWeight: '700', cursor: 'pointer', fontFamily: DEP_FONT }
                      }, "ล้างค่า (C)"),
                      React.createElement("button", {
                        type: "button",
                        onClick: () => setShowDepositKeypad(false),
                        style: { padding: '9px', borderRadius: '10px', border: 'none', background: '#0f172a', color: '#ffffff', fontSize: '13.5px', fontWeight: '700', cursor: 'pointer', fontFamily: DEP_FONT }
                      }, "✓ เสร็จสิ้น")
                    )
                  )
                ),
                React.createElement("div", { style: { display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '10px', marginTop: '2px' } },
                  React.createElement("button", {
                    type: "button",
                    onClick: () => setShowDepositModal(false),
                    style: { padding: '11px', borderRadius: '12px', border: '1px solid #cbd5e1', background: '#ffffff', color: '#0f172a', fontSize: '14.5px', fontWeight: '700', cursor: 'pointer', fontFamily: DEP_FONT }
                  }, "ยกเลิก"),
                  React.createElement("button", {
                    type: "button",
                    disabled: isSavingDeposit,
                    onClick: handleCommitCashDeposit,
                    style: { padding: '11px', borderRadius: '12px', border: 'none', background: '#10b981', color: '#ffffff', fontSize: '14.5px', fontWeight: '800', cursor: 'pointer', fontFamily: DEP_FONT, display: 'inline-flex', alignItems: 'center', justifyContent: 'center', gap: '6px' }
                  }, React.createElement("i", { className: "bi bi-check-square-fill" }), "เรียบร้อย")
                )
              )
        ));
      })(), document.body),

      /* ── Cash Over 3,000 / End-of-Month Dual Reminder Popup ("รับทราบ" | "ทำรายการขึ้นเงินเลย") ── */
      cashReminderPopup && !showDepositModal && typeof ReactDOM !== 'undefined' && ReactDOM.createPortal((() => {
        const REM_FONT = "'Noto Sans Thai', 'Inter', sans-serif";
        const isOver = cashReminderPopup.reason === 'over3000' || cashReminderPopup.reason === 'both';
        const isEom = cashReminderPopup.reason === 'eom' || cashReminderPopup.reason === 'both';
        const titleTxt = isOver && isEom
          ? 'แจ้งเตือนปิดสิ้นเดือน & เงินสดเกิน ฿3,000'
          : (isEom ? 'แจ้งเตือนปิดสิ้นเดือน: ยังไม่ได้ขึ้นเงินสด' : 'แจ้งเตือน: ยอดเงินสดเกิน ฿3,000');

        return React.createElement("div", {
          role: "dialog",
          "aria-modal": "true",
          "aria-label": titleTxt,
          style: {
            position: 'fixed',
            inset: 0,
            zIndex: 999998,
            background: 'rgba(15, 23, 42, 0.58)',
            backdropFilter: 'blur(4px)',
            WebkitBackdropFilter: 'blur(4px)',
            display: 'flex',
            alignItems: 'center',
            justifyContent: 'center',
            padding: '16px'
          },
          onClick: () => setCashReminderPopup(null)
        }, React.createElement("div", {
          style: {
            width: '100%',
            maxWidth: '430px',
            background: '#ffffff',
            borderRadius: '22px',
            boxShadow: '0 25px 50px -12px rgba(0,0,0,0.32)',
            border: isOver ? '2px solid #ef4444' : '2px solid #f59e0b',
            padding: '22px',
            fontFamily: REM_FONT,
            color: '#0f172a',
            display: 'flex',
            flexDirection: 'column',
            gap: '14px'
          },
          onClick: e => e.stopPropagation()
        },
          React.createElement("div", { style: { display: 'flex', alignItems: 'center', gap: '12px' } },
            React.createElement("div", {
              style: {
                width: '46px',
                height: '46px',
                borderRadius: '14px',
                background: isOver ? '#fee2e2' : '#fef3c7',
                color: isOver ? '#dc2626' : '#d97706',
                display: 'flex',
                alignItems: 'center',
                justifyContent: 'center',
                fontSize: '22px',
                flexShrink: 0
              }
            }, React.createElement("i", { className: isOver ? "bi bi-exclamation-triangle-fill" : "bi bi-calendar-check-fill" })),
            React.createElement("div", { style: { minWidth: 0 } },
              React.createElement("div", { style: { fontSize: '16px', fontWeight: '800', color: isOver ? '#991b1b' : '#92400e', lineHeight: '1.25' } }, titleTxt),
              React.createElement("div", { style: { fontSize: '12.5px', color: '#64748b', marginTop: '2px' } },
                `${cashReminderPopup.branchLabel || curBranchLabel} · ${formatCashDate(cashReminderPopup.date || targetDateStr)}`
              )
            )
          ),
          React.createElement("div", {
            style: {
              background: isOver ? '#fef2f2' : '#fffbeb',
              border: `1.5px solid ${isOver ? '#fecaca' : '#fde68a'}`,
              borderRadius: '14px',
              padding: '12px 14px',
              display: 'flex',
              alignItems: 'center',
              justifyContent: 'space-between',
              gap: '10px'
            }
          },
            React.createElement("span", { style: { fontSize: '13px', fontWeight: '700', color: '#334155' } }, "ยอดเงินสดคงเหลือในลิ้นชัก:"),
            React.createElement("span", { style: { fontSize: '22px', fontWeight: '900', color: isOver ? '#dc2626' : '#d97706', fontFamily: 'monospace' } },
              `฿${Math.round(Number(cashReminderPopup.amount || 0)).toLocaleString()}`
            )
          ),
          React.createElement("div", { style: { fontSize: '12.5px', color: '#475569', lineHeight: '1.5' } },
            isEom
              ? 'วันนี้เป็นวันสิ้นเดือนและยังไม่ได้ทำรายการขึ้นเงินสดเป็นเงินโอน แนะนำให้นำเงินสดขึ้นบัญชีโอนปิดเดือน (หากยังไม่ขึ้นเงิน ระบบจะยกยอดไปเดือนถัดไปให้อัตโนมัติ โดยยอดรายได้-กำไรประจำเดือนยังคงเดิม)'
              : 'ยอดเงินสดในลิ้นชักสะสมเกิน ฿3,000 และยังไม่ได้ทำรายการ "ขึ้นเงินสดเป็นเงินโอน" ในวันนี้ แนะนำให้นำเงินสดขึ้นโอนเข้าบัญชีร้านทันทีเพื่อความปลอดภัยและยอดตรงกับบัญชี'
          ),
          React.createElement("div", { style: { display: 'grid', gridTemplateColumns: '1fr 1.35fr', gap: '10px', marginTop: '2px' } },
            React.createElement("button", {
              type: "button",
              onClick: () => setCashReminderPopup(null),
              style: {
                padding: '11px',
                borderRadius: '12px',
                border: '1.5px solid #cbd5e1',
                background: '#ffffff',
                color: '#334155',
                fontSize: '14px',
                fontWeight: '700',
                cursor: 'pointer',
                fontFamily: REM_FONT
              }
            }, "รับทราบ"),
            React.createElement("button", {
              type: "button",
              onClick: () => {
                const remDate = cashReminderPopup.date || targetDateStr;
                const remAmt = Math.round(Number(cashReminderPopup.amount || 0));
                setCashReminderPopup(null);
                if (remDate && remDate !== targetDateStr) {
                  setSelectedCashDate(remDate);
                  setListDateFilter(remDate);
                }
                setDepositCashInput(String(remAmt));
                handleOpenDepositModal(remAmt);
              },
              style: {
                padding: '11px',
                borderRadius: '12px',
                border: 'none',
                background: isOver ? '#dc2626' : '#0284c7',
                color: '#ffffff',
                fontSize: '14px',
                fontWeight: '800',
                cursor: 'pointer',
                fontFamily: REM_FONT,
                display: 'inline-flex',
                alignItems: 'center',
                justifyContent: 'center',
                gap: '6px',
                boxShadow: '0 4px 12px rgba(2, 132, 199, 0.25)'
              }
            }, React.createElement("i", { className: "bi bi-arrow-up-right-circle-fill" }), "ทำรายการขึ้นเงินเลย")
          )
        ));
      })(), document.body)
    );
  }

  /* ---------- CAFE DATE RANGE PICKER (window.openRentalDatePicker compat) ---------- */
  if (typeof window !== 'undefined' && typeof window.openRentalDatePicker !== 'function') {
    (function () {
      if (typeof document !== 'undefined' && !document.getElementById('rdp-style')) {
        var s = document.createElement('style');
        s.id = 'rdp-style';
        s.textContent = [
          '.rdp-card{background:#fff;border-radius:24px;padding:22px 18px;max-width:380px;width:100%;box-shadow:0 24px 64px rgba(0,0,0,.28);max-height:92vh;overflow-y:auto}',
          '.rdp-mode-btn{padding:9px 4px;border-radius:10px;border:1.5px solid #e2e8f0;background:#f8fafc;cursor:pointer;font-size:.82rem;font-weight:700;color:#64748b;font-family:Prompt,sans-serif;transition:all .18s;display:flex;align-items:center;justify-content:center;gap:5px}',
          '.rdp-mode-btn:hover{border-color:#94a3b8;color:#1e293b}',
          '.rdp-mode-active{background:#0f172a!important;border-color:#0f172a!important;color:#fff!important}',
          '.rdp-sel-bar{background:#0f172a;color:#fff;border-radius:12px;padding:12px 16px;margin-bottom:16px;text-align:center;font-size:.95rem;font-weight:700;min-height:44px;display:flex;align-items:center;justify-content:center}',
          '.rdp-nav{display:flex;align-items:center;justify-content:space-between;margin-bottom:10px}',
          '.rdp-nav button{background:none;border:none;font-size:1.4rem;cursor:pointer;padding:4px 12px;border-radius:8px;color:#374151;transition:background .2s;font-family:Prompt,sans-serif}',
          '.rdp-nav button:hover{background:#f0f0f0}',
          '.rdp-month{font-size:1.05rem;font-weight:800;color:#0f172a}',
          '.rdp-wdays{display:grid;grid-template-columns:repeat(7,1fr);text-align:center;margin-bottom:4px}',
          '.rdp-wdays span{font-size:.72rem;font-weight:700;color:#999;padding:4px}',
          '.rdp-wdays .rdpw-sun{color:#ef4444}.rdp-wdays .rdpw-sat{color:#3b82f6}',
          '.rdp-grid{display:grid;grid-template-columns:repeat(7,1fr)}',
          '.rdd{aspect-ratio:1;display:flex;flex-direction:column;align-items:center;justify-content:center;border-radius:10px;cursor:pointer;font-size:.86rem;font-weight:600;transition:all .12s;border:2px solid transparent;position:relative}',
          '.rdd.rdd-empty{cursor:default;pointer-events:none}',
          '.rdd.rdd-past:not(.rdd-range-start):not(.rdd-range-end):not(.rdd-in-range){color:#64748b}',
          '.rdd.rdd-sun:not(.rdd-range-start):not(.rdd-range-end){color:#ef4444}',
          '.rdd.rdd-sat:not(.rdd-range-start):not(.rdd-range-end){color:#3b82f6}',
          '.rdd:not(.rdd-empty):not(.rdd-range-start):not(.rdd-range-end):not(.rdd-in-range):hover{background:#f1f5f9;border-color:#0f172a}',
          '.rdd.rdd-today::after{content:"•";position:absolute;bottom:1px;font-size:.55rem;color:#e94560}',
          '.rdd.rdd-range-start,.rdd.rdd-range-end{background:#0f172a!important;color:#fff!important;border-color:#0f172a!important}',
          '.rdd.rdd-range-start::after,.rdd.rdd-range-end::after{color:#fff}',
          '.rdd.rdd-range-start{border-radius:10px 0 0 10px}',
          '.rdd.rdd-range-end{border-radius:0 10px 10px 0}',
          '.rdd.rdd-range-start.rdd-range-end{border-radius:10px!important}',
          '.rdd.rdd-in-range{background:#e2e8f0;color:#0f172a;border-radius:0;border-color:transparent}',
          '.rdp-actions{display:flex;gap:10px;margin-top:16px}',
          '.rdp-btn-clr{flex:1;padding:11px;border:2px solid #e2e8f0;background:none;border-radius:12px;cursor:pointer;font-size:.88rem;font-weight:600;color:#64748b;font-family:Prompt,sans-serif;transition:all .2s}',
          '.rdp-btn-clr:hover{border-color:#94a3b8;color:#1e293b}',
          '.rdp-btn-ok{flex:2;padding:11px;background:#0f172a;border:none;border-radius:12px;cursor:pointer;font-size:.9rem;font-weight:700;color:#fff;font-family:Prompt,sans-serif;transition:background .2s}',
          '.rdp-btn-ok:hover{background:#1e293b}'
        ].join('');
        document.head.appendChild(s);
      }
      var TH_M_FULL = ['มกราคม','กุมภาพันธ์','มีนาคม','เมษายน','พฤษภาคม','มิถุนายน','กรกฎาคม','สิงหาคม','กันยายน','ตุลาคม','พฤศจิกายน','ธันวาคม'];
      var st = { mode:'daily', startISO:null, endISO:null, picking:'start', viewY:0, viewM:0, onConfirm:null, onClear:null };

      function _rdpDaysBetween(a, b) {
        if (!a || !b) return 0;
        var da = new Date(a + 'T00:00:00'), db = new Date(b + 'T00:00:00');
        return Math.floor((db - da) / 86400000) + 1;
      }
      function _rdpFmtShort(iso) {
        if (!iso) return '';
        var p = String(iso).split('-').map(Number);
        if (p.length !== 3) return iso;
        var mShort = ['ม.ค.','ก.พ.','มี.ค.','เม.ย.','พ.ค.','มิ.ย.','ก.ค.','ส.ค.','ก.ย.','ต.ค.','พ.ย.','ธ.ค.'];
        return p[2] + ' ' + (mShort[p[1] - 1] || '') + ' ' + String(p[0] + 543).slice(-2);
      }

      window.openRentalDatePicker = function (opts) {
        opts = opts || {};
        st.startISO = opts.anchorStart || null;
        st.endISO = (opts.anchorEnd && opts.anchorEnd !== opts.anchorStart) ? opts.anchorEnd : (opts.anchorEnd || null);
        st.picking = 'start';
        st.mode = (opts.mode === 'single') ? 'single' : 'daily';
        st.onConfirm = typeof opts.onConfirm === 'function' ? opts.onConfirm : null;
        st.onClear = typeof opts.onClear === 'function' ? opts.onClear : null;
        var d = st.startISO ? new Date(st.startISO + 'T00:00:00') : new Date();
        st.viewY = d.getFullYear();
        st.viewM = d.getMonth() + 1;
        _rdpRender();
      };
      window._rdpNav = function (dir) {
        st.viewM += dir;
        if (st.viewM > 12) { st.viewM = 1; st.viewY++; }
        if (st.viewM < 1)  { st.viewM = 12; st.viewY--; }
        _rdpRender();
      };
      window._rdpDayClick = function (iso) {
        if (st.mode === 'single') {
          st.startISO = iso; st.endISO = iso;
          _rdpRender(); return;
        }
        if (st.picking === 'start' || (st.startISO && st.endISO)) {
          st.startISO = iso; st.endISO = null; st.picking = 'end';
        } else {
          if (iso < st.startISO) {
            st.startISO = iso; st.endISO = null; st.picking = 'end';
          } else {
            st.endISO = iso; st.picking = 'start';
          }
        }
        _rdpRender();
      };
      window._rdpClear = function () {
        st.startISO = null; st.endISO = null; st.picking = 'start';
        if (st.onClear) st.onClear();
        _rdpRender();
      };
      window._rdpConfirm = function () {
        if (!st.startISO) return;
        var endISO = st.endISO || st.startISO;
        if (st.onConfirm) st.onConfirm(st.startISO, endISO, st.mode, 0, {});
        var pop = document.getElementById('rdp-pop');
        if (pop) pop.remove();
      };

      function _rdpRender() {
        var existing = document.getElementById('rdp-pop');
        if (existing) existing.remove();
        var y = st.viewY, m = st.viewM;
        var now = new Date(); now.setHours(0,0,0,0);
        var tISO = now.getFullYear() + '-' + String(now.getMonth()+1).padStart(2,'0') + '-' + String(now.getDate()).padStart(2,'0');
        var firstDow = new Date(y, m-1, 1).getDay();
        var dim = new Date(y, m, 0).getDate();
        var startISO = st.startISO, endISO = st.endISO || st.startISO;

        var infoText;
        if (!startISO) {
          infoText = st.mode === 'daily' ? 'แตะวันเริ่มต้น แล้วแตะวันสิ้นสุด' : 'แตะวันที่ต้องการ';
        } else if (!st.endISO && st.mode === 'daily') {
          infoText = _rdpFmtShort(startISO) + ' · แตะวันสิ้นสุด';
        } else if (st.mode === 'single') {
          infoText = _rdpFmtShort(startISO);
        } else {
          var days = _rdpDaysBetween(startISO, endISO);
          infoText = days === 1
            ? (_rdpFmtShort(startISO) + ' · 1 วัน')
            : (_rdpFmtShort(startISO) + ' → ' + _rdpFmtShort(endISO) + ' · ' + days + ' วัน');
        }

        var cells = '';
        for (var i = 0; i < firstDow; i++) cells += '<div class="rdd rdd-empty"></div>';
        for (var d = 1; d <= dim; d++) {
          var mm = String(m).padStart(2,'0'), dd = String(d).padStart(2,'0');
          var iso = y + '-' + mm + '-' + dd;
          var dayDate = new Date(y, m-1, d); dayDate.setHours(0,0,0,0);
          var dow = dayDate.getDay();
          var cls = 'rdd';
          if (dayDate < now) cls += ' rdd-past';
          if (dow === 0) cls += ' rdd-sun';
          if (dow === 6) cls += ' rdd-sat';
          if (iso === tISO) cls += ' rdd-today';
          if (iso === startISO) cls += ' rdd-range-start';
          if (iso === endISO) cls += ' rdd-range-end';
          if (startISO && endISO && iso > startISO && iso < endISO) cls += ' rdd-in-range';
          cells += '<div class="' + cls + '" onclick="window._rdpDayClick(\'' + iso + '\')">' + d + '</div>';
        }

        var overlay = document.createElement('div');
        overlay.id = 'rdp-pop';
        overlay.style.cssText = 'position:fixed;inset:0;z-index:100020;background:rgba(0,0,0,.55);display:flex;align-items:center;justify-content:center;padding:16px;font-family:Prompt,sans-serif;backdrop-filter:blur(4px)';
        overlay.innerHTML = '<div class="rdp-card">'
          + '<div class="rdp-sel-bar">' + infoText + '</div>'
          + '<div class="rdp-nav"><button type="button" onclick="window._rdpNav(-1)">‹</button>'
          + '<div class="rdp-month">' + TH_M_FULL[m-1] + ' ' + (y+543) + '</div>'
          + '<button type="button" onclick="window._rdpNav(1)">›</button></div>'
          + '<div class="rdp-wdays"><span class="rdpw-sun">อา</span><span>จ</span><span>อ</span><span>พ</span><span>พฤ</span><span>ศ</span><span class="rdpw-sat">ส</span></div>'
          + '<div class="rdp-grid">' + cells + '</div>'
          + '<div class="rdp-actions"><button type="button" class="rdp-btn-clr" onclick="window._rdpClear()">ล้าง</button>'
          + '<button type="button" class="rdp-btn-ok" onclick="window._rdpConfirm()">ยืนยัน</button></div>'
          + '</div>';
        overlay.addEventListener('click', function (e) { if (e.target === overlay) overlay.remove(); });
        document.body.appendChild(overlay);
      }
    })();
  }

  /* ---------- DAILY SUMMARY TREEMAP & CAPTURE ENGINE (TRUST. CAFE & BISTRO) ---------- */
  const TREEMAP_INCOME_SLOTS = [
    { id: 'inc_pos', label: 'ขายหน้าร้าน (POS)', icon: 'pos' },
    { id: 'inc_online', label: 'ออนไลน์รับหน้าร้าน', icon: 'online' },
    { id: 'inc_delivery', label: 'เดลิเวอรี่ / ไรเดอร์', icon: 'delivery' },
    { id: 'inc_drinks', label: 'เครื่องดื่ม & เบเกอรี่', icon: 'coffee' },
    { id: 'inc_goods', label: 'เมล็ดกาแฟ / สินค้า', icon: 'goods' },
    { id: 'inc_catering', label: 'รับจัดเบรก / เหมา', icon: 'catering' },
    { id: 'inc_other', label: 'รายรับอื่นๆ', icon: 'otherIn' }
  ];
  const TREEMAP_EXPENSE_FALLBACKS = [
    'ซื้อวัตถุดิบ (รวม)',
    'ซื้อพาชนะ / บรรจุภัณฑ์ (รวม)',
    'ค่าเช่าสถานที่',
    'เงินเดือนพนักงาน',
    'ค่าน้ำ-ไฟ (รวม)',
    'ค่าคอมมิชชั่นแอพเดลิเวอรี่ (GP)',
    'รายจ่าย-ทั่วไป'
  ];

  const formatBahtComma = n => {
    const num = Number(n) || 0;
    const abs = Math.abs(num);
    const formatted = (abs % 1 !== 0)
      ? abs.toLocaleString('th-TH', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
      : Math.round(abs).toLocaleString('th-TH');
    return (num < 0 ? '-' : '') + formatted + ' บาท';
  };

  const classifyCafeIncomeSlot = (catStr, descStr, sourceType) => {
    const src = String(sourceType || '').toLowerCase();
    const cat = String(catStr || '').toLowerCase();
    const desc = String(descStr || '').toLowerCase();
    const combined = `${cat} ${desc}`;

    if (src === 'online_order' || cat.includes('ออนไลน์') || cat.includes('รับหน้าร้าน')) return 'inc_online';
    if (src === 'delivery_order' || combined.includes('เดลิเวอรี่') || combined.includes('grab') || combined.includes('lineman') || combined.includes('line man') || combined.includes('shopee') || combined.includes('ไรเดอร์')) return 'inc_delivery';
    if (cat.includes('จัดเบรก') || cat.includes('เหมา') || combined.includes('catering')) return 'inc_catering';
    if (cat.includes('เมล็ดกาแฟ') || cat.includes('สินค้าหน้าร้าน')) return 'inc_goods';
    if (cat.includes('เครื่องดื่ม') || cat.includes('เบเกอรี่') || cat.includes('ขนม')) return 'inc_drinks';
    if (src === 'pos_order' || cat.includes('หน้าร้าน') || cat.includes('pos')) return 'inc_pos';
    if (cat.includes('รายรับ-ทั่วไป') || cat.includes('อื่นๆ')) return 'inc_other';
    return 'inc_pos';
  };

  const classifyExpenseIcon = catName => {
    const s = String(catName || '').toLowerCase();
    if (s.includes('วัตถุดิบ') || s.includes('เมล็ด') || s.includes('นม') || s.includes('ไซรัป') || s.includes('ชา') || s.includes('น้ำแข็ง') || s.includes('เบเกอรี่') || s.includes('ท็อปปิ้ง')) return 'ingredients';
    if (s.includes('พาชนะ') || s.includes('บรรจุ') || s.includes('แก้ว') || s.includes('ฝา') || s.includes('หลอด') || s.includes('ถุง') || s.includes('ทิชชู')) return 'packaging';
    if (s.includes('เช่าสถานที่')) return 'rent';
    if (s.includes('เงินเดือน') || s.includes('ค่าจ้าง') || s === 'ot' || s === 'kpi' || s.includes('โบนัส') || s.includes('สวัสดิการ') || s.includes('เบี้ยเลี้ยง') || s.includes('ค่าคอม')) return 'salary';
    if (s.includes('น้ำ') || s.includes('ไฟ') || s.includes('แก๊ส') || s.includes('wifi') || s.includes('อินเทอร์เน็ต') || s.includes('โทรศัพท์')) return 'utility';
    if (s.includes('โปรโมท') || s.includes('ads') || s.includes('โฆษณา') || s.includes('การตลาด') || s.includes('gp') || s.includes('คอมมิชชั่นแอพ')) return 'marketing';
    if (s.includes('ผ่อน') || s.includes('ดอกเบี้ย') || s.includes('ภาษี') || s.includes('ทุน') || s.includes('เงินกู้')) return 'installment';
    if (s.includes('ซ่อม') || s.includes('เครื่องชง') || s.includes('ทำความสะอาด') || s.includes('วัสดุสิ้นเปลือง') || s.includes('วัสดุ')) return 'repair';
    return 'expense';
  };

  const squarifyRects = (items, bounds) => {
    if (!items || !items.length || bounds.w <= 0 || bounds.h <= 0) return [];
    const totalW = items.reduce((s, it) => s + Math.max(0.0001, it._weight || 0), 0);
    const totalArea = bounds.w * bounds.h;
    const scaled = items.map(it => Object.assign({}, it, {
      _area: Math.max(0.0001, it._weight || 0) / totalW * totalArea
    }));
    const result = [];
    const worstRatio = (row, shortSide) => {
      if (!row.length || shortSide <= 0) return Infinity;
      let sumA = 0, minA = Infinity, maxA = 0;
      for (let i = 0; i < row.length; i++) {
        const a = row[i]._area;
        sumA += a;
        if (a < minA) minA = a;
        if (a > maxA) maxA = a;
      }
      const s2 = shortSide * shortSide;
      const sum2 = sumA * sumA;
      return Math.max((s2 * maxA) / sum2, sum2 / (s2 * Math.max(0.0001, minA)));
    };
    const commitRow = (row, rect) => {
      const sumA = row.reduce((s, r) => s + r._area, 0);
      if (rect.w >= rect.h) {
        const rw = rect.h > 0 ? Math.min(rect.w, sumA / rect.h) : rect.w;
        let cy = rect.y;
        row.forEach((it, idx) => {
          const rh = idx === row.length - 1 ? Math.max(0, rect.y + rect.h - cy) : (sumA > 0 ? (it._area / sumA) * rect.h : rect.h / row.length);
          result.push(Object.assign({}, it, { x: rect.x, y: cy, w: rw, h: rh }));
          cy += rh;
        });
        return { x: rect.x + rw, y: rect.y, w: Math.max(0, rect.w - rw), h: rect.h };
      } else {
        const rh = rect.w > 0 ? Math.min(rect.h, sumA / rect.w) : rect.h;
        let cx = rect.x;
        row.forEach((it, idx) => {
          const rw = idx === row.length - 1 ? Math.max(0, rect.x + rect.w - cx) : (sumA > 0 ? (it._area / sumA) * rect.w : rect.w / row.length);
          result.push(Object.assign({}, it, { x: cx, y: rect.y, w: rw, h: rh }));
          cx += rw;
        });
        return { x: rect.x, y: rect.y + rh, w: rect.w, h: Math.max(0, rect.h - rh) };
      }
    };
    let rem = scaled.slice();
    let cur = { x: bounds.x, y: bounds.y, w: bounds.w, h: bounds.h };
    let row = [];
    while (rem.length > 0) {
      const shortSide = Math.max(1, Math.min(cur.w, cur.h));
      const next = rem[0];
      if (row.length === 0 || worstRatio([...row, next], shortSide) <= worstRatio(row, shortSide)) {
        row.push(next);
        rem.shift();
      } else {
        cur = commitRow(row, cur);
        row = [];
      }
    }
    if (row.length > 0) commitRow(row, cur);
    return result;
  };

  const buildDailyTreemapModel = ({
    startDate,
    endDate,
    adjustedTx,
    rawTx,
    rentals,
    rawOrders,
    depositsList,
    dailyCashList,
    allData,
    branches,
    branchId,
    branchLabel,
    recorder
  }) => {
    const deletedDepTs = [];
    const _collectDepTs = arr => {
      if (!Array.isArray(arr)) return;
      arr.forEach(did => {
        const dm = String(did || '').match(/^dep_[^_]+_(\d+)(?:_|$)/);
        if (dm) deletedDepTs.push(Number(dm[1]));
      });
    };
    try { _collectDepTs(JSON.parse(localStorage.getItem('pos_deleted_cash_ids') || '[]')); } catch (_) {}
    try { _collectDepTs(window.__posDeletedCashIdArray || []); } catch (_) {}
    (dailyCashList || []).forEach(r => { if (r && (r.deleted || r.type === 'deleted')) _collectDepTs([r.id]); });
    (depositsList || []).forEach(d => { if (d && (d.deleted || d.type === 'deleted')) _collectDepTs([d.id]); });

    const isOrphanDepTx = t => {
      if (!t || !deletedDepTs.length) return false;
      const m = String(t.id || '').match(/^tx_dep_(?:out|in|fee)_(\d+)/);
      return !!(m && deletedDepTs.some(dts => Math.abs(Number(m[1]) - dts) <= 10));
    };
    const isInternalDepTx = t => {
      if (!t) return false;
      const id = String(t.id || '');
      return Boolean(t.isDeposit || t.isInternalTransfer || t.category === 'ขึ้นเงินโอน' || id.startsWith('tx_dep_out_') || id.startsWith('tx_dep_in_'));
    };

    const rawRangeAll = (rawTx || []).filter(t => t && !isOrphanDepTx(t) && t.date >= startDate && t.date <= endDate);
    const adjRange = (adjustedTx || []).filter(t => t && !t.excludeFromTotals && !t.isAuditLog && !isOrphanDepTx(t) && t.date >= startDate && t.date <= endDate);
    const rawRange = rawRangeAll.filter(t => !t.excludeFromTotals && !t.isAuditLog);

    const cleanItemLabel = (rawTxt, fallbackCust) => {
      let s = String(rawTxt || '').trim();
      s = s.replace(/^(ขายหน้าร้าน|สั่งออนไลน์|เดลิเวอรี่[^)]*)\s*\([^)]*\)\s*[—–-]\s*/i, '');
      s = s.replace(/^สแกนใบเสร็จ:\s*/i, '');
      s = s.replace(/\s*\((ORD|POS|MS-)[^)]*\)\s*$/i, '').trim();
      if (!s && fallbackCust) s = String(fallbackCust).trim();
      return s || 'รายการ';
    };

    const pushTileItem = (bucket, name, amt) => {
      if (!bucket) return;
      if (!bucket.itemsList) bucket.itemsList = [];
      const cleanName = String(name || '').trim() || 'รายการ';
      bucket.itemsList.push({ name: cleanName, amount: Number(amt) || 0 });
    };

    const finalizeTopItems = list => {
      const merged = new Map();
      (list || []).forEach(it => {
        const key = String(it.name || '').trim();
        if (!key) return;
        const prev = merged.get(key) || { name: key, amount: 0, n: 0 };
        prev.amount += Number(it.amount) || 0;
        prev.n += 1;
        merged.set(key, prev);
      });
      return Array.from(merged.values())
        .sort((a, b) => b.amount - a.amount)
        .slice(0, 3)
        .map(x => ({ name: x.n > 1 ? `${x.name} (${x.n}x)` : x.name, amount: Math.round(x.amount * 100) / 100 }));
    };

    // 1. Income & Expense operating aggregation (excluding internal ขึ้นเงินโอน transfers)
    const incAcc = {};
    TREEMAP_INCOME_SLOTS.forEach(s => { incAcc[s.id] = { ...s, amount: 0, count: 0, itemsList: [], group: 'income' }; });
    const expMap = {};
    const addExp = (catName, amt, itemLabel) => {
      const cleanCat = String(catName || '').trim();
      const key = (!cleanCat || cleanCat === 'รายจ่าย-ทั่วไป - ทั้งหมด') ? 'รายจ่าย-ทั่วไป' : cleanCat;
      if (!expMap[key]) expMap[key] = { id: 'exp_' + key, label: key, icon: classifyExpenseIcon(key), amount: 0, count: 0, itemsList: [], group: 'expense' };
      expMap[key].amount += amt;
      expMap[key].count += 1;
      if (amt > 0) pushTileItem(expMap[key], itemLabel || key, amt);
    };

    let operatingIn = 0;
    let operatingOut = 0;

    adjRange.forEach(t => {
      if (isInternalDepTx(t)) return;
      const amt = Number(t.amount) || 0;
      const tLabel = cleanItemLabel(t.item, t.customer || t.customerName);
      if (t.dir === 'in') {
        operatingIn += amt;
        const slotId = classifyCafeIncomeSlot(t.category, (t.item || '') + ' ' + (t.note || ''), t.sourceType);
        const slotBucket = incAcc[slotId] || incAcc.inc_other;
        slotBucket.amount += amt;
        slotBucket.count += 1;
        pushTileItem(slotBucket, tLabel, amt);
      } else if (t.dir === 'out') {
        operatingOut += amt;
        addExp(t.category, amt, tLabel);
      }
    });

    const incList = Object.values(incAcc).map(x => Object.assign({}, x, {
      amount: Math.round(x.amount * 100) / 100,
      topItems: finalizeTopItems(x.itemsList)
    }));
    const incRoundedSum = incList.reduce((s, x) => s + x.amount, 0);
    if (Math.abs(operatingIn - incRoundedSum) > 0.001 && incList.length > 0) {
      const topInc = incList.slice().sort((a, b) => b.amount - a.amount)[0];
      topInc.amount = Math.max(0, Math.round((topInc.amount + (operatingIn - incRoundedSum)) * 100) / 100);
    }
    const incomeTiles = incList.sort((a, b) => b.amount - a.amount);

    // 2. Exact 7 Expense Tiles + top 3 notable items
    const activeExp = Object.values(expMap)
      .map(x => Object.assign({}, x, {
        amount: Math.round(x.amount * 100) / 100,
        topItems: finalizeTopItems(x.itemsList)
      }))
      .sort((a, b) => b.amount - a.amount);
    let expenseTiles = [];
    if (activeExp.length <= 7) {
      expenseTiles = activeExp.slice();
      for (let i = 0; i < TREEMAP_EXPENSE_FALLBACKS.length && expenseTiles.length < 7; i++) {
        const fbName = TREEMAP_EXPENSE_FALLBACKS[i];
        if (!expenseTiles.some(x => x.label === fbName)) {
          expenseTiles.push({
            id: 'exp_idle_' + i,
            label: fbName,
            icon: classifyExpenseIcon(fbName),
            amount: 0,
            count: 0,
            topItems: [],
            group: 'expense'
          });
        }
      }
    } else {
      const top6 = activeExp.slice(0, 6);
      const rest = activeExp.slice(6);
      const restAmt = Math.round(rest.reduce((s, x) => s + x.amount, 0) * 100) / 100;
      const restCnt = rest.reduce((s, x) => s + x.count, 0);
      const restAllItems = rest.flatMap(r => r.itemsList || []);
      const hasOtherAlready = top6.some(x => x.label === 'รายจ่าย-ทั่วไป' || x.label === 'รายจ่ายอื่นๆ');
      expenseTiles = [
        ...top6,
        {
          id: 'exp_rest_other',
          label: hasOtherAlready ? 'รายจ่ายย่อยอื่นๆ' : 'รายจ่ายอื่นๆ',
          icon: 'expense',
          amount: restAmt,
          count: restCnt,
          topItems: finalizeTopItems(restAllItems),
          group: 'expense'
        }
      ];
    }
    expenseTiles.sort((a, b) => b.amount - a.amount);

    // 3. 3 Dark-Gray KPI Tiles
    const daysCount = Math.max(1, ceDaysBetween(startDate, endDate));
    const operatingNet = operatingIn - operatingOut;
    const avgRevenuePerDay = operatingIn / daysCount;
    const avgNetPerDay = operatingNet / daysCount;
    const marginPct = operatingIn > 0 ? Math.round((operatingNet / operatingIn) * 100) : 0;

    const kpiTiles = [
      { id: 'kpi_avg_in', label: 'รายได้เฉลี่ย', sublabel: 'ต่อวัน (' + daysCount + ' วัน)', icon: 'avgRev', amount: avgRevenuePerDay, group: 'kpi' },
      { id: 'kpi_avg_net', label: 'กำไรเฉลี่ย', sublabel: 'ต่อวัน (' + daysCount + ' วัน)', icon: 'avgProfit', amount: avgNetPerDay, group: 'kpi' },
      { id: 'kpi_net', label: 'กำไรรวม', sublabel: operatingIn > 0 ? ('มาร์จิ้น ' + marginPct + '%') : 'กำไรสุทธิรวม', icon: 'totalProfit', amount: operatingNet, group: 'kpi' }
    ];

    // 4. Cash vs Transfer split & Cash Deposits
    let txInAmt = 0;
    let txInCash = 0;
    const txDepByDate = {};
    rawRange.forEach(t => {
      if (isInternalDepTx(t)) {
        const depAmt = Number(t.amount) || 0;
        if (depAmt > 0 && t.date) {
          txDepByDate[t.date] = Math.max(txDepByDate[t.date] || 0, depAmt);
        }
        return;
      }
      if (t.dir === 'in') {
        const a = Number(t.amount) || 0;
        txInAmt += a;
        if (t.method === 'cash' || ((t.splitCash || 0) > 0 && !((t.splitTransfer || 0) > 0))) {
          txInCash += (t.splitCash || a);
        } else if (t.method === 'split' || ((t.splitCash || 0) > 0 && (t.splitTransfer || 0) > 0)) {
          txInCash += (t.splitCash || 0);
        }
      }
    });
    const txInTransfer = Math.max(0, txInAmt - txInCash);

    const _treemapDepNetVal = d => {
      if (!d) return 0;
      if (d.netTransferAmount != null) return Math.max(0, Number(d.netTransferAmount) || 0);
      return Math.max(0, (Number(d.amount) || 0) - (Number(d.feeAmount) || 0));
    };

    const depListByDate = {};
    (depositsList || []).forEach(d => {
      if (!d || d.deleted || d.type === 'deleted' || !d.date || d.date < startDate || d.date > endDate) return;
      const matchesBranch = branchId === 'all' ||
        d.branchId === branchId ||
        d.branchName === branchLabel ||
        (d.id && d.id.includes('_' + branchId));
      if (!matchesBranch) return;
      depListByDate[d.date] = (depListByDate[d.date] || 0) + _treemapDepNetVal(d);
    });
    const allDepDates = new Set([...Object.keys(depListByDate), ...Object.keys(txDepByDate)]);
    let depositTotal = 0;
    allDepDates.forEach(dt => {
      depositTotal += Math.max(depListByDate[dt] || 0, txDepByDate[dt] || 0);
    });

    // 4B. Unpaid Pending Customer Orders in Range (excluded from paid operatingIn)
    let unpaidPendingTotal = 0;
    let unpaidPendingCount = 0;
    rawRangeAll.forEach(t => {
      if (t.isUnpaidPending && !t.isCancelledOrder) {
        unpaidPendingTotal += (Number(t.amount) || 0);
        unpaidPendingCount += 1;
      }
    });
    unpaidPendingTotal = Math.round(unpaidPendingTotal * 100) / 100;

    // 4C. Remaining Cash in Drawer at End of Period synced with Transactions & dailyCashList
    const isSingleStore = !Array.isArray(branches) || branches.length <= 1;
    const branchIdsToCalc = branchId === 'all'
      ? ((Array.isArray(branches) && branches.length) ? branches.map(b => b.id) : (allData ? Object.keys(allData) : ['trust']))
      : [branchId];
    let remainingCash = 0;
    branchIdsToCalc.forEach(bid => {
      const bObj = (Array.isArray(branches) && branches.find(b => b.id === bid)) || null;
      const bLabel = bObj ? (bObj.shortName || bObj.name || bid) : (branchLabel || 'TRUST.');
      const bTxSource = (allData && allData[bid] && Array.isArray(allData[bid].tx))
        ? allData[bid].tx
        : (bid === branchId ? (rawTx || []) : []);
      const bTxClean = bTxSource.filter(t => !t.excludeFromTotals && !t.isAuditLog && !isOrphanDepTx(t));

      const priorRecords = (dailyCashList || [])
        .filter(r => r && !r.deleted && r.type !== 'deleted' && r.date && r.date < startDate && (r.branchId === bid || r.branchName === bLabel || (r.id && r.id.includes('_' + bid))))
        .sort((a, b) => (b.date || '').localeCompare(a.date || ''));
      const baseRec = priorRecords[0] || null;
      const baseCash = baseRec ? Number(baseRec.actualCash || 0) : 0;
      const prevDate = baseRec ? baseRec.date : '';

      const bWindowTx = bTxClean.filter(t => t.date && t.date <= endDate && (!prevDate || t.date > prevDate));
      let bInCash = 0;
      let bOutCash = 0;
      const bTxDepOutByDate = {};
      bWindowTx.forEach(t => {
        const a = Number(t.amount) || 0;
        if (isInternalDepTx(t)) {
          if (t.dir === 'out' && (t.method === 'cash' || !t.method) && t.date) {
            bTxDepOutByDate[t.date] = (bTxDepOutByDate[t.date] || 0) + a;
          }
          return;
        }
        if (t.dir === 'in') {
          if (t.method === 'cash' || ((t.splitCash || 0) > 0 && !((t.splitTransfer || 0) > 0))) {
            bInCash += (t.splitCash || a);
          } else if (t.method === 'split' || ((t.splitCash || 0) > 0 && (t.splitTransfer || 0) > 0)) {
            bInCash += (t.splitCash || 0);
          }
        } else if (t.dir === 'out') {
          if (t.method === 'split') {
            bOutCash += Math.max(0, Number(t.splitCash) || 0);
          } else if (t.method === 'cash' || !t.method || ((t.splitCash || 0) > 0 && !((t.splitTransfer || 0) > 0))) {
            bOutCash += Math.max(0, Number(t.splitCash || a) || 0);
          }
        }
      });

      const bDepListByDate = {};
      (depositsList || []).forEach(d => {
        if (!d || d.deleted || d.type === 'deleted' || !d.date || d.date > endDate || (prevDate && d.date <= prevDate)) return;
        if (d.branchId === bid || d.branchName === bLabel || (d.id && d.id.includes('_' + bid))) {
          bDepListByDate[d.date] = (bDepListByDate[d.date] || 0) + _treemapDepNetVal(d);
        }
      });
      const bDepDates = new Set([...Object.keys(bDepListByDate), ...Object.keys(bTxDepOutByDate)]);
      let bDepTotal = 0;
      bDepDates.forEach(dt => {
        bDepTotal += Math.max(bDepListByDate[dt] || 0, bTxDepOutByDate[dt] || 0);
      });

      remainingCash += Math.max(0, baseCash + bInCash - bOutCash - bDepTotal);
    });
    remainingCash = Math.round(remainingCash * 100) / 100;

    // 5. Squarified Treemap Geometry inside 1660x1744 left stage (17 tiles: 7 inc + 7 exp + 3 kpi)
    const incRef = Math.max(1, operatingIn);
    const expRef = Math.max(1, operatingOut);
    const incomeWeighted = incomeTiles.map((it, idx) => Object.assign({}, it, {
      rank: idx,
      _weight: operatingIn > 0
        ? (it.amount > 0 ? Math.max(incRef * 0.055, it.amount) : incRef * 0.038)
        : (idx === 0 ? 1.8 : 1.0)
    })).sort((a, b) => b._weight - a._weight);
    const expenseWeighted = expenseTiles.map((it, idx) => Object.assign({}, it, {
      rank: idx,
      _weight: operatingOut > 0
        ? (it.amount > 0 ? Math.max(expRef * 0.055, it.amount) : expRef * 0.038)
        : (idx === 0 ? 1.5 : 1.0)
    })).sort((a, b) => b._weight - a._weight);
    const kpiRef = Math.max(1, Math.abs(operatingNet), avgRevenuePerDay * 2);
    const kpiWeighted = kpiTiles.map((it, idx) => Object.assign({}, it, {
      rank: idx,
      _weight: idx === 2 ? Math.max(kpiRef * 0.6, Math.abs(it.amount) || kpiRef * 0.6) : Math.max(kpiRef * 0.42, Math.abs(it.amount) || kpiRef * 0.42)
    })).sort((a, b) => b._weight - a._weight);

    const refScale = Math.max(operatingIn, operatingOut, 1);
    const wIncGrp = Math.max(refScale * 0.44, operatingIn);
    const wExpGrp = Math.max(refScale * 0.36, operatingOut);
    const wKpiGrp = (wIncGrp + wExpGrp) * 0.22;

    const stageBounds = { x: 28, y: 28, w: 1660, h: 1744 };
    const zonesInput = [
      { id: 'zone_inc', _weight: wIncGrp, list: incomeWeighted },
      { id: 'zone_exp', _weight: wExpGrp, list: expenseWeighted },
      { id: 'zone_kpi', _weight: wKpiGrp, list: kpiWeighted }
    ].sort((a, b) => b._weight - a._weight);
    const groupZones = squarifyRects(zonesInput, stageBounds);

    const tiles = [];
    groupZones.forEach(z => {
      const inner = squarifyRects(z.list, { x: z.x, y: z.y, w: z.w, h: z.h });
      tiles.push(...inner);
    });

    // 6. Recorder Identity & Local Smart Insights
    const recName = (recorder && recorder.name && String(recorder.name).trim()) || 'แอดมินร้าน';
    const rawRole = recorder && recorder.role;
    const recRole = rawRole === 'owner' ? 'Owner / เจ้าของร้าน'
      : (rawRole === 'super_admin' || rawRole === 'superadmin') ? 'Super Admin / ผู้ดูแลสูงสุด'
      : rawRole === 'admin' ? 'Admin / ผู้ดูแลร้าน'
      : rawRole === 'staff' ? 'Staff / พนักงาน'
      : (rawRole || 'Admin / ผู้ดูแลร้าน');

    const topIncTile = incomeTiles[0];
    const topExpTile = expenseTiles[0];
    const topIncShare = operatingIn > 0 && topIncTile ? Math.round((topIncTile.amount / operatingIn) * 100) : 0;
    const topExpShare = operatingOut > 0 && topExpTile ? Math.round((topExpTile.amount / operatingOut) * 100) : 0;
    const cashShare = txInAmt > 0 ? Math.round((txInCash / txInAmt) * 100) : 0;
    const transferShare = txInAmt > 0 ? Math.max(0, 100 - cashShare) : 0;
    const aiBullets = [];
    if (operatingIn > 0 && topIncTile && topIncTile.amount > 0) {
      aiBullets.push(`รายได้หลักจาก "${topIncTile.label}" ${topIncShare}% (${topIncTile.count} รายการ · ${formatBahtComma(topIncTile.amount)})`);
    } else {
      aiBullets.push('ยังไม่มีรายการรับที่ชำระแล้วในช่วงเวลาที่เลือก');
    }
    if (operatingOut > 0 && topExpTile && topExpTile.amount > 0) {
      const health = operatingNet >= 0 ? `กำไร ${marginPct}% (${marginPct >= 35 ? 'เกณฑ์ดีมาก' : 'สมดุล'})` : 'รายจ่ายสูงกว่ารายรับ';
      aiBullets.push(`รายจ่ายสูงสุด "${topExpTile.label}" ${topExpShare}% (${topExpTile.count} รายการ) · ${health}`);
    } else {
      aiBullets.push(`สัดส่วนการรับเงิน: เงินสด ${cashShare}% / เงินโอน ${transferShare}%`);
    }
    if (remainingCash > 3000 && depositTotal <= 0) {
      aiBullets.push(`เงินสดคงเหลือ ${formatBahtComma(remainingCash)} (เกิน ฿3,000 แนะนำขึ้นเงินโอน) · รอชำระ ${formatBahtComma(unpaidPendingTotal)}`);
    } else if (unpaidPendingCount > 0) {
      aiBullets.push(`เงินสดลิ้นชัก ${formatBahtComma(remainingCash)} · รอชำระเงิน ${unpaidPendingCount} ออร์เดอร์ (${formatBahtComma(unpaidPendingTotal)})`);
    } else {
      aiBullets.push(`เงินสดคงเหลือลิ้นชัก ${formatBahtComma(remainingCash)} · ขึ้นเงินโอนแล้ว ${formatBahtComma(depositTotal)}`);
    }

    return {
      width: 2400,
      height: 1800,
      startDate,
      endDate,
      daysCount,
      isSingleStore,
      branchLabel: branchLabel || 'TRUST.',
      tiles,
      summary: {
        operatingIn,
        operatingOut,
        operatingNet,
        avgRevenuePerDay,
        avgNetPerDay,
        marginPct,
        cashIn: txInCash,
        transferIn: txInTransfer,
        depositTotal,
        unpaidPendingTotal,
        unpaidPendingCount,
        remainingCash,
        cashShare,
        transferShare
      },
      recorder: {
        name: recName,
        role: recRole,
        capturedAt: new Date()
      },
      aiBullets
    };
  };

  const drawTreemapMonoIcon = (ctx, iconId, cx, cy, size, color) => {
    ctx.save();
    ctx.translate(cx - size / 2, cy - size / 2);
    const sc = size / 24;
    ctx.scale(sc, sc);
    ctx.strokeStyle = color;
    ctx.fillStyle = color;
    ctx.lineWidth = 2.05;
    ctx.lineCap = 'round';
    ctx.lineJoin = 'round';
    const rRect = (x, y, w, h, r) => {
      ctx.beginPath();
      if (ctx.roundRect) ctx.roundRect(x, y, w, h, r);
      else ctx.rect(x, y, w, h);
    };
    if (iconId === 'pos' || iconId === 'coffee') {
      ctx.beginPath();
      ctx.moveTo(4.5, 9); ctx.lineTo(16.5, 9); ctx.lineTo(15.2, 17.5);
      ctx.quadraticCurveTo(14.8, 19.5, 10.5, 19.5);
      ctx.quadraticCurveTo(6.2, 19.5, 5.8, 17.5);
      ctx.closePath();
      ctx.stroke();
      ctx.beginPath();
      ctx.arc(17.5, 12.2, 2.8, -Math.PI * 0.5, Math.PI * 0.5, false);
      ctx.stroke();
      ctx.beginPath();
      ctx.moveTo(8, 5.5); ctx.lineTo(8, 3.8);
      ctx.moveTo(11, 5.8); ctx.lineTo(11, 3.5);
      ctx.moveTo(14, 5.5); ctx.lineTo(14, 4);
      ctx.stroke();
    } else if (iconId === 'online') {
      rRect(6.5, 3, 11, 18, 2.5); ctx.stroke();
      ctx.beginPath(); ctx.moveTo(6.5, 6.5); ctx.lineTo(17.5, 6.5); ctx.moveTo(6.5, 17); ctx.lineTo(17.5, 17); ctx.stroke();
      ctx.beginPath(); ctx.arc(12, 19, 0.9, 0, Math.PI * 2); ctx.fill();
    } else if (iconId === 'delivery') {
      ctx.beginPath(); ctx.arc(6.5, 17.5, 3, 0, Math.PI * 2); ctx.stroke();
      ctx.beginPath(); ctx.arc(17.5, 17.5, 3, 0, Math.PI * 2); ctx.stroke();
      ctx.beginPath();
      ctx.moveTo(6.5, 17.5); ctx.lineTo(11.5, 10.5); ctx.lineTo(15.5, 10.5); ctx.lineTo(17.5, 17.5);
      ctx.moveTo(11.5, 10.5); ctx.lineTo(9.5, 7.5); ctx.lineTo(6.5, 7.5);
      ctx.stroke();
    } else if (iconId === 'goods' || iconId === 'packaging' || iconId === 'catering') {
      rRect(4, 7.5, 16, 12.5, 2.2); ctx.stroke();
      ctx.beginPath();
      ctx.moveTo(4, 11.5); ctx.lineTo(20, 11.5);
      ctx.moveTo(9, 7.5); ctx.lineTo(10.5, 4); ctx.lineTo(13.5, 4); ctx.lineTo(15, 7.5);
      ctx.stroke();
    } else if (iconId === 'ingredients') {
      ctx.beginPath();
      ctx.moveTo(4, 10.5); ctx.lineTo(20, 10.5); ctx.lineTo(18, 19.5); ctx.lineTo(6, 19.5); ctx.closePath();
      ctx.stroke();
      ctx.beginPath();
      ctx.moveTo(8, 10.5); ctx.lineTo(10.5, 5.5);
      ctx.moveTo(16, 10.5); ctx.lineTo(13.5, 5.5);
      ctx.stroke();
    } else if (iconId === 'rent') {
      ctx.beginPath();
      ctx.moveTo(3.5, 10.5); ctx.lineTo(12, 4); ctx.lineTo(20.5, 10.5);
      ctx.moveTo(5.5, 9.5); ctx.lineTo(5.5, 20); ctx.lineTo(18.5, 20); ctx.lineTo(18.5, 9.5);
      ctx.stroke();
      rRect(9.5, 13.5, 5, 6.5, 1); ctx.stroke();
    } else if (iconId === 'salary') {
      rRect(3, 6, 18, 13, 2.8); ctx.stroke();
      ctx.beginPath(); ctx.moveTo(3, 10); ctx.lineTo(21, 10); ctx.stroke();
      ctx.beginPath(); ctx.arc(16.5, 14.5, 1.3, 0, Math.PI * 2); ctx.fill();
    } else if (iconId === 'utility') {
      ctx.beginPath();
      ctx.moveTo(13.2, 3); ctx.lineTo(5.5, 13.2); ctx.lineTo(11.5, 13.2); ctx.lineTo(10.5, 21); ctx.lineTo(18.5, 10.8); ctx.lineTo(12.5, 10.8);
      ctx.closePath();
      ctx.stroke();
    } else if (iconId === 'marketing') {
      ctx.beginPath();
      ctx.moveTo(4.5, 10); ctx.lineTo(10, 10); ctx.lineTo(18, 5); ctx.lineTo(18, 19); ctx.lineTo(10, 14); ctx.lineTo(4.5, 14); ctx.closePath();
      ctx.stroke();
      ctx.beginPath(); ctx.moveTo(7.5, 14); ctx.lineTo(9, 19.5); ctx.stroke();
    } else if (iconId === 'installment') {
      rRect(3.5, 5, 17, 15.5, 2.5); ctx.stroke();
      ctx.beginPath();
      ctx.moveTo(3.5, 10); ctx.lineTo(20.5, 10);
      ctx.moveTo(8, 3); ctx.lineTo(8, 6.5);
      ctx.moveTo(16, 3); ctx.lineTo(16, 6.5);
      ctx.moveTo(8, 14.5); ctx.lineTo(16, 14.5);
      ctx.stroke();
    } else if (iconId === 'repair') {
      ctx.beginPath();
      ctx.moveTo(14.7, 6.3);
      ctx.arc(16.5, 7.5, 4, -Math.PI * 0.85, Math.PI * 0.65, true);
      ctx.lineTo(6.5, 17.5);
      ctx.arc(5.5, 18.5, 1.5, Math.PI * 0.25, Math.PI * 1.25, false);
      ctx.closePath();
      ctx.stroke();
    } else if (iconId === 'avgRev') {
      ctx.beginPath();
      ctx.moveTo(4, 19.5); ctx.lineTo(20, 19.5);
      ctx.moveTo(6.5, 19.5); ctx.lineTo(6.5, 13.5);
      ctx.moveTo(12, 19.5); ctx.lineTo(12, 9.5);
      ctx.moveTo(17.5, 19.5); ctx.lineTo(17.5, 5.5);
      ctx.stroke();
    } else if (iconId === 'avgProfit') {
      ctx.beginPath();
      ctx.moveTo(3.5, 17); ctx.lineTo(9.2, 11.2); ctx.lineTo(13.5, 14.5); ctx.lineTo(20, 6.8);
      ctx.moveTo(15.2, 6.8); ctx.lineTo(20, 6.8); ctx.lineTo(20, 11.6);
      ctx.stroke();
    } else if (iconId === 'totalProfit') {
      ctx.beginPath(); ctx.arc(12, 12, 8.8, 0, Math.PI * 2); ctx.stroke();
      ctx.beginPath();
      ctx.moveTo(9.5, 8.5); ctx.lineTo(14.5, 8.5);
      ctx.moveTo(9.5, 15.5); ctx.lineTo(14.5, 15.5);
      ctx.moveTo(12, 6.8); ctx.lineTo(12, 17.2);
      ctx.moveTo(9.5, 12); ctx.lineTo(14.5, 12);
      ctx.stroke();
    } else {
      ctx.beginPath(); ctx.arc(12, 12, 8.5, 0, Math.PI * 2); ctx.stroke();
      ctx.beginPath(); ctx.moveTo(12, 8); ctx.lineTo(12, 16); ctx.moveTo(8, 12); ctx.lineTo(16, 12); ctx.stroke();
    }
    ctx.restore();
  };

  const renderTreemapCanvasJPG = model => {
    const W = model.width || 2400;
    const H = model.height || 1800;
    const canvas = document.createElement('canvas');
    canvas.width = W;
    canvas.height = H;
    const ctx = canvas.getContext('2d');
    if (!ctx) throw new Error('Canvas 2D context unavailable');
    const UI_FONT = "'Prompt', 'Noto Sans Thai', 'Sarabun', system-ui, sans-serif";

    const roundPath = (x, y, w, h, r) => {
      const rad = Math.max(0, Math.min(r, w / 2, h / 2));
      ctx.beginPath();
      if (ctx.roundRect) {
        ctx.roundRect(x, y, w, h, rad);
      } else {
        ctx.moveTo(x + rad, y);
        ctx.lineTo(x + w - rad, y);
        ctx.quadraticCurveTo(x + w, y, x + w, y + rad);
        ctx.lineTo(x + w, y + h - rad);
        ctx.quadraticCurveTo(x + w, y + h, x + w - rad, y + h);
        ctx.lineTo(x + rad, y + h);
        ctx.quadraticCurveTo(x, y + h, x, y + h - rad);
        ctx.lineTo(x, y + rad);
        ctx.quadraticCurveTo(x, y, x + rad, y);
        ctx.closePath();
      }
    };

    const fitTextSize = (text, maxW, startPx, minPx, weight = '800') => {
      let sz = startPx;
      while (sz > minPx) {
        ctx.font = `${weight} ${sz}px ${UI_FONT}`;
        if (ctx.measureText(text).width <= maxW) break;
        sz -= 1;
      }
      return sz;
    };

    const trimToWidth = (text, maxW, px, weight = '700') => {
      ctx.font = `${weight} ${px}px ${UI_FONT}`;
      if (ctx.measureText(text).width <= maxW) return text;
      let t = text;
      while (t.length > 2 && ctx.measureText(t + '…').width > maxW) t = t.slice(0, -1);
      return t + '…';
    };

    ctx.fillStyle = '#f4f4f5';
    ctx.fillRect(0, 0, W, H);

    const gap = 6;
    (model.tiles || []).forEach(tile => {
      const x = tile.x + gap / 2;
      const y = tile.y + gap / 2;
      const w = Math.max(20, tile.w - gap);
      const h = Math.max(20, tile.h - gap);

      const isKpi = tile.group === 'kpi';
      const grad = ctx.createLinearGradient(x, y, x + w, y + h);
      let titleCol = '#18181b';
      let amtCol = '#18181b';
      let subCol = '#3f3f46';
      let iconCol = '#18181b';
      let countBg = '#f4f4f5';
      let countCol = '#18181b';
      let countBorder = '#d4d4d8';
      let strokeCol = '#d4d4d8';
      let strokeW = 1.8;

      if (isKpi) {
        grad.addColorStop(0, '#09090b');
        grad.addColorStop(0.55, '#18181b');
        grad.addColorStop(1, '#27272a');
        iconCol = '#ffffff';
        titleCol = '#ffffff';
        amtCol = (tile.amount || 0) < 0 ? '#f87171' : '#22c55e';
        subCol = '#e4e4e7';
        strokeCol = '#09090b';
        strokeW = 2;
      } else {
        const hasVal = (tile.amount || 0) > 0;
        const strong = hasVal && tile.rank <= 1;
        grad.addColorStop(0, hasVal ? '#ffffff' : '#f4f4f5');
        grad.addColorStop(1, hasVal ? '#fafafa' : '#ededef');
        iconCol = hasVal ? '#09090b' : '#71717a';
        titleCol = hasVal ? '#09090b' : '#52525b';
        subCol = hasVal ? '#27272a' : '#71717a';
        amtCol = !hasVal ? '#52525b' : (tile.group === 'expense' ? '#dc2626' : '#16a34a');
        countBg = hasVal ? '#09090b' : '#e4e4e7';
        countCol = hasVal ? '#ffffff' : '#52525b';
        countBorder = hasVal ? '#09090b' : '#d4d4d8';
        strokeCol = strong ? '#09090b' : (hasVal ? '#a1a1aa' : '#d4d4d8');
        strokeW = strong ? 2.6 : 1.6;
      }

      roundPath(x, y, w, h, 14);
      ctx.fillStyle = grad;
      ctx.fill();
      ctx.lineWidth = strokeW;
      ctx.strokeStyle = strokeCol;
      ctx.stroke();

      const cx = x + w / 2;
      const cy = y + h / 2;
      const pad = Math.min(22, w * 0.075, h * 0.075);
      const maxTextW = Math.max(40, w - pad * 2);
      const amtStr = formatBahtComma(tile.amount);
      const countTxt = !isKpi ? `${tile.count || 0} รายการ` : '';
      const wideHorizontal = w > h * 2.15 && h < 190;

      if (wideHorizontal) {
        const iconSz = Math.max(24, Math.min(48, h * 0.5));
        const iconCx = x + pad + iconSz * 0.6;
        drawTreemapMonoIcon(ctx, tile.icon, iconCx, cy, iconSz, iconCol);
        const textX = iconCx + iconSz * 0.6 + 14;
        const availW = Math.max(40, (x + w - pad) - textX);
        const titleStr = !isKpi ? `${tile.label} (${tile.count || 0} รายการ)` : tile.label;
        const lblPx = fitTextSize(titleStr, availW, Math.min(21, h * 0.2), 11, '700');
        const amtPx = fitTextSize(amtStr, availW, Math.min(32, h * 0.3), 13, '800');
        const subWide = tile.amount > 0 && tile.group === 'income' && model.summary.operatingIn > 0
          ? `${Math.round(tile.amount / model.summary.operatingIn * 100)}%`
          : (tile.amount > 0 && tile.group === 'expense' && model.summary.operatingOut > 0
              ? `${Math.round(tile.amount / model.summary.operatingOut * 100)}%`
              : '');
        ctx.textAlign = 'left';
        ctx.textBaseline = 'middle';
        ctx.fillStyle = titleCol;
        ctx.font = `700 ${lblPx}px ${UI_FONT}`;
        ctx.fillText(trimToWidth(titleStr, availW, lblPx, '700'), textX, cy - amtPx * 0.45);
        ctx.fillStyle = amtCol;
        ctx.font = `800 ${amtPx}px ${UI_FONT}`;
        const displayWideAmt = subWide ? `${amtStr} (${subWide})` : amtStr;
        ctx.fillText(trimToWidth(displayWideAmt, availW, fitTextSize(displayWideAmt, availW, amtPx, 12, '800'), '800'), textX, cy + lblPx * 0.65);
      } else {
        const minSide = Math.min(w, h);
        const topList = (!isKpi && Array.isArray(tile.topItems)) ? tile.topItems.slice(0, 3) : [];
        const showTopList = topList.length > 0 && h >= 210 && w >= 220;

        const showCountPill = !isKpi && w >= 120 && h >= 100;
        const pillFontPx = Math.max(12, Math.min(18, minSide * 0.06));
        const pillPadX = 10;
        if (showCountPill) {
          ctx.font = `700 ${pillFontPx}px ${UI_FONT}`;
          const pillW = Math.min(maxTextW, ctx.measureText(countTxt).width + pillPadX * 2);
          const pillH = pillFontPx + 10;
          const pillX = x + w - pad - pillW;
          const pillY = y + Math.max(10, pad * 0.7);
          roundPath(pillX, pillY, pillW, pillH, pillH / 2);
          ctx.fillStyle = countBg;
          ctx.fill();
          ctx.lineWidth = 1.2;
          ctx.strokeStyle = countBorder;
          ctx.stroke();
          ctx.textAlign = 'center';
          ctx.textBaseline = 'middle';
          ctx.fillStyle = countCol;
          ctx.fillText(countTxt, pillX + pillW / 2, pillY + pillH / 2 + 0.5);
        }

        const iconSz = Math.max(24, Math.min(showTopList ? 64 : 84, minSide * (showTopList ? 0.16 : 0.23), h * 0.24));
        const maxAmtPx = Math.max(15, Math.min(showTopList ? 54 : 58, w * 0.145, h * (showTopList ? 0.15 : 0.19)));
        const maxLblPx = Math.max(12, Math.min(showTopList ? 30 : 32, w * 0.095, h * 0.105));
        const fullTitleText = showCountPill ? tile.label : (!isKpi ? `${tile.label} (${tile.count || 0})` : tile.label);
        const lblPx = fitTextSize(fullTitleText, maxTextW, maxLblPx, 11, '700');
        const amtPx = fitTextSize(amtStr, maxTextW, maxAmtPx, 13, '800');

        const subLine = (tile.group === 'kpi' && tile.sublabel)
          ? tile.sublabel
          : (tile.amount > 0 && tile.group === 'income' && model.summary.operatingIn > 0
              ? (Math.round(tile.amount / model.summary.operatingIn * 100) + '% ของรายรับ')
              : (tile.amount > 0 && tile.group === 'expense' && model.summary.operatingOut > 0
                  ? (Math.round(tile.amount / model.summary.operatingOut * 100) + '% ของรายจ่าย')
                  : ''));
        const showSub = Boolean(subLine && h >= 112 && w >= 115);

        const rawSubTarget = showSub
          ? Math.max(17, Math.min(46, Math.round(Math.max(lblPx * 1.45, Math.min(w * 0.085, h * 0.095)))))
          : 0;
        const subPx = showSub ? fitTextSize(subLine, maxTextW, rawSubTarget, 14, '800') : 0;

        const itemRowPx = showTopList ? Math.max(14, Math.min(22, Math.round(minSide * 0.045))) : 0;
        const itemRowH = showTopList ? itemRowPx + 12 : 0;
        const listHeaderH = showTopList ? itemRowPx + 10 : 0;
        const listBlockH = showTopList ? (14 + listHeaderH + topList.length * itemRowH) : 0;

        const gap1 = Math.max(5, Math.min(14, h * 0.032));
        const gap2 = Math.max(4, Math.min(10, h * 0.02));
        const subGap = showSub ? Math.max(6, Math.min(14, h * 0.025)) : 0;
        const topReserve = showCountPill ? (pillFontPx + 22) : Math.max(10, pad * 0.6);

        const coreBlockH = iconSz + gap1 + lblPx * 1.15 + gap2 + amtPx * 1.15 + (showSub ? (subGap + subPx * 1.15) : 0);
        const totalBlockH = coreBlockH + listBlockH;
        const availCoreY = y + topReserve;
        const availCoreH = Math.max(20, h - topReserve - Math.max(10, pad * 0.6));

        let curY = availCoreY + Math.max(0, (availCoreH - totalBlockH) / 2) + iconSz / 2;

        drawTreemapMonoIcon(ctx, tile.icon, cx, curY, iconSz, iconCol);
        curY += iconSz / 2 + gap1 + lblPx * 0.55;

        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        ctx.fillStyle = titleCol;
        ctx.font = `700 ${lblPx}px ${UI_FONT}`;
        ctx.fillText(trimToWidth(fullTitleText, maxTextW, lblPx, '700'), cx, curY);

        curY += lblPx * 0.58 + gap2 + amtPx * 0.55;
        ctx.fillStyle = amtCol;
        ctx.font = `800 ${amtPx}px ${UI_FONT}`;
        ctx.fillText(amtStr, cx, curY);

        if (showSub) {
          curY += amtPx * 0.58 + subGap + subPx * 0.5;
          ctx.fillStyle = subCol;
          ctx.font = `800 ${subPx}px ${UI_FONT}`;
          ctx.fillText(trimToWidth(subLine, maxTextW, subPx, '800'), cx, curY);
          curY += subPx * 0.5;
        } else {
          curY += amtPx * 0.55;
        }

        if (showTopList && (curY + listBlockH) <= (y + h - 8)) {
          let listY = curY + 14;
          const listW = Math.min(w - pad * 2, 760);
          const listX = cx - listW / 2;
          ctx.beginPath();
          ctx.moveTo(listX, listY);
          ctx.lineTo(listX + listW, listY);
          ctx.lineWidth = 1.2;
          ctx.strokeStyle = '#e4e4e7';
          ctx.stroke();

          listY += 10;
          ctx.textAlign = 'left';
          ctx.textBaseline = 'top';
          ctx.fillStyle = '#52525b';
          ctx.font = `700 ${Math.max(12, itemRowPx - 2)}px ${UI_FONT}`;
          ctx.fillText(`รายการเด่น (${topList.length}/${tile.count || topList.length})`, listX, listY);
          listY += listHeaderH - 4;

          topList.forEach(it => {
            const itAmtTxt = formatBahtComma(it.amount);
            ctx.font = `700 ${itemRowPx}px ${UI_FONT}`;
            const amtW = ctx.measureText(itAmtTxt).width + 14;
            const nameAvail = Math.max(40, listW - amtW - 8);
            ctx.textAlign = 'left';
            ctx.textBaseline = 'top';
            ctx.fillStyle = '#18181b';
            ctx.fillText(trimToWidth('• ' + it.name, nameAvail, itemRowPx, '600'), listX, listY);
            ctx.textAlign = 'right';
            ctx.fillStyle = tile.group === 'expense' ? '#dc2626' : '#16a34a';
            ctx.font = `700 ${itemRowPx}px ${UI_FONT}`;
            ctx.fillText(itAmtTxt, listX + listW, listY);
            listY += itemRowH;
          });
        }
      }
    });

    // Right-Edge Summary Strip ("แถบสรุปข้างสุด")
    const sx = 1712;
    const sy = 28;
    const sw = 660;
    const sh = 1744;
    roundPath(sx, sy, sw, sh, 24);
    ctx.fillStyle = '#ffffff';
    ctx.fill();
    ctx.lineWidth = 2.2;
    ctx.strokeStyle = '#18181b';
    ctx.stroke();

    const stripPad = 28;
    const innerX = sx + stripPad;
    const innerW = sw - stripPad * 2;
    let cursorY = sy + stripPad;

    ctx.textAlign = 'left';
    ctx.textBaseline = 'top';
    ctx.fillStyle = '#09090b';
    ctx.font = `800 26px ${UI_FONT}`;
    ctx.fillText('สรุปยอดบัญชี (4:3)', innerX, cursorY);

    ctx.textAlign = 'right';
    ctx.fillStyle = '#18181b';
    ctx.font = `700 20px ${UI_FONT}`;
    ctx.fillText((model.isSingleStore ? 'ร้าน: ' : 'สาขา: ') + trimToWidth(model.branchLabel, 240, 20, '700'), innerX + innerW, cursorY + 4);
    cursorY += 38;

    const dateCardH = 92;
    roundPath(innerX, cursorY, innerW, dateCardH, 16);
    ctx.fillStyle = '#f4f4f5';
    ctx.fill();
    ctx.lineWidth = 2;
    ctx.strokeStyle = '#18181b';
    ctx.stroke();

    ctx.beginPath();
    ctx.arc(innerX + 42, cursorY + dateCardH / 2, 23, 0, Math.PI * 2);
    ctx.fillStyle = '#09090b';
    ctx.fill();
    drawTreemapMonoIcon(ctx, 'installment', innerX + 42, cursorY + dateCardH / 2, 25, '#ffffff');

    const dateTagTxt = model.startDate === model.endDate ? 'ประจำวันที่สรุปยอด' : `ช่วงวันที่สรุปยอด (${model.daysCount} วัน)`;
    const dateMainTxt = model.startDate === model.endDate
      ? fmtDate(model.startDate)
      : `${fmtDate(model.startDate)} — ${fmtDate(model.endDate)}`;
    const dateMaxW = innerW - 96;
    const dateFontPx = fitTextSize(dateMainTxt, dateMaxW, 34, 20, '800');

    ctx.textAlign = 'left';
    ctx.textBaseline = 'middle';
    ctx.fillStyle = '#3f3f46';
    ctx.font = `700 16px ${UI_FONT}`;
    ctx.fillText(dateTagTxt, innerX + 80, cursorY + 26);

    ctx.fillStyle = '#09090b';
    ctx.font = `800 ${dateFontPx}px ${UI_FONT}`;
    ctx.fillText(trimToWidth(dateMainTxt, dateMaxW, dateFontPx, '800'), innerX + 80, cursorY + 62);
    cursorY += dateCardH + 12;

    const heroH = 148;
    const heroGrad = ctx.createLinearGradient(innerX, cursorY, innerX + innerW, cursorY + heroH);
    heroGrad.addColorStop(0, '#09090b');
    heroGrad.addColorStop(0.6, '#18181b');
    heroGrad.addColorStop(1, '#27272a');
    roundPath(innerX, cursorY, innerW, heroH, 18);
    ctx.fillStyle = heroGrad;
    ctx.fill();

    roundPath(innerX + 20, cursorY + 14, 210, 28, 14);
    ctx.fillStyle = 'rgba(255,255,255,0.16)';
    ctx.fill();
    ctx.fillStyle = '#ffffff';
    ctx.font = `700 15px ${UI_FONT}`;
    ctx.textAlign = 'center';
    ctx.textBaseline = 'middle';
    ctx.fillText('★ ผู้บันทึกภาพนี้', innerX + 20 + 105, cursorY + 28);

    const capDate = model.recorder.capturedAt || new Date();
    const capStamp = capDate.toLocaleDateString('th-TH', { day: 'numeric', month: 'short', year: '2-digit' }) + ' ' + capDate.toLocaleTimeString('th-TH', { hour: '2-digit', minute: '2-digit' });
    ctx.textAlign = 'right';
    ctx.fillStyle = '#e4e4e7';
    ctx.font = `600 15px ${UI_FONT}`;
    ctx.fillText('บันทึก ' + capStamp, innerX + innerW - 20, cursorY + 28);

    ctx.beginPath();
    ctx.arc(innerX + 58, cursorY + 95, 30, 0, Math.PI * 2);
    ctx.fillStyle = 'rgba(255,255,255,0.12)';
    ctx.fill();
    ctx.strokeStyle = 'rgba(255,255,255,0.45)';
    ctx.lineWidth = 1.8;
    ctx.stroke();
    ctx.fillStyle = '#ffffff';
    ctx.beginPath(); ctx.arc(innerX + 58, cursorY + 86, 9.5, 0, Math.PI * 2); ctx.fill();
    ctx.beginPath(); ctx.arc(innerX + 58, cursorY + 112, 17, Math.PI * 1.12, Math.PI * 1.88); ctx.fill();

    const recNameMaxW = innerW - 120;
    const recNamePx = fitTextSize(model.recorder.name, recNameMaxW, 38, 22, '800');
    ctx.textAlign = 'left';
    ctx.textBaseline = 'middle';
    ctx.fillStyle = '#ffffff';
    ctx.font = `800 ${recNamePx}px ${UI_FONT}`;
    ctx.fillText(trimToWidth(model.recorder.name, recNameMaxW, recNamePx, '800'), innerX + 104, cursorY + 82);

    ctx.fillStyle = '#d4d4d8';
    ctx.font = `600 18px ${UI_FONT}`;
    ctx.fillText(trimToWidth(model.recorder.role, recNameMaxW, 18, '600'), innerX + 104, cursorY + 118);

    cursorY += heroH + 14;

    const s = model.summary;
    const rows = [
      { label: 'สรุปรายรับรวม', sub: 'ยอดขายและรายรับชำระแล้วทุกหมวด', val: s.operatingIn, valCol: s.operatingIn > 0 ? '#16a34a' : '#18181b', bg: '#ffffff', bd: '#d4d4d8' },
      { label: 'รายจ่ายรวม', sub: 'เงินออกทุกหมวดหมู่ของร้าน', val: s.operatingOut, valCol: s.operatingOut > 0 ? '#dc2626' : '#18181b', bg: '#ffffff', bd: '#d4d4d8' },
      { label: 'เงินสดรวม', sub: `หน้าบันทึกรายการ (${s.cashShare}%)`, val: s.cashIn, valCol: s.cashIn > 0 ? '#16a34a' : '#18181b', bg: '#ffffff', bd: '#d4d4d8' },
      { label: 'เงินโอนรวม', sub: `หน้าบันทึกรายการ (${s.transferShare}%)`, val: s.transferIn, valCol: s.transferIn > 0 ? '#16a34a' : '#18181b', bg: '#ffffff', bd: '#d4d4d8' },
      { label: 'บันทึกขึ้นเงินรวม', sub: 'ยอดนำฝากเข้าบัญชี/ขึ้นเงินโอน', val: s.depositTotal, valCol: '#2563eb', bg: '#ffffff', bd: '#d4d4d8' },
      { label: 'ออร์เดอร์รอชำระเงิน', sub: s.unpaidPendingCount > 0 ? `ค้างชำระ ${s.unpaidPendingCount} รายการ (ไม่รวมยอดรับ)` : 'ไม่มีออร์เดอร์ค้างชำระในช่วงนี้', val: s.unpaidPendingTotal || 0, valCol: (s.unpaidPendingTotal || 0) > 0 ? '#d97706' : '#52525b', bg: '#ffffff', bd: '#d4d4d8' },
      { label: 'ยอดเงินสดคงเหลือ', sub: 'ยกมา + สดรับ − สดจ่าย − ขึ้นเงิน', val: s.remainingCash || 0, valCol: (s.remainingCash || 0) < 0 ? '#dc2626' : ((s.remainingCash || 0) > 0 ? '#16a34a' : '#18181b'), bg: '#f4f4f5', bd: '#71717a' }
    ];

    const rowH = 88;
    const rowGap = 10;
    rows.forEach(rw => {
      roundPath(innerX, cursorY, innerW, rowH, 14);
      ctx.fillStyle = rw.bg;
      ctx.fill();
      ctx.lineWidth = 1.6;
      ctx.strokeStyle = rw.bd;
      ctx.stroke();

      ctx.beginPath();
      ctx.arc(innerX + 22, cursorY + 29, 6.5, 0, Math.PI * 2);
      ctx.fillStyle = '#09090b';
      ctx.fill();

      ctx.textAlign = 'left';
      ctx.textBaseline = 'middle';
      ctx.fillStyle = '#09090b';
      ctx.font = `800 22px ${UI_FONT}`;
      ctx.fillText(rw.label, innerX + 38, cursorY + 29);

      ctx.fillStyle = '#52525b';
      ctx.font = `600 15.5px ${UI_FONT}`;
      ctx.fillText(trimToWidth(rw.sub, 315, 15.5, '600'), innerX + 20, cursorY + 62);

      const amtTxt = formatBahtComma(rw.val);
      const amtSz = fitTextSize(amtTxt, 255, 32, 20, '800');
      ctx.textAlign = 'right';
      ctx.fillStyle = rw.valCol;
      ctx.font = `800 ${amtSz}px ${UI_FONT}`;
      ctx.fillText(amtTxt, innerX + innerW - 20, cursorY + rowH / 2 + 1);

      cursorY += rowH + rowGap;
    });

    const netH = 114;
    const netGrad = ctx.createLinearGradient(innerX, cursorY, innerX + innerW, cursorY + netH);
    netGrad.addColorStop(0, '#09090b');
    netGrad.addColorStop(1, '#18181b');
    roundPath(innerX, cursorY, innerW, netH, 16);
    ctx.fillStyle = netGrad;
    ctx.fill();

    ctx.textAlign = 'left';
    ctx.textBaseline = 'middle';
    ctx.fillStyle = '#ffffff';
    ctx.font = `800 26px ${UI_FONT}`;
    ctx.fillText('สรุปกำไรรวม', innerX + 22, cursorY + 38);

    ctx.fillStyle = '#d4d4d8';
    ctx.font = `600 18px ${UI_FONT}`;
    ctx.fillText(s.operatingIn > 0 ? `อัตรากำไรสุทธิ ${s.marginPct}%` : 'รายรับ - รายจ่ายดำเนินงาน', innerX + 22, cursorY + 80);

    const netTxt = formatBahtComma(s.operatingNet);
    const netSz = fitTextSize(netTxt, 295, 42, 24, '800');
    ctx.textAlign = 'right';
    ctx.fillStyle = s.operatingNet >= 0 ? '#22c55e' : '#f87171';
    ctx.font = `800 ${netSz}px ${UI_FONT}`;
    ctx.fillText(netTxt, innerX + innerW - 22, cursorY + netH / 2);

    cursorY += netH + 14;

    const aiH = Math.max(200, (sy + sh - stripPad) - cursorY);
    roundPath(innerX, cursorY, innerW, aiH, 18);
    ctx.fillStyle = '#ffffff';
    ctx.fill();
    ctx.lineWidth = 3;
    ctx.strokeStyle = '#09090b';
    ctx.stroke();

    const aiHdrH = 60;
    ctx.save();
    roundPath(innerX, cursorY, innerW, aiHdrH, 15);
    ctx.fillStyle = '#09090b';
    ctx.fill();
    ctx.fillRect(innerX, cursorY + aiHdrH - 14, innerW, 14);
    ctx.restore();

    ctx.textAlign = 'left';
    ctx.textBaseline = 'middle';
    ctx.fillStyle = '#ffffff';
    ctx.font = `800 29px ${UI_FONT}`;
    ctx.fillText('✦ AI สรุปวิเคราะห์อัจฉริยะ', innerX + 20, cursorY + aiHdrH / 2);

    ctx.textAlign = 'right';
    ctx.fillStyle = '#d4d4d8';
    ctx.font = `700 16px ${UI_FONT}`;
    ctx.fillText('SMART INSIGHT', innerX + innerW - 20, cursorY + aiHdrH / 2);

    let aiY = cursorY + aiHdrH + 20;
    const maxAiW = innerW - 40;
    const aiBodyPx = 26;
    const aiLineH = 38;
    const aiMaxY = cursorY + aiH - 14;

    (model.aiBullets || []).slice(0, 3).forEach(rawLine => {
      if (aiY + aiLineH > aiMaxY) return;
      ctx.font = `700 ${aiBodyPx}px ${UI_FONT}`;
      ctx.fillStyle = '#09090b';
      ctx.textAlign = 'left';
      ctx.textBaseline = 'top';
      const fullLine = '• ' + String(rawLine || '').replace(/([\d,.)%])\s+บาท/g, '$1\u00A0บาท');
      const wrapped = [];
      let remStr = fullLine;
      while (remStr.length > 0 && wrapped.length < 3) {
        if (ctx.measureText(remStr).width <= maxAiW) {
          wrapped.push(remStr);
          break;
        }
        let cut = remStr.length;
        while (cut > 6 && ctx.measureText(remStr.slice(0, cut)).width > maxAiW) cut--;
        const sp = remStr.lastIndexOf(' ', cut);
        if (sp > Math.floor(cut * 0.5)) cut = sp;
        wrapped.push(remStr.slice(0, cut).trimEnd());
        remStr = '  ' + remStr.slice(cut).trimStart();
      }
      wrapped.forEach(wLine => {
        if (aiY + aiLineH <= aiMaxY + 6) {
          ctx.fillText(wLine, innerX + 20, aiY);
          aiY += aiLineH;
        }
      });
      aiY += 12;
    });

    return canvas.toDataURL('image/jpeg', 0.95);
  };

  if (typeof window !== 'undefined' && window.MalaFinanceKit) {
    window.MalaFinanceKit._treemapHelpers = {
      TREEMAP_INCOME_SLOTS,
      TREEMAP_EXPENSE_FALLBACKS,
      squarifyRects,
      buildDailyTreemapModel,
      renderTreemapCanvasJPG
    };
  }

  function DailySummary({
    branch,
    branches,
    activeId,
    setActiveId,
    allData,
    setTab
  }) {
    const firstOfMonth = () => {
      const d = new Date();
      d.setDate(1);
      return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
    };
    const [startDate, setStartDate] = useState(firstOfMonth);
    const [endDate, setEndDate] = useState(todayISO);
    const [selectedCat, setSelectedCat] = useState(null); // state for category details panel

    // Monthly Closures & Unclosed Month Detection
    const [closuresList, setClosuresList] = useState(() => (window.getDB?.().monthlyClosures || []));
    useEffect(() => {
      const handler = () => { setClosuresList([...(window.getDB?.().monthlyClosures || [])]); };
      window.addEventListener('monthly-closure-saved', handler);
      window.addEventListener('monthly-closure-reopened', handler);
      window.addEventListener('db-ready', handler);
      if (typeof window.getMonthlyClosures === 'function') {
        window.getMonthlyClosures().then(list => { if (list && list.length) setClosuresList([...list]); });
      }
      return () => {
        window.removeEventListener('monthly-closure-saved', handler);
        window.removeEventListener('monthly-closure-reopened', handler);
        window.removeEventListener('db-ready', handler);
      };
    }, []);

    // Find the latest completed month that hasn't been closed yet
    const unclosedPastMonth = useMemo(() => {
      const now = new Date();
      const currentYear = now.getFullYear();
      const currentMonth = now.getMonth() + 1; // 1-12
      const monthsThai = ['', 'มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน', 'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม'];

      // Check last 6 completed months
      for (let offset = 1; offset <= 6; offset++) {
        const d = new Date(currentYear, currentMonth - 1 - offset, 1);
        const y = d.getFullYear();
        const m = d.getMonth() + 1;
        const key = `${y}_${String(m).padStart(2, '0')}`;
        const id = `closure_${key}`;
        const isClosed = closuresList.some(c => c.id === id && c.status === 'closed');
        if (!isClosed) {
          const lastDay = new Date(y, m, 0).getDate();
          return {
            id,
            key,
            year: y,
            month: m,
            startDate: `${y}-${String(m).padStart(2, '0')}-01`,
            endDate: `${y}-${String(m).padStart(2, '0')}-${String(lastDay).padStart(2, '0')}`,
            label: `${monthsThai[m]} ${y + 543}`
          };
        }
      }
      return null;
    }, [closuresList]);

    const [showCloseModal, setShowCloseModal] = useState(false);
    const [closeTargetMonth, setCloseTargetMonth] = useState(null);
    const [closeNotes, setCloseNotes] = useState('');
    const [closeAgreed, setCloseAgreed] = useState(false);
    const [isSavingClosure, setIsSavingClosure] = useState(false);

    // On-Demand historical range fetch state
    const [showOnDemandModal, setShowOnDemandModal] = useState(false);
    const [pendingRange, setPendingRange] = useState(null);
    const [selectedScope, setSelectedScope] = useState('custom');
    const [isLoadingRange, setIsLoadingRange] = useState(false);

    // Branch switcher on this report only — normally mirrors the shared activeId (so
    // picking a real branch here also switches the whole POS app, same as before), but
    // also supports a local-only "ทั้งหมด" (all branches) stop that aggregates every
    // branch's tx/rentals for this report WITHOUT touching the shared activeId, since
    // other tabs (Cashier, accessory stock queries, etc.) require one real branchId.
    const [reportViewId, setReportViewId] = useState(activeId);
    useEffect(() => {
      setReportViewId(prev => prev === 'all' ? prev : activeId);
    }, [activeId]);
    const branchCycle = useMemo(() => [...(branches || []).map(b => b.id), 'all'], [branches]);
    const cycleBranchView = () => {
      const idx = branchCycle.indexOf(reportViewId);
      const next = branchCycle[(idx + 1) % branchCycle.length];
      setReportViewId(next);
      if (next !== 'all') setActiveId(next);
    };
    const effectiveBranch = useMemo(() => {
      if (reportViewId === 'all' && allData) {
        const allTx = [];
        const allRentals = [];
        Object.keys(allData).forEach(bid => {
          const bd = allData[bid];
          if (bd) {
            allTx.push(...(bd.tx || []));
            allRentals.push(...(bd.rentals || []));
          }
        });
        return { ...branch, tx: allTx, rentals: allRentals };
      }
      if (reportViewId && reportViewId !== activeId && allData && allData[reportViewId]) {
        return allData[reportViewId];
      }
      return branch;
    }, [reportViewId, allData, branch, activeId]);

    // Cash-basis correction: a still-active rental's own tx row (id 'ord_'+orderId) was
    // logged at booking time for the FULL rent amount, but real cash in hand right now is
    // only rentAmount - deposit - outstanding (whatever's actually been collected so far) —
    // this recomputes that row's amount to reflect money actually received to date instead
    // of the full accrued/invoiced revenue. Every other tab that reads branch.tx directly
    // (บันทึกรายการ, ส่วนแบ่งพาร์ทเนอร์) is untouched — this correction is local to
    // DailySummary only.
    const adjustedTx = useMemo(() => {
      const rentalById = {};
      (effectiveBranch.rentals || []).forEach(r => { rentalById[r.id] = r; });
      return effectiveBranch.tx.map(t => {
        if (!t.readonly || !t.id.startsWith('ord_') || t.category === 'ค่าปรับ - ทั้งหมด') return t;
        const r = rentalById[t.id.slice(4)];
        if (!r) return t;
        const extraReceived = Math.max(0, (r.rentAmount || 0) - (r.deposit || 0) - (r.outstanding || 0));
        return extraReceived === t.amount ? t : { ...t, amount: extraReceived };
      });
    }, [effectiveBranch.tx, effectiveBranch.rentals]);

    // Exclude orphaned deleted-deposit entries & internal ขึ้นเงินโอน entries from DailySummary business metrics
    const _dailyDelDepTs = [];
    const _collectDailyDelTs = arr => {
      if (!Array.isArray(arr)) return;
      arr.forEach(did => {
        const dm = String(did || '').match(/^dep_[^_]+_(\d+)(?:_|$)/);
        if (dm) _dailyDelDepTs.push(Number(dm[1]));
      });
    };
    try { _collectDailyDelTs(JSON.parse(localStorage.getItem('pos_deleted_cash_ids') || '[]')); } catch (_) {}
    try { _collectDailyDelTs(window.__posDeletedCashIdArray || []); } catch (_) {}

    const _isDailyOrphanDep = t => {
      if (!t || !_dailyDelDepTs.length) return false;
      const m = String(t.id || '').match(/^tx_dep_(?:out|in|fee)_(\d+)/);
      return !!(m && _dailyDelDepTs.some(dts => Math.abs(Number(m[1]) - dts) <= 10));
    };
    const _isDailyInternalDep = t => {
      if (!t) return false;
      const id = String(t.id || '');
      return Boolean(t.isDeposit || t.isInternalTransfer || t.category === 'ขึ้นเงินโอน' || id.startsWith('tx_dep_out_') || id.startsWith('tx_dep_in_'));
    };

    // Filter transactions in range
    const rangeTx = useMemo(() => {
      return adjustedTx.filter(t => !t.excludeFromTotals && !t.isAuditLog && !_isDailyOrphanDep(t) && !_isDailyInternalDep(t) && t.date >= startDate && t.date <= endDate);
    }, [adjustedTx, startDate, endDate]);
    const rangeIn = useMemo(() => rangeTx.filter(t => t.dir === 'in'), [rangeTx]);
    const rangeOut = useMemo(() => rangeTx.filter(t => t.dir === 'out'), [rangeTx]);
    const totalIn = useMemo(() => rangeIn.reduce((s, t) => s + t.amount, 0), [rangeIn]);
    const totalOut = useMemo(() => rangeOut.reduce((s, t) => s + t.amount, 0), [rangeOut]);
    const cashIn = useMemo(() => rangeIn.reduce((s, t) => s + (t.method === 'cash' ? t.amount : (t.method === 'split' ? (t.splitCash || 0) : 0)), 0), [rangeIn]);
    const transferIn = useMemo(() => rangeIn.reduce((s, t) => s + (t.method === 'transfer' ? t.amount : (t.method === 'split' ? (t.splitTransfer || 0) : 0)), 0), [rangeIn]);
    const net = totalIn - totalOut;
    const profitPct = totalIn > 0 ? Math.round(net / totalIn * 100) : 0;

    useEffect(() => {
      if (window.MalaFinanceKit && typeof window.MalaFinanceKit.reportTabLedgerTotals === 'function') {
        window.MalaFinanceKit.reportTabLedgerTotals('daily', {
          startCE: _posEnsureCE(startDate),
          endCE: _posEnsureCE(endDate),
          totalIn,
          totalOut,
          count: rangeTx.length
        });
      }
    }, [startDate, endDate, totalIn, totalOut, rangeTx.length]);
    // เฉลี่ยรายรับ-รายจ่ายสุทธิต่อวัน ตามช่วงวันที่ที่กรองไว้จริง (startDate-endDate) — เปลี่ยน
    // ตามตัวกรองอัตโนมัติ แทนการ์ดเดิมที่ซ้ำกับ "รายได้รวม" เป๊ะๆ ไม่มีข้อมูลใหม่เพิ่ม
    const rangeDaysCount = Math.max(1, ceDaysBetween(startDate, endDate));
    const avgNetPerDay = net / rangeDaysCount;
    const outstandingRentals = useMemo(() => (effectiveBranch.rentals || []).filter(r => r.status === 'active' && (r.outstanding || 0) > 0), [effectiveBranch.rentals]);
    const totalOutstanding = useMemo(() => outstandingRentals.reduce((s, r) => s + (r.outstanding || 0), 0), [outstandingRentals]);

    // % of รายได้รวม that's still just the deposit (i.e. the customer hasn't paid anything
    // beyond it yet) — for every active-rental tx row counted in rangeIn, its adjusted
    // amount already equals deposit + whatever extra has been paid so far; deposit itself
    // is the floor of that, so summing min(deposit, received) across all of them and
    // dividing by the total received gives "how much of this total is deposit-only."
    const depositOnlyPct = useMemo(() => {
      const rentalById = {};
      (effectiveBranch.rentals || []).forEach(r => { rentalById[r.id] = r; });
      let depositSum = 0, receivedSum = 0;
      rangeIn.forEach(t => {
        if (!t.readonly || !t.id.startsWith('ord_') || t.category === 'ค่าปรับ - ทั้งหมด') return;
        const r = rentalById[t.id.slice(4)];
        if (!r) return;
        receivedSum += t.amount;
        depositSum += Math.min(r.deposit || 0, t.amount);
      });
      return receivedSum > 0 ? Math.round(depositSum / receivedSum * 100) : 0;
    }, [rangeIn, effectiveBranch.rentals]);

    // Prior-period comparison — the equal-length period immediately before the selected
    // range (e.g. เลือก 1-31 ก.ค. → เทียบกับ 1-30 มิ.ย.), distinct from the blue card's
    // "จากเมื่อวาน" which only ever compares single days regardless of the range picked.
    const prevPeriod = useMemo(() => {
      const spanDays = ceDaysBetween(startDate, endDate);
      const prevEnd = addDaysISO(startDate, -1);
      const prevStart = addDaysISO(startDate, -spanDays);
      const prevTx = adjustedTx.filter(t => !t.excludeFromTotals && !t.isAuditLog && !_isDailyOrphanDep(t) && !_isDailyInternalDep(t) && t.date >= prevStart && t.date <= prevEnd);
      const prevIn = prevTx.filter(t => t.dir === 'in').reduce((s, t) => s + t.amount, 0);
      return { prevStart, prevEnd, prevIn };
    }, [adjustedTx, startDate, endDate]);
    const vsPrevPeriodPct = prevPeriod.prevIn > 0
      ? Math.round((totalIn - prevPeriod.prevIn) / prevPeriod.prevIn * 100)
      : (totalIn > 0 ? 100 : 0);

    // Day-by-day net (in - out) across the selected range, for the trend chart below —
    // bucketed by calendar date so a wide range (e.g. a whole month) still shows real
    // day-to-day movement instead of one flat total.
    const dailyTrend = useMemo(() => {
      const byDate = {};
      rangeTx.forEach(t => {
        if (!byDate[t.date]) byDate[t.date] = { date: t.date, in: 0, out: 0 };
        if (t.dir === 'in') byDate[t.date].in += t.amount; else byDate[t.date].out += t.amount;
      });
      return Object.values(byDate).sort((a, b) => a.date.localeCompare(b.date));
    }, [rangeTx]);
    const distinctDaysOut = useMemo(() => new Set(rangeOut.map(t => t.date)).size, [rangeOut]);
    const distinctCatsOut = useMemo(() => new Set(rangeOut.map(t => t.category)).size, [rangeOut]);
    // Single-pass O(1) category lookup table (eliminates 100+ redundant rangeTx scans per render)
    const catSummaryMap = useMemo(() => {
      const map = {};
      const ensure = key => {
        if (!map[key]) map[key] = { count: 0, inAmt: 0, outAmt: 0, isSummaryOnly: false };
        return map[key];
      };
      rangeTx.forEach(t => {
        if (t.payrollBreakdown && (t.sourceType === 'payroll' || (t.id && t.id.startsWith('PAYROLL-')))) {
          const pb = t.payrollBreakdown;
          const empEntry = ensure('ค่าจ้าง - พนง.');
          empEntry.count++;
          empEntry.outAmt += (pb.netTotal || t.amount || 0);
          empEntry.isSummaryOnly = true;
          if (pb.netSalaryPay > 0) { const e = ensure('เงินเดือน'); e.count++; e.outAmt += pb.netSalaryPay; }
          if (pb.otPay > 0) { const e = ensure('OT'); e.count++; e.outAmt += pb.otPay; }
          if (pb.kpiPay > 0) { const e = ensure('KPI'); e.count++; e.outAmt += pb.kpiPay; }
          if (pb.bonusPay > 0) { const e = ensure('โบนัส'); e.count++; e.outAmt += pb.bonusPay; }
          if (pb.welfarePay > 0) { const e = ensure('ค่าสวัสดิการ - ทั้งหมด'); e.count++; e.outAmt += pb.welfarePay; }
        } else if (t.category) {
          const e = ensure(t.category);
          e.count++;
          if (t.dir === 'in') e.inAmt += t.amount; else e.outAmt += t.amount;
        }
      });
      return map;
    }, [rangeTx]);
    const EMPTY_CAT_DATA = { count: 0, inAmt: 0, outAmt: 0, isSummaryOnly: false };
    const catData = catName => catSummaryMap[catName] || EMPTY_CAT_DATA;

    // ── Capture Modal (2-Page Date/Month/Range Picker + High-Res 4:3 Treemap JPG) ──
    const [liveDepositsList, setLiveDepositsList] = useState(() => {
      if (Array.isArray(window.__posDepositsSnapshot)) return window.__posDepositsSnapshot;
      try { return JSON.parse(localStorage.getItem('pos_cash_deposits') || '[]'); } catch (e) { return []; }
    });
    const [liveDailyCashList, setLiveDailyCashList] = useState(() => {
      if (Array.isArray(window.__posDailyCashSnapshot)) return window.__posDailyCashSnapshot;
      try {
        const a = JSON.parse(localStorage.getItem('pos_daily_cash_records') || '[]');
        const b = JSON.parse(localStorage.getItem('pos_daily_cash_backup') || '[]');
        const m = new Map();
        [...b, ...a].forEach(r => { if (r && r.id && !r.deleted) m.set(r.id, r); });
        return Array.from(m.values());
      } catch (e) { return []; }
    });
    useEffect(() => {
      document.body.classList.remove('pos-printing');
      ['pos_daily_csv_cache', 'pos_daily_print_cache', 'pos_print_cache'].forEach(k => {
        try { localStorage.removeItem(k); } catch (e) { }
      });
      const syncLiveCashState = () => {
        try {
          const deps = JSON.parse(localStorage.getItem('pos_cash_deposits') || '[]');
          if (Array.isArray(deps)) {
            window.__posDepositsSnapshot = deps;
            setLiveDepositsList(deps);
          }
        } catch (_) {}
        try {
          const a = JSON.parse(localStorage.getItem('pos_daily_cash_records') || '[]');
          const b = JSON.parse(localStorage.getItem('pos_daily_cash_backup') || '[]');
          const m = new Map();
          [...(Array.isArray(b) ? b : []), ...(Array.isArray(a) ? a : [])].forEach(r => { if (r && r.id && !r.deleted) m.set(r.id, r); });
          const nextCash = Array.from(m.values());
          window.__posDailyCashSnapshot = nextCash;
          setLiveDailyCashList(nextCash);
        } catch (_) {}
      };
      const onDepChange = e => {
        const next = (e && Array.isArray(e.detail)) ? e.detail : (Array.isArray(window.__posDepositsSnapshot) ? window.__posDepositsSnapshot : null);
        if (next) setLiveDepositsList(next);
      };
      let unsubKit = null;
      if (window.MalaFinanceKit && typeof window.MalaFinanceKit.onChange === 'function') {
        unsubKit = window.MalaFinanceKit.onChange((_d, meta) => {
          if (meta && (meta.reason === 'live-sync' || meta.reason === 'trust-boot' || String(meta.reason || '').startsWith('settings:'))) {
            syncLiveCashState();
          }
        });
      }
      window.addEventListener('pos-deposits-changed', onDepChange);
      return () => {
        if (typeof unsubKit === 'function') unsubKit();
        window.removeEventListener('pos-deposits-changed', onDepChange);
      };
    }, []);

    const isWholeMonthRange = (s, e) => {
      if (!s || !e || s.slice(0, 7) !== e.slice(0, 7)) return false;
      const [y, m] = s.split('-').map(Number);
      const lastDay = String(new Date(y, m, 0).getDate()).padStart(2, '0');
      return s.endsWith('-01') && e.endsWith('-' + lastDay);
    };
    const [showCapturePicker, setShowCapturePicker] = useState(false);
    const [captureTab, setCaptureTab] = useState('day'); // 'day' (Page 1) | 'range' (Page 2)
    const [captureMode, setCaptureMode] = useState('month'); // 'day' | 'month' | 'range'
    const [captureCalMonth, setCaptureCalMonth] = useState(() => startDate.slice(0, 7));
    const [capturePickStart, setCapturePickStart] = useState(startDate);
    const [capturePickEnd, setCapturePickEnd] = useState(endDate);
    const [captureRangeStep, setCaptureRangeStep] = useState(0); // 0=done, 1=awaiting second click

    const [showCapturePreview, setShowCapturePreview] = useState(false);
    const [captureTargetRange, setCaptureTargetRange] = useState(null);
    const [previewJpgUrl, setPreviewJpgUrl] = useState('');
    const [previewModel, setPreviewModel] = useState(null);
    const [capturePreviewZoom, setCapturePreviewZoom] = useState('fit'); // 'fit' | 'actual'

    useEffect(() => {
      const isFull = Boolean(showCapturePreview && captureTargetRange);
      try {
        if (typeof document !== 'undefined') {
          document.documentElement.classList.toggle('is-capture-fullscreen', isFull);
          if (document.body) document.body.classList.toggle('is-capture-fullscreen', isFull);
        }
        if (typeof window !== 'undefined' && window.parent && window.parent !== window) {
          window.parent.postMessage({ type: 'MALA_TRUST_CAPTURE_FULLSCREEN', open: isFull }, '*');
        }
      } catch (_) {}
      return () => {
        try {
          if (typeof document !== 'undefined') {
            document.documentElement.classList.remove('is-capture-fullscreen');
            if (document.body) document.body.classList.remove('is-capture-fullscreen');
          }
          if (typeof window !== 'undefined' && window.parent && window.parent !== window) {
            window.parent.postMessage({ type: 'MALA_TRUST_CAPTURE_FULLSCREEN', open: false }, '*');
          }
        } catch (_) {}
      };
    }, [showCapturePreview, captureTargetRange]);
    const [isLoadingCaptureData, setIsLoadingCaptureData] = useState(false);
    const [captureError, setCaptureError] = useState('');

    const ensureCaptureDependencies = async (_sISO, _eISO) => {
      const delSet = new Set();
      try {
        const locDel = JSON.parse(localStorage.getItem('pos_deleted_cash_ids') || '[]');
        if (Array.isArray(locDel)) locDel.forEach(id => delSet.add(String(id)));
      } catch (_) {}

      try {
        if (window.MalaFinanceKit && typeof window.MalaFinanceKit.refreshSyncNow === 'function') {
          await Promise.race([
            window.MalaFinanceKit.refreshSyncNow().catch(() => false),
            new Promise(r => setTimeout(r, 3500))
          ]);
        }
      } catch (_) {}

      try {
        const [srvDeps, srvCash, srvDel] = await Promise.all([
          typeof window.ckVpsSettingsGet === 'function' ? window.ckVpsSettingsGet('pos_cash_deposits').catch(() => null) : Promise.resolve(null),
          typeof window.ckVpsSettingsGet === 'function' ? window.ckVpsSettingsGet('pos_daily_cash_records').catch(() => null) : Promise.resolve(null),
          typeof window.ckVpsSettingsGet === 'function' ? window.ckVpsSettingsGet('pos_deleted_cash_ids').catch(() => null) : Promise.resolve(null)
        ]);
        if (Array.isArray(srvDel)) {
          srvDel.forEach(id => delSet.add(String(id)));
        }
        const recs = (Array.isArray(srvDeps) ? srvDeps : (() => {
          try { return JSON.parse(localStorage.getItem('pos_cash_deposits') || '[]'); } catch (_) { return []; }
        })()).filter(r => r && r.id && !r.deleted && r.type !== 'deleted' && !delSet.has(String(r.id)));
        const shifts = (Array.isArray(srvCash) ? srvCash : (() => {
          try { return JSON.parse(localStorage.getItem('pos_daily_cash_records') || '[]'); } catch (_) { return []; }
        })()).filter(r => r && r.id && !r.deleted && r.type !== 'deleted' && !delSet.has(String(r.id)));

        window.__posDepositsSnapshot = recs;
        window.__posDepositsLoaded = true;
        setLiveDepositsList(recs);

        window.__posDailyCashSnapshot = shifts;
        window.__posDailyCashLoaded = true;
        setLiveDailyCashList(shifts);
      } catch (_) {}
    };

    const handleOpenCapturePicker = () => {
      const wholeM = isWholeMonthRange(startDate, endDate);
      const isSingle = startDate === endDate;
      setCapturePickStart(startDate);
      setCapturePickEnd(endDate);
      setCaptureCalMonth(startDate.slice(0, 7));
      setCaptureMode(wholeM ? 'month' : (isSingle ? 'day' : 'range'));
      setCaptureTab(isSingle || wholeM ? 'day' : 'range');
      setCaptureRangeStep(0);
      setShowCapturePicker(true);
    };

    const launchCapturePreview = async (sISO, eISO, modeKind) => {
      setCaptureError('');
      setPreviewJpgUrl('');
      setIsLoadingCaptureData(true);
      setShowCapturePicker(false);
      setShowCapturePreview(true);
      setCaptureTargetRange({ start: sISO, end: eISO, mode: modeKind });
      try {
        await ensureCaptureDependencies(sISO, eISO);
      } catch (err) {
        setCaptureError((err && err.message) || 'โหลดข้อมูลสำหรับสรุปภาพไม่สำเร็จ');
      } finally {
        setIsLoadingCaptureData(false);
      }
    };

    useEffect(() => {
      if (!showCapturePreview || !captureTargetRange || isLoadingCaptureData) return;
      let cancelled = false;
      const renderAsync = async () => {
        try {
          if (document.fonts && document.fonts.ready) {
            await Promise.race([
              document.fonts.ready.catch(() => {}),
              new Promise(resolve => setTimeout(resolve, 1500))
            ]);
          }
          if (cancelled) return;
          const db = (typeof window.getDB === 'function' ? window.getDB() : null) || {};
          const branchLabel = reportViewId === 'all'
            ? 'ทั้งหมดทุกสาขา'
            : ((branches || []).find(b => b.id === reportViewId)?.name || effectiveBranch.name || reportViewId);
          const model = buildDailyTreemapModel({
            startDate: captureTargetRange.start,
            endDate: captureTargetRange.end,
            adjustedTx,
            rawTx: effectiveBranch.tx || [],
            rentals: effectiveBranch.rentals || [],
            rawOrders: db.orders || [],
            depositsList: liveDepositsList,
            dailyCashList: liveDailyCashList,
            allData,
            branches,
            branchId: reportViewId,
            branchLabel,
            recorder: typeof getCurrentUser === 'function' ? getCurrentUser() : null
          });
          const jpgUrl = renderTreemapCanvasJPG(model);
          if (!jpgUrl || jpgUrl.length < 32) {
            throw new Error('เบราว์เซอร์ไม่สามารถสร้างไฟล์ภาพ JPG จาก Canvas ได้');
          }
          if (!cancelled) {
            setCaptureError('');
            setPreviewModel(model);
            setPreviewJpgUrl(jpgUrl);
          }
        } catch (err) {
          console.error('Treemap capture render error:', err);
          if (!cancelled) {
            setPreviewJpgUrl('');
            setCaptureError((err && err.message) || 'เกิดข้อผิดพลาดในการสร้างแผนผัง 4:3 JPG');
          }
        }
      };
      renderAsync();
      return () => { cancelled = true; };
    }, [showCapturePreview, captureTargetRange, isLoadingCaptureData, adjustedTx, effectiveBranch, liveDepositsList, liveDailyCashList, allData, reportViewId, branches]);
    // ── Grouped ERP-style dashboard redesign ──────────────────────────────────────
    // Replaces the old flat GROUP1 (revenue)/GROUP2 (expense) card grids with 5
    // business-category groups per the owner's spec. catData()/rangeTx above are
    // completely unchanged — this only reorganizes how the SAME per-category numbers
    // get displayed. Existing category strings are reused as-is; new ones (added to
    // the master CATEGORIES array above) fill in sub-categories that didn't exist
    // before. "ค่าเช่าสถานที่" moves here from the old revenue grid — it's tagged
    // dir:'out' in CATEGORIES (the shop's own rent expense), it was just mis-grouped
    // into the revenue side before; no new "ค่าเช่า" category was needed.
    const GROUPS = useMemo(() => {
      const activeCats = getActiveCategories();
      const baseGroups = [{
        id: 'daily', label: 'ยอดขายและรายรับร้านกาแฟ', icon: 'bi-cup-hot-fill', color: '#09090b', kind: 'income',
        cats: [
          { cat: 'ยอดขายหน้าร้าน (POS)', label: 'ขายหน้าร้าน (POS)', icon: 'bi-shop' },
          { cat: 'ยอดขายออนไลน์ (รับหน้าร้าน)', label: 'ออนไลน์รับหน้าร้าน', icon: 'bi-bag-check-fill' },
          { cat: 'ยอดขายเดลิเวอรี่ (Grab / Shopee / LINE MAN)', label: 'เดลิเวอรี่ / ไรเดอร์', icon: 'bi-bicycle' },
          { cat: 'ขายเครื่องดื่ม & เบเกอรี่', label: 'เครื่องดื่ม & เบเกอรี่', icon: 'bi-cup-straw' },
          { cat: 'ขายเมล็ดกาแฟ / สินค้าหน้าร้าน', label: 'เมล็ดกาแฟ / สินค้า', icon: 'bi-box-seam-fill' },
          { cat: 'รับจัดเบรก / เหมาเครื่องดื่ม', label: 'รับจัดเบรก', icon: 'bi-calendar-check-fill' },
          { cat: 'รายรับ-ทั่วไป', label: 'รายรับ-ทั่วไป', icon: 'bi-three-dots' }
        ]
      }, {
        id: 'materials', label: 'วัตถุดิบ & พาชนะ / บรรจุภัณฑ์', icon: 'bi-basket2-fill', color: '#3f3f46', kind: 'expense',
        cats: [
          { cat: 'ซื้อวัตถุดิบ (รวม)', label: 'ซื้อวัตถุดิบ (รวม)', icon: 'bi-basket-fill' },
          { cat: 'ซื้อพาชนะ / บรรจุภัณฑ์ (รวม)', label: 'ซื้อพาชนะ / บรรจุภัณฑ์', icon: 'bi-box2-fill' }
        ]
      }, {
        id: 'payroll', label: 'ค่าจ้างและสวัสดิการทีมงาน', icon: 'bi-people-fill', color: '#52525b', kind: 'expense',
        cats: [
          { cat: 'เงินเดือนพนักงาน', label: 'เงินเดือนพนักงาน', icon: 'bi-cash-stack' },
          { cat: 'เงินเดือน', label: 'เงินเดือน', icon: 'bi-cash-stack' },
          { cat: 'ค่าจ้างพาร์ทไทม์ / รายวัน', label: 'ค่าจ้างรายวัน / พาร์ทไทม์', icon: 'bi-person-badge-fill' },
          { cat: 'OT', label: 'OT', icon: 'bi-clock-history' },
          { cat: 'โบนัส / ค่าคอมมิชชั่น', label: 'โบนัส / ค่าคอม', icon: 'bi-gift-fill' },
          { cat: 'KPI', label: 'KPI', icon: 'bi-graph-up-arrow' },
          { cat: 'ค่าคอมมิชชั่น', label: 'ค่าคอม', icon: 'bi-percent' },
          { cat: 'เบี้ยเลี้ยง', label: 'เบี้ยเลี้ยง', icon: 'bi-wallet2' },
          { cat: 'ค่าสวัสดิการพนักงาน', label: 'สวัสดิการ', icon: 'bi-heart-fill' }
        ]
      }, {
        id: 'overhead', label: 'ฟิกคอสและค่าใช้จ่ายประจำ', icon: 'bi-building-fill', color: '#71717a', kind: 'expense',
        cats: [
          { cat: 'ค่าเช่าสถานที่', label: 'ค่าเช่าสถานที่', icon: 'bi-house-door-fill' },
          { cat: 'ค่าน้ำ', label: 'ค่าน้ำ', icon: 'bi-droplet-fill' },
          { cat: 'ค่าไฟ', label: 'ค่าไฟ', icon: 'bi-lightning-charge-fill' },
          { cat: 'ค่าน้ำ-ไฟ (รวม)', label: 'ค่าน้ำ-ไฟ (รวม)', icon: 'bi-lightning-fill' },
          { cat: 'ค่าแก๊ส / เชื้อเพลิง', label: 'ค่าแก๊ส / เชื้อเพลิง', icon: 'bi-fire' },
          { cat: 'ค่าอินเทอร์เน็ต / Wi-Fi', label: 'อินเทอร์เน็ต / Wi-Fi', icon: 'bi-wifi' },
          { cat: 'ค่าโทรศัพท์', label: 'โทรศัพท์', icon: 'bi-telephone-fill' },
          { cat: 'ค่าซ่อมบำรุงเครื่องชง / อุปกรณ์ร้าน', label: 'ซ่อมบำรุงเครื่องชง', icon: 'bi-tools' },
          { cat: 'ค่าวัสดุสิ้นเปลือง / ทำความสะอาด', label: 'วัสดุสิ้นเปลือง', icon: 'bi-stars' },
          { cat: 'ค่าวัสดุสำนักงาน', label: 'วัสดุสำนักงาน', icon: 'bi-pencil-fill' },
          { cat: 'รายจ่าย-ทั่วไป', label: 'รายจ่าย-ทั่วไป', icon: 'bi-dash-circle-fill' },
          { cat: 'รายจ่าย-ทั่วไป - ทั้งหมด', label: 'รายจ่ายทั่วไปอื่นๆ', icon: 'bi-dash-circle-fill' }
        ]
      }, {
        id: 'marketing', label: 'การตลาด & การเงิน', icon: 'bi-cash-coin', color: '#18181b', kind: 'mixed',
        cats: [
          { cat: 'ค่าคอมมิชชั่นแอพเดลิเวอรี่ (GP)', label: 'ค่า GP เดลิเวอรี่', icon: 'bi-percent' },
          { cat: 'ค่าการตลาด / โปรโมท / ยิงแอด', label: 'การตลาด / โปรโมท', icon: 'bi-megaphone-fill' },
          { cat: 'เพิ่มทุน', label: 'เพิ่มทุน', icon: 'bi-piggy-bank-fill' },
          { cat: 'ถอนทุน', label: 'ถอนทุน', icon: 'bi-piggy-bank' },
          { cat: 'ดอกเบี้ยรับ / อื่นๆ', label: 'ดอกเบี้ย / อื่นๆ', icon: 'bi-percent' },
          { cat: 'ภาษี / ค่าธรรมเนียม', label: 'ภาษี / ค่าธรรมเนียม', icon: 'bi-receipt' },
          { cat: 'เงินกู้', label: 'เงินกู้', icon: 'bi-bank' }
        ]
      }];

      const existingCatSet = new Set(baseGroups.flatMap(g => g.cats.map(cc => cc.cat)));
      activeCats.forEach(c => {
        if (!c || !c.name || existingCatSet.has(c.name)) return;
        existingCatSet.add(c.name);
        if (c.dir === 'in') {
          baseGroups[0].cats.push({ cat: c.name, label: c.name, icon: 'bi-plus-circle-fill' });
        } else if (c.group === 'ingredients') {
          baseGroups[1].cats.push({ cat: c.name, label: c.name, icon: 'bi-basket2-fill' });
        } else if (c.group === 'packaging') {
          baseGroups[1].cats.push({ cat: c.name, label: c.name, icon: 'bi-box-seam-fill' });
        } else {
          baseGroups[3].cats.push({ cat: c.name, label: c.name, icon: 'bi-receipt-cutoff' });
        }
      });

      return baseGroups;
    }, [rangeTx]);

    // Collapsible state per group — default all expanded.
    const [expandedGroups, setExpandedGroups] = useState(() => new Set(GROUPS.map(g => g.id)));
    const toggleGroup = id => setExpandedGroups(prev => {
      const next = new Set(prev);
      if (next.has(id)) next.delete(id); else next.add(id);
      return next;
    });

    // Match every group card's height to the first card's ("บริการประจำวัน") natural
    // content height, so a short card (e.g. "การตลาด" with no activity) doesn't collapse
    // to a fraction of the others' size — measured via ref instead of a guessed fixed
    // px value, since how tall the first card needs to be depends on how many of its
    // categories actually have activity in the selected date range.
    const groupPanelRefs = useRef([]);
    const [groupMatchHeight, setGroupMatchHeight] = useState(null);
    useLayoutEffect(() => {
      const firstEl = groupPanelRefs.current[0];
      if (firstEl) setGroupMatchHeight(firstEl.offsetHeight);
    }, [expandedGroups, startDate, endDate, reportViewId]);
    const groupTotals = g => g.cats.reduce((acc, cc) => {
      const d = catData(cc.cat);
      if (!d.isSummaryOnly) { acc.inAmt += d.inAmt; acc.outAmt += d.outAmt; }
      // acc.outAmt handled above
      acc.count += d.count;
      return acc;
    }, { inAmt: 0, outAmt: 0, count: 0 });

    // Today/yesterday-scoped figures for the 4 new top cards — pure client-side
    // re-slicing of the SAME branch.tx array the range figures above already use; no
    // new data source, no backend change. "รายได้รับแล้ว" (Card 2) reads the same
    // today-in total as Card 1, since every branch.tx row already represents a
    // recorded/settled transaction (there's no separate "pending today" concept in
    // the data model) — shown as its own card per the spec, with its own count.
    const todayISOStr = useMemo(() => todayISO(), []);
    const yesterdayISOStr = useMemo(() => {
      // `new Date(dateStr + 'T00:00:00')` parses as LOCAL midnight, but the old
      // `.toISOString()` readback converted back to UTC before slicing, silently losing a
      // day for any timezone ahead of UTC (same bug class as todayISO() above) — read the
      // shifted date back with local getters instead.
      const d = new Date(todayISOStr + 'T00:00:00');
      d.setDate(d.getDate() - 1);
      return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
    }, [todayISOStr]);
    const todayTx = useMemo(() => adjustedTx.filter(t => !t.excludeFromTotals && !t.isAuditLog && !_isDailyOrphanDep(t) && !_isDailyInternalDep(t) && t.date === todayISOStr), [adjustedTx, todayISOStr]);
    const yesterdayTx = useMemo(() => adjustedTx.filter(t => !t.excludeFromTotals && !t.isAuditLog && !_isDailyOrphanDep(t) && !_isDailyInternalDep(t) && t.date === yesterdayISOStr), [adjustedTx, yesterdayISOStr]);
    const todayIn = useMemo(() => todayTx.filter(t => t.dir === 'in').reduce((s, t) => s + t.amount, 0), [todayTx]);
    const todayOut = useMemo(() => todayTx.filter(t => t.dir === 'out').reduce((s, t) => s + t.amount, 0), [todayTx]);
    const yesterdayIn = useMemo(() => yesterdayTx.filter(t => t.dir === 'in').reduce((s, t) => s + t.amount, 0), [yesterdayTx]);
    const todayVsYesterdayPct = yesterdayIn > 0 ? Math.round((todayIn - yesterdayIn) / yesterdayIn * 100) : (todayIn > 0 ? 100 : 0);

    // Get details of selected category
    const selectedCatTxs = useMemo(() => {
      if (!selectedCat) return [];
      return rangeTx.filter(t => t.category === selectedCat).sort((a, b) => b.date.localeCompare(a.date));
    }, [rangeTx, selectedCat]);

    // Monochrome Black/Gray row icons for modern visual hierarchy
    const renderCatRow = (cc, idx, isTop) => {
      const d = catData(cc.cat);
      if (d.count === 0) return null;
      const isGray = !!d.isSummaryOnly;
      const iconBg = isGray ? '#f4f4f5' : (isTop ? '#09090b' : '#f4f4f5');
      const iconColor = isGray ? '#71717a' : (isTop ? '#ffffff' : '#18181b');
      const iconBorder = isTop && !isGray ? '1px solid #09090b' : '1px solid #e4e4e7';
      return /*#__PURE__*/React.createElement("div", {
        key: cc.cat,
        onClick: () => setSelectedCat(cc.cat),
        style: { display: 'flex', alignItems: 'center', gap: '10px', padding: isTop ? '10px 14px' : '8px 14px', cursor: 'pointer', background: isTop ? '#fafafa' : 'transparent', borderBottom: '1px dashed #f4f4f5', transition: 'background 0.14s ease' },
        onMouseEnter: e => { e.currentTarget.style.background = '#f4f4f5'; },
        onMouseLeave: e => { e.currentTarget.style.background = isTop ? '#fafafa' : 'transparent'; }
      }, /*#__PURE__*/React.createElement("span", {
        style: { width: '16px', fontSize: '11px', fontWeight: '700', color: '#71717a', textAlign: 'right', flexShrink: 0 }
      }, idx + 1), /*#__PURE__*/React.createElement("div", {
        style: { width: isTop ? '32px' : '28px', height: isTop ? '32px' : '28px', borderRadius: '8px', background: iconBg, border: iconBorder, display: 'flex', alignItems: 'center', justifyContent: 'center', flexShrink: 0 }
      }, /*#__PURE__*/React.createElement("i", { className: `bi ${cc.icon}`, style: { color: iconColor, fontSize: isTop ? '13px' : '12px' } })),
      /*#__PURE__*/React.createElement("div", { style: { flex: 1, minWidth: 0, display: 'flex', flexDirection: 'column', gap: '1px' } },
        /*#__PURE__*/React.createElement("span", { style: { fontSize: isTop ? '13px' : '12px', fontWeight: isTop ? '800' : '600', color: '#09090b', whiteSpace: 'nowrap', overflow: 'hidden', textOverflow: 'ellipsis' } }, cc.label),
        /*#__PURE__*/React.createElement("span", { style: { fontSize: '10px', fontWeight: '600', color: '#71717a', whiteSpace: 'nowrap' } }, d.count, isGray ? " รายการ (สรุป)" : " รายการ")
      ),
      /*#__PURE__*/React.createElement("div", { style: { minWidth: '64px', textAlign: 'right', fontSize: isTop ? '13px' : '12px', fontWeight: '700', color: isGray ? '#71717a' : (d.outAmt > 0 ? '#dc2626' : '#a1a1aa'), fontFamily: FONT, flexShrink: 0 } }, d.outAmt > 0 ? baht(d.outAmt) : '—'),
      /*#__PURE__*/React.createElement("div", { style: { minWidth: '64px', textAlign: 'right', fontSize: isTop ? '13px' : '12px', fontWeight: '700', color: d.inAmt > 0 ? '#16a34a' : '#a1a1aa', fontFamily: FONT, flexShrink: 0 } }, d.inAmt > 0 ? baht(d.inAmt) : '—'));
    };

    const catColHeader = /*#__PURE__*/React.createElement("div", {
      style: { display: 'flex', alignItems: 'center', gap: '10px', padding: '0 14px 6px', borderBottom: '1px solid #f4f4f5' }
    }, /*#__PURE__*/React.createElement("div", { style: { width: '16px', flexShrink: 0 } }),
       /*#__PURE__*/React.createElement("div", { style: { width: '28px', flexShrink: 0 } }),
       /*#__PURE__*/React.createElement("div", { style: { flex: 1, minWidth: 0, fontSize: '10.5px', fontWeight: '700', color: '#71717a' } }, "หมวดหมู่"),
       /*#__PURE__*/React.createElement("div", { style: { minWidth: '64px', textAlign: 'right', fontSize: '10.5px', fontWeight: '700', color: '#dc2626', flexShrink: 0 } }, "รายจ่าย"),
       /*#__PURE__*/React.createElement("div", { style: { minWidth: '64px', textAlign: 'right', fontSize: '10.5px', fontWeight: '700', color: '#16a34a', flexShrink: 0 } }, "รายรับ"));

    const renderGroupPanel = (g, groupIdx) => {
      const t = groupTotals(g);
      const isOpen = expandedGroups.has(g.id);
      const sortedCats = [...g.cats].sort((a, b) => {
        const da = catData(a.cat), db = catData(b.cat);
        return (db.inAmt + db.outAmt) - (da.inAmt + da.outAmt);
      });
      const displayCats = g.rowCap ? sortedCats.slice(0, g.rowCap) : sortedCats;
      const rows = displayCats.map((cc, idx) => renderCatRow(cc, idx, idx === 0)).filter(Boolean);
      const activeCatsCount = sortedCats.filter(cc => catData(cc.cat).count > 0).length;
      const groupMetricAvg = Math.round((g.kind === 'income' ? t.inAmt : (t.outAmt || t.inAmt)) / rangeDaysCount);

      const footerNode = rows.length > 0 && (() => {
        if (g.kind === 'expense' || (t.outAmt > 0 && t.inAmt === 0)) {
          return /*#__PURE__*/React.createElement("div", {
            style: { margin: '6px 14px 14px', padding: '10px 14px', borderRadius: '11px', background: '#fef2f2', border: '1px solid #fecaca', display: 'flex', alignItems: 'center', justifyContent: 'space-between', gap: '8px' }
          },
            /*#__PURE__*/React.createElement("span", { style: { fontSize: '12px', fontWeight: '700', color: '#991b1b' } }, "รวมรายจ่ายกลุ่มนี้"),
            /*#__PURE__*/React.createElement("span", { style: { fontSize: '16px', fontWeight: '800', color: '#dc2626', fontFamily: FONT } }, baht(t.outAmt))
          );
        }
        if (g.kind === 'income' || (t.inAmt > 0 && t.outAmt === 0)) {
          return /*#__PURE__*/React.createElement("div", {
            style: { margin: '6px 14px 14px', padding: '10px 14px', borderRadius: '11px', background: '#f0fdf4', border: '1px solid #bbf7d0', display: 'flex', alignItems: 'center', justifyContent: 'space-between', gap: '8px' }
          },
            /*#__PURE__*/React.createElement("span", { style: { fontSize: '12px', fontWeight: '700', color: '#166534' } }, "รวมรายรับกลุ่มนี้"),
            /*#__PURE__*/React.createElement("span", { style: { fontSize: '16px', fontWeight: '800', color: '#16a34a', fontFamily: FONT } }, baht(t.inAmt))
          );
        }
        return /*#__PURE__*/React.createElement("div", {
          style: { margin: '6px 14px 14px', padding: '10px 14px', borderRadius: '11px', background: '#f8fafc', border: '1px solid #e4e4e7', display: 'flex', alignItems: 'center', justifyContent: 'space-between', gap: '8px', flexWrap: 'wrap' }
        },
          /*#__PURE__*/React.createElement("span", { style: { fontSize: '12px', fontWeight: '700', color: '#3f3f46' } }, "สรุปกลุ่มนี้"),
          /*#__PURE__*/React.createElement("div", { style: { display: 'flex', alignItems: 'center', gap: '10px', fontSize: '13px', fontWeight: '800', fontFamily: FONT } },
            /*#__PURE__*/React.createElement("span", { style: { color: '#16a34a' } }, "+", baht(t.inAmt)),
            /*#__PURE__*/React.createElement("span", { style: { color: '#dc2626' } }, "-", baht(t.outAmt))
          )
        );
      })();

      const panelEl = /*#__PURE__*/React.createElement(Panel, { className: "p-0", style: { overflow: 'hidden', display: 'flex', flexDirection: 'column', flex: '1', border: '1.5px solid #e4e4e7', borderRadius: '16px', background: '#ffffff' } },
        /*#__PURE__*/React.createElement("div", {
          onClick: () => toggleGroup(g.id),
          style: { display: 'flex', alignItems: 'center', justifyContent: 'space-between', padding: '14px 16px 12px', gap: '10px', cursor: 'pointer' }
        },
          /*#__PURE__*/React.createElement("div", { style: { display: 'flex', alignItems: 'center', gap: '10px', minWidth: 0, flex: 1 } },
            /*#__PURE__*/React.createElement("div", { style: { width: '34px', height: '34px', borderRadius: '10px', background: g.color || '#09090b', color: '#ffffff', display: 'flex', alignItems: 'center', justifyContent: 'center', flexShrink: 0, fontSize: '15px' } },
              /*#__PURE__*/React.createElement("i", { className: `bi ${g.icon}` })
            ),
            /*#__PURE__*/React.createElement("div", { style: { minWidth: 0, flex: 1 } },
              /*#__PURE__*/React.createElement("div", { style: { fontWeight: '800', fontSize: '14px', color: '#09090b', lineHeight: 1.25, whiteSpace: 'nowrap', overflow: 'hidden', textOverflow: 'ellipsis' } }, g.label),
              /*#__PURE__*/React.createElement("div", { style: { display: 'flex', alignItems: 'center', gap: '6px', flexWrap: 'wrap', marginTop: '2px' } },
                /*#__PURE__*/React.createElement("span", { style: { fontSize: '11px', fontWeight: '600', color: '#71717a' } }, `${activeCatsCount} หมวดหมู่มีรายการ`),
                /*#__PURE__*/React.createElement("span", { style: { fontSize: '10.5px', fontWeight: '700', color: '#0284c7' } }, `· เฉลี่ย ${baht(groupMetricAvg)}/วัน`)
              )
            )
          ),
          /*#__PURE__*/React.createElement("span", {
            style: { background: '#fafafa', border: '1px solid #e4e4e7', borderRadius: '99px', padding: '4px 10px', fontSize: '11px', fontWeight: '700', color: '#52525b', display: 'inline-flex', alignItems: 'center', gap: '4px', flexShrink: 0, whiteSpace: 'nowrap' }
          }, "ดูทั้งหมด", /*#__PURE__*/React.createElement("i", { className: `bi bi-chevron-${isOpen ? 'up' : 'right'}` }))
        ),
        isOpen && /*#__PURE__*/React.createElement(React.Fragment, null,
          rows.length > 0 && catColHeader,
          /*#__PURE__*/React.createElement("div", { style: { padding: rows.length ? '2px 0 4px' : '0 16px 14px', flex: 1 } },
            rows.length ? rows : /*#__PURE__*/React.createElement("div", { style: { textAlign: 'center', color: '#a1a1aa', fontSize: '12px', padding: '16px 0' } }, "ไม่มีรายการในช่วงเวลาที่เลือก")
          ),
          footerNode
        ));
      return /*#__PURE__*/React.createElement("div", {
        key: g.id,
        ref: el => { groupPanelRefs.current[groupIdx] = el; },
        style: { display: 'flex', flexDirection: 'column', minHeight: (groupIdx !== 0 && groupMatchHeight) ? groupMatchHeight + 'px' : undefined }
      }, panelEl);
    };

    const HEADER_CARD_SHADOW = '0 1px 2px rgba(9,9,11,0.04), 0 2px 8px rgba(9,9,11,0.04)';
    const HEADER_CARD_SHADOW_HOVER = '0 4px 12px rgba(9,9,11,0.08)';
    const liftOnEnter = e => { e.currentTarget.style.boxShadow = HEADER_CARD_SHADOW_HOVER; e.currentTarget.style.transform = 'translateY(-1px)'; };
    const liftOnLeave = e => { e.currentTarget.style.boxShadow = HEADER_CARD_SHADOW; e.currentTarget.style.transform = 'translateY(0)'; };

    const dailySnapCheck = (window.MalaFinanceKit && typeof window.MalaFinanceKit.getPeriodLedgerSnapshot === 'function')
      ? window.MalaFinanceKit.getPeriodLedgerSnapshot('range', null, null, reportViewId, { startCE: _posEnsureCE(startDate), endCE: _posEnsureCE(endDate) })
      : null;
    const isDailySnapSynced = !dailySnapCheck || (Math.abs(Math.round(totalIn) - dailySnapCheck.totalIncome) < 1 && Math.abs(Math.round(totalOut) - dailySnapCheck.totalExpense) < 1);
    const isTodayRangeSelected = startDate === todayISOStr && endDate === todayISOStr;

    const headerRow = /*#__PURE__*/React.createElement("div", {
      className: "flex flex-wrap items-center justify-between gap-3",
      style: { marginBottom: '16px' }
    }, /*#__PURE__*/React.createElement("div", {
      style: { display: 'flex', alignItems: 'center', gap: '10px', flexWrap: 'wrap' }
    }, /*#__PURE__*/React.createElement("h1", {
      style: { fontSize: '18.5px', fontWeight: '800', color: '#09090b', margin: 0, letterSpacing: '-0.2px' }
    }, "สรุปรายวันและรายงานรายได้"), /*#__PURE__*/React.createElement("span", {
      style: {
        display: 'inline-flex',
        alignItems: 'center',
        gap: '5px',
        padding: '4px 10px',
        borderRadius: '999px',
        fontSize: '11px',
        fontWeight: '700',
        background: isDailySnapSynced ? '#f0fdf4' : '#fef2f2',
        color: isDailySnapSynced ? '#16a34a' : '#dc2626',
        border: `1px solid ${isDailySnapSynced ? '#bbf7d0' : '#fecaca'}`
      }
    }, /*#__PURE__*/React.createElement("i", { className: `bi ${isDailySnapSynced ? 'bi-check-circle-fill' : 'bi-exclamation-triangle-fill'}` }),
       isDailySnapSynced ? 'ซิงค์ตรงกับบันทึกรายการ & บัญชี 100%' : 'ยอดกำลังอัปเดตซิงค์...')),
    /*#__PURE__*/React.createElement("div", {
      style: { display: 'flex', alignItems: 'stretch', gap: '8px', flexWrap: 'wrap' }
    }, (branches && branches.length > 0) && (() => {
      const isSingleReportStore = branches.length <= 1;
      const activeBranchName = (!isSingleReportStore && reportViewId === 'all') ? 'ทั้งหมดทุกสาขา' : ((branches.find(b => b.id === reportViewId) || branches[0] || {}).name || 'TRUST.');
      return React.createElement("div", {
        onClick: isSingleReportStore ? undefined : cycleBranchView,
        onMouseEnter: isSingleReportStore ? undefined : liftOnEnter,
        onMouseLeave: isSingleReportStore ? undefined : liftOnLeave,
        title: isSingleReportStore ? activeBranchName : "คลิกเพื่อสลับสาขา",
        style: { cursor: isSingleReportStore ? 'default' : 'pointer', border: '1.5px solid #e4e4e7', boxShadow: HEADER_CARD_SHADOW, transition: 'box-shadow .18s ease, transform .18s ease', borderRadius: '12px', padding: '7px 14px', background: '#fff', display: 'flex', alignItems: 'center', gap: '10px', userSelect: 'none', minWidth: '150px' }
      },
        React.createElement("div", { style: { width: '32px', height: '32px', borderRadius: '9px', background: '#f4f4f5', border: '1px solid #e4e4e7', display: 'flex', alignItems: 'center', justifyContent: 'center', flexShrink: 0 } },
          React.createElement("i", { className: (!isSingleReportStore && reportViewId === 'all') ? 'bi bi-collection-fill' : 'bi bi-shop', style: { color: '#18181b', fontSize: '14px' } })
        ),
        React.createElement("div", { style: { flex: 1, minWidth: 0 } },
          React.createElement("div", { style: { fontSize: '10px', color: '#71717a', fontWeight: 700, marginBottom: '1px', letterSpacing: '0.2px' } }, isSingleReportStore ? "ร้านค้า" : "สาขา"),
          React.createElement("div", { style: { fontSize: '13px', fontWeight: 800, color: '#09090b', whiteSpace: 'nowrap', overflow: 'hidden', textOverflow: 'ellipsis' } }, activeBranchName)
        ),
        (!isSingleReportStore && setActiveId) && React.createElement("i", { className: 'bi bi-arrow-repeat', style: { color: '#71717a', fontSize: '13px', flexShrink: 0 } })
      );
    })(), (() => {
      const openReportDatePicker = () => {
        window.openRentalDatePicker({
          anchorStart: startDate,
          anchorEnd: endDate,
          mode: 'daily',
          showHourlyToggle: false,
          onConfirm: (startISO, endISO) => {
            const thirtyDaysAgo = addDaysISO(todayISO(), -30);
            const hasData = (effectiveBranch.tx || []).some(t => t.date >= startISO && t.date <= endISO);
            if (startISO < thirtyDaysAgo && !hasData) {
              setPendingRange({ start: startISO, end: endISO });
              setSelectedScope('custom');
              setShowOnDemandModal(true);
            } else {
              setStartDate(startISO);
              setEndDate(endISO);
            }
          }
        });
      };
      return React.createElement("div", {
        onClick: openReportDatePicker,
        onMouseEnter: liftOnEnter,
        onMouseLeave: liftOnLeave,
        style: { cursor: 'pointer', border: '1.5px solid #e4e4e7', boxShadow: HEADER_CARD_SHADOW, transition: 'box-shadow .18s ease, transform .18s ease', borderRadius: '12px', padding: '7px 14px', background: '#fff', display: 'flex', alignItems: 'center', gap: '10px', userSelect: 'none', minWidth: '220px' }
      },
        React.createElement("div", { style: { width: '32px', height: '32px', borderRadius: '9px', background: '#f4f4f5', border: '1px solid #e4e4e7', display: 'flex', alignItems: 'center', justifyContent: 'center', flexShrink: 0 } },
          React.createElement("i", { className: 'bi bi-calendar-range-fill', style: { color: '#18181b', fontSize: '14px' } })
        ),
        React.createElement("div", { style: { flex: 1, minWidth: 0 } },
          React.createElement("div", { style: { fontSize: '10px', color: '#71717a', fontWeight: 700, marginBottom: '1px' } }, "ช่วงวันที่รายงาน"),
          React.createElement("div", { style: { fontSize: '13px', fontWeight: 800, color: '#09090b', whiteSpace: 'nowrap' } }, `${fmtDate(startDate)} — ${fmtDate(endDate)}`)
        ),
        React.createElement("i", { className: 'bi bi-chevron-down', style: { color: '#71717a', fontSize: '12px' } })
      );
    })(), /*#__PURE__*/React.createElement("button", {
      onClick: () => { const t = todayISO(); setStartDate(t); setEndDate(t); },
      onMouseEnter: e => { if (!isTodayRangeSelected) e.currentTarget.style.background = '#f4f4f5'; },
      onMouseLeave: e => { if (!isTodayRangeSelected) e.currentTarget.style.background = '#ffffff'; },
      className: "no-print",
      style: { display: 'inline-flex', alignItems: 'center', gap: '6px', padding: '0 14px', minHeight: '46px', background: isTodayRangeSelected ? '#09090b' : '#ffffff', border: `1.5px solid ${isTodayRangeSelected ? '#09090b' : '#e4e4e7'}`, borderRadius: '12px', cursor: 'pointer', fontSize: '12.5px', fontWeight: '700', color: isTodayRangeSelected ? '#ffffff' : '#18181b', fontFamily: FONT, transition: 'all .15s ease' }
    }, /*#__PURE__*/React.createElement("i", { className: "bi bi-calendar-day-fill", style: { fontSize: '13px' } }), "วันนี้"), /*#__PURE__*/React.createElement("button", {
      onClick: handleOpenCapturePicker,
      onMouseEnter: e => { e.currentTarget.style.transform = 'translateY(-1px)'; e.currentTarget.style.boxShadow = '0 6px 16px rgba(9,9,11,0.22)'; },
      onMouseLeave: e => { e.currentTarget.style.transform = 'translateY(0)'; e.currentTarget.style.boxShadow = '0 2px 6px rgba(9,9,11,0.12)'; },
      className: "no-print",
      style: { display: 'inline-flex', alignItems: 'center', justifyContent: 'center', gap: '7px', padding: '0 18px', minHeight: '46px', background: '#09090b', border: 'none', borderRadius: '12px', cursor: 'pointer', fontSize: '13px', fontWeight: '700', color: '#ffffff', fontFamily: FONT, boxShadow: '0 2px 6px rgba(9,9,11,0.12)', transition: 'transform .15s ease, box-shadow .15s ease' }
    }, /*#__PURE__*/React.createElement("i", { className: "bi bi-image-fill", style: { fontSize: '14px' } }), "บันทึกภาพ 4:3")));

    const todayTotalAbs = todayIn + todayOut;
    const todayInPct = todayTotalAbs > 0 ? Math.round(todayIn / todayTotalAbs * 100) : 100;
    const todayOutPct = todayTotalAbs > 0 ? Math.round(todayOut / todayTotalAbs * 100) : 0;
    const avgInPerDayDaily = Math.round(totalIn / Math.max(1, rangeDaysCount));
    const avgOutPerDayDaily = Math.round(totalOut / Math.max(1, rangeDaysCount));

    // Modern White/Gray Stat Card with Single-Color Monochrome Icon & Red/Green/Blue Semantic Accents
    const miniStatCard = (label, value, badgeText, iconClass, valColor, badgeBg, badgeColor, extra) => /*#__PURE__*/React.createElement("div", {
      style: { background: '#ffffff', border: '1.5px solid #e4e4e7', borderRadius: '16px', padding: '16px 18px', display: 'flex', flexDirection: 'column', justifyContent: 'space-between', gap: '8px', boxShadow: '0 2px 8px rgba(0,0,0,0.03)' }
    },
      /*#__PURE__*/React.createElement("div", { style: { display: 'flex', alignItems: 'center', gap: '9px' } },
        /*#__PURE__*/React.createElement("div", { style: { width: '32px', height: '32px', borderRadius: '9px', background: '#f4f4f5', border: '1px solid #e4e4e7', display: 'flex', alignItems: 'center', justifyContent: 'center', flexShrink: 0 } },
          /*#__PURE__*/React.createElement("i", { className: `bi ${iconClass}`, style: { color: '#18181b', fontSize: '14px' } })
        ),
        /*#__PURE__*/React.createElement("span", { style: { fontSize: '12px', fontWeight: '700', color: '#52525b' } }, label)
      ),
      /*#__PURE__*/React.createElement("div", { style: { fontSize: '21px', fontWeight: '800', color: valColor || '#09090b', fontFamily: FONT, letterSpacing: '-0.02em' } }, value),
      /*#__PURE__*/React.createElement("span", { style: { alignSelf: 'flex-start', fontSize: '11px', fontWeight: '700', color: badgeColor, background: badgeBg, padding: '3px 9px', borderRadius: '99px' } }, badgeText),
      extra || null
    );

    const topCards = /*#__PURE__*/React.createElement("div", {
      className: "daily-top-cards-grid"
    },
    /*#__PURE__*/React.createElement("div", {
      className: "daily-hero-card",
      style: { background: 'linear-gradient(135deg, #09090b 0%, #27272a 100%)', borderRadius: '16px', padding: '18px 20px', color: '#ffffff', display: 'flex', alignItems: 'flex-start', justifyContent: 'space-between', gap: '12px', boxShadow: '0 8px 24px rgba(9,9,11,0.16)' }
    },
      /*#__PURE__*/React.createElement("div", { style: { flex: 1, minWidth: 0 } },
        /*#__PURE__*/React.createElement("div", { style: { fontSize: '11.5px', fontWeight: '700', color: '#a1a1aa', marginBottom: '4px' } }, "ยอดรับวันนี้ (สุทธิหน้าร้าน & ออนไลน์)"),
        /*#__PURE__*/React.createElement("div", { style: { fontSize: '28px', fontWeight: '800', lineHeight: 1.1, marginBottom: '8px', fontFamily: FONT, letterSpacing: '-0.02em' } }, baht(todayIn)),
        /*#__PURE__*/React.createElement("span", {
          style: {
            display: 'inline-flex',
            alignItems: 'center',
            gap: '4px',
            fontSize: '11px',
            fontWeight: '700',
            background: todayVsYesterdayPct >= 0 ? 'rgba(34,197,94,0.16)' : 'rgba(239,68,68,0.18)',
            color: todayVsYesterdayPct >= 0 ? '#4ade80' : '#f87171',
            padding: '3px 10px',
            borderRadius: '99px',
            marginBottom: '14px'
          }
        },
          /*#__PURE__*/React.createElement("i", { className: `bi bi-arrow-${todayVsYesterdayPct >= 0 ? 'up' : 'down'}-short` }), Math.abs(todayVsYesterdayPct), "% เทียบเมื่อวาน"),
        /*#__PURE__*/React.createElement("div", { style: { display: 'flex', flexDirection: 'column', gap: '10px', marginTop: '4px' } },
          /*#__PURE__*/React.createElement("div", null,
            /*#__PURE__*/React.createElement("div", { style: { display: 'flex', justifyContent: 'space-between', alignItems: 'center', fontSize: '13.5px', fontWeight: '700', color: '#e4e4e7', marginBottom: '5px', letterSpacing: '-0.1px' } }, /*#__PURE__*/React.createElement("span", null, "สัดส่วนรายรับ"), /*#__PURE__*/React.createElement("span", { style: { color: '#4ade80', fontWeight: '800' } }, todayInPct, "%")),
            /*#__PURE__*/React.createElement("div", { style: { height: '9px', borderRadius: '99px', background: 'rgba(255,255,255,0.14)' } },
              /*#__PURE__*/React.createElement("div", { style: { height: '100%', width: `${todayInPct}%`, borderRadius: '99px', background: '#22c55e' } }))
          ),
          /*#__PURE__*/React.createElement("div", null,
            /*#__PURE__*/React.createElement("div", { style: { display: 'flex', justifyContent: 'space-between', alignItems: 'center', fontSize: '13.5px', fontWeight: '700', color: '#e4e4e7', marginBottom: '5px', letterSpacing: '-0.1px' } }, /*#__PURE__*/React.createElement("span", null, "สัดส่วนรายจ่าย"), /*#__PURE__*/React.createElement("span", { style: { color: '#f87171', fontWeight: '800' } }, todayOutPct, "%")),
            /*#__PURE__*/React.createElement("div", { style: { height: '9px', borderRadius: '99px', background: 'rgba(255,255,255,0.14)' } },
              /*#__PURE__*/React.createElement("div", { style: { height: '100%', width: `${todayOutPct}%`, borderRadius: '99px', background: '#ef4444' } }))
          )
        )
      ),
      /*#__PURE__*/React.createElement("div", { style: { flexShrink: 0, width: '48px', height: '48px', borderRadius: '14px', background: 'rgba(255,255,255,0.08)', border: '1px solid rgba(255,255,255,0.14)', display: 'flex', alignItems: 'center', justifyContent: 'center' } },
        /*#__PURE__*/React.createElement("i", { className: 'bi bi-graph-up-arrow', style: { fontSize: '22px', color: '#ffffff' } })
      )
    ),
    miniStatCard("รายได้รวมช่วงที่เลือก", baht(totalIn), `${rangeIn.length} รายการ`, 'bi-cash-stack', '#09090b', '#dcfce7', '#16a34a',
      /*#__PURE__*/React.createElement("div", { style: { display: 'flex', flexDirection: 'column', gap: '3px', paddingTop: '6px', borderTop: '1px dashed #e4e4e7', fontSize: '10.5px', fontWeight: '700' } },
        /*#__PURE__*/React.createElement("div", { style: { color: '#52525b' } }, `เงินสด ${baht(cashIn)} · โอน ${baht(transferIn)}`),
        /*#__PURE__*/React.createElement("div", { style: { color: '#0284c7' } }, `เฉลี่ยรับ ${baht(avgInPerDayDaily)}/วัน`)
      )),
    miniStatCard("รายจ่ายรวมช่วงที่เลือก", baht(totalOut), `${rangeOut.length} รายการ`, 'bi-receipt', '#dc2626', '#fee2e2', '#dc2626',
      /*#__PURE__*/React.createElement("div", { style: { display: 'flex', flexDirection: 'column', gap: '3px', paddingTop: '6px', borderTop: '1px dashed #e4e4e7', fontSize: '10.5px', fontWeight: '700' } },
        /*#__PURE__*/React.createElement("div", { style: { color: '#52525b' } }, `กำไรสุทธิช่วงนี้ `, /*#__PURE__*/React.createElement("span", { style: { color: net >= 0 ? '#16a34a' : '#dc2626' } }, baht(net))),
        /*#__PURE__*/React.createElement("div", { style: { color: '#0284c7' } }, `เฉลี่ยจ่าย ${baht(avgOutPerDayDaily)}/วัน`)
      )),
    miniStatCard("ค่าเฉลี่ยสุทธิ / วัน", baht(avgNetPerDay), `ช่วง ${rangeDaysCount} วัน`, 'bi-calculator-fill', '#0284c7', '#e0f2fe', '#0284c7',
      /*#__PURE__*/React.createElement("div", { style: { display: 'flex', alignItems: 'center', gap: '4px', paddingTop: '6px', borderTop: '1px dashed #e4e4e7', fontSize: '10.5px', color: vsPrevPeriodPct >= 0 ? '#16a34a' : '#dc2626', fontWeight: '700' } },
        /*#__PURE__*/React.createElement("i", { className: `bi bi-arrow-${vsPrevPeriodPct >= 0 ? 'up' : 'down'}-short` }),
        Math.abs(vsPrevPeriodPct), "% เทียบช่วงก่อนหน้า (", fmtDate(prevPeriod.prevStart), " — ", fmtDate(prevPeriod.prevEnd), ")"
      )));

    const outstandingBanner = totalOutstanding > 0 && /*#__PURE__*/React.createElement("button", {
      type: "button",
      onClick: () => { if (typeof setTab === 'function') setTab('tx'); },
      title: 'เปิดหน้าบันทึกรายการเพื่อดูออร์เดอร์ที่ยังไม่ชำระเงิน',
      className: "no-print",
      style: { background: '#ffffff', border: '1.5px solid #e4e4e7', borderRadius: '14px', padding: '12px 16px', marginBottom: '12px', display: 'flex', alignItems: 'center', justifyContent: 'space-between', flexWrap: 'wrap', gap: '8px', width: '100%', cursor: 'pointer', fontFamily: FONT, textAlign: 'left', boxShadow: '0 2px 6px rgba(0,0,0,0.03)' }
    }, /*#__PURE__*/React.createElement("div", {
      style: { display: 'flex', alignItems: 'center', gap: '9px' }
    }, /*#__PURE__*/React.createElement("div", {
      style: { width: '30px', height: '30px', borderRadius: '8px', background: '#f4f4f5', border: '1px solid #e4e4e7', display: 'flex', alignItems: 'center', justifyContent: 'center', flexShrink: 0 }
    }, /*#__PURE__*/React.createElement("i", {
      className: 'bi bi-clock-history',
      style: { color: '#18181b', fontSize: '14px' }
    })), /*#__PURE__*/React.createElement("span", {
      style: { fontSize: '12.5px', fontWeight: '700', color: '#18181b' }
    }, `ออร์เดอร์รอชำระเงิน ${outstandingRentals.length} รายการ`), setTab && /*#__PURE__*/React.createElement("i", { className: 'bi bi-chevron-right', style: { color: '#71717a', fontSize: '12px' } })), /*#__PURE__*/React.createElement("span", {
      style: { fontSize: '16px', fontWeight: '800', color: '#dc2626' }
    }, baht(totalOutstanding)));

    const trendChart = dailyTrend.length > 1 && (() => {
      const maxAbs = Math.max(1, ...dailyTrend.map(d => Math.abs(d.in - d.out)));
      const showEveryLabel = dailyTrend.length <= 10;
      const sortedNets = dailyTrend.map(d => d.in - d.out).sort((a, b) => b - a);
      const qCount = Math.max(1, Math.ceil(dailyTrend.length * 0.25));
      const top25Threshold = sortedNets[qCount - 1];
      const bottom25Threshold = sortedNets[sortedNets.length - qCount];
      const formatShort = num => {
        const a = Math.abs(num);
        if (a >= 1000000) return (a / 1000000).toFixed(1).replace('.0', '') + 'M';
        if (a >= 1000) return (a / 1000).toFixed(1).replace('.0', '') + 'k';
        return a;
      };

      return /*#__PURE__*/React.createElement("div", {
        className: "no-print",
        style: { display: 'flex', flexDirection: 'column', background: '#ffffff', border: '1.5px solid #e4e4e7', borderRadius: '16px', padding: '16px 18px', marginBottom: '0', boxShadow: '0 2px 8px rgba(0,0,0,0.03)', flex: 1, minHeight: '200px' }
      },
        /*#__PURE__*/React.createElement("div", { style: { fontSize: '13px', fontWeight: '800', color: '#09090b', marginBottom: '12px', display: 'flex', justifyContent: 'space-between', alignItems: 'center', gap: '8px', flexWrap: 'wrap' } },
          /*#__PURE__*/React.createElement("span", null, "แนวโน้มกำไร/ขาดทุนรายวัน"),
          /*#__PURE__*/React.createElement("div", { style: { display: 'flex', alignItems: 'center', gap: '10px', fontSize: '10.5px', fontWeight: '700' } },
            /*#__PURE__*/React.createElement("span", { style: { color: '#16a34a' } }, "● กำไร"),
            /*#__PURE__*/React.createElement("span", { style: { color: '#dc2626' } }, "● ติดลบ"),
            /*#__PURE__*/React.createElement("span", { style: { color: '#0284c7' } }, `เฉลี่ย ${baht(avgNetPerDay)}/วัน`)
          )
        ),
        /*#__PURE__*/React.createElement("div", { style: { display: 'flex', alignItems: 'flex-end', justifyContent: 'center', gap: '5px', flex: 1, overflowX: 'auto', paddingBottom: '2px' } },
          dailyTrend.map(d => {
            const dNet = d.in - d.out;
            const hPct = Math.max(3, Math.round(Math.abs(dNet) / maxAbs * (showEveryLabel ? 80 : 90)));
            const isTop25 = dNet >= top25Threshold;
            const isBottom25 = dNet <= bottom25Threshold;
            const highlight = (isTop25 || isBottom25) && Math.abs(dNet) > 0;
            const barColor = dNet >= 0 ? '#16a34a' : '#dc2626';

            return /*#__PURE__*/React.createElement("div", {
              key: d.date,
              title: `${fmtDate(d.date)}: ${dNet >= 0 ? '+' : ''}${baht(dNet)}`,
              style: { display: 'flex', flexDirection: 'column', justifyContent: 'flex-end', alignItems: 'center', height: '100%', flex: 1, minWidth: '16px', maxWidth: '40px' }
            },
              highlight && /*#__PURE__*/React.createElement("div", { style: { fontSize: '9px', fontWeight: '800', color: barColor, marginBottom: '4px', whiteSpace: 'nowrap' } }, (dNet >= 0 ? '+' : '-') + formatShort(dNet)),
              /*#__PURE__*/React.createElement("div", { style: { width: '100%', height: `${hPct}%`, borderRadius: '5px 5px 0 0', background: barColor, opacity: highlight ? 1 : 0.68 } }),
              showEveryLabel && /*#__PURE__*/React.createElement("div", { style: { fontSize: '9.5px', color: '#71717a', marginTop: '4px', whiteSpace: 'nowrap' } }, fmtDate(d.date).split(' ')[0])
            );
          })
        )
      );
    })();

    const categoryModal = selectedCat && /*#__PURE__*/React.createElement("div", {
      onClick: e => { if (e.target === e.currentTarget) setSelectedCat(null); },
      style: { position: 'fixed', inset: 0, background: 'rgba(9,9,11,0.58)', zIndex: 80, display: 'flex', alignItems: 'center', justifyContent: 'center', padding: '16px', backdropFilter: 'blur(4px)' }
    }, /*#__PURE__*/React.createElement("div", {
      style: { background: '#fff', borderRadius: '18px', border: '1.5px solid #e4e4e7', width: '100%', maxWidth: '580px', maxHeight: '88vh', overflow: 'auto', boxShadow: '0 24px 64px rgba(0,0,0,0.22)' }
    },
    /*#__PURE__*/React.createElement("div", {
      style: { display: 'flex', alignItems: 'center', gap: '10px', padding: '14px 18px', borderBottom: '1px solid #f4f4f5', position: 'sticky', top: 0, background: '#fff', zIndex: 1 }
    },
      /*#__PURE__*/React.createElement("div", { style: { width: '28px', height: '28px', borderRadius: '8px', background: '#09090b', color: '#fff', display: 'flex', alignItems: 'center', justifyContent: 'center', flexShrink: 0 } },
        /*#__PURE__*/React.createElement("i", { className: "bi bi-list-ul", style: { fontSize: '14px' } })
      ),
      /*#__PURE__*/React.createElement("span", { style: { fontWeight: '800', fontSize: '14px', color: '#09090b', flex: 1 } }, `รายการหมวดหมู่: ${selectedCat}`),
      /*#__PURE__*/React.createElement("button", {
      onClick: () => setSelectedCat(null),
      style: { background: '#f4f4f5', border: '1px solid #e4e4e7', color: '#18181b', borderRadius: '8px', width: '28px', height: '28px', cursor: 'pointer', fontFamily: FONT, flexShrink: 0 }
    }, /*#__PURE__*/React.createElement("i", { className: 'bi bi-x-lg' }))
    ),
    /*#__PURE__*/React.createElement("div", { style: { padding: '16px 18px' } },
      selectedCatTxs.length === 0 ? /*#__PURE__*/React.createElement("div", {
        style: { textAlign: 'center', padding: '20px 0', color: '#71717a', fontSize: '13px' }
      }, "ไม่พบรายการธุรกรรมในหมวดหมู่ \"", selectedCat, "\" ในช่วงเวลาที่เลือก") : /*#__PURE__*/React.createElement("div", {
        style: { overflowX: 'auto' }
      }, /*#__PURE__*/React.createElement("table", {
        style: { width: '100%', borderCollapse: 'collapse', fontSize: '13px', borderRadius: '12px', overflow: 'hidden' }
      }, /*#__PURE__*/React.createElement("thead", null, /*#__PURE__*/React.createElement("tr", {
        style: { background: '#fafafa', borderBottom: '1.5px solid #e4e4e7', color: '#71717a', fontSize: '11px', fontWeight: '700' }
      }, /*#__PURE__*/React.createElement("th", { style: { padding: '10px 12px', textAlign: 'left' } }, "วันที่"),
         /*#__PURE__*/React.createElement("th", { style: { padding: '10px 12px', textAlign: 'center' } }, "ประเภท"),
         /*#__PURE__*/React.createElement("th", { style: { padding: '10px 12px', textAlign: 'left' } }, "รายการ"),
         /*#__PURE__*/React.createElement("th", { style: { padding: '10px 12px', textAlign: 'left' } }, "ลูกค้า / ผู้บันทึก"),
         /*#__PURE__*/React.createElement("th", { style: { padding: '10px 12px', textAlign: 'center' } }, "ช่องทาง"),
         /*#__PURE__*/React.createElement("th", { style: { padding: '10px 12px', textAlign: 'right' } }, "จำนวนเงิน"))),
      /*#__PURE__*/React.createElement("tbody", null, selectedCatTxs.map((t, idx) => {
        const amtColor = t.dir === 'out' ? '#dc2626' : '#16a34a';
        const amtSign = t.dir === 'out' ? '−' : '+';
        const isOrder = t.readonly === true;
        let whoDetails = '';
        if (isOrder) {
          whoDetails = /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("span", {
            style: { fontWeight: '600', color: '#09090b' }
          }, t.customerName), /*#__PURE__*/React.createElement("span", {
            style: { fontSize: '10px', color: '#52525b', marginLeft: '6px', background: '#f4f4f5', padding: '1px 6px', borderRadius: '4px' }
          }, "ลูกค้า"));
        } else {
          const hasCustName = t.customerName && t.customerName !== '—' && t.customerName.trim() !== '';
          whoDetails = /*#__PURE__*/React.createElement("div", null, hasCustName ? /*#__PURE__*/React.createElement(React.Fragment, null, /*#__PURE__*/React.createElement("div", {
            style: { fontWeight: '600', color: '#09090b' }
          }, t.customerName), /*#__PURE__*/React.createElement("div", {
            style: { fontSize: '10px', color: '#71717a' }
          }, "บันทึกโดย: ", t.createdBy)) : /*#__PURE__*/React.createElement(React.Fragment, null, /*#__PURE__*/React.createElement("div", {
            style: { fontWeight: '600', color: '#09090b' }
          }, t.createdBy), /*#__PURE__*/React.createElement("div", {
            style: { fontSize: '10px', color: '#71717a' }
          }, "ผู้บันทึก")));
        }
        return /*#__PURE__*/React.createElement("tr", {
          key: t.id || idx,
          style: { borderBottom: '1px solid #f4f4f5' }
        }, /*#__PURE__*/React.createElement("td", {
          style: { padding: '10px 12px', color: '#52525b', whiteSpace: 'nowrap' }
        }, fmtDate(t.date)), /*#__PURE__*/React.createElement("td", {
          style: { padding: '10px 12px', textAlign: 'center' }
        }, /*#__PURE__*/React.createElement("span", {
          style: { fontSize: '11px', background: t.dir === 'in' ? '#dcfce7' : '#fee2e2', color: t.dir === 'in' ? '#16a34a' : '#dc2626', padding: '2px 8px', borderRadius: '6px', fontWeight: '700' }
        }, t.dir === 'in' ? 'รายรับ' : 'รายจ่าย')), /*#__PURE__*/React.createElement("td", {
          style: { padding: '10px 12px', fontWeight: '500', minWidth: '150px', color: '#18181b' }
        }, t.item), /*#__PURE__*/React.createElement("td", {
          style: { padding: '10px 12px', minWidth: '130px' }
        }, whoDetails), /*#__PURE__*/React.createElement("td", {
          style: { padding: '10px 12px', textAlign: 'center' }
        }, /*#__PURE__*/React.createElement("span", {
          style: { fontSize: '11px', background: '#f4f4f5', color: '#18181b', border: '1px solid #e4e4e7', padding: '2px 8px', borderRadius: '99px', fontWeight: '600' }
        }, t.method === 'cash' ? 'เงินสด' : (t.method === 'split' ? 'แบ่งจ่าย' : 'เงินโอน'))), /*#__PURE__*/React.createElement("td", {
          style: { padding: '10px 12px', textAlign: 'right', fontWeight: '700', color: amtColor, whiteSpace: 'nowrap' }
        }, amtSign, baht(t.amount)));
      })))))));

    // Middle section: Chart + Top Income & Pending Banner
    const middleGrid = /*#__PURE__*/React.createElement("div", {
      id: "pos-daily-middle",
      className: "grid grid-cols-1 lg:grid-cols-12 gap-4 mb-4"
    },
      /*#__PURE__*/React.createElement("div", { className: "lg:col-span-7 flex flex-col gap-4", style: { minWidth: 0 } },
        trendChart
      ),
      /*#__PURE__*/React.createElement("div", { className: "lg:col-span-5 flex flex-col gap-4", style: { minWidth: 0 } },
        GROUPS.filter(g => g.id === 'daily').map((g, i) => renderGroupPanel({ ...g, label: 'ยอดขายและรายรับร้านกาแฟ (Top 5)', rowCap: 5 }, 0)),
        outstandingBanner
      )
    );

    // Bottom section: Responsive 4-column -> 2-column -> 1-column monochrome grid
    const bottomGrid = /*#__PURE__*/React.createElement("div", {
      id: "pos-daily-bottom",
      className: "daily-bottom-grid"
    },
      GROUPS.filter(g => ['materials', 'payroll', 'overhead', 'marketing'].includes(g.id)).map((g, i) => renderGroupPanel(g, i + 1))
    );

    // Sleek Obsidian Monochrome Banner for Unclosed Month
    const luxuryClosureBanner = unclosedPastMonth && /*#__PURE__*/React.createElement("div", {
      className: "no-print",
      style: {
        background: 'linear-gradient(135deg, #09090b 0%, #27272a 100%)',
        borderRadius: '14px',
        padding: '14px 18px',
        marginBottom: '14px',
        boxShadow: '0 8px 20px rgba(9, 9, 11, 0.16)',
        display: 'flex',
        alignItems: 'center',
        justifyContent: 'space-between',
        flexWrap: 'wrap',
        gap: '12px',
        border: '1px solid rgba(255, 255, 255, 0.12)',
        position: 'relative',
        overflow: 'hidden'
      }
    },
      /*#__PURE__*/React.createElement("div", {
      style: { display: 'flex', alignItems: 'center', gap: '12px', minWidth: '260px', flex: 1 }
    },
        /*#__PURE__*/React.createElement("div", {
      style: {
        width: '40px',
        height: '40px',
        borderRadius: '10px',
        background: 'rgba(255, 255, 255, 0.1)',
        border: '1px solid rgba(255, 255, 255, 0.18)',
        display: 'flex',
        alignItems: 'center',
        justifyContent: 'center',
        flexShrink: 0
      }
    },
          /*#__PURE__*/React.createElement("i", { className: 'bi bi-shield-lock-fill', style: { color: '#ffffff', fontSize: '18px' } })
    ),
        /*#__PURE__*/React.createElement("div", null,
          /*#__PURE__*/React.createElement("div", {
      style: { display: 'flex', alignItems: 'center', gap: '8px', flexWrap: 'wrap', marginBottom: '2px' }
    },
            /*#__PURE__*/React.createElement("span", {
      style: { fontSize: '14px', fontWeight: '800', color: '#ffffff', letterSpacing: '-0.2px' }
    }, `รอบบัญชี [เดือน${unclosedPastMonth.label}] สิ้นสุดแล้ว — ยังไม่ได้ทำการปิดยอดประจำเดือน`),
            /*#__PURE__*/React.createElement("span", {
      style: {
        fontSize: '10.5px',
        fontWeight: '700',
        background: 'rgba(255, 255, 255, 0.14)',
        color: '#f4f4f5',
        padding: '2px 8px',
        borderRadius: '999px',
        border: '1px solid rgba(255, 255, 255, 0.22)'
      }
    }, "รอปิดยอด")
    ),
          /*#__PURE__*/React.createElement("div", {
      style: { fontSize: '12px', color: '#a1a1aa', fontWeight: '500' }
    }, "ระบบแนะนำให้ตรวจสอบและกดปิดยอด เพื่อล็อกสรุปรายรับ-รายจ่ายอย่างเป็นทางการ")
    )
    ),
      /*#__PURE__*/React.createElement("div", {
      style: { display: 'flex', alignItems: 'center', gap: '8px' }
    },
        /*#__PURE__*/React.createElement("button", {
      type: "button",
      onClick: () => {
        setCloseTargetMonth(unclosedPastMonth);
        setCloseNotes('');
        setCloseAgreed(false);
        setShowCloseModal(true);
      },
      style: {
        background: '#ffffff',
        color: '#09090b',
        border: 'none',
        borderRadius: '10px',
        padding: '8px 16px',
        fontSize: '12.5px',
        fontWeight: '800',
        cursor: 'pointer',
        display: 'inline-flex',
        alignItems: 'center',
        gap: '6px',
        transition: 'all 0.18s ease'
      },
      onMouseEnter: e => { e.currentTarget.style.transform = 'translateY(-1px)'; },
      onMouseLeave: e => { e.currentTarget.style.transform = 'translateY(0)'; }
    },
          /*#__PURE__*/React.createElement("i", { className: 'bi bi-check2-circle', style: { fontSize: '14px', color: '#16a34a' } }),
      `ตรวจสอบและปิดยอดเดือนนี้ →`
    )
    )
    );

    // ── CLOSED MONTH STATUS BADGE ──
    const matchingClosure = useMemo(() => {
      return closuresList.find(c =>
        c.status === 'closed' && (
          (startDate >= c.startDate && startDate <= c.endDate) ||
          (endDate >= c.startDate && endDate <= c.endDate)
        )
      );
    }, [closuresList, startDate, endDate]);

    const closedMonthBadge = matchingClosure && /*#__PURE__*/React.createElement("div", {
      className: "no-print",
      style: {
        background: '#f8fafc',
        border: '1.5px solid #cbd5e1',
        borderRadius: '14px',
        padding: '10px 16px',
        marginBottom: '14px',
        display: 'flex',
        alignItems: 'center',
        justifyContent: 'space-between',
        flexWrap: 'wrap',
        gap: '10px'
      }
    },
      /*#__PURE__*/React.createElement("div", {
      style: { display: 'flex', alignItems: 'center', gap: '10px' }
    },
        /*#__PURE__*/React.createElement("span", {
      style: {
        display: 'inline-flex',
        alignItems: 'center',
        gap: '5px',
        background: '#dcfce7',
        color: '#15803d',
        padding: '3px 10px',
        borderRadius: '999px',
        fontSize: '11px',
        fontWeight: '800'
      }
    }, /*#__PURE__*/React.createElement("i", { className: 'bi bi-lock-fill' }), "ปิดยอดแล้ว"),
        /*#__PURE__*/React.createElement("span", {
      style: { fontSize: '12.5px', color: '#334155', fontWeight: '600' }
    }, `รอบบัญชีเดือน ${matchingClosure.label} ปิดยอดอย่างเป็นทางการแล้วเมื่อ ${new Date(matchingClosure.closedAt).toLocaleDateString('th-TH')} โดย ${matchingClosure.closedByName || 'แอดมิน'} · กำไรสุทธิ: `, /*#__PURE__*/React.createElement("b", { style: { color: (matchingClosure.netProfit || 0) >= 0 ? '#16a34a' : '#dc2626' } }, baht(matchingClosure.netProfit || 0)))
    ),
      /*#__PURE__*/React.createElement("button", {
      type: "button",
      onClick: async () => {
        const reason = prompt(`ยืนยันการขอปลดล็อกรอบบัญชีเดือน ${matchingClosure.label} เพื่อแก้ไขยอด?\nกรุณาระบุเหตุผลการปลดล็อก:`);
        if (reason !== null && reason.trim()) {
          if (typeof window.reopenMonthlyClosure === 'function') {
            await window.reopenMonthlyClosure(matchingClosure.id, reason.trim());
          }
          alert(`ปลดล็อกรอบบัญชีเดือน ${matchingClosure.label} เรียบร้อยแล้ว`);
        }
      },
      style: {
        background: 'none',
        border: '1px solid #94a3b8',
        borderRadius: '8px',
        padding: '4px 10px',
        fontSize: '11.5px',
        fontWeight: '700',
        color: '#475569',
        cursor: 'pointer'
      }
    }, /*#__PURE__*/React.createElement("i", { className: 'bi bi-unlock', style: { marginRight: '4px' } }), "ขอปลดล็อกเพื่อแก้ไข")
    );

    // ── MONTHLY CLOSING REVIEW MODAL ──
    const closeMonthModal = showCloseModal && closeTargetMonth && (() => {
      const targetStart = closeTargetMonth.startDate;
      const targetEnd = closeTargetMonth.endDate;
      const allTx = [];
      if (allData) {
        Object.keys(allData).forEach(bid => {
          allTx.push(...(allData[bid]?.tx || []));
        });
      } else {
        allTx.push(...(effectiveBranch.tx || []));
      }
      const targetTx = allTx.filter(t => !t.excludeFromTotals && !t.isAuditLog && t.date >= targetStart && t.date <= targetEnd);
      const mIn = targetTx.filter(t => t.dir === 'in').reduce((s, t) => s + t.amount, 0);
      const mOut = targetTx.filter(t => t.dir === 'out').reduce((s, t) => s + t.amount, 0);
      const mNet = mIn - mOut;
      const mCash = targetTx.filter(t => t.dir === 'in').reduce((s, t) => s + (t.method === 'cash' ? t.amount : (t.method === 'split' ? (t.splitCash || 0) : 0)), 0);
      const mTransfer = targetTx.filter(t => t.dir === 'in').reduce((s, t) => s + (t.method === 'transfer' ? t.amount : (t.method === 'split' ? (t.splitTransfer || 0) : 0)), 0);

      const branchStats = (branches || []).map(b => {
        const bTx = (allData && allData[b.id]?.tx) ? allData[b.id].tx : [];
        const bIn = bTx.filter(t => !t.excludeFromTotals && !t.isAuditLog && t.date >= targetStart && t.date <= targetEnd && t.dir === 'in').reduce((s, t) => s + t.amount, 0);
        const bOut = bTx.filter(t => !t.excludeFromTotals && !t.isAuditLog && t.date >= targetStart && t.date <= targetEnd && t.dir === 'out').reduce((s, t) => s + t.amount, 0);
        return { id: b.id, name: b.name, in: bIn, out: bOut, net: bIn - bOut };
      });

      const mOrdersCount = (window.getDB?.().orders || []).filter(o => { let d = o.rentalStart || o.startDate || o.pickupDate || ''; if (d.startsWith('25')) d = (+d.slice(0, 4) - 543) + d.slice(4); return d >= targetStart && d <= targetEnd; }).length;

      const handleConfirmClose = async () => {
        if (!closeAgreed) {
          alert('กรุณาทำเครื่องหมายถูกเพื่อยืนยันว่าได้ตรวจสอบความถูกต้องของยอดเงินแล้ว');
          return;
        }
        setIsSavingClosure(true);
        try {
          const user = window.currentUser || JSON.parse(localStorage.getItem('currentUser') || '{}');
          const payload = {
            id: closeTargetMonth.id,
            key: closeTargetMonth.key,
            year: closeTargetMonth.year,
            month: closeTargetMonth.month,
            label: closeTargetMonth.label,
            startDate: targetStart,
            endDate: targetEnd,
            totalIncome: mIn,
            totalExpense: mOut,
            netProfit: mNet,
            cashIn: mCash,
            transferIn: mTransfer,
            branchBreakdown: branchStats,
            orderCount: mOrdersCount,
            notes: closeNotes.trim(),
            closedAt: new Date().toISOString(),
            closedByUid: user.id || user.uid || 'admin',
            closedByName: user.name || 'แอดมิน',
            status: 'closed'
          };
          if (typeof window.saveMonthlyClosure === 'function') {
            await window.saveMonthlyClosure(payload);
          }
          setShowCloseModal(false);
          alert(`✨ บันทึกปิดยอดบัญชีประจำเดือน ${closeTargetMonth.label} เรียบร้อยแล้ว`);
        } catch (e) {
          console.error('Error saving closure:', e);
          alert('เกิดข้อผิดพลาดในการบันทึกปิดยอด กรุณาลองใหม่อีกครั้ง');
        } finally {
          setIsSavingClosure(false);
        }
      };

      return /*#__PURE__*/React.createElement("div", {
        className: "no-print",
        onClick: e => { if (e.target === e.currentTarget && !isSavingClosure) setShowCloseModal(false); },
        style: {
          position: 'fixed',
          inset: 0,
          background: 'rgba(15, 23, 42, 0.65)',
          zIndex: 9999,
          display: 'flex',
          alignItems: 'center',
          justifyContent: 'center',
          padding: '16px',
          backdropFilter: 'blur(5px)'
        }
      },
        /*#__PURE__*/React.createElement("div", {
        style: {
          background: '#ffffff',
          borderRadius: '20px',
          width: '100%',
          maxWidth: '620px',
          maxHeight: '90vh',
          overflowY: 'auto',
          boxShadow: '0 25px 60px -12px rgba(15, 23, 42, 0.35)',
          border: '1px solid #e2e8f0'
        }
      },
          /*#__PURE__*/React.createElement("div", {
        style: {
          background: 'linear-gradient(135deg, #09090b 0%, #27272a 100%)',
          padding: '18px 22px',
          borderRadius: '19px 19px 0 0',
          color: '#ffffff',
          display: 'flex',
          alignItems: 'center',
          justifyContent: 'space-between'
        }
      },
            /*#__PURE__*/React.createElement("div", { style: { display: 'flex', alignItems: 'center', gap: '12px' } },
              /*#__PURE__*/React.createElement("div", {
        style: {
          width: '40px',
          height: '40px',
          borderRadius: '11px',
          background: 'rgba(255, 255, 255, 0.12)',
          display: 'flex',
          alignItems: 'center',
          justifyContent: 'center',
          border: '1px solid rgba(255, 255, 255, 0.2)'
        }
      }, /*#__PURE__*/React.createElement("i", { className: 'bi bi-shield-check', style: { fontSize: '20px', color: '#ffffff' } })),
              /*#__PURE__*/React.createElement("div", null,
                /*#__PURE__*/React.createElement("div", { style: { fontSize: '17px', fontWeight: '800' } }, `ปิดยอดบัญชีประจำเดือน ${closeTargetMonth.label}`),
                /*#__PURE__*/React.createElement("div", { style: { fontSize: '12px', opacity: 0.85 } }, `ช่วงวันที่ ${fmtDate(targetStart)} — ${fmtDate(targetEnd)}`)
      )
      ),
            /*#__PURE__*/React.createElement("button", {
        type: "button",
        onClick: () => setShowCloseModal(false),
        style: {
          background: 'rgba(255, 255, 255, 0.12)',
          border: 'none',
          color: '#ffffff',
          width: '32px',
          height: '32px',
          borderRadius: '8px',
          cursor: 'pointer',
          display: 'flex',
          alignItems: 'center',
          justifyContent: 'center'
        }
      }, /*#__PURE__*/React.createElement("i", { className: 'bi bi-x-lg' }))
      ),
          /*#__PURE__*/React.createElement("div", { style: { padding: '24px' } },
            /*#__PURE__*/React.createElement("div", {
        style: { display: 'grid', gridTemplateColumns: 'repeat(3, 1fr)', gap: '12px', marginBottom: '20px' }
      },
              /*#__PURE__*/React.createElement("div", {
        style: { background: '#f0fdf4', border: '1px solid #bbf7d0', borderRadius: '14px', padding: '14px', textAlign: 'center' }
      },
                /*#__PURE__*/React.createElement("div", { style: { fontSize: '11px', fontWeight: '700', color: '#166534', marginBottom: '4px' } }, "รายได้รวม"),
                /*#__PURE__*/React.createElement("div", { style: { fontSize: '18px', fontWeight: '900', color: '#15803d' } }, baht(mIn)),
                /*#__PURE__*/React.createElement("div", { style: { fontSize: '10px', color: '#4ade80', marginTop: '2px' } }, `เงินสด ${baht(mCash)} · โอน ${baht(mTransfer)}`)
      ),
              /*#__PURE__*/React.createElement("div", {
        style: { background: '#fef2f2', border: '1px solid #fecaca', borderRadius: '14px', padding: '14px', textAlign: 'center' }
      },
                /*#__PURE__*/React.createElement("div", { style: { fontSize: '11px', fontWeight: '700', color: '#991b1b', marginBottom: '4px' } }, "รายจ่ายรวม"),
                /*#__PURE__*/React.createElement("div", { style: { fontSize: '18px', fontWeight: '900', color: '#dc2626' } }, baht(mOut)),
                /*#__PURE__*/React.createElement("div", { style: { fontSize: '10px', color: '#f87171', marginTop: '2px' } }, `${targetTx.filter(t => t.dir === 'out').length} รายการ`)
      ),
              /*#__PURE__*/React.createElement("div", {
        style: { background: mNet >= 0 ? '#f0fdf4' : '#fef2f2', border: `1px solid ${mNet >= 0 ? '#bbf7d0' : '#fecaca'}`, borderRadius: '14px', padding: '14px', textAlign: 'center' }
      },
                /*#__PURE__*/React.createElement("div", { style: { fontSize: '11px', fontWeight: '700', color: mNet >= 0 ? '#166534' : '#991b1b', marginBottom: '4px' } }, "กำไรสุทธิ"),
                /*#__PURE__*/React.createElement("div", { style: { fontSize: '18px', fontWeight: '900', color: mNet >= 0 ? '#16a34a' : '#dc2626' } }, baht(mNet)),
                /*#__PURE__*/React.createElement("div", { style: { fontSize: '10px', color: '#71717a', marginTop: '2px' } }, `อัตรากำไร ${mIn > 0 ? Math.round(mNet / mIn * 100) : 0}%`)
      )
      ),
            /*#__PURE__*/React.createElement("div", {
        style: { background: '#f8fafc', borderRadius: '14px', border: '1px solid #e2e8f0', padding: '14px 16px', marginBottom: '20px' }
      },
              /*#__PURE__*/React.createElement("div", { style: { fontSize: '12px', fontWeight: '800', color: '#334155', marginBottom: '10px', display: 'flex', alignItems: 'center', gap: '6px' } },
                /*#__PURE__*/React.createElement("i", { className: 'bi bi-shop', style: { color: '#0f172a' } }),
        branchStats.length <= 1 ? "สรุปประจำร้าน" : "สรุปแยกรายสาขา"
      ),
              /*#__PURE__*/React.createElement("div", { style: { display: 'flex', flexDirection: 'column', gap: '8px' } },
        branchStats.map(b => /*#__PURE__*/React.createElement("div", {
          key: b.id,
          style: { display: 'flex', alignItems: 'center', justifyContent: 'space-between', fontSize: '12.5px', padding: '6px 0', borderBottom: '1px dashed #e2e8f0' }
        },
                  /*#__PURE__*/React.createElement("span", { style: { fontWeight: '700', color: '#1e293b' } }, b.name),
                  /*#__PURE__*/React.createElement("div", { style: { display: 'flex', gap: '14px', alignItems: 'center' } },
                    /*#__PURE__*/React.createElement("span", { style: { color: '#16a34a' } }, `รับ: ${baht(b.in)}`),
                    /*#__PURE__*/React.createElement("span", { style: { color: '#dc2626' } }, `จ่าย: ${baht(b.out)}`),
                    /*#__PURE__*/React.createElement("span", { style: { fontWeight: '800', color: b.net >= 0 ? '#2563eb' : '#e11d48' } }, `สุทธิ: ${baht(b.net)}`)
        )
        ))
      )
      ),
            /*#__PURE__*/React.createElement("div", {
        style: { background: '#f1f5f9', borderRadius: '12px', padding: '12px 14px', marginBottom: '20px', fontSize: '12px', color: '#475569', display: 'flex', alignItems: 'center', gap: '10px' }
      },
              /*#__PURE__*/React.createElement("i", { className: 'bi bi-info-circle-fill', style: { color: '#0284c7', fontSize: '16px', flexShrink: 0 } }),
              /*#__PURE__*/React.createElement("div", null,
        "เมื่อปิดยอดแล้ว ระบบจะล็อกตัวเลขนี้ไว้เป็นยอดอ้างอิงอย่างเป็นทางการ สำหรับประมวลผลต่อ (เช่น คำนวณ KPI พนักงาน และรายงานสรุปประจำปี) และระบบจะใช้ยอดสรุปนี้โหลดแทนรายการย่อยเพื่อความรวดเร็วสูงสุด"
      )
      ),
            /*#__PURE__*/React.createElement("div", { style: { marginBottom: '18px' } },
              /*#__PURE__*/React.createElement("label", { style: { display: 'block', fontSize: '12px', fontWeight: '700', color: '#334155', marginBottom: '6px' } }, "บันทึกหมายเหตุเพิ่มเติม (ถ้ามี):"),
              /*#__PURE__*/React.createElement("textarea", {
        value: closeNotes,
        onChange: e => setCloseNotes(e.target.value),
        placeholder: "เช่น ตรวจสอบบิลและยอดเงินสดกับสมุดบัญชีตรงกันเรียบร้อย...",
        rows: 2,
        style: { width: '100%', borderRadius: '10px', border: '1px solid #cbd5e1', padding: '10px', fontSize: '12.5px', fontFamily: FONT, outline: 'none' }
      })
      ),
            /*#__PURE__*/React.createElement("label", {
        style: { display: 'flex', alignItems: 'flex-start', gap: '10px', cursor: 'pointer', marginBottom: '22px', userSelect: 'none' }
      },
              /*#__PURE__*/React.createElement("input", {
        type: "checkbox",
        checked: closeAgreed,
        onChange: e => setCloseAgreed(e.target.checked),
        style: { width: '18px', height: '18px', marginTop: '2px', cursor: 'pointer', accentColor: '#2563eb' }
      }),
              /*#__PURE__*/React.createElement("span", { style: { fontSize: '12.5px', fontWeight: '700', color: '#1e293b' } },
        "ข้าพเจ้าได้ตรวจสอบยอดเงิน รายรับ-รายจ่าย และรายการทั้งหมดของเดือนนี้ถูกต้องเรียบร้อยแล้ว"
      )
      ),
            /*#__PURE__*/React.createElement("div", { style: { display: 'flex', justifyContent: 'flex-end', gap: '10px' } },
              /*#__PURE__*/React.createElement("button", {
        type: "button",
        onClick: () => setShowCloseModal(false),
        disabled: isSavingClosure,
        style: { padding: '10px 20px', borderRadius: '12px', border: '1px solid #cbd5e1', background: '#ffffff', color: '#475569', fontSize: '13px', fontWeight: '700', cursor: 'pointer' }
      }, "ยกเลิก"),
              /*#__PURE__*/React.createElement("button", {
        type: "button",
        onClick: handleConfirmClose,
        disabled: !closeAgreed || isSavingClosure,
        style: {
          padding: '10px 22px',
          borderRadius: '12px',
          border: 'none',
          background: closeAgreed ? '#09090b' : '#a1a1aa',
          color: '#ffffff',
          fontSize: '13px',
          fontWeight: '800',
          cursor: closeAgreed ? 'pointer' : 'not-allowed',
          boxShadow: closeAgreed ? '0 4px 14px rgba(9, 9, 11, 0.25)' : 'none',
          display: 'inline-flex',
          alignItems: 'center',
          gap: '8px'
        }
      },
        isSavingClosure && /*#__PURE__*/React.createElement("i", { className: 'bi bi-arrow-repeat spin' }),
                /*#__PURE__*/React.createElement("i", { className: 'bi bi-lock-fill' }),
        "บันทึกและปิดยอดรายเดือนอย่างเป็นทางการ"
      )
      )
      )
      )
      );
    })();

    // ── ON-DEMAND FETCH MODAL WITH QUICK-SCOPE PILLS ──
    const onDemandModal = showOnDemandModal && pendingRange && (() => {
      const getScopeDates = (scope) => {
        const today = todayISO();
        if (scope === '7d') return { start: addDaysISO(today, -7), end: today };
        if (scope === '15d') return { start: addDaysISO(today, -15), end: today };
        if (scope === '1m') return { start: firstOfMonth(), end: today };
        return { start: pendingRange.start, end: pendingRange.end };
      };

      const handleExecuteLoad = async () => {
        setIsLoadingRange(true);
        try {
          const dates = getScopeDates(selectedScope);
          if (typeof window.fetchAccountingRange === 'function') {
            await window.fetchAccountingRange(dates.start, dates.end);
          }
          setStartDate(dates.start);
          setEndDate(dates.end);
          setShowOnDemandModal(false);
          setPendingRange(null);
        } catch (e) {
          console.error('Error fetching on-demand accounting:', e);
          alert('ไม่สามารถดึงข้อมูลย้อนหลังได้ กรุณาลองใหม่อีกครั้ง');
        } finally {
          setIsLoadingRange(false);
        }
      };

      return /*#__PURE__*/React.createElement("div", {
        className: "no-print",
        onClick: e => { if (e.target === e.currentTarget && !isLoadingRange) { setShowOnDemandModal(false); setPendingRange(null); } },
        style: {
          position: 'fixed',
          inset: 0,
          background: 'rgba(15, 23, 42, 0.65)',
          zIndex: 9999,
          display: 'flex',
          alignItems: 'center',
          justifyContent: 'center',
          padding: '16px',
          backdropFilter: 'blur(5px)'
        }
      },
        /*#__PURE__*/React.createElement("div", {
        style: {
          background: '#ffffff',
          borderRadius: '20px',
          width: '100%',
          maxWidth: '520px',
          boxShadow: '0 25px 60px -12px rgba(15, 23, 42, 0.35)',
          border: '1px solid #e2e8f0',
          overflow: 'hidden'
        }
      },
          /*#__PURE__*/React.createElement("div", {
        style: {
          background: 'linear-gradient(135deg, #0f172a 0%, #1e293b 100%)',
          padding: '18px 22px',
          color: '#ffffff',
          display: 'flex',
          alignItems: 'center',
          justifyContent: 'space-between'
        }
      },
            /*#__PURE__*/React.createElement("div", { style: { display: 'flex', alignItems: 'center', gap: '10px' } },
              /*#__PURE__*/React.createElement("div", {
        style: { width: '38px', height: '38px', borderRadius: '10px', background: 'rgba(59, 130, 246, 0.2)', display: 'flex', alignItems: 'center', justifyContent: 'center', border: '1px solid rgba(59, 130, 246, 0.3)' }
      }, /*#__PURE__*/React.createElement("i", { className: 'bi bi-cloud-arrow-down-fill', style: { color: '#60a5fa', fontSize: '18px' } })),
              /*#__PURE__*/React.createElement("div", null,
                /*#__PURE__*/React.createElement("div", { style: { fontSize: '15px', fontWeight: '800' } }, "โหลดข้อมูลย้อนหลัง"),
                /*#__PURE__*/React.createElement("div", { style: { fontSize: '11px', opacity: 0.8 } }, "เลือกช่วงข้อมูลเพื่อความรวดเร็วและประหยัดการอ่านฐานข้อมูล")
      )
      ),
            /*#__PURE__*/React.createElement("button", {
        type: "button",
        onClick: () => { setShowOnDemandModal(false); setPendingRange(null); },
        style: { background: 'none', border: 'none', color: '#ffffff', cursor: 'pointer', fontSize: '16px' }
      }, /*#__PURE__*/React.createElement("i", { className: 'bi bi-x-lg' }))
      ),
          /*#__PURE__*/React.createElement("div", { style: { padding: '22px' } },
            /*#__PURE__*/React.createElement("div", {
        style: { fontSize: '13px', color: '#334155', fontWeight: '600', marginBottom: '14px', lineHeight: 1.5 }
      }, `ระบบตรวจพบว่ากำลังเรียกดูข้อมูลย้อนหลังช่วงวันที่ `, /*#__PURE__*/React.createElement("b", { style: { color: '#1e40af' } }, `${fmtDate(pendingRange.start)} — ${fmtDate(pendingRange.end)}`), ` คุณต้องการโหลดข้อมูลส่วนนี้จากระบบใช่หรือไม่?`),

            /*#__PURE__*/React.createElement("div", { style: { fontSize: '11.5px', fontWeight: '700', color: '#64748b', marginBottom: '8px' } }, "เลือกช่วงเวลาที่ต้องการโหลด (ช่วยเซฟงบและโหลดเร็วกว่า):"),
            /*#__PURE__*/React.createElement("div", {
        style: { display: 'grid', gridTemplateColumns: 'repeat(2, 1fr)', gap: '8px', marginBottom: '20px' }
      },
        [
          { id: '7d', label: 'ย้อนหลัง 7 วัน', sub: 'เร็วสุด · ประหยัดสุด' },
          { id: '15d', label: 'ย้อนหลัง 15 วัน', sub: 'ครึ่งเดือนล่าสุด' },
          { id: '1m', label: 'ย้อนหลัง 1 เดือนนี้', sub: 'เดือนปัจจุบัน' },
          { id: 'custom', label: 'ตามช่วงวันที่เลือก', sub: `${fmtDate(pendingRange.start)} — ${fmtDate(pendingRange.end)}` }
        ].map(item => /*#__PURE__*/React.createElement("div", {
          key: item.id,
          onClick: () => setSelectedScope(item.id),
          style: {
            border: `2px solid ${selectedScope === item.id ? '#2563eb' : '#e2e8f0'}`,
            background: selectedScope === item.id ? '#eff6ff' : '#ffffff',
            borderRadius: '12px',
            padding: '10px 12px',
            cursor: 'pointer',
            transition: 'all 0.15s ease'
          }
        },
                /*#__PURE__*/React.createElement("div", { style: { fontSize: '12px', fontWeight: '800', color: selectedScope === item.id ? '#1d4ed8' : '#1e293b' } }, item.label),
                /*#__PURE__*/React.createElement("div", { style: { fontSize: '10px', color: '#64748b', marginTop: '2px' } }, item.sub)
        ))
      ),
            /*#__PURE__*/React.createElement("div", { style: { display: 'flex', justifyContent: 'flex-end', gap: '10px' } },
              /*#__PURE__*/React.createElement("button", {
        type: "button",
        onClick: () => { setShowOnDemandModal(false); setPendingRange(null); },
        disabled: isLoadingRange,
        style: { padding: '10px 18px', borderRadius: '12px', border: '1px solid #cbd5e1', background: '#ffffff', color: '#475569', fontSize: '13px', fontWeight: '700', cursor: 'pointer' }
      }, "ไม่ใช่ / ยกเลิก"),
              /*#__PURE__*/React.createElement("button", {
        type: "button",
        onClick: handleExecuteLoad,
        disabled: isLoadingRange,
        style: {
          padding: '10px 22px',
          borderRadius: '12px',
          border: 'none',
          background: 'linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%)',
          color: '#ffffff',
          fontSize: '13px',
          fontWeight: '800',
          cursor: 'pointer',
          boxShadow: '0 4px 14px rgba(37, 99, 235, 0.35)',
          display: 'inline-flex',
          alignItems: 'center',
          gap: '8px'
        }
      },
        isLoadingRange && /*#__PURE__*/React.createElement("i", { className: 'bi bi-arrow-repeat spin' }),
                /*#__PURE__*/React.createElement("i", { className: 'bi bi-cloud-arrow-down' }),
        "ใช่ (ยืนยันโหลดข้อมูล)"
      )
      )
      )
      )
      );
    })();

    // ── UNIFIED 2-PAGE CAPTURE DATE/MONTH/RANGE PICKER POPUP ──
    const EN_MONTH_NAMES = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
    const TH_MONTH_FULL = ['มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน', 'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม'];
    const shiftYearMonth = (ymStr, delta) => {
      const [yy, mm] = ymStr.split('-').map(Number);
      const d = new Date(yy, mm - 1 + delta, 1);
      return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0');
    };
    const monthBoundsISO = ymStr => {
      const [yy, mm] = ymStr.split('-').map(Number);
      const last = new Date(yy, mm, 0).getDate();
      return {
        start: `${yy}-${String(mm).padStart(2, '0')}-01`,
        end: `${yy}-${String(mm).padStart(2, '0')}-${String(last).padStart(2, '0')}`
      };
    };

    const capturePickerModal = showCapturePicker && (() => {
      const [cy, cm] = captureCalMonth.split('-').map(Number);
      const firstWeekday = new Date(cy, cm - 1, 1).getDay();
      const daysInMonth = new Date(cy, cm, 0).getDate();
      const monthTitle = `${EN_MONTH_NAMES[cm - 1]} ${cy} (${TH_MONTH_FULL[cm - 1]} ${cy + 543})`;
      const todayStr = todayISO();

      const stepCalMonth = delta => {
        const nextYm = shiftYearMonth(captureCalMonth, delta);
        setCaptureCalMonth(nextYm);
        if (captureTab === 'day' && captureMode === 'month') {
          const b = monthBoundsISO(nextYm);
          setCapturePickStart(b.start);
          setCapturePickEnd(b.end);
        }
      };
      const stepSelectedDay = delta => {
        const cur = capturePickStart || todayStr;
        const nextDay = addDaysISO(cur, delta);
        setCaptureMode('day');
        setCapturePickStart(nextDay);
        setCapturePickEnd(nextDay);
        setCaptureCalMonth(nextDay.slice(0, 7));
      };
      const toggleWholeMonthMode = () => {
        if (captureMode === 'month') {
          const d = (capturePickStart && capturePickStart.startsWith(captureCalMonth)) ? capturePickStart : (captureCalMonth + '-01');
          setCaptureMode('day');
          setCapturePickStart(d);
          setCapturePickEnd(d);
        } else {
          const b = monthBoundsISO(captureCalMonth);
          setCaptureMode('month');
          setCapturePickStart(b.start);
          setCapturePickEnd(b.end);
        }
      };

      const cells = [];
      for (let i = 0; i < firstWeekday; i++) cells.push(null);
      for (let d = 1; d <= daysInMonth; d++) {
        cells.push(`${cy}-${String(cm).padStart(2, '0')}-${String(d).padStart(2, '0')}`);
      }

      const handleDayClick = iso => {
        if (captureTab === 'day') {
          setCaptureMode('day');
          setCapturePickStart(iso);
          setCapturePickEnd(iso);
          setCaptureRangeStep(0);
        } else {
          setCaptureMode('range');
          if (captureRangeStep === 0 || !capturePickStart) {
            setCapturePickStart(iso);
            setCapturePickEnd(iso);
            setCaptureRangeStep(1);
          } else {
            if (iso < capturePickStart) {
              setCapturePickEnd(capturePickStart);
              setCapturePickStart(iso);
            } else {
              setCapturePickEnd(iso);
            }
            setCaptureRangeStep(0);
          }
        }
      };

      return /*#__PURE__*/React.createElement("div", {
        className: "no-print",
        onClick: e => { if (e.target === e.currentTarget) setShowCapturePicker(false); },
        style: { position: 'fixed', inset: 0, background: 'rgba(15, 23, 42, 0.52)', zIndex: 9998, display: 'flex', alignItems: 'center', justifyContent: 'center', padding: '16px', backdropFilter: 'blur(4px)' }
      },
        /*#__PURE__*/React.createElement("div", {
          style: { background: '#ffffff', borderRadius: '22px', width: '100%', maxWidth: '372px', padding: '18px 18px 16px', boxShadow: '0 24px 60px rgba(15, 23, 42, 0.25)', border: '1px solid #e2e8f0', fontFamily: FONT }
        },
          // Top 2-Page Pill Switch ("รายวัน" | "เลือกช่วงวันที่")
          /*#__PURE__*/React.createElement("div", {
            style: { display: 'flex', background: '#f1f5f9', borderRadius: '999px', padding: '4px', marginBottom: '14px' }
          },
            /*#__PURE__*/React.createElement("button", {
              type: "button",
              onClick: () => {
                setCaptureTab('day');
                setCaptureRangeStep(0);
                if (captureMode === 'range') {
                  setCaptureMode('day');
                  const d = capturePickStart || todayStr;
                  setCapturePickStart(d);
                  setCapturePickEnd(d);
                  setCaptureCalMonth(d.slice(0, 7));
                }
              },
              style: {
                flex: 1, padding: '8px 12px', borderRadius: '999px', border: 'none', cursor: 'pointer', fontFamily: FONT,
                fontSize: '13px', fontWeight: '700', transition: 'all .15s ease',
                background: captureTab === 'day' ? '#ffffff' : 'transparent',
                color: captureTab === 'day' ? '#0f172a' : '#64748b',
                boxShadow: captureTab === 'day' ? '0 2px 8px rgba(15, 23, 42, 0.08)' : 'none'
              }
            }, "รายวัน / รายเดือน"),
            /*#__PURE__*/React.createElement("button", {
              type: "button",
              onClick: () => {
                setCaptureTab('range');
                setCaptureMode('range');
                setCaptureRangeStep(0);
              },
              style: {
                flex: 1, padding: '8px 12px', borderRadius: '999px', border: 'none', cursor: 'pointer', fontFamily: FONT,
                fontSize: '13px', fontWeight: '700', transition: 'all .15s ease',
                background: captureTab === 'range' ? '#ffffff' : 'transparent',
                color: captureTab === 'range' ? '#0f172a' : '#64748b',
                boxShadow: captureTab === 'range' ? '0 2px 8px rgba(15, 23, 42, 0.08)' : 'none'
              }
            }, "เลือกช่วงวันที่")
          ),

          // Month Header + Left/Right Arrows
          /*#__PURE__*/React.createElement("div", {
            style: { display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: '10px', padding: '0 4px' }
          },
            /*#__PURE__*/React.createElement("span", { style: { fontSize: '14.5px', fontWeight: '800', color: '#0f172a' } }, monthTitle),
            /*#__PURE__*/React.createElement("div", { style: { display: 'flex', alignItems: 'center', gap: '4px' } },
              /*#__PURE__*/React.createElement("button", {
                type: "button",
                title: "เดือนก่อนหน้า",
                onClick: () => stepCalMonth(-1),
                style: { width: '30px', height: '30px', borderRadius: '8px', border: 'none', background: '#f8fafc', color: '#334155', fontWeight: '800', fontSize: '15px', cursor: 'pointer', display: 'flex', alignItems: 'center', justifyContent: 'center' }
              }, "‹"),
              /*#__PURE__*/React.createElement("button", {
                type: "button",
                title: "เดือนถัดไป",
                onClick: () => stepCalMonth(1),
                style: { width: '30px', height: '30px', borderRadius: '8px', border: 'none', background: '#f8fafc', color: '#334155', fontWeight: '800', fontSize: '15px', cursor: 'pointer', display: 'flex', alignItems: 'center', justifyContent: 'center' }
              }, "›")
            )
          ),

          // Page 1 Quick Mode Bar: Whole Month toggle + Day Left/Right Stepper
          captureTab === 'day' && /*#__PURE__*/React.createElement("div", {
            style: { display: 'flex', alignItems: 'center', justifyContent: 'space-between', gap: '6px', marginBottom: '12px', padding: '6px 8px', background: '#f8fafc', borderRadius: '12px', border: '1px solid #e2e8f0' }
          },
            /*#__PURE__*/React.createElement("div", { style: { display: 'flex', alignItems: 'center', gap: '4px' } },
              /*#__PURE__*/React.createElement("button", {
                type: "button",
                title: captureMode === 'month' ? 'เดือนก่อน' : 'วันก่อนหน้า',
                onClick: () => captureMode === 'month' ? stepCalMonth(-1) : stepSelectedDay(-1),
                style: { width: '26px', height: '26px', borderRadius: '7px', border: '1px solid #cbd5e1', background: '#fff', color: '#334155', fontWeight: '800', cursor: 'pointer', fontSize: '13px', display: 'flex', alignItems: 'center', justifyContent: 'center' }
              }, "‹"),
              /*#__PURE__*/React.createElement("span", { style: { fontSize: '11.5px', fontWeight: '700', color: '#1e293b', padding: '0 4px' } },
                captureMode === 'month' ? `${TH_MONTH_FULL[cm - 1]} ${cy + 543}` : fmtDate(capturePickStart)
              ),
              /*#__PURE__*/React.createElement("button", {
                type: "button",
                title: captureMode === 'month' ? 'เดือนถัดไป' : 'วันถัดไป',
                onClick: () => captureMode === 'month' ? stepCalMonth(1) : stepSelectedDay(1),
                style: { width: '26px', height: '26px', borderRadius: '7px', border: '1px solid #cbd5e1', background: '#fff', color: '#334155', fontWeight: '800', cursor: 'pointer', fontSize: '13px', display: 'flex', alignItems: 'center', justifyContent: 'center' }
              }, "›")
            ),
            /*#__PURE__*/React.createElement("button", {
              type: "button",
              onClick: toggleWholeMonthMode,
              style: {
                padding: '4px 10px', borderRadius: '999px', fontSize: '11px', fontWeight: '700', cursor: 'pointer', fontFamily: FONT,
                border: captureMode === 'month' ? '1px solid #1a56ff' : '1px solid #cbd5e1',
                background: captureMode === 'month' ? '#1a56ff' : '#ffffff',
                color: captureMode === 'month' ? '#ffffff' : '#334155'
              }
            }, captureMode === 'month' ? '✓ ทั้งเดือนนี้' : 'เลือกทั้งเดือน')
          ),

          // Weekday Header
          /*#__PURE__*/React.createElement("div", {
            style: { display: 'grid', gridTemplateColumns: 'repeat(7, 1fr)', gap: '4px', marginBottom: '6px', textAlign: 'center', fontSize: '11.5px', fontWeight: '700', color: '#94a3b8' }
          }, ['Su', 'Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa'].map(w => /*#__PURE__*/React.createElement("div", { key: w }, w))),

          // Calendar Days Grid (matches Images 3 & 4 blue circles + #eff6ff span)
          /*#__PURE__*/React.createElement("div", {
            style: { display: 'grid', gridTemplateColumns: 'repeat(7, 1fr)', gap: '4px', marginBottom: '12px' }
          }, cells.map((iso, idx) => {
            if (!iso) return /*#__PURE__*/React.createElement("div", { key: 'e' + idx, style: { height: '38px' } });
            const dayNum = parseInt(iso.slice(-2), 10);
            const isSingleOrEdge = (iso === capturePickStart) || (iso === capturePickEnd);
            const isInBetween = capturePickStart && capturePickEnd && iso > capturePickStart && iso < capturePickEnd;
            const isToday = iso === todayStr;

            let bg = 'transparent';
            let col = '#1e293b';
            let shadow = 'none';
            let brd = isToday ? '1px dashed #93c5fd' : 'none';
            if (isSingleOrEdge) {
              bg = '#1a56ff';
              col = '#ffffff';
              shadow = '0 4px 12px rgba(26, 86, 255, 0.35)';
              brd = 'none';
            } else if (isInBetween) {
              bg = '#eff6ff';
              col = '#1d4ed8';
            }
            return /*#__PURE__*/React.createElement("button", {
              key: iso,
              type: "button",
              onClick: () => handleDayClick(iso),
              style: {
                height: '38px', borderRadius: '999px', border: brd, background: bg, color: col,
                fontSize: '13px', fontWeight: isSingleOrEdge ? '800' : '600', cursor: 'pointer',
                display: 'flex', alignItems: 'center', justifyContent: 'center', boxShadow: shadow,
                transition: 'all .12s ease', fontFamily: FONT
              }
            }, dayNum);
          })),

          // Footer Bar (Clear / Today / Confirm Preview)
          /*#__PURE__*/React.createElement("div", {
            style: { display: 'flex', alignItems: 'center', justifyContent: 'space-between', borderTop: '1px solid #f1f5f9', paddingTop: '12px', gap: '8px' }
          },
            /*#__PURE__*/React.createElement("button", {
              type: "button",
              onClick: () => {
                setCaptureMode('day');
                setCaptureTab('day');
                setCapturePickStart(todayStr);
                setCapturePickEnd(todayStr);
                setCaptureCalMonth(todayStr.slice(0, 7));
                setCaptureRangeStep(0);
              },
              style: { background: 'none', border: 'none', color: '#1a56ff', fontWeight: '700', fontSize: '13px', cursor: 'pointer', padding: '4px 6px', fontFamily: FONT }
            }, "Clear"),
            /*#__PURE__*/React.createElement("button", {
              type: "button",
              onClick: () => {
                setCaptureMode('day');
                setCapturePickStart(todayStr);
                setCapturePickEnd(todayStr);
                setCaptureCalMonth(todayStr.slice(0, 7));
                setCaptureRangeStep(0);
              },
              style: { background: 'none', border: 'none', color: '#1a56ff', fontWeight: '700', fontSize: '13px', cursor: 'pointer', padding: '4px 6px', fontFamily: FONT }
            }, "Today"),
            /*#__PURE__*/React.createElement("button", {
              type: "button",
              onClick: () => launchCapturePreview(capturePickStart || todayStr, capturePickEnd || capturePickStart || todayStr, captureMode),
              style: {
                padding: '9px 16px', borderRadius: '12px', border: 'none', background: '#1a56ff', color: '#ffffff',
                fontWeight: '700', fontSize: '13px', cursor: 'pointer', fontFamily: FONT,
                boxShadow: '0 4px 12px rgba(26, 86, 255, 0.28)', display: 'inline-flex', alignItems: 'center', gap: '6px'
              }
            }, /*#__PURE__*/React.createElement("i", { className: 'bi bi-grid-1x2-fill', style: { fontSize: '12px' } }), "สร้างภาพสรุป (4:3)")
          )
        )
      );
    })();

    // ── HIGH-RES 4:3 LANDSCAPE TREEMAP PREVIEW & JPG DOWNLOAD MODAL ──
    const capturePreviewModal = showCapturePreview && captureTargetRange && (() => {
      const stepPreviewPeriod = async delta => {
        const cur = captureTargetRange;
        let ns = cur.start;
        let ne = cur.end;
        if (cur.mode === 'month' || isWholeMonthRange(cur.start, cur.end)) {
          const nextYm = shiftYearMonth(cur.start.slice(0, 7), delta);
          const b = monthBoundsISO(nextYm);
          ns = b.start; ne = b.end;
        } else if (cur.start === cur.end) {
          ns = addDaysISO(cur.start, delta);
          ne = ns;
        } else {
          const span = Math.max(1, ceDaysBetween(cur.start, cur.end));
          ns = addDaysISO(cur.start, delta * span);
          ne = addDaysISO(cur.end, delta * span);
        }
        await launchCapturePreview(ns, ne, cur.mode);
      };

      const handleDownloadJpg = () => {
        if (!previewJpgUrl) return;
        const link = document.createElement('a');
        link.download = `สรุปบัญชี_${captureTargetRange.start}_to_${captureTargetRange.end}.jpg`;
        link.href = previewJpgUrl;
        link.click();
      };

      const periodLabel = captureTargetRange.start === captureTargetRange.end
        ? `รายวัน: ${fmtDate(captureTargetRange.start)}`
        : (isWholeMonthRange(captureTargetRange.start, captureTargetRange.end)
            ? `ทั้งเดือน: ${TH_MONTH_FULL[parseInt(captureTargetRange.start.slice(5, 7), 10) - 1]} ${parseInt(captureTargetRange.start.slice(0, 4), 10) + 543}`
            : `ช่วงวันที่: ${fmtDate(captureTargetRange.start)} — ${fmtDate(captureTargetRange.end)}`);

      const modalNode = /*#__PURE__*/React.createElement("div", {
        className: "no-print",
        id: "capture-preview-fullscreen-modal",
        style: { position: 'fixed', inset: 0, width: '100vw', height: '100vh', background: '#09090b', zIndex: 999999, display: 'flex', alignItems: 'stretch', justifyContent: 'stretch', padding: '0' }
      },
        /*#__PURE__*/React.createElement("div", {
          style: { background: '#18181b', borderRadius: '0', width: '100%', height: '100%', maxWidth: '100%', maxHeight: '100%', display: 'flex', flexDirection: 'column', overflow: 'hidden', fontFamily: FONT }
        },
          // Top Action & Left/Right Day/Month Switcher Bar (Full-Screen Chrome)
          /*#__PURE__*/React.createElement("div", {
            style: { display: 'flex', flexWrap: 'wrap', alignItems: 'center', justifyContent: 'space-between', gap: '10px', padding: '10px 18px', background: '#09090b', color: '#ffffff', borderBottom: '1px solid rgba(255,255,255,0.12)', flexShrink: 0 }
          },
            /*#__PURE__*/React.createElement("div", { style: { display: 'flex', alignItems: 'center', gap: '10px' } },
              /*#__PURE__*/React.createElement("button", {
                type: "button",
                title: "ก่อนหน้า",
                disabled: isLoadingCaptureData,
                onClick: () => stepPreviewPeriod(-1),
                style: { width: '34px', height: '34px', borderRadius: '10px', border: '1px solid rgba(255,255,255,0.24)', background: 'rgba(255,255,255,0.1)', color: '#fff', fontSize: '18px', fontWeight: '800', cursor: 'pointer', display: 'flex', alignItems: 'center', justifyContent: 'center' }
              }, "‹"),
              /*#__PURE__*/React.createElement("div", null,
                /*#__PURE__*/React.createElement("div", { style: { fontSize: '14px', fontWeight: '800', color: '#ffffff' } }, periodLabel),
                /*#__PURE__*/React.createElement("div", { style: { fontSize: '11px', color: '#a1a1aa' } }, "สัดส่วน 4:3 แนวนอน · ความละเอียดสูง 2400×1800 JPG (17 ช่องสรุป)")
              ),
              /*#__PURE__*/React.createElement("button", {
                type: "button",
                title: "ถัดไป",
                disabled: isLoadingCaptureData,
                onClick: () => stepPreviewPeriod(1),
                style: { width: '34px', height: '34px', borderRadius: '10px', border: '1px solid rgba(255,255,255,0.24)', background: 'rgba(255,255,255,0.1)', color: '#fff', fontSize: '18px', fontWeight: '800', cursor: 'pointer', display: 'flex', alignItems: 'center', justifyContent: 'center' }
              }, "›")
            ),
            /*#__PURE__*/React.createElement("div", { style: { display: 'flex', alignItems: 'center', gap: '8px', flexWrap: 'wrap' } },
              /*#__PURE__*/React.createElement("button", {
                type: "button",
                onClick: () => setCapturePreviewZoom(z => z === 'fit' ? 'actual' : 'fit'),
                style: { padding: '8px 13px', borderRadius: '10px', border: '1px solid rgba(255,255,255,0.28)', background: capturePreviewZoom === 'actual' ? 'rgba(255,255,255,0.16)' : 'transparent', color: '#ffffff', fontSize: '12px', fontWeight: '700', cursor: 'pointer', fontFamily: FONT, display: 'inline-flex', alignItems: 'center', gap: '5px' }
              }, /*#__PURE__*/React.createElement("i", { className: `bi ${capturePreviewZoom === 'fit' ? 'bi-zoom-in' : 'bi-fullscreen-exit'}` }), capturePreviewZoom === 'fit' ? 'ขยายซูม' : 'พอดีเต็มจอ'),
              /*#__PURE__*/React.createElement("button", {
                type: "button",
                onClick: () => {
                  setShowCapturePreview(false);
                  setCapturePickStart(captureTargetRange.start);
                  setCapturePickEnd(captureTargetRange.end);
                  setCaptureCalMonth(captureTargetRange.start.slice(0, 7));
                  setShowCapturePicker(true);
                },
                style: { padding: '8px 14px', borderRadius: '10px', border: '1px solid rgba(255,255,255,0.32)', background: 'transparent', color: '#ffffff', fontSize: '12.5px', fontWeight: '700', cursor: 'pointer', fontFamily: FONT }
              }, /*#__PURE__*/React.createElement("i", { className: 'bi bi-calendar3', style: { marginRight: '6px' } }), "เปลี่ยนวันที่"),
              /*#__PURE__*/React.createElement("button", {
                type: "button",
                disabled: !previewJpgUrl || isLoadingCaptureData,
                onClick: handleDownloadJpg,
                style: { padding: '8px 18px', borderRadius: '10px', border: '1px solid #ffffff', background: '#ffffff', color: '#09090b', fontSize: '13px', fontWeight: '800', cursor: 'pointer', fontFamily: FONT, display: 'inline-flex', alignItems: 'center', gap: '6px' }
              }, /*#__PURE__*/React.createElement("i", { className: 'bi bi-download' }), "บันทึกภาพ JPG"),
              /*#__PURE__*/React.createElement("button", {
                type: "button",
                title: "ปิดหน้าต่างเต็มจอ",
                onClick: () => setShowCapturePreview(false),
                style: { width: '34px', height: '34px', borderRadius: '10px', border: '1px solid rgba(255,255,255,0.2)', background: 'rgba(255,255,255,0.1)', color: '#fff', fontSize: '15px', cursor: 'pointer', display: 'flex', alignItems: 'center', justifyContent: 'center' }
              }, /*#__PURE__*/React.createElement("i", { className: 'bi bi-x-lg' }))
            )
          ),

          // Full-Screen 4:3 Preview Stage (zero vertical/horizontal clipping)
          /*#__PURE__*/React.createElement("div", {
            style: capturePreviewZoom === 'fit'
              ? { flex: 1, minHeight: 0, width: '100%', overflow: 'hidden', padding: '14px 20px', background: '#18181b', display: 'flex', alignItems: 'center', justifyContent: 'center', boxSizing: 'border-box' }
              : { flex: 1, minHeight: 0, width: '100%', overflow: 'auto', padding: '18px 20px', background: '#18181b', textAlign: 'center', boxSizing: 'border-box' }
          },
            (isLoadingCaptureData || (!previewJpgUrl && !captureError)) ? /*#__PURE__*/React.createElement("div", { style: { padding: '60px 24px', textAlign: 'center', color: '#f4f4f5', fontWeight: '700' } },
              /*#__PURE__*/React.createElement("i", { className: 'bi bi-arrow-repeat spin', style: { fontSize: '28px', display: 'block', marginBottom: '10px', color: '#ffffff' } }),
              "กำลังดึงข้อมูลและจัดเรียงแผนผัง 4:3 ..."
            ) : captureError ? /*#__PURE__*/React.createElement("div", { style: { padding: '40px 24px', textAlign: 'center', color: '#991b1b', background: '#fef2f2', border: '1.5px solid #fecaca', borderRadius: '14px', maxWidth: '460px', margin: '0 auto' } },
              /*#__PURE__*/React.createElement("i", { className: 'bi bi-exclamation-triangle-fill', style: { fontSize: '26px', display: 'block', marginBottom: '10px', color: '#dc2626' } }),
              /*#__PURE__*/React.createElement("div", { style: { fontWeight: '800', fontSize: '14px', marginBottom: '6px' } }, "ไม่สามารถสร้างภาพสรุป 4:3 ได้"),
              /*#__PURE__*/React.createElement("div", { style: { fontSize: '12px', marginBottom: '14px', color: '#7f1d1d' } }, captureError),
              /*#__PURE__*/React.createElement("button", {
                type: "button",
                onClick: () => launchCapturePreview(captureTargetRange.start, captureTargetRange.end, captureTargetRange.mode),
                style: { padding: '8px 16px', borderRadius: '10px', border: 'none', background: '#09090b', color: '#fff', fontSize: '12.5px', fontWeight: '700', cursor: 'pointer', fontFamily: FONT }
              }, "ลองสร้างภาพใหม่")
            ) : /*#__PURE__*/React.createElement("img", {
              src: previewJpgUrl,
              alt: "สรุปยอดบัญชี 4:3 Treemap",
              style: capturePreviewZoom === 'fit'
                ? { maxWidth: '100%', maxHeight: '100%', width: 'auto', height: 'auto', objectFit: 'contain', display: 'block', borderRadius: '10px', boxShadow: '0 20px 52px rgba(0, 0, 0, 0.45)', background: '#ffffff' }
                : { width: '100%', maxWidth: '1200px', height: 'auto', display: 'inline-block', borderRadius: '10px', boxShadow: '0 20px 52px rgba(0, 0, 0, 0.45)', background: '#ffffff' }
            })
          )
        )
      );
      return (typeof ReactDOM !== 'undefined' && typeof document !== 'undefined')
        ? ReactDOM.createPortal(modalNode, document.body)
        : modalNode;
    })();

    return /*#__PURE__*/React.createElement("div", {
      className: "space-y-4",
      style: { fontFamily: FONT }
    }, /*#__PURE__*/React.createElement("div", {
      style: { padding: "2px" }
    }, luxuryClosureBanner, closedMonthBadge, headerRow, topCards, middleGrid, bottomGrid), categoryModal, closeMonthModal, onDemandModal, capturePickerModal, capturePreviewModal);
  }


  /* ==========================================================================
     INSTALLMENTS COMPONENT (รายการผ่อนชำระ)
     ========================================================================== */

  function instFormatMoney(val) {
    return Number(val || 0).toLocaleString('th-TH');
  }

  const INST_THAI_MONTHS = [
    'มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน',
    'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม'
  ];

  function instFormatDateTH(dateStr) {
    if (!dateStr) return '—';
    try {
      const parts = dateStr.slice(0, 10).split('-');
      if (parts.length === 3) {
        const y = Number(parts[0]);
        const m = Number(parts[1]) - 1;
        const d = Number(parts[2]);
        const thaiYear = y < 2500 ? y + 543 : y;
        return `${d} ${INST_THAI_MONTHS[m]?.slice(0, 3) || ''} ${thaiYear}`;
      }
    } catch (e) { }
    return dateStr;
  }

  function instFormatMonthLabel(ym) {
    if (!ym) return '';
    try {
      const [y, m] = ym.split('-');
      const thaiYear = Number(y) < 2500 ? Number(y) + 543 : Number(y);
      return `${INST_THAI_MONTHS[Number(m) - 1] || ym} ${thaiYear}`;
    } catch (e) { }
    return ym;
  }

  function instGetDaysDiff(dateStr, todayStr) {
    if (!dateStr || !todayStr) return 0;
    const d1 = new Date(dateStr.slice(0, 10));
    const d2 = new Date(todayStr.slice(0, 10));
    return Math.round((d1 - d2) / 86400000);
  }

  function instGetTypeInfo(type) {
    switch (type) {
      case 'rental':
        return { label: 'รายการแบ่งชำระ', icon: 'bi bi-cup-hot-fill', bg: '#f1f5f9', color: '#1e293b', border: '#cbd5e1' };
      case 'product':
        return { label: 'ผ่อนซื้อสินค้า', icon: 'bi bi-bag-check-fill', bg: '#f1f5f9', color: '#1e293b', border: '#cbd5e1' };
      case 'repair':
        return { label: 'ค่าซ่อม / ชดใช้', icon: 'bi bi-tools', bg: '#f1f5f9', color: '#1e293b', border: '#cbd5e1' };
      case 'debt':
        return { label: 'หนี้สินทั่วไป', icon: 'bi bi-receipt', bg: '#f1f5f9', color: '#1e293b', border: '#cbd5e1' };
      default:
        return { label: 'ทั่วไป', icon: 'bi bi-card-text', bg: '#f1f5f9', color: '#1e293b', border: '#cbd5e1' };
    }
  }

  const INST_BANNED_TEST_IDS = new Set(['INS-256910-001', 'INS-256910-002', 'INS-553009']);

  function instIsTestContract(c) {
    if (!c) return true;
    const id = String(c.id || '').trim();
    const cNo = String(c.contractNumber || '').trim();
    if (INST_BANNED_TEST_IDS.has(id) || INST_BANNED_TEST_IDS.has(cNo)) return true;
    const cust = String(c.customerName || '').trim();
    const title = String(c.title || '').trim();
    if (cust === 'คุณ ธนาคาร สมใจ' && title.includes('Sony A7 IV')) return true;
    if (cust === 'คุณ วรัญญา เพ็ชรดี' && title.includes('DJI Osmo Pocket 3')) return true;
    if (cust.toLowerCase() === 'test001') return true;
    return false;
  }

  function instGetDeletedIds() {
    try {
      const raw = localStorage.getItem('pos_installments_deleted_v1');
      const arr = raw ? JSON.parse(raw) : [];
      return new Set(Array.isArray(arr) ? arr : []);
    } catch (e) {
      return new Set();
    }
  }

  function instMarkDeletedId(id) {
    if (!id) return;
    try {
      const set = instGetDeletedIds();
      set.add(String(id));
      localStorage.setItem('pos_installments_deleted_v1', JSON.stringify(Array.from(set).slice(-300)));
    } catch (e) { }
  }

  function instIsContractCompleted(contract) {
    if (!contract || contract.status === 'cancelled') return false;
    if (contract.status === 'completed') return true;
    const terms = Array.isArray(contract.terms) ? contract.terms : [];
    return terms.length > 0 && terms.every(t => t.status === 'paid');
  }

  function instGetBranchName(branchId, branches, fallbackName) {
    const bId = String(branchId || '').toLowerCase().trim();
    if (Array.isArray(branches) && branches.length > 0) {
      const found = branches.find(b => String(b.id || '').toLowerCase().trim() === bId);
      if (found && found.name) {
        return found.name;
      }
      if (branches.length === 1 && branches[0]?.name) {
        return branches[0].name;
      }
    }
    if (fallbackName) return fallbackName;
    return 'TRUST.';
  }

  function instNormalizeContract(raw, branches, idx = 0) {
    const c = { ...(raw || {}) };
    if (!c.id) c.id = 'INS-' + (c.createdAt ? new Date(c.createdAt).getTime() : (Date.now() + idx));
    if (!c.contractNumber) {
      const sId = String(c.id);
      c.contractNumber = (sId.startsWith('INS-') && sId.length <= 12) ? sId : ('INS-' + sId.slice(-6));
    }
    c.totalAmount = Number(c.totalAmount) || 0;
    c.downPayment = Number(c.downPayment) || 0;
    c.financedAmount = c.financedAmount != null ? Number(c.financedAmount) : Math.max(0, c.totalAmount - c.downPayment);
    c.terms = Array.isArray(c.terms) ? c.terms.map((t, tIdx) => ({
      ...t,
      termNo: Number(t.termNo || (tIdx + 1)),
      amount: Number(t.amount) || 0,
      status: t.status === 'paid' ? 'paid' : 'pending'
    })) : [];
    c.totalTerms = Number(c.totalTerms) || c.terms.length || 1;
    c.monthlyAmount = Number(c.monthlyAmount) || (c.terms[0]?.amount || Math.floor(c.financedAmount / Math.max(1, c.totalTerms)));
    c.branchId = c.branchId || (branches && branches[0]?.id) || 'trust';
    c.branchName = instGetBranchName(c.branchId, branches, c.branchName);
    c.contractType = c.contractType || 'rental';
    const completed = instIsContractCompleted(c);
    c.status = c.status === 'cancelled' ? 'cancelled' : (completed ? 'completed' : 'active');
    if (completed && !c.completedAt) {
      const paidDates = c.terms.map(t => t.paidAt || t.payDate || '').filter(Boolean).sort();
      c.completedAt = paidDates[paidDates.length - 1] || c.updatedAt || c.createdAt || new Date().toISOString();
    }
    return c;
  }

  function instSanitizeForFirestore(obj) {
    return JSON.parse(JSON.stringify(obj));
  }

  function instEscapeHtml(str) {
    return String(str == null ? '' : str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  function instFormatShortThaiDate(isoOrTs) {
    if (!isoOrTs) return '—';
    const s = String(isoOrTs).slice(0, 10);
    return instFormatDateTH(s);
  }

  function instPrintHtmlDocument(docTitle, bodyHtml) {
    const fullHtml = '<!DOCTYPE html><html lang="th"><head><meta charset="UTF-8"><title>' +
      instEscapeHtml(docTitle) +
      '</title><link href="https://fonts.googleapis.com/css2?family=Prompt:wght@400;600;700;800&display=swap" rel="stylesheet">' +
      '<style>*{box-sizing:border-box}body{font-family:\'Prompt\',sans-serif;color:#0f172a;margin:0;padding:24px;background:#fff}' +
      'table{width:100%;border-collapse:collapse;margin-top:12px}th,td{border:1px solid #cbd5e1;padding:8px 10px;font-size:12px;text-align:left}' +
      'th{background:#f8fafc;font-weight:700}.text-right{text-align:right}.text-center{text-align:center}' +
      '@media print{body{padding:8px}.no-print{display:none!important}}</style></head><body>' +
      bodyHtml + '</body></html>';
    try {
      const w = window.open('', '_blank', 'width=820,height=900');
      if (w && w.document) {
        w.document.open();
        w.document.write(fullHtml);
        w.document.close();
        setTimeout(() => {
          try { w.focus(); w.print(); } catch (e) { }
        }, 350);
        return;
      }
    } catch (e) { }
    try {
      const iframe = document.createElement('iframe');
      iframe.style.cssText = 'position:fixed;right:0;bottom:0;width:0;height:0;border:0;';
      document.body.appendChild(iframe);
      const idoc = iframe.contentWindow.document;
      idoc.open();
      idoc.write(fullHtml);
      idoc.close();
      setTimeout(() => {
        try { iframe.contentWindow.focus(); iframe.contentWindow.print(); } catch (e) { }
        setTimeout(() => { try { iframe.remove(); } catch (e) { } }, 2500);
      }, 350);
    } catch (e) {
      window.print();
    }
  }


  /* ---------- STANDALONE 4-TAB FINANCE HUB ---------- */
  function FinanceHubStandalone() {
    const {
      state,
      setActiveId,
      setBranchData
    } = useFirebase();

    const [subTab, setSubTab] = useState(() => {
      try {
        const s = localStorage.getItem('mala_finance_subtab') || 'tx';
        return ['tx', 'daily', 'overview', 'accounting'].includes(s) ? s : 'tx';
      } catch (_) { return 'tx'; }
    });
    const [modal, setModal] = useState(null);

    const commitSubTab = nextTab => {
      setSubTab(nextTab);
      try { localStorage.setItem('mala_finance_subtab', nextTab); } catch (_) {}
      const ovHost = typeof document !== 'undefined' ? document.getElementById('mala-overview-host') : null;
      const accHost = typeof document !== 'undefined' ? document.getElementById('mala-accounting-host') : null;
      if (ovHost) ovHost.style.display = nextTab === 'overview' ? 'block' : 'none';
      if (accHost) accHost.style.display = nextTab === 'accounting' ? 'block' : 'none';
      const schedule = typeof requestAnimationFrame === 'function' ? requestAnimationFrame : cb => setTimeout(cb, 0);
      if (nextTab === 'daily' && window.MalaFinanceKit && typeof window.MalaFinanceKit.refreshSyncNow === 'function') {
        window.MalaFinanceKit.refreshSyncNow();
      } else if (nextTab === 'overview') {
        schedule(() => {
          if (window.OverviewKit && typeof window.OverviewKit.refresh === 'function') {
            window.OverviewKit.refresh();
          }
        });
        if (window.MalaFinanceKit && typeof window.MalaFinanceKit.refreshSyncNow === 'function') {
          window.MalaFinanceKit.refreshSyncNow();
        }
      } else if (nextTab === 'accounting') {
        schedule(() => {
          if (window.MalaAccounting && typeof window.MalaAccounting.render === 'function') {
            window.MalaAccounting.render();
          }
        });
        if (window.MalaFinanceKit && typeof window.MalaFinanceKit.refreshSyncNow === 'function') {
          window.MalaFinanceKit.refreshSyncNow();
        }
      }
    };

    useEffect(() => {
      window.__MalaSetSubTab = commitSubTab;
      window.__MalaSetBranch = id => { if (id && id !== 'all') setActiveId(id); };
      commitSubTab(subTab);
      return () => {
        if (window.__MalaSetSubTab === commitSubTab) delete window.__MalaSetSubTab;
      };
    }, []);

    useEffect(() => {
      const ovHost = typeof document !== 'undefined' ? document.getElementById('mala-overview-host') : null;
      const accHost = typeof document !== 'undefined' ? document.getElementById('mala-accounting-host') : null;
      if (ovHost) ovHost.style.display = subTab === 'overview' ? 'block' : 'none';
      if (accHost) accHost.style.display = subTab === 'accounting' ? 'block' : 'none';
    }, [subTab]);

    const showAlert = (title, message, type = 'info', onOk = null) => {
      setModal({
        type: 'alert',
        modalType: type === 'error' || type === 'warning' || type === 'success' ? type : 'info',
        title,
        message,
        onConfirm: () => {
          setModal(null);
          if (onOk) onOk();
        }
      });
    };

    const showConfirm = (title, message, onConfirm, onCancel = null) => {
      setModal({
        type: 'confirm',
        title,
        message,
        onConfirm: () => {
          setModal(null);
          if (onConfirm) onConfirm();
        },
        onCancel: () => {
          setModal(null);
          if (onCancel) onCancel();
        }
      });
    };

    if (!state) return null;

    const branch = state.data[state.activeId] || Object.values(state.data)[0];
    const setBranch = patch => setBranchData(state.activeId, patch);

    const tabs = [
      { id: "tx", label: "บันทึกรายการ", icon: "bi bi-plus-circle-fill" },
      { id: "daily", label: "สรุปรายวัน", icon: "bi bi-bar-chart-line-fill" },
      { id: "overview", label: "ภาพรวม", icon: "bi bi-pie-chart-fill" },
      { id: "accounting", label: "บัญชี", icon: "bi bi-journal-text" }
    ];

    return /*#__PURE__*/React.createElement("div", {
      className: "space-y-4",
      style: { fontFamily: FONT }
    },
    /* Unified Header Bar (Screenshot 1 + Screenshot 4 capsule switcher) */
    /*#__PURE__*/React.createElement("div", {
      style: {
        display: "flex",
        flexDirection: "row",
        flexWrap: "wrap",
        alignItems: "center",
        justifyContent: "space-between",
        gap: "16px",
        background: "#ffffff",
        padding: "16px 20px",
        borderRadius: "16px",
        border: `1.5px solid ${c.line}`,
        boxShadow: "0 1px 3px rgba(0,0,0,0.04)"
      }
    }, /*#__PURE__*/React.createElement("div", {
      style: {
        display: "flex",
        alignItems: "center",
        gap: "16px",
        minWidth: 0
      }
    }, /*#__PURE__*/React.createElement("div", {
      style: {
        width: "48px",
        height: "48px",
        minWidth: "48px",
        borderRadius: "14px",
        background: "#f1f5f9",
        border: "1.5px solid #cbd5e1",
        display: "flex",
        alignItems: "center",
        justifyContent: "center",
        color: "#0f172a",
        fontSize: "1.35rem",
        boxShadow: "0 1px 3px rgba(15,23,42,0.08)",
        flexShrink: 0
      }
    }, /*#__PURE__*/React.createElement("i", {
      className: "bi bi-wallet2"
    })), /*#__PURE__*/React.createElement("div", {
      style: {
        display: "flex",
        flexDirection: "column",
        minWidth: 0,
        gap: "3px"
      }
    }, /*#__PURE__*/React.createElement("div", {
      style: {
        display: "flex",
        alignItems: "center",
        gap: "8px",
        flexWrap: "wrap"
      }
    }, /*#__PURE__*/React.createElement("h1", {
      style: {
        margin: 0,
        fontSize: "1.25rem",
        fontWeight: 800,
        lineHeight: 1.25,
        color: c.ink
      }
    }, "รายรับ-จ่าย"), /*#__PURE__*/React.createElement("span", {
      style: {
        fontSize: "11px",
        fontWeight: 700,
        padding: "2px 8px",
        borderRadius: "999px",
        background: "#f1f5f9",
        color: "#475569",
        border: "1px solid #e2e8f0",
        whiteSpace: "nowrap"
      }
    }, branch?.name || (state.branches.find(b => b.id === state.activeId)?.name) || "TRUST."), /*#__PURE__*/React.createElement("button", {
      type: "button",
      onClick: () => {
        if (window.MalaFinanceKit && typeof window.MalaFinanceKit.refreshSyncNow === 'function') {
          window.MalaFinanceKit.refreshSyncNow().then(changed => {
            if (typeof window.showToast === 'function') {
              window.showToast(changed ? 'ซิงค์ข้อมูล POS & ออนไลน์ล่าสุดแล้ว' : 'ข้อมูลเป็นปัจจุบันแล้ว', 'success');
            }
          });
        }
      },
      title: "ตรวจจับและดึงข้อมูลขายจากหน้า POS และสั่งออนไลน์ล่าสุด",
      style: {
        display: "inline-flex",
        alignItems: "center",
        gap: "4px",
        fontSize: "10.5px",
        fontWeight: 700,
        padding: "2px 9px",
        borderRadius: "999px",
        background: "#ecfdf5",
        color: "#047857",
        border: "1px solid #a7f3d0",
        cursor: "pointer",
        whiteSpace: "nowrap"
      }
    }, /*#__PURE__*/React.createElement("i", { className: "bi bi-arrow-repeat", style: { fontSize: "11px" } }), "ซิงค์ POS & ออนไลน์สด")), /*#__PURE__*/React.createElement("p", {
      style: {
        margin: 0,
        fontSize: "12px",
        color: c.muted,
        whiteSpace: "nowrap",
        overflow: "hidden",
        textOverflow: "ellipsis"
      }
    }, "เชื่อมต่อออร์เดอร์หน้าร้าน (POS), สั่งออนไลน์ลูกค้า และบันทึกรายรับ-รายจ่ายอัตโนมัติ"))),
    /* 4-Tab Capsule Switcher (exact Screenshot 4 aesthetic) */
    /*#__PURE__*/React.createElement("div", {
      style: {
        display: "inline-flex",
        alignItems: "center",
        flexWrap: "wrap",
        background: "#f1f5f9",
        border: "1.5px solid #cbd5e1",
        borderRadius: "16px",
        padding: "5px",
        gap: "6px",
        flexShrink: 0
      }
    }, tabs.map(item => {
      const active = subTab === item.id;
      return /*#__PURE__*/React.createElement("button", {
        key: item.id,
        type: "button",
        "data-mala-tab": item.id,
        onClick: () => commitSubTab(item.id),
        style: {
          display: "inline-flex",
          alignItems: "center",
          justifyContent: "center",
          gap: "8px",
          padding: "9px 20px",
          borderRadius: "12px",
          fontSize: "0.95rem",
          fontWeight: 700,
          fontFamily: FONT,
          background: active ? "#0f172a" : "transparent",
          color: active ? "#ffffff" : "#475569",
          boxShadow: active ? "0 4px 12px rgba(15,23,42,0.18)" : "none",
          border: active ? "1.5px solid #0f172a" : "1.5px solid transparent",
          cursor: "pointer",
          whiteSpace: "nowrap",
          transition: "all 0.15s ease"
        }
      }, /*#__PURE__*/React.createElement("i", {
        className: item.icon,
        style: {
          fontSize: "15px",
          color: active ? "#ffffff" : "#475569"
        }
      }), item.label);
    }))),
    /* Tab 1: บันทึกรายการ */
    subTab === "tx" ? /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement(Transactions, {
      branch: branch,
      setBranch: setBranch,
      alert: showAlert,
      confirm: showConfirm,
      branches: state.branches,
      activeId: state.activeId,
      setActiveId: setActiveId
    })) : null,
    /* Tab 2: สรุปรายวัน */
    subTab === "daily" ? /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement(DailySummary, {
      branch: branch,
      branches: state.branches,
      activeId: state.activeId,
      setActiveId: setActiveId,
      allData: state.data,
      setTab: (t, s) => {
        if (s && ['tx', 'daily', 'overview', 'accounting'].includes(s)) commitSubTab(s);
        else if (['tx', 'daily', 'overview', 'accounting'].includes(t)) commitSubTab(t);
      }
    })) : null,
    /* Shared POS Alert / Confirm Modal */
    modal && /*#__PURE__*/React.createElement(CustomModal, {
      config: modal,
      onClose: () => setModal(null)
    }));
  }

  function mountMalaPosFinance() {
    const rootEl = typeof document !== "undefined" ? document.getElementById("pos-root") : null;
    if (!rootEl) return;
    const root = ReactDOM.createRoot(rootEl);
    root.render(/*#__PURE__*/React.createElement(FinanceHubStandalone, null));
  }

  window.mountMalaPosFinance = mountMalaPosFinance;
  if (typeof document !== "undefined") {
    if (document.readyState === "loading") {
      document.addEventListener("DOMContentLoaded", mountMalaPosFinance);
    } else {
      mountMalaPosFinance();
    }
  }
})();
