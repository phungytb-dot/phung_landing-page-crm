<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') exit(1);
umask(0077);
$root=dirname(__DIR__);
require $root.'/vendor/autoload.php';
require $root.'/src/db.php';
$store=$root.'/storage';
$command=$argv[1]??'';
function failJob(string $why): never {fwrite(STDERR,$why.PHP_EOL);exit(1);}
function checkedFile(string $path): void {
    if(!is_file($path)) failJob('Snapshot not found');
    $snap=new PDO('sqlite:'.$path,null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    if($snap->query('PRAGMA integrity_check')->fetchColumn()!=='ok') failJob('Integrity check failed');
    $snap->query('SELECT id,phone FROM leads LIMIT 1');
    $snap->query('SELECT id,body FROM editions LIMIT 1');
}
if ($command==='restore-copy'){
    $source=$argv[2]??'';
    checkedFile($source);
    $dest=$store.'/restored-'.bin2hex(random_bytes(5)).'.sqlite';
    if(!copy($source,$dest)) failJob('Copy failed');
    checkedFile($dest);
    echo "Verified copy: $dest\n";
    exit;
}
if(!is_file($store.'/database.sqlite')) failJob('Start the site first.');
$db=database($store.'/database.sqlite');
if($command==='backup'){
    if(!is_dir($store.'/backups') && !mkdir($store.'/backups',0700)) failJob('Cannot create backup directory');
    $path=$store.'/backups/'.gmdate('Ymd-His').'-'.bin2hex(random_bytes(4)).'.sqlite';
    $db->exec('VACUUM INTO '.$db->quote($path));
    checkedFile($path);
    echo "Verified snapshot: $path\n";
    exit;
}
if ($command==='retry-mail') {
    $lock=fopen($store.'/retry.lock','c');
    if(!$lock || !flock($lock,LOCK_EX|LOCK_NB)) failJob('Job already running');
    if(!(int)$db->query('SELECT enabled FROM smtp_settings WHERE id=1')->fetchColumn()) exit("Notifications disabled\n");
    require $root.'/src/SmtpService.php';
    $twig=new Twig\Environment(new Twig\Loader\FilesystemLoader($root.'/resources'),['autoescape'=>'html']);
    $twig->addGlobal('site',(new Phung\Content($db))->published());
    $smtp=new SmtpService($db,$twig,$store);
    $db->exec("DELETE FROM retries WHERE lead_id NOT IN (SELECT id FROM leads WHERE deleted_at IS NULL)");
    $rows=$db->query("SELECT lead_id,attempt FROM retries WHERE attempt<3 AND next_at<=CURRENT_TIMESTAMP ORDER BY next_at LIMIT 10")->fetchAll();
    $count=0;
    foreach ($rows as $row) {
        $id=(int)$row['lead_id'];
        if($smtp->send($id)){
            query($db,'DELETE FROM retries WHERE lead_id=?',[$id]);
            $count++;
        } else {
            $delay=[15,60,240][(int)$row['attempt']];
            query($db,"UPDATE retries SET attempt=attempt+1,next_at=datetime('now',?) WHERE lead_id=?",["+$delay minutes",$id]);
        }
    }
    echo "Accepted $count / ".count($rows).PHP_EOL;
    exit;
}
failJob('Usage: php bin/maintenance.php backup | restore-copy FILE | retry-mail');
