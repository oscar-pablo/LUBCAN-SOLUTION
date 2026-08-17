<?php
/**
 * Lubcan Technologies - Frontend Footer
 */
$phone = getSetting('contact_phone', '+254 712 345 678');
$altPhone = getSetting('contact_phone_alt', '+254 798 765 432');
$email = getSetting('contact_email', 'sales@lubcantechnologies.com');
$whatsapp = getSetting('whatsapp_number', '+254712345678');
$address = getSetting('store_address', 'Shop #14, Digital Tech Plaza, Kimathi Street, Nairobi');
$workingHours = getSetting('working_hours', 'Mon - Sat: 8:00 AM - 7:00 PM');
$repairGuarantee = getSetting('repair_guarantee', '90 Days Warranty on all Hardware Repairs');
?>

<!-- Main Footer -->
<footer class="main-footer">
    <div class="container">
        <div class="footer-grid">
            <!-- Brand Column -->
            <div class="footer-brand">
                <div class="brand-logo" style="color: #fff; margin-bottom: 14px;">
                    <div class="logo-icon"><i class="bi bi-cpu-fill"></i></div>
                    <div>LUBCAN <span class="accent" style="color: #f97316;">TECH</span></div>
                </div>
                <p>
                    Lubcan Technologies is your trusted technology and repair partner. We supply top-tier refurbished and brand new laptops, genuine computer accessories, and provide professional chip-level repairs with warranty.
                </p>
                <div style="background: rgba(255,255,255,0.05); padding: 12px; border-radius: 8px; border: 1px solid rgba(255,255,255,0.1); font-size: 12.5px;">
                    <i class="bi bi-shield-fill-check text-warning me-1"></i>
                    <strong>Quality Assurance:</strong> <?= htmlspecialchars($repairGuarantee) ?>
                </div>
            </div>

            <!-- Quick Links -->
            <div>
                <h4 class="footer-title">Store Navigation</h4>
                <ul class="footer-links">
                    <li><a href="index.php"><i class="bi bi-chevron-right me-1"></i> Home</a></li>
                    <li><a href="shop.php"><i class="bi bi-chevron-right me-1"></i> Shop All Products</a></li>
                    <li><a href="shop.php?category=laptops-ultrabooks"><i class="bi bi-chevron-right me-1"></i> Laptops & Ultrabooks</a></li>
                    <li><a href="shop.php?category=accessories"><i class="bi bi-chevron-right me-1"></i> Accessories & Chargers</a></li>
                    <li><a href="shop.php?category=storage-ram"><i class="bi bi-chevron-right me-1"></i> NVMe SSD & RAM</a></li>
                    <li><a href="repairs.php"><i class="bi bi-chevron-right me-1"></i> Repair Services Hub</a></li>
                    <li><a href="resellers.php"><i class="bi bi-chevron-right me-1"></i> Resellers / Wholesale</a></li>
                </ul>
            </div>

            <!-- Customer Care & Services -->
            <div>
                <h4 class="footer-title">Customer Care</h4>
                <ul class="footer-links">
                    <li><a href="#" data-modal-target="trackRepairModal"><i class="bi bi-chevron-right me-1"></i> Track Repair Ticket</a></li>
                    <li><a href="#" data-modal-target="bookRepairModal"><i class="bi bi-chevron-right me-1"></i> Request Diagnostic</a></li>
                    <li><a href="resellers.php"><i class="bi bi-chevron-right me-1"></i> Wholesale Credit Terms</a></li>
                    <li><a href="admin/login.php"><i class="bi bi-chevron-right me-1"></i> Staff / Admin Portal</a></li>
                </ul>
                <div style="margin-top: 20px;">
                    <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', $whatsapp) ?>?text=<?= urlencode('Hello Lubcan Tech, I need assistance with product availability.') ?>" target="_blank" class="btn-whatsapp-order" style="padding: 10px 14px; width: 100%; justify-content: center; font-size: 13px;">
                        <i class="bi bi-whatsapp"></i> Chat on WhatsApp
                    </a>
                </div>
            </div>

            <!-- Contact & Location -->
            <div>
                <h4 class="footer-title">Contact & Shop Location</h4>
                <div class="footer-contact-item">
                    <i class="bi bi-geo-alt-fill"></i>
                    <div><?= htmlspecialchars($address) ?></div>
                </div>
                <div class="footer-contact-item">
                    <i class="bi bi-telephone-fill"></i>
                    <div>
                        <a href="tel:<?= preg_replace('/[^0-9+]/', '', $phone) ?>" style="display:block;"><?= htmlspecialchars($phone) ?></a>
                        <a href="tel:<?= preg_replace('/[^0-9+]/', '', $altPhone) ?>"><?= htmlspecialchars($altPhone) ?></a>
                    </div>
                </div>
                <div class="footer-contact-item">
                    <i class="bi bi-envelope-fill"></i>
                    <div><a href="mailto:<?= htmlspecialchars($email) ?>"><?= htmlspecialchars($email) ?></a></div>
                </div>
                <div class="footer-contact-item">
                    <i class="bi bi-clock-fill"></i>
                    <div><?= htmlspecialchars($workingHours) ?></div>
                </div>
            </div>
        </div>

        <div class="footer-bottom">
            <p>&copy; <?= date('Y') ?> <strong>Lubcan Technologies</strong>. All Rights Reserved. Designed for High Performance Computing & Repairs.</p>
        </div>
    </div>
</footer>

<!-- Shopping Cart Modal Drawer -->
<div class="modal-overlay" id="cartModal">
    <div class="modal-box" style="max-width: 500px;">
        <div class="modal-header">
            <h3><i class="bi bi-cart3 text-primary"></i> Shopping Cart & Inquiry</h3>
            <button class="modal-close-btn" type="button"><i class="bi bi-x"></i></button>
        </div>
        <div class="modal-body" style="padding: 16px;">
            <div id="cart-items-container">
                <!-- Dynamically populated by JS -->
            </div>
            
            <div style="margin-top: 20px; padding-top: 16px; border-top: 2px dashed #cbd5e1; display: flex; justify-content: space-between; align-items: baseline;">
                <span style="font-size: 15px; font-weight: 700; color: #1e293b;">Total Amount:</span>
                <span id="cart-total-display" style="font-size: 20px; font-weight: 800; color: #f68b1e;">KSh 0.00</span>
            </div>
        </div>
        <div class="modal-footer" style="flex-direction: column; gap: 8px;">
            <a href="#" id="cart-checkout-whatsapp" data-phone="<?= htmlspecialchars($whatsapp) ?>" class="btn-whatsapp-order" style="width: 100%; padding: 12px; font-size: 14px; justify-content: center; display: none;">
                <i class="bi bi-whatsapp"></i> Send Order via WhatsApp
            </a>
            <button type="button" class="btn-admin btn-admin-outline" data-modal-close style="width: 100%; justify-content: center;">Continue Shopping</button>
        </div>
    </div>
</div>

<!-- Included Modals -->
<?php include __DIR__ . '/repair-modal.php'; ?>
<?php include __DIR__ . '/track-repair-modal.php'; ?>

<!-- Main JavaScript -->
<script src="assets/js/main.js"></script>
</body>
</html>
