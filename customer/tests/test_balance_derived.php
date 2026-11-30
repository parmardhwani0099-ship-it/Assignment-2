<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/src/db.php';require_once dirname(__DIR__).'/src/points.php';
$pdo=db();$email='balance-'.bin2hex(random_bytes(4)).'@example.test';$s=$pdo->prepare("INSERT INTO users(email,password_hash,role) VALUES(?,?,'customer')");$s->execute([$email,password_hash('Password123!',PASSWORD_DEFAULT)]);$uid=(int)$pdo->lastInsertId();
$l=$pdo->prepare('INSERT INTO points_ledger(user_id,delta,reason) VALUES(?,?,?)');foreach([[100,'test_earn'],[50,'test_earn'],[-30,'test_spend'],[10,'test_earn']] as $x)$l->execute([$uid,$x[0],$x[1]]);
$sum=(int)$pdo->query('SELECT SUM(delta) FROM points_ledger WHERE user_id='.(int)$uid)->fetchColumn();$balance=getBalance($uid);$pdo->prepare('DELETE FROM points_ledger WHERE user_id=?')->execute([$uid]);$pdo->prepare('DELETE FROM users WHERE id=?')->execute([$uid]);
return ['Points balance is ledger-derived',$sum===$balance&&$balance===130,'Balance matches SUM(delta) after mixed earn and spend entries.'];
