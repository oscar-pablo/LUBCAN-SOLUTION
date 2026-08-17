<?php
/**
 * Lubcan Technologies - Shopping Cart Page
 */
$pageTitle = "Shopping Cart & Inquiry";
require_once __DIR__ . '/includes/header.php';
$whatsappNumber = getSetting('whatsapp_number', '+254712345678');
?>

<div class="container section">
    <!-- Breadcrumbs -->
    <div style="font-size: 13px; color: #64748b; margin-bottom: 20px;">
        <a href="index.php"><i class="bi bi-house-door-fill me-1"></i> Home</a> &rsaquo; 
        <span style="color: #1e293b; font-weight: 600;">Shopping Cart</span>
    </div>

    <div style="max-width: 800px; margin: 0 auto;">
        <div style="background: #fff; border-radius: 16px; border: 1px solid #e2e8f0; padding: 32px; box-shadow: var(--shadow-sm);">
            <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #f1f5f9; padding-bottom: 16px; margin-bottom: 20px;">
                <h1 style="font-size: 22px; font-weight: 800; color: #0f172a;"><i class="bi bi-cart3 text-primary"></i> Your Selected Items</h1>
                <a href="shop.php" style="font-size: 13px; color: #f68b1e; font-weight: 600;">&larr; Continue Shopping</a>
            </div>

            <!-- Injected Cart Content -->
            <div id="cart-page-container">
                <!-- Javascript will render the items and total -->
            </div>

            <div style="margin-top: 24px; padding-top: 20px; border-top: 2px dashed #e2e8f0; display: flex; justify-content: space-between; align-items: center;">
                <span style="font-size: 16px; font-weight: 700; color: #0f172a;">Estimated Total:</span>
                <span id="cart-page-total" style="font-size: 24px; font-weight: 800; color: #f68b1e;">KSh 0.00</span>
            </div>

            <div style="margin-top: 24px; display: flex; flex-direction: column; gap: 10px;">
                <a href="#" id="cart-page-whatsapp-btn" class="btn-whatsapp-order" style="padding: 14px; font-size: 15px; justify-content: center; border-radius: 8px;">
                    <i class="bi bi-whatsapp"></i> Complete Order on WhatsApp
                </a>
                <p style="font-size: 12px; color: #64748b; text-align: center;">
                    <i class="bi bi-shield-check text-success me-1"></i> No upfront online card needed. We verify stock availability and arrange M-Pesa / Cash on Delivery.
                </p>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    function renderPageCart() {
        const container = document.getElementById('cart-page-container');
        const totalEl = document.getElementById('cart-page-total');
        const waBtn = document.getElementById('cart-page-whatsapp-btn');
        if (!container) return;

        const cart = getCart();
        if (cart.length === 0) {
            container.innerHTML = `
                <div style="text-align:center; padding: 40px 20px;">
                    <i class="bi bi-cart-x" style="font-size: 48px; color: #cbd5e1; display: block; margin-bottom: 12px;"></i>
                    <h3 style="font-size: 18px; font-weight: 700;">Your shopping cart is empty</h3>
                    <p style="color: #64748b; font-size: 13.5px; margin-top: 4px;">Explore our catalog of laptops, screens, and accessories.</p>
                    <a href="shop.php" class="btn-primary-hero" style="margin-top: 16px; display: inline-flex;">Explore Products</a>
                </div>
            `;
            if (totalEl) totalEl.textContent = 'KSh 0.00';
            if (waBtn) waBtn.style.display = 'none';
            return;
        }

        let total = 0;
        let html = '<div style="display: flex; flex-direction: column; gap: 14px;">';
        cart.forEach(item => {
            const subtotal = item.price * item.qty;
            total += subtotal;
            html += `
                <div style="display: flex; align-items: center; justify-content: space-between; padding: 14px; border: 1px solid #e2e8f0; border-radius: 10px; gap: 16px; background: #f8fafc;">
                    <img src="${item.image}" alt="${item.title}" style="width: 60px; height: 60px; object-fit: contain; border-radius: 6px; background: #fff; padding: 4px;">
                    <div style="flex: 1; min-width: 0;">
                        <h4 style="font-size: 14px; font-weight: 700; margin-bottom: 4px; color: #0f172a;">${item.title}</h4>
                        <div style="font-size: 13px; color: #f68b1e; font-weight: 700;">KSh ${item.price.toLocaleString()} each</div>
                    </div>
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <button onclick="updateCartItemQty(${item.id}, -1); renderPageCart();" style="width: 28px; height: 28px; border: 1px solid #cbd5e1; background: #fff; border-radius: 4px; cursor: pointer; font-weight: 700;">-</button>
                        <span style="font-size: 14px; font-weight: 700; width: 24px; text-align: center;">${item.qty}</span>
                        <button onclick="updateCartItemQty(${item.id}, 1); renderPageCart();" style="width: 28px; height: 28px; border: 1px solid #cbd5e1; background: #fff; border-radius: 4px; cursor: pointer; font-weight: 700;">+</button>
                    </div>
                    <div style="font-size: 14px; font-weight: 800; color: #0f172a; min-width: 90px; text-align: right;">
                        KSh ${subtotal.toLocaleString()}
                    </div>
                    <button onclick="removeFromCart(${item.id}); renderPageCart();" style="border: none; background: none; color: #ef4444; cursor: pointer; font-size: 18px; padding: 4px;" title="Remove">
                        <i class="bi bi-trash"></i>
                    </button>
                </div>
            `;
        });
        html += '</div>';

        container.innerHTML = html;
        if (totalEl) totalEl.textContent = 'KSh ' + total.toLocaleString('en-US', { minimumFractionDigits: 2 });

        if (waBtn) {
            waBtn.style.display = 'flex';
            const whatsappNumber = '<?= preg_replace('/[^0-9]/', '', $whatsappNumber) ?>';
            let msg = `Hello Lubcan Technologies! 👋\nI want to confirm my order:\n\n`;
            cart.forEach((i, idx) => {
                msg += `${idx + 1}. *${i.title}*\n   Qty: ${i.qty} x KSh ${i.price.toLocaleString()} = KSh ${(i.price * i.qty).toLocaleString()}\n`;
            });
            msg += `\n*Grand Total: KSh ${total.toLocaleString()}*\n\nPlease confirm availability and payment/delivery options.`;
            waBtn.href = `https://wa.me/${whatsappNumber}?text=${encodeURIComponent(msg)}`;
        }
    }

    renderPageCart();
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
