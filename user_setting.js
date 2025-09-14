(() => {
  // ====== ตัวช่วยพื้นฐาน ======
  const $  = (sel, root = document) => root.querySelector(sel);
  const $$ = (sel, root = document) => Array.from(root.querySelectorAll(sel));

  async function fetchHTML(url) {
    const res = await fetch(url, { credentials: 'same-origin' });
    if (!res.ok) throw new Error(`HTTP ${res.status} @ ${url}`);
    return res.text();
  }

  async function postFormJSON(url, formData) {
    const res = await fetch(url, { method: 'POST', body: formData, credentials: 'same-origin' });
    const raw = await res.text();
    let data;
    try { data = JSON.parse(raw); }
    catch (e) { throw new Error(`ไม่ใช่ JSON: ${raw}`); }
    if (!res.ok) throw new Error(data.message || `HTTP ${res.status}`);
    return data;
  }

  // ====== คำนวณหน้าที่ต้องแสดงสำหรับ "การขายของ" ======
  function resolveSellerPage() {
    const status = (window.__SELLER_STATUS__ || "").toLowerCase();
    const utype  = (window.__USER_TYPE__ || "").toLowerCase();

    if (status === 'approved' || utype === 'seller') return 'screen_user_setting/User_sales_page.php';
    if (status === 'pending')                           return 'screen_user_setting/Waiting_for_results_seller.php';
    return 'screen_user_setting/Apply_for_seller.php';  // ยังไม่เคย/ถูกปฏิเสธ
  }

  // ====== Binder: อัปโหลดรูปโปรไฟล์ (ทำงานเฉพาะในหน้า profile.php) ======
  function bindProfileUpload(container) {
    const btnEdit   = container.querySelector('.btn-edit-photo');
    const fileInput = container.querySelector('#fileInput');
    const imgEl     = container.querySelector('.profile-img');
    if (!btnEdit || !fileInput) return;

    btnEdit.addEventListener('click', () => fileInput.click());

    fileInput.addEventListener('change', async () => {
      const file = fileInput.files?.[0];
      if (!file) return;

      const fd = new FormData();
      fd.append('profile_img', file);

      try {
        const data = await postFormJSON('user_setting.php', fd);
        if (data.status === 'success') {
          // รีเฟรชเพื่อให้ sidebar/รูปบนหัวด้านซ้ายอัปเดตด้วย
          if (window.Swal) {
            Swal.fire('สำเร็จ!', 'อัปโหลดรูปเรียบร้อย', 'success').then(() => location.reload());
          } else {
            location.reload();
          }
        } else {
          throw new Error(data.message || 'อัปโหลดไม่สำเร็จ');
        }
      } catch (err) {
        console.error(err);
        if (window.Swal) Swal.fire('ผิดพลาด!', String(err.message || err), 'error');
        else alert('ผิดพลาด: ' + String(err.message || err));
      }
    });
  }

  // ====== Binder: ฟอร์มสมัครผู้ขาย (Apply_for_seller.php) ======
  function bindSellerApply(container) {
    const form = container.querySelector('#seller-apply-form');
    if (!form) return;

    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      const fd = new FormData(form);
      // ปักธงให้ backend รู้ว่าเป็น action สมัครผู้ขาย
      fd.set('seller_apply', '1');
      // ป้องกันการเผลอส่ง user_id จากฟอร์ม
      ['user_id','userid','id','uid'].forEach(k => fd.delete(k));

      try {
        const data = await postFormJSON('user_setting.php', fd);
        if (data.status !== 'success') throw new Error(data.message || 'บันทึกไม่สำเร็จ');

        // อัปเดต state ฝั่งหน้า
        window.__SELLER_STATUS__ = 'pending';
        window.__USER_TYPE__     = (window.__USER_TYPE__ || 'buyer');

        if (window.Swal) {
          await Swal.fire('ส่งคำขอแล้ว!', 'โปรดรอแอดมินตรวจสอบและยืนยัน', 'success');
        }

        // โหลดหน้ารอผล
        const html = await fetchHTML('screen_user_setting/Waiting_for_results_seller.php');
        container.innerHTML = html; // หน้านี้ไม่ต้อง bind อะไรเพิ่ม
      } catch (err) {
        console.error(err);
        if (window.Swal) Swal.fire('ผิดพลาด!', String(err.message || err), 'error');
        else alert('ผิดพลาด: ' + String(err.message || err));
      }
    });
  }

  // ====== โหลดหน้าเข้า #info-screen + bind ตามหน้า ======
  async function loadPage(page) {
    const infoScreen = $('#info-screen');
    if (!infoScreen) return;

    try {
      const html = await fetchHTML(page);
      infoScreen.innerHTML = html;

      // bind ตามชนิดหน้า
      if (page.includes('profile.php'))            bindProfileUpload(infoScreen);
      if (page.includes('Apply_for_seller.php'))   bindSellerApply(infoScreen);
      // Waiting_for_results_seller / seller_screen ไม่ต้อง bind เพิ่ม
    } catch (err) {
      console.error('โหลดหน้าไม่สำเร็จ:', page, err);
      infoScreen.innerHTML = `<p style="color:red;">โหลดหน้าไม่สำเร็จ: ${String(err.message || err)}</p>`;
    }
  }

  // ====== Drawer (เมนูมือถือ ≤1400px) ======
  function setupDrawer() {
    const body   = document.body;
    const drawer = $('#drawer');
    const toggle = $('.menu-toggle');
    const overlay = drawer?.querySelector('.drawer-overlay');
    const closers = $$('.drawer-close, [data-drawer-close]', drawer);
    const drawerLinks = $$('.drawer-link[data-section]', drawer);

    const open = () => {
      body.classList.add('drawer-open');
      toggle?.setAttribute('aria-expanded','true');
      drawer?.setAttribute('aria-hidden','false');
    };
    const close = () => {
      body.classList.remove('drawer-open');
      toggle?.setAttribute('aria-expanded','false');
      drawer?.setAttribute('aria-hidden','true');
    };

    toggle?.addEventListener('click', () => body.classList.contains('drawer-open') ? close() : open());
    overlay?.addEventListener('click', close);
    closers.forEach(el => el.addEventListener('click', close));
    window.addEventListener('keydown', e => { if (e.key === 'Escape' && body.classList.contains('drawer-open')) close(); });

    // คลิกรายการใน Drawer → สั่งเมนูหลักทำงาน แล้วปิด Drawer
    drawerLinks.forEach(btn => {
      btn.addEventListener('click', () => {
        const sec = btn.getAttribute('data-section');
        const target = document.querySelector(`.menu-item[data-section="${sec}"]`);
        if (target) target.click();
        close();
      });
    });

    // ถ้าหน้าจอขยาย >1400px ระหว่างเปิดอยู่ ให้ปิด
    const mq = window.matchMedia('(min-width: 1401px)');
    mq.addEventListener?.('change', e => { if (e.matches) close(); });
  }

  // ====== เมนูด้านซ้าย (sidebar) → โหลดเพจย่อย ======
  function setupSidebarRouting() {
    const menuItems = $$('.menu-item');
    menuItems.forEach(item => {
      item.addEventListener('click', () => {
        const section = item.getAttribute('data-section');
        let page = 'screen_user_setting/profile.php';
        switch (section) {
          case '1': page = 'screen_user_setting/profile.php'; break;
          case '2': page = 'screen_user_setting/orders.php'; break;
          case '3': page = 'screen_user_setting/notifications.php'; break;
          case '4': page = 'screen_user_setting/coupons.php'; break;
          case '5': page = resolveSellerPage(); break;
        }
        loadPage(page);
      });
    });
  }

  // ====== เริ่มทำงานเมื่อ DOM พร้อม ======
  document.addEventListener('DOMContentLoaded', async () => {
    setupDrawer();
    setupSidebarRouting();

    // โหลดหน้าแรก (โปรไฟล์)
    await loadPage('screen_user_setting/profile.php');
  });
})();