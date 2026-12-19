<?php
declare(strict_types=1);
namespace App\Application\Controllers;

use App\Application\Services\SettingsService;
use App\Application\Support\Response;
use Psr\Http\Message\{ResponseInterface as Res, ServerRequestInterface as Req};

final class SettingsController
{
    public function __construct(private SettingsService $svc) {}

    public function index(Req $req, Res $res): Res
    {
        return Response::ok($res, $this->svc->all());
    }

    public function update(Req $req, Res $res): Res
    {
        $d = (array)$req->getParsedBody();
        $this->svc->update($d);
        return Response::ok($res);
    }
}