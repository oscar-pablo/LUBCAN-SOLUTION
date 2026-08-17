/**
 * Lubcan Technologies - Frontend JavaScript Interactions
 */

document.addEventListener('DOMContentLoaded', () => {
    // Initialize Cart
    initCart();
    // Initialize Modals
    initModals();
    // Initialize Repair Tracker
    initRepairTracker();
    // Initialize Diagnostic Calculator
    initRepairCalculator();
});

/* ----------------- Cart System (Local Storage & WhatsApp) ----------------- */
function getCart() {
    try {
        return JSON.parse(localStorage.getItem('lubcan_cart')) || [];
    } catch (e) {
        return [];
    }
}

function saveCart(cart) {
    localStorage.setItem('lubcan_cart', JSON.stringify(cart));
    updateCartCount();
}

function updateCartCount() {
    const cart = getCart();
    const totalQty = cart.reduce((sum, item) => sum + (item.qty || 1), 0);
    document.querySelectorAll('.cart-badge').forEach(badge => {
        badge.textContent = totalQty;
        badge.style.display = totalQty > 0 ? 'flex' : 'none';
    });
}

function addToCart(productId, title, price, image) {
    let cart = getCart();
    const existing = cart.find(item => item.id == productId);
    if (existing) {
        existing.qty += 1;
    } else {
        cart.push({
            id: productId,
            title: title,
            price: parseFloat(price),
            image: image,
            qty: 1
        });
    }
    saveCart(cart);
    showToast(`"${title.substring(0, 25)}..." added to cart!`, 'success');
}

function removeFromCart(productId) {
    let cart = getCart().filter(item => item.id != productId);
    saveCart(cart);
    renderCartDrawer();
}

function updateCartItemQty(productId, delta) {
    let cart = getCart();
    const item = cart.find(i => i.id == productId);
    if (item) {
        item.qty += delta;
        if (item.qty <= 0) {
            cart = cart.filter(i => i.id != productId);
        }
        saveCart(cart);
        renderCartDrawer();
    }
}

function initCart() {
    updateCartCount();
    
    // Attach event listeners to Add to Cart buttons
    document.querySelectorAll('.btn-add-cart').forEach(btn => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            const id = btn.getAttribute('data-id');
            const title = btn.getAttribute('data-title');
            const price = btn.getAttribute('data-price');
            const image = btn.getAttribute('data-image');
            addToCart(id, title, price, image);
        });
    });

    // Cart Drawer Toggle
    const cartTrigger = document.getElementById('cart-drawer-trigger');
    if (cartTrigger) {
        cartTrigger.addEventListener('click', (e) => {
            e.preventDefault();
            openCartDrawer();
        });
    }
}

function openCartDrawer() {
    const modal = document.getElementById('cartModal');
    if (modal) {
        renderCartDrawer();
        modal.classList.add('active');
    }
}

function renderCartDrawer() {
    const container = document.getElementById('cart-items-container');
    const totalEl = document.getElementById('cart-total-display');
    const checkoutBtn = document.getElementById('cart-checkout-whatsapp');
    if (!container) return;

    const cart = getCart();
    if (cart.length === 0) {
        container.innerHTML = `
            <div style="text-align:center; padding: 40px 20px; color: #64748b;">
                <i class="bi bi-cart-x" style="font-size: 48px; color: #cbd5e1; display: block; margin-bottom: 10px;"></i>
                <h4 style="font-weight: 700; color: #1e293b;">Your cart is currently empty</h4>
                <p style="font-size: 13px; margin-top: 4px;">Explore our laptops and accessories to add items.</p>
                <a href="shop.php" class="btn-primary-hero" style="margin-top: 16px; display: inline-flex; padding: 8px 18px; font-size: 13px;">Browse Store</a>
            </div>
        `;
        if (totalEl) totalEl.textContent = 'KSh 0.00';
        if (checkoutBtn) checkoutBtn.style.display = 'none';
        return;
    }

    let total = 0;
    let html = '<div style="display: flex; flex-direction: column; gap: 12px;">';
    
    cart.forEach(item => {
        const subtotal = item.price * item.qty;
        total += subtotal;
        html += `
            <div style="display: flex; align-items: center; justify-content: space-between; padding: 10px; border: 1px solid #e2e8f0; border-radius: 8px; gap: 12px;">
                <img src="${item.image}" alt="${item.title}" style="width: 50px; height: 50px; object-fit: contain; border-radius: 4px; background: #f8fafc;">
                <div style="flex: 1; min-width: 0;">
                    <h5 style="font-size: 13px; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; margin-bottom: 4px;">${item.title}</h5>
                    <div style="font-size: 12px; color: #f68b1e; font-weight: 700;">KSh ${item.price.toLocaleString()}</div>
                </div>
                <div style="display: flex; align-items: center; gap: 6px;">
                    <button onclick="updateCartItemQty(${item.id}, -1)" style="width: 24px; height: 24px; border: 1px solid #cbd5e1; background: #fff; border-radius: 4px; cursor: pointer; font-weight: 700;">-</button>
                    <span style="font-size: 13px; font-weight: 700; width: 18px; text-align: center;">${item.qty}</span>
                    <button onclick="updateCartItemQty(${item.id}, 1)" style="width: 24px; height: 24px; border: 1px solid #cbd5e1; background: #fff; border-radius: 4px; cursor: pointer; font-weight: 700;">+</button>
                </div>
                <button onclick="removeFromCart(${item.id})" style="border: none; background: none; color: #ef4444; cursor: pointer; font-size: 16px; padding: 4px;" title="Remove">
                    <i class="bi bi-trash"></i>
                </button>
            </div>
        `;
    });
    html += '</div>';

    container.innerHTML = html;
    if (totalEl) totalEl.textContent = 'KSh ' + total.toLocaleString('en-US', { minimumFractionDigits: 2 });
    
    if (checkoutBtn) {
        checkoutBtn.style.display = 'flex';
        // Build WhatsApp text for the entire cart
        const whatsappNumber = checkoutBtn.getAttribute('data-phone') || '254712345678';
        let msg = `Hello Lubcan Technologies! 👋\nI would like to place an order for the following items:\n\n`;
        cart.forEach((i, idx) => {
            msg += `${idx + 1}. *${i.title}*\n   Qty: ${i.qty} x KSh ${i.price.toLocaleString()} = KSh ${(i.price * i.qty).toLocaleString()}\n`;
        });
        msg += `\n*Grand Total: KSh ${total.toLocaleString()}*\n\nPlease let me know about availability and payment/delivery details.`;
        checkoutBtn.href = `https://wa.me/${whatsappNumber.replace(/[^0-9]/g, '')}?text=${encodeURIComponent(msg)}`;
    }
}

