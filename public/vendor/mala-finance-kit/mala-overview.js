/* ============================================================
   Overview Analytics Kit (Standalone JS Engine)
   Extracted cleanly from Admin Overview Dashboard (Images 1, 2, 3)
   Works out-of-the-box with built-in demo data, or call:
     OverviewKit.setData({ orders, equipment, accounting, branches, photoBookings })
   ============================================================ */

(function (global) {
  'use strict';

  const _kitConfig = {
    currencySymbol: '฿',
    theme: 'light',
    onOpenAccounting: null,
    onFilterChange: null,
    categoryConfig: null
  };

  function toBE(y) {
    const num = Number(y);
    return num < 2400 ? num + 543 : num;
  }

  function toCE(y) {
    const num = Number(y);
    return num >= 2400 ? num - 543 : num;
  }

  function formatDateStr(date) {
    if (!date) return '';
    const d = date instanceof Date ? date : new Date(date);
    if (isNaN(d.getTime())) return '';
    const y = toBE(d.getFullYear());
    const m = String(d.getMonth() + 1).padStart(2, '0');
    const day = String(d.getDate()).padStart(2, '0');
    return `${y}-${m}-${day}`;
  }

  function parseDateStr(str) {
    if (!str || typeof str !== 'string') return null;
    const cleanStr = str.trim().split(' ')[0].split('T')[0];
    const parts = cleanStr.split('-').map(Number);
    if (parts.length !== 3 || parts.some(isNaN)) return null;
    let [y, m, d] = parts;
    if (y < 2400) y = toBE(y);
    return new Date(toCE(y), m - 1, d);
  }

  function today() {
    return formatDateStr(new Date());
  }

  function addDays(dateStr, n) {
    const d = parseDateStr(dateStr);
    if (!d) return dateStr;
    d.setDate(d.getDate() + n);
    return formatDateStr(d);
  }

  function formatMoney(amount) {
    const num = Math.round(Number(amount) || 0);
    const sym = _kitConfig.currencySymbol || '฿';
    return (num < 0 ? '-' : '') + sym + Math.abs(num).toLocaleString('th-TH');
  }

  function receivedAmountFor(o) {
    if (!o) return 0;
    if (o.status === 'completed' && (o.balance || 0) <= 0) return Math.max(0, Number(o.total || 0));
    const dep = o.depositAwaitingCash ? 0 : Number(o.deposit || 0);
    const sum = dep + Number(o.amountPaid || 0);
    return (Number(o.total || 0) > 0) ? Math.min(Number(o.total || 0), sum) : sum;
  }

  function showToast(msg, type) {
    if (typeof document === 'undefined' || !document.body) return;
    document.querySelectorAll('.ok-toast-container').forEach(el => el.remove());
    const wrap = document.createElement('div');
    wrap.className = 'ok-toast-container';
    wrap.innerHTML = `<div class="ok-toast ${type || 'info'}">${escHtml(msg)}</div>`;
    document.body.appendChild(wrap);
    setTimeout(() => wrap.remove(), 3200);
  }

  // ── Built-in Demo Dataset Generator (dynamically anchored to today) ──
  function createDemoDataset(refDate) {
    const now = refDate instanceof Date ? new Date(refDate) : new Date();
    const ceY = now.getFullYear();
    const ceM = now.getMonth() + 1;
    const todayDom = now.getDate();
    const pad2 = n => String(n).padStart(2, '0');
    const ceYM = `${ceY}-${pad2(ceM)}`;
    const beY = ceY + 543;
    const beYM = `${beY}-${pad2(ceM)}`;

    const equipment = [
      { id: 'eq-cam-1', name: 'Sony ZV-1', category: 'กล้อง', pricePerDay: 650, branchId: 'main', serialNumbers: [{ sn: 'ZV1-01', status: 'available' }] },
      { id: 'eq-cam-2', name: 'Canon 800D', category: 'กล้อง', pricePerDay: 600, branchId: 'main', serialNumbers: [{ sn: '800D-01', status: 'available' }] },
      { id: 'eq-cam-3', name: 'Sony A7R Mark 4', category: 'กล้อง', pricePerDay: 1200, branchId: 'main', serialNumbers: [{ sn: 'A7R4-01', status: 'available' }] },
      { id: 'eq-cam-4', name: 'Canon 750D', category: 'กล้อง', pricePerDay: 550, branchId: 'main', serialNumbers: [{ sn: '750D-01', status: 'available' }] },
      { id: 'eq-cam-5', name: 'Canon 6D Mark II', category: 'กล้อง', pricePerDay: 700, branchId: 'main', serialNumbers: [{ sn: '6D2-01', status: 'available' }] },
      { id: 'eq-cam-6', name: 'Canon 80D', category: 'กล้อง', pricePerDay: 650, branchId: 'main', serialNumbers: [{ sn: '80D-01', status: 'available' }] },
      { id: 'eq-cam-7', name: 'Sony A7 Mark3', category: 'กล้อง', pricePerDay: 750, branchId: 'main', serialNumbers: [{ sn: 'A7M3-01', status: 'available' }] },
      { id: 'eq-lens-1', name: 'Sony 24-70 f2.8 GM', category: 'เลนส์', pricePerDay: 750, branchId: 'main', serialNumbers: [{ sn: 'S2470-01', status: 'available' }] },
      { id: 'eq-lens-2', name: 'Sony 24-70 f2.8 Art (Sigma)', category: 'เลนส์', pricePerDay: 625, branchId: 'main', serialNumbers: [{ sn: 'SIG2470-01', status: 'available' }] },
      { id: 'eq-lens-3', name: 'Canon 50 f1.8', category: 'เลนส์', pricePerDay: 300, branchId: 'main', serialNumbers: [{ sn: 'C50-01', status: 'available' }] },
      { id: 'eq-lens-4', name: 'Sigma 85 f1.4 ART (Canon)', category: 'เลนส์', pricePerDay: 650, branchId: 'main', serialNumbers: [{ sn: 'S85-01', status: 'available' }] },
      { id: 'eq-lens-5', name: 'Canon 24-70 f2.8 mark1', category: 'เลนส์', pricePerDay: 400, branchId: 'main', serialNumbers: [{ sn: 'C2470M1-01', status: 'available' }] },
      { id: 'eq-lens-6', name: 'Canon 24-70 f2.8 mark2', category: 'เลนส์', pricePerDay: 550, branchId: 'main', serialNumbers: [{ sn: 'C2470M2-01', status: 'available' }] },
      { id: 'eq-acc-1', name: 'DJI Ronin RS3 - PRO', category: 'อุปกรณ์เสริม', pricePerDay: 1000, branchId: 'main', serialNumbers: [{ sn: 'RS3-01', status: 'available' }] },
      { id: 'eq-acc-2', name: 'Battery (C) LP-E6 (ใหญ่)*เทียบ', category: 'อุปกรณ์เสริม', pricePerDay: 120, branchId: 'main', serialNumbers: [{ sn: 'LPE6-01', status: 'available' }] },
      { id: 'eq-acc-3', name: 'Battery (C) LP-E17 (เล็ก)*เทียบ', category: 'อุปกรณ์เสริม', pricePerDay: 90, branchId: 'main', serialNumbers: [{ sn: 'LPE17-01', status: 'available' }] },
      { id: 'eq-acc-4', name: 'Flash Godox V1 CANON', category: 'อุปกรณ์เสริม', pricePerDay: 225, branchId: 'main', serialNumbers: [{ sn: 'GV1-01', status: 'available' }] },
      { id: 'eq-acc-5', name: 'Tripod ขาตั้งกล้อง (เล็ก)', category: 'อุปกรณ์เสริม', pricePerDay: 200, branchId: 'main', serialNumbers: [{ sn: 'TRI-01', status: 'available' }] },
      { id: 'eq-light-1', name: 'COB', category: 'ไฟ-Softbox', pricePerDay: 350, branchId: 'main', serialNumbers: [{ sn: 'COB-01', status: 'available' }] },
      { id: 'eq-light-2', name: 'Neewer 150w + อุปกรณ์พกพาได้', category: 'ไฟ-Softbox', pricePerDay: 400, branchId: 'main', serialNumbers: [{ sn: 'NW150-01', status: 'available' }] }
    ];

    const orders = [];
    const accounting = [];
    const photoBookings = [];
    let seq = 1;

    // Seed days from day 1 through today (or 15 days back if early in month so 7d/30d look full)
    const spanDays = Math.max(todayDom, 20);
    for (let offset = spanDays - 1; offset >= 0; offset--) {
      const d = new Date(ceY, ceM - 1, todayDom - offset);
      const dCE = `${d.getFullYear()}-${pad2(d.getMonth() + 1)}-${pad2(d.getDate())}`;
      const dBE = `${d.getFullYear() + 543}-${pad2(d.getMonth() + 1)}-${pad2(d.getDate())}`;
      const idx = (spanDays - 1 - offset);

      const cam = equipment[idx % 7];
      const lens = equipment[7 + (idx % 6)];
      const acc = equipment[13 + (idx % 5)];
      const light = equipment[18 + (idx % 2)];

      // Online rental order
      const rDays = (idx % 3 === 0) ? 2 : 1;
      const onlineTotal = (cam.pricePerDay + lens.pricePerDay) * rDays;
      const oId = `ORD-${1000 + seq++}`;
      orders.push({
        id: oId,
        source: idx % 2 === 0 ? 'online' : 'pos',
        isWalkIn: idx % 2 !== 0,
        status: 'completed',
        branchId: 'main',
        customerName: `ลูกค้าตัวอย่าง ${idx + 1}`,
        startDate: dBE,
        pickupDate: dBE,
        createdAt: `${dCE}T10:${pad2((idx * 7) % 55)}:00`,
        total: onlineTotal,
        deposit: Math.round(onlineTotal * 0.3),
        amountPaid: onlineTotal - Math.round(onlineTotal * 0.3),
        balance: 0,
        items: [
          { equipmentId: cam.id, name: cam.name, category: cam.category, quantity: 1, rentalDays: rDays, pricePerDay: cam.pricePerDay },
          { equipmentId: lens.id, name: lens.name, category: lens.category, quantity: 1, rentalDays: rDays, pricePerDay: lens.pricePerDay }
        ]
      });

      // POS accessory/lighting order
      const posTotal = acc.pricePerDay + (idx % 4 === 0 ? light.pricePerDay : 0);
      const pId = `POS-${2000 + seq++}`;
      const posItems = [
        { equipmentId: acc.id, name: acc.name, category: acc.category, quantity: 1 + (idx % 2), rentalDays: 1, pricePerDay: acc.pricePerDay }
      ];
      if (idx % 4 === 0) {
        posItems.push({ equipmentId: light.id, name: light.name, category: light.category, quantity: 1, rentalDays: 1, pricePerDay: light.pricePerDay });
      }
      orders.push({
        id: pId,
        source: 'pos',
        isWalkIn: true,
        status: 'completed',
        branchId: 'main',
        customerName: `หน้าร้าน ${idx + 1}`,
        startDate: dBE,
        pickupDate: dBE,
        createdAt: `${dCE}T14:${pad2((idx * 11) % 50)}:00`,
        total: posTotal,
        deposit: posTotal,
        amountPaid: 0,
        balance: 0,
        items: posItems
      });

      // Photo studio bookings (makes card 4 populate cleanly!)
      const photoNum = 2 + (idx % 4);
      for (let p = 0; p < photoNum; p++) {
        photoBookings.push({
          id: `PH-${idx}-${p}`,
          status: 'completed',
          branchId: 'main',
          bookingDate: dBE,
          createdAt: `${dCE}T1${(p % 8)}:15:00`,
          totalPrice: 250 + (p * 50)
        });
      }

      // Direct accounting POS/Studio income + operating expenses
      accounting.push({
        id: `ACC-INC-${idx}`,
        type: 'income',
        source: 'pos',
        category: 'บริการสตูดิโอ / ถ่ายรูปหน้าตรง',
        description: `ถ่ายรูปหน้าตรง & ปริ้นภาพ (${photoNum} คิว)`,
        date: dCE,
        createdAt: `${dCE}T15:30:00`,
        branchId: 'main',
        amount: 950 + ((idx * 370) % 2400)
      });

      if (idx === 0 || idx % 2 === 1) {
        accounting.push({
          id: `ACC-EXP-${idx}`,
          type: 'expense',
          category: idx === 0 ? 'ค่าเช่าร้าน & สาธารณูปโภค' : (idx % 3 === 0 ? 'ค่าโฆษณา / ยิงแอด' : 'ค่าบำรุงรักษา & อุปกรณ์'),
          description: idx === 0 ? 'ค่าเช่าสถานที่ & ไฟฟ้าประจำเดือน' : 'ค่าดำเนินการ & ค่าส่งอุปกรณ์',
          date: dCE,
          createdAt: `${dCE}T17:10:00`,
          branchId: 'main',
          amount: idx === 0 ? 4800 : 450 + ((idx * 290) % 1650)
        });
      }
    }

    // Add extra hourly orders specifically on today so "วันนี้" & DAILY show smooth hourly curves!
    const todayCE = `${ceY}-${pad2(ceM)}-${pad2(todayDom)}`;
    const todayBE = `${beY}-${pad2(ceM)}-${pad2(todayDom)}`;
    [10, 12, 15, 18].forEach((hr, hIdx) => {
      const cam = equipment[(hIdx + 1) % 7];
      orders.push({
        id: `ORD-TD-${hIdx + 1}`,
        source: hIdx % 2 === 0 ? 'pos' : 'online',
        isWalkIn: hIdx % 2 === 0,
        status: 'picked_up',
        branchId: 'main',
        customerName: `ลูกค้าวันนี้ ${hIdx + 1}`,
        startDate: todayBE,
        pickupDate: todayBE,
        createdAt: `${todayCE}T${pad2(hr)}:20:00`,
        total: cam.pricePerDay + 350,
        deposit: cam.pricePerDay + 350,
        amountPaid: 0,
        balance: 0,
        items: [
          { equipmentId: cam.id, name: cam.name, category: cam.category, quantity: 1, rentalDays: 1, pricePerDay: cam.pricePerDay },
          { equipmentId: 'eq-acc-3', name: 'Battery (C) LP-E17 (เล็ก)*เทียบ', category: 'อุปกรณ์เสริม', quantity: 2, rentalDays: 1, pricePerDay: 90 }
        ]
      });
    });

    return {
      branches: [{ id: 'trust', name: 'TRUST.' }],
      equipment,
      orders,
      accounting,
      photoBookings
    };
  }

  let _kitDb = createDemoDataset();

  function getDB() {
    if (global.MalaFinanceKit && typeof global.MalaFinanceKit.getData === 'function') {
      return global.MalaFinanceKit.getData();
    }
    if (typeof global.getDB === 'function') {
      return global.getDB();
    }
    return _kitDb;
  }

  async function ensureOverviewAccountingForBounds() {
    return false;
  }

  async function ensureAnalyticsHistoryForPeriod() {
    return false;
  }

  function goAccounting() {
    if (typeof _kitConfig.onOpenAccounting === 'function') {
      _kitConfig.onOpenAccounting({ branchId: currentBranchFilter, bounds: getOvDateBounds() });
      return;
    }
    if (global.MalaFinanceKit && typeof global.MalaFinanceKit.setTab === 'function') {
      global.MalaFinanceKit.setTab('accounting');
    }
  }



function escHtml(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c])); }
const VALID_DASH_PERIODS = ['today', '3', '7', '10', '20', '30', '31'];
function normalizeDashPeriod(p) {
  const s = String(p || 'today').trim();
  return VALID_DASH_PERIODS.includes(s) ? s : 'today';
}
// ล้างแคชเก่าของส่วนที่ถูกตัดออก (operations section / 14d chart) ให้สะอาด
let currentBranchFilter = localStorage.getItem('overview_kit_branch') || '';
let currentPeriod = normalizeDashPeriod(localStorage.getItem('overview_kit_period') || 'today');
let _revUseTopOvRange = true;
let revSourceFilter = 'all';
let revSearchQuery = '';
let revBarMetricMode = 'income'; // 'income' | 'expense' | 'net' | 'combined'
let revShowAvgCompare = false;
let revShowCatDrawer = false;
let revSelectedSlotIdx = null;
let _revSplineChartInstance = null;
let _revSeriesVisibility = [true, true, true];
let _revLastSeries = null;
const _revHistoryFetchedKeys = new Set();
// Memoized O(N+M) caches for ultra-fast Overview & Analytics rendering (5–10x speedup)
let _ovOrdersRevCache = null;
let _ovNormEventsCache = new Map();
let _ovRefreshRafId = null;
// Same fix as daily-operations.html's _livePendingOrders — the sidebar's "รออนุมัติ" badge
// (and this page's own "รออนุมัติการจอง" task card) only ever reflected whatever getDB().orders
// held at the moment 'db-ready' last fired (page load's one background refetch), so a staff
// member leaving this dashboard open all shift kept seeing a stale count even as new bookings
// came in. Scoped to status=='pending' only (always a small set) instead of live-syncing the
// full orders collection.
let _livePendingOrders = null;
let _vpsDashboardStats = null;


function syncRevPeriodButtonsUI() {
  let activePeriod = currentPeriod;
  if (_revUseTopOvRange && typeof getOvDateBounds === 'function') {
    const b = getOvDateBounds();
    const nowStr = typeof _ovFmtYmd === 'function' ? _ovFmtYmd(new Date()) : '';
    if (b.mode === 'day' && b.startStr === nowStr && b.endStr === nowStr) {
      activePeriod = 'today';
    } else {
      activePeriod = '__top_ov__';
    }
  }
  document.querySelectorAll('#rev-period-pills .rev-period-btn').forEach(btn => {
    btn.classList.toggle('active', btn.dataset.period === activePeriod);
  });
  const sel = document.getElementById('filter-period');
  if (sel && VALID_DASH_PERIODS.includes(currentPeriod) && sel.value !== currentPeriod) sel.value = currentPeriod;
}

