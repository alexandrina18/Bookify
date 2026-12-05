<?php
require_once __DIR__ . '/../includes/layout.php';
require_admin();

// Create announcements table if not exists
pdo()->exec("CREATE TABLE IF NOT EXISTS announcements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    content TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

// Handle announcement submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_announcement'])) {
    $title = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');

    if ($title === '' || $content === '') {
        flash('Judul dan isi pengumuman wajib diisi.', 'error');
    } else {
        execute('INSERT INTO announcements (title, content) VALUES (?, ?)', [$title, $content]);
        flash('Pengumuman berhasil dibuat.', 'success');
        redirect('admin/dashboard.php');
    }
}

// Handle announcement deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_announcement'])) {
    $id = (int)($_POST['announcement_id'] ?? 0);
    if ($id > 0) {
        execute('DELETE FROM announcements WHERE id = ?', [$id]);
        flash('Pengumuman berhasil dihapus.', 'success');
    }
    redirect('admin/dashboard.php');
}

// Handle announcement update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_announcement'])) {
    $id = (int)($_POST['announcement_id'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');

    if ($title === '' || $content === '') {
        flash('Judul dan isi pengumuman wajib diisi.', 'error');
    } else {
        execute('UPDATE announcements SET title = ?, content = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?', [$title, $content, $id]);
        flash('Pengumuman berhasil diperbarui.', 'success');
        redirect('admin/dashboard.php');
    }
}

// Check if editing an announcement
$editingAnnouncement = null;
if (isset($_GET['edit'])) {
    $editingAnnouncement = one('SELECT * FROM announcements WHERE id = ?', [(int)$_GET['edit']]);
}

$stats = [
    ['Total Buku', count_of('books'), '#818cf8'], ['Total Siswa', count_of('users', "role='member'"), '#c084fc'],
    ['Total Penerbit', count_of('publishers'), '#34d399'], ['Pengunjung Aktif', count_of('attendances', 'check_out IS NULL'), '#fbbf24'],
    ['Dipinjam (Aktif)', count_of('borrowings', "status='active'"), '#60a5fa'], ['Terlambat', count_of('borrowings', "status='overdue'"), '#f87171'],
    ['Perpanjangan Pending', count_of('extensions', "status='pending'"), '#fb923c'], ['Total Denda', rupiah((int) (one("SELECT COALESCE(SUM(amount),0) AS amount FROM fines WHERE status='unpaid'")['amount'])), '#f472b6'],
];
$chart=[]; for ($i=6;$i>=0;$i--) { $date=date('Y-m-d', strtotime("-$i days")); $chart[]=['label'=>date('d/m',strtotime($date)), 'total'=>count_of('borrowings','date(borrowed_at)=?',[$date])]; }

// Get recent announcements
$announcements = rows('SELECT * FROM announcements ORDER BY created_at DESC LIMIT 5');

page_head('Dashboard Admin', true); admin_heading('Dashboard Perpustakaan SMA GLITZ', 'Ringkasan aktivitas dan sirkulasi buku hari ini');
?>
<section class="dashboard-stats"><?php foreach ($stats as [$label,$value,$color]): ?><div class="stat"><strong style="color:<?= e($color) ?>"><?= e($value) ?></strong><small><?= e($label) ?></small></div><?php endforeach; ?></section>
<section class="card" style="margin-bottom:24px"><h2 style="margin-top:0">Grafik Peminjaman</h2><p class="muted">7 hari terakhir</p><div class="chart"><?php $max=max(array_column($chart,'total')) ?: 1; foreach ($chart as $day): ?><div class="bar" title="<?= $day['total'] ?> peminjaman" style="height:<?= max(12, ($day['total'] / $max) * 125) ?>px"><span><?= e($day['label']) ?></span></div><?php endforeach; ?></div></section>
<section class="card" style="margin-bottom:24px">
    <h2 style="margin-top:0"><?= $editingAnnouncement ? 'Edit Pengumuman' : 'Buat Pengumuman' ?></h2>
    <form method="post">
        <?php if ($editingAnnouncement): ?>
            <input type="hidden" name="announcement_id" value="<?= (int)$editingAnnouncement['id'] ?>">
        <?php endif; ?>
        <div class="form-row">
            <label for="announcement_title">Judul Pengumuman</label>
            <input type="text" id="announcement_title" name="title" required placeholder="Masukkan judul pengumuman..." value="<?= e($editingAnnouncement['title'] ?? '') ?>">
        </div>
        <div class="form-row">
            <label for="announcement_content">Isi Pengumuman</label>
            <textarea id="announcement_content" name="content" required placeholder="Masukkan isi pengumuman..." rows="4"><?= e($editingAnnouncement['content'] ?? '') ?></textarea>
        </div>
        <?php if ($editingAnnouncement): ?>
            <button type="submit" name="update_announcement" class="btn btn-primary">Update Pengumuman</button>
            <a href="<?= e(url('admin/dashboard.php')) ?>" class="button secondary btn btn-secondary">Batal</a>
        <?php else: ?>
            <button type="submit" name="create_announcement" class="btn btn-primary">Buat Pengumuman</button>
        <?php endif; ?>
    </form>
</section>
<section class="card table-card">
    <h2>Pengumuman Terbaru</h2>
    <?php if ($announcements): ?>
    <table>
        <thead>
            <tr>
                <th>Judul</th>
                <th>Isi</th>
                <th>Tanggal</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($announcements as $row): ?>
            <tr>
                <td><b><?= e($row['title']) ?></b></td>
                <td><?= e(substr($row['content'], 0, 100)) ?><?php if (strlen($row['content']) > 100): ?>...<?php endif; ?></td>
                <td><?= date_id($row['created_at'], true) ?></td>
                <td>
                    <div class="actions">
                        <a href="<?= e(url('admin/dashboard.php?edit=' . (int)$row['id'])) ?>" class="btn btn-sm btn-secondary">Edit</a>
                        <form method="post" style="display:inline">
                            <input type="hidden" name="announcement_id" value="<?= (int)$row['id'] ?>">
                            <button type="submit" name="delete_announcement" class="btn btn-sm btn-danger" onclick="return confirm('Yakin ingin menghapus pengumuman ini?')">Hapus</button>
                        </form>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php else: ?>
    <p class="muted" style="padding: 20px; text-align: center;">Belum ada pengumuman.</p>
    <?php endif; ?>
</section>
<?php page_foot(true); ?>
