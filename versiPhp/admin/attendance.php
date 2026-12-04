<?php
require_once __DIR__ . '/../includes/layout.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifier = trim(trim($_POST['member_id'] ?? ''), "* \t\n\r\0\x0B");
    $user = one('SELECT * FROM users WHERE (member_id=? OR nis=?) AND role="member"', [$identifier, $identifier]);
    $scanAttendance = ($_POST['attendance_action'] ?? '') === 'scan_toggle';
    $scanFailed = false;

    if (!$user) {
        flash('Anggota tidak ditemukan.', 'error');
        $scanFailed = $scanAttendance;
    } elseif ($user['status'] !== 'active') {
        flash('Akun anggota tidak aktif.', 'error');
        $scanFailed = $scanAttendance;
    } else {
        $active = one('SELECT * FROM attendances WHERE user_id=? AND check_out IS NULL ORDER BY check_in DESC', [$user['id']]);
        $timestamp = (new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta')))->format('Y-m-d H:i:s');
        if ($active) {
            $checkedInAt = new DateTimeImmutable($active['check_in'], new DateTimeZone('Asia/Jakarta'));
            $checkedOutAt = new DateTimeImmutable($timestamp, new DateTimeZone('Asia/Jakarta'));
            $duration = max(0, (int)floor(($checkedOutAt->getTimestamp() - $checkedInAt->getTimestamp()) / 60));
            execute('UPDATE attendances SET check_out=?,duration=? WHERE id=?', [$timestamp, $duration, $active['id']]);
            $message = 'Check-out ' . $user['name'] . ' berhasil. Durasi kunjungan: ' . format_attendance_duration($duration) . '.';
        } else {
            execute('INSERT INTO attendances(user_id,check_in) VALUES(?,?)', [$user['id'], $timestamp]);
            $message = 'Check-in ' . $user['name'] . ' berhasil. Status: masih di perpustakaan.';
        }
        flash(($scanAttendance ? 'Scan barcode berhasil. ' : '') . $message);
    }
    redirect('admin/attendance.php' . ($scanFailed ? '?scan=failed' : ''));
}

$scanFailedOnLoad = ($_GET['scan'] ?? '') === 'failed';
$memberId = trim($_GET['member_id'] ?? '');
$data = rows('SELECT a.*,u.name,u.member_id,u.nis FROM attendances a JOIN users u ON u.id=a.user_id WHERE u.member_id LIKE ? OR u.nis LIKE ? ORDER BY a.check_in DESC LIMIT 100', ['%' . $memberId . '%', '%' . $memberId . '%']);
$members = rows('SELECT member_id,nis,name,kelas FROM users WHERE role="member" AND status="active" ORDER BY name');

page_head('Absensi Siswa', true);
admin_heading('Absensi Kunjungan', 'Check-in dan check-out kehadiran siswa di perpustakaan SMA GLITZ');
?>
<section class="modal attendance-scanner">
    <div>
        <h2>Scan Barcode NIM</h2>
        <p>Scan pertama mencatat check-in. Scan barcode yang sama lagi saat siswa keluar untuk mencatat check-out dan durasi kunjungan.</p>
        <video id="attendance-camera" playsinline muted></video>
        <div class="attendance-scan-actions">
            <button type="button" id="start-attendance-camera">Aktifkan kamera</button>
            <button type="button" id="stop-attendance-camera" class="button secondary" disabled>Matikan kamera</button>
        </div>
        <p id="attendance-scan-status" class="muted" role="status">Arahkan kamera ke barcode NIM siswa yang terdaftar.</p>
        <div id="attendance-scan-notification" class="attendance-scan-notification <?= $scanFailedOnLoad ? 'is-error' : '' ?>" role="status" aria-live="polite" <?= $scanFailedOnLoad ? '' : 'hidden' ?>><?= $scanFailedOnLoad ? 'Scan barcode gagal. Silakan lanjutkan absensi secara manual.' : '' ?></div>
        <form method="post" id="attendance-scan-form">
            <input type="hidden" name="attendance_action" value="scan_toggle">
            <input type="hidden" name="member_id" id="attendance-scan-nim" value="">
        </form>
    </div>
</section>
<section class="modal attendance-manual-entry" id="attendance-manual-entry" <?= $scanFailedOnLoad ? '' : 'hidden' ?>>
    <h2>Absensi manual</h2>
    <p>Gunakan formulir ini jika barcode tidak berhasil dipindai.</p>
    <form method="post">
        <div class="form-row">
            <label>Pilih Siswa untuk Check-in / Check-out Manual</label>
            <select name="member_id" required>
                <option value="">Pilih siswa</option>
                <?php foreach ($members as $memberOption): ?>
                    <option value="<?= e($memberOption['nis'] ?: $memberOption['member_id']) ?>"><?= e($memberOption['name'].' ('.$memberOption['kelas'].' · NIM: '.($memberOption['nis'] ?: $memberOption['member_id']).')') ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button class="btn btn-primary">Check-in / Check-out Manual</button>
    </form>
