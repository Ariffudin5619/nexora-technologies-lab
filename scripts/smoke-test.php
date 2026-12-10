<?php
declare(strict_types=1);
require __DIR__ . '/../bootstrap/app.php';
if (PHP_SAPI !== 'cli') { exit(1); }
$database = scalar('SELECT DATABASE()');
if ($database !== 'nexora_db') { throw new RuntimeException('Unexpected database name.'); }
$accounts=(int)scalar('SELECT COUNT(*) FROM users');
if (($argv[1]??'')==='--account-count') { echo $accounts.PHP_EOL; exit; }
if ($accounts<7 || (int)scalar('SELECT COUNT(*) FROM products')<1) {
    throw new RuntimeException('The seed dataset is missing.');
}
$unlinked=(int)scalar('SELECT COUNT(*) FROM orders o LEFT JOIN customers c ON c.id=o.customer_id WHERE c.id IS NULL');
if ($unlinked) { throw new RuntimeException('The dataset contains orders with missing owners.'); }
foreach (['bootstrap.min.css','chart.umd.js'] as $asset) {
    if (!is_file(ROOT . '/public/assets/vendor/'.$asset)) { throw new RuntimeException('Missing offline asset '.$asset); }
}
echo "Database $database is reachable. $accounts accounts. Seed relationships and local assets verified.\n";
