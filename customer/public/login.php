<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/src/auth.php';
$errors=[];
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!csrf_verify())$errors[]='Session expired. Refresh and retry.';
 elseif(login((string)($_POST['email']??''),(string)($_POST['password']??''))){$u=current_user();redirect('index.php');}
 else $errors[]='Invalid email or password.';
}
$pageTitle='Login';require dirname(__DIR__).'/views/header.php';
?><main class="container section"><section class="card auth-card"><h1>Sign in</h1><?php foreach($errors as $x): ?><p class="message error"><?= e($x) ?></p><?php endforeach; ?><form method="post" data-disable-on-submit="1"><?= csrf_field() ?><div class="form-group"><label>Email</label><input type="email" name="email" required></div><div class="form-group"><label>Password</label><input type="password" name="password" required></div><button class="btn btn-primary">Login</button></form><p><a href="register.php">Create customer account</a></p></section></main><?php require dirname(__DIR__).'/views/footer.php'; ?>
