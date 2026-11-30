<?php
$flashMessage = take_flash();
$user = current_user();
?>
<!doctype html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle ?? APP_NAME) ?></title>
  <link rel="stylesheet" href="assets/style.css?v=2">
<script src="assets/app.js?v=2" defer></script>
</head>
<body>
<header class="topbar">
  <a class="brand" href="index.php"><span class="brand-mark">Г</span><span>Голос горожанина<small>Якутск · инициативы жителей</small></span></a>
  <nav>
    <a href="index.php#vote">Голосование</a>
    <a href="index.php#initiatives">Инициативы</a>
    <a href="admin.php">Администратор</a>
    <?php if ($user): ?><a href="logout.php">Выйти</a><?php endif; ?>
  </nav>
</header>
<main class="container">
<?php if ($flashMessage): ?>
  <div class="notice <?= e($flashMessage['type']) ?>"><?= e($flashMessage['message']) ?></div>
<?php endif; ?>
