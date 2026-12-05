<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buku Dikembalikan - Bookify</title>
</head>
<body style="margin: 0; padding: 0; font-family: Arial, sans-serif; background-color: #f5f5f5;">
    <div style="max-width: 600px; margin: 0 auto; background-color: #fffaf2; padding: 30px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
        <!-- Header -->
        <div style="text-align: center; padding-bottom: 20px; border-bottom: 2px solid #765238;">
            <h1 style="color: #765238; margin: 0; font-size: 28px;">📚 Bookify</h1>
            <p style="color: #765238; margin: 5px 0 0 0; font-size: 14px;">Perpustakaan SMA GLITZ</p>
        </div>

        <!-- Content -->
        <div style="padding: 30px 0;">
            <h2 style="color: #765238; margin: 0 0 20px 0; font-size: 22px;">Buku Dikembalikan</h2>
            
            <p style="color: #333; line-height: 1.6; margin: 0 0 15px 0;">
                Halo <strong><?= htmlspecialchars($userName) ?></strong>,
            </p>
            
            <p style="color: #333; line-height: 1.6; margin: 0 0 20px 0;">
                Buku yang Anda pinjam telah berhasil dikembalikan. Terima kasih telah mengembalikan buku tepat waktu<?php if ($daysLate > 0): ?>, meskipun terlambat <?= $daysLate ?> hari<?php endif; ?>.
            </p>

            <!-- Book Details -->
            <div style="background-color: #fff; padding: 20px; border-radius: 8px; border: 1px solid #e8dcc9; margin: 20px 0;">
                <h3 style="color: #765238; margin: 0 0 15px 0; font-size: 16px;">Detail Buku</h3>
                <table style="width: 100%; border-collapse: collapse;">
                    <tr>
                        <td style="padding: 8px 0; color: #666; font-weight: bold; width: 150px;">Judul Buku:</td>
                        <td style="padding: 8px 0; color: #333;"><?= htmlspecialchars($bookTitle) ?></td>
                    </tr>
                    <tr>
                        <td style="padding: 8px 0; color: #666; font-weight: bold;">Kode Buku:</td>
                        <td style="padding: 8px 0; color: #333;"><?= htmlspecialchars($bookId) ?></td>
                    </tr>
                    <tr>
                        <td style="padding: 8px 0; color: #666; font-weight: bold;">ID Peminjaman:</td>
                        <td style="padding: 8px 0; color: #333;">#<?= $borrowingId ?></td>
                    </tr>
                    <tr>
                        <td style="padding: 8px 0; color: #666; font-weight: bold;">Keterlambatan:</td>
                        <td style="padding: 8px 0; color: <?= $daysLate > 0 ? '#dc2626' : '#15803d' ?>; font-weight: bold;">
                            <?= $daysLate > 0 ? $daysLate . ' hari' : 'Tidak ada' ?>
                        </td>
                    </tr>
                </table>
            </div>

            <?php if ($hasFine): ?>
            <!-- Fine Notice -->
            <div style="background-color: #fee2e2; padding: 20px; border-radius: 8px; border: 1px solid #dc2626; margin: 20px 0;">
                <h3 style="color: #dc2626; margin: 0 0 10px 0; font-size: 16px;">⚠️ Denda Keterlambatan</h3>
                <p style="color: #333; line-height: 1.6; margin: 0 0 10px 0;">
                    Karena pengembalian terlambat <?= $daysLate ?> hari, Anda dikenakan denda sebesar:
                </p>
                <p style="color: #dc2626; font-size: 24px; font-weight: bold; margin: 0;">
                    Rp <?= number_format($fineAmount, 0, ',', '.') ?>
                </p>
                <p style="color: #333; line-height: 1.6; margin: 10px 0 0 0;">
                    Silakan lunasi denda di perpustakaan untuk dapat meminjam buku kembali.
                </p>
            </div>
            <?php endif; ?>

            <?php if (!$hasFine): ?>
            <!-- Success Message -->
            <div style="background-color: #dcfce7; padding: 20px; border-radius: 8px; border: 1px solid #15803d; margin: 20px 0;">
                <p style="color: #15803d; line-height: 1.6; margin: 0;">
                    ✅ Pengembalian tepat waktu! Tidak ada denda yang dikenakan.
                </p>
            </div>
            <?php endif; ?>

            <p style="color: #333; line-height: 1.6; margin: 20px 0 15px 0;">
                Anda dapat meminjam buku lain kembali di perpustakaan. Terima kasih telah menggunakan layanan Bookify!
            </p>
        </div>

        <!-- Footer -->
        <div style="padding-top: 20px; border-top: 2px solid #765238; text-align: center;">
            <p style="color: #666; margin: 0 0 10px 0; font-size: 12px;">
                Email ini dikirim otomatis oleh sistem Bookify
            </p>
            <p style="color: #666; margin: 0; font-size: 12px;">
                Perpustakaan SMA GLITZ
            </p>
        </div>
    </div>
</body>
</html>
