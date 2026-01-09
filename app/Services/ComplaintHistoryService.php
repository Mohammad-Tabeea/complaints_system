<?php

namespace App\Services;

use App\Models\Complaint;

class ComplaintHistoryService
{
    public function getComplaintWithHistory(string $complaintId)
    {
        $complaint = Complaint::with(['attachments', 'status', 'citizen', 'department'])
            ->find($complaintId);

        if (!$complaint) {
            return null;
        }

        $history = $complaint->histories()->orderBy('created_at', 'desc')->get();

        return [
            'complaint' => $complaint,
            'history' => $history,
        ];
    }
}
