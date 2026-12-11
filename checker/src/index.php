<?php
declare(strict_types=1);

$flags = require __DIR__ . '/flags.php';
$apiKey = getenv('CHECKER_API_KEY');
if ($apiKey === false || $apiKey === '') {
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'CHECKER_API_KEY is not configured']);
    exit;
}
$dbPath = __DIR__ . '/data/checker.db';

$pdo = new PDO('sqlite:' . $dbPath, null, null, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);
$pdo->exec('CREATE TABLE IF NOT EXISTS flags (challenge TEXT PRIMARY KEY, hash TEXT NOT NULL, solved_at TEXT)');
$pdo->exec('CREATE TABLE IF NOT EXISTS attempts (id INTEGER PRIMARY KEY AUTOINCREMENT, ip TEXT NOT NULL, ts INTEGER NOT NULL)');
$seed = $pdo->prepare('INSERT OR IGNORE INTO flags (challenge, hash) VALUES (?, ?)');
foreach ($flags as $id => $meta) {
    $seed->execute([$id, $meta['hash']]);
}

function h($s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

function security_headers(): void
{
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: no-referrer');
    header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; form-action 'self'; frame-ancestors 'none'");
}

function json_out(array $data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_SLASHES);
    exit;
}

function client_ip(): string
{
    $ip = $_SERVER['HTTP_X_REAL_IP'] ?? $_SERVER['REMOTE_ADDR'] ?? '';
    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : 'unknown';
}

function rate_limit(PDO $pdo, string $ip): bool
{
    $now = time();
    $pdo->prepare('DELETE FROM attempts WHERE ts < ?')->execute([$now - 60]);
    $st = $pdo->prepare('SELECT COUNT(*) FROM attempts WHERE ip = ?');
    $st->execute([$ip]);
    if ((int)$st->fetchColumn() >= 30) {
        return false;
    }
    $pdo->prepare('INSERT INTO attempts (ip, ts) VALUES (?, ?)')->execute([$ip, $now]);
    return true;
}

function check_answer(PDO $pdo, string $challenge, string $answer): string
{
    $st = $pdo->prepare('SELECT hash, solved_at FROM flags WHERE challenge = ?');
    $st->execute([$challenge]);
    $row = $st->fetch();
    if (!$row) {
        return 'unknown';
    }
    if ($row['solved_at'] !== null) {
        return 'already_solved';
    }
    if (password_verify($answer, $row['hash'])) {
        $pdo->prepare('UPDATE flags SET solved_at = ? WHERE challenge = ? AND solved_at IS NULL')
            ->execute([gmdate('c'), $challenge]);
        return 'correct';
    }
    return 'incorrect';
}

function valid_flag(string $flag): bool
{
    return (bool)preg_match('/^[\x20-\x7E]{1,200}$/', $flag);
}

function start_session(): void
{
    ini_set('session.use_strict_mode', '1');
    ini_set('session.save_path', '/tmp');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
    session_start();
}

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($path === '/healthz') {
    header('Content-Type: text/plain');
    echo 'ok';
    exit;
}

if ($path === '/api/check' && $method === 'POST') {
    security_headers();
    if (!hash_equals($apiKey, $_SERVER['HTTP_X_API_KEY'] ?? '')) {
        json_out(['error' => 'unauthorized'], 401);
    }
    if (!rate_limit($pdo, client_ip())) {
        json_out(['error' => 'rate_limited'], 429);
    }
    $body = file_get_contents('php://input');
    if (strlen($body) > 4096) {
        json_out(['error' => 'body_too_large'], 413);
    }
    $data = json_decode($body, true);
    if (!is_array($data)) {
        json_out(['error' => 'invalid_json'], 400);
    }
    $challenge = (string)($data['challenge'] ?? '');
    $flag = (string)($data['flag'] ?? '');
    if (!isset($flags[$challenge])) {
        json_out(['error' => 'unknown_challenge'], 404);
    }
    if (!valid_flag($flag)) {
        json_out(['error' => 'invalid_flag_format'], 400);
    }
    json_out(['challenge' => $challenge, 'status' => check_answer($pdo, $challenge, $flag)]);
}

if ($path === '/api/hints' && $method === 'GET') {
    security_headers();
    if (!hash_equals($apiKey, $_SERVER['HTTP_X_API_KEY'] ?? '')) {
        json_out(['error' => 'unauthorized'], 401);
    }
    $challenge = (string)($_GET['challenge'] ?? '');
    if (!isset($flags[$challenge])) {
        json_out(['error' => 'unknown_challenge'], 404);
    }
    json_out([
        'challenge' => $challenge,
        'name' => $flags[$challenge]['name'],
        'hints' => $flags[$challenge]['hints'],
    ]);
}