function filteredOrders(db) {
  const hasIso = typeof window.ckHasIsolatedBranches === 'function' && window.ckHasIsolatedBranches();
  const scopeFn = typeof window.ckIsBranchAllowedInCurrentScope === 'function' ? window.ckIsBranchAllowedInCurrentScope : null;
  return currentBranchFilter
    ? db.orders.filter(o => o.branchId === currentBranchFilter)
    : (hasIso && scopeFn ? db.orders.filter(o => !o.branchId || scopeFn(o.branchId)) : db.orders);
}
function filteredEquipment(db) {
  const hasIso = typeof window.ckHasIsolatedBranches === 'function' && window.ckHasIsolatedBranches();
  const scopeFn = typeof window.ckIsBranchAllowedInCurrentScope === 'function' ? window.ckIsBranchAllowedInCurrentScope : null;
  const isPhysical = typeof window.ckIsPhysicalStockEq === 'function'
    ? window.ckIsPhysicalStockEq
    : (e => Boolean(e && !e.isBundle && e.category !== 'เซ็ทอุปกรณ์'));
  const getSnBr = typeof window.ckGetSnBranch === 'function'
    ? window.ckGetSnBranch
    : ((e, sn) => (sn && (sn.currentBranchId || sn.branchId)) || (e && e.branchId) || ((db && db.branches && db.branches[0]?.id) || 'trust'));

  return (db.equipment || []).reduce((acc, e) => {
    if (!isPhysical(e)) return acc;
    const sns = Array.isArray(e.serialNumbers) ? e.serialNumbers : [];
    if (currentBranchFilter) {
      const matchingSNs = sns.filter(sn => getSnBr(e, sn) === currentBranchFilter);
      if (matchingSNs.length > 0) acc.push({ ...e, serialNumbers: matchingSNs });
      return acc;
    }
    if (hasIso && scopeFn) {
      const allowedSNs = sns.filter(sn => scopeFn(getSnBr(e, sn)));
      if (allowedSNs.length > 0) acc.push({ ...e, serialNumbers: allowedSNs });
      else if (sns.length === 0 && (e.branchId === 'all' || scopeFn(e.branchId))) acc.push(e);
      return acc;
    }
    acc.push(e);
    return acc;
  }, []);
}

function _getFastLoggedIncomeMap(orders, accounting) {
  const ordersArr = orders || [];
  const accArr = accounting || [];
  const oLen = ordersArr.length;
  const aLen = accArr.length;
  const aHead = aLen > 0 ? accArr[0]?.id : '';
  const aTail = aLen > 0 ? accArr[aLen - 1]?.id + ':' + (accArr[aLen - 1]?.amount || 0) : '';
  if (
    _ovOrdersRevCache &&
    _ovOrdersRevCache.ordersArr === ordersArr &&
    _ovOrdersRevCache.accArr === accArr &&
    _ovOrdersRevCache.oLen === oLen &&
    _ovOrdersRevCache.aLen === aLen &&
    _ovOrdersRevCache.aHead === aHead &&
    _ovOrdersRevCache.aTail === aTail
  ) {
    return _ovOrdersRevCache.map;
  }

  const map = new Map();
  const knownOrderIds = new Set();
  const legacyOrders = []; // { ts, id }
  ordersArr.forEach(o => {
    if (!o || !o.id) return;
    const oid = String(o.id);
    knownOrderIds.add(oid);
    const mLegacy = oid.match(/^ORD-POS-(\d+)$/);
    if (mLegacy) legacyOrders.push({ ts: Number(mLegacy[1]), id: oid });
  });

  accArr.forEach(a => {
    if (!a || !a.id) return;
    const aid = String(a.id);
    const val = a.type === 'expense' ? -(Number(a.amount) || 0) : (Number(a.amount) || 0);
    const matchedOids = new Set();

    if (a.orderId && knownOrderIds.has(String(a.orderId))) {
      const oid = String(a.orderId);
      if (aid !== 'TX-FINE-' + oid && aid !== 'TX-POS-FINE-' + oid) matchedOids.add(oid);
    }

    const ordIdx = aid.indexOf('ORD-');
    if (ordIdx > 0) {
      const tail = aid.slice(ordIdx);
      if (knownOrderIds.has(tail)) {
        if (aid !== 'TX-FINE-' + tail && aid !== 'TX-POS-FINE-' + tail) matchedOids.add(tail);
      } else if (aid.startsWith('TX-DEBT-')) {
        const stripped = tail.replace(/-\d+$/, '');
        if (knownOrderIds.has(stripped) && aid.startsWith('TX-DEBT-' + stripped + '-')) {
          matchedOids.add(stripped);
        }
      }
    }

    if (legacyOrders.length > 0 && /^TX-(DEP|POS|POS-CASH|POS-TRF|RTN|PKP)-(\d+)$/.test(aid)) {
      const txTs = Number(aid.match(/\d+$/)[0]);
      for (let i = 0; i < legacyOrders.length; i++) {
        if (Math.abs(txTs - legacyOrders[i].ts) <= 5000) {
          matchedOids.add(legacyOrders[i].id);
        }
      }
    }

    matchedOids.forEach(oid => {
      map.set(oid, (map.get(oid) || 0) + val);
    });
  });

  _ovOrdersRevCache = { ordersArr, accArr, oLen, aLen, aHead, aTail, map };
  return map;
}

function _fastComputeOrderRevenue(o, loggedMap, accounting) {
  if (!o || (o.total || 0) <= 0) return 0;
  const status = o.status;
  if (status === 'picked_up' || status === 'returned' || status === 'completed') {
    const oid = String(o.id || '');
    let logged = 0;
    if (oid.startsWith('ORD-')) {
      logged = loggedMap.get(oid) || 0;
    } else if (typeof computeOrderRevenue === 'function') {
      return computeOrderRevenue(o, accounting);
    }
    const cap = (status === 'completed' && (o.balance || 0) <= 0)
      ? (o.total || 0) + (o.walletCreditUsed || 0)
      : (typeof receivedAmountFor === 'function' ? receivedAmountFor(o) : (o.deposit || 0) + (o.amountPaid || 0)) + (o.walletCreditUsed || 0);
    if (cap <= 0) return 0;
    return Math.min(cap, Math.max(0, cap - Math.max(0, logged)));
  }
  if (status === 'cancelled_admin' && o.depositSeized) {
    const oid = String(o.id || '');
    const logged = oid.startsWith('ORD-') ? (loggedMap.get(oid) || 0) : 0;
    if (logged > 0 || o.depositPaid) return 0;
    return o.deposit || 200;
  }
  return 0;
}

function orderRevenue(o) {
  const db = getDB();
  const loggedMap = _getFastLoggedIncomeMap(db.orders, db.accounting);
  return _fastComputeOrderRevenue(o, loggedMap, db.accounting);
}

// ════════════════════════════════════════════════════════════════════
// Unified Real Revenue & Expense Analytics Engine (Bar + Spline Charts)
// ════════════════════════════════════════════════════════════════════
function toDashDateStr(raw) {
  if (!raw) return '';
  if (typeof raw === 'object') {
    if (typeof raw.toDate === 'function') return formatDateStr(raw.toDate());
    if (typeof raw.seconds === 'number') return formatDateStr(new Date(raw.seconds * 1000));
  }
  const str = String(raw).trim();
  if (!str) return '';
  // Exact BE/CE date prefix without time
  const mDate = str.match(/^(\d{4})-(\d{2})-(\d{2})$/);
  if (mDate) {
    let yr = parseInt(mDate[1], 10);
    if (yr < 2400) yr += 543;
    return `${yr}-${mDate[2]}-${mDate[3]}`;
  }
  // ISO datetime with BE or CE year (e.g. 2569-11-13T10:30:00 or 2026-11-13T10:30:00Z)
  const mIso = str.match(/^(\d{4})-(\d{2})-(\d{2})[T ](\d{2}):(\d{2})/);
  if (mIso) {
    let yr = parseInt(mIso[1], 10);
    if (yr >= 2400) yr -= 543;
    const normalizedIso = `${yr}-${mIso[2]}-${mIso[3]}T${str.slice(11)}`;
    const dt = new Date(normalizedIso);
    if (!isNaN(dt.getTime())) return formatDateStr(dt);
    const beYr = yr + 543;
    return `${beYr}-${mIso[2]}-${mIso[3]}`;
  }
  const d = parseDateStr(str);
  return d ? formatDateStr(d) : '';
}

function extractHourFromRecord(rec, canonicalDateStr) {
  if (!rec) return null;
  // 1. Explicit time fields ("14:35" / "09:00")
  const explicitFields = [rec.time, rec.createdTime, rec.pickupTime, rec.returnTime, rec.recordedTime];
  for (const tf of explicitFields) {
    if (typeof tf === 'string') {
      const mt = tf.trim().match(/^(\d{1,2}):(\d{2})/);
      if (mt) {
        const h = parseInt(mt[1], 10);
        if (h >= 0 && h <= 23) return h;
      }
    }
  }
  // 2. Timestamp objects or ISO datetimes
  const tsFields = [rec.paidAt, rec.createdAt, rec.timestamp, rec.updatedAt];
  for (const ts of tsFields) {
    if (!ts) continue;
    if (typeof ts === 'object') {
      const dObj = typeof ts.toDate === 'function' ? ts.toDate() : (typeof ts.seconds === 'number' ? new Date(ts.seconds * 1000) : null);
      if (dObj && !isNaN(dObj.getTime())) return dObj.getHours();
    }
    if (typeof ts === 'string') {
      const m = ts.trim().match(/^(\d{4})-(\d{2})-(\d{2})[T ](\d{2}):(\d{2})/);
      if (m) {
        let yr = parseInt(m[1], 10);
        if (yr >= 2400) yr -= 543;
        const iso = `${yr}-${m[2]}-${m[3]}T${ts.trim().slice(11)}`;
        const dt = new Date(iso);
        if (!isNaN(dt.getTime())) return dt.getHours();
        const rawH = parseInt(m[4], 10);
        if (rawH >= 0 && rawH <= 23) return rawH;
      }
    }
  }
  // 3. Epoch timestamp inside ID (e.g. ORD-POS-17945... / TX-17945...) matching same date
  const idStr = String(rec.id || '');
  const mEpoch = idStr.match(/(1[6-9]\d{11})/);
  if (mEpoch) {
    const dt = new Date(parseInt(mEpoch[1], 10));
    if (!isNaN(dt.getTime()) && (!canonicalDateStr || formatDateStr(dt) === canonicalDateStr)) {
      return dt.getHours();
    }
  }
  return null;
}

function parseHourInt(timeStr, fallbackHour) {
  if (typeof timeStr === 'string') {
    const m = timeStr.trim().match(/^(\d{1,2}):(\d{2})/);
    if (m) {
      const h = parseInt(m[1], 10);
      if (h >= 0 && h <= 23) return h;
    }
  }
  return fallbackHour;
}

function getShopHoursBounds(db, branchId, seenHoursToday) {
  const branches = (db && db.branches) || [];
  const activeBranches = branchId
    ? branches.filter(b => b.id === branchId)
    : branches.filter(b => b.isOpen !== false);
  const list = activeBranches.length ? activeBranches : branches;

  let openHour = 9;
  let closeHour = 18;
  if (list.length > 0) {
    openHour = Math.min(...list.map(b => parseHourInt(b.openingTime, 9)));
    closeHour = Math.max(...list.map(b => {
      const ch = parseHourInt(b.closingTime, 18);
      const ev = parseHourInt(b.eveningPickupEnd, ch);
      return Math.max(ch, ev);
    }));
  }
  // ขยายขอบช่วงเวลาอัตโนมัติหากวันนี้มีรายการเกิดขึ้นก่อนเวลาเปิดหรือหลังเวลาปิดเล็กน้อย
  if (Array.isArray(seenHoursToday) && seenHoursToday.length > 0) {
    const minSeen = Math.min(...seenHoursToday);
    const maxSeen = Math.max(...seenHoursToday);
    if (minSeen < openHour) openHour = Math.max(0, minSeen);
    if (maxSeen > closeHour) closeHour = Math.min(23, maxSeen);
  }
  if (closeHour < openHour) closeHour = openHour;
  return { openHour, closeHour };
}

function fmtCompactBaht(val) {
  const n = Number(val) || 0;
  const sign = n < 0 ? '-' : '';
  const abs = Math.abs(n);
  if (abs >= 1000000) return `${sign}฿${(abs / 1000000).toFixed(1).replace(/\.0$/, '')}M`;
  if (abs >= 10000) return `${sign}฿${Math.round(abs / 1000)}k`;
  if (abs >= 1000) return `${sign}฿${(abs / 1000).toFixed(1).replace(/\.0$/, '')}k`;
  return `${sign}฿${Math.round(abs).toLocaleString('th-TH')}`;
}

function _evDateBEToCE(dashStr) {
  if (!dashStr) return '';
  const m = String(dashStr).match(/^(\d{4})-(\d{2})-(\d{2})/);
  if (!m) return '';
  let y = parseInt(m[1], 10);
  if (y >= 2400) y -= 543;
  return `${y}-${m[2]}-${m[3]}`;
}

function _evDateCEToBE(ceStr) {
  if (!ceStr) return '';
  const m = String(ceStr).match(/^(\d{4})-(\d{2})-(\d{2})/);
  if (!m) return '';
  let y = parseInt(m[1], 10);
  if (y < 2400) y += 543;
  return `${y}-${m[2]}-${m[3]}`;
}

function collectNormalizedFinancialEvents(db, branchId) {
  const orders = (db && db.orders) || [];
  const accounting = (db && db.accounting) || [];
  const branches = (db && db.branches) || [];
  const key = `${branchId || '__ALL__'}`;
  const aLen = accounting.length;
  const oLen = orders.length;
  const sig = `${oLen}|${aLen}|${aLen ? (accounting[0]?.id + ':' + accounting[aLen - 1]?.id + ':' + (accounting[aLen - 1]?.amount || 0)) : ''}`;
  const cached = _ovNormEventsCache.get(key);
  if (cached && cached.sig === sig && cached.ordersRef === orders && cached.accRef === accounting) {
    return cached.events;
  }

  const orderById = new Map();
  for (let i = 0; i < oLen; i++) {
    const o = orders[i];
    if (o && o.id) orderById.set(o.id, o);
  }
  const branchNameById = new Map(branches.map(b => [b.id, b.name || b.shortName || b.id]));
  const loggedMap = _getFastLoggedIncomeMap(orders, accounting);
  const events = [];

  // 1. Accounting Ledger Entries (aligned 100% with accounting.html: skip isAuditLog & excludeFromTotals)
  for (let i = 0; i < aLen; i++) {
    const a = accounting[i];
    if (!a || a.isAuditLog || a.excludeFromTotals) continue;
    if (branchId && a.branchId !== branchId) continue;
    const type = a.type || 'income';
    if (type !== 'income' && type !== 'deposit' && type !== 'expense') continue;

    const id = String(a.id || '');
    const rawDesc = String(a.description || a.desc || a.item || '');
    if (type === 'income' || type === 'deposit') {
      const orderId = a.orderId || (id.startsWith('TX-') ? (id.match(/ORD-[A-Za-z0-9_-]+/) || [''])[0] : (rawDesc.match(/ORD-[A-Za-z0-9_-]+/) || [''])[0]);
      if (orderId) {
        const matched = orderById.get(orderId);
        if (matched) {
          if (matched.status === 'rejected' || matched.status === 'cancelled_timeout') continue;
          if (matched.status === 'cancelled_admin' && !matched.depositSeized && !id.startsWith('TX-CANCEL-')) continue;
        }
      }
    }

    const dateStr = toDashDateStr(a.date || a.createdAt);
    if (!dateStr) continue;
    const ceDateStr = _evDateBEToCE(dateStr);
    if (!ceDateStr) continue;
    const amt = Number(a.amount || 0);
    if (!amt) continue;

    const isPos = id.startsWith('TX-POS-') || id.startsWith('TX-POS') || a.source === 'pos';
    const isOrder = !isPos && (id.startsWith('TX-DEP-') || id.startsWith('TX-PKP-') || id.startsWith('TX-RTN-') || id.startsWith('TX-ADJ-') || id.startsWith('TX-CANCEL-') || !!a.orderId);
    const channel = isPos ? 'pos' : (isOrder ? 'orders' : 'manual');
    const category = a.category || (type === 'expense' ? 'รายจ่ายทั่วไป' : 'รายรับทั่วไป');
    const searchBlob = [id, rawDesc, category, a.customerName, a.employeeName, a.orderId, branchNameById.get(a.branchId) || '']
      .filter(Boolean).join(' ').toLowerCase();

    events.push({
      id,
      kind: type === 'expense' ? 'expense' : 'income',
      channel,
      dateStr,
      ceDateStr,
      hour: extractHourFromRecord(a, dateStr),
      amount: amt,
      category,
      desc: rawDesc || category,
      customer: a.customerName || '',
      branchId: a.branchId || '',
      searchBlob
    });
  }

  // 2. Online / Unlogged Order Revenue (O(1) loggedMap lookup, 0 overlap with accounting)
  for (let i = 0; i < oLen; i++) {
    const o = orders[i];
    if (!o || (branchId && o.branchId !== branchId)) continue;
    const rev = _fastComputeOrderRevenue(o, loggedMap, accounting);
    if (!(rev > 0)) continue;
    const dateStr = toDashDateStr(o.createdAt || o.startDate || o.createdDate);
    if (!dateStr) continue;
    const ceDateStr = _evDateBEToCE(dateStr);
    if (!ceDateStr) continue;
    const isPosOrder = String(o.id || '').startsWith('ORD-POS-');
    const channel = isPosOrder ? 'pos' : 'orders';
    const category = o.status === 'cancelled_admin' ? 'ค่าปรับ / ยึดมัดจำ' : (isPosOrder ? 'ขาย/เช่าหน้าร้าน POS' : 'จองคิวออนไลน์');
    const desc = `${category} — ${o.customerName || 'ลูกค้า'} (${o.id})`;
    const searchBlob = [o.id, desc, category, o.customerName, o.customerPhone, branchNameById.get(o.branchId) || '']
      .filter(Boolean).join(' ').toLowerCase();

    events.push({
      id: 'ORD-' + o.id,
      kind: 'income',
      channel,
      dateStr,
      ceDateStr,
      hour: extractHourFromRecord(o, dateStr),
      amount: rev,
      category,
      desc,
      customer: o.customerName || '',
      branchId: o.branchId || '',
      searchBlob
    });
  }

  if (_ovNormEventsCache.size > 16) _ovNormEventsCache.clear();
  _ovNormEventsCache.set(key, { sig, ordersRef: orders, accRef: accounting, events });
  return events;
}

