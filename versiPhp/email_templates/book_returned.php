<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buku Dikembalikan - Bookify</title>
</head>
<body style="margin: 0; padding: 0; font-family: 'Plus Jakarta Sans', 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background-color: #fdf6f9;">
    <div style="max-width: 600px; margin: 0 auto; background-color: #fff; padding: 30px; border-radius: 16px; box-shadow: 0 10px 28px -5px rgba(157, 23, 77, 0.12); border: 1px solid #f3e1ea;">
        <!-- Header -->
        <div style="text-align: center; padding-bottom: 20px; border-bottom: 2px solid #ec4899;">
            <h1 style="color: #9d174d; margin: 0; font-size: 28px;">📚 Bookify</h1>
            <p style="color: #ec4899; margin: 5px 0 0 0; font-size: 14px;">Perpustakaan SMA GLITZ</p>
        </div>

        <!-- Content -->
        <div style="padding: 30px 0;">
            <h2 style="color: #9d174d; margin: 0 0 20px 0; font-size: 20px; font-weight: 700;">Buku Dikembalikan</h2>
            
            <p style="color: #27101c; line-height: 1.6; margin: 0 0 15px 0;">
                Halo <strong><?= htmlspecialchars($userName) ?></strong>,
            </p>
            
            <p style="color: #27101c; line-height: 1.6; margin: 0 0 20px 0;">
                Buku yang Anda pinjam telah berhasil dikembalikan. Terima kasih telah mengembalikan buku tepat waktu<?php if ($daysLate > 0): ?>, meskipun terlambat <?= $daysLate ?> hari<?php endif; ?>.
            </p>

            <!-- Book Details -->
            <div style="background-color: #fdf2f8; padding: 20px; border-radius: 12px; border: 1px solid #f3e1ea; margin: 20px 0;">
                <h3 style="color: #9d174d; margin: 0 0 15px 0; font-size: 16px; font-weight: 700;">Detail Buku</h3>
                <table style="width: 100%; border-collapse: collapse;">
                    <tr>
                        <td style="padding: 8px 0; color: #52293e; font-weight: bold; width: 150px;">Judul Buku:</td>
                        <td style="padding: 8px 0; color: #27101c;"><?= htmlspecialchars($bookTitle) ?></td>
                    </tr>
                    <tr>
                        <td style="padding: 8px 0; color: #52293e; font-weight: bold;">Kode Buku:</td>
                        <td style="padding: 8px 0; color: #27101c;"><?= htmlspecialchars($bookId) ?></td>
                    </tr>
                    <tr>
                        <td style="padding: 8px 0; color: #52293e; font-weight: bold;">ID Peminjaman:</td>
                        <td style="padding: 8px 0; color: #27101c;">#<?= $borrowingId ?></td>
                    </tr>
                    <tr>
                        <td style="padding: 8px 0; color: #52293e; font-weight: bold;">Keterlambatan:</td>
                        <td style="padding: 8px 0; color: <?= $daysLate > 0 ? '#dc2626' : '#15803d' ?>; font-weight: bold;">
                            <?= $daysLate > 0 ? $daysLate . ' hari' : 'Tidak ada' ?>
                        </td>
                    </tr>
                </table>
            </div>

            <?php if ($hasFine): ?>
            <!-- Fine Notice -->
            <div style="background-color: #fef2f2; padding: 20px; border-radius: 12px; border: 1px solid #dc2626; margin: 20px 0;">
                <h3 style="color: #dc2626; margin: 0 0 10px 0; font-size: 16px; font-weight: 700;">⚠️ Denda Keterlambatan</h3>
                <p style="color: #27101c; line-height: 1.6; margin: 0 0 10px 0;">
                    Karena pengembalian terlambat <?= $daysLate ?> hari, Anda dikenakan denda sebesar:
                </p>
                <p style="color: #dc2626; font-size: 24px; font-weight: bold; margin: 0;">
                    Rp <?= number_format($fineAmount, 0, ',', '.') ?>
                </p>
                <p style="color: #27101c; line-height: 1.6; margin: 10px 0 0 0;">
                    Silakan lunasi denda di perpustakaan untuk dapat meminjam buku kembali.
                </p>
            </div>
            <?php endif; ?>

            <?php if (!$hasFine): ?>
            <!-- Success Message -->
            <div style="background-color: #ecfdf5; padding: 20px; border-radius: 12px; border: 1px solid #10b981; margin: 20px 0;">
                <p style="color: #059669; line-height: 1.6; margin: 0; font-weight: 600;">
                    ✅ Pengembalian tepat waktu! Tidak ada denda yang dikenakan.
                </p>
            </div>
            <?php endif; ?>

            <p style="color: #27101c; line-height: 1.6; margin: 20px 0 15px 0;">
                Anda dapat meminjam buku lain kembali di perpustakaan. Terima kasih telah menggunakan layanan Bookify!
            </p>
        </div>

        <!-- Footer -->
        <div style="padding-top: 20px; border-top: 2px solid #ec4899; text-align: center;">
            <p style="color: #8a6477; margin: 0 0 10px 0; font-size: 12px;">
                Email ini dikirim otomatis oleh sistem Bookify
            </p>
            <p style="color: #8a6477; margin: 0; font-size: 12px;">
                Perpustakaan SMA GLITZ
            </p>
        </div>
    </div>
</body>
</html>
