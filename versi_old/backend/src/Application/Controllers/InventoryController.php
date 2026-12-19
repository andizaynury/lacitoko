<?php
declare(strict_types=1);
namespace App\Application\Controllers;

use App\Application\Services\InventoryService;
use App\Application\Support\Response;
use PDO;
use Psr\Http\Message\{ResponseInterface as Res, ServerRequestInterface as Req};

final class InventoryController
{
    public function __construct(private PDO $db, private InventoryService $inv) {}

    public function movements(Req $req, Res $res): Res
    {
        $q = $req->getQueryParams();
        $where = ['1=1'];
        $params = [];
        if (!empty($q['product_id'])) { $where[] = 'm.product_id = ?'; $params[] = (int)$q['product_id']; }
        if (!empty($q['type'])) { $where[] = 'm.type = ?'; $params[] = $q['type']; }
        $whereSql = implode(' AND ', $where);
        $stmt = $this->db->prepare(
            "SELECT m.*, p.name AS product_name, u.name AS user_name
             FROM inventory_movements m
             LEFT JOIN products p ON p.id = m.product_id
             LEFT JOIN users u ON u.id = m.user_id
             WHERE $whereSql ORDER BY m.created_at DESC LIMIT 200"
        );
        $stmt->execute($params);
        return Response::ok($res, $stmt->fetchAll());
    }

    public function adjust(Req $req, Res $res): Res
    {
        $d = (array)$req->getParsedBody();
        if (empty($d['product_id']) || !isset($d['qty_delta']) || empty($d['reason'])) {
            return Response::fail($res, 'product_id, qty_delta, reason wajib diisi', 422);
        }
        try {
            $this->inv->adjustStock(
                (int)$d['product_id'], (float)$d['qty_delta'],
                (int)$req->getAttribute('user_id'), (string)$d['reason']
            );
            return Response::ok($res);
        } catch (\Throwable $e) { return Response::fail($res, $e->getMessage(), 400); }
    }
}