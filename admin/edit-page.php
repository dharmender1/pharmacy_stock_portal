<?php
require_once __DIR__.'/../includes/bootstrap.php'; require_admin();
$id=(int)($_GET['id']??0);$s=db()->prepare('SELECT * FROM pharmacy_pages WHERE id=?');$s->execute([$id]);$page=$s->fetch();if(!$page){http_response_code(404);exit('Page not found');}
$detailStmt=db()->prepare('SELECT * FROM pharmacy_details WHERE pharmacy_page_id=?');
$detailStmt->execute([$id]);
$details=$detailStmt->fetch() ?: [];
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){verify_csrf();$name=trim((string)($_POST['pharmacy_name']??''));$slug=slugify((string)($_POST['slug']??''));$address=trim((string)($_POST['address']??''));$phone=trim((string)($_POST['phone']??''));$active=isset($_POST['is_active'])?1:0;
 if($name===''||$slug==='')$error='Name and valid slug are required.';else{try{$u=db()->prepare('UPDATE pharmacy_pages SET pharmacy_name=?,slug=?,address=?,phone=?,is_active=? WHERE id=?');$u->execute([$name,$slug,$address,$phone,$active,$id]);
  $detailValues=[
   trim((string)($_POST['licence_holder']??'')),
   trim((string)($_POST['drug_license_20']??'')),
   trim((string)($_POST['drug_license_21']??'')),
   trim((string)($_POST['gstin']??'')),
   trim((string)($_POST['pharmacist_name']??'')),
   trim((string)($_POST['pharmacist_registration_no']??'')),
   trim((string)($_POST['email']??'')),
   trim((string)($_POST['opening_hours']??'')),
   trim((string)($_POST['closing_hours']??'')),
   trim((string)($_POST['weekly_off']??'')),
   trim((string)($_POST['additional_info']??''))
  ];
  $d=db()->prepare('INSERT INTO pharmacy_details (pharmacy_page_id,licence_holder,drug_license_20,drug_license_21,gstin,pharmacist_name,pharmacist_registration_no,email,opening_hours,closing_hours,weekly_off,additional_info) VALUES (?,?,?,?,?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE licence_holder=VALUES(licence_holder),drug_license_20=VALUES(drug_license_20),drug_license_21=VALUES(drug_license_21),gstin=VALUES(gstin),pharmacist_name=VALUES(pharmacist_name),pharmacist_registration_no=VALUES(pharmacist_registration_no),email=VALUES(email),opening_hours=VALUES(opening_hours),closing_hours=VALUES(closing_hours),weekly_off=VALUES(weekly_off),additional_info=VALUES(additional_info)');
  $d->execute(array_merge([$id],$detailValues));
  flash('success','Pharmacy details updated successfully.');redirect(url('admin/pages.php'));}catch(PDOException $e){$error='Could not update. Check whether the slug is already used.';}}
}
$title='Edit pharmacy page';$adminArea=true;require __DIR__.'/../includes/header.php';
?>
<h1 class="h2 mb-4">Edit pharmacy page</h1><div class="card border-0 shadow-sm"><div class="card-body col-lg-8">
<?php if($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
<form method="post"><?= csrf_field() ?>
<div class="row g-3">
 <div class="col-md-6"><label class="form-label">Pharmacy name *</label><input class="form-control" name="pharmacy_name" value="<?= e($page['pharmacy_name']) ?>" required></div>
 <div class="col-md-6"><label class="form-label">Slug *</label><input class="form-control" name="slug" value="<?= e($page['slug']) ?>" required></div>
 <div class="col-12"><label class="form-label">Address</label><textarea class="form-control" name="address" rows="2"><?= e($page['address']) ?></textarea></div>
 <div class="col-md-6"><label class="form-label">Phone</label><input class="form-control" name="phone" value="<?= e($page['phone']) ?>"></div>
 <div class="col-12"><hr><h2 class="h5 mb-1">Pharmacy Details</h2><p class="text-secondary small mb-0">Optional information shown in the public Pharmacy Details section. Leave fields blank if not applicable.</p></div>
 <div class="col-md-6"><label class="form-label">Licence holder name</label><input class="form-control" name="licence_holder" value="<?= e($details['licence_holder']??'') ?>"></div>
 <div class="col-md-6"><label class="form-label">Drug Licence – Form 20</label><input class="form-control" name="drug_license_20" value="<?= e($details['drug_license_20']??'') ?>"></div>
 <div class="col-md-6"><label class="form-label">Drug Licence – Form 21</label><input class="form-control" name="drug_license_21" value="<?= e($details['drug_license_21']??'') ?>"></div>
 <div class="col-md-6"><label class="form-label">GSTIN</label><input class="form-control" name="gstin" value="<?= e($details['gstin']??'') ?>"></div>
 <div class="col-md-6"><label class="form-label">Appointed pharmacist</label><input class="form-control" name="pharmacist_name" value="<?= e($details['pharmacist_name']??'') ?>"></div>
 <div class="col-md-6"><label class="form-label">Pharmacist registration number</label><input class="form-control" name="pharmacist_registration_no" value="<?= e($details['pharmacist_registration_no']??'') ?>"></div>
 <div class="col-md-6"><label class="form-label">Email address</label><input class="form-control" type="email" name="email" value="<?= e($details['email']??'') ?>"></div>
 <div class="col-md-6"><label class="form-label">Weekly off</label><input class="form-control" name="weekly_off" placeholder="e.g. Sunday" value="<?= e($details['weekly_off']??'') ?>"></div>
 <div class="col-md-6"><label class="form-label">Opening time</label><input class="form-control" name="opening_hours" placeholder="e.g. 9:00 AM" value="<?= e($details['opening_hours']??'') ?>"></div>
 <div class="col-md-6"><label class="form-label">Closing time</label><input class="form-control" name="closing_hours" placeholder="e.g. 9:00 PM" value="<?= e($details['closing_hours']??'') ?>"></div>
 <div class="col-12"><label class="form-label">Additional information</label><textarea class="form-control" name="additional_info" rows="3"><?= e($details['additional_info']??'') ?></textarea></div>
</div>
<div class="form-check my-3"><input class="form-check-input" type="checkbox" name="is_active" id="active" <?= $page['is_active']?'checked':'' ?>><label class="form-check-label" for="active">Page is publicly visible</label></div>
<button class="btn btn-success">Save pharmacy details</button> <a class="btn btn-outline-secondary" href="<?= e(url('admin/pages.php')) ?>">Cancel</a></form>
</div></div>
<?php require __DIR__.'/../includes/footer.php'; ?>