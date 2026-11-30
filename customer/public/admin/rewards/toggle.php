<?php
declare(strict_types=1);
require_once dirname(__DIR__,3).'/src/auth.php';require_role('admin');if($_SERVER['REQUEST_METHOD']!=='POST'||!csrf_verify()){http_response_code(403);exit('Invalid request.');}
$id=filter_input(INPUT_POST,'id',FILTER_VALIDATE_INT);if(!$id){flash('error','Invalid reward.');redirect('admin/rewards/index.php');}
$pdo=db();$s=$pdo->prepare('SELECT active FROM rewards WHERE id=?');$s->execute([$id]);$r=$s->fetch();if(!$r){flash('error','Reward not found.');redirect('admin/rewards/index.php');}
$new=(int)!((int)$r['active']);$u=$pdo->prepare('UPDATE rewards SET active=? WHERE id=?');$u->execute([$new,$id]);audit_log($pdo,admin_action_user(),'reward_toggled',['reward_id'=>$id,'active'=>$new]);flash('success',$new?'Reward activated.':'Reward deactivated.');redirect('admin/rewards/index.php');
