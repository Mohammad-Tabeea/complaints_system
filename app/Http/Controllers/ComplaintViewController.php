<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Services\ComplaintViewService;
use App\ResponseTrait;
use Illuminate\Http\Request;

class ComplaintViewController extends Controller
{
    use ResponseTrait;

    protected ComplaintViewService $service;

    public function __construct(ComplaintViewService $service)
    {
        $this->service = $service;
        $this->middleware(['auth:sanctum', 'verified']);
    }

    public function index(Request $request)
    {
        try {
            $complaints = $this->service->getUserComplaints($request->user()->id);
            return $this->Success($complaints, 'User complaints fetched successfully');
        } catch (\Exception $e) {
            \Log::error("Failed to fetch user complaints: " . $e->getMessage(), [
                'user_id' => $request->user()->id,
            ]);
            return $this->Error(null, 'Failed to fetch complaints', 500);
        }
    }
}

