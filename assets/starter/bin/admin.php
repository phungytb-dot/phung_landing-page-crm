<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit(1);
require_once dirname(__DIR__).'/src/identity.php';
umask(0077);
$store = dirname(__DIR__).'/storage';
if (!is_dir($store) && !mkdir($store,0700)) exit(1);
$existing=is_file("$store/admin.hash");
if (($argv[1]??'')==='--reset-2fa' && PHP_SAPI==='cli' && $existing) {
    require_once dirname(__DIR__).'/vendor/autoload.php';
    (new \Phung\SecondFactor($store))->reset();
    echo "Two-factor authentication reset. Re-enroll from Settings.\n";
    exit;
}
$reset=false;
$emailArg=null;
foreach (array_slice($argv,1) as $arg) {
    if ($arg==='--reset') $reset=true;
    elseif (str_starts_with($arg,'--email=')) $emailArg=substr($arg,8);
    else { fwrite(STDERR,"Usage: php bin/admin.php [--email=address] [--reset]\n"); exit(1); }
}
if ($existing && !$reset && $emailArg===null) {
    fwrite(STDERR,"Account exists. Use --email=address to change only the email, --reset to rotate the password.\n");
    exit(1);
}
$storedEmail=adminEmail(@file_get_contents("$store/admin.email"));
$email=adminEmail($emailArg ?? ($storedEmail ?: 'admin@example.com'));
if ($email==='') { fwrite(STDERR,"Invalid admin email.\n"); exit(1); }
if (!file_put_contents("$store/admin.email",$email.PHP_EOL,LOCK_EX)) exit(1);
echo "Admin email saved to storage/admin.email\n";
if (!$existing || $reset) {
    $password=bin2hex(random_bytes(16));
    if (!file_put_contents("$store/admin.hash",password_hash($password,PASSWORD_DEFAULT),LOCK_EX)
        || !file_put_contents("$store/first-login.txt",$password.PHP_EOL,LOCK_EX)) exit(1);
    echo "Admin password saved to storage/first-login.txt. Save it privately before first login.\n";
} else {
    echo "Existing password preserved.\n";
}
