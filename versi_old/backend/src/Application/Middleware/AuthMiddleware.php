<?php
declare(strict_types=1);
namespace App\Application\Middleware;

use App\Application\Support\Response;
use Psr\Http\Message\{ResponseInterface as Res, ServerRequestInterface as Req};
use Psr\Http\Server\{MiddlewareInterface, RequestHandlerInterface as Handler};
use Slim\Psr7\Response as SlimRes;

final class AuthMiddleware implements MiddlewareInterface
{
    public function process(Req $request, Handler $handler): Res
    {
        if (empty($_SESSION['user_id'])) {
            return Response::fail(new SlimRes(), 'Unauthorized', 401);
        }
        $request = $request->withAttribute('user_id', (int)$_SESSION['user_id']);
        $request = $request->withAttribute('user_role', $_SESSION['role'] ?? 'kasir');
        return $handler->handle($request);
    }
}