<?php
// Letters and follow-ups — api.php v1.0
// Purpose: stores the follow-ups list on Loz's website so phone and computer share one list.
// Data lives in data/store.php (starts with an exit line so it can never be read over the web).
// Access needs the PIN chosen on first use; only a hash of it is kept.
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

$dir = __DIR__ . '/data';
$store = $dir . '/store.php';
$keyFile = $dir . '/key.php';
$guard = "<?php exit; ?>\n";

function out($a, $code = 200) { http_response_code($code); echo json_encode($a, JSON_UNESCAPED_UNICODE); exit; }
function readGuarded($f, $guard) {
  if (!is_file($f)) return null;
  $s = file_get_contents($f);
  if (strpos($s, $guard) === 0) $s = substr($s, strlen($guard));
  return json_decode($s, true);
}
function writeGuarded($f, $data, $guard) {
  $tmp = $f . '.tmp' . getmypid();
  file_put_contents($tmp, $guard . json_encode($data, JSON_UNESCAPED_UNICODE));
  rename($tmp, $f);
}

if (!is_dir($dir)) { mkdir($dir, 0700, true); }
if (!is_file($dir . '/.htaccess')) file_put_contents($dir . '/.htaccess', "Require all denied\nDeny from all\n");
if (!is_file($dir . '/index.html')) file_put_contents($dir . '/index.html', '');

$k = readGuarded($keyFile, $guard);
$hasKey = is_array($k) && !empty($k['hash']);
$given = $_SERVER['HTTP_X_KEY'] ?? '';

if (($_GET['a'] ?? '') === 'status') out(['app' => 'followups', 'haskey' => $hasKey, 'version' => '1.0']);

$body = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $raw = file_get_contents('php://input', false, null, 0, 2000000);
  $body = json_decode($raw, true);
  if (!is_array($body)) out(['error' => 'bad request'], 400);
}

if ($body && ($body['a'] ?? '') === 'setkey') {
  if ($hasKey) out(['error' => 'PIN already set'], 409);
  $new = (string)($body['key'] ?? '');
  if (strlen($new) < 6) out(['error' => 'PIN too short'], 400);
  writeGuarded($keyFile, ['hash' => password_hash($new, PASSWORD_DEFAULT), 'set' => date('c')], $guard);
  out(['ok' => true]);
}

if (!$hasKey) out(['error' => 'no PIN set yet'], 403);
if (!password_verify($given, $k['hash'])) { sleep(1); out(['error' => 'wrong key'], 401); }

$lock = fopen($dir . '/lock', 'c');
flock($lock, $body ? LOCK_EX : LOCK_SH);
$data = readGuarded($store, $guard);
if (!is_array($data)) $data = ['items' => [], 'logs' => []];
if (empty($data['items'])) $data['items'] = new stdClass();
if (empty($data['logs'])) $data['logs'] = new stdClass();

if (!$body) out($data);

$col = $body['col'] ?? '';
$id = (string)($body['id'] ?? '');
if (!in_array($col, ['items', 'logs'], true) || !preg_match('/^[A-Za-z0-9_-]{1,64}$/', $id)) out(['error' => 'bad item'], 400);
$data['items'] = (array)$data['items'];
$data['logs'] = (array)$data['logs'];

if (($body['a'] ?? '') === 'put') {
  if (!is_array($body['data'] ?? null)) out(['error' => 'bad data'], 400);
  $data[$col][$id] = $body['data'];
} elseif (($body['a'] ?? '') === 'del') {
  unset($data[$col][$id]);
} else out(['error' => 'unknown action'], 400);

if (!$data['items']) $data['items'] = new stdClass();
if (!$data['logs']) $data['logs'] = new stdClass();
writeGuarded($store, $data, $guard);
// keep one backup per day
$bak = $dir . '/backup-' . date('Y-m-d') . '.php';
if (!is_file($bak)) copy($store, $bak);
out(['ok' => true]);
