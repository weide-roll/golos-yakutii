
<?php
require_once __DIR__ . '/includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

verify_csrf();
require_user();

if (!rate_limit('vote', 10, 60, 300)) {
    http_response_code(429);
    flash('error', 'Слишком много запросов. Попробуйте через несколько минут.');
    header('Location: index.php#vote');
    exit;
}

$pollId = filter_input(INPUT_POST, 'poll_id', FILTER_VALIDATE_INT);
$optionId = filter_input(INPUT_POST, 'option_id', FILTER_VALIDATE_INT);

if (!$pollId || !$optionId) {
    flash('error', 'Выберите вариант ответа.');
    header('Location: index.php#vote');
    exit;
}

try {
    $pdo = db();
    $pdo->beginTransaction();

    // Проверяем, что опрос существует и активен.
    $poll = $pdo->prepare(
        "SELECT id FROM polls
         WHERE id = ? AND is_active = 1
         FOR UPDATE"
    );
    $poll->execute([$pollId]);

    if (!$poll->fetch()) {
        throw new RuntimeException('Опрос не найден или уже закрыт.');
    }

    // Проверяем, что вариант принадлежит этому опросу.
    $option = $pdo->prepare(
        "SELECT id FROM poll_options
         WHERE id = ? AND poll_id = ?"
    );
    $option->execute([$optionId, $pollId]);

    if (!$option->fetch()) {
        throw new RuntimeException('Выбранный вариант ответа некорректен.');
    }

    // UNIQUE KEY (poll_id, phone) не позволяет проголосовать повторно.
    $insert = $pdo->prepare(
        "INSERT INTO votes (poll_id, option_id, phone)
         VALUES (?, ?, ?)"
    );

    $insert->execute([
        $pollId,
        $optionId,
        current_user()['phone']
    ]);

    $pdo->commit();

    flash('success', 'Ваш голос принят. Спасибо за участие!');

} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    if ($e->getCode() === '23000') {
        flash('error', 'С этого номера в данном опросе голос уже был учтён.');
    } else {
        error_log($e->getMessage());
        flash('error', 'Не удалось сохранить голос. Попробуйте позже.');
    }

} catch (RuntimeException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    flash('error', $e->getMessage());
}

header('Location: results.php?poll=' . (int)$pollId);
exit;
