<?php
declare(strict_types=1);
namespace App\Application\Services;

use PDO;

final class ProductService
{
    public function __construct(private PDO $db) {}

    public function list(array $filters = [], int $page = 1, int $perPage = 25): array
    {
        $where = ['p.deleted_at IS NULL'];
        $params = [];
        if (!empty($filters['q'])) {
            $where[] = '(p.name LIKE :q OR p.sku LIKE :q OR p.barcode LIKE :q)';
            $params['q'] = '%' . $filters['q'] . '%';
        }
        if (!empty($filters['category_id'])) {
            $where[] = 'p.category_id = :cat';
            $params['cat'] = (int)$filters['category_id'];
        }
        if (isset($filters['is_active']) && $filters['is_active'] !== '') {
            $where[] = 'p.is_active = :act';
            $params['act'] = (int)$filters['is_active'];
        }
        if (!empty($filters['low_stock'])) {
            $where[] = 'p.stock_base <= p.min_stock_base';
        }
        $whereSql = implode(' AND ', $where);

        $sortMap = [
            'name' => 'p.name', 'price' => 'p.avg_cost_base',
            'stock' => 'p.stock_base', 'created' => 'p.created_at',
        ];
        $sort = $sortMap[$filters['sort'] ?? 'created'] ?? 'p.created_at';
        $dir = (strtolower($filters['dir'] ?? 'desc') === 'asc') ? 'ASC' : 'DESC';

        $count = $this->db->prepare("SELECT COUNT(*) FROM products p WHERE $whereSql");
        $count->execute($params);
        $total = (int)$count->fetchColumn();

        $offset = max(0, ($page - 1) * $perPage);
        $sql = "SELECT p.*, c.name AS category_name
                FROM products p
                LEFT JOIN categories c ON c.id = p.category_id
                WHERE $whereSql
                ORDER BY $sort $dir
                LIMIT $perPage OFFSET $offset";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        // Attach units for list view (single query, no N+1)
        if ($rows) {
            $ids = array_column($rows, 'id');
            $in = implode(',', array_fill(0, count($ids), '?'));
            $u = $this->db->prepare("SELECT * FROM product_units WHERE product_id IN ($in) AND is_active = 1 ORDER BY qty_in_base ASC");
            $u->execute($ids);
            $byProduct = [];
            foreach ($u->fetchAll() as $unit) {
                $byProduct[$unit['product_id']][] = $unit;
            }
            foreach ($rows as &$r) {
                $r['units'] = $byProduct[$r['id']] ?? [];
            }
        }
        return ['items' => $rows, 'total' => $total, 'page' => $page, 'per_page' => $perPage];
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM products WHERE id = ? AND deleted_at IS NULL');
        $stmt->execute([$id]);
        $p = $stmt->fetch();
        if (!$p) return null;
        $u = $this->db->prepare('SELECT * FROM product_units WHERE product_id = ? AND is_active = 1 ORDER BY qty_in_base ASC');
        $u->execute([$id]);
        $p['units'] = $u->fetchAll();
        return $p;
    }

    public function create(array $data, ?int $userId): int
    {
        $this->db->prepare(
            'INSERT INTO products (category_id,name,sku,barcode,base_unit,stock_base,min_stock_base,avg_cost_base,image_path,is_active)
             VALUES (?,?,?,?,?,?,?,?,?,?)'
        )->execute([
            $data['category_id'] ?: null,
            $data['name'],
            $data['sku'] ?: null,
            $data['barcode'] ?: null,
            $data['base_unit'] ?? 'pcs',
            0, // stock starts at 0; use purchase or adjustment
            $data['min_stock_base'] ?? 0,
            0,
            $data['image_path'] ?? null,
            isset($data['is_active']) ? (int)$data['is_active'] : 1,
        ]);
        $id = (int)$this->db->lastInsertId();

        if (!empty($data['initial_stock']) && $data['initial_stock'] > 0) {
            $inv = new InventoryService($this->db);
            $inv->receiveStock($id, (float)$data['initial_stock'], (int)($data['initial_cost_base'] ?? 0),
                'initial', 'product', $id, $userId, 'Stok awal');
        }
        return $id;
    }

    public function update(int $id, array $data): void
    {
        $fields = ['category_id','name','sku','barcode','base_unit','min_stock_base','image_path','is_active'];
        $set = [];
        $params = [];
        foreach ($fields as $f) {
            if (array_key_exists($f, $data)) {
                $set[] = "$f = ?";
                $params[] = ($data[$f] === '' ? null : $data[$f]);
            }
        }
        if (!$set) return;
        $params[] = $id;
        $this->db->prepare('UPDATE products SET ' . implode(',', $set) . ' WHERE id = ?')
            ->execute($params);
    }

    public function softDelete(int $id): void
    {
        $this->db->prepare('UPDATE products SET deleted_at = NOW() WHERE id = ?')->execute([$id]);
    }

    public function bulkSoftDelete(array $ids): int
    {
        if (!$ids) return 0;
        $in = implode(',', array_fill(0, count($ids), '?'));
        $this->db->prepare("UPDATE products SET deleted_at = NOW() WHERE id IN ($in)")->execute($ids);
        return count($ids);
    }

    public function addUnit(int $productId, array $data): int
    {
        $this->db->prepare(
            'INSERT INTO product_units (product_id,name,qty_in_base,price,is_active) VALUES (?,?,?,?,1)'
        )->execute([$productId, $data['name'], $data['qty_in_base'], $data['price']]);
        return (int)$this->db->lastInsertId();
    }

    public function removeUnit(int $productId, int $unitId): void
    {
        $this->db->prepare('UPDATE product_units SET is_active = 0 WHERE id = ? AND product_id = ?')
            ->execute([$unitId, $productId]);
    }
}