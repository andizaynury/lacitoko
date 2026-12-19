<?php
declare(strict_types=1);
namespace App\Application\Controllers;

use App\Application\Services\NotificationService;
use App\Application\Support\Response;
use Psr\Http\Message\{ResponseInterface as Res, ServerRequestInterface as Req};

final class NotificationController
{
    public function __construct(private NotificationService $svc) {}

    public function index(Req $req, Res $res): Res
    {
        $uid = (int)$req->getAttribute('user_id');
        return Response::ok($res, [
            'items' => $this->svc->listFor($uid),
            'unread' => $this->svc->unreadCount($uid),
        ]);
    }

    public function readAll(Req $req, Res $res): Res
    {
        $this->svc->readAll((int)$req->getAttribute('user_id'));
        return Response::ok($res);
    }

    public function readOne(Req $req, Res $res, array $args): Res
    {
        $this->svc->readOne((int)$args['id'], (int)$req->getAttribute('user_id'));
        return Response::ok($res);
    }
}