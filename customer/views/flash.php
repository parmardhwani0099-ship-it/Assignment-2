<?php
declare(strict_types=1);
if(isset($_SESSION['flash'])):
$f=$_SESSION['flash'];unset($_SESSION['flash']);$type=in_array($f['type']??'info',['success','error','info'],true)?$f['type']:'info';
?>
<div class="flash <?= e($type) ?>" role="status"><?= e($f['message']??'') ?></div>
<?php endif; ?>
