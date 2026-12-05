<?php
require_once __DIR__ . '/../includes/layout.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $borrowing = one('SELECT * FROM borrowings WHERE id=? AND status IN ("active","overdue")', [(int)($_POST['borrowing_id'] ?? 0)]);
    if (!$borrowing) {
        flash('Pinjaman ongoing tidak ditemukan atau sudah diproses.', 'error');
    } else {
        $late = max(0, (int)floor((time() - strtotime($borrowing['due_date'])) / 86400));
        $db = pdo();
        $db->beginTransaction();
        try {
            $return = $db->prepare('UPDATE borrowings SET returned_at=CURRENT_TIMESTAMP,status="returned",updated_at=CURRENT_TIMESTAMP WHERE id=? AND status IN ("active","overdue")');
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
$returnLoans = rows('SELECT br.id,br.user_id,b.book_id,b.title,u.member_id,u.nis,u.kelas,u.name FROM borrowings br JOIN users u ON u.id=br.user_id JOIN books b ON b.id=br.book_id WHERE br.status IN ("active","overdue") ORDER BY u.name,b.title');
$returnMembers = [];
foreach ($returnLoans as $loan) {
    $returnMembers[$loan['user_id']] = $loan;
}

page_head('Pengembalian Buku', true);
admin_heading('Pengembalian Buku', 'Pilih siswa untuk menampilkan hanya buku yang sedang dipinjam siswa tersebut');
?>
<section class="modal">
    <form method="post" id="returnForm">
        <div class="form-grid">
            <div class="form-row">
                <label for="returnMember">Siswa dengan Pinjaman Ongoing</label>
                <select id="returnMember" required <?= $returnMembers ? '' : 'disabled' ?>>
                    <option value="">Pilih siswa</option>
                    <?php foreach ($returnMembers as $member): ?>
                        <option value="<?= (int)$member['user_id'] ?>"><?= e($member['name'] . ' (' . ($member['kelas'] ?? '-') . ' · NIM: ' . ($member['nis'] ?: $member['member_id']) . ')') ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-row">
                <label for="returnBook">Buku yang Sedang Dipinjam</label>
                <select id="returnBook" name="borrowing_id" required disabled>
                    <option value="">Pilih siswa terlebih dahulu</option>
                    <?php foreach ($returnLoans as $loan): ?>
                        <option value="<?= (int)$loan['id'] ?>" data-user-id="<?= (int)$loan['user_id'] ?>"><?= e($loan['book_id'] . ' · ' . $loan['title']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <?php if (!$returnLoans): ?>
            <p class="muted" id="returnEmptyMessage">Tidak ada pinjaman ongoing; semua buku sudah dikembalikan atau tidak ada user yang sedang meminjam.</p>
        <?php else: ?>
            <p class="muted" id="returnEmptyMessage" hidden>Tidak ada pinjaman ongoing untuk siswa yang dipilih.</p>
        <?php endif; ?>
        <button class="btn btn-success" type="submit" <?= $returnLoans ? '' : 'disabled' ?>>Proses Pengembalian</button>
    </form>
</section>
<script>
const returnMember = document.getElementById('returnMember');
const returnBook = document.getElementById('returnBook');
const returnEmptyMessage = document.getElementById('returnEmptyMessage');
if (returnMember && returnBook) {
    returnMember.addEventListener('change', () => {
        const userId = returnMember.value;
        let visibleBooks = 0;
        Array.from(returnBook.options).forEach((option, index) => {
            if (index === 0) return;
            const matches = option.dataset.userId === userId;
            option.hidden = !matches;
            option.disabled = !matches;
            if (matches) visibleBooks++;
        });
        returnBook.value = '';
        returnBook.disabled = visibleBooks === 0;
        returnBook.options[0].textContent = userId ? 'Pilih buku yang sedang dipinjam' : 'Pilih siswa terlebih dahulu';
        returnEmptyMessage.hidden = !userId || visibleBooks > 0;
    });
}
</script>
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
