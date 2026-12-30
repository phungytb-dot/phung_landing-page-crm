<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli') exit(1);
umask(0077);
$root=dirname(__DIR__);
require $root.'/vendor/autoload.php';
require $root.'/src/db.php';
$command=$argv[1]??'';
if(!in_array($command,['--check','--draft','--template','--examples'],true)){
    fwrite(STDERR,"php bin/brief.php --template | --examples | --check FILE | --draft FILE\n");
    exit(1);
}
try {
    $live=$command==='--draft';
    if($live && !is_dir($root.'/storage')) throw new InvalidArgumentException('Khởi tạo quản trị viên trước.');
    $db=database($live?$root.'/storage/database.sqlite':':memory:');
    $content=new Phung\Content($db);
    $brief=new Phung\Brief($db,$content);
    if($command==='--template'||$command==='--examples'){
        $out=$command==='--template'?array_fill_keys(array_keys($brief->fields()),''):$brief->examples();
        echo json_encode($out,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR).PHP_EOL;
        exit;
    }
    $path=$argv[2]??'';
    if(!is_file($path)||!is_readable($path)||filesize($path)>65536) throw new InvalidArgumentException('Cần một phiếu JSON đọc được, tối đa 64 KB.');
    $data=json_decode(preg_replace('/^\xEF\xBB\xBF/','',file_get_contents($path)),true,5,JSON_THROW_ON_ERROR);
    if(!is_array($data)) throw new InvalidArgumentException('Phiếu không hợp lệ.');
    $draft=$brief->draft($data);
    if($live) {
        $editor=$content->editor();
        if($editor['hasDraft'] || $brief->state()['version']>0) throw new InvalidArgumentException('Đã có phiếu hoặc nháp. Mở /admin?tab=setup để kiểm tra trước khi thay.');
        $brief->persist($data,[],0,0);
        $content->save($draft,false,$editor['revision']);
        echo "Đã tạo nháp. Xem /admin/preview sau khi đăng nhập. Trang công khai vẫn giữ nguyên.\n";
    } else echo "OK · Phiếu đủ thông tin để tạo nháp.\n";
} catch(JsonException|InvalidArgumentException $e) {
    fwrite(STDERR,$e->getMessage().PHP_EOL);
    exit(1);
}
