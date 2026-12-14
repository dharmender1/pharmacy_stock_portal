<?php
require_once __DIR__.'/../includes/bootstrap.php'; require_admin();
$id=(int)($_GET['id']??0);$p=db()->prepare('SELECT * FROM pharmacy_pages WHERE id=?');$p->execute([$id]);$page=$p->fetch();if(!$page){http_response_code(404);exit('Page not found');}
$s=db()->prepare('SELECT * FROM upload_history WHERE pharmacy_page_id=? ORDER BY uploaded_at DESC');$s->execute([$id]);$rows=$s->fetchAll();
$title='Upload history';$adminArea=true;require __DIR__.'/../includes/header.php';
?>
<h1 class="h2">Upload history</h1><p class="text-secondary"><?= e($page['pharmacy_name']) ?></p>
<div class="card border-0 shadow-sm"><div class="table-responsive"><table class="table mb-0"><thead><tr><th>File</th><th>Records</th><th>Status</th><th>Message</th><th>Date</th></tr></thead><tbody>
<?php foreach($rows as $r): ?><tr><td><?= e($r['file_name']) ?></td><td><?= number_format((int)$r['total_records']) ?></td><td><?= e($r['status']) ?></td><td><?= e($r['message']??'') ?></td><td><?= e(date('d M Y H:i',strtotime($r['uploaded_at']))) ?></td></tr><?php endforeach; ?>
<?php if(!$rows): ?><tr><td colspan="5" class="text-secondary">No upload history.</td></tr><?php endif; ?>
</tbody></table></div></div><a class="btn btn-outline-secondary mt-3" href="<?= e(url('admin/pages.php')) ?>">Back to pages</a>
<?php require __DIR__.'/../includes/footer.php'; ?>
