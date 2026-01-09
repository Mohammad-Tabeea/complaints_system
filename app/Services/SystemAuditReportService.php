<?php

namespace App\Services;

use App\Models\SystemAudit;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;

class SystemAuditReportService
{

    public function generateDailyReport(string $date): string
    {
        $logs = SystemAudit::whereDate('created_at', $date)->get();

        $html = $this->generateHtml($logs, "تقرير يومي - {$date}");
        $pdf = Pdf::loadHTML($html);

        $fileName = "daily_report_{$date}.pdf";
        $filePath = "reports/{$fileName}";

        Storage::put($filePath, $pdf->output());

        return $filePath; 
    }


    public function generateWeeklyReport(string $startDate, string $endDate): string
    {
        $logs = SystemAudit::whereBetween('created_at', [$startDate, $endDate])->get();

        $html = $this->generateHtml($logs, "تقرير أسبوعي - من {$startDate} إلى {$endDate}");
        $pdf = Pdf::loadHTML($html);

        $fileName = "weekly_report_{$startDate}_{$endDate}.pdf";
        $filePath = "reports/{$fileName}";

        Storage::put($filePath, $pdf->output());

        return $filePath;
    }

    public function generateMonthlyReport(int $year, int $month): string
    {
        $logs = SystemAudit::whereYear('created_at', $year)
            ->whereMonth('created_at', $month)
            ->get();

        $html = $this->generateHtml($logs, "تقرير شهري - {$year}-{$month}");
        $pdf = Pdf::loadHTML($html);

        $fileName = "monthly_report_{$year}_{$month}.pdf";
        $filePath = "reports/{$fileName}";

        Storage::put($filePath, $pdf->output());

        return $filePath;
    }

    private function generateHtml($logs, string $title): string
    {
        $html = "<h1 style='text-align:center;'>{$title}</h1>";
        $html .= '<table border="1" cellpadding="5" cellspacing="0" width="100%">';
        $html .= '<tr>
                    <th>ID complaint</th>
                    <th>action</th>
                    <th>user</th>
                    <th>role</th>
                    <th>date/th>
                  </tr>';

        foreach ($logs as $log) {
            $html .= '<tr>';
            $html .= '<td>' . $log->complaint_id . '</td>';
            $html .= '<td>' . $log->action . '</td>';
            $html .= '<td>' . ($log->user_id ?? '-') . '</td>';
            $html .= '<td>' . ($log->user_role ?? '-') . '</td>';
            $html .= '<td>' . $log->created_at->format('Y-m-d H:i:s') . '</td>';
            $html .= '</tr>';
        }

        $html .= '</table>';
        return $html;
    }
}
