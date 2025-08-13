<?php
// Include email configuration
require_once '../email_config.php';
require_once '../config.php';

// ... existing code ...

// Use email configuration constants
define('ADMIN_EMAIL', SMTP_FROM_EMAIL);
define('ADMIN_NAME', SMTP_FROM_NAME);

// ... existing code ... 