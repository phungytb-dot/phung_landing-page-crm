<?php
$app->post('/api/leads',function($req,$r) use($db,$smtp,$funnel,$content,$store){
    $page=$content->published();
    $mode=$page['contact_mode'];
    if (!allowed($db,'form',15)) return result($r,429,'Bạn gửi quá nhanh. Hãy thử lại sau 5 phút.');
    $p=(array)$req->getParsedBody();
    $name=field($p,'name');
    $phone=preg_replace('/[\s().-]+/','',field($p,'phone'));
    $email=field($p,'email');
    $message=$page['show_message']==='yes'?field($p,'message'):'';
    if (field($p,'company_url')!=='' || field($p,'consent')!=='1') return result($r,422,'Vui lòng kiểm tra phần đồng ý liên hệ.');
    if ($name==='' || mb_strlen($name)>100 || mb_strlen($message)>1500) return result($r,422,'Kiểm tra tên và độ dài lời nhắn.');
    if (($mode!=='email'||$phone!=='') && !preg_match('/^\+?[0-9]{9,15}$/D',$phone)) return result($r,422,'Vui lòng nhập số điện thoại từ 9 đến 15 chữ số.');
    if (($mode!=='phone'||$email!=='') && (strlen($email)>254 || !filter_var($email,FILTER_VALIDATE_EMAIL))) return result($r,422,'Vui lòng kiểm tra email.');
    $args=[$name,$phone,$email,$message];
    foreach (['utm_source','utm_medium','utm_campaign','utm_content'] as $k) $args[]=mb_substr(field($p,$k),0,150);
    // An exact double submit within two minutes must not create two leads.
    $s=query($db,"INSERT INTO leads (name,phone,email,message,utm_source,utm_medium,utm_campaign,utm_content)
        SELECT ?,?,?,?,?,?,?,? WHERE NOT EXISTS (SELECT 1 FROM leads WHERE deleted_at IS NULL AND manual=0 AND name=? AND phone=? AND email=? AND message=?
        AND created_at >= datetime('now','-2 minutes'))",array_merge($args,[$name,$phone,$email,$message]));
    $created=$s->rowCount()>0;
    if ($created) {
        $leadId=(int)$db->lastInsertId();
        try { $funnel->event(field($p,'page_id'),'sent'); } catch (Throwable) { error_log('Funnel unavailable'); }
        session_write_close();
        $smtp->send($leadId);
    }
    return result($r,$created?201:200,$page['success'],\Phung\VietQr::afterSignup($store));
});
