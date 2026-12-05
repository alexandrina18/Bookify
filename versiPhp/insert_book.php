<?php
require_once __DIR__ . '/includes/bootstrap.php';

$db = pdo();

// Cek apakah penerbit Kompas sudah ada
$publisher = one('SELECT id FROM publishers WHERE name LIKE ?', ['%Kompas%']);
$publisherId = null;

if (!$publisher) {
    // Insert penerbit Kompas
    execute('INSERT INTO publishers (name, location) VALUES (?, ?)', ['Kompas', 'Jakarta']);
    $publisherId = (int) $db->lastInsertId();
    $message = "Penerbit Kompas berhasil ditambahkan (ID: $publisherId)<br>";
} else {
    $publisherId = (int) $publisher['id'];
    $message = "Penerbit Kompas sudah ada (ID: $publisherId)<br>";
}

// Cek apakah buku sudah ada
$existingBook = one('SELECT id FROM books WHERE book_id = ?', ['BK013']);

if ($existingBook) {
    $message .= "Buku dengan ID BK013 sudah ada!";
} else {
    // Insert buku Laut Bercerita
    execute(
        'INSERT INTO books (book_id, title, author, year, pages, genre, synopsis, stock, available, publisher_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
        [
            'BK013',
            'Laut Bercerita',
            'Leila S. Chudori',
            2017,
            424,
            'Sastra',
            'Novel tentang kisah cinta dan perjuangan para aktivis politik di masa Orde Baru',
            1,
            1,
            $publisherId
        ]
    );
    $bookId = (int) $db->lastInsertId();
    $message .= "Buku 'Laut Bercerita' berhasil ditambahkan (ID: $bookId)";
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Insert Book - Bookify</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 600px; margin: 50px auto; padding: 20px; }
        .container { background: #fff; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h1 { color: #333; }
        .message { background: #d4edda; color: #155724; padding: 15px; border-radius: 4px; margin: 20px 0; }
        .back { margin-top: 20px; }
        .back a { color: #007bff; text-decoration: none; }
    </style>
</head>
<body>
    <div class="container">
        <h1>Insert Buku Laut Bercerita</h1>
        <div class="message"><?= $message ?></div>
        <div class="back">
            <a href="admin/resource.php?resource=books">← Kembali ke Daftar Buku</a>
        </div>
    </div>
</body>
</html>
