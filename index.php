<?php
$pageTitle = "StreamWave | Home";
$plans = [
  ["name"=>"Mobile", "price"=>99, "duration"=>"month", "features"=>["Watch on 1 mobile device","HD quality","Cancel anytime"], "tag"=>""],
  ["name"=>"Standard", "price"=>199, "duration"=>"month", "features"=>["Watch on 2 devices","Full HD quality","Unlimited movies and shows"], "tag"=>"POPULAR"],
  ["name"=>"Premium", "price"=>399, "duration"=>"month", "features"=>["Watch on 4 devices","4K + HDR quality","Download on multiple devices"], "tag"=>"BEST VALUE"]
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($pageTitle) ?></title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<header class="navbar">
  <a class="brand" href="index.php"><span class="brand-mark">S</span> STREAMWAVE</a>
  <nav><a class="active" href="index.php">Home</a><a href="plans.php">Plans</a><a href="login.php">My Account</a></nav>
  <a class="btn btn-small" href="register.php">Join Now</a>
</header>
<main>
  <section class="hero">
    <div class="hero-content">
      <span class="eyebrow">YOUR ENTERTAINMENT. YOUR WAY.</span>
      <h1>Stories worth<br><span>staying in for.</span></h1>
      <p>Discover movies, series and originals in one place. Choose a plan that fits your screen time.</p>
      <div class="hero-actions"><a class="btn" href="plans.php">Explore Plans <span>→</span></a><a class="text-link" href="register.php">Create your account</a></div>
      <div class="hero-note"><span class="live-dot"></span> Flexible plans · Easy cancellation · Premium entertainment</div>
    </div>
    <div class="hero-art" aria-label="Featured entertainment artwork">
      <div class="poster poster-back"><span>THE<br>UNKNOWN</span></div>
      <div class="poster poster-front"><div class="poster-label">STREAMWAVE ORIGINAL</div><div class="poster-title">BEYOND<br>THE LIGHT</div><div class="poster-bottom">A STORY WITHOUT LIMITS</div></div>
      <div class="art-orbit"></div>
    </div>
  </section>

  <section class="section">
    <div class="section-heading"><div><span class="eyebrow">SIMPLE SUBSCRIPTIONS</span><h2>Pick your perfect plan</h2></div><a class="text-link" href="plans.php">View all plans →</a></div>
    <div class="plan-grid">
      <?php foreach ($plans as $plan): ?>
      <article class="plan-card <?= $plan['tag'] ? 'featured' : '' ?>">
        <?php if ($plan['tag']): ?><span class="plan-tag"><?= htmlspecialchars($plan['tag']) ?></span><?php endif; ?>
        <h3><?= htmlspecialchars($plan['name']) ?></h3><p class="muted">Billed monthly</p>
        <div class="price">₹<?= number_format($plan['price']) ?><small>/month</small></div>
        <ul><?php foreach ($plan['features'] as $feature): ?><li><?= htmlspecialchars($feature) ?></li><?php endforeach; ?></ul>
        <a class="btn btn-outline" href="register.php?plan=<?= urlencode($plan['name']) ?>">Choose <?= htmlspecialchars($plan['name']) ?></a>
      </article>
      <?php endforeach; ?>
    </div>
  </section>

  <section class="feature-strip">
    <div><span class="feature-icon">▣</span><h3>Watch anywhere</h3><p>Enjoy your favourite entertainment on supported devices.</p></div>
    <div><span class="feature-icon">◷</span><h3>Stay in control</h3><p>Review your subscription, renewal date and payment history.</p></div>
    <div><span class="feature-icon">♡</span><h3>Flexible plans</h3><p>Upgrade, downgrade or cancel your plan when needed.</p></div>
  </section>
</main>
<footer><a class="brand" href="index.php"><span class="brand-mark">S</span> STREAMWAVE</a><span>© <?= date("Y") ?> StreamWave. Academic project demo.</span><a href="plans.php">Subscription Plans</a></footer>
<script src="assets/js/app.js"></script>
</body></html>