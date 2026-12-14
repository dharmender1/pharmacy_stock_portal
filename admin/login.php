<?php
require_once __DIR__ . '/../includes/bootstrap.php';
if (!empty($_SESSION['admin_id'])) redirect(url('admin/dashboard.php'));
$error='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
 verify_csrf(); $username=trim((string)($_POST['username']??'')); $password=(string)($_POST['password']??'');
 $stmt=db()->prepare('SELECT id,password_hash FROM admins WHERE username=?'); $stmt->execute([$username]); $admin=$stmt->fetch();
 if($admin && password_verify($password,$admin['password_hash'])) { session_regenerate_id(true); $_SESSION['admin_id']=$admin['id']; redirect(url('admin/dashboard.php')); }
 $error='Invalid username or password.';
}
$title='Admin login'; require __DIR__.'/../includes/header.php';
?>
<div class="row justify-content-center"><div class="col-md-5 col-lg-4"><div class="card shadow-sm border-0"><div class="card-body p-4">
<h1 class="h3 mb-3">Admin login</h1><?php if($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
<form method="post"><?= csrf_field() ?><div class="mb-3"><label class="form-label">Username</label><input class="form-control" name="username" required autocomplete="username"></div>
<div class="mb-3"><label class="form-label">Password</label><input class="form-control" type="password" name="password" required autocomplete="current-password"></div>
<button class="btn btn-success w-100">Sign in</button></form></div></div></div></div>
<?php require __DIR__.'/../includes/footer.php'; ?>
