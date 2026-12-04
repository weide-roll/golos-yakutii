
<?php
ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');
error_reporting(E_ALL);

require_once __DIR__ . '/includes/bootstrap.php';

$pageTitle = APP_NAME;

/*
|--------------------------------------------------------------------------
| 1. Получение списка округов
|--------------------------------------------------------------------------
*/

$districts = db()->query(
    "SELECT id, name FROM districts ORDER BY name"
)->fetchAll();

/*
|--------------------------------------------------------------------------
| 2. Проверка выбранного округа
|--------------------------------------------------------------------------
*/

$selectedDistrict = filter_input(
    INPUT_GET,
    'district',
    FILTER_VALIDATE_INT
);

if (!$selectedDistrict || $selectedDistrict <= 0) {
    $selectedDistrict = null;
}

if ($selectedDistrict !== null) {
    $check = db()->prepare(
        "SELECT id FROM districts WHERE id = ? LIMIT 1"
    );

    $check->execute([$selectedDistrict]);

    if (!$check->fetch()) {
        $selectedDistrict = null;
    }
}

/*
|--------------------------------------------------------------------------
| 3. Получение активных голосований
|--------------------------------------------------------------------------
*/

$polls = db()->query(
    "SELECT p.*,
        (SELECT COUNT(*)
         FROM votes v
         WHERE v.poll_id = p.id) AS total_votes
     FROM polls p
     WHERE p.is_active = 1
     ORDER BY p.id DESC"
)->fetchAll();
// Проверяем, в каких опросах текущий пользователь уже голосовал.
$currentUser = current_user();
$votedPollIds = [];

if ($currentUser && !empty($currentUser['phone'])) {
    $votedQuery = db()->prepare(
        "SELECT poll_id FROM votes WHERE phone = ?"
    );

    $votedQuery->execute([$currentUser['phone']]);

    foreach ($votedQuery->fetchAll(PDO::FETCH_COLUMN) as $votedPollId) {
        $votedPollIds[(int)$votedPollId] = true;
    }
}
/*
|--------------------------------------------------------------------------
| 4. Получение опубликованных инициатив
|--------------------------------------------------------------------------
*/

if ($selectedDistrict !== null) {
    $initiativeQuery = db()->prepare(
        "SELECT i.*, d.name AS district_name
         FROM initiatives i
         LEFT JOIN districts d ON d.id = i.district_id
         WHERE i.status = 'published'
           AND i.district_id = ?
         ORDER BY i.created_at DESC
         LIMIT 8"
    );

    $initiativeQuery->execute([$selectedDistrict]);
    $initiatives = $initiativeQuery->fetchAll();
} else {
    $initiatives = db()->query(
        "SELECT i.*, d.name AS district_name
         FROM initiatives i
         LEFT JOIN districts d ON d.id = i.district_id
         WHERE i.status = 'published'
         ORDER BY i.created_at DESC
         LIMIT 8"
    )->fetchAll();
}

/*
|--------------------------------------------------------------------------
| 5. Общее количество голосов
|--------------------------------------------------------------------------
*/

$totalVotes = (int) db()->query(
    "SELECT COUNT(*) FROM votes"
)->fetchColumn();

/*
|--------------------------------------------------------------------------
| 6. Подключение шапки
|--------------------------------------------------------------------------
*/

require __DIR__ . '/includes/header.php';
?>

<!-- ГЛАВНЫЙ ЭКРАН -->

<section class="hero">

    <div class="hero-slider" aria-hidden="true">
    <img src="assets/slide1.jpg" class="active" alt="">
    <img src="assets/slide2.jpg" alt="">
    <img src="assets/slide3.jpg" alt="">
    <img src="assets/slide4.jpg" alt="">
