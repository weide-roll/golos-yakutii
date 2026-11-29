<?php
require_once __DIR__ . '/includes/bootstrap.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: index.php#initiatives'); exit; }
verify_csrf(); require_user();
$title = trim((string)($_POST['title'] ?? ''));
$description = trim((string)($_POST['description'] ?? ''));
$districtId = filter_input(INPUT_POST, 'district_id', FILTER_VALIDATE_INT);
if (mb_strlen($title) < 5 || mb_strlen($title) > 140 || mb_strlen($description) < 15 || mb_strlen($description) > 2000 || !$districtId) {
    flash('error', 'Заполните название (5–140 символов), описание (15–2000 символов) и выберите округ.');
    header('Location: index.php#initiatives'); exit;
}
$stmt = db()->prepare("INSERT INTO initiatives (district_id, phone, title, description, status) VALUES (?, ?, ?, ?, 'pending')");
$stmt->execute([$districtId, current_user()['phone'], $title, $description]);
flash('success', 'Инициатива отправлена на модерацию. После проверки она появится на сайте.');
header('Location: index.php#initiatives');
