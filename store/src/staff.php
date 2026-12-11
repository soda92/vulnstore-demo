<?php
require __DIR__ . '/includes/functions.php';
require_login();

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['timesheet'])) {
    $tmp = $_FILES['timesheet']['tmp_name'];
    $name = $_FILES['timesheet']['name'] ?? '';

    if (!preg_match('/\.xlsx$/i', $name)) {
        $msg = 'XLSX files only!';
    } else {
        // XLSX is a ZIP. PharData reads it without the zip extension.
        $zipPath = tempnam(sys_get_temp_dir(), 'xlsx_') . '.zip';
        if (!copy($tmp, $zipPath)) {
            $msg = 'Spreadsheet is invalid format 1';
        } else {
            try {
                $phar = new PharData($zipPath);
                // Intentional blind XXE: external entities and DTDs are enabled.
                libxml_disable_entity_loader(false);
                foreach (['xl/workbook.xml', 'xl/worksheets/sheet1.xml', 'xl/sharedStrings.xml'] as $entry) {
                    if (isset($phar[$entry])) {
                        $xml = $phar[$entry]->getContent();
                        @simplexml_load_string($xml, 'SimpleXMLElement', LIBXML_NOENT | LIBXML_DTDLOAD);
                    }
                }
                $msg = 'Your timesheet has been uploaded successfully';
            } catch (Exception $e) {
                $msg = 'Spreadsheet is invalid format 1';
            }
            @unlink($zipPath);
        }
    }
}

$page_title = 'Staff Timesheets';
include __DIR__ . '/includes/header.php';
?>
<h1>Timesheet Upload</h1>
<p><strong>Staff Members Only!</strong></p>
<p style="color:green"><?= h($msg) ?></p>
<form method="post" enctype="multipart/form-data">
  <label>Staff Member</label><br>
  <select name="staff_user">
    <option value="1">Ben</option>
    <option value="2">Adam</option>
  </select><br>
  <label>Timesheet (xlsx only)</label><br>
  <input type="file" name="timesheet"><br>
  <button>Upload Timesheet</button>
</form>
</body></html>
