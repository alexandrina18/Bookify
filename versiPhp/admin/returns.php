<?php
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/notifications.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $borrowing = one('SELECT * FROM borrowings WHERE id=? AND status IN ("active","overdue","in_transit","courier_pending","pickup_pending")', [(int)($_POST['borrowing_id'] ?? 0)]);
    if (!$borrowing) {
        flash('Pinjaman tidak ditemukan atau sudah diproses.', 'error');
    } else {
        $late = max(0, (int)floor((time() - strtotime($borrowing['due_date'])) / 86400));
        $db = pdo();
        $db->beginTransaction();
        try {
            $return = $db->prepare('UPDATE borrowings SET returned_at=CURRENT_TIMESTAMP,status="returned",updated_at=CURRENT_TIMESTAMP WHERE id=? AND status IN ("active","overdue","in_transit","courier_pending","pickup_pending")');
            $return->execute([$borrowing['id']]);
            if ($return->rowCount() !== 1) {
                $db->rollBack();
                flash('Pinjaman sudah diproses oleh admin lain.', 'error');
                redirect('admin/returns.php');
            }
            execute('UPDATE books SET available=available+1 WHERE id=?', [$borrowing['book_id']]);
            if ($late > 0) {
                $existingFine = one('SELECT id FROM fines WHERE borrowing_id=?', [$borrowing['id']]);
                if (!$existingFine) {
                    execute('INSERT INTO fines (user_id,borrowing_id,days_late,amount,status,type) VALUES (?,?,?,?,"unpaid","late")', [$borrowing['user_id'], $borrowing['id'], $late, $late * 1000]);
                }
            }
            $db->commit();

            // Get user and book details for email notification
            $user = one('SELECT * FROM users WHERE id=?', [$borrowing['user_id']]);
            $book = one('SELECT * FROM books WHERE id=?', [$borrowing['book_id']]);

            // Send email notification to user
            try {
                notifyBookReturned(
                    $user['id'],
                    $user['name'],
                    $user['email'],
                    $borrowing['id'],
                    $book['title'],
                    $book['book_id'],
                    $late,
                    $late > 0 ? $late * 1000 : 0
                );
            } catch (Exception $e) {
                error_log("Failed to send return email notification: " . $e->getMessage());
            }

            flash('Pengembalian berhasil. ' . ($late ? 'Denda: ' . rupiah($late * 1000) : 'Tidak ada denda.'));
        } catch (Throwable $error) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $error;
        }
    }
    redirect('admin/returns.php');
}

$memberId = trim($_GET['member_id'] ?? '');
$bookId = trim($_GET['book_id'] ?? '');
$query = 'SELECT br.*,u.name,u.member_id,b.title,b.book_id FROM borrowings br JOIN users u ON u.id=br.user_id JOIN books b ON b.id=br.book_id WHERE br.status="returned"';
$params = [];
if ($memberId !== '') {
    $query .= ' AND (u.member_id LIKE ? OR u.nis LIKE ? OR u.name LIKE ?)';
    $needle = '%' . $memberId . '%';
    array_push($params, $needle, $needle, $needle);
}
if ($bookId !== '') {
    $query .= ' AND (b.book_id LIKE ? OR b.title LIKE ?)';
    $needle = '%' . $bookId . '%';
    array_push($params, $needle, $needle);
}
$data = rows($query . ' ORDER BY br.returned_at DESC', $params);

page_head('Pengembalian Buku', true);
admin_heading('Pengembalian Buku', 'Daftar buku yang sudah dikembalikan');
?>
<form class="card admin-id-search" method="get">
    <input name="member_id" value="<?= e($memberId) ?>" placeholder="Filter nama atau NIM siswa">
    <input name="book_id" value="<?= e($bookId) ?>" placeholder="Filter ID atau judul buku">
    <button type="submit" class="btn btn-primary">Terapkan filter</button>
    <a class="button secondary btn btn-secondary" href="<?= e(url('admin/returns.php')) ?>">Reset</a>
</form>
<section class="card table-card">
    <table>
        <thead><tr><th>Siswa</th><th>Buku</th><th>Dikembalikan</th></tr></thead>
        <tbody>
            <?php foreach ($data as $row): ?>
                <tr><td><?= e($row['name']) ?> <small class="muted"><?= e($row['member_id']) ?></small></td><td><?= e($row['title']) ?></td><td><?= date_id($row['returned_at'], true) ?></td></tr>
            <?php endforeach; ?>
            <?php if (!$data): ?>
                <tr><td colspan="3" class="muted">Tidak ada data pengembalian.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</section>
<?php page_foot(true); ?>
