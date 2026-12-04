<?php
$flashMessage = take_flash();
$user = current_user();
?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title id="page-title"
       data-ru="<?= e($pageTitle ?? APP_NAME) ?>"
       data-sah="<?= e($pageTitleSah ?? $pageTitle ?? APP_NAME) ?>"><?= e($pageTitle ?? APP_NAME) ?></title>

<link rel="stylesheet" href="assets/style.css?v=20261204-dark-v10">
<!-- Favicon для браузеров -->
<link rel="icon" type="image/png" sizes="32x32" href="assets/favicon.png?v=3">
<link rel="icon" type="image/png" sizes="192x192" href="assets/favicon-192.png?v=3">

<!-- Android -->
<link rel="icon" type="image/png" sizes="512x512" href="assets/favicon-512.png?v=3">

<!-- iPhone и iPad -->
<link rel="apple-touch-icon" sizes="180x180" href="assets/favicon-180.png?v=3">

<!-- Цвет оформления мобильного браузера -->
<meta name="theme-color" content="#1557a6">
</head>

<body id="top">
<!-- Видеозаставка с оленем -->
<div id="site-loader">
    <video
        id="loader-video"
        autoplay
        muted
        playsinline
        preload="auto">
        <source src="assets/loading.mp4" type="video/mp4">
    </video>
</div>
<style>
#site-loader {
    position: fixed !important;
    inset: 0 !important;
    z-index: 999999 !important;
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    background: #EAF1F8 !important;
background-color: #EAF1F8 !important;
    opacity: 1;
    visibility: visible;
    transition: opacity .6s ease, visibility .6s ease;
}

#loader-video {
    width: 180px !important;
    height: 180px !important;
    max-width: 42vw;
    max-height: 42vw;
    object-fit: contain;
    background: transparent;
}

#site-loader.loader-hidden {
    opacity: 0 !important;
    visibility: hidden !important;
    pointer-events: none !important;
}
</style>

<script>
(function () {
    const loader = document.getElementById('site-loader');
    const video = document.getElementById('loader-video');

    if (!loader) return;

    // Если заставка уже показывалась — больше не показываем
    if (localStorage.getItem('deerIntroShown') === 'yes') {
        loader.remove();
        return;
    }

    // Запоминаем первый показ
    localStorage.setItem('deerIntroShown', 'yes');

    function hideLoader() {
        if (!loader.isConnected) return;

        loader.classList.add('loader-hidden');

        setTimeout(function () {
            loader.remove();
        }, 700);
    }

    if (video) {
        video.addEventListener('error', hideLoader, { once: true });
        video.addEventListener('ended', hideLoader, { once: true });
    }

    window.addEventListener('load', function () {
        setTimeout(hideLoader, 3000);
    }, { once: true });

    setTimeout(hideLoader, 8000);
})();
</script>
<!-- Шапка сайта -->
<header class="topbar">

    <a class="brand" href="index.php" aria-label="Голос Севера — на главную">

       <img
    class="brand-icon"
    src="assets/favicon.png"
    alt="Логотип Голос Севера"
>

        <span class="brand-text">
          <span data-ru="Голос Севера" data-sah="Хоту Куолаһа">Голос Севера</span>
<small data-ru="Голос горожанина — Якутск"
       data-sah="Куорат олохтооҕун куолаһа — Дьокуускай">
    Голос горожанина — Якутск
</small>
        </span>

    </a>
<!-- Общая панель навигации -->
<div class="navigation-shell">

    <nav class="main-navigation"
         id="main-navigation"
         aria-label="Главная навигация">

       
       <a href="index.php#vote" data-ru="Голосования" data-sah="Куоластааһын">Голосования</a>
<a href="index.php#initiatives" data-ru="Инициативы" data-sah="Көҕүлээһин">Инициативы</a>
<a href="index.php#district-filter" data-ru="Округа" data-sah="Уокурук">Округа</a>
       <?php if ($user): ?>
    <a href="cabinet.php" data-ru="Личный кабинет" data-sah="Бэйэ кабинет">Личный кабинет</a>
<?php else: ?>
    <a href="index.php#login" data-ru="Войти" data-sah="Киирии">Войти</a>
<?php endif; ?>

