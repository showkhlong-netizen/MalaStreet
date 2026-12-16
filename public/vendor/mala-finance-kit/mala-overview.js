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
      { id: 'eq-cafe-1', name: 'เอสเปรสโซ่เย็น (Iced Espresso TRUST)', category: 'เมนูกาแฟ', pricePerDay: 65, branchId: 'trust', serialNumbers: [{ sn: 'CF-01', status: 'available' }] },
      { id: 'eq-cafe-2', name: 'ลาเต้เย็น (Iced Latte TRUST)', category: 'เมนูกาแฟ', pricePerDay: 70, branchId: 'trust', serialNumbers: [{ sn: 'CF-02', status: 'available' }] },
      { id: 'eq-cafe-3', name: 'อเมริกาโน่เย็น (Iced Americano)', category: 'เมนูกาแฟ', pricePerDay: 60, branchId: 'trust', serialNumbers: [{ sn: 'CF-03', status: 'available' }] },
      { id: 'eq-cafe-4', name: 'มัทฉะลาเต้เย็น (Iced Matcha Latte)', category: 'เมนู ชา', pricePerDay: 75, branchId: 'trust', serialNumbers: [{ sn: 'TH-01', status: 'available' }] },
      { id: 'eq-cafe-5', name: 'ชาไทยเย็น (Iced Thai Tea)', category: 'เมนู ชา', pricePerDay: 60, branchId: 'trust', serialNumbers: [{ sn: 'TH-02', status: 'available' }] },
      { id: 'eq-cafe-6', name: 'ชามะนาวเย็น (Iced Lemon Tea)', category: 'เมนู ชา', pricePerDay: 55, branchId: 'trust', serialNumbers: [{ sn: 'TH-03', status: 'available' }] },
      { id: 'eq-cafe-7', name: 'ยูซุโซดา (Yuzu Sparkling Soda)', category: 'เมนู Soda', pricePerDay: 80, branchId: 'trust', serialNumbers: [{ sn: 'SD-01', status: 'available' }] },
      { id: 'eq-cafe-8', name: 'สตรอว์เบอร์รีโซดา (Strawberry Soda)', category: 'เมนู Soda', pricePerDay: 70, branchId: 'trust', serialNumbers: [{ sn: 'SD-02', status: 'available' }] },
      { id: 'eq-cafe-9', name: 'โกโก้เย็นพรีเมียม (Iced Cocoa)', category: 'เมนูนอนกาแฟ', pricePerDay: 65, branchId: 'trust', serialNumbers: [{ sn: 'NC-01', status: 'available' }] },
      { id: 'eq-cafe-10', name: 'ฮันนี่โทสต์ไอศกรีม (Honey Toast)', category: 'เมนู ขนม/โทสต์', pricePerDay: 145, branchId: 'trust', serialNumbers: [{ sn: 'BK-01', status: 'available' }] },
      { id: 'eq-cafe-11', name: 'โทสต์เนยนมสด (Butter Milk Toast)', category: 'เมนู ขนม/โทสต์', pricePerDay: 95, branchId: 'trust', serialNumbers: [{ sn: 'BK-02', status: 'available' }] },
      { id: 'eq-cafe-12', name: 'สปาเก็ตตี้คาร์โบนาร่า', category: 'เมนูอาหาร', pricePerDay: 159, branchId: 'trust', serialNumbers: [{ sn: 'FD-01', status: 'available' }] }
    ];

    const orders = [];
    const accounting = [];
    const photoBookings = [];
    let seq = 1;

    const coffeeList = equipment.slice(0, 3);
    const teaList = equipment.slice(3, 6);
    const sodaList = equipment.slice(6, 9);
    const bakeryList = equipment.slice(9, 12);

    const spanDays = Math.max(todayDom, 20);
    for (let offset = spanDays - 1; offset >= 0; offset--) {
      const d = new Date(ceY, ceM - 1, todayDom - offset);
      const dCE = `${d.getFullYear()}-${pad2(d.getMonth() + 1)}-${pad2(d.getDate())}`;
      const dBE = `${d.getFullYear() + 543}-${pad2(d.getMonth() + 1)}-${pad2(d.getDate())}`;
      const idx = (spanDays - 1 - offset);

      const cof = coffeeList[idx % coffeeList.length];
      const tea = teaList[idx % teaList.length];
      const soda = sodaList[idx % sodaList.length];
      const bak = bakeryList[idx % bakeryList.length];

      const onlineTotal = cof.pricePerDay + tea.pricePerDay;
      const oId = `ORD-${1000 + seq++}`;
      orders.push({
        id: oId,
        source: idx % 2 === 0 ? 'online' : 'pos',
        isWalkIn: idx % 2 !== 0,
        status: 'completed',
        paymentStatus: 'paid',
        branchId: 'trust',
        customerName: `ลูกค้า Trust ${idx + 1}`,
        startDate: dBE,
        pickupDate: dBE,
        createdAt: `${dCE}T10:${pad2((idx * 7) % 55)}:00`,
        total: onlineTotal,
        deposit: 0,
        amountPaid: onlineTotal,
        balance: 0,
        items: [
          { equipmentId: cof.id, name: cof.name, category: cof.category, quantity: 1, pricePerDay: cof.pricePerDay },
          { equipmentId: tea.id, name: tea.name, category: tea.category, quantity: 1, pricePerDay: tea.pricePerDay }
        ]
      });

      const posTotal = soda.pricePerDay + (idx % 3 === 0 ? bak.pricePerDay : 0);
      const pId = `POS-${2000 + seq++}`;
      const posItems = [
        { equipmentId: soda.id, name: soda.name, category: soda.category, quantity: 1, pricePerDay: soda.pricePerDay }
      ];
      if (idx % 3 === 0) {
        posItems.push({ equipmentId: bak.id, name: bak.name, category: bak.category, quantity: 1, pricePerDay: bak.pricePerDay });
      }
      orders.push({
        id: pId,
        source: 'pos',
        isWalkIn: true,
        status: 'completed',
        paymentStatus: 'paid',
        branchId: 'trust',
        customerName: `หน้าร้าน ${idx + 1}`,
        startDate: dBE,
        pickupDate: dBE,
        createdAt: `${dCE}T14:${pad2((idx * 11) % 50)}:00`,
        total: posTotal,
        deposit: 0,
        amountPaid: posTotal,
        balance: 0,
        items: posItems
      });

      accounting.push({
        id: `TX-POS-${oId}`,
        orderId: oId,
        type: 'income',
        source: idx % 2 === 0 ? 'online' : 'pos',
        category: idx % 2 === 0 ? 'ยอดขายออนไลน์ (รับหน้าร้าน)' : 'ยอดขายหน้าร้าน (POS)',
        description: `${cof.name} & ${tea.name}`,
        date: dCE,
        createdAt: `${dCE}T10:20:00`,
        branchId: 'trust',
        amount: onlineTotal
      });

      accounting.push({
        id: `TX-POS-${pId}`,
        orderId: pId,
        type: 'income',
        source: 'pos',
        category: 'ยอดขายหน้าร้าน (POS)',
        description: soda.name,
        date: dCE,
        createdAt: `${dCE}T14:25:00`,
        branchId: 'trust',
        amount: posTotal
      });

      if (idx === 0 || idx % 2 === 1) {
        accounting.push({
          id: `ACC-EXP-${idx}`,
          type: 'expense',
          category: idx === 0 ? 'ซื้อวัตถุดิบ (รวม)' : (idx % 3 === 0 ? 'ซื้อพาชนะ / บรรจุภัณฑ์ (รวม)' : 'ค่าน้ำ-ไฟ (รวม)'),
          description: idx === 0 ? 'ซื้อเมล็ดกาแฟและนมสด' : 'ค่าใช้จ่ายประจำร้านกาแฟ',
          date: dCE,
          createdAt: `${dCE}T17:10:00`,
          branchId: 'trust',
          amount: idx === 0 ? 1800 : 320 + ((idx * 140) % 750)
        });
      }
    }

    const todayCE = `${ceY}-${pad2(ceM)}-${pad2(todayDom)}`;
    const todayBE = `${beY}-${pad2(ceM)}-${pad2(todayDom)}`;
    [10, 12, 15, 18].forEach((hr, hIdx) => {
      const cof = coffeeList[hIdx % coffeeList.length];
      const tdId = `ORD-TD-${hIdx + 1}`;
      orders.push({
        id: tdId,
        source: hIdx % 2 === 0 ? 'pos' : 'online',
        isWalkIn: hIdx % 2 === 0,
        status: 'completed',
        paymentStatus: 'paid',
        branchId: 'trust',
        customerName: `ลูกค้าวันนี้ ${hIdx + 1}`,
        startDate: todayBE,
        pickupDate: todayBE,
        createdAt: `${todayCE}T${pad2(hr)}:20:00`,
        total: cof.pricePerDay + 70,
        deposit: 0,
        amountPaid: cof.pricePerDay + 70,
        balance: 0,
        items: [
          { equipmentId: cof.id, name: cof.name, category: cof.category, quantity: 1, pricePerDay: cof.pricePerDay },
          { equipmentId: 'eq-cafe-8', name: 'สตรอว์เบอร์รีโซดา (Strawberry Soda)', category: 'เมนู Soda', quantity: 1, pricePerDay: 70 }
        ]
      });
      accounting.push({
        id: `TX-POS-${tdId}`,
        orderId: tdId,
        type: 'income',
        source: hIdx % 2 === 0 ? 'pos' : 'online',
        category: hIdx % 2 === 0 ? 'ยอดขายหน้าร้าน (POS)' : 'ยอดขายออนไลน์ (รับหน้าร้าน)',
        description: cof.name,
        date: todayCE,
        createdAt: `${todayCE}T${pad2(hr)}:20:00`,
        branchId: 'trust',
        amount: cof.pricePerDay + 70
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

function _resolveActiveBranchFilter(db) {
  const branches = (db && Array.isArray(db.branches)) ? db.branches : [];
  if (branches.length <= 1) {
    if (currentBranchFilter) {
      currentBranchFilter = '';
      try { localStorage.removeItem('overview_kit_branch'); } catch (_) {}
    }
    return '';
  }
  return currentBranchFilter;
}

function filteredOrders(db) {
  const bid = _resolveActiveBranchFilter(db);
  const hasIso = typeof window.ckHasIsolatedBranches === 'function' && window.ckHasIsolatedBranches();
  const scopeFn = typeof window.ckIsBranchAllowedInCurrentScope === 'function' ? window.ckIsBranchAllowedInCurrentScope : null;
  return bid
    ? db.orders.filter(o => o.branchId === bid)
    : (hasIso && scopeFn ? db.orders.filter(o => !o.branchId || scopeFn(o.branchId)) : db.orders);
}
function filteredEquipment(db) {
  const bid = _resolveActiveBranchFilter(db);
  const hasIso = typeof window.ckHasIsolatedBranches === 'function' && window.ckHasIsolatedBranches();
  const scopeFn = typeof window.ckIsBranchAllowedInCurrentScope === 'function' ? window.ckIsBranchAllowedInCurrentScope : null;
  const isPhysical = typeof window.ckIsPhysicalStockEq === 'function'
    ? window.ckIsPhysicalStockEq
    : (e => Boolean(e && !e.isBundle));
  const getSnBr = typeof window.ckGetSnBranch === 'function'
    ? window.ckGetSnBranch
    : ((e, sn) => (sn && (sn.currentBranchId || sn.branchId)) || (e && e.branchId) || ((db && db.branches && db.branches[0]?.id) || 'trust'));

  return (db.equipment || []).reduce((acc, e) => {
    if (!isPhysical(e)) return acc;
    const sns = Array.isArray(e.serialNumbers) ? e.serialNumbers : [];
    if (bid) {
      const matchingSNs = sns.filter(sn => getSnBr(e, sn) === bid);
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
  const effBranchId = branches.length <= 1 ? '' : (branchId || '');
  const key = `${effBranchId || '__ALL__'}`;
  const aLen = accounting.length;
  const oLen = orders.length;
  const sig = `${oLen}|${aLen}|${aLen ? (accounting[0]?.id + ':' + accounting[aLen - 1]?.id + ':' + (accounting[aLen - 1]?.amount || 0)) : ''}`;
  const cached = _ovNormEventsCache.get(key);
  if (cached && cached.sig === sig && cached.ordersRef === orders && cached.accRef === accounting) {
    return cached.events;
  }

  let deletedDepTs = [];
  try {
    const loc = JSON.parse(localStorage.getItem('pos_deleted_cash_ids') || '[]');
    if (Array.isArray(loc)) {
      deletedDepTs = loc
        .map(did => {
          const m = String(did || '').match(/^dep_[^_]+_(\d+)(?:_|$)/);
          return m ? Number(m[1]) : null;
        })
        .filter(n => Number.isFinite(n));
    }
  } catch (_) {}
  const isOrphanDepRow = (row) => {
    if (!row || !deletedDepTs.length) return false;
    const m = String(row.id || '').match(/^tx_dep_(?:out|in|fee)_(\d+)/);
    return !!(m && deletedDepTs.some(dts => Math.abs(Number(m[1]) - dts) <= 10));
  };
  const isInternalDepRow = (row) => {
    if (!row) return false;
    const rid = String(row.id || '');
    return Boolean(
      row.isDeposit ||
      row.isInternalTransfer ||
      row.category === 'ขึ้นเงินโอน' ||
      rid.startsWith('tx_dep_out_') ||
      rid.startsWith('tx_dep_in_')
    );
  };

  const orderById = new Map();
  for (let i = 0; i < oLen; i++) {
    const o = orders[i];
    if (o && o.id) orderById.set(o.id, o);
  }
  const branchNameById = new Map(branches.map(b => [b.id, b.name || b.shortName || b.id]));
  const loggedMap = _getFastLoggedIncomeMap(orders, accounting);
  const events = [];

  // 1. Accounting Ledger Entries (aligned 100% with Transactions & DailySummary: skip isAuditLog, excludeFromTotals & internal ขึ้นเงินโอน)
  for (let i = 0; i < aLen; i++) {
    const a = accounting[i];
    if (!a || a.isAuditLog || a.excludeFromTotals || isOrphanDepRow(a) || isInternalDepRow(a)) continue;
    if (effBranchId && a.branchId !== effBranchId) continue;
    const type = a.dir === 'out' ? 'expense' : (a.dir === 'in' ? 'income' : (a.type || 'income'));
    if (type !== 'income' && type !== 'deposit' && type !== 'expense') continue;

    const id = String(a.id || '');
    const rawDesc = String(a.description || a.desc || a.item || '');
    if (type === 'income' || type === 'deposit') {
      const orderId = a.orderId || (id.startsWith('TX-') ? (id.match(/(?:ORD|MS)-[A-Za-z0-9_-]+/) || [''])[0] : (rawDesc.match(/(?:ORD|MS)-[A-Za-z0-9_-]+/) || [''])[0]);
      if (orderId) {
        const matched = orderById.get(orderId);
        if (matched) {
          if (matched.status === 'rejected' || matched.status === 'cancelled_timeout') continue;
          if (matched.status === 'cancelled_admin' && !matched.depositSeized && !id.startsWith('TX-CANCEL-')) continue;
        }
      }
    }

    const ceDateStr = _ovToCEStr(a.date || a.createdAt);
    if (!ceDateStr) continue;
    const dateStr = _ovCeToBeStr(ceDateStr);
    const amt = Number(a.amount || 0);
    if (!amt) continue;

    const isPos = id.startsWith('TX-POS-') || id.startsWith('TX-POS') || a.source === 'pos' || a.sourceType === 'pos_order';
    const isOrder = !isPos && (id.startsWith('TX-ONL-') || id.startsWith('TX-DLV-') || id.startsWith('TX-DEP-') || id.startsWith('TX-PKP-') || id.startsWith('TX-RTN-') || id.startsWith('TX-ADJ-') || id.startsWith('TX-CANCEL-') || !!a.orderId);
    const channel = isPos ? 'pos' : (isOrder ? 'orders' : 'manual');
    const category = a.category || (type === 'expense' ? 'รายจ่าย-ทั่วไป' : 'รายรับ-ทั่วไป');
    const searchBlob = [id, rawDesc, category, a.customerName, a.customer, a.employeeName, a.employee, a.orderId, branchNameById.get(a.branchId) || '']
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
      customer: a.customerName || a.customer || '',
      branchId: a.branchId || '',
      searchBlob
    });
  }

  // 2. Paid Order Revenue fallback (O(1) loggedMap lookup, 0 overlap with accounting)
  for (let i = 0; i < oLen; i++) {
    const o = orders[i];
    if (!o || (effBranchId && o.branchId !== effBranchId)) continue;
    const rev = _fastComputeOrderRevenue(o, loggedMap, accounting);
    if (!(rev > 0)) continue;
    const ceDateStr = _ovToCEStr(o.createdAt || o.startDate || o.createdDate);
    if (!ceDateStr) continue;
    const dateStr = _ovCeToBeStr(ceDateStr);
    const isPosOrder = String(o.id || '').startsWith('ORD-POS-') || o.source === 'pos';
    const isDlvOrder = o.source === 'delivery';
    const channel = isPosOrder ? 'pos' : 'orders';
    const category = o.status === 'cancelled_admin'
      ? 'ยกเลิกบิล / คืนเงิน'
      : (isPosOrder ? 'ยอดขายหน้าร้าน (POS)' : (isDlvOrder ? 'ยอดขายเดลิเวอรี่ (Grab / Shopee / LINE MAN)' : 'ยอดขายออนไลน์ (รับหน้าร้าน)'));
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
  return `<span style="color:${up ? '#16a34a' : '#dc2626'};font-weight:700">${arrow} ${Math.abs(pct).toFixed(0)}%</span> ${compareLabel}`;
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
  const tipNetEl = document.getElementById('rev-tip-net');
  if (tipNetEl) {
    tipNetEl.textContent = `${s.net < 0 ? '-' : ''}${formatMoney(Math.abs(s.net))}`;
    tipNetEl.style.color = s.net < 0 ? '#dc2626' : '#16a34a';
  }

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
        ? series.topIncomeCats.map(([c, v]) => `<div style="display:flex;justify-content:space-between;gap:8px"><span>${escHtml(c)}</span><b style="color:#16a34a">+${formatMoney(v)}</b></div>`).join('')
        : '<div style="color:#94a3b8">ไม่มีรายรับในช่วงนี้</div>';
      const expHtml = series.topExpenseCats.length
        ? series.topExpenseCats.map(([c, v]) => `<div style="display:flex;justify-content:space-between;gap:8px"><span>${escHtml(c)}</span><b style="color:#dc2626">-${formatMoney(v)}</b></div>`).join('')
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

  // Footer 3-column summary values (Green = Profit / Red = Expense / Black = Revenue / Blue = Average)
  const ftNetEl = document.getElementById('rev-ft-net');
  if (ftNetEl) {
    ftNetEl.textContent = `${series.totalNet < 0 ? '-' : ''}${formatMoney(Math.abs(series.totalNet))}`;
    ftNetEl.style.color = series.totalNet < 0 ? '#dc2626' : '#16a34a';
  }
  const ftNetAvgEl = document.getElementById('rev-ft-net-avg');
  if (ftNetAvgEl) {
    ftNetAvgEl.textContent = `เฉลี่ย ${series.avgNet < 0 ? '-' : ''}${formatMoney(Math.abs(series.avgNet))}/${unit}`;
    ftNetAvgEl.style.color = '#0284c7';
  }
  const ftExpEl = document.getElementById('rev-ft-exp');
  if (ftExpEl) {
    ftExpEl.textContent = formatMoney(series.totalExpense);
    ftExpEl.style.color = '#dc2626';
  }
  const ftExpAvgEl = document.getElementById('rev-ft-exp-avg');
  if (ftExpAvgEl) {
    ftExpAvgEl.textContent = `เฉลี่ย ${formatMoney(series.avgExpense)}/${unit}`;
    ftExpAvgEl.style.color = '#0284c7';
  }
  const ftIncEl = document.getElementById('rev-ft-inc');
  if (ftIncEl) {
    ftIncEl.textContent = formatMoney(series.totalIncome);
    ftIncEl.style.color = '#0f172a';
  }
  const ftIncAvgEl = document.getElementById('rev-ft-inc-avg');
  if (ftIncAvgEl) {
    ftIncAvgEl.textContent = `เฉลี่ย ${formatMoney(series.avgIncome)}/${unit}`;
    ftIncAvgEl.style.color = '#0284c7';
  }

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
          borderColor: '#0f172a',
          backgroundColor: makeGrad('rgba(15, 23, 42, 0.16)', 'rgba(15, 23, 42, 0.0)'),
          borderWidth: 2.6,
          tension: 0.44,
          fill: true,
          pointRadius: (c) => (c.dataIndex === peakInc && incData[peakInc] > 0 ? 5 : 0),
          pointBackgroundColor: '#ffffff',
          pointBorderColor: '#0f172a',
          pointBorderWidth: 2.8,
          pointHoverRadius: 6,
          hidden: !_revSeriesVisibility[0]
        },
        {
          label: 'กำไรสุทธิ',
          data: netData,
          borderColor: '#16a34a',
          backgroundColor: makeGrad('rgba(22, 163, 74, 0.18)', 'rgba(22, 163, 74, 0.0)'),
          borderWidth: 2.6,
          tension: 0.44,
          fill: true,
          pointRadius: (c) => (c.dataIndex === peakNet && netData[peakNet] !== 0 ? 5 : 0),
          pointBackgroundColor: '#ffffff',
          pointBorderColor: '#16a34a',
          pointBorderWidth: 2.8,
          pointHoverRadius: 6,
          hidden: !_revSeriesVisibility[1]
        },
        {
          label: 'รายจ่ายรวม',
          data: expData,
          borderColor: '#dc2626',
          backgroundColor: makeGrad('rgba(220, 38, 38, 0.18)', 'rgba(220, 38, 38, 0.0)'),
          borderWidth: 2.6,
          tension: 0.44,
          fill: true,
          pointRadius: (c) => (c.dataIndex === peakExp && expData[peakExp] > 0 ? 5 : 0),
          pointBackgroundColor: '#ffffff',
          pointBorderColor: '#dc2626',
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
    return `<div class="pastel-empty-row">ไม่มีออร์เดอร์ในช่วงเวลานี้</div>`;
  }
  const medals = ['🥇', '🥈', '🥉'];
  const rowsHtml = top10.map((item, idx) => {
    const isGold = idx === 0;
    const badge = idx < 3 ? `<span>${medals[idx]}</span>` : '';
    return `
      <div class="pastel-rank-row${isGold ? ' is-gold' : ''}" title="${escHtml(item.name)} · สั่งทั้งหมด ${Number(item.count || 0).toLocaleString('th-TH')} แก้ว/รายการ">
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
        <div class="pastel-rank-row is-low" title="${escHtml(item.name)} · สั่งทั้งหมด ${Number(item.count || 0).toLocaleString('th-TH')} แก้ว/รายการ">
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
  const bid = _resolveActiveBranchFilter(db);
  const allOrders = (db && db.orders) || [];
  const allEquipment = (db && db.equipment) || [];
  const allAccounting = (db && db.accounting) || [];
  const orders = bid ? allOrders.filter(o => o.branchId === bid) : filteredOrders(db);
  const hasIso = typeof window.ckHasIsolatedBranches === 'function' && window.ckHasIsolatedBranches();
  const scopeFn = typeof window.ckIsBranchAllowedInCurrentScope === 'function' ? window.ckIsBranchAllowedInCurrentScope : null;
  const accounting = bid
    ? allAccounting.filter(a => a.branchId === bid)
    : (hasIso && scopeFn ? allAccounting.filter(a => !a.branchId || scopeFn(a.branchId)) : allAccounting);

  const eqById = new Map();
  for (let i = 0; i < allEquipment.length; i++) {
    const e = allEquipment[i];
    if (e && e.id) eqById.set(e.id, e);
  }

  let deletedDepTs = [];
  try {
    const loc = JSON.parse(localStorage.getItem('pos_deleted_cash_ids') || '[]');
    if (Array.isArray(loc)) {
      deletedDepTs = loc
        .map(did => {
          const m = String(did || '').match(/^dep_[^_]+_(\d+)(?:_|$)/);
          return m ? Number(m[1]) : null;
        })
        .filter(n => Number.isFinite(n));
    }
  } catch (_) {}
  const isInternalOrDeletedAcc = (a) => {
    if (!a) return true;
    const aid = String(a.id || '');
    if (a.isDeposit || a.isInternalTransfer || a.category === 'ขึ้นเงินโอน' || aid.startsWith('tx_dep_out_') || aid.startsWith('tx_dep_in_')) {
      return true;
    }
    const m = aid.match(/^tx_dep_(?:out|in|fee)_(\d+)/);
    return !!(m && deletedDepTs.some(dts => Math.abs(Number(m[1]) - dts) <= 10));
  };

  const bounds = getOvDateBounds();
  function inOvWindow(rawDate) {
    const ymd = _ovToCEStr(rawDate);
    if (!ymd) return false;
    if (bounds.mode === 'all') return true;
    return ymd >= bounds.startStr && ymd <= bounds.endStr;
  }

  // Valid paid orders for Trust Café product utilization & category breakdown (includes ALL workflow stages if paid)
  const CANCELLED_ORDER_STATUS = new Set(['rejected', 'cancelled_timeout', 'cancelled_admin', 'cancelled']);
  const ordersWindow = [];
  const loggedPaidOrderIds = new Set();
  for (let i = 0; i < orders.length; i++) {
    const o = orders[i];
    if (!o || CANCELLED_ORDER_STATUS.has(o.status) || o.excludeFromAccounting || o.paymentStatus === 'unpaid' || o.paymentStatus === 'refunded') continue;
    const dCE = _ovToCEStr(o.createdAt || o.startDate || o.date || o.pickupDate);
    if (!dCE) continue;
    if (bounds.mode !== 'all' && (dCE < bounds.startStr || dCE > bounds.endStr)) continue;
    ordersWindow.push({ o, dCE });
    if (o.id) loggedPaidOrderIds.add(String(o.id));
  }

  const cameraMap = Object.create(null); // Slot 1: กาแฟ (Coffee)
  const lensMap = Object.create(null);   // Slot 2: ชา & มัทฉะ (Tea)
  const accMap = Object.create(null);    // Slot 3: โซดา & นอนกาแฟ (Soda / Non-coffee / Cocoa)
  const softboxMap = Object.create(null);// Slot 4: ขนม/โทสต์ & อาหาร (Bakery & Food)
  const camDayCounts = [0, 0, 0, 0, 0, 0, 0];
  const lensDayCounts = [0, 0, 0, 0, 0, 0, 0];
  const accAllDayCounts = [0, 0, 0, 0, 0, 0, 0];
  const bakeryFoodDayCounts = [0, 0, 0, 0, 0, 0, 0];
  const catSummaryBuckets = Object.create(null);
  const dayNames = ['วันอาทิตย์', 'วันจันทร์', 'วันอังคาร', 'วันพุธ', 'วันพฤหัสบดี', 'วันศุกร์', 'วันเสาร์'];
  const dayShortNames = ['อา.', 'จ.', 'อ.', 'พ.', 'พฤ.', 'ศ.', 'ส.'];

  function categorizeItem(item) {
    const eq = eqById.get(item.equipmentId || item.id) || {};
    const rawCat = String(item.category || eq.category || '').trim();
    const cat = rawCat.toLowerCase();
    const name = (item.equipmentName || item.name || eq.name || '').trim();
    const nameLower = name.toLowerCase();

    if ((cat.includes('กาแฟ') && !cat.includes('นอนกาแฟ') && !cat.includes('นนกาเฟ')) || cat.includes('coffee') ||
        nameLower.includes('espresso') || (nameLower.includes('latte') && !nameLower.includes('matcha') && !nameLower.includes('มัทฉะ')) ||
        nameLower.includes('americano') || nameLower.includes('cappuccino') || nameLower.includes('mocha') ||
        nameLower.includes('เอสเปรสโซ่') || nameLower.includes('คาปูชิโน่') || nameLower.includes('อเมริกาโน่') || nameLower.includes('มอคค่า') ||
        (nameLower.includes('ลาเต้') && !nameLower.includes('มัทฉะ') && !nameLower.includes('ชา'))) {
      return { type: 'coffee', rawCat: rawCat || 'เมนูกาแฟ', name, eq };
    }
    if (cat.includes('ชา') || cat.includes('tea') || cat.includes('matcha') ||
        nameLower.includes('ชา') || nameLower.includes('มัทฉะ') || nameLower.includes('matcha') || nameLower.includes('tea')) {
      return { type: 'tea', rawCat: rawCat || 'เมนู ชา', name, eq };
    }
    if (cat.includes('อาหาร') || cat.includes('food') || cat.includes('ขนม') || cat.includes('โทสต์') || cat.includes('toast') || cat.includes('bakery') ||
        nameLower.includes('ข้าว') || nameLower.includes('กะเพรา') || nameLower.includes('สปาเก็ตตี้') || nameLower.includes('spaghetti') ||
        nameLower.includes('steak') || nameLower.includes('โทสต์') || nameLower.includes('toast') || nameLower.includes('เค้ก') ||
        nameLower.includes('croissant') || nameLower.includes('ครัวซองต์')) {
      return { type: 'bakeryFood', rawCat: rawCat || (nameLower.includes('ข้าว') || nameLower.includes('กะเพรา') || nameLower.includes('สปาเก็ตตี้') ? 'เมนูอาหาร' : 'เมนู ขนม/โทสต์'), name, eq };
    }
    return { type: 'soda', rawCat: rawCat || 'โซดา & นอนกาแฟ', name, eq };
  }

  const pushMenuStat = (type, rawCat, name, qty, rev, orderDow) => {
    const targetMap = type === 'coffee'
      ? cameraMap
      : (type === 'tea' ? lensMap : (type === 'bakeryFood' ? softboxMap : accMap));
    if (name) {
      if (!targetMap[name]) targetMap[name] = { name, count: 0, revenue: 0 };
      targetMap[name].count += qty;
      targetMap[name].revenue += rev;
    }
    if (orderDow >= 0) {
      if (type === 'coffee') camDayCounts[orderDow] += qty;
      else if (type === 'tea') lensDayCounts[orderDow] += qty;
      else if (type === 'bakeryFood') bakeryFoodDayCounts[orderDow] += qty;
      else accAllDayCounts[orderDow] += qty;
    }
    if (type === 'soda' || type === 'bakeryFood') {
      const catBucketKey = rawCat || (type === 'bakeryFood' ? 'ขนม/โทสต์ & อาหาร' : 'โซดา & นอนกาแฟ');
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
  };

  let itemRentalCount = 0;

  for (let i = 0; i < ordersWindow.length; i++) {
    const { o, dCE } = ordersWindow[i];
    const parts = dCE.split('-').map(Number);
    let orderDow = -1;
    if (parts.length === 3 && parts[0] && parts[1] && parts[2]) {
      orderDow = new Date(parts[0], parts[1] - 1, parts[2]).getDay();
    }

    const items = Array.isArray(o.items) ? o.items : [];
    const orderTotal = Number(o.total || 0);
    if (!items.length && orderTotal > 0) {
      const cat = o.source === 'online' ? 'ยอดขายออนไลน์ (รับหน้าร้าน)' : 'ยอดขายหน้าร้าน (POS)';
      const fallbackInfo = categorizeItem({ name: o.customerName ? `บิล ${o.customerName}` : cat, category: cat });
      itemRentalCount += 1;
      pushMenuStat(fallbackInfo.type, fallbackInfo.rawCat, fallbackInfo.name, 1, orderTotal, orderDow);
      continue;
    }

    let rawItemsSum = 0;
    const itemEntries = [];
    for (let j = 0; j < items.length; j++) {
      const it = items[j];
      if (!it) continue;
      const info = categorizeItem(it);
      const qty = Math.max(1, Number(it.quantity ?? it.qty ?? 1));
      const unitPrice = Number(it.price ?? it.unitPrice ?? it.pricePerDay ?? info.eq.pricePerDay ?? info.eq.price ?? 0);
      const lineTotal = (Number(it.total) > 0) ? Number(it.total) : Math.max(0, unitPrice * qty);
      rawItemsSum += lineTotal;
      itemEntries.push({ ...info, qty, lineTotal });
    }
    const scaleRatio = (orderTotal > 0 && rawItemsSum > 0 && Math.abs(orderTotal - rawItemsSum) > 0.01)
      ? (orderTotal / rawItemsSum)
      : 1;

    itemEntries.forEach(entry => {
      itemRentalCount += entry.qty;
      pushMenuStat(entry.type, entry.rawCat, entry.name, entry.qty, entry.lineTotal * scaleRatio, orderDow);
    });
  }

  // Fold manual non-order income entries into Café Category Cards & Donut so sums align with Ledger
  for (let i = 0; i < accounting.length; i++) {
    const a = accounting[i];
    if (!a || a.isAuditLog || a.excludeFromTotals || isInternalOrDeletedAcc(a)) continue;
    const type = a.dir === 'out' ? 'expense' : (a.dir === 'in' ? 'income' : (a.type || 'income'));
    if (type !== 'income') continue;
    const aid = String(a.id || '');
    const oid = a.orderId ? String(a.orderId) : '';
    if (oid && loggedPaidOrderIds.has(oid)) continue;
    if (aid.startsWith('TX-POS-') || aid.startsWith('TX-ONL-') || aid.startsWith('TX-DLV-')) continue;
    const dCE = _ovToCEStr(a.date || a.createdAt);
    if (!dCE || (bounds.mode !== 'all' && (dCE < bounds.startStr || dCE > bounds.endStr))) continue;

    const parts = dCE.split('-').map(Number);
    const dow = (parts.length === 3 && parts[0] && parts[1] && parts[2])
      ? new Date(parts[0], parts[1] - 1, parts[2]).getDay()
      : -1;
    const amt = Number(a.amount || 0);
    if (!(amt > 0)) continue;
    const itemName = String(a.description || a.item || a.category || 'รายรับหน้าร้าน').trim();
    const info = categorizeItem({ name: itemName, category: a.category || 'โซดา & นอนกาแฟ' });
    pushMenuStat(info.type, info.rawCat, itemName, 1, amt, dow);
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

  // Dropdown Card 3 Summary: Soda / Non-Coffee drinks (optionally drillable per drink/bakery category)
  const accCatSet = new Set();
  Object.keys(catSummaryBuckets).forEach(k => accCatSet.add(k));
  const accSummaryOptions = Array.from(accCatSet).sort((a, b) => a.localeCompare(b, 'th'));

  const accCatSummaries = Object.create(null);
  accCatSummaries['__all_acc__'] = {
    label: 'โซดา & นอนกาแฟ (ทั้งหมด)',
    count: accStats.totalCount,
    revenue: Math.round(accStats.totalRev),
    topByCount: accStats.topByCount,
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
  const photoCount = softboxStats.totalCount;
  const photoRevenue = totalSoftboxRev;

  // 7-day ranking specifically for Bakery/Toast & Food (Summary Card 4)
  const dayRanks = bakeryFoodDayCounts.map((cnt, dayIdx) => ({
    dayIdx,
    name: dayNames[dayIdx],
    shortName: dayShortNames[dayIdx],
    count: cnt
  })).sort((a, b) => (b.count !== a.count ? b.count - a.count : a.dayIdx - b.dayIdx));

  // Unified Accounting Integration for Hero + Time-Series Spline
  const allFinancialEvents = collectNormalizedFinancialEvents(db, bid);
  const eventsInPeriod = allFinancialEvents.filter(ev => bounds.mode === 'all' ? true : (ev.ceDateStr >= bounds.startStr && ev.ceDateStr <= bounds.endStr));

  let accIncomeTotal = 0;
  let accExpenseTotal = 0;
  let accServiceIncome = 0;
  let accRentalIncome = 0;
  let accIncomeCount = 0;

  const isServiceEv = (ev) => {
    const c = (ev.category || '').toLowerCase();
    const d = (ev.desc || '').toLowerCase();
    if (ev.channel === 'orders' || c.includes('ออนไลน์') || c.includes('เดลิเวอรี่') || d.includes('สั่งออนไลน์')) return true;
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
    const hb = getShopHoursBounds(db, bid, seenHours);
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
  const totalVolumeAll = accIncomeCount > 0 ? accIncomeCount : ordersWindow.length;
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
      topByCount: softboxStats.topByCount,
      topPackage: softboxStats.topByCount
        ? `สั่งบ่อยสุด: ${softboxStats.topByCount.name} (${softboxStats.topByCount.count} ชิ้น/จาน)`
        : 'ไม่มีออร์เดอร์ในช่วงเวลานี้'
    },
    dayStats: {
      most: dayRanks[0],
      second: dayRanks[1],
      least: dayRanks[dayRanks.length - 1],
      allDays: dayRanks,
      rawCounts: bakeryFoodDayCounts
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

function _renderSevenDayListAndSpark(listEl, svgEl, dayStatsObj, isLightCard = false) {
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
      const fill = isLightCard
        ? (c === maxC && c > 0 ? '#16a34a' : (c > 0 ? 'rgba(15,23,42,0.65)' : 'rgba(15,23,42,0.18)'))
        : (c === maxC && c > 0 ? '#4ade80' : (c > 0 ? 'rgba(255,255,255,0.68)' : 'rgba(255,255,255,0.28)'));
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
  if (elTitle) elTitle.textContent = summary.label === 'โซดา & นอนกาแฟ (ทั้งหมด)' ? 'โซดา & นอนกาแฟ' : summary.label;
  if (elDisp) elDisp.textContent = `${Number(summary.count || 0).toLocaleString('th-TH')} รายการ • ฿${Number(summary.revenue || 0).toLocaleString('th-TH')}`;
  if (elSub) {
    elSub.textContent = summary.topByCount
      ? `สั่งบ่อยสุด: ${summary.topByCount.name} (${summary.topByCount.count} แก้ว/ครั้ง)`
      : 'ไม่มีออร์เดอร์ในช่วงเวลานี้';
  }
  _renderSevenDayListAndSpark(
    document.getElementById('acc-seven-day-list'),
    document.getElementById('sparkline-acc-7days-svg'),
    summary.dayStats,
    true
  );
}

let _lastOvReconciliation = null;

function updateOvReconciliationUI(bounds, statsSummary) {
  if (!global.MalaFinanceKit || typeof global.MalaFinanceKit.reconcileOverviewWithLedger !== 'function') return null;
  const db = getDB();
  const effBid = _resolveActiveBranchFilter(db);
  const res = global.MalaFinanceKit.reconcileOverviewWithLedger(
    bounds.mode === 'all' ? '' : bounds.startStr,
    bounds.mode === 'all' ? '' : bounds.endStr,
    effBid,
    statsSummary
  );
  _lastOvReconciliation = res;

  const barEl = document.getElementById('ov-sync-reconcile-bar');
  const titleEl = document.getElementById('ov-reconcile-title');
  const subEl = document.getElementById('ov-reconcile-sub');
  const btnLbl = document.getElementById('ov-reconcile-btn-lbl');

  if (barEl && titleEl && subEl) {
    barEl.classList.toggle('is-synced', !!res.matched);
    barEl.classList.toggle('is-mismatch', !res.matched);

    if (res.matched) {
      titleEl.textContent = `✓ ซิงค์ตรงกัน 100% (รายรับ-จ่าย · สรุปรายวัน · ภาพรวม) — ตรวจเมื่อ ${res.checkedAt}`;
      const extraNotes = [];
      if (res.unpaidPendingCount > 0) extraNotes.push(`แยกออร์เดอร์รอชำระ ${res.unpaidPendingCount} รายการ (฿${res.unpaidPendingTotal.toLocaleString('th-TH')})`);
      if (res.internalTransferCount > 0) extraNotes.push(`แยกขึ้นเงินโอน ${res.internalTransferCount} รายการ`);
      const netPrefix = res.ledgerNet < 0 ? '-฿' : '฿';
      subEl.textContent = `รับรวม ฿${res.ledgerIn.toLocaleString('th-TH')} · จ่ายรวม ฿${res.ledgerOut.toLocaleString('th-TH')} · สุทธิ ${netPrefix}${Math.abs(res.ledgerNet).toLocaleString('th-TH')} (${res.ledgerCount} รายการ)` + (extraNotes.length ? ` · ${extraNotes.join(' · ')}` : '');
      if (btnLbl) btnLbl.textContent = 'ดูผลเทียบ 3 หน้า';
    } else {
      titleEl.textContent = `⚠ พบข้อมูลไม่ตรงกัน ${res.anomalies.length} จุด — กดดูรายละเอียดเพื่อตรวจสอบรายการตกหล่น`;
      subEl.textContent = res.anomalies.slice(0, 2).map(a => `${a.title}: ${a.detail}`).join(' | ');
      if (btnLbl) btnLbl.textContent = `ตรวจจุดไม่ตรง (${res.anomalies.length})`;
    }
  }
  return res;
}

function openOvSyncAuditModal() {
  if (typeof document === 'undefined') return;
  const stats = _lastOverviewStats || computePastelOverviewStats(getDB(), _overviewDaysRange);
  const rec = _lastOvReconciliation || updateOvReconciliationUI(stats.bounds, stats.summary);
  if (!rec) return;

  const old = document.getElementById('ov-sync-audit-modal');
  if (old) old.remove();

  const modal = document.createElement('div');
  modal.id = 'ov-sync-audit-modal';
  modal.style.cssText = 'position:fixed;inset:0;z-index:100025;background:rgba(15,23,42,0.58);display:flex;align-items:center;justify-content:center;padding:16px;font-family:Prompt,Noto Sans Thai,sans-serif;backdrop-filter:blur(4px)';

  const badgeHtml = rec.matched
    ? '<span style="display:inline-flex;align-items:center;gap:6px;background:#dcfce7;color:#166534;padding:4px 12px;border-radius:999px;font-size:12px;font-weight:800"><i class="bi bi-check-circle-fill"></i> ข้อมูลตรงกัน 100%</span>'
    : '<span style="display:inline-flex;align-items:center;gap:6px;background:#fee2e2;color:#991b1b;padding:4px 12px;border-radius:999px;font-size:12px;font-weight:800"><i class="bi bi-exclamation-triangle-fill"></i> พบจุดที่ไม่ตรงกัน</span>';

  const anomalyHtml = rec.anomalies.length === 0
    ? '<div style="padding:14px;border-radius:12px;background:#f0fdf4;border:1px solid #bbf7d0;color:#166534;font-size:12.5px;font-weight:700">✓ ไม่พบรายการตกหล่น วันที่ผิดรูปแบบ หรือยอดคลาดเคลื่อนระหว่างหน้าบันทึกรายการ สรุปรายวัน และหน้าภาพรวม</div>'
    : rec.anomalies.map(a => `<div style="padding:10px 12px;border-radius:10px;background:#fef2f2;border:1px solid #fecaca;margin-bottom:8px"><div style="font-size:12.5px;font-weight:800;color:#991b1b">${escHtml(a.title)}</div><div style="font-size:12px;color:#7f1d1d;margin-top:2px">${escHtml(a.detail)}</div></div>`).join('');

  modal.innerHTML = `
    <div style="background:#ffffff;border-radius:20px;max-width:620px;width:100%;max-height:90vh;overflow:auto;box-shadow:0 24px 60px rgba(0,0,0,0.3);border:1.5px solid #e2e8f0">
      <div style="display:flex;align-items:center;justify-content:space-between;padding:16px 20px;background:#09090b;color:#ffffff">
        <div>
          <div style="font-size:15px;font-weight:800">ตรวจสอบความตรงกัน 3 หน้า (Sync Audit)</div>
          <div style="font-size:11.5px;color:#a1a1aa">รายรับ-จ่าย · สรุปรายวัน · ภาพรวม (${escHtml(stats.bounds.badgeText.replace('ช่วงข้อมูล: ', ''))})</div>
        </div>
        <button type="button" onclick="document.getElementById('ov-sync-audit-modal')?.remove()" style="width:32px;height:32px;border-radius:8px;border:1px solid rgba(255,255,255,0.22);background:rgba(255,255,255,0.1);color:#fff;cursor:pointer;font-size:14px"><i class="bi bi-x-lg"></i></button>
      </div>
      <div style="padding:18px 20px">
        <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;margin-bottom:14px">
          ${badgeHtml}
          <span style="font-size:11.5px;color:#64748b;font-weight:600">ตรวจล่าสุด ${escHtml(rec.checkedAt)}</span>
        </div>
        <div style="border:1.5px solid #e2e8f0;border-radius:14px;overflow:hidden;margin-bottom:14px">
          <table style="width:100%;border-collapse:collapse;font-size:12.5px">
            <thead>
              <tr style="background:#f8fafc;color:#475569;text-align:right">
                <th style="padding:10px 12px;text-align:left">รายการเปรียบเทียบ</th>
                <th style="padding:10px 12px">รายรับ-จ่าย / สรุปรายวัน</th>
                <th style="padding:10px 12px">หน้าภาพรวม</th>
                <th style="padding:10px 12px">ส่วนต่าง</th>
              </tr>
            </thead>
            <tbody>
              <tr style="border-top:1px solid #e2e8f0">
                <td style="padding:10px 12px;font-weight:700;color:#0f172a">รายรับรวม (ชำระแล้ว)</td>
                <td style="padding:10px 12px;text-align:right;font-weight:700">฿${rec.ledgerIn.toLocaleString('th-TH')}</td>
                <td style="padding:10px 12px;text-align:right;font-weight:700">฿${rec.overviewIn.toLocaleString('th-TH')}</td>
                <td style="padding:10px 12px;text-align:right;font-weight:800;color:${Math.abs(rec.diffIn) < 1 ? '#16a34a' : '#dc2626'}">${rec.diffIn === 0 ? 'ตรงกัน (฿0)' : '฿' + rec.diffIn.toLocaleString('th-TH')}</td>
              </tr>
              <tr style="border-top:1px solid #e2e8f0">
                <td style="padding:10px 12px;font-weight:700;color:#dc2626">รายจ่ายรวม</td>
                <td style="padding:10px 12px;text-align:right;font-weight:700;color:#dc2626">฿${rec.ledgerOut.toLocaleString('th-TH')}</td>
                <td style="padding:10px 12px;text-align:right;font-weight:700;color:#dc2626">฿${rec.overviewOut.toLocaleString('th-TH')}</td>
                <td style="padding:10px 12px;text-align:right;font-weight:800;color:${Math.abs(rec.diffOut) < 1 ? '#16a34a' : '#dc2626'}">${rec.diffOut === 0 ? 'ตรงกัน (฿0)' : '฿' + rec.diffOut.toLocaleString('th-TH')}</td>
              </tr>
              <tr style="border-top:1px solid #e2e8f0;background:#f8fafc">
                <td style="padding:10px 12px;font-weight:800;color:#16a34a">กำไรสุทธิ</td>
                <td style="padding:10px 12px;text-align:right;font-weight:800;color:${rec.ledgerNet < 0 ? '#dc2626' : '#16a34a'}">${rec.ledgerNet < 0 ? '-' : ''}฿${Math.abs(rec.ledgerNet).toLocaleString('th-TH')}</td>
                <td style="padding:10px 12px;text-align:right;font-weight:800;color:${rec.overviewNet < 0 ? '#dc2626' : '#16a34a'}">${rec.overviewNet < 0 ? '-' : ''}฿${Math.abs(rec.overviewNet).toLocaleString('th-TH')}</td>
                <td style="padding:10px 12px;text-align:right;font-weight:800;color:${Math.abs(rec.diffNet) < 1 ? '#16a34a' : '#dc2626'}">${rec.diffNet === 0 ? 'ตรงกัน (฿0)' : '฿' + rec.diffNet.toLocaleString('th-TH')}</td>
              </tr>
            </tbody>
          </table>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:14px">
          <div style="padding:10px 12px;border-radius:12px;background:#fffbeb;border:1px solid #fde68a;font-size:12px">
            <div style="font-weight:700;color:#92400e">ออร์เดอร์รอชำระเงิน (แยกไว้ไม่นับซ้ำ)</div>
            <div style="font-weight:800;font-size:14px;color:#b45309;margin-top:2px">${rec.unpaidPendingCount} รายการ · ฿${rec.unpaidPendingTotal.toLocaleString('th-TH')}</div>
          </div>
          <div style="padding:10px 12px;border-radius:12px;background:#f0f9ff;border:1px solid #bae6fd;font-size:12px">
            <div style="font-weight:700;color:#075985">รายการขึ้นเงินโอนภายในร้าน</div>
            <div style="font-weight:800;font-size:14px;color:#0284c7;margin-top:2px">${rec.internalTransferCount} รายการ · ฿${rec.internalTransferTotal.toLocaleString('th-TH')}</div>
          </div>
        </div>
        <div style="font-size:12.5px;font-weight:800;color:#0f172a;margin-bottom:6px">รายละเอียดรายการตกหล่น / ตรวจสอบ</div>
        ${anomalyHtml}
        <div style="display:flex;justify-content:flex-end;gap:8px;margin-top:14px">
          <button type="button" onclick="document.getElementById('ov-sync-audit-modal')?.remove()" style="padding:8px 16px;border-radius:10px;border:1.5px solid #cbd5e1;background:#ffffff;color:#334155;font-weight:700;font-size:12.5px;cursor:pointer;font-family:inherit">ปิด</button>
          <button type="button" onclick="document.getElementById('ov-sync-audit-modal')?.remove();runManualOverviewSync()" style="padding:8px 16px;border-radius:10px;border:none;background:#09090b;color:#ffffff;font-weight:700;font-size:12.5px;cursor:pointer;font-family:inherit"><i class="bi bi-arrow-repeat"></i> ซิงค์ฐานข้อมูลใหม่</button>
        </div>
      </div>
    </div>
  `;
  modal.addEventListener('click', e => { if (e.target === modal) modal.remove(); });
  document.body.appendChild(modal);
}

async function runManualOverviewSync() {
  if (global.MalaFinanceKit && typeof global.MalaFinanceKit.refreshSyncNow === 'function') {
    await global.MalaFinanceKit.refreshSyncNow().catch(() => false);
  }
  refresh();
  const r = _lastOvReconciliation;
  showToast(r && r.matched ? 'ซิงค์และตรวจเทียบ 3 หน้าตรงกัน 100% ✓' : 'อัปเดตข้อมูลแล้ว กรุณาตรวจสอบจุดต่าง', r && r.matched ? 'success' : 'info');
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

  // 4 Sub-stat pills (Black / Gray / Blue for Average / Green for Profit or Red for Loss)
  const elSubRental = document.getElementById('ov-sub-rental');
  const elSubService = document.getElementById('ov-sub-service');
  const elSubAvg = document.getElementById('ov-sub-avg');
  const elSubNet = document.getElementById('ov-sub-net');
  const elSubNetLbl = document.getElementById('ov-sub-net-lbl');
  const elSubNetIco = document.getElementById('ov-sub-net-ico');
  const elDonutSub = document.getElementById('ov-donut-sub');
  if (elSubRental) elSubRental.textContent = '฿' + stats.summary.totalRentalRevenue.toLocaleString('th-TH');
  if (elSubService) elSubService.textContent = '฿' + stats.summary.totalServiceRevenue.toLocaleString('th-TH');
  if (elSubAvg) {
    elSubAvg.textContent = '฿' + stats.summary.avgPerTicket.toLocaleString('th-TH');
    elSubAvg.style.color = '#0284c7';
  }
  if (elSubNetLbl) elSubNetLbl.textContent = 'กำไรสุทธิ (รับ-จ่าย)';
  if (elSubNet) {
    const net = stats.summary.totalNetProfit;
    elSubNet.textContent = (net < 0 ? '-฿' : '฿') + Math.abs(net).toLocaleString('th-TH');
    elSubNet.style.color = net < 0 ? '#dc2626' : '#16a34a';
    if (elSubNetIco) {
      elSubNetIco.style.background = net < 0 ? '#fee2e2' : '#dcfce7';
      elSubNetIco.style.color = net < 0 ? '#dc2626' : '#16a34a';
    }
  }
  if (elDonutSub) elDonutSub.textContent = `สัดส่วนหมวดหมู่เมนูร้านกาแฟ (${bounds.badgeText.replace('ช่วงข้อมูล: ', '')})`;

  // 2. Update Row 2 Ranking Cards 1, 2, 3, 4 (Black -> Gray -> White -> Cream)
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

  // 2b. Update Row 3 Summary Cards (Black -> Gray -> White -> Cream)
  const camSum = stats.camSummaryStats;
  const elCamSumDisp = document.getElementById('cam-summary-total-display');
  const elCamSumTop = document.getElementById('cam-summary-top-model');
  if (elCamSumDisp) elCamSumDisp.textContent = `${Number(camSum.count || 0).toLocaleString('th-TH')} รายการ • ฿${Number(camSum.revenue || 0).toLocaleString('th-TH')}`;
  if (elCamSumTop) elCamSumTop.textContent = camSum.topByCount ? `สั่งบ่อยสุด: ${camSum.topByCount.name} (${camSum.topByCount.count} แก้ว/ครั้ง)` : 'ไม่มีออร์เดอร์ในช่วงเวลานี้';
  _renderSevenDayListAndSpark(document.getElementById('cam-seven-day-list'), document.getElementById('sparkline-cam-7days-svg'), camSum.dayStats, false);

  const lensSum = stats.lensSummaryStats;
  const elLensSumDisp = document.getElementById('lens-summary-total-display');
  const elLensSumTop = document.getElementById('lens-summary-top-model');
  if (elLensSumDisp) elLensSumDisp.textContent = `${Number(lensSum.count || 0).toLocaleString('th-TH')} รายการ • ฿${Number(lensSum.revenue || 0).toLocaleString('th-TH')}`;
  if (elLensSumTop) elLensSumTop.textContent = lensSum.topByCount ? `สั่งบ่อยสุด: ${lensSum.topByCount.name} (${lensSum.topByCount.count} แก้ว/ครั้ง)` : 'ไม่มีออร์เดอร์ในช่วงเวลานี้';
  _renderSevenDayListAndSpark(document.getElementById('lens-seven-day-list'), document.getElementById('sparkline-lens-7days-svg'), lensSum.dayStats, false);

  const selAcc = document.getElementById('acc-summary-cat-select');
  if (selAcc) {
    const opts = ['<option value="__all_acc__">3. โซดา & นอนกาแฟ (ทั้งหมด)</option>'];
    (stats.accSummaryOptions || []).forEach(cName => {
      opts.push(`<option value="${escHtml(cName)}">3. ${escHtml(cName)}</option>`);
    });
    selAcc.innerHTML = opts.join('');
    if (!stats.accCatSummaries[_ovAccSummaryFilter]) _ovAccSummaryFilter = '__all_acc__';
    selAcc.value = _ovAccSummaryFilter;
  }
  _renderAccSummaryCardFromStats(stats);

  // Summary Card 4: ขนม/โทสต์ & เมนูอาหาร & All 7 days of the week (Cream card -> light sparkline bars)
  const elPhotoDisp = document.getElementById('photo-total-display');
  if (elPhotoDisp) {
    elPhotoDisp.textContent = `${stats.photoStats.count.toLocaleString('th-TH')} รายการ • ฿${stats.photoStats.revenue.toLocaleString('th-TH')}`;
  }
  const elPhotoSubPkg = document.getElementById('photo-sub-pkg');
  if (elPhotoSubPkg && stats.photoStats.topPackage) {
    elPhotoSubPkg.textContent = stats.photoStats.topPackage;
  }
  _renderSevenDayListAndSpark(document.getElementById('seven-day-list'), document.getElementById('sparkline-7days-svg'), stats.dayStats, true);

  // 3. Update Category Donut Percentages (Coffee + Tea + Soda/Non-Coffee + Bakery/Food = 100%)
  const catSum = stats.totalCamRev + stats.totalLensRev + stats.totalAccRev + (stats.totalSoftboxRev || 0);
  let pctCam = 0, pctLens = 0, pctAcc = 0, pctPhoto = 0;
  if (catSum > 0) {
    pctCam = Math.round((stats.totalCamRev / catSum) * 100);
    pctLens = Math.round((stats.totalLensRev / catSum) * 100);
    pctAcc = Math.round((stats.totalAccRev / catSum) * 100);
    pctPhoto = Math.max(100 - (pctCam + pctLens + pctAcc), 0);
  }

  const elPctCam = document.getElementById('donut-pct-camera');
  const elPctLens = document.getElementById('donut-pct-lens');
  const elPctAcc = document.getElementById('donut-pct-acc');
  const elPctPhoto = document.getElementById('donut-pct-photo');
  if (elPctCam) elPctCam.textContent = pctCam + '%';
  if (elPctLens) elPctLens.textContent = pctLens + '%';
  if (elPctAcc) elPctAcc.textContent = pctAcc + '%';
  if (elPctPhoto) elPctPhoto.textContent = pctPhoto + '%';

  // 4. Render Chart.js Line Chart (Black & Gray Café Monochrome)
  renderChartJsSpline(stats);

  // 5. Render Chart.js Donut Chart (Black -> Gray -> Silver/White -> Cream)
  renderChartJsDonut([pctCam, pctLens, pctAcc, pctPhoto], catSum > 0);

  // 6. Verify 3-Tab Data Consistency & Render Sync Bar
  updateOvReconciliationUI(bounds, stats.summary);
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

  const gradBlack = ctx.createLinearGradient(0, 0, 0, 220);
  gradBlack.addColorStop(0, 'rgba(15, 23, 42, 0.24)');
  gradBlack.addColorStop(1, 'rgba(15, 23, 42, 0.0)');

  const gradGray = ctx.createLinearGradient(0, 0, 0, 220);
  gradGray.addColorStop(0, 'rgba(113, 113, 122, 0.22)');
  gradGray.addColorStop(1, 'rgba(113, 113, 122, 0.0)');

  _pastelLineChartInstance = new Chart(ctx, {
    type: 'line',
    data: {
      labels,
      datasets: [
        {
          label: 'ขายหน้าร้าน POS',
          data: dataRentals,
          borderColor: '#0f172a',
          backgroundColor: gradBlack,
          fill: true,
          tension: 0.42,
          borderWidth: 3,
          pointBackgroundColor: '#ffffff',
          pointBorderColor: '#0f172a',
          pointBorderWidth: 2,
          pointRadius: labels.length > 20 ? 2 : 4,
          pointHoverRadius: 6
        },
        {
          label: 'ออนไลน์ & เดลิเวอรี่',
          data: dataServices,
          borderColor: '#71717a',
          backgroundColor: gradGray,
          fill: true,
          tension: 0.42,
          borderWidth: 2.6,
          pointBackgroundColor: '#ffffff',
          pointBorderColor: '#71717a',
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
    ? ['#09090b', '#52525b', '#cbd5e1', '#d6be9b']
    : ['#e2e8f0'];
  const chartLabels = hasData
    ? ['กาแฟ', 'ชา & มัทฉะ', 'โซดา & นอนกาแฟ', 'ขนม/โทสต์ & อาหาร']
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
      { idx: 1, sel: '.ov-theme-black .pastel-card-title, .pastel-pink .pastel-card-title' },
      { idx: 2, sel: '.ov-theme-gray .pastel-card-title, .pastel-purple .pastel-card-title' },
      { idx: 3, sel: '.ov-theme-white .pastel-card-title, .pastel-blue .pastel-card-title' },
      { idx: 4, sel: '.ov-theme-cream .pastel-card-title, .pastel-amber .pastel-card-title' }
    ];
    if (Array.isArray(cfg.rankingTitles)) {
      cards.forEach((c, i) => {
        if (!cfg.rankingTitles[i]) return;
        const el = document.querySelector('#pastel-rankings-section ' + c.sel);
        if (el) el.textContent = cfg.rankingTitles[i];
      });
    }
    if (Array.isArray(cfg.summaryTitles)) {
      const sumSels = [
        '#pastel-summary-section .ov-theme-black .pastel-card-title, #pastel-summary-section .pastel-pink .pastel-card-title',
        '#pastel-summary-section .ov-theme-gray .pastel-card-title, #pastel-summary-section .pastel-purple .pastel-card-title',
        '#pastel-summary-section .ov-theme-cream .pastel-card-title, #pastel-summary-section .pastel-red .pastel-card-title'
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
    openOvSyncAuditModal,
    runManualOverviewSync,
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
    global.addEventListener('orders-refreshed', _ovSyncFromStore);
    global.addEventListener('pos-deposits-changed', _ovSyncFromStore);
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
