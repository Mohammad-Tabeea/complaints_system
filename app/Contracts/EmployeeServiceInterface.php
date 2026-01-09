<?php

namespace App\Contracts;

use Illuminate\Support\Collection;
use App\Models\Complaint;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface EmployeeServiceInterface
{
    public function getComplaintsByRole(int $userId, string $role): LengthAwarePaginator;

    public function updateComplaintStatusWithLock(
        string $complaintUuid,
        int $statusId,
        int $userId
    ): Complaint;

    public function lockAndGetComplaint(string $complaintId, int $userId): Complaint;

    public function releaseComplaintLock(string $complaintId, int $userId): void;

    public function requestMoreDetails(string $complaintId, int $userId): void;
}
