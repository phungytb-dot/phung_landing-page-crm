<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') exit(1);
$root=dirname(__DIR__);
$dir=$root.'/storage';
$failed=0;
function checkPart(bool $ok,string $title,string $help,bool $required=true): void {
    global $failed;
    if(!$ok && $required) $failed++;
    echo ($ok?'[OK] ':($required?'[THIẾU] ':'[LƯU Ý] ')).$title.($ok?'':" · $help").PHP_EOL;
}
checkPart(PHP_VERSION_ID>=80300 && PHP_VERSION_ID<90000,'PHP 8.3+ dòng 8.x','Kiểm tra phiên bản PHP CLI.');
foreach(['pdo_sqlite','mbstring','session'] as $ext) checkPart(extension_loaded($ext),$ext,"Bật $ext trong php.ini.");
foreach(['vendor/autoload.php','public/app.css','public/alpine.js','public/sortable.js','public/builder.js','public/setup.js','config/site.json','config/presets.json'] as $file)
    checkPart(is_readable($root.'/'.$file),$file,'Kiểm tra gói đã giải nén và các thư viện.');
checkPart(is_dir($dir)&&is_writable($dir),'Thư mục storage','Khởi tạo tài khoản và cấp quyền ghi cho PHP.');
checkPart(is_file($dir.'/admin.email')&&is_file($dir.'/admin.hash'),'Tệp tài khoản quản trị','Chạy php bin/admin.php --email=dia-chi-rieng hoặc hoàn tất đăng nhập lần đầu trên demo.');
checkPart(!is_file($dir.'/first-login.txt'),'Hoàn tất đăng nhập lần đầu','Lưu mật khẩu riêng, đăng nhập và kiểm tra lại.',false);
checkPart(extension_loaded('openssl'),'OpenSSL cho SMTP','Bật OpenSSL nếu dùng thư.',false);
checkPart(function_exists('imagewebp'),'GD với WebP','Dùng ảnh HTTPS hoặc bật GD hỗ trợ WebP.',false);
$media=$root.'/public/media';
checkPart(is_writable(is_dir($media)?$media:$root.'/public'),'Quyền ghi ảnh','Tạo public/media và cấp quyền ghi riêng nếu tải ảnh.',false);
checkPart((bool)glob($dir.'/backups/*.sqlite'),'Có tệp sao lưu CRM','Sau lần mở trang đầu, chạy php bin/maintenance.php backup và thử restore-copy.',false);
echo "Chỉ kiểm tra trên PHP dòng lệnh. Kiểm tra riêng tài khoản máy chủ web, HTTPS, cấu hình public, thư thực tế và dữ liệu trong mục Bắt đầu.\n";
exit($failed?1:0);
