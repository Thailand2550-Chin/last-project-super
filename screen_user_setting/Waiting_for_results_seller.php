<?php
// partial: รอผลสมัครผู้ขาย (ดีไซน์แรก แต่แก้ชนขอบ + จัดกลาง)
?>
<div class="seller-waiting">
  <style>
    /* === SCOPED ONLY TO THIS PARTIAL === */
    .seller-waiting { 
      /* กำหนดความกว้างและจัดกลาง เพื่อไม่ให้ชนขอบ X */
      width: min(100%, 760px);
      margin: 0 auto;                /* จัดบล็อกให้อยู่กลาง .Information-screen */
      padding: 0 16px 24px;          /* เพิ่ม gutter ซ้าย-ขวา */
    }

    .seller-waiting * { box-sizing: border-box; }

    .seller-waiting .head  { margin: 0 0 6px; color:#1f2937; font-size:1.15rem; font-weight:700; }
    .seller-waiting .sub   { color:#6b7280; margin: 0 0 14px; }
    .seller-waiting .divider { border:0; border-top:2px solid #e5e7eb; margin:8px 0 18px; }

    .seller-waiting .wrap {
      background:#fff; border:1px solid #e6e6e6; border-radius:14px;
      padding: clamp(12px, 2vw, 18px);             /* padding ปรับตามจอ กันชนขอบ */
      box-shadow:0 6px 18px rgba(0,0,0,.04);
    }

    .seller-waiting .status-row { display:flex; align-items:center; gap:10px; margin-bottom:12px; flex-wrap:wrap; }
    .seller-waiting .badge {
      display:inline-block; padding:6px 10px; border-radius:999px; font-size:.95rem; font-weight:600;
      border:1px solid #ffd1e7; background:#ffe7f3; color:#7a1c48;
    }
    .seller-waiting .hint { color:#6b7280; font-size:.95rem; }

    /* steps */
    .seller-waiting .steps {
      display:grid; grid-template-columns: repeat(3, 1fr);
      gap:10px; margin:14px 0 8px;
    }
    .seller-waiting .step {
      border:1px solid #e5e7eb; border-radius:12px; padding:12px; background:#fafafa;
      text-align:left;
    }
    .seller-waiting .step .k {
      width:28px; height:28px; border-radius:50%; display:flex; align-items:center; justify-content:center;
      font-weight:700; border:2px solid #e5e7eb; color:#6b7280; background:#fff; margin-bottom:6px;
    }
    .seller-waiting .step .t { font-weight:700; color:#111827; margin-bottom:2px; }
    .seller-waiting .step .d { color:#6b7280; font-size:.92rem; line-height:1.45; }

    .seller-waiting .step.active { background:#fff; border-color:#fa2c99; }
    .seller-waiting .step.active .k { border-color:#fa2c99; color:#fff; background:#fa2c99; }
    .seller-waiting .step.done { background:#f6fef9; border-color:#c9f0da; }
    .seller-waiting .step.done .k { border-color:#16a34a; background:#16a34a; color:#fff; }

    /* list */
    .seller-waiting .list { margin:10px 0 6px 18px; color:#374151; }
    .seller-waiting .list li { margin:6px 0; color:#6b7280; }

    /* actions */
    .seller-waiting .actions { display:flex; gap:10px; margin-top:14px; flex-wrap:wrap; }
    .seller-waiting .btn {
      appearance:none; border:1px solid #e6e6e6; background:#fff; color:#111827;
      padding:10px 14px; border-radius:10px; cursor:pointer; font-weight:600;
    }
    .seller-waiting .btn.primary { border-color:#fa2c99; background:#fa2c99; color:#fff; }
    .seller-waiting .btn:active { transform: translateY(1px); }

    .seller-waiting .head  {
    margin: 0 0 6px;
    color:#1f2937;
    font-size:1.15rem;
    font-weight:700;
    text-align:center;     /* ✅ จัดกึ่งกลาง */
   }
   .seller-waiting .sub   {
    color:#6b7280;
    margin: 0 0 14px;
    text-align:center;     /* ✅ จัดกึ่งกลาง */
    }
    /* mobile: ปรับ steps เป็นคอลัมน์ กันอัดแน่น */
    @media (max-width: 680px) {
      .seller-waiting .steps { grid-template-columns: 1fr; }
    }
  </style>

  <h4 class="head">สมัครเป็นผู้ขาย</h4>
  <p class="sub">คำขอของคุณถูกส่งแล้ว โปรดรอแอดมินตรวจสอบ</p>
  <hr class="divider">

  <div class="wrap">
    <div class="status-row">
      <span class="badge">สถานะ: รอการอนุมัติ</span>
      <span class="hint">ปกติใช้เวลาไม่นาน เมื่ออนุมัติแล้วจะเข้าหน้าขายสินค้าอัตโนมัติ</span>
    </div>

    <div class="steps">
      <div class="step done">
        <div class="k">1</div>
        <div class="t">ส่งคำขอ</div>
        <div class="d">ข้อมูลสมัครผู้ขายถูกบันทึกเรียบร้อย</div>
      </div>
      <div class="step active">
        <div class="k">2</div>
        <div class="t">ตรวจสอบ</div>
        <div class="d">แอดมินกำลังตรวจสอบข้อมูลและเอกสารของคุณ</div>
      </div>
      <div class="step">
        <div class="k">3</div>
        <div class="t">พร้อมขาย</div>
        <div class="d">เมื่ออนุมัติแล้ว คุณจะเข้าหน้าจัดการร้านได้ทันที</div>
      </div>
    </div>

    <ul class="list">
      <li>ระหว่างรอ คุณยังสามารถแก้ไขข้อมูลส่วนตัว/ที่อยู่ ได้ตามปกติ</li>
      <li>หากถูกปฏิเสธ จะมีเหตุผลแจ้งและสามารถสมัครใหม่ได้</li>
      <li>เมื่ออนุมัติ เมนู “การขายของ” จะพาคุณไปยังหน้าเริ่มขายอัตโนมัติ</li>
    </ul>
  </div>
</div>