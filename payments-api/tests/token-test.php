<?php
declare(strict_types=1);
// Run on Justhost: php token-test.php (does not call any external API).
require dirname(__DIR__).'/lib.php';
$fields=['TerminalKey'=>'TerminalKey','Amount'=>780000,'OrderId'=>'order-1','Recurrent'=>true,'Receipt'=>['ignored'=>true]];
$expected='9a82f9261eddb1ff551a86a9fab78f7f40e8b9d13137b8ad2faed2ff440f6d48';
$actual=token($fields,'password');
if (!hash_equals($expected,$actual)) { fwrite(STDERR,"token test failed\n"); exit(1); }
echo "token test passed\n";
