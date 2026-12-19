<?php
declare(strict_types=1);
namespace App\Application\Controllers;

use App\Application\Support\{Response, Validator};
use PDO;
use Psr\Http\Message\{ResponseInterface as Res, ServerRequestInterface as Req};

final class CategoryController
{
    public function __construct(private PDO $db, private Validator $v) {}

    public function index(Req $req, Res $res): Res
    {
        $rows = $this->db->query(
            'SELECT * FROM categories WHERE deleted_at IS NULL ORDER BY name'
        )->fetchAll();
        return Response::ok($res, $rows);
    }

    public function store(Req $req, Res $res): Res
    {
        $d = (array)$req->getParsedBody();
        $this->v->required($d, ['name']);
        if ($this->v->fails()) return Response::fail($res, 'Validasi gagal', 422, $this->v->errors());
        $this->db->prepare('INSERT INTO categories (name) VALUES (?)')->execute([trim($d['name'])]);
        return Response::ok($res, ['id' => (int)$this->db->lastInsertId()]);
    }

    public function update(Req $req, Res $res, array $args): Res
    {
        $d = (array)$req->getParsedBody();
        $this->db->prepare('UPDATE categories SET name = ? WHERE id = ?')
            ->execute([trim($d['name'] ?? ''), (int)$args['id']]);
        return Response::ok($res);
    }

    public function destroy(Req $req, Res $res, array $args): Res
    {
        $this->db->prepare('UPDATE categories SET deleted_at = NOW() WHERE id = ?')
            ->execute([(int)$args['id']]);
        return Response::ok($res);
    }
}