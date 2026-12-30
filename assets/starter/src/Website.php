<?php
declare(strict_types=1);
namespace Phung;

use PDO;
use Twig\Environment;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Message\ResponseInterface as Response;

final class Website {
    public function __construct(private Content $content,private Funnel $funnel,private Environment $twig,private PDO $db) {}
    private function render(Response $r,array $site,bool $preview,string $id=''): Response {
        $schema=['@context'=>'https://schema.org','@type'=>'WebPage','name'=>$site['title'],
            'description'=>$site['meta']?:$site['description'],'inLanguage'=>'vi',
            'publisher'=>['@type'=>'Organization','name'=>$site['brand']]];
        if ($site['domain']) $schema['url']=$site['domain'].'/';
        $enabled=array_values(array_filter($site['sections'],fn($b)=>$b['active']));
        $banner=($enabled[0]['type']??'')==='announcement'?array_shift($enabled):null;
        $anchors=[];
        foreach ($enabled as $i=>$section) $anchors[$section['type']]??='section-'.($i+1);
        $html=$this->twig->render('landing.twig',[
            'site'=>$site,'preview'=>$preview,'pageId'=>$id,'blocks'=>$enabled,'banner'=>$banner,'anchors'=>$anchors,
            'schema'=>json_encode($schema,JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES)
        ]);
        $r->getBody()->write($html);
        return $r->withHeader('Content-Type','text/html; charset=utf-8');
    }
    public function home(Request $req,Response $r): Response {
        $q=$req->getQueryParams();
        $id=$req->getMethod()==='GET'?$this->funnel->open(mb_substr(field($q,'utm_source'),0,150),mb_substr(field($q,'utm_campaign'),0,150)):'';
        return $this->render($r,$this->content->published(),false,$id);
    }
    public function preview(Request $req,Response $r): Response {
        return $this->render($r->withHeader('X-Robots-Tag','noindex, nofollow'),$this->content->draft(),true);
    }
    public function robots(Request $req,Response $r): Response {
        $domain=$this->content->published()['domain'];
        $r->getBody()->write("User-agent: *\n".($domain?"Allow: /\nDisallow: /admin\nDisallow: /api/\nSitemap: $domain/sitemap.xml\n":"Disallow: /\n"));
        return $r->withHeader('Content-Type','text/plain; charset=utf-8');
    }
    public function sitemap(Request $req,Response $r): Response {
        $d=htmlspecialchars($this->content->published()['domain'],ENT_XML1,'UTF-8');
        $r->getBody()->write('<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'.($d?"<url><loc>$d/</loc></url>":'').'</urlset>');
        return $r->withHeader('Content-Type','application/xml; charset=utf-8');
    }
    public function event(Request $req,Response $r): Response {
        $data=(array)$req->getParsedBody();
        $name=field($data,'event');
        if (!in_array($name,['start','click'],true)||!$this->funnel->event(field($data,'page_id'),$name))
            return result($r,422,'Sự kiện không hợp lệ.');
        return $r->withStatus(204);
    }
    public function inspect(Request $req,Response $r): Response {
        try {
            $draft=$this->content->validate((array)$req->getParsedBody(),false);
            return $this->render($r->withHeader('X-Robots-Tag','noindex, nofollow'),$draft,true);
        } catch (\InvalidArgumentException $e) {return result($r,422,$e->getMessage());}
    }
    public function save(Request $req,Response $r): Response {
        $p=(array)$req->getParsedBody();
        $action=field($p,'action');
        try {
            if (!in_array($action,['draft','publish','restore'],true)) throw new \InvalidArgumentException('Chọn thao tác lưu.');
            $data=$action==='restore'?$this->content->version((int)field($p,'version')):$this->content->validate($p,$action==='publish');
            $this->content->save($data,$action==='publish',(int)field($p,'revision'));
        } catch (\InvalidArgumentException $e){return result($r,422,$e->getMessage());}
        return backToList($req,$r,match($action){
            'publish'=>'Đã xuất bản landing page','restore'=>'Đã đưa bản cũ vào nháp. Xem trước rồi xuất bản khi sẵn sàng.',
            default=>'Đã lưu nháp. Trang công khai vẫn giữ nguyên.'
        },'studio');
    }
    public function media(Request $req,Response $r): Response {
        $file=$req->getUploadedFiles()['image']??null;
        if (!function_exists('imagewebp')) return result($r,422,'Cần GD hỗ trợ WebP. Bạn cũng có thể dùng URL HTTPS.');
        if (!$file instanceof \Psr\Http\Message\UploadedFileInterface || $file->getError()!==UPLOAD_ERR_OK || $file->getSize()>4194304)
            return result($r,422,'Chọn một ảnh tối đa 4 MB, trong giới hạn máy chủ.');
        $raw=(string)$file->getStream();
        $info=@getimagesizefromstring($raw);
        if(!$info || !in_array($info[2],[IMAGETYPE_PNG,IMAGETYPE_JPEG,IMAGETYPE_WEBP],true) || $info[0]*$info[1]>12000000)
            return result($r,422,'Ảnh JPEG, PNG hoặc WebP, tối đa 12 triệu điểm ảnh.');
        $img=@imagecreatefromstring($raw);
        if(!$img) return result($r,422,'Ảnh không đọc được.');
        if($info[0]>1800) $img=imagescale($img,1800);
        $dir=dirname(__DIR__).'/public/media';
        if(!is_dir($dir) && !mkdir($dir,0755,true)) return result($r,500,'Không ghi được thư mục ảnh.');
        $name=bin2hex(random_bytes(16)).'.webp';
        if(!imagewebp($img,"$dir/$name",84) || !@filesize("$dir/$name")) return result($r,500,'Chưa lưu được ảnh.');
        return result($r,201,'/media/'.$name);
    }
    public function spend(Request $req,Response $r): Response {
        $p=(array)$req->getParsedBody();
        $day=field($p,'day');$amount=field($p,'amount');
        $keys=[$day,field($p,'source'),field($p,'campaign')];
        if (!isDay($day) || !preg_match('/^\d{1,12}$/D',$amount) || max(mb_strlen($keys[1]),mb_strlen($keys[2]))>150)
            return result($r,422,'Kiểm tra ngày, nguồn, chiến dịch và chi phí.');
        if ((int)$amount===0) query($this->db,'DELETE FROM costs WHERE day=? AND source=? AND campaign=?',$keys);
        else query($this->db,'INSERT OR REPLACE INTO costs(day,source,campaign,amount) VALUES(?,?,?,?)',[...$keys,(int)$amount]);
        return backToList($req,$r,'Đã cập nhật chi phí','reports');
    }
}
