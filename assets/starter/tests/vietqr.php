<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli') exit(1);
use Phung\VietQr;
require dirname(__DIR__).'/src/VietQr.php';

function checkQr(bool $ok): void {
    if(!$ok) throw new RuntimeException('VietQR test failed.');
}
foreach(VietQr::banks() as $bank) {
    foreach([$bank['short_name'],$bank['code'],$bank['bin'],...($bank['alias']??[])] as $id)
        if($id!=='IBK Bank') checkQr(VietQr::bank(strtolower($id))['bin']===$bank['bin']);
}
$data=['acc'=>'0012345678','bank'=>'LPBank','amount'=>100000,'des'=>'DH1 & DH2 + #5',
    'template'=>'compact','showinfo'=>true,'fullacc'=>true,'holder'=>'TIEM SACH','store'=>'Cửa hàng A & B'];
$qr=VietQr::build($data);
foreach(['image'=>'false','download'=>'true'] as $key=>$download) {
    $url=$qr[$key];
    checkQr(str_starts_with($url,'https://vietqr.app/img?') && str_contains($url,'DH1%20%26%20DH2%20%2B%20%235'));
    parse_str(parse_url($url,PHP_URL_QUERY),$p);
    checkQr(count($p)===10 && $p['bank']==='970449' && $p['acc']===$data['acc'] && $p['store']===$data['store']);
    checkQr($p['amount']==='100000' && $p['showinfo']==='true' && $p['fullacc']==='true' && $p['download']===$download);
}
foreach(['','compact','standee','qronly'] as $style) {
    $url=VietQr::build(['bank'=>'OCB','acc'=>'VQRQ12345678','amount'=>null,'template'=>$style])['image'];
    checkQr(!str_contains($url,'amount=') && !str_contains($url,'template=&'));
}
foreach([['amount'=>0],['amount'=>-1],['amount'=>1.1],['amount'=>'10,000'],['bank'=>'unknown'],['bank'=>'IBK Bank'],
    ['acc'=>123],['acc'=>'00&des=1'],['template'=>'x'],['holder'=>'Tên'],['showinfo'=>false],
    ['des'=>"a\nb"],['unknown'=>'field']] as $bad) {
    try { VietQr::build($bad+$data); }
    catch(InvalidArgumentException) { continue; }
    throw new RuntimeException('Invalid data accepted.');
}
checkQr(VietQr::afterSignup(dirname(__DIR__).'/config')===[]);
echo "PASS VietQR banks, aliases, URL encoding, templates, amounts, validation\n";
