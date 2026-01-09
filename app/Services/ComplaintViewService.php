<?php

namespace App\Services;

use App\Contracts\ComplaintQueryInterface;
use App\Models\Complaint;
use App\DTOs\ComplaintViewDTO;

class ComplaintViewService implements ComplaintQueryInterface
{

    public function getUserComplaints(int $userId): array
    {
        $complaints = Complaint::with(['attachments', 'status', 'department'])
            ->where('citizen_id', $userId)
            ->get();

        return $complaints->map(fn($c) => new ComplaintViewDTO(
            id: $c->id,
            citizen_id: $c->citizen_id,
            department_id: $c->department_id,
            status_id: $c->status_id,
            title: $c->title,
            description: $c->description,
            location: $c->location,
            attachments: $c->attachments->map(fn($a) => [
                'id' => $a->id,
                'file_path' => $a->file_path,
                'file_type' => $a->file_type,
            ])->toArray(),
        ))->toArray();
    }
}
