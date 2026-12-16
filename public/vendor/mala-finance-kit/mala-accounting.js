/**
 * Mala Finance Kit — Standalone Accounting Upper Dashboard (Screenshot 3 exact extract)
 * Strictly renders: Branch Filter Tabs, Date Bar, 3 Summary Cards, and 3-Column Category Dashboard Grid.
 */
(function (global) {
  'use strict';
  let selectedBranch = localStorage.getItem('mala_accounting_branch') || 'all';
  let _posReceipts = [];
  if (!global._loadedHistoricalAccountingMonths) {
    global._loadedHistoricalAccountingMonths = new Set();
  }

  function renderRentalReport() { /* Intentionally excluded per Screenshot 3 scope */ }
  function renderCrossBranchSection() { /* Intentionally excluded per Screenshot 3 scope */ }
  function loadHistoricalAccountingPeriod() {
    render();
  }
  function saveDB() {
    if (typeof global.saveDB === 'function') global.saveDB();
  }

const PAID = ['approved','picked_up','returned','completed'];

// Using global THAI_MONTHS and THAI_MONTHS_SHORT provided by js/data.js

// Date Filter State
let selectedDateMode = 'month'; // 'month' | 'year' | 'all'
const _nowInit = new Date();
let selectedYear = _nowInit.getFullYear();
let selectedMonth = _nowInit.getMonth() + 1;
let dropdownYear = selectedYear;

function normalizeDateStr(val) {
  if (!val) return '';
  if (typeof val === 'string') return val;
  if (typeof val === 'number') {
    const d = new Date(val);
    if (!isNaN(d.getTime())) return d.toISOString().slice(0, 10);
    return '';
  }
  if (typeof val === 'object') {
    if (typeof val.toDate === 'function') return val.toDate().toISOString().slice(0, 10);
    if (val.seconds) return new Date(val.seconds * 1000).toISOString().slice(0, 10);
  }
  return String(val);
}

function extractYearMonth(val) {
  if (!val) return null;
  if (typeof val === 'object' && val.seconds) {
    const d = new Date(val.seconds * 1000);
    return { ceYear: d.getFullYear(), month: d.getMonth() + 1, day: d.getDate() };
  }
  if (typeof val === 'number') {
    const d = new Date(val);
    if (!isNaN(d.getTime())) {
      return { ceYear: d.getFullYear(), month: d.getMonth() + 1, day: d.getDate() };
    }
  }
  const s = String(val).trim();
  const m = s.match(/^(\d{4})[-/](\d{1,2})(?:[-/](\d{1,2}))?/);
  if (m) {
    let y = parseInt(m[1], 10);
    const mo = parseInt(m[2], 10);
    const da = m[3] ? parseInt(m[3], 10) : 1;
    if (y > 2400) y -= 543;
    return { ceYear: y, month: mo, day: da };
  }
  const d = new Date(s);
  if (!isNaN(d.getTime())) {
    let y = d.getFullYear();
    if (y > 2400) y -= 543;
    return { ceYear: y, month: d.getMonth() + 1, day: d.getDate() };
  }
  return null;
}

function matchesDateFilter(dateVal) {
  if (selectedDateMode === 'all') return true;
  const ym = extractYearMonth(dateVal);
  if (!ym) return false;
  if (selectedDateMode === 'year') {
    return ym.ceYear === selectedYear;
  }
  if (selectedDateMode === 'month') {
    return ym.ceYear === selectedYear && ym.month === selectedMonth;
  }
  return true;
}

function setDateMode(mode) {
  closeDateDropdown();
  selectedDateMode = mode;
  render();
}

function stepDate(dir) {
  closeDateDropdown();
  if (selectedDateMode === 'month') {
    selectedMonth += dir;
    if (selectedMonth > 12) {
      selectedMonth = 1;
      selectedYear += 1;
    } else if (selectedMonth < 1) {
      selectedMonth = 12;
      selectedYear -= 1;
    }
  } else if (selectedDateMode === 'year') {
    selectedYear += dir;
  }
  dropdownYear = selectedYear;
  render();
}

function jumpToCurrent() {
  closeDateDropdown();
  const now = new Date();
  selectedYear = now.getFullYear();
  selectedMonth = now.getMonth() + 1;
  dropdownYear = selectedYear;
  render();
}

function renderDropdownGrid() {
  const yearText = document.getElementById('acc-dropdown-year-text');
  if (yearText) yearText.textContent = dropdownYear + 543;

  const grid = document.getElementById('acc-month-grid');
  if (!grid) return;

  grid.innerHTML = THAI_MONTHS_SHORT.map((mName, idx) => {
    const mNum = idx + 1;
    const isCurrent = (dropdownYear === selectedYear && mNum === selectedMonth && selectedDateMode === 'month');
    return `<div class="acc-month-tile ${isCurrent ? 'active' : ''}" onclick="selectMonthFromDropdown(${mNum}, event)">${mName}</div>`;
  }).join('');
}

function stepDropdownYear(dir, e) {
  if (e) e.stopPropagation();
  dropdownYear += dir;
  renderDropdownGrid();
}

function selectMonthFromDropdown(m, e) {
  if (e) e.stopPropagation();
  selectedYear = dropdownYear;
  selectedMonth = m;
  selectedDateMode = 'month';
  closeDateDropdown();
  render();
}

function toggleDateDropdown(e) {
  if (e) e.stopPropagation();
  const dropdown = document.getElementById('acc-picker-dropdown');
  if (!dropdown) return;
  if (dropdown.classList.contains('open')) {
    closeDateDropdown();
  } else {
    dropdownYear = selectedYear;
    renderDropdownGrid();
    dropdown.classList.add('open');
  }
}

function closeDateDropdown() {
  const dropdown = document.getElementById('acc-picker-dropdown');
  if (dropdown) dropdown.classList.remove('open');
}

// Close dropdown on outside click
document.addEventListener('click', (e) => {
  const wrap = document.getElementById('acc-stepper-wrap');
  if (wrap && !wrap.contains(e.target)) {
    closeDateDropdown();
  }
});

function updateDateBarUI() {
  ['month', 'year', 'all'].forEach(m => {
    const btn = document.getElementById(`btn-mode-${m}`);
    if (btn) btn.classList.toggle('active', selectedDateMode === m);
  });

  const dateText = document.getElementById('acc-date-text');
  const btnPrev = document.getElementById('btn-step-prev');
  const btnNext = document.getElementById('btn-step-next');
  const quickBtn = document.getElementById('btn-quick-now');
  const badgeText = document.getElementById('acc-badge-text');

  if (selectedDateMode === 'month') {
    if (btnPrev) btnPrev.style.display = 'flex';
    if (btnNext) btnNext.style.display = 'flex';
    if (quickBtn) quickBtn.style.display = 'inline-flex';
    if (dateText) dateText.textContent = `${THAI_MONTHS[selectedMonth - 1]} ${selectedYear + 543}`;
    if (badgeText) badgeText.textContent = `ช่วงข้อมูล: ${THAI_MONTHS_SHORT[selectedMonth - 1]} ${selectedYear + 543}`;
  } else if (selectedDateMode === 'year') {
    if (btnPrev) btnPrev.style.display = 'flex';
    if (btnNext) btnNext.style.display = 'flex';
    if (quickBtn) quickBtn.style.display = 'inline-flex';
    if (dateText) dateText.textContent = `ปี พ.ศ. ${selectedYear + 543}`;
    if (badgeText) badgeText.textContent = `ช่วงข้อมูล: ปี ${selectedYear + 543}`;
  } else {
    if (btnPrev) btnPrev.style.display = 'none';
    if (btnNext) btnNext.style.display = 'none';
    if (quickBtn) quickBtn.style.display = 'none';
    if (dateText) dateText.textContent = 'ข้อมูลสะสมทั้งหมด';
    if (badgeText) badgeText.textContent = 'ช่วงข้อมูล: ทั้งหมด (ไม่กรองวัน)';
  }
}

function orderRevenue(o) {
  if (typeof global.orderRevenue === 'function') return global.orderRevenue(o);
  if (!o) return 0;
  // Cash basis — ตรงกับ computeOrderRevenue() ใน js/data.js
  if (typeof computeOrderRevenue === 'function') return computeOrderRevenue(o, getDB().accounting);
  const PAID_STATUSES = ['picked_up', 'returned', 'completed'];
  if (!PAID_STATUSES.includes(o.status)) {
    if (o.status === 'cancelled_admin' && o.depositSeized) {
      const logged = _sumLoggedIncomeForOrder(o.id, getDB().accounting);
      if (logged > 0 || o.depositPaid) return 0;
      return o.deposit || 200;
    }
    return 0;
  }
  const logged = _sumLoggedIncomeForOrder(o.id, getDB().accounting);
  const totalAmount = (o.total || 0) + (o.walletCreditUsed || 0);
  if (logged > 0) {
    return Math.max(0, totalAmount - logged);
  }
  if (o.id && o.id.startsWith('ORD-POS-')) {
    return totalAmount || (o.items || []).reduce((s, i) => s + (i.total || (i.pricePerDay || 0) * (i.days || 1) * (i.qty || 1)), 0);
  }
  return totalAmount > 0 ? totalAmount : (o.deposit || 0);
}


function renderTabs(db) {
  const branches = (typeof window.ckGetVisibleBranches === 'function')
    ? window.ckGetVisibleBranches(db.branches || [])
    : (db.branches || []);
  const tabs = branches.length > 1
    ? [{ id:'all', name:'ทั้งหมด', color:'#1a1a2e' }, ...branches]
    : branches;
  if (branches.length === 1 && selectedBranch !== branches[0].id) {
    selectedBranch = branches[0].id;
  } else if (selectedBranch !== 'all' && !branches.some(b => b.id === selectedBranch)) {
    selectedBranch = branches.length > 1 ? 'all' : (branches[0]?.id || 'all');
  }
  const tabsEl = document.getElementById('branch-tabs');
  if (!tabsEl) return;
  if (branches.length <= 1) {
    tabsEl.style.display = 'none';
    tabsEl.innerHTML = '';
    return;
  }
  tabsEl.style.display = '';
  tabsEl.innerHTML = tabs.map(b =>
    `<button class="acc-tab ${selectedBranch === b.id ? 'active' : ''}" onclick="switchBranch('${b.id}')">${b.name}</button>`
  ).join('');
}

function switchBranch(id) {
  selectedBranch = id;
  localStorage.setItem('admin_accounting_branch', id);
  const db = getDB();
  renderTabs(db);
  render(db);
}

// Transaction descriptions embed customer names (real user-supplied text, and the
// orders/accounting collections are currently world-writable) — escape before innerHTML.
function escHtml(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c])); }

