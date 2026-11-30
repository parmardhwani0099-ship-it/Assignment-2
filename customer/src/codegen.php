<?php
declare(strict_types=1);
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/helpers.php';
const REWARD_CODE_ALPHABET='ABCDEFGHJKMNPQRSTUVWXYZ23456789';
function generateRewardCode(): string {
    $out=''; for($i=0;$i<12;$i++) $out.=REWARD_CODE_ALPHABET[random_int(0,strlen(REWARD_CODE_ALPHABET)-1)]; return $out;
}
function hashRewardCode(string $code): string {
    $n=strtoupper(preg_replace('/[\s-]+/','',$code));
    if(!preg_match('/^[A-HJ-NP-Z2-9]{12}$/',$n)) throw new InvalidArgumentException('Invalid code format.');
    return hash('sha256',$n.PEPPER);
}
function generateBatch(int $count,int $productId): array {
    if($count<1||$count>10000||$productId<1) throw new InvalidArgumentException('Invalid batch details.');
    $pdo=db(); $batch='BATCH-'.strtoupper(bin2hex(random_bytes(6))); $result=[]; $pdo->beginTransaction();
    try {
        $p=$pdo->prepare('SELECT id FROM products WHERE id=? FOR UPDATE');$p->execute([$productId]);if(!$p->fetch())throw new RuntimeException('Product not found.');
        $b=$pdo->prepare('INSERT INTO boxes(product_id,batch_id) VALUES(?,?)');$c=$pdo->prepare("INSERT INTO reward_codes(box_id,code_hash,status,batch_id) VALUES(?,?,'unused',?)");
        for($i=0;$i<$count;$i++){
            $b->execute([$productId,$batch]);$box=(int)$pdo->lastInsertId();$plain=generateRewardCode();$c->execute([$box,hashRewardCode($plain),$batch]);
            $result[]=['code'=>implode('-',str_split($plain,4)),'box_id'=>$box,'batch_id'=>$batch];
        }
        audit_log($pdo,admin_action_user(),'code_batch_generated',['batch_id'=>$batch,'product_id'=>$productId,'count'=>$count]);
        $pdo->commit();return $result;
    } catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}