<a href="admin.php" class="admin-link" data-ru="Администрация" data-sah="Дьаһалта">Администрация</a>
<a href="privacy.php" data-ru="О проекте и данных" data-sah="Төрүк уонна даннайдар">О проекте и данных</a>


    </nav>

    <!-- Иконки всегда остаются в шапке -->
    <div class="nav-tools">

        <button type="button" id="accessibility-toggle" class="accessibility-button"
 aria-label="Включить режим для слабовидящих"
 data-ru-label="Включить режим для слабовидящих"
 data-sah-label="Мөлтөхтүк көрөр дьоҥҥо"
 aria-pressed="false"
 title="Версия для слабовидящих"
 data-ru-title="Версия для слабовидящих"
 data-sah-title="Мөлтөхтүк көрөр дьоҥҥо">
    <svg class="accessibility-eye"
         xmlns="http://www.w3.org/2000/svg"
         viewBox="0 0 24 24"
         fill="none"
         stroke="currentColor"
         stroke-width="2"
         stroke-linecap="round"
         stroke-linejoin="round"
         aria-hidden="true">

        <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/>
        <circle cx="12" cy="12" r="3"/>

    </svg>
</button>

        <button
    type="button"
    id="language-toggle"
    class="language-toggle"
    aria-label="Переключить язык"
    title="Переключить язык"
    data-ru-label="Переключить язык"
    data-sah-label="Тыл уларытыы">
            <img
                class="language-icon"
                src="assets/yakut-language-icon.png"
                alt="">
            <span id="language-label">САХА</span>
        </button>
<button
    type="button"
    id="theme-toggle"
    class="theme-toggle"
    aria-label="Включить тёмную тему"
    aria-pressed="false"
    title="Тёмная тема">

    <svg id="theme-icon"
         xmlns="http://www.w3.org/2000/svg"
         viewBox="0 0 24 24"
         width="22"
         height="22"
         fill="none"
         stroke="currentColor"
         stroke-width="2"
         stroke-linecap="round"
         stroke-linejoin="round"
         aria-hidden="true">
        <path d="M20.9 13A9 9 0 0 1 11 3.1 9 9 0 1 0 20.9 13Z"/>
    </svg>
</button>
    </div>

</div>

<!-- Кнопка мобильного меню -->
<button
    type="button"
    class="mobile-menu-toggle"
    id="mobile-menu-toggle"
    aria-label="Открыть меню"
    data-ru-label="Открыть меню"
    data-sah-label="Меню арыйыыта"
    aria-expanded="false"
    aria-controls="main-navigation">

    <span></span>
    <span></span>
    <span></span>

</button>
</header>
   <?php if (!empty($flashMessage['message'])): ?>
    <?php
 
