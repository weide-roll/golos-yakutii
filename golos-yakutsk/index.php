<?php
require_once __DIR__ . '/includes/bootstrap.php';
$pageTitle = APP_NAME;
$polls = db()->query("SELECT p.*, (SELECT COUNT(*) FROM votes v WHERE v.poll_id=p.id) AS total_votes FROM polls p WHERE p.is_active=1 ORDER BY p.id DESC")->fetchAll();
$initiatives = db()->query("SELECT i.*, d.name AS district_name FROM initiatives i LEFT JOIN districts d ON d.id=i.district_id WHERE i.status='published' ORDER BY i.created_at DESC LIMIT 8")->fetchAll();
$districts = db()->query("SELECT id,name FROM districts ORDER BY name")->fetchAll();
require __DIR__ . '/includes/header.php';
?>
<section class="hero">

  <div class="hero-slider" aria-hidden="true">
    <img src="assets/slide1.jpg" class="active" alt="">
    <img src="assets/slide2.jpg" alt="">
    <img src="assets/slide3.jpg" alt="">
    <img src="assets/slide4.jpg" alt="">
  </div>

  <div class="hero-overlay"></div>

  <div class="hero-copy">
    <span class="eyebrow">ГОРОДСКИЕ РЕШЕНИЯ НАЧИНАЮТСЯ С ВАС</span>
    <h1>Ваш голос.<br><em>Ваш город.</em></h1>
    <p>Предлагайте идеи, участвуйте в опросах и помогайте выбирать, каким станет Якутск.</p>
    <a class="btn btn-primary" href="#vote">Перейти к голосованию</a>
  </div>

  <div class="hero-stat">
    <div class="stat-number">
      <?= (int)db()->query("SELECT COUNT(*) FROM votes")->fetchColumn() ?>
    </div>
    <div>голосов учтено в системе</div>
    <div class="stat-line"></div>
    <small>Данные обновляются после отправки формы</small>
  </div>

</section>

<section class="section" id="login">
  <div class="section-heading"><div><span class="eyebrow">ЛИЧНЫЙ КАБИНЕТ</span><h2>Вход участника</h2></div><p>Для демонстрации используется тестовый код. Реальная SMS не отправляется.</p></div>
  <?php if (current_user()): ?>
    <div class="panel success-panel">Вы вошли как <strong><?= e(current_user()['phone']) ?></strong>. Теперь можно голосовать и отправлять инициативы.</div>
  <?php else: ?>
    <form class="panel form-grid" method="post" action="login.php" id="login-form">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <label>Номер телефона<input type="tel" name="phone" placeholder="+7 999 123-45-67" pattern="[+0-9() -]{10,20}" required></label>
      <label>Демонстрационный SMS-код<input type="text" name="code" inputmode="numeric" placeholder="123456" maxlength="6" required></label>
      <div class="form-help">Тестовый код: <b>123456</b></div>
      <button class="btn btn-primary" type="submit">Войти</button>
    </form>
  <?php endif; ?>
</section>

<section class="section" id="vote">
  <div class="section-heading"><div><span class="eyebrow">УЧАСТВУЙТЕ В РАЗВИТИИ</span><h2>Активные голосования</h2></div><p>Выберите один вариант в интересующем вас опросе.</p></div>
  <?php if (!$polls): ?><div class="panel">Пока нет активных голосований. Добавьте опрос через базу данных.</div><?php endif; ?>
  <div class="poll-grid">
  <?php foreach ($polls as $poll):
    $stmt = db()->prepare("SELECT o.id,o.title,COUNT(v.id) AS votes FROM poll_options o LEFT JOIN votes v ON v.option_id=o.id WHERE o.poll_id=? GROUP BY o.id ORDER BY o.id");
    $stmt->execute([$poll['id']]); $options = $stmt->fetchAll();
  ?>
    <article class="panel poll-card">
      <div class="poll-top"><span class="tag">ОПРОС ГОРОДА</span><span class="muted"><?= (int)$poll['total_votes'] ?> голосов</span></div>
      <h3><?= e($poll['title']) ?></h3>
      <form method="post" action="vote.php" class="vote-form">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="poll_id" value="<?= (int)$poll['id'] ?>">
        <?php foreach ($options as $option): ?>
          <label class="choice"><input type="radio" name="option_id" value="<?= (int)$option['id'] ?>" required><span><?= e($option['title']) ?></span></label>
        <?php endforeach; ?>
        <button class="btn btn-dark" type="submit">Проголосовать</button>
      </form>
      <a class="text-link" href="results.php?poll=<?= (int)$poll['id'] ?>">Посмотреть результаты →</a>
    </article>
  <?php endforeach; ?>
  </div>
</section>

<section class="section" id="initiatives">
  <div class="section-heading"><div><span class="eyebrow">ИДЕИ ЖИТЕЛЕЙ</span><h2>Предложить инициативу</h2></div><p>Расскажите, что стоит улучшить в вашем районе.</p></div>
  <form class="panel initiative-form" method="post" action="initiative.php">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <label>Название инициативы<input name="title" maxlength="140" placeholder="Например: Освещение во дворе" required></label>
    <label>Округ / район<select name="district_id" required><option value="">Выберите округ</option><?php foreach ($districts as $d): ?><option value="<?= (int)$d['id'] ?>"><?= e($d['name']) ?></option><?php endforeach; ?></select></label>
    <label>Описание<textarea name="description" rows="4" maxlength="2000" placeholder="Опишите проблему и предлагаемое решение..." required></textarea></label>
    <button class="btn btn-primary" type="submit">Отправить инициативу</button>
    <p class="form-help">После отправки инициатива появится в публичном списке после проверки модератором.</p>
  </form>
</section>

<section class="section">
  <div class="section-heading"><div><span class="eyebrow">ОТ ЖИТЕЛЕЙ</span><h2>Опубликованные инициативы</h2></div></div>
  <div class="initiative-list">
    <?php foreach ($initiatives as $item): ?>
      <article class="panel initiative-item"><div><span class="tag"><?= e($item['district_name'] ?? 'Якутск') ?></span><h3><?= e($item['title']) ?></h3><p><?= nl2br(e($item['description'])) ?></p></div><small><?= e(date('d.m.Y', strtotime($item['created_at']))) ?></small></article>
    <?php endforeach; ?>
    <?php if (!$initiatives): ?><div class="panel">Пока нет опубликованных инициатив.</div><?php endif; ?>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
