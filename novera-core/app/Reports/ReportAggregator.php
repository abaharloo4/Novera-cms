<?php

declare(strict_types=1);

namespace App\Reports;

final class ReportAggregator
{
    /**
     * @param  list<array{status: string, total: int, refunded?: int}>  $orders
     * @return array{orders_count: int, gross_sales: int, refund_total: int, net_sales: int, aov: int}
     */
    public function summarize(array $orders): array
    {
        $count = 0;
        $gross = 0;
        $refunds = 0;

        foreach ($orders as $order) {
            if ($order['status'] !== 'paid') {
                continue;
            }
            $count++;
            $gross += max(0, $order['total']);
            $refunds += max(0, $order['refunded'] ?? 0);
        }

        $net = max(0, $gross - $refunds);
        $aov = $count > 0 ? intdiv($gross, $count) : 0;

        return [
            'orders_count' => $count,
            'gross_sales' => $gross,
            'refund_total' => $refunds,
            'net_sales' => $net,
            'aov' => $aov,
        ];
    }

    /**
     * Export CSV with UTF-8 BOM so Persian text opens accurately in Excel.
     *
     * @param  list<string>  $columns
     * @param  list<array<string, string>>  $rows
     */
    public function toExcelCsv(array $columns, array $rows): string
    {
        $handle = fopen('php://temp', 'r+');
        if ($handle === false) {
            return '';
        }

        fputcsv($handle, $columns, ',', '"', '');
        foreach ($rows as $row) {
            $line = array_map(static function (string $col) use ($row): string {
                $val = $row[$col] ?? '';
                if ($val !== '' && in_array($val[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
                    return "'".$val;
                }

                return $val;
            }, $columns);
            fputcsv($handle, $line, ',', '"', '');
        }

        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        return "\xEF\xBB\xBF".(is_string($csv) ? $csv : '');
    }
}
