<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/src/auth.php';
require_once dirname(__DIR__).'/src/points.php';
require_once dirname(__DIR__).'/src/rewards.php';
require_role('customer');
$user = current_user();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        flash('error', 'Your session expired. Please try again.');
    } else {
        $rewardId = filter_input(INPUT_POST, 'reward_id', FILTER_VALIDATE_INT);
        $result = requestRewardRedemption($user['id'], (int)$rewardId);
        flash($result['ok'] ? 'success' : 'error', $result['ok'] ? $result['message'].' Your remaining balance is '.$result['balance'].' points.' : $result['error']);
    }
    redirect('rewards.php');
}
$pdo = db();
$rewards = $pdo->query('SELECT id,name,description,points_cost,stock FROM rewards WHERE active=1 ORDER BY points_cost ASC,name ASC')->fetchAll();
$balance = getBalance($user['id']);
$pageTitle = 'Available rewards';
require dirname(__DIR__).'/views/header.php';
?>
<main class="container section">
  <div class="page-intro"><span class="eyebrow">REWARD STORE</span><h1>Choose your reward</h1><p>Use the points you have earned by redeeming product codes.</p></div>
  <section class="balance-card"><div><span class="balance-label">YOUR AVAILABLE POINTS</span><div class="balance-number"><?= number_format($balance) ?></div></div><span class="balance-icon" aria-hidden="true">★</span></section>
  <div class="reward-grid">
    <?php foreach ($rewards as $reward): ?>
      <article class="reward-card">
        <div class="reward-symbol" aria-hidden="true">✦</div>
        <h2><?= e($reward['name']) ?></h2>
        <p><?= e($reward['description'] ?: 'Redeem your points for this reward.') ?></p>
        <div class="reward-meta"><strong><?= number_format((int)$reward['points_cost']) ?> points</strong><span><?= (int)$reward['stock'] ?> in stock</span></div>
        <form method="post" data-disable-on-submit="1" data-confirm="Request <?= e($reward['name']) ?> for <?= (int)$reward['points_cost'] ?> points?">
          <?= csrf_field() ?><input type="hidden" name="reward_id" value="<?= (int)$reward['id'] ?>">
          <button class="btn btn-primary" type="submit" <?= ((int)$reward['stock'] < 1 || $balance < (int)$reward['points_cost']) ? 'disabled' : '' ?>>
            <?= (int)$reward['stock'] < 1 ? 'Out of stock' : ($balance < (int)$reward['points_cost'] ? 'Not enough points' : 'Redeem reward') ?>
          </button>
        </form>
      </article>
    <?php endforeach; ?>
    <?php if (!$rewards): ?><div class="card empty-rewards">No rewards are available right now. Please check back later.</div><?php endif; ?>
  </div>
  <p class="store-footnote">Your request will appear as pending until the factory administrator fulfils it.</p>
</main>
<?php require dirname(__DIR__).'/views/footer.php'; ?>