</div>

    <div class="hero-overlay"></div>

   <div class="hero-copy">

    <span class="eyebrow"
          data-ru="ГОРОДСКИЕ РЕШЕНИЯ НАЧИНАЮТСЯ С ВАС"
          data-sah="Куорат уларыйыылара эһигиттэн саҕаланар">
        ГОРОДСКИЕ РЕШЕНИЯ НАЧИНАЮТСЯ С ВАС
    </span>

    <h1>
        <span data-ru="Ваш голос."
              data-sah="Эһиги куоласкыт">Ваш голос.</span><br>
        <em data-ru="Ваш город."
            data-sah="Эһиги куораккыт">Ваш город.</em>
    </h1>

    <p data-ru="Предлагайте идеи, участвуйте в опросах и помогайте выбирать, каким станет Якутск."
       data-sah="Саҥа санааны суруй, ыйыытыга кытын уонна Дьокуускайбыт хайдах буоларын таларга көмөлөһүн">
        Предлагайте идеи, участвуйте в опросах
        и помогайте выбирать, каким станет Якутск.
    </p>

    <a class="btn btn-primary"
       href="#vote"
       data-ru="Перейти к голосованию"
       data-sah="Куоластаһыҥҥа киирии">
        Перейти к голосованию
    </a>

</div>

  <div class="hero-stat">

    <div class="stat-number">
        <?= $totalVotes ?>
    </div>

    <div
        data-ru="голосов учтено в системе"
        data-sah="Системаҕа киирбит куоластар">
        голосов учтено в системе
    </div>

    <div class="stat-line"></div>

    <small
        data-ru="Данные обновляются после отправки формы"
        data-sah="Форма ыытыллыбытын кэннэ даннайдар саҥатыйааллар">
        Данные обновляются после отправки формы
    </small>

</div>

</section>



<!-- ЛИЧНЫЙ КАБИНЕТ -->

<section class="section" id="login">

    <div class="section-heading">
        <div>
            <span class="eyebrow"
                  data-ru="ЛИЧНЫЙ КАБИНЕТ"
                  data-sah="БЭЙЭ КАБИНЕТ">ЛИЧНЫЙ КАБИНЕТ</span>

            <h2
                data-ru="Вход участника"
                data-sah="Кыттааччы киириитэ">Вход участника</h2>
        </div>

        <p
            data-ru="Для демонстрации используется тестовый код. Реальная SMS не отправляется."
            data-sah="Көрдөрүүгэ тестовай код туттуллар. Дьиҥнээх SMS ыытыллыбат.">
            Для демонстрации используется тестовый код.
            Реальная SMS не отправляется.
        </p>
    </div>

    <?php if (current_user()): ?>

        <div class="panel success-panel">

            <span
                data-ru="Вы вошли как"
                data-sah="Эһиги киирдигит">
                Вы вошли как
            </span>

            <strong><?= e(current_user()['phone']) ?></strong>.

            <span
                data-ru="Теперь можно голосовать и отправлять инициативы."
                data-sah="Аны куолас уонна көҕүлээһин ыытыаххытын сөп.">
                Теперь можно голосовать и отправлять инициативы.
            </span>

            <a href="logout.php" class="text-link"
               data-ru="Выйти из аккаунта"
               data-sah="Аккаунтан тахсыы">
                Выйти из аккаунта
            </a>

        </div>

    <?php else: ?>
       <!-- ОБЫЧНЫЙ ВХОД ПО НОМЕРУ ТЕЛЕФОНА -->

<form
    class="panel form-grid ornament-card login-form-compact"
    method="post"
    action="login.php"
    id="login-form"
