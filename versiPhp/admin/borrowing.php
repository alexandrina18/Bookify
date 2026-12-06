<?php
require_once __DIR__ . '/../includes/member.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['handoff_delivery'])) {
        $id = (int)$_POST['handoff_delivery'];
        $estimatedDelivery = (new DateTimeImmutable('now'))->modify('+2 days')->format('Y-m-d H:i:s');
        $handoff = pdo()->prepare("UPDATE borrowings SET status='in_transit',courier_handed_at=CURRENT_TIMESTAMP,estimated_delivery=?,updated_at=CURRENT_TIMESTAMP WHERE id=? AND status='courier_pending' AND fulfillment_method='delivery'");
        $handoff->execute([$estimatedDelivery, $id]);
        flash($handoff->rowCount() === 1 ? 'Paket telah diserahkan kepada kurir.' : 'Permintaan pengiriman tidak lagi menunggu penyerahan.', $handoff->rowCount() === 1 ? 'success' : 'error');
        redirect('admin/borrowing.php');
    }

    if (isset($_POST['cancel_delivery'])) {
        $id = (int)$_POST['cancel_delivery'];
        $note = trim($_POST['admin_note'] ?? '');
        if ($note === '') {
            flash('Catatan pembatalan wajib diisi agar dapat dilihat user.', 'error');
            redirect('admin/borrowing.php');
        }

        $db = pdo();
        $db->beginTransaction();
        try {
            $cancel = $db->prepare("UPDATE borrowings SET status='cancelled',admin_note=?,updated_at=CURRENT_TIMESTAMP WHERE id=? AND status='courier_pending' AND fulfillment_method='delivery'");
            $cancel->execute([$note, $id]);
            if ($cancel->rowCount() !== 1) {
                $db->rollBack();
                flash('Permintaan pengiriman tidak lagi menunggu penyerahan.', 'error');
                redirect('admin/borrowing.php');
            }
            $borrowing = one('SELECT book_id FROM borrowings WHERE id=?', [$id]);
            execute('UPDATE books SET available=available+1 WHERE id=?', [$borrowing['book_id']]);
            $db->commit();
            flash('Permintaan pengiriman dibatalkan. Catatan admin tersedia di akun user.');
        } catch (Throwable $error) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $error;
        }
        redirect('admin/borrowing.php');
    }

    if (isset($_POST['confirm_pickup'])) {
        $reservation = one("SELECT * FROM borrowings WHERE id=? AND status='pickup_pending'", [(int)$_POST['confirm_pickup']]);
        if (!$reservation) {
            flash('Permintaan ambil langsung tidak ditemukan.', 'error');
        } elseif (strtotime($reservation['pickup_deadline']) < time()) {
            $db = pdo();
            $db->beginTransaction();
            try {
                $expire = $db->prepare("UPDATE borrowings SET status='cancelled',updated_at=CURRENT_TIMESTAMP WHERE id=? AND status='pickup_pending'");
                $expire->execute([$reservation['id']]);
                if ($expire->rowCount() === 1) {
                    execute('UPDATE books SET available=available+1 WHERE id=?', [$reservation['book_id']]);
                    $db->commit();
                    flash('Batas ambil sudah lewat. Permintaan dibatalkan.', 'error');
                } else {
                    $db->rollBack();
                    flash('Permintaan ambil langsung sudah diproses.', 'error');
                }
            } catch (Throwable $error) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }
                throw $error;
            }
        } elseif (count_of('fines', 'user_id=? AND status="unpaid"', [$reservation['user_id']])) {
            flash('Siswa masih memiliki denda yang belum dibayar.', 'error');
        } elseif (count_of('borrowings', 'user_id=? AND id<>? AND status IN ("active","overdue","pickup_pending","awaiting_payment","courier_pending","in_transit")', [$reservation['user_id'], $reservation['id']]) >= 3) {
            flash('Batas peminjaman siswa maksimal 3 buku.', 'error');
        } else {
            $start = new DateTimeImmutable('now');
            $due = $start->modify('+7 days')->setTime(17, 0);
            $approve = pdo()->prepare("UPDATE borrowings SET status='active',borrowed_at=?,due_date=?,updated_at=CURRENT_TIMESTAMP WHERE id=? AND status='pickup_pending' AND pickup_deadline>?");
            $approve->execute([$start->format('Y-m-d H:i:s'), $due->format('Y-m-d H:i:s'), $reservation['id'], $start->format('Y-m-d H:i:s')]);
            if ($approve->rowCount() === 1) {
                flash('Pengambilan buku dikonfirmasi. Status kini Ongoing dan masa pinjam 7 hari dimulai sekarang.');
            } else {
                flash('Permintaan sudah kedaluwarsa atau diproses admin lain. Muat ulang halaman.', 'error');
            }
        }
        redirect('admin/borrowing.php');
    }

    $identifier = trim($_POST['member_id'] ?? '');
    $member = one('SELECT * FROM users WHERE (member_id=? OR nis=?) AND role="member"', [$identifier, $identifier]);
    $book = one('SELECT * FROM books WHERE book_id=?', [trim($_POST['book_id'] ?? '')]);

    if (!$member) {
        flash('Data siswa tidak ditemukan.', 'error');
    } elseif ($member['status'] !== 'active') {
        flash('Akun siswa tidak aktif.', 'error');
    } elseif (!$book) {
        flash('Buku tidak ditemukan.', 'error');
    } elseif ((int)$book['available'] < 1) {
        flash('Buku tidak tersedia untuk dipinjam.', 'error');
    } elseif (count_of('fines', 'user_id=? AND status="unpaid"', [$member['id']])) {
        flash('Siswa masih memiliki denda yang belum lunas.', 'error');
    } elseif (count_of('borrowings', 'user_id=? AND status IN ("active","overdue","pickup_pending","awaiting_payment","courier_pending","in_transit")', [$member['id']]) >= 3) {
        flash('Batas peminjaman maksimal 3 buku untuk setiap siswa.', 'error');
    } else {
        $dueDate = date('Y-m-d H:i:s', strtotime('+7 days 17:00:00'));
        execute(
            'INSERT INTO borrowings (user_id, book_id, due_date, status, fulfillment_method, delivery_address) VALUES (?,?,?,"active","sekolah",?)',
            [$member['id'], $book['id'], $dueDate, $member['address']]
        );
        execute('UPDATE books SET available=available-1 WHERE id=?', [$book['id']]);
        flash('Peminjaman buku berhasil dicatat untuk siswa ' . e($member['name']) . ' (' . e($member['kelas'] ?? 'SMA GLITZ') . ').');
    }
    redirect('admin/borrowing.php');
}

