<?php
declare(strict_types=1); require __DIR__.'/lib.php';
if (($_SERVER['REQUEST_METHOD']??'') !== 'GET') fail('method_not_allowed',405); same_origin(); $config=config();
$order=$_GET['order']??''; if(!is_string($order)||!preg_match('/^nt-[0-9]{14}-[a-f0-9]{10}$/',$order)) fail('invalid_order');
$dir=$config['storage_dir'].'/orders'; $payment=null; foreach (glob($dir.'/*.json')?:[] as $file) { $row=read_json($file); if (($row['order_id']??'')===$order) {$payment=$row; break;} }
if (!$payment) fail('order_not_found',404);
$payload=['TerminalKey'=>$config['terminal_key'],'PaymentId'=>$payment['payment_id']]; $payload['Token']=token($payload,$config['password']); $bank=post_tbank('GetState',$payload);
if (empty($bank['Success'])) fail('bank_status_failed',502);
json_out(['orderId'=>$order,'status'=>$bank['Status']??'UNKNOWN','paid'=>($bank['Status']??'')==='CONFIRMED']);
