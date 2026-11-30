<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/src/auth.php';
if($_SERVER['REQUEST_METHOD']!=='POST'||!csrf_verify()){http_response_code(405);exit('Invalid request.');}
logout();redirect('login.php');
