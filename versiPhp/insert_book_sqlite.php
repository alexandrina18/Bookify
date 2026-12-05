<?php
// Direct SQLite insert without bootstrap to avoid MySQL connection issue
$dbFile = __DIR__ . '/storage/bookify.sqlite';
$db = new PDO('sqlite:' . $dbFile);
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Cek penerbit Kompas
$stmt = $db->prepare('SELECT id FROM publishers WHERE name LIKE ?');
$stmt->execute(['%Kompas%']);
$publisher = $stmt->fetch();

if (!$publisher) {
    // Insert penerbit Kompas
    $stmt = $db->prepare('INSERT INTO publishers (name, location) VALUES (?, ?)');
    $stmt->execute(['Kompas', 'Jakarta']);
    $publisherId = (int) $db->lastInsertId();
    $message = "Penerbit Kompas berhasil ditambahkan (ID: $publisherId)<br>";
} else {
    $publisherId = (int) $publisher['id'];
    $message = "Penerbit Kompas sudah ada (ID: $publisherId)<br>";
}

// Cek buku
$stmt = $db->prepare('SELECT id FROM books WHERE book_id = ?');
$stmt->execute(['BK013']);
$existingBook = $stmt->fetch();

if ($existingBook) {
    $message .= "Buku dengan ID BK013 sudah ada!";
} else {
    // Insert buku
    $stmt = $db->prepare('INSERT INTO books (book_id, title, author, year, pages, genre, synopsis, stock, available, publisher_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    $stmt->execute([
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
    ]);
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
