<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/src/db.php';require_once dirname(__DIR__).'/src/redeem.php';require_once dirname(__DIR__).'/src/config.php';
$pdo=db();$pdo->beginTransaction();
try{
 $u=$pdo->prepare("INSERT INTO users(email,password_hash,role) VALUES(?,?,'customer')");$email='void-test-'.bin2hex(random_bytes(4)).'@example.test';$u->execute([$email,password_hash('Password123!',PASSWORD_DEFAULT)]);$uid=(int)$pdo->lastInsertId();
 $p=$pdo->query('SELECT id FROM products LIMIT 1')->fetchColumn();if(!$p)throw new RuntimeException('Seed a product first.');
 $b=$pdo->prepare('INSERT INTO boxes(product_id,batch_id) VALUES(?,?)');$b->execute([$p,'TEST-VOID']);$box=(int)$pdo->lastInsertId();
 $code='ABCDEFGHJKMN';$hash=hash('sha256',$code.PEPPER);$c=$pdo->prepare("INSERT INTO reward_codes(box_id,code_hash,status,batch_id,void_reason) VALUES(?,?,'void','TEST-VOID','test')");$c->execute([$box,$hash]);
 $pdo->commit();$result=redeemCode($uid,$code);$ok=!($result['ok']??false);
 $pdo->prepare('DELETE FROM redemption_attempts WHERE user_id=?')->execute([$uid]);$pdo->prepare('DELETE FROM audit_log WHERE user_id=?')->execute([$uid]);$pdo->prepare('DELETE FROM reward_codes WHERE box_id=?')->execute([$box]);$pdo->prepare('DELETE FROM boxes WHERE id=?')->execute([$box]);$pdo->prepare('DELETE FROM users WHERE id=?')->execute([$uid]);
 return ['Voided codes cannot be redeemed',$ok,'Redeem engine rejected a code whose status is void.'];
}catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();return ['Voided codes cannot be redeemed',false,$e->getMessage()];}
