<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/dbcon.php';
require_once __DIR__ . '/../send_email.php';

/**
 * Send application confirmation email to candidate
 */
function sendApplicationConfirmationEmail($candidate_email, $job_title) {
    $subject = "Application Received - $job_title";
    
    $htmlMessage = "
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset='UTF-8'>
        <meta name='viewport' content='width=device-width, initial-scale=1.0'>
        <title>Application Received</title>
        <style>
            body {
                font-family: Arial, sans-serif;
                line-height: 1.6;
                color: #333;
                max-width: 600px;
                margin: 0 auto;
                padding: 20px;
            }
            .header {
                background-color: #0056b3;
                color: white;
                padding: 20px;
                text-align: center;
                border-radius: 5px 5px 0 0;
            }
            .content {
                padding: 20px;
                background-color: #f9f9f9;
                border: 1px solid #ddd;
                border-radius: 0 0 5px 5px;
            }
            .footer {
                text-align: center;
                margin-top: 20px;
                font-size: 12px;
                color: #777;
            }
            .button {
                display: inline-block;
                background-color: #0056b3;
                color: white;
                padding: 10px 20px;
                text-decoration: none;
                border-radius: 5px;
                margin: 20px 0;
            }
            .highlight {
                color: #0056b3;
                font-weight: bold;
            }
        </style>
    </head>
    <body>
        <div class='header'>
            <h1>Application Received</h1>
        </div>
        <div class='content'>
            <p>Dear Candidate,</p>
            
            <p>Thank you for your application for the position of <span class='highlight'>$job_title</span>.</p>
            
            <p>We have received your application and our team will review it carefully. We appreciate your interest in joining our organization.</p>
            
            <p>You can track your application status in your dashboard.</p>
            
            <div style='text-align: center;'>
                <a href='http://localhost/hrapp/src/php/candidate/my_applications.php' class='button'>View My Applications</a>
            </div>
            
            <p>If you have any questions, please don't hesitate to contact our HR team.</p>
            
            <p>Best regards,<br>The HR Team</p>
        </div>
        <div class='footer'>
            <p>This is an automated message, please do not reply to this email.</p>
            <p>&copy; " . date('Y') . " HRFlow. All rights reserved.</p>
        </div>
    </body>
    </html>";
    
    $textMessage = "
    Application Received
    
    Dear Candidate,
    
    Thank you for your application for the position of $job_title.
    
    We have received your application and our team will review it carefully. We appreciate your interest in joining our organization.
    
    You can track your application status in your dashboard.
    
    If you have any questions, please don't hesitate to contact our HR team.
    
    Best regards,
    The HR Team
    
    This is an automated message, please do not reply to this email.
    © " . date('Y') . " HRFlow. All rights reserved.";
    
    $result = send_email($candidate_email, $subject, $htmlMessage, $textMessage);
    error_log("Application confirmation email " . ($result ? "sent" : "failed to send") . " to $candidate_email");
    return $result;
}

/**
 * Send ATS result email to candidate
 */