</section>
<form class="card admin-id-search" method="get">
    <input name="member_id" value="<?= e($memberId) ?>" placeholder="Filter NIM siswa">
    <button type="submit" class="btn btn-primary">Terapkan filter</button>
    <a class="button secondary btn btn-secondary" href="<?= e(url('admin/attendance.php')) ?>">Reset</a>
</form>
<section class="card table-card"><table><thead><tr><th>Siswa</th><th>Masuk</th><th>Keluar</th><th>Durasi</th></tr></thead><tbody>
<?php foreach ($data as $row): ?>
    <tr><td><?= e($row['name']) ?><br><small class="muted">NIM <?= e($row['nis'] ?: $row['member_id']) ?></small></td><td><?= date_id($row['check_in'], true) ?></td><td><?= date_id($row['check_out'], true) ?></td><td><?= $row['duration'] === null ? 'Masih di perpustakaan' : e(format_attendance_duration((int)$row['duration'])) ?></td></tr>
<?php endforeach; ?>
<?php if (!$data): ?><tr><td colspan="4" class="muted">Tidak ada data absensi.</td></tr><?php endif; ?>
</tbody></table></section>
<script>
(() => {
    const video = document.getElementById('attendance-camera');
    const startButton = document.getElementById('start-attendance-camera');
    const stopButton = document.getElementById('stop-attendance-camera');
    const status = document.getElementById('attendance-scan-status');
    const notification = document.getElementById('attendance-scan-notification');
    const manualEntry = document.getElementById('attendance-manual-entry');
    const scanForm = document.getElementById('attendance-scan-form');
    let stream;
    let scanning = false;
    let submitting = false;
    let detector;
    let scanTimeout;
    let readErrors = 0;

    function stopCamera() {
        scanning = false;
        if (scanTimeout) window.clearTimeout(scanTimeout);
        scanTimeout = undefined;
        if (stream) stream.getTracks().forEach(track => track.stop());
        stream = undefined;
        video.srcObject = null;
        startButton.disabled = false;
        stopButton.disabled = true;
    }

    function showNotification(message, type) {
        status.textContent = message;
        notification.textContent = message;
        notification.className = `attendance-scan-notification is-${type}`;
        notification.hidden = false;
    }

    function showManualFallback(message) {
        stopCamera();
        manualEntry.hidden = false;
        showNotification(message, 'error');
    }

    async function scanFrame() {
        if (!scanning || submitting) return;
        try {
            let codes = [];
            if (detector) {
                try {
                    codes = await detector.detect(video);
                } catch (error) {
                    detector = undefined;
                }
            }
            if (!scanning || submitting) return;
            const identifier = codes.map(code => code.rawValue.trim()).find(value => value !== '');
            if (identifier) {
                document.getElementById('attendance-scan-nim').value = identifier;
                showNotification('Barcode terbaca. Absensi sedang disimpan…', 'success');
                submitting = true;
                stopCamera();
                scanForm.submit();
                return;
            }
            readErrors = 0;
        } catch (error) {
            readErrors++;
            if (readErrors >= 3) {
                showManualFallback('Kamera gagal membaca barcode. Silakan lanjutkan absensi secara manual.');
                return;
            }
        }
        if (scanning) window.setTimeout(scanFrame, 250);
    }

    startButton.addEventListener('click', async () => {
        manualEntry.hidden = true;
        notification.hidden = true;
        readErrors = 0;
        detector = undefined;
        if (!navigator.mediaDevices?.getUserMedia) {
            showManualFallback('Browser tidak dapat mengakses kamera. Silakan lanjutkan absensi secara manual.');
            return;
        }
        try {
            if ('BarcodeDetector' in window) {
                try {
                    const formats = await BarcodeDetector.getSupportedFormats();
                    if (formats.length) detector = new BarcodeDetector({ formats });
                } catch (error) {
                    detector = undefined;
                }
            }
            if (!detector) {
                showManualFallback('Browser ini tidak mendukung pemindaian barcode. Silakan lanjutkan absensi secara manual.');
                return;
            }
            stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' }, audio: false });
            video.srcObject = stream;
            await video.play();
            scanning = true;
            startButton.disabled = true;
            stopButton.disabled = false;
            showNotification('Kamera aktif. Arahkan ke barcode NIM siswa.', 'info');
            scanTimeout = window.setTimeout(() => {
                if (scanning) showManualFallback('Barcode tidak terdeteksi. Silakan lanjutkan absensi secara manual.');
            }, 15000);
            scanFrame();
        } catch (error) {
            stopCamera();
            manualEntry.hidden = false;
            showNotification('Kamera tidak dapat diakses. Periksa izin browser, lalu gunakan absensi manual.', 'error');
        }
    });

    stopButton.addEventListener('click', () => {
        showManualFallback('Pemindaian dihentikan. Silakan lanjutkan absensi secara manual.');
    });
})();
</script>
<?php page_foot(true); ?>
