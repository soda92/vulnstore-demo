<?php
require __DIR__ . '/../includes/functions.php';
require_login();

$conn = db();
$user = current_user();
$uid = (int)$user['id'];
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['delete_address_id'])) {
        // Intentional IDOR: no ownership check on delete.
        $id = (int)$_POST['delete_address_id'];
        $conn->query("DELETE FROM addresses WHERE id = $id");
        header('Location: /account/addressbook.php');
        exit;
    }
    if (isset($_POST['new_address_fname'])) {
        $st = $conn->prepare('INSERT INTO addresses (user_id,title,fname,lname,line1,line2,line3,state,zipcode) VALUES (?,?,?,?,?,?,?,?,?)');
        $title = $_POST['new_address_title'] ?? 'Mr';
        $fname = $_POST['new_address_fname'] ?? '';
        $lname = $_POST['new_address_lname'] ?? '';
        $l1 = $_POST['new_address_line1'] ?? '';
        $l2 = $_POST['new_address_line2'] ?? '';
        $l3 = $_POST['new_address_line3'] ?? '';
        $state = $_POST['new_address_state'] ?? '';
        $zip = $_POST['new_address_zipcode'] ?? '';
        $st->bind_param('issssssss', $uid, $title, $fname, $lname, $l1, $l2, $l3, $state, $zip);
        $st->execute();
        header('Location: /account/addressbook.php');
        exit;
    }
}

$addresses = $conn->query("SELECT * FROM addresses WHERE user_id = $uid");
$page_title = 'Address Book';
include __DIR__ . '/../includes/header.php';
?>
<h1>Address Book</h1>
<?php while ($a = $addresses->fetch_assoc()): ?>
  <div>
    <strong><?= h($a['title'] . ' ' . $a['fname'] . ' ' . $a['lname']) ?></strong><br>
    <?= h($a['line1']) ?> <?= h($a['state']) ?> <?= h($a['zipcode']) ?>
    <form method="post" style="display:inline">
      <input type="hidden" name="delete_address_id" value="<?= (int)$a['id'] ?>">
      <button>Delete</button>
    </form>
  </div>
  <hr>
<?php endwhile; ?>

<h2>Add Address</h2>
<form method="post">
  <label>Title</label>
  <select name="new_address_title"><option>Mr</option><option>Ms</option><option>Mrs</option><option>Dr</option></select><br>
  <label>First name</label><input name="new_address_fname"><br>
  <label>Last name</label><input name="new_address_lname"><br>
  <label>Address</label><input name="new_address_line1"><br>
  <label>Line 2</label><input name="new_address_line2"><br>
  <label>Line 3</label><input name="new_address_line3"><br>
  <label>State</label><input name="new_address_state"><br>
  <label>Zip</label><input name="new_address_zipcode"><br>
  <button>Add Address</button>
</form>
</body></html>
