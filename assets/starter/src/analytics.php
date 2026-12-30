<?php
declare(strict_types=1);

function pct($n,$d) { return $d ? round($n*100/$d,1) : null; }
function localNow(): DateTimeImmutable { return new DateTimeImmutable('now',new DateTimeZone('Asia/Ho_Chi_Minh')); }
function isDay(string $day): bool {
    return preg_match('/^\d{4}-\d\d-\d\d$/D',$day) && checkdate((int)substr($day,5,2),(int)substr($day,8,2),(int)substr($day,0,4));
}
function scope(array $q, array $states): array {
    $f=[];
    foreach (['tab','q','source','campaign','status','period','from','to','sort','due'] as $k) $f[$k]=mb_substr(field($q,$k),0,150);
    if (field($q,'date')!=='') $f['from']=$f['to']=field($q,'date');
    if (!$f['tab']) $f['tab']=($f['q']!=='' || $f['status']!=='')?'leads':'home';
    if (!in_array($f['tab'],['home','reports','leads','tasks','trash','settings','smtp','studio','setup','operations'],true)) $f['tab']='home';
    if (!isset($states[$f['status']])) $f['status']='';
    $today=localNow();
    $day=$today->format('Y-m-d');
    if (in_array($f['tab'],['home','reports'],true)) {
        $f['status']=$f['q']='';
        if ($f['from']==='' && $f['to']==='' && !$f['period']) $f['period']='30';
    }
    if ($f['tab']!=='tasks') $f['due']='';
    if (in_array($f['period'],['1','7','30','90','month'],true)) {
        $f['to']=$day;
        $f['from']=$f['period']==='month'?$today->format('Y-m-01'):$today->modify('-'.((int)$f['period']-1).' days')->format('Y-m-d');
    } else $f['period']='';
    foreach (['from','to'] as $k) if ($f[$k]!=='' && !isDay($f[$k])) throw new InvalidArgumentException('Ngày không hợp lệ.');
    if ($f['from'] && $f['to'] && $f['from']>$f['to']) throw new InvalidArgumentException('Ngày bắt đầu phải trước hoặc bằng ngày kết thúc.');
    if (in_array($f['tab'],['home','reports'],true)){
        if (!$f['to']) $f['to']=$day;
        if (!$f['from']) $f['from']=gmdate('Y-m-d',strtotime($f['to'].' UTC')-29*86400);
        if ((strtotime($f['to'].' UTC')-strtotime($f['from'].' UTC'))>365*86400)
            throw new InvalidArgumentException('Mỗi báo cáo hỗ trợ tối đa 366 ngày. Chọn khoảng ngắn hơn.');
    }
    return $f;
}
function conditions(array $f,bool $views=false): array {
    $where=[$views?'1':($f['tab']==='trash'?'deleted_at IS NOT NULL':'deleted_at IS NULL')];
    $args=[];
    foreach (['source','campaign'] as $key) if ($f[$key]!==''){
        $col=$views?$key:'utm_'.$key;
        $where[]="COALESCE($col,'')=?";
        $args[]=$f[$key]==='~none'?'':$f[$key];
    }
    foreach (['from','to'] as $k) if ($f[$k]) {
        $where[]=$views?($k==='from'?'day>=?':'day<=?'):($k==='from'?"created_at>=datetime(?,'-7 hours')":"created_at<datetime(?,'+1 day','-7 hours')");
        $args[]=$f[$k];
    }
    if (!$views) {
        if ($f['tab']==='tasks'){
            $where[]="due IS NOT NULL AND status NOT IN ('won','lost')";
            if ($f['due']==='late') $where[]="due<strftime('%Y-%m-%dT%H:%M','now','+7 hours')";
            if ($f['due']==='today') $where[]="substr(due,1,10)=date('now','+7 hours')";
        }
        if ($f['status']) { $where[]='status=?'; $args[]=$f['status']; }
        if ($f['q']!==''){
            $where[]="instr(lower(name||' '||phone||' '||email),lower(?))>0";
            $args[]=$f['q'];
        }
    }
    return [' WHERE '.implode(' AND ',$where),$args];
}
function metrics(PDO $db,array $f): array {
    [$where,$args]=conditions($f);
    [$vw,$va]=conditions($f,true);
    $stats=query($db,"SELECT COUNT(*) total,COUNT(DISTINCT NULLIF(phone,'')) phones,
        COUNT(CASE WHEN manual=0 THEN 1 END) forms,COUNT(CASE WHEN status='won' THEN 1 END) won,
        COALESCE(SUM(CASE WHEN status='won' THEN amount ELSE 0 END),0) revenue FROM leads$where",$args)->fetch();
    $stats['views']=(int)query($db,"SELECT SUM(hits) FROM pageviews$vw",$va)->fetchColumn();
    $events=query($db,"SELECT SUM(sessions) sessions,SUM(starts) starts,SUM(clicks) clicks,SUM(sent) sent FROM funnel$vw",$va)->fetch();
    foreach($events as $k=>$v) $stats[$k]=(int)$v;
    $stats['spend']=(int)query($db,"SELECT SUM(amount) FROM costs$vw",$va)->fetchColumn();
    $stats['rate']=pct($stats['won'],$stats['total']);
    $stats['submit']=pct($stats['forms'],$stats['views']);
    return $stats;
}
function analytics(PDO $db,array $f): array {
    [$where,$args]=conditions($f);
    [$vw,$va]=conditions($f,true);
    $stats=metrics($db,$f);
    $start=new DateTimeImmutable($f['from'].' UTC');
    $end=new DateTimeImmutable($f['to'].' UTC');
    $n=$start->diff($end)->days+1;
    $prior=$f;
    $prior['from']=$start->modify("-$n days")->format('Y-m-d');
    $prior['to']=$start->modify('-1 day')->format('Y-m-d');
    $prev=metrics($db,$prior);
    $leads=query($db,"SELECT date(created_at,'+7 hours') d,COUNT(*) total,SUM(status='won') won FROM leads$where GROUP BY d",$args)->fetchAll(PDO::FETCH_UNIQUE);
    $views=query($db,"SELECT day,SUM(hits) FROM pageviews$vw GROUP BY day",$va)->fetchAll(PDO::FETCH_KEY_PAIR);
    $series=[];
    for ($i=0;$i<$n;$i++){
        $date=$start->modify("+$i days"); $key=$date->format('Y-m-d');
        $total=$leads[$key]['total']??0; $won=$leads[$key]['won']??0;
        $series[]=['day'=>$date->format('d/m'),'views'=>$views[$key]??0,'total'=>$total,'won'=>$won,'rate'=>pct($won,$total)];
    }
    $groups=[];
    foreach (['utm_source','utm_campaign','utm_medium','utm_content','status'] as $column) {
        if ($f['tab']==='home' && !in_array($column,['utm_source','status'])) continue;
        $groups[$column]=query($db,"SELECT COALESCE($column,'') label,COUNT(*) total,SUM(status='won') won,
            SUM(CASE WHEN status='won' THEN amount ELSE 0 END) revenue FROM leads$where GROUP BY label ORDER BY total DESC,label",$args)->fetchAll();
        foreach ($groups[$column] as &$row) {
            $row['share']=pct($row['total'],$stats['total']);
            $row['rate']=pct($row['won'],$row['total']);
        }
        unset($row);
    }
    $sources=array_slice($groups['utm_source'],0,4);
    $rest=$stats['total']-array_sum(array_column($sources,'total'));
    if ($rest) $sources[]=['label'=>'Khác','total'=>$rest,'share'=>pct($rest,$stats['total']),'other'=>true];
    $statusCounts=array_column($groups['status'],'total','label');
    $costs=query($db,"SELECT * FROM costs$vw ORDER BY day DESC, amount DESC LIMIT 30",$va)->fetchAll();
    return compact('costs','stats','prev','prior','series','groups','sources','statusCounts');
}
