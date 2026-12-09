<?php
/**
 * Task Manager: Send Fine Reminder Emails
 * This script should be run periodically (e.g., daily via cron job)
 * to send reminder emails for unpaid fines
 */

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/notifications.php';

echo "<h2>Fine Reminder Task Manager</h2>";
echo "<p>Started at: " . date('Y-m-d H:i:s') . "</p>";

// Get all unpaid fines that need reminders
$now = date('Y-m-d H:i:s');

// Find fines with active reminder schedules that are due
$dueReminders = rows("
    SELECT fr.*, f.id as fine_id, f.user_id, f.borrowing_id, f.days_late, f.amount, f.status,
           u.name as user_name, u.email as user_email,
           books.title as book_title, books.book_id as book_id
    FROM fine_reminders fr
    JOIN fines f ON fr.fine_id = f.id
    JOIN users u ON f.user_id = u.id
    JOIN borrowings b ON f.borrowing_id = b.id
    JOIN books ON b.book_id = books.id
    WHERE f.status = 'unpaid'
      AND fr.next_reminder_at <= ?
      AND (fr.ends_at IS NULL OR fr.ends_at > ?)
      AND fr.sent_count < 5
    ORDER BY fr.next_reminder_at ASC
", [$now, $now]);

echo "<h3>Due Reminders Found: " . count($dueReminders) . "</h3>";

$sentCount = 0;
$failedCount = 0;

foreach ($dueReminders as $reminder) {
    echo "<p>Processing reminder for fine #{$reminder['fine_id']} - User: {$reminder['user_name']}</p>";
    
    try {
        // Send reminder email
        $subject = 'Pengingat Pembayaran Denda - Bookify';
        $htmlBody = getEmailTemplate('fine_reminder', [
            'userName' => $reminder['user_name'],
            'fineId' => $reminder['fine_id'],
            'borrowingId' => $reminder['borrowing_id'],
            'bookTitle' => $reminder['book_title'],
            'bookId' => $reminder['book_id'],
            'daysLate' => $reminder['days_late'],
            'amount' => $reminder['amount']
        ]);
        
        $emailSent = sendEmailNotification(
            $reminder['user_id'],
            $reminder['user_email'],
            'fine_reminder',
            $subject,
            $htmlBody,
            $reminder['fine_id'],
            false // Don't check duplicate for reminders
        );
        
        if ($emailSent) {
            // Update reminder record
            $nextReminder = date('Y-m-d H:i:s', strtotime('+12 hours')); // Next reminder in 12 hours for 1-day borrowing
            execute("
                UPDATE fine_reminders 
                SET last_sent_at = ?, 
                    next_reminder_at = ?, 
                    sent_count = sent_count + 1
                WHERE id = ?
            ", [$now, $nextReminder, $reminder['id']]);
            
            echo "<p style='color: green;'>✅ Reminder sent successfully. Next at: $nextReminder</p>";
            $sentCount++;
        } else {
            echo "<p style='color: red;'>❌ Failed to send email</p>";
            $failedCount++;
        }
    } catch (Exception $e) {
        echo "<p style='color: red;'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
        $failedCount++;
    }
}

echo "<h3>Summary</h3>";
echo "<p>Total processed: " . count($dueReminders) . "</p>";
echo "<p>Sent: $sentCount</p>";
echo "<p>Failed: $failedCount</p>";
echo "<p>Completed at: " . date('Y-m-d H:i:s') . "</p>";

// Also check for new unpaid fines that don't have reminder schedules
$newUnpaidFines = rows("
    SELECT f.id, f.user_id, f.borrowing_id, f.days_late, f.amount,
           u.name as user_name, u.email as user_email,
           books.title as book_title, books.book_id as book_id
    FROM fines f
    JOIN users u ON f.user_id = u.id
    JOIN borrowings b ON f.borrowing_id = b.id
    JOIN books ON b.book_id = books.id
    WHERE f.status = 'unpaid'
      AND f.id NOT IN (SELECT fine_id FROM fine_reminders)
");

echo "<h3>New Unpaid Fines Without Reminders: " . count($newUnpaidFines) . "</h3>";

foreach ($newUnpaidFines as $fine) {
    echo "<p>Creating reminder schedule for fine #{$fine['id']} - User: {$fine['user_name']}</p>";
    
    try {
        // Create reminder schedule
        $nextReminder = date('Y-m-d H:i:s', strtotime('+12 hours')); // First reminder in 12 hours for 1-day borrowing
        $endsAt = date('Y-m-d H:i:s', strtotime('+7 days')); // Stop reminders after 7 days
        
        execute("
            INSERT INTO fine_reminders (fine_id, user_id, next_reminder_at, ends_at, sent_count)
            VALUES (?, ?, ?, ?, 0)
        ", [$fine['id'], $fine['user_id'], $nextReminder, $endsAt]);
        
        echo "<p style='color: green;'>✅ Reminder schedule created. First reminder at: $nextReminder</p>";
    } catch (Exception $e) {
        echo "<p style='color: red;'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
    }
}
