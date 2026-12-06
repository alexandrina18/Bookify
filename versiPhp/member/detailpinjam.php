<?php
require_once __DIR__ . '/../includes/member.php';
require_once __DIR__ . '/../includes/notifications.php';
$user = require_login();
if ($user['role'] === 'admin') redirect('admin/dashboard.php');

expire_pickup_reservations((int)$user['id']);
expire_unpaid_delivery_requests((int)$user['id']);

$book = one('SELECT b.*, p.name as publisher_name FROM books b LEFT JOIN publishers p ON p.id=b.publisher_id WHERE b.id=?', [(int)($_GET['book'] ?? $_POST['book_id'] ?? 0)]);
$bookReviews = $book
    ? rows('SELECT r.rating,r.review,r.created_at,u.name FROM reviews r JOIN users u ON u.id=r.user_id WHERE r.book_id=? ORDER BY r.created_at DESC', [(int)$book['id']])
    : [];

// Ambil data lengkap siswa dari database
$student = one('SELECT * FROM users WHERE id=?', [(int)$user['id']]);
$studentName = $student['name'] ?? $user['name'];
$studentNis = $student['nis'] ?? $student['member_id'] ?? $user['member_id'];
$studentClass = $student['kelas'] ?? 'Siswa SMA GLITZ';
$studentAddress = $student['address'] ?? 'Semarang';
$studentPhone = $student['phone'] ?? '-';
$studentEmail = $student['email'] ?? '-';

// Hitung durasi dan jatuh tempo
$now = new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta'));
$dueDate = $now->modify('+7 days')->setTime(17, 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    error_log("POST request received for borrowing");
    $fulfillmentMethod = $_POST['fulfillment_method'] ?? 'pickup';
    error_log("Fulfillment method: $fulfillmentMethod");

    if (!in_array($fulfillmentMethod, ['pickup', 'delivery'], true)) {
        error_log("Invalid fulfillment method");
        flash('Pilih metode penerimaan buku yang valid.', 'error');
        redirect('member/katalog.php');
    }

    if (!$book || (int)$book['available'] < 1) {
        error_log("Book not available");
        flash('Buku tidak tersedia untuk dipinjam.', 'error');
        redirect('member/katalog.php');
    }

    $activeCount = count_of('borrowings', 'user_id=? AND status IN ("active","overdue","pickup_pending","awaiting_payment","courier_pending","in_transit")', [$user['id']]);
    error_log("Active count: $activeCount");
    if ($activeCount >= 3) {
        error_log("Max borrowing limit reached");
        flash('Batas peminjaman maksimal 3 buku. Selesaikan peminjaman sebelumnya terlebih dahulu.', 'error');
        redirect('member/peminjaman.php');
    }

    $hasUnpaidFine = count_of('fines', 'user_id=? AND status="unpaid"', [$user['id']]);
    error_log("Has unpaid fine: $hasUnpaidFine");
    if ($hasUnpaidFine > 0) {
        error_log("Redirecting to fines page");
        flash('Anda memiliki denda yang belum dibayar. Silakan lunasi denda sebelum meminjam.', 'error');
        redirect('member/denda.php');
    }

    error_log("Starting database transaction");

    $db = pdo();
    $db->beginTransaction();
    try {
        $reserveBook = $db->prepare('UPDATE books SET available=available-1 WHERE id=? AND available>0');
        $reserveBook->execute([$book['id']]);
        if ($reserveBook->rowCount() !== 1) {
            $db->rollBack();
            flash('Buku baru saja tidak tersedia untuk dipinjam.', 'error');
            redirect('member/katalog.php');
        }

        if ($fulfillmentMethod === 'delivery') {
            $paymentDeadline = $now->modify('+3 hours')->format('Y-m-d H:i:s');
            execute(
                'INSERT INTO borrowings(user_id,book_id,due_date,status,fulfillment_method,delivery_address,shipping_fee,payment_deadline) VALUES(?,?,?,"awaiting_payment","delivery",?,15000,?)',
                [$user['id'], $book['id'], $dueDate->format('Y-m-d H:i:s'), $studentAddress, $paymentDeadline]
            );
            $borrowingId = (int) $db->lastInsertId();
            $db->commit();
            
            error_log("Sending borrowing email notification for borrowing ID: $borrowingId");

            // Send email notification to user only
            try {
                notifyBorrowingRequestSubmitted(
                    $user['id'],
                    $studentName,
                    $studentEmail,
                    $borrowingId,
                    $book['title'],
                    $book['book_id'],
                    $book['author'],
                    'delivery',
                    $studentAddress
                );
                error_log("Borrowing email notification sent successfully to user");
            } catch (Exception $e) {
                error_log("Failed to send borrowing email: " . $e->getMessage());
            }
            
            flash('Permintaan pengiriman tercatat. Selesaikan pembayaran sebelum ' . date_id($paymentDeadline, true) . '.');
            redirect('member/peminjaman.php');
        }

        $pickupDeadline = next_pickup_deadline($now)->format('Y-m-d H:i:s');
        execute(
            'INSERT INTO borrowings(user_id,book_id,due_date,status,fulfillment_method,pickup_deadline,delivery_address) VALUES(?,?,?,"pickup_pending","pickup",?,?)',
            [$user['id'], $book['id'], $dueDate->format('Y-m-d H:i:s'), $pickupDeadline, $studentAddress]
        );
        $borrowingId = (int) $db->lastInsertId();
        $db->commit();

        error_log("Sending borrowing email notification for pickup borrowing ID: $borrowingId");

        // Send email notification to user only
        try {
            notifyBorrowingRequestSubmitted(
                $user['id'],
                $studentName,
                $studentEmail,
                $borrowingId,
                $book['title'],
                $book['book_id'],
                $book['author'],
                'pickup',
                $studentAddress
            );
            error_log("Borrowing email notification sent successfully to user");
        } catch (Exception $e) {
            error_log("Failed to send borrowing email: " . $e->getMessage());
        }

        flash('Permintaan ambil di tempat tercatat. Tunggu konfirmasi admin; masa pinjam 7 hari dimulai setelah disetujui.');
        redirect('member/peminjaman.php');
    } catch (Throwable $error) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $error;
    }
}

