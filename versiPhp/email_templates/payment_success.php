<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Pembayaran Berhasil</title>
</head>
<body style="font-family: 'Plus Jakarta Sans', 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; line-height: 1.6; color: #27101c; max-width: 600px; margin: 0 auto; padding: 20px; background-color: #fdf6f9;">
    <div style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); padding: 30px; border-radius: 16px 16px 0 0; text-align: center;">
        <h1 style="color: white; margin: 0; font-size: 24px;">📚 Bookify</h1>
        <p style="color: #d1fae5; margin: 5px 0 0 0;">Perpustakaan SMA GLITZ</p>
    </div>
    <div style="background: #fff; padding: 30px; border-radius: 0 0 16px 16px; box-shadow: 0 10px 28px -5px rgba(157, 23, 77, 0.12); border: 1px solid #f3e1ea;">
        <h2 style="color: #059669; margin-top: 0; font-size: 20px; font-weight: 700;">💳 Pembayaran Berhasil</h2>
        <p>Halo <strong><?= htmlspecialchars($userName) ?></strong>,</p>
        <p>Pembayaran Anda telah berhasil diterima. Paket sedang disiapkan untuk dikirim.</p>
        
        <div style="background: #ecfdf5; padding: 20px; border-radius: 12px; border-left: 4px solid #10b981; margin: 20px 0;">
            <p style="margin: 5px 0;"><strong>ID Peminjaman:</strong> #<?= $borrowingId ?></p>
            <p style="margin: 5px 0;"><strong>Buku:</strong> <?= htmlspecialchars($bookTitle) ?></p>
            <p style="margin: 5px 0;"><strong>ID Buku:</strong> <?= htmlspecialchars($bookId) ?></p>
            <p style="margin: 5px 0;"><strong>Metode Pembayaran:</strong> <?= htmlspecialchars($paymentMethod) ?></p>
            <p style="margin: 5px 0;"><strong>Biaya:</strong> <?= htmlspecialchars($amount) ?></p>
            <p style="margin: 5px 0;"><strong>Waktu Pembayaran:</strong> <?= htmlspecialchars($paidAt) ?></p>
            <p style="margin: 5px 0;"><strong>Estimasi Tiba:</strong> <?= htmlspecialchars($estimatedDelivery) ?></p>
        </div>
        
        <p style="color: #52293e; font-size: 14px;">
            Admin akan menyerahkan paket ke kurir. Masa pinjam 1 hari dimulai setelah paket tiba.
        </p>
        
        <p style="margin-top: 30px; padding-top: 20px; border-top: 1px solid #f3e1ea; color: #8a6477; font-size: 12px;">
            Email ini dikirim otomatis oleh sistem Bookify.
        </p>
    </div>
</body>
</html>
