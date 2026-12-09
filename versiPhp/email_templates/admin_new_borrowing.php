<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Permintaan Peminjaman Baru</title>
</head>
<body style="font-family: 'Plus Jakarta Sans', 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; line-height: 1.6; color: #27101c; max-width: 600px; margin: 0 auto; padding: 20px; background-color: #fdf6f9;">
    <div style="background: linear-gradient(135deg, #818cf8 0%, #6366f1 100%); padding: 30px; border-radius: 16px 16px 0 0; text-align: center;">
        <h1 style="color: white; margin: 0; font-size: 24px;">📚 Bookify</h1>
        <p style="color: #dbeafe; margin: 5px 0 0 0;">Perpustakaan SMA GLITZ - Admin</p>
    </div>
    <div style="background: #fff; padding: 30px; border-radius: 0 0 16px 16px; box-shadow: 0 10px 28px -5px rgba(157, 23, 77, 0.12); border: 1px solid #f3e1ea;">
        <h2 style="color: #6366f1; margin-top: 0; font-size: 20px; font-weight: 700;">📋 Permintaan Peminjaman Baru</h2>
        <p>Ada permintaan peminjaman buku baru dari siswa.</p>
        
        <div style="background: #eef2ff; padding: 20px; border-radius: 12px; border-left: 4px solid #818cf8; margin: 20px 0;">
            <h3 style="margin-top: 0; color: #6366f1; font-size: 16px; font-weight: 700;">Data Siswa</h3>
            <p style="margin: 5px 0;"><strong>Nama:</strong> <?= htmlspecialchars($studentName) ?></p>
            <p style="margin: 5px 0;"><strong>NIM:</strong> <?= htmlspecialchars($studentNis) ?></p>
            <p style="margin: 5px 0;"><strong>Kelas:</strong> <?= htmlspecialchars($studentClass) ?></p>
            <p style="margin: 5px 0;"><strong>Email:</strong> <?= htmlspecialchars($studentEmail) ?></p>
            
            <h3 style="margin-top: 15px; color: #6366f1; font-size: 16px; font-weight: 700;">Data Buku</h3>
            <p style="margin: 5px 0;"><strong>ID Peminjaman:</strong> #<?= $borrowingId ?></p>
            <p style="margin: 5px 0;"><strong>Buku:</strong> <?= htmlspecialchars($bookTitle) ?></p>
            <p style="margin: 5px 0;"><strong>ID Buku:</strong> <?= htmlspecialchars($bookId) ?></p>
            <p style="margin: 5px 0;"><strong>Pengarang:</strong> <?= htmlspecialchars($author) ?></p>
            <p style="margin: 5px 0;"><strong>Metode:</strong> <?= htmlspecialchars($method) ?></p>
            <p style="margin: 5px 0;"><strong>Waktu Permintaan:</strong> <?= htmlspecialchars($submittedAt) ?></p>
        </div>
        
        <p style="color: #52293e; font-size: 14px;">
            Silakan login ke panel admin untuk memproses permintaan ini.
        </p>
        
        <p style="margin-top: 30px; padding-top: 20px; border-top: 1px solid #f3e1ea; color: #8a6477; font-size: 12px;">
            Email ini dikirim otomatis oleh sistem Bookify.
        </p>
    </div>
</body>
</html>
