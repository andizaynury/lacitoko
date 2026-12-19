<?php
declare(strict_types=1);
namespace App\Application\Services;

use PDO;

final class ReportService
{
    public function __construct(private PDO $db) {}

    public function summary(string $from, string $to): array
    {
        $q = $this->db->prepare(
            "SELECT COALESCE(SUM(total),0) AS revenue,
                    COALESCE(SUM(hpp_total),0) AS hpp,
                    COALESCE(SUM(profit_gross),0) AS profit_gross,
                    COUNT(*) AS tx,
                    COALESCE(SUM(discount),0) AS discount
             FROM sales WHERE status='completed' AND DATE(created_at) BETWEEN ? AND ?"
        );
        $q->execute([$from, $to]);
        $s = $q->fetch();

        $e = $this->db->prepare(
            "SELECT COALESCE(SUM(amount),0) FROM expenses WHERE deleted_at IS NULL AND expense_date BETWEEN ? AND ?"
        );
        $e->execute([$from, $to]);
        $exp = (int)$e->fetchColumn();

        $byMethod = $this->db->prepare(
            "SELECT payment_method, COUNT(*) AS tx, COALESCE(SUM(total),0) AS revenue
             FROM sales WHERE status='completed' AND DATE(created_at) BETWEEN ? AND ?
             GROUP BY payment_method"
        );
        $byMethod->execute([$from, $to]);

        return [
            'range' => ['from' => $from, 'to' => $to],
            'revenue' => (int)$s['revenue'],
            'hpp' => (int)$s['hpp'],
            'profit_gross' => (int)$s['profit_gross'],
            'expenses' => $exp,
            'profit_net' => (int)$s['profit_gross'] - $exp,
            'discount_total' => (int)$s['discount'],
            'tx_count' => (int)$s['tx'],
            'by_payment_method' => $byMethod->fetchAll(),
        ];
    }

    public function productReport(string $from, string $to): array
    {
        $q = $this->db->prepare(
            "SELECT si.product_id, si.product_name_snapshot AS name,
                    SUM(si.qty_base) AS qty_sold,
                    SUM(si.subtotal) AS gross_revenue,
                    SUM(si.hpp_subtotal) AS hpp,
                    SUM(si.total) - SUM(si.hpp_subtotal) AS profit
             FROM sale_items si JOIN sales s ON s.id = si.sale_id
             WHERE s.status='completed' AND DATE(s.created_at) BETWEEN ? AND ?
             GROUP BY si.product_id, si.product_name_snapshot
             ORDER BY profit DESC"
        );
        $q->execute([$from, $to]);
        return $q->fetchAll();
    }

    public function transactionList(string $from, string $to, int $page = 1, int $perPage = 50): array
    {
        $offset = max(0, ($page - 1) * $perPage);
        $q = $this->db->prepare(
            "SELECT s.id,s.code,s.created_at,s.total,s.hpp_total,s.profit_gross,
                    s.payment_method,s.status,u.name AS kasir
             FROM sales s LEFT JOIN users u ON u.id = s.user_id
             WHERE DATE(s.created_at) BETWEEN ? AND ?
             ORDER BY s.created_at DESC LIMIT $perPage OFFSET $offset"
        );
        $q->execute([$from, $to]);
        return $q->fetchAll();
    }
}