// /shop/screen_Sales_management_page/settings.js
(function() {
    "use strict";

    window.SalesSettings = {
        root: null,
        brandColorInput: null,
        brandColorValueSpan: null,
        applyButton: null,
        resetButton: null,
        defaultBrandColor: '#fa2c99', // สีเริ่มต้นจาก CSS ของคุณ

        init: function(rootElement) {
            console.log('[SalesSettings] Initializing...');
            this.root = rootElement;
            this.brandColorInput = this.root.querySelector('#brandColor');
            this.brandColorValueSpan = this.root.querySelector('#brandColorValue');
            this.applyButton = this.root.querySelector('#applyTheme');
            this.resetButton = this.root.querySelector('#resetTheme');

            if (this.brandColorInput && this.brandColorValueSpan) {
                // โหลดสีจาก Local Storage หรือใช้ค่าเริ่มต้น
                const savedColor = localStorage.getItem('customBrandColor');
                if (savedColor) {
                    this.brandColorInput.value = savedColor;
                } else {
                    this.brandColorInput.value = this.defaultBrandColor;
                }
                this.updateBrandColorDisplay(this.brandColorInput.value);
                this.applySavedTheme(); // ใช้สีที่โหลดมา
                
                this.brandColorInput.addEventListener('input', (e) => this.updateBrandColorDisplay(e.target.value));
            }

            if (this.applyButton) {
                this.applyButton.addEventListener('click', () => this.applyTheme());
            }

            if (this.resetButton) {
                this.resetButton.addEventListener('click', () => this.resetTheme());
            }
        },

        updateBrandColorDisplay: function(color) {
            if (this.brandColorValueSpan) {
                this.brandColorValueSpan.textContent = color;
            }
        },

        applyTheme: function() {
            const newColor = this.brandColorInput.value;
            document.documentElement.style.setProperty('--brand', newColor);
            localStorage.setItem('customBrandColor', newColor); // บันทึกสีที่ผู้ใช้เลือก
            Swal.fire('สำเร็จ!', 'ปรับใช้สีธีมแล้ว', 'success');
        },

        resetTheme: function() {
            document.documentElement.style.setProperty('--brand', this.defaultBrandColor);
            this.brandColorInput.value = this.defaultBrandColor;
            this.brandColorValueSpan.textContent = this.defaultBrandColor;
            localStorage.removeItem('customBrandColor'); // ลบสีที่บันทึกไว้
            Swal.fire('รีเซ็ตสำเร็จ!', 'ธีมกลับสู่ค่าเริ่มต้น', 'info');
        },

        applySavedTheme: function() {
            const savedColor = localStorage.getItem('customBrandColor');
            if (savedColor) {
                document.documentElement.style.setProperty('--brand', savedColor);
            } else {
                // ตรวจสอบว่ามี --brand ใน :root ไหม ถ้าไม่มีก็ใส่ค่า default
                if (!getComputedStyle(document.documentElement).getPropertyValue('--brand')) {
                     document.documentElement.style.setProperty('--brand', this.defaultBrandColor);
                }
            }
        }
    };

    // เรียกใช้ applySavedTheme ทันทีที่โหลด script นี้
    // เพื่อให้สีที่บันทึกไว้ถูกโหลดก่อนที่หน้าจะ Render (ถ้าทำได้)
    // หรือต้องถูกเรียกเมื่อ SalesApp โหลดหน้าหลักเสร็จ
    // window.SalesSettings.applySavedTheme(); // ตอนนี้จะถูกเรียกผ่าน init() ของ SalesApp แทน
})();