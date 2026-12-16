<?php
declare(strict_types=1); require __DIR__.'/lib.php'; if (($_SERVER['REQUEST_METHOD']??'') !== 'POST') fail('method_not_allowed',405); $config=config();
try {$notice=json_decode((string)file_get_contents('php://input'),true,512,JSON_THROW_ON_ERROR);} catch(Throwable){fail('invalid_json');}
if(!is_array($notice)||empty($notice['Token'])||!hash_equals(token($notice,$config['password']),(string)$notice['Token'])) fail('invalid_notification',403);
$dir=$config['storage_dir'].'/orders'; foreach(glob($dir.'/*.json')?:[] as $file){$row=read_json($file); if(($row['order_id']??'')===($notice['OrderId']??'')){ $row['bank_status']=$notice['Status']??'UNKNOWN'; $row['updated_at']=time(); write_json($file,$row); break; }}
json_out(['ok'=>true]);