/* ----------------- Modals Management ----------------- */
function initModals() {
    document.querySelectorAll('[data-modal-target]').forEach(trigger => {
        trigger.addEventListener('click', (e) => {
            e.preventDefault();
            const targetId = trigger.getAttribute('data-modal-target');
            const targetModal = document.getElementById(targetId);
            if (targetModal) {
                targetModal.classList.add('active');
            }
        });
    });

    document.querySelectorAll('.modal-close-btn, [data-modal-close]').forEach(closeBtn => {
        closeBtn.addEventListener('click', () => {
            document.querySelectorAll('.modal-overlay').forEach(m => m.classList.remove('active'));
        });
    });

    document.querySelectorAll('.modal-overlay').forEach(overlay => {
        overlay.addEventListener('click', (e) => {
            if (e.target === overlay) {
                overlay.classList.remove('active');
            }
        });
    });
}

/* ----------------- Live Repair Status Lookup ----------------- */
function initRepairTracker() {
    const trackForm = document.getElementById('repair-track-form');
    if (!trackForm) return;

    trackForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const ticketInput = document.getElementById('track-ticket-input');
        const resultContainer = document.getElementById('track-result-box');
        if (!ticketInput || !resultContainer) return;

        const ticket = ticketInput.value.trim();
        if (!ticket) return;

        resultContainer.innerHTML = '<div style="text-align:center; padding: 20px;"><i class="bi bi-arrow-repeat spin" style="font-size: 24px; color: #2563eb;"></i><p style="margin-top: 8px;">Searching repair database...</p></div>';

        try {
            const res = await fetch(`track-repair.php?action=lookup&ticket=${encodeURIComponent(ticket)}`);
            const data = await res.json();

            if (data.success && data.repair) {
                const rep = data.repair;
                resultContainer.innerHTML = `
                    <div style="background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 10px; padding: 18px; margin-top: 14px;">
                        <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #e2e8f0; padding-bottom: 10px; margin-bottom: 12px;">
                            <div>
                                <span style="font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase;">Ticket #</span>
                                <div style="font-weight: 800; color: #1e3a8a; font-size: 16px;">${rep.ticket_no}</div>
                            </div>
                            <div>
                                ${data.statusBadge}
                            </div>
                        </div>

                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; font-size: 13px; margin-bottom: 12px;">
                            <div><strong style="color:#64748b;">Device:</strong> ${rep.device_brand} ${rep.device_model || ''}</div>
                            <div><strong style="color:#64748b;">Issue:</strong> ${rep.issue_description}</div>
                            <div><strong style="color:#64748b;">Received:</strong> ${rep.received_date}</div>
                            <div><strong style="color:#64748b;">Technician:</strong> ${rep.technician_name || 'Assigned Lead Tech'}</div>
                        </div>

                        <div style="background: #fff; padding: 12px; border-radius: 6px; border: 1px solid #e2e8f0; font-size: 13px;">
                            <div style="color: #475569; margin-bottom: 4px;"><strong>Diagnosis & Progress Notes:</strong></div>
                            <p style="color: #1e293b; margin: 0;">${rep.diagnostic_notes || 'Device is undergoing technical hardware testing.'}</p>
                        </div>

                        <div style="margin-top: 14px; display: flex; justify-content: space-between; align-items: center; font-size: 13px; padding-top: 10px; border-top: 1px solid #e2e8f0;">
                            <div>Est. Total: <strong>KSh ${parseFloat(rep.estimated_cost).toLocaleString()}</strong></div>
                            <div style="color: #15803d;">Paid: <strong>KSh ${parseFloat(rep.advance_paid).toLocaleString()}</strong></div>
                            <div style="color: #b91c1c;">Balance: <strong>KSh ${(parseFloat(rep.estimated_cost) - parseFloat(rep.advance_paid)).toLocaleString()}</strong></div>
                        </div>
                    </div>
                `;
            } else {
                resultContainer.innerHTML = `
                    <div style="background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 14px; border-radius: 8px; margin-top: 14px; text-align: center;">
                        <i class="bi bi-exclamation-triangle" style="font-size: 20px; display: block; margin-bottom: 6px;"></i>
                        <strong>Ticket "${ticket}" not found!</strong>
                        <p style="font-size: 12px; margin-top: 4px;">Please check your repair receipt or contact our support team on WhatsApp.</p>
                    </div>
                `;
            }
        } catch (err) {
            resultContainer.innerHTML = '<div style="color: red; padding: 10px; text-align: center;">Failed to connect to tracker.</div>';
        }
    });
}

