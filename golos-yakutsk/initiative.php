
<?php
require_once __DIR__ . '/includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php#initiatives');
    exit;
}

verify_csrf();
require_user();

$user = current_user();

$title = trim((string)($_POST['title'] ?? ''));
$description = trim((string)($_POST['description'] ?? ''));
$districtId = filter_input(INPUT_POST, 'district_id', FILTER_VALIDATE_INT);

// Проверка заполнения формы
if (
    mb_strlen($title) < 5 ||
    mb_strlen($title) > 140 ||
    mb_strlen($description) < 15 ||
    mb_strlen($description) > 2000 ||
    !$districtId
) {
    flash(
        'error',
        'Заполните название (5–140 символов), описание (15–2000 символов) и выберите округ.'
    );
    header('Location: index.php#initiatives');
    exit;
}

// Общий лимит для IP: не более 20 заявок за 10 минут
if (!rate_limit('initiative_ip', 20, 600, 900)) {
    header('Location: index.php#initiatives');
    exit;
}

// Лимит для участника: не более 3 заявок за 10 минут
if (!rate_limit('initiative_user', 3, 600, 900, $user['phone'])) {
    header('Location: index.php#initiatives');
    exit;
}

// Проверка точного дубликата от того же участника
// в том же округе за последние 24 часа
$duplicate = db()->prepare(
    "SELECT id
     FROM initiatives
     WHERE phone = ?
       AND district_id = ?
       AND LOWER(title) = LOWER(?)
       AND created_at >= DATE_SUB(NOW(), INTERVAL 1 DAY)
     LIMIT 1"
);

$duplicate->execute([
    $user['phone'],
    $districtId,
    $title
]);

if ($duplicate->fetch()) {
    flash(
        'error',
        'Вы уже отправляли инициативу с таким названием в этом округе за последние 24 часа.'
    );
    header('Location: index.php#initiatives');
    exit;
}

// Сохранение инициативы
$stmt = db()->prepare(
    "INSERT INTO initiatives
     (district_id, phone, title, description, status)
     VALUES (?, ?, ?, ?, 'pending')"
);

$stmt->execute([
    $districtId,
    $user['phone'],
    $title,
    $description
]);

flash(
    'success',
    'Инициатива отправлена на модерацию. После проверки она появится на сайте.'
);

header('Location: index.php#initiatives');
exit;
