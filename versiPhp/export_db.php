<?php
require_once __DIR__ . '/includes/bootstrap.php';
$db = pdo();

$tables = ['users', 'publishers', 'books', 'borrowings', 'fines', 'reviews', 'budgets', 'extensions', 'complaints', 'attendances', 'system_settings'];

$out = "-- ========================================================\n";
$out .= "-- Database Export: Perpustakaan SMA GLITZ (Bookify)\n";
$out .= "-- Format: MySQL / MariaDB (Kompatibel phpMyAdmin)\n";
$out .= "-- Diekspor pada: " . date('Y-m-d H:i:s') . "\n";
$out .= "-- ========================================================\n\n";

$out .= "CREATE DATABASE IF NOT EXISTS `bookify` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;\n";
$out .= "USE `bookify`;\n\n";

$out .= "SET FOREIGN_KEY_CHECKS = 0;\n";
$out .= "SET SQL_MODE = \"NO_AUTO_VALUE_ON_ZERO\";\n";
$out .= "SET time_zone = \"+07:00\";\n\n";

foreach ($tables as $table) {
    $exists = $db->query("SELECT name FROM sqlite_master WHERE type='table' AND name='{$table}'")->fetchColumn();
    if (!$exists) continue;

    $out .= "-- --------------------------------------------------------\n";
    $out .= "-- Struktur tabel `{$table}`\n";
    $out .= "-- --------------------------------------------------------\n";
    $out .= "DROP TABLE IF EXISTS `{$table}`;\n";

    // Read columns dynamically
    $cols = $db->query("PRAGMA table_info(`{$table}`)")->fetchAll(PDO::FETCH_ASSOC);
    $colDefs = [];

    foreach ($cols as $c) {
        $cName = "`{$c['name']}`";
        $type = strtoupper($c['type'] ?: 'TEXT');
        $notNull = $c['notnull'] ? 'NOT NULL' : '';
        $default = '';
        $hasCurrentTimestamp = false;

        if ($c['dflt_value'] !== null) {
            $d = trim((string)$c['dflt_value'], " '\"");
            if (strtoupper($d) === 'CURRENT_TIMESTAMP') {
                $hasCurrentTimestamp = true;
                $default = 'DEFAULT CURRENT_TIMESTAMP';
            } elseif (is_numeric($d)) {
                $default = "DEFAULT {$d}";
            } else {
                $default = "DEFAULT '" . addslashes($d) . "'";
            }
        }

        if ($c['pk'] == 1 && ($c['name'] === 'id' || str_contains($type, 'INT'))) {
            $colDefs[] = "{$cName} INT AUTO_INCREMENT PRIMARY KEY";
        } else {
            if ($hasCurrentTimestamp || str_contains($c['name'], 'date') || str_contains($c['name'], '_at') || str_contains($c['name'], 'check_in') || str_contains($c['name'], 'check_out')) {
                $mysqlType = 'DATETIME';
            } elseif (str_contains($type, 'INT')) {
                $mysqlType = 'INT';
            } elseif (str_contains($type, 'FLOAT') || str_contains($type, 'DOUBLE') || str_contains($type, 'NUMERIC')) {
                $mysqlType = 'DECIMAL(10,2)';
            } elseif (in_array($c['name'], ['email', 'member_id', 'nis', 'book_id', 'phone', 'role', 'status', 'gender', 'kelas', 'nik', 'category', 'type', 'tracking_number', 'fulfillment_method', 'courier', 'payment_method'], true)) {
                $mysqlType = 'VARCHAR(150)';
            } elseif (in_array($c['name'], ['title', 'name', 'author', 'location', 'cover_url', 'photo_path'], true)) {
                $mysqlType = 'VARCHAR(255)';
            } else {
                $mysqlType = 'TEXT';
                if ($default && !str_starts_with($default, 'DEFAULT (')) {
                    $default = '';
                }
            }

            $parts = array_filter([$cName, $mysqlType, $notNull, $default]);
            $colDefs[] = implode(' ', $parts);
        }
    }

    $out .= "CREATE TABLE `{$table}` (\n  " . implode(",\n  ", $colDefs) . "\n) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;\n\n";

    // Dump Data
    $rows = $db->query("SELECT * FROM `{$table}`")->fetchAll(PDO::FETCH_ASSOC);
    if (!empty($rows)) {
        $out .= "-- Dumping data untuk tabel `{$table}`\n";
        $colNames = '`' . implode('`, `', array_keys($rows[0])) . '`';
        $chunks = array_chunk($rows, 50);
        foreach ($chunks as $chunk) {
            $valRows = [];
            foreach ($chunk as $r) {
                $vals = [];
                foreach ($r as $val) {
                    if ($val === null) {
                        $vals[] = 'NULL';
                    } else {
                        $escaped = str_replace(['\\', "'"], ['\\\\', "\\'"], (string)$val);
                        $escaped = str_replace(["\r", "\n"], ['\\r', '\\n'], $escaped);
                        $vals[] = "'{$escaped}'";
                    }
                }
                $valRows[] = "(" . implode(', ', $vals) . ")";
            }
            $out .= "INSERT INTO `{$table}` ({$colNames}) VALUES\n" . implode(",\n", $valRows) . ";\n";
        }
        $out .= "\n";
    }
}

$out .= "SET FOREIGN_KEY_CHECKS = 1;\n";

file_put_contents(__DIR__ . '/bookify_export.sql', $out);
file_put_contents(__DIR__ . '/bookify_mysql.sql', $out);

echo "MySQL dump successfully generated to bookify_export.sql (" . strlen($out) . " bytes)\n";
