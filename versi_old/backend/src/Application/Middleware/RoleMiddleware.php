<?php
declare(strict_types=1);
namespace App\Application\Middleware;

use App\Application\Support\Response;
use Psr\Http\Message\{ResponseInterface as Res, ServerRequestInterface as Req};
use Psr\Http\Server\{MiddlewareInterface, RequestHandlerInterface as Handler};
use Slim\Psr7\Response as SlimRes;

final class RoleMiddleware implements MiddlewareInterface
{
    public function __construct(private array $allowed) {}

    public function process(Req $request, Handler $handler): Res
    {
        $role = $request->getAttribute('user_role');
        if (!in_array($role, $this->allowed, true)) {
            return Response::fail(new SlimRes(), 'Forbidden', 403);
        }
        return $handler->handle($request);
    }
}