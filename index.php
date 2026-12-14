<?php
require_once __DIR__ . '/includes/bootstrap.php';
$page = db()->query("SELECT * FROM pharmacy_pages WHERE is_active=1 ORDER BY id ASC LIMIT 1")->fetch();
if ($page && (int)db()->query("SELECT COUNT(*) FROM medicines WHERE pharmacy_page_id=".(int)$page['id'])->fetchColumn() > 0) {
    header('Location: ' . url('pharmacy.php?slug=' . rawurlencode($page['slug'])));
    exit;
}
$title = 'Medicine Stock';
require __DIR__ . '/includes/header.php';
?>
<section class="hero rounded-4 p-4 p-md-5 mb-4">
  <span class="badge text-bg-success mb-3">Medicine stock</span>
  <h1 class="display-6 fw-bold">Pharmacy Medicine Stock</h1>
  <p class="lead mb-0">The latest medicine list will appear here after the administrator uploads the pharmacy Excel report.</p>
</section>
<div class="card border-0 shadow-sm"><div class="card-body p-4">
  <h2 class="h5">No stock report published yet</h2>
  <p class="text-secondary mb-3">Sign in to the admin panel and upload the Excel stock report to publish the medicine list.</p>
  <a class="btn btn-success" href="<?= e(url('admin')) ?>">Admin login</a>
</div></div>
<?php require __DIR__ . '/includes/footer.php'; ?>