>

    <input
        type="hidden"
        name="csrf"
        value="<?= e(csrf_token()) ?>"
    >

    <div class="login-phone-group">
        <label for="login-phone"
               data-ru="Номер телефона"
               data-sah="Төлөпүөн нүөмэрэ">
            Номер телефона
        </label>

        <input
            id="login-phone"
            type="tel"
            name="phone"
            placeholder="+7 (___) ___-__-__"
            pattern="[+0-9() -]{10,20}"
            required
        >

        <div class="login-code-note">
            <span data-ru="Тестовый код:"
                  data-sah="Тестовай код:">Тестовый код:</span>
            <strong>123456</strong>
        </div>
    </div>

    <label>
        <span data-ru="Демонстрационный SMS-код"
              data-sah="Көрдөрүү SMS-код">
            Демонстрационный SMS-код
        </span>

        <input
            type="text"
            name="code"
            inputmode="numeric"
            placeholder="123456"
            maxlength="6"
            required
        >
    </label>

    <button class="btn btn-primary" type="submit"
            data-ru="Войти"
            data-sah="Киирии">
        Войти
    </button>

</form>

<!-- ДЕМО-ВХОД ЧЕРЕЗ ГОСУСЛУГИ -->

<div class="esia-login">

    <div class="esia-divider">
        <span data-ru="или"
              data-sah="эбэтэр">или</span>
    </div>

    <button type="button" class="esia-button" id="esia-demo-open">

        <img src="assets/gosuslugi-icon.png"
             alt="Госуслуги"
             class="esia-logo">

        <span class="esia-button-text">
            <strong
                data-ru="Войти через Госуслуги"
                data-sah="Госуслуганнан киирии">
                Войти через Госуслуги
            </strong>

            <small
                data-ru="Демонстрационный режим"
                data-sah="Көрдөрүү эрэһиимэ">
                Демонстрационный режим
            </small>
        </span>

        <span class="esia-arrow">→</span>
    </button>

    <p class="esia-notice"
       data-ru="Учебная демонстрация. Настоящая авторизация через ЕСИА не выполняется."
       data-sah="Үөрэх көрдөрүү. Дьиҥнээх авторизация ЕСИА нөҥүө толоруллубат.">
        Учебная демонстрация. Настоящая авторизация через ЕСИА не выполняется.
    </p>

</div>

<!-- МОДАЛЬНОЕ ОКНО -->
<div class="esia-modal" id="esia-demo-modal" aria-hidden="true">
    <div class="esia-modal-content">
<form method="post" action="login.php" id="esia-demo-form">

    <input type="hidden" name="csrf"
           value="<?= e(csrf_token()) ?>">

    <input type="hidden" name="code" value="123456">
        <button type="button" class="esia-close"
                id="esia-demo-close">×</button>

        <h2
            data-ru="Демонстрационный вход"
            data-sah="Көрдөрүү киириитэ">
            Демонстрационный вход
        </h2>

        <p
            data-ru="Это учебная имитация входа через Госуслуги."
            data-sah="Бу Госуслуги нөҥүө киириии үөрэх имитацията.">
            Это учебная имитация входа через Госуслуги.
        </p>

        <label>
            <span data-ru="Имя" data-sah="Аат">Имя</span>
            <input type="text" id="esia-demo-name"
                   value="Демо-пользователь">
        </label>

       <label>
    <span data-ru="Телефон" data-sah="Төлөпүөн">Телефон</span>

    <input
        type="tel"
        id="esia-demo-phone"
        name="phone"
        placeholder="+7 999 123-45-67"
        pattern="[+0-9() -]{10,20}"
        required
    >
</label>

        <div class="esia-demo-warning">
            <strong
                data-ru="Внимание!"
                data-sah="Болҕойуҥ!">
                Внимание!
            </strong>

            <span
                data-ru="Это учебная имитация входа. Настоящая авторизация через Госуслуги не выполняется. Не вводите реальные персональные данные и пароль от Госуслуг."
                data-sah="Бу үөрэх киирии имитацията. Дьиҥнээх авторизация Госуслуги нөҥүө толоруллубат. Гослугаттан дьиҥнээх бэйэ даннайдары уонна хатыыр тыллары суруйуман.">
                Это учебная имитация входа. Настоящая авторизация
                через Госуслуги не выполняется. Не вводите реальные
                персональные данные и пароль от Госуслуг.
            </span>

            <a href="privacy.php"
               data-ru="Подробнее об обработке данных"
               data-sah="Сиһилии даннайдар чочуйуутун туһунан">
                Подробнее об обработке данных
            </a>.
        </div>

        <button type="submit" class="btn btn-primary"
        id="esia-demo-confirm"
        data-ru="Продолжить"
        data-sah="Салҕааһын">
    Продолжить
