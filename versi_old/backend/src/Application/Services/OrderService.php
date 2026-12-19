<?php
declare(strict_types=1);
namespace App\Application\Services;

use PDO;
use RuntimeException;

/**
 * Customer order lifecycle.
 * Stock is reserved on order creation (order_out) and restored on cancel.
 * A `sale` row is only created when the order reaches status = 'completed'.
 */
final class OrderService
{
    public function __construct(
        private PDO $db,
        private InventoryService $inv,
        private NotificationService $notif
    ) {}

    public function create(array $payload): array
    {
        $items = $payload['items'] ?? [];
        if (!$items) throw new RuntimeException('Keranjang kosong');

        $this->db->beginTransaction();
        try {
            $subtotal = 0;
            $resolved = [];

            foreach ($items as $it) {
                $pid = (int)($it['product_id'] ?? 0);
                $unitId = (int)($it['unit_id'] ?? 0);
                $qtyInput = (float)($it['qty'] ?? 0);
                if ($pid <= 0 || $qtyInput <= 0) throw new RuntimeException('Item tidak valid');

                $p = $this->db->prepare('SELECT id,name FROM products WHERE id = ? AND is_active = 1 AND deleted_at IS NULL');
                $p->execute([$pid]);
                $prod = $p->fetch();
                if (!$prod) throw new RuntimeException("Produk #$pid tidak tersedia");

                $u = $this->db->prepare('SELECT * FROM product_units WHERE id = ? AND product_id = ? AND is_active = 1');
                $u->execute([$unitId, $pid]);
                $unit = $u->fetch();
                if (!$unit) throw new RuntimeException("Satuan tidak ditemukan");

                $qtyBase = $qtyInput * (float)$unit['qty_in_base'];
                $priceUnit = (int)$unit['price'];
                $lineTotal = (int) round($qtyInput * $priceUnit);

                $costBase = $this->inv->deductStock(
                    $pid, $qtyBase, 'order_out', 'order', null, null, 'Reservasi pesanan customer'
                );

                $resolved[] = [
                    'product_id' => $pid,
                    'unit_id' => $unitId,
                    'product_name_snapshot' => $prod['name'],
                    'unit_name_snapshot' => $unit['name'],
                    'qty_input' => $qtyInput,
                    'qty_base' => $qtyBase,
                    'price_unit' => $priceUnit,
                    'cost_base' => $costBase,
                    'subtotal' => $lineTotal,
                ];
                $subtotal += $lineTotal;
            }

            $shipping = (int)($payload['shipping_fee'] ?? 0);
            $total = $subtotal + $shipping;

            $code = 'O-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));
            $guestToken = bin2hex(random_bytes(16));

            $this->db->prepare(
                'INSERT INTO orders
                 (code,guest_token,customer_id,recipient_name,recipient_phone,address,note,lat,lng,
                  subtotal,discount,shipping_fee,total,payment_method,payment_status,status)
                 VALUES (?,?,?,?,?,?,?,?,?,?,0,?,?,?,?,?)'
            )->execute([
                $code, $guestToken, $payload['customer_id'] ?? null,
                $payload['recipient_name'], $payload['recipient_phone'],
                $payload['address'], $payload['note'] ?? null,
                $payload['lat'] ?? null, $payload['lng'] ?? null,
                $subtotal, $shipping, $total,
                $payload['payment_method'] ?? 'cod',
                ($payload['payment_method'] === 'cod') ? 'unpaid' : 'unpaid',
                ($payload['payment_method'] === 'cod') ? 'waiting_process' : 'waiting_payment',
            ]);
            $orderId = (int)$this->db->lastInsertId();

            $itemStmt = $this->db->prepare(
                'INSERT INTO order_items
                 (order_id,product_id,unit_id,product_name_snapshot,unit_name_snapshot,
                  qty_input,qty_base,price_unit,cost_base,subtotal)
                 VALUES (?,?,?,?,?,?,?,?,?,?)'
            );
            foreach ($resolved as $r) {
                $itemStmt->execute([
                    $orderId, $r['product_id'], $r['unit_id'], $r['product_name_snapshot'],
                    $r['unit_name_snapshot'], $r['qty_input'], $r['qty_base'],
                    $r['price_unit'], $r['cost_base'], $r['subtotal'],
                ]);
            }

            $this->db->prepare(
                'INSERT INTO payments (order_id,method,amount,status) VALUES (?,?,?,?)'
            )->execute([
                $orderId, $payload['payment_method'], $total,
                $payload['payment_method'] === 'cod' ? 'unpaid' : 'unpaid',
            ]);

            // link movements
            $this->db->prepare("UPDATE inventory_movements SET reference_id = ?
                WHERE reference_type='order' AND reference_id IS NULL AND product_id IN ("
                . implode(',', array_column($resolved, 'product_id')) . ")"
            )->execute([$orderId]);

            $this->notif->broadcast(
                'order_new',
                'Pesanan baru ' . $code,
                $payload['recipient_name'] . ' — ' . $total,
                '/admin/orders'
            );

            $this->db->commit();
            return ['id' => $orderId, 'code' => $code, 'guest_token' => $guestToken, 'total' => $total];
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function verifyPayment(int $orderId, int $adminId, bool $approve, ?string $reason = null): void
    {
        $this->db->beginTransaction();
        try {
            $o = $this->db->prepare('SELECT * FROM orders WHERE id = ? FOR UPDATE');
            $o->execute([$orderId]);
            $order = $o->fetch();
            if (!$order) throw new RuntimeException('Order tidak ditemukan');
            if ($order['status'] === 'cancelled') throw new RuntimeException('Order sudah dibatalkan');

            if ($approve) {
                $this->db->prepare(
                    'UPDATE orders SET payment_status = ?, status = ? WHERE id = ?'
                )->execute(['paid', 'waiting_process', $orderId]);
                $this->db->prepare(
                    'UPDATE payments SET status = ?, verified_by = ?, verified_at = NOW() WHERE order_id = ?'
                )->execute(['paid', $adminId, $orderId]);
            } else {
                $this->db->prepare(
                    'UPDATE orders SET payment_status = ?, status = ? WHERE id = ?'
                )->execute(['rejected', 'waiting_payment', $orderId]);
                $this->db->prepare(
                    'UPDATE payments SET status = ?, verified_by = ?, verified_at = NOW(), rejection_reason = ? WHERE order_id = ?'
                )->execute(['rejected', $adminId, $reason, $orderId]);
            }
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function updateStatus(int $orderId, string $status, int $adminId): void
    {
        $allowed = ['waiting_payment','waiting_verification','waiting_process','preparing','delivering','completed','cancelled'];
        if (!in_array($status, $allowed, true)) throw new RuntimeException('Status tidak valid');

        $this->db->beginTransaction();
        try {
            $o = $this->db->prepare('SELECT * FROM orders WHERE id = ? FOR UPDATE');
            $o->execute([$orderId]);
            $order = $o->fetch();
            if (!$order) throw new RuntimeException('Order tidak ditemukan');

            if ($status === 'cancelled' && $order['status'] !== 'cancelled') {
                // restore stock
                $items = $this->db->prepare('SELECT * FROM order_items WHERE order_id = ?');
                $items->execute([$orderId]);
                foreach ($items->fetchAll() as $it) {
                    $this->inv->receiveStock(
                        (int)$it['product_id'], (float)$it['qty_base'], (int)$it['cost_base'],
                        'cancel_in', 'order_cancel', $orderId, $adminId,
                        "Batal order {$order['code']}"
                    );
                }
            }

            if ($status === 'completed' && !$order['sale_id']) {
                // create sale record (stock already moved at order creation)
                $items = $this->db->prepare('SELECT * FROM order_items WHERE order_id = ?');
                $items->execute([$orderId]);
                $items = $items->fetchAll();
                $hppTotal = 0;
                foreach ($items as $it) $hppTotal += (int) round($it['qty_base'] * $it['cost_base']);

                $code = 'S-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));
                $this->db->prepare(
                    'INSERT INTO sales
                     (code,user_id,customer_id,order_id,subtotal,discount,total,hpp_total,profit_gross,
                      paid_amount,change_amount,payment_method,status,note)
                     VALUES (?,?,?,?,?,0,?,?,?,?,0,?,?,?)'
                )->execute([
                    $code, $adminId, $order['customer_id'], $orderId,
                    $order['subtotal'], $order['total'],
                    $hppTotal, $order['total'] - $hppTotal,
                    $order['total'], $order['payment_method'], 'completed',
                    "Dari order {$order['code']}",
                ]);
                $saleId = (int)$this->db->lastInsertId();

                $st = $this->db->prepare(
                    'INSERT INTO sale_items
                     (sale_id,product_id,unit_id,product_name_snapshot,unit_name_snapshot,
                      qty_input,qty_base,price_unit,cost_base,subtotal,hpp_subtotal,discount,total)
                     VALUES (?,?,?,?,?,?,?,?,?,?,?,0,?)'
                );
                foreach ($items as $it) {
                    $st->execute([
                        $saleId, $it['product_id'], $it['unit_id'], $it['product_name_snapshot'],
                        $it['unit_name_snapshot'], $it['qty_input'], $it['qty_base'],
                        $it['price_unit'], $it['cost_base'], $it['subtotal'],
                        (int)round($it['qty_base'] * $it['cost_base']), $it['subtotal'],
                    ]);
                }
                $this->db->prepare('UPDATE orders SET sale_id = ? WHERE id = ?')->execute([$saleId, $orderId]);
            }

            $this->db->prepare('UPDATE orders SET status = ? WHERE id = ?')->execute([$status, $orderId]);
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
}