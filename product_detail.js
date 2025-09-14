// product_detail.js (ฉบับปรับปรุง: เพิ่มการตรวจสอบสต็อกสินค้า)

// =========================================
//  ฟังก์ชันเสริม (Helper Functions)
// =========================================

function changeMainImage(thumbnail) {
    const mainImage = document.getElementById('main-product-image');
    if (mainImage) {
        mainImage.src = thumbnail.src;
    }
    document.querySelectorAll('.thumbnail-item').forEach(item => item.classList.remove('active'));
    thumbnail.classList.add('active');
}

function changeQty(amount) {
    const qtyInput = document.getElementById('quantity-input');
    if (!qtyInput) return;
    
    let newValue = parseInt(qtyInput.value, 10) + amount;
    
    // <<<<<<<<<< [ปรับปรุง] ตรวจสอบจำนวนสูงสุดจากสต็อกที่เลือก >>>>>>>>>
    const selectedVariant = document.querySelector('input[name="variant_id"]:checked');
    if (selectedVariant) {
        const maxStock = parseInt(selectedVariant.dataset.stock, 10);
        if (newValue > maxStock) {
            newValue = maxStock;
            Swal.fire({ icon: 'warning', title: 'สินค้ามีไม่เพียงพอ', text: `คุณสามารถสั่งซื้อได้สูงสุด ${maxStock} ชิ้น`, timer: 2000 });
        }
    }

    if (isNaN(newValue) || newValue < 1) {
        newValue = 1;
    }
    qtyInput.value = newValue;
}

function timeAgo(dateString) {
    if (!dateString) return 'ไม่นานมานี้';
    const date = new Date(dateString);
    const seconds = Math.floor((new Date() - date) / 1000);
    
    let interval = seconds / 31536000;
    if (interval > 1) return Math.floor(interval) + " ปีที่แล้ว";
    interval = seconds / 2592000;
    if (interval > 1) return Math.floor(interval) + " เดือนที่แล้ว";
    interval = seconds / 86400;
    if (interval > 1) return Math.floor(interval) + " วันที่แล้ว";
    interval = seconds / 3600;
    if (interval > 1) return Math.floor(interval) + " ชั่วโมงที่แล้ว";
    interval = seconds / 60;
    if (interval > 1) return Math.floor(interval) + " นาทีที่แล้ว";
    return "ไม่กี่วินาทีที่แล้ว";
}

// ==============================================================
//  ส่วนทำงานหลัก (Main Execution)
// ==============================================================
document.addEventListener('DOMContentLoaded', () => {

    const addToCartBtn = document.getElementById('add-to-cart-btn');
    const buyNowBtn = document.getElementById('buy-now-btn');
    const productActionsDiv = document.querySelector('.product-actions');

    initializePage();

    if (addToCartBtn) {
        addToCartBtn.addEventListener('click', () => handleCartAction('add_to_cart'));
    }

    if (buyNowBtn) {
        buyNowBtn.addEventListener('click', () => handleCartAction('buy_now'));
    }

    function initializePage() {
        document.querySelectorAll('input[name="variant_id"]').forEach(radio => {
            radio.addEventListener('change', function() {
                // อัปเดตราคา
                const price = parseFloat(this.dataset.price).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                const priceElement = document.getElementById('product-price');
                if (priceElement) {
                    priceElement.innerText = `฿${price}`;
                }
                
                // <<<<<<<<<< [ปรับปรุง] รีเซ็ตจำนวนเป็น 1 เมื่อเปลี่ยนตัวเลือก >>>>>>>>>
                const qtyInput = document.getElementById('quantity-input');
                if(qtyInput) qtyInput.value = 1;
            });
        });

        const firstThumbnail = document.querySelector('.thumbnail-item');
        if (firstThumbnail) {
            firstThumbnail.classList.add('active');
        }
        
        const lastSeenElement = document.querySelector('.seller-last-seen');
        if (lastSeenElement) {
            const lastLoginTime = lastSeenElement.dataset.lastlogin;
            lastSeenElement.textContent = `ออนไลน์เมื่อ ${timeAgo(lastLoginTime)}`;
        }
    }

    function handleCartAction(action) {
        const data = getSelectedProductData();
        if (!data) return; // ถ้าข้อมูลไม่ถูกต้อง จะหยุดทำงาน

        const button = (action === 'buy_now') ? buyNowBtn : addToCartBtn;
        const originalText = button.innerHTML;
        button.disabled = true;
        button.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> กำลังดำเนินการ...';

        fetch('/shop/sales_api/add_to_cart.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: new URLSearchParams(data)
        })
        .then(response => response.json())
        .then(result => {
            if (result.success) {
                if (action === 'buy_now' && result.cart_item_id) {
                    window.location.href = `/shop/checkout.php?items=${result.cart_item_id}`;
                } else {
                    Swal.fire({ icon: 'success', title: 'เพิ่มสินค้าลงรถเข็นแล้ว!', showConfirmButton: false, timer: 1500 });
                }
            } else {
                Swal.fire({ icon: 'error', title: 'เกิดข้อผิดพลาด', text: result.message || 'ไม่สามารถดำเนินการได้' });
            }
        })
        .catch(error => {
            console.error('Error:', error);
            Swal.fire('เกิดข้อผิดพลาด', 'การเชื่อมต่อล้มเหลว', 'error');
        })
        .finally(() => {
            // คืนค่าปุ่มให้กดได้อีกครั้ง (ยกเว้นกรณี Buy Now ที่จะเปลี่ยนหน้าไปเลย)
            if (action !== 'buy_now') {
                button.disabled = false;
                button.innerHTML = originalText;
            }
        });
    }

    function getSelectedProductData() {
        const hasVariants = document.querySelector('input[name="variant_id"]');
        const selectedVariant = document.querySelector('input[name="variant_id"]:checked');
        
        if (hasVariants && !selectedVariant) {
            Swal.fire({ icon: 'warning', title: 'กรุณาเลือกตัวเลือกสินค้า', text: 'เช่น สี, ขนาด, หรือรูปแบบที่ต้องการ' });
            return null;
        }

        const quantityInput = document.getElementById('quantity-input');
        const quantity = parseInt(quantityInput.value, 10);
        if (isNaN(quantity) || quantity < 1) {
            Swal.fire({ icon: 'error', title: 'จำนวนสินค้าไม่ถูกต้อง' });
            return null;
        }

        // <<<<<<<<<< [ปรับปรุง] ตรวจสอบสต็อกก่อนส่งข้อมูล >>>>>>>>>
        if (selectedVariant) {
            const stock = parseInt(selectedVariant.dataset.stock, 10);
            if (quantity > stock) {
                 Swal.fire({ icon: 'error', title: 'สินค้ามีไม่เพียงพอ', text: `คุณสามารถสั่งซื้อได้สูงสุด ${stock} ชิ้น` });
                 return null;
            }
        }

        const productId = productActionsDiv.dataset.productId;
        const variantId = selectedVariant ? selectedVariant.value : null;

        return {
            product_id: productId,
            variant_id: variantId,
            qty: quantity
        };
    }
});