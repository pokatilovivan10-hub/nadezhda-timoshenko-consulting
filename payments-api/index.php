<?php
declare(strict_types=1);

// Deploy this file outside the public static site, e.g. payments.nadezdnutri.ru.
// Keep all TBANK_* values in the hosting environment or in a config file OUTSIDE web root.
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: https://nadezdnutri.ru');
header('Vary: Origin');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); echo json_encode(['error' => 'method_not_allowed']); exit; }

function fail(int $status, string $code): void { http_response_code($status); echo json_encode(['error' => $code], JSON_UNESCAPED_UNICODE); exit; }
function env_required(string $name): string { $value = getenv($name); if (!is_string($value) || $value === '') fail(503, 'payment_configuration_incomplete'); return $value; }

$raw = file_get_contents('php://input');
try { $input = json_decode($raw ?: '', true, 512, JSON_THROW_ON_ERROR); } catch (Throwable $e) { fail(400, 'invalid_json'); }
if (!is_array($input)) fail(400, 'invalid_request');

$packages = [
  'start' => ['amount' => 780000,  'name' => '1 консультация'],
  'dynamic' => ['amount' => 1580000, 'name' => '2 консультации'],
  'support' => ['amount' => 2280000, 'name' => '4 консультации с сопровождением'],
];
$package = $input['package'] ?? '';
if (!is_string($package) || !isset($packages[$package])) fail(400, 'invalid_package');
$email = $input['email'] ?? '';
if (!is_string($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) fail(400, 'email_required_for_receipt');

$terminalKey = env_required('TBANK_TERMINAL_KEY');
$password = env_required('TBANK_PASSWORD');
$taxation = env_required('TBANK_TAXATION'); // e.g. usn_income; confirm in T-Business first.
$tax = env_required('TBANK_TAX');           // e.g. none; confirm in T-Business first.
$successUrl = env_required('TBANK_SUCCESS_URL');
$failUrl = env_required('TBANK_FAIL_URL');

$orderId = 'nt-' . gmdate('YmdHis') . '-' . bin2hex(random_bytes(5));
$item = $packages[$package];
$payload = [
  'TerminalKey' => $terminalKey,
  'Amount' => $item['amount'],
  'OrderId' => $orderId,
  'Description' => $item['name'],
  'PayType' => 'O',
  'Language' => 'ru',
  'SuccessURL' => $successUrl,
  'FailURL' => $failUrl,
  'Receipt' => [
    'Email' => $email,
    'Taxation' => $taxation,
    'Items' => [[
      'Name' => $item['name'],
      'Price' => $item['amount'],
      'Quantity' => 1,
      'Amount' => $item['amount'],
      'PaymentMethod' => 'full_prepayment',
      'PaymentObject' => 'service',
      'Tax' => $tax,
    ]],
  ],
];
$tokenParts = [];
foreach ($payload as $key => $value) if (!is_array($value)) $tokenParts[$key] = (string)$value;
$tokenParts['Password'] = $password;
ksort($tokenParts, SORT_STRING);
$payload['Token'] = hash('sha256', implode('', $tokenParts));

$ch = curl_init('https://securepay.tinkoff.ru/v2/Init');
curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_HTTPHEADER => ['Content-Type: application/json'], CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE), CURLOPT_TIMEOUT => 20]);
$response = curl_exec($ch);
$http = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
curl_close($ch);
try { $bank = json_decode(is_string($response) ? $response : '', true, 512, JSON_THROW_ON_ERROR); } catch (Throwable $e) { fail(502, 'bank_unavailable'); }
if ($http < 200 || $http >= 300 || empty($bank['Success']) || empty($bank['PaymentURL'])) fail(502, 'bank_init_failed');
echo json_encode(['paymentUrl' => $bank['PaymentURL']], JSON_UNESCAPED_UNICODE);
