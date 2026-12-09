<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Permintaan Peminjaman Buku</title>
</head>
<body style="font-family: 'Plus Jakarta Sans', 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; line-height: 1.6; color: #27101c; max-width: 600px; margin: 0 auto; padding: 20px; background-color: #fdf6f9;">
    <div style="background: linear-gradient(135deg, #ec4899 0%, #db2777 100%); padding: 30px; border-radius: 16px 16px 0 0; text-align: center;">
        <h1 style="color: white; margin: 0; font-size: 24px;">📚 Bookify</h1>
        <p style="color: #fce7f3; margin: 5px 0 0 0;">Perpustakaan SMA GLITZ</p>
    </div>
    <div style="background: #fff; padding: 30px; border-radius: 0 0 16px 16px; box-shadow: 0 10px 28px -5px rgba(157, 23, 77, 0.12); border: 1px solid #f3e1ea;">
        <h2 style="color: #9d174d; margin-top: 0; font-size: 20px; font-weight: 700;">Permintaan Peminjaman Terkirim</h2>
        <p>Halo <strong><?= htmlspecialchars($userName) ?></strong>,</p>
        <p>Permintaan peminjaman buku Anda telah berhasil dikirim. Berikut detailnya:</p>
        
        <div style="background: #fdf2f8; padding: 20px; border-radius: 12px; border-left: 4px solid #ec4899; margin: 20px 0;">
            <p style="margin: 5px 0;"><strong>ID Peminjaman:</strong> #<?= $borrowingId ?></p>
            <p style="margin: 5px 0;"><strong>Buku:</strong> <?= htmlspecialchars($bookTitle) ?></p>
            <p style="margin: 5px 0;"><strong>ID Buku:</strong> <?= htmlspecialchars($bookId) ?></p>
            <p style="margin: 5px 0;"><strong>Pengarang:</strong> <?= htmlspecialchars($author) ?></p>
            <p style="margin: 5px 0;"><strong>Metode:</strong> <?= htmlspecialchars($method) ?></p>
            <?php if ($method === 'Dikirim ke alamat'): ?>
            <p style="margin: 5px 0;"><strong>Alamat:</strong> <?= htmlspecialchars($address) ?></p>
            <?php endif; ?>
        </div>
        
        <p style="color: #52293e; font-size: 14px;">
            <?php if ($method === 'Ambil di tempat'): ?>
                Admin akan memproses permintaan Anda. Masa pinjam 1 hari dimulai setelah persetujuan admin.
            <?php else: ?>
                Silakan selesaikan pembayaran biaya pengiriman dalam 3 jam. Setelah pembayaran, admin akan menyerahkan paket ke kurir.
            <?php endif; ?>
        </p>
        
        <p style="margin-top: 30px; padding-top: 20px; border-top: 1px solid #f3e1ea; color: #8a6477; font-size: 12px;">
            Email ini dikirim otomatis oleh sistem Bookify. Jangan balas email ini.
        </p>
    </div>
</body>
</html>
