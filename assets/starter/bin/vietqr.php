<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli') exit(1);
use Phung\VietQr;
require dirname(__DIR__).'/src/VietQr.php';

try {
    $cmd=$argv[1]??'';
    if($cmd==='--banks') {
        foreach(VietQr::banks() as $b) {
            echo implode("\t",[$b['bin'],$b['code'],$b['short_name'],implode(', ',$b['alias']??[]),
                $b['supported']?'supported=true':'supported=false']).PHP_EOL;
        }
        exit;
    }
    if(!in_array($cmd,['--check','--url','--download'],true))
        throw new InvalidArgumentException('php bin/vietqr.php --banks | --check | --url | --download');
    $config=VietQr::read(dirname(__DIR__).'/storage/vietqr.json');
    $qr=VietQr::build($config);
    if($cmd==='--check') {
        echo 'Cấu hình hợp lệ về định dạng. QR sau đăng ký '.($config['enabled']?'đang bật':'đang tắt').'.'.PHP_EOL;
        echo 'Chưa xác minh tài khoản. Kiểm tra người nhận và số tiền trong ứng dụng ngân hàng.'.PHP_EOL;
    } else {
        echo $qr[$cmd==='--url'?'image':'download'].PHP_EOL;
    }
} catch(InvalidArgumentException|JsonException $e) {
    fwrite(STDERR,$e->getMessage().PHP_EOL);
    exit(1);
}
