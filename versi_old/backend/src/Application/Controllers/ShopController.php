<?php
declare(strict_types=1);
namespace App\Application\Controllers;

use App\Application\Services\{OrderService, SettingsService};
use App\Application\Support\Response;
use PDO;
use Psr\Http\Message\{ResponseInterface as Res, ServerRequestInterface as Req};

final class ShopController
{
    public function __construct(
        private PDO $db,
        private OrderService $orderSvc,
        private SettingsService $settings
    ) {}

    public function products(Req $req, Res $res): Res
    {
        $q = $req->getQueryParams();
        $where = ['p.is_active = 1','p.deleted_at IS NULL','p.stock_base > 0'];
        $params = [];
        if (!empty($q['q'])) { $where[] = 'p.name LIKE ?'; $params[] = '%'.$q['q'].'%'; }
        if (!empty($q['category_id'])) { $where[] = 'p.category_id = ?'; $params[] = (int)$q['category_id']; }
        $whereSql = implode(' AND ', $where);

        $stmt = $this->db->prepare(
            "SELECT p.id,p.name,p.image_path,p.base_unit,p.stock_base,c.name AS category_name,
                    (SELECT MIN(price) FROM product_units pu WHERE pu.product_id=p.id AND pu.is_active=1) AS min_price
             FROM products p LEFT JOIN categories c ON c.id = p.category_id
             WHERE $whereSql ORDER BY p.name LIMIT 60"
        );
        $stmt->execute($params);
        return Response::ok($res, $stmt->fetchAll());
    }

    public function product(Req $req, Res $res, array $args): Res
    {
        $stmt = $this->db->prepare(
            'SELECT id,name,image_path,base_unit,stock_base FROM products WHERE id = ? AND is_active = 1 AND deleted_at IS NULL'
        );
        $stmt->execute([(int)$args['id']]);
        $p = $stmt->fetch();
        if (!$p) return Response::fail($res, 'Tidak ditemukan', 404);
        $u = $this->db->prepare('SELECT id,name,qty_in_base,price FROM product_units WHERE product_id = ? AND is_active = 1 ORDER BY qty_in_base');
        $u->execute([$p['id']]);
        $p['units'] = $u->fetchAll();
        return Response::ok($res, $p);
    }

    public function categories(Req $req, Res $res): Res
    {
        return Response::ok($res, $this->db->query(
            'SELECT id,name FROM categories WHERE is_active = 1 AND deleted_at IS NULL ORDER BY name'
        )->fetchAll());
    }

    public function settings(Req $req, Res $res): Res
    {
        return Response::ok($res, $this->settings->publicSettings());
    }

    public function createOrder(Req $req, Res $res): Res
    {
        try {
            $d = (array)$req->getParsedBody();
            // Server-side revalidation of prices & totals
            if (empty($d['recipient_name']) || empty($d['recipient_phone']) || empty($d['address'])) {
                return Response::fail($res, 'Nama penerima, telepon, dan alamat wajib diisi', 422);
            }
            if (!in_array($d['payment_method'] ?? '', ['qris','cod'], true)) {
                return Response::fail($res, 'Metode pembayaran tidak valid', 422);
            }
            $result = $this->orderSvc->create($d);
            return Response::ok($res, $result);
        } catch (\Throwable $e) {
            return Response::fail($res, $e->getMessage(), 400);
        }
    }

    public function trackOrder(Req $req, Res $res, array $args): Res
    {
        $stmt = $this->db->prepare('SELECT * FROM orders WHERE code = ?');
        $stmt->execute([$args['code']]);
        $o = $stmt->fetch();
        if (!$o) return Response::fail($res, 'Pesanan tidak ditemukan', 404);
        $items = $this->db->prepare('SELECT product_name_snapshot,unit_name_snapshot,qty_input,price_unit,subtotal FROM order_items WHERE order_id = ?');
        $items->execute([$o['id']]);
        $o['items'] = $items->fetchAll();
        unset($o['guest_token']);
        return Response::ok($res, $o);
    }

    public function uploadProof(Req $req, Res $res, array $args): Res
    {
        $stmt = $this->db->prepare('SELECT * FROM orders WHERE code = ?');
        $stmt->execute([$args['code']]);
        $o = $stmt->fetch();
        if (!$o) return Response::fail($res, 'Pesanan tidak ditemukan', 404);
        if ($o['payment_method'] !== 'qris') return Response::fail($res, 'Hanya untuk QRIS', 400);

        $files = $req->getUploadedFiles();
        if (empty($files['proof'])) return Response::fail($res, 'Bukti pembayaran wajib diunggah', 422);
        $file = $files['proof'];
        $ext = strtolower(pathinfo($file->getClientFilename(), PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg','jpeg','png','webp','pdf'], true)) return Response::fail($res, 'Format tidak didukung', 422);
        if ($file->getSize() > (($_ENV['MAX_UPLOAD_MB'] ?? 4) * 1024 * 1024)) return Response::fail($res, 'Ukuran terlalu besar', 422);

        $name = 'proof_' . bin2hex(random_bytes(10)) . '.' . $ext;
        $dir = $_ENV['UPLOAD_DIR'] . '/proofs';
        if (!is_dir($dir)) mkdir($dir, 0775, true);
        $file->moveTo($dir . '/' . $name);
        $path = '/uploads/proofs/' . $name;

        $this->db->beginTransaction();
        try {
            $this->db->prepare('UPDATE payments SET proof_path = ?, status = ? WHERE order_id = ?')
                ->execute([$path, 'pending_verification', $o['id']]);
            $this->db->prepare('UPDATE orders SET payment_status = ?, status = ? WHERE id = ?')
                ->execute(['pending_verification', 'waiting_verification', $o['id']]);
            $this->db->commit();
        } catch (\Throwable $e) { $this->db->rollBack(); throw $e; }

        (new \App\Application\Services\NotificationService($this->db))
            ->broadcast('payment_proof', 'Bukti pembayaran '.$o['code'], 'Menunggu verifikasi', '/admin/orders');

        return Response::ok($res, ['path' => $path]);
    }
}