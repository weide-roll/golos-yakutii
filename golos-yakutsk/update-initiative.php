
<?php
require_once __DIR__ . '/includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: cabinet.php');
    exit;
}

verify_csrf();
require_user();

$user = current_user();
$phone = (string)($user['phone'] ?? '');
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

$title = trim((string)($_POST['title'] ?? ''));
$description = trim((string)($_POST['description'] ?? ''));
$districtId = filter_input(INPUT_POST, 'district_id', FILTER_VALIDATE_INT);

if ($phone === '' || !$id || $id <= 0) {
    flash('error', 'Не удалось определить инициативу.');
    header('Location: cabinet.php');
    exit;
}

if (
    mb_strlen($title) < 5 ||
    mb_strlen($title) > 140 ||
    mb_strlen($description) < 15 ||
    mb_strlen($description) > 2000 ||
    !$districtId
) {
    flash('error', 'Проверьте название, описание и выбранный район.');
    header('Location: edit-initiative.php?id=' . $id);
    exit;
}

// Проверяем, что инициатива принадлежит участнику и отклонена
$stmt = db()->prepare(
    "SELECT id
     FROM initiatives
     WHERE id = ? AND phone = ? AND status = 'rejected'
     LIMIT 1"
);
$stmt->execute([$id, $phone]);

if (!$stmt->fetch()) {
    flash('error', 'Редактирование этой инициативы недоступно.');
    header('Location: cabinet.php');
    exit;
}

// Проверяем существование района
$districtCheck = db()->prepare(
    "SELECT id FROM districts WHERE id = ? LIMIT 1"
);
$districtCheck->execute([$districtId]);

if (!$districtCheck->fetch()) {
    flash('error', 'Выбранный район не найден.');
    header('Location: edit-initiative.php?id=' . $id);
    exit;
}

// Сохраняем исправления и возвращаем инициативу на модерацию
$update = db()->prepare(
    "UPDATE initiatives
     SET title = ?,
         description = ?,
         district_id = ?,
         status = 'pending',
         rejection_reason = NULL
     WHERE id = ? AND phone = ? AND status = 'rejected'"
);

$update->execute([
    $title,
    $description,
    $districtId,
    $id,
    $phone
]);

flash('success', 'Исправления сохранены. Инициатива отправлена на повторную модерацию.');
header('Location: cabinet.php');
exit;
