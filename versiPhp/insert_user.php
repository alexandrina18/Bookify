<?php
// Direct SQLite insert for new user
$dbFile = __DIR__ . '/storage/bookify.sqlite';
$db = new PDO('sqlite:' . $dbFile);
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$name = 'Trixie';
$memberId = 'MEM' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
$email = 'trixie@bookify.local';
$password = password_hash('trixie', PASSWORD_DEFAULT);
$role = 'member';
$status = 'active';

// Cek apakah email sudah ada
$stmt = $db->prepare('SELECT id FROM users WHERE email = ?');
$stmt->execute([$email]);
$existing = $stmt->fetch();

if ($existing) {
    $message = "Email $email sudah terdaftar!";
} else {
    // Insert user baru
    $stmt = $db->prepare('INSERT INTO users (member_id, name, email, password, role, status) VALUES (?, ?, ?, ?, ?, ?)');
    $stmt->execute([$memberId, $name, $email, $password, $role, $status]);
    $userId = (int) $db->lastInsertId();
    $message = "User berhasil ditambahkan!<br>";
    $message .= "Member ID: $memberId<br>";
    $message .= "Nama: $name<br>";
    $message .= "Email: $email<br>";
    $message .= "Password: trixie<br>";
    $message .= "User ID: $userId";
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Insert User - Bookify</title>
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
        <h1>Insert User Baru</h1>
        <div class="message"><?= $message ?></div>
        <div class="back">
            <a href="login.php">← Login dengan User Baru</a>
        </div>
    </div>
</body>
</html>
