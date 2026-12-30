<?php
declare(strict_types=1);
namespace Phung;
use PDO;
final class Funnel {
    public function __construct(private PDO $db) {}
    public function open(string $source,string $campaign): string {
        $day=gmdate('Y-m-d',time()+25200);
        $newSession=empty($_SESSION['visit_until']) || time()>$_SESSION['visit_until'];
        $_SESSION['visit_until']=time()+1800;
        $token=bin2hex(random_bytes(12));
        $_SESSION['pages']=array_slice($_SESSION['pages']??[],-19,null,true);
        $_SESSION['pages'][$token]=['args'=>[$day,$source,$campaign]];
        query($this->db,'INSERT INTO pageviews(day,source,campaign) VALUES(?,?,?) ON CONFLICT(day,source,campaign) DO UPDATE SET hits=hits+1',[$day,$source,$campaign]);
        query($this->db,'INSERT INTO funnel(day,source,campaign,sessions) VALUES(?,?,?,?) ON CONFLICT(day,source,campaign) DO UPDATE SET sessions=sessions+excluded.sessions',[$day,$source,$campaign,(int)$newSession]);
        return $token;
    }
    public function event(string $token,string $name): bool {
        $col=['start'=>'starts','click'=>'clicks','sent'=>'sent'][$name]??null;
        if (!$col || !isset($_SESSION['pages'][$token])) return false;
        $page=&$_SESSION['pages'][$token];
        if(isset($page[$name])) return true;
        if($name==='sent') $this->event($token,'start');
        query($this->db,"UPDATE funnel SET $col=$col+1 WHERE day=? AND source=? AND campaign=?",$page['args']);
        $page[$name]=true;
        return true;
    }
}
