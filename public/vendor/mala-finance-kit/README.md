# Mala Finance Kit (ระบบรายรับ-จ่าย 4 แท็บย่อยสำหรับเว็บ หม่าล่าสตรีท)

ชุดโมดูลสำเร็จรูปที่คัดลอกระบบ, UI, การคำนวณ และการทำงานทั้งหมดของแท็บ **รายรับ-จ่าย** ออกมาแบบ 100% พร้อมใช้งานต่อกันในหน้าเดียว (ซิงค์ข้อมูลเดียวกันทุกแท็บแบบเรียลไทม์) โดยรวม 4 แท็บย่อยไว้ภายใต้แถบแคปซูลเดียว:

1. **บันทึกรายการ** — KPI 4 การ์ด (`รายรับวันนี้`, `รายจ่ายวันนี้`, `คงเหลือวันนี้`, `เงินเข้า: สด vs โอน`), ฟอร์ม `บันทึกรายการใหม่`, ระบบลิ้นชักเงินสด (`1. เงินสดวันนี้ | 2. เงินสดเมื่อวาน | 3. เงินสดรวม`, บันทึกยอดเงินสดรายวัน, ขึ้นเงินสดเป็นเงินโอนพร้อม Keypad Modal), และ `รายการล่าสุด` พร้อมค้นหา/กรอง/ลบ/ดูรายละเอียด
2. **สรุปรายวัน** — สรุปรายรับ-รายจ่ายแยกหมวดหมู่, ช่วงวันที่, เปรียบเทียบรายวัน, ปิดงบประจำเดือน และหน้าต่างพรีวิว/แคปเจอร์
3. **ภาพรวม** — Dashboard สถิติ, กราฟแนวโน้ม 30 วัน/รายเดือน, กราฟโดนัทสัดส่วนหมวดหมู่, การ์ด Ranking แยกสี, และ Analytics รายได้-รายจ่าย (Bar + Spline)
4. **บัญชี (ส่วนบนตามภาพที่ 3)** — แท็บเลือกสาขา, แถบกรอง `รายเดือน / รายปี / ทั้งหมด`, ตัวเลือกเดือน/ปี พ.ศ., การ์ดสรุป 3 ช่อง (`รายได้รวม`, `รายจ่ายรวม`, `คงเหลือสุทธิ`) และตารางหมวดหมู่ 3 คอลัมน์ (`บริการประจำวัน`, `ค่าจ้างและสวัสดิการทีมงาน`, `ค่าใช้จ่ายประจำ`) พร้อมปุ่มย่อ/ขยาย

---

## ไฟล์ภายในโฟลเดอร์ `export-mala-finance-kit/`

- `index.html` — หน้าแสดงผลพร้อมใช้งาน เปิดทดสอบได้ทันทีโดยไม่ต้องต่อ Firebase หรือ Backend
- `mala-finance.css` — ไฟล์สไตล์รวมทั้งหมดของทั้ง 4 แท็บย่อย
- `mala-finance-data.js` — Store กลางสำหรับซิงค์ข้อมูลระหว่างทุกแท็บ + บันทึกลง `localStorage` อัตโนมัติ + ชุดข้อมูลตัวอย่างพร้อมใช้งาน + Public API (`window.MalaFinanceKit`)
- `mala-pos-finance.js` — โมดูล React (`FinanceHubStandalone`, `Transactions`, `DailySummary`, `CustomModal`)
- `mala-overview.js` — โมดูล `ภาพรวม` (`OverviewKit`) เชื่อมกับข้อมูล Store เดียวกัน
- `mala-accounting.js` — โมดูล `บัญชี` (ส่วนบน) เชื่อมกับข้อมูล Store เดียวกัน

---

## วิธีทดสอบเปิดดูทันที

เปิดไฟล์ `index.html` ผ่าน Live Server / Local Web Server (เช่น `npx serve .` หรือ PHP/Nginx) เพื่อโหลดฟอนต์และ Chart.js ได้ครบถ้วน

---

## วิธีนำไปติดตั้งในเว็บ "หม่าล่าสตรีท"

1. คัดลอกทั้งโฟลเดอร์ `export-mala-finance-kit/` ไปวางไว้ในโปรเจกต์เว็บหม่าล่าสตรีท
2. โหลดไลบรารีพื้นฐานและ CSS ใน `<head>` ของหน้าที่ต้องการวางแท็บ **รายรับ-จ่าย**:

```html
<link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Thai:wght@400;500;600;700;800&family=Prompt:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="./export-mala-finance-kit/mala-finance.css">
<script crossorigin src="https://unpkg.com/react@18/umd/react.production.min.js"></script>
<script crossorigin src="https://unpkg.com/react-dom@18/umd/react-dom.production.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
```

3. วางโครงสร้าง HTML จาก `index.html` (แท็ก `#pos-root`, `#mala-overview-host`, `#mala-accounting-host` ภายใน `<div class="mala-finance-shell">...</div>`)
4. โหลดสคริปต์เรียงลำดับดังนี้:

```html
<script src="./export-mala-finance-kit/mala-finance-data.js"></script>
<script src="./export-mala-finance-kit/mala-overview.js"></script>
<script src="./export-mala-finance-kit/mala-accounting.js"></script>
<script src="./export-mala-finance-kit/mala-pos-finance.js"></script>
```

---

## การเชื่อมต่อข้อมูลจริงของเว็บหม่าล่าสตรีท (`window.MalaFinanceKit`)

เมื่อโหลดข้อมูลสาขา, ออเดอร์ และรายการบัญชีจากฐานข้อมูลของหม่าล่าสตรีทแล้ว สามารถส่งเข้า Kit และดักฟังเมื่อมีการบันทึก/ลบรายการใหม่ได้ทันที:

```js
// 1) ส่งข้อมูลจากระบบหลักเข้าทุกแท็บพร้อมกัน
window.MalaFinanceKit.setData({
  branches: [
    { id: 'main', name: 'สาขาหลักหม่าล่าสตรีท', shortName: 'สาขาหลัก' }
  ],
  equipment: [],   // รายการเมนู/สินค้า (สำหรับกราฟภาพรวม)
  orders: [],      // ออเดอร์หน้าร้าน/ออนไลน์
  accounting: [],  // รายการบัญชี { id, date:'YYYY-MM-DD', type:'income'|'expense', category, description, amount, method:'cash'|'transfer', branchId }
  photoBookings: []
});

// 2) ดักฟังเมื่อผู้ใช้เพิ่ม/ลบรายการ หรือบันทึกเงินสดในแท็บใดก็ตาม
window.MalaFinanceKit.onChange(function (db, meta) {
  console.log('ข้อมูลเปลี่ยนแปลง:', meta.reason, db.accounting);
  // ส่ง db.accounting ไปบันทึกยัง Backend/API ของหม่าล่าสตรีท
});

// 3) สั่งสลับแท็บหรือรีเซ็ตข้อมูลตัวอย่าง
window.MalaFinanceKit.setTab('overview'); // 'tx' | 'daily' | 'overview' | 'accounting'
window.MalaFinanceKit.resetDemoData();
```
