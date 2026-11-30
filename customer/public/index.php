<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/src/auth.php';
$user = current_user();
$pageTitle = 'Customer Loyalty Rewards';
require dirname(__DIR__).'/views/header.php';
?>
<main class="container section">
  <section class="hero-card">
    <div class="hero-copy"><span class="eyebrow">CUSTOMER LOYALTY PROGRAM</span><h1>Every purchase brings you closer to something rewarding.</h1><p>Unlock the unique code inside your product box, earn points, and exchange them for rewards you love.</p>
      <div class="hero-actions">
        <?php if (!$user): ?><a class="btn btn-primary" href="register.php">Create customer account</a><a class="btn btn-outline" href="login.php">Sign in</a>
        <?php elseif ($user['role']==='admin'): ?><a class="btn btn-primary" href="admin/index.php">Open admin dashboard</a><a class="btn btn-outline" href="admin/rewards/index.php">Manage rewards</a>
        <?php else: ?><a class="btn btn-primary" href="redeem.php">Redeem a code</a><a class="btn btn-outline" href="rewards.php">Explore rewards</a><?php endif; ?>
      </div>
    </div><div class="hero-art" aria-hidden="true"><div class="hero-star">★</div><div class="hero-points">POINTS<br><strong>+</strong></div><div class="hero-orbit"></div></div>
  </section>
  <section class="feature-grid"><article class="feature-card"><span>01</span><h2>Unlock</h2><p>Find the unique reward code inside your product box.</p></article><article class="feature-card"><span>02</span><h2>Earn</h2><p>Redeem your code securely and add points to your account.</p></article><article class="feature-card"><span>03</span><h2>Enjoy</h2><p>Choose an available reward and track its fulfilment.</p></article></section>
</main>
<?php require dirname(__DIR__).'/views/footer.php'; ?>
