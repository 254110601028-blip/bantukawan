<?php
session_start();
require_once 'config.php';

$db = new Database();$adminId = 1;
$adminNama = 'Admin BantuKawan';$adminRole = 'admin';

try {
    $rows =$db->sql("SELECT * FROM users WHERE LOWER(role) = 'admin' ORDER BY id ASC LIMIT 1");
    if (!empty($rows)) {$adminDb = $rows[0];$adminId = (int) ($adminDb['id'] ?? 1);$adminNama = (string) ($adminDb['nama'] ?? 'Admin BantuKawan');$adminRole = 'admin';
    }
} catch (Throwable $e) {
    // Tetap gunakan data lokal saat pengujian
}

$_SESSION['user_id'] =$adminId;
$_SESSION['nama'] =$adminNama;
$_SESSION['role'] =$adminRole;

header('Location: admin.php');
exit;