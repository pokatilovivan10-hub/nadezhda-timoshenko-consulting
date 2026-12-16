<?php
declare(strict_types=1);

const TBANK_CONFIG_FILE = __DIR__ . '/../../../tbank-nadezdnutri-config.php';
function json_out(array $value, int $status = 200): never { http_response_code($status); header('Content-Type: application/json; charset=utf-8'); echo json_encode($value, JSON_UNESCAPED_UNICODE); exit; }
function fail(string $code, int $status = 400): never { json_out(['error' => $code], $status); }
function config(): array {
  if (!is_file(TBANK_CONFIG_FILE)) fail('payment_configuration_incomplete', 503);
  $config = require TBANK_CONFIG_FILE;
  if (!is_array($config)) fail('payment_configuration_incomplete', 503);
  foreach (['terminal_key','password','taxation','tax','success_url','fail_url','storage_dir'] as $key) if (empty($config[$key]) || !is_string($config[$key])) fail('payment_configuration_incomplete', 503);
  if (!is_dir($config['storage_dir']) && !mkdir($config['storage_dir'], 0700, true)) fail('payment_storage_unavailable', 503);
  return $config;
}
function token_scalar(mixed $value): string { if (is_bool($value)) return $value ? 'true' : 'false'; return (string)$value; }
function token(array $fields, string $password): string { $flat=[]; foreach ($fields as $key=>$value) if ($key !== 'Token' && !is_array($value) && $value !== null) $flat[$key]=token_scalar($value); $flat['Password']=$password; ksort($flat, SORT_STRING); return hash('sha256', implode('', $flat)); }
function post_tbank(string $method, array $payload): array {
  $ch=curl_init('https://securepay.tinkoff.ru/v2/'.$method);
  curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_RETURNTRANSFER=>true,CURLOPT_HTTPHEADER=>['Content-Type: application/json'],CURLOPT_POSTFIELDS=>json_encode($payload, JSON_UNESCAPED_UNICODE),CURLOPT_TIMEOUT=>20]);
  $body=curl_exec($ch); $http=(int)curl_getinfo($ch,CURLINFO_RESPONSE_CODE); curl_close($ch);
  try { $data=json_decode(is_string($body)?$body:'',true,512,JSON_THROW_ON_ERROR); } catch (Throwable $e) { fail('bank_unavailable',502); }
  if ($http<200 || $http>=300 || !is_array($data)) fail('bank_unavailable',502);
  return $data;
}
function safe_name(string $value): string { return hash('sha256',$value).'.json'; }
function read_json(string $path): ?array { if (!is_file($path)) return null; $value=json_decode((string)file_get_contents($path),true); return is_array($value)?$value:null; }
function write_json(string $path,array $value): void { $tmp=$path.'.'.bin2hex(random_bytes(4)).'.tmp'; file_put_contents($tmp,json_encode($value,JSON_UNESCAPED_UNICODE),LOCK_EX); chmod($tmp,0600); rename($tmp,$path); }
function lock_open(string $path) { $handle=fopen($path,'c'); if (!$handle || !flock($handle,LOCK_EX)) fail('payment_storage_unavailable',503); return $handle; }
function same_origin(): void { $origin=$_SERVER['HTTP_ORIGIN']??''; if ($origin !== 'https://nadezdnutri.ru') fail('origin_not_allowed',403); header('Access-Control-Allow-Origin: https://nadezdnutri.ru'); header('Vary: Origin'); }
function rate_limit(array $config): void {
  $dir=$config['storage_dir'].'/ratelimit'; if (!is_dir($dir)) mkdir($dir,0700,true);
  $path=$dir.'/'.safe_name($_SERVER['REMOTE_ADDR']??'unknown'); $now=time(); $state=read_json($path)??['start'=>$now,'count'=>0];
  if (($state['start']??0)<$now-60) $state=['start'=>$now,'count'=>0]; $state['count']=(int)$state['count']+1; write_json($path,$state);
  if ($state['count']>5) fail('rate_limited',429);
}
