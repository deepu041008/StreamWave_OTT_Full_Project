<?php
require_once 'includes/functions.php';$user=require_login();if($_SERVER['REQUEST_METHOD']!=='POST'){redirect('dashboard.php');}verify_csrf();
$q=$pdo->prepare("UPDATE subscriptions SET status='Cancelled' WHERE user_id=? AND status='Active'");$q->execute([$user['user_id']]);
flash($q->rowCount()?'Your subscription has been cancelled.':'You do not have an active subscription.');redirect('dashboard.php');
