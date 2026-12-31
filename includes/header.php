<?php require_once __DIR__.'/functions.php'; $navUser=current_user(); ?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title><?= e($pageTitle ?? 'StreamWave') ?></title><link rel="stylesheet" href="assets/css/style.css"></head><body>
<header class="navbar"><a class="brand" href="index.php"><span class="brand-mark">S</span> STREAMWAVE</a>
<nav><a href="index.php">Home</a><a href="plans.php">Plans</a><?php if($navUser): ?><a href="dashboard.php">Dashboard</a><?php else: ?><a href="login.php">My Account</a><?php endif; ?></nav>
<?php if($navUser): ?><a class="btn btn-small" href="logout.php">Sign Out</a><?php else: ?><a class="btn btn-small" href="register.php">Join Now</a><?php endif; ?></header><main><?php show_flash(); ?>