// ── 3-column dashboard category taxonomy ──────────────────────────────────────────────
// Mirrors admin/pos-compiled.js's own CATEGORIES/GROUPS (DailySummary tab) category-string-
// for-category-string, so an accounting entry logged from either page lands in the exact
// same bucket everywhere — a category name invented fresh here instead would silently split
// the same kind of income/expense into two disagreeing totals depending on which page logged
// it (the exact class of bug this system has been bitten by before). Only the 3 groups this
// page's grid actually shows are listed — POS's own "การตลาด"/"การเงิน" groups aren't relevant
// here. 'รายรับ-ทั่วไป' and 'รายจ่าย-ทั่วไป - ทั้งหมด' are the catch-alls for entries with no
// category at all (old data) or a category string that doesn't match anything known.
const DASH_GROUPS = [
  {
    id: 'daily', title: 'ยอดขายและรายรับร้านกาแฟ', icon: 'bi-cup-hot-fill', cls: 'svc',
    cats: [
      { cat: 'ยอดขายหน้าร้าน (POS)',                     label: 'ขายหน้าร้าน (POS)',   icon: 'bi-shop',                color: '#10b981', dir: 'in' },
      { cat: 'ยอดขายออนไลน์ (รับหน้าร้าน)',              label: 'ออนไลน์รับหน้าร้าน', icon: 'bi-bag-check-fill',      color: '#0ea5e9', dir: 'in' },
      { cat: 'ยอดขายเดลิเวอรี่ (Grab / Shopee / LINE MAN)', label: 'เดลิเวอรี่ / ไรเดอร์', icon: 'bi-bicycle',          color: '#16a34a', dir: 'in' },
      { cat: 'ขายเครื่องดื่ม & เบเกอรี่',               label: 'เครื่องดื่ม & เบเกอรี่', icon: 'bi-cup-straw',         color: '#f59e0b', dir: 'in' },
      { cat: 'ขายเมล็ดกาแฟ / สินค้าหน้าร้าน',            label: 'เมล็ดกาแฟ / สินค้า',  icon: 'bi-box-seam-fill',       color: '#14b8a6', dir: 'in' },
      { cat: 'รับจัดเบรก / เหมาเครื่องดื่ม',             label: 'รับจัดเบรก',          icon: 'bi-calendar-check-fill', color: '#8b5cf6', dir: 'in' },
      { cat: 'เพิ่มทุน',                                  label: 'เพิ่มทุน',             icon: 'bi-piggy-bank-fill',     color: '#0284c7', dir: 'in' },
      { cat: 'ดอกเบี้ยรับ / อื่นๆ',                      label: 'ดอกเบี้ย / อื่นๆ',   icon: 'bi-percent',             color: '#64748b', dir: 'in' },
      { cat: 'รายรับ-ทั่วไป',                             label: 'รายรับ-ทั่วไป',      icon: 'bi-three-dots',          color: '#94a3b8', dir: 'in' }
    ]
  },
  {
    id: 'materials', title: 'วัตถุดิบ & พาชนะ / บรรจุภัณฑ์', icon: 'bi-basket2-fill', cls: 'team',
    cats: [
      { cat: 'ซื้อวัตถุดิบ (รวม)',                        label: 'ซื้อวัตถุดิบ (รวม)', icon: 'bi-basket-fill',        color: '#ea580c', dir: 'out' },
      { cat: 'เมล็ดกาแฟคั่ว',                            label: 'เมล็ดกาแฟคั่ว',       icon: 'bi-cup-hot',            color: '#92400e', dir: 'out' },
      { cat: 'นมสด / นมข้น / วิปครีม',                   label: 'นมสด / นมข้น',        icon: 'bi-droplet-half',       color: '#0284c7', dir: 'out' },
      { cat: 'ผงชา / มัทฉะ / โกโก้',                      label: 'ผงชา / มัทฉะ',        icon: 'bi-cup',                color: '#16a34a', dir: 'out' },
      { cat: 'ไซรัป / น้ำเชื่อม / น้ำผึ้ง',               label: 'ไซรัป / น้ำเชื่อม',   icon: 'bi-moisture',           color: '#f59e0b', dir: 'out' },
      { cat: 'วัตถุดิบเบเกอรี่ / โทสต์',                 label: 'วัตถุดิบเบเกอรี่',    icon: 'bi-cake2',              color: '#db2777', dir: 'out' },
      { cat: 'น้ำแข็ง / น้ำดื่ม',                         label: 'น้ำแข็ง / น้ำดื่ม',   icon: 'bi-snow',               color: '#0ea5e9', dir: 'out' },
      { cat: 'วัตถุดิบอาหารสด',                          label: 'วัตถุดิบอาหารสด',     icon: 'bi-egg-fried',          color: '#dc2626', dir: 'out' },
      { cat: 'ซื้อพาชนะ / บรรจุภัณฑ์ (รวม)',              label: 'ซื้อพาชนะ (รวม)',     icon: 'bi-box2-fill',          color: '#7c3aed', dir: 'out' },
      { cat: 'แก้วกาแฟ (ร้อน / เย็น)',                   label: 'แก้วกาแฟ',             icon: 'bi-cup-straw',          color: '#6366f1', dir: 'out' },
      { cat: 'ฝาแก้ว / ปลอกสวมแก้ว',                     label: 'ฝาแก้ว / ปลอกสวม',    icon: 'bi-disc',               color: '#8b5cf6', dir: 'out' },
      { cat: 'หลอดดูด / ช้อนคน',                          label: 'หลอดดูด / ช้อนคน',    icon: 'bi-slash-lg',           color: '#64748b', dir: 'out' },
      { cat: 'ถุงหิ้ว / ถุงกระดาษ / กล่องขนม',           label: 'ถุงหิ้ว / กล่องขนม',  icon: 'bi-bag-fill',           color: '#f97316', dir: 'out' },
      { cat: 'กระดาษทิชชู่ / แพ็คเกจจิ้ง',               label: 'ทิชชู่ / แพ็คเกจ',    icon: 'bi-layers-fill',        color: '#94a3b8', dir: 'out' }
    ]
  },
  {
    id: 'overhead', title: 'ค่าจ้าง & ฟิกคอสประจำร้าน', icon: 'bi-building-fill', cls: 'fixed',
    cats: [
      { cat: 'ค่าเช่าสถานที่',                           label: 'ค่าเช่าสถานที่',      icon: 'bi-house-door-fill',    color: '#f97316', dir: 'out' },
      { cat: 'ค่าไฟ',                                    label: 'ค่าไฟ',               icon: 'bi-lightning-charge-fill', color: '#eab308', dir: 'out' },
      { cat: 'ค่าน้ำ',                                   label: 'ค่าน้ำ',              icon: 'bi-droplet-fill',       color: '#0ea5e9', dir: 'out' },
      { cat: 'ค่าน้ำ-ไฟ (รวม)',                          label: 'ค่าน้ำ-ไฟ (รวม)',     icon: 'bi-lightning-fill',     color: '#eab308', dir: 'out' },
      { cat: 'ค่าแก๊ส / เชื้อเพลิง',                     label: 'ค่าแก๊ส / เชื้อเพลิง', icon: 'bi-fire',              color: '#dc2626', dir: 'out' },
      { cat: 'ค่าอินเทอร์เน็ต / Wi-Fi',                   label: 'อินเทอร์เน็ต / Wi-Fi', icon: 'bi-wifi',              color: '#3b82f6', dir: 'out' },
      { cat: 'ค่าโทรศัพท์',                              label: 'โทรศัพท์',            icon: 'bi-telephone-fill',     color: '#64748b', dir: 'out' },
      { cat: 'เงินเดือนพนักงาน',                          label: 'เงินเดือนพนักงาน',    icon: 'bi-cash-stack',         color: '#16a34a', dir: 'out' },
      { cat: 'ค่าจ้างพาร์ทไทม์ / รายวัน',                label: 'ค่าจ้างพาร์ทไทม์',    icon: 'bi-person-badge-fill',  color: '#3b82f6', dir: 'out' },
      { cat: 'OT',                                       label: 'OT',                  icon: 'bi-clock-history',      color: '#2563eb', dir: 'out' },
      { cat: 'โบนัส / ค่าคอมมิชชั่น',                    label: 'โบนัส / ค่าคอม',      icon: 'bi-gift-fill',          color: '#ea580c', dir: 'out' },
      { cat: 'ค่าสวัสดิการพนักงาน',                      label: 'สวัสดิการพนักงาน',    icon: 'bi-heart-fill',         color: '#8b5cf6', dir: 'out' },
      { cat: 'ค่าซ่อมบำรุงเครื่องชง / อุปกรณ์ร้าน',     label: 'ซ่อมบำรุงเครื่องชง',  icon: 'bi-tools',              color: '#ef4444', dir: 'out' },
      { cat: 'ค่าวัสดุสิ้นเปลือง / ทำความสะอาด',         label: 'วัสดุสิ้นเปลือง',     icon: 'bi-stars',              color: '#a855f7', dir: 'out' },
      { cat: 'ค่าคอมมิชชั่นแอพเดลิเวอรี่ (GP)',         label: 'ค่า GP เดลิเวอรี่',   icon: 'bi-percent',            color: '#db2777', dir: 'out' },
      { cat: 'ค่าการตลาด / โปรโมท / ยิงแอด',             label: 'การตลาด / โปรโมท',    icon: 'bi-megaphone-fill',     color: '#f59e0b', dir: 'out' },
      { cat: 'ค่าวัสดุสำนักงาน',                         label: 'วัสดุสำนักงาน',       icon: 'bi-pencil-fill',        color: '#64748b', dir: 'out' },
      { cat: 'ภาษี / ค่าธรรมเนียม',                      label: 'ภาษี / ค่าธรรมเนียม', icon: 'bi-receipt',            color: '#475569', dir: 'out' },
      { cat: 'รายจ่าย-ทั่วไป',                           label: 'รายจ่าย-ทั่วไป',      icon: 'bi-dash-circle-fill',   color: '#94a3b8', dir: 'out' },
      { cat: 'รายจ่าย-ทั่วไป - ทั้งหมด',                 label: 'รายจ่ายทั่วไปอื่นๆ',  icon: 'bi-dash-circle-fill',   color: '#94a3b8', dir: 'out' }
    ]
  }
];
function getDashGroups() {
  const groups = DASH_GROUPS.map(g => ({ ...g, cats: [...g.cats] }));
  const seen = new Set(groups.flatMap(g => g.cats.map(c => c.cat)));
  const dynCats = (global.MalaFinanceKit && typeof global.MalaFinanceKit.getCategories === 'function')
    ? global.MalaFinanceKit.getCategories()
    : [];
  dynCats.forEach(c => {
    if (!c || !c.name || seen.has(c.name)) return;
    seen.add(c.name);
    if (c.dir === 'in') {
      groups[0].cats.push({ cat: c.name, label: c.name, icon: 'bi-plus-circle-fill', color: '#10b981', dir: 'in' });
    } else if (c.group === 'ingredients' || c.group === 'packaging') {
      groups[1].cats.push({ cat: c.name, label: c.name, icon: c.group === 'packaging' ? 'bi-box-seam-fill' : 'bi-basket2-fill', color: c.group === 'packaging' ? '#7c3aed' : '#ea580c', dir: 'out' });
    } else {
      groups[2].cats.push({ cat: c.name, label: c.name, icon: 'bi-receipt-cutoff', color: '#475569', dir: 'out' });
    }
  });
  return groups;
}
// Flat lookup used by the modal's category <select> and by resolveEntryCategory().
const DASH_CAT_FLAT = DASH_GROUPS.flatMap(g => g.cats.map(c => ({ ...c, group: g.title })));

