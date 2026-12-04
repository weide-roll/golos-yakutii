
<?php
require_once __DIR__ . '/includes/bootstrap.php';

/*
 * Авторизация администратора и модератора
 */

if (isset($_POST['admin_logout'])) {
    verify_csrf();
    unset(
        $_SESSION['admin_user_id'],
        $_SESSION['admin_username'],
        $_SESSION['admin_role'],
        $_SESSION['is_admin']
    );
    session_regenerate_id(true);
    header('Location: admin.php');
    exit;
}

// Вход
if (isset($_POST['admin_login'])) {
    verify_csrf();

    // Не более 5 попыток входа за 5 минут.
    // При превышении — блокировка на 15 минут.
    if (!rate_limit('admin_login', 5, 300, 900)) {
        header('Location: admin.php');
        exit;
    }

    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['admin_password'] ?? '');

    $stmt = db()->prepare(
        "SELECT id, username, password_hash, role, status
         FROM admin_users WHERE username = ? LIMIT 1"
    );
    $stmt->execute([$username]);
    $account = $stmt->fetch(PDO::FETCH_ASSOC);

    if (
        $account &&
        $account['status'] === 'active' &&
        password_verify($password, $account['password_hash'])
    ) {
        session_regenerate_id(true);

        $_SESSION['admin_user_id'] = (int)$account['id'];
        $_SESSION['admin_username'] = $account['username'];
        $_SESSION['admin_role'] = $account['role'];
        unset($_SESSION['is_admin']);

        header('Location: admin.php');
        exit;
    }

    flash('error', 'Неверный логин или пароль, либо учётная запись заблокирована.');
    header('Location: admin.php');
    exit;
}

// Проверяем действительность сессии при каждом открытии панели
$admin = null;

if (!empty($_SESSION['admin_user_id'])) {
    $stmt = db()->prepare(
        "SELECT id, username, role, status
         FROM admin_users WHERE id = ? LIMIT 1"
    );
    $stmt->execute([(int)$_SESSION['admin_user_id']]);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$admin || $admin['status'] !== 'active') {
        unset(
            $_SESSION['admin_user_id'],
            $_SESSION['admin_username'],
            $_SESSION['admin_role'],
            $_SESSION['is_admin']
        );
        session_regenerate_id(true);
        $admin = null;
    } else {
        $_SESSION['admin_username'] = $admin['username'];
        $_SESSION['admin_role'] = $admin['role'];
    }
}

// Если пользователь не вошёл — показываем форму входа
if (!$admin) {
    $pageTitle = 'Вход в панель управления';
    require __DIR__ . '/includes/header.php';
    ?>
  <section class="section narrow">
    <span class="eyebrow"
          data-ru="УПРАВЛЕНИЕ ПРОЕКТОМ"
          data-sah="БЫРАЙЫАГЫ САЛАЙЫЫ">УПРАВЛЕНИЕ ПРОЕКТОМ</span>

    <h1>
        <span data-ru="Вход в панель управления"
              data-sah="Салайыы панельыгар киирии">Вход в панель управления</span>
    </h1>

    <form method="post" class="panel form-grid">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

        <label>
            <span data-ru="Логин" data-sah="Логин">Логин</span>
            <input type="text" name="username" required
                   maxlength="50" autocomplete="username">
        </label>

        <label>
            <span data-ru="Пароль" data-sah="Пароль">Пароль</span>
            <input type="password" name="admin_password" required
                   autocomplete="current-password">
        </label>

        <button class="btn btn-primary" name="admin_login" value="1"
                data-ru="Войти" data-sah="Киирии">
            Войти
        </button>
    </form>
</section>
    <?php
    require __DIR__ . '/includes/footer.php';
    exit;
}

$isAdmin = ($admin['role'] === 'admin');

