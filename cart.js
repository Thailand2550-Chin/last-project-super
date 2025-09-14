// cart.js
document.addEventListener('DOMContentLoaded', () => {
    const cartItemsList = document.querySelector('.cart-items-list');
    const selectAllCheckbox = document.getElementById('select-all-checkbox');
    const selectedCountSpan = document.getElementById('selected-count');
    const totalPriceSpan = document.getElementById('total-price');
    const checkoutBtn = document.getElementById('checkout-btn');

    // ฟังก์ชันอัปเดตราคารวม
    function updateSummary() {
        const selectedItems = document.querySelectorAll('.item-checkbox:checked');
        let total = 0;

        selectedItems.forEach(checkbox => {
            const itemElement = checkbox.closest('.cart-item');
            const price = parseFloat(itemElement.dataset.price);
            const quantity = parseInt(itemElement.querySelector('.qty-input').value);
            total += price * quantity;
        });

        selectedCountSpan.textContent = selectedItems.length;
        totalPriceSpan.textContent = `฿${total.toFixed(2).replace(/\d(?=(\d{3})+\.)/g, '$&,')}`;
        checkoutBtn.disabled = selectedItems.length === 0;
    }

    // ฟังก์ชันอัปเดตราคารวมต่อชิ้น + ยิงไป DB
    function updateItemTotal(itemElement, newQty) {
        const price = parseFloat(itemElement.dataset.price);
        const qtyInput = itemElement.querySelector('.qty-input');
        const quantity = newQty !== undefined ? newQty : parseInt(qtyInput.value);
        const total = price * quantity;

        qtyInput.value = quantity;
        itemElement.querySelector('.item-total').textContent = `฿${total.toFixed(2).replace(/\d(?=(\d{3})+\.)/g, '$&,')}`;

        // อัปเดต DB
        fetch("cart_action.php", {
            method: "POST",
            headers: { "Content-Type": "application/x-www-form-urlencoded" },
            body: new URLSearchParams({
                action: "update_qty",
                item_id: itemElement.dataset.itemId,
                qty: quantity
            })
        })
        .then(r => r.json())
        .then(data => {
            if (!data.success) {
                Swal.fire("ผิดพลาด", data.message, "error");
            } else {
                if (itemElement.querySelector('.item-checkbox').checked) {
                    updateSummary();
                }
            }
        });
    }

    // เหตุการณ์คลิก
    cartItemsList.addEventListener('click', (e) => {
        const target = e.target;

        // ปุ่ม +/- จำนวน
        if (target.classList.contains('qty-btn')) {
            const itemElement = target.closest('.cart-item');
            const qtyInput = itemElement.querySelector('.qty-input');
            let newQty = parseInt(qtyInput.value) + parseInt(target.dataset.change);
            if (newQty < 1) newQty = 1;
            updateItemTotal(itemElement, newQty);
        }

        // ปุ่มลบ
        if (target.closest('.delete-btn')) {
            const itemElement = target.closest('.cart-item');
            Swal.fire({
                title: 'ลบสินค้า?',
                text: "คุณต้องการลบสินค้านี้ออกจากรถเข็นใช่หรือไม่?",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'ใช่, ลบเลย!',
                cancelButtonText: 'ยกเลิก'
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch("cart_action.php", {
                        method: "POST",
                        headers: { "Content-Type": "application/x-www-form-urlencoded" },
                        body: new URLSearchParams({
                            action: "delete",
                            item_id: itemElement.dataset.itemId
                        })
                    })
                    .then(r => r.json())
                    .then(data => {
                        if (data.success) {
                            itemElement.remove();
                            updateSummary();
                            Swal.fire('ลบแล้ว!', data.message, 'success');
                        } else {
                            Swal.fire("ผิดพลาด", data.message, "error");
                        }
                    });
                }
            });
        }
    });

    // เหตุการณ์เปลี่ยนค่า
    cartItemsList.addEventListener('change', (e) => {
        if (e.target.classList.contains('item-checkbox')) {
            updateSummary();
        }
        if (e.target.classList.contains('qty-input')) {
            const itemElement = e.target.closest('.cart-item');
            let newQty = parseInt(e.target.value);
            if (newQty < 1) newQty = 1;
            updateItemTotal(itemElement, newQty);
        }
    });

    // ปุ่มเลือกทั้งหมด
    selectAllCheckbox.addEventListener('change', () => {
        const allItemCheckboxes = document.querySelectorAll('.item-checkbox');
        allItemCheckboxes.forEach(checkbox => {
            checkbox.checked = selectAllCheckbox.checked;
        });
        updateSummary();
    });

    // ค้นหาในตะกร้า
    const searchInput = document.getElementById('cart-search-input');
    if (searchInput) {
        searchInput.addEventListener('keyup', () => {
            const searchTerm = searchInput.value.toLowerCase().trim();
            const allItems = document.querySelectorAll('.cart-item');
            allItems.forEach(item => {
                const productNameElement = item.querySelector('.product-name');
                if (productNameElement) {
                    const productName = productNameElement.textContent.toLowerCase();
                    item.style.display = productName.includes(searchTerm) ? 'grid' : 'none';
                }
            });
        });
    }

    // ปุ่มสั่งซื้อ
    if (checkoutBtn) {
        checkoutBtn.addEventListener('click', () => {
            const selectedItems = document.querySelectorAll('.item-checkbox:checked');
            if (selectedItems.length === 0) {
                Swal.fire('ยังไม่ได้เลือกสินค้า', 'กรุณาเลือกสินค้าที่ต้องการสั่งซื้อ', 'warning');
                return;
            }
            const itemIds = [];
            selectedItems.forEach(checkbox => {
                const itemElement = checkbox.closest('.cart-item');
                itemIds.push(itemElement.dataset.itemId);
            });
            const queryString = new URLSearchParams({ 'items': itemIds.join(',') }).toString();
            window.location.href = `checkout.php?${queryString}`;
        });
    }

    // คำนวณครั้งแรกเมื่อโหลดหน้า
    updateSummary();
});