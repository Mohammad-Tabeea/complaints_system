<?php

namespace App\Services;

use App\DTOs\ForgotPasswordDTO;
use App\DTOs\RegisterUserDTO;
use App\DTOs\ResetPasswordDTO;
use App\DTOs\VerifyOtpPasswordDTO;
use App\Models\Otp;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Exception;
use App\DTOs\AdminLoginDTO;

use App\Jobs\SendOtpJob;
class OtpService
{
    public function verifyOtp(User $user, string $otpCode): array
    {
        try {
            $result = DB::transaction(function () use ($user, $otpCode) {

                $otp = Otp::where('user_id', $user->id)
                    ->where('code', $otpCode)
                    ->latest()
                    ->first();

                if (!$otp) {
                    Log::warning(" OTP not found or invalid for user: {$user->email}");
                    return ['success' => false, 'message' => 'Invalid OTP'];
                }

                if (now()->greaterThan($otp->expires_at)) {
                    Log::warning(" OTP expired for user: {$user->email}");
                    $otp->delete();
                    return ['success' => false, 'message' => 'OTP expired'];
                }

                $userFromDb = User::find($user->id);
                if (!$userFromDb) {
                    Log::error(" User not found in DB while verifying OTP: {$user->email}");
                    return ['success' => false, 'message' => 'User not found'];
                }

                $userFromDb->email_verified_at = now();
                $userFromDb->save();

                $otp->delete();

                Log::info(" OTP verified successfully for user: {$userFromDb->email}");

                $token = $userFromDb->createToken('auth_token')->plainTextToken;

                return ['success' => true, 'token' => $token, 'user' => $userFromDb];
            });

            return $result;
        } catch (Exception $e) {
            Log::error(" OTP verification error for {$user->email}: " . $e->getMessage());
            return ['success' => false, 'message' => 'Verification error'];
        }
    }

    public function sendForgotPasswordOtp(ForgotPasswordDTO $dto)
    {
        $user = User::where('email', $dto->email)->first();

        if (!$user) {
            return ['success' => false, 'message' => 'Email not found'];
        }

        SendOtpJob::dispatch($user);


        return ['success' => true, 'message' => 'OTP sent to email'];
    }
    public function resetPassword(User $user, ResetPasswordDTO $dto)
    {
        return DB::transaction(function () use ($user, $dto) {

            $otp = Otp::where('user_id', $user->id)
                ->where('code', $dto->otp)
                ->latest()
                ->first();

            if (!$otp) {
                return ['success' => false, 'message' => 'Invalid OTP'];
            }

            if (now()->greaterThan($otp->expires_at)) {
                $otp->delete();
                return ['success' => false, 'message' => 'OTP expired'];
            }

            $user->password = Hash::make($dto->password);
            $user->save();

            $otp->delete();

            return ['success' => true, 'message' => 'Password reset successful'];
        });
    }

    public function verifyOtpForPassword(VerifyOtpPasswordDTO $dto)
    {
        $user = User::where('email', $dto->email)->first();

        if (!$user) {
            return ['success' => false, 'message' => 'Email not found'];
        }

        $otp = Otp::where('user_id', $user->id)
            ->where('code', $dto->otp)
            ->latest()
            ->first();

        if (!$otp) {
            return ['success' => false, 'message' => 'Invalid OTP'];
        }

        if (now()->greaterThan($otp->expires_at)) {
            $otp->delete();
            return ['success' => false, 'message' => 'OTP expired'];
        }

        return ['success' => true, 'message' => 'OTP verified successfully'];
    }
}




