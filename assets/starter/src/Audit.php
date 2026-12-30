<?php
declare(strict_types=1);
namespace Phung;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Log\LoggerInterface;
use Slim\Routing\RouteContext;

final class Audit implements MiddlewareInterface {
    public function __construct(private LoggerInterface $log) {}
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface {
        $response=$handler->handle($request);
        $route=RouteContext::fromRequest($request)->getRoute();
        $pattern=$route?->getPattern()??'';
        if(str_starts_with($pattern,'/admin') && ($request->getMethod()==='POST'||$pattern==='/admin/export')){
            try {
                $this->log->info($pattern,['status'=>$response->getStatusCode(),'id'=>$route->getArgument('id')]);
            } catch (\Throwable) { error_log('Admin audit unavailable'); }
        }
        return $response;
    }
}
