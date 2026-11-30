<?php
declare(strict_types=1);
function start_session(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off','httponly'=>true,'samesite'=>'Lax']);
    ini_set('session.use_strict_mode','1');
    session_start();
}
function e(mixed $value): string { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function redirect(string $path): never {
    $url = str_starts_with($path, 'http')
        ? $path
        : APP_URL . '/' . ltrim($path, '/');

    header('Location: ' . $url);
    exit;
}
function flash(string $type, string $message): void { start_session(); $_SESSION['flash']=['type'=>$type,'message'=>$message]; }
function current_user(): ?array {
    start_session();
    if (!isset($_SESSION['user_id'], $_SESSION['role'])) return null;
    return ['id'=>(int)$_SESSION['user_id'],'role'=>(string)$_SESSION['role'],'email'=>(string)($_SESSION['email'] ?? '')];
}
function old(string $key, string $default=''): string { start_session(); return (string)($_SESSION['old'][$key] ?? $default); }
function save_old(array $data): void { start_session(); unset($data['password']); $_SESSION['old']=$data; }
function clear_old(): void { start_session(); unset($_SESSION['old']); }
function client_ip(): string { return substr((string)($_SERVER['REMOTE_ADDR'] ?? 'UNKNOWN'),0,45); }
function audit_log(PDO $pdo, ?int $userId, string $action, array $meta=[]): void {
    // Every administrative mutation is recorded in audit_log for traceability.
    $s=$pdo->prepare('INSERT INTO audit_log(user_id,action,meta,ip,user_agent) VALUES(?,?,?,?,?)');
    $s->execute([$userId,$action,json_encode($meta,JSON_THROW_ON_ERROR),client_ip(),substr((string)($_SERVER['HTTP_USER_AGENT'] ?? 'CLI'),0,255)]);
}
function page_url(string $path): string { return APP_URL . '/' . ltrim($path,'/'); }
function paginate(int $total, int $perPage=20): array {
    $page=max(1,(int)($_GET['page'] ?? 1)); $pages=max(1,(int)ceil($total/$perPage)); $page=min($page,$pages);
    return ['page'=>$page,'pages'=>$pages,'offset'=>($page-1)*$perPage,'total'=>$total,'per_page'=>$perPage];
}
function pagination_links(array $p): void {
    if ($p['pages'] <= 1) return;
    echo '<nav class="pagination" aria-label="Pagination">';
    for($i=1;$i<=$p['pages'];$i++){
        $query=$_GET; $query['page']=$i; $url='?'.http_build_query($query);
        echo '<a class="'.($i===$p['page']?'current':'').'" href="'.e($url).'">'.(int)$i.'</a>';
    }
    echo '</nav>';
}
function admin_action_user(): int { $u=current_user(); return (int)($u['id'] ?? 0); }
