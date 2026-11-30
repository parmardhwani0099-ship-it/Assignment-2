<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/src/csrf.php';
start_session();$token=csrf_token();$_POST['csrf_token']=$token;
return ['CSRF token validation',csrf_verify(),'Session token matches submitted token.'];
