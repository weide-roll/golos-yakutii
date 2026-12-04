
<?php
require_once __DIR__ . '/includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php#login');
    exit;
}

verify_csrf();

if (!rate_limit('login', 5, 60, 300)) {
    header('Location: index.php#login');
    exit;
}

$phone = trim((string)($_POST['phone'] ?? ''));
$code = trim((string)($_POST['code'] ?? ''));
$digits = preg_replace('/\D+/', '', $phone);
if (strlen($digits) < 10 || strlen($digits) > 15 || $code !== DEMO_SMS_CODE) {
    flash('error', 'Проверьте номер телефона и демонстрационный код 123456.');
    header('Location: index.php#login'); exit;
}
$normalized = '+' . $digits;
$_SESSION['user'] = ['phone' => $normalized];
session_regenerate_id(true);
flash('success', 'Вы успешно вошли в демонстрационный кабинет.');
header('Location: index.php#vote');
