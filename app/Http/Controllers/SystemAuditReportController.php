<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\SystemAuditReportService;

class SystemAuditReportController extends Controller
{
    protected $reportService;

    public function __construct(SystemAuditReportService $reportService)
    {
        $this->reportService = $reportService;
    }

    public function daily(Request $request)
    {
        $request->validate([
            'date' => 'required|date',
        ]);

        $filePath = $this->reportService->generateDailyReport($request->date);

        return response()->json([
            'message' => 'تم إنشاء التقرير اليومي بنجاح',
            'file_url' => asset('storage/' . $filePath),
        ]);
    }

    public function weekly(Request $request)
    {
        $request->validate([
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
        ]);

        $filePath = $this->reportService->generateWeeklyReport($request->start_date, $request->end_date);

        return response()->json([
            'message' => 'تم إنشاء التقرير الأسبوعي بنجاح',
            'file_url' => asset('storage/' . $filePath),
        ]);
    }

    public function monthly(Request $request)
    {
        $request->validate([
            'year' => 'required|integer',
            'month' => 'required|integer|min:1|max:12',
        ]);

        $filePath = $this->reportService->generateMonthlyReport($request->year, $request->month);

        return response()->json([
            'message' => 'تم إنشاء التقرير الشهري بنجاح',
            'file_url' => asset('storage/' . $filePath),
        ]);
    }
}
