<?php
require_once __DIR__.'/../includes/bootstrap.php'; require_admin();
require_once __DIR__.'/../includes/excel-importer.php';
$id=(int)($_GET['id']??0);$s=db()->prepare('SELECT * FROM pharmacy_pages WHERE id=?');$s->execute([$id]);$page=$s->fetch();if(!$page){http_response_code(404);exit('Page not found');}
$error='';$result=null;
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();
 try{
  if(!isset($_FILES['excel'])||$_FILES['excel']['error']!==UPLOAD_ERR_OK)throw new RuntimeException('Please choose a valid Excel file.');
  $file=$_FILES['excel'];if($file['size']>15*1024*1024)throw new RuntimeException('Maximum upload size is 15 MB.');
  $ext=strtolower(pathinfo($file['name'],PATHINFO_EXTENSION));if(!in_array($ext,['xls','xlsx','csv'],true))throw new RuntimeException('Only .xls, .xlsx and .csv files are supported.');
  $parsed=parse_stock_workbook($file['tmp_name'],$ext);
  $pdo=db();$pdo->beginTransaction();
  try{
   $del=$pdo->prepare('DELETE FROM medicines WHERE pharmacy_page_id=?');$del->execute([$id]);
   $insert=$pdo->prepare('INSERT INTO medicines(pharmacy_page_id,serial_no,company_name,medicine_name,hsn,type,salt_name,batch_no,expiry_date,purchase_rate,mrp,sale_rate,quantity,total_stock,gst_percent) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
   foreach($parsed['rows'] as $r){$insert->execute([$id,$r['serial_no'],$r['company_name'],$r['medicine_name'],$r['hsn'],$r['type'],$r['salt_name'],$r['batch_no'],$r['expiry_date'],$r['purchase_rate'],$r['mrp'],$r['sale_rate'],$r['quantity'],$r['total_stock'],$r['gst_percent']]);}
   $store=$parsed['store'];$newName=$store['name']!==''?$store['name']:$page['pharmacy_name'];$newAddress=$store['address']!==''?$store['address']:$page['address'];$newPhone=$store['phone']!==''?$store['phone']:$page['phone'];
   $up=$pdo->prepare('UPDATE pharmacy_pages SET pharmacy_name=?,address=?,phone=?,last_uploaded_at=NOW() WHERE id=?');$up->execute([$newName,$newAddress,$newPhone,$id]);
   $hist=$pdo->prepare("INSERT INTO upload_history(pharmacy_page_id,file_name,total_records,status,message) VALUES(?,?,?,'success',?)");$hist->execute([ $id, basename($file['name']), count($parsed['rows']), 'Stock records replaced successfully.' ]);
   $pdo->commit();$result=count($parsed['rows']);$page['pharmacy_name']=$newName;
  }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
 }catch(Throwable $e){$error=$e->getMessage();}
}
$title='Upload stock';$adminArea=true;require __DIR__.'/../includes/header.php';
?>
<h1 class="h2">Upload stock report</h1><p class="text-secondary"><?= e($page['pharmacy_name']) ?></p>
<?php if($error): ?><div class="alert alert-danger"><strong>Import not completed.</strong> <?= e($error) ?> Existing stock records have not been replaced.</div><?php endif; ?>
<?php if($result!==null): ?><div class="alert alert-success"><strong>Upload successful.</strong> <?= number_format($result) ?> medicine records imported. Previous records for this pharmacy were replaced.</div><?php endif; ?>
<div class="card border-0 shadow-sm"><div class="card-body col-lg-8">
<div class="alert alert-warning"><strong>Replace stock:</strong> A successful upload permanently replaces this pharmacy's existing stock records. Other pharmacy pages are not affected.</div>
<form method="post" enctype="multipart/form-data"><?= csrf_field() ?><div class="mb-3"><label class="form-label">Stock report (.xls, .xlsx or .csv)</label><input class="form-control" type="file" name="excel" accept=".xls,.xlsx,.csv" required></div>
<div class="form-text mb-3">Maximum 15 MB. CSV and XLSX are read directly without LibreOffice. Legacy XLS requires the optional SimpleXLS reader. The importer detects the medicine headings row and skips report headers and summary rows.</div><button class="btn btn-success">Validate and replace stock</button> <a class="btn btn-outline-secondary" href="<?= e(url('admin/pages.php')) ?>">Back</a></form>
</div></div>
<?php require __DIR__.'/../includes/footer.php'; ?>
