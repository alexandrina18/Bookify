<?php
require_once __DIR__ . '/../includes/layout.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifier = trim($_POST['member_id'] ?? '');
    $user = one('SELECT * FROM users WHERE (member_id=? OR nis=?) AND role="member"', [$identifier, $identifier]);
    $scanCheckIn = ($_POST['attendance_action'] ?? '') === 'scan_checkin';
    $scanFailed = false;

    if (!$user) {
        flash('Anggota tidak ditemukan.', 'error');
        $scanFailed = $scanCheckIn;
    } elseif ($user['status'] !== 'active') {
        flash('Akun anggota tidak aktif.', 'error');
        $scanFailed = $scanCheckIn;
    } elseif ($scanCheckIn && $user['nis'] !== '20241001') {
        flash('Scan barcode gagal. Silakan lanjutkan absensi secara manual.', 'error');
        $scanFailed = true;
    } elseif ($scanCheckIn) {
        pdo()->beginTransaction();
        try {
            $activeVisits = rows('SELECT id,check_in FROM attendances WHERE user_id=? AND check_out IS NULL', [$user['id']]);
            $checkedOutAt = (new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta')))->format('Y-m-d H:i:s');
            foreach ($activeVisits as $visit) {
                $duration = max(0, (int)floor((time() - strtotime($visit['check_in'])) / 60));
                execute('UPDATE attendances SET check_out=?,duration=? WHERE id=?', [$checkedOutAt, $duration, $visit['id']]);
            }
            execute('INSERT INTO attendances(user_id,check_in) VALUES(?,?)', [$user['id'], $checkedOutAt]);
            pdo()->commit();
            flash('Scan barcode berhasil. Check-in ' . $user['name'] . ' tersimpan di riwayat kedatangan.');
        } catch (Throwable $error) {
            pdo()->rollBack();
            throw $error;
        }
    } else {
        $active = one('SELECT * FROM attendances WHERE user_id=? AND check_out IS NULL ORDER BY check_in DESC', [$user['id']]);
        if ($active) {
            $checkedOutAt = (new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta')))->format('Y-m-d H:i:s');
            $duration = max(0, (int)floor((time() - strtotime($active['check_in'])) / 60));
            execute('UPDATE attendances SET check_out=?,duration=? WHERE id=?', [$checkedOutAt, $duration, $active['id']]);
            flash('Check-out berhasil.');
        } else {
            $checkedInAt = (new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta')))->format('Y-m-d H:i:s');
            execute('INSERT INTO attendances(user_id,check_in) VALUES(?,?)', [$user['id'], $checkedInAt]);
            flash('Check-in berhasil.');
        }
    }
    redirect('admin/attendance.php' . ($scanFailed ? '?scan=failed' : ''));
}

$scanFailedOnLoad = ($_GET['scan'] ?? '') === 'failed';
$memberId = trim($_GET['member_id'] ?? '');
$data = rows('SELECT a.*,u.name,u.member_id,u.nis FROM attendances a JOIN users u ON u.id=a.user_id WHERE u.member_id LIKE ? OR u.nis LIKE ? ORDER BY a.check_in DESC LIMIT 100', ['%' . $memberId . '%', '%' . $memberId . '%']);
$members = rows('SELECT member_id,nis,name,kelas FROM users WHERE role="member" AND status="active" ORDER BY name');
$demoStudent = one('SELECT nis,name FROM users WHERE nis=? AND role="member"', ['20241001']);

page_head('Absensi Siswa', true);
admin_heading('Absensi Kunjungan', 'Check-in dan check-out kehadiran siswa di perpustakaan SMA GLITZ');
?>
<section class="modal attendance-scanner">
    <div>
        <h2>Scan Barcode NIM</h2>
        <p>Aktifkan kamera, lalu arahkan ke barcode demo. Setiap scan menambahkan riwayat kedatangan.</p>
        <video id="attendance-camera" playsinline muted></video>
        <div class="attendance-scan-actions">
            <button type="button" id="start-attendance-camera">Aktifkan kamera</button>
            <button type="button" id="stop-attendance-camera" class="button secondary" disabled>Matikan kamera</button>
        </div>
        <p id="attendance-scan-status" class="muted" role="status">Barcode yang didukung: NIM <?= e($demoStudent['nis'] ?? '20241001') ?>.</p>
        <div id="attendance-scan-notification" class="attendance-scan-notification <?= $scanFailedOnLoad ? 'is-error' : '' ?>" role="status" aria-live="polite" <?= $scanFailedOnLoad ? '' : 'hidden' ?>><?= $scanFailedOnLoad ? 'Scan barcode gagal. Silakan lanjutkan absensi secara manual.' : '' ?></div>
        <form method="post" id="attendance-scan-form">
            <input type="hidden" name="attendance_action" value="scan_checkin">
            <input type="hidden" name="member_id" id="attendance-scan-nim" value="">
        </form>
    </div>
    <div class="attendance-demo-barcode">
        <h3>Barcode demo</h3>
        <img src="<?= e(url('assets/barcode.jpg')) ?>" alt="Barcode NIM <?= e($demoStudent['nis'] ?? '20241001') ?>">
        <b><?= e($demoStudent['name'] ?? 'Siswa demo') ?> · NIM <?= e($demoStudent['nis'] ?? '20241001') ?></b>
        <a class="button secondary" href="<?= e(url('assets/barcode.jpg')) ?>" download="barcode.jpg">Unduh barcode.jpg</a>
        <small>Kamera memerlukan localhost atau HTTPS dan izin akses kamera.</small>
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
    <tr><td><?= e($row['name']) ?><br><small class="muted">NIM <?= e($row['nis'] ?: $row['member_id']) ?></small></td><td><?= date_id($row['check_in'], true) ?></td><td><?= date_id($row['check_out'], true) ?></td><td><?= $row['duration'] === null ? status_badge('active') : e($row['duration'] . ' menit') ?></td></tr>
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
    let detector;
    let scanTimeout;
    let readErrors = 0;
    const barcodePattern = '2112322212313112222213122221222221222331112';
    const expectedRuns = Array.from(barcodePattern, Number);
    const canvas = document.createElement('canvas');
    const context = canvas.getContext('2d', { willReadFrequently: true });

    function detectDemoBarcode() {
        const width = video.videoWidth;
        const height = video.videoHeight;
        if (!width || !height || !context) return false;
        canvas.width = width;
        canvas.height = height;

        for (const fraction of [0.42, 0.48, 0.54, 0.6]) {
            const pixels = (context.drawImage(video, 0, 0, width, height), context.getImageData(0, Math.floor(height * fraction), width, 1).data);
            const runs = [];
            let dark = pixels[0] + pixels[1] + pixels[2] < 390;
            let runWidth = 1;
            for (let x = 1; x < width; x++) {
                const offset = x * 4;
                const nextDark = pixels[offset] + pixels[offset + 1] + pixels[offset + 2] < 390;
                if (nextDark === dark) {
                    runWidth++;
                } else {
                    runs.push({ dark, width: runWidth });
                    dark = nextDark;
                    runWidth = 1;
                }
            }
            runs.push({ dark, width: runWidth });

            for (let start = 0; start + expectedRuns.length <= runs.length; start++) {
                if (!runs[start].dark) continue;
                const candidate = runs.slice(start, start + expectedRuns.length);
                const scale = candidate.reduce((sum, run) => sum + run.width, 0) / 79;
                if (scale < 1.2) continue;
                const matches = candidate.every((run, index) => {
                    const tolerance = Math.max(2, scale * 0.55);
                    return run.dark === (index % 2 === 0) && Math.abs(run.width - expectedRuns[index] * scale) <= tolerance;
                });
                if (matches) return true;
            }
        }
        return false;
    }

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
        if (!scanning) return;
        try {
            let codes = [];
            if (detector) {
                try {
                    codes = await detector.detect(video);
                } catch (error) {
                    detector = undefined;
                }
            }
            const nim = codes.map(code => code.rawValue.trim()).find(value => value === '20241001')
                || (detectDemoBarcode() ? '20241001' : null);
            if (nim) {
                document.getElementById('attendance-scan-nim').value = nim;
                showNotification('Barcode berhasil dibaca. Check-in sedang disimpan…', 'success');
                stopCamera();
                scanForm.submit();
                return;
            }
            readErrors = 0;
            if (codes.length) {
                showManualFallback('Barcode tidak cocok. Silakan lanjutkan absensi secara manual.');
                return;
            }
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
                    if (formats.includes('code_128')) detector = new BarcodeDetector({ formats: ['code_128'] });
                } catch (error) {
                    detector = undefined;
                }
            }
            stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' }, audio: false });
            video.srcObject = stream;
            await video.play();
            scanning = true;
            startButton.disabled = true;
            stopButton.disabled = false;
            showNotification('Kamera aktif. Arahkan ke barcode NIM 20241001.', 'info');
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
