<?php

namespace App\Http\Controllers;

use App\DTOs\ForgotPasswordDTO;
use App\DTOs\RegisterUserDTO;
use App\Http\Requests\ForgotPasswordRequest;
use App\Http\Requests\RegisterUserRequest;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\ResetPasswordRequest;
use App\Http\Requests\VerifyOtpRequest;
use App\Models\Otp;
use App\Models\User;
use App\Services\AuthService;
use App\Services\OtpService;
use App\ResponseTrait;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Exception;
use App\Http\Requests\VerifyOtpPasswordRequest;
use App\DTOs\VerifyOtpPasswordDTO;

class AuthController extends Controller
{
    use ResponseTrait;

    private AuthService $authService;
    private OtpService $otpService;


    public function __construct(AuthService $authService, OtpService $otpService)
    {
        $this->authService = $authService;
        $this->otpService = $otpService;
    }

    public function register(RegisterUserRequest $request)
    {
        try {
            $dto = new RegisterUserDTO($request->validated());
            $user = $this->authService->register($dto);

            return $this->Success([
                'user' => $user,
            ], 'User registered successfully. Please verify your OTP.');
        } catch (Exception $e) {
            Log::error('Register failed: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return $this->Error(null, 'Registration failed. Please try again later.', 500);
        }
    }

    public function verifyOtp(VerifyOtpRequest $request)
    {
        try {
            $user = auth()->user();

            if (!$user) {
                return $this->Error(null, 'User not authenticated', 401);
            }

            $otpCode = $request->otp;

            $verified = $this->otpService->verifyOtp($user, $otpCode);

            if (!$verified) {
                return $this->Error(null, 'Invalid or expired OTP', 400);
            }

            return $this->Success(null, 'OTP verified successfully');
        } catch (Exception $e) {
            Log::error('❌ OTP verification failed: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);
            return $this->Error(null, 'An error occurred during OTP verification.', 500);
        }
    }


    public function login(LoginRequest $request)
    {
        try {
            $user = $this->authService->login($request->email, $request->password);

            if (!$user) {
                return $this->Error(null, 'Invalid credentials or account not verified', 401);
            }

            $token = $user->createToken('API Token')->plainTextToken;

            $userArray = $user->toArray();
            $userArray['token'] = $token;

            return response()->json([
                "original" => [
                    $userArray
                ]
            ]);

        } catch (Exception $e) {

            Log::error('Login failed: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);

            return $this->Error(null, 'Login failed. Please try again later.', 500);
        }
    }
    public function forgotPassword(ForgotPasswordRequest $request)
    {
        try {
            $dto = new ForgotPasswordDTO($request->validated());

            $result = $this->otpService->sendForgotPasswordOtp($dto);

            if (!$result['success']) {
                return $this->Error(null, $result['message'], 400);
            }

            return $this->Success(null, 'OTP sent to your email');
        } catch (Exception $e) {
            Log::error("Forgot password error: " . $e->getMessage());
            return $this->Error(null, 'Something went wrong', 500);
        }
    }
    public function resetPassword(ResetPasswordRequest $request)
    {
        try {
            $user = User::where('email', $request->email)->first();

            if (!$user) {
                return $this->Error(null, 'Email not found', 404);
            }

            $user->password = Hash::make($request->password);
            $user->save();

            Otp::where('user_id', $user->id)->delete();

            return $this->Success(null, 'Password reset successfully');

        } catch (Exception $e) {
            Log::error("Reset password failed: " . $e->getMessage());
            return $this->Error(null, 'Something went wrong', 500);
        }
    }



    public function verifyOtp_passowrd(VerifyOtpPasswordRequest $request)
    {
        try {
            $dto = new VerifyOtpPasswordDTO($request->validated());

            $result = $this->otpService->verifyOtpForPassword($dto);

            if (!$result['success']) {
                return $this->Error(null, $result['message'], 400);
            }

            return $this->Success(null, 'OTP verified successfully');

        } catch (Exception $e) {
            Log::error("Verify OTP failed: " . $e->getMessage());
            return $this->Error(null, 'Something went wrong', 500);
        }
    }


}
