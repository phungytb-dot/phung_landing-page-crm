<?php
declare(strict_types=1);
use Slim\Factory\AppFactory;
use Psr\Http\Message\ResponseInterface as Response;
use Slim\Psr7\Response as Reply;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;

if (PHP_SAPI==='cli-server') {
    $urlPath = rawurldecode((string)parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH));
    $asset = str_contains($urlPath,chr(0)) ? false : realpath(__DIR__.$urlPath);
    if ($asset && str_starts_with($asset,__DIR__.DIRECTORY_SEPARATOR) && is_file($asset)
        && preg_match('/\.(css|js|woff2?|svg|ico|png|jpe?g|webp|avif|gif)$/iD',$asset)) return false;
}
ini_set('display_errors','0');
umask(0077);
$root=dirname(__DIR__);
require $root.'/vendor/autoload.php';
require $root.'/src/db.php';
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
ini_set('session.use_strict_mode','1');
session_name('LP'.substr(hash('sha256',$root),0,12));
session_set_cookie_params(['secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off','httponly'=>true,'samesite'=>'Lax','path'=>'/']);
session_start();
$_SESSION['csrf'] ??= bin2hex(random_bytes(24));
$store=$root.'/storage';
$db=database("$store/database.sqlite");
$hash=trim((string)@file_get_contents("$store/admin.hash"));
require_once $root.'/src/identity.php';
$factor=new \Phung\SecondFactor($store);
$account=adminEmail(@file_get_contents("$store/admin.email"));
$auth=$account!=='' && $hash!=='' && hash_equals(loginFingerprint($account,$hash,$factor->generation()),$_SESSION['auth']??'') && time()-($_SESSION['last']??0)<1800;
if ($auth) $_SESSION['last']=time();
$states=['new'=>'Mới','contact'=>'Đang tư vấn','later'=>'Hẹn gọi lại','won'=>'Đã chốt','lost'=>'Từ chối'];
$twig=new Environment(new FilesystemLoader($root.'/resources'),['autoescape'=>'html']);
$log=new \Monolog\Logger('activity');
$log->pushHandler(new \Monolog\Handler\RotatingFileHandler($store.'/audit.log',30));
$container=new \DI\Container([
    PDO::class=>$db, Environment::class=>$twig, \Psr\Log\LoggerInterface::class=>$log,
]);
$content=$container->get(\Phung\Content::class);
$funnel=$container->get(\Phung\Funnel::class);
$twig->addGlobal('site',$content->published());
$twig->addGlobal('csrf',$_SESSION['csrf']);
$twig->addGlobal('states',$states);
$twig->addGlobal('hasOtp',$factor->enabled());
if ($auth) $twig->addGlobal('admin_email',$account);
$view=function(Response $r,string $name,array $data=[]) use($twig) {
    $r->getBody()->write($twig->render($name.'.twig',$data));
    return $r->withHeader('Content-Type','text/html; charset=utf-8');
};
function jump(Response $r,string $path): Response { return $r->withHeader('Location',$path)->withStatus(303); }
function result(Response $r,int $code,string $message,array $extra=[]): Response {
    $r->getBody()->write(json_encode(['ok'=>$code<300,'message'=>$message]+$extra,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE));
    return $r->withHeader('Content-Type','application/json; charset=utf-8')->withStatus($code);
}
require $root.'/src/SmtpService.php';
$smtp=new SmtpService($db,$twig,$store);
AppFactory::setContainer($container);
$app=AppFactory::create();
$routeParser=$app->getRouteCollector()->getRouteParser();
$twig->addFunction(new \Twig\TwigFunction('url_for',fn(string $name)=>$routeParser->urlFor($name)));
$app->get('/',[\Phung\Website::class,'home'])->setName('home');
$app->get('/robots.txt',[\Phung\Website::class,'robots']);
$app->get('/sitemap.xml',[\Phung\Website::class,'sitemap']);
$app->post('/api/event',[\Phung\Website::class,'event']);
require $root.'/src/leads.php';
require $root.'/src/admin.php';
$app->add(function($req,$handler) {
    if ($req->getMethod()==='POST' && !hash_equals($_SESSION['csrf'],field((array)$req->getParsedBody(),'_csrf')))
        return result(new Reply(),403,'Phiên đã hết hạn. Vui lòng tải lại trang.');
    return $handler->handle($req);
});
$app->add($container->get(\Phung\Audit::class));
$app->addRoutingMiddleware();
$app->addErrorMiddleware(false,true,true);
$app->run();
