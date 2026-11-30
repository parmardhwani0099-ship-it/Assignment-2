<?php
declare(strict_types=1);
require_once dirname(__DIR__,3).'/src/auth.php';
require_role('admin');
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify()) { http_response_code(403); exit('Invalid request or CSRF token.'); }
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$next = (string)($_POST['status'] ?? '');
if (!$id || !in_array($next, ['fulfilled','cancelled'], true)) { flash('error','Invalid fulfillment request.'); redirect('admin/redemptions/index.php'); }
$pdo = db();
try {
    $pdo->beginTransaction();
    $s = $pdo->prepare('SELECT user_id,reward_id,status FROM redemptions WHERE id=? FOR UPDATE');
    $s->execute([$id]);
    $redemption = $s->fetch();
    if (!$redemption || $redemption['status'] !== 'pending') throw new DomainException('Only pending redemptions can be updated.');

    if ($next === 'cancelled') {
        $reward = $pdo->prepare('SELECT id FROM rewards WHERE id=? FOR UPDATE');
        $reward->execute([(int)$redemption['reward_id']]);
        if (!$reward->fetch()) throw new DomainException('Reward details are unavailable; cancellation was not applied.');
        $debit = $pdo->prepare("SELECT ABS(delta) FROM points_ledger WHERE user_id=? AND reason='reward_redeem' AND ref_id=?");
        $debit->execute([(int)$redemption['user_id'],$id]);
        $points = (int)$debit->fetchColumn();
        if ($points < 1) throw new DomainException('Original points debit was not found; cancellation was not applied.');
        $restore = $pdo->prepare('UPDATE rewards SET stock=stock+1 WHERE id=?');
        $restore->execute([(int)$redemption['reward_id']]);
        $refund = $pdo->prepare("INSERT INTO points_ledger(user_id,delta,reason,ref_id) VALUES(?,?,'reward_refund',?)");
        $refund->execute([(int)$redemption['user_id'],$points,$id]);
    }

    $u = $pdo->prepare("UPDATE redemptions SET status=?,fulfilled_at=?,updated_at=NOW() WHERE id=? AND status='pending'");
    $u->execute([$next,$next==='fulfilled'?date('Y-m-d H:i:s'):null,$id]);
    if ($u->rowCount() !== 1) throw new DomainException('The redemption status changed. Refresh and retry.');
    audit_log($pdo,admin_action_user(),'redemption_'.$next,['redemption_id'=>$id,'customer_id'=>(int)$redemption['user_id']]);
    $pdo->commit();
    flash('success',$next==='cancelled' ? 'Redemption cancelled. Points were refunded and stock restored.' : 'Redemption marked fulfilled.');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    if ($e instanceof DomainException) flash('error',$e->getMessage());
    else { error_log($e->getMessage()); flash('error','Unable to update redemption.'); }
}
redirect('admin/redemptions/index.php');
