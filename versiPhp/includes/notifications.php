<?php
/**
 * Bookify Notification Helpers
 * Functions for sending specific email notifications
 */

require_once __DIR__ . '/email.php';

/**
 * Notify user when borrowing request is submitted
 */
function notifyBorrowingRequestSubmitted(int $userId, string $userName, string $userEmail, int $borrowingId, string $bookTitle, string $bookId, string $author, string $method, string $address): bool {
    $subject = 'Permintaan Peminjaman Buku Terkirim - Bookify';
    $htmlBody = getEmailTemplate('borrowing_request_submitted', [
        'userName' => $userName,
        'borrowingId' => $borrowingId,
        'bookTitle' => $bookTitle,
        'bookId' => $bookId,
        'author' => $author,
        'method' => $method === 'pickup' ? 'Ambil di tempat' : 'Dikirim ke alamat',
        'address' => $address
    ]);

    return sendEmailNotification($userId, $userEmail, 'borrowing_request_submitted', $subject, $htmlBody, $borrowingId, false);
}

/**
 * Notify user when borrowing is approved
 */
function notifyBorrowingApproved(int $userId, string $userName, string $userEmail, int $borrowingId, string $bookTitle, string $bookId, string $dueDate): bool {
    $subject = 'Peminjaman Buku Disetujui - Bookify';
    $htmlBody = getEmailTemplate('borrowing_approved', [
        'userName' => $userName,
        'borrowingId' => $borrowingId,
        'bookTitle' => $bookTitle,
        'bookId' => $bookId,
        'dueDate' => $dueDate
    ]);

    return sendEmailNotification($userId, $userEmail, 'borrowing_approved', $subject, $htmlBody, $borrowingId);
}

/**
 * Notify user when book is returned
 */
function notifyBookReturned(int $userId, string $userName, string $userEmail, int $borrowingId, string $bookTitle, string $bookId, int $daysLate, int $fineAmount): bool {
    $subject = 'Buku Dikembalikan - Bookify';
    $htmlBody = getEmailTemplate('book_returned', [
        'userName' => $userName,
        'borrowingId' => $borrowingId,
        'bookTitle' => $bookTitle,
        'bookId' => $bookId,
        'daysLate' => $daysLate,
        'fineAmount' => $fineAmount,
        'hasFine' => $fineAmount > 0
    ]);

    return sendEmailNotification($userId, $userEmail, 'book_returned', $subject, $htmlBody, $borrowingId, false);
}

/**
 * Notify user when borrowing is rejected
 */
function notifyBorrowingRejected(int $userId, string $userName, string $userEmail, int $borrowingId, string $bookTitle, string $bookId, string $reason): bool {
    $subject = 'Peminjaman Buku Ditolak - Bookify';
    $htmlBody = getEmailTemplate('borrowing_rejected', [
        'userName' => $userName,
        'borrowingId' => $borrowingId,
        'bookTitle' => $bookTitle,
        'bookId' => $bookId,
        'reason' => $reason
    ]);
    
    return sendEmailNotification($userId, $userEmail, 'borrowing_rejected', $subject, $htmlBody, $borrowingId);
}

/**
 * Notify user when payment is successful
 */
function notifyPaymentSuccess(int $userId, string $userName, string $userEmail, int $borrowingId, string $bookTitle, string $bookId, string $paymentMethod, string $amount, string $paidAt, string $estimatedDelivery): bool {
    $subject = 'Pembayaran Berhasil - Bookify';
    $htmlBody = getEmailTemplate('payment_success', [
        'userName' => $userName,
        'borrowingId' => $borrowingId,
        'bookTitle' => $bookTitle,
        'bookId' => $bookId,
        'paymentMethod' => $paymentMethod,
        'amount' => $amount,
        'paidAt' => $paidAt,
        'estimatedDelivery' => $estimatedDelivery
    ]);
    
    return sendEmailNotification($userId, $userEmail, 'payment_success', $subject, $htmlBody, $borrowingId);
}

/**
 * Notify user about due date reminder
 */
function notifyDueDateReminder(int $userId, string $userName, string $userEmail, int $borrowingId, string $bookTitle, string $bookId, string $dueDate, int $daysRemaining): bool {
    $subject = 'Pengingat Jatuh Tempo Peminjaman - Bookify';
    $htmlBody = getEmailTemplate('due_date_reminder', [
        'userName' => $userName,
        'borrowingId' => $borrowingId,
        'bookTitle' => $bookTitle,
        'bookId' => $bookId,
        'dueDate' => $dueDate,
        'daysRemaining' => $daysRemaining
    ]);
    
    return sendEmailNotification($userId, $userEmail, 'due_date_reminder', $subject, $htmlBody, $borrowingId, false);
}

/**
 * Notify user about overdue fine
 */
function notifyOverdueFine(int $userId, string $userName, string $userEmail, int $fineId, int $borrowingId, string $bookTitle, string $bookId, string $dueDate, int $daysLate, string $amount): bool {
    $subject = 'Denda Keterlambatan Peminjaman - Bookify';
    $htmlBody = getEmailTemplate('overdue_fine', [
        'userName' => $userName,
        'fineId' => $fineId,
        'borrowingId' => $borrowingId,
        'bookTitle' => $bookTitle,
        'bookId' => $bookId,
        'dueDate' => $dueDate,
        'daysLate' => $daysLate,
        'amount' => $amount
    ]);
    
    return sendEmailNotification($userId, $userEmail, 'overdue_fine', $subject, $htmlBody, $borrowingId, false);
}

/**
 * Notify admin about new borrowing request
 */
function notifyAdminNewBorrowing(int $adminId, string $adminEmail, int $borrowingId, string $studentName, string $studentNis, string $studentClass, string $studentEmail, string $bookTitle, string $bookId, string $author, string $method, string $submittedAt): bool {
    $subject = 'Permintaan Peminjaman Baru - Bookify';
    $htmlBody = getEmailTemplate('admin_new_borrowing', [
        'borrowingId' => $borrowingId,
        'studentName' => $studentName,
        'studentNis' => $studentNis,
        'studentClass' => $studentClass,
        'studentEmail' => $studentEmail,
        'bookTitle' => $bookTitle,
        'bookId' => $bookId,
        'author' => $author,
        'method' => $method === 'pickup' ? 'Ambil di tempat' : 'Dikirim ke alamat',
        'submittedAt' => $submittedAt
    ]);
    
    return sendEmailNotification($adminId, $adminEmail, 'admin_new_borrowing', $subject, $htmlBody, $borrowingId);
}
