<?php
declare(strict_types=1);
namespace App\Application\Services;

use PDO;

final class DashboardService
{
    public function __construct(private PDO $db) {}

    /**
     * @param string $from  Y-m-d
     * @param string $to    Y-m-d
     */
    public function summary(string $from, string $to): array
    {
        $sql = "SELECT
                  COALESCE(SUM(total),0)          AS revenue,
                  COALESCE(SUM(hpp_total),0)      AS hpp,
                  COALESCE(SUM(profit_gross),0)   AS profit_gross,
                  COUNT(*)                        AS tx_count,
                  COALESCE(SUM((SELECT SUM(si.qty_base) FROM sale_items si WHERE si.sale_id = s.id)),0) AS items_sold
                FROM sales s
                WHERE s.status='completed' AND DATE(s.created_at) BETWEEN ? AND ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$from, $to]);
        $s = $stmt->fetch();

        $exp = $this->db->prepare(
            'SELECT COALESCE(SUM(amount),0) FROM expenses WHERE deleted_at IS NULL AND expense_date BETWEEN ? AND ?'
        );
        $exp->execute([$from, $to]);
        $expenses = (int)$exp->fetchColumn();

        $revenue = (int)$s['revenue'];
        $hpp = (int)$s['hpp'];
        $profitGross = (int)$s['profit_gross'];

        $top = $this->db->prepare(
            "SELECT si.product_name_snapshot AS name, SUM(si.qty_base) AS qty, SUM(si.total) AS revenue
             FROM sale_items si JOIN sales s ON s.id = si.sale_id
             WHERE s.status='completed' AND DATE(s.created_at) BETWEEN ? AND ?
             GROUP BY si.product_id, si.product_name_snapshot
             ORDER BY qty DESC LIMIT 5"
        );
        $top->execute([$from, $to]);

        $low = $this->db->prepare(
            "SELECT id,name,stock_base,min_stock_base,base_unit FROM products
             WHERE deleted_at IS NULL AND is_active=1 AND stock_base <= min_stock_base
             ORDER BY stock_base ASC LIMIT 10"
        );
        $low->execute();

        $daily = $this->db->prepare(
            "SELECT DATE(created_at) AS d, SUM(total) AS revenue, SUM(profit_gross) AS profit
             FROM sales WHERE status='completed' AND DATE(created_at) BETWEEN ? AND ?
             GROUP BY DATE(created_at) ORDER BY d ASC"
        );
        $daily->execute([$from, $to]);

        $avg = $s['tx_count'] > 0 ? (int) round($revenue / (int)$s['tx_count']) : 0;

        return [
            'range' => ['from' => $from, 'to' => $to],
            'revenue' => $revenue,
            'hpp' => $hpp,
            'profit_gross' => $profitGross,
            'expenses' => $expenses,
            'profit_net' => $profitGross - $expenses,
            'transactions' => (int)$s['tx_count'],
            'items_sold' => (float)$s['items_sold'],
            'avg_transaction' => $avg,
            'top_products' => $top->fetchAll(),
            'low_stock' => $low->fetchAll(),
            'daily' => $daily->fetchAll(),
        ];
    }

    /** Quick today / week / month snapshot for the dashboard header. */
    public function highlights(): array
    {
        $today = date('Y-m-d');
        $weekStart = date('Y-m-d', strtotime('monday this week'));
        $monthStart = date('Y-m-01');

        return [
            'today' => $this->periodSummary($today, $today),
            'week'  => $this->periodSummary($weekStart, $today),
            'month' => $this->periodSummary($monthStart, $today),
        ];
    }

    private function periodSummary(string $from, string $to): array
    {
        $stmt = $this->db->prepare(
            "SELECT COALESCE(SUM(total),0) AS revenue,
                    COALESCE(SUM(hpp_total),0) AS hpp,
                    COALESCE(SUM(profit_gross),0) AS profit_gross,
                    COUNT(*) AS tx
             FROM sales WHERE status='completed' AND DATE(created_at) BETWEEN ? AND ?"
        );
        $stmt->execute([$from, $to]);
        return $stmt->fetch();
    }
}