function computeAnalyticsSeries(db) {
  const periodKey = normalizeDashPeriod(currentPeriod);
  const todayStr = today();
  const q = (revSearchQuery || '').trim().toLowerCase();
  const src = revSourceFilter || 'all';

  const allEvents = collectNormalizedFinancialEvents(db, currentBranchFilter).filter(ev => {
    if (src !== 'all' && ev.channel !== src) return false;
    if (q && !ev.searchBlob.includes(q)) return false;
    return true;
  });

  let slots = [];
  let prevIncome = 0;
  let prevExpense = 0;
  let mode = 'daily';
  let hourBounds = { openHour: 9, closeHour: 18 };
  let activeEventsInRange = [];
  let titleText = '';
  let dateRangeText = '';

  const bounds = (_revUseTopOvRange && typeof getOvDateBounds === 'function') ? getOvDateBounds() : null;
  const pad2 = n => String(n).padStart(2, '0');
  const parseCE = (ymd) => {
    const [y, m, d] = String(ymd || '').split('-').map(Number);
    return (y && m && d) ? new Date(y, m - 1, d) : null;
  };
  const fmtCE = (d) => `${d.getFullYear()}-${pad2(d.getMonth() + 1)}-${pad2(d.getDate())}`;
  const thMonthsShort = ['ม.ค.','ก.พ.','มี.ค.','เม.ย.','พ.ค.','มิ.ย.','ก.ค.','ส.ค.','ก.ย.','ต.ค.','พ.ย.','ธ.ค.'];

  if (bounds) {
    if (bounds.mode === 'day' && bounds.startStr === bounds.endStr) {
      // Single-day hourly breakdown for ANY chosen day
      mode = 'hourly';
      const targetBE = _evDateCEToBE(bounds.startStr);
      const dayEvents = allEvents.filter(ev => ev.ceDateStr === bounds.startStr);
      activeEventsInRange = dayEvents;
      const seenHours = dayEvents.map(ev => ev.hour).filter(h => typeof h === 'number' && h >= 0 && h <= 23);
      hourBounds = getShopHoursBounds(db, currentBranchFilter, seenHours);

      const slotMap = new Map();
      for (let h = hourBounds.openHour; h <= hourBounds.closeHour; h++) {
        const hh = pad2(h) + ':00';
        const slotObj = {
          key: String(h),
          label: hh,
          shortLabel: hh,
          fullLabel: `${hh} – ${pad2(h)}:59 น.`,
          income: 0,
          expense: 0,
          net: 0,
          count: 0
        };
        slots.push(slotObj);
        slotMap.set(h, slotObj);
      }

      dayEvents.forEach(ev => {
        let h = typeof ev.hour === 'number' ? ev.hour : hourBounds.openHour;
        if (h < hourBounds.openHour) h = hourBounds.openHour;
        if (h > hourBounds.closeHour) h = hourBounds.closeHour;
        const bucket = slotMap.get(h);
        if (!bucket) return;
        if (ev.kind === 'expense') bucket.expense += ev.amount;
        else bucket.income += ev.amount;
        bucket.count += 1;
      });
      slots.forEach(s => { s.net = s.income - s.expense; });

      const dPrev = parseCE(bounds.startStr);
      if (dPrev) {
        dPrev.setDate(dPrev.getDate() - 1);
        const prevCE = fmtCE(dPrev);
        allEvents.filter(ev => ev.ceDateStr === prevCE).forEach(ev => {
          if (ev.kind === 'expense') prevExpense += ev.amount;
          else prevIncome += ev.amount;
        });
      }
      const openTxt = `${pad2(hourBounds.openHour)}:00`;
      const closeTxt = `${pad2(hourBounds.closeHour)}:00`;
      titleText = `แนวโน้มรายรับ - รายจ่าย วันที่ ${bounds.displayText} (รายชั่วโมง)`;
      dateRangeText = `${targetBE === todayStr ? 'วันนี้' : bounds.displayText} (${openTxt}–${closeTxt} น.)`;
    } else {
      const sDate = parseCE(bounds.startStr);
      const eDate = parseCE(bounds.endStr);
      const diffDays = (sDate && eDate) ? Math.max(1, Math.round((eDate - sDate) / 86400000) + 1) : 31;

      if (bounds.mode === 'year' || bounds.mode === 'all' || diffDays > 93) {
        // Monthly bucketing (Year / All-Time / Long Custom Ranges)
        mode = 'monthly';
        const ymKeys = [];
        if (bounds.mode === 'year') {
          const now = new Date();
          const yr = _ovFilterState.yearCE;
          const maxM = yr === now.getFullYear() ? now.getMonth() : 11;
          for (let m = 0; m <= maxM; m++) ymKeys.push(`${yr}-${pad2(m + 1)}`);
          const prevStartCE = `${yr - 1}-01-01`;
          const prevEndCE = `${yr - 1}-${pad2(maxM + 1)}-31`;
          allEvents.forEach(ev => {
            if (ev.ceDateStr >= prevStartCE && ev.ceDateStr <= prevEndCE) {
              if (ev.kind === 'expense') prevExpense += ev.amount;
              else prevIncome += ev.amount;
            }
          });
        } else if (bounds.mode === 'all') {
          let minYm = '';
          let maxYm = '';
          allEvents.forEach(ev => {
            const ym = ev.ceDateStr.slice(0, 7);
            if (!minYm || ym < minYm) minYm = ym;
            if (!maxYm || ym > maxYm) maxYm = ym;
          });
          const now = new Date();
          const curYm = `${now.getFullYear()}-${pad2(now.getMonth() + 1)}`;
          if (!minYm) minYm = curYm;
          if (!maxYm || curYm > maxYm) maxYm = curYm;
          let [cy, cm] = minYm.split('-').map(Number);
          const [ey, em] = maxYm.split('-').map(Number);
          while (cy < ey || (cy === ey && cm <= em)) {
            ymKeys.push(`${cy}-${pad2(cm)}`);
            cm++;
            if (cm > 12) { cm = 1; cy++; }
          }
        } else {
          let [cy, cm] = bounds.startStr.slice(0, 7).split('-').map(Number);
          const [ey, em] = bounds.endStr.slice(0, 7).split('-').map(Number);
          while (cy < ey || (cy === ey && cm <= em)) {
            ymKeys.push(`${cy}-${pad2(cm)}`);
            cm++;
            if (cm > 12) { cm = 1; cy++; }
          }
        }

        const slotMap = new Map();
        ymKeys.forEach(ym => {
          const [yy, mm] = ym.split('-').map(Number);
          const beShort = String((yy + 543) % 100);
          const shortLbl = `${thMonthsShort[mm - 1]} ${beShort}`;
          const slotObj = {
            key: ym,
            label: shortLbl,
            shortLabel: shortLbl,
            fullLabel: `${thMonthsShort[mm - 1]} ${yy + 543}`,
            income: 0,
            expense: 0,
            net: 0,
            count: 0
          };
          slots.push(slotObj);
          slotMap.set(ym, slotObj);
        });

        allEvents.forEach(ev => {
          if (bounds.mode === 'all' || (ev.ceDateStr >= bounds.startStr && ev.ceDateStr <= bounds.endStr)) {
            activeEventsInRange.push(ev);
            const bucket = slotMap.get(ev.ceDateStr.slice(0, 7));
            if (bucket) {
              if (ev.kind === 'expense') bucket.expense += ev.amount;
              else bucket.income += ev.amount;
              bucket.count += 1;
            }
          }
        });
        slots.forEach(s => { s.net = s.income - s.expense; });
        titleText = `แนวโน้มรายรับ - รายจ่าย ${bounds.displayText}`;
        dateRangeText = `${bounds.displayText} (${slots.length} เดือน)`;
      } else {
        // Daily bucketing (Current Month MTD e.g. 1..14 / Past Month 1..31 / Date Range)
        mode = 'daily';
        const slotMap = new Map();
        const curD = new Date(sDate.getTime());
        while (curD <= eDate) {
          const dStrCE = fmtCE(curD);
          const ddmm = `${pad2(curD.getDate())}/${pad2(curD.getMonth() + 1)}`;
          const slotObj = {
            key: dStrCE,
            label: ddmm,
            shortLabel: ddmm,
            fullLabel: `วันที่ ${curD.getDate()}/${curD.getMonth() + 1}/${curD.getFullYear() + 543}`,
            income: 0,
            expense: 0,
            net: 0,
            count: 0
          };
          slots.push(slotObj);
          slotMap.set(dStrCE, slotObj);
          curD.setDate(curD.getDate() + 1);
        }

        const prevEndD = new Date(sDate.getTime());
        prevEndD.setDate(prevEndD.getDate() - 1);
        const prevStartD = new Date(prevEndD.getTime());
        prevStartD.setDate(prevStartD.getDate() - (diffDays - 1));
        const prevStartCE = fmtCE(prevStartD);
        const prevEndCE = fmtCE(prevEndD);

        allEvents.forEach(ev => {
          if (ev.ceDateStr >= bounds.startStr && ev.ceDateStr <= bounds.endStr) {
            activeEventsInRange.push(ev);
            const bucket = slotMap.get(ev.ceDateStr);
            if (bucket) {
              if (ev.kind === 'expense') bucket.expense += ev.amount;
              else bucket.income += ev.amount;
              bucket.count += 1;
            }
          } else if (ev.ceDateStr >= prevStartCE && ev.ceDateStr <= prevEndCE) {
            if (ev.kind === 'expense') prevExpense += ev.amount;
            else prevIncome += ev.amount;
          }
        });
        slots.forEach(s => { s.net = s.income - s.expense; });
        titleText = `แนวโน้มรายรับ - รายจ่าย ${bounds.displayText}`;
        dateRangeText = `${bounds.badgeText.replace('ช่วงข้อมูล: ', '')} (${slots.length} วัน)`;
      }
    }
  } else if (periodKey === 'today') {
    mode = 'hourly';
    const todayEvents = allEvents.filter(ev => ev.dateStr === todayStr);
    activeEventsInRange = todayEvents;
    const seenHours = todayEvents.map(ev => ev.hour).filter(h => typeof h === 'number' && h >= 0 && h <= 23);
    hourBounds = getShopHoursBounds(db, currentBranchFilter, seenHours);

    const slotMap = new Map();
    for (let h = hourBounds.openHour; h <= hourBounds.closeHour; h++) {
      const hh = String(h).padStart(2, '0') + ':00';
      const slotObj = {
        key: String(h),
        label: hh,
        shortLabel: hh,
        fullLabel: `${hh} – ${String(h).padStart(2, '0')}:59 น.`,
        income: 0,
        expense: 0,
        net: 0,
        count: 0
      };
      slots.push(slotObj);
      slotMap.set(h, slotObj);
    }

    todayEvents.forEach(ev => {
      let h = typeof ev.hour === 'number' ? ev.hour : hourBounds.openHour;
      if (h < hourBounds.openHour) h = hourBounds.openHour;
      if (h > hourBounds.closeHour) h = hourBounds.closeHour;
      const bucket = slotMap.get(h);
      if (!bucket) return;
      if (ev.kind === 'expense') bucket.expense += ev.amount;
      else bucket.income += ev.amount;
      bucket.count += 1;
    });
    slots.forEach(s => { s.net = s.income - s.expense; });

    const yesterdayStr = addDays(todayStr, -1);
    allEvents.filter(ev => ev.dateStr === yesterdayStr).forEach(ev => {
      if (ev.kind === 'expense') prevExpense += ev.amount;
      else prevIncome += ev.amount;
    });
    const openTxt = `${String(hourBounds.openHour).padStart(2, '0')}:00`;
    const closeTxt = `${String(hourBounds.closeHour).padStart(2, '0')}:00`;
    titleText = 'แนวโน้มรายรับ - รายจ่าย รายชั่วโมง (เปิด–ปิดร้าน)';
    dateRangeText = `วันนี้ (${openTxt}–${closeTxt})`;
  } else {
    const nDays = parseInt(periodKey, 10) || 7;
    const endDateStr = todayStr;
    const startDateStr = addDays(todayStr, -(nDays - 1));
    const prevEnd = addDays(startDateStr, -1);
    const prevStart = addDays(prevEnd, -(nDays - 1));

    const slotMap = new Map();
    const endDateObj = parseDateStr(todayStr) || new Date();
    for (let i = nDays - 1; i >= 0; i--) {
      const d = new Date(endDateObj);
      d.setDate(d.getDate() - i);
      const dStr = formatDateStr(d);
      const ddmm = `${String(d.getDate()).padStart(2, '0')}/${String(d.getMonth() + 1).padStart(2, '0')}`;
      const slotObj = {
        key: dStr,
        label: ddmm,
        shortLabel: ddmm,
        fullLabel: `วันที่ ${d.getDate()}/${d.getMonth() + 1}/${d.getFullYear() + 543}`,
        income: 0,
        expense: 0,
        net: 0,
        count: 0
      };
      slots.push(slotObj);
      slotMap.set(dStr, slotObj);
    }

    allEvents.forEach(ev => {
      if (ev.dateStr >= startDateStr && ev.dateStr <= endDateStr) {
        activeEventsInRange.push(ev);
        const bucket = slotMap.get(ev.dateStr);
        if (bucket) {
          if (ev.kind === 'expense') bucket.expense += ev.amount;
          else bucket.income += ev.amount;
          bucket.count += 1;
        }
      } else if (ev.dateStr >= prevStart && ev.dateStr <= prevEnd) {
        if (ev.kind === 'expense') prevExpense += ev.amount;
        else prevIncome += ev.amount;
      }
    });
    slots.forEach(s => { s.net = s.income - s.expense; });
    titleText = `แนวโน้มรายรับ - รายจ่าย ย้อนหลัง ${slots.length} วัน`;
    dateRangeText = `ย้อนหลัง ${slots.length} วัน (${slots[0]?.shortLabel || ''} - ${slots[slots.length - 1]?.shortLabel || ''})`;
  }

  const totalIncome = slots.reduce((s, x) => s + x.income, 0);
  const totalExpense = slots.reduce((s, x) => s + x.expense, 0);
  const totalNet = totalIncome - totalExpense;
  const denom = slots.length || 1;
  const avgIncome = Math.round(totalIncome / denom);
  const avgExpense = Math.round(totalExpense / denom);
  const avgNet = Math.round(totalNet / denom);

  // Top categories for Icon 2 Category Drawer
  const incCatMap = new Map();
  const expCatMap = new Map();
  activeEventsInRange.forEach(ev => {
    const m = ev.kind === 'expense' ? expCatMap : incCatMap;
    m.set(ev.category, (m.get(ev.category) || 0) + ev.amount);
  });
  const topIncomeCats = Array.from(incCatMap.entries()).sort((a, b) => b[1] - a[1]).slice(0, 4);
  const topExpenseCats = Array.from(expCatMap.entries()).sort((a, b) => b[1] - a[1]).slice(0, 4);

  const openTxt = `${String(hourBounds.openHour).padStart(2, '0')}:00`;
  const closeTxt = `${String(hourBounds.closeHour).padStart(2, '0')}:00`;

  return {
    periodKey,
    mode,
    slots,
    totalIncome,
    totalExpense,
    totalNet,
    avgIncome,
    avgExpense,
    avgNet,
    prevIncome,
    prevExpense,
    topIncomeCats,
    topExpenseCats,
    titleText,
    hourRangeText: `${openTxt}–${closeTxt} น.`,
    dateRangeText,
    txCount: activeEventsInRange.length
  };
}

function renderRevenueExpenseAnalytics() {
  const db = getDB();
  const series = computeAnalyticsSeries(db);
  _revLastSeries = series;

  // Update toolbar scope badge
  const scopeEl = document.getElementById('rev-scope-badge');
  if (scopeEl) {
    const unit = series.mode === 'hourly' ? 'ชม.' : (series.mode === 'monthly' ? 'เดือน' : 'วัน');
    const branchTxt = currentBranchFilter
      ? (((db.branches || []).find(b => b.id === currentBranchFilter) || {}).name || currentBranchFilter)
      : 'ทุกสาขา';
    scopeEl.innerHTML = `<i class="bi ${series.mode === 'hourly' ? 'bi-clock' : 'bi-calendar-range'}"></i> ${branchTxt} · ${series.mode === 'hourly' ? `${series.dateRangeText}` : `เฉลี่ยรับ ${formatMoney(series.avgIncome)}/${unit}`} (${series.txCount} รายการ)`;
  }

  renderBarAnalyticsCard(series);
  renderSplineAnalyticsCard(series);
}

function pctChangeText(curr, prev, compareLabel) {
  if (!prev && !curr) return `เท่าเดิม (${compareLabel})`;
  if (!prev && curr > 0) return `↑ ใหม่ (${compareLabel})`;
  const pct = ((curr - prev) / prev) * 100;
  const up = pct >= 0;
  const arrow = up ? '↑' : '↓';
  return `<span style="color:${up ? '#10b981' : '#f43f5e'};font-weight:700">${arrow} ${Math.abs(pct).toFixed(0)}%</span> ${compareLabel}`;
}

function pickBarMetricVal(slot, mode) {
  if (mode === 'expense') return slot.expense;
  if (mode === 'net') return Math.max(0, slot.net);
  if (mode === 'combined') return Math.max(slot.income, slot.expense);
  return slot.income;
}

function updateBarFloatingTooltip(series, activeIdx) {
  const slots = series.slots || [];
  if (!slots.length) return;
  const idx = Math.max(0, Math.min(slots.length - 1, activeIdx));
  const s = slots[idx];

  document.getElementById('rev-tip-slot').textContent = s.fullLabel;
  document.getElementById('rev-tip-count').textContent = `${s.count} รายการ`;
  document.getElementById('rev-tip-inc').textContent = formatMoney(s.income);
  document.getElementById('rev-tip-exp').textContent = formatMoney(s.expense);
  document.getElementById('rev-tip-net').textContent = `${s.net < 0 ? '-' : ''}${formatMoney(Math.abs(s.net))}`;
  document.getElementById('rev-tip-net').style.color = s.net < 0 ? '#e11d48' : '';

  // Position floating card cleanly over/near the selected bar, clamped inside plot
  const tipEl = document.getElementById('rev-bar-float-tip');
  if (tipEl) {
    const pctX = slots.length > 1 ? (idx / (slots.length - 1)) * 100 : 50;
    const clampedX = Math.max(24, Math.min(76, pctX));
    tipEl.style.left = `${clampedX}%`;
  }
}

