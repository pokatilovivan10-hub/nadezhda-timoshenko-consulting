<?php
declare(strict_types=1); require __DIR__.'/lib.php';
if (($_SERVER['REQUEST_METHOD']??'') === 'OPTIONS') { same_origin(); header('Access-Control-Allow-Methods: POST, OPTIONS'); header('Access-Control-Allow-Headers: Content-Type'); http_response_code(204); exit; }
if (($_SERVER['REQUEST_METHOD']??'') !== 'POST') fail('method_not_allowed',405);
same_origin(); $config=config(); rate_limit($config);
try { $input=json_decode((string)file_get_contents('php://input'),true,512,JSON_THROW_ON_ERROR); } catch (Throwable $e) { fail('invalid_json'); }
$packages=['start'=>['amount'=>780000,'name'=>'1 консультация'],'dynamic'=>['amount'=>1580000,'name'=>'2 консультации'],'support'=>['amount'=>2280000,'name'=>'4 консультации с сопровождением']];
$package=$input['package']??''; $email=$input['email']??''; if (!is_string($package)||!isset($packages[$package])) fail('invalid_package'); if (!is_string($email)||!filter_var($email,FILTER_VALIDATE_EMAIL)) fail('email_required_for_receipt');
$base=$config['storage_dir']; $orders=$base.'/orders'; $dedupe=$base.'/dedupe'; foreach([$orders,$dedupe] as $dir) if(!is_dir($dir)) mkdir($dir,0700,true);
$key=hash('sha256',$package.'|'.mb_strtolower($email)); $lock=lock_open($dedupe.'/'.$key.'.lock');
try {
  $recent=read_json($dedupe.'/'.$key.'.json');
  if ($recent && ($recent['created_at']??0)>time()-900 && is_string($recent['order_id']??null)) { $existing=read_json($orders.'/'.$recent['order_id'].'.json'); if ($existing && !empty($existing['payment_url'])) json_out(['paymentUrl'=>$existing['payment_url'],'orderId'=>$existing['order_id']]); }
  $item=$packages[$package]; $orderId='nt-'.gmdate('YmdHis').'-'.bin2hex(random_bytes(5));
  $payload=['TerminalKey'=>$config['terminal_key'],'Amount'=>$item['amount'],'OrderId'=>$orderId,'Description'=>$item['name'],'PayType'=>'O','Language'=>'ru','SuccessURL'=>$config['success_url'].'?order='.rawurlencode($orderId),'FailURL'=>$config['fail_url'].'?order='.rawurlencode($orderId),'Receipt'=>['Email'=>$email,'Taxation'=>$config['taxation'],'Items'=>[['Name'=>$item['name'],'Price'=>$item['amount'],'Quantity'=>1,'Amount'=>$item['amount'],'PaymentMethod'=>'full_prepayment','PaymentObject'=>'service','Tax'=>$config['tax']]]];
  $payload['Token']=token($payload,$config['password']); $bank=post_tbank('Init',$payload);
  if (empty($bank['Success'])||empty($bank['PaymentURL'])||empty($bank['PaymentId'])) fail('bank_init_failed',502);
  $record=['created_at'=>time(),'order_id'=>$orderId,'payment_id'=>(string)$bank['PaymentId'],'payment_url'=>$bank['PaymentURL'],'package'=>$package];
  write_json($orders.'/'.$orderId.'.json',$record); write_json($dedupe.'/'.$key.'.json',['created_at'=>time(),'order_id'=>$orderId]);
  json_out(['paymentUrl'=>$bank['PaymentURL'],'orderId'=>$orderId]);
} finally { flock($lock,LOCK_UN); fclose($lock); }