// Создание учётной записи — только администратор
if (isset($_POST['create_account'])) {
    verify_csrf();

    if (!$isAdmin) {
        http_response_code(403);
        exit('Недостаточно прав.');
    }

    $newUsername = trim((string)($_POST['new_username'] ?? ''));
    $newPassword = (string)($_POST['new_password'] ?? '');
    $newRole = (string)($_POST['new_role'] ?? 'moderator');

    if (!preg_match('/^[a-zA-Z0-9_.-]{3,50}$/D', $newUsername)) {
        flash('error', 'Логин: от 3 до 50 символов, только латинские буквы, цифры, точка, дефис и подчёркивание.');
    } elseif (strlen($newPassword) < 12 || strlen($newPassword) > 200) {
        flash('error', 'Пароль должен содержать от 12 до 200 символов.');
    } elseif (!in_array($newRole, ['admin', 'moderator'], true)) {
        flash('error', 'Выбрана неверная роль.');
    } else {
        try {
            $hash = password_hash($newPassword, PASSWORD_DEFAULT);

            $stmt = db()->prepare(
                "INSERT INTO admin_users
                 (username, password_hash, role, status)
                 VALUES (?, ?, ?, 'active')"
            );
            $stmt->execute([$newUsername, $hash, $newRole]);

            flash('success', 'Учётная запись успешно создана.');
        } catch (PDOException $e) {
            flash('error', 'Не удалось создать учётную запись. Возможно, такой логин уже занят.');
        }
    }

    header('Location: admin.php');
    exit;
}

// Блокировка и разблокировка — только администратор
if (isset($_POST['change_account_status'])) {
    verify_csrf();

    if (!$isAdmin) {
        http_response_code(403);
        exit('Недостаточно прав.');
    }

    $targetId = (int)($_POST['change_account_status'] ?? 0);

    if ($targetId === (int)$admin['id']) {
        flash('error', 'Нельзя заблокировать собственную учётную запись.');
    } else {
        $stmt = db()->prepare(
            "SELECT id, role, status FROM admin_users WHERE id = ?"
        );
        $stmt->execute([$targetId]);
        $target = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$target) {
            flash('error', 'Учётная запись не найдена.');
        } else {
            // Нельзя заблокировать последнего активного администратора
            $canChange = true;

            if ($target['role'] === 'admin' && $target['status'] === 'active') {
                $count = (int)db()->query(
                    "SELECT COUNT(*) FROM admin_users
                     WHERE role = 'admin' AND status = 'active'"
                )->fetchColumn();

                if ($count <= 1) {
                    $canChange = false;
                    flash('error', 'Нельзя заблокировать последнего активного администратора.');
                }
            }

            if ($canChange) {
                $newStatus = ($target['status'] === 'active') ? 'blocked' : 'active';

                $stmt = db()->prepare(
                    "UPDATE admin_users SET status = ? WHERE id = ?"
                );
                $stmt->execute([$newStatus, $targetId]);

                flash('success', 'Статус учётной записи изменён.');
            }
        }
    }

    header('Location: admin.php');
    exit;
}


// Обработка инициатив
if (isset($_POST['publish_id']) || isset($_POST['reject_id'])) {
    verify_csrf();

    if (isset($_POST['publish_id'])) {
        $initiativeId = (int)$_POST['publish_id'];

        $stmt = db()->prepare(
            "UPDATE initiatives
             SET status = 'published', rejection_reason = NULL
             WHERE id = ? AND status = 'pending'"
        );
        $stmt->execute([$initiativeId]);

        if ($stmt->rowCount() > 0) {
            flash('success', 'Инициатива опубликована.');
        } else {
            flash('error', 'Инициатива не найдена или уже обработана.');
        }
    } else {
        $initiativeId = (int)$_POST['reject_id'];
        $reason = trim((string)($_POST['rejection_reason'] ?? ''));

        if (
            $initiativeId <= 0 ||
            mb_strlen($reason) < 5 ||
            mb_strlen($reason) > 1000
        ) {
            flash('error', 'Укажите причину отклонения от 5 до 1000 символов.');
            header('Location: admin.php');
            exit;
        }

        $stmt = db()->prepare(
            "UPDATE initiatives
             SET status = 'rejected', rejection_reason = ?
             WHERE id = ? AND status = 'pending'"
        );
        $stmt->execute([$reason, $initiativeId]);

        if ($stmt->rowCount() > 0) {
            flash('success', 'Инициатива отклонена. Причина сохранена.');
        } else {
            flash('error', 'Инициатива не найдена или уже обработана.');
        }
    }

    header('Location: admin.php');
    exit;
}

