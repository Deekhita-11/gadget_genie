<?php
$file = 'c:/xampp/htdocs/smart_gadget_finder/recommend.php';
$content = file_get_contents($file);

$pattern = '/\/\/ ─── Laptop Database \(curated recommendations\) ─────────────────────\s*\$laptops.*?\];/s';
$replacement = <<<EOD
// ─── Laptop Database (MySQL) ──────────────────────────────────────────
require_once 'db.php';
\$laptops = [];
\$res_laptops = mysqli_query(\$conn, "SELECT * FROM laptops");
if (\$res_laptops) {
    while (\$row = mysqli_fetch_assoc(\$res_laptops)) {
        \$row['tags'] = array_map('trim', explode(',', \$row['tags']));
        \$row['price_num'] = (int)\$row['price_num'];
        \$row['portable'] = (bool)\$row['portable'];
        \$laptops[] = \$row;
    }
}
EOD;

$new_content = preg_replace($pattern, $replacement, $content);
file_put_contents($file, $new_content);
echo "Updated recommend.php\n";
?>
