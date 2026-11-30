<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(403);exit("CLI only\n");}
$tests=['test_admin_access.php','test_void_blocks_redeem.php','test_reward_crud.php','test_fulfillment.php','test_balance_derived.php'];
$pass=0;$fail=0;echo "\nCUSTOMER LOYALTY — PHASE 3 TESTS\n";
foreach($tests as $file){try{$result=require __DIR__.'/'.$file;[$name,$ok,$message]=$result;if($ok){$pass++;echo "[PASS] $name\n";}else{$fail++;echo "[FAIL] $name — $message\n";}}catch(Throwable $e){$fail++;echo "[FAIL] $file — ".$e->getMessage()."\n";}}
echo "\nPassed: $pass | Failed: $fail | Total: ".($pass+$fail)."\n";exit($fail?1:0);
