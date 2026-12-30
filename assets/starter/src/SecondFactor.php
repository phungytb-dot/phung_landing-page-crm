<?php
declare(strict_types=1);
namespace Phung;
use PDO;
use PragmaRX\Google2FA\Google2FA;

final class SecondFactor {
    private PDO $identity;
    private Google2FA $otp;
    public function __construct(string $store) {
        $this->identity=new PDO('sqlite:'.$store.'/security.sqlite',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
        $this->identity->exec("CREATE TABLE IF NOT EXISTS factor(id INTEGER PRIMARY KEY CHECK(id=1), secret TEXT, last_step INTEGER, generation INTEGER);
            INSERT OR IGNORE INTO factor VALUES(1,'',0,0)");
        $this->otp=new Google2FA();
    }
    public function generation(): int {
        return (int)$this->identity->query('SELECT generation FROM factor')->fetchColumn();
    }
    public function enabled(): bool {
        return (bool)$this->identity->query("SELECT secret<>'' FROM factor")->fetchColumn();
    }
    public function enrollment(): string {
        if ($this->enabled()) return '';
        if (($_SESSION['enroll_until']??0)<time()) {
            $_SESSION['enroll']=$this->otp->generateSecretKey();
            $_SESSION['enroll_until']=time()+600;
        }
        return $_SESSION['enroll'];
    }
    public function enable(string $code): bool {
        if (empty($_SESSION['enroll']) || ($_SESSION['enroll_until']??0)<time() || !preg_match('/^\d{6}$/D',$code)) return false;
        $secret=$_SESSION['enroll'];
        $step=$this->otp->verifyKeyNewer($secret,$code,0,1);
        if ($step===false) return false;
        return query($this->identity,"UPDATE factor SET secret=?,last_step=?,generation=generation+1 WHERE secret=''",[$secret,$step])->rowCount()===1;
    }
    public function consume(string $code): bool {
        if (!preg_match('/^\d{6}$/D',$code)) return false;
        $row=$this->identity->query('SELECT * FROM factor')->fetch(PDO::FETCH_ASSOC);
        if (!$row['secret']) return false;
        $step=$this->otp->verifyKeyNewer($row['secret'],$code,(int)$row['last_step'],1);
        if ($step===false || $step<=(int)$row['last_step']) return false;
        return query($this->identity,'UPDATE factor SET last_step=? WHERE last_step<? AND generation=?',[$step,$step,$row['generation']])->rowCount()===1;
    }
    public function reset(): void {
        $this->identity->exec("UPDATE factor SET secret='',last_step=0,generation=generation+1");
    }
}
