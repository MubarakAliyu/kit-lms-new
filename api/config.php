<?php
// Configuration File for LMS API

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'api_db');

// JWT Configuration
define('JWT_SECRET', 'lms_secret_key_1234567890_change_me_in_production');
define('JWT_EXPIRY_SECONDS', 86400); // 24 hours
?>
