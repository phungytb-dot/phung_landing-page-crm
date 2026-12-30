<?php
declare(strict_types=1);
function backToList($req,$r,string $notice,string $fallback='leads') {
    $_SESSION['notice']=$notice;
    $url='/admin?'.http_build_query($req->getQueryParams()+['tab'=>$fallback]);
    if ($req->getHeaderLine('X-Requested-With')==='fetch') return result($r,200,$url);
    return jump($r,$url);
}
function saveLead(PDO $db,array $states,$req,$r,int $id) {
    $p=(array)$req->getParsedBody();
    $old=$id?query($db,'SELECT * FROM leads WHERE id=? AND deleted_at IS NULL',[$id])->fetch():[];
    if ($old===false) return result($r,404,'Không tìm thấy đăng ký.');
    $p+=$old;
    $name=field($p,'name');
    $phone=preg_replace('/[\s().-]+/','',field($p,'phone'));
    $email=field($p,'email');
    $message=field($p,'message');
    $status=field($p,'status');
    $note=field($p,'note');
    $due=field($p,'due');
    $amount=is_int($p['amount']??null)?(string)$p['amount']:field($p,'amount');
    if (!$name || mb_strlen($name)>100 || ($phone==='' && $email==='') || ($phone!=='' && !preg_match('/^\+?\d{9,15}$/D',$phone)) ||
        ($email!=='' && (strlen($email)>254 || !filter_var($email,FILTER_VALIDATE_EMAIL))) ||
        mb_strlen($message)>1500 || !isset($states[$status]) || mb_strlen($note)>2000 ||
        ($amount!=='' && !preg_match('/^\d{1,12}$/D',$amount)) ||
        ($due!=='' && (!isDay(substr($due,0,10)) || !preg_match('/^\d{4}-\d\d-\d\dT([01]\d|2[0-3]):[0-5]\d$/D',$due))))
        return result($r,422,'Kiểm tra thông tin khách hàng, lịch hẹn và giá trị giao dịch.');
    $values=[$name,$phone,$email,$message,$status,$note,$due?:null,(int)$amount];
    if ($id) {
        query($db,'UPDATE leads SET name=?,phone=?,email=?,message=?,status=?,note=?,due=?,amount=?,updated_at=CURRENT_TIMESTAMP WHERE id=? AND deleted_at IS NULL',[...$values,$id]);
    } else {
        query($db,"INSERT INTO leads(name,phone,email,message,status,note,due,amount,manual,utm_source,consent_at)
            VALUES(?,?,?,?,?,?,?,?,1,'Nhập tay','')",$values);
    }
    return backToList($req,$r,$id?'Đã cập nhật khách hàng':'Đã thêm khách hàng');
}
function csvDownload(PDO $db,$r,array $f,array $states) {
    [$where,$args]=conditions($f);
    $rows=query($db,"SELECT * FROM leads$where ORDER BY created_at DESC,id DESC",$args);
    $fp=fopen('php://temp','w+b');
    fwrite($fp,"\xEF\xBB\xBF");
    fputcsv($fp,['ID','Tên','Điện thoại','Email','Lời nhắn','Trạng thái','Ghi chú','Nguồn','Kênh','Chiến dịch','Nội dung','Đăng ký UTC','Lịch hẹn UTC+7','Giá trị VND','Đã đồng ý UTC'],',','"','');
    while ($l=$rows->fetch()) {
        $row=[$l['id'],$l['name'],$l['phone'],$l['email'],$l['message'],$states[$l['status']],$l['note'],$l['utm_source'],$l['utm_medium'],$l['utm_campaign'],$l['utm_content'],$l['created_at'],$l['due'],$l['amount'],$l['consent_at']];
        foreach ($row as $i=>$value) {
            if (($i===2 && $value!=='') || preg_match('/^[\p{Z}\p{C}\s]*[=+@\-]/u',(string)$value)) $row[$i]="'".$value;
        }
        fputcsv($fp,$row,',','"','');
    }
    rewind($fp);
    return $r->withBody(new \Slim\Psr7\Stream($fp))->withHeader('Content-Type','text/csv; charset=UTF-8')
        ->withHeader('Content-Disposition','attachment; filename="leads.csv"');
}
