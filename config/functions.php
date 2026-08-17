<?php
/**
 * Lubcan Technologies - Core Helper Functions
 */

require_once __DIR__ . '/db.php';

/**
 * Fetch all site settings into key-value array
 */
function getSettings() {
    static $settings = null;
    if ($settings === null) {
        $db = getDBConnection();
        try {
            $stmt = $db->query("SELECT setting_key, setting_value FROM site_settings");
            $settings = [];
            while ($row = $stmt->fetch()) {
                $settings[$row['setting_key']] = $row['setting_value'];
            }
        } catch (Exception $e) {
            $settings = [];
        }
    }
    return $settings;
}

/**
 * Get individual setting with fallback
 */
function getSetting($key, $default = '') {
    $settings = getSettings();
    return $settings[$key] ?? $default;
}

/**
 * Format currency with symbol
 */
function formatCurrency($amount) {
    $symbol = getSetting('currency_symbol', 'KSh');
    return $symbol . ' ' . number_format((float)$amount, 2);
}

/**
 * Format compact currency (no decimals if zero)
 */
function formatPrice($amount) {
    $symbol = getSetting('currency_symbol', 'KSh');
    return $symbol . ' ' . number_format((float)$amount, 0);
}

/**
 * Generate Stock Badge HTML
 */
function getStockBadge($stockQty, $minAlert = 2) {
    if ($stockQty <= 0) {
        return '<span class="badge badge-danger"><i class="bi bi-x-circle me-1"></i>Out of Stock</span>';
    } elseif ($stockQty <= $minAlert) {
        return '<span class="badge badge-warning text-dark"><i class="bi bi-lightning-fill me-1"></i>Only ' . (int)$stockQty . ' left in stock!</span>';
    } else {
        return '<span class="badge badge-success"><i class="bi bi-check-circle me-1"></i>In Stock (' . (int)$stockQty . ')</span>';
    }
}

/**
 * Generate Condition Badge HTML
 */
function getConditionBadge($condition) {
    switch ($condition) {
        case 'Brand New':
            return '<span class="badge badge-info"><i class="bi bi-stars me-1"></i>Brand New</span>';
        case 'Refurbished':
            return '<span class="badge badge-primary"><i class="bi bi-shield-check me-1"></i>Ex-UK Refurbished</span>';
        case 'Open Box':
            return '<span class="badge badge-secondary"><i class="bi bi-box-seam me-1"></i>Open Box</span>';
        case 'Tested Working':
            return '<span class="badge badge-teal"><i class="bi bi-cpu me-1"></i>Tested & Certified</span>';
        default:
            return '<span class="badge badge-light text-dark">' . htmlspecialchars($condition) . '</span>';
    }
}

/**
 * Generate Repair Status Badge HTML
 */
function getRepairStatusBadge($status) {
    switch ($status) {
        case 'Received':
            return '<span class="badge bg-secondary"><i class="bi bi-inbox me-1"></i>Received</span>';
        case 'Diagnosing':
            return '<span class="badge bg-info text-dark"><i class="bi bi-search me-1"></i>Diagnosing</span>';
        case 'In Progress':
            return '<span class="badge bg-warning text-dark"><i class="bi bi-gear-wide-connected spin me-1"></i>In Progress</span>';
        case 'Waiting for Parts':
            return '<span class="badge bg-dark"><i class="bi bi-clock-history me-1"></i>Waiting for Parts</span>';
        case 'Ready for Pickup':
            return '<span class="badge bg-primary pulse"><i class="bi bi-bell-fill me-1"></i>Ready for Pickup</span>';
        case 'Delivered / Completed':
            return '<span class="badge bg-success"><i class="bi bi-check2-circle me-1"></i>Delivered</span>';
        case 'Cancelled':
            return '<span class="badge bg-danger"><i class="bi bi-slash-circle me-1"></i>Cancelled</span>';
        default:
            return '<span class="badge bg-light text-dark">' . htmlspecialchars($status) . '</span>';
    }
}

/**
 * Generate Credit Order Status Badge
 */
