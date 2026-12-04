<?php
require_once __DIR__ . '/../includes/layout.php';
require_admin();

$csrfToken = $_SESSION['members_csrf_token'] ?? '';
if ($csrfToken === '') {
    $csrfToken = bin2hex(random_bytes(32));
    $_SESSION['members_csrf_token'] = $csrfToken;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postText = static function (string $key): string {
        $value = $_POST[$key] ?? '';
        return is_string($value) ? trim($value) : '';
    };
    $returnQuery = http_build_query(array_filter([
        'q' => $postText('return_q'),
        'kelas' => $postText('return_kelas'),
    ], static fn(string $value): bool => $value !== ''));
    $returnPath = 'admin/members.php' . ($returnQuery !== '' ? '?' . $returnQuery : '');
    $submittedToken = $_POST['csrf_token'] ?? '';

    if (!is_string($submittedToken) || !hash_equals($csrfToken, $submittedToken)) {
        flash('Permintaan tidak valid. Silakan coba lagi.', 'error');
        redirect($returnPath);
    }

    $studentIdInput = $_POST['id'] ?? null;
    $studentId = is_string($studentIdInput) ? filter_var($studentIdInput, FILTER_VALIDATE_INT) : false;
    $student = $studentId ? one('SELECT id FROM users WHERE id=? AND role="member"', [$studentId]) : null;
    $name = $postText('name');
    $nim = $postText('nis');
    $kelas = $postText('kelas');
    $email = $postText('email');
    $phone = $postText('phone');
    $gender = $postText('gender');
    $address = $postText('address');
    $status = $postText('status');
    $passwordInput = $_POST['password'] ?? '';
    $passwordValid = is_string($passwordInput);
    $password = $passwordValid ? $passwordInput : '';

    if (!$student) {
        flash('Data siswa tidak ditemukan.', 'error');
    } elseif ($name === '' || $nim === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        flash('Nama, NIM, dan email yang valid wajib diisi.', 'error');
    } elseif (!in_array($gender, ['', 'male', 'female', 'other'], true) || !in_array($status, ['active', 'inactive'], true)) {
        flash('Pilihan jenis kelamin atau status tidak valid.', 'error');
    } elseif (!$passwordValid) {
        flash('Password baru tidak valid.', 'error');
    } elseif ($password !== '' && strlen($password) < 8) {
        flash('Password baru minimal 8 karakter.', 'error');
    } else {
        $duplicate = one(
            'SELECT id FROM users WHERE id<>? AND (member_id=? OR nis=? OR email=?) LIMIT 1',
            [$studentId, $nim, $nim, $email]
        );

        if ($duplicate) {
            flash('NIM atau email tersebut sudah digunakan akun lain.', 'error');
        } else {
            $sql = 'UPDATE users SET member_id=?,nis=?,name=?,kelas=?,email=?,phone=?,gender=?,address=?,status=?,updated_at=CURRENT_TIMESTAMP';
            $params = [$nim, $nim, $name, $kelas, $email, $phone, $gender, $address, $status];
            if ($password !== '') {
                $sql .= ',password=?';
                $params[] = password_hash($password, PASSWORD_DEFAULT);
            }
            $sql .= ' WHERE id=? AND role="member"';
            $params[] = $studentId;
            execute($sql, $params);
            flash('Data siswa berhasil diperbarui.');
        }
    }

    redirect($returnPath);
}

$filter = trim($_GET['q'] ?? '');
$filterKelas = trim($_GET['kelas'] ?? '');

$sql = "SELECT u.*, 
        (SELECT COUNT(*) FROM borrowings b WHERE b.user_id = u.id AND b.status IN ('active', 'overdue')) AS active_borrowings,
        (SELECT COUNT(*) FROM fines f WHERE f.user_id = u.id AND f.status = 'unpaid') AS unpaid_fines
        FROM users u 
        WHERE u.role = 'member'";
$params = [];

if ($filter !== '') {
    $sql .= " AND (u.name LIKE ? OR u.member_id LIKE ? OR u.nis LIKE ? OR u.email LIKE ?)";
    $needle = '%' . $filter . '%';
    $params = array_merge($params, [$needle, $needle, $needle, $needle]);
}

