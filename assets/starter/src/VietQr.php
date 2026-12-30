<?php
declare(strict_types=1);
namespace Phung;

use InvalidArgumentException;

/** Build a transfer request locally. No bank or payment-status lookup. */
final class VietQr {
    public static function banks(): array {
        return json_decode(file_get_contents(dirname(__DIR__).'/config/vietqr-banks.json'),true,8,JSON_THROW_ON_ERROR);
    }

    public static function bank(string $id): array {
        $found=[];
        foreach(self::banks() as $row) {
            foreach([$row['bin'],$row['code'],$row['short_name'],...($row['alias']??[])] as $key) {
                if(strcasecmp(trim($id),$key)===0) $found[$row['bin']]=$row;
            }
        }
        if(count($found)>1) throw new InvalidArgumentException('Tên ngân hàng trùng nhiều chi nhánh. Chọn đúng mã hoặc BIN.');
        if(!$found) throw new InvalidArgumentException('Kiểm tra mã ngân hàng hoặc dùng BIN trong danh sách VietQR.');
        return reset($found);
    }

    public static function read(string $path): array {
        $raw=@file_get_contents($path);
        if($raw===false) throw new InvalidArgumentException('Chưa đọc được storage/vietqr.json.');
        $config=json_decode($raw,true,4,JSON_THROW_ON_ERROR);
        if(!is_array($config) || !is_bool($config['enabled']??null))
            throw new InvalidArgumentException('Cấu hình VietQR cần enabled là true hoặc false.');
        return $config;
    }

    public static function build(array $config): array {
        $keys=['enabled','bank','acc','amount','des','template','showinfo','fullacc','holder','store'];
        if(array_diff(array_keys($config),$keys)) throw new InvalidArgumentException('Cấu hình có trường ngoài mẫu VietQR.');
        $config+=['template'=>'','showinfo'=>false,'fullacc'=>false,'des'=>'','holder'=>'','store'=>''];
        foreach(['acc','bank','des','template','holder','store'] as $key) {
            if(!is_string($config[$key]??null) || preg_match('/[\x00-\x1f\x7f]/',$config[$key]))
                throw new InvalidArgumentException("Trường $key phải là chuỗi một dòng.");
            $config[$key]=trim($config[$key]);
        }
        if(!preg_match('/^[a-zA-Z0-9]+$/D',$config['acc']))
            throw new InvalidArgumentException('Nhập số tài khoản hoặc VA dạng chuỗi chữ và số, giữ số 0 ở đầu.');
        if(!array_key_exists('amount',$config) || ($config['amount']!==null && (!is_int($config['amount']) || $config['amount']<1)))
            throw new InvalidArgumentException('Dùng số nguyên VND dương hoặc null nếu khách tự nhập số tiền.');
        if(!in_array($config['template'],['','compact','qronly','standee'],true))
            throw new InvalidArgumentException('Mẫu ảnh VietQR không hợp lệ.');
        if(!is_bool($config['showinfo']) || !is_bool($config['fullacc']) || ($config['fullacc']&&!$config['showinfo']))
            throw new InvalidArgumentException('Dùng true hoặc false. Chỉ bật fullacc khi đã bật showinfo.');
        if(preg_match('/[^\x20-\x7e]/',$config['holder']))
            throw new InvalidArgumentException('Nhập tên chủ tài khoản không dấu.');
        $bank=self::bank($config['bank']);
        $params=['acc'=>$config['acc'],'bank'=>$bank['bin'],'amount'=>$config['amount'],'des'=>$config['des'],
            'template'=>$config['template'],'showinfo'=>$config['showinfo']?'true':'false',
            'fullacc'=>$config['fullacc']?'true':'false','holder'=>$config['holder'],'store'=>$config['store']];
        $params=array_filter($params,static fn($v)=>$v!==null && $v!=='');
        $url='https://vietqr.app/img?'.http_build_query($params,'','&',PHP_QUERY_RFC3986);
        return ['image'=>$url.'&download=false','download'=>$url.'&download=true',
            'bank'=>$bank['short_name'].' · '.$bank['bin'],'account'=>$config['acc'],'holder'=>$config['holder'],
            'amount'=>$config['amount']===null?'Tự nhập số tiền':number_format($config['amount'],0,',','.').' ₫',
            'memo'=>$config['des']];
    }

    public static function afterSignup(string $store): array {
        $path=$store.'/vietqr.json';
        if(!is_file($path)) return [];
        try {
            $config=self::read($path);
            return $config['enabled']?['vietqr'=>self::build($config)]:[];
        } catch(\Throwable) {
            // Registration already succeeded. Do not leak a recipient or block CRM on configuration errors.
            error_log('VietQR disabled for this response. Run php bin/vietqr.php --check.');
            return [];
        }
    }
}