member_start('Detail Peminjaman', $user, 'katalog.php');
?>
<section class="member-section detail-pinjam-form">
    <div class="member-section-heading">
        <div>
            <span class="member-kicker">PERPUSTAKAAN SMA GLITZ</span>
            <h1>Konfirmasi Peminjaman Buku</h1>
        </div>
    </div>

    <?php if ($book): ?>
        <div class="card" style="margin-bottom:20px;border-left:4px solid #db2777;display:flex;gap:18px;align-items:center;">
            <?php $cUrl = !empty($book['cover_url']) ? (str_starts_with($book['cover_url'], 'http') ? $book['cover_url'] : url($book['cover_url'])) : ''; ?>
            <?php if ($cUrl): ?>
                <img src="<?= e($cUrl) ?>" alt="Sampul <?= e($book['title']) ?>" style="width:70px;height:95px;object-fit:cover;border-radius:8px;box-shadow:0 4px 10px rgba(157,23,77,0.14);flex-shrink:0;">
            <?php endif; ?>
            <div style="flex:1;">
                <h3 style="margin:0 0 6px 0;font-size:17px;color:#4a0d2b;"><?= e($book['title']) ?></h3>
                <p class="muted" style="margin:0 0 10px 0;">
                    Penulis: <b><?= e($book['author']) ?></b> · ID Buku: <b><?= e($book['book_id']) ?></b>
                    <?php if (!empty($book['publisher_name'])): ?> · Penerbit: <?= e($book['publisher_name']) ?><?php endif; ?>
                </p>
                <div style="display:flex;gap:12px;font-size:13px;flex-wrap:wrap;">
                    <span class="badge badge-active"><?= (int)$book['available'] ?> eksemplar tersedia</span>
                    <span class="badge" style="background:#fdf2f8;color:#be185d;border:1px solid #fbcfe8;">Durasi Pinjam: 7 Hari</span>
                    <span class="badge" style="background:#fef3c7;color:#92400e;">Masa pinjam 7 hari dimulai setelah persetujuan admin / estimasi tiba</span>
                </div>
            </div>
        </div>

        <section class="member-section">
            <div class="member-section-heading">
                <div>
                    <span class="member-kicker">ULASAN PEMBACA</span>
                    <h2>Review buku ini</h2>
                </div>
            </div>
            <?php if ($bookReviews): ?>
                <?php foreach ($bookReviews as $review): ?>
                    <article class="notice member-notice-card">
                        <b><?= str_repeat('★', max(0, min(5, (int)$review['rating']))) ?></b>
                        <p><?= e($review['review']) ?></p>
                        <small class="muted"><?= e(mask_reviewer_name((string)$review['name'])) ?> · <?= date_id($review['created_at'], true) ?></small>
                    </article>
                <?php endforeach; ?>
            <?php else: ?>
                <p class="muted">Belum ada review untuk buku ini.</p>
            <?php endif; ?>
        </section>

        <!-- Data Siswa Terdeteksi Otomatis -->
        <div class="card" style="background:#fff9fb;border:1px solid #fbcfe8;border-radius:14px;padding:20px;margin-bottom:20px;">
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px;border-bottom:1px solid #f3e1ea;padding-bottom:10px;">
                <h3 style="margin:0;font-size:15px;color:#9d174d;">
                    Data Siswa Terverifikasi (Terdeteksi Otomatis)
                </h3>
                <div style="display:flex;align-items:center;gap:8px;">
                    <img src="<?= e(url('assets/sma-glitz-logo.jpg')) ?>" alt="Logo SMA GLITZ" style="width:32px;height:32px;object-fit:contain;border-radius:7px;background:#fff;padding:2px;border:1px solid #ebc7d8;">
                    <span style="font-size:11px;background:#ecfdf5;color:#047857;padding:3px 8px;border-radius:99px;font-weight:700;">SMA GLITZ</span>
                </div>
            </div>

            <div class="form-grid detail-student-grid">
                <div>
                    <label style="margin-bottom:3px;font-size:11px;color:#8a6477;">NAMA SISWA</label>
                    <div style="font-size:15px;font-weight:700;color:#4a0d2b;"><?= e($studentName) ?></div>
                </div>
                <div>
                    <label style="margin-bottom:3px;font-size:11px;color:#8a6477;">NIM</label>
                    <div style="font-size:15px;font-weight:700;color:#4a0d2b;"><?= e($studentNis) ?></div>
                </div>
                <div>
                    <label style="margin-bottom:3px;font-size:11px;color:#8a6477;">KELAS / JURUSAN</label>
                    <div style="font-size:14px;font-weight:600;color:#db2777;"><?= e($studentClass) ?></div>
                </div>
                <div>
                    <label style="margin-bottom:3px;font-size:11px;color:#8a6477;">NO. TELEPON / WA</label>
                    <div style="font-size:14px;color:#52293e;"><?= e($studentPhone) ?></div>
                </div>
                <div style="grid-column:1/-1;">
                    <label style="margin-bottom:3px;font-size:11px;color:#8a6477;">ALAMAT LENGKAP SISWA (OTOMATIS TERDETEKSI)</label>
                    <div style="font-size:14px;font-weight:500;color:#27101c;background:#ffffff;padding:10px 12px;border:1px solid #ebc7d8;border-radius:8px;">
                        <?= e($studentAddress) ?>
                    </div>
                    <small style="color:#8a6477;font-size:11px;margin-top:4px;display:block;">
                        *Data alamat langsung terhubung dengan data master siswa SMA GLITZ. Siswa tidak perlu menginput alamat manual.
                    </small>
                </div>
            </div>
        </div>

        <form method="post" id="loan-confirm-form">
            <input type="hidden" name="book_id" value="<?= (int)$book['id'] ?>">
            <div class="form-row" style="margin-bottom:16px;">
                <label for="fulfillment-method">Metode penerimaan buku</label>
                <select id="fulfillment-method" name="fulfillment_method" required>
                    <option value="pickup">Ambil langsung di perpustakaan</option>
                    <option value="delivery">Dikirim ke alamat terdaftar · biaya Rp 15.000</option>
                </select>
                <small class="muted">Ambil langsung menunggu persetujuan admin; masa pinjam dimulai setelah disetujui. Untuk pengiriman, pembayaran diproses terlebih dahulu sebelum admin menyerahkan paket ke kurir atau membatalkan dengan catatan.</small>
            </div>
            <div class="detail-pinjam-actions">
                <button type="submit" <?= ((int)$book['available'] < 1 ? 'disabled' : '') ?> class="btn btn-primary">
                    Konfirmasi Peminjaman Buku
                </button>
                <a href="<?= e(url('member/katalog.php')) ?>" class="button secondary btn btn-secondary">
                    Kembali ke Katalog
                </a>
            </div>
        </form>
    <?php else: ?>
        <p>Buku tidak ditemukan atau sudah tidak tersedia.</p>
        <a href="<?= e(url('member/katalog.php')) ?>" class="button btn btn-primary">Kembali ke Katalog</a>
    <?php endif; ?>
</section>
<?php member_end(); ?>
