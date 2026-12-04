
<?php
require_once __DIR__ . '/includes/bootstrap.php';

require_user();

$user = current_user();
$phone = (string)($user['phone'] ?? '');

if ($phone === '') {
    header('Location: index.php');
    exit;
}

// Инициативы пользователя
$stmt = db()->prepare(
    "SELECT
        i.id,
        i.district_id,
        d.name AS district_name,
        i.title,
        i.description,
        i.status,
        i.rejection_reason,
        i.created_at
     FROM initiatives i
     LEFT JOIN districts d ON d.id = i.district_id
     WHERE i.phone = ?
     ORDER BY i.created_at DESC"
);
$stmt->execute([$phone]);
$initiatives = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Голоса пользователя
$stmt = db()->prepare(
    "SELECT
        v.id,
        p.title AS poll_title,
        po.title AS option_title,
        v.created_at
     FROM votes v
     INNER JOIN polls p ON p.id = v.poll_id
     LEFT JOIN poll_options po
        ON po.id = v.option_id AND po.poll_id = v.poll_id
     WHERE v.phone = ?
     ORDER BY v.created_at DESC"
);
$stmt->execute([$phone]);
$votes = $stmt->fetchAll(PDO::FETCH_ASSOC);

function cabinet_status(string $status): string
{
    $statuses = [
        'pending' => 'На рассмотрении',
        'published' => 'Опубликована',
        'rejected' => 'Отклонена',
    ];

    return $statuses[$status] ?? 'Неизвестный статус';
}

function cabinet_status_class(string $status): string
{
    $classes = [
        'pending' => 'status-pending',
        'published' => 'status-published',
        'rejected' => 'status-rejected',
    ];

    return $classes[$status] ?? '';
}

