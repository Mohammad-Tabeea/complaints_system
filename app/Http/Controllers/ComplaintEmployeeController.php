<?php

namespace App\Http\Controllers;

use App\DTOs\UpdateComplaintStatusDTO;
use App\Http\Controllers\Controller;
use App\DTOs\ComplaintDTO;
use App\Http\Requests\UpdateComplaintStatusRequest;
use App\Models\ComplaintVersion;
use App\Services\ComplaintService;
use App\Services\EmployeeService;
use App\Contracts\EmployeeServiceInterface;


use App\ResponseTrait;
use App\Http\Requests\StoreComplaintRequest;
use Illuminate\Support\Facades\Storage;
use App\Http\Requests\StoreComplaintAttachmentsRequest;
use App\Models\Complaint;
use App\Http\Requests\UpdateComplaintRequest;
use Illuminate\Support\Facades\Cache;
use App\Models\ComplaintHistory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Services\AuditService;
use App\Models\Department;
class ComplaintEmployeeController extends Controller
{
   
use ResponseTrait;

    protected EmployeeServiceInterface $employeeService;

    public function __construct(EmployeeServiceInterface $employeeService)
    {
        $this->employeeService = $employeeService;
        $this->middleware(['auth:sanctum', 'verified']);

    }


    public function index(Request $request)
    {
        $user = $request->user();
        try {
            if ($user->role === 'citizen') {
                return $this->Error(
                    null,
                    'غير مصرح لك بعرض هذه الشكاوي',
                    403
                );
            }
            $complaints = $this->employeeService->getComplaintsByRole(
                $user->id,
                $user->role
            );
            return $this->Success(
                $complaints,
                'Complaints fetched successfully'
            );
        } catch (\Throwable $e) {
            AuditService::log(
                action: 'fetch_complaints_failed',
                userId: $user->id,
                role: $user->role,
                level: 'critical',
                context: [
                    'error' => $e->getMessage(),
                ]
            );
            \Log::error('Failed to fetch complaints', [
                'user_id' => $user->id,
                'role' => $user->role,
                'exception' => $e,
            ]);
            return $this->Error(
                null,
                'Failed to fetch complaints',
                500
            );
        }
    }

    public function updateStatus(
        UpdateComplaintStatusRequest $request,
        string $complaintId
    ) {
        $user = auth()->user();
        try {
            $updated = $this->employeeService->updateComplaintStatusWithLock(
                $complaintId,
                $request->status_id,
                $user->id
            );
            return response()->json([
                'data' => [
                    'complaint' => [
                        'id' => $updated->id,
                        'status_id' => $updated->status_id,
                        'updated_at' => $updated->updated_at->toDateTimeString(),
                    ]
                ],
                'message' => 'تم تحديث حالة الشكوى وتجديد القفل'
            ]);
        } catch (\Exception $e) {
            if ($e->getMessage() === 'NOT_OWNER') {
                return response()->json([
                    'message' => 'لا يمكنك تعديل الشكوى لأنها مقفولة من موظف آخر'
                ], 423);
            }
            if ($e->getMessage() === 'NOT_FOUND') {
                return response()->json([
                    'message' => 'الشكوى غير موجودة'
                ], 404);
            }
            AuditService::log(
                action: 'update_status_unhandled_exception',
                complaintId: $complaintId,
                userId: $user->id,
                role: $user->role,
                level: 'critical',
                context: [
                    'error' => $e->getMessage(),
                ]
            );
            throw $e;
        }
    }
    public function showComplaint($complaintId)
    {
        $user = auth()->user();

        try {
            $complaint = $this->employeeService
                ->lockAndGetComplaint($complaintId, $user->id);

            return response()->json([
                'data' => ['complaint' => $complaint],
                'message' => 'تم فتح الشكوى وقفلها لمدة 10 دقائق'
            ]);

        } catch (\Exception $e) {

            if ($e->getMessage() === 'LOCKED') {
                return response()->json([
                    'message' => 'الشكوى قيد المعالجة حالياً من قبل موظف آخر'
                ], 423);
            }

            if ($e->getMessage() === 'NOT_FOUND') {
                return response()->json([
                    'message' => 'الشكوى غير موجودة'
                ], 404);
            }

            throw $e;
        }
    }
    public function releaseLock(Request $request, string $complaintId)
    {
        $userId = $request->user()->id;

        $this->employeeService->releaseComplaintLock($complaintId, $userId);

        return response()->json([
            'message' => 'Complaint lock released successfully'
        ]);
    }

    public function requestMoreDetails(string $complaintId)
    {
        try {
            $this->employeeService->requestMoreDetails(
                $complaintId,
                auth()->id()
            );

            return response()->json([
                'message' => 'تم إرسال طلب إضافة المزيد من التفاصيل للمواطن'
            ], 200);

        } catch (\Exception $e) {

            if ($e->getMessage() === 'NOT_FOUND') {
                return response()->json([
                    'message' => 'الشكوى غير موجودة'
                ], 404);
            }

            throw $e;
        }
    }
}