</button>

        <button type="button" class="btn btn-dark"
                id="esia-demo-cancel"
                data-ru="Отмена"
                data-sah="Этмиэнэ">
            Отмена
        </button>

        <div id="esia-demo-success" hidden>
            <p
                data-ru="Демонстрационный вход выполнен."
                data-sah="Көрдөрүү киириитэ буолла.">
                Демонстрационный вход выполнен.
            </p>
        </div>
    
</form>
        
    </div>
</div>

<script>
(function () {
    function initEsiaDemo() {
        const modal = document.getElementById('esia-demo-modal');
        const openBtn = document.getElementById('esia-demo-open');
        const closeBtn = document.getElementById('esia-demo-close');
        const cancelBtn = document.getElementById('esia-demo-cancel');
        const confirmBtn = document.getElementById('esia-demo-confirm');
        const success = document.getElementById('esia-demo-success');

        if (!modal || !openBtn) return;

        // Перемещаем окно в конец BODY
        if (modal.parentElement !== document.body) {
            document.body.appendChild(modal);
        }

        // Открытие окна
        function openModal() {
            modal.style.position = 'fixed';
            modal.style.inset = '0';
            modal.style.zIndex = '999999';
            modal.style.display = 'flex';
            modal.style.alignItems = 'center';
            modal.style.justifyContent = 'center';
            modal.style.padding = '16px';
            modal.style.overflowY = 'auto';
            modal.style.background = 'rgba(10, 25, 45, 0.65)';
            modal.setAttribute('aria-hidden', 'false');

            document.body.style.overflow = 'hidden';
        }

        // Закрытие окна
        function closeModal() {
            modal.style.display = 'none';
            modal.setAttribute('aria-hidden', 'true');
            document.body.style.overflow = '';

            if (success) {
                success.hidden = true;
            }
        }

        openBtn.addEventListener('click', openModal);

        if (closeBtn) {
            closeBtn.addEventListener('click', closeModal);
        }

        if (cancelBtn) {
            cancelBtn.addEventListener('click', closeModal);
        }

        // Закрытие при нажатии на фон
        modal.addEventListener('click', function (event) {
            if (event.target === modal) {
                closeModal();
            }
        });

        // Закрытие клавишей Escape
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' &&
                modal.getAttribute('aria-hidden') === 'false') {
                closeModal();
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initEsiaDemo);
    } else {
        initEsiaDemo();
    }
})();
</script>

<?php endif; ?>


</section>

<!-- АКТИВНЫЕ ГОЛОСОВАНИЯ -->

