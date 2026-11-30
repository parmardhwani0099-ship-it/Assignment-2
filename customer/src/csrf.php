<?php
declare(strict_types=1);
require_once __DIR__ . '/helpers.php';
function csrf_token(): string {
    start_session();
    if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token']=bin2hex(random_bytes(32));
    return $_SESSION['csrf_token'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf_token" value="'.e(csrf_token()).'">'; }
function csrf_verify(): bool {
    start_session(); $a=$_POST['csrf_token'] ?? ''; $b=$_SESSION['csrf_token'] ?? '';
    return is_string($a) && is_string($b) && $a!=='' && $b!=='' && hash_equals($b,$a);
}
