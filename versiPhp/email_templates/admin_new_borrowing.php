<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Permintaan Peminjaman Baru</title>
</head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px;">
    <div style="background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%); padding: 30px; border-radius: 10px 10px 0 0; text-align: center;">
        <h1 style="color: white; margin: 0; font-size: 24px;">📚 Bookify</h1>
        <p style="color: #dbeafe; margin: 5px 0 0 0;">Perpustakaan SMA GLITZ - Admin</p>
    </div>
    <div style="background: #fff; padding: 30px; border-radius: 0 0 10px 10px; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
        <h2 style="color: #2563eb; margin-top: 0;">📋 Permintaan Peminjaman Baru</h2>
        <p>Ada permintaan peminjaman buku baru dari siswa.</p>
        
        <div style="background: #eff6ff; padding: 20px; border-radius: 8px; border-left: 4px solid #2563eb; margin: 20px 0;">
            <h3 style="margin-top: 0; color: #1d4ed8;">Data Siswa</h3>
            <p style="margin: 5px 0;"><strong>Nama:</strong> <?= htmlspecialchars($studentName) ?></p>
            <p style="margin: 5px 0;"><strong>NIM:</strong> <?= htmlspecialchars($studentNis) ?></p>
            <p style="margin: 5px 0;"><strong>Kelas:</strong> <?= htmlspecialchars($studentClass) ?></p>
            <p style="margin: 5px 0;"><strong>Email:</strong> <?= htmlspecialchars($studentEmail) ?></p>
            
            <h3 style="margin-top: 15px; color: #1d4ed8;">Data Buku</h3>
            <p style="margin: 5px 0;"><strong>ID Peminjaman:</strong> #<?= $borrowingId ?></p>
            <p style="margin: 5px 0;"><strong>Buku:</strong> <?= htmlspecialchars($bookTitle) ?></p>
            <p style="margin: 5px 0;"><strong>ID Buku:</strong> <?= htmlspecialchars($bookId) ?></p>
            <p style="margin: 5px 0;"><strong>Pengarang:</strong> <?= htmlspecialchars($author) ?></p>
            <p style="margin: 5px 0;"><strong>Metode:</strong> <?= htmlspecialchars($method) ?></p>
            <p style="margin: 5px 0;"><strong>Waktu Permintaan:</strong> <?= htmlspecialchars($submittedAt) ?></p>
        </div>
        
        <p style="color: #666; font-size: 14px;">
            Silakan login ke panel admin untuk memproses permintaan ini.
        </p>
        
        <p style="margin-top: 30px; padding-top: 20px; border-top: 1px solid #eee; color: #666; font-size: 12px;">
            Email ini dikirim otomatis oleh sistem Bookify.
        </p>
    </div>
</body>
</html>
