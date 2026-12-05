<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Denda Keterlambatan</title>
</head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px;">
    <div style="background: linear-gradient(135deg, #dc2626 0%, #991b1b 100%); padding: 30px; border-radius: 10px 10px 0 0; text-align: center;">
        <h1 style="color: white; margin: 0; font-size: 24px;">📚 Bookify</h1>
        <p style="color: #fee2e2; margin: 5px 0 0 0;">Perpustakaan SMA GLITZ</p>
    </div>
    <div style="background: #fff; padding: 30px; border-radius: 0 0 10px 10px; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
        <h2 style="color: #dc2626; margin-top: 0;">⚠️ Denda Keterlambatan</h2>
        <p>Halo <strong><?= htmlspecialchars($userName) ?></strong>,</p>
        <p>Buku yang Anda pinjam telah melewati batas waktu pengembalian. Denda telah diterapkan.</p>
        
        <div style="background: #fef2f2; padding: 20px; border-radius: 8px; border-left: 4px solid #dc2626; margin: 20px 0;">
            <p style="margin: 5px 0;"><strong>ID Denda:</strong> #<?= $fineId ?></p>
            <p style="margin: 5px 0;"><strong>ID Peminjaman:</strong> #<?= $borrowingId ?></p>
            <p style="margin: 5px 0;"><strong>Buku:</strong> <?= htmlspecialchars($bookTitle) ?></p>
            <p style="margin: 5px 0;"><strong>ID Buku:</strong> <?= htmlspecialchars($bookId) ?></p>
            <p style="margin: 5px 0;"><strong>Batas Pengembalian:</strong> <?= htmlspecialchars($dueDate) ?></p>
            <p style="margin: 5px 0;"><strong>Keterlambatan:</strong> <?= $daysLate ?> hari</p>
            <p style="margin: 5px 0;"><strong>Denda:</strong> <?= htmlspecialchars($amount) ?></p>
        </div>
        
        <p style="color: #666; font-size: 14px;">
            Silakan segera kembalikan buku dan bayar denda di perpustakaan.
        </p>
        
        <p style="margin-top: 30px; padding-top: 20px; border-top: 1px solid #eee; color: #666; font-size: 12px;">
            Email ini dikirim otomatis oleh sistem Bookify.
        </p>
    </div>
</body>
</html>
