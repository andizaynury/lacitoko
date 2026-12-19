<?php
declare(strict_types=1);
namespace App\Application\Controllers;

use App\Application\Services\InventoryService;
use App\Application\Support\Response;
use PDO;
use Psr\Http\Message\{ResponseInterface as Res, ServerRequestInterface as Req};

final class PurchaseController
{
    public function __construct(
        private PDO $db,
        private InventoryService $inv
    ) {}

    public function index(Req $req, Res $res): Res
    {
        $stmt = $this->db->query(
            'SELECT p.*, s.name AS supplier_name, u.name AS user_name
             FROM purchases p LEFT JOIN suppliers s ON s.id = p.supplier_id
             LEFT JOIN users u ON u.id = p.user_id
             ORDER BY p.purchased_at DESC LIMIT 100'
        );
        return Response::ok($res, $stmt->fetchAll());
    }

    public function store(Req $req, Res $res): Res
    {
        $d = (array)$req->getParsedBody();
        $items = $d['items'] ?? [];
        if (!$items) return Response::fail($res, 'Item pembelian kosong', 422);

        $this->db->beginTransaction();
        try {
            $this->db->prepare(
                'INSERT INTO purchases (reference_no,supplier_id,purchased_at,total,note,user_id,status)
                 VALUES (?,?,?,0,?,?,?)'
            )->execute([
                $d['reference_no'] ?? null, $d['supplier_id'] ?: null,
                $d['purchased_at'] ?? date('Y-m-d H:i:s'),
                $d['note'] ?? null, (int)$req->getAttribute('user_id'), 'received',
            ]);
            $purchaseId = (int)$this->db->lastInsertId();
            $total = 0;

            $itemStmt = $this->db->prepare(
                'INSERT INTO purchase_items (purchase_id,product_id,qty_base,qty_input,unit_name,cost_base,subtotal)
                 VALUES (?,?,?,?,?,?,?)'
            );
            foreach ($items as $it) {
                $pid = (int)$it['product_id'];
                $qtyBase = (float)$it['qty_base'];
                $costBase = (int)$it['cost_base'];
                $subtotal = (int) round($qtyBase * $costBase);
                $total += $subtotal;

                $this->inv->receiveStock(
                    $pid, $qtyBase, $costBase, 'purchase_in', 'purchase', $purchaseId,
                    (int)$req->getAttribute('user_id'), 'Pembelian stok'
                );
                $itemStmt->execute([
                    $purchaseId, $pid, $qtyBase, $qtyBase,
                    $it['unit_name'] ?? null, $costBase, $subtotal,
                ]);
            }
            $this->db->prepare('UPDATE purchases SET total = ? WHERE id = ?')->execute([$total, $purchaseId]);
            $this->db->commit();
            return Response::ok($res, ['id' => $purchaseId, 'total' => $total]);
        } catch (\Throwable $e) {
            $this->db->rollBack();
            return Response::fail($res, $e->getMessage(), 400);
        }
    }
}