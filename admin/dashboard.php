<?php
require_once __DIR__.'/../includes/bootstrap.php';
require_admin();
require_once __DIR__.'/../includes/excel-importer.php';
$error = ''; $success = ''; $summary = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    try {
        if (!isset($_FILES['excel']) || $_FILES['excel']['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('Please select a valid .xls, .xlsx or .csv stock report.');
        $file = $_FILES['excel'];
        if ($file['size'] > 25 * 1024 * 1024) throw new RuntimeException('Maximum upload size is 25 MB.');
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['xls','xlsx','csv'], true)) throw new RuntimeException('Only .xls, .xlsx and .csv files are supported.');
        $parsed = parse_stock_workbook($file['tmp_name'], $ext);
        $store = $parsed['store'];
        $name = trim((string)$store['name']) ?: 'Pharmacy Stock';
        $address = trim((string)$store['address']); $phone = trim((string)$store['phone']);
        $slugBase = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', $name), '-'));
        if ($slugBase === '') $slugBase = 'pharmacy-stock';
        $pdo = db(); $pdo->beginTransaction();
        try {
            $existing = $pdo->query("SELECT * FROM pharmacy_pages ORDER BY id ASC LIMIT 1 FOR UPDATE")->fetch();
            if ($existing) {
                $pageId = (int)$existing['id']; $slug = $existing['slug'];
                $upPage = $pdo->prepare('UPDATE pharmacy_pages SET pharmacy_name=?, address=?, phone=?, last_uploaded_at=NOW(), is_active=1 WHERE id=?');
                $upPage->execute([$name, $address ?: null, $phone ?: null, $pageId]);
                $del = $pdo->prepare('DELETE FROM medicines WHERE pharmacy_page_id=?'); $del->execute([$pageId]);
            } else {
                $slug = $slugBase;
                $check = $pdo->prepare('SELECT id FROM pharmacy_pages WHERE slug=?'); $check->execute([$slug]);
                if ($check->fetch()) $slug .= '-' . date('ymdHis');
                $newPage = $pdo->prepare('INSERT INTO pharmacy_pages(pharmacy_name,slug,address,phone,is_active,last_uploaded_at) VALUES(?,?,?,?,1,NOW())');
                $newPage->execute([$name,$slug,$address ?: null,$phone ?: null]); $pageId = (int)$pdo->lastInsertId();
            }
            $insert = $pdo->prepare('INSERT INTO medicines(pharmacy_page_id,serial_no,company_name,medicine_name,hsn,type,salt_name,batch_no,expiry_date,purchase_rate,mrp,sale_rate,quantity,total_stock,gst_percent) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
            foreach ($parsed['rows'] as $r) $insert->execute([$pageId,$r['serial_no'],$r['company_name'],$r['medicine_name'],$r['hsn'],$r['type'],$r['salt_name'],$r['batch_no'],$r['expiry_date'],$r['purchase_rate'],$r['mrp'],$r['sale_rate'],$r['quantity'],$r['total_stock'],$r['gst_percent']]);
            $hist = $pdo->prepare("INSERT INTO upload_history(pharmacy_page_id,file_name,total_records,status,message) VALUES(?,?,?,'success',?)");
            $hist->execute([$pageId, basename($file['name']), count($parsed['rows']), 'Stock report uploaded and previous records replaced.']);
            $pdo->commit();
            $summary = ['name'=>$name,'count'=>count($parsed['rows']),'slug'=>$slug]; $success = 'Stock report uploaded successfully.';
        } catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $e; }
    } catch (Throwable $e) { $error = $e->getMessage(); }
}
$page = db()->query("SELECT * FROM pharmacy_pages ORDER BY id ASC LIMIT 1")->fetch();
$count = 0; $lastUpload = null;
if ($page) {
    $s=db()->prepare('SELECT COUNT(*) FROM medicines WHERE pharmacy_page_id=?'); $s->execute([(int)$page['id']]); $count=(int)$s->fetchColumn();
    $s=db()->prepare('SELECT * FROM upload_history WHERE pharmacy_page_id=? ORDER BY uploaded_at DESC LIMIT 1'); $s->execute([(int)$page['id']]); $lastUpload=$s->fetch();
}
$title='Upload Stock'; $adminArea=true; require __DIR__.'/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
 <div><h1 class="h2 mb-1">Upload Pharmacy Stock</h1><p class="text-secondary mb-0">Upload the Excel report to publish or refresh the public medicine list.</p></div>
 <a class="btn btn-outline-secondary" href="<?= e(url()) ?>" target="_blank">View public page</a>
</div>
<?php if ($error): ?><div class="alert alert-danger"><strong>Upload failed:</strong> <?= e($error) ?> Existing published stock has been kept.</div><?php endif; ?>
<?php if ($success && $summary): ?><div class="alert alert-success"><strong><?= e($success) ?></strong><br><?= number_format($summary['count']) ?> medicine records imported for <?= e($summary['name']) ?>.<br><a href="<?= e(url('pharmacy.php?slug='.rawurlencode($summary['slug']))) ?>" target="_blank">Open public medicine page</a></div><?php endif; ?>
<div class="row g-4">
 <div class="col-lg-7"><div class="card border-0 shadow-sm"><div class="card-body p-4">
  <h2 class="h5 mb-3">Upload Excel report</h2>
  <div class="alert alert-warning"><strong>Important:</strong> A successful upload replaces the currently published stock with the new report. If validation or import fails, existing stock remains unchanged.</div>
  <form method="post" enctype="multipart/form-data"><?= csrf_field() ?>
   <label class="form-label fw-semibold" for="excel">Choose stock report (.xls, .xlsx or .csv)</label>
   <input class="form-control form-control-lg mb-2" id="excel" type="file" name="excel" accept=".xls,.xlsx,.csv" required>
   <div class="form-text mb-4">Maximum 25 MB. Pharmacy name, address and phone are read from the report header. CSV and XLSX are read directly; legacy XLS needs the optional SimpleXLS reader.</div>
   <button class="btn btn-success btn-lg" type="submit">Upload and publish stock</button>
  </form>
 </div></div></div>
 <div class="col-lg-5">
  <div class="card border-0 shadow-sm mb-3"><div class="card-body p-4"><h2 class="h6 text-secondary">Published pharmacy</h2>
   <?php if ($page): ?><div class="h5 mb-1"><?= e($page['pharmacy_name']) ?></div><div class="small text-secondary mb-3"><?= e($page['address'] ?? '') ?></div><div class="display-6 fw-bold"><?= number_format($count) ?></div><div class="small text-secondary">Medicine records currently online</div><hr><a href="<?= e(url('pharmacy.php?slug='.rawurlencode($page['slug']))) ?>" target="_blank">View public page →</a>
   <?php else: ?><p class="text-secondary mb-0">No report uploaded yet. Upload your Excel file to create the public pharmacy page automatically.</p><?php endif; ?>
  </div></div>
  <div class="card border-0 shadow-sm"><div class="card-body p-4"><h2 class="h6 text-secondary">Last upload</h2>
   <?php if ($lastUpload): ?><div class="fw-semibold"><?= e($lastUpload['file_name']) ?></div><div class="small text-secondary"><?= number_format((int)$lastUpload['total_records']) ?> records · <?= e(date('d M Y, h:i A',strtotime($lastUpload['uploaded_at']))) ?></div><?php else: ?><p class="small text-secondary mb-0">No successful uploads yet.</p><?php endif; ?>
  </div></div>
 </div>
</div>
<?php require __DIR__.'/../includes/footer.php'; ?>
