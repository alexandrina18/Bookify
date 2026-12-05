<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Pembayaran Berhasil</title>
</head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px;">
    <div style="background: linear-gradient(135deg, #059669 0%, #047857 100%); padding: 30px; border-radius: 10px 10px 0 0; text-align: center;">
        <h1 style="color: white; margin: 0; font-size: 24px;">📚 Bookify</h1>
        <p style="color: #d1fae5; margin: 5px 0 0 0;">Perpustakaan SMA GLITZ</p>
    </div>
    <div style="background: #fff; padding: 30px; border-radius: 0 0 10px 10px; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
        <h2 style="color: #059669; margin-top: 0;">💳 Pembayaran Berhasil</h2>
        <p>Halo <strong><?= htmlspecialchars($userName) ?></strong>,</p>
        <p>Pembayaran Anda telah berhasil diterima. Paket sedang disiapkan untuk dikirim.</p>
        
        <div style="background: #ecfdf5; padding: 20px; border-radius: 8px; border-left: 4px solid #059669; margin: 20px 0;">
            <p style="margin: 5px 0;"><strong>ID Peminjaman:</strong> #<?= $borrowingId ?></p>
            <p style="margin: 5px 0;"><strong>Buku:</strong> <?= htmlspecialchars($bookTitle) ?></p>
            <p style="margin: 5px 0;"><strong>ID Buku:</strong> <?= htmlspecialchars($bookId) ?></p>
            <p style="margin: 5px 0;"><strong>Metode Pembayaran:</strong> <?= htmlspecialchars($paymentMethod) ?></p>
            <p style="margin: 5px 0;"><strong>Biaya:</strong> <?= htmlspecialchars($amount) ?></p>
            <p style="margin: 5px 0;"><strong>Waktu Pembayaran:</strong> <?= htmlspecialchars($paidAt) ?></p>
            <p style="margin: 5px 0;"><strong>Estimasi Tiba:</strong> <?= htmlspecialchars($estimatedDelivery) ?></p>
        </div>
        
        <p style="color: #666; font-size: 14px;">
            Admin akan menyerahkan paket ke kurir. Masa pinjam 7 hari dimulai setelah paket tiba.
        </p>
        
        <p style="margin-top: 30px; padding-top: 20px; border-top: 1px solid #eee; color: #666; font-size: 12px;">
            Email ini dikirim otomatis oleh sistem Bookify.
        </p>
    </div>
</body>
</html>