function renderBarAnalyticsCard(series) {
  const slots = series.slots;
  const unit = series.mode === 'hourly' ? 'ชม.' : (series.mode === 'monthly' ? 'เดือน' : 'วัน');
  const compareLabel = series.mode === 'hourly' ? 'เทียบวันก่อน' : (series.mode === 'monthly' ? 'เทียบช่วงก่อน' : `เทียบ ${slots.length} วันก่อน`);

  document.getElementById('rev-bar-exp-lbl').textContent = 'รายจ่ายรวม';
  document.getElementById('rev-bar-inc-lbl').textContent = 'รายรับรวม';
  document.getElementById('rev-bar-exp-val').textContent = formatMoney(series.totalExpense);
  document.getElementById('rev-bar-inc-val').textContent = formatMoney(series.totalIncome);

  const expDeltaEl = document.getElementById('rev-bar-exp-delta');
  const incDeltaEl = document.getElementById('rev-bar-inc-delta');
  if (revShowAvgCompare) {
    expDeltaEl.innerHTML = `${pctChangeText(series.totalExpense, series.prevExpense, compareLabel)} · เฉลี่ย ${formatMoney(series.avgExpense)}/${unit}`;
    incDeltaEl.innerHTML = `${pctChangeText(series.totalIncome, series.prevIncome, compareLabel)} · เฉลี่ย ${formatMoney(series.avgIncome)}/${unit}`;
  } else {
    expDeltaEl.textContent = `เฉลี่ย ${formatMoney(series.avgExpense)}/${unit}`;
    incDeltaEl.textContent = `เฉลี่ย ${formatMoney(series.avgIncome)}/${unit}`;
  }

  const vals = slots.map(s => pickBarMetricVal(s, revBarMetricMode));
  const maxVal = Math.max(...vals, 100);

  // Clean 4-step Y axis labels matching Image 2 (top -> bottom)
  const yaxis = document.getElementById('rev-bar-yaxis');
  if (yaxis) {
    yaxis.innerHTML = [1, 0.66, 0.33, 0].map(f => `<span>${fmtCompactBaht(Math.round(maxVal * f))}</span>`).join('');
  }

  // Default active bar: if user didn't pick one, pick peak bar (or current hour if tied at 0 today)
  let activeIdx = revSelectedSlotIdx;
  if (activeIdx === null || activeIdx < 0 || activeIdx >= slots.length) {
    let bestIdx = 0;
    let bestVal = -1;
    vals.forEach((v, i) => {
      if (v > bestVal) { bestVal = v; bestIdx = i; }
    });
    if (bestVal <= 0 && series.mode === 'hourly') {
      const curH = String(new Date().getHours());
      const curSlotIdx = slots.findIndex(s => s.key === curH);
      if (curSlotIdx >= 0) bestIdx = curSlotIdx;
    }
    activeIdx = bestIdx;
  }

  const track = document.getElementById('rev-bars-track');
  const xlabels = document.getElementById('rev-bar-xlabels');
  const isExpMode = revBarMetricMode === 'expense';

  // Sparse label interval when displaying 20-31 bars so labels never crowd
  const n = slots.length;
  const labelStep = n <= 12 ? 1 : (n <= 20 ? 3 : 5);

  track.innerHTML = slots.map((s, i) => {
    const v = vals[i];
    const pctH = maxVal > 0 ? Math.max(v > 0 ? 10 : 6, Math.round((v / maxVal) * 100)) : 6;
    const activeCls = i === activeIdx ? ' is-active' : '';
    const modeCls = isExpMode ? ' is-expense-mode' : '';
    return `
      <div class="rev-bar-slot${activeCls}${modeCls}"
           onmouseenter="previewBarSlot(${i})"
           onclick="selectBarSlot(${i})"
           title="${escHtml(s.fullLabel)} · รับ ${formatMoney(s.income)} / จ่าย ${formatMoney(s.expense)}">
        <div class="rev-bar-pill" style="height:${pctH}%"></div>
      </div>`;
  }).join('');

  xlabels.innerHTML = slots.map((s, i) => {
    const showLbl = (i === 0 || i === n - 1 || i === activeIdx || i % labelStep === 0);
    return `<div class="rev-bar-xlabel${i === activeIdx ? ' is-active' : ''}">${showLbl ? escHtml(s.shortLabel) : ''}</div>`;
  }).join('');

  // Average horizontal dashed line overlay (Action Icon 3)
  const avgLine = document.getElementById('rev-bar-avg-line');
  const avgTag = document.getElementById('rev-bar-avg-tag');
  if (avgLine && avgTag) {
    if (revShowAvgCompare) {
      const avgVal = vals.reduce((a, b) => a + b, 0) / (vals.length || 1);
      const avgPct = Math.min(96, Math.max(6, Math.round((avgVal / maxVal) * 100)));
      avgLine.style.display = 'block';
      avgLine.style.bottom = `${26 + Math.round((avgPct / 100) * 172)}px`;
      avgTag.textContent = `เฉลี่ย ${formatMoney(Math.round(avgVal))}`;
    } else {
      avgLine.style.display = 'none';
    }
  }

  // Optional Category Breakdown Drawer (Action Icon 2)
  const catDrawer = document.getElementById('rev-cat-drawer');
  if (catDrawer) {
    catDrawer.classList.toggle('open', revShowCatDrawer);
    if (revShowCatDrawer) {
      const incHtml = series.topIncomeCats.length
        ? series.topIncomeCats.map(([c, v]) => `<div style="display:flex;justify-content:space-between;gap:8px"><span>${escHtml(c)}</span><b style="color:#0ea5e9">+${formatMoney(v)}</b></div>`).join('')
        : '<div style="color:#94a3b8">ไม่มีรายรับในช่วงนี้</div>';
      const expHtml = series.topExpenseCats.length
        ? series.topExpenseCats.map(([c, v]) => `<div style="display:flex;justify-content:space-between;gap:8px"><span>${escHtml(c)}</span><b style="color:#f43f5e">-${formatMoney(v)}</b></div>`).join('')
        : '<div style="color:#94a3b8">ไม่มีรายจ่ายในช่วงนี้</div>';
      catDrawer.innerHTML = `
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
          <div><div style="font-weight:800;color:#0f172a;margin-bottom:4px">หมวดรายรับสูงสุด</div>${incHtml}</div>
          <div><div style="font-weight:800;color:#0f172a;margin-bottom:4px">หมวดรายจ่ายสูงสุด</div>${expHtml}</div>
        </div>`;
    }
  }

  // Bottom icon states
  const modeNames = { income: 'ดูรายรับ', expense: 'ดูรายจ่าย', net: 'กำไรสุทธิ', combined: 'เทียบสูงสุด' };
  const actMetricLbl = document.getElementById('rev-act-metric-lbl');
  if (actMetricLbl) actMetricLbl.textContent = modeNames[revBarMetricMode] || 'ดูรายรับ';
  document.getElementById('rev-act-cats')?.classList.toggle('active', revShowCatDrawer);
  document.getElementById('rev-act-avg')?.classList.toggle('active', revShowAvgCompare);

  updateBarFloatingTooltip(series, activeIdx);
}

function previewBarSlot(idx) {
  if (!_revLastSeries) return;
  document.querySelectorAll('#rev-bars-track .rev-bar-slot').forEach((el, i) => el.classList.toggle('is-active', i === idx));
  document.querySelectorAll('#rev-bar-xlabels .rev-bar-xlabel').forEach((el, i) => el.classList.toggle('is-active', i === idx));
  updateBarFloatingTooltip(_revLastSeries, idx);
}

function selectBarSlot(idx) {
  revSelectedSlotIdx = (revSelectedSlotIdx === idx) ? null : idx;
  if (_revLastSeries) renderBarAnalyticsCard(_revLastSeries);
}

function cycleBarMetricMode() {
  const order = ['income', 'expense', 'net', 'combined'];
  const next = order[(order.indexOf(revBarMetricMode) + 1) % order.length];
  revBarMetricMode = next;
  revSelectedSlotIdx = null;
  if (_revLastSeries) renderBarAnalyticsCard(_revLastSeries);
}

function toggleBarCategoryDrawer() {
  revShowCatDrawer = !revShowCatDrawer;
  if (_revLastSeries) renderBarAnalyticsCard(_revLastSeries);
}

function toggleBarAverageLine() {
  revShowAvgCompare = !revShowAvgCompare;
  if (_revLastSeries) renderBarAnalyticsCard(_revLastSeries);
}

function renderSplineAnalyticsCard(series) {
  const unit = series.mode === 'hourly' ? 'ชม.' : (series.mode === 'monthly' ? 'เดือน' : 'วัน');
  const titleEl = document.getElementById('rev-spline-title');
  const subEl = document.getElementById('rev-spline-sub');
  if (titleEl) {
    titleEl.textContent = series.titleText || (series.mode === 'hourly'
      ? 'แนวโน้มรายรับ - รายจ่าย รายชั่วโมง (เปิด–ปิดร้าน)'
      : `แนวโน้มรายรับ - รายจ่าย ย้อนหลัง ${series.slots.length} ${unit}`);
  }
  if (subEl) {
    subEl.textContent = `${series.dateRangeText} · เฉลี่ยรายรับ ${formatMoney(series.avgIncome)}/${unit} · เฉลี่ยรายจ่าย ${formatMoney(series.avgExpense)}/${unit}`;
  }

  // Footer 3-column summary values
  document.getElementById('rev-ft-net').textContent = `${series.totalNet < 0 ? '-' : ''}${formatMoney(Math.abs(series.totalNet))}`;
  document.getElementById('rev-ft-net').style.color = series.totalNet < 0 ? '#e11d48' : '';
  document.getElementById('rev-ft-net-avg').textContent = `เฉลี่ย ${series.avgNet < 0 ? '-' : ''}${formatMoney(Math.abs(series.avgNet))}/${unit}`;
  document.getElementById('rev-ft-exp').textContent = formatMoney(series.totalExpense);
  document.getElementById('rev-ft-exp-avg').textContent = `เฉลี่ย ${formatMoney(series.avgExpense)}/${unit}`;
  document.getElementById('rev-ft-inc').textContent = formatMoney(series.totalIncome);
  document.getElementById('rev-ft-inc-avg').textContent = `เฉลี่ย ${formatMoney(series.avgIncome)}/${unit}`;

  document.getElementById('rev-leg-inc')?.classList.toggle('is-hidden', !_revSeriesVisibility[0]);
  document.getElementById('rev-leg-net')?.classList.toggle('is-hidden', !_revSeriesVisibility[1]);
  document.getElementById('rev-leg-exp')?.classList.toggle('is-hidden', !_revSeriesVisibility[2]);

  const canvas = document.getElementById('rev-spline-canvas');
  if (!canvas || typeof Chart === 'undefined') return;
  const ctx = canvas.getContext('2d');

  const labels = series.slots.map(s => s.shortLabel);
  const incData = series.slots.map(s => s.income);
  const netData = series.slots.map(s => s.net);
  const expData = series.slots.map(s => s.expense);

  const peakIdx = (arr) => {
    if (!arr.length) return 0;
    let bestI = 0;
    for (let i = 1; i < arr.length; i++) {
      if (arr[i] > arr[bestI]) bestI = i;
    }
    return bestI;
  };
  const peakInc = peakIdx(incData);
  const peakNet = peakIdx(netData);
  const peakExp = peakIdx(expData);

  const makeGrad = (rgbaTop, rgbaBot) => {
    const g = ctx.createLinearGradient(0, 0, 0, 260);
    g.addColorStop(0, rgbaTop);
    g.addColorStop(1, rgbaBot);
    return g;
  };

  const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
  const gridColor = isDark ? 'rgba(148,163,184,0.10)' : 'rgba(148,163,184,0.14)';
  const tickColor = isDark ? '#94a3b8' : '#94a3b8';

  if (_revSplineChartInstance) {
    _revSplineChartInstance.destroy();
    _revSplineChartInstance = null;
  }

  const hasNegative = Math.min(...netData) < 0;

  _revSplineChartInstance = new Chart(ctx, {
    type: 'line',
    data: {
      labels,
      datasets: [
        {
          label: 'รายรับรวม',
          data: incData,
          borderColor: '#22d3ee',
          backgroundColor: makeGrad('rgba(34, 211, 238, 0.24)', 'rgba(34, 211, 238, 0.0)'),
          borderWidth: 2.6,
          tension: 0.44,
          fill: true,
          pointRadius: (c) => (c.dataIndex === peakInc && incData[peakInc] > 0 ? 5 : 0),
          pointBackgroundColor: '#ffffff',
          pointBorderColor: '#22d3ee',
          pointBorderWidth: 2.8,
          pointHoverRadius: 6,
          hidden: !_revSeriesVisibility[0]
        },
        {
          label: 'กำไรสุทธิ',
          data: netData,
          borderColor: '#6366f1',
          backgroundColor: makeGrad('rgba(99, 102, 241, 0.22)', 'rgba(99, 102, 241, 0.0)'),
          borderWidth: 2.6,
          tension: 0.44,
          fill: true,
          pointRadius: (c) => (c.dataIndex === peakNet && netData[peakNet] !== 0 ? 5 : 0),
          pointBackgroundColor: '#ffffff',
          pointBorderColor: '#6366f1',
          pointBorderWidth: 2.8,
          pointHoverRadius: 6,
          hidden: !_revSeriesVisibility[1]
        },
        {
          label: 'รายจ่ายรวม',
          data: expData,
          borderColor: '#ec4899',
          backgroundColor: makeGrad('rgba(236, 72, 153, 0.22)', 'rgba(236, 72, 153, 0.0)'),
          borderWidth: 2.6,
          tension: 0.44,
          fill: true,
          pointRadius: (c) => (c.dataIndex === peakExp && expData[peakExp] > 0 ? 5 : 0),
          pointBackgroundColor: '#ffffff',
          pointBorderColor: '#ec4899',
          pointBorderWidth: 2.8,
          pointHoverRadius: 6,
          hidden: !_revSeriesVisibility[2]
        }
      ]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      layout: { padding: { top: 54, right: 12, left: 4, bottom: 2 } },
      interaction: { mode: 'index', intersect: false },
      plugins: {
        legend: { display: false },
        tooltip: {
          backgroundColor: isDark ? '#1e293b' : '#ffffff',
          titleColor: isDark ? '#f8fafc' : '#1e293b',
          bodyColor: isDark ? '#cbd5e1' : '#475569',
          borderColor: isDark ? '#334155' : '#e2e8f0',
          borderWidth: 1,
          padding: 12,
          cornerRadius: 12,
          callbacks: {
            title: (items) => {
              const i = items[0]?.dataIndex ?? 0;
              return series.slots[i]?.fullLabel || items[0]?.label || '';
            },
            label: (item) => ` ${item.dataset.label}: ${item.parsed.y < 0 ? '-' : ''}${formatMoney(Math.abs(item.parsed.y))}`
          }
        }
      },
      scales: {
        x: {
          grid: { display: false },
          border: { display: false },
          ticks: {
            color: tickColor,
            font: { size: 11, weight: '600', family: "'Noto Sans Thai', sans-serif" },
            maxRotation: 0,
            autoSkip: true,
            maxTicksLimit: series.mode === 'hourly' ? 12 : 10
          }
        },
        y: {
          beginAtZero: !hasNegative,
          grid: { color: gridColor, drawTicks: false },
          border: { display: false },
          ticks: {
            color: tickColor,
            font: { size: 11, weight: '600', family: "'Noto Sans Thai', sans-serif" },
            maxTicksLimit: 6,
            padding: 8,
            callback: (val) => fmtCompactBaht(val)
          }
        }
      },
      animation: {
        duration: 380,
        onComplete: () => positionSplineCallouts(_revSplineChartInstance, series, [peakInc, peakNet, peakExp])
      }
    }
  });

  // Fallback position after layout settle (fonts / resize)
  setTimeout(() => {
    if (_revSplineChartInstance) {
      positionSplineCallouts(_revSplineChartInstance, series, [peakInc, peakNet, peakExp]);
    }
  }, 60);
}

function positionSplineCallouts(chart, series, peakIndices) {
  const container = document.getElementById('rev-spline-callouts');
  if (!container || !chart || !chart.chartArea) return;

  const specs = [
    { dsIdx: 0, cls: 'cyan', icon: '↑', title: 'รายรับสูงสุด', val: series.slots[peakIndices[0]]?.income || 0 },
    { dsIdx: 1, cls: 'indigo', icon: '฿', title: 'กำไรสุทธิสูงสุด', val: series.slots[peakIndices[1]]?.net || 0 },
    { dsIdx: 2, cls: 'magenta', icon: '↓', title: 'รายจ่ายสูงสุด', val: series.slots[peakIndices[2]]?.expense || 0 }
  ];

  const placed = [];
  const w = chart.width || 600;
  let html = '';

  specs.forEach((sp) => {
    if (!chart.isDatasetVisible(sp.dsIdx)) return;
    const meta = chart.getDatasetMeta(sp.dsIdx);
    const pt = meta && meta.data && meta.data[peakIndices[sp.dsIdx]];
    if (!pt || !Number.isFinite(pt.x) || !Number.isFinite(pt.y)) return;

    // Avoid showing a 0 badge clutter unless all are 0 (in which case only show 1 center income badge)
    if (sp.val === 0 && series.totalIncome + series.totalExpense > 0) return;
    if (sp.val === 0 && sp.dsIdx !== 0) return;

    let px = Math.max(72, Math.min(w - 72, pt.x));
    let py = Math.max(46, pt.y);

    // Collision avoidance if multiple peaks fall close to the same spot
    placed.forEach(prev => {
      if (Math.abs(px - prev.x) < 120 && Math.abs(py - prev.y) < 38) {
        px = px < w / 2 ? Math.min(w - 72, px + 110) : Math.max(72, px - 110);
      }
    });
    placed.push({ x: px, y: py });

    const formattedVal = `${sp.val < 0 ? '-' : ''}${formatMoney(Math.abs(sp.val))}`;
    html += `
      <div class="rev-callout-pill ${sp.cls}" style="left:${px.toFixed(1)}px;top:${py.toFixed(1)}px">
        <div class="rev-callout-circle">${sp.icon}</div>
        <div>
          <div class="rev-callout-txt-top">${sp.title}</div>
          <div class="rev-callout-txt-val">${formattedVal}</div>
        </div>
      </div>`;
  });

  container.innerHTML = html;
}

function setRevAnalyticsPeriod(periodKey) {
  currentPeriod = normalizeDashPeriod(periodKey);
  _revUseTopOvRange = false;
  revSelectedSlotIdx = null;
  localStorage.setItem('overview_kit_period', currentPeriod);
  const sel = document.getElementById('filter-period');
  if (sel) sel.value = currentPeriod;
  syncRevPeriodButtonsUI();
  if (_revLastSeries || getDB()) renderRevenueExpenseAnalytics();
  ensureAnalyticsHistoryForPeriod(currentPeriod).then(() => renderRevenueExpenseAnalytics()).catch(() => {});
}

