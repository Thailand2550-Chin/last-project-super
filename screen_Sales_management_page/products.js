// /shop/screen_Sales_management_page/products.js
// เวอร์ชันผสม: รองรับ API เดิม (/shop/sales_api/products.php) + สคีมาใหม่ (seller_user_id)
// - ไม่ส่ง user_id จากฝั่งหน้าเว็บ (ให้ backend อ้าง SESSION → seller_user_id เอง)
// - รองรับฟิลด์จาก API ได้ทั้งแบบเดิม (price, variant_count, in_stock) และแบบใหม่ (price_min/max, variants_count, total_in_stock)
// - อัปโหลดรูปสูงสุด 5 รูป, ตัวเลือกสินค้า (variants) ส่งเป็น JSON เดียว

window.SalesProducts = {
  root:null, table:null, msgBox:null,
  imagesInput:null, imagesPreview:null, _files:[],
  variantAddBtn:null, variantTable:null, variantsHidden:null,

  _rowCache: new Map(),     // cache รายการเพื่อใช้แถวรายละเอียด
  editWrap:null, editForm:null,
  varTable:null, varAddBtn:null,

  init(root){
    this.root   = root;
    this.table  = root.querySelector('#products-table');
    this.msgBox = root.querySelector('#prod-msg');

    // รูปหลายรูป
    this.imagesInput   = root.querySelector('#product-images-input');
    this.imagesPreview = root.querySelector('#product-images-preview');
    if (this.imagesInput) this.imagesInput.addEventListener('change', ()=>this.onPickImages());

    // ตัวเลือก (โหมดสร้างสินค้าใหม่)
    this.variantAddBtn  = root.querySelector('#variant-add-row');
    this.variantTable   = root.querySelector('#variant-table tbody');
    this.variantsHidden = root.querySelector('#variants_json');
    if (this.variantAddBtn) this.variantAddBtn.addEventListener('click', ()=>this.addVariantRow());
    this.addVariantRow(true); // แถวแรก

    const form = root.querySelector('#product-add-form');
    if (form) form.addEventListener('submit', (e)=>this.onSubmit(e, form));

    // modal แก้ไข
    this.ensureEditModal();
    this.loadList();
  },

  // ---------- helpers ----------
  showMsg(t,isErr=true){
    if(!this.msgBox) return;
    this.msgBox.textContent=t||'';
    this.msgBox.style.display=t?'block':'none';
    this.msgBox.className=isErr?'sm-err':'sm-card';
  },
  esc(s){ return String(s==null?'':s).replace(/[&<>"']/g,m=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m])); },

  // ดึงข้อความตัวเลือกจากโครงสร้าง attributes_json ที่หลากหลาย
  getVariantText(v){
    try{
      if (v && typeof v.attributes_json === 'string') {
        const obj = JSON.parse(v.attributes_json);
        return obj['ตัวเลือก'] ?? obj['option'] ?? Object.values(obj||{})[0] ?? '';
      }
      if (v && typeof v.attributes_json === 'object' && v.attributes_json !== null) {
        const obj = v.attributes_json;
        return obj['ตัวเลือก'] ?? obj['option'] ?? Object.values(obj||{})[0] ?? '';
      }
      if (v && typeof v.attrs === 'object' && v.attrs !== null) {
        const obj = v.attrs;
        return obj['ตัวเลือก'] ?? obj['option'] ?? Object.values(obj||{})[0] ?? '';
      }
      return v?.attr || v?.value || '';
    }catch{ return ''; }
  },

  // ---------- images ----------
  onPickImages(){
    const files = Array.from(this.imagesInput.files||[]);
    const ok = ['image/jpeg','image/png','image/webp','image/gif'];
    for(const f of files){
      if(this._files.length>=5) break;
      if(f.size>10*1024*1024){ this.showMsg('มีรูปใหญ่เกิน 10MB ถูกข้าม'); continue; }
      if(f.type && !ok.includes(f.type)){ this.showMsg('ชนิดรูปไม่ถูกต้องบางไฟล์ ถูกข้าม'); continue; }
      this._files.push(f);
    }
    this.imagesInput.value=''; this.renderPreviews();
  },
  renderPreviews(){
    this.imagesPreview.innerHTML='';
    this._files.forEach((f,idx)=>{
      const url = URL.createObjectURL(f);
      const el = document.createElement('div');
      el.style.cssText='position:relative;width:72px;height:72px';
      el.innerHTML = `
        <img src="${url}" style="width:72px;height:72px;object-fit:cover;border-radius:10px;border:1px solid #e5e7eb"/>
        <button type="button" title="ลบ" style="position:absolute; top:-8px; right:-8px; background:#fff; border:1px solid #e5e7eb; border-radius:9999px; width:22px; height:22px; cursor:pointer; display:flex; align-items:center; justify-content:center; font-size:16px; font-weight:bold; color:#d9534f; padding:0 0 1px 0;">&times;</button>`;
      el.querySelector('button').addEventListener('click',()=>{ this._files.splice(idx,1); this.renderPreviews(); });
      this.imagesPreview.appendChild(el);
    });
  },

  // ---------- สร้างสินค้าใหม่: ตัวเลือก ----------
  addVariantRow(isFirst=false){
    const tr = document.createElement('tr');
    tr.innerHTML = `
      <td><input type="text" class="v-attr" placeholder="ตัวเลือก (เช่น แดง / M)" style="width:100%"></td>
      <td><input type="number" class="v-price" placeholder="ราคา" step="0.01" min="0" style="width:140px"></td>
      <td style="vertical-align:middle"><label style="display:inline-flex;gap:6px;align-items:center"><input type="checkbox" class="v-in" checked> พร้อมจำหน่าย</label></td>
      <td class="v-cell-del" style="vertical-align:middle"><button type="button" class="sm-btn v-del" style="padding:6px 10px;border-radius:10px">ลบ</button></td>`;
    this.variantTable.appendChild(tr);
    if (isFirst || this.variantTable.querySelectorAll('tr').length===1) {
      tr.querySelector('.v-cell-del').innerHTML = '<span style="color:#6b7280">—</span>';
    } else {
      tr.querySelector('.v-del').addEventListener('click',()=>tr.remove());
    }
  },
  buildVariantsJSON(){
    const rows = Array.from(this.variantTable.querySelectorAll('tr'));
    const out = [];
    rows.forEach(r=>{
      const attr  = r.querySelector('.v-attr')?.value?.trim();
      const price = r.querySelector('.v-price')?.value?.trim();
      const inSt  = r.querySelector('.v-in')?.checked ? 1 : 0;
      if (!attr) return;
      if (price==='' || isNaN(Number(price)) || Number(price)<0) return;
      const attrsObj = {'ตัวเลือก':attr};
      out.push({ attrs:attrsObj, attributes_json:attrsObj, price:Number(price), in_stock:inSt });
    });
    return JSON.stringify(out);
  },

  // ---------- list ----------
  async loadList(){
    try{
      this.table.innerHTML = `<tr><td colspan="9" style="color:#6b7280">กำลังโหลด...</td></tr>`;
      const res = await fetch('/shop/sales_api/products.php?action=list',{credentials:'same-origin'});
      if (!res.ok) throw new Error('HTTP '+res.status);
      const data = await res.json();

      // รองรับได้ทั้ง {ok:true,data:{items:[...]}} และ {success:true,products:[...]}
      const ok = (data.ok === true) || (data.success === true);
      if (!ok) throw new Error(data.message||'โหลดรายการไม่สำเร็จ');

      const rows = (data.data && Array.isArray(data.data.items)) ? data.data.items
                 : (Array.isArray(data.products) ? data.products : []);

      if (!rows.length){
        this.table.innerHTML=`<tr><td colspan="9" style="color:#6b7280">ยังไม่มีสินค้า</td></tr>`;
        return;
      }

      this._rowCache.clear();
      this.table.innerHTML = rows.map(r=>{
        this._rowCache.set(Number(r.product_id), r);

        const img = r.main_image_url
          ? `<img src="${this.esc(r.main_image_url)}" style="width:48px;height:48px;object-fit:cover;border-radius:8px;border:1px solid #e5e7eb"/>`
          : '<div style="width:48px;height:48px;background:#f3f4f6;border:1px solid #e5e7eb;border-radius:8px"></div>';

        // ราคา: รองรับทั้ง price เดี่ยว และช่วง price_min/price_max
        const pmin = (r.price_min!=null) ? Number(r.price_min) : (r.min_price!=null ? Number(r.min_price) : (r.price!=null ? Number(r.price) : 0));
        const pmax = (r.price_max!=null) ? Number(r.price_max) : (r.max_price!=null ? Number(r.max_price) : (r.price!=null ? Number(r.price) : 0));
        const priceStr = (pmin===pmax) ? pmin.toFixed(2) : `${pmin.toFixed(2)} - ${pmax.toFixed(2)}`;

        // นับแบบ
        const variantCount = (r.variant_count!=null) ? Number(r.variant_count) :
                             (r.variants_count!=null ? Number(r.variants_count) : 0);

        // พร้อมจำหน่าย
        let stockDisp = 'สินค้าหมด';
        if (r.in_stock!=null) {
          stockDisp = (Number(r.in_stock)===1) ? 'พร้อมจำหน่าย' : 'สินค้าหมด';
        } else if (r.total_in_stock!=null) {
          stockDisp = (Number(r.total_in_stock)>0) ? 'พร้อมจำหน่าย' : 'สินค้าหมด';
        }

        return `<tr data-rowid="${r.product_id}">
          <td>${r.product_id}</td>
          <td>${img}</td>
          <td>${this.esc(r.name)}</td>
          <td>${this.esc(r.category||'-')}</td>
          <td>${priceStr}</td>
          <td>${variantCount ? (variantCount+' แบบ') : 'ชนิดเดี่ยว'}</td>
          <td>${stockDisp}</td>
          <td>${this.esc(r.updated_at||'')}</td>
          <td>
            <button type="button" class="sm-btn act-more" data-id="${r.product_id}" title="ดูข้อมูลเพิ่มเติม" style="padding:6px 10px;border-radius:10px;margin-right:6px"><i class="fa-solid fa-ellipsis"></i></button>
            <button type="button" class="sm-btn act-edit" data-id="${r.product_id}" title="แก้ไข" style="padding:6px 10px;border-radius:10px;margin-right:6px"><i class="fa-solid fa-pen-to-square"></i></button>
            <button type="button" class="sm-btn act-del"  data-id="${r.product_id}" title="ลบ" style="padding:6px 10px;border-radius:10px"><i class="fa-solid fa-trash"></i></button>
          </td>
        </tr>`;
      }).join('');

      // ปุ่มเพิ่มเติม (กาง/พับรายละเอียด)
      this.table.querySelectorAll('.act-more').forEach(b=>{
        b.addEventListener('click', ()=>this.toggleDetailsRow(Number(b.getAttribute('data-id'))));
      });

      // ลบสินค้า
      this.table.querySelectorAll('.act-del').forEach(b=>{
        b.addEventListener('click', async ()=>{
          const id = b.getAttribute('data-id');
          if (!confirm('ยืนยันลบสินค้านี้? (ข้อมูลและรูปภาพจะถูกลบถาวร)')) return;
          try{
            const fd = new FormData(); fd.append('action','delete'); fd.append('product_id', id);
            const res = await fetch('/shop/sales_api/products.php',{method:'POST',credentials:'same-origin',body:fd});
            const data = await res.json();
            if (!data.ok) throw new Error(data.message||'ลบไม่สำเร็จ');

            const main = this.table.querySelector(`tr[data-rowid="${id}"]`);
            const next = main?.nextElementSibling;
            if (next && next.classList.contains('sm-row-details')) next.remove();
            main?.remove();
            if (!this.table.querySelector('tr')) this.table.innerHTML=`<tr><td colspan="9" style="color:#6b7280">ยังไม่มีสินค้า</td></tr>`;
            this.showMsg('ลบสินค้าแล้ว', false);
          }catch(err){ this.showMsg(err.message||'ลบไม่สำเร็จ'); }
        });
      });

      // แก้ไขสินค้า + ตัวเลือก
      this.table.querySelectorAll('.act-edit').forEach(b=>{
        b.addEventListener('click', ()=> this.openEditModal(Number(b.getAttribute('data-id'))));
      });

    }catch(err){
      this.table.innerHTML = `<tr><td colspan="9" style="color:#b91c1c">โหลดรายการไม่สำเร็จ: ${this.esc(err.message||err)}</td></tr>`;
    }
  },

  // กาง/พับแถวรายละเอียด
  toggleDetailsRow(id){
    const main = this.table.querySelector(`tr[data-rowid="${id}"]`);
    if (!main) return;
    const next = main.nextElementSibling;
    if (next && next.classList.contains('sm-row-details')) { next.remove(); return; }

    const item = this._rowCache.get(id);
    if (!item) return;

    const pmin = (item.price_min!=null) ? Number(item.price_min) : (item.min_price!=null ? Number(item.min_price) : (item.price!=null ? Number(item.price) : 0));
    const pmax = (item.price_max!=null) ? Number(item.price_max) : (item.max_price!=null ? Number(item.max_price) : (item.price!=null ? Number(item.price) : 0));
    const priceStr = (pmin===pmax) ? `฿${pmin.toFixed(2)}` : `฿${pmin.toFixed(2)} - ${pmax.toFixed(2)}`;

    const variantCount = (item.variant_count!=null) ? Number(item.variant_count) :
                         (item.variants_count!=null ? Number(item.variants_count) : 0);

    let stockDisp = 'สินค้าหมด';
    if (item.in_stock!=null) {
      stockDisp = (Number(item.in_stock)===1) ? 'พร้อมจำหน่าย' : 'สินค้าหมด';
    } else if (item.total_in_stock!=null) {
      stockDisp = (Number(item.total_in_stock)>0) ? 'พร้อมจำหน่าย' : 'สินค้าหมด';
    }

    const details = document.createElement('tr');
    details.className = 'sm-row-details';
    details.innerHTML = `<td colspan="9">
      <div class="kv">
        <b>รหัสสินค้า</b><span>${id}</span>
        <b>ชื่อ</b><span>${this.esc(item.name||'-')}</span>
        <b>ประเภท</b><span>${this.esc(item.category||'-')}</span>
        <b>SKU</b><span>${this.esc(item.sku||'-')}</span>
        <b>ราคา</b><span>${priceStr}</span>
        <b>แบบ</b><span>${variantCount} แบบ</span>
        <b>สถานะขาย</b><span>${String(item.status||'active')==='active'?'แสดงขาย':'ปิดการขาย'}</span>
        <b>พร้อมจำหน่าย</b><span>${stockDisp}</span>
        <b>อัปเดตล่าสุด</b><span>${this.esc(item.updated_at||'-')}</span>
        <b>คำอธิบาย</b><span>${this.esc(item.description_snippet||item.description||'-')}</span>
      </div>
    </td>`;
    main.after(details);
  },

  // ---------- Edit Modal ----------
  ensureEditModal(){ if (document.getElementById('prod-edit-modal')) return;
    const wrap = document.createElement('div');
    wrap.id='prod-edit-modal'; wrap.style.cssText='display:none;position:fixed;inset:0;z-index:200';
    wrap.innerHTML = `
      <div class="pem-ov" style="position:absolute;inset:0;background:rgba(0,0,0,.35)"></div>
      <div class="pem-panel" role="dialog" aria-modal="true"
           style="position:absolute;left:50%;top:50%;transform:translate(-50%,-50%);background:#fff;border:1px solid #e5e7eb;border-radius:14px;box-shadow:0 10px 30px rgba(0,0,0,.2);width:min(820px,95vw);max-height:90vh;display:flex;flex-direction:column">
        <div style="display:flex;align-items:center;justify-content:space-between;padding:12px 14px;border-bottom:1px solid #e5e7eb">
          <strong>แก้ไขสินค้า</strong>
          <button type="button" class="pem-close" title="ปิด" style="appearance:none;border:0;background:#fff;font-size:22px;cursor:pointer">&times;</button>
        </div>
        <form class="pem-form" style="padding:12px 14px;overflow:auto">
          <input type="hidden" name="product_id" />
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
            <label>ชื่อสินค้า
              <input type="text" name="name" required />
            </label>
            <label>ประเภท
              <select name="category">
                <option>ความงามและของใช้ส่วนตัว</option>
                <option>เครื่องใช้ไฟฟ้า & อิเล็กทรอนิกส์</option>
                <option>บ้าน & ของตกแต่ง</option>
                <option>อาหาร & เครื่องดื่ม</option>
                <option>กีฬา & กิจกรรมกลางแจ้ง</option>
                <option>เด็ก & ของเล่น</option>
                <option>หนังสือ & ความบันเทิง</option>
                <option>สัตว์เลี้ยง</option>
                <option>ยานยนต์ & อุปกรณ์เสริม</option>
                <option>ผลิตภัณฑ์เพื่อสุขภาพ</option>
                <option>เกม & อุปกรณ์เสริม</option>
                <option>สินค้าแม่ & เด็ก</option>
                <option>สินค้าประเภทอื่น ๆ</option>
              </select>
            </label>
          </div>
          <label style="display:block;margin-top:8px">รายละเอียด
            <textarea name="description" rows="4"></textarea>
          </label>
          <div style="display:flex;gap:12px;align-items:center;margin-top:8px;flex-wrap:wrap">
            <label>สถานะ
              <select name="status">
                <option value="active">แสดงขาย</option>
                <option value="inactive">ปิดการขาย</option>
              </select>
            </label>
            <label style="display:inline-flex;gap:6px;align-items:center">
              <input type="checkbox" name="in_stock" value="1"> พร้อมจำหน่าย (ภาพรวมสินค้า)
            </label>
          </div>

          <hr style="margin:14px 0"/>
          <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;margin:6px 0">
            <strong>แบบสินค้า</strong>
            <button type="button" class="sm-btn" id="pem-var-add" style="padding:6px 10px;border-radius:10px"><i class="fa-solid fa-plus"></i> เพิ่มแบบ</button>
          </div>
          <table class="sm-table" id="pem-var-table">
            <thead>
              <tr>
                <th style="width:42%">ค่าตัวเลือก</th>
                <th style="width:22%">ราคา</th>
                <th style="width:18%">พร้อมขาย</th>
                <th style="width:18%">ลบ</th>
              </tr>
            </thead>
            <tbody></tbody>
          </table>
        </form>
        <div style="display:flex;gap:10px;justify-content:flex-end;padding:12px 14px;border-top:1px solid #e5e7eb">
          <button type="button" class="sm-btn pem-save" style="padding:8px 12px;border-radius:10px"><i class="fa-solid fa-floppy-disk"></i> บันทึก</button>
          <button type="button" class="sm-btn pem-close" style="padding:8px 12px;border-radius:10px">ยกเลิก</button>
        </div>
      </div>`;
    document.body.appendChild(wrap);

    this.editWrap = wrap;
    this.editForm = wrap.querySelector('.pem-form');
    this.varTable = wrap.querySelector('#pem-var-table tbody');
    this.varAddBtn= wrap.querySelector('#pem-var-add');

    wrap.querySelectorAll('.pem-close,.pem-ov').forEach(el=>el.addEventListener('click',()=>this.hideEditModal()));
    wrap.querySelector('.pem-save').addEventListener('click',()=>this.submitEdit());
    this.varAddBtn.addEventListener('click',()=>this.addEditVarRow());
  },

  showEditModal(){ this.editWrap.style.display='block'; },
  hideEditModal(){ this.editWrap.style.display='none'; },

  addEditVarRow(data=null, isFirst=false){
    const tr = document.createElement('tr');
    tr.dataset.vid = data?.variant_id ? String(data.variant_id) : '';
    const val = data ? this.getVariantText(data) : '';
    const price = (data?.price != null && data.price !== '') ? Number(data.price) : '';
    const inStock = (data?.in_stock == 1 || data?.in_stock === '1') ? 'checked' : '';
    tr.innerHTML = `
      <td><input type="text" class="ev-attr" placeholder="ตัวเลือก (เช่น แดง / M)" value="${this.esc(val)}" style="width:100%"></td>
      <td><input type="number" class="ev-price" placeholder="ราคา" step="0.01" min="0" value="${price!==''?this.esc(String(price)) : ''}" style="width:140px"></td>
      <td style="vertical-align:middle"><label style="display:inline-flex;gap:6px;align-items:center"><input type="checkbox" class="ev-in" ${inStock}> พร้อมขาย</label></td>
      <td class="ev-delcell" style="vertical-align:middle"><button type="button" class="sm-btn ev-del" style="padding:6px 10px;border-radius:10px">ลบ</button></td>`;
    this.varTable.appendChild(tr);
    tr.querySelector('.ev-del')?.addEventListener('click',()=>{
      if (tr.dataset.vid) { tr.dataset.delete='1'; tr.style.opacity=.5; }
      else { tr.remove(); }
    });
  },

  async openEditModal(id){
    try{
      // 1) ข้อมูลสินค้า
      let res = await fetch('/shop/sales_api/products.php?action=one&product_id='+id,{credentials:'same-origin'});
      if (!res.ok) throw new Error('HTTP '+res.status);
      let data = await res.json();
      if (!data.ok) throw new Error(data.message||'ไม่พบข้อมูล');

      const f = this.editForm;
      f.product_id.value = data.data.item.product_id;
      f.name.value       = data.data.item.name || '';
      f.category.value   = data.data.item.category || 'สินค้าประเภทอื่น ๆ';
      f.description.value= data.data.item.description || '';
      f.status.value     = data.data.item.status || 'active';
      f.in_stock.checked = (data.data.item.in_stock == 1 || data.data.item.in_stock === '1');

      // 2) รายการแบบสินค้า
      res = await fetch('/shop/sales_api/products.php?action=variants&product_id='+id,{credentials:'same-origin'});
      if (!res.ok) throw new Error('HTTP '+res.status);
      data = await res.json();
      if (!data.ok) throw new Error(data.message||'โหลดแบบสินค้าไม่สำเร็จ');

      this.varTable.innerHTML='';
      const items = data.data.items||[];
      if (items.length===0) this.addEditVarRow(null, true);
      else items.forEach((v,idx)=> this.addEditVarRow(v, idx===0));

      this.showEditModal();
    }catch(err){
      this.showMsg(err.message||'เปิดหน้าต่างแก้ไขไม่สำเร็จ');
    }
  },

  async submitEdit(){
    const f = this.editForm;
    const fd = new FormData();
    fd.append('action','update');
    fd.append('product_id', f.product_id.value);
    fd.append('name', f.name.value.trim());
    fd.append('category', f.category.value);
    fd.append('description', f.description.value.trim());
    fd.append('status', f.status.value);
    fd.append('in_stock', f.in_stock.checked ? '1':'0');

    try{
      // 1) อัปเดตข้อมูลหลัก
      let res = await fetch('/shop/sales_api/products.php',{method:'POST',credentials:'same-origin',body:fd});
      if (!res.ok) throw new Error('HTTP '+res.status);
      let data = await res.json();
      if (!data.ok) throw new Error(data.message||'บันทึกสินค้าไม่สำเร็จ');

      // 2) อัปเดต variants (เพิ่ม/แก้/ลบ)
      const payload = [];
      this.varTable.querySelectorAll('tr').forEach(tr=>{
        const vid   = tr.dataset.vid ? Number(tr.dataset.vid) : 0;
        const del   = tr.dataset.delete === '1';
        const attr  = tr.querySelector('.ev-attr')?.value?.trim();
        const price = tr.querySelector('.ev-price')?.value?.trim();
        const inSt  = tr.querySelector('.ev-in')?.checked ? 1 : 0;

        if (vid>0 && del) { payload.push({variant_id:vid, _delete:1}); return; }
        if (!attr) return;
        if (price==='' || isNaN(Number(price)) || Number(price)<0) return;

        const attrsObj = {'ตัวเลือก': attr};
        const item = { price:Number(price), in_stock:inSt, attrs:attrsObj, attributes_json:attrsObj };
        if (vid>0) item.variant_id = vid;
        payload.push(item);
      });

      const fd2 = new FormData();
      fd2.append('action','variants_update');
      fd2.append('product_id', f.product_id.value);
      fd2.append('variants_json', JSON.stringify(payload));

      res = await fetch('/shop/sales_api/products.php',{method:'POST',credentials:'same-origin',body:fd2});
      if (!res.ok) throw new Error('HTTP '+res.status);
      data = await res.json();
      if (!data.ok) throw new Error(data.message||'บันทึกแบบสินค้าไม่สำเร็จ');

      this.hideEditModal();
      this.showMsg('อัปเดตสินค้าและแบบสินค้าเรียบร้อย', false);
      this.loadList();
    }catch(err){
      this.showMsg(err.message||'บันทึกไม่สำเร็จ');
    }
  },

  // ---------- submit (create) ----------
  async onSubmit(e, form){
    e.preventDefault();
    this.showMsg('');

    // รวม variants เป็น JSON (จำเป็น)
    const variantsJSON = this.buildVariantsJSON();
    this.variantsHidden.value = variantsJSON;

    try{
      const arr = JSON.parse(variantsJSON||'[]');
      if (!arr.length) { this.showMsg('เพิ่ม “แบบสินค้า” อย่างน้อย 1 แถว (และกรอกราคา)'); return; }
    }catch{ this.showMsg('ตัวเลือกไม่ถูกต้อง'); return; }

    try{
      const fd = new FormData(form);
      fd.append('action','create');
      // รูปจากตัวเลือกไฟล์เราเอง (_files) เพื่อจำกัด ≤5 รูป
      fd.delete('images[]');
      this._files.slice(0,5).forEach(f=>fd.append('images[]',f,f.name));

      const res = await fetch('/shop/sales_api/products.php',{method:'POST',credentials:'same-origin',body:fd});
      if (!res.ok) throw new Error('HTTP '+res.status);
      const data = await res.json();
      if (!data.ok) throw new Error(data.message||'บันทึกไม่สำเร็จ');

      form.reset();
      this._files=[]; this.renderPreviews();
      this.variantTable.innerHTML=''; this.addVariantRow(true);

      this.showMsg(data.message||'เพิ่มสินค้าเรียบร้อย', false);
      this.loadList();
    }catch(err){
      this.showMsg(err.message||'บันทึกไม่สำเร็จ');
    }
  },
};
