(function () {
  "use strict";

  // ---------- Utils ----------
  const $  = (sel, root = document) => root.querySelector(sel);
  const $$ = (sel, root = document) => Array.from(root.querySelectorAll(sel));

  // map: target (data-target) -> { src: ไฟล์ js, ns: ชื่อออบเจ็กต์ global ที่มีเมธอด init(root) }
  const PAGE_SCRIPTS = {
    // ตัวอย่าง: หน้าดูคำขอสมัครผู้ขาย
    'screen_admin/seller_applications.php': {
      src: '/shop/screen_admin/seller_applications.js',
      ns : 'SellerApplications'
    },
  };

  const _loadedScripts = new Set();

  function ensurePageScript(target) {
    const key = (target || '').split('?')[0]; // กัน query string
    const map = PAGE_SCRIPTS[key];
    if (!map) return Promise.resolve();        // หน้านี้ไม่ต้องใช้ JS เพิ่ม
    if (_loadedScripts.has(map.src)) return Promise.resolve();

    return new Promise((resolve, reject) => {
      const s = document.createElement('script');
      // DEV: ป้องกัน cache; โปรดักชันควรเปลี่ยนเป็นเวอร์ชันคงที่หรือ filemtime
      s.src = map.src + '?v=' + Date.now();
      s.defer = true;
      s.onload = () => { _loadedScripts.add(map.src); resolve(); };
      s.onerror = () => reject(new Error('โหลดสคริปต์ไม่สำเร็จ: ' + map.src));
      document.body.appendChild(s);
    });
  }

  // ---------- App ----------
  const AdminApp = {
    container: null,

    init() {
      this.container = $('.screen-container');
      if (!this.container) return;

      // เมนู sidebar
      this.wireMenu($('.main-meun'));

      // Drawer (เมนูมือถือ/จอแคบ)
      this.initDrawer();

      // โหลดหน้าแรก (ปุ่มที่ active) หรือปุ่มแรก
      const first = $('.but-meun.active') || $('.main-meun .but-meun');
      if (first) this.loadPage(first.getAttribute('data-target'));
    },

    wireMenu(root) {
      if (!root) return;

      const buttons = $$('.but-meun', root);
      buttons.forEach(btn => {
        btn.addEventListener('click', () => {
          // จัด active เฉพาะ scope ปัจจุบัน
          $$('.but-meun', root).forEach(b => b.classList.remove('active'));
          btn.classList.add('active');

          const target = btn.getAttribute('data-target');
          this.loadPage(target);

          // ถ้าคลิกจาก drawer ให้ปิด drawer หลังคลิก
          if (root.id === 'adminDrawerPanel' || root.closest?.('#adminDrawer')) {
            this.closeDrawer();
          }
        });
      });
    },

    initDrawer() {
      const toggleBtn  = $('.admin-menu-toggle');
      const drawer     = $('#adminDrawer');
      const overlay    = $('.admin-drawer-overlay', drawer);
      const closeBtns  = $$('[data-admin-close]', drawer);
      const panelBody  = $('.admin-drawer-body', drawer);
      const panel      = $('.admin-drawer-panel', drawer);

      if (panel) panel.id = 'adminDrawerPanel';

      // clone ปุ่มเมนูจาก sidebar มาใส่ drawer
      const srcMenu = $('.main-meun');
      if (srcMenu && panelBody) {
        const frag = document.createDocumentFragment();
        $$('.but-meun, .but-signout', srcMenu).forEach(b => {
          const clone = b.cloneNode(true);
          clone.classList.remove('active'); // ไม่แชร์ active กับ sidebar
          frag.appendChild(clone);
        });
        panelBody.innerHTML = '';
        panelBody.appendChild(frag);

        // ผูก event ให้เมนูใน drawer
        this.wireMenu(panelBody);
      }

      // เปิด/ปิด drawer
      toggleBtn?.addEventListener('click', () => this.openDrawer());
      overlay?.addEventListener('click', () => this.closeDrawer());
      closeBtns.forEach(btn => btn.addEventListener('click', () => this.closeDrawer()));

      // ปิดด้วย ESC
      document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && document.body.classList.contains('admin-drawer-open')) {
          this.closeDrawer();
        }
      });
    },

    openDrawer() {
      document.body.classList.add('admin-drawer-open');
      $('.admin-menu-toggle')?.setAttribute('aria-expanded', 'true');
      $('#adminDrawer')?.setAttribute('aria-hidden', 'false');
      // กัน scroll พื้นหลัง
      document.documentElement.style.overflow = 'hidden';
      document.body.style.overflow = 'hidden';
    },

    closeDrawer() {
      document.body.classList.remove('admin-drawer-open');
      $('.admin-menu-toggle')?.setAttribute('aria-expanded', 'false');
      $('#adminDrawer')?.setAttribute('aria-hidden', 'true');
      document.documentElement.style.overflow = '';
      document.body.style.overflow = '';
    },

    loadPage(target) {
      if (!target) {
        this.container.innerHTML = `<p style="color:#b91c1c;">ไม่พบปลายทางของปุ่ม (data-target ว่าง)</p>`;
        return;
      }

      // spinner เล็ก ๆ ระหว่างโหลด
      this.container.innerHTML = `
        <div style="padding:16px;color:#666;font-family:system-ui">
          <div style="display:flex;align-items:center;gap:10px;">
            <div style="width:16px;height:16px;border-radius:50%;border:3px solid #eee;border-top-color:#1E90FF;animation:spin .8s linear infinite"></div>
            <span>กำลังโหลด...</span>
          </div>
          <style>@keyframes spin{to{transform:rotate(360deg)}}</style>
        </div>
      `;

      fetch(target, { credentials: 'same-origin' })
        .then(resp => {
          if (!resp.ok) throw new Error(`HTTP ${resp.status}`);
          return resp.text();
        })
        .then(html => {
          this.container.innerHTML = html;

          // lazy-load JS เฉพาะหน้ารอง แล้วเรียก init()
          return ensurePageScript(target).then(() => {
            const key = target.split('?')[0];
            const map = PAGE_SCRIPTS[key];
            if (map && window[map.ns] && typeof window[map.ns].init === 'function') {
              window[map.ns].init(this.container);
            }
          });
        })
        .catch(err => {
          this.container.innerHTML = `<p style="color:#b91c1c;">เกิดข้อผิดพลาดในการโหลดหน้า: ${err.message || err}</p>`;
        });
    },
  };
  //  ฟังก์ชันค้นหาสินค้าในตะกร้า
    // =======================================================
    const searchInput = document.getElementById('cart-search-input');
    
    if (searchInput) {
        searchInput.addEventListener('keyup', () => {
            const searchTerm = searchInput.value.toLowerCase().trim();
            const allItems = document.querySelectorAll('.cart-item');

            allItems.forEach(item => {
                const productNameElement = item.querySelector('.product-name');
                if (productNameElement) {
                    const productName = productNameElement.textContent.toLowerCase();
                    
                    // ถ้าชื่อสินค้ามีคำที่ค้นหาอยู่ ให้แสดงผล
                    if (productName.includes(searchTerm)) {
                        item.style.display = 'grid'; // 'grid' คือค่า display เดิม
                    } else {
                        // ถ้าไม่เจอ ให้ซ่อน
                        item.style.display = 'none';
                    }
                }
            });
        });
    }
  document.addEventListener('DOMContentLoaded', () => AdminApp.init());
})();