function resolveEntryCategory(e) {
  if (e.category) {
    if (DASH_CAT_FLAT.some(c => c.cat === e.category)) return e.category;
    const dynCats = (global.MalaFinanceKit && typeof global.MalaFinanceKit.getCategories === 'function')
      ? global.MalaFinanceKit.getCategories()
      : [];
    if (dynCats.some(c => c && c.name === e.category)) return e.category;
  }
  if (e.readonly) return e.type === 'deposit' ? 'รายจ่าย-ทั่วไป' : 'ยอดขายหน้าร้าน (POS)';
  return e.type === 'expense' ? 'รายจ่าย-ทั่วไป' : 'รายรับ-ทั่วไป';
}

function getDeletedCashDepositTimestamps() {
  const tsList = [];
  const collect = (arr) => {
    if (!Array.isArray(arr)) return;
    arr.forEach(id => {
      const m = String(id || '').match(/^dep_[^_]+_(\d+)(?:_|$)/);
      if (m) tsList.push(Number(m[1]));
    });
  };
  try {
    const raw = localStorage.getItem('pos_deleted_ids');
    if (raw) {
      const parsed = JSON.parse(raw);
      collect(parsed && parsed.dailyCash);
    }
  } catch (e) {}
  try {
    if (window._accDeletedDepositIds) collect(Array.from(window._accDeletedDepositIds));
  } catch (e) {}
  return tsList;
}

