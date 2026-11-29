<?php
require_once __DIR__ . '/includes/bootstrap.php';
$pollId = filter_input(INPUT_GET, 'poll', FILTER_VALIDATE_INT);
$stmt = db()->prepare("SELECT * FROM polls WHERE id=?"); $stmt->execute([$pollId]); $poll = $stmt->fetch();
if (!$poll) { http_response_code(404); exit('Опрос не найден.'); }
$stmt = db()->prepare("SELECT o.title,COUNT(v.id) AS votes FROM poll_options o LEFT JOIN votes v ON v.option_id=o.id WHERE o.poll_id=? GROUP BY o.id ORDER BY votes DESC,o.id");
$stmt->execute([$pollId]); $rows = $stmt->fetchAll();
$total = array_sum(array_map(fn($r) => (int)$r['votes'], $rows));
$pageTitle = 'Результаты — ' . APP_NAME;
require __DIR__ . '/includes/header.php';
?>
<section class="section results-page">
  <a class="text-link" href="index.php#vote">← Вернуться к голосованиям</a>
  <span class="eyebrow">РЕЗУЛЬТАТЫ ГОЛОСОВАНИЯ</span><h1><?= e($poll['title']) ?></h1>
  <p class="muted">Всего учтено голосов: <?= $total ?></p>
  <div class="panel results-list">
  <?php foreach ($rows as $row): $count=(int)$row['votes']; $percent=$total ? round($count/$total*100) : 0; ?>
    <div class="result-row"><div class="result-label"><strong><?= e($row['title']) ?></strong><span><?= $count ?> · <?= $percent ?>%</span></div><div class="bar"><span style="width:<?= $percent ?>%"></span></div></div>
  <?php endforeach; ?>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
