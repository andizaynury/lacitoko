<?php
declare(strict_types=1);
namespace App\Application\Middleware;

use App\Application\Support\Response;
use Psr\Http\Message\{ResponseInterface as Res, ServerRequestInterface as Req};
use Psr\Http\Server\{MiddlewareInterface, RequestHandlerInterface as Handler};
use Slim\Psr7\Response as SlimRes;

/**
 * CSRF mitigation for cookie-based sessions.
 * All state-changing requests from the SPA must include
 * header  X-Requested-With: XMLHttpRequest.
 * Cross-site HTML forms cannot set custom headers.
 */
final class CsrfMiddleware implements MiddlewareInterface
{
    public function process(Req $request, Handler $handler): Res
    {
        $method = strtoupper($request->getMethod());
        if (in_array($method, ['GET','HEAD','OPTIONS'], true)) {
            return $handler->handle($request);
        }
        if (strtolower($request->getHeaderLine('X-Requested-With')) !== 'xmlhttprequest') {
            return Response::fail(new SlimRes(), 'CSRF check failed', 419);
        }
        return $handler->handle($request);
    }
}