function isOrphanedDeletedDepositTx(e, deletedDepTimestamps) {
  if (!e || !deletedDepTimestamps || !deletedDepTimestamps.length) return false;
  const id = String(e.id || '');
  const m = id.match(/^tx_dep_(?:out|in|fee)_(\d+)/);
  if (!m) return false;
  const txTs = Number(m[1]);
  return deletedDepTimestamps.some(depTs => Math.abs(txTs - depTs) <= 10);
}

function isInternalCashDepositEntry(e) {
  if (!e) return false;
  const id = String(e.id || '');
  const cat = String(e.category || '');
  const desc = String(e.description || e.desc || e.item || '');
  if (e.isDeposit || e.isInternalTransfer) return true;
  if (cat === 'ขึ้นเงินโอน') return true;
  if (id.startsWith('tx_dep_out_') || id.startsWith('tx_dep_in_')) return true;
  if ((cat === 'โอนเงินเข้าบัญชี' || cat === 'นำเงินสดเข้าบัญชี') && desc.includes('ขึ้นเงินสด')) return true;
  return false;
}

// Matches admin/pos-compiled.js's DailySummary group cards exactly: every category in the
// group always renders (even at 0 รายการ, shown as "—"), ranked by activity — no top-N cut,
// no separate "อื่นๆ" accordion. "ดูทั้งหมด" collapses/expands the whole card instead.
function renderDashboard(allEntries) {
  const grid = document.getElementById('acc-dashboard-grid');
  if (!grid) return;

  const val = (n, cls) => n > 0 ? `<span class="val ${cls}">฿${n.toLocaleString('th-TH')}</span>` : `<span class="val ${cls}">—</span>`;

  const activeEntries = (allEntries || []).filter(e => !e.excludeFromTotals && !e.isAuditLog && !isInternalCashDepositEntry(e));
  const expandedList = [];
  activeEntries.forEach(e => {
    if (e.payrollBreakdown && (e.source === 'payroll' || (e.id && e.id.startsWith('PAYROLL-')))) {
      const b = e.payrollBreakdown;
      expandedList.push({ ...e, category: 'ค่าจ้าง - พนง.', amount: b.netTotal || e.amount, isSummaryOnly: true });
      if (b.netSalaryPay > 0) expandedList.push({ ...e, category: 'เงินเดือน', amount: b.netSalaryPay });
      if (b.otPay > 0) expandedList.push({ ...e, category: 'OT', amount: b.otPay });
      if (b.kpiPay > 0) expandedList.push({ ...e, category: 'KPI', amount: b.kpiPay });
      if (b.bonusPay > 0) expandedList.push({ ...e, category: 'โบนัส', amount: b.bonusPay });
      if (b.welfarePay > 0) expandedList.push({ ...e, category: 'ค่าสวัสดิการ - ทั้งหมด', amount: b.welfarePay });
    } else {
      expandedList.push(e);
    }
  });

  grid.innerHTML = getDashGroups().map(g => {
    const cats = g.cats.map(c => {
      const rows = expandedList.filter(e => resolveEntryCategory(e) === c.cat);
      const isSummary = c.cat === 'ค่าจ้าง - พนง.' && rows.some(r => r.isSummaryOnly);
      const inAmt = rows.filter(r => r.type === 'income' || r.type === 'deposit').reduce((s, r) => s + r.amount, 0);
      const outAmt = rows.filter(r => r.type === 'expense').reduce((s, r) => s + r.amount, 0);
      return { ...c, count: rows.length, inAmt, outAmt, isSummaryOnly: isSummary };
    }).sort((a, b) => (b.inAmt + b.outAmt) - (a.inAmt + a.outAmt));

    const activeCount = cats.filter(c => c.count > 0).length;
    const groupIn = cats.reduce((s, c) => s + c.inAmt, 0);
    const groupOut = cats.filter(c => !c.isSummaryOnly).reduce((s, c) => s + c.outAmt, 0);

    const itemRow = (c, idx) => {
      const isGray = !!c.isSummaryOnly;
      const iconBg = isGray ? '#94a3b8' : c.color;
      const expVal = c.outAmt > 0
        ? `<span class="val ${isGray ? 'val-gray' : 'exp'}" style="${isGray ? 'color:#94a3b8;font-weight:700' : ''}">฿${c.outAmt.toLocaleString('th-TH')}${isGray ? ' <small style="font-size:0.65rem;opacity:0.85">(ยอดรวม)</small>' : ''}</span>`
        : `<span class="val ${isGray ? 'val-gray' : 'exp'}">—</span>`;
      return `
      <div class="dash-item">
        <div class="dash-item-name-wrap">
          <span class="dash-item-rank">${idx + 1}</span>
          <span class="dash-item-icon" style="background:${iconBg}"><i class="bi ${c.icon}"></i></span>
          <div class="dash-item-info">
            <span style="${isGray ? 'color:#64748b;font-weight:700' : ''}">${escHtml(c.label)}</span>
            <span class="dash-item-count" style="${isGray ? 'color:#94a3b8' : ''}">${c.count} รายการ${isGray ? ' · ยอดสรุปไม่คำนวณซ้ำ' : ''}</span>
          </div>
        </div>
        ${val(c.inAmt, 'inc')}
        ${expVal}
      </div>`;
    };

    return `
      <div class="dash-col">
        <div class="dash-header" onclick="toggleDashCol(this)">
          <div class="dash-title-wrap">
            <div class="dash-icon ${g.cls}"><i class="bi ${g.icon}"></i></div>
            <div>
              <div class="dash-title">${g.title}</div>
              <div class="dash-subtitle ${g.cls}">${activeCount} หมวดหมู่ที่มีรายการ</div>
            </div>
          </div>
          <div class="dash-btn-all">ดูทั้งหมด <i class="bi bi-chevron-up"></i></div>
        </div>
        <div class="dash-body">
          <div class="dash-sum-box">
            <div class="dash-sum-label">สรุปยอดกลุ่มนี้</div>
            <div class="dash-sum-row">
              <div class="dash-sum-item"><span class="lbl" style="color:#10b981">รายรับ</span>${val(groupIn, 'inc')}</div>
              <div class="dash-sum-item"><span class="lbl" style="color:#ef4444">รายจ่าย</span>${val(groupOut, 'exp')}</div>
            </div>
          </div>
          <div class="dash-list-header"><div>หมวดหมู่</div><div>รายรับ</div><div>รายจ่าย</div></div>
          ${cats.map((c, i) => itemRow(c, i)).join('')}
        </div>
      </div>`;
  }).join('');
}

