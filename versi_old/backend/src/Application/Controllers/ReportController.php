<?php
declare(strict_types=1);
namespace App\Application\Controllers;

use App\Application\Services\ReportService;
use App\Application\Support\Response;
use Psr\Http\Message\{ResponseInterface as Res, ServerRequestInterface as Req};

final class ReportController
{
    public function __construct(private ReportService $svc) {}

    private function range(Req $req): array
    {
        $q = $req->getQueryParams();
        return [$q['from'] ?? date('Y-m-01'), $q['to'] ?? date('Y-m-d')];
    }

    public function summary(Req $req, Res $res): Res
    {
        [$from, $to] = $this->range($req);
        return Response::ok($res, $this->svc->summary($from, $to));
    }

    public function products(Req $req, Res $res): Res
    {
        [$from, $to] = $this->range($req);
        return Response::ok($res, $this->svc->productReport($from, $to));
    }

    public function transactions(Req $req, Res $res): Res
    {
        [$from, $to] = $this->range($req);
        $q = $req->getQueryParams();
        return Response::ok($res, $this->svc->transactionList($from, $to, (int)($q['page'] ?? 1)));
    }

    public function exportCsv(Req $req, Res $res): Res
    {
        [$from, $to] = $this->range($req);
        $rows = $this->svc->transactionList($from, $to, 1, 10000);
        $out = "kode,tanggal,total,hpp,laba_kotor,metode,status,kasir\n";
        foreach ($rows as $r) {
            $out .= sprintf("%s,%s,%d,%d,%d,%s,%s,%s\n",
                $r['code'], $r['created_at'], $r['total'], $r['hpp_total'],
                $r['profit_gross'], $r['payment_method'], $r['status'], $r['kasir'] ?? '');
        }
        $res->getBody()->write($out);
        return $res->withHeader('Content-Type', 'text/csv')
                   ->withHeader('Content-Disposition', "attachment; filename=laporan-$from-$to.csv");
    }
}