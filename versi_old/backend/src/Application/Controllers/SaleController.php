<?php
declare(strict_types=1);
namespace App\Application\Controllers;

use App\Application\Services\SaleService;
use App\Application\Support\Response;
use PDO;
use Psr\Http\Message\{ResponseInterface as Res, ServerRequestInterface as Req};

final class SaleController
{
    public function __construct(private SaleService $svc, private PDO $db) {}

    public function store(Req $req, Res $res): Res
    {
        try {
            $d = (array)$req->getParsedBody();
            $result = $this->svc->create($d, (int)$req->getAttribute('user_id'));
            return Response::ok($res, $result);
        } catch (\Throwable $e) {
            return Response::fail($res, $e->getMessage(), 400);
        }
    }

    public function index(Req $req, Res $res): Res
    {
        $q = $req->getQueryParams();
        $page = max(1, (int)($q['page'] ?? 1));
        $perPage = min(100, max(1, (int)($q['per_page'] ?? 25)));
        $offset = ($page - 1) * $perPage;

        $where = ['1=1'];
        $params = [];
        if (!empty($q['from'])) { $where[] = 'DATE(s.created_at) >= ?'; $params[] = $q['from']; }
        if (!empty($q['to']))   { $where[] = 'DATE(s.created_at) <= ?'; $params[] = $q['to']; }
        if (!empty($q['status'])) { $where[] = 's.status = ?'; $params[] = $q['status']; }
        $whereSql = implode(' AND ', $where);

        $count = $this->db->prepare("SELECT COUNT(*) FROM sales s WHERE $whereSql");
        $count->execute($params);
        $total = (int)$count->fetchColumn();

        $stmt = $this->db->prepare(
            "SELECT s.*, u.name AS kasir_name
             FROM sales s LEFT JOIN users u ON u.id = s.user_id
             WHERE $whereSql ORDER BY s.created_at DESC LIMIT $perPage OFFSET $offset"
        );
        $stmt->execute($params);
        return Response::ok($res, $stmt->fetchAll(), ['total' => $total, 'page' => $page]);
    }

    public function show(Req $req, Res $res, array $args): Res
    {
        $id = (int)$args['id'];
        $s = $this->db->prepare('SELECT s.*, u.name AS kasir_name FROM sales s LEFT JOIN users u ON u.id=s.user_id WHERE s.id=?');
        $s->execute([$id]);
        $sale = $s->fetch();
        if (!$sale) return Response::fail($res, 'Tidak ditemukan', 404);
        $items = $this->db->prepare('SELECT * FROM sale_items WHERE sale_id = ?');
        $items->execute([$id]);
        $sale['items'] = $items->fetchAll();
        return Response::ok($res, $sale);
    }

    public function cancel(Req $req, Res $res, array $args): Res
    {
        try {
            $d = (array)$req->getParsedBody();
            $this->svc->cancel((int)$args['id'], (int)$req->getAttribute('user_id'), $d['reason'] ?? 'Tanpa alasan');
            return Response::ok($res);
        } catch (\Throwable $e) {
            return Response::fail($res, $e->getMessage(), 400);
        }
    }
}