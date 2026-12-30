<?php
declare(strict_types=1);
use PHPMailer\PHPMailer\PHPMailer;
use Twig\Environment;

final class SmtpService
{
    public function __construct(private PDO $db, private Environment $twig, private string $store) {}

    private function config(): array {
        $row=$this->db->query('SELECT * FROM smtp_settings WHERE id=1')->fetch();
        return $row ?: [];
    }

    public function dashboard(): array {
        $cfg=$this->config();
        unset($cfg['sealed']);
        $history=$this->db->query('SELECT lead_id,success,created_at FROM smtp_events ORDER BY id DESC LIMIT 8')->fetchAll();
        return ['smtp'=>$cfg,'deliveries'=>$history];
    }

    private function key(bool $create): string {
        $path=$this->store.'/smtp.key';
        if ($create && !is_file($path)) {
            $handle=@fopen($path,'xb');
            if ($handle) {
                try { fwrite($handle,random_bytes(32)); }
                finally { fclose($handle); }
            }
        }
        $key=@file_get_contents($path);
        if ($key===false || strlen($key)!==32) throw new RuntimeException('SMTP key unavailable');
        return $key;
    }

    private function identity(array $cfg): string {
        return json_encode([$cfg['host'],(int)$cfg['port'],$cfg['mode'],$cfg['username']],JSON_THROW_ON_ERROR);
    }

    public function save(array $p): void {
        if (!extension_loaded('openssl')) throw new InvalidArgumentException('Cần bật OpenSSL trong PHP để dùng SMTP.');
        $data=[];
        foreach (['host','port','mode','username','sender','sender_name','recipient'] as $k) {
            $data[$k]=field($p,$k);
            if ($data[$k]==='' || strlen($data[$k])>254 || preg_match('/[\x00-\x1f\x7f]/',$data[$k]))
                throw new InvalidArgumentException('Kiểm tra các trường bắt buộc và ký tự xuống dòng.');
        }
        $data['host']=strtolower($data['host']);
        if (!filter_var($data['host'],FILTER_VALIDATE_DOMAIN,FILTER_FLAG_HOSTNAME) ||
            !preg_match('/^[0-9]{1,5}$/D',$data['port']) || (int)$data['port']<1 || (int)$data['port']>65535 ||
            !in_array($data['mode'],['starttls','smtps'],true))
            throw new InvalidArgumentException('Kiểm tra tên máy chủ, cổng và kiểu mã hóa.');
        foreach (['sender','recipient'] as $k)
            if (!filter_var($data[$k],FILTER_VALIDATE_EMAIL)) throw new InvalidArgumentException('Địa chỉ email không hợp lệ.');
        $secret=is_string($p['secret']??null)?$p['secret']:'';
        $old=$this->config();
        if ($secret==='') {
            if (!$old || $this->identity($old)!==$this->identity($data))
                throw new InvalidArgumentException('Nhập mật khẩu SMTP khi tạo hoặc đổi thông tin kết nối.');
            $sealed=$old['sealed'];
        } else {
            if (strlen($secret)>2048 || preg_match('/[\r\n\x00]/',$secret)) throw new InvalidArgumentException('Mật khẩu SMTP không hợp lệ.');
            $iv=random_bytes(12);
            $body=openssl_encrypt($secret,'aes-256-gcm',$this->key(true),OPENSSL_RAW_DATA,$iv,$tag,$this->identity($data));
            if ($body===false) throw new RuntimeException('Cannot protect SMTP secret');
            $sealed=base64_encode($iv.$tag.$body);
        }

        query($this->db,'INSERT OR REPLACE INTO smtp_settings(id,host,port,mode,username,sender,sender_name,recipient,sealed,enabled)
            VALUES(1,?,?,?,?,?,?,?,?,?)',[...array_values($data),$sealed,(int)(field($p,'enabled')==='1')]);
        if ($old && $old['recipient']!==$data['recipient']) $this->db->exec('DELETE FROM retries');
    }

    public function send(?int $leadId=null): bool {
        $ok=false;
        try {
            $cfg=$this->config();
            if (!$cfg || ($leadId!==null && !$cfg['enabled'])) return false;
            $bytes=base64_decode($cfg['sealed'],true);
            if (!$bytes || strlen($bytes)<29) throw new RuntimeException('Invalid SMTP settings');
            $pass=openssl_decrypt(substr($bytes,28),'aes-256-gcm',$this->key(false),OPENSSL_RAW_DATA,
                substr($bytes,0,12),substr($bytes,12,16),$this->identity($cfg));
            if ($pass===false) throw new RuntimeException('SMTP settings unreadable');
            $mail=new PHPMailer(true);
            $mail->isSMTP();
            $mail->CharSet=PHPMailer::CHARSET_UTF8;
            $mail->Timeout=6;
            $mail->getSMTPInstance()->Timelimit=8;
            $mail->Host=$cfg['host'];
            $mail->Port=(int)$cfg['port'];
            $mail->SMTPSecure=$cfg['mode']==='smtps'?PHPMailer::ENCRYPTION_SMTPS:PHPMailer::ENCRYPTION_STARTTLS;
            $mail->SMTPAuth=true;
            $mail->Username=$cfg['username'];
            $mail->Password=$pass;
            $mail->SMTPOptions=['ssl'=>['verify_peer'=>true,'verify_peer_name'=>true,'allow_self_signed'=>false]];
            $mail->setFrom($cfg['sender'],$cfg['sender_name']);
            $mail->addAddress($cfg['recipient']);
            $mail->Subject=$leadId===null?'Kiểm tra kết nối SMTP':"Đăng ký mới #$leadId";
            $mail->Body=$this->twig->render('notification.twig',['leadId'=>$leadId]);
            $ok=$mail->send();
        } catch (Throwable) {
            // Never expose provider responses or credentials in HTTP output or logs.
        }
        try {
            query($this->db,'INSERT INTO smtp_events(lead_id,success) VALUES(?,?)',[$leadId,(int)$ok]);
            if (!$ok && $leadId!==null) {
                query($this->db,"INSERT OR IGNORE INTO retries(lead_id,next_at) VALUES(?,datetime('now','+5 minutes'))",[$leadId]);
            }
            $this->db->exec('DELETE FROM smtp_events WHERE id <= (SELECT MAX(id)-100 FROM smtp_events)');
        } catch (Throwable) { /* Delivery must not change the form result. */ }
        return $ok;
    }
}
