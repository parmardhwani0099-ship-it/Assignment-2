<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/src/db.php';
$pdo=db();$name='Test reward '.bin2hex(random_bytes(3));$s=$pdo->prepare('INSERT INTO rewards(name,description,points_cost,stock,active) VALUES(?,?,100,5,1)');$s->execute([$name,'test']);$id=(int)$pdo->lastInsertId();
$pdo->prepare('UPDATE rewards SET name=?,points_cost=150 WHERE id=?')->execute([$name.' edited',$id]);$pdo->prepare('UPDATE rewards SET active=0 WHERE id=?')->execute([$id]);
$q=$pdo->prepare('SELECT name,points_cost,active FROM rewards WHERE id=?');$q->execute([$id]);$r=$q->fetch();$ok=$r && $r['name']===$name.' edited' && (int)$r['points_cost']===150 && (int)$r['active']===0;
$pdo->prepare('DELETE FROM rewards WHERE id=?')->execute([$id]);
return ['Reward create, edit and deactivate',$ok,'Database state reflects all three CRUD operations.'];
