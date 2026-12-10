<?php
declare(strict_types=1);
require __DIR__ . '/../bootstrap/app.php';
if (PHP_SAPI !== 'cli' || env('APP_ENV') !== 'development' || count($argv) !== 2 ||
    !preg_match('/\A(customer|employee|hr|finance|it|manager|admin)@nexora\.example\z/D',$argv[1])) {
    fwrite(STDERR,"Usage for development demo accounts: php scripts/recover-account.php <demo-email>\n");
    exit(1);
}
$password = bin2hex(random_bytes(16));
$account = row('SELECT id FROM users WHERE email=?',[$argv[1]]);
if (!$account) { fwrite(STDERR,"Demo account does not exist.\n"); exit(1); }
query('UPDATE users SET password_hash=? WHERE id=?',[password_hash($password,PASSWORD_DEFAULT),$account['id']]);
audit('demo_recovery','account','password_change','success',(int)$account['id']);
echo $argv[1].' '.$password.PHP_EOL;
