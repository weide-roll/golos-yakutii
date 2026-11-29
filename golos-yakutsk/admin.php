<?php
require_once __DIR__ . '/includes/bootstrap.php';
if (isset($_POST['admin_logout'])) { verify_csrf(); unset($_SESSION['is_admin']); header('Location: admin.php'); exit; }
if (isset($_POST['admin_password'])) {
    verify_csrf();
    if (hash_equals(ADMIN_PASSWORD, (string)$_POST['admin_password'])) { $_SESSION['is_admin']=true; session_regenerate_id(true); }
    else flash('error','Неверный пароль администратора.');
    header('Location: admin.php'); exit;
}
if (empty($_SESSION['is_admin'])) {
    $pageTitle='Вход администратора'; require __DIR__.'/includes/header.php'; ?>
    <section class="section narrow"><span class="eyebrow">УПРАВЛЕНИЕ ПРОЕКТОМ</span><h1>Вход администратора</h1>
    <form method="post" class="panel form-grid"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><label>Пароль администратора<input type="password" name="admin_password" required></label><button class="btn btn-primary">Войти</button></form>
    <p class="form-help">Пароль по умолчанию указан в config.php. Обязательно измените его перед запуском.</p></section>
    <?php require __DIR__.'/includes/footer.php'; exit;
}
if (isset($_POST['publish_id'])) { verify_csrf(); db()->prepare("UPDATE initiatives SET status='published' WHERE id=?")->execute([(int)$_POST['publish_id']]); flash('success','Инициатива опубликована.'); header('Location: admin.php'); exit; }
if (isset($_POST['reject_id'])) { verify_csrf(); db()->prepare("UPDATE initiatives SET status='rejected' WHERE id=?")->execute([(int)$_POST['reject_id']]); flash('success','Инициатива отклонена.'); header('Location: admin.php'); exit; }
$pageTitle='Администрирование'; $pending=db()->query("SELECT i.*,d.name district_name FROM initiatives i LEFT JOIN districts d ON d.id=i.district_id WHERE i.status='pending' ORDER BY i.created_at")->fetchAll();
$votes=(int)db()->query("SELECT COUNT(*) FROM votes")->fetchColumn();
require __DIR__.'/includes/header.php';
?>
<section class="section"><div class="section-heading"><div><span class="eyebrow">ПАНЕЛЬ УПРАВЛЕНИЯ</span><h1>Администрирование</h1></div><form method="post"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><button class="btn btn-outline" name="admin_logout" value="1">Выйти</button></form></div>
<div class="stats-grid"><div class="panel"><b><?= $votes ?></b><span>голосов</span></div><div class="panel"><b><?= count($pending) ?></b><span>инициатив на модерации</span></div></div>
<h2>Инициативы на модерации</h2>
<?php foreach($pending as $item): ?><article class="panel admin-item"><span class="tag"><?= e($item['district_name'] ?? '') ?></span><h3><?= e($item['title']) ?></h3><p><?= nl2br(e($item['description'])) ?></p><small><?= e($item['phone']) ?> · <?= e($item['created_at']) ?></small><div class="admin-actions"><form method="post"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><button class="btn btn-primary" name="publish_id" value="<?= (int)$item['id'] ?>">Опубликовать</button></form><form method="post"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><button class="btn btn-outline" name="reject_id" value="<?= (int)$item['id'] ?>">Отклонить</button></form></div></article><?php endforeach; ?>
<?php if(!$pending): ?><div class="panel">Нет инициатив, ожидающих проверки.</div><?php endif; ?>
</section>
<?php require __DIR__.'/includes/footer.php'; ?>
