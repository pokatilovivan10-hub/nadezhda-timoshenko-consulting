<?php
declare(strict_types=1); require __DIR__.'/lib.php'; if (($_SERVER['REQUEST_METHOD']??'') !== 'POST') fail('method_not_allowed',405); $config=config();
try {$notice=json_decode((string)file_get_contents('php://input'),true,512,JSON_THROW_ON_ERROR);} catch(Throwable $e){fail('invalid_json');}
if(!is_array($notice)||empty($notice['Token'])||!hash_equals(token($notice,$config['password']),(string)$notice['Token'])) fail('invalid_notification',403);
$order=$notice['OrderId']??''; if(is_string($order)&&preg_match('/^nt-[0-9]{14}-[a-f0-9]{10}$/',$order)){ $path=$config['storage_dir'].'/orders/'.$order.'.json'; $row=read_json($path); if($row){$row['bank_status']=$notice['Status']??'UNKNOWN'; $row['updated_at']=time(); write_json($path,$row);} }
http_response_code(200); header('Content-Type: text/plain; charset=utf-8'); echo 'OK';
