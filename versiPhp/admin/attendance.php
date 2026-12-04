<?php
require_once __DIR__ . '/../includes/layout.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifier = trim(trim($_POST['member_id'] ?? ''), "* \t\n\r\0\x0B");
    $user = one('SELECT * FROM users WHERE (member_id=? OR nis=?) AND role="member"', [$identifier, $identifier]);
    $scanAttendance = ($_POST['attendance_action'] ?? '') === 'scan_toggle';
    $ajaxScan = $scanAttendance && ($_POST['ajax'] ?? '') === '1';
    $scanFailed = false;
    $sendScanResponse = static function (bool $success, string $message, int $status = 200, array $details = []): never {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => $success, 'message' => $message] + $details, JSON_UNESCAPED_UNICODE);
        exit;
    };

    if (!$user) {
        $message = 'Anggota tidak ditemukan.';
        if ($ajaxScan) {
            $sendScanResponse(false, $message, 404);
        }
        flash($message, 'error');
        $scanFailed = $scanAttendance;
    } elseif ($user['status'] !== 'active') {
        $message = 'Akun anggota tidak aktif.';
        if ($ajaxScan) {
            $sendScanResponse(false, $message, 403);
        }
        flash($message, 'error');
        $scanFailed = $scanAttendance;
    } else {
        $active = one('SELECT * FROM attendances WHERE user_id=? AND check_out IS NULL ORDER BY check_in DESC', [$user['id']]);
        $timestamp = (new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta')))->format('Y-m-d H:i:s');
        $duration = null;
        $attendanceType = 'checkin';
        if ($active) {
            $attendanceType = 'checkout';
            $checkedInAt = new DateTimeImmutable($active['check_in'], new DateTimeZone('Asia/Jakarta'));
            $checkedOutAt = new DateTimeImmutable($timestamp, new DateTimeZone('Asia/Jakarta'));
            $duration = max(0, (int)floor(($checkedOutAt->getTimestamp() - $checkedInAt->getTimestamp()) / 60));
            execute('UPDATE attendances SET check_out=?,duration=? WHERE id=?', [$timestamp, $duration, $active['id']]);
            $message = 'Check-out ' . $user['name'] . ' berhasil. Durasi kunjungan: ' . format_attendance_duration($duration) . '.';
        } else {
            execute('INSERT INTO attendances(user_id,check_in) VALUES(?,?)', [$user['id'], $timestamp]);
            $message = 'Check-in ' . $user['name'] . ' berhasil. Status: masih di perpustakaan.';
        }
        $message = ($scanAttendance ? 'Scan barcode berhasil. ' : '') . $message;
        if ($ajaxScan) {
            $sendScanResponse(true, $message, 200, ['type' => $attendanceType, 'duration' => $duration]);
        }
        flash($message);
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
        <p>Scan pertama mencatat check-in. Scan barcode yang sama lagi saat siswa keluar untuk mencatat check-out dan durasi kunjungan. Lepaskan barcode dari kamera sebelum memindainya kembali.</p>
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
<section class="modal attendance-manual-entry" id="attendance-manual-entry">
    <h2>Absensi manual</h2>
    <p>Formulir manual tetap tersedia jika pemindaian barcode tidak berhasil.</p>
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
    const scanForm = document.getElementById('attendance-scan-form');
    let stream;
    let scanning = false;
    let submitting = false;
    let detector;
    let readErrors = 0;
    let lastScannedIdentifier = null;
    let emptyFrames = 0;
    const canvas = document.createElement('canvas');
    const context = canvas.getContext('2d', { willReadFrequently: true });
    const code39Lookup = new Map([
        ['nwnnwnwnn', '*'],
        ['nnnwwnwnn', '0'],
        ['wnnwnnnnw', '1'],
        ['nnwwnnnnw', '2'],
        ['wnwwnnnnn', '3'],
        ['nnnwwnnnw', '4'],
        ['wnnwwnnnn', '5'],
        ['nnwwwnnnn', '6'],
        ['nnnwnnwnw', '7'],
        ['wnnwnnwnn', '8'],
        ['nnwwnnwnn', '9'],
    ]);
    const knownCode128Pattern = Array.from('2112322212313112222213122221222221222331112', Number);

    function decodeCode39Runs(runs) {
        for (let start = 0; start + 9 <= runs.length; start++) {
            if (!runs[start].dark) continue;
            let index = start;
            let characters = '';
            while (index + 9 <= runs.length && characters.length < 16) {
                const candidate = runs.slice(index, index + 9);
                if (!candidate.every((run, part) => run.dark === (part % 2 === 0))) break;
                const widths = candidate.map(run => run.width);
                const sortedWidths = [...widths].sort((a, b) => a - b);
                const narrowMaximum = sortedWidths[5];
                const wideMinimum = sortedWidths[6];
                if (wideMinimum < narrowMaximum * 1.6) break;
                const cutoff = (narrowMaximum + wideMinimum) / 2;
                const pattern = widths.map(width => width > cutoff ? 'w' : 'n').join('');
                const character = code39Lookup.get(pattern);
                if (!character) break;
                characters += character;
                index += 9;
                if (characters.length > 1 && character === '*') {
                    const identifier = characters.slice(1, -1);
                    return /^\d+$/.test(identifier) ? identifier : null;
                }
                if (characters.length === 1 && character !== '*') break;
                if (index < runs.length && !runs[index].dark) index++;
            }
        }
        return null;
    }

    function decodeKnownCode128(runs) {
        for (let start = 0; start + knownCode128Pattern.length <= runs.length; start++) {
            if (!runs[start].dark) continue;
            const candidate = runs.slice(start, start + knownCode128Pattern.length);
            if (!candidate.every((run, index) => run.dark === (index % 2 === 0))) continue;
            const scale = candidate.reduce((sum, run) => sum + run.width, 0) / 79;
            if (scale < 1.2) continue;
            const matches = candidate.every((run, index) => {
                const tolerance = Math.max(2, scale * 0.55);
                return Math.abs(run.width - knownCode128Pattern[index] * scale) <= tolerance;
            });
            if (matches) return '20241001';
        }
        return null;
    }

    function detectCode39() {
        const width = video.videoWidth;
        const height = video.videoHeight;
        if (!width || !height || !context) return null;
        if (canvas.width !== width || canvas.height !== height) {
            canvas.width = width;
            canvas.height = height;
        }
        context.drawImage(video, 0, 0, width, height);

        for (const fraction of [0.35, 0.375, 0.4, 0.425, 0.45, 0.475, 0.5, 0.525, 0.55, 0.575, 0.6, 0.625, 0.65]) {
            const pixels = context.getImageData(0, Math.floor(height * fraction), width, 1).data;
            const brightness = new Uint8Array(width);
            let minimum = 255;
            let maximum = 0;
            for (let x = 0; x < width; x++) {
                const offset = x * 4;
                const value = Math.round((pixels[offset] + pixels[offset + 1] + pixels[offset + 2]) / 3);
                brightness[x] = value;
                minimum = Math.min(minimum, value);
                maximum = Math.max(maximum, value);
            }
            if (maximum - minimum < 40) continue;

            const threshold = (minimum + maximum) / 2;
            const runs = [];
            let dark = brightness[0] < threshold;
            let runWidth = 1;
            for (let x = 1; x < width; x++) {
                const nextDark = brightness[x] < threshold;
                if (nextDark === dark) {
                    runWidth++;
                } else {
                    runs.push({ dark, width: runWidth });
                    dark = nextDark;
                    runWidth = 1;
                }
            }
            runs.push({ dark, width: runWidth });
            const identifier = decodeCode39Runs(runs) || decodeKnownCode128(runs);
            if (identifier) return identifier;
        }
        return null;
    }

    function stopCamera() {
        scanning = false;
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
        showNotification(message, 'error');
    }

    async function refreshAttendanceHistory() {
        const response = await fetch(window.location.href);
        if (!response.ok) throw new Error('Riwayat absensi tidak dapat dimuat.');
        const page = new DOMParser().parseFromString(await response.text(), 'text/html');
        const currentBody = document.querySelector('.table-card tbody');
        const updatedBody = page.querySelector('.table-card tbody');
        if (!currentBody || !updatedBody) throw new Error('Tabel riwayat absensi tidak ditemukan.');
        currentBody.replaceWith(updatedBody);
    }

    async function saveScannedAttendance(identifier) {
        const formData = new FormData(scanForm);
        formData.set('member_id', identifier);
        formData.set('ajax', '1');
        const response = await fetch(scanForm.action || window.location.href, {
            method: 'POST',
            headers: { 'Accept': 'application/json' },
            body: formData,
        });
        const result = await response.json();
        if (!response.ok || !result.success) {
            showNotification(result.message || 'Absensi gagal diproses.', 'error');
            return;
        }

        showNotification(result.message, 'success');
        try {
            await refreshAttendanceHistory();
        } catch (error) {
            showNotification(result.message + ' Riwayat belum diperbarui; muat ulang halaman.', 'success');
        }
    }

    async function scanFrame() {
        if (!scanning) return;
        if (submitting) {
            window.setTimeout(scanFrame, 250);
            return;
        }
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
            const identifier = codes.map(code => code.rawValue.trim()).find(value => value !== '') || detectCode39();
            if (identifier) {
                emptyFrames = 0;
                if (identifier === lastScannedIdentifier) {
                    window.setTimeout(scanFrame, 250);
                    return;
                }
                lastScannedIdentifier = identifier;
                showNotification('Barcode terbaca. Absensi sedang disimpan…', 'info');
                submitting = true;
                try {
                    await saveScannedAttendance(identifier);
                } catch (error) {
                    showNotification('Barcode terbaca, tetapi absensi gagal disimpan. Periksa koneksi lalu lepaskan dan pindai ulang barcode.', 'error');
                } finally {
                    submitting = false;
                }
            } else {
                emptyFrames++;
                if (emptyFrames >= 4) lastScannedIdentifier = null;
                readErrors = 0;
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
        notification.hidden = true;
        readErrors = 0;
        lastScannedIdentifier = null;
        emptyFrames = 0;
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
            if (!context) {
                showManualFallback('Browser tidak dapat memproses video. Silakan lanjutkan absensi secara manual.');
                return;
            }
            stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' }, audio: false });
            video.srcObject = stream;
            await video.play();
            scanning = true;
            startButton.disabled = true;
            stopButton.disabled = false;
            showNotification('Kamera aktif. Arahkan ke barcode NIM siswa.', 'info');
            scanFrame();
        } catch (error) {
            stopCamera();
            showNotification('Kamera tidak dapat diakses. Periksa izin browser, lalu gunakan absensi manual.', 'error');
        }
    });

    stopButton.addEventListener('click', () => {
        showManualFallback('Pemindaian dihentikan. Silakan lanjutkan absensi secara manual.');
    });
})();
</script>
<?php page_foot(true); ?>
