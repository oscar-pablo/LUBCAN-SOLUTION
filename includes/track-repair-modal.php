<!-- Track Repair Ticket Modal -->
<div class="modal-overlay" id="trackRepairModal">
    <div class="modal-box">
        <div class="modal-header">
            <h3><i class="bi bi-search text-primary"></i> Track Your Repair Status</h3>
            <button class="modal-close-btn" type="button"><i class="bi bi-x"></i></button>
        </div>
        <div class="modal-body">
            <form id="repair-track-form">
                <div class="form-group">
                    <label class="form-label">Enter Repair Ticket Number</label>
                    <div style="display: flex; gap: 8px;">
                        <input type="text" id="track-ticket-input" class="form-control" placeholder="e.g. LUB-REP-1001" style="font-weight: 700; text-transform: uppercase;" required>
                        <button type="submit" class="btn-primary-hero" style="border:none; cursor:pointer; padding: 0 18px; white-space:nowrap;">
                            <i class="bi bi-search"></i> Check
                        </button>
                    </div>
                    <small style="color: #64748b; font-size: 11.5px; margin-top: 4px; display: block;">
                        Your ticket number is located on your repair receipt or WhatsApp message (e.g. LUB-REP-XXXX).
                    </small>
                </div>
            </form>

            <div id="track-result-box"></div>
        </div>
    </div>
</div>
