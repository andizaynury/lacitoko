<?php
declare(strict_types=1);
namespace App\Application\Controllers;

use App\Application\Services\ProductService;
use App\Application\Support\{Response, Validator};
use Psr\Http\Message\{ResponseInterface as Res, ServerRequestInterface as Req};

final class ProductController
{
    public function __construct(private ProductService $svc, private Validator $v) {}

    public function index(Req $req, Res $res): Res
    {
        $q = $req->getQueryParams();
        $page = max(1, (int)($q['page'] ?? 1));
        $perPage = min(200, max(1, (int)($q['per_page'] ?? 25)));
        $result = $this->svc->list($q, $page, $perPage);
        return Response::ok($res, $result['items'], [
            'total' => $result['total'], 'page' => $result['page'], 'per_page' => $result['per_page'],
        ]);
    }

    public function show(Req $req, Res $res, array $args): Res
    {
        $p = $this->svc->find((int)$args['id']);
        if (!$p) return Response::fail($res, 'Tidak ditemukan', 404);
        return Response::ok($res, $p);
    }

    public function store(Req $req, Res $res): Res
    {
        $d = $this->collectBody($req);
        $this->v->required($d, ['name','base_unit']);
        if ($this->v->fails()) return Response::fail($res, 'Validasi gagal', 422, $this->v->errors());

        $id = $this->svc->create($d, (int)$req->getAttribute('user_id'));
        return Response::ok($res, ['id' => $id]);
    }

    public function update(Req $req, Res $res, array $args): Res
    {
        $d = $this->collectBody($req);
        $this->svc->update((int)$args['id'], $d);
        return Response::ok($res);
    }

    public function destroy(Req $req, Res $res, array $args): Res
    {
        $this->svc->softDelete((int)$args['id']);
        return Response::ok($res);
    }

    public function bulkDestroy(Req $req, Res $res): Res
    {
        $d = (array)$req->getParsedBody();
        $ids = array_map('intval', $d['ids'] ?? []);
        return Response::ok($res, ['deleted' => $this->svc->bulkSoftDelete($ids)]);
    }

    public function units(Req $req, Res $res, array $args): Res
    {
        $p = $this->svc->find((int)$args['id']);
        if (!$p) return Response::fail($res, 'Tidak ditemukan', 404);
        return Response::ok($res, $p['units']);
    }

    public function storeUnit(Req $req, Res $res, array $args): Res
    {
        $d = (array)$req->getParsedBody();
        $this->v->required($d, ['name','qty_in_base','price']);
        $this->v->number($d, ['qty_in_base','price']);
        if ($this->v->fails()) return Response::fail($res, 'Validasi gagal', 422, $this->v->errors());
        $id = $this->svc->addUnit((int)$args['id'], [
            'name' => $d['name'], 'qty_in_base' => (float)$d['qty_in_base'], 'price' => (int)$d['price'],
        ]);
        return Response::ok($res, ['id' => $id]);
    }

    public function destroyUnit(Req $req, Res $res, array $args): Res
    {
        $this->svc->removeUnit((int)$args['id'], (int)$args['unitId']);
        return Response::ok($res);
    }

    /** Accepts JSON or multipart (for image upload). */
    private function collectBody(Req $req): array
    {
        $data = (array)$req->getParsedBody();
        $files = $req->getUploadedFiles();
        if (!empty($files['image'])) {
            $file = $files['image'];
            if ($file->getError() === UPLOAD_ERR_OK) {
                $ext = strtolower(pathinfo($file->getClientFilename(), PATHINFO_EXTENSION));
                if (in_array($ext, ['jpg','jpeg','png','webp'], true) && $file->getSize() <= (($_ENV['MAX_UPLOAD_MB'] ?? 4) * 1024 * 1024)) {
                    $name = 'p_' . bin2hex(random_bytes(8)) . '.' . $ext;
                    $dir = $_ENV['UPLOAD_DIR'] . '/products';
                    if (!is_dir($dir)) mkdir($dir, 0775, true);
                    $file->moveTo($dir . '/' . $name);
                    $data['image_path'] = '/uploads/products/' . $name;
                }
            }
        }
        return $data;
    }
}