function sendATSResultEmail($candidate_email, $job_title, $ats_score, $min_ats_score, $passed) {
    $subject = $passed ? "Congratulations! You've Been Shortlisted - $job_title" : "Application Status Update - $job_title";
    
    $htmlMessage = "
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset='UTF-8'>
        <meta name='viewport' content='width=device-width, initial-scale=1.0'>
        <title>" . ($passed ? "Shortlisted" : "Application Status Update") . "</title>
        <style>
            body {
                font-family: Arial, sans-serif;
                line-height: 1.6;
                color: #333;
                max-width: 600px;
                margin: 0 auto;
                padding: 20px;
            }
            .header {
                background-color: " . ($passed ? "#28a745" : "#6c757d") . ";
                color: white;
                padding: 20px;
                text-align: center;
                border-radius: 5px 5px 0 0;
            }
            .content {
                padding: 20px;
                background-color: #f9f9f9;
                border: 1px solid #ddd;
                border-radius: 0 0 5px 5px;
            }
            .footer {
                text-align: center;
                margin-top: 20px;
                font-size: 12px;
                color: #777;
            }
            .button {
                display: inline-block;
                background-color: " . ($passed ? "#28a745" : "#6c757d") . ";
                color: white;
                padding: 10px 20px;
                text-decoration: none;
                border-radius: 5px;
                margin: 20px 0;
            }
            .highlight {
                color: " . ($passed ? "#28a745" : "#6c757d") . ";
                font-weight: bold;
            }
        </style>
    </head>
    <body>
        <div class='header'>
            <h1>" . ($passed ? "Congratulations! You've Been Shortlisted" : "Application Status Update") . "</h1>
        </div>
        <div class='content'>
            <p>Dear Candidate,</p>";
    
    if ($passed) {
        $htmlMessage .= "
            <p>We are pleased to inform you that your application for the position of <span class='highlight'>$job_title</span> has passed our initial screening process.</p>
            
            <p>You have been shortlisted for the next stage of our selection process, which includes an aptitude test.</p>
            
            <div style='text-align: center;'>
                <a href='http://localhost/hrapp/src/php/candidate/aptitude_test.php' class='button'>Take Aptitude Test</a>
            </div>
            
            <p>Please complete the aptitude test within the next 48 hours to maintain your candidacy.</p>
            
            <p>If you have any questions or need assistance, please don't hesitate to contact our HR team.</p>";
    } else {
        $htmlMessage .= "
            <p>Thank you for your application for the position of <span class='highlight'>$job_title</span>.</p>
            
            <p>After reviewing your application, we regret to inform you that we are unable to move forward with your application at this time.</p>
            
            <p>We encourage you to update your resume to better match the job requirements and apply for future opportunities that may arise.</p>
            
            <p>Thank you for your understanding.</p>";
    }
    
    $htmlMessage .= "
            <p>Best regards,<br>The HR Team</p>
        </div>
        <div class='footer'>
            <p>This is an automated message, please do not reply to this email.</p>
            <p>&copy; " . date('Y') . " HRFlow. All rights reserved.</p>
        </div>
    </body>
    </html>";
    
    $textMessage = $passed ? "
    Congratulations! You've Been Shortlisted
    
    Dear Candidate,
    
    We are pleased to inform you that your application for the position of $job_title has passed our initial screening process.
    
    You have been shortlisted for the next stage of our selection process, which includes an aptitude test.
    
    Please complete the aptitude test within the next 48 hours to maintain your candidacy.
    
    If you have any questions or need assistance, please don't hesitate to contact our HR team.
    
    Best regards,
    The HR Team
    
    This is an automated message, please do not reply to this email.
    © " . date('Y') . " HRFlow. All rights reserved." : "
    Application Status Update
    
    Dear Candidate,
    
    Thank you for your application for the position of $job_title.
    
    After reviewing your application, we regret to inform you that we are unable to move forward with your application at this time.
    
    We encourage you to update your resume to better match the job requirements and apply for future opportunities that may arise.
    
    Thank you for your understanding.
    
    Best regards,
    The HR Team
    
    This is an automated message, please do not reply to this email.
    © " . date('Y') . " HRFlow. All rights reserved.";
    
    $result = send_email($candidate_email, $subject, $htmlMessage, $textMessage);
    error_log("ATS result email " . ($result ? "sent" : "failed to send") . " to $candidate_email");
    return $result;
}

/**
 * Process the email queue and send pending emails
 * @return array Statistics about the processing
 */