$pickupUsers = rows("SELECT DISTINCT user_id FROM borrowings WHERE status='pickup_pending'");
foreach ($pickupUsers as $pickupUser) {
    expire_pickup_reservations((int)$pickupUser['user_id']);
}

$pickupRequests = rows("SELECT br.*,u.name,u.member_id,u.nis,u.kelas,b.title,b.book_id FROM borrowings br JOIN users u ON u.id=br.user_id JOIN books b ON b.id=br.book_id WHERE br.status='pickup_pending' ORDER BY br.pickup_deadline");
$deliveryRequests = rows("SELECT br.*,u.name,u.member_id,u.nis,u.kelas,b.title,b.book_id FROM borrowings br JOIN users u ON u.id=br.user_id JOIN books b ON b.id=br.book_id WHERE br.status='courier_pending' AND br.fulfillment_method='delivery' ORDER BY br.paid_at");

$filterMember = trim($_GET['member_id'] ?? '');
$filterBook = trim($_GET['book_id'] ?? '');

$query = 'SELECT br.*,u.name,u.member_id,u.nis,u.kelas,u.address,b.title,b.book_id FROM borrowings br JOIN users u ON u.id=br.user_id JOIN books b ON b.id=br.book_id';
$where = [];
$params = [];
if ($filterMember !== '') {
    $where[] = '(u.member_id LIKE ? OR u.nis LIKE ? OR u.name LIKE ?)';
    $needle = '%' . $filterMember . '%';
    $params[] = $needle;
    $params[] = $needle;
    $params[] = $needle;
}
if ($filterBook !== '') {
    $where[] = '(b.book_id LIKE ? OR b.title LIKE ?)';
    $needleBook = '%' . $filterBook . '%';
    $params[] = $needleBook;
    $params[] = $needleBook;
}
if ($where) {
    $query .= ' WHERE ' . implode(' AND ', $where);
}
$data = rows($query . ' ORDER BY br.borrowed_at DESC', $params);

foreach ($data as $row) {
    if ($row['status'] === 'active' && strtotime($row['due_date']) < time()) {
        execute('UPDATE borrowings SET status="overdue" WHERE id=?', [$row['id']]);
    }
}

$members = rows('SELECT member_id, nis, name, kelas, address, phone FROM users WHERE role="member" AND status="active" ORDER BY name');
$books = rows('SELECT book_id, title, available FROM books WHERE available>0 ORDER BY title');