function setRevSourceFilter(src) {
  revSourceFilter = src || 'all';
  revSelectedSlotIdx = null;
  document.querySelectorAll('#rev-source-filters .rev-chip-btn').forEach(btn => {
    btn.classList.toggle('active', btn.dataset.src === revSourceFilter);
  });
  renderRevenueExpenseAnalytics();
}

let _revSearchTimer = null;
function onRevSearchInput(val) {
  revSearchQuery = val || '';
  const pill = document.getElementById('rev-search-pill');
  if (pill) pill.classList.toggle('has-text', revSearchQuery.trim().length > 0);
  clearTimeout(_revSearchTimer);
  _revSearchTimer = setTimeout(() => {
    revSelectedSlotIdx = null;
    renderRevenueExpenseAnalytics();
  }, 120);
}

function clearRevSearch() {
  const inp = document.getElementById('rev-search-input');
  if (inp) inp.value = '';
  onRevSearchInput('');
}

function resetRevAnalyticsFilters() {
  if (typeof resetOvAllFilters === 'function') {
    resetOvAllFilters();
    return;
  }
  revSourceFilter = 'all';
  revSearchQuery = '';
  revSelectedSlotIdx = null;
  revBarMetricMode = 'income';
  _revSeriesVisibility = [true, true, true];
  _revUseTopOvRange = true;
  const inp = document.getElementById('rev-search-input');
  if (inp) inp.value = '';
  document.getElementById('rev-search-pill')?.classList.remove('has-text');
  document.querySelectorAll('#rev-source-filters .rev-chip-btn').forEach(btn => {
    btn.classList.toggle('active', btn.dataset.src === 'all');
  });
  syncRevPeriodButtonsUI();
  renderRevenueExpenseAnalytics();
}

function toggleSplineSeries(dsIdx) {
  _revSeriesVisibility[dsIdx] = !_revSeriesVisibility[dsIdx];
  // Prevent hiding all 3 curves simultaneously
  if (!_revSeriesVisibility.some(Boolean)) {
    _revSeriesVisibility[dsIdx] = true;
  }
  if (_revLastSeries) renderSplineAnalyticsCard(_revLastSeries);
}

function exportAnalyticsCSV() {
  const series = _revLastSeries || computeAnalyticsSeries(getDB());
  if (!series || !series.slots.length) return;
  const rows = [
    ['ช่วงเวลา', 'รายรับ (บาท)', 'รายจ่าย (บาท)', 'กำไรสุทธิ (บาท)', 'จำนวนรายการ']
  ];
  series.slots.forEach(s => {
    rows.push([`"${s.fullLabel}"`, s.income, s.expense, s.net, s.count]);
  });
  rows.push(['รวมทั้งหมด', series.totalIncome, series.totalExpense, series.totalNet, series.txCount]);
  const csv = '\uFEFF' + rows.map(r => r.join(',')).join('\n');
  const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
  const url = URL.createObjectURL(blob);
  const a = document.createElement('a');
  a.href = url;
  a.download = `revenue-expense-${series.periodKey}-${today()}.csv`;
  document.body.appendChild(a);
  a.click();
  a.remove();
  URL.revokeObjectURL(url);
  showToast('ส่งออกรายงาน CSV แล้ว ✓', 'success');
}

// Re-position callouts cleanly on window resize
window.addEventListener('resize', () => {
  if (_revSplineChartInstance && _revLastSeries) {
    renderSplineAnalyticsCard(_revLastSeries);
  }
});

let _pastelLineChartInstance = null;
let _pastelDonutChartInstance = null;
let _overviewDaysRange = 30;

// ── 📅 Overview Date Filter State (Monthly / Yearly / All / Day & Date-Range) ──
const OV_TH_MONTHS_FULL = ['มกราคม','กุมภาพันธ์','มีนาคม','เมษายน','พฤษภาคม','มิถุนายน','กรกฎาคม','สิงหาคม','กันยายน','ตุลาคม','พฤศจิกายน','ธันวาคม'];
const OV_TH_MONTHS_SHORT = ['ม.ค.','ก.พ.','มี.ค.','เม.ย.','พ.ค.','มิ.ย.','ก.ค.','ส.ค.','ก.ย.','ต.ค.','พ.ย.','ธ.ค.'];
const OV_EN_MONTHS_FULL = ['January','February','March','April','May','June','July','August','September','October','November','December'];
const _ovTodayObj = new Date();
function _ovFmtYmd(d) {
  const y = d.getFullYear();
  const m = String(d.getMonth() + 1).padStart(2, '0');
  const day = String(d.getDate()).padStart(2, '0');
  return `${y}-${m}-${day}`;
}
function _ovToCEStr(raw) {
  if (!raw) return '';
  const dash = typeof toDashDateStr === 'function' ? toDashDateStr(raw) : String(raw).trim().split('T')[0].split(' ')[0];
  if (!dash) return '';
  const m = dash.match(/^(\d{4})-(\d{1,2})-(\d{1,2})/);
  if (!m) return '';
  let y = parseInt(m[1], 10);
  if (y >= 2400) y -= 543;
  return `${y}-${m[2].padStart(2, '0')}-${m[3].padStart(2, '0')}`;
}
function _ovCeToBeStr(ceYmd) {
  if (!ceYmd) return '';
  const m = String(ceYmd).trim().match(/^(\d{4})-(\d{1,2})-(\d{1,2})/);
  if (!m) return ceYmd;
  let y = parseInt(m[1], 10);
  if (y < 2400) y += 543;
  return `${y}-${m[2].padStart(2, '0')}-${m[3].padStart(2, '0')}`;
}
function _ovParseCE(ceYmd) {
  const m = String(ceYmd || '').match(/^(\d{4})-(\d{1,2})-(\d{1,2})/);
  if (!m) return new Date();
  let y = parseInt(m[1], 10);
  if (y >= 2400) y -= 543;
  return new Date(y, parseInt(m[2], 10) - 1, parseInt(m[3], 10));
}
function _ovFmtThShortDate(ymd) {
  if (!ymd) return '-';
  const parts = ymd.split('-');
  if (parts.length !== 3) return ymd;
  const yBE = parseInt(parts[0], 10) + 543;
  const mIdx = parseInt(parts[1], 10) - 1;
  const d = parseInt(parts[2], 10);
  return `${d} ${OV_TH_MONTHS_SHORT[mIdx] || ''} ${yBE}`;
}
const _ovTodayStr = _ovFmtYmd(_ovTodayObj);
const _ovFilterState = {
  mode: 'month', // 'month' | 'year' | 'all' | 'day'
  yearCE: _ovTodayObj.getFullYear(),
  month: _ovTodayObj.getMonth(),
  pickerYearCE: _ovTodayObj.getFullYear(),
  calSubMode: 'single', // 'single' | 'range'
  calViewYear: _ovTodayObj.getFullYear(),
  calViewMonth: _ovTodayObj.getMonth(),
  dayDate: _ovTodayStr,
  rangeStart: _ovTodayStr,
  rangeEnd: _ovTodayStr,
  rangePendingStart: null
};

function getOvDateBounds() {
  const st = _ovFilterState;
  const now = new Date();
  const curY = now.getFullYear();
  const curM = now.getMonth();
  const curTodayStr = _ovFmtYmd(now);

  if (st.mode === 'month') {
    const lastD = new Date(st.yearCE, st.month + 1, 0).getDate();
    const mm = String(st.month + 1).padStart(2, '0');
    const yBE = st.yearCE + 543;
    const startStr = `${st.yearCE}-${mm}-01`;
    const isCurrentMonth = (st.yearCE === curY && st.month === curM);
    const effLastDay = isCurrentMonth ? Math.min(lastD, now.getDate()) : lastD;
    const endStr = `${st.yearCE}-${mm}-${String(effLastDay).padStart(2, '0')}`;
    const badgeText = isCurrentMonth
      ? `ช่วงข้อมูล: 1–${effLastDay} ${OV_TH_MONTHS_SHORT[st.month]} ${yBE}`
      : `ช่วงข้อมูล: ${OV_TH_MONTHS_SHORT[st.month]} ${yBE}`;
    return {
      mode: 'month',
      startStr,
      endStr,
      dayCount: effLastDay,
      isCurrentMonth,
      displayText: isCurrentMonth
        ? `${OV_TH_MONTHS_FULL[st.month]} ${yBE} (1–${effLastDay})`
        : `${OV_TH_MONTHS_FULL[st.month]} ${yBE}`,
      badgeText,
      titleText: isCurrentMonth
        ? `Dashboard • สถิติเดือน ${OV_TH_MONTHS_FULL[st.month]} ${yBE} (วันที่ 1–${effLastDay})`
        : `Dashboard • สถิติเดือน ${OV_TH_MONTHS_FULL[st.month]} ${yBE}`,
      subText: isCurrentMonth
        ? `Month-to-Date (${startStr} ถึง ${endStr} • ${effLastDay} วันตามจริง)`
        : `Overview of ${OV_EN_MONTHS_FULL[st.month]} ${st.yearCE} (วันที่ 1–${lastD} ประจำเดือน)`
    };
  }
  if (st.mode === 'year') {
    const yBE = st.yearCE + 543;
    const isCurYear = (st.yearCE === curY);
    const endStr = isCurYear ? curTodayStr : `${st.yearCE}-12-31`;
    return {
      mode: 'year',
      startStr: `${st.yearCE}-01-01`,
      endStr,
      displayText: `ปี ${yBE}`,
      badgeText: isCurYear ? `ช่วงข้อมูล: ปี ${yBE} (ถึง ${_ovFmtThShortDate(curTodayStr)})` : `ช่วงข้อมูล: ปี ${yBE}`,
      titleText: `Dashboard • สถิติประจำปี ${yBE}`,
      subText: isCurYear ? `Year-to-Date (${st.yearCE}-01-01 ถึง ${endStr})` : `Overview of Year ${st.yearCE} (ข้อมูลสรุปรายปี)`
    };
  }
  if (st.mode === 'day') {
    if (st.calSubMode === 'range') {
      const rawS = st.rangeStart || curTodayStr;
      const rawE = st.rangeEnd || rawS;
      const s = rawS <= rawE ? rawS : rawE;
      const e = rawS <= rawE ? rawE : rawS;
      const lbl = (s === e) ? _ovFmtThShortDate(s) : `${_ovFmtThShortDate(s)} - ${_ovFmtThShortDate(e)}`;
      return {
        mode: 'day',
        startStr: s,
        endStr: e,
        displayText: lbl,
        badgeText: `ช่วงวันที่: ${lbl}`,
        titleText: `Dashboard • ช่วงวันที่ ${lbl}`,
        subText: `Custom Date Range (${s} ถึง ${e})`
      };
    }
    const dStr = st.dayDate || curTodayStr;
    const lbl = _ovFmtThShortDate(dStr);
    return {
      mode: 'day',
      startStr: dStr,
      endStr: dStr,
      displayText: lbl,
      badgeText: `รายวัน: ${lbl}`,
      titleText: `Dashboard • สถิติวันที่ ${lbl}`,
      subText: `Daily Overview (${dStr})`
    };
  }
  return {
    mode: 'all',
    startStr: '1970-01-01',
    endStr: '2099-12-31',
    displayText: 'ข้อมูลทั้งหมด',
    badgeText: 'ช่วงข้อมูล: ทั้งหมด',
    titleText: 'Dashboard • สถิติทั้งหมด',
    subText: 'All-Time Overview (ข้อมูลสรุปทั้งหมด)'
  };
}

