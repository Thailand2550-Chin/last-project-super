// /shop/sales_management.js
// /shop/Sales_management_page.js
(function () {
  "use strict";

  // ---------- Utils ----------
  const $  = (sel, root=document) => root.querySelector(sel);
  const $$ = (sel, root=document) => Array.from(root.querySelectorAll(sel));

  // Map: partial -> { src: per-page js, ns: global object with init(root) }
  const PAGE_SCRIPTS = {
    'screen_Sales_management_page/Dashboard.php': { src: '/shop/screen_Sales_management_page/dashboard.js', ns: 'SalesDashboard' },
    'screen_Sales_management_page/Orders.php':    { src: '/shop/screen_Sales_management_page/orders.js',     ns: 'SalesOrders' },
    'screen_Sales_management_page/Products.php' : { src: '/shop/screen_Sales_management_page/products.js',  ns: 'SalesProducts' },
    'screen_Sales_management_page/Messages.php' : { src: '/shop/screen_Sales_management_page/messages.js',  ns: 'SalesMessages' },
    'screen_Sales_management_page/Payouts.php': { src: '/shop/screen_Sales_management_page/payouts.js', ns: 'SalesPayouts' },
    'screen_Sales_management_page/Promotions.php':{ src: '/shop/screen_Sales_management_page/promotions.js',ns: 'SalesPromotions' },
    'screen_Sales_management_page/Settings.php' : { src: '/shop/screen_Sales_management_page/settings.js',  ns: 'SalesSettings' },
  };

  const _loadedScripts = new Set();

  function ensurePageScript(target) {
    const key = (target || '').split('?')[0];
    const map = PAGE_SCRIPTS[key];
    if (!map) return Promise.resolve();
    if (_loadedScripts.has(map.src)) return Promise.resolve();

    return new Promise((resolve) => {
      const s = document.createElement('script');
      s.src = map.src + '?v=' + Date.now(); // dev cache-bust
      s.defer = true;
      s.onload = function () { _loadedScripts.add(map.src); resolve(); };
      // soft-fail: ถ้าโหลดไม่ได้ก็ไม่ทุบหน้า
      s.onerror = function () { console.warn('โหลดสคริปต์ไม่สำเร็จ (ข้าม):', map.src); resolve(); };
      document.body.appendChild(s);
    });
  }

  // ---------- App ----------
  const SalesApp = {
    container: null,

    init() {
      this.container = $('.sm-screen-container');
      this.wireMenu($('.sm-main-menu'));
      this.initDrawer();

      // โหลดหน้าแรก: ปุ่มที่ active หรือปุ่มแรก
      const first = $('.sm-btn.active') || $('.sm-main-menu .sm-btn');
      if (first) this.loadPage(first.getAttribute('data-target'));
    },

    wireMenu(root) {
      if (!root) return;
      const buttons = $$('.sm-btn', root);
      buttons.forEach((btn) => {
        btn.addEventListener('click', () => {
          $$('.sm-btn', root).forEach((b) => b.classList.remove('active'));
          btn.classList.add('active');
          const target = btn.getAttribute('data-target');
          this.loadPage(target);

          // ปิด drawer ถ้าคลิกจากใน drawer
          const inDrawer = (root && (root.id === 'smDrawerPanel' || (root.closest && root.closest('#smDrawer'))));
          if (inDrawer) this.closeDrawer();
        });
      });
    },

    initDrawer() {
      const toggleBtn = $('.sm-menu-toggle');
      const drawer    = $('#smDrawer');
      const overlay   = drawer ? $('.sm-drawer-overlay', drawer) : null;
      const panelBody = drawer ? $('.sm-drawer-body', drawer)    : null;
      const panel     = drawer ? $('.sm-drawer-panel', drawer)   : null;

      if (panel) panel.id = 'smDrawerPanel';

      // clone เมนูจาก sidebar เข้า drawer (ครั้งเดียว)
      const srcMenu = $('.sm-main-menu');
      if (srcMenu && panelBody && !panelBody.dataset.cloned) {
        const frag = document.createDocumentFragment();
        $$('.sm-btn', srcMenu).forEach((b) => {
          const clone = b.cloneNode(true);
          clone.classList.remove('active');
          frag.appendChild(clone);
        });
        panelBody.innerHTML = '';
        panelBody.appendChild(frag);
        panelBody.dataset.cloned = '1';
        this.wireMenu(panelBody);
      }

      // เปิด drawer
      if (toggleBtn) {
        toggleBtn.addEventListener('click', () => {
          document.body.classList.add('sm-drawer-open');
          toggleBtn.setAttribute('aria-expanded', 'true');
          if (drawer) drawer.setAttribute('aria-hidden', 'false');
          document.documentElement.style.overflow = 'hidden';
          document.body.style.overflow = 'hidden';
        });
      }

      // ปิดเมื่อคลิก overlay
      if (overlay) {
        overlay.addEventListener('click', () => this.closeDrawer());
      }

      // ปิดด้วย ESC
      document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && document.body.classList.contains('sm-drawer-open')) {
          this.closeDrawer();
        }
      });

      // ปิดเมื่อคลิกองค์ประกอบที่มี data-sm-close
      document.addEventListener('click', (e) => {
        const closeBtn = e.target && e.target.closest ? e.target.closest('[data-sm-close]') : null;
        if (closeBtn) this.closeDrawer();
      });
    },

    openDrawer() {
      const toggleBtn = $('.sm-menu-toggle');
      const drawer    = $('#smDrawer');
      document.body.classList.add('sm-drawer-open');
      if (toggleBtn) toggleBtn.setAttribute('aria-expanded', 'true');
      if (drawer) drawer.setAttribute('aria-hidden', 'false');
      document.documentElement.style.overflow = 'hidden';
      document.body.style.overflow = 'hidden';
    },

    closeDrawer() {
      const toggleBtn = $('.sm-menu-toggle');
      const drawer    = $('#smDrawer');
      document.body.classList.remove('sm-drawer-open');
      if (toggleBtn) toggleBtn.setAttribute('aria-expanded', 'false');
      if (drawer) drawer.setAttribute('aria-hidden', 'true');
      document.documentElement.style.overflow = '';
      document.body.style.overflow = '';
    },

    loadPage(target) {
      if (!target) {
        this.container.innerHTML = `<p class="sm-err">ไม่พบปลายทางของปุ่ม (data-target ว่าง)</p>`;
        return;
      }
      // spinner
      this.container.innerHTML = `
        <div class="sm-loading">
          <div class="dot"></div><span>กำลังโหลด...</span>
        </div>
      `;

      fetch(target, { credentials: 'same-origin' })
        .then((r) => {
          if (!r.ok) throw new Error('HTTP ' + r.status);
          return r.text();
        })
        .then((html) => {
          this.container.innerHTML = html;
          return ensurePageScript(target).then(() => {
            const key = target.split('?')[0];
            const map = PAGE_SCRIPTS[key];
            if (map && window[map.ns] && typeof window[map.ns].init === 'function') {
              window[map.ns].init(this.container);
            }
          });
        })
        .catch((err) => {
          this.container.innerHTML = `<p class="sm-err">โหลดหน้าไม่สำเร็จ: ${err.message || err}</p>`;
        });
    },
  };

  // Boot: รีเซ็ต drawer แล้วบูตแอป
  document.addEventListener('DOMContentLoaded', function () {
    const drawer = document.getElementById('smDrawer');
    if (drawer) drawer.setAttribute('aria-hidden', 'true');
    document.body.classList.remove('sm-drawer-open');
    document.documentElement.style.overflow = '';
    document.body.style.overflow = '';

    SalesApp.init();
  });
  
  // --------- Stub modules (เผื่อไฟล์ js รายหน้ายังไม่พร้อม) ---------
  window.SalesDashboard = window.SalesDashboard || { init: function(){ console.log('[SalesDashboard] ready'); } };
  window.SalesProducts  = window.SalesProducts  || { init: function(){ console.log('[SalesProducts] ready'); } };
  window.SalesMessages  = window.SalesMessages  || { init: function(){ console.log('[SalesMessages] ready'); } };
  window.SalesPayouts   = window.SalesPayouts   || { init: function(){ console.log('[SalesPayouts] ready'); } };
  window.SalesOrders    = window.SalesOrders    || { init: function(){ console.log('[SalesOrders] ready'); } }; //
  window.SalesPromotions= window.SalesPromotions|| { init: function(){ console.log('[SalesPromotions] ready'); } };
  window.SalesSettings  = window.SalesSettings  || { init: function(){ console.log('[SalesSettings] ready'); } };
})();