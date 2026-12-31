<?php
require_once 'includes/functions.php'; $pageTitle='Create Account | StreamWave';
if (current_user()) redirect('dashboard.php');
$error='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
 verify_csrf(); $name=trim($_POST['name']??''); $email=strtolower(trim($_POST['email']??'')); $pass=$_POST['password']??''; $plan=$_POST['plan']??'Standard';
 if ($name==='' || !filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($pass)<8) $error='Enter a valid name/email and a password with at least 8 characters.';
 else {
  $q=$pdo->prepare('SELECT user_id FROM users WHERE email=?'); $q->execute([$email]);
  if ($q->fetch()) $error='This email is already registered. Please sign in.';
  else {
   $q=$pdo->prepare('INSERT INTO users(full_name,email,password_hash) VALUES(?,?,?)');
   $q->execute([$name,$email,password_hash($pass,PASSWORD_DEFAULT)]); $uid=(int)$pdo->lastInsertId();
   session_regenerate_id(true); $_SESSION['user_id']=$uid;
   $q=$pdo->prepare('SELECT plan_id FROM subscription_plans WHERE plan_name=? AND is_active=1'); $q->execute([$plan]); $pid=$q->fetchColumn();
   $_SESSION['chosen_plan']=$pid ?: 2; redirect('subscribe.php');
  }
 }
}
include 'includes/header.php';
?>
<section class="auth-layout"><section class="auth-card"><span class="eyebrow">GET STARTED</span><h1>Create your <span>account.</span></h1><p class="muted">Join StreamWave and choose your entertainment plan.</p>
<?php if($error): ?><div class="notice"><?= e($error) ?></div><?php endif; ?>
<form method="post" class="demo-form"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
<label>Full name<input type="text" name="name" maxlength="100" required value="<?= e($_POST['name']??'') ?>"></label>
<label>Email address<input type="email" name="email" required value="<?= e($_POST['email']??'') ?>"></label>
<label>Password<input type="password" name="password" minlength="8" required placeholder="At least 8 characters"></label>
<label>Choose a plan<select name="plan"><?php foreach($pdo->query('SELECT plan_name FROM subscription_plans WHERE is_active=1') as $p): ?><option <?= (($p['plan_name']==($_GET['plan']??'Standard'))?'selected':'') ?>><?= e($p['plan_name']) ?></option><?php endforeach; ?></select></label>
<button class="btn full-width">Create Account</button></form><p class="auth-switch">Already registered? <a href="login.php">Sign in</a></p></section>
<aside class="auth-aside"><div class="aside-glow"></div><span class="eyebrow">MADE FOR YOUR MOMENTS</span><h2>Entertainment<br>without limits.</h2><p>Manage your plan, track payments and keep your entertainment in one place.</p></aside></section>
<?php include 'includes/footer.php'; ?>