function _syncOvTimePillsToState() {
  const pills = document.querySelectorAll('.ov-time-pill');
  if (!pills.length) return;
  const st = _ovFilterState;
  let targetDays = -1;
  if (st.mode === 'day' && st.calSubMode === 'single') targetDays = 1;
  else if (st.mode === 'day' && st.calSubMode === 'range') targetDays = 7;
  else if (st.mode === 'month') targetDays = 30;
  else if (st.mode === 'year') targetDays = 365;
  pills.forEach(p => {
    const attr = p.getAttribute('onclick') || '';
    const match = attr.match(/setOverviewRange\((\d+)/);
    const val = match ? parseInt(match[1], 10) : -99;
    p.classList.toggle('active', val === targetDays);
  });
}

function _applyOvFilterChange() {
  _revUseTopOvRange = true;
  revSelectedSlotIdx = null;
  _syncOvTimePillsToState();
  syncRevPeriodButtonsUI();
  renderOvFilterUI();
  renderPastel30DayOverview();
  if (typeof renderRevenueExpenseAnalytics === 'function') renderRevenueExpenseAnalytics();
  const b = getOvDateBounds();
  if (typeof ensureOverviewAccountingForBounds === 'function') {
    ensureOverviewAccountingForBounds(b).then(changed => {
      if (changed) {
        renderPastel30DayOverview();
        if (typeof renderRevenueExpenseAnalytics === 'function') renderRevenueExpenseAnalytics();
      }
    }).catch(() => {});
  }
}

function setOvDateMode(mode) {
  _ovFilterState.mode = mode;
  if (mode === 'month') _overviewDaysRange = 30;
  else if (mode === 'year') _overviewDaysRange = 365;
  else if (mode === 'day') _overviewDaysRange = 1;
  else _overviewDaysRange = 3650;
  _applyOvFilterChange();
  if (mode === 'day') {
    const dd = document.getElementById('ov-picker-dropdown');
    if (dd && !dd.classList.contains('open')) dd.classList.add('open');
  }
}

function stepOvDate(dir) {
  const st = _ovFilterState;
  if (st.mode === 'month') {
    st.month += dir;
    if (st.month < 0) { st.month = 11; st.yearCE--; }
    else if (st.month > 11) { st.month = 0; st.yearCE++; }
    st.pickerYearCE = st.yearCE;
  } else if (st.mode === 'year') {
    st.yearCE += dir;
    st.pickerYearCE = st.yearCE;
  } else if (st.mode === 'day') {
    if (st.calSubMode === 'range') {
      const d1 = _ovParseCE(st.rangeStart || _ovTodayStr);
      const d2 = _ovParseCE(st.rangeEnd || _ovTodayStr);
      const span = Math.max(1, Math.round((d2 - d1) / 86400000) + 1);
      d1.setDate(d1.getDate() + dir * span);
      d2.setDate(d2.getDate() + dir * span);
      st.rangeStart = _ovFmtYmd(d1);
      st.rangeEnd = _ovFmtYmd(d2);
      st.calViewYear = d1.getFullYear();
      st.calViewMonth = d1.getMonth();
    } else {
      const d = _ovParseCE(st.dayDate || _ovTodayStr);
      d.setDate(d.getDate() + dir);
      st.dayDate = _ovFmtYmd(d);
      st.calViewYear = d.getFullYear();
      st.calViewMonth = d.getMonth();
    }
  }
  _applyOvFilterChange();
}

function toggleOvDateDropdown(e) {
  if (e) e.stopPropagation();
  const dd = document.getElementById('ov-picker-dropdown');
  if (!dd) return;
  if (_ovFilterState.mode === 'all') {
    setOvDateMode('month');
    dd.classList.add('open');
    return;
  }
  dd.classList.toggle('open');
  renderOvFilterUI();
}

function stepOvDropdownYear(dir, e) {
  if (e) e.stopPropagation();
  _ovFilterState.pickerYearCE += dir;
  renderOvMonthGrid();
}

function selectOvMonth(mIdx) {
  _ovFilterState.yearCE = _ovFilterState.pickerYearCE;
  _ovFilterState.month = mIdx;
  _ovFilterState.mode = 'month';
  const dd = document.getElementById('ov-picker-dropdown');
  if (dd) dd.classList.remove('open');
  _applyOvFilterChange();
}

function setOvCalSubMode(sub, e) {
  if (e) e.stopPropagation();
  _ovFilterState.calSubMode = sub;
  _ovFilterState.rangePendingStart = null;
  if (sub === 'range' && (!_ovFilterState.rangeStart || !_ovFilterState.rangeEnd)) {
    _ovFilterState.rangeStart = _ovFilterState.dayDate || _ovTodayStr;
    _ovFilterState.rangeEnd = _ovFilterState.rangeStart;
  }
  _applyOvFilterChange();
}

function stepOvCalMonth(dir, e) {
  if (e) e.stopPropagation();
  _ovFilterState.calViewMonth += dir;
  if (_ovFilterState.calViewMonth < 0) { _ovFilterState.calViewMonth = 11; _ovFilterState.calViewYear--; }
  else if (_ovFilterState.calViewMonth > 11) { _ovFilterState.calViewMonth = 0; _ovFilterState.calViewYear++; }
  renderOvCalendarGrid();
}

function selectOvCalDate(ymd, e) {
  if (e) e.stopPropagation();
  const st = _ovFilterState;
  st.mode = 'day';
  if (st.calSubMode === 'single') {
    st.dayDate = ymd;
    const dd = document.getElementById('ov-picker-dropdown');
    if (dd) dd.classList.remove('open');
  } else {
    if (!st.rangePendingStart) {
      st.rangePendingStart = ymd;
      st.rangeStart = ymd;
      st.rangeEnd = ymd;
    } else {
      if (ymd < st.rangePendingStart) {
        st.rangeStart = ymd;
        st.rangeEnd = st.rangePendingStart;
      } else {
        st.rangeStart = st.rangePendingStart;
        st.rangeEnd = ymd;
      }
      st.rangePendingStart = null;
      const dd = document.getElementById('ov-picker-dropdown');
      if (dd) dd.classList.remove('open');
    }
  }
  _applyOvFilterChange();
}

function clearOvCalSelection(e) {
  if (e) e.stopPropagation();
  const now = new Date();
  const tStr = _ovFmtYmd(now);
  _ovFilterState.rangePendingStart = null;
  _ovFilterState.dayDate = tStr;
  _ovFilterState.rangeStart = tStr;
  _ovFilterState.rangeEnd = tStr;
  setOvDateMode('month');
  const dd = document.getElementById('ov-picker-dropdown');
  if (dd) dd.classList.remove('open');
}

function selectOvCalToday(e) {
  if (e) e.stopPropagation();
  const now = new Date();
  const tStr = _ovFmtYmd(now);
  _ovFilterState.calViewYear = now.getFullYear();
  _ovFilterState.calViewMonth = now.getMonth();
  _ovFilterState.dayDate = tStr;
  _ovFilterState.rangeStart = tStr;
  _ovFilterState.rangeEnd = tStr;
  _ovFilterState.rangePendingStart = null;
  _ovFilterState.mode = 'day';
  const dd = document.getElementById('ov-picker-dropdown');
  if (dd) dd.classList.remove('open');
  _applyOvFilterChange();
}

function jumpOvToCurrent() {
  const now = new Date();
  const tStr = _ovFmtYmd(now);
  _ovFilterState.yearCE = now.getFullYear();
  _ovFilterState.month = now.getMonth();
  _ovFilterState.pickerYearCE = now.getFullYear();
  _ovFilterState.calViewYear = now.getFullYear();
  _ovFilterState.calViewMonth = now.getMonth();
  _ovFilterState.dayDate = tStr;
  _ovFilterState.rangeStart = tStr;
  _ovFilterState.rangeEnd = tStr;
  _ovFilterState.rangePendingStart = null;
  if (_ovFilterState.mode === 'all') _ovFilterState.mode = 'month';
  const dd = document.getElementById('ov-picker-dropdown');
  if (dd) dd.classList.remove('open');
  _applyOvFilterChange();
}

function resetOvAllFilters() {
  const now = new Date();
  const tStr = _ovFmtYmd(now);
  _ovFilterState.mode = 'month';
  _ovFilterState.yearCE = now.getFullYear();
  _ovFilterState.month = now.getMonth();
  _ovFilterState.pickerYearCE = now.getFullYear();
  _ovFilterState.calSubMode = 'single';
  _ovFilterState.calViewYear = now.getFullYear();
  _ovFilterState.calViewMonth = now.getMonth();
  _ovFilterState.dayDate = tStr;
  _ovFilterState.rangeStart = tStr;
  _ovFilterState.rangeEnd = tStr;
  _ovFilterState.rangePendingStart = null;
  _overviewDaysRange = 30;

  // Reset Analytics Image 3 controls too
  revSourceFilter = 'all';
  revSearchQuery = '';
  revBarMetricMode = 'income';
  _revSeriesVisibility = [true, true, true];
  const inp = document.getElementById('rev-search-input');
  if (inp) inp.value = '';
  document.getElementById('rev-search-pill')?.classList.remove('has-text');
  document.querySelectorAll('#rev-source-filters .rev-chip-btn').forEach(btn => {
    btn.classList.toggle('active', btn.dataset.src === 'all');
  });

  const dd = document.getElementById('ov-picker-dropdown');
  if (dd) dd.classList.remove('open');
  _applyOvFilterChange();
}

function renderOvMonthGrid() {
  const yrTxt = document.getElementById('ov-dropdown-year-text');
  const grid = document.getElementById('ov-month-grid');
  if (!grid) return;
  if (yrTxt) yrTxt.textContent = String(_ovFilterState.pickerYearCE + 543);
  grid.innerHTML = OV_TH_MONTHS_SHORT.map((m, idx) => {
    const isActive = _ovFilterState.pickerYearCE === _ovFilterState.yearCE && idx === _ovFilterState.month;
    return `<button type="button" class="ov-month-tile ${isActive ? 'active' : ''}" onclick="selectOvMonth(${idx})">${m}</button>`;
  }).join('');
}

function renderOvCalendarGrid() {
  const st = _ovFilterState;
  const lbl = document.getElementById('ov-cal-month-label');
  const grid = document.getElementById('ov-cal-days-grid');
  const tabSingle = document.getElementById('ov-cal-tab-single');
  const tabRange = document.getElementById('ov-cal-tab-range');
  if (tabSingle) tabSingle.classList.toggle('active', st.calSubMode === 'single');
  if (tabRange) tabRange.classList.toggle('active', st.calSubMode === 'range');
  if (!grid) return;
  if (lbl) lbl.textContent = `${OV_EN_MONTHS_FULL[st.calViewMonth]} ${st.calViewYear} (${OV_TH_MONTHS_FULL[st.calViewMonth]} ${st.calViewYear + 543})`;
  const firstDow = new Date(st.calViewYear, st.calViewMonth, 1).getDay();
  const totalDays = new Date(st.calViewYear, st.calViewMonth + 1, 0).getDate();
  let html = '';
  for (let i = 0; i < firstDow; i++) html += `<span class="ov-cal-day empty"></span>`;
  for (let d = 1; d <= totalDays; d++) {
    const mm = String(st.calViewMonth + 1).padStart(2, '0');
    const dd = String(d).padStart(2, '0');
    const ymd = `${st.calViewYear}-${mm}-${dd}`;
    let cls = 'ov-cal-day';
    if (st.calSubMode === 'single') {
      if (ymd === st.dayDate) cls += ' selected';
    } else {
      const s = st.rangePendingStart || st.rangeStart;
      const e = st.rangePendingStart ? st.rangePendingStart : st.rangeEnd;
      if (ymd === s || ymd === e) cls += ' selected';
      else if (s && e && ymd > s && ymd < e) cls += ' in-range';
    }
    html += `<button type="button" class="${cls}" onclick="selectOvCalDate('${ymd}', event)">${d}</button>`;
  }
  grid.innerHTML = html;
}

function renderOvFilterUI() {
  const st = _ovFilterState;
  const bounds = getOvDateBounds();
  ['month', 'year', 'all', 'day'].forEach(m => {
    const b = document.getElementById('ov-btn-mode-' + m);
    if (b) b.classList.toggle('active', st.mode === m);
  });
  const txtEl = document.getElementById('ov-date-text');
  const badgeEl = document.getElementById('ov-badge-text');
  if (txtEl) txtEl.textContent = bounds.displayText;
  if (badgeEl) badgeEl.textContent = bounds.badgeText;

  const prevBtn = document.getElementById('ov-btn-step-prev');
  const nextBtn = document.getElementById('ov-btn-step-next');
  if (prevBtn) prevBtn.disabled = (st.mode === 'all');
  if (nextBtn) nextBtn.disabled = (st.mode === 'all');

  const monthView = document.getElementById('ov-month-picker-view');
  const dayView = document.getElementById('ov-day-picker-view');
  if (monthView) monthView.style.display = (st.mode === 'day') ? 'none' : 'block';
  if (dayView) dayView.style.display = (st.mode === 'day') ? 'block' : 'none';
  if (st.mode === 'day') renderOvCalendarGrid();
  else renderOvMonthGrid();
}

document.addEventListener('click', (e) => {
  const wrap = document.getElementById('ov-stepper-wrap');
  const dd = document.getElementById('ov-picker-dropdown');
  if (dd && dd.classList.contains('open') && wrap && !wrap.contains(e.target)) {
    dd.classList.remove('open');
  }
});

function setOverviewRange(days, el) {
  _overviewDaysRange = days;
  if (el) {
    document.querySelectorAll('.ov-time-pill').forEach(p => p.classList.remove('active'));
    el.classList.add('active');
  }
  const now = new Date();
  const tStr = _ovFmtYmd(now);
  if (days === 1) {
    _ovFilterState.mode = 'day';
    _ovFilterState.calSubMode = 'single';
    _ovFilterState.dayDate = tStr;
  } else if (days === 7) {
    const s = new Date(now); s.setDate(s.getDate() - 6);
    _ovFilterState.mode = 'day';
    _ovFilterState.calSubMode = 'range';
    _ovFilterState.rangeStart = _ovFmtYmd(s);
    _ovFilterState.rangeEnd = tStr;
  } else if (days === 30) {
    _ovFilterState.mode = 'month';
    _ovFilterState.yearCE = now.getFullYear();
    _ovFilterState.month = now.getMonth();
  } else if (days >= 365) {
    _ovFilterState.mode = 'year';
    _ovFilterState.yearCE = now.getFullYear();
  }
  _applyOvFilterChange();
}

function scrollToTopRankings() {
  const el = document.getElementById('pastel-rankings-section');
  if (el) el.scrollIntoView({ behavior: 'smooth', block: 'center' });
}

function _renderPastelCategoryListHtml(catStats) {
  const top10 = catStats?.top10 || [];
  const bottom5 = catStats?.bottom5 || [];
  if (top10.length === 0) {
    return `<div class="pastel-empty-row">ไม่มีรายการเช่าในช่วงเวลานี้</div>`;
  }
  const medals = ['🥇', '🥈', '🥉'];
  const rowsHtml = top10.map((item, idx) => {
    const isGold = idx === 0;
    const badge = idx < 3 ? `<span>${medals[idx]}</span>` : '';
    return `
      <div class="pastel-rank-row${isGold ? ' is-gold' : ''}" title="${escHtml(item.name)} · ทำรายการเช่าทั้งหมด ${Number(item.count || 0).toLocaleString('th-TH')} ครั้ง">
        <div class="pastel-rank-model">${badge}<span>${escHtml(item.name)}</span></div>
        <div class="pastel-rank-metrics">
          <span class="pastel-rank-count">${Number(item.count || 0).toLocaleString('th-TH')}</span>
          <div class="pastel-rank-price">฿${Math.round(item.revenue).toLocaleString('th-TH')}</div>
        </div>
      </div>`;
  });

  if (bottom5.length > 0) {
    rowsHtml.push(`<div class="pastel-sec-divider">รายได้น้อยที่สุด (${bottom5.length} อันดับล่าง)</div>`);
    bottom5.forEach(item => {
      rowsHtml.push(`
        <div class="pastel-rank-row is-low" title="${escHtml(item.name)} · ทำรายการเช่าทั้งหมด ${Number(item.count || 0).toLocaleString('th-TH')} ครั้ง">
          <div class="pastel-rank-model"><span>${escHtml(item.name)}</span></div>
          <div class="pastel-rank-metrics">
            <span class="pastel-rank-count">${Number(item.count || 0).toLocaleString('th-TH')}</span>
            <div class="pastel-rank-price">฿${Math.round(item.revenue).toLocaleString('th-TH')}</div>
          </div>
        </div>`);
    });
  }
  return rowsHtml.join('');
}

function computePastelOverviewStats(db, daysWindow = 30) {
  const allOrders = (db && db.orders) || [];
  const allEquipment = (db && db.equipment) || [];
  const allAccounting = (db && db.accounting) || [];
  const orders = currentBranchFilter ? allOrders.filter(o => o.branchId === currentBranchFilter) : filteredOrders(db);
  const equipment = currentBranchFilter ? filteredEquipment(db) : filteredEquipment(db);
  const hasIso = typeof window.ckHasIsolatedBranches === 'function' && window.ckHasIsolatedBranches();
  const scopeFn = typeof window.ckIsBranchAllowedInCurrentScope === 'function' ? window.ckIsBranchAllowedInCurrentScope : null;
  const accounting = currentBranchFilter
    ? allAccounting.filter(a => a.branchId === currentBranchFilter)
    : (hasIso && scopeFn ? allAccounting.filter(a => !a.branchId || scopeFn(a.branchId)) : allAccounting);

  const eqById = new Map();
  for (let i = 0; i < allEquipment.length; i++) {
    const e = allEquipment[i];
    if (e && e.id) eqById.set(e.id, e);
  }

  const bounds = getOvDateBounds();
  function inOvWindow(rawDate) {
    const ymd = _ovToCEStr(rawDate);
    if (!ymd) return false;
    if (bounds.mode === 'all') return true;
    return ymd >= bounds.startStr && ymd <= bounds.endStr;
  }

  // Valid confirmed/completed orders for equipment utilization & category breakdown
  const EXCLUDED_ORDER_STATUS = new Set(['pending', 'rejected', 'cancelled_timeout', 'cancelled_admin']);
  const ordersWindow = [];
  for (let i = 0; i < orders.length; i++) {
    const o = orders[i];
    if (!o || EXCLUDED_ORDER_STATUS.has(o.status)) continue;
    const dCE = _ovToCEStr(o.startDate || o.createdAt || o.date || o.pickupDate);
    if (!dCE) continue;
    if (bounds.mode !== 'all' && (dCE < bounds.startStr || dCE > bounds.endStr)) continue;
    ordersWindow.push({ o, dCE });
  }

  const cameraMap = Object.create(null);
  const lensMap = Object.create(null);
  const accMap = Object.create(null);
  const softboxMap = Object.create(null);
  const camDayCounts = [0, 0, 0, 0, 0, 0, 0];
  const lensDayCounts = [0, 0, 0, 0, 0, 0, 0];
  const accAllDayCounts = [0, 0, 0, 0, 0, 0, 0];
  const catSummaryBuckets = Object.create(null);
  const dayLoopCounts = [0, 0, 0, 0, 0, 0, 0]; // 0=อา., 1=จ., ..., 6=ส.
  const dayNames = ['วันอาทิตย์', 'วันจันทร์', 'วันอังคาร', 'วันพุธ', 'วันพฤหัสบดี', 'วันศุกร์', 'วันเสาร์'];
  const dayShortNames = ['อา.', 'จ.', 'อ.', 'พ.', 'พฤ.', 'ศ.', 'ส.'];

  function categorizeItem(item) {
    const eq = eqById.get(item.equipmentId || item.id) || {};
    const rawCat = String(item.category || eq.category || '').trim();
    const cat = rawCat.toLowerCase();
    const name = (item.equipmentName || item.name || eq.name || '').trim();
    const nameLower = name.toLowerCase();

    if (cat.includes('กล้อง') || cat.includes('camera') ||
        nameLower.includes('sony a') || nameLower.includes('canon eos') || nameLower.includes('nikon z') ||
        nameLower.includes('lumix') || nameLower.includes('fx3') || nameLower.includes('fujifilm')) {
      return { type: 'camera', rawCat: rawCat || 'กล้อง', name, eq };
    }
    if (cat.includes('เลนส์') || cat.includes('lens') ||
        nameLower.includes('mm') || nameLower.includes('f/') || nameLower.includes('gm ii') || nameLower.includes('zoom')) {
      return { type: 'lens', rawCat: rawCat || 'เลนส์', name, eq };
    }
    if (cat.includes('ถ่ายรูป') || cat.includes('photo') || nameLower.includes('หน้าตรง') || nameLower.includes('สตู')) {
      return { type: 'photo', rawCat: rawCat || 'ถ่ายรูป', name, eq };
    }
    if (cat.includes('softbox') || cat === 'ไฟ-softbox' || cat === 'ไฟ' ||
        nameLower.includes('softbox') || nameLower.includes('ซอฟท์บ็อก') || nameLower.includes('cob') ||
        nameLower.includes('neewer') || nameLower.includes('amaran') || nameLower.includes('aputure') ||
        nameLower.includes('nanlite') || nameLower.includes('godox sl') || nameLower.includes('ไฟ led')) {
      return { type: 'softbox', rawCat: rawCat || 'ไฟ-Softbox', name, eq };
    }
    return { type: 'accessory', rawCat: rawCat || 'อื่นๆ', name, eq };
  }

  let itemRentalCount = 0;
  let photoOrderCount = 0;
  let photoOrderRev = 0;

  for (let i = 0; i < ordersWindow.length; i++) {
    const { o, dCE } = ordersWindow[i];
    const parts = dCE.split('-').map(Number);
    let orderDow = -1;
    if (parts.length === 3 && parts[0] && parts[1] && parts[2]) {
      orderDow = new Date(parts[0], parts[1] - 1, parts[2]).getDay();
      dayLoopCounts[orderDow] += 1;
    }

    const items = Array.isArray(o.items) ? o.items : [];
    for (let j = 0; j < items.length; j++) {
      const it = items[j];
      if (!it) continue;
      const { type, rawCat, name, eq } = categorizeItem(it);
      const qty = Number(it.quantity ?? it.qty ?? 1);
      const days = Number(it.rentalDays || it.days || 1);
      const unitPrice = Number(it.price ?? it.pricePerDay ?? eq.pricePerDay ?? eq.price ?? 0);
      const rev = Math.max(0, unitPrice * days * qty);

      if (type === 'photo') {
        photoOrderCount += qty;
        photoOrderRev += rev;
        continue;
      }

      itemRentalCount += qty;
      const targetMap = type === 'camera'
        ? cameraMap
        : (type === 'lens' ? lensMap : (type === 'softbox' ? softboxMap : accMap));
      if (name) {
        if (!targetMap[name]) targetMap[name] = { name, count: 0, revenue: 0 };
        targetMap[name].count += qty;
        targetMap[name].revenue += rev;
      }

      if (orderDow >= 0) {
        if (type === 'camera') camDayCounts[orderDow] += qty;
        else if (type === 'lens') lensDayCounts[orderDow] += qty;
        else accAllDayCounts[orderDow] += qty;
      }

      // Per-category bucket for dropdown selection on Summary Card 3
      if (type === 'accessory' || type === 'softbox') {
        const catBucketKey = type === 'softbox' ? 'ไฟ-Softbox' : rawCat;
        if (!catSummaryBuckets[catBucketKey]) {
          catSummaryBuckets[catBucketKey] = {
            name: catBucketKey,
            map: Object.create(null),
            dayCounts: [0, 0, 0, 0, 0, 0, 0],
            totalCount: 0,
            totalRev: 0
          };
        }
        const b = catSummaryBuckets[catBucketKey];
        b.totalCount += qty;
        b.totalRev += rev;
        if (orderDow >= 0) b.dayCounts[orderDow] += qty;
        if (name) {
          if (!b.map[name]) b.map[name] = { name, count: 0, revenue: 0 };
          b.map[name].count += qty;
          b.map[name].revenue += rev;
        }
      }
    }
  }

  // Photo bookings (ถ่ายรูปหน้าตรง — Real only, branch & status checked)
  let photoBookings = Array.isArray(db.photoBookings) ? db.photoBookings.slice() : [];
    if (!photoBookings.length) {
      try {
        const rawLocal = localStorage.getItem('photo_bookings');
        if (rawLocal) photoBookings = JSON.parse(rawLocal) || [];
      } catch (e) {}
    }

  let photoCount = photoOrderCount;
  let photoRevenue = photoOrderRev;
  for (let i = 0; i < photoBookings.length; i++) {
    const b = photoBookings[i];
    if (!b || ['cancelled', 'rejected', 'cancelled_admin', 'cancelled_timeout'].includes(b.status)) continue;
    if (currentBranchFilter && b.branchId && b.branchId !== currentBranchFilter) continue;
    if (!inOvWindow(b.bookingDate || b.date || b.createdAt)) continue;
    photoCount += 1;
    photoRevenue += Number(b.totalPrice ?? b.price ?? b.amount ?? 0);
  }

  for (let i = 0; i < accounting.length; i++) {
    const a = accounting[i];
    if (!a || a.isAuditLog || a.excludeFromTotals || a.type !== 'income') continue;
    if (!inOvWindow(a.date || a.createdAt)) continue;
    const cat = String(a.category || '');
    const text = String(a.description || a.desc || a.item || '');
    if (cat.includes('ถ่ายรูป') || text.includes('ถ่ายรูป')) {
      photoCount += 1;
      photoRevenue += Number(a.amount || 0);
    }
  }

  // Top 10 highest-revenue + Bottom 5 lowest-revenue (NO fake fallback items!)
  function buildCatRankings(map) {
    const sortedDesc = Object.values(map).sort((a, b) => (b.revenue !== a.revenue ? b.revenue - a.revenue : b.count - a.count));
    const totalRev = sortedDesc.reduce((s, x) => s + x.revenue, 0);
    const totalCount = sortedDesc.reduce((s, x) => s + x.count, 0);
    const topByCount = [...sortedDesc].sort((a, b) => (b.count !== a.count ? b.count - a.count : b.revenue - a.revenue))[0] || null;
    const top10 = sortedDesc.slice(0, 10);
    const rem = sortedDesc.slice(10);
    const bottom5 = rem.length > 0
      ? rem.slice(-Math.min(5, rem.length)).sort((a, b) => (a.revenue !== b.revenue ? a.revenue - b.revenue : a.count - b.count))
      : [];
    return { top10, bottom5, totalRev, totalCount, uniqueCount: sortedDesc.length, topByCount };
  }

  function buildDayRankObj(rawCountsArr) {
    const allDays = rawCountsArr.map((cnt, dayIdx) => ({
      dayIdx,
      name: dayNames[dayIdx],
      shortName: dayShortNames[dayIdx],
      count: cnt
    })).sort((a, b) => (b.count !== a.count ? b.count - a.count : a.dayIdx - b.dayIdx));
    return { allDays, rawCounts: rawCountsArr };
  }

  const camStats = buildCatRankings(cameraMap);
  const lensStats = buildCatRankings(lensMap);
  const accStats = buildCatRankings(accMap);
  const softboxStats = buildCatRankings(softboxMap);

  // Combined accessory summary (all non-camera, non-lens, non-photo items including ไฟ-Softbox)
  const accAllMergedMap = Object.create(null);
  [accMap, softboxMap].forEach(src => {
    Object.values(src).forEach(x => {
      if (!accAllMergedMap[x.name]) accAllMergedMap[x.name] = { name: x.name, count: 0, revenue: 0 };
      accAllMergedMap[x.name].count += x.count;
      accAllMergedMap[x.name].revenue += x.revenue;
    });
  });
  const accAllStats = buildCatRankings(accAllMergedMap);

  // Build dropdown category options (all accessory categories in inventory + active orders)
  const accCatSet = new Set(['ไฟ-Softbox']);
  allEquipment.forEach(eq => {
    const rc = String(eq?.category || '').trim();
    if (!rc) return;
    const low = rc.toLowerCase();
    if (low.includes('กล้อง') || low.includes('เลนส์') || low.includes('ถ่ายรูป')) return;
    accCatSet.add(low === 'ไฟ' || low.includes('softbox') ? 'ไฟ-Softbox' : rc);
  });
  Object.keys(catSummaryBuckets).forEach(k => accCatSet.add(k));
  const accSummaryOptions = Array.from(accCatSet).sort((a, b) => a.localeCompare(b, 'th'));

  const accCatSummaries = Object.create(null);
  accCatSummaries['__all_acc__'] = {
    label: 'อุปกรณ์เสริม (ทั้งหมด)',
    count: accAllStats.totalCount,
    revenue: Math.round(accAllStats.totalRev),
    topByCount: accAllStats.topByCount,
    dayStats: buildDayRankObj(accAllDayCounts)
  };
  accSummaryOptions.forEach(catKey => {
    const b = catSummaryBuckets[catKey];
    if (b) {
      const ranked = buildCatRankings(b.map);
      accCatSummaries[catKey] = {
        label: catKey,
        count: b.totalCount,
        revenue: Math.round(b.totalRev),
        topByCount: ranked.topByCount,
        dayStats: buildDayRankObj(b.dayCounts)
      };
    } else {
      accCatSummaries[catKey] = {
        label: catKey,
        count: 0,
        revenue: 0,
        topByCount: null,
        dayStats: buildDayRankObj([0, 0, 0, 0, 0, 0, 0])
      };
    }
  });

  const totalCamRev = camStats.totalRev;
  const totalLensRev = lensStats.totalRev;
  const totalAccRev = accStats.totalRev;
  const totalSoftboxRev = softboxStats.totalRev;

  // 7-day cyclical loop ranking (all 7 days)
  const dayRanks = dayLoopCounts.map((cnt, dayIdx) => ({
    dayIdx,
    name: dayNames[dayIdx],
    shortName: dayShortNames[dayIdx],
    count: cnt
  })).sort((a, b) => (b.count !== a.count ? b.count - a.count : a.dayIdx - b.dayIdx));

  // Unified Accounting Integration for Hero + Time-Series Spline
  const allFinancialEvents = collectNormalizedFinancialEvents(db, currentBranchFilter);
  const eventsInPeriod = allFinancialEvents.filter(ev => bounds.mode === 'all' ? true : (ev.ceDateStr >= bounds.startStr && ev.ceDateStr <= bounds.endStr));

  let accIncomeTotal = 0;
  let accExpenseTotal = 0;
  let accServiceIncome = 0;
  let accRentalIncome = 0;
  let accIncomeCount = 0;

  const isServiceEv = (ev) => {
    const c = (ev.category || '').toLowerCase();
    const d = (ev.desc || '').toLowerCase();
    if (c.includes('ถ่ายรูป') || d.includes('ถ่ายรูป') || c.includes('สตู') || c.includes('ล้างรูป') || c.includes('อัดรูป') || c.includes('service') || c.includes('บริการ')) return true;
    if (ev.channel === 'manual' && !String(ev.id || '').includes('ORD-') && !c.includes('เช่า') && !d.includes('ค่าเช่า') && !d.includes('มัดจำ')) return true;
    return false;
  };

  // Build real time-series buckets for Overview Spline Chart (no fake 'Jan 01' data!)
  const pad2 = n => String(n).padStart(2, '0');
  const splineSlots = [];
  const splineMap = new Map();
  let splineGranularity = 'daily';

  if (bounds.mode === 'day' && bounds.startStr === bounds.endStr) {
    splineGranularity = 'hourly';
    const seenHours = eventsInPeriod.map(ev => ev.hour).filter(h => typeof h === 'number' && h >= 0 && h <= 23);
    const hb = getShopHoursBounds(db, currentBranchFilter, seenHours);
    for (let h = hb.openHour; h <= hb.closeHour; h++) {
      const slot = { key: h, label: `${pad2(h)}:00`, rental: 0, service: 0 };
      splineSlots.push(slot);
      splineMap.set(h, slot);
    }
    eventsInPeriod.forEach(ev => {
      if (ev.kind === 'expense') { accExpenseTotal += ev.amount; return; }
      accIncomeTotal += ev.amount;
      accIncomeCount += 1;
      let h = typeof ev.hour === 'number' ? ev.hour : hb.openHour;
      if (h < hb.openHour) h = hb.openHour;
      if (h > hb.closeHour) h = hb.closeHour;
      const bucket = splineMap.get(h);
      if (isServiceEv(ev)) {
        accServiceIncome += ev.amount;
        if (bucket) bucket.service += ev.amount;
      } else {
        accRentalIncome += ev.amount;
        if (bucket) bucket.rental += ev.amount;
      }
    });
  } else {
    const sD = _ovParseCE(bounds.startStr);
    const eD = _ovParseCE(bounds.endStr);
    const diffDays = Math.max(1, Math.round((eD - sD) / 86400000) + 1);

    if (bounds.mode === 'year' || bounds.mode === 'all' || diffDays > 62) {
      splineGranularity = 'monthly';
      const ymKeys = [];
      if (bounds.mode === 'year') {
        const now = new Date();
        const yr = _ovFilterState.yearCE;
        const maxM = yr === now.getFullYear() ? now.getMonth() : 11;
        for (let m = 0; m <= maxM; m++) ymKeys.push(`${yr}-${pad2(m + 1)}`);
      } else if (bounds.mode === 'all') {
        let minYm = '';
        let maxYm = '';
        eventsInPeriod.forEach(ev => {
          const ym = ev.ceDateStr.slice(0, 7);
          if (!minYm || ym < minYm) minYm = ym;
          if (!maxYm || ym > maxYm) maxYm = ym;
        });
        const now = new Date();
        const curYm = `${now.getFullYear()}-${pad2(now.getMonth() + 1)}`;
        if (!minYm) minYm = curYm;
        if (!maxYm || curYm > maxYm) maxYm = curYm;
        let [cy, cm] = minYm.split('-').map(Number);
        const [ey, em] = maxYm.split('-').map(Number);
        while (cy < ey || (cy === ey && cm <= em)) {
          ymKeys.push(`${cy}-${pad2(cm)}`);
          cm++;
          if (cm > 12) { cm = 1; cy++; }
        }
      } else {
        let [cy, cm] = bounds.startStr.slice(0, 7).split('-').map(Number);
        const [ey, em] = bounds.endStr.slice(0, 7).split('-').map(Number);
        while (cy < ey || (cy === ey && cm <= em)) {
          ymKeys.push(`${cy}-${pad2(cm)}`);
          cm++;
          if (cm > 12) { cm = 1; cy++; }
        }
      }

      ymKeys.forEach(ym => {
        const [yy, mm] = ym.split('-').map(Number);
        const slot = { key: ym, label: `${OV_TH_MONTHS_SHORT[mm - 1]} ${String((yy + 543) % 100)}`, rental: 0, service: 0 };
        splineSlots.push(slot);
        splineMap.set(ym, slot);
      });

      eventsInPeriod.forEach(ev => {
        if (ev.kind === 'expense') { accExpenseTotal += ev.amount; return; }
        accIncomeTotal += ev.amount;
        accIncomeCount += 1;
        const bucket = splineMap.get(ev.ceDateStr.slice(0, 7));
        if (isServiceEv(ev)) {
          accServiceIncome += ev.amount;
          if (bucket) bucket.service += ev.amount;
        } else {
          accRentalIncome += ev.amount;
          if (bucket) bucket.rental += ev.amount;
        }
      });
    } else {
      splineGranularity = 'daily';
      const cur = new Date(sD.getTime());
      while (cur <= eD) {
        const ymd = _ovFmtYmd(cur);
        const lbl = `${pad2(cur.getDate())}/${pad2(cur.getMonth() + 1)}`;
        const slot = { key: ymd, label: lbl, rental: 0, service: 0 };
        splineSlots.push(slot);
        splineMap.set(ymd, slot);
        cur.setDate(cur.getDate() + 1);
      }

      eventsInPeriod.forEach(ev => {
        if (ev.kind === 'expense') { accExpenseTotal += ev.amount; return; }
        accIncomeTotal += ev.amount;
        accIncomeCount += 1;
        const bucket = splineMap.get(ev.ceDateStr);
        if (isServiceEv(ev)) {
          accServiceIncome += ev.amount;
          if (bucket) bucket.service += ev.amount;
        } else {
          accRentalIncome += ev.amount;
          if (bucket) bucket.rental += ev.amount;
        }
      });
    }
  }

  const totalRevAll = Math.round(accIncomeTotal);
  const totalRentalRevenue = Math.round(accRentalIncome);
  const totalServiceRevenue = Math.round(accServiceIncome);
  const totalNetProfit = Math.round(accIncomeTotal - accExpenseTotal);
  const totalVolumeAll = accIncomeCount > 0 ? accIncomeCount : (ordersWindow.length + photoCount);
  const avgPerTicket = totalVolumeAll > 0 ? Math.round(totalRevAll / totalVolumeAll) : 0;

  return {
    bounds,
    camStats,
    lensStats,
    accStats,
    softboxStats,
    totalCamRev,
    totalLensRev,
    totalAccRev,
    totalSoftboxRev,
    camSummaryStats: {
      count: camStats.totalCount,
      revenue: Math.round(totalCamRev),
      topByCount: camStats.topByCount,
      dayStats: buildDayRankObj(camDayCounts)
    },
    lensSummaryStats: {
      count: lensStats.totalCount,
      revenue: Math.round(totalLensRev),
      topByCount: lensStats.topByCount,
      dayStats: buildDayRankObj(lensDayCounts)
    },
    accSummaryOptions,
    accCatSummaries,
    photoStats: {
      count: photoCount,
      revenue: Math.round(photoRevenue),
      topPackage: 'ถ่ายรูปหน้าตรงติดบัตร (1 นิ้ว / 2 นิ้ว)'
    },
    dayStats: {
      most: dayRanks[0],
      second: dayRanks[1],
      least: dayRanks[dayRanks.length - 1],
      allDays: dayRanks,
      rawCounts: dayLoopCounts
    },
    splineSeries: {
      granularity: splineGranularity,
      labels: splineSlots.map(s => s.label),
      rentals: splineSlots.map(s => Math.round(s.rental)),
      services: splineSlots.map(s => Math.round(s.service))
    },
    summary: {
      totalRevAll,
      totalRentalRevenue,
      totalServiceRevenue,
      totalExpense: Math.round(accExpenseTotal),
      totalNetProfit,
      photoRevenue: Math.round(photoRevenue),
      totalVolumeAll,
      avgPerTicket
    }
  };
}

let _ovAccSummaryFilter = '__all_acc__';
let _lastOverviewStats = null;

function _renderSevenDayListAndSpark(listEl, svgEl, dayStatsObj) {
  if (listEl) {
    const medals7 = ['🥇', '🥈', '🥉'];
    const allDays = (dayStatsObj && dayStatsObj.allDays) || [];
    listEl.innerHTML = allDays.map((d, idx) => {
      const isTop = idx === 0 && d.count > 0;
      const prefix = (idx < 3) ? `${medals7[idx]} ` : '';
      return `
        <div class="seven-day-item${isTop ? ' is-gold' : ''}">
          <span>${prefix}${escHtml(d.name)}</span>
          <span>${Number(d.count || 0).toLocaleString('th-TH')} รายการ</span>
        </div>`;
    }).join('');
  }
  if (svgEl) {
    const rawCounts = (dayStatsObj && dayStatsObj.rawCounts) || [0, 0, 0, 0, 0, 0, 0];
    const monSunCounts = [rawCounts[1], rawCounts[2], rawCounts[3], rawCounts[4], rawCounts[5], rawCounts[6], rawCounts[0]];
    const maxC = Math.max(...monSunCounts, 1);
    svgEl.innerHTML = monSunCounts.map((c, idx) => {
      const h = c > 0 ? Math.max(4, Math.round((c / maxC) * 22)) : 3;
      const y = 24 - h;
      const fill = c === maxC && c > 0 ? '#ffffff' : (c > 0 ? 'rgba(255,255,255,0.65)' : 'rgba(255,255,255,0.28)');
      return `<rect x="${2 + idx * 11}" y="${y}" width="7" height="${h}" rx="1.5" fill="${fill}"/>`;
    }).join('');
  }
}

function _renderAccSummaryCardFromStats(stats) {
  if (!stats || !stats.accCatSummaries) return;
  const summary = stats.accCatSummaries[_ovAccSummaryFilter] || stats.accCatSummaries['__all_acc__'];
  if (!summary) return;
  const elTitle = document.getElementById('acc-summary-hero-title');
  const elDisp = document.getElementById('acc-summary-total-display');
  const elSub = document.getElementById('acc-summary-top-model');
  if (elTitle) elTitle.textContent = summary.label === 'อุปกรณ์เสริม (ทั้งหมด)' ? 'อุปกรณ์เสริม' : summary.label;
  if (elDisp) elDisp.textContent = `${Number(summary.count || 0).toLocaleString('th-TH')} รายการ • ฿${Number(summary.revenue || 0).toLocaleString('th-TH')}`;
  if (elSub) {
    elSub.textContent = summary.topByCount
      ? `ทำรายการเยอะสุด: ${summary.topByCount.name} (${summary.topByCount.count} ครั้ง)`
      : 'ไม่มีรายการเช่าในช่วงเวลานี้';
  }
  _renderSevenDayListAndSpark(
    document.getElementById('acc-seven-day-list'),
    document.getElementById('sparkline-acc-7days-svg'),
    summary.dayStats
  );
}

function onAccSummaryCatChange(val) {
  _ovAccSummaryFilter = val || '__all_acc__';
  if (_lastOverviewStats) {
    _renderAccSummaryCardFromStats(_lastOverviewStats);
  } else {
    renderPastel30DayOverview();
  }
}

function renderPastel30DayOverview() {
  renderOvFilterUI();
  _syncOvTimePillsToState();
  const bounds = getOvDateBounds();
  const elTitle = document.getElementById('ov-title-h3');
  const elSub = document.getElementById('ov-sub-text');
  const elPill = document.getElementById('ov-pill-btn');
  if (elTitle) elTitle.textContent = bounds.titleText;
  if (elSub) elSub.textContent = bounds.subText;
  if (elPill) elPill.innerHTML = `<i class="bi bi-stars"></i> ${bounds.badgeText}`;

  const db = getDB();
  const stats = computePastelOverviewStats(db, _overviewDaysRange);
  _lastOverviewStats = stats;

  // 1. Update Hero Stats in Left Card (Unified with Accounting)
  const elHeroRev = document.getElementById('ov-hero-rev');
  const elHeroSales = document.getElementById('ov-hero-sales');
  if (elHeroRev) elHeroRev.textContent = '฿' + stats.summary.totalRevAll.toLocaleString('th-TH');
  if (elHeroSales) elHeroSales.textContent = stats.summary.totalVolumeAll.toLocaleString('th-TH');

  // 4 Sub-stat pills
  const elSubRental = document.getElementById('ov-sub-rental');
  const elSubService = document.getElementById('ov-sub-service');
  const elSubAvg = document.getElementById('ov-sub-avg');
  const elSubNet = document.getElementById('ov-sub-net');
  const elSubNetLbl = document.getElementById('ov-sub-net-lbl');
  const elDonutSub = document.getElementById('ov-donut-sub');
  if (elSubRental) elSubRental.textContent = '฿' + stats.summary.totalRentalRevenue.toLocaleString('th-TH');
  if (elSubService) elSubService.textContent = '฿' + stats.summary.totalServiceRevenue.toLocaleString('th-TH');
  if (elSubAvg) elSubAvg.textContent = '฿' + stats.summary.avgPerTicket.toLocaleString('th-TH');
  if (elSubNetLbl) elSubNetLbl.textContent = 'กำไรสุทธิ (รับ-จ่าย)';
  if (elSubNet) {
    const net = stats.summary.totalNetProfit;
    elSubNet.textContent = (net < 0 ? '-฿' : '฿') + Math.abs(net).toLocaleString('th-TH');
    elSubNet.style.color = net < 0 ? '#e11d48' : '';
  }
  if (elDonutSub) elDonutSub.textContent = `สัดส่วนหมวดหมู่อุปกรณ์ (${bounds.badgeText.replace('ช่วงข้อมูล: ', '')})`;

  // 2. Update Row 2 Ranking Cards 1, 2, 3, 4 (กล้อง, เลนส์, อุปกรณ์เสริม, ไฟ-Softbox)
  const shortRange = bounds.badgeText.replace('ช่วงข้อมูล: ', '');
  const elCamSub = document.getElementById('cam-card-sub');
  const elLensSub = document.getElementById('lens-card-sub');
  const elAccSub = document.getElementById('acc-card-sub');
  const elSoftboxSub = document.getElementById('softbox-card-sub');
  if (elCamSub) elCamSub.textContent = `สูงสุด 10 & ต่ำสุด 5 (${shortRange})`;
  if (elLensSub) elLensSub.textContent = `สูงสุด 10 & ต่ำสุด 5 (${shortRange})`;
  if (elAccSub) elAccSub.textContent = `สูงสุด 10 & ต่ำสุด 5 (${shortRange})`;
  if (elSoftboxSub) elSoftboxSub.textContent = `สูงสุด 10 & ต่ำสุด 5 (${shortRange})`;

  const camListEl = document.getElementById('cam-ranking-list');
  const lensListEl = document.getElementById('lens-ranking-list');
  const accListEl = document.getElementById('acc-ranking-list');
  const softboxListEl = document.getElementById('softbox-ranking-list');
  if (camListEl) camListEl.innerHTML = _renderPastelCategoryListHtml(stats.camStats);
  if (lensListEl) lensListEl.innerHTML = _renderPastelCategoryListHtml(stats.lensStats);
  if (accListEl) accListEl.innerHTML = _renderPastelCategoryListHtml(stats.accStats);
  if (softboxListEl) softboxListEl.innerHTML = _renderPastelCategoryListHtml(stats.softboxStats);

  const elCamTotal = document.getElementById('cam-total-val');
  const elLensTotal = document.getElementById('lens-total-val');
  const elAccTotal = document.getElementById('acc-total-val');
  const elSoftboxTotal = document.getElementById('softbox-total-val');
  if (elCamTotal) elCamTotal.textContent = '฿' + Math.round(stats.totalCamRev).toLocaleString('th-TH');
  if (elLensTotal) elLensTotal.textContent = '฿' + Math.round(stats.totalLensRev).toLocaleString('th-TH');
  if (elAccTotal) elAccTotal.textContent = '฿' + Math.round(stats.totalAccRev).toLocaleString('th-TH');
  if (elSoftboxTotal) elSoftboxTotal.textContent = '฿' + Math.round(stats.totalSoftboxRev || 0).toLocaleString('th-TH');

  // 2b. Update Row 3 Summary Cards (กล้อง, เลนส์, อุปกรณ์เสริม[Dropdown], ถ่ายรูปหน้าตรง)
  const camSum = stats.camSummaryStats;
  const elCamSumDisp = document.getElementById('cam-summary-total-display');
  const elCamSumTop = document.getElementById('cam-summary-top-model');
  if (elCamSumDisp) elCamSumDisp.textContent = `${Number(camSum.count || 0).toLocaleString('th-TH')} รายการ • ฿${Number(camSum.revenue || 0).toLocaleString('th-TH')}`;
  if (elCamSumTop) elCamSumTop.textContent = camSum.topByCount ? `ทำรายการเยอะสุด: ${camSum.topByCount.name} (${camSum.topByCount.count} ครั้ง)` : 'ไม่มีรายการเช่าในช่วงเวลานี้';
  _renderSevenDayListAndSpark(document.getElementById('cam-seven-day-list'), document.getElementById('sparkline-cam-7days-svg'), camSum.dayStats);

  const lensSum = stats.lensSummaryStats;
  const elLensSumDisp = document.getElementById('lens-summary-total-display');
  const elLensSumTop = document.getElementById('lens-summary-top-model');
  if (elLensSumDisp) elLensSumDisp.textContent = `${Number(lensSum.count || 0).toLocaleString('th-TH')} รายการ • ฿${Number(lensSum.revenue || 0).toLocaleString('th-TH')}`;
  if (elLensSumTop) elLensSumTop.textContent = lensSum.topByCount ? `ทำรายการเยอะสุด: ${lensSum.topByCount.name} (${lensSum.topByCount.count} ครั้ง)` : 'ไม่มีรายการเช่าในช่วงเวลานี้';
  _renderSevenDayListAndSpark(document.getElementById('lens-seven-day-list'), document.getElementById('sparkline-lens-7days-svg'), lensSum.dayStats);

  const selAcc = document.getElementById('acc-summary-cat-select');
  if (selAcc) {
    const opts = ['<option value="__all_acc__">3. อุปกรณ์เสริม (ทั้งหมด)</option>'];
    (stats.accSummaryOptions || []).forEach(cName => {
      opts.push(`<option value="${escHtml(cName)}">3. ${escHtml(cName)}</option>`);
    });
    selAcc.innerHTML = opts.join('');
    if (!stats.accCatSummaries[_ovAccSummaryFilter]) _ovAccSummaryFilter = '__all_acc__';
    selAcc.value = _ovAccSummaryFilter;
  }
  _renderAccSummaryCardFromStats(stats);

  // Summary Card 4: ถ่ายรูปหน้าตรง (normal) & All 7 days of the week
  const elPhotoDisp = document.getElementById('photo-total-display');
  if (elPhotoDisp) {
    elPhotoDisp.textContent = `${stats.photoStats.count.toLocaleString('th-TH')} รายการ • ฿${stats.photoStats.revenue.toLocaleString('th-TH')}`;
  }
  _renderSevenDayListAndSpark(document.getElementById('seven-day-list'), document.getElementById('sparkline-7days-svg'), stats.dayStats);

  // 3. Update Category Donut Percentages (handle zero state honestly without false 100% photo!)
  const totalAccDonutRev = stats.totalAccRev + (stats.totalSoftboxRev || 0);
  const catSum = stats.totalCamRev + stats.totalLensRev + totalAccDonutRev + stats.photoStats.revenue;
  let pctCam = 0, pctLens = 0, pctAcc = 0, pctPhoto = 0;
  if (catSum > 0) {
    pctCam = Math.round((stats.totalCamRev / catSum) * 100);
    pctLens = Math.round((stats.totalLensRev / catSum) * 100);
    pctAcc = Math.round((totalAccDonutRev / catSum) * 100);
    pctPhoto = Math.max(100 - (pctCam + pctLens + pctAcc), 0);
  }

  document.getElementById('donut-pct-camera').textContent = pctCam + '%';
  document.getElementById('donut-pct-lens').textContent = pctLens + '%';
  document.getElementById('donut-pct-acc').textContent = pctAcc + '%';
  document.getElementById('donut-pct-photo').textContent = pctPhoto + '%';

  // 4. Render Chart.js Line Chart (Real time-series data!)
  renderChartJsSpline(stats);

  // 5. Render Chart.js Donut Chart
  renderChartJsDonut([pctCam, pctLens, pctAcc, pctPhoto], catSum > 0);
}

function renderChartJsSpline(stats) {
  const canvas = document.getElementById('overviewPastelLineChart');
  if (!canvas || typeof Chart === 'undefined') return;

  const ctx = canvas.getContext('2d');
  const sSeries = stats?.splineSeries || { labels: ['-'], rentals: [0], services: [0] };
  const labels = sSeries.labels.length ? sSeries.labels : ['-'];
  const dataRentals = sSeries.rentals.length ? sSeries.rentals : [0];
  const dataServices = sSeries.services.length ? sSeries.services : [0];

  if (_pastelLineChartInstance) {
    _pastelLineChartInstance.data.labels = labels;
    _pastelLineChartInstance.data.datasets[0].data = dataRentals;
    _pastelLineChartInstance.data.datasets[1].data = dataServices;
    _pastelLineChartInstance.update();
    return;
  }

  const gradPurple = ctx.createLinearGradient(0, 0, 0, 220);
  gradPurple.addColorStop(0, 'rgba(139, 92, 246, 0.35)');
  gradPurple.addColorStop(1, 'rgba(139, 92, 246, 0.0)');

  const gradPink = ctx.createLinearGradient(0, 0, 0, 220);
  gradPink.addColorStop(0, 'rgba(236, 72, 153, 0.3)');
  gradPink.addColorStop(1, 'rgba(236, 72, 153, 0.0)');

  _pastelLineChartInstance = new Chart(ctx, {
    type: 'line',
    data: {
      labels,
      datasets: [
        {
          label: 'รายการเช่า',
          data: dataRentals,
          borderColor: '#8b5cf6',
          backgroundColor: gradPurple,
          fill: true,
          tension: 0.42,
          borderWidth: 3,
          pointBackgroundColor: '#ffffff',
          pointBorderColor: '#8b5cf6',
          pointBorderWidth: 2,
          pointRadius: labels.length > 20 ? 2 : 4,
          pointHoverRadius: 6
        },
        {
          label: 'บริการ/หน้าร้าน',
          data: dataServices,
          borderColor: '#ec4899',
          backgroundColor: gradPink,
          fill: true,
          tension: 0.42,
          borderWidth: 3,
          pointBackgroundColor: '#ffffff',
          pointBorderColor: '#ec4899',
          pointBorderWidth: 2,
          pointRadius: labels.length > 20 ? 2 : 4,
          pointHoverRadius: 6
        }
      ]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      animation: { duration: 220 },
      plugins: {
        legend: { display: false },
        tooltip: {
          backgroundColor: '#1e293b',
          titleFont: { family: 'Prompt', size: 12 },
          bodyFont: { family: 'Prompt', size: 12 },
          padding: 10,
          cornerRadius: 8,
          callbacks: {
            label: function(context) {
              return context.dataset.label + ': ฿' + Number(context.raw).toLocaleString('th-TH');
            }
          }
        }
      },
      scales: {
        x: {
          grid: { display: false },
          ticks: {
            font: { family: 'Prompt', size: 11 },
            color: '#94a3b8',
            maxTicksLimit: 10,
            autoSkip: true
          }
        },
        y: {
          beginAtZero: true,
          grid: { color: 'rgba(226, 232, 240, 0.6)' },
          ticks: {
            font: { family: 'Prompt', size: 11 },
            color: '#94a3b8',
            callback: function(val) {
              return typeof fmtCompactBaht === 'function' ? fmtCompactBaht(val) : ('฿' + val);
            }
          }
        }
      }
    }
  });
}

function renderChartJsDonut(percentages, hasData = true) {
  const canvas = document.getElementById('overviewPastelDonutChart');
  if (!canvas || typeof Chart === 'undefined') return;

  const chartData = hasData ? percentages : [1];
  const chartColors = hasData
    ? ['#ec4899', '#8b5cf6', '#0ea5e9', '#f43f5e']
    : ['#e2e8f0'];
  const chartLabels = hasData
    ? ['กล้อง', 'เลนส์', 'อุปกรณ์เสริม', 'ถ่ายรูป']
    : ['ไม่มีรายการในช่วงนี้'];

  if (_pastelDonutChartInstance) {
    _pastelDonutChartInstance.data.labels = chartLabels;
    _pastelDonutChartInstance.data.datasets[0].data = chartData;
    _pastelDonutChartInstance.data.datasets[0].backgroundColor = chartColors;
    _pastelDonutChartInstance.update();
    return;
  }

  const ctx = canvas.getContext('2d');
  _pastelDonutChartInstance = new Chart(ctx, {
    type: 'doughnut',
    data: {
      labels: chartLabels,
      datasets: [{
        data: chartData,
        backgroundColor: chartColors,
        borderWidth: 3,
        borderColor: '#ffffff',
        hoverOffset: 4
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      animation: { duration: 220 },
      cutout: '72%',
      plugins: {
        legend: { display: false },
        tooltip: {
          backgroundColor: '#1e293b',
          bodyFont: { family: 'Prompt', size: 12 },
          padding: 8,
          cornerRadius: 8,
          callbacks: {
            label: function(ctx) {
              return hasData ? (ctx.label + ': ' + ctx.raw + '%') : ctx.label;
            }
          }
        }
      }
    }
  });
}

  // Apply custom theme/labels if configured
  function applyCategoryConfig(cfg) {
    if (!cfg || typeof cfg !== 'object') return;
    _kitConfig.categoryConfig = cfg;
    const cards = [
      { idx: 1, idPrefix: 'rank', titleSel: '.pastel-card-pink .pastel-card-title' },
      { idx: 2, idPrefix: 'rank', titleSel: '.pastel-card-purple .pastel-card-title' },
      { idx: 3, idPrefix: 'rank', titleSel: '.pastel-card-blue .pastel-card-title' },
      { idx: 4, idPrefix: 'rank', titleSel: '.pastel-card-amber .pastel-card-title' }
    ];
    if (Array.isArray(cfg.rankingTitles)) {
      cards.forEach((c, i) => {
        if (!cfg.rankingTitles[i]) return;
        const el = document.querySelector('#pastel-rankings-section ' + c.titleSel);
        if (el) el.textContent = cfg.rankingTitles[i];
      });
    }
    if (Array.isArray(cfg.summaryTitles)) {
      const sumSels = [
        '#pastel-summary-section .pastel-card-pink .pastel-card-title',
        '#pastel-summary-section .pastel-card-purple .pastel-card-title',
        '#pastel-summary-section .pastel-card-red .pastel-card-title'
      ];
      sumSels.forEach((sel, i) => {
        if (!cfg.summaryTitles[i]) return;
        const el = document.querySelector(sel);
        if (el) el.textContent = cfg.summaryTitles[i];
      });
    }
  }

  function setData(nextDb) {
    if (!nextDb || typeof nextDb !== 'object') return;
    _kitDb = {
      branches: Array.isArray(nextDb.branches) ? nextDb.branches : (_kitDb.branches || [{ id: 'trust', name: 'TRUST.' }]),
      equipment: Array.isArray(nextDb.equipment) ? nextDb.equipment : [],
      orders: Array.isArray(nextDb.orders) ? nextDb.orders : [],
      accounting: Array.isArray(nextDb.accounting) ? nextDb.accounting : [],
      photoBookings: Array.isArray(nextDb.photoBookings) ? nextDb.photoBookings : []
    };
    _ovOrdersRevCache = null;
    _ovNormEventsCache.clear();
    refresh();
  }

  function setTheme(theme) {
    _kitConfig.theme = theme === 'dark' ? 'dark' : 'light';
    if (typeof document !== 'undefined') {
      if (_kitConfig.theme === 'dark') {
        document.documentElement.setAttribute('data-theme', 'dark');
      } else {
        document.documentElement.removeAttribute('data-theme');
      }
      refresh();
    }
  }

  function setBranch(branchId) {
    currentBranchFilter = branchId ? String(branchId) : '';
    try { localStorage.setItem('overview_kit_branch', currentBranchFilter); } catch (_) {}
    refresh();
  }

  function refresh() {
    if (typeof document === 'undefined' || !document.getElementById('ov-date-bar')) return;
    _ovOrdersRevCache = null;
    _ovNormEventsCache.clear();
    renderOvFilterUI();
    renderPastel30DayOverview();
    renderRevenueExpenseAnalytics();
    if (_kitConfig.categoryConfig) applyCategoryConfig(_kitConfig.categoryConfig);
  }

  function init(options) {
    const opts = options && typeof options === 'object' ? options : {};
    if (opts.currencySymbol) _kitConfig.currencySymbol = opts.currencySymbol;
    if (typeof opts.onOpenAccounting === 'function') _kitConfig.onOpenAccounting = opts.onOpenAccounting;
    if (typeof opts.onFilterChange === 'function') _kitConfig.onFilterChange = opts.onFilterChange;
    if (opts.categoryConfig) _kitConfig.categoryConfig = opts.categoryConfig;
    if (opts.theme) setTheme(opts.theme);
    if (opts.branchId !== undefined) currentBranchFilter = opts.branchId || '';
    if (opts.data) {
      setData(opts.data);
    } else {
      refresh();
    }
    return global.OverviewKit;
  }

  // Expose inline DOM handlers cleanly on window for HTML onclick/oninput attributes
  Object.assign(global, {
    setOvDateMode,
    stepOvDate,
    toggleOvDateDropdown,
    stepOvDropdownYear,
    selectOvMonth,
    setOvCalSubMode,
    stepOvCalMonth,
    selectOvCalDate,
    clearOvCalSelection,
    selectOvCalToday,
    jumpOvToCurrent,
    resetOvAllFilters,
    scrollToTopRankings,
    setOverviewRange,
    onAccSummaryCatChange,
    setRevSourceFilter,
    resetRevAnalyticsFilters,
    exportAnalyticsCSV,
    goAccounting,
    cycleBarMetricMode,
    toggleBarCategoryDrawer,
    toggleBarAverageLine,
    onRevSearchInput,
    clearRevSearch,
    setRevAnalyticsPeriod,
    toggleSplineSeries,
    previewBarSlot,
    selectBarSlot,
    renderOvMonthGrid,
    renderOvCalendarGrid
  });

  global.OverviewKit = {
    init,
    setData,
    setTheme,
    setBranch,
    setCategoryConfig: function (cfg) {
      applyCategoryConfig(cfg);
      refresh();
    },
    refresh,
    createDemoDataset,
    getState: function () {
      return {
        branchId: currentBranchFilter,
        dateBounds: getOvDateBounds(),
        period: currentPeriod,
        sourceFilter: revSourceFilter,
        barMetricMode: revBarMetricMode
      };
    }
  };

  if (typeof global.addEventListener === 'function') {
    const _ovSyncFromStore = () => {
      _ovOrdersRevCache = null;
      _ovNormEventsCache.clear();
      const host = typeof document !== 'undefined' ? document.getElementById('mala-overview-host') : null;
      if (!host || host.style.display !== 'none') refresh();
    };
    global.addEventListener('accounting-updated', _ovSyncFromStore);
    global.addEventListener('db-ready', _ovSyncFromStore);
  }

  if (typeof document !== 'undefined') {
    const boot = () => {
      if (document.getElementById('ov-date-bar') && !global.__OVERVIEW_KIT_MANUAL_INIT__) {
        init();
      }
    };
    if (document.readyState === 'loading') {
      document.addEventListener('DOMContentLoaded', boot);
    } else {
      boot();
    }
  }
})(typeof window !== 'undefined' ? window : globalThis);
