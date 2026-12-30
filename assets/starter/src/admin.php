<?php
use Slim\Psr7\Response as Reply;
// Explicit opt-in for upgrading an unused password-only local demo.
$canSetup=PHP_SAPI==='cli-server' && in_array($_SERVER['REMOTE_ADDR']??'', ['127.0.0.1','::1'],true)
    && is_file("$store/allow-first-email") && !file_exists("$store/admin.email")
    && is_file("$store/first-login.txt") && $hash!=='';
$twig->addGlobal('setupEmail',$canSetup);
$app->post('/admin/first-email',function($req,$r) use($canSetup,$db,$hash,$store,$view){
    if (!$canSetup) return result($r,403,'Chức năng thiết lập đã khóa.');
    if (!allowed($db,'first-email',6)) return $view($r->withStatus(429),'login',['error'=>'Hãy thử lại sau 5 phút.']);
    $p=(array)$req->getParsedBody();
    $email=adminEmail($p['email']??null);
    if ($email==='' || $email!==adminEmail($p['confirm_email']??null) ||
        !password_verify(adminPassword($p['password']??null),$hash))
        return $view($r->withStatus(401),'login',['error'=>'Kiểm tra email, phần xác nhận và mật khẩu ban đầu.','submitted'=>$email]);
    $handle=@fopen("$store/admin.email",'xb');
    if (!$handle) return result($r,409,'Không thể tạo email quản trị. Vui lòng tải lại.');
    try { $ok=fwrite($handle,$email.PHP_EOL)===strlen($email.PHP_EOL); }
    finally { fclose($handle); }
    if (!$ok) return result($r,500,'Không lưu được email. Hãy kiểm tra quyền ghi.');
    unlink("$store/allow-first-email");
    return jump($r,'/admin/login');
})->setName('admin.first-email');
$app->get('/admin/login',fn($req,$r)=>$auth ? jump($r,'/admin') : $view($r,'login'));
$app->post('/admin/login',function($req,$r) use($db,$view,$hash,$store,$account,$factor){
    if (!allowed($db,'login',10)) return $view($r->withStatus(429),'login',['error'=>'Vui lòng thử lại sau 5 phút.']);
    $p=(array)$req->getParsedBody();
    $email=adminEmail($p['email']??null);
    $verified=$hash!=='' && password_verify(adminPassword($p['password']??null),$hash);
    if (!$verified || $account==='' || !hash_equals($account,$email) ||
        ($factor->enabled() && !$factor->consume(field($p,'otp'))))
        return $view($r->withStatus(401),'login',['error'=>$factor->enabled()?'Thông tin đăng nhập hoặc mã xác thực không đúng.':'Email hoặc mật khẩu không đúng.','submitted'=>$email]);
    $afterLogin='/admin'.(!empty($_SESSION['redirect_tab'])?'?tab='.$_SESSION['redirect_tab']:'');
    startAdminSession($account,$hash,$factor->generation());
    if (is_file("$store/first-login.txt")) unlink("$store/first-login.txt");
    return jump($r,$afterLogin);
});
require __DIR__.'/analytics.php';
require __DIR__.'/actions.php';
$app->group('/admin',function($group) use($db,$view,$states,$store,$hash,$smtp,$account,$content,$factor){
    $group->post('/factor',function($req,$r) use($db,$hash,$account,$factor){
        $input=(array)$req->getParsedBody();
        $active=$factor->enabled();
        if (!allowed($db,'factor',6) || !password_verify(adminPassword($input['current']??null),$hash) ||
            field($input,'mode')!==($active?'disable':'enable') ||
            !($active?$factor->consume(field($input,'otp')):$factor->enable(field($input,'otp'))))
            return result($r,422,'Mật khẩu hoặc mã không hợp lệ. Nếu mã đã dùng, hãy chờ mã mới.');
        if ($active) $factor->reset();
        startAdminSession($account,$hash,$factor->generation());
        return backToList($req,$r,$active?'Đã tắt xác thực hai bước':'Đã bật xác thực hai bước','settings');
    })->setName('admin.factor');
    $group->get('/preview',[\Phung\Website::class,'preview'])->setName('studio.preview');
    $group->post('/brief',function($req,$r) use($db,$content){
        $p=(array)$req->getParsedBody();
        $brief=new \Phung\Brief($db,$content);
        $raw=(array)($p['answers']??[]);
        $apply=field($p,'action')==='generate';
        try {
            if($apply) {
                $draft=$brief->draft($raw);
                $editor=$content->editor();
                if((int)field($p,'revision')!==$editor['revision']) throw new InvalidArgumentException('Trang đã thay đổi. Tải lại trước khi tạo nháp.');
                if($editor['hasDraft'] && field($p,'replace')!=='yes') throw new InvalidArgumentException('Bạn đã có nháp. Hãy kiểm tra trước khi thay thế.');
            }
            $brief->persist($raw,array_filter((array)($p['checked']??[]),'is_string'),(int)field($p,'version'),(int)field($p,'step'));
            if($apply) $content->save($draft,false,(int)field($p,'revision'));
        } catch(InvalidArgumentException $e) {return result($r,422,$e->getMessage());}
        return backToList($req,$r,$apply?'Đã tạo nháp từ phiếu. Kiểm tra trước khi xuất bản.':'Đã lưu phiếu triển khai',$apply?'studio':'setup');
    })->setName('setup.save');
    $group->post('/inspect',[\Phung\Website::class,'inspect'])->setName('studio.inspect');
    $group->post('/content',[\Phung\Website::class,'save'])->setName('studio.save');
    $group->post('/media',[\Phung\Website::class,'media'])->setName('studio.media');
    $group->post('/spend',[\Phung\Website::class,'spend'])->setName('reports.spend');
    $group->post('/smtp',function($req,$r) use($smtp){
        try { $smtp->save((array)$req->getParsedBody()); }
        catch (InvalidArgumentException $e) { return result($r,422,$e->getMessage()); }
        catch (Throwable) { return result($r,500,'Không lưu được cấu hình. Kiểm tra OpenSSL và quyền ghi storage.'); }
        return backToList($req,$r,'Đã lưu cấu hình SMTP','smtp');
    })->setName('admin.smtp.save');
    $group->post('/smtp/test',function($req,$r) use($smtp,$db){
        if (!allowed($db,'smtp-test',6)) return result($r,429,'Hãy chờ 5 phút trước khi thử lại.');
        if (!$smtp->send()) return result($r,502,'Máy chủ chưa nhận thư. Kiểm tra tên máy chủ, cổng, TLS, tài khoản và mật khẩu SMTP.');
        return backToList($req,$r,'Máy chủ SMTP đã nhận thư thử. Hãy kiểm tra hộp thư.','smtp');
    })->setName('admin.smtp.test');
    $group->post('/logout',function($req,$r){
        $_SESSION=[];
        session_destroy();
        return jump($r,'/admin/login');
    });
    $group->post('/email',function($req,$r) use($db,$store,$hash,$factor){
        $p=(array)$req->getParsedBody();
        $newEmail=adminEmail($p['email']??null);
        if (!allowed($db,'password',8) || !$newEmail || !password_verify(adminPassword($p['current']??null),$hash))
            return result($r,422,'Kiểm tra email mới và mật khẩu hiện tại.');
        if (!file_put_contents("$store/admin.email",$newEmail.PHP_EOL,LOCK_EX))
            return result($r,500,'Chưa đổi được email đăng nhập.');
        startAdminSession($newEmail,$hash,$factor->generation());
        return backToList($req,$r,'Đã đổi email đăng nhập','settings');
    })->setName('admin.email.update');
    $group->post('/password',function($req,$r) use($hash,$store,$db,$account,$factor){
        $p=(array)$req->getParsedBody();
        $pass=adminPassword($p['password']??null);
        if (!allowed($db,'password',8) || !password_verify(adminPassword($p['current']??null),$hash) ||
            strlen($pass)<12 || strlen($pass)>72 || $pass!==adminPassword($p['confirm']??null) || str_contains($pass,"\0"))
            return result($r,422,'Kiểm tra mật khẩu cũ, mật khẩu mới và phần xác nhận.');
        $new=password_hash($pass,PASSWORD_DEFAULT);
        if (!file_put_contents("$store/admin.hash",$new,LOCK_EX)) return result($r,500,'Chưa đổi được mật khẩu.');
        startAdminSession($account,$new,$factor->generation());
        return backToList($req,$r,'Đã đổi mật khẩu','settings');
    });
    $group->post('/new',fn($req,$r)=>saveLead($db,$states,$req,$r,0));
    $group->post('/{id:[0-9]+}',fn($req,$r,$args)=>saveLead($db,$states,$req,$r,(int)$args['id']));
    $group->post('/{id:[0-9]+}/{op:trash|restore}',function($req,$r,$args) use($db){
        $trash=$args['op']==='trash';
        query($db,'UPDATE leads SET deleted_at=? WHERE id=?',[$trash?gmdate('Y-m-d H:i:s'):null,$args['id']]);
        return backToList($req,$r,$trash?'Đã chuyển vào thùng rác':'Đã khôi phục khách hàng');
    });
    $group->get('/export',function($req,$r) use($db,$states){
        try { $f=scope($req->getQueryParams()+['tab'=>'leads'],$states); }
        catch (InvalidArgumentException $e) {return result($r,422,$e->getMessage());}
        return csvDownload($db,$r,$f,$states);
    });
    $group->get('',function($req,$r) use($db,$view,$states,$smtp,$content,$store,$factor){
        $q=$req->getQueryParams();
        try { $f=scope($q,$states); }
        catch (InvalidArgumentException $e) {return $view($r->withStatus(422),'admin',['invalid'=>$e->getMessage(),'tab'=>'home']);}
        $tab=$f['tab'];
        [$where,$values]=conditions($f);
        $summary=in_array($tab,['home','reports']);
        $report=$summary?analytics($db,$f):($tab==='smtp'?$smtp->dashboard():[]);
        if($tab==='settings') $report['enroll']=$factor->enrollment();
        if($tab==='setup') $report=(new \Phung\Brief($db,$content))->panel();
        if($tab==='studio') $report=$content->editor();
        if($tab==='operations') {
            $logs=glob($store.'/audit-*.log')?:[];
            rsort($logs);
            $report['logs']=$logs?array_reverse(array_slice(file($logs[0],FILE_IGNORE_NEW_LINES),-30)):[];
            $report['queued']=(int)$db->query('SELECT COUNT(*) FROM retries WHERE attempt<3')->fetchColumn();
            $copies=glob($store.'/backups/*.sqlite')?:[];
            $report['health']=[
                'schema'=>$db->query('PRAGMA user_version')->fetchColumn(),
                'exhausted'=>$db->query('SELECT COUNT(*) FROM retries WHERE attempt>=3')->fetchColumn(),
                'copies'=>count($copies),'last'=>$copies?max(array_map('filemtime',$copies)):null
            ];
        }
        $count=$report['stats']['total']??(int)query($db,'SELECT COUNT(*) FROM leads'.$where,$values)->fetchColumn();
        $pages=max(1,(int)ceil($count/20));
        $page=max(1,min($pages,(int)field($q,'page')));
        $offset=($page-1)*20;
        $order=match ($f['sort']){
            'old'=>'created_at ASC,id ASC','amount'=>'amount DESC,id DESC','name'=>'name COLLATE NOCASE,id',
            default=>($tab==='tasks'?'due ASC,id':'created_at DESC,id DESC')
        };
        $size=$summary?6:20;
        $items=in_array($tab,['settings','reports','smtp','studio','setup','operations'])?[]:query($db,"SELECT * FROM leads$where ORDER BY $order LIMIT $size OFFSET $offset",$values)->fetchAll();
        foreach ($items as &$row){
            $parts=preg_split('/\s+/u',$row['name']);
            $row['initials']=mb_strtoupper(mb_substr($parts[0],0,1).(count($parts)>1?mb_substr(end($parts),0,1):''));
        }
        unset($row);
        $now=localNow()->format('Y-m-d\TH:i');
        $counts=query($db,"SELECT COUNT(CASE WHEN status='new' THEN 1 END) fresh,
            COUNT(CASE WHEN due<? AND status NOT IN ('won','lost') THEN 1 END) late,
            COUNT(CASE WHEN substr(due,1,10)=date('now','+7 hours') AND status NOT IN ('won','lost') THEN 1 END) today
            FROM leads WHERE deleted_at IS NULL",[$now])->fetch();
        $options=[];
        foreach (['source','campaign'] as $key) $options[$key]=query($db,"SELECT DISTINCT utm_$key FROM leads WHERE utm_$key<>'' UNION SELECT $key FROM pageviews WHERE $key<>'' UNION SELECT $key FROM costs WHERE $key<>'' ORDER BY 1")->fetchAll(PDO::FETCH_COLUMN);
        $base=array_filter($f,fn($s)=>$s!=='');
        $qs=http_build_query($base);
        $ctx=http_build_query(array_intersect_key($base,array_flip(['from','to','source','campaign'])));
        $notice=$_SESSION['notice']??'';
        unset($_SESSION['notice']);
        return $view($r,'admin',$report+compact('tab','f','items','count','page','pages','qs','ctx','counts','options','now','notice'));
    });
})->add(function($req,$handler) use($auth){
    if ($auth) return $handler->handle($req);
    if ($req->getUri()->getPath()==='/admin') {
        $target=field($req->getQueryParams(),'tab');
        $_SESSION['redirect_tab']=in_array($target,['setup','studio','reports','operations','smtp','tasks','settings','leads','trash'],true)?$target:'';
        return jump(new Reply(),'/admin/login');
    }
    return result(new Reply(),403,'Cần đăng nhập.');
});
