<?php
declare(strict_types=1);

function rate_limit(
    string $action,
    int $maxAttempts = 10,
    int $windowSeconds = 60,
    int $blockSeconds = 300,
    ?string $identity = null
): bool {
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';

    $secret = defined('APP_RATE_SECRET')
        ? APP_RATE_SECRET
        : 'development-only-secret';

   // Для участника используем номер телефона.
// Для общего ограничения используем IP-адрес.
if ($identity !== null && $identity !== '') {
    $rateSubject = 'user:' . $identity;
} else {
    $rateSubject = 'ip:' . $ip;
}

    $subjectHash = hash_hmac('sha256', $rateSubject, $secret);

    $pdo = db();

    $stmt = $pdo->prepare(
        "SELECT * FROM rate_limits
         WHERE action_key = ? AND subject_hash = ?
         LIMIT 1"
    );
    $stmt->execute([$action, $subjectHash]);
    $record = $stmt->fetch();

    $now = new DateTimeImmutable(
    db()->query('SELECT NOW()')->fetchColumn()
);

    if ($record && !empty($record['blocked_until'])) {
        $blockedUntil = new DateTimeImmutable($record['blocked_until']);

        if ($blockedUntil > $now) {
            http_response_code(429);
            flash('error', 'Слишком много запросов. Попробуйте позже.');
            return false;
        }
    }

    if (!$record) {
        $insert = $pdo->prepare(
            "INSERT INTO rate_limits
             (action_key, subject_hash, attempts, window_started_at)
             VALUES (?, ?, 1, NOW())"
        );
        $insert->execute([$action, $subjectHash]);
        return true;
    }

    $windowStart = new DateTimeImmutable($record['window_started_at']);
    $elapsed = $now->getTimestamp() - $windowStart->getTimestamp();

    if ($elapsed >= $windowSeconds) {
        $reset = $pdo->prepare(
            "UPDATE rate_limits
             SET attempts = 1,
                 window_started_at = NOW(),
                 blocked_until = NULL
             WHERE id = ?"
        );
        $reset->execute([$record['id']]);
        return true;
    }

    $attempts = (int)$record['attempts'] + 1;

    if ($attempts > $maxAttempts) {
        $block = $pdo->prepare(
            "UPDATE rate_limits
             SET attempts = ?,
                 blocked_until = DATE_ADD(NOW(), INTERVAL ? SECOND)
             WHERE id = ?"
        );
        $block->execute([$attempts, $blockSeconds, $record['id']]);

        http_response_code(429);
        flash('error', 'Слишком много запросов. Попробуйте через несколько минут.');
        return false;
    }

    $update = $pdo->prepare(
        "UPDATE rate_limits SET attempts = ? WHERE id = ?"
    );
    $update->execute([$attempts, $record['id']]);

    return true;
}
