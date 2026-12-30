<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') exit(1);
function stop(string $why): never { fwrite(STDERR,$why.PHP_EOL); exit(1); }
if (PHP_VERSION_ID<80300 || PHP_VERSION_ID>=90000) stop('Use PHP 8.3 or later in the 8.x series.');
foreach (['pdo_sqlite','mbstring','session'] as $ext) if (!extension_loaded($ext)) stop("Enable PHP extension $ext in the CLI php.ini.");
$assets=dirname(__DIR__).'/assets';
$zip=$assets.'/vendor.zip';
if (!hash_equals(trim(file_get_contents($assets.'/vendor.sha256')),hash_file('sha256',$zip))) stop('The bundled vendor archive is damaged. Extract the original skill again.');
if (!class_exists('ZipArchive')) stop('Enable extension=zip in the CLI php.ini or follow references/workflow.md for Composer.');
if (!function_exists('imagewebp')) echo "Optional: enable GD with WebP for image uploads. HTTPS images still work.\n";
if (!extension_loaded('openssl')) echo "Optional: enable OpenSSL for SMTP.\n";
if (($argv[1]??'')==='--check') {echo "OK PHP ".PHP_VERSION." / SQLite / mbstring / session / ZIP\n"; exit;}
if (!in_array($argc,[2,3],true) || trim($argv[1])==='' || ($argc===3 && !str_starts_with($argv[2],'--email=')))
    stop('Usage: php create.php NEW_DIRECTORY [--email=address]');
$loginEmail=$argc===3 ? trim(substr($argv[2],8)) : 'admin@example.com';
if (strlen($loginEmail)>254 || !filter_var($loginEmail,FILTER_VALIDATE_EMAIL)) stop('Invalid admin email.');
$target=$argv[1];
if (file_exists($target) || is_link($target)) stop('Destination already exists. Choose a new directory. Nothing overwritten.');
$parent=realpath(dirname($target));
if (!$parent || !is_writable($parent)) stop('Choose a writable existing parent directory.');
$skillRoot=realpath(dirname(__DIR__));
if (str_starts_with($parent.DIRECTORY_SEPARATOR,$skillRoot.DIRECTORY_SEPARATOR)) stop('Choose a destination outside the skill folder.');
umask(0077);
$archive=new ZipArchive();
if ($archive->open($zip)!==true) stop('Cannot read vendor.zip');
for ($i=0;$i<$archive->numFiles;$i++) {
    $path=$archive->getNameIndex($i);
    if (!str_starts_with($path,'vendor/') || str_contains($path,'..') || strpbrk($path,"\\:")!==false) stop('Unexpected archive path.');
}
if (!mkdir($target,0700)) stop('Cannot create destination');
$target=realpath($target);
$source=realpath($assets.'/starter');
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($source,FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::SELF_FIRST) as $entry) {
    $out=$target.substr($entry->getPathname(),strlen($source));
    if ($entry->isLink() || !($entry->isDir()?mkdir($out,0700):copy($entry->getPathname(),$out))) stop("Could not copy $out");
}
if (!$archive->extractTo($target)) stop('Extraction failed. Check disk space and permissions.');
$archive->close();
require $target.'/vendor/autoload.php';
$argv=[$target.'/bin/admin.php','--email='.$loginEmail];
require $target.'/bin/admin.php';
echo "Project ready: $target\nRun inside the new directory:\nphp -S 127.0.0.1:8080 -t public public/index.php\nOpen http://127.0.0.1:8080/ and /admin\n";
