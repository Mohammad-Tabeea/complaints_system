<?php

namespace App\Jobs;

use App\Models\User;
use App\Models\Otp;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

class SendOtpJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected User $user;

    public function __construct(User $user)
    {
        $this->user = $user;
    }

    public function handle(): void
    {
        try {
            $otpCode = rand(100000, 999999);

            Otp::create([
                'user_id' => $this->user->id,
                'code' => $otpCode,
                'expires_at' => now()->addMinutes(10),
            ]);

            Mail::raw("Your OTP code is: {$otpCode}. It expires in 10 minutes.", function ($message) {
                $message->to($this->user->email)
                    ->subject('OTP Verification Code');
            });

            Log::info("📧 OTP sent to {$this->user->email}: {$otpCode}");
        } catch (\Exception $e) {
            Log::error("❌ Failed to send OTP to {$this->user->email}: " . $e->getMessage());
        }
    }
}
