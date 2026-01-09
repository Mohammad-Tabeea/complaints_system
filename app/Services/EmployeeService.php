<?php

namespace App\Services;

use App\Models\Complaint;
use App\Models\ComplaintHistory;
use App\Jobs\SendNotificationJob;
use App\Services\AuditService;
use Illuminate\Support\Collection;
use App\Contracts\EmployeeServiceInterface;
use App\Aop\Attributes\Transactional;
use App\Aop\Attributes\LogExecution;
   use Illuminate\Support\Facades\Cache;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class EmployeeService implements EmployeeServiceInterface
{

#[LogExecution('fetch_complaints_by_role')]
public function getComplaintsByRole(int $userId, string $role, int $perPage = 20): LengthAwarePaginator
{
    $cacheKey = $role === 'admin'
        ? "complaints:admin:page:1:perPage:{$perPage}"
        : "complaints:employee:department:{$role}:page:1:perPage:{$perPage}";

    return Cache::remember($cacheKey, now()->addMinutes(5), function () use ($userId, $role, $perPage) {

        $query = Complaint::with([
            'attachments:id,complaint_id,file_path,file_type',
            'status:id,name',
            'citizen:id,name',
            'department:id,name'
        ])->orderBy('created_at', 'desc');

        if ($role !== 'admin') {
            $query->whereHas('department', function ($q) use ($role) {
                $q->where('name', $role);
            });
        }

        // Pagination بدل جلب كل الشكاوي
        $paginated = $query->paginate($perPage);

        // Mapping سريع للـ attachments URL
        $paginated->getCollection()->transform(function ($complaint) {
            $complaint->attachments->transform(fn($a) => [
                'id' => $a->id,
                'url' => $a->file_path,
                'file_type' => $a->file_type
            ]);
            return $complaint;
        });

        AuditService::log(
            action: 'fetch_complaints_by_role',
            userId: $userId,
            role: $role,
            level: 'info',
            context: [
                'complaints_count' => $paginated->total(),
                'cached' => false,
                'per_page' => $perPage
            ]
        );

        return $paginated;
    });
}





    #[Transactional]
    #[LogExecution('update_complaint_status')]
    public function updateComplaintStatusWithLock(
        string $complaintUuid,
        int $statusId,
        int $userId
    ): Complaint {
        $complaint = Complaint::where('id', $complaintUuid)
            ->lockForUpdate()
            ->first();

        if (!$complaint) {
            AuditService::log(
                action: 'complaint_not_found',
                complaintId: $complaintUuid,
                userId: $userId,
                role: optional(auth()->user())->role,
                level: 'warning',
                context: ['source' => 'updateComplaintStatusWithLock']
            );
            throw new \Exception('NOT_FOUND');
        }

        if ($complaint->locked_by !== null && $complaint->locked_by !== $userId) {
            $lockExpired =
                $complaint->locked_at === null ||
                $complaint->locked_at->lt(now()->subMinutes(10));

            if (!$lockExpired) {
                AuditService::log(
                    action: 'complaint_lock_violation',
                    complaintId: $complaint->id,
                    userId: $userId,
                    role: optional(auth()->user())->role,
                    level: 'warning',
                    context: [
                        'locked_by' => $complaint->locked_by,
                        'locked_at' => $complaint->locked_at,
                    ]
                );
                throw new \Exception('NOT_OWNER');
            }
        }

        $oldStatusId = $complaint->status_id;

        $complaint->update([
            'status_id' => $statusId,
            'locked_by' => $userId,
            'locked_at' => now(),
        ]);

        ComplaintHistory::create([
            'complaint_id' => $complaint->id,
            'citizen_id' => $complaint->citizen_id,
            'department_id' => $complaint->department_id,
            'status_id' => $oldStatusId,
            'title' => $complaint->title,
            'description' => $complaint->description,
            'location' => $complaint->location,
            'action' => 'update_status',
            'created_by' => $userId,
        ]);

        AuditService::log(
            action: 'update_complaint_status',
            complaintId: $complaint->id,
            userId: $userId,
            role: optional(auth()->user())->role,
            level: 'info',
            context: [
                'old_status' => $oldStatusId,
                'new_status' => $statusId,
            ]
        );

        SendNotificationJob::dispatch(
            $complaint->citizen_id,
            3,
            ['complaint_id' => $complaint->id]
        );

        return $complaint;
    }

    #[Transactional]
    #[LogExecution('lock_and_get_complaint')]
    public function lockAndGetComplaint(string $complaintId, int $userId): Complaint
    {
        $complaint = Complaint::with(['attachments', 'status', 'citizen', 'department'])
            ->where('id', $complaintId)
            ->lockForUpdate()
            ->first();

        if (!$complaint) {
            throw new \Exception('NOT_FOUND');
        }

        if ($complaint->locked_by && $complaint->locked_by !== $userId) {
            throw new \Exception('LOCKED');
        }

        $complaint->update([
            'locked_by' => $userId,
            'locked_at' => now(),
        ]);

        return $complaint;
    }

    #[Transactional]
    #[LogExecution('release_complaint_lock')]
    public function releaseComplaintLock(string $complaintId, int $userId): void
    {
        $complaint = Complaint::where('id', $complaintId)
            ->lockForUpdate()
            ->first();

        if ($complaint && $complaint->locked_by === $userId) {
            $complaint->update([
                'locked_by' => null,
                'locked_at' => null,
            ]);
        }
    }

    #[LogExecution('request_more_details')]
    public function requestMoreDetails(string $complaintId, int $userId): void
    {
        $complaint = Complaint::find($complaintId);

        if (!$complaint) {
            throw new \Exception('NOT_FOUND');
        }

        SendNotificationJob::dispatch(
            $complaint->citizen_id,
            2,
            ['complaint_id' => $complaint->id]
        );

        AuditService::log(
            action: 'request_more_details',
            complaintId: $complaint->id,
            userId: $userId,
            role: optional(auth()->user())->role
        );
    }
}
