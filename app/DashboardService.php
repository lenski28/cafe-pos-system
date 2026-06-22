<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

final class DashboardService
{
    public static function today(): array
    {
        [$from, $to] = today_range();
        $pdo = db();

        $sales = $pdo->prepare(
            'SELECT COALESCE(SUM(subtotal),0) gross_sales,
                    COALESCE(SUM(total_amount),0) net_sales,
                    COUNT(*) transactions,
                    COALESCE(SUM(discount_amount),0) discounts,
                    COALESCE(SUM(CASE WHEN payment_method = "Cash" THEN total_amount ELSE 0 END),0) cash_sales
             FROM sales WHERE sale_date BETWEEN ? AND ?'
        );
        $sales->execute([$from, $to]);
        $summary = $sales->fetch();

        $items = $pdo->prepare(
            'SELECT COALESCE(SUM(si.quantity),0)
             FROM sale_items si
             INNER JOIN sales s ON s.sale_id = si.sale_id
             WHERE s.sale_date BETWEEN ? AND ?'
        );
        $items->execute([$from, $to]);

        $available = $pdo->query('SELECT COUNT(*) FROM menu_items WHERE status = "Available" AND stock_quantity > 0')->fetchColumn();
        $startingCash = $pdo->query('SELECT COALESCE(SUM(starting_cash),0) FROM cash_shifts WHERE shift_date = CURDATE()')->fetchColumn();

        return [
            'starting_cash' => (float) $startingCash,
            'total_sales' => (float) $summary['gross_sales'],
            'net_sales' => (float) $summary['net_sales'],
            'transactions' => (int) $summary['transactions'],
            'items_sold' => (int) $items->fetchColumn(),
            'discounts' => (float) $summary['discounts'],
            'cash_on_hand' => (float) $startingCash + (float) $summary['cash_sales'],
            'available_items' => (int) $available,
        ];
    }
}
