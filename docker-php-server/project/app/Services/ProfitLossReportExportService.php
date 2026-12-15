<?php

namespace App\Services;

/**
 * ประกอบแถวสำหรับส่งออกงบกำไรขาดทุน (Excel / โครงสร้างเดียวกับตารางหน้าเว็บ)
 */
class ProfitLossReportExportService
{
    /**
     * @param  array<string, mixed>  $report  ผลจาก ProfitLossService::buildReport()
     * @return list<array{0: string, 1: string}>
     */
    public function buildLabelAmountRows(array $report): array
    {
        $fmt = static fn ($n): string => number_format((float) $n, 2, '.', '');
        $rows = [];

        $rows[] = [__('profit_loss.section_revenue'), ''];
        $rows[] = [__('profit_loss.service_revenue'), $fmt($report['service_revenue'] ?? 0)];

        foreach ($report['other_revenue_rows'] ?? [] as $row) {
            $rows[] = [(string) ($row['label'] ?? ''), $fmt($row['amount'] ?? 0)];
        }
        if (! empty($report['other_revenue_rows'])) {
            $rows[] = [__('profit_loss.other_revenue_subtotal'), $fmt($report['other_revenue_total'] ?? 0)];
        }

        $rows[] = [__('profit_loss.total_revenue'), $fmt($report['total_revenue'] ?? 0)];

        $rows[] = [__('profit_loss.section_direct_labor'), ''];
        foreach ($report['direct_labor_rows'] ?? [] as $row) {
            $rows[] = [(string) ($row['label'] ?? ''), $fmt($row['amount'] ?? 0)];
        }
        $rows[] = [__('profit_loss.total_direct_labor'), $fmt($report['direct_labor_total'] ?? 0)];

        $rows[] = [__('profit_loss.gross_profit'), $fmt($report['gross_profit'] ?? 0)];

        $rows[] = [__('profit_loss.section_operating'), ''];
        foreach ($report['operating_rows'] ?? [] as $row) {
            $rows[] = [(string) ($row['label'] ?? ''), $fmt($row['amount'] ?? 0)];
        }
        $rows[] = [__('profit_loss.total_operating'), $fmt($report['operating_total'] ?? 0)];

        $rows[] = [__('profit_loss.net_profit'), $fmt($report['net_profit'] ?? 0)];

        return $rows;
    }
}
