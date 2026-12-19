<?php
declare(strict_types=1);
namespace App\Application\Services;

use PDO;
use RuntimeException;

/**
 * Central place for stock mutations.
 * All updates must go through this service so movements are recorded
 * and avg_cost_base (moving weighted average) stays correct.
 */
final class InventoryService
{
    public function __construct(private PDO $db) {}

    /**
     * Add stock and update moving average cost.
     * @return array{avg_cost_base:int, stock_base:float}
     */
    public function receiveStock(
        int $productId,
        float $qtyBase,
        int $costBase,
        string $type,
        ?string $refType,
        ?int $refId,
        ?int $userId,
        ?string $note = null
    ): array {
        if ($qtyBase <= 0) throw new RuntimeException('qty harus > 0');

        $p = $this->lockProduct($productId);
        $stockBefore = (float)$p['stock_base'];
        $avgBefore   = (int)$p['avg_cost_base'];

        $newStock = $stockBefore + $qtyBase;
        $newAvg = $newStock > 0
            ? (int) round((($stockBefore * $avgBefore) + ($qtyBase * $costBase)) / $newStock)
            : $costBase;

        $this->db->prepare('UPDATE products SET stock_base = ?, avg_cost_base = ? WHERE id = ?')
            ->execute([$newStock, $newAvg, $productId]);

        $this->logMovement($productId, $type, $qtyBase, $costBase,
            $stockBefore, $newStock, $refType, $refId, $userId, $note);

        return ['avg_cost_base' => $newAvg, 'stock_base' => $newStock];
    }

    /**
     * Deduct stock at current moving average cost.
     * Returns the avg_cost_base at time of deduction (for HPP snapshot).
     */
    public function deductStock(
        int $productId,
        float $qtyBase,
        string $type,
        ?string $refType,
        ?int $refId,
        ?int $userId,
        ?string $note = null,
        bool $allowNegative = false
    ): int {
        if ($qtyBase <= 0) throw new RuntimeException('qty harus > 0');

        $p = $this->lockProduct($productId);
        $stockBefore = (float)$p['stock_base'];
        $avgCost = (int)$p['avg_cost_base'];

        if (!$allowNegative && $stockBefore - $qtyBase < -0.0005) {
            throw new RuntimeException("Stok {$p['name']} tidak cukup (tersisa $stockBefore)");
        }

        $newStock = $stockBefore - $qtyBase;
        $this->db->prepare('UPDATE products SET stock_base = ? WHERE id = ?')
            ->execute([$newStock, $productId]);

        $this->logMovement($productId, $type, -$qtyBase, $avgCost,
            $stockBefore, $newStock, $refType, $refId, $userId, $note);

        return $avgCost;
    }

    public function adjustStock(int $productId, float $qtyBaseDelta, ?int $userId, string $reason): void
    {
        $p = $this->lockProduct($productId);
        $stockBefore = (float)$p['stock_base'];
        $newStock = $stockBefore + $qtyBaseDelta;
        if ($newStock < 0) throw new RuntimeException('Penyesuaian menghasilkan stok negatif');
        $this->db->prepare('UPDATE products SET stock_base = ? WHERE id = ?')
            ->execute([$newStock, $productId]);
        $this->logMovement($productId, 'adjustment', $qtyBaseDelta, (int)$p['avg_cost_base'],
            $stockBefore, $newStock, 'adjustment', null, $userId, $reason);
    }

    private function lockProduct(int $id): array
    {
        $stmt = $this->db->prepare('SELECT id,name,stock_base,avg_cost_base FROM products WHERE id = ? FOR UPDATE');
        $stmt->execute([$id]);
        $p = $stmt->fetch();
        if (!$p) throw new RuntimeException('Produk tidak ditemukan');
        return $p;
    }

    private function logMovement(
        int $productId, string $type, float $qtyBase, int $costBase,
        float $before, float $after, ?string $refType, ?int $refId,
        ?int $userId, ?string $note
    ): void {
        $this->db->prepare(
            'INSERT INTO inventory_movements
             (product_id,type,qty_base,cost_base,stock_before_base,stock_after_base,
              reference_type,reference_id,note,user_id)
             VALUES (?,?,?,?,?,?,?,?,?,?)'
        )->execute([$productId,$type,$qtyBase,$costBase,$before,$after,$refType,$refId,$note,$userId]);
    }
}