<?php
/**
 * Lubcan Technologies - Reseller Logout
 */
require_once __DIR__ . '/config/functions.php';

unset($_SESSION['reseller_logged_in']);
unset($_SESSION['reseller_id']);
unset($_SESSION['reseller_name']);
unset($_SESSION['reseller_business']);
unset($_SESSION['reseller_phone']);
unset($_SESSION['reseller_email']);

header('Location: reseller-login.php?msg=You have been successfully signed out of the Wholesaler Portal.');
exit;
