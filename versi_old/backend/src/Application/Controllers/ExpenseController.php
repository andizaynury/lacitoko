<?php
declare(strict_types=1);
namespace App\Application\Controllers;

use App\Application\Support\{Response, Validator};
use PDO;
use Psr\Http\Message\{ResponseInterface as Res, ServerRequestInterface as Req};

final class ExpenseController
{
    public function __construct(private PDO $db, private Validator $v) {}

    public function index(Req $req, Res $res): Res
    {
        $q = $req->getQueryParams();
        $from = $q['from'] ?? date('Y-m-01');
        $to = $q['to'] ?? date('Y-m-d');
        $stmt = $this->db->prepare(
            'SELECT e.*, c.name AS category_name FROM expenses e
             LEFT JOIN expense_categories c ON c.id = e.category_id
             WHERE e.deleted_at IS NULL AND e.expense_date BETWEEN ? AND ?
             ORDER BY e.expense_date DESC'
        );
        $stmt->execute([$from, $to]);
        return Response::ok($res, $stmt->fetchAll());
    }

    public function store(Req $req, Res $res): Res
    {
        $d = (array)$req->getParsedBody();
        $this->v->required($d, ['title','amount','expense_date']);
        $this->v->int($d, ['amount']);
        if ($this->v->fails()) return Response::fail($res, 'Validasi gagal', 422, $this->v->errors());

        $this->db->prepare(
            'INSERT INTO expenses (category_id,title,amount,expense_date,note,user_id)
             VALUES (?,?,?,?,?,?)'
        )->execute([
            $d['category_id'] ?: null, $d['title'], (int)$d['amount'],
            $d['expense_date'], $d['note'] ?? null,
            (int)$req->getAttribute('user_id'),
        ]);
        return Response::ok($res, ['id' => (int)$this->db->lastInsertId()]);
    }

    public function destroy(Req $req, Res $res, array $args): Res
    {
        $this->db->prepare('UPDATE expenses SET deleted_at = NOW() WHERE id = ?')
            ->execute([(int)$args['id']]);
        return Response::ok($res);
    }
}