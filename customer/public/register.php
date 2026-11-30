<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/src/auth.php';
$errors=[];
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!csrf_verify())$errors[]='Session expired. Refresh and retry.';
 else {try{if(register_customer((string)($_POST['email']??''),(string)($_POST['password']??''))){flash('success','Account created. Please sign in.');redirect('login.php');}else $errors[]='Enter a valid email and a password of at least 8 characters.';}catch(Throwable $e){$errors[]='That email may already be registered.';}}
}
$pageTitle='Register';require dirname(__DIR__).'/views/header.php';
?><main class="container section"><section class="card auth-card"><h1>Create account</h1><?php foreach($errors as $x): ?><p class="message error"><?= e($x) ?></p><?php endforeach; ?><form method="post" data-disable-on-submit="1"><?= csrf_field() ?><div class="form-group"><label>Email</label><input type="email" name="email" required></div><div class="form-group"><label>Password</label><input type="password" name="password" minlength="8" required></div><button class="btn btn-primary">Register</button></form></section></main><?php require dirname(__DIR__).'/views/footer.php'; ?>
