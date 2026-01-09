<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Kreait\Firebase\Factory;
use Throwable;

class SendNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $userId;
    public $type;
    public $extra;

    /**
     * Create a new job instance.
     *
     * @param int $userId
     * @param int $type
     * @param array $extra
     */
    public function __construct(int $userId, int $type, array $extra = [])
    {
        $this->userId = $userId;
        $this->type   = $type;
        $this->extra  = $extra;
    }

    /**
     * Execute the job.
     */
    public function handle()
    {
        $user = User::find($this->userId);

        if (!$user) {
            Log::warning("SendNotificationJob: user not found: {$this->userId}");
            return;
        }

        if (empty($user->fcm_token)) {
            Log::warning("SendNotificationJob: FCM token empty for user {$user->id}");
            return;
        }

        $serviceAccountPath = storage_path('app/firebase/complaints-system-c617c-firebase-adminsdk-fbsvc-2e03775056.json');

        try {
            $factory = (new Factory)->withServiceAccount($serviceAccountPath);
            $messaging = $factory->createMessaging();
        } catch (Throwable $e) {
            Log::error("Firebase init error: " . $e->getMessage());
            return;
        }


        $title = '';
        $body  = '';

        switch ($this->type) {
            case 1:
                $title = 'تم استلام الشكوى';
                $body  = 'شكراً لإرسال الشكوى. سيتم معالجتها قريباً.';
                break;

            case 2:
                $title = 'نرجو إضافة المزيد من التفاصيل';
                $body  = 'الشكوى تحتاج إلى مزيد من التفاصيل أو مرفقات لتتم معالجتها.';
                break;

            case 3:
                $title = 'تم تغيير حالة الشكوى';
                $body  = 'تم تحديث حالة شكواك. يرجى الاطلاع على التفاصيل.';
                break;

            default:
                Log::error("SendNotificationJob: unknown notification type {$this->type}");
                return;
        }

        $data = [
            'type' => (string)$this->type,
        ];

        if (isset($this->extra['complaint_id'])) {
            $data['complaint_id'] = (string)$this->extra['complaint_id'];

            $data['complaint_url'] = url('/complaints/' . $this->extra['complaint_id']);
        }

        // رسالة FCM
        $message = [
            'token' => $user->fcm_token,
            'notification' => [
                'title' => $title,
                'body'  => $body,
            ],
            'data' => $data,
        ];

        try {
            $messaging->send($message);
            Log::info("Notification sent to user {$user->id}", ['type' => $this->type]);
        } catch (Throwable $e) {
            Log::error("FCM send error for user {$user->id}: " . $e->getMessage());
        }
    }
}
