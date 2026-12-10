<?php
declare(strict_types=1);
require __DIR__ . '/../bootstrap/app.php';

if (PHP_SAPI !== 'cli' || count($argv) !== 3 || $argv[2] !== 'RESET-nexora_db') {
    fwrite(STDERR, "Usage: php scripts/reset-lab.php /path/to/mysql-admin.cnf RESET-nexora_db\n");
    exit(2);
}
$credentials = realpath($argv[1]);
if (!$credentials || !is_file($credentials) || env('DB_DATABASE','nexora_db') !== 'nexora_db') {
    fwrite(STDERR, "Reset requires a MySQL option file and the dedicated nexora_db database.\n");
    exit(2);
}
$base = [env('MYSQL_CLIENT','mysql'),'--defaults-file='.$credentials,'--batch','--skip-column-names'];
function runResetCommand(array $command, $stdin, bool $capture = false): string {
    $streams = [];
    $process = proc_open($command, [0=>$stdin,1=>$capture?['pipe','w']:STDOUT,2=>STDERR], $streams, ROOT);
    if (!is_resource($process)) { throw new RuntimeException('Unable to start the database utility.'); }
    $output = '';
    if ($capture) {
        $output = stream_get_contents($streams[1]) ?: '';
        fclose($streams[1]);
    }
    if (proc_close($process) !== 0) { throw new RuntimeException('The database utility exited with an error.'); }
    return trim($output);
}
try {
    $expected = (string) scalar('SELECT @@server_uuid');
    $target = runResetCommand(array_merge($base,['--database=nexora_db','--execute=SELECT @@server_uuid']), STDIN, true);
    if ($target !== $expected) { throw new RuntimeException('The administrative connection points to a different MySQL server.'); }
    echo "Type RESET-nexora_db to replace the configured Nexora dataset: ";
    if (trim((string)fgets(STDIN)) !== 'RESET-nexora_db') { exit(2); }
    foreach (['reset','schema','seed'] as $script) {
        runResetCommand($base, ['file',ROOT . '/database/' . $script . '.sql','r']);
    }
    runResetCommand([PHP_BINARY,ROOT . '/scripts/seed-database.php'], STDIN);
} catch (Throwable $error) {
    fwrite(STDERR,$error->getMessage().PHP_EOL);
    exit(1);
}
