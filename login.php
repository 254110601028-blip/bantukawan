<?php
session_start();
require_once 'config.php';

if (isset($_SESSION['user'])) {
    header("Location: index.php");
    exit;
}

$params = [
    'client_id'     => GOOGLE_CLIENT_ID,
    'redirect_uri'  => GOOGLE_REDIRECT_URI,
    'response_type' => 'code',
    'scope'         => 'openid email profile',
    'prompt'        => 'select_account'
];

$auth_url = 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params);
header("Location: " . $auth_url);
exit;