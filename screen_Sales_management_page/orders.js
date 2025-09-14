// /shop/screen_Sales_management_page/orders.js (ฉบับสำหรับ SweetAlert2)
(function() {
    "use strict";

    window.SalesOrders = {
        root: null, 
        table: null, 

        init: function(rootElement) {
            console.log('[SalesOrders] Initializing for:', rootElement);
            this.root = rootElement;
            this.table = this.root.querySelector('#orders-table');

            if (!this.table) {
                console.error('[SalesOrders] orders-table not found within root element:', rootElement);
                return;
            }

            this.table.querySelectorAll('.action-button').forEach(button => {
                button.addEventListener('click', (e) => this.handleActionButtonClick(e, button));
            });
            console.log('[SalesOrders] Action buttons event listeners attached.');
        },

        handleActionButtonClick: async function(event, button) {
            event.preventDefault(); 
            const orderId = button.dataset.orderId;
            const newStatus = button.dataset.newStatus;

            // ใช้ SweetAlert2 สำหรับ Confirm
            const result = await Swal.fire({
                title: 'ยืนยันการดำเนินการ',
                html: `คุณต้องการอัปเดตสถานะออเดอร์ <b>#${orderId}</b> เป็น "<b>${this.getStatusThai(newStatus)}</b>" ใช่หรือไม่?`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'ใช่, อัปเดตเลย!',
                cancelButtonText: 'ยกเลิก'
            });

            if (!result.isConfirmed) {
                return; // ผู้ใช้ยกเลิก
            }

            const originalButtonText = button.textContent;
            button.disabled = true;
            button.textContent = 'กำลังดำเนินการ...';

            // ใช้ SweetAlert2 สำหรับ Loading
            Swal.fire({
                title: 'กำลังอัปเดตสถานะ...',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });

            const formData = new FormData();
            formData.append('action', 'update_status');
            formData.append('order_id', orderId);
            formData.append('new_status', newStatus);

            try {
                const response = await fetch('/shop/screen_Sales_management_page/Orders.php', { 
                    method: 'POST',
                    body: formData,
                    credentials: 'same-origin' 
                });

                if (!response.ok) {
                    const errorText = await response.text();
                    throw new Error(`HTTP error! status: ${response.status} - ${errorText}`);
                }
                const data = await response.json();

                Swal.close(); // ปิด loading sweetalert

                if (data.success) {
                    // ใช้ SweetAlert2 สำหรับ Success
                    Swal.fire({
                        title: 'สำเร็จ!',
                        text: 'อัปเดตสถานะเรียบร้อยแล้ว',
                        icon: 'success',
                        confirmButtonText: 'ตกลง'
                    }).then(() => {
                        if (window.SalesApp && typeof window.SalesApp.loadPage === 'function') {
                            const currentTarget = window.SalesApp._currentPageTarget || 'screen_Sales_management_page/Orders.php';
                            window.SalesApp.loadPage(currentTarget);
                        } else {
                            window.location.reload(); 
                        }
                    });
                } else {
                    // ใช้ SweetAlert2 สำหรับ Error
                    Swal.fire({
                        title: 'เกิดข้อผิดพลาด!',
                        text: 'ไม่สามารถอัปเดตสถานะได้: ' + (data.message || 'ไม่ทราบสาเหตุ'),
                        icon: 'error',
                        confirmButtonText: 'ตกลง'
                    });
                    button.disabled = false;
                    button.textContent = originalButtonText;
                }
            } catch (error) {
                Swal.close(); // ปิด loading sweetalert
                console.error('Fetch Error:', error);
                // ใช้ SweetAlert2 สำหรับ Fetch Error
                Swal.fire({
                    title: 'เกิดข้อผิดพลาด!',
                    text: 'เกิดข้อผิดพลาดในการเชื่อมต่อหรือประมวลผล: ' + error.message,
                    icon: 'error',
                    confirmButtonText: 'ตกลง'
                });
                button.disabled = false;
                button.textContent = originalButtonText;
            }
        },

        // เพิ่มฟังก์ชัน helper เพื่อแปลงสถานะเป็นภาษาไทย
        getStatusThai: function(status) {
            const map = {
                'pending': 'รออนุมัติ',
                'pending_payment_confirmation': 'รอชำระเงิน',
                'processing': 'กำลังเตรียมส่ง',
                'shipped': 'จัดส่งแล้ว',
                'delivered': 'ได้รับแล้ว',
                'completed': 'สมบูรณ์',
                'cancelled': 'ยกเลิก',
                'refunded': 'คืนเงิน'
            };
            return map[status] || status; // คืนค่าภาษาไทย หรือ status เดิมถ้าไม่พบ
        }
    };
})();