if ($path === '/api/scoreboard' && $method === 'GET') {
    security_headers();
    if (!hash_equals($apiKey, $_SERVER['HTTP_X_API_KEY'] ?? '')) {
        json_out(['error' => 'unauthorized'], 401);
    }
    $rows = $pdo->query('SELECT challenge, solved_at FROM flags ORDER BY challenge')->fetchAll();
    $out = [];
    foreach ($rows as $row) {
        $out[] = [
            'challenge' => $row['challenge'],
            'name' => $flags[$row['challenge']]['name'] ?? $row['challenge'],
            'solved' => $row['solved_at'] !== null,
            'solved_at' => $row['solved_at'],
        ];
    }
    json_out(['challenges' => $out]);
}

if ($path === '/check' && $method === 'POST') {
    security_headers();
    start_session();
    if (!hash_equals($_SESSION['csrf'] ?? '', (string)($_POST['csrf'] ?? ''))) {
        http_response_code(403);
        echo 'Invalid CSRF token';
        exit;
    }
    if (!rate_limit($pdo, client_ip())) {
        $_SESSION['flash'] = 'Rate limit hit. Try again in a minute.';
        header('Location: /');
        exit;
    }
    $challenge = (string)($_POST['challenge'] ?? '');
    $flag = (string)($_POST['flag'] ?? '');
    if (!isset($flags[$challenge]) || !valid_flag($flag)) {
        $_SESSION['flash'] = 'Invalid challenge or flag format.';
        header('Location: /');
        exit;
    }
    $status = check_answer($pdo, $challenge, $flag);
    $name = $flags[$challenge]['name'];
    $messages = [
        'correct' => 'Correct! ' . $name . ' marked as solved.',
        'already_solved' => $name . ' was already solved.',
        'incorrect' => 'Incorrect flag for ' . $name . '.',
    ];
    $_SESSION['flash'] = $messages[$status] ?? 'Unexpected result.';
    header('Location: /');
    exit;
}

if ($path !== '/') {
    http_response_code(404);
    echo 'Not found';
    exit;
}

security_headers();
start_session();
$csrf = $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);
$rows = $pdo->query('SELECT challenge, solved_at FROM flags ORDER BY challenge')->fetchAll();
$solved = 0;
foreach ($rows as $row) {
    if ($row['solved_at'] !== null) {
        $solved++;
    }
}
$hintId = (string)($_GET['hint'] ?? '');
$hint = isset($flags[$hintId]) ? $flags[$hintId] : null;
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>VulnStore — Flag Checker</title>
<style>
body{font-family:system-ui,sans-serif;max-width:980px;margin:24px auto;padding:0 12px}
table{border-collapse:collapse;width:100%}
td,th{border:1px solid #ccc;padding:6px 8px;text-align:left}
.solved{color:#0a7a2f;font-weight:600}.unsolved{color:#a33}
.flash{padding:10px;background:#eef;border:1px solid #99c;margin:12px 0}
.hints{background:#fffbe6;border:1px solid #e6d27a;padding:10px 14px;margin:12px 0}
form{margin:18px 0;padding:14px;border:1px solid #ccc}
input,select{padding:6px;margin:4px 0;width:100%;max-width:520px;box-sizing:border-box}
button{padding:8px 16px;margin-top:8px}
code{background:#f2f2f2;padding:1px 4px}
</style>
</head>
<body>
<h1>VulnStore — Flag Checker</h1>
<p>Solved: <strong><?= (int)$solved ?></strong> / <?= count($rows) ?>.
API: <code>POST /api/check</code> with <code>X-API-Key</code>;
hints at <code>GET /api/hints?challenge=...</code>.</p>

<?php if ($flash !== ''): ?>
  <div class="flash"><?= h($flash) ?></div>
<?php endif; ?>

<?php if ($hint !== null): ?>
  <div class="hints">
    <strong>Hints — <?= h($hint['name']) ?></strong>
    <ol>
      <?php foreach ($hint['hints'] as $line): ?>
        <li><?= h($line) ?></li>
      <?php endforeach; ?>
    </ol>
    <a href="/">Hide hints</a>
  </div>
<?php endif; ?>

<table>
  <tr><th>Challenge</th><th>Status</th><th>Hints</th></tr>
  <?php foreach ($rows as $row): ?>
    <?php $meta = $flags[$row['challenge']] ?? null; if (!$meta) continue; ?>
    <tr>
      <td><?= h($meta['name']) ?></td>
      <td><?= $row['solved_at'] !== null ? '<span class="solved">Solved</span>' : '<span class="unsolved">Unsolved</span>' ?></td>
      <td><a href="/?hint=<?= h(urlencode($row['challenge'])) ?>">Show hints</a></td>
    </tr>
  <?php endforeach; ?>
</table>

<form method="post" action="/check">
  <h2>Submit a flag</h2>
  <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
  <label>Challenge</label>
  <select name="challenge">
    <?php foreach ($flags as $id => $meta): ?>
      <option value="<?= h($id) ?>"><?= h($meta['name']) ?></option>
    <?php endforeach; ?>
  </select>
  <label>Flag / answer</label>
  <input name="flag" maxlength="200" autocomplete="off">
  <button type="submit">Check</button>
</form>

<p style="color:#666">The checker stores only bcrypt hashes, uses prepared SQLite
statements, CSRF tokens, an API key and per-IP rate limiting.</p>
</body>
</html>
