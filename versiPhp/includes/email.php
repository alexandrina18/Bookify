<?php
/**
 * Bookify Email Notification Service
 * Handles sending email notifications for various system events
 */

require_once __DIR__ . '/smtp_client.php';

// Load environment variables from config.env file if it exists
function loadEnv() {
    $envFile = __DIR__ . '/../config.env';
    if (!file_exists($envFile)) {
        error_log("config.env not found at: " . $envFile);
        return;
    }
    
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if (empty($line) || strpos($line, '#') === 0) {
            continue;
        }
        if (strpos($line, '=') !== false) {
            list($name, $value) = explode('=', $line, 2);
            $_ENV[trim($name)] = trim($value);
            putenv(trim($name) . '=' . trim($value));
        }
    }
}

loadEnv();

/**
 * Get SMTP configuration from environment variables
 */
function getMailConfig(): array {
    return [
        'host' => getenv('MAIL_HOST') ?: 'smtp.gmail.com',
        'port' => getenv('MAIL_PORT') ?: '587',
        'username' => getenv('MAIL_USERNAME') ?: '',
        'password' => getenv('MAIL_PASSWORD') ?: '',
        'encryption' => getenv('MAIL_ENCRYPTION') ?: 'tls',
        'from' => getenv('MAIL_FROM') ?: 'noreply@bookify.local',
        'from_name' => getenv('MAIL_FROM_NAME') ?: 'Bookify Perpustakaan SMA GLITZ'
    ];
}

/**
 * Check if email notification already sent for this event
 */
function isEmailNotificationSent(int $recipientId, string $notificationType, ?int $relatedId = null): bool {
    $sql = 'SELECT id FROM email_notifications WHERE recipient_id=? AND notification_type=?';
    $params = [$recipientId, $notificationType];

    if ($relatedId !== null) {
        $sql .= ' AND related_id=?';
        $params[] = $relatedId;
    }

    $sql .= ' AND status="sent" ORDER BY created_at DESC LIMIT 1';

    $result = one($sql, $params);
    error_log("isEmailNotificationSent check: Type=$notificationType, RelatedId=$relatedId, Result=" . ($result !== false ? 'TRUE' : 'FALSE'));
    return $result !== false;
}

/**
 * Record email notification in database
 */
function recordEmailNotification(int $recipientId, string $recipientEmail, string $notificationType, string $subject, ?int $relatedId = null): int {
    try {
        execute(
            'INSERT INTO email_notifications (recipient_id, recipient_email, notification_type, subject, related_id, status) VALUES (?, ?, ?, ?, ?, "pending")',
            [$recipientId, $recipientEmail, $notificationType, $subject, $relatedId]
        );

        $id = (int) pdo()->lastInsertId();
        error_log("Email notification recorded in database. ID: $id, Type: $notificationType, Email: $recipientEmail");
        return $id;
    } catch (Exception $e) {
        error_log("Failed to record email notification in database: " . $e->getMessage());
        return 0;
    }
}

/**
 * Update email notification status
 */
function updateEmailNotificationStatus(int $notificationId, string $status, ?string $errorMessage = null): void {
    $sql = 'UPDATE email_notifications SET status=?, updated_at=CURRENT_TIMESTAMP';
    $params = [$status];
    
    if ($errorMessage !== null) {
        $sql .= ', error_message=?';
        $params[] = $errorMessage;
    }
    
    $sql .= ' WHERE id=?';
    $params[] = $notificationId;
    
    execute($sql, $params);
}

/**
 * Send email using Simple SMTP Client
 * Handles SMTP authentication properly
 */
function sendMailFallback(string $to, string $subject, string $body, array $headers = []): bool {
    $config = getMailConfig();
    
    try {
        $smtp = new SimpleSMTPClient($config);
        $result = $smtp->send($to, $subject, $body);
        error_log("SMTP Send Result: " . ($result ? 'SUCCESS' : 'FAILED'));
        return $result;
    } catch (Exception $e) {
        error_log("SMTP Error: " . $e->getMessage());
        error_log("SMTP Trace: " . $e->getTraceAsString());
        return false;
    }
}

/**
 * Send email notification
 */
function sendEmailNotification(int $recipientId, string $recipientEmail, string $notificationType, string $subject, string $htmlBody, ?int $relatedId = null, bool $checkDuplicate = true): bool {
    error_log("sendEmailNotification called: Type=$notificationType, Email=$recipientEmail, RelatedId=$relatedId");

    // Check for duplicate if enabled
    if ($checkDuplicate && isEmailNotificationSent($recipientId, $notificationType, $relatedId)) {
        error_log("Email already sent, skipping duplicate check");
        return true; // Already sent, consider success
    }

    // Record notification
    $notificationId = recordEmailNotification($recipientId, $recipientEmail, $notificationType, $subject, $relatedId);
    error_log("Notification ID after record: $notificationId");

    if ($notificationId === 0) {
        error_log("Failed to record notification in database");
        return false;
    }

    // Send email
    $success = sendMailFallback($recipientEmail, $subject, $htmlBody);

    // Update status
    if ($success) {
        updateEmailNotificationStatus($notificationId, 'sent');
        error_log("Notification status updated to sent");
    } else {
        updateEmailNotificationStatus($notificationId, 'failed', 'Failed to send email via SMTP');
        error_log("Notification status updated to failed");
    }

    return $success;
}

/**
 * Get email template content
 */
function getEmailTemplate(string $templateName, array $data = []): string {
    $templateFile = __DIR__ . '/../email_templates/' . $templateName . '.php';
    
    if (!file_exists($templateFile)) {
        return '';
    }
    
    ob_start();
    extract($data);
    include $templateFile;
    return ob_get_clean();
}

/**
 * Get admin email addresses
 */
function getAdminEmails(): array {
    return rows('SELECT id, email FROM users WHERE role="admin" AND status="active"');
}
