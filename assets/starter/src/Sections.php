<?php
declare(strict_types=1);
namespace Phung;

use InvalidArgumentException;

/** The catalog drives both the editor and the server-side field allowlist. */
final class Sections {
    public const MAX=40;
    public const DEFAULTS=[
        'navigation'=>'full', 'footer_style'=>'full', 'form_position'=>'hero',
        'contact_mode'=>'phone', 'show_message'=>'yes', 'success'=>'Đã nhận đăng ký. Cảm ơn bạn!'
    ];
    public static function catalog(): array {
        $pair=['name'=>'Tiêu đề','text'=>'Mô tả'];
        $photo=['image'=>'Ảnh'];
        return [
            'announcement'=>['Thông báo','Dòng tin ngắn kèm nút đăng ký',[]],
            'trust'=>['Đối tác & chứng nhận','Tên hoặc logo được phép sử dụng',['name'=>'Đối tác hoặc chứng nhận']+$photo],
            'pain'=>['Vấn đề của khách hàng','Khó khăn và tác động',$pair],
            'solution'=>['Giải pháp','Cách bạn giải quyết vấn đề',$pair+$photo],
            'benefits'=>['Lợi ích','Kết quả khách hàng nhận được',$pair],
            'features'=>['Tính năng','Điểm nổi bật và hình minh họa',$pair+$photo],
            'steps'=>['Quy trình','Các bước, chương trình hoặc lộ trình',$pair],
            'demo'=>['Demo sản phẩm','Ảnh minh họa và liên kết trải nghiệm',['name'=>'Tên bản demo','url'=>'Liên kết HTTPS']+$photo],
            'gallery'=>['Thư viện ảnh','Lưới ảnh có thể phóng to',['image'=>'Ảnh','name'=>'Mô tả ảnh']],
            'audience'=>['Đối tượng phù hợp','Ai sẽ nhận được giá trị?',$pair],
            'comparison'=>['Bảng so sánh','Đối chiếu hai lựa chọn theo tiêu chí',['name'=>'Tiêu chí','left'=>'Lựa chọn A','right'=>'Lựa chọn B']],
            'before_after'=>['Trước và sau','Kéo thanh trượt để đối chiếu hai ảnh',['name'=>'Nội dung so sánh','image'=>'Ảnh trước','after'=>'Ảnh sau']],
            'testimonials'=>['Đánh giá','Phản hồi thật đã được phép công bố',['name'=>'Người đánh giá','text'=>'Trích dẫn']+$photo],
            'cases'=>['Dự án thực tế','Bài toán, cách làm và kết quả',['name'=>'Dự án','text'=>'Bài toán và cách làm','result'=>'Kết quả']+$photo],
            'stats'=>['Số liệu nổi bật','Giá trị, ý nghĩa và căn cứ',['name'=>'Giá trị','text'=>'Chỉ số và nguồn']],
            'expert'=>['Đội ngũ & chuyên gia','Hồ sơ và ảnh đại diện',['name'=>'Họ tên hoặc đơn vị','text'=>'Vai trò và kinh nghiệm']+$photo],
            'guarantee'=>['Cam kết','Phạm vi và điều kiện áp dụng',$pair],
            'offer'=>['Giá & ưu đãi','Một đề nghị hoặc nhiều gói',['name'=>'Tên gói','price'=>'Giá','text'=>'Quyền lợi']],
            'faq'=>['Câu hỏi thường gặp','Giải đáp dạng mở rộng',['name'=>'Câu hỏi','text'=>'Trả lời']],
            'final'=>['Lời mời cuối trang','Nhắc lại lợi ích và dẫn về biểu mẫu',[]],
        ];
    }
    public static function legacy(array $site): array {
        $visible=explode(',',$site['visible']);
        $out=[];
        foreach(array_unique([...$visible,'benefits','offer','faq']) as $type) {
            if(!in_array($type,['benefits','offer','faq'],true)) continue;
            $items=[];
            foreach(is_array($site[$type]??null) ? $site[$type] : [] as $pair) {
                $items[]=['name'=>$pair[0],'text'=>$pair[1]];
            }
            $title=match($type){'benefits'=>$site['section'],'offer'=>$site['price'],default=>'Câu hỏi thường gặp'};
            $body=$type==='offer'?$site['offer']:'';
            if (!$items && !$title && !$body) continue;
            $out[]=['type'=>$type,'active'=>in_array($type,$visible,true) && ($type==='offer' || (bool)$items),
                'heading'=>$title,'body'=>$body,'items'=>$items,'tone'=>$type==='offer'?'ink':'plain','layout'=>'grid'];
        }
        return $out;
    }
    public static function upgrade(array $site): array {
        $site+=self::DEFAULTS;
        $site['sections']??=self::legacy($site);
        return $site;
    }
    public static function settings(array $input): array {
        $settings=[];
        foreach (['navigation'=>['full','compact','off'],'footer_style'=>['full','compact'],
                  'form_position'=>['hero','bottom'],'contact_mode'=>['phone','email','both'],
                  'show_message'=>['yes','no']] as $key=>$choices) {
            $value=$input[$key]??self::DEFAULTS[$key];
            if (!in_array($value,$choices,true)) throw new InvalidArgumentException('Tùy chọn trang không hợp lệ.');
            $settings[$key]=$value;
        }
        $settings['success']=self::read($input,'success',350)?:self::DEFAULTS['success'];
        return $settings;
    }
    private static function read(array $src,string $field,int $limit): string {
        if (!is_string($src[$field]??'')) throw new InvalidArgumentException('Dữ liệu nội dung không hợp lệ.');
        $v=field($src,$field);
        if (mb_strlen($v)>$limit) throw new InvalidArgumentException("Nội dung vượt quá $limit ký tự.");
        return $v;
    }
    private static function media(string $v,bool $image): bool {
        return ($image && preg_match('~^/media/[a-f0-9]{32}\.webp$~D',$v)) ||
            (str_starts_with($v,'https://') && filter_var($v,FILTER_VALIDATE_URL) && parse_url($v,PHP_URL_USER)===null);
    }
    public static function validate(mixed $data,bool $publish): array {
        if(is_string($data)) {
            if(strlen($data)>1500000) throw new InvalidArgumentException('Nội dung trang quá lớn.');
            $data=json_decode($data,true,8);
        }
        if(!is_array($data)||!array_is_list($data)||count($data)>self::MAX)
            throw new InvalidArgumentException('Danh sách không hợp lệ hoặc quá 40 khối.');
        $catalog=self::catalog();
        $out=[];
        foreach($data as $i=>$raw) {
            if(!is_array($raw)||!isset($catalog[field($raw,'type')])||!is_bool($raw['active']??null))
                throw new InvalidArgumentException('Loại khối không hợp lệ.');
            $type=$raw['type'];
            [$name,,$fields]=$catalog[$type];
            $label='Khối '.($i+1).' · '.$name;
            $block=['type'=>$type,'active'=>$raw['active'],'items'=>[]];
            foreach(['heading'=>150,'body'=>900,'button'=>55,'a'=>80,'b'=>80] as $key=>$limit)
                $block[$key]=self::read($raw,$key,$limit);
            foreach(['layout'=>['grid','list','aside'],'tone'=>['plain','tint','ink']] as $key=>$options) {
                $v=$raw[$key]??$options[0];
                if(!in_array($v,$options,true)) throw new InvalidArgumentException("$label có kiểu trình bày không hợp lệ.");
                $block[$key]=$v;
            }
            $rows=$raw['items']??[];
            if(!is_array($rows)||!array_is_list($rows)||count($rows)>12||(!$fields && $rows))
                throw new InvalidArgumentException("$label cần danh sách hợp lệ, tối đa 12 mục.");
            $strict=$publish && $raw['active'];
            foreach($rows as $row) {
                if(!is_array($row)) throw new InvalidArgumentException("$label có dữ liệu không hợp lệ.");
                $item=[];
                foreach($fields as $key=>$title) {
                    $link=in_array($key,['image','after','url'],true);
                    $v=self::read($row,$key,$link?500:($key==='name'?150:600));
                    if($link && $v!=='' && !self::media($v,$key!=='url'))
                        throw new InvalidArgumentException("$label · $title cần ảnh đã tải lên hoặc URL HTTPS hợp lệ.");
                    $optional=($key==='image' && !in_array($type,['gallery','before_after'],true)) || ($type==='benefits' && $key==='text');
                    if($strict && !$optional && $v==='') throw new InvalidArgumentException("$label · Điền $title hoặc bỏ dòng trống.");
                    $item[$key]=$v;
                }
                $block['items'][]=$item;
            }
            if($strict && !$rows && (!in_array($type,['announcement','offer','final'],true) || ($block['heading']==='' && $block['body']==='')))
                throw new InvalidArgumentException("$label cần nội dung trước khi xuất bản.");
            $out[]=$block;
        }
        return $out;
    }
}
