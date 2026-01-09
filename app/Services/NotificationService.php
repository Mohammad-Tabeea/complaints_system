<?php
namespace App\Services;

use App\Models\User;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification as FirebaseNotification;
use Throwable;
use Illuminate\Support\Facades\Log;

class NotificationService
{
    // ... constructor and sendToUser (كما في النسخة السابقة) ...

    /**
     * إرسال إشعار عند استلام الشكوى
     */
    public function sendComplaintReceived(User $user, int $complaintId): bool
    {
        $title = 'تم استلام الشكوى';
        $body  = "شكراً لإرسال الشكوى. رقم الشكوى: #{$complaintId}. سيتم معالجتها قريباً.";
        $data = [
            'type' => 'complaint_received',
            'complaint_id' => (string)$complaintId,
        ];

        return $this->sendToUser($user, $title, $body, $data);
    }

    /**
     * طلب إضافة تفاصيل أو مرفقات
     */
    public function sendRequestMoreDetails(User $user, int $complaintId): bool
    {
        $title = 'نرجو إضافة المزيد من التفاصيل';
        $body  = "الشكوى رقم #{$complaintId} تحتاج إلى مزيد من التفاصيل أو مرفقات لتتم معالجتها. الرجاء التحديث.";
        $data = [
            'type' => 'request_more_details',
            'complaint_id' => (string)$complaintId,
        ];

        return $this->sendToUser($user, $title, $body, $data);
    }

    /**
     * إشعار عند تغيير حالة الشكوى
     * $newStatus string أو int حسب نظامك
     */
    public function sendComplaintStatusChanged(User $user, int $complaintId, $newStatus): bool
    {
        $title = 'تم تغيير حالة شكواك';
        $body  = "تم تغيير حالة الشكوى رقم #{$complaintId} إلى: {$newStatus}. يمكنك الاطلاع على التفاصيل.";
        $data = [
            'type' => 'complaint_status_changed',
            'complaint_id' => (string)$complaintId,
            'new_status' => (string)$newStatus,
        ];

        return $this->sendToUser($user, $title, $body, $data);
    }

    // ... بقية التوابع (sendCustomNotification, sendAbsenceWarning) ...
}
