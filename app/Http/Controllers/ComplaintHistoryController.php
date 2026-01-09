<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\ComplaintHistoryService;

class ComplaintHistoryController extends Controller
{
    protected $service;

    public function __construct(ComplaintHistoryService $service)
    {
        $this->service = $service;
    }

    public function show(string $complaintId)
    {
        $data = $this->service->getComplaintWithHistory($complaintId);

        if (!$data) {
            return response()->json([
                'message' => 'الشكوى غير موجودة'
            ], 404);
        }

        return response()->json([
            'complaint' => $data['complaint'],
            'history' => $data['history'],
        ]);
    }
}
