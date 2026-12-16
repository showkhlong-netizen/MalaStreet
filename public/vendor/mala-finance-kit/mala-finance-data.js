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
    closures: 'mala_finance_kit_closures_v1',
    categories: 'mala_trust_accounting_categories_v1'
  };

  const DEFAULT_CAFE_CATEGORIES = [
    { name: 'ยอดขายหน้าร้าน (POS)', dir: 'in', group: 'income', groupLabel: 'รายรับร้านกาแฟ', source: 'default' },
    { name: 'ยอดขายออนไลน์ (รับหน้าร้าน)', dir: 'in', group: 'income', groupLabel: 'รายรับร้านกาแฟ', source: 'default' },
    { name: 'ยอดขายเดลิเวอรี่ (Grab / Shopee / LINE MAN)', dir: 'in', group: 'income', groupLabel: 'รายรับร้านกาแฟ', source: 'default' },
    { name: 'ขายเครื่องดื่ม & เบเกอรี่', dir: 'in', group: 'income', groupLabel: 'รายรับร้านกาแฟ', source: 'default' },
    { name: 'ขายเมล็ดกาแฟ / สินค้าหน้าร้าน', dir: 'in', group: 'income', groupLabel: 'รายรับร้านกาแฟ', source: 'default' },
    { name: 'รับจัดเบรก / เหมาเครื่องดื่ม', dir: 'in', group: 'income', groupLabel: 'รายรับร้านกาแฟ', source: 'default' },
    { name: 'รายรับ-ทั่วไป', dir: 'in', group: 'income', groupLabel: 'รายรับร้านกาแฟ', source: 'default' },
    { name: 'เพิ่มทุน', dir: 'in', group: 'income', groupLabel: 'รายรับร้านกาแฟ', source: 'default' },
    { name: 'ดอกเบี้ยรับ / อื่นๆ', dir: 'in', group: 'income', groupLabel: 'รายรับร้านกาแฟ', source: 'default' },
    { name: 'ซื้อวัตถุดิบ (รวม)', dir: 'out', group: 'ingredients', groupLabel: 'วัตถุดิบ', source: 'default' },
    { name: 'เมล็ดกาแฟคั่ว', dir: 'out', group: 'ingredients', groupLabel: 'วัตถุดิบ', source: 'default' },
    { name: 'นมสด / นมข้น / วิปครีม', dir: 'out', group: 'ingredients', groupLabel: 'วัตถุดิบ', source: 'default' },
    { name: 'ผงชา / มัทฉะ / โกโก้', dir: 'out', group: 'ingredients', groupLabel: 'วัตถุดิบ', source: 'default' },
    { name: 'ไซรัป / น้ำเชื่อม / น้ำผึ้ง', dir: 'out', group: 'ingredients', groupLabel: 'วัตถุดิบ', source: 'default' },
    { name: 'วัตถุดิบเบเกอรี่ / โทสต์', dir: 'out', group: 'ingredients', groupLabel: 'วัตถุดิบ', source: 'default' },
    { name: 'น้ำแข็ง / น้ำดื่ม', dir: 'out', group: 'ingredients', groupLabel: 'วัตถุดิบ', source: 'default' },
    { name: 'วัตถุดิบอาหารสด', dir: 'out', group: 'ingredients', groupLabel: 'วัตถุดิบ', source: 'default' },
    { name: 'ซื้อพาชนะ / บรรจุภัณฑ์ (รวม)', dir: 'out', group: 'packaging', groupLabel: 'พาชนะ / บรรจุภัณฑ์', source: 'default' },
    { name: 'แก้วกาแฟ (ร้อน / เย็น)', dir: 'out', group: 'packaging', groupLabel: 'พาชนะ / บรรจุภัณฑ์', source: 'default' },
    { name: 'ฝาแก้ว / ปลอกสวมแก้ว', dir: 'out', group: 'packaging', groupLabel: 'พาชนะ / บรรจุภัณฑ์', source: 'default' },
    { name: 'หลอดดูด / ช้อนคน', dir: 'out', group: 'packaging', groupLabel: 'พาชนะ / บรรจุภัณฑ์', source: 'default' },
    { name: 'ถุงหิ้ว / ถุงกระดาษ / กล่องขนม', dir: 'out', group: 'packaging', groupLabel: 'พาชนะ / บรรจุภัณฑ์', source: 'default' },
    { name: 'กระดาษทิชชู่ / แพ็คเกจจิ้ง', dir: 'out', group: 'packaging', groupLabel: 'พาชนะ / บรรจุภัณฑ์', source: 'default' },
    { name: 'ค่าเช่าสถานที่', dir: 'out', group: 'fixed_cost', groupLabel: 'ฟิกคอสทั่วไป', source: 'default' },
    { name: 'ค่าไฟ', dir: 'out', group: 'fixed_cost', groupLabel: 'ฟิกคอสทั่วไป', source: 'default' },
    { name: 'ค่าน้ำ', dir: 'out', group: 'fixed_cost', groupLabel: 'ฟิกคอสทั่วไป', source: 'default' },
    { name: 'ค่าน้ำ-ไฟ (รวม)', dir: 'out', group: 'fixed_cost', groupLabel: 'ฟิกคอสทั่วไป', source: 'default' },
    { name: 'ค่าแก๊ส / เชื้อเพลิง', dir: 'out', group: 'fixed_cost', groupLabel: 'ฟิกคอสทั่วไป', source: 'default' },
    { name: 'ค่าอินเทอร์เน็ต / Wi-Fi', dir: 'out', group: 'fixed_cost', groupLabel: 'ฟิกคอสทั่วไป', source: 'default' },
    { name: 'ค่าโทรศัพท์', dir: 'out', group: 'fixed_cost', groupLabel: 'ฟิกคอสทั่วไป', source: 'default' },
    { name: 'เงินเดือนพนักงาน', dir: 'out', group: 'fixed_cost', groupLabel: 'ฟิกคอสทั่วไป', source: 'default' },
    { name: 'ค่าจ้างพาร์ทไทม์ / รายวัน', dir: 'out', group: 'fixed_cost', groupLabel: 'ฟิกคอสทั่วไป', source: 'default' },
    { name: 'OT', dir: 'out', group: 'fixed_cost', groupLabel: 'ฟิกคอสทั่วไป', source: 'default' },
    { name: 'โบนัส / ค่าคอมมิชชั่น', dir: 'out', group: 'fixed_cost', groupLabel: 'ฟิกคอสทั่วไป', source: 'default' },
    { name: 'ค่าสวัสดิการพนักงาน', dir: 'out', group: 'fixed_cost', groupLabel: 'ฟิกคอสทั่วไป', source: 'default' },
    { name: 'ค่าซ่อมบำรุงเครื่องชง / อุปกรณ์ร้าน', dir: 'out', group: 'fixed_cost', groupLabel: 'ฟิกคอสทั่วไป', source: 'default' },
    { name: 'ค่าวัสดุสิ้นเปลือง / ทำความสะอาด', dir: 'out', group: 'fixed_cost', groupLabel: 'ฟิกคอสทั่วไป', source: 'default' },
    { name: 'ค่าคอมมิชชั่นแอพเดลิเวอรี่ (GP)', dir: 'out', group: 'fixed_cost', groupLabel: 'ฟิกคอสทั่วไป', source: 'default' },
    { name: 'ค่าการตลาด / โปรโมท / ยิงแอด', dir: 'out', group: 'fixed_cost', groupLabel: 'ฟิกคอสทั่วไป', source: 'default' },
    { name: 'ค่าวัสดุสำนักงาน', dir: 'out', group: 'fixed_cost', groupLabel: 'ฟิกคอสทั่วไป', source: 'default' },
    { name: 'ภาษี / ค่าธรรมเนียม', dir: 'out', group: 'fixed_cost', groupLabel: 'ฟิกคอสทั่วไป', source: 'default' },
    { name: 'รายจ่าย-ทั่วไป', dir: 'out', group: 'fixed_cost', groupLabel: 'ฟิกคอสทั่วไป', source: 'default' }
  ];

  function _resolveInitialTrustBoot() {
    try {
      if (global.__MALA_TRUST_KIT_BOOT__ && typeof global.__MALA_TRUST_KIT_BOOT__ === 'object') {
        return global.__MALA_TRUST_KIT_BOOT__;
      }
      if (global.parent && global.parent !== global && global.parent.__MALA_TRUST_KIT_BOOT__) {
        return global.parent.__MALA_TRUST_KIT_BOOT__;
      }
    } catch (_) {}
    return null;
  }

  let _trustBoot = _resolveInitialTrustBoot();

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
    if (o.excludeFromAccounting || o.paymentStatus === 'unpaid') return 0;
    const CANCELLED = ['rejected', 'cancelled_timeout', 'cancelled', 'cancelled_admin'];
    if (CANCELLED.includes(o.status)) {
      if (o.status === 'cancelled_admin' && o.depositSeized) {
        return Number(o.deposit) || 0;
      }
      return 0;
    }
    // Check if TX-POS-* / TX-ONL-* / TX-DLV-* already logged in accounting to avoid double-count
    const acct = Array.isArray(accountingList) ? accountingList : (_db && _db.accounting) || [];
    const oid = o.id;
    let logged = 0;
    if (oid) {
      acct.forEach(a => {
        if (!a || a.excludeFromTotals || a.isAuditLog) return;
        const matchOrder = a.orderId === oid || a.docNo === oid ||
          a.id === 'TX-POS-' + oid || a.id === 'TX-ONL-' + oid || a.id === 'TX-DLV-' + oid ||
          a.id === 'TX-DEP-' + oid || a.id === 'TX-PKP-' + oid || a.id === 'TX-POS-BAL-' + oid;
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

  function _resolveSingleBranch(boot) {
    if (boot && Array.isArray(boot.branches) && boot.branches.length > 0 && boot.branches[0]) {
      const b = boot.branches[0];
      return {
        id: String(b.id || 'trust'),
        name: String(b.name || b.shortName || 'TRUST.'),
        shortName: String(b.shortName || b.name || 'TRUST.')
      };
    }
    return { id: 'trust', name: 'TRUST.', shortName: 'TRUST.' };
  }

  function createDefaultDemoData(refDate, boot) {
    const now = refDate ? new Date(refDate) : new Date();
    const ceY = now.getFullYear();
    const ceM = now.getMonth() + 1;
    const beY = ceY + 543;
    const todayDom = now.getDate();
    const todayCE = `${ceY}-${pad2(ceM)}-${pad2(todayDom)}`;
    const todayBEStr = `${beY}-${pad2(ceM)}-${pad2(todayDom)}`;
    const yestD = new Date(ceY, ceM - 1, todayDom - 1);
    const yestCE = `${yestD.getFullYear()}-${pad2(yestD.getMonth() + 1)}-${pad2(yestD.getDate())}`;

    const mainBranch = _resolveSingleBranch(boot || _trustBoot);
    const branches = [mainBranch];
    const bId = mainBranch.id;

    const equipment = [
      { id: 'eq-cafe-1', name: 'Iced Americano / Espresso', category: 'เมนูกาแฟ', pricePerDay: 65, branchId: bId, serialNumbers: [{ sn: 'CF-01', status: 'available' }] },
      { id: 'eq-cafe-2', name: 'Iced Latte / Matcha', category: 'เมนูกาแฟ', pricePerDay: 75, branchId: bId, serialNumbers: [{ sn: 'CF-02', status: 'available' }] },
      { id: 'eq-cafe-3', name: 'Yuzu Soda / Signature', category: 'เมนู Soda', pricePerDay: 80, branchId: bId, serialNumbers: [{ sn: 'NC-01', status: 'available' }] },
      { id: 'eq-cafe-4', name: 'Honey Toast / Bakery', category: 'เมนู ขนม/โทสต์', pricePerDay: 145, branchId: bId, serialNumbers: [{ sn: 'BK-01', status: 'available' }] }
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
      const eqMenu = equipment[idx % equipment.length];
      const ordId = `ORD-TRUST-${pad2(idx + 1)}-${seq++}`;
      const posAmt = 1850 + (idx % 5) * 320;
      const onlineAmt = 680 + (idx % 4) * 180;

      orders.push({
        id: ordId,
        branchId: bId,
        customerId: 'walk-in',
        customerName: ['ลูกค้าหน้าร้าน', 'คุณนัทพงศ์', 'คุณอลิสา', 'คุณธนกร', 'คุณฟาติมะฮ์'][idx % 5],
        customerPhone: '081-234-567' + (idx % 9),
        startDate: dBE,
        endDate: dBE,
        createdAt: `${dCE}T10:15:00`,
        status: 'completed',
        payMethod: idx % 3 === 0 ? 'cash' : 'transfer',
        total: posAmt,
        deposit: 0,
        amountPaid: posAmt,
        balance: 0,
        paymentStatus: 'paid',
        source: idx % 2 === 0 ? 'pos' : 'online',
        createdBy: 'แอดมินร้าน',
        items: [
          { equipmentId: eqMenu.id, name: eqMenu.name, category: eqMenu.category, pricePerDay: eqMenu.pricePerDay, qty: 1, total: posAmt }
        ]
      });

      accounting.push({
        id: `TX-TRUST-POS-${ordId}`,
        orderId: ordId,
        docNo: ordId,
        date: dCE,
        type: 'income',
        category: 'ยอดขายหน้าร้าน (POS)',
        description: `ขายหน้าร้าน — ${eqMenu.name}`,
        amount: posAmt,
        method: idx % 3 === 0 ? 'cash' : 'transfer',
        branchId: bId,
        branchName: mainBranch.name,
        createdBy: 'แอดมินร้าน',
        employee: 'แอดมินร้าน',
        timestamp: new Date(`${dCE}T10:20:00`).getTime()
      });

      if (idx % 2 === 0) {
        accounting.push({
          id: `ACC-TRUST-DLV-${idx}`,
          date: dCE,
          type: 'income',
          category: 'ยอดขายเดลิเวอรี่ (Grab / Shopee / LINE MAN)',
          description: 'สรุปยอดเดลิเวอรี่ประจำวัน',
          amount: onlineAmt,
          method: 'transfer',
          branchId: bId,
          branchName: mainBranch.name,
          createdBy: 'แอดมินร้าน',
          employee: 'แอดมินร้าน',
          timestamp: new Date(`${dCE}T14:00:00`).getTime()
        });
      }

      if (idx % 3 === 1) {
        const expSamples = [
          { cat: 'เมล็ดกาแฟคั่ว', desc: 'สั่งเมล็ดกาแฟคั่วกลาง-เข้ม', amt: 1250 },
          { cat: 'ซื้อพาชนะ / บรรจุภัณฑ์ (รวม)', desc: 'เติมสต็อกแก้ว 16oz และฝาโดม', amt: 690 },
          { cat: 'ค่าน้ำ-ไฟ (รวม)', desc: 'ค่าสาธารณูปโภคหน้าร้าน', amt: 840 }
        ];
        const es = expSamples[idx % expSamples.length];
        accounting.push({
          id: `ACC-TRUST-EXP-${idx}`,
          date: dCE,
          type: 'expense',
          category: es.cat,
          description: es.desc,
          amount: es.amt,
          method: 'transfer',
          branchId: bId,
          branchName: mainBranch.name,
          createdBy: 'แอดมินร้าน',
          employee: 'แอดมินร้าน',
          timestamp: new Date(`${dCE}T16:30:00`).getTime()
        });
      }
    }

    const todaySamples = [
      { id: 'TX-TRUST-T01', ord: 'ORD-TRUST-T01', dir: 'income', desc: 'ยอดขายช่วงเช้า — Iced Espresso & Latte', cat: 'ยอดขายหน้าร้าน (POS)', amt: 980, method: 'transfer', cust: 'ลูกค้าหน้าร้าน', hour: '09:30' },
      { id: 'TX-TRUST-T02', ord: 'ORD-TRUST-T02', dir: 'income', desc: 'ออร์เดอร์รับหน้าร้าน — Matcha & Toast', cat: 'ยอดขายออนไลน์ (รับหน้าร้าน)', amt: 640, method: 'transfer', cust: 'คุณอลิสา', hour: '11:10' },
      { id: 'TX-TRUST-T03', ord: 'ORD-TRUST-T03', dir: 'income', desc: 'ขายหน้าร้าน (เงินสด)', cat: 'ยอดขายหน้าร้าน (POS)', amt: 750, method: 'cash', cust: 'ลูกค้าหน้าร้าน', hour: '13:05' },
      { id: 'TX-TRUST-T04', ord: 'ORD-TRUST-T04', dir: 'expense', desc: 'ซื้อนมสดและน้ำแข็งหน้าร้าน', cat: 'ซื้อวัตถุดิบ (รวม)', amt: 320, method: 'cash', cust: '', hour: '14:20' }
    ];
    todaySamples.forEach((s, i) => {
      if (s.dir === 'income') {
        orders.push({
          id: s.ord,
          branchId: bId,
          customerId: 'walk-in',
          customerName: s.cust || 'ลูกค้าหน้าร้าน',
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
          items: [{ equipmentId: 'eq-cafe-1', name: 'Iced Americano / Espresso', category: 'เมนูกาแฟ', pricePerDay: 65, qty: 1, total: s.amt }]
        });
      }
      accounting.push({
        id: s.id,
        orderId: s.dir === 'income' ? s.ord : undefined,
        docNo: s.ord,
        date: todayCE,
        type: s.dir,
        category: s.cat,
        description: s.desc,
        amount: s.amt,
        method: s.method,
        branchId: bId,
        branchName: mainBranch.name,
        customer: s.cust,
        customerName: s.cust,
        createdBy: 'แอดมินร้าน',
        employee: 'แอดมินร้าน',
        createdAt: `${todayCE}T${s.hour}:00`,
        timestamp: new Date(`${todayCE}T${s.hour}:00`).getTime()
      });
    });

    const posSettings = {};
    posSettings[bId] = { finePerDay: 0, shares: {} };

    return {
      branches,
      equipment,
      orders,
      accounting,
      photoBookings,
      users: [{ id: 'admin-1', name: 'แอดมินร้าน', role: 'admin', branchId: bId }],
      siteSettings: { posSettings },
      _trustSingleStoreV1: true,
      _demoSeededYesterday: yestCE,
      _demoSeededToday: todayCE
    };
  }

  function _normalizeSingleStoreDB(dbObj, boot) {
    if (!dbObj || typeof dbObj !== 'object') return dbObj;
    const singleBranch = _resolveSingleBranch(boot || _trustBoot);
    const oldBranches = Array.isArray(dbObj.branches) ? dbObj.branches : [];
    const hasLegacyBranches = oldBranches.some(b => b && (b.id === 'yala' || b.id === 'pattani'));
    const hasLegacyEquipment = Array.isArray(dbObj.equipment) && dbObj.equipment.some(e => e && String(e.id || '').startsWith('eq-cam-'));

    if (!hasLegacyBranches && !hasLegacyEquipment && dbObj._trustSingleStoreV1) {
      dbObj.branches = [singleBranch];
      return dbObj;
    }

    if (hasLegacyBranches || hasLegacyEquipment || !dbObj._trustSingleStoreV1) {
      const legacyIds = new Set(['TX-TODAY-1', 'TX-TODAY-2', 'TX-TODAY-3', 'TX-TODAY-4']);
      const isLegacyMockAcc = a => a && (
        legacyIds.has(a.id) ||
        String(a.id || '').startsWith('TX-POS-ORD-DEMO-') ||
        String(a.id || '').startsWith('ACC-PHOTO-') ||
        String(a.id || '').startsWith('ACC-EXP-')
      );
      const isLegacyMockOrd = o => o && (
        String(o.id || '').startsWith('ORD-DEMO-') ||
        String(o.id || '').startsWith('ORD-POS-T0')
      );

      const userAccounting = (Array.isArray(dbObj.accounting) ? dbObj.accounting : [])
        .filter(a => a && !isLegacyMockAcc(a))
        .map(a => ({ ...a, branchId: singleBranch.id, branchName: singleBranch.name }));
      const userOrders = (Array.isArray(dbObj.orders) ? dbObj.orders : [])
        .filter(o => o && !isLegacyMockOrd(o))
        .map(o => ({ ...o, branchId: singleBranch.id }));

      const freshCafe = createDefaultDemoData(null, boot || _trustBoot);
      dbObj.branches = [singleBranch];
      dbObj.equipment = freshCafe.equipment;
      dbObj.photoBookings = [];
      dbObj.orders = [...userOrders, ...freshCafe.orders];
      dbObj.accounting = [...userAccounting, ...freshCafe.accounting];
      dbObj.users = [{ id: 'admin-1', name: 'แอดมินร้าน', role: 'admin', branchId: singleBranch.id }];
      dbObj.siteSettings = freshCafe.siteSettings;
      dbObj._trustSingleStoreV1 = true;

      try {
        ['pos_daily_cash', 'pos_daily_cash_records', 'pos_daily_cash_backup', 'pos_cash_deposits', 'pos_cash_deposits_backup'].forEach(k => {
          const rawList = localStorage.getItem(k);
          if (!rawList) return;
          const arr = JSON.parse(rawList);
          if (!Array.isArray(arr)) return;
          const migrated = arr.map(r => r ? ({
            ...r,
            branchId: singleBranch.id,
            branch: singleBranch.name,
            branchName: singleBranch.name
          }) : r);
          localStorage.setItem(k, JSON.stringify(migrated));
        });
        localStorage.setItem('pos-active-branch', singleBranch.id);
        sessionStorage.setItem('pos-active-branch', singleBranch.id);
        localStorage.setItem('admin_accounting_branch', singleBranch.id);
        localStorage.removeItem('overview_kit_branch');
      } catch (_) {}
    } else {
      dbObj.branches = [singleBranch];
      dbObj._trustSingleStoreV1 = true;
    }
    return dbObj;
  }

  let _liveSyncVersion = (_trustBoot && _trustBoot.syncVersion) ? String(_trustBoot.syncVersion) : '';
  let _syncTimer = null;
  let _mutationEpoch = 0;
  let _pendingRemoteWrites = 0;
  let _remoteWriteChain = Promise.resolve();

  function _markLocalMutation() {
    _mutationEpoch += 1;
    return _mutationEpoch;
  }

  function _enqueueRemoteWrite(taskFn) {
    _markLocalMutation();
    _pendingRemoteWrites += 1;
    const run = _remoteWriteChain.then(
      () => Promise.resolve().then(taskFn),
      () => Promise.resolve().then(taskFn)
    );
    _remoteWriteChain = run.catch(() => null).finally(() => {
      _pendingRemoteWrites = Math.max(0, _pendingRemoteWrites - 1);
    });
    return run;
  }

  function _trustFetchHeaders() {
    const csrf = (_trustBoot && _trustBoot.csrfToken)
      || (global.parent && global.parent.document?.querySelector('meta[name="csrf-token"]')?.getAttribute('content'))
      || '';
    const slug = (_trustBoot && _trustBoot.storeSlug) ? String(_trustBoot.storeSlug) : '';
    return {
      'Content-Type': 'application/json',
      'Accept': 'application/json',
      ...(csrf ? { 'X-CSRF-TOKEN': csrf } : {}),
      ...(slug ? { 'X-MyStore-Slug': slug } : {})
    };
  }

  function _syncCashStorageFromServer(dailyCash, cashDeposits, deletedCashIds) {
    try {
      const store = _readSettingsStore();
      let mergedDelIds = [];
      try {
        const localDel = JSON.parse(localStorage.getItem('pos_deleted_cash_ids') || '[]');
        if (Array.isArray(localDel)) mergedDelIds.push(...localDel.map(String));
      } catch (_) {}
      if (Array.isArray(deletedCashIds)) {
        mergedDelIds.push(...deletedCashIds.map(String));
      }
      mergedDelIds = Array.from(new Set(mergedDelIds.filter(Boolean))).slice(-1000);
      const delSet = new Set(mergedDelIds);

      if (Array.isArray(deletedCashIds)) {
        store.pos_deleted_cash_ids = mergedDelIds;
        store.pos_deleted_ids = { dailyCash: mergedDelIds, updatedAt: new Date().toISOString() };
        localStorage.setItem('pos_deleted_cash_ids', JSON.stringify(mergedDelIds));
        global.__posDeletedCashIdArray = mergedDelIds;
      }

      if (Array.isArray(dailyCash)) {
        const cleanDailyCash = dailyCash.filter(r => r && r.id && !r.deleted && r.type !== 'deleted' && !delSet.has(String(r.id)));
        store.pos_daily_cash_records = cleanDailyCash;
        localStorage.setItem('pos_daily_cash', JSON.stringify(cleanDailyCash));
        localStorage.setItem('pos_daily_cash_records', JSON.stringify(cleanDailyCash));
        if (cleanDailyCash.length > 0) {
          localStorage.setItem('pos_daily_cash_backup', JSON.stringify(cleanDailyCash));
        } else {
          localStorage.removeItem('pos_daily_cash_backup');
        }
        global.__posDailyCashSnapshot = cleanDailyCash;
        global.__posDailyCashLoaded = true;
      }
      if (Array.isArray(cashDeposits)) {
        const cleanDeposits = cashDeposits.filter(r => r && r.id && !r.deleted && r.type !== 'deleted' && !delSet.has(String(r.id)));
        store.pos_cash_deposits = cleanDeposits;
        localStorage.setItem('pos_cash_deposits', JSON.stringify(cleanDeposits));
        if (cleanDeposits.length > 0) {
          localStorage.setItem('pos_cash_deposits_backup', JSON.stringify(cleanDeposits));
        } else {
          localStorage.removeItem('pos_cash_deposits_backup');
        }
        global.__posDepositsSnapshot = cleanDeposits;
        global.__posDepositsLoaded = true;
        try {
          global.dispatchEvent(new CustomEvent('pos-deposits-changed', { detail: cleanDeposits }));
        } catch (_) {}
      }
      localStorage.setItem(STORAGE_KEYS.settings, JSON.stringify(store));
    } catch (_) {}
  }

  function _buildLiveDBFromSyncPayload(syncData, boot) {
    const singleBranch = _resolveSingleBranch(boot || _trustBoot);
    const branches = (Array.isArray(syncData?.branches) && syncData.branches.length > 0)
      ? syncData.branches
      : [singleBranch];
    if (syncData?.version) {
      _liveSyncVersion = String(syncData.version);
    }
    if (Array.isArray(syncData?.dailyCash) || Array.isArray(syncData?.cashDeposits) || Array.isArray(syncData?.deletedCashIds)) {
      _syncCashStorageFromServer(
        syncData.dailyCash || [],
        syncData.cashDeposits || [],
        syncData.deletedCashIds
      );
    }
    try {
      localStorage.setItem('pos-active-branch', branches[0].id);
      sessionStorage.setItem('pos-active-branch', branches[0].id);
      localStorage.setItem('admin_accounting_branch', branches[0].id);
      if (branches.length <= 1) {
        localStorage.removeItem('overview_kit_branch');
      }
    } catch (_) {}

    return {
      branches,
      equipment: Array.isArray(syncData?.equipment) ? syncData.equipment : [],
      orders: Array.isArray(syncData?.orders) ? syncData.orders : [],
      accounting: Array.isArray(syncData?.accounting) ? syncData.accounting : [],
      photoBookings: [],
      users: Array.isArray(syncData?.users) && syncData.users.length > 0
        ? syncData.users
        : [{ id: 'admin-1', name: 'แอดมินร้าน', role: 'admin', branchId: branches[0].id }],
      siteSettings: syncData?.siteSettings || { posSettings: { [branches[0].id]: { finePerDay: 0, shares: {} } } },
      syncSummary: syncData?.syncSummary || null,
      _trustSingleStoreV1: true,
      _fromLiveDbSync: true
    };
  }

  function loadInitialDB() {
    if (_trustBoot && _trustBoot.syncData && typeof _trustBoot.syncData === 'object') {
      const liveDb = _buildLiveDBFromSyncPayload(_trustBoot.syncData, _trustBoot);
      try { localStorage.setItem(STORAGE_KEYS.db, JSON.stringify(liveDb)); } catch (_) {}
      return liveDb;
    }
    try {
      const raw = localStorage.getItem(STORAGE_KEYS.db);
      if (raw) {
        const parsed = JSON.parse(raw);
        if (parsed && Array.isArray(parsed.branches) && parsed.branches.length > 0) {
          const normalized = _normalizeSingleStoreDB(parsed, _trustBoot);
          try { localStorage.setItem(STORAGE_KEYS.db, JSON.stringify(normalized)); } catch (_) {}
          return normalized;
        }
      }
    } catch (_) {}
    const demo = createDefaultDemoData(null, _trustBoot);
    const singleBranch = demo.branches[0];
    try {
      localStorage.setItem(STORAGE_KEYS.db, JSON.stringify(demo));
      if (!localStorage.getItem('pos_daily_cash')) {
        const yestRecord = [{
          id: 'dcr_' + demo._demoSeededYesterday + '_' + singleBranch.id,
          branch: singleBranch.name,
          branchName: singleBranch.name,
          branchId: singleBranch.id,
          date: demo._demoSeededYesterday,
          actualCash: 500,
          systemCash: 500,
          openingCash: 0,
          diff: 0,
          note: 'เงินทอนเปิดลิ้นชักยกยอดร้าน',
          recordedBy: 'แอดมินร้าน',
          recordedAt: new Date(Date.now() - 86400000).toISOString()
        }];
        localStorage.setItem('pos_daily_cash', JSON.stringify(yestRecord));
        localStorage.setItem('pos_daily_cash_records', JSON.stringify(yestRecord));
      }
      if (!localStorage.getItem('pos_cash_deposits')) {
        localStorage.setItem('pos_cash_deposits', '[]');
      }
      localStorage.setItem('pos-active-branch', singleBranch.id);
      sessionStorage.setItem('pos-active-branch', singleBranch.id);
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

  function _postEntriesAction(bodyPayload) {
    if (!_trustBoot || !_trustBoot.saveEntriesUrl || typeof fetch !== 'function') return Promise.resolve(null);
    return _enqueueRemoteWrite(() =>
      fetch(_trustBoot.saveEntriesUrl, {
        method: 'POST',
        headers: _trustFetchHeaders(),
        credentials: 'same-origin',
        body: JSON.stringify(bodyPayload)
      })
        .then(r => (r.ok ? r.json() : null))
        .then(res => {
          if (res && res.version) _liveSyncVersion = String(res.version);
          return res;
        })
        .catch(() => null)
    );
  }

  function saveAccountingEntry(entry) {
    if (!entry) return;
    if (!Array.isArray(_db.accounting)) _db.accounting = [];
    const idx = _db.accounting.findIndex(x => x && x.id === entry.id);
    if (idx >= 0) {
      _db.accounting[idx] = { ..._db.accounting[idx], ...entry };
    } else {
      _db.accounting.unshift(entry);
    }
    _markLocalMutation();
    saveDB();
    _postEntriesAction({ action: 'upsert', entry });
  }

  function saveAccountingEntriesBatch(entries) {
    const list = Array.isArray(entries) ? entries.filter(Boolean) : [];
    if (!list.length) return;
    if (!Array.isArray(_db.accounting)) _db.accounting = [];
    for (let i = list.length - 1; i >= 0; i--) {
      const entry = list[i];
      const idx = _db.accounting.findIndex(x => x && x.id === entry.id);
      if (idx >= 0) {
        _db.accounting[idx] = { ..._db.accounting[idx], ...entry };
      } else {
        _db.accounting.unshift(entry);
      }
    }
    _markLocalMutation();
    saveDB();
    _postEntriesAction({ action: 'upsert_batch', entries: list });
  }

  function deleteAccountingEntry(entryId) {
    if (!entryId || !Array.isArray(_db.accounting)) return;
    _db.accounting = _db.accounting.filter(x => x && x.id !== entryId);
    _markLocalMutation();
    saveDB();
    _postEntriesAction({ action: 'delete', entry_id: String(entryId) });
  }

  function deleteAccountingEntriesBatch(entryIds) {
    const ids = Array.isArray(entryIds) ? Array.from(new Set(entryIds.map(String).filter(Boolean))) : [];
    if (!ids.length || !Array.isArray(_db.accounting)) return;
    const idSet = new Set(ids);
    _db.accounting = _db.accounting.filter(x => x && !idSet.has(String(x.id)));
    _markLocalMutation();
    saveDB();
    _postEntriesAction({ action: 'delete_batch', entry_ids: ids });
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
        const a = JSON.parse(localStorage.getItem('pos_daily_cash_records') || 'null');
        if (Array.isArray(a)) return a;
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
    if (key === 'pos_deleted_ids') {
      try {
        const arr = JSON.parse(localStorage.getItem('pos_deleted_cash_ids') || '[]');
        return { dailyCash: Array.isArray(arr) ? arr : [] };
      } catch (_) { return { dailyCash: [] }; }
    }
    return null;
  }

  async function ckVpsSettingsSet(key, val) {
    let remotePromise = null;
    try {
      const store = _readSettingsStore();
      store[key] = val;
      if (key === 'pos_daily_cash_records') {
        const cleanArr = Array.isArray(val) ? val : [];
        store.pos_daily_cash_records = cleanArr;
        localStorage.setItem('pos_daily_cash', JSON.stringify(cleanArr));
        localStorage.setItem('pos_daily_cash_records', JSON.stringify(cleanArr));
        if (cleanArr.length > 0) {
          localStorage.setItem('pos_daily_cash_backup', JSON.stringify(cleanArr));
        } else {
          localStorage.removeItem('pos_daily_cash_backup');
        }
        global.__posDailyCashSnapshot = cleanArr;
        global.__posDailyCashLoaded = true;
      } else if (key === 'pos_cash_deposits') {
        const cleanArr = Array.isArray(val) ? val : [];
        store.pos_cash_deposits = cleanArr;
        localStorage.setItem('pos_cash_deposits', JSON.stringify(cleanArr));
        if (cleanArr.length > 0) {
          localStorage.setItem('pos_cash_deposits_backup', JSON.stringify(cleanArr));
        } else {
          localStorage.removeItem('pos_cash_deposits_backup');
        }
        global.__posDepositsSnapshot = cleanArr;
        global.__posDepositsLoaded = true;
      } else if (key === 'pos_deleted_cash_ids' || key === 'pos_deleted_ids') {
        const rawArr = Array.isArray(val) ? val : (val && Array.isArray(val.dailyCash) ? val.dailyCash : []);
        const cleanArr = Array.from(new Set(rawArr.map(String).filter(Boolean))).slice(-1000);
        store.pos_deleted_cash_ids = cleanArr;
        store.pos_deleted_ids = { dailyCash: cleanArr, updatedAt: new Date().toISOString() };
        localStorage.setItem('pos_deleted_cash_ids', JSON.stringify(cleanArr));
        global.__posDeletedCashIdArray = cleanArr;
      }
      localStorage.setItem(STORAGE_KEYS.settings, JSON.stringify(store));
      _markLocalMutation();
      _emitChange('settings:' + key);

      const syncKeys = ['pos_daily_cash_records', 'pos_cash_deposits', 'pos_deleted_cash_ids', 'pos_deleted_ids'];
      if (syncKeys.includes(key) && _trustBoot && _trustBoot.saveCashStateUrl && typeof fetch === 'function') {
        const payloadRecords = (key === 'pos_deleted_ids' && val && typeof val === 'object' && !Array.isArray(val))
          ? (Array.isArray(val.dailyCash) ? val.dailyCash : [])
          : (Array.isArray(val) ? val : []);
        remotePromise = _enqueueRemoteWrite(() =>
          fetch(_trustBoot.saveCashStateUrl, {
            method: 'POST',
            headers: _trustFetchHeaders(),
            credentials: 'same-origin',
            body: JSON.stringify({ key, records: payloadRecords })
          })
            .then(r => (r.ok ? r.json() : null))
            .then(res => {
              if (res && res.version) _liveSyncVersion = String(res.version);
              return res;
            })
            .catch(() => null)
        );
      }
    } catch (_) {}
    if (remotePromise) {
      await remotePromise;
    }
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
    const firstBranchId = (_db.branches && _db.branches[0] && _db.branches[0].id) || 'trust';
    return global.currentUser || { id: 'admin-1', name: 'แอดมินร้าน', role: 'admin', branchId: firstBranchId };
  }

  function ckGetVisibleBranches() {
    return (_db && Array.isArray(_db.branches)) ? _db.branches : [];
  }

  function openOrderDetailModal(orderId, txHint) {
    const cleanId = String(orderId || '').trim();
    const ord = (_db.orders || []).find(o => o && (o.id === cleanId || o.queueNumber === cleanId));
    if (typeof global.__openCafeOrderDetailModal === 'function') {
      global.__openCafeOrderDetailModal(cleanId, ord || null, txHint || null);
      return;
    }
    if (!ord) {
      showToast('ไม่พบรายละเอียดออร์เดอร์ ' + cleanId, 'info');
      return;
    }
    const statusTxt = ord.orderStatusLabel || ord.status || '';
    const payTxt = ord.paymentStatusLabel || (ord.paymentStatus === 'paid' ? 'ชำระเงินแล้ว' : 'ยังไม่ชำระ');
    showToast(`${ord.id} — ${ord.customerName || 'ลูกค้า'} (${formatMoney(ord.total)}) • ${statusTxt} / ${payTxt}`, 'info');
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
  global.saveAccountingEntriesBatch = saveAccountingEntriesBatch;
  global.deleteAccountingEntry = deleteAccountingEntry;
  global.deleteAccountingEntriesBatch = deleteAccountingEntriesBatch;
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

  const _catListeners = new Set();

  function _readCategoryLocalOverrides() {
    try {
      const raw = localStorage.getItem(STORAGE_KEYS.categories);
      if (raw) {
        const parsed = JSON.parse(raw);
        if (parsed && typeof parsed === 'object') {
          return {
            custom: Array.isArray(parsed.custom) ? parsed.custom : [],
            hidden: Array.isArray(parsed.hidden) ? parsed.hidden : []
          };
        }
      }
    } catch (_) {}
    return { custom: [], hidden: [] };
  }

  function _writeCategoryLocalOverrides(overrides) {
    try {
      localStorage.setItem(STORAGE_KEYS.categories, JSON.stringify({
        custom: Array.isArray(overrides?.custom) ? overrides.custom : [],
        hidden: Array.isArray(overrides?.hidden) ? overrides.hidden : []
      }));
    } catch (_) {}
  }

  function _resolveGroupLabel(group, dir) {
    switch (group) {
      case 'income': return 'รายรับร้านกาแฟ';
      case 'ingredients': return 'วัตถุดิบ';
      case 'packaging': return 'พาชนะ / บรรจุภัณฑ์';
      case 'fixed_cost': return 'ฟิกคอสทั่วไป';
      default: return dir === 'in' ? 'รายรับร้านกาแฟ' : 'รายจ่ายอื่นๆ';
    }
  }

  function _buildActiveCategories() {
    const bootCats = (_trustBoot && Array.isArray(_trustBoot.categories) && _trustBoot.categories.length > 0)
      ? _trustBoot.categories
      : null;

    if (bootCats && (!_trustBoot._dirtyLocalOverrides)) {
      return bootCats.map(c => ({
        name: String(c.name || '').trim(),
        dir: c.dir === 'in' ? 'in' : 'out',
        group: String(c.group || (c.dir === 'in' ? 'income' : 'fixed_cost')),
        groupLabel: String(c.groupLabel || _resolveGroupLabel(c.group, c.dir)),
        source: String(c.source || 'default')
      })).filter(c => c.name);
    }

    const base = bootCats || DEFAULT_CAFE_CATEGORIES;
    const overrides = _readCategoryLocalOverrides();
    const hiddenSet = new Set((overrides.hidden || []).map(h => String(h || '').trim().toLowerCase()));
    const result = [];
    const seen = new Set();

    base.forEach(c => {
      const clean = String(c?.name || '').trim();
      if (!clean) return;
      const norm = clean.toLowerCase();
      if (hiddenSet.has(norm) || seen.has(norm)) return;
      seen.add(norm);
      result.push({
        name: clean,
        dir: c.dir === 'in' ? 'in' : 'out',
        group: String(c.group || (c.dir === 'in' ? 'income' : 'fixed_cost')),
        groupLabel: String(c.groupLabel || _resolveGroupLabel(c.group, c.dir)),
        source: String(c.source || 'default')
      });
    });

    (overrides.custom || []).forEach(c => {
      const clean = String(c?.name || '').trim();
      if (!clean) return;
      const norm = clean.toLowerCase();
      if (hiddenSet.has(norm) || seen.has(norm)) return;
      seen.add(norm);
      const dir = c.dir === 'in' ? 'in' : 'out';
      const grp = String(c.group || (dir === 'in' ? 'income' : 'fixed_cost'));
      result.push({
        name: clean,
        dir,
        group: grp,
        groupLabel: String(c.groupLabel || _resolveGroupLabel(grp, dir)),
        source: 'custom'
      });
    });

    return result;
  }

  let _categories = _buildActiveCategories();

  function _notifyCategoriesChanged() {
    const snapshot = _categories.map(c => ({ ...c }));
    try {
      global.dispatchEvent(new CustomEvent('accounting-categories-updated', { detail: { categories: snapshot } }));
    } catch (_) {}
    _catListeners.forEach(cb => {
      try { cb(snapshot); } catch (_) {}
    });
  }

  function _syncCategoriesToServer(payload) {
    if (!_trustBoot || !_trustBoot.saveCategoriesUrl || typeof fetch !== 'function') return;
    _enqueueRemoteWrite(() =>
      fetch(_trustBoot.saveCategoriesUrl, {
        method: 'POST',
        headers: _trustFetchHeaders(),
        credentials: 'same-origin',
        body: JSON.stringify(payload)
      })
        .then(r => r.ok ? r.json() : null)
        .then(data => {
          if (data && data.success && Array.isArray(data.categories)) {
            _trustBoot.categories = data.categories;
            _trustBoot.customCategories = data.custom || [];
            _trustBoot.hiddenCategories = data.hidden || [];
            _trustBoot._dirtyLocalOverrides = false;
            _writeCategoryLocalOverrides({
              custom: _trustBoot.customCategories,
              hidden: _trustBoot.hiddenCategories
            });
            _categories = _buildActiveCategories();
            _notifyCategoriesChanged();
          }
        })
        .catch(() => {})
    );
  }

  let _syncInFlight = false;
  async function _pollLiveSync(force) {
    if (!_trustBoot || !_trustBoot.syncUrl || typeof fetch !== 'function' || _syncInFlight) return false;
    if (!force && _pendingRemoteWrites > 0) return false;
    _syncInFlight = true;
    const startEpoch = _mutationEpoch;
    try {
      const sep = _trustBoot.syncUrl.includes('?') ? '&' : '?';
      const url = force || !_liveSyncVersion
        ? _trustBoot.syncUrl
        : `${_trustBoot.syncUrl}${sep}version=${encodeURIComponent(_liveSyncVersion)}`;
      const res = await fetch(url, {
        method: 'GET',
        headers: _trustFetchHeaders(),
        credentials: 'same-origin'
      });
      if (!res.ok) return false;
      const json = await res.json();
      if (!force && (_pendingRemoteWrites > 0 || _mutationEpoch !== startEpoch)) {
        return false;
      }
      if (json && json.unchanged === false && json.syncData) {
        _liveSyncVersion = String(json.version || json.syncData.version || '');
        _db = _buildLiveDBFromSyncPayload(json.syncData, _trustBoot);
        try { localStorage.setItem(STORAGE_KEYS.db, JSON.stringify(_db)); } catch (_) {}
        if (Array.isArray(json.categories) && json.categories.length > 0 && !_trustBoot._dirtyLocalOverrides) {
          _trustBoot.categories = json.categories;
          _categories = _buildActiveCategories();
          _notifyCategoriesChanged();
        }
        try {
          global.dispatchEvent(new CustomEvent('orders-refreshed', { detail: { reason: 'live-sync' } }));
        } catch (_) {}
        _emitChange('live-sync');
        return true;
      }
      if (json && json.version) {
        _liveSyncVersion = String(json.version);
      }
    } catch (_) {
    } finally {
      _syncInFlight = false;
    }
    return false;
  }

  function _scheduleNextLiveSync() {
    if (!_trustBoot || !_trustBoot.syncUrl) return;
    if (_syncTimer) clearTimeout(_syncTimer);
    const hidden = typeof document !== 'undefined' && document.hidden;
    const delay = hidden ? 25000 : 4500;
    _syncTimer = setTimeout(async () => {
      await _pollLiveSync(false);
      _scheduleNextLiveSync();
    }, delay);
  }

  if (typeof document !== 'undefined' && _trustBoot && _trustBoot.syncUrl) {
    document.addEventListener('visibilitychange', () => {
      if (!document.hidden) {
        _pollLiveSync(false);
        _scheduleNextLiveSync();
      }
    });
    if (typeof global.addEventListener === 'function') {
      global.addEventListener('focus', () => { _pollLiveSync(false); });
    }
    _scheduleNextLiveSync();
  }

  if (_trustBoot && (Array.isArray(_trustBoot.customCategories) || Array.isArray(_trustBoot.hiddenCategories))) {
    _writeCategoryLocalOverrides({
      custom: _trustBoot.customCategories || [],
      hidden: _trustBoot.hiddenCategories || []
    });
  }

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
        siteSettings: nextData.siteSettings || _db.siteSettings || {},
        _trustSingleStoreV1: true
      };
      saveDB();
    },
    getCategories: function () {
      return _categories.map(c => ({ ...c }));
    },
    getCategoryDir: function (name) {
      const target = String(name || '').trim();
      const exact = _categories.find(x => x.name === target);
      if (exact) return exact.dir;
      const lower = target.toLowerCase();
      const ci = _categories.find(x => x.name.toLowerCase() === lower);
      if (ci) return ci.dir;
      return 'out';
    },
    addCategory: function (input) {
      const name = String(input?.name || '').trim();
      if (!name) return null;
      const dir = input?.dir === 'in' ? 'in' : 'out';
      const group = String(input?.group || (dir === 'in' ? 'income' : 'fixed_cost'));
      const newEntry = {
        name,
        dir,
        group,
        groupLabel: _resolveGroupLabel(group, dir),
        source: 'custom'
      };
      const norm = name.toLowerCase();
      if (_trustBoot) {
        _trustBoot._dirtyLocalOverrides = true;
      }
      const overrides = _readCategoryLocalOverrides();
      overrides.hidden = (overrides.hidden || []).filter(h => String(h || '').trim().toLowerCase() !== norm);
      overrides.custom = (overrides.custom || []).filter(c => String(c?.name || '').trim().toLowerCase() !== norm);
      overrides.custom.push(newEntry);
      _writeCategoryLocalOverrides(overrides);

      _categories = _categories.filter(c => c.name.toLowerCase() !== norm);
      _categories.push(newEntry);
      if (_trustBoot && Array.isArray(_trustBoot.categories)) {
        _trustBoot.categories = _categories.map(c => ({ ...c }));
      }
      _notifyCategoriesChanged();
      _syncCategoriesToServer({ action: 'add', name, dir, group });
      return newEntry;
    },
    deleteCategory: function (name) {
      const clean = String(name || '').trim();
      if (!clean) return false;
      const norm = clean.toLowerCase();
      if (_trustBoot) {
        _trustBoot._dirtyLocalOverrides = true;
      }
      const overrides = _readCategoryLocalOverrides();
      overrides.custom = (overrides.custom || []).filter(c => String(c?.name || '').trim().toLowerCase() !== norm);
      if (!(overrides.hidden || []).some(h => String(h || '').trim().toLowerCase() === norm)) {
        overrides.hidden = [...(overrides.hidden || []), clean];
      }
      _writeCategoryLocalOverrides(overrides);

      _categories = _categories.filter(c => c.name.toLowerCase() !== norm);
      if (_trustBoot && Array.isArray(_trustBoot.categories)) {
        _trustBoot.categories = _categories.map(c => ({ ...c }));
      }
      _notifyCategoriesChanged();
      _syncCategoriesToServer({ action: 'delete', name: clean });
      return true;
    },
    onCategoriesChange: function (cb) {
      if (typeof cb === 'function') _catListeners.add(cb);
      return function () { _catListeners.delete(cb); };
    },
    setTrustBoot: function (boot) {
      if (!boot || typeof boot !== 'object') return;
      _trustBoot = { ...boot, _dirtyLocalOverrides: false };
      if (Array.isArray(boot.customCategories) || Array.isArray(boot.hiddenCategories)) {
        _writeCategoryLocalOverrides({
          custom: boot.customCategories || [],
          hidden: boot.hiddenCategories || []
        });
      }
      _categories = _buildActiveCategories();
      if (boot.syncData && typeof boot.syncData === 'object') {
        _db = _buildLiveDBFromSyncPayload(boot.syncData, _trustBoot);
      } else {
        _db = _normalizeSingleStoreDB(_db, _trustBoot);
      }
      try { localStorage.setItem(STORAGE_KEYS.db, JSON.stringify(_db)); } catch (_) {}
      _notifyCategoriesChanged();
      _emitChange('trust-boot');
      if (boot.syncUrl) {
        _scheduleNextLiveSync();
      }
    },
    refreshSyncNow: function () {
      return _pollLiveSync(true);
    },
    reconcileOverviewWithLedger: function (startCE, endCE, branchId, overviewSummary) {
      const db = _db || {};
      const allAcc = Array.isArray(db.accounting) ? db.accounting : [];
      const allOrders = Array.isArray(db.orders) ? db.orders : [];
      const branches = Array.isArray(db.branches) ? db.branches : [];
      const activeSingleBid = branches.length <= 1 ? (branches[0]?.id || '') : '';
      const effectiveBid = activeSingleBid ? '' : (branchId || '');

      let delIds = [];
      try {
        const loc = JSON.parse(localStorage.getItem('pos_deleted_cash_ids') || '[]');
        if (Array.isArray(loc)) delIds = loc.map(String);
      } catch (_) {}
      const delDepTs = delIds
        .map(did => {
          const m = did.match(/^dep_[^_]+_(\d+)(?:_|$)/);
          return m ? Number(m[1]) : null;
        })
        .filter(n => Number.isFinite(n));

      const isOrphanDep = row => {
        if (!row || !delDepTs.length) return false;
        const m = String(row.id || '').match(/^tx_dep_(?:out|in|fee)_(\d+)/);
        return !!(m && delDepTs.some(dts => Math.abs(Number(m[1]) - dts) <= 10));
      };
      const isInternalDep = row => {
        if (!row) return false;
        const id = String(row.id || '');
        return Boolean(
          row.isDeposit ||
          row.isInternalTransfer ||
          row.category === 'ขึ้นเงินโอน' ||
          id.startsWith('tx_dep_out_') ||
          id.startsWith('tx_dep_in_')
        );
      };

      let ledgerIn = 0;
      let ledgerOut = 0;
      let ledgerCount = 0;
      let unpaidPendingCount = 0;
      let unpaidPendingTotal = 0;
      let internalTransferCount = 0;
      let internalTransferTotal = 0;
      const loggedOrderIds = new Set();
      const missingDateRows = [];
      const branchMismatchRows = [];

      allAcc.forEach(a => {
        if (!a) return;
        const rawDate = a.date || a.createdAt || '';
        const ceDate = ensureCE(rawDate);
        if (!ceDate || !/^\d{4}-\d{2}-\d{2}$/.test(ceDate)) {
          missingDateRows.push({
            id: a.id || '-',
            reason: 'วันที่ไม่สมบูรณ์ (' + String(rawDate || 'ว่าง') + ')',
            amount: Number(a.amount) || 0,
            desc: a.description || a.item || a.category || ''
          });
          return;
        }
        if (startCE && endCE && (ceDate < startCE || ceDate > endCE)) return;
        if (effectiveBid && a.branchId !== effectiveBid) {
          branchMismatchRows.push({
            id: a.id || '-',
            reason: `รหัสร้าน/สาขาต่าง (${a.branchId || 'ว่าง'} ≠ ${effectiveBid})`,
            amount: Number(a.amount) || 0,
            desc: a.description || a.item || a.category || ''
          });
          return;
        }
        if (isOrphanDep(a)) return;
        if (isInternalDep(a)) {
          internalTransferCount += 1;
          internalTransferTotal += Number(a.amount) || 0;
          return;
        }
        if (a.isUnpaidPending && !a.isCancelledOrder) {
          unpaidPendingCount += 1;
          unpaidPendingTotal += Number(a.amount) || 0;
          return;
        }
        if (a.isAuditLog || a.excludeFromTotals) return;

        const amt = Number(a.amount) || 0;
        const isOut = a.type === 'expense' || a.dir === 'out';
        if (isOut) ledgerOut += amt;
        else {
          ledgerIn += amt;
          if (a.orderId) loggedOrderIds.add(String(a.orderId));
          if (a.docNo) loggedOrderIds.add(String(a.docNo));
        }
        ledgerCount += 1;
      });

      const missingOrdersInAccounting = [];
      allOrders.forEach(o => {
        if (!o || o.excludeFromAccounting) return;
        const ce = ensureCE(o.createdAt || o.startDate || '');
        if (!ce || (startCE && endCE && (ce < startCE || ce > endCE))) return;
        if (effectiveBid && o.branchId !== effectiveBid) return;
        const st = String(o.status || '').toLowerCase();
        const ps = String(o.paymentStatus || '').toLowerCase();
        if (['rejected', 'cancelled_timeout', 'cancelled_admin', 'cancelled'].includes(st)) return;
        if (ps === 'unpaid' || ps === 'refunded') return;
        if (loggedOrderIds.has(String(o.id))) return;
        const rev = orderRevenue(o, allAcc);
        if (rev > 0) {
          ledgerIn += rev;
          ledgerCount += 1;
          missingOrdersInAccounting.push({
            id: o.id,
            reason: 'ออร์เดอร์ที่ชำระแล้วในตาราง Order ยังไม่สร้าง TX-* คู่ในบัญชี (ระบบดึงชดเชยให้อัตโนมัติ)',
            amount: rev,
            desc: o.customerName || o.id
          });
        }
      });

      const ov = overviewSummary && typeof overviewSummary === 'object' ? overviewSummary : {};
      const overviewIn = Math.round(Number(ov.totalRevAll != null ? ov.totalRevAll : ledgerIn));
      const overviewOut = Math.round(Number(ov.totalExpense != null ? ov.totalExpense : ledgerOut));
      const overviewNet = Math.round(Number(ov.totalNetProfit != null ? ov.totalNetProfit : (ledgerIn - ledgerOut)));

      const roundLedgerIn = Math.round(ledgerIn);
      const roundLedgerOut = Math.round(ledgerOut);
      const roundLedgerNet = roundLedgerIn - roundLedgerOut;

      const diffIn = overviewIn - roundLedgerIn;
      const diffOut = overviewOut - roundLedgerOut;
      const diffNet = overviewNet - roundLedgerNet;

      const anomalies = [];
      if (Math.abs(diffIn) >= 1) {
        anomalies.push({
          type: 'diff_income',
          title: 'ยอดรายรับรวมไม่ตรงกัน',
          detail: `หน้ารายรับ-จ่าย & สรุปรายวัน = ฿${roundLedgerIn.toLocaleString('th-TH')} · หน้าภาพรวม = ฿${overviewIn.toLocaleString('th-TH')} (ต่าง ${diffIn > 0 ? '+' : ''}฿${diffIn.toLocaleString('th-TH')})`
        });
      }
      if (Math.abs(diffOut) >= 1) {
        anomalies.push({
          type: 'diff_expense',
          title: 'ยอดรายจ่ายรวมไม่ตรงกัน',
          detail: `หน้ารายรับ-จ่าย & สรุปรายวัน = ฿${roundLedgerOut.toLocaleString('th-TH')} · หน้าภาพรวม = ฿${overviewOut.toLocaleString('th-TH')} (ต่าง ${diffOut > 0 ? '+' : ''}฿${diffOut.toLocaleString('th-TH')})`
        });
      }
      if (Math.abs(diffNet) >= 1 && anomalies.length === 0) {
        anomalies.push({
          type: 'diff_net',
          title: 'ยอดกำไรสุทธิไม่ตรงกัน',
          detail: `รายรับ-จ่าย = ฿${roundLedgerNet.toLocaleString('th-TH')} · ภาพรวม = ฿${overviewNet.toLocaleString('th-TH')}`
        });
      }
      missingOrdersInAccounting.forEach(m => anomalies.push({ type: 'missing_tx', title: `ออร์เดอร์ ${m.id}`, detail: `${m.reason} (฿${m.amount.toLocaleString('th-TH')})` }));
      missingDateRows.forEach(m => anomalies.push({ type: 'bad_date', title: `รายการ ${m.id}`, detail: `${m.reason} — ${m.desc}` }));
      branchMismatchRows.forEach(m => anomalies.push({ type: 'branch_mismatch', title: `รายการ ${m.id}`, detail: m.reason }));

      const matched = anomalies.length === 0 && Math.abs(diffIn) < 1 && Math.abs(diffOut) < 1 && Math.abs(diffNet) < 1;

      return {
        matched,
        ledgerIn: roundLedgerIn,
        ledgerOut: roundLedgerOut,
        ledgerNet: roundLedgerNet,
        ledgerCount,
        overviewIn,
        overviewOut,
        overviewNet,
        diffIn,
        diffOut,
        diffNet,
        unpaidPendingCount,
        unpaidPendingTotal: Math.round(unpaidPendingTotal),
        internalTransferCount,
        internalTransferTotal: Math.round(internalTransferTotal),
        anomalies,
        checkedAt: new Date().toLocaleTimeString('th-TH', { hour: '2-digit', minute: '2-digit', second: '2-digit' })
      };
    },
    getSyncSummary: function () {
      return (_db && _db.syncSummary) ? { ..._db.syncSummary } : null;
    },
    getBootInfo: function () {
      return _trustBoot ? { ..._trustBoot } : { singleStore: true, storeName: (_db.branches && _db.branches[0]?.name) || 'TRUST.' };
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

  if (typeof global.addEventListener === 'function') {
    global.addEventListener('message', function (ev) {
      try {
        if (ev && ev.data && ev.data.type === 'MALA_TRUST_KIT_BOOT' && ev.data.payload) {
          global.MalaFinanceKit.setTrustBoot(ev.data.payload);
        }
      } catch (_) {}
    });
  }
})(typeof window !== 'undefined' ? window : globalThis);
