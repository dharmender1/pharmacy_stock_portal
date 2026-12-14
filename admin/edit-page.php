<?php
require_once __DIR__.'/../includes/bootstrap.php'; require_admin();
$id=(int)($_GET['id']??0);$s=db()->prepare('SELECT * FROM pharmacy_pages WHERE id=?');$s->execute([$id]);$page=$s->fetch();if(!$page){http_response_code(404);exit('Page not found');}
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){verify_csrf();$name=trim((string)($_POST['pharmacy_name']??''));$slug=slugify((string)($_POST['slug']??''));$address=trim((string)($_POST['address']??''));$phone=trim((string)($_POST['phone']??''));$active=isset($_POST['is_active'])?1:0;
 if($name===''||$slug==='')$error='Name and valid slug are required.';else{try{$u=db()->prepare('UPDATE pharmacy_pages SET pharmacy_name=?,slug=?,address=?,phone=?,is_active=? WHERE id=?');$u->execute([$name,$slug,$address,$phone,$active,$id]);flash('success','Pharmacy page updated.');redirect(url('admin/pages.php'));}catch(PDOException $e){$error='Could not update. Check whether the slug is already used.';}}
}
$title='Edit pharmacy page';$adminArea=true;require __DIR__.'/../includes/header.php';
?>
<h1 class="h2 mb-4">Edit pharmacy page</h1><div class="card border-0 shadow-sm"><div class="card-body col-lg-8">
<?php if($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
<form method="post"><?= csrf_field() ?><div class="mb-3"><label class="form-label">Pharmacy name *</label><input class="form-control" name="pharmacy_name" value="<?= e($page['pharmacy_name']) ?>" required></div>
<div class="mb-3"><label class="form-label">Slug *</label><input class="form-control" name="slug" value="<?= e($page['slug']) ?>" required></div>
<div class="mb-3"><label class="form-label">Address</label><textarea class="form-control" name="address" rows="2"><?= e($page['address']) ?></textarea></div>
<div class="mb-3"><label class="form-label">Phone</label><input class="form-control" name="phone" value="<?= e($page['phone']) ?>"></div>
<div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="is_active" id="active" <?= $page['is_active']?'checked':'' ?>><label class="form-check-label" for="active">Page is publicly visible</label></div>
<button class="btn btn-success">Save changes</button> <a class="btn btn-outline-secondary" href="<?= e(url('admin/pages.php')) ?>">Cancel</a></form>
</div></div>
<?php require __DIR__.'/../includes/footer.php'; ?>