/* ----------------- Interactive Repair Diagnostic Estimator ----------------- */
function initRepairCalculator() {
    const calcDevice = document.getElementById('calc-device-type');
    const calcIssue = document.getElementById('calc-issue-type');
    const calcEstimate = document.getElementById('calc-estimate-result');

    if (!calcDevice || !calcIssue || !calcEstimate) return;

    const priceMatrix = {
        'laptop-screen': 'KSh 4,500 - 7,500 (FHD IPS screen replacement + Free installation)',
        'laptop-battery': 'KSh 3,500 - 6,500 (Genuine OEM replacement battery with 6mo warranty)',
        'laptop-keyboard': 'KSh 2,500 - 4,500 (Original backlit keyboard replacement)',
        'laptop-motherboard': 'KSh 5,000 - 12,000 (Chip-level BGA/MOSFET repair & power rails)',
        'laptop-liquid': 'KSh 4,500 - 9,500 (Ultrasonic bath, corrosion cleanup & component repair)',
        'laptop-upgrade': 'KSh 3,500 - 8,500 (SSD + RAM speed upgrade + OS optimization)',
        
        'macbook-screen': 'KSh 18,000 - 32,000 (Original Apple Retina display assembly)',
        'macbook-battery': 'KSh 7,500 - 14,000 (Genuine battery replacement with cycle calibration)',
        'macbook-motherboard': 'KSh 12,000 - 22,000 (Logic board micro-soldering & power IC repair)',
        'macbook-liquid': 'KSh 9,000 - 18,000 (Logic board corrosion treatment & sensor repair)',

        'desktop-psu': 'KSh 3,000 - 6,500 (Power supply replacement 500W-750W)',
        'desktop-gpu': 'KSh 4,500 - 9,000 (GPU thermal pad refresh & diagnostic)',
        'desktop-os': 'KSh 1,500 - 2,500 (Windows 11 / Linux Pro + driver & antivirus setup)'
    };

    function updateEstimate() {
        const device = calcDevice.value;
        const issue = calcIssue.value;
        const key = `${device}-${issue}`;
        const estimate = priceMatrix[key] || 'KSh 2,500 - 6,500 (Free in-shop diagnostics required)';
        calcEstimate.innerHTML = `<i class="bi bi-tag-fill me-1 text-warning"></i> <strong>Estimated Range:</strong> ${estimate}`;
    }

    calcDevice.addEventListener('change', updateEstimate);
    calcIssue.addEventListener('change', updateEstimate);
}

/* ----------------- Toast Notification ----------------- */
function showToast(message, type = 'info') {
    let container = document.getElementById('toast-container');
    if (!container) {
        container = document.createElement('div');
        container.id = 'toast-container';
        container.style.cssText = 'position: fixed; bottom: 20px; right: 20px; z-index: 9999; display: flex; flex-direction: column; gap: 10px;';
        document.body.appendChild(container);
    }

    const toast = document.createElement('div');
    const bg = type === 'success' ? '#10b981' : (type === 'error' ? '#ef4444' : '#2563eb');
    toast.style.cssText = `background: ${bg}; color: #fff; padding: 12px 18px; border-radius: 8px; font-size: 13.5px; font-weight: 600; box-shadow: 0 10px 20px rgba(0,0,0,0.15); display: flex; align-items: center; gap: 10px; opacity: 0; transform: translateY(10px); transition: all 0.25s ease;`;
    toast.innerHTML = `<i class="bi bi-check-circle-fill"></i> <span>${message}</span>`;
    
    container.appendChild(toast);
    setTimeout(() => {
        toast.style.opacity = '1';
        toast.style.transform = 'translateY(0)';
    }, 10);

    setTimeout(() => {
        toast.style.opacity = '0';
        toast.style.transform = 'translateY(10px)';
        setTimeout(() => toast.remove(), 300);
    }, 3000);
}
