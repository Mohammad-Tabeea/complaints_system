<?php

namespace App\Contracts;

use App\DTOs\ComplaintDTO;
use App\Models\Complaint;
use Illuminate\Support\Collection;

interface ComplaintServiceInterface
{
    public function create(ComplaintDTO $dto): Complaint;

    public function addAttachmentsToComplaint(
        $complaint,
        array $files,
        int $userId
    ): Collection;

    public function updateComplaint(
        $complaint,
        array $data,
        int $userId
    ): Complaint;
}