function toggleDashCol(header) {
  header.classList.toggle('collapsed');
  const icon = header.querySelector('.dash-btn-all i');
  if (icon) icon.className = header.classList.contains('collapsed') ? 'bi bi-chevron-right' : 'bi bi-chevron-up';
}

function render(db) {
  db = db || getDB();
  const branches = (typeof window.ckGetVisibleBranches === 'function')
    ? window.ckGetVisibleBranches(db.branches || [])
    : (db.branches || []);
  const allowedBranchIds = new Set(branches.map(b => b.id));
  const defaultBranchId = branches[0]?.id || 'trust';
  const branchInView = (bid) => selectedBranch === 'all'
    ? (allowedBranchIds.size === 0 || allowedBranchIds.has(bid || defaultBranchId))
    : (bid || defaultBranchId) === selectedBranch;
  const orders = db.orders || [];
  const entries = db.accounting || [];

  updateDateBarUI();

  // 1. POS Receipts income rows (from posReceipts collection)
  const posRows = (_posReceipts || [])
    .filter(r => branchInView(r.branchId))
    .map(r => {
      const isFine = r.type === 'fine' || (r.note && r.note.includes('ปรับ'));
      const rcptNo = r.receiptNo || (r.id ? r.id.replace(/^POS-RCP-/, 'R') : 'R-POS');
      return {
        id: r._docId || r.id || ('pos_' + (r.receiptNo || r.orderId || Math.random())),
        type: isFine ? 'deposit' : 'income',
        branchId: r.branchId || defaultBranchId,
        amount: Number(r.total || 0),
        desc: `ใบเสร็จ POS (${rcptNo}) — ${r.customerName || 'ลูกค้าหน้าร้าน'}`,
        date: normalizeDateStr(r.createdAt || r.rentDate || ''),
        category: isFine ? 'รายจ่าย-ทั่วไป' : 'ยอดขายหน้าร้าน (POS)',
        source: 'pos',
        orderId: r.orderId || '',
        readonly: true
      };
    });

  // 2. Orders income rows (from orders collection, unlogged revenue portion)
  const incomeRows = orders
    .filter(o => orderRevenue(o) > 0)
    .filter(o => branchInView(o.branchId))
    .map(o => {
      const isPos = o.id && (o.id.startsWith('ORD-POS-') || o.id.startsWith('ORD-TRUST-'));
      const isCancelled = o.status === 'cancelled_admin';
      let desc = '';
      if (isCancelled) {
        desc = `ยกเลิกบิล — ${o.customerName || 'ลูกค้า'} (${o.id})`;
      } else if (isPos) {
        desc = `ยอดขายหน้าร้าน (POS) — ${o.customerName || 'ลูกค้าหน้าร้าน'} (${o.id})`;
      } else {
        desc = `ออร์เดอร์ออนไลน์ — ${o.customerName || 'ลูกค้า'} (${o.id})`;
      }
      return {
        id: 'ord_' + o.id,
        type: isCancelled ? 'deposit' : 'income',
        branchId: o.branchId || defaultBranchId,
        amount: orderRevenue(o),
        desc: desc,
        date: normalizeDateStr(o.createdAt || o.startDate || o.createdDate || ''),
        category: isCancelled ? 'รายจ่าย-ทั่วไป' : (isPos ? 'ยอดขายหน้าร้าน (POS)' : 'ยอดขายออนไลน์ (รับหน้าร้าน)'),
        source: 'orders',
        orderId: o.id,
        readonly: true
      };
    });

  // 3. Ledger entries (from db.accounting — Single Source of Truth for cash, transfer, POS cashier, and manual entries)
  const deletedDepTimestamps = getDeletedCashDepositTimestamps();
  const manualRows = entries
    .filter(e => branchInView(e.branchId))
    .filter(e => !isOrphanedDeletedDepositTx(e, deletedDepTimestamps))
    .filter(e => {
      if (e.type !== 'income') return true;
      const rawDesc = e.description || e.desc || '';
      const orderId = e.orderId || (e.id && e.id.startsWith('TX-') ? (e.id.match(/ORD-[A-Za-z0-9_-]+/)||[''])[0] : (rawDesc.match(/ORD-[A-Za-z0-9_-]+/)||[''])[0]);
      if (!orderId) return true;
      const matched = (orders || []).find(o => o.id === orderId);
      if (!matched) return true;
      if (['rejected', 'cancelled_timeout'].includes(matched.status)) return false;
      if (matched.status === 'cancelled_admin' && !matched.depositSeized && !(e.id || '').startsWith('TX-CANCEL-')) return false;
      return true;
    })
    .map(e => {
      const id = e.id || '';
      const rawDesc = e.description || e.desc || '';
      const oid = e.orderId || (id.startsWith('TX-') ? (id.match(/ORD-[A-Za-z0-9_-]+/) || [''])[0] : (rawDesc.match(/ORD-[A-Za-z0-9_-]+/) || [''])[0]);
      const matchedOrd = oid ? (orders || []).find(o => o && o.id === oid) : null;
      const isOrderActive = !!(matchedOrd && !['rejected', 'cancelled_timeout', 'cancelled_admin', 'cancelled'].includes(matchedOrd.status));
      const isPos = id.startsWith('TX-POS-') || id.startsWith('TX-POS') || e.source === 'pos';
      const isOrder = id.startsWith('TX-DEP-') || id.startsWith('TX-PKP-') || id.startsWith('TX-POS-BAL-') || id.startsWith('TX-ADJ-') || !!e.orderId;
      const isPayroll = id.startsWith('PAYROLL-') || ['ค่าจ้าง - พนง.', 'เงินเดือน', 'KPI', 'OT', 'โบนัส'].includes(e.category);
      return {
        ...e,
        amount: Number(e.amount || 0),
        date: normalizeDateStr(e.date || ''),
        source: isPayroll ? 'payroll' : (isPos ? 'pos' : (isOrder ? 'orders' : (e.source || 'accounting'))),
        readonly: isOrderActive || (!!e.readonly && !oid)
      };
    });

  let periodText = '';
  if (selectedDateMode === 'month') {
    periodText = `${THAI_MONTHS[selectedMonth - 1]} ${selectedYear + 543}`;
  } else if (selectedDateMode === 'year') {
    periodText = `ปี ${selectedYear + 543}`;
  } else {
    periodText = 'สะสมทั้งหมด';
  }

  // Check if viewing past period and whether historical data has been loaded
  const nowD = new Date();
  const curYearCE = nowD.getFullYear();
  const curMonthIdx = nowD.getMonth() + 1; // 1-12
  const isPastPeriod = (selectedDateMode === 'month' && (selectedYear < curYearCE || (selectedYear === curYearCE && selectedMonth < curMonthIdx))) ||
                       (selectedDateMode === 'year' && selectedYear < curYearCE) ||
                       (selectedDateMode === 'all');
  const periodKey = selectedDateMode === 'month' 
    ? `${selectedYear}-${String(selectedMonth).padStart(2, '0')}`
    : (selectedDateMode === 'year' ? `year-${selectedYear}` : 'all-time');

  if (!window._loadedHistoricalAccountingMonths) {
    window._loadedHistoricalAccountingMonths = new Set();
    window._loadedHistoricalAccountingMonths.add(`${curYearCE}-${String(curMonthIdx).padStart(2, '0')}`);
  }
  const isHistoricalLoaded = !isPastPeriod || window._loadedHistoricalAccountingMonths.has(periodKey);

  // Tailored banner for historical / closed accounting period with on-demand load button
  const accHistBanner = document.getElementById('acc-historical-banner');
  if (accHistBanner) {
    if (!isHistoricalLoaded) {
      accHistBanner.style.display = 'block';
      accHistBanner.innerHTML = `
        <div class="acc-historical-box" style="background:linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);border:1.5px solid #cbd5e1;border-radius:14px;padding:12px 18px;margin-bottom:16px;display:flex;align-items:center;justify-content:space-between;gap:14px;box-shadow:0 2px 8px rgba(0,0,0,0.04);flex-wrap:wrap">
          <div style="display:flex;align-items:center;gap:12px;min-width:260px;flex:1">
            <div style="width:38px;height:38px;border-radius:10px;background:#e2e8f0;display:flex;align-items:center;justify-content:center;color:#334155;font-size:1.15rem;flex-shrink:0"><i class="bi bi-clock-history"></i></div>
            <div>
              <div style="font-weight:700;font-size:0.9rem;color:#0f172a">📊 ข้อมูลบัญชีย้อนหลังงวด ${periodText} (ยังไม่ได้โหลด)</div>
              <div style="font-size:0.78rem;color:#64748b">งวดในอดีตถูกพักการโหลดอัตโนมัติ เพื่อประหยัดโควตาและเพิ่มความเร็ว — กดปุ่มเพื่อโหลดข้อมูลของงวดนี้</div>
            </div>
          </div>
          <button type="button" class="btn btn-primary btn-load-hist-acc" onclick="loadHistoricalAccountingPeriod('${selectedDateMode}', ${selectedYear}, ${selectedMonth})" style="background:linear-gradient(135deg,#1e3a8a,#2563eb);color:#fff;border:none;border-radius:10px;padding:9px 18px;font-size:0.84rem;font-weight:700;cursor:pointer;white-space:nowrap;display:inline-flex;align-items:center;gap:7px;box-shadow:0 3px 10px rgba(37,99,235,0.25);transition:all 0.2s">
            <i class="bi bi-cloud-arrow-down-fill"></i> โหลดข้อมูลย้อนหลัง (${periodText})
          </button>
        </div>
      `;
    } else if (isPastPeriod) {
      accHistBanner.style.display = 'block';
      accHistBanner.innerHTML = `
        <div class="acc-historical-box" style="background:#f0fdf4;border:1.5px solid #bbf7d0;border-radius:12px;padding:8px 16px;margin-bottom:16px;display:flex;align-items:center;justify-content:space-between;font-size:0.82rem;color:#166534">
          <span><i class="bi bi-check-circle-fill" style="margin-right:6px;color:#16a34a"></i>โหลดข้อมูลบัญชีย้อนหลังงวด ${periodText} ครบถ้วนแล้ว (บันทึกในแคช)</span>
          <span style="font-size:0.75rem;color:#15803d;background:#dcfce7;border:1px solid #bbf7d0;padding:2px 8px;border-radius:6px;font-weight:700">แคชพร้อมใช้</span>
        </div>
      `;
    } else {
      accHistBanner.style.display = 'none';
      accHistBanner.innerHTML = '';
    }
  }

  const lblInc = document.getElementById('sum-income-label');
  const lblExp = document.getElementById('sum-expense-label');
  const lblBal = document.getElementById('sum-balance-label');
  if (lblInc) lblInc.textContent = `💰 รายได้รวม (${periodText})`;
  if (lblExp) lblExp.textContent = `📤 รายจ่ายรวม (${periodText})`;
  if (lblBal) lblBal.textContent = `📊 คงเหลือสุทธิ (${periodText})`;

  if (!isHistoricalLoaded) {
    document.getElementById('sum-income').textContent = '฿0';
    document.getElementById('sum-expense').textContent = '฿0';
    document.getElementById('sum-balance').textContent = '฿0';
    document.getElementById('sum-balance').style.color = '#64748b';
    document.getElementById('sum-income-sub').textContent = 'รอโหลดข้อมูลย้อนหลัง';
    document.getElementById('sum-expense-sub').textContent = 'รอโหลดข้อมูลย้อนหลัง';
    document.getElementById('sum-balance-sub').textContent = 'กดปุ่มโหลดข้อมูลด้านบน';
    if (document.getElementById('tx-count')) document.getElementById('tx-count').textContent = (typeof all !== 'undefined' ? all.length : 0) + ' รายการ';

    const srcBadge = document.getElementById('acc-source-text');
    if (srcBadge) srcBadge.textContent = 'รอโหลดข้อมูลย้อนหลัง';

    const txEmpty = document.getElementById('tx-empty');
    if (txEmpty) {
      txEmpty.style.display = 'block';
      txEmpty.innerHTML = `
        <div style="text-align:center;padding:36px 16px;color:#64748b">
          <div style="width:48px;height:48px;border-radius:12px;background:#f1f5f9;display:inline-flex;align-items:center;justify-content:center;color:#64748b;font-size:1.5rem;margin-bottom:12px">
            <i class="bi bi-cloud-arrow-down"></i>
          </div>
          <div style="font-size:0.95rem;font-weight:700;color:#1e293b;margin-bottom:4px">ข้อมูลบัญชีย้อนหลังงวด ${periodText} ยังไม่ได้โหลด</div>
          <div style="font-size:0.8rem;color:#64748b;max-width:380px;margin:0 auto 14px auto">ระบบพักการโหลดข้อมูลในอดีตอัตโนมัติ เพื่อประหยัดโควตาและเพิ่มความเร็ว</div>
          <button type="button" class="btn btn-primary btn-load-hist-acc" onclick="loadHistoricalAccountingPeriod('${selectedDateMode}', ${selectedYear}, ${selectedMonth})" style="background:linear-gradient(135deg,#1e3a8a,#2563eb);color:#fff;border:none;border-radius:10px;padding:9px 20px;font-size:0.84rem;font-weight:700;cursor:pointer;display:inline-flex;align-items:center;gap:7px;box-shadow:0 3px 10px rgba(37,99,235,0.25)">
            <i class="bi bi-cloud-arrow-down-fill"></i> กดโหลดข้อมูลย้อนหลังงวด ${periodText}
          </button>
        </div>
      `;
    }
    if (document.getElementById('tx-body')) document.getElementById('tx-body').innerHTML = '';
    renderDashboard([]);
    renderRentalReport([], [], []);
    renderCrossBranchSection(db, [], []);
    return;
  }

  // Filter by selected date mode
  const filteredPosRows = posRows.filter(r => matchesDateFilter(r.date));
  const filteredIncomeRows = incomeRows.filter(r => matchesDateFilter(r.date));
  const filteredManualRows = manualRows.filter(r => matchesDateFilter(r.date));

  // Combine ledger rows without double-counting posReceipts (which are already in entries as TX-POS-*)
  const all = [...filteredIncomeRows, ...filteredManualRows].sort((a, b) => {
    const da = normalizeDateStr(a.date);
    const db = normalizeDateStr(b.date);
    return db.localeCompare(da);
  });

  renderDashboard(all);

  // Totals (exclude audit logs & internal cash-to-transfer deposits from operating revenue/expense)
  const operatingRows = all.filter(r => !r.excludeFromTotals && !r.isAuditLog && !isInternalCashDepositEntry(r));
  const totalIncome = operatingRows.filter(r => r.type === 'income' || r.type === 'deposit').reduce((s, r) => s + (r.amount || 0), 0);
  const totalExpense = operatingRows.filter(r => r.type === 'expense').reduce((s, r) => s + (r.amount || 0), 0);
  const balance = totalIncome - totalExpense;

  // Filter orders/entries for rental report
  const filteredOrders = orders.filter(o => matchesDateFilter(o.createdAt || o.startDate || o.createdDate));
  const filteredEntries = entries.filter(e => matchesDateFilter(e.date) && !isOrphanedDeletedDepositTx(e, deletedDepTimestamps) && !isInternalCashDepositEntry(e));
  const filteredPosForReport = (_posReceipts || []).filter(r => matchesDateFilter(r.createdAt || r.rentDate));
  renderRentalReport(filteredOrders, filteredEntries, filteredPosForReport);
  renderCrossBranchSection(db, filteredOrders, filteredPosForReport);

  const posCount = all.filter(r => r.source === 'pos').length;
  const bookingCount = all.filter(r => r.source === 'orders').length;
  const manualCount = all.filter(r => r.source === 'accounting').length;

  document.getElementById('sum-income').textContent = '฿' + totalIncome.toLocaleString('th-TH');
  document.getElementById('sum-expense').textContent = '฿' + totalExpense.toLocaleString('th-TH');
  document.getElementById('sum-balance').textContent = '฿' + balance.toLocaleString('th-TH');
  document.getElementById('sum-balance').style.color = balance >= 0 ? '#16a34a' : '#e94560';
  document.getElementById('sum-income-sub').textContent = `จาก POS ${posCount} รายการ · ออนไลน์ ${bookingCount} รายการ`;
  document.getElementById('sum-expense-sub').textContent = `${operatingRows.filter(e => e.type === 'expense').length} รายการรายจ่าย`;
  document.getElementById('sum-balance-sub').textContent = 'รายได้ − รายจ่าย';
  if (document.getElementById('tx-count')) document.getElementById('tx-count').textContent = (typeof all !== 'undefined' ? all.length : 0) + ' รายการ';

  const srcBadge = document.getElementById('acc-source-text');
  if (srcBadge) {
    srcBadge.textContent = `POS: ${posCount} | ออนไลน์: ${bookingCount} | บันทึก: ${manualCount}`;
  }
  } // end render()

  function initAccounting() {
    if (typeof document === 'undefined' || !document.getElementById('acc-dashboard-grid')) return;
    updateDateBarUI();
    render();
  }

  if (typeof document !== 'undefined') {
    document.addEventListener('click', (e) => {
      const wrap = document.getElementById('acc-stepper-wrap');
      if (wrap && !wrap.contains(e.target)) closeDateDropdown();
    });
  }

  if (typeof global.addEventListener === 'function') {
    const _accSync = () => {
      const host = typeof document !== 'undefined' ? document.getElementById('mala-accounting-host') : null;
      if (!host || host.style.display !== 'none') render();
    };
    global.addEventListener('accounting-updated', _accSync);
    global.addEventListener('db-ready', _accSync);
  }

  // Expose DOM onclick handlers cleanly + MalaAccounting API
  Object.assign(global, {
    setDateMode,
    stepDate,
    jumpToCurrent,
    stepDropdownYear,
    selectMonthFromDropdown,
    toggleDateDropdown,
    closeDateDropdown,
    switchBranch,
    toggleDashCol,
    loadHistoricalAccountingPeriod
  });

  global.MalaAccounting = {
    render: function () {
      updateDateBarUI();
      render();
    },
    switchBranch,
    setDateMode,
    getState: function () {
      return { selectedBranch, selectedDateMode, selectedYear, selectedMonth };
    }
  };

  if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') {
      document.addEventListener('DOMContentLoaded', initAccounting);
    } else {
      initAccounting();
    }
  }
})(typeof window !== 'undefined' ? window : globalThis);
