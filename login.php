<?php
require_once 'includes/functions.php'; $pageTitle='Sign In | StreamWave'; $error='';
if(current_user()) redirect('dashboard.php');
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf(); $email=strtolower(trim($_POST['email']??'')); $pass=$_POST['password']??'';
 $q=$pdo->prepare('SELECT user_id,password_hash FROM users WHERE email=?'); $q->execute([$email]); $u=$q->fetch();
 if($u && password_verify($pass,$u['password_hash'])){session_regenerate_id(true);$_SESSION['user_id']=(int)$u['user_id'];redirect('dashboard.php');}
 $error='Incorrect email or password.';
}
include 'includes/header.php'; ?>
<section class="auth-layout"><section class="auth-card"><span class="eyebrow">WELCOME BACK</span><h1>Sign in to <span>StreamWave.</span></h1><p class="muted">Continue to your subscription dashboard.</p>
<?php if($error): ?><div class="notice"><?= e($error) ?></div><?php endif; ?>
<form method="post" class="demo-form"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><label>Email address<input type="email" name="email" required></label><label>Password<input type="password" name="password" required></label><button class="btn full-width">Sign In</button></form><p class="auth-switch">New to StreamWave? <a href="register.php">Create an account</a></p></section>
<aside class="auth-aside"><div class="aside-glow"></div><span class="eyebrow">ONE ACCOUNT. ENDLESS STORIES.</span><h2>Your next favourite<br>show is waiting.</h2><p>Manage your plan, track payments and keep your entertainment in one place.</p></aside></section>
<?php include 'includes/footer.php'; ?>
