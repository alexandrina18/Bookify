<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Pengingat Pembayaran Denda</title>
</head>
<body style="font-family: 'Plus Jakarta Sans', 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; line-height: 1.6; color: #27101c; max-width: 600px; margin: 0 auto; padding: 20px; background-color: #fdf6f9;">
    <div style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); padding: 30px; border-radius: 16px 16px 0 0; text-align: center;">
        <h1 style="color: white; margin: 0; font-size: 24px;">📚 Bookify</h1>
        <p style="color: #fef3c7; margin: 5px 0 0 0;">Perpustakaan SMA GLITZ</p>
    </div>
    <div style="background: #fff; padding: 30px; border-radius: 0 0 16px 16px; box-shadow: 0 10px 28px -5px rgba(157, 23, 77, 0.12); border: 1px solid #f3e1ea;">
        <h2 style="color: #d97706; margin-top: 0; font-size: 20px; font-weight: 700;">⏰ Pengingat Pembayaran Denda</h2>
        <p>Halo <strong><?= htmlspecialchars($userName) ?></strong>,</p>
        <p>Anda masih memiliki denda yang belum dibayar. Harap segera lunasi denda tersebut.</p>
        
        <div style="background: #fffbeb; padding: 20px; border-radius: 12px; border-left: 4px solid #f59e0b; margin: 20px 0;">
            <p style="margin: 5px 0;"><strong>ID Denda:</strong> #<?= $fineId ?></strong></p>
            <p style="margin: 5px 0;"><strong>ID Peminjaman:</strong> #<?= $borrowingId ?></p>
            <p style="margin: 5px 0;"><strong>Buku:</strong> <?= htmlspecialchars($bookTitle) ?></p>
            <p style="margin: 5px 0;"><strong>ID Buku:</strong> <?= htmlspecialchars($bookId) ?></p>
            <p style="margin: 5px 0;"><strong>Keterlambatan:</strong> <?= $daysLate ?> hari</p>
            <p style="margin: 5px 0;"><strong>Jumlah Denda:</strong> <span style="color: #dc2626; font-weight: bold; font-size: 18px;">Rp <?= number_format($amount, 0, ',', '.') ?></span></p>
        </div>
        
        <p style="color: #52293e; font-size: 14px;">
            Silakan datang ke perpustakaan untuk membayar denda. Anda tidak dapat meminjam buku baru sebelum denda dilunasi.
        </p>
        
        <p style="margin-top: 30px; padding-top: 20px; border-top: 1px solid #f3e1ea; color: #8a6477; font-size: 12px;">
            Email ini dikirim otomatis oleh sistem Bookify.
        </p>
    </div>
</body>
</html>
