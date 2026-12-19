<?php
declare(strict_types=1);
namespace App\Application\Controllers;

use App\Application\Services\DashboardService;
use App\Application\Support\Response;
use Psr\Http\Message\{ResponseInterface as Res, ServerRequestInterface as Req};

final class DashboardController
{
    public function __construct(private DashboardService $svc) {}

    public function index(Req $req, Res $res): Res
    {
        $q = $req->getQueryParams();
        $from = $q['from'] ?? date('Y-m-01');
        $to = $q['to'] ?? date('Y-m-d');
        return Response::ok($res, [
            'summary' => $this->svc->summary($from, $to),
            'highlights' => $this->svc->highlights(),
        ]);
    }
}