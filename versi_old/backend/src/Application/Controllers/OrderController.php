<?php
declare(strict_types=1);
namespace App\Application\Controllers;

use App\Application\Services\OrderService;
use App\Application\Support\Response;
use PDO;
use Psr\Http\Message\{ResponseInterface as Res, ServerRequestInterface as Req};

final class OrderController
{
    public function __construct(private OrderService $svc, private PDO $db) {}

    public function index(Req $req, Res $res): Res
    {
        $q = $req->getQueryParams();
        $where = ['1=1'];
        $params = [];
        if (!empty($q['status'])) { $where[] = 'status = ?'; $params[] = $q['status']; }
        if (!empty($q['payment_status'])) { $where[] = 'payment_status = ?'; $params[] = $q['payment_status']; }
        $whereSql = implode(' AND ', $where);

        $stmt = $this->db->prepare("SELECT * FROM orders WHERE $whereSql ORDER BY created_at DESC LIMIT 100");
        $stmt->execute($params);
        return Response::ok($res, $stmt->fetchAll());
    }

    public function show(Req $req, Res $res, array $args): Res
    {
        $s = $this->db->prepare('SELECT * FROM orders WHERE id = ?');
        $s->execute([(int)$args['id']]);
        $o = $s->fetch();
        if (!$o) return Response::fail($res, 'Tidak ditemukan', 404);
        $items = $this->db->prepare('SELECT * FROM order_items WHERE order_id = ?');
        $items->execute([$o['id']]);
        $o['items'] = $items->fetchAll();
        $pay = $this->db->prepare('SELECT * FROM payments WHERE order_id = ? ORDER BY id DESC LIMIT 1');
        $pay->execute([$o['id']]);
        $o['payment'] = $pay->fetch() ?: null;
        return Response::ok($res, $o);
    }

    public function verifyPayment(Req $req, Res $res, array $args): Res
    {
        try {
            $this->svc->verifyPayment((int)$args['id'], (int)$req->getAttribute('user_id'), true);
            return Response::ok($res);
        } catch (\Throwable $e) { return Response::fail($res, $e->getMessage(), 400); }
    }

    public function rejectPayment(Req $req, Res $res, array $args): Res
    {
        try {
            $d = (array)$req->getParsedBody();
            $this->svc->verifyPayment((int)$args['id'], (int)$req->getAttribute('user_id'), false, $d['reason'] ?? null);
            return Response::ok($res);
        } catch (\Throwable $e) { return Response::fail($res, $e->getMessage(), 400); }
    }

    public function updateStatus(Req $req, Res $res, array $args): Res
    {
        try {
            $d = (array)$req->getParsedBody();
            $this->svc->updateStatus((int)$args['id'], $d['status'] ?? '', (int)$req->getAttribute('user_id'));
            return Response::ok($res);
        } catch (\Throwable $e) { return Response::fail($res, $e->getMessage(), 400); }
    }
}