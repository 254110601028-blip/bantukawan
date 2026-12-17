<?php
session_start();
require_once 'config.php';
$db = new Database();

if (!isset($_GET['code'])) {
    header('Location: index.php?login=gagal');
    exit;
}

$ch = curl_init('https://oauth2.googleapis.com/token');
curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => http_build_query([
        'code' => $_GET['code'],
        'client_id' => GOOGLE_CLIENT_ID,
        'client_secret' => GOOGLE_CLIENT_SECRET,
        'redirect_uri' => GOOGLE_REDIRECT_URI,
        'grant_type' => 'authorization_code',
    ]),
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 15,
]);
$tokenRes = json_decode(curl_exec($ch), true);
curl_close($ch);

$accessToken = $tokenRes['access_token'] ?? '';
if ($accessToken === '') {
    die('Gagal mendapatkan token akses Google.');
}

$infoCh = curl_init('https://www.googleapis.com/oauth2/v2/userinfo');
curl_setopt_array($infoCh, [
    CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $accessToken],
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 15,
]);
$googleUser = json_decode(curl_exec($infoCh), true);
curl_close($infoCh);

$googleId = $googleUser['id'] ?? '';
$email = $googleUser['email'] ?? '';
$nama = $googleUser['name'] ?? 'Pengguna Google';
$foto = $googleUser['picture'] ?? '';

if ($googleId === '' || $email === '') {
    die('Data akun Google tidak lengkap.');
}

$existing = $db->get('users', ['email' => $email]);
if ($existing) {
    $db->save('users', [
        'google_id' => $googleId,
        'nama' => $nama,
        'foto' => $foto,
    ], ['email' => $email]);
    $user = $db->get('users', ['email' => $email]);
} else {
    $db->insert('users', [
        'google_id' => $googleId,
        'nama' => $nama,
        'email' => $email,
        'foto' => $foto,
        'role' => 'user',
    ]);
    $user = $db->get('users', ['email' => $email]);
}

$userId = (int) ($user['id'] ?? $user['id_user'] ?? 0);
$userNama = (string) ($user['nama'] ?? $nama);
$userRole = (string) ($user['role'] ?? 'user');

$_SESSION['user_id'] = $userId;
$_SESSION['nama'] = $userNama;
$_SESSION['role'] = $userRole;
$_SESSION['user'] = [
    'id_user' => $userId,
    'google_id' => $googleId,
    'nama' => $userNama,
    'email' => $user['email'] ?? $email,
    'foto' => $user['foto'] ?? $foto,
    'role' => $userRole,
];

header('Location: ' . (strtolower($userRole) === 'admin' ? 'admin.php' : 'index.php'));
exit;