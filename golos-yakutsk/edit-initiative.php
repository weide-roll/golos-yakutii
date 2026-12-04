
<?php
require_once __DIR__ . '/includes/bootstrap.php';

require_user();

$user = current_user();
$phone = (string)($user['phone'] ?? '');
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if ($phone === '' || !$id || $id <= 0) {
    flash('error', 'Неверная ссылка на инициативу.');
    header('Location: cabinet.php');
    exit;
}

// Получаем только собственную отклонённую инициативу
$stmt = db()->prepare(
    "SELECT id, district_id, title, description, status
     FROM initiatives
     WHERE id = ? AND phone = ? AND status = 'rejected'
     LIMIT 1"
);
$stmt->execute([$id, $phone]);
$initiative = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$initiative) {
    flash('error', 'Инициатива не найдена или её редактирование недоступно.');
    header('Location: cabinet.php');
    exit;
}

// Получаем список районов
$districts = db()->query(
    "SELECT id, name FROM districts ORDER BY name"
)->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'Редактирование инициативы';

require __DIR__ . '/includes/header.php';
?>

<section class="section narrow">
   <span class="eyebrow"
      data-ru="ЛИЧНЫЙ КАБИНЕТ"
      data-sah="БЭЙЭ КАБИНЕТ">ЛИЧНЫЙ КАБИНЕТ</span>
    <h1 data-ru="Исправление инициативы"
    data-sah="Көҕүлээһин көннөрүүтэ">Исправление инициативы</h1>

    <p data-ru="Исправьте замечания модератора и отправьте инициативу на повторную проверку."
   data-sah="Модератор бэлиэтээһиннэрин көннөрөн баран, көҕүлээһини саҥаттан бэрэбиэркэҕэ ыытыҥ.">
    Исправьте замечания модератора и отправьте инициативу на повторную проверку.
   </p>

    <form method="post" action="update-initiative.php" class="panel form-grid">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="id" value="<?= (int)$initiative['id'] ?>">

       <label>
    <span data-ru="Название инициативы"
          data-sah="Көҕүлээһин аата">Название инициативы</span>
    <input
        type="text"
        name="title"
        minlength="5"
        maxlength="140"
        required
        value="<?= e($initiative['title']) ?>"
    >
</label>
<label>
    <span data-ru="Район" data-sah="Оройуон">Район</span>
    <select name="district_id" required>
        <option value=""
                data-ru="Выберите район"
                data-sah="Оройуону талын">
            Выберите район
        </option>

        <?php foreach ($districts as $district): ?>
            <option
                value="<?= (int)$district['id'] ?>"
                <?= (int)$district['id'] === (int)$initiative['district_id'] ? 'selected' : '' ?>
            >
                <?= e($district['name']) ?>
            </option>
        <?php endforeach; ?>
        </select>
</label>
       <label>
    <span data-ru="Описание инициативы"
          data-sah="Көҕүлээһин ойуулуута">Описание инициативы</span>
    <textarea
        name="description"
        minlength="15"
        maxlength="2000"
        rows="7"
        required
    ><?= e($initiative['description']) ?></textarea>
</label>
       <p class="form-help"
   data-ru="После сохранения инициатива снова поступит на модерацию."
   data-sah="Харыстаммытын кэннэ көҕүлээһин эмиэ модерацияҕа киириэҕэ.">
    После сохранения инициатива снова поступит на модерацию.
</p>

<button class="btn btn-primary" type="submit"
        data-ru="Сохранить исправления"
        data-sah="Көннөрүүнү харыстаа">
    Сохранить исправления
</button>

<a href="cabinet.php"
   data-ru="Отмена"
   data-sah="Көтүрүү">Отмена</a>
            </form>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