if ($filterKelas !== '') {
    $sql .= " AND u.kelas = ?";
    $params[] = $filterKelas;
}

$sql .= " ORDER BY u.kelas ASC, u.name ASC";
$students = rows($sql, $params);

// Ambil daftar kelas untuk dropdown filter
$kelasList = rows("SELECT DISTINCT kelas FROM users WHERE role = 'member' AND kelas IS NOT NULL ORDER BY kelas");

page_head('Data Siswa SMA GLITZ', true);
admin_heading('Data Siswa SMA GLITZ', 'Kelola profil, password, dan status akun siswa.');
?>
<div class="card" style="margin-bottom:20px;border-left:4px solid #db2777;background:#ffffff;">
    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:14px;">
        <div style="display:flex;align-items:center;gap:14px;">
            <img src="<?= e(url('assets/sma-glitz-logo.jpg')) ?>" alt="Logo SMA GLITZ" style="width:48px;height:48px;object-fit:contain;border-radius:10px;background:#fff;padding:3px;border:1px solid #f3e1ea;box-shadow:0 3px 8px rgba(219,39,119,0.08);flex-shrink:0;">
            <div>
                <h3 style="margin:0 0 4px 0;font-size:16px;color:#4a0d2b;">Master Data Siswa SMA GLITZ</h3>
                <p class="muted" style="margin:0;font-size:13px;">
                    Direktori data lengkap siswa untuk keperluan peminjaman buku perpustakaan secara otomatis tanpa input alamat manual.
                </p>
            </div>
        </div>
        <span class="badge" style="background:#fdf2f8;color:#be185d;border:1px solid #fbcfe8;padding:6px 14px;font-size:12px;font-weight:700;">
            Total Terdaftar: <?= count($students) ?> Siswa
        </span>
    </div>
</div>

<form class="card admin-id-search" method="get" style="display:flex;gap:10px;margin-bottom:20px;flex-wrap:wrap;">
    <input name="q" value="<?= e($filter) ?>" placeholder="Cari NIM, nama siswa, atau email..." style="flex:1;min-width:220px;">
    <select name="kelas" style="width:auto;min-width:160px;">
        <option value="">-- Semua Kelas --</option>
        <?php foreach ($kelasList as $k): ?>
            <option value="<?= e($k['kelas']) ?>" <?= ($filterKelas === $k['kelas'] ? 'selected' : '') ?>>
                <?= e($k['kelas']) ?>
            </option>
        <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-primary">Filter</button>
    <a class="button secondary btn btn-secondary" href="<?= e(url('admin/members.php')) ?>">Reset</a>
</form>

