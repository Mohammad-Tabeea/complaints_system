<?php

namespace App\Http\Controllers;

use App\DTOs\UpdateComplaintStatusDTO;
use App\Http\Controllers\Controller;
use App\DTOs\ComplaintDTO;
use App\Http\Requests\UpdateComplaintStatusRequest;
use App\Models\ComplaintVersion;
use App\Services\ComplaintService;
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

use App\Contracts\ComplaintServiceInterface;

class ComplaintController extends Controller
{
    use ResponseTrait;

    const COMPLAINT_LOCK_MINUTES = 10;


    private ComplaintServiceInterface $service;

    public function __construct(ComplaintServiceInterface $service)
    {
        $this->service = $service;
        $this->middleware(['auth:sanctum', 'verified']);

    }

  public function store(StoreComplaintRequest $request)
{
    $attachmentsFiles = $request->file('attachments') ?? [];
    if ($attachmentsFiles && !is_array($attachmentsFiles)) {
        $attachmentsFiles = [$attachmentsFiles];
    }

    $dto = new ComplaintDTO(
        citizen_id: $request->user()->id,
        department_id: (int) $request->input('department_id'),
        title: $request->input('title'),
        description: $request->input('description'),
        location: $request->input('location'),
        attachments: $attachmentsFiles
    );

    try {
        $complaint = $this->service->create($dto);
        return $this->Success([
            'complaint' => $complaint,
        ], 'Complaint created successfully');
    } catch (\Exception $e) {
        // فقط لإرسال رسالة للمستخدم، لا log تفصيلي لأن كل شيء AOP بالـ service
        return $this->Error(null, 'Failed to create complaint. Please try again later.', 500);
    }
}


    public function addAttachments(
        StoreComplaintAttachmentsRequest $request,
        $complaintId
    ) {
        $user = $request->user();
        $complaint = Complaint::find($complaintId);
        if (!$complaint) {
            AuditService::log(
                action: 'complaint_not_found',
                complaintId: $complaintId,
                userId: $user?->id,
                role: $user?->role,
                level: 'warning',
                context: [
                    'source' => 'addAttachments',
                ]
            );
            return response()->json([
                'data' => null,
                'message' => 'الشكوى غير موجودة'
            ], 404);
        }
        if ($complaint->citizen_id !== $user->id) {
            AuditService::log(
                action: 'unauthorized_add_attachment_attempt',
                complaintId: $complaint->id,
                userId: $user->id,
                role: $user->role,
                level: 'warning',
                context: [
                    'owner_id' => $complaint->citizen_id,
                ]
            );
            return response()->json([
                'data' => null,
                'message' => 'غير مسموح لك بإضافة مرفقات لهذه الشكوى'
            ], 403);
        }
        $files = $request->file('attachments') ?? [];
        if (!is_array($files)) {
            $files = [$files];
        }
        try {
            $newAttachments = $this->service->addAttachmentsToComplaint(
                $complaint,
                $files,
                $user->id
            );
            $attachmentsPayload = $newAttachments->map(fn($a) => [
                'id' => $a->id,
                'url' => $a->file_path,
                'file_type' => $a->file_type,
                'created_at' => $a->created_at->toDateTimeString(),
            ]);
            return response()->json([
                'data' => [
                    'complaint' => [
                        'id' => $complaint->id,
                        'uuid' => $complaint->id,
                        'title' => $complaint->title,
                    ],
                    'new_attachments' => $attachmentsPayload,
                ],
                'message' => 'تم رفع المرفقات بنجاح'
            ]);

        } catch (\Throwable $e) {
            AuditService::log(
                action: 'add_attachments_unhandled_exception',
                complaintId: $complaint->id,
                userId: $user->id,
                role: $user->role,
                level: 'critical',
                context: [
                    'error' => $e->getMessage(),
                ]
            );
            \Log::error('Failed to add attachments', [
                'user_id' => $user->id,
                'complaint_id' => $complaint->id,
                'exception' => $e,
            ]);
            return response()->json([
                'data' => null,
                'message' => 'فشل رفع المرفقات. حاول مرة أخرى لاحقاً.'
            ], 500);
        }
    }
    public function updateComplaint(UpdateComplaintRequest $request, $complaintId)
    {
        $user = $request->user();
        $complaint = Complaint::find($complaintId);
        if (!$complaint) {
            AuditService::log(
                action: 'complaint_not_found',
                complaintId: $complaintId,
                userId: $user?->id,
                role: $user?->role,
                level: 'warning',
                context: [
                    'source' => 'updateComplaint',
                ]
            );
            return response()->json([
                'data' => null,
                'message' => 'الشكوى غير موجودة'
            ], 404);
        }
        if ($complaint->citizen_id !== $user->id) {
            AuditService::log(
                action: 'unauthorized_complaint_update_attempt',
                complaintId: $complaint->id,
                userId: $user->id,
                role: $user->role,
                level: 'warning',
                context: [
                    'owner_id' => $complaint->citizen_id,
                ]
            );
            return response()->json([
                'data' => null,
                'message' => 'غير مسموح لك بتعديل هذه الشكوى'
            ], 403);
        }
        try {
            $updatedComplaint = $this->service->updateComplaint(
                $complaint,
                $request->only(['title', 'description', 'location']),
                $user->id
            );
            return response()->json([
                'data' => [
                    'complaint' => $updatedComplaint
                ],
                'message' => 'تم تحديث بيانات الشكوى بنجاح'
            ]);
        } catch (\Throwable $e) {
            AuditService::log(
                action: 'update_complaint_unhandled_exception',
                complaintId: $complaintId,
                userId: $user->id,
                role: $user->role,
                level: 'critical',
                context: [
                    'error' => $e->getMessage(),
                ]
            );
            \Log::error('Failed to update complaint', [
                'user_id' => $user->id,
                'complaint_id' => $complaintId,
                'exception' => $e,
            ]);
            return response()->json([
                'data' => null,
                'message' => 'فشل تعديل الشكوى. حاول مرة أخرى لاحقاً.'
            ], 500);
        }
    }






































}