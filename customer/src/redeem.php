<?php
declare(strict_types=1);
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/helpers.php';
function redeemCode(int $userId,string $rawCode,?PDO $connection=null): array {
    $pdo=$connection??db();$normal=strtoupper(preg_replace('/[\s-]+/','',trim($rawCode)));$hash=hash('sha256',$normal.PEPPER);
    $valid=preg_match('/^[A-HJ-NP-Z2-9]{12}$/',$normal)===1;
    try {
        $pdo->beginTransaction();
        $lock=$pdo->prepare('SELECT id FROM users WHERE id=? FOR UPDATE');$lock->execute([$userId]);if(!$lock->fetch()){$pdo->rollBack();return ['ok'=>false,'error'=>'Invalid or already used code'];}
        $rate=$pdo->prepare('SELECT COUNT(*) FROM redemption_attempts WHERE user_id=? AND success=0 AND created_at>=DATE_SUB(NOW(),INTERVAL 1 HOUR)');$rate->execute([$userId]);
        if((int)$rate->fetchColumn()>=10){$pdo->rollBack();return ['ok'=>false,'error'=>'Too many attempts. Try again later.'];}
        if(!$valid){store_failed_attempt($pdo,$userId,$hash,'invalid_format');$pdo->commit();return ['ok'=>false,'error'=>'Invalid or already used code'];}
        $s=$pdo->prepare('SELECT id,status FROM reward_codes WHERE code_hash=? FOR UPDATE');$s->execute([$hash]);$code=$s->fetch();
        if(!$code||$code['status']!=='unused'){store_failed_attempt($pdo,$userId,$hash,'invalid_or_used');$pdo->commit();return ['ok'=>false,'error'=>'Invalid or already used code'];}
        $u=$pdo->prepare("UPDATE reward_codes SET status='redeemed',redeemed_by=?,redeemed_at=NOW() WHERE id=? AND status='unused'");$u->execute([$userId,$code['id']]);
        if($u->rowCount()!==1)throw new RuntimeException('Code was already processed.');
        $l=$pdo->prepare("INSERT INTO points_ledger(user_id,delta,reason,ref_id) VALUES(?,?,'code_redeem',?)");$l->execute([$userId,POINTS_PER_CODE,$code['id']]);
        $a=$pdo->prepare("INSERT INTO redemption_attempts(user_id,code_hash_tried,ip,success) VALUES(?,?,?,1)");$a->execute([$userId,$hash,client_ip()]);
        audit_log($pdo,$userId,'code_redeemed',['code_id'=>(int)$code['id'],'points'=>POINTS_PER_CODE]);
        $pdo->commit();return ['ok'=>true,'message'=>'Code redeemed successfully.','points'=>POINTS_PER_CODE];
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();error_log($e->getMessage());return ['ok'=>false,'error'=>'Redemption could not be completed.'];}
}
function store_failed_attempt(PDO $pdo,int $userId,string $hash,string $reason): void {
    $s=$pdo->prepare('INSERT INTO redemption_attempts(user_id,code_hash_tried,ip,success) VALUES(?,?,?,0)');$s->execute([$userId,$hash,client_ip()]);
    audit_log($pdo,$userId,'redeem_failed',['reason'=>$reason]);
}