<section class="section" id="vote">

    <div class="section-heading">

        <div>
            <span class="eyebrow"
                  data-ru="УЧАСТВУЙТЕ В РАЗВИТИИ"
                  data-sah="Сайдыыга кыттын">
                УЧАСТВУЙТЕ В РАЗВИТИИ
            </span>

            <h2
                data-ru="Активные голосования"
                data-sah="Куоластааһын">
                Активные голосования
            </h2>
        </div>

        <p
            data-ru="Выберите один вариант в интересующем вас опросе."
            data-sah="Интириэһиргиир ыйыытыгытыттан биир варианы талын.">
            Выберите один вариант в интересующем вас опросе.
        </p>

    </div>

    <?php if (!$polls): ?>

        <div class="panel"
             data-ru="Пока нет активных голосований."
             data-sah="Активнай куоластааһын билигин суох.">
            Пока нет активных голосований.
        </div>

    <?php endif; ?>

    <div class="poll-grid">

        <?php foreach ($polls as $poll): ?>

            <?php
            $stmt = db()->prepare(
                "SELECT o.id, o.title,
                    COUNT(v.id) AS votes
                 FROM poll_options o
                 LEFT JOIN votes v ON v.option_id = o.id
                 WHERE o.poll_id = ?
                 GROUP BY o.id, o.title
                 ORDER BY o.id"
            );

            $stmt->execute([$poll['id']]);
            $options = $stmt->fetchAll();
            ?>

            <article class="panel poll-card ornament-card">

                <div class="poll-top">

                    <span class="tag"
                          data-ru="ОПРОС ГОРОДА"
                          data-sah="Куорат ыйытыга">
                        ОПРОС ГОРОДА
                    </span>

                    <span class="muted">
                        <?= (int)$poll['total_votes'] ?>
                        <span data-ru="голосов" data-sah="куолас">голосов</span>
                    </span>

                </div>

                <h3><?= e($poll['title']) ?></h3>

                <?php if ($options): ?>

                    <form
                        method="post"
                        action="vote.php"
                        class="vote-form"
                    >

                        <input
                            type="hidden"
                            name="csrf"
                            value="<?= e(csrf_token()) ?>"
                        >

                        <input
                            type="hidden"
                            name="poll_id"
                            value="<?= (int)$poll['id'] ?>"
                        >

                        <?php foreach ($options as $option): ?>

                            <label class="choice">

                                <input
                                    type="radio"
                                    name="option_id"
                                    value="<?= (int)$option['id'] ?>"
                                    required
                                >

                                <span><?= e($option['title']) ?></span>

                            </label>

                        <?php endforeach; ?>

                        <div class="form-help">
                            <strong
                                data-ru="Обратите внимание:"
                                data-sah="Болҕойуҥ">
                                Обратите внимание:
                            </strong>

                            <span
                                data-ru="это учебное голосование."
                                data-sah="Бу уөрэх куоластааһына.">
                                это учебное голосование.
                            </span>

                            <span
                                data-ru="Ваш номер телефона связывается с голосом в базе данных."
                                data-sah="Эһиги төлөпүөҥҥүт нүөмэрэ куоласкыттын кытта даннайдар базаларын кытта холбоһор.">
                                Ваш номер телефона связывается с голосом
                                в базе данных.
                            </span>

                            <span
                                data-ru="Повторное голосование в одном опросе не допускается."
                                data-sah="Хатылынар куоластааһын биир ыйытыкка табыллыбат.">
                                Повторное голосование
                                в одном опросе не допускается.
                            </span>

                            <a href="privacy.php"
                               data-ru="Подробнее об обработке данных"
                               data-sah="Сиһилии даннайдар чочуйуутун туһунан">
                                Подробнее об обработке данных
                            </a>.
                        </div>

                        <?php $hasVoted = isset($votedPollIds[(int)$poll['id']]); ?>

<button
    class="btn btn-dark<?= $hasVoted ? ' vote-submitted' : '' ?>"
    type="submit"
    <?= $hasVoted ? 'disabled aria-disabled="true"' : '' ?>
    data-ru="<?= $hasVoted ? 'Вы проголосовали' : 'Проголосовать' ?>"
    data-sah="<?= $hasVoted ? 'Куоластаатыҥ' : 'Куоластааһын' ?>"
>
    <?= $hasVoted ? 'Вы проголосовали' : 'Проголосовать' ?>
</button>

                    </form>

                <?php else: ?>

                    <p class="form-help"
                       data-ru="В этом опросе пока нет вариантов ответа."
                       data-sah="Бу ыйытыкка билигин вариан эппиэтэ суох.">
                        В этом опросе пока нет вариантов ответа.
                    </p>

                <?php endif; ?>

                <a
                    class="text-link"
                    href="results.php?poll=<?= (int)$poll['id'] ?>"
                    data-ru="Посмотреть результаты →"
                    data-sah="Результаттары көрүү →">
                    Посмотреть результаты →
                </a>

            </article>

        <?php endforeach; ?>

    </div>

