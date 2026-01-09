<?php

namespace App\Aop\Proxies;

use App\Contracts\EmployeeServiceInterface;
use App\Aop\AopProxy;
use App\Services\EmployeeService;
use App\Models\Complaint;
use Illuminate\Support\Collection;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class EmployeeServiceProxy implements EmployeeServiceInterface
{
    private AopProxy $proxy;

    public function __construct(EmployeeService $service)
    {
        $this->proxy = new AopProxy($service);
    }

    public function getComplaintsByRole(int $userId, string $role): LengthAwarePaginator
    {
        return $this->proxy->getComplaintsByRole($userId, $role);
    }

    public function updateComplaintStatusWithLock(
        string $complaintUuid,
        int $statusId,
        int $userId
    ): Complaint {
        return $this->proxy->updateComplaintStatusWithLock(
            $complaintUuid,
            $statusId,
            $userId
        );
    }

    public function lockAndGetComplaint(string $complaintId, int $userId): Complaint
    {
        return $this->proxy->lockAndGetComplaint($complaintId, $userId);
    }

    public function releaseComplaintLock(string $complaintId, int $userId): void
    {
        $this->proxy->releaseComplaintLock($complaintId, $userId);
    }

    public function requestMoreDetails(string $complaintId, int $userId): void
    {
        $this->proxy->requestMoreDetails($complaintId, $userId);
    }
}
