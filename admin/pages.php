<?php
require_once __DIR__.'/../includes/bootstrap.php'; require_admin();
$pages=db()->query("SELECT p.*, (SELECT COUNT(*) FROM medicines m WHERE m.pharmacy_page_id=p.id) medicine_count FROM pharmacy_pages p ORDER BY p.created_at DESC")->fetchAll();
$title='Pharmacy pages'; $adminArea=true; require __DIR__.'/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4"><h1 class="h2">Pharmacy pages</h1></div>
<div class="card border-0 shadow-sm"><div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Pharmacy</th><th>Slug / Public URL</th><th>Medicines</th><th>Last upload</th><th>Actions</th></tr></thead><tbody>
<?php foreach($pages as $p): ?><tr><td><strong><?= e($p['pharmacy_name']) ?></strong><div class="small text-secondary"><?= e($p['phone']??'') ?></div></td><td><a target="_blank" href="<?= e(url('pharmacy.php?slug='.rawurlencode($p['slug']))) ?>"><?= e($p['slug']) ?></a></td><td><?= number_format((int)$p['medicine_count']) ?></td><td><?= e($p['last_uploaded_at']?date('d M Y H:i',strtotime($p['last_uploaded_at'])):'—') ?></td><td class="text-nowrap"><a class="btn btn-sm btn-outline-primary" href="<?= e(url('admin/edit-page.php?id='.$p['id'])) ?>">Edit</a> <a class="btn btn-sm btn-success" href="<?= e(url('admin/upload.php?id='.$p['id'])) ?>">Upload Excel</a> <a class="btn btn-sm btn-outline-secondary" href="<?= e(url('admin/history.php?id='.$p['id'])) ?>">History</a></td></tr><?php endforeach; ?>
<?php if(!$pages): ?><tr><td colspan="5" class="text-center text-secondary py-4">No pages created yet.</td></tr><?php endif; ?>
</tbody></table></div></div>
<?php require __DIR__.'/../includes/footer.php'; ?>