</section>


<!-- ФИЛЬТР ОКРУГОВ -->

<section class="section" id="district-filter">

    <div class="section-heading">

        <div>
            <span class="eyebrow"
                  data-ru="ВАШ РАЙОН"
                  data-sah="Эһиги оройуоҥҥут">
                ВАШ РАЙОН
            </span>

            <h2
                data-ru="Выберите округ"
                data-sah="Уокуругу талын">
                Выберите округ
            </h2>
        </div>

        <p
            data-ru="Выберите округ, чтобы посмотреть соответствующие инициативы и голосования."
            data-sah="Көҕүлээһини уонна куоластааһыны көрөргө уокуругу талын.">
            Выберите округ, чтобы посмотреть
            соответствующие инициативы и голосования.
        </p>

    </div>

    <form
        method="get"
        action="index.php"
        class="panel form-grid"
    >

        <label for="district"
               data-ru="Округ / район"
               data-sah="Уокурук / оройуон">
            Округ / район
        </label>

        <select name="district" id="district">

            <option value=""
                    data-ru="Весь город"
                    data-sah="Куорат барыта">
                Весь город
            </option>

            <?php foreach ($districts as $district): ?>

                <option
                    value="<?= (int)$district['id'] ?>"
                    <?= $selectedDistrict === (int)$district['id'] ? 'selected' : '' ?>
                >
                    <?= e($district['name']) ?>
                </option>

            <?php endforeach; ?>

        </select>

        <button class="btn btn-primary" type="submit"
                data-ru="Применить фильтр"
                data-sah="Фильтры туһан">
            Применить фильтр
        </button>

        <?php if ($selectedDistrict !== null): ?>

            <a class="text-link" href="index.php"
               data-ru="Сбросить фильтр"
               data-sah="Фильтры сбростаан">
                Сбросить фильтр
            </a>

        <?php endif; ?>

    </form>

</section>


<!-- ОТПРАВКА ИНИЦИАТИВЫ -->

