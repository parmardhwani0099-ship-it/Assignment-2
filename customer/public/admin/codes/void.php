<?php
declare(strict_types=1);
require_once dirname(__DIR__,3).'/src/auth.php';require_role('admin');
if($_SERVER['REQUEST_METHOD']!=='POST'||!csrf_verify()){http_response_code(403);exit('Invalid request or CSRF token.');}
$id=filter_input(INPUT_POST,'id',FILTER_VALIDATE_INT);$reason=trim((string)($_POST['reason']??'Voided by administrator'));
if(!$id||$id<1){flash('error','Invalid code selected.');redirect('admin/codes/index.php');}
$pdo=db();$s=$pdo->prepare("UPDATE reward_codes SET status='void',void_reason=? WHERE id=? AND status='unused'");$s->execute([$reason,$id]);
if($s->rowCount()===1){audit_log($pdo,admin_action_user(),'reward_code_voided',['code_id'=>$id,'reason'=>$reason]);flash('success','Code voided successfully.');}
else flash('error','Only unused codes can be voided.');
redirect('admin/codes/index.php');
