<?php
declare(strict_types=1);
namespace App\Application\Controllers;

use App\Application\Support\{Response, Validator};
use PDO;
use Psr\Http\Message\{ResponseInterface as Res, ServerRequestInterface as Req};

final class SupplierController
{
    public function __construct(private PDO $db, private Validator $v) {}

    public function index(Req $req, Res $res): Res
    {
        return Response::ok($res, $this->db->query(
            'SELECT * FROM suppliers WHERE deleted_at IS NULL ORDER BY name'
        )->fetchAll());
    }

    public function store(Req $req, Res $res): Res
    {
        $d = (array)$req->getParsedBody();
        $this->v->required($d, ['name']);
        if ($this->v->fails()) return Response::fail($res, 'Validasi gagal', 422, $this->v->errors());
        $this->db->prepare('INSERT INTO suppliers (name,phone,address) VALUES (?,?,?)')
            ->execute([$d['name'], $d['phone'] ?? null, $d['address'] ?? null]);
        return Response::ok($res, ['id' => (int)$this->db->lastInsertId()]);
    }

    public function update(Req $req, Res $res, array $args): Res
    {
        $d = (array)$req->getParsedBody();
        $this->db->prepare('UPDATE suppliers SET name=?,phone=?,address=? WHERE id=?')
            ->execute([$d['name'], $d['phone'] ?? null, $d['address'] ?? null, (int)$args['id']]);
        return Response::ok($res);
    }

    public function destroy(Req $req, Res $res, array $args): Res
    {
        $this->db->prepare('UPDATE suppliers SET deleted_at = NOW() WHERE id = ?')
            ->execute([(int)$args['id']]);
        return Response::ok($res);
    }
}