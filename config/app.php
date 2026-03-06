<?php
/**
 * Application Configuration
 * Vybare ERP System
 */

define('APP_NAME', 'Vybare ERP');
define('APP_VERSION', '1.0.0');
define('BASE_URL', getenv('BASE_URL') ?: '/');
define('ITEMS_PER_PAGE', 25);
define('DATE_FORMAT', 'Y-m-d');
define('CURRENCY_SYMBOL', '₹');
define('DECIMAL_PLACES', 2);

// Session configuration
ini_set('session.cookie_httponly', 1);
ini_set('session.use_strict_mode', 1);
ini_set('session.cookie_samesite', 'Strict');

// Timezone
date_default_timezone_set('Asia/Kolkata');

// Error reporting (disable in production)
if (getenv('APP_ENV') === 'production') {
    error_reporting(0);
    ini_set('display_errors', 0);
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
}
