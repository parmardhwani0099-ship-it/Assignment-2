<?php
declare(strict_types=1);
require_once dirname(__DIR__,3).'/src/auth.php';require_role('admin');$errors=[];$data=['name'=>'','description'=>'','points_cost'=>'100','stock'=>'0','active'=>'1'];
if($_SERVER['REQUEST_METHOD']==='POST'){
 $data=array_merge($data,array_intersect_key($_POST,$data));
 if(!csrf_verify())$errors[]='Invalid security token.';
 if(trim((string)$data['name'])==='')$errors[]='Reward name is required.';
 if(!filter_var($data['points_cost'],FILTER_VALIDATE_INT)|| (int)$data['points_cost']<1)$errors[]='Points cost must be a positive integer.';
 if(!filter_var($data['stock'],FILTER_VALIDATE_INT)|| (int)$data['stock']<0)$errors[]='Stock must be zero or greater.';
 if(!$errors){$pdo=db();$s=$pdo->prepare('INSERT INTO rewards(name,description,points_cost,stock,active) VALUES(?,?,?,?,?)');$s->execute([trim($data['name']),trim($data['description']),(int)$data['points_cost'],(int)$data['stock'],(int)$data['active']===1?1:0]);$id=(int)$pdo->lastInsertId();audit_log($pdo,admin_action_user(),'reward_created',['reward_id'=>$id,'name'=>$data['name']]);flash('success','Reward created.');redirect('admin/rewards/index.php');}
}
$pageTitle='Create reward';$activeNav='rewards';require dirname(__DIR__,3).'/views/admin_header.php';
?>
<div class="page-heading"><div><span class="eyebrow">REWARD CATALOGUE</span><h1>Create reward</h1><p>Add a reward customers can redeem with points.</p></div></div>
<?php foreach($errors as $x): ?><div class="flash error"><?= e($x) ?></div><?php endforeach; ?><section class="panel"><form method="post" data-disable-on-submit="1"><?= csrf_field() ?><div class="form-grid"><div class="form-field"><label>Name</label><input name="name" value="<?= e($data['name']) ?>" required></div><div class="form-field"><label>Points cost</label><input type="number" min="1" name="points_cost" value="<?= e($data['points_cost']) ?>" required></div><div class="form-field"><label>Stock</label><input type="number" min="0" name="stock" value="<?= e($data['stock']) ?>" required></div><div class="form-field"><label>Status</label><select name="active"><option value="1" <?= $data['active']=='1'?'selected':'' ?>>Active</option><option value="0" <?= $data['active']=='0'?'selected':'' ?>>Inactive</option></select></div><div class="form-field wide"><label>Description</label><textarea name="description"><?= e($data['description']) ?></textarea></div></div><p><button class="btn btn-primary">Create reward</button> <a class="btn btn-outline" href="index.php">Cancel</a></p></form></section>
<?php require dirname(__DIR__,3).'/views/admin_footer.php'; ?>
