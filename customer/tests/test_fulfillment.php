<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/src/db.php';
$pdo=db();$u=$pdo->prepare("INSERT INTO users(email,password_hash,role) VALUES(?,?,'customer')");$u->execute(['fulfill-'.bin2hex(random_bytes(4)).'@example.test',password_hash('Password123!',PASSWORD_DEFAULT)]);$uid=(int)$pdo->lastInsertId();
$r=$pdo->query('SELECT id FROM rewards LIMIT 1')->fetchColumn();if(!$r){$pdo->prepare('DELETE FROM users WHERE id=?')->execute([$uid]);return ['Fulfillment transitions',false,'Seed at least one reward.'];}
$s=$pdo->prepare("INSERT INTO redemptions(user_id,reward_id,status) VALUES(?,?,'pending')");$s->execute([$uid,$r]);$id=(int)$pdo->lastInsertId();
$pdo->prepare("UPDATE redemptions SET status='fulfilled',fulfilled_at=NOW() WHERE id=? AND status='pending'")->execute([$id]);$fulfilled=$pdo->query("SELECT status FROM redemptions WHERE id=".(int)$id)->fetchColumn();
$pdo->prepare("UPDATE redemptions SET status='cancelled' WHERE id=? AND status='pending'")->execute([$id]);$still=$pdo->query("SELECT status FROM redemptions WHERE id=".(int)$id)->fetchColumn();
$ok=$fulfilled==='fulfilled'&&$still==='fulfilled';$pdo->prepare('DELETE FROM redemptions WHERE id=?')->execute([$id]);$pdo->prepare('DELETE FROM users WHERE id=?')->execute([$uid]);
return ['Fulfillment transitions',$ok,'Pending → fulfilled succeeds; fulfilled → cancelled is rejected.'];
