<?php
// VulnStore marketing app: public campaign pages + weak-credential admin panel.
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$dataFile = __DIR__ . '/data/campaigns.json';
$campaigns = json_decode(file_get_contents($dataFile), true);
$MM_TOKEN = 'demo-mm-token';

function admin_logged_in() {
    return (($_COOKIE['mm_token'] ?? '') === 'demo-mm-token');
}
function redirect($to) {
    header('Location: ' . $to);
    exit;
}

if ($path === '/admin/login') {
    $error = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $u = $_POST['username'] ?? '';
        $p = $_POST['password'] ?? '';
        if ($u === 'admin' && $p === 'admin') {
            setcookie('mm_token', 'demo-mm-token', time() + 86400, '/');
            redirect('/admin');
        }
        $error = 'Invalid credentials';
    }
    ?>
    <!doctype html><html><head><title>Marketing Manager - Login</title></head><body>
    <h1>Marketing Manager Login</h1>
    <p style="color:red"><?= htmlspecialchars($error) ?></p>
    <form method="post">
      <label>Username</label><input name="username"><br>
      <label>Password</label><input name="password" type="password"><br>
      <button>Login</button>
    </form></body></html>
    <?php
    exit;
}

if (preg_match('#^/admin/?$#', $path)) {
    if (!admin_logged_in()) redirect('/admin/login');
    ?>
    <!doctype html><html><head><title>Marketing Manager - Dashboard</title></head><body>
    <h1>Marketing Manager Dashboard</h1>
    <?php if (isset($_GET['updated'])): ?><p>Campaign has been updated</p><?php endif; ?>
    <table border="1" cellpadding="6">
      <tr><th>Campaign Name</th><th>Date Started</th><th>Actions</th></tr>
      <?php foreach ($campaigns as $c): ?>
        <tr>
          <td><?= htmlspecialchars($c['name']) ?></td>
          <td><?= htmlspecialchars($c['date']) ?></td>
          <td><a href="/admin/<?= $c['hash'] ?>">Edit</a></td>
        </tr>
      <?php endforeach; ?>
    </table>
    </body></html>
    <?php
    exit;
}

if (preg_match('#^/admin/([a-f0-9]{32})$#', $path, $m)) {
    if (!admin_logged_in()) redirect('/admin/login');
    $hash = $m[1];
    $campaign = null;
    foreach ($campaigns as $c) {
        if ($c['hash'] === $hash) $campaign = $c;
    }
    if (!$campaign) { http_response_code(404); echo 'Campaign not found'; exit; }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $newName = $_POST['name'] ?? $campaign['name'];
        $newCode = $_POST['code'] ?? '';
        // Intentional vulnerability: attacker-controlled PHP is written to
        // a file that is later included by the public campaign route.
        file_put_contents(__DIR__ . '/data/' . $hash . '.php', $newCode);
        foreach ($campaigns as &$c) {
            if ($c['hash'] === $hash) $c['name'] = $newName;
        }
        unset($c);
        file_put_contents($dataFile, json_encode($campaigns, JSON_PRETTY_PRINT));
        redirect('/admin?updated=1');
    }

    $code = htmlspecialchars(file_get_contents(__DIR__ . '/data/' . $hash . '.php'), ENT_QUOTES, 'UTF-8');
    ?>
    <!doctype html><html><head><title>Marketing Manager - Campaign</title></head><body>
    <h1>Edit Campaign</h1>
    <form method="post">
      <label>Campaign Name</label>
      <input name="name" value="<?= htmlspecialchars($campaign['name']) ?>"><br>
      <label>Code</label><br>
      <textarea name="code" rows="20" cols="100"><?= $code ?></textarea><br>
      <button>Save</button>
    </form>
    <p><a href="/<?= $hash ?>">View public campaign</a></p>
    </body></html>
    <?php
    exit;
}

if (preg_match('#^/([a-f0-9]{32})$#', $path, $m)) {
    $file = __DIR__ . '/data/' . $m[1] . '.php';
    if (!file_exists($file)) { http_response_code(404); echo 'Campaign not found'; exit; }
    include $file;
    exit;
}

// Home: public campaign list. `error` is reflected without encoding (XSS).
$error = $_GET['error'] ?? '';
?>
<!doctype html><html><head><title>Marketing Manager - Active Campaigns</title></head><body>
<h1>Marketing Manager Campaigns</h1>
<?php if ($error !== ''): ?>
  <div class="alert"><p><?= $error ?></p></div>
<?php endif; ?>
<table border="1" cellpadding="6">
  <tr><th>Campaign Name</th><th>Date Started</th><th>View</th></tr>
  <?php foreach ($campaigns as $c): ?>
    <tr>
      <td><?= htmlspecialchars($c['name']) ?></td>
      <td><?= htmlspecialchars($c['date']) ?></td>
      <td><a href="/<?= $c['hash'] ?>">View</a></td>
    </tr>
  <?php endforeach; ?>
</table>
</body></html>
