<!-- Book a Repair Modal -->
<div class="modal-overlay" id="bookRepairModal">
    <div class="modal-box">
        <div class="modal-header">
            <h3><i class="bi bi-tools text-primary"></i> Book a Repair / Request Diagnosis</h3>
            <button class="modal-close-btn" type="button"><i class="bi bi-x"></i></button>
        </div>
        <form action="repairs.php?action=submit_booking" method="POST" id="modal-repair-form">
            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Your Full Name *</label>
                        <input type="text" name="customer_name" class="form-control" placeholder="e.g. John Kamau" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Phone / WhatsApp *</label>
                        <input type="text" name="customer_phone" class="form-control" placeholder="e.g. +254 712 345 678" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Device Type *</label>
                        <select name="device_type" class="form-control" required>
                            <option value="Laptop">Laptop (Windows / Linux)</option>
                            <option value="MacBook / iMac">MacBook / iMac (Apple)</option>
                            <option value="Desktop Computer">Desktop Computer / PC Tower</option>
                            <option value="Monitor / Display">Monitor / Screen</option>
                            <option value="Accessories / Component">Accessories / Motherboard</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Brand & Model *</label>
                        <input type="text" name="device_brand" class="form-control" placeholder="e.g. HP EliteBook 840 G5 / Dell XPS" required>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Describe the Issue / Problem *</label>
                    <textarea name="issue_description" class="form-control" rows="3" placeholder="e.g. Broken screen, won't turn on, liquid spill, slow performance, battery not holding charge..." required></textarea>
                </div>

                <div style="background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 8px; padding: 12px; font-size: 12.5px; color: #1e40af;">
                    <i class="bi bi-info-circle-fill me-1"></i>
                    <strong>Free In-Shop Diagnosis:</strong> Bring your device to our shop or request a courier pickup. You will receive an instant Tracking Ticket ID.
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-admin btn-admin-outline" data-modal-close>Cancel</button>
                <button type="submit" class="btn-primary-hero" style="border:none; cursor:pointer;">Submit Repair Request</button>
            </div>
        </form>
    </div>
</div>