// Данные панели
$pageTitle = 'Администрирование';

$pending = db()->query(
    "SELECT i.*, d.name AS district_name
     FROM initiatives i
     LEFT JOIN districts d ON d.id = i.district_id
     ORDER BY i.created_at DESC"
)->fetchAll(PDO::FETCH_ASSOC);

$districts = db()->query(
    "SELECT id, name FROM districts ORDER BY name"
)->fetchAll(PDO::FETCH_ASSOC);

$votes = (int)db()->query("SELECT COUNT(*) FROM votes")->fetchColumn();
$totalInitiatives = (int)db()->query(
    "SELECT COUNT(*) FROM initiatives"
)->fetchColumn();

$pendingCount = (int)db()->query(
    "SELECT COUNT(*) FROM initiatives WHERE status = 'pending'"
)->fetchColumn();

$publishedCount = (int)db()->query(
    "SELECT COUNT(*) FROM initiatives WHERE status = 'published'"
)->fetchColumn();

$rejectedCount = (int)db()->query(
    "SELECT COUNT(*) FROM initiatives WHERE status = 'rejected'"
)->fetchColumn();

$accounts = [];

if ($isAdmin) {
    $accounts = db()->query(
        "SELECT id, username, role, status, created_at
         FROM admin_users ORDER BY id"
    )->fetchAll(PDO::FETCH_ASSOC);
}

require __DIR__ . '/includes/header.php';
?>


<section class="section">
    <div class="section-heading">
        <div>
            <span class="eyebrow"
                  data-ru="ПАНЕЛЬ УПРАВЛЕНИЯ"
                  data-sah="САЛАЙАР ПАНЕЛЬ">ПАНЕЛЬ УПРАВЛЕНИЯ</span>

            <h1>
                <span data-ru="Администрирование"
                      data-sah="Дьаһалта">Администрирование</span>
            </h1>

            <p>
                <span data-ru="Вы вошли как:"
                      data-sah="Киирдиҥ:">Вы вошли как:</span>
                <strong><?= e($admin['username']) ?></strong>
                (<span data-ru="<?= $isAdmin ? 'администратор' : 'модератор' ?>"
                       data-sah="<?= $isAdmin ? 'Администратор' : 'Модератор' ?>"><?= $isAdmin ? 'администратор' : 'модератор' ?></span>)
            </p>
        </div>

        <form method="post">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <button class="btn btn-outline" name="admin_logout" value="1"
                    data-ru="Выйти" data-sah="Тахсыы">
                Выйти
            </button>
        </form>
    </div>

    <div class="stats-grid">
        <div class="panel">
            <b><?= $votes ?></b>
            <span data-ru="голосов" data-sah="куолас">голосов</span>
        </div>

        <div class="panel">
            <b><?= $totalInitiatives ?></b>
            <span data-ru="всего инициатив" data-sah="көҕүлээһиннэр ахсаннара">всего инициатив</span>
        </div>

        <div class="panel">
            <b><?= $pendingCount ?></b>
            <span data-ru="ожидают модерации" data-sah="модерацияны кэтэһэллэр">ожидают модерации</span>
        </div>

        <div class="panel">
            <b><?= $publishedCount ?></b>
            <span data-ru="опубликованы" data-sah="тахсыллыбыттар">опубликованы</span>
        </div>

        <div class="panel">
            <b><?= $rejectedCount ?></b>
            <span data-ru="отклонены" data-sah="аккаастаммыттар">отклонены</span>
        </div>
    </div>

    <h2>
        <span data-ru="Все инициативы" data-sah="Бары көҕүлээһиннэр">Все инициативы</span>
    </h2>

    <div class="form-grid" style="margin: 16px 0 24px;">
        <input
            type="search"
            id="initiativeSearch"
            placeholder="Поиск по названию или округу..."
            data-ru-placeholder="Поиск по названию или округу..."
            data-sah-placeholder="Аатыттан эбэтэр уокуругуттан көрдөөһүн..."
            aria-label="Поиск инициатив"
            data-ru-label="Поиск инициатив"
            data-sah-label="Көҕүлээһиннэри көрдөөһүн"
        >
    </div>

    <select id="districtFilter"
            aria-label="Фильтр по округу"
            data-ru-label="Фильтр по округу"
            data-sah-label="Уокуругунан фильтр">
        <option value="" data-ru="Все округа" data-sah="Бары уокуруктар">Все округа</option>
        <?php foreach ($districts as $district): ?>
            <option value="<?= e($district['name']) ?>">
                <?= e($district['name']) ?>
            </option>
        <?php endforeach; ?>
    </select>

    <select id="statusFilter"
            aria-label="Фильтр по статусу"
            data-ru-label="Фильтр по статусу"
            data-sah-label="Статуһунан фильтр">
        <option value="" data-ru="Все статусы" data-sah="Бары статустар">Все статусы</option>
        <option value="pending" data-ru="Ожидают модерации" data-sah="Модерацияны кэтэһэллэр">Ожидают модерации</option>
        <option value="published" data-ru="Опубликованные" data-sah="Тахсыллыбыттар">Опубликованные</option>
        <option value="rejected" data-ru="Отклонённые" data-sah="Аккаастаммыттар">Отклонённые</option>
    </select>
   
