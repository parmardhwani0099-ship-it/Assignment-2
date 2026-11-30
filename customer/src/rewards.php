<?php
declare(strict_types=1);
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

/** Create a pending reward request and debit points atomically. */
function requestRewardRedemption(int $userId, int $rewardId): array {
    if ($userId < 1 || $rewardId < 1) return ['ok'=>false, 'error'=>'Invalid reward request.'];
    $pdo = db();
    try {
        $pdo->beginTransaction();
        $u = $pdo->prepare('SELECT id FROM users WHERE id=? AND role=\'customer\' FOR UPDATE');
        $u->execute([$userId]);
        if (!$u->fetch()) throw new DomainException('Customer account not found.');

        $s = $pdo->prepare('SELECT id,name,points_cost,stock,active FROM rewards WHERE id=? FOR UPDATE');
        $s->execute([$rewardId]);
        $reward = $s->fetch();
        if (!$reward || !(int)$reward['active']) throw new DomainException('This reward is not available.');
        if ((int)$reward['stock'] < 1) throw new DomainException('This reward is currently out of stock.');

        $b = $pdo->prepare('SELECT COALESCE(SUM(delta),0) FROM points_ledger WHERE user_id=?');
        $b->execute([$userId]);
        $balance = (int)$b->fetchColumn();
        $cost = (int)$reward['points_cost'];
        if ($balance < $cost) throw new DomainException('You do not have enough points for this reward.');

        $stock = $pdo->prepare('UPDATE rewards SET stock=stock-1 WHERE id=? AND stock>0 AND active=1');
        $stock->execute([$rewardId]);
        if ($stock->rowCount() !== 1) throw new DomainException('This reward is no longer available. Refresh and try again.');

        $r = $pdo->prepare("INSERT INTO redemptions(user_id,reward_id,status) VALUES(?,?,'pending')");
        $r->execute([$userId, $rewardId]);
        $redemptionId = (int)$pdo->lastInsertId();
        $l = $pdo->prepare("INSERT INTO points_ledger(user_id,delta,reason,ref_id) VALUES(?,?,'reward_redeem',?)");
        $l->execute([$userId, -$cost, $redemptionId]);
        audit_log($pdo, $userId, 'reward_requested', ['redemption_id'=>$redemptionId,'reward_id'=>$rewardId,'points'=>$cost]);
        $pdo->commit();
        return ['ok'=>true,'message'=>'Reward requested successfully.','redemption_id'=>$redemptionId,'balance'=>$balance-$cost];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        if ($e instanceof DomainException) return ['ok'=>false,'error'=>$e->getMessage()];
        error_log('Reward redemption failed: '.$e->getMessage());
        return ['ok'=>false,'error'=>'Your reward request could not be completed. Please try again.'];
    }
}