$flashTranslations = [
    'Неверная ссылка на инициативу.' => [
        'ru' => 'Неверная ссылка на инициативу.',
        'sah' => 'Көҕүлээһин сыыһа ссылката.'
    ],
    'Инициатива не найдена или её редактирование недоступно.' => [
        'ru' => 'Инициатива не найдена или её редактирование недоступно.',
        'sah' => 'Көҕүлээһин кыайан буллубат эбэтэр редактирование сатаммат.'
    ],
    'Слишком много запросов. Попробуйте через несколько минут.' => [
        'ru' => 'Слишком много запросов. Попробуйте через несколько минут.',
        'sah' => 'Аһары элбэх запрос. Аҕыйах мүнүүтэнэн боруобалааҥ.'
    ],
    'Выберите вариант ответа.' => [
        'ru' => 'Выберите вариант ответа.',
        'sah' => 'Эппиэт варианын талыҥ.'
    ],
    'Опрос не найден или уже закрыт.' => [
        'ru' => 'Опрос не найден или уже закрыт.',
        'sah' => 'Ыйытыы булуллубатах эбэтэр сабыллыбыт.'
    ],
    'Выбранный вариант ответа некорректен.' => [
        'ru' => 'Выбранный вариант ответа некорректен.',
        'sah' => 'Талыллыбыт эппиэт вариана сыыһа.'
    ],
    'Ваш голос принят. Спасибо за участие!' => [
        'ru' => 'Ваш голос принят. Спасибо за участие!',
        'sah' => 'Куоласкыт ылылынна. Кыттыбыккар махтал!'
    ],
    'С этого номера в данном опросе голос уже был учтён.' => [
        'ru' => 'С этого номера в данном опросе голос уже был учтён.',
        'sah' => 'Бу нүөмэртэн бу ыйытыыга куолас учуоттаммыта.'
    ],
    'Не удалось сохранить голос. Попробуйте позже.' => [
        'ru' => 'Не удалось сохранить голос. Попробуйте позже.',
        'sah' => 'Куолаһын кыайан харыстаммат. Кэлин боруобалааҥ.'
    ],
    'Проверьте номер телефона и демонстрационный код 123456.' => [
        'ru' => 'Проверьте номер телефона и демонстрационный код 123456.',
        'sah' => 'Телефон нүөмэрин уонна демонстрационнай код 123456 бэрэбиэркэлээҥ.'
    ],
    'Вы успешно вошли в демонстрационный кабинет.' => [
        'ru' => 'Вы успешно вошли в демонстрационный кабинет.',
        'sah' => 'Демонстрационнай кабинекка ситиһиилээхтик киирдигит.'
    ],
    'Не удалось определить инициативу.' => [
        'ru' => 'Не удалось определить инициативу.',
        'sah' => 'Көҕүлээһини кыайан быһаарбатылар.'
    ],
    'Проверьте название, описание и выбранный район.' => [
        'ru' => 'Проверьте название, описание и выбранный район.',
        'sah' => 'Аатын, ойуутун уонна талбыт оройуонун бэрэбиэркэлээҥ.'
    ],
    'Редактирование этой инициативы недоступно.' => [
        'ru' => 'Редактирование этой инициативы недоступно.',
        'sah' => 'Бу көҕүлээһини редакциялыыр кыаллыбат.'
    ],
    'Выбранный район не найден.' => [
        'ru' => 'Выбранный район не найден.',
        'sah' => 'Талыллыбыт оройуон булуллубатах.'
    ],
    'Исправления сохранены. Инициатива отправлена на повторную модерацию.' => [
        'ru' => 'Исправления сохранены. Инициатива отправлена на повторную модерацию.',
        'sah' => 'Көннөрүүлэр  хааллылар. Көҕүлээһин саҥаттан модерацияҕа ыытылынна.'
    ],
    'Неверный логин или пароль, либо учётная запись заблокирована.' => [
        'ru' => 'Неверный логин или пароль, либо учётная запись заблокирована.',
        'sah' => 'Сыыһа логин эбэтэр пароль, эбэтэр счет сабыллыбыт.'
    ],
    'Недостаточно прав.' => [
        'ru' => 'Недостаточно прав.',
        'sah' => 'Ситэтэ суох быраап.'
    ],
    'Логин: от 3 до 50 символов, только латинские буквы, цифры, точка, дефис и подчёркивание.' => [
        'ru' => 'Логин: от 3 до 50 символов, только латинские буквы, цифры, точка, дефис и подчёркивание.',
        'sah' => 'Логин: 3-тэн 50-ҥэ диэри символ, латыын буукубалара, сыыппаралар, точка, дефис уонна подчеркивание эрэ.'
    ],
    'Пароль должен содержать от 12 до 200 символов.' => [
        'ru' => 'Пароль должен содержать от 12 до 200 символов.',
        'sah' => 'Пароль 12-тэн 200-кэ диэри бэлиэлээх буолуохтаах.'
    ],
    'Выбрана неверная роль.' => [
        'ru' => 'Выбрана неверная роль.',
        'sah' => 'Сыыһа оруолу таллыҥ.'
    ],
    'Учётная запись успешно создана.' => [
        'ru' => 'Учётная запись успешно создана.',
        'sah' => 'Учётнай запись ситиһиилээхтик тэрилиннэ.'
    ],
    'Не удалось создать учётную запись. Возможно, такой логин уже занят.' => [
        'ru' => 'Не удалось создать учётную запись. Возможно, такой логин уже занят.',
        'sah' => 'Учётнай запись тэрийэр кыаллыбата. Баҕар, маннык логин номнуо дьарыктаммыт буолуон сөп.'
    ],
    'Нельзя заблокировать собственную учётную запись.' => [
        'ru' => 'Нельзя заблокировать собственную учётную запись.',
        'sah' => 'Бэйэн учётнай записькин сабарын сатаммат.'
    ],
    'Учётная запись не найдена.' => [
        'ru' => 'Учётная запись не найдена.',
        'sah' => 'Учётнай запись булуллубатах.'
    ],
    'Нельзя заблокировать последнего активного администратора.' => [
        'ru' => 'Нельзя заблокировать последнего активного администратора.',
        'sah' => 'Бүтэһик активнай администраторы сабар сатаммат.'
    ],
    'Статус учётной записи изменён.' => [
        'ru' => 'Статус учётной записи изменён.',
        'sah' => 'Учётнай запись статуһа уларыйда.'
    ],
    'Инициатива опубликована.' => [
        'ru' => 'Инициатива опубликована.',
        'sah' => 'Көҕүлээһин таҕыста.'
    ],
    'Инициатива не найдена или уже обработана.' => [
        'ru' => 'Инициатива не найдена или уже обработана.',
        'sah' => 'Көҕүлээһин булуллубатах эбэтэр хайыы-үйэ ырытыллыбыт.'
    ],
    'Укажите причину отклонения от 5 до 1000 символов.' => [
        'ru' => 'Укажите причину отклонения от 5 до 1000 символов.',
        'sah' => '5-тэн 1000-ҕа символга диэри туорааһын биричиинэтин ыйыҥ.'
    ],
    'Инициатива отклонена. Причина сохранена.' => [
        'ru' => 'Инициатива отклонена. Причина сохранена.',
        'sah' => 'Көҕүлээһин аккаастанна. Төрүөтэ оннунан хаалла.'
    ]
];

    


    $flashText = $flashMessage['message'];
    $flashRu = $flashText;
    $flashSah = $flashTranslations[$flashText]['sah'] ?? $flashText;
    ?>

    <div class="flash-message flash-<?= e($flashMessage['type'] ?? 'info') ?>"
         role="status"
         data-ru="<?= e($flashRu) ?>"
         data-sah="<?= e($flashSah) ?>">
        <?= e($flashRu) ?>
    </div>