<?php foreach ($pending as $item): ?>
<article
    class="panel admin-item"
    data-search="<?= e($item['title'] . ' ' . ($item['district_name'] ?? '')) ?>"
    data-status="<?= e($item['status']) ?>"
>
    <span class="tag"><?= e($item['district_name'] ?? '') ?></span>

    <?php if ($item['status'] === 'pending'): ?>
        <span class="tag"
              data-ru="Ожидает модерации"
              data-sah="Модерацияны кэтэһэллэр">Ожидает модерации</span>
    <?php elseif ($item['status'] === 'published'): ?>
        <span class="tag"
              data-ru="Опубликована"
              data-sah="Тахсыллыбыт">Опубликована</span>
    <?php elseif ($item['status'] === 'rejected'): ?>
        <span class="tag"
              data-ru="Отклонена"
              data-sah="Аккаастаммыт">Отклонена</span>
    <?php endif; ?>

    <h3><?= e($item['title']) ?></h3>
    <p><?= nl2br(e($item['description'])) ?></p>

    <small>
        <?= e($item['phone']) ?> · <?= e($item['created_at']) ?>
    </small>

    <?php if ($item['status'] === 'rejected' && !empty($item['rejection_reason'])): ?>
        <p>
            <strong
                data-ru="Причина отклонения:"
                data-sah="Аккаас төрүөтэ:">Причина отклонения:</strong>
            <?= nl2br(e($item['rejection_reason'])) ?>
        </p>
    <?php endif; ?>

    <?php if ($item['status'] === 'pending'): ?>
        <div class="admin-actions">
            <form method="post">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <button class="btn btn-primary"
                        name="publish_id"
                        value="<?= (int)$item['id'] ?>"
                        data-ru="Опубликовать"
                        data-sah="Таһаарыы">
                    Опубликовать
                </button>
            </form>

            <form method="post" class="form-grid">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <label>
                    <span
                        data-ru="Причина отклонения"
                        data-sah="Аккаас төрүөтэ">Причина отклонения</span>
                    <textarea
                        name="rejection_reason"
                        required
                        minlength="5"
                        maxlength="1000"
                        rows="3"
                        placeholder="Объясните автору причину отказа..."
                        data-ru-placeholder="Объясните автору причину отказа..."
                        data-sah-placeholder="Ааптарга аккаастаныы биричиинэтин быһаарыҥ..."
                    ></textarea>
                </label>

                <button class="btn btn-outline"
                        name="reject_id"
                        value="<?= (int)$item['id'] ?>"
                        data-ru="Отклонить с указанием причины"
                        data-sah="Биричиинэтин ыйан баран аккаастаа">
                    Отклонить с указанием причины
                </button>
            </form>
        </div>
    <?php endif; ?>
</article>
<?php endforeach; ?>

      


