/**
 * Mala Finance Kit — Trust Café & Bistro Accounting Dashboard (Tab 4: บัญชี)
 * Monochrome Black / Gray / White Theme + Semantic Accents (Red Expense/Negative, Green Profit/Sync, Blue Average)
 * Powered by Single-Copy Incremental Period Snapshot Engine & 4-Tab Cross-Verification.
 */
(function (global) {
  'use strict';

  let selectedBranch = localStorage.getItem('mala_accounting_branch') || localStorage.getItem('admin_accounting_branch') || 'all';
  let selectedDateMode = 'month'; // 'month' | 'year' | 'all'
  const _nowInit = new Date();
  let selectedYear = _nowInit.getFullYear();
  let selectedMonth = _nowInit.getMonth() + 1;
  let dropdownYear = selectedYear;
  let _lastReconcileResult = null;
  let _lastSnapshot = null;

  function escHtml(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, c => ({
      '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[c]));
  }

  function formatBaht(n) {
    const v = Math.round(Number(n) || 0);
    return (v < 0 ? '-฿' : '฿') + Math.abs(v).toLocaleString('th-TH');
  }

  // Fallback helper only used if MalaFinanceKit snapshot engine is unavailable
  function _fallbackEnsureCE(val) {
    if (typeof global.ensureCE === 'function') return global.ensureCE(val);
    if (!val) return '';
    return String(val).slice(0, 10);
  }

  // Trust Café 3-Column Taxonomy (100% aligned with บันทึกรายการ & สรุปรายวัน)
  const DASH_GROUPS = [
    {
      id: 'daily',
      title: 'ยอดขายและรายรับร้านกาแฟ',
      icon: 'bi-cup-hot-fill',
      cls: 'svc',
      cats: [
        { cat: 'ยอดขายหน้าร้าน (POS)',                     label: 'ขายหน้าร้าน (POS)',      icon: 'bi-shop',                dir: 'in' },
        { cat: 'ยอดขายออนไลน์ (รับหน้าร้าน)',              label: 'ออนไลน์รับหน้าร้าน',    icon: 'bi-bag-check-fill',      dir: 'in' },
        { cat: 'ยอดขายเดลิเวอรี่ (Grab / Shopee / LINE MAN)', label: 'เดลิเวอรี่ / ไรเดอร์', icon: 'bi-bicycle',            dir: 'in' },
        { cat: 'ขายเครื่องดื่ม & เบเกอรี่',               label: 'เครื่องดื่ม & เบเกอรี่', icon: 'bi-cup-straw',           dir: 'in' },
        { cat: 'ขายเมล็ดกาแฟ / สินค้าหน้าร้าน',            label: 'เมล็ดกาแฟ / สินค้า',     icon: 'bi-box-seam-fill',       dir: 'in' },
        { cat: 'รับจัดเบรก / เหมาเครื่องดื่ม',             label: 'รับจัดเบรก',             icon: 'bi-calendar-check-fill', dir: 'in' },
        { cat: 'เพิ่มทุน',                                  label: 'เพิ่มทุน',                icon: 'bi-piggy-bank-fill',     dir: 'in' },
        { cat: 'ดอกเบี้ยรับ / อื่นๆ',                      label: 'ดอกเบี้ย / อื่นๆ',      icon: 'bi-percent',             dir: 'in' },
        { cat: 'รายรับ-ทั่วไป',                             label: 'รายรับ-ทั่วไป',         icon: 'bi-three-dots',          dir: 'in' }
      ]
    },
    {
      id: 'materials',
      title: 'วัตถุดิบ & พาชนะ / บรรจุภัณฑ์',
      icon: 'bi-basket2-fill',
      cls: 'team',
      cats: [
        { cat: 'ซื้อวัตถุดิบ (รวม)',                        label: 'ซื้อวัตถุดิบ (รวม)',   icon: 'bi-basket-fill',  dir: 'out' },
        { cat: 'เมล็ดกาแฟคั่ว',                            label: 'เมล็ดกาแฟคั่ว',         icon: 'bi-cup-hot',      dir: 'out' },
        { cat: 'นมสด / นมข้น / วิปครีม',                   label: 'นมสด / นมข้น',          icon: 'bi-droplet-half', dir: 'out' },
        { cat: 'ผงชา / มัทฉะ / โกโก้',                      label: 'ผงชา / มัทฉะ',          icon: 'bi-cup',          dir: 'out' },
        { cat: 'ไซรัป / น้ำเชื่อม / น้ำผึ้ง',               label: 'ไซรัป / น้ำเชื่อม',     icon: 'bi-moisture',     dir: 'out' },
        { cat: 'วัตถุดิบเบเกอรี่ / โทสต์',                 label: 'วัตถุดิบเบเกอรี่',      icon: 'bi-cake2',        dir: 'out' },
        { cat: 'น้ำแข็ง / น้ำดื่ม',                         label: 'น้ำแข็ง / น้ำดื่ม',     icon: 'bi-snow',         dir: 'out' },
        { cat: 'วัตถุดิบอาหารสด',                          label: 'วัตถุดิบอาหารสด',       icon: 'bi-egg-fried',    dir: 'out' },
        { cat: 'ซื้อพาชนะ / บรรจุภัณฑ์ (รวม)',              label: 'ซื้อพาชนะ (รวม)',       icon: 'bi-box2-fill',    dir: 'out' },
        { cat: 'แก้วกาแฟ (ร้อน / เย็น)',                   label: 'แก้วกาแฟ',               icon: 'bi-cup-straw',    dir: 'out' },
        { cat: 'ฝาแก้ว / ปลอกสวมแก้ว',                     label: 'ฝาแก้ว / ปลอกสวม',      icon: 'bi-disc',         dir: 'out' },
        { cat: 'หลอดดูด / ช้อนคน',                          label: 'หลอดดูด / ช้อนคน',      icon: 'bi-slash-lg',     dir: 'out' },
        { cat: 'ถุงหิ้ว / ถุงกระดาษ / กล่องขนม',           label: 'ถุงหิ้ว / กล่องขนม',    icon: 'bi-bag-fill',     dir: 'out' },
        { cat: 'กระดาษทิชชู่ / แพ็คเกจจิ้ง',               label: 'ทิชชู่ / แพ็คเกจ',      icon: 'bi-layers-fill',  dir: 'out' }
      ]
    },
    {
      id: 'overhead',
      title: 'ค่าจ้าง & ฟิกคอสประจำร้าน',
      icon: 'bi-building-fill',
      cls: 'overhead', // Note: intentionally NOT 'fixed' (avoids Tailwind .fixed { position: fixed } overlap!)
      cats: [
        { cat: 'ค่าเช่าสถานที่',                           label: 'ค่าเช่าสถานที่',       icon: 'bi-house-door-fill',       dir: 'out' },
        { cat: 'ค่าไฟ',                                    label: 'ค่าไฟ',                icon: 'bi-lightning-charge-fill', dir: 'out' },
        { cat: 'ค่าน้ำ',                                   label: 'ค่าน้ำ',               icon: 'bi-droplet-fill',          dir: 'out' },
        { cat: 'ค่าน้ำ-ไฟ (รวม)',                          label: 'ค่าน้ำ-ไฟ (รวม)',      icon: 'bi-lightning-fill',        dir: 'out' },
        { cat: 'ค่าแก๊ส / เชื้อเพลิง',                     label: 'ค่าแก๊ส / เชื้อเพลิง',  icon: 'bi-fire',                  dir: 'out' },
        { cat: 'ค่าอินเทอร์เน็ต / Wi-Fi',                   label: 'อินเทอร์เน็ต / Wi-Fi',  icon: 'bi-wifi',                  dir: 'out' },
        { cat: 'ค่าโทรศัพท์',                              label: 'โทรศัพท์',             icon: 'bi-telephone-fill',        dir: 'out' },
        { cat: 'เงินเดือนพนักงาน',                          label: 'เงินเดือนพนักงาน',     icon: 'bi-cash-stack',            dir: 'out' },
        { cat: 'ค่าจ้างพาร์ทไทม์ / รายวัน',                label: 'ค่าจ้างพาร์ทไทม์',     icon: 'bi-person-badge-fill',     dir: 'out' },
        { cat: 'OT',                                       label: 'OT',                   icon: 'bi-clock-history',         dir: 'out' },
        { cat: 'โบนัส / ค่าคอมมิชชั่น',                    label: 'โบนัส / ค่าคอม',       icon: 'bi-gift-fill',             dir: 'out' },
        { cat: 'ค่าสวัสดิการพนักงาน',                      label: 'สวัสดิการพนักงาน',     icon: 'bi-heart-fill',            dir: 'out' },
        { cat: 'ค่าซ่อมบำรุงเครื่องชง / อุปกรณ์ร้าน',     label: 'ซ่อมบำรุงเครื่องชง',   icon: 'bi-tools',                 dir: 'out' },
        { cat: 'ค่าวัสดุสิ้นเปลือง / ทำความสะอาด',         label: 'วัสดุสิ้นเปลือง',      icon: 'bi-stars',                 dir: 'out' },
        { cat: 'ค่าคอมมิชชั่นแอพเดลิเวอรี่ (GP)',         label: 'ค่า GP เดลิเวอรี่',    icon: 'bi-percent',               dir: 'out' },
        { cat: 'ค่าการตลาด / โปรโมท / ยิงแอด',             label: 'การตลาด / โปรโมท',     icon: 'bi-megaphone-fill',        dir: 'out' },
        { cat: 'ค่าวัสดุสำนักงาน',                         label: 'วัสดุสำนักงาน',        icon: 'bi-pencil-fill',           dir: 'out' },
        { cat: 'ภาษี / ค่าธรรมเนียม',                      label: 'ภาษี / ค่าธรรมเนียม',  icon: 'bi-receipt',               dir: 'out' },
        { cat: 'รายจ่าย-ทั่วไป',                           label: 'รายจ่าย-ทั่วไป',       icon: 'bi-dash-circle-fill',      dir: 'out' },
        { cat: 'รายจ่าย-ทั่วไป - ทั้งหมด',                 label: 'รายจ่ายทั่วไปอื่นๆ',   icon: 'bi-dash-circle-fill',      dir: 'out' }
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
        groups[0].cats.push({ cat: c.name, label: c.name, icon: 'bi-plus-circle-fill', dir: 'in' });
      } else if (c.group === 'ingredients' || c.group === 'packaging') {
        groups[1].cats.push({
          cat: c.name,
          label: c.name,
          icon: c.group === 'packaging' ? 'bi-box-seam-fill' : 'bi-basket2-fill',
          dir: 'out'
        });
      } else {
        groups[2].cats.push({ cat: c.name, label: c.name, icon: 'bi-receipt-cutoff', dir: 'out' });
      }
    });
    return groups;
  }

  function _resolveFallbackGroupIdx(catName, isOut, dynCats) {
    if (!isOut) return 0;
    const matchDyn = (dynCats || []).find(c => c && c.name === catName);
    if (matchDyn) {
      if (matchDyn.group === 'ingredients' || matchDyn.group === 'packaging') return 1;
      if (matchDyn.dir === 'in') return 0;
      return 2;
    }
    const lower = String(catName || '').toLowerCase();
    if (/วัตถุดิบ|เมล็ดกาแฟ|นม|ผงชา|ไซรัป|เบเกอรี่|น้ำแข็ง|พาชนะ|บรรจุภัณฑ์|แก้ว|ฝา|หลอด|ถุง|กล่อง|ทิชชู่/.test(lower)) {
      return 1;
    }
    return 2;
  }

  // Date Bar Navigation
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
    const monthsShort = global.THAI_MONTHS_SHORT || ['ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];
    grid.innerHTML = monthsShort.map((mName, idx) => {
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

  function updateDateBarUI() {
    const monthsFull = global.THAI_MONTHS || ['มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน', 'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม'];
    const monthsShort = global.THAI_MONTHS_SHORT || ['ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];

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
      if (dateText) dateText.textContent = `${monthsFull[selectedMonth - 1]} ${selectedYear + 543}`;
      if (badgeText) badgeText.textContent = `ช่วงข้อมูล: ${monthsShort[selectedMonth - 1]} ${selectedYear + 543}`;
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
      if (badgeText) badgeText.textContent = 'ช่วงข้อมูล: ทั้งหมด (รวมทุกงวด)';
    }
  }

  function renderTabs(db) {
    const branches = (typeof global.ckGetVisibleBranches === 'function')
      ? global.ckGetVisibleBranches(db.branches || [])
      : (db.branches || []);
    if (branches.length <= 1) {
      const singleId = branches[0]?.id || 'trust';
      selectedBranch = singleId;
      try {
        localStorage.setItem('mala_accounting_branch', singleId);
        localStorage.setItem('admin_accounting_branch', singleId);
      } catch (_) {}
      const tabsEl = document.getElementById('branch-tabs');
      if (tabsEl) {
        tabsEl.style.display = 'none';
        tabsEl.innerHTML = '';
      }
      return;
    }

    const tabs = [{ id: 'all', name: 'ทั้งหมด' }, ...branches];
    if (selectedBranch !== 'all' && !branches.some(b => b.id === selectedBranch)) {
      selectedBranch = 'all';
    }
    const tabsEl = document.getElementById('branch-tabs');
    if (!tabsEl) return;
    tabsEl.style.display = '';
    tabsEl.innerHTML = tabs.map(b =>
      `<button type="button" class="acc-tab ${selectedBranch === b.id ? 'active' : ''}" onclick="switchBranch('${escHtml(b.id)}')">${escHtml(b.name)}</button>`
    ).join('');
  }

  function switchBranch(id) {
    selectedBranch = id || 'all';
    try {
      localStorage.setItem('mala_accounting_branch', selectedBranch);
      localStorage.setItem('admin_accounting_branch', selectedBranch);
    } catch (_) {}
    render();
  }

  function renderDashboardFromSnapshot(snap) {
    const grid = document.getElementById('acc-dashboard-grid');
    if (!grid) return { catInSum: 0, catOutSum: 0 };

    const byCat = snap && snap.byCategory ? snap.byCategory : {};
    const groups = getDashGroups();
    const dynCats = (global.MalaFinanceKit && typeof global.MalaFinanceKit.getCategories === 'function')
      ? global.MalaFinanceKit.getCategories()
      : [];

    // Ensure every non-empty category from snapshot lands in one of the 3 cards (no silent orphan!)
    const knownCatSet = new Set(groups.flatMap(g => g.cats.map(c => c.cat)));
    Object.keys(byCat).forEach(catKey => {
      if (knownCatSet.has(catKey)) return;
      const entry = byCat[catKey];
      const isOut = (entry.outAmt || 0) >= (entry.inAmt || 0);
      const targetIdx = _resolveFallbackGroupIdx(catKey, isOut, dynCats);
      groups[targetIdx].cats.push({
        cat: catKey,
        label: catKey,
        icon: isOut ? 'bi-dash-circle-fill' : 'bi-plus-circle-fill',
        dir: isOut ? 'out' : 'in'
      });
      knownCatSet.add(catKey);
    });

    const divisorDays = Math.max(1, Number(snap?.calendarDaysCount || 1));
    let catInSum = 0;
    let catOutSum = 0;

    const valCell = (n, cls) => {
      const rounded = Math.round(Number(n) || 0);
      if (rounded > 0) {
        return `<span class="val ${cls}">฿${rounded.toLocaleString('th-TH')}</span>`;
      }
      return `<span class="val ${cls} is-zero">—</span>`;
    };

    grid.innerHTML = groups.map(g => {
      const cats = g.cats.map(c => {
        const hit = byCat[c.cat] || { count: 0, inAmt: 0, outAmt: 0 };
        const inAmt = Math.round(hit.inAmt || 0);
        const outAmt = Math.round(hit.outAmt || 0);
        return { ...c, count: Number(hit.count || 0), inAmt, outAmt };
      }).sort((a, b) => (b.inAmt + b.outAmt) - (a.inAmt + a.outAmt) || (b.count - a.count));

      const activeCount = cats.filter(c => c.count > 0 || c.inAmt > 0 || c.outAmt > 0).length;
      const groupIn = cats.reduce((s, c) => s + c.inAmt, 0);
      const groupOut = cats.reduce((s, c) => s + c.outAmt, 0);
      catInSum += groupIn;
      catOutSum += groupOut;

      const avgDayVal = g.id === 'daily'
        ? Math.round(groupIn / divisorDays)
        : Math.round(groupOut / divisorDays);

      const itemRow = (c, idx) => {
        const hasActivity = c.count > 0 || c.inAmt > 0 || c.outAmt > 0;
        return `
        <div class="dash-item">
          <div class="dash-item-name-wrap">
            <span class="dash-item-rank">${idx + 1}</span>
            <span class="dash-item-icon ${hasActivity ? 'is-active' : ''}"><i class="bi ${escHtml(c.icon)}"></i></span>
            <div class="dash-item-info">
              <span class="dash-item-info-name">${escHtml(c.label)}</span>
              <span class="dash-item-count">${c.count} รายการ</span>
            </div>
          </div>
          ${valCell(c.inAmt, 'inc')}
          ${valCell(c.outAmt, 'exp')}
        </div>`;
      };

      return `
        <div class="dash-col">
          <div class="dash-header" onclick="toggleDashCol(this)">
            <div class="dash-title-wrap">
              <div class="dash-icon ${g.cls}"><i class="bi ${g.icon}"></i></div>
              <div class="dash-title-text">
                <div class="dash-title">${escHtml(g.title)}</div>
                <div class="dash-subtitle ${g.cls}">${activeCount} หมวดหมู่ที่มีรายการ</div>
              </div>
            </div>
            <div class="dash-btn-all">ดูทั้งหมด <i class="bi bi-chevron-up"></i></div>
          </div>
          <div class="dash-body">
            <div class="dash-sum-box">
              <div class="dash-sum-header">
                <span class="dash-sum-label">สรุปยอดกลุ่มนี้</span>
                <span class="dash-sum-avg">เฉลี่ย ${formatBaht(avgDayVal)}/วัน</span>
              </div>
              <div class="dash-sum-row">
                <div class="dash-sum-item"><span class="lbl">รายรับ</span>${valCell(groupIn, 'inc')}</div>
                <div class="dash-sum-item"><span class="lbl">รายจ่าย</span>${valCell(groupOut, 'exp')}</div>
              </div>
            </div>
            <div class="dash-list-header"><div>หมวดหมู่</div><div>รายรับ</div><div>รายจ่าย</div></div>
            ${cats.map((c, i) => itemRow(c, i)).join('')}
          </div>
        </div>`;
    }).join('');

    return { catInSum, catOutSum };
  }

  function toggleDashCol(header) {
    header.classList.toggle('collapsed');
    const icon = header.querySelector('.dash-btn-all i');
    if (icon) icon.className = header.classList.contains('collapsed') ? 'bi bi-chevron-right' : 'bi bi-chevron-up';
  }

  function updateReconcileBar(reconcile, snap, periodText) {
    _lastReconcileResult = reconcile;
    const bar = document.getElementById('acc-sync-reconcile-bar');
    const titleEl = document.getElementById('acc-reconcile-title');
    const subEl = document.getElementById('acc-reconcile-sub');
    const speedPill = document.getElementById('acc-snap-speed-pill');
    if (!bar || !titleEl || !subEl) return;

    bar.classList.remove('is-matched', 'is-mismatch');
    if (reconcile.matched) {
      bar.classList.add('is-matched');
      titleEl.innerHTML = `<i class="bi bi-check-circle-fill" style="color:#16a34a;margin-right:6px"></i>ซิงค์ตรงกัน 100% (บันทึกรายการ · สรุปรายวัน · ภาพรวม · บัญชี) — ตรวจเมื่อ ${escHtml(reconcile.checkedAt)}`;
      titleEl.style.color = '#14532d';
    } else {
      bar.classList.add('is-mismatch');
      titleEl.innerHTML = `<i class="bi bi-exclamation-triangle-fill" style="color:#dc2626;margin-right:6px"></i>พบความต่าง ${reconcile.anomalies.length} จุด ระหว่าง บันทึกรายการ / สรุปรายวัน / บัญชี`;
      titleEl.style.color = '#991b1b';
    }

    const parts = [
      `รับรวม ${formatBaht(reconcile.accIn)}`,
      `จ่ายรวม ${formatBaht(reconcile.accOut)}`,
      `สุทธิ ${formatBaht(reconcile.accNet)} (${snap.totalCount} รายการ)`
    ];
    if (reconcile.unpaidPendingCount > 0) {
      parts.push(`แยกรายการรอชำระ ${reconcile.unpaidPendingCount} ออร์เดอร์ (${formatBaht(reconcile.unpaidPendingTotal)})`);
    }
    if (reconcile.internalTransferCount > 0) {
      parts.push(`แยกขึ้นเงินโอน ${reconcile.internalTransferCount} รายการ`);
    }
    subEl.textContent = parts.join(' · ');

    if (speedPill && snap) {
      const modeBadge = snap.cacheHit
        ? `ฉบับเดียวพร้อมใช้ · ${snap.compileMs} ms`
        : `อัปเดตเฉพาะจุดแล้ว (${snap.rebuiltBuckets} วัน · ${snap.compileMs} ms)`;
      speedPill.innerHTML = `<i class="bi bi-lightning-charge-fill"></i> ${escHtml(modeBadge)}`;
    }

    const histBanner = document.getElementById('acc-historical-banner');
    if (histBanner) {
      const nowD = new Date();
      const curY = nowD.getFullYear();
      const curM = nowD.getMonth() + 1;
      const isPastPeriod = (selectedDateMode === 'month' && (selectedYear < curY || (selectedYear === curY && selectedMonth < curM))) ||
                           (selectedDateMode === 'year' && selectedYear < curY) ||
                           (selectedDateMode === 'all');
      if (isPastPeriod) {
        histBanner.style.display = 'block';
        histBanner.innerHTML = `
          <div class="acc-historical-box" style="background:#ffffff;border:1.5px solid #e4e4e7;border-radius:12px;padding:9px 14px;display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;font-size:0.8rem;color:#3f3f46">
            <span><i class="bi bi-check-circle-fill" style="color:#16a34a;margin-right:6px"></i>สรุปงวดย้อนหลัง <b>${escHtml(periodText)}</b> จากรายงานฉบับเดียว (${snap.activeDaysCount} วันที่มีรายการ · รันทันที ${snap.compileMs} ms)</span>
            <span style="font-size:0.74rem;color:#18181b;background:#f4f4f5;border:1px solid #e4e4e7;padding:2px 9px;border-radius:999px;font-weight:700">แก้เฉพาะจุดเรียลไทม์พร้อม</span>
          </div>`;
      } else {
        histBanner.style.display = 'none';
        histBanner.innerHTML = '';
      }
    }
  }

  function render(db) {
    db = db || (typeof global.getDB === 'function' ? global.getDB() : { branches: [{ id: 'trust', name: 'TRUST.' }], orders: [], accounting: [] });
    renderTabs(db);
    updateDateBarUI();

    const monthsFull = global.THAI_MONTHS || ['มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน', 'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม'];
    const periodText = selectedDateMode === 'month'
      ? `${monthsFull[selectedMonth - 1]} ${selectedYear + 543}`
      : (selectedDateMode === 'year' ? `ปี ${selectedYear + 543}` : 'สะสมทั้งหมด');

    // Single-Copy Incremental Period Summary Snapshot (instant even for multi-year history)
    let snap = null;
    if (global.MalaFinanceKit && typeof global.MalaFinanceKit.getPeriodLedgerSnapshot === 'function') {
      snap = global.MalaFinanceKit.getPeriodLedgerSnapshot(selectedDateMode, selectedYear, selectedMonth, selectedBranch);
    } else {
      snap = {
        mode: selectedDateMode,
        periodKey: periodText,
        startCE: '',
        endCE: '',
        totalIncome: 0,
        totalExpense: 0,
        netProfit: 0,
        profitPct: 0,
        avgPerTicket: 0,
        avgIncomePerDay: 0,
        avgExpensePerDay: 0,
        avgNetPerDay: 0,
        activeDaysCount: 0,
        calendarDaysCount: 1,
        totalCount: 0,
        posCount: 0,
        onlineCount: 0,
        deliveryCount: 0,
        manualCount: 0,
        payrollCount: 0,
        unpaidPendingCount: 0,
        unpaidPendingTotal: 0,
        internalTransferCount: 0,
        internalTransferTotal: 0,
        byCategory: {},
        cacheHit: true,
        rebuiltBuckets: 0,
        compileMs: 0.1
      };
    }
    _lastSnapshot = snap;

    const { catInSum, catOutSum } = renderDashboardFromSnapshot(snap);

    const lblInc = document.getElementById('sum-income-label');
    const lblExp = document.getElementById('sum-expense-label');
    const lblBal = document.getElementById('sum-balance-label');
    if (lblInc) lblInc.innerHTML = `<i class="bi bi-cash-stack"></i> รายได้รวม (${escHtml(periodText)})`;
    if (lblExp) lblExp.innerHTML = `<i class="bi bi-receipt"></i> รายจ่ายรวม (${escHtml(periodText)})`;
    if (lblBal) lblBal.innerHTML = `<i class="bi bi-graph-up-arrow"></i> คงเหลือสุทธิ (${escHtml(periodText)})`;

    const elInc = document.getElementById('sum-income');
    const elExp = document.getElementById('sum-expense');
    const elBal = document.getElementById('sum-balance');
    const elIncAvg = document.getElementById('sum-income-avg');
    const elExpAvg = document.getElementById('sum-expense-avg');
    const elBalAvg = document.getElementById('sum-balance-avg');
    const elIncSub = document.getElementById('sum-income-sub');
    const elExpSub = document.getElementById('sum-expense-sub');
    const elBalSub = document.getElementById('sum-balance-sub');

    if (elInc) elInc.textContent = formatBaht(snap.totalIncome);
    if (elExp) {
      elExp.textContent = formatBaht(snap.totalExpense);
      elExp.style.color = '#dc2626';
    }
    if (elBal) {
      elBal.textContent = formatBaht(snap.netProfit);
      elBal.style.color = snap.netProfit >= 0 ? '#16a34a' : '#dc2626';
    }

    if (elIncAvg) elIncAvg.textContent = `เฉลี่ย ${formatBaht(snap.avgIncomePerDay)}/วัน · ${formatBaht(snap.avgPerTicket)}/บิล`;
    if (elExpAvg) elExpAvg.textContent = `เฉลี่ย ${formatBaht(snap.avgExpensePerDay)}/วัน`;
    if (elBalAvg) elBalAvg.textContent = `เฉลี่ยสุทธิ ${formatBaht(snap.avgNetPerDay)}/วัน`;

    if (elIncSub) {
      const subParts = [
        `POS ${snap.posCount}`,
        `ออนไลน์ ${snap.onlineCount}`
      ];
      if (snap.deliveryCount > 0) subParts.push(`เดลิเวอรี่ ${snap.deliveryCount}`);
      if (snap.unpaidPendingCount > 0) subParts.push(`(ไม่รวมรอชำระ ${snap.unpaidPendingCount} บิล)`);
      elIncSub.textContent = subParts.join(' · ');
    }
    if (elExpSub) {
      const expCatCount = Object.values(snap.byCategory || {}).filter(c => c.outAmt > 0).reduce((s, c) => s + (c.count || 0), 0);
      elExpSub.textContent = `${expCatCount} รายการรายจ่าย · เฉลี่ย ${formatBaht(snap.avgExpensePerDay)}/วัน`;
    }
    if (elBalSub) {
      elBalSub.textContent = snap.netProfit >= 0
        ? `กำไรสุทธิ ${snap.profitPct}% ของรายรับ`
        : `ติดลบ/ขาดทุน (${formatBaht(snap.netProfit)})`;
      elBalSub.style.color = snap.netProfit >= 0 ? '#16a34a' : '#dc2626';
    }

    const srcBadge = document.getElementById('acc-source-text');
    if (srcBadge) {
      srcBadge.textContent = `POS: ${snap.posCount} | ออนไลน์: ${snap.onlineCount + snap.deliveryCount} | บันทึก: ${snap.manualCount + snap.payrollCount}`;
    }

    if (global.MalaFinanceKit && typeof global.MalaFinanceKit.reportTabLedgerTotals === 'function') {
      global.MalaFinanceKit.reportTabLedgerTotals('accounting', {
        startCE: snap.startCE,
        endCE: snap.endCE,
        totalIn: snap.totalIncome,
        totalOut: snap.totalExpense,
        count: snap.totalCount
      });
    }

    if (global.MalaFinanceKit && typeof global.MalaFinanceKit.reconcileAllTabsPeriod === 'function') {
      const rec = global.MalaFinanceKit.reconcileAllTabsPeriod(
        selectedDateMode,
        selectedYear,
        selectedMonth,
        selectedBranch,
        {
          totalIncome: snap.totalIncome,
          totalExpense: snap.totalExpense,
          netProfit: snap.netProfit,
          catInSum,
          catOutSum
        }
      );
      updateReconcileBar(rec, snap, periodText);
    }
  }

  function loadHistoricalAccountingPeriod() {
    if (global.MalaFinanceKit && typeof global.MalaFinanceKit.invalidateSnapshotDates === 'function') {
      global.MalaFinanceKit.invalidateSnapshotDates();
    }
    render();
  }

  function runManualAccountingSync() {
    const btn = document.getElementById('acc-reconcile-sync-btn');
    if (btn) {
      btn.disabled = true;
      btn.innerHTML = '<i class="bi bi-arrow-repeat spin"></i> กำลังซิงค์...';
    }
    const finish = () => {
      if (btn) {
        btn.disabled = false;
        btn.innerHTML = '<i class="bi bi-arrow-repeat"></i> ซิงค์ล่าสุด';
      }
      render();
      if (global.OverviewKit && typeof global.OverviewKit.refresh === 'function') {
        try { global.OverviewKit.refresh(); } catch (_) {}
      }
      if (typeof global.showToast === 'function') {
        global.showToast('ซิงค์และตรวจสอบบัญชีทั้ง 4 แท็บเรียบร้อยแล้ว', 'success');
      }
    };
    if (global.MalaFinanceKit && typeof global.MalaFinanceKit.refreshSyncNow === 'function') {
      Promise.resolve(global.MalaFinanceKit.refreshSyncNow()).then(finish, finish);
    } else {
      finish();
    }
  }

  function openAccSyncAuditModal() {
    if (typeof document === 'undefined') return;
    render();
    const rec = _lastReconcileResult;
    const snap = _lastSnapshot || {};
    if (!rec) return;

    const prev = document.getElementById('acc-sync-audit-modal');
    if (prev) prev.remove();

    const anomaliesHtml = (rec.anomalies && rec.anomalies.length > 0)
      ? rec.anomalies.map(a => `
        <div style="padding:10px 12px;border-radius:10px;border:1px solid #fecaca;background:#fef2f2;margin-bottom:8px">
          <div style="font-weight:700;color:#dc2626;font-size:0.84rem"><i class="bi bi-exclamation-circle-fill"></i> ${escHtml(a.title)}</div>
          <div style="font-size:0.78rem;color:#7f1d1d;margin-top:2px">${escHtml(a.detail)}</div>
        </div>
      `).join('')
      : `<div style="padding:12px 14px;border-radius:12px;border:1px solid #bbf7d0;background:#f0fdf4;color:#166534;font-weight:700;font-size:0.85rem">
          <i class="bi bi-check-circle-fill" style="color:#16a34a;margin-right:6px"></i>ไม่พบรายการตกหล่น — ยอดใน บันทึกรายการ · สรุปรายวัน · ภาพรวม · บัญชี ตรงกัน 100%
         </div>`;

    const backdrop = document.createElement('div');
    backdrop.id = 'acc-sync-audit-modal';
    backdrop.style.cssText = 'position:fixed;inset:0;background:rgba(9,9,11,0.58);backdrop-filter:blur(3px);z-index:99999;display:flex;align-items:center;justify-content:center;padding:16px';
    backdrop.onclick = e => { if (e.target === backdrop) backdrop.remove(); };
    backdrop.innerHTML = `
      <div style="background:#ffffff;border-radius:16px;max-width:600px;width:100%;max-height:86vh;overflow:auto;border:1.5px solid #e4e4e7;box-shadow:0 24px 48px rgba(0,0,0,0.22);padding:20px;font-family:inherit">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px">
          <div>
            <div style="font-weight:800;font-size:1.05rem;color:#09090b">ผลตรวจจับการซิงค์ & สรุปฉบับเดียว</div>
            <div style="font-size:0.78rem;color:#71717a">เทียบยอดระหว่าง บันทึกรายการ · สรุปรายวัน · ภาพรวม · บัญชี</div>
          </div>
          <button type="button" onclick="document.getElementById('acc-sync-audit-modal').remove()" style="width:32px;height:32px;border-radius:9px;border:1px solid #e4e4e7;background:#f4f4f5;color:#18181b;cursor:pointer;font-weight:700">✕</button>
        </div>

        <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:10px;margin-bottom:14px">
          <div style="background:#f8fafc;border:1px solid #e4e4e7;border-radius:12px;padding:10px 12px">
            <div style="font-size:0.72rem;color:#71717a;font-weight:700">ฐานกลาง (รับ-จ่าย/สรุปรายวัน)</div>
            <div style="font-size:0.86rem;font-weight:800;color:#09090b;margin-top:4px">รับ ${formatBaht(rec.ledgerIn)}</div>
            <div style="font-size:0.8rem;font-weight:700;color:#dc2626">จ่าย ${formatBaht(rec.ledgerOut)}</div>
            <div style="font-size:0.8rem;font-weight:800;color:${rec.ledgerNet >= 0 ? '#16a34a' : '#dc2626'}">สุทธิ ${formatBaht(rec.ledgerNet)}</div>
          </div>
          <div style="background:#f8fafc;border:1px solid #e4e4e7;border-radius:12px;padding:10px 12px">
            <div style="font-size:0.72rem;color:#71717a;font-weight:700">หน้าบัญชี (ฉบับเดียว)</div>
            <div style="font-size:0.86rem;font-weight:800;color:#09090b;margin-top:4px">รับ ${formatBaht(rec.accIn)}</div>
            <div style="font-size:0.8rem;font-weight:700;color:#dc2626">จ่าย ${formatBaht(rec.accOut)}</div>
            <div style="font-size:0.8rem;font-weight:800;color:${rec.accNet >= 0 ? '#16a34a' : '#dc2626'}">สุทธิ ${formatBaht(rec.accNet)}</div>
          </div>
          <div style="background:#f8fafc;border:1px solid #e4e4e7;border-radius:12px;padding:10px 12px">
            <div style="font-size:0.72rem;color:#71717a;font-weight:700">ค่าเฉลี่ย & สปีดสรุป</div>
            <div style="font-size:0.82rem;font-weight:800;color:#0284c7;margin-top:4px">${formatBaht(snap.avgIncomePerDay)}/วัน</div>
            <div style="font-size:0.76rem;color:#52525b">เฉลี่ยบิล: ${formatBaht(snap.avgPerTicket)}</div>
            <div style="font-size:0.76rem;color:#18181b;font-weight:700">${snap.cacheHit ? 'Cache Hit' : 'Rebuild ' + snap.rebuiltBuckets + ' วัน'} (${snap.compileMs} ms)</div>
          </div>
        </div>

        <div style="font-size:0.78rem;color:#52525b;margin-bottom:12px;padding:8px 12px;background:#f4f4f5;border-radius:10px">
          <div>• รายการที่หักออกอัตโนมัติ (ไม่นับเป็นรายรับขายจริง): ออร์เดอร์รอชำระ <b>${rec.unpaidPendingCount}</b> รายการ (${formatBaht(rec.unpaidPendingTotal)}) · ขึ้นเงินโอนภายในร้าน <b>${rec.internalTransferCount}</b> รายการ (${formatBaht(rec.internalTransferTotal)})</div>
        </div>

        <div style="font-weight:800;font-size:0.86rem;color:#09090b;margin-bottom:8px">รายการที่ตรวจพบ / สาเหตุ</div>
        ${anomaliesHtml}

        <div style="display:flex;justify-content:flex-end;gap:8px;margin-top:14px">
          <button type="button" onclick="document.getElementById('acc-sync-audit-modal').remove();loadHistoricalAccountingPeriod();" style="padding:8px 14px;border-radius:10px;border:1px solid #e4e4e7;background:#ffffff;color:#18181b;font-weight:700;font-size:0.8rem;cursor:pointer">คำนวณสรุปใหม่ทั้งหมด</button>
          <button type="button" onclick="document.getElementById('acc-sync-audit-modal').remove()" style="padding:8px 16px;border-radius:10px;border:none;background:#09090b;color:#ffffff;font-weight:700;font-size:0.8rem;cursor:pointer">ปิดหน้าต่าง</button>
        </div>
      </div>
    `;
    document.body.appendChild(backdrop);
  }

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
    global.addEventListener('orders-refreshed', ev => {
      // live-sync dispatches orders-refreshed immediately before accounting-updated; skip double render
      if (ev && ev.detail && ev.detail.reason === 'live-sync') return;
      _accSync();
    });
    global.addEventListener('pos-deposits-changed', _accSync);
    global.addEventListener('accounting-categories-updated', _accSync);
  }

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
    loadHistoricalAccountingPeriod,
    openAccSyncAuditModal,
    runManualAccountingSync
  });

  global.MalaAccounting = {
    render: function () {
      updateDateBarUI();
      render();
    },
    switchBranch,
    setDateMode,
    openAccSyncAuditModal,
    runManualAccountingSync,
    getState: function () {
      return { selectedBranch, selectedDateMode, selectedYear, selectedMonth };
    },
    getLastSnapshot: function () {
      return _lastSnapshot;
    },
    getLastReconcile: function () {
      return _lastReconcileResult;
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
