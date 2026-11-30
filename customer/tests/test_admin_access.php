<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/src/auth.php';
start_session();
$_SESSION['user_id']=999999;$_SESSION['role']='customer';$_SESSION['email']='customer@test.invalid';
$denied = !role_allowed('admin');
return ['Admin route access control',$denied,'Customer role is denied by the shared admin role guard.'];
