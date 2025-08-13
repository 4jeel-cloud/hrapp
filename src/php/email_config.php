<?php
// Function to safely define constants if not already defined
function defineIfNotDefined($name, $value) {
    if (!defined($name)) {
        define($name, $value);
    }
}

// Gmail SMTP Settings
defineIfNotDefined('SMTP_SERVER', 'smtp.gmail.com');
defineIfNotDefined('SMTP_HOST', 'smtp.gmail.com');
defineIfNotDefined('SMTP_PORT', 587);
defineIfNotDefined('SMTP_USERNAME', 'carwash20277@gmail.com');
defineIfNotDefined('SMTP_PASSWORD', 'ogjh pvwh figk knxs');
defineIfNotDefined('SMTP_FROM_EMAIL', 'carwash20277@gmail.com');
defineIfNotDefined('SMTP_FROM_NAME', 'HR System');

// Debug settings - Enable detailed debugging
defineIfNotDefined('SMTP_DEBUG', 2);  // Set to 2 for detailed debug output
defineIfNotDefined('SMTP_VERIFY_PEER', false);
defineIfNotDefined('SMTP_VERIFY_PEER_NAME', false);
defineIfNotDefined('SMTP_ALLOW_SELF_SIGNED', true);

// Admin settings
defineIfNotDefined('ADMIN_ACCESS_CODE', 'ADMIN123');
defineIfNotDefined('ADMIN_NAME', 'HR System');

// Email sending preference
defineIfNotDefined('EMAIL_METHOD', 'smtp');  // Options: 'smtp', 'mail', 'sendmail'

// Additional SMTP settings
defineIfNotDefined('SMTP_TIMEOUT', 30);  // Increase timeout to 30 seconds
defineIfNotDefined('SMTP_KEEPALIVE', true);
?> 