<?php endif; ?>
    <script>
(function () {
    const button = document.getElementById('mobile-menu-toggle');
    const header = document.querySelector('.topbar');

    if (!button || !header) return;

    function closeMenu() {
        header.classList.remove('mobile-menu-open');
        button.setAttribute('aria-expanded', 'false');
    }

    button.addEventListener('click', function () {
        const opened = header.classList.toggle('mobile-menu-open');
        button.setAttribute('aria-expanded', String(opened));
    });

    header.querySelectorAll('.main-navigation a').forEach(function (link) {
        link.addEventListener('click', closeMenu);
    });

    document.addEventListener('click', function (event) {
        if (!header.contains(event.target)) {
            closeMenu();
        }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') closeMenu();
    });
})();
</script>
    <script>
(function () {
    const button = document.getElementById('theme-toggle');
    const icon = document.getElementById('theme-icon');

    if (!button || !icon) return;

    const savedTheme = localStorage.getItem('golosTheme');
    const darkEnabled = savedTheme === 'dark';

    function applyTheme(isDark) {
        document.documentElement.classList.toggle('dark-theme', isDark);

        button.setAttribute('aria-pressed', String(isDark));
        button.setAttribute(
            'aria-label',
            isDark ? 'Включить светлую тему' : 'Включить тёмную тему'
        );
        button.setAttribute(
            'title',
            isDark ? 'Светлая тема' : 'Тёмная тема'
        );

        if (isDark) {
            icon.innerHTML =
                '<circle cx="12" cy="12" r="4"></circle>' +
                '<path d="M12 2v2"></path>' +
                '<path d="M12 20v2"></path>' +
                '<path d="m4.93 4.93 1.42 1.42"></path>' +
                '<path d="m17.65 17.65 1.42 1.42"></path>' +
                '<path d="M2 12h2"></path>' +
                '<path d="M20 12h2"></path>' +
                '<path d="m6.35 17.65-1.42 1.42"></path>' +
                '<path d="m19.07 4.93-1.42 1.42"></path>';
        } else {
            icon.innerHTML =
                '<path d="M20.9 13A9 9 0 0 1 11 3.1 9 9 0 1 0 20.9 13Z"></path>';
        }
    }

    applyTheme(darkEnabled);

    button.addEventListener('click', function () {
        const isDark =
            !document.documentElement.classList.contains('dark-theme');

        localStorage.setItem('golosTheme', isDark ? 'dark' : 'light');
        applyTheme(isDark);
    });
})();
</script>