<?php
declare(strict_types=1);
require_once __DIR__ . '/db.php';

function getBalance(int $userId): int {
    if ($userId < 1) throw new InvalidArgumentException('Invalid user ID.');
    $s = db()->prepare('SELECT COALESCE(SUM(delta),0) FROM points_ledger WHERE user_id=?');
    $s->execute([$userId]);
    return (int)$s->fetchColumn();
}

function getPointsHistory(int $userId, int $limit = 20): array {
    if ($userId < 1 || $limit < 1 || $limit > 100) throw new InvalidArgumentException('Invalid history request.');
    $s = db()->prepare('SELECT id,delta,reason,ref_id,created_at FROM points_ledger WHERE user_id=? ORDER BY id DESC LIMIT ?');
    $s->bindValue(1, $userId, PDO::PARAM_INT);
    $s->bindValue(2, $limit, PDO::PARAM_INT);
    $s->execute();
    return $s->fetchAll();
}