function getCreditStatusBadge($status) {
    switch ($status) {
        case 'Pending':
            return '<span class="badge bg-danger"><i class="bi bi-clock-fill me-1"></i>Unpaid (Pending)</span>';
        case 'Partially Paid':
            return '<span class="badge bg-warning text-dark"><i class="bi bi-pie-chart-fill me-1"></i>Partially Paid</span>';
        case 'Fully Paid':
            return '<span class="badge bg-success"><i class="bi bi-check-all me-1"></i>Fully Cleared</span>';
        case 'Overdue':
            return '<span class="badge bg-danger pulse"><i class="bi bi-exclamation-triangle-fill me-1"></i>Overdue</span>';
        default:
            return '<span class="badge bg-secondary">' . htmlspecialchars($status) . '</span>';
    }
}

/**
 * Admin Authentication Checks
 */
function isAdminLoggedIn() {
    return isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true && !empty($_SESSION['admin_user_id']);
}

function requireAdmin() {
    if (!isAdminLoggedIn()) {
        header('Location: login.php?msg=Please login to access the dashboard');
        exit;
    }
}

/**
 * Reseller / Wholesaler Status Badge
 */
function getResellerStatusBadge($status) {
    switch ($status) {
        case 'active':
            return '<span class="badge badge-success"><i class="bi bi-check-circle-fill me-1"></i>Approved Partner</span>';
        case 'pending':
            return '<span class="badge badge-warning text-dark"><i class="bi bi-hourglass-split me-1"></i>Pending Review</span>';
        case 'suspended':
            return '<span class="badge badge-danger"><i class="bi bi-slash-circle-fill me-1"></i>Access Revoked</span>';
        case 'rejected':
            return '<span class="badge badge-secondary"><i class="bi bi-x-circle-fill me-1"></i>Application Rejected</span>';
        default:
            return '<span class="badge badge-light">' . htmlspecialchars($status) . '</span>';
    }
}

/**
 * Reseller Authentication Checks
 */
function isResellerLoggedIn() {
    return isset($_SESSION['reseller_logged_in']) && $_SESSION['reseller_logged_in'] === true && !empty($_SESSION['reseller_id']);
}

function requireReseller() {
    if (!isResellerLoggedIn()) {
        header('Location: reseller-login.php?msg=Please sign in to access your wholesale portal');
        exit;
    }
}

/**
 * Sanitize strings
 */
function sanitizeInput($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

/**
 * Generate URL Slug
 */
function generateSlug($text) {
    $text = preg_replace('~[^\pL\d]+~u', '-', $text);
    $text = iconv('utf-8', 'us-ascii//TRANSLIT', $text);
    $text = preg_replace('~[^-\w]+~', '', $text);
    $text = trim($text, '-');
    $text = preg_replace('~-+~', '-', $text);
    $text = strtolower($text);
    return empty($text) ? 'item-' . time() : $text;
}

/**
 * Generate Unique Ticket Number for Repairs
 */
function generateRepairTicket() {
    return 'LUB-REP-' . strtoupper(substr(uniqid(), -5)) . rand(10, 99);
}

/**
 * Generate Unique Order/Invoice Number for Resellers
 */
function generateCreditOrderNumber() {
    return 'LUB-CR-' . date('Ymd') . '-' . rand(100, 999);
}

/**
 * Generate Unique Sales Receipt Number
 */
function generateReceiptNumber() {
    return 'LUB-RCP-' . date('Ymd') . '-' . rand(1000, 9999);
}

/**
 * Build WhatsApp click to chat URL
 */
function buildWhatsAppUrl($phone, $message) {
    $cleanPhone = preg_replace('/[^0-9]/', '', $phone);
    return "https://wa.me/" . $cleanPhone . "?text=" . urlencode($message);
}

/**
 * Handle Single/Multiple Image Upload
 */
function handleImageUpload($file, $targetDir = '../uploads/products/') {
    if (!isset($file['name']) || empty($file['name']) || $file['error'] !== UPLOAD_ERR_OK) {
        return null;
    }

    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0777, true);
    }

    $allowedExts = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    $fileInfo = pathinfo($file['name']);
    $extension = strtolower($fileInfo['extension'] ?? '');

    if (!in_array($extension, $allowedExts)) {
        return null;
    }

    $newFilename = 'prod_' . time() . '_' . rand(1000, 9999) . '.' . $extension;
    $destination = rtrim($targetDir, '/') . '/' . $newFilename;

    if (move_uploaded_file($file['tmp_name'], $destination)) {
        // Return relative web path
        return 'uploads/products/' . $newFilename;
    }

    return null;
}