<script>
document.addEventListener('DOMContentLoaded', function () {
    const search = document.getElementById('initiativeSearch');
    const districtFilter = document.getElementById('districtFilter');
    const statusFilter = document.getElementById('statusFilter');
    const cards = document.querySelectorAll('.admin-item[data-search]');

    function filterInitiatives() {
        const query = search.value.trim().toLocaleLowerCase('ru');
        const selectedDistrict = districtFilter.value;
        const selectedStatus = statusFilter.value;

        cards.forEach(function (card) {
            const text = (card.dataset.search || '').toLocaleLowerCase('ru');
            const district = card.querySelector('.tag')?.textContent.trim() || '';
            const status = card.dataset.status || '';

            const matchesSearch = text.includes(query);
            const matchesDistrict =
                !selectedDistrict || district === selectedDistrict;
            const matchesStatus =
                !selectedStatus || status === selectedStatus;

            card.style.display =
                matchesSearch && matchesDistrict && matchesStatus ? '' : 'none';
        });
    }

    search.addEventListener('input', filterInitiatives);
    districtFilter.addEventListener('change', filterInitiatives);
    statusFilter.addEventListener('change', filterInitiatives);
});
</script>


   <?php if (!$pending): ?>
    <div class="panel">
        <span data-ru="Пока нет инициатив."
              data-sah="Билигин көҕүлээһин суох.">Пока нет инициатив.</span>
    </div>
<?php endif; ?>
<?php if ($isAdmin): ?>
    <h2>
        <span data-ru="Управление учётными записями"
              data-sah="Учётнай запись суруйуулары салайыы">Управление учётными записями</span>
    </h2>

    <div class="panel">
        <h3>
            <span data-ru="Создать администратора или модератора"
                  data-sah="Администратор эбэтэр модератор оҥоруута">Создать администратора или модератора</span>
        </h3>

        <form method="post" class="form-grid">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

            <label>
                <span data-ru="Логин" data-sah="Логин">Логин</span>
                <input type="text" name="new_username"
                       minlength="3" maxlength="50" required>
            </label>

            <label>
                <span data-ru="Пароль" data-sah="Пароль">Пароль</span>
                <input type="password" name="new_password"
                       minlength="12" maxlength="200" required
                       autocomplete="new-password">
            </label>

            <label>
                <span data-ru="Роль" data-sah="Оруола">Роль</span>
               <select name="new_role">
    <option value="moderator"
            data-ru="Модератор"
            data-sah="Модератор">Модератор</option>
    <option value="admin"
            data-ru="Администратор"
            data-sah="Администратор">Администратор</option>
</select>
            </label>

            <button class="btn btn-primary" name="create_account" value="1"
                    data-ru="Создать учётную запись"
                    data-sah="Учётнай запись оҥоруута">
                Создать учётную запись
            </button>
        </form>
    </div>

    <h3>
        <span data-ru="Существующие учётные записи"
              data-sah="Баар учётнай записьтар">Существующие учётные записи</span>
    </h3>
        <?php foreach ($accounts as $account): ?>
            <article class="panel admin-item">
                <strong><?= e($account['username']) ?></strong>
               <p>
    <span data-ru="Роль:" data-sah="Оруол:">Роль:</span>
    <?= $account['role'] === 'admin' ? 'Администратор' : 'Модератор' ?>
    <br>

    <span data-ru="Статус:" data-sah="Статус:">Статус:</span>
    <span
        data-ru="<?= $account['status'] === 'active' ? 'Активна' : 'Заблокирована' ?>"
        data-sah="<?= $account['status'] === 'active' ? 'Активнай' : 'Сабыллыбыт' ?>"
    ><?= $account['status'] === 'active' ? 'Активна' : 'Заблокирована' ?></span>
    <br>

    <span data-ru="Создана:" data-sah="Оҥоһуллубут:">Создана:</span>
    <?= e($account['created_at']) ?>
</p>

                <?php if ((int)$account['id'] !== (int)$admin['id']): ?>
                    <form method="post">
                        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                       <button class="btn btn-outline"
        name="change_account_status"
        value="<?= (int)$account['id'] ?>"
        data-ru="<?= $account['status'] === 'active' ? 'Заблокировать' : 'Разблокировать' ?>"
        data-sah="<?= $account['status'] === 'active' ? 'Бүөлээ' : 'Арый' ?>">
    <?= $account['status'] === 'active' ? 'Заблокировать' : 'Разблокировать' ?>
</button>
                    </form>
                <?php else: ?>
                    <small>Это ваша учётная запись.</small>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
