<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit(1);
umask(0077);
$store = dirname(__DIR__).'/storage';
if (!is_dir($store) && !mkdir($store,0700)) exit(1);
if (is_file("$store/admin.hash") && ($argv[1] ?? '') !== '--reset') {
    fwrite(STDERR, "Account exists. Use --reset only to rotate its password.\n");
    exit(1);
}
$password = bin2hex(random_bytes(16));
if (!file_put_contents("$store/admin.hash",password_hash($password,PASSWORD_DEFAULT),LOCK_EX)
    || !file_put_contents("$store/first-login.txt",$password.PHP_EOL,LOCK_EX)) exit(1);
echo "Admin password saved to storage/first-login.txt. Save it privately before first login.\n";
