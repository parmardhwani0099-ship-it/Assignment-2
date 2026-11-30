<?php
declare(strict_types=1);
require_once dirname(__DIR__,3).'/src/auth.php';require_once dirname(__DIR__,3).'/src/codegen.php';require_role('admin');
$pdo=db();$products=$pdo->query('SELECT id,name FROM products ORDER BY name')->fetchAll();$errors=[];$codes=[];
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!csrf_verify())$errors[]='Invalid security token.';
 else {$count=filter_var($_POST['count']??null,FILTER_VALIDATE_INT);$pid=filter_var($_POST['product_id']??null,FILTER_VALIDATE_INT);
 if(!$count||$count<1||$count>10000)$errors[]='Quantity must be 1–10,000.';
 if(!$pid||$pid<1)$errors[]='Select a product.';
 if(!$errors){try{$codes=generateBatch($count,$pid);}catch(Throwable $e){error_log($e->getMessage());$errors[]='Batch generation failed.';}}
 }
}
$pageTitle='Generate codes';$activeNav='codes';require dirname(__DIR__,3).'/views/admin_header.php';
?>
<div class="page-heading"><div><span class="eyebrow">FACTORY OPERATIONS</span><h1>Generate reward codes</h1><p>Codes are shown once. Download and store the CSV securely.</p></div><a class="btn btn-outline" href="<?= e(page_url('admin/codes/index.php')) ?>">Back to codes</a></div>
<?php foreach($errors as $x): ?><div class="flash error"><?= e($x) ?></div><?php endforeach; ?>
<?php if($codes): ?><div class="flash success">Batch created. Download the one-time CSV now; plaintext codes cannot be recovered later.</div><div class="panel"><h2>Generated codes</h2><button class="btn btn-primary" id="downloadCsv">Download CSV</button><div class="table-wrap"><table id="generatedCodes"><thead><tr><th>Code</th><th>Box ID</th><th>Batch ID</th></tr></thead><tbody><?php foreach($codes as $c): ?><tr><td><?= e($c['code']) ?></td><td><?= (int)$c['box_id'] ?></td><td><?= e($c['batch_id']) ?></td></tr><?php endforeach; ?></tbody></table></div></div><script>
document.getElementById('downloadCsv').addEventListener('click',()=>{const rows=[['Reward Code','Box ID','Batch ID'],<?php foreach($codes as $c): ?>[<?= json_encode($c['code']) ?>,<?= (int)$c['box_id'] ?>,<?= json_encode($c['batch_id']) ?>],<?php endforeach; ?>];const csv=rows.map(r=>r.map(v=>'"'+String(v).replaceAll('"','""')+'"').join(',')).join('\r\n');const a=document.createElement('a');a.href=URL.createObjectURL(new Blob(['\ufeff'+csv],{type:'text/csv'}));a.download='reward-codes.csv';a.click();URL.revokeObjectURL(a.href);});
</script><?php else: ?><section class="panel"><form method="post" data-disable-on-submit="1"><?= csrf_field() ?><div class="form-grid"><div class="form-field"><label>Product</label><select name="product_id" required><option value="">Select product</option><?php foreach($products as $p): ?><option value="<?= (int)$p['id'] ?>"><?= e($p['name']) ?></option><?php endforeach; ?></select></div><div class="form-field"><label>Number of codes</label><input type="number" name="count" min="1" max="10000" value="100" required></div></div><p><button class="btn btn-primary">Generate batch</button></p></form></section><?php endif; ?>
<?php require dirname(__DIR__,3).'/views/admin_footer.php'; ?>
