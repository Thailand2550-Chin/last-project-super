// /screen_admin/js/seller_applications.js
window.SellerApplications = (() => {
  const $  = (sel, root=document) => root.querySelector(sel);
  const $$ = (sel, root=document) => Array.from(root.querySelectorAll(sel));

  function bind(root){
    // ใส่ event ของปุ่มในตาราง, modal, approve/reject, ดูเพิ่มเติม ฯลฯ
    // ตัวอย่างสั้นๆ:
    root.addEventListener('click', (e) => {
      const v = e.target.closest('.sa-btn.view');
      if (v) {
        const tr = v.closest('tr');
        const json = tr?.querySelector('.sa-json')?.textContent || '{}';
        const data = JSON.parse(json);
        openModal(data);   // ฟังก์ชัน modal ของหน้านี้
      }
      const a = e.target.closest('.sa-btn.approve');
      if (a) { /* fetch approve... */ }
      const rj = e.target.closest('.sa-btn.reject');
      if (rj) { /* fetch reject...  */ }
    });
  }

  function openModal(data){
    // แสดง modal + ข้อมูลเต็ม (เลขบัญชี/เลข ปชช. โชว์เต็มตามที่คุณต้องการ)
  }

  return {
    init(root){
      // root คือ .screen-container (หรือจะใช้ root.querySelector(...) เฉพาะพื้นที่ที่ตารางอยู่)
      bind(root);
    }
  };
})();
// /shop/screen_admin/seller_applications.js

window.SellerApplications = (() => {
  const $  = (sel, root=document) => root.querySelector(sel);

  function readRowDataFrom(btn){
    const tr = btn.closest('tr');
    const holder = tr && tr.querySelector('.sa-json');
    if (!holder) return {};
    try { return JSON.parse(holder.textContent || '{}'); }
    catch(e){ console.warn('bad JSON', e); return {}; }
  }

  function renderDetailsHTML(d){
    const cats = Array.isArray(d.categories) ? d.categories.join(', ') : (d.categories || '-');
    return `
      <div class="sa-detail">
        <div><b>สถานะ:</b> ${d.status || '-'}</div>
        <div><b>ชื่อ-นามสกุล:</b> ${d.first_name || ''} ${d.last_name || ''}</div>
        <div><b>ชื่อผู้ใช้:</b> ${d.username || '-'}</div>
        <div><b>รหัสผู้ใช้:</b> ${d.user_id || '-'}</div>
        <div><b>ประเภทบัญชี:</b> ${d.account_type || '-'}</div>
        <div><b>อีเมล:</b> ${d.email || '-'}</div>
        <div><b>เบอร์โทร:</b> ${d.phone || '-'}</div>
        <div><b>รู้จักเราได้อย่างไร:</b> ${d.referral_source || '-'}</div>
        <div><b>หมวดสินค้าที่สนใจ:</b> ${cats}</div>
        <hr>
        <div><b>ธนาคาร:</b> ${d.bank_name || '-'}</div>
        <div><b>ประเภทบัญชี:</b> ${d.bank_account_type || '-'}</div>
        <div><b>ชื่อบัญชี:</b> ${d.bank_account_name || '-'}</div>
        <div><b>เลขบัญชี:</b> ${d.bank_account_number || '-'}</div>
        <hr>
        <div><b>เลขบัตรประชาชน:</b> ${d.national_id || '-'}</div>
        <div><b>ยอมรับข้อตกลง 1:</b> ${+d.agreement_1 ? 'ใช่' : 'ไม่'}</div>
        <div><b>ยอมรับข้อตกลง 2:</b> ${+d.agreement_2 ? 'ใช่' : 'ไม่'}</div>
        <hr>
        <div><b>หมายเหตุแอดมิน:</b> ${d.admin_remark || '-'}</div>
        <div><b>ผู้อนุมัติ:</b> ${d.approved_by || '-'}</div>
        <div><b>เวลาอนุมัติ:</b> ${d.approved_at || '-'}</div>
        <div><b>สมัครเมื่อ:</b> ${d.created_at || '-'}</div>
      </div>
    `;
  }

  function openModal(html){
    const modal = document.getElementById('saModal');
    const body  = document.getElementById('saModalBody');
    if (!modal || !body) return;
    body.innerHTML = html;
    modal.classList.add('open');
    modal.setAttribute('aria-hidden','false');
    document.documentElement.style.overflow = 'hidden';
    document.body.style.overflow = 'hidden';
  }

  function closeModal(){
    const modal = document.getElementById('saModal');
    if (!modal) return;
    modal.classList.remove('open');
    modal.setAttribute('aria-hidden','true');
    document.documentElement.style.overflow = '';
    document.body.style.overflow = '';
  }

  // ✅ ให้ปุ่มที่มี onclick เดิมเรียกใช้ได้
  window.saShowDetails = function(btn){
    const data = readRowDataFrom(btn);
    openModal(renderDetailsHTML(data));
  };

  // ผูกปุ่มปิด/แบ็กดรอป (เผื่อไม่มี inline)
  function bindModalClose(root=document){
    root.addEventListener('click', (e) => {
      if (e.target.closest('.sa-close') || e.target.classList.contains('sa-backdrop')) {
        closeModal();
      }
    });
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') closeModal();
    });
  }

  return {
    init(root){
      bindModalClose(root || document);
      // ถ้าจะเลิกใช้ inline ในอนาคต สามารถทำ event delegation ตรงนี้แทน:
      // root.addEventListener('click', e => {
      //   const btn = e.target.closest('.sa-btn.view');
      //   if (btn) window.saShowDetails(btn);
      // });
    }
  };
})();
// ===== Glue for inline onclicks from seller_applications.php =====

