<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/email_functions.php';

// Set error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Set maximum execution time to 5 minutes
set_time_limit(300);

// Log start of processing
error_log("Starting email queue processing at " . date('Y-m-d H:i:s'));

try {
    // Process the email queue
    $result = processEmailQueue();
    
    // Log results
    error_log("Email queue processing completed. Processed: " . $result['processed'] . 
              ", Sent: " . $result['sent'] . 
              ", Failed: " . $result['failed']);
} catch (Exception $e) {
    error_log("Error processing email queue: " . $e->getMessage());
    exit(1);
}

exit(0); 