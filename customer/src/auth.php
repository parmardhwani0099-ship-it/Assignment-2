<?php
declare(strict_types=1);
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/csrf.php';
function login(string $email,string $password): bool {
    start_session();
    $s=db()->prepare('SELECT id,email,password_hash,role FROM users WHERE email=? LIMIT 1'); $s->execute([strtolower(trim($email))]); $u=$s->fetch();
    if(!$u || !password_verify($password,$u['password_hash'])) return false;
    session_regenerate_id(true); $_SESSION['user_id']=(int)$u['id']; $_SESSION['email']=$u['email']; $_SESSION['role']=$u['role']; $_SESSION['csrf_token']=bin2hex(random_bytes(32)); return true;
}
function register_customer(string $email,string $password): bool {
    if(!filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($password)<8) return false;
    $s=db()->prepare("INSERT INTO users(email,password_hash,role) VALUES(?,?,'customer')");
    return $s->execute([strtolower(trim($email)),password_hash($password,PASSWORD_DEFAULT)]);
}
function logout(): void { start_session(); $_SESSION=[]; if(ini_get('session.use_cookies')) { $p=session_get_cookie_params(); setcookie(session_name(),'',['expires'=>time()-3600,'path'=>$p['path'],'secure'=>$p['secure'],'httponly'=>$p['httponly'],'samesite'=>$p['samesite']??'Lax']); } session_destroy(); }
function require_login(): void { if(!current_user()){flash('error','Please log in to continue.');redirect('login.php');} }
function role_allowed(string $role): bool { $u=current_user(); return $u !== null && $u['role'] === $role; }
function require_role(string $role): void {
    $u=current_user();
    if(!$u){flash('error','Please log in to continue.');redirect('login.php');}
    if(!role_allowed($role)){http_response_code(403);$pageTitle='Access denied';require dirname(__DIR__).'/views/header.php';echo '<section class="container section"><div class="card"><h1>403 — Access denied</h1><p>You do not have permission to view this page.</p></div></section>';require dirname(__DIR__).'/views/footer.php';exit;}
}
