// /shop/screen_Sales_management_page/payouts.js
(function() {
    "use strict";

    window.SalesPayouts = {
        root: null,
        table: null,

        init: function(rootElement) {
            console.log('[SalesPayouts] Initializing...');
            this.root = rootElement;
            this.table = this.root.querySelector('#payouts-table');

            if (!this.table) {
                console.error('[SalesPayouts] Payouts table not found.');
                return;
            }

            this.loadPayouts();
        },

        // Helper function for escaping HTML
        esc: function(s) {
            return String(s == null ? '' : s).replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
        },

        // Helper function for formatting dates
        formatDate: function(dateString) {
            if (!dateString) return '—';
            try {
                const date = new Date(dateString);
                // เพิ่ม 'Asia/Bangkok' เพื่อให้แน่ใจว่าเวลาถูกต้อง
                return date.toLocaleString('th-TH', {
                    year: 'numeric',
                    month: 'short',
                    day: 'numeric',
                    hour: '2-digit',
                    minute: '2-digit',
                    timeZone: 'Asia/Bangkok'
                });
            } catch (e) {
                return dateString; // คืนค่าเดิมถ้า format ไม่ได้
            }
        },
        
        // Helper function for status text
        getStatusThai: function(status) {
            const map = {
                'pending':   'รอดำเนินการ',
                'processing':'กำลังดำเนินการ',
                'completed': 'โอนแล้ว',
                'failed':    'ล้มเหลว',
                'cancelled': 'ยกเลิก',
                'refunded':  'คืนเงินแล้ว'
            };
            return map[status] || this.esc(status);
        },

        loadPayouts: async function() {
            try {
                this.table.innerHTML = `<tr><td colspan="5" style="color:#6b7280; text-align:center;">กำลังโหลด...</td></tr>`;
                
                // Fetch ข้อมูลจาก API ที่เราสร้างขึ้น
                const response = await fetch('/shop/sales_api/payouts.php?action=list', { credentials: 'same-origin' });
                
                if (!response.ok) {
                    throw new Error('HTTP error! status: ' + response.status);
                }
                
                const data = await response.json();
                
                if (!data.ok) {
                    throw new Error(data.message || 'ไม่สามารถโหลดข้อมูลการเงินได้');
                }

                const payouts = data.data.items || [];
                if (payouts.length === 0) {
                    this.table.innerHTML = `<tr><td colspan="5" style="color:#6b7280; text-align:center;">ยังไม่มีข้อมูลการเงิน</td></tr>`;
                    return;
                }

                // สร้างแถวในตารางจากข้อมูลที่ได้มา
                this.table.innerHTML = payouts.map(payout => {
                    return `
                        <tr>
                            <td>${this.esc(payout.payout_id)}</td>
                            <td>${this.getStatusThai(payout.status)}</td>
                            <td>${parseFloat(payout.amount).toFixed(2)}</td>
                            <td>${this.formatDate(payout.due_date)}</td>
                            <td>${this.formatDate(payout.paid_at)}</td>
                        </tr>
                    `;
                }).join('');

            } catch (error) {
                console.error('Failed to load payouts:', error);
                this.table.innerHTML = `<tr><td colspan="5" style="color:#b91c1c; text-align:center;">เกิดข้อผิดพลาด: ${this.esc(error.message)}</td></tr>`;
            }
        }
    };
})();
