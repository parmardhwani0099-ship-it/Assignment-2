<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/src/auth.php';
require_once dirname(__DIR__).'/src/redeem.php';
require_once dirname(__DIR__).'/src/points.php';
require_role('customer');
$user = current_user();
$acceptHeader = (string)($_SERVER['HTTP_ACCEPT'] ?? '');
$isAjax = str_contains(strtolower($acceptHeader), 'application/json') || (($_GET['ajax'] ?? '') === '1');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        if ($isAjax) {
            http_response_code(403);
            header('Content-Type: application/json; charset=utf-8');
            header('Cache-Control: no-store');
            echo json_encode(['ok'=>false,'error'=>'Your session expired. Refresh the page and try again.']);
            exit;
        }
        flash('error', 'Your session expired. Please refresh and try again.');
        redirect('redeem.php');
    }
    $rawCode = $_POST['code'] ?? '';
    $result = redeemCode($user['id'], is_string($rawCode) ? $rawCode : '');
    if ($isAjax) {
        if (!$result['ok']) http_response_code(($result['error'] ?? '') === 'Too many attempts. Try again later.' ? 429 : 400);
        else $result['balance'] = getBalance($user['id']);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($result, JSON_THROW_ON_ERROR);
        exit;
    }
    flash($result['ok'] ? 'success' : 'error', $result['ok'] ? 'Congratulations! You earned '.$result['points'].' points.' : $result['error']);
    redirect('redeem.php');
}

$balance = getBalance($user['id']);
$history = getPointsHistory($user['id'], 20);
$pageTitle = 'Redeem reward code';
require dirname(__DIR__).'/views/header.php';
?>
<main class="container section">
  <div class="page-intro"><span class="eyebrow">CUSTOMER REWARDS</span><h1>Redeem your product code</h1><p>Enter the unique code printed inside your sealed product box to add points to your account.</p></div>
  <section class="balance-card"><div><span class="balance-label">YOUR POINTS BALANCE</span><div class="balance-number" id="pointsBalance"><?= number_format($balance) ?></div></div><span class="balance-icon" aria-hidden="true">★</span></section>
  <section class="card redemption-card">
    <h2>Enter your reward code</h2><p class="muted">Each reward code can only be used once.</p>
    <div id="redemptionMessage" class="message" role="status" aria-live="polite" hidden></div>
    <form method="post" action="<?= e(page_url('redeem.php?ajax=1')) ?>" id="redeemForm">
      <?= csrf_field() ?>
      <div class="form-group"><label for="code">12-character reward code</label><input type="text" id="code" name="code" maxlength="14" minlength="12" placeholder="XXXX-XXXX-XXXX" autocomplete="off" autocapitalize="characters" spellcheck="false" required><small class="hint">Enter the 12 characters printed inside your box.</small></div>
      <button type="submit" class="btn btn-primary" id="redeemButton">Redeem code</button>
    </form>
  </section>
  <section class="card history-card"><h2>Points history</h2>
    <?php if (!$history): ?><p class="muted">You have no points transactions yet.</p><?php else: ?>
      <div class="table-responsive"><table class="history-table"><thead><tr><th>Date</th><th>Activity</th><th>Points</th></tr></thead><tbody id="historyBody">
      <?php foreach ($history as $entry): ?><tr><td><?= e($entry['created_at']) ?></td><td><?= e(str_replace('_',' ',(string)$entry['reason'])) ?></td><td class="<?= (int)$entry['delta'] >= 0 ? 'points-positive' : 'points-negative' ?>"><?= (int)$entry['delta'] > 0 ? '+' : '' ?><?= (int)$entry['delta'] ?></td></tr><?php endforeach; ?>
      </tbody></table></div><?php endif; ?>
  </section>
</main>
<?php require dirname(__DIR__).'/views/footer.php'; ?>
