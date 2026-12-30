<?php
declare(strict_types=1);
namespace Phung;

use PDO;
use InvalidArgumentException as Invalid;

/** Only the fields explicitly mapped in draft() can reach a page. */
final class Brief {
    public const REQUIRED=['industry','brand','product','audience','outcome','cta','mode'];
    public const STEPS=[
        'Mục tiêu'=>[
            'industry'=>['Dự án thuộc lĩnh vực nào?',45],
            'brand'=>['Tên thương hiệu hiển thị là gì?',60],
            'product'=>['Bạn giới thiệu sản phẩm hoặc dịch vụ gì?',80],
            'audience'=>['Ai cần sản phẩm này?',400],
            'outcome'=>['Khách nhận được kết quả cụ thể nào?',600],
        ],
        'Nội dung'=>[
            'headline'=>['Tiêu đề chính trên trang là gì?',100],
            'benefits'=>['Ba lợi ích nổi bật là gì? Mỗi dòng một lợi ích.',450],
            'price'=>['Mức giá hoặc tên gói công khai là gì?',70],
            'terms'=>['Điều kiện, lịch hoặc phạm vi nào đã chốt?',500],
            'question1'=>['Khách thường hỏi gì đầu tiên?',150],
            'answer1'=>['Bạn trả lời thế nào?',600],
            'question2'=>['Khách còn băn khoăn điều gì?',150],
            'answer2'=>['Câu trả lời thứ hai là gì?',600],
        ],
        'Đăng ký'=>[
            'cta'=>['Khách bấm nút để làm gì?',55],
            'mode'=>['Khách cần cung cấp kênh liên hệ nào?',12],
            'next'=>['Sau khi gửi, khách sẽ thấy hướng dẫn gì?',350],
            'purpose'=>['Thông tin liên hệ được dùng cho mục đích gì?',500],
            'privacy'=>['Chính sách lưu trữ, sử dụng và yêu cầu xóa dữ liệu ra sao?',1500],
        ],
        'Thương hiệu'=>[
            'phone'=>['Hotline công khai là số nào?',22],
            'logo'=>['Đường dẫn HTTPS tới logo?',500],
            'image'=>['Đường dẫn HTTPS tới ảnh chính?',500],
            'domain'=>['Tên miền HTTPS chính thức, nếu đã triển khai?',255],
        ],
        'Vận hành'=>[
            'owner'=>['Ai nhận và xử lý đăng ký?',120],
            'followup'=>['Liên hệ qua kênh nào và trong bao lâu?',240],
            'traffic'=>['Nguồn khách và chiến dịch UTM dự kiến?',250],
            'kpi'=>['Chỉ số thành công và ngân sách dự kiến?',200],
            'proof'=>['Bằng chứng, hình ảnh nào đã được phép dùng?',450],
            'deployment'=>['Máy chủ, lịch sao lưu và người phụ trách kỹ thuật?',300],
        ]
    ];
    public const CHECKS=[
        'copy'=>'Đã thay nội dung mẫu và đối chiếu giá, quyền sử dụng ảnh, thông tin liên hệ.',
        'form'=>'Đã thử form trên điện thoại và kiểm tra đăng ký cùng UTM trong CRM thử nghiệm.',
        'delivery'=>'Đã kiểm tra quy trình phản hồi, gửi tài liệu hoặc xác nhận lịch nếu có.',
        'account'=>'Đã đặt email quản trị riêng, lưu mật khẩu an toàn và kiểm tra đăng nhập.',
        'smtp'=>'Đã thử SMTP với người nhận được phép hoặc xác nhận không cần gửi thư.',
        'hosting'=>'Đã kiểm tra HTTPS, thư mục public, quyền ghi storage và chính sách dữ liệu.',
        'backup'=>'Đã thử sao lưu và khôi phục trên bản sao riêng.',
    ];
    public const MODES=['phone'=>'Điện thoại','email'=>'Email','both'=>'Cả hai'];
    private array $presets=[];
    public function __construct(private PDO $db,private Content $content) {
        foreach ($content->editor()['presets'] as $preset) $this->presets[$preset['name']]=$preset;
    }
    public function examples(): array {
        $out=[];
        foreach($this->presets as $name=>$p) {
            $out[$name]=['industry'=>$name,'brand'=>'Thương hiệu mẫu','product'=>$p['guide']['product'],
                'audience'=>$p['guide']['audience'],'outcome'=>$p['description'],'headline'=>$p['title'],
                'benefits'=>implode("\n",array_column($p['benefits'],0)),
                'question1'=>$p['faq'][0][0],'answer1'=>$p['faq'][0][1],'question2'=>$p['faq'][1][0],'answer2'=>$p['faq'][1][1],
                'cta'=>$p['cta'],'mode'=>$p['contact_mode'],'next'=>$p['success']];
        }
        return $out;
    }
    public function fields(): array {
        return array_merge(...array_values(self::STEPS));
    }
    public function clean(array $raw): array {
        $fields=$this->fields();
        if(array_diff_key($raw,$fields)) throw new Invalid('Phiếu chứa trường lạ. Chỉ dùng khóa trong tệp mẫu.');
        $a=[];
        foreach ($fields as $key=>[$label,$max]) {
            if(array_key_exists($key,$raw) && !is_string($raw[$key])) throw new Invalid("Hãy dùng văn bản cho $key.");
            $a[$key]=field($raw,$key);
            if(mb_strlen($a[$key])>$max) throw new Invalid("$label Tối đa $max ký tự.");
        }
        if($a['industry']!=='' && !isset($this->presets[$a['industry']]) && $a['industry']!=='Khác') throw new Invalid('Ngành không có trong danh sách.');
        if($a['mode']!=='' && !isset(self::MODES[$a['mode']])) throw new Invalid('Chọn lại kênh liên hệ.');
        return $a;
    }
    public function draft(array $raw): array {
        $a=$this->clean($raw);
        $missing=[];
        foreach(self::REQUIRED as $key) if($a[$key]==='') $missing[]=$this->fields()[$key][0];
        if($missing) throw new Invalid('Cần bổ sung. '.implode(' ',$missing));
        if($a['industry']==='Ebook' && $a['mode']==='phone') throw new Invalid('Chọn Email hoặc Cả hai để nhận yêu cầu sách qua email.');
        $style=$this->presets[$a['industry']]??$this->presets['Dịch vụ'];
        $title=$a['headline']?:$a['product'];
        $parts=[['type'=>'audience','active'=>true,'heading'=>'Dành cho ai?',
            'items'=>[['name'=>$a['product'],'text'=>$a['audience']]],'tone'=>'tint']];
        $lines=preg_split('/\R/u',$a['benefits'],-1,PREG_SPLIT_NO_EMPTY);
        if(count($lines)>3) throw new Invalid('Chọn tối đa ba lợi ích. Mỗi dòng tối đa 150 ký tự.');
        if ($lines) $parts[]=['type'=>'benefits','active'=>true,'heading'=>'Bạn nhận được gì?',
            'items'=>array_map(fn($v)=>['name'=>trim($v),'text'=>''],$lines)];
        if($a['price']!==''||$a['terms']!=='') $parts[]=['type'=>'offer','active'=>true,'heading'=>$a['price'],'body'=>$a['terms'],'tone'=>'ink'];
        $faq=[];
        foreach([1,2] as $i) {
            $q=$a['question'.$i];$answer=$a['answer'.$i];
            if(($q==='')!==($answer==='')) throw new Invalid("Hãy điền cả câu hỏi và câu trả lời số $i hoặc bỏ trống cả hai.");
            if($q!=='') $faq[]=['name'=>$q,'text'=>$answer];
        }
        if($faq) $parts[]=['type'=>'faq','active'=>true,'heading'=>'Câu hỏi thường gặp','items'=>$faq];
        $data=['brand'=>$a['brand'],'intro'=>$a['product'],'title'=>$title,'headline'=>$title,'description'=>$a['outcome'],
            'cta'=>$a['cta'],'form_title'=>$a['cta'],'contact_mode'=>$a['mode'],'success'=>$a['next'],
            'purpose'=>$a['purpose']?:"Tôi đồng ý để {$a['brand']} liên hệ về {$a['product']}.",
            'meta'=>mb_substr($a['outcome'],0,320),'sections'=>$parts,
            'show_message'=>$a['industry']==='Phòng khám'?'no':'yes']
            +array_intersect_key($a,array_flip(['domain','logo','image','phone','privacy']))
            +array_intersect_key($style,array_flip(['layout','font','color','accent']));
        return $this->content->validate($data);
    }
    public function state(): array {
        $this->db->exec("CREATE TABLE IF NOT EXISTS intake (id INTEGER PRIMARY KEY CHECK(id=1),version INTEGER NOT NULL,body TEXT NOT NULL)");
        $row=$this->db->query('SELECT version,body FROM intake WHERE id=1')->fetch();
        return $row ? ['version'=>(int)$row['version']]+json_decode($row['body'],true,8,JSON_THROW_ON_ERROR)
            : ['version'=>0,'answers'=>[],'checked'=>[],'step'=>0];
    }
    public function persist(array $raw,array $checked,int $version,int $step): void {
        $body=json_encode(['answers'=>$this->clean($raw),'checked'=>array_values(array_intersect(array_keys(self::CHECKS),$checked)),
            'step'=>max(0,min(count(self::STEPS),$step))],JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);
        $this->state();
        $s=$version===0?query($this->db,'INSERT OR IGNORE INTO intake VALUES(1,1,?)',[$body])
            :query($this->db,'UPDATE intake SET version=version+1,body=? WHERE id=1 AND version=?',[$body,$version]);
        if(!$s->rowCount()) throw new Invalid('Phiếu đã thay đổi ở tab khác. Tải phiếu JSON về để giữ câu trả lời rồi tải lại trang.');
    }
    public function panel(): array {
        $editor=$this->content->editor();
        return ['intake'=>$this->state(),'steps'=>self::STEPS,'requiredKeys'=>self::REQUIRED,'checks'=>self::CHECKS,
            'examples'=>$this->examples(),'modes'=>self::MODES,'hasDraft'=>$editor['hasDraft'],'revision'=>$editor['revision'],
            'hints'=>array_map(fn($p)=>$p['guide']['hint'],$this->presets)];
    }
}
