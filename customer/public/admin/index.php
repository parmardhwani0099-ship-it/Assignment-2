<?php
declare(strict_types=1);
require_once dirname(__DIR__,2).'/src/auth.php';require_role('admin');$pdo=db();$user=current_user();
$codes=(int)$pdo->query('SELECT COUNT(*) FROM reward_codes')->fetchColumn();
$redeemed=(int)$pdo->query("SELECT COUNT(*) FROM reward_codes WHERE status='redeemed'")->fetchColumn();
$rate=$codes?round($redeemed/$codes*100,1):0;
$issued=(int)$pdo->query('SELECT COALESCE(SUM(delta),0) FROM points_ledger WHERE delta>0')->fetchColumn();
$customers=(int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='customer'")->fetchColumn();
$top=$pdo->query("SELECT r.name,COUNT(d.id) total FROM rewards r LEFT JOIN redemptions d ON d.reward_id=r.id GROUP BY r.id ORDER BY total DESC,r.name LIMIT 5")->fetchAll();
$max=max(1,...array_map(fn($x)=>(int)$x['total'],$top));
$pageTitle='Dashboard';$activeNav='dashboard';require dirname(__DIR__,2).'/views/admin_header.php';
?>
<div class="page-heading"><div><span class="eyebrow">OVERVIEW</span><h1>Good to see you, <?= e(explode('@',$user['email'])[0]) ?>.</h1><p>Here is what is happening across your loyalty program.</p></div><a class="btn btn-primary" href="<?= e(page_url('admin/codes/generate.php')) ?>">＋ Generate codes</a></div>
<div class="kpi-grid">
<div class="kpi-card"><div class="kpi-label">Total codes generated</div><div class="kpi-value"><?= number_format($codes) ?></div><div class="kpi-note">All production batches</div></div>
<div class="kpi-card"><div class="kpi-label">Codes redeemed</div><div class="kpi-value"><?= number_format($redeemed) ?></div><div class="kpi-note">Successfully used codes</div></div>
<div class="kpi-card"><div class="kpi-label">Redemption rate</div><div class="kpi-value"><?= e($rate) ?>%</div><div class="kpi-note">Redeemed / generated</div></div>
<div class="kpi-card"><div class="kpi-label">Points issued</div><div class="kpi-value"><?= number_format($issued) ?></div><div class="kpi-note">Positive ledger entries</div></div>
<div class="kpi-card"><div class="kpi-label">Total customers</div><div class="kpi-value"><?= number_format($customers) ?></div><div class="kpi-note">Registered customer accounts</div></div>
<div class="kpi-card"><div class="kpi-label">Unused codes</div><div class="kpi-value"><?= number_format((int)$pdo->query("SELECT COUNT(*) FROM reward_codes WHERE status='unused'")->fetchColumn()) ?></div><div class="kpi-note">Ready for customer redemption</div></div>
</div>
<div class="dashboard-grid"><section class="panel"><div class="panel-head"><h2>Top rewards</h2><span class="panel-sub">By redemption count</span></div><?php if(!$top): ?><div class="empty-state">No rewards yet.</div><?php else: foreach($top as $r): ?><div class="bar-row"><span><?= e($r['name']) ?></span><div class="bar-track"><div class="bar-fill" style="width:<?= (int)round(((int)$r['total']/$max)*100) ?>%"></div></div><strong><?= (int)$r['total'] ?></strong></div><?php endforeach; endif; ?></section><section class="panel"><div class="panel-head"><h2>Quick actions</h2></div><p><a href="<?= e(page_url('admin/codes/index.php')) ?>">Review generated codes →</a></p><p><a href="<?= e(page_url('admin/rewards/index.php')) ?>">Manage rewards →</a></p><p><a href="<?= e(page_url('admin/redemptions/index.php')) ?>">Fulfil redemptions →</a></p><p><a href="<?= e(page_url('admin/monitoring.php')) ?>">Review suspicious activity →</a></p></section></div>
<?php require dirname(__DIR__,2).'/views/admin_footer.php'; ?>