$initiativeCount = count($initiatives);
$voteCount = count($votes);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <script>
    (function () {
        const isDark = localStorage.getItem('golosTheme') === 'dark';
        document.documentElement.classList.toggle('dark-theme', isDark);
    })();
    </script>

    <title>Личный кабинет — Голос Севера</title>

    <style>
        * {
            box-sizing: border-box;
        }

        html {
            scroll-behavior: smooth;
        }

        body {
            margin: 0;
            min-height: 100vh;
            padding: 55px 20px 35px;
            position: relative;
            overflow-x: hidden;
            background: #f1f6ff;
            color: #203653;
            font-family: Arial, sans-serif;
            transition: background .25s ease, color .25s ease;
        }

        /* Декоративный фон */
        body::before {
            content: "";
            position: fixed;
            z-index: -1;
            width: 520px;
            height: 520px;
            right: -100px;
            top: 125px;
            border: 18px solid rgba(67, 125, 194, .07);
            border-radius: 50%;
            background:
                radial-gradient(circle,
                    transparent 0 34%,
                    rgba(67, 125, 194, .07) 35% 36%,
                    transparent 37% 48%,
                    rgba(67, 125, 194, .07) 49% 51%,
                    transparent 52%);
            pointer-events: none;
        }

        body::after {
            content: "";
            position: fixed;
            z-index: -1;
            width: 390px;
            height: 390px;
            right: -35px;
            top: 190px;
            border: 2px dashed rgba(67, 125, 194, .12);
            border-radius: 50%;
            pointer-events: none;
        }

        .cabinet {
            width: 100%;
            max-width: 930px;
            margin: 0 auto;
            position: relative;
        }

        /* Верхние элементы */
        .cabinet-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 48px;
        }

        .language-toggle {
            border: 1px solid #d5e4f7;
            border-radius: 30px;
            padding: 10px 17px;
            background: #fff;
            color: #1557a6;
            font-size: 12px;
            font-weight: bold;
            cursor: pointer;
            transition: .2s ease;
        }

        .language-toggle:hover {
            background: #e8f1ff;
            transform: translateY(-2px);
        }

        .back {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: #2464b5;
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
            transition: .2s ease;
        }

        .back:hover {
            color: #103f78;
            transform: translateX(-3px);
        }

        /* Заголовок */
        .cabinet-heading {
            margin-bottom: 28px;
        }

        .eyebrow {
            display: block;
            margin-bottom: 9px;
            color: #2467bd;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 1.2px;
            text-transform: uppercase;
        }

        h1 {
            margin: 0 0 10px;
            color: #172f50;
            font-size: 36px;
            line-height: 1.2;
            font-weight: 800;
            letter-spacing: -.8px;
        }

        .cabinet-subtitle {
            margin: 0;
            color: #788ba5;
            font-size: 14px;
            line-height: 1.6;
        }

        /* Статистика */
        .stats {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 16px;
            margin-bottom: 24px;
        }

        .stat-card {
            display: flex;
            align-items: center;
            gap: 16px;
            padding: 19px 22px;
            border: 1px solid #e5edf8;
            border-radius: 17px;
            background: rgba(255,255,255,.92);
            box-shadow: 0 5px 20px rgba(37, 83, 139, .045);
        }

        .stat-icon {
            width: 48px;
            height: 48px;
            flex: 0 0 48px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 15px;
            background: #e8f1ff;
            color: #2464b5;
            font-size: 23px;
        }

        .stat-number {
            display: block;
            color: #173c70;
            font-size: 25px;
            font-weight: 800;
            line-height: 1.2;
        }

        .stat-label {
            display: block;
            margin-top: 4px;
            color: #7b8da5;
            font-size: 12px;
        }

        /* Карточки */
        .cabinet-card {
            position: relative;
            margin: 18px 0;
            padding: 27px 30px;
            overflow: hidden;
            border: 1px solid #e6edf7;
            border-radius: 19px;
            background: rgba(255,255,255,.96);
            box-shadow: 0 7px 25px rgba(36, 76, 126, .055);
            transition: box-shadow .25s ease, transform .25s ease;
        }

        .cabinet-card:hover {
            box-shadow: 0 10px 30px rgba(36, 76, 126, .09);
        }

        .card-heading {
            display: flex;
            align-items: center;
            gap: 13px;
            margin-bottom: 20px;
        }

        .card-icon {
            width: 42px;
            height: 42px;
            flex: 0 0 42px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 13px;
            background: #eaf2ff;
            color: #205da9;
            font-size: 20px;
        }

        h2 {
            margin: 0;
            color: #193958;
            font-size: 20px;
            line-height: 1.35;
            font-weight: 800;
        }

        .card-description {
            margin: 5px 0 0;
            color: #8797aa;
            font-size: 12px;
        }

        /* Пустые состояния */
        .empty-state {
            padding: 18px 20px;
            border-radius: 13px;
            background: #f5f8fd;
        }

        .empty-state p {
            margin: 0 0 15px;
            color: #788ba5;
            font-size: 13px;
            line-height: 1.7;
        }

        /* Кнопки */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            min-height: 42px;
            padding: 11px 20px;
            border: 0;
            border-radius: 30px;
            background: #2465c5;
            color: #fff !important;
            text-decoration: none;
            font-size: 12px;
            font-weight: 700;
            box-shadow: 0 4px 11px rgba(36, 101, 197, .15);
            transition: .2s ease;
        }

        .btn:hover {
            background: #164c9e;
            box-shadow: 0 6px 15px rgba(36, 101, 197, .23);
            transform: translateY(-2px);
        }

        /* Элементы инициатив и голосов */
        .item {
            padding: 21px 0;
            border-bottom: 1px solid #eaf0f7;
        }

        .item:first-of-type {
            padding-top: 5px;
        }

        .item:last-child {
            padding-bottom: 0;
            border-bottom: 0;
        }

        h3 {
            margin: 0 0 11px;
            color: #203e60;
            font-size: 16px;
            line-height: 1.5;
        }

        .description {
            margin: 0 0 13px;
            color: #60738d;
            font-size: 13px;
            line-height: 1.7;
            white-space: pre-wrap;
            overflow-wrap: anywhere;
        }

        .muted {
            color: #8594a8;
            font-size: 12px;
            line-height: 1.7;
        }

        .item p {
            overflow-wrap: anywhere;
        }

        .item p strong {
            color: #415a78;
        }

        /* Статусы */
        .status {
            display: inline-flex;
            align-items: center;
            margin: 5px 0 10px;
            padding: 7px 13px;
            border-radius: 30px;
            background: #edf2f8;
            color: #53677f;
            font-size: 11px;
            font-weight: 700;
        }

        .status-pending {
            background: #fff4dc;
            color: #98600b;
        }

        .status-published {
            background: #e2f5e9;
            color: #217647;
        }

        .status-rejected {
            background: #fde8e8;
            color: #a83232;
        }

        /* Причина отклонения */
        .reason {
            margin: 13px 0;
            padding: 15px 17px;
            border-left: 4px solid #d65b4a;
            border-radius: 10px;
            background: #fff3f1;
            color: #762f2a;
            font-size: 13px;
            line-height: 1.7;
        }

        .reason strong,
        .reason p {
            color: inherit;
        }

        .reason p {
            margin-bottom: 0;
            overflow-wrap: anywhere;
        }

        /* Нижняя часть */
        .cabinet-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            margin-top: 30px;
            padding: 18px 3px;
        }

        .logout {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            color: #6b83a2;
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
        }

        .logout:hover {
            color: #c04c4c;
        }

        .footer-note {
            margin: 0;
            color: #9aa9bb;
            font-size: 11px;
        }

        /* Кнопка В НАЧАЛО */
        .back-to-top {
            position: fixed;
            right: 22px;
            bottom: 22px;
            z-index: 9999;
            display: none;
            align-items: center;
            justify-content: center;
            gap: 8px;
            min-height: 46px;
            padding: 12px 19px;
            border: none;
            border-radius: 30px;
            background: #1557a6;
            color: #fff !important;
            font-size: 12px;
            font-weight: bold;
            cursor: pointer;
            box-shadow: 0 5px 18px rgba(0,0,0,.17);
            transition: .2s ease;
        }

        .back-to-top.visible {
            display: inline-flex;
        }

        .back-to-top:hover {
            background: #103f78;
            transform: translateY(-3px);
        }

        .back-to-top-icon {
            font-size: 21px;
            line-height: 1;
        }

        /* ТЁМНАЯ ТЕМА */
        html.dark-theme body {
            background: #0b1728;
            color: #e4edf8;
        }

        html.dark-theme body::before {
            border-color: rgba(105, 157, 218, .08);
        }

        html.dark-theme body::after {
            border-color: rgba(105, 157, 218, .12);
        }

        html.dark-theme h1,
        html.dark-theme h2,
        html.dark-theme h3 {
            color: #f0f6ff;
        }

        html.dark-theme .cabinet-subtitle,
        html.dark-theme .muted,
        html.dark-theme .card-description,
        html.dark-theme .stat-label {
            color: #a9bad0;
        }

        html.dark-theme .cabinet-card,
        html.dark-theme .stat-card {
            background: #142338;
            border-color: #304762;
            box-shadow: 0 5px 20px rgba(0,0,0,.16);
        }

        html.dark-theme .stat-number {
            color: #dceaff;
        }

        html.dark-theme .stat-icon,
        html.dark-theme .card-icon {
            background: #203c5c;
            color: #9ac5ff;
        }

        html.dark-theme .empty-state {
            background: #1b304a;
        }

        html.dark-theme .empty-state p,
        html.dark-theme .item p,
        html.dark-theme .item p strong {
            color: #dce8f6;
        }

        html.dark-theme .item {
            border-bottom-color: #304762;
        }

        html.dark-theme .status {
            background: #304762;
            color: #e4edf8;
        }

        html.dark-theme .status-pending {
            background: #49391e;
            color: #ffda91;
        }

        html.dark-theme .status-published {
            background: #1d4534;
            color: #a7e8bd;
        }

        html.dark-theme .status-rejected {
            background: #492a30;
            color: #ffc0c0;
        }

        html.dark-theme .reason {
            background: #39252c;
            color: #ffd9d9;
        }

        html.dark-theme .reason strong,
        html.dark-theme .reason p {
            color: #ffd9d9;
        }

        html.dark-theme .back,
        html.dark-theme .logout {
            color: #83baff;
        }

        html.dark-theme .language-toggle {
            background: #1b304a;
            border-color: #304762;
            color: #a9ccff;
        }

        html.dark-theme .language-toggle:hover {
            background: #263f5e;
        }

        html.dark-theme .footer-note {
            color: #8398b2;
        }

        /* МОБИЛЬНАЯ ВЕРСИЯ */
        @media (max-width: 700px) {
            body {
                padding: 23px 14px 25px;
            }

            body::before {
                width: 300px;
                height: 300px;
                right: -155px;
                top: 180px;
            }

            body::after {
                width: 260px;
                height: 260px;
                right: -130px;
                top: 200px;
            }

            .cabinet-top {
                margin-bottom: 35px;
            }

            .cabinet-heading {
                margin-bottom: 22px;
            }

            h1 {
                font-size: 29px;
            }

            .stats {
                gap: 10px;
            }

            .stat-card {
                gap: 10px;
                padding: 14px 12px;
                border-radius: 14px;
            }

            .stat-icon {
                width: 39px;
                height: 39px;
                flex-basis: 39px;
                border-radius: 12px;
                font-size: 19px;
            }

            .stat-number {
                font-size: 21px;
            }

            .stat-label {
                font-size: 10px;
            }

            .cabinet-card {
                margin: 14px 0;
                padding: 21px 18px;
                border-radius: 16px;
            }

            h2 {
                font-size: 18px;
            }

            h3 {
                font-size: 15px;
            }

            .card-heading {
                gap: 10px;
            }

            .btn {
                width: 100%;
                text-align: center;
                min-height: 44px;
            }

            .cabinet-footer {
                align-items: flex-start;
                flex-direction: column;
                gap: 13px;
            }

            .back-to-top {
                right: 14px;
                bottom: 16px;
                min-height: 44px;
                padding: 12px 16px;
            }
        }

        @media (max-width: 380px) {
            .stats {
                grid-template-columns: 1fr;
            }

            h1 {
                font-size: 26px;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            html {
                scroll-behavior: auto;
            }

            *,
            *::before,
            *::after {
                transition-duration: .01ms !important;
            }
        }
    </style>
</head>

<body>

<main class="cabinet">

    <div class="cabinet-top">

        <a class="back" href="index.php"
           data-ru="← На главную"
           data-sah="← Тутаах сирэйгэ">
            ← На главную
        </a>

        <button
            type="button"
            id="language-toggle"
            class="language-toggle"
            aria-label="Переключить язык"
            title="Переключить язык"
            data-ru-label="Переключить язык"
            data-sah-label="Тыл уларытыы">
            <span id="language-label">САХА</span>
        </button>

    </div>

    <header class="cabinet-heading">

        <span class="eyebrow"
              data-ru="Личный кабинет"
              data-sah="Бэйэ кабинет">
            ЛИЧНЫЙ КАБИНЕТ
        </span>

        <h1 data-ru="Личный кабинет"
            data-sah="Бэйэ кабинет">
            Личный кабинет
        </h1>

        <p class="cabinet-subtitle">
            <span data-ru="Ваш номер:"
                  data-sah="Эһиги нүөмэргит:">
                Ваш номер:
            </span>
            <?= e($phone) ?>
        </p>

    </header>

    <!-- Статистика -->
    <section class="stats">

        <div class="stat-card">
            <div class="stat-icon">✦</div>
            <div>
                <span class="stat-number"><?= $initiativeCount ?></span>
                <span class="stat-label"
                      data-ru="Мои инициативы"
                      data-sah="Мин көҕүлээһиним">
                    Мои инициативы
                </span>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">✓</div>
            <div>
                <span class="stat-number"><?= $voteCount ?></span>
                <span class="stat-label"
                      data-ru="Мои голоса"
                      data-sah="Мин куолаһым">
                    Мои голоса
                </span>
            </div>
        </div>

    </section>

    <!-- Инициативы -->
    <section class="cabinet-card">

        <div class="card-heading">
            <div class="card-icon">✦</div>
            <div>
                <h2 data-ru="Мои инициативы"
                    data-sah="Мин көҕүлээһиним">
                    Мои инициативы
                </h2>
                <p class="card-description"
                   data-ru="Ваши предложения для развития города"
                   data-sah="Куорат сайдыытыгар эһиги көҕүлээһиннэргит">
                    Ваши предложения для развития города
                </p>
            </div>
        </div>

        <?php if (!$initiatives): ?>

            <div class="empty-state">
                <p data-ru="Вы пока не отправляли инициатив. Предложите свою идею и помогите сделать город лучше!"
                   data-sah="Көҕүлээһини ыыта иликкит. Санааҕытын киллэрэн куорат сайдыытыгар көмөлөһүҥ!">
                    Вы пока не отправляли инициатив. Предложите свою идею и помогите сделать город лучше!
                </p>

                <a class="btn" href="index.php#initiatives"
                   data-ru="＋ Предложить инициативу"
                   data-sah="＋ Көҕүлээһини киллэр">
                    ＋ Предложить инициативу
                </a>
            </div>

        <?php else: ?>

            <?php foreach ($initiatives as $item): ?>

                <article class="item">

                    <h3><?= e($item['title']) ?></h3>

                    <p class="description"><?= e($item['description']) ?></p>

                    <p class="muted">
                        <strong data-ru="Округ / район:"
                                data-sah="Уокурук / оройуон:">
                            Округ / район:
                        </strong>
                        <?= e($item['district_name'] ?? 'Не указан') ?>
                    </p>

                    <p class="muted">
                        <strong data-ru="Дата подачи:"
                                data-sah="Ыытыы күнэ:">
                            Дата подачи:
                        </strong>

                        <?= !empty($item['created_at'])
                            ? date('d.m.Y H:i', strtotime($item['created_at']))
                            : 'Не указана' ?>
                    </p>

                    <span class="status <?= e(cabinet_status_class($item['status'])) ?>">

                        <?php if ($item['status'] === 'pending'): ?>
                            <span data-ru="На рассмотрении"
                                  data-sah="Көрүллэ сылдьар">
                                На рассмотрении
                            </span>

                        <?php elseif ($item['status'] === 'published'): ?>
                            <span data-ru="Опубликована"
                                  data-sah="Таһаарыллыбыт">
                                Опубликована
                            </span>

                        <?php elseif ($item['status'] === 'rejected'): ?>
                            <span data-ru="Отклонена"
                                  data-sah="Тахсыбат">
                                Отклонена
                            </span>

                        <?php else: ?>
                            <?= e(cabinet_status($item['status'])) ?>
                        <?php endif; ?>

                    </span>

                    <?php if (
                        $item['status'] === 'rejected'
                        && !empty($item['rejection_reason'])
                    ): ?>

                        <div class="reason">

                            <strong data-ru="Причина отклонения:"
                                    data-sah="Тахсыбат төрүөтэ:">
                                Причина отклонения:
                            </strong>

                            <p><?= e($item['rejection_reason']) ?></p>

                        </div>

                    <?php endif; ?>

                    <?php if ($item['status'] === 'rejected'): ?>

                        <p>
                            <a class="btn"
                               href="edit-initiative.php?id=<?= (int)$item['id'] ?>"
                               data-ru="Исправить инициативу"
                               data-sah="Көҕүлээһин көннөрүүтэ">
                                Исправить инициативу
                            </a>
                        </p>

                    <?php endif; ?>

                </article>

            <?php endforeach; ?>

        <?php endif; ?>

    </section>

    <!-- Голоса -->
    <section class="cabinet-card">

        <div class="card-heading">
            <div class="card-icon">✓</div>
            <div>
                <h2 data-ru="Мои голоса"
                    data-sah="Мин куолаһым">
                    Мои голоса
                </h2>
                <p class="card-description"
                   data-ru="Ваше участие в жизни города"
                   data-sah="Куорат олохугар эһиги кыттыыгыт">
                    Ваше участие в жизни города
                </p>
            </div>
        </div>

        <?php if (!$votes): ?>

            <div class="empty-state">

                <p data-ru="Вы пока не участвовали в голосованиях. Ваш голос важен для развития города!"
                   data-sah="Куоласка кытта иликкит. Эһиги куолаһыгыт куорат сайдыытыгар суолталаах!">
                    Вы пока не участвовали в голосованиях. Ваш голос важен для развития города!
                </p>

                <a class="btn" href="index.php#vote"
                   data-ru="Перейти к голосованиям"
                   data-sah="Куоластааһыҥҥа киирии">
                    Перейти к голосованиям
                </a>

            </div>

        <?php else: ?>

            <?php foreach ($votes as $vote): ?>

                <article class="item">

                    <h3><?= e($vote['poll_title']) ?></h3>

                    <p>
                        <span class="muted"
                              data-ru="Ваш ответ:"
                              data-sah="Эһиги эппиэккит:">
                            Ваш ответ:
                        </span>

                        <strong>
                            <?php if (!empty($vote['option_title'])): ?>
                                <?= e($vote['option_title']) ?>
                            <?php else: ?>
                                <span data-ru="Вариант недоступен"
                                      data-sah="Вариан суох">
                                    Вариант недоступен
                                </span>
                            <?php endif; ?>
                        </strong>
                    </p>

                    <p class="muted">
                        <span data-ru="Дата голосования:"
                              data-sah="Куоластааһын күнэ:">
                            Дата голосования:
                        </span>

                        <?= e($vote['created_at']) ?>
                    </p>

                </article>

            <?php endforeach; ?>

        <?php endif; ?>

    </section>

    <footer class="cabinet-footer">

        <a class="logout" href="logout.php"
           data-ru="↪ Выйти из личного кабинета"
           data-sah="↪ Бэйэ кабинеттан тахсыы">
            ↪ Выйти из личного кабинета
        </a>

        <p class="footer-note"
           data-ru="Учебный демонстрационный проект «Голос горожанина — Якутск»"
           data-sah="Үөрэтэр дьоҕурдаах «Куорат олохтооҕун куолаһа — Дьокуускай»">
            Учебный демонстрационный проект «Голос горожанина — Якутск»
        </p>

    </footer>

</main>

<button
    type="button"
    class="back-to-top"
    id="backToTop"
    aria-label="В начало страницы">
    <span class="back-to-top-icon">⌂</span>
    <span>В НАЧАЛО</span>
</button>

<script src="assets/app.js"></script>

<script>
(function () {
    const button = document.getElementById('backToTop');

    if (!button) return;

    window.addEventListener('scroll', function () {
        button.classList.toggle('visible', window.scrollY > 200);
    });

    button.addEventListener('click', function () {
        window.scrollTo({
            top: 0,
            behavior: 'smooth'
        });
    });
})();
</script>

</body>
</html>
