<?php
require_once __DIR__.'/../includes/bootstrap.php'; require_admin();
$error='';$success='';
if($_SERVER['REQUEST_METHOD']==='POST'){verify_csrf();$old=(string)($_POST['old_password']??'');$new=(string)($_POST['new_password']??'');$confirm=(string)($_POST['confirm_password']??'');
 $s=db()->prepare('SELECT password_hash FROM admins WHERE id=?');$s->execute([$_SESSION['admin_id']]);$hash=$s->fetchColumn();
 if(!password_verify($old,(string)$hash))$error='Current password is incorrect.';
 elseif(strlen($new)<12)$error='New password must be at least 12 characters.';
 elseif($new!==$confirm)$error='New passwords do not match.';
 else{$u=db()->prepare('UPDATE admins SET password_hash=? WHERE id=?');$u->execute([password_hash($new,PASSWORD_DEFAULT),$_SESSION['admin_id']]);$success='Password updated successfully.';}
}
$title='Change password';$adminArea=true;require __DIR__.'/../includes/header.php';
?>
<h1 class="h2 mb-4">Change password</h1><div class="card border-0 shadow-sm"><div class="card-body col-lg-7">
<?php if($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?><?php if($success): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>
<form method="post"><?= csrf_field() ?><div class="mb-3"><label class="form-label">Current password</label><input class="form-control" type="password" name="old_password" required></div><div class="mb-3"><label class="form-label">New password (minimum 12 characters)</label><input class="form-control" type="password" name="new_password" minlength="12" required></div><div class="mb-3"><label class="form-label">Confirm new password</label><input class="form-control" type="password" name="confirm_password" minlength="12" required></div><button class="btn btn-success">Update password</button></form>
</div></div>
<?php require __DIR__.'/../includes/footer.php'; ?>
