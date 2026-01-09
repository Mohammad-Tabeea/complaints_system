<?php

namespace App\Services;

use App\DTOs\ComplaintDTO;
use App\Jobs\SendNotificationJob;
use App\Models\Attachment;
use Illuminate\Support\Facades\Cache;

use App\Models\Complaint;
use App\Models\ComplaintHistory;
use App\Services\AuditService;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Collection;
use App\Aop\Attributes\Transactional;
use App\Aop\Attributes\LogExecution;

class ComplaintService
{
    const COMPLAINT_LOCK_MINUTES = 10;



    #[Transactional]
    #[LogExecution('create_complaint')]
    public function create(ComplaintDTO $dto): Complaint
    {
        $complaint = Complaint::create([
            'citizen_id' => $dto->citizen_id,
            'department_id' => $dto->department_id,
            'status_id' => 1,
            'title' => $dto->title,
            'description' => $dto->description,
            'location' => $dto->location,
        ]);

        foreach ($dto->attachments as $file) {
            if (!$file instanceof \Illuminate\Http\UploadedFile) {
                continue;
            }

            $path = $file->store('attachments', 'public');

            Attachment::create([
                'complaint_id' => $complaint->id,
                'file_path' => asset('storage/' . $path),
                'file_type' => $file->getClientMimeType(),
            ]);
        }

        // 🔥 Cache invalidation (مهم جدًا)
        Cache::forget('complaints:admin');

        $departmentName = $complaint->department->name ?? null;
        if ($departmentName) {
            Cache::forget("complaints:employee:department:{$departmentName}");
        }

        // Events / Jobs
        SendNotificationJob::dispatch(
            $dto->citizen_id,
            1,
            ['complaint_id' => $complaint->id]
        );

        AuditService::log(
            action: 'create_complaint',
            complaintId: $complaint->id,
            userId: $dto->citizen_id,
            role: 'citizen'
        );

        return $complaint;
    }


    #[Transactional]
    #[LogExecution('add_attachments_to_complaint')]
    public function addAttachmentsToComplaint(
        Complaint $complaint,
        array $files,
        int $userId
    ): Collection {
        $created = collect();
        $storedFiles = [];

        try {
            foreach ($files as $file) {
                if (!$file instanceof \Illuminate\Http\UploadedFile) {
                    continue;
                }

                $path = $file->store('attachments', 'public');
                $fullUrl = Storage::disk('public')->url($path);

                $attachment = Attachment::create([
                    'complaint_id' => $complaint->id,
                    'file_path' => $fullUrl,
                    'file_type' => $file->getClientMimeType(),
                ]);

                $created->push($attachment);
                $storedFiles[] = [
                    'path' => $fullUrl,
                    'type' => $file->getClientMimeType(),
                ];
            }

            if ($created->isEmpty()) {
                return $created;
            }

            ComplaintHistory::create([
                'complaint_id' => $complaint->id,
                'citizen_id' => $complaint->citizen_id,
                'department_id' => $complaint->department_id,
                'status_id' => $complaint->status_id,
                'title' => $complaint->title,
                'description' => $complaint->description,
                'location' => $complaint->location,
                'action' => 'add_attachment',
                'created_by' => $userId,
            ]);

            AuditService::log(
                action: 'citizen_add_attachments',
                complaintId: $complaint->id,
                userId: $userId,
                role: 'citizen',
                level: 'info',
                context: [
                    'count' => $created->count(),
                    'files' => $storedFiles,
                ]
            );

            return $created;

        } catch (\Throwable $e) {

            AuditService::log(
                action: 'citizen_add_attachments_failed',
                complaintId: $complaint->id,
                userId: $userId,
                role: 'citizen',
                level: 'error',
                context: [
                    'files_count' => count($files),
                    'error' => $e->getMessage(),
                ]
            );

            throw $e;
        }
    }

   #[Transactional]
#[LogExecution('update_complaint')]
public function updateComplaint(
    Complaint $complaint,
    array $data,
    int $userId,
    array $attachments = []
): Complaint {
    $before = $complaint->only([
        'title',
        'description',
        'location',
        'status_id',
    ]);

    try {
        // تحديث البيانات الأساسية
        $complaint->update($data);

       

        // تسجيل النسخة الحالية بالتاريخ
        ComplaintHistory::create([
            'complaint_id' => $complaint->id,
            'citizen_id' => $complaint->citizen_id,
            'department_id' => $complaint->department_id,
            'status_id' => $complaint->status_id,
            'title' => $complaint->title,
            'description' => $complaint->description,
            'location' => $complaint->location,
            'action' => 'update_complaint',
            'created_by' => $userId,
        ]);

        // اللوج
        AuditService::log(
            action: 'citizen_update_complaint',
            complaintId: $complaint->id,
            userId: $userId,
            role: 'citizen',
            level: 'info',
            context: [
                'before' => $before,
                'after' => $complaint->only(array_keys($before)),
                'attachments_added' => count($attachments),
            ]
        );

        return $complaint->load('attachments'); // ترجع كل البيانات + المرفقات جاهزة للواجهة

    } catch (\Throwable $e) {

        AuditService::log(
            action: 'citizen_update_complaint_failed',
            complaintId: $complaint->id,
            userId: $userId,
            role: 'citizen',
            level: 'error',
            context: [
                'payload' => $data,
                'attachments' => count($attachments),
                'error' => $e->getMessage(),
            ]
        );

        throw $e;
    }
}

}
