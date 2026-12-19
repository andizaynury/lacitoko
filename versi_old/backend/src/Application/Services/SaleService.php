<?php
declare(strict_types=1);
namespace App\Application\Services;

use PDO;
use RuntimeException;

/**
 * Creates POS sale: deducts stock, snapshots price & HPP, records financials.
 * Entire operation runs inside a single DB transaction.
 */
final class SaleService
{
    public function __construct(private PDO $db, private InventoryService $inv) {}

    public function create(array $payload, int $userId): array
    {
        $items = $payload['items'] ?? [];
        if (!$items) throw new RuntimeException('Keranjang kosong');

        $this->db->beginTransaction();
        try {
            $subtotal = 0;
            $hppTotal = 0;
            $resolved = [];

            foreach ($items as $it) {
                $pid = (int)($it['product_id'] ?? 0);
                $unitId = (int)($it['unit_id'] ?? 0);
                $qtyInput = (float)($it['qty'] ?? 0);
                if ($pid <= 0 || $qtyInput <= 0) throw new RuntimeException('Item tidak valid');

                $p = $this->db->prepare('SELECT id,name,stock_base FROM products WHERE id = ? AND deleted_at IS NULL');
                $p->execute([$pid]);
                $prod = $p->fetch();
                if (!$prod) throw new RuntimeException("Produk #$pid tidak ditemukan");

                $u = $this->db->prepare('SELECT * FROM product_units WHERE id = ? AND product_id = ? AND is_active = 1');
                $u->execute([$unitId, $pid]);
                $unit = $u->fetch();
                if (!$unit) throw new RuntimeException("Satuan untuk {$prod['name']} tidak ditemukan");

                $qtyBase = $qtyInput * (float)$unit['qty_in_base'];
                $priceUnit = (int)$unit['price'];
                $lineSubtotal = (int) round($qtyInput * $priceUnit);

                // Deduct + capture HPP snapshot at current moving average
                $costBase = $this->inv->deductStock(
                    $pid, $qtyBase, 'sale_out', 'sale', null, $userId,
                    'Penjualan POS'
                );
                $lineHpp = (int) round($qtyBase * $costBase);

                $resolved[] = [
                    'product_id' => $pid,
                    'unit_id' => $unitId,
                    'product_name_snapshot' => $prod['name'],
                    'unit_name_snapshot' => $unit['name'],
                    'qty_input' => $qtyInput,
                    'qty_base' => $qtyBase,
                    'price_unit' => $priceUnit,
                    'cost_base' => $costBase,
                    'subtotal' => $lineSubtotal,
                    'hpp_subtotal' => $lineHpp,
                ];
                $subtotal += $lineSubtotal;
                $hppTotal += $lineHpp;
            }

            $discount = max(0, (int)($payload['discount'] ?? 0));
            $discount = min($discount, $subtotal);
            $total = $subtotal - $discount;
            $paid = (int)($payload['paid_amount'] ?? $total);
            $change = max(0, $paid - $total);

            $code = 'S-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));

            $this->db->prepare(
                'INSERT INTO sales
                 (code,user_id,customer_id,subtotal,discount,total,hpp_total,profit_gross,
                  paid_amount,change_amount,payment_method,status,note)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)'
            )->execute([
                $code, $userId, $payload['customer_id'] ?? null,
                $subtotal, $discount, $total, $hppTotal, $total - $hppTotal,
                $paid, $change,
                $payload['payment_method'] ?? 'cash',
                'completed',
                $payload['note'] ?? null,
            ]);
            $saleId = (int)$this->db->lastInsertId();

            $stmtItem = $this->db->prepare(
                'INSERT INTO sale_items
                 (sale_id,product_id,unit_id,product_name_snapshot,unit_name_snapshot,
                  qty_input,qty_base,price_unit,cost_base,subtotal,hpp_subtotal,discount,total)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)'
            );
            // Distribute discount proportionally for reporting clarity
            $remainingDiscount = $discount;
            foreach ($resolved as $i => $r) {
                $lineDiscount = 0;
                if ($i === count($resolved) - 1) {
                    $lineDiscount = $remainingDiscount;
                } elseif ($subtotal > 0) {
                    $lineDiscount = (int) round($discount * ($r['subtotal'] / $subtotal));
                    $remainingDiscount -= $lineDiscount;
                }
                $lineTotal = $r['subtotal'] - $lineDiscount;
                $stmtItem->execute([
                    $saleId, $r['product_id'], $r['unit_id'], $r['product_name_snapshot'],
                    $r['unit_name_snapshot'], $r['qty_input'], $r['qty_base'], $r['price_unit'],
                    $r['cost_base'], $r['subtotal'], $r['hpp_subtotal'], $lineDiscount, $lineTotal,
                ]);
            }

            // update movement reference_id after sale row created
            $this->db->prepare("UPDATE inventory_movements SET reference_id = ?
                WHERE reference_type = 'sale' AND reference_id IS NULL
                  AND product_id IN (" . implode(',', array_column($resolved, 'product_id')) . ")"
            )->execute([$saleId]);

            $this->db->commit();
            return ['id' => $saleId, 'code' => $code, 'total' => $total,
                    'hpp_total' => $hppTotal, 'profit_gross' => $total - $hppTotal,
                    'change' => $change];
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function cancel(int $saleId, int $userId, string $reason): void
    {
        $this->db->beginTransaction();
        try {
            $s = $this->db->prepare('SELECT * FROM sales WHERE id = ? FOR UPDATE');
            $s->execute([$saleId]);
            $sale = $s->fetch();
            if (!$sale || $sale['status'] !== 'completed') {
                throw new RuntimeException('Transaksi tidak bisa dibatalkan');
            }
            $items = $this->db->prepare('SELECT * FROM sale_items WHERE sale_id = ?');
            $items->execute([$saleId]);
            foreach ($items->fetchAll() as $it) {
                $this->inv->receiveStock(
                    (int)$it['product_id'],
                    (float)$it['qty_base'],
                    (int)$it['cost_base'],
                    'cancel_in', 'sale_cancel', $saleId, $userId,
                    "Pembatalan {$sale['code']}: $reason"
                );
            }
            $this->db->prepare('UPDATE sales SET status = ?, cancelled_at = NOW(), cancelled_by = ? WHERE id = ?')
                ->execute(['cancelled', $userId, $saleId]);
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
}