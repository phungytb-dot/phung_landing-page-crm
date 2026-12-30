<?php
declare(strict_types=1);
namespace Phung;
use PDO;
use InvalidArgumentException;

final class Content {
    public function __construct(private PDO $db) {}
    public const LIMITS=['brand'=>60,'title'=>110,'intro'=>80,'headline'=>100,'highlight'=>100,'description'=>600,
        'cta'=>55,'form_title'=>100,'purpose'=>500,'section'=>120,'domain'=>255,'meta'=>320,'logo'=>500,'image'=>500,
        'phone'=>22,'zalo'=>22,'privacy'=>1500,'offer'=>500,'price'=>70,'color'=>7,'accent'=>7,'layout'=>20,
        'visible'=>50,'font'=>15,'icon'=>500,'facebook'=>500,'video'=>500];
    private function defaults(): array {
        $base=json_decode(file_get_contents(dirname(__DIR__).'/config/site.json'),true,512,JSON_THROW_ON_ERROR);
        return $base+['color'=>'#10352f','accent'=>'#d4fc7c','layout'=>'split','visible'=>'benefits,offer,faq','font'=>'editorial',
            'meta'=>$base['description'],'domain'=>'','logo'=>'','icon'=>'','image'=>'','phone'=>'','zalo'=>'','facebook'=>'','video'=>'',
            'privacy'=>'','offer'=>'','price'=>''];
    }
    private function decode($row): array {
        return Sections::upgrade($row ? json_decode($row,true,512,JSON_THROW_ON_ERROR)+$this->defaults() : $this->defaults());
    }
    public function published(): array {
        return $this->decode($this->db->query("SELECT body FROM editions WHERE published=1 ORDER BY id DESC LIMIT 1")->fetchColumn());
    }
    public function draft(): array {
        $stored=$this->db->query("SELECT body FROM editions WHERE published=0")->fetchColumn();
        return $stored?$this->decode($stored):$this->published();
    }
    public function version(int $id): array {
        $stored=query($this->db,"SELECT body FROM editions WHERE id=? AND published=1",[$id])->fetchColumn();
        if (!$stored) throw new InvalidArgumentException('Phiên bản không tồn tại.');
        return $this->decode($stored);
    }
    public function editor(): array {
        $presets=json_decode(file_get_contents(dirname(__DIR__).'/config/presets.json'),true,512,JSON_THROW_ON_ERROR);
        foreach ($presets as &$sample) {
            $sample['sections']=Sections::legacy($sample+['price'=>'','offer'=>'']+$this->defaults());
            $sample['contact_mode']=$sample['name']==='Ebook'?'email':'phone';
            $sample['success']=match ($sample['name']) {
                'Ebook'=>'Đã nhận yêu cầu nhận sách qua email. Cảm ơn bạn!',
                'Phòng khám','Spa','Chuyên gia','Phần mềm','Bất động sản'=>'Đã nhận yêu cầu. Vui lòng chờ liên hệ để xác nhận lịch.',
                default=>Sections::DEFAULTS['success'],
            };
        }
        return ['catalog'=>Sections::catalog(),'draft'=>$this->draft(),'hasDraft'=>(bool)$this->db->query("SELECT 1 FROM editions WHERE published=0")->fetchColumn(),
            'history'=>$this->db->query("SELECT id,created_at FROM editions WHERE published=1 ORDER BY id DESC LIMIT 10")->fetchAll(),
            'revision'=>(int)$this->db->query('SELECT MAX(id) FROM editions')->fetchColumn(),
            'presets'=>$presets];
    }
    public function validate(array $input,bool $publish=true): array {
        $d=[];
        foreach(self::LIMITS as $k=>$max) {
            $d[$k]=field($input,$k);
            if(mb_strlen($d[$k])>$max) throw new InvalidArgumentException("Trường $k vượt quá $max ký tự.");
        }
        foreach(['brand','title','headline','description','cta','form_title','purpose'] as $k)
            if ($d[$k]==='') throw new InvalidArgumentException("Vui lòng điền trường $k.");
        $d['domain']=rtrim($d['domain'],'/');
        if ($d['domain']!=='' && (!filter_var($d['domain'],FILTER_VALIDATE_URL) || !preg_match('~^https://[a-z0-9.-]+$~iD',$d['domain'])))
            throw new InvalidArgumentException('Dùng tên miền HTTPS, không thêm đường dẫn hoặc tham số.');
        foreach(['image','logo','icon','video','facebook'] as $k)
            if ($d[$k]!=='' && !preg_match('~^/media/[a-f0-9]{32}\.webp$~D',$d[$k]) &&
                (!filter_var($d[$k],FILTER_VALIDATE_URL) || !str_starts_with($d[$k],'https://') || parse_url($d[$k],PHP_URL_USER)!==null))
                throw new InvalidArgumentException('Ảnh và liên kết cần URL HTTPS hợp lệ.');
        foreach(['phone','zalo'] as $k)
            if($d[$k]!=='' && !preg_match('/^\+?[0-9]{8,15}$/D',$d[$k])) throw new InvalidArgumentException('Số điện thoại hoặc Zalo không hợp lệ.');
        if(!in_array($d['layout'],['split','reverse','center'],true) || !in_array($d['font'],['editorial','modern'],true))
            throw new InvalidArgumentException('Kiểu hiển thị không hợp lệ.');
        foreach(['color','accent'] as $k) if(!preg_match('/^#[a-f0-9]{6}$/iD',$d[$k])) throw new InvalidArgumentException('Mã màu không hợp lệ.');
        $lum=static function(string $hex):float {
            $rgb=array_map(function($v){$s=hexdec($v)/255;return $s<=.04045?$s/12.92:(($s+.055)/1.055)**2.4;},str_split(substr($hex,1),2));
            return .2126*$rgb[0]+.7152*$rgb[1]+.0722*$rgb[2];
        };
        if ((min(.92,$lum($d['accent']))+.05)/($lum($d['color'])+.05)<4.5)
            throw new InvalidArgumentException('Hai màu chưa đủ tương phản. Hãy chọn nền tối và màu nhấn sáng hơn.');
        $d['visible']=implode(',',array_unique(array_intersect(explode(',',$d['visible']),['benefits','offer','faq'])));
        foreach(['benefits','faq'] as $k){
            $d[$k]=[];
            if(!is_array($input[$k]??null)) continue;
            foreach(array_slice($input[$k],0,12) as $pair){
                if(!is_array($pair)) continue;
                $a=field($pair,'0');$b=field($pair,'1');
                if($a==='' && $b==='') continue;
                if(!$a || !$b || mb_strlen($a)>150 || mb_strlen($b)>600) throw new InvalidArgumentException('Kiểm tra tiêu đề và mô tả của từng mục.');
                $d[$k][]=[$a,$b];
            }
        }
        $d+=Sections::settings($input);
        $d['sections']=array_key_exists('sections',$input)?Sections::validate($input['sections'],$publish):Sections::legacy($d);
        return $d;
    }
    public function save(array $content,bool $publish,?int $revision=null): void {
        $this->db->exec('BEGIN IMMEDIATE');
        try {
            $last=(int)$this->db->query('SELECT MAX(id) FROM editions')->fetchColumn();
            if($revision!==null && $last!==$revision) throw new InvalidArgumentException('Nội dung đã thay đổi ở tab khác. Tải lại trang trước khi lưu.');
            if (!$last) query($this->db,'INSERT INTO editions(body,published) VALUES(?,1)',[json_encode($this->defaults(),JSON_THROW_ON_ERROR)]);
            $this->db->exec('DELETE FROM editions WHERE published=0');
            query($this->db,'INSERT INTO editions(body,published) VALUES(?,?)',[json_encode($content,JSON_THROW_ON_ERROR),(int)$publish]);
            $this->db->exec('DELETE FROM editions WHERE published=1 AND id NOT IN (SELECT id FROM editions WHERE published=1 ORDER BY id DESC LIMIT 20)');
            $this->db->exec('COMMIT');
        } catch (\Throwable $e) { $this->db->exec('ROLLBACK'); throw $e; }
    }
}