<section class="card table-card">
    <div style="display:flex;align-items:center;justify-content:space-between;padding:16px 20px;">
        <h2 style="margin:0;font-size:16px;">Daftar Siswa SMA GLITZ</h2>
    </div>
    <table>
        <thead>
            <tr>
                <th>NIM</th>
                <th>Nama Lengkap</th>
                <th>Kelas</th>
                <th>Alamat Terdaftar</th>
                <th>No. Telepon / WA</th>
                <th>Email</th>
                <th>Pinjaman Aktif</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($students as $row): ?>
            <?php 
                $k = $row['kelas'] ?? '-';
                $badgeStyle = 'background:#e0f2fe;color:#0369a1;border:1px solid #bae6fd;';
                if (str_contains($k, 'XII')) {
                    $badgeStyle = 'background:#fef3c7;color:#92400e;border:1px solid #fde68a;';
                } elseif (str_contains($k, 'XI')) {
                    $badgeStyle = 'background:#e0e7ff;color:#3730a3;border:1px solid #c7d2fe;';
                } elseif (str_contains($k, 'X')) {
                    $badgeStyle = 'background:#dcfce7;color:#15803d;border:1px solid #86efac;';
                }
            ?>
            <tr>
                <td>
                    <strong style="color:#be185d;font-size:13px;"><?= e($row['nis'] ?? $row['member_id']) ?></strong>
                    <br><small class="muted"><?= e($row['member_id']) ?></small>
                </td>
                <td>
                    <b style="color:#4a0d2b;font-size:13px;"><?= e($row['name']) ?></b>
                    <br><small class="muted"><?= e(($row['gender'] ?? '') === 'female' ? 'Perempuan' : 'Laki-laki') ?></small>
                </td>
                <td>
                    <span class="badge" style="<?= $badgeStyle ?>font-weight:700;font-size:11px;padding:3px 9px;border-radius:6px;display:inline-block;letter-spacing:0.3px;">
                        <?= e($k) ?>
                    </span>
                </td>
                <td style="max-width:240px;font-size:12px;color:#334155;">
                    <?= e($row['address'] ?: 'Alamat belum diatur') ?>
                </td>
                <td style="color:#334155;"><?= e($row['phone'] ?: '-') ?></td>
                <td><small class="muted"><?= e($row['email']) ?></small></td>
                <td>
                    <?php if ((int)$row['active_borrowings'] > 0): ?>
                        <span class="badge badge-pending"><?= (int)$row['active_borrowings'] ?> buku</span>
                    <?php else: ?>
                        <span class="muted" style="font-size:12px;">0 buku</span>
                    <?php endif; ?>
                    <?php if ((int)$row['unpaid_fines'] > 0): ?>
                        <br><small style="color:#dc2626;font-weight:600;">Ada Denda</small>
                    <?php endif; ?>
                </td>
                <td><?= status_badge($row['status']) ?></td>
                <td>
                    <details class="member-row-edit">
                        <summary aria-label="Buka atau tutup form edit">
                            <span class="resource-summary-edit">Edit</span>
                            <span class="resource-summary-close" aria-hidden="true">×</span>
                        </summary>
                        <h2>Kelola Profil Siswa</h2>
                        <p class="muted"><?= e($row['name']) ?> · <?= e($row['nis'] ?? $row['member_id']) ?></p>
                        <form method="post">
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                            <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                            <input type="hidden" name="return_q" value="<?= e($filter) ?>">
                            <input type="hidden" name="return_kelas" value="<?= e($filterKelas) ?>">
                            <div class="member-edit-fields">
                                <label>Nama lengkap<input name="name" value="<?= e($row['name']) ?>" required></label>
                                <label>NIM<input name="nis" value="<?= e($row['nis'] ?? $row['member_id']) ?>" required></label>
                                <label>Kelas<input name="kelas" value="<?= e($row['kelas'] ?? '') ?>"></label>
                                <label>Email<input type="email" name="email" value="<?= e($row['email']) ?>" required></label>
                                <label>No. Telepon / WA<input name="phone" value="<?= e($row['phone'] ?? '') ?>"></label>
                                <label>Jenis kelamin
                                    <select name="gender">
                                        <option value="" <?= empty($row['gender']) ? 'selected' : '' ?>>Belum diatur</option>
                                        <option value="female" <?= ($row['gender'] ?? '') === 'female' ? 'selected' : '' ?>>Perempuan</option>
                                        <option value="male" <?= ($row['gender'] ?? '') === 'male' ? 'selected' : '' ?>>Laki-laki</option>
                                        <option value="other" <?= ($row['gender'] ?? '') === 'other' ? 'selected' : '' ?>>Lainnya</option>
                                    </select>
                                </label>
                                <label class="wide">Alamat<textarea name="address"><?= e($row['address'] ?? '') ?></textarea></label>
                                <label>Password baru<input type="password" name="password" minlength="8" autocomplete="new-password" placeholder="Kosongkan jika tidak diubah"></label>
                                <label>Status akun
                                    <select name="status" required>
                                        <option value="active" <?= $row['status'] === 'active' ? 'selected' : '' ?>>Aktif</option>
                                        <option value="inactive" <?= $row['status'] !== 'active' ? 'selected' : '' ?>>Nonaktif</option>
                                    </select>
                                </label>
                            </div>
                            <div class="member-edit-actions">
                                <button type="submit" class="success">Simpan Perubahan</button>
                            </div>
                        </form>
                    </details>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (!$students): ?>
            <tr>
                <td colspan="9" class="muted" style="text-align:center;padding:24px;">Tidak ada data siswa ditemukan.</td>
            </tr>
            <?php endif; ?>
        </tbody>
    </table>
</section>
<?php page_foot(true); ?>
