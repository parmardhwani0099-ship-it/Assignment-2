<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/src/config.php';
require_once dirname(__DIR__).'/src/helpers.php';
require_once dirname(__DIR__).'/src/csrf.php';
start_session();
$user=current_user();
if(!$user || $user['role']!=='admin'){http_response_code(403);exit('403 - Access denied.');}
$pageTitle=$pageTitle??'Admin';
$activeNav=$activeNav??'dashboard';
$nav=[
'dashboard'=>['Dashboard','/admin/index.php'],
'codes'=>['Codes','/admin/codes/index.php'],
'rewards'=>['Rewards','/admin/rewards/index.php'],
'customers'=>['Customers','/admin/customers/index.php'],
'redemptions'=>['Redemptions','/admin/redemptions/index.php'],
'monitoring'=>['Monitoring','/admin/monitoring.php']
];
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?= e($pageTitle) ?> · Loyalty Admin</title><link rel="stylesheet" href="<?= e(APP_URL) ?>/assets/css/styles.css?v=pink2026"><link rel="stylesheet" href="<?= e(APP_URL) ?>/assets/css/pink-theme.css?v=pink2026"><link rel="stylesheet" href="<?= e(APP_URL) ?>/assets/css/admin.css?v=pink2026"><link rel="stylesheet" href="<?= e(APP_URL) ?>/assets/css/pink-theme.css?v=pink2026"></head><body class="admin-body">
<div class="admin-shell"><aside class="admin-sidebar"><a class="admin-brand" href="<?= e(page_url('admin/index.php')) ?>"><span class="brand-mark">L</span><span>LOYALTY<span class="brand-sub">FACTORY ADMIN</span></span></a><div class="sidebar-label">WORKSPACE</div><nav><?php foreach($nav as $key=>$item): ?><a class="<?= $activeNav===$key?'active':'' ?>" href="<?= e(page_url(ltrim($item[1],'/'))) ?>"><span class="nav-dot"></span><?= e($item[0]) ?></a><?php endforeach; ?></nav><div class="sidebar-bottom"><span class="online-dot"></span> System operational</div></aside>
<div class="admin-main-wrap"><header class="admin-topbar"><div><span class="topbar-kicker">FACTORY OPERATIONS</span><strong><?= e($pageTitle) ?></strong></div><div class="admin-user"><span class="avatar"><?= e(strtoupper(substr($user['email'],0,1))) ?></span><span><?= e($user['email']) ?></span><form method="post" action="<?= e(page_url('logout.php')) ?>"><?= csrf_field() ?><button class="btn btn-quiet" type="submit">Log out</button></form></div></header><main class="admin-content"><?php require __DIR__.'/flash.php'; ?>
