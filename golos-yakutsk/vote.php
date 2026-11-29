<?php
require_once __DIR__ . '/includes/bootstrap.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: index.php'); exit; }
verify_csrf(); require_user();
$pollId = filter_input(INPUT_POST, 'poll_id', FILTER_VALIDATE_INT);
$optionId = filter_input(INPUT_POST, 'option_id', FILTER_VALIDATE_INT);
if (!$pollId || !$optionId) { flash('error', 'Выберите вариант ответа.'); header('Location: index.php#vote'); exit; }
try {
    $check = db()->prepare("SELECT id FROM poll_options WHERE id=? AND poll_id=?");
    $check->execute([$optionId, $pollId]);
    if (!$check->fetch()) throw new RuntimeException('Выбранный вариант не относится к этому опросу.');
    db()->prepare("INSERT INTO votes (poll_id, option_id, phone) VALUES (?, ?, ?)")
        ->execute([$pollId, $optionId, current_user()['phone']]);
    flash('success', 'Ваш голос принят. Спасибо за участие!');
} catch (PDOException $e) {
    if ($e->getCode() === '23000') flash('error', 'С этого номера в данном опросе голос уже был учтён.');
    else { error_log($e->getMessage()); flash('error', 'Не удалось сохранить голос. Проверьте подключение к базе данных.'); }
} catch (RuntimeException $e) { flash('error', $e->getMessage()); }
header('Location: results.php?poll=' . $pollId);