function processEmailQueue() {
    global $conn;
    
    $stats = [
        'processed' => 0,
        'sent' => 0,
        'failed' => 0
    ];
    
    try {
        // Get pending emails that are scheduled to be sent
        $query = "SELECT eq.*, u.email as user_email, u.first_name, u.last_name, 
                        j.title as job_title, c.company_name
                 FROM email_queue eq
                 JOIN users u ON eq.user_id = u.id
                 LEFT JOIN job_postings j ON eq.job_id = j.id
                 LEFT JOIN companies c ON j.company_id = c.id
                 WHERE eq.status = 'pending' 
                 AND eq.scheduled_at <= NOW()
                 ORDER BY eq.scheduled_at ASC
                 LIMIT 50";
                 
        $stmt = $conn->prepare($query);
        $stmt->execute();
        $emails = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($emails as $email) {
            $stats['processed']++;
            
            try {
                // Prepare email content based on type
                $emailContent = prepareEmailContent($email);
                
                // Send the email
                $sent = sendEmail(
                    $email['user_email'],
                    $emailContent['subject'],
                    $emailContent['body']
                );
                
                if ($sent) {
                    // Update queue status to sent
                    $updateQuery = "UPDATE email_queue 
                                  SET status = 'sent', 
                                      sent_at = NOW() 
                                  WHERE id = ?";
                    $updateStmt = $conn->prepare($updateQuery);
                    $updateStmt->execute([$email['id']]);
                    
                    $stats['sent']++;
                } else {
                    throw new Exception("Failed to send email");
                }
            } catch (Exception $e) {
                // Log the error and mark as failed
                error_log("Failed to process email ID {$email['id']}: " . $e->getMessage());
                
                $updateQuery = "UPDATE email_queue 
                              SET status = 'failed' 
                              WHERE id = ?";
                $updateStmt = $conn->prepare($updateQuery);
                $updateStmt->execute([$email['id']]);
                
                $stats['failed']++;
            }
        }
        
        return $stats;
    } catch (Exception $e) {
        error_log("Error in processEmailQueue: " . $e->getMessage());
        throw $e;
    }
}

/**
 * Prepare email content based on the email type
 * @param array $emailData The email queue data
 * @return array Email subject and body
 */
function prepareEmailContent($emailData) {
    $content = [
        'subject' => '',
        'body' => ''
    ];
    
    switch ($emailData['email_type']) {
        case 'application_received':
            $content['subject'] = "Application Received - {$emailData['job_title']}";
            $content['body'] = "Dear {$emailData['first_name']},\n\n" .
                             "We have received your application for the position of {$emailData['job_title']} " .
                             "at {$emailData['company_name']}.\n\n" .
                             "We will review your application and get back to you soon.\n\n" .
                             "Best regards,\n" .
                             "HR Team";
            break;
            
        case 'application_status_update':
            $content['subject'] = "Application Status Update - {$emailData['job_title']}";
            $content['body'] = "Dear {$emailData['first_name']},\n\n" .
                             "Your application status for {$emailData['job_title']} " .
                             "at {$emailData['company_name']} has been updated.\n\n" .
                             "Please log in to your account to view the latest status.\n\n" .
                             "Best regards,\n" .
                             "HR Team";
            break;
            
        case 'interview_invitation':
            $content['subject'] = "Interview Invitation - {$emailData['job_title']}";
            $content['body'] = "Dear {$emailData['first_name']},\n\n" .
                             "You have been invited for an interview for the position of {$emailData['job_title']} " .
                             "at {$emailData['company_name']}.\n\n" .
                             "Please log in to your account to view the interview details and confirm your attendance.\n\n" .
                             "Best regards,\n" .
                             "HR Team";
            break;
            
        default:
            throw new Exception("Unknown email type: {$emailData['email_type']}");
    }
    
    return $content;
}

/**
 * Send an email using PHPMailer
 * @param string $to Recipient email
 * @param string $subject Email subject
 * @param string $body Email body
 * @return bool Whether the email was sent successfully
 */
function sendEmail($to, $subject, $body) {
    // Convert plain text to HTML if needed
    $htmlBody = nl2br($body);
    
    // Send using the send_email function from send_email.php
    return send_email($to, $subject, $htmlBody, $body);
}

/**
 * Queue an email to be sent later
 * @param int $userId User ID
 * @param int $jobId Job ID
 * @param string $emailType Type of email
 * @param string|null $scheduledAt When to send the email (default: now)
 * @return bool Whether the email was queued successfully
 */
function queueEmail($userId, $jobId, $emailType, $scheduledAt = null) {
    global $conn;
    
    try {
        $scheduledAt = $scheduledAt ?? date('Y-m-d H:i:s');
        
        $query = "INSERT INTO email_queue (user_id, job_id, email_type, scheduled_at, status, created_at)
                 VALUES (?, ?, ?, ?, 'pending', NOW())";
                 
        $stmt = $conn->prepare($query);
        $result = $stmt->execute([$userId, $jobId, $emailType, $scheduledAt]);
        
        return $result;
    } catch (Exception $e) {
        error_log("Error queueing email: " . $e->getMessage());
        return false;
    }
}
?> 