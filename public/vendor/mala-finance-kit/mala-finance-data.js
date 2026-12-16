/**
 * Mala Finance Kit — Standalone Shared Store & Data Helpers
 * Combines POS Finance (บันทึกรายการ + สรุปรายวัน), ภาพรวม (OverviewKit), และ บัญชี (Accounting)
 * Works 100% standalone (offline / localStorage + custom API hooks via window.MalaFinanceKit).
 */
(function (global) {
  'use strict';

  const STORAGE_KEYS = {
    db: 'mala_finance_kit_db_v1',
    settings: 'mala_finance_kit_vps_settings_v1',
    closures: 'mala_finance_kit_closures_v1'
  };

  const THAI_MONTHS = [
    'มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน',
    'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม'
  ];
  const THAI_MONTHS_SHORT = [
    'ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.',
    'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'
  ];

  function pad2(n) {
    return String(n).padStart(2, '0');
  }

  function ensureCE(dateStr) {
    if (!dateStr) return '';
    if (dateStr instanceof Date) {
      return `${dateStr.getFullYear()}-${pad2(dateStr.getMonth() + 1)}-${pad2(dateStr.getDate())}`;
    }
    const s = String(dateStr).trim();
    const cleanStr = s.includes('T') ? s.split('T')[0] : s.slice(0, 10);
    const parts = cleanStr.split('-');
    if (parts.length === 3) {
      let y = parseInt(parts[0], 10);
      if (!Number.isFinite(y)) return cleanStr;
      if (y > 2400) y -= 543;
      return `${y}-${pad2(parts[1])}-${pad2(parts[2])}`;
    }
    return cleanStr;
  }

  function toBEStr(dateStrOrDate) {
    if (!dateStrOrDate) return todayBE();
    const ce = ensureCE(dateStrOrDate);
    const parts = String(ce).split('-');
    if (parts.length !== 3) return todayBE();
    const y = parseInt(parts[0], 10);
    if (!Number.isFinite(y)) return todayBE();
    return `${y < 2400 ? y + 543 : y}-${pad2(parts[1])}-${pad2(parts[2])}`;
  }

  function todayISO() {
    const d = new Date();
    return `${d.getFullYear()}-${pad2(d.getMonth() + 1)}-${pad2(d.getDate())}`;
  }

  function todayBE() {
    const d = new Date();
    return `${d.getFullYear() + 543}-${pad2(d.getMonth() + 1)}-${pad2(d.getDate())}`;
  }

  function parseDateStr(str) {
    if (!str) return null;
    const ce = ensureCE(str);
    const parts = ce.split('-').map(Number);
    if (parts.length !== 3 || !Number.isFinite(parts[0])) return null;
    return new Date(parts[0], parts[1] - 1, parts[2]);
  }

  function formatDateStr(d) {
    if (!(d instanceof Date) || isNaN(d.getTime())) return todayBE();
    return `${d.getFullYear() + 543}-${pad2(d.getMonth() + 1)}-${pad2(d.getDate())}`;
  }

  function addDays(dateStr, days) {
    const d = parseDateStr(dateStr) || new Date();
    d.setDate(d.getDate() + (Number(days) || 0));
    const isBE = /^\d{4}/.test(String(dateStr || '')) && parseInt(String(dateStr).slice(0, 4), 10) > 2400;
    return isBE ? toBEStr(d) : ensureCE(d);
  }

  function formatMoney(n) {
    const val = Number(n) || 0;
    const absStr = (val % 1 !== 0)
      ? Math.abs(val).toLocaleString('th-TH', { minimumFractionDigits: 0, maximumFractionDigits: 2 })
      : Math.abs(val).toLocaleString('th-TH');
    return (val < 0 ? '-' : '') + '฿' + absStr;
  }

  function formatDateThai(dateStr) {
    if (!dateStr) return '';
    const clean = String(dateStr).trim().slice(0, 10);
    const parts = clean.split('-').map(Number);
    if (parts.length !== 3 || !Number.isFinite(parts[0]) || !Number.isFinite(parts[1]) || !Number.isFinite(parts[2])) {
      return String(dateStr);
    }
    const y = parts[0] < 2400 ? parts[0] + 543 : parts[0];
    const mName = THAI_MONTHS_SHORT[(parts[1] || 1) - 1] || '';
    return `${parts[2]} ${mName} ${y}`;
  }

  function receivedAmountFor(o) {
    if (!o) return 0;
    if (o.status === 'completed' && (o.balance || 0) <= 0) return Math.max(0, o.total || 0);
    const awaiting = !!(o.payMethod === 'cash' && (o.deposit || 0) > 0 && o.depositPaid === false);
    const dep = awaiting ? 0 : (Number(o.deposit) || 0);
    const sum = dep + (Number(o.amountPaid) || 0);
    return (o.total || 0) > 0 ? Math.min(o.total, sum) : sum;
  }

  function orderRevenue(o, accountingList) {
    if (!o) return 0;
    if (o.excludeFromAccounting) return 0;
    const CANCELLED = ['rejected', 'cancelled_timeout', 'cancelled', 'cancelled_admin'];
    if (CANCELLED.includes(o.status)) {
      if (o.status === 'cancelled_admin' && o.depositSeized) {
        return Number(o.deposit) || 0;
      }
      return 0;
    }
    // Check if TX-POS-* or TX-DEP-* / TX-PKP-* already logged in accounting to avoid double-count
    const acct = Array.isArray(accountingList) ? accountingList : (_db && _db.accounting) || [];
    const oid = o.id;
    let logged = 0;
    if (oid) {
      acct.forEach(a => {
        if (!a || a.excludeFromTotals || a.isAuditLog) return;
        const matchOrder = a.orderId === oid || a.docNo === oid ||
          a.id === 'TX-POS-' + oid || a.id === 'TX-DEP-' + oid ||
          a.id === 'TX-PKP-' + oid || a.id === 'TX-POS-BAL-' + oid;
        if (matchOrder && a.type === 'income') {
          logged += Number(a.amount) || 0;
        }
      });
    }
    if (logged > 0) return 0;
    const rev = receivedAmountFor(o);
    if (rev > 0) return rev;
    if (['approved', 'picked_up', 'returned', 'completed'].includes(o.status)) {
      return Number(o.total) || 0;
    }
    return 0;
  }

  function showToast(msg, type) {
    if (typeof document === 'undefined') return;
    let box = document.getElementById('mala-toast-container');
    if (!box) {
      box = document.createElement('div');
      box.id = 'mala-toast-container';
      box.className = 'mala-toast-container';
      document.body.appendChild(box);
    }
    const toast = document.createElement('div');
    toast.className = 'mala-toast' + (type === 'success' ? ' is-success' : type === 'error' ? ' is-error' : '');
    const icon = type === 'success' ? 'bi-check-circle-fill' : type === 'error' ? 'bi-exclamation-triangle-fill' : 'bi-info-circle-fill';
    toast.innerHTML = `<i class="bi ${icon}"></i><span>${String(msg || '')}</span>`;
    box.appendChild(toast);
    setTimeout(() => {
      toast.style.opacity = '0';
      toast.style.transition = 'opacity 0.2s ease';
      setTimeout(() => toast.remove(), 220);
    }, 2800);
  }

  function createDefaultDemoData(refDate) {
    const now = refDate ? new Date(refDate) : new Date();
    const ceY = now.getFullYear();
    const ceM = now.getMonth() + 1;
    const beY = ceY + 543;
    const todayDom = now.getDate();
    const todayCE = `${ceY}-${pad2(ceM)}-${pad2(todayDom)}`;
    const todayBEStr = `${beY}-${pad2(ceM)}-${pad2(todayDom)}`;
    const yestD = new Date(ceY, ceM - 1, todayDom - 1);
    const yestCE = `${yestD.getFullYear()}-${pad2(yestD.getMonth() + 1)}-${pad2(yestD.getDate())}`;

    const branches = [
      { id: 'yala', name: 'สาขายะลา', shortName: 'สาขายะลา' },
      { id: 'pattani', name: 'สาขาปัตตานี', shortName: 'สาขาปัตตานี' }
    ];

    const equipment = [
      { id: 'eq-cam-1', name: 'Canon 800D', category: 'กล้อง', pricePerDay: 400, branchId: 'yala', serialNumbers: [{ sn: 'C800-01', status: 'available' }] },
      { id: 'eq-cam-2', name: 'Dji Osmo 360', category: 'กล้อง', pricePerDay: 550, branchId: 'yala', serialNumbers: [{ sn: 'OSMO-01', status: 'available' }] },
      { id: 'eq-cam-3', name: 'Sony ZV-1', category: 'กล้อง', pricePerDay: 450, branchId: 'yala', serialNumbers: [{ sn: 'ZV1-01', status: 'available' }] },
      { id: 'eq-cam-4', name: 'Canon 750D', category: 'กล้อง', pricePerDay: 350, branchId: 'pattani', serialNumbers: [{ sn: 'C750-01', status: 'available' }] },
      { id: 'eq-cam-5', name: 'Sony A7R Mark 4', category: 'กล้อง', pricePerDay: 900, branchId: 'yala', serialNumbers: [{ sn: 'A7R4-01', status: 'available' }] },
      { id: 'eq-cam-6', name: 'Canon 80D', category: 'กล้อง', pricePerDay: 450, branchId: 'pattani', serialNumbers: [{ sn: 'C80D-01', status: 'available' }] },
      { id: 'eq-cam-7', name: 'Canon 6D Mark II', category: 'กล้อง', pricePerDay: 650, branchId: 'yala', serialNumbers: [{ sn: 'C6D2-01', status: 'available' }] },
      { id: 'eq-lens-1', name: 'Sony 24-70 f2.8 GM', category: 'เลนส์', pricePerDay: 750, branchId: 'yala', serialNumbers: [{ sn: 'S2470-01', status: 'available' }] },
      { id: 'eq-lens-2', name: 'Sony 24-70 f2.8 Art (Sigma)', category: 'เลนส์', pricePerDay: 625, branchId: 'yala', serialNumbers: [{ sn: 'SIG2470-01', status: 'available' }] },
      { id: 'eq-lens-3', name: 'Canon 50 f1.8', category: 'เลนส์', pricePerDay: 300, branchId: 'pattani', serialNumbers: [{ sn: 'C50-01', status: 'available' }] },
      { id: 'eq-lens-4', name: 'Sony 70-200 f2.8 GM', category: 'เลนส์', pricePerDay: 850, branchId: 'yala', serialNumbers: [{ sn: 'S70200-01', status: 'available' }] },
      { id: 'eq-acc-1', name: 'DJI Ronin RS3 - PRO', category: 'อุปกรณ์เสริม', pricePerDay: 1000, branchId: 'yala', serialNumbers: [{ sn: 'RS3-01', status: 'available' }] },
      { id: 'eq-acc-2', name: 'Battery (C) LP-E6 (ใหญ่)*เทียบ', category: 'อุปกรณ์เสริม', pricePerDay: 120, branchId: 'yala', serialNumbers: [{ sn: 'LPE6-01', status: 'available' }] },
      { id: 'eq-light-1', name: 'COB', category: 'ไฟ-Softbox', pricePerDay: 350, branchId: 'yala', serialNumbers: [{ sn: 'COB-01', status: 'available' }] }
    ];

    const orders = [];
    const accounting = [];
    const photoBookings = [];
    let seq = 1;

    const spanDays = Math.max(todayDom - 1, 14);
    for (let offset = spanDays; offset >= 1; offset--) {
      const d = new Date(ceY, ceM - 1, todayDom - offset);
      const dCE = `${d.getFullYear()}-${pad2(d.getMonth() + 1)}-${pad2(d.getDate())}`;
      const dBE = `${d.getFullYear() + 543}-${pad2(d.getMonth() + 1)}-${pad2(d.getDate())}`;
      const idx = spanDays - offset;
      const eqCam = equipment[idx % 7];
      const eqLens = equipment[7 + (idx % 4)];
      const branchId = idx % 3 === 0 ? 'pattani' : 'yala';
      const ordId = `ORD-DEMO-${pad2(idx + 1)}-${seq++}`;
      const camFee = eqCam.pricePerDay * 2;
      const lensFee = eqLens.pricePerDay;
      const total = camFee + lensFee;

      orders.push({
        id: ordId,
        branchId,
        customerId: 'walk-in',
        customerName: ['คุณมูฮัมหมัด', 'คุณฟาติมะฮ์', 'คุณอับดุลรอฮีม', 'คุณซัลมา', 'คุณนัทพงศ์'][idx % 5],
        customerPhone: '081-234-567' + (idx % 9),
        startDate: dBE,
        endDate: dBE,
        createdAt: `${dCE}T10:15:00`,
        status: 'completed',
        payMethod: idx % 4 === 0 ? 'cash' : 'transfer',
        total,
        deposit: 500,
        amountPaid: total - 500,
        balance: 0,
        paymentStatus: 'paid',
        source: idx % 2 === 0 ? 'pos' : 'online',
        createdBy: idx % 2 === 0 ? 'แอดมินร้าน' : 'ระบบจองออนไลน์',
        items: [
          { equipmentId: eqCam.id, name: eqCam.name, category: eqCam.category, sn: eqCam.serialNumbers[0].sn, pricePerDay: eqCam.pricePerDay, qty: 1, total: camFee },
          { equipmentId: eqLens.id, name: eqLens.name, category: eqLens.category, sn: eqLens.serialNumbers[0].sn, pricePerDay: eqLens.pricePerDay, qty: 1, total: lensFee }
        ]
      });

      accounting.push({
        id: `TX-POS-${ordId}`,
        orderId: ordId,
        docNo: ordId,
        date: dCE,
        type: 'income',
        category: 'บริการ - เช่าอุปกรณ์',
        description: `เช่าหน้าร้าน — ${eqCam.name}`,
        amount: total,
        method: idx % 4 === 0 ? 'cash' : 'transfer',
        branchId,
        createdBy: 'แอดมินร้าน',
        employee: 'แอดมินร้าน',
        timestamp: new Date(`${dCE}T10:20:00`).getTime()
      });

      if (idx % 2 === 0) {
        accounting.push({
          id: `ACC-PHOTO-${idx}`,
          date: dCE,
          type: 'income',
          category: 'ถ่ายรูป - ทั้งหมด',
          description: 'บริการถ่ายรูปหน้าสตูดิโอ',
          amount: 1200 + (idx % 4) * 350,
          method: 'transfer',
          branchId: 'yala',
          createdBy: 'แอดมินร้าน',
          employee: 'แอดมินร้าน',
          timestamp: new Date(`${dCE}T14:00:00`).getTime()
        });
      }

      if (idx % 3 === 1) {
        accounting.push({
          id: `ACC-EXP-${idx}`,
          date: dCE,
          type: 'expense',
          category: 'รายจ่ายทั่วไป',
          description: ['ซื้ออุปกรณ์ทำความสะอาดเลนส์', 'ค่าวัสดุสิ้นเปลืองหน้าร้าน', 'ค่าน้ำ-ไฟฟ้าสาขา'][idx % 3],
          amount: 450 + (idx % 3) * 280,
          method: 'transfer',
          branchId,
          createdBy: 'แอดมินร้าน',
          employee: 'แอดมินร้าน',
          timestamp: new Date(`${dCE}T16:30:00`).getTime()
        });
      }
    }

    // Seed TODAY's rich transactions (matching Screenshot 1 KPI & Cash Drawer vibe)
    const todaySamples = [
      { id: 'TX-TODAY-1', ord: 'ORD-POS-T01', desc: 'ค่าเช่าหน้าร้าน — Canon 800D + 50mm', cat: 'บริการ - เช่าอุปกรณ์', amt: 750, method: 'transfer', cust: 'คุณอามีร', hour: '09:30' },
      { id: 'TX-TODAY-2', ord: 'ORD-POS-T02', desc: 'บริการถ่ายรูปติดบัตร & พิมพ์ภาพ', cat: 'บริการ - ถ่ายรูป', amt: 518, method: 'transfer', cust: 'คุณนูรฮายาตี', hour: '11:10' },
      { id: 'TX-TODAY-3', ord: 'ORD-POS-T03', desc: 'เช่าอุปกรณ์หน้าร้าน (เงินสด)', cat: 'บริการ - เช่าอุปกรณ์', amt: 500, method: 'cash', cust: 'คุณซาฟีอีย์', hour: '13:05' },
      { id: 'TX-TODAY-4', ord: 'ORD-POS-T04', desc: 'ค่าเช่าไฟ COB หน้าร้าน', cat: 'บริการ - เช่าอุปกรณ์', amt: 150, method: 'cash', cust: 'คุณรุสดี', hour: '15:20' }
    ];
    todaySamples.forEach((s, i) => {
      orders.push({
        id: s.ord,
        branchId: 'yala',
        customerId: 'walk-in',
        customerName: s.cust,
        customerPhone: '089-111-220' + i,
        startDate: todayBEStr,
        endDate: todayBEStr,
        createdAt: `${todayCE}T${s.hour}:00`,
        status: 'picked_up',
        payMethod: s.method,
        total: s.amt,
        deposit: 0,
        amountPaid: s.amt,
        balance: 0,
        paymentStatus: 'paid',
        source: 'pos',
        createdBy: 'แอดมินร้าน',
        items: [{ equipmentId: 'eq-cam-1', name: 'Canon 800D', category: 'กล้อง', sn: 'C800-01', pricePerDay: 400, qty: 1, total: s.amt }]
      });
      accounting.push({
        id: s.id,
        orderId: s.ord,
        docNo: s.ord,
        date: todayCE,
        type: 'income',
        category: s.cat,
        description: s.desc,
        amount: s.amt,
        method: s.method,
        branchId: 'yala',
        customer: s.cust,
        customerName: s.cust,
        createdBy: 'แอดมินร้าน',
        employee: 'แอดมินร้าน',
        createdAt: `${todayCE}T${s.hour}:00`,
        timestamp: new Date(`${todayCE}T${s.hour}:00`).getTime()
      });
    });

    // Seed an opening cash record for yesterday so "เงินสดเมื่อวาน" & "เงินสดรวม" work cleanly out of the box
    return {
      branches,
      equipment,
      orders,
      accounting,
      photoBookings,
      users: [{ id: 'admin-1', name: 'แอดมินร้าน', role: 'admin', branchId: 'yala' }],
      siteSettings: {
        posSettings: {
          yala: {
            finePerDay: 50,
            shares: {
              'บินโดรน ส่วนต่าง 30-50%': 50,
              'โฟโต้บูท ส่วนต่าง-30-40%': 60,
              'ไลฟ์สด ส่วนต่าง-30-40%': 60,
              'ส่งซ่อม-ส่วนต่าง 30%': 70
            }
          },
          pattani: { finePerDay: 50, shares: {} }
        }
      },
      _demoSeededYesterday: yestCE,
      _demoSeededToday: todayCE
    };
  }

  function loadInitialDB() {
    try {
      const raw = localStorage.getItem(STORAGE_KEYS.db);
      if (raw) {
        const parsed = JSON.parse(raw);
        if (parsed && Array.isArray(parsed.branches) && parsed.branches.length > 0) {
          return parsed;
        }
      }
    } catch (_) {}
    const demo = createDefaultDemoData();
    try {
      localStorage.setItem(STORAGE_KEYS.db, JSON.stringify(demo));
      if (!localStorage.getItem('pos_daily_cash')) {
        const yestRecord = [{
          id: 'dc_yala_' + demo._demoSeededYesterday,
          branch: 'สาขายะลา',
          branchId: 'yala',
          date: demo._demoSeededYesterday,
          countedAmount: 200,
          systemExpected: 200,
          carryOverFromPrev: 0,
          todayNetCash: 200,
          note: 'ยอดยกมายกยอดร้าน',
          savedBy: 'แอดมินร้าน',
          updatedAt: Date.now() - 86400000
        }];
        localStorage.setItem('pos_daily_cash', JSON.stringify(yestRecord));
      }
      if (!localStorage.getItem('pos_cash_deposits')) {
        localStorage.setItem('pos_cash_deposits', '[]');
      }
    } catch (_) {}
    return demo;
  }

  let _db = loadInitialDB();
  let _activeTab = 'tx';
  const _listeners = new Set();

  function _emitChange(reason) {
    try {
      global.dispatchEvent(new CustomEvent('accounting-updated', { detail: { reason } }));
      global.dispatchEvent(new CustomEvent('db-ready', { detail: { reason } }));
    } catch (_) {}
    _listeners.forEach(fn => {
      try { fn(_db, { reason, tab: _activeTab }); } catch (_) {}
    });
  }

  function getDB() {
    return _db;
  }

  function saveDB() {
    try {
      localStorage.setItem(STORAGE_KEYS.db, JSON.stringify(_db));
    } catch (_) {}
    _emitChange('saveDB');
  }

  function updateDB(mutator) {
    if (typeof mutator === 'function') {
      mutator(_db);
    } else if (mutator && typeof mutator === 'object') {
      Object.assign(_db, mutator);
    }
    saveDB();
    return _db;
  }

  function saveAccountingEntry(entry) {
    if (!entry) return;
    if (!Array.isArray(_db.accounting)) _db.accounting = [];
    const idx = _db.accounting.findIndex(x => x && x.id === entry.id);
    if (idx >= 0) {
      _db.accounting[idx] = { ..._db.accounting[idx], ...entry };
    } else {
      _db.accounting.push(entry);
    }
    saveDB();
  }

  function deleteAccountingEntry(entryId) {
    if (!entryId || !Array.isArray(_db.accounting)) return;
    _db.accounting = _db.accounting.filter(x => x && x.id !== entryId);
    saveDB();
  }

  function _readSettingsStore() {
    try {
      return JSON.parse(localStorage.getItem(STORAGE_KEYS.settings) || '{}');
    } catch (_) {
      return {};
    }
  }

  async function ckVpsSettingsGet(key) {
    const store = _readSettingsStore();
    if (key && key in store) return store[key];
    if (key === 'pos_daily_cash_records') {
      try {
        return JSON.parse(localStorage.getItem('pos_daily_cash') || '[]');
      } catch (_) { return []; }
    }
    if (key === 'pos_cash_deposits') {
      try {
        return JSON.parse(localStorage.getItem('pos_cash_deposits') || '[]');
      } catch (_) { return []; }
    }
    if (key === 'pos_deleted_cash_ids') {
      try {
        return JSON.parse(localStorage.getItem('pos_deleted_cash_ids') || '[]');
      } catch (_) { return []; }
    }
    return null;
  }

  async function ckVpsSettingsSet(key, val) {
    try {
      const store = _readSettingsStore();
      store[key] = val;
      localStorage.setItem(STORAGE_KEYS.settings, JSON.stringify(store));
      if (key === 'pos_daily_cash_records') {
        localStorage.setItem('pos_daily_cash', JSON.stringify(Array.isArray(val) ? val : []));
      } else if (key === 'pos_cash_deposits') {
        localStorage.setItem('pos_cash_deposits', JSON.stringify(Array.isArray(val) ? val : []));
      } else if (key === 'pos_deleted_cash_ids') {
        localStorage.setItem('pos_deleted_cash_ids', JSON.stringify(Array.isArray(val) ? val : []));
      }
      _emitChange('settings:' + key);
    } catch (_) {}
    return true;
  }

  async function getMonthlyClosures() {
    try {
      return JSON.parse(localStorage.getItem(STORAGE_KEYS.closures) || '[]');
    } catch (_) {
      return [];
    }
  }

  async function saveMonthlyClosure(closureData) {
    const list = await getMonthlyClosures();
    const record = {
      id: closureData.id || ('CLS-' + (closureData.yearMonth || Date.now())),
      ...closureData,
      status: 'closed',
      closedAt: new Date().toISOString()
    };
    const next = [record, ...list.filter(c => c.id !== record.id)];
    try { localStorage.setItem(STORAGE_KEYS.closures, JSON.stringify(next)); } catch (_) {}
    _emitChange('closure:save');
    return record;
  }

  async function reopenMonthlyClosure(closureId, reason) {
    const list = await getMonthlyClosures();
    const next = list.map(c => c.id === closureId ? { ...c, status: 'reopened', reopenReason: reason || '', reopenedAt: new Date().toISOString() } : c);
    try { localStorage.setItem(STORAGE_KEYS.closures, JSON.stringify(next)); } catch (_) {}
    _emitChange('closure:reopen');
    return true;
  }

  function getCurrentUser() {
    return global.currentUser || { id: 'admin-1', name: 'แอดมินร้าน', role: 'admin', branchId: (_db.branches[0] && _db.branches[0].id) || 'yala' };
  }

  function ckGetVisibleBranches() {
    return (_db && Array.isArray(_db.branches)) ? _db.branches : [];
  }

  function openOrderDetailModal(orderId) {
    const ord = (_db.orders || []).find(o => o.id === orderId);
    if (!ord) {
      showToast('ไม่พบรายละเอียดออเดอร์ ' + orderId, 'info');
      return;
    }
    showToast(`${ord.id} — ${ord.customerName || 'ลูกค้า'} (${formatMoney(ord.total)})`, 'info');
  }

  function showPriceChangeDetailModal(orderId) {
    openOrderDetailModal(orderId);
  }

  // Expose globals expected by extracted modules (POS, OverviewKit, Accounting)
  global.THAI_MONTHS = THAI_MONTHS;
  global.THAI_MONTHS_SHORT = THAI_MONTHS_SHORT;
  global.getDB = getDB;
  global.saveDB = saveDB;
  global.updateDB = updateDB;
  global.saveAccountingEntry = saveAccountingEntry;
  global.deleteAccountingEntry = deleteAccountingEntry;
  global.getCurrentUser = getCurrentUser;
  global.requireAuth = getCurrentUser;
  global.formatMoney = formatMoney;
  global.formatDateThai = formatDateThai;
  global.today = todayBE;
  global.todayBE = todayBE;
  global.todayISO = todayISO;
  global.ensureCE = ensureCE;
  global.toBEStr = toBEStr;
  global.parseDateStr = parseDateStr;
  global.formatDateStr = formatDateStr;
  global.addDays = addDays;
  global.receivedAmountFor = receivedAmountFor;
  global.orderRevenue = orderRevenue;
  global.computeOrderRevenue = orderRevenue;
  global.ckGetVisibleBranches = ckGetVisibleBranches;
  global.getMonthlyClosures = getMonthlyClosures;
  global.saveMonthlyClosure = saveMonthlyClosure;
  global.reopenMonthlyClosure = reopenMonthlyClosure;
  global.ckVpsSettingsGet = ckVpsSettingsGet;
  global.ckVpsSettingsSet = ckVpsSettingsSet;
  global.fetchAccountingRange = async function () { return false; };
  global.fetchSingleDateAccounting = async function () { return false; };
  global.ckIsFirebaseAvailable = function () { return false; };
  global.ckIsFirebaseCutoffError = function () { return false; };
  global.ckTripFirebaseBreaker = function () {};
  global.openOrderDetailModal = openOrderDetailModal;
  global.showPriceChangeDetailModal = showPriceChangeDetailModal;
  global.showToast = showToast;
  global.CASH_LIMIT = 20000;
  global.currentUser = getCurrentUser();

  global.MalaFinanceKit = {
    getData: function () {
      return _db;
    },
    setData: function (nextData) {
      if (!nextData || typeof nextData !== 'object') return;
      _db = {
        branches: Array.isArray(nextData.branches) && nextData.branches.length > 0 ? nextData.branches : (_db.branches || []),
        equipment: Array.isArray(nextData.equipment) ? nextData.equipment : (_db.equipment || []),
        orders: Array.isArray(nextData.orders) ? nextData.orders : [],
        accounting: Array.isArray(nextData.accounting) ? nextData.accounting : [],
        photoBookings: Array.isArray(nextData.photoBookings) ? nextData.photoBookings : [],
        users: Array.isArray(nextData.users) ? nextData.users : (_db.users || []),
        siteSettings: nextData.siteSettings || _db.siteSettings || {}
      };
      saveDB();
    },
    resetDemoData: function () {
      try {
        localStorage.removeItem(STORAGE_KEYS.db);
        localStorage.removeItem(STORAGE_KEYS.settings);
        localStorage.removeItem(STORAGE_KEYS.closures);
        localStorage.removeItem('pos_daily_cash');
        localStorage.removeItem('pos_cash_deposits');
      } catch (_) {}
      _db = loadInitialDB();
      _emitChange('reset');
      return _db;
    },
    setTab: function (tabId) {
      const valid = ['tx', 'daily', 'overview', 'accounting'];
      if (!valid.includes(tabId)) return;
      _activeTab = tabId;
      if (typeof global.__MalaSetSubTab === 'function') {
        global.__MalaSetSubTab(tabId);
      }
    },
    getTab: function () {
      return _activeTab;
    },
    setBranch: function (branchId) {
      if (typeof global.__MalaSetBranch === 'function') {
        global.__MalaSetBranch(branchId);
      }
      if (global.OverviewKit && typeof global.OverviewKit.setBranch === 'function') {
        global.OverviewKit.setBranch(branchId === 'all' ? '' : branchId);
      }
      if (global.MalaAccounting && typeof global.MalaAccounting.switchBranch === 'function') {
        global.MalaAccounting.switchBranch(branchId || 'all');
      }
    },
    onChange: function (cb) {
      if (typeof cb === 'function') _listeners.add(cb);
      return function () { _listeners.delete(cb); };
    },
    init: function (options) {
      const opts = options && typeof options === 'object' ? options : {};
      if (opts.data) this.setData(opts.data);
      if (opts.onChange) this.onChange(opts.onChange);
      if (opts.branchId) this.setBranch(opts.branchId);
      if (opts.tab) this.setTab(opts.tab);
      return global.MalaFinanceKit;
    }
  };
})(typeof window !== 'undefined' ? window : globalThis);
