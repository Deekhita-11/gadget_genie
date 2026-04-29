<?php
$file = 'c:/xampp/htdocs/smart_gadget_finder/phone_recommend.php';
$content = file_get_contents($file);

$pattern = '/\/\/ ─── Phone Database ──────────────────────────────────────────────\s*\$phones.*?\];/s';
$replacement = <<<EOD
// ─── Phone Database (MySQL) ────────────────────────────────────────
require_once 'db.php';
\$phones = [];
\$res_phones = mysqli_query(\$conn, "SELECT * FROM phones");
if (\$res_phones) {
    while (\$row = mysqli_fetch_assoc(\$res_phones)) {
        \$row['tags'] = array_map('trim', explode(',', \$row['tags']));
        \$phones[] = \$row;
    }
}
EOD;

$new_content = preg_replace($pattern, $replacement, $content);
file_put_contents($file, $new_content);
echo "Updated phone_recommend.php\n";
?>