<section class="section" id="initiatives">

    <div class="section-heading">

        <div>
            <span class="eyebrow"
                  data-ru="ИДЕИ ЖИТЕЛЕЙ"
                  data-sah="Дьон санаата">
                ИДЕИ ЖИТЕЛЕЙ
            </span>

            <h2
                data-ru="Предложить инициативу"
                data-sah="Көҕүлээһини сүбэлээн">
                Предложить инициативу
            </h2>
        </div>

        <p
            data-ru="Расскажите, что стоит улучшить в вашем районе."
            data-sah="Эһиги оройуоҥҥутугар тугу тупсарыахха сөбүн кэпсээн.">
            Расскажите, что стоит улучшить в вашем районе.
        </p>

    </div>

    <form
        class="panel initiative-form ornament-card"
        method="post"
        action="initiative.php"
    >

        <input
            type="hidden"
            name="csrf"
            value="<?= e(csrf_token()) ?>"
        >

        <label>
            <span
                data-ru="Название инициативы"
                data-sah="Көҕүлээһин аата">
                Название инициативы
            </span>

            <input
                name="title"
                maxlength="140"
                placeholder="Например: Освещение во дворе"
                data-ru-placeholder="Например: Освещение во дворе"
                data-sah-placeholder="Холобур: Олбуор сырдатыыта"
                required
            >
        </label>

        <label>
            <span
                data-ru="Округ / район"
                data-sah="Уокурук / оройуон">
                Округ / район
            </span>

            <select name="district_id" required>

                <option value=""
                        data-ru="Выберите округ"
                        data-sah="Уокуругу талын">
                    Выберите округ
                </option>

                <?php foreach ($districts as $d): ?>

                    <option value="<?= (int)$d['id'] ?>">
                        <?= e($d['name']) ?>
                    </option>

                <?php endforeach; ?>

            </select>

        </label>

        <label>
            <span
                data-ru="Описание"
                data-sah="Ойуулааһын">
                Описание
            </span>

            <textarea
                name="description"
                rows="4"
                maxlength="2000"
                placeholder="Опишите проблему и предлагаемое решение..."
                required
            ></textarea>

        </label>

        <div class="form-help">
            <strong
                data-ru="Обратите внимание:"
                data-sah="Болҕойуҥ!">
                Обратите внимание:
            </strong>

            <span
                data-ru="Это учебный демонстрационный проект."
                data-sah="Бу үөрэх көрүлээх бырайыага.">
                Это учебный демонстрационный проект.
            </span>

            <span
                data-ru="Используйте тестовые данные."
                data-sah="Тестовай даннайгытын туттун.">
                Используйте тестовые данные.
            </span>

            <span
                data-ru="Номер телефона автора инициативы сохраняется в базе данных и связывается с отправленной заявкой."
                data-sah="Көҕүлүү ааптарын төлөпүөнүн нүөмэрэ даннайдар базаларыгар харыстанар уонна ыытыллыбыт заявканы кытта холбоһор.">
                Номер телефона автора инициативы сохраняется в базе данных
                и связывается с отправленной заявкой.
            </span>

            <a href="privacy.php"
               data-ru="Подробнее об обработке данных"
               data-sah="Сиһилии даннайдар чочуйуутун туһунан">
                Подробнее об обработке данных
            </a>.
        </div>

        <button class="btn btn-primary" type="submit"
                data-ru="Отправить инициативу"
                data-sah="Көҕүлээһини ыытын">
            Отправить инициативу
        </button>

        <p class="form-help"
           data-ru="После отправки инициатива появится в публичном списке после проверки модератором."
           data-sah="Модератор бэрэбиэркэлээбитин кэннэ ыыттыллыбыт көҕүлээһин аһаҕас испиэһэккэ тахсар.">
            После отправки инициатива появится
            в публичном списке после проверки модератором.
        </p>

    </form>

</section>


<!-- ОПУБЛИКОВАННЫЕ ИНИЦИАТИВЫ -->

<section class="section" id="published-initiatives">

    <div class="section-heading">
        <div>
            <span class="eyebrow"
                  data-ru="ОТ ЖИТЕЛЕЙ"
                  data-sah="Олохтоохтортон">ОТ ЖИТЕЛЕЙ</span>

            <h2 data-ru="Опубликованные инициативы"
                data-sah="Таһаарыллыбыт көҕүлээһиннэр">
                Опубликованные инициативы
            </h2>
        </div>

        <p data-ru="Предложения жителей, прошедшие модерацию."
           data-sah="Модератор бэрэбиэркэлээбит көҕүлээһиннэрэ.">
            Предложения жителей, прошедшие модерацию.
        </p>
    </div>

    <div class="initiative-list">

        <?php foreach ($initiatives as $item): ?>

            <article class="panel initiative-item ornament-card">
                <div>
                    <span class="tag">
                        <?= e($item['district_name'] ?? 'Якутск') ?>
                    </span>

                    <h3><?= e($item['title']) ?></h3>

                    <p><?= nl2br(e($item['description'])) ?></p>
                </div>

                <small>
                    <?php
                    $date = strtotime($item['created_at'] ?? '');
                    echo $date ? e(date('d.m.Y', $date)) : '';
                    ?>
                </small>
            </article>

        <?php endforeach; ?>

        <?php if (!$initiatives): ?>
            <div class="panel"
                 data-ru="По выбранному округу пока нет опубликованных инициатив."
                 data-sah="Талыллыбыт уокуругу кытта ситимнээх таһаарыллыбыт көҕүлээһиннэр билигин суохтар.">
                По выбранному округу пока нет опубликованных инициатив.
            </div>
        <?php endif; ?>

    </div>

</section>


<?php require __DIR__ . '/includes/footer.php'; ?>
