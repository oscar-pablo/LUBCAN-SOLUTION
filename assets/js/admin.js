/**
 * Lubcan Technologies - Admin Management JavaScript
 */

document.addEventListener('DOMContentLoaded', () => {
    initMarginCalculator();
    initQuickStockAdjust();
    initAdminModals();
});

/* ----------------- Live Margin Calculator ----------------- */
function initMarginCalculator() {
    const buyInput = document.getElementById('buying_price');
    const wholeInput = document.getElementById('wholesale_price');
    const sellInput = document.getElementById('selling_price');

    if (!buyInput || !sellInput) return;

    function recalculate() {
        const buy = parseFloat(buyInput.value) || 0;
        const whole = parseFloat(wholeInput ? wholeInput.value : 0) || 0;
        const sell = parseFloat(sellInput.value) || 0;

        // Retail Calculations
        const retailProfit = sell - buy;
        const retailMarginPct = sell > 0 ? ((retailProfit / sell) * 100).toFixed(1) : 0;

        // Wholesale Calculations
        const wholeProfit = whole - buy;
        const wholeMarginPct = whole > 0 ? ((wholeProfit / whole) * 100).toFixed(1) : 0;

        // Update UI elements if present
        const retailProfitEl = document.getElementById('calc_retail_profit');
        const retailMarginEl = document.getElementById('calc_retail_margin');
        const wholeProfitEl = document.getElementById('calc_wholesale_profit');
        const wholeMarginEl = document.getElementById('calc_wholesale_margin');

        if (retailProfitEl) {
            retailProfitEl.textContent = 'KSh ' + retailProfit.toLocaleString('en-US', { minimumFractionDigits: 2 });
            retailProfitEl.style.color = retailProfit >= 0 ? '#10b981' : '#ef4444';
        }
        if (retailMarginEl) {
            retailMarginEl.textContent = retailMarginPct + '%';
            retailMarginEl.className = 'margin-pct ' + (retailMarginPct >= 0 ? 'pos' : 'neg');
        }

        if (wholeProfitEl) {
            wholeProfitEl.textContent = 'KSh ' + wholeProfit.toLocaleString('en-US', { minimumFractionDigits: 2 });
            wholeProfitEl.style.color = wholeProfit >= 0 ? '#2563eb' : '#ef4444';
        }
        if (wholeMarginEl) {
            wholeMarginEl.textContent = wholeMarginPct + '%';
            wholeMarginEl.className = 'margin-pct ' + (wholeMarginPct >= 0 ? 'pos' : 'neg');
        }
    }

    buyInput.addEventListener('input', recalculate);
    if (wholeInput) wholeInput.addEventListener('input', recalculate);
    sellInput.addEventListener('input', recalculate);

    // Initial run on edit pages
    recalculate();
}

/* ----------------- Quick Stock Adjustment via AJAX ----------------- */
function initQuickStockAdjust() {
    document.querySelectorAll('.btn-stock-adj').forEach(btn => {
        btn.addEventListener('click', async (e) => {
            e.preventDefault();
            const productId = btn.getAttribute('data-product-id');
            const action = btn.getAttribute('data-action'); // 'plus' or 'minus'
            const displayEl = document.getElementById(`stock-display-${productId}`);
            const badgeContainer = document.getElementById(`stock-badge-container-${productId}`);

            if (!productId || !action || !displayEl) return;

            btn.disabled = true;
            try {
                const formData = new FormData();
                formData.append('product_id', productId);
                formData.append('action', action);

                const res = await fetch('products.php?action=quick_stock', {
                    method: 'POST',
                    body: formData
                });
                const data = await res.json();

                if (data.success) {
                    displayEl.textContent = data.new_stock;
                    if (badgeContainer && data.badge_html) {
                        badgeContainer.innerHTML = data.badge_html;
                    }
                } else {
                    alert(data.message || 'Failed to adjust stock');
                }
            } catch (err) {
                console.error(err);
            } finally {
                btn.disabled = false;
            }
        });
    });
}

/* ----------------- Admin Modals ----------------- */
function initAdminModals() {
    document.querySelectorAll('[data-admin-modal]').forEach(btn => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            const modalId = btn.getAttribute('data-admin-modal');
            const target = document.getElementById(modalId);
            if (target) {
                target.classList.add('active');
            }
        });
    });

    document.querySelectorAll('.admin-modal-close').forEach(btn => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('.modal-overlay').forEach(m => m.classList.remove('active'));
        });
    });
}
