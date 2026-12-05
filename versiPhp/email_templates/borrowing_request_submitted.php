<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Permintaan Peminjaman Buku</title>
</head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px;">
    <div style="background: linear-gradient(135deg, #db2777 0%, #9d174d 100%); padding: 30px; border-radius: 10px 10px 0 0; text-align: center;">
        <h1 style="color: white; margin: 0; font-size: 24px;">📚 Bookify</h1>
        <p style="color: #fce7f3; margin: 5px 0 0 0;">Perpustakaan SMA GLITZ</p>
    </div>
    <div style="background: #fff; padding: 30px; border-radius: 0 0 10px 10px; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
        <h2 style="color: #db2777; margin-top: 0;">Permintaan Peminjaman Terkirim</h2>
        <p>Halo <strong><?= htmlspecialchars($userName) ?></strong>,</p>
        <p>Permintaan peminjaman buku Anda telah berhasil dikirim. Berikut detailnya:</p>
        
        <div style="background: #fdf2f8; padding: 20px; border-radius: 8px; border-left: 4px solid #db2777; margin: 20px 0;">
            <p style="margin: 5px 0;"><strong>ID Peminjaman:</strong> #<?= $borrowingId ?></p>
            <p style="margin: 5px 0;"><strong>Buku:</strong> <?= htmlspecialchars($bookTitle) ?></p>
            <p style="margin: 5px 0;"><strong>ID Buku:</strong> <?= htmlspecialchars($bookId) ?></p>
            <p style="margin: 5px 0;"><strong>Pengarang:</strong> <?= htmlspecialchars($author) ?></p>
            <p style="margin: 5px 0;"><strong>Metode:</strong> <?= htmlspecialchars($method) ?></p>
            <?php if ($method === 'Dikirim ke alamat'): ?>
            <p style="margin: 5px 0;"><strong>Alamat:</strong> <?= htmlspecialchars($address) ?></p>
            <?php endif; ?>
        </div>
        
        <p style="color: #666; font-size: 14px;">
            <?php if ($method === 'Ambil di tempat'): ?>
                Admin akan memproses permintaan Anda. Masa pinjam 7 hari dimulai setelah persetujuan admin.
            <?php else: ?>
                Silakan selesaikan pembayaran biaya pengiriman dalam 3 jam. Setelah pembayaran, admin akan menyerahkan paket ke kurir.
            <?php endif; ?>
        </p>
        
        <p style="margin-top: 30px; padding-top: 20px; border-top: 1px solid #eee; color: #666; font-size: 12px;">
            Email ini dikirim otomatis oleh sistem Bookify. Jangan balas email ini.
        </p>
    </div>
</body>
</html>