// ให้ inline 'onclick="saCloseModal()"' ใช้ได้
window.saCloseModal = function() {
  // ใช้ฟังก์ชัน closeModal ภายในไฟล์นี้
  const modal = document.getElementById('saModal');
  if (!modal) return;
  modal.classList.remove('open');
  modal.setAttribute('aria-hidden','true');
  document.documentElement.style.overflow = '';
  document.body.style.overflow = '';
};

// ให้ inline 'onclick="approveSeller(id)"' ใช้ได้
window.approveSeller = function (id) {
  if (!id) return alert('seller_id ไม่ถูกต้อง');
  if (!confirm('ยืนยันการอนุมัติใบสมัครนี้?')) return;

  const fd = new FormData();
  fd.append('action','approve');
  fd.append('seller_id', String(id));

  fetch('screen_admin/seller_applications.php', {
    method:'POST',
    body: fd,
    credentials:'same-origin'
  })
  .then(r => r.json())
  .then(d => {
    if (d.status === 'success') {
      // จะ reload ทั้งหน้า admin.php ก็ได้ แต่รีเฟรชเฉพาะหน้าปัจจุบันพอ
      location.reload();
    } else {
      alert(d.message || 'เกิดข้อผิดพลาด');
    }
  })
  .catch(err => {
    console.error(err);
    alert('เชื่อมต่อล้มเหลว');
  });
};

// ให้ inline 'onclick="rejectSeller(id)"' ใช้ได้
window.rejectSeller = function (id) {
  if (!id) return alert('seller_id ไม่ถูกต้อง');

  const remark = prompt('กรุณากรอกเหตุผล (ถ้ามี):', '');
  const fd = new FormData();
  fd.append('action','reject');
  fd.append('seller_id', String(id));
  if (remark !== null) fd.append('admin_remark', remark);

  fetch('screen_admin/seller_applications.php', {
    method:'POST',
    body: fd,
    credentials:'same-origin'
  })
  .then(r => r.json())
  .then(d => {
    if (d.status === 'success') {
      location.reload();
    } else {
      alert(d.message || 'เกิดข้อผิดพลาด');
    }
  })
  .catch(err => {
    console.error(err);
    alert('เชื่อมต่อล้มเหลว');
  });
};