page_head('Peminjaman Buku', true);
admin_heading('Peminjaman Buku', 'Pilih nama siswa, alamat dan identitas akan otomatis terdeteksi tanpa input manual');
?>
<section class="modal" style="display:block;">
    <h2 style="margin-top:0;font-size:18px;margin-bottom:14px;color:var(--text);">Catat Peminjaman Buku Siswa</h2>
    <form method="post" id="adminBorrowForm">
        <div class="form-grid">
            <div class="form-row">
                <label>Nama Siswa / NIM</label>
                <select name="member_id" id="studentSelect" required onchange="detectStudentInfo()">
                    <option value="">-- Pilih Siswa SMA GLITZ --</option>
                    <?php foreach ($members as $m): ?>
                        <option value="<?= e($m['member_id']) ?>"
                            data-nis="<?= e($m['nis'] ?? '-') ?>"
                            data-name="<?= e($m['name']) ?>"
                            data-kelas="<?= e($m['kelas'] ?? 'Siswa') ?>"
                            data-address="<?= e($m['address'] ?? 'Alamat terdaftar di database') ?>"
                            data-phone="<?= e($m['phone'] ?? '-') ?>">
                            <?= e($m['name']) ?> · Kelas: <?= e($m['kelas'] ?? '-') ?> (NIM: <?= e($m['nis'] ?? $m['member_id']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-row">
                <label>Buku yang Tersedia</label>
                <select name="book_id" required>
                    <option value="">-- Pilih Buku --</option>
                    <?php foreach ($books as $b): ?>
                        <option value="<?= e($b['book_id']) ?>">
                            <?= e($b['book_id']) ?> · <?= e($b['title']) ?> (<?= (int)$b['available'] ?> tersedia)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <!-- Box Deteksi Otomatis Data Siswa (Tampil saat nama siswa dipilih) -->
        <div id="detectedStudentBox" style="display:none;background:#fff9fb;border:1px solid #fbcfe8;border-radius:12px;padding:16px 18px;margin-bottom:18px;">
            <div style="font-size:12px;font-weight:700;color:#9d174d;margin-bottom:10px;display:flex;align-items:center;justify-content:space-between;border-bottom:1px solid #f3e1ea;padding-bottom:6px;">
                <span>DATA SISWA TERVERIFIKASI</span>
                <span style="font-size:11px;background:#ecfdf5;color:#047857;padding:2px 8px;border-radius:99px;font-weight:700;">SMA GLITZ</span>
            </div>
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:14px;font-size:13px;">
                <div>
                    <span style="color:#8a6477;font-size:11px;display:block;">NAMA SISWA</span>
                    <strong id="detName" style="color:#4a0d2b;font-size:14px;">-</strong>
                </div>
                <div>
                    <span style="color:#8a6477;font-size:11px;display:block;">NIM &amp; KELAS</span>
                    <span id="detNisKelas" style="color:#db2777;font-weight:700;">-</span>
                </div>
                <div>
                    <span style="color:#8a6477;font-size:11px;display:block;">NO. TELEPON / WA</span>
                    <span id="detPhone" style="color:#52293e;">-</span>
                </div>
            </div>
        </div>

        <button class="btn btn-primary" type="submit" style="padding:10px 20px;">
            Proses Peminjaman
        </button>
    </form>
</section>

<script>
function detectStudentInfo() {
    const sel = document.getElementById('studentSelect');
    const box = document.getElementById('detectedStudentBox');
    if (!sel || !box) return;
    const opt = sel.options[sel.selectedIndex];
    if (!opt || !opt.value) {
        box.style.display = 'none';
        return;
    }
    document.getElementById('detName').textContent = opt.getAttribute('data-name') || '-';
    document.getElementById('detNisKelas').textContent = 'NIM: ' + (opt.getAttribute('data-nis') || '-') + ' · Kelas: ' + (opt.getAttribute('data-kelas') || '-');
    document.getElementById('detPhone').textContent = opt.getAttribute('data-phone') || '-';
    box.style.display = 'block';
}
</script>

<?php if ($pickupRequests): ?>
<section class="card table-card" style="margin-bottom:24px;">
    <h2>Permintaan Ambil di Tempat Menunggu Konfirmasi</h2>
    <table>
        <thead>
            <tr>
                <th>Siswa</th>
                <th>Buku</th>
                <th>Batas Pengambilan</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($pickupRequests as $request): ?>
            <tr>
                <td>
                    <b><?= e($request['name']) ?></b>
                    <br><small><?= e($request['kelas'] ?? '-') ?> · NIM: <?= e($request['nis'] ?? $request['member_id']) ?></small>
                </td>
                <td>
                    <b><?= e($request['title']) ?></b>
                    <br><small><?= e($request['book_id']) ?></small>
                </td>
                <td><?= date_id($request['pickup_deadline'], true) ?></td>
                <td>
                    <form method="post">
                        <input type="hidden" name="confirm_pickup" value="<?= (int)$request['id'] ?>">
                        <button class="success">Setujui Peminjaman</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</section>
<?php endif; ?>

<?php if ($deliveryRequests): ?>
<section class="card table-card delivery-queue" style="margin-bottom:24px;">
    <h2>Pengiriman Menunggu Tindakan Admin</h2>
    <p class="muted">Setelah pembayaran user tercatat, serahkan paket ke kurir atau batalkan dengan catatan yang akan tampil di akun user.</p>
    <table>
        <thead>
            <tr>
                <th>Siswa</th>
                <th>Buku</th>
                <th>Alamat pengiriman</th>
                <th>Pembayaran / estimasi</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($deliveryRequests as $request): ?>
            <tr>
                <td><b><?= e($request['name']) ?></b><br><small><?= e($request['kelas'] ?? '-') ?> · NIM: <?= e($request['nis'] ?? $request['member_id']) ?></small></td>
                <td><b><?= e($request['title']) ?></b><br><small><?= e($request['book_id']) ?></small></td>
                <td><?= e($request['delivery_address'] ?? '-') ?></td>
                <td><?= date_id($request['paid_at'], true) ?><br><small>Estimasi dihitung setelah diserahkan ke kurir</small></td>
                <td>
                    <div class="delivery-actions">
                        <form method="post">
                            <button type="submit" class="success" name="handoff_delivery" value="<?= (int)$request['id'] ?>">Serahkan ke kurir</button>
                        </form>
                        <form method="post" class="delivery-cancel-form">
                            <label for="admin-note-<?= (int)$request['id'] ?>">Catatan pembatalan untuk user</label>
                            <textarea id="admin-note-<?= (int)$request['id'] ?>" name="admin_note" rows="2" required maxlength="1000" placeholder="Jelaskan alasan pembatalan"></textarea>
                            <button type="submit" class="danger" name="cancel_delivery" value="<?= (int)$request['id'] ?>">Batalkan pengiriman</button>
                        </form>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</section>
<?php endif; ?>

<form class="card admin-id-search" method="get">
    <input name="member_id" value="<?= e($filterMember) ?>" placeholder="Cari nama siswa / NIM...">
    <input name="book_id" value="<?= e($filterBook) ?>" placeholder="Cari judul / ID buku...">
    <button type="submit" class="btn btn-primary">Cari</button>
    <a class="button secondary btn btn-secondary" href="<?= e(url('admin/borrowing.php')) ?>">Reset</a>
</form>

<section class="card table-card">
    <h2 style="margin:0;padding:16px 20px;font-size:16px;">Daftar Peminjaman Buku Siswa</h2>
    <table>
        <thead>
            <tr>
                <th>Siswa & Kelas</th>
                <th>Alamat Siswa</th>
                <th>Buku</th>
                <th>Tanggal Pinjam</th>
                <th>Jatuh Tempo</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($data as $row): ?>
            <tr>
                <td>
                    <b><?= e($row['name']) ?></b>
                    <br><small class="muted"><?= e($row['kelas'] ?? '-') ?> · NIM: <?= e($row['nis'] ?? $row['member_id']) ?></small>
                </td>
                <td style="max-width:220px;font-size:12px;color:var(--muted);">
                    <?= e($row['address'] ?? ($row['delivery_address'] ?? '-')) ?>
                </td>
                <td>
                    <b><?= e($row['title']) ?></b>
                    <br><small class="muted"><?= e($row['book_id']) ?></small>
                </td>
                <td><?= in_array($row['status'], ['active', 'overdue', 'returned'], true) ? date_id($row['borrowed_at']) : '—' ?></td>
                <td><?= in_array($row['status'], ['active', 'overdue', 'returned'], true) ? date_id($row['due_date']) : '—' ?></td>
                <td><?= status_badge($row['status']) ?></td>
                <td>
                    <?php if (in_array($row['status'], ['active', 'overdue', 'pickup_pending', 'courier_pending', 'in_transit'], true)): ?>
                        <form method="post" action="<?= e(url('admin/returns.php')) ?>" onsubmit="return confirm('Selesaikan peminjaman ini dan tandai buku sudah dikembalikan?')">
                            <input type="hidden" name="borrowing_id" value="<?= (int)$row['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-primary">Selesaikan</button>
                        </form>
                    <?php else: ?>
                        —
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (!$data): ?>
            <tr>
                <td colspan="7" class="muted" style="text-align:center;padding:24px;">Belum ada riwayat peminjaman.</td>
            </tr>
            <?php endif; ?>
        </tbody>
    </table>
</section>
<?php page_foot(true); ?>
