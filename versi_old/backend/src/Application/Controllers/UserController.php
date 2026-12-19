<?php
declare(strict_types=1);
namespace App\Application\Controllers;

use App\Application\Support\{Response, Validator};
use PDO;
use Psr\Http\Message\{ResponseInterface as Res, ServerRequestInterface as Req};

final class UserController
{
    public function __construct(private PDO $db, private Validator $v) {}

    public function index(Req $req, Res $res): Res
    {
        return Response::ok($res, $this->db->query(
            'SELECT id,name,email,role,is_active,created_at FROM users WHERE deleted_at IS NULL ORDER BY name'
        )->fetchAll());
    }

    public function store(Req $req, Res $res): Res
    {
        $d = (array)$req->getParsedBody();
        $this->v->required($d, ['name','email','password','role']);
        $this->v->email($d, ['email']);
        $this->v->in($d, 'role', ['owner','admin','kasir']);
        if ($this->v->fails()) return Response::fail($res, 'Validasi gagal', 422, $this->v->errors());

        try {
            $this->db->prepare(
                'INSERT INTO users (name,email,password_hash,role,is_active) VALUES (?,?,?,?,1)'
            )->execute([
                $d['name'], strtolower($d['email']),
                password_hash($d['password'], PASSWORD_BCRYPT),
                $d['role'],
            ]);
        } catch (\PDOException $e) {
            if ($e->getCode() === '23000') return Response::fail($res, 'Email sudah terdaftar', 422);
            throw $e;
        }
        return Response::ok($res, ['id' => (int)$this->db->lastInsertId()]);
    }

    public function update(Req $req, Res $res, array $args): Res
    {
        $d = (array)$req->getParsedBody();
        $fields = ['name','email','role','is_active'];
        $set = []; $params = [];
        foreach ($fields as $f) if (array_key_exists($f, $d)) { $set[] = "$f = ?"; $params[] = $d[$f]; }
        if (!empty($d['password'])) {
            $set[] = 'password_hash = ?'; $params[] = password_hash($d['password'], PASSWORD_BCRYPT);
        }
        if (!$set) return Response::fail($res, 'Tidak ada yang diubah', 422);
        $params[] = (int)$args['id'];
        $this->db->prepare('UPDATE users SET ' . implode(',', $set) . ' WHERE id = ?')->execute($params);
        return Response::ok($res);
    }

    public function destroy(Req $req, Res $res, array $args): Res
    {
        $this->db->prepare('UPDATE users SET deleted_at = NOW(), is_active = 0 WHERE id = ?')
            ->execute([(int)$args['id']]);
        return Response::ok($res);
    }
}