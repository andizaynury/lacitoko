<?php
declare(strict_types=1);
namespace App\Application\Controllers;

use App\Application\Services\AuthService;
use App\Application\Support\{Response, Validator};
use Psr\Http\Message\{ResponseInterface as Res, ServerRequestInterface as Req};

final class AuthController
{
    public function __construct(private AuthService $auth, private Validator $v) {}

    public function login(Req $req, Res $res): Res
    {
        $d = (array)$req->getParsedBody();
        $this->v->required($d, ['email','password']);
        if ($this->v->fails()) return Response::fail($res, 'Validasi gagal', 422, $this->v->errors());

        $user = $this->auth->attempt($d['email'], $d['password']);
        if (!$user) return Response::fail($res, 'Email atau password salah', 401);

        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$user['id'];
        $_SESSION['role'] = $user['role'];

        return Response::ok($res, $user);
    }

    public function logout(Req $req, Res $res): Res
    {
        $_SESSION = [];
        session_destroy();
        return Response::ok($res);
    }

    public function me(Req $req, Res $res): Res
    {
        if (empty($_SESSION['user_id'])) return Response::fail($res, 'Unauthorized', 401);
        $stmt = $this->auth;
        // fetch user fresh
        $db = new \PDO(
            sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
                $_ENV['DB_HOST'], $_ENV['DB_PORT'], $_ENV['DB_NAME']),
            $_ENV['DB_USER'], $_ENV['DB_PASS'],
            [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION, \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC]
        );
        $s = $db->prepare('SELECT id,name,email,role FROM users WHERE id = ?');
        $s->execute([$_SESSION['user_id']]);
        $user = $s->fetch();
        if (!$user) { session_destroy(); return Response::fail($res, 'Unauthorized', 401); }
        return Response::ok($res, $user);
    }

    public function changePassword(Req $req, Res $res): Res
    {
        $d = (array)$req->getParsedBody();
        $this->v->required($d, ['old_password','new_password']);
        if ($this->v->fails()) return Response::fail($res, 'Validasi gagal', 422, $this->v->errors());
        if (strlen($d['new_password']) < 8) {
            return Response::fail($res, 'Password baru minimal 8 karakter', 422);
        }
        $ok = $this->auth->changePassword((int)$req->getAttribute('user_id'), $d['old_password'], $d['new_password']);
        if (!$ok) return Response::fail($res, 'Password lama salah', 400);
        return Response::ok($res);
    }
}